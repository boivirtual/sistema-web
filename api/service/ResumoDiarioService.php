<?php
/**
 * Resumo Diário da Fazenda (aplicativo) — regras.
 */
class ResumoDiarioService{

    /**
     * Confere se o dia anterior a $data (DateTime) ficou sem resumo da
     * fazenda: pendente quando a fazenda não tem registro no dia anterior E
     * a empresa já tem algum resumo/folga (de qualquer fazenda) até esse dia
     * — assim toda fazenda é cobrada depois que a empresa começou a fazer o
     * resumo (tabela vazia não cobra nada).
     *
     * Também informa se a própria $data já tem registro da fazenda
     * (tipo_no_dia: 'R' = Resumo, 'F' = Folga, null = livre) — o app não
     * deixa escolher no calendário um dia já registrado.
     *
     * Devolve { success, pendente, dia, tipo_no_dia } (dia = o dia anterior
     * conferido).
     */
    public function diaAnteriorPendente($bd, $fazenda, DateTime $data){
        $dao = new ResumoDiarioDao($bd);
        if (!$dao->conectado()) {
            return ["success" => false, "message" => "Não foi possível conectar ao banco."];
        }

        $tipoNoDia = $dao->tipoNoDia($fazenda, $data->format('Y-m-d'));
        if ($tipoNoDia === false) {
            return ["success" => false, "message" => "Erro ao consultar os resumos."];
        }

        // tbl_resumo_diario_data = dia a que o resumo se refere (sem hora);
        // o momento da gravação fica em tbl_resumo_diario_incluido_em.
        $anterior = (clone $data)->modify('-1 day')->format('Y-m-d');

        $noDia = $dao->contarNoDia($fazenda, $anterior);
        if ($noDia === null) {
            return ["success" => false, "message" => "Erro ao consultar os resumos."];
        }

        $pendente = false;
        if ($noDia === 0) {
            $antes = $dao->contarEmpresaAte($anterior);
            if ($antes === null) {
                return ["success" => false, "message" => "Erro ao consultar os resumos."];
            }
            $pendente = $antes > 0;
        }

        return [
            "success"  => true,
            "pendente"    => $pendente,
            "dia"         => $anterior,
            "tipo_no_dia" => $tipoNoDia,
        ];
    }

