<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

class InstallerService
{
    private string $rootDir;
    private string $lockFile;

    public function __construct(private readonly ?PDO $connection = null)
    {
        $this->rootDir = dirname(__DIR__, 2);
        $this->lockFile = $this->rootDir . '/storage/installer.lock';
    }

    public function isLocked(): bool
    {
        return is_file($this->lockFile);
    }

    public function setLocked(bool $locked): void
    {
        $dir = dirname($this->lockFile);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        if ($locked) {
            file_put_contents($this->lockFile, 'installed_at=' . date('c') . PHP_EOL);
        } elseif (is_file($this->lockFile)) {
            @unlink($this->lockFile);
        }
    }

    public function configAtual(): array
    {
        $cfg = require $this->rootDir . '/app/Config/config.php';
        return $cfg['database'] ?? [];
    }

    /** Etapa 1: Diagnóstico completo do ambiente PHP, extensões e permissões */
    public function diagnostico(): array
    {
        $phpOk = version_compare(PHP_VERSION, '8.4.0', '>=');
        $checks = [
            [
                'nome' => 'Versão do PHP (>= 8.4)',
                'atual' => PHP_VERSION,
                'ok' => $phpOk,
                'critico' => true,
            ],
        ];

        $extensoes = [
            'pdo' => ['PDO', true],
            'pdo_mysql' => ['PDO MySQL / MariaDB', true],
            'mbstring' => ['Mbstring (UTF-8)', true],
            'json' => ['JSON', true],
            'curl' => ['cURL (ViaCEP, GPS, Evolution API)', false],
            'openssl' => ['OpenSSL (SMTP TLS / Segurança)', false],
            'fileinfo' => ['Fileinfo (Upload de imagens)', false],
        ];
        foreach ($extensoes as $ext => [$label, $critico]) {
            $loaded = extension_loaded($ext);
            $checks[] = [
                'nome' => 'Extensão ' . $label,
                'atual' => $loaded ? 'Ativa' : 'Ausente',
                'ok' => $loaded,
                'critico' => $critico,
            ];
        }

        $dirs = [
            'app/Config' => $this->rootDir . '/app/Config',
            'storage' => $this->rootDir . '/storage',
            'public/assets/uploads' => $this->rootDir . '/public/assets/uploads',
        ];
        foreach ($dirs as $label => $path) {
            if (!is_dir($path)) {
                @mkdir($path, 0775, true);
            }
            $writable = is_dir($path) && is_writable($path);
            $checks[] = [
                'nome' => 'Escrita em ' . $label,
                'atual' => $writable ? 'Gravável' : 'Sem permissão',
                'ok' => $writable,
                'critico' => true,
            ];
        }

        $tudoOk = true;
        foreach ($checks as $c) {
            if ($c['critico'] && !$c['ok']) {
                $tudoOk = false;
                break;
            }
        }

        return [
            'ok' => $tudoOk,
            'checks' => $checks,
            'php_version' => PHP_VERSION,
            'os' => PHP_OS_FAMILY,
        ];
    }

