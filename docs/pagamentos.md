# Pagamentos da loja e mensalidades do GEIN

A migração 024 requer a 023. Faça backup antes de aplicá-la. O instalador atualizado já inclui ambas. As contas começam desativadas. Cada instalação do GEIN opera a loja vinculada por empresa.lojista_id. A administração da plataforma pode gerar links para os outros lojistas cadastrados.

## Escolha da conta

- Em **Pagamentos → Vendas da loja**, o admin ou dono configura o recebimento da instalação. O vendedor do Mercado Pago deve ser o lojista.
- Em **Pagamentos → Assinaturas do GEIN**, somente o admin da plataforma configura o recebimento de mensalidades. Use a conta da plataforma. O lojista pode iniciar a mensalidade em **Meu Plano**, sem acesso às credenciais da plataforma.
- Em **Lojistas → Gerar cobrança**, o admin pode copiar um link de pagamento. Envie apenas ao pagador. Trata-se de um link de acesso individual. A geração não envia mensagens.
- O plano vinculado à instalação usa assinatura e preço contratual. Para outro lojista, confira o plano em Lojistas e o preço em Planos. Uma aprovação de produção soma 30 dias ao vencimento atual ou à data de hoje, a mais recente. Para a loja da instalação, os vencimentos de lojista e assinatura avançam separadamente. Mudanças de plano entram após a aprovação. Para débitos mensais consulte a seção de recorrência.

## Configuração no servidor

Use uma aplicação Mercado Pago por conta. Configure o Apache/PHP e o processo CLI com os mesmos valores. Se optar por .env na raiz, mantenha a raiz pública em public/ e não versione o arquivo. Exemplo para uma instalação de teste com lojista 1, sem dados secretos.

```dotenv
GEIN_PUBLIC_URL=https://gein.example.org
GEIN_MP_LOJA_1_TESTE_USER_ID=
GEIN_MP_LOJA_1_TESTE_ACCESS_TOKEN=
GEIN_MP_LOJA_1_TESTE_WEBHOOK_SECRET=
GEIN_MP_PLATAFORMA_TESTE_USER_ID=
GEIN_MP_PLATAFORMA_TESTE_ACCESS_TOKEN=
GEIN_MP_PLATAFORMA_TESTE_WEBHOOK_SECRET=
```

