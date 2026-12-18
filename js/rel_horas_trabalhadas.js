// Horas Trabalhadas
// Filtros iguais aos das telas Solicitações e Saúde Animal: Fazenda (lista de seleção única, com as bolinhas
// da Agenda) + período (Diário / Semanal / Mensal) com navegação igual à Agenda, Voltar e Excel.
// Por enquanto a tela tem só os filtros; a área de dados ainda será construída.

var relhorPeriodo = 'M';          // D = Diário, S = Semanal, M = Mensal (padrão desta tela: mês atual)
var relhorDataBase = relhorHoje();

var RELHOR_MESES = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho',
                    'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
var RELHOR_MESES_ABREV = ['jan.', 'fev.', 'mar.', 'abr.', 'mai.', 'jun.',
                          'jul.', 'ago.', 'set.', 'out.', 'nov.', 'dez.'];

$(document).ready(function() {

    relhorAtualizarTitulo();

    // A área de dados ocupa o espaço que sobra até o fim da tela (inclusive girar o celular e abrir o menu)
    relhorAjustarAltura();
    $(window).on('load resize orientationchange', function() {
        setTimeout(relhorAjustarAltura, 0);
    });
    $(document).on('click', '.toggle-nav', function() {
        setTimeout(relhorAjustarAltura, 0);
    });

    // Fazenda: o botão abre/fecha a lista; clicar fora ou Esc fecha
    $(document).on('click', '#relhor_fazenda_botao', function() {
        $('#relhor_fazenda_seletor').toggleClass('relhor-fazenda-aberta');
    });

    $(document).on('click', function(e) {
        if (!$(e.target).closest('#relhor_fazenda_seletor').length) {
            $('#relhor_fazenda_seletor').removeClass('relhor-fazenda-aberta');
        }
    });

    $(document).on('keydown', function(e) {
        if (e.which == 27) {
            $('#relhor_fazenda_seletor').removeClass('relhor-fazenda-aberta');
        }
    });

    $(document).on('change', '.relhor-fazenda-radio', function() {
        var $item = $(this).closest('.relhor-fazenda-item');
        var $botao = $('#relhor_fazenda_botao');

        $botao.find('.relhor-fazenda-nome').text($.trim($item.text()));
        $botao.find('.relhor-fazenda-dot').css('background', $item.find('.relhor-fazenda-dot').css('background-color')).show();
        $('#relhor_fazenda_seletor').removeClass('relhor-fazenda-aberta');

        relhorAtualizar();
    });

    $(document).on('click', '#relhor_hoje', function() {
        relhorDataBase = relhorHoje();
        relhorAtualizar();
    });

    $(document).on('click', '#relhor_anterior', function() {
        relhorNavegar(-1);
    });

    $(document).on('click', '#relhor_proximo', function() {
        relhorNavegar(1);
    });

    $(document).on('click', '.relhor-view-btn', function() {
        $('.relhor-view-btn').removeClass('active');
        $(this).addClass('active');

        relhorPeriodo = $(this).data('periodo');
        relhorAtualizar();
    });

    // Diário: clique no ícone abre o seletor de data do navegador
    $(document).on('click', '#relhor_calendario i', function() {
        var campo = document.getElementById('relhor_data_dia');
        if (typeof campo.showPicker === 'function') {
            try { campo.showPicker(); return; } catch (e) {}
        }
        campo.focus();
        campo.click();
    });

    // Diário: data escolhida no calendário
    $(document).on('change', '#relhor_data_dia', function() {
        var partes = (this.value || '').split('-');
        if (partes.length != 3) {
            return;
        }
        relhorDataBase = new Date(+partes[0], +partes[1] - 1, +partes[2]);
        relhorAtualizar();
    });
});

// Dá à área de dados o espaço que sobra na tela, para o topo e os filtros ficarem parados e só a área de dados
// rolar (mesma lógica de relfazAjustarAltura em js/rel_fazenda.js). Sem espaço suficiente (celular deitado),
// a página volta a rolar inteira.
function relhorAjustarAltura() {
    var $area = $('#relhor_dados');
    var $body = $('body').addClass('relhor-fixo');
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
        $body.removeClass('relhor-fixo');
        $area.css('height', '');
    }
}

