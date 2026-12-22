// Saúde Animal
// Filtros iguais aos da tela Solicitações (js/rel_solicitacoes.js): Fazenda (lista de seleção única, com as
// bolinhas da Agenda) + período (Diário / Semanal / Mensal) com navegação igual à Agenda.
// Dados: remédios aplicados do resumo diário (ler_rel_saude_animal.php), com busca e ordenação na própria tela.

var relsauPeriodo = 'M';          // D = Diário, S = Semanal, M = Mensal (padrão desta tela: mês atual)
var relsauDataBase = relsauHoje();

var RELSAU_MESES = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho',
                    'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
var RELSAU_MESES_ABREV = ['jan.', 'fev.', 'mar.', 'abr.', 'mai.', 'jun.',
                          'jul.', 'ago.', 'set.', 'out.', 'nov.', 'dez.'];

$(document).ready(function() {

    relsauAtualizarTitulo();

    // fazendas já marcadas ao abrir (nesta tela: nenhuma)
    relsauAtualizarBotaoFazenda();
    if (relsauFazendas().length) {
        relsauCarregarDados();
    }

    // A área de dados ocupa o espaço que sobra até o fim da tela (inclusive girar o celular e abrir o menu)
    relsauAjustarAltura();
    $(window).on('load resize orientationchange', function() {
        setTimeout(relsauAjustarAltura, 0);
    });
    $(document).on('click', '.toggle-nav', function() {
        setTimeout(relsauAjustarAltura, 0);
    });

    // Fazenda: o botão abre/fecha a lista; clicar fora ou Esc fecha
    $(document).on('click', '#relsau_fazenda_botao', function() {
        $('#relsau_fazenda_seletor').toggleClass('relsau-fazenda-aberta');
    });

    $(document).on('click', function(e) {
        if (!$(e.target).closest('#relsau_fazenda_seletor').length) {
            $('#relsau_fazenda_seletor').removeClass('relsau-fazenda-aberta');
        }
    });

    $(document).on('keydown', function(e) {
        if (e.which == 27) {
            $('#relsau_fazenda_seletor').removeClass('relsau-fazenda-aberta');
        }
    });

    // Fazendas (várias): a lista fica aberta para marcar mais de uma; cada troca refaz a consulta
    $(document).on('change', '.relsau-fazenda-check', function() {
        relsauAtualizarBotaoFazenda();
        relsauAtualizar();
    });

    $(document).on('change', '#relsau_fazenda_todas', function() {
        $('.relsau-fazenda-check').prop('checked', this.checked);
        relsauAtualizarBotaoFazenda();
        relsauAtualizar();
    });

    $(document).on('click', '#relsau_anterior', function() {
        relsauNavegar(-1);
    });

    $(document).on('click', '#relsau_proximo', function() {
        relsauNavegar(1);
    });

    $(document).on('click', '.relsau-view-btn', function() {
        $('.relsau-view-btn').removeClass('active');
        $(this).addClass('active');

        relsauPeriodo = $(this).data('periodo');
        relsauAtualizar();
    });

    // Diário: clique no ícone abre o seletor de data do navegador
    $(document).on('click', '#relsau_calendario i', function() {
        var campo = document.getElementById('relsau_data_dia');
        if (typeof campo.showPicker === 'function') {
            try { campo.showPicker(); return; } catch (e) {}
        }
        campo.focus();
        campo.click();
    });

    // Diário: data escolhida no calendário
    $(document).on('change', '#relsau_data_dia', function() {
        var partes = (this.value || '').split('-');
        if (partes.length != 3) {
            return;
        }
        relsauDataBase = new Date(+partes[0], +partes[1] - 1, +partes[2]);
        relsauAtualizar();
    });
});

