<?php
$emp = $empresa ?? [];
$s = $sessao ?? [];
$movs = $movimentacoes ?? [];
$totalVendas = (float) ($s['total_vendas_dinheiro'] ?? 0)
    + (float) ($s['total_vendas_pix'] ?? 0)
    + (float) ($s['total_vendas_debito'] ?? 0)
    + (float) ($s['total_vendas_credito'] ?? 0)
    + (float) ($s['total_vendas_vale'] ?? 0);
$diff = (float) ($s['diferenca'] ?? 0);
$autoPrint = !empty($_GET['auto_print']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Fechamento de Caixa #<?= (int) ($s['id'] ?? 0); ?></title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 20px;
            background: #eef2f6;
            font-family: 'Courier New', Courier, monospace;
            color: #111827;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 16px;
        }
        .no-print { display: flex; gap: 10px; flex-wrap: wrap; justify-content: center; }
        .btn {
            font-family: system-ui, -apple-system, sans-serif;
            border: none;
            border-radius: 8px;
            padding: 10px 18px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-primary { background: #3DBFA7; color: #fff; }
        .btn-secondary { background: #fff; color: #1f2937; border: 1px solid #cbd5e1; }
        .receipt {
            width: 80mm;
            max-width: 100%;
            background: #fff;
            padding: 14px 12px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.12);
            font-size: 12px;
            line-height: 1.45;
        }
        .center { text-align: center; }
        .bold { font-weight: 700; }
        .small { font-size: 10.5px; color: #374151; }
        .divider { border: none; border-top: 1px dashed #334155; margin: 8px 0; }
        .row { display: flex; justify-content: space-between; gap: 8px; margin: 2px 0; }
        .row.grand { font-size: 14px; font-weight: 700; border-top: 1px solid #111827; padding-top: 5px; margin-top: 6px; }
        @page { size: 80mm auto; margin: 2mm; }
        @media print {
            body { background: #fff; padding: 0; }
            .no-print { display: none !important; }
            .receipt { width: 100%; box-shadow: none; padding: 0; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button type="button" class="btn btn-primary" onclick="window.print()">Imprimir Fechamento (Ctrl+P)</button>
        <a href="/caixa" class="btn btn-secondary">Voltar ao Caixa</a>
        <a href="/pos" class="btn btn-secondary">Voltar ao POS</a>
    </div>

    <div class="receipt">
        <div class="center">
            <div class="bold" style="font-size:14px; text-transform:uppercase;"><?= htmlspecialchars((string) ($emp['nome_fantasia'] ?: ($emp['razao_social'] ?? 'Gestão Inteligente')), ENT_QUOTES, 'UTF-8'); ?></div>
            <?php if (!empty($emp['documento'])): ?>
                <div class="small">CNPJ/CPF: <?= htmlspecialchars((string) $emp['documento'], ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
        </div>

        <hr class="divider">
        <div class="center bold">FECHAMENTO DE CAIXA #<?= (int) ($s['id'] ?? 0); ?></div>
        <div class="small center"><?= htmlspecialchars((string) ($s['terminal_nome'] ?: 'Caixa Principal'), ENT_QUOTES, 'UTF-8'); ?></div>
        <hr class="divider">

        <div class="small">
            <div><strong>Operador:</strong> <?= htmlspecialchars((string) ($s['operador_nome'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
            <div><strong>Abertura:</strong> <?= htmlspecialchars((string) ($s['aberto_em'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
            <div><strong>Fechamento:</strong> <?= htmlspecialchars((string) ($s['fechado_em'] ?? date('Y-m-d H:i:s')), ENT_QUOTES, 'UTF-8'); ?></div>
        </div>

        <hr class="divider">
        <div class="bold" style="margin-bottom:4px;">VENDAS POR PAGAMENTO</div>
        <div class="row"><span>Dinheiro</span><span>R$ <?= number_format((float) ($s['total_vendas_dinheiro'] ?? 0), 2, ',', '.'); ?></span></div>
        <div class="row"><span>PIX</span><span>R$ <?= number_format((float) ($s['total_vendas_pix'] ?? 0), 2, ',', '.'); ?></span></div>
        <div class="row"><span>Cartão Débito</span><span>R$ <?= number_format((float) ($s['total_vendas_debito'] ?? 0), 2, ',', '.'); ?></span></div>
        <div class="row"><span>Cartão Crédito</span><span>R$ <?= number_format((float) ($s['total_vendas_credito'] ?? 0), 2, ',', '.'); ?></span></div>
        <div class="row"><span>Vale-refeição</span><span>R$ <?= number_format((float) $s['total_vendas_vale'], 2, ',', '.') ?></span></div>
        <div class="row grand"><span>TOTAL LÍQUIDO</span><span>R$ <?= number_format($totalVendas, 2, ',', '.'); ?></span></div>

        <hr class="divider">
        <div class="bold" style="margin-bottom:4px;">CONFERÊNCIA DE GAVETA</div>
        <div class="row"><span>Fundo de Troco</span><span>R$ <?= number_format((float) ($s['valor_abertura'] ?? 0), 2, ',', '.'); ?></span></div>
        <div class="row"><span>(+) Dinheiro líquido</span><span>R$ <?= number_format((float) ($s['total_vendas_dinheiro'] ?? 0), 2, ',', '.'); ?></span></div>
        <div class="row"><span>(+) Suprimentos</span><span>R$ <?= number_format((float) ($s['total_suprimentos'] ?? 0), 2, ',', '.'); ?></span></div>
        <div class="row"><span>(-) Sangrias</span><span>R$ <?= number_format((float) ($s['total_sangrias'] ?? 0), 2, ',', '.'); ?></span></div>
        <div class="row bold"><span>Esperado Gaveta</span><span>R$ <?= number_format((float) ($s['valor_esperado_gaveta'] ?? 0), 2, ',', '.'); ?></span></div>
        <div class="row bold"><span>Conferido Gaveta</span><span>R$ <?= number_format((float) ($s['valor_fechamento_informado'] ?? 0), 2, ',', '.'); ?></span></div>
        <div class="row grand">
            <span>DIFERENÇA</span>
            <span><?= ($diff > 0 ? '+' : '') . 'R$ ' . number_format($diff, 2, ',', '.'); ?></span>
        </div>

        <?php if (!empty($movs)): ?>
            <hr class="divider">
            <div class="bold" style="margin-bottom:4px;">SANGRIAS / SUPRIMENTOS</div>
            <?php foreach ($movs as $m): ?>
                <div class="row small">
                    <span><?= $m['tipo'] === 'suprimento' ? '[+]' : '[-]'; ?> <?= htmlspecialchars((string) $m['motivo'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <span>R$ <?= number_format((float) $m['valor'], 2, ',', '.'); ?></span>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <?php if (!empty($s['observacao_fechamento'])): ?>
            <hr class="divider">
            <div class="small"><strong>Obs:</strong> <?= htmlspecialchars((string) $s['observacao_fechamento'], ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <hr class="divider">
        <div class="center small" style="margin-top:14px;">
            _______________________________<br>
            Assinatura do Operador / Gerente<br><br>
            GEIN — Gestão Inteligente
        </div>
    </div>

    <?php if ($autoPrint): ?>
        <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
    <?php endif; ?>
</body>
</html>
