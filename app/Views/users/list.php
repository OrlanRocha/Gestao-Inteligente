<?php use App\Core\Icon; ?>
<section class="gein-card">
    <h2><?= htmlspecialchars($title ?? 'Gestão de Usuários', ENT_QUOTES, 'UTF-8'); ?></h2>
    <p class="gein-muted">Gerencie os acessos da equipe, perfis de permissão e status dos colaboradores.</p>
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
                    <option value="operador">Operador</option>
                    <option value="entregador">Entregador</option>
                    <option value="gerente">Gerente</option>
                    <option value="admin">Administrador</option>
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
                                            <?php foreach (['operador', 'entregador', 'gerente', 'admin'] as $p): ?>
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

