<?php

require_once __DIR__ . '/../../kore/Model.php';
require_once __DIR__ . '/../traits/GalleryPhotoTrait.php';

class GalleryPhoto extends Model
{
    use GalleryPhotoTrait;

    protected static $table = 'gallery_photos';
    protected static $primary_key = 'id';
}
