# Gestão Inteligente (GEIN)

Sistema de **PDV, Delivery e Gestão Empresarial** em **PHP 8.4**, estruturado no padrão **MVC + POO + Rotas Amigáveis**, com `public/` isolado como document root, banco de dados MySQL/MariaDB via PDO e suporte completo a interface web (HTML) e API JSON.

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
- **MariaDB 10.4+** para o SQL distribuído. As migrações usam `ADD COLUMN IF NOT EXISTS` e precisam de adaptação para MySQL 8.

## Atualização de pedidos e estoque

Faça backup antes da atualização. Se o banco já tem as migrações 001 a 017, aplique **018_consumo_pedidos.sql** e depois **019_acessos.sql** na base da instalação antes de liberar pedidos. O instalador permite executar uma migração individual. Reserve o SQL consolidado para instalações novas, pois inclui dados de exemplo.

- A venda usa a ficha técnica quando existente. Caso contrário, usa o estoque vinculado. Produtos de cardápio sem ambos são vendidos sem movimentar estoque.
- O cancelamento é definitivo, devolve o uso do cupom e repõe as quantidades registradas na venda. Pedidos anteriores à migração só permitem estorno pelo vínculo antigo. Confira divergências históricas separadamente.
- Cada instalação deve usar uma base própria por loja. O cadastro de lojistas e as permissões de perfil não separam pedidos e estoque de lojas diferentes na mesma base.

## Acessos e vínculo da loja

Em bases na versão 018, faça backup e aplique somente [019_acessos.sql](database/migrations/019_acessos.sql) antes de disponibilizar a nova versão. Sessões e links de recuperação anteriores precisam ser renovados. Use uma base separada para cada operação, inclusive ao cadastrar outros lojistas na plataforma. O vínculo controla o acesso à instalação. Os pedidos, o caixa e o estoque continuam pertencendo à base inteira.

- Com um único lojista, a migração vincula a empresa, os funcionários e os motoboys a ele. Confira se o dono é o usuário indicado em `lojistas.usuario_id`.
- Com vários lojistas, o administrador deve conferir os vínculos antes de liberar o acesso. Preencha `empresa.lojista_id` com a loja que possui os dados desta base. Atribua `usuarios.lojista_id` e `motoboys.lojista_id` somente aos registros cuja origem tenha sido confirmada. Contas sem vínculo ficam bloqueadas, exceto o administrador da plataforma. Não troque a loja da base para alternar entre operações.
- O cadastro público de pessoa física fica inativo até aprovação em Usuários. Revise contas antigas, pois a migração mantém os estados de ativação existentes. O perfil original de entregador passa a acessar Minhas Entregas e Ponto. Permissões personalizadas são preservadas.
- Para recuperação de senha, configure `APP_URL` com a origem HTTPS da instalação e SMTP da plataforma com TLS ou SSL e certificado válido. O link é enviado por e-mail e expira em uma hora. Se o envio não estiver configurado, o administrador pode redefinir a senha em Usuários.
- Publicar avisos requer permissão de edição em Mensagens. A leitura e a remoção de avisos agora são individuais.

## Instalação e execução local
1. Clone o repositório:
   ```bash
   git clone https://github.com/OrlanRocha/Gestao-Inteligente.git
   cd Gestao-Inteligente
   ```
2. Importe o banco de dados (completo em um único arquivo ou separado por migrations/seeds):
   ```bash
   mysql --default-character-set=utf8mb4 -u root < database/bancoGestaoInteligente.sql
   ```
3. (Opcional) Copie `.env.example` para `.env` e ajuste as credenciais (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`).
4. Inicie o servidor embutido do PHP 8.4 apontando para `public/`:
   ```bash
   php -S 127.0.0.1:8000 -t public public/index.php
   ```
   *(ou `composer serve` na porta 8300)*
5. Acesse `http://127.0.0.1:8000/login` com o acesso inicial:
   - **E-mail:** `admin@gestaointeligente.com`
   - **Senha:** `admin123`

Para instalação guiada, use `/instalador` em ambiente restrito, configure o administrador e ative a trava antes de publicar. Substitua as credenciais de exemplo.

## Verificação e manutenção

Execute `composer test` com PHP 8.4, PDO MySQL, mbstring e MariaDB em 127.0.0.1. Use uma instância de desenvolvimento com permissão para criar e excluir bases temporárias. As variáveis `TEST_USER` e `TEST_PASSWORD` configuram o acesso (padrão local root sem senha). A suíte usa bases aleatórias com prefixo `gein_test_` e testa também instalação, backup, restauração e concorrência.

Depois de alterar migrações ou dados iniciais, execute `php database/consolidar.php`. O GitHub Actions confere a sincronização do SQL e executa os testes.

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
│   ├── migrations/         # 001 a 019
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
