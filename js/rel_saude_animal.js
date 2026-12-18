// Saúde Animal
// Filtros iguais aos da tela Solicitações (js/rel_solicitacoes.js): Fazenda (lista de seleção única, com as
// bolinhas da Agenda) + período (Diário / Semanal / Mensal) com navegação igual à Agenda.
// Por enquanto a tela tem só os filtros; a área de dados ainda será construída.

var relsauPeriodo = 'M';          // D = Diário, S = Semanal, M = Mensal (padrão desta tela: mês atual)
var relsauDataBase = relsauHoje();

var RELSAU_MESES = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho',
                    'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
var RELSAU_MESES_ABREV = ['jan.', 'fev.', 'mar.', 'abr.', 'mai.', 'jun.',
                          'jul.', 'ago.', 'set.', 'out.', 'nov.', 'dez.'];

$(document).ready(function() {

    relsauAtualizarTitulo();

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

    $(document).on('change', '.relsau-fazenda-radio', function() {
        var $item = $(this).closest('.relsau-fazenda-item');
        var $botao = $('#relsau_fazenda_botao');

        $botao.find('.relsau-fazenda-nome').text($.trim($item.text()));
        $botao.find('.relsau-fazenda-dot').css('background', $item.find('.relsau-fazenda-dot').css('background-color')).show();
        $('#relsau_fazenda_seletor').removeClass('relsau-fazenda-aberta');

        relsauAtualizar();
    });

    $(document).on('click', '#relsau_hoje', function() {
        relsauDataBase = relsauHoje();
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

// Área de dados: ainda não construída. Por enquanto só pede a Fazenda e mostra o período escolhido.
function relsauCarregarDados() {
    var fazenda = $('.relsau-fazenda-radio:checked').val();

    $('.tooltip').remove();

    if (!fazenda) {
        $('#relsau_dados').html('<div class="relsau-mensagem-vazia">Selecione uma Fazenda</div>');
        return;
    }

    $('#relsau_dados').html('<div class="relsau-mensagem-vazia">Em construção</div>');
}
