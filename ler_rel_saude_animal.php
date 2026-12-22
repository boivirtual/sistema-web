<?php
    // Saúde Animal (form_rel_saude_animal.php): lê os remédios aplicados (tbl_resumo_diario_remedios) da
    // tbl_resumo_diario da fazenda no período, um item por linha.
    // POST: fazendas (tbl_pessoa_id, uma ou várias separadas por vírgula), inicio e fim (AAAA-MM-DD)
    // Cada linha traz "fazenda" (tbl_pessoa_id) para a tela mostrar o nome quando houver mais de uma fazenda.
    // Retorno JSON: { ok, remedios: [ {data, categoria, qtde, brinco, tipo, produto, sintoma, dose, unidade} ] }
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

    $st = mysqli_prepare($conector, "SELECT tbl_resumo_diario_fazenda, tbl_resumo_diario_data, tbl_resumo_diario_remedios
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
    mysqli_stmt_bind_result($st, $fazenda_linha, $data, $remedios_json);

    // Campo do remédio como texto (o app grava em JSON
    // [{categoria, qtde, brinco, tipo, produto, sintomas: [...], sintoma_outro, dose, unidade}, ...])
    function campo_texto($item, $campo) {
        return isset($item[$campo]) && is_scalar($item[$campo]) ? trim((string) $item[$campo]) : '';
    }

    $remedios = array();

    while (mysqli_stmt_fetch($st)) {
        $lista = json_decode((string) $remedios_json, true);
        if (!is_array($lista)) {
            continue;
        }

        foreach ($lista as $r) {
            if (!is_array($r)) {
                continue;
            }

            // Sintomas: lista escolhida no app; "Outro" vira só o que foi digitado (sem a palavra "Outro")
            $sintomas = array();
            if (isset($r['sintomas']) && is_array($r['sintomas'])) {
                foreach ($r['sintomas'] as $s) {
                    if (!is_scalar($s) || trim((string) $s) === '') {
                        continue;
                    }
                    $s = trim((string) $s);
                    $outro = campo_texto($r, 'sintoma_outro');
                    if ($s === 'Outro' && $outro !== '') {
                        $s = $outro;
                    }
                    $sintomas[] = $s;
                }
            }

            $remedios[] = array(
                'fazenda'   => (int) $fazenda_linha,
                'data'      => $data,
                'categoria' => campo_texto($r, 'categoria'),
                'qtde'      => campo_texto($r, 'qtde'),
                'brinco'    => campo_texto($r, 'brinco'),
                'tipo'      => campo_texto($r, 'tipo'),
                'produto'   => campo_texto($r, 'produto'),
                'sintoma'   => implode(', ', $sintomas),
                'dose'      => campo_texto($r, 'dose'),
                'unidade'   => campo_texto($r, 'unidade')
            );
        }
    }
    mysqli_stmt_close($st);

    responder(array('ok' => true, 'remedios' => $remedios));
