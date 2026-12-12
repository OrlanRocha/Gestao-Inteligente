<?php use App\Core\Icon; ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?= htmlspecialchars($title ?? 'Painel de Controle — Gestão Inteligente', ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="shortcut icon" href="/assets/images/logo-icone.png" type="image/x-icon">
    <link rel="stylesheet" href="/assets/css/estilo.css">
    <link rel="stylesheet" href="/assets/css/mediaQueries.css">
    <script>if(localStorage.getItem('gein_theme')==='dark')document.documentElement.setAttribute('data-theme','dark');</script>
</head>
<body>
    <?php
        $nomeUser = (string) ($authUser['nome'] ?? 'Visitante');
        $partesNome = array_values(array_filter(explode(' ', trim($nomeUser))));
        $primeiroNome = $partesNome[0] ?? 'Visitante';
        $siglaUser = !empty($partesNome)
            ? strtoupper(substr($partesNome[0], 0, 1) . (isset($partesNome[1]) ? substr($partesNome[1], 0, 1) : ''))
            : 'GE';
        $perfilCode = (string) ($authUser['perfil'] ?? 'operador');
        $perfilLabels = [
            'admin' => 'Admin do Sistema',
            'dono' => 'Dono do Comércio',
            'gerente' => 'Gerente',
            'operador' => 'Operador',
            'entregador' => 'Entregador',
        ];
        $perfilUser = $perfilLabels[$perfilCode] ?? ucfirst($perfilCode);
        $isAdmin = $perfilCode === 'admin';
        $isDonoOuAdmin = in_array($perfilCode, ['admin', 'dono'], true);
        $lojaNome = (string) ($empresaInfo['nome_fantasia'] ?? $empresaInfo['razao_social'] ?? 'Gestão Inteligente');
        $lojaLogo = (string) ($empresaInfo['logo'] ?? '/assets/images/defaultLoja.png');
        $planoNome = (string) ($empresaInfo['plano_nome'] ?? 'Profissional');
        $path = (string) ($currentPath ?? '/');
        $breadcrumbTitle = (string) ($title ?? 'Dashboard');
    ?>

    <div class="nav-mobile">
        <ul class="nav">
            <a href="/"><li class="btn-nav">Início</li></a>
            <a href="/dashboard"><li class="btn-nav <?= in_array($path, ['/dashboard', '/painel'], true) ? 'ativo' : ''; ?>">Dashboard</li></a>
            <a href="/pos"><li class="btn-nav <?= in_array($path, ['/pos', '/pdv'], true) ? 'ativo' : ''; ?>">POS</li></a>
            <a href="/delivery"><li class="btn-nav <?= $path === '/delivery' ? 'ativo' : ''; ?>">Delivery</li></a>
            <a href="/kds"><li class="btn-nav <?= $path === '/kds' ? 'ativo' : ''; ?>">KDS (Cozinha)</li></a>
            <a href="/estoque"><li class="btn-nav <?= $path === '/estoque' ? 'ativo' : ''; ?>">Estoque</li></a>
            <a href="/ponto"><li class="btn-nav <?= $path === '/ponto' ? 'ativo' : ''; ?>">Marcação de Ponto</li></a>
            <a href="/clientes"><li class="btn-nav <?= $path === '/clientes' ? 'ativo' : ''; ?>">Clientes</li></a>
            <?php if ($isDonoOuAdmin): ?>
                <a href="/meu-plano"><li class="btn-nav <?= $path === '/meu-plano' ? 'ativo' : ''; ?>">Meu Plano</li></a>
                <a href="/usuarios"><li class="btn-nav <?= in_array($path, ['/usuarios', '/users'], true) ? 'ativo' : ''; ?>">Licenças / Equipe</li></a>
            <?php endif; ?>
            <?php if ($isAdmin): ?>
                <a href="/assinaturas"><li class="btn-nav <?= $path === '/assinaturas' ? 'ativo' : ''; ?>">Assinaturas (Admin)</li></a>
                <a href="/configuracoes"><li class="btn-nav <?= $path === '/configuracoes' ? 'ativo' : ''; ?>">Config. Home (Admin)</li></a>
            <?php endif; ?>
            <a href="/logout"><li class="btn-nav at_vermelho">Deslogar</li></a>
        </ul>
    </div>

    <div class="main">
        <header class="p-2 p-b-0 bg-branco shadow" style="border-radius: 0;">
            <nav class="p-3 p-relative">
                <div class="btn-nav-mob">
                    <div class="card p-2">
                        <label class="unselect f-s-6 color-f-1">&#9776;</label>
                    </div>
                </div>
                <div class="logo m-r-2">
                    <a href="/"><img src="/assets/images/icon.png" alt="Gestão Inteligente"></a>
                </div>
                <a href="/" title="Início"><span class="btn-nav p-3">Início</span></a>
                <?php if ($isDonoOuAdmin): ?>
                    <a href="/meu-plano" title="Meu Plano"><span class="btn-nav p-3 <?= $path === '/meu-plano' ? 'ativo' : ''; ?>">Meu Plano</span></a>
                <?php else: ?>
                    <a href="/planos" title="Planos"><span class="btn-nav p-3">Planos</span></a>
                <?php endif; ?>
                <a href="/dashboard" title="Painel"><span class="btn-nav p-3 <?= in_array($path, ['/dashboard', '/painel'], true) ? 'ativo' : ''; ?>">Painel</span></a>

                <div class="header-right">
                    <input type="search" name="busca" class="input-s-nav" id="busca" placeholder="Pesquisar na página..." autocomplete="off">
                    <button type="button" class="btn-nav p-3 theme-toggle-btn" title="Alternar tema Claro / Escuro (Alt+T)" aria-label="Alternar tema Claro / Escuro">
                        <?= Icon::svg('moon', 'gein-ico ico-moon'); ?>
                        <?= Icon::svg('sun', 'gein-ico ico-sun'); ?>
                    </button>
                    <button type="button" class="btn-nav p-3" id="btn-global-a11y" title="Acessibilidade, Atalhos e Comandos (Alt+A)" aria-label="Acessibilidade e Atalhos">
                        <?= Icon::svg('keyboard'); ?>
                    </button>
                    <?php if (!empty($authUser)): ?>
                        <span class="dropdown">
                            <span class="btn-nav p-3 r-circle ativo" title="<?= htmlspecialchars($nomeUser, ENT_QUOTES, 'UTF-8'); ?>"><?= htmlspecialchars($siglaUser, ENT_QUOTES, 'UTF-8'); ?></span>
                            <span class="drop_user d_hide txt-left">
                                <a href="/dashboard" class="btn-nav ativo">Dashboard <?= Icon::svg('chart-line'); ?></a>
                                <a href="/perfil" class="btn-nav ativo">Meu Perfil <?= Icon::svg('user-cog'); ?></a>
                                <a href="/logout" class="btn-nav at_vermelho">Sair <?= Icon::svg('logout'); ?></a>
                            </span>
                        </span>
                    <?php else: ?>
                        <a href="/login"><span class="btn-nav p-3 ativo">Entrar</span></a>
                    <?php endif; ?>
                </div>
            </nav>
        </header>

        <main class="p-4 m-b-1" style="flex: 1;">
            <div class="g-p grid-panel">
                <div class="sbar-1">
                    <div class="color-bg-1 card sidebar-min">
                        <div class="txt-center sideDados">
                            <div class="p-1">
                                <div class="logoIMG-Loja r-circle">
                                    <img src="<?= htmlspecialchars($lojaLogo, ENT_QUOTES, 'UTF-8'); ?>" alt="<?= htmlspecialchars($lojaNome, ENT_QUOTES, 'UTF-8'); ?>">
                                </div>
                                <div class="p p-t-1 p-b-1 f-s-5 b-line f-w-6">
                                    <?= htmlspecialchars($lojaNome, ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                            </div>
                            <div class="p-b-2">
                                <div class="p-t-3 txt-left">
                                    <div class="p-b-2">
                                        <span class="p f-s-3">Olá,</span>
                                        <span class="p f-s-4 f-w-6"><?= htmlspecialchars($primeiroNome, ENT_QUOTES, 'UTF-8'); ?></span>
                                    </div>
                                </div>
                                <div class="card-status p-3 defaul-color-bg-2 txt-left" style="border-radius: 8px;">
                                    <p class="p f-s-2">Perfil:</p>
                                    <p class="p f-w-6"><?= htmlspecialchars($perfilUser, ENT_QUOTES, 'UTF-8'); ?></p>
                                    <p class="p m-t-2 f-s-2">Plano:</p>
                                    <p class="p f-w-6"><?= htmlspecialchars($planoNome, ENT_QUOTES, 'UTF-8'); ?></p>
                                </div>
                            </div>
                        </div>

                        <a href="/dashboard" title="Dashboard">
                            <div class="btn btn-default m-t-1 defaul-color-bg-2 <?= in_array($path, ['/dashboard', '/painel'], true) ? 'ativo' : ''; ?>">
                                <span class="icon-menu"><?= Icon::svg('chart-line'); ?><span class="tooltiptext">Dashboard</span></span>
                                <p class="txt-menu">Dashboard</p>
                            </div>
                        </a>
                        <a href="/pos" title="POS — Ponto de Venda">
                            <div class="btn btn-default m-t-1 defaul-color-bg-2 <?= in_array($path, ['/pos', '/pdv'], true) ? 'ativo' : ''; ?>">
                                <span class="icon-menu"><?= Icon::svg('cash-register'); ?><span class="tooltiptext">POS</span></span>
                                <p class="txt-menu">POS</p>
                            </div>
                        </a>
                        <a href="/delivery" title="Delivery — Kanban">
                            <div class="btn btn-default m-t-1 defaul-color-bg-2 <?= $path === '/delivery' ? 'ativo' : ''; ?>">
                                <span class="icon-menu"><?= Icon::svg('truck'); ?><span class="tooltiptext">Delivery</span></span>
                                <p class="txt-menu">Delivery</p>
                            </div>
                        </a>
                        <a href="/kds" title="KDS — Monitor de Cozinha">
                            <div class="btn btn-default m-t-1 defaul-color-bg-2 <?= $path === '/kds' ? 'ativo' : ''; ?>">
                                <span class="icon-menu"><?= Icon::svg('utensils'); ?><span class="tooltiptext">KDS (Cozinha)</span></span>
                                <p class="txt-menu">KDS (Cozinha)</p>
                            </div>
                        </a>
                        <a href="/estoque" title="Estoque">
                            <div class="btn btn-default m-t-1 defaul-color-bg-2 <?= $path === '/estoque' ? 'ativo' : ''; ?>">
                                <span class="icon-menu"><?= Icon::svg('boxes'); ?><span class="tooltiptext">Estoque</span></span>
                                <p class="txt-menu">Estoque</p>
                            </div>
                        </a>
                        <a href="/ponto" title="Marcação de Ponto">
                            <div class="btn btn-default m-t-1 defaul-color-bg-2 <?= $path === '/ponto' ? 'ativo' : ''; ?>">
                                <span class="icon-menu"><?= Icon::svg('clock'); ?><span class="tooltiptext">Marcação de Ponto</span></span>
                                <p class="txt-menu">Marcação de Ponto</p>
                            </div>
                        </a>
                        <a href="/clientes" title="Clientes">
                            <div class="btn btn-default m-t-1 defaul-color-bg-2 <?= $path === '/clientes' ? 'ativo' : ''; ?>">
                                <span class="icon-menu"><?= Icon::svg('user-friends'); ?><span class="tooltiptext">Clientes</span></span>
                                <p class="txt-menu">Clientes</p>
                            </div>
                        </a>

                        <?php if ($isDonoOuAdmin): ?>
                            <div class="sideDados" style="margin:0.85rem 0 0.25rem; font-size:0.7rem; font-weight:700; text-transform:uppercase; color:#64748b; letter-spacing:0.06em;">
                                Meu Comércio
                            </div>
                            <a href="/relatorios" title="Relatórios Gerenciais">
                                <div class="btn btn-default m-t-1 defaul-color-bg-2 <?= $path === '/relatorios' ? 'ativo' : ''; ?>">
                                    <span class="icon-menu"><?= Icon::svg('chart-line'); ?><span class="tooltiptext">Relatórios</span></span>
                                    <p class="txt-menu">Relatórios</p>
                                </div>
                            </a>
                            <a href="/mensagens" title="Mensagens e Contato">
                                <div class="btn btn-default m-t-1 defaul-color-bg-2 <?= $path === '/mensagens' ? 'ativo' : ''; ?>">
                                    <span class="icon-menu"><?= Icon::svg('chat'); ?><span class="tooltiptext">Mensagens</span></span>
                                    <p class="txt-menu">Mensagens</p>
                                </div>
                            </a>
                            <a href="/meu-plano" title="Meu Plano e Empresa">
                                <div class="btn btn-default m-t-1 defaul-color-bg-2 <?= $path === '/meu-plano' ? 'ativo' : ''; ?>">
                                    <span class="icon-menu"><?= Icon::svg('card'); ?><span class="tooltiptext">Meu Plano</span></span>
                                    <p class="txt-menu">Meu Plano</p>
                                </div>
                            </a>
                            <a href="/usuarios" title="Licenças de Funcionários">
                                <div class="btn btn-default m-t-1 defaul-color-bg-2 <?= in_array($path, ['/usuarios', '/users'], true) ? 'ativo' : ''; ?>">
                                    <span class="icon-menu"><?= Icon::svg('users'); ?><span class="tooltiptext">Licenças / Equipe</span></span>
                                    <p class="txt-menu"><?= $isAdmin ? 'Usuários / Licenças' : 'Licenças Equipe'; ?></p>
                                </div>
                            </a>
                            <a href="/logs" title="Logs de Auditoria">
                                <div class="btn btn-default m-t-1 defaul-color-bg-2 <?= $path === '/logs' ? 'ativo' : ''; ?>">
                                    <span class="icon-menu"><?= Icon::svg('shield'); ?><span class="tooltiptext">Logs</span></span>
                                    <p class="txt-menu">Auditoria / Logs</p>
                                </div>
                            </a>
                        <?php endif; ?>

                        <?php if ($isAdmin): ?>
                            <div class="sideDados" style="margin:0.85rem 0 0.25rem; font-size:0.7rem; font-weight:700; text-transform:uppercase; color:#64748b; letter-spacing:0.06em;">
                                Admin Plataforma
                            </div>
                            <a href="/assinaturas" title="Assinaturas da Plataforma">
                                <div class="btn btn-default m-t-1 defaul-color-bg-2 <?= $path === '/assinaturas' ? 'ativo' : ''; ?>">
                                    <span class="icon-menu"><?= Icon::svg('file-signature'); ?><span class="tooltiptext">Assinaturas</span></span>
                                    <p class="txt-menu">Assinaturas</p>
                                </div>
                            </a>
                            <a href="/configuracoes" title="Configurações da Home">
                                <div class="btn btn-default m-t-1 defaul-color-bg-2 <?= $path === '/configuracoes' ? 'ativo' : ''; ?>">
                                    <span class="icon-menu"><?= Icon::svg('settings'); ?><span class="tooltiptext">Config. Home</span></span>
                                    <p class="txt-menu">Config. Home</p>
                                </div>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="gein-panel-content">
                    <div class="card p-4">
                        <div class="grid-sidebar">
                            <div class="bar_ defaul-color-bg-1" title="Recolher / Expandir menu">
                                <label class="unselect cursor">&#9776;</label>
                            </div>
                            <div class="gein-breadcrumb defaul-color-bg-1">
                                <span>Sistema / <?= htmlspecialchars($breadcrumbTitle, ENT_QUOTES, 'UTF-8'); ?></span>
                                <span class="f-s-3 color-f-1">Hora atual: <strong id="hora" style="color: inherit;">--:--:--</strong></span>
                            </div>
                        </div>

                        <?php if (!empty($flash) && !empty($flash['message'])): ?>
                            <div class="gein-flash <?= htmlspecialchars($flash['type'] ?? 'success', ENT_QUOTES, 'UTF-8'); ?>">
                                <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                        <?php endif; ?>

                        <?= $content ?? '' ?>
                    </div>
                </div>
            </div>
        </main>

        <button type="button" class="btn btn-top" title="Voltar ao topo">&#8593;</button>

        <!-- Modal Interativo Global -->
        <div class="gein-modal-backdrop" id="gein-modal-backdrop" role="dialog" aria-modal="true">
            <div class="gein-modal" id="gein-modal-box">
                <div class="gein-modal-head">
                    <h3 id="gein-modal-title">Aviso</h3>
                    <button type="button" class="side-modal-close" id="gein-modal-close" aria-label="Fechar"><?= Icon::svg('close'); ?></button>
                </div>
                <div class="gein-modal-body" id="gein-modal-body"></div>
                <div class="gein-modal-foot" id="gein-modal-foot"></div>
            </div>
        </div>

        <footer class="p-2">
            <nav class="p-4 txt-center" style="display:block;">
                <div style="max-width: 64px; margin: 0 auto 0.35rem auto;">
                    <img src="/assets/images/icon.png" alt="Gestão Inteligente">
                </div>
                <p class="color-f-1" style="margin: 0;">&copy; Copyright <?= date('Y'); ?> &middot; Painel de Controle by <i>Orlan Rocha</i></p>
            </nav>
        </footer>
    </div>

    <script src="/assets/js/app.js"></script>
</body>
</html>
