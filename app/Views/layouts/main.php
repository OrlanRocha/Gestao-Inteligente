<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?= htmlspecialchars($title ?? 'Painel — Gestão Inteligente', ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="shortcut icon" href="/assets/images/logo-icone.png" type="image/x-icon">
    <link rel="stylesheet" type="text/css" href="/assets/css/estilo.css">
    <link rel="stylesheet" type="text/css" href="/assets/css/animate.css">
    <link rel="stylesheet" type="text/css" href="/assets/css/mediaQueries.css">
    <link rel="stylesheet" type="text/css" href="/assets/css/all.min.css">
    <link rel="stylesheet" type="text/css" href="/assets/css/gein-overrides.css">
</head>
<body>
    <?php
        $nomeUser = (string) ($authUser['nome'] ?? 'Visitante');
        $partesNome = array_values(array_filter(explode(' ', trim($nomeUser))));
        $primeiroNome = $partesNome[0] ?? 'Visitante';
        $siglaUser = !empty($partesNome)
            ? strtoupper(substr($partesNome[0], 0, 1) . (isset($partesNome[1]) ? substr($partesNome[1], 0, 1) : ''))
            : 'GE';
        $perfilUser = ucfirst((string) ($authUser['perfil'] ?? 'Operador'));
        $path = (string) ($currentPath ?? '/');
    ?>

    <div class="nav-mobile">
        <ul class="nav">
            <a href="/"><li class="btn-nav p-6 m-b-4">Início</li></a>
            <a href="/dashboard"><li class="btn-nav p-6 m-b-4">Dashboard</li></a>
            <a href="/pdv"><li class="btn-nav p-6 m-b-4">PDV / Delivery</li></a>
            <a href="/estoque"><li class="btn-nav p-6 m-b-4">Estoque</li></a>
            <a href="/ponto"><li class="btn-nav p-6 m-b-4">Marcação de Ponto</li></a>
            <a href="/clientes"><li class="btn-nav p-6 m-b-4">Clientes</li></a>
            <a href="/assinaturas"><li class="btn-nav p-6 m-b-4">Assinaturas</li></a>
            <a href="/usuarios"><li class="btn-nav p-6 m-b-4">Usuários</li></a>
            <a href="/logout"><li class="btn-nav p-6 m-b-4 cor-vermelho">Sair</li></a>
        </ul>
    </div>

    <div class="main">
        <header class="p-2 p-b-0">
            <nav class="p-4 p-t-6 p-relative">
                <div class="btn-nav-mob">
                    <div class="card p-1">
                        <label class="unselect f-s-6 color-f-1">&#9776;</label>
                    </div>
                </div>
                <div class="logo m-r-2">
                    <a href="/"><img src="/assets/images/icon.png" alt="GEIN"></a>
                </div>
                <a href="/" title="Início"><span class="btn-nav m-r-2 p-4">Início</span></a>
                <a href="/planos" title="Planos"><span class="btn-nav m-r-2 p-4">Planos</span></a>
                <a href="/dashboard" title="Painel"><span class="btn-nav p-4">Painel</span></a>
                <?php if (!empty($authUser)): ?>
                    <span class="dropdown">
                        <span class="btn-nav p-4 m-l-2 f-right r-circle btn_hover ativo"><?= htmlspecialchars($siglaUser, ENT_QUOTES, 'UTF-8'); ?></span>
                        <span class="drop_user d_hide txt-left">
                            <a href="/dashboard" class="btn-nav m-b-1 p-4 ativo">Dashboard <i class="fas fa-chart-line f-right"></i></a>
                            <a href="/usuarios" class="btn-nav m-b-1 p-4 ativo">Usuários <i class="fas fa-user-cog f-right"></i></a>
                            <a href="/logout" class="btn-nav p-4 m-b-1 at_vermelho">Sair <i class="fas fa-external-link-alt f-right"></i></a>
                        </span>
                    </span>
                <?php else: ?>
                    <a href="/login"><span class="btn-nav p-4 m-l-2 f-right ativo">Entrar</span></a>
                <?php endif; ?>
            </nav>
        </header>

        <main class="p-2 m-b-1">
            <div class="g-p grid-panel">
                <div class="p-t-2 p-l-0 p-b-2 p-r-2 sbar-1 f-left">
                    <div class="p-4 color-bg-1 card sidebar-min">
                        <div class="txt-center sideDados">
                            <div class="p-1">
                                <div class="p-2 logoIMG-Loja logoRedondo p-retive">
                                    <img src="/assets/images/defaultLoja.png" alt="Loja">
                                </div>
                                <div class="p p-t-1 p-b-1 f-s-5 b-line">
                                    Gestão Inteligente
                                </div>
                            </div>
                            <div class="p-b-2">
                                <div class="p-t-3 txt-left">
                                    <div class="p-b-2">
                                        <span class="p f-s-3">Olá,</span>
                                        <span class="p f-s-4"><?= htmlspecialchars($primeiroNome, ENT_QUOTES, 'UTF-8'); ?></span>
                                    </div>
                                </div>
                                <div class="card-s card-status p-2 p-l-3 p-t-3 defaul-color-bg-2 txt-left">
                                    <p class="p f-s-2">Cargo:</p>
                                    <p class="p"><?= htmlspecialchars($perfilUser, ENT_QUOTES, 'UTF-8'); ?></p>
                                    <p class="p m-t-2 f-s-2">Sistema:</p>
                                    <p class="p">GEIN v2.0</p>
                                </div>
                            </div>
                        </div>

                        <a href="/dashboard" title="Dashboard">
                            <div class="btn btn-default m-t-1 p-relative defaul-color-bg-2 <?= in_array($path, ['/dashboard', '/painel'], true) ? 'ativo' : ''; ?>">
                                <span class="icon-menu"><i class="fas fa-chart-line"></i><span class="tooltiptext">Dashboard</span></span>
                                <p class="txt-menu">Dashboard</p>
                            </div>
                        </a>
                        <a href="/pdv" title="PDV / Delivery">
                            <div class="btn btn-default m-t-1 p-relative defaul-color-bg-2 <?= $path === '/pdv' ? 'ativo' : ''; ?>">
                                <span class="icon-menu"><i class="fas fa-cash-register"></i><span class="tooltiptext">PDV / Delivery</span></span>
                                <p class="txt-menu">PDV / Delivery</p>
                            </div>
                        </a>
                        <a href="/estoque" title="Estoque">
                            <div class="btn btn-default m-t-1 p-relative defaul-color-bg-2 <?= $path === '/estoque' ? 'ativo' : ''; ?>">
                                <span class="icon-menu"><i class="fas fa-boxes"></i><span class="tooltiptext">Estoque</span></span>
                                <p class="txt-menu">Estoque</p>
                            </div>
                        </a>
                        <a href="/ponto" title="Marcação de Ponto">
                            <div class="btn btn-default m-t-1 p-relative defaul-color-bg-2 <?= $path === '/ponto' ? 'ativo' : ''; ?>">
                                <span class="icon-menu"><i class="fas fa-clock"></i><span class="tooltiptext">Marcação de Ponto</span></span>
                                <p class="txt-menu">Marcação de Ponto</p>
                            </div>
                        </a>
                        <a href="/clientes" title="Clientes">
                            <div class="btn btn-default m-t-1 p-relative defaul-color-bg-2 <?= $path === '/clientes' ? 'ativo' : ''; ?>">
                                <span class="icon-menu"><i class="fas fa-user-friends"></i><span class="tooltiptext">Clientes</span></span>
                                <p class="txt-menu">Clientes</p>
                            </div>
                        </a>
                        <a href="/assinaturas" title="Assinaturas">
                            <div class="btn btn-default m-t-1 p-relative defaul-color-bg-2 <?= $path === '/assinaturas' ? 'ativo' : ''; ?>">
                                <span class="icon-menu"><i class="fas fa-file-signature"></i><span class="tooltiptext">Assinaturas</span></span>
                                <p class="txt-menu">Assinaturas</p>
                            </div>
                        </a>
                        <a href="/usuarios" title="Usuários">
                            <div class="btn btn-default m-t-1 p-relative defaul-color-bg-2 <?= in_array($path, ['/usuarios', '/users'], true) ? 'ativo' : ''; ?>">
                                <span class="icon-menu"><i class="fas fa-users"></i><span class="tooltiptext">Usuários</span></span>
                                <p class="txt-menu">Usuários</p>
                            </div>
                        </a>
                        <a href="/planos" title="Planos">
                            <div class="btn btn-default m-t-1 p-relative defaul-color-bg-2 <?= $path === '/planos' ? 'ativo' : ''; ?>">
                                <span class="icon-menu"><i class="fas fa-tags"></i><span class="tooltiptext">Planos</span></span>
                                <p class="txt-menu">Planos</p>
                            </div>
                        </a>
                    </div>
                </div>

                <div class="gein-panel-content">
                    <?php if (!empty($flash) && !empty($flash['message'])): ?>
                        <div class="gein-flash <?= htmlspecialchars($flash['type'] ?? 'success', ENT_QUOTES, 'UTF-8'); ?>">
                            <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    <?php endif; ?>

                    <?= $content ?? '' ?>
                </div>
            </div>
        </main>

        <footer class="p-2" style="overflow: hidden !important">
            <nav class="p-6 txt-center">
                <div style="max-width: 64px; margin: 0 auto;">
                    <img src="/assets/images/icon.png" alt="Gestão Inteligente">
                </div>
                <p class="color-f-1">&copy; Copyright <?= date('Y'); ?> &middot; Gestão Inteligente (GEIN)</p>
            </nav>
        </footer>
    </div>

    <script src="/assets/js/script.js"></script>
    <script src="/assets/js/all.min.js"></script>
</body>
</html>
