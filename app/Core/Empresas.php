<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class Empresas
{
    private static array $catalogo = [];
    private static string $atual = 'principal';

    public static function carregar(string $arquivo, string $base, ?string $host, string $cli = 'principal'): bool
    {
        $lista = is_file($arquivo)
            ? json_decode(file_get_contents($arquivo), true, flags: JSON_THROW_ON_ERROR)
            : [];
        if (!is_file($arquivo)) return $cli === 'principal';
        if (!isset($lista['principal'])) throw new RuntimeException('Falta a empresa principal.');
        if (($lista['principal']['database'] ?? $base) !== $base) throw new RuntimeException('Banco principal divergente.');
        $bases = [strtolower($base)];
        $hosts = [];
        foreach ($lista as $id => $item) {
            if (!preg_match('/^[a-z][a-z0-9_]{0,31}$/D', (string)$id)
                || !preg_match('~^https?://([a-z0-9.-]+)(?::[0-9]{1,5})?$~D', $item['url'] ?? '', $m)) {
                throw new RuntimeException('Identificador ou URL inválida.');
            }
            foreach ([$m[1], ...($item['aliases'] ?? [])] as $nome) {
                if (!preg_match('/^[a-z0-9.-]+$/D', $nome) || isset($hosts[$nome])) {
                    throw new RuntimeException('Domínio inválido ou repetido.');
                }
                $hosts[$nome] = $id;
            }
            if ($id === 'principal') continue;
            $db = $item['database'] ?? '';
            if (!preg_match('/^[a-zA-Z0-9_]{1,64}$/D', $db) || in_array(strtolower($db), $bases, true)
                || empty($item['username']) || empty($item['password'])) {
                throw new RuntimeException('Banco repetido ou configuração incompleta.');
            }
            $bases[] = strtolower($db);
        }
        $id = $host === null ? $cli : ($hosts[strtolower(preg_replace('/:\d+$/D', '', $host))] ?? '');
        if (!isset($lista[$id])) return false;
        self::$catalogo = $lista;
        self::$atual = $id;
        return true;
    }

    public static function ativa(): bool { return self::$catalogo !== []; }
    public static function id(): string { return self::$atual; }

    public static function banco(array $padrao, ?string $id = null): array
    {
        $id ??= self::$atual;
        if ($id === 'principal') return $padrao;
        return array_intersect_key(self::$catalogo[$id], array_flip(['database','username','password'])) + $padrao;
    }

    public static function urls(): array
    {
        return array_map(static fn($item) => $item['url'], self::$catalogo);
    }

    public static function url(string $variavel): string
    {
        return self::$catalogo[self::$atual]['url'] ?? (string)getenv($variavel);
    }

    public static function prefixo(): string
    {
        return self::$atual === 'principal' ? '' : 'EMPRESA_'.strtoupper(self::$atual).'_';
    }

    public static function uploads(): string
    {
        return dirname(__DIR__,2).(self::$atual === 'principal'
            ? '/public/assets/uploads' : '/storage/empresas/'.self::$atual.'/uploads');
    }

    public static function imagem(string $path): never
    {
        $nome = substr($path, strlen('/assets/uploads/'));
        $file = self::uploads().'/'.$nome;
        if (preg_match('~^(?:produtos/)?[a-zA-Z0-9_.-]+\.(?:png|jpe?g|webp|gif)$~iD', $nome)
            && is_file($file) && ($tipo = @getimagesize($file))
            && in_array($tipo['mime'], ['image/png','image/jpeg','image/webp','image/gif'], true)) {
            header('Content-Type: '.$tipo['mime']);
            header('X-Content-Type-Options: nosniff');
            readfile($file);
        } else {
            http_response_code(404);
        }
        exit;
    }
}
