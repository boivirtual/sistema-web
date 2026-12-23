-- Solicitações (form_rel_solicitacoes.php): link do card do Trello de cada
-- pedido do Resumo Diário (Seção 7, campo JSON tbl_resumo_diario_pedidos).
-- Cada pedido tem um código único "uuid" dentro do JSON (gerado pelo app;
-- pedidos antigos recebem o uuid quando o link é gravado na web). A ligação
-- pedido <-> link é por esse uuid, então o link não se perde quando o app
-- regrava o resumo ("Alterar Resumo"). Pedido com link não pode ser excluído
-- no app (a API devolve o pedido se ele sumir da lista).
-- Aplicado no banco local 97174041604 em 2026-12-17.

CREATE TABLE IF NOT EXISTS tbl_solicitacao_trello (
  tbl_solicitacao_trello_id int(9) unsigned zerofill NOT NULL AUTO_INCREMENT,
  tbl_solicitacao_trello_uuid varchar(36) COLLATE latin1_general_ci NOT NULL
    COMMENT 'uuid do pedido dentro do JSON tbl_resumo_diario_pedidos',
  tbl_solicitacao_trello_resumo int(9) unsigned zerofill NOT NULL
    COMMENT 'tbl_resumo_diario_id de onde veio o pedido',
  tbl_solicitacao_trello_fazenda int(9) unsigned zerofill NOT NULL,
  tbl_solicitacao_trello_descricao varchar(500) COLLATE latin1_general_ci DEFAULT NULL
    COMMENT 'cópia da descrição do pedido quando o link foi gravado (conferência)',
  tbl_solicitacao_trello_link varchar(500) COLLATE latin1_general_ci NOT NULL,
  tbl_solicitacao_trello_incluido_em datetime NOT NULL,
  tbl_solicitacao_trello_incluido_por varchar(30) COLLATE latin1_general_ci DEFAULT NULL,
  tbl_solicitacao_trello_lixeira tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (tbl_solicitacao_trello_id),
  UNIQUE KEY uk_solicitacao_trello_uuid (tbl_solicitacao_trello_uuid),
  KEY idx_solicitacao_trello_resumo (tbl_solicitacao_trello_resumo)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_general_ci;
