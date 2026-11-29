<?php

require_once __DIR__ . '/../../kore/Controller.php';
require_once __DIR__ . '/../../kore/Model.php';

/**
 * Controller publico de inscricao de jogadores para eventos com etapa inscricoes_abertas.
 * Todas as inscricoes entram como 'pendente' e disparam notificacao KZAP para jogador e mestre.
 */
class Registrations extends Controller
{
    /**
     * Registra uma nova solicitacao de inscricao de jogador em um evento.
     */
    public function post()
    {
        $eventId = (int) $this->request->input('event_id');
        $playerName = trim((string) $this->request->input('player_name'));
        $playerWhatsapp = trim((string) $this->request->input('player_whatsapp'));
        $primaryTableId = (int) $this->request->input('primary_table_id');
        $reserveTableIdRaw = $this->request->input('reserve_table_id');
        $reserveTableId = ($reserveTableIdRaw !== null && $reserveTableIdRaw !== '' && (int) $reserveTableIdRaw > 0)
            ? (int) $reserveTableIdRaw
            : null;

        if ($eventId <= 0 || $playerName === '' || $playerWhatsapp === '' || $primaryTableId <= 0)
        {
            return $this->error('Informe nome, WhatsApp e a 1a opcao de mesa.', 400);
        }

        if (!SwordHelper::isValidWhatsapp($playerWhatsapp))
        {
            return $this->error('Informe um numero de WhatsApp valido com DDD.', 400);
        }

        if ($reserveTableId !== null && $reserveTableId === $primaryTableId)
        {
            return $this->error('A 2a opcao (lista de reserva) deve ser diferente da 1a opcao.', 400);
        }

        $eventStmt = Model::query("SELECT * FROM events WHERE id = ? AND status = 'publicado' LIMIT 1", [$eventId]);
        $event = $eventStmt->fetch(PDO::FETCH_ASSOC);

        if (!$event)
        {
            return $this->error('Evento nao encontrado.', 404);
        }

        if (!SwordHelper::isPlayersOpen($event))
        {
            return $this->error('As inscricoes de jogadores para este evento nao estao abertas.', 403);
        }

        $zapNorm = SwordHelper::normalizeWhatsapp($playerWhatsapp);
        $pdo = Model::getPdo();

        try
        {
            $pdo->beginTransaction();

            // Impede duplicidade de inscricao ativa pelo mesmo WhatsApp no mesmo evento
            $dupStmt = Model::query(
                "SELECT id, status FROM player_registrations
                 WHERE event_id = ? AND whatsapp_normalized = ? AND status IN ('pendente', 'titular', 'reserva')
                 LIMIT 1 FOR UPDATE",
                [$eventId, $zapNorm]
            );
            $duplicate = $dupStmt->fetch(PDO::FETCH_ASSOC);
            if ($duplicate)
            {
                $pdo->rollBack();
                return $this->error('Ja existe uma inscricao ativa ou pendente para este WhatsApp neste evento.', 409);
            }

            // Trava a mesa escolhida como 1a opcao e valida que pertence ao evento, esta aprovada e tem vagas titulares livres
            $primaryStmt = Model::query(
                "SELECT * FROM event_tables
                 WHERE id = ? AND event_id = ? AND status = 'aprovada'
                 FOR UPDATE",
                [$primaryTableId, $eventId]
            );
            $primaryTable = $primaryStmt->fetch(PDO::FETCH_ASSOC);

            if (!$primaryTable)
            {
                $pdo->rollBack();
                return $this->error('A mesa escolhida como 1a opcao nao esta disponivel neste evento.', 404);
            }

            $titularStmt = Model::query(
                "SELECT COUNT(*) FROM player_registrations WHERE assigned_table_id = ? AND status = 'titular'",
                [$primaryTableId]
            );
            $titularCount = (int) $titularStmt->fetchColumn();

            if ($titularCount >= (int) $primaryTable['player_slots'])
            {
                $pdo->rollBack();
                return $this->error('Esta mesa ja esta lotada para 1a opcao. Escolha outra mesa na 1a opcao ou utilize a 2a opcao como reserva.', 409);
            }

            // Valida a 2a opcao (pode ser qualquer mesa aprovada do evento, inclusive lotada)
            $reserveTable = null;
            if ($reserveTableId !== null)
            {
                $reserveStmt = Model::query(
                    "SELECT * FROM event_tables WHERE id = ? AND event_id = ? AND status = 'aprovada' LIMIT 1",
                    [$reserveTableId, $eventId]
                );
                $reserveTable = $reserveStmt->fetch(PDO::FETCH_ASSOC);

                if (!$reserveTable)
                {
                    $pdo->rollBack();
                    return $this->error('A mesa escolhida como 2a opcao nao foi encontrada ou nao esta aprovada.', 404);
                }
            }

            Model::query(
                "INSERT INTO player_registrations
                    (event_id, player_name, player_whatsapp, whatsapp_normalized, primary_table_id, reserve_table_id, assigned_table_id, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 'pendente')",
                [
                    $eventId,
                    $playerName,
                    $playerWhatsapp,
                    $zapNorm,
                    $primaryTableId,
                    $reserveTableId,
                    $primaryTableId,
                ]
            );

            $regId = (int) $pdo->lastInsertId();
            $pdo->commit();

            $createdReg = Model::query("SELECT * FROM player_registrations WHERE id = ? LIMIT 1", [$regId])->fetch(PDO::FETCH_ASSOC);

            AuditService::log(null, $playerName, 'Inscricao de jogador registrada (pendente)', 'player_registration', $regId, [
                'event_id' => $eventId,
                'primary_table_id' => $primaryTableId,
                'reserve_table_id' => $reserveTableId,
            ]);

            if ($createdReg)
            {
                KZapService::notifyRegistrationCreated($event, $primaryTable, $reserveTable ?: null, $createdReg);
            }

            return $this->json([
                'message' => 'Inscricao recebida com status pendente! Voce e o mestre foram notificados via WhatsApp para confirmacao da vaga.',
                'registration' => $createdReg,
            ], 201);
        }
        catch (Exception $e)
        {
            if ($pdo->inTransaction())
            {
                $pdo->rollBack();
            }
            return $this->error('Erro ao registrar inscricao: ' . $e->getMessage(), 500);
        }
    }
}
