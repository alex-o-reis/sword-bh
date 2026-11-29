<?php

/**
 * Funcoes auxiliares compartilhadas pelo Portal SWORD-BH.
 */
class SwordHelper
{
    /**
     * Normaliza um numero de WhatsApp para comparacao de unicidade e integracao com a API KZAP.
     * Exemplos: "(31) 99999-8888", "31999998888" e "5531999998888" convergem para "5531999998888".
     */
    public static function normalizeWhatsapp(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (strlen($digits) === 10 || strlen($digits) === 11)
        {
            $digits = '55' . $digits;
        }

        return $digits;
    }

    /**
     * Valida se o telefone normalizado possui tamanho compativel com DDD + numero brasileiro.
     */
    public static function isValidWhatsapp(string $phone): bool
    {
        $digits = self::normalizeWhatsapp($phone);
        $len = strlen($digits);

        return $len >= 12 && $len <= 15;
    }

    /**
     * Converte texto livre em slug amigavel para URLs.
     */
    public static function slugify(string $text): string
    {
        $text = trim($text);
        if (function_exists('iconv'))
        {
            $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
            if ($converted !== false)
            {
                $text = $converted;
            }
        }

        $text = strtolower($text);
        $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
        $text = trim($text, '-');

        return $text !== '' ? $text : 'item-' . bin2hex(random_bytes(4));
    }

    /**
     * Retorna a data/hora atual no fuso horario America/Sao_Paulo (formato MySQL).
     */
    public static function now(): string
    {
        return date('Y-m-d H:i:s');
    }

    /**
     * Normaliza valores de data/hora recebidos de formularios HTML (datetime-local ou MySQL).
     */
    public static function parseDateTimeInput(?string $value): ?string
    {
        if ($value === null)
        {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '')
        {
            return null;
        }

        $normalized = str_replace('T', ' ', $trimmed);
        if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $normalized))
        {
            $normalized .= ':00';
        }

        return $normalized;
    }

    /**
     * Formata o numero da mesa com dois digitos (01, 02, 03...).
     */
    public static function formatTableNumber(int $order): string
    {
        return str_pad((string) max(1, $order), 2, '0', STR_PAD_LEFT);
    }

    /**
     * Verifica se o usuario autenticado possui perfil de Administrador Geral.
     * Caso contrario, interrompe a requisicao com HTTP 403.
     */
    public static function requireAdmin(Request $request): void
    {
        $user = $request->user ?? null;
        if (!$user || ($user['role'] ?? '') !== 'admin')
        {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'error' => 'Acesso restrito a administradores gerais.'
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    /**
     * Verifica se o evento esta aberto para inscricao de novos mestres.
     */
    public static function isMastersOpen(array $event): bool
    {
        if (($event['status'] ?? '') !== 'publicado' || ($event['stage'] ?? '') !== 'cadastro_mesas')
        {
            return false;
        }

        $deadline = $event['masters_deadline_at'] ?? null;
        if (!empty($deadline) && strtotime($deadline) !== false)
        {
            return time() <= strtotime($deadline);
        }

        return true;
    }

    /**
     * Verifica se o evento esta aberto para inscricao de jogadores.
     */
    public static function isPlayersOpen(array $event): bool
    {
        if (($event['status'] ?? '') !== 'publicado' || ($event['stage'] ?? '') !== 'inscricoes_abertas')
        {
            return false;
        }

        $now = time();
        $openAt = $event['players_open_at'] ?? null;
        if (!empty($openAt) && strtotime($openAt) !== false && $now < strtotime($openAt))
        {
            return false;
        }

        $deadline = $event['players_deadline_at'] ?? null;
        if (!empty($deadline) && strtotime($deadline) !== false && $now > strtotime($deadline))
        {
            return false;
        }

        return true;
    }

    /**
     * Retorna o texto legivel do selo de publico especifico de uma mesa.
     */
    public static function formatAudienceLabel(string $type, ?string $customLabel = null): string
    {
        $trimmed = trim((string) $customLabel);
        if ($trimmed !== '')
        {
            return $trimmed;
        }

        $labels = [
            'nenhum' => '',
            'infanto_juvenil' => 'Mesa destinada ao publico infanto-juvenil',
            'feminino' => 'Mesa destinada ao publico feminino',
            'lgbtqiapn' => 'Mesa destinada principalmente ao publico LGBTQIAPN+',
            'outro' => '',
        ];

        return $labels[$type] ?? '';
    }
}
