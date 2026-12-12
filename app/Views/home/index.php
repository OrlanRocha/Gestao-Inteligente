<?php
use App\Core\Icon;
use App\Models\SiteConfigModel;

$cfg = $siteConfig ?? SiteConfigModel::DEFAULTS;
$on = static fn(string $k): bool => SiteConfigModel::isEnabled($cfg, $k);
$esc = static fn(string $k): string => htmlspecialchars((string) ($cfg[$k] ?? ''), ENT_QUOTES, 'UTF-8');
?>

<?php if ($on('mostrar_oferecemos') || $on('mostrar_buscamos')): ?>
<main class="txt-center">
    <div class="limite">
        <?php if ($on('mostrar_oferecemos')): ?>
            <div class="b-line p-t-8 m-t-8">
                <h3 class="h3 color-f-3 f-700 f-s-5 p-b-1" style="font-weight: 600;"><?= $esc('oferecemos_titulo'); ?></h3>
                <hr class="color-bg-vd" style="max-width: 45px; padding: .1rem;">
            </div>
            <div class="grid-5-5 p-4 txt-left">
                <div>
                    <p class="p p-4"><?= $esc('oferecemos_subtitulo'); ?></p>
                    <ol>
                        <li class="p p-5 p-l-6 color-bg-1 m-b-4 shadow spand-1 cursor">
                            <?= $esc('oferecemos_1_titulo'); ?> <?= Icon::svg('chevron-down', 'gein-ico f-right'); ?>
                        </li>
                        <div class="cont-spant-1 color-bg-1 colapse invisible p">
                            <br><?= $esc('oferecemos_1_texto'); ?>
                        </div>

                        <li class="p p-5 p-l-6 color-bg-1 m-b-4 shadow spand-2 cursor">
                            <?= $esc('oferecemos_2_titulo'); ?> <?= Icon::svg('chevron-down', 'gein-ico f-right'); ?>
                        </li>
                        <div class="cont-spant-2 color-bg-1 colapse invisible">
                            <br><?= $esc('oferecemos_2_texto'); ?>
                        </div>

                        <li class="p p-5 p-l-6 color-bg-1 m-b-4 shadow spand-3 cursor">
                            <?= $esc('oferecemos_3_titulo'); ?> <?= Icon::svg('chevron-down', 'gein-ico f-right'); ?>
                        </li>
                        <div class="cont-spant-3 color-bg-1 colapse invisible">
                            <br><?= $esc('oferecemos_3_texto'); ?>
                        </div>
                    </ol>
                </div>
                <div>
                    <div class="p-4 centralizado-h">
                        <img src="<?= $esc('img_skills'); ?>" alt="<?= $esc('oferecemos_titulo'); ?>">
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($on('mostrar_buscamos')): ?>
            <div class="b-line">
                <h3 class="h3 color-f-3 f-700 f-s-5 p-b-1 p-t-8" style="font-weight: 600;"><?= $esc('buscamos_titulo'); ?></h3>
                <hr class="color-bg-vd" style="max-width: 45px; padding: .1rem;">
            </div>
            <p class="p p-4"><?= $esc('buscamos_subtitulo'); ?></p>
            <div class="grid-2">
                <div class="grid-2">
                    <div class="p-3 p-b-8">
                        <div class="p-8 color-bg-1 shadow oqueBuscamos">
                            <h3 class="h3 color-f-3 f-700 f-s-4 p-b-1 p-t-8 txt-left" style="font-weight: 600;"><?= $esc('buscamos_1_titulo'); ?></h3>
                            <p class="p f-w-3 txt-left"><?= $esc('buscamos_1_texto'); ?></p>
                        </div>
                    </div>
                    <div class="p-3 p-b-8">
                        <div class="p-8 color-bg-1 shadow oqueBuscamos">
                            <h3 class="h3 color-f-3 f-700 f-s-4 p-b-1 p-t-8 txt-left" style="font-weight: 600;"><?= $esc('buscamos_2_titulo'); ?></h3>
                            <p class="p f-w-3 txt-left"><?= $esc('buscamos_2_texto'); ?></p>
                        </div>
                    </div>
                </div>
                <div class="grid-2">
                    <div class="p-3 p-b-8">
                        <div class="p-8 color-bg-1 shadow oqueBuscamos">
                            <h3 class="h3 color-f-3 f-700 f-s-4 p-b-1 p-t-8 txt-left" style="font-weight: 600;"><?= $esc('buscamos_3_titulo'); ?></h3>
                            <p class="p f-w-3 txt-left"><?= $esc('buscamos_3_texto'); ?></p>
                        </div>
                    </div>
                    <div class="p-3 p-b-8">
                        <div class="p-8 color-bg-1 shadow oqueBuscamos">
                            <h3 class="h3 color-f-3 f-700 f-s-4 p-b-1 p-t-8 txt-left" style="font-weight: 600;"><?= $esc('buscamos_4_titulo'); ?></h3>
                            <p class="p f-w-3 txt-left"><?= $esc('buscamos_4_texto'); ?></p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="b-line"></div>
        <?php endif; ?>
    </div>
