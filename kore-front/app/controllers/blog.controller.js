/**
 * BlogController & NewsDetailController — Controlam o blog e a contagem de visualizacoes.
 */
class BlogController extends Controller
{
    execute()
    {
        let view = new BlogView();
        let state = {
            category: 'Todas',
            allPosts: [],
            categories: []
        };

        let renderFiltered = function()
        {
            let filtered = state.category === 'Todas'
                ? state.allPosts
                : state.allPosts.filter(function(p)
                {
                    return (p.categories || []).some(function(c)
                    {
                        return c.slug === state.category || c.name === state.category;
                    });
                });

            let recent = state.allPosts.slice(0, 4);
            let top = [...state.allPosts].sort(function(a, b)
            {
                return Number(b.views_count || 0) - Number(a.views_count || 0);
            }).slice(0, 4);

            view.renderList(filtered, state.categories, state.category, recent, top);
        };

        view.renderLoading();
        jQuery.when(SwordApi.get('blog'), SwordApi.get('blog/categories'))
            .done(function(postsRes, catsRes)
            {
                state.allPosts = (postsRes[0] && postsRes[0].posts) ? postsRes[0].posts : [];
                state.categories = (catsRes[0] && catsRes[0].categories) ? catsRes[0].categories : [];
                renderFiltered();

                jQuery('.conteudo-interno').off('click.blog').on('click.blog', '.js-blog-cat', function()
                {
                    state.category = String(jQuery(this).data('category') || 'Todas');
                    renderFiltered();
                });
            })
            .fail(function(xhr)
            {
                view.renderNotFound(SwordApi.extractError(xhr, 'Falha ao carregar publicações.'));
            });
    }
}

class NewsDetailController extends Controller
{
    execute()
    {
        let view = new BlogView();
        let postId = this.params.id;
        view.renderLoading();

        jQuery.when(SwordApi.get('blog/' + postId), SwordApi.get('blog'))
            .done(function(detailRes, listRes)
            {
                let post = detailRes[0] ? detailRes[0].post : null;
                if (!post)
                {
                    view.renderNotFound();
                    return;
                }
                let allPosts = (listRes[0] && listRes[0].posts) ? listRes[0].posts : [];
                let recent = allPosts.slice(0, 4);
                let top = [...allPosts].sort(function(a, b)
                {
                    return Number(b.views_count || 0) - Number(a.views_count || 0);
                }).slice(0, 4);

                view.renderDetail(post, recent, top);
            })
            .fail(function(xhr)
            {
                view.renderNotFound(SwordApi.extractError(xhr, 'Publicação não encontrada.'));
            });
    }
}
