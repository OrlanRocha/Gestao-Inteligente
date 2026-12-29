<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Models\{PontoModel,JornadaModel,RedeModel};
use App\Models\UserModel;
use InvalidArgumentException;

class PontoController extends Controller
{
    public function __construct(
        private readonly PontoModel $ponto = new PontoModel(),
        private readonly UserModel $users = new UserModel()
    ) {
    }

    public function index(): void
    {
        $registros = $this->ponto->todos();
        $abertos = $this->ponto->abertos();

        if ($this->wantsJson()) {
            $this->json([
                'data' => $registros,
                'abertos' => $abertos,
            ]);
            return;
        }

        $this->render('ponto/index', [
            'title' => 'Marcação de Ponto',
            'registros' => $registros,
            'abertos' => $abertos,
            'colaboradores' => $this->users->ativos(),
        ]);
    }

    private function dados(): array
    {
        $input=$this->input();
        if (!Session::verifyCsrf($input['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)
            || (string)($input['_uo'] ?? $_SERVER['HTTP_X_GEIN_UO'] ?? '') !== (string)Auth::unidade()) {
            throw new \DomainException('Atualize a página e confira a unidade antes de registrar o ponto.');
        }
        return $input;
    }

    private function horario(string $valor): string
    {
        $valor=str_replace('T',' ',trim($valor));
        if ($valor==='') return date('Y-m-d H:i:s');
        if (strlen($valor)===16) $valor.=':00';
        $data=\DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$valor);
        if (!$data || $data->format('Y-m-d H:i:s')!==$valor || $data->getTimestamp()>time()) {
            throw new \DomainException('Confira a data e a hora. O ponto precisa ser registrado até o horário atual.');
        }
        return $valor;
    }

    public function abrir(): void
    {
        $input = $this->dados();
        $colaborador = (int) ($input['colaborador_id'] ?? Auth::id() ?? 0);
        $inicio = $this->horario((string) ($input['inicio'] ?? ''));
        $observacao = trim((string) ($input['observacao'] ?? ''));

        if (mb_strlen($observacao)>255) throw new InvalidArgumentException('Use até 255 caracteres na observação.');
        if ($colaborador <= 0 || !in_array($colaborador,array_map('intval',array_column($this->users->ativos(),'id')),true)) {
            throw new InvalidArgumentException('Selecione um colaborador válido.');
        }

        $id = $this->ponto->abrir([
            'colaborador_id' => $colaborador,
            'inicio' => $inicio,
            'observacao' => $observacao,
        ]);

        if ($this->wantsJson()) {
            $this->json([
                'message' => 'Ponto aberto com sucesso.',
                'id' => $id,
            ], 201);
            return;
        }

        $this->redirect('/ponto', 'success', 'Turno iniciado com sucesso!');
    }

    public function pausa(array $params): void
    {
        $d=$this->dados();
        $acao=$d['acao'] ?? '';
        if (!in_array($acao,['intervalo','pausa','voltar'],true)) throw new InvalidArgumentException('Escolha uma opção de pausa.');
        $this->ponto->marcar((int)$params['id'],$acao,date('Y-m-d H:i:s'),Auth::id());
        $mensagem=$acao==='voltar'?'Volta registrada. O relógio voltou a contar.':'Pausa iniciada. Ao voltar, toque em Retomar trabalho.';
        if ($this->wantsJson()) {
            $this->json(['message'=>$mensagem]);
            return;
        }
        $this->redirect('/ponto','success',$mensagem);
    }

    public function configurar(): void
    {
        $d=$this->dados();
        (new JornadaModel())->configurar($d,Auth::id());
        $this->redirect('/ponto/horas','success',$d['acao']==='jornada'?'Jornada registrada.':'Banco de horas atualizado.');
    }

    public function horas(): void
    {
        $unidades=(new RedeModel())->unidades(true);
        if (!Auth::isDono()) $unidades=array_intersect_key($unidades,[Auth::unidade()=>true]);
        $filial=(string)($_GET['filial'] ?? Auth::unidade());
        $selecao=$filial==='todas' ? $unidades : array_intersect_key($unidades,[$filial=>true]);
        if (!$selecao) throw new InvalidArgumentException('Escolha uma filial disponível.');
        $inicio=$_GET['inicio'] ?? date('Y-m-01');
        $fim=$_GET['fim'] ?? date('Y-m-d');
        $pessoa=(int)($_GET['pessoa'] ?? 0);
        $modelo=new JornadaModel();
        $equipe=$this->users->ativos();
        $relatorio=$modelo->relatorio($selecao,$inicio,$fim,$pessoa);
        if ($this->wantsJson()) {
            $this->json(['data'=>$relatorio]);
            return;
        }
        if (($_GET['formato'] ?? '')==='csv') {
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="horas-'.$inicio.'-'.$fim.'.csv"');
            $out=fopen('php://output','wb');
            fwrite($out,"\xEF\xBB\xBF");
            $linha=static function(array $dados) use ($out): void {
                foreach ($dados as &$v) {
                    if (is_string($v) && preg_match('/^[\s]*[=+@-]/u',$v)) $v="'".$v;
                }
                fputcsv($out,$dados,';','"','');
            };
            $linha(['Filial','Funcionário','ID','Dia da entrada','Turnos abertos','Previsto (min)','Pausas (min)','Trabalho (min)','Extras (min)','Extras fora do banco (min)','Ajustes (min)','Movimento (min)','Saldo (min)']);
            $min=static fn($s)=>$s===null?'':round($s/60,2);
            foreach ($relatorio as $r) {
                $base=[$r['filial'],$r['nome'],$r['id']];
                $linha([...$base,'Saldo anterior','','','','','','','','',$min($r['anterior'])]);
                foreach ($r['dias'] as $dia=>$v) {
                    $linha([...$base,$dia,$v['abertos'],$min($v['previsto']),$min($v['pausas']),$min($v['liquido']),
                        $min($v['extras']),$min($v['separado']),array_sum(array_column($v['ajustes'],'minutos')),$min($v['movimento']),$min($v['saldo'])]);
                }
            }
            fclose($out);
            return;
        }
        $pessoas=array_column($equipe,'nome','id');
        if (Auth::isDono()) $pessoas+=array_column((new RedeModel())->equipe(),'nome','id');
        foreach ($relatorio as $r) $pessoas[$r['id']]=$r['nome'];
        asort($pessoas);
        $escalas=Auth::isDono()?$modelo->escalas():[];
        $this->render('ponto/horas',compact('unidades','filial','inicio','fim','equipe','pessoas','pessoa','relatorio','escalas')+
            ['title'=>'Banco de horas e extras']);
    }

    public function encerrar(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Registro de ponto inválido.');
        }

        $input = $this->dados();
        $fim = $this->horario((string) ($input['fim'] ?? ''));
        $this->ponto->encerrar($id, $fim);

        if ($this->wantsJson()) {
            $this->json(['message' => 'Ponto encerrado com sucesso.']);
            return;
        }

        $this->redirect('/ponto', 'success', 'Turno encerrado com sucesso!');
    }
}
