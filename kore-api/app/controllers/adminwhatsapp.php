<?php

require_once __DIR__ . '/../../kore/Controller.php';
require_once __DIR__ . '/../../kore/Model.php';

/**
 * Controller administrativo para monitorar conexao KZAP, QR Code e fila de notificacoes WhatsApp.
 */
class Adminwhatsapp extends Controller
{
    protected array $middleware = ['AuthMiddleware'];

    public function get_status()
    {
        return $this->json(KZapService::getInstanceStatus());
    }

    public function get_qr()
    {
        return $this->json(KZapService::getQrData());
    }

    public function get_logs()
    {
        $eventId = (int) $this->request->get('event_id', 0);
        $where = $eventId > 0 ? "WHERE event_id = ?" : "";
        $params = $eventId > 0 ? [$eventId] : [];

        $logs = Model::query(
            "SELECT * FROM whatsapp_notifications {$where} ORDER BY id DESC LIMIT 120",
            $params
        )->fetchAll(PDO::FETCH_ASSOC);

        return $this->json([
            'enabled' => KZapService::isEnabled(),
            'logs' => $logs,
        ]);
    }

    public function post_resend($id = null)
    {
        try
        {
            $result = KZapService::resend((int) $id);
            return $this->json($result);
        }
        catch (Exception $e)
        {
            return $this->error($e->getMessage(), 400);
        }
    }

    public function post_test()
    {
        $phone = trim((string) $this->request->input('phone'));
        $message = trim((string) $this->request->input('message', 'Teste de integracao SWORD-BH + KZAP realizado com sucesso!'));

        if (!SwordHelper::isValidWhatsapp($phone))
        {
            return $this->error('Informe um numero de WhatsApp valido com DDD.', 400);
        }

        $res = KZapService::dispatchText(null, 'test', $this->request->user['name'], $phone, $message, 'admin_test');
        AuditService::log((int) $this->request->user['id'], $this->request->user['name'], 'Disparo de teste WhatsApp/KZAP', 'whatsapp', null, ['status' => $res['status']]);

        return $this->json($res);
    }
}
