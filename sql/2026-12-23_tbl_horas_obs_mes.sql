-- Horas Trabalhadas (form_rel_horas_trabalhadas.php), Resumo Mensal: coluna "Obs do Mês",
-- digitada direto na célula e gravada ao sair dela (gravar_rel_horas_obs_mes.php).
-- Uma observação por fazenda + funcionário + mês/ano. O funcionário é o "id" do JSON
-- tbl_resumo_diario_equipe (gravado pelo app); sem id, a ligação é pelo nome (id 0).
-- Texto vazio manda a observação para a lixeira lógica.
-- Texto em utf8mb4; como a conexão do sistema é utf8 de 3 bytes, a gravação tira emoji e símbolos de 4 bytes.
-- Aplicado no banco local 97174041604 em 2026-12-23.

CREATE TABLE IF NOT EXISTS tbl_horas_obs_mes (
  tbl_horas_obs_mes_id int(9) unsigned zerofill NOT NULL AUTO_INCREMENT,
  tbl_horas_obs_mes_fazenda int(9) unsigned zerofill NOT NULL COMMENT 'tbl_pessoa_id da fazenda',
  tbl_horas_obs_mes_funcionario int(9) unsigned NOT NULL DEFAULT 0 COMMENT 'id do funcionário no JSON da equipe (0 = sem id, liga pelo nome)',
  tbl_horas_obs_mes_funcionario_nome varchar(100) COLLATE latin1_general_ci NOT NULL DEFAULT ''
    COMMENT 'nome mostrado no relatório quando a observação foi gravada (conferência)',
  tbl_horas_obs_mes_ano smallint(4) unsigned NOT NULL,
  tbl_horas_obs_mes_mes tinyint(2) unsigned NOT NULL COMMENT '1 a 12',
  tbl_horas_obs_mes_texto varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  tbl_horas_obs_mes_incluido_em datetime NOT NULL,
  tbl_horas_obs_mes_incluido_por varchar(30) COLLATE latin1_general_ci DEFAULT NULL,
  tbl_horas_obs_mes_alterado_em datetime DEFAULT NULL,
  tbl_horas_obs_mes_alterado_por varchar(30) COLLATE latin1_general_ci DEFAULT NULL,
  tbl_horas_obs_mes_lixeira tinyint(1) NOT NULL DEFAULT 0,
  tbl_horas_obs_mes_excluido_em datetime DEFAULT NULL,
  tbl_horas_obs_mes_excluido_por varchar(30) COLLATE latin1_general_ci DEFAULT NULL,
  PRIMARY KEY (tbl_horas_obs_mes_id),
  KEY idx_horas_obs_mes_periodo (tbl_horas_obs_mes_ano, tbl_horas_obs_mes_mes, tbl_horas_obs_mes_fazenda, tbl_horas_obs_mes_lixeira)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_general_ci;
