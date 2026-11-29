/**
 * Controllers dos modulos centrais de operacao: Dashboard, Eventos, Curadoria de Mesas e Jogadores.
 */
class AdminDashboardController extends Controller
{
    execute()
    {
        let view = new AdminCoreView('#/admin', 'Painel de controle', 'Acompanhe a operação dos encontros e as decisões pendentes.');
        view.renderLoading();

        SwordApi.get('admindashboard')
            .done(function(res)
            {
                view.renderDashboard(res);
            })
            .fail(function(xhr)
            {
                SwordApi.toast(SwordApi.extractError(xhr), 'danger');
            });
    }
}

class AdminEventsController extends Controller
{
    execute()
    {
        let view = new AdminCoreView('#/admin-eventos', 'Gerenciar eventos', 'Publique encontros, ajuste prazos, suba flyers e controle etapas manualmente.');
        let eventsCache = [];

        let reload = function()
        {
            view.renderLoading();
            SwordApi.get('adminevents')
                .done(function(res)
                {
                    eventsCache = res.events || [];
                    view.renderEvents(eventsCache);
                })
                .fail(function(xhr)
                {
                    SwordApi.toast(SwordApi.extractError(xhr), 'danger');
                });
        };

        let $root = jQuery('.conteudo-interno');
        $root.off('.admEvents');

        $root.on('click.admEvents', '.js-adm-ev-new', function()
        {
            SwordApi.openModal('Novo evento', UI.getRenderer().eventFormFields({}), {
                size: 'modal-lg',
                submitLabel: 'Criar evento',
                onSubmit: function(fd, modalInst)
                {
                    SwordApi.post('adminevents', Object.fromEntries(fd.entries()))
                        .done(function()
                        {
                            modalInst.hide();
                            SwordApi.toast('Evento criado com sucesso!', 'success');
                            reload();
                        })
                        .fail(function(xhr)
                        {
                            SwordApi.toast(SwordApi.extractError(xhr), 'danger');
                        });
                }
            });
        });

        $root.on('click.admEvents', '.js-adm-ev-edit', function()
        {
            let id = Number(jQuery(this).data('id'));
            let ev = eventsCache.find(function(x)
            {
                return Number(x.id) === id;
            });
            if (!ev)
            {
                return;
            }

            SwordApi.openModal('Editar evento', UI.getRenderer().eventFormFields(ev), {
                size: 'modal-lg',
                submitLabel: 'Salvar alterações',
                onSubmit: function(fd, modalInst)
                {
                    SwordApi.put('adminevents/' + id, Object.fromEntries(fd.entries()))
                        .done(function()
                        {
                            modalInst.hide();
                            SwordApi.toast('Evento atualizado!', 'success');
                            reload();
                        })
                        .fail(function(xhr)
                        {
                            SwordApi.toast(SwordApi.extractError(xhr), 'danger');
                        });
                }
            });
        });

        $root.on('click.admEvents', '.js-adm-ev-stage', function()
        {
            let id = Number(jQuery(this).data('id'));
            let ev = eventsCache.find(function(x)
            {
                return Number(x.id) === id;
            });
            if (!ev)
            {
                return;
            }

            SwordApi.openModal('Definir etapa do evento', UI.getRenderer().stageFormFields(ev), {
                submitLabel: 'Atualizar etapa',
                onSubmit: function(fd, modalInst)
                {
                    SwordApi.post('adminevents/' + id + '/stage', { stage: fd.get('stage') })
                        .done(function()
                        {
                            modalInst.hide();
                            SwordApi.toast('Etapa atualizada!', 'success');
                            reload();
                        })
                        .fail(function(xhr)
                        {
                            SwordApi.toast(SwordApi.extractError(xhr), 'danger');
                        });
                }
            });
        });

        $root.on('click.admEvents', '.js-adm-ev-flyer', function()
        {
            let id = Number(jQuery(this).data('id'));
            let body = UI.getRenderer().fileUpload('flyer', 'Selecione a imagem do flyer (JPG/PNG/WEBP)', true, 'image/jpeg,image/png,image/webp');
            SwordApi.openModal('Atualizar Flyer do Evento', body, {
                submitLabel: 'Enviar Flyer',
                onSubmit: function(fd, modalInst)
                {
                    SwordApi.upload('adminevents/' + id + '/flyer', fd)
                        .done(function()
                        {
                            modalInst.hide();
                            SwordApi.toast('Flyer atualizado com sucesso!', 'success');
                            reload();
                        })
                        .fail(function(xhr)
                        {
                            SwordApi.toast(SwordApi.extractError(xhr), 'danger');
                        });
                }
            });
        });

        $root.on('click.admEvents', '.js-adm-ev-del', function()
        {
            let id = Number(jQuery(this).data('id'));
            let title = String(jQuery(this).data('title') || '');
            SwordApi.confirmDialog('Excluir evento', 'Deseja realmente excluir o evento "' + title + '" e todas as mesas/inscrições vinculadas?', function()
            {
                SwordApi.delete('adminevents/' + id)
                    .done(function()
                    {
                        SwordApi.toast('Evento excluído!', 'success');
                        reload();
                    })
                    .fail(function(xhr)
                    {
                        SwordApi.toast(SwordApi.extractError(xhr), 'danger');
                    });
            }, 'Excluir');
        });

        reload();
    }
}

