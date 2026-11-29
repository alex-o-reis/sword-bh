/**
 * Controllers administrativos secundarios: Blog/Categorias, Galerias/Fotos, Usuarios, Auditoria e WhatsApp (KZAP).
 */
class AdminBlogController extends Controller
{
    execute()
    {
        let view = new AdminContentView('#/admin-blog', 'Blog e categorias', 'Gerencie crônicas, artigos e categorias com reclassificação segura.');
        let state = { posts: [], categories: [] };

        let reload = function()
        {
            view.renderLoading();
            SwordApi.get('adminblog')
                .done(function(res)
                {
                    state.posts = res.posts || [];
                    state.categories = res.categories || [];
                    view.renderBlog(state.posts, state.categories);
                })
                .fail(function(xhr)
                {
                    SwordApi.toast(SwordApi.extractError(xhr), 'danger');
                });
        };

        let $root = jQuery('.conteudo-interno');
        $root.off('.admBlog');

        $root.on('click.admBlog', '.js-adm-post-new', function()
        {
            SwordApi.openModal('Nova publicação', UI.getRenderer().postFormFields({}, state.categories), {
                size: 'modal-lg',
                submitLabel: 'Publicar',
                onSubmit: function(fd, modalInst)
                {
                    let payload = {
                        title: fd.get('title'),
                        summary: fd.get('summary'),
                        cover_image_url: fd.get('cover_image_url'),
                        content: fd.get('content'),
                        category_ids: fd.getAll('category_ids[]').map(Number)
                    };
                    SwordApi.post('adminblog', payload)
                        .done(function()
                        {
                            modalInst.hide();
                            SwordApi.toast('Publicação criada!', 'success');
                            reload();
                        })
                        .fail(function(xhr)
                        {
                            SwordApi.toast(SwordApi.extractError(xhr), 'danger');
                        });
                }
            });
        });

        $root.on('click.admBlog', '.js-adm-post-edit', function()
        {
            let id = Number(jQuery(this).data('id'));
            let post = state.posts.find(function(x)
            {
                return Number(x.id) === id;
            });
            if (!post)
            {
                return;
            }

            SwordApi.openModal('Editar publicação', UI.getRenderer().postFormFields(post, state.categories), {
                size: 'modal-lg',
                submitLabel: 'Salvar',
                onSubmit: function(fd, modalInst)
                {
                    let payload = {
                        title: fd.get('title'),
                        summary: fd.get('summary'),
                        cover_image_url: fd.get('cover_image_url'),
                        content: fd.get('content'),
                        category_ids: fd.getAll('category_ids[]').map(Number)
                    };
                    SwordApi.put('adminblog/' + id, payload)
                        .done(function()
                        {
                            modalInst.hide();
                            SwordApi.toast('Publicação atualizada!', 'success');
                            reload();
                        })
                        .fail(function(xhr)
                        {
                            SwordApi.toast(SwordApi.extractError(xhr), 'danger');
                        });
                }
            });
        });

        $root.on('click.admBlog', '.js-adm-post-del', function()
        {
            let id = Number(jQuery(this).data('id'));
            let title = String(jQuery(this).data('title') || '');
            SwordApi.confirmDialog('Excluir publicação', 'Deseja remover permanentemente "' + title + '"?', function()
            {
                SwordApi.delete('adminblog/' + id)
                    .done(function()
                    {
                        SwordApi.toast('Publicação removida!', 'success');
                        reload();
                    })
                    .fail(function(xhr)
                    {
                        SwordApi.toast(SwordApi.extractError(xhr), 'danger');
                    });
            }, 'Excluir');
        });

        $root.on('click.admBlog', '.js-adm-cat-new', function()
        {
            SwordApi.openModal('Criar categoria', UI.getRenderer().input('text', 'name', true, 'Nome da categoria'), {
                submitLabel: 'Criar',
                onSubmit: function(fd, modalInst)
                {
                    SwordApi.post('adminblog/categories', { name: fd.get('name') })
                        .done(function()
                        {
                            modalInst.hide();
                            SwordApi.toast('Categoria criada!', 'success');
                            reload();
                        })
                        .fail(function(xhr)
                        {
                            SwordApi.toast(SwordApi.extractError(xhr), 'danger');
                        });
                }
            });
        });

        $root.on('click.admBlog', '.js-adm-cat-edit', function()
        {
            let id = Number(jQuery(this).data('id'));
            let name = String(jQuery(this).data('name') || '');
            SwordApi.openModal('Editar categoria', UI.getRenderer().input('text', 'name', true, 'Nome da categoria', name), {
                submitLabel: 'Salvar',
                onSubmit: function(fd, modalInst)
                {
                    SwordApi.put('adminblog/categories/' + id, { name: fd.get('name') })
                        .done(function()
                        {
                            modalInst.hide();
                            SwordApi.toast('Categoria atualizada!', 'success');
                            reload();
                        })
                        .fail(function(xhr)
                        {
                            SwordApi.toast(SwordApi.extractError(xhr), 'danger');
                        });
                }
            });
        });

        $root.on('click.admBlog', '.js-adm-cat-del', function()
        {
            let id = Number(jQuery(this).data('id'));
            let name = String(jQuery(this).data('name') || '');
            let others = state.categories.filter(function(c)
            {
                return Number(c.id) !== id;
            });

            if (others.length === 0)
            {
                SwordApi.toast('É necessário manter pelo menos uma categoria.', 'warning');
                return;
            }

            SwordApi.openModal('Excluir categoria', UI.getRenderer().deleteCategoryFields(name, others), {
                submitLabel: 'Excluir e reclassificar',
                onSubmit: function(fd, modalInst)
                {
                    SwordApi.post('adminblog/' + id + '/deletecategory', {
                        replacement_category_id: Number(fd.get('replacement_category_id'))
                    })
                        .done(function()
                        {
                            modalInst.hide();
                            SwordApi.toast('Categoria excluída com sucesso!', 'success');
                            reload();
                        })
                        .fail(function(xhr)
                        {
                            SwordApi.toast(SwordApi.extractError(xhr), 'danger');
                        });
                }
            });
        });

        reload();
    }
}

