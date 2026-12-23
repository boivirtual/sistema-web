// Solicitações
// Filtros iguais aos da tela Relatórios da Fazenda (js/rel_fazenda.js): Fazenda (lista de seleção única, com as
// bolinhas da Agenda) + período (Diário / Semanal / Mensal) com navegação igual à Agenda.
// Tabela com busca, ordenação e Excel; coluna Link p/ Trello (cria o cartão pelo sistema ou cola o link) e
// coluna Situação (em que lista do Trello o cartão está; Finalizada ao cair na lista de finalizados).

var relsolPeriodo = 'S';          // D = Diário, S = Semanal, M = Mensal (padrão desta tela: semana atual)
var relsolDataBase = relsolHoje();

var RELSOL_MESES = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho',
                    'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
var RELSOL_MESES_ABREV = ['jan.', 'fev.', 'mar.', 'abr.', 'mai.', 'jun.',
                          'jul.', 'ago.', 'set.', 'out.', 'nov.', 'dez.'];

$(document).ready(function() {

    relsolAtualizarTitulo();

    // fazendas já marcadas ao abrir (nesta tela: todas)
    relsolAtualizarBotaoFazenda();
    if (relsolFazendas().length) {
        relsolCarregarDados();
    }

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

    // Fazendas (várias): a lista fica aberta para marcar mais de uma; cada troca refaz a consulta
    $(document).on('change', '.relsol-fazenda-check', function() {
        relsolAtualizarBotaoFazenda();
        relsolAtualizar();
    });

    $(document).on('change', '#relsol_fazenda_todas', function() {
        $('.relsol-fazenda-check').prop('checked', this.checked);
        relsolAtualizarBotaoFazenda();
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

    // Ir para o Trello: abre o modal para criar o cartão (ou colar o link); o lápis ao lado do link abre para trocar
    $(document).on('click', '.relsol-enviar-trello', function() {
        relsolAbrirModalTrello(+$(this).data('idx'), false);
    });
    $(document).on('click', '.relsol-editar-trello', function() {
        relsolAbrirModalTrello(+$(this).data('idx'), true);
    });

    $(document).on('click', '#relsol_modal_criar_btn', function() {
        relsolCriarCartaoTrello();
    });
    $(document).on('click', '#relsol_modal_ir_colar', function(e) {
        e.preventDefault();
        relsolModoModal('colar', '');
    });
    $(document).on('click', '#relsol_modal_ir_criar', function(e) {
        e.preventDefault();
        relsolModoModal('criar', '');
    });

    // Filtro "Só abertas" (esconde as solicitações com cartão finalizado)
    $(document).on('click', '#relsol_so_abertas', function() {
        relsolSoAbertas = !relsolSoAbertas;
        relsolDesenharLinhas();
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
        if ($('#relsol_modal_colar').is(':visible')) {
            $('#relsol_modal_link').trigger('focus');
        }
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
    relsolVisiveis = [];
    var fazendas = relsolFazendas();

    if (relsolRequisicao) {
        relsolRequisicao.abort();
        relsolRequisicao = null;
    }

    $('.tooltip').remove();

    if (!fazendas.length) {
        $('#relsol_dados').html('<div class="relsol-mensagem-vazia">Selecione uma Fazenda</div>');
        return;
    }

    $('#relsol_dados').html('<p class="text-center" style="padding: 20px;"><i class="fas fa-spinner fa-spin"></i> Consultando...</p>');

    var intervalo = relsolIntervalo();

    relsolRequisicao = $.post('ler_rel_solicitacoes.php', {
        fazendas: fazendas.join(','),
        inicio: relsolDataISO(intervalo.inicio),
        fim: relsolDataISO(intervalo.fim)
    }, function(retorno) {
        relsolRequisicao = null;

        if (!retorno || !retorno.ok) {
            $('#relsol_dados').html('<div class="relsol-mensagem-vazia">' +
                relsolEscapar(retorno && retorno.erro ? retorno.erro : 'Não foi possível consultar as solicitações.') + '</div>');
            return;
        }

        relsolTrello = retorno.trello || null;
        relsolMontarTabela(retorno.solicitacoes || []);
        relsolConferirTrello();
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
var relsolTrello = null;       // configuração do Trello que veio com a consulta (ler_rel_solicitacoes.php)
var relsolSoAbertas = false;   // filtro "Só abertas"
var relsolConferencia = null;  // consulta da situação dos cartões em andamento

// Configuração do Trello da fazenda (sigla, lista e próximo número) ou null
function relsolConfigTrello(fazenda) {
    if (!relsolTrello || !relsolTrello.fazendas) {
        return null;
    }
    return relsolTrello.fazendas[String(+fazenda)] || null;
}

// Título do cartão no padrão da equipe (igual a trello_titulo_cartao em funcao_trello.php)
function relsolTituloCartao(s, cfg) {
    return (+relsolTrello.modo_teste === 1 ? 'TESTE - ' : '') + cfg.sigla + ' ' + cfg.proximo + ' - ' +
           String(s.descricao || '').toLocaleUpperCase('pt-BR') + ' - Resumo ' + relsolDataBR(s.data);
}

// criar = prévia do cartão e botão Criar cartão; colar = campo do link e botão Gravar
function relsolModoModal(modo, aviso) {
    var s = relsolLista[relsolModalIdx];
    var cfg = s ? relsolConfigTrello(s.fazenda) : null;
    var podeCriar = !!(relsolTrello && relsolTrello.chave && cfg && !s.link_trello);

    if (modo === 'criar' && !podeCriar) {
        modo = 'colar';
    }

    $('#relsol_modal_erro').hide().text('');
    $('#relsol_modal_criar').toggle(modo === 'criar');
    $('#relsol_modal_criar_btn').toggle(modo === 'criar').prop('disabled', false);
    $('#relsol_modal_colar').toggle(modo === 'colar');
    $('#relsol_modal_gravar').toggle(modo === 'colar').prop('disabled', false);
    $('#relsol_modal_ir_criar').toggle(modo === 'colar' && podeCriar);
    $('#relsol_modal_aviso').toggle(!!aviso).text(aviso || '');

    if (modo === 'criar') {
        $('#relsol_modal_titulo').text('Criar cartão no Trello');
        $('#relsol_modal_lista').text(cfg.quadro + ' › ' + cfg.lista);
        $('#relsol_modal_previa').text(relsolTituloCartao(s, cfg));
        $('#relsol_modal_nota').text(+relsolTrello.modo_teste === 1
            ? 'Modo teste: o cartão sai com "TESTE" no título e não gasta número da sequência.'
            : 'O número é confirmado ao criar (se outra pessoa criar um cartão antes, fica o seguinte).');
    } else {
        $('#relsol_modal_titulo').text(s && s.link_trello ? 'Trocar o link do Trello' : 'Colar o link do cartão');
        $('#relsol_modal_link').trigger('focus');
    }
}

function relsolAbrirModalTrello(idx, trocarLink) {
    var s = relsolLista[idx];
    if (!s) {
        return;
    }
    relsolModalIdx = idx;

    $('#relsol_modal_resumo').html(
        '<strong>' + relsolDataBR(s.data) + '</strong>' +
        (relsolVariasFazendas() ? ' · ' + relsolEscapar(s.fazenda_nome) : '') + ' · ' +
        (s.descricao ? relsolEscapar(s.descricao) : 'Sem descrição') +
        (s.quantidade ? ' · ' + relsolEscapar(s.quantidade) : '')
    );
    $('#relsol_modal_link').val(s.link_trello || '');

    // Por que não dá para criar pelo sistema (fica só o colar link)
    var aviso = '';
    if (!trocarLink) {
        if (!relsolTrello || !relsolTrello.chave) {
            aviso = 'A ligação com o Trello ainda não foi configurada: por enquanto, crie o cartão no Trello e cole o link aqui.';
        } else if (!relsolConfigTrello(s.fazenda)) {
            aviso = 'Esta fazenda ainda não tem lista do Trello (Parâmetros > Trello por Fazenda): crie o cartão no Trello e cole o link aqui.';
        }
    }

    relsolModoModal(trocarLink ? 'colar' : 'criar', aviso);
    $('#relsol_modal_trello').modal('show');
}

// Cria o cartão pelo sistema e abre no Trello. A aba é aberta já no clique (depois da resposta o navegador
// bloquearia como janela não pedida) e sempre com o mesmo nome: os próximos cartões abrem nela.
function relsolCriarCartaoTrello() {
    var s = relsolLista[relsolModalIdx];
    var $botao = $('#relsol_modal_criar_btn');
    var $erro = $('#relsol_modal_erro');

    if (!s || $botao.prop('disabled')) {
        return;
    }

    var aba = window.open('', 'boivirtual_trello');
    if (aba) {
        try {
            aba.document.title = 'Criando cartão...';
            aba.document.body.innerHTML = '<p style="font-family: Arial, sans-serif; padding: 20px;">Criando o cartão no Trello...</p>';
        } catch (e) {
            // a aba já está no Trello (outro domínio): só troca o endereço depois
        }
    }

    $erro.hide();
    $botao.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Criando...');

    $.post('criar_cartao_trello.php', {
        fazenda: s.fazenda,
        resumo_id: s.resumo_id,
        item: s.item,
        descricao: s.descricao
    }, function(retorno) {
        $botao.prop('disabled', false).html('<i class="fab fa-trello"></i> Criar cartão');

        if (!retorno || !retorno.ok) {
            if (aba && !retorno.link_criado) {
                try { aba.close(); } catch (e) { /* nada */ }
            } else if (aba && retorno.link_criado) {
                aba.location.href = retorno.link_criado;
            }
            $erro.text(retorno && retorno.erro ? retorno.erro : 'Não foi possível criar o cartão.').show();
            return;
        }

        if (aba) {
            aba.location.href = retorno.link;
        } else {
            window.open(retorno.link, 'boivirtual_trello');
        }

        $('#relsol_modal_trello').modal('hide');
        relsolCarregarDados();
    }, 'json').fail(function() {
        $botao.prop('disabled', false).html('<i class="fab fa-trello"></i> Criar cartão');
        if (aba) {
            try { aba.close(); } catch (e) { /* nada */ }
        }
        $erro.text('Não foi possível criar o cartão. Verifique a conexão e tente de novo (atualize a tela antes, para não criar dois).').show();
    });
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
        $erro.text('Informe o link de um cartão do Trello (começa com https://trello.com/c/).').show();
        return;
    }

    $erro.hide();
    $botao.prop('disabled', true);

    $.post('gravar_link_trello.php', {
        fazenda: s.fazenda,   // fazenda da própria linha (podem estar várias marcadas)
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

// Ao abrir/trocar o período: confere no Trello em que lista está o cartão de cada solicitação da tela
// (o aviso automático do Trello já atualiza sozinho; isto cobre o que ele não avisou e os links colados à mão)
function relsolConferirTrello() {
    if (relsolConferencia) {
        relsolConferencia.abort();
        relsolConferencia = null;
    }
    if (!relsolTrello || !relsolTrello.chave) {
        return;
    }

    var uuids = [];
    $.each(relsolLista, function(i, s) {
        if (s.uuid && /^https:\/\/trello\.com\//i.test(String(s.link_trello || ''))) {
            uuids.push(s.uuid);
        }
    });
    if (!uuids.length) {
        return;
    }

    $('#relsol_conferindo').html('<i class="fas fa-sync-alt fa-spin"></i> Conferindo no Trello...').show();

    var lote = uuids.slice(0, 60);
    var resto = uuids.slice(60);

    var enviar = function(parte) {
        relsolConferencia = $.post('conferir_trello_solicitacoes.php', { uuids: parte.join(',') }, function(r) {
            relsolConferencia = null;
            if (r && r.ok && r.situacoes) {
                var mudou = false;
                $.each(relsolLista, function(i, s) {
                    var nova = r.situacoes[s.uuid];
                    if (nova) {
                        $.extend(s, nova);
                        mudou = true;
                    }
                });
                if (mudou) {
                    var topo = $('.relsol-tabela-area').scrollTop();
                    relsolDesenharLinhas();
                    $('.relsol-tabela-area').scrollTop(topo);
                }
            }
            if (resto.length) {
                var proxima = resto.slice(0, 60);
                resto = resto.slice(60);
                enviar(proxima);
                return;
            }
            if (r && r.erro && r.erro !== 'sem_chave') {
                $('#relsol_conferindo').html('<i class="fas fa-exclamation-triangle"></i> Trello: ' + relsolEscapar(r.erro)).show();
            } else {
                $('#relsol_conferindo').hide().empty();
            }
        }, 'json').fail(function(xhr, status) {
            relsolConferencia = null;
            if (status !== 'abort') {
                $('#relsol_conferindo').html('<i class="fas fa-exclamation-triangle"></i> Não foi possível conferir no Trello.').show();
            }
        });
    };
    enviar(lote);
}

// Texto da coluna Situação
function relsolTextoSituacao(s) {
    if (!/^https:\/\/trello\.com\//i.test(String(s.link_trello || ''))) {
        return '';
    }
    switch (+s.trello_situacao) {
        case 1: return s.trello_quadro || s.trello_lista ? s.trello_quadro + ' › ' + s.trello_lista : 'Aberta';
        case 2: return 'Finalizada' + (s.trello_finalizado ? ' em ' + s.trello_finalizado : '');
        case 3: return 'Arquivado no Trello';
        case 4: return 'Cartão não encontrado';
        default: return 'Aguardando conferência';
    }
}

function relsolCelulaSituacao(s) {
    var texto = relsolTextoSituacao(s);
    if (!texto) {
        return '';
    }
    var classes = { 1: 'relsol-sit-aberta', 2: 'relsol-sit-finalizada', 3: 'relsol-sit-alerta', 4: 'relsol-sit-alerta' };
    var icones = { 1: 'far fa-clock', 2: 'fas fa-check-circle', 3: 'fas fa-archive', 4: 'fas fa-exclamation-triangle' };
    var sit = +s.trello_situacao;
    return '<span class="relsol-sit ' + (classes[sit] || 'relsol-sit-pendente') + '">' +
               '<i class="' + (icones[sit] || 'fas fa-hourglass-half') + '"></i> ' + relsolEscapar(texto) +
           '</span>';
}

// Coluna Link p/ Trello: com link gravado mostra o link (abre o card numa nova aba) e o lápis para trocar;
// sem link mostra o botão "Ir para o Trello"
function relsolCelulaTrello(s, idx) {
    var link = String(s.link_trello || '');

    // Só aceita link do próprio Trello (evita abrir endereço estranho gravado por engano)
    if (/^https:\/\/trello\.com\//i.test(link)) {
        var texto = s.trello_numero ? s.trello_numero : link.replace(/^https:\/\/trello\.com\//i, 'trello.com/');
        if (texto.length > 38) {
            texto = texto.substring(0, 38) + '…';
        }
        // mesma aba usada ao criar o cartão (boivirtual_trello)
        return '<a class="relsol-link-trello" href="' + relsolEscapar(link) + '" target="boivirtual_trello" rel="noopener">' +
                   '<i class="fab fa-trello"></i> ' + relsolEscapar(texto) +
               '</a>' +
               '<i class="fas fa-pencil-alt relsol-editar-trello" data-idx="' + idx + '"' +
               ' data-toggle="tooltip" data-placement="bottom" data-container="body" title="Trocar o link"></i>';
    }

    return '<button type="button" class="btn btn-primary btn-xs relsol-enviar-trello" data-idx="' + idx + '">' +
               '<i class="fab fa-trello"></i> Ir para o Trello' +
           '</button>';
}

// Colunas da tabela, na ordem da tela, para a busca, a ordenação e o Excel.
// tipo da ordenação: data (AAAA-MM-DD), numero, urgencia (pela gravidade) ou texto (números em ordem natural)
var RELSOL_COLUNAS_BASE = [
    { campo: 'data',       titulo: 'Data',           tipo: 'data',     classe: 'relsol-col-data' },
    { campo: 'descricao',  titulo: 'Descrição',      tipo: 'texto',    classe: 'relsol-col-descricao' },
    { campo: 'quantidade', titulo: 'Quantidade',     tipo: 'texto' },
    { campo: 'urgencia',   titulo: 'Urgência',       tipo: 'urgencia', classe: 'relsol-col-urgencia' },
    { campo: 'trello',     titulo: 'Link p/ Trello', tipo: 'texto',    classe: 'relsol-col-trello' },
    { campo: 'situacao',   titulo: 'Situação',       tipo: 'texto',    classe: 'relsol-col-situacao' }
];

// Ordem da urgência ao ordenar (da mais urgente para a menos); "Outro" e desconhecidas depois
var RELSOL_URGENCIA_ORDEM = { 'Até amanhã': 1, 'Semana que vem': 2, 'Manutenção de estoque': 3 };

// Colunas da tabela na tela: as de cima e, com mais de uma fazenda marcada, a coluna Fazenda depois da Data
var RELSOL_COLUNA_FAZENDA = { campo: 'fazenda_nome', titulo: 'Fazenda', tipo: 'texto', classe: 'relsol-col-fazenda' };
var RELSOL_COLUNAS = RELSOL_COLUNAS_BASE;

var relsolOrdem = { coluna: 0, sobe: false };   // padrão: Data, da mais recente para a mais antiga
var relsolBusca = '';
var relsolVisiveis = [];                        // índices de relsolLista na ordem mostrada (usado no Excel)

var relsolComparaTexto = (window.Intl && Intl.Collator)
    ? new Intl.Collator('pt-BR', { numeric: true, sensitivity: 'base' }).compare
    : function(a, b) { return a < b ? -1 : (a > b ? 1 : 0); };

// Texto de cada coluna como aparece na tela (busca e Excel)
function relsolTextoColuna(s, campo) {
    if (campo === 'data') {
        return relsolDataBR(s.data);
    }
    if (campo === 'urgencia') {
        var u = s.urgencia || '';
        return (u == 'Outro' && s.urgencia_descricao) ? 'Outro (' + s.urgencia_descricao + ')' : u;
    }
    if (campo === 'trello') {
        return /^https:\/\/trello\.com\//i.test(String(s.link_trello || '')) ? s.link_trello : '';
    }
    if (campo === 'situacao') {
        return relsolTextoSituacao(s);
    }
    return s[campo] == null ? '' : String(s[campo]);
}

// Monta a estrutura (total, busca e cabeçalho); as linhas vêm de relsolDesenharLinhas
function relsolMontarTabela(lista) {
    relsolLista = relsolCompletarFazenda(lista);

    // coluna Fazenda só com mais de uma fazenda marcada; se as colunas mudarem, a ordem volta para a Data
    var colunas = relsolVariasFazendas()
        ? [RELSOL_COLUNAS_BASE[0], RELSOL_COLUNA_FAZENDA].concat(RELSOL_COLUNAS_BASE.slice(1))
        : RELSOL_COLUNAS_BASE;
    if (colunas.length != RELSOL_COLUNAS.length) {
        relsolOrdem = { coluna: 0, sobe: false };
    }
    RELSOL_COLUNAS = colunas;
    relsolVisiveis = [];

    if (!lista.length) {
        $('#relsol_dados').html('<div class="relsol-mensagem-vazia">Nenhuma solicitação no período</div>');
        return;
    }

    var titulos = '';
    $.each(RELSOL_COLUNAS, function(i, c) {
        titulos += '<th class="relsol-ordenar ' + (c.classe || '') + '" data-coluna="' + i + '">' + c.titulo + '</th>';
    });

    $('#relsol_dados').html(
        '<div class="relsol-topo-tabela">' +
            '<div class="relsol-total" id="relsol_total"></div>' +
            '<span class="relsol-conferindo" id="relsol_conferindo" style="display: none;"></span>' +
            '<button type="button" class="btn btn-default btn-sm relsol-so-abertas" id="relsol_so_abertas" aria-pressed="false">' +
                '<i class="far fa-square"></i> Só abertas' +
            '</button>' +
            '<div class="relsol-busca">' +
                '<i class="fas fa-search"></i>' +
                '<input type="text" class="form-control input-sm" id="relsol_busca" autocomplete="off" placeholder="Buscar na tabela">' +
            '</div>' +
        '</div>' +
        '<div class="relsol-tabela-area">' +
            '<table class="table table-condensed relsol-tabela">' +
                '<thead><tr>' + titulos + '</tr></thead>' +
                '<tbody id="relsol_linhas"></tbody>' +
            '</table>' +
        '</div>'
    );

    // a busca digitada continua valendo ao trocar o período, a fazenda ou gravar um link
    $('#relsol_busca').val(relsolBusca);
    relsolDesenharLinhas();
}

// Valor da coluna para ordenar (null = vazio, fica sempre no fim)
function relsolChave(s, coluna) {
    var c = RELSOL_COLUNAS[coluna];
    if (c.tipo === 'urgencia') {
        if (!s.urgencia) {
            return null;
        }
        return RELSOL_URGENCIA_ORDEM[s.urgencia] || 9;
    }
    var v = $.trim(c.campo === 'data' ? String(s.data || '') : relsolTextoColuna(s, c.campo));
    return v === '' ? null : v;   // data AAAA-MM-DD já ordena como texto
}

// Desenha as linhas aplicando a busca e a ordem escolhidas
function relsolDesenharLinhas() {
    $('.tooltip').remove();

    var termos = relsolSemAcento(relsolBusca).split(/\s+/).filter(function(t) { return t !== ''; });

    // busca: todas as palavras digitadas precisam aparecer em alguma coluna da linha (sem diferenciar acento)
    var lista = [];
    var escondidas = 0;
    $.each(relsolLista, function(i, s) {
        if (relsolSoAbertas && +s.trello_situacao === 2) {
            escondidas++;
            return;
        }
        if (termos.length) {
            var texto = relsolSemAcento($.map(RELSOL_COLUNAS, function(c) {
                return relsolTextoColuna(s, c.campo);
            }).join(' '));
            for (var t = 0; t < termos.length; t++) {
                if (texto.indexOf(termos[t]) < 0) {
                    return;
                }
            }
        }
        lista.push(i);
    });

    var col = relsolOrdem.coluna;
    var sentido = relsolOrdem.sobe ? 1 : -1;
    var tipo = RELSOL_COLUNAS[col].tipo;

    lista.sort(function(a, b) {
        var ka = relsolChave(relsolLista[a], col);
        var kb = relsolChave(relsolLista[b], col);
        if (ka === null || kb === null) {
            if (ka === kb) {
                return a - b;
            }
            return ka === null ? 1 : -1;
        }
        var res = (tipo === 'texto') ? relsolComparaTexto(ka, kb) : (ka < kb ? -1 : (ka > kb ? 1 : 0));
        return res !== 0 ? res * sentido : a - b;   // empate: mantém a ordem de data
    });

    relsolVisiveis = lista;

    var linhas = '';
    $.each(lista, function(n, i) {
        var s = relsolLista[i];
        var urgencia = relsolTextoColuna(s, 'urgencia');
        var classeUrg = RELSOL_URGENCIAS[s.urgencia] || 'relsol-urg-outro';

        linhas += '<tr>' +
            '<td class="relsol-col-data">' + relsolDataBR(s.data) + '</td>' +
            (RELSOL_COLUNAS.length > RELSOL_COLUNAS_BASE.length ? '<td class="relsol-col-fazenda">' + relsolEscapar(s.fazenda_nome) + '</td>' : '') +
            '<td class="relsol-col-descricao">' + (s.descricao ? relsolEscapar(s.descricao) : '<span class="relsol-sem-texto">Sem descrição</span>') + '</td>' +
            '<td>' + relsolEscapar(s.quantidade) + '</td>' +
            '<td class="relsol-col-urgencia">' +
                (urgencia ? '<span class="relsol-urg ' + classeUrg + '"></span>' + relsolEscapar(urgencia) : '') +
            '</td>' +
            '<td class="relsol-col-trello">' + relsolCelulaTrello(s, i) + '</td>' +
            '<td class="relsol-col-situacao">' + relsolCelulaSituacao(s) + '</td>' +
        '</tr>';
    });

    if (!lista.length) {
        linhas = '<tr><td colspan="' + RELSOL_COLUNAS.length + '" class="relsol-sem-resultado">Nenhum registro encontrado para a busca</td></tr>';
    }

    $('#relsol_linhas').html(linhas);

    var total = relsolLista.length;
    var texto = total + (total == 1 ? ' solicitação' : ' solicitações');
    if (termos.length || escondidas) {
        texto = lista.length + ' de ' + texto;
    }
    $('#relsol_total').text(texto);

    $('#relsol_so_abertas').attr('aria-pressed', relsolSoAbertas ? 'true' : 'false')
        .toggleClass('active', relsolSoAbertas)
        .find('i').attr('class', relsolSoAbertas ? 'fas fa-check-square' : 'far fa-square');

    // setinhas da coluna ordenada
    $('.relsol-tabela th.relsol-ordenar').removeClass('relsol-ordem-sobe relsol-ordem-desce')
        .eq(relsolOrdem.coluna).addClass(relsolOrdem.sobe ? 'relsol-ordem-sobe' : 'relsol-ordem-desce');

    // tooltip do lápis "Trocar o link" (padrão Bootstrap)
    $('#relsol_dados [data-toggle="tooltip"]').tooltip();
}

function relsolSemAcento(texto) {
    return String(texto == null ? '' : texto).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
}

// Clicar no título ordena; clicar de novo inverte. Data começa da mais recente; as outras, crescente.
$(document).on('click', '.relsol-tabela th.relsol-ordenar', function() {
    var coluna = +$(this).data('coluna');

    if (relsolOrdem.coluna === coluna) {
        relsolOrdem.sobe = !relsolOrdem.sobe;
    }
    else {
        relsolOrdem = { coluna: coluna, sobe: RELSOL_COLUNAS[coluna].tipo !== 'data' };
    }

    relsolDesenharLinhas();
    $('.relsol-tabela-area').scrollTop(0);
});

$(document).on('input', '#relsol_busca', function() {
    relsolBusca = this.value;
    relsolDesenharLinhas();
});

// Excel: exporta a tabela como está na tela (busca e ordem aplicadas) por rel_tabela_tela_excel.php
function relsolExcel() {
    if (!relsolFazendas().length || !relsolVisiveis.length) {
        alert('Não há solicitações na tela para gerar o Excel.');
        return;
    }

    var linhas = $.map(relsolVisiveis, function(i) {
        var s = relsolLista[i];
        return [$.map(RELSOL_COLUNAS, function(c) { return [relsolTextoColuna(s, c.campo)]; })];
    });

    var filtro = 'Fazenda: ' + $.map(relsolFazendas(), relsolNomeFazenda).join(', ') +
                 ' -> Período: ' + $('#relsol_periodo_titulo').text() +
                 ($.trim(relsolBusca) ? ' -> Busca: ' + $.trim(relsolBusca) : '');

    relTabelaTelaExcel({
        arquivo: 'solicitacoes',
        titulo: 'Solicitações',
        filtro: filtro,
        colunas: $.map(RELSOL_COLUNAS, function(c) {
            return { titulo: c.titulo, tipo: c.tipo === 'data' ? 'data' : (c.campo === 'trello' ? 'link' : 'texto') };
        }),
        linhas: linhas
    });
}

$(document).on('click', '#relsol_excel', relsolExcel);

// Envia os dados da tabela para rel_tabela_tela_excel.php num form escondido (o navegador baixa o .xlsx)
function relTabelaTelaExcel(dados) {
    var $form = $('<form method="post" action="rel_tabela_tela_excel.php" style="display: none;"></form>');
    $('<input type="hidden" name="dados">').val(JSON.stringify(dados)).appendTo($form);
    $form.appendTo('body').trigger('submit').remove();
}

// Fazendas marcadas (tbl_pessoa_id)
function relsolFazendas() {
    return $('.relsol-fazenda-check:checked').map(function() { return this.value; }).get();
}

// Nome da fazenda pelo código (texto da lista de fazendas)
function relsolNomeFazenda(id) {
    var $item = $('.relsol-fazenda-check').filter(function() { return +this.value === +id; }).closest('.relsol-fazenda-item');
    return $.trim($item.text());
}

// Mais de uma fazenda marcada: a tabela ganha a coluna Fazenda
function relsolVariasFazendas() {
    return relsolFazendas().length > 1;
}

// Põe o nome da fazenda em cada linha (coluna Fazenda, busca e Excel)
function relsolCompletarFazenda(lista) {
    var nomes = {};
    $.each(lista, function(i, r) {
        if (!(r.fazenda in nomes)) {
            nomes[r.fazenda] = relsolNomeFazenda(r.fazenda);
        }
        r.fazenda_nome = nomes[r.fazenda];
    });
    return lista;
}

// Texto do botão: nenhuma, uma (com a bolinha da cor), todas ou "N fazendas"; e o "Todas as fazendas" da lista
function relsolAtualizarBotaoFazenda() {
    var $marcadas = $('.relsol-fazenda-check:checked');
    var total = $('.relsol-fazenda-check').length;
    var $botao = $('#relsol_fazenda_botao');
    var $dot = $botao.find('.relsol-fazenda-dot');

    $('#relsol_fazenda_todas').prop('checked', total > 0 && $marcadas.length == total);

    if ($marcadas.length == 1) {
        var $item = $marcadas.closest('.relsol-fazenda-item');
        $botao.find('.relsol-fazenda-nome').text($.trim($item.text()));
        $dot.css('background', $item.find('.relsol-fazenda-dot').css('background-color')).show();
        return;
    }

    $dot.hide();
    if ($marcadas.length == 0) {
        $botao.find('.relsol-fazenda-nome').text('Selecione a Fazenda');
    }
    else if ($marcadas.length == total) {
        $botao.find('.relsol-fazenda-nome').text('Todas as fazendas');
    }
    else {
        $botao.find('.relsol-fazenda-nome').text($marcadas.length + ' fazendas');
    }
}