    /**
     * Seção 1 do Resumo: atividades já registradas no sistema para a fazenda
     * no dia $dia (DateTime): chuva_mm = volume registrado, null se não
     * choveu (sem registro ou volume zero); mudou_pasto = houve transferência
     * de animais entre pastos no dia (data de alteração do animal ou datas
     * com/sem animais do pasto — ver ResumoDiarioDao::mudouPastoNoDia);
     * nutricao = teve nutrição no dia; nascimentos, abortos (Aborto, Absorção
     * e Natimorto) e mortes = quantos registros foram lançados no dia — as
     * mesmas consultas dos "Registros de Hoje" do Nascimento e da Morte
     * (NascimentoDao/MorteDao::registrosDoDia); pesados = quantos animais a
     * fazenda pesou no dia (Seção 4, Atividades do Curral); nutricoes = o que
     * foi distribuído no dia, por pasto e produto (lista do card da Nutrição);
     * pastos_alterados = nomes dos pastos com troca de animais no dia (lista
     * do card "Trocamos animais de pasto").
     *
     * Devolve { success, chuva_mm, mudou_pasto, pastos_alterados, nutricao,
     *           nutricoes, nascimentos, abortos, mortes, pesados }
     */
    public function atividadesDoDia($bd, $fazenda, DateTime $dia){
        $dao = new ResumoDiarioDao($bd);
        if (!$dao->conectado()) {
            return ["success" => false, "message" => "Não foi possível conectar ao banco."];
        }
        $d = $dia->format('Y-m-d');

        $chuva = $dao->chuvaNoDia($fazenda, $d);
        $mudouPasto = $dao->mudouPastoNoDia($fazenda, $d);
        $nutricao = $dao->nutricaoNoDia($fazenda, $d);
        $nutricoes = $dao->nutricoesDoDia($fazenda, $d);
        $pastosAlterados = $dao->pastosAlteradosNoDia($fazenda, $d);
        $pesados = $dao->animaisPesadosNoDia($fazenda, $d);
        if ($chuva === false || $mudouPasto === null || $nutricao === null
            || $pesados === null || $nutricoes === null
            || $pastosAlterados === null) {
            return ["success" => false, "message" => "Erro ao consultar as atividades do dia."];
        }

        // Nascimento x Aborto/Absorção/Natimorto: mesma separação do
        // MapaGadoNascimentoService::registrosHoje()
        $nascimentos = 0;
        $abortos = 0;
        $con = $dao->getConexao();
        foreach ((new NascimentoDao($bd, $con))->registrosDoDia((int) $fazenda, $d) as $r) {
            $natimorto = (int) $r['animal'] === 999999999 || $r['numerico'] === null;
            if ($r['tipo'] === 'A' || $r['tipo'] === 'B' || $natimorto) {
                $abortos++;
            } else {
                $nascimentos++;
            }
        }
        $mortes = count((new MorteDao($bd, $con))->registrosDoDia((int) $fazenda, $d));

        return [
            "success"     => true,
            "chuva_mm"    => $chuva !== null && $chuva > 0 ? $chuva : null,
            "mudou_pasto" => $mudouPasto,
            "pastos_alterados" => $pastosAlterados,
            "nutricao"    => $nutricao,
            "nutricoes"   => $nutricoes,
            "nascimentos" => $nascimentos,
            "abortos"     => $abortos,
            "mortes"      => $mortes,
            "pesados"     => $pesados,
        ];
    }

    /**
     * Seção 3 do Resumo (Conferência de Rebanho): animais ativos da fazenda,
     * no total e por pasto — "Animais Esperados" do Gado Todo (total) e da
     * Parte do Gado (soma dos pastos conferidos). O total é a soma dos
     * pastos, igual aos ativos do cadastro de animais da fazenda. Também
     * quantas vacas prenhas a fazenda tem (a pergunta "Conferiu as Vacas
     * Prenhas?" só aparece com alguma).
     *
     * Devolve { success, total, prenhas, pastos: { "id do pasto": quantidade } }
     */
    public function animaisDaFazenda($bd, $fazenda){
        $dao = new ResumoDiarioDao($bd);
        if (!$dao->conectado()) {
            return ["success" => false, "message" => "Não foi possível conectar ao banco."];
        }
        $porPasto = $dao->animaisPorPasto($fazenda);
        $prenhas = $dao->vacasPrenhas($fazenda);
        if ($porPasto === null || $prenhas === null) {
            return ["success" => false, "message" => "Erro ao consultar os animais da fazenda."];
        }
        return [
            "success" => true,
            "total"   => array_sum($porPasto),
            "prenhas" => $prenhas,
            // objeto JSON mesmo sem pastos (array vazio viraria [])
            "pastos"  => (object) $porPasto,
        ];
    }

