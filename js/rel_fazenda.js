// Relatórios da Fazenda
// Filtros: Fazenda (botão no topo que abre a lista de seleção única, com as bolinhas da Agenda) + período (Diário / Semanal / Mensal) com navegação igual à Agenda.

var relfazPeriodo = 'D';          // D = Diário, S = Semanal, M = Mensal
// Ao entrar, abre no dia anterior (o resumo do dia costuma ser lançado no app só no fim do dia ou no dia seguinte);
// se o dia atual já tiver registro na fazenda escolhida, abre no dia atual (ver relfazCarregarDados)
var relfazDataBase = relfazOntem();

// true enquanto o usuário não escolheu uma data (Hoje, setas ou calendário): a data segue a regra acima
var relfazDataAutomatica = true;

var RELFAZ_MESES = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho',
                    'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
var RELFAZ_MESES_ABREV = ['jan.', 'fev.', 'mar.', 'abr.', 'mai.', 'jun.',
                          'jul.', 'ago.', 'set.', 'out.', 'nov.', 'dez.'];

$(document).ready(function() {

    relfazAtualizarTitulo();

    // A tela abre com o menu recuado. O scripts.js reexibe o menu ao carregar e ao redimensionar;
    // enquanto estiver recuado, mantém escondido (senão as 3 barrinhas pediriam dois cliques).
    relfazManterMenuRecuado();
    $(window).on('load resize', relfazManterMenuRecuado);

    // Só os cards rolam: a altura da área acompanha o tamanho da tela (inclusive girar o celular e abrir o menu)
    relfazAjustarAltura();
    $(window).on('load resize orientationchange', function() {
        setTimeout(relfazAjustarAltura, 0);
    });
    $(document).on('click', '.toggle-nav', function() {
        setTimeout(relfazAjustarAltura, 0);
    });

    // Fazenda: o botão abre/fecha a lista; clicar fora ou Esc fecha
    $(document).on('click', '#relfaz_fazenda_botao', function() {
        $('#relfaz_fazenda_seletor').toggleClass('relfaz-fazenda-aberta');
    });

    $(document).on('click', function(e) {
        if (!$(e.target).closest('#relfaz_fazenda_seletor').length) {
            $('#relfaz_fazenda_seletor').removeClass('relfaz-fazenda-aberta');
        }
    });

    $(document).on('keydown', function(e) {
        if (e.which == 27) {
            $('#relfaz_fazenda_seletor').removeClass('relfaz-fazenda-aberta');
        }
    });

    $(document).on('click', '#relfaz_hoje', function() {
        relfazDataAutomatica = false;
        relfazDataBase = relfazHoje();
        relfazAtualizar();
    });

    $(document).on('click', '#relfaz_anterior', function() {
        relfazNavegar(-1);
    });

    $(document).on('click', '#relfaz_proximo', function() {
        relfazNavegar(1);
    });

    $(document).on('click', '.relfaz-view-btn', function() {
        $('.relfaz-view-btn').removeClass('active');
        $(this).addClass('active');

        relfazPeriodo = $(this).data('periodo');
        relfazAtualizar();
    });

    $(document).on('change', '.relfaz-fazenda-radio', function() {
        var $item = $(this).closest('.relfaz-fazenda-item');
        var $botao = $('#relfaz_fazenda_botao');

        $botao.find('.relfaz-fazenda-nome').text($.trim($item.text()));
        $botao.find('.relfaz-fazenda-dot').css('background', $item.find('.relfaz-fazenda-dot').css('background-color')).show();
        $('#relfaz_fazenda_seletor').removeClass('relfaz-fazenda-aberta');

        relfazAtualizar();
    });

    // Mudou pasto / Nutrição: a seta abre e fecha a lista do item
    $(document).on('click', '.relfaz-item-expansivel .relfaz-item-linha', function() {
        var $item = $(this).closest('.relfaz-item');
        $item.find('.relfaz-item-lista').stop(true, true).slideToggle(150);
        $item.toggleClass('relfaz-item-aberto');
        $item.find('.relfaz-item-olho').toggleClass('fa-eye fa-eye-slash');
    });

    // Semanal: o olho da linha "Outro · N serviços" abre/fecha a lista desses serviços
    $(document).on('click', '.relsem-outros', function() {
        var $card = $(this).closest('.relsem-servicos');
        $card.toggleClass('relsem-outros-aberto');
        $(this).find('.relsem-outros-olho').toggleClass('fa-eye fa-eye-slash');
    });

    // Semanal: gera o PDF só com o resumo (sem menu e cabeçalho do sistema)
    $(document).on('click', '#relfaz_imprimir', function() {
        relsemGerarPdf();
    });

    // Semanal: clicar num dia da semana abre o Diário daquele dia
    $(document).on('click', '.relsem-dia[data-data]', function() {
        var partes = String($(this).data('data')).split('-');
        relfazDataAutomatica = false;
        relfazDataBase = new Date(+partes[0], +partes[1] - 1, +partes[2]);
        relfazPeriodo = 'D';
        $('.relfaz-view-btn').removeClass('active');
        $('.relfaz-view-btn[data-periodo="D"]').addClass('active');
        relfazAtualizar();
    });

    // Diário: clique no ícone abre o seletor de data do navegador
    $(document).on('click', '#relfaz_calendario i', function() {
        var campo = document.getElementById('relfaz_data_dia');
        if (typeof campo.showPicker === 'function') {
            try { campo.showPicker(); return; } catch (e) {}
        }
        campo.focus();
        campo.click();
    });

    // Diário: data escolhida no calendário
    $(document).on('change', '#relfaz_data_dia', function() {
        var partes = (this.value || '').split('-');
        if (partes.length != 3) {
            return;
        }
        relfazDataAutomatica = false;
        relfazDataBase = new Date(+partes[0], +partes[1] - 1, +partes[2]);
        relfazAtualizar();
    });
});

function relfazManterMenuRecuado() {
    // setTimeout: roda depois do responsiveView do scripts.js, que é ligado aos mesmos eventos
    setTimeout(function() {
        if ($('#container').hasClass('sidebar-closed') && $(window).width() > 768) {
            $('#sidebar > ul').hide();
        }
    }, 0);
}

// Dá à área de dados o espaço que sobra na tela, para o topo, os filtros e o responsável ficarem parados e só
// os cards rolarem (normalmente quem rola é o #main-content inteiro). Sem espaço suficiente (celular deitado),
// a página volta a rolar inteira.
function relfazAjustarAltura() {
    var $area = $('#relfaz_dados');
    var $body = $('body').addClass('relfaz-fixo');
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
        $body.removeClass('relfaz-fixo');
        $area.css('height', '');
    }
}

function relfazOntem() {
    var d = relfazHoje();
    return new Date(d.getFullYear(), d.getMonth(), d.getDate() - 1);
}

function relfazHoje() {
    var d = new Date();
    return new Date(d.getFullYear(), d.getMonth(), d.getDate());
}

function relfazNavegar(sentido) {
    relfazDataAutomatica = false;
    var d = relfazDataBase;

    if (relfazPeriodo == 'D') {
        relfazDataBase = new Date(d.getFullYear(), d.getMonth(), d.getDate() + sentido);
    }
    else if (relfazPeriodo == 'S') {
        relfazDataBase = new Date(d.getFullYear(), d.getMonth(), d.getDate() + (7 * sentido));
    }
    else {
        relfazDataBase = new Date(d.getFullYear(), d.getMonth() + sentido, 1);
    }

    relfazAtualizar();
}

// Retorna { inicio: Date, fim: Date } do período exibido (semana começa no domingo, como na Agenda)
function relfazIntervalo() {
    var d = relfazDataBase;

    if (relfazPeriodo == 'D') {
        return { inicio: d, fim: d };
    }

    if (relfazPeriodo == 'S') {
        var inicio = new Date(d.getFullYear(), d.getMonth(), d.getDate() - d.getDay());
        var fim = new Date(inicio.getFullYear(), inicio.getMonth(), inicio.getDate() + 6);
        return { inicio: inicio, fim: fim };
    }

    return {
        inicio: new Date(d.getFullYear(), d.getMonth(), 1),
        fim: new Date(d.getFullYear(), d.getMonth() + 1, 0)
    };
}

// Data no formato AAAA-MM-DD (para enviar ao backend futuramente)
function relfazDataISO(d) {
    var mes = ('0' + (d.getMonth() + 1)).slice(-2);
    var dia = ('0' + d.getDate()).slice(-2);
    return d.getFullYear() + '-' + mes + '-' + dia;
}

function relfazAtualizarTitulo() {
    var intervalo = relfazIntervalo();
    var ini = intervalo.inicio;
    var fim = intervalo.fim;
    var titulo = '';

    if (relfazPeriodo == 'D') {
        titulo = ini.getDate() + ' de ' + RELFAZ_MESES[ini.getMonth()] + ' de ' + ini.getFullYear();
    }
    else if (relfazPeriodo == 'S') {
        if (ini.getFullYear() != fim.getFullYear()) {
            titulo = ini.getDate() + ' de ' + RELFAZ_MESES_ABREV[ini.getMonth()] + ' de ' + ini.getFullYear()
                   + ' – ' + fim.getDate() + ' de ' + RELFAZ_MESES_ABREV[fim.getMonth()] + ' de ' + fim.getFullYear();
        }
        else if (ini.getMonth() != fim.getMonth()) {
            titulo = ini.getDate() + ' de ' + RELFAZ_MESES_ABREV[ini.getMonth()]
                   + ' – ' + fim.getDate() + ' de ' + RELFAZ_MESES_ABREV[fim.getMonth()] + ' de ' + fim.getFullYear();
        }
        else {
            titulo = ini.getDate() + ' – ' + fim.getDate() + ' de ' + RELFAZ_MESES_ABREV[ini.getMonth()] + ' de ' + ini.getFullYear();
        }
    }
    else {
        titulo = RELFAZ_MESES[ini.getMonth()] + ' de ' + ini.getFullYear();
    }

    $('#relfaz_periodo_titulo').text(titulo);

    // Diário: calendário depois da data no lugar das setas; Semanal/Mensal: setas
    var diario = (relfazPeriodo == 'D');
    $('#relfaz_anterior, #relfaz_proximo').toggle(!diario);
    $('#relfaz_imprimir').toggle(relfazPeriodo == 'S');
    $('#relfaz_calendario').css('display', diario ? 'inline-block' : 'none');
    $('#relfaz_data_dia').val(relfazDataISO(relfazDataBase));

    relfazAjustarAltura();
}

function relfazAtualizar() {
    relfazAtualizarTitulo();
    relfazCarregarDados();
}

