<?php
    include "valida_sessao.inc";
    include "conecta_mysql.inc";
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="shortcut icon" href="img/boi_virtual_preto.ico">
  <title>Boi Virtual</title>

  <link href="css/bootstrap.min.css" rel="stylesheet">
  <link href="css/elegant-icons-style.css" rel="stylesheet" />
  <link href="css/bootstrap-theme.css" rel="stylesheet">
  <link href="css/style.css" rel="stylesheet">
  <link href="css/style-responsive.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.8.2/css/all.css" integrity="sha384-oS3vJWv+0UjzBfQzYUhtDYW+Pj2yciDJxpsK1OYPAYjqT085Qq/1cq5FLXAZQ7Ay" crossorigin="anonymous">
  <link href="css/style-busca.css?<?php echo Versao; ?>" rel="stylesheet">
  <link href="css/rel_solicitacoes.css?<?php echo Versao; ?>" rel="stylesheet">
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

    // Fazendas liberadas para o usuário logado (mesma regra de form_rel_fazenda.php)
    $codigo_usuario = (int) $_SESSION['id_usuario'];

    $array_locais_usuario = array();

    $query_usuario = mysqli_query($conector_acesso, "SELECT local_usuario FROM usuario
                                                     WHERE id_usuario = $codigo_usuario AND lixeira_usuario = 0");

    if ($query_usuario && mysqli_num_rows($query_usuario) != 0) {
        $reg_usuario = mysqli_fetch_assoc($query_usuario);

        foreach (explode(',', $reg_usuario['local_usuario']) as $value) {
            $value = trim($value);
            if ($value !== '') {
                $array_locais_usuario[] = $value;
            }
        }
    }

    $tbl_local = mysqli_query($conector, "SELECT tbl_pessoa_id, tbl_pessoa_nome FROM tbl_pessoa
                                          WHERE tbl_pessoa_classe = 4 AND tbl_pessoa_lixeira = 0
                                          ORDER BY tbl_pessoa_id");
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
            <a href="form_relatorios_produtivos.php" style="color: inherit;">Relatórios Produtivos</a> <i class="fa fa-angle-right seta-direita"></i>
            <span class="titulo">Solicitações</span></span>

            <div class="row">
                <div class="col-lg-12">
                    <h3 class="page-header"><i class="fas fa-clipboard-list"></i> Solicitações</h3>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-12">

                    <div class="relsol-body">
                        <div class="relsol-toolbar">
                            <div class="relsol-toolbar-nav">
                                <div class="relsol-fazenda-seletor" id="relsol_fazenda_seletor">
                                    <button type="button" class="relsol-fazenda-botao" id="relsol_fazenda_botao">
                                        <span class="relsol-fazenda-dot" style="display: none;"></span>
                                        <span class="relsol-fazenda-nome">Selecione a Fazenda</span>
                                        <i class="fas fa-chevron-down"></i>
                                    </button>
                                    <div class="relsol-fazenda-lista">
                                        <!-- Várias fazendas: "Todas as fazendas" marca/desmarca todas de uma vez -->
                                        <label class="relsol-fazenda-item relsol-fazenda-todas">
                                            <input type="checkbox" id="relsol_fazenda_todas" autocomplete="off" checked>
                                            Todas as fazendas
                                        </label>
                                    <?php
                                        // Mesmo layout e mesma paleta de cores da Agenda / Relatórios da Fazenda (várias fazendas: checkbox; ao abrir, todas marcadas)
                                        $paleta_cores_fazenda = array('#378ADD', '#1D9E75', '#D85A30', '#993556', '#BA7517', '#7F77DD', '#639922', '#4A90A4');
                                        $indice_cor_fazenda = 0;

                                        while ($reg_local = mysqli_fetch_object($tbl_local)) {
                                            if (in_array((string) $reg_local->tbl_pessoa_id, $array_locais_usuario)) {
                                                $cor_fazenda = $paleta_cores_fazenda[$indice_cor_fazenda % count($paleta_cores_fazenda)];
                                                $indice_cor_fazenda++;
                                    ?>
                                                <label class="relsol-fazenda-item">
                                                    <input type="checkbox" class="relsol-fazenda-check" autocomplete="off" checked value="<?php echo (int) $reg_local->tbl_pessoa_id; ?>">
                                                    <span class="relsol-fazenda-dot" style="background: <?php echo $cor_fazenda; ?>;"></span>
                                                    <?php echo htmlspecialchars($reg_local->tbl_pessoa_nome); ?>
                                                </label>
                                    <?php
                                            }
                                        }
                                    ?>
                                    </div>
                                </div>
                                <i class="fas fa-chevron-left" id="relsol_anterior" data-toggle="tooltip" data-placement="bottom" title="Período anterior"></i>
                                <i class="fas fa-chevron-right" id="relsol_proximo" data-toggle="tooltip" data-placement="bottom" title="Próximo período"></i>
                                <span id="relsol_periodo_titulo"></span>
                                <span class="relsol-calendario" id="relsol_calendario">
                                    <i class="far fa-calendar-alt"></i>
                                    <input type="date" id="relsol_data_dia">
                                </span>
                            </div>
                            <!-- Padrão desta tela: Semanal (semana atual) -->
                            <div class="relsol-view-switch">
                                <button type="button" class="relsol-view-btn" data-periodo="D">Diário</button>
                                <button type="button" class="relsol-view-btn active" data-periodo="S">Semanal</button>
                                <button type="button" class="relsol-view-btn" data-periodo="M">Mensal</button>
                            </div>
                            <!-- Voltar e Excel: todo à direita, na linha dos filtros -->
                            <div class="relsol-acoes">
                                <button type="button" class="btn btn-info" onclick="window.location.href='form_relatorios_produtivos.php'">Voltar</button>
                                <button type="button" class="btn btn-success" id="relsol_excel">Excel</button>
                            </div>
                        </div>

                        <div class="relsol-dados-area" id="relsol_dados">
                            <div class="relsol-mensagem-vazia">Selecione uma Fazenda</div>
                        </div>
                    </div>

                </div>
            </div>
            <!-- page end-->
        </section>
    </section>
</section>

<!-- Modal do Trello de uma solicitação: criar o cartão (lista da fazenda em Parâmetros > Trello por Fazenda)
     ou colar o link de um cartão que já existe -->
<div class="modal fade" id="relsol_modal_trello" tabindex="-1" role="dialog" data-backdrop="static">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Fechar"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title"><i class="fab fa-trello"></i> <span id="relsol_modal_titulo">Ir para o Trello</span></h4>
            </div>
            <div class="modal-body">
                <fieldset class="scheduler-border">
                    <legend class="scheduler-border fonte-legend">Solicitação</legend>
                    <p class="relsol-modal-resumo" id="relsol_modal_resumo"></p>
                </fieldset>

                <!-- Criar o cartão -->
                <div id="relsol_modal_criar">
                    <fieldset class="scheduler-border">
                        <legend class="scheduler-border fonte-legend">Cartão que será criado</legend>
                        <div class="relsol-modal-item">
                            <span class="control-label">Lista:</span> <span id="relsol_modal_lista"></span>
                        </div>
                        <div class="relsol-modal-item">
                            <span class="control-label">Título:</span> <strong id="relsol_modal_previa"></strong>
                        </div>
                        <p class="text-muted relsol-modal-nota" id="relsol_modal_nota"></p>
                    </fieldset>
                    <a href="#" class="relsol-modal-alternar" id="relsol_modal_ir_colar"><i class="fas fa-link"></i> Já tenho o cartão: colar o link</a>
                </div>

                <!-- Colar o link de um cartão que já existe -->
                <div id="relsol_modal_colar">
                    <div class="alert alert-warning relsol-modal-aviso" id="relsol_modal_aviso" style="display: none;"></div>
                    <div class="form-group">
                        <label class="control-label" for="relsol_modal_link">Link do cartão no Trello</label>
                        <input type="text" class="form-control" id="relsol_modal_link" autocomplete="off"
                               placeholder="https://trello.com/c/...">
                    </div>
                    <a href="#" class="relsol-modal-alternar" id="relsol_modal_ir_criar"><i class="fas fa-plus-circle"></i> Criar o cartão pelo sistema</a>
                </div>

                <div class="alert alert-danger relsol-modal-erro" id="relsol_modal_erro" style="display: none;"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="relsol_modal_criar_btn"><i class="fab fa-trello"></i> Criar cartão</button>
                <button type="button" class="btn btn-primary" id="relsol_modal_gravar"><i class="fas fa-save"></i> Gravar</button>
            </div>
        </div>
    </div>
</div>

<?php
  $javascript_file_name = 'rel_solicitacoes.js';
  require 'rodape.php';
?>
