-- NULL identifica itens antigos, sem histórico individual de consumo.
ALTER TABLE pedido_itens ADD COLUMN IF NOT EXISTS consumo_json TEXT NULL;
ALTER TABLE pedidoloja ADD COLUMN IF NOT EXISTS cupom_id INT UNSIGNED NULL;
