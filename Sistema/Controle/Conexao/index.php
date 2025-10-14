<?php
namespace Sistema\Controle;

use PDO;

class Conexao
{
    private static $instancia;
    private static $config = [];

    public static function conectar()
    {
        self::lerConfig();

        if (!isset(self::$instancia)) {
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=%s',
                self::$config['host'] ?? '',
                self::$config['banco'] ?? '',
                self::$config['charset'] ?? 'utf8'
            );

            self::$instancia = new PDO(
                $dsn,
                self::$config['usuario'] ?? '',
                self::$config['senha'] ?? ''
            );
        }

        return self::$instancia;
    }

    public static function lerConfig()
    {
        $configPath = __DIR__ . '/../Json/configConexao.json';
        $configData = json_decode(file_get_contents($configPath), true);

        if (!is_array($configData)) {
            throw new \RuntimeException('Falha ao ler configuração de conexão.');
        }

        foreach ($configData as $chave => $valor) {
            self::$config[$chave] = $valor;
        }

        return self::$config;
    }
}
