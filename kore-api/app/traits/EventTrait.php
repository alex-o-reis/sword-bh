<?php

/**
 * Auto-generated Trait for table `events` by Kore ModelGenerator.
 * DO NOT EDIT MANUALLY.
 */
trait EventTrait
{
    public $ID;
    public $TITLE;
    public $SLUG;
    public $EVENT_DATE;
    public $START_TIME = '14:00';
    public $END_TIME = '18:00';
    public $MASTER_ARRIVAL_TIME = '13:30';
    public $VENUE_NAME;
    public $VENUE_ADDRESS;
    public $VENUE_CEP;
    public $CITY_STATE = 'Belo Horizonte - MG';
    public $IS_FREE = 1;
    public $DESCRIPTION;
    public $RULES_TEXT;
    public $FLYER_URL;
    public $MAX_TABLE_SEATS = 6;
    public $MAX_PLAYER_SLOTS = 5;
    public $MASTERS_DEADLINE_AT;
    public $PLAYERS_OPEN_AT;
    public $PLAYERS_DEADLINE_AT;
    public $STATUS = 'rascunho';
    public $STAGE = 'rascunho';
    public $CREATED_AT;
    public $UPDATED_AT;
}
