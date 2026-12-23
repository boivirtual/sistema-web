<?php
// Gravação de Parâmetros > Dias Esperados de Trabalho (form_tabela_dias_esperados.php)
// tipo_gravacao: 0 = incluir, 1 = alterar, 2 = enviar para lixeira
// Um mês/ano só pode ter um registro ativo (a lixeira é lógica, então a regra fica aqui e não num índice único).
include "conecta_mysql.inc";

header('Content-type: application/json');

function responder($dados) {
    echo json_encode($dados);
    exit;
}

@ session_start();

// Mesma permissão da tela (Menu Parâmetros, posição 24)
$array_parametros = isset($_SESSION['menu_parametros']) ? explode("!", $_SESSION['menu_parametros']) : array();
if (empty($array_parametros[24])) {
    responder(array('error' => true, 'message' => 'Você não tem acesso a esse programa.'));
}

$nomeusuario  = isset($_SESSION['nome_usuario']) ? (string) $_SESSION['nome_usuario'] : '';
$tipo_gravacao = isset($_POST['tipo_gravacao']) ? (int) $_POST['tipo_gravacao'] : 0;
$codigo       = isset($_POST['codigo_conta']) ? (int) $_POST['codigo_conta'] : 0;
$ano          = isset($_POST['ano']) ? (int) $_POST['ano'] : 0;
$mes          = isset($_POST['mes']) ? (int) $_POST['mes'] : 0;
$dias         = isset($_POST['dias']) ? (int) $_POST['dias'] : 0;
$data_sistema = date("Y-m-d H:i:s");

mysqli_report(MYSQLI_REPORT_OFF);

// Enviar para lixeira
if ($tipo_gravacao == 2) {
    $st = mysqli_prepare($conector, "UPDATE tbl_dias_esperados
                                        SET tbl_dias_esperados_lixeira = 1,
                                            tbl_dias_esperados_excluido_em = ?,
                                            tbl_dias_esperados_excluido_por = ?
                                      WHERE tbl_dias_esperados_id = ?");
    mysqli_stmt_bind_param($st, 'ssi', $data_sistema, $nomeusuario, $codigo);
    if (!mysqli_stmt_execute($st)) {
        responder(array('error' => true, 'message' => 'Ocorreu um erro ao enviar o registro para a lixeira.'));
    }
    responder(array('success' => true, 'message' => 'Registro enviado para lixeira com sucesso.'));
}

// Incluir / alterar: conferências
if ($ano < 2000 || $ano > 2100) {
    responder(array('error' => true, 'message' => 'Informe o Ano (entre 2000 e 2100).'));
}
if ($mes < 1 || $mes > 12) {
    responder(array('error' => true, 'message' => 'Informe o Mês.'));
}
$dias_no_mes = (int) date("t", mktime(0, 0, 0, $mes, 1, $ano));
if ($dias < 1 || $dias > $dias_no_mes) {
    responder(array('error' => true, 'message' => 'Informe os Dias Esperados (de 1 a ' . $dias_no_mes . ' nesse mês).'));
}

// O mesmo mês/ano não pode ser cadastrado duas vezes (na alteração, ignora o próprio registro)
$id_ignorar = ($tipo_gravacao == 1) ? $codigo : 0;
$st = mysqli_prepare($conector, "SELECT tbl_dias_esperados_id
                                   FROM tbl_dias_esperados
                                  WHERE tbl_dias_esperados_ano = ?
                                    AND tbl_dias_esperados_mes = ?
                                    AND tbl_dias_esperados_lixeira = 0
                                    AND tbl_dias_esperados_id <> ?
                                  LIMIT 1");
mysqli_stmt_bind_param($st, 'iii', $ano, $mes, $id_ignorar);
mysqli_stmt_execute($st);
mysqli_stmt_store_result($st);
if (mysqli_stmt_num_rows($st) > 0) {
    responder(array('error' => true, 'message' => 'Esse mês/ano já está cadastrado. Use o Editar do registro que já existe.'));
}
mysqli_stmt_close($st);

if ($tipo_gravacao == 1) {
    $st = mysqli_prepare($conector, "UPDATE tbl_dias_esperados
                                        SET tbl_dias_esperados_ano = ?,
                                            tbl_dias_esperados_mes = ?,
                                            tbl_dias_esperados_dias = ?,
                                            tbl_dias_esperados_alterado_em = ?,
                                            tbl_dias_esperados_alterado_por = ?
                                      WHERE tbl_dias_esperados_id = ?
                                        AND tbl_dias_esperados_lixeira = 0");
    mysqli_stmt_bind_param($st, 'iiissi', $ano, $mes, $dias, $data_sistema, $nomeusuario, $codigo);
    if (!mysqli_stmt_execute($st)) {
        responder(array('error' => true, 'message' => 'Ocorreu um erro na alteração.'));
    }
    responder(array('success' => true, 'message' => 'Registro alterado com sucesso.'));
}

$st = mysqli_prepare($conector, "INSERT INTO tbl_dias_esperados
                                    (tbl_dias_esperados_ano, tbl_dias_esperados_mes, tbl_dias_esperados_dias,
                                     tbl_dias_esperados_incluido_em, tbl_dias_esperados_incluido_por, tbl_dias_esperados_lixeira)
                                 VALUES (?, ?, ?, ?, ?, 0)");
mysqli_stmt_bind_param($st, 'iiiss', $ano, $mes, $dias, $data_sistema, $nomeusuario);
if (!mysqli_stmt_execute($st)) {
    responder(array('error' => true, 'message' => 'Ocorreu um erro na gravação.'));
}
responder(array('success' => true, 'message' => 'Registro incluído com sucesso.'));
