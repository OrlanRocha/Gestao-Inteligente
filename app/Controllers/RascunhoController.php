<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth,Controller,Database,Session};
use App\Services\Rascunhos;

final class RascunhoController extends Controller
{
    private const CENTRAL = '/dashboard/pendencias';

    public function central(): void
    {
        header('Cache-Control: no-store');
        $tarefas=[];
        if (Auth::plataforma()) {
            $abertos=(int)Database::connection()->query('SELECT COUNT(*) FROM rede_chamados WHERE respondido IS NULL')->fetchColumn();
            if ($abertos) $tarefas[]=['Chamados sem resposta',$abertos,'Abra o chamado, leia a dúvida do lojista e responda para encerrar.','/plataforma#chamados','Atender chamados'];
            if (Auth::isSuperAdmin() && \App\Core\Empresas::ativa() && \App\Core\Empresas::id()==='principal') {
                $fila=Database::connection()->query('SELECT estado FROM painel_fila ORDER BY id DESC LIMIT 20')->fetchAll(\PDO::FETCH_COLUMN);
                $falhas=count(array_keys($fila,'falhou',true));
                if ($falhas) $tarefas[]=['Cadastros com falha',$falhas,'Confira o endereço da empresa e o andamento do cadastro antes de tentar novamente.','/plataforma#andamento','Conferir cadastros'];
            }
        } else {
            if (Auth::can('pos') || Auth::can('estoque')) {
                $resumo=(new \App\Models\DashboardModel())->overview();
                if (Auth::can('pos') && $resumo['pedidosAbertos']) $tarefas[]=['Pedidos em aberto',$resumo['pedidosAbertos'],'Confira o andamento de cada pedido antes de marcar como concluído.','/pos#abertos','Ver pedidos'];
                if (Auth::can('estoque') && $resumo['estoqueBaixo']) $tarefas[]=['Itens com estoque baixo',$resumo['estoqueBaixo'],'Confira a quantidade na loja e veja o que precisa comprar.','/estoque#reposicao','Conferir estoque'];
            }
            if (Auth::can('ponto')) {
                $turnos=(new \App\Models\PontoModel())->abertos();
                if ($turnos) $tarefas[]=['Turnos em andamento',count($turnos),'Confira quem ainda está trabalhando. Registre a saída somente quando o turno terminar.','/ponto','Conferir ponto'];
            }
            $avisos=(new \App\Models\NotificacaoModel())->contarNaoLidas(Auth::id());
            if ($avisos) $tarefas[]=['Avisos não lidos',$avisos,'Leia os avisos da equipe e marque os que já conferiu.','/notificacoes','Ler avisos'];
        }
        $this->render('dashboard/pendencias',[
            'title'=>'Rascunhos e pendências','rascunhos'=>Rascunhos::listar(),'tarefas'=>$tarefas,
        ]);
    }

