<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Logger;
use App\Core\Session;
use App\Models\ClienteModel;
use App\Models\CupomModel;
use App\Models\EstoqueModel;
use App\Models\MeuPlanoModel;
use App\Models\PdvModel;
use App\Models\ProdutoModel;
use App\Services\NotificacaoService;
use InvalidArgumentException;

class LojaController extends Controller
{
    public function __construct(
        private readonly MeuPlanoModel $empresa = new MeuPlanoModel(),
        private readonly EstoqueModel $estoque = new EstoqueModel(),
        private readonly PdvModel $pdv = new PdvModel(),
        private readonly ClienteModel $clientes = new ClienteModel(),
        private readonly NotificacaoService $notificacoes = new NotificacaoService(),
        private readonly ProdutoModel $produtos = new ProdutoModel(),
        private readonly CupomModel $cupons = new CupomModel()
    ) {
    }

    public function index(): void
    {
        $empresa = $this->empresa->empresa();
        $filial=\App\Core\Database::connection()->query('SELECT nome,endereco FROM filiais WHERE id=gein_unidade() AND ativa=1 AND lojista_id=(SELECT lojista_id FROM empresa ORDER BY id LIMIT 1)')->fetch();
        if ($filial) {
            $empresa['nome_fantasia'].=' · '.$filial['nome'];
            $empresa['endereco']=$filial['endereco'];
        }
        $produtosCardapio = $this->produtos->disponiveisParaLoja();

        // Fallback se ainda não houver produtos no cardápio (também ocultando itens com saldo <= 1)
        if (empty($produtosCardapio)) {
            $est = $this->estoque->disponiveisParaVenda();
            foreach ($est as $e) {
                if ((int) ($e['quantidade'] ?? 0) <= 1) {
                    continue;
                }
                $produtosCardapio[] = [
                    'id' => (int) $e['id'],
                    'sku' => (string) $e['sku'],
                    'nome' => (string) $e['descricao'],
                    'descricao' => '',
                    'categoria' => (string) ($e['categoria'] ?? 'Geral'),
                    'preco_venda' => (float) $e['preco_venda'],
                    'imagem' => null,
                    'permite_personalizar' => 0,
                    'estoque_id' => (int) $e['id'],
                    'componentes' => [],
                    'origem_estoque' => true,
                ];
            }
        }

        $categorias = [];
        foreach ($produtosCardapio as $p) {
            $cat = trim((string) ($p['categoria'] ?? 'Geral')) ?: 'Geral';
            $categorias[$cat] = true;
        }

        $this->render('loja/index', [
            'title' => (string) ($empresa['nome_fantasia'] ?: 'Cardápio Online — Gestão Inteligente'),
            'empresa' => $empresa,
            'canais' => \App\Pagamentos\Configuracao::canais(\App\Core\Database::connection(),'loja_'.(int)($empresa['lojista_id'] ?? 0),true),
            'produtos' => $produtosCardapio,
            'categorias' => array_keys($categorias),
            'taxaEntrega' => (float) ($empresa['frete_taxa_fixa'] ?? 5.00),
            'permitePersonalizar' => !array_key_exists('loja_permite_personalizar', $empresa) || !empty($empresa['loja_permite_personalizar']),
        ], null);
    }

