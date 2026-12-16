<?php
    // Barra de progresso (ver funcao_progresso_relatorio.php). A página inteira fica retida (ob_start)
    // e só é enviada no fim: assim a tela de filtros continua aberta mostrando a barra até a listagem ficar pronta.
    include_once "funcao_progresso_relatorio.php";
    ob_start();
    gravar_progresso(2, 'Consultando o plano de contas...');

    // Filtro (conta/local/CC) que também alcança as demais parcelas de um grupo de
    // repetição. O rateio de uma repetição é salvo uma única vez, vinculado ao ctp_id
    // da 1ª ocorrência — sem isso, o filtro só encontrava essa 1ª parcela e ignorava
    // as demais (que compartilham o mesmo ctp_grupo_repeticao).
    // Filtro (conta/local/CC) que também alcança as demais parcelas de um mesmo
    // documento — seja um grupo de repetição (ctp_grupo_repeticao) ou um parcelamento
    // comum (mesmo ctp_numero_doc + fornecedor). O rateio é salvo uma única vez, na
    // 1ª parcela/ocorrência — sem isso, o filtro só encontrava essa 1ª linha.
    function condicao_rateio_ou_grupo($coluna_ctp, $coluna_rateio, $ids_str) {
        return "($coluna_ctp IS NULL AND ctp_id IN (
            SELECT DISTINCT cp2.ctp_id
            FROM contas_pagar cp1
            INNER JOIN contas_pagar cp2 ON (
                (cp1.ctp_grupo_repeticao IS NOT NULL AND cp2.ctp_grupo_repeticao = cp1.ctp_grupo_repeticao)
                OR (cp1.ctp_grupo_repeticao IS NULL AND cp1.ctp_numero_doc IS NOT NULL AND cp1.ctp_numero_doc != ''
                    AND cp2.ctp_codigo_fazenda IS NULL
                    AND cp2.ctp_numero_doc = cp1.ctp_numero_doc
                    AND cp2.ctp_codigo_fornecedor = cp1.ctp_codigo_fornecedor)
                OR (cp1.ctp_grupo_repeticao IS NULL AND (cp1.ctp_numero_doc IS NULL OR cp1.ctp_numero_doc = '')
                    AND cp2.ctp_codigo_fazenda IS NULL
                    AND cp2.ctp_codigo_fornecedor = cp1.ctp_codigo_fornecedor
                    AND cp2.ctp_incluido_em = cp1.ctp_incluido_em)
            )
            WHERE cp1.ctp_id IN (SELECT rc_ctp_id FROM tbl_ctp_rateio WHERE $coluna_rateio IN ($ids_str))
        ))";
    }

    // Resolve o ctp_id onde o rateio de fato foi salvo: em repetição (ctp_grupo_repeticao
    // preenchido), em parcelamento com documento (mesmo ctp_numero_doc + fornecedor), ou em
    // parcelamento SEM número de documento (mesmo fornecedor + ctp_incluido_em idêntico — todas
    // as parcelas de um lançamento são gravadas no mesmo instante). O rateio fica gravado só na
    // 1ª ocorrência/parcela — nunca no ctp_id das demais.
    function resolver_primeiro_ctp_rateio($conector, $ctp_id, $ctp_grupo_repeticao, $ctp_numero_doc = null, $ctp_codigo_fornecedor = null, $ctp_incluido_em = null) {
        if (!empty($ctp_grupo_repeticao)) {
            $gr_esc = mysqli_real_escape_string($conector, $ctp_grupo_repeticao);
            $rs = mysqli_query($conector, "SELECT MIN(ctp_id) AS primeiro_id FROM contas_pagar WHERE ctp_grupo_repeticao = '$gr_esc'");
            $row = $rs ? mysqli_fetch_object($rs) : null;
            return ($row && $row->primeiro_id) ? (int)$row->primeiro_id : $ctp_id;
        }
        if ($ctp_numero_doc !== null && $ctp_numero_doc !== '' && $ctp_codigo_fornecedor !== null) {
            $nd_esc  = mysqli_real_escape_string($conector, $ctp_numero_doc);
            $for_esc = intval($ctp_codigo_fornecedor);
            $rs = mysqli_query($conector, "SELECT MIN(ctp_id) AS primeiro_id FROM contas_pagar WHERE ctp_numero_doc = '$nd_esc' AND ctp_codigo_fornecedor = '$for_esc' AND ctp_codigo_fazenda IS NULL");
            $row = $rs ? mysqli_fetch_object($rs) : null;
            return ($row && $row->primeiro_id) ? (int)$row->primeiro_id : $ctp_id;
        }
        if ($ctp_codigo_fornecedor !== null && $ctp_incluido_em !== null && $ctp_incluido_em !== '') {
            $for_esc  = intval($ctp_codigo_fornecedor);
            $inc_esc  = mysqli_real_escape_string($conector, $ctp_incluido_em);
            $rs = mysqli_query($conector, "SELECT MIN(ctp_id) AS primeiro_id FROM contas_pagar WHERE ctp_codigo_fornecedor = '$for_esc' AND ctp_incluido_em = '$inc_esc' AND ctp_codigo_fazenda IS NULL");
            $row = $rs ? mysqli_fetch_object($rs) : null;
            return ($row && $row->primeiro_id) ? (int)$row->primeiro_id : $ctp_id;
        }
        return $ctp_id;
    }

    include "valida_sessao.inc";
    include "conecta_mysql.inc";

    $data_sistema = date("Y-m-d");
    @ session_start();

    $tipo_relatorio = $_REQUEST["tipo"];
    $codigo_fornecedor = $_REQUEST["fornecedor"];
    $codigo_conta = $_REQUEST["conta"];
    $codigo_fazenda = $_REQUEST["fazendas"];
    $codigo_cc = $_REQUEST["codigo_cc"];
    $data_inicial = $_REQUEST["data_inicial"];
    $data_final = $_REQUEST["data_final"];
    $tipo_rel = $_REQUEST["tipo_rel"];
    $tipo_data = $_REQUEST["tipo_data"];
    $descricao_filtro= $_REQUEST["descricao_filtro"];

    $_SESSION['data_inicio_ctp']=$data_inicial;
    $_SESSION['data_fim_ctp']=$data_final;
    $_SESSION['tipo_data_ctp']=$tipo_data;
    $_SESSION['tipo_rel_ctp']=$tipo_rel; 
    $_SESSION['codigo_c_custo_ctp']=$codigo_cc; 
    $_SESSION['codigo_conta_ctp']=$codigo_conta; 
    $_SESSION['codigo_fornecedor_ctp']=$codigo_fornecedor; 
    $_SESSION['codigo_local_ctp']=$codigo_fazenda;

    $array_conta = $_REQUEST["conta"];
    $conta = array();
    $matriz_itens = explode(",", $array_conta);
    $quantidade_itens = count($matriz_itens);

    // monta array das contas
    for($i=0; $i < $quantidade_itens; $i++) {

        if (substr($matriz_itens[$i], 3, 4) !=0) {
            $conta[$i]=$matriz_itens[$i];
        }
    }

    $conta = implode(',', $conta);

    $wconta = '';

    if ($array_conta!='') {
        $wconta = " AND (ctp_codigo_conta IN($conta) OR " . condicao_rateio_ou_grupo('ctp_codigo_conta', 'rc_codigo_conta', $conta) . ")";
    }

    $fornecedor= array();
    $matriz_itens = explode(",", $codigo_fornecedor);
    $quantidade_itens = count($matriz_itens);

    for($i=0; $i < $quantidade_itens; $i++) {
        $fornecedor[$i]=$matriz_itens[$i];
    }

    $fornecedor = implode(',', $fornecedor);
    $fornecedor = substr($fornecedor,0, -1);

    $wfornecedor = '';

    if ($codigo_fornecedor!='') {
        $wfornecedor = " AND ctp_codigo_fornecedor IN(";
        $wfornecedor.= $fornecedor;
        $wfornecedor.= ")";
    }

    $fazendas= array();
    $matriz_itens = explode(",", $codigo_fazenda);
    $quantidade_itens = count($matriz_itens);

    for($i=0; $i < $quantidade_itens; $i++) {
        $fazendas[$i]=$matriz_itens[$i];
    }

    $fazendas = implode(',', $fazendas);
    $fazendas = substr($fazendas,0, -1);

    $wfazendas = '';

    if ($codigo_fazenda!='') {
        $wfazendas = " AND (ctp_codigo_fazenda IN($fazendas) OR " . condicao_rateio_ou_grupo('ctp_codigo_fazenda', 'rc_codigo_local', $fazendas) . ")";
    }

    $centro_custo= array();
    $matriz_itens = explode(",", $codigo_cc);
    $quantidade_itens = count($matriz_itens);

    for($i=0; $i < $quantidade_itens; $i++) {
        $centro_custo[$i]=$matriz_itens[$i];
    }

    $centro_custo = implode(',', $centro_custo);
    $centro_custo = substr($centro_custo,0, -1);

    $wcc = '';

    if ($codigo_cc!='') {
        $wcc = " AND (ctp_codigo_centro_custos IN($centro_custo) OR " . condicao_rateio_ou_grupo('ctp_codigo_centro_custos', 'rc_codigo_cc', $centro_custo) . ")";
    }

    $a_vencer='';
    $vencidos='';
    $pagos='';

    $conta_inicio = substr($codigo_conta, 0, 7);

    if ($conta_inicio==0 || substr($conta_inicio, 1, 6) == 0){
        if ($conta_inicio==0) {
            $conta_inicio= 2000000;
            $conta_fim= 9999999;
        }
        else {
            $inicio_conta = substr($conta_inicio, 0, 1);
            $conta_inicio= $inicio_conta . '000000';
            $conta_fim=$inicio_conta . 999999;
        }
    }
    else if (substr($conta_inicio, 3, 4)==0){
        $conta_fim=substr($conta_inicio, 0, 3) . 9999;
    }
    else {
        $conta_fim=3999999;
        $conta_inicio=substr($conta_fim, 0, 3) . '0000';
    }

