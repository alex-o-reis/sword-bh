<?php

require_once __DIR__ . '/../../kore/Controller.php';
require_once __DIR__ . '/../../kore/Model.php';

/**
 * Controller publico de inscricao de mesas (Mestres) e painel direto do Mestre via Magic Link.
 */
class Tables extends Controller
{
    /**
     * Cadastra uma nova proposta de mesa enviada por um mestre (etapa cadastro_mesas).
     */
    public function post()
    {
        $eventId = (int) $this->request->input('event_id');
        $masterName = trim((string) $this->request->input('master_name'));
        $masterWhatsapp = trim((string) $this->request->input('master_whatsapp'));
        $gameTitle = trim((string) $this->request->input('game_title'));
        $gameCategory = trim((string) $this->request->input('game_category', 'RPG'));
        $audienceType = trim((string) $this->request->input('target_audience_type', 'nenhum'));
        $audienceLabel = trim((string) $this->request->input('target_audience_label', ''));
        $synopsis = trim((string) $this->request->input('synopsis'));
        $imageUrl = trim((string) $this->request->input('image_url', ''));
        $playerSlots = (int) $this->request->input('player_slots', 0);

        if ($eventId <= 0 || $masterName === '' || $masterWhatsapp === '' || $gameTitle === '' || $synopsis === '')
        {
            return $this->error('Preencha todos os campos obrigatorios da mesa.', 400);
        }

        if (!SwordHelper::isValidWhatsapp($masterWhatsapp))
        {
            return $this->error('Informe um numero de WhatsApp valido com DDD.', 400);
        }

        $allowedAudiences = ['nenhum', 'infanto_juvenil', 'feminino', 'lgbtqiapn', 'outro'];
        if (!in_array($audienceType, $allowedAudiences, true))
        {
            $audienceType = 'nenhum';
        }

        if ($audienceType === 'outro' && $audienceLabel === '')
        {
            return $this->error('Especifique qual e o publico especifico da mesa.', 400);
        }

        $stmtEvent = Model::query("SELECT * FROM events WHERE id = ? AND status = 'publicado' LIMIT 1", [$eventId]);
        $event = $stmtEvent->fetch(PDO::FETCH_ASSOC);

        if (!$event)
        {
            return $this->error('Evento nao encontrado.', 404);
        }

        if (!SwordHelper::isMastersOpen($event))
        {
            return $this->error('O prazo para cadastro de mesas deste evento esta encerrado.', 403);
        }

        $maxSlots = (int) ($event['max_player_slots'] ?? 5);
        if ($playerSlots < 1 || $playerSlots > $maxSlots)
        {
            return $this->error("A quantidade de vagas deve ser um numero inteiro entre 1 e {$maxSlots}.", 400);
        }

        $nextOrderStmt = Model::query(
            "SELECT COALESCE(MAX(display_order), 0) + 1 FROM event_tables WHERE event_id = ?",
            [$eventId]
        );
        $nextOrder = (int) $nextOrderStmt->fetchColumn();
        $masterToken = bin2hex(random_bytes(32));
        $zapNorm = SwordHelper::normalizeWhatsapp($masterWhatsapp);

        Model::query(
            "INSERT INTO event_tables
                (event_id, display_order, master_name, master_whatsapp, master_whatsapp_normalized, master_token,
                 game_title, game_category, target_audience_type, target_audience_label,
                 original_synopsis, final_synopsis, image_url, player_slots, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pendente')",
            [
                $eventId,
                $nextOrder,
                $masterName,
                $masterWhatsapp,
                $zapNorm,
                $masterToken,
                $gameTitle,
                $gameCategory !== '' ? $gameCategory : 'RPG',
                $audienceType,
                $audienceLabel !== '' ? $audienceLabel : null,
                $synopsis,
                $synopsis, // Inicialmente a sinopse final recebe a mesma redacao original
                $imageUrl !== '' ? $imageUrl : null,
                $playerSlots,
            ]
        );

        $tableId = (int) Model::getPdo()->lastInsertId();
        AuditService::log(null, $masterName, 'Proposta de mesa enviada pelo mestre', 'event_table', $tableId, [
            'event_id' => $eventId,
            'game_title' => $gameTitle,
        ]);

        return $this->json([
            'message' => 'Mesa enviada com sucesso! Ela passara pela curadoria da organizacao antes de abrir para os jogadores.',
            'table_id' => $tableId,
            'master_token' => $masterToken,
        ], 201);
    }

    /**
     * Retorna o painel exclusivo do mestre usando o Magic Link tokenizado (GET /tables/master/{token}).
     */
    public function get_master($token = '')
    {
        $token = trim((string) $token);
        if (!preg_match('/^[a-f0-9]{64}$/i', $token))
        {
            return $this->error('Token de acesso do mestre invalido.', 400);
        }

        $tableStmt = Model::query("SELECT * FROM event_tables WHERE master_token = ? LIMIT 1", [$token]);
        $table = $tableStmt->fetch(PDO::FETCH_ASSOC);

        if (!$table)
        {
            return $this->error('Mesa nao encontrada para este link de acesso.', 404);
        }

        $eventStmt = Model::query(
            "SELECT id, title, event_date, start_time, end_time, master_arrival_time, venue_name, venue_address, stage
             FROM events WHERE id = ? LIMIT 1",
            [$table['event_id']]
        );
        $event = $eventStmt->fetch(PDO::FETCH_ASSOC);

        // Lista jogadores vinculados como 1a opcao, reserva ou ja alocados nesta mesa
        $playersStmt = Model::query(
            "SELECT id, player_name, player_whatsapp, primary_table_id, reserve_table_id, assigned_table_id,
                    status, decision_by_type, decision_note, decided_at, created_at
             FROM player_registrations
             WHERE event_id = ?
               AND (primary_table_id = ? OR reserve_table_id = ? OR assigned_table_id = ?)
             ORDER BY created_at ASC, id ASC",
            [$table['event_id'], $table['id'], $table['id'], $table['id']]
        );
        $registrations = $playersStmt->fetchAll(PDO::FETCH_ASSOC);

        $titularCount = 0;
        $pendingCount = 0;
        foreach ($registrations as &$reg)
        {
            $reg['relation_type'] = ((int) $reg['primary_table_id'] === (int) $table['id'] || (int) $reg['assigned_table_id'] === (int) $table['id'])
                ? '1ª opção'
                : 'Lista de reserva (2ª opção)';

            if ($reg['status'] === 'titular' && (int) $reg['assigned_table_id'] === (int) $table['id'])
            {
                $titularCount++;
            }
            elseif ($reg['status'] === 'pendente' && (int) $reg['primary_table_id'] === (int) $table['id'])
            {
                $pendingCount++;
            }
        }

        $table['table_number'] = SwordHelper::formatTableNumber((int) $table['display_order']);
        $table['titular_count'] = $titularCount;
        $table['pending_count'] = $pendingCount;
        $table['available_slots'] = max(0, (int) $table['player_slots'] - $titularCount);

        return $this->json([
            'event' => $event,
            'table' => $table,
            'registrations' => $registrations,
        ]);
    }

    /**
     * Permite ao mestre aprovar, colocar na reserva, recusar ou cancelar inscricoes da sua mesa (POST /tables/{token}/decide).
     */
    public function post_decide($token = '')
    {
        $token = trim((string) $token);
        if (!preg_match('/^[a-f0-9]{64}$/i', $token))
        {
            return $this->error('Token de acesso do mestre invalido.', 400);
        }

        $registrationId = (int) $this->request->input('registration_id');
        $decision = trim((string) $this->request->input('decision'));
        $note = trim((string) $this->request->input('note', ''));

        $allowed = ['titular', 'reserva', 'rejeitado', 'cancelado'];
        if ($registrationId <= 0 || !in_array($decision, $allowed, true))
        {
            return $this->error('Informe registration_id e uma decisao valida (titular, reserva, rejeitado ou cancelado).', 400);
        }

        $pdo = Model::getPdo();
        try
        {
            $pdo->beginTransaction();

            // Bloqueia a mesa para impedir race condition de vagas entre mestre e admin
            $tableStmt = Model::query("SELECT * FROM event_tables WHERE master_token = ? FOR UPDATE", [$token]);
            $table = $tableStmt->fetch(PDO::FETCH_ASSOC);
            if (!$table)
            {
                $pdo->rollBack();
                return $this->error('Mesa nao encontrada para este token.', 404);
            }

            $regStmt = Model::query(
                "SELECT * FROM player_registrations
                 WHERE id = ? AND event_id = ? AND (primary_table_id = ? OR reserve_table_id = ? OR assigned_table_id = ?)
                 FOR UPDATE",
                [$registrationId, $table['event_id'], $table['id'], $table['id'], $table['id']]
            );
            $reg = $regStmt->fetch(PDO::FETCH_ASSOC);
            if (!$reg)
            {
                $pdo->rollBack();
                return $this->error('Inscricao nao encontrada nesta mesa.', 404);
            }

            if ($decision === 'titular')
            {
                $countStmt = Model::query(
                    "SELECT COUNT(*) FROM player_registrations
                     WHERE assigned_table_id = ? AND status = 'titular' AND id <> ?",
                    [$table['id'], $registrationId]
                );
                $occupied = (int) $countStmt->fetchColumn();

                if ($occupied >= (int) $table['player_slots'])
                {
                    $pdo->rollBack();
                    return $this->error('A mesa ja atingiu o limite maximo de jogadores titulares.', 409);
                }
            }

            $assignedTableId = in_array($decision, ['titular', 'reserva'], true)
                ? (int) $table['id']
                : $reg['assigned_table_id'];

            $now = SwordHelper::now();
            Model::query(
                "UPDATE player_registrations
                 SET status = ?, assigned_table_id = ?, decision_by_type = 'master', decision_by_id = ?, decision_note = ?, decided_at = ?
                 WHERE id = ?",
                [
                    $decision,
                    $assignedTableId,
                    $table['id'],
                    $note !== '' ? $note : null,
                    $now,
                    $registrationId,
                ]
            );

            $pdo->commit();

            $event = Model::query("SELECT * FROM events WHERE id = ? LIMIT 1", [$table['event_id']])->fetch(PDO::FETCH_ASSOC);
            $updatedReg = Model::query("SELECT * FROM player_registrations WHERE id = ? LIMIT 1", [$registrationId])->fetch(PDO::FETCH_ASSOC);

            AuditService::log(null, 'Mestre ' . $table['master_name'], "Decisao do mestre: {$decision}", 'player_registration', $registrationId, [
                'table_id' => $table['id'],
                'player_name' => $reg['player_name'],
            ]);

            if ($event && $updatedReg)
            {
                KZapService::notifyRegistrationDecision($event, $table, $updatedReg, 'master');
            }

            return $this->json([
                'message' => 'Status da inscricao atualizado com sucesso.',
                'registration' => $updatedReg,
            ]);
        }
        catch (Exception $e)
        {
            if ($pdo->inTransaction())
            {
                $pdo->rollBack();
            }
            return $this->error('Erro ao processar decisao do mestre: ' . $e->getMessage(), 500);
        }
    }
}