// Dá à área de dados o espaço que sobra na tela, para o topo e os filtros ficarem parados e só a área de dados
// rolar (mesma lógica de relfazAjustarAltura em js/rel_fazenda.js). Sem espaço suficiente (celular deitado),
// a página volta a rolar inteira.
function relsauAjustarAltura() {
    var $area = $('#relsau_dados');
    var $body = $('body').addClass('relsau-fixo');
    var principal = document.getElementById('main-content');
    var topo = $area[0].getBoundingClientRect().top + principal.scrollTop;
    var altura = Math.floor(Math.min(principal.getBoundingClientRect().bottom, window.innerHeight) - topo - 6);

    if (altura >= 220) {
        $area.css('height', altura + 'px');
        principal.scrollTop = 0;

        // Bordas e espaços abaixo da área: desconta o que ainda passar do fim da tela
        var sobra = principal.scrollHeight - principal.clientHeight;
        if (sobra > 0) {
            $area.css('height', (altura - sobra) + 'px');
        }
    }
    else {
        $body.removeClass('relsau-fixo');
        $area.css('height', '');
    }
}

function relsauHoje() {
    var d = new Date();
    return new Date(d.getFullYear(), d.getMonth(), d.getDate());
}

function relsauNavegar(sentido) {
    var d = relsauDataBase;

    if (relsauPeriodo == 'D') {
        relsauDataBase = new Date(d.getFullYear(), d.getMonth(), d.getDate() + sentido);
    }
    else if (relsauPeriodo == 'S') {
        relsauDataBase = new Date(d.getFullYear(), d.getMonth(), d.getDate() + (7 * sentido));
    }
    else {
        relsauDataBase = new Date(d.getFullYear(), d.getMonth() + sentido, 1);
    }

    relsauAtualizar();
}

// Retorna { inicio: Date, fim: Date } do período exibido (semana começa no domingo, como na Agenda)
function relsauIntervalo() {
    var d = relsauDataBase;

    if (relsauPeriodo == 'D') {
        return { inicio: d, fim: d };
    }

    if (relsauPeriodo == 'S') {
        var inicio = new Date(d.getFullYear(), d.getMonth(), d.getDate() - d.getDay());
        var fim = new Date(inicio.getFullYear(), inicio.getMonth(), inicio.getDate() + 6);
        return { inicio: inicio, fim: fim };
    }

    return {
        inicio: new Date(d.getFullYear(), d.getMonth(), 1),
        fim: new Date(d.getFullYear(), d.getMonth() + 1, 0)
    };
}

// Data no formato AAAA-MM-DD (para enviar ao backend quando a consulta for criada)
function relsauDataISO(d) {
    var mes = ('0' + (d.getMonth() + 1)).slice(-2);
    var dia = ('0' + d.getDate()).slice(-2);
    return d.getFullYear() + '-' + mes + '-' + dia;
}

function relsauAtualizarTitulo() {
    var intervalo = relsauIntervalo();
    var ini = intervalo.inicio;
    var fim = intervalo.fim;
    var titulo = '';

    if (relsauPeriodo == 'D') {
        titulo = ini.getDate() + ' de ' + RELSAU_MESES[ini.getMonth()] + ' de ' + ini.getFullYear();
    }
    else if (relsauPeriodo == 'S') {
        if (ini.getFullYear() != fim.getFullYear()) {
            titulo = ini.getDate() + ' de ' + RELSAU_MESES_ABREV[ini.getMonth()] + ' de ' + ini.getFullYear()
                   + ' – ' + fim.getDate() + ' de ' + RELSAU_MESES_ABREV[fim.getMonth()] + ' de ' + fim.getFullYear();
        }
        else if (ini.getMonth() != fim.getMonth()) {
            titulo = ini.getDate() + ' de ' + RELSAU_MESES_ABREV[ini.getMonth()]
                   + ' – ' + fim.getDate() + ' de ' + RELSAU_MESES_ABREV[fim.getMonth()] + ' de ' + fim.getFullYear();
        }
        else {
            titulo = ini.getDate() + ' – ' + fim.getDate() + ' de ' + RELSAU_MESES_ABREV[ini.getMonth()] + ' de ' + ini.getFullYear();
        }
    }
    else {
        titulo = RELSAU_MESES[ini.getMonth()] + ' de ' + ini.getFullYear();
    }

    $('#relsau_periodo_titulo').text(titulo);

    // Diário: calendário depois da data no lugar das setas; Semanal/Mensal: setas
    var diario = (relsauPeriodo == 'D');
    $('#relsau_anterior, #relsau_proximo').toggle(!diario);
    $('#relsau_calendario').css('display', diario ? 'inline-block' : 'none');
    $('#relsau_data_dia').val(relsauDataISO(relsauDataBase));
}

