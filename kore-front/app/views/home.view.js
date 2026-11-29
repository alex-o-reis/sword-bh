/**
 * HomeView — Renderiza a pagina inicial heroica da SWORD-BH usando o SwordRenderer.
 */
class HomeView extends View
{
    renderLoading()
    {
        jQuery('.conteudo-interno').html(UI.getRenderer().loadingState('Abrindo as portas da taverna...'));
    }

    render(events, posts)
    {
        jQuery('.conteudo-interno').html(UI.getRenderer().homePage(events, posts));
    }

    renderError(message)
    {
        jQuery('.conteudo-interno').html(
            UI.getRenderer().pageHeading('SWORD-BH', 'Erro ao carregar início')
            + UI.div('container pb-5', UI.getRenderer().emptyState(message))
        );
    }
}
