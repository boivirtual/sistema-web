-- =====================================================================
-- Cria tbl_nutricao_mistura como cópia de tbl_produto (estrutura + dados)
-- Campos renomeados de tbl_produto_* para tbl_nutricao_mistura_*
-- Rodar em CADA banco de cliente (selecione o banco antes de executar).
-- Compatível com MySQL 5.7 / MariaDB (usa CHANGE em vez de RENAME COLUMN).
-- =====================================================================

CREATE TABLE IF NOT EXISTS `tbl_nutricao_mistura` (
  `tbl_nutricao_mistura_codigo_id` int(9) unsigned zerofill NOT NULL AUTO_INCREMENT,
  `tbl_nutricao_mistura_codigo_modalidade` int(3) unsigned zerofill DEFAULT NULL,
  `tbl_nutricao_mistura_codigo_generico` int(3) unsigned zerofill DEFAULT NULL,
  `tbl_nutricao_mistura_complemento_descricao` varchar(60) CHARACTER SET latin1 COLLATE latin1_general_ci DEFAULT NULL,
  `tbl_nutricao_mistura_descricao` varchar(150) CHARACTER SET latin1 COLLATE latin1_general_ci DEFAULT NULL,
  `tbl_nutricao_mistura_apresentacao` int(3) unsigned zerofill DEFAULT NULL,
  `tbl_nutricao_mistura_qtd_unidade` decimal(10,3) DEFAULT NULL,
  `tbl_nutricao_mistura_unidade` int(3) unsigned zerofill DEFAULT NULL,
  `tbl_nutricao_mistura_codigo_fabricante` int(9) unsigned zerofill DEFAULT NULL,
  `tbl_nutricao_mistura_referencia_fornecedor` varchar(20) CHARACTER SET latin1 COLLATE latin1_general_ci DEFAULT NULL,
  `tbl_nutricao_mistura_estoque` decimal(13,2) DEFAULT NULL,
  `tbl_nutricao_mistura_estoque_atual` decimal(13,2) DEFAULT NULL,
  `tbl_nutricao_mistura_observacao` text CHARACTER SET latin1 COLLATE latin1_general_ci,
  `tbl_nutricao_mistura_incluido_em` datetime DEFAULT NULL,
  `tbl_nutricao_mistura_incluido_por` varchar(30) CHARACTER SET latin1 COLLATE latin1_general_ci DEFAULT NULL,
  `tbl_nutricao_mistura_alterado_em` datetime DEFAULT NULL,
  `tbl_nutricao_mistura_alterado_por` varchar(30) CHARACTER SET latin1 COLLATE latin1_general_ci DEFAULT NULL,
  `tbl_nutricao_mistura_lixeira` tinyint(1) DEFAULT NULL,
  `tbl_nutricao_mistura_lixeira_em` datetime DEFAULT NULL,
  `tbl_nutricao_mistura_lixeira_por` varchar(30) CHARACTER SET latin1 COLLATE latin1_general_ci DEFAULT NULL,
  `tbl_nutricao_mistura_ativo` char(1) CHARACTER SET latin1 COLLATE latin1_general_ci NOT NULL DEFAULT 'S',
  PRIMARY KEY (`tbl_nutricao_mistura_codigo_id`),
  KEY `animal_nome` (`tbl_nutricao_mistura_descricao`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_general_ci;

INSERT INTO `tbl_nutricao_mistura` (
  `tbl_nutricao_mistura_codigo_id`,
  `tbl_nutricao_mistura_codigo_modalidade`,
  `tbl_nutricao_mistura_codigo_generico`,
  `tbl_nutricao_mistura_complemento_descricao`,
  `tbl_nutricao_mistura_descricao`,
  `tbl_nutricao_mistura_apresentacao`,
  `tbl_nutricao_mistura_qtd_unidade`,
  `tbl_nutricao_mistura_unidade`,
  `tbl_nutricao_mistura_codigo_fabricante`,
  `tbl_nutricao_mistura_referencia_fornecedor`,
  `tbl_nutricao_mistura_estoque`,
  `tbl_nutricao_mistura_estoque_atual`,
  `tbl_nutricao_mistura_observacao`,
  `tbl_nutricao_mistura_incluido_em`,
  `tbl_nutricao_mistura_incluido_por`,
  `tbl_nutricao_mistura_alterado_em`,
  `tbl_nutricao_mistura_alterado_por`,
  `tbl_nutricao_mistura_lixeira`,
  `tbl_nutricao_mistura_lixeira_em`,
  `tbl_nutricao_mistura_lixeira_por`,
  `tbl_nutricao_mistura_ativo`
)
SELECT
  `tbl_produto_codigo_id`,
  `tbl_produto_codigo_modalidade`,
  `tbl_produto_codigo_generico`,
  `tbl_produto_complemento_descricao`,
  `tbl_produto_descricao`,
  `tbl_produto_apresentacao`,
  `tbl_produto_qtd_unidade`,
  `tbl_produto_unidade`,
  `tbl_produto_codigo_fabricante`,
  `tbl_produto_referencia_fornecedor`,
  `tbl_produto_estoque`,
  `tbl_produto_estoque_atual`,
  `tbl_produto_observacao`,
  `tbl_produto_incluido_em`,
  `tbl_produto_incluido_por`,
  `tbl_produto_alterado_em`,
  `tbl_produto_alterado_por`,
  `tbl_produto_lixeira`,
  `tbl_produto_lixeira_em`,
  `tbl_produto_lixeira_por`,
  `tbl_produto_ativo`
FROM `tbl_produto`
WHERE NOT EXISTS (SELECT 1 FROM `tbl_nutricao_mistura` LIMIT 1);

-- Próximo código livre: depois do maior código já usado em tbl_produto,
-- tbl_nutricao_mistura e tbl_produto_estoque (há estoque "sobrando" de
-- produtos apagados; sem isso a inclusão de Mistura nova dá
-- "Duplicate entry ... tbl_produto_estoque.PRIMARY").
SET @proximo_codigo = GREATEST(
  IFNULL((SELECT MAX(`tbl_produto_codigo_id`) FROM `tbl_produto`), 0),
  IFNULL((SELECT MAX(`tbl_nutricao_mistura_codigo_id`) FROM `tbl_nutricao_mistura`), 0),
  IFNULL((SELECT MAX(`tbl_produto_estoque_codigo_id`) FROM `tbl_produto_estoque`), 0)
) + 1;
SET @sql_auto = CONCAT('ALTER TABLE `tbl_nutricao_mistura` AUTO_INCREMENT = ', @proximo_codigo);
PREPARE stmt_auto FROM @sql_auto;
EXECUTE stmt_auto;
DEALLOCATE PREPARE stmt_auto;
