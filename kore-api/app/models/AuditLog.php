<?php

require_once __DIR__ . '/../../kore/Model.php';
require_once __DIR__ . '/../traits/AuditLogTrait.php';

class AuditLog extends Model
{
    use AuditLogTrait;

    protected static $table = 'audit_logs';
    protected static $primary_key = 'id';
}