    /** Passo 1 do Checkout Guiado: recebe telefone, verifica cliente e envia OTP por WhatsApp (se habilitado) */
    public function verificarTelefone(): void
    {
        $input = $this->input();
        $telefone = trim((string) ($input['telefone'] ?? ''));
        $digits = preg_replace('/\D+/', '', $telefone) ?? '';
        if (strlen($digits) < 10) {
            $this->json(['ok' => false, 'erro' => 'Informe um WhatsApp / telefone válido com DDD.'], 422);
            return;
        }

        $emp = $this->empresa->empresa();
        $exigeOtp = !array_key_exists('loja_exigir_otp_whatsapp', $emp) || !empty($emp['loja_exigir_otp_whatsapp']);
        $cliente = $this->clientes->findByTelefone($telefone);

        $clientePayload = $cliente ? [
            'id' => (int) $cliente['id'],
            'nome' => (string) $cliente['razao_social'],
            'email' => (string) ($cliente['email'] ?? ''),
            'telefone' => (string) ($cliente['telefone'] ?? $telefone),
            'endereco' => (string) ($cliente['endereco'] ?? ''),
        ] : null;

        if (!$exigeOtp) {
            $this->json([
                'ok' => true,
                'exige_otp' => false,
                'cliente_existe' => $clientePayload !== null,
                'cliente' => $clientePayload,
            ]);
            return;
        }

        $codigo = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        Session::set('loja_otp', [
            'telefone' => $digits,
            'codigo' => $codigo,
            'expira' => time() + 600,
            'cliente' => $clientePayload,
            'verificado' => false,
        ]);

        $nomeLoja = (string) ($emp['nome_fantasia'] ?: ($emp['razao_social'] ?? 'Loja GEIN'));
        $msg = "Seu código de verificação na *{$nomeLoja}* é: *{$codigo}*. Válido por 10 minutos.";
        $envio = $this->notificacoes->enviarManual('whatsapp', $digits, '', $msg);

        $this->json([
            'ok' => true,
            'exige_otp' => true,
            'cliente_existe' => $clientePayload !== null,
            'enviado_whatsapp' => (bool) ($envio['ok'] ?? false),
            // Se Evolution API não estiver conectada no ambiente local, exibe código para validação imediata
            'codigo_demo' => empty($envio['ok']) ? $codigo : null,
            'mensagem' => !empty($envio['ok'])
                ? 'Enviamos um código de 6 dígitos no seu WhatsApp!'
                : 'WhatsApp da loja em modo de demonstração — use o código exibido abaixo para continuar.',
        ]);
    }

    /** Passo 2 do Checkout Guiado: confirma código OTP e devolve dados salvos do cliente */
    public function confirmarCodigo(): void
    {
        $input = $this->input();
        $codigoInformado = preg_replace('/\D+/', '', (string) ($input['codigo'] ?? '')) ?? '';
        $otp = Session::get('loja_otp');

        if (!is_array($otp) || time() > (int) ($otp['expira'] ?? 0)) {
            $this->json(['ok' => false, 'erro' => 'Código expirado. Solicite um novo código.'], 422);
            return;
        }

        if ($codigoInformado === '' || $codigoInformado !== (string) ($otp['codigo'] ?? '')) {
            $this->json(['ok' => false, 'erro' => 'Código incorreto. Verifique os 6 dígitos e tente novamente.'], 422);
            return;
        }

        $otp['verificado'] = true;
        Session::set('loja_otp', $otp);

        $cliente = $otp['cliente'] ?? null;
        $this->json([
            'ok' => true,
            'cliente_existe' => is_array($cliente),
            'cliente' => $cliente,
        ]);
    }

    /** Reverse geocoding: converte coordenadas GPS (lat, lng) em endereço legível */
    public function enderecoPorGps(): void
    {
        $input = $this->input();
        $lat = isset($input['lat']) ? (float) $input['lat'] : null;
        $lng = isset($input['lng']) ? (float) $input['lng'] : null;

        if ($lat === null || $lng === null || abs($lat) > 90 || abs($lng) > 180) {
            $this->json(['ok' => false, 'erro' => 'Coordenadas GPS inválidas.'], 422);
            return;
        }

        if (!function_exists('curl_init')) {
            $this->json(['ok' => false, 'erro' => 'Serviço de geolocalização indisponível no servidor.'], 500);
            return;
        }

        $url = sprintf(
            'https://nominatim.openstreetmap.org/reverse?format=json&lat=%.7f&lon=%.7f&addressdetails=1&accept-language=pt-BR',
            $lat,
            $lng
        );
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 6,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_USERAGENT => 'GEIN-GestaoInteligente/2.1',
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        $resp = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code !== 200 || !is_string($resp)) {
            $this->json([
                'ok' => true,
                'endereco' => sprintf('Lat %.5f, Lng %.5f', $lat, $lng),
                'coordenadas' => sprintf('%.6f, %.6f', $lat, $lng),
                'aproximado' => true,
            ]);
            return;
        }

