// Solicitações
// Filtros iguais aos da tela Relatórios da Fazenda (js/rel_fazenda.js): Fazenda (lista de seleção única, com as
// bolinhas da Agenda) + período (Diário / Semanal / Mensal) com navegação igual à Agenda.
// Por enquanto a tela tem só os filtros; a área de dados ainda será construída.

var relsolPeriodo = 'S';          // D = Diário, S = Semanal (padrão desta tela), M = Mensal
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

// Área de dados: por enquanto só mostra a mensagem; a consulta das solicitações ainda será criada
function relsolCarregarDados() {
    var fazenda = $('.relsol-fazenda-radio:checked').val();

    $('.tooltip').remove();

    if (!fazenda) {
        $('#relsol_dados').html('<div class="relsol-mensagem-vazia">Selecione uma Fazenda</div>');
        return;
    }

    $('#relsol_dados').html('<div class="relsol-mensagem-vazia">Tela de Solicitações em construção</div>');
}
