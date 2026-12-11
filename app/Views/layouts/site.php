<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?= htmlspecialchars($title ?? 'Gestão Inteligente', ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="shortcut icon" href="/assets/images/logo-icone.png" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="/assets/css/estilo.css">
    <link rel="stylesheet" type="text/css" href="/assets/css/animate.css">
    <link rel="stylesheet" type="text/css" href="/assets/css/mediaQueries.css">
    <link rel="stylesheet" type="text/css" href="/assets/css/all.min.css">
    <link rel="stylesheet" type="text/css" href="/assets/css/gein-overrides.css">
</head>
<body>
    <?php
        $nomeUser = (string) ($authUser['nome'] ?? '');
        $partesNome = array_values(array_filter(explode(' ', trim($nomeUser))));
        $siglaUser = !empty($partesNome)
            ? strtoupper(substr($partesNome[0], 0, 1) . (isset($partesNome[1]) ? substr($partesNome[1], 0, 1) : ''))
            : 'GE';
    ?>
    <div class="nav-mobile color-bg-vd">
        <ul class="nav" style="background: #3DBFA7 !important">
            <a href="/planos" title="Planos"><li class="p-4 nav-branco starter r-radius-3">Veja nossos Planos</li></a>
            <br>
            <a title="Início" href="/"><li class="btn-nav p-6 m-b-6 corNavBtn ativo">Início</li></a>
            <a title="Contato" href="/#contato"><li class="btn-nav p-6 m-b-4 corNavBtn">Contato</li></a>
            <?php if (!empty($authUser)): ?>
                <a title="Dashboard" href="/dashboard"><li class="btn-nav p-6 m-b-4 corNavBtn">Dashboard</li></a>
                <a title="Sair" href="/logout"><li class="btn-nav p-6 m-b-4 at_vermelho">Sair</li></a>
            <?php else: ?>
                <a title="Entrar" href="/login"><li class="btn-nav p-6 m-b-4 corNavBtn">Entrar</li></a>
            <?php endif; ?>
        </ul>
    </div>

    <div class="main">
        <header class="p-2 p-b-0 txt-center color-bg-vd">
            <div style="max-width: 980px; margin: 0 auto;">
                <span class="f-left btn-nav-mob">
                    <label class="unselect f-s-6 cor-f-branco">&#9776;</label>
                </span>
                <div class="p-t-6 navBarP">
                    <a class="p-4 nav-branco starter" href="/planos" title="Planos">Veja nossos Planos</a>
                    <a class="p-4 nav-branco ativo-h" href="/" title="Início">Início</a>
                    <a class="p-4 nav-branco" href="/#contato" title="Contato">Contato</a>
                    <?php if (!empty($authUser)): ?>
                        <span class="dropdown">
                            <span class="btn-nav p-4 m-l-2 f-right r-circle btn_hover ativo"><?= htmlspecialchars($siglaUser, ENT_QUOTES, 'UTF-8'); ?></span>
                            <span class="drop_user d_hide txt-left">
                                <a href="/dashboard" class="btn-nav m-b-1 p-4 ativo">Dashboard <i class="fas fa-chart-line f-right"></i></a>
                                <a href="/pdv" class="btn-nav m-b-1 p-4 ativo">PDV <i class="fas fa-cash-register f-right"></i></a>
                                <a href="/logout" class="btn-nav p-4 m-b-1 at_vermelho">Sair <i class="fas fa-external-link-alt f-right"></i></a>
                            </span>
                        </span>
                    <?php else: ?>
                        <a href="/login"><span class="btn-nav p-3 m-l-2 f-right r-circle btn_hover ativo" title="Ir para a Página de Acesso"><i class="fas fa-user-lock f-s-3"></i></span></a>
                    <?php endif; ?>
                </div>
                <div class="grid-5-5">
                    <div class="txt-left">
                        <div class="imgSiteLogo">
                            <img src="/assets/images/ideia.png" alt="GEIN">
                        </div>
                        <div class="txt-center cx-LogoNome">
                            <h1 class="sensei cor-f-branco f-400" style="font-size: 7rem;">GEIN</h1>
                            <p class="sensei cor-f-branco nomeLogoP">GESTÃO INTELIGENTE</p>
                        </div>
                        <div class="txt-center">
                            <h3 class="sensei cor-f-branco f-s-8">CUIDANDO DO SEU NEGÓCIO</h3>
                        </div>
                    </div>
                    <div class="p-8 animate"><img src="/assets/images/hero-img.png" alt="Gestão Inteligente"></div>
                </div>
            </div>
        </header>

        <?= $content ?? '' ?>

        <footer class="p-2" style="overflow: hidden !important">
            <nav class="p-6 txt-center">
                <div style="max-width: 80px; margin: 0 auto;">
                    <img src="/assets/images/icon.png" alt="Gestão Inteligente">
                </div>
                <p class="color-f-1">&copy; Copyright <?= date('Y'); ?></p>
                <span class="color-f-1 f-s-2 w-100">Gestão Inteligente by <i>GitHub/OrlanRocha</i></span>
            </nav>
        </footer>
    </div>

    <script src="/assets/js/script-home.js"></script>
    <script src="/assets/js/all.min.js"></script>
</body>
</html>
