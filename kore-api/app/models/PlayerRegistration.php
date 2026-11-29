<?php

require_once __DIR__ . '/../../kore/Model.php';
require_once __DIR__ . '/../traits/PlayerRegistrationTrait.php';

class PlayerRegistration extends Model
{
    use PlayerRegistrationTrait;

    protected static $table = 'player_registrations';
    protected static $primary_key = 'id';
}
