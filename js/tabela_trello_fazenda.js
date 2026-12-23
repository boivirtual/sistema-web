/** PARÂMETROS > TRELLO POR FAZENDA (form_tabela_trello_fazenda.php)
 *  Para cada fazenda: sigla, lista do Trello onde nasce o cartão das Solicitações e próximo número da sequência.
 *  Configuração Geral: lista onde o cartão é encerrado (Finalizados) e modo teste. */

var TRELLO_TITULO = 'Trello por Fazenda';
var trelloQuadros = [];        // quadros e listas que a chave do Trello enxerga (ler_trello_quadros.php)
var trelloConectado = false;
var trelloGeral = null;        // configuração geral gravada

window.addEventListener("load", function() {
    listar_trello_fazenda();
    trello_carregar_quadros();
});

function trello_esc(texto) {
    return $('<span>').text(texto == null ? '' : String(texto)).html();
}

function listar_trello_fazenda() {
    $.post("form_lista_trello_fazenda.php", {}, function(valor) {
        $("#lista_trello_fazenda").html(valor);

        $('#tabela_trello_fazenda').DataTable({
            "responsive": true,
            "paging":   false,
            "ordering": false,
            "info":     true,
            "language": {
                "sSearch": "Busca:",
                "zeroRecords": "Nada encontrado",
                "info": "Registros encontrados: _END_",
                "infoEmpty": "Nenhum registro disponível",
                "infoFiltered": "(Filtrado de _MAX_ registros no total)"
            },
            "dom": "<'row'<'col-lg-6 col-md-6 col-sm-6'i><'col-lg-6 col-md-6 col-sm-6'f>>",
            initComplete: function() {
                $('table.dataTable').css("width", "100%");
            }
        });

        $('#tabela_trello_fazenda [data-toggle="tooltip"]').tooltip({ container: 'body' });
    });
}

// Quadros/listas do Trello e situação da ligação (aviso no topo da tela)
function trello_carregar_quadros() {
    $.post('ler_trello_quadros.php', {}, function(r) {
        var $status = $('#trello_status');

        if (!r || !r.ok) {
            $status.removeClass('alert-info alert-success').addClass('alert-danger')
                .html('<i class="fas fa-exclamation-triangle"></i> ' + trello_esc(r && r.erro ? r.erro : 'Não foi possível consultar o Trello.'));
            return;
        }

        trelloConectado = !!r.conectado;
        trelloQuadros = r.quadros || [];
        trelloGeral = r.geral || null;

        var linhas = [];
        if (trelloConectado) {
            linhas.push('<i class="fas fa-check-circle"></i> Ligado ao Trello' + (r.conta ? ' pela conta <b>' + trello_esc(r.conta) + '</b>' : '') + '.');
        } else {
            linhas.push('<i class="fas fa-exclamation-triangle"></i> Sem ligação com o Trello: ' + trello_esc(r.erro || '') +
                        ' Os cadastros podem ser consultados, mas para escolher quadros e listas a ligação precisa estar funcionando.');
        }

        if (trelloGeral && trelloGeral.final_lista_id) {
            linhas.push('<i class="fas fa-flag-checkered"></i> Cartão encerrado na lista: <b>' + trello_esc(trelloGeral.final_quadro_nome) +
                        ' <i class="fa fa-angle-right"></i> ' + trello_esc(trelloGeral.final_lista_nome) + '</b>');
        } else {
            linhas.push('<i class="fas fa-exclamation-circle"></i> Falta escolher a lista de Finalizados em <b>Configuração Geral</b>.');
        }

        if (!trelloGeral || +trelloGeral.modo_teste === 1) {
            linhas.push('<span class="trello-par-teste"><i class="fas fa-flask"></i> Modo teste LIGADO: os cartões saem com a palavra TESTE no título e não gastam número.</span>');
        }

        $status.removeClass('alert-info alert-success alert-danger alert-warning')
            .addClass(trelloConectado && trelloGeral && trelloGeral.final_lista_id ? 'alert-success' : 'alert-warning')
            .html(linhas.join('<br>'));
    }, 'json').fail(function() {
        $('#trello_status').removeClass('alert-info').addClass('alert-danger')
            .html('<i class="fas fa-exclamation-triangle"></i> Não foi possível consultar o Trello.');
    });
}

