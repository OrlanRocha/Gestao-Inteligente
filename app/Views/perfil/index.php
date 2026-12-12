<section class="gein-grid-two">
    <div class="gein-card">
        <h3>Meus Dados Pessoais</h3>
        <form method="post" action="/perfil" class="gein-form">
            <div>
                <label for="nome">Nome Completo</label>
                <input type="text" id="nome" name="nome" value="<?= htmlspecialchars((string) ($usuario['nome'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>
            <div>
                <label for="email">E-mail de Acesso</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars((string) ($usuario['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>
            <div>
                <label for="cpf">CPF</label>
                <input type="text" id="cpf" name="cpf" value="<?= htmlspecialchars((string) ($usuario['cpf'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="000.000.000-00">
            </div>
            <div>
                <label>Perfil de Acesso</label>
                <input type="text" value="<?= htmlspecialchars(ucfirst((string) ($usuario['perfil'] ?? 'operador')), ENT_QUOTES, 'UTF-8'); ?>" disabled>
            </div>
            <div>
                <button type="submit" class="gein-btn">Salvar Alterações</button>
            </div>
        </form>
    </div>

    <div class="gein-card">
        <h3>Segurança e Alteração de Senha</h3>
        <p class="gein-muted" style="margin-bottom: 0.9rem;">
            Mantenha sua conta protegida utilizando uma senha forte (mínimo 6 caracteres).
        </p>
        <form method="post" action="/perfil/senha" class="gein-form">
            <div>
                <label for="senha_atual">Senha Atual</label>
                <input type="password" id="senha_atual" name="senha_atual" required autocomplete="current-password">
            </div>
            <div>
                <label for="nova_senha">Nova Senha</label>
                <input type="password" id="nova_senha" name="nova_senha" minlength="6" required autocomplete="new-password">
            </div>
            <div>
                <label for="confirmar_senha">Confirmar Nova Senha</label>
                <input type="password" id="confirmar_senha" name="confirmar_senha" minlength="6" required autocomplete="new-password">
            </div>
            <div>
                <button type="submit" class="gein-btn secondary">Atualizar Senha</button>
            </div>
        </form>
    </div>
</section>