1. Habilite cURL, PDO MySQL e mbstring no PHP. Ajuste o relógio do servidor. Use a origem HTTPS pública da instalação sem caminho. Localhost não recebe notificações externas.
2. Substitua 1 pelo ID exibido na tela. USER_ID é o ID numérico do recebedor no Mercado Pago, diferente do ID do lojista no GEIN. Configure o token do respectivo ambiente.
3. Em Suas integrações no Mercado Pago, configure [Webhooks de pagamentos](https://www.mercadopago.com.br/developers/pt/docs/checkout-pro-preferences/payment-notifications). Copie a URL da tela, selecione o evento de pagamentos e salve o segredo de assinatura em WEBHOOK_SECRET. Preserve a query string e os cabeçalhos x-request-id e x-signature no proxy. As rotas de teste seguem este formato.
   - /webhooks/mercadopago/loja_1/teste
   - /webhooks/mercadopago/plataforma/teste
4. Com a conta desativada, salve o ambiente e use **Verificar conta e meios disponíveis**. A verificação consulta o usuário e os meios de pagamento. Ela não envia uma cobrança nem testa a entrega do webhook.
5. Selecione Pix direto e/ou Checkout Pro e ative. Para usar no cardápio, marque também a opção de cardápio e habilite o pagamento online em Meu Plano. No PDV, abra o caixa e acesse Receber. A baixa digital vai para o extrato financeiro com caixa e operador nulos. O dinheiro não passa pela gaveta. O Pix legado da etapa 6 usa uma credencial diferente e não deve ser habilitado para novas operações em paralelo.
6. Para produção, configure outro conjunto com PRODUCAO no lugar de TESTE e use a rota com /producao. Mantenha as chaves anteriores disponíveis enquanto houver pendências. Não reutilize credenciais de produção em testes. Confira o recebedor e use APP_DEBUG=false.

## Prazos e validação

- O [Pix direto](https://www.mercadopago.com.br/developers/pt/docs/checkout-api-payments/integration-configuration/integrate-pix) recebe o e-mail do pagador e um prazo de 31 minutos a 29 dias, 23 horas e 59 minutos. O padrão local é 60 minutos. A margem evita cruzar o mínimo na transmissão. A contagem do QR começa no primeiro pedido de emissão.
- O [Checkout Pro](https://www.mercadopago.com.br/developers/pt/reference/online-payments/checkout-pro-preferences/create-preference/post) mostra os meios elegíveis do vendedor e do pagador. Use os IDs da API para excluir tipos ou meios, separados por vírgula. O checkout abre por 30 minutos por padrão. A [vigência da preferência](https://www.mercadopago.com.br/developers/pt/docs/checkout-pro-preferences/additional-settings/term-of-preference) é separada do [vencimento do pagamento](https://www.mercadopago.com.br/developers/pt/docs/checkout-pro-preferences/additional-settings/expiration-date), inicialmente de 3 dias. Uma transação em processamento continua em conferência. Para alimentos de preparo imediato, avalie excluir boleto pelo tipo ticket.
- O navegador mostra o tempo restante e solicita consultas. A URL de retorno não autoriza a baixa. O webhook valida assinatura, relógio e identificadores, registra o evento e busca o pagamento diretamente no provedor. O GEIN verifica conta, ambiente, referência, BRL, valor, aprovação e prazo. Eventos repetidos não geram baixas extras.
- A fila consulta por referência quando a notificação falta. Sem resposta confiável, a cobrança permanece reservada. Para checkout iniciado, há pelo menos 60 segundos de margem após o prazo antes de liberar uma reserva sem transações. Pedidos do cardápio ficam fora da cozinha até aprovação. Expiração confirmada ou recusa definitiva do Pix cancela a reserva online e recompõe o estoque. A venda gerada no PDV permanece aberta para outro meio.
- Divergências, contestações e devoluções exigem conferência no histórico de Pagamentos e no provedor. Reembolsos integrais seguem o fluxo abaixo. Confira o histórico antes de repetir qualquer cobrança.

## Fila e monitoramento

Agende a execução a cada minuto no servidor, inclusive sem usuários conectados. A aplicação verifica o nome do banco antes de processar a fila. O argumento deve coincidir com DB_NAME ou a configuração local. Execute a partir da raiz com o mesmo PHP e as variáveis da aplicação.

```sh
php bin/pagamentos.php nome_da_base
```

No Windows, use o Agendador de Tarefas, informe o executável completo do PHP, o caminho de bin/pagamentos.php e o nome da base como argumentos. Evite instâncias simultâneas. Saída 0 indica execução sem erros, 1 indica falhas que requerem nova tentativa e 2 indica base incorreta. Cada execução processa até 100 eventos e 100 cobranças. O webhook já tenta a baixa na entrega. A fila atende indisponibilidades, expirações e conciliação de pendências. O painel mostra as últimas tentativas e os motivos de revisão.

## Homologação

Execute composer test em ambiente isolado com permissão para criar bancos temporários. Os testes usam um transporte simulado e não consultam a rede. Depois configure [contas de teste](https://www.mercadopago.com.br/developers/pt/docs/checkout-pro-preferences/test-accounts), separando comprador e vendedor. Confira os dois recebedores, as notificações no painel, o retorno e a expiração sem navegador. Pagamentos no ambiente de teste terminam como simulado e nunca liberam a assinatura nem quitam a venda. Use uma instalação de homologação para validar o ciclo completo antes de ativar produção.

## Novos provedores

Implemente App\Pagamentos\Provedor, registre a implementação na fábrica Configuracao::provedor e configure credenciais, rotas e seleção de canais próprios. Cobrancas centraliza as reservas, validações e baixas. A interface espera valores em centavos, ID e referência como texto e datas em segundos Unix. O adaptador MercadoPago traduz os campos externos. O cadastro atual de contas, os canais Pix/Checkout e o receptor HTTP são específicos do Mercado Pago.

## Recorrência e reembolsos

Aplique a sequência de migrações 025 e 026 após backup. Em Pagamentos → Assinaturas do GEIN, habilite Assinatura mensal. No Mercado Pago, adicione os eventos subscription_preapproval e subscription_authorized_payment ao webhook da plataforma, mantendo payment nas duas contas. Mantenha a fila agendada a cada minuto.

Em Meu Plano, informe o e-mail do pagador e conclua a autorização no site do Mercado Pago. A frequência é mensal e o valor é o da assinatura contratada. A primeira cobrança solicita início no fim da vigência existente quando futura. Confira a próxima data no provedor. Somente uma fatura com pagamento aprovado e conferido renova o período. Pause, retome ou encerre os débitos em Meu Plano. Para mudar de plano, cancele a recorrência antes. Cancelar não devolve mensalidades anteriores.

Caso a criação fique sem resposta, aguarde o webhook e confira a referência no Mercado Pago antes de iniciar outro contrato. A fila verifica contratos identificados por hora e consulta faturas pendentes. O modo de teste não concede vigência.

Em Pagamentos, o responsável pode devolver qualquer valor de R$ 0,01 até o saldo disponível de uma cobrança de produção. No PDV, o botão devolve todo o saldo online. Aguarde a confirmação antes de pedir outra parcela. O admin da plataforma gerencia as mensalidades. O sistema consulta o pagamento, solicita o reembolso com uma chave única e aguarda a confirmação do valor solicitado. Em caso de falha, a fila repete a consulta e usa a mesma chave. Após 12 tentativas, confira manualmente. Devoluções parciais e integrais iniciadas no provedor também são reconhecidas pelo webhook payment.

O estorno digital é lançado no extrato sem alterar a gaveta. Se a venda tiver outras parcelas, devolva-as separadamente pelo PDV. A reposição ocorre ao cancelar o pedido integralmente. A devolução parcial preserva estoque e vigência. A devolução integral de mensalidade restaura as datas anteriores quando o período registrado ainda corresponde ao vigente. Alterações posteriores, pagamentos antigos sem histórico, contestações e divergências entre o valor solicitado e o confirmado exigem conferência. Reembolsar uma mensalidade não cancela as próximas.

### Ambiente local

O Apache local recebe POST em `/webhooks/mercadopago/loja_1/teste` e `/webhooks/mercadopago/plataforma/teste`. Substitua 1 pelo ID do lojista. Com o domínio HTTPS definido em GEIN_PUBLIC_URL, cadastre cada URL na aplicação correspondente e configure o segredo de assinatura desse ambiente. Para produção, selecione o ambiente no painel e use o sufixo /producao. O localhost não recebe entregas externas.

No Windows de desenvolvimento a tarefa GEIN-MercadoPago-8300 executa bin/pagamentos.php a cada minuto enquanto o usuário estiver conectado. Confira LastTaskResult com `Get-ScheduledTaskInfo GEIN-MercadoPago-8300`. Zero indica sucesso do comando. Use `Disable-ScheduledTask GEIN-MercadoPago-8300` para pausar antes de trocar de base ou branch. O servidor de produção precisa de agendamento próprio.

Referências oficiais do Mercado Pago — [assinatura pendente](https://www.mercadopago.com.br/developers/pt/docs/subscriptions/integration-configuration/subscription-no-associated-plan/pending-payments), [notificações](https://www.mercadopago.com.br/developers/pt/docs/subscriptions/subscription-notifications) e [reembolsos](https://www.mercadopago.com.br/developers/pt/docs/sales-processing/cancellations-and-refunds).

## Central financeira do Mercado Pago

Aplique a migração 027 após backup, antes de atualizar a fila. Abra Pagamentos → Central financeira na conta da loja ou em Assinaturas do GEIN para a plataforma. O ambiente segue a configuração da conta.

No painel do provedor, mantenha os eventos anteriores e habilite reclamações (topic_claims_integration_wh) e contestações (topic_chargebacks_wh). O GEIN consulta o caso e valida os pagamentos vinculados à conta. Reclamações sem vínculo direto com um pagamento ficam fora do painel. O valor exibido é o da compra original. Um caso pode abranger várias compras. Confira a cobertura e apresente a defesa no Mercado Pago. A abertura do caso não gera estorno de estoque nem uma nova devolução.

O resumo considera a data de liquidação local. Taxas somam fee_details do collector. O líquido vem de transaction_details.net_received_amount. Dados ausentes ficam sinalizados e reembolsos aparecem à parte. Os totais abrangem o período inteiro, com até 100 linhas de detalhe. A fila consulta pagamentos históricos sem situação e casos em mediação ou chargeback em lotes de até dez por execução.

O Mercado Pago controla as retentativas de assinatura. O GEIN acompanha cada fatura por webhook e consulta periódica, avisa os donos ativos pelo sistema até três vezes, com intervalo mínimo de 24 horas, e interrompe os avisos ao confirmar a recuperação. A data de débito é a informada pelo provedor. Não há nova cobrança independente ou disparo de e-mail. Confira faturas sem recuperação no painel da plataforma. Checkouts vencidos aparecem separadamente e não são cobrados outra vez.

Referências do Mercado Pago — [contestações](https://www.mercadopago.com.br/developers/pt/reference/online-payments/checkout-api/chargebacks/get-chargeback/get), [reclamações](https://www.mercadopago.com.br/developers/en/reference/claims/get-claim-details/get) e [faturas](https://www.mercadopago.com.br/developers/en/reference/online-payments/subscriptions/get-authorized-payment/get).

## Régua de cobrança dos planos

Aplique a migração 028 antes de atualizar o agendador. A mesma fila bin/pagamentos.php executa a régua depois de conciliar os pagamentos. No painel da plataforma, abra Central financeira e configure a antecedência e a tolerância entre 0 e 30 dias. Os padrões são 3 e 5 dias. A suspensão e os canais começam desligados. A configuração afeta planos pagos existentes mesmo com o Mercado Pago em teste. Confira os contatos e as autorizações de envio antes de ativar.

Habilite SMTP e Evolution API nas integrações da plataforma e os canais correspondentes na régua. O destinatário é o e-mail ou telefone cadastrado no lojista. Cada canal recebe um aviso por etapa e vencimento, sem recuperar etapas passadas. Falhas têm até três tentativas espaçadas por 15 minutos enquanto a etapa ainda é válida. Se uma execução interrompida deixar a entrega incerta por 30 minutos, o histórico indica conferir. Verifique o provedor antes de reenviar. Enviado indica aceitação pelo serviço.

A vigência usa a maior data entre lojista e assinatura local. A suspensão começa no dia seguinte ao fim da tolerância. O dono pode regularizar pelo Meu Plano. Operadores e novos pedidos da loja ficam bloqueados. Pagamento confirmado reativa a suspensão por atraso e preserva bloqueios administrativos. Desativar a régua interrompe novas suspensões e não desfaz as anteriores.

MRR soma os valores mensais contratados em produção nas lojas ativas com contrato autorizado. ARR projeta doze meses de MRR. São estimativas brutas, independentes dos recebimentos liquidados no período. O risco soma faturas de produção ainda sem recuperação.

## Ciclo de assinatura SaaS

Aplique a migração 029 após backup e mantenha a fila de pagamentos ativa. O PHP e a sessão do banco usam o fuso da aplicação.

Em Meu Plano, o upgrade de uma vigência paga cobra a diferença mensal multiplicada pelos dias restantes, incluindo hoje, dividida por 30 e arredondada ao centavo. Períodos antecipados superiores a um mês entram no cálculo. O pagamento mantém o maior vencimento da loja e da assinatura. Fora da vigência paga, a contratação avulsa cobra 30 dias. O downgrade troca plano e limite no dia seguinte ao fim da vigência, sem crédito retroativo e sem excluir usuários. A renovação seguinte usa o novo preço.

Para trocar um plano com débito automático, encerre a recorrência e autorize novamente o novo valor após a troca. O encerramento programado de um plano recorrente interrompe os débitos futuros no Mercado Pago e agenda o fim do acesso após confirmação. Desfazer a programação local não restaura a autorização. Se houver falha depois do cancelamento remoto, confira o estado no provedor e o agendamento no GEIN. Consulte o [gerenciamento de assinaturas](https://www.mercadopago.com.br/developers/pt/docs/subscriptions/subscription-management).

Na central da plataforma, o administrador pode criar descontos de 1 a 99% com validade inclusiva. Cada código é permitido uma vez por loja em produção, em renovação ou upgrade avulso. A reserva congela o desconto e o preço regular permanece para o próximo ciclo. O período gratuito de 1 a 90 dias inclui o dia da concessão. Exige loja sem vigência atual, pagamentos de plano anteriores ou recorrência ativa. A expiração sem pagamento suspende o acesso operacional.

A primeira execução mensal registra lojas ativas com mensalidade positiva e o preço naquele momento. O churn de lojas divide cancelamentos efetivados dessa base pelo número inicial de lojas. O churn de receita divide suas mensalidades perdidas pela receita mensal inicial. Testes gratuitos, suspensões, reduções de preço e simples interrupções de débito não contam como cancelamentos. O primeiro mês começa na data de captura, sem reconstrução retroativa.