    /**
     * Finalizar da Seção 9: grava o Resumo (tipo 'R') da fazenda no dia
     * $dia (DateTime) com os dados das 9 seções ($resumo, ver
     * ResumoDiarioDao::CAMPOS_RESUMO). Listas e seleções múltiplas chegam
     * como listas e são guardadas em JSON.
     *
     * Data futura não pode. Dia já com Resumo (ex.: o app reenviou com a
     * internet caindo): não grava de novo e responde sucesso com
     * "ja_registrado": true. Dia de Folga: recusa, a não ser com
     * $substituirFolga (o usuário escolheu "Registrar Resumo" no aviso de
     * folga do app): a Folga vira o Resumo. Resumo do dia na lixeira:
     * reaproveita o mesmo registro.
     *
     * Devolve { success, message?, ja_registrado? }
     */
    public function gravarResumo($bd, $fazenda, $usuario, DateTime $dia, array $resumo, $alterar = false, $substituirFolga = false){
        // horário de Brasília para o "hoje" e o incluido_em (igual à Folga)
        date_default_timezone_set('America/Sao_Paulo');
        if ($dia > new DateTime('today')) {
            return ["success" => false, "message" => "Não é possível gravar o resumo de uma data futura."];
        }

        $dao = new ResumoDiarioDao($bd);
        if (!$dao->conectado()) {
            return ["success" => false, "message" => "Não foi possível conectar ao banco."];
        }

        $data = $dia->format('Y-m-d');
        $existente = $dao->registroDoDia($fazenda, $data);
        if ($existente === false) {
            return ["success" => false, "message" => "Erro ao consultar os resumos."];
        }
        $idLixeira = null;
        $deFolga = false;
        if ($existente !== null) {
            if ($existente['lixeira'] === 0) {
                if ($existente['tipo'] === ResumoDiario::TIPO_FOLGA) {
                    // o usuário escolheu "Registrar Resumo" no aviso de folga
                    // do app: a Folga vira o Resumo do dia
                    if (!$substituirFolga) {
                        return ["success" => false, "message" =>
                            "O dia " . $dia->format('d/m/Y') . " já está registrado como Folga desta fazenda."];
                    }
                    $deFolga = true;
                }
            }
            if (!$deFolga && $existente['lixeira'] === 0) {
                // "Alterar Resumo": grava por cima, com alterado_em/por
                if ($alterar) {
                    $r = $dao->alterarResumo(
                        $existente['id'],
                        $usuario,
                        date('Y-m-d H:i:s'),
                        // pedido com link do Trello não some na alteração
                        $this->manterPedidosComTrello($dao, $fazenda, $data, $this->camposDoResumo($resumo))
                    );
                    return $r === 'ok'
                        ? ["success" => true, "alterado" => true]
                        : ["success" => false, "message" => "Não foi possível alterar o Resumo Diário."];
                }
                return ["success" => true, "ja_registrado" => true];
            }
            $idLixeira = $existente['id'];
        }

        $r = $dao->gravarResumo(
            $fazenda,
            $data,
            $usuario,
            date('Y-m-d H:i:s'),
            $this->camposDoResumo($resumo),
            $idLixeira,
            $deFolga
        );
        if ($r === 'erro') {
            return ["success" => false, "message" => "Não foi possível gravar o Resumo Diário."];
        }
        return ["success" => true, "ja_registrado" => $r === 'duplicado'];
    }

