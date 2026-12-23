<?php
use App\Core\Auth;
$e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');

$csrf='<input type="hidden" name="csrf" value="'.$e($csrfToken).'">';
if (isset($acessosSaas)) require __DIR__.'/painel.php';
?>
<?php if (Auth::isSuperAdmin()): ?>
<section class="gein-card">
    <?php if (!empty($empresas)): ?>
    <div class="saas-intro"><h2>Empresas cadastradas (<?= count($empresas) ?>)</h2>
    <input type="search" aria-label="Buscar empresa" id="buscar-empresa" placeholder="Buscar por empresa ou plano"></div>
    <p hidden id="sem-empresa" role="status">Nenhuma empresa encontrada. Tente outro nome ou plano.</p>
    <div class="gein-table-wrap"><table class="gein-table saas-lista">
        <thead><tr><th>Empresa</th><th>Contrato</th><th>Mensalidade</th><th>Recebido no mês</th><th>Filiais</th><th>Administração</th></tr></thead>
        <tbody><?php foreach ($empresas as $id=>$item): ?>
        <tr><td><strong><?= $e($item['nome_fantasia'] ?? $id) ?></strong><small><?= $e($id) ?></small></td>
        <?php if (isset($item['plano'])): ?>
        <td><?= $e($item['plano']) ?><small class="saas-status <?= $item['status']==='ativa'?'ok':'' ?>"><?= $e(ucfirst($item['status'])) ?></small></td>
        <td>R$ <?= number_format((float)$item['valor_mensal'],2,',','.') ?></td>
        <td>R$ <?= number_format((float)$item['recebido'],2,',','.') ?></td>
        <td><?= (int)$item['filiais'] ?></td>
        <?php else: ?><td colspan="4">Dados indisponíveis</td><?php endif ?>
        <td><a class="gein-btn secondary" href="#empresa-<?= $e($id) ?>">Gerenciar</a></td></tr>
        <?php endforeach ?></tbody>
    </table></div>
    <?php require __DIR__.'/contratos.php'; ?>
    <?php endif ?>
    <details class="saas-empresa" <?= empty($empresas)?'open':'' ?>><summary>Contratos e licenças desta empresa</summary>
    <div class="gein-inline">
        <a class="gein-btn" href="/lojistas">Gerenciar lojistas</a>
        <a class="gein-btn secondary" href="/assinaturas">Assinaturas</a>
        <a class="gein-btn secondary" href="/planos/recursos">Recursos por plano</a>
        <a class="gein-btn secondary" href="/pagamentos/central?escopo=plataforma">Receita e cobranças</a>
    </div>
    <div class="gein-table-wrap"><table class="gein-table">
        <thead><tr><th>Lojista</th><th>Estado</th><th>Plano</th><th>Preço de tabela</th><th>Vencimento</th><th>Licenças</th><th>Filiais</th></tr></thead>
        <tbody><?php foreach ($contratos as $l): ?>
        <tr><td>#<?= $l['id'] ?> · <?= $e($l['nome_fantasia']) ?></td><td><?= $e($l['status']) ?></td><td><?= $e($l['nome']) ?></td>
        <td>R$ <?= number_format((float)$l['valor_mensal'],2,',','.') ?></td><td><?= $l['vencimento'] ? date('d/m/Y',strtotime($l['vencimento'])) : 'Sem data' ?></td>
        <td><?= $l['licencas'] ?> / <?= $l['limite_usuarios']>=999?'∞':(int)$l['limite_usuarios'] ?></td><td><?= $l['filiais'] ?></td></tr>
        <?php endforeach ?></tbody>
    </table></div>
</details></section>
<?php endif ?>
<section class="gein-card" id="chamados">
    <h2>Chamados dos lojistas</h2>
    <?php if (!$chamados): ?><p>Não há chamados registrados.</p><?php endif ?>
    <?php foreach ($chamados as $c): ?>
        <h3>#<?= $c['id'] ?> · <?= $e($c['nome_fantasia']) ?> · <?= $c['unidade']?'Unidade '.(int)$c['unidade']:'Matriz' ?></h3>
        <p><?= $e($c['criado']) ?> · <?= $e($c['texto']) ?></p>
        <?php if ($c['respondido']): ?><p>Resposta · <?= $e($c['resposta']) ?></p>
        <?php else: ?>
        <form method="post" action="/plataforma" class="gein-inline">
            <?= $csrf ?><input type="hidden" name="id" value="<?= $c['id'] ?>">
            <textarea placeholder="Escreva sua resposta ao lojista" name="texto" aria-label="Resposta ao chamado" required maxlength="1200"></textarea>
            <button class="gein-btn" name="acao" value="responder">Responder e encerrar</button>
        </form>
        <?php endif ?>
    <?php endforeach ?>
</section>
<?php if (Auth::isSuperAdmin()): ?>
<section class="gein-card">
    <h3 id="equipe-suporte">Equipe de suporte</h3>
    <p>Atendentes podem visualizar e responder chamados. Os dados operacionais das lojas e a gestão de contratos permanecem restritos.</p>
    <form method="post" action="/plataforma" class="gein-inline">
        <?= $csrf ?><label>Nome <input name="nome" required maxlength="150"></label>
        <label>E-mail <input type="email" required name="email"></label>
        <label>Senha inicial <input type="password" autocomplete="new-password" required minlength="12" name="senha"></label>
        <button class="gein-btn" name="acao" value="suporte">Criar atendente</button>
    </form>
    <?php foreach ($suporte as $p): ?>
    <form method="post" action="/plataforma" class="gein-inline">
        <?= $csrf ?><input type="hidden" name="id" value="<?= $p['id'] ?>">
        <?= $e($p['nome'].' · '.$p['email']) ?>
        <button class="gein-btn secondary" name="acao" value="alternar"><?= $p['ativo']?'Desativar':'Reativar' ?></button>
    </form>
    <?php endforeach ?>
</section>
<?php endif ?>
