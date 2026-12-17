// Solicitações
// Filtros iguais aos da tela Relatórios da Fazenda (js/rel_fazenda.js): Fazenda (lista de seleção única, com as
// bolinhas da Agenda) + período (Diário / Semanal / Mensal) com navegação igual à Agenda.
// Por enquanto a tela tem só os filtros; a área de dados ainda será construída.

var relsolPeriodo = 'M';          // D = Diário, S = Semanal, M = Mensal (padrão desta tela: mês atual)
var relsolDataBase = relsolHoje();

var RELSOL_MESES = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho',
                    'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
var RELSOL_MESES_ABREV = ['jan.', 'fev.', 'mar.', 'abr.', 'mai.', 'jun.',
                          'jul.', 'ago.', 'set.', 'out.', 'nov.', 'dez.'];

$(document).ready(function() {

    relsolAtualizarTitulo();

    // A tela abre com o menu recuado (igual a Relatórios da Fazenda). O scripts.js reexibe o menu ao carregar e
    // ao redimensionar; enquanto estiver recuado, mantém escondido (senão as 3 barrinhas pediriam dois cliques).
    relsolManterMenuRecuado();
    $(window).on('load resize', relsolManterMenuRecuado);

    // A área de dados ocupa o espaço que sobra até o fim da tela (inclusive girar o celular e abrir o menu)
    relsolAjustarAltura();
    $(window).on('load resize orientationchange', function() {
        setTimeout(relsolAjustarAltura, 0);
    });
    $(document).on('click', '.toggle-nav', function() {
        setTimeout(relsolAjustarAltura, 0);
    });

    // Fazenda: o botão abre/fecha a lista; clicar fora ou Esc fecha
    $(document).on('click', '#relsol_fazenda_botao', function() {
        $('#relsol_fazenda_seletor').toggleClass('relsol-fazenda-aberta');
    });

    $(document).on('click', function(e) {
        if (!$(e.target).closest('#relsol_fazenda_seletor').length) {
            $('#relsol_fazenda_seletor').removeClass('relsol-fazenda-aberta');
        }
    });

    $(document).on('keydown', function(e) {
        if (e.which == 27) {
            $('#relsol_fazenda_seletor').removeClass('relsol-fazenda-aberta');
        }
    });

    $(document).on('change', '.relsol-fazenda-radio', function() {
        var $item = $(this).closest('.relsol-fazenda-item');
        var $botao = $('#relsol_fazenda_botao');

        $botao.find('.relsol-fazenda-nome').text($.trim($item.text()));
        $botao.find('.relsol-fazenda-dot').css('background', $item.find('.relsol-fazenda-dot').css('background-color')).show();
        $('#relsol_fazenda_seletor').removeClass('relsol-fazenda-aberta');

        relsolAtualizar();
    });

    $(document).on('click', '#relsol_hoje', function() {
        relsolDataBase = relsolHoje();
        relsolAtualizar();
    });

    $(document).on('click', '#relsol_anterior', function() {
        relsolNavegar(-1);
    });

    $(document).on('click', '#relsol_proximo', function() {
        relsolNavegar(1);
    });

    $(document).on('click', '.relsol-view-btn', function() {
        $('.relsol-view-btn').removeClass('active');
        $(this).addClass('active');

        relsolPeriodo = $(this).data('periodo');
        relsolAtualizar();
    });

    // Enviar p/ Trello (ou o lápis ao lado do link): abre o modal para colar o link do card
    $(document).on('click', '.relsol-enviar-trello, .relsol-editar-trello', function() {
        relsolAbrirModalTrello(+$(this).data('idx'));
    });

    $(document).on('click', '#relsol_modal_gravar', function() {
        relsolGravarLinkTrello();
    });

    $(document).on('keydown', '#relsol_modal_link', function(e) {
        if (e.which == 13) {
            relsolGravarLinkTrello();
        }
    });

    $('#relsol_modal_trello').on('shown.bs.modal', function() {
        $('#relsol_modal_link').trigger('focus');
    });

    // Diário: clique no ícone abre o seletor de data do navegador
    $(document).on('click', '#relsol_calendario i', function() {
        var campo = document.getElementById('relsol_data_dia');
        if (typeof campo.showPicker === 'function') {
            try { campo.showPicker(); return; } catch (e) {}
        }
        campo.focus();
        campo.click();
    });

    // Diário: data escolhida no calendário
    $(document).on('change', '#relsol_data_dia', function() {
        var partes = (this.value || '').split('-');
        if (partes.length != 3) {
            return;
        }
        relsolDataBase = new Date(+partes[0], +partes[1] - 1, +partes[2]);
        relsolAtualizar();
    });
});