    /** Etapa 2: Testa conexão com o servidor MySQL/MariaDB */
    public function testarConexao(array $cfg): array
    {
        $host = trim((string) ($cfg['host'] ?? '127.0.0.1')) ?: '127.0.0.1';
        $port = trim((string) ($cfg['port'] ?? '3306')) ?: '3306';
        $dbName = preg_replace('/[^A-Za-z0-9_]/', '', (string) ($cfg['database'] ?? 'gestao_inteligente'));
        $user = trim((string) ($cfg['username'] ?? 'root'));
        $pass = (string) ($cfg['password'] ?? '');

        if ($dbName === '') {
            return ['ok' => false, 'erro' => 'Informe um nome válido para o banco de dados (letras, números e _).'];
        }

        try {
            $dsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $host, $port);
            $pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 5,
            ]);
            $versao = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
            $stmt = $pdo->prepare('SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = :db');
            $stmt->bindValue(':db', $dbName);
            $stmt->execute();
            $bancoExiste = (bool) $stmt->fetchColumn();

            return [
                'ok' => true,
                'versao' => $versao,
                'banco_existe' => $bancoExiste,
                'mensagem' => $bancoExiste
                    ? "Conexão OK ({$versao})! Banco '{$dbName}' encontrado."
                    : "Conexão OK ({$versao})! Banco '{$dbName}' ainda não existe — será criado ao salvar.",
            ];
        } catch (Throwable $e) {
            return ['ok' => false, 'erro' => 'Falha na conexão: ' . $e->getMessage()];
        }
    }

    /** Cria o banco se não existir e grava app/Config/db.local.php */
    public function salvarECriarBanco(array $cfg): array
    {
        $teste = $this->testarConexao($cfg);
        if (empty($teste['ok'])) {
            return $teste;
        }

        $host = trim((string) ($cfg['host'] ?? '127.0.0.1')) ?: '127.0.0.1';
        $port = trim((string) ($cfg['port'] ?? '3306')) ?: '3306';
        $dbName = preg_replace('/[^A-Za-z0-9_]/', '', (string) ($cfg['database'] ?? 'gestao_inteligente'));
        $user = trim((string) ($cfg['username'] ?? 'root'));
        $pass = (string) ($cfg['password'] ?? '');

        try {
            $dsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $host, $port);
            $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

            $phpContent = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export([
                'host' => $host,
                'port' => $port,
                'database' => $dbName,
                'username' => $user,
                'password' => $pass,
            ], true) . ";\n";

            $target = $this->rootDir . '/app/Config/db.local.php';
            if (file_put_contents($target, $phpContent) === false) {
                return ['ok' => false, 'erro' => 'Não foi possível gravar app/Config/db.local.php. Verifique permissões.'];
            }

            Database::reset();
            return [
                'ok' => true,
                'mensagem' => "Banco '{$dbName}' pronto e configuração salva em app/Config/db.local.php!",
            ];
        } catch (Throwable $e) {
            return ['ok' => false, 'erro' => 'Erro ao criar banco: ' . $e->getMessage()];
        }
    }

    /** Etapa 3: Lista migrações SQL disponíveis */
    public function listarMigracoes(): array
    {
        $dir = $this->rootDir . '/database/migrations';
        $files = glob($dir . '/*.sql') ?: [];
        sort($files);

        $lista = [];
        foreach ($files as $f) {
            $lista[] = [
                'arquivo' => basename($f),
                'tamanho_kb' => round((filesize($f) ?: 0) / 1024, 1),
            ];
        }

        $tabelas = [];
        try {
            $pdo = $this->connection ?? Database::connection();
            $tabelas = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) ?: [];
        } catch (Throwable) {
        }

        return [
            'migracoes' => $lista,
            'tabelas' => $tabelas,
            'total_tabelas' => count($tabelas),
        ];
    }

    /** Executa todas as migrações SQL (ou uma específica) de forma idempotente */
    public function executarMigracoes(?string $arquivoEspecifico = null): array
    {
        $dir = $this->rootDir . '/database/migrations';
        $files = glob($dir . '/*.sql') ?: [];
        sort($files);

        if ($arquivoEspecifico !== null && $arquivoEspecifico !== '') {
            $files = array_values(array_filter(
                $files,
                static fn(string $f): bool => basename($f) === basename($arquivoEspecifico)
            ));
        }

        $pdo = $this->connection ?? Database::connection();
        $resultados = [];
        $totalStatements = 0;

        foreach ($files as $file) {
            $nome = basename($file);
            $sql = (string) file_get_contents($file);
            $stmts = $this->splitSqlStatements($sql);
            $okCount = 0;
            $skipCount = 0;
            $erros = [];

            foreach ($stmts as $stmt) {
                // A conexão já selecionou a base configurada no instalador.
                if (preg_match('/^(CREATE\s+DATABASE|USE)\b/i', trim($stmt))) {
                    continue;
                }
                try {
                    $pdo->exec($stmt);
                    $okCount++;
                    $totalStatements++;
                } catch (PDOException $e) {
                    $msg = $e->getMessage();
                    // Ignora erros idempotentes (tabela/coluna/índice/chave já existente)
                    if (
                        str_contains($msg, 'already exists')
                        || str_contains($msg, 'Duplicate column')
                        || str_contains($msg, 'Duplicate key')
                        || str_contains($msg, 'Duplicate entry')
                    ) {
                        $skipCount++;
                    } else {
                        $erros[] = mb_substr($msg, 0, 180);
                    }
                }
            }

            $resultados[] = [
                'arquivo' => $nome,
                'executados' => $okCount,
                'ignorados' => $skipCount,
                'erros' => $erros,
                'ok' => empty($erros),
            ];
        }

        $tabelas = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) ?: [];

        return [
            'ok' => !empty($resultados) && !in_array(false, array_column($resultados, 'ok'), true),
            'total_arquivos' => count($resultados),
            'total_statements' => $totalStatements,
            'total_tabelas' => count($tabelas),
            'resultados' => $resultados,
        ];
    }

    /** Etapa 4: Cria/atualiza Super Admin e dados iniciais da Empresa/Loja */
    public function salvarAdminEEmpresa(array $dados): array
    {
        $pdo = $this->connection ?? Database::connection();

        $adminNome = trim((string) ($dados['admin_nome'] ?? 'Administrador'));
        $adminEmail = strtolower(trim((string) ($dados['admin_email'] ?? '')));
        $adminCpf = preg_replace('/\D+/', '', (string) ($dados['admin_cpf'] ?? '')) ?: null;
        $adminSenha = (string) ($dados['admin_senha'] ?? '');

        if ($adminNome === '' || $adminEmail === '') {
            return ['ok' => false, 'erro' => 'Informe o nome e o e-mail do Administrador.'];
        }

        // Cria ou atualiza o usuário admin
        $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE email = :email LIMIT 1');
        $stmt->bindValue(':email', $adminEmail);
        $stmt->execute();
        $existingId = $stmt->fetchColumn();

        if ($existingId) {
            if ($adminSenha !== '') {
                $upd = $pdo->prepare(
                    'UPDATE usuarios SET nome = :nome, cpf = :cpf, senha = :senha, perfil = "admin", ativo = 1, updated_at = NOW() WHERE id = :id'
                );
                $upd->bindValue(':senha', password_hash($adminSenha, PASSWORD_DEFAULT));
            } else {
                $upd = $pdo->prepare(
                    'UPDATE usuarios SET nome = :nome, cpf = :cpf, perfil = "admin", ativo = 1, updated_at = NOW() WHERE id = :id'
                );
            }
            $upd->bindValue(':nome', $adminNome);
            $upd->bindValue(':cpf', $adminCpf, $adminCpf === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $upd->bindValue(':id', (int) $existingId, PDO::PARAM_INT);
            $upd->execute();
        } else {
            if (strlen($adminSenha) < 6) {
                return ['ok' => false, 'erro' => 'Para criar o Administrador, informe uma senha com pelo menos 6 caracteres.'];
            }
            $ins = $pdo->prepare(
                'INSERT INTO usuarios (nome, cpf, email, senha, perfil, ativo, created_at, updated_at)
                 VALUES (:nome, :cpf, :email, :senha, "admin", 1, NOW(), NOW())'
            );
            $ins->bindValue(':nome', $adminNome);
            $ins->bindValue(':cpf', $adminCpf, $adminCpf === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $ins->bindValue(':email', $adminEmail);
            $ins->bindValue(':senha', password_hash($adminSenha, PASSWORD_DEFAULT));
            $ins->execute();
        }

        // Atualiza dados da empresa/loja se enviados
        $lojaNome = trim((string) ($dados['loja_nome'] ?? ''));
        if ($lojaNome !== '') {
            $lojaDoc = preg_replace('/\D+/', '', (string) ($dados['loja_documento'] ?? '')) ?: '00000000000100';
            $lojaTel = preg_replace('/\D+/', '', (string) ($dados['loja_telefone'] ?? '')) ?: null;
            $lojaEnd = trim((string) ($dados['loja_endereco'] ?? '')) ?: null;
            $lojaPix = trim((string) ($dados['loja_pix'] ?? '')) ?: null;
            $lojaHor = trim((string) ($dados['loja_horario'] ?? 'Seg–Dom: 10h às 23h')) ?: 'Seg–Dom: 10h às 23h';

            $empId = $pdo->query('SELECT id FROM empresa ORDER BY id ASC LIMIT 1')->fetchColumn();
            if ($empId) {
                $upEmp = $pdo->prepare(
                    'UPDATE empresa
                     SET razao_social = :rs, nome_fantasia = :nf, documento = :doc, telefone = :tel,
                         endereco = :end, pix_chave_online = :pix, loja_horario = :hor, updated_at = NOW()
                     WHERE id = :id'
                );
                $upEmp->bindValue(':rs', $lojaNome);
                $upEmp->bindValue(':nf', $lojaNome);
                $upEmp->bindValue(':doc', $lojaDoc);
                $upEmp->bindValue(':tel', $lojaTel, $lojaTel === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
                $upEmp->bindValue(':end', $lojaEnd, $lojaEnd === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
                $upEmp->bindValue(':pix', $lojaPix, $lojaPix === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
                $upEmp->bindValue(':hor', $lojaHor);
                $upEmp->bindValue(':id', (int) $empId, PDO::PARAM_INT);
                $upEmp->execute();
            } else {
                $inEmp = $pdo->prepare(
                    'INSERT INTO empresa (tipo_pessoa, razao_social, nome_fantasia, documento, telefone, endereco, pix_chave_online, loja_horario, created_at, updated_at)
                     VALUES ("pj", :rs, :nf, :doc, :tel, :end, :pix, :hor, NOW(), NOW())'
                );
                $inEmp->bindValue(':rs', $lojaNome);
                $inEmp->bindValue(':nf', $lojaNome);
                $inEmp->bindValue(':doc', $lojaDoc);
                $inEmp->bindValue(':tel', $lojaTel, $lojaTel === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
                $inEmp->bindValue(':end', $lojaEnd, $lojaEnd === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
                $inEmp->bindValue(':pix', $lojaPix, $lojaPix === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
                $inEmp->bindValue(':hor', $lojaHor);
                $inEmp->execute();
            }
        }

        return ['ok' => true, 'mensagem' => 'Administrador e dados da Empresa salvos com sucesso!'];
    }

    /** Etapa 5: Gera dump SQL completo 100% em PHP/PDO (sem depender de mysqldump) */
    public function gerarBackupSql(): string
    {
        $pdo = $this->connection ?? Database::connection();
        $dbName = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();

        $out = [];
        $out[] = '-- ==========================================================================';
        $out[] = '-- Backup GEIN — Gestão Inteligente';
        $out[] = '-- Banco: ' . $dbName;
        $out[] = '-- Gerado em: ' . date('Y-m-d H:i:s');
        $out[] = '-- ==========================================================================';
        $out[] = 'SET NAMES utf8mb4;';
        $out[] = 'SET FOREIGN_KEY_CHECKS = 0;';
        $out[] = '';

        $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) ?: [];
        foreach ($tables as $table) {
            $tName = (string) $table;
            $createRow = $pdo->query("SHOW CREATE TABLE `{$tName}`")->fetch(PDO::FETCH_ASSOC);
            $createSql = $createRow['Create Table'] ?? '';
            if ($createSql === '') {
                continue;
            }

            $out[] = "-- Estrutura da tabela `{$tName}`";
            $out[] = "DROP TABLE IF EXISTS `{$tName}`;";
            $out[] = $createSql . ';';
            $out[] = '';

            // Colunas calculadas são reconstruídas pelo MariaDB ao restaurar.
            $campos = $pdo->query("SHOW COLUMNS FROM `{$tName}`")->fetchAll(PDO::FETCH_ASSOC);
            $gravaveis = array_filter($campos, static fn(array $c): bool => !str_contains($c['Extra'], 'GENERATED'));
            $lista = implode(', ', array_map(static fn(array $c): string => "`{$c['Field']}`", $gravaveis));
            $rows = $pdo->query("SELECT {$lista} FROM `{$tName}`")->fetchAll(PDO::FETCH_ASSOC) ?: [];
            if (!empty($rows)) {
                $cols = array_map(static fn(string $c): string => "`{$c}`", array_keys($rows[0]));
                $colList = implode(', ', $cols);

                foreach (array_chunk($rows, 100) as $chunk) {
                    $valuesList = [];
                    foreach ($chunk as $row) {
                        $vals = [];
                        foreach ($row as $v) {
                            $vals[] = $v === null ? 'NULL' : $pdo->quote((string) $v);
                        }
                        $valuesList[] = '(' . implode(', ', $vals) . ')';
                    }
                    $out[] = "INSERT INTO `{$tName}` ({$colList}) VALUES\n" . implode(",\n", $valuesList) . ';';
                }
                $out[] = '';
            }
        }

        $out[] = 'SET FOREIGN_KEY_CHECKS = 1;';
        $out[] = '';

        return implode("\n", $out);
    }

    /** Restaura um arquivo .sql enviado pelo usuário */
    public function restaurarBackupSql(string $sqlContent): array
    {
        if (trim($sqlContent) === '') {
            return ['ok' => false, 'erro' => 'O arquivo SQL enviado está vazio.'];
        }

        $pdo = $this->connection ?? Database::connection();
        $stmts = $this->splitSqlStatements($sqlContent);
        $executados = 0;
        $erros = [];

        try {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
            foreach ($stmts as $stmt) {
                try {
                    $pdo->exec($stmt);
                    $executados++;
                } catch (PDOException $e) {
                    $erros[] = mb_substr($e->getMessage(), 0, 180);
                    if (count($erros) >= 10) {
                        break;
                    }
                }
            }
        } catch (Throwable $e) {
            return ['ok' => false, 'erro' => 'Erro ao restaurar backup: ' . $e->getMessage()];
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        }

        return [
            'ok' => empty($erros),
            'executados' => $executados,
            'total_comandos' => count($stmts),
            'erros' => $erros,
            'mensagem' => empty($erros)
                ? "Backup restaurado com sucesso! {$executados} comandos SQL executados."
                : "Restore concluído com {$executados} comandos e " . count($erros) . ' aviso(s).',
        ];
    }

    /** Etapa 6: Importação de Produtos & Estoque por Planilha CSV */
    public function importarProdutosCsv(string $csvRaw, bool $criarNoCardapio = true): array
    {
        // Remove BOM UTF-8 e converte ISO-8859-1 se necessário
        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csvRaw) ?? $csvRaw;
        if (!mb_check_encoding($csv, 'UTF-8')) {
            $csv = mb_convert_encoding($csv, 'UTF-8', 'ISO-8859-1');
        }

        $lines = preg_split('/\r\n|\r|\n/', trim($csv)) ?: [];
        if (count($lines) < 2) {
            return ['ok' => false, 'erro' => 'A planilha precisa ter cabeçalho e pelo menos 1 linha de produto.'];
        }

        $firstLine = $lines[0];
        $delimiter = substr_count($firstLine, ';') >= substr_count($firstLine, ',') ? ';' : ',';
        $headers = array_map(
            static fn($h): string => strtolower(trim(preg_replace('/[^A-Za-z0-9_]/', '_', (string) $h))),
            str_getcsv($firstLine, $delimiter)
        );

        $pdo = $this->connection ?? Database::connection();
        $importados = 0;
        $atualizados = 0;
        $ignorados = 0;
        $erros = [];

        $checkEst = $pdo->prepare('SELECT id FROM estoque WHERE sku = :sku LIMIT 1');
        $insEst = $pdo->prepare(
            'INSERT INTO estoque (sku, descricao, categoria, unidade, quantidade, estoque_minimo, preco_custo, preco_venda, ativo, created_at, updated_at)
             VALUES (:sku, :desc, :cat, :un, :qtd, :min, :custo, :venda, 1, NOW(), NOW())'
        );
        $updEst = $pdo->prepare(
            'UPDATE estoque
             SET descricao = :desc, categoria = :cat, unidade = :un, quantidade = :qtd, preco_custo = :custo, preco_venda = :venda, ativo = 1, updated_at = NOW()
             WHERE id = :id'
        );
        $checkPrd = $pdo->prepare('SELECT id FROM produtos WHERE sku = :sku LIMIT 1');
        $insPrd = $pdo->prepare(
            'INSERT INTO produtos (sku, nome, descricao, categoria, preco_venda, estoque_id, permite_personalizar, ativo, created_at, updated_at)
             VALUES (:sku, :nome, :desc, :cat, :venda, :est_id, 0, 1, NOW(), NOW())'
        );
        $updPrd = $pdo->prepare(
            'UPDATE produtos
             SET nome = :nome, descricao = :desc, categoria = :cat, preco_venda = :venda, estoque_id = :est_id, ativo = 1, updated_at = NOW()
             WHERE id = :id'
        );

        for ($i = 1; $i < count($lines); $i++) {
            $line = trim($lines[$i]);
            if ($line === '') {
                continue;
            }
            $cols = str_getcsv($line, $delimiter);
            $row = [];
            foreach ($headers as $idx => $key) {
                $row[$key] = trim((string) ($cols[$idx] ?? ''));
            }

            $nome = $row['nome'] ?? $row['produto'] ?? $row['descricao'] ?? '';
            if ($nome === '') {
                $ignorados++;
                continue;
            }

            $sku = strtoupper(trim($row['sku'] ?? $row['codigo'] ?? ''));
            if ($sku === '') {
                $sku = 'IMP-' . str_pad((string) $i, 4, '0', STR_PAD_LEFT);
            }
            $categoria = ($row['categoria'] ?? '') !== '' ? $row['categoria'] : 'Geral';
            $unidade = ($row['unidade'] ?? '') !== '' ? $row['unidade'] : 'un';
            $qtd = max(0, (int) str_replace(',', '.', $row['quantidade'] ?? $row['estoque'] ?? '10'));
            $custo = max(0.0, (float) str_replace(',', '.', preg_replace('/[^\d,.-]/', '', $row['preco_custo'] ?? $row['custo'] ?? '0')));
            $venda = max(0.0, (float) str_replace(',', '.', preg_replace('/[^\d,.-]/', '', $row['preco_venda'] ?? $row['preco'] ?? '0')));
            $descLonga = $row['descricao'] ?? $row['detalhes'] ?? '';

            try {
                $checkEst->bindValue(':sku', $sku);
                $checkEst->execute();
                $estId = $checkEst->fetchColumn();

                if ($estId) {
                    $updEst->bindValue(':desc', $nome);
                    $updEst->bindValue(':cat', $categoria);
                    $updEst->bindValue(':un', $unidade);
                    $updEst->bindValue(':qtd', $qtd, PDO::PARAM_INT);
                    $updEst->bindValue(':custo', $custo);
                    $updEst->bindValue(':venda', $venda);
                    $updEst->bindValue(':id', (int) $estId, PDO::PARAM_INT);
                    $updEst->execute();
                    $atualizados++;
                } else {
                    $insEst->bindValue(':sku', $sku);
                    $insEst->bindValue(':desc', $nome);
                    $insEst->bindValue(':cat', $categoria);
                    $insEst->bindValue(':un', $unidade);
                    $insEst->bindValue(':qtd', $qtd, PDO::PARAM_INT);
                    $insEst->bindValue(':min', 5, PDO::PARAM_INT);
                    $insEst->bindValue(':custo', $custo);
                    $insEst->bindValue(':venda', $venda);
                    $insEst->execute();
                    $estId = (int) $pdo->lastInsertId();
                    $importados++;
                }

                if ($criarNoCardapio) {
                    $checkPrd->bindValue(':sku', $sku);
                    $checkPrd->execute();
                    $prdId = $checkPrd->fetchColumn();
                    if ($prdId) {
                        $updPrd->bindValue(':nome', $nome);
                        $updPrd->bindValue(':desc', $descLonga);
                        $updPrd->bindValue(':cat', $categoria);
                        $updPrd->bindValue(':venda', $venda);
                        $updPrd->bindValue(':est_id', (int) $estId, PDO::PARAM_INT);
                        $updPrd->bindValue(':id', (int) $prdId, PDO::PARAM_INT);
                        $updPrd->execute();
                    } else {
                        $insPrd->bindValue(':sku', $sku);
                        $insPrd->bindValue(':nome', $nome);
                        $insPrd->bindValue(':desc', $descLonga);
                        $insPrd->bindValue(':cat', $categoria);
                        $insPrd->bindValue(':venda', $venda);
                        $insPrd->bindValue(':est_id', (int) $estId, PDO::PARAM_INT);
                        $insPrd->execute();
                    }
                }
            } catch (Throwable $e) {
                $erros[] = "Linha " . ($i + 1) . " ({$sku}): " . mb_substr($e->getMessage(), 0, 120);
            }
        }

        return [
            'ok' => true,
            'importados' => $importados,
            'atualizados' => $atualizados,
            'ignorados' => $ignorados,
            'erros' => $erros,
            'mensagem' => "Importação concluída: {$importados} novo(s), {$atualizados} atualizado(s), {$ignorados} ignorado(s).",
        ];
    }

    /** Etapa 7: Validação final de saúde do sistema */
    public function validacaoFinal(): array
    {
        $itens = [];
        $dbOk = false;
        $tabelas = 0;
        $admins = 0;
        $produtos = 0;
        $empresaNome = '';

        try {
            $pdo = $this->connection ?? Database::connection();
            $dbOk = true;
            $tabelas = count($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) ?: []);
            $admins = (int) $pdo->query("SELECT COUNT(*) FROM usuarios WHERE perfil = 'admin' AND ativo = 1")->fetchColumn();
            $produtos = (int) $pdo->query('SELECT COUNT(*) FROM produtos WHERE ativo = 1')->fetchColumn();
            $empresaNome = (string) ($pdo->query('SELECT COALESCE(nome_fantasia, razao_social) FROM empresa LIMIT 1')->fetchColumn() ?: '');
        } catch (Throwable) {
        }

        $itens[] = ['label' => 'Conexão com Banco de Dados', 'ok' => $dbOk, 'detalhe' => $dbOk ? 'Conectado com sucesso' : 'Sem conexão'];
        $itens[] = ['label' => 'Estrutura de Tabelas (Migrações)', 'ok' => $tabelas >= 15, 'detalhe' => "{$tabelas} tabela(s) encontrada(s)"];
        $itens[] = ['label' => 'Conta Super Admin Ativa', 'ok' => $admins > 0, 'detalhe' => "{$admins} administrador(es) ativo(s)"];
        $itens[] = ['label' => 'Empresa / Loja Configurada', 'ok' => $empresaNome !== '', 'detalhe' => $empresaNome !== '' ? $empresaNome : 'Não configurada'];
        $itens[] = ['label' => 'Produtos no Cardápio Online', 'ok' => $produtos > 0, 'detalhe' => "{$produtos} produto(s) ativo(s)"];
        $itens[] = ['label' => 'Trava de Segurança do Instalador', 'ok' => $this->isLocked(), 'detalhe' => $this->isLocked() ? 'Travado (somente Super Admin)' : 'Aberto (recomenda-se travar em produção)'];

        return [
            'ok' => $dbOk && $tabelas >= 15 && $admins > 0,
            'itens' => $itens,
            'locked' => $this->isLocked(),
        ];
    }

    /** Divide um script SQL em instruções individuais respeitando strings e comentários */
    private function splitSqlStatements(string $sql): array
    {
        $sql = preg_replace('/^\xEF\xBB\xBF/', '', $sql) ?? $sql;
        $stmts = [];
        $buf = '';
        $inSingle = false;
        $inDouble = false;
        $inLineComment = false;
        $inBlockComment = false;
        $len = strlen($sql);

        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            $next = $i + 1 < $len ? $sql[$i + 1] : '';

            if ($inLineComment) {
                if ($ch === "\n") {
                    $inLineComment = false;
                }
                continue;
            }
            if ($inBlockComment) {
                if ($ch === '*' && $next === '/') {
                    $inBlockComment = false;
                    $i++;
                }
                continue;
            }

            if (!$inSingle && !$inDouble) {
                if ($ch === '-' && $next === '-' && ($i + 2 >= $len || ctype_space($sql[$i + 2]))) {
                    $inLineComment = true;
                    $i++;
                    continue;
                }
                if ($ch === '#') {
                    $inLineComment = true;
                    continue;
                }
                if ($ch === '/' && $next === '*') {
                    $inBlockComment = true;
                    $i++;
                    continue;
                }
            }

            if ($ch === "'" && !$inDouble) {
                $escaped = $i > 0 && $sql[$i - 1] === '\\';
                if (!$escaped) {
                    $inSingle = !$inSingle;
                }
            } elseif ($ch === '"' && !$inSingle) {
                $escaped = $i > 0 && $sql[$i - 1] === '\\';
                if (!$escaped) {
                    $inDouble = !$inDouble;
                }
            }

            if ($ch === ';' && !$inSingle && !$inDouble) {
                $trimmed = trim($buf);
                if ($trimmed !== '') {
                    $stmts[] = $trimmed;
                }
                $buf = '';
                continue;
            }

            $buf .= $ch;
        }

        $last = trim($buf);
        if ($last !== '') {
            $stmts[] = $last;
        }

        return $stmts;
    }
}
