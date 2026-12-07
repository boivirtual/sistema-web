<?php

include "conecta_mysql.inc";

$idProduto = $_POST["idProduto"];
$query = "SELECT tbl_nutricao_mistura_unidade, tab_codigo_unidade_produtos FROM tbl_nutricao_mistura JOIN tabela_unidade_produtos ON tbl_nutricao_mistura_unidade = tab_codigo_unidade_id WHERE tbl_nutricao_mistura_codigo_id = $idProduto";

$objProduto = mysqli_query($conector, $query);
$regProduto = mysqli_fetch_object($objProduto);

echo $regProduto->tab_codigo_unidade_produtos;

?>