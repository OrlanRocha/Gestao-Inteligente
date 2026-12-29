// Cada campo marca o início de uma etapa. Preservamos os controles e regras do formulário original.
const etapasCadastro = {
    '/plataforma': [
        ['nome','Quem vai atender os lojistas?', 'Informe o nome e o e-mail de trabalho do atendente.'],
        ['senha','Como a pessoa vai entrar?', 'Crie uma senha inicial de pelo menos 12 caracteres. Ela não fica no rascunho.']
    ],
    '/clientes': [
        ['razao_social','Quem é o cliente?', 'Use o nome completo ou a razão social e o CPF ou CNPJ.'],
        ['email','Como entrar em contato?', 'Se não tiver os dados de contato, pode continuar sem eles.']
    ],
    '/fornecedores': [
        ['razao_social','De quem você compra?', 'Copie os dados da nota fiscal. O nome fantasia é o nome pelo qual você conhece a empresa.'],
        ['telefone','Como falar com o fornecedor?', 'Informe os contatos para os próximos pedidos. Use as observações para anotar detalhes da entrega.']
    ],
    '/usuarios': [
        ['nome','Quem vai usar o sistema?', 'Informe o nome da pessoa e o e-mail que ela vai usar para entrar.'],
        ['perfil','O que essa pessoa pode fazer?', 'Escolha o perfil conforme a função na loja. A senha inicial não fica no rascunho.']
    ],
    '/motoboys': [
        ['nome','Quem faz as entregas?', 'Confira o nome e o telefone para localizar a pessoa durante uma entrega.'],
        ['veiculo','Como serão as entregas?', 'Confira o veículo e a taxa combinada com o entregador.'],
        ['email','Acesso do entregador', 'Para criar um acesso, informe o e-mail e a senha inicial. A senha não fica no rascunho.']
    ],
    '/produtos': [
        ['sku','O que vai aparecer no cardápio?', 'Já criamos um código. Dê um nome ao produto e confira a categoria. A foto é opcional.'],
        ['preco_venda','Quanto o cliente vai pagar?', 'Confira o preço. Para descontar uma unidade em cada venda, escolha o item correspondente no estoque.']
    ],
    '/produtos/id/componentes': [
        ['insumo_id','Qual ingrediente vai no produto?', 'Escolha o item do estoque e, se quiser, dê um nome mais simples para o cliente.'],
        ['quantidade_consumo','Quanto vai em cada porção?', 'Confira a unidade de medida. Se houver opção de pedir mais, informe o preço do adicional.']
    ],
    '/cupons/criar': [
        ['codigo','Qual será o código?', 'Use um nome fácil de digitar, como VOLTE10.'],
        ['tipo','Quanto dar de desconto?', 'Escolha entre porcentagem e valor em reais. Confira o pedido mínimo e o limite de usos.'],
        ['validade','Quando o cupom pode ser usado?', 'Confira a data de validade e se quer deixar o cupom ativo.']
    ],
    '/caixa/terminais': [
        ['codigo','Como identificar o caixa?', 'Use um código diferente para cada caixa, como CX01.'],
        ['nome','Onde ele fica?', 'Dê um nome que a equipe reconheça, como Balcão principal.']
    ],
    '/meu-plano/filiais': [
        ['nome','Como se chama a filial?', 'Escolha um nome fácil de reconhecer, como Loja Centro.'],
        ['endereco','Onde fica a filial?', 'Informe rua, número, bairro e cidade.']
    ],
    '/estoque/compras': [
        ['fornecedor_id','De quem você vai comprar?', 'Escolha o fornecedor desta compra.'],
        ['itens[0][produto_id]','Quais são os itens?', 'Para cada produto, informe a quantidade e o custo de uma unidade.']
    ],
    '/financeiro': [
        ['tipo','Que conta é esta?', 'Escolha se você vai pagar ou receber. Descreva a conta para encontrá-la depois.'],
        ['valor','Quanto e quando?', 'Informe o valor total em reais e o dia do vencimento.']
    ],
    '/notificacoes': [
        ['tipo','Qual é o assunto?', 'Escolha o tipo de aviso e escreva um título curto.'],
        ['mensagem','O que você quer comunicar?', 'Explique o que a equipe deve fazer. Confira o texto antes de publicar.']
    ],
    '/lojistas': [
        ['nome_fantasia','Qual é a loja?', 'Informe o nome conhecido pelos clientes e os dados do documento da empresa.'],
        ['email','Como falar com o responsável?', 'Confira o e-mail antes de criar o acesso.'],
        ['plano_id','Qual foi o plano combinado?', 'Confira quantas pessoas poderão usar o sistema e a data de vencimento.'],
        ['criar_usuario','Criar acesso para o lojista?', 'Confira se o dono precisa de uma nova conta. A senha não fica no rascunho.']
    ],
    '/assinaturas': [
        ['cliente_id','Quem vai assinar?', 'Selecione o cliente e o plano contratado.'],
        ['inicio_vigencia','Por quanto tempo?', 'Confira o primeiro e o último dia da assinatura.']
    ],
    '/perfis': [
        ['nome','Qual é a função?', 'Use um nome como Supervisor. Confira o código e o nível de acesso.'],
        ['descricao','Quem poderá usar este perfil?', 'Descreva as responsabilidades. Depois de criar o perfil, configure as permissões.']
    ],
    '/pagamentos/beneficio': [
        ['codigo','Como chamar a promoção?', 'Escolha um código fácil de lembrar para o desconto no plano.'],
        ['percentual','Qual é o benefício?', 'Informe a porcentagem de desconto e até quando vale.']
    ]
};

function prepararCadastros(root) {
    for (const form of root.querySelectorAll('form[method="post"]:not(.passos)')) {
        const rota = new URL(form.action).pathname.replace(/^\/produtos\/\d+\/componentes$/, '/produtos/id/componentes');
        const etapas = etapasCadastro[rota];
        if (!etapas || form.elements._method || form.hasAttribute('data-confirm')) continue;
        const bloco = el => {
            while (el && el.parentElement !== form) el = el.parentElement;
            return el;
        };
        const blocos = etapas.map(([nome]) => bloco(form.elements.namedItem(nome)));
        const final = bloco(form.querySelector('button[type=submit],button:not([type])'));
        if (!final || blocos.includes(null) || new Set([...blocos,final]).size !== etapas.length+1) continue;
        if (rota === '/estoque/compras') {
            form.querySelector('#itens-compra').after(form.querySelector('#mais-item'));
            form.elements.fornecedor_id.required = true;
        }
        final.dataset.final = '';
        form.classList.remove('gein-inline');
        form.classList.add('gein-form-stack');
        etapas.forEach(([,titulo,ajuda],i) => {
            const h = document.createElement('h3');
            h.dataset.ajuda = ajuda;
            h.textContent = titulo;
            blocos[i].before(h);
        });
    }
}
