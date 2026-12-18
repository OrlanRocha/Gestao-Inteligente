<?php
declare(strict_types=1);

namespace App\Services;

use DomainException;

final class PreviaFiscalService
{
    public static function montar(array $empresa, array $pedido, array $pagamentos): array
    {
        if ($pedido['status']==='cancelado' || $pedido['pagamento_status']!=='pago') {
            throw new DomainException('Selecione uma venda quitada e não cancelada.');
        }
        $documento = preg_replace('/\D/', '', (string)($empresa['documento'] ?? ''));
        $pendencias = ['Completar cadastro tributário dos itens e do emitente.',
            'Configurar integração fiscal e validar em homologação antes da emissão.'];
        if (strlen($documento)!==14) {
            $pendencias[] = 'Conferir o CNPJ da empresa.';
        }
        $itens = [];
        foreach ($pedido['itens'] as $item) {
            $itens[] = array_intersect_key($item, array_flip(['id','produto_id','descricao','quantidade','preco_unitario','acrescimo','subtotal']));
        }
        $formas = [];
        foreach ($pagamentos as $p) {
            $forma = $p['forma_pagamento'];
            $formas[$forma] = ($formas[$forma] ?? 0) + (int)round($p['valor']*100);
        }
        $total = (int)round($pedido['total']*100);
        if (array_sum($formas) !== $total || !$itens ||
            (int)round((array_sum(array_column($itens,'subtotal'))+$pedido['taxa_entrega']-$pedido['desconto'])*100)!==$total) {
            throw new DomainException('Confira os totais dos itens e pagamentos antes de exportar.');
        }
        return [
            'tipo'=>'Prévia NFC-e sem valor fiscal', 'emitida'=>false, 'pendencias'=>$pendencias,
            'emitente'=>['razao_social'=>$empresa['razao_social'] ?? '', 'documento'=>$documento],
            'venda'=>array_intersect_key($pedido,array_flip(['numero_pedido','pago_em','subtotal','taxa_entrega','desconto','total'])),
            'itens'=>$itens, 'pagamentos_centavos'=>$formas,
        ];
    }
}
