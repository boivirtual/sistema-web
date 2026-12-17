/* Relatórios Produtivos: busca que filtra os cartões enquanto digita */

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

            secao.querySelectorAll(".relp-col").forEach(function (col) {
                // Busca no nome e também na descrição do tooltip
                // (o Bootstrap move o title para data-original-title)
                var card = col.querySelector(".relp-card");
                var desc = card ? (card.getAttribute("data-original-title") || card.getAttribute("title") || "") : "";
                var achou = normalizar(col.textContent + " " + desc).indexOf(termo) > -1;
                col.style.display = achou ? "" : "none";
                if (achou) visiveisSecao++;
            });

            secao.style.display = visiveisSecao ? "" : "none";
            totalVisiveis += visiveisSecao;
        });

        vazio.style.display = totalVisiveis ? "none" : "block";
    });
});
