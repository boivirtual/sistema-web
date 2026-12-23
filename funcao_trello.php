<?php
// Funções da integração Solicitações x Trello (roteiro em docs/roteiro_solicitacoes_trello.pdf).
// Usado por: form_tabela_trello_fazenda.php (Parâmetros), criar_cartao_trello.php, conferir_trello_solicitacoes.php,
// trello_webhook.php (aviso automático do Trello), ler_rel_solicitacoes.php.
// Compatível com PHP 7.4 (servidor).

if (!defined('TRELLO_API')) {
    define('TRELLO_API', 'https://api.trello.com/1');
}

// Situação do cartão de uma solicitação (tbl_solicitacao_trello_situacao)
if (!defined('TRELLO_SIT_NAO_CONFERIDO')) {
    define('TRELLO_SIT_NAO_CONFERIDO', 0);
    define('TRELLO_SIT_ABERTO', 1);
    define('TRELLO_SIT_FINALIZADO', 2);
    define('TRELLO_SIT_ARQUIVADO', 3);
    define('TRELLO_SIT_NAO_ENCONTRADO', 4);
}

// Chave do Trello do cliente (trello_credenciais.php, fora do GitHub). null = não configurada.
function trello_credenciais($id_cliente) {
    $arquivo = __DIR__ . '/trello_credenciais.php';
    if (!is_file($arquivo)) {
        return null;
    }
    $todas = include $arquivo;
    $id_cliente = (string) $id_cliente;
    if (!is_array($todas) || !isset($todas[$id_cliente]) || !is_array($todas[$id_cliente])) {
        return null;
    }
    $c = $todas[$id_cliente];
    $key = isset($c['key']) ? trim((string) $c['key']) : '';
    $token = isset($c['token']) ? trim((string) $c['token']) : '';
    if ($key === '' || $token === '') {
        return null;
    }
    return array('key' => $key, 'token' => $token, 'secret' => isset($c['secret']) ? trim((string) $c['secret']) : '');
}

// Mensagem amigável para o código HTTP devolvido pelo Trello
function trello_mensagem_http($http) {
    if ($http == 0) {
        return 'Não foi possível falar com o Trello (sem conexão ou tempo esgotado).';
    }
    if ($http == 401) {
        return 'A chave do Trello foi recusada (inválida, vencida ou sem acesso a esse quadro).';
    }
    if ($http == 404) {
        return 'Não encontrado no Trello (pode ter sido apagado).';
    }
    if ($http == 429) {
        return 'O Trello pediu para esperar um pouco (muitas consultas seguidas). Tente de novo em instantes.';
    }
    return 'O Trello respondeu com erro (' . (int) $http . ').';
}

// Monta a URL com a chave (key/token vão na query, como a documentação do Trello aceita)
function trello_url($cred, $caminho, $params) {
    $params = is_array($params) ? $params : array();
    $params['key'] = $cred['key'];
    $params['token'] = $cred['token'];
    return TRELLO_API . $caminho . '?' . http_build_query($params, '', '&');
}

// Uma chamada à API do Trello.
// Retorno: array('ok' => bool, 'http' => código, 'dados' => JSON decodificado, 'erro' => mensagem)
function trello_api($cred, $metodo, $caminho, $params = array()) {
    $metodo = strtoupper($metodo);
    $url = trello_url($cred, $caminho, $metodo === 'GET' || $metodo === 'DELETE' ? $params : array());
    $corpo = ($metodo === 'GET' || $metodo === 'DELETE') ? null : http_build_query($params, '', '&');

    $http = 0;
    $resposta = false;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $metodo);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
        curl_setopt($ch, CURLOPT_TIMEOUT, 20);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Accept: application/json'));
        if ($corpo !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $corpo);
        }
        $resposta = curl_exec($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
    } else {
        $contexto = stream_context_create(array('http' => array(
            'method' => $metodo,
            'header' => "Accept: application/json\r\n" . ($corpo !== null ? "Content-Type: application/x-www-form-urlencoded\r\n" : ''),
            'content' => $corpo !== null ? $corpo : '',
            'timeout' => 20,
            'ignore_errors' => true
        )));
        $resposta = @file_get_contents($url, false, $contexto);
        if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
            $http = (int) $m[1];
        }
    }

    $dados = ($resposta !== false && $resposta !== '') ? json_decode($resposta, true) : null;
    $ok = $http >= 200 && $http < 300;

    return array('ok' => $ok, 'http' => $http, 'dados' => $dados, 'texto' => is_string($resposta) ? $resposta : '',
                 'erro' => $ok ? '' : trello_mensagem_http($http));
}

