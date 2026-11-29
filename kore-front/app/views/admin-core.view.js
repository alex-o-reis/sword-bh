/**
 * AdminCoreView — Renderiza o shell administrativo e os modulos principais (Dashboard, Eventos, Mesas, Inscricoes).
 */
class AdminCoreView extends View
{
    constructor(activeRoute, title, subtitle)
    {
        super();
        this.activeRoute = activeRoute;
        this.title = title;
        this.subtitle = subtitle;
        this.bindGlobalAdminEvents();
    }

    bindGlobalAdminEvents()
    {
        jQuery(document).off('click.admLogout').on('click.admLogout', '#btnAdminLogout', function()
        {
            SwordApi.logout();
        });
    }

    renderShell(bodyHtml)
    {
        let user = SwordApi.getUser();
        jQuery('.conteudo-interno').html(
            UI.getRenderer().adminShell(this.activeRoute, this.title, this.subtitle, bodyHtml, user)
        );
    }

    renderLoading()
    {
        this.renderShell(UI.getRenderer().loadingState('Carregando módulo administrativo...'));
    }

    renderDashboard(data)
    {
        this.renderShell(UI.getRenderer().adminDashboardBody(data));
    }

    renderEvents(events)
    {
        this.renderShell(UI.getRenderer().adminEventsBody(events));
    }

    renderTables(tables, events, filters)
    {
        this.renderShell(UI.getRenderer().adminTablesBody(tables, events, filters));
    }

    renderRegistrations(registrations, events, tables, filters)
    {
        this.renderShell(UI.getRenderer().adminRegistrationsBody(registrations, events, tables, filters));
    }
}
