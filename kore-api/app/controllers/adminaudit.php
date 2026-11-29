<?php

require_once __DIR__ . '/../../kore/Controller.php';
require_once __DIR__ . '/../../kore/Model.php';

/**
 * Controller administrativo de leitura da trilha de auditoria.
 */
class Adminaudit extends Controller
{
    protected array $middleware = ['AuthMiddleware'];

    public function get()
    {
        $limit = min(200, max(10, (int) $this->request->get('limit', 100)));
        $logs = Model::query(
            "SELECT id, user_id, actor_name, action, entity_type, entity_id, details_json, created_at
             FROM audit_logs
             ORDER BY id DESC
             LIMIT {$limit}"
        )->fetchAll(PDO::FETCH_ASSOC);

        return $this->json(['logs' => $logs]);
    }
}
