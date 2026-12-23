-- Resumo Diário (Seção 7, Pedido): cada pedido agora pode ter o Produto
-- (select com os produtos da tbl_produto da Modalidade escolhida). Os
-- pedidos ficam em JSON no campo tbl_resumo_diario_pedidos, então o produto
-- (nome e código) vai dentro de cada pedido — só o comentário do campo muda.
-- Aplicado no banco local 97174041604 em 2026-12-07.

ALTER TABLE tbl_resumo_diario
  MODIFY tbl_resumo_diario_pedidos text
    COMMENT 'Seção 7: JSON dos pedidos (tipo = nome da modalidade, modalidade = código, produto e produto_id da tbl_produto quando houver, descricao, quantidade, urgencia, urgencia_descricao)';
