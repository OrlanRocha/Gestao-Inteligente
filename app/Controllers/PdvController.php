<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\CaixaModel;
use App\Models\ClienteModel;
use App\Models\EstoqueModel;
use App\Models\MeuPlanoModel;
use App\Models\PdvModel;
use App\Services\NotificacaoService;
use InvalidArgumentException;

class PdvController extends Controller
{
    public function __construct(
        private readonly PdvModel $pdv = new PdvModel(),
        private readonly EstoqueModel $estoque = new EstoqueModel(),
        private readonly ClienteModel $clientes = new ClienteModel(),
        private readonly MeuPlanoModel $empresa = new MeuPlanoModel(),
        private readonly NotificacaoService $notificacoes = new NotificacaoService(),
        private readonly CaixaModel $caixa = new CaixaModel()
    ) {
    }

    public function index(): void
    {
        $abertas = $this->pdv->vendasAbertas();
        $historico = $this->pdv->historico();
        $totais = $this->pdv->totaisDoDia();
        $comandasAbertas = $this->pdv->comandasAbertas();

        if ($this->wantsJson()) {
            $this->json([
                'data' => [
                    'totais' => $totais,
                    'abertas' => $abertas,
                    'comandas_abertas' => $comandasAbertas,
                    'historico' => $historico,
                ],
            ]);
            return;
        }

        $emp = $this->empresa->empresa();
        $this->render('pdv/index', [
            'title' => 'POS — Ponto de Venda',
            'abertas' => $abertas,
            'comandasAbertas' => $comandasAbertas,
            'historico' => $historico,
            'totais' => $totais,
            'produtos' => $this->estoque->disponiveisParaVenda(),
            'clientes' => $this->clientes->all(),
            'caixaAberto' => $this->caixa->sessaoAberta(),
            'terminaisCaixa' => $this->caixa->listarTerminais(true),
            'emailEmpresa' => (string) ($emp['email'] ?? ''),
        ]);
    }

    public function comandas(): void
    {
        $this->json(['data' => $this->pdv->comandasAbertas()]);
    }

    public function store(): void
    {
        $input = $this->input();
        $itens = $this->extrairItens($input);

        if (empty($itens)) {
            throw new InvalidArgumentException('Selecione ao menos um produto e quantidade para registrar o pedido.');
        }

        // Se selecionou uma comanda/mesa aberta, lança os itens como acréscimo nela
        $pedidoExistenteId = (int) ($input['pedido_existente_id'] ?? 0);
        if ($pedidoExistenteId > 0) {
            $enviarKds = !empty($input['enviar_kds']);
            $this->pdv->adicionarItens($pedidoExistenteId, $itens, $enviarKds, Auth::id());

            if ($this->wantsJson()) {
                $this->json([
                    'message' => 'Acréscimos lançados na comanda/mesa com sucesso.',
                    'id' => $pedidoExistenteId,
                    'pedido' => $this->pdv->findWithItems($pedidoExistenteId),
                ]);
                return;
            }

            $msg = $enviarKds
                ? 'Acréscimos lançados na comanda/mesa e enviados para o KDS!'
                : 'Acréscimos lançados na comanda/mesa com sucesso!';
            $this->redirect('/pos', 'success', $msg);
            return;
        }

        $id = $this->pdv->criarVenda($input, $itens, Auth::id());
        $pedidoCriado = $this->pdv->findWithItems($id);
        if ($pedidoCriado !== null) {
            $clienteInfo = !empty($pedidoCriado['cliente_id']) ? $this->clientes->find((int) $pedidoCriado['cliente_id']) : null;
            $this->notificacoes->dispararEventoPedido(
                'novo_pedido',
                $pedidoCriado,
                (string) ($clienteInfo['telefone'] ?? ''),
                (string) ($clienteInfo['email'] ?? '')
            );
        }

        if ($this->wantsJson()) {
            $this->json([
                'message' => 'Pedido registrado com sucesso.',
                'id' => $id,
                'pedido' => $pedidoCriado,
            ], 201);
            return;
        }

        $msg = !empty($input['enviar_kds'])
            ? 'Pedido registrado, estoque atualizado e enviado para o KDS!'
            : 'Pedido registrado e estoque atualizado com sucesso!';
        $this->redirect('/pos?recibo=' . $id, 'success', $msg);
    }

