<?php
    // Relatórios da Fazenda (form_rel_fazenda.php): lê a tbl_resumo_diario da fazenda no período.
    // POST: fazenda (tbl_pessoa_id), inicio e fim (AAAA-MM-DD)
    // Retorno JSON: { ok, fazenda_nome, registros: [ {data, tipo, usuario} ] }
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

    // Só deixa consultar fazenda liberada para o usuário logado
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

    // Nome da fazenda
    $fazenda_nome = '';
    $st = mysqli_prepare($conector, "SELECT tbl_pessoa_nome FROM tbl_pessoa WHERE tbl_pessoa_id = ?");
    mysqli_stmt_bind_param($st, 'i', $fazenda);
    mysqli_stmt_execute($st);
    mysqli_stmt_bind_result($st, $fazenda_nome);
    mysqli_stmt_fetch($st);
    mysqli_stmt_close($st);

    // Resumos do período
    $registros = array();
    $st = mysqli_prepare($conector, "SELECT tbl_resumo_diario_data, tbl_resumo_diario_tipo, tbl_resumo_diario_incluido_por,
                                            tbl_resumo_diario_chuva_mm, tbl_resumo_diario_mudou_pasto, tbl_resumo_diario_nutricao,
                                            tbl_resumo_diario_nascimentos, tbl_resumo_diario_abortos, tbl_resumo_diario_mortes,
                                            tbl_resumo_diario_conferiu_gado, tbl_resumo_diario_pastos_conferidos,
                                            tbl_resumo_diario_animais_esperados, tbl_resumo_diario_animais_encontrados,
                                            tbl_resumo_diario_conferiu_prenhas, tbl_resumo_diario_pastos_diferenca,
                                            tbl_resumo_diario_obs_rebanho, tbl_resumo_diario_pesados,
                                            tbl_resumo_diario_curral_atividades, tbl_resumo_diario_remedios,
                                            tbl_resumo_diario_curral_outras,
                                            tbl_resumo_diario_trator_inicio, tbl_resumo_diario_trator_termino,
                                            tbl_resumo_diario_trator_motivos, tbl_resumo_diario_trator_outros_motivos,
                                            tbl_resumo_diario_bomba_inicio, tbl_resumo_diario_bomba_termino,
                                            tbl_resumo_diario_equipe, tbl_resumo_diario_obs_gerais,
                                            tbl_resumo_diario_misturas, tbl_resumo_diario_servicos,
                                            tbl_resumo_diario_pedidos, tbl_resumo_diario_chegadas_saidas
                                       FROM tbl_resumo_diario
                                      WHERE tbl_resumo_diario_fazenda = ?
                                        AND tbl_resumo_diario_data BETWEEN ? AND ?
                                        AND tbl_resumo_diario_lixeira = 0
                                      ORDER BY tbl_resumo_diario_data");
    if (!$st) {
        responder(array('ok' => false, 'erro' => 'Falha ao consultar o resumo diário.'));
    }
    mysqli_stmt_bind_param($st, 'iss', $fazenda, $inicio, $fim);
    mysqli_stmt_execute($st);
    mysqli_stmt_bind_result($st, $data, $tipo, $usuario, $chuva_mm, $mudou_pasto, $nutricao, $nascimentos, $abortos, $mortes, $conferiu_gado, $pastos_conferidos,
                            $animais_esperados, $animais_encontrados, $conferiu_prenhas, $pastos_diferenca, $obs_rebanho,
                            $pesados, $curral_atividades, $remedios, $curral_outras,
                            $trator_inicio, $trator_termino, $trator_motivos, $trator_outros_motivos,
                            $bomba_inicio, $bomba_termino, $equipe, $obs_gerais,
                            $misturas, $servicos, $pedidos, $chegadas_saidas);
    // Listas de pastos gravadas pelo app em JSON [{id, nome}, ...] -> só os nomes
    function nomes_dos_pastos($json) {
        $nomes = array();
        $lista = json_decode((string) $json, true);
        if (is_array($lista)) {
            foreach ($lista as $pasto) {
                if (is_array($pasto) && isset($pasto['nome']) && trim($pasto['nome']) !== '') {
                    $nomes[] = trim($pasto['nome']);
                }
            }
        }
        return $nomes;
    }

    // Lista de textos gravada pelo app em JSON: atividades do curral (lotes, remedio, marcacao, desmama,
    // descorna, nenhuma) e motivos do uso do trator
    function lista_de_textos($json) {
        $textos = array();
        $lista = json_decode((string) $json, true);
        if (is_array($lista)) {
            foreach ($lista as $texto) {
                if (is_string($texto) && trim($texto) !== '') {
                    $textos[] = trim($texto);
                }
            }
        }
        return $textos;
    }

    // Equipe do dia, gravada pelo app em JSON [{id, nome, presenca}, ...]
    // (presenca: Integral, Meio Período, Falta ou Folga Combinada)
    function equipe_do_dia($json) {
        $equipe = array();
        $lista = json_decode((string) $json, true);
        if (is_array($lista)) {
            foreach ($lista as $f) {
                if (is_array($f) && isset($f['nome']) && is_string($f['nome']) && trim($f['nome']) !== '') {
                    $equipe[] = array(
                        'nome'     => trim($f['nome']),
                        'presenca' => isset($f['presenca']) && is_string($f['presenca']) ? trim($f['presenca']) : ''
                    );
                }
            }
        }
        return $equipe;
    }

    // Lista de registros gravada pelo app em JSON [{campo: texto, ...}, ...] -> só os campos pedidos, como texto
    function registros_do_json($json, $campos) {
        $registros = array();
        $lista = is_array($json) ? $json : json_decode((string) $json, true);
        if (is_array($lista)) {
            foreach ($lista as $r) {
                if (!is_array($r)) {
                    continue;
                }
                $registro = array();
                foreach ($campos as $campo) {
                    $registro[$campo] = isset($r[$campo]) && is_scalar($r[$campo]) ? trim((string) $r[$campo]) : '';
                }
                $registros[] = $registro;
            }
        }
        return $registros;
    }

    // Misturas: [{itens: [{produto, qtde, unidade}, ...]}, ...] -> lista de misturas, cada uma com os seus itens
    function misturas_do_dia($json) {
        $misturas = array();
        $lista = json_decode((string) $json, true);
        if (is_array($lista)) {
            foreach ($lista as $m) {
                if (is_array($m) && isset($m['itens']) && is_array($m['itens'])) {
                    $misturas[] = registros_do_json($m['itens'], array('produto', 'qtde', 'unidade'));
                }
            }
        }
        return $misturas;
    }

    // Serviços: além dos textos, traz as ações (lista) e os nomes dos pastos
    function servicos_do_dia($json) {
        $servicos = array();
        $lista = json_decode((string) $json, true);
        if (is_array($lista)) {
            foreach ($lista as $s) {
                if (!is_array($s)) {
                    continue;
                }
                $textos = registros_do_json(array($s), array('tipo', 'tipo_limpeza', 'maquina', 'descricao', 'andamento'));
                $servico = $textos[0];
                $servico['acoes']  = isset($s['acoes']) ? lista_de_textos(json_encode($s['acoes'])) : array();
                $servico['pastos'] = isset($s['pastos']) ? nomes_dos_pastos(json_encode($s['pastos'])) : array();
                $servicos[] = $servico;
            }
        }
        return $servicos;
    }

    // Hora do banco (HH:MM:SS) -> HH:MM; sem hora = null
    function hora_curta($hora) {
        return $hora === null || $hora === '' ? null : substr((string) $hora, 0, 5);
    }

    // Remédios aplicados, gravados pelo app em JSON (modal "Aplicação de Remédio(s)")
    function remedios_aplicados($json) {
        $aplicacoes = array();
        $lista = json_decode((string) $json, true);
        if (is_array($lista)) {
            foreach ($lista as $r) {
                if (!is_array($r)) {
                    continue;
                }
                $aplicacao = array('qtde' => isset($r['qtde']) && is_numeric($r['qtde']) ? (int) $r['qtde'] : null);

                foreach (array('categoria', 'brinco', 'tipo', 'produto', 'dose', 'unidade') as $campo) {
                    $aplicacao[$campo] = isset($r[$campo]) && is_scalar($r[$campo]) ? trim((string) $r[$campo]) : '';
                }

                // "Outro" com o texto digitado no app (sintoma_outro): mostra o
                // sintoma escrito no lugar da palavra "Outro"
                $sintomaOutro = isset($r['sintoma_outro']) && is_scalar($r['sintoma_outro'])
                    ? trim((string) $r['sintoma_outro']) : '';
                $aplicacao['sintomas'] = array();
                if (isset($r['sintomas']) && is_array($r['sintomas'])) {
                    foreach ($r['sintomas'] as $sintoma) {
                        if (is_string($sintoma) && trim($sintoma) !== '') {
                            $aplicacao['sintomas'][] = (trim($sintoma) === 'Outro' && $sintomaOutro !== '')
                                ? $sintomaOutro : trim($sintoma);
                        }
                    }
                }
                $aplicacoes[] = $aplicacao;
            }
        }
        return $aplicacoes;
    }

    while (mysqli_stmt_fetch($st)) {
        $nomes_pastos = nomes_dos_pastos($pastos_conferidos);

        $registros[] = array(
            'data'                => $data,
            'tipo'                => $tipo,
            'usuario'             => (string) $usuario,
            'chuva_mm'            => $chuva_mm === null ? null : (float) $chuva_mm,
            'mudou_pasto'         => $mudou_pasto === null ? null : (string) $mudou_pasto, // S, N
            'nutricao'            => $nutricao === null ? null : (string) $nutricao,       // S, N
            'nascimentos'         => $nascimentos === null ? null : (int) $nascimentos,
            'abortos'             => $abortos === null ? null : (int) $abortos,
            'mortes'              => $mortes === null ? null : (int) $mortes,
            'conferiu_gado'     => $conferiu_gado === null ? null : (string) $conferiu_gado, // T, P, N
            'pastos_conferidos'   => $nomes_pastos,
            'animais_esperados'   => $animais_esperados === null ? null : (int) $animais_esperados,
            'animais_encontrados' => $animais_encontrados === null ? null : (int) $animais_encontrados,
            'conferiu_prenhas'    => $conferiu_prenhas === null ? null : (string) $conferiu_prenhas, // S, N
            'pastos_diferenca'    => nomes_dos_pastos($pastos_diferenca), // pastos onde o encontrado não bateu
            'obs_rebanho'         => trim((string) $obs_rebanho),
            'pesados'             => $pesados === null ? null : (int) $pesados,
            'curral_atividades'   => lista_de_textos($curral_atividades),
            'remedios'            => remedios_aplicados($remedios),
            'curral_outras'       => trim((string) $curral_outras),
            'trator_inicio'       => hora_curta($trator_inicio),
            'trator_termino'      => hora_curta($trator_termino),
            'trator_motivos'      => lista_de_textos($trator_motivos),
            'trator_outros'       => trim((string) $trator_outros_motivos),
            'bomba_inicio'        => hora_curta($bomba_inicio),
            'bomba_termino'       => hora_curta($bomba_termino),
            'equipe'              => equipe_do_dia($equipe),
            'obs_gerais'          => trim((string) $obs_gerais),
            'misturas'            => misturas_do_dia($misturas),
            'servicos'            => servicos_do_dia($servicos),
            // tipo = modalidade (ou Serviço Externo / Outros); produto = da tbl_produto, quando houver
            'pedidos'             => registros_do_json($pedidos, array('tipo', 'produto', 'descricao', 'quantidade', 'urgencia', 'urgencia_descricao')),
            'chegadas_saidas'     => registros_do_json($chegadas_saidas, array('tipo', 'local', 'produtos'))
        );
    }
    mysqli_stmt_close($st);

    // Diário: listas que o app mostra na Seção 1 do Resumo (mesmas consultas de
    // ResumoDiarioDao::pastosAlteradosNoDia e ::nutricoesDoDia, aqui com a conexão do sistema web)
    $pastos_alterados = array();
    $nutricoes = array();

    if ($inicio === $fim && count($registros) > 0) {
        $dia_inicio = $inicio . ' 00:00:00';
        $dia_fim    = $inicio . ' 23:59:59';

        // Pastos com troca de animais no dia
        $st = mysqli_prepare($conector, "SELECT DISTINCT tbl_pasto_descricao
                                           FROM tbl_pasto
                                          WHERE tbl_pasto_codigo_local = ? AND tbl_pasto_lixeira = 0
                                            AND (tbl_pasto_data_sem_animais BETWEEN ? AND ?
                                                 OR tbl_pasto_data_com_animais BETWEEN ? AND ?
                                                 OR tbl_pasto_id IN (
                                                    SELECT tbl_animal_pasto_id FROM tbl_animal_pasto
                                                     WHERE tbl_animal_pasto_local = ?
                                                       AND tbl_animal_pasto_alterado_em BETWEEN ? AND ?))
                                          ORDER BY tbl_pasto_descricao");
        if ($st) {
            mysqli_stmt_bind_param($st, 'issssiss', $fazenda, $dia_inicio, $dia_fim, $dia_inicio, $dia_fim,
                                   $fazenda, $dia_inicio, $dia_fim);
            mysqli_stmt_execute($st);
            mysqli_stmt_bind_result($st, $nome_pasto);
            while (mysqli_stmt_fetch($st)) {
                $pastos_alterados[] = (string) $nome_pasto;
            }
            mysqli_stmt_close($st);
        }

        // Animais pesados no dia, finalizada ou não a pesagem (sem as excluídas). Contado na hora: o número
        // gravado no resumo não inclui o que foi pesado ou enviado depois dele. O item da pesagem
        // individual vale 1 animal; o do lote traz a quantidade. Item ainda sem peso não conta.
        // Se a consulta falhar, fica o número gravado no resumo.
        $st = mysqli_prepare($conector, "SELECT SUM(CASE WHEN I.tbl_ite_pesagem_qtd_animais > 0
                                                         THEN I.tbl_ite_pesagem_qtd_animais ELSE 1 END)
                                           FROM tbl_pesagem AS P
                                           JOIN tbl_item_pesagem AS I
                                             ON I.tbl_ite_pesagem_numero_id = P.tbl_pesagem_id
                                          WHERE P.tbl_pesagem_codigo_local = ? AND P.tbl_pesagem_data = ?
                                            AND IFNULL(P.tbl_pesagem_lixeira, 0) = 0
                                            AND I.tbl_ite_pesagem_peso > 0");
        if ($st) {
            mysqli_stmt_bind_param($st, 'is', $fazenda, $inicio);
            mysqli_stmt_execute($st);
            mysqli_stmt_bind_result($st, $total_pesados);
            if (mysqli_stmt_fetch($st)) {
                $registros[0]['pesados'] = (int) $total_pesados;
            }
            mysqli_stmt_close($st);
        }

        // Nutrição distribuída no dia, por pasto e produto
        $st = mysqli_prepare($conector, "SELECT tbl_pasto_descricao, tbl_nutricao_mistura_descricao,
                                                SUM(tbl_nutricao_quantidade_produto), tab_codigo_unidade_produtos
                                           FROM tbl_nutricao
                                           JOIN tbl_pasto ON tbl_pasto_id = tbl_nutricao_codigo_pasto
                                           JOIN tbl_nutricao_mistura ON tbl_nutricao_mistura_codigo_id = tbl_nutricao_codigo_produto
                                           LEFT JOIN tabela_unidade_produtos
                                                  ON tab_codigo_unidade_id = tbl_nutricao_mistura_unidade
                                          WHERE tbl_nutricao_codigo_local = ? AND tbl_nutricao_data = ?
                                            AND tbl_nutricao_lixeira = 0
                                          GROUP BY tbl_pasto_descricao, tbl_nutricao_mistura_descricao, tab_codigo_unidade_produtos
                                          ORDER BY tbl_pasto_descricao, tbl_nutricao_mistura_descricao");
        if ($st) {
            mysqli_stmt_bind_param($st, 'is', $fazenda, $inicio);
            mysqli_stmt_execute($st);
            mysqli_stmt_bind_result($st, $nut_pasto, $nut_produto, $nut_quantidade, $nut_unidade);
            while (mysqli_stmt_fetch($st)) {
                $nutricoes[] = array(
                    'pasto'      => (string) $nut_pasto,
                    'produto'    => (string) $nut_produto,
                    'quantidade' => (float) $nut_quantidade,
                    'unidade'    => (string) $nut_unidade
                );
            }
            mysqli_stmt_close($st);
        }
    }

    // Semanal/Mensal: pastos que mais receberam nutrição no período (tbl_nutricao, a Nutrição do Mapa de Gado)
    $nutricao_pastos = array();

    if ($inicio !== $fim && count($registros) > 0) {
        $st = mysqli_prepare($conector, "SELECT tbl_pasto_descricao, SUM(tbl_nutricao_quantidade_produto) AS total
                                           FROM tbl_nutricao
                                           JOIN tbl_pasto ON tbl_pasto_id = tbl_nutricao_codigo_pasto
                                          WHERE tbl_nutricao_codigo_local = ?
                                            AND tbl_nutricao_data BETWEEN ? AND ?
                                            AND tbl_nutricao_lixeira = 0
                                          GROUP BY tbl_pasto_descricao
                                          ORDER BY total DESC
                                          LIMIT 3");
        if ($st) {
            mysqli_stmt_bind_param($st, 'iss', $fazenda, $inicio, $fim);
            mysqli_stmt_execute($st);
            mysqli_stmt_bind_result($st, $nut_pasto, $nut_total);
            while (mysqli_stmt_fetch($st)) {
                $nutricao_pastos[] = array('pasto' => (string) $nut_pasto, 'quantidade' => (float) $nut_total);
            }
            mysqli_stmt_close($st);
        }
    }

    responder(array('ok' => true, 'fazenda_nome' => (string) $fazenda_nome, 'registros' => $registros,
                    'pastos_alterados' => $pastos_alterados, 'nutricoes' => $nutricoes,
                    'nutricao_pastos' => $nutricao_pastos));
