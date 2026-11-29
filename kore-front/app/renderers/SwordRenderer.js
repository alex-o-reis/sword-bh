/**
 * SwordRenderer — Custom Renderer do Portal SWORD-BH sobre BootstrapRenderer.
 * Centraliza todo o markup HTML reutilizavel do portal publico, formularios oficiais,
 * painel do mestre e painel administrativo, garantindo zero HTML inline em views e controllers.
 */
class SwordRenderer extends BootstrapRenderer
{
    constructor()
    {
        super('Sword BH Taverna');
    }

    // ==================== COMPONENTES BASE ====================

    /**
     * Renderiza <select> padrao Bootstrap 5 (sem smartbox), ideal para formularios e modais.
     */
    simpleSelect(id, required = false, label = '', options = [])
    {
        let self = this;
        let optsHtml = (options || []).map(function(opt)
        {
            let attrs = { value: opt.value };
            if (opt.selected)
            {
                attrs.selected = 'selected';
            }
            if (opt.disabled)
            {
                attrs.disabled = 'disabled';
            }
            return self.element('option', attrs, SwordApi.esc(opt.text || opt.label || opt.value));
        }).join('');

        let selectAttrs = { class: 'form-select', id: id, name: id };
        if (required)
        {
            selectAttrs.required = 'required';
        }
        let selectEl = this.element('select', selectAttrs, optsHtml);
        if (!label)
        {
            return selectEl;
        }
        let labelEl = this.element('label', { for: id, class: 'form-label fw-medium' }, SwordApi.esc(label) + (required ? ' *' : ''));
        return this.div('mb-3', labelEl + selectEl);
    }

    /**
     * Renderiza radio button com value explicito.
     */
    choiceRadio(id, name, value, label, checked = false)
    {
        let attrs = {
            class: 'form-check-input',
            type: 'radio',
            id: id,
            name: name,
            value: value
        };
        if (checked)
        {
            attrs.checked = 'checked';
        }
        let inputEl = this.element('input', attrs);
        let labelEl = this.element('label', { class: 'form-check-label', for: id }, SwordApi.esc(label));
        return this.div('form-check mb-2', inputEl + labelEl);
    }

    /**
     * Renderiza checkbox com name e value explicitos.
     */
    choiceCheckbox(id, name, value, label, checked = false)
    {
        let attrs = {
            class: 'form-check-input',
            type: 'checkbox',
            id: id,
            name: name,
            value: value
        };
        if (checked)
        {
            attrs.checked = 'checked';
        }
        let inputEl = this.element('input', attrs);
        let labelEl = this.element('label', { class: 'form-check-label', for: id }, SwordApi.esc(label));
        return this.div('form-check mb-2', inputEl + labelEl);
    }

    pageHeading(eyebrow, title, subtitle = '')
    {
        return this.element('section', { class: 'container page-kicker' },
            this.div('eyebrow', SwordApi.esc(eyebrow))
            + this.h1(SwordApi.esc(title), 'h2 mt-2')
            + (subtitle ? this.p(SwordApi.esc(subtitle), 'muted') : '')
            + this.div('divider-fancy', '')
        );
    }

    pill(text, tone = 'dim')
    {
        return this.span('pill ' + SwordApi.esc(tone), SwordApi.esc(text));
    }

    loadingState(message = 'Carregando dados da taverna...')
    {
        return this.div('container py-5 text-center',
            this.div('spinner-border text-warning mb-3', '', { role: 'status' })
            + this.p(SwordApi.esc(message), 'muted')
        );
    }

    emptyState(message)
    {
        return this.div('surface empty', SwordApi.esc(message));
    }

    toastItem(id, message, variant = 'info')
    {
        let iconMap = {
            success: 'bi-check-circle-fill text-success',
            danger: 'bi-exclamation-triangle-fill text-danger',
            warning: 'bi-exclamation-circle-fill text-warning',
            info: 'bi-stars text-warning'
        };
        let iconClass = iconMap[variant] || iconMap.info;
        let body = this.div('d-flex align-items-center',
            this.div('toast-body d-flex align-items-center gap-2',
                this.element('i', { class: 'bi ' + iconClass }, '')
                + this.span('', SwordApi.esc(message))
            )
            + this.element('button', {
                type: 'button',
                class: 'btn-close btn-close-white m-auto me-2',
                'data-bs-dismiss': 'toast',
                'aria-label': 'Fechar'
            }, '')
        );
        return this.div('toast text-bg-dark border-gold', body, { id: id, role: 'status', 'aria-live': 'polite' });
    }

    modalDefaultFooter(submitLabel = 'Salvar')
    {
        return this.element('button', {
            type: 'button',
            class: 'outline-btn',
            'data-bs-dismiss': 'modal'
        }, 'Cancelar')
        + this.element('button', {
            type: 'submit',
            class: 'gold-btn'
        }, SwordApi.esc(submitLabel));
    }

    modalMarkup(id, title, bodyHtml, footerHtml = '', size = '', formId = 'swordModalForm', wrapForm = true)
    {
        let scrollCls = size === 'modal-lg' ? ' modal-dialog-scrollable' : '';
        let dialogClass = 'modal-dialog modal-dialog-centered' + scrollCls + (size ? ' ' + size : '');
        let header = this.div('modal-header',
            this.h5(SwordApi.esc(title), 'modal-title')
            + this.element('button', {
                type: 'button',
                class: 'btn-close',
                'data-bs-dismiss': 'modal',
                'aria-label': 'Fechar'
            }, '')
        );
        let body = this.div('modal-body', bodyHtml);
        let footer = footerHtml ? this.div('modal-footer', footerHtml) : '';
        let inner = wrapForm
            ? this.element('form', { id: formId }, body + footer)
            : (body + footer);

        return this.div('modal fade',
            this.div(dialogClass,
                this.div('modal-content', header + inner)
            ),
            { id: id, tabindex: '-1', 'aria-hidden': 'true' }
        );
    }

    blogSidebar(recentPosts = [], topPosts = [])
    {
        let recentHtml = recentPosts.slice(0, 4).map(function(p)
        {
            return UI.div('item-row',
                UI.a(SwordApi.esc(p.title), '#/noticia/' + p.id)
                + UI.div('muted small mt-1', SwordApi.formatDate(p.published_at || p.created_at))
            );
        }).join('') || this.p('Nenhuma publicação ainda.', 'muted small mb-0');

        let topHtml = topPosts.slice(0, 4).map(function(p)
        {
            return UI.div('item-row',
                UI.a(SwordApi.esc(p.title), '#/noticia/' + p.id)
                + UI.div('muted small mt-1', Number(p.views_count || 0).toLocaleString('pt-BR') + ' visualizações')
            );
        }).join('') || this.p('Sem leituras registradas.', 'muted small mb-0');

        return this.element('aside', { class: 'sidebar' },
            this.div('surface cardpad',
                this.div('eyebrow mb-2', 'Crônicas recentes')
                + this.h4('Últimas notícias', 'h6')
                + recentHtml
            )
            + this.div('surface cardpad',
                this.div('eyebrow mb-2', 'Mais lidas')
                + this.h4('As mais visualizadas', 'h6')
                + topHtml
            )
        );
    }

    // ==================== PORTAL PUBLICO ====================

