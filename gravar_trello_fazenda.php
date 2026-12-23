<?php
// Gravação de Parâmetros > Trello por Fazenda (form_tabela_trello_fazenda.php)
// tipo_gravacao: 0 = incluir, 1 = alterar, 2 = enviar para lixeira, 5 = configuração geral (lista de finalizados e modo teste)
// Uma fazenda só pode ter um cadastro ativo; a sigla também não pode se repetir (cada sigla tem a sua sequência).
include "conecta_mysql.inc";

header('Content-type: application/json');

function responder($dados) {
    echo json_encode($dados);
    exit;
}

function texto_post($campo, $max) {
    $v = isset($_POST[$campo]) ? trim((string) $_POST[$campo]) : '';
    return mb_substr($v, 0, $max, 'UTF-8');
}

@ session_start();

// Mesma permissão da tela (Menu Parâmetros, posição 25)
$array_parametros = isset($_SESSION['menu_parametros']) ? explode("!", $_SESSION['menu_parametros']) : array();
if (empty($array_parametros[25])) {
    responder(array('error' => true, 'message' => 'Você não tem acesso a esse programa.'));
}

mysqli_report(MYSQLI_REPORT_OFF);

$nomeusuario   = isset($_SESSION['nome_usuario']) ? mb_substr((string) $_SESSION['nome_usuario'], 0, 30, 'UTF-8') : '';
$tipo_gravacao = isset($_POST['tipo_gravacao']) ? (int) $_POST['tipo_gravacao'] : 0;
$codigo        = isset($_POST['codigo_conta']) ? (int) $_POST['codigo_conta'] : 0;
$data_sistema  = date("Y-m-d H:i:s");

$id_trello = '/^[0-9a-f]{24}$/';   // formato dos ids do Trello

