<?php
use App\Core\Icon;
use App\Models\SiteConfigModel;

$cfg = $siteConfig ?? SiteConfigModel::DEFAULTS;
$esc = static fn(string $k): string => htmlspecialchars((string) ($cfg[$k] ?? ''), ENT_QUOTES, 'UTF-8');
$checked = static fn(string $k): string => SiteConfigModel::isEnabled($cfg, $k) ? 'checked' : '';

$toggles = [
    'mostrar_hero'         => ['Hero Principal', 'Exibe logo, título principal e imagem de destaque no topo'],
    'mostrar_planos_nav'   => ['Botão Planos no Menu', 'Exibe o botão "Veja nossos Planos" na barra superior'],
    'mostrar_oferecemos'   => ['Seção "O que oferecemos?"', 'Exibe o accordion de recursos e imagem lateral'],
    'mostrar_buscamos'     => ['Seção "O que buscamos?"', 'Exibe os 4 cards de diferenciais da plataforma'],
    'mostrar_banner'       => ['Banner Intermediário', 'Exibe a faixa com imagem de fundo e botão de ação'],
    'mostrar_equipe'       => ['Seção "Nossa Equipe"', 'Exibe os cards dos integrantes do projeto'],
    'mostrar_contato'      => ['Seção "Contato"', 'Exibe localização, e-mail e telefone'],
    'mostrar_form_contato' => ['Formulário de Contato', 'Exibe o formulário de envio de mensagem dentro de Contato'],
];

$imagens = [
    'img_logo_ideia'  => 'Logo Principal (Hero)',
    'img_hero'        => 'Ilustração Principal (Hero)',
    'img_skills'      => 'Imagem "O que oferecemos?"',
    'img_banner_bg'   => 'Imagem de Fundo do Banner',
    'img_footer_icon' => 'Ícone do Rodapé',
];
?>

<div class="kanban-header">
    <div>
        <h2 style="margin:0;">Configurações da Página Inicial</h2>
        <p class="gein-muted" style="margin:0.2rem 0 0 0;">Personalize todos os textos, troque imagens e habilite ou desative seções da Home.</p>
    </div>
    <div class="gein-inline">
        <a href="/" target="_blank" class="gein-btn secondary sm"><?= Icon::svg('eye'); ?> Visualizar Home</a>
        <form method="post" action="/configuracoes/restaurar" id="cfg-reset-form" style="margin:0;">
            <button type="button" class="gein-btn danger sm" id="cfg-reset-btn">Restaurar Padrões</button>
        </form>
    </div>
</div>

