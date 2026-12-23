/** PARÂMETROS > DIAS ESPERADOS DE TRABALHO (form_tabela_dias_esperados.php)
 *  Quantos dias de trabalho são esperados em cada mês/ano; aparece no Resumo Mensal de Horas Trabalhadas. */

var DIAS_ESPERADOS_TITULO = 'Dias Esperados de Trabalho';

window.addEventListener("load", function() {
    listar_dias_esperados();
});

function listar_dias_esperados() {
    $.post("form_lista_dias_esperados.php", {}, function(valor) {
        $("#lista_dias_esperados").html(valor);

        $('#tabela_dias_esperados').DataTable({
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

        $('#tabela_dias_esperados [data-toggle="tooltip"]').tooltip({ container: 'body' });
    });
}

// Ícones da lista: Consultar, Editar e Enviar para lixeira (dados do registro no data-registro do <tr>)
$(document).on('click', '.dias-esperados-acao', function(e) {
    e.preventDefault();
    $('.tooltip').remove();

    var registro = $(this).closest('tr').data('registro');
    var acao = $(this).data('acao');

    if (acao == 'consultar') {
        dias_esperados_abrir(registro, 'Consultar', null);
    } else if (acao == 'editar') {
        dias_esperados_abrir(registro, 'Editar', 1);
    } else {
        dias_esperados_abrir(registro, 'Enviar para Lixeira', 2);
    }
});

function voltar_inclusao() {
    location.href = 'form_tabela_dias_esperados.php';
}

function incluir_novo() {
    var hoje = new Date();

    $("#codigo_conta").val('0');
    $("#tipo_gravacao").val(0);
    $("#ano").val(hoje.getFullYear());
    $("#mes").val('');
    $("#dias").val('');
    $("#ano, #mes, #dias").prop('disabled', false);
    $("#dias_esperados_auditoria").html('');

    $('#modal_incluir .modal-title').html(DIAS_ESPERADOS_TITULO + ' - Incluir');
    $('.confirma_gravar').html('Confirmar Inclusão').removeClass('btn-danger').addClass('btn-primary').show();
    $('.voltar_inclusao').show();
    $('.voltar').hide();
    $('#modal_incluir').modal('show');
}

// Abre o modal com o registro: Consultar (só leitura), Editar (tipo 1) ou Enviar para Lixeira (tipo 2)
function dias_esperados_abrir(registro, titulo, tipo) {
    $("#codigo_conta").val(registro.id);
    $("#ano").val(registro.ano);
    $("#mes").val(String(registro.mes));
    $("#dias").val(registro.dias);
    $("#ano, #mes, #dias").prop('disabled', tipo !== 1);

    var auditoria = 'Incluído em ' + registro.incluido_em + (registro.incluido_por ? ' por ' + $('<span>').text(registro.incluido_por).html() : '');
    if (registro.alterado_em) {
        auditoria += ' · Alterado em ' + registro.alterado_em + (registro.alterado_por ? ' por ' + $('<span>').text(registro.alterado_por).html() : '');
    }
    $("#dias_esperados_auditoria").html(auditoria);

    $('#modal_incluir .modal-title').html(DIAS_ESPERADOS_TITULO + ' - ' + titulo);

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

function gravar_dias_esperados() {
    var tipo_gravacao = $("#tipo_gravacao").val();

    if (tipo_gravacao == 2 && !window.confirm("Atenção! Ao confirmar enviar esse registro para lixeira, não será possível recupera-lo pelo sistema. Confirmar assim mesmo?")) {
        return;
    }

    // Campos desabilitados não vão no serialize: manda os valores explicitamente
    var dados = {
        codigo_conta:  $("#codigo_conta").val(),
        tipo_gravacao: tipo_gravacao,
        ano:  $("#ano").val(),
        mes:  $("#mes").val(),
        dias: $("#dias").val()
    };

    $(".confirma_gravar").attr("disabled", true);

    $.ajax({
        type: "POST",
        url: 'gravar_dias_esperados.php',
        data: dados,
        dataType: 'json',
        success: function(data) {
            $(".confirma_gravar").attr("disabled", false);
            if (data.error) {
                $("#mensagem_erro .modal-body").html(data.message);
                $("#mensagem_erro").modal();
            } else if (data.success) {
                var $modal = (tipo_gravacao == 0) ? $("#mensagem_retorno_inclusao") : $("#mensagem_retorno");
                $modal.find('.modal-body').html(data.message);
                $modal.modal();
            }
        },
        error: function() {
            $(".confirma_gravar").attr("disabled", false);
            $("#mensagem_erro .modal-body").html('Não foi possível gravar. Verifique a conexão e tente novamente.');
            $("#mensagem_erro").modal();
        }
    });
}

$(window).resize(function() {
    dias_esperados_ajustar_campos();
});

$(document).ready(function() {
    dias_esperados_ajustar_campos();
});

function dias_esperados_ajustar_campos() {
    var $campos = $(".modal-body form .tab-content #dados .row .form-group").find('input, select');
    $campos.toggleClass('input-lg', window.innerWidth <= 991);
}
