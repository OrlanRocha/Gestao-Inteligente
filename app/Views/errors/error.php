<?php
$code=(int)($errorStatus ?? 500);
$loja=preg_match('~^/loja(?:/|$)~',parse_url($_SERVER['REQUEST_URI'] ?? '/',PHP_URL_PATH) ?: '/');
$upgrade=!$loja && !empty($limite) && in_array(\App\Core\Auth::role(),['admin','dono'],true);
$titulo=!empty($limite) ? ($loja?'Loja indisponível':'Confira seu plano') : match($code) {
    404=>'Página não encontrada',403=>'Acesso restrito',400,422=>'Confira os dados',default=>'Algo saiu do esperado',
};
$texto=$loja && !empty($limite) ? 'A loja não pode receber este pedido agora. Fale com o estabelecimento.' : ($errorMessage ?? 'Tente novamente mais tarde.');
$destino=$upgrade?'/meu-plano':($loja && empty($limite)?'/loja':'/');
$esc=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $code ?> · <?= $titulo ?> | GEIN</title>
<link rel="icon" href="/assets/images/logo-icone.png">
<style>
@view-transition{navigation:auto}
*{box-sizing:border-box}
body{margin:0;background:#f5faf9;color:#15334a;font:17px/1.55 "Segoe UI",system-ui,sans-serif;min-height:100svh;display:grid;grid-template-rows:auto 1fr}
header,main{width:min(1050px,90%);margin:auto}
header{padding:28px 0;display:flex;align-items:center;gap:9px;font-size:23px;font-weight:800;letter-spacing:-1px;color:#087462}
main{display:grid;grid-template-columns:1fr 1.1fr;align-items:center;gap:7%;padding-bottom:9vh}
svg{width:100%;display:block;max-width:430px;margin:auto}
h1{font-size:clamp(36px,5vw,62px);line-height:1.06;letter-spacing:-.05em;margin:0}
p{color:#435f71;overflow-wrap:anywhere;margin:20px 0 28px;max-width:43ch}
nav{display:flex;gap:12px;flex-wrap:wrap}
[hidden]{display:none!important}a,button{display:inline-flex;align-items:center;justify-content:center;min-height:46px;border:1px solid #087563;border-radius:12px;padding:10px 20px;text-decoration:none;color:white;background:#087563;cursor:pointer;font:600 16px "Segoe UI",system-ui,sans-serif;transition:transform .2s,background .2s,box-shadow .2s}
button{color:#096558;background:transparent;border-color:#98c6bf}
a:hover,button:hover{transform:translateY(-3px);box-shadow:0 7px 16px #16463c20}
a:hover{background:#075e51}button:hover{background:#dff4ee}
:focus-visible{outline:3px solid #cb6913;outline-offset:4px}
details{margin-top:26px;font-size:15px;color:#435f71}
summary{cursor:pointer;width:fit-content;font-weight:600}
details[open] div{animation:mostrar .3s ease-out;padding-top:10px;overflow-wrap:anywhere}
article{animation:mostrar .52s ease-out}
#papel{animation:imprimir .9s cubic-bezier(.17,.65,.3,1)}
#luz{animation:piscar .32s 3}
@keyframes mostrar{from{opacity:0;transform:translateY(12px)}}
@keyframes imprimir{from{transform:translateY(-180px)}}
@keyframes piscar{50%{opacity:.25}}
@media(max-width:740px){header{padding:16px 0;font-size:20px}main{grid-template-columns:1fr;gap:16px;padding-bottom:34px;max-width:480px}svg{width:min(75%,280px)}p{margin:14px 0 21px}nav>*{flex:1;padding:10px 12px}details{margin-top:20px}}
@media(prefers-reduced-motion:reduce){::view-transition-group(*),*{animation:none!important;transition:none!important;transform:none!important}}
</style>
</head>
<body>
<header><img src="/assets/images/logo-icone.png" alt="" width="36" height="36">GEIN</header>
<main>
<svg viewBox="0 0 420 380" role="img" aria-label="Comprovante de erro <?= $code ?>">
<defs><clipPath id="saida"><rect x="80" y="158" width="260" height="218"/></clipPath></defs>
<circle cx="210" cy="190" r="173" fill="#d9f2ea"/>
<g fill="none" stroke="#199480" stroke-width="5" stroke-linecap="round"><path d="M52 83l-14-14m43-6-5-20m-38 71-21-4M356 283h22m-11-11v22"/></g>
<path fill="#fff" stroke="#17384a" stroke-width="6" d="M112 104V37h196v67Z"/>
<path d="M137 63h65m13 0h25" stroke="#98c6bf" stroke-width="6" stroke-linecap="round"/>
<rect x="64" y="87" width="292" height="144" rx="28" fill="#17384a"/>
<rect x="64" y="80" width="292" height="129" rx="28" fill="#39bfa7" stroke="#17384a" stroke-width="6"/>
<path d="M94 111h36" stroke="#17384a" stroke-width="7" stroke-linecap="round"/>
<circle id="luz" cx="322" cy="111" r="8" fill="#ffda82" stroke="#17384a" stroke-width="3"/>
<rect x="91" y="146" width="238" height="22" rx="11" fill="#17384a"/>
<g clip-path="url(#saida)"><g id="papel">
<path d="M111 148h198v190l-20-12-20 12-20-12-20 12-19-12-19 12-20-12-20 12-20-12-20 12Z" fill="white" stroke="#17384a" stroke-width="5" stroke-linejoin="round"/>
<path d="M135 190h150m-150 93h150" stroke="#a4bebf" stroke-width="3" stroke-dasharray="6 5"/>
<text x="210" y="259" text-anchor="middle" font-size="69" font-weight="800" fill="#17384a"><?= $code ?></text>
<path d="M169 304h82" stroke="#36b39b" stroke-width="6" stroke-linecap="round"/>
</g></g>
</svg>
<article>
<h1><?= $titulo ?></h1>
<p><?= $esc($texto) ?></p>
<nav><a href="<?= $destino ?>"><?= $upgrade?'Ver meu plano':($loja && empty($limite)?'Ver cardápio':'Ir ao início') ?></a>
<button type="button" id="voltar">Voltar</button></nav>
<details><summary>Detalhes do erro</summary><div>Código HTTP <?= $code ?><br>Endereço <?= $esc(parse_url($_SERVER['REQUEST_URI'] ?? '/',PHP_URL_PATH)) ?></div></details>
</article>
</main>
<script>
const voltar=document.getElementById('voltar');
if (document.referrer && new URL(document.referrer).origin===location.origin && history.length>1) {
    voltar.onclick=()=>history.back();
} else {
    voltar.textContent='Copiar código';
    voltar.onclick=async()=>{
        try {
            await navigator.clipboard.writeText(document.title);
            voltar.textContent='Código copiado';
        } catch {
            document.querySelector('details').open=true;
            voltar.textContent='HTTP <?= $code ?>';
        }
    };
}
</script>
</body></html>
