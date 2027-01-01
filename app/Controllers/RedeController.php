<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth,Controller,Database,Session,LimitePlano};
use App\Models\{EstoqueModel,RedeModel};
use DomainException;

final class RedeController extends Controller
{
    private function dados(): array
    {
        $d=$this->input();
        if (!Session::verifyCsrf($d['csrf'] ?? null)) throw new DomainException('Atualize a página e tente novamente.');
        return $d;
    }

    public function index(): void
    {
        $rede=new RedeModel();
        $inicio=(string)($_GET['inicio'] ?? date('Y-m-01'));
        $fim=(string)($_GET['fim'] ?? date('Y-m-d'));
        $uo=Auth::unidade();
        $unidades=$rede->permitidas(Auth::user());
        $dados=compact('inicio','fim','uo','unidades');
        if (Auth::isDono()) {
            $dados['equipe']=$rede->equipe();
            $dados['acessos']=$rede->acessos();
            $dados['cargos']=$rede->cargos();
            $dados['prazos']=$rede->prazos();
            $dados['alteracoes']=$rede->alteracoes();
            $dados['perfisUo']=[];
            foreach ((new \App\Models\PerfilModel())->all() as $perfil) {
                if (!in_array($perfil['codigo'],['admin','suporte_gein','dono'],true))
                    $dados['perfisUo'][$perfil['codigo']]=['nome'=>$perfil['nome'],'regras'=>$perfil['permissoes_matriz']];
            }
            $plano=(new \App\Models\RecursosModel())->plano();
            $dados['liberados']=array_values(array_filter(array_keys(\App\Models\RecursosModel::MODULOS),
                fn($k)=>\App\Models\RecursosModel::permite($plano,$k)));
            $dados['historico']=$rede->unidades(true);
            $dados['resumo']=Auth::can('relatorios') ? $rede->relatorio($inicio,$fim) : [];
            $dados['itens']=Auth::canEdit('estoque') ? (new EstoqueModel())->all() : [];
            $dados['movimentos']=Auth::can('estoque') ? $rede->transferencias() : [];
            $dados['chamados']=$rede->chamados(false);
        }
        if ($this->wantsJson()) {
            $this->json(['data'=>$dados]);
            return;
        }
        $this->render('rede/index',$dados+['title'=>'Unidades da rede']);
    }

    public function salvar(): void
    {
        $d=$this->dados();
        $rede=new RedeModel();
        $acao=$d['acao'] ?? '';
        if ($acao==='trocar') {
            $uo=(int)($d['uo'] ?? -1);
            $rede->ativar(Auth::user(),$uo);
            Session::set('uo',$uo);
            $this->redirect('/rede','success','Unidade selecionada.');
            return;
        }
        if (!Auth::isDono()) throw new LimitePlano('Somente o dono pode administrar a rede.');
        switch ($acao) {
            case 'transferir':
                if (!Auth::canEdit('estoque') || (int)($d['origem'] ?? -1)!==Auth::unidade()) {
                    throw new DomainException('Confira a unidade selecionada e o acesso ao estoque.');
                }
                $rede->transferir((int)($d['destino'] ?? -1),(int)($d['item'] ?? 0),(string)($d['quantidade'] ?? ''),
                    (string)($d['operacao'] ?? ''),Auth::id());
                break;
            case 'acesso':
                $tipo=$d['tipo'] ?? '';
                $destino=filter_var($d['uo'] ?? null,FILTER_VALIDATE_INT);
                if ($destino===false) throw new DomainException('Confira a unidade.');
                if (in_array($tipo,['cargo','excluir_cargo'],true)) {
                    $rede->cargo($destino,(string)($d['nome_cargo'] ?? ''),$d['modulos'] ?? [],$tipo==='excluir_cargo'?(int)($d['cargo_id'] ?? 0):0);
                } elseif ($tipo==='lote') {
                    $rede->lote($d['pessoas'] ?? [],$d['unidades'] ?? [],$d['modulos'] ?? [],Auth::id(),(string)($d['ate'] ?? ''));
                } else $rede->acesso((int)($d['usuario'] ?? 0),(int)($d['uo'] ?? -1),(string)($d['tipo'] ?? ''),$d['modulos'] ?? [],Auth::id(),(string)($d['ate'] ?? ''));
                $this->redirect('/rede?unidade='.(int)$d['uo'].'&pessoa='.(int)$d['usuario'].'#permissoes','success','Permissões atualizadas.');
                return;
            case 'chamado':
                $rede->chamado((string)($d['texto'] ?? ''));
                break;
            default: throw new DomainException('Operação inválida.');
        }
        $this->redirect('/rede','success','Alterações registradas.');
    }

