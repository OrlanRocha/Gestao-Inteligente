<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth,Controller,Session};
use App\Models\{FolhaModel,RedeModel};
use DomainException;

final class FolhaController extends Controller
{
    public function index(): void
    {
        header('Cache-Control: private, no-store');
        $mes=FolhaModel::mes($_GET['mes'] ?? date('Y-m',strtotime('first day of last month')));
        $filial=(new RedeModel())->unidades(true)[Auth::unidade()] ?? 'Unidade';
        $model=new FolhaModel();
        $resumo=$model->resumo($mes);
        $historico=$model->historico();
        $pessoa=(int)($_GET['pessoa'] ?? 0);
        if (!isset($resumo['itens'][$pessoa])) $pessoa=array_key_first($resumo['itens']) ?? 0;
        $aba=$_GET['aba'] ?? 'equipe';
        if (!in_array($aba,['equipe','ponto','verbas','folha','fechar'],true)) $aba='equipe';
        if (isset($_GET['holerite'])) {
            $lote=$_GET['holerite']==='todos';
            $id=(int)($_GET['pessoa'] ?? 0);
            $recibos=array_filter($resumo['itens'],static fn($r,$k)=>isset($r['liquido']) && ($lote || $k===$id),ARRAY_FILTER_USE_BOTH);
            if (!$recibos) throw new DomainException('Escolha um funcionário com salário configurado nesta filial.');
            $this->render('ponto/holerite',compact('mes','filial','resumo','recibos'),null);
            return;
        }
        if (isset($_GET['csv'])) {
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="folha-'.Auth::unidade().'-'.$mes.'.csv"');
            $out=fopen('php://output','wb');
            fwrite($out,"\xEF\xBB\xBF");
            $csv=static function(array $linha) use ($out) {
                foreach ($linha as &$v) if (is_string($v) && preg_match('/^\s*[-+=@]/u',$v)) $v="'".$v;
                fputcsv($out,$linha,';','"','');
            };
            $csv(['Mês','Estado','Filial','ID','Funcionário','Faltas','Atraso (min)','Extras pagáveis (min)','Extras no banco (min)','Base','Extras','Noturno','Adicional percentual','Adicionais','Bruto','Faltas R$','INSS','IRRF','Outros descontos','Créditos de férias, 13º e rescisão','Descontos dessas verbas','FGTS','Multa FGTS','Líquido']);
            foreach ($resumo['itens'] as $id=>$r) {
                if (!isset($r['liquido'])) continue;
                $c=$r['cfg'];
                $creditos=$r['verbas']['creditos'] ?? [];
                $salario=array_shift($creditos) ?? $c['salario'];
                $valores=[$salario,$r['valorExtra'],$r['valorNoite'],$r['valorPercentual'],$c['adicional'],$r['bruto'],$r['valorFalta'],$r['inss'],$r['irrf'],$c['desconto'],array_sum($creditos),array_sum($r['verbas']['debitos'] ?? []),$r['fgts'] ?? null,$r['multa'] ?? null,$r['liquido']];
                $csv([$mes,isset($resumo['fechado'])?'Fechada':'Prévia',$filial,$id,$r['nome'],$r['faltas'],round($r['atraso']/60,2),round($r['extras']/60,2),round($r['banco']/60,2),
                    ...array_map(static fn($v)=>$v===null?'':number_format($v/100,2,',',''),$valores)]);
            }
            fclose($out);
            return;
        }
        $ficha=[];
        if (!isset($resumo['fechado']) && Auth::can('pessoal')) {
            foreach ((new \App\Models\PessoalModel())->lista($pessoa) as $evento) {
                if (!$evento['cancelado'] && Auth::can('dp_'.$evento['tipo']) && !in_array($evento['tipo'],['documentos','cursos'],true)
                    && $evento['inicio']<=date('Y-m-t',strtotime($mes.'-01')) && (!$evento['fim'] || $evento['fim']>=$mes.'-01')) $ficha[]=$evento;
            }
        }
        $this->render('ponto/folha',compact('ficha','mes','filial','resumo','historico','pessoa','aba')+['title'=>'Fechamento e folha']);
    }

    public function salvar(): void
    {
        $d=$this->input();
        if (!Session::verifyCsrf($d['csrf'] ?? null) || (string)($d['_uo'] ?? '')!==(string)Auth::unidade()) {
            throw new DomainException('Confira a unidade e atualize a tela.');
        }
        $mes=FolhaModel::mes($d['mes'] ?? '');
        $url='/ponto/folha?mes='.$mes.'&pessoa='.(int)($d['pessoa'] ?? 0);
        try {
            (new FolhaModel())->gravar($d,Auth::id());
        } catch (DomainException $erro) {
            $this->redirect($url.'&aba='.(in_array($d['aba'] ?? '',['ponto','verbas','fechar'],true)?$d['aba']:'equipe'),'error',$erro->getMessage());
            return;
        }
        $aba=$d['acao']==='salvar' ? (in_array($d['aba'] ?? '',['ponto','verbas'],true)?'folha':'ponto') : 'fechar';
        $this->redirect($url.'&aba='.$aba,'success',match ($d['acao']) {
            'fechar'=>'Mês fechado. A folha foi guardada no histórico.',
            'reabrir'=>'Mês reaberto. Confira os valores antes de fechar novamente.',
            default=>'Dados salvos para este mês.'
        });
    }
}