    public function recibo(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Pedido inválido para emissão de recibo.');
        }

        $pedido = $this->pdv->findWithItems($id);
        if ($pedido === null) {
            throw new InvalidArgumentException('Pedido não encontrado.');
        }

        $this->render('pdv/recibo', [
            'title' => 'Recibo #' . ($pedido['numero_pedido'] ?? $id),
            'pedido' => $pedido,
            'empresa' => $this->empresa->empresa(),
        ], null);
    }

    public function adicionarItens(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Comanda/Mesa inválida.');
        }

        $input = $this->input();
        $itens = $this->extrairItens($input);
        $enviarKds = !array_key_exists('enviar_kds', $input) || !empty($input['enviar_kds']);

        $this->pdv->adicionarItens($id, $itens, $enviarKds, Auth::id());

        if ($this->wantsJson()) {
            $this->json([
                'message' => 'Itens adicionados à comanda/mesa.',
                'pedido' => $this->pdv->findWithItems($id),
            ]);
            return;
        }

        $this->redirect('/pos', 'success', 'Itens adicionados à comanda/mesa!');
    }

    public function updateStatus(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Pedido inválido.');
        }

        $input = $this->input();
        $status = trim((string) ($input['status'] ?? ''));
        if ($status === '') {
            throw new InvalidArgumentException('Informe o novo status do pedido.');
        }

        $this->pdv->atualizarStatus($id, $status, Auth::id());
        $pedidoAtualizado = $this->pdv->findWithItems($id);
        if ($pedidoAtualizado !== null) {
            $clienteInfo = !empty($pedidoAtualizado['cliente_id']) ? $this->clientes->find((int) $pedidoAtualizado['cliente_id']) : null;
            $this->notificacoes->dispararEventoPedido(
                'status_pedido',
                $pedidoAtualizado,
                (string) ($clienteInfo['telefone'] ?? ''),
                (string) ($clienteInfo['email'] ?? '')
            );
        }

        if ($this->wantsJson()) {
            $this->json(['message' => 'Status do pedido atualizado.', 'status' => $status]);
            return;
        }

        $this->redirect('/pos', 'success', 'Status do pedido atualizado com sucesso!');
    }

    private function extrairItens(array $input): array
    {
        $itens = [];
        if (isset($input['itens']) && is_array($input['itens'])) {
            return $input['itens'];
        }

        if (!empty($input['produto_id']) && is_array($input['produto_id'])) {
            $quantidades = is_array($input['quantidade'] ?? null) ? $input['quantidade'] : [];
            $acrescimos = is_array($input['acrescimo'] ?? null) ? $input['acrescimo'] : [];
            $observacoes = is_array($input['item_observacao'] ?? null) ? $input['item_observacao'] : [];

            foreach ($input['produto_id'] as $idx => $prodId) {
                $pid = (int) $prodId;
                $qtd = (int) ($quantidades[$idx] ?? 0);
                if ($pid > 0 && $qtd > 0) {
                    $itens[] = [
                        'produto_id' => $pid,
                        'quantidade' => $qtd,
                        'acrescimo' => (float) ($acrescimos[$idx] ?? 0),
                        'observacao' => (string) ($observacoes[$idx] ?? ''),
                    ];
                }
            }
            return $itens;
        }

        if (!empty($input['produto_id'])) {
            $itens[] = [
                'produto_id' => (int) $input['produto_id'],
                'quantidade' => (int) ($input['quantidade'] ?? 1),
                'acrescimo' => (float) ($input['acrescimo'] ?? 0),
                'observacao' => (string) ($input['item_observacao'] ?? ''),
            ];
        }

        return $itens;
    }
}
