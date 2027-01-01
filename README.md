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
- **MariaDB 10.4+** para o SQL distribuído. As migrações usam `ADD COLUMN IF NOT EXISTS` e precisam de adaptação para MySQL 8.

## PDV, recebimentos e caixa

Para atualizar uma base na versão 019, confira e encerre os caixas antigos, faça backup e aplique [020_recebimentos.sql](database/migrations/020_recebimentos.sql) antes de reabrir a operação. Em bases anteriores, aplique primeiro as migrações pendentes em ordem. O SQL consolidado inclui exemplos e é destinado à instalação nova.

**Histórico.** A migração conserva os pedidos e os fechamentos antigos. Sem comprovantes de recebimento, os pedidos anteriores ficam pendentes e deixam de integrar o faturamento. Confira o histórico antes da implantação. Não registre recebimentos de turnos anteriores na gaveta de hoje. A importação de pagamentos históricos exige conciliação separada.

1. Abra um terminal livre em Caixa ou na Frente de Caixa. Cada operador mantém uma sessão aberta por vez. Para operar o PDV, habilite edição de POS e Caixa no perfil.
2. O PDV oferece produtos do cardápio com ficha e itens avulsos de estoque com venda direta habilitada. As categorias Insumo e Insumos e os preços zerados são bloqueados na venda direta. Não há suporte a cortesia de valor final zero.
3. No balcão, confirme o recebimento integral somente após conferir o pagamento. Para dividir a conta, registre o pedido e use **Receber**. Informe os valores por forma de pagamento. Para cotas individuais, selecione o número de pessoas restantes a cada rodada. O último pagamento absorve diferenças de centavos.
4. A conclusão do pedido e a quitação são independentes. O caixa mostra os valores líquidos efetivamente lançados no turno, incluindo parcelas. Dashboard e relatórios descontam os reembolsos parciais do faturamento na data da quitação e excluem pedidos estornados, inclusive de períodos anteriores. Uma venda combinada aparece em cada forma utilizada.
5. Para cancelar uma venda já recebida, devolva o valor pelos meios originais e confirme o estorno integral no PDV. O lançamento negativo fica no turno atual e o fechamento anterior permanece intacto. O sistema não executa transferências bancárias nem estornos automáticos de cartão.

**API.** Envie uma chave única por ação em `operacao` ou `Idempotency-Key` (16 a 128 letras, números, hífens ou sublinhados) ao criar pedidos de loja e PDV, adicionar itens ou receber. Reenvios da mesma chave são recusados. Nas operações financeiras do PDV e do caixa envie também `csrf` ou `X-CSRF-Token`, obtido com a mesma sessão em `GET /pos` ou `GET /caixa` com Accept application/json. Para receber, use `POST /pos/{id}/receber` com `valores` por método (dinheiro, pix, cartao_debito, cartao_credito ou vale_refeicao). O campo opcional `concluir=1` exige quitação integral.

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
│   ├── migrations/         # 001 a 020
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

## Recursos da assinatura

Aplique a migração 030 após backup. Em Meu Plano → Configurar recursos (/planos/recursos), o administrador define as cotas e os módulos de cada plano. A instalação usa a assinatura vinculada à empresa. Permissões de usuário continuam obrigatórias. Os módulos operacionais podem ser desativados, enquanto administração, acesso à conta e renovação continuam disponíveis.

O limite de usuários mantém o valor do plano e a convenção de 999 para ilimitado. As novas cotas começam em branco, sem limite. Zero bloqueia inclusões e a redução preserva os registros anteriores. São contados usuários ativos da loja sem administradores da plataforma, produtos ativos, pedidos criados no mês civil inclusive cancelados, filiais adicionais e arquivos em public/assets/uploads em MiB. O armazenamento considera também arquivos antigos que permanecem no disco. As cotas abrangem a rede inteira.

### Rede e plataforma

Uma instalação pode atender várias empresas em domínios diferentes. Cada banco atende um lojista com matriz e filiais. O contrato e as credenciais de pagamento são da rede. Consulte [Operação multiempresa](docs/multiempresa.md) para cadastrar empresas e configurar cobranças.

