<main class="main-login" style="padding: 2rem 1rem;">
    <div class="login-box" style="max-width: 520px;">
        <div class="shadow bg-branco p-8" style="border-radius: 8px;">
            <div class="txt-center" style="margin-bottom: 1.25rem;">
                <a href="/"><img src="/assets/images/indice.png" alt="GEIN" style="max-width: 100px;"></a>
                <h2 class="color-f-3" style="margin: 0.75rem 0 0.25rem;">Redefinir senha</h2>
                <p class="gein-muted">Informe sua nova senha de acesso.</p>
            </div>
            <form method="post" action="/redefinir-senha" class="gein-form">
                <input type="hidden" name="token" value="<?= htmlspecialchars($token ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                <div>
                    <label for="senha">Nova senha (mínimo 6 caracteres)</label>
                    <input type="password" name="senha" id="senha" minlength="6" required>
                </div>
                <button type="submit" class="btn btn-login">Salvar nova senha</button>
            </form>
        </div>
    </div>
</main>
