<?php

require_once __DIR__ . '/../../kore/Controller.php';
require_once __DIR__ . '/../../kore/Model.php';

/**
 * Controller publico de consulta de eventos e disponibilidade de mesas.
 * Nunca expoe dados privados dos mestres (WhatsApp ou master_token).
 */
class Events extends Controller
{
    /**
     * Lista todos os eventos publicados ordenados cronologicamente, com contagem de mesas aprovadas.
     */
    public function get(...$args)
    {
        if (!empty($args[0]))
        {
            return $this->fetchEventDetail($args[0]);
        }

        $sql = "SELECT e.id, e.title, e.slug, e.event_date, e.start_time, e.end_time, e.master_arrival_time,
                       e.venue_name, e.venue_address, e.venue_cep, e.city_state, e.is_free,
                       e.description, e.rules_text, e.flyer_url, e.max_table_seats, e.max_player_slots,
                       e.masters_deadline_at, e.players_open_at, e.players_deadline_at, e.status, e.stage,
                       (SELECT COUNT(*) FROM event_tables et WHERE et.event_id = e.id AND et.status = 'aprovada') AS approved_tables_count
                FROM events e
                WHERE e.status = 'publicado'
                ORDER BY e.event_date ASC, e.id ASC";

        $events = Model::query($sql)->fetchAll(PDO::FETCH_ASSOC);

        foreach ($events as &$ev)
        {
            $ev['is_masters_open'] = SwordHelper::isMastersOpen($ev);
            $ev['is_players_open'] = SwordHelper::isPlayersOpen($ev);
        }

        return $this->json(['events' => $events]);
    }

    /**
     * Retorna os detalhes de um evento publicado e todas as suas mesas aprovadas com contagem real de vagas.
     */
    public function get_show($id = null)
    {
        return $this->fetchEventDetail($id);
    }

    /**
     * Compatibilidade para GET /events/{id}.
     */
    public function __call($name, $arguments)
    {
        if ($name === 'get' && !empty($arguments[0]))
        {
            return $this->fetchEventDetail($arguments[0]);
        }

        parent::__call($name, $arguments);
    }

    /**
     * Sobrescreve get para suportar tanto GET /events quanto GET /events/{id}.
     */
    private function fetchEventDetail($id)
    {
        $param = trim((string) $id);
        if ($param === '')
        {
            return $this->error('Evento nao especificado.', 400);
        }

        $field = ctype_digit($param) ? 'id' : 'slug';
        $stmt = Model::query(
            "SELECT id, title, slug, event_date, start_time, end_time, master_arrival_time,
                    venue_name, venue_address, venue_cep, city_state, is_free,
                    description, rules_text, flyer_url, max_table_seats, max_player_slots,
                    masters_deadline_at, players_open_at, players_deadline_at, status, stage
             FROM events
             WHERE {$field} = ? AND status = 'publicado'
             LIMIT 1",
            [$param]
        );
        $event = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$event)
        {
            return $this->error('Evento nao encontrado.', 404);
        }

        $event['is_masters_open'] = SwordHelper::isMastersOpen($event);
        $event['is_players_open'] = SwordHelper::isPlayersOpen($event);

        // Consulta mesas aprovadas com contagem de titulares e pendentes (sem expor master_whatsapp ou master_token)
        $tablesStmt = Model::query(
            "SELECT et.id, et.event_id, et.display_order, et.master_name, et.game_title, et.game_category,
                    et.target_audience_type, et.target_audience_label, et.final_synopsis, et.image_url,
                    et.player_slots, et.status,
                    (SELECT COUNT(*) FROM player_registrations pr
                     WHERE pr.assigned_table_id = et.id AND pr.status = 'titular') AS titular_count,
                    (SELECT COUNT(*) FROM player_registrations pr
                     WHERE pr.primary_table_id = et.id AND pr.status = 'pendente') AS pending_count,
                    (SELECT COUNT(*) FROM player_registrations pr
                     WHERE pr.reserve_table_id = et.id AND pr.status IN ('pendente', 'reserva')) AS reserve_count
             FROM event_tables et
             WHERE et.event_id = ? AND et.status = 'aprovada'
             ORDER BY et.display_order ASC, et.id ASC",
            [$event['id']]
        );

        $tables = $tablesStmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($tables as &$table)
        {
            $slots = (int) $table['player_slots'];
            $titular = (int) $table['titular_count'];
            $available = max(0, $slots - $titular);

            $table['table_number'] = SwordHelper::formatTableNumber((int) $table['display_order']);
            $table['titular_count'] = $titular;
            $table['pending_count'] = (int) $table['pending_count'];
            $table['reserve_count'] = (int) $table['reserve_count'];
            $table['available_slots'] = $available;
            $table['is_full'] = ($available <= 0);
            $table['audience_badge'] = SwordHelper::formatAudienceLabel(
                (string) $table['target_audience_type'],
                $table['target_audience_label']
            );
        }

        $event['tables'] = $tables;
        return $this->json(['event' => $event]);
    }
}
