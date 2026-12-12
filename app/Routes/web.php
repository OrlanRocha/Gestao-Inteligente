<?php

declare(strict_types=1);

use App\Core\Router;

return static function (Router $router): void {
    // Rotas públicas amigáveis
    $router->add('GET', '/', 'HomeController@index');
    $router->add('GET', '/inicio', 'HomeController@index');
    $router->add('GET', '/planos', 'PlanoController@index');
    $router->add('POST', '/contato', 'MensagemController@enviarContato');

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

    // Dashboard (protegido)
    $router->add('GET', '/dashboard', 'DashboardController@index', auth: true);
    $router->add('GET', '/painel', 'DashboardController@index', auth: true);

    // POS (Ponto de Venda), Comandas/Mesas e KDS (protegido — /pos principal + /pdv alias)
    $router->add('GET', '/pos', 'PdvController@index', auth: true);
    $router->add('POST', '/pos', 'PdvController@store', auth: true);
    $router->add('GET', '/pos/comandas', 'PdvController@comandas', auth: true);
    $router->add('POST', '/pos/{id}/itens', 'PdvController@adicionarItens', auth: true);
    $router->add('PUT', '/pos/{id}/status', 'PdvController@updateStatus', auth: true);
    $router->add('POST', '/pos/{id}/status', 'PdvController@updateStatus', auth: true);

    $router->add('GET', '/pdv', 'PdvController@index', auth: true);
    $router->add('POST', '/pdv', 'PdvController@store', auth: true);
    $router->add('PUT', '/pdv/{id}/status', 'PdvController@updateStatus', auth: true);
    $router->add('POST', '/pdv/{id}/status', 'PdvController@updateStatus', auth: true);

    // KDS — Monitor de Cozinha (protegido)
    $router->add('GET', '/kds', 'KdsController@index', auth: true);
    $router->add('PUT', '/kds/{id}/status', 'KdsController@updateStatus', auth: true);
    $router->add('POST', '/kds/{id}/status', 'KdsController@updateStatus', auth: true);

    // Delivery Kanban (protegido)
    $router->add('GET', '/delivery', 'DeliveryController@index', auth: true);
    $router->add('GET', '/delivery/{id}', 'DeliveryController@show', auth: true);
    $router->add('PUT', '/delivery/{id}/status', 'DeliveryController@updateStatus', auth: true);
    $router->add('POST', '/delivery/{id}/status', 'DeliveryController@updateStatus', auth: true);
    $router->add('PUT', '/delivery/{id}/motoboy', 'DeliveryController@updateMotoboy', auth: true);
    $router->add('POST', '/delivery/{id}/motoboy', 'DeliveryController@updateMotoboy', auth: true);

    // Estoque (protegido)
    $router->add('GET', '/estoque', 'EstoqueController@index', auth: true);
    $router->add('POST', '/estoque', 'EstoqueController@store', auth: true);
    $router->add('PUT', '/estoque/{id}', 'EstoqueController@update', auth: true);
    $router->add('DELETE', '/estoque/{id}', 'EstoqueController@destroy', auth: true);
    $router->add('POST', '/estoque/{id}/movimentar', 'EstoqueController@movimentar', auth: true);

    // Marcação de Ponto (protegido)
    $router->add('GET', '/ponto', 'PontoController@index', auth: true);
    $router->add('POST', '/ponto', 'PontoController@abrir', auth: true);
    $router->add('PUT', '/ponto/{id}/encerrar', 'PontoController@encerrar', auth: true);
    $router->add('POST', '/ponto/{id}/encerrar', 'PontoController@encerrar', auth: true);

    // Clientes (protegido)
    $router->add('GET', '/clientes', 'ClienteController@index', auth: true);
    $router->add('POST', '/clientes', 'ClienteController@store', auth: true);
    $router->add('PUT', '/clientes/{id}', 'ClienteController@update', auth: true);
    $router->add('DELETE', '/clientes/{id}', 'ClienteController@destroy', auth: true);

    // Assinaturas da Plataforma (exclusivo Admin do Sistema)
    $router->add('GET', '/assinaturas', 'AssinaturaController@index', auth: true, roles: ['admin']);
    $router->add('POST', '/assinaturas', 'AssinaturaController@store', auth: true, roles: ['admin']);
    $router->add('PUT', '/assinaturas/{id}/status', 'AssinaturaController@updateStatus', auth: true, roles: ['admin']);
    $router->add('POST', '/assinaturas/{id}/status', 'AssinaturaController@updateStatus', auth: true, roles: ['admin']);
    $router->add('DELETE', '/assinaturas/{id}', 'AssinaturaController@destroy', auth: true, roles: ['admin']);

    // Meu Plano, Faturamento, Dados da Empresa e Upgrade (Dono do Comércio e Admin)
    $router->add('GET', '/meu-plano', 'MeuPlanoController@index', auth: true, roles: ['admin', 'dono']);
    $router->add('POST', '/meu-plano/empresa', 'MeuPlanoController@atualizarEmpresa', auth: true, roles: ['admin', 'dono']);
    $router->add('POST', '/meu-plano/pagar', 'MeuPlanoController@pagar', auth: true, roles: ['admin', 'dono']);
    $router->add('POST', '/meu-plano/upgrade', 'MeuPlanoController@upgrade', auth: true, roles: ['admin', 'dono']);

    // Usuários / Licenças de Funcionários (Dono do Comércio e Admin)
    $router->add('GET', '/usuarios', 'UserController@index', auth: true, roles: ['admin', 'dono']);
    $router->add('POST', '/usuarios', 'UserController@store', auth: true, roles: ['admin', 'dono']);
    $router->add('GET', '/usuarios/{id}', 'UserController@show', auth: true, roles: ['admin', 'dono']);
    $router->add('PUT', '/usuarios/{id}', 'UserController@update', auth: true, roles: ['admin', 'dono']);
    $router->add('DELETE', '/usuarios/{id}', 'UserController@destroy', auth: true, roles: ['admin', 'dono']);

    // Configurações da Página Inicial (exclusivo Admin do Sistema)
    $router->add('GET', '/configuracoes', 'ConfiguracaoController@index', auth: true, roles: ['admin']);
    $router->add('POST', '/configuracoes', 'ConfiguracaoController@update', auth: true, roles: ['admin']);
    $router->add('POST', '/configuracoes/restaurar', 'ConfiguracaoController@reset', auth: true, roles: ['admin']);

    // Perfil e Segurança (todos os usuários autenticados)
    $router->add('GET', '/perfil', 'PerfilController@index', auth: true);
    $router->add('POST', '/perfil', 'PerfilController@updateDados', auth: true);
    $router->add('POST', '/perfil/senha', 'PerfilController@updateSenha', auth: true);

    // Relatórios e Exportação CSV (Admin, Dono e Gerente)
    $router->add('GET', '/relatorios', 'RelatorioController@index', auth: true, roles: ['admin', 'dono', 'gerente']);
    $router->add('GET', '/relatorios/exportar', 'RelatorioController@exportar', auth: true, roles: ['admin', 'dono', 'gerente']);

    // Mensagens / Inbox de Contato (Admin e Dono)
    $router->add('GET', '/mensagens', 'MensagemController@index', auth: true, roles: ['admin', 'dono']);
    $router->add('POST', '/mensagens/{id}/lida', 'MensagemController@marcarLida', auth: true, roles: ['admin', 'dono']);
    $router->add('POST', '/mensagens/{id}/responder', 'MensagemController@responder', auth: true, roles: ['admin', 'dono']);
    $router->add('DELETE', '/mensagens/{id}', 'MensagemController@destroy', auth: true, roles: ['admin', 'dono']);

    // Logs de Auditoria (Admin e Dono)
    $router->add('GET', '/logs', 'LogController@index', auth: true, roles: ['admin', 'dono']);

    $router->add('GET', '/users', 'UserController@index', auth: true, roles: ['admin', 'dono']);
    $router->add('POST', '/users', 'UserController@store', auth: true, roles: ['admin', 'dono']);
    $router->add('GET', '/users/{id}', 'UserController@show', auth: true, roles: ['admin', 'dono']);
    $router->add('PUT', '/users/{id}', 'UserController@update', auth: true, roles: ['admin', 'dono']);
    $router->add('DELETE', '/users/{id}', 'UserController@destroy', auth: true, roles: ['admin', 'dono']);
};