    public function plataforma(): void
    {
        header('Cache-Control: no-store');
        $db=Database::connection();
        $dados=['chamados'=>(new RedeModel())->chamados(true)];
        if (\App\Core\Empresas::id()==='principal' && \App\Core\Empresas::ativa()) {
            $painel=new \App\Services\PainelSaas($db,Auth::id());
            $dados['acessosSaas']=$painel->acessos(Auth::isSuperAdmin());
            if (Auth::isSuperAdmin()) {
                $dados['fila']=$db->query('SELECT id,empresa,url,estado,atualizado FROM painel_fila ORDER BY id DESC LIMIT 20')->fetchAll();
                $dados['eventos']=$db->query('SELECT e.*,u.nome FROM painel_eventos e LEFT JOIN usuarios u ON u.id=e.autor ORDER BY e.id DESC LIMIT 40')->fetchAll();
            }
        }
        if (Auth::isSuperAdmin()) {
            if (\App\Core\Empresas::id()==='principal' && \App\Core\Empresas::ativa()) {
                $dados['empresas']=\App\Services\CarteiraEmpresas::resumo();
            }
            $dados['contratos']=$db->query("SELECT l.id,l.nome_fantasia,l.status,l.vencimento,p.nome,p.valor_mensal,
                p.limite_usuarios,(SELECT COUNT(*) FROM usuarios u WHERE u.lojista_id=l.id AND u.ativo=1) licencas,
                (SELECT COUNT(*) FROM filiais f WHERE f.lojista_id=l.id AND f.ativa=1) filiais
                FROM lojistas l LEFT JOIN planos p ON p.id=l.plano_id ORDER BY l.nome_fantasia")->fetchAll(\PDO::FETCH_ASSOC);
            $dados['suporte']=$db->query("SELECT id,nome,email,ativo FROM usuarios WHERE perfil='suporte_gein'")->fetchAll(\PDO::FETCH_ASSOC);
        }
        if ($this->wantsJson()) {
            $this->json(['data'=>$dados]);
            return;
        }
        $this->render('rede/plataforma',$dados+['title'=>'Gestão da plataforma']);
    }

    public function saas(): void
    {
        if (\App\Core\Empresas::id()!=='principal' || !\App\Core\Empresas::ativa()) {
            throw new LimitePlano('Gestão disponível somente no domínio principal.');
        }
        $d=$this->dados();
        $painel=new \App\Services\PainelSaas(Database::connection(),Auth::id());
        if (($d['acao'] ?? '')==='consultar' && Auth::role()==='suporte_gein') {
            header('Cache-Control: no-store');
            $dados=$painel->diagnostico((int)$d['acesso']);
            $this->render('rede/diagnostico',['title'=>'Diagnóstico supervisionado','diagnostico'=>$dados]);
            return;
        }
        if (!Auth::isSuperAdmin()) throw new LimitePlano('Ação restrita à administração central.');
        $painel->administrar($d);
        $this->redirect('/plataforma','success',in_array($d['acao'],['cadastrar','dominio'],true)
            ? 'Solicitação enviada à fila de provisionamento.' : 'Alteração registrada.');
    }

    public function atender(): void
    {
        $d=$this->dados();
        $acao=$d['acao'] ?? '';
        $db=Database::connection();
        if ($acao==='responder') {
            (new RedeModel())->chamado((string)($d['texto'] ?? ''),Auth::id(),(int)($d['id'] ?? 0));
        } elseif (!Auth::isSuperAdmin()) {
            throw new LimitePlano('Ação restrita à administração da plataforma.');
        } elseif ($acao==='suporte') {
            $email=trim((string)($d['email'] ?? ''));
            $nome=trim((string)($d['nome'] ?? ''));
            $senha=(string)($d['senha'] ?? '');
            if (!$nome || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($senha)<12) {
                throw new DomainException('Informe nome, e-mail e senha com pelo menos 12 caracteres.');
            }
            $q=$db->prepare("INSERT IGNORE INTO usuarios(nome,email,senha,perfil,ativo) VALUES (?,?,?,'suporte_gein',1)");
            $q->execute([$nome,$email,password_hash($senha,PASSWORD_DEFAULT)]);
            if (!$q->rowCount()) throw new DomainException('E-mail já utilizado.');
        } elseif ($acao==='alternar') {
            $db->prepare("UPDATE usuarios SET ativo=1-ativo WHERE id=? AND perfil='suporte_gein'")->execute([(int)$d['id']]);
        } else throw new DomainException('Operação inválida.');
        $this->redirect('/plataforma','success','Atualização registrada.');
    }
}
