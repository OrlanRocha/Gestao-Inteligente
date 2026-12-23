<?php
declare(strict_types=1);

use App\Core\Empresas;
use App\Services\{PainelSaas,FilaEmpresas};
use App\Models\UserModel;

function painelRecusa(callable $fn,string $nome): void
{
    try { $fn(); } catch (DomainException) { validarEmpresa(true,$nome); return; }
    throw new RuntimeException($nome);
}

$cat=tempnam(sys_get_temp_dir(),'painel');
$origem=explode('@',$db->query('SELECT USER()')->fetchColumn())[1];
if ($origem==='127.0.0.1') $origem='localhost';
putenv("GEIN_APP_DB_ORIGIN=$origem");
$c=['host'=>'127.0.0.1','port'=>3306,'database'=>$db->query('SELECT DATABASE()')->fetchColumn(),
    'username'=>getenv('TEST_USER') ?: 'root','password'=>getenv('TEST_PASSWORD') ?: '','options'=>[]];
file_put_contents($cat,json_encode(['principal'=>['database'=>$c['database'],'url'=>'http://localhost:8300']]));
Empresas::carregar($cat,$c['database'],null);
try {
    $gestao=new PainelSaas($db,1);
    PainelSaas::contrato($db,'suspender',[]);
    validarEmpresa(!(new UserModel($db))->contaDaInstalacao(2),'suspensão bloqueia a sessão do dono');
    PainelSaas::contrato($db,'ativar',[]);
    validarEmpresa((bool)(new UserModel($db))->contaDaInstalacao(2),'reativação libera a sessão');
    PainelSaas::contrato($db,'contrato',['plano'=>3,'vencimento'=>'2030-01-01']);
    validarEmpresa((int)$db->query('SELECT plano_id FROM assinaturas')->fetchColumn()===3,'plano central atualizado');
    painelRecusa(fn()=>PainelSaas::contrato($db,'contrato',['plano'=>1,'vencimento'=>'2030-02-31']),'data inválida recusada');
    $db->exec("INSERT INTO usuarios(nome,email,senha,perfil) VALUES ('Suporte','suporte@example.org','invalido','suporte_gein')");
    $uid=(int)$db->lastInsertId();
    $suporte=new PainelSaas($db,$uid);
    $dados=['acao'=>'autorizar','empresa_id'=>'principal','atendente'=>$uid,'minutos'=>15,'motivo'=>'Teste assistido'];
    $gestao->administrar($dados);
    $acesso=(int)$suporte->acessos(false)[0]['id'];
    validarEmpresa($suporte->diagnostico($acesso)['nome_fantasia']==='sul','diagnóstico autorizado');
    painelRecusa(fn()=>$gestao->diagnostico($acesso),'acesso pessoal intransferível');
    $gestao->administrar(['acao'=>'revogar','empresa_id'=>'principal','acesso'=>$acesso]);
    painelRecusa(fn()=>$suporte->diagnostico($acesso),'revogação imediata');
    $gestao->administrar($dados);
    $db->exec('UPDATE painel_suporte SET expira=NOW()-INTERVAL 1 MINUTE');
    validarEmpresa(!$suporte->acessos(false),'expiração do acesso');
    painelRecusa(fn()=>PainelSaas::dominio('https://fora.example'),'domínio sem autorização recusado');
    $pedido=['acao'=>'cadastrar','empresa_id'=>'central','url'=>'http://central.localhost:8300',
        'empresa'=>'Central','responsavel'=>'Loja','documento'=>'123','email'=>'dono@example.org',
        'admin'=>'gestao@example.org','senha'=>bin2hex(random_bytes(16)),'senha_admin'=>bin2hex(random_bytes(16)),'plano'=>2];
    $gestao->administrar($pedido);
    validarEmpresa(!str_contains($db->query('SELECT dados FROM painel_fila')->fetchColumn(),$pedido['senha']),'senha ausente na fila');
    $worker=new FilaEmpresas($db,$c,$cat);
    validarEmpresa($worker->executar()===0 && isset(Empresas::urls()['central']),'provisionamento completo de empresa');
    $gestao->administrar(['acao'=>'dominio','empresa_id'=>'central','url'=>'http://novo.localhost:8300']);
    validarEmpresa($worker->executar()===0 && Empresas::carregar($cat,$c['database'],'novo.localhost')
        && !Empresas::carregar($cat,$c['database'],'central.localhost'),'troca de domínio e remoção do anterior');
} finally {
    $gerado=json_decode(file_get_contents($cat),true)['central']['database'] ?? '';
    if (preg_match('/^gein[a-f0-9]{20}$/D',$gerado) && preg_match('/^[a-z0-9.-]+$/iD',$origem)) {
        $db->exec("DROP DATABASE $gerado");
        $db->exec("DROP USER '$gerado'@'$origem'");
    }
    unlink($cat);
    if (is_file($cat.'.lock')) unlink($cat.'.lock');
}
