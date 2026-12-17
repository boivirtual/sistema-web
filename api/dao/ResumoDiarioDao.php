<?php
/**
 * Resumo Diário da Fazenda (aplicativo) — acesso à tbl_resumo_diario.
 * Um resumo por fazenda + data (índice único uk_resumo_diario_fazenda_data).
 * Prepared statements e campos explicitados (CLAUDE.md).
 */
class ResumoDiarioDao{

    private $con;

    public function __construct($banco){
        require __DIR__ . "/../../conecta_mysql_credenciais.inc";
        $this->con = @mysqli_connect($servidor, $usuario_bd, $senha_bd, $banco);
        if ($this->con) {
            mysqli_set_charset($this->con, "utf8");
        }
    }

    public function conectado(){
        return (bool) $this->con;
    }

    // Conexão aberta, para os DAOs de Nascimento e Morte usarem a mesma.
    public function getConexao(){
        return $this->con;
    }

    // A fazenda teve nutrição no dia (AAAA-MM-DD, data da nutrição; sem as
    // excluídas)? true/false, null se a consulta falhar.
    public function nutricaoNoDia($fazenda, $dia){
        $fazenda = (int) $fazenda;
        $st = mysqli_prepare(
            $this->con,
            "SELECT COUNT(tbl_nutricao_id) FROM tbl_nutricao
              WHERE tbl_nutricao_codigo_local = ? AND tbl_nutricao_data = ?
                AND tbl_nutricao_lixeira = 0"
        );
        if (!$st) {
            return null;
        }
        mysqli_stmt_bind_param($st, 'is', $fazenda, $dia);
        mysqli_stmt_execute($st);
        mysqli_stmt_bind_result($st, $total);
        mysqli_stmt_fetch($st);
        mysqli_stmt_close($st);
        return (int) $total > 0;
    }

    // Quantos resumos a fazenda tem exatamente no dia (AAAA-MM-DD).
    // null se a consulta falhar.
    public function contarNoDia($fazenda, $dia){
        return $this->contar(
            "SELECT COUNT(tbl_resumo_diario_id) FROM tbl_resumo_diario
              WHERE tbl_resumo_diario_fazenda = ? AND tbl_resumo_diario_data = ?
                AND tbl_resumo_diario_lixeira = 0",
            $fazenda,
            $dia
        );
    }

    // Quantos resumos/folgas a empresa tem (de qualquer fazenda) até o dia
    // (AAAA-MM-DD), inclusive. null se a consulta falhar.
    public function contarEmpresaAte($dia){
        $st = mysqli_prepare(
            $this->con,
            "SELECT COUNT(tbl_resumo_diario_id) FROM tbl_resumo_diario
              WHERE tbl_resumo_diario_data <= ?
                AND tbl_resumo_diario_lixeira = 0"
        );
        if (!$st) {
            return null;
        }
        mysqli_stmt_bind_param($st, 's', $dia);
        mysqli_stmt_execute($st);
        mysqli_stmt_bind_result($st, $total);
        mysqli_stmt_fetch($st);
        mysqli_stmt_close($st);
        return (int) $total;
    }

    // Tipo do registro da fazenda no dia (AAAA-MM-DD): 'R' (Resumo),
    // 'F' (Folga), null se o dia está livre, false se a consulta falhar.
    public function tipoNoDia($fazenda, $dia){
        $fazenda = (int) $fazenda;
        $st = mysqli_prepare(
            $this->con,
            "SELECT tbl_resumo_diario_tipo FROM tbl_resumo_diario
              WHERE tbl_resumo_diario_fazenda = ? AND tbl_resumo_diario_data = ?
                AND tbl_resumo_diario_lixeira = 0
              LIMIT 1"
        );
        if (!$st) {
            return false;
        }
        mysqli_stmt_bind_param($st, 'is', $fazenda, $dia);
        mysqli_stmt_execute($st);
        mysqli_stmt_bind_result($st, $tipo);
        $achou = mysqli_stmt_fetch($st);
        mysqli_stmt_close($st);
        return $achou ? (string) $tipo : null;
    }

