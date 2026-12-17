<?php
    include "valida_sessao.inc";
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Creative - Bootstrap 3 Responsive Admin Template">
  <meta name="author" content="GeeksLabs">
  <meta name="keyword" content="Creative, Dashboard, Admin, Template, Theme, Bootstrap, Responsive, Retina, Minimal">
  <link rel="shortcut icon" href="img/boi_virtual_preto.ico">
  <title>Boi Virtual</title>

  <!-- Bootstrap CSS -->
  <link href="css/jquery-ui.css" rel="stylesheet" />
  <link href="css/bootstrap.min.css" rel="stylesheet">
  <link href="css/bootstrap-theme.css" rel="stylesheet">
  <link href="css/elegant-icons-style.css" rel="stylesheet" />
  <link href="css/font-awesome.min.css" rel="stylesheet" />
  <link href="css/daterangepicker.css" rel="stylesheet" />
  <link href="css/bootstrap-datepicker.css" rel="stylesheet" />
  <link href="css/bootstrap-colorpicker.css" rel="stylesheet" />
  <link href="css/style.css" rel="stylesheet">
  <link href="css/style-responsive.css" rel="stylesheet" />
  <link href="DataTables-1.10.18/css/dataTables.bootstrap4.min.css"rel="stylesheet" >
  <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.8.2/css/all.css" integrity="sha384-oS3vJWv+0UjzBfQzYUhtDYW+Pj2yciDJxpsK1OYPAYjqT085Qq/1cq5FLXAZQ7Ay" crossorigin="anonymous">
  <link href="css/style-busca.css?<?php echo Versao; ?>" rel="stylesheet">
  <link href="css/relatorios_produtivos.css?<?php echo Versao; ?>" rel="stylesheet">

  <script type="text/javascript">
    function ler_busca() {
        var digitado = $("#nome_pesquisa").val();

        if (digitado=='') {
            $("#tela_busca").hide();
        }
        else {
            $.post("fetch_busca.php", {query: digitado}, function (valor) {
                $("div[id=lido]").html(valor);
                $("#tela_busca").show();
            });
        }
     }

    function sair_busca() {
        $("#nome_pesquisa").val('');
        $("div[id=lido]").html('');
        $("#tela_busca").hide();
    }
  </script>

</head>
 
<body>

  <?php

   @ session_start();   
    if(isset($_SESSION['menu_relatorios'])) {
        $array_relatorios = explode("!",$_SESSION['menu_relatorios']);

        if ($array_relatorios[2] == 0){
            echo '<div class="alert alert-danger alert_erro" id="alert_erro" >';
            echo '<strong class="negrito">Atenção! </strong><span>Você não tem acesso a esse programa!</span>';  
            echo '</div>';         
            exit;
        }
    }
    else {
        echo '<div class="alert alert-danger alert_erro" id="alert_erro" >';
        echo '<strong class="negrito">Atenção! </strong><span>Você não efetuou o login!</span>';  
        echo '</div>';         
        exit;
    }
?>

<!-- container section start -->
<section id="container" class="">

    <!--sidebar start-->
    <?php
        include "cabecalho.php";
        include "opcoes_menu.php"; include "limpar_secao_selecao_matrizes.php"; include "limpar_secao_compra_venda.php"; include "limpar_secao_ctp.php"; include "limpar_secao_ctr.php"; include "limpar_secao_pesagem.php"; include "limpar_secao_movimentacao.php"; include "limpar_secao_nutricao.php"; include "limpar_secao_nascimento.php";
    ?>
    <!--sidebar end-->


    <!--main content start-->
    <section id="main-content">
        <section class="wrapper" style="margin-left: 5px;">
            <span class="caminho-programa">Relatórios <i class="fa fa-angle-right seta-direita"></i> 
            <span class="titulo">Relatórios Financeiros</span></span>

           <div class="row">
                <div class="col-lg-12">
                    <h3 class="page-header"><i class="fas fa-file-alt"></i> 
                    Relatórios Financeiros</h3>
                </div>
            </div>

	        <div class="row">
		        <div class="col-lg-12">
                    <div class="row col-md-12" id="consulta_contas">

                        <div class="relp-busca">
                            <i class="fas fa-search"></i>
                            <input type="text" id="relp_busca" class="form-control" autocomplete="off"
                                   placeholder="Buscar relatório (ex.: caixa, pagamento, venda)">
                        </div>

                        <!-- Caixa e Planejamento -->
                        <div class="relp-secao relp-azul">
                            <h4 class="relp-titulo"><i class="fas fa-wallet"></i> Caixa e Planejamento</h4>
                            <div class="row">
                                <div class="col-lg-3 col-md-4 col-sm-6 relp-col">
                                    <a class="relp-card" href="form_rel_fluxo_caixa.php" data-toggle="tooltip" data-placement="bottom" data-container="body" title="Entradas e saídas dia a dia">
                                        <i class="fas fa-cash-register relp-icone"></i>
                                        <span class="relp-nome">Fluxo de Caixa Diário</span>
                                    </a>
                                </div>

                                <div class="col-lg-3 col-md-4 col-sm-6 relp-col">
                                    <a class="relp-card" href="form_rel_analise_previsto_realizado.php" data-toggle="tooltip" data-placement="bottom" data-container="body" title="Contas planejadas comparadas ao realizado">
                                        <i class="fas fa-balance-scale relp-icone"></i>
                                        <span class="relp-nome">Previsto x Realizado</span>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Contas a Pagar e Receber -->
                        <div class="relp-secao relp-roxo">
                            <h4 class="relp-titulo"><i class="fas fa-exchange-alt"></i> Contas a Pagar e Receber</h4>
                            <div class="row">
                                <div class="col-lg-3 col-md-4 col-sm-6 relp-col">
                                    <a class="relp-card" href="form_rel_analise_pagamento.php?tipo=1" data-toggle="tooltip" data-placement="bottom" data-container="body" title="Contas pagas e a pagar">
                                        <i class="fas fa-file-invoice-dollar relp-icone"></i>
                                        <span class="relp-nome">Análise de Pagamentos</span>
                                    </a>
                                </div>

                                <div class="col-lg-3 col-md-4 col-sm-6 relp-col">
                                    <a class="relp-card" href="form_rel_analise_recebimento.php?tipo=1" data-toggle="tooltip" data-placement="bottom" data-container="body" title="Contas recebidas e a receber">
                                        <i class="fas fa-hand-holding-usd relp-icone"></i>
                                        <span class="relp-nome">Análise de Recebimentos</span>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Comercial -->
                        <div class="relp-secao relp-verde">
                            <h4 class="relp-titulo"><i class="fas fa-handshake"></i> Comercial</h4>
                            <div class="row">
                                <div class="col-lg-3 col-md-4 col-sm-6 relp-col">
                                    <a class="relp-card" href="form_rel_compra_venda.php?tipo=1" data-toggle="tooltip" data-placement="bottom" data-container="body" title="Negociações realizadas no período">
                                        <i class="fas fa-truck-moving relp-icone"></i>
                                        <span class="relp-nome">Compras e Vendas</span>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <p class="relp-vazio" id="relp_vazio">Nenhum relatório encontrado.</p>

                    </div>
    	        </div>
	        </div>

            <!-- page end-->
        </section>
    </section>
</section>

<script src="js/relatorios_produtivos.js?<?php echo Versao; ?>" charset="utf-8" type="text/javascript"></script>

<?php 
  require 'rodape.php';
?>



                
                
