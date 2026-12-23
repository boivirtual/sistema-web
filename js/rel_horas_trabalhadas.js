// Horas Trabalhadas
// Filtros iguais aos das telas Solicitações e Saúde Animal: Fazenda (lista de seleção única, com as bolinhas
// da Agenda) + período (Diário / Semanal / Mensal) com navegação igual à Agenda, Voltar e Excel.
// Dados: presença da equipe do resumo diário (ler_rel_horas_trabalhadas.php), com busca, ordenação e Excel.

var relhorPeriodo = 'M';          // D = Diário, S = Semanal, M = Mensal (padrão desta tela: mês atual)
var relhorDataBase = relhorHoje();

var RELHOR_MESES = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho',
                    'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
var RELHOR_MESES_ABREV = ['jan.', 'fev.', 'mar.', 'abr.', 'mai.', 'jun.',
                          'jul.', 'ago.', 'set.', 'out.', 'nov.', 'dez.'];

$(document).ready(function() {

    relhorAtualizarTitulo();

    // fazendas já marcadas ao abrir (nesta tela: nenhuma)
    relhorAtualizarBotaoFazenda();
    if (relhorFazendas().length) {
        relhorCarregarDados();
    }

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

    // Obs do Mês (Resumo Mensal): Enter grava (sai da célula), Esc desfaz o que foi digitado
    $(document).on('focus', '.relhor-obs-mes', function() {
        // "original" = o texto gravado no banco; depois de um erro continua o antigo, então sair da célula tenta de novo
        if ($(this).data('original') === undefined) {
            $(this).data('original', relhorObsLimpa(this.value));
        }
        $(this).siblings('.relhor-obs-estado').not('.relhor-obs-gravando').tooltip('destroy')
            .removeClass('relhor-obs-erro relhor-obs-salvo').empty();
    });
    $(document).on('input', '.relhor-obs-mes', function() {
        relhorAjustarObs(this);
    });
    $(document).on('keydown', '.relhor-obs-mes', function(e) {
        if (e.which == 13) {
            e.preventDefault();
            this.blur();
        } else if (e.which == 27) {
            e.stopPropagation();
            this.value = $(this).data('original') || '';
            relhorAjustarObs(this);
            this.blur();
        }
    });
    $(document).on('blur', '.relhor-obs-mes', function() {
        relhorGravarObs(this);
    });

    $(document).on('keydown', function(e) {
        if (e.which == 27) {
            $('#relhor_fazenda_seletor').removeClass('relhor-fazenda-aberta');
        }
    });

    // Fazendas (várias): a lista fica aberta para marcar mais de uma; cada troca refaz a consulta
    $(document).on('change', '.relhor-fazenda-check', function() {
        relhorAtualizarBotaoFazenda();
        relhorAtualizar();
    });

    $(document).on('change', '#relhor_fazenda_todas', function() {
        $('.relhor-fazenda-check').prop('checked', this.checked);
        relhorAtualizarBotaoFazenda();
        relhorAtualizar();
    });

    $(document).on('click', '#relhor_anterior', function() {
        relhorNavegar(-1);
    });

    $(document).on('click', '#relhor_proximo', function() {
        relhorNavegar(1);
    });

    $(document).on('click', '.relhor-view-btn', function() {
        // Resumo Mensal marcado: Diário e Semanal ficam travados (só Mensal)
        if ($(this).prop('disabled')) {
            return;
        }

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

// Colunas da tabela, na ordem da tela. tipo da ordenação: data (AAAA-MM-DD), numero ou texto (ordem natural).
// campoOrdem: campo usado para ordenar quando não é o próprio texto (dia da semana: Domingo..Sábado, não alfabético)
var RELHOR_COLUNAS_DIA = [
    { campo: 'data',        titulo: 'Data',                tipo: 'data',   classe: 'relhor-col-data' },
    { campo: 'funcionario', titulo: 'Nome do Funcionário', tipo: 'texto' },
    { campo: 'dia_semana',  titulo: 'Dia da Semana',       tipo: 'numero', campoOrdem: 'dia_semana_num' },
    { campo: 'presenca',    titulo: 'Presença',            tipo: 'texto' },
    { campo: 'horas',       titulo: 'Horas',               tipo: 'numero', classe: 'relhor-col-num' },
    { campo: 'observacoes', titulo: 'Observações Gerais',  tipo: 'texto',  classe: 'relhor-col-obs' }
];

// Resumo Mensal (botão marcado): uma linha por funcionário com os totais do mês.
// Total de Dias Esperados vem de Parâmetros > Dias Esperados de Trabalho (em branco se o mês não estiver cadastrado).
// Obs do Mês é digitada direto na célula e gravada ao sair dela (tbl_horas_obs_mes, gravar_rel_horas_obs_mes.php).
var RELHOR_COLUNAS_RESUMO = [
    { campo: 'funcionario',    titulo: 'Nome do Funcionário',    tipo: 'texto' },
    { campo: 'total_horas',    titulo: 'Total de Horas',         tipo: 'numero', classe: 'relhor-col-num' },
    { campo: 'total_dias',     titulo: 'Total de Dias',          tipo: 'numero', classe: 'relhor-col-num' },
    { campo: 'dias_esperados', titulo: 'Total de Dias Esperados', tipo: 'numero', classe: 'relhor-col-num' },
    { campo: 'obs_mes',        titulo: 'Obs do Mês',             tipo: 'texto',  classe: 'relhor-col-obs' }
];

var RELHOR_COLUNA_FAZENDA = { campo: 'fazenda_nome', titulo: 'Fazenda', tipo: 'texto', classe: 'relhor-col-fazenda' };
var RELHOR_COLUNAS = RELHOR_COLUNAS_DIA;   // colunas da tabela que está na tela (dia a dia ou resumo)

var relhorObsMes = {};           // Obs do Mês gravadas do mês consultado, por chave de funcionário (relhorChaveFuncionario)
var relhorObsGravadas = {};      // gravadas nesta tela: 'AAAA-M|chave' -> texto (vale mesmo se a consulta chegar antes da gravação)
var relhorPeriodoObs = null;     // { ano, mes } do mês consultado (null = período de mais de um mês)
var relhorDiasEsperados = null;   // dias esperados do mês consultado (null = não cadastrado)
var relhorDados = [];       // presenças do período como vieram do servidor (data mais recente primeiro)
var relhorLista = [];       // linhas da tabela na tela: as presenças ou o resumo por funcionário

// ordem de cada tabela (a escolhida numa continua valendo ao voltar para ela)
var relhorOrdemDia = { coluna: 0, sobe: false, comFazenda: false };      // padrão: Data, da mais recente para a mais antiga
var relhorOrdemResumo = { coluna: 0, sobe: true, comFazenda: false };    // padrão: Nome do Funcionário, A → Z
var relhorOrdem = relhorOrdemDia;
var relhorBusca = '';

var relhorComparaTexto = (window.Intl && Intl.Collator)
    ? new Intl.Collator('pt-BR', { numeric: true, sensitivity: 'base' }).compare
    : function(a, b) { return a < b ? -1 : (a > b ? 1 : 0); };

// Área de dados: a cada troca de filtro consulta a presença da equipe no resumo diário do período
function relhorCarregarDados() {
    relhorVisiveis = [];
    var fazendas = relhorFazendas();

    if (relhorRequisicao) {
        relhorRequisicao.abort();
        relhorRequisicao = null;
    }

    $('.tooltip').remove();

    if (!fazendas.length) {
        $('#relhor_dados').html('<div class="relhor-mensagem-vazia">Selecione uma Fazenda</div>');
        return;
    }

    $('#relhor_dados').html('<p class="text-center" style="padding: 20px;"><i class="fas fa-spinner fa-spin"></i> Consultando...</p>');

    var intervalo = relhorIntervalo();

    var periodoPedido = (intervalo.inicio.getFullYear() == intervalo.fim.getFullYear() && intervalo.inicio.getMonth() == intervalo.fim.getMonth())
        ? { ano: intervalo.inicio.getFullYear(), mes: intervalo.inicio.getMonth() + 1 }
        : null;

    relhorRequisicao = $.post('ler_rel_horas_trabalhadas.php', {
        fazendas: fazendas.join(','),
        inicio: relhorDataISO(intervalo.inicio),
        fim: relhorDataISO(intervalo.fim)
    }, function(retorno) {
        relhorRequisicao = null;

        if (!retorno || !retorno.ok) {
            $('#relhor_dados').html('<div class="relhor-mensagem-vazia">' +
                relhorEscapar(retorno && retorno.erro ? retorno.erro : 'Não foi possível consultar.') + '</div>');
            return;
        }

        relhorDiasEsperados = (retorno.dias_esperados === null || retorno.dias_esperados === undefined) ? null : +retorno.dias_esperados;

        relhorPeriodoObs = periodoPedido;
        relhorObsMes = {};
        $.each(retorno.obs_mes || [], function(i, o) {
            relhorObsMes[relhorChaveFuncionario(o)] = o.texto;
        });
        if (periodoPedido) {
            // o que foi gravado nesta tela vale mais do que a consulta (ela pode ter saído antes da gravação terminar)
            var prefixo = periodoPedido.ano + '-' + periodoPedido.mes + '|';
            $.each(relhorObsGravadas, function(k, texto) {
                if (k.indexOf(prefixo) === 0) {
                    relhorObsMes[k.substr(prefixo.length)] = texto;
                }
            });
        }
        relhorMontarTabela(retorno.horas || []);
    }, 'json').fail(function(xhr, status) {
        if (status === 'abort') {
            return;
        }
        relhorRequisicao = null;
        $('#relhor_dados').html('<div class="relhor-mensagem-vazia">Não foi possível consultar. Tente de novo.</div>');
    });
}

function relhorDataBR(iso) {
    var p = String(iso || '').split('-');
    return p.length == 3 ? p[2] + '/' + p[1] + '/' + p[0] : relhorEscapar(iso);
}

// Monta a estrutura (total, busca e cabeçalho); as linhas vêm de relhorDesenharLinhas
function relhorMontarTabela(lista) {
    relhorDados = relhorCompletarFazenda(lista);
    relhorMontarVisao();
}

// Chave do funcionário numa fazenda: pelo id do JSON da equipe; sem id, pelo nome
function relhorChaveFuncionario(r) {
    return 'f' + (+r.fazenda) + (+r.funcionario_id ? 'id' + (+r.funcionario_id) : 'nome' + r.funcionario);
}

// Agrupa as presenças do mês por funcionário (Resumo Mensal).
// Total de Dias: dias com presença Integral ou Meio Período (Falta e Folga Combinada não contam).
function relhorResumir(dados) {
    var porFuncionario = {};
    var resumo = [];

    $.each(dados, function(i, r) {
        var chave = relhorChaveFuncionario(r);
        var item = porFuncionario[chave];

        if (!item) {
            item = porFuncionario[chave] = {
                fazenda_nome: r.fazenda_nome,
                funcionario: r.funcionario,
                total_horas: 0,
                total_dias: 0,
                dias_esperados: relhorDiasEsperados === null ? '' : relhorDiasEsperados,
                obs_mes: relhorObsMes[chave] || '',
                // para gravar a Obs do Mês digitada na célula
                fazenda: r.fazenda,
                funcionario_id: r.funcionario_id,
                chave: chave
            };
            resumo.push(item);
        }

        item.total_horas += (+r.horas || 0);
        if (+r.horas > 0) {
            item.total_dias++;
        }
    });

    return resumo;
}

// Desenha a tabela do modo atual: dia a dia ou Resumo Mensal (botão marcado)
function relhorMontarVisao() {
    var resumo = relhorResumoMensal;

    var colunas = resumo ? RELHOR_COLUNAS_RESUMO : RELHOR_COLUNAS_DIA;
    var ordem = resumo ? relhorOrdemResumo : relhorOrdemDia;

    // coluna Fazenda só com mais de uma fazenda marcada (no dia a dia depois da Data; no resumo, primeira coluna).
    // Ao entrar ou sair a coluna, a ordem da tabela volta ao padrão dela.
    var varias = relhorVariasFazendas();
    if (varias) {
        colunas = resumo ? [RELHOR_COLUNA_FAZENDA].concat(colunas) : [colunas[0], RELHOR_COLUNA_FAZENDA].concat(colunas.slice(1));
    }
    if (ordem.comFazenda !== varias) {
        ordem.coluna = resumo ? (varias ? 1 : 0) : 0;
        ordem.sobe = resumo;
        ordem.comFazenda = varias;
    }

    RELHOR_COLUNAS = colunas;
    relhorOrdem = ordem;
    relhorLista = resumo ? relhorResumir(relhorDados) : relhorDados;
    relhorVisiveis = [];

    if (!relhorFazendas().length) {
        $('#relhor_dados').html('<div class="relhor-mensagem-vazia">Selecione uma Fazenda</div>');
        return;
    }

    if (!relhorLista.length) {
        $('#relhor_dados').html('<div class="relhor-mensagem-vazia">Nenhuma presença registrada no período</div>');
        return;
    }

    var titulos = '';
    $.each(RELHOR_COLUNAS, function(i, c) {
        titulos += '<th class="relhor-ordenar ' + (c.classe || '') + '" data-coluna="' + i + '">' + c.titulo + '</th>';
    });

    $('#relhor_dados').html(
        '<div class="relhor-topo-tabela">' +
            '<div class="relhor-total" id="relhor_total"></div>' +
            '<div class="relhor-busca">' +
                '<i class="fas fa-search"></i>' +
                '<input type="text" class="form-control input-sm" id="relhor_busca" autocomplete="off" placeholder="Buscar na tabela">' +
            '</div>' +
        '</div>' +
        '<div class="relhor-tabela-area">' +
            '<table class="table table-condensed relhor-tabela">' +
                '<thead><tr>' + titulos + '</tr></thead>' +
                '<tbody id="relhor_linhas"></tbody>' +
            '</table>' +
        '</div>'
    );

    // a busca digitada continua valendo ao trocar o período ou a fazenda
    $('#relhor_busca').val(relhorBusca);
    relhorDesenharLinhas();
}

// Valor da célula para ordenar (null = vazio, fica sempre no fim)
function relhorChave(r, coluna) {
    var c = RELHOR_COLUNAS[coluna];
    var campo = c.campoOrdem || c.campo;
    var v = $.trim(String(r[campo] == null ? '' : r[campo]));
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
function relhorDesenharLinhas() {
    var termos = relhorSemAcento(relhorBusca).split(/\s+/).filter(function(t) { return t !== ''; });

    // busca: todas as palavras digitadas precisam aparecer em alguma coluna da linha (sem diferenciar acento)
    var lista = [];
    $.each(relhorLista, function(i, r) {
        if (termos.length) {
            var texto = relhorSemAcento($.map(RELHOR_COLUNAS, function(c) {
                return c.campo === 'data' ? relhorDataBR(r.data) : r[c.campo];
            }).join(' '));
            for (var t = 0; t < termos.length; t++) {
                if (texto.indexOf(termos[t]) < 0) {
                    return;
                }
            }
        }
        lista.push({ r: r, pos: i });
    });

    if (relhorOrdem) {
        var col = relhorOrdem.coluna;
        var sentido = relhorOrdem.sobe ? 1 : -1;
        var tipo = RELHOR_COLUNAS[col].tipo;

        lista.sort(function(a, b) {
            var ka = relhorChave(a.r, col);
            var kb = relhorChave(b.r, col);
            if (ka === null || kb === null) {
                if (ka === kb) {
                    return a.pos - b.pos;
                }
                return ka === null ? 1 : -1;
            }
            var res = (tipo === 'texto') ? relhorComparaTexto(ka, kb) : (ka < kb ? -1 : (ka > kb ? 1 : 0));
            return res !== 0 ? res * sentido : a.pos - b.pos;   // empate: mantém a ordem de data
        });
    }

    relhorVisiveis = $.map(lista, function(item) { return item.r; });

    var linhas = '';
    $.each(lista, function(i, item) {
        var r = item.r;
        linhas += '<tr>';
        $.each(RELHOR_COLUNAS, function(j, c) {
            if (c.campo === 'obs_mes' && relhorPeriodoObs) {
                // Obs do Mês: digitada direto na célula, grava ao sair dela (relhorGravarObs)
                linhas += '<td class="relhor-col-obs relhor-obs-celula">'
                        +   '<textarea class="relhor-obs-mes" rows="1" maxlength="500" data-pos="' + i + '"'
                        +   ' placeholder="Digite aqui" aria-label="Obs do Mês de ' + relhorEscapar(r.funcionario) + '">'
                        +   relhorEscapar(r.obs_mes) + '</textarea>'
                        +   '<span class="relhor-obs-estado"></span>'
                        + '</td>';
                return;
            }
            var valor = (c.campo === 'data') ? relhorDataBR(r.data) : relhorEscapar(r[c.campo]);
            linhas += '<td class="' + (c.classe || '') + '">' + valor + '</td>';
        });
        linhas += '</tr>';
    });

    if (!lista.length) {
        linhas = '<tr><td colspan="' + RELHOR_COLUNAS.length + '" class="relhor-sem-resultado">Nenhum registro encontrado para a busca</td></tr>';
    }

    $('#relhor_linhas').html(linhas);
    $('#relhor_linhas .relhor-obs-mes').each(function() { relhorAjustarObs(this); });

    var total = relhorLista.length;
    var texto = relhorResumoMensal
        ? total + (total == 1 ? ' funcionário' : ' funcionários')
        : total + (total == 1 ? ' registro' : ' registros');
    if (termos.length) {
        texto = lista.length + ' de ' + texto;
    }
    // soma das horas das linhas mostradas (respeita a busca)
    var somaHoras = 0;
    $.each(lista, function(i, item) { somaHoras += (+(relhorResumoMensal ? item.r.total_horas : item.r.horas) || 0); });
    texto += ' · ' + somaHoras + (somaHoras == 1 ? ' hora' : ' horas');

    $('#relhor_total').text(texto);

    // setinhas da coluna ordenada
    $('.relhor-tabela th.relhor-ordenar').removeClass('relhor-ordem-sobe relhor-ordem-desce');
    if (relhorOrdem) {
        $('.relhor-tabela th.relhor-ordenar').eq(relhorOrdem.coluna)
            .addClass(relhorOrdem.sobe ? 'relhor-ordem-sobe' : 'relhor-ordem-desce');
    }
}

function relhorSemAcento(texto) {
    return String(texto == null ? '' : texto).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
}

// Clicar no título ordena; clicar de novo inverte. Data começa da mais recente; as outras, crescente.
$(document).on('click', '.relhor-tabela th.relhor-ordenar', function() {
    var coluna = +$(this).data('coluna');

    if (relhorOrdem.coluna === coluna) {
        relhorOrdem.sobe = !relhorOrdem.sobe;
    }
    else {
        relhorOrdem.coluna = coluna;
        relhorOrdem.sobe = RELHOR_COLUNAS[coluna].tipo !== 'data';
    }

    relhorDesenharLinhas();
    $('.relhor-tabela-area').scrollTop(0);
});

$(document).on('input', '#relhor_busca', function() {
    relhorBusca = this.value;
    relhorDesenharLinhas();
});

// Excel: exporta a tabela como está na tela (busca e ordem aplicadas) por rel_tabela_tela_excel.php
var relhorVisiveis = [];   // presenças na ordem mostrada (preenchido em relhorDesenharLinhas)

function relhorExcel() {
    if (!relhorFazendas().length || !relhorVisiveis.length) {
        alert('Não há registros na tela para gerar o Excel.');
        return;
    }

    var linhas = $.map(relhorVisiveis, function(r) {
        return [$.map(RELHOR_COLUNAS, function(c) {
            return [c.campo === 'data' ? relhorDataBR(r.data) : (r[c.campo] == null ? '' : String(r[c.campo]))];
        })];
    });

    var filtro = 'Fazenda: ' + $.map(relhorFazendas(), relhorNomeFazenda).join(', ') +
                 ' -> Período: ' + $('#relhor_periodo_titulo').text() +
                 ($.trim(relhorBusca) ? ' -> Busca: ' + $.trim(relhorBusca) : '');

    relTabelaTelaExcel({
        arquivo: relhorResumoMensal ? 'horas_trabalhadas_resumo_mensal' : 'horas_trabalhadas',
        titulo: relhorResumoMensal ? 'Horas Trabalhadas - Resumo Mensal' : 'Horas Trabalhadas',
        filtro: filtro,
        colunas: $.map(RELHOR_COLUNAS, function(c) { return { titulo: c.titulo, tipo: c.campoOrdem ? 'texto' : c.tipo }; }),
        linhas: linhas
    });
}

$(document).on('click', '#relhor_excel', relhorExcel);

// Envia os dados da tabela para rel_tabela_tela_excel.php num form escondido (o navegador baixa o .xlsx)
function relTabelaTelaExcel(dados) {
    var $form = $('<form method="post" action="rel_tabela_tela_excel.php" style="display: none;"></form>');
    $('<input type="hidden" name="dados">').val(JSON.stringify(dados)).appendTo($form);
    $form.appendTo('body').trigger('submit').remove();
}

// Resumo Mensal: botão de marcar/desmarcar ao lado do Diário/Semanal/Mensal (só nesta tela).
// Marcado: o período fica fixo em Mensal (Diário e Semanal travados); desmarcado: libera Diário e Semanal.
// A tabela troca na hora: marcado mostra o resumo por funcionário, desmarcado volta para o dia a dia.
var relhorResumoMensal = false;

$(document).on('click', '#relhor_resumo_mensal', function() {
    relhorResumoMensal = !relhorResumoMensal;

    $(this).toggleClass('active', relhorResumoMensal)
        .attr('aria-pressed', relhorResumoMensal ? 'true' : 'false')
        .find('i').attr('class', relhorResumoMensal ? 'fas fa-check-square' : 'far fa-square');

    $('.relhor-view-btn[data-periodo="D"], .relhor-view-btn[data-periodo="S"]').prop('disabled', relhorResumoMensal);

    // marcou estando no Diário ou Semanal: passa para o Mensal (mês da data que estava na tela); a consulta
    // do mês já monta o resumo. Já no Mensal: só troca a tabela com os dados que estão carregados.
    if (relhorResumoMensal && relhorPeriodo != 'M') {
        $('.relhor-view-btn[data-periodo="M"]').trigger('click');
    }
    else if (!relhorRequisicao) {
        relhorMontarVisao();
        $('.relhor-tabela-area').scrollTop(0);
    }
});

// Fazendas marcadas (tbl_pessoa_id)
function relhorFazendas() {
    return $('.relhor-fazenda-check:checked').map(function() { return this.value; }).get();
}

// Nome da fazenda pelo código (texto da lista de fazendas)
function relhorNomeFazenda(id) {
    var $item = $('.relhor-fazenda-check').filter(function() { return +this.value === +id; }).closest('.relhor-fazenda-item');
    return $.trim($item.text());
}

// Mais de uma fazenda marcada: a tabela ganha a coluna Fazenda
function relhorVariasFazendas() {
    return relhorFazendas().length > 1;
}

// Põe o nome da fazenda em cada linha (coluna Fazenda, busca e Excel)
function relhorCompletarFazenda(lista) {
    var nomes = {};
    $.each(lista, function(i, r) {
        if (!(r.fazenda in nomes)) {
            nomes[r.fazenda] = relhorNomeFazenda(r.fazenda);
        }
        r.fazenda_nome = nomes[r.fazenda];
    });
    return lista;
}

// Texto do botão: nenhuma, uma (com a bolinha da cor), todas ou "N fazendas"; e o "Todas as fazendas" da lista
function relhorAtualizarBotaoFazenda() {
    var $marcadas = $('.relhor-fazenda-check:checked');
    var total = $('.relhor-fazenda-check').length;
    var $botao = $('#relhor_fazenda_botao');
    var $dot = $botao.find('.relhor-fazenda-dot');

    $('#relhor_fazenda_todas').prop('checked', total > 0 && $marcadas.length == total);

    if ($marcadas.length == 1) {
        var $item = $marcadas.closest('.relhor-fazenda-item');
        $botao.find('.relhor-fazenda-nome').text($.trim($item.text()));
        $dot.css('background', $item.find('.relhor-fazenda-dot').css('background-color')).show();
        return;
    }

    $dot.hide();
    if ($marcadas.length == 0) {
        $botao.find('.relhor-fazenda-nome').text('Selecione a Fazenda');
    }
    else if ($marcadas.length == total) {
        $botao.find('.relhor-fazenda-nome').text('Todas as fazendas');
    }
    else {
        $botao.find('.relhor-fazenda-nome').text($marcadas.length + ' fazendas');
    }
}

// ===== Obs do Mês (Resumo Mensal): digitada na célula, gravada ao sair dela =====

// Texto como é gravado: sem espaços sobrando e numa linha só
function relhorObsLimpa(texto) {
    return $.trim(String(texto || '').replace(/\s+/g, ' '));
}

// Altura da caixa acompanha o texto (sem barra de rolagem)
function relhorAjustarObs(campo) {
    campo.style.height = 'auto';
    campo.style.height = campo.scrollHeight + 'px';
}

function relhorGravarObs(campo) {
    var $campo = $(campo);
    var texto = relhorObsLimpa(campo.value);
    var original = $campo.data('original');
    var item = relhorVisiveis[+$campo.data('pos')];
    var periodo = relhorPeriodoObs;

    if (!item || !periodo || original === undefined || texto === original) {
        return;
    }

    var $estado = $campo.siblings('.relhor-obs-estado');
    $estado.tooltip('destroy').removeClass('relhor-obs-erro relhor-obs-salvo')
        .addClass('relhor-obs-gravando').html('<i class="fas fa-spinner fa-spin"></i>');

    $.post('gravar_rel_horas_obs_mes.php', {
        fazenda: item.fazenda,
        funcionario_id: item.funcionario_id || 0,
        funcionario: item.funcionario,
        ano: periodo.ano,
        mes: periodo.mes,
        texto: texto
    }, function(retorno) {
        $estado.removeClass('relhor-obs-gravando');

        if (!retorno || !retorno.ok) {
            relhorObsErro($estado, retorno && retorno.erro ? retorno.erro : 'Não foi possível gravar.');
            return;
        }

        // vale para a linha (busca, ordem e Excel) e para as próximas consultas do mesmo mês
        item.obs_mes = retorno.texto;
        relhorObsGravadas[periodo.ano + '-' + periodo.mes + '|' + item.chave] = retorno.texto;
        if (relhorPeriodoObs && relhorPeriodoObs.ano == periodo.ano && relhorPeriodoObs.mes == periodo.mes) {
            relhorObsMes[item.chave] = retorno.texto;
        }
        $campo.data('original', retorno.texto);
        // o servidor pode ter limpado o texto (espaços repetidos, emoji): a célula mostra o que ficou gravado
        if (!$campo.is(':focus') && campo.value !== retorno.texto) {
            campo.value = retorno.texto;
            relhorAjustarObs(campo);
        }

        $estado.addClass('relhor-obs-salvo').html('<i class="fas fa-check"></i> Salvo');
        setTimeout(function() {
            if ($estado.hasClass('relhor-obs-salvo')) {
                $estado.removeClass('relhor-obs-salvo').empty();
            }
        }, 2500);
    }, 'json').fail(function() {
        $estado.removeClass('relhor-obs-gravando');
        relhorObsErro($estado, 'Não foi possível gravar. Verifique a conexão e clique na célula para tentar de novo.');
    });
}

// Erro na gravação: ícone vermelho com o motivo no tooltip; o texto digitado continua na célula
function relhorObsErro($estado, mensagem) {
    $estado.addClass('relhor-obs-erro').html('<i class="fas fa-exclamation-circle"></i> Não salvo')
        .attr('data-original-title', mensagem)
        .tooltip({ container: 'body', placement: 'left', title: mensagem });
}