var relfazRequisicao = null; // consulta em andamento (cancelada se o filtro mudar)

function relfazEscapar(texto) {
    return $('<div>').text(texto == null ? '' : texto).html();
}

// Área de dados: a cada troca de filtro limpa tudo e consulta a tbl_resumo_diario do período.
function relfazCarregarDados() {
    var fazenda = $('.relfaz-fazenda-radio:checked').val();

    if (relfazRequisicao) {
        relfazRequisicao.abort();
        relfazRequisicao = null;
    }

    $('.tooltip').remove();
    $('#relfaz_dados').html('');
    $('#relfaz_dias_registro').text('');

    if (!fazenda) {
        $('#relfaz_dados').html('<div class="relfaz-mensagem-vazia">Selecione uma Fazenda</div>');
        return;
    }

    $('#relfaz_dados').html('<p class="text-center" style="padding: 20px;"><i class="fas fa-spinner fa-spin"></i> Consultando...</p>');

    // Diário sem data escolhida pelo usuário: primeiro vê se o dia atual já tem registro; se tiver, mostra o
    // dia atual, senão o dia anterior
    if (relfazDataAutomatica && relfazPeriodo == 'D') {
        var hoje = relfazHoje();

        relfazRequisicao = $.post('ler_rel_fazenda.php', {
            fazenda: fazenda,
            inicio: relfazDataISO(hoje),
            fim: relfazDataISO(hoje)
        }, function(retorno) {
            relfazRequisicao = null;

            if (retorno && retorno.ok && retorno.registros.length) {
                relfazDataBase = hoje;
                relfazAtualizarTitulo();
                relfazMontarDados(retorno, 'D');
            }
            else {
                relfazDataBase = relfazOntem();
                relfazAtualizarTitulo();
                relfazConsultarPeriodo(fazenda);
            }
        }, 'json').fail(function(xhr, status) {
            if (status === 'abort') {
                return;
            }
            relfazRequisicao = null;
            relfazDataBase = relfazOntem();
            relfazAtualizarTitulo();
            relfazConsultarPeriodo(fazenda);
        });
        return;
    }

    relfazConsultarPeriodo(fazenda);
}

// Consulta o período exibido no topo e monta a tela
function relfazConsultarPeriodo(fazenda) {
    var intervalo = relfazIntervalo();
    var periodo = relfazPeriodo;

    relfazRequisicao = $.post('ler_rel_fazenda.php', {
        fazenda: fazenda,
        inicio: relfazDataISO(intervalo.inicio),
        fim: relfazDataISO(intervalo.fim)
    }, function(retorno) {
        relfazRequisicao = null;

        if (!retorno || !retorno.ok) {
            $('#relfaz_dados').html('<div class="relfaz-mensagem-vazia">'
                + relfazEscapar(retorno && retorno.erro ? retorno.erro : 'Não foi possível consultar os dados.') + '</div>');
            return;
        }

        relfazMostrarDiasComRegistro(retorno, periodo, intervalo);
        relfazMontarDados(retorno, periodo);
    }, 'json').fail(function(xhr, status) {
        if (status === 'abort') {
            return;
        }
        relfazRequisicao = null;
        $('#relfaz_dados').html('<div class="relfaz-mensagem-vazia">Não foi possível consultar os dados.</div>');
    });
}

// Semanal/Mensal: "XX de XX dia(s) com registro" na frente do período (cada data conta uma vez só)
function relfazMostrarDiasComRegistro(retorno, periodo, intervalo) {
    if (periodo == 'D') {
        return;
    }

    var datas = {};
    $.each(retorno.registros, function(i, r) {
        datas[r.data] = true;
    });

    // Math.round: protege a conta da mudança de horário de verão
    var totalDias = Math.round((intervalo.fim - intervalo.inicio) / 86400000) + 1;

    $('#relfaz_dias_registro').text(Object.keys(datas).length + ' de ' + totalDias + ' dia(s) com registro');
}

function relfazMontarDados(retorno, periodo) {
    var html = '';

    // Diário (Resumo ou Folga): responsável pelo registro. A fazenda já aparece no botão do topo.
    if (periodo == 'D' && retorno.registros.length && retorno.registros[0].usuario) {
        html += '<h4 class="relfaz-responsavel">Responsável: ' + relfazEscapar(retorno.registros[0].usuario) + '</h4>';
    }

    if (!retorno.registros.length) {
        html += '<div class="relfaz-mensagem-vazia">Nenhum registro encontrado para este período.</div>';
    }
    // Diário com o dia lançado como Folga no app (tipo 'F'): só o aviso no centro
    else if (periodo == 'D' && retorno.registros[0].tipo == 'F') {
        html += '<div class="relfaz-mensagem-vazia">Dia de folga.</div>';
    }
    // Diário com Resumo: cards lado a lado
    else if (periodo == 'D') {
        html += relfazCardsDiario(retorno.registros[0], retorno);
    }
    // Semanal: resumo da semana (dias, números, o que pede atenção e cada área)
    else if (periodo == 'S') {
        html += '<div class="relfaz-rolagem">' + relsemMontar(retorno, relfazIntervalo()) + '</div>';
    }

    $('#relfaz_dados').html(html);
    $('#relfaz_dados [data-toggle="tooltip"]').tooltip({ container: 'body' });

    // O tooltip fica fora da área que rola: some ao rolar
    $('#relfaz_dados .relfaz-rolagem').on('scroll', function() {
        $('.tooltip').remove();
    });

    relfazAjustarAltura(); // o "dia(s) com registro" pode quebrar a linha dos filtros no celular
}

// Valor em destaque dentro do marcador (mm de chuva, quantidades, encontrado / esperado)
function relfazValor(texto) {
    return '<span class="relfaz-valor">' + texto + '</span>';
}

// Número no padrão brasileiro, sem casas decimais sobrando (12.5 -> "12,5"; 10 -> "10")
function relfazNumero(valor) {
    return Number(valor).toLocaleString('pt-BR', { maximumFractionDigits: 2 });
}

// Modelo B (igual ao desenho sugerido): ícone redondo colorido + texto + marcador à direita.
// Item sem atividade: ícone e texto apagados (cinza claro), sem marcador.
// cor: azul | roxo | verde | amarelo | vermelho | cinza
// lista (opcional): HTML exibido abaixo do item ao clicar na seta (pastos trocados, nutrição)
// lista (opcional) abre pelo ícone do olho; olho = { titulo: texto do tooltip, alerta: true deixa o olho vermelho }
function relfazItem(icone, cor, texto, badge, corBadge, detalhe, lista, olho) {
    olho = olho || {};
    var inativo = (cor == 'cinza');

    return '<li class="relfaz-item' + (inativo ? ' relfaz-item-inativo' : '') + (lista ? ' relfaz-item-expansivel' : '') + '">'
         +   '<div class="relfaz-item-linha">'
         +     '<span class="relfaz-item-icone relfaz-cor-' + cor + '"><i class="' + icone + '"></i></span>'
         +     '<span class="relfaz-item-texto">' + texto
         +       (lista ? ' <i class="fas fa-eye relfaz-item-olho' + (olho.alerta ? ' relfaz-item-olho-alerta' : '') + '"'
                 + (olho.titulo ? ' data-toggle="tooltip" data-placement="top" title="' + olho.titulo + '"' : '') + '></i>' : '')
         +       (detalhe ? '<span class="relfaz-item-detalhe">' + detalhe + '</span>' : '')
         +     '</span>'
         +     (badge ? '<span class="relfaz-badge relfaz-cor-' + (corBadge || cor) + '">' + badge + '</span>' : '')
         +   '</div>'
         +   (lista ? '<div class="relfaz-item-lista">' + lista + '</div>' : '')
         + '</li>';
}

// Pastos com troca de animais no dia (um por linha)
function relfazListaPastos(pastos) {
    if (!pastos || !pastos.length) {
        return '<span class="relfaz-lista-vazia">Nenhuma troca de pasto encontrada no sistema para este dia.</span>';
    }
    return '<ul class="relfaz-lista-pastos">'
         + $.map(pastos, function(nome) { return '<li>' + relfazEscapar(nome) + '</li>'; }).join('')
         + '</ul>';
}

// Nutrição do dia: Pasto | Produto | Quantidade (o pasto aparece só na 1ª linha do grupo, como no app)
function relfazListaNutricao(nutricoes) {
    if (!nutricoes || !nutricoes.length) {
        return '<span class="relfaz-lista-vazia">Nenhuma nutrição encontrada no sistema para este dia.</span>';
    }
    var linhas = '';
    var pastoAnterior = null;

    $.each(nutricoes, function(i, n) {
        linhas += '<tr' + (n.pasto !== pastoAnterior && i > 0 ? ' class="relfaz-nutricao-grupo"' : '') + '>'
               +   '<td>' + (n.pasto !== pastoAnterior ? relfazEscapar(n.pasto) : '') + '</td>'
               +   '<td>' + relfazEscapar(n.produto) + '</td>'
               +   '<td class="text-right">' + relfazNumero(n.quantidade) + (n.unidade ? ' ' + relfazEscapar(n.unidade) : '') + '</td>'
               + '</tr>';
        pastoAnterior = n.pasto;
    });

    return '<table class="relfaz-lista-nutricao">' + linhas + '</table>';
}

// Remédios aplicados no curral: Categoria - Qtde (brinco) | Tipo | Produto (qtde por cabeça e sintomas embaixo)
// A categoria aparece só na 1ª linha do grupo, como no app.
function relfazListaRemedios(remedios) {
    if (!remedios || !remedios.length) {
        return '<span class="relfaz-lista-vazia">Nenhum remédio informado no resumo.</span>';
    }
    var linhas = '';
    var grupoAnterior = null;

    $.each(remedios, function(i, m) {
        var grupo = m.categoria + '|' + m.qtde + '|' + m.brinco;
        var novo = (grupo !== grupoAnterior);
        var categoria = '';

        if (novo) {
            categoria = relfazEscapar(m.categoria) + (m.qtde !== null ? ' - ' + relfazNumero(m.qtde) : '')
                      + (m.brinco ? '<span class="relfaz-lista-sub">Brinco ' + relfazEscapar(m.brinco) + '</span>' : '');
        }

        linhas += '<tr' + (novo && i > 0 ? ' class="relfaz-nutricao-grupo"' : '') + '>'
               +   '<td>' + categoria + '</td>'
               +   '<td>' + relfazEscapar(m.tipo) + '</td>'
               +   '<td>' + relfazEscapar(m.produto)
               +     (m.dose ? '<span class="relfaz-lista-sub">Qtde/Cabeça: ' + relfazEscapar(m.dose)
                             + (m.unidade ? ' ' + relfazEscapar(m.unidade) : '') + '</span>' : '')
               +     (m.sintomas && m.sintomas.length
                        ? '<span class="relfaz-lista-sub">Sintomas: ' + $.map(m.sintomas, relfazEscapar).join(', ') + '</span>' : '')
               +   '</td>'
               + '</tr>';
        grupoAnterior = grupo;
    });

    return '<div class="relfaz-lista-rolagem"><table class="relfaz-lista-nutricao relfaz-lista-remedios">'
         + '<thead><tr><th>Categoria/Qtde</th><th>Tipo</th><th>Produto</th></tr></thead>'
         + '<tbody>' + linhas + '</tbody></table></div>';
}