?> 

<!DOCTYPE html>
<html lang="pt-BR">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="shortcut icon" href="img/boi_virtual_preto.ico">
  <title>Boi Virtual</title>

  <!-- Bootstrap CSS 
  <link href="css/jquery-ui.css" rel="stylesheet" />-->
  <link href="css/bootstrap.min.css" rel="stylesheet">
  <link href="css/elegant-icons-style.css" rel="stylesheet" />
  <link href="css/bootstrap-theme.css" rel="stylesheet">
  <link href="css/style.css?<?php echo Versao;?>" rel="stylesheet">
  <link href="css/style-responsive.css" rel="stylesheet" />

  <script src="https://kit.fontawesome.com/30604bf5d3.js" crossorigin="anonymous"></script>

  <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/bs4/dt-1.10.22/r-2.2.6/datatables.min.css"/>

  <link rel="stylesheet" href="css/select-1.13.14.css"> 
  <link href="css/style-busca.css?<?php echo Versao; ?>" rel="stylesheet">

</head>

<body>
    <!-- Barra de progresso enquanto o navegador desenha a listagem (continua a barra da tela de filtros).
         JS puro: o jQuery só é carregado no rodapé. -->
    <div id="barra_tela_fundo" style="position: fixed; top: 0; left: 0; right: 0; bottom: 0; z-index: 2000; background: rgba(0,0,0,0.5);">
        <div style="width: 580px; max-width: 90%; margin: 120px auto 0; background: #fff; border-radius: 6px; padding: 15px; box-shadow: 0 3px 9px rgba(0,0,0,0.5);">
            <p id="barra_tela_etapa" style="margin-bottom: 8px;">Exibindo na tela...</p>
            <div class="progress" style="margin-bottom: 0;">
                <div id="barra_tela" class="progress-bar progress-bar-striped active" role="progressbar" style="width: 95%; min-width: 2em;">95%</div>
            </div>
        </div>
    </div>
    <script>
        function barra_tela(percentual, etapa) {
            var barra = document.getElementById('barra_tela');
            barra.style.width = percentual + '%';
            barra.innerHTML = percentual + '%';
            document.getElementById('barra_tela_etapa').innerHTML = etapa;
        }

        document.addEventListener('DOMContentLoaded', function() {
            var fundo = document.getElementById('barra_tela_fundo');
            fundo.parentNode.removeChild(fundo);
        });
    </script>

    <section id="container" class="">
        <?php
            include "cabecalho.php"; 
            include "limpar_secao_ctp_aceite.php";
            include "opcoes_menu.php"; 
            include "limpar_secao_selecao_matrizes.php"; 
            include "limpar_secao_compra_venda.php";
            include "limpar_secao_ctr.php"; 
            include "limpar_secao_pesagem.php"; 
            include "limpar_secao_movimentacao.php"; 
            include "limpar_secao_nutricao.php"; 
            include "limpar_secao_nascimento.php";

        ?>
    <!--main content start-->
    <section id="main-content">
        <section class="wrapper" style="margin-left: 5px;">
            <span class="caminho-programa">Relatórios <i class="fa fa-angle-right seta-direita"></i><a class="voltar-menu" href="form_relatorios_financeiros.php">Relatórios Financeiros</a><i class="fa fa-angle-right seta-direita"></i>
            <span class="titulo">Análise de Pagamentos</span></span>

            <div class="row">
                <div class="col-lg-12">
                    <h3 class="page-header"><i class="fas fa-search-dollar"></i> Análise de Pagamentos</h3>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-12">
                    <section class="panel-group">
                        <form method="POST" action="#" enctype="multipart/form-data">

                            <div class="panel"> 
                                <div class=panel-body>
                                    <div class="tab-content">
                                        <div id="dados" class="tab-pane active">
                                            <div class="container" id="dados_cliente">

                                                <input type="hidden" id="tipo_relatorio" <?php echo "value='".$tipo_relatorio."'";?>>

                                                <input type="hidden" id="expande_tela" value="S">

                                                <input type="hidden" id="data_inicial"
                                                    <?php echo "value='".$data_inicial."'";?>>

                                                <input type="hidden" id="data_final"
                                                    <?php echo "value='".$data_final."'";?>>

                                                <input type="hidden" id="tipo_rel"
                                                    <?php echo "value='".$tipo_rel."'";?>>

                                                <input type="hidden" id="tipo_data"
                                                    <?php echo "value='".$tipo_data."'";?>>

                                                <input type="hidden" id="descricao_filtro"
                                                    <?php echo "value='".$descricao_filtro."'";?>>

                                                <input type="hidden" id="codigo_fazenda"
                                                    <?php echo "value='".$codigo_fazenda."'";?>>

                                                <input type="hidden" id="codigo_cc"
                                                    <?php echo "value='".$codigo_cc."'";?>>

                                                <input type="hidden" id="codigo_conta"
                                                    <?php echo "value='".$codigo_conta."'";?>>

                                                <input type="hidden" id="codigo_fornecedor"
                                                    <?php echo "value='".$codigo_fornecedor."'";?>>

                                            <div class="row">
                                                <div class="col-md-8">
                                                    <label class="label_consulta_rel">Filtros:</label>
                                                    <span><?php echo $descricao_filtro;?></span>
                                                </div>

                                                <div class="col-md-4">  
                                                    <button type="button" class="btn btn-info pull-right" onclick="voltar_filtro_pagar()">Voltar
                                                    </button>

                                                    <button type="button" class="btn btn-success pull-right" style="margin-right: 6px;" 
                                                    onClick="listar_contas_pagar_excel()">Excel</button>
                                                </div>
                                            </div>

<table class="table table-bordered table-striped table-advance table-hover" id="tabela_analise_pagamento" width="100%">

<thead>
    <tr>
        <th colspan="4" class="text-center"> Conta</th>
        <th class="text-center"> A Vencer</th>
        <th class="text-center"> Vencidos</th>
        <th class="text-center"> Pago</th>
        <th class="text-center"> Total</th>
    </tr>
</thead>

