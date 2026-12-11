<section class="gein-card" style="text-align:center; padding: 3rem 1.5rem;">
    <h2 style="font-size: 2.5rem; margin: 0; color: #dc2626;">Erro <?= (int) ($errorStatus ?? 500); ?></h2>
    <p style="font-size: 1.05rem; margin: 0.75rem 0 1.5rem;">
        <?= htmlspecialchars($errorMessage ?? 'Ocorreu um erro inesperado.', ENT_QUOTES, 'UTF-8'); ?>
    </p>
    <a class="gein-btn" href="/">Voltar para o inÃ­cio</a>
</section>

