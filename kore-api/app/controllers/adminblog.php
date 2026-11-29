<?php

require_once __DIR__ . '/../../kore/Controller.php';
require_once __DIR__ . '/../../kore/Model.php';

/**
 * Controller administrativo para publicacoes do blog e gestao de categorias.
 */
class Adminblog extends Controller
{
    protected array $middleware = ['AuthMiddleware'];

    public function get(...$args)
    {
        if (!empty($args[0]))
        {
            $post = Model::query("SELECT * FROM blog_posts WHERE id = ? LIMIT 1", [(int) $args[0]])->fetch(PDO::FETCH_ASSOC);
            if (!$post)
            {
                return $this->error('Publicacao nao encontrada.', 404);
            }
            $post['category_ids'] = $this->getPostCategoryIds((int) $post['id']);
            return $this->json(['post' => $post]);
        }

        $posts = Model::query(
            "SELECT bp.*, u.name AS author_name
             FROM blog_posts bp
             LEFT JOIN users u ON u.id = bp.author_id
             ORDER BY bp.id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);

        foreach ($posts as &$post)
        {
            $cats = Model::query(
                "SELECT bc.id, bc.name
                 FROM blog_post_categories bpc
                 INNER JOIN blog_categories bc ON bc.id = bpc.category_id
                 WHERE bpc.post_id = ?
                 ORDER BY bc.name ASC",
                [$post['id']]
            )->fetchAll(PDO::FETCH_ASSOC);
            $post['categories'] = $cats;
            $post['category_ids'] = array_map(static fn($c) => (int) $c['id'], $cats);
        }

        $categories = Model::query(
            "SELECT bc.*, (SELECT COUNT(*) FROM blog_post_categories bpc WHERE bpc.category_id = bc.id) AS posts_count
             FROM blog_categories bc
             ORDER BY bc.name ASC"
        )->fetchAll(PDO::FETCH_ASSOC);

        return $this->json(['posts' => $posts, 'categories' => $categories]);
    }

    public function post()
    {
        $title = trim((string) $this->request->input('title'));
        $content = trim((string) $this->request->input('content'));
        $summary = trim((string) $this->request->input('summary', ''));
        $coverUrl = trim((string) $this->request->input('cover_image_url', ''));
        $status = (string) $this->request->input('status', 'publicado') === 'rascunho' ? 'rascunho' : 'publicado';
        $categoryIds = $this->request->input('category_ids', []);

        if ($title === '' || $content === '')
        {
            return $this->error('Titulo e conteudo sao obrigatorios.', 400);
        }

        $slug = $this->uniquePostSlug($title);
        $publishedAt = $status === 'publicado' ? SwordHelper::now() : null;

        Model::query(
            "INSERT INTO blog_posts (title, slug, summary, content, cover_image_url, status, author_id, published_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $title,
                $slug,
                $summary !== '' ? $summary : mb_substr(strip_tags($content), 0, 180),
                $content,
                $coverUrl !== '' ? $coverUrl : null,
                $status,
                (int) $this->request->user['id'],
                $publishedAt,
            ]
        );

        $postId = (int) Model::getPdo()->lastInsertId();
        $this->syncPostCategories($postId, is_array($categoryIds) ? $categoryIds : []);

        AuditService::log((int) $this->request->user['id'], $this->request->user['name'], "Noticia criada: {$title}", 'blog_post', $postId);