    homePage(events = [], posts = [])
    {
        let self = this;
        let sceneImgs = ['castelo.jpg', 'floresta.jpg', 'lua.jpg'];
        let newsImgs = ['noticia-encontro.jpg', 'noticia-rpg.jpg', 'noticia-livros.jpg'];

        let heroSection = this.element('section', { class: 'home-hero container-fluid' },
            this.div('hero-tavern',
                this.div('container',
                    this.div('royal-frame hero-panel',
                        this.div('row align-items-center gy-4',
                            this.div('col-lg-7 hero-copy',
                                this.div('eyebrow', '✦ SWORD BH · ASSOCIAÇÃO DE RPG DE BELO HORIZONTE ✦')
                                + this.h1('Seu próximo ' + this.span('gold', 'grande capítulo') + ' começa aqui.')
                                + this.p('Descubra encontros, escolha sua mesa e compartilhe histórias que vão muito além dos dados.', 'mb-4')
                                + this.div('d-flex flex-wrap gap-3 mb-4',
                                    this.a('⚔  Explorar eventos', '#/eventos', '', 'gold-btn fantasy-button')
                                    + this.a('▤  Ler as crônicas', '#/blog', '', 'outline-btn fantasy-button')
                                )
                                + this.div('hero-facts',
                                    this.span('', '⚔  Mesas para todos os níveis')
                                    + this.span('', '✧  Aventuras compartilhadas')
                                    + this.span('', '♜  Comunidade aberta')
                                )
                            )
                            + this.div('col-lg-5 text-center',
                                this.img('app/assets/img/logo-transparente.png', 'Escudo Sword BH', 'hero-emblem')
                            )
                        )
                    )
                )
            )
        );

        let eventCards = events.slice(0, 2).map(function(ev, i)
        {
            let artSrc = SwordApi.resolveMediaUrl(ev.flyer_url) || ('app/assets/img/' + sceneImgs[i % sceneImgs.length]);
            return self.div('col-md-6',
                self.element('article', { class: 'fantasy-event' },
                    self.a(self.img(artSrc, ev.title, 'card-scene'), '#/evento/' + ev.id)
                    + self.div('fantasy-event-body',
                        self.h3(SwordApi.esc(ev.title))
                        + self.div('fantasy-meta', '◷ ' + SwordApi.formatDate(ev.event_date))
                        + self.div('fantasy-meta', '♟ ' + Number(ev.approved_tables_count || 0) + ' mesas aprovadas')
                        + self.div('mt-2', self.pill(SwordApi.stageLabel(ev.stage), SwordApi.statusTone(ev.stage)))
                        + self.a('Conhecer evento →', '#/evento/' + ev.id, '', 'card-link-fantasy')
                    )
                )
            );
        }).join('') || this.div('col-12', this.emptyState('Nenhum evento publicado no momento.'));

        let newsCards = posts.slice(0, 3).map(function(post, i)
        {
            let imgSrc = SwordApi.resolveMediaUrl(post.cover_image_url) || ('app/assets/img/' + newsImgs[i % newsImgs.length]);
            return self.a(
                self.img(imgSrc, post.title)
                + self.span('',
                    self.strong(SwordApi.esc(post.title))
                    + self.small(SwordApi.formatDate(post.published_at || post.created_at))
                ),
                '#/noticia/' + post.id,
                '',
                'fantasy-news'
            );
        }).join('') || this.p('Nenhuma crônica publicada ainda.', 'muted small');

        let boardSection = this.element('section', { class: 'home-content container-fluid' },
            this.div('container',
                this.div('royal-frame home-board',
                    this.div('row g-4',
                        this.div('col-xl-8',
                            this.div('parchment-board',
                                this.div('section-heading-fantasy',
                                    this.div('',
                                        this.div('eyebrow', '⚔ PRÓXIMAS JORNADAS')
                                        + this.h2('Eventos no horizonte')
                                    )
                                    + this.a('Ver calendário →', '#/eventos', '', 'outline-btn small-btn')
                                )
                                + this.div('row g-3', eventCards)
                                + this.div('d-flex justify-content-end mt-3',
                                    this.a('Explorar calendário completo →', '#/eventos', '', 'small text-decoration-underline')
                                )
                            )
                        )
                        + this.div('col-xl-4',
                            this.div('parchment-board latest-board',
                                this.div('section-heading-fantasy',
                                    this.div('',
                                        this.div('eyebrow', '✒ CRÔNICAS DA GUILDA')
                                        + this.h2('Últimas notícias')
                                    )
                                )
                                + this.div('news-scroll', newsCards)
                                + this.div('pt-3', this.a('Todas as crônicas →', '#/blog', '', 'card-link-fantasy'))
                            )
                        )
                    )
                )
                + this.div('home-gold-divider', '✦ ⚔ ✦')
            )
        );

        return this.div('fantasy-home', heroSection + boardSection);
    }

    calendarWidget(year, month, events = [])
    {
        let firstDay = new Date(year, month, 1).getDay();
        let daysInMonth = new Date(year, month + 1, 0).getDate();
        let cells = '';

        for (let i = 0; i < firstDay; i++)
        {
            cells += this.div('cal-day muted-day', '');
        }

        for (let d = 1; d <= daysInMonth; d++)
        {
            let key = year + '-' + String(month + 1).padStart(2, '0') + '-' + String(d).padStart(2, '0');
            let dayEvents = events.filter(function(ev)
            {
                return String(ev.event_date).slice(0, 10) === key;
            });
            let links = dayEvents.map(function(ev)
            {
                return UI.a(SwordApi.esc(ev.title), '#/evento/' + ev.id, '', '', { title: ev.title });
            }).join('');

            cells += this.div('cal-day', this.strong(String(d)) + links);
        }

        let monthTitle = new Date(year, month, 1).toLocaleDateString('pt-BR', { month: 'long', year: 'numeric' });
        let weekHeaders = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'].map(function(dayName)
        {
            return UI.span('', dayName);
        }).join('');

