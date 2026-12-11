<section class="card">
    <h2><?= htmlspecialchars($title ?? 'Planos Disponíveis', ENT_QUOTES, 'UTF-8'); ?></h2>
    <p class="muted">Escolha o plano ideal para o porte da sua operação de PDV e delivery.</p>
</section>

<section class="grid three">
    <?php foreach (($planos ?? []) as $plano): ?>
        <div class="card" style="display:flex; flex-direction:column; justify-content:space-between;">
            <div>
                <h3><?= htmlspecialchars($plano['nome'], ENT_QUOTES, 'UTF-8'); ?></h3>
                <p class="muted"><?= htmlspecialchars($plano['descricao'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
                <div style="margin: 1rem 0;">
                    <strong style="font-size: 2rem; color: #0c63e4;">
                        R$ <?= number_format((float) ($plano['valor_mensal'] ?? 0), 2, ',', '.'); ?>
                    </strong>
                    <span class="muted">/mês</span>
                </div>
                <?php if (!empty($plano['recursos'])): ?>
                    <ul style="padding-left: 1.2rem; margin-bottom: 1.5rem;">
                        <?php foreach ($plano['recursos'] as $recurso): ?>
                            <li style="margin-bottom: 0.35rem;"><?= htmlspecialchars($recurso, ENT_QUOTES, 'UTF-8'); ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
            <?php if (!empty($authUser)): ?>
                <a class="button" href="/assinaturas">Vincular a um cliente</a>
            <?php else: ?>
                <a class="button" href="/cadastro">Começar com este plano</a>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</section>
