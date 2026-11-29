<?php

require_once __DIR__ . '/../../kore/Model.php';
require_once __DIR__ . '/../traits/BlogPostTrait.php';

class BlogPost extends Model
{
    use BlogPostTrait;

    protected static $table = 'blog_posts';
    protected static $primary_key = 'id';
}