    // Volume de chuva (mm) registrado no programa Chuva para a fazenda no dia
    // (AAAA-MM-DD). null se não há registro, false se a consulta falhar.
    public function chuvaNoDia($fazenda, $dia){
        $fazenda = (int) $fazenda;
        $st = mysqli_prepare(
            $this->con,
            "SELECT SUM(tbl_chuva_volume_chuva) FROM tbl_chuva
              WHERE tbl_chuva_local = ? AND tbl_chuva_data = ?"
        );
        if (!$st) {
            return false;
        }
        mysqli_stmt_bind_param($st, 'is', $fazenda, $dia);
        mysqli_stmt_execute($st);
        mysqli_stmt_bind_result($st, $volume);
        mysqli_stmt_fetch($st);
        mysqli_stmt_close($st);
        return $volume === null ? null : (float) $volume;
    }

    // Teve transferência de animais entre pastos da fazenda no dia
    // (AAAA-MM-DD)? Confere as duas marcas que a transferência grava:
    //  - tbl_animal_pasto_alterado_em do animal movido (some se o animal
    //    morre depois: a Morte apaga a linha dele do pasto);
    //  - tbl_pasto_data_sem_animais (origem esvaziada) ou
    //    tbl_pasto_data_com_animais (destino que recebeu) — só as
    //    transferências gravam essas datas.
    // true/false, null se a consulta falhar.
    public function mudouPastoNoDia($fazenda, $dia){
        $fazenda = (int) $fazenda;
        $inicio = $dia . ' 00:00:00';
        $fim = $dia . ' 23:59:59';
        $animais = $this->contarNoPeriodo(
            "SELECT COUNT(tbl_animal_pasto_numero_item) FROM tbl_animal_pasto
              WHERE tbl_animal_pasto_local = ?
                AND tbl_animal_pasto_alterado_em BETWEEN ? AND ?",
            $fazenda, $inicio, $fim
        );
        if ($animais === null || $animais > 0) {
            return $animais === null ? null : true;
        }
        $pastos = $this->contarNoPeriodo(
            "SELECT COUNT(tbl_pasto_id) FROM tbl_pasto
              WHERE tbl_pasto_codigo_local = ? AND tbl_pasto_lixeira = 0
                AND (tbl_pasto_data_sem_animais BETWEEN ? AND ?
                     OR tbl_pasto_data_com_animais BETWEEN ? AND ?)",
            $fazenda, $inicio, $fim, $inicio, $fim
        );
        return $pastos === null ? null : $pastos > 0;
    }

    // Animais ativos (situação 'A') em cada pasto da fazenda, sem os pastos
    // excluídos: [id do pasto => quantidade] (só os pastos com animais).
    // null se a consulta falhar.
    public function animaisPorPasto($fazenda){
        $fazenda = (int) $fazenda;
        $st = mysqli_prepare(
            $this->con,
            "SELECT tbl_pasto_id, COUNT(tbl_animal_pasto_numero_item)
               FROM tbl_animal_pasto
               JOIN tbl_pasto ON tbl_pasto_id = tbl_animal_pasto_id
              WHERE tbl_pasto_codigo_local = ? AND tbl_pasto_lixeira = 0
                AND tbl_animal_pasto_situacao = 'A'
              GROUP BY tbl_pasto_id"
        );
        if (!$st) {
            return null;
        }
        mysqli_stmt_bind_param($st, 'i', $fazenda);
        mysqli_stmt_execute($st);
        mysqli_stmt_bind_result($st, $pasto, $total);
        $animais = [];
        while (mysqli_stmt_fetch($st)) {
            $animais[(int) $pasto] = (int) $total;
        }
        mysqli_stmt_close($st);
        return $animais;
    }

    // Funcionários (classe 05) ativos da fazenda (tbl_pessoa_id_fazenda),
    // sem os excluídos, em ordem de nome: [{ id, nome }]. null se a
    // consulta falhar.
    public function funcionariosDaFazenda($fazenda){
        $fazenda = (int) $fazenda;
        $st = mysqli_prepare(
            $this->con,
            "SELECT tbl_pessoa_id, tbl_pessoa_nome
               FROM tbl_pessoa
              WHERE tbl_pessoa_classe = 5
                AND tbl_pessoa_id_fazenda = ?
                AND tbl_pessoa_lixeira = 0
                AND tbl_pessoa_ativo = 'S'
              ORDER BY tbl_pessoa_nome"
        );
        if (!$st) {
            return null;
        }
        mysqli_stmt_bind_param($st, 'i', $fazenda);
        mysqli_stmt_execute($st);
        mysqli_stmt_bind_result($st, $id, $nome);
        $lista = [];
        while (mysqli_stmt_fetch($st)) {
            $lista[] = ["id" => (int) $id, "nome" => trim((string) $nome)];
        }
        mysqli_stmt_close($st);
        return $lista;
    }

