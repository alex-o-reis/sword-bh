/**
 * LoginController — Autentica administradores e moderadores via Kore Model.authenticate().
 */
class LoginController extends Controller
{
    execute()
    {
        if (SwordApi.isAuthenticated())
        {
            window.location.hash = '#/admin';
            return;
        }

        let view = new LoginView();
        view.render();

        jQuery('.conteudo-interno').off('.login').on('submit.login', '#formAdminLogin', function(ev)
        {
            ev.preventDefault();
            let username = jQuery('#login_username').val();
            let password = jQuery('#login_password').val();
            let $btn = jQuery('#btnAdminLogin').prop('disabled', true).text('Autenticando...');

            Model.authenticate(username, password)
                .done(function()
                {
                    SwordApi.toast('Bem-vindo ao painel da guilda!', 'success');
                    window.location.hash = '#/admin';
                })
                .fail(function(xhr)
                {
                    SwordApi.toast(SwordApi.extractError(xhr, 'Usuário ou senha inválidos.'), 'danger');
                    $btn.prop('disabled', false).text('Entrar no Painel');
                });
        });
    }
}