function relsolManterMenuRecuado() {
    // setTimeout: roda depois do responsiveView do scripts.js, que é ligado aos mesmos eventos
    setTimeout(function() {
        if ($('#container').hasClass('sidebar-closed') && $(window).width() > 768) {
            $('#sidebar > ul').hide();
        }
    }, 0);
}

// Dá à área de dados o espaço que sobra na tela, para o topo e os filtros ficarem parados e só a área de dados
// rolar (mesma lógica de relfazAjustarAltura em js/rel_fazenda.js). Sem espaço suficiente (celular deitado),
// a página volta a rolar inteira.
function relsolAjustarAltura() {
    var $area = $('#relsol_dados');
    var $body = $('body').addClass('relsol-fixo');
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
        $body.removeClass('relsol-fixo');
        $area.css('height', '');
    }
}

function relsolHoje() {
    var d = new Date();
    return new Date(d.getFullYear(), d.getMonth(), d.getDate());
}

function relsolNavegar(sentido) {
    var d = relsolDataBase;

    if (relsolPeriodo == 'D') {
        relsolDataBase = new Date(d.getFullYear(), d.getMonth(), d.getDate() + sentido);
    }
    else if (relsolPeriodo == 'S') {
        relsolDataBase = new Date(d.getFullYear(), d.getMonth(), d.getDate() + (7 * sentido));
    }
    else {
        relsolDataBase = new Date(d.getFullYear(), d.getMonth() + sentido, 1);
    }

    relsolAtualizar();
}