class AdminGalleriesController extends Controller
{
    execute()
    {
        let view = new AdminContentView('#/admin-galerias', 'Galerias e moderação de fotos', 'Aprove ou rejeite fotos enviadas pela comunidade e crie galerias independentes.');

        let reload = function()
        {
            view.renderLoading();
            jQuery.when(SwordApi.get('admingalleries/photos', { status: 'pendente' }), SwordApi.get('admingalleries'))
                .done(function(phRes, galRes)
                {
                    let photos = (phRes[0] && phRes[0].photos) ? phRes[0].photos : [];
                    let galleries = (galRes[0] && galRes[0].galleries) ? galRes[0].galleries : [];
                    view.renderGalleries(photos, galleries);
                })
                .fail(function(xhr)
                {
                    SwordApi.toast(SwordApi.extractError(xhr), 'danger');
                });
        };

        let $root = jQuery('.conteudo-interno');
        $root.off('.admGal');

        $root.on('click.admGal', '.js-adm-photos-approve', function()
        {
            let ids = jQuery('.js-photo-check:checked').map(function(_i, el)
            {
                return Number(el.value);
            }).get();

            if (ids.length === 0)
            {
                SwordApi.toast('Selecione ao menos uma foto.', 'warning');
                return;
            }

            SwordApi.post('admingalleries/approvebatch', { photo_ids: ids })
                .done(function(res)
                {
                    SwordApi.toast(res.message || 'Fotos aprovadas!', 'success');
                    reload();
                })
                .fail(function(xhr)
                {
                    SwordApi.toast(SwordApi.extractError(xhr), 'danger');
                });
        });

        $root.on('click.admGal', '.js-adm-photo-reject', function()
        {
            let id = Number(jQuery(this).data('id'));
            SwordApi.confirmDialog('Rejeitar foto', 'Confirmar rejeição desta foto?', function()
            {
                SwordApi.post('admingalleries/' + id + '/rejectphoto', {})
                    .done(function()
                    {
                        SwordApi.toast('Foto rejeitada.', 'info');
                        reload();
                    })
                    .fail(function(xhr)
                    {
                        SwordApi.toast(SwordApi.extractError(xhr), 'danger');
                    });
            });
        });

        $root.on('click.admGal', '.js-adm-gal-new', function()
        {
            let body = UI.getRenderer().input('text', 'title', true, 'Nome da galeria')
                + UI.getRenderer().textarea('Descrição opcional', 'description', 3, '');
            SwordApi.openModal('Nova galeria independente', body, {
                submitLabel: 'Criar galeria',
                onSubmit: function(fd, modalInst)
                {
                    SwordApi.post('admingalleries', Object.fromEntries(fd.entries()))
                        .done(function()
                        {
                            modalInst.hide();
                            SwordApi.toast('Galeria criada!', 'success');
                            reload();
                        })
                        .fail(function(xhr)
                        {
                            SwordApi.toast(SwordApi.extractError(xhr), 'danger');
                        });
                }
            });
        });

        $root.on('click.admGal', '.js-adm-gal-upload', function()
        {
            let galleryId = Number(jQuery(this).data('id'));
            let title = String(jQuery(this).data('title') || '');
            let body = UI.p('Galeria: ' + UI.strong(SwordApi.esc(title)), 'mb-2')
                + UI.getRenderer().input('text', 'caption', false, 'Legenda opcional')
                + UI.div('mb-2', UI.element('label', { class: 'form-label' }, 'Selecionar imagens *')
                    + UI.element('input', { type: 'file', name: 'photos[]', accept: 'image/jpeg,image/png,image/webp', multiple: true, required: true, class: 'form-control' })
                );

            SwordApi.openModal('Publicar fotos na galeria', body, {
                submitLabel: 'Publicar',
                onSubmit: function(fd, modalInst)
                {
                    fd.append('gallery_id', String(galleryId));
                    SwordApi.upload('admingalleries/photos', fd)
                        .done(function(res)
                        {
                            modalInst.hide();
                            SwordApi.toast(res.message || 'Fotos publicadas!', 'success');
                            reload();
                        })
                        .fail(function(xhr)
                        {
                            SwordApi.toast(SwordApi.extractError(xhr), 'danger');
                        });
                }
            });
        });

        reload();
    }
}

