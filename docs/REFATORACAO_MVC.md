# Plano de refatoração para MVC convencional

Este documento orienta a reestruturação do projeto **Gestão Inteligente** para um padrão MVC global, com separação clara das responsabilidades, uso de PDO para acesso a dados e rotas centralizadas.

## Estrutura de pastas sugerida

```
app/
├── Config/            # Configurações de ambiente e banco
├── Controllers/       # Controladores responsáveis por orquestrar as requisições
├── Core/              # Kernel da aplicação (Router, App, Controller base, Model base)
├── Models/            # Modelos responsáveis por regras de negócio e persistência
├── Views/             # Arquivos de apresentação (HTML/PHP)
├── autoload.php       # Autoloader PSR-4 simplificado
├── bootstrap.php      # Inicialização da aplicação
└── routes.php         # Definição das rotas HTTP
```

Os assets estáticos permanecem em `css/`, `js/`, `imagens/` e outras pastas públicas já existentes. O arquivo `index.php` na raiz atua como *front controller*, encaminhando todas as requisições para `app/bootstrap.php`.

## Exemplo de roteamento (Front Controller)

```php
<?php
// index.php

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');

try {
    require __DIR__ . '/app/bootstrap.php';
} catch (Throwable $exception) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'erro' => 'Falha ao inicializar a aplicação',
        'detalhes' => $exception->getMessage(),
    ]);
}
```

O arquivo `app/bootstrap.php` registra o autoloader, carrega as rotas e despacha a requisição atual:

```php
<?php
// app/bootstrap.php

use App\Core\App;
use App\Core\Router;

require __DIR__ . '/autoload.php';

$router = new Router();
(require __DIR__ . '/routes.php')($router);

$app = new App($router);
$app->run();
```

## Cenário de exemplo: gestão de usuários

### Model (`app/Models/UserModel.php`)

```php
<?php

namespace App\Models;

use App\Core\Model;
use PDO;
use PDOException;

class UserModel extends Model
{
    public function all(): array
    {
        $statement = $this->db->query('SELECT id, nome, email, created_at FROM usuarios ORDER BY nome');
        return $statement->fetchAll();
    }

    public function find(int $id): ?array
    {
        $statement = $this->db->prepare('SELECT id, nome, email, created_at FROM usuarios WHERE id = :id LIMIT 1');
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetch() ?: null;
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO usuarios (nome, email, senha, created_at)
                VALUES (:nome, :email, :senha, NOW())';
        $statement = $this->db->prepare($sql);
        $statement->bindValue(':nome', $data['nome']);
        $statement->bindValue(':email', $data['email']);
        $statement->bindValue(':senha', password_hash($data['senha'], PASSWORD_DEFAULT));

        if (!$statement->execute()) {
            throw new PDOException('Falha ao inserir usuário');
        }

        return (int) $this->db->lastInsertId();
    }
}
```

### Controller (`app/Controllers/UserController.php`)

```php
<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\UserModel;
use InvalidArgumentException;

class UserController extends Controller
{
    private UserModel $users;

    public function __construct()
    {
        $this->users = new UserModel();
    }

    public function index(): void
    {
        $this->render('users/list', [
            'title' => 'Usuários',
            'users' => $this->users->all(),
        ]);
    }

    public function show(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $user = $this->users->find($id);

        if (!$user) {
            $this->json(['message' => 'Usuário não encontrado'], 404);
            return;
        }

        $this->json(['data' => $user]);
    }

    public function store(): void
    {
        $nome = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $senha = $_POST['senha'] ?? '';

        if ($nome === '' || $email === '' || $senha === '') {
            throw new InvalidArgumentException('Nome, e-mail e senha são obrigatórios');
        }

        $id = $this->users->create([
            'nome' => $nome,
            'email' => $email,
            'senha' => $senha,
        ]);

        $this->json([
            'message' => 'Usuário cadastrado com sucesso',
            'id' => $id,
        ], 201);
    }
}
```

### View (`app/Views/users/list.php`)

```php
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($title ?? 'Listagem', ENT_QUOTES, 'UTF-8'); ?></title>
</head>
<body>
    <main>
        <h1><?= htmlspecialchars($title ?? 'Usuários', ENT_QUOTES, 'UTF-8'); ?></h1>
        <?php if (empty($users)): ?>
            <p>Nenhum usuário cadastrado.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nome</th>
                        <th>E-mail</th>
                        <th>Criado em</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= (int) $user['id']; ?></td>
                        <td><?= htmlspecialchars($user['nome'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?= htmlspecialchars($user['created_at'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </main>
</body>
</html>
```

## Riscos da refatoração e estratégias de mitigação

1. **Paralisação temporária das funcionalidades**: migrar tudo de uma vez pode introduzir regressões. _Mitigação_: dividir a refatoração em etapas e aplicar testes automatizados (unitários e de integração) para os módulos principais.
2. **Inconsistências de dados**: mudanças em queries podem alterar regras de negócio. _Mitigação_: documentar as regras atuais, criar testes que validem os cálculos e revisar em conjunto com o time funcional.
3. **Curva de aprendizado**: a equipe pode não estar habituada ao novo padrão. _Mitigação_: produzir documentação como este guia, promover sessões de alinhamento e aplicar code review focado na arquitetura.

## Padrões complementares recomendados

- **Repository Pattern**: encapsula o acesso a dados e facilita a troca de persistência ou a criação de testes com _mocks_.
- **Service Layer**: concentra regras de negócio complexas fora do Controller, mantendo os Controllers enxutos.
- **Dependency Injection Container**: simplifica a criação e o ciclo de vida de objetos (Controllers, Models, Serviços).
- **DTOs (Data Transfer Objects)**: padronizam a troca de dados entre camadas, reduzindo acoplamento e conferindo tipagem explícita.
- **Command Query Responsibility Segregation (CQRS)**: útil quando leituras e escritas possuem requisitos distintos de performance ou validação.

Essas práticas, combinadas ao MVC, aumentam a testabilidade e a manutenção do projeto ao longo do tempo.
