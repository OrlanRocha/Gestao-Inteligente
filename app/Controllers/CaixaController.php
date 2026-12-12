<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Logger;
use App\Models\CaixaModel;
use InvalidArgumentException;

class CaixaController extends Controller
{
    public function __construct(
        private readonly CaixaModel $caixa = new CaixaModel()
    ) {
    }

    public function index(): void
    {
        $sessao = $this->caixa->sessaoAberta();
        $movimentacoes = $sessao ? $this->caixa->movimentacoes((int) $sessao['id']) : [];
        $historico = $this->caixa->historico(15);

        if ($this->wantsJson()) {
            $this->json([
                'data' => [
                    'sessao_aberta' => $sessao,
                    'movimentacoes' => $movimentacoes,
                    'historico' => $historico,
                ],
            ]);
            return;
        }

        $this->render('caixa/index', [
            'title' => 'Abertura e Fechamento de Caixa',
            'sessao' => $sessao,
            'movimentacoes' => $movimentacoes,
            'historico' => $historico,
        ]);
    }

    public function abrir(): void
    {
        $input = $this->input();
        $valor = (float) str_replace(',', '.', (string) ($input['valor_abertura'] ?? 0));
        $obs = trim((string) ($input['observacao'] ?? ''));
        $user = Auth::user();
        $operador = (string) ($user['nome'] ?? 'Operador');

        $id = $this->caixa->abrir($valor, $operador, Auth::id(), $obs);
        Logger::info('caixa', 'abriu_caixa', sprintf('Abriu caixa #%d com fundo de troco R$ %.2f', $id, $valor));

        if ($this->wantsJson()) {
            $this->json(['message' => 'Caixa aberto com sucesso.', 'id' => $id], 201);
            return;
        }

        $this->redirect('/caixa', 'success', sprintf('Caixa #%d aberto com fundo de troco de R$ %s!', $id, number_format($valor, 2, ',', '.')));
    }

    public function movimentar(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Sessão de caixa inválida.');
        }

        $input = $this->input();
        $tipo = trim((string) ($input['tipo'] ?? 'sangria'));
        $valor = (float) str_replace(',', '.', (string) ($input['valor'] ?? 0));
        $motivo = trim((string) ($input['motivo'] ?? ''));

        $this->caixa->registrarMovimentacao($id, $tipo, $valor, $motivo, Auth::id());
        Logger::info('caixa', $tipo, sprintf('Lançou %s de R$ %.2f no caixa #%d (%s)', $tipo, $valor, $id, $motivo));

        if ($this->wantsJson()) {
            $this->json(['message' => 'Movimentação registrada com sucesso.'], 201);
            return;
        }

        $label = $tipo === 'suprimento' ? 'Suprimento' : 'Sangria';
        $this->redirect('/caixa', 'success', sprintf('%s de R$ %s registrado(a) com sucesso!', $label, number_format($valor, 2, ',', '.')));
    }

    public function fechar(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Sessão de caixa inválida.');
        }

        $input = $this->input();
        $valorInformado = (float) str_replace(',', '.', (string) ($input['valor_fechamento'] ?? 0));
        $obs = trim((string) ($input['observacao'] ?? ''));

        $resultado = $this->caixa->fechar($id, $valorInformado, Auth::id(), $obs);
        Logger::info(
            'caixa',
            'fechou_caixa',
            sprintf(
                'Fechou caixa #%d • Esperado: R$ %.2f • Conferido: R$ %.2f • Diferença: R$ %.2f',
                $id,
                $resultado['esperado_gaveta'],
                $resultado['informado_gaveta'],
                $resultado['diferenca']
            )
        );

        if ($this->wantsJson()) {
            $this->json(['message' => 'Caixa fechado com sucesso.', 'data' => $resultado]);
            return;
        }

        $this->redirect('/caixa', 'success', sprintf('Caixa #%d fechado com sucesso! Diferença em gaveta: R$ %s.', $id, number_format((float) $resultado['diferenca'], 2, ',', '.')));
    }
}
