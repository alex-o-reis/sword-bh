<?php

require_once __DIR__ . '/../../kore/Controller.php';
require_once __DIR__ . '/../../kore/Model.php';

/**
 * Controller administrativo para gestao de eventos, prazos, etapas e flyer.
 */
class Adminevents extends Controller
{
    protected array $middleware = ['AuthMiddleware'];

    public function get(...$args)
    {
        if (!empty($args[0]))
        {
            $stmt = Model::query("SELECT * FROM events WHERE id = ? LIMIT 1", [(int) $args[0]]);
            $event = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$event)
            {
                return $this->error('Evento nao encontrado.', 404);
            }
            return $this->json(['event' => $event]);
        }

        $events = Model::query(
            "SELECT e.*,
                    (SELECT COUNT(*) FROM event_tables et WHERE et.event_id = e.id) AS total_tables,
                    (SELECT COUNT(*) FROM event_tables et WHERE et.event_id = e.id AND et.status = 'aprovada') AS approved_tables,
                    (SELECT COUNT(*) FROM player_registrations pr WHERE pr.event_id = e.id AND pr.status <> 'cancelado') AS total_registrations
             FROM events e
             ORDER BY e.event_date DESC, e.id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);

        return $this->json(['events' => $events]);
    }

    public function post()
    {
        $title = trim((string) $this->request->input('title'));
        $eventDate = trim((string) $this->request->input('event_date'));
        $venueName = trim((string) $this->request->input('venue_name'));

        if ($title === '' || $eventDate === '' || $venueName === '')
        {
            return $this->error('Titulo, data e local do evento sao obrigatorios.', 400);
        }

        $slugBase = SwordHelper::slugify($title);
        $slug = $slugBase;
        $exists = Model::query("SELECT id FROM events WHERE slug = ? LIMIT 1", [$slug])->fetch(PDO::FETCH_ASSOC);
        if ($exists)
        {
            $slug = $slugBase . '-' . substr(bin2hex(random_bytes(3)), 0, 5);
        }

        $stage = $this->sanitizeStage((string) $this->request->input('stage', 'rascunho'));
        $status = $stage === 'rascunho'
            ? 'rascunho'
            : ((string) $this->request->input('status', 'publicado') === 'rascunho' ? 'rascunho' : 'publicado');

        Model::query(
            "INSERT INTO events
                (title, slug, event_date, start_time, end_time, master_arrival_time, venue_name, venue_address, venue_cep,
                 city_state, is_free, description, rules_text, flyer_url, max_table_seats, max_player_slots,
                 masters_deadline_at, players_open_at, players_deadline_at, status, stage)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $title,
                $slug,
                $eventDate,
                trim((string) $this->request->input('start_time', '14:00')) ?: '14:00',
                trim((string) $this->request->input('end_time', '18:00')) ?: '18:00',
                trim((string) $this->request->input('master_arrival_time', '13:30')) ?: '13:30',
                $venueName,
                trim((string) $this->request->input('venue_address', '')) ?: null,
                trim((string) $this->request->input('venue_cep', '')) ?: null,
                trim((string) $this->request->input('city_state', 'Belo Horizonte - MG')) ?: 'Belo Horizonte - MG',
                (int) $this->request->input('is_free', 1) ? 1 : 0,
                trim((string) $this->request->input('description', '')) ?: null,
                trim((string) $this->request->input('rules_text', '')) ?: null,
                trim((string) $this->request->input('flyer_url', '')) ?: null,
                max(2, (int) $this->request->input('max_table_seats', 6)),
                max(1, (int) $this->request->input('max_player_slots', 5)),
                SwordHelper::parseDateTimeInput($this->request->input('masters_deadline_at')),
                SwordHelper::parseDateTimeInput($this->request->input('players_open_at')),
                SwordHelper::parseDateTimeInput($this->request->input('players_deadline_at')),
                $status,
                $stage,
            ]
        );

        $eventId = (int) Model::getPdo()->lastInsertId();
        AuditService::log((int) $this->request->user['id'], $this->request->user['name'], "Evento criado: {$title}", 'event', $eventId);

        $created = Model::query("SELECT * FROM events WHERE id = ? LIMIT 1", [$eventId])->fetch(PDO::FETCH_ASSOC);
        return $this->json(['message' => 'Evento criado com sucesso.', 'event' => $created], 201);
    }

    public function put($id = null)
    {
        $eventId = (int) $id;
        $existing = Model::query("SELECT * FROM events WHERE id = ? LIMIT 1", [$eventId])->fetch(PDO::FETCH_ASSOC);
        if (!$existing)
        {
            return $this->error('Evento nao encontrado.', 404);
        }

        $title = trim((string) $this->request->input('title', $existing['title']));
        $eventDate = trim((string) $this->request->input('event_date', $existing['event_date']));
        $venueName = trim((string) $this->request->input('venue_name', $existing['venue_name']));

        if ($title === '' || $eventDate === '' || $venueName === '')
        {
            return $this->error('Titulo, data e local do evento sao obrigatorios.', 400);
        }

        $stage = $this->sanitizeStage((string) $this->request->input('stage', $existing['stage']));
        $statusInput = (string) $this->request->input('status', $existing['status']);
        $status = ($stage === 'rascunho') ? 'rascunho' : (in_array($statusInput, ['rascunho', 'publicado'], true) ? $statusInput : $existing['status']);

        Model::query(
            "UPDATE events
             SET title = ?, event_date = ?, start_time = ?, end_time = ?, master_arrival_time = ?,
                 venue_name = ?, venue_address = ?, venue_cep = ?, city_state = ?, is_free = ?,
                 description = ?, rules_text = ?, flyer_url = ?, max_table_seats = ?, max_player_slots = ?,
                 masters_deadline_at = ?, players_open_at = ?, players_deadline_at = ?, status = ?, stage = ?
             WHERE id = ?",
            [
                $title,
                $eventDate,
                trim((string) $this->request->input('start_time', $existing['start_time'])),
                trim((string) $this->request->input('end_time', $existing['end_time'])),
                trim((string) $this->request->input('master_arrival_time', $existing['master_arrival_time'])),
                $venueName,
                trim((string) $this->request->input('venue_address', (string) $existing['venue_address'])) ?: null,
                trim((string) $this->request->input('venue_cep', (string) $existing['venue_cep'])) ?: null,
                trim((string) $this->request->input('city_state', $existing['city_state'])),
                $this->request->input('is_free', $existing['is_free']) ? 1 : 0,
                trim((string) $this->request->input('description', (string) $existing['description'])) ?: null,
                trim((string) $this->request->input('rules_text', (string) $existing['rules_text'])) ?: null,
                trim((string) $this->request->input('flyer_url', (string) $existing['flyer_url'])) ?: null,
                max(2, (int) $this->request->input('max_table_seats', $existing['max_table_seats'])),
                max(1, (int) $this->request->input('max_player_slots', $existing['max_player_slots'])),
                SwordHelper::parseDateTimeInput($this->request->input('masters_deadline_at', $existing['masters_deadline_at'])),
                SwordHelper::parseDateTimeInput($this->request->input('players_open_at', $existing['players_open_at'])),
                SwordHelper::parseDateTimeInput($this->request->input('players_deadline_at', $existing['players_deadline_at'])),
                $status,
                $stage,
                $eventId,
            ]
        );

        AuditService::log((int) $this->request->user['id'], $this->request->user['name'], "Evento editado: {$title}", 'event', $eventId);

        $updated = Model::query("SELECT * FROM events WHERE id = ? LIMIT 1", [$eventId])->fetch(PDO::FETCH_ASSOC);
        return $this->json(['message' => 'Evento atualizado com sucesso.', 'event' => $updated]);
    }

    /**
     * Altera rapidamente a etapa do evento e define status publicado automaticamente ao sair de rascunho.
     */
    public function post_stage($id = null)
    {
        $eventId = (int) $id;
        $existing = Model::query("SELECT * FROM events WHERE id = ? LIMIT 1", [$eventId])->fetch(PDO::FETCH_ASSOC);
        if (!$existing)
        {
            return $this->error('Evento nao encontrado.', 404);
        }

        $stage = $this->sanitizeStage((string) $this->request->input('stage'));
        $status = ($stage === 'rascunho') ? 'rascunho' : 'publicado';

        Model::query("UPDATE events SET stage = ?, status = ? WHERE id = ?", [$stage, $status, $eventId]);

        AuditService::log(
            (int) $this->request->user['id'],
            $this->request->user['name'],
            "Etapa do evento alterada para {$stage}",
            'event',
            $eventId,
            ['title' => $existing['title'], 'from' => $existing['stage'], 'to' => $stage]
        );

        $updated = Model::query("SELECT * FROM events WHERE id = ? LIMIT 1", [$eventId])->fetch(PDO::FETCH_ASSOC);
        return $this->json(['message' => 'Etapa atualizada com sucesso.', 'event' => $updated]);
    }

    /**
     * Upload de flyer oficial do evento (POST /adminevents/{id}/flyer).
     */
    public function post_flyer($id = null)
    {
        $eventId = (int) $id;
        $existing = Model::query("SELECT * FROM events WHERE id = ? LIMIT 1", [$eventId])->fetch(PDO::FETCH_ASSOC);
        if (!$existing)
        {
            return $this->error('Evento nao encontrado.', 404);
        }

        if (!isset($_FILES['flyer']))
        {
            return $this->error('Envie o arquivo no campo flyer.', 400);
        }

        try
        {
            $flyerUrl = UploadService::storeImage($_FILES['flyer'], 'flyers');
            Model::query("UPDATE events SET flyer_url = ? WHERE id = ?", [$flyerUrl, $eventId]);

            AuditService::log((int) $this->request->user['id'], $this->request->user['name'], 'Flyer do evento atualizado', 'event', $eventId);

            return $this->json(['message' => 'Flyer atualizado com sucesso.', 'flyer_url' => $flyerUrl]);
        }
        catch (Exception $e)
        {
            return $this->error($e->getMessage(), 400);
        }
    }

    public function delete($id = null)
    {
        $eventId = (int) $id;
        $existing = Model::query("SELECT id, title FROM events WHERE id = ? LIMIT 1", [$eventId])->fetch(PDO::FETCH_ASSOC);
        if (!$existing)
        {
            return $this->error('Evento nao encontrado.', 404);
        }

        Model::query("DELETE FROM events WHERE id = ?", [$eventId]);
        AuditService::log((int) $this->request->user['id'], $this->request->user['name'], "Evento excluido: {$existing['title']}", 'event', $eventId);

        return $this->json(['message' => 'Evento removido com sucesso.']);
    }

    private function sanitizeStage(string $stage): string
    {
        $valid = ['rascunho', 'cadastro_mesas', 'moderacao_mesas', 'inscricoes_abertas', 'inscricoes_encerradas', 'concluido'];
        return in_array($stage, $valid, true) ? $stage : 'rascunho';
    }
}
