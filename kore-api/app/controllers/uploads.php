<?php

require_once __DIR__ . '/../../kore/Controller.php';

/**
 * Controller para upload publico de imagem ilustrativa de mesa de RPG.
 */
class Uploads extends Controller
{
    /**
     * Recebe uma imagem via multipart/form-data (campo 'image') e retorna sua URL relativa na API.
     */
    public function post_public()
    {
        if (!isset($_FILES['image']))
        {
            return $this->error('Nenhuma imagem enviada no campo image.', 400);
        }

        try
        {
            $path = UploadService::storeImage($_FILES['image'], 'tables');
            return $this->json([
                'message' => 'Imagem enviada com sucesso.',
                'image_url' => $path,
            ], 201);
        }
        catch (Exception $e)
        {
            return $this->error($e->getMessage(), 400);
        }
    }
}
