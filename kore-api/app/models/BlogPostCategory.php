<?php

require_once __DIR__ . '/../../kore/Model.php';
require_once __DIR__ . '/../traits/BlogPostCategoryTrait.php';

class BlogPostCategory extends Model
{
    use BlogPostCategoryTrait;

    protected static $table = 'blog_post_categories';
    protected static $primary_key = 'category_id';
}
