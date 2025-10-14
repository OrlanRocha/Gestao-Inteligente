<section class="card">
    <h2><?= htmlspecialchars($title ?? 'Usuários', ENT_QUOTES, 'UTF-8'); ?></h2>
    <p>Gerencie os acessos da equipe e convide novos colaboradores para o sistema.</p>
</section>

<?php if (empty($users)): ?>
    <section class="card">
        <p>Nenhum usuário cadastrado.</p>
        <a class="button" href="/cadastro">Cadastrar novo usuário</a>
    </section>
<?php else: ?>
    <section class="card">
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
                    <td><?= htmlspecialchars($user['nome'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?= htmlspecialchars($user['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?= htmlspecialchars($user['created_at'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
<?php endif; ?>
