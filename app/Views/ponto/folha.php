<?php
use App\Core\Auth;
$e=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');
$reais=static fn($v)=>'R$ '.number_format($v/100,2,',','.');
$horas=static fn($s)=>sprintf('%dh %02dmin',intdiv($s,3600),intdiv($s%3600,60));
$fechada=isset($resumo['fechado']);
$itens=$resumo['itens'];
$r=$itens[$pessoa] ?? [];
$cfg=$r['cfg'] ?? [];
$link=static fn($tab,$id=null)=>'/ponto/folha?mes='.$mes.'&amp;aba='.$tab.'&amp;pessoa='.($id ?? $pessoa);
$campos=static function() use ($csrfToken,$mes,$e,$pessoa,$aba,$resumo) { ?>
    <input type="hidden" name="csrf" value="<?= $e($csrfToken) ?>">
    <input type="hidden" name="_uo" value="<?= Auth::unidade() ?>">
    <input type="hidden" name="mes" value="<?= $mes ?>">
    <input type="hidden" name="pessoa" value="<?= $pessoa ?>">
    <input type="hidden" name="aba" value="<?= $aba ?>">
    <input type="hidden" name="versao" value="<?= $e($resumo['versao']) ?>">
<?php };
?>
<div class="ponto jornada folha">
    <section class="gein-card">
        <h2><?= $e($filial) ?> · <?= $fechada?'Mês fechado':'Prévia do mês' ?></h2>
        <details><summary><?= date('m/Y',strtotime($mes.'-01')) ?> · <?= $e($r['nome'] ?? 'Equipe') ?> · Trocar mês ou pessoa</summary>
        <form method="get" action="/ponto/folha" class="ponto-filtros">
            <input type="hidden" name="aba" value="<?= $aba ?>">
            <label>Mês de trabalho<input type="month" name="mes" required value="<?= $mes ?>"></label>
            <label>Funcionário<select name="pessoa">
                <?php foreach ($itens as $id=>$item): ?><option value="<?= $id ?>" <?= $pessoa===$id?'selected':'' ?>><?= $e($item['nome']) ?> · #<?= $id ?></option><?php endforeach ?>
            </select></label>
            <button class="gein-btn secondary">Consultar</button>
            <a class="gein-btn secondary" href="/rede">Trocar filial</a>
        </form>
        </details>
    </section>
    <nav class="gein-tabs" aria-label="Etapas do fechamento">
        <?php foreach (['equipe'=>'1. Equipe','ponto'=>'2. Ponto','verbas'=>'3. Verbas','folha'=>'4. Valores','fechar'=>'5. Fechar'] as $k=>$titulo): ?>
            <a class="gein-tab-btn <?= $aba===$k?'active':'' ?>" <?= $aba===$k?'aria-current="page"':'' ?> href="<?= $link($k) ?>"><?= $titulo ?></a>
        <?php endforeach ?>
    </nav>
    <?php if ($aba==='equipe' && $r): ?>
        <section class="gein-card">
            <h2><?= $e($r['nome']) ?> · <?= date('m/Y',strtotime($mes.'-01')) ?></h2>
            <?php if ($fechada): ?>
                <p><?= isset($r['liquido'])?'Salário do mês · '.$reais($cfg['salario']):'Somente ponto' ?></p>
                <a class="gein-btn" href="<?= $link('folha') ?>">Ver demonstrativo</a>
            <?php else: ?>
            <?php if ($ficha): ?><details><summary>Conferir dados do departamento pessoal neste mês</summary>
            <p>Use como referência para preencher a folha. Confira férias e afastamentos nas abas Ponto e Verbas.</p>
            <?php foreach ($ficha as $item): ?><p><?= \App\Models\PessoalModel::TIPOS[$item['tipo']] ?> · <?= $e($item['descricao']) ?> · <?= date('d/m/Y',strtotime($item['inicio'])) ?>
            <?= $item['fim']?' até '.date('d/m/Y',strtotime($item['fim'])):'' ?>
            <?= $item['valor']!==null?$reais((int)round((float)$item['valor']*100)):'' ?></p><?php endforeach ?></details><?php endif ?>
            <p>Escolha quem recebe por esta filial. Para quem trabalha em mais de uma unidade, confira a divisão com a contabilidade para evitar pagamento em dobro.</p>
            <form method="post" action="/ponto/folha" class="gein-form-stack" id="folha-dados">
                <?php $campos() ?>
                <input type="hidden" name="acao" value="salvar">
                <label>Participação neste mês<select name="modo" required>
                    <option value="">Escolha uma opção</option>
                    <option value="folha" <?= isset($cfg['salario'])?'selected':'' ?>>Calcular salário nesta filial</option>
                    <option value="ponto" <?= ($cfg['modo'] ?? '')==='ponto'?'selected':'' ?>>Somente ponto, sem salário nesta folha</option>
                </select></label>
                <fieldset id="folha-salario">
                    <div class="ponto-filtros">
                        <label>Salário mensal integral (R$)<input required inputmode="decimal" name="salario" placeholder="Ex. 2500,00" value="<?= isset($cfg['salario'])?number_format($cfg['salario']/100,2,',',''):'' ?>"></label>
                        <label>Divisor mensal em horas<input required type="number" min="1" max="744" name="divisor" placeholder="Ex. 220" value="<?= $cfg['divisor'] ?? '' ?>"></label>
                        <label>Entrada prevista<input required type="time" name="entrada" value="<?= $e($cfg['entrada'] ?? '') ?>"></label>
                    </div>
                    <p>Use o valor devido neste mês. Confira a <a href="/ponto/horas#horas-jornada">jornada da pessoa</a> e o divisor contratual.</p>
                    <details>
                        <summary>Adicionais, tolerância e descontos</summary>
                        <div class="ponto-filtros">
                            <?php foreach (['extra'=>['Extra (%)',5000],'noturno'=>['Noturno (%)',2000],'percentual'=>['Adicional sobre o salário (%)',0],'adicional'=>['Outros adicionais tributáveis (R$)',0],'desconto'=>['Outros descontos (R$)',0]] as $k=>[$rotulo,$padrao]): ?>
                                <label><?= $rotulo ?><input name="<?= $k ?>" required inputmode="decimal" value="<?= number_format(($cfg[$k] ?? $padrao)/100,2,',','') ?>"></label>
                            <?php endforeach ?>
                            <label>Tolerância na entrada (min)<input type="number" min="0" max="120" name="tolerancia" value="<?= $cfg['tolerancia'] ?? 0 ?>"></label>
                            <label>Observação<input name="nota" maxlength="255" value="<?= $e($cfg['nota'] ?? '') ?>" placeholder="Ex. Comissão do mês"></label>
                        </div>
                    </details>
                    <details <?= !str_starts_with($mes,'2026')?'open':'' ?>>
                        <summary>INSS e imposto de renda</summary>
                        <p><?= str_starts_with($mes,'2026')?'Para estimar pelas tabelas de 2026, deixe os dois valores em branco. A estimativa considera um único vínculo e o melhor desconto entre o simplificado e INSS mais dependentes.':'Informe os valores conferidos pela contabilidade. A estimativa automática está disponível para 2026.' ?></p>
                        <div class="ponto-filtros">
                            <label>Dependentes<input type="number" min="0" max="50" name="dependentes" value="<?= $cfg['dependentes'] ?? 0 ?>"></label>
                            <?php foreach (['inss'=>'INSS','irrf'=>'IRRF'] as $k=>$nome): ?>
                                <label><?= $nome ?> conferido (R$)<input name="<?= $k ?>" inputmode="decimal" <?= !str_starts_with($mes,'2026')?'required':'' ?> value="<?= isset($cfg[$k])?number_format($cfg[$k]/100,2,',',''):'' ?>"></label>
                            <?php endforeach ?>
                        </div>
                    </details>
                </fieldset>
                <button class="gein-btn">Salvar e conferir o ponto →</button>
            </form>
            <script>
            (() => {
                const form=document.querySelector('#folha-dados');
                const grupo=form.querySelector('fieldset');
                const exibir=()=>grupo.disabled=grupo.hidden=form.elements.modo.value!=='folha';
                form.elements.modo.onchange=exibir;
                form.addEventListener('invalid',ev=>{const d=ev.target.closest('details');if(d)d.open=true;},true);
                exibir();
            })();
            </script>
            <?php endif ?>
        </section>
    <?php elseif ($aba==='fechar'): ?>
        <section class="gein-card">
            <h2>Total da filial · <?= $e($filial) ?></h2>
            <div class="jornada-totais">
                <?php foreach (['bruto'=>'Bruto','descontos'=>'Descontos','liquido'=>'Líquido'] as $k=>$nome): ?>
                    <div><?= $nome ?><strong><?= $reais($resumo['totais'][$k]) ?></strong></div>
                <?php endforeach ?>
            </div>
            <p>Somente pessoas com salário configurado entram no total. O fechamento é interno e não envia pagamentos nem eventos ao eSocial.</p>
            <a class="gein-btn secondary" href="/ponto/folha?mes=<?= $mes ?>&amp;csv=1">Baixar folha da filial em CSV</a>
            <?php if (isset($resumo['totais']['fgts'])): ?>
                <p>Depósitos de FGTS <?= $reais($resumo['totais']['fgts']) ?> · Multas <?= $reais($resumo['totais']['multa']) ?></p>
            <?php endif ?>
            <?php if (array_column($itens,'liquido')): ?><a target="_blank" rel="noopener" class="gein-btn secondary" href="/ponto/folha?mes=<?= $mes ?>&amp;holerite=todos">Holerites da filial</a><?php endif ?>
            <div data-paginar="5">
            <?php foreach ($itens as $id=>$item): ?>
                <article><div><strong><?= $e($item['nome']) ?></strong>
                    <p><?= isset($item['liquido'])?$reais($item['liquido']):($item['cfg']?'Somente ponto':'Falta configurar') ?></p>
                    <?php if (!empty($item['pendencias'])): ?><p><?= $e($item['pendencias'][0]) ?></p><?php endif ?>
                </div><a class="gein-btn secondary" href="<?= $link(!$item['cfg']?'equipe':(!empty($item['pendencias'])?'ponto':'folha'),$id) ?>">Conferir</a></article>
            <?php endforeach ?>
            </div>
            <?php if ($fechada): ?>
                <details><summary>Reabrir para corrigir</summary>
                    <form method="post" action="/ponto/folha" data-confirm="Reabrir este mês para permitir correções?">
                        <?php $campos() ?><input type="hidden" name="acao" value="reabrir"><input type="hidden" name="id" value="<?= $resumo['fechado'] ?>">
                        <label>Motivo da reabertura<input name="motivo" maxlength="255" required></label>
                        <button class="gein-btn">Reabrir mês</button>
                    </form>
                </details>
            <?php elseif ($resumo['pendencias']): ?>
                <p role="status"><?= $e($resumo['pendencias'][0]) ?></p>
            <?php elseif ($mes>=date('Y-m')): ?><p>Você poderá fechar após o último dia do mês.</p>
            <?php else: ?>
                <form method="post" action="/ponto/folha" data-confirm="Fechar a folha e bloquear alterações no ponto até o fim deste mês?">
                    <?php $campos() ?><input type="hidden" name="acao" value="fechar">
                    <label class="folha-check"><input type="checkbox" name="conferido" required value="1"> Conferi equipe, horários, adicionais e descontos com a contabilidade.</label>
                    <button class="gein-btn">Fechar mês da filial</button>
                </form>
            <?php endif ?>
            <details><summary>Histórico da filial</summary>
                <?php foreach ($historico as $h): ?><p><a href="/ponto/folha?aba=fechar&amp;mes=<?= $h['mes'] ?>"><?= $h['mes'] ?></a> · Fechado em <?= $h['fechado_em'] ?> por #<?= $h['autor'] ?>
                <?php if ($h['reaberto_em']): ?> · Reaberto em <?= $h['reaberto_em'] ?> por #<?= $h['reaberto_por'] ?> · <?= $e($h['motivo']) ?><?php endif ?></p><?php endforeach ?>
            </details>
        </section>
    <?php elseif (!isset($r['liquido'])): ?>
        <section class="gein-card"><p><?= $cfg?'Somente ponto neste mês. Consulte as horas no banco.':'Escolha uma pessoa e configure a remuneração deste mês.' ?></p>
        <a class="gein-btn" href="<?= $cfg?'/ponto/horas':$link('equipe') ?>"><?= $cfg?'Ver banco de horas':'Configurar equipe' ?></a>
        <a class="gein-btn secondary" href="<?= $link('fechar') ?>">Conferir filial</a></section>
    <?php elseif ($aba==='verbas'): ?>
        <?php require __DIR__.'/verbas.php' ?>
    <?php elseif ($aba==='ponto'): ?>
        <section class="gein-card">
            <h2><?= $e($r['nome']) ?> · Conferir marcações</h2>
            <p>Para dias previstos sem entrada, escolha falta, abono ou folga. Só a falta desconta as horas previstas. O atraso aparece para conferência, sem novo desconto além da diferença no banco.</p>
            <?php if ($r['pendencias']): ?><p class="central-aviso"><?= $e($r['pendencias'][0]) ?></p><?php endif ?>
            <form method="post" action="/ponto/folha">
                <?php $campos() ?><input type="hidden" name="acao" value="salvar">
                <div data-paginar="5">
                <?php foreach ($r['dias'] as $dia=>$v): ?>
                    <article>
                        <strong><?= date('d/m',strtotime($dia)) ?> · <?= $horas($v['previsto']) ?> previstos</strong>
                        <?php if (in_array($v['situacao'],['revisar','abono','folga','falta'],true)): ?>
                            <select aria-label="Ausência em <?= $dia ?>" name="ausencias[<?= $dia ?>]" <?= $fechada?'disabled':'' ?>>
                                <?php foreach (['revisar'=>'Escolha o motivo','falta'=>'Falta com desconto','abono'=>'Ausência abonada','folga'=>'Folga ou feriado'] as $k=>$nome): ?><option value="<?= $k ?>" <?= $v['situacao']===$k?'selected':'' ?>><?= $nome ?></option><?php endforeach ?>
                            </select>
                        <?php else: ?>
                            <p><?= $v['situacao'] ?> · Trabalho <?= $horas($v['liquido']) ?> · Pausas <?= $horas($v['descanso']) ?> · Atraso <?= $horas($v['tarde']) ?> · Extras <?= $horas($v['extra']) ?></p>
                        <?php endif ?>
                    </article>
                <?php endforeach ?>
                </div>
                <p>Para férias ou desligamento, salve o ponto e abra a aba Verbas. O sistema revisará os dias afetados.</p>
                <?php if (!$fechada): ?><button class="gein-btn">Salvar e conferir valores →</button><?php endif ?>
            </form>
            <a class="gein-btn secondary" href="/ponto/horas#horas-jornada">Consultar jornada</a>
        </section>
    <?php else: ?>
        <section class="gein-card">
            <h2><?= $e($r['nome']) ?> · <?= $e($filial) ?></h2>
            <?php if ($r['pendencias']): ?><p class="central-aviso"><?= $e($r['pendencias'][0]) ?> <a href="<?= $link('ponto') ?>">Revisar</a></p><?php endif ?>
            <p>Trabalho <?= $horas($r['trabalho']) ?> · Atrasos <?= $horas($r['atraso']) ?> · Extras para o banco <?= $horas($r['banco']) ?></p>
            <?php [$mais,$menos]=\App\Services\VerbasFolha::linhas($r); ?>
            <h3>Proventos</h3>
            <?php foreach ($mais+['Bruto'=>$r['bruto']] as $nome=>$valor): ?>
                <div class="folha-linha"><span><?= $e($nome) ?></span><strong><?= $reais($valor) ?></strong></div>
            <?php endforeach ?>
            <h3>Descontos</h3>
            <?php foreach ($menos+['Total de descontos'=>$r['descontos'],'Líquido'=>$r['liquido']] as $nome=>$valor): ?>
                <div class="folha-linha"><span><?= $e($nome) ?></span><strong><?= $reais($valor) ?></strong></div>
            <?php endforeach ?>
            <?php if (isset($r['verbas'])): ?>
                <p>FGTS sobre <?= $reais($r['verbas']['baseFgts']) ?> · <?= $r['verbas']['taxa'] ?>% · Depósito <?= $reais($r['fgts']) ?> · Multa <?= $reais($r['multa']) ?></p>
            <?php endif ?>
            <p><?= $e($cfg['nota']) ?></p>
            <?php if (!$fechada): ?><a class="gein-btn secondary" href="<?= $link('verbas') ?>">Configurar FGTS, férias, 13º e rescisão</a><?php endif ?>
            <a class="gein-btn secondary" target="_blank" rel="noopener" href="<?= $link('folha') ?>&amp;holerite=individual">Abrir holerite</a>
            <details><summary>Como os valores foram calculados?</summary>
                <p>Salário dividido por <?= $cfg['divisor'] ?> horas. Extras fora do banco recebem a hora mais <?= $cfg['extra']/100 ?>%. O adicional noturno usa <?= $cfg['noturno']/100 ?>% entre 22h e 5h, em unidades de 52min30, sem pausas.</p>
                <p>Confira com a contabilidade as regras específicas da categoria, o descanso semanal, as prorrogações e os reflexos de adicionais antes de fechar.</p>
            </details>
            <a class="gein-btn" href="<?= $link('fechar') ?>">Conferir total da filial →</a>
        </section>
    <?php endif ?>
</div>
<script defer src="/assets/js/paginacao-ponto.js"></script>
