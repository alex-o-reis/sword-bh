<?php

require_once __DIR__ . '/../../kore/Controller.php';
require_once __DIR__ . '/../../kore/Model.php';

/**
 * Controller administrativo de gestao de jogadores inscritos, lista de reserva e exportacao CSV.
 */
class Adminregistrations extends Controller
{
    protected array $middleware = ['AuthMiddleware'];

    public function get()
    {
        $eventId = (int) $this->request->get('event_id', 0);
        $tableId = (int) $this->request->get('table_id', 0);
        $status = trim((string) $this->request->get('status', ''));

        $where = ['1=1'];
        $params = [];

        if ($eventId > 0)
        {
            $where[] = 'pr.event_id = ?';
            $params[] = $eventId;
        }

        if ($tableId > 0)
        {
            $where[] = '(pr.primary_table_id = ? OR pr.reserve_table_id = ? OR pr.assigned_table_id = ?)';
            $params[] = $tableId;
            $params[] = $tableId;
            $params[] = $tableId;
        }

        if (in_array($status, ['pendente', 'titular', 'reserva', 'cancelado', 'rejeitado'], true))
        {
            $where[] = 'pr.status = ?';
            $params[] = $status;
        }

        $sql = "SELECT pr.*,
                       e.title AS event_title,
                       pt.game_title AS primary_table_title, pt.display_order AS primary_order, pt.master_name AS primary_master,
                       rt.game_title AS reserve_table_title, rt.display_order AS reserve_order,
                       atb.game_title AS assigned_table_title, atb.display_order AS assigned_order
                FROM player_registrations pr
                INNER JOIN events e ON e.id = pr.event_id
                INNER JOIN event_tables pt ON pt.id = pr.primary_table_id
                LEFT JOIN event_tables rt ON rt.id = pr.reserve_table_id
                LEFT JOIN event_tables atb ON atb.id = pr.assigned_table_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY pr.created_at ASC, pr.id ASC";

        $rows = Model::query($sql, $params)->fetchAll(PDO::FETCH_ASSOC);
        return $this->json(['registrations' => $rows]);
    }

    /**
     * Decide o status de uma inscricao (titular, reserva, rejeitado ou cancelado) com notificacao KZAP para jogador e mestre.
     */
    public function post_decide($id = null)
    {
        $regId = (int) $id;
        $decision = trim((string) $this->request->input('decision'));
        $targetTableId = (int) $this->request->input('assigned_table_id', 0);
        $note = trim((string) $this->request->input('note', ''));

        if ($regId <= 0 || !in_array($decision, ['titular', 'reserva', 'rejeitado', 'cancelado'], true))
        {
            return $this->error('Informe uma decisao valida (titular, reserva, rejeitado ou cancelado).', 400);
        }

        $pdo = Model::getPdo();
        try
        {
            $pdo->beginTransaction();

            $reg = Model::query("SELECT * FROM player_registrations WHERE id = ? FOR UPDATE", [$regId])->fetch(PDO::FETCH_ASSOC);
            if (!$reg)
            {
                $pdo->rollBack();
                return $this->error('Inscricao nao encontrada.', 404);
            }

            $resolvedTableId = $targetTableId > 0
                ? $targetTableId
                : (int) ($reg['assigned_table_id'] ?: $reg['primary_table_id']);

            $table = Model::query(
                "SELECT * FROM event_tables WHERE id = ? AND event_id = ? FOR UPDATE",
                [$resolvedTableId, $reg['event_id']]
            )->fetch(PDO::FETCH_ASSOC);

            if (!$table)
            {
                $pdo->rollBack();
                return $this->error('Mesa de destino nao encontrada neste evento.', 404);
            }

            if ($decision === 'titular')
            {
                $occupied = (int) Model::query(
                    "SELECT COUNT(*) FROM player_registrations WHERE assigned_table_id = ? AND status = 'titular' AND id <> ?",
                    [$table['id'], $regId]
                )->fetchColumn();

                if ($occupied >= (int) $table['player_slots'])
                {
                    $pdo->rollBack();
                    return $this->error('A mesa selecionada ja atingiu o limite maximo de jogadores titulares.', 409);
                }
            }

            Model::query(
                "UPDATE player_registrations
                 SET status = ?, assigned_table_id = ?, decision_by_type = 'admin', decision_by_id = ?, decision_note = ?, decided_at = ?
                 WHERE id = ?",
                [
                    $decision,
                    $table['id'],
                    (int) $this->request->user['id'],
                    $note !== '' ? $note : null,
                    SwordHelper::now(),
                    $regId,
                ]
            );

            $pdo->commit();

            $event = Model::query("SELECT * FROM events WHERE id = ? LIMIT 1", [$reg['event_id']])->fetch(PDO::FETCH_ASSOC);
            $updatedReg = Model::query("SELECT * FROM player_registrations WHERE id = ? LIMIT 1", [$regId])->fetch(PDO::FETCH_ASSOC);

            AuditService::log(
                (int) $this->request->user['id'],
                $this->request->user['name'],
                "Inscricao de {$reg['player_name']} definida como {$decision}",
                'player_registration',
                $regId,
                ['table_id' => $table['id']]
            );

            if ($event && $updatedReg)
            {
                KZapService::notifyRegistrationDecision($event, $table, $updatedReg, 'admin');
            }

            return $this->json([
                'message' => 'Inscricao atualizada e notificacoes registradas.',
                'registration' => $updatedReg,
            ]);
        }
        catch (Exception $e)
        {
            if ($pdo->inTransaction())
            {
                $pdo->rollBack();
            }
            return $this->error('Erro ao decidir inscricao: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Exporta inscricoes em CSV UTF-8 BOM compativel com Excel.
     */
    public function get_export()
    {
        $eventId = (int) $this->request->get('event_id', 0);
        $where = $eventId > 0 ? "WHERE pr.event_id = ?" : "";
        $params = $eventId > 0 ? [$eventId] : [];

        $rows = Model::query(
            "SELECT pr.id, e.title AS evento, pr.player_name, pr.player_whatsapp,
                    pt.game_title AS primeira_opcao, rt.game_title AS segunda_opcao_reserva,
                    atb.game_title AS mesa_alocada, pr.status, pr.decision_by_type, pr.created_at
             FROM player_registrations pr
             INNER JOIN events e ON e.id = pr.event_id
             INNER JOIN event_tables pt ON pt.id = pr.primary_table_id
             LEFT JOIN event_tables rt ON rt.id = pr.reserve_table_id
             LEFT JOIN event_tables atb ON atb.id = pr.assigned_table_id
             {$where}
             ORDER BY pr.created_at ASC, pr.id ASC",
            $params
        )->fetchAll(PDO::FETCH_ASSOC);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="inscricoes_swordbh_' . date('Ymd_His') . '.csv"');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['ID', 'Evento', 'Jogador', 'WhatsApp', '1a Opcao', '2a Opcao (Reserva)', 'Mesa Alocada', 'Status', 'Decidido por', 'Data Inscricao'], ';');

        foreach ($rows as $r)
        {
            fputcsv($out, [
                $r['id'],
                $r['evento'],
                $r['player_name'],
                $r['player_whatsapp'],
                $r['primeira_opcao'],
                $r['segunda_opcao_reserva'] ?? '',
                $r['mesa_alocada'] ?? '',
                $r['status'],
                $r['decision_by_type'] ?? '',
                $r['created_at'],
            ], ';');
        }

        fclose($out);
        exit;
    }
}
