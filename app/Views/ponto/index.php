<?php
use App\Core\Auth;
$e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$data=static fn($v)=>date('d/m/Y H:i',strtotime($v));
$duracao=static fn($m)=>sprintf('%dh %02dmin',intdiv(max(0,(int)$m),60),max(0,(int)$m)%60);
$editar=Auth::canEdit('ponto');
$ocupados=array_column($abertos,'colaborador_id');
$livres=array_filter($colaboradores,fn($c)=>!in_array($c['id'],$ocupados));
$campos=static function () use($csrfToken,$e) { ?>
    <input type="hidden" name="csrf" value="<?= $e($csrfToken) ?>">
    <input type="hidden" name="_uo" value="<?= Auth::unidade() ?>">
<?php };
?>
<div class="ponto" data-agora="<?= time() ?>">
    <?php if ($editar && $livres): ?>
    <section class="gein-card ponto-entrada">
        <h2>Quem está começando o turno?</h2>
        <p>Escolha a pessoa e confirme a entrada. Quem já entrou aparece na lista abaixo.</p>
        <form method="post" action="/ponto" id="ponto-entrada">
            <?php $campos() ?>
            <label>Nome da pessoa
                <select name="colaborador_id" required>
                    <option value="">Escolha um nome</option>
                    <?php foreach ($livres as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= (int)$c['id']===Auth::id()?'selected':'' ?>><?= $e($c['nome']) ?><?= (int)$c['id']===Auth::id()?' (você)':'' ?></option>
                    <?php endforeach ?>
                </select>
            </label>
            <details>
                <summary>Informar horário anterior ou observação</summary>
                <label>Entrada anterior (opcional)<input name="inicio" type="datetime-local"></label>
                <label>Observação (opcional)<input name="observacao" maxlength="255" placeholder="Ex. Cobertura do turno da manhã"></label>
            </details>
            <button class="gein-btn" type="submit">Registrar entrada</button>
        </form>
    </section>
    <?php elseif ($editar && !$abertos): ?>
        <p class="gein-card">Não há pessoas ativas nesta unidade. Confira o cadastro da equipe.</p>
    <?php endif ?>
    <div class="gein-tabs" role="tablist">
        <button type="button" class="gein-tab-btn active" role="tab" data-tab-target="ponto-tab-abertos">Em turno (<?= count($abertos) ?>)</button>
        <button type="button" class="gein-tab-btn" role="tab" data-tab-target="ponto-tab-historico">Histórico</button>
    </div>
    <section class="gein-card gein-tab-panel active" id="ponto-tab-abertos">
        <h2>Quem está trabalhando?</h2>
        <?php if (!$abertos): ?><p>Ninguém registrou entrada ainda nesta unidade.</p>
        <?php elseif ($editar): ?><p>Quando a pessoa terminar o turno, confirme a saída ao lado do nome dela.</p><?php endif ?>
        <?php foreach ($abertos as $registro):
            $nome=$registro['colaborador_nome'] ?? ('Pessoa #'.$registro['colaborador_id']); ?>
            <article>
                <div>
                    <h3><?= $e($nome) ?><?= (int)$registro['colaborador_id']===Auth::id()?' (você)':'' ?></h3>
                    <p>Entrada em <?= $data($registro['inicio']) ?></p>
                    <?php if ($registro['observacao']): ?><p><?= $e($registro['observacao']) ?></p><?php endif ?>
                    <strong data-inicio="<?= strtotime($registro['inicio']) ?>"><?= $duracao($registro['minutos_decorridos']) ?></strong> em turno
                </div>
                <?php if ($editar): ?>
                <form method="post" action="/ponto/<?= (int)$registro['id'] ?>/encerrar" data-pessoa="<?= $e($nome) ?>">
                    <?php $campos() ?>
                    <button type="submit" class="gein-btn secondary">Registrar saída</button>
                </form>
                <?php endif ?>
            </article>
        <?php endforeach ?>
    </section>
    <section class="gein-card gein-tab-panel" id="ponto-tab-historico">
        <h2>Histórico da unidade</h2>
        <div class="ponto-filtros">
            <label>Nome da pessoa<input type="search" id="ponto-nome" placeholder="Digite parte do nome"></label>
            <label>Dia da entrada<input type="date" id="ponto-dia"></label>
            <button type="button" class="gein-btn secondary" id="ponto-limpar">Limpar filtros</button>
        </div>
        <p id="ponto-resumo" role="status"></p>
        <?php foreach ($registros as $registro):
            $nome=$registro['colaborador_nome'] ?? ('Pessoa #'.$registro['colaborador_id']); ?>
            <article data-nome="<?= $e($nome) ?>" data-dia="<?= substr($registro['inicio'],0,10) ?>"
                data-segundos="<?= $registro['fim']?max(0,strtotime($registro['fim'])-strtotime($registro['inicio'])):'' ?>">
                <div>
                    <h3><?= $e($nome) ?></h3>
                    <p>Entrada em <?= $data($registro['inicio']) ?></p>
                    <p><?= $registro['fim']?'Saída em '.$data($registro['fim']):'Em andamento' ?></p>
                    <?php if ($registro['observacao']): ?><p><?= $e($registro['observacao']) ?></p><?php endif ?>
                </div>
                <strong <?= !$registro['fim']?'data-inicio="'.strtotime($registro['inicio']).'"':'' ?>><?= $duracao($registro['duracao_minutos']) ?></strong>
            </article>
        <?php endforeach ?>
    </section>
</div>
<script defer src="/assets/js/ponto.js"></script>
