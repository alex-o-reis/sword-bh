<?php

/**
 * Servico de integracao com a API do KZAP para envio de notificacoes via WhatsApp.
 * Todas as tentativas sao gravadas na tabela whatsapp_notifications para rastreabilidade e reenvio.
 */
class KZapService
{
    /**
     * Verifica se o envio ativo de mensagens esta habilitado no .env.
     */
    public static function isEnabled(): bool
    {
        $raw = strtolower((string) Env::get('KZAP_ENABLED', 'false'));
        return in_array($raw, ['1', 'true', 'yes', 'on'], true);
    }

    /**
     * Retorna a URL base configurada para a API do KZAP.
     */
    private static function getBaseUrl(): string
    {
        return rtrim((string) Env::get('KZAP_API_URL', 'http://187.41.100.177/api-wa'), '/');
    }

    /**
     * Retorna a API key configurada no .env.
     */
    private static function getApiKey(): string
    {
        return (string) Env::get('KZAP_API_KEY', 'kzap-secret-token');
    }

    /**
     * Retorna o identificador da instancia WhatsApp no KZAP.
     */
    private static function getInstance(): string
    {
        return strtolower(trim((string) Env::get('KZAP_INSTANCE', 'swordbh')));
    }

    /**
     * Monta a URL publica base para links enviados no WhatsApp (ex.: Magic Link do mestre).
     */
    public static function getPublicPortalUrl(): string
    {
        return rtrim((string) Env::get('APP_PUBLIC_URL', 'http://localhost:3000'), '/');
    }

    /**
     * Executa requisicao HTTP generica contra a API KZAP sem lancar excecoes fatais.
     */
    private static function request(string $method, string $path, ?array $payload = null): array
    {
        if (!function_exists('curl_init'))
        {
            return [
                'ok' => false,
                'http_code' => 0,
                'error' => 'Extensao cURL do PHP nao disponivel.',
                'data' => null,
            ];
        }

        $url = self::getBaseUrl() . '/' . ltrim($path, '/');
        $ch = curl_init($url);

        $headers = [
            'Accept: application/json',
            'x-api-key: ' . self::getApiKey(),
        ];

        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_HTTPHEADER => $headers,
        ];

        if ($payload !== null)
        {
            $headers[] = 'Content-Type: application/json; charset=utf-8';
            $opts[CURLOPT_HTTPHEADER] = $headers;
            $opts[CURLOPT_POSTFIELDS] = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        curl_setopt_array($ch, $opts);
        $raw = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($curlErr !== '')
        {
            return [
                'ok' => false,
                'http_code' => $httpCode,
                'error' => $curlErr,
                'data' => null,
            ];
        }

        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        $ok = ($httpCode >= 200 && $httpCode < 300);

        return [
            'ok' => $ok,
            'http_code' => $httpCode,
            'error' => $ok ? null : ($decoded['error'] ?? ('HTTP ' . $httpCode)),
            'data' => $decoded ?? $raw,
        ];
    }