        $json = json_decode($resp, true);
        $addr = is_array($json['address'] ?? null) ? $json['address'] : [];
        $rua = (string) ($addr['road'] ?? $addr['pedestrian'] ?? $addr['residential'] ?? '');
        $numero = (string) ($addr['house_number'] ?? '');
        $bairro = (string) ($addr['suburb'] ?? $addr['neighbourhood'] ?? $addr['quarter'] ?? '');
        $cidade = (string) ($addr['city'] ?? $addr['town'] ?? $addr['municipality'] ?? $addr['village'] ?? '');
        $ufRaw = (string) ($addr['state'] ?? '');
        $ufMap = [
            'acre' => 'AC', 'alagoas' => 'AL', 'amapá' => 'AP', 'amapa' => 'AP', 'amazonas' => 'AM',
            'bahia' => 'BA', 'ceará' => 'CE', 'ceara' => 'CE', 'distrito federal' => 'DF',
            'espírito santo' => 'ES', 'espirito santo' => 'ES', 'goiás' => 'GO', 'goias' => 'GO',
            'maranhão' => 'MA', 'maranhao' => 'MA', 'mato grosso' => 'MT', 'mato grosso do sul' => 'MS',
            'minas gerais' => 'MG', 'pará' => 'PA', 'para' => 'PA', 'paraíba' => 'PB', 'paraiba' => 'PB',
            'paraná' => 'PR', 'parana' => 'PR', 'pernambuco' => 'PE', 'piauí' => 'PI', 'piaui' => 'PI',
            'rio de janeiro' => 'RJ', 'rio grande do norte' => 'RN', 'rio grande do sul' => 'RS',
            'rondônia' => 'RO', 'rondonia' => 'RO', 'roraima' => 'RR', 'santa catarina' => 'SC',
            'são paulo' => 'SP', 'sao paulo' => 'SP', 'sergipe' => 'SE', 'tocantins' => 'TO',
        ];
        $uf = $ufMap[mb_strtolower(trim($ufRaw), 'UTF-8')] ?? (strlen(trim($ufRaw)) === 2 ? strtoupper(trim($ufRaw)) : $ufRaw);
        $cep = (string) ($addr['postcode'] ?? '');

        $partes = [];
        if ($rua !== '') {
            $partes[] = $numero !== '' ? "{$rua}, {$numero}" : $rua;
        }
        if ($bairro !== '') {
            $partes[] = $bairro;
        }
        if ($cidade !== '') {
            $partes[] = $uf !== '' ? "{$cidade} - {$uf}" : $cidade;
        }

        $enderecoFormatado = !empty($partes)
            ? implode(', ', $partes)
            : (string) ($json['display_name'] ?? sprintf('Lat %.5f, Lng %.5f', $lat, $lng));