// Preenche um select de quadro (e o de lista ligado a ele). Mantém o valor gravado mesmo se a chave não enxergar.
function trello_preencher_quadro($quadro, quadroId, quadroNome, listaId, listaNome) {
    var opcoes = '<option value="">Selecione</option>';
    var achou = false;
    $.each(trelloQuadros, function(i, q) {
        achou = achou || q.id === quadroId;
        opcoes += '<option value="' + trello_esc(q.id) + '">' + trello_esc(q.nome) + '</option>';
    });
    if (quadroId && !achou) {
        opcoes += '<option value="' + trello_esc(quadroId) + '">' + trello_esc(quadroNome || quadroId) + ' (gravado)</option>';
    }
    $quadro.html(opcoes).val(quadroId || '');
    trello_preencher_lista($quadro, listaId, listaNome);
}

function trello_preencher_lista($quadro, listaId, listaNome) {
    var $lista = $($quadro.data('lista'));
    var quadroId = $quadro.val();
    var quadro = $.grep(trelloQuadros, function(q) { return q.id === quadroId; })[0];
    var opcoes = '<option value="">' + (quadroId ? 'Selecione' : 'Escolha o quadro primeiro') + '</option>';
    var achou = false;

    $.each(quadro ? quadro.listas : [], function(i, l) {
        achou = achou || l.id === listaId;
        opcoes += '<option value="' + trello_esc(l.id) + '">' + trello_esc(l.nome) + '</option>';
    });
    if (listaId && !achou) {
        opcoes += '<option value="' + trello_esc(listaId) + '">' + trello_esc(listaNome || listaId) + ' (gravado)</option>';
    }
    $lista.html(opcoes).val(listaId || '');
}

$(document).on('change', '.trello-select-quadro', function() {
    trello_preencher_lista($(this), '', '');
    trello_atualizar_exemplo();
});

$(document).on('change input', '#sigla, #proximo_numero, #lista', function() {
    trello_atualizar_exemplo();
});

// Exemplo do título do próximo cartão
function trello_atualizar_exemplo() {
    var sigla = $.trim($('#sigla').val());
    var numero = $.trim($('#proximo_numero').val());
    $('#trello_fazenda_exemplo').html(sigla && numero
        ? 'Próximo cartão: <b>' + trello_esc(sigla + ' ' + numero) + ' - DESCRIÇÃO - Resumo dd/mm/aaaa</b>'
        : '');
}

// Ícones da lista: Consultar, Editar e Enviar para lixeira (dados do registro no data-registro do <tr>)
$(document).on('click', '.trello-fazenda-acao', function(e) {
    e.preventDefault();
    $('.tooltip').remove();

    var registro = $(this).closest('tr').data('registro');
    var acao = $(this).data('acao');

    if (acao == 'consultar') {
        trello_abrir_registro(registro, 'Consultar', null);
    } else if (acao == 'editar') {
        trello_abrir_registro(registro, 'Editar', 1);
    } else {
        trello_abrir_registro(registro, 'Enviar para Lixeira', 2);
    }
});

function voltar_inclusao() {
    location.href = 'form_tabela_trello_fazenda.php';
}

function incluir_novo() {
    $("#codigo_conta").val('0');
    $("#tipo_gravacao").val(0);
    $("#fazenda").val('');
    $("#sigla").val('');
    $("#proximo_numero").val('1');
    trello_preencher_quadro($('#quadro'), '', '', '', '');
    $("#fazenda, #sigla, #proximo_numero, #quadro, #lista").prop('disabled', false);
    $("#trello_fazenda_auditoria").html('');
    trello_atualizar_exemplo();

    $('#modal_incluir .modal-title').html(TRELLO_TITULO + ' - Incluir');
    $('.confirma_gravar').html('Confirmar Inclusão').removeClass('btn-danger').addClass('btn-primary').show();
    $('.voltar_inclusao').show();
    $('.voltar').hide();
    $('#modal_incluir').modal('show');
}

// Abre o modal com o registro: Consultar (só leitura), Editar (tipo 1) ou Enviar para Lixeira (tipo 2)
function trello_abrir_registro(registro, titulo, tipo) {
    $("#codigo_conta").val(registro.id);
    $("#fazenda").val(String(registro.fazenda));
    $("#sigla").val(registro.sigla);
    $("#proximo_numero").val(registro.proximo_numero);
    trello_preencher_quadro($('#quadro'), registro.quadro_id, registro.quadro_nome, registro.lista_id, registro.lista_nome);
    $("#fazenda, #sigla, #proximo_numero, #quadro, #lista").prop('disabled', tipo !== 1);
    trello_atualizar_exemplo();

    var auditoria = 'Incluído em ' + trello_esc(registro.incluido_em) + (registro.incluido_por ? ' por ' + trello_esc(registro.incluido_por) : '');
    if (registro.alterado_em) {
        auditoria += ' · Alterado em ' + trello_esc(registro.alterado_em) + (registro.alterado_por ? ' por ' + trello_esc(registro.alterado_por) : '');
    }
    $("#trello_fazenda_auditoria").html(auditoria);

    $('#modal_incluir .modal-title').html(TRELLO_TITULO + ' - ' + titulo);

    if (tipo === null) {
        $('.confirma_gravar').hide();
    } else {
        $("#tipo_gravacao").val(tipo);
        $('.confirma_gravar').show()
            .html(tipo == 2 ? 'Enviar para Lixeira' : 'Confirmar Edição')
            .toggleClass('btn-danger', tipo == 2)
            .toggleClass('btn-primary', tipo != 2);
    }

    $('.voltar_inclusao').hide();
    $('.voltar').show();
    $('#modal_incluir').modal('show');
}

