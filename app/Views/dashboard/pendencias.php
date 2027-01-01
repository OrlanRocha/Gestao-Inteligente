<?php
use App\Core\{Auth,Session};
$e=static fn($valor)=>htmlspecialchars((string)$valor,ENT_QUOTES,'UTF-8');
?>
<div class="central">
    <?php if (Auth::plataforma()): ?><h1>Rascunhos e pendências</h1><?php endif ?>
    <div class="central-intro">
        <div><strong><?= Auth::plataforma()?'Administração da plataforma':$e(Session::get('uo_nome','Matriz')) ?></strong>
        <p>Escolha um cadastro para continuar. Só você vê seus rascunhos.</p></div>
        <?php if ($tarefas): ?><a class="gein-btn secondary" href="#titulo-tarefas">Ver pendências ↓</a><?php endif ?>
        <details><summary>Como funciona?</summary>
            <ol>
                <li>Toque em “Continuar” para abrir o cadastro na etapa salva.</li>
                <li>Confira os dados. Se necessário, informe a senha e selecione os arquivos novamente.</li>
                <li>Confirme no final. O cadastro pronto sai desta lista.</li>
            </ol>
            <p>Os rascunhos expiram após 30 dias sem alterações. O lembrete aparece no sistema e não muda esse prazo.</p>
        </details>
    </div>
    <div class="central-grid">
        <section aria-labelledby="titulo-rascunhos">
            <h2 id="titulo-rascunhos">Continuar de onde parei <span><?= count($rascunhos) ?></span></h2>
            <?php if (!$rascunhos): ?>
                <p class="gein-card">Você não tem cadastros pela metade. Quando aparecer “Rascunho salvo”, poderá voltar por aqui.</p>
            <?php endif ?>
            <?php foreach ($rascunhos as $r): ?>
                <article class="gein-card central-item" data-cadastro="<?= $e($r['cadastro']) ?>">
                    <?php if ($r['agora']): ?><strong class="central-aviso">Hora de continuar</strong><?php endif ?>
                    <small><?= $e($r['nome']) ?> · Salvo em <?= date('d/m H:i',strtotime($r['atualizado'])) ?></small>
                    <h3><?= $e($r['identificacao'] ?: $r['nome']) ?></h3>
                    <?php if ($r['total']>1): ?>
                        <progress max="<?= $r['total'] ?>" value="<?= $r['etapa'] ?>" aria-label="Etapa atual"></progress>
                        <strong>Etapa <?= $r['etapa'] ?> de <?= $r['total'] ?></strong>
                    <?php endif ?>
                    <p data-etapa="<?= $r['etapa'] ?>"><?= $r['total']===1?'Confira o nome, o preço e a quantidade.':($r['etapa']===$r['total']?'Confira seus dados antes de confirmar.':'Preencha os campos indicados e toque em Continuar.') ?></p>
                    <?php if ($r['horas']<72): ?><strong class="central-aviso">Expira em <?= $r['horas']<1?'menos de uma hora':(int)$r['horas'].' h' ?></strong><?php endif ?>
                    <?php if ($r['lembrar_em'] && !$r['agora']): ?>
                        <p>Lembrete marcado para <?= date('d/m H:i',strtotime($r['lembrar_em'])) ?></p>
                    <?php endif ?>
                    <div class="central-acoes">
                        <a class="gein-btn" href="<?= $e($r['link']) ?>">Continuar →</a>
                        <details>
                            <summary>Lembrete e opções</summary>
                            <form method="post" action="/dashboard/pendencias">
                                <input type="hidden" name="csrf" value="<?= $e($csrfToken) ?>">
                                <input type="hidden" name="_uo" value="<?= Auth::unidade() ?>">
                                <input type="hidden" name="cadastro" value="<?= $e($r['cadastro']) ?>">
                                <input type="hidden" name="versao" value="<?= $e($r['versao']) ?>">
                                <small>O aviso aparece quando você abrir uma página do sistema após o horário marcado.</small>
                                <?php if ($r['horas']>=1): ?><button class="gein-btn secondary" name="acao" value="hora">Lembrar em 1 hora</button><?php endif ?>
                                <?php if ($r['horas']>=24): ?><button class="gein-btn secondary" name="acao" value="dia">Lembrar em 24 horas</button><?php endif ?>
                                <?php if ($r['lembrar_em']): ?><button class="gein-btn secondary" name="acao" value="cancelar">Cancelar lembrete</button><?php endif ?>
                                <button class="gein-btn danger" name="acao" value="descartar" onclick="return confirm('Apagar este rascunho? Os dados que você preencheu serão perdidos.')">Descartar rascunho</button>
                            </form>
                        </details>
                    </div>
                </article>
            <?php endforeach ?>
        </section>
        <section aria-labelledby="titulo-tarefas">
            <h2 id="titulo-tarefas">Precisa de atenção</h2>
            <?php if (!$tarefas): ?><p class="gein-card">Tudo em dia por aqui.</p><?php endif ?>
            <?php foreach ($tarefas as [$nome,$quantidade,$dica,$destino,$botao]): ?>
                <article class="gein-card">
                    <h3><?= $e($nome) ?> <span><?= (int)$quantidade ?></span></h3>
                    <p><?= $e($dica) ?></p><a class="gein-btn secondary" href="<?= $e($destino) ?>"><?= $e($botao) ?> →</a>
                </article>
            <?php endforeach ?>
        </section>
    </div>
</div>
