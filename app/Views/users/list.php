<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($title ?? 'Listagem', ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <main>
        <h1><?= htmlspecialchars($title ?? 'Usuários', ENT_QUOTES, 'UTF-8'); ?></h1>
        <?php if (empty($users)): ?>
            <p>Nenhum usuário cadastrado.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nome</th>
                        <th>E-mail</th>
                        <th>Criado em</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= (int) $user['id']; ?></td>
                        <td><?= htmlspecialchars($user['nome'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?= htmlspecialchars($user['created_at'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </main>
</body>
</html>
