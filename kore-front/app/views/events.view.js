/**
 * EventsView — Renderiza a agenda/calendario de eventos e a pagina de detalhes do encontro.
 */
class EventsView extends View
{
    renderLoading()
    {
        jQuery('.conteudo-interno').html(UI.getRenderer().loadingState('Consultando agenda da guilda...'));
    }

    renderCalendarPage(year, month, events)
    {
        jQuery('.conteudo-interno').html(UI.getRenderer().eventsPage(year, month, events));
    }

    renderDetailPage(event, recentPosts, topPosts)
    {
        jQuery('.conteudo-interno').html(UI.getRenderer().eventDetailPage(event, recentPosts, topPosts));
    }

    renderNotFound(message)
    {
        jQuery('.conteudo-interno').html(
            UI.getRenderer().pageHeading('Agenda da guilda', 'Evento não encontrado')
            + UI.div('container pb-5',
                UI.getRenderer().emptyState(message || 'O evento solicitado não foi localizado ou ainda não foi publicado.')
                + UI.div('mt-3', UI.a('← Voltar ao calendário', '#/eventos', '', 'outline-btn d-inline-block'))
            )
        );
    }
}
