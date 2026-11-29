<?php

/**
 * Servico centralizado de auditoria administrativa e operacional.
 */
class AuditService
{
    /**
     * Registra uma acao na tabela audit_logs sem interromper o fluxo principal em caso de falha secundaria.
     */
    public static function log(
        ?int $userId,
        string $actorName,
        string $action,
        string $entityType,
        ?int $entityId = null,
        array $details = []
    ): void
    {
        try
        {
            $detailsJson = !empty($details)
                ? json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                : null;

            Model::query(
                "INSERT INTO audit_logs (user_id, actor_name, action, entity_type, entity_id, details_json)
                 VALUES (?, ?, ?, ?, ?, ?)",
                [$userId, $actorName, $action, $entityType, $entityId, $detailsJson]
            );
        }
        catch (Exception $e)
        {
            // Log de auditoria nunca deve quebrar a operacao principal
        }
    }
}
