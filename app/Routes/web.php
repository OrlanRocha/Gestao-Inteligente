<?php

declare(strict_types=1);

use App\Core\Router;

return static function (Router $router): void {
    $router->add('POST', '/webhooks/mercadopago/{conta}/{ambiente}', 'PagamentoController@webhook');
    $router->add('GET', '/pagar/{chave}', 'PagamentoController@pagina');
    $router->add('POST', '/pagar/{chave}', 'PagamentoController@pagina');
    $router->add('POST', '/pagamentos/reembolsar', 'PagamentoController@reembolsar', auth: true, roles: ['admin','dono']);
    $router->add('POST', '/meu-plano/recorrencia', 'PagamentoController@recorrencia', auth: true, roles: ['admin','dono']);
    $router->add('POST', '/pagamentos/beneficio', 'PagamentoController@beneficio', auth: true, roles: ['admin']);
    $router->add('POST', '/meu-plano/ciclo', 'PagamentoController@ciclo', auth: true, roles: ['admin','dono']);
    $router->add('POST', '/pagamentos/regua', 'PagamentoController@regua', auth: true, roles: ['admin']);
    $router->add('GET', '/pagamentos/central', 'PagamentoController@central', auth: true, roles: ['admin','dono']);
    $router->add('GET', '/pagamentos', 'PagamentoController@painel', auth: true, roles: ['admin','dono']);
    $router->add('POST', '/pagamentos', 'PagamentoController@configurar', auth: true, roles: ['admin','dono']);
    $router->add('POST', '/pos/{id}/cobranca', 'PagamentoController@venda', auth: true, permission: 'pos');
    $router->add('POST', '/lojistas/{id}/cobrar', 'PagamentoController@plano', auth: true, roles: ['admin']);

    // Rotas públicas amigáveis
    $router->add('GET', '/', 'HomeController@index');
    $router->add('GET', '/inicio', 'HomeController@index');
    $router->add('POST', '/meu-plano/filiais', 'PlanoController@filial', auth: true, roles: ['admin','dono'], permission: 'meu_plano');
    $router->add('GET', '/planos/recursos', 'PlanoController@recursos', auth: true, roles: ['admin']);
    $router->add('POST', '/planos/recursos', 'PlanoController@salvar', auth: true, roles: ['admin']);
    $router->add('GET', '/planos', 'PlanoController@index');
    $router->add('GET', '/loja', 'LojaController@index');
    $router->add('POST', '/loja/cliente/verificar', 'LojaController@verificarTelefone');
    $router->add('POST', '/loja/cliente/confirmar-codigo', 'LojaController@confirmarCodigo');
    $router->add('POST', '/loja/endereco-por-gps', 'LojaController@enderecoPorGps');
    $router->add('POST', '/loja/calcular-frete', 'LojaController@calcularFrete');
    $router->add('POST', '/loja/validar-cupom', 'LojaController@validarCupom');
    $router->add('POST', '/loja/pedido', 'LojaController@pedir');
    $router->add('POST', '/loja/meus-pedidos', 'LojaController@meusPedidos');
    $router->add('GET', '/loja/pedido/{codigo}', 'LojaController@acompanhar');
    $router->add('GET', '/loja/pedido/{codigo}/status', 'LojaController@statusPedido');
    $router->add('POST', '/contato', 'MensagemController@enviarContato');

    // Auto-Instalador & Manutenção Guiada (público antes de travar; restrito a Super Admin após travar)
    $router->add('GET', '/instalador', 'InstallerController@index');
    $router->add('POST', '/instalador/testar-banco', 'InstallerController@testarBanco');
    $router->add('POST', '/instalador/salvar-banco', 'InstallerController@salvarBanco');
    $router->add('POST', '/instalador/migrar', 'InstallerController@migrar');
    $router->add('POST', '/instalador/admin-empresa', 'InstallerController@salvarAdminEmpresa');
    $router->add('GET', '/instalador/backup', 'InstallerController@baixarBackup');
    $router->add('POST', '/instalador/restore', 'InstallerController@restaurarBackup');
    $router->add('GET', '/instalador/modelo-csv', 'InstallerController@modeloCsv');
    $router->add('POST', '/instalador/importar-csv', 'InstallerController@importarCsv');
    $router->add('GET', '/instalador/validar', 'InstallerController@validar');
    $router->add('POST', '/instalador/trava', 'InstallerController@toggleTrava');

    // Autenticação
    $router->add('GET', '/login', 'AuthController@showLogin');
    $router->add('GET', '/entrar', 'AuthController@showLogin');
    $router->add('POST', '/login', 'AuthController@login');
    $router->add('POST', '/entrar', 'AuthController@login');
    $router->add('POST', '/logout', 'AuthController@logout');
    $router->add('GET', '/logout', 'AuthController@logout');
    $router->add('GET', '/sair', 'AuthController@logout');
    $router->add('GET', '/cadastro', 'AuthController@showRegister');
    $router->add('POST', '/cadastro', 'AuthController@register');
    $router->add('GET', '/esqueci-senha', 'AuthController@forgot');
    $router->add('POST', '/esqueci-senha', 'AuthController@sendResetLink');
    $router->add('GET', '/redefinir-senha', 'AuthController@showReset');
    $router->add('POST', '/redefinir-senha', 'AuthController@resetPassword');

    $router->add('POST','/dashboard/produto','EstoqueController@rapido',auth:true,roles:['dono'],permission:'estoque');
    $router->add('GET','/dashboard/pendencias','RascunhoController@central',auth:true);
    $router->add('POST','/dashboard/pendencias','RascunhoController@lembrete',auth:true);
    $router->add('POST','/dashboard/rascunho','RascunhoController@sincronizar',auth:true);
    $router->add('POST','/dashboard/guia','DashboardController@salvarGuia',auth:true,roles:['dono']);
    // Dashboard (permissão: dashboard)
    $router->add('GET','/rede','RedeController@index',auth:true);
    $router->add('POST','/rede','RedeController@salvar',auth:true);
    $router->add('GET','/plataforma','RedeController@plataforma',auth:true,roles:['admin','suporte_gein']);
    $router->add('POST','/plataforma/saas','RedeController@saas',auth:true,roles:['admin','suporte_gein']);
    $router->add('POST','/plataforma','RedeController@atender',auth:true,roles:['admin','suporte_gein']);
    $router->add('GET', '/dashboard', 'DashboardController@index', auth: true, permission: 'dashboard');
    $router->add('GET', '/painel', 'DashboardController@index', auth: true, permission: 'dashboard');

    // POS (Ponto de Venda), Comandas/Mesas (permissão: pos)
    $router->add('GET', '/pos', 'PdvController@index', auth: true, permission: 'pos');
    $router->add('POST', '/pos', 'PdvController@store', auth: true, permission: 'pos');
    $router->add('GET', '/pos/comandas', 'PdvController@comandas', auth: true, permission: 'pos');
    $router->add('GET', '/pos/{id}/previa-fiscal', 'PdvController@previaFiscal', auth: true, permission: 'financeiro');
    $router->add('GET', '/pos/{id}/recibo', 'PdvController@recibo', auth: true, permission: 'pos');
    $router->add('POST', '/pos/{id}/pix', 'PdvController@pix', auth: true, permission: 'pos');
    $router->add('POST', '/pos/{id}/receber', 'PdvController@receber', auth: true, permission: 'pos');
    $router->add('POST', '/pos/{id}/itens', 'PdvController@adicionarItens', auth: true, permission: 'pos');
    $router->add('PUT', '/pos/{id}/status', 'PdvController@updateStatus', auth: true, permission: 'pos');
    $router->add('POST', '/pos/{id}/status', 'PdvController@updateStatus', auth: true, permission: 'pos');

    $router->add('GET', '/pdv', 'PdvController@index', auth: true, permission: 'pos');
    $router->add('POST', '/pdv', 'PdvController@store', auth: true, permission: 'pos');
    $router->add('GET', '/pdv/{id}/recibo', 'PdvController@recibo', auth: true, permission: 'pos');
    $router->add('POST', '/pdv/{id}/receber', 'PdvController@receber', auth: true, permission: 'pos');
    $router->add('PUT', '/pdv/{id}/status', 'PdvController@updateStatus', auth: true, permission: 'pos');
    $router->add('POST', '/pdv/{id}/status', 'PdvController@updateStatus', auth: true, permission: 'pos');

    // Abertura e Fechamento de Caixa (permissão: caixa)
    $router->add('GET', '/caixa', 'CaixaController@index', auth: true, permission: 'caixa');
    $router->add('POST', '/caixa/terminais', 'CaixaController@criarTerminal', auth: true, permission: 'caixa');
    $router->add('DELETE', '/caixa/terminais/{id}', 'CaixaController@excluirTerminal', auth: true, permission: 'caixa');
    $router->add('POST', '/caixa/abrir', 'CaixaController@abrir', auth: true, permission: 'caixa');
    $router->add('POST', '/caixa/{id}/movimentar', 'CaixaController@movimentar', auth: true, permission: 'caixa');
    $router->add('POST', '/caixa/{id}/fechar', 'CaixaController@fechar', auth: true, permission: 'caixa');
    $router->add('GET', '/caixa/{id}/comprovante', 'CaixaController@comprovante', auth: true, permission: 'caixa');

    // KDS — Monitor de Cozinha (permissão: kds)
    $router->add('GET', '/kds', 'KdsController@index', auth: true, permission: 'kds');
    $router->add('PUT', '/kds/{id}/status', 'KdsController@updateStatus', auth: true, permission: 'kds');
    $router->add('POST', '/kds/{id}/status', 'KdsController@updateStatus', auth: true, permission: 'kds');

    // Delivery Kanban (permissão: delivery)
    $router->add('GET', '/delivery', 'DeliveryController@index', auth: true, permission: 'delivery');
    $router->add('GET', '/delivery/{id}', 'DeliveryController@show', auth: true, permission: 'delivery');
    $router->add('PUT', '/delivery/{id}/status', 'DeliveryController@updateStatus', auth: true, permission: 'delivery');
    $router->add('POST', '/delivery/{id}/status', 'DeliveryController@updateStatus', auth: true, permission: 'delivery');
    $router->add('PUT', '/delivery/{id}/motoboy', 'DeliveryController@updateMotoboy', auth: true, permission: 'delivery');
    $router->add('POST', '/delivery/{id}/motoboy', 'DeliveryController@updateMotoboy', auth: true, permission: 'delivery');

    // Portal Exclusivo do Motoboy — Entregas & Sistema de Rotas (permissão: minhas_entregas)
    $router->add('GET', '/minhas-entregas', 'EntregadorPortalController@index', auth: true, permission: 'minhas_entregas');
    $router->add('POST','/minhas-entregas/{id}/posicao','EntregadorPortalController@posicao',auth:true,permission:'minhas_entregas');
    $router->add('POST', '/minhas-entregas/disponibilidade', 'EntregadorPortalController@disponibilidade', auth: true, permission: 'minhas_entregas');
    $router->add('POST', '/minhas-entregas/{id}/aceitar', 'EntregadorPortalController@aceitar', auth: true, permission: 'minhas_entregas');
    $router->add('POST', '/minhas-entregas/{id}/iniciar-rota', 'EntregadorPortalController@iniciarRota', auth: true, permission: 'minhas_entregas');
    $router->add('POST', '/minhas-entregas/{id}/concluir', 'EntregadorPortalController@concluirEntrega', auth: true, permission: 'minhas_entregas');

    // Gestão de Motoboys da Loja (permissão: motoboys)
    $router->add('GET', '/motoboys', 'MotoboyController@index', auth: true, permission: 'motoboys');
    $router->add('POST', '/motoboys', 'MotoboyController@store', auth: true, permission: 'motoboys');
    $router->add('PUT', '/motoboys/{id}', 'MotoboyController@update', auth: true, permission: 'motoboys');
    $router->add('DELETE', '/motoboys/{id}', 'MotoboyController@destroy', auth: true, permission: 'motoboys');

    // Estoque / Insumos (permissão: estoque)
    $router->add('GET', '/estoque', 'EstoqueController@index', auth: true, permission: 'estoque');
    $router->add('POST', '/estoque/compras', 'EstoqueController@compra', auth: true, permission: 'estoque');
    $router->add('POST', '/estoque/compras/{id}/receber/{item}', 'EstoqueController@compra', auth: true, permission: 'estoque');
    $router->add('DELETE', '/estoque/compras/{id}', 'EstoqueController@compra', auth: true, permission: 'estoque');
    $router->add('POST', '/estoque', 'EstoqueController@store', auth: true, permission: 'estoque');
    $router->add('PUT', '/estoque/{id}', 'EstoqueController@update', auth: true, permission: 'estoque');
    $router->add('DELETE', '/estoque/{id}', 'EstoqueController@destroy', auth: true, permission: 'estoque');
    $router->add('POST', '/estoque/{id}/movimentar', 'EstoqueController@movimentar', auth: true, permission: 'estoque');

    // Produtos & Ficha Técnica (separado do Estoque; consome insumos do estoque)
    $router->add('GET', '/produtos', 'ProdutoController@index', auth: true, permission: 'estoque');
    $router->add('POST', '/produtos', 'ProdutoController@store', auth: true, permission: 'estoque');
    $router->add('PUT', '/produtos/{id}', 'ProdutoController@update', auth: true, permission: 'estoque');
    $router->add('DELETE', '/produtos/{id}', 'ProdutoController@destroy', auth: true, permission: 'estoque');
    $router->add('POST', '/produtos/{id}/componentes', 'ProdutoController@adicionarComponente', auth: true, permission: 'estoque');
    $router->add('DELETE', '/produtos/componentes/{compId}', 'ProdutoController@removerComponente', auth: true, permission: 'estoque');

    // Fornecedores (permissão: fornecedores)
    $router->add('GET', '/fornecedores', 'FornecedorController@index', auth: true, permission: 'fornecedores');
    $router->add('POST', '/fornecedores', 'FornecedorController@store', auth: true, permission: 'fornecedores');
    $router->add('PUT', '/fornecedores/{id}', 'FornecedorController@update', auth: true, permission: 'fornecedores');
    $router->add('DELETE', '/fornecedores/{id}', 'FornecedorController@destroy', auth: true, permission: 'fornecedores');

    $router->add('GET','/portal','PessoalController@portal',auth:true,permission:'portal');
    foreach (['GET','POST'] as $metodo) {
        $router->add($metodo,'/pessoal','PessoalController@index',auth:true,permission:'pessoal');
        $router->add($metodo,'/fiscal','FiscalController@index',auth:true,permission:'fiscal');
    }
    $router->add('GET', '/ponto/folha', 'FolhaController@index', auth: true, roles: ['dono'], permission: 'folha');
    $router->add('POST', '/ponto/folha', 'FolhaController@salvar', auth: true, roles: ['dono'], permission: 'folha');
    // Marcação de Ponto (permissão: ponto)
    $router->add('POST', '/ponto/{id}/pausa', 'PontoController@pausa', auth: true, permission: 'ponto');
    $router->add('GET', '/ponto/horas', 'PontoController@horas', auth: true, permission: 'ponto');
    $router->add('POST', '/ponto/horas', 'PontoController@configurar', auth: true, roles: ['dono'], permission: 'ponto');
    $router->add('GET', '/ponto', 'PontoController@index', auth: true, permission: 'ponto');
    $router->add('POST', '/ponto', 'PontoController@abrir', auth: true, permission: 'ponto');
    $router->add('PUT', '/ponto/{id}/encerrar', 'PontoController@encerrar', auth: true, permission: 'ponto');
    $router->add('POST', '/ponto/{id}/encerrar', 'PontoController@encerrar', auth: true, permission: 'ponto');

    // Clientes (permissão: clientes)
    $router->add('GET', '/clientes', 'ClienteController@index', auth: true, permission: 'clientes');
    $router->add('POST', '/clientes', 'ClienteController@store', auth: true, permission: 'clientes');
    $router->add('PUT', '/clientes/{id}', 'ClienteController@update', auth: true, permission: 'clientes');
    $router->add('DELETE', '/clientes/{id}', 'ClienteController@destroy', auth: true, permission: 'clientes');

    $router->add('GET', '/financeiro', 'FinanceiroController@index', auth: true, permission: 'financeiro');
    $router->add('POST', '/financeiro', 'FinanceiroController@registrar', auth: true, permission: 'financeiro');

    // Relatórios e Exportação CSV (permissão: relatorios)
    $router->add('GET', '/relatorios', 'RelatorioController@index', auth: true, permission: 'relatorios');
    $router->add('GET', '/relatorios/exportar', 'RelatorioController@exportar', auth: true, permission: 'relatorios');

    // Mensagens / Inbox de Contato (permissão: mensagens)
    $router->add('GET', '/mensagens', 'MensagemController@index', auth: true, permission: 'mensagens');
    $router->add('POST', '/mensagens/{id}/lida', 'MensagemController@marcarLida', auth: true, permission: 'mensagens');
    $router->add('POST', '/mensagens/{id}/responder', 'MensagemController@responder', auth: true, permission: 'mensagens');
    $router->add('DELETE', '/mensagens/{id}', 'MensagemController@destroy', auth: true, permission: 'mensagens');

    // Integrações: E-mail SMTP & WhatsApp Evolution API (permissão: integracoes)
    $router->add('GET', '/integracoes', 'IntegracaoController@index', auth: true, permission: 'integracoes');
    $router->add('POST', '/integracoes', 'IntegracaoController@salvar', auth: true, permission: 'integracoes');
    $router->add('POST', '/integracoes/testar-evolution', 'IntegracaoController@testarEvolution', auth: true, permission: 'integracoes');
    $router->add('POST', '/integracoes/enviar-teste', 'IntegracaoController@enviarTeste', auth: true, permission: 'integracoes');

    // Central de Notificações e Polling em Tempo Real (todos os usuários autenticados)
    $router->add('GET', '/notificacoes', 'NotificacaoController@index', auth: true);
    $router->add('GET', '/notificacoes/poll', 'NotificacaoController@poll', auth: true);
    $router->add('POST', '/notificacoes', 'NotificacaoController@criarInterna', auth: true, permission: 'mensagens');
    $router->add('POST', '/notificacoes/ler-todas', 'NotificacaoController@marcarTodasLidas', auth: true);
    $router->add('POST', '/notificacoes/{id}/lida', 'NotificacaoController@marcarLida', auth: true);
    $router->add('DELETE', '/notificacoes/{id}', 'NotificacaoController@destroy', auth: true);

    // Meu Plano, Faturamento, Empresa, Loja e Operação (permissão: meu_plano)
    $router->add('GET', '/meu-plano', 'MeuPlanoController@index', auth: true, permission: 'meu_plano');
    $router->add('POST', '/meu-plano/empresa', 'MeuPlanoController@atualizarEmpresa', auth: true, permission: 'meu_plano');
    $router->add('POST', '/meu-plano/loja', 'MeuPlanoController@atualizarLoja', auth: true, permission: 'meu_plano');
    $router->add('POST', '/meu-plano/operacao', 'MeuPlanoController@atualizarOperacao', auth: true, permission: 'meu_plano');
    $router->add('POST', '/meu-plano/pagar', 'PagamentoController@plano', auth: true, permission: 'meu_plano');
    $router->add('POST', '/meu-plano/upgrade', 'PagamentoController@plano', auth: true, permission: 'meu_plano');

    // Cupons de Desconto (permissão: meu_plano)
    $router->add('GET', '/cupons', 'CupomController@index', auth: true, permission: 'meu_plano');
    $router->add('POST', '/cupons/criar', 'CupomController@store', auth: true, permission: 'meu_plano');
    $router->add('POST', '/cupons/{id}/editar', 'CupomController@update', auth: true, permission: 'meu_plano');
    $router->add('POST', '/cupons/{id}/toggle', 'CupomController@toggle', auth: true, permission: 'meu_plano');
    $router->add('POST', '/cupons/{id}/excluir', 'CupomController@destroy', auth: true, permission: 'meu_plano');

    // Usuários / Licenças de Funcionários (permissão: usuarios)
    $router->add('GET', '/usuarios', 'UserController@index', auth: true, permission: 'usuarios');
    $router->add('POST', '/usuarios', 'UserController@store', auth: true, permission: 'usuarios');
    $router->add('GET', '/usuarios/{id}', 'UserController@show', auth: true, permission: 'usuarios');
    $router->add('PUT', '/usuarios/{id}', 'UserController@update', auth: true, permission: 'usuarios');
    $router->add('DELETE', '/usuarios/{id}', 'UserController@destroy', auth: true, permission: 'usuarios');

    $router->add('GET', '/users', 'UserController@index', auth: true, permission: 'usuarios');
    $router->add('POST', '/users', 'UserController@store', auth: true, permission: 'usuarios');
    $router->add('GET', '/users/{id}', 'UserController@show', auth: true, permission: 'usuarios');
    $router->add('PUT', '/users/{id}', 'UserController@update', auth: true, permission: 'usuarios');
    $router->add('DELETE', '/users/{id}', 'UserController@destroy', auth: true, permission: 'usuarios');

    // Logs de Auditoria (permissão: logs)
    $router->add('GET', '/logs', 'LogController@index', auth: true, permission: 'logs');

    // Perfil e Segurança (todos os usuários autenticados)
    $router->add('GET', '/perfil', 'PerfilController@index', auth: true);
    $router->add('POST', '/perfil', 'PerfilController@updateDados', auth: true);
    $router->add('POST', '/perfil/senha', 'PerfilController@updateSenha', auth: true);

    // ===== ÁREA EXCLUSIVA DO SUPER ADMIN DA PLATAFORMA =====
    $router->add('GET', '/lojistas', 'LojistaController@index', auth: true, roles: ['admin']);
    $router->add('POST', '/lojistas', 'LojistaController@store', auth: true, roles: ['admin']);
    $router->add('PUT', '/lojistas/{id}', 'LojistaController@update', auth: true, roles: ['admin']);
    $router->add('DELETE', '/lojistas/{id}', 'LojistaController@destroy', auth: true, roles: ['admin']);

    $router->add('GET', '/perfis', 'PermissaoController@index', auth: true, roles: ['admin']);
    $router->add('POST', '/perfis', 'PermissaoController@store', auth: true, roles: ['admin']);
    $router->add('POST', '/perfis/{codigo}', 'PermissaoController@update', auth: true, roles: ['admin']);

    $router->add('GET', '/assinaturas', 'AssinaturaController@index', auth: true, roles: ['admin']);
    $router->add('POST', '/assinaturas', 'AssinaturaController@store', auth: true, roles: ['admin']);
    $router->add('PUT', '/assinaturas/{id}/status', 'AssinaturaController@updateStatus', auth: true, roles: ['admin']);
    $router->add('POST', '/assinaturas/{id}/status', 'AssinaturaController@updateStatus', auth: true, roles: ['admin']);
    $router->add('DELETE', '/assinaturas/{id}', 'AssinaturaController@destroy', auth: true, roles: ['admin']);

    $router->add('GET', '/configuracoes', 'ConfiguracaoController@index', auth: true, roles: ['admin']);
    $router->add('POST', '/configuracoes', 'ConfiguracaoController@update', auth: true, roles: ['admin']);
    $router->add('POST', '/configuracoes/restaurar', 'ConfiguracaoController@reset', auth: true, roles: ['admin']);
};
