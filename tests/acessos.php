<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Models\DeliveryModel;
use App\Models\MotoboyModel;
use App\Models\NotificacaoModel;
use App\Models\PerfilModel;
use App\Models\UserModel;
use App\Services\HierarquiaEquipe;

function testarAcessos(PDO $db): void
{
    $users = new UserModel($db);
    $perfis = (new PerfilModel($db))->all();
    $db->exec("INSERT INTO perfis_permissoes (codigo, nome, nivel, permissoes) VALUES ('auxiliar', 'Auxiliar', 15, '[]')");
    $aux = $users->create(['nome' => 'Auxiliar', 'email' => 'auxiliar@example.org', 'senha' => bin2hex(random_bytes(12)), 'perfil' => 'auxiliar']);
    verificar($users->find($aux)['perfil'] === 'auxiliar', 'perfil personalizado preservado');
    $regra = new HierarquiaEquipe(4, 'dono', $perfis, 1);
    verificar($regra->visivel($users->find(2)) && !$regra->visivel($users->find(1))
        && !$regra->visivel(['id' => 5, 'perfil' => 'dono', 'lojista_id' => 1])
        && !$regra->visivel(['id' => 6, 'perfil' => 'operador', 'lojista_id' => 2])
        && !$regra->atribuivel('admin') && $regra->atribuivel('gerente'), 'hierarquia da equipe');
    $gerente = new HierarquiaEquipe(5, 'gerente', $perfis, 1);
    verificar(!$gerente->atribuivel('gerente') && !$gerente->atribuivel('desconhecido'), 'atribuição limitada ao nível inferior');

    $dono = $users->find(4);
    verificar(Auth::login($dono, $users) && !isset(Auth::user()['assinatura']), 'sessão do lojista da instalação');
    $db->exec("UPDATE lojistas SET status='suspenso'");
    Auth::revalidar($users);
    verificar(!Auth::check() && !$users->contaDaInstalacao(2) && $users->contaDaInstalacao(1), 'suspensão preserva apenas acesso administrativo');
    $db->exec("UPDATE lojistas SET status='ativo'");
    $db->exec("INSERT INTO lojistas (usuario_id,nome_fantasia,razao_social,documento,responsavel_nome,email)
               VALUES (NULL,'Outra','Outra','987','Outro','outra@example.org')");
    verificar($users->contaDaInstalacao(4) !== null, 'novo cadastro de lojista mantém a loja da instalação');
    $db->exec('UPDATE empresa SET lojista_id = NULL');
    verificar(!$users->contaDaInstalacao(4), 'base ambígua requer vínculo explícito');
    $db->exec('UPDATE empresa SET lojista_id = 2');
    verificar(!$users->contaDaInstalacao(4) && !$users->contaDaInstalacao(3) && !$users->contaDaInstalacao(2),
        'dono, funcionário e entregador de outra loja não acessam a instalação');
    $db->exec('UPDATE empresa SET lojista_id = 1');

    $email = 'equipe@example.org';
    $id = $users->create(['nome' => 'Equipe', 'email' => $email, 'senha' => bin2hex(random_bytes(12)), 'ativo' => 0]);
    verificar(!$users->contaDaInstalacao($id) && !$users->createPasswordReset($email), 'conta pendente');
    $users->update($id, ['ativo' => 1]);
    verificar(Auth::login($users->find($id), $users), 'ativação da conta');
    $token = $users->createPasswordReset($email);
    $outro = $users->createPasswordReset($email);
    $nova = bin2hex(random_bytes(12));
    verificar($users->resetPasswordByToken($token, $nova) && !$users->resetPasswordByToken($token, $nova)
        && !$users->resetPasswordByToken($outro, $nova) && $users->authenticate($email, $nova), 'redefinição invalida todos os links');
    Auth::revalidar($users);
    verificar(!Auth::check(), 'troca de senha encerra sessão anterior');
    Auth::login($users->find($id), $users);
    $users->update($id, ['perfil' => 'cozinha']);
    Auth::revalidar($users);
    verificar(!Auth::check(), 'mudança de perfil encerra sessão anterior');

    $notas = new NotificacaoModel($db);
    $geral = $notas->criar('sistema', 'Geral', 'Teste');
    $privada = $notas->criar('sistema', 'Privada', 'Teste', null, 2);
    $pendentes = $notas->contarNaoLidas(2);
    $notas->marcarComoLida($privada, 3);
    $notas->excluir($privada, 3);
    $notas->marcarTodasComoLidas(3);
    $notas->excluir($geral, 3);
    verificar($geral && $privada && $notas->contarNaoLidas(3) === 0 && $notas->contarNaoLidas(2) === $pendentes
        && in_array($geral, array_column($notas->listar(2), 'id')) && !in_array($geral, array_column($notas->listar(3), 'id')), 'leitura e exclusão individuais');
    $notas->marcarComoLida($geral, 2);
    $notas->marcarTodasComoLidas(2);
    verificar($notas->contarNaoLidas(2) === 0, 'leitura individual e em lote');

    $delivery = new DeliveryModel($db);
    $portal = new MotoboyModel($db);
    $novo = $portal->create(['nome' => 'Teste de vínculo']);
    verificar($portal->find($novo) && count($portal->all('Teste de vínculo')) === 1, 'cadastro de motoboy na loja atual');
    $db->exec("UPDATE motoboys SET lojista_id = 2 WHERE id = $novo");
    $portal->delete($novo);
    verificar(!$portal->find($novo) && !$portal->all('Teste de vínculo')
        && $db->query("SELECT id FROM motoboys WHERE id = $novo")->fetchColumn(), 'motoboy de outra loja não aparece nem pode ser removido');
    verificar(array_column($delivery->motoboysDisponiveis(), 'id') == [3], 'seleção de entregadores da loja');
    recusar(fn() => $delivery->atribuirMotoboy(3, 2, 'aceito'));
    $perfil = array_column($perfis, null, 'codigo')['entregador']['permissoes_lista'];
    verificar(in_array('minhas_entregas', $perfil) && !in_array('delivery', $perfil), 'portal do entregador sem Kanban geral');
    $delivery->avancarEntrega(3, 3, 'aceitar');
    recusar(fn() => $delivery->avancarEntrega(3, 2, 'aceitar'));
    recusar(fn() => $delivery->avancarEntrega(3, 2, 'iniciar'));
    recusar(fn() => $delivery->avancarEntrega(3, 3, 'concluir'));
    verificar(in_array(3, array_column($portal->entregasDoDiaParaUsuario(3)['ativas'], 'id'))
        && !in_array(3, array_column($portal->entregasDoDiaParaUsuario(2)['ativas'], 'id')), 'visibilidade da rota atribuída');
    $delivery->avancarEntrega(3, 3, 'iniciar');
    $portal->registrarLocalizacaoPedido(3, 'inicio', -23.5, -46.6, 3);
    $portal->registrarLocalizacaoPedido(3, 'inicio', -20, -40, 2);
    verificar((float) $db->query('SELECT inicio_rota_lat FROM pedidoloja WHERE id=3')->fetchColumn() === -23.5, 'GPS restrito ao responsável');
    recusar(fn() => $delivery->avancarEntrega(3, 2, 'concluir'));
    $delivery->avancarEntrega(3, 3, 'concluir');
    verificar($db->query('SELECT status FROM pedidoloja WHERE id=3')->fetchColumn() === 'concluido', 'somente o responsável conclui a entrega');
}