        return this.div('surface cardpad',
            this.div('d-flex align-items-center justify-content-between mb-4 gap-2',
                this.element('button', { type: 'button', class: 'outline-btn js-cal-month', 'data-dir': '-1' }, '‹')
                + this.h3(SwordApi.esc(monthTitle), 'h5 mb-0 text-center text-capitalize')
                + this.element('button', { type: 'button', class: 'outline-btn js-cal-month', 'data-dir': '1' }, '›')
            )
            + this.div('calendar-head mb-2', weekHeaders)
            + this.div('calendar-grid', cells)
        );
    }

    eventsPage(year, month, events = [])
    {
        let self = this;
        let upcomingList = events.map(function(ev)
        {
            return self.div('item-row',
                self.div('eyebrow', SwordApi.formatDate(ev.event_date))
                + self.a(SwordApi.esc(ev.title), '#/evento/' + ev.id)
                + self.div('muted small', SwordApi.esc(ev.venue_name))
            );
        }).join('') || this.p('Nenhum encontro publicado.', 'muted small mb-0');

        let cardsHtml = events.map(function(ev)
        {
            let art = ev.flyer_url
                ? self.img(SwordApi.resolveMediaUrl(ev.flyer_url), ev.title, 'w-100 h-100', { style: 'object-fit: cover;' })
                : self.span('', '⚔️');
            return self.div('col-md-6 col-xl-4',
                self.element('article', { class: 'surface event-card' },
                    self.div('event-art', art)
                    + self.div('body',
                        self.div('eyebrow', SwordApi.formatDate(ev.event_date))
                        + self.h3(SwordApi.esc(ev.title), 'mt-2')
                        + self.div('meta', '⌖ ' + SwordApi.esc(ev.venue_name) + ' · ' + SwordApi.esc(ev.start_time) + '–' + SwordApi.esc(ev.end_time) + '<br>◈ ' + Number(ev.approved_tables_count || 0) + ' mesa(s) aprovada(s)')
                        + self.pill(SwordApi.stageLabel(ev.stage), SwordApi.statusTone(ev.stage))
                        + self.div('mt-3', self.a('Ver evento →', '#/evento/' + ev.id, '', 'outline-btn d-inline-block'))
                    )
                )
            );
        }).join('') || this.div('col-12', this.emptyState('Ainda não existem eventos publicados.'));

        return this.pageHeading('Agenda da guilda', 'Calendário de eventos', 'Veja as datas confirmadas, conheça as mesas e inscreva-se quando a etapa estiver aberta.')
            + this.element('section', { class: 'container pb-5' },
                this.div('row g-4',
                    this.div('col-xl-8', this.calendarWidget(year, month, events))
                    + this.div('col-xl-4',
                        this.div('surface cardpad',
                            this.h3('Próximos encontros', 'h5')
                            + upcomingList
                        )
                    )
                )
                + this.div('section-head mt-5', this.h2('Todos os eventos publicados'))
                + this.div('row g-4', cardsHtml)
            );
    }

    eventDetailPage(event, recentPosts = [], topPosts = [])
    {
        let self = this;
        let tables = Array.isArray(event.tables) ? event.tables : [];
        let flyerSrc = SwordApi.resolveMediaUrl(event.flyer_url);

        let infoLines = this.div('d-flex justify-content-between flex-wrap gap-2 align-items-center',
            this.div('eyebrow', 'Sobre o evento')
            + this.pill(SwordApi.stageLabel(event.stage), SwordApi.statusTone(event.stage))
        )
        + (event.description ? this.p(SwordApi.esc(event.description), 'mt-3') : '')
        + (event.rules_text ? this.div('synopsis-readonly-box mb-3', SwordApi.esc(event.rules_text)) : '')
        + this.div('row g-2 small muted',
            this.div('col-md-6', '⌖ ' + SwordApi.esc(event.venue_name) + (event.venue_address ? ' — ' + SwordApi.esc(event.venue_address) : ''))
            + this.div('col-md-6', '◷ Horário: ' + SwordApi.esc(event.start_time) + ' às ' + SwordApi.esc(event.end_time) + ' (Mestres às ' + SwordApi.esc(event.master_arrival_time) + ')')
        );

        let actionBar = '';
        if (event.is_masters_open)
        {
            actionBar = this.div('mt-4 d-flex flex-wrap gap-2',
                this.a('⚔ Inscrever mesa como Mestre', '#/cadastrar-mesa/' + event.id, '', 'gold-btn')
            );
        }
        else if (event.is_players_open)
        {
            actionBar = this.div('mt-4 d-flex flex-wrap gap-2',
                this.a('🎲 Abrir Formulário de Inscrição de Jogadores', '#/inscricao/' + event.id, '', 'gold-btn')
            );
        }

        let flyerBlock = flyerSrc
            ? this.div('surface cardpad mb-4 text-center', this.img(flyerSrc, event.title, 'event-flyer-img'))
            : '';

        let tablesHtml = tables.map(function(t)
        {
            let slots = Number(t.player_slots || 0);
            let titular = Number(t.titular_count || 0);
            let pending = Number(t.pending_count || 0);
            let available = Math.max(0, slots - titular);
            let pct = slots > 0 ? Math.min(100, Math.round((titular / slots) * 100)) : 0;
            let imgUrl = SwordApi.resolveMediaUrl(t.image_url);

            let badgeText = t.is_full ? 'LOTADA! · Lista de reserva' : available + ' vaga(s) titular(es)';
            let badgeTone = t.is_full ? 'red' : 'green';
            let audienceHtml = t.audience_badge
                ? self.div('mt-2', self.pill(t.audience_badge, 'yellow'))
                : '';

            let btnHtml = event.is_players_open
                ? self.a(t.is_full ? 'Entrar na reserva' : 'Inscrever-se nesta mesa', '#/inscricao/' + event.id + '/' + t.id, '', 'outline-btn small-btn d-inline-block')
                : '';

            let extRefHtml = (!imgUrl && t.image_url)
                ? self.div('mb-2', self.a('🔗 Ver imagem de referência externa', t.image_url, '_blank', 'small text-decoration-underline'))
                : '';

            return self.div('surface cardpad mb-3',
                self.div('row g-3 align-items-start',
                    (imgUrl ? self.div('col-md-3', self.img(imgUrl, t.game_title, 'table-cover-thumb')) : '')
                    + self.div(imgUrl ? 'col-md-9' : 'col-12',
                        self.div('d-flex justify-content-between flex-wrap gap-2 align-items-start',
                            self.div('',
                                self.div('eyebrow', 'Mesa ' + SwordApi.esc(t.table_number) + ' · ' + SwordApi.esc(t.game_category))
                                + self.h3(SwordApi.esc(t.game_title), 'h5 mt-1')
                            )
                            + self.pill(badgeText, badgeTone)
                        )
                        + audienceHtml
                        + self.p(SwordApi.esc(t.final_synopsis), 'muted mt-2 mb-3', { style: 'white-space: pre-line;' })
                        + extRefHtml
                        + self.div('row g-2 align-items-end',
                            self.div('col-sm-7',
                                self.div('small', 'Mestre: ' + self.strong(SwordApi.esc(t.master_name)) + ' · ' + titular + '/' + slots + ' titulares' + (pending > 0 ? ' · ' + pending + ' pendente(s)' : ''))
                                + self.div('progress mt-2', self.div('progress-bar', '', { style: 'width:' + pct + '%' }))
                            )
                            + self.div('col-sm-5 text-sm-end', btnHtml)
                        )
                    )
                )
            );
        }).join('') || this.emptyState('Ainda não há mesas aprovadas para este encontro.');

        return this.pageHeading('Agenda da guilda', event.title, SwordApi.formatDate(event.event_date) + ' · ' + event.venue_name)
            + this.element('section', { class: 'container pb-5' },
                this.div('row g-4',
                    this.div('col-lg-8',
                        flyerBlock
                        + this.div('surface cardpad mb-4', infoLines + actionBar)
                        + this.div('section-head',
                            this.h2('Mesas confirmadas')
                            + this.span('muted', tables.length + ' mesa(s)')
                        )
                        + tablesHtml
                    )
                    + this.div('col-lg-4', this.blogSidebar(recentPosts, topPosts))
                )
            );
    }

    // ==================== FORMULARIOS OFICIAIS E PAINEL DO MESTRE ====================

    masterFormPage(event)
    {
        let flyerSrc = SwordApi.resolveMediaUrl(event.flyer_url);
        let maxSlots = Number(event.max_player_slots || 5);
        let headerCard = this.div('surface cardpad mb-4',
            (flyerSrc ? this.div('text-center mb-3', this.img(flyerSrc, event.title, 'event-flyer-img')) : '')
            + this.div('d-flex justify-content-between flex-wrap gap-2 mb-2',
                this.div('eyebrow', '1ª Etapa · Chamado para Mestres')
                + this.pill(SwordApi.stageLabel(event.stage), SwordApi.statusTone(event.stage))
            )
            + this.p(SwordApi.esc(event.description || ''), 'mb-2')
            + this.div('synopsis-readonly-box mb-2',
                '📅 Data: ' + SwordApi.formatDate(event.event_date)
                + '\n⏰ Início das mesas: ' + event.start_time + ' às ' + event.end_time + ' (Chegada dos mestres até ' + event.master_arrival_time + ')'
                + '\n📍 Local: ' + event.venue_name + (event.venue_address ? ' — ' + event.venue_address : '')
                + '\n👥 Limite total por mesa: ' + event.max_table_seats + ' pessoas (até ' + maxSlots + ' vagas de jogadores)'
                + (event.rules_text ? '\n\n' + event.rules_text : '')
            )
        );

        let formBody = !event.is_masters_open
            ? this.div('surface cardpad', this.p('O cadastro de mesas para este evento está encerrado no momento.', 'mb-3') + this.a('← Voltar ao evento', '#/evento/' + event.id, '', 'outline-btn'))
            : this.element('form', { id: 'formCadastroMestre', class: 'surface cardpad' },
                this.div('row g-3',
                    this.div('col-md-6', this.input('text', 'master_name', true, '1. Qual é seu nome?'))
                    + this.div('col-md-6', this.input('text', 'master_whatsapp', true, '2. Qual é seu ZAP?', '', false, '', null, null, null, null))
                    + this.div('col-md-8', this.input('text', 'game_title', true, '3. Qual jogo vai levar? (Ex.: Call of Cthulhu, D&D, etc.)'))
                    + this.div('col-md-4', this.simpleSelect('game_category', true, 'Categoria', [
                        { value: 'RPG', text: 'RPG', selected: true },
                        { value: 'Board Game', text: 'Board Game' },
                        { value: 'Card Game', text: 'Card Game' },
                        { value: 'War Game', text: 'War Game' },
                        { value: 'Outro', text: 'Outro' }
                    ]))
                    + this.div('col-12',
                        this.element('label', { class: 'form-label d-block' }, '4. Sua mesa será exclusiva para algum público específico? (Responda apenas em caso afirmativo)')
                        + this.div('row g-2',
                            this.div('col-sm-6 col-md-4', this.choiceRadio('aud_nenhum', 'target_audience_type', 'nenhum', 'Sem restrição (aberto)', true))
                            + this.div('col-sm-6 col-md-4', this.choiceRadio('aud_infanto', 'target_audience_type', 'infanto_juvenil', 'Público infanto-juvenil'))
                            + this.div('col-sm-6 col-md-4', this.choiceRadio('aud_fem', 'target_audience_type', 'feminino', 'Público feminino'))
                            + this.div('col-sm-6 col-md-4', this.choiceRadio('aud_lgbt', 'target_audience_type', 'lgbtqiapn', 'Público LGBTQIAPN+'))
                            + this.div('col-sm-6 col-md-4', this.choiceRadio('aud_outro', 'target_audience_type', 'outro', 'Outro (ex.: maiores de 18)'))
                        )
                        + this.div('mt-2 d-none', this.input('text', 'target_audience_label', false, 'Especifique o público / classificação indicativa'), { id: 'wrapAudienceCustom' })
                    )
                    + this.div('col-12', this.textarea('5. Escreva uma sinopse da sua aventura de RPG ou explique como é o jogo que pretende levar. *', 'synopsis', 5))
                    + this.div('col-md-6', this.input('url', 'image_url', false, '6. Link de imagem ilustrativa para divulgação (opcional)'))
                    + this.div('col-md-6', this.fileUpload('image_file', 'Ou envie uma imagem do seu dispositivo (JPG/PNG/WEBP)', false, 'image/jpeg,image/png,image/webp'))
                    + this.div('col-md-6', this.input('number', 'player_slots', true, '7. Você pode abrir até ' + maxSlots + ' vagas na sua mesa. Quantas serão?', String(maxSlots), false, '', null, 1, maxSlots, 1))
                    + this.div('col-12 d-flex flex-wrap gap-3 pt-2',
                        this.element('button', { type: 'submit', class: 'gold-btn', id: 'btnSubmitMestre' }, 'Enviar mesa para curadoria')
                        + this.a('Cancelar', '#/evento/' + event.id, '', 'outline-btn')
                    )
                )
            );

        return this.pageHeading('Inscrição de Mestres', event.title, 'Preencha os dados da mesa para avaliação da organização')
            + this.element('section', { class: 'container pb-5' },
                this.div('row justify-content-center',
                    this.div('col-lg-9', headerCard + formBody)
                )
            );
    }

    masterSubmittedPanel(event, result)
    {
        let magicHash = '#/painel-mestre/' + result.master_token;
        let fullUrl = window.location.origin + window.location.pathname + magicHash;
        return this.div('surface cardpad',
            this.h3('Mesa enviada para curadoria!', 'h4 gold')
            + this.p(SwordApi.esc(result.message), 'mt-2')
            + this.div('synopsis-readonly-box mb-3',
                'Guarde seu link exclusivo do Painel do Mestre. Quando as inscrições abrirem, você também receberá os avisos pelo WhatsApp:\n' + fullUrl
            )
            + this.div('d-flex flex-wrap gap-2',
                this.a('Abrir Painel do Mestre', magicHash, '', 'gold-btn')
                + this.a('Voltar ao evento', '#/evento/' + event.id, '', 'outline-btn')
            )
        );
    }

    playerFormPage(event, preselectedTableId = 0)
    {
        let self = this;
        let tables = Array.isArray(event.tables) ? event.tables : [];
        let flyerSrc = SwordApi.resolveMediaUrl(event.flyer_url);

        let catalogItems = tables.map(function(t)
        {
            let num = SwordApi.esc(t.table_number);
            let fullBadge = t.is_full ? self.pill('LOTADA!', 'red') + ' ' : '';
            let audBadge = t.audience_badge ? self.pill(t.audience_badge, 'yellow') : '';
            let imgUrl = SwordApi.resolveMediaUrl(t.image_url);
            return self.div('item-row',
                self.div('row g-3',
                    (imgUrl ? self.div('col-sm-3', self.img(imgUrl, t.game_title, 'table-cover-thumb')) : '')
                    + self.div(imgUrl ? 'col-sm-9' : 'col-12',
                        self.div('d-flex flex-wrap gap-2 align-items-center mb-1',
                            self.strong(num + ' - ' + SwordApi.esc(t.game_title), 'gold')
                            + fullBadge
                            + audBadge
                        )
                        + self.div('small muted mb-2', 'Mestre ' + SwordApi.esc(t.master_name) + ' · ' + Number(t.titular_count || 0) + '/' + Number(t.player_slots || 0) + ' titulares · ' + Number(t.pending_count || 0) + ' pendente(s)')
                        + self.p(SwordApi.esc(t.final_synopsis), 'mb-0 small', { style: 'white-space: pre-line;' })
                        + ((!imgUrl && t.image_url) ? self.div('mt-1', self.a('🔗 Ver imagem de referência', t.image_url, '_blank', 'small text-decoration-underline')) : '')
                    )
                )
            );
        }).join('');

        let headerBlock = this.div('surface cardpad mb-4',
            (flyerSrc ? this.div('text-center mb-3', this.img(flyerSrc, event.title, 'event-flyer-img')) : '')
            + this.div('eyebrow mb-2', '2ª Etapa · Inscrição de Jogadores')
            + this.p(SwordApi.esc(event.description || ''), 'mb-2')
            + this.div('small muted mb-3', '📅 ' + SwordApi.formatDate(event.event_date) + ' · ⏰ ' + event.start_time + ' às ' + event.end_time + ' · 📍 ' + SwordApi.esc(event.venue_name))
            + this.h4('Mesas do evento (' + tables.length + ')', 'h6 gold mb-2')
            + (catalogItems || this.p('Nenhuma mesa aprovada disponível.', 'muted'))
        );

        let primaryOptions = tables.map(function(t)
        {
            let full = Boolean(t.is_full);
            let labelText = SwordApi.esc(t.table_number + ' - ' + t.game_title + ' (Mestre ' + t.master_name + ')' + (full ? ' — LOTADA!' : ' — ' + t.available_slots + ' vaga(s)'));
            let inputAttrs = {
                class: 'form-check-input me-2 js-primary-table',
                type: 'radio',
                name: 'primary_table_id',
                id: 'primary_tbl_' + t.id,
                value: String(t.id),
                required: true
            };
            if (full)
            {
                inputAttrs.disabled = true;
            }
            if (!full && Number(preselectedTableId) === Number(t.id))
            {
                inputAttrs.checked = true;
            }

            return self.element('label', {
                for: 'primary_tbl_' + t.id,
                class: 'table-option-card mb-2' + (full ? ' is-full' : '')
            },
                self.element('input', inputAttrs)
                + self.span('', labelText)
            );
        }).join('');

        let reserveOptions = self.element('label', { for: 'reserve_tbl_none', class: 'table-option-card mb-2' },
            self.element('input', { class: 'form-check-input me-2', type: 'radio', name: 'reserve_table_id', id: 'reserve_tbl_none', value: '', checked: true })
            + self.span('', 'Não desejo lista de reserva')
        )
        + tables.map(function(t)
        {
            return self.element('label', { for: 'reserve_tbl_' + t.id, class: 'table-option-card mb-2' },
                self.element('input', {
                    class: 'form-check-input me-2',
                    type: 'radio',
                    name: 'reserve_table_id',
                    id: 'reserve_tbl_' + t.id,
                    value: String(t.id)
                })
                + self.span('', SwordApi.esc(t.table_number + ' - ' + t.game_title + (t.is_full ? ' (atualmente lotada)' : '')))
            );
        }).join('');

        let formBlock = !event.is_players_open
            ? this.div('surface cardpad', this.p('As inscrições de jogadores para este evento ainda não estão abertas.', 'mb-3') + this.a('← Voltar ao evento', '#/evento/' + event.id, '', 'outline-btn'))
            : this.element('form', { id: 'formInscricaoJogador', class: 'surface cardpad' },
                this.div('alert alert-warning border-gold bg-transparent text-light small mb-4',
                    'Cada pessoa pode manter apenas uma inscrição ativa por evento. Todas as inscrições entram inicialmente como PENDENTE para confirmação do mestre ou da organização via WhatsApp.'
                )
                + this.div('row g-3',
                    this.div('col-md-6', this.input('text', 'player_name', true, '1. Qual é seu nome?'))
                    + this.div('col-md-6', this.input('text', 'player_whatsapp', true, '2. Qual é seu ZAP?'))
                    + this.div('col-12 mt-3',
                        this.element('label', { class: 'form-label d-block' }, '3. Para qual jogo você gostaria de se inscrever? (1ª opção obrigatória) *')
                        + primaryOptions
                    )
                    + this.div('col-12 mt-3',
                        this.element('label', { class: 'form-label d-block' }, '4. Assinale uma segunda opção, caso tenha interesse de entrar na lista de reserva de alguma outra mesa.')
                        + reserveOptions
                    )
                    + this.div('col-12 d-flex flex-wrap gap-3 pt-2',
                        this.element('button', { type: 'submit', class: 'gold-btn', id: 'btnSubmitJogador' }, 'Enviar solicitação de vaga')
                        + this.a('Voltar ao evento', '#/evento/' + event.id, '', 'outline-btn')
                    )
                )
            );

        return this.pageHeading('Inscrição de Jogadores', event.title, 'Escolha sua mesa titular e, opcionalmente, uma lista de reserva')
            + this.element('section', { class: 'container pb-5' },
                this.div('row justify-content-center',
                    this.div('col-lg-10', headerBlock + formBlock)
                )
            );
    }

    masterPanelPage(event, table, registrations = [])
    {
        let self = this;
        let rows = registrations.map(function(r)
        {
            let actions = self.div('d-flex flex-wrap gap-1',
                self.element('button', { type: 'button', class: 'action-link js-master-decide', 'data-id': r.id, 'data-decision': 'titular' }, 'Aprovar Titular')
                + self.element('button', { type: 'button', class: 'action-link js-master-decide', 'data-id': r.id, 'data-decision': 'reserva' }, 'Lista Reserva')
                + self.element('button', { type: 'button', class: 'action-link js-master-decide', 'data-id': r.id, 'data-decision': 'rejeitado' }, 'Recusar')
                + self.element('button', { type: 'button', class: 'action-link js-master-decide', 'data-id': r.id, 'data-decision': 'cancelado' }, 'Cancelar')
            );

            return self.tr(
                self.td(self.strong(SwordApi.esc(r.player_name)) + self.div('muted small', SwordApi.esc(r.player_whatsapp)))
                + self.td(SwordApi.esc(r.relation_type))
                + self.td(self.pill(SwordApi.statusLabel(r.status), SwordApi.statusTone(r.status)))
                + self.td(SwordApi.formatDateTime(r.created_at))
                + self.td(actions)
            );
        }).join('') || this.tr(this.td('Nenhum jogador inscrito nesta mesa ainda.', 'text-center muted py-4', { colspan: '5' }));

        return this.pageHeading('Painel Exclusivo do Mestre', 'Mesa ' + table.table_number + ' · ' + table.game_title, event.title + ' · Mestre ' + table.master_name)
            + this.element('section', { class: 'container pb-5' },
                this.div('row g-3 mb-4',
                    this.div('col-md-4', this.div('surface metric', this.div('value', table.titular_count + ' / ' + table.player_slots) + this.div('label', 'Vagas Titulares Ocupadas')))
                    + this.div('col-md-4', this.div('surface metric', this.div('value', String(table.pending_count)) + this.div('label', 'Aguardando Aprovação')))
                    + this.div('col-md-4', this.div('surface metric', this.div('value', String(table.available_slots)) + this.div('label', 'Vagas Restantes')))
                )
                + this.div('surface cardpad table-responsive',
                    this.h3('Solicitações na sua mesa', 'h5 mb-3')
                    + this.table(
                        this.thead(this.tr(this.th('Jogador') + this.th('Opção') + this.th('Status') + this.th('Solicitado em') + this.th('Ações')))
                        + this.tbody(rows),
                        'table table-hover'
                    )
                )
            );
    }

    // ==================== BLOG E GALERIAS ====================

    blogPage(posts = [], categories = [], activeCategory = 'Todas', recentPosts = [], topPosts = [])
    {
        let self = this;
        let filterButtons = [this.element('button', {
            type: 'button',
            class: (activeCategory === 'Todas' ? 'gold-btn' : 'outline-btn') + ' js-blog-cat',
            'data-category': 'Todas'
        }, 'Todas')];

        categories.forEach(function(cat)
        {
            let active = activeCategory === cat.slug || activeCategory === cat.name;
            filterButtons.push(self.element('button', {
                type: 'button',
                class: (active ? 'gold-btn' : 'outline-btn') + ' js-blog-cat',
                'data-category': cat.slug
            }, SwordApi.esc(cat.name)));
        });

        let cards = posts.map(function(p)
        {
            let cover = SwordApi.resolveMediaUrl(p.cover_image_url);
            let art = cover
                ? self.img(cover, p.title, 'w-100 h-100', { style: 'object-fit: cover; border-radius: 5px;' })
                : '📜';
            return self.div('col-md-6',
                self.element('article', { class: 'surface article-card' },
                    self.div('article-image', art)
                    + self.div('body',
                        self.div('eyebrow', SwordApi.formatDate(p.published_at || p.created_at))
                        + self.h3(self.a(SwordApi.esc(p.title), '#/noticia/' + p.id), 'mt-2')
                        + self.p(SwordApi.esc(p.summary || ''), 'muted small')
                        + self.a('Ler matéria →', '#/noticia/' + p.id)
                    )
                )
            );
        }).join('') || this.div('col-12', this.emptyState('Nenhuma publicação encontrada nesta categoria.'));

        return this.pageHeading('Crônicas e novidades', 'Notícias da Sword BH', 'Artigos, novidades e cobertura dos nossos encontros.')
            + this.element('section', { class: 'container pb-5' },
                this.div('row g-4',
                    this.div('col-lg-8',
                        this.div('d-flex gap-2 flex-wrap mb-4', filterButtons.join(''))
                        + this.div('row g-3', cards)
                    )
                    + this.div('col-lg-4', this.blogSidebar(recentPosts, topPosts))
                )
            );
    }

    newsDetailPage(post, recentPosts = [], topPosts = [])
    {
        let self = this;
        let cats = (post.categories || []).map(function(c)
        {
            return self.span('tag', SwordApi.esc(c.name));
        }).join('');
        let cover = SwordApi.resolveMediaUrl(post.cover_image_url);
        let hero = cover
            ? this.img(cover, post.title, 'news-cover-hero mb-4')
            : this.div('article-image mb-4', '📜', { style: 'height: 220px;' });

        return this.pageHeading('Crônicas da guilda', post.title, SwordApi.formatDate(post.published_at || post.created_at) + ' · ' + Number(post.views_count || 0).toLocaleString('pt-BR') + ' visualizações')
            + this.element('section', { class: 'container pb-5' },
                this.div('row g-4',
                    this.div('col-lg-8',
                        this.div('surface cardpad',
                            hero
                            + this.div('mb-3', cats)
                            + this.div('mt-3', SwordApi.esc(post.content), { style: 'white-space: pre-line;' })
                            + this.div('divider-fancy', '')
                            + this.a('← Voltar para notícias', '#/blog')
                        )
                    )
                    + this.div('col-lg-4', this.blogSidebar(recentPosts, topPosts))
                )
            );
    }

    galleriesPage(galleries = [])
    {
        let self = this;
        let cards = galleries.map(function(g)
        {
            let thumb = SwordApi.resolveMediaUrl(g.latest_photo_url || g.cover_image_url);
            let art = thumb
                ? self.img(thumb, g.title, 'w-100 h-100', { style: 'object-fit: cover; border-radius: 5px;' })
                : '📷';
            return self.div('col-md-6 col-xl-4',
                self.div('surface event-card',
                    self.div('gallery-art', art)
                    + self.div('cardpad',
                        self.div('eyebrow', SwordApi.statusLabel(g.gallery_type))
                        + self.h3(SwordApi.esc(g.title), 'h5 mt-2')
                        + self.p(Number(g.approved_photos_count || 0) + ' foto(s) aprovada(s)', 'muted')
                        + self.a('Abrir galeria →', '#/galeria/' + g.id, '', 'outline-btn d-inline-block')
                    )
                )
            );
        }).join('') || this.div('col-12', this.emptyState('Nenhuma galeria cadastrada ainda.'));

        return this.pageHeading('Arquivo da guilda', 'Galerias de fotos', 'Registros dos nossos encontros, oficinas e momentos da comunidade.')
            + this.element('section', { class: 'container pb-5' }, this.div('row g-4', cards));
    }

    galleryDetailPage(gallery)
    {
        let self = this;
        let photos = Array.isArray(gallery.photos) ? gallery.photos : [];
        let cards = photos.map(function(ph)
        {
            let src = SwordApi.resolveMediaUrl(ph.image_url);
            return self.div('col-6 col-md-4',
                self.div('surface cardpad',
                    self.img(src, ph.caption || gallery.title, 'gallery-thumb-img js-photo-zoom', { 'data-src': src, 'data-caption': ph.caption || gallery.title })
                    + (ph.caption ? self.div('muted small mt-2', SwordApi.esc(ph.caption)) : '')
                )
            );
        }).join('') || this.div('col-12', this.emptyState('Ainda não há fotos aprovadas nesta galeria.'));

        return this.pageHeading('Galeria de imagens', gallery.title, gallery.gallery_type === 'evento' ? 'Galeria vinculada ao evento' : 'Galeria independente da associação')
            + this.element('section', { class: 'container pb-5' },
                this.div('row g-3', cards)
                + (gallery.gallery_type === 'evento' ? this.div('mt-4', this.a('Enviar fotos para este evento', '#/enviar-fotos', '', 'gold-btn d-inline-block')) : '')
            );
    }

    photoUploadPage(events = [])
    {
        let opts = [{ value: '', text: 'Selecione o evento...', selected: true }];
        events.forEach(function(ev)
        {
            opts.push({ value: String(ev.id), text: ev.title + ' (' + SwordApi.formatDate(ev.event_date) + ')' });
        });

        return this.pageHeading('Memórias da comunidade', 'Envie suas fotos', 'Visitantes podem enviar fotos de eventos. As imagens passam por moderação antes de aparecerem na galeria.')
            + this.element('section', { class: 'container pb-5' },
                this.div('row justify-content-center',
                    this.div('col-lg-8',
                        this.element('form', { id: 'formEnviarFotos', class: 'surface cardpad' },
                            this.div('row g-3',
                                this.div('col-md-6', this.input('text', 'sender_name', true, 'Nome completo'))
                                + this.div('col-md-6', this.input('text', 'sender_whatsapp', true, 'WhatsApp'))
                                + this.div('col-12', this.simpleSelect('event_id', true, 'Evento', opts))
                                + this.div('col-12', this.input('text', 'caption', false, 'Legenda opcional'))
                                + this.div('col-12',
                                    this.div('dropzone',
                                        this.p('📷 Selecione uma ou mais imagens (JPG, PNG ou WEBP — máx. 5MB cada)', 'mb-2')
                                        + this.element('input', { type: 'file', id: 'photos_input', name: 'photos[]', accept: 'image/jpeg,image/png,image/webp', multiple: true, required: true, class: 'form-control' })
                                    )
                                )
                                + this.div('col-12', this.div('form-text', 'Nome e WhatsApp ficam visíveis apenas para a moderação e nunca aparecem na galeria pública.'))
                                + this.div('col-12', this.element('button', { type: 'submit', class: 'gold-btn', id: 'btnUploadFotos' }, 'Enviar fotos para moderação'))
                            )
                        )
                    )
                )
            );
    }

    // ==================== LOGIN E PAINEL ADMINISTRATIVO ====================

    loginPage()
    {
        return this.pageHeading('Acesso Restrito', 'Área Administrativa SWORD-BH', 'Entre com suas credenciais de administrador ou moderador.')
            + this.element('section', { class: 'container pb-5' },
                this.div('row justify-content-center',
                    this.div('col-md-6 col-lg-5',
                        this.element('form', { id: 'formAdminLogin', class: 'surface cardpad' },
                            this.input('text', 'login_username', true, 'Usuário ou E-mail')
                            + this.input('password', 'login_password', true, 'Senha')
                            + this.div('d-grid mt-3', this.element('button', { type: 'submit', class: 'gold-btn', id: 'btnAdminLogin' }, 'Entrar no Painel'))
                        )
                    )
                )
            );
    }

    adminShell(activeRoute, title, subtitle, bodyHtml, user)
    {
        let navItems = [
            ['#/admin', 'Visão geral'],
            ['#/admin-eventos', 'Eventos'],
            ['#/admin-mesas', 'Mesas e curadoria'],
            ['#/admin-inscricoes', 'Jogadores e reservas'],
            ['#/admin-whatsapp', 'WhatsApp (KZAP)'],
            ['#/admin-blog', 'Blog e categorias'],
            ['#/admin-galerias', 'Galerias e fotos'],
            ['#/admin-historico', 'Histórico de alterações']
        ];

        if (user && user.role === 'admin')
        {
            navItems.splice(7, 0, ['#/admin-usuarios', 'Usuários internos']);
        }

        let linksHtml = navItems.map(function(item)
        {
            let cls = activeRoute === item[0] ? 'active' : '';
            return UI.a(item[1], item[0], '', cls);
        }).join('');

        let sidebar = this.element('aside', { class: 'surface admin-menu' },
            this.div('menu-title', 'Painel da guilda')
            + (user ? this.div('px-2 pb-2 small muted', SwordApi.esc(user.name) + ' (' + (user.role === 'admin' ? 'Admin' : 'Moderador') + ')') : '')
            + linksHtml
            + this.hr()
            + this.a('← Voltar ao site', '#/inicio')
            + this.element('button', { type: 'button', id: 'btnAdminLogout', class: 'action-link text-start w-100 px-2 mt-2' }, 'Sair da conta')
        );

        return this.element('section', { class: 'container-fluid px-lg-5 section-pad' },
            this.div('layout',
                sidebar
                + this.div('',
                    this.div('eyebrow', 'Administração · SWORD-BH')
                    + this.h1(SwordApi.esc(title), 'h2 mt-2')
                    + this.p(SwordApi.esc(subtitle), 'muted')
                    + this.div('divider-fancy', '')
                    + bodyHtml
                )
            )
        );
    }

    adminDashboardBody(data)
    {
        let self = this;
        let m = data.metrics || {};
        let cards = [
            [m.events_total || 0, 'Eventos cadastrados'],
            [m.tables_total || 0, 'Mesas cadastradas'],
            [m.pending_tables || 0, 'Mesas pendentes'],
            [m.pending_players || 0, 'Jogadores pendentes'],
            [m.titular_players || 0, 'Titulares aprovados'],
            [m.pending_photos || 0, 'Fotos aguardando revisão']
        ].map(function(item)
        {
            return self.div('col-sm-6 col-xl-4',
                self.div('surface metric', self.div('value', String(item[0])) + self.div('label', item[1]))
            );
        }).join('');

        let eventsHtml = (data.events || []).map(function(ev)
        {
            return self.div('item-row',
                self.strong(SwordApi.esc(ev.title))
                + self.div('d-flex justify-content-between small mt-2',
                    self.span('muted', SwordApi.formatDate(ev.event_date))
                    + self.pill(SwordApi.stageLabel(ev.stage), SwordApi.statusTone(ev.stage))
                )
            );
        }).join('') || this.p('Nenhum evento cadastrado.', 'muted small');

        let pendHtml = this.div('item-row', '🛡 ' + (m.pending_tables || 0) + ' mesa(s) aguardando curadoria')
            + this.div('item-row', '🎲 ' + (m.pending_players || 0) + ' inscrição(ões) de jogadores pendentes')
            + this.div('item-row', '📷 ' + (m.pending_photos || 0) + ' foto(s) para moderação')
            + this.div('item-row', '💬 Integração KZAP: ' + (data.kzap_enabled ? 'Ativada' : 'Modo log local (KZAP_ENABLED=false)'))
            + this.div('mt-3 d-flex flex-wrap gap-2',
                this.a('Curadoria de mesas', '#/admin-mesas', '', 'outline-btn small-btn')
                + this.a('Aprovar jogadores', '#/admin-inscricoes', '', 'outline-btn small-btn')
            );

        return this.div('row g-3 mb-4', cards)
            + this.div('row g-3',
                this.div('col-lg-6', this.div('surface cardpad', this.h3('Pendências e Operação', 'h5') + pendHtml))
                + this.div('col-lg-6', this.div('surface cardpad', this.h3('Eventos recentes', 'h5') + eventsHtml))
            );
    }

    adminEventsBody(events = [])
    {
        let self = this;
        let rows = events.map(function(ev)
        {
            return self.tr(
                self.td(self.strong(SwordApi.esc(ev.title)) + self.div('muted small', SwordApi.esc(ev.venue_name)))
                + self.td(SwordApi.formatDate(ev.event_date))
                + self.td(self.pill(SwordApi.statusLabel(ev.status), SwordApi.statusTone(ev.status)))
                + self.td(self.pill(SwordApi.stageLabel(ev.stage), SwordApi.statusTone(ev.stage)))
                + self.td(String(ev.approved_tables || 0) + ' / ' + String(ev.total_tables || 0))
                + self.td(
                    self.element('button', { type: 'button', class: 'action-link js-adm-ev-stage', 'data-id': ev.id }, 'Etapa')
                    + self.element('button', { type: 'button', class: 'action-link js-adm-ev-edit', 'data-id': ev.id }, 'Editar')
                    + self.element('button', { type: 'button', class: 'action-link js-adm-ev-flyer', 'data-id': ev.id }, 'Flyer')
                    + self.element('button', { type: 'button', class: 'action-link js-adm-ev-del text-danger', 'data-id': ev.id, 'data-title': ev.title }, 'Excluir')
                )
            );
        }).join('') || this.tr(this.td('Nenhum evento cadastrado.', 'text-center muted py-4', { colspan: '6' }));

        return this.div('d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2',
            this.span('', events.length + ' evento(s) cadastrado(s)')
            + this.element('button', { type: 'button', class: 'gold-btn js-adm-ev-new' }, '+ Novo evento')
        )
        + this.div('surface cardpad table-responsive',
            this.table(
                this.thead(this.tr(this.th('Evento') + this.th('Data') + this.th('Status') + this.th('Etapa') + this.th('Mesas') + this.th('Ações')))
                + this.tbody(rows),
                'table table-hover'
            )
        );
    }

    adminTablesBody(tables = [], events = [], filters = {})
    {
        let self = this;
        let evOpts = [{ value: '', text: 'Todos os eventos', selected: !filters.event_id }];
        events.forEach(function(e)
        {
            evOpts.push({ value: String(e.id), text: e.title, selected: String(filters.event_id) === String(e.id) });
        });

        let stOpts = [
            { value: '', text: 'Todos os status', selected: !filters.status },
            { value: 'pendente', text: 'Pendente', selected: filters.status === 'pendente' },
            { value: 'aprovada', text: 'Aprovada', selected: filters.status === 'aprovada' },
            { value: 'rejeitada', text: 'Rejeitada', selected: filters.status === 'rejeitada' }
        ];

        let rows = tables.map(function(t)
        {
            let diffTag = (t.original_synopsis !== t.final_synopsis) ? self.pill('Sinopse editada', 'blue') : '';
            return self.tr(
                self.td(self.strong(SwordApi.esc(t.table_number + ' - ' + t.game_title)) + self.div('muted small', SwordApi.esc(t.game_category) + ' · ' + SwordApi.esc(t.event_title)) + (diffTag ? self.div('mt-1', diffTag) : ''))
                + self.td(SwordApi.esc(t.master_name) + self.div('muted small', SwordApi.esc(t.master_whatsapp)))
                + self.td(String(t.titular_count || 0) + '/' + String(t.player_slots) + self.div('muted small', String(t.pending_count || 0) + ' pend.'))
                + self.td(self.pill(SwordApi.statusLabel(t.status), SwordApi.statusTone(t.status)))
                + self.td(
                    self.element('button', { type: 'button', class: 'action-link js-adm-tbl-curate', 'data-id': t.id }, 'Curadoria / Sinopse')
                    + self.element('button', { type: 'button', class: 'action-link js-adm-tbl-status', 'data-id': t.id, 'data-status': 'aprovada' }, 'Aprovar')
                    + self.element('button', { type: 'button', class: 'action-link js-adm-tbl-status', 'data-id': t.id, 'data-status': 'rejeitada' }, 'Rejeitar')
                    + self.element('button', { type: 'button', class: 'action-link js-adm-tbl-magic', 'data-token': t.master_token }, 'Copiar Link Mestre')
                )
            );
        }).join('') || this.tr(this.td('Nenhuma mesa encontrada com os filtros atuais.', 'text-center muted py-4', { colspan: '5' }));

        return this.div('surface cardpad mb-4',
            this.div('row g-3',
                this.div('col-md-6', this.simpleSelect('filterTblEvent', false, 'Evento', evOpts))
                + this.div('col-md-6', this.simpleSelect('filterTblStatus', false, 'Status', stOpts))
            )
        )
        + this.div('surface cardpad table-responsive',
            this.table(
                this.thead(this.tr(this.th('Mesa') + this.th('Mestre / ZAP') + this.th('Vagas') + this.th('Status') + this.th('Ações')))
                + this.tbody(rows),
                'table table-hover'
            )
        );
    }

    adminRegistrationsBody(registrations = [], events = [], tables = [], filters = {})
    {
        let self = this;
        let evOpts = [{ value: '', text: 'Todos os eventos', selected: !filters.event_id }];
        events.forEach(function(e)
        {
            evOpts.push({ value: String(e.id), text: e.title, selected: String(filters.event_id) === String(e.id) });
        });

        let tblOpts = [{ value: '', text: 'Todas as mesas', selected: !filters.table_id }];
        tables.forEach(function(t)
        {
            tblOpts.push({ value: String(t.id), text: t.table_number + ' - ' + t.game_title, selected: String(filters.table_id) === String(t.id) });
        });

        let rows = registrations.map(function(r, idx)
        {
            return self.tr(
                self.td(String(idx + 1))
                + self.td(self.strong(SwordApi.esc(r.player_name)) + self.div('muted small', SwordApi.esc(r.player_whatsapp)))
                + self.td(SwordApi.esc(r.primary_table_title) + (r.reserve_table_title ? self.div('muted small', 'Reserva: ' + SwordApi.esc(r.reserve_table_title)) : ''))
                + self.td(self.pill(SwordApi.statusLabel(r.status), SwordApi.statusTone(r.status)) + (r.decision_by_type ? self.div('muted small mt-1', 'Por: ' + r.decision_by_type) : ''))
                + self.td(
                    self.element('button', { type: 'button', class: 'action-link js-adm-reg-decide', 'data-id': r.id, 'data-decision': 'titular' }, 'Titular')
                    + self.element('button', { type: 'button', class: 'action-link js-adm-reg-decide', 'data-id': r.id, 'data-decision': 'reserva' }, 'Reserva')
                    + self.element('button', { type: 'button', class: 'action-link js-adm-reg-decide', 'data-id': r.id, 'data-decision': 'rejeitado' }, 'Recusar')
                    + self.element('button', { type: 'button', class: 'action-link js-adm-reg-decide', 'data-id': r.id, 'data-decision': 'cancelado' }, 'Cancelar')
                )
            );
        }).join('') || this.tr(this.td('Nenhuma inscrição registrada.', 'text-center muted py-4', { colspan: '5' }));

        return this.div('surface cardpad mb-4',
            this.div('row g-3 align-items-end',
                this.div('col-md-5', this.simpleSelect('filterRegEvent', false, 'Evento', evOpts))
                + this.div('col-md-4', this.simpleSelect('filterRegTable', false, 'Mesa', tblOpts))
                + this.div('col-md-3 text-md-end', this.element('button', { type: 'button', class: 'outline-btn js-adm-reg-export' }, 'Exportar CSV'))
            )
        )
        + this.div('surface cardpad table-responsive',
            this.table(
                this.thead(this.tr(this.th('#') + this.th('Jogador / ZAP') + this.th('Mesas Escolhidas') + this.th('Status') + this.th('Ações')))
                + this.tbody(rows),
                'table table-hover'
            )
        );
    }

    adminBlogBody(posts = [], categories = [])
    {
        let self = this;
        let postRows = posts.map(function(p)
        {
            let catNames = (p.categories || []).map(function(c)
            {
                return c.name;
            }).join(', ');
            return self.tr(
                self.td(SwordApi.esc(p.title))
                + self.td(SwordApi.esc(catNames || '-'))
                + self.td(String(p.views_count || 0))
                + self.td(
                    self.element('button', { type: 'button', class: 'action-link js-adm-post-edit', 'data-id': p.id }, 'Editar')
                    + self.element('button', { type: 'button', class: 'action-link js-adm-post-del text-danger', 'data-id': p.id, 'data-title': p.title }, 'Excluir')
                )
            );
        }).join('') || this.tr(this.td('Nenhuma publicação cadastrada.', 'text-center muted py-4', { colspan: '4' }));

        let catList = categories.map(function(c)
        {
            return self.div('item-row d-flex justify-content-between align-items-center gap-2',
                self.span('', SwordApi.esc(c.name) + ' ' + self.small('(' + Number(c.posts_count || 0) + ')', 'muted'))
                + self.span('',
                    self.element('button', { type: 'button', class: 'action-link js-adm-cat-edit', 'data-id': c.id, 'data-name': c.name }, 'Editar')
                    + self.element('button', { type: 'button', class: 'action-link js-adm-cat-del text-danger', 'data-id': c.id, 'data-name': c.name, 'data-count': c.posts_count || 0 }, 'Excluir')
                )
            );
        }).join('');

        return this.div('d-flex flex-wrap gap-3 justify-content-between mb-3',
            this.element('button', { type: 'button', class: 'gold-btn js-adm-post-new' }, '+ Nova publicação')
            + this.element('button', { type: 'button', class: 'outline-btn js-adm-cat-new' }, '+ Criar categoria')
        )
        + this.div('row g-3',
            this.div('col-lg-8',
                this.div('surface cardpad table-responsive',
                    this.h3('Publicações', 'h5')
                    + this.table(
                        this.thead(this.tr(this.th('Título') + this.th('Categorias') + this.th('Views') + this.th('Ações')))
                        + this.tbody(postRows),
                        'table'
                    )
                )
            )
            + this.div('col-lg-4',
                this.div('surface cardpad', this.h3('Categorias', 'h5') + catList)
            )
        );
    }

    adminGalleriesBody(photos = [], galleries = [])
    {
        let self = this;
        let pendingCards = photos.map(function(ph)
        {
            let src = SwordApi.resolveMediaUrl(ph.image_url);
            return self.div('col-6 col-md-4',
                self.div('surface cardpad',
                    self.img(src, ph.caption || ph.gallery_title, 'gallery-thumb-img')
                    + self.element('label', { class: 'd-flex gap-2 align-items-center mt-3' },
                        self.element('input', { type: 'checkbox', class: 'form-check-input js-photo-check', value: String(ph.id), checked: true })
                        + self.strong('Selecionada', 'small')
                    )
                    + self.div('muted small mt-2', SwordApi.esc(ph.sender_name || '-') + '<br>' + SwordApi.esc(ph.sender_whatsapp || '') + '<br>' + SwordApi.esc(ph.gallery_title))
                    + self.element('button', { type: 'button', class: 'action-link js-adm-photo-reject text-danger mt-2', 'data-id': ph.id }, 'Rejeitar')
                )
            );
        }).join('') || this.div('col-12', this.emptyState('Nenhuma foto pendente de moderação.'));

        let galleryRows = galleries.map(function(g)
        {
            return self.div('item-row d-flex justify-content-between align-items-center flex-wrap gap-2',
                self.span('', SwordApi.esc(g.title) + ' ' + self.small('(' + Number(g.approved_count || 0) + ' aprovadas)', 'muted'))
                + self.div('d-flex gap-2 align-items-center',
                    self.pill(SwordApi.statusLabel(g.gallery_type), SwordApi.statusTone(g.gallery_type))
                    + self.element('button', { type: 'button', class: 'action-link js-adm-gal-upload', 'data-id': g.id, 'data-title': g.title }, '+ Enviar fotos')
                )
            );
        }).join('');

        return this.div('d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4',
            this.div('', this.strong('Fotos aguardando moderação') + this.div('muted small', 'Desmarque as fotos que não deseja aprovar no lote'))
            + this.element('button', { type: 'button', class: 'gold-btn js-adm-photos-approve' }, 'Aprovar selecionadas')
        )
        + this.div('row g-3 mb-5', pendingCards)
        + this.div('surface cardpad',
            this.div('d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3',
                this.h3('Galerias cadastradas', 'h5 mb-0')
                + this.element('button', { type: 'button', class: 'outline-btn js-adm-gal-new' }, '+ Galeria independente')
            )
            + galleryRows
        );
    }

    adminUsersBody(users = [])
    {
        let self = this;
        let rows = users.map(function(u)
        {
            return self.tr(
                self.td(self.strong(SwordApi.esc(u.name)) + self.div('muted small', SwordApi.esc(u.email || '')))
                + self.td(SwordApi.esc(u.username))
                + self.td(SwordApi.esc(u.role === 'admin' ? 'Administrador geral' : 'Moderador'))
                + self.td(self.pill(u.active ? 'Ativo' : 'Inativo', u.active ? 'green' : 'red'))
                + self.td(
                    self.element('button', { type: 'button', class: 'action-link js-adm-user-edit', 'data-id': u.id }, 'Editar')
                    + self.element('button', { type: 'button', class: 'action-link js-adm-user-del text-danger', 'data-id': u.id, 'data-name': u.name }, 'Excluir')
                )
            );
        }).join('');

        return this.div('surface cardpad',
            this.div('d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2',
                this.h3('Equipe administrativa', 'h5 mb-0')
                + this.element('button', { type: 'button', class: 'gold-btn js-adm-user-new' }, '+ Adicionar usuário')
            )
            + this.div('table-responsive',
                this.table(
                    this.thead(this.tr(this.th('Nome') + this.th('Login') + this.th('Perfil') + this.th('Status') + this.th('Ações')))
                    + this.tbody(rows),
                    'table'
                )
            )
        );
    }

    adminAuditBody(logs = [])
    {
        let self = this;
        let rows = logs.map(function(l)
        {
            return self.tr(
                self.td(SwordApi.formatDateTime(l.created_at))
                + self.td(SwordApi.esc(l.action))
                + self.td(SwordApi.esc(l.actor_name))
                + self.td(SwordApi.esc(l.entity_type + (l.entity_id ? ' #' + l.entity_id : '')))
            );
        }).join('') || this.tr(this.td('Nenhum evento de auditoria registrado ainda.', 'text-center muted py-4', { colspan: '4' }));

        return this.div('surface cardpad table-responsive',
            this.table(
                this.thead(this.tr(this.th('Data/Hora') + this.th('Ação') + this.th('Responsável') + this.th('Alvo')))
                + this.tbody(rows),
                'table'
            )
        );
    }

    adminWhatsappBody(statusData, logs = [])
    {
        let self = this;
        let statusTone = statusData.status === 'connected' ? 'green' : 'yellow';
        let rows = logs.map(function(l)
        {
            let resendBtn = l.status === 'erro'
                ? self.element('button', { type: 'button', class: 'action-link js-wa-resend', 'data-id': l.id }, 'Reenviar')
                : '-';
            return self.tr(
                self.td(SwordApi.formatDateTime(l.created_at))
                + self.td(self.strong(SwordApi.esc(l.recipient_name || '-')) + self.div('muted small', SwordApi.esc(l.recipient_type + ' · ' + l.recipient_phone)))
                + self.td(SwordApi.esc(l.context_key))
                + self.td(self.pill(SwordApi.statusLabel(l.status), SwordApi.statusTone(l.status)))
                + self.td(resendBtn)
            );
        }).join('') || this.tr(this.td('Nenhuma notificação WhatsApp registrada.', 'text-center muted py-4', { colspan: '5' }));

        return this.div('row g-3 mb-4',
            this.div('col-lg-6',
                this.div('surface cardpad h-100',
                    this.h3('Status da Instância KZAP', 'h5')
                    + this.div('mb-2', 'Envio ativo (.env): ' + this.pill(statusData.enabled ? 'Ativado' : 'Desativado (somente log)', statusData.enabled ? 'green' : 'yellow'))
                    + this.div('mb-2 small muted', 'Instância: ' + SwordApi.esc(statusData.instance) + ' · Endpoint: ' + SwordApi.esc(statusData.api_url))
                    + this.div('mb-3', 'Estado atual: ' + this.pill(SwordApi.esc(statusData.status), statusTone))
                    + this.div('d-flex flex-wrap gap-2',
                        this.element('button', { type: 'button', class: 'outline-btn small-btn js-wa-refresh' }, 'Atualizar status')
                        + this.element('button', { type: 'button', class: 'gold-btn small-btn js-wa-qr' }, 'Ver QR Code KZAP')
                    )
                )
            )
            + this.div('col-lg-6',
                this.div('surface cardpad h-100',
                    this.h3('Enviar mensagem de teste', 'h5')
                    + this.element('form', { id: 'formWaTest' },
                        this.input('text', 'wa_test_phone', true, 'WhatsApp destino (com DDD)')
                        + this.input('text', 'wa_test_msg', true, 'Mensagem', 'Teste SWORD-BH + KZAP funcionando!')
                        + this.element('button', { type: 'submit', class: 'gold-btn small-btn' }, 'Disparar teste')
                    )
                )
            )
        )
        + this.div('surface cardpad table-responsive',
            this.h3('Histórico de notificações', 'h5 mb-3')
            + this.table(
                this.thead(this.tr(this.th('Data/Hora') + this.th('Destinatário') + this.th('Gatilho') + this.th('Status') + this.th('Ações')))
                + this.tbody(rows),
                'table'
            )
        );
    }

    // ==================== CAMPOS DE MODAIS ADMIN ====================

    eventFormFields(ev = {})
    {
        return this.input('text', 'title', true, 'Nome do evento', ev.title || '')
            + this.div('row g-2',
                this.div('col-md-4', this.input('date', 'event_date', true, 'Data', ev.event_date ? String(ev.event_date).slice(0, 10) : '2026-12-20'))
                + this.div('col-md-4', this.input('text', 'start_time', true, 'Início', ev.start_time || '14:00'))
                + this.div('col-md-4', this.input('text', 'end_time', true, 'Término', ev.end_time || '18:00'))
            )
            + this.div('row g-2',
                this.div('col-md-4', this.input('text', 'master_arrival_time', true, 'Chegada mestres', ev.master_arrival_time || '13:30'))
                + this.div('col-md-4', this.input('number', 'max_table_seats', true, 'Pessoas/mesa', String(ev.max_table_seats || 6), false, '', null, 2, 20, 1))
                + this.div('col-md-4', this.input('number', 'max_player_slots', true, 'Máx. vagas/mesa', String(ev.max_player_slots || 5), false, '', null, 1, 15, 1))
            )
            + this.input('text', 'venue_name', true, 'Local', ev.venue_name || '')
            + this.input('text', 'venue_address', false, 'Endereço completo', ev.venue_address || '')
            + this.textarea('Descrição do evento', 'description', 3, ev.description || '')
            + this.textarea('Regras e orientações para mestres', 'rules_text', 3, ev.rules_text || '');
    }

    stageFormFields(ev)
    {
        let stages = [
            { value: 'rascunho', text: 'Rascunho' },
            { value: 'cadastro_mesas', text: 'Cadastro de mesas (Mestres)' },
            { value: 'moderacao_mesas', text: 'Moderação das mesas (Curadoria)' },
            { value: 'inscricoes_abertas', text: 'Inscrições abertas (Jogadores)' },
            { value: 'inscricoes_encerradas', text: 'Inscrições encerradas' },
            { value: 'concluido', text: 'Concluído' }
        ].map(function(s)
        {
            s.selected = ev.stage === s.value;
            return s;
        });

        return this.p('Evento: ' + this.strong(SwordApi.esc(ev.title)), 'mb-3')
            + this.simpleSelect('stage', true, 'Nova etapa do evento', stages);
    }

    tableCuradoriaFields(t)
    {
        let audOpts = [
            { value: 'nenhum', text: 'Sem restrição' },
            { value: 'infanto_juvenil', text: 'Público infanto-juvenil' },
            { value: 'feminino', text: 'Público feminino' },
            { value: 'lgbtqiapn', text: 'Público LGBTQIAPN+' },
            { value: 'outro', text: 'Outro (especificar abaixo)' }
        ].map(function(o)
        {
            o.selected = t.target_audience_type === o.value;
            return o;
        });

        return this.div('row g-2',
            this.div('col-md-3', this.input('number', 'display_order', true, 'Nº Ordem', String(t.display_order || 1), false, '', null, 1, 99, 1))
            + this.div('col-md-5', this.input('text', 'game_title', true, 'Título do jogo / mesa', t.game_title || ''))
            + this.div('col-md-4', this.input('number', 'player_slots', true, 'Vagas titulares', String(t.player_slots || 5), false, '', null, 1, 15, 1))
        )
        + this.div('row g-2',
            this.div('col-md-6', this.input('text', 'master_name', true, 'Mestre', t.master_name || ''))
            + this.div('col-md-6', this.input('text', 'master_whatsapp', true, 'ZAP do Mestre', t.master_whatsapp || ''))
        )
        + this.div('row g-2',
            this.div('col-md-6', this.simpleSelect('target_audience_type', false, 'Público específico', audOpts))
            + this.div('col-md-6', this.input('text', 'target_audience_label', false, 'Rótulo público / classificação', t.target_audience_label || ''))
        )
        + this.input('text', 'image_url', false, 'URL da imagem ilustrativa', t.image_url || '')
        + this.div('mb-3',
            this.element('label', { class: 'form-label' }, 'Sinopse Original (enviada pelo mestre — somente leitura)')
            + this.div('synopsis-readonly-box', SwordApi.esc(t.original_synopsis || ''))
        )
        + this.textarea('Sinopse Final (editada/padronizada para divulgação aos jogadores) *', 'final_synopsis', 5, t.final_synopsis || '');
    }

    postFormFields(post = {}, categories = [])
    {
        let selectedIds = post.category_ids || [];
        let checks = categories.map(function(c)
        {
            let checked = selectedIds.includes(Number(c.id));
            return UI.div('col-sm-6',
                UI.getRenderer().choiceCheckbox('post_cat_' + c.id, 'category_ids[]', String(c.id), c.name, checked)
            );
        }).join('');

        return this.input('text', 'title', true, 'Título da publicação', post.title || '')
            + this.input('text', 'summary', false, 'Resumo curto', post.summary || '')
            + this.input('text', 'cover_image_url', false, 'URL da capa (opcional)', post.cover_image_url || '')
            + this.textarea('Conteúdo *', 'content', 6, post.content || '')
            + this.div('mb-2', this.element('label', { class: 'form-label d-block' }, 'Categorias') + this.div('row g-2', checks));
    }

    deleteCategoryFields(catName, otherCategories = [])
    {
        let opts = otherCategories.map(function(c)
        {
            return { value: String(c.id), text: c.name };
        });

        return this.p('As publicações vinculadas a ' + this.strong(SwordApi.esc(catName)) + ' precisam ser reclassificadas antes da exclusão.', 'mb-3')
            + this.simpleSelect('replacement_category_id', true, 'Categoria substituta', opts);
    }

    userFormFields(user = null)
    {
        let roleOpts = [
            { value: 'moderator', text: 'Moderador', selected: !user || user.role === 'moderator' },
            { value: 'admin', text: 'Administrador geral', selected: Boolean(user && user.role === 'admin') }
        ];
        let isEdit = Boolean(user);

        return this.input('text', 'name', true, 'Nome completo', user ? user.name : '')
            + (isEdit ? '' : this.input('text', 'username', true, 'Nome de usuário (login)', ''))
            + this.input('email', 'email', false, 'E-mail', user ? (user.email || '') : '')
            + this.simpleSelect('role', true, 'Perfil', roleOpts)
            + this.input('password', 'password', !isEdit, isEdit ? 'Nova senha (deixe em branco para manter)' : 'Senha (mín. 6 caracteres)', '')
            + (isEdit ? this.switch('active', Boolean(user.active), 'Usuário ativo') : '');
    }

    qrModalBody(qrRes)
    {
        let qr = qrRes && qrRes.data ? qrRes.data.qr : null;
        let status = qrRes && qrRes.data ? qrRes.data.status : (qrRes.error || 'desconhecido');

        if (qr)
        {
            return this.div('text-center',
                this.div('sword-qr-box mb-3', this.img(qr, 'QR Code WhatsApp KZAP', 'img-fluid', { style: 'max-width: 240px;' }))
                + this.p('Escaneie com o WhatsApp da SWORD-BH para parear a instância.', 'small muted mb-0')
            );
        }

        return this.div('text-center py-3',
            this.p('Status atual: ' + this.strong(SwordApi.esc(status)), 'mb-2')
            + this.p('Se a instância já estiver conectada ou a API KZAP inacessível localmente, nenhum QR Code pendente será exibido.', 'small muted mb-0')
        );
    }
}

// Ativa o renderer customizado do Portal SWORD-BH no Kore Framework
UI.setRenderer(new SwordRenderer());
