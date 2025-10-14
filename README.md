# Gestão Inteligente

Sistema de PDV e delivery com módulos administrativos para controle de estoque, marcação de ponto, gestão de clientes e gerenciamento de assinaturas. O projeto foi reestruturado para um padrão MVC convencional, com roteamento centralizado e camadas desacopladas para facilitar a manutenção e a expansão de funcionalidades.

## Recursos principais
- **PDV e Delivery**: fluxo principal de vendas integrado à base de dados do projeto.
- **Controle de estoque**: cadastro de produtos, movimentação e histórico de ajustes.
- **Marcação de ponto**: abertura, encerramento e consulta de registros de colaboradores.
- **Gestão de clientes**: cadastro, atualização e vinculação com lojas.
- **Assinaturas**: controle de planos e ciclo de faturamento associados aos clientes.

## Requisitos
- PHP **8.1** ou superior (utiliza propriedades `readonly`).
- Extensão `pdo_mysql` habilitada.
- Servidor HTTP (Apache, Nginx ou servidor embutido do PHP).
- MySQL 5.7+ ou MariaDB equivalente.
- Composer opcionalmente para gerenciamento de dependências futuras (não obrigatório no estado atual).

## Instalação e configuração
1. Clone o repositório:
   ```bash
   git clone https://github.com/<seu-usuario>/Gestao-Inteligente.git
   cd Gestao-Inteligente
   ```
2. Configure o banco de dados importando o arquivo `bancoGestaoInteligente.sql` em seu servidor MySQL.
3. Ajuste as credenciais de acesso ao banco pelas variáveis de ambiente (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`) ou edite `app/Config/config.php`.
4. Disponibilize o projeto em um host HTTP. Para testes locais você pode utilizar o servidor embutido do PHP:
   ```bash
   php -S localhost:8000 index.php
   ```
   Certifique-se de apontar o document root para a raiz do repositório ou para a pasta `public/` caso deseje isolar o front controller.
5. Acesse o sistema pelo navegador. Já existe um usuário cadastrado com senha armazenada em SHA-1 para facilitar os testes iniciais.

## Estrutura do projeto
```
Gestao-Inteligente/
├── app/
│   ├── Config/                # Arquivos de configuração (ex.: banco de dados)
│   ├── Controllers/           # Controladores responsáveis por orquestrar as requisições
│   ├── Core/                  # Classes base (Router, Controller, Model, App)
│   ├── Models/                # Regras de negócio e acesso aos dados (PDO)
│   ├── Views/                 # Templates PHP para exibição
│   ├── autoload.php           # Autoloader PSR-4 simplificado
│   ├── bootstrap.php          # Inicialização da aplicação e carregamento das rotas
│   └── routes.php             # Mapeamento das rotas HTTP para controladores
├── css/, js/, imagens/, webfonts/  # Recursos front-end compartilhados
├── bancoGestaoInteligente.sql      # Estrutura e dados iniciais do banco
├── docs/                           # Documentação técnica e guias de arquitetura
└── index.php                       # Front controller responsável por inicializar o MVC
```

## Informações adicionais
- O projeto mantém procedimentos armazenados no banco para validações de cadastro.
- Sugestões, feedbacks e contribuições são bem-vindos por meio de issues ou pull requests.

