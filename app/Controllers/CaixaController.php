<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Logger;
use App\Models\CaixaModel;
use App\Models\MeuPlanoModel;
use App\Services\NotificacaoService;
use InvalidArgumentException;

class CaixaController extends Controller
{
    public function __construct(
        private readonly CaixaModel $caixa = new CaixaModel(),
        private readonly MeuPlanoModel $empresa = new MeuPlanoModel(),
        private readonly NotificacaoService $notificacoes = new NotificacaoService()
    ) {
    }

    public function index(): void
    {
        $sessao = $this->caixa->sessaoAberta();
        $movimentacoes = $sessao ? $this->caixa->movimentacoes((int) $sessao['id']) : [];
        $historico = $this->caixa->historico(15);
        $terminais = $this->caixa->listarTerminais(false);
        $emp = $this->empresa->empresa();

        if ($this->wantsJson()) {
            $this->json([
                'data' => [
                    'sessao_aberta' => $sessao,
                    'movimentacoes' => $movimentacoes,
                    'historico' => $historico,
                    'terminais' => $terminais,
                ],
            ]);
            return;
        }

        $this->render('caixa/index', [
            'title' => 'Abertura e Fechamento de Caixa',
            'sessao' => $sessao,
            'movimentacoes' => $movimentacoes,
            'historico' => $historico,
            'terminais' => $terminais,
            'emailEmpresa' => (string) ($emp['email'] ?? ''),
        ]);
    }

    public function criarTerminal(): void
    {
        $input = $this->input();
        $codigo = trim((string) ($input['codigo'] ?? ''));
        $nome = trim((string) ($input['nome'] ?? ''));
        $localizacao = trim((string) ($input['localizacao'] ?? ''));

        $id = $this->caixa->criarTerminal($codigo, $nome, $localizacao);
        Logger::info('caixa', 'criou_terminal', "Cadastrou caixa terminal #{$id} ({$codigo} - {$nome})");

        if ($this->wantsJson()) {
            $this->json(['message' => 'Caixa cadastrado com sucesso.', 'id' => $id], 201);
            return;
        }

        $this->redirect('/caixa', 'success', "Caixa \"{$nome}\" cadastrado com sucesso!");
    }

    public function excluirTerminal(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Caixa inválido.');
        }

        $this->caixa->excluirTerminal($id);
        Logger::info('caixa', 'excluiu_terminal', "Removeu caixa terminal #{$id}");

        if ($this->wantsJson()) {
            $this->json(['message' => 'Caixa removido.']);
            return;
        }