- O administrador acessa /plataforma para gerir contratos, licenças, cobranças e suporte. O perfil suporte_gein atende chamados. Restrinja o instalador e os backups a administradores técnicos de confiança.
- O dono cadastra filiais em /meu-plano e usa /rede para trocar de unidade, atribuir equipe, transferir estoque e consultar o consolidado por período. Os saldos e caixas abertos representam a situação atual.
- Gerentes e funcionários têm uma unidade principal e podem receber vínculos adicionais. As ferramentas selecionadas respeitam perfil e plano. O cardápio público de cada unidade usa /loja?uo=ID.
- Os dados anteriores ficam na matriz (0). Transfira saldo por SKU para abastecer as filiais. Confira o cadastro do cardápio de cada unidade antes de divulgar o link.

Antes de atualizar, faça backup com rotinas e gatilhos. Aplique database/migrations/031_rede.sql com privilégios de DDL no MariaDB. A aplicação precisa executar a função de contexto das views. Após a migração ou restauração, ajuste os nomes e confira a concessão abaixo.

```sql
GRANT EXECUTE ON FUNCTION banco.gein_unidade TO 'usuario_app'@'localhost';
```

Meu Plano apresenta o consumo e sugere o plano mais barato acima do atual que comporte a próxima inclusão. Um upload bloqueado considera o tamanho real do arquivo. O bloqueio retorna HTTP 403. A loja pública recebe uma mensagem sem dados comerciais do plano.

### Guia da loja

Entre como proprietário e abra /dashboard. O guia usa o saldo disponível, o catálogo ativo, o caixa do operador e os pedidos da unidade. O guia mostra uma tarefa por vez. Use “Ver todas as etapas” para rever ou pular tarefas. No cadastro rápido, informe nome, preço por unidade e quantidade. O sistema gera o código e cria o produto no estoque e no cardápio em uma única operação. A loja online mostra itens a partir de duas unidades. O custo e o estoque mínimo começam em zero. Para informar esses dados, lotes, peso ou validade desde o início, use o cadastro completo. Confira o cardápio pelo link da unidade. Pule etapas opcionais quando a operação não usar entrega ou catálogo. Abertura de caixa e venda são operações reais.

Aplique a migração [033_guia.sql](database/migrations/033_guia.sql) em cada base antes de atualizar o sistema. As etapas concluídas, as escolhas de pular e rever, a conferência da vitrine e a preferência de recolher o guia são salvas por usuário e unidade. O botão Guia da loja permite retomá-lo em outro dispositivo. Ao abrir o painel no navegador anterior, o sistema importa preferências locais que ainda não existem no banco. Recarregue o painel para buscar mudanças feitas em outra sessão.

O teste de navegador usa Chrome, Node.js e playwright-core 1.66.1. Execute `node tests/fluxo-guia.cjs` a partir da raiz com TEST_USER e TEST_PASSWORD de um MariaDB de teste local, sem db.local.php. Repita com `node tests/fluxo-guia.cjs --rapido` para validar o cadastro simplificado. O teste provisiona uma empresa temporária, alterna entre duas sessões, valida o pedido pago, o saldo e a gaveta e remove a base ao final.

A venda pausada no PDV continua no navegador, separada por usuário e unidade. Retome vendas pausadas antes de atualizar de uma versão que usava uma chave compartilhada.

### Cadastros guiados e rascunhos

Aplique [034_rascunhos.sql](database/migrations/034_rascunhos.sql) na base principal e em cada empresa existente. Novas instalações já incluem a tabela no SQL consolidado.

Abra o mesmo cadastro com o mesmo usuário, empresa e filial para continuar em outro dispositivo. Antes de sair, aguarde “Rascunho salvo”. Para começar de novo, use “Descartar rascunho”. A opção “Ver todos os campos” mantém o salvamento automático. É necessário informar as senhas novamente e selecionar os arquivos outra vez.

Há um rascunho por cadastro e por usuário na unidade. A ficha técnica é separada por produto. Os rascunhos podem incluir documentos, endereços e contatos. Restrinja o acesso ao banco e aos backups. Após 30 dias sem alterações o rascunho expira. A próxima consulta remove registros expirados em lotes. Uma confirmação bem-sucedida limpa a versão enviada. Em caso de conflito, reabra o formulário antes de continuar.

