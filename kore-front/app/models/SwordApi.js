/**
 * Cliente API e utilitarios globais do Portal SWORD-BH.
 * Encapsula requisicoes REST sobre Kore Model, resolucao de midias, formatacao pt-BR,
 * controle de sessao e dialogos/toasts Bootstrap (sem alert/confirm/prompt).
 */
class SwordApi
{
    /**
     * Executa requisicao GET na API Kore.
     */
    static get(endpoint, params = {})
    {
        return Model.get(endpoint, params);
    }

    /**
     * Executa requisicao POST JSON na API Kore.
     */
    static post(endpoint, body = {})
    {
        return Model.post(endpoint, body);
    }

    /**
     * Executa requisicao PUT JSON na API Kore.
     */
    static put(endpoint, body = {})
    {
        return Model.put(endpoint, body);
    }

    /**
     * Executa requisicao DELETE na API Kore.
     */
    static delete(endpoint, params = {})
    {
        return Model.delete(endpoint, params);
    }

    /**
     * Executa upload multipart/form-data com token Bearer quando autenticado.
     */
    static upload(endpoint, formData)
    {
        let url = Model.getBaseUrl() + endpoint.replace(/^\/+/, '');
        let token = Model.getToken();
        let headers = { 'Accept': 'application/json' };
        if (token)
        {
            headers['Authorization'] = 'Bearer ' + token;
        }

        let promise = jQuery.ajax({
            url: url,
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            headers: headers
        });

        promise.fail(function(xhr)
        {
            if (xhr.status === 401)
            {
                Model.logout();
            }
        });

        return promise;
    }

    /**
     * Faz download autenticado de exportacoes CSV preservando o cabecalho Authorization.
     */
    static async downloadCsv(endpoint, filename)
    {
        let url = Model.getBaseUrl() + endpoint.replace(/^\/+/, '');
        let token = Model.getToken();
        let res = await fetch(url, {
            method: 'GET',
            headers: token ? { 'Authorization': 'Bearer ' + token } : {}
        });

        if (!res.ok)
        {
            throw new Error('Falha ao exportar arquivo CSV.');
        }

        let blob = await res.blob();
        let link = document.createElement('a');
        let objectUrl = URL.createObjectURL(blob);
        link.href = objectUrl;
        link.download = filename || 'exportacao_swordbh.csv';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        URL.revokeObjectURL(objectUrl);
    }

    /**
     * Escapa caracteres HTML para prevenir XSS ao renderizar dados do usuario/API.
     */
    static esc(value)
    {
        return String(value ?? '').replace(/[&<>"']/g, function(ch)
        {
            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            };
            return map[ch] || ch;
        });
    }

