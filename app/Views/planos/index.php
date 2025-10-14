<section class="card">
    <h2><?= htmlspecialchars($title ?? 'Planos disponíveis', ENT_QUOTES, 'UTF-8'); ?></h2>
    <p>Escolha o plano que melhor se adapta ao estágio atual da sua operação.</p>
</section>

<section class="grid" style="grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));">
    <?php foreach ($planos as $plano): ?>
        <div class="card">
            <h3><?= htmlspecialchars($plano['nome'], ENT_QUOTES, 'UTF-8'); ?></h3>
            <p><?= htmlspecialchars($plano['descricao'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
            <strong style="font-size:2rem; color:#0c63e4;">R$ <?= number_format((float) ($plano['valor_mensal'] ?? 0), 2, ',', '.'); ?></strong>
            <?php if (!empty($plano['recursos'])): ?>
                <ul>
                    <?php foreach ($plano['recursos'] as $recurso): ?>
                        <li><?= htmlspecialchars($recurso, ENT_QUOTES, 'UTF-8'); ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <a class="button" href="/cadastro">Assinar</a>
        </div>
    <?php endforeach; ?>
</section>