    /**
     * "Alterar Resumo": o Resumo gravado da fazenda no dia $dia (DateTime),
     * no mesmo formato que o app manda na gravação (listas já decodificadas
     * do JSON, horas HH:MM, números como números).
     *
     * Devolve { success, resumo } ou { success: false, message }.
     */
    public function lerResumo($bd, $fazenda, DateTime $dia){
        $dao = new ResumoDiarioDao($bd);
        if (!$dao->conectado()) {
            return ["success" => false, "message" => "Não foi possível conectar ao banco."];
        }
        $linha = $dao->lerResumo($fazenda, $dia->format('Y-m-d'));
        if ($linha === false) {
            return ["success" => false, "message" => "Erro ao consultar o resumo."];
        }
        if ($linha === null) {
            return ["success" => false, "message" => "O resumo deste dia não foi encontrado."];
        }
        $resumo = [];
        foreach (ResumoDiarioDao::CAMPOS_RESUMO as $campo => $tipo) {
            $v = $linha[$campo];
            if ($v === null) {
                $resumo[$campo] = null;
            } else if ($tipo === 'i') {
                $resumo[$campo] = (int) $v;
            } else if ($tipo === 'd') {
                $resumo[$campo] = (float) $v;
            } else if (in_array($campo, self::CAMPOS_LISTA, true)) {
                $lista = json_decode($v, true);
                $resumo[$campo] = is_array($lista) ? $lista : [];
            } else if (in_array($campo, ['trator_inicio', 'trator_termino', 'bomba_inicio', 'bomba_termino'], true)) {
                $resumo[$campo] = substr($v, 0, 5);
            } else {
                $resumo[$campo] = $v;
            }
        }

        // Seção 7: marca com "trello": true os pedidos que já têm link do
        // Trello (tela web Solicitações) — no app eles não podem ser excluídos
        if (!empty($resumo['pedidos']) && is_array($resumo['pedidos'])) {
            $uuids = [];
            foreach ($resumo['pedidos'] as $p) {
                if (is_array($p) && !empty($p['uuid']) && is_string($p['uuid'])) {
                    $uuids[] = $p['uuid'];
                }
            }
            $comTrello = array_flip($dao->uuidsComTrello($uuids));
            foreach ($resumo['pedidos'] as $i => $p) {
                if (is_array($p) && !empty($p['uuid']) && isset($comTrello[$p['uuid']])) {
                    $resumo['pedidos'][$i]['trello'] = true;
                }
            }
        }

        return ["success" => true, "resumo" => $resumo];
    }

    /**
     * Seção 6 (Serviços): os serviços "Em andamento" e "Será feito" do
     * último Resumo da fazenda antes do dia $dia (DateTime) — eles vêm
     * para o resumo do dia, para o usuário atualizar o andamento ou excluir.
     * (O último resumo, e não só o do dia anterior: um dia de Folga ou sem
     * resumo no meio não faz os pendentes sumirem.)
     *
     * Devolve { success, data (Y-m-d do resumo de onde vieram, ou null),
     *           servicos: [...] }.
     */
    public function servicosPendentes($bd, $fazenda, DateTime $dia){
        $dao = new ResumoDiarioDao($bd);
        if (!$dao->conectado()) {
            return ["success" => false, "message" => "Não foi possível conectar ao banco."];
        }
        $ultimo = $dao->servicosDoUltimoResumo($fazenda, $dia->format('Y-m-d'));
        if ($ultimo === false) {
            return ["success" => false, "message" => "Erro ao consultar os serviços pendentes."];
        }
        $pendentes = [];
        if ($ultimo !== null) {
            $lista = json_decode((string) $ultimo['servicos'], true);
            foreach (is_array($lista) ? $lista : [] as $s) {
                $andamento = is_array($s) ? (string) ($s['andamento'] ?? '') : '';
                if ($andamento === 'Em andamento' || $andamento === 'Será feito') {
                    $pendentes[] = $s;
                }
            }
        }
        return [
            "success"  => true,
            "data"     => $ultimo !== null && count($pendentes) > 0 ? $ultimo['data'] : null,
            "servicos" => $pendentes,
        ];
    }

    /**
     * Seção 7 (modal Pedido): as modalidades de produto do cadastro
     * (tbl_modalidade_produto), para o select Tipo. "Serviço Externo" e
     * "Outros" não ficam na tabela: o app põe no fim da lista.
     *
     * Junto vêm os produtos ativos da tbl_produto com a modalidade de cada
     * um (select Produto do Pedido).
     *
     * Devolve { success, modalidades: [{ id, descricao }],
     *           produtos: [{ id, descricao, modalidade }] }
     */
    /**
     * Apresentação do produto para o Pedido: "Saco 25 Kg" (Apresentação,
     * Quantidade da Apresentação e Unidade da tbl_produto). Quantidade zero:
     * só a apresentação. Casas decimais só quando tiver ("Frasco 0,5 L").
     */
    private function textoApresentacao($apresentacao, $qtd, $unidade){
        $partes = [];
        if ($apresentacao !== "") {
            $partes[] = $apresentacao;
        }
        if ($qtd > 0) {
            $numero = rtrim(rtrim(number_format($qtd, 3, ",", "."), "0"), ",");
            $partes[] = $unidade !== "" ? $numero . " " . $unidade : $numero;
        }
        return implode(" ", $partes);
    }

