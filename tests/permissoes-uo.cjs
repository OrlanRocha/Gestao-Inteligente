const {chromium}=require('playwright-core');
const assert=require('node:assert/strict');
const html=require('node:child_process').execFileSync('php',['-r',String.raw`
require 'app/autoload.php';
$e=fn($s)=>htmlspecialchars($s);
$uo=0;$unidades=[0=>'Matriz',1=>'Norte'];$csrf='';$alteracoes=[];
$equipe=[['id'=>3,'nome'=>'Ana','ativo'=>1,'perfil'=>'gerente','unidade_id'=>0],
 ['id'=>4,'nome'=>'Bia','ativo'=>1,'perfil'=>'operador','unidade_id'=>1]];
$cargos=[['id'=>1,'nome'=>'Balcão','unidade'=>0,'modulos'=>'["pos"]']];
$acessos=[4=>[0=>['caixa']]];
$liberados=['pos','caixa','estoque'];
foreach (['gerente'=>['pos','caixa','estoque'],'operador'=>['caixa']] as $k=>$v)
 $perfisUo[$k]=['nome'=>$k,'regras'=>App\Models\PerfilModel::normalizarMatriz($v)];
require 'app/Views/rede/permissoes.php';
`],{encoding:'utf8'});
(async()=>{
 const browser=await chromium.launch({channel:process.env.CHROME_CHANNEL||'chrome'});
 try{
  const page=await browser.newPage();
  await page.setContent(html);
  await page.addScriptTag({path:'public/assets/js/permissoes-uo.js'});
  await page.selectOption('#uo-par','4');
  const cells=page.locator('tr:has(input[value=estoque]) td');
  assert.match(await cells.nth(1).innerText(),/Ver/);
  assert.equal(await cells.nth(3).innerText(),'Perfil bloqueia');
  await page.selectOption('#uo-modelo',{label:'Cozinha'});
  await page.click('#uo-aplicar');
  assert.equal(await cells.nth(2).innerText(),'Desmarcado');
  await page.selectOption('#uo-perfil','operador');
  assert.ok(await page.isDisabled('[name=tipo]'));
  await page.click('#uo-editor [type=reset]');
  await page.waitForSelector('[name=tipo]:enabled');
  assert.match(await cells.nth(2).innerText(),/Ver/);
  await page.selectOption('#uo-origem','4,0');
  await page.click('#uo-copiar');
  assert.deepEqual(await page.locator('[name="modulos[]"]:checked').evaluateAll(cs=>cs.map(c=>c.value)),['caixa']);
  await page.selectOption('#uo-modelo',{label:'Da unidade · Balcão'});
  await page.click('#uo-aplicar');
  assert.deepEqual(await page.locator('[name="modulos[]"]:checked').evaluateAll(cs=>cs.map(c=>c.value)),['pos']);
  await page.click('summary:has-text("Definir prazo")');
  await page.check('[name="pessoas[]"][value="4"]');
  await page.check('[name="unidades[]"][value="1"]');
  await page.fill('[name=ate]','2030-12-01');
  let mensagem='';
  page.once('dialog',async d=>{mensagem=d.message();await d.dismiss()});
  await page.click('button[value=lote]');
  assert.match(mensagem,/Bia.*Norte.*01\/12\/2030/s);
  console.log('OK comparação, modelo, simulação e restauração');
 }finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
