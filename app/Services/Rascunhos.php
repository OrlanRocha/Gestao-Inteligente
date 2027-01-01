<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\{Auth,Database};

final class Rascunhos
{
    // Apenas campos de cadastro. Nunca receber credenciais, arquivos ou tokens de operação.
    private const FORMULARIOS = [
        '/plataforma/saas'=>['admin','empresa documento responsavel empresa_id url email admin plano'],
        '/plataforma'=>['admin','nome email'],
        '/lojistas'=>['admin','nome_fantasia razao_social documento responsavel_nome email telefone endereco plano_id limite_usuarios status vencimento criar_usuario'],
        '/assinaturas'=>['admin','cliente_id plano_id inicio_vigencia fim_vigencia'],
        '/perfis'=>['admin','nome codigo nivel descricao atribuivel_lojista'],
        '/pagamentos/beneficio'=>['admin','codigo percentual validade'],
        '/clientes'=>['clientes','razao_social documento email telefone endereco'],
        '/fornecedores'=>['fornecedores','razao_social nome_fantasia cnpj categoria telefone email endereco observacoes'],
        '/motoboys'=>['motoboys','nome cpf telefone veiculo placa cnh taxa_padrao email'],
        '/usuarios'=>['usuarios','nome email cpf perfil'],
        '/dashboard/produto'=>['estoque','nome preco quantidade'],
        '/estoque'=>['estoque','descricao sku categoria unidade quantidade lote validade estoque_minimo custo_medio preco_venda venda_direta'],
        '/estoque/compras'=>['estoque','fornecedor_id'],
        '/produtos'=>['estoque','sku categoria nome descricao imagem preco_venda estoque_id permite_personalizar'],
        '/produtos/id/componentes'=>['estoque','insumo_id nome_exibicao quantidade_consumo unidade preco_adicional removivel adicionavel'],
        '/cupons/criar'=>['meu_plano','codigo descricao tipo valor pedido_minimo limite_usos validade ativo'],
        '/meu-plano/filiais'=>['meu_plano','nome endereco'],
        '/caixa/terminais'=>['caixa','codigo nome localizacao'],
        '/financeiro'=>['financeiro','tipo descricao valor vencimento'],
        '/notificacoes'=>['mensagens','tipo titulo mensagem link'],
    ];


    // Nome, página de destino, campo de identificação e número de etapas com a conferência.
    private const DESTINOS = [
        '/plataforma/saas'=>['Empresa','/plataforma','empresa',5],
        '/plataforma'=>['Atendente','/plataforma','nome',3],
        '/lojistas'=>['Lojista','/lojistas','nome_fantasia',5],
        '/assinaturas'=>['Assinatura','/assinaturas','',3],
        '/perfis'=>['Perfil de acesso','/perfis','nome',3],
        '/pagamentos/beneficio'=>['Cupom de plano','/pagamentos/central?escopo=plataforma','codigo',3],
        '/clientes'=>['Cliente','/clientes','razao_social',3],
        '/fornecedores'=>['Fornecedor','/fornecedores','nome_fantasia',3],
        '/motoboys'=>['Entregador','/motoboys','nome',4],
        '/usuarios'=>['Funcionário','/usuarios','nome',3],
        '/dashboard/produto'=>['Primeiro produto','/dashboard','nome',1],
        '/estoque'=>['Item do estoque','/estoque','descricao',4],
        '/estoque/compras'=>['Compra','/estoque','',3],
        '/produtos'=>['Produto do cardápio','/produtos','nome',3],
        '/produtos/id/componentes'=>['Ingrediente','/produtos','nome_exibicao',3],
        '/cupons/criar'=>['Cupom da loja','/cupons','codigo',4],
        '/meu-plano/filiais'=>['Filial','/meu-plano','nome',3],
        '/caixa/terminais'=>['Caixa','/caixa','nome',3],
        '/financeiro'=>['Conta','/financeiro','descricao',3],
        '/notificacoes'=>['Aviso','/notificacoes','titulo',3],
    ];

    public static function permitido(string $rota): ?array
    {
        if ($rota === '/produtos/id/componentes') return null;
        $tipo = preg_replace('~^/produtos/[1-9][0-9]{0,18}/componentes$~D','/produtos/id/componentes',$rota);
        [$modulo,$campos] = self::FORMULARIOS[$tipo] ?? [null,''];
        if (!$modulo || ($modulo === 'admin' ? !Auth::isSuperAdmin() : !Auth::canEdit($modulo))) return null;
        if ($tipo === '/dashboard/produto' && (!Auth::isDono() || !Auth::can('loja'))) return null;
        return [$tipo,$campos];
    }

    public static function listar(bool $apenasAvisos=false): array
    {
        $colunas = $apenasAvisos ? 'cadastro' : "cadastro,versao,dados,atualizado,lembrar_em,
            lembrar_em <= NOW() AS agora, TIMESTAMPDIFF(HOUR,NOW(),atualizado + INTERVAL 30 DAY) AS horas";
        $q=Database::connection()->prepare("SELECT $colunas FROM cadastro_rascunhos
            WHERE usuario_id=? AND unidade_id=? AND atualizado >= NOW() - INTERVAL 30 DAY ".
            ($apenasAvisos ? 'AND lembrar_em <= NOW()' : 'ORDER BY agora DESC, atualizado DESC, cadastro'));
        $q->execute([Auth::id(),Auth::unidade()]);
        $lista=[];
        foreach ($q as $item) {
            $rota=$item['cadastro'];
            $acesso=self::permitido($rota);
            if (!$acesso) continue;
            if ($apenasAvisos) {
                $lista[]=$rota;
                continue;
            }
            [$nome,$pagina,$chave,$total]=self::DESTINOS[$acesso[0]];
            $dados=json_decode($item['dados'],true);
            $identificacao=trim($dados['campos'][$chave] ?? '');
            if ($acesso[0]==='/produtos/id/componentes') $nome.=' do produto #'.explode('/',$rota)[2];
            $etapa=min($total,max(1,1+(int)($dados['etapa'] ?? 0)));
            $link=$pagina.'#retomar='.rawurlencode($rota).'&uo='.Auth::unidade();
            unset($item['dados']);
            $lista[]=$item+compact('nome','identificacao','etapa','total','link');
        }
        return $lista;
    }
}
