<?php
$diag = $diagnostico ?? ['ok' => false, 'checks' => []];
$db = $dbConfig ?? [];
$migInfo = $migracoesInfo ?? ['migracoes' => [], 'total_tabelas' => 0];
$val = $validacao ?? ['ok' => false, 'itens' => [], 'locked' => false];
$isLocked = !empty($locked);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Auto-Instalador &amp; Manutenção — GEIN Gestão Inteligente</title>
    <link rel="shortcut icon" href="/assets/images/logo-icone.png" type="image/x-icon">
    <link rel="stylesheet" href="/assets/css/estilo.css">
    <script>if(localStorage.getItem('gein_theme')==='dark')document.documentElement.setAttribute('data-theme','dark');</script>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            background: var(--gein-bg);
            color: var(--gein-text);
            display: flex;
            flex-direction: column;
        }
        .inst-top {
            background: linear-gradient(135deg, #1f8f7b 0%, #3dbfa7 100%);
            color: #fff;
            padding: 1rem 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
            box-shadow: 0 6px 22px rgba(15, 23, 42, 0.14);
        }
        .inst-brand {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .inst-brand img {
            height: 40px;
            background: #fff;
            padding: 4px 8px;
            border-radius: 10px;
        }
        .inst-progress {
            height: 4px;
            background: rgba(148, 163, 184, 0.25);
            width: 100%;
        }
        .inst-progress-fill {
            height: 100%;
            width: 14.3%;
            background: linear-gradient(90deg, #1f8f7b, #3dbfa7);
            transition: width 0.35s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .inst-shell {
            width: 100%;
            flex: 1;
            display: grid;
            grid-template-columns: 270px minmax(0, 1fr);
            gap: 1.25rem;
            padding: 1.25rem 1.5rem 2rem;
            align-items: start;
        }
        @media (max-width: 920px) {
            .inst-shell { grid-template-columns: 1fr; padding: 1rem; }
        }
        .inst-nav {
            background: var(--gein-surface);
            border: 1px solid var(--gein-border);
            border-radius: 16px;
            padding: 0.85rem;
            box-shadow: var(--gein-shadow);
            position: sticky;
            top: 1rem;
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
        }
        .inst-step-btn {
            width: 100%;
            border: 1px solid transparent;
            background: transparent;
            color: var(--gein-text);
            border-radius: 11px;
            padding: 0.68rem 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.65rem;
            text-align: left;
            cursor: pointer;
            font-size: 0.86rem;
            font-weight: 600;
            transition: all 0.18s ease;
        }
        .inst-step-btn:hover {
            background: rgba(61, 191, 167, 0.1);
        }
        .inst-step-btn.active {
            background: rgba(61, 191, 167, 0.16);
            border-color: rgba(61, 191, 167, 0.45);
            color: var(--gein-green-active);
            font-weight: 800;
        }
        html[data-theme="dark"] .inst-step-btn.active { color: #5eead4; }
        .inst-step-num {
            width: 26px;
            height: 26px;
            border-radius: 50%;
            background: rgba(148, 163, 184, 0.2);
            color: var(--gein-muted);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.76rem;
            font-weight: 800;
            flex-shrink: 0;
        }
        .inst-step-btn.active .inst-step-num,
        .inst-step-btn.done .inst-step-num {
            background: var(--gein-green);
            color: #fff;
        }
        .inst-content {
            background: var(--gein-surface);
            border: 1px solid var(--gein-border);
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: var(--gein-shadow);
            min-height: 480px;
        }
        .inst-pane { display: none; animation: instFade 0.28s ease; }
        .inst-pane.active { display: block; }
        @keyframes instFade {
            from { opacity: 0; transform: translateY(8px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .inst-check-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 0.65rem;
            margin: 1rem 0;
        }
        .inst-check-item {
            padding: 0.72rem 0.9rem;
            border-radius: 12px;
            border: 1px solid var(--gein-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.6rem;
            font-size: 0.86rem;
        }
        .inst-log {
            margin-top: 0.85rem;
            padding: 0.85rem 1rem;
            border-radius: 12px;
            background: #0f172a;
            color: #e2e8f0;
            font-family: Consolas, Monaco, monospace;
            font-size: 0.8rem;
            max-height: 240px;
            overflow-y: auto;
            white-space: pre-wrap;
            display: none;
        }
        .inst-log.show { display: block; }
        .inst-footer-nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 0.75rem;
            margin-top: 1.5rem;
            padding-top: 1rem;
            border-top: 1px solid var(--gein-border);
        }
        .inst-dropzone {
            border: 2px dashed rgba(61, 191, 167, 0.5);
            border-radius: 14px;
            padding: 1.25rem;
            background: rgba(61, 191, 167, 0.05);
            display: flex;
            flex-direction: column;
            gap: 0.65rem;
        }
        .inst-csv-preview {
            margin-top: 0.75rem;
            overflow-x: auto;
            display: none;
        }
    </style>
</head>
<body>
    <header class="inst-top">
        <div class="inst-brand">
            <img src="/assets/images/logo-nav.png" alt="GEIN">
            <div>
                <strong style="font-size:1.1rem; display:block;">Auto-Instalador &amp; Central de Manutenção GEIN</strong>
                <small style="opacity:0.92; font-size:0.8rem;">Configuração guiada passo a passo • Banco, Migrações, Backup/Restore e Importação CSV</small>
            </div>
        </div>
        <div style="display:flex; align-items:center; gap:0.55rem; flex-wrap:wrap;">
            <span class="gein-badge <?= $isLocked ? 'success' : 'warning'; ?>" id="inst-lock-badge" style="background:rgba(255,255,255,0.2); color:#fff; border:1px solid rgba(255,255,255,0.4);">
                <?= $isLocked ? '🔒 Travado (Super Admin)' : '🔓 Instalador Aberto'; ?>
            </span>
            <button type="button" class="gein-btn sm theme-toggle-btn" style="background:rgba(255,255,255,0.18); border-color:rgba(255,255,255,0.4); color:#fff;">🌗 Tema</button>
            <a href="/dashboard" class="gein-btn sm" style="background:#fff; color:#1f8f7b; border-color:#fff;">Ir para o Painel →</a>
        </div>
    </header>
    <div class="inst-progress"><div class="inst-progress-fill" id="inst-progress-fill"></div></div>

    <div class="inst-shell">
        <aside class="inst-nav" aria-label="Etapas da Instalação">
            <button type="button" class="inst-step-btn active" data-step="1"><span class="inst-step-num">1</span><span>Diagnóstico do Ambiente</span></button>
            <button type="button" class="inst-step-btn" data-step="2"><span class="inst-step-num">2</span><span>Banco de Dados</span></button>
            <button type="button" class="inst-step-btn" data-step="3"><span class="inst-step-num">3</span><span>Migrações SQL</span></button>
            <button type="button" class="inst-step-btn" data-step="4"><span class="inst-step-num">4</span><span>Admin &amp; Empresa</span></button>
            <button type="button" class="inst-step-btn" data-step="5"><span class="inst-step-num">5</span><span>Backup &amp; Restore</span></button>
            <button type="button" class="inst-step-btn" data-step="6"><span class="inst-step-num">6</span><span>Importar Planilha (CSV)</span></button>
            <button type="button" class="inst-step-btn" data-step="7"><span class="inst-step-num">7</span><span>Validação Final</span></button>
        </aside>

        <main class="inst-content">
            <!-- ETAPA 1: DIAGNÓSTICO -->
            <section class="inst-pane active" data-pane="1">
                <h2 style="margin:0 0 0.25rem;">1. Diagnóstico do Ambiente</h2>
                <p class="gein-muted" style="margin:0 0 0.85rem; font-size:0.88rem;">
                    Verificando versão do PHP, extensões necessárias e permissões de escrita nas pastas do sistema.
                </p>

                <div class="inst-check-list">
                    <?php foreach (($diag['checks'] ?? []) as $chk): ?>
                        <div class="inst-check-item">
                            <div>
                                <strong style="display:block;"><?= htmlspecialchars((string) $chk['nome'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                <small class="gein-muted"><?= htmlspecialchars((string) $chk['atual'], ENT_QUOTES, 'UTF-8'); ?></small>
                            </div>
                            <span class="gein-badge <?= !empty($chk['ok']) ? 'success' : (!empty($chk['critico']) ? 'danger' : 'warning'); ?>">
                                <?= !empty($chk['ok']) ? '✓ OK' : (!empty($chk['critico']) ? '✕ Obrigatório' : '⚠ Opcional'); ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="gein-hint">
                    <strong>Ambiente detectado:</strong> PHP <?= htmlspecialchars(PHP_VERSION, ENT_QUOTES, 'UTF-8'); ?> • SO: <?= htmlspecialchars(PHP_OS_FAMILY, ENT_QUOTES, 'UTF-8'); ?> • <?= !empty($diag['ok']) ? 'Tudo pronto para prosseguir!' : 'Corrija os itens obrigatórios em vermelho antes de continuar.'; ?>
                </div>

                <div class="inst-footer-nav">
                    <span></span>
                    <button type="button" class="gein-btn" data-next="2">Próximo: Banco de Dados →</button>
                </div>
            </section>

            <!-- ETAPA 2: BANCO DE DADOS -->
            <section class="inst-pane" data-pane="2">
                <h2 style="margin:0 0 0.25rem;">2. Configuração do Banco de Dados (MySQL / MariaDB)</h2>
                <p class="gein-muted" style="margin:0 0 1rem; font-size:0.88rem;">
                    Teste a conexão, crie o banco automaticamente se não existir e salve as credenciais em <code>app/Config/db.local.php</code>.
                </p>

                <form id="inst-db-form" class="gein-form">
                    <div class="gein-fields three">
                        <div>
                            <label for="db_host">Host *</label>
                            <input type="text" id="db_host" name="host" value="<?= htmlspecialchars((string) ($db['host'] ?? '127.0.0.1'), ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                        <div>
                            <label for="db_port">Porta *</label>
                            <input type="text" id="db_port" name="port" value="<?= htmlspecialchars((string) ($db['port'] ?? '3306'), ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                        <div>
                            <label for="db_name">Nome do Banco *</label>
                            <input type="text" id="db_name" name="database" value="<?= htmlspecialchars((string) ($db['database'] ?? 'gestao_inteligente'), ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                    </div>
                    <div class="gein-fields two">
                        <div>
                            <label for="db_user">Usuário *</label>
                            <input type="text" id="db_user" name="username" value="<?= htmlspecialchars((string) ($db['username'] ?? 'root'), ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                        <div>
                            <label for="db_pass">Senha</label>
                            <input type="password" id="db_pass" name="password" value="<?= htmlspecialchars((string) ($db['password'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="(vazio se XAMPP local)">
                        </div>
                    </div>
                    <div class="gein-inline" style="gap:0.6rem; flex-wrap:wrap;">
                        <button type="button" class="gein-btn secondary" id="btn-test-db">🔌 Testar Conexão</button>
                        <button type="submit" class="gein-btn" id="btn-save-db">💾 Criar Banco &amp; Salvar Configuração</button>
                    </div>
                </form>

                <div class="inst-log" id="log-db"></div>

                <div class="inst-footer-nav">
                    <button type="button" class="gein-btn secondary" data-next="1">← Voltar</button>
                    <button type="button" class="gein-btn" data-next="3">Próximo: Migrações SQL →</button>
                </div>
            </section>

            <!-- ETAPA 3: MIGRAÇÕES SQL -->
            <section class="inst-pane" data-pane="3">
                <h2 style="margin:0 0 0.25rem;">3. Migrações do Banco de Dados</h2>
                <p class="gein-muted" style="margin:0 0 1rem; font-size:0.88rem;">
                    Encontramos <strong><?= count($migInfo['migracoes'] ?? []); ?></strong> arquivo(s) em <code>database/migrations/</code> e atualmente existem <strong id="inst-tables-count"><?= (int) ($migInfo['total_tabelas'] ?? 0); ?></strong> tabela(s) no banco. A execução é segura e idempotente (não apaga dados existentes).
                </p>

                <div class="gein-inline" style="gap:0.65rem; margin-bottom:1rem; flex-wrap:wrap;">
                    <button type="button" class="gein-btn" id="btn-run-migrations">⚡ Executar Todas as Migrações</button>
                </div>

                <div class="gein-table-wrap" style="max-height:260px; overflow-y:auto;">
                    <table class="gein-table">
                        <thead>
                            <tr><th>Arquivo de Migração</th><th>Tamanho</th><th style="text-align:right;">Ação</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach (($migInfo['migracoes'] ?? []) as $m): ?>
                                <tr>
                                    <td><code><?= htmlspecialchars((string) $m['arquivo'], ENT_QUOTES, 'UTF-8'); ?></code></td>
                                    <td><?= htmlspecialchars((string) $m['tamanho_kb'], ENT_QUOTES, 'UTF-8'); ?> KB</td>
                                    <td style="text-align:right;">
                                        <button type="button" class="gein-btn sm secondary btn-run-one-mig" data-file="<?= htmlspecialchars((string) $m['arquivo'], ENT_QUOTES, 'UTF-8'); ?>">Executar</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="inst-log" id="log-mig"></div>

                <div class="inst-footer-nav">
                    <button type="button" class="gein-btn secondary" data-next="2">← Voltar</button>
                    <button type="button" class="gein-btn" data-next="4">Próximo: Admin &amp; Empresa →</button>
                </div>
            </section>

            <!-- ETAPA 4: ADMIN & EMPRESA -->
            <section class="inst-pane" data-pane="4">
                <h2 style="margin:0 0 0.25rem;">4. Conta Super Admin &amp; Dados da Loja</h2>
                <p class="gein-muted" style="margin:0 0 1rem; font-size:0.88rem;">
                    Configure o usuário administrador principal e as informações básicas do estabelecimento.
                </p>

                <form id="inst-admin-form" class="gein-form">
                    <h4 style="margin:0;">Administrador (Super Admin)</h4>
                    <div class="gein-fields two">
                        <div>
                            <label for="admin_nome">Nome Completo *</label>
                            <input type="text" id="admin_nome" name="admin_nome" value="<?= htmlspecialchars((string) ($adminAtual['nome'] ?? 'Administrador'), ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                        <div>
                            <label for="admin_email">E-mail de Acesso *</label>
                            <input type="email" id="admin_email" name="admin_email" value="<?= htmlspecialchars((string) ($adminAtual['email'] ?? 'admin@gein.com.br'), ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                    </div>
                    <div class="gein-fields two">
                        <div>
                            <label for="admin_cpf">CPF</label>
                            <input type="text" id="admin_cpf" name="admin_cpf" value="<?= htmlspecialchars((string) ($adminAtual['cpf'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="000.000.000-00">
                        </div>
                        <div>
                            <label for="admin_senha">Senha (deixe em branco para manter a atual)</label>
                            <input type="password" id="admin_senha" name="admin_senha" placeholder="Mínimo 6 caracteres">
                        </div>
                    </div>

                    <hr style="border:none; border-top:1px solid var(--gein-border); margin:0.5rem 0;">
                    <h4 style="margin:0;">Empresa / Loja Principal</h4>
                    <div class="gein-fields two">
                        <div>
                            <label for="loja_nome">Nome Fantasia / Loja</label>
                            <input type="text" id="loja_nome" name="loja_nome" value="<?= htmlspecialchars((string) ($empresaAtual['nome_fantasia'] ?? $empresaAtual['razao_social'] ?? 'Loja GEIN'), ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div>
                            <label for="loja_documento">CPF ou CNPJ</label>
                            <input type="text" id="loja_documento" name="documento" value="<?= htmlspecialchars((string) ($empresaAtual['documento'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="00.000.000/0001-00">
                        </div>
                    </div>
                    <div class="gein-fields three">
                        <div>
                            <label for="loja_telefone">WhatsApp / Telefone</label>
                            <input type="tel" id="loja_telefone" name="loja_telefone" value="<?= htmlspecialchars((string) ($empresaAtual['telefone'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="(11) 99999-9999">
                        </div>
                        <div>
                            <label for="loja_pix">Chave PIX Online</label>
                            <input type="text" id="loja_pix" name="loja_pix" value="<?= htmlspecialchars((string) ($empresaAtual['pix_chave_online'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="Chave PIX">
                        </div>
                        <div>
                            <label for="loja_horario">Horário de Funcionamento</label>
                            <input type="text" id="loja_horario" name="loja_horario" value="<?= htmlspecialchars((string) ($empresaAtual['loja_horario'] ?? 'Seg–Dom: 10h às 23h'), ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                    </div>
                    <div>
                        <label for="loja_endereco">Endereço Completo da Loja (usado para cálculo de KM do Delivery)</label>
                        <input type="text" id="loja_endereco" name="loja_endereco" value="<?= htmlspecialchars((string) ($empresaAtual['endereco'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="Av. Paulista, 1000 - São Paulo/SP">
                    </div>

                    <div>
                        <button type="submit" class="gein-btn" id="btn-save-admin">💾 Salvar Admin &amp; Empresa</button>
                    </div>
                </form>

                <div class="inst-footer-nav">
                    <button type="button" class="gein-btn secondary" data-next="3">← Voltar</button>
                    <button type="button" class="gein-btn" data-next="5">Próximo: Backup &amp; Restore →</button>
                </div>
            </section>

            <!-- ETAPA 5: BACKUP & RESTORE -->
            <section class="inst-pane" data-pane="5">
                <h2 style="margin:0 0 0.25rem;">5. Backup &amp; Restore Completo (SQL)</h2>
                <p class="gein-muted" style="margin:0 0 1rem; font-size:0.88rem;">
                    Gere uma cópia completa do banco em <code>.sql</code> (100% nativo em PHP, sem depender de mysqldump) ou restaure um backup existente.
                </p>

                <div class="gein-fields two">
                    <div class="inst-dropzone">
                        <strong style="font-size:0.96rem;">📤 Exportar Backup do Banco</strong>
                        <p class="gein-muted" style="margin:0; font-size:0.82rem;">Baixa todas as tabelas, estrutura e registros em um arquivo <code>.sql</code> pronto para restauração.</p>
                        <div>
                            <a href="/instalador/backup" class="gein-btn">⬇ Baixar Backup Completo (.sql)</a>
                        </div>
                    </div>

                    <div class="inst-dropzone">
                        <strong style="font-size:0.96rem;">📥 Restaurar Backup (.sql)</strong>
                        <p class="gein-muted" style="margin:0; font-size:0.82rem;">Atenção: restaurar um backup substitui os dados das tabelas contidas no arquivo <code>.sql</code>.</p>
                        <form id="inst-restore-form" style="display:flex; flex-direction:column; gap:0.6rem;">
                            <input type="file" id="backup_sql_file" name="backup_sql" accept=".sql" required>
                            <div>
                                <button type="submit" class="gein-btn danger" id="btn-restore-sql">♻ Restaurar Backup Agora</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="inst-log" id="log-backup"></div>

                <div class="inst-footer-nav">
                    <button type="button" class="gein-btn secondary" data-next="4">← Voltar</button>
                    <button type="button" class="gein-btn" data-next="6">Próximo: Importar Planilha →</button>
                </div>
            </section>

            <!-- ETAPA 6: IMPORTAR PLANILHA CSV -->
            <section class="inst-pane" data-pane="6">
                <h2 style="margin:0 0 0.25rem;">6. Importação de Produtos &amp; Estoque por Planilha (CSV)</h2>
                <p class="gein-muted" style="margin:0 0 1rem; font-size:0.88rem;">
                    Cadastre dezenas ou centenas de produtos de uma só vez enviando uma planilha <code>.csv</code> (compatível com Excel e Google Sheets, separada por <code>;</code> ou <code>,</code>).
                </p>

                <div class="gein-inline" style="gap:0.65rem; margin-bottom:1rem; flex-wrap:wrap;">
                    <a href="/instalador/modelo-csv" class="gein-btn secondary">📄 Baixar Planilha Modelo (.csv)</a>
                </div>

                <form id="inst-csv-form" class="inst-dropzone">
                    <strong style="font-size:0.94rem;">Selecione sua planilha de produtos (.csv)</strong>
                    <small class="gein-muted">Colunas aceitas: <code>nome;sku;categoria;preco_venda;preco_custo;quantidade;unidade;descricao</code></small>
                    <input type="file" id="planilha_csv_file" name="planilha_csv" accept=".csv,.txt" required>
                    <label class="cfg-toggle-item" style="max-width:440px; padding:0.45rem 0.75rem; background:var(--gein-surface);">
                        <span style="font-size:0.82rem; font-weight:600;">Cadastrar também no Cardápio Online (<code>/loja</code>)</span>
                        <span class="gein-switch sm"><input type="checkbox" id="csv_criar_cardapio" checked><span class="gein-switch-slider"></span></span>
                    </label>
                    <div>
                        <button type="submit" class="gein-btn" id="btn-import-csv">📊 Importar Produtos da Planilha</button>
                    </div>
                </form>

                <div class="inst-csv-preview" id="inst-csv-preview"></div>
                <div class="inst-log" id="log-csv"></div>

                <div class="inst-footer-nav">
                    <button type="button" class="gein-btn secondary" data-next="5">← Voltar</button>
                    <button type="button" class="gein-btn" data-next="7">Próximo: Validação Final →</button>
                </div>
            </section>

            <!-- ETAPA 7: VALIDAÇÃO FINAL -->
            <section class="inst-pane" data-pane="7">
                <h2 style="margin:0 0 0.25rem;">7. Validação Final &amp; Conclusão</h2>
                <p class="gein-muted" style="margin:0 0 1rem; font-size:0.88rem;">
                    Confira o status geral de saúde do sistema e ative a trava de segurança antes de ir para produção.
                </p>

                <div class="gein-inline" style="gap:0.6rem; margin-bottom:0.85rem; flex-wrap:wrap;">
                    <button type="button" class="gein-btn secondary" id="btn-revalidate">🔄 Revalidar Tudo Agora</button>
                    <button type="button" class="gein-btn" id="btn-toggle-lock" data-locked="<?= $isLocked ? '1' : '0'; ?>">
                        <?= $isLocked ? '🔓 Destravar Instalador' : '🔒 Travar Instalador (Somente Super Admin)'; ?>
                    </button>
                </div>

                <div class="inst-check-list" id="inst-final-checks">
                    <?php foreach (($val['itens'] ?? []) as $it): ?>
                        <div class="inst-check-item">
                            <div>
                                <strong style="display:block;"><?= htmlspecialchars((string) $it['label'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                <small class="gein-muted"><?= htmlspecialchars((string) $it['detalhe'], ENT_QUOTES, 'UTF-8'); ?></small>
                            </div>
                            <span class="gein-badge <?= !empty($it['ok']) ? 'success' : 'warning'; ?>">
                                <?= !empty($it['ok']) ? '✓ OK' : '⚠ Pendente'; ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="gein-inline" style="gap:0.65rem; margin-top:1.25rem; flex-wrap:wrap;">
                    <a href="/login" class="gein-btn">🔐 Acessar Login</a>
                    <a href="/dashboard" class="gein-btn secondary">📊 Ir para o Dashboard</a>
                    <a href="/loja" target="_blank" class="gein-btn secondary">🛍️ Abrir Cardápio Online</a>
                </div>

                <div class="inst-footer-nav">
                    <button type="button" class="gein-btn secondary" data-next="6">← Voltar</button>
                    <span class="gein-muted" style="font-size:0.82rem;">GEIN — Gestão Inteligente • PHP <?= htmlspecialchars(PHP_VERSION, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            </section>
        </main>
    </div>

    <script src="/assets/js/app.js"></script>
    <script>
    (() => {
        const stepBtns = Array.from(document.querySelectorAll('.inst-step-btn[data-step]'));
        const panes = Array.from(document.querySelectorAll('.inst-pane[data-pane]'));
        const progFill = document.getElementById('inst-progress-fill');

        const goStep = (n) => {
            stepBtns.forEach((b) => {
                const sn = Number(b.dataset.step);
                b.classList.toggle('active', sn === n);
                if (sn < n) b.classList.add('done');
            });
            panes.forEach((p) => p.classList.toggle('active', Number(p.dataset.pane) === n));
            if (progFill) progFill.style.width = `${(n / 7) * 100}%`;
            if (n === 7) refreshValidation();
        };

        stepBtns.forEach((b) => b.addEventListener('click', () => goStep(Number(b.dataset.step))));
        document.querySelectorAll('[data-next]').forEach((b) => b.addEventListener('click', () => goStep(Number(b.dataset.next))));

        const showLog = (id, text) => {
            const el = document.getElementById(id);
            if (!el) return;
            el.textContent = text;
            el.classList.add('show');
        };

        // Etapa 2: Testar / Salvar Banco
        const dbForm = document.getElementById('inst-db-form');
        const getDbPayload = () => Object.fromEntries(new FormData(dbForm).entries());

        document.getElementById('btn-test-db')?.addEventListener('click', async () => {
            showLog('log-db', 'Testando conexão com MySQL/MariaDB...');
            try {
                const r = await fetch('/instalador/testar-banco', {
                    method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify(getDbPayload())
                });
                const d = await r.json();
                showLog('log-db', d.ok ? `✓ ${d.mensagem}` : `✕ ${d.erro}`);
                d.ok ? window.GeinToast?.success(d.mensagem) : window.GeinToast?.error(d.erro);
            } catch (e) { showLog('log-db', 'Erro de comunicação ao testar banco.'); }
        });

        dbForm?.addEventListener('submit', async (e) => {
            e.preventDefault();
            showLog('log-db', 'Criando banco e gravando app/Config/db.local.php...');
            try {
                const r = await fetch('/instalador/salvar-banco', {
                    method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify(getDbPayload())
                });
                const d = await r.json();
                showLog('log-db', d.ok ? `✓ ${d.mensagem}` : `✕ ${d.erro}`);
                d.ok ? window.GeinToast?.success(d.mensagem) : window.GeinToast?.error(d.erro);
            } catch (_) { showLog('log-db', 'Erro ao salvar configuração do banco.'); }
        });

        // Etapa 3: Migrações
        const runMigrations = async (arquivo = '') => {
            showLog('log-mig', arquivo ? `Executando ${arquivo}...` : 'Executando todas as migrações SQL...');
            try {
                const r = await fetch('/instalador/migrar', {
                    method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ arquivo })
                });
                const d = await r.json();
                if (!d.ok) {
                    showLog('log-mig', `✕ ${d.erro || 'Falha nas migrações.'}`);
                    window.GeinToast?.error(d.erro || 'Falha nas migrações.');
                    return;
                }
                const lines = (d.resultados || []).map((x) =>
                    `${x.ok ? '✓' : '⚠'} ${x.arquivo} — ${x.executados} executados, ${x.ignorados} já existentes${x.erros?.length ? ' | Erros: ' + x.erros.join('; ') : ''}`
                );
                lines.push(`\nTotal de tabelas no banco: ${d.total_tabelas}`);
                showLog('log-mig', lines.join('\n'));
                const tc = document.getElementById('inst-tables-count');
                if (tc) tc.textContent = String(d.total_tabelas || 0);
                window.GeinToast?.success(`Migrações concluídas! ${d.total_tabelas} tabelas prontas.`);
            } catch (_) { showLog('log-mig', 'Erro ao executar migrações.'); }
        };
        document.getElementById('btn-run-migrations')?.addEventListener('click', () => runMigrations(''));
        document.querySelectorAll('.btn-run-one-mig').forEach((b) => b.addEventListener('click', () => runMigrations(b.dataset.file)));

        // Etapa 4: Admin & Empresa
        document.getElementById('inst-admin-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            const payload = Object.fromEntries(fd.entries());
            payload.loja_documento = payload.documento || '';
            try {
                const r = await fetch('/instalador/admin-empresa', {
                    method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const d = await r.json();
                d.ok ? window.GeinToast?.success(d.mensagem) : window.GeinToast?.error(d.erro);
            } catch (_) { window.GeinToast?.error('Erro ao salvar Admin e Empresa.'); }
        });

        // Etapa 5: Restore Backup SQL
        document.getElementById('inst-restore-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fileInp = document.getElementById('backup_sql_file');
            if (!fileInp?.files?.length) return;
            const ok = window.GeinModal?.confirm
                ? await window.GeinModal.confirm('Restaurar Backup SQL', 'Isso substituirá os dados atuais das tabelas presentes no backup. Deseja continuar?')
                : true;
            if (!ok) return;

            const fd = new FormData();
            fd.append('backup_sql', fileInp.files[0]);
            showLog('log-backup', 'Restaurando backup SQL... aguarde.');
            try {
                const r = await fetch('/instalador/restore', { method: 'POST', headers: { 'Accept': 'application/json' }, body: fd });
                const d = await r.json();
                const extra = (d.erros || []).length ? '\nAvisos:\n' + d.erros.join('\n') : '';
                showLog('log-backup', (d.ok ? '✓ ' : '⚠ ') + (d.mensagem || d.erro) + extra);
                d.ok ? window.GeinToast?.success(d.mensagem) : window.GeinToast?.warning(d.mensagem || d.erro);
            } catch (_) { showLog('log-backup', 'Erro ao restaurar arquivo SQL.'); }
        });

        // Etapa 6: Pré-visualização + Importação CSV
        const csvFile = document.getElementById('planilha_csv_file');
        const csvPrev = document.getElementById('inst-csv-preview');
        csvFile?.addEventListener('change', () => {
            const f = csvFile.files?.[0];
            if (!f || !csvPrev) return;
            const reader = new FileReader();
            reader.onload = () => {
                const lines = String(reader.result || '').split(/\r?\n/).filter((l) => l.trim() !== '').slice(0, 6);
                if (lines.length < 2) { csvPrev.style.display = 'none'; return; }
                const sep = (lines[0].split(';').length >= lines[0].split(',').length) ? ';' : ',';
                const rows = lines.map((l) => l.split(sep));
                const head = rows[0].map((c) => `<th>${c.replace(/</g,'&lt;')}</th>`).join('');
                const body = rows.slice(1).map((r) => `<tr>${r.map((c) => `<td>${c.replace(/</g,'&lt;')}</td>`).join('')}</tr>`).join('');
                csvPrev.innerHTML = `<small class="gein-muted" style="display:block; margin-bottom:0.35rem;">Pré-visualização das primeiras ${rows.length - 1} linha(s):</small><table class="gein-table"><thead><tr>${head}</tr></thead><tbody>${body}</tbody></table>`;
                csvPrev.style.display = 'block';
            };
            reader.readAsText(f, 'UTF-8');
        });

        document.getElementById('inst-csv-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (!csvFile?.files?.length) return;
            const fd = new FormData();
            fd.append('planilha_csv', csvFile.files[0]);
            fd.append('criar_cardapio', document.getElementById('csv_criar_cardapio')?.checked ? '1' : '0');
            showLog('log-csv', 'Importando produtos da planilha...');
            try {
                const r = await fetch('/instalador/importar-csv', { method: 'POST', headers: { 'Accept': 'application/json' }, body: fd });
                const d = await r.json();
                const extra = (d.erros || []).length ? '\nAvisos:\n' + d.erros.join('\n') : '';
                showLog('log-csv', (d.ok ? '✓ ' : '✕ ') + (d.mensagem || d.erro) + extra);
                d.ok ? window.GeinToast?.success(d.mensagem) : window.GeinToast?.error(d.erro);
            } catch (_) { showLog('log-csv', 'Erro ao importar planilha CSV.'); }
        });

        // Etapa 7: Revalidação e Trava
        const refreshValidation = async () => {
            try {
                const r = await fetch('/instalador/validar', { headers: { 'Accept': 'application/json' } });
                const d = await r.json();
                const box = document.getElementById('inst-final-checks');
                if (box && Array.isArray(d.itens)) {
                    box.innerHTML = d.itens.map((it) => `
                        <div class="inst-check-item">
                            <div>
                                <strong style="display:block;">${it.label}</strong>
                                <small class="gein-muted">${it.detalhe}</small>
                            </div>
                            <span class="gein-badge ${it.ok ? 'success' : 'warning'}">${it.ok ? '✓ OK' : '⚠ Pendente'}</span>
                        </div>
                    `).join('');
                }
            } catch (_) {}
        };
        document.getElementById('btn-revalidate')?.addEventListener('click', () => {
            refreshValidation();
            window.GeinToast?.info('Validação atualizada!');
        });

        const lockBtn = document.getElementById('btn-toggle-lock');
        const lockBadge = document.getElementById('inst-lock-badge');
        lockBtn?.addEventListener('click', async () => {
            const nextLock = lockBtn.dataset.locked !== '1';
            try {
                const r = await fetch('/instalador/trava', {
                    method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ lock: nextLock })
                });
                const d = await r.json();
                if (d.ok) {
                    lockBtn.dataset.locked = d.locked ? '1' : '0';
                    lockBtn.textContent = d.locked ? '🔓 Destravar Instalador' : '🔒 Travar Instalador (Somente Super Admin)';
                    if (lockBadge) lockBadge.textContent = d.locked ? '🔒 Travado (Super Admin)' : '🔓 Instalador Aberto';
                    window.GeinToast?.success(d.mensagem);
                    refreshValidation();
                }
            } catch (_) {}
        });
    })();
    </script>
</body>
</html>
