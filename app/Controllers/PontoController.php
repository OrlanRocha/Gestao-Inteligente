<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Models\PontoModel;
use App\Models\UserModel;
use InvalidArgumentException;

class PontoController extends Controller
{
    public function __construct(
        private readonly PontoModel $ponto = new PontoModel(),
        private readonly UserModel $users = new UserModel()
    ) {
    }

    public function index(): void
    {
        $registros = $this->ponto->todos();
        $abertos = $this->ponto->abertos();

        if ($this->wantsJson()) {
            $this->json([
                'data' => $registros,
                'abertos' => $abertos,
            ]);
            return;
        }

        $this->render('ponto/index', [
            'title' => 'Marcação de Ponto',
            'registros' => $registros,
            'abertos' => $abertos,
            'colaboradores' => $this->users->ativos(),
        ]);
    }

    private function dados(): array
    {
        $input=$this->input();
        if (!Session::verifyCsrf($input['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)
            || (string)($input['_uo'] ?? $_SERVER['HTTP_X_GEIN_UO'] ?? '') !== (string)Auth::unidade()) {
            throw new \DomainException('Atualize a página e confira a unidade antes de registrar o ponto.');
        }
        return $input;
    }

    private function horario(string $valor): string
    {
        $valor=str_replace('T',' ',trim($valor));
        if ($valor==='') return date('Y-m-d H:i:s');
        if (strlen($valor)===16) $valor.=':00';
        $data=\DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$valor);
        if (!$data || $data->format('Y-m-d H:i:s')!==$valor || $data->getTimestamp()>time()) {
            throw new \DomainException('Confira a data e a hora. O ponto precisa ser registrado até o horário atual.');
        }
        return $valor;
    }

    public function abrir(): void
    {
        $input = $this->dados();
        $colaborador = (int) ($input['colaborador_id'] ?? Auth::id() ?? 0);
        $inicio = $this->horario((string) ($input['inicio'] ?? ''));
        $observacao = trim((string) ($input['observacao'] ?? ''));

        if (mb_strlen($observacao)>255) throw new InvalidArgumentException('Use até 255 caracteres na observação.');
        if ($colaborador <= 0 || !in_array($colaborador,array_map('intval',array_column($this->users->ativos(),'id')),true)) {
            throw new InvalidArgumentException('Selecione um colaborador válido.');
        }

        $id = $this->ponto->abrir([
            'colaborador_id' => $colaborador,
            'inicio' => $inicio,
            'observacao' => $observacao,
        ]);

        if ($this->wantsJson()) {
            $this->json([
                'message' => 'Ponto aberto com sucesso.',
                'id' => $id,
            ], 201);
            return;
        }

        $this->redirect('/ponto', 'success', 'Turno iniciado com sucesso!');
    }

    public function encerrar(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Registro de ponto inválido.');
        }

        $input = $this->dados();
        $fim = $this->horario((string) ($input['fim'] ?? ''));
        $this->ponto->encerrar($id, $fim);

        if ($this->wantsJson()) {
            $this->json(['message' => 'Ponto encerrado com sucesso.']);
            return;
        }

        $this->redirect('/ponto', 'success', 'Turno encerrado com sucesso!');
    }
}
