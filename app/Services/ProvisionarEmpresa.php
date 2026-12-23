<?php
declare(strict_types=1);

namespace App\Services;

use DomainException;
use PDO;

final class ProvisionarEmpresa
{
    public static function preparar(array $d): array
    {
        foreach (['empresa','documento','responsavel','email','senha','admin','senha_admin','plano'] as $campo) {
            if (trim((string)($d[$campo] ?? '')) === '') throw new DomainException("Informe $campo.");
        }
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || !filter_var($d['admin'], FILTER_VALIDATE_EMAIL)
            || strcasecmp($d['email'],$d['admin']) === 0 || min(strlen($d['senha']),strlen($d['senha_admin'])) < 12
            || $d['senha'] === $d['senha_admin']) throw new DomainException('Confira os e-mails e senhas.');
        $d['hashAdmin'] = password_hash($d['senha_admin'], PASSWORD_DEFAULT);
        $d['hashDono'] = password_hash($d['senha'], PASSWORD_DEFAULT);
        unset($d['senha'], $d['senha_admin']);
        return $d;
    }

    public static function criar(PDO $db, array $d): void
    {
        self::instalar($db,self::preparar($d));
    }

    public static function instalar(PDO $db, array $d): void
    {
        if ($db->query('SHOW TABLES')->fetchColumn() !== false) throw new DomainException('Use uma base vazia.');
        $sql = file_get_contents(dirname(__DIR__,2).'/database/bancoGestaoInteligente.sql');
        foreach ((new InstallerService($db))->splitSqlStatements($sql) as $s) {
            // Somente estrutura, permissões e parâmetros iniciais. Sem dados de demonstração.
            if (preg_match('/^(CREATE\s+DATABASE|USE)\b/i',trim($s))) continue;
            if (preg_match('/^INSERT/i',trim($s)) && !preg_match(
                '/^INSERT (?:IGNORE )?INTO \x60?(planos|perfis_permissoes|integracoes_config|caixas_terminais|gateway_regua)\b/i',trim($s))) continue;
            $db->exec($s);
        }
        $db->beginTransaction();
        try {
            $q=$db->prepare('SELECT * FROM planos WHERE id=? AND ativo=1');
            $q->execute([$d['plano']]);
            $p=$q->fetch(PDO::FETCH_ASSOC);
            if (!$p) throw new DomainException('Plano desconhecido.');
            $q=$db->prepare('INSERT INTO usuarios(nome,email,senha,perfil,ativo) VALUES (?,?,?,?,1)');
            $hashAdmin = $d['hashAdmin'];
            $hashDono = $d['hashDono'];
            $q->execute(['Administração GEIN', $d['admin'], $hashAdmin, 'admin']);
            $q->execute([$d['responsavel'], $d['email'], $hashDono, 'dono']);
            $uid=$db->lastInsertId();
            $db->prepare('INSERT INTO lojistas(usuario_id,plano_id,nome_fantasia,razao_social,documento,
                responsavel_nome,email,limite_usuarios,vencimento) VALUES (?,?,?,?,?,?,?,?,CURDATE()+INTERVAL 1 MONTH)')
                ->execute([$uid,$p['id'],$d['empresa'],$d['empresa'],$d['documento'],$d['responsavel'],$d['email'],$p['limite_usuarios']]);
            $loja=$db->lastInsertId();
            $db->prepare('UPDATE usuarios SET lojista_id=? WHERE id=?')->execute([$loja,$uid]);
            $db->prepare('INSERT INTO assinaturas(lojista_id,plano_id,plano,valor_mensal,inicio_vigencia)
                VALUES (?,?,?,?,CURDATE())')->execute([$loja,$p['id'],$p['nome'],$p['valor_mensal']]);
            $contrato=$db->lastInsertId();
            $db->prepare('INSERT INTO empresa(razao_social,nome_fantasia,documento,email,assinatura_id,lojista_id)
                VALUES (?,?,?,?,?,?)')->execute([$d['empresa'],$d['empresa'],$d['documento'],$d['email'],$contrato,$loja]);
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }
}
