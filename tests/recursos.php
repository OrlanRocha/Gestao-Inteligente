<?php
declare(strict_types=1);

use App\Models\{RecursosModel,ProdutoModel,UserModel,PdvModel};
use App\Core\LimitePlano;

function testarRecursos(PDO $db): void
{
    $m=new RecursosModel($db);
    $produto=new ProdutoModel($db);
    $usuario=new UserModel($db);
    $id=(int)$m->plano()['id'];
    $anterior=$m->plano();
    $limites=['usuarios'=>1,'pedidos'=>0,'produtos'=>0,'filiais'=>1,'armazenamento'=>0,'modulos'=>['pos']];
    $bloqueia=static function (callable $acao,string $nome) {
        try {
            $acao();
        } catch (LimitePlano $erro) {
            verificar(true,$nome);
            return;
        }
        throw new RuntimeException('Faltou bloquear '.$nome);
    };
    $db->beginTransaction();
    try {
        recusar(fn()=>$m->configurar($id,['usuarios'=>-1]+$limites));
        $m->configurar($id,$limites);
        $m->exigirModulo('pos');
        foreach (['pessoal','dp_documentos','dp_cursos','avisos_cursos','meus_cursos','portal','folha','mapas','rastreamento','mesa','comanda','fiscal','emitir_fiscal'] as $modulo) {
            $bloqueia(fn()=>$m->exigirModulo($modulo),'plano restrito · '.$modulo);
        }
        $db->exec("UPDATE produtos SET ativo=0 WHERE id=1");
        $bloqueia(fn()=>$produto->update(1,['ativo'=>1]),'reativação de produto respeita cota');
        $db->exec("UPDATE produtos SET ativo=1 WHERE id=1");
        $db->exec("UPDATE usuarios SET ativo=0 WHERE id=2");
        $bloqueia(fn()=>$usuario->update(2,['ativo'=>1]),'reativação de usuário respeita cota');
        $db->exec("UPDATE usuarios SET ativo=1 WHERE id=2");
        $db->exec("INSERT INTO planos(nome,valor_mensal,limite_usuarios,ativo) VALUES ('Expansão',12345,999,1)");
        verificar($m->sugestao($m->plano(),'filiais',2)!==null,'sugestão de plano superior com capacidade');
        $bloqueia(fn()=>$m->exigirModulo('estoque'),'bloqueio de módulo');
        $bloqueia(fn()=>$usuario->create(['email'=>'quota@example.org','nome'=>'Quota','senha'=>'teste','perfil'=>'operador']),'cota de usuários ativos');
        $bloqueia(fn()=>$produto->create(['sku'=>'QUOTA','nome'=>'Teste']),'cota de produtos');
        $bloqueia(fn()=>$m->reservar('armazenamento',fn()=>true,1),'cota de armazenamento em bytes');
        $m->filial('Centro','Rua A');
        $bloqueia(fn()=>$m->filial('Sul','Rua B'),'cota de filiais');
        $res=$m->resumo();
        verificar($res['itens']['filiais']['uso']===1 && $res['itens']['produtos']['uso']>0,'redução de cotas preserva registros');
        $m->remover((int)$res['filiais'][0]['id']);
        $m->filial('Sul','Rua B');
        verificar($m->uso('filiais')===1,'remoção libera vaga de filial');
        $db->rollBack();
        $m->configurar($id,$limites);
        $rapido=new \App\Models\EstoqueModel($db);
        $dados=['nome'=>'Produto simples','preco'=>'8,50','quantidade'=>'5','codigo'=>'ABCD01234567'];
        $bloqueia(fn()=>$rapido->cadastrarUnidade($dados,4),'cadastro rápido respeita o limite de produtos');
        verificar(!$db->query("SELECT id FROM estoque WHERE sku='UN-ABCD01234567'")->fetchColumn(),
            'falha ao criar cardápio desfaz a entrada de estoque');
        recusar(fn()=>$rapido->cadastrarUnidade(['preco'=>'-3']+$dados,4));
        recusar(fn()=>$rapido->cadastrarUnidade(['quantidade'=>'1,5']+$dados,4));
        $antes=$m->uso('pedidos');
        $bloqueia(fn()=>(new PdvModel($db))->criarVenda(['tipo'=>'balcao'],[['produto_id'=>1,'quantidade'=>1]]),'cota de pedidos no mês');
        verificar(!$db->inTransaction() && $m->uso('pedidos')===$antes,'pedido bloqueado não deixa venda parcial');
    } finally {
        if ($db->inTransaction()) $db->rollBack();
        $db->prepare('UPDATE planos SET limite_usuarios=?,limite_produtos=?,limite_pedidos=?,limite_filiais=?,limite_armazenamento=?,modulos=? WHERE id=?')
            ->execute([$anterior['limite_usuarios'],$anterior['limite_produtos'],$anterior['limite_pedidos'],
                $anterior['limite_filiais'],$anterior['limite_armazenamento'],$anterior['modulos'],$id]);
    }
}