// Várias consultas GET ao mesmo tempo (conferência da situação de muitos cartões).
// $caminhos: array(chave => array(caminho, params)). Retorno: array(chave => resultado igual ao de trello_api)
function trello_api_varios_get($cred, $caminhos) {
    $resultados = array();
    if (!function_exists('curl_multi_init')) {
        foreach ($caminhos as $k => $c) {
            $resultados[$k] = trello_api($cred, 'GET', $c[0], $c[1]);
        }
        return $resultados;
    }

    $multi = curl_multi_init();
    $handles = array();
    foreach ($caminhos as $k => $c) {
        $ch = curl_init(trello_url($cred, $c[0], $c[1]));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
        curl_setopt($ch, CURLOPT_TIMEOUT, 20);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Accept: application/json'));
        curl_multi_add_handle($multi, $ch);
        $handles[$k] = $ch;
    }

    do {
        $status = curl_multi_exec($multi, $rodando);
        if ($rodando) {
            curl_multi_select($multi, 1.0);
        }
    } while ($rodando && $status == CURLM_OK);

    foreach ($handles as $k => $ch) {
        $resposta = curl_multi_getcontent($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $ok = $http >= 200 && $http < 300;
        $resultados[$k] = array('ok' => $ok, 'http' => $http,
                                'dados' => ($resposta !== false && $resposta !== '') ? json_decode($resposta, true) : null,
                                'erro' => $ok ? '' : trello_mensagem_http($http));
        curl_multi_remove_handle($multi, $ch);
        curl_close($ch);
    }
    curl_multi_close($multi);

    return $resultados;
}

// Configuração geral (tbl_trello_parametro, linha 1). Sem a tabela/linha, devolve o padrão (modo teste ligado).
function trello_parametros($conector) {
    $p = array('final_quadro_id' => '', 'final_quadro_nome' => '', 'final_lista_id' => '', 'final_lista_nome' => '',
               'modo_teste' => 1, 'alterado_em' => '', 'alterado_por' => '');
    try {
        $r = @mysqli_query($conector, "SELECT tbl_trello_parametro_final_quadro_id, tbl_trello_parametro_final_quadro_nome,
                                              tbl_trello_parametro_final_lista_id, tbl_trello_parametro_final_lista_nome,
                                              tbl_trello_parametro_modo_teste, tbl_trello_parametro_alterado_em,
                                              tbl_trello_parametro_alterado_por
                                         FROM tbl_trello_parametro WHERE tbl_trello_parametro_id = 1");
        if ($r && ($l = mysqli_fetch_row($r))) {
            $p = array('final_quadro_id' => (string) $l[0], 'final_quadro_nome' => (string) $l[1],
                       'final_lista_id' => (string) $l[2], 'final_lista_nome' => (string) $l[3],
                       'modo_teste' => (int) $l[4], 'alterado_em' => (string) $l[5], 'alterado_por' => (string) $l[6]);
        }
    } catch (Throwable $e) {
        // tabela ainda não criada: fica o padrão
    }
    return $p;
}

// Campos pedidos ao Trello ao ler um cartão (lista e quadro onde ele está agora)
function trello_campos_cartao() {
    return array('fields' => 'name,idList,idBoard,closed,shortUrl,shortLink',
                 'list' => 'true', 'list_fields' => 'name',
                 'board' => 'true', 'board_fields' => 'name');
}

// Situação de um cartão lido do Trello: array(situacao, quadro_nome, lista_nome)
function trello_situacao_do_cartao($cartao, $param) {
    $quadro = isset($cartao['board']['name']) ? (string) $cartao['board']['name'] : '';
    $lista = isset($cartao['list']['name']) ? (string) $cartao['list']['name'] : '';
    if (!empty($cartao['closed'])) {
        return array(TRELLO_SIT_ARQUIVADO, $quadro, $lista);
    }
    if ($param['final_lista_id'] !== '' && isset($cartao['idList']) && $cartao['idList'] === $param['final_lista_id']) {
        return array(TRELLO_SIT_FINALIZADO, $quadro, $lista);
    }
    return array(TRELLO_SIT_ABERTO, $quadro, $lista);
}

// Grava a situação lida do Trello no registro da solicitação (pelo id do registro).
// finalizado_em: guarda a primeira vez que caiu na lista de finalizados; sai de lá, apaga.
function trello_gravar_situacao($conector, $registro_id, $situacao, $quadro, $lista, $card_id = null) {
    $agora = date('Y-m-d H:i:s');
    $quadro = mb_substr((string) $quadro, 0, 150, 'UTF-8');
    $lista = mb_substr((string) $lista, 0, 150, 'UTF-8');
    $st = mysqli_prepare($conector, "UPDATE tbl_solicitacao_trello
                                        SET tbl_solicitacao_trello_situacao = ?,
                                            tbl_solicitacao_trello_quadro_nome = ?,
                                            tbl_solicitacao_trello_lista_nome = ?,
                                            tbl_solicitacao_trello_finalizado_em =
                                                CASE WHEN ? = " . TRELLO_SIT_FINALIZADO . "
                                                     THEN COALESCE(tbl_solicitacao_trello_finalizado_em, ?)
                                                     ELSE NULL END,
                                            tbl_solicitacao_trello_conferido_em = ?,
                                            tbl_solicitacao_trello_card_id = COALESCE(?, tbl_solicitacao_trello_card_id)
                                      WHERE tbl_solicitacao_trello_id = ?");
    if (!$st) {
        return false;
    }
    mysqli_stmt_bind_param($st, 'ississsi', $situacao, $quadro, $lista, $situacao, $agora, $agora, $card_id, $registro_id);
    $ok = mysqli_stmt_execute($st);
    mysqli_stmt_close($st);
    return $ok;
}

// shortLink de um link de cartão (https://trello.com/c/AbCd1234/...). '' se não for link de cartão.
function trello_short_link($link) {
    return preg_match('#^https://trello\.com/c/([A-Za-z0-9]+)#', (string) $link, $m) ? $m[1] : '';
}

// Endereço do aviso automático (webhook) deste cliente. null quando o sistema roda na máquina local
// (o Trello não alcança "localhost"; aí a situação é atualizada só pela conferência ao abrir o relatório).
function trello_url_aviso($id_cliente) {
    $host = isset($_SERVER['HTTP_HOST']) ? strtolower((string) $_SERVER['HTTP_HOST']) : '';
    if ($host === '' || preg_match('/^(localhost|127\.0\.0\.1|\[::1\])(:\d+)?$/', $host) || substr($host, -6) === '.local') {
        return null;
    }
    $pasta = rtrim(str_replace('\\', '/', dirname(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '/')), '/');
    return 'https://' . $host . $pasta . '/trello_webhook.php?c=' . rawurlencode((string) $id_cliente);
}

// Pede ao Trello para avisar este sistema a cada mudança do cartão (segue o cartão mesmo se ele mudar de quadro).
// Grava o id do aviso no registro. Falha não atrapalha nada: a conferência ao abrir o relatório cobre.
function trello_registrar_aviso($conector, $cred, $registro_id, $card_id, $id_cliente) {
    $url = trello_url_aviso($id_cliente);
    if ($url === null || $card_id === '') {
        return '';
    }
    $r = trello_api($cred, 'POST', '/webhooks', array(
        'callbackURL' => $url,
        'idModel' => $card_id,
        'description' => 'Boi Virtual - Solicitacoes'
    ));
    $webhook_id = ($r['ok'] && isset($r['dados']['id'])) ? (string) $r['dados']['id'] : '';
    // 400 "already exists": o aviso já estava registrado para esse cartão (marca para não tentar de novo)
    if (!$r['ok'] && $r['http'] == 400 && stripos($r['texto'], 'already exists') !== false) {
        $webhook_id = 'existente';
    }
    if ($webhook_id !== '') {
        $st = mysqli_prepare($conector, "UPDATE tbl_solicitacao_trello SET tbl_solicitacao_trello_webhook_id = ?
                                          WHERE tbl_solicitacao_trello_id = ?");
        if ($st) {
            mysqli_stmt_bind_param($st, 'si', $webhook_id, $registro_id);
            mysqli_stmt_execute($st);
            mysqli_stmt_close($st);
        }
    }
    return $webhook_id;
}

// Fazendas liberadas para o usuário logado (usuario.local_usuario), como inteiros
function trello_fazendas_liberadas($conector_acesso, $codigo_usuario) {
    $liberadas = array();
    $codigo_usuario = (int) $codigo_usuario;
    $q = mysqli_query($conector_acesso, "SELECT local_usuario FROM usuario
                                         WHERE id_usuario = $codigo_usuario AND lixeira_usuario = 0");
    if ($q && ($reg = mysqli_fetch_assoc($q))) {
        foreach (explode(',', (string) $reg['local_usuario']) as $value) {
            $value = (int) trim($value);
            if ($value > 0) {
                $liberadas[] = $value;
            }
        }
    }
    return $liberadas;
}
