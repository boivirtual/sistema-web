<?php
    // Horas Trabalhadas (form_rel_horas_trabalhadas.php): lê a presença da equipe (tbl_resumo_diario_equipe) da
    // tbl_resumo_diario da fazenda no período, um funcionário por linha.
    // POST: fazenda (tbl_pessoa_id), inicio e fim (AAAA-MM-DD)
    // Retorno JSON: { ok, horas: [ {data, dia_semana, dia_semana_num, funcionario_id, funcionario, presenca, horas, observacoes} ] }
    //   Horas: 8 para Integral, 4 para Meio Período, 0 para as outras (Falta, Folga Combinada).
    //   Observações Gerais são do dia (tbl_resumo_diario_obs_gerais): repetem em cada funcionário do dia.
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

    $st = mysqli_prepare($conector, "SELECT tbl_resumo_diario_data, tbl_resumo_diario_equipe, tbl_resumo_diario_obs_gerais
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
    mysqli_stmt_bind_result($st, $data, $equipe_json, $obs_gerais);

    // Campo do funcionário como texto (o app grava em JSON [{id, nome, presenca}, ...])
    function campo_texto($item, $campo) {
        return isset($item[$campo]) && is_scalar($item[$campo]) ? trim((string) $item[$campo]) : '';
    }

    $dias_semana = array('Domingo', 'Segunda-feira', 'Terça-feira', 'Quarta-feira', 'Quinta-feira', 'Sexta-feira', 'Sábado');
    $horas_presenca = array('Integral' => 8, 'Meio Período' => 4);

    $horas = array();

    while (mysqli_stmt_fetch($st)) {
        $lista = json_decode((string) $equipe_json, true);
        if (!is_array($lista)) {
            continue;
        }

        $dia_semana_num = (int) date('w', strtotime($data));

        foreach ($lista as $f) {
            if (!is_array($f)) {
                continue;
            }

            // Só o primeiro nome do funcionário
            $nome = preg_split('/\s+/u', campo_texto($f, 'nome'));
            $presenca = campo_texto($f, 'presenca');

            $horas[] = array(
                'data'           => $data,
                'dia_semana'     => $dias_semana[$dia_semana_num],
                'dia_semana_num' => $dia_semana_num,
                // id do funcionário: o Resumo Mensal agrupa por ele (dois funcionários com o mesmo primeiro nome não se misturam)
                'funcionario_id' => (int) campo_texto($f, 'id'),
                'funcionario'    => $nome[0],
                'presenca'       => $presenca,
                'horas'          => isset($horas_presenca[$presenca]) ? $horas_presenca[$presenca] : 0,
                'observacoes'    => trim((string) $obs_gerais)
            );
        }
    }
    mysqli_stmt_close($st);

    responder(array('ok' => true, 'horas' => $horas));
