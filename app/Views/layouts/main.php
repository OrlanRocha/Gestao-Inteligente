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
    <link rel="stylesheet" href="/assets/css/administrativo.css">
    <link rel="stylesheet" href="/assets/css/passos.css">
    <script defer src="/assets/js/administrativo.js"></script>
    <?php if (!Auth::plataforma()): ?>
    <link rel="stylesheet" href="/assets/css/operacao.css">
    <script defer src="/assets/js/operacao.js"></script>
    <?php endif ?>
    <script>if(localStorage.getItem('gein_theme')==='dark')document.documentElement.setAttribute('data-theme','dark');</script>
<?php if (Auth::check() && !Auth::plataforma()): ?>
    <script>
        (() => {
            const unidade = '<?= Auth::unidade() ?>';
            document.addEventListener('formdata', event => {
                if (event.target.method==='post' && new URL(event.target.action).origin===location.origin)
                    event.formData.set('_uo',unidade);
            });
            const enviar=window.fetch.bind(window);
            window.fetch=(alvo,opcoes={})=>{
                const url=new URL(alvo instanceof Request ? alvo.url : alvo,location.href);
                if (url.origin!==location.origin) return enviar(alvo,opcoes);
                const headers=new Headers(opcoes.headers ?? (alvo instanceof Request ? alvo.headers : undefined));
                headers.set('X-GEIN-UO',unidade);
                return enviar(alvo,{...opcoes,headers});
            };
        })();
    </script>
