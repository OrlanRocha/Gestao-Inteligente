<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DomainException;
use PDO;

final class GuiaModel extends Model
{
    private const ETAPAS = ['estoque','produtos','loja','caixa','pos','delivery','closed'];

    private function ler(int $usuario): array
    {
        $q = $this->db->prepare('SELECT etapa,estado FROM guia_progresso WHERE usuario_id=? AND unidade_id=gein_unidade()');
        $q->execute([$usuario]);
        return $q->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public function carregar(int $usuario): array
    {
        $estado = $this->ler($usuario);
        $passos = (new DashboardModel($this->db))->primeirosPassos($usuario);
        $q = $this->db->prepare("INSERT INTO guia_progresso(usuario_id,unidade_id,etapa,estado)
            VALUES (?,gein_unidade(),?,'feito') ON DUPLICATE KEY UPDATE estado='feito'");
        foreach ($passos as $etapa=>$feito) {
            if ($feito && ($estado[$etapa] ?? '') !== 'feito') {
                $q->execute([$usuario,$etapa]);
                $estado[$etapa]='feito';
            }
        }
        return $estado;
    }

    // Cada alteração afeta uma única etapa. Uma decisão antiga nunca substitui um marco real.
    public function salvar(int $usuario, array $alteracoes, bool $importar=false): array
    {
        if (!$alteracoes || (!$importar && count($alteracoes)!==1)) {
            throw new DomainException('Informe uma etapa do guia.');
        }
        $valores=[];
        $args=[];
        foreach ($alteracoes as $etapa=>$ativo) {
            if (!in_array($etapa,self::ETAPAS,true) || !is_bool($ativo)) {
                throw new DomainException('Etapa ou opção inválida.');
            }
            $estado = match ($etapa) {
                'closed' => $ativo?'fechado':'aberto',
                'loja' => $ativo?'conferido':'pendente',
                default => $ativo?'pulado':'pendente',
            };
            $valores[]='(?,gein_unidade(),?,?)';
            array_push($args,$usuario,$etapa,$estado);
        }
        $update = $importar ? 'estado' : "IF(estado='feito',estado,VALUES(estado))";
        $sql='INSERT INTO guia_progresso(usuario_id,unidade_id,etapa,estado) VALUES '.implode(',',$valores)
            .' ON DUPLICATE KEY UPDATE estado='.$update;
        $this->db->prepare($sql)->execute($args);
        return $this->ler($usuario);
    }
}