// Card Atividades do curral (Seção 4 do Resumo no app)
function relfazItensCurral(r) {
    var marcadas = r.curral_atividades || [];

    function marcada(codigo) {
        return $.inArray(codigo, marcadas) >= 0 ? 'S' : 'N';
    }

    // Primeiro as atividades que tiveram registro; depois, separadas por um espaço, as que não tiveram (em cinza)
    var feitas = '';
    var naoFeitas = '';

    function incluir(feita, html) {
        if (feita) {
            feitas += html;
        }
        else {
            naoFeitas += html;
        }
    }

    incluir(r.pesados !== null && r.pesados > 0,
            relfazItemQuantidade('fas fa-weight', 'azul', 'Animais pesados', r.pesados));
    incluir(marcada('lotes') == 'S',
            relfazItemSimNao('fas fa-code-branch', 'azul', 'Separou os lotes', marcada('lotes')));
    incluir(marcada('remedio') == 'S',
            relfazItemSimNao('fas fa-syringe', 'verde', 'Aplicou remédio(s)', marcada('remedio'),
                             relfazListaRemedios(r.remedios), 'Ver remédios aplicados'));
    incluir(marcada('marcacao') == 'S',
            relfazItemSimNao('fas fa-tag', 'azul', 'Tatuagem ou marcação', marcada('marcacao')));
    incluir(marcada('desmama') == 'S',
            relfazItemSimNao('fas fa-child', 'verde', 'Desmama', marcada('desmama')));
    incluir(marcada('descorna') == 'S',
            relfazItemSimNao('fas fa-cut', 'amarelo', 'Descorna (mochação)', marcada('descorna')));

    if (marcada('nenhuma') == 'S') {
        feitas += relfazItem('fas fa-ban', 'amarelo', 'Nenhuma das atividades');
    }

    if (r.curral_outras) {
        feitas += relfazItem('fas fa-comment-alt', 'azul', 'Outras atividades ou observações', null, null,
                             '<span class="relfaz-detalhe-obs">' + relfazEscapar(r.curral_outras) + '</span>');
    }

    var itens = feitas;
    if (feitas && naoFeitas) {
        itens += '<li class="relfaz-separador-nao-feitas"></li>';
    }
    itens += naoFeitas;

    return itens;
}

// Tempo entre duas horas HH:MM, como "3h30", "8h" ou "45min"; término menor que o início = passou da meia-noite
function relfazDuracao(inicio, termino) {
    var a = inicio.split(':'), b = termino.split(':');
    var minutos = (+b[0] * 60 + +b[1]) - (+a[0] * 60 + +a[1]);

    if (isNaN(minutos)) {
        return null;
    }
    if (minutos < 0) {
        minutos += 24 * 60;
    }

    var h = Math.floor(minutos / 60), m = minutos % 60;
    if (!h) {
        return m + 'min';
    }
    return h + 'h' + (m ? ('0' + m).slice(-2) : '');
}

// Card Trator / Bomba d'água (Seção 9 do Resumo no app): total de horas em destaque (o tooltip mostra
// das HH:MM às HH:MM); faltando uma das horas, mostra só a que tem; sem horas, item apagado
function relfazItemHoras(icone, cor, texto, inicio, termino, detalhe) {
    if (!inicio && !termino) {
        return relfazItem(icone, 'cinza', texto);
    }

    var horario = relfazEscapar(inicio || '--:--') + ' às ' + relfazEscapar(termino || '--:--');
    var duracao = inicio && termino ? relfazDuracao(inicio, termino) : null;
    var badge = duracao
              ? '<span data-toggle="tooltip" data-placement="top" title="' + horario + '">' + relfazValor(duracao) + '</span>'
              : relfazValor(horario);

    return relfazItem(icone, cor, texto, badge, null, null) + (detalhe || '');
}

function relfazItensTrator(r) {
    // "Outros" vem com a descrição digitada no app
    var motivos = $.map(r.trator_motivos || [], function(m) {
        return relfazEscapar(m) + (m == 'Outros' && r.trator_outros ? ': ' + relfazEscapar(r.trator_outros) : '');
    });

    // Motivo logo abaixo das horas, alinhado à direita
    var motivo = motivos.length ? '<li class="relfaz-item-motivo">Motivo: ' + motivos.join(', ') + '</li>' : '';

    return relfazItemHoras('fas fa-tractor', 'verde', 'Uso do Trator', r.trator_inicio, r.trator_termino, motivo)
         + relfazItemHoras('fas fa-tint', 'azul', 'Bomba D\'Água', r.bomba_inicio, r.bomba_termino);
}

// Só os dois primeiros nomes do funcionário (com "da", "de" etc. no meio, vai até o nome seguinte:
// "José da Silva") — mesma regra do app (_doisNomes)
function relfazDoisNomes(nome) {
    var partes = $.trim(nome).split(/\s+/);

    if (partes.length <= 2) {
        return partes.join(' ');
    }
    var ligacao = $.inArray(partes[1].toLowerCase(), ['da', 'de', 'do', 'das', 'dos', 'e']) >= 0;
    return partes.slice(0, ligacao ? 3 : 2).join(' ');
}

// Card Equipe do dia (Seção 9 do Resumo no app): funcionário e presença; observações gerais só se houver
function relfazItensEquipe(r) {
    var cores = { 'Integral': 'verde', 'Meio Período': 'amarelo-vivo', 'Falta': 'vermelho', 'Folga Combinada': 'azul' };
    var itens = '';

    $.each(r.equipe || [], function(i, f) {
        // sem presença conhecida: item apagado
        itens += relfazItem('fas fa-user', cores[f.presenca] || 'cinza', relfazEscapar(relfazDoisNomes(f.nome)),
                            relfazEscapar(f.presenca));
    });

    if (!itens) {
        itens = relfazItem('fas fa-user', 'cinza', 'Nenhum funcionário informado');
    }

    if (r.obs_gerais) {
        itens += relfazItem('fas fa-comment-alt', 'azul', 'Observações gerais do dia', null, null,
                            '<span class="relfaz-detalhe-obs">' + relfazEscapar(r.obs_gerais) + '</span>');
    }

    return itens;
}

// Card Nutrição e misturas (Seção 5 do Resumo no app): gráfico de barras com o total de cada produto somando
// todas as misturas do dia. Com unidades diferentes (Kg, L...), um gráfico para cada unidade.
function relfazItensMisturas(r) {
    var unidades = [];   // ordem em que as unidades aparecem
    var porUnidade = {}; // unidade -> { produtos: [], porNome: {} }

    $.each(r.misturas || [], function(i, produtos) {
        $.each(produtos, function(j, p) {
            var unidade = p.unidade || 'Kg'; // sem unidade = Kg, como no app
            var qtde = parseFloat(String(p.qtde).replace(',', '.')) || 0;
            var nome = $.trim(p.produto) || 'Sem nome';
            var chave = nome.toUpperCase();

            if (!porUnidade[unidade]) {
                porUnidade[unidade] = { produtos: [], porNome: {} };
                unidades.push(unidade);
            }
            var grupo = porUnidade[unidade];
            if (!grupo.porNome[chave]) {
                grupo.porNome[chave] = { nome: nome, total: 0, misturas: [] };
                grupo.produtos.push(grupo.porNome[chave]);
            }
            grupo.porNome[chave].total += qtde;
            grupo.porNome[chave].misturas.push('Mistura ' + (i + 1) + ': ' + relfazNumero(qtde) + ' ' + unidade);
        });
    });

    if (!unidades.length) {
        return relfazItem('fas fa-blender', 'cinza', 'Nenhuma mistura feita');
    }

    var html = '';
    $.each(unidades, function(i, unidade) {
        html += relfazGraficoBarras(porUnidade[unidade].produtos, unidade, unidades.length > 1);
    });
    return '<li class="relfaz-grafico-item">' + html + '</li>';
}

// Gráfico de barras deitadas: nome à esquerda, barra com o valor na ponta, linhas de grade e eixo embaixo.
// O tooltip mostra quanto foi em cada mistura.
function relfazGraficoBarras(produtos, unidade, mostrarUnidade) {
    var maior = 0;
    $.each(produtos, function(i, p) {
        maior = Math.max(maior, p.total);
    });

    var escala = relfazEscalaGrafico(maior);
    var grade = '';
    var eixo = '';

    for (var n = 0; n * escala.passo <= escala.maximo + escala.passo / 1000; n++) {
        var v = n * escala.passo;
        var pos = (v / escala.maximo * 100) + '%';
        grade += '<span class="relfaz-grafico-grade" style="left: ' + pos + ';"></span>';
        eixo += '<span class="relfaz-grafico-marca" style="left: ' + pos + ';">' + relfazNumero(v) + '</span>';
    }

    var linhas = '';
    $.each(produtos, function(i, p) {
        var largura = p.total / escala.maximo * 100;
        var dica = relfazEscapar(p.misturas.join(' · '));

        linhas += '<div class="relfaz-grafico-linha" data-toggle="tooltip" data-placement="top" title="' + dica + '">'
                +   '<span class="relfaz-grafico-nome">' + relfazEscapar(p.nome) + '</span>'
                +   '<span class="relfaz-grafico-area">' + grade
                +     '<span class="relfaz-grafico-barra" style="width: ' + largura + '%;"></span>'
                +     '<span class="relfaz-grafico-valor" style="left: ' + largura + '%;">'
                +       relfazNumero(p.total) + ' ' + relfazEscapar(unidade) + '</span>'
                +   '</span>'
                + '</div>';
    });

    return '<div class="relfaz-grafico">'
         +   (mostrarUnidade ? '<div class="relfaz-grafico-titulo">Em ' + relfazEscapar(unidade) + '</div>' : '')
         +   linhas
         +   '<div class="relfaz-grafico-linha relfaz-grafico-eixo">'
         +     '<span class="relfaz-grafico-nome"></span>'
         +     '<span class="relfaz-grafico-area">' + eixo + '</span>'
         +   '</div>'
         + '</div>';
}

