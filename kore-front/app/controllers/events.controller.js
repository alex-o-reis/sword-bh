/**
 * EventsController & EventDetailController — Controlam o calendario e os detalhes do encontro.
 */
class EventsController extends Controller
{
    execute()
    {
        let view = new EventsView();
        view.renderLoading();

        let now = new Date();
        let state = {
            year: now.getFullYear(),
            month: now.getMonth(),
            events: []
        };

        SwordApi.get('events')
            .done(function(res)
            {
                state.events = res.events || [];

                // Se houver proximo evento publicado, posiciona o calendario no mes dele para facilitar descoberta
                if (state.events.length > 0)
                {
                    let nextDate = new Date(String(state.events[0].event_date).slice(0, 10) + 'T12:00:00');
                    if (!isNaN(nextDate.getTime()))
                    {
                        state.year = nextDate.getFullYear();
                        state.month = nextDate.getMonth();
                    }
                }

                view.renderCalendarPage(state.year, state.month, state.events);

                jQuery('.conteudo-interno').off('click.cal').on('click.cal', '.js-cal-month', function()
                {
                    let dir = Number(jQuery(this).data('dir') || 0);
                    state.month += dir;
                    if (state.month < 0)
                    {
                        state.month = 11;
                        state.year -= 1;
                    }
                    else if (state.month > 11)
                    {
                        state.month = 0;
                        state.year += 1;
                    }
                    view.renderCalendarPage(state.year, state.month, state.events);
                });
            })
            .fail(function(xhr)
            {
                view.renderNotFound(SwordApi.extractError(xhr, 'Falha ao carregar o calendário.'));
            });
    }
}

class EventDetailController extends Controller
{
    execute()
    {
        let view = new EventsView();
        let eventId = this.params.id;
        view.renderLoading();

        jQuery.when(SwordApi.get('events/' + eventId), SwordApi.get('blog'))
            .done(function(evRes, blogRes)
            {
                let event = evRes[0] ? evRes[0].event : null;
                if (!event)
                {
                    view.renderNotFound();
                    return;
                }
                let posts = (blogRes[0] && blogRes[0].posts) ? blogRes[0].posts : [];
                let recent = posts.slice(0, 4);
                let top = [...posts].sort(function(a, b)
                {
                    return Number(b.views_count || 0) - Number(a.views_count || 0);
                }).slice(0, 4);

                view.renderDetailPage(event, recent, top);
            })
            .fail(function(xhr)
            {
                view.renderNotFound(SwordApi.extractError(xhr, 'Evento não encontrado.'));
            });
    }
}