function relsauAtualizar() {
    relsauAtualizarTitulo();
    relsauCarregarDados();
}

var relsauRequisicao = null; // consulta em andamento (cancelada se o filtro mudar)

function relsauEscapar(texto) {
    return $('<div>').text(texto == null ? '' : texto).html();
}

// Colunas da tabela, na ordem da tela (a coluna Fazenda entra depois da Data quando houver mais de uma). tipo da ordenação: data (AAAA-MM-DD), numero ou texto
// (texto com números em ordem natural: "Bezerros 0–7m" antes de "Novilhas 13–24m", brinco 2 antes de 10)
var RELSAU_COLUNAS_BASE = [
    { campo: 'data',      titulo: 'Data',            tipo: 'data',   classe: 'relsau-col-data' },
    { campo: 'tipo',      titulo: 'Tipo',            tipo: 'texto' },
    { campo: 'produto',   titulo: 'Nome do Produto', tipo: 'texto' },
    { campo: 'dose',      titulo: 'Dose Aplicada',   tipo: 'numero', classe: 'relsau-col-num' },
    { campo: 'unidade',   titulo: 'Unidade',         tipo: 'texto' },
    { campo: 'categoria', titulo: 'Categoria',       tipo: 'texto',  classe: 'relsau-col-categoria' },
    { campo: 'qtde',      titulo: 'Qtde Animais',    tipo: 'numero', classe: 'relsau-col-num' },
    { campo: 'brinco',    titulo: 'Id do Brinco',    tipo: 'texto' },
    { campo: 'sintoma',   titulo: 'Sintoma',         tipo: 'texto' }
];

// Colunas da tabela na tela: as de cima e, com mais de uma fazenda marcada, a coluna Fazenda depois da Data
var RELSAU_COLUNA_FAZENDA = { campo: 'fazenda_nome', titulo: 'Fazenda', tipo: 'texto', classe: 'relsau-col-fazenda' };
var RELSAU_COLUNAS = RELSAU_COLUNAS_BASE;

var relsauLista = [];       // remédios do período (na ordem do servidor: data mais recente primeiro)
var relsauOrdem = { coluna: 0, sobe: false };   // padrão: Data, da mais recente para a mais antiga
var relsauBusca = '';

var relsauComparaTexto = (window.Intl && Intl.Collator)
    ? new Intl.Collator('pt-BR', { numeric: true, sensitivity: 'base' }).compare
    : function(a, b) { return a < b ? -1 : (a > b ? 1 : 0); };