    // Nutrições da fazenda no dia (AAAA-MM-DD; sem as excluídas), por pasto
    // e mistura: [{ pasto, produto, quantidade, unidade }], na ordem do
    // pasto e da mistura. null se a consulta falhar. Os lançamentos são da
    // Nutrição do Mapa de Gado, que desde 2026-12-07 usa o cadastro de
    // misturas (tbl_nutricao_mistura) — o nome vem de lá.
    public function nutricoesDoDia($fazenda, $dia){
        $fazenda = (int) $fazenda;
        $st = mysqli_prepare(
            $this->con,
            "SELECT tbl_pasto_descricao, tbl_nutricao_mistura_descricao,
                    SUM(tbl_nutricao_quantidade_produto), tab_codigo_unidade_produtos
               FROM tbl_nutricao
               JOIN tbl_pasto ON tbl_pasto_id = tbl_nutricao_codigo_pasto
               JOIN tbl_nutricao_mistura
                    ON tbl_nutricao_mistura_codigo_id = tbl_nutricao_codigo_produto
               LEFT JOIN tabela_unidade_produtos
                      ON tab_codigo_unidade_id = tbl_nutricao_mistura_unidade
              WHERE tbl_nutricao_codigo_local = ? AND tbl_nutricao_data = ?
                AND tbl_nutricao_lixeira = 0
              GROUP BY tbl_pasto_descricao, tbl_nutricao_mistura_descricao,
                       tab_codigo_unidade_produtos
              ORDER BY tbl_pasto_descricao, tbl_nutricao_mistura_descricao"
        );
        if (!$st) {
            return null;
        }
        mysqli_stmt_bind_param($st, 'is', $fazenda, $dia);
        mysqli_stmt_execute($st);
        mysqli_stmt_bind_result($st, $pasto, $produto, $quantidade, $unidade);
        $lista = [];
        while (mysqli_stmt_fetch($st)) {
            $lista[] = [
                "pasto"      => (string) $pasto,
                "produto"    => (string) $produto,
                "quantidade" => (float) $quantidade,
                "unidade"    => (string) $unidade,
            ];
        }
        mysqli_stmt_close($st);
        return $lista;
    }

