<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Gestão Inteligente', ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="icon" type="image/png" href="/assets/images/logo-icone.png">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
    <header>
        <a class="brand" href="/">
            <span class="brand-badge">GEIN</span>
            <span>Gestão Inteligente</span>
        </a>
        <nav>
            <a href="/" class="<?= ($currentPath ?? '') === '/' ? 'active' : ''; ?>">Início</a>
            <a href="/planos" class="<?= ($currentPath ?? '') === '/planos' ? 'active' : ''; ?>">Planos</a>
            <?php if (!empty($authUser)): ?>
                <a href="/dashboard" class="<?= ($currentPath ?? '') === '/dashboard' ? 'active' : ''; ?>">Dashboard</a>
                <a href="/pdv" class="<?= ($currentPath ?? '') === '/pdv' ? 'active' : ''; ?>">PDV / Delivery</a>
                <a href="/estoque" class="<?= ($currentPath ?? '') === '/estoque' ? 'active' : ''; ?>">Estoque</a>
                <a href="/ponto" class="<?= ($currentPath ?? '') === '/ponto' ? 'active' : ''; ?>">Ponto</a>
                <a href="/clientes" class="<?= ($currentPath ?? '') === '/clientes' ? 'active' : ''; ?>">Clientes</a>
                <a href="/assinaturas" class="<?= ($currentPath ?? '') === '/assinaturas' ? 'active' : ''; ?>">Assinaturas</a>
                <a href="/usuarios" class="<?= in_array($currentPath ?? '', ['/usuarios', '/users'], true) ? 'active' : ''; ?>">Usuários</a>
            <?php endif; ?>
        </nav>
        <div class="user-bar">
            <?php if (!empty($authUser)): ?>
                <span><?= htmlspecialchars($authUser['nome'] ?? '', ENT_QUOTES, 'UTF-8'); ?> <small style="color:#94a3b8;">(<?= htmlspecialchars($authUser['perfil'] ?? '', ENT_QUOTES, 'UTF-8'); ?>)</small></span>
                <form method="post" action="/logout">
                    <button type="submit" class="btn-logout">Sair</button>
                </form>
            <?php else: ?>
                <a class="button sm" href="/login">Entrar</a>
                <a class="button sm secondary" href="/cadastro">Cadastrar</a>
            <?php endif; ?>
        </div>
    </header>

    <main>
        <?php if (!empty($flash) && !empty($flash['message'])): ?>
            <div class="alert <?= htmlspecialchars($flash['type'] ?? 'success', ENT_QUOTES, 'UTF-8'); ?>">
                <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <?= $content ?? '' ?>
    </main>

    <footer>
        &copy; <?= date('Y'); ?> Gestão Inteligente (GEIN) &middot; PHP <?= PHP_VERSION; ?> MVC
    </footer>
</body>
</html>
