<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth,Controller,Database,Session};

final class RascunhoController extends Controller
{
    // Apenas campos de cadastro. Nunca receber credenciais, arquivos ou tokens de operação.
    private const FORMULARIOS = [
        '/plataforma/saas'=>['admin','empresa documento responsavel empresa_id url email admin plano'],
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

    public function sincronizar(): void
    {
        header('Cache-Control: no-store');
        $d = $this->input();
        $d['acao'] ??= '';
        $rota = is_string($d['rota'] ?? null) ? $d['rota'] : '';
        $tipo = preg_replace('~^/produtos/[1-9][0-9]{0,18}/componentes$~D','/produtos/id/componentes',$rota);
        [$modulo,$nomes] = self::FORMULARIOS[$tipo] ?? [null,''];
        if (($tipo === '/dashboard/produto' && (!Auth::isDono() || !Auth::can('loja')))
            || !$modulo || !Session::verifyCsrf($d['csrf'] ?? null) || ($d['_uo'] ?? null) !== Auth::unidade()
            || ($modulo === 'admin' ? !Auth::isSuperAdmin() : !Auth::canEdit($modulo))) {
            $this->json(['erro'=>'Acesso indisponível'],403);
            return;
        }
        $db = Database::connection();
        $chave = [Auth::id(),Auth::unidade(),$rota];
        $onde = 'usuario_id=? AND unidade_id=? AND cadastro=?';
        if ($d['acao'] === 'ler') {
            $db->exec('DELETE FROM cadastro_rascunhos WHERE atualizado < NOW() - INTERVAL 30 DAY ORDER BY atualizado LIMIT 100');
            $q = $db->prepare("SELECT versao,dados FROM cadastro_rascunhos WHERE $onde AND atualizado >= NOW() - INTERVAL 30 DAY");
            $q->execute($chave);
            $linha = $q->fetch();
            $this->json(['versao'=>$linha['versao'] ?? '', 'dados'=>json_decode($linha['dados'] ?? 'null', true)]);
            return;
        }
        $versao = $d['versao'] ?? null;
        if (!is_string($versao) || ($versao !== '' && !preg_match('/^[a-f0-9]{32}$/D',$versao))) {
            $this->json([],422);
            return;
        }
        if ($d['acao'] === 'descartar') {
            $q = $db->prepare("DELETE FROM cadastro_rascunhos WHERE $onde AND versao=?");
            $q->execute([...$chave,$versao]);
            $this->json(['versao'=>''],$q->rowCount() ? 200 : 409);
            return;
        }
        $campos = $d['dados']['campos'] ?? null;
        if ($d['acao'] !== 'salvar' || !is_array($campos) || count($campos)>600) {
            $this->json([],422);
            return;
        }
        $permitidos = explode(' ',$nomes);
        foreach ($campos as $nome=>$valor) {
            $item = $tipo === '/estoque/compras' && preg_match('/^itens\[\d{1,3}\]\[(produto_id|quantidade|custo)\]$/D',(string)$nome);
            if ((!$item && !in_array($nome,$permitidos,true)) || !is_string($valor)) {
                $this->json([],422);
                return;
            }
        }
        $json = json_encode(['campos'=>$campos,'etapa'=>(int)($d['dados']['etapa'] ?? 0)],JSON_THROW_ON_ERROR);
        if (strlen($json)>48000) {
            $this->json([],413);
            return;
        }
        $nova = bin2hex(random_bytes(16));
        if ($versao === '') {
            $q = $db->prepare('INSERT IGNORE INTO cadastro_rascunhos(usuario_id,unidade_id,cadastro,versao,dados) VALUES (?,?,?,?,?)');
            $q->execute([...$chave,$nova,$json]);
        } else {
            $q = $db->prepare("UPDATE cadastro_rascunhos SET versao=?,dados=? WHERE $onde AND versao=?");
            $q->execute([$nova,$json,...$chave,$versao]);
        }
        $this->json(['versao'=>$nova],$q->rowCount() ? 200 : 409);
    }
}
