<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use PDO;
use PDOException;

class SiteConfigModel extends Model
{
    /** @var array<string, string> */
    public const array DEFAULTS = [
        // Opções de habilitar / desativar seções ('1' = ativo, '0' = desativado)
        'mostrar_hero' => '1',
        'mostrar_planos_nav' => '1',
        'mostrar_oferecemos' => '1',
        'mostrar_buscamos' => '1',
        'mostrar_banner' => '1',
        'mostrar_equipe' => '1',
        'mostrar_contato' => '1',
        'mostrar_form_contato' => '1',

        // Textos do Topo / Hero
        'nav_planos_texto' => 'Veja nossos Planos',
        'hero_sigla' => 'GEIN',
        'hero_titulo' => 'GESTÃO INTELIGENTE',
        'hero_subtitulo' => 'CUIDANDO DO SEU NEGÓCIO',

        // Seção "O que oferecemos?"
        'oferecemos_titulo' => 'O QUE OFERECEMOS?',
        'oferecemos_subtitulo' => 'Um sistema completo para gestão comercial com recursos de baixo custo e alto nível de benefícios, como:',
        'oferecemos_1_titulo' => 'Estoque',
        'oferecemos_1_texto' => 'Controle entradas, saídas, ajustes, alertas de estoque mínimo e histórico completo em tempo real.',
        'oferecemos_2_titulo' => 'Clientes & vendas',
        'oferecemos_2_texto' => 'Sistema ideal para mercearias, hortifrutis, padarias, restaurantes e comércios em geral, com POS integrado e interface simples e precisa.',
        'oferecemos_3_titulo' => 'Delivery e entregadores',
        'oferecemos_3_texto' => 'Gerencie pedidos de balcão, mesas/comandas e delivery em quadro Kanban com controle de motoboys e KDS.',

        // Seção "O que buscamos?"
        'buscamos_titulo' => 'O QUE BUSCAMOS?',
        'buscamos_subtitulo' => 'Buscamos clientes que queiram crescer ou modernizar seu negócio, tanto para aqueles que estão começando quanto para quem já atua no mercado. Para isso disponibilizamos um sistema com baixo custo e ferramentas eficientes:',
        'buscamos_1_titulo' => 'Facilidade de uso',
        'buscamos_1_texto' => 'Sistema interativo e intuitivo, sem complicação para operar no dia a dia.',
        'buscamos_2_titulo' => 'Nossa Segurança',
        'buscamos_2_texto' => 'Segurança para seus dados e de seus clientes com autenticação protegida.',
        'buscamos_3_titulo' => 'Gestão Inteligente',
        'buscamos_3_texto' => 'Tenha tudo na sua mão: dashboard, POS, estoque, delivery, KDS, ponto e assinaturas.',
        'buscamos_4_titulo' => 'Nosso Suporte',
        'buscamos_4_texto' => 'Estaremos sempre disponíveis quando precisar para tirar suas dúvidas.',

        // Banner intermediário
        'banner_cta_texto' => 'Comece agora',
        'banner_cta_link' => '/planos',

        // Equipe
        'equipe_titulo' => 'Conheça Nossa Equipe',
        'equipe_subtitulo' => 'Conheça os participantes desse projeto e suas contribuições.',

        // Contato
        'contato_titulo' => 'Contato',
        'contato_cidade' => 'São Paulo - SP',
        'contato_pais' => 'Brasil',
        'contato_email' => 'contato@gestaointeligente.com.br',
        'contato_telefone' => '(11) 3000-1010',

        // Rodapé
        'footer_texto' => 'Gestão Inteligente by GitHub/OrlanRocha',

        // Imagens da Página Inicial
        'img_logo_ideia' => '/assets/images/ideia.png',
        'img_hero' => '/assets/images/hero-img.png',
        'img_skills' => '/assets/images/skills.png',
        'img_banner_bg' => '/assets/images/bg.jpg',
        'img_footer_icon' => '/assets/images/icon.png',
    ];

    /** @var array<int, string> */
    public const array BOOLEAN_KEYS = [
        'mostrar_hero',
        'mostrar_planos_nav',
        'mostrar_oferecemos',
        'mostrar_buscamos',
        'mostrar_banner',
        'mostrar_equipe',
        'mostrar_contato',
        'mostrar_form_contato',
    ];

    /** @var array<int, string> */
    public const array IMAGE_KEYS = [
        'img_logo_ideia',
        'img_hero',
        'img_skills',
        'img_banner_bg',
        'img_footer_icon',
    ];

    public function all(): array
    {
        $config = self::DEFAULTS;
        try {
            $rows = $this->db->query('SELECT chave, valor FROM site_config')->fetchAll(PDO::FETCH_ASSOC) ?: [];
            foreach ($rows as $row) {
                $k = (string) ($row['chave'] ?? '');
                if ($k !== '' && array_key_exists($k, self::DEFAULTS)) {
                    $config[$k] = (string) ($row['valor'] ?? '');
                }
            }
        } catch (PDOException) {
            // Se a tabela ainda não existir, usa padrões com segurança
        }

        return $config;
    }

    public function saveMany(array $values): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO site_config (chave, valor, updated_at)
             VALUES (:chave, :valor, NOW())
             ON DUPLICATE KEY UPDATE valor = VALUES(valor), updated_at = NOW()'
        );

        $this->db->beginTransaction();
        try {
            foreach ($values as $chave => $valor) {
                if (!array_key_exists($chave, self::DEFAULTS)) {
                    continue;
                }
                $stmt->bindValue(':chave', (string) $chave);
                $stmt->bindValue(':valor', (string) $valor);
                $stmt->execute();
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function resetDefaults(): void
    {
        $this->db->exec('DELETE FROM site_config');
    }

    public static function isEnabled(array $config, string $key): bool
    {
        return (string) ($config[$key] ?? '1') === '1';
    }
}
