<?php
use App\Core\Auth;
$rota='/plataforma/saas';
?>
<style>
.saas-form{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,225px),1fr));gap:14px;margin:16px 0;align-items:end}
.saas-form label{display:grid;gap:6px;font-size:.9rem}
.saas-form :is(input,select){padding:10px;border:1px solid #97aaa980;border-radius:8px;width:100%;min-width:0;color:inherit;background:transparent}
.saas-form select option{color:#122d32;background:white}
.saas-empresa{scroll-margin-top:95px;border-top:1px solid #97aaa940;padding:14px 0}
.saas-empresa summary{cursor:pointer;font-weight:600;padding:6px}
.saas-empresa:target{outline:2px solid #3dbfa7;outline-offset:4px}
.saas-empresa[open] summary{color:#168474}
</style>
<?php if (Auth::isSuperAdmin()): ?>
<section class="gein-card saas-head">
    <div class="saas-intro"><div><h1>Empresas e suporte</h1><p>Para incluir uma loja, escolha “Cadastrar empresa”. Para mudar o plano ou o acesso, procure a loja na lista.</p></div>
    </div>
    <nav class="gein-inline" aria-label="Tarefas da administração" style="flex-wrap:wrap;margin-bottom:1rem">
        <?php if (!empty($empresas)): ?><a class="gein-btn secondary" href="#buscar-empresa">Encontrar empresa</a><?php endif ?>
        <a class="gein-btn secondary" href="/pagamentos/central?escopo=plataforma">Ver cobranças</a>
        <a class="gein-btn secondary" href="#chamados">Atender chamados</a>
    </nav>
    <details class="saas-empresa" id="novo-cadastro">
        <summary>＋ Cadastrar empresa</summary>
        <p>Tenha em mãos o documento da loja, o endereço do site e dois e-mails diferentes. Depois de confirmar, acompanhe a criação em “Andamento dos cadastros”.</p>
        <form class="saas-form" action="<?= $rota ?>" method="post" autocomplete="off">
            <?= $csrf ?>
            <h3 data-ajuda="Informe o nome registrado e quem responde pela loja.">Qual é a empresa?</h3>
            <label>Nome da empresa<input name="empresa" required maxlength="140"></label>
            <label>CPF ou CNPJ<input name="documento" required maxlength="20"></label>
            <label>Responsável<input name="responsavel" required maxlength="120"></label>
            <h3 data-ajuda="Confira o código sugerido antes de continuar. Ele será permanente.">Onde a loja vai funcionar?</h3>
            <label>Código da loja<input name="empresa_id" required pattern="[a-z][a-z0-9_]{0,31}" placeholder="loja_sul" title="Use letras minúsculas, números e sublinhado. Comece com uma letra."><small>Use letras minúsculas, números e sublinhado.</small></label>
            <label>Endereço do site<input name="url" type="url" required placeholder="http://sul.localhost:8300"><small>Em testes locais, sugerimos um endereço. Para uma loja online, informe o endereço HTTPS já autorizado.</small></label>
            <h3 data-ajuda="Este acesso é para o dono da loja gerenciar as vendas.">Quem é o proprietário?</h3>
            <label>E-mail do proprietário<input type="email" name="email" required maxlength="140"></label>
            <label>Senha do proprietário<input type="password" name="senha" required minlength="12" placeholder="Mínimo de 12 caracteres" autocomplete="new-password"></label>
            <h3 data-ajuda="Use outro e-mail e outra senha para a administração do sistema. Escolha o plano contratado pela loja.">Quem administra o sistema?</h3>
            <label>E-mail do administrador GEIN<input type="email" name="admin" required></label>
            <label>Senha do administrador GEIN<input type="password" name="senha_admin" required minlength="12" placeholder="Mínimo de 12 caracteres" autocomplete="new-password"></label>
            <label>Plano inicial<select name="plano"><option value="1">Essencial</option><option value="2">Profissional</option><option value="3">Enterprise</option></select></label>
            <button class="gein-btn" name="acao" value="cadastrar">Criar empresa</button>
        </form>
    </details>
    <?php if ($fila): ?>
    <details open id="andamento" class="saas-empresa"><summary>Andamento dos cadastros</summary>
        <div class="gein-table-wrap"><table class="gein-table"><thead><tr><th>Empresa</th><th>URL</th><th>Estado</th><th>Atualização</th></tr></thead>
        <tbody><?php foreach ($fila as $f): ?><tr><td><?= $e($f['empresa']) ?></td><td><?= $e($f['url']) ?></td><td><?= $e(['concluido'=>'Concluído','pendente'=>'Aguardando','processando'=>'Em andamento','falhou'=>'Falhou. Confira o domínio e contate o administrador.'][$f['estado']]) ?></td><td><?= date('d/m/Y H:i',strtotime($f['atualizado'])) ?></td></tr><?php endforeach ?></tbody></table></div>
        <a href="/plataforma">Atualizar andamento</a>
    </details>
    <?php endif ?>
    <details class="saas-empresa"><summary>Histórico administrativo</summary>
    <?php if (!$eventos): ?><p>Ainda não houve alterações no painel.</p><?php endif ?>
    <?php foreach ($eventos as $ev): ?><p><?= $e($ev['criado'].' · '.$ev['nome'].' · '.$ev['empresa'].' · '.$ev['evento']) ?></p><?php endforeach ?>
    </details>
</section>
<?php endif ?>
<?php if ($acessosSaas): ?>
<section class="gein-card">
    <h2>Suporte supervisionado</h2>
    <?php foreach ($acessosSaas as $a): ?>
    <form class="gein-inline" method="post" action="<?= $rota ?>">
        <?= $csrf ?><input type="hidden" name="empresa_id" value="<?= $e($a['empresa']) ?>"><input type="hidden" name="acesso" value="<?= (int)$a['id'] ?>">
        <span><?= $e($a['empresa'].' · '.$a['nome'].' · '.$a['motivo'].' · até '.$a['expira']) ?></span>
        <?php if (Auth::isSuperAdmin()): ?><button class="gein-btn secondary" name="acao" value="revogar">Revogar</button>
        <?php else: ?><button class="gein-btn" name="acao" value="consultar">Consultar diagnóstico</button><?php endif ?>
    </form>
    <?php endforeach ?>
</section>
<?php endif ?>
