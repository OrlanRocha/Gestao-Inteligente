<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DomainException;
use PDO;

class MeuPlanoModel extends Model
{
    /** @var array<string, array{nome: string, primaria: string, secundaria: string}> */
    public const array PALETAS_LOJA = [
        'gein_verde'   => ['nome' => 'GEIN Verde',           'primaria' => '#3DBFA7', 'secundaria' => '#2ca992'],
        'burger_fogo'  => ['nome' => 'Hamburgueria / Fogo',  'primaria' => '#ea580c', 'secundaria' => '#b91c1c'],
        'pizza_rubi'   => ['nome' => 'Pizzaria Clássica',    'primaria' => '#dc2626', 'secundaria' => '#991b1b'],
        'acai_roxo'    => ['nome' => 'Açaí & Sorveteria',    'primaria' => '#7c3aed', 'secundaria' => '#4c1d95'],
        'cafe_caramelo'=> ['nome' => 'Cafeteria & Padaria',  'primaria' => '#b45309', 'secundaria' => '#78350f'],
        'oceano_azul'  => ['nome' => 'Oceano Moderno',       'primaria' => '#2563eb', 'secundaria' => '#0f766e'],
    ];

    public function empresa(): array
    {
        $row = $this->db->query('SELECT * FROM empresa ORDER BY id ASC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            return $row;
        }

        return [
            'id' => 1,
            'tipo_pessoa' => 'pj',
            'razao_social' => 'Meu Comércio Ltda',
            'nome_fantasia' => 'Loja GEIN',
            'documento' => '',
            'email' => '',
            'telefone' => '',
            'endereco' => '',
            'logo' => '/assets/images/defaultLoja.png',
            'assinatura_id' => 1,
        ];
    }

    public function assinaturaAtiva(): ?array
    {
        $empresa = $this->empresa();
        $assinaturaId = (int) ($empresa['assinatura_id'] ?? 0);

        $sql = 'SELECT a.*, p.descricao AS plano_descricao, p.recursos AS plano_recursos,
                       COALESCE(p.limite_usuarios, 10) AS limite_usuarios,
                       DATEDIFF(a.fim_vigencia, CURDATE()) AS dias_restantes
                FROM assinaturas a
                LEFT JOIN planos p ON p.id = a.plano_id
                WHERE a.id = :id
                LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $assinaturaId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            $row = $this->db->query(
                'SELECT a.*, p.descricao AS plano_descricao, p.recursos AS plano_recursos,
                        COALESCE(p.limite_usuarios, 10) AS limite_usuarios,
                        DATEDIFF(a.fim_vigencia, CURDATE()) AS dias_restantes
                 FROM assinaturas a
                 LEFT JOIN planos p ON p.id = a.plano_id
                 ORDER BY a.id ASC LIMIT 1'
            )->fetch(PDO::FETCH_ASSOC);
        }

        if (!$row) {
            return null;
        }

        $recursos = $row['plano_recursos'] ?? '';
        $row['recursos_lista'] = is_string($recursos)
            ? array_values(array_filter(array_map('trim', explode(',', $recursos))))
            : [];

