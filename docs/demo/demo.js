const pages=[
 ['dashboard','Visão geral','Confira o faturamento e os indicadores da unidade.'],
 ['pos','PDV','Veja o pedido de dois sucos ou experimente a venda simulada.'],
 ['caixa','Caixa','Confira o troco inicial, as vendas e o saldo em gaveta.'],
 ['estoque','Estoque','Veja a baixa de duas unidades depois da venda.'],
 ['loja','Cardápio','Conheça a vitrine digital que o cliente acessa.'],
 ['delivery','Entregas','Acompanhe os pedidos de delivery por etapa.'],
 ['kds','Cozinha','Veja o pedido enviado pelo PDV na fila de preparo.'],
 ['relatorios','Relatórios','Compare receitas, pagamentos e vendas por produto.'],
 ['rede','Unidades','Alterne entre filiais e confira o resultado consolidado.'],
 ['ponto','Ponto','Consulte a jornada e o banco de horas por filial.'],
 ['folha','Folha','Confira o demonstrativo de um mês fechado.'],
 ['cursos','Certificados','Localize cursos vencidos e os avisos da filial.'],
 ['portal','Meu portal','Veja o ponto, o holerite e os certificados do funcionário.'],
 ['plataforma','Administração','Acompanhe contratos e atendimento aos lojistas.'],
 ['planos','Planos','Conheça os limites e módulos oferecidos pelo sistema.']
];
const $=s=>document.querySelector(s),nav=$('nav'),screenImg=$('#screen');
pages.forEach(([key,title])=>{
 const a=document.createElement('a');a.href='#'+key;a.textContent=title;nav.append(a)
});
let i=0;
function render(){
 i=Math.max(0,pages.findIndex(([k])=>k===location.hash.slice(1)));
 const [key,title,desc]=pages[i];
 [...nav.children].forEach((a,n)=>n===i?a.setAttribute('aria-current','page'):a.removeAttribute('aria-current'));
 nav.scrollLeft=nav.children[i].offsetLeft-nav.offsetLeft;
 $('#count').textContent=(i+1)+' / '+pages.length+'   ·   '+(i>=13?'Plataforma':key==='loja'?'Cliente':key==='portal'?'Funcionário':'Lojista');
 $('h1').textContent=title; $('#info').textContent=desc;
 screenImg.alt='Tela do GEIN — '+title; screenImg.src='telas/'+key+'.png';
 $('#links').replaceChildren();
 for(const [dest,x,y,w,h] of routes[key]){
  const a=document.createElement('a');a.className='spot';a.href='#'+dest;
  a.title=pages.find(p=>p[0]===dest)[1];a.setAttribute('aria-label',a.title);
  a.style.cssText='left:'+x/14.4+'%;top:'+y/8.6+'%;width:'+w/14.4+'%;height:'+h/8.6+'%';
  $('#links').append(a)
 }
 $('#window').scrollLeft=0;$('#prev').disabled=!i;$('#next').textContent=i===pages.length-1?'Voltar ao início':'Próxima →';
}
window.onhashchange=render;render();
$('#prev').onclick=()=>location.hash=pages[i-1][0];
$('#next').onclick=()=>location.hash=pages[(i+1)%pages.length][0];
$('#mark').onclick=e=>e.target.setAttribute('aria-pressed',document.body.classList.toggle('marked'));
$('#zoom').onclick=e=>e.target.textContent=document.body.classList.toggle('zoom')?'Ajustar':'Ampliar';
let q=2;const money=n=>n.toLocaleString('pt-BR',{style:'currency',currency:'BRL'});
function update(){ $('#qty').textContent=q+' un.';$('output').textContent=money(q*8.5);$('#less').disabled=q<=1;$('#more').disabled=q>=5;$('#receipt').textContent='';$('#pay').disabled=false }
$('#sale').onclick=()=>{q=2;update();$('dialog').showModal()};
$('#close').onclick=()=>$('dialog').close();
$('#less').onclick=()=>{q--;update()};$('#more').onclick=()=>{q++;update()};
$('select').onchange=update;
$('#pay').onclick=()=>{
 const m=$('select').value;
 $('#receipt').textContent='Simulação concluída · '+m+' · '+money(q*8.5)+' · Estoque restante de '+(5-q)+' un. · Gaveta com '+money(50+(m==='Dinheiro'?q*8.5:0));
 $('#pay').disabled=true
};