    public function lembrete(): void
    {
        $rota=(string)($_POST['cadastro'] ?? '');
        $acao=$_POST['acao'] ?? '';
        if (!Session::verifyCsrf($_POST['csrf'] ?? null) || (string)($_POST['_uo'] ?? '') !== (string)Auth::unidade()
            || !Rascunhos::permitido($rota) || !in_array($acao,['hora','dia','cancelar','descartar'],true)) {
            $this->redirect(self::CENTRAL,'error','Atualize a central e tente novamente.');
            return;
        }
        $horas=$acao==='dia' ? 24 : 1;
        $sql=match ($acao) {
            'descartar'=>'DELETE FROM cadastro_rascunhos',
            'cancelar'=>'UPDATE cadastro_rascunhos SET lembrar_em=NULL, atualizado=atualizado',
            default=>"UPDATE cadastro_rascunhos SET lembrar_em=NOW()+INTERVAL $horas HOUR, atualizado=atualizado",
        };
        $q=Database::connection()->prepare($sql." WHERE usuario_id=? AND unidade_id=? AND cadastro=? AND versao=?
            AND atualizado > NOW() - INTERVAL 30 DAY + INTERVAL ".(in_array($acao,['hora','dia'],true)?$horas:0)." HOUR");
        $q->execute([Auth::id(),Auth::unidade(),$rota,$_POST['versao'] ?? '']);
        if (!$q->rowCount()) {
            $this->redirect(self::CENTRAL,'error','Nada foi alterado. Confira a versão e o prazo do rascunho.');
            return;
        }
        $this->redirect(self::CENTRAL,'success',match($acao) {
            'descartar'=>'Rascunho descartado.', 'cancelar'=>'Lembrete cancelado.',
            default=>'Lembrete agendado. Você verá o aviso ao abrir o sistema depois do horário escolhido.',
        });
    }

    public function sincronizar(): void
    {
        header('Cache-Control: no-store');
        $d = $this->input();
        $d['acao'] ??= '';
        $rota = is_string($d['rota'] ?? null) ? $d['rota'] : '';
        [$tipo,$nomes] = Rascunhos::permitido($rota) ?? [null,''];
        if (!$tipo || !Session::verifyCsrf($d['csrf'] ?? null) || ($d['_uo'] ?? null) !== Auth::unidade()) {
            $this->json(['erro'=>'Acesso indisponível'],403);
            return;
        }
        $db = Database::connection();
        $chave = [Auth::id(),Auth::unidade(),$rota];
        $onde = 'usuario_id=? AND unidade_id=? AND cadastro=?';
        if ($d['acao'] === 'ler') {
            $db->exec('DELETE FROM cadastro_rascunhos WHERE atualizado < NOW() - INTERVAL 30 DAY ORDER BY atualizado LIMIT 100');
            $q = $db->prepare("SELECT versao,dados FROM cadastro_rascunhos WHERE $onde AND atualizado >= NOW() - INTERVAL 30 DAY");
            $q->execute($chave);
            $linha = $q->fetch();
            $this->json(['versao'=>$linha['versao'] ?? '', 'dados'=>json_decode($linha['dados'] ?? 'null', true)]);
            return;
        }
        $versao = $d['versao'] ?? null;
        if (!is_string($versao) || ($versao !== '' && !preg_match('/^[a-f0-9]{32}$/D',$versao))) {
            $this->json([],422);
            return;
        }
        if ($d['acao'] === 'descartar') {
            $q = $db->prepare("DELETE FROM cadastro_rascunhos WHERE $onde AND versao=?");
            $q->execute([...$chave,$versao]);
            $this->json(['versao'=>''],$q->rowCount() ? 200 : 409);
            return;
        }
        $campos = $d['dados']['campos'] ?? null;
        if ($d['acao'] !== 'salvar' || !is_array($campos) || count($campos)>600) {
            $this->json([],422);
            return;
        }
        $permitidos = explode(' ',$nomes);
        foreach ($campos as $nome=>$valor) {
            $item = $tipo === '/estoque/compras' && preg_match('/^itens\[\d{1,3}\]\[(produto_id|quantidade|custo)\]$/D',(string)$nome);
            if ((!$item && !in_array($nome,$permitidos,true)) || !is_string($valor)) {
                $this->json([],422);
                return;
            }
        }
        $json = json_encode(['campos'=>$campos,'etapa'=>(int)($d['dados']['etapa'] ?? 0)],JSON_THROW_ON_ERROR);
        if (strlen($json)>48000) {
            $this->json([],413);
            return;
        }
        $nova = bin2hex(random_bytes(16));
        if ($versao === '') {
            $q = $db->prepare('INSERT IGNORE INTO cadastro_rascunhos(usuario_id,unidade_id,cadastro,versao,dados) VALUES (?,?,?,?,?)');
            $q->execute([...$chave,$nova,$json]);
        } else {
            $q = $db->prepare("UPDATE cadastro_rascunhos SET versao=?,dados=? WHERE $onde AND versao=?");
            $q->execute([$nova,$json,...$chave,$versao]);
        }
        $this->json(['versao'=>$nova],$q->rowCount() ? 200 : 409);
    }
}
