<?php
$emp = $empresa ?? [];
$ped = $pedido ?? [];
$itens = $ped['itens'] ?? [];
$larguraMm = ((int) ($emp['cupom_largura_mm'] ?? 80)) === 58 ? 58 : 80;
$rodapeCupom = trim((string) ($emp['cupom_rodape'] ?? 'Obrigado pela preferência! Volte sempre.')) ?: 'Obrigado pela preferência! Volte sempre.';
$exibirCnpj = !isset($emp['cupom_exibir_cnpj']) || !empty($emp['cupom_exibir_cnpj']);

$formas = [
    'vale_refeicao' => 'Vale-refeição',
    'dinheiro' => 'Dinheiro',
    'pix' => 'PIX',
    'cartao_debito' => 'Cartão de Débito',
    'cartao_credito' => 'Cartão de Crédito',
];
$tipos = [
    'balcao' => 'Balcão',
    'mesa' => 'Mesa',
    'comanda' => 'Comanda',
    'delivery' => 'Delivery',
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cupom <?= htmlspecialchars((string) ($ped['numero_pedido'] ?? ''), ENT_QUOTES, 'UTF-8'); ?> — <?= htmlspecialchars((string) ($emp['nome_fantasia'] ?? 'GEIN'), ENT_QUOTES, 'UTF-8'); ?></title>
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
        .no-print {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            justify-content: center;
        }
        .btn {
            font-family: system-ui, -apple-system, sans-serif;
            border: none;
            border-radius: 8px;
            padding: 10px 18px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-primary { background: #3DBFA7; color: #fff; }
        .btn-primary:hover { background: #2ea690; }
        .btn-secondary { background: #fff; color: #1f2937; border: 1px solid #cbd5e1; }
        .receipt {
            width: <?= $larguraMm; ?>mm;
            max-width: 100%;
            background: #fff;
            padding: <?= $larguraMm === 58 ? '10px 8px' : '14px 12px'; ?>;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.12);
            font-size: <?= $larguraMm === 58 ? '11px' : '12px'; ?>;
            line-height: 1.4;
        }
        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: 700; }
        .divider {
            border: none;
            border-top: 1px dashed #334155;
            margin: 8px 0;
        }
        .logo {
            max-width: 56px;
            max-height: 56px;
            object-fit: contain;
            margin-bottom: 4px;
        }
        .company-name {
            font-size: 15px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 2px 0;
        }
        .small { font-size: 10.5px; color: #374151; }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 3px 0;
            vertical-align: top;
            font-size: 11.5px;
        }
        th {
            border-bottom: 1px dashed #334155;
            text-align: left;
            font-size: 10.5px;
        }
        .item-obs {
            display: block;
            font-size: 10px;
            color: #475569;
            padding-left: 8px;
        }
        .totals-row {
            display: flex;
            justify-content: space-between;
            margin: 2px 0;
        }
        .totals-row.grand {
            font-size: 15px;
            font-weight: 700;
            margin-top: 6px;
            padding-top: 4px;
            border-top: 1px solid #111827;
        }
        .footer {
            margin-top: 10px;
            text-align: center;
            font-size: 10.5px;
            color: #374151;
        }
        @page {
            size: 80mm auto;
            margin: 2mm;
        }
        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
            .receipt {
                width: 100%;
                box-shadow: none;
                padding: 0;
            }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button type="button" class="btn btn-primary" onclick="window.print()">Imprimir Cupom (Ctrl+P)</button>
        <?php if (($ped['pagamento_status'] ?? '') === 'pago' && \App\Core\Auth::can('financeiro')): ?>
            <a class="btn btn-secondary" href="/pos/<?= (int)$ped['id'] ?>/previa-fiscal">Prévia NFC-e (JSON sem valor fiscal)</a>
        <?php endif ?>
        <a href="/pos" class="btn btn-secondary">Voltar ao POS</a>
        <button type="button" class="btn btn-secondary" onclick="window.close()">Fechar Aba</button>
    </div>

    <div class="receipt">
        <div class="center">
            <?php if (!empty($emp['logo'])): ?>
                <img src="<?= htmlspecialchars((string) $emp['logo'], ENT_QUOTES, 'UTF-8'); ?>" alt="Logo" class="logo">
            <?php endif; ?>
            <div class="company-name"><?= htmlspecialchars((string) ($emp['nome_fantasia'] ?: ($emp['razao_social'] ?? 'Gestão Inteligente')), ENT_QUOTES, 'UTF-8'); ?></div>
            <?php if (!empty($emp['documento'])): ?>
                <div class="small">CNPJ/CPF: <?= htmlspecialchars((string) $emp['documento'], ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <?php if (!empty($emp['endereco'])): ?>
                <div class="small"><?= htmlspecialchars((string) $emp['endereco'], ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <?php if (!empty($emp['telefone'])): ?>
                <div class="small">Tel: <?= htmlspecialchars((string) $emp['telefone'], ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
        </div>

        <hr class="divider">

        <div class="center bold">COMPROVANTE NÃO FISCAL</div>
        <div class="small center">
            Pedido: <strong><?= htmlspecialchars((string) ($ped['numero_pedido'] ?? ('#' . ($ped['id'] ?? ''))), ENT_QUOTES, 'UTF-8'); ?></strong><br>
            Data: <?= htmlspecialchars((string) ($ped['created_at'] ?? date('Y-m-d H:i:s')), ENT_QUOTES, 'UTF-8'); ?>
        </div>

        <hr class="divider">

        <div class="small">
            <div><strong>Canal:</strong> <?= htmlspecialchars($tipos[$ped['tipo'] ?? 'balcao'] ?? ucfirst((string) ($ped['tipo'] ?? 'balcao')), ENT_QUOTES, 'UTF-8'); ?>
                <?php if (!empty($ped['mesa_comanda'])): ?>
                    (<?= htmlspecialchars((string) $ped['mesa_comanda'], ENT_QUOTES, 'UTF-8'); ?>)
                <?php endif; ?>
            </div>
            <div><strong>Cliente:</strong> <?= htmlspecialchars((string) ($ped['cliente_nome'] ?? 'Consumidor Final'), ENT_QUOTES, 'UTF-8'); ?></div>
            <?php if (!empty($ped['endereco_entrega'])): ?>
                <div><strong>Entrega:</strong> <?= htmlspecialchars((string) $ped['endereco_entrega'], ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <div><strong>Pagamento</strong> <?= htmlspecialchars($ped['pagamento_status']) ?></div>
            <?php foreach ($movimentos as $mov): ?>
                <div><?= htmlspecialchars($formas[$mov['forma_pagamento']] ?? $mov['forma_pagamento']) ?> · <?= $mov['caixa_id'] ? 'CX #'.(int)$mov['caixa_id'] : 'Online' ?> · R$ <?= number_format((float) $mov['valor'], 2, ',', '.') ?></div>
            <?php endforeach; ?>
            <?php if ($ped['status'] !== 'cancelado'): ?>
                <div>Saldo a receber R$ <?= number_format((float) $ped['total'] - (float) $ped['valor_pago'], 2, ',', '.') ?></div>
            <?php endif; ?>
        </div>

        <hr class="divider">

        <table>
            <thead>
                <tr>
                    <th>QTD</th>
                    <th>ITEM</th>
                    <th class="right">TOTAL</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($itens as $it): ?>
                <tr>
                    <td><?= (int) $it['quantidade']; ?>x</td>
                    <td>
                        <?= htmlspecialchars((string) $it['descricao'], ENT_QUOTES, 'UTF-8'); ?>
                        <span class="item-obs">Unit: R$ <?= number_format((float) $it['preco_unitario'], 2, ',', '.'); ?></span>
                        <?php if ((float) ($it['acrescimo'] ?? 0) > 0): ?>
                            <span class="item-obs">+ Acréscimo: R$ <?= number_format((float) $it['acrescimo'], 2, ',', '.'); ?></span>
                        <?php endif; ?>
                        <?php if (!empty($it['observacao'])): ?>
                            <span class="item-obs">Obs: <?= htmlspecialchars((string) $it['observacao'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="right">R$ <?= number_format((float) $it['subtotal'], 2, ',', '.'); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <hr class="divider">

        <div class="totals-row">
            <span>Subtotal</span>
            <span>R$ <?= number_format((float) ($ped['subtotal'] ?? 0), 2, ',', '.'); ?></span>
        </div>
        <?php if ((float) ($ped['taxa_entrega'] ?? 0) > 0): ?>
            <div class="totals-row">
                <span>Taxa de entrega</span>
                <span>R$ <?= number_format((float) $ped['taxa_entrega'], 2, ',', '.'); ?></span>
            </div>
        <?php endif; ?>
        <?php if ((float) ($ped['desconto'] ?? 0) > 0): ?>
            <div class="totals-row">
                <span>Desconto</span>
                <span>- R$ <?= number_format((float) $ped['desconto'], 2, ',', '.'); ?></span>
            </div>
        <?php endif; ?>
        <div class="totals-row grand">
            <span>TOTAL</span>
            <span>R$ <?= number_format((float) ($ped['total'] ?? 0), 2, ',', '.'); ?></span>
        </div>

        <?php if (!empty($ped['observacao'])): ?>
            <hr class="divider">
            <div class="small"><strong>Observação:</strong> <?= htmlspecialchars((string) $ped['observacao'], ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <hr class="divider">
        <div class="footer">
            <?= htmlspecialchars($rodapeCupom, ENT_QUOTES, 'UTF-8'); ?><br>
            Sistema GEIN — Gestão Inteligente
        </div>
    </div>
</body>
</html>
