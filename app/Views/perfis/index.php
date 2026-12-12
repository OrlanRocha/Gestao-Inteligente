<section class="gein-card">
    <h2>Perfis, Hierarquia e Permissões Pré-Configuradas</h2>
    <p class="gein-muted" style="margin:0;">
        Área exclusiva do <strong>Super Admin</strong>. Configure quais telas cada perfil pode acessar e quais perfis o <strong>Lojista</strong> pode atribuir aos seus funcionários.
    </p>
</section>

<?php foreach (($perfis ?? []) as $perfil): ?>
    <?php
        $codigo = (string) $perfil['codigo'];
        $isSuper = $codigo === 'admin';
        $isLojista = $codigo === 'dono';
        $permsAtivas = $perfil['permissoes_lista'] ?? [];
    ?>
    <section class="gein-card" style="border-left: 4px solid <?= $isSuper ? '#7c3aed' : ($isLojista ? '#3DBFA7' : '#3b82f6'); ?>;">
        <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:0.75rem; margin-bottom:0.85rem;">
            <div>
                <strong style="font-size:1.08rem;"><?= htmlspecialchars((string) $perfil['nome'], ENT_QUOTES, 'UTF-8'); ?></strong>
                <span class="gein-badge info" style="margin-left:0.4rem;">Nível <?= (int) $perfil['nivel']; ?></span>
                <?php if ($isSuper): ?>
                    <span class="gein-badge success">Controle Total</span>
                <?php elseif (!empty($perfil['atribuivel_lojista'])): ?>
                    <span class="gein-badge warning">Atribuível pelo Lojista</span>
                <?php endif; ?>
                <div class="gein-muted" style="font-size:0.85rem; margin-top:0.2rem;">
                    <?= htmlspecialchars((string) ($perfil['descricao'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                </div>
            </div>
            <code><?= htmlspecialchars($codigo, ENT_QUOTES, 'UTF-8'); ?></code>
        </div>

        <?php if ($isSuper): ?>
            <div class="gein-hint">
                O <strong>Super Admin</strong> controla todas as telas da plataforma e dos comércios automaticamente (hierarquia máxima: nível 100).
            </div>
        <?php else: ?>
            <form method="post" action="/perfis/<?= urlencode($codigo); ?>" class="gein-form">
                <div class="cfg-toggle-grid">
                    <?php foreach (($catalogo ?? []) as $permKey => $meta): ?>
                        <?php if ($meta['grupo'] === 'Super Admin') continue; ?>
                        <label class="cfg-toggle-item" style="margin:0; padding:0.55rem 0.75rem;">
                            <div>
                                <strong style="display:block; font-size:0.84rem;"><?= htmlspecialchars((string) $meta['label'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                <small class="gein-muted" style="font-size:0.74rem;"><?= htmlspecialchars((string) $meta['grupo'], ENT_QUOTES, 'UTF-8'); ?></small>
                            </div>
                            <span class="gein-switch">
                                <input type="checkbox" name="permissoes[]" value="<?= htmlspecialchars($permKey, ENT_QUOTES, 'UTF-8'); ?>" <?= in_array($permKey, $permsAtivas, true) ? 'checked' : ''; ?>>
                                <span class="gein-switch-slider"></span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>

                <?php if (!$isLojista): ?>
                    <label class="cfg-toggle-item" style="max-width:420px; margin:0.25rem 0 0 0;">
                        <div>
                            <strong style="display:block; font-size:0.85rem;">Permitir que o Lojista atribua este perfil</strong>
                            <small class="gein-muted" style="font-size:0.76rem;">Disponibiliza este perfil na tela de Equipe/Licenças do Lojista</small>
                        </div>
                        <span class="gein-switch">
                            <input type="checkbox" name="atribuivel_lojista" value="1" <?= !empty($perfil['atribuivel_lojista']) ? 'checked' : ''; ?>>
                            <span class="gein-switch-slider"></span>
                        </span>
                    </label>
                <?php endif; ?>

                <div>
                    <button type="submit" class="gein-btn sm">Salvar Permissões de <?= htmlspecialchars((string) $perfil['nome'], ENT_QUOTES, 'UTF-8'); ?></button>
                </div>
            </form>
        <?php endif; ?>
    </section>
<?php endforeach; ?>
