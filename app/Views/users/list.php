<?php use App\Core\Icon; ?>
<?php
$licUsadas = (int) ($licencas['usadas'] ?? count($users ?? []));
$licLimite = (int) ($licencas['limite'] ?? 10);
$licIlimitado = !empty($licencas['ilimitado']);
$atingiuLimite = !$licIlimitado && $licUsadas >= $licLimite;
?>
<section class="gein-card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
    <div>
        <h2><?= htmlspecialchars($title ?? 'Licenças de Funcionários', ENT_QUOTES, 'UTF-8'); ?></h2>
        <p class="gein-muted" style="margin:0;">
            Plano atual: <strong><?= htmlspecialchars((string) ($licencas['plano'] ?? 'Profissional'), ENT_QUOTES, 'UTF-8'); ?></strong> &middot;
            Licenças ativas: <strong><?= $licUsadas; ?> / <?= $licIlimitado ? 'Ilimitado' : $licLimite; ?></strong>
        </p>
    </div>
    <a href="/meu-plano" class="gein-btn sm secondary"><?= Icon::svg('card'); ?> Meu Plano / Upgrade</a>
</section>

<section class="gein-card">
    <h3>Cadastrar Novo Usuário</h3>
    <form method="post" action="/usuarios" class="gein-form">
        <div class="gein-fields four">
            <div>
                <label for="nome">Nome completo</label>
                <input type="text" id="nome" name="nome" required>
            </div>
            <div>
                <label for="cpf">CPF (opcional)</label>
                <input type="text" id="cpf" name="cpf" placeholder="000.000.000-00">
            </div>
            <div>
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email" required>
            </div>
            <div>
                <label for="perfil">Perfil</label>
                <select id="perfil" name="perfil">
                    <option value="operador">Operador (Funcionário)</option>
                    <option value="entregador">Entregador / Motoboy</option>
                    <option value="gerente">Gerente</option>
                    <option value="dono">Dono do Comércio</option>
                    <?php if (!empty($isAdmin)): ?>
                        <option value="admin">Administrador do Sistema</option>
                    <?php endif; ?>
                </select>
            </div>
        </div>
        <div class="gein-fields two">
            <div>
                <label for="senha">Senha inicial (mín. 6 caracteres)</label>
                <input type="password" id="senha" name="senha" minlength="6" required>
            </div>
            <div style="display:flex; align-items:flex-end;">
                <button type="submit" class="gein-btn">Cadastrar Usuário</button>
            </div>
        </div>
    </form>
</section>

<section class="gein-card">
    <h3>Equipe Cadastrada (<?= count($users ?? []); ?>)</h3>
    <?php if (empty($users)): ?>
        <p class="gein-muted">Nenhum usuário cadastrado.</p>
    <?php else: ?>
        <div class="gein-table-wrap">
            <table class="gein-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nome</th>
                        <th>E-mail / CPF</th>
                        <th>Perfil</th>
                        <th>Status</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= (int) $user['id']; ?></td>
                        <td><strong><?= htmlspecialchars($user['nome'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                        <td>
                            <?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8'); ?>
                            <?php if (!empty($user['cpf'])): ?>
                                <br><small class="gein-muted">CPF: <?= htmlspecialchars($user['cpf'], ENT_QUOTES, 'UTF-8'); ?></small>
                            <?php endif; ?>
                        </td>
                        <td><span class="gein-badge info"><?= htmlspecialchars($user['perfil'] ?? 'operador', ENT_QUOTES, 'UTF-8'); ?></span></td>
                        <td>
                            <span class="gein-badge <?= !empty($user['ativo']) ? 'success' : 'danger'; ?>">
                                <?= !empty($user['ativo']) ? 'Ativo' : 'Inativo'; ?>
                            </span>
                        </td>
                        <td>
                            <div class="gein-inline">
                                <details class="gein-edit-details">
                                    <summary class="gein-icon-btn edit" title="Editar usuário" aria-label="Editar usuário"><?= Icon::svg('pencil'); ?></summary>
                                    <form method="post" action="/usuarios/<?= (int) $user['id']; ?>" class="gein-form" style="margin-top:0.5rem; min-width:220px;">
                                        <input type="hidden" name="_method" value="PUT">
                                        <input type="text" name="nome" value="<?= htmlspecialchars($user['nome'], ENT_QUOTES, 'UTF-8'); ?>" required>
                                        <input type="email" name="email" value="<?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8'); ?>" required>
                                        <input type="text" name="cpf" value="<?= htmlspecialchars($user['cpf'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="CPF">
                                        <select name="perfil">
                                            <?php
                                                $perfisDisp = !empty($isAdmin)
                                                    ? ['operador', 'entregador', 'gerente', 'dono', 'admin']
                                                    : ['operador', 'entregador', 'gerente', 'dono'];
                                            ?>
                                            <?php foreach ($perfisDisp as $p): ?>
                                                <option value="<?= $p; ?>" <?= ($user['perfil'] ?? '') === $p ? 'selected' : ''; ?>><?= ucfirst($p); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <select name="ativo">
                                            <option value="1" <?= !empty($user['ativo']) ? 'selected' : ''; ?>>Ativo</option>
                                            <option value="0" <?= empty($user['ativo']) ? 'selected' : ''; ?>>Inativo</option>
                                        </select>
                                        <input type="password" name="senha" placeholder="Nova senha (opcional)" minlength="6">
                                        <button type="submit" class="gein-btn sm">Salvar</button>
                                    </form>
                                </details>
                                <?php if ((int) $user['id'] !== (int) ($authUser['id'] ?? 0)): ?>
                                    <form method="post" action="/usuarios/<?= (int) $user['id']; ?>" onsubmit="return confirm('Excluir este usuário?');">
                                        <input type="hidden" name="_method" value="DELETE">
                                        <button type="submit" class="gein-icon-btn delete" title="Excluir usuário" aria-label="Excluir usuário"><?= Icon::svg('trash'); ?></button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

