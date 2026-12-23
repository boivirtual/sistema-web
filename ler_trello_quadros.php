<?php
    // Parâmetros > Trello por Fazenda: quadros e listas abertos que a chave do Trello enxerga, e a configuração geral.
    // Retorno JSON: { ok, conectado, conta, quadros: [ {id, nome, listas: [ {id, nome} ]} ], geral: {...}, erro }
    //   conectado = false quando a chave não está configurada ou foi recusada (a tela avisa e só mostra o que está gravado)
    @ session_start();
    include "conecta_mysql.inc";
    require_once "funcao_trello.php";

    header('Content-Type: application/json; charset=utf-8');

    function responder($dados) {
        echo json_encode($dados);
        exit;
    }

    $array_parametros = isset($_SESSION['menu_parametros']) ? explode('!', $_SESSION['menu_parametros']) : array();
    if (empty($array_parametros[25])) {
        responder(array('ok' => false, 'erro' => 'Você não tem acesso a esse programa.'));
    }

    $geral = trello_parametros($conector);

    $cred = trello_credenciais(isset($_SESSION['id_cliente']) ? $_SESSION['id_cliente'] : '');
    if ($cred === null) {
        responder(array('ok' => true, 'conectado' => false, 'quadros' => array(), 'geral' => $geral,
                        'erro' => 'A chave do Trello ainda não foi configurada no servidor (arquivo trello_credenciais.php).'));
    }

    $conta = trello_api($cred, 'GET', '/members/me', array('fields' => 'fullName,username'));
    if (!$conta['ok']) {
        responder(array('ok' => true, 'conectado' => false, 'quadros' => array(), 'geral' => $geral, 'erro' => $conta['erro']));
    }

    $r = trello_api($cred, 'GET', '/members/me/boards', array(
        'filter' => 'open', 'fields' => 'name', 'lists' => 'open', 'list_fields' => 'name'
    ));
    if (!$r['ok'] || !is_array($r['dados'])) {
        responder(array('ok' => true, 'conectado' => false, 'quadros' => array(), 'geral' => $geral, 'erro' => $r['erro']));
    }

    $quadros = array();
    foreach ($r['dados'] as $q) {
        if (!isset($q['id'], $q['name'])) {
            continue;
        }
        $listas = array();
        foreach (isset($q['lists']) && is_array($q['lists']) ? $q['lists'] : array() as $l) {
            if (isset($l['id'], $l['name'])) {
                $listas[] = array('id' => (string) $l['id'], 'nome' => (string) $l['name']);
            }
        }
        $quadros[] = array('id' => (string) $q['id'], 'nome' => (string) $q['name'], 'listas' => $listas);
    }

    $nome_conta = isset($conta['dados']['fullName']) ? (string) $conta['dados']['fullName'] : '';
    if (isset($conta['dados']['username'])) {
        $nome_conta .= ' (@' . $conta['dados']['username'] . ')';
    }

    responder(array('ok' => true, 'conectado' => true, 'conta' => trim($nome_conta), 'quadros' => $quadros, 'geral' => $geral));