O guia cobre novos registros de empresas, lojistas, assinaturas, perfis, cupons dos planos, clientes, fornecedores, usuários, entregadores, produtos, ingredientes, cupons da loja, caixas, filiais, contas, compras e avisos. O cadastro rápido da primeira venda conserva a tela única com rascunho. Edições, operações de caixa, pagamentos e configurações de integração não são rascunhos.

### Central de rascunhos e pendências

Depois da 034, aplique [035_lembretes.sql](database/migrations/035_lembretes.sql) na base principal e nas bases das lojas antes de publicar a atualização. Para instalações novas, use o SQL consolidado.

Abra **Rascunhos e pendências** no menu ou no início do painel. A rota é `/dashboard/pendencias`. A central respeita o usuário, a filial ativa e as permissões atuais. Escolha **Continuar** para retomar a etapa salva. Se um campo obrigatório estiver faltando, o guia volta até ele.

Em **Lembrete e opções**, escolha uma hora ou 24 horas. O aviso aparece dentro do GEIN ao abrir uma página após o horário escolhido, na mesma unidade. Não há envio externo. Você pode cancelar o lembrete ou descartar o rascunho. O lembrete não renova o prazo de 30 dias.

A administração vê chamados em aberto e, na instalação principal multiempresa, falhas entre os 20 cadastros mais recentes. A loja vê pedidos em aberto, estoque baixo e avisos não lidos conforme o perfil.

### Ponto da equipe

Em **Ponto**, escolha a pessoa e confirme a entrada. O horário padrão é o da confirmação no servidor. O formulário permite indicar uma entrada anterior sem sobrepor outro turno. A saída encerra o turno após confirmação. As marcações não geram rascunhos nem são enviadas automaticamente. Clientes que usam a API devem enviar o token CSRF e a unidade ativa nas marcações, pelos campos csrf e _uo ou pelos cabeçalhos X-CSRF-Token e X-GEIN-UO.

A central mostra turnos em andamento para quem tem acesso ao ponto da unidade. O histórico filtra por nome e dia da entrada. O total considera apenas turnos encerrados e já desconta as pausas registradas.

### Intervalos, banco de horas e relatórios

Antes de atualizar, aplique [036_jornada.sql](database/migrations/036_jornada.sql) em cada empresa e na base principal. O SQL consolidado já inclui as novas tabelas.

1. No **Ponto**, use **Intervalo de refeição** ou **Outra pausa** e depois **Retomar trabalho**. O tempo registrado em ambos os tipos é integralmente descontado. É necessário voltar antes de encerrar o turno.
2. Como dono, selecione a unidade e abra **Banco de horas e extras**. Em **Definir horas por dia**, informe a jornada líquida por pessoa e dia da semana. Use 00:00 para folgas. Uma nova configuração vale a partir da data informada até a próxima. Se repetir a data, prevalece a configuração mais recente. Datas retroativas recalculam saldos.
3. Escolha se as extras vão para o banco ou ficam separadas para conferência. Abaixo da jornada, a diferença é debitada. Dias sem registro e dias sem jornada não geram diferenças automáticas. Lance compensações e correções com motivo. Para desfazer um ajuste, registre o valor inverso.
4. Filtre por funcionário, filial e período. O proprietário pode consultar todas as unidades, inclusive arquivadas. Outros perfis com acesso ao ponto consultam a unidade ativa. O CSV mostra minutos por dia e o saldo anterior.

Os turnos são agrupados por pessoa, unidade e data da entrada, inclusive na virada de dia. As pausas são descontadas em segundos. Enquanto houver turno aberto no dia, a diferença aguarda a última saída. O banco é calculado por unidade. Não há cálculo de valores de folha, adicionais, feriados ou regras de convenção coletiva.

### Fechamento mensal e folha interna

Aplique [037_folha.sql](database/migrations/037_folha.sql) após a 036 em cada base. A instalação nova já inclui as tabelas. Salários, documentos de fechamento e exportações são restritos ao dono da empresa. Proteja o acesso à base, aos backups e aos CSVs.