        return $this->json(['message' => 'Publicacao salva com sucesso.', 'id' => $postId], 201);
    }

    public function put($id = null)
    {
        $postId = (int) $id;
        $existing = Model::query("SELECT * FROM blog_posts WHERE id = ? LIMIT 1", [$postId])->fetch(PDO::FETCH_ASSOC);
        if (!$existing)
        {
            return $this->error('Publicacao nao encontrada.', 404);
        }

        $title = trim((string) $this->request->input('title', $existing['title']));
        $content = trim((string) $this->request->input('content', $existing['content']));
        $summary = trim((string) $this->request->input('summary', (string) $existing['summary']));
        $coverUrl = trim((string) $this->request->input('cover_image_url', (string) $existing['cover_image_url']));
        $status = (string) $this->request->input('status', $existing['status']);
        $status = in_array($status, ['rascunho', 'publicado'], true) ? $status : $existing['status'];
        $categoryIds = $this->request->input('category_ids', null);

        if ($title === '' || $content === '')
        {
            return $this->error('Titulo e conteudo sao obrigatorios.', 400);
        }

        $publishedAt = $existing['published_at'] ?: ($status === 'publicado' ? SwordHelper::now() : null);

        Model::query(
            "UPDATE blog_posts SET title = ?, summary = ?, content = ?, cover_image_url = ?, status = ?, published_at = ? WHERE id = ?",
            [$title, $summary, $content, $coverUrl !== '' ? $coverUrl : null, $status, $publishedAt, $postId]
        );

        if (is_array($categoryIds))
        {
            $this->syncPostCategories($postId, $categoryIds);
        }

        AuditService::log((int) $this->request->user['id'], $this->request->user['name'], "Noticia editada: {$title}", 'blog_post', $postId);
        return $this->json(['message' => 'Publicacao atualizada com sucesso.']);
    }

    public function delete($id = null)
    {
        $postId = (int) $id;
        $existing = Model::query("SELECT id, title FROM blog_posts WHERE id = ? LIMIT 1", [$postId])->fetch(PDO::FETCH_ASSOC);
        if (!$existing)
        {
            return $this->error('Publicacao nao encontrada.', 404);
        }

        Model::query("DELETE FROM blog_posts WHERE id = ?", [$postId]);
        AuditService::log((int) $this->request->user['id'], $this->request->user['name'], "Noticia removida: {$existing['title']}", 'blog_post', $postId);

        return $this->json(['message' => 'Publicacao removida com sucesso.']);
    }

    public function get_categories()
    {
        $categories = Model::query(
            "SELECT bc.*, (SELECT COUNT(*) FROM blog_post_categories bpc WHERE bpc.category_id = bc.id) AS posts_count
             FROM blog_categories bc
             ORDER BY bc.name ASC"
        )->fetchAll(PDO::FETCH_ASSOC);

        return $this->json(['categories' => $categories]);
    }

    public function post_categories()
    {
        $name = trim((string) $this->request->input('name'));
        if ($name === '')
        {
            return $this->error('Informe o nome da categoria.', 400);
        }

        $slug = SwordHelper::slugify($name);
        $dup = Model::query("SELECT id FROM blog_categories WHERE slug = ? OR name = ? LIMIT 1", [$slug, $name])->fetch(PDO::FETCH_ASSOC);
        if ($dup)
        {
            return $this->error('Ja existe uma categoria com esse nome.', 409);
        }

        Model::query("INSERT INTO blog_categories (name, slug) VALUES (?, ?)", [$name, $slug]);
        $catId = (int) Model::getPdo()->lastInsertId();

        AuditService::log((int) $this->request->user['id'], $this->request->user['name'], "Categoria criada: {$name}", 'blog_category', $catId);
        return $this->json(['message' => 'Categoria criada com sucesso.', 'id' => $catId], 201);
    }

    public function put_categories($id = null)
    {
        $catId = (int) $id;
        $name = trim((string) $this->request->input('name'));
        if ($catId <= 0 || $name === '')
        {
            return $this->error('Categoria e nome sao obrigatorios.', 400);
        }

        $existing = Model::query("SELECT * FROM blog_categories WHERE id = ? LIMIT 1", [$catId])->fetch(PDO::FETCH_ASSOC);
        if (!$existing)
        {
            return $this->error('Categoria nao encontrada.', 404);
        }

        $slug = SwordHelper::slugify($name);
        Model::query("UPDATE blog_categories SET name = ?, slug = ? WHERE id = ?", [$name, $slug, $catId]);

        AuditService::log((int) $this->request->user['id'], $this->request->user['name'], "Categoria editada: {$name}", 'blog_category', $catId);
        return $this->json(['message' => 'Categoria atualizada com sucesso.']);
    }

    /**
     * Exclui categoria exigindo categoria substituta se houver posts vinculados e impedindo remover a ultima.
     */
    public function post_deletecategory($id = null)
    {
        $catId = (int) $id;
        $replacementId = (int) $this->request->input('replacement_category_id', 0);

        $existing = Model::query("SELECT * FROM blog_categories WHERE id = ? LIMIT 1", [$catId])->fetch(PDO::FETCH_ASSOC);
        if (!$existing)
        {
            return $this->error('Categoria nao encontrada.', 404);
        }

        $totalCategories = (int) Model::query("SELECT COUNT(*) FROM blog_categories")->fetchColumn();
        if ($totalCategories <= 1)
        {
            return $this->error('E necessario manter pelo menos uma categoria cadastrada.', 400);
        }

        $linkedPosts = (int) Model::query("SELECT COUNT(*) FROM blog_post_categories WHERE category_id = ?", [$catId])->fetchColumn();
        if ($linkedPosts > 0)
        {
            if ($replacementId <= 0 || $replacementId === $catId)
            {
                return $this->error('Selecione uma categoria substituta para reclassificar as publicacoes vinculadas.', 400);
            }

            $replacement = Model::query("SELECT id FROM blog_categories WHERE id = ? LIMIT 1", [$replacementId])->fetch(PDO::FETCH_ASSOC);
            if (!$replacement)
            {
                return $this->error('Categoria substituta invalida.', 404);
            }

            // Reclassifica os posts preservando unicidade de chave composta (post_id, category_id)
            $postIds = Model::query("SELECT post_id FROM blog_post_categories WHERE category_id = ?", [$catId])->fetchAll(PDO::FETCH_COLUMN);
            foreach ($postIds as $pid)
            {
                Model::query(
                    "INSERT IGNORE INTO blog_post_categories (post_id, category_id) VALUES (?, ?)",
                    [$pid, $replacementId]
                );
            }
            Model::query("DELETE FROM blog_post_categories WHERE category_id = ?", [$catId]);
        }

        Model::query("DELETE FROM blog_categories WHERE id = ?", [$catId]);
        AuditService::log((int) $this->request->user['id'], $this->request->user['name'], "Categoria excluida: {$existing['name']}", 'blog_category', $catId);

        return $this->json(['message' => 'Categoria excluida com sucesso.']);
    }

    private function getPostCategoryIds(int $postId): array
    {
        return array_map(
            'intval',
            Model::query("SELECT category_id FROM blog_post_categories WHERE post_id = ?", [$postId])->fetchAll(PDO::FETCH_COLUMN)
        );
    }

    private function syncPostCategories(int $postId, array $categoryIds): void
    {
        Model::query("DELETE FROM blog_post_categories WHERE post_id = ?", [$postId]);
        foreach (array_unique(array_map('intval', $categoryIds)) as $catId)
        {
            if ($catId > 0)
            {
                Model::query("INSERT IGNORE INTO blog_post_categories (post_id, category_id) VALUES (?, ?)", [$postId, $catId]);
            }
        }
    }

    private function uniquePostSlug(string $title): string
    {
        $base = SwordHelper::slugify($title);
        $slug = $base;
        $exists = Model::query("SELECT id FROM blog_posts WHERE slug = ? LIMIT 1", [$slug])->fetch(PDO::FETCH_ASSOC);
        if ($exists)
        {
            $slug = $base . '-' . substr(bin2hex(random_bytes(3)), 0, 5);
        }
        return $slug;
    }
}
