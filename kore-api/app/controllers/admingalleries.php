<?php

require_once __DIR__ . '/../../kore/Controller.php';
require_once __DIR__ . '/../../kore/Model.php';

/**
 * Controller administrativo para gerenciamento de galerias e moderacao de fotos em lote ou individual.
 */
class Admingalleries extends Controller
{
    protected array $middleware = ['AuthMiddleware'];

    public function get()
    {
        $galleries = Model::query(
            "SELECT g.*, e.title AS event_title,
                    (SELECT COUNT(*) FROM gallery_photos gp WHERE gp.gallery_id = g.id AND gp.status = 'aprovada') AS approved_count,
                    (SELECT COUNT(*) FROM gallery_photos gp WHERE gp.gallery_id = g.id AND gp.status = 'pendente') AS pending_count
             FROM galleries g
             LEFT JOIN events e ON e.id = g.event_id
             ORDER BY g.id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);

        return $this->json(['galleries' => $galleries]);
    }

    public function post()
    {
        $title = trim((string) $this->request->input('title'));
        $description = trim((string) $this->request->input('description', ''));
        $eventIdRaw = $this->request->input('event_id');
        $eventId = ($eventIdRaw !== null && $eventIdRaw !== '' && (int) $eventIdRaw > 0) ? (int) $eventIdRaw : null;
        $galleryType = $eventId !== null ? 'evento' : 'independente';

        if ($title === '')
        {
            return $this->error('Informe o titulo da galeria.', 400);
        }

        Model::query(
            "INSERT INTO galleries (title, event_id, gallery_type, description) VALUES (?, ?, ?, ?)",
            [$title, $eventId, $galleryType, $description !== '' ? $description : null]
        );

        $galleryId = (int) Model::getPdo()->lastInsertId();
        AuditService::log((int) $this->request->user['id'], $this->request->user['name'], "Galeria criada: {$title}", 'gallery', $galleryId);

        return $this->json(['message' => 'Galeria criada com sucesso.', 'id' => $galleryId], 201);
    }

    public function delete($id = null)
    {
        $galleryId = (int) $id;
        $existing = Model::query("SELECT id, title FROM galleries WHERE id = ? LIMIT 1", [$galleryId])->fetch(PDO::FETCH_ASSOC);
        if (!$existing)
        {
            return $this->error('Galeria nao encontrada.', 404);
        }

        Model::query("DELETE FROM galleries WHERE id = ?", [$galleryId]);
        AuditService::log((int) $this->request->user['id'], $this->request->user['name'], "Galeria excluida: {$existing['title']}", 'gallery', $galleryId);

        return $this->json(['message' => 'Galeria removida com sucesso.']);
    }

    public function get_photos()
    {
        $status = trim((string) $this->request->get('status', 'pendente'));
        $galleryId = (int) $this->request->get('gallery_id', 0);

        $where = ['1=1'];
        $params = [];

        if (in_array($status, ['pendente', 'aprovada', 'rejeitada'], true))
        {
            $where[] = 'gp.status = ?';
            $params[] = $status;
        }

        if ($galleryId > 0)
        {
            $where[] = 'gp.gallery_id = ?';
            $params[] = $galleryId;
        }

        $photos = Model::query(
            "SELECT gp.*, g.title AS gallery_title, g.gallery_type
             FROM gallery_photos gp
             INNER JOIN galleries g ON g.id = gp.gallery_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY gp.id DESC",
            $params
        )->fetchAll(PDO::FETCH_ASSOC);

        return $this->json(['photos' => $photos]);
    }

    /**
     * Upload direto de fotos pelo moderador (ja entram aprovadas).
     */
    public function post_photos()
    {
        $galleryId = (int) ($_POST['gallery_id'] ?? 0);
        $caption = trim((string) ($_POST['caption'] ?? ''));

        $gallery = Model::query("SELECT id, title FROM galleries WHERE id = ? LIMIT 1", [$galleryId])->fetch(PDO::FETCH_ASSOC);
        if (!$gallery)
        {
            return $this->error('Galeria nao encontrada.', 404);
        }

        $files = isset($_FILES['photos']) ? UploadService::normalizeMultipleFiles($_FILES['photos']) : [];
        if (empty($files))
        {
            return $this->error('Selecione ao menos uma imagem.', 400);
        }

        $count = 0;
        foreach ($files as $file)
        {
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE)
            {
                continue;
            }

            try
            {
                $imageUrl = UploadService::storeImage($file, 'galleries');
                Model::query(
                    "INSERT INTO gallery_photos (gallery_id, image_url, caption, sender_name, status, moderated_by)
                     VALUES (?, ?, ?, ?, 'aprovada', ?)",
                    [$galleryId, $imageUrl, $caption !== '' ? $caption : null, $this->request->user['name'], (int) $this->request->user['id']]
                );
                $count++;
            }
            catch (Exception $e)
            {
                return $this->error($e->getMessage(), 400);
            }
        }

        AuditService::log((int) $this->request->user['id'], $this->request->user['name'], "{$count} foto(s) publicadas na galeria {$gallery['title']}", 'gallery', $galleryId);
        return $this->json(['message' => "{$count} foto(s) adicionada(s) e aprovada(s).", 'count' => $count], 201);
    }

    public function post_approvebatch()
    {
        $ids = $this->request->input('photo_ids', []);
        if (!is_array($ids) || empty($ids))
        {
            return $this->error('Selecione ao menos uma foto para aprovar.', 400);
        }

        $cleanIds = array_values(array_filter(array_map('intval', $ids), static fn($id) => $id > 0));
        if (empty($cleanIds))
        {
            return $this->error('IDs de fotos invalidos.', 400);
        }

        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $params = array_merge([(int) $this->request->user['id']], $cleanIds);

        Model::query(
            "UPDATE gallery_photos SET status = 'aprovada', moderated_by = ? WHERE id IN ({$placeholders})",
            $params
        );

        AuditService::log(
            (int) $this->request->user['id'],
            $this->request->user['name'],
            count($cleanIds) . ' foto(s) aprovada(s) em lote',
            'gallery_photo',
            null,
            ['photo_ids' => $cleanIds]
        );

        return $this->json(['message' => count($cleanIds) . ' foto(s) aprovada(s) com sucesso.']);
    }

    public function post_rejectphoto($id = null)
    {
        $photoId = (int) $id;
        $existing = Model::query("SELECT id FROM gallery_photos WHERE id = ? LIMIT 1", [$photoId])->fetch(PDO::FETCH_ASSOC);
        if (!$existing)
        {
            return $this->error('Foto nao encontrada.', 404);
        }

        Model::query(
            "UPDATE gallery_photos SET status = 'rejeitada', moderated_by = ? WHERE id = ?",
            [(int) $this->request->user['id'], $photoId]
        );

        AuditService::log((int) $this->request->user['id'], $this->request->user['name'], "Foto #{$photoId} rejeitada", 'gallery_photo', $photoId);
        return $this->json(['message' => 'Foto rejeitada com sucesso.']);
    }
}