<form method="post" action="/configuracoes" enctype="multipart/form-data" class="gein-form">
    <!-- 1. Opções de Habilitar / Desativar Seções -->
    <section class="gein-card">
        <h3>Seções e Opções Habilitadas</h3>
        <div class="cfg-toggle-grid">
            <?php foreach ($toggles as $key => [$label, $desc]): ?>
                <label class="cfg-toggle-item" style="margin:0;">
                    <div>
                        <strong style="display:block; font-size:0.9rem; color:#1e293b;"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></strong>
                        <small class="gein-muted" style="font-size:0.78rem;"><?= htmlspecialchars($desc, ENT_QUOTES, 'UTF-8'); ?></small>
                    </div>
                    <span class="gein-switch">
                        <input type="checkbox" name="<?= $key; ?>" value="1" <?= $checked($key); ?>>
                        <span class="gein-switch-slider"></span>
                    </span>
                </label>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- 2. Imagens da Página Inicial -->
    <section class="gein-card">
        <h3>Imagens da Página Inicial (Upload ou URL)</h3>
        <div class="cfg-img-grid">
            <?php foreach ($imagens as $key => $label): ?>
                <div class="cfg-img-card">
                    <strong style="font-size:0.88rem; color:#1e293b;"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></strong>
                    <div class="cfg-img-preview">
                        <img src="<?= $esc($key); ?>" alt="<?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>" id="preview-<?= $key; ?>">
                    </div>
                    <div>
                        <label for="<?= $key; ?>">Caminho / URL da imagem</label>
                        <input type="text" id="<?= $key; ?>" name="<?= $key; ?>" value="<?= $esc($key); ?>">
                    </div>
                    <div>
                        <label for="<?= $key; ?>_file">Ou enviar nova imagem (PNG, JPG, WEBP, SVG)</label>
                        <input type="file" id="<?= $key; ?>_file" name="<?= $key; ?>_file" accept=".png,.jpg,.jpeg,.webp,.gif,.svg" data-preview-target="preview-<?= $key; ?>">
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- 3. Textos do Topo / Hero -->
    <section class="gein-card">
        <h3>Topo e Hero Principal</h3>
        <div class="gein-fields two">
            <div>
                <label for="hero_sigla">Sigla / Destaque Grande</label>
                <input type="text" id="hero_sigla" name="hero_sigla" value="<?= $esc('hero_sigla'); ?>">
            </div>
            <div>
                <label for="hero_titulo">Nome Principal</label>
                <input type="text" id="hero_titulo" name="hero_titulo" value="<?= $esc('hero_titulo'); ?>">
            </div>
            <div>
                <label for="hero_subtitulo">Subtítulo / Slogan</label>
                <input type="text" id="hero_subtitulo" name="hero_subtitulo" value="<?= $esc('hero_subtitulo'); ?>">
            </div>
            <div>
                <label for="nav_planos_texto">Texto do Botão Planos no Menu</label>
                <input type="text" id="nav_planos_texto" name="nav_planos_texto" value="<?= $esc('nav_planos_texto'); ?>">
            </div>
        </div>
    </section>

    <!-- 4. Seção "O que oferecemos?" -->
    <section class="gein-card">
        <h3>Seção "O que oferecemos?"</h3>
        <div class="gein-form">
            <div class="gein-fields two">
                <div>
                    <label for="oferecemos_titulo">Título da Seção</label>
                    <input type="text" id="oferecemos_titulo" name="oferecemos_titulo" value="<?= $esc('oferecemos_titulo'); ?>">
                </div>
                <div>
                    <label for="oferecemos_subtitulo">Descrição introdutória</label>
                    <input type="text" id="oferecemos_subtitulo" name="oferecemos_subtitulo" value="<?= $esc('oferecemos_subtitulo'); ?>">
                </div>
            </div>
            <?php for ($i = 1; $i <= 3; $i++): ?>
                <div class="gein-fields two">
                    <div>
                        <label for="oferecemos_<?= $i; ?>_titulo">Item <?= $i; ?> — Título</label>
                        <input type="text" id="oferecemos_<?= $i; ?>_titulo" name="oferecemos_<?= $i; ?>_titulo" value="<?= $esc("oferecemos_{$i}_titulo"); ?>">
                    </div>
                    <div>
                        <label for="oferecemos_<?= $i; ?>_texto">Item <?= $i; ?> — Texto</label>
                        <input type="text" id="oferecemos_<?= $i; ?>_texto" name="oferecemos_<?= $i; ?>_texto" value="<?= $esc("oferecemos_{$i}_texto"); ?>">
                    </div>
                </div>
            <?php endfor; ?>
        </div>
    </section>

    <!-- 5. Seção "O que buscamos?" -->
    <section class="gein-card">
        <h3>Seção "O que buscamos?"</h3>
        <div class="gein-form">
            <div>
                <label for="buscamos_titulo">Título da Seção</label>
                <input type="text" id="buscamos_titulo" name="buscamos_titulo" value="<?= $esc('buscamos_titulo'); ?>">
            </div>
            <div>
                <label for="buscamos_subtitulo">Descrição introdutória</label>
                <textarea id="buscamos_subtitulo" name="buscamos_subtitulo" rows="2"><?= $esc('buscamos_subtitulo'); ?></textarea>
            </div>
            <?php for ($i = 1; $i <= 4; $i++): ?>
                <div class="gein-fields two">
                    <div>
                        <label for="buscamos_<?= $i; ?>_titulo">Card <?= $i; ?> — Título</label>
                        <input type="text" id="buscamos_<?= $i; ?>_titulo" name="buscamos_<?= $i; ?>_titulo" value="<?= $esc("buscamos_{$i}_titulo"); ?>">
                    </div>
                    <div>
                        <label for="buscamos_<?= $i; ?>_texto">Card <?= $i; ?> — Texto</label>
                        <input type="text" id="buscamos_<?= $i; ?>_texto" name="buscamos_<?= $i; ?>_texto" value="<?= $esc("buscamos_{$i}_texto"); ?>">
                    </div>
                </div>
            <?php endfor; ?>
        </div>
    </section>

    <!-- 6. Banner, Equipe, Contato e Rodapé -->
    <section class="gein-card">
        <h3>Banner, Equipe, Contato e Rodapé</h3>
        <div class="gein-form">
            <div class="gein-fields two">
                <div>
                    <label for="banner_cta_texto">Texto do Botão no Banner</label>
                    <input type="text" id="banner_cta_texto" name="banner_cta_texto" value="<?= $esc('banner_cta_texto'); ?>">
                </div>
                <div>
                    <label for="banner_cta_link">Link do Botão no Banner</label>
                    <input type="text" id="banner_cta_link" name="banner_cta_link" value="<?= $esc('banner_cta_link'); ?>">
                </div>
                <div>
                    <label for="equipe_titulo">Título da Equipe</label>
                    <input type="text" id="equipe_titulo" name="equipe_titulo" value="<?= $esc('equipe_titulo'); ?>">
                </div>
                <div>
                    <label for="equipe_subtitulo">Subtítulo da Equipe</label>
                    <input type="text" id="equipe_subtitulo" name="equipe_subtitulo" value="<?= $esc('equipe_subtitulo'); ?>">
                </div>
                <div>
                    <label for="contato_titulo">Título do Contato</label>
                    <input type="text" id="contato_titulo" name="contato_titulo" value="<?= $esc('contato_titulo'); ?>">
                </div>
                <div>
                    <label for="contato_cidade">Cidade / Estado</label>
                    <input type="text" id="contato_cidade" name="contato_cidade" value="<?= $esc('contato_cidade'); ?>">
                </div>
                <div>
                    <label for="contato_pais">País</label>
                    <input type="text" id="contato_pais" name="contato_pais" value="<?= $esc('contato_pais'); ?>">
                </div>
                <div>
                    <label for="contato_email">E-mail de Contato</label>
                    <input type="email" id="contato_email" name="contato_email" value="<?= $esc('contato_email'); ?>">
                </div>
                <div>
                    <label for="contato_telefone">Telefone de Contato</label>
                    <input type="text" id="contato_telefone" name="contato_telefone" value="<?= $esc('contato_telefone'); ?>">
                </div>
                <div>
                    <label for="footer_texto">Texto do Rodapé</label>
                    <input type="text" id="footer_texto" name="footer_texto" value="<?= $esc('footer_texto'); ?>">
                </div>
            </div>
        </div>
    </section>

    <div style="display:flex; justify-content:flex-end; gap:0.75rem;">
        <button type="submit" class="gein-btn" style="padding: 0.75rem 1.75rem; font-size: 0.96rem;">
            Salvar Configurações da Página Inicial
        </button>
    </div>
</form>

<script>
(() => {
    // Preview instantâneo ao selecionar nova imagem
    document.querySelectorAll('input[type="file"][data-preview-target]').forEach((input) => {
        input.addEventListener('change', () => {
            const file = input.files?.[0];
            const img = document.getElementById(input.dataset.previewTarget);
            if (file && img) {
                img.src = URL.createObjectURL(file);
            }
        });
    });

    // Confirmação via Modal Interativo ao restaurar padrões
    document.getElementById('cfg-reset-btn')?.addEventListener('click', async () => {
        const ok = await window.GeinModal.confirm(
            'Restaurar padrões originais?',
            'Todos os textos, imagens personalizadas e opções da Página Inicial voltarão ao padrão original do GEIN.',
            'Restaurar agora',
            true
        );
        if (ok) {
            document.getElementById('cfg-reset-form')?.submit();
        }
    });
})();
</script>
