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
                            <div class="row">
                                <?php if ($controle_estoque=='I') : ?>
                                <div class="col-lg-3 col-md-4 col-sm-6 relp-col">
                                    <a class="relp-card" href="form_rel_historico_animais.php?tipo=1" data-toggle="tooltip" data-placement="bottom" data-container="body" title="Movimentações de cada animal">
                                        <i class="fas fa-history relp-icone"></i>
                                        <span class="relp-nome">Histórico de Animais</span>
                                    </a>
                                </div>
                                <?php else : ?>
                                <div class="col-lg-3 col-md-4 col-sm-6 relp-col">
                                    <a class="relp-card" href="form_rel_historico_pesagem_lote.php?tipo=1" data-toggle="tooltip" data-placement="bottom" data-container="body" title="Pesagens de cada lote">
                                        <i class="fas fa-history relp-icone"></i>
                                        <span class="relp-nome">Histórico de Pesagem</span>
                                    </a>
                                </div>
                                <?php endif; ?>

                                <div class="col-lg-3 col-md-4 col-sm-6 relp-col">
                                    <a class="relp-card" href="form_rel_estoque_animais.php" data-toggle="tooltip" data-placement="bottom" data-container="body" title="Saldo de animais por categoria">
                                        <i class="fas fa-layer-group relp-icone"></i>
                                        <span class="relp-nome">Estoque de Animais</span>
                                    </a>
                                </div>

                                <div class="col-lg-3 col-md-4 col-sm-6 relp-col">
                                    <a class="relp-card" href="<?php echo ($controle_estoque=='I') ? 'form_rel_gmd.php' : 'form_rel_gmd_lote.php'; ? data-toggle="tooltip" data-placement="bottom" data-container="body" title="GMD entre pesagens">">
                                        <i class="fas fa-weight relp-icone"></i>
                                        <span class="relp-nome">Ganho de Peso</span>
                                    </a>
                                </div>

                                <div class="col-lg-3 col-md-4 col-sm-6 relp-col">
                                    <a class="relp-card" href="form_rel_mapa_gados.php" data-toggle="tooltip" data-placement="bottom" data-container="body" title="Animais e lotação por pasto">
                                        <i class="fas fa-map-marked-alt relp-icone"></i>
                                        <span class="relp-nome">Mapa de Gado</span>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Reprodutivos e Nutrição e Clima lado a lado -->
                        <div class="row">
                        <?php if ($controle_estoque=='I') : ?>
                        <!-- Reprodutivos -->
                        <div class="col-md-6">
                        <div class="relp-secao relp-roxo">
                            <h4 class="relp-titulo"><i class="fas fa-venus"></i> Reprodutivos</h4>
                            <div class="row">
                                <div class="col-sm-6 relp-col">
                                    <a class="relp-card" href="form_rel_situacao_reprodutiva.php?tipo=1" data-toggle="tooltip" data-placement="bottom" data-container="body" title="Status reprodutivo de cada matriz">
                                        <i class="fas fa-clipboard-check relp-icone"></i>
                                        <span class="relp-nome">Situação Reprodutiva</span>
                                    </a>
                                </div>

                                <div class="col-sm-6 relp-col">
                                    <a class="relp-card" href="form_rel_indices_reprodutivos.php" data-toggle="tooltip" data-placement="bottom" data-container="body" title="Taxas de prenhez e parição">
                                        <i class="fas fa-chart-line relp-icone"></i>
                                        <span class="relp-nome">Índices Reprodutivos</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                        </div>
                        <?php endif; ?>

                        <!-- Nutrição e Clima -->
                        <div class="col-md-6">
                        <div class="relp-secao relp-verde">
                            <h4 class="relp-titulo"><i class="fas fa-seedling"></i> Nutrição e Clima</h4>
                            <div class="row">
                                <div class="col-sm-6 relp-col">
                                    <a class="relp-card" href="form_rel_consumo_nutricao.php?tipo=1" data-toggle="tooltip" data-placement="bottom" data-container="body" title="Consumo por lote e período">
                                        <i class="fas fa-tractor relp-icone"></i>
                                        <span class="relp-nome">Consumo de Nutrição</span>
                                    </a>
                                </div>

                                <div class="col-sm-6 relp-col">
                                    <a class="relp-card" href="form_rel_registro_chuvas.php" data-toggle="tooltip" data-placement="bottom" data-container="body" title="Volume de chuva por período">
                                        <i class="fas fa-cloud-rain relp-icone"></i>
                                        <span class="relp-nome">Chuvas</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                        </div>
                        </div>

                        <!-- Gestão da Fazenda -->
                        <div class="relp-secao relp-laranja">
                            <h4 class="relp-titulo"><i class="fas fa-warehouse"></i> Gestão da Fazenda</h4>
                            <div class="row">
                                <div class="col-lg-3 col-md-4 col-sm-6 relp-col">
                                    <a class="relp-card" href="form_rel_fazenda.php" data-toggle="tooltip" data-placement="bottom" data-container="body" title="Resumo geral da fazenda">
                                        <i class="fas fa-file-invoice relp-icone"></i>
                                        <span class="relp-nome">Relatórios da Fazenda</span>
                                    </a>
                                </div>

                                <!-- Telas ainda não criadas: cartões "Em breve" -->
                                <div class="col-lg-3 col-md-4 col-sm-6 relp-col">
                                    <div class="relp-card relp-em-breve" data-toggle="tooltip" data-placement="bottom" data-container="body" title="Pedidos e atendimentos">
                                        <span class="relp-selo">Em breve</span>
                                        <i class="fas fa-clipboard-list relp-icone"></i>
                                        <span class="relp-nome">Solicitações</span>
                                    </div>
                                </div>

                                <div class="col-lg-3 col-md-4 col-sm-6 relp-col">
                                    <div class="relp-card relp-em-breve" data-toggle="tooltip" data-placement="bottom" data-container="body" title="Tratamentos e vacinas">
                                        <span class="relp-selo">Em breve</span>
                                        <i class="fas fa-notes-medical relp-icone"></i>
                                        <span class="relp-nome">Saúde Animal</span>
                                    </div>
                                </div>

                                <div class="col-lg-3 col-md-4 col-sm-6 relp-col">
                                    <div class="relp-card relp-em-breve" data-toggle="tooltip" data-placement="bottom" data-container="body" title="Controle da jornada da equipe">
                                        <span class="relp-selo">Em breve</span>
                                        <i class="fas fa-user-clock relp-icone"></i>
                                        <span class="relp-nome">Horas Trabalhadas</span>
                                    </div>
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
  $javascript_file_name = 'tabela_animais.js';
  require 'rodape.php';
?>