function relhorHoje() {
    var d = new Date();
    return new Date(d.getFullYear(), d.getMonth(), d.getDate());
}

function relhorNavegar(sentido) {
    var d = relhorDataBase;

    if (relhorPeriodo == 'D') {
        relhorDataBase = new Date(d.getFullYear(), d.getMonth(), d.getDate() + sentido);
    }
    else if (relhorPeriodo == 'S') {
        relhorDataBase = new Date(d.getFullYear(), d.getMonth(), d.getDate() + (7 * sentido));
    }
    else {
        relhorDataBase = new Date(d.getFullYear(), d.getMonth() + sentido, 1);
    }

    relhorAtualizar();
}

// Retorna { inicio: Date, fim: Date } do período exibido (semana começa no domingo, como na Agenda)
function relhorIntervalo() {
    var d = relhorDataBase;

    if (relhorPeriodo == 'D') {
        return { inicio: d, fim: d };
    }

    if (relhorPeriodo == 'S') {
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
function relhorDataISO(d) {
    var mes = ('0' + (d.getMonth() + 1)).slice(-2);
    var dia = ('0' + d.getDate()).slice(-2);
    return d.getFullYear() + '-' + mes + '-' + dia;
}

function relhorAtualizarTitulo() {
    var intervalo = relhorIntervalo();
    var ini = intervalo.inicio;
    var fim = intervalo.fim;
    var titulo = '';

    if (relhorPeriodo == 'D') {
        titulo = ini.getDate() + ' de ' + RELHOR_MESES[ini.getMonth()] + ' de ' + ini.getFullYear();
    }
    else if (relhorPeriodo == 'S') {
        if (ini.getFullYear() != fim.getFullYear()) {
            titulo = ini.getDate() + ' de ' + RELHOR_MESES_ABREV[ini.getMonth()] + ' de ' + ini.getFullYear()
                   + ' – ' + fim.getDate() + ' de ' + RELHOR_MESES_ABREV[fim.getMonth()] + ' de ' + fim.getFullYear();
        }
        else if (ini.getMonth() != fim.getMonth()) {
            titulo = ini.getDate() + ' de ' + RELHOR_MESES_ABREV[ini.getMonth()]
                   + ' – ' + fim.getDate() + ' de ' + RELHOR_MESES_ABREV[fim.getMonth()] + ' de ' + fim.getFullYear();
        }
        else {
            titulo = ini.getDate() + ' – ' + fim.getDate() + ' de ' + RELHOR_MESES_ABREV[ini.getMonth()] + ' de ' + ini.getFullYear();
        }
    }
    else {
        titulo = RELHOR_MESES[ini.getMonth()] + ' de ' + ini.getFullYear();
    }

    $('#relhor_periodo_titulo').text(titulo);

    // Diário: calendário depois da data no lugar das setas; Semanal/Mensal: setas
    var diario = (relhorPeriodo == 'D');
    $('#relhor_anterior, #relhor_proximo').toggle(!diario);
    $('#relhor_calendario').css('display', diario ? 'inline-block' : 'none');
    $('#relhor_data_dia').val(relhorDataISO(relhorDataBase));
}

function relhorAtualizar() {
    relhorAtualizarTitulo();
    relhorCarregarDados();
}

var relhorRequisicao = null; // consulta em andamento (cancelada se o filtro mudar)

function relhorEscapar(texto) {
    return $('<div>').text(texto == null ? '' : texto).html();
}

// Área de dados: ainda não construída. Por enquanto só pede a Fazenda.
function relhorCarregarDados() {
    var fazenda = $('.relhor-fazenda-radio:checked').val();

    $('.tooltip').remove();

    if (!fazenda) {
        $('#relhor_dados').html('<div class="relhor-mensagem-vazia">Selecione uma Fazenda</div>');
        return;
    }

    $('#relhor_dados').html('<div class="relhor-mensagem-vazia">Em construção</div>');
}

// Excel: quando a tabela existir, exporta como está na tela por rel_tabela_tela_excel.php (igual a Saúde Animal)
$(document).on('click', '#relhor_excel', function() {
    alert('Não há registros na tela para gerar o Excel.');
});
