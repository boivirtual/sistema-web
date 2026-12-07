<?php
/**
 * Resumo Diário da Fazenda (aplicativo) — Seção 5, modal Mistura(s): os
 * produtos da Modalidade 1 - Nutrição (ativos) que podem entrar na mistura.
 * Regras em ResumoDiarioService::produtosMistura().
 *
 * Entrada — JSON no corpo do POST:
 *   bd -> nome do banco da conta (obrigatório)
 *
 * Saída: { "success": true,
 *          "produtos": [ { "id": 12, "descricao": "SAL MINERAL", "unidade": "KG" } ] }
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
echo json_encode($service->produtosMistura($bd));
