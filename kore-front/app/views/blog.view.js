/**
 * BlogView — Renderiza a listagem de noticias por categoria e a leitura de materia completa.
 */
class BlogView extends View
{
    renderLoading()
    {
        jQuery('.conteudo-interno').html(UI.getRenderer().loadingState('Carregando crônicas da guilda...'));
    }

    renderList(posts, categories, activeCategory, recentPosts, topPosts)
    {
        jQuery('.conteudo-interno').html(
            UI.getRenderer().blogPage(posts, categories, activeCategory, recentPosts, topPosts)
        );
    }

    renderDetail(post, recentPosts, topPosts)
    {
        jQuery('.conteudo-interno').html(
            UI.getRenderer().newsDetailPage(post, recentPosts, topPosts)
        );
    }

    renderNotFound(message)
    {
        jQuery('.conteudo-interno').html(
            UI.getRenderer().pageHeading('Crônicas da guilda', 'Publicação não encontrada')
            + UI.div('container pb-5',
                UI.getRenderer().emptyState(message || 'Não foi possível localizar esta notícia.')
                + UI.div('mt-3', UI.a('← Voltar para notícias', '#/blog', '', 'outline-btn d-inline-block'))
            )
        );
    }
}
