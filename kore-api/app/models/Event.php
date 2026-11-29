<?php

require_once __DIR__ . '/../../kore/Model.php';
require_once __DIR__ . '/../traits/EventTrait.php';

class Event extends Model
{
    use EventTrait;

    protected static $table = 'events';
    protected static $primary_key = 'id';
}
