-- Resumo Diário da Fazenda (aplicativo): completa a tbl_resumo_diario com
-- os dados das 9 seções (botão Finalizar da Seção 9) e os campos de
-- controle (incluído / alterado / lixeira).
--
-- A tabela já existe (criada para o "Registrar Folga"): chave primária
-- tbl_resumo_diario_id e índice único fazenda + data. Tipo 'R' = Resumo,
-- 'F' = Folga (na folga os campos das seções ficam vazios).
--
-- Listas e seleções múltiplas ficam em texto JSON.
-- Aplicado no banco local 97174041604 em 2026-11-23. Aplicar nos outros
-- bancos (teste 71746307668 e servidores) antes de publicar a API do
-- Finalizar.

ALTER TABLE tbl_resumo_diario
  -- Seção 1 — Atividades Registradas (o que o sistema mostrou e o usuário confirmou)
  ADD tbl_resumo_diario_chuva_mm decimal(8,2) DEFAULT NULL
    COMMENT 'Seção 1: chuva (mm); NULL = não choveu' AFTER tbl_resumo_diario_tipo,
  ADD tbl_resumo_diario_mudou_pasto char(1) DEFAULT NULL
    COMMENT 'Seção 1: trocou animais de pasto (S/N)' AFTER tbl_resumo_diario_chuva_mm,
  ADD tbl_resumo_diario_nutricao char(1) DEFAULT NULL
    COMMENT 'Seção 1: distribuiu nutrição (S/N)' AFTER tbl_resumo_diario_mudou_pasto,
  ADD tbl_resumo_diario_nascimentos int DEFAULT NULL
    COMMENT 'Seção 1: nascimentos lançados no dia' AFTER tbl_resumo_diario_nutricao,
  ADD tbl_resumo_diario_abortos int DEFAULT NULL
    COMMENT 'Seção 1: abortos/absorções/natimortos lançados no dia' AFTER tbl_resumo_diario_nascimentos,
  ADD tbl_resumo_diario_mortes int DEFAULT NULL
    COMMENT 'Seção 1: mortes lançadas no dia' AFTER tbl_resumo_diario_abortos,
  ADD tbl_resumo_diario_pesados int DEFAULT NULL
    COMMENT 'Seção 1/4: animais pesados no dia' AFTER tbl_resumo_diario_mortes,

  -- Seção 2 — Atividades NÃO Registradas
  ADD tbl_resumo_diario_confirmou_nao_registradas char(1) DEFAULT NULL
    COMMENT 'Seção 2: confirmou as afirmativas (S)' AFTER tbl_resumo_diario_pesados,

  -- Seção 3 — Contagem de Animais
  ADD tbl_resumo_diario_conferiu_gado char(1) DEFAULT NULL
    COMMENT 'Seção 3: T = Gado Todo, P = Parte do Gado, N = Não conferi' AFTER tbl_resumo_diario_confirmou_nao_registradas,
  ADD tbl_resumo_diario_pastos_conferidos text
    COMMENT 'Seção 3: JSON [{id, nome}] dos pastos conferidos (Parte do Gado)' AFTER tbl_resumo_diario_conferiu_gado,
  ADD tbl_resumo_diario_animais_esperados int DEFAULT NULL
    COMMENT 'Seção 3: animais esperados' AFTER tbl_resumo_diario_pastos_conferidos,
  ADD tbl_resumo_diario_animais_encontrados int DEFAULT NULL
    COMMENT 'Seção 3: animais encontrados' AFTER tbl_resumo_diario_animais_esperados,
  ADD tbl_resumo_diario_pastos_diferenca text
    COMMENT 'Seção 3: JSON [{id, nome}] dos pastos com diferença' AFTER tbl_resumo_diario_animais_encontrados,
  ADD tbl_resumo_diario_vacas_prenhas int DEFAULT NULL
    COMMENT 'Seção 3: vacas prenhas da fazenda' AFTER tbl_resumo_diario_pastos_diferenca,
  ADD tbl_resumo_diario_conferiu_prenhas char(1) DEFAULT NULL
    COMMENT 'Seção 3: conferiu as vacas prenhas (S/N)' AFTER tbl_resumo_diario_vacas_prenhas,
  ADD tbl_resumo_diario_obs_rebanho text
    COMMENT 'Seção 3: observação ou problemas sobre o rebanho' AFTER tbl_resumo_diario_conferiu_prenhas,

  -- Seção 4 — Atividades do Curral
  ADD tbl_resumo_diario_curral_atividades text
    COMMENT 'Seção 4: JSON das atividades marcadas (lotes, remedio, marcacao, desmama, descorna, nenhuma)' AFTER tbl_resumo_diario_obs_rebanho,
  ADD tbl_resumo_diario_remedios text
    COMMENT 'Seção 4: JSON do modal Aplicação de Remédio(s)' AFTER tbl_resumo_diario_curral_atividades,
  ADD tbl_resumo_diario_curral_outras text
    COMMENT 'Seção 4: outras atividades ou observações' AFTER tbl_resumo_diario_remedios,

  -- Seção 5 — Nutrição e Misturas
  ADD tbl_resumo_diario_nenhuma_mistura char(1) DEFAULT NULL
    COMMENT 'Seção 5: Nenhuma Mistura feita hoje (S)' AFTER tbl_resumo_diario_curral_outras,
  ADD tbl_resumo_diario_misturas text
    COMMENT 'Seção 5: JSON das misturas (produtos e quantidades)' AFTER tbl_resumo_diario_nenhuma_mistura,

  -- Seção 6 — Serviços
  ADD tbl_resumo_diario_nenhum_servico char(1) DEFAULT NULL
    COMMENT 'Seção 6: Nenhum serviço necessário hoje (S)' AFTER tbl_resumo_diario_misturas,
  ADD tbl_resumo_diario_servicos text
    COMMENT 'Seção 6: JSON dos serviços (tipo, ações, tipo de limpeza, máquina, pastos, descrição, andamento)' AFTER tbl_resumo_diario_nenhum_servico,

  -- Seção 7 — Solicitação de Produtos
  ADD tbl_resumo_diario_nenhuma_solicitacao char(1) DEFAULT NULL
    COMMENT 'Seção 7: Nenhuma solicitação hoje (S)' AFTER tbl_resumo_diario_servicos,
  ADD tbl_resumo_diario_pedidos text
    COMMENT 'Seção 7: JSON dos pedidos (tipo, descrição, quantidade, urgência)' AFTER tbl_resumo_diario_nenhuma_solicitacao,

  -- Seção 8 — Chegada e Saída de Produtos
  ADD tbl_resumo_diario_nenhuma_chegada_saida char(1) DEFAULT NULL
    COMMENT 'Seção 8: Nenhuma Chegada/Saída hoje (S)' AFTER tbl_resumo_diario_pedidos,
  ADD tbl_resumo_diario_chegadas_saidas text
    COMMENT 'Seção 8: JSON das chegadas e saídas (tipo, de onde veio/para onde foi, produtos)' AFTER tbl_resumo_diario_nenhuma_chegada_saida,

  -- Seção 9 — Fechamento
  ADD tbl_resumo_diario_trator_inicio time DEFAULT NULL
    COMMENT 'Seção 9: uso do trator - início' AFTER tbl_resumo_diario_chegadas_saidas,
  ADD tbl_resumo_diario_trator_termino time DEFAULT NULL
    COMMENT 'Seção 9: uso do trator - término' AFTER tbl_resumo_diario_trator_inicio,
  ADD tbl_resumo_diario_trator_motivos text
    COMMENT 'Seção 9: JSON dos motivos do uso do trator' AFTER tbl_resumo_diario_trator_termino,
  ADD tbl_resumo_diario_trator_outros_motivos varchar(255) DEFAULT NULL
    COMMENT 'Seção 9: descrição dos outros motivos' AFTER tbl_resumo_diario_trator_motivos,
  ADD tbl_resumo_diario_bomba_inicio time DEFAULT NULL
    COMMENT 'Seção 9: bomba d''água - início' AFTER tbl_resumo_diario_trator_outros_motivos,
  ADD tbl_resumo_diario_bomba_termino time DEFAULT NULL
    COMMENT 'Seção 9: bomba d''água - término' AFTER tbl_resumo_diario_bomba_inicio,
  ADD tbl_resumo_diario_equipe text
    COMMENT 'Seção 9: JSON da equipe do dia [{id, nome, presenca}]' AFTER tbl_resumo_diario_bomba_termino,
  ADD tbl_resumo_diario_obs_gerais text
    COMMENT 'Seção 9: observações gerais do dia' AFTER tbl_resumo_diario_equipe,

  -- Controle: o incluído em vai para o fim, junto com os outros
  MODIFY tbl_resumo_diario_incluido_em datetime DEFAULT NULL
    COMMENT 'Incluído em' AFTER tbl_resumo_diario_obs_gerais;

