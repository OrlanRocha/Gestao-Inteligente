# Automação comercial

Para novas cobranças use [Pagamentos](pagamentos.md). A seção Pix abaixo descreve a integração legada da migração 023.

Faça backup e aplique a migração 023 depois da 022. A integração dinâmica fica desligada até que o PHP tenha cURL e a variável de ambiente GEIN_MP_ACCESS_TOKEN. Use uma conta Mercado Pago por instalação. Mantenha o token apenas no servidor e reinicie o serviço após configurá-lo. Confira a indicação em Integrações. A presença do token não comprova que a conta está habilitada.

## Pix do saldo

1. Use credenciais de teste e uma base isolada para homologar. Abra o caixa e acesse PDV → Receber. O operador precisa de edição no PDV e no caixa.
2. Abra o pedido, informe o e-mail do pagador e gere o Pix. O servidor calcula o saldo e envia o e-mail ao Mercado Pago. A cobrança armazena o hash do e-mail, a referência e o identificador externo.
3. Mantenha a tela aberta. A consulta ocorre a cada oito segundos após a resposta. Não há webhook ou processamento em segundo plano. Se a sessão fechar, retome a cobrança no mesmo pedido. A baixa entra no caixa aberto do operador que confirmou a consulta.
4. Se houver falha de rede durante a criação, repita com o mesmo e-mail para recuperar a cobrança pela mesma chave. Em caso de divergência, suspenda a operação e confira a referência no provedor. Não refaça a cobrança por outro meio enquanto estiver pendente.
5. Para desistir de um Pix pendente, cancele no provedor e retome a consulta até confirmar o encerramento. Enquanto ativo, o Pix bloqueia baixas manuais, acréscimos e cancelamento do pedido. Após aprovação, faça qualquer devolução no provedor antes de confirmar o estorno local. Não há reembolso automático nem sincronização posterior de contestações.

Consulte a [integração Pix](https://www.mercadopago.com.br/developers/en/docs/checkout-api-payments/integration-configuration/integrate-pix) e a [consulta de pagamento](https://www.mercadopago.com.br/developers/pt/reference/online-payments/checkout-pro-preferences/get-payment/get).

## Cozinha e mensagens

Em Integrações, configure a Evolution API e revise os canais e gatilhos antes de ativar. As mensagens de preparo e Pix confirmado usam a opção de atualização de status. O aviso de pronto mantém o gatilho próprio. Confira o histórico de disparos. Falhas de envio não desfazem pagamentos.

Ative a impressão em apenas um monitor KDS. O navegador solicita impressão dos itens novos detectados após a ativação, inclusive acréscimos na comanda. A fila inicial não é impressa. Recarregar desativa a impressão. O diálogo depende do navegador e não há confirmação física nem reenvio automático.

## Prévia fiscal

No recibo de uma venda quitada, usuários com acesso financeiro podem baixar a prévia em JSON. O arquivo contém emitente, itens, totais, pagamentos em centavos e pendências. Não gera XML, assinatura, autorização ou transmissão à SEFAZ. O cadastro tributário e a integração com o emissor ainda precisam ser implementados e homologados.
