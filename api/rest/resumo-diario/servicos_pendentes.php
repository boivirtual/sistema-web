<?php
/**
 * Resumo Diário da Fazenda (aplicativo) — Seção 6 (Serviços): serviços
 * "Em andamento" e "Será feito" do último resumo da fazenda antes do dia,
 * que vêm para o resumo do dia. Regras em
 * ResumoDiarioService::servicosPendentes().
 *
 * Entrada — JSON no corpo do POST:
 *   bd      -> nome do banco da conta (obrigatório)
 *   fazenda -> código da fazenda (tbl_pessoa_id) (obrigatório)
 *   data    -> dia do resumo que está sendo feito, AAAA-MM-DD (obrigatório)
 *
 * Saída: { "success": true, "data": "2026-12-03" | null,
 *          "servicos": [ { tipo, ..., andamento } ] }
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

$bd      = trim((string) ($dados['bd'] ?? ''));
$fazenda = (int) ($dados['fazenda'] ?? 0);
$dia     = DateTime::createFromFormat('!Y-m-d', (string) ($dados['data'] ?? ''));

if ($bd === '' || !preg_match('/^\w+$/', $bd) || $fazenda <= 0 || !$dia) {
    echo json_encode(["success" => false, "message" => "Requisição inválida."]);
    exit;
}

$service = new ResumoDiarioService();
echo json_encode($service->servicosPendentes($bd, $fazenda, $dia));
