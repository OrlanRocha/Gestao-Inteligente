<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\RelatorioModel;

class RelatorioController extends Controller
{
    public function __construct(private readonly RelatorioModel $relatorios = new RelatorioModel())
    {
    }

    public function index(): void
    {
        $inicio = trim((string) ($_GET['inicio'] ?? date('Y-m-01')));
        $fim = trim((string) ($_GET['fim'] ?? date('Y-m-d')));

        $dados = [
            'title' => 'Relatórios Gerenciais',
            'inicio' => $inicio,
            'fim' => $fim,
            'resumo' => $this->relatorios->resumoVendas($inicio, $fim),
            'porPagamento' => $this->relatorios->porFormaPagamento($inicio, $fim),
            'porModalidade' => $this->relatorios->porModalidade($inicio, $fim),
            'topProdutos' => $this->relatorios->topProdutos($inicio, $fim),
            'motoboys' => $this->relatorios->desempenhoMotoboys($inicio, $fim),
            'horasPonto' => $this->relatorios->horasTrabalhadas($inicio, $fim),
        ];

        if ($this->wantsJson()) {
            $this->json(['data' => $dados]);
            return;
        }

        $this->render('relatorios/index', $dados);
    }

    public function exportar(): void
    {
        $tipo = trim((string) ($_GET['tipo'] ?? 'vendas'));
        $inicio = trim((string) ($_GET['inicio'] ?? date('Y-m-01')));
        $fim = trim((string) ($_GET['fim'] ?? date('Y-m-d')));

        $rows = match ($tipo) {
            'estoque' => $this->relatorios->estoqueCsv(),
            default => $this->relatorios->vendasDetalhadasCsv($inicio, $fim),
        };

        $filename = sprintf('gein_relatorio_%s_%s.csv', $tipo, date('Ymd_His'));
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'w');
        if ($out === false) {
            return;
        }

        // BOM UTF-8 para abrir corretamente com acentos no Excel
        fwrite($out, "\xEF\xBB\xBF");

        if (!empty($rows)) {
            fputcsv($out, array_keys($rows[0]), ';');
            foreach ($rows as $row) {
                fputcsv($out, $row, ';');
            }
        } else {
            fputcsv($out, ['Nenhum registro encontrado no período'], ';');
        }

        fclose($out);
    }
}
