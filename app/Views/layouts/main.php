<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Gestão Inteligente', ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="stylesheet" href="/css/style.css">
    <style>
        body { font-family: Arial, sans-serif; margin: 0; background: #f5f7fb; color: #1f2933; }
        header { background: #0c63e4; color: #fff; padding: 1rem 2rem; display: flex; align-items: center; justify-content: space-between; }
        header h1 { margin: 0; font-size: 1.25rem; }
        nav a { color: #fff; margin-right: 1.5rem; text-decoration: none; font-weight: 500; }
        nav a:last-child { margin-right: 0; }
        nav a:hover { text-decoration: underline; }
        main { padding: 2rem; max-width: 1100px; margin: 0 auto; }
        footer { background: #0c63e4; color: #fff; text-align: center; padding: 1rem; margin-top: 3rem; }
        .actions { display: flex; gap: 1rem; margin-top: 2rem; flex-wrap: wrap; }
        .card { background: #fff; border-radius: 0.75rem; padding: 1.5rem; box-shadow: 0 10px 25px rgba(15, 23, 42, 0.08); margin-bottom: 1.5rem; }
        table { width: 100%; border-collapse: collapse; background: #fff; box-shadow: 0 6px 20px rgba(15, 23, 42, 0.05); border-radius: 0.75rem; overflow: hidden; }
        th, td { padding: 0.75rem 1rem; text-align: left; border-bottom: 1px solid #edf2f7; }
        th { background: #f1f5f9; font-weight: 600; color: #334155; }
        tr:hover { background: #f8fafc; }
        .badge { display: inline-block; padding: 0.35rem 0.65rem; border-radius: 999px; font-size: 0.75rem; font-weight: 600; }
        .badge.success { background: rgba(34, 197, 94, 0.12); color: #15803d; }
        .badge.warning { background: rgba(234, 179, 8, 0.12); color: #b45309; }
        .badge.info { background: rgba(59, 130, 246, 0.12); color: #1d4ed8; }
        .grid { display: grid; gap: 1.5rem; }
        .grid.metrics { grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); }
        .metric { background: #fff; border-radius: 0.75rem; padding: 1.25rem; box-shadow: 0 6px 18px rgba(15, 23, 42, 0.08); }
        .metric h3 { margin: 0 0 0.5rem; font-size: 0.95rem; text-transform: uppercase; letter-spacing: .05em; color: #64748b; }
        .metric strong { font-size: 1.75rem; display: block; color: #0f172a; }
        a.button { background: #0c63e4; color: #fff; padding: 0.75rem 1.25rem; border-radius: 0.65rem; text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem; font-weight: 600; }
        a.button.secondary { background: #1f2937; }
        form label { display: block; font-weight: 600; margin-bottom: 0.35rem; color: #1e293b; }
        form input, form select { width: 100%; padding: 0.65rem 0.8rem; border-radius: 0.65rem; border: 1px solid #cbd5f5; font-size: 1rem; box-sizing: border-box; }
        form .field-group { display: grid; gap: 1rem; }
        @media (min-width: 768px) {
            form .field-group.two { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        form button { background: #0c63e4; border: none; color: #fff; padding: 0.75rem 1.5rem; border-radius: 0.65rem; font-size: 1rem; cursor: pointer; font-weight: 600; }
        form button:hover { background: #094db3; }
    </style>
</head>
<body>
    <header>
        <h1>Gestão Inteligente</h1>
        <nav>
            <a href="/">Início</a>
            <a href="/dashboard">Dashboard</a>
            <a href="/planos">Planos</a>
            <a href="/estoque">Estoque</a>
            <a href="/clientes">Clientes</a>
            <a href="/pdv">PDV</a>
            <a href="/ponto">Ponto</a>
            <a href="/users">Usuários</a>
            <a href="/cadastro">Cadastre-se</a>
        </nav>
    </header>

    <main>
        <?= $content ?? '' ?>
    </main>

    <footer>
        &copy; <?= date('Y'); ?> Gestão Inteligente. Todos os direitos reservados.
    </footer>
</body>
</html>
