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
  <link href="css/rel_horas_trabalhadas.css?<?php echo Versao; ?>" rel="stylesheet">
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
            <span class="titulo">Horas Trabalhadas</span></span>

            <div class="row">
                <div class="col-lg-12">
                    <h3 class="page-header"><i class="fas fa-user-clock"></i> Horas Trabalhadas</h3>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-12">

                    <div class="relhor-body">
                        <div class="relhor-toolbar">
                            <div class="relhor-toolbar-nav">
                                <div class="relhor-fazenda-seletor" id="relhor_fazenda_seletor">
                                    <button type="button" class="relhor-fazenda-botao" id="relhor_fazenda_botao">
                                        <span class="relhor-fazenda-dot" style="display: none;"></span>
                                        <span class="relhor-fazenda-nome">Selecione a Fazenda</span>
                                        <i class="fas fa-chevron-down"></i>
                                    </button>
                                    <div class="relhor-fazenda-lista">
                                        <!-- Várias fazendas: "Todas as fazendas" marca/desmarca todas de uma vez -->
                                        <label class="relhor-fazenda-item relhor-fazenda-todas">
                                            <input type="checkbox" id="relhor_fazenda_todas" autocomplete="off">
                                            Todas as fazendas
                                        </label>
                                    <?php
                                        // Mesmo layout e mesma paleta de cores da Agenda / Relatórios da Fazenda (várias fazendas: checkbox)
                                        $paleta_cores_fazenda = array('#378ADD', '#1D9E75', '#D85A30', '#993556', '#BA7517', '#7F77DD', '#639922', '#4A90A4');
                                        $indice_cor_fazenda = 0;

                                        while ($reg_local = mysqli_fetch_object($tbl_local)) {
                                            if (in_array((string) $reg_local->tbl_pessoa_id, $array_locais_usuario)) {
                                                $cor_fazenda = $paleta_cores_fazenda[$indice_cor_fazenda % count($paleta_cores_fazenda)];
                                                $indice_cor_fazenda++;
                                    ?>
                                                <label class="relhor-fazenda-item">
                                                    <input type="checkbox" class="relhor-fazenda-check" autocomplete="off" value="<?php echo (int) $reg_local->tbl_pessoa_id; ?>">
                                                    <span class="relhor-fazenda-dot" style="background: <?php echo $cor_fazenda; ?>;"></span>
                                                    <?php echo htmlspecialchars($reg_local->tbl_pessoa_nome); ?>
                                                </label>
                                    <?php
                                            }
                                        }
                                    ?>
                                    </div>
                                </div>
                                <i class="fas fa-chevron-left" id="relhor_anterior" data-toggle="tooltip" data-placement="bottom" title="Período anterior"></i>
                                <i class="fas fa-chevron-right" id="relhor_proximo" data-toggle="tooltip" data-placement="bottom" title="Próximo período"></i>
                                <span id="relhor_periodo_titulo"></span>
                                <span class="relhor-calendario" id="relhor_calendario">
                                    <i class="far fa-calendar-alt"></i>
                                    <input type="date" id="relhor_data_dia">
                                </span>
                            </div>
                            <!-- Padrão desta tela: Mensal (mês atual). Logo depois, o botão Resumo Mensal (marcar/desmarcar) -->
                            <div class="relhor-periodo-grupo">
                                <div class="relhor-view-switch">
                                    <button type="button" class="relhor-view-btn" data-periodo="D">Diário</button>
                                    <button type="button" class="relhor-view-btn" data-periodo="S">Semanal</button>
                                    <button type="button" class="relhor-view-btn active" data-periodo="M">Mensal</button>
                                </div>
                                <button type="button" class="relhor-resumo-btn" id="relhor_resumo_mensal" aria-pressed="false">
                                    <i class="far fa-square"></i> Resumo Mensal
                                </button>
                            </div>
                            <!-- Voltar e Excel: todo à direita, na linha dos filtros -->
                            <div class="relhor-acoes">
                                <button type="button" class="btn btn-info" onclick="window.location.href='form_relatorios_produtivos.php'">Voltar</button>
                                <button type="button" class="btn btn-success" id="relhor_excel">Excel</button>
                            </div>
                        </div>

                        <div class="relhor-dados-area" id="relhor_dados">
                            <div class="relhor-mensagem-vazia">Selecione uma Fazenda</div>
                        </div>
                    </div>

                </div>
            </div>
            <!-- page end-->
        </section>
    </section>
</section>

<?php
  $javascript_file_name = 'rel_horas_trabalhadas.js';
  require 'rodape.php';
?>
