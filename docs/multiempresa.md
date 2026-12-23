# Operação multiempresa

O Apache atende todos os domínios com o mesmo DocumentRoot em public e mod_rewrite habilitado. A seleção usa o Host cadastrado, sem considerar porta. Use hostnames distintos e HTTPS em produção. Preserve o Host no proxy e restrinja hosts aceitos. Nunca exponha app ou storage. Configure APP_DEBUG=false.

Sem app/Config/empresas.local.json, o sistema mantém o funcionamento de uma empresa. Ao cadastrar a segunda, a base atual vira principal. O instalador web fica bloqueado e os usuários precisam entrar novamente. Domínios desconhecidos recebem 404. Cada domínio tem contas e permissões próprias. O administrador da principal vê em /plataforma um resumo de contratos, mensalidades, pagamentos de plano no mês e filiais. A gestão detalhada exige login no domínio correspondente.

## Cadastrar uma empresa

1. Faça backup. Configure no CLI o mesmo DB_NAME, DB_HOST, DB_PORT e credenciais da instalação web. Crie uma base MariaDB vazia utf8mb4 no mesmo servidor. Crie um usuário exclusivo com SELECT, INSERT, UPDATE, DELETE e EXECUTE somente nessa base. Use nomes de banco sem curingas nas concessões.
2. Forneça GEIN_DDL_USER e GEIN_DDL_PASSWORD ao processo de provisionamento com permissão para criar tabelas, índices, funções, views e gatilhos na nova base. Mantenha os definidores desses objetos válidos. Não grave credenciais administrativas no ambiente web.
3. Envie um objeto JSON por entrada padrão para `php bin/empresa.php`. Substitua os campos abaixo. Use um gerenciador de segredos ou arquivo temporário protegido fora do projeto. O campo principal e seus aliases são utilizados somente na criação do catálogo. O identificador deve iniciar com letra minúscula e usar letras minúsculas, números e sublinhados, até 32 caracteres.

```json
{
  "principal": "https://gestao.exemplo.com",
  "aliases_principal": [],
  "id": "norte",
  "url": "https://norte.exemplo.com",
  "database": "geinnorte",
  "username": "geinnorte",
  "password": "<senha da base>",
  "empresa": "Loja Norte",
  "documento": "<CNPJ>",
  "responsavel": "Responsável pela loja",
  "email": "dono@norte.example",
  "senha": "<senha exclusiva do proprietário>",
  "admin": "administracao@norte.example",
  "senha_admin": "<senha exclusiva da administração>",
  "plano": 2
}
```

4. O processo cria estrutura, perfis, planos padrão, terminais e contrato ativo com vencimento inicial em um mês. Revise preços e limites no novo domínio antes de cobrar. O catálogo só é publicado após testar o acesso da aplicação. DDL pode deixar objetos em uma base incompleta em caso de falha. Inspecione a base antes de repetir com outra vazia.
5. Restrinja a leitura de app/Config/empresas.local.json ao serviço e aos administradores técnicos. Esse arquivo contém senhas de banco. Reserve a escrita ao provisionamento. Nunca versione o arquivo. Preserve os identificadores e bancos de cada empresa.

## Cobrança e operação

A URL cadastrada é usada nos links e webhooks. Para norte, use o prefixo EMPRESA_NORTE_ antes de cada variável GEIN_MP_ da loja e da plataforma. Confira o nome exato em /pagamentos. Sem essas variáveis a empresa adicional não usa tokens da principal. Configure o webhook de cada conta no domínio correto.

A tarefa `php bin/pagamentos.php BASE_PRINCIPAL` percorre as empresas com um processo PHP por base adicional. Habilite proc_open no CLI. Para processar só uma base use `php bin/pagamentos.php geinnorte norte` ou `php bin/pagamentos.php BASE_PRINCIPAL principal`. Evite agendamentos simultâneos.

Aplique as migrações em cada base. Inclua no backup rotinas, gatilhos, views, catálogo, configurações de ambiente e arquivos. A principal mantém public/assets/uploads. Outras usam storage/empresas/ID/uploads. Os arquivos de imagem do catálogo são públicos no domínio da empresa. A separação por base não oferece isolamento de processos contra comprometimento do servidor compartilhado.

Execute `composer test` com o MariaDB de teste. A suíte multiempresa cria duas bases temporárias e as remove ao final.
