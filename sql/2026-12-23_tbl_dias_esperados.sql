-- Parâmetros > Dias Esperados de Trabalho (form_tabela_dias_esperados.php)
-- Quantos dias de trabalho são esperados em cada mês/ano. Usado na coluna
-- "Total de Dias Esperados" do Resumo Mensal do relatório Horas Trabalhadas
-- (form_rel_horas_trabalhadas.php). O usuário cadastra os meses de cada ano.
-- Um mês/ano só pode ter um registro ativo (conferido em gravar_dias_esperados.php,
-- porque a lixeira é lógica e um índice único bloquearia recadastrar o que foi para a lixeira).
-- Aplicado no banco local 97174041604 em 2026-12-23.

CREATE TABLE IF NOT EXISTS tbl_dias_esperados (
  tbl_dias_esperados_id int(9) unsigned zerofill NOT NULL AUTO_INCREMENT,
  tbl_dias_esperados_ano smallint(4) unsigned NOT NULL,
  tbl_dias_esperados_mes tinyint(2) unsigned NOT NULL COMMENT '1 a 12',
  tbl_dias_esperados_dias tinyint(2) unsigned NOT NULL COMMENT 'dias de trabalho esperados no mês (1 a 31)',
  tbl_dias_esperados_incluido_em datetime NOT NULL,
  tbl_dias_esperados_incluido_por varchar(30) COLLATE latin1_general_ci DEFAULT NULL,
  tbl_dias_esperados_alterado_em datetime DEFAULT NULL,
  tbl_dias_esperados_alterado_por varchar(30) COLLATE latin1_general_ci DEFAULT NULL,
  tbl_dias_esperados_lixeira tinyint(1) NOT NULL DEFAULT 0,
  tbl_dias_esperados_excluido_em datetime DEFAULT NULL,
  tbl_dias_esperados_excluido_por varchar(30) COLLATE latin1_general_ci DEFAULT NULL,
  PRIMARY KEY (tbl_dias_esperados_id),
  KEY idx_dias_esperados_ano_mes (tbl_dias_esperados_ano, tbl_dias_esperados_mes, tbl_dias_esperados_lixeira)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_general_ci;
