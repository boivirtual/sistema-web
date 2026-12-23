-- Integração Solicitações x Trello (roteiro em docs/roteiro_solicitacoes_trello.pdf)
-- Rodar DEPOIS de 2026-12-17_tbl_solicitacao_trello.sql.
-- Aplicado no banco local 97174041604 em 2026-12-23.

-- 1) Parâmetros > Trello por Fazenda (form_tabela_trello_fazenda.php): em que lista do Trello nasce o cartão
--    de cada fazenda, a sigla (CB, PB, SH...) e o próximo número da sequência da sigla.
CREATE TABLE IF NOT EXISTS tbl_trello_fazenda (
  tbl_trello_fazenda_id int(9) unsigned zerofill NOT NULL AUTO_INCREMENT,
  tbl_trello_fazenda_fazenda int(9) unsigned zerofill NOT NULL COMMENT 'tbl_pessoa_id da fazenda',
  tbl_trello_fazenda_sigla varchar(10) COLLATE latin1_general_ci NOT NULL,
  tbl_trello_fazenda_quadro_id varchar(24) COLLATE latin1_general_ci NOT NULL COMMENT 'id do quadro no Trello',
  tbl_trello_fazenda_quadro_nome varchar(150) COLLATE latin1_general_ci NOT NULL DEFAULT '',
  tbl_trello_fazenda_lista_id varchar(24) COLLATE latin1_general_ci NOT NULL COMMENT 'id da lista de cartões novos no Trello',
  tbl_trello_fazenda_lista_nome varchar(150) COLLATE latin1_general_ci NOT NULL DEFAULT '',
  tbl_trello_fazenda_proximo_numero int(9) unsigned NOT NULL DEFAULT 1,
  tbl_trello_fazenda_incluido_em datetime NOT NULL,
  tbl_trello_fazenda_incluido_por varchar(30) COLLATE latin1_general_ci DEFAULT NULL,
  tbl_trello_fazenda_alterado_em datetime DEFAULT NULL,
  tbl_trello_fazenda_alterado_por varchar(30) COLLATE latin1_general_ci DEFAULT NULL,
  tbl_trello_fazenda_lixeira tinyint(1) NOT NULL DEFAULT 0,
  tbl_trello_fazenda_excluido_em datetime DEFAULT NULL,
  tbl_trello_fazenda_excluido_por varchar(30) COLLATE latin1_general_ci DEFAULT NULL,
  PRIMARY KEY (tbl_trello_fazenda_id),
  KEY idx_trello_fazenda_fazenda (tbl_trello_fazenda_fazenda, tbl_trello_fazenda_lixeira)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_general_ci;

-- 2) Configuração geral (uma linha só, id 1): a lista onde o cartão é encerrado (ex.: quadro COMPRAS,
--    lista FINALIZADO) e o modo teste (põe "TESTE" no título e não gasta número da sequência).
CREATE TABLE IF NOT EXISTS tbl_trello_parametro (
  tbl_trello_parametro_id tinyint(1) unsigned NOT NULL,
  tbl_trello_parametro_final_quadro_id varchar(24) COLLATE latin1_general_ci NOT NULL DEFAULT '',
  tbl_trello_parametro_final_quadro_nome varchar(150) COLLATE latin1_general_ci NOT NULL DEFAULT '',
  tbl_trello_parametro_final_lista_id varchar(24) COLLATE latin1_general_ci NOT NULL DEFAULT '',
  tbl_trello_parametro_final_lista_nome varchar(150) COLLATE latin1_general_ci NOT NULL DEFAULT '',
  tbl_trello_parametro_modo_teste tinyint(1) NOT NULL DEFAULT 1,
  tbl_trello_parametro_alterado_em datetime DEFAULT NULL,
  tbl_trello_parametro_alterado_por varchar(30) COLLATE latin1_general_ci DEFAULT NULL,
  PRIMARY KEY (tbl_trello_parametro_id)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_general_ci;

INSERT IGNORE INTO tbl_trello_parametro (tbl_trello_parametro_id, tbl_trello_parametro_modo_teste) VALUES (1, 1);

-- 3) Situação do cartão de cada solicitação (coluna "Situação" do relatório Solicitações)
--    situacao: 0 = ainda não conferido no Trello, 1 = aberto (em alguma lista), 2 = finalizado,
--              3 = arquivado no Trello, 4 = cartão não encontrado (apagado ou sem acesso)
ALTER TABLE tbl_solicitacao_trello
  ADD COLUMN tbl_solicitacao_trello_card_id varchar(24) COLLATE latin1_general_ci DEFAULT NULL
    COMMENT 'id do cartão no Trello' AFTER tbl_solicitacao_trello_link,
  ADD COLUMN tbl_solicitacao_trello_numero varchar(30) COLLATE latin1_general_ci DEFAULT NULL
    COMMENT 'sigla + número dado pelo sistema (ex.: CB 619)' AFTER tbl_solicitacao_trello_card_id,
  ADD COLUMN tbl_solicitacao_trello_situacao tinyint(1) NOT NULL DEFAULT 0 AFTER tbl_solicitacao_trello_numero,
  ADD COLUMN tbl_solicitacao_trello_quadro_nome varchar(150) COLLATE latin1_general_ci DEFAULT NULL AFTER tbl_solicitacao_trello_situacao,
  ADD COLUMN tbl_solicitacao_trello_lista_nome varchar(150) COLLATE latin1_general_ci DEFAULT NULL AFTER tbl_solicitacao_trello_quadro_nome,
  ADD COLUMN tbl_solicitacao_trello_finalizado_em datetime DEFAULT NULL AFTER tbl_solicitacao_trello_lista_nome,
  ADD COLUMN tbl_solicitacao_trello_conferido_em datetime DEFAULT NULL
    COMMENT 'última vez que a situação foi lida do Trello' AFTER tbl_solicitacao_trello_finalizado_em,
  ADD COLUMN tbl_solicitacao_trello_webhook_id varchar(24) COLLATE latin1_general_ci DEFAULT NULL
    COMMENT 'aviso automático do Trello registrado para o cartão' AFTER tbl_solicitacao_trello_conferido_em,
  ADD KEY idx_solicitacao_trello_card (tbl_solicitacao_trello_card_id);
