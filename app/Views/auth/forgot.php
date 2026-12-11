<main class="main-login" style="padding: 2rem 1rem;">
    <div class="login-box" style="max-width: 520px;">
        <div class="shadow bg-branco p-8" style="border-radius: 8px;">
            <div class="txt-center" style="margin-bottom: 1.25rem;">
                <a href="/"><img src="/assets/images/indice.png" alt="GEIN" style="max-width: 100px;"></a>
                <h2 class="color-f-3" style="margin: 0.75rem 0 0.25rem;">Recuperar acesso</h2>
                <p class="gein-muted">Informe seu e-mail cadastrado para gerar um link de redefinição.</p>
            </div>

            <?php if (!empty($message)): ?>
                <div class="gein-flash success"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <?php if (!empty($resetLink)): ?>
                <div class="gein-hint" style="margin-bottom: 1rem;">
                    <strong>Link de redefinição (ambiente local):</strong><br>
                    <a href="<?= htmlspecialchars($resetLink, ENT_QUOTES, 'UTF-8'); ?>">Clique aqui para redefinir sua senha</a>
                </div>
            <?php endif; ?>

            <form method="post" action="/esqueci-senha" class="gein-form">
                <div>
                    <label for="email">E-mail cadastrado</label>
                    <input type="email" name="email" id="email" placeholder="seuemail@empresa.com" required>
                </div>
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <button type="submit" class="btn btn-login" style="width:auto; padding: 0.65rem 1.4rem;">Gerar link</button>
                    <a href="/login">Voltar ao login</a>
                </div>
            </form>
        </div>
    </div>
</main>