    public function modalidadesProduto($bd){
        $dao = new ResumoDiarioDao($bd);
        if (!$dao->conectado()) {
            return ["success" => false, "message" => "Não foi possível conectar ao banco."];
        }
        $lista = $dao->modalidadesProduto();
        $produtos = $dao->produtosPedido();
        if ($lista === null || $produtos === null) {
            return ["success" => false, "message" => "Erro ao consultar as modalidades."];
        }
        // apresentação em uma frase só: "Saco 25 Kg" (sem a quantidade, só "Saco")
        foreach ($produtos as &$p) {
            $p["apresentacao"] = $this->textoApresentacao($p["apresentacao"], $p["qtd_unidade"], $p["unidade"]);
            unset($p["qtd_unidade"], $p["unidade"]);
        }
        unset($p);
        return [
            "success"     => true,
            "modalidades" => $lista,
            // produtos ativos de cada modalidade (select Produto do Pedido)
            "produtos"    => $produtos,
        ];
    }

    /**
     * Seção 5 (modal Mistura(s)): os produtos que podem entrar na mistura —
     * só os da Modalidade 1 - Nutrição, ativos.
     *
     * Devolve { success, produtos: [{ id, descricao, unidade }] }
     */
    public function produtosMistura($bd){
        $dao = new ResumoDiarioDao($bd);
        if (!$dao->conectado()) {
            return ["success" => false, "message" => "Não foi possível conectar ao banco."];
        }
        $lista = $dao->produtosMistura();
        if ($lista === null) {
            return ["success" => false, "message" => "Erro ao consultar os produtos da nutrição."];
        }
        return ["success" => true, "produtos" => $lista];
    }

    /** Código único (UUID v4) de um pedido. */
    private function novoUuid(){
        $b = random_bytes(16);
        $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
        $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
    }

    /**
     * Seção 7 (Pedidos): cada pedido tem um código único "uuid" (o app gera;
     * se vier sem — app antigo —, gera aqui). É ele que liga o pedido ao link
     * do Trello (tbl_solicitacao_trello) na tela web Solicitações. Tira o
     * "trello" (só informa o app, ver lerResumo) para não ir para o banco.
     */
    private function pedidosComUuid($pedidos){
        if (!is_array($pedidos)) {
            return $pedidos;
        }
        $saida = [];
        foreach ($pedidos as $p) {
            if (!is_array($p)) {
                continue;
            }
            unset($p['trello']);
            $uuid = isset($p['uuid']) && is_string($p['uuid']) ? trim($p['uuid']) : '';
            $p['uuid'] = preg_match('/^[0-9a-f-]{36}$/i', $uuid) ? strtolower($uuid) : $this->novoUuid();
            $saida[] = $p;
        }
        return $saida;
    }