// Configuração geral (linha 1 de tbl_trello_parametro)
if ($tipo_gravacao == 5) {
    $quadro_id   = texto_post('final_quadro_id', 24);
    $quadro_nome = texto_post('final_quadro_nome', 150);
    $lista_id    = texto_post('final_lista_id', 24);
    $lista_nome  = texto_post('final_lista_nome', 150);
    $modo_teste  = !empty($_POST['modo_teste']) ? 1 : 0;

    if (!preg_match($id_trello, $quadro_id) || !preg_match($id_trello, $lista_id)) {
        responder(array('error' => true, 'message' => 'Escolha o Quadro e a Lista de Finalizados.'));
    }

    $st = mysqli_prepare($conector, "INSERT INTO tbl_trello_parametro
                                        (tbl_trello_parametro_id, tbl_trello_parametro_final_quadro_id, tbl_trello_parametro_final_quadro_nome,
                                         tbl_trello_parametro_final_lista_id, tbl_trello_parametro_final_lista_nome,
                                         tbl_trello_parametro_modo_teste, tbl_trello_parametro_alterado_em, tbl_trello_parametro_alterado_por)
                                     VALUES (1, ?, ?, ?, ?, ?, ?, ?)
                                     ON DUPLICATE KEY UPDATE
                                        tbl_trello_parametro_final_quadro_id = VALUES(tbl_trello_parametro_final_quadro_id),
                                        tbl_trello_parametro_final_quadro_nome = VALUES(tbl_trello_parametro_final_quadro_nome),
                                        tbl_trello_parametro_final_lista_id = VALUES(tbl_trello_parametro_final_lista_id),
                                        tbl_trello_parametro_final_lista_nome = VALUES(tbl_trello_parametro_final_lista_nome),
                                        tbl_trello_parametro_modo_teste = VALUES(tbl_trello_parametro_modo_teste),
                                        tbl_trello_parametro_alterado_em = VALUES(tbl_trello_parametro_alterado_em),
                                        tbl_trello_parametro_alterado_por = VALUES(tbl_trello_parametro_alterado_por)");
    if (!$st) {
        responder(array('error' => true, 'message' => 'Ocorreu um erro na gravação.'));
    }
    mysqli_stmt_bind_param($st, 'ssssiss', $quadro_id, $quadro_nome, $lista_id, $lista_nome, $modo_teste, $data_sistema, $nomeusuario);
    if (!mysqli_stmt_execute($st)) {
        responder(array('error' => true, 'message' => 'Ocorreu um erro na gravação.'));
    }
    responder(array('success' => true, 'message' => 'Configuração geral gravada com sucesso.'));
}

// Enviar para lixeira
if ($tipo_gravacao == 2) {
    $st = mysqli_prepare($conector, "UPDATE tbl_trello_fazenda
                                        SET tbl_trello_fazenda_lixeira = 1,
                                            tbl_trello_fazenda_excluido_em = ?,
                                            tbl_trello_fazenda_excluido_por = ?
                                      WHERE tbl_trello_fazenda_id = ?");
    mysqli_stmt_bind_param($st, 'ssi', $data_sistema, $nomeusuario, $codigo);
    if (!mysqli_stmt_execute($st)) {
        responder(array('error' => true, 'message' => 'Ocorreu um erro ao enviar o registro para a lixeira.'));
    }
    responder(array('success' => true, 'message' => 'Registro enviado para lixeira com sucesso.'));
}

// Incluir / alterar: conferências
$fazenda     = isset($_POST['fazenda']) ? (int) $_POST['fazenda'] : 0;
$sigla       = mb_strtoupper(texto_post('sigla', 10), 'UTF-8');
$quadro_id   = texto_post('quadro_id', 24);
$quadro_nome = texto_post('quadro_nome', 150);
$lista_id    = texto_post('lista_id', 24);
$lista_nome  = texto_post('lista_nome', 150);
$proximo     = isset($_POST['proximo_numero']) ? (int) $_POST['proximo_numero'] : 0;

if ($fazenda <= 0) {
    responder(array('error' => true, 'message' => 'Informe a Fazenda.'));
}
if (!preg_match('/^[A-Z0-9]{1,10}$/', $sigla)) {
    responder(array('error' => true, 'message' => 'Informe a Sigla (só letras e números, sem espaço, até 10).'));
}
if ($proximo < 1 || $proximo > 999999) {
    responder(array('error' => true, 'message' => 'Informe o Próximo Número (de 1 a 999999).'));
}
if (!preg_match($id_trello, $quadro_id) || !preg_match($id_trello, $lista_id)) {
    responder(array('error' => true, 'message' => 'Escolha o Quadro e a Lista dos Cartões Novos.'));
}

// Fazenda e sigla não se repetem entre os cadastros ativos (na alteração, ignora o próprio registro)
$id_ignorar = ($tipo_gravacao == 1) ? $codigo : 0;
$st = mysqli_prepare($conector, "SELECT tbl_trello_fazenda_fazenda, tbl_trello_fazenda_sigla
                                   FROM tbl_trello_fazenda
                                  WHERE tbl_trello_fazenda_lixeira = 0
                                    AND tbl_trello_fazenda_id <> ?
                                    AND (tbl_trello_fazenda_fazenda = ? OR tbl_trello_fazenda_sigla = ?)
                                  LIMIT 1");
mysqli_stmt_bind_param($st, 'iis', $id_ignorar, $fazenda, $sigla);
mysqli_stmt_execute($st);
mysqli_stmt_bind_result($st, $outra_fazenda, $outra_sigla);
if (mysqli_stmt_fetch($st)) {
    mysqli_stmt_close($st);
    if ((int) $outra_fazenda === $fazenda) {
        responder(array('error' => true, 'message' => 'Essa fazenda já está cadastrada. Use o Editar do registro que já existe.'));
    }
    responder(array('error' => true, 'message' => 'A sigla ' . $sigla . ' já é usada por outra fazenda.'));
}
mysqli_stmt_close($st);

if ($tipo_gravacao == 1) {
    $st = mysqli_prepare($conector, "UPDATE tbl_trello_fazenda
                                        SET tbl_trello_fazenda_fazenda = ?,
                                            tbl_trello_fazenda_sigla = ?,
                                            tbl_trello_fazenda_quadro_id = ?,
                                            tbl_trello_fazenda_quadro_nome = ?,
                                            tbl_trello_fazenda_lista_id = ?,
                                            tbl_trello_fazenda_lista_nome = ?,
                                            tbl_trello_fazenda_proximo_numero = ?,
                                            tbl_trello_fazenda_alterado_em = ?,
                                            tbl_trello_fazenda_alterado_por = ?
                                      WHERE tbl_trello_fazenda_id = ?
                                        AND tbl_trello_fazenda_lixeira = 0");
    mysqli_stmt_bind_param($st, 'isssssissi', $fazenda, $sigla, $quadro_id, $quadro_nome, $lista_id, $lista_nome, $proximo,
                           $data_sistema, $nomeusuario, $codigo);
    if (!mysqli_stmt_execute($st)) {
        responder(array('error' => true, 'message' => 'Ocorreu um erro na alteração.'));
    }
    responder(array('success' => true, 'message' => 'Registro alterado com sucesso.'));
}

$st = mysqli_prepare($conector, "INSERT INTO tbl_trello_fazenda
                                    (tbl_trello_fazenda_fazenda, tbl_trello_fazenda_sigla, tbl_trello_fazenda_quadro_id,
                                     tbl_trello_fazenda_quadro_nome, tbl_trello_fazenda_lista_id, tbl_trello_fazenda_lista_nome,
                                     tbl_trello_fazenda_proximo_numero, tbl_trello_fazenda_incluido_em, tbl_trello_fazenda_incluido_por,
                                     tbl_trello_fazenda_lixeira)
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0)");
mysqli_stmt_bind_param($st, 'isssssiss', $fazenda, $sigla, $quadro_id, $quadro_nome, $lista_id, $lista_nome, $proximo,
                       $data_sistema, $nomeusuario);
if (!mysqli_stmt_execute($st)) {
    responder(array('error' => true, 'message' => 'Ocorreu um erro na gravação.'));
}
responder(array('success' => true, 'message' => 'Registro incluído com sucesso.'));