<tbody>
<?php
    $plano_contas = "SELECT * FROM tbl_plano_contas 
        WHERE tbl_plano_contas_codigo_id >=2000000
        ORDER BY tbl_plano_contas_codigo_id ASC"; 

    $plano_contas = mysqli_query($conector, $plano_contas);

    /*$plano_contas = mysqli_query($conector, "SELECT * FROM tbl_plano_contas 
         WHERE tbl_plano_contas_codigo_id >='$conta_inicio' AND 
              tbl_plano_contas_codigo_id <='$conta_fim'
        ORDER BY tbl_plano_contas_codigo_id ASC"); 
    */
    $num_rows_contas = mysqli_num_rows($plano_contas);

    $total_conta_sintetica=0;
    $total_pago_conta_sintetica=0;
    $total_vencida_conta_sintetica=0;
    $total_aberto_conta_sintetica=0;
    $total_avencer_conta_sintetica=0;

    $total_sem_conta=0;
    $total_pago_sem_conta=0;
    $total_vencido_sem_conta=0;
    $total_avencer_sem_conta=0;

    $arry_conta_sintetica = array();
    $arry_conta = array();
    $arry_sub_conta = array();

    $conta_sintetica_anterior = 0;
    $conta_anterior = 0;
    $sub_conta_anterior = 0;

    $index_array_conta_sintetica=0;
    $index_array_conta=0;
    $index_array_sub_conta=0;

    while ($registro_plano_contas = mysqli_fetch_object($plano_contas)){  
        $cod_conta = $registro_plano_contas->tbl_plano_contas_codigo_id;
        $descricao_conta = $registro_plano_contas->tbl_plano_contas_descricao;
        $codigo_conta_sintetica = substr($cod_conta, 0, 1);
        $codigo_sub_conta = substr($cod_conta, 0, 3);
        $codigo_seis_conta = substr($cod_conta, 1, 6);
        $codigo_quatro_conta = substr($cod_conta, 3, 4);

        if ($codigo_conta_sintetica!=$conta_sintetica_anterior){
            $arry_conta_sintetica[$index_array_conta_sintetica]=$codigo_conta_sintetica;
            $index_array_conta_sintetica++;
            $arry_conta_sintetica[$index_array_conta_sintetica]=$descricao_conta;
            $index_array_conta_sintetica++;
            $arry_conta_sintetica[$index_array_conta_sintetica]=0;
            $index_array_conta_sintetica++;
            $arry_conta_sintetica[$index_array_conta_sintetica]=0;
            $index_array_conta_sintetica++;
            $arry_conta_sintetica[$index_array_conta_sintetica]=0;
            $index_array_conta_sintetica++;
            $arry_conta_sintetica[$index_array_conta_sintetica]=0;
            $index_array_conta_sintetica++;
            $conta_sintetica_anterior=$codigo_conta_sintetica;
        }

        if ($codigo_seis_conta!=0 && $codigo_quatro_conta==0){
            if ($codigo_sub_conta!=$sub_conta_anterior){
                if ($sub_conta_anterior==0){
                    $arry_sub_conta[$index_array_sub_conta]=$codigo_sub_conta;
                    $index_array_sub_conta++;
                    $arry_sub_conta[$index_array_sub_conta]=$descricao_conta;
                    $index_array_sub_conta++;
                    $arry_sub_conta[$index_array_sub_conta]=0;
                    $index_array_sub_conta++;
                    $arry_sub_conta[$index_array_sub_conta]=0;
                    $index_array_sub_conta++;
                    $arry_sub_conta[$index_array_sub_conta]=0;
                    $index_array_sub_conta++;
                    $arry_sub_conta[$index_array_sub_conta]=0;
                    $sub_conta_anterior=$codigo_sub_conta;
                }
                else {
                    $index_array_sub_conta++;
                    $arry_sub_conta[$index_array_sub_conta]=$codigo_sub_conta;
                    $index_array_sub_conta++;
                    $arry_sub_conta[$index_array_sub_conta]=$descricao_conta;
                    $index_array_sub_conta++;
                    $arry_sub_conta[$index_array_sub_conta]=0;
                    $index_array_sub_conta++;
                    $arry_sub_conta[$index_array_sub_conta]=0;
                    $index_array_sub_conta++;
                    $arry_sub_conta[$index_array_sub_conta]=0;
                    $index_array_sub_conta++;
                    $arry_sub_conta[$index_array_sub_conta]=0;
                    $sub_conta_anterior=$codigo_sub_conta;
                }
            }
        }
        else if ($codigo_quatro_conta!=0) {
            if ($cod_conta!=$conta_anterior){
                if ($conta_anterior==0){
                    $arry_conta[$index_array_conta]=$cod_conta;
                    $index_array_conta++;
                    $arry_conta[$index_array_conta]=$descricao_conta;
                    $index_array_conta++;
                    $arry_conta[$index_array_conta]=0;
                    $index_array_conta++;
                    $arry_conta[$index_array_conta]=0;
                    $index_array_conta++;
                    $arry_conta[$index_array_conta]=0;
                    $index_array_conta++;
                    $arry_conta[$index_array_conta]=0;
                    $conta_anterior=$cod_conta;
                }
                else {
                    $index_array_conta++;
                    $arry_conta[$index_array_conta]=$cod_conta;
                    $index_array_conta++;
                    $arry_conta[$index_array_conta]=$descricao_conta;
                    $index_array_conta++;
                    $arry_conta[$index_array_conta]=0;
                    $index_array_conta++;
                    $arry_conta[$index_array_conta]=0;
                    $index_array_conta++;
                    $arry_conta[$index_array_conta]=0;
                    $index_array_conta++;
                    $arry_conta[$index_array_conta]=0;
                    $conta_anterior=$cod_conta;
                }
            }
        }
    }

    gravar_progresso(5, 'Consultando os pagamentos...');

    $qtd_contas_sintetica = count($arry_conta_sintetica);
    $qtd_sub_contas = count($arry_sub_conta);
    $qtd_contas = count($arry_conta);

    if ($tipo_data=="E"){
        $contas_pag = "SELECT * FROM contas_pagar
            WHERE ctp_data_emissao >='$data_inicial' AND
                  ctp_data_emissao <='$data_final' 
                  " . $wconta . $wfazendas . $wcc. $wfornecedor . 
            " ORDER BY ctp_codigo_conta, ctp_data_emissao, ctp_numero_doc ASC";
    }
    else if ($tipo_data=="V"){
        $contas_pag = "SELECT * FROM contas_pagar
            WHERE ctp_data_vencimento >='$data_inicial' AND
                  ctp_data_vencimento <='$data_final' 
                  " . $wconta . $wfazendas . $wcc . $wfornecedor . 
            " ORDER BY ctp_codigo_conta, ctp_data_vencimento, ctp_numero_doc ASC";
    }
    else {
        $contas_pag = "SELECT * FROM baixa_contas_pagar
            INNER JOIN contas_pagar
                    ON bcp_id=ctp_id 
            WHERE bcp_data_pagamento >='$data_inicial' AND
                  bcp_data_pagamento <='$data_final' 
                  " . $wconta . $wfazendas . $wcc . $wfornecedor . 
            " ORDER BY ctp_codigo_conta, bcp_data_pagamento, bcp_numero_id  ASC"; 
    }

    $contas_pag = mysqli_query($conector, $contas_pag);
    $num_rows_contas = mysqli_num_rows($contas_pag);

    $lancamentos_processados = 0;

    while ($registro_contas_pagar = mysqli_fetch_object($contas_pag)){
        $lancamentos_processados++;
        if ($lancamentos_processados % 50 == 0) {
            gravar_progresso(5 + 45 * $lancamentos_processados / max($num_rows_contas, 1), 'Processando os pagamentos (' . $lancamentos_processados . ' de ' . $num_rows_contas . ')...');
        }
        $cod_conta = $registro_contas_pagar->ctp_codigo_conta;
        $total_pagar=0;
        $valor_pago=0;
        $total_vencidas=0;
        $total_avencer=0;

        if (substr($conta_inicio, 3, 4)==0 && substr($conta_fim, 3, 4)!=9999){
            if ($cod_conta==$conta_fim){
                $codigo_sub_conta = substr($cod_conta, 0, 3);
                $codigo_conta_sintetica = substr($cod_conta, 0, 1);
                $valor_parcela = $registro_contas_pagar->ctp_valor_parcela;
                $valor_desconto = $registro_contas_pagar->ctp_valor_desconto;
                $valor_juros = $registro_contas_pagar->ctp_valor_juros;
                $valor_outro = $registro_contas_pagar->ctp_outro_valor;

                $emissao = $registro_contas_pagar->ctp_data_emissao;
                $vencimento = $registro_contas_pagar->ctp_data_vencimento;
                $situacao = $registro_contas_pagar->ctp_situacao;
                $numero_id = $registro_contas_pagar->ctp_numero_doc;
                $codigo_fornecedor = $registro_contas_pagar->ctp_codigo_fornecedor;
                $parcela = $registro_contas_pagar->ctp_parcela;
                $nome_for = utf8_encode($registro_contas_pagar->ctp_nome_fornecedor);
                $codigo_banco = $registro_contas_pagar->ctp_codigo_banco;
                $numero_cheque = $registro_contas_pagar->ctp_numero_cheque;
                $ctp_id = $registro_contas_pagar->ctp_id;
                $data_pagamento=0;

                if ($situacao == "P" || $situacao == "C"){
                    $conta_baixada = mysqli_query($conector, "SELECT bcp_valor_pagamento,bcp_data_pagamento FROM baixa_contas_pagar 
                    WHERE bcp_id='$ctp_id'");
                                                                                     
                    while ($registro_conta_baixada = mysqli_fetch_object($conta_baixada)) {
                            $bcp_vlr_pago = $registro_conta_baixada->bcp_valor_pagamento;
                            $valor_pago = $valor_pago + $bcp_vlr_pago;
                            $data_pagamento = new DateTime($registro_conta_baixada->bcp_data_pagamento);
                    }
                }
                else if ($tipo_data=="P"){
                    $valor_pago = $registro_contas_pagar->bcp_valor_pagamento;
                } 

                $total_pagar = $valor_parcela - $valor_desconto + $valor_juros + $valor_outro;

                if ( $tipo_data!="P"){
                    if ($situacao == "C"){
                        if ($vencimento < $data_sistema) {
                            $total_vencidas= $total_pagar - $valor_pago;
                            $total_abertas=  $total_pagar - $valor_pago;
                        } else {
                            $total_avencer= $total_pagar - $valor_pago;
                            $total_abertas= $total_pagar - $valor_pago;
                        }
                    }
                }

                if ( $tipo_data!="P"){
                    if ($situacao != "P" && $situacao != "C") {
                        if ($vencimento < $data_sistema) {
                            $total_vencidas= $total_pagar;
                            $total_abertas=  $total_pagar;
                        } else {
                            $total_avencer= $total_pagar;
                            $total_abertas= $total_pagar;
                        }
                    }
                }

                $fatias = montar_fatias_conta_rateio($conector, $ctp_id, $registro_contas_pagar->ctp_codigo_conta, $total_pagar, $valor_pago, $total_vencidas, $total_avencer, $registro_contas_pagar->ctp_grupo_repeticao, $registro_contas_pagar->ctp_numero_doc, $registro_contas_pagar->ctp_codigo_fornecedor, $registro_contas_pagar->ctp_incluido_em, $fazendas, $centro_custo);

                if (count($fatias) == 0) {
                    $total_sem_conta = $total_sem_conta + $total_pagar;
                    $total_pago_sem_conta = $total_pago_sem_conta + $valor_pago;
                    $total_vencido_sem_conta = $total_vencido_sem_conta + $total_vencidas;
                    $total_avencer_sem_conta = $total_avencer_sem_conta + $total_avencer;

                    // TOTAL GERAL soma tanto as fatias quanto o "rateio sem conta definida" -
                    // sem isso, esses valores ficavam de fora do Total geral quando o rateio
                    // não tinha conta contábil definida.
                    $total_conta_sintetica = $total_conta_sintetica + $total_pagar;
                    $total_pago_conta_sintetica = $total_pago_conta_sintetica + $valor_pago;
                    $total_vencida_conta_sintetica = $total_vencida_conta_sintetica + $total_vencidas;
                    $total_avencer_conta_sintetica = $total_avencer_conta_sintetica + $total_avencer;
                    $total_aberto_conta_sintetica = $total_aberto_conta_sintetica + $total_vencidas + $total_avencer;
                }

                foreach ($fatias as $fatia) {
                    $cod_conta = $fatia['cod_conta'];
                    $total_pagar = $fatia['total_pagar'];
                    $valor_pago = $fatia['valor_pago'];
                    $total_vencidas = $fatia['total_vencidas'];
                    $total_avencer = $fatia['total_avencer'];
                    $codigo_sub_conta = substr($cod_conta, 0, 3);
                    $codigo_conta_sintetica = substr($cod_conta, 0, 1);

                    // TOTAL GERAL usa os valores já fatiados pelo rateio (proporcionais a
                    // conta/local/CC), igual ao detalhamento por conta abaixo — antes, "A
                    // Vencer"/"Vencidos" do TOTAL GERAL somavam o valor bruto do documento
                    // (pré-rateio), inconsistente com "Pago"/"Total", que já eram fatiados.
                    $total_conta_sintetica = $total_conta_sintetica + $total_pagar;
                    $total_pago_conta_sintetica = $total_pago_conta_sintetica + $valor_pago;
                    $total_vencida_conta_sintetica = $total_vencida_conta_sintetica + $total_vencidas;
                    $total_avencer_conta_sintetica = $total_avencer_conta_sintetica + $total_avencer;
                    $total_aberto_conta_sintetica = $total_aberto_conta_sintetica + $total_vencidas + $total_avencer;

                    for ($i = 0; $i < $qtd_contas_sintetica; $i++) {
                        if ($arry_conta_sintetica[$i]==$codigo_conta_sintetica) {
                            $j=$i;
                            $j++;

                            // valor da parcela
                            $j++;
                            $arry_conta_sintetica[$j]=$arry_conta_sintetica[$j] + $total_pagar;

                            // valor pago
                            $j++;
                            $arry_conta_sintetica[$j]=$arry_conta_sintetica[$j] + $valor_pago;

                            // valor vencido
                            $j++;
                            $arry_conta_sintetica[$j]=$arry_conta_sintetica[$j] + $total_vencidas;

                            // valor avencer
                            $j++;
                            $arry_conta_sintetica[$j]=$arry_conta_sintetica[$j] + $total_avencer;
                        }
                    }

                    for ($i = 0; $i < $qtd_contas; $i++) {
                        if ($arry_conta[$i]==$cod_conta) {
                            $j=$i;
                            $j++;

                            // valor da parcela
                            $j++;
                            $arry_conta[$j]=$arry_conta[$j] + $total_pagar;

                            // valor pago
                            $j++;
                            $arry_conta[$j]=$arry_conta[$j] + $valor_pago;

                            // valor vencido
                            $j++;
                            $arry_conta[$j]=$arry_conta[$j] + $total_vencidas;

                            // valor avencer
                            $j++;
                            $arry_conta[$j]=$arry_conta[$j] + $total_avencer;
                        }
                    }

                    for ($i = 0; $i < $qtd_sub_contas; $i++) {
                        if ($arry_sub_conta[$i]==$codigo_sub_conta) {
                            $j=$i;
                            $j++;

                            // valor da parcela
                            $j++;
                            $arry_sub_conta[$j]=$arry_sub_conta[$j] + $total_pagar;

                            // valor pago
                            $j++;
                            $arry_sub_conta[$j]=$arry_sub_conta[$j] + $valor_pago;

                            // valor vencido
                            $j++;
                            $arry_sub_conta[$j]=$arry_sub_conta[$j] + $total_vencidas;

                            // valor avencer
                            $j++;
                            $arry_sub_conta[$j]=$arry_sub_conta[$j] + $total_avencer;
                        }
                    }
                }
            }
        }
        else {
            $codigo_sub_conta = substr($cod_conta, 0, 3);
            $codigo_conta_sintetica = substr($cod_conta, 0, 1);
            $valor_parcela = $registro_contas_pagar->ctp_valor_parcela;
            $valor_desconto = $registro_contas_pagar->ctp_valor_desconto;
            $valor_juros = $registro_contas_pagar->ctp_valor_juros;
            $valor_outro = $registro_contas_pagar->ctp_outro_valor;
            $emissao = $registro_contas_pagar->ctp_data_emissao;
            $vencimento = $registro_contas_pagar->ctp_data_vencimento;
            $situacao = $registro_contas_pagar->ctp_situacao;
            $numero_id = $registro_contas_pagar->ctp_numero_doc;
            $ctp_id = $registro_contas_pagar->ctp_id;
            $codigo_fornecedor = $registro_contas_pagar->ctp_codigo_fornecedor;
            $parcela = $registro_contas_pagar->ctp_parcela;
            $nome_for = utf8_encode($registro_contas_pagar->ctp_nome_fornecedor);
            $numero_cheque = $registro_contas_pagar->ctp_numero_cheque;
            $data_pagamento=0;

            if ($situacao == "P" || $situacao == "C"){
                $conta_baixada = mysqli_query($conector, "SELECT bcp_valor_pagamento,bcp_data_pagamento FROM baixa_contas_pagar 
                    WHERE bcp_id='$ctp_id'");
                                                                                     
                while ($registro_conta_baixada = mysqli_fetch_object($conta_baixada)) {
                        $bcp_vlr_pago = $registro_conta_baixada->bcp_valor_pagamento;
                        $valor_pago = $valor_pago + $bcp_vlr_pago;
                        $data_pagamento = new DateTime($registro_conta_baixada->bcp_data_pagamento);
                }
            }
            else if ($tipo_data=="P"){
                $valor_pago = $registro_contas_pagar->bcp_valor_pagamento;
            } 

            $total_pagar = $valor_parcela - $valor_desconto + $valor_juros + $valor_outro;

            if ( $tipo_data!="P"){
                if ($situacao == "C"){
                    if ($vencimento < $data_sistema) {
                        $total_vencidas= $total_pagar - $valor_pago;
                        $total_abertas=  $total_pagar - $valor_pago;
                    } else {
                        $total_avencer= $total_pagar - $valor_pago;
                        $total_abertas= $total_pagar - $valor_pago;
                    }
                }
            }

            if ( $tipo_data!="P"){
                if ($situacao != "P" && $situacao != "C") {
                    if ($vencimento < $data_sistema) {
                        $total_vencidas= $total_pagar;
                        $total_abertas=  $total_pagar;
                    } else {
                        $total_avencer= $total_pagar;
                        $total_abertas= $total_pagar;
                    }
                }
            }

            $fatias = montar_fatias_conta_rateio($conector, $ctp_id, $registro_contas_pagar->ctp_codigo_conta, $total_pagar, $valor_pago, $total_vencidas, $total_avencer, $registro_contas_pagar->ctp_grupo_repeticao, $registro_contas_pagar->ctp_numero_doc, $registro_contas_pagar->ctp_codigo_fornecedor, $registro_contas_pagar->ctp_incluido_em, $fazendas, $centro_custo);

            if (count($fatias) == 0) {
                $total_sem_conta = $total_sem_conta + $total_pagar;
                $total_pago_sem_conta = $total_pago_sem_conta + $valor_pago;
                $total_vencido_sem_conta = $total_vencido_sem_conta + $total_vencidas;
                $total_avencer_sem_conta = $total_avencer_sem_conta + $total_avencer;

                // TOTAL GERAL soma tanto as fatias quanto o "rateio sem conta definida" -
                // sem isso, esses valores ficavam de fora do Total geral quando o rateio
                // não tinha conta contábil definida.
                $total_conta_sintetica = $total_conta_sintetica + $total_pagar;
                $total_pago_conta_sintetica = $total_pago_conta_sintetica + $valor_pago;
                $total_vencida_conta_sintetica = $total_vencida_conta_sintetica + $total_vencidas;
                $total_avencer_conta_sintetica = $total_avencer_conta_sintetica + $total_avencer;
                $total_aberto_conta_sintetica = $total_aberto_conta_sintetica + $total_vencidas + $total_avencer;
            }

            foreach ($fatias as $fatia) {
                $cod_conta = $fatia['cod_conta'];
                $total_pagar = $fatia['total_pagar'];
                $valor_pago = $fatia['valor_pago'];
                $total_vencidas = $fatia['total_vencidas'];
                $total_avencer = $fatia['total_avencer'];
                $codigo_sub_conta = substr($cod_conta, 0, 3);
                $codigo_conta_sintetica = substr($cod_conta, 0, 1);

                // TOTAL GERAL usa os valores já fatiados pelo rateio (proporcionais a
                // conta/local/CC), igual ao detalhamento por conta abaixo — antes, "A
                // Vencer"/"Vencidos" do TOTAL GERAL somavam o valor bruto do documento
                // (pré-rateio), inconsistente com "Pago"/"Total", que já eram fatiados.
                $total_conta_sintetica = $total_conta_sintetica + $total_pagar;
                $total_pago_conta_sintetica = $total_pago_conta_sintetica + $valor_pago;
                $total_vencida_conta_sintetica = $total_vencida_conta_sintetica + $total_vencidas;
                $total_avencer_conta_sintetica = $total_avencer_conta_sintetica + $total_avencer;
                $total_aberto_conta_sintetica = $total_aberto_conta_sintetica + $total_vencidas + $total_avencer;

                for ($i = 0; $i < $qtd_contas_sintetica; $i++) {
                    if ($arry_conta_sintetica[$i]==$codigo_conta_sintetica) {
                        $j=$i;
                        $j++;
                        // valor da parcela
                        $j++;
                        $arry_conta_sintetica[$j]=$arry_conta_sintetica[$j] + $total_pagar;

                        // valor pago
                        $j++;
                        $arry_conta_sintetica[$j]=$arry_conta_sintetica[$j] + $valor_pago;

                        // valor vencido
                        $j++;
                        $arry_conta_sintetica[$j]=$arry_conta_sintetica[$j] + $total_vencidas;

                        // valor avencer
                        $j++;
                        $arry_conta_sintetica[$j]=$arry_conta_sintetica[$j] + $total_avencer;
                    }
                }

                for ($i = 0; $i < $qtd_contas; $i++) {
                    if ($arry_conta[$i]==$cod_conta) {
                        $j=$i;
                        $j++;

                        // valor da parcela
                        $j++;
                        $arry_conta[$j]=$arry_conta[$j] + $total_pagar;

                        // valor pago
                        $j++;
                        $arry_conta[$j]=$arry_conta[$j] + $valor_pago;

                        // valor vencido
                        $j++;
                        $arry_conta[$j]=$arry_conta[$j] + $total_vencidas;

                        // valor avencer
                        $j++;
                        $arry_conta[$j]=$arry_conta[$j] + $total_avencer;

                    }
                }

                for ($i = 0; $i < $qtd_sub_contas; $i++) {
                    if ($arry_sub_conta[$i]==$codigo_sub_conta) {
                        $j=$i;
                        $j++;

                        // valor da parcela
                        $j++;
                        $arry_sub_conta[$j]=$arry_sub_conta[$j] + $total_pagar;

                        // valor pago
                        $j++;
                        $arry_sub_conta[$j]=$arry_sub_conta[$j] + $valor_pago;

                        // valor vencido
                        $j++;
                        $arry_sub_conta[$j]=$arry_sub_conta[$j] + $total_vencidas;

                        // valor avencer
                        $j++;
                        $arry_sub_conta[$j]=$arry_sub_conta[$j] + $total_avencer;
                    }
                }
            }
        }
    }

    echo '<tr>';
    echo '<td style="background-color: #C2D0D0; color: #1C1C1C; font-weight:bold; width: 15%; border-right: 0;">TOTAL GERAL</td>';
    echo '<td style="background-color: #C2D0D0; color: #1C1C1C; font-weight:bold; border-right: 0;"></td>';
    echo '<td style="background-color: #C2D0D0; color: #1C1C1C; font-weight:bold; border-right: 0;"></td>';
    echo '<td style="background-color: #C2D0D0; color: #1C1C1C; font-weight:bold;"></td>';

    echo '<td width="8%" align="right" style="background-color: #C2D0D0; color: #1C1C1C; font-weight:bold;">'.number_format($total_avencer_conta_sintetica,2,",",".").'</td>';

    echo '<td width="8%" align="right" style="background-color: #C2D0D0; color: #1C1C1C; font-weight:bold;">'.number_format($total_vencida_conta_sintetica,2,",",".").'</td>';

    echo '<td width="8%" align="right" style="background-color: #C2D0D0; color: #1C1C1C; font-weight:bold;">'.number_format($total_pago_conta_sintetica,2,",",".").'</td>';

    echo '<td width="8%" align="right" style="background-color: #C2D0D0; color: #1C1C1C; font-weight:bold;">'.number_format($total_conta_sintetica,2,",",".").'</td>';
    echo '</tr>';

    if ($total_sem_conta != 0) {
        echo '<tr>';
        echo '<td style="background-color: #F0E68C; color: #1C1C1C; font-weight:bold; width: 15%; border-right: 0;">RATEIO SEM CONTA DEFINIDA</td>';
        echo '<td style="background-color: #F0E68C; border-right: 0;"></td>';
        echo '<td style="background-color: #F0E68C; border-right: 0;"></td>';
        echo '<td style="background-color: #F0E68C;"></td>';
        echo '<td width="8%" align="right" style="background-color: #F0E68C; color: #1C1C1C; font-weight:bold;">'.number_format($total_avencer_sem_conta,2,",",".").'</td>';
        echo '<td width="8%" align="right" style="background-color: #F0E68C; color: #1C1C1C; font-weight:bold;">'.number_format($total_vencido_sem_conta,2,",",".").'</td>';
        echo '<td width="8%" align="right" style="background-color: #F0E68C; color: #1C1C1C; font-weight:bold;">'.number_format($total_pago_sem_conta,2,",",".").'</td>';
        echo '<td width="8%" align="right" style="background-color: #F0E68C; color: #1C1C1C; font-weight:bold;">'.number_format($total_sem_conta,2,",",".").'</td>';
        echo '</tr>';
    }

// Barra de progresso: conta quantas contas analíticas têm valor (são as que aparecem),
// para avançar a barra a cada uma (ver avancar_progresso_listagem)
$contas_listagem = 0;
$total_contas_listagem = 0;
for ($p_progresso = 2; $p_progresso < $qtd_contas; $p_progresso += 6) {
    if ($arry_conta[$p_progresso] != 0) {
        $total_contas_listagem++;
    }
}
gravar_progresso(50, 'Montando a listagem...');

$index_conta_sintetica=0;

for ($i = 0; $i < $qtd_contas_sintetica; $i++) {
    $cod_conta_sintetica = $arry_conta_sintetica[$index_conta_sintetica];
    $index_conta_sintetica++;
    $descricao_conta_sintetica = $arry_conta_sintetica[$index_conta_sintetica];
    $index_conta_sintetica++;
    $valor_conta_sintetica = $arry_conta_sintetica[$index_conta_sintetica];
    $index_conta_sintetica++;
    $valor_pago_conta_sintetica = $arry_conta_sintetica[$index_conta_sintetica];
    $index_conta_sintetica++;
    $valor_vencido_conta_sintetica = $arry_conta_sintetica[$index_conta_sintetica];
    $index_conta_sintetica++;
    $valor_avencer_conta_sintetica = $arry_conta_sintetica[$index_conta_sintetica];
    $index_conta_sintetica++;
    $i = $i + 6;     

    if ($valor_conta_sintetica!=0) {
        echo '<tr>';
        echo '<td width="15%" style="background-color: #C2E0E0; color: #1C1C1C; font-weight:bold; border-right: 0;">'.$cod_conta_sintetica.' - '.$descricao_conta_sintetica.'</td>';
        echo '<td style="background-color: #C2E0E0; border-right: 0;"></td>';
        echo '<td style="background-color: #C2E0E0; border-right: 0;"></td>';
        echo '<td style="background-color: #C2E0E0;"></td>';

        echo '<td width="8%" align="right" style="background-color: #C2E0E0; color: #1C1C1C; font-weight:bold;">'.number_format($valor_avencer_conta_sintetica,2,',','.').'</td>';
        echo '<td width="8%" align="right" style="background-color: #C2E0E0; color: #1C1C1C; font-weight:bold;">'.number_format($valor_vencido_conta_sintetica,2,',','.').'</td>';
        echo '<td width="8%" align="right" style="background-color: #C2E0E0; color: #1C1C1C; font-weight:bold;">'.number_format($valor_pago_conta_sintetica,2,',','.').'</td>';
        echo '<td width="8%" align="right" style="background-color: #C2E0E0; color: #1C1C1C; font-weight:bold;">'.number_format($valor_conta_sintetica,2,',','.').'</td>';

        if ($tipo_rel=="A"){
        }

        echo '</tr>';

        $index_sub_conta = 0;

        for ($y = 0; $y < $qtd_sub_contas; $y++) {
         
            $index_sub_conta++;

            if ($index_sub_conta>6){
                if ($valor_sub_conta!=0 && substr($cod_sub_conta, 0,1)==$cod_conta_sintetica){
                    $pla_descricao = str_repeat(" ", 6) . $cod_sub_conta . ' - ' . $descricao_sub_conta;

                    echo '<tr>';
                    echo '<td width="30%" style="background-color: #DEE; color: #696969; font-weight:bold; border-right: 0;">'.$pla_descricao.'</td>';
                    echo '<td style="background-color: #DEE; border-right: 0;"></td>';
                    echo '<td style="background-color: #DEE; border-right: 0;"></td>';
                    echo '<td style="background-color: #DEE;"></td>';

                    echo '<td align="right" style="background-color: #DEE; color: #696969; font-weight:bold;">'.number_format($valor_avencer_sub_conta,2,',','.').'</td>';
                    echo '<td align="right" style="background-color: #DEE; color: #696969; font-weight:bold;">'.number_format($valor_vencido_sub_conta,2,',','.').'</td>';
                    echo '<td align="right" style="background-color: #DEE; color: #696969; font-weight:bold;">'.number_format($valor_pago_sub_conta,2,',','.').'</td>';
                    echo '<td align="right" style="background-color: #DEE; color: #696969; font-weight:bold;">'.number_format($valor_sub_conta,2,',','.').'</td>';

                    if ($tipo_rel=="A"){
                    }
                    echo '</tr>';

                    $index_conta=0;

                    for ($j = 0; $j < $qtd_contas; $j++) {

                        $index_conta++;

                        if ($index_conta>6){
                            if (substr($conta_inicio, 0, 3)==$cod_sub_conta){
                                if ($valor_conta!=0 && substr($conta_inicio, 0,1)==$cod_conta_sintetica){
                                    $pla_descricao = str_repeat(" ", 16) . $conta_inicio . ' - ' . $descricao_conta;
                                    avancar_progresso_listagem();

                                    echo '<tr>';
                                    echo '<td width="40%" style="border-right: 0;">'.$pla_descricao.'</td>';
                                    echo '<td style="border-right: 0;"></td>';
                                    echo '<td style="border-right: 0;"></td>';
                                    echo '<td></td>';

                                    echo '<td align="right">'.number_format($valor_avencer_conta,2,',','.').'</td>';
                                    echo '<td align="right">'.number_format($valor_vencido_conta,2,',','.').'</td>';
                                    echo '<td align="right">'.number_format($valor_pago_conta,2,',','.').'</td>';
                                    echo '<td align="right">'.number_format($valor_conta,2,',','.').'</td>';

                                    if ($tipo_rel=="A"){
                                        $array_contas=ler_notas($conector, $data_sistema,$tipo_data,$data_inicial,$data_final,$conta_inicio,$conta_fim,$wfazendas,$wfornecedor,$wcc,$fazendas,$centro_custo);

                                        for ($k=0; $k < count($array_contas); $k++) { 
                                            if ($k==0){
                                                echo '<tr>';
                                                echo '<td width="8%" style="color: #bfbdbd; font-size: 11px;">Documento/Local</td>';
                                                echo '<td width="38%" style="color: #bfbdbd; font-size: 11px;">Fornecedor</td>';
                                                echo '<td width="7%" style="color: #bfbdbd; font-size: 11px; text-align: center;">Emissão</td>';
                                                echo '<td width="7%" style="color: #bfbdbd; font-size: 11px; text-align: center;">Vencimento</td>';
                                                echo '<td width="10%" style="color: #bfbdbd; font-size: 11px; text-align: center;">Valor</td>';
                                                echo '<td width="10%" style="color: #bfbdbd; font-size: 11px; text-align: center;">Pagamento</td>';
                                                echo '<td width="10%" style="color: #bfbdbd; font-size: 11px; text-align: center;">Vlr Pago</td>';
                                                echo '<td width="10%" style="color: #bfbdbd; font-size: 11px; text-align: center;">Situação</td>';
                                                echo '</tr>';

                                                echo '<tr>';
                                                echo '<td width="8%" style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][0].' '.$array_contas[$k][10].'</td>';
                                                echo '<td width="38%" style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][1].'</td>';
                                                echo '<td width="7%" style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][2].'</td>';
                                                echo '<td width="7%" style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][3].'</td>';
                                                echo '<td width="10%" style="color: #bfbdbd; font-size: 11px; text-align: right;">'.$array_contas[$k][4].'</td>';
                                                echo '<td width="10%" style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][5].'</td>';
                                                echo '<td width="10%" style="color: #bfbdbd; font-size: 11px; text-align: right;">'.$array_contas[$k][6].'</td>';
                                                echo '<td width="10%" style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][7].'</td>';
                                                echo '</tr>';
                                            }
                                            else {
                                                echo '<tr>';
                                                echo '<td style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][0].' '.$array_contas[$k][10].'</td>';
                                                echo '<td style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][1].'</td>';
                                                echo '<td style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][2].'</td>';
                                                echo '<td style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][3].'</td>';
                                                echo '<td style="color: #bfbdbd; font-size: 11px; text-align: right;">'.$array_contas[$k][4].'</td>';
                                                echo '<td style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][5].'</td>';
                                                echo '<td style="color: #bfbdbd; font-size: 11px; text-align: right;">'.$array_contas[$k][6].'</td>';
                                                echo '<td style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][7].'</td>';
                                                echo '</tr>';
                                            }
                                        }

                                        echo '<tr>';
                                        echo '<th class="text-center" style="border-right: 0;"> Conta</th>';
                                        echo '<th style="border-right: 0;"></th>';
                                        echo '<th style="border-right: 0;"></th>';
                                        echo '<th></th>';
                                        echo '<th class="text-center"> A Vencer</th>';
                                        echo '<th class="text-center"> Vencidos</th>';
                                        echo '<th class="text-center"> Pago</th>';
                                        echo '<th class="text-center"> Total</th>';
                                        echo '</tr>';
                                    }
                                    else {
                                        echo '</tr>';
                                    }
                                }
                            }
                            $index_conta=1;
                        }

                        if ($index_conta==1){
                            $conta_inicio = $arry_conta[$j];
                        }
                        else if ($index_conta==2){
                            $descricao_conta = $arry_conta[$j];
                        }
                        else if ($index_conta==3){
                            $valor_conta = $arry_conta[$j];
                        }
                        else if ($index_conta==4){
                            $valor_pago_conta = $arry_conta[$j];
                        }
                        else if ($index_conta==5){
                            $valor_vencido_conta = $arry_conta[$j];
                        }
                        else if ($index_conta==6){
                            $valor_avencer_conta = $arry_conta[$j];
                        }
                    }
                }
                $index_sub_conta=1;
            }

            if ($index_sub_conta==1){
                $cod_sub_conta = $arry_sub_conta[$y];
            }
            else if ($index_sub_conta==2){
                $descricao_sub_conta = $arry_sub_conta[$y];
            }
            else if ($index_sub_conta==3){
                $valor_sub_conta = $arry_sub_conta[$y];
            }
            else if ($index_sub_conta==4){
                $valor_pago_sub_conta = $arry_sub_conta[$y];
            }
            else if ($index_sub_conta==5){
                $valor_vencido_sub_conta = $arry_sub_conta[$y];
            }
            else if ($index_sub_conta==6){
                $valor_avencer_sub_conta = $arry_sub_conta[$y];
            }
        }

        if ($valor_sub_conta!=0 && substr($cod_sub_conta, 0,1)==$cod_conta_sintetica){
            $pla_descricao = str_repeat(" ", 6) . $cod_sub_conta . ' - ' . $descricao_sub_conta;

            echo '<tr>';
            echo '<td width="30%" style="background-color: #DEE; color: #696969; font-weight:bold; border-right: 0;">'.$pla_descricao.'</td>';
            echo '<td style="background-color: #DEE; border-right: 0;"></td>';
            echo '<td style="background-color: #DEE; border-right: 0;"></td>';
            echo '<td style="background-color: #DEE;"></td>';

            echo '<td align="right" style="background-color: #DEE; color: #696969; font-weight:bold;">'.number_format($valor_avencer_sub_conta,2,',','.').'</td>';
            echo '<td align="right" style="background-color: #DEE; color: #696969; font-weight:bold;">'.number_format($valor_vencido_sub_conta,2,',','.').'</td>';
            echo '<td align="right" style="background-color: #DEE; color: #696969; font-weight:bold;">'.number_format($valor_pago_sub_conta,2,',','.').'</td>';
            echo '<td align="right" style="background-color: #DEE; color: #696969; font-weight:bold;">'.number_format($valor_sub_conta,2,',','.').'</td>';

            if ($tipo_rel=="A"){
            }
            echo '</tr>';


            $index_conta=0;

            for ($j = 0; $j < $qtd_contas; $j++) {

                $index_conta++;

                if ($index_conta>6){
                    if (substr($conta_inicio, 0, 3)==$cod_sub_conta){
                        if ($valor_conta!=0 && substr($conta_inicio, 0,1)==$cod_conta_sintetica){
                            $pla_descricao = str_repeat(" ", 16) . $conta_inicio . ' - ' . $descricao_conta;
                            avancar_progresso_listagem();

                            echo '<tr>';
                            echo '<td width="30%" style="border-right: 0;">'.$pla_descricao.'</td>';
                            echo '<td style="border-right: 0;"></td>';
                            echo '<td style="border-right: 0;"></td>';
                            echo '<td ></td>';

                            echo '<td align="right">'.number_format($valor_avencer_conta,2,',','.').'</td>';
                            echo '<td align="right">'.number_format($valor_vencido_conta,2,',','.').'</td>';
                            echo '<td align="right">'.number_format($valor_pago_conta,2,',','.').'</td>';
                            echo '<td align="right">'.number_format($valor_conta,2,',','.').'</td>';

                            if ($tipo_rel=="A"){
                                $array_contas=ler_notas($conector, $data_sistema,$tipo_data,$data_inicial,$data_final,$conta_inicio,$conta_fim,$wfazendas,$wfornecedor,$wcc,$fazendas,$centro_custo);

                                for ($k=0; $k < count($array_contas); $k++) { 
                                    if ($k==0){

                                        echo '<tr>';
                                        echo '<td width="8%" style="color: #bfbdbd; font-size: 11px;">Documento/Local</td>';
                                        echo '<td width="38%" style="color: #bfbdbd; font-size: 11px;">Fornecedor</td>';
                                        echo '<td width="7%" style="color: #bfbdbd; font-size: 11px; text-align: center;">Emissão</td>';
                                        echo '<td width="7%" style="color: #bfbdbd; font-size: 11px; text-align: center;">Vencimento</td>';
                                        echo '<td width="10%" style="color: #bfbdbd; font-size: 11px; text-align: center;">Valor</td>';
                                        echo '<td width="10%" style="color: #bfbdbd; font-size: 11px; text-align: center;">Pagamento</td>';
                                        echo '<td width="10%" style="color: #bfbdbd; font-size: 11px; text-align: center;">Vlr Pago</td>';
                                        echo '<td width="10%" style="color: #bfbdbd; font-size: 11px; text-align: center;">Situação</td>';
                                        echo '</tr>';
                                        
                                        echo '<tr>';
                                        echo '<td style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][0].' '.$array_contas[$k][10].'</td>';
                                        echo '<td style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][1].'</td>';
                                        echo '<td style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][2].'</td>';
                                        echo '<td style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][3].'</td>';
                                        echo '<td style="color: #bfbdbd; font-size: 11px; text-align: right;">'.$array_contas[$k][4].'</td>';
                                        echo '<td style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][5].'</td>';
                                        echo '<td style="color: #bfbdbd; font-size: 11px; text-align: right;">'.$array_contas[$k][6].'</td>';
                                        echo '<td style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][7].'</td>';
                                        echo '</tr>';
                                    }
                                    else {
                                        echo '<tr>';
                                        echo '<td style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][0].' '.$array_contas[$k][10].'</td>';
                                        echo '<td style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][1].'</td>';
                                        echo '<td style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][2].'</td>';
                                        echo '<td style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][3].'</td>';
                                        echo '<td style="color: #bfbdbd; font-size: 11px; text-align: right;">'.$array_contas[$k][4].'</td>';
                                        echo '<td style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][5].'</td>';
                                        echo '<td style="color: #bfbdbd; font-size: 11px; text-align: right;">'.$array_contas[$k][6].'</td>';
                                        echo '<td style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][7].'</td>';
                                        echo '</tr>';
                                    }
                                }
                                echo '<tr>';
                                echo '<th class="text-center" style="border-right: 0;"> Conta</th>';
                                echo '<th style="border-right: 0;"></th>';
                                echo '<th style="border-right: 0;"></th>';
                                echo '<th></th>';
                                echo '<th class="text-center"> A Vencer</th>';
                                echo '<th class="text-center"> Vencidos</th>';
                                echo '<th class="text-center"> Pago</th>';
                                echo '<th class="text-center"> Total</th>';
                                echo '</tr>';
                            }
                            else {
                                echo '</tr>';
                            }
                        }
                    }
                    $index_conta=1;
                }

                if ($index_conta==1){
                    $conta_inicio = $arry_conta[$j];
                }
                else if ($index_conta==2){
                    $descricao_conta = $arry_conta[$j];
                }
                else if ($index_conta==3){
                    $valor_conta = $arry_conta[$j];
                }
                else if ($index_conta==4){
                    $valor_pago_conta = $arry_conta[$j];
                }
                else if ($index_conta==5){
                    $valor_vencido_conta = $arry_conta[$j];
                }
                else if ($index_conta==6){
                    $valor_avencer_conta = $arry_conta[$j];
                }
            }

            if ($valor_conta!=0 && substr($conta_inicio, 0,1)==$cod_conta_sintetica){
                $pla_descricao = str_repeat(" ", 16) . $conta_inicio . ' - ' . $descricao_conta;
                avancar_progresso_listagem();

                echo '<tr>';
                echo '<td width="30%" style="border-right: 0;">'.$pla_descricao.'</td>';
                echo '<td style="border-right: 0;"></td>';
                echo '<td style="border-right: 0;"></td>';
                echo '<td ></td>';

                echo '<td align="right">'.number_format($valor_avencer_conta,2,',','.').'</td>';
                echo '<td align="right">'.number_format($valor_vencido_conta,2,',','.').'</td>';
                echo '<td align="right">'.number_format($valor_pago_conta,2,',','.').'</td>';
                echo '<td align="right">'.number_format($valor_conta,2,',','.').'</td>';

                if ($tipo_rel=="A"){
                    $array_contas=ler_notas($conector, $data_sistema,$tipo_data,$data_inicial,$data_final,$conta_inicio,$conta_fim,$wfazendas,$wfornecedor,$wcc,$fazendas,$centro_custo);

                    for ($k=0; $k < count($array_contas); $k++) { 
                        if ($k==0){
                            echo '<tr>';
                            echo '<td width="8%" style="color: #bfbdbd; font-size: 11px;">Documento/Local</td>';
                            echo '<td width="38%" style="color: #bfbdbd; font-size: 11px;">Fornecedor</td>';
                            echo '<td width="7%" style="color: #bfbdbd; font-size: 11px; text-align: center;">Emissão</td>';
                            echo '<td width="7%" style="color: #bfbdbd; font-size: 11px; text-align: center;">Vencimento</td>';
                            echo '<td width="10%" style="color: #bfbdbd; font-size: 11px; text-align: center;">Valor</td>';
                            echo '<td width="10%" style="color: #bfbdbd; font-size: 11px; text-align: center;">Pagamento</td>';
                            echo '<td width="10%" style="color: #bfbdbd; font-size: 11px; text-align: center;">Vlr Pago</td>';
                            echo '<td width="10%" style="color: #bfbdbd; font-size: 11px; text-align: center;">Situação</td>';
                            echo '</tr>';

                            echo '<tr>';
                            echo '<td style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][0].' '.$array_contas[$k][10].'</td>';
                            echo '<td style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][1].'</td>';
                            echo '<td style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][2].'</td>';
                            echo '<td style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][3].'</td>';
                            echo '<td style="color: #bfbdbd; font-size: 11px; text-align: right;">'.$array_contas[$k][4].'</td>';
                            echo '<td style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][5].'</td>';
                            echo '<td style="color: #bfbdbd; font-size: 11px; text-align: right;">'.$array_contas[$k][6].'</td>';
                            echo '<td style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][7].'</td>';
                            echo '</tr>';
                        }
                        else {
                            echo '<tr>';
                            echo '<td style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][0].' '.$array_contas[$k][10].'</td>';
                            echo '<td style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][1].'</td>';
                            echo '<td style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][2].'</td>';
                            echo '<td style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][3].'</td>';
                            echo '<td style="color: #bfbdbd; font-size: 11px; text-align: right;">'.$array_contas[$k][4].'</td>';
                            echo '<td style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][5].'</td>';
                            echo '<td style="color: #bfbdbd; font-size: 11px; text-align: right;">'.$array_contas[$k][6].'</td>';
                            echo '<td style="color: #bfbdbd; font-size: 11px;">'.$array_contas[$k][7].'</td>';
                            echo '</tr>';
                        }
                    }
                } 
                else {
                    echo '</tr>';
                }
            }
        }
    }
}

    function montar_fatias_conta_rateio($conector, $ctp_id, $cod_conta_header, $total_pagar, $valor_pago, $total_vencidas, $total_avencer, $ctp_grupo_repeticao = null, $ctp_numero_doc = null, $ctp_codigo_fornecedor = null, $ctp_incluido_em = null, $fazendas_ids = '', $cc_ids = '') {
        if ($cod_conta_header !== null && $cod_conta_header !== '') {
            return [[
                'cod_conta' => $cod_conta_header,
                'total_pagar' => $total_pagar,
                'valor_pago' => $valor_pago,
                'total_vencidas' => $total_vencidas,
                'total_avencer' => $total_avencer,
            ]];
        }

        $ctp_id_rateio = resolver_primeiro_ctp_rateio($conector, $ctp_id, $ctp_grupo_repeticao, $ctp_numero_doc, $ctp_codigo_fornecedor, $ctp_incluido_em);

        // soma global do rateio (todas as linhas, sem filtro de local/CC) - denominador
        // da proporção de cada linha, igual ao usado no detalhamento (ler_notas). Não
        // filtrar aqui é o que garante a proporção certa quando o rateio também separa
        // por conta (não só por local/CC).
        $rs_soma = mysqli_query($conector, "SELECT SUM(rc_valor_conta) AS soma FROM tbl_ctp_rateio
            WHERE rc_ctp_id='$ctp_id_rateio' AND rc_codigo_conta IS NOT NULL AND rc_codigo_conta != ''");
        $row_soma = $rs_soma ? mysqli_fetch_object($rs_soma) : null;
        $soma_rateio = $row_soma ? (float)$row_soma->soma : 0;

        if ($soma_rateio == 0) {
            // rateio feito só até local/CC, sem conta contábil definida
            return array();
        }

        // Quando há filtro de Local/Centro de Custos, considera nos totais só as linhas
        // do rateio que casam com o filtro (mesma lógica já usada no detalhamento via
        // ler_notas) - sem isso, o total somava o documento inteiro mesmo filtrando por
        // um local/CC específico.
        $wlocal_rateio = ($fazendas_ids != '') ? " AND rc_codigo_local IN($fazendas_ids)" : '';
        $wcc_rateio = ($cc_ids != '') ? " AND (rc_codigo_cc IS NULL OR rc_codigo_cc IN($cc_ids))" : '';

        $rs = mysqli_query($conector, "SELECT rc_codigo_conta, rc_valor_conta FROM tbl_ctp_rateio
            WHERE rc_ctp_id='$ctp_id_rateio' AND rc_codigo_conta IS NOT NULL AND rc_codigo_conta != ''" . $wlocal_rateio . $wcc_rateio);

        $fatias = array();

        while ($r = mysqli_fetch_object($rs)) {
            $prop = $r->rc_valor_conta / $soma_rateio;
            $fatias[] = [
                'cod_conta' => $r->rc_codigo_conta,
                'total_pagar' => $total_pagar * $prop,
                'valor_pago' => $valor_pago * $prop,
                'total_vencidas' => $total_vencidas * $prop,
                'total_avencer' => $total_avencer * $prop,
            ];
        }

        return $fatias;
    }

    // Barra de progresso: avança a cada conta analítica montada (de 50% até 95%)
    function avancar_progresso_listagem() {
        global $contas_listagem, $total_contas_listagem;

        $contas_listagem++;
        $total = max($total_contas_listagem, $contas_listagem, 1);
        gravar_progresso(50 + 45 * $contas_listagem / $total, 'Montando a listagem (conta ' . $contas_listagem . ' de ' . $total . ')...');
    }

    function ler_notas($conector, $data_sistema,$tipo_data,$data_inicial,$data_final,$conta_inicio,$conta_fim,$wfazendas,$wfornecedor,$wcc,$fazendas_ids='',$cc_ids=''){

        $wconta_notas = " AND (ctp_codigo_conta='$conta_inicio' OR " . condicao_rateio_ou_grupo('ctp_codigo_conta', 'rc_codigo_conta', "'$conta_inicio'") . ")";

        if ($tipo_data=="E"){
            $contas_pag = mysqli_query($conector, "SELECT * FROM contas_pagar
                WHERE ctp_data_emissao >='$data_inicial' AND
                      ctp_data_emissao <='$data_final'" . $wconta_notas . $wfazendas . $wcc . $wfornecedor .
                " ORDER BY ctp_codigo_conta, ctp_data_emissao, ctp_numero_doc ASC");
        }
        else if ($tipo_data=="V"){
            $contas_pag = mysqli_query($conector, "SELECT * FROM contas_pagar
                WHERE ctp_data_vencimento >='$data_inicial' AND
                      ctp_data_vencimento <='$data_final'" . $wconta_notas . $wfazendas . $wcc . $wfornecedor .
                " ORDER BY ctp_codigo_conta, ctp_data_vencimento, ctp_numero_doc ASC");
        }
        else {
            $contas_pag = mysqli_query($conector, "SELECT * FROM baixa_contas_pagar
                INNER JOIN contas_pagar
                        ON bcp_id=ctp_id
                WHERE bcp_data_pagamento >='$data_inicial' AND
                      bcp_data_pagamento <='$data_final'" . $wconta_notas . $wfazendas . $wcc . $wfornecedor .
                " ORDER BY ctp_codigo_conta, bcp_data_pagamento, bcp_numero_id  ASC");
        }


        $ind_array = 0;
        $array_contas = array();

        while ($registro_contas_pag = mysqli_fetch_object($contas_pag)){
            $valor_parcela = $registro_contas_pag->ctp_valor_parcela;
            $valor_desconto = $registro_contas_pag->ctp_valor_desconto;
            $valor_juros = $registro_contas_pag->ctp_valor_juros;
            $valor_outro = $registro_contas_pag->ctp_outro_valor;
            $emissao = $registro_contas_pag->ctp_data_emissao;
            $emissao_edi = new DateTime($registro_contas_pag->ctp_data_emissao);
            $vencimento = $registro_contas_pag->ctp_data_vencimento;
            $vencimento_edi = new DateTime($registro_contas_pag->ctp_data_vencimento);
            $situacao = $registro_contas_pag->ctp_situacao;
            $numero_id = $registro_contas_pag->ctp_numero_doc;
            $ctp_id = $registro_contas_pag->ctp_id;
            $codigo_fornecedor = $registro_contas_pag->ctp_codigo_fornecedor;
            $codigo_fazenda = $registro_contas_pag->ctp_codigo_fazenda;
            $parcela = $registro_contas_pag->ctp_parcela;
            $razao = substr($registro_contas_pag->ctp_nome_fornecedor, 0,38);
            $numero_cheque = $registro_contas_pag->ctp_numero_cheque;
            $conta_pgto = $registro_contas_pag->ctp_conta_pagamento;
            $data_pagamento=0;
            $desc_situacao="";
            $valor_pago=0;

            if ($conta_pgto!=0){
                $conta_pagamento = mysqli_query($conector, "SELECT tbl_conta_pagamento_descricao
                FROM tbl_conta_pagamento
                WHERE tbl_conta_pagamento_id='$conta_pgto'");

                $registro_conta_pagamento = mysqli_fetch_object($conta_pagamento);
                $desc_conta_pgto = utf8_encode($registro_conta_pagamento->tbl_conta_pagamento_descricao);
            }
            else {
                $desc_conta_pgto = '';
            }

            $data_pag_edi='';

            if ($situacao == "P" || $situacao == "C"){
                $conta_baixada = mysqli_query($conector, "SELECT bcp_valor_pagamento,bcp_data_pagamento
                FROM baixa_contas_pagar
                WHERE bcp_id='$ctp_id'");

                while ($registro_conta_baixada = mysqli_fetch_object($conta_baixada)) {
                    $ctp_valor_pago = $registro_conta_baixada->bcp_valor_pagamento;
                    $valor_pago = $valor_pago + $ctp_valor_pago;
                    $data_pag_edi = new DateTime($registro_conta_baixada->bcp_data_pagamento);
                    $data_pag_edi = $data_pag_edi->format('d/m/Y');
                    $data_pagamento = $registro_conta_baixada->bcp_data_pagamento;
                }
            }
            else if ($tipo_data=="P"){
                $valor_pago = $registro_contas_pag->bcp_valor_pagamento;
            }

            $total_pagar = $valor_parcela - $valor_desconto + $valor_juros + $valor_outro;

            if ($situacao == '') {
                if ($vencimento < $data_sistema) {
                    $desc_situacao = " Vencido";
                } else {
                    $desc_situacao = "";
                }
            }
            else if ($situacao == "P") {
                $desc_situacao = " Pago";
            }
            else if ($situacao == "C") {
                if ($vencimento < $data_sistema) {
                    $desc_situacao = " P Parc Vencida";
                }
                else {
                    $desc_situacao = " P Parc";
                }
            }

            if ($numero_id=='') {
                $numero_id='000';
            }

            // Repetição: mostra Mês/Ano da parcela no lugar do número sequencial
            $eh_repeticao_nota = !empty($registro_contas_pag->ctp_grupo_repeticao);
            $parcela_display = $eh_repeticao_nota ? $vencimento_edi->format('m/Y') : $parcela;
            $doc_imp = $numero_id . '/' . $parcela_display;

            if ($codigo_fazenda === null) {
                // Documento rateado: uma linha por local que participa desta conta contábil.
                // Em repetição, o rateio foi salvo só na 1ª ocorrência do grupo — resolve o
                // ctp_id correto antes de consultar tbl_ctp_rateio.
                $ctp_id_rateio_nota = resolver_primeiro_ctp_rateio($conector, $ctp_id, $registro_contas_pag->ctp_grupo_repeticao, $registro_contas_pag->ctp_numero_doc, $registro_contas_pag->ctp_codigo_fornecedor, $registro_contas_pag->ctp_incluido_em);
                $wlocal_rateio = ($fazendas_ids!='') ? " AND rc_codigo_local IN($fazendas_ids)" : '';
                $wcc_rateio = ($cc_ids!='') ? " AND (rc_codigo_cc IS NULL OR rc_codigo_cc IN($cc_ids))" : '';

                // rc_valor_conta representa o valor do documento inteiro (soma de todas as
                // parcelas), não desta parcela. Calcula a proporção de cada local sobre o
                // total do rateio de TODO o documento (todas as contas contábeis, sem
                // filtro de local/CC/conta) e aplica essa proporção ao valor desta parcela
                // específica — dividir só pela soma desta conta (em vez do documento
                // inteiro) dava o valor certo apenas quando o rateio tinha uma única conta
                // contábil; com 2+ contas, o valor ficava igual ao total bruto da conta.
                $rs_soma_rateio = mysqli_query($conector, "SELECT SUM(rc_valor_conta) AS soma
                    FROM tbl_ctp_rateio WHERE rc_ctp_id='$ctp_id_rateio_nota' AND rc_codigo_conta IS NOT NULL AND rc_codigo_conta != ''");
                $row_soma_rateio = mysqli_fetch_object($rs_soma_rateio);
                $soma_rateio_conta = $row_soma_rateio ? (float)$row_soma_rateio->soma : 0;

                $rateio_res = mysqli_query($conector, "SELECT rc_nome_local, rc_valor_conta
                    FROM tbl_ctp_rateio
                    WHERE rc_ctp_id='$ctp_id_rateio_nota' AND rc_codigo_conta='$conta_inicio'" . $wlocal_rateio . $wcc_rateio);

                while ($reg_rateio = mysqli_fetch_object($rateio_res)) {
                    $desc_pessoa = utf8_encode($reg_rateio->rc_nome_local);
                    $prop_local  = ($soma_rateio_conta != 0) ? ($reg_rateio->rc_valor_conta / $soma_rateio_conta) : 0;
                    $valor_fatia = $total_pagar * $prop_local;
                    $valor_pago_fatia = $valor_pago * $prop_local;

                    $dados = [$doc_imp,$razao,$emissao_edi->format('d/m/Y'), $vencimento_edi->format('d/m/Y'),number_format($valor_fatia,2,',','.'), $data_pag_edi, number_format($valor_pago_fatia,2,',','.'), $desc_situacao, $desc_conta_pgto, $numero_cheque, $desc_pessoa];

                    $array_contas[$ind_array] = $dados;
                    $ind_array++;
                }
            }
            else {
                $tbl_pessoa = mysqli_query($conector, "SELECT tbl_pessoa_nome
                FROM tbl_pessoa
                WHERE tbl_pessoa_id='$codigo_fazenda'");

                $registro_pessoa = mysqli_fetch_object($tbl_pessoa);
                $desc_pessoa = utf8_encode($registro_pessoa->tbl_pessoa_nome);

                $dados = [$doc_imp,$razao,$emissao_edi->format('d/m/Y'), $vencimento_edi->format('d/m/Y'),number_format($total_pagar,2,',','.'), $data_pag_edi, number_format($valor_pago,2,',','.'), $desc_situacao, $desc_conta_pgto, $numero_cheque, $desc_pessoa];

                $array_contas[$ind_array] = $dados;
                $ind_array++;
            }
        }
        return $array_contas;
    }


?>
</tbody>
</table>
                                            <div class="row">  
                                                <div class="col-md-12">  
                                                    <button type="button" class="btn btn-info pull-right" onclick="voltar_filtro_pagar()">Voltar
                                                    </button>

                                                    <button type="button" class="btn btn-success pull-right" style="margin-right: 6px;" 
                                                    onClick="listar_contas_pagar_excel()">Excel</button>
                                                </div>
                                            </div>

                                            </div> <!-- fim container -->
                                        </div> <!-- dados-->
                                    </div> <!--tab-content -->

                                </div> <!--panel-body -->
                            </div> <!--panel -->      
                        </form>
                    </section> <!-- panel-group -->
                </div> <!--col-lg-12 2-->
            </div> <!--row 2-->

            <div class="modal fade" id="mensagem_retorno" tabindex="-1" role="dialog" 
                aria-labelledby="myModalLabel" aria-hidden="true" data-backdrop="static">
                <div class="modal-dialog modal-dialog-centered" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                            <h4 class="modal-title">Relatório Análise de Pagamento</h4>
                        </div>
                        <div class="modal-body"></div>
                        <div class="modal-footer">
                        <button data-dismiss="modal" class="btn btn-default" type="button" onclick="finalizar_sair();">Fechar</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal fade" id="mensagem_erro" tabindex="-1" role="dialog" 
                aria-labelledby="myModalLabel" aria-hidden="true" data-backdrop="static">
                <div class="modal-dialog modal-dialog-centered" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                            <h4 class="modal-title">Relatório Análise de Pagamento - Mensagem</h4>
                        </div>
                        <div class="modal-body"></div>
                        <div class="modal-footer">
                            <button data-dismiss="modal" class="btn btn-default" type="button" >Fechar
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal fade" id="aguardar" tabindex="-1" role="dialog"    aria-labelledby="myModalLabel" aria-hidden="true" data-backdrop="static">
                <div class="modal-dialog modal-dialog-centered" role="document">
                    <div class="modal-content">
                        <div class="modal-body">
                            <div class="row">
                                <div class="form-group col-md-12">
                                    <p class="aguardar">Aguarde <i class='fa fa-spinner fa-spin fa-2x' ></i></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section> <!-- wrapper -->
    </section><!--main-content -->


    <!-- Linhas desenhadas; a barra some quando os scripts do rodapé terminarem de carregar (DOMContentLoaded) -->
    <script>barra_tela(100, 'Finalizando...');</script>

<?php
  $javascript_file_name = 'relatorios_financeiros.js';
  require 'rodape.php';

  // Listagem pronta: remove o arquivo da barra de progresso e envia a página
  remover_progresso();
  ob_end_flush();
?>