<?php endif ?>
</head>
<body class="<?= Auth::plataforma()?'gein-admin':'gein-operacao' ?>">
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
        $plataforma=Auth::plataforma();
        $unidadeAtual=htmlspecialchars((string)\App\Core\Session::get('uo_nome','Matriz'),ENT_QUOTES,'UTF-8');
        $isLojista = Auth::isLojista();
        $lojaNome = (string) ($empresaInfo['nome_fantasia'] ?? $empresaInfo['razao_social'] ?? 'Gestão Inteligente');
        $lojaLogo = (string) ($empresaInfo['logo'] ?? '/assets/images/defaultLoja.png');
        $planoNome = (string) ($empresaInfo['plano_nome'] ?? 'Profissional');
        $path = (string) ($currentPath ?? '/');
        $central='/dashboard/pendencias';
        $mostrarCentral=Auth::check() && empty($authUser['somente_plano']);
        $lembretes=0;
        if ($mostrarCentral && $path!==$central) {
            $lembretes=count(\App\Services\Rascunhos::listar(true));
        }
        $breadcrumbTitle = (string) ($title ?? 'Dashboard');
    ?>

    <div class="nav-mobile">
        <ul class="nav">
            <?php if ($mostrarCentral): ?><a href="<?= $central ?>"><li class="btn-nav">Rascunhos e pendências</li></a><?php endif ?>
            <?php if ($plataforma): ?>
            <a href="/plataforma"><li class="btn-nav">Empresas e suporte</li></a>
            <?php if ($isSuperAdmin): foreach (['/planos/recursos'=>'Planos e limites','/pagamentos'=>'Cobranças','/pagamentos/central?escopo=plataforma'=>'Receita e cancelamentos','/integracoes'=>'Integrações','/logs'=>'Histórico de ações'] as $link=>$nome): ?>
            <a href="<?= $link ?>"><li class="btn-nav"><?= $nome ?></li></a>
            <?php endforeach; endif; else: ?><a href="/"><li class="btn-nav">Início</li></a><?php endif ?>
            <?php if ($isSuperAdmin): ?>
                <a href="/lojistas"><li class="btn-nav <?= $path === '/lojistas' ? 'ativo' : ''; ?>">Lojistas (Comércios)</li></a>
                <a href="/perfis"><li class="btn-nav <?= $path === '/perfis' ? 'ativo' : ''; ?>">Perfis e Permissões</li></a>
                <a href="/assinaturas"><li class="btn-nav <?= $path === '/assinaturas' ? 'ativo' : ''; ?>">Assinaturas (Plataforma)</li></a>
                <a href="/configuracoes"><li class="btn-nav <?= $path === '/configuracoes' ? 'ativo' : ''; ?>">Página inicial</li></a>
            <?php endif; ?>
            <?php if (Auth::can('dashboard')): ?><a href="/dashboard"><li class="btn-nav <?= in_array($path, ['/dashboard', '/painel'], true) ? 'ativo' : ''; ?>">Visão geral</li></a><?php endif; ?>
            <?php if (Auth::can('pos')): ?><a href="/pos"><li class="btn-nav <?= in_array($path, ['/pos', '/pdv'], true) ? 'ativo' : ''; ?>">Ponto de venda</li></a><?php endif; ?>
            <?php if (Auth::can('caixa')): ?><a href="/caixa"><li class="btn-nav <?= $path === '/caixa' ? 'ativo' : ''; ?>">Caixa</li></a><?php endif; ?>
            <?php if (Auth::can('delivery')): ?><a href="/delivery"><li class="btn-nav <?= $path === '/delivery' ? 'ativo' : ''; ?>">Entregas</li></a><?php endif; ?>
            <?php if (Auth::can('minhas_entregas')): ?><a href="/minhas-entregas"><li class="btn-nav <?= $path === '/minhas-entregas' ? 'ativo' : ''; ?>">Minhas Entregas &amp; Rotas</li></a><?php endif; ?>
            <?php if (Auth::can('motoboys')): ?><a href="/motoboys"><li class="btn-nav <?= $path === '/motoboys' ? 'ativo' : ''; ?>">Motoboys</li></a><?php endif; ?>
            <?php if (Auth::can('kds')): ?><a href="/kds"><li class="btn-nav <?= $path === '/kds' ? 'ativo' : ''; ?>">Cozinha</li></a><?php endif; ?>
            <?php if (Auth::can('estoque')): ?><a href="/produtos"><li class="btn-nav <?= $path === '/produtos' ? 'ativo' : ''; ?>">Produtos do cardápio</li></a><?php endif; ?>
            <?php if (Auth::can('estoque')): ?><a href="/estoque"><li class="btn-nav <?= $path === '/estoque' ? 'ativo' : ''; ?>">Estoque e insumos</li></a><?php endif; ?>
            <?php if (Auth::can('fornecedores')): ?><a href="/fornecedores"><li class="btn-nav <?= $path === '/fornecedores' ? 'ativo' : ''; ?>">Fornecedores</li></a><?php endif; ?>
            <?php if (!$plataforma): ?><a href="/rede"><li class="btn-nav">Unidade · <?= $unidadeAtual ?></li></a>
            <a href="/loja?uo=<?= Auth::unidade() ?>" target="_blank"><li class="btn-nav">Cardápio Online</li></a><?php endif ?>
            <?php $dpLinks=['portal'=>'Meu portal','pessoal'=>'Departamento pessoal','fiscal'=>'Notas fiscais','folha'=>'Folha de pagamento'];
            foreach ($dpLinks as $chave=>$nomeLink) if (Auth::can($chave) && ($chave!=='folha'||Auth::isDono())): ?>
            <a href="/<?= $chave==='folha'?'ponto/folha':$chave ?>"><li class="btn-nav"><?= $nomeLink ?></li></a>
            <?php endif ?>
            <?php if (Auth::can('ponto')): ?><a href="/ponto"><li class="btn-nav <?= $path === '/ponto' ? 'ativo' : ''; ?>">Ponto</li></a><?php endif; ?>
            <?php if (Auth::can('clientes')): ?><a href="/clientes"><li class="btn-nav <?= $path === '/clientes' ? 'ativo' : ''; ?>">Clientes</li></a><?php endif; ?>
            <?php if (Auth::can('financeiro')): ?><a href="/financeiro"><li class="btn-nav <?= $path === '/financeiro' ? 'ativo' : ''; ?>">Financeiro</li></a><?php endif; ?>
            <?php if (Auth::can('relatorios')): ?><a href="/relatorios"><li class="btn-nav <?= $path === '/relatorios' ? 'ativo' : ''; ?>">Relatórios</li></a><?php endif; ?>
            <?php if (Auth::can('mensagens')): ?><a href="/mensagens"><li class="btn-nav <?= $path === '/mensagens' ? 'ativo' : ''; ?>">Mensagens</li></a><?php endif; ?>
            <?php if (!$plataforma && Auth::can('integracoes')): ?><a href="/integracoes"><li class="btn-nav <?= $path === '/integracoes' ? 'ativo' : ''; ?>">Integrações</li></a><?php endif; ?>
            <a href="/notificacoes"><li class="btn-nav <?= $path === '/notificacoes' ? 'ativo' : ''; ?>">Notificações</li></a>
            <?php if (Auth::can('meu_plano')): ?><a href="/meu-plano"><li class="btn-nav <?= $path === '/meu-plano' ? 'ativo' : ''; ?>">Meu Plano</li></a><?php endif; ?>
            <?php if (Auth::can('usuarios')): ?><a href="/usuarios"><li class="btn-nav <?= in_array($path, ['/usuarios', '/users'], true) ? 'ativo' : ''; ?>">Equipe / Licenças</li></a><?php endif; ?>
            <?php if (!$plataforma && Auth::can('logs')): ?><a href="/logs"><li class="btn-nav <?= $path === '/logs' ? 'ativo' : ''; ?>">Auditoria / Logs</li></a><?php endif; ?>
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
                    <a class="admin-inicio" href="/plataforma">Administração</a>
                <?php elseif (Auth::can('meu_plano')): ?>
                    <a href="/meu-plano" title="Meu Plano"><span class="btn-nav p-3 <?= $path === '/meu-plano' ? 'ativo' : ''; ?>">Meu Plano</span></a>
                <?php endif; ?>
                <?php if (Auth::check() && !$plataforma): ?><a class="btn-nav unidade-link" href="/rede" title="Trocar unidade"><?= $unidadeAtual ?></a><?php endif ?>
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
                                <a href="/dashboard" class="btn-nav">Visão geral <?= Icon::svg('chart-line'); ?></a>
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
                                <?= htmlspecialchars($plataforma ? 'GEIN Plataforma' : $lojaNome, ENT_QUOTES, 'UTF-8'); ?>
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
                                    <span class="gein-side-meta-label"><?= $plataforma ? 'Acesso' : 'Plano'; ?></span>
                                    <span class="gein-side-meta-val"><?= htmlspecialchars($plataforma ? $perfilUser : $planoNome, ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                            </div>
                        </div>

                        <?php
                            $navGroups = [];
                            if ($isSuperAdmin) {
                                $navGroups['super_admin'] = [
                                    'label' => 'Super Admin',
                                    'icon' => 'shield',
                                    'super' => true,
                                    'items' => [
                                        ['href' => '/lojistas', 'label' => 'Lojistas', 'icon' => 'store', 'active' => $path === '/lojistas'],
                                        ['href' => '/perfis', 'label' => 'Perfis & Permissões', 'icon' => 'shield', 'active' => $path === '/perfis'],
                                        ['href' => '/assinaturas', 'label' => 'Assinaturas', 'icon' => 'file-signature', 'active' => $path === '/assinaturas'],
                                        ['href' => '/configuracoes', 'label' => 'Página inicial', 'icon' => 'settings', 'active' => $path === '/configuracoes'],
                                        ['href' => '/instalador', 'label' => 'Instalador & Backup', 'icon' => 'shield', 'active' => $path === '/instalador'],
                                    ],
                                ];
                            }

                            $vendasItems = [];
                            if (Auth::can('dashboard'))       $vendasItems[] = ['href' => '/dashboard', 'label' => 'Visão geral', 'icon' => 'chart-line', 'active' => in_array($path, ['/dashboard', '/painel'], true)];
                            if (Auth::can('pos'))             $vendasItems[] = ['href' => '/pos', 'label' => 'Ponto de venda', 'icon' => 'cash-register', 'active' => in_array($path, ['/pos', '/pdv'], true)];
                            if (Auth::can('caixa'))           $vendasItems[] = ['href' => '/caixa', 'label' => 'Caixa', 'icon' => 'wallet', 'active' => $path === '/caixa'];
                            if (Auth::can('delivery'))        $vendasItems[] = ['href' => '/delivery', 'label' => 'Entregas', 'icon' => 'truck', 'active' => $path === '/delivery'];
                            if (Auth::can('minhas_entregas')) $vendasItems[] = ['href' => '/minhas-entregas', 'label' => 'Minhas Entregas', 'icon' => 'pin', 'active' => $path === '/minhas-entregas'];
                            if (Auth::can('kds'))             $vendasItems[] = ['href' => '/kds', 'label' => 'Cozinha', 'icon' => 'utensils', 'active' => $path === '/kds'];
                            if (Auth::can('meu_plano'))       $vendasItems[] = ['href' => '/cupons', 'label' => 'Cupons', 'icon' => 'tag', 'active' => $path === '/cupons'];
                            $vendasItems[] = ['href' => '/loja', 'label' => 'Cardápio Online', 'icon' => 'store', 'active' => false, 'blank' => true];
                            if (!empty($vendasItems)) {
                                $navGroups['vendas'] = ['label' => 'Vendas e entregas', 'icon' => 'cash-register', 'items' => $vendasItems];
                            }

                            $cadastrosItems = [];
                            if (Auth::can('estoque'))      $cadastrosItems[] = ['href' => '/produtos', 'label' => 'Produtos (Ficha)', 'icon' => 'utensils', 'active' => $path === '/produtos'];
                            if (Auth::can('estoque'))      $cadastrosItems[] = ['href' => '/estoque', 'label' => 'Estoque e insumos', 'icon' => 'boxes', 'active' => $path === '/estoque'];
                            if (Auth::can('fornecedores')) $cadastrosItems[] = ['href' => '/fornecedores', 'label' => 'Fornecedores', 'icon' => 'building', 'active' => $path === '/fornecedores'];
                            if (Auth::can('clientes'))     $cadastrosItems[] = ['href' => '/clientes', 'label' => 'Clientes', 'icon' => 'user-friends', 'active' => $path === '/clientes'];
                            if (Auth::can('motoboys'))     $cadastrosItems[] = ['href' => '/motoboys', 'label' => 'Motoboys', 'icon' => 'truck', 'active' => $path === '/motoboys'];
                            foreach (['portal'=>'Meu portal','pessoal'=>'Departamento pessoal','fiscal'=>'Notas fiscais','folha'=>'Folha de pagamento'] as $chave=>$nomeLink) {
                                $rota=$chave==='folha'?'/ponto/folha':'/'.$chave;
                                if (Auth::can($chave) && ($chave!=='folha'||Auth::isDono())) $cadastrosItems[]=['href'=>$rota,'label'=>$nomeLink,'icon'=>'file','active'=>$path===$rota];
                            }
                            if (Auth::can('ponto'))        $cadastrosItems[] = ['href' => '/ponto', 'label' => 'Marcação de Ponto', 'icon' => 'clock', 'active' => $path === '/ponto'];
                            if (!empty($cadastrosItems)) {
                                $navGroups['cadastros'] = ['label' => 'Cadastros', 'icon' => 'boxes', 'items' => $cadastrosItems];
                            }

                            $gestaoItems = [];
                            if (Auth::can('financeiro'))  $gestaoItems[] = ['href' => '/financeiro', 'label' => 'Financeiro', 'icon' => 'wallet', 'active' => $path === '/financeiro'];
                            if (Auth::can('relatorios'))  $gestaoItems[] = ['href' => '/relatorios', 'label' => 'Relatórios', 'icon' => 'chart-line', 'active' => $path === '/relatorios'];
                            if (Auth::can('mensagens'))   $gestaoItems[] = ['href' => '/mensagens', 'label' => 'Mensagens', 'icon' => 'chat', 'active' => $path === '/mensagens'];
                            if (in_array(Auth::role(),['admin','dono'],true)) $gestaoItems[] = ['href' => '/pagamentos', 'label' => 'Pagamentos', 'icon' => 'wallet', 'active' => $path === '/pagamentos'];
                            if (Auth::can('integracoes')) $gestaoItems[] = ['href' => '/integracoes', 'label' => 'Integrações', 'icon' => 'mobile', 'active' => $path === '/integracoes'];
                            $gestaoItems[] = ['href' => '/notificacoes', 'label' => 'Notificações', 'icon' => 'bell', 'active' => $path === '/notificacoes'];
                            if (Auth::can('meu_plano'))   $gestaoItems[] = ['href' => '/meu-plano', 'label' => 'Meu Plano', 'icon' => 'card', 'active' => $path === '/meu-plano'];
                            if (Auth::can('usuarios'))    $gestaoItems[] = ['href' => '/usuarios', 'label' => $isSuperAdmin ? 'Usuários Globais' : 'Licenças Equipe', 'icon' => 'users', 'active' => in_array($path, ['/usuarios', '/users'], true)];
                            if (Auth::can('logs'))        $gestaoItems[] = ['href' => '/logs', 'label' => 'Auditoria / Logs', 'icon' => 'shield', 'active' => $path === '/logs'];
                            if (!empty($gestaoItems)) {
                                $navGroups['gestao'] = ['label' => $isLojista ? 'Gestão da Loja' : 'Gestão', 'icon' => 'settings', 'items' => $gestaoItems];
                            }

                            if ($plataforma) {
                                $itensPlataforma=array_values(array_filter($navGroups['super_admin']['items'] ?? [],
                                    fn($i)=>$i['href']!=='/instalador' || !\App\Core\Empresas::ativa()));
                                array_unshift($itensPlataforma,['href'=>'/plataforma','label'=>'Empresas e suporte','icon'=>'shield','active'=>$path==='/plataforma']);
                                if ($isSuperAdmin) {
                                    foreach (['/planos/recursos'=>'Planos e limites','/pagamentos'=>'Cobranças','/pagamentos/central?escopo=plataforma'=>'Receita e cancelamentos','/integracoes'=>'Integrações','/logs'=>'Auditoria'] as $href=>$rotulo) {
                                        $itensPlataforma[]=['href'=>$href,'label'=>$rotulo,'icon'=>match($href){'/pagamentos'=>'cash-register','/logs'=>'shield','/planos/recursos'=>'store','/integracoes'=>'settings',default=>'file-signature'},'active'=>$path===parse_url($href,PHP_URL_PATH)];
                                    }
                                }
                                $navGroups=['super_admin'=>['label'=>'Plataforma','icon'=>'shield','super'=>true,'items'=>$itensPlataforma]];
                            } else {
                                $navGroups['vendas']['items']=array_filter($navGroups['vendas']['items'],fn($i)=>$i['href']!=='/loja');
                                $navGroups['vendas']['items'][]=['href'=>'/loja?uo='.Auth::unidade(),'label'=>'Cardápio da unidade','icon'=>'store','active'=>false,'blank'=>true];
                                array_unshift($navGroups['vendas']['items'],['href'=>'/rede','label'=>'Unidades da rede','icon'=>'store','active'=>$path==='/rede']);
                            }
                            $activeGroupKey = null;
                            if ($mostrarCentral) array_unshift($navGroups[$plataforma?'super_admin':'gestao']['items'],[
                                'href'=>$central,'label'=>'Rascunhos e pendências','icon'=>'bell','active'=>$path===$central,
                            ]);
                            foreach ($navGroups as $gKey => $grp) {
                                foreach ($grp['items'] as $it) {
                                    if (!empty($it['active'])) {
                                        $activeGroupKey = $gKey;
                                        break 2;
                                    }
                                }
                            }
                            if ($activeGroupKey === null && !empty($navGroups)) {
                                $activeGroupKey = array_key_first($navGroups);
                            }
                        ?>

                        <div class="gein-side-nav-scroll" id="gein-side-accordion">
                            <?php foreach ($navGroups as $gKey => $grp): ?>
                                <?php $isOpen = ($gKey === $activeGroupKey); ?>
                                <div class="gein-side-group <?= $isOpen ? 'is-open' : ''; ?> <?= !empty($grp['super']) ? 'is-super' : ''; ?>" data-side-group="<?= htmlspecialchars($gKey, ENT_QUOTES, 'UTF-8'); ?>">
                                    <button type="button" class="gein-side-group-head sideDados" aria-expanded="<?= $isOpen ? 'true' : 'false'; ?>">
                                        <span class="gein-side-group-title">
                                            <?= Icon::svg((string) $grp['icon']); ?>
                                            <span><?= htmlspecialchars((string) $grp['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        </span>
                                        <span class="gein-side-group-chevron"><?= Icon::svg('chevron-down'); ?></span>
                                    </button>
                                    <div class="gein-side-group-body">
                                        <?php foreach ($grp['items'] as $item): ?>
                                            <a href="<?= htmlspecialchars((string) $item['href'], ENT_QUOTES, 'UTF-8'); ?>" <?= !empty($item['blank']) ? 'target="_blank" rel="noopener"' : ''; ?> title="<?= htmlspecialchars((string) $item['label'], ENT_QUOTES, 'UTF-8'); ?>">
                                                <div class="btn btn-default defaul-color-bg-2 <?= !empty($item['active']) ? 'ativo' : ''; ?>">
                                                    <span class="icon-menu"><?= Icon::svg((string) $item['icon']); ?><span class="tooltiptext"><?= htmlspecialchars((string) $item['label'], ENT_QUOTES, 'UTF-8'); ?></span></span>
                                                    <p class="txt-menu"><?= htmlspecialchars((string) $item['label'], ENT_QUOTES, 'UTF-8'); ?></p>
                                                </div>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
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
                            <div class="gein-flash-data" data-type="<?= htmlspecialchars((string) ($flash['type'] ?? 'success'), ENT_QUOTES, 'UTF-8'); ?>" data-message="<?= htmlspecialchars((string) $flash['message'], ENT_QUOTES, 'UTF-8'); ?>" hidden></div>
                        <?php endif; ?>

                        <?php if (!$plataforma): require __DIR__.'/atalhos.php'; endif ?>
                        <?php if ($mostrarCentral && ($lembretes || in_array($path,['/dashboard','/painel','/plataforma'],true))): ?>
                            <a class="central-link" href="<?= $central ?>"><?= Icon::svg('bell') ?>
                                <?= $lembretes ? 'Lembretes de cadastro ('.$lembretes.')' : 'Rascunhos e pendências' ?> <span>Ver agora →</span>
                            </a>
                        <?php endif ?>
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

    <script src="/assets/js/cadastros.js"></script>
    <script src="/assets/js/rascunhos.js" data-csrf="<?= htmlspecialchars($csrfToken,ENT_QUOTES,'UTF-8') ?>" data-uo="<?= Auth::unidade() ?>"></script>
    <script src="/assets/js/passos.js"></script>
    <script src="/assets/js/app.js"></script>
    <script defer src="/assets/js/pendencias.js"></script>
</body>
</html>
