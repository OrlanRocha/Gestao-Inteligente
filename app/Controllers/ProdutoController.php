<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Models\EstoqueModel;
use App\Models\ProdutoModel;
use InvalidArgumentException;

class ProdutoController extends Controller
{
    public function __construct(
        private readonly ProdutoModel $produtos = new ProdutoModel(),
        private readonly EstoqueModel $estoque = new EstoqueModel()
    ) {
    }

    public function index(): void
    {
        $search = isset($_GET['q']) ? trim((string) $_GET['q']) : null;
        $lista = $this->produtos->all($search, false);
        $insumos = $this->estoque->all();

        if ($this->wantsJson()) {
            $this->json(['data' => $lista, 'insumos' => $insumos]);
            return;
        }

        $this->render('produtos/index', [
            'title' => 'Produtos & Ficha Técnica',
            'produtos' => $lista,
            'insumos' => $insumos,
            'search' => $search ?? '',
        ]);
    }

    public function store(): void
    {
        $input = $this->input();
        if (!empty($_FILES['imagem_file']['name']) && (int) ($_FILES['imagem_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $input['imagem'] = $this->salvarImagem($_FILES['imagem_file']);
        }
        $id = $this->produtos->create($input);
        Audit::log('produtos', 'criar_produto', sprintf('Criou produto #%d (%s)', $id, (string) ($input['nome'] ?? '')));

        if ($this->wantsJson()) {
            $this->json(['message' => 'Produto cadastrado com sucesso.', 'id' => $id], 201);
            return;
        }

        $this->redirect('/produtos', 'success', 'Produto cadastrado! Agora você pode montar a ficha técnica dele.');
    }

    public function update(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Produto inválido.');
        }

        $input = $this->input();
        if (!empty($_FILES['imagem_file']['name']) && (int) ($_FILES['imagem_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $input['imagem'] = $this->salvarImagem($_FILES['imagem_file']);
        }
        $this->produtos->update($id, $input);
        Audit::log('produtos', 'editar_produto', "Atualizou produto #{$id}");

        if ($this->wantsJson()) {
            $this->json(['message' => 'Produto atualizado com sucesso.']);
            return;
        }

        $this->redirect('/produtos', 'success', 'Produto atualizado com sucesso!');
    }

    public function destroy(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Produto inválido.');
        }

        $this->produtos->delete($id);
        Audit::log('produtos', 'excluir_produto', "Removeu produto #{$id}");

        if ($this->wantsJson()) {
            $this->json(['message' => 'Produto removido.']);
            return;
        }

        $this->redirect('/produtos', 'success', 'Produto removido do cardápio.');
    }

    public function adicionarComponente(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Produto inválido.');
        }

        $this->produtos->adicionarComponente($id, $this->input());
        Audit::log('produtos', 'adicionar_componente', "Adicionou componente de ficha técnica no produto #{$id}");

        if ($this->wantsJson()) {
            $this->json(['message' => 'Componente adicionado à ficha técnica.'], 201);
            return;
        }

        $this->redirect('/produtos', 'success', 'Ingrediente/componente adicionado à ficha técnica!');
    }

    public function removerComponente(array $params = []): void
    {
        $compId = (int) ($params['compId'] ?? 0);
        if ($compId <= 0) {
            throw new InvalidArgumentException('Componente inválido.');
        }

        $this->produtos->removerComponente($compId);

        if ($this->wantsJson()) {
            $this->json(['message' => 'Componente removido.']);
            return;
        }

        $this->redirect('/produtos', 'success', 'Ingrediente removido da ficha técnica.');
    }

    private function salvarImagem(array $file): string
    {
        $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif'], true)) {
            throw new InvalidArgumentException('Formato de imagem inválido. Use PNG, JPG, WEBP ou GIF.');
        }
        $dir = dirname(__DIR__, 2) . '/public/assets/uploads/produtos';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $nome = 'prd_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $destino = $dir . '/' . $nome;
        if (!(new \App\Models\RecursosModel())->upload((string) $file['tmp_name'], $destino)) {
            throw new InvalidArgumentException('Não foi possível salvar a imagem do produto.');
        }
        return '/assets/uploads/produtos/' . $nome;
    }
}
