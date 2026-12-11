# Gestão Inteligente (GEIN)

Sistema de **PDV, Delivery e Gestão Empresarial** construído em **PHP 8.4** com arquitetura **MVC** limpa, roteador centralizado com suporte a HTML e API JSON, autenticação segura e banco de dados MySQL/MariaDB via PDO.

## Módulos incluídos
- **Autenticação e Segurança**: login, logout, cadastro (PF e PJ), recuperação e redefinição de senha, sessões seguras e migração automática de hashes legados SHA-1 para `password_hash()`.
- **Dashboard Operacional**: indicadores de faturamento do dia, pedidos abertos, alertas de estoque baixo, turnos em aberto e últimas movimentações.
- **PDV e Delivery**: registro de pedidos (balcão e delivery com endereço, taxa de entrega, desconto e forma de pagamento), baixa automática de estoque e estorno automático em cancelamentos.
- **Controle de Estoque**: cadastro, edição, exclusão, busca, alertas de estoque mínimo e histórico completo de entradas, saídas e ajustes.
- **Marcação de Ponto**: abertura e encerramento de turnos de colaboradores, prevenção de turnos duplicados e cálculo de duração trabalhada.
- **Clientes**: CRUD completo com busca por nome, CPF/CNPJ ou e-mail.
- **Planos e Assinaturas**: exibição de planos e gestão completa de contratos recorrentes (ativa, suspensa, cancelada).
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
2. Crie o banco e os dados iniciais importando `database/schema.sql` e `database/seed.sql` (ou apenas `bancoGestaoInteligente.sql`):
   ```bash
   mysql -u root < bancoGestaoInteligente.sql
   ```
3. (Opcional) Copie `.env.example` para `.env` e ajuste as credenciais (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`).
4. Inicie o servidor embutido do PHP 8.4:
   ```bash
   php -S 127.0.0.1:8000 index.php
   ```
5. Acesse `http://127.0.0.1:8000` e faça login com o usuário inicial:
   - **E-mail:** `admin@gestaointeligente.com`
   - **Senha:** `admin123`

## Estrutura do projeto
```
Gestao-Inteligente/
├── app/
│   ├── Config/        # Configurações e leitura de .env
│   ├── Controllers/   # Controladores MVC (HTML + JSON)
│   ├── Core/          # App, Router, Controller, Model, Database, Session, Auth
│   ├── Models/        # Regras de negócio e persistência PDO
│   ├── Views/         # Templates HTML responsivos
│   ├── autoload.php   # Autoloader PSR-4
│   ├── bootstrap.php  # Inicialização da aplicação
│   └── routes.php     # Mapeamento de rotas públicas e autenticadas
├── database/
│   ├── schema.sql     # Estrutura completa do banco gestao_inteligente
│   └── seed.sql       # Dados iniciais para demonstração e testes
├── bancoGestaoInteligente.sql
├── composer.json
├── .env.example
└── index.php
```
