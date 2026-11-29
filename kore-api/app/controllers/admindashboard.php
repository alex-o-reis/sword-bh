<?php

require_once __DIR__ . '/../../kore/Controller.php';
require_once __DIR__ . '/../../kore/Model.php';

/**
 * Controller do painel inicial administrativo (metricas e pendencias operacionais).
 */
class Admindashboard extends Controller
{
    protected array $middleware = ['AuthMiddleware'];

    public function get()
    {
        $eventsCount = (int) Model::query("SELECT COUNT(*) FROM events")->fetchColumn();
        $tablesCount = (int) Model::query("SELECT COUNT(*) FROM event_tables")->fetchColumn();
        $pendingTables = (int) Model::query("SELECT COUNT(*) FROM event_tables WHERE status = 'pendente'")->fetchColumn();
        $pendingPlayers = (int) Model::query("SELECT COUNT(*) FROM player_registrations WHERE status = 'pendente'")->fetchColumn();
        $titularPlayers = (int) Model::query("SELECT COUNT(*) FROM player_registrations WHERE status = 'titular'")->fetchColumn();
        $reservePlayers = (int) Model::query("SELECT COUNT(*) FROM player_registrations WHERE status = 'reserva'")->fetchColumn();
        $pendingPhotos = (int) Model::query("SELECT COUNT(*) FROM gallery_photos WHERE status = 'pendente'")->fetchColumn();

        $events = Model::query(
            "SELECT e.id, e.title, e.event_date, e.status, e.stage,
                    (SELECT COUNT(*) FROM event_tables et WHERE et.event_id = e.id AND et.status = 'aprovada') AS approved_tables,
                    (SELECT COUNT(*) FROM player_registrations pr WHERE pr.event_id = e.id AND pr.status = 'pendente') AS pending_players
             FROM events e
             ORDER BY e.event_date DESC, e.id DESC
             LIMIT 10"
        )->fetchAll(PDO::FETCH_ASSOC);

        $recentLogs = Model::query(
            "SELECT id, actor_name, action, entity_type, entity_id, created_at
             FROM audit_logs
             ORDER BY id DESC
             LIMIT 10"
        )->fetchAll(PDO::FETCH_ASSOC);

        return $this->json([
            'metrics' => [
                'events_total' => $eventsCount,
                'tables_total' => $tablesCount,
                'pending_tables' => $pendingTables,
                'pending_players' => $pendingPlayers,
                'titular_players' => $titularPlayers,
                'reserve_players' => $reservePlayers,
                'pending_photos' => $pendingPhotos,
            ],
            'events' => $events,
            'recent_logs' => $recentLogs,
            'kzap_enabled' => KZapService::isEnabled(),
        ]);
    }
}
