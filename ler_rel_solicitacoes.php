<?php
    // Solicitações (form_rel_solicitacoes.php): lê os pedidos (tbl_resumo_diario_pedidos) da tbl_resumo_diario
    // da fazenda no período, um item por linha.
    // POST: fazenda (tbl_pessoa_id), inicio e fim (AAAA-MM-DD)
    // Retorno JSON: { ok, solicitacoes: [ {resumo_id, item, data, tipo, descricao, quantidade, urgencia, urgencia_descricao} ] }
    //   resumo_id + item (posição do pedido dentro do resumo) identificam cada solicitação, para amarrar o link
    //   do Trello mais à frente.
    @ session_start();
    include "conecta_mysql.inc";

    header('Content-Type: application/json; charset=utf-8');

    function responder($dados) {
        echo json_encode($dados);
        exit;
    }

    if (!isset($_SESSION['id_usuario'])) {
        responder(array('ok' => false, 'erro' => 'Sessão expirada.'));
    }

    $fazenda = isset($_POST['fazenda']) ? (int) $_POST['fazenda'] : 0;
    $inicio  = isset($_POST['inicio']) ? (string) $_POST['inicio'] : '';
    $fim     = isset($_POST['fim']) ? (string) $_POST['fim'] : '';

    $data_valida = '/^\d{4}-\d{2}-\d{2}$/';
    if ($fazenda <= 0 || !preg_match($data_valida, $inicio) || !preg_match($data_valida, $fim)) {
        responder(array('ok' => false, 'erro' => 'Filtro inválido.'));
    }

    // Só deixa consultar fazenda liberada para o usuário logado (mesma regra de ler_rel_fazenda.php)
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

    $st = mysqli_prepare($conector, "SELECT tbl_resumo_diario_id, tbl_resumo_diario_data, tbl_resumo_diario_pedidos
                                       FROM tbl_resumo_diario
                                      WHERE tbl_resumo_diario_fazenda = ?
                                        AND tbl_resumo_diario_data BETWEEN ? AND ?
                                        AND tbl_resumo_diario_lixeira = 0
                                      ORDER BY tbl_resumo_diario_data DESC, tbl_resumo_diario_id DESC");
    if (!$st) {
        responder(array('ok' => false, 'erro' => 'Falha ao consultar o resumo diário.'));
    }
    mysqli_stmt_bind_param($st, 'iss', $fazenda, $inicio, $fim);
    mysqli_stmt_execute($st);
    mysqli_stmt_bind_result($st, $resumo_id, $data, $pedidos);

    // Campo do pedido como texto (o app grava em JSON [{tipo, produto, descricao, quantidade, urgencia, ...}, ...])
    function campo_texto($pedido, $campo) {
        return isset($pedido[$campo]) && is_scalar($pedido[$campo]) ? trim((string) $pedido[$campo]) : '';
    }

    $solicitacoes = array();

    while (mysqli_stmt_fetch($st)) {
        $lista = json_decode((string) $pedidos, true);
        if (!is_array($lista)) {
            continue;
        }

        foreach ($lista as $indice => $p) {
            if (!is_array($p)) {
                continue;
            }

            // Descrição: o texto digitado; sem ele, o produto escolhido (o "Outro" do app não conta como nome)
            $descricao = campo_texto($p, 'descricao');
            if ($descricao === '') {
                $produto = campo_texto($p, 'produto');
                $descricao = ($produto !== '' && $produto !== 'Outro') ? $produto : '';
            }

            $solicitacoes[] = array(
                'resumo_id'          => (int) $resumo_id,
                'item'               => (int) $indice,
                'data'               => $data,
                'tipo'               => campo_texto($p, 'tipo'),
                'descricao'          => $descricao,
                'quantidade'         => campo_texto($p, 'quantidade'),
                'urgencia'           => campo_texto($p, 'urgencia'),
                'urgencia_descricao' => campo_texto($p, 'urgencia_descricao'),
                // Código único do pedido (gerado pelo app; pedido antigo pode vir sem — recebe ao gravar o link)
                'uuid'               => campo_texto($p, 'uuid'),
                // Link do card no Trello (tbl_solicitacao_trello, preenchido abaixo);
                // vazio = a tela mostra o botão "Enviar p/ Trello"
                'link_trello'        => ''
            );
        }
    }
    mysqli_stmt_close($st);

    // Links do Trello dos pedidos listados, pelo uuid
    $uuids = array();
    foreach ($solicitacoes as $s) {
        if ($s['uuid'] !== '') {
            $uuids[] = $s['uuid'];
        }
    }

    if (count($uuids) > 0) {
        $links = array();
        // try: no PHP 8 o mysqli lança exceção se a tabela ainda não existir; aí a tela só fica sem os links
        try {
            $st = mysqli_prepare($conector, "SELECT tbl_solicitacao_trello_uuid, tbl_solicitacao_trello_link
                                               FROM tbl_solicitacao_trello
                                              WHERE tbl_solicitacao_trello_lixeira = 0
                                                AND tbl_solicitacao_trello_uuid IN (" . implode(',', array_fill(0, count($uuids), '?')) . ")");
            if ($st) {
                mysqli_stmt_bind_param($st, str_repeat('s', count($uuids)), ...$uuids);
                mysqli_stmt_execute($st);
                mysqli_stmt_bind_result($st, $link_uuid, $link);
                while (mysqli_stmt_fetch($st)) {
                    $links[$link_uuid] = $link;
                }
                mysqli_stmt_close($st);
            }
        } catch (Throwable $e) {
            $links = array();
        }

        foreach ($solicitacoes as $i => $s) {
            if ($s['uuid'] !== '' && isset($links[$s['uuid']])) {
                $solicitacoes[$i]['link_trello'] = $links[$s['uuid']];
            }
        }
    }

    responder(array('ok' => true, 'solicitacoes' => $solicitacoes));
