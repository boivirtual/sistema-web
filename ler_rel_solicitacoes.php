<?php
    // Solicitações (form_rel_solicitacoes.php): lê os pedidos (tbl_resumo_diario_pedidos) da tbl_resumo_diario
    // da fazenda no período, um item por linha.
    // POST: fazendas (tbl_pessoa_id, uma ou várias separadas por vírgula), inicio e fim (AAAA-MM-DD)
    // Cada linha traz "fazenda" (tbl_pessoa_id) para a tela mostrar o nome quando houver mais de uma fazenda.
    // Retorno JSON: { ok, solicitacoes: [ {resumo_id, item, data, tipo, descricao, quantidade, urgencia, urgencia_descricao} ] }
    //   resumo_id + item (posição do pedido dentro do resumo) identificam cada solicitação, para amarrar o link
    //   do Trello mais à frente.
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

    // fazendas: uma ou várias, separadas por vírgula (tbl_pessoa_id)
    $fazendas = array();
    foreach (explode(',', isset($_POST['fazendas']) ? (string) $_POST['fazendas'] : '') as $value) {
        $value = (int) trim($value);
        if ($value > 0 && !in_array($value, $fazendas)) {
            $fazendas[] = $value;
        }
    }
    $inicio  = isset($_POST['inicio']) ? (string) $_POST['inicio'] : '';
    $fim     = isset($_POST['fim']) ? (string) $_POST['fim'] : '';

    $data_valida = '/^\d{4}-\d{2}-\d{2}$/';
    if (count($fazendas) == 0 || count($fazendas) > 200 || !preg_match($data_valida, $inicio) || !preg_match($data_valida, $fim)) {
        responder(array('ok' => false, 'erro' => 'Filtro inválido.'));
    }

    // Só deixa consultar fazendas liberadas para o usuário logado (mesma regra de ler_rel_fazenda.php):
    // se alguma das escolhidas não for liberada, a consulta toda é recusada
    $codigo_usuario = (int) $_SESSION['id_usuario'];
    $liberadas = array();

    $query_usuario = mysqli_query($conector_acesso, "SELECT local_usuario FROM usuario
                                                     WHERE id_usuario = $codigo_usuario AND lixeira_usuario = 0");
    if ($query_usuario && ($reg_usuario = mysqli_fetch_assoc($query_usuario))) {
        foreach (explode(',', $reg_usuario['local_usuario']) as $value) {
            $liberadas[] = (int) trim($value);
        }
    }

    if (count(array_diff($fazendas, $liberadas)) > 0) {
        responder(array('ok' => false, 'erro' => 'Fazenda não liberada para o usuário.'));
    }

    $marcadores = implode(',', array_fill(0, count($fazendas), '?'));

    $st = mysqli_prepare($conector, "SELECT tbl_resumo_diario_fazenda, tbl_resumo_diario_id, tbl_resumo_diario_data, tbl_resumo_diario_pedidos
                                       FROM tbl_resumo_diario
                                      WHERE tbl_resumo_diario_fazenda IN ($marcadores)
                                        AND tbl_resumo_diario_data BETWEEN ? AND ?
                                        AND tbl_resumo_diario_lixeira = 0
                                      ORDER BY tbl_resumo_diario_data DESC, tbl_resumo_diario_fazenda, tbl_resumo_diario_id DESC");
    if (!$st) {
        responder(array('ok' => false, 'erro' => 'Falha ao consultar o resumo diário.'));
    }
    mysqli_stmt_bind_param($st, str_repeat('i', count($fazendas)) . 'ss', ...array_merge($fazendas, array($inicio, $fim)));
    mysqli_stmt_execute($st);
    mysqli_stmt_bind_result($st, $fazenda_linha, $resumo_id, $data, $pedidos);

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
                'fazenda'            => (int) $fazenda_linha,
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
                'link_trello'        => '',
                // Cartão do Trello (preenchido abaixo): número (ex.: CB 619) e situação (funcao_trello.php, TRELLO_SIT_*)
                'trello_numero'      => '',
                'trello_situacao'    => 0,
                'trello_quadro'      => '',
                'trello_lista'       => '',
                'trello_finalizado'  => ''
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
            $st = mysqli_prepare($conector, "SELECT tbl_solicitacao_trello_uuid, tbl_solicitacao_trello_link,
                                                    tbl_solicitacao_trello_numero, tbl_solicitacao_trello_situacao,
                                                    tbl_solicitacao_trello_quadro_nome, tbl_solicitacao_trello_lista_nome,
                                                    tbl_solicitacao_trello_finalizado_em
                                               FROM tbl_solicitacao_trello
                                              WHERE tbl_solicitacao_trello_lixeira = 0
                                                AND tbl_solicitacao_trello_uuid IN (" . implode(',', array_fill(0, count($uuids), '?')) . ")");
            if ($st) {
                mysqli_stmt_bind_param($st, str_repeat('s', count($uuids)), ...$uuids);
                mysqli_stmt_execute($st);
                mysqli_stmt_bind_result($st, $link_uuid, $link, $t_numero, $t_situacao, $t_quadro, $t_lista, $t_finalizado);
                while (mysqli_stmt_fetch($st)) {
                    $links[$link_uuid] = array(
                        'link_trello'       => (string) $link,
                        'trello_numero'     => (string) $t_numero,
                        'trello_situacao'   => (int) $t_situacao,
                        'trello_quadro'     => (string) $t_quadro,
                        'trello_lista'      => (string) $t_lista,
                        'trello_finalizado' => $t_finalizado ? date('d/m/Y', strtotime($t_finalizado)) : ''
                    );
                }
                mysqli_stmt_close($st);
            }
        } catch (Throwable $e) {
            $links = array();
        }

        foreach ($solicitacoes as $i => $s) {
            if ($s['uuid'] !== '' && isset($links[$s['uuid']])) {
                $solicitacoes[$i] = array_merge($solicitacoes[$i], $links[$s['uuid']]);
            }
        }
    }

    // Para a janela "Criar cartão no Trello": se a ligação está configurada, modo teste e, por fazenda,
    // a sigla, a lista e o próximo número (a prévia do título; o número de verdade é pego ao criar)
    $trello = array('chave' => trello_credenciais(isset($_SESSION['id_cliente']) ? $_SESSION['id_cliente'] : '') !== null,
                    'modo_teste' => 1, 'fazendas' => new stdClass());
    try {
        $param = trello_parametros($conector);
        $trello['modo_teste'] = (int) $param['modo_teste'];
        $trello['tem_finalizados'] = $param['final_lista_id'] !== '';

        $st = mysqli_prepare($conector, "SELECT tbl_trello_fazenda_fazenda, tbl_trello_fazenda_sigla, tbl_trello_fazenda_quadro_nome,
                                                tbl_trello_fazenda_lista_nome, tbl_trello_fazenda_proximo_numero
                                           FROM tbl_trello_fazenda
                                          WHERE tbl_trello_fazenda_lixeira = 0 AND tbl_trello_fazenda_fazenda IN ($marcadores)");
        if ($st) {
            mysqli_stmt_bind_param($st, str_repeat('i', count($fazendas)), ...$fazendas);
            mysqli_stmt_execute($st);
            mysqli_stmt_bind_result($st, $c_fazenda, $c_sigla, $c_quadro, $c_lista, $c_proximo);
            $config = array();
            while (mysqli_stmt_fetch($st)) {
                $config[(string) (int) $c_fazenda] = array('sigla' => (string) $c_sigla, 'quadro' => (string) $c_quadro,
                                                           'lista' => (string) $c_lista, 'proximo' => (int) $c_proximo);
            }
            mysqli_stmt_close($st);
            if (count($config)) {
                $trello['fazendas'] = $config;
            }
        }
    } catch (Throwable $e) {
        // tabelas do Trello ainda não criadas: a tela só oferece colar o link
    }

    responder(array('ok' => true, 'solicitacoes' => $solicitacoes, 'trello' => $trello));
