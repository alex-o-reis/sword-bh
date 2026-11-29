/**
 * LoginView — Renderiza o formulario de autenticacao da equipe administrativa.
 */
class LoginView extends View
{
    render()
    {
        jQuery('.conteudo-interno').html(UI.getRenderer().loginPage());
    }
}
