<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Controller,Auth,Session};
use App\Models\{PessoalModel,UserModel,FolhaModel};
use DomainException;

final class PessoalController extends Controller
{
    public function portal(): void
    {
        header('Cache-Control: private, no-store');
        $p=new PessoalModel();
        $id=Auth::id();
        $mes=FolhaModel::mes($_GET['mes'] ?? date('Y-m'));
        $resumo=Auth::can('meu_holerite')?$p->recibo($id,$mes):[];
        if (isset($_GET['imprimir'])) {
            if (!$resumo) throw new DomainException('Holerite indisponível.');
            $filial=Session::get('uo_nome','Unidade');
            $recibos=$resumo['itens'];
            $this->render('ponto/holerite',compact('mes','filial','resumo','recibos'),null);
            return;
        }
        $ponto=$p->ponto($id,$mes);
        $this->render('ponto/portal',compact('mes','resumo','ponto')+['title'=>'Meu portal']);
    }

    public function index(): void
    {
        header('Cache-Control: private, no-store');
        $post=$_SERVER['REQUEST_METHOD']==='POST';
        $d=$post?$_POST:$_GET;
        $abas=array_filter(PessoalModel::TIPOS,fn($k)=>Auth::can('dp_'.$k),ARRAY_FILTER_USE_KEY);
        $aba=$d['aba'] ?? array_key_first($abas);
        if (!isset($abas[$aba])) throw new DomainException('Aba indisponível neste plano ou perfil.');
        $equipe=array_column((new UserModel())->ativos(),'nome','id');
        $id=(int)($d['pessoa'] ?? ($post?0:array_key_first($equipe)));
        if (!isset($equipe[$id])) throw new DomainException('Escolha um funcionário ativo desta unidade em Usuários.');
        $p=new PessoalModel();
        if ($post) {
            if (!Session::verifyCsrf($d['csrf'] ?? null) || !Auth::can('dp_'.$aba,isset($d['cancelar'])?'excluir':'editar') || (int)($d['_uo'] ?? -1)!==Auth::unidade()) throw new DomainException('Confira o acesso e a filial.');
            $url="/pessoal?aba=$aba&pessoa=$id";
            try {
                $pdf=null;
                if (isset($_FILES['arquivo']) && $_FILES['arquivo']['error']!==UPLOAD_ERR_NO_FILE) {
                    $f=$_FILES['arquivo'];
                    if ($aba!=='documentos' || $f['error'] || $f['size']>2000000 || !is_uploaded_file($f['tmp_name'])) throw new DomainException('Confira o PDF de até 2 MB.');
                    $pdf=file_get_contents($f['tmp_name']);
                }
                $p->salvar($id,$aba,$d,Auth::id(),$pdf);
            } catch (DomainException $e) {
                $this->redirect($url,'error',$e->getMessage());
                return;
            }
            $this->redirect($url,'success','Registro atualizado.');
            return;
        }
        if (isset($d['arquivo']) && $aba==='documentos') {
            $pdf=$p->arquivo($id,(int)$d['arquivo']);
            header('Content-Type: application/octet-stream');
            header('X-Content-Type-Options: nosniff');
            header('Content-Disposition: attachment; filename="documento.pdf"');
            echo $pdf;
            return;
        }
        $registros=array_filter($p->lista($id),fn($r)=>$r['tipo']===$aba);
        $this->render('ponto/pessoal',compact('id','abas','aba','equipe','registros')+['title'=>'Departamento pessoal']);
    }
}
