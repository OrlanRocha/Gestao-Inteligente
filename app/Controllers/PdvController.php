<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Models\ProdutoModel;
use App\Models\RecebimentoModel;
use DomainException;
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
        private readonly CaixaModel $caixa = new CaixaModel(),
        private readonly RecebimentoModel $recebimentos = new RecebimentoModel(),
        private readonly ProdutoModel $cardapio = new ProdutoModel()
    ) {
    }

    public function index(): void
    {
        $pendentes = $this->recebimentos->pendentes();
        $caixa = $this->caixa->sessaoAberta((int) Auth::id());
        $abertas = $this->pdv->vendasAbertas();
        $historico = $this->pdv->historico();
        $totais = $this->pdv->totaisDoDia();
        $comandasAbertas = $this->pdv->comandasAbertas();

        if ($this->wantsJson()) {
            $this->json([
                'data' => [
                    'pendentes' => $pendentes,
                    'caixa' => $caixa,
                    'csrf' => Session::csrfToken(),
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
            'canais' => \App\Pagamentos\Configuracao::canais(\App\Core\Database::connection(),'loja_'.(int)($emp['lojista_id'] ?? 0)),
            'title' => 'POS — Ponto de Venda',
            'abertas' => $abertas,
            'comandasAbertas' => $comandasAbertas,
            'historico' => $historico,
            'totais' => $totais,
            'produtos' => $this->produtosVendaveis(),
            'pendentes' => $pendentes,
            'clientes' => $this->clientes->all(),
            'caixaAberto' => $caixa,
            'terminaisCaixa' => $this->caixa->listarTerminais(true),
            'emailEmpresa' => (string) ($emp['email'] ?? ''),
        ]);
    }

    private function produtosVendaveis(): array
    {
        $itens = [];
        $vinculados = [];
        foreach ($this->cardapio->all(null, true) as $produto) {
            if (!empty($produto['estoque_id'])) {
                $vinculados[(int) $produto['estoque_id']] = true;
            }
            if ($produto['preco_venda'] <= 0 || $produto['disponivel_venda'] < 1) {
                continue;
            }
            $itens[] = [
                'id' => $produto['id'], 'cardapio' => true, 'sku' => $produto['sku'],
                'categoria' => $produto['categoria'], 'descricao' => $produto['nome'],
                'quantidade' => $produto['disponivel_venda'], 'preco_venda' => $produto['preco_venda'],
            ];
        }
        foreach ($this->estoque->disponiveisParaVenda() as $produto) {
            if (!isset($vinculados[$produto['id']])) {
                $itens[] = $produto;
            }
        }
        return $itens;
    }

    private function validarFinanceiro(array $input): void
    {
        if (!Auth::canEdit('caixa') || !Session::verifyCsrf($input['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            throw new DomainException('É necessário ter permissão de caixa e uma sessão válida. Atualize o PDV.');
        }
    }

    public function pix(array $params): void
    {
        $input = $this->input();
        $this->validarFinanceiro($input);
        $id = (int)$params['id'];
        $api = new \App\Services\MercadoPagoService();
        if (!$api::habilitado()) {
            throw new DomainException('Pix dinâmico não configurado.');
        }
        $res = (new \App\Models\PixModel())->processar($id, (int)Auth::id(), (string)($input['email'] ?? ''), $api->consultar(...), !empty($input['consulta']));
        if ($res['novo']) {
            try {
                $this->notificacoes->dispararEventoPedido('pix_confirmado', $this->pdv->findWithItems($id));
            } catch (\Throwable) {
                error_log("Falha na notificação do Pix do pedido #$id.");
            }
        }
        $this->json($res);
    }

    public function receber(array $params): void
    {
        $input = $this->input();
        $this->validarFinanceiro($input);
        $id = (int) $params['id'];
        $this->recebimentos->receber(
            $id, (int) Auth::id(), (array) ($input['valores'] ?? []),
            (string) ($input['operacao'] ?? $_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? ''), !empty($input['concluir'])
        );
        if ($this->wantsJson()) {
            $this->json(['pedido' => $this->pdv->findWithItems($id)]);
            return;
        }
        $pedido = $this->pdv->findWithItems($id);
        $destino = $pedido['pagamento_status'] === 'parcial' ? '/pos?receber=' : '/pos?recibo=';
        $this->redirect($destino . $id, 'success', 'Recebimento registrado no caixa.');
    }

    public function comandas(): void
    {
        $this->json(['data' => $this->pdv->comandasAbertas()]);
    }

    public function store(): void
    {
        $input = $this->input();
        $this->validarFinanceiro($input);
        $input['operacao'] = (string) ($input['operacao'] ?? $_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? '');
        $itens = $this->extrairItens($input);

        if (empty($itens)) {
            throw new InvalidArgumentException('Selecione ao menos um produto e quantidade para registrar o pedido.');
        }

        // Se selecionou uma comanda/mesa aberta, lança os itens como acréscimo nela
        $pedidoExistenteId = (int) ($input['pedido_existente_id'] ?? 0);
        if ($pedidoExistenteId > 0) {
            $enviarKds = !empty($input['enviar_kds']);
            $this->pdv->adicionarItens($pedidoExistenteId, $itens, $enviarKds, Auth::id(), $input['operacao']);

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

    public function previaFiscal(array $params): void
    {
        $id = (int)$params['id'];
        $pedido = $this->pdv->findWithItems($id) ?? throw new DomainException('Pedido inexistente.');
        $dados = \App\Services\PreviaFiscalService::montar($this->empresa->empresa(), $pedido, $this->recebimentos->movimentos($id));
        header('Cache-Control: no-store');
        header('Content-Disposition: attachment; filename="previa-fiscal-' . $id . '.json"');
        $this->json($dados);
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
            'movimentos' => $this->recebimentos->movimentos($id),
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
        $this->validarFinanceiro($input);
        $input['operacao'] = (string) ($input['operacao'] ?? $_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? '');
        $itens = $this->extrairItens($input);
        $enviarKds = !array_key_exists('enviar_kds', $input) || !empty($input['enviar_kds']);

        $this->pdv->adicionarItens($id, $itens, $enviarKds, Auth::id(), $input['operacao']);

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

        $estornar = $status === 'cancelado' && !empty($input['confirmar_estorno']);
        if ($estornar) {
            $this->validarFinanceiro($input);
        }
        $this->pdv->atualizarStatus($id, $status, Auth::id(), $estornar);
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
                        'cardapio_id' => (int) ($input['cardapio_id'][$idx] ?? 0),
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