1. Na unidade desejada, abra **Ponto → Fechamento mensal**. Escolha o mês e o funcionário. Em **Equipe**, configure a remuneração daquela competência ou marque **Somente ponto**. Para quem atua em várias filiais, confira a alocação do salário e os tributos de forma consolidada com a contabilidade.
2. Em **Ponto**, classifique dias previstos sem entrada como falta, folga ou abono. A jornada vale desde a data configurada. Dias anteriores sem jornada e sem marcação não geram falta. Faltas confirmadas usam as horas previstas multiplicadas pelo salário dividido pelo divisor mensal. Atraso é a diferença da primeira entrada para o horário previsto, se ultrapassar a tolerância informada. Não há desconto em dinheiro por atraso, pois a diferença da jornada já afeta o banco.
3. Em **Verbas**, escolha o FGTS por funcionário e competência (padrão de 8% ou aprendiz de 2%). Use salário mensal integral. Informe um período de férias dentro do mês e o líquido antecipado, ou simule um desligamento com saldo de salário, férias adquiridas e proporcionais, aviso e base rescisória atualizada quando aplicável. Informe os meses de direito ao 13º, adiantamentos e impostos separados na parcela final. Os dados não são transportados entre competências. Confira INSS e IRRF mensais manualmente em férias e desligamentos.
4. Em **Valores**, abra o holerite individual para imprimir ou salvar em PDF. Antes do fechamento ele é uma prévia. Em **Valores**, confira adicionais e descontos. O cálculo interno usa o dia de entrada, segundos trabalhados sem pausas, extras fora do banco com percentual e adicional noturno entre 22h e 5h em unidades de 52min30. O percentual adicional incide no salário informado. Valores monetários são arredondados por rubrica. As estimativas de INSS e IRRF usam as tabelas de 2026 para um vínculo, base mensal sem verbas indenizatórias e 13º, descontadas as faltas e dedução mais vantajosa entre simplificado e INSS mais dependentes. Confira o mês de pagamento. Para outros anos informe os valores conferidos. Ajuste manualmente casos como múltiplos vínculos, DSR, reflexos, incidências combinadas, prorrogação noturna, feriados e convenções específicas.
5. Em **Fechar**, abra os holerites em lote, confira a filial, baixe o CSV e confirme com a contabilidade após o fim do mês. O fechamento salva uma versão do cálculo, bloqueia mudanças de ponto, jornada e ajustes até aquela competência e exige justificativa para reabrir a partir do último mês fechado. Feche na ordem dos meses. A ferramenta não executa pagamentos, recolhimentos, baixa de vínculo, emissão de TRCT ou transmissão ao eSocial. Simulação para salário fixo, sem médias variáveis, férias em dobro ou projeção automática do aviso.

