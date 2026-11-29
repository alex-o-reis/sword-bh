/**
 * GalleriesView — Renderiza as galerias de fotos e o formulario comunitario de envio.
 */
class GalleriesView extends View
{
    renderLoading(msg)
    {
        jQuery('.conteudo-interno').html(UI.getRenderer().loadingState(msg || 'Abrindo arquivo de memórias...'));
    }

    renderList(galleries)
    {
        jQuery('.conteudo-interno').html(UI.getRenderer().galleriesPage(galleries));
    }

    renderDetail(gallery)
    {
        jQuery('.conteudo-interno').html(UI.getRenderer().galleryDetailPage(gallery));
    }

    renderUpload(events)
    {
        jQuery('.conteudo-interno').html(UI.getRenderer().photoUploadPage(events));
    }

    renderError(title, message)
    {
        jQuery('.conteudo-interno').html(
            UI.getRenderer().pageHeading('Arquivo da guilda', title)
            + UI.div('container pb-5',
                UI.getRenderer().emptyState(message)
                + UI.div('mt-3', UI.a('← Voltar para galerias', '#/galerias', '', 'outline-btn d-inline-block'))
            )
        );
    }
}
