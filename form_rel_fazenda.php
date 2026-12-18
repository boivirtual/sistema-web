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
  <link href="css/select-1.13.14.css" rel="stylesheet" >
  <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.8.2/css/all.css" integrity="sha384-oS3vJWv+0UjzBfQzYUhtDYW+Pj2yciDJxpsK1OYPAYjqT085Qq/1cq5FLXAZQ7Ay" crossorigin="anonymous">
  <link href="css/style-busca.css?<?php echo Versao; ?>" rel="stylesheet">

  <style>
    .relfaz-body {
        background: #fff;
        border: 1px solid #e3e6e8;
        border-radius: 4px;
    }

    /* Fazenda: botão no topo que abre a lista (mesmas bolinhas coloridas da Agenda) */
    .relfaz-fazenda-seletor {
        position: relative;
    }

    .relfaz-fazenda-botao {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        max-width: 280px;
        padding: 6px 12px;
        font-size: 13px;
        color: #333;
        background: #f7f8f9;
        border: 1px solid #d5dade;
        border-radius: 6px;
        cursor: pointer;
    }

    .relfaz-fazenda-botao:hover,
    .relfaz-fazenda-aberta .relfaz-fazenda-botao {
        border-color: #378ADD;
    }

    .relfaz-fazenda-nome {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .relfaz-toolbar-nav .relfaz-fazenda-botao i {
        font-size: 10px;
    }

    .relfaz-fazenda-lista {
        display: none;
        position: absolute;
        top: 100%;
        left: 0;
        z-index: 20;
        min-width: 240px;
        max-height: 300px;
        overflow-y: auto;
        margin-top: 4px;
        padding: 6px 12px;
        text-align: left;
        background: #fff;
        border: 1px solid #d5dade;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,.12);
    }

    .relfaz-fazenda-aberta .relfaz-fazenda-lista {
        display: block;
    }

    .relfaz-fazenda-item {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        font-weight: normal;
        padding: 7px 2px;
        margin: 0;
        cursor: pointer;
    }

    .relfaz-fazenda-item input {
        margin: 0;
    }

    .relfaz-fazenda-dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .relfaz-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        padding: 12px 16px;
        border-bottom: 1px solid #e3e6e8;
    }

    .relfaz-toolbar-nav {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .relfaz-toolbar-nav i {
        font-size: 14px;
        color: #5c6670;
        cursor: pointer;
    }

    /* Diário: ícone de calendário no lugar das setas; o input date fica escondido embaixo do ícone
       (sem tooltip nativo do navegador) e é aberto pelo clique no ícone */
    .relfaz-calendario {
        position: relative;
        display: none;
        width: 18px;
        height: 18px;
        line-height: 18px;
        text-align: center;
    }

    .relfaz-calendario input {
        position: absolute;
        bottom: 0;
        left: 0;
        width: 1px;
        height: 1px;
        opacity: 0;
        border: 0;
        padding: 0;
        pointer-events: none;
    }

    #relfaz_periodo_titulo {
        font-size: 15px;
        font-weight: 600;
        color: #333;
        white-space: nowrap;
    }

    #relfaz_dias_registro {
        font-size: 13px;
        color: #A0A7AE;
        margin-left: 6px;
        white-space: nowrap;
    }

    .relfaz-view-switch {
        display: inline-flex;
        background: #eef0f2;
        border-radius: 6px;
        padding: 2px;
    }

    .relfaz-view-btn {
        border: none;
        background: transparent;
        font-size: 13px;
        padding: 5px 12px;
        border-radius: 5px;
        cursor: pointer;
        color: #5c6670;
    }

    .relfaz-view-btn.active {
        background: #fff;
        box-shadow: 0 1px 2px rgba(0,0,0,.12);
        font-weight: 600;
        color: #222;
    }

    .relfaz-dados-area {
        padding: 14px 16px;
        min-height: 450px;
    }

    /* Só os cards rolam (altura calculada em relfazAjustarAltura): topo, filtros e responsável ficam parados */
    .relfaz-fixo .relfaz-dados-area {
        display: flex;
        flex-direction: column;
        min-height: 0;
        padding-bottom: 0;
        overflow: hidden;
    }

    .relfaz-fixo .relfaz-responsavel {
        flex: none;
    }

    .relfaz-fixo .relfaz-rolagem {
        flex: 1 1 auto;
        min-height: 0;
        margin: 0 -16px;
        padding: 0 16px;
        overflow-x: hidden;
        overflow-y: auto;
        overscroll-behavior: contain;
        -webkit-overflow-scrolling: touch;
    }

    .relfaz-fixo .relfaz-mensagem-vazia {
        flex: 1 1 auto;
        min-height: 0;
    }

    .relfaz-fixo .wrapper {
        padding-bottom: 4px;
        vertical-align: top;
    }

    @media print {
        .relfaz-fixo .relfaz-dados-area,
        .relfaz-fixo .relfaz-rolagem {
            display: block;
            height: auto !important;
            overflow: visible;
        }
    }

    .relfaz-responsavel {
        margin: 0 0 10px;
        font-size: 15px;
        font-weight: 400;
        color: #555;
        text-align: left;
    }

    /* Cards do Diário: modelo B (igual ao desenho sugerido) */
    .relfaz-cards {
        display: flex;
        flex-wrap: wrap;
    }

    .relfaz-cards:before,
    .relfaz-cards:after {
        display: none;
    }

    /* Colunas: 3 cards por linha; 2 com o menu aberto ou tela média; 1 no celular */
    .relfaz-cards.row {
        margin-left: -8px;
        margin-right: -8px;
    }

    .relfaz-cards > div {
        display: flex;
        flex: 0 0 33.3333%;
        max-width: 33.3333%;
        min-width: 0;
        padding: 0 8px;
        margin-bottom: 16px;
    }

    @media (max-width: 1499.98px) {
        #container:not(.sidebar-closed) .relfaz-cards > div {
            flex-basis: 50%;
            max-width: 50%;
        }
    }

    @media (max-width: 1199.98px) {
        .relfaz-cards > div {
            flex-basis: 50%;
            max-width: 50%;
        }
    }

    .relfaz-card {
        width: 100%;
        min-width: 0;
        border: 1px solid #e3e6e8;
        border-radius: 12px;
        background: #fff;
        padding: 14px 16px 8px;
    }

    .relfaz-card-titulo {
        font-size: 16px;
        font-weight: 700;
        color: #333;
        margin-bottom: 6px;
    }

    /* Ícone do título com largura fixa: as linhas do card começam logo abaixo do texto do título */
    .relfaz-card-titulo > i {
        width: 18px;
        margin-right: 2px;
        text-align: center;
    }

    .relfaz-card-lista {
        list-style: none;
        margin: 0;
        padding: 0 0 0 24px;
    }

    .relfaz-item {
        font-size: 15px;
        color: #333;
        padding: 7px 0;
    }

    .relfaz-item-linha {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    /* Mudou pasto / Nutrição: seta que abre a lista abaixo do item */
    .relfaz-item-expansivel .relfaz-item-linha {
        cursor: pointer;
    }

    .relfaz-item-seta {
        font-size: 10px;
        color: #8a9097;
        margin-left: 4px;
        transition: transform .15s;
    }

    .relfaz-item-olho {
        font-size: 14px;
        color: #8a9097;
        margin-left: 4px;
    }

    .relfaz-item-olho-alerta {
        color: #A32D2D;
    }

    .relfaz-item-aberto .relfaz-item-seta {
        transform: rotate(180deg);
    }

    .relfaz-item-lista {
        display: none;
        margin: 6px 0 2px 44px;
        padding: 8px 12px;
        background: #f7f8f9;
        border-radius: 8px;
        font-size: 13px;
        color: #555;
    }

    .relfaz-lista-vazia {
        font-style: italic;
        color: #8a9097;
    }

    .relfaz-lista-pastos {
        list-style: none;
        margin: 0;
        padding: 0;
    }

    .relfaz-lista-pastos li {
        padding: 2px 0;
    }

    .relfaz-lista-nutricao {
        width: 100%;
    }

    .relfaz-lista-nutricao td {
        padding: 2px 8px 2px 0;
        vertical-align: top;
    }

    .relfaz-lista-nutricao th {
        padding: 0 8px 4px 0;
        font-size: 12px;
        font-weight: 600;
        color: #8a9097;
    }

    .relfaz-lista-nutricao th:last-child {
        padding-right: 0;
        white-space: nowrap;
    }

    /* Remédios: tabela larga rola dentro da lista, sem estourar o card */
    .relfaz-lista-rolagem {
        overflow-x: auto;
    }

    .relfaz-lista-sub {
        display: block;
        font-size: 12px;
        color: #8a9097;
    }

    .relfaz-lista-nutricao td:last-child {
        padding-right: 0;
        white-space: nowrap;
    }

    .relfaz-lista-remedios td:last-child {
        white-space: normal;
    }

    .relfaz-lista-nutricao tr.relfaz-nutricao-grupo td {
        padding-top: 8px;
    }

    .relfaz-item-icone {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        flex-shrink: 0;
    }

    .relfaz-item-texto {
        flex: 1;
        min-width: 0;
        overflow-wrap: anywhere;
    }

    .relfaz-item-inativo .relfaz-item-texto {
        color: #c4c9cd;
    }

    .relfaz-item-detalhe {
        display: block;
        font-size: 13px;
        color: #6c757d;
        margin-top: 2px;
    }

    /* Quantidade digitada em texto livre ("10 sacos de 30 kg"): em destaque, mas quebra a linha */
    .relfaz-item-motivo {
        font-size: 13px;
        color: #6c757d;
        text-align: right;
        margin-top: -2px;
        padding-bottom: 7px;
        word-wrap: break-word;
    }

    .relfaz-valor {
        font-size: 18px;
        font-weight: 700;
    }

    .relfaz-detalhe-pastos {
        display: block;
        margin-bottom: 4px;
    }

    /* Nutrição e misturas: gráfico de barras deitadas (total de cada produto no dia) */
    .relfaz-grafico-item {
        padding: 6px 0 4px;
    }

    .relfaz-grafico + .relfaz-grafico {
        margin-top: 14px;
    }

    .relfaz-grafico-titulo {
        font-size: 12px;
        font-weight: 600;
        color: #8a9097;
        margin-bottom: 4px;
    }

    .relfaz-grafico-linha {
        display: flex;
        align-items: center;
        height: 30px;
    }

    .relfaz-grafico-nome {
        flex: 0 0 38%;
        max-width: 38%;
        padding-right: 10px;
        font-size: 13px;
        color: #555;
        text-align: right;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .relfaz-grafico-area {
        position: relative;
        flex: 1 1 auto;
        align-self: stretch;
        margin-right: 12px;
        border-left: 1px solid #c4c9cd;
    }

    .relfaz-grafico-grade {
        position: absolute;
        top: 0;
        bottom: 0;
        border-left: 1px solid #eceff1;
    }

    .relfaz-grafico-barra {
        position: absolute;
        top: 5px;
        bottom: 5px;
        left: 0;
        min-width: 2px;
        background: #1D9E75;
        opacity: .8;
        border-radius: 0 3px 3px 0;
    }

    .relfaz-grafico-valor {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        padding-left: 5px;
        font-size: 12px;
        font-weight: 700;
        color: #0F6E56;
        white-space: nowrap;
    }

    .relfaz-grafico-eixo {
        height: 20px;
    }

    .relfaz-grafico-eixo .relfaz-grafico-area {
        border-left: none;
        border-top: 1px solid #c4c9cd;
    }

    .relfaz-grafico-marca {
        position: absolute;
        top: 2px;
        transform: translateX(-50%);
        font-size: 11px;
        color: #8a9097;
    }

    /* Serviços: barra com o percentual de cada andamento e títulos dos tipos */
    .relfaz-servicos-resumo {
        padding: 4px 0 6px;
    }

    .relfaz-servicos-barra {
        display: flex;
        height: 10px;
        border-radius: 5px;
        overflow: hidden;
        background: #eceff1;
    }

    .relfaz-servicos-legenda {
        display: flex;
        flex-wrap: wrap;
        gap: 4px 14px;
        margin-top: 6px;
        font-size: 12px;
        color: #6c757d;
    }

    .relfaz-servicos-quadrado {
        display: inline-block;
        width: 9px;
        height: 9px;
        margin-right: 5px;
        border-radius: 2px;
    }

    .relfaz-servicos-verde   { background: #1D9E75; }
    .relfaz-servicos-amarelo { background: #E8820C; }
    .relfaz-servicos-azul    { background: #378ADD; }

    .relfaz-servicos-tipo {
        margin-top: 8px;
        padding-top: 8px;
        border-top: 1px solid #eceff1;
        font-size: 14px;
        font-weight: 700;
        color: #333;
    }

    /* Linhas abertas pelo olho (serviços, solicitações, chegadas e saídas): respeitam as quebras digitadas no app */
    .relfaz-detalhe-linha {
        display: block;
        margin-bottom: 4px;
        white-space: pre-line;
        word-wrap: break-word;
        overflow-wrap: anywhere;
    }

    .relfaz-detalhe-bloco + .relfaz-detalhe-bloco {
        margin-top: 8px;
        padding-top: 8px;
        border-top: 1px solid #e3e6e8;
    }

    /* Texto digitado no marcador (urgência "Outro"): quebra a linha em vez de estourar o card */
    .relfaz-badge-quebra {
        display: inline-block;
        max-width: 150px;
        white-space: normal;
        word-wrap: break-word;
    }

    .relfaz-detalhe-diferenca {
        display: block;
        color: #A32D2D;
    }

    .relfaz-detalhe-obs {
        display: block;
        white-space: pre-line;
        word-wrap: break-word;
        font-size: 13px;
        color: #555;
    }

    .relfaz-badge {
        font-size: 13px;
        padding: 3px 9px;
        border-radius: 8px;
        white-space: nowrap;
        flex-shrink: 0;
    }

    .relfaz-cor-azul     { background: #E6F1FB; color: #185FA5; }
    .relfaz-cor-roxo     { background: #EEEDFE; color: #534AB7; }
    .relfaz-cor-verde    { background: #E1F5EE; color: #0F6E56; }
    .relfaz-cor-amarelo  { background: #FFE9D0; color: #D15C00; } /* alerta: laranja, para se diferenciar do vermelho */
    .relfaz-cor-amarelo-vivo { background: #FFEB8A; color: #6B5400; } /* Meio Período */
    .relfaz-cor-vermelho { background: #FCEBEB; color: #A32D2D; }
    /* Atividades do curral: espaço entre as que tiveram registro e as que não tiveram */
    .relfaz-separador-nao-feitas {
        height: 14px;
    }

    .relfaz-cor-cinza    { background: #f5f6f7; color: #c4c9cd; }

    .relfaz-badge.relfaz-cor-cinza { color: #6c757d; }

    .relfaz-texto-azul  { color: #378ADD; margin-right: 4px; }
    .relfaz-texto-verde { color: #1D9E75; margin-right: 4px; }
    .relfaz-texto-laranja { color: #D15C00; margin-right: 4px; }
    .relfaz-texto-roxo    { color: #7F77DD; margin-right: 4px; }

    /* ===== Semanal (resumo da semana) ===== */
    .relsem { max-width: 1100px; margin: 0 auto; padding-bottom: 16px; color: #2c2c2a; }
    .relsem-card { background: #fff; border: 1px solid #e6e4dc; border-radius: 12px; padding: 16px 20px; margin-bottom: 12px; }
    .relsem-titulo { display: flex; align-items: center; gap: 8px; font-size: 15px; font-weight: 500; margin: 0 0 10px; color: #2c2c2a; }
    .relsem-titulo i { font-size: 17px; color: #888780; width: 20px; text-align: center; }
    .relsem-topo { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 8px; flex-wrap: wrap; gap: 6px; }
    .relsem-topo .relsem-titulo { margin: 0; }
    .relsem-sm { font-size: 12px; color: #6f6e69; }
    .relsem-dias { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 6px; text-align: center; font-size: 12px; }
    .relsem-dia { border-radius: 8px; padding: 6px 4px; line-height: 1.5; }
    .relsem-dia b { font-weight: 500; }
    .relsem-dia-ok { background: #EAF3DE; color: #3B6D11; }
    .relsem-dia-folga { background: #F1EFE8; color: #6f6e69; }
    .relsem-dia-falta { background: #FCEBEB; color: #A32D2D; }
    .relsem-dia-futuro { background: #F7F6F2; color: #B4B2A9; }
    .relsem-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; margin-bottom: 12px; }
    .relsem-kpi { background: #F1EFE8; border-radius: 8px; padding: 12px; }
    .relsem-kpi-rotulo { font-size: 12px; color: #6f6e69; margin: 0; }
    .relsem-kpi-valor { font-size: 22px; font-weight: 500; margin: 2px 0 0; color: #2c2c2a; }
    .relsem-kpi .relsem-sm { margin: 0; }
    .relsem-ok { color: #3B6D11 !important; }
    .relsem-erro { color: #A32D2D !important; }
    .relsem-atencao { border-color: #EF9F27; }
    .relsem-atencao .relsem-titulo i { color: #BA7517; }
    .relsem-linha { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 8px; align-items: center; padding: 7px 0; border-top: 1px solid #efede6; font-size: 13px; }
    .relsem-linha:first-of-type { border-top: 0; }
    .relsem-linha > span:last-child { text-align: right; }
    .relsem-ponto { width: 9px; height: 9px; border-radius: 50%; display: inline-block; margin-right: 4px; }
    .relsem-pilula { display: inline-flex; align-items: center; gap: 5px; font-size: 12px; padding: 3px 9px; border-radius: 8px; white-space: nowrap; }
    .relsem-chips { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
    .relsem-chip { background: #F1EFE8; color: #444441; }
    .relsem-feito { background: #EAF3DE; color: #3B6D11; }
    .relsem-andamento { background: #FAEEDA; color: #854F0B; }
    .relsem-sera { background: #E6F1FB; color: #185FA5; }
    .relsem-duas { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 12px; margin-bottom: 12px; }
    .relsem-duas > .relsem-card { margin-bottom: 0; }
    .relsem-barras { display: grid; grid-template-columns: 130px minmax(0, 1fr) 70px; gap: 8px 10px; align-items: center; font-size: 13px; }
    .relsem-barra { height: 10px; border-radius: 5px; background: #5DCAA5; }
    .relsem-equipe { display: grid; grid-template-columns: 130px repeat(7, minmax(0, 1fr)); gap: 4px; font-size: 12px; text-align: center; align-items: center; }
    .relsem-equipe .relsem-nome { text-align: left; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .relsem-vazio { font-size: 13px; color: #888780; margin: 0; }
    /* Semanal: card Serviços da semana (barra, legenda e tabela) */
    .relsem-servicos .relsem-titulo i { color: #854F0B; }
    .relsem-servicos-barra { display: flex; height: 10px; border-radius: 5px; overflow: hidden; background: #F1EFE8; }
    .relsem-servicos-barra span { display: block; height: 100%; }
    .relsem-servicos-legenda { margin: 6px 0 8px; }
    .relsem-servicos-legenda .relsem-ponto { width: 8px; height: 8px; }
    .relsem-tabela { width: 100%; border-collapse: collapse; font-size: 13px; }
    .relsem-tabela th { font-size: 12px; font-weight: 400; color: #6f6e69; padding: 4px 6px 6px 0; text-align: left; }
    .relsem-tabela td { padding: 7px 6px 7px 0; border-top: 1px solid #efede6; vertical-align: middle; }
    .relsem-tabela th:first-child, .relsem-tabela td:first-child { width: 38%; }
    .relsem-tabela th:nth-child(3), .relsem-tabela td:nth-child(3) { width: 10%; }
    .relsem-tabela th:last-child, .relsem-tabela td:last-child { width: 20%; padding-right: 0; }
    .relsem-tabela .relsem-centro { text-align: center; }
    .relsem-tabela .relsem-direita { text-align: right; }
    .relsem-servico-icone { width: 18px; text-align: center; margin-right: 6px; }
    .relsem-outros { cursor: pointer; }
    .relsem-outros-olho { color: #888780; margin-left: 4px; }
    .relsem-outros-item { display: none; }
    .relsem-outros-aberto .relsem-outros-item { display: table-row; }
    .relsem-outros-item td { border-top: 1px dashed #efede6; }
    .relsem-outros-nome { padding-left: 24px !important; color: #444441; }
    #relfaz_imprimir { display: none; }

    /* Barra de filtros: Fazenda/período à esquerda; Diário/Semanal/Mensal e Voltar (+ PDF no Semanal) à direita.
       O Diário/Semanal/Mensal fica numa posição fixa: preso ao lado dos botões, que têm largura fixa
       (o espaço do PDF fica reservado mesmo quando ele some), então não anda quando o texto da data muda.
       No celular cada parte vai para uma linha, centralizada. */
    @media (min-width: 768px) {
        .relfaz-toolbar {
            display: grid;
            grid-template-columns: 1fr auto auto;
            column-gap: 40px;
        }

        .relfaz-acoes {
            width: 140px;   /* Voltar + PDF */
        }
    }

    .relfaz-acoes {
        display: flex;
        justify-content: flex-end;
        gap: 6px;
    }
    @media print {
        .relsem-card, .relsem-kpi, .relsem-dia { break-inside: avoid; }
        #relfaz_imprimir, .relfaz-view-switch, #relfaz_hoje, #relfaz_anterior, #relfaz_proximo { display: none !important; }
    }

    .relfaz-mensagem-vazia {
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 420px;
        font-size: 16px;
        color: #939ba2;
        text-align: center;
    }

    @media (max-width: 767.98px) {
        #container .relfaz-cards > div {
            flex-basis: 100%;
            max-width: 100%;
        }

        /* Celular: topo mais compacto, para sobrar mais espaço para os cards */
        .relfaz-fixo .page-header {
            margin: 4px 0;
            font-size: 18px;
        }

        .relfaz-fixo .relfaz-toolbar {
            padding: 8px 10px;
            gap: 8px;
        }

        .relfaz-fixo .relfaz-dados-area {
            padding-top: 8px;
        }

        .relfaz-toolbar-nav {
            flex-wrap: wrap;
            justify-content: center;
        }

        .relfaz-toolbar {
            justify-content: center;
            text-align: center;
        }

        .relfaz-toolbar-nav i {
            font-size: 18px;
        }

        #relfaz_periodo_titulo {
            font-size: 16px;
        }
    }
  </style>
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

    // Fazendas liberadas para o usuário logado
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
<!-- sidebar-closed: esta tela abre com o menu recuado (as 3 barrinhas do topo abrem) -->
<section id="container" class="sidebar-closed">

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
            <span class="titulo">Relatórios da Fazenda</span></span>

            <div class="row">
                <div class="col-lg-12">
                    <h3 class="page-header"><i class="fas fa-file-alt"></i> Relatórios da Fazenda</h3>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-12">

                    <div class="relfaz-body">
                            <div class="relfaz-toolbar">
                                <div class="relfaz-toolbar-nav">
                                    <div class="relfaz-fazenda-seletor" id="relfaz_fazenda_seletor">
                                        <button type="button" class="relfaz-fazenda-botao" id="relfaz_fazenda_botao">
                                            <span class="relfaz-fazenda-dot" style="display: none;"></span>
                                            <span class="relfaz-fazenda-nome">Selecione a Fazenda</span>
                                            <i class="fas fa-chevron-down"></i>
                                        </button>
                                        <div class="relfaz-fazenda-lista">
                                        <?php
                                            // Mesmo layout e mesma paleta de cores da Agenda (seleção única: radio)
                                            $paleta_cores_fazenda = array('#378ADD', '#1D9E75', '#D85A30', '#993556', '#BA7517', '#7F77DD', '#639922', '#4A90A4');
                                            $indice_cor_fazenda = 0;

                                            while ($reg_local = mysqli_fetch_object($tbl_local)) {
                                                if (in_array((string) $reg_local->tbl_pessoa_id, $array_locais_usuario)) {
                                                    $cor_fazenda = $paleta_cores_fazenda[$indice_cor_fazenda % count($paleta_cores_fazenda)];
                                                    $indice_cor_fazenda++;
                                        ?>
                                                    <label class="relfaz-fazenda-item">
                                                        <input type="radio" name="relfaz_fazenda" class="relfaz-fazenda-radio" autocomplete="off" value="<?php echo (int) $reg_local->tbl_pessoa_id; ?>">
                                                        <span class="relfaz-fazenda-dot" style="background: <?php echo $cor_fazenda; ?>;"></span>
                                                        <?php echo htmlspecialchars($reg_local->tbl_pessoa_nome); ?>
                                                    </label>
                                        <?php
                                                }
                                            }
                                        ?>
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-default btn-sm" id="relfaz_hoje">Hoje</button>
                                    <i class="fas fa-chevron-left" id="relfaz_anterior" data-toggle="tooltip" data-placement="bottom" title="Período anterior"></i>
                                    <i class="fas fa-chevron-right" id="relfaz_proximo" data-toggle="tooltip" data-placement="bottom" title="Próximo período"></i>
                                    <span id="relfaz_periodo_titulo"></span>
                                    <span id="relfaz_dias_registro"></span>
                                    <span class="relfaz-calendario" id="relfaz_calendario">
                                        <i class="far fa-calendar-alt"></i>
                                        <input type="date" id="relfaz_data_dia">
                                    </span>
                                </div>
                                <div class="relfaz-view-switch">
                                    <button type="button" class="relfaz-view-btn active" data-periodo="D">Diário</button>
                                    <button type="button" class="relfaz-view-btn" data-periodo="S">Semanal</button>
                                    <button type="button" class="relfaz-view-btn" data-periodo="M">Mensal</button>
                                </div>
                                <!-- Voltar todo à direita; PDF logo depois dele, só no Semanal (js/rel_fazenda.js: relsemGerarPdf) -->
                                <div class="relfaz-acoes">
                                    <button type="button" class="btn btn-info" onclick="window.location.href='form_relatorios_produtivos.php'">Voltar</button>
                                    <button type="button" class="btn btn-default" id="relfaz_imprimir">PDF</button>
                                </div>
                            </div>

                            <div class="relfaz-dados-area" id="relfaz_dados">
                                <div class="relfaz-mensagem-vazia">Selecione uma Fazenda</div>
                            </div>
                    </div>

                </div>
            </div>
            <!-- page end-->
        </section>
    </section>
</section>

<?php
  $javascript_file_name = 'rel_fazenda.js';
  require 'rodape.php';
?>
