<?php
    // Lista de Parâmetros > Trello por Fazenda (form_tabela_trello_fazenda.php).
    include "conecta_mysql.inc";

    @ session_start();

    function tf_esc($texto) {
        return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
    }

    echo '<section class="panel">';
    echo '<table class="table table-striped table-advance table-hover" id="tabela_trello_fazenda">';

    echo '<thead>
            <tr>
                <th> Fazenda</th>
                <th> Sigla</th>
                <th> Lista dos Cartões Novos</th>
                <th> Próximo Número</th>
                <th><i class="icon_cogs"></i> Ações</th>
            </tr>
          </thead>';

    echo '<tbody>';

    $sql = "SELECT t.tbl_trello_fazenda_id, t.tbl_trello_fazenda_fazenda, p.tbl_pessoa_nome, t.tbl_trello_fazenda_sigla,
                   t.tbl_trello_fazenda_quadro_id, t.tbl_trello_fazenda_quadro_nome,
                   t.tbl_trello_fazenda_lista_id, t.tbl_trello_fazenda_lista_nome, t.tbl_trello_fazenda_proximo_numero,
                   t.tbl_trello_fazenda_incluido_em, t.tbl_trello_fazenda_incluido_por,
                   t.tbl_trello_fazenda_alterado_em, t.tbl_trello_fazenda_alterado_por
              FROM tbl_trello_fazenda t
              LEFT JOIN tbl_pessoa p ON p.tbl_pessoa_id = t.tbl_trello_fazenda_fazenda
             WHERE t.tbl_trello_fazenda_lixeira = 0
             ORDER BY p.tbl_pessoa_nome";
    $rs = mysqli_query($conector, $sql);

    while ($rs && ($reg = mysqli_fetch_object($rs))) {
        $registro = array(
            'id'             => $reg->tbl_trello_fazenda_id,
            'fazenda'        => (int) $reg->tbl_trello_fazenda_fazenda,
            'fazenda_nome'   => (string) $reg->tbl_pessoa_nome,
            'sigla'          => (string) $reg->tbl_trello_fazenda_sigla,
            'quadro_id'      => (string) $reg->tbl_trello_fazenda_quadro_id,
            'quadro_nome'    => (string) $reg->tbl_trello_fazenda_quadro_nome,
            'lista_id'       => (string) $reg->tbl_trello_fazenda_lista_id,
            'lista_nome'     => (string) $reg->tbl_trello_fazenda_lista_nome,
            'proximo_numero' => (int) $reg->tbl_trello_fazenda_proximo_numero,
            'incluido_em'    => $reg->tbl_trello_fazenda_incluido_em ? date('d/m/Y H:i:s', strtotime($reg->tbl_trello_fazenda_incluido_em)) : '',
            'incluido_por'   => (string) $reg->tbl_trello_fazenda_incluido_por,
            'alterado_em'    => $reg->tbl_trello_fazenda_alterado_em ? date('d/m/Y H:i:s', strtotime($reg->tbl_trello_fazenda_alterado_em)) : '',
            'alterado_por'   => (string) $reg->tbl_trello_fazenda_alterado_por
        );
        $json = tf_esc(json_encode($registro));

        echo "<tr data-registro=\"{$json}\">";
        echo "<td width='25%'>" . tf_esc($reg->tbl_pessoa_nome) . "</td>";
        echo "<td width='10%'>" . tf_esc($reg->tbl_trello_fazenda_sigla) . "</td>";
        echo "<td width='35%'>" . tf_esc($reg->tbl_trello_fazenda_quadro_nome) . " <i class='fa fa-angle-right'></i> " . tf_esc($reg->tbl_trello_fazenda_lista_nome) . "</td>";
        echo "<td width='15%'>" . tf_esc($reg->tbl_trello_fazenda_sigla . ' ' . $reg->tbl_trello_fazenda_proximo_numero) . "</td>";
        echo "<td width='15%'>";
        echo "<div class='btn-group'>";
        echo "<a class='btn trello-fazenda-acao' href='#' data-acao='consultar'><i class='icon_search' data-toggle='tooltip' data-placement='left' title='Consultar esse registro'></i></a>";
        echo "<a class='btn trello-fazenda-acao' href='#' data-acao='editar'><i class='icon_pencil' data-toggle='tooltip' data-placement='left' title='Editar esse registro'></i></a>";
        echo "<a class='btn trello-fazenda-acao' href='#' data-acao='lixeira'><i class='icon_trash_alt' data-toggle='tooltip' data-placement='left' title='Enviar para lixeira'></i></a>";
        echo "</div>";
        echo "</td>";
        echo "</tr>";
    }
    mysqli_close($conector);

    echo '</tbody>';
    echo '</table>';
    echo '</section>';
?>
