<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Services\InstallerService;
use PDO;
use Throwable;

class InstallerController extends Controller
{
    public function __construct(private readonly InstallerService $installer = new InstallerService())
    {
    }

    private function guardAccess(): bool
    {
        if (\App\Core\Empresas::ativa()) {
            http_response_code(403);
            return false;
        }
        if (!$this->installer->isLocked() || Auth::isSuperAdmin()) {
            return true;
        }

        if ($this->wantsJson()) {
            $this->json(['ok' => false, 'erro' => 'Instalador travado. Faça login como Super Admin para acessar.'], 403);
            return false;
        }

        $this->redirect('/login', 'error', 'O Auto-Instalador está travado. Entre como Super Admin para acessar.');
        return false;
    }

    public function index(): void
    {
        if (!$this->guardAccess()) {
            return;
        }

        $diagnostico = $this->installer->diagnostico();
        $dbConfig = $this->installer->configAtual();
        $migracoesInfo = $this->installer->listarMigracoes();
        $validacao = $this->installer->validacaoFinal();
        $locked = $this->installer->isLocked();

        $adminAtual = null;
        $empresaAtual = null;
        try {
            $pdo = Database::connection();
            $adminAtual = $pdo->query("SELECT nome, email, cpf FROM usuarios WHERE perfil = 'admin' ORDER BY id ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC) ?: null;
            $empresaAtual = $pdo->query('SELECT nome_fantasia, razao_social, documento, telefone, endereco, pix_chave_online, loja_horario FROM empresa ORDER BY id ASC LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (Throwable) {
        }

        $viewFile = __DIR__ . '/../Views/instalador/index.php';
        require $viewFile;
    }

    public function testarBanco(): void
    {
        if (!$this->guardAccess()) return;
        $this->json($this->installer->testarConexao($this->input()), 200);
    }

    public function salvarBanco(): void
    {
        if (!$this->guardAccess()) return;
        $this->json($this->installer->salvarECriarBanco($this->input()), 200);
    }

    public function migrar(): void
    {
        if (!$this->guardAccess()) return;
        $input = $this->input();
        $arquivo = trim((string) ($input['arquivo'] ?? '')) ?: null;
        $this->json($this->installer->executarMigracoes($arquivo), 200);
    }

    public function salvarAdminEmpresa(): void
    {
        if (!$this->guardAccess()) return;
        $this->json($this->installer->salvarAdminEEmpresa($this->input()), 200);
    }

    public function baixarBackup(): void
    {
        if (!$this->guardAccess()) return;
        $sql = $this->installer->gerarBackupSql();
        $filename = 'gein-backup-' . date('Y-m-d_H-i-s') . '.sql';

        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($sql));
        echo $sql;
        exit;
    }

    public function restaurarBackup(): void
    {
        if (!$this->guardAccess()) return;
        if (empty($_FILES['backup_sql']['tmp_name']) || (int) ($_FILES['backup_sql']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $this->json(['ok' => false, 'erro' => 'Selecione um arquivo .sql válido para restaurar.'], 200);
            return;
        }
        $sql = (string) file_get_contents((string) $_FILES['backup_sql']['tmp_name']);
        $this->json($this->installer->restaurarBackupSql($sql), 200);
    }

    public function modeloCsv(): void
    {
        if (!$this->guardAccess()) return;
        $bom = "\xEF\xBB\xBF";
        $csv = $bom
            . "nome;sku;categoria;preco_venda;preco_custo;quantidade;unidade;descricao\r\n"
            . "X-Burguer Artesanal;LAN-010;Lanches;28.90;11.50;25;un;Blend 160g, queijo cheddar e pão brioche\r\n"
            . "Batata Frita Média;POR-001;Porções;16.00;5.20;40;un;Porção crocante 300g com páprica\r\n"
            . "Suco Natural Laranja 500ml;BEB-010;Bebidas;10.50;3.40;30;un;Espremido na hora sem conservantes\r\n";

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="gein-modelo-produtos.csv"');
        echo $csv;
        exit;
    }

    public function importarCsv(): void
    {
        if (!$this->guardAccess()) return;
        if (empty($_FILES['planilha_csv']['tmp_name']) || (int) ($_FILES['planilha_csv']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $this->json(['ok' => false, 'erro' => 'Selecione um arquivo .csv válido para importar.'], 200);
            return;
        }
        $csv = (string) file_get_contents((string) $_FILES['planilha_csv']['tmp_name']);
        $criarCardapio = !isset($_POST['criar_cardapio']) || (string) $_POST['criar_cardapio'] === '1';
        $this->json($this->installer->importarProdutosCsv($csv, $criarCardapio), 200);
    }

    public function validar(): void
    {
        if (!$this->guardAccess()) return;
        $this->json($this->installer->validacaoFinal(), 200);
    }

    public function toggleTrava(): void
    {
        if (!$this->guardAccess()) return;
        $input = $this->input();
        $lock = !empty($input['lock']);
        $this->installer->setLocked($lock);
        $this->json([
            'ok' => true,
            'locked' => $this->installer->isLocked(),
            'mensagem' => $lock
                ? 'Instalador travado com sucesso! Agora somente o Super Admin autenticado pode acessá-lo.'
                : 'Trava removida. Lembre-se de travar novamente em produção.',
        ], 200);
    }
}
