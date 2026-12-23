<section class="gein-card">
<h2>Diagnóstico de <?= htmlspecialchars($diagnostico['nome_fantasia'] ?? '',ENT_QUOTES,'UTF-8') ?></h2>
<p>Consulta somente para leitura. Esta consulta ficou registrada no histórico administrativo.</p>
<?php if ($diagnostico): ?>
<ul><li>Plano <?= htmlspecialchars($diagnostico['plano'].' · '.$diagnostico['status'],ENT_QUOTES,'UTF-8') ?></li>
<li>Loja <?= $diagnostico['loja_pausada']?'pausada':'em funcionamento' ?></li>
<li>Pagamento online <?= $diagnostico['pagamento_online_ativo']?'habilitado':'desabilitado' ?></li>
<li>Filiais ativas — <?= (int)$diagnostico['filiais'] ?></li>
<li>Chamados em aberto — <?= (int)$diagnostico['chamados'] ?></li></ul>
<?php else: ?><p>Contrato não encontrado. Peça ao administrador para conferir o vínculo da empresa.</p><?php endif ?>
<a href="/plataforma" class="gein-btn">Voltar ao suporte</a>
</section>
