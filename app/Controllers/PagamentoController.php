<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth,Controller,Database,Session};
use App\Pagamentos\{Cobrancas,Configuracao,Regua};
use DomainException;

final class PagamentoController extends Controller
{
    private function entrada(): array
    {
        $d = $this->input();
        if (!Session::verifyCsrf($d['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            throw new DomainException('Sessão inválida. Atualize a página.');
        }
        return $d;
    }

    private function loja(): int
    {
        return (int)Database::connection()->query('SELECT lojista_id FROM empresa ORDER BY id LIMIT 1')->fetchColumn();
    }

    private function conta(): string
    {
        if (!in_array(Auth::role(),['admin','dono'],true)) {
            throw new DomainException('Acesso restrito ao responsável pela conta.');
        }
        if (Auth::isSuperAdmin() || ($_GET['escopo'] ?? '')==='plataforma') {
            if (!Auth::isSuperAdmin()) {
                throw new DomainException('Acesso restrito à administração da plataforma.');
            }
            return 'plataforma';
        }
        return 'loja_'.$this->loja();
    }

    public function ciclo(): void
    {
        $d=$this->entrada();
        $acao=(string)($d['acao'] ?? '');
        if (!in_array(Auth::role(),['admin','dono'],true) || !in_array($acao,['downgrade','cancelar','desfazer'],true)) {
            throw new DomainException('Operação restrita ao responsável.');
        }
        $g=new Cobrancas(Database::connection());
        if ($acao==='cancelar' && !empty($d['contrato'])) {
            $g->programarEncerramento($this->loja(),(string)$d['contrato']);
        } else {
            $g->agendar($this->loja(),$acao,(int)($d['plano_id'] ?? 0));
        }
        $this->redirect('/meu-plano','success',$acao==='desfazer'?'Agendamento removido.':'Alteração agendada para o fim da vigência.');
    }

    public function beneficio(): void
    {
        if (!Auth::isSuperAdmin()) throw new DomainException('Acesso restrito.');
        $d=$this->entrada();
        $g=new Cobrancas(Database::connection());
        switch ($d['acao'] ?? '') {
            case 'teste':
                $g->agendar((int)($d['loja'] ?? 0),'teste',(int)($d['dias'] ?? 0));
                break;
            case 'cupom':
                $g->promocao((string)($d['codigo'] ?? ''),(int)($d['percentual'] ?? 0),(string)($d['validade'] ?? ''));
                break;
            case 'desativar':
                $g->desativarCupom((string)($d['codigo'] ?? ''));
                break;
            default:
                throw new DomainException('Operação inválida.');
        }
        $this->redirect('/pagamentos/central?escopo=plataforma','success','Benefício atualizado.');
    }

    public function regua(): void
    {
        if (!Auth::isSuperAdmin()) throw new DomainException('Acesso restrito.');
        (new Regua(Database::connection()))->configurar($this->entrada());
        $this->redirect('/pagamentos/central?escopo=plataforma','success','Régua de cobrança atualizada.');
    }

    public function central(): void
    {
        $db = Database::connection();
        $conta = $this->conta();
        $ambiente = Configuracao::obter($db,$conta)['ambiente'];
        $inicio = (string)($_GET['inicio'] ?? date('Y-m-01'));
        $fim = (string)($_GET['fim'] ?? date('Y-m-d'));
        $dados = (new Cobrancas($db))->central($conta,$ambiente,$inicio,$fim);
        if ($conta==='plataforma') $dados+=(new Regua($db))->painel()+(new Cobrancas($db))->indicadores();
        $this->render('pagamentos/central',$dados+compact('conta','ambiente','inicio','fim')+['title'=>'Central financeira']);
    }

    public function painel(): void
    {
        $db = Database::connection();
        $conta = $this->conta();
        $o = Configuracao::obter($db,$conta);
        $stmt = $db->prepare('SELECT chave,descricao,valor,estado,canal,ambiente,limite,motivo,alvo,liquidado_em,
            (SELECT r.estado FROM gateway_reembolsos r WHERE r.chave=gateway_cobrancas.chave AND r.estado<>\'confirmado\' LIMIT 1) AS reembolso,
            (SELECT COALESCE(SUM(r.valor),0) FROM gateway_reembolsos r WHERE r.chave=gateway_cobrancas.chave AND r.estado=\'confirmado\') AS devolvido
            FROM gateway_cobrancas WHERE conta=? ORDER BY criado DESC LIMIT 50');
        $stmt->execute([$conta]);
        $lista = $stmt->fetchAll();
        $ev = $db->prepare('SELECT topico,ambiente,pagamento,estado,tentativas,criado_em FROM gateway_eventos WHERE conta=? ORDER BY criado_em DESC LIMIT 15');
        $ev->execute([$conta]);
        $this->render('pagamentos/config',['title'=>'Pagamentos','o'=>$o,'lista'=>$lista,'eventos'=>$ev->fetchAll()]);
    }

    public function reembolsar(): void
    {
        $d = $this->entrada();
        $conta = $this->conta();
        $estado = (new Cobrancas(Database::connection()))->solicitarReembolso((string)($d['chave'] ?? ''),$conta,Auth::id(),$d['valor'] ?? null,$d['operacao'] ?? null);
        $msg = match ($estado) {
            'confirmado'=>'Devolução confirmada. Confira o extrato.',
            'revisao'=>'Reembolso em revisão. Confira no Mercado Pago.',
            default=>'Reembolso registrado. Aguardando confirmação do Mercado Pago.',
        };
        $this->redirect('/pagamentos'.($conta==='plataforma'?'?escopo=plataforma':''),$estado==='revisao'?'error':'success',$msg);
    }

    public function recorrencia(): void
    {
        $d = $this->entrada();
        $g = new Cobrancas(Database::connection());
        $loja = $this->loja();
        $acao = $d['acao'] ?? '';
        if ($acao==='criar') {
            $g->contratar($loja,trim((string)($d['email'] ?? '')));
        } elseif ($acao==='consultar') {
            $r = $g->recorrencia($loja) ?? throw new DomainException('Assinatura indisponível.');
            $g->sincronizarContrato($r['chave']);
        } else {
            $g->alterarContrato($loja,(string)($d['chave'] ?? ''),$acao);
        }
        $this->redirect('/meu-plano','success','Consulte o estado da assinatura mensal.');
    }

    public function configurar(): void
    {
        $dados = $this->entrada();
        $db = Database::connection();
        $conta = $this->conta();
        $destino = '/pagamentos'.($conta==='plataforma'?'?escopo=plataforma':'');
        if (($dados['acao'] ?? '')==='testar') {
            try {
                $meios = Configuracao::provedor(Configuracao::obter($db,$conta))->diagnostico();
                $this->redirect($destino,'success','Recebedor confirmado. Meios ativos — '.implode(', ',$meios));
            } catch (\Throwable) {
                $this->redirect($destino,'error','Confira o token, o ID do recebedor, a URL HTTPS e a conexão.');
            }
            return;
        }
        $o = Configuracao::validar($dados);
        if ($o['ativo']) {
            $conf = Configuracao::obter($db,$conta,$o['ambiente']);
            try {
                Configuracao::provedor($conf)->diagnostico();
            } catch (\Throwable) {
                throw new DomainException('Não foi possível confirmar a conta. Confira o servidor e as credenciais antes de ativar.');
            }
        }
        $db->prepare('INSERT INTO gateway_config(conta,opcoes,alterado_por) VALUES (?,?,?)
            ON DUPLICATE KEY UPDATE opcoes=VALUES(opcoes),alterado_por=VALUES(alterado_por)')
            ->execute([$conta,json_encode($o,JSON_THROW_ON_ERROR),Auth::id()]);
        $this->redirect($destino,'success','Configuração de pagamento salva.');
    }

    public function plano(array $params=[]): void
    {
        $d = $this->entrada();
        if (!in_array(Auth::role(),['admin','dono'],true) || (isset($params['id']) && !Auth::isSuperAdmin())) {
            throw new DomainException('Somente o responsável pode contratar o plano.');
        }
        $this->abrir('plano',(int)($params['id'] ?? $this->loja()),$d);
    }

    public function venda(array $params): void
    {
        $d = $this->entrada();
        if (!Auth::canEdit('caixa')) {
            throw new DomainException('Sem permissão de caixa.');
        }
        $this->abrir('venda',(int)$params['id'],$d);
    }

    private function abrir(string $tipo, int $id, array $dados): void
    {
        $chave = (new Cobrancas(Database::connection()))->reservar($tipo,$id,(string)($dados['canal'] ?? ''),(int)($dados['plano_id'] ?? 0),(string)($dados['cupom'] ?? ''));
        if ($this->wantsJson()) {
            $this->json(['url'=>'/pagar/'.$chave]);
            return;
        }
        $this->redirect('/pagar/'.$chave);
    }

    public function pagina(array $params): void
    {
        header('Cache-Control: no-store');
        header('Referrer-Policy: no-referrer');
        $servico = new Cobrancas(Database::connection());
        $c = $servico->obter($params['chave']);
        $erro = '';
        if ($_SERVER['REQUEST_METHOD']==='POST') {
            $d = $this->entrada();
            try {
                if (($d['acao'] ?? '')==='iniciar') {
                    $servico->iniciar($c['chave'],(string)($d['email'] ?? ''));
                } else {
                    $servico->consultar($c['chave']);
                }
            } catch (\Throwable $e) {
                $erro = $e instanceof DomainException ? $e->getMessage() : 'Falha na comunicação. Retome esta mesma cobrança.';
            }
            $c = $servico->obter($params['chave']);
            if ($this->wantsJson()) {
                $this->json(['estado'=>$c['estado'],'agora'=>time(),'vencimento'=>$c['vencimento'],'erro'=>$erro]);
                return;
            }
            if (!$erro) {
                $this->redirect('/pagar/'.$c['chave']);
                return;
            }
        }
        $numeroPedido = '';
        if ($c['finalidade']==='venda' && $c['estado']==='pago') {
            $stmt = Database::connection()->prepare('SELECT numero_pedido FROM pedidoloja WHERE id=?');
            $stmt->execute([$c['alvo']]);
            $numeroPedido = (string)$stmt->fetchColumn();
        }
        $this->render('pagamentos/pagar',compact('c','erro','numeroPedido'),null);
    }

    public function webhook(array $params): void
    {
        try {
            $body = json_decode(file_get_contents('php://input'),true);
            $id = (string)($_GET['data_id'] ?? '');
            $topico = (string)($body['type'] ?? '');
            if (!$topico || (string)($body['data']['id'] ?? '')!==$id) {
                $this->json(['ok'=>false],400);
                return;
            }
            $servico = new Cobrancas(Database::connection());
            $key = $servico->notificar($params['conta'],$params['ambiente'],$id,$_SERVER,$topico);
        } catch (DomainException) {
            $this->json(['ok'=>false],401);
            return;
        } catch (\Throwable) {
            $this->json(['ok'=>false],503);
            return;
        }
        try {
            $servico->evento($key);
            $this->json(['ok'=>true]);
        } catch (\Throwable) {
            $this->json(['ok'=>false],503);
        }
    }
}
