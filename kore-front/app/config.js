/**
 * Configuracao Geral do Portal SWORD-BH (Frontend SPA em Kore Framework).
 */
const KoreConfig = {
    APP_NAME: 'SWORD-BH',
    API_URL: 'http://localhost:8000/',
    DEFAULT_ROUTE: '#/inicio',

    // Rotas publicas, Magic Link do Mestre e Painel Administrativo
    ROUTES: [
        { url: '#/', controller: 'HomeController' },
        { url: '#/inicio', controller: 'HomeController' },
        { url: '#/eventos', controller: 'EventsController' },
        { url: '#/evento/:id', controller: 'EventDetailController' },
        { url: '#/cadastrar-mesa/:eventId', controller: 'MasterFormController' },
        { url: '#/inscricao/:eventId', controller: 'PlayerFormController' },
        { url: '#/inscricao/:eventId/:tableId', controller: 'PlayerFormController' },
        { url: '#/painel-mestre/:token', controller: 'MasterPanelController' },
        { url: '#/blog', controller: 'BlogController' },
        { url: '#/noticia/:id', controller: 'NewsDetailController' },
        { url: '#/galerias', controller: 'GalleriesController' },
        { url: '#/galeria/:id', controller: 'GalleryDetailController' },
        { url: '#/enviar-fotos', controller: 'PhotoUploadController' },
        { url: '#/login', controller: 'LoginController' },
        { url: '#/admin-login', controller: 'LoginController' },
        { url: '#/admin', controller: 'AdminDashboardController' },
        { url: '#/admin-eventos', controller: 'AdminEventsController' },
        { url: '#/admin-mesas', controller: 'AdminTablesController' },
        { url: '#/admin-inscricoes', controller: 'AdminRegistrationsController' },
        { url: '#/admin-blog', controller: 'AdminBlogController' },
        { url: '#/admin-galerias', controller: 'AdminGalleriesController' },
        { url: '#/admin-usuarios', controller: 'AdminUsersController' },
        { url: '#/admin-historico', controller: 'AdminAuditController' },
        { url: '#/admin-whatsapp', controller: 'AdminWhatsappController' }
    ],

    MENU: []
};