        $this->redirect('/caixa', 'success', 'Caixa removido com sucesso.');
    }

    public function abrir(): void
    {
        $input = $this->input();
        $valor = (float) str_replace(',', '.', (string) ($input['valor_abertura'] ?? 0));
        $obs = trim((string) ($input['observacao'] ?? ''));
        $terminalId = (int) ($input['terminal_id'] ?? 0);
        $redirectTo = trim((string) ($input['redirect'] ?? '/caixa')) ?: '/caixa';

        $user = Auth::user();
        $operador = (string) ($user['nome'] ?? 'Operador');

        $id = $this->caixa->abrir($valor, $operador, Auth::id(), $obs, $terminalId > 0 ? $terminalId : null);
        Logger::info('caixa', 'abriu_caixa', sprintf('Abriu caixa #%d com fundo de troco R$ %.2f', $id, $valor));
        $this->notificacoes->notificarPainel(
            'caixa',
            "Caixa #{$id} aberto",
            sprintf('%s abriu o caixa com fundo de troco R$ %s.', $operador, number_format($valor, 2, ',', '.')),
            '/caixa'
        );

        if ($this->wantsJson()) {
            $this->json(['message' => 'Caixa aberto com sucesso.', 'id' => $id], 201);
            return;
        }

        $this->redirect($redirectTo, 'success', sprintf('Caixa #%d aberto com fundo de troco de R$ %s!', $id, number_format($valor, 2, ',', '.')));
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
        $enviarEmail = !empty($input['enviar_email']);
        $emailDestino = trim((string) ($input['email_destino'] ?? ''));
        $imprimir = !empty($input['imprimir_comprovante']);
        $redirectTo = trim((string) ($input['redirect'] ?? '/caixa')) ?: '/caixa';

        $resultado = $this->caixa->fechar($id, $valorInformado, Auth::id(), $obs);
        $sessaoFechada = $this->caixa->findSessao($id);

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

        $this->notificacoes->notificarPainel(
            'caixa',
            "Caixa #{$id} fechado",
            sprintf(
                'Total vendas: R$ %s • Conferido gaveta: R$ %s • Diferença: R$ %s',
                number_format((float) $resultado['total_geral'], 2, ',', '.'),
                number_format((float) $resultado['informado_gaveta'], 2, ',', '.'),
                number_format((float) $resultado['diferenca'], 2, ',', '.')
            ),
            '/caixa/' . $id . '/comprovante'
        );

        $extraMsg = '';
        if ($enviarEmail && $sessaoFechada !== null) {
            $emp = $this->empresa->empresa();
            $dest = $emailDestino !== '' ? $emailDestino : (string) ($emp['email'] ?? '');
            if ($dest !== '' && filter_var($dest, FILTER_VALIDATE_EMAIL)) {
                $resumoTexto = $this->montarTextoFechamento($sessaoFechada);
                $envio = $this->notificacoes->enviarManual(
                    'email',
                    $dest,
                    sprintf('Fechamento de Caixa #%d — %s', $id, (string) ($sessaoFechada['terminal_nome'] ?? 'Caixa')),
                    $resumoTexto
                );
                $extraMsg = $envio['ok']
                    ? " Relatório enviado por e-mail para {$dest}."
                    : " (E-mail não enviado: {$envio['detalhe']})";
            }
        }

        if ($this->wantsJson()) {
            $this->json([
                'message' => 'Caixa fechado com sucesso.' . $extraMsg,
                'data' => $resultado,
                'comprovante_url' => '/caixa/' . $id . '/comprovante',
            ]);
            return;
        }

        if ($imprimir) {
            $this->redirect('/caixa/' . $id . '/comprovante?auto_print=1', 'success', 'Caixa fechado com sucesso!' . $extraMsg);
            return;
        }

        $this->redirect(
            $redirectTo . '?fechado=' . $id,
            'success',
            sprintf('Caixa #%d fechado! Diferença: R$ %s.%s', $id, number_format((float) $resultado['diferenca'], 2, ',', '.'), $extraMsg)
        );
    }

    public function comprovante(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Sessão de caixa inválida.');
        }

        $sessao = $this->caixa->findSessao($id);
        if ($sessao === null) {
            throw new InvalidArgumentException('Sessão de caixa não encontrada.');
        }

        $this->render('caixa/comprovante', [
            'title' => 'Comprovante de Fechamento de Caixa #' . $id,
            'sessao' => $sessao,
            'movimentacoes' => $this->caixa->movimentacoes($id),
            'empresa' => $this->empresa->empresa(),
        ], null);
    }

    private function montarTextoFechamento(array $s): string
    {
        $f = static fn(mixed $v): string => number_format((float) $v, 2, ',', '.');
        $totalVendas = (float) $s['total_vendas_dinheiro']
            + (float) $s['total_vendas_pix']
            + (float) $s['total_vendas_debito']
            + (float) $s['total_vendas_credito'];

        return "FECHAMENTO DE CAIXA #{$s['id']}\n"
            . "Caixa: " . ($s['terminal_nome'] ?: 'Caixa Principal') . "\n"
            . "Operador: {$s['operador_nome']}\n"
            . "Abertura: {$s['aberto_em']}\n"
            . "Fechamento: {$s['fechado_em']}\n\n"
            . "Fundo de Troco: R$ " . $f($s['valor_abertura']) . "\n"
            . "Vendas Dinheiro: R$ " . $f($s['total_vendas_dinheiro']) . "\n"
            . "Vendas PIX: R$ " . $f($s['total_vendas_pix']) . "\n"
            . "Vendas Débito: R$ " . $f($s['total_vendas_debito']) . "\n"
            . "Vendas Crédito: R$ " . $f($s['total_vendas_credito']) . "\n"
            . "TOTAL VENDAS: R$ " . $f($totalVendas) . "\n\n"
            . "Suprimentos: R$ " . $f($s['total_suprimentos']) . "\n"
            . "Sangrias: R$ " . $f($s['total_sangrias']) . "\n"
            . "Esperado em Gaveta: R$ " . $f($s['valor_esperado_gaveta']) . "\n"
            . "Conferido em Gaveta: R$ " . $f($s['valor_fechamento_informado']) . "\n"
            . "Diferença: R$ " . $f($s['diferenca']) . "\n"
            . (!empty($s['observacao_fechamento']) ? "\nObservação: {$s['observacao_fechamento']}\n" : '');
    }
}
