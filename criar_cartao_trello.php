<?php
    // Solicitações (form_rel_solicitacoes.php), botão "Ir para o Trello": cria o cartão da solicitação no Trello,
    // na lista da fazenda (Parâmetros > Trello por Fazenda), com o próximo número da sigla, e grava o link.
    // POST: fazenda (tbl_pessoa_id), resumo_id, item (posição do pedido no JSON), descricao (conferência da linha)
    // Modo teste (Configuração Geral): "TESTE - " no título e o número da sequência não é gasto.
    // Retorno JSON: { ok, link, numero, titulo, ja_existia } ou { ok: false, erro }
    @ session_start();
    include "conecta_mysql.inc";
    require_once "funcao_trello.php";

    header('Content-Type: application/json; charset=utf-8');

    function responder($dados) {
        echo json_encode($dados);
        exit;
    }

    if (!isset($_SESSION['id_usuario'])) {
        responder(array('ok' => false, 'erro' => 'Sessão expirada. Entre no sistema de novo.'));
    }

    // Quem pode abrir o relatório (Relatórios, posição 0)
    $array_relatorios = isset($_SESSION['menu_relatorios']) ? explode('!', $_SESSION['menu_relatorios']) : array();
    if (empty($array_relatorios[0])) {
        responder(array('ok' => false, 'erro' => 'Você não tem acesso a esse relatório.'));
    }

    mysqli_report(MYSQLI_REPORT_OFF);

    $fazenda   = isset($_POST['fazenda']) ? (int) $_POST['fazenda'] : 0;
    $resumo_id = isset($_POST['resumo_id']) ? (int) $_POST['resumo_id'] : 0;
    $item      = isset($_POST['item']) && is_numeric($_POST['item']) ? (int) $_POST['item'] : -1;
    $descricao = isset($_POST['descricao']) ? trim((string) $_POST['descricao']) : '';

    if ($fazenda <= 0 || $resumo_id <= 0 || $item < 0) {
        responder(array('ok' => false, 'erro' => 'Solicitação inválida.'));
    }

    if (!in_array($fazenda, trello_fazendas_liberadas($conector_acesso, $_SESSION['id_usuario']))) {
        responder(array('ok' => false, 'erro' => 'Fazenda não liberada para o usuário.'));
    }

    $id_cliente = isset($_SESSION['id_cliente']) ? (string) $_SESSION['id_cliente'] : '';
    $cred = trello_credenciais($id_cliente);
    if ($cred === null) {
        responder(array('ok' => false, 'erro' => 'A ligação com o Trello ainda não foi configurada. Use "Já tenho o cartão" para colar o link.'));
    }

    $param = trello_parametros($conector);
    $teste = (int) $param['modo_teste'] === 1;

    // Cadastro da fazenda (Parâmetros > Trello por Fazenda)
    $st = mysqli_prepare($conector, "SELECT tbl_trello_fazenda_id FROM tbl_trello_fazenda
                                      WHERE tbl_trello_fazenda_fazenda = ? AND tbl_trello_fazenda_lixeira = 0
                                      ORDER BY tbl_trello_fazenda_id DESC LIMIT 1");
    if (!$st) {
        responder(array('ok' => false, 'erro' => 'Falha ao ler o cadastro do Trello da fazenda.'));
    }
    mysqli_stmt_bind_param($st, 'i', $fazenda);
    mysqli_stmt_execute($st);
    mysqli_stmt_bind_result($st, $config_id);
    $tem_config = mysqli_stmt_fetch($st);
    mysqli_stmt_close($st);
    if (!$tem_config) {
        responder(array('ok' => false, 'erro' => 'Esta fazenda ainda não tem lista do Trello. Cadastre em Parâmetros > Trello por Fazenda.'));
    }

    // 1) Confere o pedido e garante o uuid dele
    $p = trello_garantir_uuid_pedido($conector, $fazenda, $resumo_id, $item, $descricao);
    if (!$p['ok']) {
        responder(array('ok' => false, 'erro' => $p['erro']));
    }
    $uuid = $p['uuid'];

    // Já tem cartão (outro clique ou outra pessoa chegou antes): só devolve o link
    $existente = trello_registro_do_pedido($conector, $uuid);
    if ($existente && $existente['link'] !== '') {
        responder(array('ok' => true, 'link' => $existente['link'], 'ja_existia' => true));
    }

    // Nome da fazenda (vai na descrição do cartão)
    $fazenda_nome = '';
    $st = mysqli_prepare($conector, "SELECT tbl_pessoa_nome FROM tbl_pessoa WHERE tbl_pessoa_id = ?");
    if ($st) {
        mysqli_stmt_bind_param($st, 'i', $fazenda);
        mysqli_stmt_execute($st);
        mysqli_stmt_bind_result($st, $fazenda_nome);
        mysqli_stmt_fetch($st);
        mysqli_stmt_close($st);
    }

    $usuario_nome = isset($_SESSION['nome_usuario']) ? mb_substr((string) $_SESSION['nome_usuario'], 0, 30, 'UTF-8') : '';
    $agora = date('Y-m-d H:i:s');

    // 2) Trava o contador da sigla, cria o cartão e só então avança o número (duas pessoas nunca pegam o mesmo)
    mysqli_begin_transaction($conector);

    $st = mysqli_prepare($conector, "SELECT tbl_trello_fazenda_sigla, tbl_trello_fazenda_lista_id, tbl_trello_fazenda_quadro_nome,
                                            tbl_trello_fazenda_lista_nome, tbl_trello_fazenda_proximo_numero
                                       FROM tbl_trello_fazenda
                                      WHERE tbl_trello_fazenda_id = ? AND tbl_trello_fazenda_lixeira = 0
                                      FOR UPDATE");
    mysqli_stmt_bind_param($st, 'i', $config_id);
    mysqli_stmt_execute($st);
    mysqli_stmt_bind_result($st, $sigla, $lista_id, $quadro_nome, $lista_nome, $numero);
    $ok_config = mysqli_stmt_fetch($st);
    mysqli_stmt_close($st);

    if (!$ok_config) {
        mysqli_rollback($conector);
        responder(array('ok' => false, 'erro' => 'O cadastro do Trello desta fazenda foi alterado. Tente de novo.'));
    }

    // Com o contador travado, confere de novo se alguém criou o cartão neste meio tempo
    $existente = trello_registro_do_pedido($conector, $uuid);
    if ($existente && $existente['link'] !== '') {
        mysqli_rollback($conector);
        responder(array('ok' => true, 'link' => $existente['link'], 'ja_existia' => true));
    }

    $pedido = $p['pedido'];
    $data_br = preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $p['data'], $m) ? $m[3] . '/' . $m[2] . '/' . $m[1] : $p['data'];
    $urgencia = trello_campo_pedido($pedido, 'urgencia');
    $urgencia_desc = trello_campo_pedido($pedido, 'urgencia_descricao');
    if ($urgencia === 'Outro' && $urgencia_desc !== '') {
        $urgencia = 'Outro (' . $urgencia_desc . ')';
    }

    $titulo = trello_titulo_cartao($sigla, $numero, $descricao, $p['data'], $teste);

    $linhas = array();
    if ($teste) {
        $linhas[] = '**CARTÃO DE TESTE** — criado pelo Boi Virtual em modo teste; pode ser apagado.';
        $linhas[] = '';
    }
    $linhas[] = '**Solicitação do Resumo Diário (Boi Virtual)**';
    $linhas[] = '';
    $linhas[] = '**Fazenda:** ' . $fazenda_nome;
    $linhas[] = '**Data do Resumo:** ' . $data_br;
    $tipo = trello_campo_pedido($pedido, 'tipo');
    if ($tipo !== '') {
        $linhas[] = '**Tipo:** ' . $tipo;
    }
    $linhas[] = '**Descrição:** ' . $descricao;
    $quantidade = trello_campo_pedido($pedido, 'quantidade');
    if ($quantidade !== '') {
        $linhas[] = '**Quantidade:** ' . $quantidade;
    }
    if ($urgencia !== '') {
        $linhas[] = '**Urgência:** ' . $urgencia;
    }
    $linhas[] = '';
    $linhas[] = 'Criado por ' . ($usuario_nome !== '' ? $usuario_nome : 'usuário do sistema') . ' em ' . date('d/m/Y H:i');

    $r = trello_api($cred, 'POST', '/cards', array(
        'idList' => $lista_id,
        'name'   => $titulo,
        'desc'   => implode("\n", $linhas),
        'pos'    => 'bottom'
    ));

    if (!$r['ok'] || !isset($r['dados']['id'])) {
        mysqli_rollback($conector);
        responder(array('ok' => false, 'erro' => 'O cartão não foi criado. ' . $r['erro']));
    }

    $card_id = (string) $r['dados']['id'];
    $link = isset($r['dados']['shortUrl']) ? (string) $r['dados']['shortUrl'] : (isset($r['dados']['url']) ? (string) $r['dados']['url'] : '');

    if (!$teste) {
        $st = mysqli_prepare($conector, "UPDATE tbl_trello_fazenda SET tbl_trello_fazenda_proximo_numero = tbl_trello_fazenda_proximo_numero + 1
                                          WHERE tbl_trello_fazenda_id = ?");
        mysqli_stmt_bind_param($st, 'i', $config_id);
        mysqli_stmt_execute($st);
        mysqli_stmt_close($st);
    }
    mysqli_commit($conector);

    // 3) Grava o link e a situação na solicitação
    $numero_texto = ($teste ? 'TESTE ' : '') . $sigla . ' ' . $numero;   // modo teste: o número não foi gasto
    $descricao_gravada = mb_substr($descricao, 0, 500, 'UTF-8');
    $situacao = TRELLO_SIT_ABERTO;
    $st = mysqli_prepare($conector, "INSERT INTO tbl_solicitacao_trello
                                            (tbl_solicitacao_trello_uuid, tbl_solicitacao_trello_resumo, tbl_solicitacao_trello_fazenda,
                                             tbl_solicitacao_trello_descricao, tbl_solicitacao_trello_link, tbl_solicitacao_trello_card_id,
                                             tbl_solicitacao_trello_numero, tbl_solicitacao_trello_situacao,
                                             tbl_solicitacao_trello_quadro_nome, tbl_solicitacao_trello_lista_nome,
                                             tbl_solicitacao_trello_finalizado_em, tbl_solicitacao_trello_conferido_em,
                                             tbl_solicitacao_trello_webhook_id,
                                             tbl_solicitacao_trello_incluido_em, tbl_solicitacao_trello_incluido_por, tbl_solicitacao_trello_lixeira)
                                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, NULL, ?, ?, 0)
                                     ON DUPLICATE KEY UPDATE
                                            tbl_solicitacao_trello_link = VALUES(tbl_solicitacao_trello_link),
                                            tbl_solicitacao_trello_descricao = VALUES(tbl_solicitacao_trello_descricao),
                                            tbl_solicitacao_trello_card_id = VALUES(tbl_solicitacao_trello_card_id),
                                            tbl_solicitacao_trello_numero = VALUES(tbl_solicitacao_trello_numero),
                                            tbl_solicitacao_trello_situacao = VALUES(tbl_solicitacao_trello_situacao),
                                            tbl_solicitacao_trello_quadro_nome = VALUES(tbl_solicitacao_trello_quadro_nome),
                                            tbl_solicitacao_trello_lista_nome = VALUES(tbl_solicitacao_trello_lista_nome),
                                            tbl_solicitacao_trello_finalizado_em = NULL,
                                            tbl_solicitacao_trello_conferido_em = VALUES(tbl_solicitacao_trello_conferido_em),
                                            tbl_solicitacao_trello_webhook_id = NULL,
                                            tbl_solicitacao_trello_incluido_em = VALUES(tbl_solicitacao_trello_incluido_em),
                                            tbl_solicitacao_trello_incluido_por = VALUES(tbl_solicitacao_trello_incluido_por),
                                            tbl_solicitacao_trello_lixeira = 0");
    $gravou = false;
    if ($st) {
        mysqli_stmt_bind_param($st, 'siissssisssss', $uuid, $resumo_id, $fazenda, $descricao_gravada, $link, $card_id,
                               $numero_texto, $situacao, $quadro_nome, $lista_nome, $agora, $agora, $usuario_nome);
        $gravou = mysqli_stmt_execute($st);
        mysqli_stmt_close($st);
    }

    $registro = trello_registro_do_pedido($conector, $uuid);
    if (!$gravou || !$registro || $registro['link'] !== $link) {
        // O cartão existe no Trello, mas o link não gravou: devolve o link para o usuário colar à mão
        responder(array('ok' => false, 'link_criado' => $link,
                        'erro' => 'O cartão ' . $numero_texto . ' foi criado no Trello, mas o link não foi gravado aqui. ' .
                                  'Cole este link em "Já tenho o cartão": ' . $link));
    }

    // 4) Aviso automático do Trello para este cartão (falha não atrapalha: a conferência ao abrir o relatório cobre)
    trello_registrar_aviso($conector, $cred, $registro['id'], $card_id, $id_cliente);

    responder(array('ok' => true, 'link' => $link, 'numero' => $numero_texto, 'titulo' => $titulo, 'ja_existia' => false,
                    'situacao' => $situacao, 'quadro_nome' => $quadro_nome, 'lista_nome' => $lista_nome));
