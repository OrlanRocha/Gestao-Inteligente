<section class="card" style="max-width: 520px; margin: 1rem auto;">
    <h2>Redefinir senha</h2>
    <p class="muted">Defina uma nova senha de acesso para sua conta.</p>

    <form method="post" action="/redefinir-senha" class="stack">
        <input type="hidden" name="token" value="<?= htmlspecialchars($token ?? '', ENT_QUOTES, 'UTF-8'); ?>">
        <div>
            <label for="senha">Nova senha (mínimo 6 caracteres)</label>
            <input type="password" name="senha" id="senha" minlength="6" required>
        </div>
        <button type="submit">Salvar nova senha</button>
    </form>
</section>
