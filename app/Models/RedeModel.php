<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\{Model,LimitePlano};
use DomainException;
use PDO;

final class RedeModel extends Model
{
    public const PLATAFORMA=4294967295;

    private function sql(string $sql,array $args=[]): \PDOStatement
    {
        $q=$this->db->prepare($sql);
        $q->execute($args);
        return $q;
    }

    public function loja(): int
    {
        return (int)$this->sql('SELECT lojista_id FROM empresa ORDER BY id LIMIT 1')->fetchColumn();
    }

    public function unidades(bool $historico=false): array
    {
        $lista=[0=>'Matriz'];
        $q=$this->sql('SELECT id,nome,ativa FROM filiais WHERE lojista_id=?'.($historico?'':' AND ativa=1').' ORDER BY nome',[$this->loja()]);
        foreach ($q as $u) $lista[(int)$u['id']]=$u['nome'].($u['ativa']?'':' (arquivada)');
        return $lista;
    }

    public function permitidas(array $usuario): array
    {
        if (in_array($usuario['perfil'],['admin','suporte_gein'],true)) return [];
        if ((int)$usuario['lojista_id']!==$this->loja()) return [];
        $lista=$this->unidades();
        if ($usuario['perfil']==='dono') return $lista;
        $ids=$this->sql('SELECT unidade FROM rede_efetivos WHERE usuario=?',[$usuario['id']])->fetchAll(PDO::FETCH_COLUMN);
        $ids[]=(int)$usuario['unidade_id'];
        return array_intersect_key($lista,array_flip($ids));
    }

    public static function selecionar(array $unidades,int $atual,int $principal): int
    {
        if (isset($unidades[$atual])) return $atual;
        if (isset($unidades[$principal])) return $principal;
        return array_key_first($unidades) ?? throw new LimitePlano('Nenhuma unidade disponível.');
    }

    public function ativar(array $usuario,int $uo): ?array
    {
        if (!isset($this->permitidas($usuario)[$uo])) throw new LimitePlano('Você não tem acesso a esta unidade.');
        $this->sql('SET @gein_uo=?',[$uo]);
        if ($usuario['perfil']==='dono') return null;
        $lista=$this->sql('SELECT modulos FROM rede_efetivos WHERE usuario=? AND unidade=?',[$usuario['id'],$uo])->fetchColumn();
        if ($lista===false && (int)$usuario['unidade_id']!==$uo) throw new LimitePlano('O acesso à unidade expirou.');
        return $lista===false ? null : json_decode($lista,true,512,JSON_THROW_ON_ERROR);
    }

