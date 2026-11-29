/**
 * HomeController — Carrega eventos publicados e ultimas noticias para a Home.
 */
class HomeController extends Controller
{
    execute()
    {
        let view = new HomeView();
        view.renderLoading();

        jQuery.when(SwordApi.get('events'), SwordApi.get('blog'))
            .done(function(evRes, blogRes)
            {
                let events = (evRes[0] && evRes[0].events) ? evRes[0].events : [];
                let posts = (blogRes[0] && blogRes[0].posts) ? blogRes[0].posts : [];
                view.render(events, posts);
            })
            .fail(function(xhr)
            {
                view.renderError(SwordApi.extractError(xhr, 'Não foi possível conectar à API da SWORD-BH.'));
            });
    }
}
