# Operação multiempresa

O Apache atende todos os domínios com o mesmo DocumentRoot em public e mod_rewrite habilitado. A seleção usa o Host cadastrado, sem considerar porta. Use hostnames distintos e HTTPS em produção. Preserve o Host no proxy e restrinja hosts aceitos. Nunca exponha app ou storage. Configure APP_DEBUG=false.

Sem app/Config/empresas.local.json, o sistema mantém o funcionamento de uma empresa. Ao cadastrar a segunda, a base atual vira principal. O instalador web fica bloqueado e os usuários precisam entrar novamente. Domínios desconhecidos recebem 404. Cada domínio tem contas e permissões próprias. O administrador da principal vê em /plataforma um resumo de contratos, mensalidades, pagamentos de plano no mês e filiais. A gestão detalhada exige login no domínio correspondente.

## Painel central

Aplique database/migrations/032_painel_saas.sql na principal. Para a primeira instalação, crie app/Config/empresas.local.json com o domínio da principal e o nome da base existente. Preserve o arquivo se ele já existir.

```json
{"principal":{"database":"geinprincipal","url":"https://gestao.exemplo.com"}}
```

Em /plataforma, o administrador principal cadastra empresas, edita o plano e vencimento e suspende ou reativa lojas. A edição usa os planos da base selecionada, altera limites e preço imediatamente e não emite cobrança. Para contratos com recorrência ou cobrança em andamento use o fluxo financeiro da empresa. Suspender não cancela a recorrência. O modo de suporte permite somente consultas de diagnóstico, por pessoa e empresa, durante 15, 30 ou 60 minutos. O administrador consulta o histórico e revoga autorizações pelo painel.

Agende `php bin/painel.php NOME_DA_BASE_PRINCIPAL` a cada minuto em uma conta técnica separada. Forneça DB_NAME, host e porta da principal, GEIN_DDL_USER e GEIN_DDL_PASSWORD somente ao processo de provisionamento. Ele precisa ler e atualizar painel_fila, publicar o catálogo, criar bases, tabelas, funções, gatilhos, views e usuários e conceder SELECT, INSERT, UPDATE, DELETE e EXECUTE nas bases geradas. Defina GEIN_APP_DB_ORIGIN para o host do aplicativo se for diferente de localhost. Proteja o código executado pela tarefa contra gravação pelo servidor web. Não use o usuário root em produção.

Configure GEIN_DOMINIOS no Apache e no processo de provisionamento com a lista de domínios autorizados, separados por vírgula, sem protocolo. Verifique previamente propriedade, DNS, HTTPS e roteamento do domínio ao mesmo DocumentRoot. A troca remove a URL antiga. Atualize os webhooks e links públicos. No ambiente local com principal em 127.0.0.1 ou localhost com porta, use http://sul.localhost:8300 como exemplo.

Os pedidos guardam apenas hashes das senhas iniciais, descartados após o processamento. Se houver falha, revise o log do processo, o domínio e eventuais bases e contas parcialmente criadas antes de repetir. Faça backup do catálogo e de todas as bases.

## Cadastro alternativo por linha de comando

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