-- o usuário que gravou passa a ser o "incluído por" (padrão do sistema)
ALTER TABLE tbl_resumo_diario
  CHANGE tbl_resumo_diario_usuario tbl_resumo_diario_incluido_por varchar(30)
    CHARACTER SET latin1 COLLATE latin1_general_ci DEFAULT NULL
    COMMENT 'Incluído por' AFTER tbl_resumo_diario_incluido_em,
  ADD tbl_resumo_diario_alterado_em datetime DEFAULT NULL
    COMMENT 'Alterado em' AFTER tbl_resumo_diario_incluido_por,
  ADD tbl_resumo_diario_alterado_por varchar(30) DEFAULT NULL
    COMMENT 'Alterado por' AFTER tbl_resumo_diario_alterado_em,
  ADD tbl_resumo_diario_lixeira_em datetime DEFAULT NULL
    COMMENT 'Excluído em' AFTER tbl_resumo_diario_alterado_por,
  ADD tbl_resumo_diario_lixeira_por varchar(30) DEFAULT NULL
    COMMENT 'Excluído por' AFTER tbl_resumo_diario_lixeira_em,
  ADD tbl_resumo_diario_lixeira tinyint(1) NOT NULL DEFAULT 0
    COMMENT 'Lixeira: 0 = ativo, 1 = excluído' AFTER tbl_resumo_diario_lixeira_por;
