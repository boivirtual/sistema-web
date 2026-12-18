<?php
    // Saúde Animal (form_rel_saude_animal.php): lê os remédios aplicados (tbl_resumo_diario_remedios) da
    // tbl_resumo_diario da fazenda no período, um item por linha.
    // POST: fazenda (tbl_pessoa_id), inicio e fim (AAAA-MM-DD)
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

    $st = mysqli_prepare($conector, "SELECT tbl_resumo_diario_data, tbl_resumo_diario_remedios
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
    mysqli_stmt_bind_result($st, $data, $remedios_json);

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

            // Sintomas: lista escolhida no app; "Outro" vira "Outro (o que foi digitado)"
            $sintomas = array();
            if (isset($r['sintomas']) && is_array($r['sintomas'])) {
                foreach ($r['sintomas'] as $s) {
                    if (!is_scalar($s) || trim((string) $s) === '') {
                        continue;
                    }
                    $s = trim((string) $s);
                    $outro = campo_texto($r, 'sintoma_outro');
                    if ($s === 'Outro' && $outro !== '') {
                        $s = 'Outro (' . $outro . ')';
                    }
                    $sintomas[] = $s;
                }
            }

            $remedios[] = array(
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