        $this->json([
            'ok' => true,
            'endereco' => $enderecoFormatado,
            'rua' => $rua,
            'numero' => $numero,
            'bairro' => $bairro,
            'cidade' => $cidade,
            'estado' => $uf,
            'cep' => preg_replace('/\D+/', '', $cep),
            'coordenadas' => sprintf('%.6f, %.6f', $lat, $lng),
        ]);
    }

    /** Passo 3 do Checkout Guiado: calcula distância real (KM) entre endereço da loja e do cliente + frete */
    public function calcularFrete(): void
    {
        $input = $this->input();
        $enderecoCliente = trim((string) ($input['endereco'] ?? ''));
        $subtotal = max(0.0, (float) ($input['subtotal'] ?? 0));

        if ($enderecoCliente === '') {
            $this->json(['ok' => false, 'erro' => 'Informe o endereço completo para calcular o frete.'], 200);
            return;
        }

        $emp = $this->empresa->empresa();
        $enderecoLoja = trim((string) ($emp['endereco'] ?? ''));
        $freteTipo = (string) ($emp['frete_tipo'] ?? 'por_km');
        $taxaBase = (float) ($emp['frete_taxa_fixa'] ?? 5.00);
        $valorKm = (float) ($emp['frete_valor_km'] ?? 2.00);
        $distMax = (float) ($emp['frete_distancia_max_km'] ?? 12.00);
        $gratisAcima = (float) ($emp['frete_gratis_acima'] ?? 0.00);

        $coordLoja = $enderecoLoja !== '' ? $this->geocodificar($enderecoLoja) : null;
        $coordCliente = $this->geocodificar($enderecoCliente);

        $distanciaKm = null;
        $estimado = false;

        if ($coordLoja !== null && $coordCliente !== null) {
            // Haversine * 1.25 (fator aproximado de malha viária)
            $distanciaKm = round($this->haversineKm($coordLoja[0], $coordLoja[1], $coordCliente[0], $coordCliente[1]) * 1.25, 2);
            if ($distanciaKm > $distMax) {
                $this->json([
                    'ok' => false,
                    'fora_area' => true,
                    'distancia_km' => $distanciaKm,
                    'distancia_max_km' => $distMax,
                    'erro' => sprintf(
                        'Seu endereço está a %.1f km da loja, acima do raio máximo de entrega (%.1f km). Você pode optar por Retirada no Balcão!',
                        $distanciaKm,
                        $distMax
                    ),
                ], 200);
                return;
            }
        } else {
            $estimado = true;
        }

        $frete = $taxaBase;
        if ($freteTipo === 'faixas' && $distanciaKm !== null) {
            $faixaVal = MeuPlanoModel::calcularFretePorFaixas($emp, $distanciaKm);
            if ($faixaVal !== null) {
                $frete = round($faixaVal, 2);
            }
        } elseif ($freteTipo === 'por_km' && $distanciaKm !== null) {
            $frete = round($taxaBase + ($distanciaKm * $valorKm), 2);
        }

        Session::set('frete_confirmado', [
            'endereco'=>$enderecoCliente, 'valor'=>$frete, 'expira'=>time()+1800,
        ]);
        $freteGratis = $gratisAcima > 0 && $subtotal >= $gratisAcima;
        if ($freteGratis) {
            $frete = 0.0;
        }

        $this->json([
            'ok' => true,
            'fora_area' => false,
            'distancia_km' => $distanciaKm,
            'distancia_max_km' => $distMax,
            'frete' => $frete,
            'frete_gratis' => $freteGratis,
            'estimado' => $estimado,
        ]);
    }

    /** Valida cupom de desconto via AJAX na etapa final do checkout */
    public function validarCupom(): void
    {
        $input = $this->input();
        $codigo = trim((string) ($input['codigo'] ?? ''));
        $subtotal = max(0.0, (float) ($input['subtotal'] ?? 0));
        $frete = max(0.0, (float) ($input['frete'] ?? 0));

        $res = $this->cupons->validarParaPedido($codigo, $subtotal, $frete);
        $this->json($res, 200);
    }

    public function pedir(): void
    {
        $loja=(new \App\Models\UserModel())->lojaAtual();
        if (!empty($loja['suspenso_regua']) || !in_array($loja['status'] ?? '', ['ativo','trial'], true)) {
            throw new InvalidArgumentException('Loja temporariamente indisponível para novos pedidos.');
        }
        $empCheck = $this->empresa->empresa();
        $statusLoja = MeuPlanoModel::lojaEstaAberta($empCheck);
        if (!$statusLoja['aberta']) {
            throw new InvalidArgumentException($statusLoja['motivo']);
        }

        $input = $this->input();
        $clienteNome = trim((string) ($input['cliente_nome'] ?? ''));
        $clienteTelefone = preg_replace('/\D+/', '', (string) ($input['cliente_telefone'] ?? ''));
        $clienteEmail = trim((string) ($input['cliente_email'] ?? ''));
        $modalidadeEntrega = ($input['modalidade_entrega'] ?? 'delivery') === 'retirada' ? 'retirada' : 'delivery';
        $endereco = $modalidadeEntrega === 'delivery' ? trim((string) ($input['endereco_entrega'] ?? '')) : null;
        $pagModalidade = ($input['pagamento_modalidade'] ?? 'recebimento') === 'online' ? 'online' : 'recebimento';

        if ($clienteNome === '') {
            throw new InvalidArgumentException('Informe seu nome para continuar o pedido.');
        }
        if ($modalidadeEntrega === 'delivery' && ($endereco === null || $endereco === '')) {
            throw new InvalidArgumentException('Informe o endereço completo para entrega.');
        }

        $itens = [];
        if (isset($input['itens']) && is_array($input['itens'])) {
            $itens = $input['itens'];
        } elseif (!empty($input['produto_id']) && is_array($input['produto_id'])) {
            $quantidades = is_array($input['quantidade'] ?? null) ? $input['quantidade'] : [];
            $acrescimos = is_array($input['acrescimo'] ?? null) ? $input['acrescimo'] : [];
            $obsItens = is_array($input['item_observacao'] ?? null) ? $input['item_observacao'] : [];
            $cardapioIds = is_array($input['cardapio_id'] ?? null) ? $input['cardapio_id'] : [];
            $removidosArr = is_array($input['removidos'] ?? null) ? $input['removidos'] : [];
            $adicionadosArr = is_array($input['adicionados'] ?? null) ? $input['adicionados'] : [];

            foreach ($input['produto_id'] as $idx => $pid) {
                $idProd = (int) $pid;
                $qtd = (int) ($quantidades[$idx] ?? 0);
                if ($qtd <= 0) continue;

                $cardapioId = (int) ($cardapioIds[$idx] ?? 0);
                $acr = max(0.0, (float) str_replace(',', '.', (string) ($acrescimos[$idx] ?? 0)));
                $obsItem = trim((string) ($obsItens[$idx] ?? ''));

                if ($cardapioId > 0) {
                    $itens[] = [
                        'cardapio_id' => $cardapioId,
                        'quantidade' => $qtd,
                        'observacao' => $obsItem,
                        'removidos' => explode(',', (string) ($removidosArr[$idx] ?? '')),
                        'adicionados' => explode(',', (string) ($adicionadosArr[$idx] ?? '')),
                    ];
                    continue;
                }

                if ($idProd > 0) {
                    $itens[] = [
                        'produto_id' => $idProd,
                        'quantidade' => $qtd,
                        'acrescimo' => $acr,
                        'observacao' => $obsItem,
                    ];
                }
            }
        }

        if (empty($itens)) {
            throw new InvalidArgumentException('Adicione pelo menos um item ao carrinho antes de finalizar.');
        }

        $emp = $this->empresa->empresa();
        $taxaEntrega = $modalidadeEntrega === 'delivery'
            ? max(0.0, (float) str_replace(',', '.', (string) ($input['taxa_entrega'] ?? ($emp['frete_taxa_fixa'] ?? 5.0))))
            : 0.0;

        $cupomCodigo = strtoupper(trim((string) ($input['cupom_codigo'] ?? '')));
        // Salva/atualiza cliente pelo telefone para próximas compras guiadas
        $clienteId = $clienteTelefone !== ''
            ? $this->clientes->upsertFromLoja($clienteNome, $clienteTelefone, $clienteEmail, $endereco)
            : null;

        $obsUsuario = trim((string) ($input['observacao'] ?? ''));
        $obsPartes = ['[Cardápio Online]'];
        $obsPartes[] = $pagModalidade === 'online' ? 'Pagamento: ONLINE' : 'Pagamento: NO RECEBIMENTO';
        if ($modalidadeEntrega === 'retirada') {
            $obsPartes[] = 'RETIRADA NO BALCÃO';
        }
        if ($clienteTelefone !== '') {
            $obsPartes[] = 'Tel: ' . $clienteTelefone;
        }
        if ($obsUsuario !== '') {
            $obsPartes[] = $obsUsuario;
        }
        if ($cupomCodigo !== '') {
            $obsPartes[] = 'Cupom: ' . $cupomCodigo;
        }

        $db = \App\Core\Database::connection();
        $canais = \App\Pagamentos\Configuracao::canais($db,'loja_'.(int)($emp['lojista_id'] ?? 0),true);
        $online = $pagModalidade==='online';
        if (empty($emp[$online?'pagamento_online_ativo':'pagamento_entrega_ativo'])) {
            throw new InvalidArgumentException('Modalidade de pagamento indisponível.');
        }
        $gateway = $online && $canais ? (string)($input['canal'] ?? array_key_first($canais)) : '';
        if ($online && $canais && !isset($canais[$gateway])) {
            throw new InvalidArgumentException('Selecione um canal disponível.');
        }
        if ($gateway && $modalidadeEntrega==='delivery') {
            $cotacao = Session::get('frete_confirmado');
            if (!$cotacao || $cotacao['endereco']!==$endereco || $cotacao['expira']<time()) {
                throw new InvalidArgumentException('Recalcule o frete antes de pagar.');
            }
            $taxaEntrega = $cotacao['valor'];
        }
        $pedidoId = $this->pdv->criarVenda([
            'frete_gratis_acima' => $gateway ? (float)($emp['frete_gratis_acima'] ?? 0) : 0,
            'gateway' => $gateway,
            'tipo' => $modalidadeEntrega === 'delivery' ? 'delivery' : 'balcao',
            'cliente_id' => $clienteId,
            'cliente_nome' => $clienteNome,
            'cliente_telefone' => $clienteTelefone,
            'endereco_entrega' => $endereco,
            'forma_pagamento' => (string) ($input['forma_pagamento'] ?? 'pix'),
            'taxa_entrega' => $taxaEntrega,
            'cupom_codigo' => $cupomCodigo,
            'pedido_minimo' => (float) ($emp['loja_pedido_minimo'] ?? 0),
            'observacao' => implode(' • ', $obsPartes),
            'enviar_kds' => 1,
            'finalizar_agora' => 0,
            'origem' => 'loja_online',
            'operacao' => (string) ($input['operacao'] ?? $_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? ''),
        ], $itens, null);

        if ($gateway) {
            $s = $db->prepare('SELECT chave FROM gateway_cobrancas WHERE reserva=?');
            $s->execute(['venda-'.$pedidoId]);
            $url = '/pagar/'.$s->fetchColumn();
            if ($this->wantsJson()) {
                $this->json(['id'=>$pedidoId,'pagamento_url'=>$url,'acompanhar_url'=>$url],201);
            } else {
                $this->redirect($url);
            }
            return;
        }
        $pedido = $this->pdv->findWithItems($pedidoId);
        if ($pedido !== null) {
            $this->notificacoes->dispararEventoPedido('novo_pedido', $pedido, $clienteTelefone, $clienteEmail ?: null);
        }
        Logger::info('loja', 'novo_pedido_online', sprintf('Pedido online %s recebido de %s', (string) ($pedido['numero_pedido'] ?? '#' . $pedidoId), $clienteNome));

        $codigoPedido = (string) ($pedido['numero_pedido'] ?? (string) $pedidoId);
        if ($this->wantsJson()) {
            $this->json([
                'message' => 'Pedido recebido com sucesso! Já foi enviado para a cozinha e para o Delivery.',
                'id' => $pedidoId,
                'numero_pedido' => $codigoPedido,
                'total' => (float) ($pedido['total'] ?? 0),
                'acompanhar_url' => '/loja/pedido/' . urlencode($codigoPedido),
            ], 201);
            return;
        }

        header('Location: /loja/pedido/' . rawurlencode($codigoPedido), true, 302);
        exit;
    }

    /** Tela pública de acompanhamento do pedido do cliente (sem painel administrativo) */
    public function acompanhar(array $params = []): void
    {
        $codigo = rawurldecode((string) ($params['codigo'] ?? ''));
        $pedido = $this->pdv->findByCodigoWithItems($codigo);
        $empresa = $this->empresa->empresa();
        $filial=\App\Core\Database::connection()->query('SELECT nome,endereco FROM filiais WHERE id=gein_unidade() AND ativa=1 AND lojista_id=(SELECT lojista_id FROM empresa ORDER BY id LIMIT 1)')->fetch();
        if ($filial) {
            $empresa['nome_fantasia'].=' · '.$filial['nome'];
            $empresa['endereco']=$filial['endereco'];
        }

        if ($pedido === null) {
            http_response_code(404);
        }

        $viewFile = __DIR__ . '/../Views/loja/acompanhar.php';
        require $viewFile;
    }

    /** Endpoint JSON para atualização em tempo real do acompanhamento do cliente */
    public function statusPedido(array $params = []): void
    {
        $codigo = rawurldecode((string) ($params['codigo'] ?? ''));
        $pedido = $this->pdv->findByCodigoWithItems($codigo);
        if ($pedido === null) {
            $this->json(['ok' => false, 'erro' => 'Pedido não encontrado.'], 404);
            return;
        }

        $this->json([
            'ok' => true,
            'numero_pedido' => (string) ($pedido['numero_pedido'] ?? ('#' . $pedido['id'])),
            'tipo' => (string) ($pedido['tipo'] ?? 'delivery'),
            'status' => (string) ($pedido['status'] ?? 'aberto'),
            'kds_status' => (string) ($pedido['kds_status'] ?? 'pendente'),
            'delivery_status' => (string) ($pedido['delivery_status'] ?? 'aguardando'),
            'motoboy_nome' => (string) ($pedido['motoboy_nome'] ?? ''),
            'gps_inicio_lat' => $pedido['gps_inicio_lat'] ?? null,
            'gps_inicio_lng' => $pedido['gps_inicio_lng'] ?? null,
            'updated_at' => (string) ($pedido['updated_at'] ?? $pedido['created_at'] ?? ''),
        ]);
    }

    /** Busca pedidos recentes do cliente por WhatsApp ou código do pedido */
    public function meusPedidos(): void
    {
        $input = $this->input();
        $termo = trim((string) ($input['termo'] ?? ''));
        if ($termo === '') {
            $this->json(['ok' => false, 'erro' => 'Informe seu WhatsApp ou o código do pedido (ex: PDV-0001).'], 200);
            return;
        }

        $lista = $this->pdv->buscarPedidosPublicos($termo);
        $this->json([
            'ok' => true,
            'pedidos' => $lista,
        ]);
    }

    /** @return array{0: float, 1: float}|null */
    private function geocodificar(string $endereco): ?array
    {
        if (!function_exists('curl_init')) {
            return null;
        }
        $url = 'https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=br&q=' . urlencode($endereco);
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_USERAGENT => 'GEIN-GestaoInteligente/2.1',
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        $resp = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code !== 200 || !is_string($resp)) {
            return null;
        }
        $json = json_decode($resp, true);
        if (!is_array($json) || empty($json[0]['lat']) || empty($json[0]['lon'])) {
            return null;
        }
        return [(float) $json[0]['lat'], (float) $json[0]['lon']];
    }

    private function haversineKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $r = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
        return 2 * $r * asin(min(1.0, sqrt($a)));
    }
}
