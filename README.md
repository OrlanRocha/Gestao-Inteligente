# Gestão Inteligente (GEIN)

Sistema de **PDV, Delivery e Gestão Empresarial** em **PHP 8.4**, estruturado no padrão **MVC + POO + Rotas Amigáveis**, com `public/` isolado como document root, banco de dados MySQL/MariaDB via PDO e suporte completo a interface web (HTML) e API JSON.

## [Abrir a demonstração interativa](https://orlanrocha.github.io/Gestao-Inteligente/)

Explore 15 telas sem login. Use **Mostrar atalhos** para navegar pelas capturas ou **Simular venda** para alterar quantidades, escolher a forma de pagamento e conferir os efeitos no estoque e no caixa. Os dados são fictícios. As capturas representam uma operação de exemplo e não mudam durante a simulação.

[![Visão geral da unidade com indicadores de venda](docs/demo/telas/dashboard.png)](https://orlanrocha.github.io/Gestao-Inteligente/#dashboard)

| Venda no PDV | Fechamento do caixa |
| --- | --- |
| [![Carrinho do PDV](docs/demo/telas/pos.png)](https://orlanrocha.github.io/Gestao-Inteligente/#pos) | [![Resumo do turno](docs/demo/telas/caixa.png)](https://orlanrocha.github.io/Gestao-Inteligente/#caixa) |
| **Fila da cozinha** | **Relatórios da loja** |
| ![Monitor de preparo](docs/demo/telas/kds.png) | ![Receitas e pagamentos](docs/demo/telas/relatorios.png) |
| **Portal do funcionário** | **Administração SaaS** |
| ![Holerite e ponto](docs/demo/telas/portal.png) | ![Contratos e suporte](docs/demo/telas/plataforma.png) |

Para navegar offline, abra [docs/demo/index.html](docs/demo/index.html) no navegador após baixar o projeto.

## Módulos incluídos
- **Autenticação e Segurança**: login, logout, cadastro (PF e PJ), recuperação/redefinição de senha, proteção de rotas por sessão e migração automática de hashes legados SHA-1 para `password_hash()`.
- **Dashboard Operacional**: faturamento do dia, pedidos em aberto, alertas de estoque baixo, turnos abertos e movimentações recentes.
- **PDV e Delivery**: registro de pedidos (balcão e delivery com endereço, taxa de entrega, desconto e forma de pagamento), baixa automática de estoque e estorno automático em cancelamentos.
- **Controle de Estoque**: CRUD completo, busca, alertas de estoque mínimo e histórico de entradas, saídas e ajustes.
- **Marcação de Ponto**: abertura e encerramento de turnos, bloqueio de turno duplicado e cálculo automático de duração.
- **Clientes**: CRUD completo com busca por razão social/nome, CPF/CNPJ ou e-mail.
- **Planos e Assinaturas**: vitrine de planos e gestão completa de contratos recorrentes (`ativa`, `suspensa`, `cancelada`).
- **Usuários**: gestão da equipe com perfis (`admin`, `gerente`, `operador`, `entregador`) e controle de status.

## Requisitos
- **PHP 8.4+** com extensões `pdo` e `pdo_mysql` habilitadas.
- **MySQL 8+** ou **MariaDB 10.4+**.

## Instalação e execução local
1. Clone o repositório:
   ```bash
   git clone https://github.com/OrlanRocha/Gestao-Inteligente.git
   cd Gestao-Inteligente
   ```
2. Importe o banco de dados (completo em um único arquivo ou separado por migrations/seeds):
   ```bash
   mysql -u root < database/bancoGestaoInteligente.sql
   ```
3. (Opcional) Copie `.env.example` para `.env` e ajuste as credenciais (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`).
4. Inicie o servidor embutido do PHP 8.4 apontando para `public/`:
   ```bash
   php -S 127.0.0.1:8000 -t public public/index.php
   ```
   *(ou `composer serve`)*
5. Acesse `http://127.0.0.1:8000/login` com o acesso inicial:
   - **E-mail:** `admin@gestaointeligente.com`
   - **Senha:** `admin123`

## Estrutura do projeto (MVC + POO + Rotas Amigáveis)
```text
Gestao-Inteligente/
├── app/
│   ├── Config/             # Configurações e leitura de .env
│   ├── Controllers/        # Controladores MVC (HTML + JSON)
│   ├── Core/               # App, Router, Controller, Model, Database, Session, Auth
│   ├── Models/             # Regras de negócio e persistência PDO
│   ├── Routes/             # Rotas amigáveis (web.php)
│   ├── Views/              # Templates HTML organizados por módulo
│   ├── autoload.php        # Autoloader PSR-4
│   └── bootstrap.php       # Inicialização da aplicação
├── database/
│   ├── migrations/         # 001_create_schema.sql
│   ├── seeds/              # 001_initial_seed.sql
│   └── bancoGestaoInteligente.sql
├── docs/                   # Documentação técnica
├── public/                 # Document root público (rotas amigáveis)
│   ├── assets/             # css/, images/, js/, webfonts/
│   ├── .htaccess           # Rewrite Apache para URLs amigáveis
│   └── index.php           # Front controller único
├── .env.example
├── .gitignore
├── .htaccess               # Encaminhamento automático para public/
├── composer.json
├── LICENSE
└── README.md
```
