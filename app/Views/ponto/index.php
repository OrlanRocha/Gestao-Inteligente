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
    <a class="central-link" href="/ponto/horas">Banco de horas e extras <span>Ver relatório →</span></a>
    <?php if (Auth::isDono() && Auth::can('folha')): ?><a class="central-link" href="/ponto/folha">Fechamento mensal <span>Ver folha →</span></a><?php endif ?>
    <div class="gein-tabs" role="tablist">
        <button type="button" class="gein-tab-btn active" role="tab" data-tab-target="ponto-tab-abertos">Em turno (<?= count($abertos) ?>)</button>
        <?php if ($editar && $livres): ?><button type="button" class="gein-tab-btn" role="tab" data-tab-target="ponto-tab-entrada">Entrada</button><?php endif ?>
        <button type="button" class="gein-tab-btn" role="tab" data-tab-target="ponto-tab-historico">Histórico</button>
    </div>
    <?php if ($editar && $livres): ?>
    <section class="gein-card gein-tab-panel ponto-entrada" id="ponto-tab-entrada">
        <h2>Quem está começando o turno?</h2>
        <p>Escolha a pessoa e confirme a entrada. Veja quem já entrou na aba Em turno.</p>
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
    <section class="gein-card gein-tab-panel active" id="ponto-tab-abertos" data-paginar="5">
        <h2>Quem está trabalhando?</h2>
        <?php if (!$abertos): ?><p>Ninguém registrou entrada ainda nesta unidade.</p>
        <?php elseif ($editar): ?><p>Ao sair para uma pausa, escolha uma opção. Ao voltar, toque em Retomar trabalho. O sistema desconta as pausas automaticamente.</p><?php endif ?>
        <?php foreach ($abertos as $registro):
            $nome=$registro['colaborador_nome'] ?? ('Pessoa #'.$registro['colaborador_id']); ?>
            <article>
                <div>
                    <h3><?= $e($nome) ?><?= (int)$registro['colaborador_id']===Auth::id()?' (você)':'' ?></h3>
                    <p>Entrada em <?= $data($registro['inicio']) ?></p>
                    <?php if ($registro['observacao']): ?><p><?= $e($registro['observacao']) ?></p><?php endif ?>
                    <strong <?= !$registro['em_pausa']?'data-inicio="'.(strtotime($registro['inicio'])+$registro['desconto']).'"':'' ?>><?= $duracao($registro['minutos_decorridos']) ?></strong> trabalhados
                    <?php if ($registro['em_pausa']): ?><p class="central-aviso">Em <?= $registro['em_pausa'] ?> desde <?= $data(end($registro['pausas'])['inicio']) ?></p><?php endif ?>
                </div>
                <?php if ($editar): ?>
                <div class="ponto-acoes">
                <?php if (!$registro['em_pausa']): ?>
                <form method="post" action="/ponto/<?= (int)$registro['id'] ?>/encerrar" data-pessoa="<?= $e($nome) ?>">
                    <?php $campos() ?>
                    <button type="submit" class="gein-btn secondary">Registrar saída</button>
                </form>
                <?php endif ?>
                <form method="post" action="/ponto/<?= (int)$registro['id'] ?>/pausa" data-pessoa="<?= $e($nome) ?>">
                    <?php $campos(); if ($registro['em_pausa']): ?>
                        <button class="gein-btn" name="acao" value="voltar">Retomar trabalho</button>
                    <?php else: ?>
                        <button class="gein-btn" name="acao" value="intervalo">Intervalo de refeição</button>
                        <button class="gein-btn secondary" name="acao" value="pausa">Outra pausa</button>
                    <?php endif ?>
                </form>
                </div>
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
                data-segundos="<?= $registro['fim']?$registro['liquido']:'' ?>">
                <div>
                    <h3><?= $e($nome) ?></h3>
                    <p>Entrada em <?= $data($registro['inicio']) ?></p>
                    <p><?= $registro['fim']?'Saída em '.$data($registro['fim']):'Em andamento' ?></p>
                    <?php if ($registro['observacao']): ?><p><?= $e($registro['observacao']) ?></p><?php endif ?>
                </div>
                    <?php if ($registro['pausas']): ?>
                        <details><summary>Pausas · <?= $duracao(intdiv($registro['desconto'],60)) ?></summary>
                        <?php foreach ($registro['pausas'] as $i): ?><p><?= ucfirst($i['tipo']) ?> · <?= $data($i['inicio']) ?> até <?= $i['fim']?$data($i['fim']):'agora' ?></p><?php endforeach ?>
                        </details>
                    <?php endif ?>
                <strong <?= !$registro['fim'] && !$registro['em_pausa']?'data-inicio="'.(strtotime($registro['inicio'])+$registro['desconto']).'"':'' ?>><?= $duracao($registro['duracao_minutos']) ?></strong>
            </article>
        <?php endforeach ?>
    </section>
</div>
<script defer src="/assets/js/paginacao-ponto.js"></script>
<script defer src="/assets/js/ponto.js"></script>
