<?php use App\Core\Icon; ?>
<div class="gein-tabs" role="tablist">
    <button type="button" class="gein-tab-btn active" role="tab" data-tab-target="perfil-tab-dados">
        <?= Icon::svg('user-cog'); ?> Meus Dados Pessoais
    </button>
    <button type="button" class="gein-tab-btn" role="tab" data-tab-target="perfil-tab-senha">
        <?= Icon::svg('key'); ?> Segurança e Senha
    </button>
</div>

<section class="gein-card gein-tab-panel active" id="perfil-tab-dados" style="max-width:680px;">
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
        <div class="gein-fields two">
            <div>
                <label for="cpf">CPF</label>
                <input type="text" id="cpf" name="cpf" value="<?= htmlspecialchars((string) ($usuario['cpf'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="000.000.000-00">
            </div>
            <div>
                <label>Perfil de Acesso</label>
                <input type="text" value="<?= htmlspecialchars(ucfirst((string) ($usuario['perfil'] ?? 'operador')), ENT_QUOTES, 'UTF-8'); ?>" disabled>
            </div>
        </div>
        <div>
            <button type="submit" class="gein-btn">Salvar Alterações</button>
        </div>
    </form>
</section>

<section class="gein-card gein-tab-panel" id="perfil-tab-senha" style="max-width:680px;">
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
            <button type="submit" class="gein-btn">Atualizar Senha</button>
        </div>
    </form>
</section>