function trello_texto_opcao($select) {
    return $select.val() ? $.trim($select.find('option:selected').text().replace(/ \(gravado\)$/, '')) : '';
}

function trello_post(dados, $botao, aoGravar) {
    $botao.attr("disabled", true);
    $.ajax({
        type: "POST",
        url: 'gravar_trello_fazenda.php',
        data: dados,
        dataType: 'json',
        success: function(data) {
            $botao.attr("disabled", false);
            if (data.error) {
                $("#mensagem_erro .modal-body").html(trello_esc(data.message));
                $("#mensagem_erro").modal();
            } else if (data.success) {
                aoGravar(data);
            }
        },
        error: function() {
            $botao.attr("disabled", false);
            $("#mensagem_erro .modal-body").html('Não foi possível gravar. Verifique a conexão e tente novamente.');
            $("#mensagem_erro").modal();
        }
    });
}

function gravar_trello_fazenda() {
    var tipo_gravacao = $("#tipo_gravacao").val();

    if (tipo_gravacao == 2 && !window.confirm("Atenção! Ao confirmar enviar esse registro para lixeira, não será possível recupera-lo pelo sistema. Confirmar assim mesmo?")) {
        return;
    }

    // Campos desabilitados não vão no serialize: manda os valores explicitamente
    var dados = {
        codigo_conta:   $("#codigo_conta").val(),
        tipo_gravacao:  tipo_gravacao,
        fazenda:        $("#fazenda").val(),
        sigla:          $("#sigla").val(),
        proximo_numero: $("#proximo_numero").val(),
        quadro_id:      $("#quadro").val(),
        quadro_nome:    trello_texto_opcao($("#quadro")),
        lista_id:       $("#lista").val(),
        lista_nome:     trello_texto_opcao($("#lista"))
    };

    trello_post(dados, $(".confirma_gravar"), function(data) {
        $('#modal_incluir').modal('hide');
        var $modal = (tipo_gravacao == 0) ? $("#mensagem_retorno_inclusao") : $("#mensagem_retorno");
        $modal.find('.modal-body').html(trello_esc(data.message));
        $modal.modal();
    });
}

// Configuração Geral
function trello_abrir_geral() {
    var g = trelloGeral || {};
    trello_preencher_quadro($('#final_quadro'), g.final_quadro_id || '', g.final_quadro_nome || '', g.final_lista_id || '', g.final_lista_nome || '');
    $('#modo_teste').prop('checked', g.modo_teste === undefined || +g.modo_teste === 1);
    $('#trello_geral_auditoria').html(g.alterado_em ? 'Alterado em ' + trello_esc(g.alterado_em) + (g.alterado_por ? ' por ' + trello_esc(g.alterado_por) : '') : '');
    $('#modal_geral').modal('show');
}

function trello_gravar_geral() {
    if (!$('#modo_teste').is(':checked') &&
        !window.confirm('Atenção! Com o modo teste desligado, os cartões passam a usar os números de verdade da sequência de cada fazenda. Confirmar?')) {
        return;
    }

    trello_post({
        tipo_gravacao:     5,
        final_quadro_id:   $('#final_quadro').val(),
        final_quadro_nome: trello_texto_opcao($('#final_quadro')),
        final_lista_id:    $('#final_lista').val(),
        final_lista_nome:  trello_texto_opcao($('#final_lista')),
        modo_teste:        $('#modo_teste').is(':checked') ? 1 : 0
    }, $('#trello_gravar_geral'), function(data) {
        $('#modal_geral').modal('hide');
        $("#mensagem_retorno .modal-body").html(trello_esc(data.message));
        $("#mensagem_retorno").modal();
    });
}

$(window).resize(function() {
    trello_ajustar_campos();
});

$(document).ready(function() {
    trello_ajustar_campos();
});

function trello_ajustar_campos() {
    var $campos = $(".modal-body form .tab-content #dados .row .form-group").find('input, select');
    $campos.toggleClass('input-lg', window.innerWidth <= 991);
}
