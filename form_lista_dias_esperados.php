<?php
    // Lista de Parâmetros > Dias Esperados de Trabalho (form_tabela_dias_esperados.php).
    // Do ano mais recente para o mais antigo, e dentro do ano de janeiro a dezembro.
    include "conecta_mysql.inc";

    @ session_start();

    $meses = array(1 => 'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho',
                   'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro');

    function de_esc($texto) {
        return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
    }

    echo '<section class="panel">';
    echo '<table class="table table-striped table-advance table-hover" id="tabela_dias_esperados">';

    echo '<thead>
            <tr>
                <th> Ano</th>
                <th> Mês</th>
                <th> Dias Esperados</th>
                <th><i class="icon_cogs"></i> Ações</th>
            </tr>
          </thead>';

    echo '<tbody>';

    $sql = "SELECT tbl_dias_esperados_id, tbl_dias_esperados_ano, tbl_dias_esperados_mes, tbl_dias_esperados_dias,
                   tbl_dias_esperados_incluido_em, tbl_dias_esperados_incluido_por,
                   tbl_dias_esperados_alterado_em, tbl_dias_esperados_alterado_por
              FROM tbl_dias_esperados
             WHERE tbl_dias_esperados_lixeira = 0
             ORDER BY tbl_dias_esperados_ano DESC, tbl_dias_esperados_mes";
    $rs = mysqli_query($conector, $sql);

    while ($reg = mysqli_fetch_object($rs)) {
        $mes = (int) $reg->tbl_dias_esperados_mes;
        $incluido_em = $reg->tbl_dias_esperados_incluido_em ? date('d/m/Y H:i:s', strtotime($reg->tbl_dias_esperados_incluido_em)) : '';
        $alterado_em = $reg->tbl_dias_esperados_alterado_em ? date('d/m/Y H:i:s', strtotime($reg->tbl_dias_esperados_alterado_em)) : '';

        // Dados do registro para os modais (Consultar, Editar, Lixeira), em JSON no atributo data-registro
        $registro = array(
            'id'           => $reg->tbl_dias_esperados_id,
            'ano'          => (int) $reg->tbl_dias_esperados_ano,
            'mes'          => $mes,
            'dias'         => (int) $reg->tbl_dias_esperados_dias,
            'incluido_em'  => $incluido_em,
            'incluido_por' => (string) $reg->tbl_dias_esperados_incluido_por,
            'alterado_em'  => $alterado_em,
            'alterado_por' => (string) $reg->tbl_dias_esperados_alterado_por
        );
        $json = de_esc(json_encode($registro));

        echo "<tr data-registro=\"{$json}\">";
        echo "<td width='15%'>" . (int) $reg->tbl_dias_esperados_ano . "</td>";
        echo "<td width='25%'>" . de_esc(isset($meses[$mes]) ? $meses[$mes] : $mes) . "</td>";
        echo "<td width='20%'>" . (int) $reg->tbl_dias_esperados_dias . "</td>";
        echo "<td width='15%'>";
        echo "<div class='btn-group'>";
        echo "<a class='btn dias-esperados-acao' href='#' data-acao='consultar'><i class='icon_search' data-toggle='tooltip' data-placement='left' title='Consultar esse registro'></i></a>";
        echo "<a class='btn dias-esperados-acao' href='#' data-acao='editar'><i class='icon_pencil' data-toggle='tooltip' data-placement='left' title='Editar esse registro'></i></a>";
        echo "<a class='btn dias-esperados-acao' href='#' data-acao='lixeira'><i class='icon_trash_alt' data-toggle='tooltip' data-placement='left' title='Enviar para lixeira'></i></a>";
        echo "</div>";
        echo "</td>";
        echo "</tr>";
    }
    mysqli_close($conector);

    echo '</tbody>';
    echo '</table>';
    echo '</section>';
?>
