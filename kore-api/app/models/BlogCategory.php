<?php

require_once __DIR__ . '/../../kore/Model.php';
require_once __DIR__ . '/../traits/BlogCategoryTrait.php';

class BlogCategory extends Model
{
    use BlogCategoryTrait;

    protected static $table = 'blog_categories';
    protected static $primary_key = 'id';
}
