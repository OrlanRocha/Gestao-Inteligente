<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Controller, Session};
use App\Models\FinanceiroModel;
use DomainException;

final class FinanceiroController extends Controller
{
    public function index(): void
    {
        $dados = (new FinanceiroModel())->painel($_GET['inicio'] ?? date('Y-m-01'), $_GET['fim'] ?? date('Y-m-d'));
        if ($this->wantsJson()) {
            $this->json($dados);
            return;
        }
        $this->render('financeiro/index', ['title'=>'Financeiro'] + $dados);
    }

    public function registrar(): void
    {
        $dados = $this->input();
        if (!Session::verifyCsrf($dados['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            throw new DomainException('Recarregue o financeiro para continuar.');
        }
        if (($dados['acao'] ?? '') === 'cancelar' && !Auth::canDelete('financeiro')) {
            throw new DomainException('Sem permissão para cancelar contas.');
        }
        (new FinanceiroModel())->registrar($dados, Auth::id());
        if ($this->wantsJson()) {
            $this->json(['ok'=>true]);
            return;
        }
        $destino = '/financeiro?' . http_build_query(array_intersect_key($_GET, ['inicio'=>1,'fim'=>1]));
        $this->redirect($destino . ($dados['acao'] === 'conciliar' ? '#fin-extrato' : ''),
            'success', 'Operação financeira registrada.');
    }
}
