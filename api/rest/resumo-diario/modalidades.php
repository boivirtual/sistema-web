<?php
/**
 * Resumo Diário da Fazenda (aplicativo) — Seção 7, modal Pedido: as
 * modalidades de produto (tbl_modalidade_produto) para o select Tipo. Regras
 * em ResumoDiarioService::modalidadesProduto().
 *
 * Entrada — JSON no corpo do POST:
 *   bd -> nome do banco da conta (obrigatório)
 *
 * Saída: { "success": true,
 *          "modalidades": [ { "id": 1, "descricao": "NUTRIÇÃO" } ],
 *          "produtos": [ { "id": 2, "descricao": "SAL MINERAL", "modalidade": 1 } ] }
 * (produtos ativos da tbl_produto, para o select Produto da modalidade)
 */

require_once __DIR__ . "/../../entitie/ResumoDiario.php";
require_once __DIR__ . "/../../dao/ResumoDiarioDao.php";
require_once __DIR__ . "/../../service/ResumoDiarioService.php";

header('Content-Type: application/json; charset=utf-8');
mysqli_report(MYSQLI_REPORT_OFF);

$dados = json_decode(file_get_contents('php://input'), true);
if (!is_array($dados)) {
    $dados = $_POST;
}

$bd = trim((string) ($dados['bd'] ?? ''));

if ($bd === '' || !preg_match('/^\w+$/', $bd)) {
    echo json_encode(["success" => false, "message" => "Requisição inválida."]);
    exit;
}

$service = new ResumoDiarioService();
echo json_encode($service->modalidadesProduto($bd));
