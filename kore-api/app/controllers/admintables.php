<?php

require_once __DIR__ . '/../../kore/Controller.php';
require_once __DIR__ . '/../../kore/Model.php';

/**
 * Controller administrativo para curadoria, edicao de final_synopsis e aprovacao das mesas.
 * Preserva integralmente a coluna original_synopsis enviada pelo mestre.
 */
class Admintables extends Controller
{
    protected array $middleware = ['AuthMiddleware'];

    public function get(...$args)
    {
        if (!empty($args[0]))
        {
            $table = Model::query(
                "SELECT et.*, e.title AS event_title, e.max_player_slots
                 FROM event_tables et
                 INNER JOIN events e ON e.id = et.event_id
                 WHERE et.id = ? LIMIT 1",
                [(int) $args[0]]
            )->fetch(PDO::FETCH_ASSOC);

            if (!$table)
            {
                return $this->error('Mesa nao encontrada.', 404);
            }
            return $this->json(['table' => $table]);
        }

        $eventId = (int) $this->request->get('event_id', 0);
        $status = trim((string) $this->request->get('status', ''));

        $where = ['1=1'];
        $params = [];

        if ($eventId > 0)
        {
            $where[] = 'et.event_id = ?';
            $params[] = $eventId;
        }

        if (in_array($status, ['pendente', 'aprovada', 'rejeitada'], true))
        {
            $where[] = 'et.status = ?';
            $params[] = $status;
        }

        $sql = "SELECT et.*, e.title AS event_title, e.event_date,
                       (SELECT COUNT(*) FROM player_registrations pr WHERE pr.assigned_table_id = et.id AND pr.status = 'titular') AS titular_count,
                       (SELECT COUNT(*) FROM player_registrations pr WHERE pr.primary_table_id = et.id AND pr.status = 'pendente') AS pending_count
                FROM event_tables et
                INNER JOIN events e ON e.id = et.event_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY e.event_date DESC, et.display_order ASC, et.id ASC";

        $tables = Model::query($sql, $params)->fetchAll(PDO::FETCH_ASSOC);
        foreach ($tables as &$t)
        {
            $t['table_number'] = SwordHelper::formatTableNumber((int) $t['display_order']);
        }

        return $this->json(['tables' => $tables]);
    }

    /**
     * Atualiza dados editoriais/curadoria da mesa (final_synopsis, titulo, publico, vagas, ordem),
     * mantendo original_synopsis sempre intacta.
     */
    public function put($id = null)
    {
        $tableId = (int) $id;
        $existing = Model::query("SELECT * FROM event_tables WHERE id = ? LIMIT 1", [$tableId])->fetch(PDO::FETCH_ASSOC);
        if (!$existing)
        {
            return $this->error('Mesa nao encontrada.', 404);
        }

        $gameTitle = trim((string) $this->request->input('game_title', $existing['game_title']));
        $gameCategory = trim((string) $this->request->input('game_category', $existing['game_category']));
        $masterName = trim((string) $this->request->input('master_name', $existing['master_name']));
        $masterWhatsapp = trim((string) $this->request->input('master_whatsapp', $existing['master_whatsapp']));
        $audienceType = trim((string) $this->request->input('target_audience_type', $existing['target_audience_type']));
        $audienceLabel = trim((string) $this->request->input('target_audience_label', (string) $existing['target_audience_label']));
        $finalSynopsis = trim((string) $this->request->input('final_synopsis', $existing['final_synopsis']));
        $imageUrl = trim((string) $this->request->input('image_url', (string) $existing['image_url']));
        $displayOrder = (int) $this->request->input('display_order', $existing['display_order']);
        $playerSlots = max(1, (int) $this->request->input('player_slots', $existing['player_slots']));

        if ($gameTitle === '' || $finalSynopsis === '' || $masterName === '')
        {
            return $this->error('Nome do mestre, titulo do jogo e sinopse final sao obrigatorios.', 400);
        }

        $allowedAudiences = ['nenhum', 'infanto_juvenil', 'feminino', 'lgbtqiapn', 'outro'];
        if (!in_array($audienceType, $allowedAudiences, true))
        {
            $audienceType = $existing['target_audience_type'];
        }

        Model::query(
            "UPDATE event_tables
             SET display_order = ?, master_name = ?, master_whatsapp = ?, master_whatsapp_normalized = ?,
                 game_title = ?, game_category = ?, target_audience_type = ?, target_audience_label = ?,
                 final_synopsis = ?, image_url = ?, player_slots = ?
             WHERE id = ?",
            [
                $displayOrder,
                $masterName,
                $masterWhatsapp,
                SwordHelper::normalizeWhatsapp($masterWhatsapp),
                $gameTitle,
                $gameCategory,
                $audienceType,
                $audienceLabel !== '' ? $audienceLabel : null,
                $finalSynopsis,
                $imageUrl !== '' ? $imageUrl : null,
                $playerSlots,
                $tableId,
            ]
        );

        AuditService::log((int) $this->request->user['id'], $this->request->user['name'], "Curadoria editou mesa {$gameTitle}", 'event_table', $tableId);

        $updated = Model::query("SELECT * FROM event_tables WHERE id = ? LIMIT 1", [$tableId])->fetch(PDO::FETCH_ASSOC);
        return $this->json(['message' => 'Curadoria da mesa salva com sucesso.', 'table' => $updated]);
    }