class AdminUsersController extends Controller
{
    execute()
    {
        let view = new AdminContentView('#/admin-usuarios', 'Usuários internos', 'Gerencie contas de administrador geral e moderadores (acesso restrito ao admin).');
        let usersCache = [];

        let reload = function()
        {
            view.renderLoading();
            SwordApi.get('adminusers')
                .done(function(res)
                {
                    usersCache = res.users || [];
                    view.renderUsers(usersCache);
                })
                .fail(function(xhr)
                {
                    SwordApi.toast(SwordApi.extractError(xhr), 'danger');
                });
        };

        let $root = jQuery('.conteudo-interno');
        $root.off('.admUsers');

        $root.on('click.admUsers', '.js-adm-user-new', function()
        {
            SwordApi.openModal('Novo usuário interno', UI.getRenderer().userFormFields(null), {
                submitLabel: 'Criar usuário',
                onSubmit: function(fd, modalInst)
                {
                    SwordApi.post('adminusers', Object.fromEntries(fd.entries()))
                        .done(function()
                        {
                            modalInst.hide();
                            SwordApi.toast('Usuário criado!', 'success');
                            reload();
                        })
                        .fail(function(xhr)
                        {
                            SwordApi.toast(SwordApi.extractError(xhr), 'danger');
                        });
                }
            });
        });

        $root.on('click.admUsers', '.js-adm-user-edit', function()
        {
            let id = Number(jQuery(this).data('id'));
            let user = usersCache.find(function(x)
            {
                return Number(x.id) === id;
            });
            if (!user)
            {
                return;
            }

            SwordApi.openModal('Editar usuário interno', UI.getRenderer().userFormFields(user), {
                submitLabel: 'Salvar alterações',
                onSubmit: function(fd, modalInst)
                {
                    let payload = Object.fromEntries(fd.entries());
                    payload.active = document.getElementById('active')?.checked ? 1 : 0;
                    SwordApi.put('adminusers/' + id, payload)
                        .done(function()
                        {
                            modalInst.hide();
                            SwordApi.toast('Usuário atualizado!', 'success');
                            reload();
                        })
                        .fail(function(xhr)
                        {
                            SwordApi.toast(SwordApi.extractError(xhr), 'danger');
                        });
                }
            });
        });

        $root.on('click.admUsers', '.js-adm-user-del', function()
        {
            let id = Number(jQuery(this).data('id'));
            let name = String(jQuery(this).data('name') || '');
            SwordApi.confirmDialog('Excluir usuário', 'Deseja desativar e remover o usuário "' + name + '"?', function()
            {
                SwordApi.delete('adminusers/' + id)
                    .done(function()
                    {
                        SwordApi.toast('Usuário removido!', 'success');
                        reload();
                    })
                    .fail(function(xhr)
                    {
                        SwordApi.toast(SwordApi.extractError(xhr), 'danger');
                    });
            }, 'Remover');
        });

        reload();
    }
}

