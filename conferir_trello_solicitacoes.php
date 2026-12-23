<?php
    // Solicitações (form_rel_solicitacoes.php): ao abrir o relatório, confere no Trello em que lista está o cartão
    // de cada solicitação da tela (rede de segurança do aviso automático; também cobre os links colados à mão).
    // POST: uuids (separados por vírgula; no máximo 60 por chamada)
    // Cartão conferido há menos de 2 minutos não é consultado de novo.
    // Retorno JSON: { ok, situacoes: { uuid: {trello_situacao, trello_quadro, trello_lista, trello_finalizado, trello_numero} }, erro }
    @ session_start();
    include "conecta_mysql.inc";
    require_once "funcao_trello.php";

    header('Content-Type: application/json; charset=utf-8');

    function responder($dados) {
        echo json_encode($dados);
        exit;
    }

    if (!isset($_SESSION['id_usuario'])) {
        responder(array('ok' => false, 'erro' => 'Sessão expirada.'));
    }

    mysqli_report(MYSQLI_REPORT_OFF);

    $id_cliente = isset($_SESSION['id_cliente']) ? (string) $_SESSION['id_cliente'] : '';
    $cred = trello_credenciais($id_cliente);
    if ($cred === null) {
        responder(array('ok' => true, 'situacoes' => new stdClass(), 'erro' => 'sem_chave'));
    }

    $uuids = array();
    foreach (explode(',', isset($_POST['uuids']) ? (string) $_POST['uuids'] : '') as $u) {
        $u = strtolower(trim($u));
        if (preg_match('/^[0-9a-f-]{36}$/', $u) && !in_array($u, $uuids)) {
            $uuids[] = $u;
        }
    }
    $uuids = array_slice($uuids, 0, 60);
    if (!count($uuids)) {
        responder(array('ok' => true, 'situacoes' => new stdClass()));
    }

    // Só registros de fazendas liberadas para o usuário
    $liberadas = trello_fazendas_liberadas($conector_acesso, $_SESSION['id_usuario']);
    if (!count($liberadas)) {
        responder(array('ok' => true, 'situacoes' => new stdClass()));
    }

    $limite = date('Y-m-d H:i:s', time() - 120);
    $st = mysqli_prepare($conector, "SELECT tbl_solicitacao_trello_id, tbl_solicitacao_trello_uuid, tbl_solicitacao_trello_link,
                                            tbl_solicitacao_trello_card_id, tbl_solicitacao_trello_webhook_id
                                       FROM tbl_solicitacao_trello
                                      WHERE tbl_solicitacao_trello_lixeira = 0
                                        AND tbl_solicitacao_trello_link <> ''
                                        AND tbl_solicitacao_trello_uuid IN (" . implode(',', array_fill(0, count($uuids), '?')) . ")
                                        AND tbl_solicitacao_trello_fazenda IN (" . implode(',', array_fill(0, count($liberadas), '?')) . ")
                                        AND (tbl_solicitacao_trello_conferido_em IS NULL OR tbl_solicitacao_trello_conferido_em < ?)");
    if (!$st) {
        responder(array('ok' => false, 'erro' => 'Falha ao ler as solicitações.'));
    }
    $valores = array_merge($uuids, $liberadas, array($limite));
    mysqli_stmt_bind_param($st, str_repeat('s', count($uuids)) . str_repeat('i', count($liberadas)) . 's', ...$valores);
    mysqli_stmt_execute($st);
    mysqli_stmt_bind_result($st, $reg_id, $reg_uuid, $reg_link, $reg_card, $reg_webhook);

    $registros = array();
    while (mysqli_stmt_fetch($st)) {
        $ref = $reg_card ? (string) $reg_card : trello_short_link($reg_link);
        if ($ref !== '') {
            $registros[(int) $reg_id] = array('uuid' => (string) $reg_uuid, 'ref' => $ref, 'webhook' => (string) $reg_webhook);
        }
    }
    mysqli_stmt_close($st);

    if (!count($registros)) {
        responder(array('ok' => true, 'situacoes' => new stdClass()));
    }

    // Consulta os cartões no Trello ao mesmo tempo
    $consultas = array();
    foreach ($registros as $id => $r) {
        $consultas[$id] = array('/cards/' . rawurlencode($r['ref']), trello_campos_cartao());
    }
    $respostas = trello_api_varios_get($cred, $consultas);

    $param = trello_parametros($conector);
    $erro_geral = '';

    foreach ($respostas as $id => $resp) {
        if ($resp['ok'] && isset($resp['dados']['id'])) {
            list($situacao, $quadro, $lista) = trello_situacao_do_cartao($resp['dados'], $param);
            trello_gravar_situacao($conector, $id, $situacao, $quadro, $lista, (string) $resp['dados']['id']);

            // Cartão sem aviso automático (link colado à mão ou o registro falhou antes): registra agora
            if ($registros[$id]['webhook'] === '') {
                trello_registrar_aviso($conector, $cred, $id, (string) $resp['dados']['id'], $id_cliente);
            }
        } elseif ($resp['http'] == 404 || $resp['http'] == 400) {
            // Cartão apagado (ou link inválido)
            trello_gravar_situacao($conector, $id, TRELLO_SIT_NAO_ENCONTRADO, '', '', null);
        } else {
            // Chave recusada, sem conexão, limite do Trello: não muda nada, só avisa
            $erro_geral = $resp['erro'];
        }
    }

    // Devolve a situação gravada de cada um (mesmo formato de ler_rel_solicitacoes.php)
    $situacoes = array();
    $ids = array_keys($registros);
    $st = mysqli_prepare($conector, "SELECT tbl_solicitacao_trello_uuid, tbl_solicitacao_trello_numero, tbl_solicitacao_trello_situacao,
                                            tbl_solicitacao_trello_quadro_nome, tbl_solicitacao_trello_lista_nome,
                                            tbl_solicitacao_trello_finalizado_em
                                       FROM tbl_solicitacao_trello
                                      WHERE tbl_solicitacao_trello_id IN (" . implode(',', array_fill(0, count($ids), '?')) . ")");
    if ($st) {
        mysqli_stmt_bind_param($st, str_repeat('i', count($ids)), ...$ids);
        mysqli_stmt_execute($st);
        mysqli_stmt_bind_result($st, $s_uuid, $s_numero, $s_situacao, $s_quadro, $s_lista, $s_finalizado);
        while (mysqli_stmt_fetch($st)) {
            $situacoes[(string) $s_uuid] = array(
                'trello_numero'     => (string) $s_numero,
                'trello_situacao'   => (int) $s_situacao,
                'trello_quadro'     => (string) $s_quadro,
                'trello_lista'      => (string) $s_lista,
                'trello_finalizado' => $s_finalizado ? date('d/m/Y', strtotime($s_finalizado)) : ''
            );
        }
        mysqli_stmt_close($st);
    }

    responder(array('ok' => true, 'situacoes' => count($situacoes) ? $situacoes : new stdClass(), 'erro' => $erro_geral));