    /**
     * "Alterar Resumo": pedido que já tem link do Trello não pode ser
     * excluído (o app não deixa). Se mesmo assim ele sumir da lista nova
     * (app antigo, sem o bloqueio), volta para o fim da lista, igual ao que
     * estava gravado — o link continua apontando para ele.
     */
    private function manterPedidosComTrello(ResumoDiarioDao $dao, $fazenda, $data, array $campos){
        $antigo = $dao->lerResumo($fazenda, $data);
        $antigos = is_array($antigo) ? json_decode((string) $antigo['pedidos'], true) : null;
        if (!is_array($antigos) || count($antigos) === 0) {
            return $campos;
        }
        $porUuid = [];
        foreach ($antigos as $p) {
            if (is_array($p) && !empty($p['uuid']) && is_string($p['uuid'])) {
                $porUuid[$p['uuid']] = $p;
            }
        }
        $comTrello = $dao->uuidsComTrello(array_keys($porUuid));
        if (count($comTrello) === 0) {
            return $campos;
        }
        $novos = json_decode((string) ($campos['pedidos'] ?? ''), true);
        if (!is_array($novos)) {
            $novos = [];
        }
        $presentes = [];
        foreach ($novos as $p) {
            if (is_array($p) && !empty($p['uuid'])) {
                $presentes[$p['uuid']] = true;
            }
        }
        $voltou = false;
        foreach ($comTrello as $uuid) {
            if (!isset($presentes[$uuid]) && isset($porUuid[$uuid])) {
                $novos[] = $porUuid[$uuid];
                $voltou = true;
            }
        }
        if ($voltou) {
            $campos['pedidos'] = json_encode($novos, JSON_UNESCAPED_UNICODE);
            // voltou pedido: a lista não está mais vazia
            $campos['nenhuma_solicitacao'] = null;
        }
        return $campos;
    }

    /** Campos guardados em JSON (listas e seleções múltiplas). */
    const CAMPOS_LISTA = [
        'pastos_conferidos', 'pastos_diferenca', 'curral_atividades', 'remedios',
        'misturas', 'servicos', 'pedidos', 'chegadas_saidas', 'trator_motivos', 'equipe',
    ];

    /**
     * Converte o que o app mandou em valores das colunas: S/N, números,
     * horas (HH:MM), textos e listas (JSON). O que não vier ou vier fora do
     * formato fica NULL.
     */
    private function camposDoResumo(array $r){
        $sn = function ($v) {
            if ($v === true || $v === 'S') return 'S';
            if ($v === false || $v === 'N') return 'N';
            return null;
        };
        $inteiro = function ($v) {
            return is_numeric($v) ? (int) $v : null;
        };
        $texto = function ($v, $max = 5000) {
            $v = trim((string) ($v ?? ''));
            return $v === '' ? null : mb_substr($v, 0, $max);
        };
        $lista = function ($v) {
            return (is_array($v) && count($v) > 0)
                ? json_encode($v, JSON_UNESCAPED_UNICODE)
                : null;
        };
        $hora = function ($v) {
            $v = (string) ($v ?? '');
            return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v) ? $v . ':00' : null;
        };
        $gado = (string) ($r['conferiu_gado'] ?? '');

