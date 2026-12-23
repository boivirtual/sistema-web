<?php
    // Solicitações (form_rel_solicitacoes.php): grava o link do card do Trello de um pedido do Resumo Diário.
    // POST: fazenda (tbl_pessoa_id), resumo_id (tbl_resumo_diario_id), item (posição do pedido no JSON),
    //       descricao (para conferir que a linha da tela ainda é o mesmo pedido) e link (https://trello.com/...)
    // A ligação é pelo uuid do pedido (dentro de tbl_resumo_diario_pedidos). Pedido antigo, sem uuid, recebe um
    // aqui mesmo antes de gravar o link.
    // Retorno JSON: { ok, link } ou { ok: false, erro }
    @ session_start();
    include "conecta_mysql.inc";

    header('Content-Type: application/json; charset=utf-8');

    function responder($dados) {
        echo json_encode($dados);
        exit;
    }

    function novo_uuid() {
        $b = random_bytes(16);
        $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
        $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
    }

    // Mesma regra da tela: o texto digitado; sem ele, o produto escolhido ("Outro" não conta como nome)
    function descricao_do_pedido($p) {
        $descricao = isset($p['descricao']) && is_scalar($p['descricao']) ? trim((string) $p['descricao']) : '';
        if ($descricao === '') {
            $produto = isset($p['produto']) && is_scalar($p['produto']) ? trim((string) $p['produto']) : '';
            $descricao = ($produto !== '' && $produto !== 'Outro') ? $produto : '';
        }
        return $descricao;
    }

    if (!isset($_SESSION['id_usuario'])) {
        responder(array('ok' => false, 'erro' => 'Sessão expirada.'));
    }

    $fazenda   = isset($_POST['fazenda']) ? (int) $_POST['fazenda'] : 0;
    $resumo_id = isset($_POST['resumo_id']) ? (int) $_POST['resumo_id'] : 0;
    $item      = isset($_POST['item']) && is_numeric($_POST['item']) ? (int) $_POST['item'] : -1;
    $descricao = isset($_POST['descricao']) ? trim((string) $_POST['descricao']) : '';
    $link      = isset($_POST['link']) ? trim((string) $_POST['link']) : '';

    if ($fazenda <= 0 || $resumo_id <= 0 || $item < 0) {
        responder(array('ok' => false, 'erro' => 'Solicitação inválida.'));
    }

    // Só link de card do Trello
    if (!preg_match('#^https://trello\.com/c/[A-Za-z0-9]+(/[^\s"<>]*)?$#', $link) || strlen($link) > 500) {
        responder(array('ok' => false, 'erro' => 'Informe o link de um card do Trello (começa com https://trello.com/c/).'));
    }

    // Só deixa gravar em fazenda liberada para o usuário logado (mesma regra de ler_rel_solicitacoes.php)
    $codigo_usuario = (int) $_SESSION['id_usuario'];
    $liberada = false;

    $query_usuario = mysqli_query($conector_acesso, "SELECT local_usuario FROM usuario
                                                     WHERE id_usuario = $codigo_usuario AND lixeira_usuario = 0");
    if ($query_usuario && ($reg_usuario = mysqli_fetch_assoc($query_usuario))) {
        foreach (explode(',', $reg_usuario['local_usuario']) as $value) {
            if ((int) trim($value) === $fazenda) {
                $liberada = true;
                break;
            }
        }
    }

    if (!$liberada) {
        responder(array('ok' => false, 'erro' => 'Fazenda não liberada para o usuário.'));
    }

    $usuario_nome = isset($_SESSION['nome_usuario']) ? mb_substr((string) $_SESSION['nome_usuario'], 0, 30) : (string) $codigo_usuario;

    try {
        mysqli_begin_transaction($conector);

        // Resumo do pedido (trava a linha até o fim, para o app não regravar no meio)
        $st = mysqli_prepare($conector, "SELECT tbl_resumo_diario_pedidos FROM tbl_resumo_diario
                                          WHERE tbl_resumo_diario_id = ? AND tbl_resumo_diario_fazenda = ?
                                            AND tbl_resumo_diario_lixeira = 0
                                          FOR UPDATE");
        mysqli_stmt_bind_param($st, 'ii', $resumo_id, $fazenda);
        mysqli_stmt_execute($st);
        mysqli_stmt_bind_result($st, $pedidos_json);
        $achou = mysqli_stmt_fetch($st);
        mysqli_stmt_close($st);

        $pedidos = $achou ? json_decode((string) $pedidos_json, true) : null;

        if (!is_array($pedidos) || !isset($pedidos[$item]) || !is_array($pedidos[$item])) {
            mysqli_rollback($conector);
            responder(array('ok' => false, 'erro' => 'Este pedido não foi encontrado. Atualize a tela e tente de novo.'));
        }

        // A linha da tela ainda é o mesmo pedido? (o app pode ter alterado o resumo depois que a tela abriu)
        if (descricao_do_pedido($pedidos[$item]) !== $descricao) {
            mysqli_rollback($conector);
            responder(array('ok' => false, 'erro' => 'Este pedido foi alterado no app. Atualize a tela e tente de novo.'));
        }

        // Pedido antigo, sem uuid: recebe um agora (gravado dentro do JSON do resumo)
        $uuid = isset($pedidos[$item]['uuid']) && is_string($pedidos[$item]['uuid']) ? strtolower(trim($pedidos[$item]['uuid'])) : '';
        if (!preg_match('/^[0-9a-f-]{36}$/', $uuid)) {
            $uuid = novo_uuid();
            $pedidos[$item]['uuid'] = $uuid;

            $novo_json = json_encode($pedidos, JSON_UNESCAPED_UNICODE);
            $st = mysqli_prepare($conector, "UPDATE tbl_resumo_diario SET tbl_resumo_diario_pedidos = ?
                                              WHERE tbl_resumo_diario_id = ?");
            mysqli_stmt_bind_param($st, 'si', $novo_json, $resumo_id);
            mysqli_stmt_execute($st);
            mysqli_stmt_close($st);
        }

        // Grava o link (se o pedido já tinha um, troca pelo novo)
        $agora = date('Y-m-d H:i:s');
        $st = mysqli_prepare($conector, "INSERT INTO tbl_solicitacao_trello
                                                (tbl_solicitacao_trello_uuid, tbl_solicitacao_trello_resumo,
                                                 tbl_solicitacao_trello_fazenda, tbl_solicitacao_trello_descricao,
                                                 tbl_solicitacao_trello_link, tbl_solicitacao_trello_incluido_em,
                                                 tbl_solicitacao_trello_incluido_por, tbl_solicitacao_trello_lixeira)
                                         VALUES (?, ?, ?, ?, ?, ?, ?, 0)
                                         ON DUPLICATE KEY UPDATE
                                                 -- Link trocado: a situação do cartão antigo não vale mais (a conferência
                                                 -- do relatório lê o cartão novo). Precisa vir ANTES de trocar o link.
                                                 tbl_solicitacao_trello_card_id = IF(tbl_solicitacao_trello_link = VALUES(tbl_solicitacao_trello_link), tbl_solicitacao_trello_card_id, NULL),
                                                 tbl_solicitacao_trello_numero = IF(tbl_solicitacao_trello_link = VALUES(tbl_solicitacao_trello_link), tbl_solicitacao_trello_numero, NULL),
                                                 tbl_solicitacao_trello_situacao = IF(tbl_solicitacao_trello_link = VALUES(tbl_solicitacao_trello_link), tbl_solicitacao_trello_situacao, 0),
                                                 tbl_solicitacao_trello_quadro_nome = IF(tbl_solicitacao_trello_link = VALUES(tbl_solicitacao_trello_link), tbl_solicitacao_trello_quadro_nome, NULL),
                                                 tbl_solicitacao_trello_lista_nome = IF(tbl_solicitacao_trello_link = VALUES(tbl_solicitacao_trello_link), tbl_solicitacao_trello_lista_nome, NULL),
                                                 tbl_solicitacao_trello_finalizado_em = IF(tbl_solicitacao_trello_link = VALUES(tbl_solicitacao_trello_link), tbl_solicitacao_trello_finalizado_em, NULL),
                                                 tbl_solicitacao_trello_conferido_em = IF(tbl_solicitacao_trello_link = VALUES(tbl_solicitacao_trello_link), tbl_solicitacao_trello_conferido_em, NULL),
                                                 tbl_solicitacao_trello_webhook_id = IF(tbl_solicitacao_trello_link = VALUES(tbl_solicitacao_trello_link), tbl_solicitacao_trello_webhook_id, NULL),
                                                 tbl_solicitacao_trello_link = VALUES(tbl_solicitacao_trello_link),
                                                 tbl_solicitacao_trello_descricao = VALUES(tbl_solicitacao_trello_descricao),
                                                 tbl_solicitacao_trello_incluido_em = VALUES(tbl_solicitacao_trello_incluido_em),
                                                 tbl_solicitacao_trello_incluido_por = VALUES(tbl_solicitacao_trello_incluido_por),
                                                 tbl_solicitacao_trello_lixeira = 0");
        $descricao_gravada = mb_substr($descricao, 0, 500);
        mysqli_stmt_bind_param($st, 'siissss', $uuid, $resumo_id, $fazenda, $descricao_gravada, $link, $agora, $usuario_nome);
        mysqli_stmt_execute($st);
        mysqli_stmt_close($st);

        mysqli_commit($conector);
    } catch (Throwable $e) {
        @mysqli_rollback($conector);
        responder(array('ok' => false, 'erro' => 'Não foi possível gravar o link do Trello.'));
    }

    // PHP 7 (servidor) não lança exceção: confere se gravou de fato
    $st = mysqli_prepare($conector, "SELECT tbl_solicitacao_trello_link FROM tbl_solicitacao_trello
                                      WHERE tbl_solicitacao_trello_uuid = ? AND tbl_solicitacao_trello_lixeira = 0");
    if (!$st) {
        responder(array('ok' => false, 'erro' => 'Não foi possível gravar o link do Trello.'));
    }
    mysqli_stmt_bind_param($st, 's', $uuid);
    mysqli_stmt_execute($st);
    mysqli_stmt_bind_result($st, $link_gravado);
    $ok = mysqli_stmt_fetch($st) && $link_gravado === $link;
    mysqli_stmt_close($st);

    if (!$ok) {
        responder(array('ok' => false, 'erro' => 'Não foi possível gravar o link do Trello.'));
    }

    responder(array('ok' => true, 'link' => $link));