    /**
     * Registra uma notificacao no banco e realiza o disparo quando KZAP_ENABLED=true.
     */
    public static function dispatchText(
        ?int $eventId,
        string $recipientType,
        string $recipientName,
        string $phone,
        string $messageText,
        string $contextKey
    ): array
    {
        $normalizedPhone = SwordHelper::normalizeWhatsapp($phone);
        $status = 'desativado';
        $providerResponse = 'KZAP_ENABLED=false (modo registro local)';
        $sentAt = null;

        if (self::isEnabled())
        {
            $instance = self::getInstance();
            $res = self::request('POST', "/{$instance}/message/text", [
                'to' => $normalizedPhone,
                'text' => $messageText,
            ]);

            if ($res['ok'])
            {
                $status = 'enviado';
                $sentAt = SwordHelper::now();
                $providerResponse = json_encode($res['data'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
            else
            {
                $status = 'erro';
                $providerResponse = (string) ($res['error'] ?? 'Erro desconhecido ao chamar KZAP');
            }
        }

        try
        {
            Model::query(
                "INSERT INTO whatsapp_notifications
                    (event_id, recipient_type, recipient_name, recipient_phone, message_text, context_key, status, provider_response, sent_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $eventId,
                    $recipientType,
                    $recipientName,
                    $normalizedPhone,
                    $messageText,
                    $contextKey,
                    $status,
                    $providerResponse,
                    $sentAt,
                ]
            );
        }
        catch (Exception $e)
        {
            // Falha ao registrar log nunca deve abortar o cadastro publico
        }

        return [
            'status' => $status,
            'phone' => $normalizedPhone,
            'provider_response' => $providerResponse,
        ];
    }

    /**
     * Notifica o jogador (pendencia registrada) e o mestre (novo pedido + Magic Link de aprovacao).
     */
    public static function notifyRegistrationCreated(
        array $event,
        array $primaryTable,
        ?array $reserveTable,
        array $registration
    ): void
    {
        $tableNum = SwordHelper::formatTableNumber((int) ($primaryTable['display_order'] ?? 0));
        $eventDateBr = date('d/m/Y', strtotime((string) $event['event_date']));
        $magicUrl = self::getPublicPortalUrl() . '/#/painel-mestre/' . ($primaryTable['master_token'] ?? '');

        $playerMsg = "*SWORD-BH · Solicitação de Inscrição Recebida*\n\n"
            . "Olá, *{$registration['player_name']}*!\n"
            . "Sua solicitação de vaga no evento *{$event['title']}* ({$eventDateBr}) foi registrada com status *PENDENTE*.\n\n"
            . "*1ª opção:* Mesa {$tableNum} - {$primaryTable['game_title']} (Mestre {$primaryTable['master_name']})\n"
            . ($reserveTable
                ? "*2ª opção (reserva):* Mesa " . SwordHelper::formatTableNumber((int) ($reserveTable['display_order'] ?? 0)) . " - {$reserveTable['game_title']}\n"
                : '')
            . "\nVocê receberá uma nova mensagem assim que o mestre ou a organização confirmar sua vaga.";

        self::dispatchText(
            (int) $event['id'],
            'player',
            (string) $registration['player_name'],
            (string) $registration['player_whatsapp'],
            $playerMsg,
            'registration_created_player'
        );

        $masterMsg = "*SWORD-BH · Novo Jogador Pendente na Sua Mesa*\n\n"
            . "Olá, Mestre *{$primaryTable['master_name']}*!\n"
            . "*{$registration['player_name']}* ({$registration['player_whatsapp']}) solicitou vaga na mesa *{$tableNum} - {$primaryTable['game_title']}* para o evento *{$event['title']}*.\n\n"
            . "Acesse seu painel direto do mestre para aprovar ou gerenciar os inscritos:\n"
            . "{$magicUrl}";

        self::dispatchText(
            (int) $event['id'],
            'master',
            (string) $primaryTable['master_name'],
            (string) $primaryTable['master_whatsapp'],
            $masterMsg,
            'registration_created_master'
        );
    }

    /**
     * Notifica o jogador (e o mestre, se a decisao partiu da administracao) sobre o status final da inscricao.
     */
    public static function notifyRegistrationDecision(
        array $event,
        array $table,
        array $registration,
        string $actorType
    ): void
    {
        $tableNum = SwordHelper::formatTableNumber((int) ($table['display_order'] ?? 0));
        $statusMap = [
            'titular' => 'APROVADA (TITULAR)',
            'reserva' => 'LISTA DE RESERVA',
            'rejeitado' => 'RECUSADA',
            'cancelado' => 'CANCELADA',
            'pendente' => 'PENDENTE',
        ];
        $statusLabel = $statusMap[$registration['status']] ?? strtoupper((string) $registration['status']);
        $eventDateBr = date('d/m/Y', strtotime((string) $event['event_date']));

        $playerMsg = "*SWORD-BH · Atualização da sua Inscrição*\n\n"
            . "Olá, *{$registration['player_name']}*!\n"
            . "Sua inscrição no evento *{$event['title']}* ({$eventDateBr}, {$event['start_time']} às {$event['end_time']}, {$event['venue_name']}) foi atualizada.\n\n"
            . "*Mesa:* {$tableNum} - {$table['game_title']} (Mestre {$table['master_name']})\n"
            . "*Situação:* *{$statusLabel}*\n"
            . (!empty($registration['decision_note']) ? "*Observação:* {$registration['decision_note']}\n" : '');

        self::dispatchText(
            (int) $event['id'],
            'player',
            (string) $registration['player_name'],
            (string) $registration['player_whatsapp'],
            $playerMsg,
            'registration_decision_player'
        );

        // Quando quem decide e a administracao, avisa tambem o mestre da mesa
        if ($actorType === 'admin')
        {
            $magicUrl = self::getPublicPortalUrl() . '/#/painel-mestre/' . ($table['master_token'] ?? '');
            $masterMsg = "*SWORD-BH · Atualização de Inscrito pela Organização*\n\n"
                . "Olá, Mestre *{$table['master_name']}*!\n"
                . "A organização atualizou a inscrição de *{$registration['player_name']}* na mesa *{$tableNum} - {$table['game_title']}* para: *{$statusLabel}*.\n\n"
                . "Painel da mesa: {$magicUrl}";

            self::dispatchText(
                (int) $event['id'],
                'master',
                (string) $table['master_name'],
                (string) $table['master_whatsapp'],
                $masterMsg,
                'registration_decision_master'
            );
        }
    }

    /**
     * Notifica o mestre quando sua mesa e aprovada na curadoria com o link exclusivo de gestao.
     */
    public static function notifyMasterTableApproved(array $event, array $table): void
    {
        $tableNum = SwordHelper::formatTableNumber((int) ($table['display_order'] ?? 0));
        $magicUrl = self::getPublicPortalUrl() . '/#/painel-mestre/' . ($table['master_token'] ?? '');
        $eventDateBr = date('d/m/Y', strtotime((string) $event['event_date']));

        $msg = "*SWORD-BH · Mesa Aprovada para o Evento!*\n\n"
            . "Olá, Mestre *{$table['master_name']}*!\n"
            . "Sua mesa *{$tableNum} - {$table['game_title']}* foi aprovada para o evento *{$event['title']}* ({$eventDateBr}, {$event['venue_name']}).\n\n"
            . "Guarde este link exclusivo para acompanhar e aprovar os jogadores inscritos na sua mesa:\n"
            . "{$magicUrl}";

        self::dispatchText(
            (int) $event['id'],
            'master',
            (string) $table['master_name'],
            (string) $table['master_whatsapp'],
            $msg,
            'table_approved_master'
        );
    }

    /**
     * Consulta status da instancia configurada na API KZAP.
     */
    public static function getInstanceStatus(): array
    {
        $instance = self::getInstance();
        $res = self::request('GET', "/instance/{$instance}/status");

        return [
            'enabled' => self::isEnabled(),
            'instance' => $instance,
            'api_url' => self::getBaseUrl(),
            'ok' => $res['ok'],
            'status' => $res['data']['status'] ?? ($res['ok'] ? 'unknown' : 'unreachable'),
            'user' => $res['data']['user'] ?? null,
            'error' => $res['error'],
        ];
    }

    /**
     * Obtem QR Code em base64 da API KZAP para pareamento no painel administrativo.
     */
    public static function getQrData(): array
    {
        $instance = self::getInstance();
        $res = self::request('GET', "/instance/{$instance}/qr-data");

        return [
            'enabled' => self::isEnabled(),
            'instance' => $instance,
            'ok' => $res['ok'],
            'data' => $res['data'],
            'error' => $res['error'],
        ];
    }

    /**
     * Tenta reenviar uma notificacao previamente registrada em whatsapp_notifications.
     */
    public static function resend(int $notificationId): array
    {
        $stmt = Model::query("SELECT * FROM whatsapp_notifications WHERE id = ? LIMIT 1", [$notificationId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row)
        {
            throw new Exception('Notificacao nao encontrada.');
        }

        if (!self::isEnabled())
        {
            return [
                'status' => 'desativado',
                'message' => 'KZAP_ENABLED esta desativado no .env.',
            ];
        }

        $instance = self::getInstance();
        $res = self::request('POST', "/{$instance}/message/text", [
            'to' => $row['recipient_phone'],
            'text' => $row['message_text'],
        ]);

        $newStatus = $res['ok'] ? 'enviado' : 'erro';
        $providerResponse = $res['ok']
            ? json_encode($res['data'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            : (string) ($res['error'] ?? 'Falha ao reenviar');
        $sentAt = $res['ok'] ? SwordHelper::now() : null;

        Model::query(
            "UPDATE whatsapp_notifications SET status = ?, provider_response = ?, sent_at = ? WHERE id = ?",
            [$newStatus, $providerResponse, $sentAt, $notificationId]
        );

        return [
            'status' => $newStatus,
            'provider_response' => $providerResponse,
        ];
    }
}