    // Quantos animais a fazenda pesou no dia (AAAA-MM-DD, data da pesagem;
    // sem as excluídas): soma dos itens — o item da pesagem individual é 1
    // animal; o do lote traz a quantidade. null se a consulta falhar.
    public function animaisPesadosNoDia($fazenda, $dia){
        $fazenda = (int) $fazenda;
        $st = mysqli_prepare(
            $this->con,
            "SELECT SUM(CASE WHEN I.tbl_ite_pesagem_qtd_animais > 0
                             THEN I.tbl_ite_pesagem_qtd_animais ELSE 1 END)
               FROM tbl_pesagem AS P
               JOIN tbl_item_pesagem AS I
                 ON I.tbl_ite_pesagem_numero_id = P.tbl_pesagem_id
              WHERE P.tbl_pesagem_codigo_local = ? AND P.tbl_pesagem_data = ?
                AND IFNULL(P.tbl_pesagem_lixeira, 0) = 0"
        );
        if (!$st) {
            return null;
        }
        mysqli_stmt_bind_param($st, 'is', $fazenda, $dia);
        mysqli_stmt_execute($st);
        mysqli_stmt_bind_result($st, $total);
        mysqli_stmt_fetch($st);
        mysqli_stmt_close($st);
        return (int) $total;
    }

    // Vacas prenhas da fazenda: diagnóstico Positivo (IATF ou Monta) sem
    // nascimento, aborto, natimorto ou absorção registrado (nascido vazio) —
    // o "Positivas / Não Nascidos" do Diagnóstico do sistema web
    // (form_lista_femeas_servidas_iatf/_monta.php). Só animais ativos.
    // null se a consulta falhar.
    public function vacasPrenhas($fazenda){
        $fazenda = (int) $fazenda;
        $st = mysqli_prepare(
            $this->con,
            "SELECT COUNT(DISTINCT IC.tbl_ite_cobertura_codigo_id_animal)
               FROM tbl_item_cobertura AS IC
               JOIN tbl_cobertura AS C
                 ON IC.tbl_ite_cobertura_numero_id = C.tbl_cobertura_id
               JOIN tbl_animais AS A
                 ON A.tbl_animal_codigo_id = IC.tbl_ite_cobertura_codigo_id_animal
              WHERE C.tbl_cobertura_lixeira = 0
                AND C.tbl_cobertura_codigo_local = ?
                AND C.tbl_cobertura_controle IN ('C', 'M')
                AND IC.tbl_ite_cobertura_resultado_diagnostico = 'P'
                AND (IC.tbl_ite_cobertura_nascido IS NULL
                     OR TRIM(IC.tbl_ite_cobertura_nascido) = '')
                AND A.tbl_animal_ativo = 'S'
                AND IFNULL(A.tbl_animal_lixeira, 0) = 0"
        );
        if (!$st) {
            return null;
        }
        mysqli_stmt_bind_param($st, 'i', $fazenda);
        mysqli_stmt_execute($st);
        mysqli_stmt_bind_result($st, $total);
        mysqli_stmt_fetch($st);
        mysqli_stmt_close($st);
        return (int) $total;
    }

    // Nomes dos pastos da fazenda que tiveram troca de animais no dia
    // (AAAA-MM-DD), em ordem alfabética — as mesmas marcas do
    // mudouPastoNoDia: pasto atual dos animais alterados no dia, e pastos
    // esvaziados ou que receberam animais no dia. null se a consulta falhar.
    public function pastosAlteradosNoDia($fazenda, $dia){
        $fazenda = (int) $fazenda;
        $inicio = $dia . ' 00:00:00';
        $fim = $dia . ' 23:59:59';
        $st = mysqli_prepare(
            $this->con,
            "SELECT DISTINCT tbl_pasto_descricao
               FROM tbl_pasto
              WHERE tbl_pasto_codigo_local = ? AND tbl_pasto_lixeira = 0
                AND (tbl_pasto_data_sem_animais BETWEEN ? AND ?
                     OR tbl_pasto_data_com_animais BETWEEN ? AND ?
                     OR tbl_pasto_id IN (
                        SELECT tbl_animal_pasto_id FROM tbl_animal_pasto
                         WHERE tbl_animal_pasto_local = ?
                           AND tbl_animal_pasto_alterado_em BETWEEN ? AND ?))
              ORDER BY tbl_pasto_descricao"
        );
        if (!$st) {
            return null;
        }
        mysqli_stmt_bind_param(
            $st, 'issssiss',
            $fazenda, $inicio, $fim, $inicio, $fim, $fazenda, $inicio, $fim
        );
        mysqli_stmt_execute($st);
        mysqli_stmt_bind_result($st, $nome);
        $nomes = [];
        while (mysqli_stmt_fetch($st)) {
            $nomes[] = (string) $nome;
        }
        mysqli_stmt_close($st);
        return $nomes;
    }

    // COUNT com a fazenda (int) e as datas (strings) na ordem do SQL.
    private function contarNoPeriodo($sql, $fazenda, ...$datas){
        $st = mysqli_prepare($this->con, $sql);
        if (!$st) {
            return null;
        }
        $tipos = 'i' . str_repeat('s', count($datas));
        mysqli_stmt_bind_param($st, $tipos, $fazenda, ...$datas);
        mysqli_stmt_execute($st);
        mysqli_stmt_bind_result($st, $total);
        mysqli_stmt_fetch($st);
        mysqli_stmt_close($st);
        return (int) $total;
    }

    // Campos do Resumo (Finalizar da Seção 9) que o serviço pode gravar,
    // com o tipo do bind ('s' texto/data/hora, 'i' inteiro, 'd' decimal).
    const CAMPOS_RESUMO = [
        'chuva_mm' => 'd', 'mudou_pasto' => 's', 'nutricao' => 's',
        'nascimentos' => 'i', 'abortos' => 'i', 'mortes' => 'i', 'pesados' => 'i',
        'confirmou_nao_registradas' => 's',
        'conferiu_gado' => 's', 'pastos_conferidos' => 's',
        'animais_esperados' => 'i', 'animais_encontrados' => 'i',
        'pastos_diferenca' => 's', 'vacas_prenhas' => 'i',
        'conferiu_prenhas' => 's', 'obs_rebanho' => 's',
        'curral_atividades' => 's', 'remedios' => 's', 'curral_outras' => 's',
        'nenhuma_mistura' => 's', 'misturas' => 's',
        'nenhum_servico' => 's', 'servicos' => 's',
        'nenhuma_solicitacao' => 's', 'pedidos' => 's',
        'nenhuma_chegada_saida' => 's', 'chegadas_saidas' => 's',
        'trator_inicio' => 's', 'trator_termino' => 's', 'trator_motivos' => 's',
        'trator_outros_motivos' => 's', 'bomba_inicio' => 's', 'bomba_termino' => 's',
        'equipe' => 's', 'obs_gerais' => 's',
    ];

    // Resumo (tipo 'R', fora da lixeira) da fazenda no dia (AAAA-MM-DD): os
    // campos das seções (chaves de CAMPOS_RESUMO, valores como estão no
    // banco). null se não há, false se a consulta falhar.
    public function lerResumo($fazenda, $dia){
        $fazenda = (int) $fazenda;
        $colunas = [];
        foreach (array_keys(self::CAMPOS_RESUMO) as $campo) {
            $colunas[] = 'tbl_resumo_diario_' . $campo . ' AS ' . $campo;
        }
        $st = mysqli_prepare(
            $this->con,
            "SELECT " . implode(', ', $colunas) . "
               FROM tbl_resumo_diario
              WHERE tbl_resumo_diario_fazenda = ? AND tbl_resumo_diario_data = ?
                AND tbl_resumo_diario_tipo = 'R' AND tbl_resumo_diario_lixeira = 0
              LIMIT 1"
        );
        if (!$st) {
            return false;
        }
        mysqli_stmt_bind_param($st, 'is', $fazenda, $dia);
        if (!mysqli_stmt_execute($st)) {
            mysqli_stmt_close($st);
            return false;
        }
        // bind_result campo a campo (sem depender do mysqlnd no servidor)
        $linha = array_fill_keys(array_keys(self::CAMPOS_RESUMO), null);
        $refs = [];
        foreach ($linha as $campo => $_) {
            $refs[] = &$linha[$campo];
        }
        mysqli_stmt_bind_result($st, ...$refs);
        $achou = mysqli_stmt_fetch($st);
        mysqli_stmt_close($st);
        return $achou ? $linha : null;
    }

    // Seção 7 (Pedidos): dos $uuids informados, os que já têm link do Trello
    // gravado na tela web Solicitações (tbl_solicitacao_trello, fora da
    // lixeira). Devolve a lista desses uuids; [] se nenhum ou se a consulta
    // falhar (ex.: tabela ainda não criada no servidor) — o resumo nunca
    // deixa de funcionar por causa do Trello.
    public function uuidsComTrello(array $uuids){
        $uuids = array_values(array_unique(array_filter($uuids, function ($u) {
            return is_string($u) && $u !== '';
        })));
        if (count($uuids) === 0) {
            return [];
        }
        // try: no PHP 8 o mysqli lança exceção se a tabela não existir
        try {
            $st = @mysqli_prepare(
                $this->con,
                "SELECT tbl_solicitacao_trello_uuid FROM tbl_solicitacao_trello
                  WHERE tbl_solicitacao_trello_lixeira = 0
                    AND tbl_solicitacao_trello_uuid IN (" . implode(',', array_fill(0, count($uuids), '?')) . ")"
            );
            if (!$st) {
                return [];
            }
            mysqli_stmt_bind_param($st, str_repeat('s', count($uuids)), ...$uuids);
            if (!mysqli_stmt_execute($st)) {
                mysqli_stmt_close($st);
                return [];
            }
            mysqli_stmt_bind_result($st, $uuid);
            $com = [];
            while (mysqli_stmt_fetch($st)) {
                $com[] = (string) $uuid;
            }
            mysqli_stmt_close($st);
            return $com;
        } catch (\Throwable $e) {
            return [];
        }
    }

    // Seção 7 (modal Pedido, select Tipo): modalidades de produto fora da
    // lixeira, em ordem de código: [{ id, descricao }]. null se falhar.
    public function modalidadesProduto(){
        $st = mysqli_prepare(
            $this->con,
            "SELECT tbl_codigo_modalidade, tbl_descricao_modalidade
               FROM tbl_modalidade_produto
              WHERE IFNULL(tbl_modalidade_lixeira, 0) = 0
              ORDER BY tbl_codigo_modalidade"
        );
        if (!$st) {
            return null;
        }
        if (!mysqli_stmt_execute($st)) {
            mysqli_stmt_close($st);
            return null;
        }
        mysqli_stmt_bind_result($st, $id, $descricao);
        $lista = [];
        while (mysqli_stmt_fetch($st)) {
            $lista[] = ["id" => (int) $id, "descricao" => trim((string) $descricao)];
        }
        mysqli_stmt_close($st);
        return $lista;
    }

    // Seção 7 (modal Pedido, select Produto): produtos ativos, fora da
    // lixeira, com a modalidade de cada um, em ordem de descrição:
    // e a apresentação (Saco), a quantidade dela (25) e a unidade (Kg):
    // [{ id, descricao, modalidade, apresentacao, qtd_unidade, unidade }].
    // null se a consulta falhar.
    public function produtosPedido(){
        $st = mysqli_prepare(
            $this->con,
            "SELECT tbl_produto_codigo_id, tbl_produto_descricao, tbl_produto_codigo_modalidade,
                    tab_descricao_apresentacao_produtos, tbl_produto_qtd_unidade, tab_codigo_unidade_produtos
               FROM tbl_produto
               LEFT JOIN tbl_apresentacao_produtos ON tbl_produto_apresentacao = tab_codigo_apresentacao_id
               LEFT JOIN tabela_unidade_produtos ON tbl_produto_unidade = tab_codigo_unidade_id
              WHERE tbl_produto_lixeira = 0
                AND IFNULL(tbl_produto_ativo, 'S') <> 'N'
              ORDER BY tbl_produto_descricao"
        );
        if (!$st) {
            return null;
        }
        if (!mysqli_stmt_execute($st)) {
            mysqli_stmt_close($st);
            return null;
        }
        mysqli_stmt_bind_result($st, $id, $descricao, $modalidade, $apresentacao, $qtdUnidade, $unidade);
        $lista = [];
        while (mysqli_stmt_fetch($st)) {
            $lista[] = [
                "id"           => (int) $id,
                "descricao"    => trim((string) $descricao),
                "modalidade"   => (int) $modalidade,
                "apresentacao" => trim((string) $apresentacao),
                "qtd_unidade"  => (float) $qtdUnidade,
                "unidade"      => trim((string) $unidade),
            ];
        }
        mysqli_stmt_close($st);
        return $lista;
    }

    // Seção 5 (modal Mistura(s)): produtos ativos, fora da lixeira, só da
    // Modalidade 1 - Nutrição, em ordem de descrição, com a unidade:
    // [{ id, descricao, unidade }]. null se a consulta falhar.
    public function produtosMistura(){
        $st = mysqli_prepare(
            $this->con,
            "SELECT tbl_produto_codigo_id, tbl_produto_descricao, tab_codigo_unidade_produtos
               FROM tbl_produto
               LEFT JOIN tabela_unidade_produtos ON tbl_produto_unidade = tab_codigo_unidade_id
              WHERE tbl_produto_lixeira = 0
                AND IFNULL(tbl_produto_ativo, 'S') <> 'N'
                AND tbl_produto_codigo_modalidade = 1
              ORDER BY tbl_produto_descricao"
        );
        if (!$st) {
            return null;
        }
        if (!mysqli_stmt_execute($st)) {
            mysqli_stmt_close($st);
            return null;
        }
        mysqli_stmt_bind_result($st, $id, $descricao, $unidade);
        $lista = [];
        while (mysqli_stmt_fetch($st)) {
            $lista[] = [
                "id"        => (int) $id,
                "descricao" => (string) $descricao,
                "unidade"   => (string) ($unidade ?? ''),
            ];
        }
        mysqli_stmt_close($st);
        return $lista;
    }

    // Serviços (JSON, como gravados) do último Resumo (tipo 'R', fora da
    // lixeira) da fazenda ANTES do dia (AAAA-MM-DD): ['data', 'servicos'].
    // null se não há resumo antes, false se a consulta falhar.
    public function servicosDoUltimoResumo($fazenda, $dia){
        $fazenda = (int) $fazenda;
        $st = mysqli_prepare(
            $this->con,
            "SELECT tbl_resumo_diario_data, tbl_resumo_diario_servicos
               FROM tbl_resumo_diario
              WHERE tbl_resumo_diario_fazenda = ? AND tbl_resumo_diario_data < ?
                AND tbl_resumo_diario_tipo = 'R' AND tbl_resumo_diario_lixeira = 0
              ORDER BY tbl_resumo_diario_data DESC
              LIMIT 1"
        );
        if (!$st) {
            return false;
        }
        mysqli_stmt_bind_param($st, 'is', $fazenda, $dia);
        if (!mysqli_stmt_execute($st)) {
            mysqli_stmt_close($st);
            return false;
        }
        mysqli_stmt_bind_result($st, $data, $servicos);
        $achou = mysqli_stmt_fetch($st);
        mysqli_stmt_close($st);
        return $achou ? ['data' => (string) $data, 'servicos' => $servicos] : null;
    }

    // Alterar Resumo: grava os $campos das seções no resumo $id (fora da
    // lixeira), com alterado_em/por. Devolve 'ok' ou 'erro'.
    public function alterarResumo($id, $usuario, $agora, array $campos){
        $nomes = [];
        $tipos = '';
        $valores = [];
        foreach (self::CAMPOS_RESUMO as $campo => $tipo) {
            $nomes[] = 'tbl_resumo_diario_' . $campo;
            $tipos .= $tipo;
            $valores[] = $campos[$campo] ?? null;
        }
        $sql = "UPDATE tbl_resumo_diario SET " . implode(' = ?, ', $nomes) . " = ?,
                    tbl_resumo_diario_alterado_em = ?, tbl_resumo_diario_alterado_por = ?
                WHERE tbl_resumo_diario_id = ? AND tbl_resumo_diario_lixeira = 0
                  AND tbl_resumo_diario_tipo = 'R'";
        $tipos .= 'ssi';
        $valores = array_merge($valores, [$agora, mb_substr((string) $usuario, 0, 30), (int) $id]);
        $st = mysqli_prepare($this->con, $sql);
        if (!$st) {
            return 'erro';
        }
        mysqli_stmt_bind_param($st, $tipos, ...$valores);
        $ok = mysqli_stmt_execute($st);
        mysqli_stmt_close($st);
        return $ok ? 'ok' : 'erro';
    }

    // Registro da fazenda no dia (AAAA-MM-DD), mesmo na lixeira:
    // ['id', 'tipo', 'lixeira'], null se não há, false se a consulta falhar.
    public function registroDoDia($fazenda, $dia){
        $fazenda = (int) $fazenda;
        $st = mysqli_prepare(
            $this->con,
            "SELECT tbl_resumo_diario_id, tbl_resumo_diario_tipo, tbl_resumo_diario_lixeira
               FROM tbl_resumo_diario
              WHERE tbl_resumo_diario_fazenda = ? AND tbl_resumo_diario_data = ?
              LIMIT 1"
        );
        if (!$st) {
            return false;
        }
        mysqli_stmt_bind_param($st, 'is', $fazenda, $dia);
        mysqli_stmt_execute($st);
        mysqli_stmt_bind_result($st, $id, $tipo, $lixeira);
        $achou = mysqli_stmt_fetch($st);
        mysqli_stmt_close($st);
        return $achou
            ? ['id' => (int) $id, 'tipo' => (string) $tipo, 'lixeira' => (int) $lixeira]
            : null;
    }

    // Grava o Resumo (tipo 'R') da fazenda no dia com os $campos das seções
    // (chaves de CAMPOS_RESUMO; as outras são ignoradas). $id = registro na
    // lixeira desse mesmo dia: é reaproveitado (o índice único fazenda +
    // data não deixa criar outro) — volta da lixeira com os dados novos.
    // $deFolga = true: $id é a Folga (fora da lixeira) desse mesmo dia, que
    // o usuário trocou por um Resumo no app — vira Resumo com os dados novos.
    // Devolve 'ok', 'duplicado' (já existe registro no dia) ou 'erro'.
    public function gravarResumo($fazenda, $dia, $usuario, $agora, array $campos, $id = null, $deFolga = false){
        $nomes = [];
        $tipos = '';
        $valores = [];
        foreach (self::CAMPOS_RESUMO as $campo => $tipo) {
            $nomes[] = 'tbl_resumo_diario_' . $campo;
            $tipos .= $tipo;
            $valores[] = $campos[$campo] ?? null;
        }
        $usuario = mb_substr((string) $usuario, 0, 30);

        if ($id === null) {
            $sql = "INSERT INTO tbl_resumo_diario (tbl_resumo_diario_fazenda,
                        tbl_resumo_diario_data, tbl_resumo_diario_tipo, "
                . implode(', ', $nomes) . ",
                        tbl_resumo_diario_incluido_em, tbl_resumo_diario_incluido_por,
                        tbl_resumo_diario_lixeira)
                    VALUES (?, ?, 'R', " . implode(', ', array_fill(0, count($nomes), '?')) . ", ?, ?, 0)";
            $tipos = 'is' . $tipos . 'ss';
            $valores = array_merge([(int) $fazenda, $dia], $valores, [$agora, $usuario]);
        } else {
            $sql = "UPDATE tbl_resumo_diario SET tbl_resumo_diario_tipo = 'R', "
                . implode(' = ?, ', $nomes) . " = ?,
                        tbl_resumo_diario_incluido_em = ?, tbl_resumo_diario_incluido_por = ?,
                        tbl_resumo_diario_alterado_em = NULL, tbl_resumo_diario_alterado_por = NULL,
                        tbl_resumo_diario_lixeira = 0, tbl_resumo_diario_lixeira_em = NULL,
                        tbl_resumo_diario_lixeira_por = NULL
                    WHERE tbl_resumo_diario_id = ? AND "
                . ($deFolga
                    ? "tbl_resumo_diario_tipo = 'F' AND tbl_resumo_diario_lixeira = 0"
                    : "tbl_resumo_diario_lixeira = 1");
            $tipos .= 'ssi';
            $valores = array_merge($valores, [$agora, $usuario, (int) $id]);
        }

        $st = mysqli_prepare($this->con, $sql);
        if (!$st) {
            return 'erro';
        }
        mysqli_stmt_bind_param($st, $tipos, ...$valores);
        $ok = mysqli_stmt_execute($st);
        $codigoErro = mysqli_stmt_errno($st);
        $linhas = mysqli_stmt_affected_rows($st);
        mysqli_stmt_close($st);
        if (!$ok) {
            // 1062 = Duplicate entry
            return $codigoErro === 1062 ? 'duplicado' : 'erro';
        }
        // reaproveitar: outro gravou antes (já não está na lixeira)
        return ($id !== null && $linhas < 1) ? 'duplicado' : 'ok';
    }

    // Grava um registro (Resumo ou Folga). Devolve 'ok', 'duplicado' (a
    // fazenda já tem registro nessa data — índice único fazenda + data) ou
    // 'erro'.
    public function incluir(ResumoDiario $r){
        $st = mysqli_prepare(
            $this->con,
            "INSERT INTO tbl_resumo_diario (tbl_resumo_diario_fazenda, tbl_resumo_diario_incluido_por,
                tbl_resumo_diario_data, tbl_resumo_diario_tipo, tbl_resumo_diario_incluido_em)
             VALUES (?, ?, ?, ?, ?)"
        );
        if (!$st) {
            return 'erro';
        }
        $fazenda = (int) $r->getFazenda();
        $usuario = $r->getUsuario();
        $data = $r->getData();
        $tipo = $r->getTipo();
        $incluidoEm = $r->getIncluidoEm();
        mysqli_stmt_bind_param($st, 'issss', $fazenda, $usuario, $data, $tipo, $incluidoEm);
        $ok = mysqli_stmt_execute($st);
        $codigoErro = mysqli_stmt_errno($st);
        mysqli_stmt_close($st);
        if ($ok) {
            return 'ok';
        }
        // 1062 = Duplicate entry
        return $codigoErro === 1062 ? 'duplicado' : 'erro';
    }

    private function contar($sql, $fazenda, $dia){
        $fazenda = (int) $fazenda;
        $st = mysqli_prepare($this->con, $sql);
        if (!$st) {
            return null;
        }
        mysqli_stmt_bind_param($st, 'is', $fazenda, $dia);
        mysqli_stmt_execute($st);
        mysqli_stmt_bind_result($st, $total);
        mysqli_stmt_fetch($st);
        mysqli_stmt_close($st);
        return (int) $total;
    }
}
