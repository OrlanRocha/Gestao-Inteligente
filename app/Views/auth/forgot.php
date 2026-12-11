<section class="card" style="max-width: 520px; margin: 1rem auto;">
    <h2><?= htmlspecialchars($title ?? 'Recuperar acesso', ENT_QUOTES, 'UTF-8'); ?></h2>
    <p class="muted">Informe o e-mail cadastrado para gerar um link de redefinição de senha.</p>

    <?php if (!empty($message)): ?>
        <div class="alert success"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <?php if (!empty($resetLink)): ?>
        <div class="hint-box" style="margin-bottom: 1rem;">
            <strong>Link de redefinição (ambiente local):</strong><br>
            <a href="<?= htmlspecialchars($resetLink, ENT_QUOTES, 'UTF-8'); ?>">Clique aqui para redefinir sua senha</a>
        </div>
    <?php endif; ?>

    <form method="post" action="/esqueci-senha" class="stack">
        <div>
            <label for="email">E-mail cadastrado</label>
            <input type="email" name="email" id="email" placeholder="seuemail@empresa.com" required>
        </div>
        <div style="display:flex; justify-content:space-between; align-items:center;">
            <button type="submit">Gerar link de recuperação</button>
            <a href="/login">Voltar ao login</a>
        </div>
    </form>
</section>