    /**
     * Aprova ou rejeita uma mesa (POST /admintables/{id}/status).
     */
    public function post_status($id = null)
    {
        $tableId = (int) $id;
        $status = trim((string) $this->request->input('status'));
        $notifyMaster = (bool) $this->request->input('notify_master', true);

        if (!in_array($status, ['pendente', 'aprovada', 'rejeitada'], true))
        {
            return $this->error('Status invalido. Use pendente, aprovada ou rejeitada.', 400);
        }

        $table = Model::query("SELECT * FROM event_tables WHERE id = ? LIMIT 1", [$tableId])->fetch(PDO::FETCH_ASSOC);
        if (!$table)
        {
            return $this->error('Mesa nao encontrada.', 404);
        }

        Model::query("UPDATE event_tables SET status = ? WHERE id = ?", [$status, $tableId]);

        AuditService::log(
            (int) $this->request->user['id'],
            $this->request->user['name'],
            "Mesa {$table['game_title']} marcada como {$status}",
            'event_table',
            $tableId
        );

        if ($status === 'aprovada' && $notifyMaster)
        {
            $event = Model::query("SELECT * FROM events WHERE id = ? LIMIT 1", [$table['event_id']])->fetch(PDO::FETCH_ASSOC);
            if ($event)
            {
                KZapService::notifyMasterTableApproved($event, $table);
            }
        }

        $updated = Model::query("SELECT * FROM event_tables WHERE id = ? LIMIT 1", [$tableId])->fetch(PDO::FETCH_ASSOC);
        return $this->json(['message' => 'Status da mesa atualizado.', 'table' => $updated]);
    }

    /**
     * Reordena display_order em lote: { "orders": [{ "id": 1, "display_order": 1 }, ...] }.
     */
    public function post_reorder()
    {
        $orders = $this->request->input('orders', []);
        if (!is_array($orders) || empty($orders))
        {
            return $this->error('Informe a lista orders com id e display_order.', 400);
        }

        foreach ($orders as $item)
        {
            if (isset($item['id'], $item['display_order']))
            {
                Model::query(
                    "UPDATE event_tables SET display_order = ? WHERE id = ?",
                    [(int) $item['display_order'], (int) $item['id']]
                );
            }
        }

        AuditService::log((int) $this->request->user['id'], $this->request->user['name'], 'Numeracao das mesas reordenada', 'event_table', null);
        return $this->json(['message' => 'Ordem das mesas atualizada com sucesso.']);
    }
}