// Eixo "redondo" (0, 20, 40... / 0, 25, 50...) com uns 5 intervalos e folga para o valor escrito na ponta da barra
function relfazEscalaGrafico(maior) {
    if (maior <= 0) {
        return { maximo: 1, passo: 1 };
    }
    var bruto = maior * 1.25 / 5;
    var potencia = Math.pow(10, Math.floor(Math.log(bruto) / Math.LN10));
    var passo = potencia * 10;

    $.each([1, 2, 2.5, 5, 10], function(i, m) {
        if (m * potencia >= bruto) {
            passo = m * potencia;
            return false;
        }
    });
    return { maximo: Math.ceil(maior * 1.25 / passo) * passo, passo: passo };
}

// Linha da lista aberta pelo olho: "Rótulo: valor"; sem valor, não aparece. O valor já vem escapado.
function relfazLinhaDetalhe(rotulo, valor) {
    return valor ? '<span class="relfaz-detalhe-linha">' + rotulo + ': ' + valor + '</span>' : '';
}

// Linha da lista aberta pelo olho, só com o valor (sem rótulo); sem valor, não aparece. O valor já vem escapado.
function relfazLinhaSemRotulo(valor) {
    return valor ? '<span class="relfaz-detalhe-linha">' + valor + '</span>' : '';
}

// Ícone do serviço pelo que aparece na linha (o andamento já está no badge; a cor do ícone segue o andamento).
// Só ícones gratuitos do Font Awesome 5.8.
function relfazIconeServico(s, campoTexto) {
    var acoes = s.acoes || [];
    var tem = function(nome) { return $.inArray(nome, acoes) >= 0; };

    if (campoTexto == 'acoes') {
        if (s.tipo == 'Cerca') {
            return tem('Elétrica') ? 'fas fa-bolt' : 'fas fa-grip-lines';
        }
        if (tem('Plantio')) {
            return 'fas fa-seedling';
        }
        if (tem('Manutenção')) {
            return 'fas fa-wrench';
        }
        return 'fas fa-broom'; // Limpeza
    }

    if (campoTexto == 'maquina') {
        var maquinas = { 'Trator': 'fas fa-tractor', 'Bomba': 'fas fa-tint', 'Moto/Veículo': 'fas fa-motorcycle',
                         'Roçadeira': 'fas fa-cut', 'Implemento': 'fas fa-cogs' };
        return maquinas[s.maquina] || 'fas fa-cogs';
    }

    var tipos = { 'Pasto': 'fas fa-leaf', 'Bebedouro': 'fas fa-tint', 'Cocho': 'fas fa-box-open',
                  'Cerca': 'fas fa-grip-lines', 'Curral': 'fas fa-warehouse', 'Estrada / Acesso': 'fas fa-road',
                  'Máquina (manutenção)': 'fas fa-cogs' };
    return tipos[s.tipo] || 'fas fa-tools';
}

// Card Serviços (Seção 6): barra com o percentual de Feito / Em andamento / Será feito e os serviços agrupados
// pelo tipo; cada serviço mostra a descrição e o andamento, e o olho mostra o restante
function relfazItensServicos(r) {
    var andamentos = [
        { nome: 'Feito',        icone: 'fas fa-check',          cor: 'verde' },
        { nome: 'Em andamento', icone: 'fas fa-hourglass-half', cor: 'amarelo' },
        { nome: 'Será feito',   icone: 'fas fa-clock',          cor: 'azul' }
    ];
    var servicos = r.servicos || [];

    if (!servicos.length) {
        return relfazItem('fas fa-tools', 'cinza', 'Nenhum serviço necessário');
    }

    // Barra de percentuais (só os andamentos que aparecem no dia)
    var barra = '';
    var legenda = '';
    $.each(andamentos, function(i, a) {
        var qtde = $.grep(servicos, function(s) { return s.andamento == a.nome; }).length;
        if (qtde) {
            var pct = qtde / servicos.length * 100;
            barra += '<span class="relfaz-servicos-parte relfaz-servicos-' + a.cor + '" style="width: ' + pct + '%;"></span>';
            legenda += '<span class="relfaz-servicos-legenda-item">'
                     +   '<span class="relfaz-servicos-quadrado relfaz-servicos-' + a.cor + '"></span>'
                     +   a.nome + ' ' + Math.round(pct) + '%'
                     + '</span>';
        }
    });

    var itens = '';
    if (barra) {
        itens += '<li class="relfaz-servicos-resumo">'
               +   '<div class="relfaz-servicos-barra">' + barra + '</div>'
               +   '<div class="relfaz-servicos-legenda">' + legenda + '</div>'
               + '</li>';
    }

    // Agrupa pelo tipo, na ordem em que o tipo aparece no resumo
    var tipos = [];
    var porTipo = {};
    $.each(servicos, function(i, s) {
        var tipo = s.tipo || 'Outro';
        if (!porTipo[tipo]) {
            porTipo[tipo] = [];
            tipos.push(tipo);
        }
        porTipo[tipo].push(s);
    });

    $.each(tipos, function(i, tipo) {
        itens += '<li class="relfaz-servicos-tipo">' + relfazEscapar(tipo) + '</li>';

        $.each(porTipo[tipo], function(j, s) {
            var a = $.grep(andamentos, function(x) { return x.nome == s.andamento; })[0]
                 || { icone: 'fas fa-tools', cor: 'azul' };
            // Texto da linha: Pasto (Limpeza / Plantio), Bebedouro (Limpeza / Manutenção) e Cerca (Elétrica / Liso /
            // Farpado) mostram o que fazer; Máquina (manutenção) mostra qual máquina; os outros, a descrição.
            // O que não vai na linha (inclusive a descrição) fica no olho.
            var acoes = $.map(s.acoes || [], relfazEscapar).join(', ');
            var texto = '';
            var campoTexto = '';
            if (acoes && (s.tipo == 'Pasto' || s.tipo == 'Bebedouro' || s.tipo == 'Cerca')) {
                texto = acoes;
                campoTexto = 'acoes';
            }
            else if (s.maquina && s.tipo == 'Máquina (manutenção)') {
                texto = relfazEscapar(s.maquina);
                campoTexto = 'maquina';
            }
            else {
                texto = relfazEscapar(s.descricao || 'Sem descrição');
                campoTexto = 'descricao';
            }

            // Olho: tipo de limpeza (Pasto + Limpeza; "Outro" não aparece), descrição e pastos vão sem rótulo
            var detalhes = (s.tipo_limpeza != 'Outro' ? relfazLinhaSemRotulo(relfazEscapar(s.tipo_limpeza)) : '')
                         + (campoTexto != 'descricao' ? relfazLinhaSemRotulo(relfazEscapar(s.descricao)) : '')
                         + (campoTexto != 'acoes' ? relfazLinhaDetalhe(s.tipo == 'Cerca' ? 'Tipo de cerca' : 'O que fazer', acoes) : '')
                         + (campoTexto != 'maquina' ? relfazLinhaDetalhe('Máquina', relfazEscapar(s.maquina)) : '')
                         + relfazLinhaSemRotulo($.map(s.pastos || [], relfazEscapar).join(', '));

            itens += relfazItem(relfazIconeServico(s, campoTexto), a.cor, texto, relfazEscapar(s.andamento), null,
                                null, detalhes, { titulo: 'Ver detalhes' });
        });
    });

    return itens;
}

// Card Solicitação de produtos (Seção 7): descrição, quantidade (logo abaixo) e urgência (que dá a cor, como no app)
// Sem descrição, mostra o produto e, sem ele, o tipo
function relfazItensPedidos(r) {
    var cores = { 'Até amanhã': 'vermelho', 'Semana que vem': 'amarelo-vivo', 'Manutenção de estoque': 'verde' };
    var itens = '';

    $.each(r.pedidos || [], function(i, p) {
        var urgencia = p.urgencia == 'Outro' && p.urgencia_descricao ? p.urgencia_descricao : p.urgencia;
        var texto = relfazEscapar(p.descricao || p.produto || p.tipo || 'Sem descrição');
        var qtde = p.quantidade ? relfazEscapar(p.quantidade) : null;

        itens += relfazItem('fas fa-shopping-cart', cores[p.urgencia] || 'azul', texto,
                            urgencia ? '<span class="relfaz-badge-quebra">' + relfazEscapar(urgencia) + '</span>' : '',
                            null, qtde);
    });

    return itens || relfazItem('fas fa-shopping-cart', 'cinza', 'Nenhuma solicitação');
}

// Card Chegada e saída de produtos (Seção 8): uma linha para Chegada e uma para Saída (só as que houver);
// o olho mostra de onde veio / para onde foi e os produtos
function relfazItensChegadas(r) {
    var detalhes = { chegada: '', saida: '' };

    $.each(r.chegadas_saidas || [], function(i, m) {
        var saida = (m.tipo == 'Saída');

        detalhes[saida ? 'saida' : 'chegada'] += '<div class="relfaz-detalhe-bloco">'
            + relfazLinhaDetalhe(saida ? 'Para' : 'De', relfazEscapar(m.local))
            + relfazLinhaSemRotulo(relfazEscapar(m.produtos))
            + '</div>';
    });

    var itens = '';
    if (detalhes.chegada) {
        itens += relfazItem('fas fa-sign-in-alt', 'verde', 'Chegada', null, null, null, detalhes.chegada, { titulo: 'Ver detalhes' });
    }
    if (detalhes.saida) {
        itens += relfazItem('fas fa-sign-out-alt', 'amarelo', 'Saída', null, null, null, detalhes.saida, { titulo: 'Ver detalhes' });
    }

    return itens || relfazItem('fas fa-truck-loading', 'cinza', 'Nenhuma chegada ou saída');
}

// Atividade com quantidade (nascimentos, abortos, mortes): mostra o número; sem ocorrência = "Não"
function relfazItemQuantidade(icone, cor, texto, quantidade) {
    if (quantidade !== null && quantidade > 0) {
        return relfazItem(icone, cor, texto, relfazValor(relfazNumero(quantidade)));
    }
    return relfazItem(icone, 'cinza', texto);
}

// Atividade Sim/Não (mudou pasto, nutrição)
function relfazItemSimNao(icone, cor, texto, valor, lista, tituloOlho) {
    if (valor == 'S') {
        // sem o badge 'Sim': o ícone colorido já mostra que foi feito (cinza = não foi)
        return relfazItem(icone, cor, texto, null, null, null, lista, { titulo: tituloOlho });
    }
    return relfazItem(icone, 'cinza', texto);
}

