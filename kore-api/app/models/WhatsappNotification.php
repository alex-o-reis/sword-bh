<?php

require_once __DIR__ . '/../../kore/Model.php';
require_once __DIR__ . '/../traits/WhatsappNotificationTrait.php';

class WhatsappNotification extends Model
{
    use WhatsappNotificationTrait;

    protected static $table = 'whatsapp_notifications';
    protected static $primary_key = 'id';
}
