/**
 * AdminContentView — Renderiza os modulos de Blog, Galerias, Usuarios Internos, Auditoria e WhatsApp (KZAP).
 * Estende View diretamente para nao depender da ordem alfabetica de carregamento dos scripts.
 */
class AdminContentView extends View
{
    constructor(activeRoute, title, subtitle)
    {
        super();
        this.activeRoute = activeRoute;
        this.title = title;
        this.subtitle = subtitle;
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

    renderBlog(posts, categories)
    {
        this.renderShell(UI.getRenderer().adminBlogBody(posts, categories));
    }

    renderGalleries(photos, galleries)
    {
        this.renderShell(UI.getRenderer().adminGalleriesBody(photos, galleries));
    }

    renderUsers(users)
    {
        this.renderShell(UI.getRenderer().adminUsersBody(users));
    }

    renderAudit(logs)
    {
        this.renderShell(UI.getRenderer().adminAuditBody(logs));
    }

    renderWhatsapp(statusData, logs)
    {
        this.renderShell(UI.getRenderer().adminWhatsappBody(statusData, logs));
    }
}
