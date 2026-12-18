<?php
    // Excel da tabela que está na tela (Solicitações e Saúde Animal): recebe as linhas já com a busca e a
    // ordem escolhidas pelo usuário e só monta a planilha; não consulta o banco.
    // POST "dados" (JSON): { arquivo, titulo, filtro, colunas: [ {titulo, tipo} ], linhas: [ [valor, ...], ... ] }
    //   tipo: texto, numero (1.234,56), data (dd/mm/aaaa) ou link (https://trello.com/...)
    // Chamado por js/rel_solicitacoes.js (relsolExcel) e js/rel_saude_animal.js (relsauExcel).
    @ session_start();

    if (!isset($_SESSION['id_usuario'])) {
        echo 'Sessão expirada. Entre no sistema de novo.';
        exit;
    }

    $dados = json_decode(isset($_POST['dados']) ? (string) $_POST['dados'] : '', true);

    if (!is_array($dados) || !isset($dados['colunas'], $dados['linhas'])
        || !is_array($dados['colunas']) || !is_array($dados['linhas'])
        || count($dados['colunas']) == 0 || count($dados['colunas']) > 26 || count($dados['linhas']) > 50000) {
        echo 'Dados inválidos para gerar o Excel.';
        exit;
    }

    // A PhpSpreadsheet instalada é antiga: no PHP 8 solta avisos "Deprecated" que iriam para dentro do .xlsx
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);

    require 'vendor/autoload.php';

    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\IOFactory;
    use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
    use PhpOffice\PhpSpreadsheet\Cell\DataType;
    use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelData;
    use PhpOffice\PhpSpreadsheet\Style\Alignment;
    use PhpOffice\PhpSpreadsheet\Style\Color;
    use PhpOffice\PhpSpreadsheet\Style\Fill;

    function texto_curto($valor, $limite) {
        $valor = is_scalar($valor) ? trim((string) $valor) : '';
        return mb_substr($valor, 0, $limite, 'UTF-8');
    }

    $titulo  = texto_curto(isset($dados['titulo']) ? $dados['titulo'] : '', 100);
    $filtro  = texto_curto(isset($dados['filtro']) ? $dados['filtro'] : '', 300);
    $arquivo = preg_replace('/[^a-z0-9_]/', '', strtolower(texto_curto(isset($dados['arquivo']) ? $dados['arquivo'] : '', 40)));
    if ($arquivo === '') {
        $arquivo = 'relatorio';
    }

    $colunas = array();
    foreach ($dados['colunas'] as $c) {
        $tipo = (is_array($c) && isset($c['tipo'])) ? (string) $c['tipo'] : 'texto';
        $colunas[] = array(
            'titulo' => texto_curto(is_array($c) && isset($c['titulo']) ? $c['titulo'] : '', 60),
            'tipo'   => in_array($tipo, array('texto', 'numero', 'data', 'link')) ? $tipo : 'texto'
        );
    }

    $qtde_colunas = count($colunas);
    $ultima = Coordinate::stringFromColumnIndex($qtde_colunas);

    $spreadsheet = new Spreadsheet();
    $planilha = $spreadsheet->getActiveSheet();
    $planilha->setTitle('Relatório');

    // Cabeçalho no padrão dos outros Excel do sistema: título + data na linha 1, filtro na linha 2
    $planilha->setCellValueExplicit('A1', $titulo, DataType::TYPE_STRING);
    $planilha->getStyle('A1')->getFont()->setBold(true)->setSize(13);
    $planilha->setCellValue($ultima . '1', 'Data: ' . date('d/m/Y'));
    $planilha->getStyle($ultima . '1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

    $planilha->setCellValue('A2', 'Filtro:');
    if ($qtde_colunas > 1) {
        $planilha->setCellValueExplicit('B2', $filtro, DataType::TYPE_STRING);
        $planilha->getStyle('B2')->getFont()->setColor(new Color(Color::COLOR_DARKBLUE));
    }

    // Títulos das colunas (linha 4)
    foreach ($colunas as $i => $c) {
        $planilha->setCellValueExplicit(Coordinate::stringFromColumnIndex($i + 1) . '4', $c['titulo'], DataType::TYPE_STRING);
    }
    $planilha->getStyle('A4:' . $ultima . '4')->getFont()->setBold(true);
    $planilha->getStyle('A4:' . $ultima . '4')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFBFBFBF');

    // Linhas (texto sempre gravado como texto: um "=..." digitado no app não vira fórmula)
    $linha = 5;
    foreach ($dados['linhas'] as $valores) {
        if (!is_array($valores)) {
            continue;
        }

        foreach ($colunas as $i => $c) {
            $celula = Coordinate::stringFromColumnIndex($i + 1) . $linha;
            $valor = texto_curto(isset($valores[$i]) ? $valores[$i] : '', 2000);

            if ($valor === '') {
                continue;
            }

            if ($c['tipo'] === 'numero' && preg_match('/^-?[\d.]*,?\d+$/', $valor)) {
                // formato "Geral": o Excel mostra 12 e 2,5 (com vírgula no Excel em português)
                $planilha->setCellValueExplicit($celula, (float) str_replace(',', '.', str_replace('.', '', $valor)), DataType::TYPE_NUMERIC);
            }
            elseif ($c['tipo'] === 'data' && preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', $valor, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
                $planilha->setCellValue($celula, ExcelData::formattedPHPToExcel((int) $m[3], (int) $m[2], (int) $m[1]));
                $planilha->getStyle($celula)->getNumberFormat()->setFormatCode('dd/mm/yyyy');
                $planilha->getStyle($celula)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }
            else {
                $planilha->setCellValueExplicit($celula, $valor, DataType::TYPE_STRING);
                // link do Trello: clicável na planilha
                if ($c['tipo'] === 'link' && preg_match('#^https://trello\.com/#i', $valor)) {
                    $planilha->getCell($celula)->getHyperlink()->setUrl($valor);
                    $planilha->getStyle($celula)->getFont()->setUnderline(true)->setColor(new Color(Color::COLOR_BLUE));
                }
            }
        }

        $planilha->getStyle('A' . $linha . ':' . $ultima . $linha)->getAlignment()->setVertical(Alignment::VERTICAL_TOP)->setWrapText(true);
        $linha++;
    }

    // Largura das colunas pelo conteúdo (limitada para textos longos quebrarem a linha)
    foreach ($colunas as $i => $c) {
        $maior = mb_strlen($c['titulo'], 'UTF-8');
        foreach ($dados['linhas'] as $valores) {
            if (is_array($valores) && isset($valores[$i]) && is_scalar($valores[$i])) {
                foreach (explode("\n", (string) $valores[$i]) as $parte) {
                    $maior = max($maior, mb_strlen($parte, 'UTF-8'));
                }
            }
        }
        $planilha->getColumnDimension(Coordinate::stringFromColumnIndex($i + 1))->setWidth(min(max($maior + 2, 10), 60));
    }

    $planilha->freezePane('A5');
    $spreadsheet->setActiveSheetIndex(0);

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="' . $arquivo . '.xlsx"');
    header('Cache-Control: max-age=0');
    header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
    header('Pragma: public');

    $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
    $writer->save('php://output');
    exit;
