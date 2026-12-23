<?php
    include "valida_sessao.inc";
    include "conecta_mysql.inc";

    $data_sistema = date("Y-m-d");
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
  <link href="css/style.css?<?php echo Versao; ?>" rel="stylesheet">
  <link href="css/style-responsive.css" rel="stylesheet" />
  <link href="css/tabela_trello_fazenda.css?<?php echo Versao; ?>" rel="stylesheet">

  <script src="https://kit.fontawesome.com/30604bf5d3.js" crossorigin="anonymous"></script>

  <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/v/bs4/dt-1.10.22/r-2.2.6/datatables.min.css"/>

  <link rel="stylesheet" href="css/select-1.13.14.css">

</head>

<body>

  <?php

    @ session_start();

    if(isset($_SESSION['menu_parametros'])) {
        $array_parametros = explode("!",$_SESSION['menu_parametros']);

        if (empty($array_parametros[25])){
            echo '<div class="alert alert-danger alert_erro" id="alert_erro" >';
            echo '<strong class="negrito">Atenção! </strong><span>Você não tem acesso a esse programa!</span>';
            echo '</div>';
            exit;
        }
    }
    else {
        echo '<div class="alert alert-danger alert_erro" id="alert_erro" >';
        echo '<strong class="negrito">Atenção! </strong><span>Você não efetuol o login!</span>';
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
            <span class="caminho-programa">Parametros <i class="fa fa-angle-right seta-direita"></i>
            <span class="titulo">Trello por Fazenda</span></span>

            <div class="row">
                <div class="col-lg-12">
                    <h3 class="page-header"><i class="fab fa-trello"></i> Trello por Fazenda</h3>
                </div>
            </div>
            <div class="row">
                <div class="col-lg-12">

                    <!-- Situação da ligação com o Trello e da configuração geral (preenchido por js/tabela_trello_fazenda.js) -->
                    <div class="alert alert-info trello-par-status" id="trello_status">
                        <i class="fas fa-spinner fa-spin"></i> Verificando a ligação com o Trello...
                    </div>

                    <div class="form-group">
                        <input type="button" class="btn btn-primary" value="Incluir Novo" onclick="incluir_novo()"/>
                        <button type="button" class="btn btn-info" onclick="trello_abrir_geral()"><i class="fas fa-cog"></i> Configuração Geral</button>
                    </div>

                    <div id="lista_trello_fazenda">
                    </div>

                </div>
            </div>
            <!-- page end-->

            <!-- Incluir / Editar / Consultar / Lixeira de uma fazenda -->
            <div class="modal fade" id="modal_incluir" tabindex="-1" role="dialog"
             aria-labelledby="modal_incluirCenterTitle" aria-hidden="true" data-backdrop="static">

                <div class="modal-lg modal-dialog modal-dialog-centered" role="document" style="width: 100%;">
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                            <h4 class="modal-title" id="modal_incluirLabel">Trello por Fazenda - Incluir</h4>
                        </div>

                        <div class="modal-body">
                            <form method="POST" action="gravar_trello_fazenda.php" id="form_gravar_trello_fazenda" onsubmit="return false;">
                                <input name="codigo_conta" type="hidden" id="codigo_conta">
                                <input type="hidden" name="tipo_gravacao" id="tipo_gravacao" value="0">

                                <ul class="nav nav-tabs m-bot15">
                                    <li class="active">
                                        <a data-toggle="tab" href="#dados">Dados</a>
                                    </li>
                                </ul>

                                <div class="tab-content">
                                    <div id="dados" class="tab-pane active">
                                        <div class="row">
                                            <div class="form-group col-md-5">
                                                <label for="fazenda" class="control-label"><span class="required">*</span> Fazenda</label>
                                                <select name="fazenda" class="form-control" id="fazenda">
                                                    <option value="">Selecione</option>
                                                    <?php
                                                        $tbl_local = mysqli_query($conector, "SELECT tbl_pessoa_id, tbl_pessoa_nome FROM tbl_pessoa
                                                                                              WHERE tbl_pessoa_classe = 4 AND tbl_pessoa_lixeira = 0
                                                                                              ORDER BY tbl_pessoa_nome");
                                                        while ($tbl_local && ($reg_local = mysqli_fetch_object($tbl_local))) {
                                                            echo '<option value="' . (int) $reg_local->tbl_pessoa_id . '">'
                                                               . htmlspecialchars($reg_local->tbl_pessoa_nome, ENT_QUOTES, 'UTF-8') . '</option>';
                                                        }
                                                    ?>
                                                </select>
                                            </div>
                                            <div class="form-group col-md-2">
                                                <label for="sigla" class="control-label"><span class="required">*</span> Sigla</label>
                                                <input name="sigla" type="text" class="form-control" id="sigla" maxlength="10" onkeyup="maiuscula(this)" placeholder="Ex.: CB">
                                            </div>
                                            <div class="form-group col-md-3">
                                                <label for="proximo_numero" class="control-label"><span class="required">*</span> Próximo Número</label>
                                                <input name="proximo_numero" type="number" class="form-control" id="proximo_numero" min="1" max="999999" step="1">
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="form-group col-md-5">
                                                <label for="quadro" class="control-label"><span class="required">*</span> Quadro do Trello</label>
                                                <select class="form-control trello-select-quadro" id="quadro" data-lista="#lista"></select>
                                            </div>
                                            <div class="form-group col-md-5">
                                                <label for="lista" class="control-label"><span class="required">*</span> Lista dos Cartões Novos</label>
                                                <select class="form-control" id="lista"></select>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="form-group col-md-12">
                                                <small class="text-muted" id="trello_fazenda_exemplo"></small><br>
                                                <small class="text-muted" id="trello_fazenda_auditoria"></small>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="form-group col-md-12">
                                                <button type="button" class="btn btn-primary confirma_gravar" onClick="gravar_trello_fazenda()">Confirmar Inclusão</button>
                                                <button type="button" class="btn btn-info pull-right voltar_inclusao" onClick="voltar_inclusao()">Voltar</button>
                                                <button type="button" class="btn btn-info pull-right voltar" data-dismiss="modal">Voltar</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Configuração Geral: lista onde o cartão é encerrado e modo teste -->
            <div class="modal fade" id="modal_geral" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static">
                <div class="modal-lg modal-dialog modal-dialog-centered" role="document" style="width: 100%;">
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                            <h4 class="modal-title">Trello por Fazenda - Configuração Geral</h4>
                        </div>
                        <div class="modal-body">
                            <fieldset class="scheduler-border">
                                <legend class="scheduler-border fonte-legend">Onde o cartão é encerrado</legend>
                                <p class="text-muted">Quando o cartão de uma solicitação cair nesta lista, a solicitação passa a "Finalizada".</p>
                                <div class="row">
                                    <div class="form-group col-md-6">
                                        <label for="final_quadro" class="control-label"><span class="required">*</span> Quadro do Trello</label>
                                        <select class="form-control trello-select-quadro" id="final_quadro" data-lista="#final_lista"></select>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label for="final_lista" class="control-label"><span class="required">*</span> Lista de Finalizados</label>
                                        <select class="form-control" id="final_lista"></select>
                                    </div>
                                </div>
                            </fieldset>

                            <fieldset class="scheduler-border">
                                <legend class="scheduler-border fonte-legend">Modo teste</legend>
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox" id="modo_teste"> Ligado: os cartões são criados com a palavra <b>TESTE</b> no título
                                        e não gastam número da sequência da fazenda
                                    </label>
                                </div>
                            </fieldset>

                            <small class="text-muted" id="trello_geral_auditoria"></small>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                            <button type="button" class="btn btn-primary" id="trello_gravar_geral" onclick="trello_gravar_geral()">Gravar</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal fade" id="mensagem_retorno" tabindex="-1" role="dialog"
                aria-labelledby="myModalLabel" aria-hidden="true" data-backdrop="static">
                <div class="modal-dialog modal-dialog-centered" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                            <h4 class="modal-title">Trello por Fazenda </h4>
                        </div>
                        <div class="modal-body"></div>
                        <div class="modal-footer">
                            <button data-dismiss="modal" class="btn btn-default" type="button" onclick="location.reload();">Fechar</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal fade" id="mensagem_retorno_inclusao" tabindex="-1" role="dialog"
                aria-labelledby="myModalLabel" aria-hidden="true" data-backdrop="static">
                <div class="modal-dialog modal-dialog-centered" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                            <h4 class="modal-title">Trello por Fazenda </h4>
                        </div>
                        <div class="modal-body"></div>
                        <div class="modal-footer">
                            <button data-dismiss="modal" class="btn btn-default" type="button" onclick="location.reload();">Fechar</button>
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
                            <h4 class="modal-title">Trello por Fazenda - Erro</h4>
                        </div>
                        <div class="modal-body"></div>
                        <div class="modal-footer">
                            <button data-dismiss="modal" class="btn btn-default" type="button" >Fechar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </section>

<?php
  $javascript_file_name = 'tabela_trello_fazenda.js';
  require 'rodape.php';
?>
