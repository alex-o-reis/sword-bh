/**
 * GalleriesController, GalleryDetailController & PhotoUploadController.
 */
class GalleriesController extends Controller
{
    execute()
    {
        let view = new GalleriesView();
        view.renderLoading();

        SwordApi.get('galleries')
            .done(function(res)
            {
                view.renderList(res.galleries || []);
            })
            .fail(function(xhr)
            {
                view.renderError('Erro ao carregar galerias', SwordApi.extractError(xhr));
            });
    }
}

class GalleryDetailController extends Controller
{
    execute()
    {
        let view = new GalleriesView();
        let galleryId = this.params.id;
        view.renderLoading();

        SwordApi.get('galleries/' + galleryId)
            .done(function(res)
            {
                if (!res.gallery)
                {
                    view.renderError('Galeria não encontrada', 'Não foi possível localizar esta galeria.');
                    return;
                }
                view.renderDetail(res.gallery);

                // Lightbox sem dialogo nativo ao clicar na foto
                jQuery('.conteudo-interno').off('click.gal').on('click.gal', '.js-photo-zoom', function()
                {
                    let src = jQuery(this).data('src');
                    let caption = jQuery(this).data('caption') || '';
                    let body = UI.div('text-center',
                        UI.img(src, caption, 'img-fluid rounded')
                        + (caption ? UI.p(SwordApi.esc(caption), 'muted small mt-2 mb-0') : '')
                    );
                    SwordApi.openModal('Visualizar Foto', body, { hideFooter: true, size: 'modal-lg' });
                });
            })
            .fail(function(xhr)
            {
                view.renderError('Galeria não encontrada', SwordApi.extractError(xhr));
            });
    }
}

class PhotoUploadController extends Controller
{
    execute()
    {
        let view = new GalleriesView();
        view.renderLoading('Carregando formulário de envio...');

        SwordApi.get('events')
            .done(function(res)
            {
                view.renderUpload(res.events || []);

                let $root = jQuery('.conteudo-interno');
                $root.off('.photoUpload').on('submit.photoUpload', '#formEnviarFotos', function(ev)
                {
                    ev.preventDefault();
                    let $btn = jQuery('#btnUploadFotos').prop('disabled', true).text('Enviando...');
                    let fd = new FormData(ev.currentTarget);

                    SwordApi.upload('galleries/upload', fd)
                        .done(function(upRes)
                        {
                            SwordApi.toast(upRes.message || 'Fotos enviadas para moderação!', 'success');
                            ev.currentTarget.reset();
                            $btn.prop('disabled', false).text('Enviar fotos para moderação');
                        })
                        .fail(function(xhr)
                        {
                            SwordApi.toast(SwordApi.extractError(xhr, 'Falha ao enviar fotos.'), 'danger');
                            $btn.prop('disabled', false).text('Enviar fotos para moderação');
                        });
                });
            })
            .fail(function(xhr)
            {
                view.renderError('Erro ao carregar eventos', SwordApi.extractError(xhr));
            });
    }
}
