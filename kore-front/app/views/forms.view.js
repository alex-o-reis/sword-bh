/**
 * FormsView — Renderiza os formularios oficiais de Mestres e Jogadores e o Painel do Mestre.
 */
class FormsView extends View
{
    renderLoading(msg)
    {
        jQuery('.conteudo-interno').html(UI.getRenderer().loadingState(msg || 'Preparando pergaminho de inscrição...'));
    }

    renderMasterForm(event)
    {
        jQuery('.conteudo-interno').html(UI.getRenderer().masterFormPage(event));
    }

    renderMasterSuccess(event, result)
    {
        jQuery('.conteudo-interno').html(
            UI.getRenderer().pageHeading('Inscrição de Mestres', event.title, 'Proposta registrada com sucesso')
            + UI.div('container pb-5', UI.getRenderer().masterSubmittedPanel(event, result))
        );
    }

    renderPlayerForm(event, preselectedTableId)
    {
        jQuery('.conteudo-interno').html(UI.getRenderer().playerFormPage(event, preselectedTableId));
    }

    renderPlayerSuccess(event, registration)
    {
        jQuery('.conteudo-interno').html(
            UI.getRenderer().pageHeading('Inscrição Registrada', event.title, 'Aguardando confirmação da mesa')
            + UI.div('container pb-5',
                UI.div('surface cardpad',
                    UI.h3('Solicitação enviada com sucesso!', 'h4 gold')
                    + UI.p('Olá, ' + SwordApi.esc(registration.player_name) + '! Sua inscrição entrou com status PENDENTE. Você e o mestre foram notificados via WhatsApp para validação da vaga.', 'mt-2')
                    + UI.div('d-flex flex-wrap gap-2 mt-3',
                        UI.a('Ver mesas do evento', '#/evento/' + event.id, '', 'gold-btn')
                        + UI.a('Voltar ao início', '#/inicio', '', 'outline-btn')
                    )
                )
            )
        );
    }

    renderMasterPanel(event, table, registrations)
    {
        jQuery('.conteudo-interno').html(UI.getRenderer().masterPanelPage(event, table, registrations));
    }

    renderError(title, message)
    {
        jQuery('.conteudo-interno').html(
            UI.getRenderer().pageHeading('SWORD-BH', title)
            + UI.div('container pb-5',
                UI.getRenderer().emptyState(message)
                + UI.div('mt-3', UI.a('← Ir para eventos', '#/eventos', '', 'outline-btn d-inline-block'))
            )
        );
    }
}
