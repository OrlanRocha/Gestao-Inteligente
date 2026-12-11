-- Gestão Inteligente - Dados iniciais (Seed)
-- Credenciais padrão de administrador:
--   E-mail: admin@gestaointeligente.com
--   Senha:  admin123

USE `gestao_inteligente`;

INSERT IGNORE INTO `usuarios` (`id`, `nome`, `cpf`, `email`, `senha`, `perfil`, `ativo`) VALUES
(1, 'Administrador GEIN', '00000000001', 'admin@gestaointeligente.com', SHA1('admin123'), 'admin', 1),
(2, 'Mariana Silva', '11122233344', 'mariana@gestaointeligente.com', SHA1('operador123'), 'operador', 1),
(3, 'Carlos Eduardo', '55566677788', 'carlos@gestaointeligente.com', SHA1('entregador123'), 'entregador', 1);

INSERT IGNORE INTO `planos` (`id`, `nome`, `descricao`, `valor_mensal`, `recursos`, `ativo`) VALUES
(1, 'Essencial', 'Ideal para operações iniciais com controle de estoque, clientes e marcação de ponto.', 79.90, 'Controle de estoque, Marcação de ponto, Cadastro de clientes, Até 3 usuários', 1),
(2, 'Profissional', 'Inclui PDV completo, delivery, dashboards em tempo real e suporte prioritário.', 149.90, 'Tudo do Essencial, PDV e Delivery integrados, Dashboard operacional, Usuários ilimitados', 1),
(3, 'Enterprise', 'Solução completa para múltiplas filiais com gestão de assinaturas e integrações.', 249.90, 'Tudo do Profissional, Múltiplas filiais, Relatórios avançados, Suporte dedicado', 1);

INSERT IGNORE INTO `clientes` (`id`, `razao_social`, `documento`, `email`, `telefone`, `endereco`, `ativo`) VALUES
(1, 'Padaria Pão Dourado Ltda', '12345678000190', 'contato@paodourado.com.br', '(11) 98765-4321', 'Av. Paulista, 1000 - São Paulo/SP', 1),
(2, 'Mercado Bom Preço ME', '98765432000110', 'financeiro@bompreco.com.br', '(11) 97654-3210', 'Rua das Flores, 250 - Campinas/SP', 1),
(3, 'Hortifruti Vida Saudável', '45678912000155', 'compras@vidasaudavel.com.br', '(21) 99876-5432', 'Rua Visconde de Pirajá, 400 - Rio de Janeiro/RJ', 1);

INSERT IGNORE INTO `estoque` (`id`, `sku`, `descricao`, `categoria`, `quantidade`, `estoque_minimo`, `custo_medio`, `preco_venda`, `ativo`) VALUES
(1, 'BEB-001', 'Refrigerante Cola 2L', 'Bebidas', 48, 10, 5.50, 9.90, 1),
(2, 'LAN-001', 'Hambúrguer Artesanal Clássico', 'Lanches', 30, 8, 12.00, 28.90, 1),
(3, 'LAN-002', 'Combo Família (2 Burgers + Fritas + Refri)', 'Combos', 15, 5, 32.00, 69.90, 1),
(4, 'PAD-001', 'Pão Francês (Kg)', 'Padaria', 25, 10, 7.20, 14.50, 1),
(5, 'SOB-001', 'Brownie de Chocolate Belga', 'Sobremesas', 4, 6, 4.80, 12.00, 1);

INSERT IGNORE INTO `estoque_movimentacoes` (`id`, `produto_id`, `usuario_id`, `tipo`, `quantidade`, `valor_unitario`, `observacao`) VALUES
(1, 1, 1, 'entrada', 48, 5.50, 'Carga inicial de estoque'),
(2, 2, 1, 'entrada', 30, 12.00, 'Carga inicial de estoque'),
(3, 3, 1, 'entrada', 15, 32.00, 'Carga inicial de estoque'),
(4, 4, 1, 'entrada', 25, 7.20, 'Carga inicial de estoque'),
(5, 5, 1, 'entrada', 4, 4.80, 'Carga inicial de estoque');

INSERT IGNORE INTO `assinaturas` (`id`, `cliente_id`, `plano_id`, `plano`, `valor_mensal`, `status`, `inicio_vigencia`, `fim_vigencia`) VALUES
(1, 1, 2, 'Profissional', 149.90, 'ativa', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 YEAR)),
(2, 2, 1, 'Essencial', 79.90, 'ativa', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 YEAR));

INSERT IGNORE INTO `registros_ponto` (`id`, `colaborador_id`, `inicio`, `fim`, `observacao`, `status`) VALUES
(1, 2, CONCAT(CURDATE(), ' 08:00:00'), NULL, 'Turno manhã/tarde', 'aberto');

INSERT IGNORE INTO `pedidoloja` (`id`, `numero_pedido`, `cliente_id`, `usuario_id`, `motoboy_id`, `status_motoboy`, `cliente_nome`, `cliente_telefone`, `tipo`, `endereco_entrega`, `forma_pagamento`, `subtotal`, `taxa_entrega`, `desconto`, `total`, `observacao`, `status`) VALUES
(1, 'PDV-0001', 1, 1, 3, 'em_retirada', 'Padaria Pão Dourado Ltda', '(11) 98765-4321', 'delivery', 'Av. Paulista, 1000 - São Paulo/SP', 'pix', 79.80, 8.00, 0.00, 87.80, 'Entregar na recepção', 'em_retirada'),
(2, 'PDV-0002', NULL, 2, NULL, 'aguardando', 'Consumidor Final', NULL, 'balcao', NULL, 'cartao_debito', 38.80, 0.00, 0.00, 38.80, NULL, 'concluido'),
(3, 'PDV-0003', 2, 1, NULL, 'aguardando', 'Mercado Bom Preço ME', '(11) 97654-3210', 'delivery', 'Rua das Flores, 250 - Campinas/SP', 'cartao_credito', 57.80, 8.00, 0.00, 65.80, 'Tocar interfone 12', 'aberto'),
(4, 'PDV-0004', 3, 1, 3, 'em_rota', 'Hortifruti Vida Saudável', '(21) 99876-5432', 'delivery', 'Rua Visconde de Pirajá, 400 - Rio de Janeiro/RJ', 'pix', 38.80, 10.00, 0.00, 48.80, 'Sem cebola no lanche', 'saiu_entrega');

INSERT IGNORE INTO `pedido_itens` (`id`, `pedido_id`, `produto_id`, `descricao`, `quantidade`, `preco_unitario`, `subtotal`) VALUES
(1, 1, 3, 'Combo Família (2 Burgers + Fritas + Refri)', 1, 69.90, 69.90),
(2, 1, 1, 'Refrigerante Cola 2L', 1, 9.90, 9.90),
(3, 2, 2, 'Hambúrguer Artesanal Clássico', 1, 28.90, 28.90),
(4, 2, 1, 'Refrigerante Cola 2L', 1, 9.90, 9.90),
(5, 3, 2, 'Hambúrguer Artesanal Clássico', 2, 28.90, 57.80),
(6, 4, 2, 'Hambúrguer Artesanal Clássico', 1, 28.90, 28.90),
(7, 4, 1, 'Refrigerante Cola 2L', 1, 9.90, 9.90);