class AdminTablesController extends Controller
{
    execute()
    {
        let view = new AdminCoreView('#/admin-mesas', 'Moderar mesas e curadoria', 'Revise a sinopse final preservando a sinopse original enviada pelo mestre.');
        let state = {
            events: [],
            tables: [],
            filters: { event_id: '', status: '' }
        };

        let reload = function()
        {
            view.renderLoading();
            jQuery.when(SwordApi.get('adminevents'), SwordApi.get('admintables', state.filters))
                .done(function(evRes, tblRes)
                {
                    state.events = (evRes[0] && evRes[0].events) ? evRes[0].events : [];
                    state.tables = (tblRes[0] && tblRes[0].tables) ? tblRes[0].tables : [];
                    view.renderTables(state.tables, state.events, state.filters);
                })
                .fail(function(xhr)
                {
                    SwordApi.toast(SwordApi.extractError(xhr), 'danger');
                });
        };

        let $root = jQuery('.conteudo-interno');
        $root.off('.admTables');

        $root.on('change.admTables', '#filterTblEvent', function()
        {
            state.filters.event_id = jQuery(this).val();
            reload();
        });

        $root.on('change.admTables', '#filterTblStatus', function()
        {
            state.filters.status = jQuery(this).val();
            reload();
        });

        $root.on('click.admTables', '.js-adm-tbl-curate', function()
        {
            let id = Number(jQuery(this).data('id'));
            let table = state.tables.find(function(x)
            {
                return Number(x.id) === id;
            });
            if (!table)
            {
                return;
            }

            SwordApi.openModal('Curadoria da Mesa #' + table.table_number, UI.getRenderer().tableCuradoriaFields(table), {
                size: 'modal-lg',
                submitLabel: 'Salvar curadoria',
                onSubmit: function(fd, modalInst)
                {
                    SwordApi.put('admintables/' + id, Object.fromEntries(fd.entries()))
                        .done(function()
                        {
                            modalInst.hide();
                            SwordApi.toast('Curadoria salva mantendo sinopse original preservada!', 'success');
                            reload();
                        })
                        .fail(function(xhr)
                        {
                            SwordApi.toast(SwordApi.extractError(xhr), 'danger');
                        });
                }
            });
        });

        $root.on('click.admTables', '.js-adm-tbl-status', function()
        {
            let id = Number(jQuery(this).data('id'));
            let status = String(jQuery(this).data('status'));
            let label = status === 'aprovada' ? 'Aprovar mesa' : 'Rejeitar mesa';

            SwordApi.confirmDialog(label, 'Confirmar alteração de status para "' + SwordApi.statusLabel(status) + '"?', function()
            {
                SwordApi.post('admintables/' + id + '/status', { status: status, notify_master: status === 'aprovada' })
                    .done(function()
                    {
                        SwordApi.toast('Status da mesa atualizado!', 'success');
                        reload();
                    })
                    .fail(function(xhr)
                    {
                        SwordApi.toast(SwordApi.extractError(xhr), 'danger');
                    });
            });
        });

        $root.on('click.admTables', '.js-adm-tbl-magic', function()
        {
            let token = String(jQuery(this).data('token') || '');
            let url = window.location.origin + window.location.pathname + '#/painel-mestre/' + token;

            if (navigator.clipboard && navigator.clipboard.writeText)
            {
                navigator.clipboard.writeText(url).catch(function() {});
            }

            let body = UI.p('Compartilhe este link exclusivo apenas com o mestre da mesa:', 'mb-2')
                + UI.div('sword-copy-box mb-3', SwordApi.esc(url))
                + UI.a('Abrir Painel do Mestre', '#/painel-mestre/' + token, '_blank', 'outline-btn small-btn');
            SwordApi.openModal('Magic Link do Mestre', body, { hideFooter: true });
        });

        reload();
    }
}