function relfazCard(icone, cor, titulo, itens) {
    return '<div>'
         +   '<div class="relfaz-card">'
         +     '<div class="relfaz-card-titulo"><i class="' + icone + ' relfaz-texto-' + cor + '"></i> ' + titulo + '</div>'
         +     '<ul class="relfaz-card-lista">' + itens + '</ul>'
         +   '</div>'
         + '</div>';
}

function relfazCardsDiario(r, retorno) {
    // Card 1 - Atividades registradas: só mostra o que teve no dia (sem nada, avisa em cinza)
    var atividades = '';

    if (r.chuva_mm !== null && r.chuva_mm > 0) {
        atividades += relfazItem('fas fa-cloud-showers-heavy', 'azul', 'Choveu', relfazValor(relfazNumero(r.chuva_mm) + ' mm'));
    }
    if (r.mudou_pasto == 'S') {
        // sem o 'Sim': no card só aparece o que teve
        atividades += relfazItem('fas fa-exchange-alt', 'azul', 'Mudou pasto', null, null, null, relfazListaPastos(retorno.pastos_alterados), { titulo: 'Ver pastos' });
    }
    if (r.nutricao == 'S') {
        atividades += relfazItem('fas fa-seedling', 'verde', 'Nutrição', null, null, null, relfazListaNutricao(retorno.nutricoes), { titulo: 'Ver nutrição' });
    }
    if (r.nascimentos !== null && r.nascimentos > 0) {
        atividades += relfazItemQuantidade('fas fa-baby', 'verde', 'Nascimentos', r.nascimentos);
    }
    if (r.abortos !== null && r.abortos > 0) {
        atividades += relfazItemQuantidade('fas fa-heart-broken', 'amarelo', 'Aborto / Natimorto', r.abortos);
    }
    if (r.mortes !== null && r.mortes > 0) {
        atividades += relfazItemQuantidade('fas fa-skull-crossbones', 'vermelho', 'Morreu', r.mortes);
    }
    if (!atividades) {
        atividades = relfazItem('fas fa-clipboard-list', 'cinza', 'Nenhuma atividade registrada');
    }

    // Card 2 - Conferência do rebanho
    var conferencia = '';

    // "Encontrado/Esperado ≠ diferença": verde quando bate, vermelho quando há diferença
    var badgeGado = '';
    var corGado = 'verde';
    if (r.animais_esperados !== null || r.animais_encontrados !== null) {
        badgeGado = (r.animais_encontrados !== null ? relfazNumero(r.animais_encontrados) : '-')
                  + '/' + (r.animais_esperados !== null ? relfazNumero(r.animais_esperados) : '-');

        if (r.animais_esperados !== r.animais_encontrados) {
            corGado = 'vermelho';
            if (r.animais_encontrados !== null && r.animais_esperados !== null) {
                badgeGado += ' ≠ ' + relfazNumero(Math.abs(r.animais_encontrados - r.animais_esperados));
            }
        }
        badgeGado = relfazValor(badgeGado);
    }

    // Pastos onde o encontrado não bateu com o esperado (em vermelho, abaixo do item)
    var diferenca = '';
    if (r.pastos_diferenca && r.pastos_diferenca.length) {
        // fica escondida; o olho ao lado do texto abre a lista
        diferenca = '<span class="relfaz-detalhe-diferenca"><i class="fas fa-map-marker-alt"></i> Diferença nos pastos: '
                  + $.map(r.pastos_diferenca, relfazEscapar).join(', ') + '</span>';
    }

    if (r.conferiu_gado == 'T') {
        conferencia += relfazItem(corGado == 'verde' ? 'fas fa-check' : 'fas fa-exclamation-triangle',
                                  corGado, 'Conferiu o gado todo', badgeGado, corGado, null, diferenca,
                                  { titulo: 'Ver pastos com diferença', alerta: true });
    }
    else if (r.conferiu_gado == 'P') {
        // Pastos conferidos (e a diferença, se houver) só aparecem ao clicar no olho
        var pastos = '';
        if (r.pastos_conferidos && r.pastos_conferidos.length) {
            pastos = '<span class="relfaz-detalhe-pastos">'
                   + $.map(r.pastos_conferidos, relfazEscapar).join(', ') + '</span>';
        }
        var temDiferenca = (diferenca !== '');
        conferencia += relfazItem(corGado == 'verde' ? 'fas fa-check' : 'fas fa-exclamation-triangle',
                                  corGado, 'Conferiu parte do gado', badgeGado, corGado, null, pastos + diferenca,
                                  { titulo: temDiferenca ? 'Ver pastos conferidos e com diferença' : 'Ver pastos conferidos',
                                    alerta: temDiferenca });
    }
    else {
        conferencia += relfazItem('fas fa-exclamation-triangle', 'amarelo', 'Gado', 'Não conferiu');
    }

    if (r.conferiu_prenhas == 'S') {
        conferencia += relfazItem('fas fa-check', 'verde', 'Vacas prenhas', 'Conferiu');
    }
    else {
        conferencia += relfazItem('fas fa-exclamation-triangle', 'amarelo', 'Vacas prenhas', 'Não conferiu');
    }

    // Observação da conferência do rebanho (digitada no app)
    if (r.obs_rebanho) {
        conferencia += relfazItem('fas fa-comment-alt', 'azul', 'Observação', null, null,
                                  '<span class="relfaz-detalhe-obs">' + relfazEscapar(r.obs_rebanho) + '</span>');
    }

    return '<div class="relfaz-rolagem"><div class="row relfaz-cards">'
         + relfazCard('fas fa-clipboard-list', 'azul', 'Atividades registradas', atividades)
         + relfazCard('fas fa-clipboard-check', 'verde', 'Conferência do rebanho', conferencia)
         + relfazCard('fas fa-syringe', 'azul', 'Atividades do curral', relfazItensCurral(r))
         + relfazCard('fas fa-seedling', 'verde', 'Nutrição e misturas', relfazItensMisturas(r))
         + relfazCard('fas fa-tools', 'azul', 'Serviços', relfazItensServicos(r))
         + relfazCard('fas fa-shopping-cart', 'laranja', 'Solicitação de produtos', relfazItensPedidos(r))
         + relfazCard('fas fa-truck-loading', 'roxo', 'Chegada e saída de produtos', relfazItensChegadas(r))
         + relfazCard('fas fa-tractor', 'verde', 'Trator / Bomba d\'água', relfazItensTrator(r))
         + relfazCard('fas fa-users', 'azul', 'Equipe do dia', relfazItensEquipe(r))
         + '</div></div>';
}

// =====================================================================
// Semanal: resumo da semana (dias, números, o que pede atenção e cada área), montado com os registros
// da tbl_resumo_diario do período (ler_rel_fazenda.php). Mesmo layout da proposta aprovada.
// =====================================================================

var RELSEM_DIAS = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];
var RELSEM_DIAS_LONGOS = ['Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado'];
var RELSEM_CURRAL = { lotes: 'Lotes', remedio: 'Remédio', marcacao: 'Marcação', desmama: 'Desmama', descorna: 'Descorna' };

// Documento do PDF: os mesmos estilos da tela, um cabeçalho com fazenda e período e o resumo
// na largura da tela (reduzido para caber no A4), mantendo cores, ícones e layout dos cards.
function relsemDocumentoPdf(fazenda, periodo, conteudo, estilos) {
    var agora = new Date();
    var gerado = ('0' + agora.getDate()).slice(-2) + '/' + ('0' + (agora.getMonth() + 1)).slice(-2) + '/' + agora.getFullYear()
               + ' às ' + ('0' + agora.getHours()).slice(-2) + ':' + ('0' + agora.getMinutes()).slice(-2);

    var css = '@page { size: A4 portrait; margin: 12mm 10mm 14mm;'
            +   ' @bottom-right { content: "Página " counter(page) " de " counter(pages); font: 9px Lato, Arial, sans-serif; color: #888780; } }'
            + '*, *:before, *:after { box-sizing: border-box; }'
            + 'html, body { background: #fff !important; margin: 0; padding: 0; overflow: visible !important; height: auto !important; }'
            + 'body { font-family: Lato, Arial, sans-serif; -webkit-print-color-adjust: exact; print-color-adjust: exact; }'
            + '.relpdf { width: 1000px; zoom: .7; }'
            + '.relpdf .relsem { max-width: none; padding: 0; }'
            + '.relpdf-topo { display: flex; justify-content: space-between; align-items: flex-end; padding: 0 2px 12px; margin-bottom: 14px; border-bottom: 2px solid #1D9E75; }'
            + '.relpdf-titulo { margin: 0; font-size: 26px; font-weight: 700; color: #2c2c2a; }'
            + '.relpdf-titulo i { color: #1D9E75; margin-right: 8px; }'
            + '.relpdf-sub { margin: 4px 0 0; font-size: 16px; color: #555; }'
            + '.relpdf-gerado { font-size: 12px; color: #888780; text-align: right; }'
            + '.relpdf-marca { font-size: 15px; font-weight: 700; color: #1D9E75; }'
            + '.relsem-card, .relsem-kpi, .relsem-dia, .relsem-duas, .relsem-linha { break-inside: avoid; page-break-inside: avoid; }'
            + '.relsem-dia[data-data] { cursor: default; }';

    return '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8"><title>Relatório Semanal</title>'
         + estilos
         + '<style>' + css + '</style></head><body>'
         + '<div class="relpdf">'
         +   '<div class="relpdf-topo">'
         +     '<div><p class="relpdf-titulo"><i class="fas fa-file-alt"></i>Relatório Semanal da Fazenda</p>'
         +       '<p class="relpdf-sub"><b>' + $('<div>').text(fazenda).html() + '</b> · ' + $('<div>').text(periodo).html() + '</p></div>'
         +     '<div class="relpdf-gerado"><div class="relpdf-marca">Boi Virtual</div>Gerado em ' + gerado + '</div>'
         +   '</div>'
         +   conteudo
         + '</div></body></html>';
}

