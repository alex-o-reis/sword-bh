/**
 * MasterFormController, PlayerFormController & MasterPanelController.
 * Gerenciam os dois formularios publicos oficiais do evento e o Magic Link do mestre.
 */
class MasterFormController extends Controller
{
    execute()
    {
        let view = new FormsView();
        let eventId = this.params.eventId;
        view.renderLoading('Carregando formulário de mestres...');

        SwordApi.get('events/' + eventId)
            .done(function(res)
            {
                let event = res.event;
                if (!event)
                {
                    view.renderError('Evento não encontrado', 'Não foi possível localizar o evento informado.');
                    return;
                }

                view.renderMasterForm(event);

                let $root = jQuery('.conteudo-interno');
                $root.off('.masterForm');

                // Exibe campo livre apenas quando o mestre marca "Outro" em publico especifico
                $root.on('change.masterForm', 'input[name="target_audience_type"]', function()
                {
                    let val = jQuery(this).val();
                    jQuery('#wrapAudienceCustom').toggleClass('d-none', val !== 'outro');
                });

                $root.on('submit.masterForm', '#formCadastroMestre', function(ev)
                {
                    ev.preventDefault();
                    let $btn = jQuery('#btnSubmitMestre').prop('disabled', true).text('Enviando...');
                    let formData = new FormData(ev.currentTarget);
                    let fileInput = document.getElementById('image_file');
                    let hasFile = fileInput && fileInput.files && fileInput.files.length > 0;

                    let submitTable = function(resolvedImageUrl)
                    {
                        let payload = {
                            event_id: event.id,
                            master_name: formData.get('master_name'),
                            master_whatsapp: formData.get('master_whatsapp'),
                            game_title: formData.get('game_title'),
                            game_category: formData.get('game_category'),
                            target_audience_type: formData.get('target_audience_type') || 'nenhum',
                            target_audience_label: formData.get('target_audience_label') || '',
                            synopsis: formData.get('synopsis'),
                            image_url: resolvedImageUrl || formData.get('image_url') || '',
                            player_slots: Number(formData.get('player_slots') || event.max_player_slots || 5)
                        };

                        SwordApi.post('tables', payload)
                            .done(function(resPost)
                            {
                                SwordApi.toast('Mesa cadastrada com sucesso!', 'success');
                                view.renderMasterSuccess(event, resPost);
                            })
                            .fail(function(xhr)
                            {
                                SwordApi.toast(SwordApi.extractError(xhr, 'Não foi possível enviar a mesa.'), 'danger');
                                $btn.prop('disabled', false).text('Enviar mesa para curadoria');
                            });
                    };

                    if (hasFile)
                    {
                        let uploadFd = new FormData();
                        uploadFd.append('image', fileInput.files[0]);
                        SwordApi.upload('uploads/public', uploadFd)
                            .done(function(upRes)
                            {
                                submitTable(upRes.image_url);
                            })
                            .fail(function(xhr)
                            {
                                SwordApi.toast(SwordApi.extractError(xhr, 'Falha no envio da imagem ilustrativa.'), 'danger');
                                $btn.prop('disabled', false).text('Enviar mesa para curadoria');
                            });
                    }
                    else
                    {
                        submitTable('');
                    }
                });
            })
            .fail(function(xhr)
            {
                view.renderError('Erro ao carregar evento', SwordApi.extractError(xhr));
            });
    }
}

class PlayerFormController extends Controller
{
    execute()
    {
        let view = new FormsView();
        let eventId = this.params.eventId;
        let preselectedTableId = this.params.tableId || 0;
        view.renderLoading('Carregando catálogo oficial de mesas...');

        SwordApi.get('events/' + eventId)
            .done(function(res)
            {
                let event = res.event;
                if (!event)
                {
                    view.renderError('Evento não encontrado', 'Não foi possível localizar o evento solicitado.');
                    return;
                }

                view.renderPlayerForm(event, preselectedTableId);

                let $root = jQuery('.conteudo-interno');
                $root.off('.playerForm');

                $root.on('submit.playerForm', '#formInscricaoJogador', function(ev)
                {
                    ev.preventDefault();
                    let formData = new FormData(ev.currentTarget);
                    let primaryId = formData.get('primary_table_id');
                    let reserveId = formData.get('reserve_table_id');

                    if (!primaryId)
                    {
                        SwordApi.toast('Selecione uma mesa disponível na 1ª opção.', 'warning');
                        return;
                    }
                    if (reserveId && String(reserveId) === String(primaryId))
                    {
                        SwordApi.toast('A 2ª opção (lista de reserva) deve ser diferente da 1ª opção.', 'warning');
                        return;
                    }

                    let $btn = jQuery('#btnSubmitJogador').prop('disabled', true).text('Registrando...');
                    SwordApi.post('registrations', {
                        event_id: event.id,
                        player_name: formData.get('player_name'),
                        player_whatsapp: formData.get('player_whatsapp'),
                        primary_table_id: Number(primaryId),
                        reserve_table_id: reserveId ? Number(reserveId) : null
                    })
                        .done(function(regRes)
                        {
                            SwordApi.toast('Inscrição registrada como pendente!', 'success');
                            view.renderPlayerSuccess(event, regRes.registration);
                        })
                        .fail(function(xhr)
                        {
                            SwordApi.toast(SwordApi.extractError(xhr, 'Não foi possível concluir a inscrição.'), 'danger');
                            $btn.prop('disabled', false).text('Enviar solicitação de vaga');
                        });
                });
            })
            .fail(function(xhr)
            {
                view.renderError('Erro ao carregar evento', SwordApi.extractError(xhr));
            });
    }
}

class MasterPanelController extends Controller
{
    execute()
    {
        let view = new FormsView();
        let token = this.params.token;

        let loadPanel = function()
        {
            view.renderLoading('Carregando painel do mestre...');
            SwordApi.get('tables/master/' + token)
                .done(function(res)
                {
                    view.renderMasterPanel(res.event, res.table, res.registrations || []);
                })
                .fail(function(xhr)
                {
                    view.renderError('Link inválido ou expirado', SwordApi.extractError(xhr, 'Não foi possível localizar a mesa deste link.'));
                });
        };

        let $root = jQuery('.conteudo-interno');
        $root.off('.masterPanel');
        $root.on('click.masterPanel', '.js-master-decide', function()
        {
            let regId = Number(jQuery(this).data('id'));
            let decision = String(jQuery(this).data('decision'));
            let label = SwordApi.statusLabel(decision);
            let bodyHtml = UI.p('Confirmar alteração do jogador para ' + UI.strong(label) + '? Ele será notificado automaticamente via WhatsApp.', 'mb-3')
                + UI.getRenderer().input('text', 'decision_note', false, 'Observação opcional (enviada ao jogador)');

            SwordApi.openModal('Decisão do Mestre', bodyHtml, {
                submitLabel: 'Confirmar decisão',
                onSubmit: function(fd, modalInst)
                {
                    SwordApi.post('tables/' + token + '/decide', {
                        registration_id: regId,
                        decision: decision,
                        note: fd.get('decision_note') || ''
                    })
                        .done(function()
                        {
                            modalInst.hide();
                            SwordApi.toast('Decisão aplicada e jogador notificado!', 'success');
                            loadPanel();
                        })
                        .fail(function(xhr)
                        {
                            SwordApi.toast(SwordApi.extractError(xhr, 'Falha ao atualizar inscrição.'), 'danger');
                        });
                }
            });
        });

        loadPanel();
    }
}