// Área de dados: a cada troca de filtro consulta os remédios do resumo diário no período
function relsauCarregarDados() {
    relsauVisiveis = [];
    var fazendas = relsauFazendas();

    if (relsauRequisicao) {
        relsauRequisicao.abort();
        relsauRequisicao = null;
    }

    $('.tooltip').remove();

    if (!fazendas.length) {
        $('#relsau_dados').html('<div class="relsau-mensagem-vazia">Selecione uma Fazenda</div>');
        return;
    }

    $('#relsau_dados').html('<p class="text-center" style="padding: 20px;"><i class="fas fa-spinner fa-spin"></i> Consultando...</p>');

    var intervalo = relsauIntervalo();

    relsauRequisicao = $.post('ler_rel_saude_animal.php', {
        fazendas: fazendas.join(','),
        inicio: relsauDataISO(intervalo.inicio),
        fim: relsauDataISO(intervalo.fim)
    }, function(retorno) {
        relsauRequisicao = null;

        if (!retorno || !retorno.ok) {
            $('#relsau_dados').html('<div class="relsau-mensagem-vazia">' +
                relsauEscapar(retorno && retorno.erro ? retorno.erro : 'Não foi possível consultar.') + '</div>');
            return;
        }

        relsauMontarTabela(retorno.remedios || []);
    }, 'json').fail(function(xhr, status) {
        if (status === 'abort') {
            return;
        }
        relsauRequisicao = null;
        $('#relsau_dados').html('<div class="relsau-mensagem-vazia">Não foi possível consultar. Tente de novo.</div>');
    });
}

function relsauDataBR(iso) {
    var p = String(iso || '').split('-');
    return p.length == 3 ? p[2] + '/' + p[1] + '/' + p[0] : relsauEscapar(iso);
}

// Monta a estrutura (total, busca e cabeçalho); as linhas vêm de relsauDesenharLinhas
function relsauMontarTabela(lista) {
    relsauLista = relsauCompletarFazenda(lista);

    // coluna Fazenda só com mais de uma fazenda marcada; se as colunas mudarem, a ordem volta para a Data
    var colunas = relsauVariasFazendas()
        ? [RELSAU_COLUNAS_BASE[0], RELSAU_COLUNA_FAZENDA].concat(RELSAU_COLUNAS_BASE.slice(1))
        : RELSAU_COLUNAS_BASE;
    if (colunas.length != RELSAU_COLUNAS.length) {
        relsauOrdem = { coluna: 0, sobe: false };
    }
    RELSAU_COLUNAS = colunas;
    relsauVisiveis = [];

    if (!lista.length) {
        $('#relsau_dados').html('<div class="relsau-mensagem-vazia">Nenhum remédio aplicado no período</div>');
        return;
    }

    var titulos = '';
    $.each(RELSAU_COLUNAS, function(i, c) {
        titulos += '<th class="relsau-ordenar ' + (c.classe || '') + '" data-coluna="' + i + '">' + c.titulo + '</th>';
    });

    $('#relsau_dados').html(
        '<div class="relsau-topo-tabela">' +
            '<div class="relsau-total" id="relsau_total"></div>' +
            '<div class="relsau-busca">' +
                '<i class="fas fa-search"></i>' +
                '<input type="text" class="form-control input-sm" id="relsau_busca" autocomplete="off" placeholder="Buscar na tabela">' +
            '</div>' +
        '</div>' +
        '<div class="relsau-tabela-area">' +
            '<table class="table table-condensed relsau-tabela">' +
                '<thead><tr>' + titulos + '</tr></thead>' +
                '<tbody id="relsau_linhas"></tbody>' +
            '</table>' +
        '</div>'
    );

    // a busca digitada continua valendo ao trocar o período ou a fazenda
    $('#relsau_busca').val(relsauBusca);
    relsauDesenharLinhas();
}

// Valor da célula para ordenar (null = vazio, fica sempre no fim)
function relsauChave(r, coluna) {
    var c = RELSAU_COLUNAS[coluna];
    var v = $.trim(String(r[c.campo] == null ? '' : r[c.campo]));
    if (v === '') {
        return null;
    }
    if (c.tipo === 'numero') {
        var n = parseFloat(v.replace(/\./g, '').replace(',', '.'));
        return isNaN(n) ? null : n;
    }
    return v;   // data AAAA-MM-DD já ordena como texto
}

