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
        <div class="gein-flash-data" data-type="<?= htmlspecialchars((string) ($flash['type'] ?? 'success'), ENT_QUOTES, 'UTF-8'); ?>" data-message="<?= htmlspecialchars((string) $flash['message'], ENT_QUOTES, 'UTF-8'); ?>" hidden></div>
    <?php endif; ?>

    <?= $content ?? '' ?>

    <script src="/assets/js/app.js"></script>
</body>
</html>
