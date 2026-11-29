<?php

/**
 * Servico de upload seguro para imagens (flyers, mesas, blog e galerias).
 */
class UploadService
{
    private const MAX_FILE_SIZE = 5242880; // 5 MB

    private const ALLOWED_MIME_MAP = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Valida tipo MIME real e armazena uma unica imagem em kore-api/uploads/{subdir}/.
     *
     * @throws Exception Quando o arquivo for invalido ou exceder o limite.
     */
    public static function storeImage(array $file, string $subdir = 'general'): string
    {
        if (!isset($file['error']) || is_array($file['error']))
        {
            throw new Exception('Parametro de arquivo invalido.');
        }

        if ($file['error'] !== UPLOAD_ERR_OK)
        {
            throw new Exception('Falha no envio do arquivo (codigo ' . $file['error'] . ').');
        }

        if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name']))
        {
            throw new Exception('Arquivo temporario invalido.');
        }

        if (($file['size'] ?? 0) <= 0 || ($file['size'] ?? 0) > self::MAX_FILE_SIZE)
        {
            throw new Exception('A imagem deve ter no maximo 5 MB.');
        }

        // Verifica o MIME real do arquivo em vez de confiar na extensao enviada pelo navegador
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
        if ($finfo)
        {
            finfo_close($finfo);
        }

        if (!isset(self::ALLOWED_MIME_MAP[$mimeType]))
        {
            throw new Exception('Formato nao permitido. Envie apenas imagens JPG, PNG ou WEBP.');
        }

        $safeSubdir = preg_replace('/[^a-z0-9_-]/i', '', strtolower($subdir)) ?: 'general';
        $baseDir = realpath(__DIR__ . '/../../') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $safeSubdir;

        if (!is_dir($baseDir) && !mkdir($baseDir, 0775, true))
        {
            throw new Exception('Nao foi possivel criar o diretorio de uploads.');
        }

        $ext = self::ALLOWED_MIME_MAP[$mimeType];
        $filename = date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $targetPath = $baseDir . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($file['tmp_name'], $targetPath))
        {
            throw new Exception('Nao foi possivel salvar a imagem enviada.');
        }

        return 'uploads/' . $safeSubdir . '/' . $filename;
    }

    /**
     * Reorganiza o array $_FILES de upload multiplo em uma lista normalizada de arquivos.
     */
    public static function normalizeMultipleFiles(array $filesInput): array
    {
        if (!isset($filesInput['name']))
        {
            return [];
        }

        if (!is_array($filesInput['name']))
        {
            return [$filesInput];
        }

        $normalized = [];
        $count = count($filesInput['name']);

        for ($i = 0; $i < $count; $i++)
        {
            $normalized[] = [
                'name' => $filesInput['name'][$i] ?? '',
                'type' => $filesInput['type'][$i] ?? '',
                'tmp_name' => $filesInput['tmp_name'][$i] ?? '',
                'error' => $filesInput['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                'size' => $filesInput['size'][$i] ?? 0,
            ];
        }

        return $normalized;
    }
}
