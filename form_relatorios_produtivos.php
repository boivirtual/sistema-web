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

</head>

<body>

  <?php

   @ session_start();   
    if(isset($_SESSION['menu_relatorios'])) {
        $array_relatorios = explode("!",$_SESSION['menu_relatorios']);

        if ($array_relatorios[0] == 0){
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

    $controle_estoque = $_SESSION['controle_estoque'];

    $_SESSION['tipo_rel_historico_animais']='G'; 
    $_SESSION['categoria_historico_animais']=''; 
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
            <span class="titulo">Relatórios Produtivos</span></span>

           <div class="row">
                <div class="col-lg-12">
                    <h3 class="page-header"><i class="fas fa-file-alt"></i> 
                    Relatórios Produtivos</h3>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-12">
                    <div class="row col-md-12" id="consulta_contas">

                        <div class="relp-busca">
                            <i class="fas fa-search"></i>
                            <input type="text" id="relp_busca" class="form-control" autocomplete="off"
                                   placeholder="Buscar relatório (ex.: chuva, peso, matriz)">
                        </div>

                        <!-- Animais -->
                        <div class="relp-secao relp-azul">
                            <h4 class="relp-titulo"><i class="fas fa-paw"></i> Animais</h4>
                            <div class="relp-botoes">
                                <?php if ($controle_estoque=='I') : ?>
                                <a class="btn btn-primary relp-btn" href="form_rel_historico_animais.php?tipo=1"><i class="fas fa-history"></i> Histórico de Animais</a>
                                <?php else : ?>
                                <a class="btn btn-primary relp-btn" href="form_rel_historico_pesagem_lote.php?tipo=1"><i class="fas fa-history"></i> Histórico de Pesagem</a>
                                <?php endif; ?>
                                <a class="btn btn-primary relp-btn" href="form_rel_estoque_animais.php"><i class="fas fa-layer-group"></i> Estoque de Animais</a>
                                <a class="btn btn-primary relp-btn" href="<?php echo ($controle_estoque=='I') ? 'form_rel_gmd.php' : 'form_rel_gmd_lote.php'; ?>"><i class="fas fa-weight"></i> Ganho de Peso</a>
                                <a class="btn btn-primary relp-btn" href="form_rel_mapa_gados.php"><i class="fas fa-map-marked-alt"></i> Mapa de Gado</a>
                            </div>
                        </div>

                        <?php if ($controle_estoque=='I') : ?>
                        <!-- Reprodutivos -->
                        <div class="relp-secao relp-roxo">
                            <h4 class="relp-titulo"><i class="fas fa-venus"></i> Reprodutivos</h4>
                            <div class="relp-botoes">
                                <a class="btn btn-primary relp-btn" href="form_rel_situacao_reprodutiva.php?tipo=1"><i class="fas fa-clipboard-check"></i> Situação Reprodutiva</a>
                                <a class="btn btn-primary relp-btn" href="form_rel_indices_reprodutivos.php"><i class="fas fa-chart-line"></i> Índices Reprodutivos</a>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Nutrição e Clima -->
                        <div class="relp-secao relp-verde">
                            <h4 class="relp-titulo"><i class="fas fa-seedling"></i> Nutrição e Clima</h4>
                            <div class="relp-botoes">
                                <a class="btn btn-primary relp-btn" href="form_rel_consumo_nutricao.php?tipo=1"><i class="fas fa-tractor"></i> Consumo de Nutrição</a>
                                <a class="btn btn-primary relp-btn" href="form_rel_registro_chuvas.php"><i class="fas fa-cloud-rain"></i> Chuvas</a>
                            </div>
                        </div>

                        <!-- Gestão da Fazenda -->
                        <div class="relp-secao relp-laranja">
                            <h4 class="relp-titulo"><i class="fas fa-warehouse"></i> Gestão da Fazenda</h4>
                            <div class="relp-botoes">
                                <a class="btn btn-primary relp-btn" href="form_rel_fazenda.php"><i class="fas fa-file-invoice"></i> Relatórios da Fazenda</a>
                                <!-- Telas ainda não criadas: botões "em breve" (não clicáveis) -->
                                <span class="btn btn-primary relp-btn disabled"><i class="fas fa-clipboard-list"></i> Solicitações <span class="badge relp-selo">em breve</span></span>
                                <span class="btn btn-primary relp-btn disabled"><i class="fas fa-notes-medical"></i> Saúde Animal <span class="badge relp-selo">em breve</span></span>
                                <span class="btn btn-primary relp-btn disabled"><i class="fas fa-user-clock"></i> Horas Trabalhadas <span class="badge relp-selo">em breve</span></span>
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
  $javascript_file_name = 'tabela_animais.js';
  require 'rodape.php';
?>