class AdminAuditController extends Controller
{
    execute()
    {
        let view = new AdminContentView('#/admin-historico', 'Histórico de alterações', 'Registro cronológico de ações públicas e administrativas.');
        view.renderLoading();

        SwordApi.get('adminaudit')
            .done(function(res)
            {
                view.renderAudit(res.logs || []);
            })
            .fail(function(xhr)
            {
                SwordApi.toast(SwordApi.extractError(xhr), 'danger');
            });
    }
}

class AdminWhatsappController extends Controller
{
    execute()
    {
        let view = new AdminContentView('#/admin-whatsapp', 'WhatsApp (API KZAP)', 'Monitore a conexão da instância KZAP, leia o QR Code e acompanhe os envios aos mestres e jogadores.');

        let reload = function()
        {
            view.renderLoading();
            jQuery.when(SwordApi.get('adminwhatsapp/status'), SwordApi.get('adminwhatsapp/logs'))
                .done(function(stRes, logRes)
                {
                    let statusData = stRes[0] || {};
                    let logs = (logRes[0] && logRes[0].logs) ? logRes[0].logs : [];
                    view.renderWhatsapp(statusData, logs);
                })
                .fail(function(xhr)
                {
                    SwordApi.toast(SwordApi.extractError(xhr), 'danger');
                });
        };

        let $root = jQuery('.conteudo-interno');
        $root.off('.admWa');

        $root.on('click.admWa', '.js-wa-refresh', function()
        {
            reload();
        });

        $root.on('click.admWa', '.js-wa-qr', function()
        {
            SwordApi.get('adminwhatsapp/qr')
                .done(function(res)
                {
                    SwordApi.openModal('Conexão WhatsApp (KZAP)', UI.getRenderer().qrModalBody(res), { hideFooter: true });
                })
                .fail(function(xhr)
                {
                    SwordApi.toast(SwordApi.extractError(xhr), 'danger');
                });
        });

        $root.on('submit.admWa', '#formWaTest', function(ev)
        {
            ev.preventDefault();
            let phone = jQuery('#wa_test_phone').val();
            let message = jQuery('#wa_test_msg').val();

            SwordApi.post('adminwhatsapp/test', { phone: phone, message: message })
                .done(function(res)
                {
                    SwordApi.toast('Resultado do disparo: ' + (res.status || 'registrado'), res.status === 'enviado' ? 'success' : 'info');
                    reload();
                })
                .fail(function(xhr)
                {
                    SwordApi.toast(SwordApi.extractError(xhr), 'danger');
                });
        });

        $root.on('click.admWa', '.js-wa-resend', function()
        {
            let id = Number(jQuery(this).data('id'));
            SwordApi.post('adminwhatsapp/' + id + '/resend', {})
                .done(function(res)
                {
                    SwordApi.toast('Reenvio: ' + (res.status || 'concluído'), res.status === 'enviado' ? 'success' : 'warning');
                    reload();
                })
                .fail(function(xhr)
                {
                    SwordApi.toast(SwordApi.extractError(xhr), 'danger');
                });
        });

        reload();
    }
}
