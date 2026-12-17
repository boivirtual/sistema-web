/* Menus de relatórios (Produtivos e Financeiros): busca que filtra os botões enquanto digita */

document.addEventListener("DOMContentLoaded", function () {
    var campo = document.getElementById("relp_busca");
    var vazio = document.getElementById("relp_vazio");
    if (!campo) return;

    // Remove acentos e deixa minúsculo, para "saude" achar "Saúde"
    function normalizar(texto) {
        return texto.toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g, "");
    }

    campo.addEventListener("input", function () {
        var termo = normalizar(campo.value.trim());
        var totalVisiveis = 0;

        document.querySelectorAll(".relp-secao").forEach(function (secao) {
            var visiveisSecao = 0;

            secao.querySelectorAll(".relp-btn").forEach(function (botao) {
                var achou = normalizar(botao.textContent).indexOf(termo) > -1;
                botao.style.display = achou ? "" : "none";
                if (achou) visiveisSecao++;
            });

            secao.style.display = visiveisSecao ? "" : "none";
            totalVisiveis += visiveisSecao;
        });

        vazio.style.display = totalVisiveis ? "none" : "block";
    });
});
