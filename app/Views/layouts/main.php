<?php
use App\Core\Auth;
use App\Core\Icon;
use App\Models\PerfilModel;
?>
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
        $perfilInfo = PerfilModel::getByCodigoCached($perfilCode);
        $perfilUser = (string) ($perfilInfo['nome'] ?? ucfirst($perfilCode));
        $isSuperAdmin = Auth::isSuperAdmin();
        $isLojista = Auth::isLojista();
        $lojaNome = (string) ($empresaInfo['nome_fantasia'] ?? $empresaInfo['razao_social'] ?? 'Gestão Inteligente');
        $lojaLogo = (string) ($empresaInfo['logo'] ?? '/assets/images/defaultLoja.png');
        $planoNome = (string) ($empresaInfo['plano_nome'] ?? 'Profissional');
        $path = (string) ($currentPath ?? '/');
        $breadcrumbTitle = (string) ($title ?? 'Dashboard');
    ?>

    <div class="nav-mobile">
        <ul class="nav">
            <a href="/"><li class="btn-nav">Início</li></a>
            <?php if ($isSuperAdmin): ?>
                <a href="/lojistas"><li class="btn-nav <?= $path === '/lojistas' ? 'ativo' : ''; ?>">Lojistas (Comércios)</li></a>
                <a href="/perfis"><li class="btn-nav <?= $path === '/perfis' ? 'ativo' : ''; ?>">Perfis e Permissões</li></a>
                <a href="/assinaturas"><li class="btn-nav <?= $path === '/assinaturas' ? 'ativo' : ''; ?>">Assinaturas (Plataforma)</li></a>
                <a href="/configuracoes"><li class="btn-nav <?= $path === '/configuracoes' ? 'ativo' : ''; ?>">Config. Home</li></a>
            <?php endif; ?>
            <?php if (Auth::can('dashboard')): ?><a href="/dashboard"><li class="btn-nav <?= in_array($path, ['/dashboard', '/painel'], true) ? 'ativo' : ''; ?>">Dashboard</li></a><?php endif; ?>
            <?php if (Auth::can('pos')): ?><a href="/pos"><li class="btn-nav <?= in_array($path, ['/pos', '/pdv'], true) ? 'ativo' : ''; ?>">POS</li></a><?php endif; ?>
            <?php if (Auth::can('caixa')): ?><a href="/caixa"><li class="btn-nav <?= $path === '/caixa' ? 'ativo' : ''; ?>">Caixa</li></a><?php endif; ?>
            <?php if (Auth::can('delivery')): ?><a href="/delivery"><li class="btn-nav <?= $path === '/delivery' ? 'ativo' : ''; ?>">Delivery</li></a><?php endif; ?>
            <?php if (Auth::can('minhas_entregas')): ?><a href="/minhas-entregas"><li class="btn-nav <?= $path === '/minhas-entregas' ? 'ativo' : ''; ?>">Minhas Entregas &amp; Rotas</li></a><?php endif; ?>
            <?php if (Auth::can('motoboys')): ?><a href="/motoboys"><li class="btn-nav <?= $path === '/motoboys' ? 'ativo' : ''; ?>">Motoboys</li></a><?php endif; ?>
            <?php if (Auth::can('kds')): ?><a href="/kds"><li class="btn-nav <?= $path === '/kds' ? 'ativo' : ''; ?>">KDS (Cozinha)</li></a><?php endif; ?>
            <?php if (Auth::can('estoque')): ?><a href="/estoque"><li class="btn-nav <?= $path === '/estoque' ? 'ativo' : ''; ?>">Estoque</li></a><?php endif; ?>
            <?php if (Auth::can('fornecedores')): ?><a href="/fornecedores"><li class="btn-nav <?= $path === '/fornecedores' ? 'ativo' : ''; ?>">Fornecedores</li></a><?php endif; ?>
            <a href="/loja" target="_blank"><li class="btn-nav">Cardápio Online</li></a>
            <?php if (Auth::can('ponto')): ?><a href="/ponto"><li class="btn-nav <?= $path === '/ponto' ? 'ativo' : ''; ?>">Ponto</li></a><?php endif; ?>
            <?php if (Auth::can('clientes')): ?><a href="/clientes"><li class="btn-nav <?= $path === '/clientes' ? 'ativo' : ''; ?>">Clientes</li></a><?php endif; ?>
            <?php if (Auth::can('relatorios')): ?><a href="/relatorios"><li class="btn-nav <?= $path === '/relatorios' ? 'ativo' : ''; ?>">Relatórios</li></a><?php endif; ?>
            <?php if (Auth::can('mensagens')): ?><a href="/mensagens"><li class="btn-nav <?= $path === '/mensagens' ? 'ativo' : ''; ?>">Mensagens</li></a><?php endif; ?>
            <?php if (Auth::can('integracoes')): ?><a href="/integracoes"><li class="btn-nav <?= $path === '/integracoes' ? 'ativo' : ''; ?>">Integrações</li></a><?php endif; ?>
            <a href="/notificacoes"><li class="btn-nav <?= $path === '/notificacoes' ? 'ativo' : ''; ?>">Notificações</li></a>
            <?php if (Auth::can('meu_plano')): ?><a href="/meu-plano"><li class="btn-nav <?= $path === '/meu-plano' ? 'ativo' : ''; ?>">Meu Plano</li></a><?php endif; ?>
            <?php if (Auth::can('usuarios')): ?><a href="/usuarios"><li class="btn-nav <?= in_array($path, ['/usuarios', '/users'], true) ? 'ativo' : ''; ?>">Equipe / Licenças</li></a><?php endif; ?>
            <?php if (Auth::can('logs')): ?><a href="/logs"><li class="btn-nav <?= $path === '/logs' ? 'ativo' : ''; ?>">Auditoria / Logs</li></a><?php endif; ?>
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
                <?php if ($isSuperAdmin): ?>
                    <a href="/perfis" title="Super Admin"><span class="btn-nav p-3 <?= in_array($path, ['/perfis', '/assinaturas', '/configuracoes'], true) ? 'ativo' : ''; ?>">Super Admin</span></a>
                <?php elseif (Auth::can('meu_plano')): ?>
                    <a href="/meu-plano" title="Meu Plano"><span class="btn-nav p-3 <?= $path === '/meu-plano' ? 'ativo' : ''; ?>">Meu Plano</span></a>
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
                        <div class="gein-bell-wrap" id="gein-bell-wrap">
                            <button type="button" class="btn-nav p-3 gein-bell-btn" id="gein-bell-btn" title="Notificações em tempo real" aria-label="Notificações" aria-expanded="false">
                                <?= Icon::svg('bell'); ?>
                                <span class="gein-bell-badge" id="gein-bell-badge" style="display:none;">0</span>
                            </button>
                            <div class="gein-bell-dropdown" id="gein-bell-dropdown" aria-hidden="true">
                                <div class="gein-bell-head">
                                    <strong>Notificações</strong>
                                    <button type="button" class="gein-bell-readall" id="gein-bell-readall">Marcar todas lidas</button>
                                </div>
                                <div class="gein-bell-list" id="gein-bell-list">
                                    <div class="gein-bell-empty">Carregando notificações...</div>
                                </div>
                                <div class="gein-bell-foot">
                                    <a href="/notificacoes">Abrir Central de Notificações →</a>
                                </div>
                            </div>
                        </div>
                        <span class="dropdown">
                            <span class="btn-nav p-3 r-circle ativo" title="<?= htmlspecialchars($nomeUser, ENT_QUOTES, 'UTF-8'); ?>"><?= htmlspecialchars($siglaUser, ENT_QUOTES, 'UTF-8'); ?></span>
                            <span class="drop_user d_hide txt-left">
                                <a href="/dashboard" class="btn-nav">Dashboard <?= Icon::svg('chart-line'); ?></a>
                                <a href="/perfil" class="btn-nav">Meu Perfil <?= Icon::svg('user-cog'); ?></a>
                                <?php if ($isSuperAdmin): ?>
                                    <a href="/perfis" class="btn-nav">Perfis &amp; Permissões <?= Icon::svg('shield'); ?></a>
                                <?php endif; ?>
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
                        <?php
                            $temLogoCustom = !$isSuperAdmin && $lojaLogo !== '' && !str_contains($lojaLogo, 'defaultLoja');
                            $siglaLoja = strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $lojaNome) ?: 'GE', 0, 2));
                            $perfilCurto = $isSuperAdmin ? 'Super Admin' : preg_replace('/\s*\(.*?\)\s*/', '', $perfilUser);
                        ?>
                        <div class="gein-side-profile sideDados">
                            <div class="gein-side-avatar-wrap">
                                <?php if ($isSuperAdmin): ?>
                                    <div class="gein-side-avatar is-brand" title="GEIN Plataforma">
                                        <img src="/assets/images/logo-icone.png" alt="GEIN">
                                    </div>
                                <?php elseif ($temLogoCustom): ?>
                                    <div class="gein-side-avatar">
                                        <img src="<?= htmlspecialchars($lojaLogo, ENT_QUOTES, 'UTF-8'); ?>" alt="<?= htmlspecialchars($lojaNome, ENT_QUOTES, 'UTF-8'); ?>">
                                    </div>
                                <?php else: ?>
                                    <div class="gein-side-avatar is-initials" title="<?= htmlspecialchars($lojaNome, ENT_QUOTES, 'UTF-8'); ?>">
                                        <?= htmlspecialchars($siglaLoja, ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                <?php endif; ?>
                                <span class="gein-side-status-dot" title="Online"></span>
                            </div>

                            <div class="gein-side-brand">
                                <?= htmlspecialchars($isSuperAdmin ? 'GEIN Plataforma' : $lojaNome, ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                            <div class="gein-side-greeting">
                                Olá, <strong><?= htmlspecialchars($primeiroNome, ENT_QUOTES, 'UTF-8'); ?></strong>
                            </div>

                            <div class="gein-side-meta">
                                <div class="gein-side-meta-row">
                                    <span class="gein-side-meta-label">Perfil</span>
                                    <span class="gein-side-meta-pill <?= $isSuperAdmin ? 'is-super' : ''; ?>"><?= htmlspecialchars((string) $perfilCurto, ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                                <div class="gein-side-meta-row">
                                    <span class="gein-side-meta-label"><?= $isSuperAdmin ? 'Acesso' : 'Plano'; ?></span>
                                    <span class="gein-side-meta-val"><?= htmlspecialchars($isSuperAdmin ? 'Controle Total' : $planoNome, ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                            </div>
                        </div>

                        <?php if ($isSuperAdmin): ?>
                            <div class="sideDados gein-side-section-label is-super">
                                Super Admin
                            </div>
                            <a href="/lojistas" title="Gestão de Lojistas (Comércios)">
                                <div class="btn btn-default m-t-1 defaul-color-bg-2 <?= $path === '/lojistas' ? 'ativo' : ''; ?>">
                                    <span class="icon-menu"><?= Icon::svg('store'); ?><span class="tooltiptext">Lojistas</span></span>
                                    <p class="txt-menu">Lojistas</p>
                                </div>
                            </a>
                            <a href="/perfis" title="Perfis e Permissões">
                                <div class="btn btn-default m-t-1 defaul-color-bg-2 <?= $path === '/perfis' ? 'ativo' : ''; ?>">
                                    <span class="icon-menu"><?= Icon::svg('shield'); ?><span class="tooltiptext">Perfis e Permissões</span></span>
                                    <p class="txt-menu">Perfis &amp; Permissões</p>
                                </div>
                            </a>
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

                        <div class="sideDados gein-side-section-label">
                            <?= $isSuperAdmin ? 'Operação (Comércio)' : 'Operação'; ?>
                        </div>

                        <?php if (Auth::can('dashboard')): ?>
                            <a href="/dashboard" title="Dashboard">
                                <div class="btn btn-default m-t-1 defaul-color-bg-2 <?= in_array($path, ['/dashboard', '/painel'], true) ? 'ativo' : ''; ?>">
                                    <span class="icon-menu"><?= Icon::svg('chart-line'); ?><span class="tooltiptext">Dashboard</span></span>
                                    <p class="txt-menu">Dashboard</p>
                                </div>
                            </a>
                        <?php endif; ?>
                        <?php if (Auth::can('pos')): ?>
                            <a href="/pos" title="POS — Ponto de Venda">
                                <div class="btn btn-default m-t-1 defaul-color-bg-2 <?= in_array($path, ['/pos', '/pdv'], true) ? 'ativo' : ''; ?>">
                                    <span class="icon-menu"><?= Icon::svg('cash-register'); ?><span class="tooltiptext">POS</span></span>
                                    <p class="txt-menu">POS</p>
                                </div>
                            </a>
                        <?php endif; ?>
                        <?php if (Auth::can('caixa')): ?>
                            <a href="/caixa" title="Abertura e Fechamento de Caixa">
                                <div class="btn btn-default m-t-1 defaul-color-bg-2 <?= $path === '/caixa' ? 'ativo' : ''; ?>">
                                    <span class="icon-menu"><?= Icon::svg('wallet'); ?><span class="tooltiptext">Caixa</span></span>
                                    <p class="txt-menu">Caixa</p>
                                </div>
                            </a>
                        <?php endif; ?>
                        <?php if (Auth::can('delivery')): ?>
                            <a href="/delivery" title="Delivery — Kanban">
                                <div class="btn btn-default m-t-1 defaul-color-bg-2 <?= $path === '/delivery' ? 'ativo' : ''; ?>">
                                    <span class="icon-menu"><?= Icon::svg('truck'); ?><span class="tooltiptext">Delivery</span></span>
                                    <p class="txt-menu">Delivery</p>
                                </div>
                            </a>
                        <?php endif; ?>
                        <?php if (Auth::can('minhas_entregas')): ?>
                            <a href="/minhas-entregas" title="Portal do Motoboy — Entregas e Rotas">
                                <div class="btn btn-default m-t-1 defaul-color-bg-2 <?= $path === '/minhas-entregas' ? 'ativo' : ''; ?>">
                                    <span class="icon-menu"><?= Icon::svg('pin'); ?><span class="tooltiptext">Minhas Entregas</span></span>
                                    <p class="txt-menu">Minhas Entregas</p>
                                </div>
                            </a>
                        <?php endif; ?>
                        <?php if (Auth::can('motoboys')): ?>
                            <a href="/motoboys" title="Gestão de Motoboys">
                                <div class="btn btn-default m-t-1 defaul-color-bg-2 <?= $path === '/motoboys' ? 'ativo' : ''; ?>">
                                    <span class="icon-menu"><?= Icon::svg('truck'); ?><span class="tooltiptext">Motoboys</span></span>
                                    <p class="txt-menu">Motoboys</p>
                                </div>
                            </a>
                        <?php endif; ?>
                        <?php if (Auth::can('kds')): ?>
                            <a href="/kds" title="KDS — Monitor de Cozinha">
                                <div class="btn btn-default m-t-1 defaul-color-bg-2 <?= $path === '/kds' ? 'ativo' : ''; ?>">
                                    <span class="icon-menu"><?= Icon::svg('utensils'); ?><span class="tooltiptext">KDS (Cozinha)</span></span>
                                    <p class="txt-menu">KDS (Cozinha)</p>
                                </div>
                            </a>
                        <?php endif; ?>
                        <?php if (Auth::can('estoque')): ?>
                            <a href="/estoque" title="Estoque">
                                <div class="btn btn-default m-t-1 defaul-color-bg-2 <?= $path === '/estoque' ? 'ativo' : ''; ?>">
                                    <span class="icon-menu"><?= Icon::svg('boxes'); ?><span class="tooltiptext">Estoque</span></span>
                                    <p class="txt-menu">Estoque</p>
                                </div>
                            </a>
                        <?php endif; ?>
                        <?php if (Auth::can('fornecedores')): ?>
                            <a href="/fornecedores" title="Fornecedores">
                                <div class="btn btn-default m-t-1 defaul-color-bg-2 <?= $path === '/fornecedores' ? 'ativo' : ''; ?>">
                                    <span class="icon-menu"><?= Icon::svg('building'); ?><span class="tooltiptext">Fornecedores</span></span>
                                    <p class="txt-menu">Fornecedores</p>
                                </div>
                            </a>
                        <?php endif; ?>
                        <a href="/loja" target="_blank" title="Abrir Cardápio Online Público">
                            <div class="btn btn-default m-t-1 defaul-color-bg-2">
                                <span class="icon-menu"><?= Icon::svg('store'); ?><span class="tooltiptext">Cardápio Online</span></span>
                                <p class="txt-menu">Cardápio Online</p>
                            </div>
                        </a>
                        <?php if (Auth::can('ponto')): ?>
                            <a href="/ponto" title="Marcação de Ponto">
                                <div class="btn btn-default m-t-1 defaul-color-bg-2 <?= $path === '/ponto' ? 'ativo' : ''; ?>">
                                    <span class="icon-menu"><?= Icon::svg('clock'); ?><span class="tooltiptext">Marcação de Ponto</span></span>
                                    <p class="txt-menu">Marcação de Ponto</p>
                                </div>
                            </a>
                        <?php endif; ?>
                        <?php if (Auth::can('clientes')): ?>
                            <a href="/clientes" title="Clientes">
                                <div class="btn btn-default m-t-1 defaul-color-bg-2 <?= $path === '/clientes' ? 'ativo' : ''; ?>">
                                    <span class="icon-menu"><?= Icon::svg('user-friends'); ?><span class="tooltiptext">Clientes</span></span>
                                    <p class="txt-menu">Clientes</p>
                                </div>
                            </a>
                        <?php endif; ?>

                        <?php if (Auth::can('relatorios') || Auth::can('mensagens') || Auth::can('meu_plano') || Auth::can('usuarios') || Auth::can('logs')): ?>
                            <div class="sideDados" style="margin:0.85rem 0 0.25rem; font-size:0.7rem; font-weight:700; text-transform:uppercase; color:#64748b; letter-spacing:0.06em;">
                                <?= $isLojista ? 'Gestão do Lojista' : 'Gestão'; ?>
                            </div>
                            <?php if (Auth::can('relatorios')): ?>
                                <a href="/relatorios" title="Relatórios Gerenciais">
                                    <div class="btn btn-default m-t-1 defaul-color-bg-2 <?= $path === '/relatorios' ? 'ativo' : ''; ?>">
                                        <span class="icon-menu"><?= Icon::svg('chart-line'); ?><span class="tooltiptext">Relatórios</span></span>
                                        <p class="txt-menu">Relatórios</p>
                                    </div>
                                </a>
                            <?php endif; ?>
                            <?php if (Auth::can('mensagens')): ?>
                                <a href="/mensagens" title="Mensagens e Contato">
                                    <div class="btn btn-default m-t-1 defaul-color-bg-2 <?= $path === '/mensagens' ? 'ativo' : ''; ?>">
                                        <span class="icon-menu"><?= Icon::svg('chat'); ?><span class="tooltiptext">Mensagens</span></span>
                                        <p class="txt-menu">Mensagens</p>
                                    </div>
                                </a>
                            <?php endif; ?>
                            <?php if (Auth::can('integracoes')): ?>
                                <a href="/integracoes" title="Integrações (E-mail e WhatsApp Evolution)">
                                    <div class="btn btn-default m-t-1 defaul-color-bg-2 <?= $path === '/integracoes' ? 'ativo' : ''; ?>">
                                        <span class="icon-menu"><?= Icon::svg('mobile'); ?><span class="tooltiptext">Integrações</span></span>
                                        <p class="txt-menu">Integrações</p>
                                    </div>
                                </a>
                            <?php endif; ?>
                            <a href="/notificacoes" title="Central de Notificações">
                                <div class="btn btn-default m-t-1 defaul-color-bg-2 <?= $path === '/notificacoes' ? 'ativo' : ''; ?>">
                                    <span class="icon-menu"><?= Icon::svg('bell'); ?><span class="tooltiptext">Notificações</span></span>
                                    <p class="txt-menu">Notificações</p>
                                </div>
                            </a>
                            <?php if (Auth::can('meu_plano')): ?>
                                <a href="/meu-plano" title="Meu Plano e Empresa">
                                    <div class="btn btn-default m-t-1 defaul-color-bg-2 <?= $path === '/meu-plano' ? 'ativo' : ''; ?>">
                                        <span class="icon-menu"><?= Icon::svg('card'); ?><span class="tooltiptext">Meu Plano</span></span>
                                        <p class="txt-menu">Meu Plano</p>
                                    </div>
                                </a>
                            <?php endif; ?>
                            <?php if (Auth::can('usuarios')): ?>
                                <a href="/usuarios" title="Equipe e Licenças">
                                    <div class="btn btn-default m-t-1 defaul-color-bg-2 <?= in_array($path, ['/usuarios', '/users'], true) ? 'ativo' : ''; ?>">
                                        <span class="icon-menu"><?= Icon::svg('users'); ?><span class="tooltiptext">Equipe / Licenças</span></span>
                                        <p class="txt-menu"><?= $isSuperAdmin ? 'Usuários Globais' : 'Licenças Equipe'; ?></p>
                                    </div>
                                </a>
                            <?php endif; ?>
                            <?php if (Auth::can('logs')): ?>
                                <a href="/logs" title="Logs de Auditoria">
                                    <div class="btn btn-default m-t-1 defaul-color-bg-2 <?= $path === '/logs' ? 'ativo' : ''; ?>">
                                        <span class="icon-menu"><?= Icon::svg('shield'); ?><span class="tooltiptext">Logs</span></span>
                                        <p class="txt-menu">Auditoria / Logs</p>
                                    </div>
                                </a>
                            <?php endif; ?>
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
                                <span><?= $isSuperAdmin ? 'Super Admin' : ($isLojista ? 'Lojista' : 'Sistema'); ?> / <?= htmlspecialchars($breadcrumbTitle, ENT_QUOTES, 'UTF-8'); ?></span>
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

        <!-- Side Modal Global (para edições em tabelas e detalhes) -->
        <div class="side-modal-backdrop" id="gein-side-backdrop"></div>
        <aside class="side-modal" id="gein-side-modal" aria-hidden="true">
            <div class="side-modal-header">
                <div>
                    <h3 id="gein-side-title">Editar</h3>
                    <small class="gein-muted" id="gein-side-subtitle"></small>
                </div>
                <button type="button" class="side-modal-close" id="gein-side-close" aria-label="Fechar"><?= Icon::svg('close'); ?></button>
            </div>
            <div class="side-modal-body" id="gein-side-body"></div>
        </aside>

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
