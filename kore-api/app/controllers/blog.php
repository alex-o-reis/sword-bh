<?php

require_once __DIR__ . '/../../kore/Controller.php';
require_once __DIR__ . '/../../kore/Model.php';

/**
 * Controller publico do blog (cronicas, artigos e categorias).
 */
class Blog extends Controller
{
    /**
     * Lista noticias publicadas ou retorna o detalhe de uma noticia (GET /blog ou GET /blog/{id}).
     */
    public function get(...$args)
    {
        if (!empty($args[0]))
        {
            return $this->getPostDetail($args[0]);
        }

        $categoryFilter = trim((string) $this->request->get('category', ''));

        $params = [];
        $where = "WHERE bp.status = 'publicado'";
        $join = "";

        if ($categoryFilter !== '' && strtolower($categoryFilter) !== 'todas')
        {
            $join = " INNER JOIN blog_post_categories bpc ON bpc.post_id = bp.id
                      INNER JOIN blog_categories bc_filter ON bc_filter.id = bpc.category_id";
            $where .= " AND (bc_filter.slug = ? OR bc_filter.name = ?)";
            $params[] = $categoryFilter;
            $params[] = $categoryFilter;
        }

        $sql = "SELECT DISTINCT bp.id, bp.title, bp.slug, bp.summary, bp.content, bp.cover_image_url,
                       bp.views_count, bp.published_at, bp.created_at,
                       u.name AS author_name
                FROM blog_posts bp
                LEFT JOIN users u ON u.id = bp.author_id
                {$join}
                {$where}
                ORDER BY COALESCE(bp.published_at, bp.created_at) DESC, bp.id DESC";

        $posts = Model::query($sql, $params)->fetchAll(PDO::FETCH_ASSOC);
        $posts = $this->attachCategories($posts);

        return $this->json(['posts' => $posts]);
    }

    /**
     * Lista todas as categorias de noticias disponiveis.
     */
    public function get_categories()
    {
        $categories = Model::query("SELECT id, name, slug FROM blog_categories ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
        return $this->json(['categories' => $categories]);
    }

    /**
     * Retorna uma noticia publicada por id ou slug e incrementa views_count.
     */
    private function getPostDetail($idOrSlug)
    {
        $param = trim((string) $idOrSlug);
        $field = ctype_digit($param) ? 'bp.id' : 'bp.slug';

        $stmt = Model::query(
            "SELECT bp.id, bp.title, bp.slug, bp.summary, bp.content, bp.cover_image_url,
                    bp.views_count, bp.published_at, bp.created_at,
                    u.name AS author_name
             FROM blog_posts bp
             LEFT JOIN users u ON u.id = bp.author_id
             WHERE {$field} = ? AND bp.status = 'publicado'
             LIMIT 1",
            [$param]
        );
        $post = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$post)
        {
            return $this->error('Publicacao nao encontrada.', 404);
        }

        Model::query("UPDATE blog_posts SET views_count = views_count + 1 WHERE id = ?", [$post['id']]);
        $post['views_count'] = (int) $post['views_count'] + 1;

        $postsWithCats = $this->attachCategories([$post]);
        return $this->json(['post' => $postsWithCats[0]]);
    }

    /**
     * Anexa a lista de categorias associadas a cada publicacao.
     */
    private function attachCategories(array $posts): array
    {
        if (empty($posts))
        {
            return $posts;
        }

        $ids = array_map(static fn($p) => (int) $p['id'], $posts);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $rows = Model::query(
            "SELECT bpc.post_id, bc.id, bc.name, bc.slug
             FROM blog_post_categories bpc
             INNER JOIN blog_categories bc ON bc.id = bpc.category_id
             WHERE bpc.post_id IN ({$placeholders})
             ORDER BY bc.name ASC",
            $ids
        )->fetchAll(PDO::FETCH_ASSOC);

        $map = [];
        foreach ($rows as $row)
        {
            $map[(int) $row['post_id']][] = [
                'id' => (int) $row['id'],
                'name' => $row['name'],
                'slug' => $row['slug'],
            ];
        }

        foreach ($posts as &$post)
        {
            $post['categories'] = $map[(int) $post['id']] ?? [];
        }

        return $posts;
    }
}
