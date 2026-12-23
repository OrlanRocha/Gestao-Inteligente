<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Empresas;
use PDO;

final class CarteiraEmpresas
{
    public static function resumo(): array
    {
        if (!Auth::isSuperAdmin() || Empresas::id() !== 'principal') return [];
        $config = require __DIR__.'/../Config/config.php';
        $resultado = [];
        foreach (Empresas::urls() as $id=>$url) {
            $resultado[$id] = ['url'=>$url];
            try {
                $b = Empresas::banco($config['database'], $id);
                $db = $id === 'principal' ? Database::connection() : new PDO(
                    "mysql:host={$b['host']};port={$b['port']};dbname={$b['database']};charset=utf8mb4",
                    $b['username'], $b['password'], [PDO::ATTR_TIMEOUT=>3]+$b['options']);
                $inicio = date('Y-m-01');
                $q = $db->prepare("SELECT e.nome_fantasia,a.plano,a.status,a.valor_mensal,
                    (SELECT COUNT(*) FROM filiais f WHERE f.lojista_id=e.lojista_id AND f.ativa=1) filiais,
                    (SELECT COALESCE(SUM(p.valor),0) FROM pagamentos_plano p JOIN assinaturas s ON s.id=p.assinatura_id
                     WHERE s.lojista_id=e.lojista_id AND p.status='pago' AND p.pago_em>=? AND p.pago_em<?) recebido
                    FROM empresa e JOIN assinaturas a ON a.id=e.assinatura_id AND a.lojista_id=e.lojista_id
                    ORDER BY e.id LIMIT 1");
                $q->execute([$inicio,date('Y-m-01',strtotime($inicio.' +1 month'))]);
                $resultado[$id] += $q->fetch(PDO::FETCH_ASSOC) ?: [];
            } catch (\PDOException) {
                error_log("GEIN resumo indisponível para $id");
            }
        }
        return $resultado;
    }
}
