<?php

require_once __DIR__ . '/../../kore/Controller.php';
require_once __DIR__ . '/../../kore/Model.php';

/**
 * Controller publico de galerias de fotos e envio comunitario para moderacao.
 * Nunca expoe sender_name ou sender_whatsapp nas consultas publicas.
 */
class Galleries extends Controller
{
    /**
     * Lista galerias ou retorna uma galeria especifica com suas fotos aprovadas.
     */
    public function get(...$args)
    {
        if (!empty($args[0]))
        {
            return $this->getGalleryDetail((int) $args[0]);
        }

        $galleries = Model::query(
            "SELECT g.id, g.title, g.event_id, g.gallery_type, g.cover_image_url, g.description, g.created_at,
                    e.title AS event_title, e.event_date,
                    (SELECT COUNT(*) FROM gallery_photos gp WHERE gp.gallery_id = g.id AND gp.status = 'aprovada') AS approved_photos_count,
                    (SELECT gp2.image_url FROM gallery_photos gp2 WHERE gp2.gallery_id = g.id AND gp2.status = 'aprovada' ORDER BY gp2.id DESC LIMIT 1) AS latest_photo_url
             FROM galleries g
             LEFT JOIN events e ON e.id = g.event_id
             ORDER BY g.id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);

        return $this->json(['galleries' => $galleries]);
    }

    /**
     * Recebe upload publico de multiplas fotos vinculadas a um evento para aprovacao posterior da moderacao.
     */
    public function post_upload()
    {
        $senderName = trim((string) ($_POST['sender_name'] ?? ''));
        $senderWhatsapp = trim((string) ($_POST['sender_whatsapp'] ?? ''));
        $eventId = (int) ($_POST['event_id'] ?? 0);
        $caption = trim((string) ($_POST['caption'] ?? ''));

        if ($senderName === '' || $senderWhatsapp === '' || $eventId <= 0)
        {
            return $this->error('Informe nome completo, WhatsApp e o evento correspondente.', 400);
        }

        if (!SwordHelper::isValidWhatsapp($senderWhatsapp))
        {
            return $this->error('Informe um WhatsApp valido com DDD.', 400);
        }

        $event = Model::query(
            "SELECT id, title FROM events WHERE id = ? AND status = 'publicado' LIMIT 1",
            [$eventId]
        )->fetch(PDO::FETCH_ASSOC);

        if (!$event)
        {
            return $this->error('Evento nao encontrado ou indisponivel.', 404);
        }

        $files = isset($_FILES['photos']) ? UploadService::normalizeMultipleFiles($_FILES['photos']) : [];
        if (empty($files))
        {
            return $this->error('Selecione ao menos uma foto para enviar.', 400);
        }

        // Busca ou cria automaticamente a galeria vinculada a este evento
        $gallery = Model::query("SELECT id FROM galleries WHERE event_id = ? LIMIT 1", [$eventId])->fetch(PDO::FETCH_ASSOC);
        if ($gallery)
        {
            $galleryId = (int) $gallery['id'];
        }
        else
        {
            Model::query(
                "INSERT INTO galleries (title, event_id, gallery_type, description) VALUES (?, ?, 'evento', ?)",
                [$event['title'], $eventId, 'Fotos enviadas pela comunidade para o evento ' . $event['title']]
            );
            $galleryId = (int) Model::getPdo()->lastInsertId();
        }

        $savedCount = 0;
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
                    "INSERT INTO gallery_photos (gallery_id, image_url, caption, sender_name, sender_whatsapp, status)
                     VALUES (?, ?, ?, ?, ?, 'pendente')",
                    [$galleryId, $imageUrl, $caption !== '' ? $caption : null, $senderName, $senderWhatsapp]
                );
                $savedCount++;
            }
            catch (Exception $e)
            {
                return $this->error($e->getMessage(), 400);
            }
        }

        if ($savedCount === 0)
        {
            return $this->error('Nenhuma imagem valida foi recebida.', 400);
        }

        AuditService::log(null, $senderName, "Envio publico de {$savedCount} foto(s) para moderacao", 'gallery', $galleryId);

        return $this->json([
            'message' => "{$savedCount} foto(s) recebida(s) para moderacao. Elas aparecerao na galeria apos aprovacao.",
            'gallery_id' => $galleryId,
            'count' => $savedCount,
        ], 201);
    }

    /**
     * Retorna os detalhes de uma galeria e apenas suas fotos aprovadas.
     */
    private function getGalleryDetail(int $galleryId)
    {
        $gallery = Model::query(
            "SELECT g.id, g.title, g.event_id, g.gallery_type, g.cover_image_url, g.description, g.created_at,
                    e.title AS event_title, e.event_date
             FROM galleries g
             LEFT JOIN events e ON e.id = g.event_id
             WHERE g.id = ?
             LIMIT 1",
            [$galleryId]
        )->fetch(PDO::FETCH_ASSOC);

        if (!$gallery)
        {
            return $this->error('Galeria nao encontrada.', 404);
        }

        // Seleciona estritamente campos publicos, protegendo os contatos do remetente
        $photos = Model::query(
            "SELECT id, gallery_id, image_url, caption, created_at
             FROM gallery_photos
             WHERE gallery_id = ? AND status = 'aprovada'
             ORDER BY id DESC",
            [$galleryId]
        )->fetchAll(PDO::FETCH_ASSOC);

        $gallery['photos'] = $photos;
        return $this->json(['gallery' => $gallery]);
    }
}
