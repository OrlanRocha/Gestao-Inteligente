<?php

use App\Core\Router;

return static function (Router $router): void {
    $router->add('GET', '/', 'HomeController@index');
    $router->add('GET', '/users', 'UserController@index');
    $router->add('POST', '/users', 'UserController@store');
    $router->add('GET', '/users/{id}', 'UserController@show');
    $router->add('POST', '/estoque', 'EstoqueController@store');
    $router->add('PUT', '/estoque/{id}', 'EstoqueController@update');
    $router->add('GET', '/estoque', 'EstoqueController@index');
    $router->add('POST', '/ponto', 'PontoController@abrir');
    $router->add('PUT', '/ponto/{id}/encerrar', 'PontoController@encerrar');
    $router->add('GET', '/ponto', 'PontoController@index');
    $router->add('GET', '/clientes', 'ClienteController@index');
    $router->add('POST', '/clientes', 'ClienteController@store');
    $router->add('GET', '/assinaturas', 'AssinaturaController@index');
    $router->add('POST', '/assinaturas', 'AssinaturaController@store');
};
