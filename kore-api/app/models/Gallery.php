<?php

require_once __DIR__ . '/../../kore/Model.php';
require_once __DIR__ . '/../traits/GalleryTrait.php';

class Gallery extends Model
{
    use GalleryTrait;

    protected static $table = 'galleries';
    protected static $primary_key = 'id';
}
