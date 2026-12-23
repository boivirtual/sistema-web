<?php
    // Horas Trabalhadas (form_rel_horas_trabalhadas.php): lê a presença da equipe (tbl_resumo_diario_equipe) da
    // tbl_resumo_diario da fazenda no período, um funcionário por linha.
    // POST: fazendas (tbl_pessoa_id, uma ou várias separadas por vírgula), inicio e fim (AAAA-MM-DD)
    // Cada linha traz "fazenda" (tbl_pessoa_id) para a tela mostrar o nome quando houver mais de uma fazenda.
    // Retorno JSON: { ok, horas: [ {data, dia_semana, dia_semana_num, funcionario_id, funcionario, presenca, horas, observacoes} ],
    //                 dias_esperados, obs_mes: [ {fazenda, funcionario_id, funcionario, texto, gravado_em, gravado_por} ] }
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

    $st = mysqli_prepare($conector, "SELECT tbl_resumo_diario_fazenda, tbl_resumo_diario_data, tbl_resumo_diario_equipe, tbl_resumo_diario_obs_gerais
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
    mysqli_stmt_bind_result($st, $fazenda_linha, $data, $equipe_json, $obs_gerais);

    // Campo do funcionário como texto (o app grava em JSON [{id, nome, presenca}, ...])
    function campo_texto($item, $campo) {
        return isset($item[$campo]) && is_scalar($item[$campo]) ? trim((string) $item[$campo]) : '';
    }

    // Primeiro e segundo nome; com "da", "de", "do", "das", "dos" ou "e" no meio, vai até o nome seguinte
    // ("JOSÉ DA SILVA") — mesma regra da Seção 9 do app (_doisNomes) e de relfazDoisNomes (js/rel_fazenda.js)
    function dois_nomes($nome) {
        $partes = preg_split('/\s+/u', trim($nome), -1, PREG_SPLIT_NO_EMPTY);
        if (count($partes) <= 2) {
            return implode(' ', $partes);
        }
        $ligacao = in_array(mb_strtolower($partes[1], 'UTF-8'), array('da', 'de', 'do', 'das', 'dos', 'e'));
        return implode(' ', array_slice($partes, 0, $ligacao ? 3 : 2));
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

            // Primeiro e segundo nome do funcionário (mesma regra da Seção 9 do app)
            $nome = dois_nomes(campo_texto($f, 'nome'));
            $presenca = campo_texto($f, 'presenca');

            $horas[] = array(
                'fazenda'        => (int) $fazenda_linha,
                'data'           => $data,
                'dia_semana'     => $dias_semana[$dia_semana_num],
                'dia_semana_num' => $dia_semana_num,
                // id do funcionário: o Resumo Mensal agrupa por ele (dois funcionários com o mesmo primeiro nome não se misturam)
                'funcionario_id' => (int) campo_texto($f, 'id'),
                'funcionario'    => $nome,
                'presenca'       => $presenca,
                'horas'          => isset($horas_presenca[$presenca]) ? $horas_presenca[$presenca] : 0,
                'observacoes'    => trim((string) $obs_gerais)
            );
        }
    }
    mysqli_stmt_close($st);

    // Dias de trabalho esperados no mês (Parâmetros > Dias Esperados de Trabalho), para o Resumo Mensal.
    // Só quando o período é um mês só; null se o mês/ano não estiver cadastrado.
    $dias_esperados = null;
    if (substr($inicio, 0, 7) === substr($fim, 0, 7)) {
        $ano_esperado = (int) substr($inicio, 0, 4);
        $mes_esperado = (int) substr($inicio, 5, 2);
        $st = mysqli_prepare($conector, "SELECT tbl_dias_esperados_dias
                                           FROM tbl_dias_esperados
                                          WHERE tbl_dias_esperados_ano = ?
                                            AND tbl_dias_esperados_mes = ?
                                            AND tbl_dias_esperados_lixeira = 0
                                          ORDER BY tbl_dias_esperados_id DESC
                                          LIMIT 1");
        if ($st) {
            mysqli_stmt_bind_param($st, 'ii', $ano_esperado, $mes_esperado);
            if (mysqli_stmt_execute($st)) {
                mysqli_stmt_bind_result($st, $dias_lidos);
                if (mysqli_stmt_fetch($st)) {
                    $dias_esperados = (int) $dias_lidos;
                }
            }
            mysqli_stmt_close($st);
        }
    }

    // Obs do Mês do Resumo Mensal (tbl_horas_obs_mes), digitadas na própria tela: só quando o período é um mês só
    $obs_mes = array();
    if (substr($inicio, 0, 7) === substr($fim, 0, 7)) {
        $st = mysqli_prepare($conector, "SELECT tbl_horas_obs_mes_fazenda, tbl_horas_obs_mes_funcionario, tbl_horas_obs_mes_funcionario_nome,
                                                tbl_horas_obs_mes_texto,
                                                COALESCE(tbl_horas_obs_mes_alterado_em, tbl_horas_obs_mes_incluido_em),
                                                COALESCE(tbl_horas_obs_mes_alterado_por, tbl_horas_obs_mes_incluido_por)
                                           FROM tbl_horas_obs_mes
                                          WHERE tbl_horas_obs_mes_fazenda IN ($marcadores)
                                            AND tbl_horas_obs_mes_ano = ?
                                            AND tbl_horas_obs_mes_mes = ?
                                            AND tbl_horas_obs_mes_lixeira = 0");
        if ($st) {
            $ano_obs = (int) substr($inicio, 0, 4);
            $mes_obs = (int) substr($inicio, 5, 2);
            mysqli_stmt_bind_param($st, str_repeat('i', count($fazendas)) . 'ii', ...array_merge($fazendas, array($ano_obs, $mes_obs)));
            if (mysqli_stmt_execute($st)) {
                mysqli_stmt_bind_result($st, $obs_fazenda, $obs_funcionario, $obs_nome, $obs_texto, $obs_quando, $obs_quem);
                while (mysqli_stmt_fetch($st)) {
                    $obs_mes[] = array(
                        'fazenda'        => (int) $obs_fazenda,
                        'funcionario_id' => (int) $obs_funcionario,
                        'funcionario'    => (string) $obs_nome,
                        'texto'          => (string) $obs_texto,
                        'gravado_em'     => $obs_quando ? date('d/m/Y H:i', strtotime($obs_quando)) : '',
                        'gravado_por'    => (string) $obs_quem
                    );
                }
            }
            mysqli_stmt_close($st);
        }
    }

    responder(array('ok' => true, 'horas' => $horas, 'dias_esperados' => $dias_esperados, 'obs_mes' => $obs_mes));