// Retorna { inicio: Date, fim: Date } do período exibido (semana começa no domingo, como na Agenda)
function relsolIntervalo() {
    var d = relsolDataBase;

    if (relsolPeriodo == 'D') {
        return { inicio: d, fim: d };
    }

    if (relsolPeriodo == 'S') {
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
function relsolDataISO(d) {
    var mes = ('0' + (d.getMonth() + 1)).slice(-2);
    var dia = ('0' + d.getDate()).slice(-2);
    return d.getFullYear() + '-' + mes + '-' + dia;
}

function relsolAtualizarTitulo() {
    var intervalo = relsolIntervalo();
    var ini = intervalo.inicio;
    var fim = intervalo.fim;
    var titulo = '';

    if (relsolPeriodo == 'D') {
        titulo = ini.getDate() + ' de ' + RELSOL_MESES[ini.getMonth()] + ' de ' + ini.getFullYear();
    }
    else if (relsolPeriodo == 'S') {
        if (ini.getFullYear() != fim.getFullYear()) {
            titulo = ini.getDate() + ' de ' + RELSOL_MESES_ABREV[ini.getMonth()] + ' de ' + ini.getFullYear()
                   + ' – ' + fim.getDate() + ' de ' + RELSOL_MESES_ABREV[fim.getMonth()] + ' de ' + fim.getFullYear();
        }
        else if (ini.getMonth() != fim.getMonth()) {
            titulo = ini.getDate() + ' de ' + RELSOL_MESES_ABREV[ini.getMonth()]
                   + ' – ' + fim.getDate() + ' de ' + RELSOL_MESES_ABREV[fim.getMonth()] + ' de ' + fim.getFullYear();
        }
        else {
            titulo = ini.getDate() + ' – ' + fim.getDate() + ' de ' + RELSOL_MESES_ABREV[ini.getMonth()] + ' de ' + ini.getFullYear();
        }
    }
    else {
        titulo = RELSOL_MESES[ini.getMonth()] + ' de ' + ini.getFullYear();
    }

    $('#relsol_periodo_titulo').text(titulo);

    // Diário: calendário depois da data no lugar das setas; Semanal/Mensal: setas
    var diario = (relsolPeriodo == 'D');
    $('#relsol_anterior, #relsol_proximo').toggle(!diario);
    $('#relsol_calendario').css('display', diario ? 'inline-block' : 'none');
    $('#relsol_data_dia').val(relsolDataISO(relsolDataBase));
}

function relsolAtualizar() {
    relsolAtualizarTitulo();
    relsolCarregarDados();
}

var relsolRequisicao = null; // consulta em andamento (cancelada se o filtro mudar)

function relsolEscapar(texto) {
    return $('<div>').text(texto == null ? '' : texto).html();
}

// Área de dados: a cada troca de filtro consulta os pedidos do resumo diário no período (ler_rel_solicitacoes.php)
function relsolCarregarDados() {
    var fazenda = $('.relsol-fazenda-radio:checked').val();

    if (relsolRequisicao) {
        relsolRequisicao.abort();
        relsolRequisicao = null;
    }

    $('.tooltip').remove();

    if (!fazenda) {
        $('#relsol_dados').html('<div class="relsol-mensagem-vazia">Selecione uma Fazenda</div>');
        return;
    }

    $('#relsol_dados').html('<p class="text-center" style="padding: 20px;"><i class="fas fa-spinner fa-spin"></i> Consultando...</p>');

    var intervalo = relsolIntervalo();

    relsolRequisicao = $.post('ler_rel_solicitacoes.php', {
        fazenda: fazenda,
        inicio: relsolDataISO(intervalo.inicio),
        fim: relsolDataISO(intervalo.fim)
    }, function(retorno) {
        relsolRequisicao = null;

        if (!retorno || !retorno.ok) {
            $('#relsol_dados').html('<div class="relsol-mensagem-vazia">' +
                relsolEscapar(retorno && retorno.erro ? retorno.erro : 'Não foi possível consultar as solicitações.') + '</div>');
            return;
        }

        relsolMontarTabela(retorno.solicitacoes || []);
    }, 'json').fail(function(xhr, status) {
        if (status === 'abort') {
            return;
        }
        relsolRequisicao = null;
        $('#relsol_dados').html('<div class="relsol-mensagem-vazia">Não foi possível consultar as solicitações.</div>');
    });
}

// Bolinha da urgência, igual à planilha: vermelho = Até amanhã, amarelo = Semana que vem,
// verde = Manutenção de estoque, branca = Outro
var RELSOL_URGENCIAS = {
    'Até amanhã':            'relsol-urg-vermelho',
    'Semana que vem':        'relsol-urg-amarelo',
    'Manutenção de estoque': 'relsol-urg-verde'
};

function relsolDataBR(iso) {
    var p = String(iso || '').split('-');
    return p.length == 3 ? p[2] + '/' + p[1] + '/' + p[0] : relsolEscapar(iso);
}

var relsolLista = [];          // solicitações exibidas (o índice vai no data-idx dos botões)
var relsolModalIdx = null;     // solicitação aberta no modal do Trello

function relsolAbrirModalTrello(idx) {
    var s = relsolLista[idx];
    if (!s) {
        return;
    }
    relsolModalIdx = idx;

    $('#relsol_modal_resumo').html(
        '<strong>' + relsolDataBR(s.data) + '</strong> · ' +
        (s.descricao ? relsolEscapar(s.descricao) : 'Sem descrição') +
        (s.quantidade ? ' · ' + relsolEscapar(s.quantidade) : '')
    );
    $('#relsol_modal_link').val(s.link_trello || '');
    $('#relsol_modal_erro').hide().text('');
    $('#relsol_modal_gravar').prop('disabled', false);
    $('#relsol_modal_trello').modal('show');
}

function relsolGravarLinkTrello() {
    var s = relsolLista[relsolModalIdx];
    var link = $.trim($('#relsol_modal_link').val());
    var $erro = $('#relsol_modal_erro');
    var $botao = $('#relsol_modal_gravar');

    if (!s || $botao.prop('disabled')) {
        return;
    }

    if (!/^https:\/\/trello\.com\/c\/[A-Za-z0-9]+/.test(link)) {
        $erro.text('Informe o link de um card do Trello (começa com https://trello.com/c/).').show();
        return;
    }

    $erro.hide();
    $botao.prop('disabled', true);

    $.post('gravar_link_trello.php', {
        fazenda: $('.relsol-fazenda-radio:checked').val(),
        resumo_id: s.resumo_id,
        item: s.item,
        descricao: s.descricao,
        link: link
    }, function(retorno) {
        $botao.prop('disabled', false);

        if (!retorno || !retorno.ok) {
            $erro.text(retorno && retorno.erro ? retorno.erro : 'Não foi possível gravar o link do Trello.').show();
            return;
        }

        $('#relsol_modal_trello').modal('hide');
        relsolCarregarDados();
    }, 'json').fail(function() {
        $botao.prop('disabled', false);
        $erro.text('Não foi possível gravar o link do Trello.').show();
    });
}

// Coluna Link p/ Trello: com link gravado mostra o link (abre o card numa nova aba) e o lápis para trocar;
// sem link mostra o botão "Enviar p/ Trello"
function relsolCelulaTrello(s, idx) {
    var link = String(s.link_trello || '');

    // Só aceita link do próprio Trello (evita abrir endereço estranho gravado por engano)
    if (/^https:\/\/trello\.com\//i.test(link)) {
        var texto = link.replace(/^https:\/\/trello\.com\//i, 'trello.com/');
        if (texto.length > 38) {
            texto = texto.substring(0, 38) + '…';
        }
        return '<a class="relsol-link-trello" href="' + relsolEscapar(link) + '" target="_blank" rel="noopener noreferrer">' +
                   '<i class="fab fa-trello"></i> ' + relsolEscapar(texto) +
               '</a>' +
               '<i class="fas fa-pencil-alt relsol-editar-trello" data-idx="' + idx + '"' +
               ' data-toggle="tooltip" data-placement="bottom" data-container="body" title="Trocar o link"></i>';
    }

    return '<button type="button" class="btn btn-primary btn-xs relsol-enviar-trello" data-idx="' + idx + '">' +
               '<i class="fab fa-trello"></i> Enviar p/ Trello' +
           '</button>';
}

function relsolMontarTabela(lista) {
    relsolLista = lista;

    if (!lista.length) {
        $('#relsol_dados').html('<div class="relsol-mensagem-vazia">Nenhuma solicitação no período</div>');
        return;
    }

    var linhas = '';

    $.each(lista, function(i, s) {
        var urgencia = s.urgencia || '';
        if (urgencia == 'Outro' && s.urgencia_descricao) {
            urgencia = 'Outro (' + s.urgencia_descricao + ')';
        }
        var classeUrg = RELSOL_URGENCIAS[s.urgencia] || 'relsol-urg-outro';

        linhas += '<tr>' +
            '<td class="relsol-col-data">' + relsolDataBR(s.data) + '</td>' +
            '<td class="relsol-col-descricao">' + (s.descricao ? relsolEscapar(s.descricao) : '<span class="relsol-sem-texto">Sem descrição</span>') + '</td>' +
            '<td>' + relsolEscapar(s.quantidade) + '</td>' +
            '<td class="relsol-col-urgencia">' +
                (urgencia ? '<span class="relsol-urg ' + classeUrg + '"></span>' + relsolEscapar(urgencia) : '') +
            '</td>' +
            '<td class="relsol-col-trello">' + relsolCelulaTrello(s, i) + '</td>' +
        '</tr>';
    });

    var qtde = lista.length + (lista.length == 1 ? ' solicitação' : ' solicitações');

    $('#relsol_dados').html(
        '<div class="relsol-total">' + qtde + '</div>' +
        '<div class="relsol-tabela-area">' +
            '<table class="table table-condensed relsol-tabela">' +
                '<thead><tr>' +
                    '<th class="relsol-col-data">Data</th>' +
                    '<th>Descrição</th>' +
                    '<th>Quantidade</th>' +
                    '<th class="relsol-col-urgencia">Urgência</th>' +
                    '<th class="relsol-col-trello">Link p/ Trello</th>' +
                '</tr></thead>' +
                '<tbody>' + linhas + '</tbody>' +
            '</table>' +
        '</div>'
    );

    // tooltip do lápis "Trocar o link" (padrão Bootstrap)
    $('#relsol_dados [data-toggle="tooltip"]').tooltip();
}