// Desenha as linhas aplicando a busca e a ordem escolhidas
function relsauDesenharLinhas() {
    var termos = relsauSemAcento(relsauBusca).split(/\s+/).filter(function(t) { return t !== ''; });

    // busca: todas as palavras digitadas precisam aparecer em alguma coluna da linha (sem diferenciar acento)
    var lista = [];
    $.each(relsauLista, function(i, r) {
        if (termos.length) {
            var texto = relsauSemAcento($.map(RELSAU_COLUNAS, function(c) {
                return c.campo === 'data' ? relsauDataBR(r.data) : r[c.campo];
            }).join(' '));
            for (var t = 0; t < termos.length; t++) {
                if (texto.indexOf(termos[t]) < 0) {
                    return;
                }
            }
        }
        lista.push({ r: r, pos: i });
    });

    if (relsauOrdem) {
        var col = relsauOrdem.coluna;
        var sentido = relsauOrdem.sobe ? 1 : -1;
        var tipo = RELSAU_COLUNAS[col].tipo;

        lista.sort(function(a, b) {
            var ka = relsauChave(a.r, col);
            var kb = relsauChave(b.r, col);
            if (ka === null || kb === null) {
                if (ka === kb) {
                    return a.pos - b.pos;
                }
                return ka === null ? 1 : -1;
            }
            var res = (tipo === 'texto') ? relsauComparaTexto(ka, kb) : (ka < kb ? -1 : (ka > kb ? 1 : 0));
            return res !== 0 ? res * sentido : a.pos - b.pos;   // empate: mantém a ordem de data
        });
    }

    relsauVisiveis = $.map(lista, function(item) { return item.r; });

    var linhas = '';
    $.each(lista, function(i, item) {
        var r = item.r;
        linhas += '<tr>';
        $.each(RELSAU_COLUNAS, function(j, c) {
            var valor = (c.campo === 'data') ? relsauDataBR(r.data) : relsauEscapar(r[c.campo]);
            linhas += '<td class="' + (c.classe || '') + '">' + valor + '</td>';
        });
        linhas += '</tr>';
    });

    if (!lista.length) {
        linhas = '<tr><td colspan="' + RELSAU_COLUNAS.length + '" class="relsau-sem-resultado">Nenhum registro encontrado para a busca</td></tr>';
    }

    $('#relsau_linhas').html(linhas);

    var total = relsauLista.length;
    var texto = total + (total == 1 ? ' registro' : ' registros');
    if (termos.length) {
        texto = lista.length + ' de ' + texto;
    }
    $('#relsau_total').text(texto);

    // setinhas da coluna ordenada
    $('.relsau-tabela th.relsau-ordenar').removeClass('relsau-ordem-sobe relsau-ordem-desce');
    if (relsauOrdem) {
        $('.relsau-tabela th.relsau-ordenar').eq(relsauOrdem.coluna)
            .addClass(relsauOrdem.sobe ? 'relsau-ordem-sobe' : 'relsau-ordem-desce');
    }
}

function relsauSemAcento(texto) {
    return String(texto == null ? '' : texto).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
}

// Clicar no título ordena; clicar de novo inverte. Data começa da mais recente; as outras, crescente.
$(document).on('click', '.relsau-tabela th.relsau-ordenar', function() {
    var coluna = +$(this).data('coluna');

    if (relsauOrdem && relsauOrdem.coluna === coluna) {
        relsauOrdem.sobe = !relsauOrdem.sobe;
    }
    else {
        relsauOrdem = { coluna: coluna, sobe: RELSAU_COLUNAS[coluna].tipo !== 'data' };
    }

    relsauDesenharLinhas();
    $('.relsau-tabela-area').scrollTop(0);
});

$(document).on('input', '#relsau_busca', function() {
    relsauBusca = this.value;
    relsauDesenharLinhas();
});

// Excel: exporta a tabela como está na tela (busca e ordem aplicadas) por rel_tabela_tela_excel.php
var relsauVisiveis = [];   // remédios na ordem mostrada (preenchido em relsauDesenharLinhas)

