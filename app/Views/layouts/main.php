<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Gestão Inteligente', ENT_QUOTES, 'UTF-8'); ?></title>
    <style>
        :root {
            --primary: #0c63e4;
            --primary-dark: #094db3;
            --bg: #f1f5f9;
            --surface: #ffffff;
            --text: #0f172a;
            --muted: #64748b;
            --border: #e2e8f0;
            --success: #15803d;
            --success-bg: #dcfce7;
            --warning: #b45309;
            --warning-bg: #fef3c7;
            --danger: #b91c1c;
            --danger-bg: #fee2e2;
            --info: #1d4ed8;
            --info-bg: #dbeafe;
        }
        * { box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, Arial, sans-serif;
            margin: 0;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        header {
            background: #0f172a;
            color: #fff;
            padding: 0.85rem 1.75rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.15);
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            color: #fff;
            text-decoration: none;
            font-weight: 700;
            font-size: 1.15rem;
        }
        .brand-badge {
            background: var(--primary);
            padding: 0.25rem 0.55rem;
            border-radius: 0.45rem;
            font-size: 0.8rem;
            letter-spacing: 0.04em;
        }
        nav {
            display: flex;
            align-items: center;
            gap: 0.35rem;
            flex-wrap: wrap;
        }
        nav a {
            color: #cbd5e1;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.92rem;
            padding: 0.45rem 0.75rem;
            border-radius: 0.5rem;
            transition: background 0.15s, color 0.15s;
        }
        nav a:hover, nav a.active {
            background: rgba(255, 255, 255, 0.12);
            color: #fff;
        }
        .user-bar {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 0.88rem;
        }
        .user-bar form { margin: 0; }
        .btn-logout {
            background: rgba(239, 68, 68, 0.18);
            color: #fecaca;
            border: 1px solid rgba(239, 68, 68, 0.35);
            padding: 0.35rem 0.75rem;
            border-radius: 0.45rem;
            cursor: pointer;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .btn-logout:hover { background: rgba(239, 68, 68, 0.32); color: #fff; }
        main {
            padding: 1.75rem 1.25rem;
            max-width: 1240px;
            width: 100%;
            margin: 0 auto;
            flex: 1;
        }
        footer {
            background: #0f172a;
            color: #94a3b8;
            text-align: center;
            padding: 1rem;
            font-size: 0.88rem;
            margin-top: 2.5rem;
        }
        h2 { margin-top: 0; font-size: 1.45rem; }
        h3 { margin-top: 0; font-size: 1.1rem; }
        .muted { color: var(--muted); }
        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 0.85rem;
            padding: 1.4rem;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
            margin-bottom: 1.4rem;
        }
        .grid { display: grid; gap: 1.25rem; }
        .grid.metrics { grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); margin-bottom: 1.4rem; }
        .grid.two { grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); }
        .grid.three { grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); }
        .metric {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 0.85rem;
            padding: 1.15rem 1.25rem;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
        }
        .metric h3 {
            margin: 0 0 0.4rem;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--muted);
        }
        .metric strong { font-size: 1.65rem; display: block; color: var(--text); margin-bottom: 0.35rem; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 0.92rem; }
        th, td { padding: 0.7rem 0.85rem; text-align: left; border-bottom: 1px solid var(--border); vertical-align: middle; }
        th { background: #f8fafc; font-weight: 600; color: #334155; font-size: 0.83rem; text-transform: uppercase; letter-spacing: 0.03em; }
        tr:hover td { background: #f8fafc; }
        .badge {
            display: inline-block;
            padding: 0.25rem 0.6rem;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 600;
            white-space: nowrap;
        }
        .badge.success { background: var(--success-bg); color: var(--success); }
        .badge.warning { background: var(--warning-bg); color: var(--warning); }
        .badge.danger { background: var(--danger-bg); color: var(--danger); }
        .badge.info { background: var(--info-bg); color: var(--info); }
        .alert {
            padding: 0.85rem 1.1rem;
            border-radius: 0.65rem;
            margin-bottom: 1.25rem;
            font-weight: 500;
            font-size: 0.94rem;
        }
        .alert.success { background: var(--success-bg); color: var(--success); border: 1px solid #86efac; }
        .alert.error { background: var(--danger-bg); color: var(--danger); border: 1px solid #fca5a5; }
        .alert.warning { background: var(--warning-bg); color: var(--warning); border: 1px solid #fcd34d; }
        .hint-box {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1e3a8a;
            padding: 0.85rem 1rem;
            border-radius: 0.65rem;
            font-size: 0.88rem;
        }
        .actions { display: flex; gap: 0.65rem; flex-wrap: wrap; align-items: center; }
        .button, button {
            background: var(--primary);
            border: none;
            color: #fff;
            padding: 0.6rem 1.1rem;
            border-radius: 0.55rem;
            font-size: 0.92rem;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
        }
        .button:hover, button:hover { background: var(--primary-dark); }
        .button.secondary, button.secondary { background: #334155; }
        .button.secondary:hover, button.secondary:hover { background: #1e293b; }
        .button.success, button.success { background: #16a34a; }
        .button.success:hover, button.success:hover { background: #15803d; }
        .button.danger, button.danger { background: #dc2626; }
        .button.danger:hover, button.danger:hover { background: #b91c1c; }
        .button.sm, button.sm { padding: 0.35rem 0.65rem; font-size: 0.8rem; border-radius: 0.4rem; }
        form.stack, .stack { display: grid; gap: 0.9rem; }
        form label { display: block; font-weight: 600; font-size: 0.86rem; margin-bottom: 0.3rem; color: #334155; }
        form input, form select, form textarea {
            width: 100%;
            padding: 0.55rem 0.75rem;
            border-radius: 0.5rem;
            border: 1px solid #cbd5e1;
            font-size: 0.94rem;
            font-family: inherit;
            background: #fff;
        }
        form input:focus, form select:focus, form textarea:focus {
            outline: 2px solid rgba(12, 99, 228, 0.25);
            border-color: var(--primary);
        }
        .field-group { display: grid; gap: 0.85rem; }
        @media (min-width: 720px) {
            .field-group.two { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .field-group.three { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .field-group.four { grid-template-columns: repeat(4, minmax(0, 1fr)); }
        }
        .inline-form { display: inline-flex; gap: 0.35rem; align-items: center; }
        .inline-form input, .inline-form select { width: auto; padding: 0.3rem 0.5rem; font-size: 0.82rem; }
        details summary { cursor: pointer; font-weight: 600; color: var(--primary); font-size: 0.88rem; }
        code { background: #e2e8f0; padding: 0.1rem 0.35rem; border-radius: 0.3rem; font-size: 0.88em; }
    </style>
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
                <a href="/users" class="<?= ($currentPath ?? '') === '/users' ? 'active' : ''; ?>">Usuários</a>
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
