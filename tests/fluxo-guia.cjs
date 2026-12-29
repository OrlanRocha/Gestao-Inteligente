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
        const login=async width=>{
            const p=await browser.newPage({baseURL:'http://'+host,viewport:{width,height:860}});
            p.setDefaultTimeout(6000);
            p.on('pageerror',e=>console.error(e.message));
            await p.goto('/login');
            await p.fill('input[name=email]','dono@example.org');
            await p.fill('input[name=senha]',senha);
            await p.click('form.form-login button[type=submit]');
            await p.waitForURL('**/dashboard');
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
            await form.locator('button').click();
            await b.waitForSelector('#op-quick [role=alert]');
            await form.locator('[name=preco]').fill('8,50');
            const created = b.waitForResponse(r=>r.url().endsWith('/dashboard/produto'));
            await form.locator('button').click();
            const result=await created;
            if (result.status() !== 201) assert.fail((await result.text()).slice(0,180));
            await b.waitForFunction(()=>document.querySelector('#op-progress')?.textContent==='3 de 6');
            await b.click('#op-all');
            await b.waitForSelector('[data-step=delivery] summary');
            await b.click('#op-all');
            console.log('OK cadastro rápido e revisão das etapas');
        } else {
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
            await modal.locator('[name=preco_venda]').fill('8.50');
            await modal.locator('[name=estoque_id]').selectOption({index:1});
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