</main>
<?php endif; ?>

<?php if ($on('mostrar_banner')): ?>
<div class="p-8 banner-box" style="background-image: linear-gradient(rgba(30, 190, 128, 0.55), rgba(61, 191, 167, 0.9)), url('<?= $esc('img_banner_bg'); ?>');">
    <div class="items-centro">
        <a href="<?= !empty($authUser) ? '/dashboard' : $esc('banner_cta_link'); ?>" class="f-300 f-s-4">
            <?= !empty($authUser) ? 'Acessar Painel' : $esc('banner_cta_texto'); ?>
        </a>
    </div>
</div>
<?php endif; ?>

<?php if ($on('mostrar_equipe') || $on('mostrar_contato')): ?>
<main class="txt-center">
    <?php if ($on('mostrar_equipe')): ?>
        <div class="b-line p-t-8 m-t-8">
            <h3 class="h3 color-f-3 f-700 f-s-5 p-b-1" style="font-weight: 600;"><?= $esc('equipe_titulo'); ?></h3>
            <hr class="color-bg-vd" style="max-width: 45px; padding: .1rem;">
        </div>
        <p class="p p-6"><?= $esc('equipe_subtitulo'); ?></p>
        <div class="limite p-3 p-b-8">
            <div class="grid-5-5">
                <div class="p-3">
                    <div class="color-bg-1 grid-3-7 shadow">
                        <div class="p-4 r-circle" style="overflow: hidden;"><img src="/assets/images/user-f-1.png" alt="Cristina"></div>
                        <div class="p-4 p-t-8 txt-left">
                            <p class="color-f-3 f-s-4">Cristina S Có</p>
                            <div class="b-line"></div>
                            <p class="p f-s-3">Developer</p>
                        </div>
                    </div>
                </div>
                <div class="p-3">
                    <div class="color-bg-1 grid-3-7 shadow">
                        <div class="p-4 r-circle" style="overflow: hidden;"><img src="/assets/images/user-m-1.png" alt="Orlan"></div>
                        <div class="p-4 p-t-8 txt-left">
                            <p class="color-f-3 f-s-4">Orlan L J Rocha</p>
                            <div class="b-line"></div>
                            <p class="p f-s-3">Developer Back-End</p>
                        </div>
                    </div>
                </div>
                <div class="p-3">
                    <div class="color-bg-1 grid-3-7 shadow">
                        <div class="p-4 r-circle" style="overflow: hidden;"><img src="/assets/images/user-f-2.png" alt="Laiane"></div>
                        <div class="p-4 p-t-8 txt-left">
                            <p class="color-f-3 f-s-4">Laiane C L Silva</p>
                            <div class="b-line"></div>
                            <p class="p f-s-3">Developer</p>
                        </div>
                    </div>
                </div>
                <div class="p-3">
                    <div class="color-bg-1 grid-3-7 shadow">
                        <div class="p-4 r-circle" style="overflow: hidden;"><img src="/assets/images/user-m-2.png" alt="Bruno"></div>
                        <div class="p-4 p-t-8 txt-left">
                            <p class="color-f-3 f-s-4">Bruno D Rezende</p>
                            <div class="b-line"></div>
                            <p class="p f-s-3">Developer Front-End</p>
                        </div>
                    </div>
                </div>
                <div class="p-3">
                    <div class="color-bg-1 grid-3-7 shadow">
                        <div class="p-4 r-circle" style="overflow: hidden;"><img src="/assets/images/user-f-3.png" alt="Pamela"></div>
                        <div class="p-4 p-t-8 txt-left">
                            <p class="color-f-3 f-s-4">Pamela S F Melo</p>
                            <div class="b-line"></div>
                            <p class="p f-s-3">Developer</p>
                        </div>
                    </div>
                </div>
                <div class="p-3">
                    <div class="color-bg-1 grid-3-7 shadow">
                        <div class="p-4 r-circle" style="overflow: hidden;"><img src="/assets/images/user-m-3.png" alt="Felipe"></div>
                        <div class="p-4 p-t-8 txt-left">
                            <p class="color-f-3 f-s-4">Felipe O Salgado</p>
                            <div class="b-line"></div>
                            <p class="p f-s-3">Developer</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="b-line"></div>
        </div>
    <?php endif; ?>

    <?php if ($on('mostrar_contato')): ?>
        <div class="limite">
            <div class="b-line p-t-8 m-t-8" id="contato">
                <h3 class="h3 color-f-3 f-700 f-s-5 p-b-1 f-w-6"><?= $esc('contato_titulo'); ?></h3>
                <hr class="color-bg-vd" style="max-width: 45px; padding: .1rem;">
            </div>
            <div class="b-line p-l-1 p-r-1">
                <div class="bg-branco m-t-6 m-b-6 p-6 b-radius-3 shadow">
                    <div class="<?= $on('mostrar_form_contato') ? 'grid-5-5' : ''; ?>">
                        <div class="contact-info-list">
                            <div class="contact-info-item">
                                <div class="circule-icon"><?= Icon::svg('pin'); ?></div>
                                <div>
                                    <h4>Localização</h4>
                                    <p><?= $esc('contato_cidade'); ?></p>
                                    <p><?= $esc('contato_pais'); ?></p>
                                </div>
                            </div>
                            <div class="contact-info-item">
                                <div class="circule-icon"><?= Icon::svg('envelope'); ?></div>
                                <div>
                                    <h4>E-mail</h4>
                                    <p><?= $esc('contato_email'); ?></p>
                                </div>
                            </div>
                            <div class="contact-info-item">
                                <div class="circule-icon"><?= Icon::svg('mobile'); ?></div>
                                <div>
                                    <h4>Telefone</h4>
                                    <p><?= $esc('contato_telefone'); ?></p>
                                </div>
                            </div>
                        </div>

                        <?php if ($on('mostrar_form_contato')): ?>
                            <div>
                                <form class="form-contact p-1 txt-left" id="home-contact-form" method="post" action="/contato">
                                    <div class="p-b-3">
                                        <label for="assunto" class="color-f-3 f-s-3 label-contact">Assunto:</label>
                                        <input type="text" name="assunto" id="assunto" class="input-contact" placeholder="Informe seu assunto" required>
                                    </div>
                                    <div class="p-b-3">
                                        <label for="email" class="color-f-3 f-s-3 label-contact">E-mail:</label>
                                        <input type="email" class="input-contact" name="email" id="email" placeholder="Seu E-mail" required>
                                    </div>
                                    <div class="p-b-3">
                                        <label for="mensagem" class="color-f-3 f-s-3 label-contact">Mensagem:</label>
                                        <textarea name="mensagem" id="mensagem" class="textarea-contact" cols="30" rows="6" placeholder="Sua mensagem" required></textarea>
                                    </div>
                                    <div class="txt-center">
                                        <button type="submit" class="btn btn-contact f-1 f-s-3">Enviar Mensagem</button>
                                    </div>
                                    <div class="txt-left p-4">
                                        <span id="resposta" class="color-ft-vd f-w-6"></span>
                                    </div>
                                </form>
                                <script>
                                document.getElementById('home-contact-form')?.addEventListener('submit', async function (e) {
                                    e.preventDefault();
                                    const out = document.getElementById('resposta');
                                    const fd = new FormData(this);
                                    try {
                                        const res = await fetch('/contato', { method: 'POST', body: fd, headers: { 'Accept': 'application/json' } });
                                        const data = await res.json();
                                        out.textContent = data.message || data.erro || 'Mensagem enviada!';
                                        if (res.ok) this.reset();
                                    } catch (_) {
                                        out.textContent = 'Não foi possível enviar a mensagem no momento.';
                                    }
                                });
                                </script>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</main>
<?php endif; ?>
