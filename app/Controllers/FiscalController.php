<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Auth,Controller,Database,Session};
use App\Services\NotaFiscal;
use App\Services\EmissaoFiscal;
use DomainException;

final class FiscalController extends Controller
{
    public function index(): void
    {
        header('Cache-Control: private, no-store');
        $db=Database::connection();
        if (isset($_GET['pdf']) || isset($_GET['xml'])) {
            $q=$db->prepare('SELECT xml,chave FROM fiscal_notas WHERE unidade_id=gein_unidade() AND id=?');
            $q->execute([(int)($_GET['pdf'] ?? $_GET['xml'])]);
            $nota=$q->fetch() ?: throw new DomainException('Nota indisponível.');
            $ext=isset($_GET['pdf'])?'pdf':'xml';
            $dados=$ext==='pdf'?NotaFiscal::pdf($nota['xml']):$nota['xml'];
            header("Content-Disposition: attachment; filename=\"{$nota['chave']}.$ext\"");
            header("Content-Type: application/$ext");
            echo $dados;
            return;
        }
        $config=Auth::isDono() && Auth::canEdit('emitir_fiscal')?EmissaoFiscal::configuracao():null;
        $ambiente=$config['nfe']['tpAmb'] ?? null;
        $pedido=(int)($_GET['pedido'] ?? 0);
        if ($_SERVER['REQUEST_METHOD']==='POST') {
            if (!Session::verifyCsrf($_POST['csrf'] ?? null) || (string)($_POST['_uo'] ?? '')!==(string)Auth::unidade()) throw new DomainException('Atualize a página.');
            $f=$_FILES['nota'] ?? [];
            if (($f['error'] ?? 1) || $f['size']>2000000 || !is_uploaded_file($f['tmp_name'])) throw new DomainException('Escolha o XML processado de até 2 MB.');
            $xml=file_get_contents($f['tmp_name']);
            $pedido=(int)($_POST['pedido'] ?? 0);
            $db->beginTransaction();
            try {
                $q=$db->prepare("SELECT total FROM uo_pedidoloja WHERE id=? AND pagamento_status='pago' AND status<>'cancelado' FOR UPDATE");
                $q->execute([$pedido]);
                $valor=$q->fetchColumn();
                if ($valor===false) throw new DomainException('Escolha uma venda paga da filial.');
                $cnpj=preg_replace('/\D/','',(string)$db->query('SELECT documento FROM empresa ORDER BY id LIMIT 1')->fetchColumn());
                if (isset($_POST['emitir'])) {
                    if (!$config || $_POST['emitir']!==(string)$ambiente || empty($_POST['confirme'])) throw new DomainException('Confirme a emissão e o ambiente.');
                    $xml=EmissaoFiscal::enviar($db,$pedido,$xml,$cnpj,(int)round(100*(float)$valor),$config);
                }
                $dados=NotaFiscal::conferir($xml,$cnpj,(int)round(100*(float)$valor));
                $db->prepare('INSERT INTO fiscal_notas(unidade_id,pedido,chave,ambiente,xml,autor) VALUES(gein_unidade(),?,?,?,?,?)')
                    ->execute([$pedido,$dados['chave'],$dados['ambiente'],$xml,Auth::id()]);
                $db->commit();
            } catch (\Throwable $e) {
                if ($db->inTransaction()) $db->rollBack();
                if ($e->getCode()==='23000') throw new DomainException('Já existe uma nota para esta venda e ambiente ou para esta chave.');
                throw $e;
            }
            $this->redirect('/fiscal?pedido='.$pedido,'success','XML vinculado. Confira o ambiente antes de imprimir.');
            return;
        }
        $q=$db->prepare("SELECT id,numero_pedido,total FROM uo_pedidoloja WHERE pagamento_status='pago' AND status<>'cancelado' ORDER BY id=? DESC,id DESC LIMIT 100");
        $q->execute([$pedido]);
        $vendas=$q->fetchAll();
        $q=$db->prepare('SELECT n.id,n.chave,n.ambiente,p.numero_pedido,p.status FROM fiscal_notas n JOIN uo_pedidoloja p ON p.id=n.pedido WHERE n.unidade_id=gein_unidade() ORDER BY n.pedido=? DESC,n.id DESC LIMIT 100');
        $q->execute([$pedido]);
        $notas=$q->fetchAll();
        $pendentes=$db->query('SELECT e.pedido,e.chave,e.ambiente,e.resposta IS NOT NULL AS retorno FROM fiscal_envios e LEFT JOIN fiscal_notas n ON n.chave=e.chave WHERE e.unidade_id=gein_unidade() AND n.id IS NULL ORDER BY e.id DESC LIMIT 100')->fetchAll();
        $this->render('pdv/fiscal',compact('pendentes','ambiente','notas','vendas','pedido')+['title'=>'Notas fiscais']);
    }
}