    /**
     * Converte caminhos relativos de upload da API e links conhecidos para URL de imagem exibivel.
     * Links de paginas HTML externas (ex.: chatgpt.com, pinterest/pin.it) retornam null para evitar erros ORB.
     */
    static resolveMediaUrl(path)
    {
        if (!path)
        {
            return null;
        }
        let clean = String(path).trim();
        if (!clean)
        {
            return null;
        }
        if (clean.startsWith('data:'))
        {
            return clean;
        }
        if (clean.startsWith('uploads/'))
        {
            return Model.getBaseUrl() + clean;
        }

        // Converte link de visualizacao do Google Drive para miniatura direta
        let driveMatch = clean.match(/drive\.google\.com\/file\/d\/([^/]+)/i);
        if (driveMatch && driveMatch[1])
        {
            return 'https://drive.google.com/thumbnail?id=' + driveMatch[1] + '&sz=w800';
        }

        // Evita carregar paginas HTML completas como <img> (causa ERR_BLOCKED_BY_ORB)
        if (/^https?:\/\/(chatgpt\.com|chat\.openai\.com|pin\.it|([a-z0-9-]+\.)?pinterest\.com)\//i.test(clean))
        {
            return null;
        }

        return clean;
    }

    /**
     * Formata data ISO (YYYY-MM-DD) para pt-BR extenso.
     */
    static formatDate(isoDate)
    {
        if (!isoDate)
        {
            return '-';
        }
        let base = String(isoDate).slice(0, 10);
        let d = new Date(base + 'T12:00:00');
        if (isNaN(d.getTime()))
        {
            return isoDate;
        }
        return d.toLocaleDateString('pt-BR', { day: '2-digit', month: 'long', year: 'numeric' });
    }

    /**
     * Formata data/hora MySQL ou ISO para pt-BR (dd/mm/aaaa hh:mm).
     */
    static formatDateTime(isoDateTime)
    {
        if (!isoDateTime)
        {
            return '-';
        }
        let normalized = String(isoDateTime).replace(' ', 'T');
        let d = new Date(normalized);
        if (isNaN(d.getTime()))
        {
            return isoDateTime;
        }
        return d.toLocaleString('pt-BR', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    /**
     * Traduz o identificador tecnico de etapa do evento para texto legivel.
     */
    static stageLabel(stage)
    {
        const map = {
            rascunho: 'Rascunho',
            cadastro_mesas: 'Cadastro de mesas',
            moderacao_mesas: 'Moderação das mesas',
            inscricoes_abertas: 'Inscrições abertas',
            inscricoes_encerradas: 'Inscrições encerradas',
            concluido: 'Concluído'
        };
        return map[stage] || stage || '-';
    }

    /**
     * Traduz status tecnicos de mesas e inscricoes para exibicao em pt-BR.
     */
    static statusLabel(status)
    {
        const map = {
            rascunho: 'Rascunho',
            publicado: 'Publicado',
            pendente: 'Pendente',
            aprovada: 'Aprovada',
            rejeitada: 'Rejeitada',
            titular: 'Titular',
            reserva: 'Lista de reserva',
            rejeitado: 'Rejeitado',
            cancelado: 'Cancelado',
            enviado: 'Enviado',
            erro: 'Erro',
            desativado: 'Desativado',
            evento: 'Evento',
            independente: 'Independente'
        };
        return map[status] || status || '-';
    }

    /**
     * Retorna a cor visual do selo (pill) de acordo com o status ou etapa.
     */
    static statusTone(value)
    {
        if (/^(aprovada|publicado|titular|inscricoes_abertas|enviado)$/i.test(value))
        {
            return 'green';
        }
        if (/^(pendente|reserva|cadastro_mesas|moderacao_mesas|desativado)$/i.test(value))
        {
            return 'yellow';
        }
        if (/^(rejeitada|rejeitado|cancelado|erro)$/i.test(value))
        {
            return 'red';
        }
        if (/^(evento|concluido)$/i.test(value))
        {
            return 'blue';
        }
        return 'dim';
    }

    /**
     * Extrai mensagem de erro legivel de uma falha AJAX jQuery.
     */
    static extractError(xhr, fallback = 'Nao foi possivel concluir a operacao.')
    {
        if (xhr && xhr.responseJSON)
        {
            return xhr.responseJSON.error || xhr.responseJSON.message || fallback;
        }
        if (xhr && xhr.responseText)
        {
            try
            {
                let parsed = JSON.parse(xhr.responseText);
                return parsed.error || parsed.message || fallback;
            }
            catch (e)
            {
                return fallback;
            }
        }
        return fallback;
    }

    /**
     * Exibe notificacao toast via renderer do Kore.
     */
    static toast(message, variant = 'info')
    {
        let container = document.getElementById('swordToastContainer');
        if (!container)
        {
            return;
        }

        let id = 'toast_' + Date.now() + '_' + Math.floor(Math.random() * 1000);
        let html = UI.getRenderer().toastItem(id, message, variant);
        jQuery(container).append(html);

        let toastEl = document.getElementById(id);
        if (toastEl)
        {
            toastEl.addEventListener('hidden.bs.toast', function()
            {
                jQuery(toastEl).remove();
            });
            bootstrap.Toast.getOrCreateInstance(toastEl, { delay: 4200 }).show();
        }
    }

    /**
     * Abre modal Bootstrap dinamico sem usar dialogos nativos do navegador.
     */
    static openModal(title, bodyHtml, options = {})
    {
        let host = document.getElementById('swordModalHost');
        if (!host)
        {
            return;
        }

        jQuery('#swordActiveModal').remove();

        let modalId = 'swordActiveModal';
        let submitLabel = options.submitLabel || 'Salvar';
        let hideFooter = Boolean(options.hideFooter);
        let size = options.size || '';
        let formId = options.formId || 'swordModalForm';

        let footerHtml = hideFooter
            ? ''
            : UI.getRenderer().modalDefaultFooter(submitLabel);

        let markup = UI.getRenderer().modalMarkup(modalId, title, bodyHtml, footerHtml, size, formId, !hideFooter);
        jQuery(host).html(markup);

        let modalEl = document.getElementById(modalId);
        let instance = new bootstrap.Modal(modalEl);

        jQuery(modalEl).on('hidden.bs.modal', function()
        {
            jQuery(modalEl).remove();
        });

        if (!hideFooter && typeof options.onSubmit === 'function')
        {
            jQuery('#' + formId).on('submit', function(ev)
            {
                ev.preventDefault();
                options.onSubmit(new FormData(ev.currentTarget), instance);
            });
        }

        if (typeof options.onReady === 'function')
        {
            options.onReady(modalEl, instance);
        }

        instance.show();
        return instance;
    }

    /**
     * Exibe modal de confirmacao substituindo confirm().
     */
    static confirmDialog(title, message, onConfirm, submitLabel = 'Confirmar')
    {
        let bodyHtml = UI.p(SwordApi.esc(message), 'mb-0');
        return SwordApi.openModal(title, bodyHtml, {
            submitLabel: submitLabel,
            onSubmit: function(_formData, modalInstance)
            {
                modalInstance.hide();
                if (typeof onConfirm === 'function')
                {
                    onConfirm();
                }
            }
        });
    }

    /**
     * Retorna true se houver token de sessao salvo.
     */
    static isAuthenticated()
    {
        return Boolean(Model.getToken());
    }

    /**
     * Retorna os dados do usuario logado.
     */
    static getUser()
    {
        return Model.getUser();
    }

    /**
     * Verifica se o usuario logado possui perfil administrador geral.
     */
    static isAdmin()
    {
        let user = SwordApi.getUser();
        return Boolean(user && user.role === 'admin');
    }

    /**
     * Encerra sessao no backend e limpa storage local.
     */
    static logout()
    {
        if (Model.getToken())
        {
            Model.post('auth/logout', {}).always(function()
            {
                Model.logout();
            });
            return;
        }
        Model.logout();
    }
}
