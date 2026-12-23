<?php
    // Horas Trabalhadas (form_rel_horas_trabalhadas.php), Resumo Mensal: grava a "Obs do Mês" de um funcionário,
    // digitada direto na célula (gravação ao sair dela). Tabela tbl_horas_obs_mes.
    // POST: fazenda, funcionario_id (0 = sem id no JSON da equipe; liga pelo nome), funcionario (nome), ano, mes, texto
    // Texto vazio manda a observação para a lixeira lógica.
    // Quem pode gravar: quem pode abrir o relatório (mesma permissão da tela) e só em fazenda liberada para o usuário.
    // Retorno JSON: { ok, texto, gravado_em, gravado_por } ou { ok: false, erro }
    @ session_start();
    include "conecta_mysql.inc";

    header('Content-Type: application/json; charset=utf-8');

    function responder($dados) {
        echo json_encode($dados);
        exit;
    }

    if (!isset($_SESSION['id_usuario'])) {
        responder(array('ok' => false, 'erro' => 'Sessão expirada. Entre no sistema de novo.'));
    }

    // Mesma permissão da tela (Relatórios, posição 0)
    $array_relatorios = isset($_SESSION['menu_relatorios']) ? explode('!', $_SESSION['menu_relatorios']) : array();
    if (empty($array_relatorios[0])) {
        responder(array('ok' => false, 'erro' => 'Você não tem acesso a esse relatório.'));
    }

    $fazenda        = isset($_POST['fazenda']) ? (int) $_POST['fazenda'] : 0;
    $funcionario_id = isset($_POST['funcionario_id']) ? max(0, (int) $_POST['funcionario_id']) : 0;
    $funcionario    = isset($_POST['funcionario']) ? trim((string) $_POST['funcionario']) : '';
    $ano            = isset($_POST['ano']) ? (int) $_POST['ano'] : 0;
    $mes            = isset($_POST['mes']) ? (int) $_POST['mes'] : 0;
    $texto          = isset($_POST['texto']) ? trim(preg_replace('/\s+/u', ' ', (string) $_POST['texto'])) : '';
    // A conexão com o banco é utf8 de 3 bytes: emoji e outros símbolos de 4 bytes não passam e derrubariam a gravação
    $texto = trim(preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', $texto));

    if ($fazenda <= 0 || $ano < 2000 || $ano > 2100 || $mes < 1 || $mes > 12 || ($funcionario_id == 0 && $funcionario === '')) {
        responder(array('ok' => false, 'erro' => 'Dados inválidos.'));
    }
    if (mb_strlen($texto, 'UTF-8') > 500) {
        responder(array('ok' => false, 'erro' => 'A Obs do Mês pode ter no máximo 500 caracteres.'));
    }
    $funcionario = mb_substr($funcionario, 0, 100, 'UTF-8');

    // Fazenda liberada para o usuário logado (mesma regra de ler_rel_horas_trabalhadas.php)
    $codigo_usuario = (int) $_SESSION['id_usuario'];
    $liberadas = array();
    $query_usuario = mysqli_query($conector_acesso, "SELECT local_usuario FROM usuario
                                                     WHERE id_usuario = $codigo_usuario AND lixeira_usuario = 0");
    if ($query_usuario && ($reg_usuario = mysqli_fetch_assoc($query_usuario))) {
        foreach (explode(',', $reg_usuario['local_usuario']) as $value) {
            $liberadas[] = (int) trim($value);
        }
    }
    if (!in_array($fazenda, $liberadas)) {
        responder(array('ok' => false, 'erro' => 'Fazenda não liberada para o usuário.'));
    }

    mysqli_report(MYSQLI_REPORT_OFF);

    $nomeusuario  = isset($_SESSION['nome_usuario']) ? mb_substr((string) $_SESSION['nome_usuario'], 0, 30, 'UTF-8') : '';
    $data_sistema = date('Y-m-d H:i:s');

    // Observação ativa que já existe para fazenda + funcionário + mês/ano (sem id, procura pelo nome)
    $sql_busca = "SELECT tbl_horas_obs_mes_id
                    FROM tbl_horas_obs_mes
                   WHERE tbl_horas_obs_mes_fazenda = ?
                     AND tbl_horas_obs_mes_funcionario = ?
                     AND tbl_horas_obs_mes_ano = ?
                     AND tbl_horas_obs_mes_mes = ?
                     AND tbl_horas_obs_mes_lixeira = 0"
               . ($funcionario_id == 0 ? " AND tbl_horas_obs_mes_funcionario_nome = ?" : "")
               . " ORDER BY tbl_horas_obs_mes_id DESC LIMIT 1";
    $st = mysqli_prepare($conector, $sql_busca);
    if (!$st) {
        responder(array('ok' => false, 'erro' => 'Falha ao gravar a observação.'));
    }
    if ($funcionario_id == 0) {
        mysqli_stmt_bind_param($st, 'iiiis', $fazenda, $funcionario_id, $ano, $mes, $funcionario);
    } else {
        mysqli_stmt_bind_param($st, 'iiii', $fazenda, $funcionario_id, $ano, $mes);
    }
    mysqli_stmt_execute($st);
    mysqli_stmt_bind_result($st, $id_existente);
    $id = mysqli_stmt_fetch($st) ? (int) $id_existente : 0;
    mysqli_stmt_close($st);

    if ($texto === '') {
        // Apagou o texto: a observação vai para a lixeira
        if ($id > 0) {
            $st = mysqli_prepare($conector, "UPDATE tbl_horas_obs_mes
                                                SET tbl_horas_obs_mes_lixeira = 1,
                                                    tbl_horas_obs_mes_excluido_em = ?,
                                                    tbl_horas_obs_mes_excluido_por = ?
                                              WHERE tbl_horas_obs_mes_id = ?");
            mysqli_stmt_bind_param($st, 'ssi', $data_sistema, $nomeusuario, $id);
            if (!mysqli_stmt_execute($st)) {
                responder(array('ok' => false, 'erro' => 'Falha ao apagar a observação.'));
            }
        }
        responder(array('ok' => true, 'texto' => '', 'gravado_em' => '', 'gravado_por' => ''));
    }

    if ($id > 0) {
        $st = mysqli_prepare($conector, "UPDATE tbl_horas_obs_mes
                                            SET tbl_horas_obs_mes_texto = ?,
                                                tbl_horas_obs_mes_funcionario_nome = ?,
                                                tbl_horas_obs_mes_alterado_em = ?,
                                                tbl_horas_obs_mes_alterado_por = ?
                                          WHERE tbl_horas_obs_mes_id = ?");
        mysqli_stmt_bind_param($st, 'ssssi', $texto, $funcionario, $data_sistema, $nomeusuario, $id);
    } else {
        $st = mysqli_prepare($conector, "INSERT INTO tbl_horas_obs_mes
                                            (tbl_horas_obs_mes_fazenda, tbl_horas_obs_mes_funcionario, tbl_horas_obs_mes_funcionario_nome,
                                             tbl_horas_obs_mes_ano, tbl_horas_obs_mes_mes, tbl_horas_obs_mes_texto,
                                             tbl_horas_obs_mes_incluido_em, tbl_horas_obs_mes_incluido_por, tbl_horas_obs_mes_lixeira)
                                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0)");
        mysqli_stmt_bind_param($st, 'iisiisss', $fazenda, $funcionario_id, $funcionario, $ano, $mes, $texto, $data_sistema, $nomeusuario);
    }
    if (!$st || !mysqli_stmt_execute($st)) {
        responder(array('ok' => false, 'erro' => 'Falha ao gravar a observação.'));
    }

    responder(array('ok' => true, 'texto' => $texto, 'gravado_em' => date('d/m/Y H:i', strtotime($data_sistema)), 'gravado_por' => $nomeusuario));
