<?php
use App\Core\Icon;

$c = $cfg ?? [];
$escopoAtual = (string) ($escopo ?? 'loja');
$isSuper = !empty($isSuperAdmin);
$temApiKey = !empty($c['evolution_apikey']);
$temSmtpPass = !empty($c['smtp_senha']);
?>

<section class="gein-card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
    <div>
        <h2 style="margin-bottom:0.25rem;">Integrações — E-mail SMTP &amp; WhatsApp Evolution API</h2>
        <p class="gein-muted" style="margin:0;">
            Automatize notificações de status de pedidos, entregas e interação direta com clientes.
            <br>Pix no PDV · Mercado Pago
            <?php if (\App\Services\MercadoPagoService::habilitado()): ?>
                <span class="gein-badge info">Credencial configurada</span>
            <?php else: ?>
                <span class="gein-badge warning">Desativado</span>
                Configure cURL e GEIN_MP_ACCESS_TOKEN no servidor.
            <?php endif ?>
            <br>Os avisos de preparo e Pix confirmado seguem a automação de atualização de status.
            <?php if ($escopoAtual === 'plataforma'): ?>
                <span class="gein-badge info" style="margin-left:0.35rem;">Escopo: Plataforma (Padrão Global)</span>
            <?php else: ?>
                <span class="gein-badge success" style="margin-left:0.35rem;">Escopo: Configuração Individual da Loja</span>
            <?php endif; ?>
        </p>
    </div>
    <div class="gein-inline" style="flex-wrap:wrap;">
        <?php if ($isSuper): ?>
            <a href="/integracoes?escopo=plataforma" class="gein-btn sm <?= $escopoAtual === 'plataforma' ? '' : 'secondary'; ?>">Plataforma (Global)</a>
            <a href="/integracoes?escopo=loja" class="gein-btn sm <?= $escopoAtual === 'loja' ? '' : 'secondary'; ?>">Loja (Individual)</a>
        <?php endif; ?>
        <button type="button" class="gein-btn sm secondary" id="btn-disparo-manual">
            <?= Icon::svg('chat'); ?> Enviar Mensagem / Teste
        </button>
    </div>
</section>

<div class="gein-tabs" role="tablist">
    <button type="button" class="gein-tab-btn active" role="tab" data-tab-target="int-tab-wa">
        <?= Icon::svg('mobile'); ?> WhatsApp (Evolution API)
        <span class="gein-tab-count"><?= !empty($c['whatsapp_ativo']) ? 'Ativo' : 'Off'; ?></span>
    </button>
    <button type="button" class="gein-tab-btn" role="tab" data-tab-target="int-tab-email">
        <?= Icon::svg('envelope'); ?> E-mail (SMTP)
        <span class="gein-tab-count"><?= !empty($c['email_ativo']) ? 'Ativo' : 'Off'; ?></span>
    </button>
    <button type="button" class="gein-tab-btn" role="tab" data-tab-target="int-tab-auto">
        <?= Icon::svg('settings'); ?> Automações &amp; Templates
    </button>
    <button type="button" class="gein-tab-btn" role="tab" data-tab-target="int-tab-hist">
        <?= Icon::svg('list'); ?> Histórico de Disparos
        <span class="gein-tab-count"><?= count($disparos ?? []); ?></span>
    </button>
</div>

