<?php

include "conecta_mysql.inc";

// Só os produtos ativos (Ativo = "N" no cadastro fica de fora; vazio conta
// como ativo).
$objProduto = mysqli_query($conector, "SELECT tbl_nutricao_mistura_codigo_id, tbl_nutricao_mistura_descricao
    FROM tbl_nutricao_mistura
    WHERE tbl_nutricao_mistura_lixeira=0 AND IFNULL(tbl_nutricao_mistura_ativo, 'S') <> 'N'");

echo "<option value='000000000'>...</option>";

while($regProduto = mysqli_fetch_object($objProduto)){
    echo"<option value='$regProduto->tbl_nutricao_mistura_codigo_id'>$regProduto->tbl_nutricao_mistura_descricao</option>";
}

?>