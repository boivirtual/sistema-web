<?php
    // Aviso automático do Trello (webhook) das Solicitações: o Trello chama este endereço a cada mudança de um
    // cartão criado/ligado pelo sistema (registrado em funcao_trello.php, trello_registrar_aviso).
    // Endereço: .../trello_webhook.php?c=<número do banco do cliente>
    //
    // Segurança: o conteúdo do aviso NÃO é usado como verdade. Dele só se tira o id do cartão; se o cartão for de
    // uma solicitação deste cliente, o sistema pergunta ao próprio Trello (com a chave do cliente) em que lista
    // ele está. Com o "secret" configurado em trello_credenciais.php, a assinatura do Trello também é conferida.
    // Não usa sessão de usuário (o Trello não faz login): conecta com conecta_mysql_credenciais.inc.

    // O Trello confere o endereço com HEAD (ao registrar) e espera 200
    if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(200);
        exit;
    }

    require_once __DIR__ . '/funcao_trello.php';

    function terminar() {
        http_response_code(200);
        exit;
    }

    $id_cliente = isset($_GET['c']) ? (string) $_GET['c'] : '';
    if (!preg_match('/^\d{11,14}$/', $id_cliente)) {
        terminar();
    }

    $cred = trello_credenciais($id_cliente);
    if ($cred === null) {
        terminar();
    }

    $corpo = file_get_contents('php://input');
    if ($corpo === false || $corpo === '' || strlen($corpo) > 200000) {
        terminar();
    }

    // Assinatura do Trello: base64(HMAC-SHA1(corpo + endereço chamado, secret))
    if ($cred['secret'] !== '') {
        $endereco = 'https://' . (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '') . (isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '');
        $esperada = base64_encode(hash_hmac('sha1', $corpo . $endereco, $cred['secret'], true));
        $recebida = isset($_SERVER['HTTP_X_TRELLO_WEBHOOK']) ? (string) $_SERVER['HTTP_X_TRELLO_WEBHOOK'] : '';
        if (!hash_equals($esperada, $recebida)) {
            terminar();
        }
    }

    $aviso = json_decode($corpo, true);
    $card_id = '';
    if (isset($aviso['action']['data']['card']['id']) && is_string($aviso['action']['data']['card']['id'])) {
        $card_id = $aviso['action']['data']['card']['id'];
    } elseif (isset($aviso['model']['id']) && is_string($aviso['model']['id'])) {
        $card_id = $aviso['model']['id'];
    }
    if (!preg_match('/^[0-9a-f]{24}$/', $card_id)) {
        terminar();
    }

    // Banco do cliente (o nome do banco é o próprio número do cliente, como em conecta_mysql.inc)
    $servidor = $usuario_bd = $senha_bd = null;
    require __DIR__ . '/conecta_mysql_credenciais.inc';
    mysqli_report(MYSQLI_REPORT_OFF);
    $conector = @mysqli_connect($servidor, $usuario_bd, $senha_bd, $id_cliente);
    if (!$conector) {
        terminar();
    }
    mysqli_query($conector, "SET NAMES 'utf8'");

    // Só cartões de solicitações deste cliente
    $st = mysqli_prepare($conector, "SELECT tbl_solicitacao_trello_id FROM tbl_solicitacao_trello
                                      WHERE tbl_solicitacao_trello_card_id = ? AND tbl_solicitacao_trello_lixeira = 0");
    if (!$st) {
        terminar();
    }
    mysqli_stmt_bind_param($st, 's', $card_id);
    mysqli_stmt_execute($st);
    mysqli_stmt_bind_result($st, $registro_id);
    $ids = array();
    while (mysqli_stmt_fetch($st)) {
        $ids[] = (int) $registro_id;
    }
    mysqli_stmt_close($st);
    if (!count($ids)) {
        terminar();
    }

    // Pergunta ao Trello onde o cartão está agora
    $r = trello_api($cred, 'GET', '/cards/' . $card_id, trello_campos_cartao());
    $param = trello_parametros($conector);
    foreach ($ids as $id) {
        if ($r['ok'] && isset($r['dados']['id'])) {
            list($situacao, $quadro, $lista) = trello_situacao_do_cartao($r['dados'], $param);
            trello_gravar_situacao($conector, $id, $situacao, $quadro, $lista, $card_id);
        } elseif ($r['http'] == 404) {
            trello_gravar_situacao($conector, $id, TRELLO_SIT_NAO_ENCONTRADO, '', '', null);
        }
    }

    terminar();
