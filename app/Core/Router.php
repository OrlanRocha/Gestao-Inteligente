<?php

declare(strict_types=1);

namespace App\Core;

use Closure;
use ReflectionFunction;
use ReflectionMethod;
use RuntimeException;

class Router
{
    /** @var array<int, array{method: string, pattern: string, handler: string|Closure, auth: bool, roles: array<int, string>, permission: ?string}> */
    private array $routes = [];

    /** @param array<int, string> $roles */
    public function add(
        string $method,
        string $path,
        string|Closure $handler,
        bool $auth = false,
        array $roles = [],
        ?string $permission = null
    ): void {
        $normalizedPath = $this->normalizePath($path);
        $pattern = '#^' . preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_-]*)\}#', '(?P<$1>[^/]+)', $normalizedPath) . '$#';

        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $pattern,
            'handler' => $handler,
            'auth' => $auth,
            'roles' => $roles,
            'permission' => $permission,
        ];
    }

    public function dispatch(string $method, string $uri): void
    {
        $method = $this->resolveMethod($method);
        $path = $this->normalizePath(parse_url($uri, PHP_URL_PATH) ?: '/');

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            if (preg_match($route['pattern'], $path, $matches)) {
                if ($route['auth'] && !Auth::check()) {
                    $this->handleUnauthorized();
                    return;
                }

                if ($route['auth'] && !empty(Auth::user()['somente_plano'])
                    && !in_array($path,['/meu-plano','/meu-plano/pagar','/meu-plano/recorrencia'],true)) {
                    header('Location: /meu-plano',true,303);
                    return;
                }

                if (!empty($route['roles']) && !Auth::hasRole($route['roles'])) {
                    $this->handleForbidden();
                    return;
                }

                if ($route['auth'] && Auth::plataforma()) {
                    $publico=preg_match('~^/(dashboard|painel|plataforma|perfil|notificacoes)(/|$)~D',$path);
                    $gestao=Auth::isSuperAdmin() && preg_match('~^/(lojistas|perfis|assinaturas|configuracoes|planos/recursos|pagamentos|integracoes|logs)(/|$)~D',$path);
                    if (!$publico && !$gestao) {
                        $this->handleForbidden();
                        return;
                    }
                    Database::connection()->exec('SET @gein_uo=4294967295');
                } elseif ($route['auth'] && Auth::check()) {
                    $rede=new \App\Models\RedeModel();
                    $user=Auth::user();
                    $unidades=$rede->permitidas($user);
                    if (!$unidades) {
                        $this->handleForbidden();
                        return;
                    }
                    $anterior=Auth::unidade();
                    $selecionada=$rede::selecionar($unidades,$anterior,(int)$user['unidade_id']);
                    Session::set('uo',$selecionada);
                    if ($anterior!==$selecionada && $method!=='GET') {
                        throw new \DomainException('O acesso à unidade mudou. Atualize a página antes de continuar.');
                    }
                    Auth::$ferramentas=$rede->ativar($user,Auth::unidade());
                    Session::set('uo_nome',$unidades[Auth::unidade()]);
                    $origem=$_SERVER['HTTP_X_GEIN_UO'] ?? $_POST['_uo'] ?? null;
                    if ($origem!==null && (string)$origem!==(string)Auth::unidade()) {
                        throw new \DomainException('A unidade mudou em outra aba. Atualize a tela antes de continuar.');
                    }
                    $plano=(new \App\Models\RecursosModel())->plano();
                    Auth::definirPlano($plano);
                    $modulo=$route['permission'] ?? '';
                    if (!\App\Models\RecursosModel::permite($plano,$modulo)) {
                        (new \App\Models\RecursosModel())->exigirModulo($modulo);
                    }
                }
                if (preg_match('~^/loja(/|$)~',$path)) {
                    $id=(int)($path==='/loja' ? ($_GET['uo'] ?? 0) : Session::get('cardapio_uo',0));
                    $rede=new \App\Models\RedeModel();
                    if (!isset($rede->unidades()[$id])) {
                        $this->handleNotFound($path);
                        return;
                    }
                    if ((int)Session::get('cardapio_uo',0)!==$id) {
                        Session::remove('frete_confirmado');
                        Session::remove('loja_otp');
                    }
                    Session::set('cardapio_uo',$id);
                    Database::connection()->exec('SET @gein_uo='.$id);
                }
                if ($path==='/loja' || $path==='/loja/pedido' || str_starts_with($path,'/loja/cliente/')) {
                    (new \App\Models\RecursosModel())->exigirModulo('loja');
                }
                if ($route['permission'] !== null) {
                    $requiredAction = match ($method) {
                        'DELETE' => 'excluir',
                        'POST', 'PUT', 'PATCH' => 'editar',
                        default => 'ver',
                    };
                    if (!Auth::can($route['permission'], $requiredAction)) {
                        $this->handleForbidden($requiredAction);
                        return;
                    }
                }

                $params = array_filter(
                    $matches,
                    static fn(int|string $key): bool => !is_int($key),
                    ARRAY_FILTER_USE_KEY
                );

                $handler = $route['handler'];

                if ($handler instanceof Closure) {
                    $reflection = new ReflectionFunction($handler);
                    if ($reflection->getNumberOfParameters() > 0) {
                        $handler($params);
                    } else {
                        $handler();
                    }
                    return;
                }

                if (is_string($handler) && str_contains($handler, '@')) {
                    [$controllerName, $action] = explode('@', $handler, 2);
                    $controllerClass = 'App\\Controllers\\' . $controllerName;

                    if (!class_exists($controllerClass)) {
                        throw new RuntimeException("Controlador {$controllerClass} não encontrado");
                    }

                    $controller = new $controllerClass();
                    if (!method_exists($controller, $action)) {
                        throw new RuntimeException("Método {$action} não encontrado em {$controllerClass}");
                    }

                    $reflection = new ReflectionMethod($controller, $action);
                    if ($reflection->getNumberOfParameters() > 0) {
                        $controller->{$action}($params);
                    } else {
                        $controller->{$action}();
                    }
                    return;
                }

                throw new RuntimeException('Handler inválido para rota ' . $path);
            }
        }

        $this->handleNotFound($path);
    }

    private function normalizePath(string $path): string
    {
        $trimmed = rtrim($path, '/');
        return $trimmed === '' ? '/' : $trimmed;
    }

    private function resolveMethod(string $method): string
    {
        $upper = strtoupper($method);
        if ($upper === 'POST') {
            $override = strtoupper((string) ($_POST['_method'] ?? $_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'] ?? ''));
            if (in_array($override, ['PUT', 'PATCH', 'DELETE'], true)) {
                return $override;
            }
        }
        return $upper;
    }

    private function handleUnauthorized(): void
    {
        $accept = strtolower($_SERVER['HTTP_ACCEPT'] ?? '');
        $requestedWith = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');
        if (str_contains($accept, 'application/json') || $requestedWith === 'xmlhttprequest') {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['erro' => 'Autenticação necessária.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        Session::flash('warning', 'Faça login para acessar esta área.');
        header('Location: /login', true, 302);
    }

    private function handleForbidden(string $action = 'ver'): void
    {
        $msg = match ($action) {
            'editar' => 'Seu perfil não possui permissão de edição neste módulo.',
            'excluir' => 'Seu perfil não possui permissão de exclusão neste módulo.',
            default => 'Você não tem permissão para acessar esta área.',
        };

        $accept = strtolower($_SERVER['HTTP_ACCEPT'] ?? '');
        $requestedWith = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');
        if (str_contains($accept, 'application/json') || $requestedWith === 'xmlhttprequest') {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['erro' => $msg], JSON_UNESCAPED_UNICODE);
            return;
        }

        http_response_code(403);
        $errorStatus=403;
        $errorMessage=$msg;
        require __DIR__.'/../Views/errors/error.php';
    }

    private function handleNotFound(string $path): void
    {
        http_response_code(404);
        $accept = strtolower($_SERVER['HTTP_ACCEPT'] ?? '');
        $requestedWith = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');
        if (str_contains($accept, 'application/json') || $requestedWith === 'xmlhttprequest') {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'erro' => 'Recurso não encontrado.',
                'path' => $path,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return;
        }

        require __DIR__.'/../Views/errors/404.php';
    }
}
