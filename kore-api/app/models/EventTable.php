<?php

require_once __DIR__ . '/../../kore/Model.php';
require_once __DIR__ . '/../traits/EventTableTrait.php';

class EventTable extends Model
{
    use EventTableTrait;

    protected static $table = 'event_tables';
    protected static $primary_key = 'id';
}
