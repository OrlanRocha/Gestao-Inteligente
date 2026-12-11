<?php use App\Core\Icon; ?>
<main class="main-planos">
    <div class="box-planos shadow p-l-5 p-r-5 p-b-5 p-t-2 w-default">
        <div class="p-8">
            <a href="/"><?= Icon::svg('arrow-left'); ?> Voltar para página inicial</a>
        </div>
        <div class="txt-center p-5">
            <div class="ideia-img">
                <a href="/">
                    <img src="/assets/images/ideia.png" alt="Gestão Inteligente">
                </a>
            </div>
            <h1 class="cor-plano-b1">Escolha o melhor plano para você</h1>
            <h3 class="cor-plano-b2">Selecione o plano ideal para sua operação</h3>
        </div>
        <div class="grid-3 form-planos" style="padding: 1rem 0 2rem;">
            <?php foreach (($planos ?? []) as $plano): ?>
                <div class="card-plano">
                    <div class="label-planos card-plano-box color-bg-1 shadow" style="display:block; padding: 1.5rem; text-align:center;">
                        <h4 class="color-ft-vd f-s-4" style="font-weight: 600;">
                            <?= htmlspecialchars($plano['nome'], ENT_QUOTES, 'UTF-8'); ?>
                        </h4>
                        <p class="gein-muted" style="min-height: 2.8rem;">
                            <?= htmlspecialchars($plano['descricao'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                        </p>
                        <h3 class="p-t-4 p-r-4 p-l-4 color-f-3 m-b-0 p-b-0" style="font-size: 2.5rem;">
                            <sup class="f-s-4">R$</sup> <?= number_format((float) ($plano['valor_mensal'] ?? 0), 2, ',', '.'); ?>
                            <div class="color-ft-vd txt-center" style="font-size: 1rem;">por mês</div>
                        </h3>
                        <div class="f-s-3 color-f-3 txt-left" style="margin-top: 1.25rem;">
                            <div class="b-line m-t-0 p-t-0" style="margin-bottom: 1rem;"></div>
                            <?php foreach (($plano['recursos'] ?? []) as $recurso): ?>
                                <div class="grid-auto-100 p-b-2">
                                    <?= Icon::svg('check-square', 'gein-ico color-ft-vd'); ?>
                                    <div><?= htmlspecialchars($recurso, ENT_QUOTES, 'UTF-8'); ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div style="margin-top: 1.5rem;">
                            <a href="<?= !empty($authUser) ? '/assinaturas' : '/cadastro'; ?>" class="btn btn-planos" style="display:inline-block; text-decoration:none;">
                                <?= !empty($authUser) ? 'Vincular plano' : 'Assinar agora'; ?>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</main>