<form method="post" action="/integracoes" class="gein-form" id="form-integracoes">
    <input type="hidden" name="escopo" value="<?= htmlspecialchars($escopoAtual, ENT_QUOTES, 'UTF-8'); ?>">

    <?php if ($escopoAtual === 'loja'): ?>
        <section class="gein-card" style="padding:0.9rem 1.15rem;">
            <label class="cfg-toggle-item" style="margin:0; border:none; background:transparent; padding:0;">
                <div>
                    <strong style="display:block; font-size:0.92rem;">Usar configuração individual desta loja</strong>
                    <small class="gein-muted">Quando desativado, sua loja herda automaticamente o SMTP e Evolution API configurados pelo Super Admin da plataforma.</small>
                </div>
                <span class="gein-switch">
                    <input type="checkbox" name="usar_config_propria" value="1" <?= !empty($c['usar_config_propria']) ? 'checked' : ''; ?>>
                    <span class="gein-switch-slider"></span>
                </span>
            </label>
        </section>
    <?php endif; ?>

    <!-- Aba 1: WhatsApp Evolution API -->
    <section class="gein-card gein-tab-panel active" id="int-tab-wa">
        <div class="gein-inline" style="justify-content:space-between; flex-wrap:wrap; gap:0.75rem; margin-bottom:1rem;">
            <h3 style="margin:0;">WhatsApp — Evolution API (v1 / v2)</h3>
            <button type="submit" formaction="/integracoes/testar-evolution" class="gein-btn sm secondary">
                <?= Icon::svg('check-square'); ?> Testar Conexão da Instância
            </button>
        </div>

        <label class="cfg-toggle-item" style="margin-bottom:1rem;">
            <div>
                <strong style="display:block; font-size:0.9rem;">Ativar envio automático por WhatsApp</strong>
                <small class="gein-muted">Envia atualizações de pedidos e mensagens diretas via Evolution API</small>
            </div>
            <span class="gein-switch">
                <input type="checkbox" name="whatsapp_ativo" value="1" <?= !empty($c['whatsapp_ativo']) ? 'checked' : ''; ?>>
                <span class="gein-switch-slider"></span>
            </span>
        </label>

        <div class="gein-fields three">
            <div>
                <label for="evolution_url">URL do Servidor Evolution API</label>
                <input type="url" id="evolution_url" name="evolution_url" value="<?= htmlspecialchars((string) ($c['evolution_url'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="https://api.seudominio.com.br">
            </div>
            <div>
                <label for="evolution_instance">Nome da Instância</label>
                <input type="text" id="evolution_instance" name="evolution_instance" value="<?= htmlspecialchars((string) ($c['evolution_instance'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="Ex: minha-loja-wa">
            </div>
            <div>
                <label for="evolution_apikey">API Key <?= $temApiKey ? '(salva — deixe vazio para manter)' : ''; ?></label>
                <input type="password" id="evolution_apikey" name="evolution_apikey" placeholder="<?= $temApiKey ? '••••••••••••••••' : 'Cole sua apikey da Evolution'; ?>" autocomplete="new-password">
            </div>
        </div>

        <div style="margin-top:1rem;">
            <button type="submit" class="gein-btn">Salvar Configurações</button>
        </div>
    </section>

    <!-- Aba 2: E-mail SMTP -->
    <section class="gein-card gein-tab-panel" id="int-tab-email">
        <h3 style="margin-top:0;">E-mail Transacional (SMTP Nativo)</h3>

        <label class="cfg-toggle-item" style="margin-bottom:1rem;">
            <div>
                <strong style="display:block; font-size:0.9rem;">Ativar envio automático por E-mail</strong>
                <small class="gein-muted">Envia confirmações de pedido, status e comunicados ao e-mail do cliente</small>
            </div>
            <span class="gein-switch">
                <input type="checkbox" name="email_ativo" value="1" <?= !empty($c['email_ativo']) ? 'checked' : ''; ?>>
                <span class="gein-switch-slider"></span>
            </span>
        </label>

        <div class="gein-fields three">
            <div>
                <label for="smtp_host">Servidor SMTP (Host)</label>
                <input type="text" id="smtp_host" name="smtp_host" value="<?= htmlspecialchars((string) ($c['smtp_host'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="smtp.gmail.com ou smtp.hostinger.com">
            </div>
            <div>
                <label for="smtp_port">Porta</label>
                <input type="number" id="smtp_port" name="smtp_port" value="<?= (int) ($c['smtp_port'] ?? 587); ?>" min="1" max="65535">
            </div>
            <div>
                <label for="smtp_seguranca">Criptografia</label>
                <select id="smtp_seguranca" name="smtp_seguranca">
                    <option value="tls" <?= ($c['smtp_seguranca'] ?? 'tls') === 'tls' ? 'selected' : ''; ?>>STARTTLS (Porta 587)</option>
                    <option value="ssl" <?= ($c['smtp_seguranca'] ?? '') === 'ssl' ? 'selected' : ''; ?>>SSL/TLS (Porta 465)</option>
                    <option value="none" <?= ($c['smtp_seguranca'] ?? '') === 'none' ? 'selected' : ''; ?>>Nenhuma (Porta 25)</option>
                </select>
            </div>
        </div>

        <div class="gein-fields two" style="margin-top:0.85rem;">
            <div>
                <label for="smtp_usuario">Usuário SMTP</label>
                <input type="text" id="smtp_usuario" name="smtp_usuario" value="<?= htmlspecialchars((string) ($c['smtp_usuario'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="contato@sualoja.com.br">
            </div>
            <div>
                <label for="smtp_senha">Senha / App Password <?= $temSmtpPass ? '(salva — deixe vazio para manter)' : ''; ?></label>
                <input type="password" id="smtp_senha" name="smtp_senha" placeholder="<?= $temSmtpPass ? '••••••••••••••••' : 'Senha SMTP'; ?>" autocomplete="new-password">
            </div>
        </div>

        <div class="gein-fields two" style="margin-top:0.85rem;">
            <div>
                <label for="smtp_remetente_email">E-mail do Remetente</label>
                <input type="email" id="smtp_remetente_email" name="smtp_remetente_email" value="<?= htmlspecialchars((string) ($c['smtp_remetente_email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="pedidos@sualoja.com.br">
            </div>
            <div>
                <label for="smtp_remetente_nome">Nome do Remetente</label>
                <input type="text" id="smtp_remetente_nome" name="smtp_remetente_nome" value="<?= htmlspecialchars((string) ($c['smtp_remetente_nome'] ?? 'Gestão Inteligente'), ENT_QUOTES, 'UTF-8'); ?>">
            </div>
        </div>

        <div style="margin-top:1rem;">
            <button type="submit" class="gein-btn">Salvar Configurações</button>
        </div>
    </section>

    <!-- Aba 3: Automações & Templates -->
    <section class="gein-card gein-tab-panel" id="int-tab-auto">
        <h3 style="margin-top:0;">Gatilhos Automáticos</h3>
        <div class="cfg-toggle-grid" style="margin-bottom:1.25rem;">
            <label class="cfg-toggle-item" style="margin:0;">
                <div><strong style="font-size:0.86rem;">Novo Pedido (POS / Cardápio)</strong></div>
                <span class="gein-switch"><input type="checkbox" name="auto_novo_pedido" value="1" <?= !empty($c['auto_novo_pedido']) ? 'checked' : ''; ?>><span class="gein-switch-slider"></span></span>
            </label>
            <label class="cfg-toggle-item" style="margin:0;">
                <div><strong style="font-size:0.86rem;">Alteração de Status do Pedido</strong></div>
                <span class="gein-switch"><input type="checkbox" name="auto_status_pedido" value="1" <?= !empty($c['auto_status_pedido']) ? 'checked' : ''; ?>><span class="gein-switch-slider"></span></span>
            </label>
            <label class="cfg-toggle-item" style="margin:0;">
                <div><strong style="font-size:0.86rem;">Delivery em Rota / Motoboy</strong></div>
                <span class="gein-switch"><input type="checkbox" name="auto_delivery_motoboy" value="1" <?= !empty($c['auto_delivery_motoboy']) ? 'checked' : ''; ?>><span class="gein-switch-slider"></span></span>
            </label>
            <label class="cfg-toggle-item" style="margin:0;">
                <div><strong style="font-size:0.86rem;">Pedido Pronto na Cozinha (KDS)</strong></div>
                <span class="gein-switch"><input type="checkbox" name="auto_kds_pronto" value="1" <?= !empty($c['auto_kds_pronto']) ? 'checked' : ''; ?>><span class="gein-switch-slider"></span></span>
            </label>
            <label class="cfg-toggle-item" style="margin:0;">
                <div><strong style="font-size:0.86rem;">Alerta de Estoque Baixo</strong></div>
                <span class="gein-switch"><input type="checkbox" name="auto_estoque_baixo" value="1" <?= !empty($c['auto_estoque_baixo']) ? 'checked' : ''; ?>><span class="gein-switch-slider"></span></span>
            </label>
        </div>

        <div class="gein-hint" style="margin-bottom:1rem;">
            <strong>Variáveis disponíveis nos templates:</strong>
            <code>{cliente}</code> <code>{numero_pedido}</code> <code>{status}</code> <code>{total}</code> <code>{loja}</code> <code>{endereco}</code> <code>{motoboy}</code> <code>{link_acompanhamento}</code>
        </div>

        <div class="gein-fields two">
            <div>
                <label for="tpl_novo_pedido">Mensagem — Novo Pedido</label>
                <textarea id="tpl_novo_pedido" name="tpl_novo_pedido" rows="3"><?= htmlspecialchars((string) ($c['tpl_novo_pedido'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
            </div>
            <div>
                <label for="tpl_status_pedido">Mensagem — Atualização de Status</label>
                <textarea id="tpl_status_pedido" name="tpl_status_pedido" rows="3"><?= htmlspecialchars((string) ($c['tpl_status_pedido'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
            </div>
            <div>
                <label for="tpl_delivery_rota">Mensagem — Delivery Saiu para Entrega</label>
                <textarea id="tpl_delivery_rota" name="tpl_delivery_rota" rows="3"><?= htmlspecialchars((string) ($c['tpl_delivery_rota'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
            </div>
            <div>
                <label for="tpl_pedido_pronto">Mensagem — Pedido Pronto (KDS)</label>
                <textarea id="tpl_pedido_pronto" name="tpl_pedido_pronto" rows="3"><?= htmlspecialchars((string) ($c['tpl_pedido_pronto'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
            </div>
        </div>

        <div style="margin-top:1rem;">
            <button type="submit" class="gein-btn">Salvar Automações e Templates</button>
        </div>
    </section>
</form>

<!-- Aba 4: Histórico de Disparos -->
<section class="gein-card gein-tab-panel" id="int-tab-hist">
    <h3 style="margin-top:0;">Histórico de Disparos (WhatsApp &amp; E-mail)</h3>
    <?php if (empty($disparos)): ?>
        <p class="gein-muted">Nenhum disparo registrado ainda.</p>
    <?php else: ?>
        <div class="gein-table-wrap">
            <table class="gein-table">
                <thead>
                    <tr>
                        <th>Canal</th>
                        <th>Evento</th>
                        <th>Destinatário</th>
                        <th>Mensagem</th>
                        <th>Status</th>
                        <th>Data</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($disparos as $d): ?>
                    <tr>
                        <td>
                            <span class="gein-badge <?= $d['canal'] === 'whatsapp' ? 'success' : 'info'; ?>">
                                <?= strtoupper((string) $d['canal']); ?>
                            </span>
                            <br><small class="gein-muted"><?= htmlspecialchars((string) $d['escopo'], ENT_QUOTES, 'UTF-8'); ?></small>
                        </td>
                        <td><code><?= htmlspecialchars((string) $d['evento'], ENT_QUOTES, 'UTF-8'); ?></code></td>
                        <td><?= htmlspecialchars((string) $d['destinatario'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td style="max-width:300px;">
                            <small><?= htmlspecialchars(mb_substr((string) $d['conteudo'], 0, 140), ENT_QUOTES, 'UTF-8'); ?></small>
                            <?php if (!empty($d['resposta_api'])): ?>
                                <br><small class="gein-muted"><?= htmlspecialchars(mb_substr((string) $d['resposta_api'], 0, 110), ENT_QUOTES, 'UTF-8'); ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="gein-badge <?= $d['status'] === 'enviado' ? 'success' : ($d['status'] === 'erro' ? 'danger' : 'warning'); ?>">
                                <?= htmlspecialchars((string) $d['status'], ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </td>
                        <td><small><?= htmlspecialchars((string) $d['created_at'], ENT_QUOTES, 'UTF-8'); ?></small></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<script>
(() => {
    const escopo = <?= json_encode($escopoAtual); ?>;
    document.getElementById('btn-disparo-manual')?.addEventListener('click', () => {
        window.GeinSideModal.open({
            title: 'Enviar Mensagem ao Cliente / Teste',
            subtitle: `Usando configuração: ${escopo === 'plataforma' ? 'Plataforma (Global)' : 'Loja (Individual)'}`,
            html: `
                <form method="post" action="/integracoes/enviar-teste" class="gein-form-stack">
                    <input type="hidden" name="escopo" value="${escopo}">
                    <div>
                        <label for="dm-canal">Canal de Envio *</label>
                        <select id="dm-canal" name="canal" required>
                            <option value="whatsapp">WhatsApp (Evolution API)</option>
                            <option value="email">E-mail (SMTP)</option>
                        </select>
                    </div>
                    <div>
                        <label for="dm-dest">Destinatário (WhatsApp com DDD ou E-mail) *</label>
                        <input id="dm-dest" type="text" name="destinatario" required placeholder="Ex: 11999998888 ou cliente@email.com">
                    </div>
                    <div>
                        <label for="dm-assunto">Assunto (para E-mail)</label>
                        <input id="dm-assunto" type="text" name="assunto" value="Atualização da Loja — Gestão Inteligente">
                    </div>
                    <div>
                        <label for="dm-msg">Mensagem *</label>
                        <textarea id="dm-msg" name="mensagem" rows="5" required placeholder="Digite a mensagem para o cliente..."></textarea>
                    </div>
                    <div class="gein-inline" style="justify-content:flex-end; margin-top:0.5rem;">
                        <button type="button" class="gein-btn secondary" onclick="window.GeinSideModal.close()">Cancelar</button>
                        <button type="submit" class="gein-btn">Disparar Agora</button>
                    </div>
                </form>
            `
        });
    });
})();
</script>