class AdminRegistrationsController extends Controller
{
    execute()
    {
        let view = new AdminCoreView('#/admin-inscricoes', 'Jogadores e reservas', 'Aprove inscrições pendentes, mova jogadores para lista de reserva e exporte relatórios.');
        let state = {
            events: [],
            tables: [],
            registrations: [],
            filters: { event_id: '', table_id: '' }
        };

        let reload = function()
        {
            view.renderLoading();
            jQuery.when(
                SwordApi.get('adminevents'),
                SwordApi.get('admintables', { event_id: state.filters.event_id }),
                SwordApi.get('adminregistrations', state.filters)
            )
                .done(function(evRes, tblRes, regRes)
                {
                    state.events = (evRes[0] && evRes[0].events) ? evRes[0].events : [];
                    state.tables = (tblRes[0] && tblRes[0].tables) ? tblRes[0].tables : [];
                    state.registrations = (regRes[0] && regRes[0].registrations) ? regRes[0].registrations : [];
                    view.renderRegistrations(state.registrations, state.events, state.tables, state.filters);
                })
                .fail(function(xhr)
                {
                    SwordApi.toast(SwordApi.extractError(xhr), 'danger');
                });
        };

        let $root = jQuery('.conteudo-interno');
        $root.off('.admRegs');

        $root.on('change.admRegs', '#filterRegEvent', function()
        {
            state.filters.event_id = jQuery(this).val();
            state.filters.table_id = '';
            reload();
        });

        $root.on('change.admRegs', '#filterRegTable', function()
        {
            state.filters.table_id = jQuery(this).val();
            reload();
        });

        $root.on('click.admRegs', '.js-adm-reg-decide', function()
        {
            let id = Number(jQuery(this).data('id'));
            let decision = String(jQuery(this).data('decision'));
            let reg = state.registrations.find(function(x)
            {
                return Number(x.id) === id;
            });
            if (!reg)
            {
                return;
            }

            let body = UI.p('Alterar ' + UI.strong(SwordApi.esc(reg.player_name)) + ' para ' + UI.strong(SwordApi.statusLabel(decision)) + '? Jogador e mestre serão notificados via KZAP.', 'mb-3')
                + UI.getRenderer().input('text', 'decision_note', false, 'Observação opcional');

            SwordApi.openModal('Decisão Administrativa', body, {
                submitLabel: 'Confirmar decisão',
                onSubmit: function(fd, modalInst)
                {
                    SwordApi.post('adminregistrations/' + id + '/decide', {
                        decision: decision,
                        note: fd.get('decision_note') || ''
                    })
                        .done(function()
                        {
                            modalInst.hide();
                            SwordApi.toast('Inscrição atualizada e avisos enviados!', 'success');
                            reload();
                        })
                        .fail(function(xhr)
                        {
                            SwordApi.toast(SwordApi.extractError(xhr), 'danger');
                        });
                }
            });
        });

        $root.on('click.admRegs', '.js-adm-reg-export', function()
        {
            let qs = state.filters.event_id ? ('?event_id=' + encodeURIComponent(state.filters.event_id)) : '';
            SwordApi.downloadCsv('adminregistrations/export' + qs, 'inscricoes_swordbh.csv')
                .catch(function()
                {
                    SwordApi.toast('Falha ao gerar exportação CSV.', 'danger');
                });
        });

        reload();
    }
}
