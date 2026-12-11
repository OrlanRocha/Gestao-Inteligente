<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?= htmlspecialchars($title ?? 'Gestão Inteligente', ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="shortcut icon" href="/assets/images/logo-icone.png" type="image/x-icon">
    <link rel="stylesheet" href="/assets/css/estilo.css">
    <link rel="stylesheet" href="/assets/css/mediaQueries.css">
    <script>if(localStorage.getItem('gein_theme')==='dark')document.documentElement.setAttribute('data-theme','dark');</script>
</head>
<body>
    <?php if (!empty($flash) && !empty($flash['message'])): ?>
        <div style="max-width: 900px; margin: 1rem auto 0; padding: 0 1rem;">
            <div class="gein-flash <?= htmlspecialchars($flash['type'] ?? 'success', ENT_QUOTES, 'UTF-8'); ?>">
                <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8'); ?>
            </div>
        </div>
    <?php endif; ?>

    <?= $content ?? '' ?>

    <script src="/assets/js/app.js"></script>
</body>
</html>