function relsauExcel() {
    if (!relsauFazendas().length || !relsauVisiveis.length) {
        alert('Não há registros na tela para gerar o Excel.');
        return;
    }

    var linhas = $.map(relsauVisiveis, function(r) {
        return [$.map(RELSAU_COLUNAS, function(c) {
            return [c.campo === 'data' ? relsauDataBR(r.data) : (r[c.campo] == null ? '' : String(r[c.campo]))];
        })];
    });

    var filtro = 'Fazenda: ' + $.map(relsauFazendas(), relsauNomeFazenda).join(', ') +
                 ' -> Período: ' + $('#relsau_periodo_titulo').text() +
                 ($.trim(relsauBusca) ? ' -> Busca: ' + $.trim(relsauBusca) : '');

    relTabelaTelaExcel({
        arquivo: 'saude_animal',
        titulo: 'Saúde Animal',
        filtro: filtro,
        colunas: $.map(RELSAU_COLUNAS, function(c) { return { titulo: c.titulo, tipo: c.tipo }; }),
        linhas: linhas
    });
}

$(document).on('click', '#relsau_excel', relsauExcel);

// Envia os dados da tabela para rel_tabela_tela_excel.php num form escondido (o navegador baixa o .xlsx)
function relTabelaTelaExcel(dados) {
    var $form = $('<form method="post" action="rel_tabela_tela_excel.php" style="display: none;"></form>');
    $('<input type="hidden" name="dados">').val(JSON.stringify(dados)).appendTo($form);
    $form.appendTo('body').trigger('submit').remove();
}

// Fazendas marcadas (tbl_pessoa_id)
function relsauFazendas() {
    return $('.relsau-fazenda-check:checked').map(function() { return this.value; }).get();
}

// Nome da fazenda pelo código (texto da lista de fazendas)
function relsauNomeFazenda(id) {
    var $item = $('.relsau-fazenda-check').filter(function() { return +this.value === +id; }).closest('.relsau-fazenda-item');
    return $.trim($item.text());
}

// Mais de uma fazenda marcada: a tabela ganha a coluna Fazenda
function relsauVariasFazendas() {
    return relsauFazendas().length > 1;
}

// Põe o nome da fazenda em cada linha (coluna Fazenda, busca e Excel)
function relsauCompletarFazenda(lista) {
    var nomes = {};
    $.each(lista, function(i, r) {
        if (!(r.fazenda in nomes)) {
            nomes[r.fazenda] = relsauNomeFazenda(r.fazenda);
        }
        r.fazenda_nome = nomes[r.fazenda];
    });
    return lista;
}

// Texto do botão: nenhuma, uma (com a bolinha da cor), todas ou "N fazendas"; e o "Todas as fazendas" da lista
function relsauAtualizarBotaoFazenda() {
    var $marcadas = $('.relsau-fazenda-check:checked');
    var total = $('.relsau-fazenda-check').length;
    var $botao = $('#relsau_fazenda_botao');
    var $dot = $botao.find('.relsau-fazenda-dot');

    $('#relsau_fazenda_todas').prop('checked', total > 0 && $marcadas.length == total);

    if ($marcadas.length == 1) {
        var $item = $marcadas.closest('.relsau-fazenda-item');
        $botao.find('.relsau-fazenda-nome').text($.trim($item.text()));
        $dot.css('background', $item.find('.relsau-fazenda-dot').css('background-color')).show();
        return;
    }

    $dot.hide();
    if ($marcadas.length == 0) {
        $botao.find('.relsau-fazenda-nome').text('Selecione a Fazenda');
    }
    else if ($marcadas.length == total) {
        $botao.find('.relsau-fazenda-nome').text('Todas as fazendas');
    }
    else {
        $botao.find('.relsau-fazenda-nome').text($marcadas.length + ' fazendas');
    }
}
