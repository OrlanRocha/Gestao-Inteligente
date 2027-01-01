const {chromium}=require('playwright-core');
const {spawn}=require('node:child_process');
const {once}=require('node:events');
const assert=require('node:assert/strict');
const {randomBytes}=require('node:crypto');
const net=require('node:net');

async function run(){
    const env={...process.env,GEIN_TEST_DB:'gein_test_'+randomBytes(8).toString('hex')};
    const fixture=spawn('php',['tests/fluxo-guia.php'],{env,stdio:['pipe','pipe','inherit']});
    const encerrado=once(fixture,'exit');
    let browser,server,ok=false;
    try {
        const senha=await Promise.race([once(fixture.stdout,'data').then(([line])=>line.toString().trim()),
            encerrado.then(()=>{throw Error('Falha ao preparar o banco temporário');})]);
        assert.match(senha,/^[a-f0-9]{32}$/);
        fixture.stdout.pipe(process.stdout,{end:false});
        const reserva=net.createServer().listen(0,'127.0.0.1');
        await once(reserva,'listening');
        const host='127.0.0.1:'+reserva.address().port;
        reserva.close();
        await once(reserva,'close');
        server=spawn('php',['-S',host,'-t','public','tests/fluxo-guia.php'],{env});
        server.stderr.on('data',line=>{if(/Fatal|Warning|GEIN .* linha/.test(line)) console.error(line.toString());});
        browser=await chromium.launch({channel:process.env.CHROME_CHANNEL || 'chrome',headless:true});
        const login=async (width,gestao=false)=>{
            const p=await browser.newPage({baseURL:'http://'+host,viewport:{width,height:860}});
            p.setDefaultTimeout(6000);
            p.on('pageerror',e=>console.error(e.message));
            await p.goto('/login');
            await p.fill('input[name=email]',gestao?'gestao@example.org':'dono@example.org');
            await p.fill('input[name=senha]',gestao?[...senha].reverse().join(''):senha);
            await p.click('form.form-login button[type=submit]');
            await p.waitForURL(gestao?'**/plataforma':'**/dashboard');
            return p;
        };

        if (!process.argv.includes('--rapido')) {
            // Renderiza a tela administrativa sem criar contas ou enviar o cadastro.
            const admin=await browser.newPage({viewport:{width:390,height:860}});
            admin.setDefaultTimeout(5000);
            const html=require('node:child_process').execFileSync('php',['-r',
                'require "app/autoload.php"; $_SESSION["_auth_user"]=["perfil"=>"admin"]; $fila=$eventos=$acessosSaas=[]; $csrf=""; require "app/Views/rede/painel.php";'
            ],{encoding:'utf8'});
            await admin.route('http://localhost:8300/teste', route=>route.fulfill({
                contentType:'text/html; charset=utf-8',body:'<body class="gein-admin">'+html+'</body>'
            }));
            await admin.goto('http://localhost:8300/teste');
            await admin.addStyleTag({path:'public/assets/css/passos.css'});
            for (const file of ['passos','administrativo']) await admin.addScriptTag({path:'public/assets/js/'+file+'.js'});
            await admin.click('#novo-cadastro summary');
            const next=()=>admin.click('[data-avancar]');
            const fill=async data=>{
                for (const [name,value] of Object.entries(data)) await admin.fill('[name='+name+']',value);
            };
            await next();
            assert.equal(await admin.isVisible('[name=url]'),false);
            assert.match(await admin.innerText('.passos-aviso'),/Preencha/);
            await fill({empresa:'Loja Sul',documento:'123',responsavel:'Ana'});
            await next();
            assert.equal(await admin.inputValue('[name=empresa_id]'),'loja_sul');
            assert.equal(await admin.inputValue('[name=url]'),'http://loja-sul.localhost:8300');
            await fill({empresa_id:'sul',url:'http://sul.localhost:8300'});
            await next();
            await fill({email:'ana@example.org',senha:'teste-secreto-1'});
            await next();
            await fill({admin:'ana@example.org',senha_admin:'teste-secreto-1'});
            await next();
            assert.equal(await admin.isVisible('[name=acao]'),false);
            await fill({admin:'admin@example.org',senha_admin:'teste-secreto-2'});
            await next();
            const resumo=await admin.innerText('.passos-resumo');
            assert.match(resumo,/Loja Sul/);
            assert.doesNotMatch(resumo,/secreto/);
            await admin.click('text=Voltar');
            assert.equal(await admin.inputValue('[name=admin]'),'admin@example.org');
            await admin.click('text=Ver todos os campos');
            assert.ok(await admin.isVisible('[name=empresa]') && await admin.isVisible('[name=acao]'));
            await admin.close();
            console.log('OK cadastro guiado da empresa e conferência sem senhas');
        }
        const a=await login(1280);
        const salvar=async(p,sel)=>{
            const resposta=p.waitForResponse(r=>r.url().endsWith('/dashboard/guia'));
            await p.click(sel);
            assert.equal((await resposta).status(),200);
            await p.waitForFunction(()=>!document.querySelector('#guia-sync').textContent);
        };
        const abrir=async(p,etapa)=>{
            await p.goto('/dashboard');
            const item=p.locator('[data-step="'+etapa+'"]');
            if(!await item.evaluate(e=>e.open)) await item.locator('summary').click();
            await item.locator('a').click();
            if (['estoque','produtos'].includes(etapa)) await p.waitForSelector('#gein-side-modal form.passos:not([inert])');
        };
        assert.equal(await a.textContent('#op-progress'),'0 de 6');
        const invalido=await a.request.post('/dashboard/guia',{data:{_uo:'0',alteracoes:{delivery:true}}});
        assert.equal(invalido.status(),403);
        await a.evaluate(()=>{
            const guia=document.querySelector('#primeiros-passos');
            localStorage.setItem(guia.dataset.key,JSON.stringify({delivery:true}));
        });
        const migrado=a.waitForResponse(r=>r.url().endsWith('/dashboard/guia'));
        await a.reload();
        assert.equal((await migrado).status(),200);
        await a.waitForFunction(()=>document.querySelector('#op-progress').textContent==='1 de 6');
        assert.ok(await a.evaluate(()=>!localStorage.getItem(document.querySelector('#primeiros-passos').dataset.key)));
        console.log('OK proteção de sessão e importação das preferências antigas');
        await salvar(a,'#op-close');
        const b=await login(390);
        assert.equal(await b.locator('#primeiros-passos').evaluate(e=>e.open),false);
        assert.equal(await b.textContent('#op-progress'),'1 de 6');
        await salvar(b,'.op-guide');
        console.log('OK retomada em outra sessão');
        if (process.argv.includes('--rapido')) {
            const form=b.locator('#op-quick');
            await form.locator('[name=nome]').fill('Suco natural');
            await form.locator('[name=quantidade]').fill('1');
            await b.waitForSelector('#op-unit-tip');
            await form.locator('[name=quantidade]').fill('5');
            await form.locator('[name=preco]').fill('0');
            await form.locator('button[type=submit]').click();
            await b.waitForSelector('#op-quick [role=alert]');
            await form.locator('[name=preco]').fill('8,50');
            const created = b.waitForResponse(r=>r.url().endsWith('/dashboard/produto'));
            await form.locator('button[type=submit]').click();
            const result=await created;
            if (result.status() !== 201) assert.fail((await result.text()).slice(0,180));
            await b.waitForFunction(()=>document.querySelector('#op-progress')?.textContent==='3 de 6');
            await b.click('#op-all');
            await b.waitForSelector('[data-step=delivery] summary');
            await b.click('#op-all');
            console.log('OK cadastro rápido e revisão das etapas');
        } else {
            const salvo=async p=>p.waitForSelector('.passos-rascunho:has-text("Rascunho salvo")');
            const descartar=async p=>{
                p.once('dialog',dialog=>dialog.accept());
                await p.click('text=Descartar rascunho');
                await p.waitForSelector('.passos-rascunho:has-text("descartado")');
            };
            const status=await a.evaluate(async ()=>{
                const {csrf,uo}=document.querySelector('script[data-uo][data-csrf]').dataset;
                const tentar=async dados=>(await fetch('/dashboard/rascunho',{
                    method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},
                    body:JSON.stringify({csrf,_uo:Number(uo),rota:'/clientes',acao:'ler',...dados})
                })).status;
                return [await tentar({csrf:'invalido'}),await tentar({_uo:Number(uo)+1}),
                    await tentar({rota:'/lojistas'}),await tentar({acao:'salvar',versao:'',dados:{campos:{senha:'teste'}}})];
            });
            assert.deepEqual(status,[403,403,403,422]);
            const gestor=await login(1280,true);
            const restrito=await gestor.request.get('http://'+host+'/ponto/folha?csv=1',{headers:{Accept:'application/json'}});
            assert.equal(restrito.status(),403);
            await gestor.goto('/planos/recursos');
            const areaDP=gestor.locator('.rec-area').first();
            await areaDP.locator('summary').click();
            await areaDP.locator('[value=pessoal]').uncheck();
            assert.equal(await areaDP.locator(':checked').count(),0);
            await areaDP.locator('[value=dp_ferias]').check();
            assert.ok(await areaDP.locator('[value=pessoal]').isChecked());
            const verificarGuia=async (p,url,botao)=>{
                console.log('Verificando',url);
                await p.goto(url);
                if (url==='/caixa') await p.click('[data-tab-target=caixa-tab-terminais]');
                await p.click('#btn-'+botao);
                await p.waitForSelector('#gein-side-modal form.passos .passos-rascunho:has-text("Salvamos")');
            };
            await verificarGuia(gestor,'/perfis','novo-perfil');
            await verificarGuia(gestor,'/assinaturas','nova-assinatura');
            await gestor.goto('/lojistas');
            await gestor.click('#btn-novo-lojista');
            await gestor.click('text=Ver todos os campos');
            await gestor.fill('[name=nome_fantasia]','Flor de Maio');
            await gestor.fill('[name=senha_inicial]','segredo-de-teste');
            await salvo(gestor);
            const central='/dashboard/pendencias';
            await gestor.goto(central);
            await gestor.click('.central-item:has-text("Flor de Maio") a');
            await a.goto(central);
            assert.equal(await a.locator('.central-item').count(),0);
            await gestor.waitForSelector('.passos-rascunho:has-text("Retomamos")');
            assert.equal(await gestor.inputValue('[name=nome_fantasia]'),'Flor de Maio');
            assert.equal(await gestor.inputValue('[name=senha_inicial]'),'');
            await descartar(gestor);
            await gestor.close();
            for (const [url,botao] of [['fornecedores','novo-fornecedor'],['usuarios','novo-usuario'],
                ['motoboys','novo-motoboy'],['cupons','novo-cupom'],['caixa','novo-terminal'],['notificacoes','nova-notif']]) {
                await verificarGuia(a,'/'+url,botao);
            }
            for (const [url,field] of [['/financeiro','vencimento'],['/meu-plano','endereco']]) {
                await a.goto(url);
                await a.waitForSelector('form.passos:has([name='+field+']) .passos-rascunho:has-text("Salvamos")',{state:'attached'});
            }
            for (const p of [a,b]) {
                if (p===a) {
                    await p.goto('/clientes');
                    await p.click('#btn-novo-cliente');
                } else {
                    await p.goto(central);
                    const item=p.locator('.central-item[data-cadastro="/clientes"]');
                    await item.locator('summary').click();
                    await item.locator('button[value=hora]').click();
                    await item.getByText(/Lembrete marcado/).waitFor();
                    const simulado=once(fixture.stdout,'data');
                    fixture.stdin.write('lembrete\n');
                    await simulado;
                    await p.goto('/dashboard');
                    await p.locator('.central-link:has-text("Lembretes de cadastro (1)")').click();
                    await item.getByText('Hora de continuar').waitFor();
                    assert.ok(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
                    if (process.env.GEIN_QA_CENTRAL) await p.screenshot({path:process.env.GEIN_QA_CENTRAL});
                    await item.locator('summary').click();
                    await item.locator('button[value=cancelar]').click();
                    await p.waitForFunction(()=>document.querySelector('.central-item') && !document.querySelector('.central-item button[value=cancelar]'));
                    await item.locator('a').click();
                }
                if (p===a) {
                    await p.fill('#nc-nome','Ana');
                    await p.fill('#nc-doc','12345678901');
                    await p.click('[data-avancar]');
                    await salvo(p);
                }
            }
            await b.waitForSelector('.passos-rascunho:has-text("Retomamos")');
            assert.equal(await b.inputValue('#nc-nome'),'Ana');
            assert.ok(await b.isVisible('#nc-tel'));
            await b.fill('#nc-email','ana@example.org');
            await salvo(b);
            await a.fill('#nc-email','outra@example.org');
            await a.waitForSelector('.passos-rascunho:has-text("outra janela")');
            await descartar(b);
            assert.equal(await b.inputValue('#nc-nome'),'');
            await b.goto(central);
            assert.equal(await b.locator('.central-item').count(),0);
            console.log('OK central, acesso por perfil, atalhos e lembretes');
            console.log('OK rascunhos administrativos, senha excluída, retomada em outra sessão, conflito e descarte');
            await b.goto('/ponto');
            const escolhido=await b.selectOption('#ponto-entrada select',{index:1});
            b.once('dialog',d=>d.accept());
            await b.click('#ponto-entrada button[type=submit]');
            await b.waitForSelector('#ponto-tab-abertos article');
            await b.goto(central);
            await b.click('a[href="/ponto"]:has-text("Conferir ponto")');
            for (const passo of ['intervalo','voltar','pausa','voltar']) {
                b.once('dialog',d=>d.accept());
                await b.click('#ponto-tab-abertos button[value='+passo+']');
                await b.waitForSelector('#ponto-tab-abertos button[value='+(passo==='voltar'?'intervalo':'voltar')+']');
            }
            const saida=b.locator('#ponto-tab-abertos form[action$="/encerrar"]').first();
            const erros=await saida.evaluate(async (form,colaborador)=>{
                const dados=new FormData(form);
                const enviar=async (url)=> (await fetch(url,{method:'POST',headers:{Accept:'application/json'},body:dados})).status;
                dados.set('colaborador_id',colaborador);
                dados.set('fim','2000-01-01T12:00');
                const anterior=await enviar(form.action);
                dados.set('inicio','2099-01-01T12:00');
                const futuro=await enviar('/ponto');
                dados.delete('inicio');
                const duplicado=await enviar('/ponto');
                dados.delete('csrf');
                dados.delete('fim');
                return [anterior,futuro,duplicado,await enviar(form.action)];
            },escolhido[0]);
            assert.ok(erros.every(status=>status>=400 && status<500),String(erros));
            b.once('dialog',d=>d.accept());
            await saida.locator('button').click();
            await b.waitForSelector('#ponto-entrada');
            await b.click('[data-tab-target=ponto-tab-historico]');
            await b.waitForSelector('#ponto-tab-historico article:has-text("Saída em")');
            await b.fill('#ponto-nome','inexistente');
            await b.waitForSelector('#ponto-resumo:has-text("Nenhum")');
            await b.click('#ponto-limpar');
            await b.waitForSelector('#ponto-resumo:has-text("min nos turnos encerrados")');
            // Simula uma lista longa no navegador sem alterar o ponto no banco.
            await b.locator('#ponto-tab-historico article').first().evaluate(linha=>{
                for (let i=0;i<6;i++) {
                    const copia=linha.cloneNode(true);
                    copia.dataset.nome='Registro '+i;
                    linha.after(copia);
                }
            });
            await b.click('#ponto-limpar');
            const historico=b.locator('#ponto-tab-historico');
            assert.equal(await historico.locator('article:visible').count(),5);
            await historico.getByText('Próxima',{exact:true}).click();
            assert.equal(await historico.locator('article:visible').count(),2);
            await b.fill('#ponto-nome','Registro 5');
            assert.equal(await historico.locator('article:visible').count(),1);
            assert.equal(await historico.locator('.paginas-ponto').isVisible(),false);
            await b.goto(central);
            assert.equal(await b.locator('a:has-text("Conferir ponto")').count(),0);
            await b.goto('/ponto/horas');
            await b.click('[data-tab-target=horas-jornada]');
            await b.selectOption('#definir-jornada select[name=pessoa]',escolhido[0]);
            await b.fill('#definir-jornada input[name=dia]','2025-04-30');
            await b.locator('.jornada-semana input').first().fill('08:00');
            await b.click('#copiar-jornada');
            await b.click('#definir-jornada button[type=submit]');
            await b.click('#gm-confirm');
            await b.waitForSelector('summary:has-text("Consultar jornadas")',{state:'attached'});
            await b.click('[data-tab-target=horas-ajustes]');
            await b.waitForSelector('#horas-ajustes [name=motivo]');
            await b.click('[data-tab-target=horas-equipe]');
            await b.click('summary:has-text("Conferir dia a dia")');
            await b.waitForSelector('.jornada-pessoa:has-text("Saldo final")');
            const csv=await b.request.get('http://'+host+'/ponto/horas?formato=csv');
            assert.match(await csv.text(),/Saldo anterior/);
            assert.ok(await b.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
            if (process.env.GEIN_QA_HORAS) await b.screenshot({path:process.env.GEIN_QA_HORAS,fullPage:true});
            console.log('OK entrada, pausas, saída, histórico, jornada e relatório CSV');
            await b.goto('/pessoal');
            await b.fill('#dp-guia [name=descricao]','Atendente');
            await b.fill('#dp-guia [name=inicio]','2025-01-01');
            await b.click('#dp-guia [data-next]');
            await b.click('#dp-guia button:has-text("Salvar para")');
            await b.waitForSelector('.folha-linha:has-text("Atendente")');
            await b.click('a[href*="aba=cursos"]');
            for (const [campo,valor] of Object.entries({descricao:'Formação digital',instituicao:'LinkedIn Learning',horas:'1',minutos:'7',inicio:'2024-01-01',fim:'2025-02-01',codigo:'ABC'})) {
                await b.fill('#dp-guia [name='+campo+']',valor);
            }
            const pdfCurso=Buffer.from('%PDF-1.4');
            await b.setInputFiles('#dp-guia [name=arquivo]',{name:'exemplo.pdf',mimeType:'application/pdf',buffer:pdfCurso});
            await b.click('#dp-guia [data-next]');
            await b.click('#dp-guia button:has-text("Salvar para")');
            await b.waitForSelector('.curso-alertas a:has-text("Formação digital")');
            await b.click('.avisos-dp > summary');
            await b.fill('.avisos-dp [name=prazos]','45, 10, 0');
            await b.check('.avisos-dp [name="canais[pessoa][email]"]');
            await b.click('.avisos-dp button:has-text("Salvar lembretes")');
            await b.click('#gm-confirm');
            await b.waitForURL(/avisos=1/);
            assert.equal(await b.inputValue('.avisos-dp [name=prazos]'),'45, 10, 0');
            assert.ok(await b.isChecked('.avisos-dp [name="canais[pessoa][email]"]'));
            await b.goto('/portal?mes=2025-04');
            await b.waitForSelector('#certificados .ficha-curso:has-text("1h 7min")');
            const downloadCurso=await b.locator('#certificados a').getAttribute('href');
            assert.deepEqual(await (await b.request.get(new URL(downloadCurso,b.url()).href)).body(),pdfCurso);
            console.log('OK cadastro, aviso e download do certificado pelo portal');
            await b.waitForSelector('h3:has-text("Meu ponto")');
            await b.goto('/fiscal');
            await b.waitForSelector('input[name=nota]');
            console.log('OK admissão guiada, portal e documentos fiscais');
            await b.goto('/ponto/folha?mes=2025-04');
            const pagamento=b.locator('#folha-dados');
            await pagamento.locator('select[name=modo]').selectOption('folha');
            await pagamento.locator('[name=salario]').fill('2200,00');
            await pagamento.locator('[name=divisor]').fill('220');
            await pagamento.locator('[name=entrada]').fill('08:00');
            await pagamento.locator('[name=inss]').fill('150');
            await pagamento.locator('[name=irrf]').fill('0');
            assert.ok(await b.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
            if (process.env.GEIN_QA_FOLHA) await b.screenshot({path:process.env.GEIN_QA_FOLHA,fullPage:true});
            await pagamento.getByText('Salvar e conferir o ponto').click();
            await b.selectOption('select[aria-label="Ausência em 2025-04-30"]','falta');
            await b.click('text=Salvar e conferir valores');
            await b.waitForSelector('.folha-linha:has-text("1.970,00")');
            await b.click('a[href*="aba=verbas"]');
            const guiaVerbas=b.locator('#guia-verbas');
            await guiaVerbas.locator('[name=taxa]').selectOption('2');
            for (const botao of ['proximo','voltar','proximo','proximo']) await guiaVerbas.locator('[data-'+botao+']').click();
            await guiaVerbas.locator('[type=submit]').click();
            await b.waitForSelector('text=Depósito R$ 42,40');
            const individual=await b.locator('a[href*="holerite=individual"]').getAttribute('href');
            assert.match(await (await b.request.get(new URL(individual,b.url()).href)).text(),/PRÉVIA/);
            await b.click('text=Conferir total da filial');
            await b.check('.folha-check input');
            await b.click('text=Fechar mês da filial');
            await b.click('#gm-confirm');
            await b.waitForSelector('summary:has-text("Reabrir para corrigir")');
            const pago=await b.request.get('http://'+host+'/ponto/folha?mes=2025-04&csv=1');
            assert.match(await pago.text(),/1970,00/);
            const lote=await (await b.request.get('http://'+host+'/ponto/folha?mes=2025-04&holerite=todos')).text();
            assert.match(lote,/Fechamento #/);
            assert.match(lote,/1.970,00/);
            console.log('OK fechamento mensal e demonstrativo por filial');
            await abrir(b,'estoque');
            const codigo=await b.inputValue('#np-sku');
            assert.match(codigo,/^[A-F0-9]{12}$/);
            await b.fill('#np-desc','Suco de laranja');
            await b.click('[data-avancar]');
            await b.fill('#np-qtd','4');
            await b.click('[data-avancar]');
            await b.fill('#np-preco','8.50');
            await b.click('[data-avancar]');
            await b.waitForSelector('.passos-resumo:has-text("Suco de laranja")');
            await b.click('[aria-label="Alterar Quantidade inicial"]');
            await b.fill('#np-qtd','5');
            await b.click('[data-avancar]');
            await b.click('#gein-side-modal form button[type=submit]');
            await b.waitForSelector('td code:text("'+codigo+'")');
            console.log('OK estoque');
            await abrir(a,'produtos');
            const modal=a.locator('#gein-side-modal form');
            await modal.locator('[name=sku]').fill('SUCO');
            await modal.locator('[name=nome]').fill('Suco natural');
            await modal.locator('[data-avancar]').click();
            await modal.locator('[name=preco_venda]').fill('8.50');
            await modal.locator('[name=estoque_id]').selectOption({index:1});
            await modal.locator('[data-avancar]').click();
            await modal.locator('button[type=submit]').click();
            await a.waitForSelector('td strong:text("Suco natural")');
        }
        await a.goto('/dashboard');
        assert.equal(await a.textContent('#op-progress'),'3 de 6');
        const vitrine=a.waitForEvent('popup');
        await a.click('[data-step=loja] a');
        const menu=await vitrine;
        await menu.waitForSelector('.if-prod-title:text("Suco natural")');
        await menu.close();
        await salvar(a,'[data-step=loja] button');
        console.log('OK cadastro no cardápio e conferência da vitrine');
        await abrir(b,'caixa');
        assert.equal(await b.textContent('.op-heading h1'),'Caixa');
        await b.click('#caixa-sem-troco');
        assert.equal(await b.inputValue('#caixa-abertura'),'0');
        await b.fill('#caixa-abertura','50');
        await b.click('form[action="/caixa/abrir"] button[type=submit]');
        await b.waitForSelector('#fechamento-valor');
        console.log('OK caixa aberto');
        await abrir(a,'pos');
        await a.click('.pos-product-card');
        await a.click('[data-act=inc]');
        await a.click('[data-pay=dinheiro]');
        await a.click('#pos-finalizar-wrap');
        assert.ok(await a.isChecked('#pos-finalizar'));
        await a.click('#pos-submit-btn');
        await a.waitForURL(/\/pos\?recibo=\d+/);
        await b.goto('/dashboard');
        assert.equal(await b.textContent('#op-progress'),'6 de 6');
        await salvar(b,'#op-close');
        await a.goto('/dashboard');
        assert.equal(await a.locator('#primeiros-passos').evaluate(e=>e.open),false);
        ok=true;
    } finally {
        await browser?.close();
        server?.kill();
        if (fixture.exitCode===null) fixture.stdin.end(ok?'verificar\n':'encerrar\n');
        const [code]=await encerrado;
        assert.equal(code,0);
    }
}
run().catch(e=>{console.error(e);process.exitCode=1;});