Referências para conferência dos cálculos de FGTS, acordo e 13º incluem a [Lei 8.036](https://www.planalto.gov.br/ccivil_03/leis/l8036consol.htm), a [CLT](https://www.planalto.gov.br/ccivil_03/decreto-lei/del5452compilado.htm), a [Lei 4.090](https://www.planalto.gov.br/ccivil_03/leis/l4090.htm) e a [Lei 4.749](https://www.planalto.gov.br/ccivil_03/leis/l4749.htm).

Referências para revisão das regras e atualização anual incluem a [CLT](https://planalto.gov.br/ccivil_03/decreto-lei/del5452compilado.htm), a [tabela do INSS](https://www.gov.br/inss/pt-br/direitos-e-deveres/inscricao-e-contribuicao/tabela-de-contribuicao-mensal/tabela-de-contribuicao-mensal) e as [tabelas de 2026 da Receita Federal](https://www.gov.br/receitafederal/pt-br/assuntos/meu-imposto-de-renda/tabelas/2026).

## Departamento pessoal e operação por unidade

Aplique [038_pessoal.sql](database/migrations/038_pessoal.sql) em cada base já atualizada até 037. Execute **composer install** com PHP 8.4, GD, SOAP, BCMath, DOM, SimpleXML, OpenSSL, cURL, mbstring, ZIP e PDO MySQL. Reinicie o servidor após habilitar extensões.

- Em **Planos e limites**, habilite Departamento pessoal e cada aba desejada, Meu portal e ponto, Meu holerite, Folha, Mapas, GPS, Mesa, Comanda e os módulos fiscais. Em planos com lista explícita, marque os novos módulos antes de liberar o acesso. Confira também as permissões do perfil em **Perfis** e as ferramentas da unidade em **Rede**. A folha coletiva e a transmissão fiscal ficam com o dono. O acesso de gestão da plataforma permanece separado.
- Em **Usuários**, crie a conta ativa na filial. Em **Departamento pessoal**, abra a ficha, registre admissão, confira e salve. Use as outras abas para contratos, férias, afastamentos com data final, benefícios mensais e PDFs privados de até 2 MB. Cancelar preserva histórico e arquivo. Para corrigir, cancele o lançamento e refaça. Não inclua diagnóstico nos campos livres. O armazenamento contratado inclui os anexos de pessoal.
- Em **Folha → Equipe**, consulte os registros do mês e lance os valores conferidos. O registro administrativo não altera pagamentos ou abonos automaticamente. O portal mostra entradas, saídas e holerite fechado do próprio usuário por mês e unidade.
- Em **Motoboys**, selecione uma conta ativa sem criar segunda senha. Libere Minhas Entregas para o funcionário. O vínculo mantém o perfil original. Em uma entrega em rota use **Compartilhar GPS** com HTTPS ou localhost. Mantenha a página aberta. A atualização é solicitada a cada 30 segundos. A gestão consulta a posição recarregando Minhas Entregas. Apenas a última posição temporária é armazenada, por pedido. Ela deixa de aparecer após dois minutos e é apagada ao parar ou concluir pelo portal. Saída e chegada têm seus próprios registros.
- No PDV, F4 alterna modalidades e F10 recupera contas abertas. Na cozinha, filtre mesas e comandas separadamente e pesquise o número ou cliente. No caixa, expanda a ajuda de contagem e confira a soma antes de fechar.

## NF-e e NFC-e

Em **Notas fiscais**, vincule um XML processado de venda paga. A conferência local compara assinatura, protocolo informado, chave, ambiente, CNPJ e total. Confira os itens e a situação atual da nota na SEFAZ. Não há consulta automática de cancelamentos ou validação da cadeia de confiança do certificado importado. O XML deve ser de fonte confiável.

A impressão usa [NFePHP sped-da](https://github.com/nfephp-org/sped-da). A transmissão usa [NFePHP sped-nfe](https://github.com/nfephp-org/sped-nfe). A emissão requer XML NFe sem assinatura com numeração, destinatário, produtos e tributação já preenchidos. O JSON de prévia do PDV não substitui esse arquivo.

1. Defina GEIN_FISCAL_DIR no servidor para um diretório privado fora da raiz web e do repositório. Proteja o diretório, o certificado A1 e os arquivos de configuração com permissões do sistema operacional.
2. Crie um JSON por empresa e unidade, por exemplo **norte-0.json** para a matriz. A raiz contém **pfx** (caminho absoluto), **senha** (senha do A1), **producao** (false inicialmente) e **nfe** (configuração do sped-nfe com tpAmb numérico 2, razaosocial, cnpj sem máscara, siglaUF, schemes instalado, versao 4.00, CSC e CSCid para NFC-e). A unidade deve usar o CNPJ cadastrado na empresa. Nunca publique credenciais.
3. Habilite Transmissão à SEFAZ e Notas fiscais. Teste com a contabilidade e o autorizador da UF em homologação. Só habilite tpAmb 1 e producao true após validação. Confira cada venda e confirme o envio explicitamente.
4. O sistema reserva a venda e a chave antes da transmissão síncrona. Se faltar confirmação, consulte a chave no autorizador. O XML assinado e a resposta, quando recebida, ficam em fiscal_envios. Importe o XML processado autorizado para reconciliar. Rejeições exigem análise técnica antes de liberar nova tentativa. Não há contingência, cancelamento fiscal ou inutilização automática.

Execute **php tests/fiscal.php** para controles sem transmissão. Um caminho opcional para XML processado de teste também exercita assinatura e DANFE.

## Cursos e certificados

Após a migração 038, aplique [039_cursos.sql](database/migrations/039_cursos.sql) em cada base. No plano, libere **Departamento pessoal → Cursos e certificados** para a gestão e **Meu portal → Meus certificados** para a equipe. Confira também as permissões do perfil e da unidade.

1. Na filial correta, abra **Departamento pessoal**, escolha um funcionário com admissão registrada e abra **Cursos e certificados**.
2. Informe nome, instituição, conclusão e duração. Por exemplo, para uma formação de 1h07, preencha 1 hora e 7 minutos. Competências, código, vencimento e PDF de até 2 MB são opcionais. Cursos anteriores à admissão são aceitos. Confira os dados antes de salvar.
3. Na abertura da página, o sistema indica certificados vencidos e a vencer nos próximos 30 dias, incluindo hoje. A gestão vê os avisos da filial e o funcionário vê os próprios em **Meu portal**. Os avisos são internos, sem envio por e-mail ou WhatsApp.
4. Use **Registrar renovação** para preservar o histórico e substituir o aviso da versão antiga. Cancelar a renovação restaura o status anterior. O PDF fica no banco da empresa e entra no limite de armazenamento. O download respeita a unidade, a pessoa e o tipo de documento.

Para testar com um PDF privado sem incluí-lo no repositório, defina GEIN_QA_CERTIFICADO com o caminho local e execute **php tests/empresas.php** em ambiente de teste. O teste usa bases temporárias.

### Lembretes de renovação por filial

Aplique a migração 040_avisos_cursos.sql em cada base. Habilite Departamento pessoal, Cursos e certificados, Avisos de renovação e Integrações no plano. O dono configura **Departamento pessoal → Cursos e certificados → Configurar e-mail e WhatsApp da filial**. Selecione canais, gestores com acesso aos cursos e números brasileiros autorizados. O e-mail vem da conta de usuário. Confira SMTP e Evolution API em Integrações. Os canais começam desligados.

Execute `php bin/certificados.php --simular` para conferir contagens. Agende `php bin/certificados.php --enviar` com as variáveis de banco da aplicação, por exemplo às 8h, 12h e 16h no horário local. Uma execução percorre as empresas e filiais ativas. Os avisos internos de 30 dias continuam independentes. A fila usa o prazo mais recente e repete após o vencimento no intervalo configurado até a renovação ou cancelamento. Zero no intervalo desliga a repetição. Falhas têm até três tentativas por etapa, separadas por pelo menos uma hora. Em caso de interrupção durante o envio, confira o provedor antes de tratar registros em processamento. O histórico indica aceitação pelo provedor, sem comprovar leitura.

### Central de permissões por unidade

Aplique a migração 041_acessos.sql em cada base após a 040. Em **Unidades da rede → Permissões por unidade**, o dono pode escolher uma pessoa pela matriz sem trocar a unidade de trabalho. A prévia mostra permissões de módulo, sujeitas às validações de cada operação. Escolha um modelo, compare com outra pessoa ou simule outro perfil. Volte ao perfil real antes de salvar. Tornar uma unidade principal remove o vínculo com a anterior. O histórico exibe as últimas 100 alterações de vínculos e ferramentas feitas pela central desde a migração. Não inclui alterações globais de plano ou perfil.

### Modelos e permissões com prazo

Aplique 042_cargos.sql após a migração 041 em todas as bases. Em **Rede → Permissões por unidade**, selecione uma ficha e marque as ferramentas. Salve um modelo local com nome próprio ou copie as marcações de outra ficha. A cópia não transfere cargo cadastral, perfil ou prazo. Alterar o modelo não modifica permissões já salvas.

Para aplicar em lote, confira os funcionários e as unidades selecionadas. A prévia substitui as marcações de cada combinação, até 100 vínculos por operação. Uma recusa desfaz o lote inteiro. Sem prazo, a alteração é permanente. Com prazo, substitui temporariamente as ferramentas até o fim do dia indicado. A consulta ao banco restaura automaticamente o vínculo permanente anterior no dia seguinte ou remove o acesso se ele só existia por prazo. Encerre caixa e ponto antes do vencimento. Apenas o dono gerencia esses acessos.