// Gera o PDF do Semanal: monta o documento num quadro escondido e abre a janela de impressão do navegador
// (escolher "Salvar como PDF"). O nome sugerido para o arquivo vem do título da página.
function relsemGerarPdf() {
    var $resumo = $('#relfaz_dados .relsem');
    if (!$resumo.length) {
        return;
    }

    var fazenda = $.trim($('#relfaz_fazenda_botao .relfaz-fazenda-nome').text());
    var periodo = $.trim($('#relfaz_periodo_titulo').text());

    // Os mesmos estilos da tela (Font Awesome e os do relatório), com o endereço completo.
    // Sem o Bootstrap: a regra de impressão dele tira todas as cores de fundo e deixa o texto preto.
    var estilos = '';
    $('head link[rel="stylesheet"]').each(function() {
        if (this.href.indexOf('bootstrap') == -1) {
            estilos += '<link rel="stylesheet" href="' + this.href + '">';
        }
    });
    $('head style').each(function() {
        estilos += '<style>' + this.innerHTML + '</style>';
    });

    var html = relsemDocumentoPdf(fazenda, periodo, $resumo.prop('outerHTML'), estilos);

    $('#relsem_pdf_quadro').remove();
    var quadro = $('<iframe id="relsem_pdf_quadro" style="position: fixed; right: 0; bottom: 0; width: 0; height: 0; border: 0;"></iframe>').appendTo('body')[0];
    var doc = quadro.contentWindow.document;
    doc.open();
    doc.write(html);
    doc.close();

    // Nome do arquivo: Relatório Semanal - Fazenda - período
    var tituloOriginal = document.title;
    var nomeArquivo = 'Relatório Semanal - ' + fazenda + ' - ' + periodo;
    doc.title = nomeArquivo;

    // Espera os estilos e os ícones carregarem antes de abrir a impressão
    var imprimir = function() {
        document.title = nomeArquivo;
        quadro.contentWindow.focus();
        quadro.contentWindow.print();
        setTimeout(function() { document.title = tituloOriginal; }, 1000);
    };
    var pronto = false;
    var abrir = function() {
        if (pronto) {
            return;
        }
        pronto = true;
        var fontes = quadro.contentWindow.document.fonts;
        if (fontes && fontes.ready) {
            fontes.ready.then(function() { setTimeout(imprimir, 200); });
        }
        else {
            setTimeout(imprimir, 500);
        }
    };
    $(quadro).on('load', abrir);
    setTimeout(abrir, 1500);
}

// AAAA-MM-DD -> DD/MM
function relsemDdMm(iso) {
    var p = String(iso).split('-');
    return p[2] + '/' + p[1];
}

function relsemPlural(n, singular, plural) {
    return relfazNumero(n) + ' ' + (n == 1 ? singular : plural);
}

function relsemLinha(esquerda, direita) {
    return '<div class="relsem-linha"><span>' + esquerda + '</span><span>' + (direita || '') + '</span></div>';
}

function relsemCard(icone, titulo, corpo, classe) {
    return '<div class="relsem-card' + (classe ? ' ' + classe : '') + '">'
         +   '<p class="relsem-titulo"><i class="' + icone + '"></i>' + titulo + '</p>'
         +   corpo
         + '</div>';
}

function relsemVazio(texto) {
    return '<p class="relsem-vazio">' + texto + '</p>';
}

function relsemKpi(rotulo, valor, sub) {
    return '<div class="relsem-kpi"><p class="relsem-kpi-rotulo">' + rotulo + '</p>'
         + '<p class="relsem-kpi-valor">' + valor + '</p>'
         + '<p class="relsem-sm">' + sub + '</p></div>';
}

// Minutos entre duas horas HH:MM (passando da meia-noite, soma 24h); sem uma das horas = 0
function relsemMinutos(inicio, termino) {
    if (!inicio || !termino) {
        return 0;
    }
    var a = inicio.split(':'), b = termino.split(':');
    var m = (+b[0] * 60 + +b[1]) - (+a[0] * 60 + +a[1]);
    if (isNaN(m)) {
        return 0;
    }
    return m < 0 ? m + 24 * 60 : m;
}

function relsemHoras(minutos) {
    var h = Math.floor(minutos / 60), m = minutos % 60;
    return h + 'h' + (m ? ('0' + m).slice(-2) : '');
}

// O mais frequente de uma lista de textos (empate: o primeiro que apareceu)
function relsemMaisComum(lista) {
    var conta = {}, melhor = null;
    $.each(lista, function(i, t) {
        conta[t] = (conta[t] || 0) + 1;
        if (melhor === null || conta[t] > conta[melhor]) {
            melhor = t;
        }
    });
    return melhor;
}

function relsemMontar(retorno, intervalo) {
    var porData = {};
    var resumos = [];   // só os Resumos (sem as Folgas), em ordem de data
    $.each(retorno.registros, function(i, r) {
        porData[r.data] = r;
        if (r.tipo != 'F') {
            resumos.push(r);
        }
    });

    // Os 7 dias: resumo, folga, sem resumo (até hoje) ou ainda por vir
    var hoje = relfazDataISO(relfazHoje());
    var dias = [];
    for (var d = new Date(intervalo.inicio); d <= intervalo.fim; d = new Date(d.getFullYear(), d.getMonth(), d.getDate() + 1)) {
        var iso = relfazDataISO(d);
        var r = porData[iso];
        dias.push({
            iso: iso,
            semana: d.getDay(),
            estado: r ? (r.tipo == 'F' ? 'folga' : 'ok') : (iso <= hoje ? 'falta' : 'futuro')
        });
    }

    return '<div class="relsem">'
         + relsemCardDias(dias)
         + relsemKpis(resumos)
         + relsemCardAtencao(resumos, dias)
         + '<div class="relsem-duas">' + relsemCardRebanho(resumos) + relsemCardSanidade(resumos) + '</div>'
         + relsemCardNutricao(resumos, retorno.nutricao_pastos || [])
         + relsemCardServicos(resumos)
         + '<div class="relsem-duas">' + relsemCardPedidos(resumos) + relsemCardMaquinas(resumos) + relsemCardEquipe(dias, porData) + '</div>'
         + '</div>';
}

// Dias da semana: verde = resumo, cinza = folga, vermelho = sem resumo. Clicar abre o Diário do dia.
function relsemCardDias(dias) {
    var nOk = 0, nFolga = 0, nFalta = 0, celulas = '';

    $.each(dias, function(i, d) {
        var dia = d.iso.split('-')[2];
        var conteudo = '', classe = '', clique = '';

        if (d.estado == 'ok') {
            nOk++;
            classe = 'relsem-dia-ok';
            conteudo = '<i class="fas fa-check"></i>';
        }
        else if (d.estado == 'folga') {
            nFolga++;
            classe = 'relsem-dia-folga';
            conteudo = 'Folga';
        }
        else if (d.estado == 'falta') {
            nFalta++;
            classe = 'relsem-dia-falta';
            conteudo = 'Falta Registrar';
        }
        else {
            classe = 'relsem-dia-futuro';
            conteudo = '—';
        }
        if (d.estado == 'ok' || d.estado == 'folga') {
            clique = ' data-data="' + d.iso + '" style="cursor: pointer;" data-toggle="tooltip" data-placement="top" title="Abrir o dia"';
        }

        celulas += '<div class="relsem-dia ' + classe + '"' + clique + '>'
                 + RELSEM_DIAS[d.semana] + '<br><b>' + dia + '</b><br>' + conteudo + '</div>';
    });

    var resumo = [relsemPlural(nOk, 'resumo', 'resumos')];
    if (nFolga) {
        resumo.push(relsemPlural(nFolga, 'folga', 'folgas'));
    }
    if (nFalta) {
        resumo.push(nFalta + ' sem resumo');
    }

    return '<div class="relsem-card">'
         +   '<div class="relsem-topo">'
         +     '<p class="relsem-titulo"><i class="far fa-calendar-alt"></i>Dias da semana</p>'
         +     '<span class="relsem-sm">' + resumo.join(' · ') + '</span>'
         +   '</div>'
         +   '<div class="relsem-dias">' + celulas + '</div>'
         + '</div>';
}

// Números da semana: rebanho, chuva, nascimentos / abortos / mortes, pesados e mistura preparada
function relsemKpis(resumos) {
    var rebanho = null, temContagem = false, diasDiferenca = 0;
    var chuva = 0, diasChuva = 0, nasc = 0, mortes = 0, abortos = 0, pesados = 0, diasPesagem = 0;
    var mistura = 0, produtos = {};

    $.each(resumos, function(i, r) {
        if (r.animais_encontrados !== null && r.animais_esperados !== null) {
            temContagem = true;
            if (r.animais_encontrados !== r.animais_esperados) {
                diasDiferenca++;
            }
        }
        // rebanho: a última contagem do gado todo; sem ela, o último esperado
        if (r.conferiu_gado == 'T' && r.animais_encontrados !== null) {
            rebanho = r.animais_encontrados;
        }
        else if (rebanho === null && r.animais_esperados !== null) {
            rebanho = r.animais_esperados;
        }
        if (r.chuva_mm) {
            chuva += r.chuva_mm;
            diasChuva++;
        }
        nasc += r.nascimentos || 0;
        mortes += r.mortes || 0;
        abortos += r.abortos || 0;
        if (r.pesados) {
            pesados += r.pesados;
            diasPesagem++;
        }
        $.each(r.misturas || [], function(j, itens) {
            $.each(itens, function(k, p) {
                var unidade = (p.unidade || 'Kg').toUpperCase();
                if (unidade == 'KG') {
                    mistura += parseFloat(String(p.qtde).replace(',', '.')) || 0;
                }
                produtos[$.trim(p.produto).toUpperCase()] = true;
            });
        });
    });

    var subRebanho = !temContagem ? 'sem contagem'
                   : (diasDiferenca ? '<span class="relsem-erro">Diferença em ' + relsemPlural(diasDiferenca, 'dia', 'dias') + '</span>'
                                    : '<span class="relsem-ok">Sem faltas</span>');
    var nProdutos = Object.keys(produtos).length;

    return '<div class="relsem-kpis">'
         + relsemKpi('Rebanho', rebanho === null ? '—' : relfazNumero(rebanho), subRebanho)
         + relsemKpi('Chuva na semana', relfazNumero(chuva) + ' mm', diasChuva ? 'em ' + relsemPlural(diasChuva, 'dia', 'dias') : 'sem chuva')
         + relsemKpi('Nascimento / Aborto / Morte', relfazNumero(nasc) + ' / ' + relfazNumero(abortos) + ' / ' + relfazNumero(mortes),
                     '&nbsp;')
         + relsemKpi('Pesados', relfazNumero(pesados), diasPesagem ? 'em ' + relsemPlural(diasPesagem, 'dia', 'dias') : '&nbsp;')
         + relsemKpi('Mistura preparada', relfazNumero(mistura) + ' kg', nProdutos ? relsemPlural(nProdutos, 'produto', 'produtos') : 'nenhuma mistura')
         + '</div>';
}