    public function equipe(): array
    {
        return $this->sql("SELECT id,nome,perfil,unidade_id,ativo FROM usuarios WHERE lojista_id=?
            AND perfil NOT IN ('admin','dono','suporte_gein') ORDER BY nome",[$this->loja()])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function acesso(int $usuario,int $uo,string $tipo,array $modulos,int $autor=0,string $ate=''): void
    {
        $p=array_column($this->equipe(),null,'id')[$usuario] ?? null;
        if (!$p || !isset($this->unidades()[$uo])) throw new DomainException('Funcionário ou unidade inválida.');
        $propria=!$this->db->inTransaction();
        if ($propria) $this->db->beginTransaction();
        try {
            $atual=$this->sql('SELECT unidade_id FROM usuarios WHERE id=? AND lojista_id=? FOR UPDATE',[$usuario,$this->loja()])->fetchColumn();
            if ($atual===false || $this->sql("SELECT id FROM caixa_sessoes WHERE usuario_abertura_id=? AND status='aberto' FOR UPDATE",[$usuario])->fetchColumn()) {
                throw new DomainException('Confira a equipe e feche o caixa antes de alterar acessos.');
            }
            $antes=$this->estado($usuario,(int)$atual);
            $retirada=$tipo==='principal' && (int)$atual!==$uo ? (int)$atual : $uo;
            if ($this->sql("SELECT id FROM registros_ponto WHERE colaborador_id=? AND unidade_id=? AND status='aberto' FOR UPDATE",[$usuario,$retirada])->fetchColumn()
                && ($tipo==='revogar' || $retirada!==$uo || !in_array('ponto',$modulos,true))) {
                throw new DomainException('Encerre o ponto antes de retirar o acesso a esta unidade ou ao ponto.');
            }
            $lista=array_values(array_intersect(array_keys(RecursosModel::MODULOS),$modulos));
            if ($tipo==='temporario') {
                if (!preg_match('/^20[0-9]{2}-[0-9]{2}-[0-9]{2}$/D',$ate) || date('Y-m-d',strtotime($ate) ?: 0)!==$ate || $ate<date('Y-m-d') || !$lista)
                    throw new DomainException('Selecione ferramentas e uma data válida a partir de hoje.');
                $this->sql('INSERT INTO rede_temporarios(usuario,unidade,modulos,ate) VALUES(?,?,?,?)
                    ON DUPLICATE KEY UPDATE modulos=VALUES(modulos),ate=VALUES(ate)',[$usuario,$uo,json_encode($lista),$ate]);
            } else {
                $this->sql('DELETE FROM rede_temporarios WHERE usuario=? AND unidade=?',[$usuario,$uo]);
            }
            if ($tipo==='revogar') {
                if ((int)$atual===$uo) throw new DomainException('Defina outra unidade principal primeiro.');
                $this->sql('DELETE FROM rede_acessos WHERE usuario=? AND unidade=?',[$usuario,$uo]);
            } elseif (!in_array($tipo,['temporario','restaurar'],true)) {
                if (!in_array($tipo,['principal','adicional'],true)) throw new DomainException('Ação inválida.');
                if ($tipo==='principal') {
                    $this->sql('UPDATE usuarios SET unidade_id=? WHERE id=?',[$uo,$usuario]);
                    if ((int)$atual!==$uo) $this->sql('DELETE FROM rede_temporarios WHERE usuario=? AND unidade=?',[$usuario,$atual]);
                    if ((int)$atual!==$uo) $this->sql('DELETE FROM rede_acessos WHERE usuario=? AND unidade=?',[$usuario,$atual]);
                }
                $lista=array_values(array_intersect(array_keys(RecursosModel::MODULOS),$modulos));
                $this->sql('INSERT INTO rede_acessos(usuario,unidade,modulos) VALUES (?,?,?)
                    ON DUPLICATE KEY UPDATE modulos=VALUES(modulos)',[$usuario,$uo,json_encode($lista)]);
            }
            $depois=$this->estado($usuario,$tipo==='principal'?$uo:(int)$atual);
            if ($antes!==$depois) {
                $this->sql('INSERT INTO rede_historico(loja,unidade,usuario,autor,acao,antes,depois) VALUES(?,?,?,?,?,?,?)',
                    [$this->loja(),$uo,$usuario,$autor,$tipo,$antes,$depois]);
            }
            if ($propria) $this->db->commit();
        } catch (\Throwable $e) {
            if ($propria) $this->db->rollBack();
            throw $e;
        }
    }

    private function estado(int $usuario,int $principal): string
    {
        $regras=[];
        $prazos=[];
        foreach ($this->sql('SELECT unidade,modulos,ate FROM rede_efetivos WHERE usuario=? ORDER BY unidade',[$usuario]) as $r) {
            if ($r['ate']) $prazos[$r['unidade']]=$r['ate'];
            $regras[$r['unidade']]=json_decode($r['modulos'],true);
        }
        return json_encode(compact('principal','regras','prazos'),JSON_THROW_ON_ERROR);
    }

    public function cargos(): array
    {
        return $this->sql('SELECT * FROM rede_cargos WHERE loja=? ORDER BY nome',[$this->loja()])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function prazos(): array
    {
        $lista=[];
        foreach ($this->sql('SELECT t.* FROM rede_temporarios t JOIN usuarios u ON u.id=t.usuario WHERE u.lojista_id=? AND t.ate>=CURDATE()',[$this->loja()]) as $r)
            $lista[$r['usuario']][$r['unidade']]=$r['ate'];
        return $lista;
    }

    public function cargo(int $uo,string $nome,array $modulos,int $excluir=0): void
    {
        if (!isset($this->unidades()[$uo])) throw new DomainException('Unidade inválida.');
        if ($excluir) {
            $this->sql('DELETE FROM rede_cargos WHERE loja=? AND unidade=? AND id=?',[$this->loja(),$uo,$excluir]);
            return;
        }
        $nome=trim($nome);
        $lista=array_values(array_intersect(array_keys(RecursosModel::MODULOS),$modulos));
        if (!$lista || !$nome || mb_strlen($nome)>80) throw new DomainException('Informe um nome e marque as ferramentas do cargo.');
        $this->sql('INSERT INTO rede_cargos(loja,unidade,nome,modulos) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE modulos=VALUES(modulos)',
            [$this->loja(),$uo,$nome,json_encode($lista)]);
    }

    public function lote(array $pessoas,array $unidades,array $modulos,int $autor,string $ate=''): void
    {
        $pessoas=array_unique($pessoas);
        $unidades=array_unique($unidades);
        if (!$pessoas || !$unidades || !$modulos || count($pessoas)*count($unidades)>100)
            throw new DomainException('Escolha pessoas, unidades e ferramentas. Limite de 100 vínculos por vez.');
        sort($pessoas,SORT_NUMERIC);
        $this->db->beginTransaction();
        try {
            foreach ($pessoas as $id) foreach ($unidades as $uo) {
                if (!ctype_digit((string)$id) || !ctype_digit((string)$uo)) throw new DomainException('Seleção inválida.');
                $this->acesso((int)$id,(int)$uo,$ate?'temporario':'adicional',$modulos,$autor,$ate);
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function alteracoes(): array
    {
        return $this->sql('SELECT h.*,a.nome AS responsavel,u.nome AS pessoa FROM rede_historico h
            LEFT JOIN usuarios a ON a.id=h.autor LEFT JOIN usuarios u ON u.id=h.usuario
            WHERE h.loja=? ORDER BY h.id DESC LIMIT 100',[$this->loja()])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function acessos(): array
    {
        $lista=[];
        foreach ($this->sql('SELECT r.* FROM rede_efetivos r JOIN usuarios u ON u.id=r.usuario WHERE u.lojista_id=?',[$this->loja()]) as $r) {
            $lista[$r['usuario']][$r['unidade']]=json_decode($r['modulos'],true);
        }
        return $lista;
    }

    public function transferir(int $destino,int $produto,string $quantidade,string $op,int $usuario): int
    {
        $qtd=LoteModel::decimal($quantidade);
        $origem=(int)$this->sql('SELECT gein_unidade()')->fetchColumn();
        $loja=$this->loja();
        if ($origem===$destino || $qtd<=0 || !preg_match('/^[a-f0-9]{32}$/D',$op)) {
            throw new DomainException('Confira destino e quantidade.');
        }
        $this->db->beginTransaction();
        try {
            $this->sql('SELECT id FROM lojistas WHERE id=? FOR UPDATE',[$loja]);
            $unidades=$this->unidades();
            if (!isset($unidades[$origem],$unidades[$destino])) throw new DomainException('Unidade indisponível.');
            $item=$this->sql('SELECT * FROM uo_estoque WHERE id=? AND ativo=1 FOR UPDATE',[$produto])->fetch(PDO::FETCH_ASSOC);
            if (!$item) throw new DomainException('Item inexistente nesta unidade.');
            $insercao=$this->sql('INSERT IGNORE INTO rede_transferencias(operacao,loja,origem,destino,sku,quantidade,custo,usuario)
                VALUES (?,?,?,?,?,?,?,?)',[$op,$loja,$origem,$destino,$item['sku'],$qtd,$item['custo_medio'],$usuario]);
            if (!$insercao->rowCount()) throw new DomainException('Transferência já registrada.');
            $id=(int)$this->db->lastInsertId();
            $motivo="Transferência #$id · UO $origem para $destino";
            $lotes=new LoteModel($this->db);
            $inicio=(int)$this->sql('SELECT COALESCE(MAX(id),0) FROM uo_estoque_movimentacoes')->fetchColumn();
            $lotes->movimentar($produto,'saida',$qtd,0,$motivo,$usuario);
            $partes=$this->sql("SELECT m.quantidade,l.codigo,l.validade FROM uo_estoque_movimentacoes m
                LEFT JOIN uo_estoque_lotes l ON l.id=m.lote_id WHERE m.produto_id=? AND m.tipo='saida'
                AND m.id>? AND m.observacao=? FOR UPDATE",[$produto,$inicio,$motivo])->fetchAll(PDO::FETCH_ASSOC);
            if (round(array_sum(array_column($partes,'quantidade')),6)!==$qtd) throw new DomainException('Confira os lotes de origem.');
            $this->sql('SET @gein_uo=?',[$destino]);
            $alvo=$this->sql('SELECT * FROM uo_estoque WHERE sku=? FOR UPDATE',[$item['sku']])->fetch(PDO::FETCH_ASSOC);
            if (!$alvo) {
                $this->sql('INSERT INTO uo_estoque(sku,descricao,categoria,unidade,preco_venda,venda_direta,estoque_minimo)
                    VALUES (?,?,?,?,?,?,?)',[$item['sku'],$item['descricao'],$item['categoria'],$item['unidade'],
                    $item['preco_venda'],$item['venda_direta'],$item['estoque_minimo']]);
                $alvoId=(int)$this->db->lastInsertId();
            } else {
                if (!$alvo['ativo'] || $alvo['unidade']!==$item['unidade']) throw new DomainException('SKU inativo ou unidade de medida diferente no destino.');
                $alvoId=(int)$alvo['id'];
            }
            foreach ($partes as $parte) {
                $lotes->movimentar($alvoId,'entrada',(float)$parte['quantidade'],(float)$item['custo_medio'],
                    $motivo,$usuario,null,$parte['codigo'] ?? '',$parte['validade']);
            }
            $this->db->commit();
            return $id;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        } finally {
            $this->sql('SET @gein_uo=?',[$origem]);
        }
    }

    public function relatorio(string $inicio,string $fim): array
    {
        foreach ([$inicio,$fim] as $data) {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$data) || date('Y-m-d',strtotime($data) ?: 0)!==$data) throw new DomainException('Data inválida.');
        }
        if ($inicio>$fim) throw new DomainException('Período inválido.');
        $vendas=$this->sql("SELECT unidade_id,COUNT(*) pedidos,SUM(total-reembolsado) receita FROM pedidoloja
            WHERE pagamento_status='pago' AND status<>'cancelado' AND pago_em>=? AND pago_em<DATE_ADD(?,INTERVAL 1 DAY)
            GROUP BY unidade_id",[$inicio,$fim])->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);
        $estoque=$this->sql('SELECT unidade_id,SUM(quantidade*custo_medio) FROM estoque GROUP BY unidade_id')->fetchAll(PDO::FETCH_KEY_PAIR);
        $caixas=$this->sql("SELECT unidade_id,COUNT(*) FROM caixa_sessoes WHERE status='aberto' GROUP BY unidade_id")->fetchAll(PDO::FETCH_KEY_PAIR);
        $dados=[];
        foreach ($this->unidades(true) as $id=>$nome) {
            $dados[$id]=['nome'=>$nome,'estoque'=>$estoque[$id] ?? 0,'caixas'=>$caixas[$id] ?? 0,
                'pedidos'=>$vendas[$id]['pedidos'] ?? 0,'receita'=>$vendas[$id]['receita'] ?? 0];
        }
        return $dados;
    }

    public function transferencias(): array
    {
        return $this->sql('SELECT * FROM rede_transferencias WHERE loja=? ORDER BY id DESC LIMIT 50',[$this->loja()])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function chamados(bool $plataforma): array
    {
        return $this->sql('SELECT c.*,l.nome_fantasia FROM rede_chamados c JOIN lojistas l ON l.id=c.loja '.
            ($plataforma?'':'WHERE c.loja=? ').'ORDER BY c.respondido IS NULL DESC,c.id DESC LIMIT 60',
            $plataforma?[]:[$this->loja()])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function chamado(string $texto,?int $atendente=null,int $id=0): void
    {
        $texto=trim($texto);
        if (!$texto || mb_strlen($texto)>1200) throw new DomainException('Informe até 1200 caracteres.');
        if ($atendente) {
            if (!$this->sql('UPDATE rede_chamados SET resposta=?,atendente=?,respondido=NOW() WHERE id=? AND respondido IS NULL',
                [$texto,$atendente,$id])->rowCount()) throw new DomainException('Chamado encerrado ou inexistente.');
        } else {
            $this->sql('INSERT INTO rede_chamados(loja,unidade,texto) VALUES (?,gein_unidade(),?)',[$this->loja(),$texto]);
        }
    }
}