        return [
            // Seção 1
            'chuva_mm'    => is_numeric($r['chuva_mm'] ?? null) ? (float) $r['chuva_mm'] : null,
            'mudou_pasto' => $sn($r['mudou_pasto'] ?? null),
            'nutricao'    => $sn($r['nutricao'] ?? null),
            'nascimentos' => $inteiro($r['nascimentos'] ?? null),
            'abortos'     => $inteiro($r['abortos'] ?? null),
            'mortes'      => $inteiro($r['mortes'] ?? null),
            'pesados'     => $inteiro($r['pesados'] ?? null),
            // Seção 2
            'confirmou_nao_registradas' => $sn($r['confirmou_nao_registradas'] ?? null),
            // Seção 3
            'conferiu_gado'       => in_array($gado, ['T', 'P', 'N'], true) ? $gado : null,
            'pastos_conferidos'   => $lista($r['pastos_conferidos'] ?? null),
            'animais_esperados'   => $inteiro($r['animais_esperados'] ?? null),
            'animais_encontrados' => $inteiro($r['animais_encontrados'] ?? null),
            'pastos_diferenca'    => $lista($r['pastos_diferenca'] ?? null),
            'vacas_prenhas'       => $inteiro($r['vacas_prenhas'] ?? null),
            'conferiu_prenhas'    => $sn($r['conferiu_prenhas'] ?? null),
            'obs_rebanho'         => $texto($r['obs_rebanho'] ?? null),
            // Seção 4
            'curral_atividades' => $lista($r['curral_atividades'] ?? null),
            'remedios'          => $lista($r['remedios'] ?? null),
            'curral_outras'     => $texto($r['curral_outras'] ?? null),
            // Seções 5 a 8
            'nenhuma_mistura'       => $sn($r['nenhuma_mistura'] ?? null),
            'misturas'              => $lista($r['misturas'] ?? null),
            'nenhum_servico'        => $sn($r['nenhum_servico'] ?? null),
            'servicos'              => $lista($r['servicos'] ?? null),
            'nenhuma_solicitacao'   => $sn($r['nenhuma_solicitacao'] ?? null),
            'pedidos'               => $lista($this->pedidosComUuid($r['pedidos'] ?? null)),
            'nenhuma_chegada_saida' => $sn($r['nenhuma_chegada_saida'] ?? null),
            'chegadas_saidas'       => $lista($r['chegadas_saidas'] ?? null),
            // Seção 9
            'trator_inicio'         => $hora($r['trator_inicio'] ?? null),
            'trator_termino'        => $hora($r['trator_termino'] ?? null),
            'trator_motivos'        => $lista($r['trator_motivos'] ?? null),
            'trator_outros_motivos' => $texto($r['trator_outros_motivos'] ?? null, 255),
            'bomba_inicio'          => $hora($r['bomba_inicio'] ?? null),
            'bomba_termino'         => $hora($r['bomba_termino'] ?? null),
            'equipe'                => $lista($r['equipe'] ?? null),
            'obs_gerais'            => $texto($r['obs_gerais'] ?? null),
        ];
    }

    /**
     * Seção 9 do Resumo ("Equipe do Dia"): funcionários (classe 05) ativos
     * da fazenda, em ordem de nome.
     *
     * Devolve { success, funcionarios: [{ id, nome }] }
     */
    public function funcionariosDaFazenda($bd, $fazenda){
        $dao = new ResumoDiarioDao($bd);
        if (!$dao->conectado()) {
            return ["success" => false, "message" => "Não foi possível conectar ao banco."];
        }
        $lista = $dao->funcionariosDaFazenda($fazenda);
        if ($lista === null) {
            return ["success" => false, "message" => "Erro ao consultar os funcionários da fazenda."];
        }
        return ["success" => true, "funcionarios" => $lista];
    }

    /**
     * "Registrar Folga" do modal do dia sem resumo: grava o dia $dia
     * (DateTime) da fazenda como Folga, com o usuário que registrou.
     * Data futura não pode. Se a fazenda já tem registro nesse dia (ex.:
     * o app reenviou com a internet caindo), não grava de novo e responde
     * sucesso com "ja_registrado": true.
     *
     * Devolve { success, message?, ja_registrado? }
     */
    public function registrarFolga($bd, $fazenda, $usuario, DateTime $dia){
        // horário de Brasília para o "hoje" e o incluido_em (igual ao
        // ChuvaService)
        date_default_timezone_set('America/Sao_Paulo');
        if ($dia > new DateTime('today')) {
            return ["success" => false, "message" => "Não é possível registrar folga em data futura."];
        }

        $dao = new ResumoDiarioDao($bd);
        if (!$dao->conectado()) {
            return ["success" => false, "message" => "Não foi possível conectar ao banco."];
        }

        $registro = (new ResumoDiario())
            ->setFazenda((int) $fazenda)
            // o campo guarda até 30 caracteres
            ->setUsuario(mb_substr($usuario, 0, 30))
            ->setData($dia->format('Y-m-d'))
            ->setTipo(ResumoDiario::TIPO_FOLGA)
            ->setIncluidoEm(date('Y-m-d H:i:s'));

        $r = $dao->incluir($registro);
        if ($r === 'erro') {
            return ["success" => false, "message" => "Não foi possível registrar a folga."];
        }
        return ["success" => true, "ja_registrado" => $r === 'duplicado'];
    }
}