// Chave de um serviço (o mesmo serviço repetido de um dia para o outro)
function relsemChaveServico(s) {
    return [s.tipo, (s.acoes || []).join(','), s.maquina, s.tipo_limpeza, s.descricao, (s.pastos || []).join(',')].join('|');
}

// Pede atenção: serviços em andamento, diferença na contagem e dias sem resumo (os pedidos ficam só no card Pedidos)
function relsemCardAtencao(resumos, dias) {
    var linhas = '';

    // Serviços que ainda estão em andamento no último resumo da semana (e há quantos dias)
    if (resumos.length) {
        var ultimo = resumos[resumos.length - 1];
        var emAndamento = $.grep(ultimo.servicos || [], function(s) { return s.andamento == 'Em andamento'; });
        if (emAndamento.length) {
            var maisDias = 0, tipos = [];
            $.each(emAndamento, function(i, s) {
                var chave = relsemChaveServico(s);
                var nDias = $.grep(resumos, function(r) {
                    return $.grep(r.servicos || [], function(x) {
                        return x.andamento == 'Em andamento' && relsemChaveServico(x) == chave;
                    }).length > 0;
                }).length;
                maisDias = Math.max(maisDias, nDias);
                if ($.inArray(s.tipo, tipos) < 0) {
                    tipos.push(s.tipo);
                }
            });
            linhas += relsemLinha('<i class="fas fa-hourglass-half"></i> '
                                  + relsemPlural(emAndamento.length, 'serviço em andamento', 'serviços em andamento')
                                  + (maisDias > 1 ? ' há ' + maisDias + ' dias' : ''),
                                  '<span class="relsem-sm">' + $.map(tipos, relfazEscapar).join(', ') + '</span>');
        }
    }

    $.each(resumos, function(i, r) {
        if (r.animais_encontrados !== null && r.animais_esperados !== null && r.animais_encontrados !== r.animais_esperados) {
            var dif = r.animais_encontrados - r.animais_esperados;
            linhas += relsemLinha('<i class="fas fa-exclamation-triangle"></i> Contagem de ' + relsemDdMm(r.data) + ': '
                                  + (dif < 0 ? 'faltaram ' : 'sobraram ') + relsemPlural(Math.abs(dif), 'animal', 'animais'),
                                  '<span class="relsem-sm">' + $.map(r.pastos_diferenca || [], relfazEscapar).join(', ') + '</span>');
        }
    });

    $.each(dias, function(i, d) {
        if (d.estado == 'falta') {
            linhas += relsemLinha('<i class="far fa-calendar-times"></i> ' + RELSEM_DIAS_LONGOS[d.semana] + ' '
                                  + relsemDdMm(d.iso) + ' sem resumo', '<span class="relsem-sm">cobrar</span>');
        }
    });

    if (!linhas) {
        return relsemCard('fas fa-check-circle', 'Pede atenção', '<p class="relsem-vazio relsem-ok">Nada pendente nesta semana.</p>');
    }
    return relsemCard('fas fa-exclamation-triangle', 'Pede atenção', linhas, 'relsem-atencao');
}

function relsemCardRebanho(resumos) {
    var todo = 0, parcial = 0, prenhas = 0, diasCurral = 0, atividades = {};

    $.each(resumos, function(i, r) {
        if (r.conferiu_gado == 'T') {
            todo++;
        }
        else if (r.conferiu_gado == 'P') {
            parcial++;
        }
        if (r.conferiu_prenhas == 'S') {
            prenhas++;
        }
        var teve = false;
        $.each(r.curral_atividades || [], function(j, a) {
            if (RELSEM_CURRAL[a]) {
                atividades[a] = (atividades[a] || 0) + 1;
                teve = true;
            }
        });
        if (teve) {
            diasCurral++;
        }
    });

    var chips = '';
    $.each(RELSEM_CURRAL, function(codigo, nome) {
        if (atividades[codigo]) {
            chips += '<span class="relsem-pilula relsem-chip">' + nome + ' ' + atividades[codigo] + 'x</span>';
        }
    });

    var contagens = (todo || parcial)
                  ? relsemPlural(todo, 'gado todo', 'gado todo') + ' · ' + relsemPlural(parcial, 'parcial', 'parciais')
                  : 'nenhuma';

    return relsemCard('fas fa-paw', 'Rebanho e curral',
               relsemLinha('Contagens', contagens)
             + relsemLinha('Prenhas conferidas', prenhas + ' de ' + relsemPlural(resumos.length, 'dia', 'dias'))
             + relsemLinha('Dias com curral', relfazNumero(diasCurral))
             + (chips ? '<div class="relsem-chips">' + chips + '</div>' : ''));
}

function relsemCardSanidade(resumos) {
    var vacinas = 0, cabecas = 0, medicamentos = 0, outros = 0, outrosTipos = [];
    var porCategoria = {}, sintomas = [];

    $.each(resumos, function(i, r) {
        $.each(r.remedios || [], function(j, a) {
            var qtde = a.qtde || 0;
            if (a.tipo == 'Vacina' || a.tipo == 'Vermífugo') {
                vacinas++;
                cabecas += qtde;
            }
            else if (a.tipo == 'Medicamento') {
                medicamentos++;
            }
            else {
                outros++;
                if (a.tipo && $.inArray(a.tipo, outrosTipos) < 0) {
                    outrosTipos.push(a.tipo);
                }
            }
            if (a.categoria) {
                porCategoria[a.categoria] = (porCategoria[a.categoria] || 0) + qtde;
            }
            $.merge(sintomas, a.sintomas || []);
        });
    });

    if (!vacinas && !medicamentos && !outros) {
        return relsemCard('fas fa-syringe', 'Sanidade', relsemVazio('Nenhuma aplicação na semana.'));
    }

    var maisTratada = null;
    $.each(porCategoria, function(cat, qtde) {
        if (maisTratada === null || qtde > porCategoria[maisTratada]) {
            maisTratada = cat;
        }
    });
    var sintoma = relsemMaisComum(sintomas);

    return relsemCard('fas fa-syringe', 'Sanidade',
               relsemLinha('Vacinas e vermífugos', relsemPlural(vacinas, 'aplic.', 'aplic.') + ' · ' + relfazNumero(cabecas) + ' cab.')
             + relsemLinha('Medicamentos', relsemPlural(medicamentos, 'tratamento', 'tratamentos'))
             + (outros ? relsemLinha('Outros (' + relfazEscapar(outrosTipos.join(', ').toLowerCase()) + ')',
                                     relsemPlural(outros, 'aplic.', 'aplic.')) : '')
             + (maisTratada ? relsemLinha('<span class="relsem-sm">Mais tratados</span>',
                                          '<span class="relsem-sm">' + relfazEscapar(maisTratada) + ' (' + relfazNumero(porCategoria[maisTratada]) + ')</span>') : '')
             + (sintoma ? relsemLinha('<span class="relsem-sm">Sintoma mais comum</span>',
                                      '<span class="relsem-sm">' + relfazEscapar(sintoma) + '</span>') : ''));
}

// Nutrição: barras com o total de cada produto das misturas da semana e os dias com nutrição nos cochos
function relsemCardNutricao(resumos, pastos) {
    var produtos = [], porNome = {}, diasNutricao = 0;

    $.each(resumos, function(i, r) {
        if (r.nutricao == 'S') {
            diasNutricao++;
        }
        $.each(r.misturas || [], function(j, itens) {
            $.each(itens, function(k, p) {
                var nome = $.trim(p.produto) || 'Sem nome';
                var chave = nome.toUpperCase() + '|' + (p.unidade || 'Kg').toUpperCase();
                if (!porNome[chave]) {
                    porNome[chave] = { nome: nome, unidade: (p.unidade || 'Kg').toLowerCase(), total: 0 };
                    produtos.push(porNome[chave]);
                }
                porNome[chave].total += parseFloat(String(p.qtde).replace(',', '.')) || 0;
            });
        });
    });

    produtos.sort(function(a, b) { return b.total - a.total; });
    var maior = produtos.length ? produtos[0].total : 0;

    var barras = '';
    $.each(produtos, function(i, p) {
        var largura = maior > 0 ? Math.max(2, p.total / maior * 100) : 0;
        barras += '<span>' + relfazEscapar(p.nome) + '</span>'
                + '<div class="relsem-barra" style="width: ' + largura + '%;"></div>'
                + '<span style="text-align: right;">' + relfazNumero(p.total) + ' ' + relfazEscapar(p.unidade) + '</span>';
    });

    var rodape = 'Distribuído nos cochos: ' + diasNutricao + ' de ' + relsemPlural(resumos.length, 'dia', 'dias');
    if (pastos.length) {
        rodape += ' · pastos mais tratados: ' + $.map(pastos.slice(0, 2), function(p) { return relfazEscapar(p.pasto); }).join(', ');
    }

    return relsemCard('fas fa-seedling', 'Nutrição',
               (barras ? '<div class="relsem-barras">' + barras + '</div>' : relsemVazio('Nenhuma mistura preparada na semana.'))
             + '<p class="relsem-sm" style="margin: 10px 0 0;">' + rodape + '</p>');
}