        return $row;
    }

    public function planosDisponiveis(): array
    {
        $sql = 'SELECT id, nome, descricao, valor_mensal, recursos, COALESCE(limite_usuarios, 3) AS limite_usuarios
                FROM planos
                WHERE ativo = 1
                ORDER BY valor_mensal ASC';
        $rows = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($rows as &$r) {
            $r['recursos_lista'] = array_values(array_filter(array_map('trim', explode(',', (string) ($r['recursos'] ?? '')))));
        }
        unset($r);
        return $rows;
    }

    public function resumoLicencas(): array
    {
        $assinatura = $this->assinaturaAtiva();
        $limite = (int) ($assinatura['limite_usuarios'] ?? 10);
        $usadas = (int) $this->db->query(
            "SELECT COUNT(*) FROM usuarios WHERE ativo = 1 AND perfil <> 'admin'"
        )->fetchColumn();

        return [
            'usadas' => $usadas,
            'limite' => $limite,
            'ilimitado' => $limite >= 999,
            'disponiveis' => max(0, $limite - $usadas),
            'plano' => (string) ($assinatura['plano'] ?? 'Profissional'),
        ];
    }

    public function pagamentos(int $assinaturaId): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, valor, forma_pagamento, status, referencia, pago_em
             FROM pagamentos_plano
             WHERE assinatura_id = :assinatura_id
             ORDER BY pago_em DESC, id DESC
             LIMIT 15'
        );
        $stmt->bindValue(':assinatura_id', $assinaturaId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function salvarEmpresa(array $dados): void
    {
        $atual = $this->empresa();
        $tipo = ($dados['tipo_pessoa'] ?? 'pj') === 'pf' ? 'pf' : 'pj';
        $razao = trim((string) ($dados['razao_social'] ?? ''));
        $fantasia = trim((string) ($dados['nome_fantasia'] ?? '')) ?: $razao;
        $documento = preg_replace('/\D+/', '', (string) ($dados['documento'] ?? ''));

        if ($razao === '' || $documento === '') {
            throw new DomainException('Informe a razão social / nome completo e o CPF ou CNPJ.');
        }

        $logo = trim((string) ($dados['logo'] ?? '')) ?: (string) ($atual['logo'] ?? '/assets/images/defaultLoja.png');

        $sql = 'UPDATE empresa
                SET tipo_pessoa = :tipo_pessoa,
                    razao_social = :razao_social,
                    nome_fantasia = :nome_fantasia,
                    documento = :documento,
                    email = :email,
                    telefone = :telefone,
                    endereco = :endereco,
                    logo = :logo,
                    updated_at = NOW()
                WHERE id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':tipo_pessoa', $tipo);
        $stmt->bindValue(':razao_social', $razao);
        $stmt->bindValue(':nome_fantasia', $fantasia);
        $stmt->bindValue(':documento', $documento);
        $stmt->bindValue(':email', trim((string) ($dados['email'] ?? '')) ?: null);
        $stmt->bindValue(':telefone', (preg_replace('/\D+/', '', (string) ($dados['telefone'] ?? '')) ?: null));
        $stmt->bindValue(':endereco', trim((string) ($dados['endereco'] ?? '')) ?: null);
        $stmt->bindValue(':logo', $logo);
        $stmt->bindValue(':id', (int) ($atual['id'] ?? 1), PDO::PARAM_INT);
        $stmt->execute();
    }

    public function salvarConfigLoja(array $dados): void
    {
        $atual = $this->empresa();
        $pagOnline = !empty($dados['pagamento_online_ativo']) ? 1 : 0;
        $pagEntrega = !empty($dados['pagamento_entrega_ativo']) ? 1 : 0;
        if ($pagOnline === 0 && $pagEntrega === 0) {
            throw new DomainException('Mantenha pelo menos uma opção de pagamento habilitada (Online ou no Recebimento).');
        }

        $freteTipo = ($dados['frete_tipo'] ?? 'por_km') === 'fixo' ? 'fixo' : 'por_km';
        $taxaFixa = max(0.0, (float) str_replace(',', '.', (string) ($dados['frete_taxa_fixa'] ?? 5.0)));
        $valorKm = max(0.0, (float) str_replace(',', '.', (string) ($dados['frete_valor_km'] ?? 2.0)));
        $distMax = max(0.5, (float) str_replace(',', '.', (string) ($dados['frete_distancia_max_km'] ?? 12.0)));
        $freteGratis = max(0.0, (float) str_replace(',', '.', (string) ($dados['frete_gratis_acima'] ?? 0.0)));

        $paleta = trim((string) ($dados['loja_paleta'] ?? ($atual['loja_paleta'] ?? 'gein_verde')));
        $cor1 = trim((string) ($dados['loja_cor_primaria'] ?? ($atual['loja_cor_primaria'] ?? '#3DBFA7')));
        $cor2 = trim((string) ($dados['loja_cor_secundaria'] ?? ($atual['loja_cor_secundaria'] ?? '#2ca992')));
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $cor1)) $cor1 = '#3DBFA7';
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $cor2)) $cor2 = '#2ca992';

        $heroBg = !empty($dados['remover_hero_bg'])
            ? null
            : (trim((string) ($dados['loja_hero_bg'] ?? ($atual['loja_hero_bg'] ?? ''))) ?: null);

        $stmt = $this->db->prepare(
            'UPDATE empresa
             SET loja_horario = :horario,
                 loja_exigir_otp_whatsapp = :otp,
                 pagamento_online_ativo = :pag_online,
                 pagamento_entrega_ativo = :pag_entrega,
                 pix_chave_online = :pix,
                 aceita_retirada = :retirada,
                 loja_permite_personalizar = :pers,
                 frete_tipo = :frete_tipo,
                 frete_taxa_fixa = :taxa_fixa,
                 frete_valor_km = :valor_km,
                 frete_distancia_max_km = :dist_max,
                 frete_gratis_acima = :gratis,
                 loja_hero_bg = :hero_bg,
                 loja_paleta = :paleta,
                 loja_cor_primaria = :cor1,
                 loja_cor_secundaria = :cor2,
                 updated_at = NOW()
             WHERE id = :id'
        );
        $stmt->bindValue(':horario', trim((string) ($dados['loja_horario'] ?? 'Seg–Dom: 10h às 23h')) ?: 'Seg–Dom: 10h às 23h');
        $stmt->bindValue(':otp', !empty($dados['loja_exigir_otp_whatsapp']) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':pag_online', $pagOnline, PDO::PARAM_INT);
        $stmt->bindValue(':pag_entrega', $pagEntrega, PDO::PARAM_INT);
        $stmt->bindValue(':pix', trim((string) ($dados['pix_chave_online'] ?? '')) ?: null);
        $stmt->bindValue(':retirada', !empty($dados['aceita_retirada']) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':pers', !empty($dados['loja_permite_personalizar']) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':frete_tipo', $freteTipo);
        $stmt->bindValue(':taxa_fixa', $taxaFixa);
        $stmt->bindValue(':valor_km', $valorKm);
        $stmt->bindValue(':dist_max', $distMax);
        $stmt->bindValue(':gratis', $freteGratis);
        $stmt->bindValue(':hero_bg', $heroBg);
        $stmt->bindValue(':paleta', $paleta !== '' ? $paleta : 'personalizado');
        $stmt->bindValue(':cor1', $cor1);
        $stmt->bindValue(':cor2', $cor2);
        $stmt->bindValue(':id', (int) ($atual['id'] ?? 1), PDO::PARAM_INT);
        $stmt->execute();
    }

    public function pagarAgora(string $formaPagamento): array
    {
        $assinatura = $this->assinaturaAtiva();
        if (!$assinatura) {
            throw new DomainException('Nenhuma assinatura ativa encontrada.');
        }

        $forma = in_array($formaPagamento, ['pix', 'cartao_credito', 'cartao_debito', 'boleto'], true)
            ? $formaPagamento
            : 'pix';

        $valor = (float) ($assinatura['valor_mensal'] ?? 0);
        $referencia = 'FAT-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

        $this->db->beginTransaction();
        try {
            $ins = $this->db->prepare(
                'INSERT INTO pagamentos_plano (assinatura_id, valor, forma_pagamento, status, referencia, pago_em)
                 VALUES (:assinatura_id, :valor, :forma_pagamento, :status, :referencia, NOW())'
            );
            $ins->bindValue(':assinatura_id', (int) $assinatura['id'], PDO::PARAM_INT);
            $ins->bindValue(':valor', $valor);
            $ins->bindValue(':forma_pagamento', $forma);
            $ins->bindValue(':status', 'pago');
            $ins->bindValue(':referencia', $referencia);
            $ins->execute();

            // Estende vencimento em +30 dias a partir do maior entre hoje e fim_vigencia atual
            $upd = $this->db->prepare(
                "UPDATE assinaturas
                 SET status = 'ativa',
                     fim_vigencia = DATE_ADD(GREATEST(COALESCE(fim_vigencia, CURDATE()), CURDATE()), INTERVAL 30 DAY),
                     updated_at = NOW()
                 WHERE id = :id"
            );
            $upd->bindValue(':id', (int) $assinatura['id'], PDO::PARAM_INT);
            $upd->execute();

            $this->db->commit();
            return [
                'referencia' => $referencia,
                'valor' => $valor,
                'forma_pagamento' => $forma,
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function fazerUpgrade(int $novoPlanoId): array
    {
        $assinatura = $this->assinaturaAtiva();
        if (!$assinatura) {
            throw new DomainException('Nenhuma assinatura encontrada para realizar upgrade.');
        }

        $pStmt = $this->db->prepare('SELECT id, nome, valor_mensal, limite_usuarios FROM planos WHERE id = :id AND ativo = 1 LIMIT 1');
        $pStmt->bindValue(':id', $novoPlanoId, PDO::PARAM_INT);
        $pStmt->execute();
        $plano = $pStmt->fetch(PDO::FETCH_ASSOC);

        if (!$plano) {
            throw new DomainException('Plano selecionado não encontrado.');
        }

        $upd = $this->db->prepare(
            "UPDATE assinaturas
             SET plano_id = :plano_id,
                 plano = :plano,
                 valor_mensal = :valor_mensal,
                 status = 'ativa',
                 updated_at = NOW()
             WHERE id = :id"
        );
        $upd->bindValue(':plano_id', (int) $plano['id'], PDO::PARAM_INT);
        $upd->bindValue(':plano', (string) $plano['nome']);
        $upd->bindValue(':valor_mensal', (float) $plano['valor_mensal']);
        $upd->bindValue(':id', (int) $assinatura['id'], PDO::PARAM_INT);
        $upd->execute();

        return $plano;
    }
}