// Serviços: cada serviço uma vez só, com o andamento mais recente da semana
// Serviços da semana: barra com a situação no fim da semana, legenda e tabela Serviço | Local | Dias | Situação no fim.
// O mesmo serviço repetido em vários dias vira uma linha só (Dias = em quantos dias apareceu; situação = a do último dia).
// Os do tipo "Outro" ficam juntos numa linha "Outro · N serviços"; o olho abre a lista deles.
function relsemCardServicos(resumos) {
    var servicos = [], porChave = {}, diasPorChave = {};

    $.each(resumos, function(i, r) {
        $.each(r.servicos || [], function(j, s) {
            var chave = relsemChaveServico(s);
            if (!porChave[chave]) {
                servicos.push(chave);
                diasPorChave[chave] = [];
            }
            porChave[chave] = s; // fica o andamento do dia mais recente
            if ($.inArray(r.data, diasPorChave[chave]) < 0) {
                diasPorChave[chave].push(r.data);
            }
        });
    });

    if (!servicos.length) {
        return relsemCard('fas fa-tools', 'Serviços da semana', relsemVazio('Nenhum serviço na semana.'), 'relsem-servicos');
    }

    var situacoes = [
        { nome: 'Feito',        cor: '#1D9E75', classe: 'relsem-feito',     plural: 'feitos' },
        { nome: 'Em andamento', cor: '#E8820C', classe: 'relsem-andamento', plural: 'em andamento' },
        { nome: 'Será feito',   cor: '#378ADD', classe: 'relsem-sera',      plural: 'serão feitos' }
    ];
    var total = servicos.length, conta = {};
    $.each(servicos, function(i, chave) {
        var a = porChave[chave].andamento;
        conta[a] = (conta[a] || 0) + 1;
    });

    var barra = '', legenda = [];
    $.each(situacoes, function(i, x) {
        if (conta[x.nome]) {
            barra += '<span style="width: ' + (conta[x.nome] * 100 / total) + '%; background: ' + x.cor + ';"></span>';
            legenda.push('<span class="relsem-ponto" style="background: ' + x.cor + ';"></span>' + x.nome + ' ' + conta[x.nome]);
        }
    });

    var pilula = function(andamento, texto) {
        var x = $.grep(situacoes, function(y) { return y.nome == andamento; })[0];
        return andamento ? '<span class="relsem-pilula ' + (x ? x.classe : 'relsem-chip') + '">' + relfazEscapar(texto || andamento) + '</span>' : '';
    };
    var cores = { 'Pasto': '#3B6D11', 'Bebedouro': '#185FA5', 'Cerca': '#854F0B' };

    var linhas = '', outros = [];
    $.each(servicos, function(i, chave) {
        var s = porChave[chave];
        if (!s.tipo || s.tipo == 'Outro') {
            outros.push(chave);
            return;
        }
        var tipo = s.tipo == 'Máquina (manutenção)' ? 'Máquina' : s.tipo;
        var campoTexto = (s.acoes && s.acoes.length) ? 'acoes' : (s.maquina ? 'maquina' : 'descricao');
        var oQue = campoTexto == 'acoes' ? s.acoes.join(', ') : (campoTexto == 'maquina' ? s.maquina : (s.descricao || ''));
        if (s.tipo_limpeza && s.tipo_limpeza != 'Outro') {
            oQue += ' (' + s.tipo_limpeza + ')';
        }

        linhas += '<tr>'
                +   '<td><i class="' + relfazIconeServico(s, campoTexto) + ' relsem-servico-icone" style="color: ' + (cores[s.tipo] || '#5F5E5A') + ';"></i>'
                +     relfazEscapar(tipo) + (oQue ? ' · ' + relfazEscapar(oQue) : '') + '</td>'
                +   '<td class="relsem-sm">' + ((s.pastos && s.pastos.length) ? $.map(s.pastos, relfazEscapar).join(', ') : '–') + '</td>'
                +   '<td class="relsem-centro">' + diasPorChave[chave].length + '</td>'
                +   '<td class="relsem-direita">' + pilula(s.andamento) + '</td>'
                + '</tr>';
    });

    if (outros.length) {
        var dias = [], contaOutros = {}, lista = '';
        $.each(outros, function(i, chave) {
            var s = porChave[chave];
            $.each(diasPorChave[chave], function(j, d) {
                if ($.inArray(d, dias) < 0) {
                    dias.push(d);
                }
            });
            contaOutros[s.andamento] = (contaOutros[s.andamento] || 0) + 1;
            lista += '<tr class="relsem-outros-item">'
                   +   '<td class="relsem-outros-nome">' + relfazEscapar(s.descricao || 'Sem descrição') + '</td>'
                   +   '<td class="relsem-sm">' + ((s.pastos && s.pastos.length) ? $.map(s.pastos, relfazEscapar).join(', ') : '–') + '</td>'
                   +   '<td class="relsem-centro">' + diasPorChave[chave].length + '</td>'
                   +   '<td class="relsem-direita">' + pilula(s.andamento) + '</td>'
                   + '</tr>';
        });
        // Situação da linha agrupada: quantos foram feitos; sem nenhum feito, a situação que mais aparece
        var resumo = '';
        $.each(situacoes, function(i, x) {
            if (!resumo && contaOutros[x.nome]) {
                resumo = pilula(x.nome, contaOutros[x.nome] + ' ' + (contaOutros[x.nome] == 1 ? x.nome.toLowerCase() : x.plural));
            }
        });

        linhas += '<tr class="relsem-outros">'
                +   '<td><i class="fas fa-ellipsis-h relsem-servico-icone" style="color: #5F5E5A;"></i>Outro · '
                +     relsemPlural(outros.length, 'serviço', 'serviços')
                +     ' <i class="fas fa-eye relsem-outros-olho" data-toggle="tooltip" data-placement="top" title="Ver os serviços"></i></td>'
                +   '<td class="relsem-sm">–</td>'
                +   '<td class="relsem-centro">' + dias.length + '</td>'
                +   '<td class="relsem-direita">' + resumo + '</td>'
                + '</tr>'
                + lista;
    }

    return '<div class="relsem-card relsem-servicos">'
         +   '<div class="relsem-topo">'
         +     '<p class="relsem-titulo"><i class="fas fa-tools"></i>Serviços da semana</p>'
         +     '<span class="relsem-sm">' + relsemPlural(total, 'serviço', 'serviços') + '</span>'
         +   '</div>'
         +   '<div class="relsem-servicos-barra">' + barra + '</div>'
         +   '<p class="relsem-sm relsem-servicos-legenda">' + legenda.join(' &nbsp; ') + '</p>'
         +   '<table class="relsem-tabela">'
         +     '<thead><tr><th>Serviço</th><th>Local</th><th class="relsem-centro">Dias</th><th class="relsem-direita">Situação no fim</th></tr></thead>'
         +     '<tbody>' + linhas + '</tbody>'
         +   '</table>'
         + '</div>';
}

function relsemCardPedidos(resumos) {
    var cores = { 'Até amanhã': '#E24B4A', 'Semana que vem': '#EF9F27', 'Manutenção de estoque': '#639922' };
    var pedidos = [], porChave = {}, dataPedido = {};

    $.each(resumos, function(i, r) {
        $.each(r.pedidos || [], function(j, p) {
            var chave = [p.tipo, p.produto, p.descricao, p.quantidade].join('|');
            if (!porChave[chave]) {
                pedidos.push(chave);
                dataPedido[chave] = r.data; // dia em que o pedido apareceu pela 1ª vez na semana
            }
            porChave[chave] = p;
        });
    });

    if (!pedidos.length) {
        return relsemCard('fas fa-shopping-cart', 'Pedidos', relsemVazio('Nenhum pedido na semana.'));
    }

    var linhas = '';
    $.each(pedidos, function(i, chave) {
        var p = porChave[chave];
        var nome = p.produto && p.produto != 'Outro' ? p.produto : (p.descricao || p.tipo);
        var sub = [p.tipo, p.quantidade].filter(function(t) { return t; }).join(' · ');
        var cor = cores[p.urgencia] || '#B4B2A9';

        linhas += relsemLinha('<span class="relsem-ponto" style="background: ' + cor + ';"></span> ' + relfazEscapar(nome)
                              + (sub ? '<br><span class="relsem-sm">' + relfazEscapar(sub) + '</span>' : ''),
                              '<span class="relsem-sm">' + relsemDdMm(dataPedido[chave]) + '</span>');
    });

    return relsemCard('fas fa-shopping-cart', 'Pedidos', linhas);
}

// Equipe: funcionário x dia (● integral, ◐ meio período, ✕ falta, – folga)
function relsemCardEquipe(dias, porData) {
    var nomes = [];
    $.each(dias, function(i, d) {
        var r = porData[d.iso];
        $.each(r && r.equipe ? r.equipe : [], function(j, f) {
            var nome = relfazDoisNomes(f.nome);
            if ($.inArray(nome, nomes) < 0) {
                nomes.push(nome);
            }
        });
    });

    if (!nomes.length) {
        return relsemCard('fas fa-users', 'Equipe', relsemVazio('Nenhum funcionário informado na semana.'));
    }

    var simbolos = {
        'Integral':        '<span class="relsem-ok">●</span>',
        'Meio Período':    '<span style="color: #854F0B;">◐</span>',
        'Falta':           '<span class="relsem-erro">✕</span>',
        'Folga Combinada': '<span class="relsem-sm">–</span>'
    };

    var grade = '<span></span>';
    $.each(dias, function(i, d) {
        grade += '<span class="relsem-sm">' + RELSEM_DIAS[d.semana].charAt(0) + '</span>';
    });

    $.each(nomes, function(i, nome) {
        grade += '<span class="relsem-nome" title="' + relfazEscapar(nome) + '">' + relfazEscapar(nome) + '</span>';
        $.each(dias, function(j, d) {
            var r = porData[d.iso];
            var marca = '<span class="relsem-sm">·</span>';
            if (r && r.tipo == 'F') {
                marca = '<span class="relsem-sm">–</span>';
            }
            else if (r) {
                $.each(r.equipe || [], function(k, f) {
                    if (relfazDoisNomes(f.nome) == nome) {
                        marca = simbolos[f.presenca] || marca;
                    }
                });
            }
            grade += marca;
        });
    });

    return relsemCard('fas fa-users', 'Equipe',
               '<div class="relsem-equipe">' + grade + '</div>'
             + '<p class="relsem-sm" style="margin: 8px 0 0;">● integral · ◐ meio período · ✕ falta · – folga</p>');
}

function relsemCardMaquinas(resumos) {
    var trator = 0, diasTrator = 0, bomba = 0, diasBomba = 0, motivos = [], chegadas = 0, saidas = 0;

    $.each(resumos, function(i, r) {
        var t = relsemMinutos(r.trator_inicio, r.trator_termino);
        if (t) {
            trator += t;
            diasTrator++;
        }
        var b = relsemMinutos(r.bomba_inicio, r.bomba_termino);
        if (b) {
            bomba += b;
            diasBomba++;
        }
        $.merge(motivos, r.trator_motivos || []);
        $.each(r.chegadas_saidas || [], function(j, m) {
            if (m.tipo == 'Saída') {
                saidas++;
            }
            else {
                chegadas++;
            }
        });
    });

    var motivo = relsemMaisComum(motivos);

    return relsemCard('fas fa-tractor', 'Máquinas e chegadas',
               relsemLinha('Trator', diasTrator ? relsemHoras(trator) + ' em ' + relsemPlural(diasTrator, 'dia', 'dias') : 'sem uso')
             + (motivo ? relsemLinha('<span class="relsem-sm">Motivo principal</span>', '<span class="relsem-sm">' + relfazEscapar(motivo) + '</span>') : '')
             + relsemLinha('Bomba d\'água', diasBomba ? relsemHoras(bomba) + ' em ' + relsemPlural(diasBomba, 'dia', 'dias') : 'sem uso')
             + relsemLinha('Chegadas / saídas', chegadas + ' / ' + saidas));
}

