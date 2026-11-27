/**
 * ACF Live Drawer - Runtime JavaScript
 * 
 * Funcionalidades:
 * - Modo Edição (Toggle On/Off via Admin Bar ou Atalho Alt + E)
 * - Split-Screen Lateral com barra redimensionável e persistência no localStorage
 * - Mapeamento Não Invasivo (DOM Mapping no front-end sem alterar strings do PHP)
 * - Live Preview em tempo real ao digitar
 * - Efeito de Âncora suave e Moldura Elegante ::before no campo ativo
 */

function initAcfLiveDrawer() {
    if (window._acfLiveDrawerInitialized) return;
    window._acfLiveDrawerInitialized = true;

    const STORAGE_MODE_KEY  = 'acf_live_drawer_mode';
    const STORAGE_WIDTH_KEY = 'acf_live_drawer_width';

    const body           = document.body;
    let drawer         = document.getElementById('abc-acf-drawer');
    let drawerPanel    = drawer ? drawer.querySelector('.abc-drawer-panel') : null;
    let drawerIframe   = document.getElementById('abc-drawer-iframe');
    let drawerLoader   = document.getElementById('abc-drawer-loader');
    let drawerClose    = document.getElementById('abc-drawer-close');
    let drawerBackdrop = document.getElementById('abc-drawer-backdrop');
    let drawerTitle    = document.getElementById('abc-drawer-title');
    let drawerSaveBtn  = document.getElementById('abc-drawer-save');
    let drawerRefresh  = document.getElementById('abc-drawer-refresh');
    let drawerExternal = document.getElementById('abc-drawer-external');
    let resizer        = document.getElementById('abc-drawer-resizer');

    let currentTargetSection = null;
    let hasUnsavedChanges = false;
    let saveTimeout = null;
    let pendingFieldFocus = null;

    // =========================================================================
    // MOTORES DE DESCOBERTA E CORRESPONDÊNCIA DINÂMICA DE ELEMENTOS NO DOM
    // Funciona 100% de forma autônoma em qualquer tema WordPress com ACF
    // =========================================================================

    // Localizador Dinâmico de Seções pelo group_key do ACF com Isolamento Estrito
    function getSectionForGroup(groupKey) {
        if (!groupKey) return null;

        const lowerKey = groupKey.toLowerCase();
        const isHeaderGroup = lowerKey.indexOf('header') !== -1 || lowerKey.indexOf('cabecalho') !== -1;
        const isFooterGroup = lowerKey.indexOf('footer') !== -1 || lowerKey.indexOf('rodape') !== -1;

        // 1. Se for grupo do header, restringe estritamente ao cabeçalho
        if (isHeaderGroup) {
            return document.querySelector('header, .site-header, #masthead, #header');
        }

        // 2. Se for grupo do footer, restringe estritamente ao rodapé
        if (isFooterGroup) {
            return document.querySelector('footer, .site-footer, #colophon, #footer');
        }

        // Validador de seção de conteúdo (NUNCA pode estar dentro de header, nav ou footer)
        function isValidContentSection(el) {
            if (!el || !(el instanceof Element)) return false;
            if (el.closest('header, nav, .site-header, #masthead, footer, .site-footer, #colophon')) {
                return false;
            }
            if (el.closest('#abc-acf-drawer, #wpadminbar, script, style')) {
                return false;
            }
            // Rejeita botões, links e wrappers de botão como .header-cta
            if (el.tagName === 'A' || el.tagName === 'BUTTON' || el.classList.contains('btn') || el.classList.contains('header-cta')) {
                return false;
            }
            const tag = el.tagName;
            if (tag === 'SECTION' || tag === 'ARTICLE' || tag === 'MAIN') {
                return true;
            }
            if (el.classList.contains('editable-section') || el.hasAttribute('data-section') || el.hasAttribute('data-acf-section')) {
                return true;
            }
            if (tag === 'DIV') {
                const cls = el.className || '';
                if (typeof cls === 'string' && (cls.indexOf('-section') !== -1 || cls.indexOf('__section') !== -1 || cls.indexOf('section-') !== -1 || cls.indexOf('editable-section') !== -1)) {
                    return true;
                }
            }
            return false;
        }

        // 3. Procura por botão de edição contextual do grupo no DOM
        const editBtn = document.querySelector('a[href*="' + groupKey + '"], [data-acf-drawer-open="' + groupKey + '"], [data-acf-group="' + groupKey + '"], [data-acf-target="' + groupKey + '"]');
        if (editBtn) {
            const sec = editBtn.closest('.editable-section, section, article, [data-section], main > div');
            if (isValidContentSection(sec)) return sec;
        }

        // 4. Mapeamento heurístico estrutural por slug do grupo
        const clean = groupKey
            .replace(/^group_/, '')
            .replace(/_section$/, '')
            .replace(/_page$/, '')
            .replace(/_settings$/, '')
            .replace(/_options$/, '');
        const cleanDashed = clean.replace(/_/g, '-');
        const slugs = [cleanDashed, clean];

        for (let i = 0; i < slugs.length; i++) {
            const s = slugs[i];
            // Tags section com id ou classe exata
            let el = document.querySelector('section#' + s + ', section.' + s + '-section, section.' + s + ', section[data-section="' + s + '"]');
            if (isValidContentSection(el)) return el;

            // Tag article
            el = document.querySelector('article#' + s + ', article.' + s + '-section, article.' + s);
            if (isValidContentSection(el)) return el;

            // ID direto no documento
            el = document.getElementById(s);
            if (isValidContentSection(el)) return el;

            // Seletor .[slug]-section em container
            el = document.querySelector('.' + s + '-section, [data-section="' + s + '"], [data-acf-section="' + s + '"]');
            if (isValidContentSection(el)) return el;

            // Tag section com classe que contenha o slug
            el = document.querySelector('section[class*="' + s + '"]');
            if (isValidContentSection(el)) return el;
        }

        // 5. Mapeamentos semânticos comuns universais
        if (clean === 'cta' || clean === 'contato' || clean === 'contact') {
            const el = document.querySelector('section#contato, section#contact, section#cta, .cta-section, .contact-section');
            if (isValidContentSection(el)) return el;
        }
        if (clean === 'hero' || clean === 'home') {
            const el = document.querySelector('section.hero-section, section.hero, section#hero, .hero-section');
            if (isValidContentSection(el)) return el;
        }
        if (clean === 'about' || clean === 'sobre') {
            const el = document.querySelector('section#about, section#sobre, section.about-section, section.about, .about-section');
            if (isValidContentSection(el)) return el;
        }
        if (clean === 'stack' || clean === 'tech-stack' || clean === 'skills') {
            const el = document.querySelector('section#stack, section#skills, section.stack-section, section.tech-stack, .stack-section');
            if (isValidContentSection(el)) return el;
        }
        if (clean === 'experience' || clean === 'experiencia') {
            const el = document.querySelector('section#experiencia, section#experience, section.experience-section, .experience-section');
            if (isValidContentSection(el)) return el;
        }
        if (clean === 'projects' || clean === 'projetos' || clean === 'portfolio') {
            const el = document.querySelector('section#projetos, section#projects, section#portfolio, section.projects-section, .portfolio-section');
            if (isValidContentSection(el)) return el;
        }

        return null;
    }

    function isIgnoredElement(el, allowHeaderFooter) {
        if (!el) return true;
        if (el.closest('#abc-acf-drawer, #wpadminbar, script, style, noscript')) return true;

        // Bloqueia qualquer correspondência dentro de cabeçalho, rodapé e menus globais
        // a não ser que estejamos explicitamente no grupo do header/footer
        if (!allowHeaderFooter && el.closest('header, nav, .site-header, .header-nav, .nav-menu, #primary-menu, #masthead, footer, .site-footer, #colophon')) {
            return true;
        }

        return false;
    }

    // Helper: normaliza textos para comparação flexível (remove tags HTML, quebras, entidades e aspas externas)
    function normalizeText(str) {
        if (!str || typeof str !== 'string') return '';
        return str
            .replace(/<[^>]*>/g, ' ')
            .replace(/&nbsp;/gi, ' ')
            .replace(/&amp;/gi, '&')
            .replace(/&quot;/gi, '"')
            .replace(/&#039;|&apos;/gi, "'")
            .replace(/&lt;/gi, '<')
            .replace(/&gt;/gi, '>')
            .replace(/\s+/g, ' ')
            .trim()
            .replace(/^["'“”‘’«»\s]+|["'“”‘’«»\s]+$/g, '')
            .toLowerCase();
    }

    // 1. Busca por Texto (Folhas de texto / Leaf nodes com flexibilidade)
    function findLeafByText(text, root, allowHeaderFooter) {
        if (!text || typeof text !== 'string') return null;
        const clean = normalizeText(text);
        if (clean.length < 2) return null;

        if (!root && !allowHeaderFooter) return null;
        const scope = root || document.body;
        const candidates = scope.querySelectorAll('h1, h2, h3, h4, h5, h6, p, a, button, span, strong, em, li, dt, dd, blockquote, figcaption, code, label, div');
        let bestMatch = null;
        let bestLen = Infinity;

        // Se o texto for longo (ex: parágrafo de biografia/wysiwyg), gera também um trecho inicial de 35 a 45 chars
        const snippet = clean.length > 40 ? clean.slice(0, 40).trim() : null;

        for (let i = 0; i < candidates.length; i++) {
            const el = candidates[i];
            if (isIgnoredElement(el, allowHeaderFooter)) continue;

            const content = normalizeText(el.innerText || el.textContent || '');
            if (!content) continue;

            // Correspondência exata direta
            if (content === clean) {
                const clickableParent = el.closest('a.btn, a.button, button, [class*="btn"]');
                if (clickableParent && scope.contains(clickableParent)) {
                    const btnContent = normalizeText(clickableParent.innerText || clickableParent.textContent || '');
                    if (btnContent.length <= clean.length + 8) {
                        return clickableParent;
                    }
                }
                return el;
            }

            // Correspondência por inclusão (busca o menor nó folha)
            if (content.indexOf(clean) !== -1) {
                if (content.length < bestLen) {
                    bestMatch = el;
                    bestLen = content.length;
                }
            } else if (snippet && content.indexOf(snippet) !== -1) {
                // Correspondência por trecho inicial (essencial para blocos WYSIWYG/parágrafos)
                if (content.length < bestLen) {
                    bestMatch = el;
                    bestLen = content.length;
                }
            }
        }

        if (bestMatch) {
            const clickableParent = bestMatch.closest('a.btn, a.button, button, [class*="btn"]');
            if (clickableParent && scope.contains(clickableParent)) {
                const btnContent = normalizeText(clickableParent.innerText || clickableParent.textContent || '');
                if (btnContent.length <= clean.length + 8) {
                    return clickableParent;
                }
            }
        }

        return bestMatch;
    }

    // 2. Busca por URL / Link
    function findLeafByUrl(url, root, allowHeaderFooter) {
        if (!url || typeof url !== 'string') return null;
        if (!root && !allowHeaderFooter) return null;
        const scope = root || document.body;

        try {
            const parsed = new URL(url, window.location.origin);
            const path = parsed.pathname;
            const hash = parsed.hash;

            // Busca exata pelo href completo ou relativo
            let el = scope.querySelector('a[href="' + url + '"], a[href="' + path + '"]');
            if (el && !isIgnoredElement(el, allowHeaderFooter)) return el;

            // Se for âncora (#contato, #stack)
            if (hash && hash.length > 1) {
                el = scope.querySelector('a[href="' + hash + '"]');
                if (el && !isIgnoredElement(el, allowHeaderFooter)) return el;
            }

            // Busca parcial por pathname (ex: /contato/)
            if (path && path.length > 2 && path !== '/') {
                el = scope.querySelector('a[href*="' + path + '"]');
                if (el && !isIgnoredElement(el, allowHeaderFooter)) return el;
            }
        } catch (e) {
            let el = scope.querySelector('a[href*="' + url + '"]');
            if (el && !isIgnoredElement(el, allowHeaderFooter)) return el;
        }

        return null;
    }

    // 3. Busca por Imagem / Arquivo
    function findLeafByImage(imgUrl, root, allowHeaderFooter) {
        if (!imgUrl || typeof imgUrl !== 'string') return null;
        if (!root && !allowHeaderFooter) return null;
        const scope = root || document.body;
        const filename = imgUrl.split('/').pop().split('?')[0];
        if (!filename || filename.length < 3) return null;

        let el = scope.querySelector('img[src*="' + filename + '"], img[data-src*="' + filename + '"], [style*="' + filename + '"]');
        if (el && !isIgnoredElement(el, allowHeaderFooter)) return el;
        return null;
    }

    // 4. Busca por Nome Semântico / Classe / ID
    function findLeafByName(name, root, allowHeaderFooter) {
        if (!name || typeof name !== 'string') return null;
        if (!root && !allowHeaderFooter) return null;
        const scope = root || document.body;

        // A. Atributo direto [data-acf-field="name"]
        let el = scope.querySelector('[data-acf-field="' + name + '"]');
        if (el && !isIgnoredElement(el, allowHeaderFooter)) return el;

        // B. ID ou Classe exata (.nome_do_campo ou #nome_do_campo)
        el = scope.querySelector('#' + name + ', .' + name);
        if (el && !isIgnoredElement(el, allowHeaderFooter)) return el;

        // C. Versão com hífen (ex: hero_title -> hero-title)
        const hyphenName = name.replace(/_/g, '-');
        el = scope.querySelector('#' + hyphenName + ', .' + hyphenName);
        if (el && !isIgnoredElement(el, allowHeaderFooter)) return el;

        // D. Base limpa (ex: hero_btn_primary_text -> hero_btn_primary ou hero-btn-primary)
        const cleanBase = name.replace(/(_text|_link|_url|_desc|_title|_val|_label|_img|_image|_badge)$/, '');
        if (cleanBase && cleanBase !== name) {
            const hyphenBase = cleanBase.replace(/_/g, '-');
            el = scope.querySelector('[data-acf-field*="' + cleanBase + '"], .' + cleanBase + ', .' + hyphenBase);
            if (el && !isIgnoredElement(el, allowHeaderFooter)) return el;
        }

        // E. Heurísticas contextuais avançadas para temas de terceiros
        const lower = name.toLowerCase();
        if (lower.indexOf('prompt') !== -1) {
            el = scope.querySelector('.prompt, pre, code');
            if (el && !isIgnoredElement(el, allowHeaderFooter)) return el;
        }
        if (lower.indexOf('title_1') !== -1 || lower.indexOf('title1') !== -1) {
            el = scope.querySelector('.title-1, .title-first, h1, h2');
            if (el && !isIgnoredElement(el, allowHeaderFooter)) return el;
        }
        if (lower.indexOf('title_2') !== -1 || lower.indexOf('title2') !== -1) {
            el = scope.querySelector('.title-2, .title-highlight, h1 span, h2 span, .highlight');
            if (el && !isIgnoredElement(el, allowHeaderFooter)) return el;
        }
        if (lower.indexOf('bio') !== -1 || lower.indexOf('biografia') !== -1) {
            el = scope.querySelector('.about-bio, .bio, .about-text, .entry-content p, article p');
            if (el && !isIgnoredElement(el, allowHeaderFooter)) return el;
        }
        if (lower.indexOf('cv') !== -1 || lower.indexOf('curriculo') !== -1) {
            el = scope.querySelector('a[href*="cv"], a[download], .btn-cv, .cv-link');
            if (el && !isIgnoredElement(el, allowHeaderFooter)) return el;
        }
        if (lower.indexOf('image') !== -1 || lower.indexOf('foto') !== -1 || lower.indexOf('avatar') !== -1) {
            el = scope.querySelector('img');
            if (el && !isIgnoredElement(el, allowHeaderFooter)) return el;
        }
        if (lower.indexOf('status_label') !== -1) {
            el = scope.querySelector('.status-label, .badge-label, .status-badge span');
            if (el && !isIgnoredElement(el, allowHeaderFooter)) return el;
        }
        if (lower.indexOf('status_val') !== -1 || lower.indexOf('status_value') !== -1) {
            el = scope.querySelector('.status-value, .status-text, .status-badge strong');
            if (el && !isIgnoredElement(el, allowHeaderFooter)) return el;
        }

        return null;
    }

    // Mapeador Dinâmico no Cliente: anota elementos pelos dados do ACF com escopo rigoroso por grupo
    function autoMapDomFields() {
        // Pré-armazena templates de itens para grids e listas repetidas
        document.querySelectorAll('ul, ol, [class*="list"], [class*="grid"]').forEach(function(container) {
            if (!container._itemTemplate && container.children.length > 0) {
                container._itemTemplate = container.children[0].cloneNode(true);
                container._itemTemplate.classList.remove('is-active-field-focus');
            }
        });

        if (!window.acfLiveDrawerData || !window.acfLiveDrawerData.fields) return;
        const fields = window.acfLiveDrawerData.fields;

        for (const [name, data] of Object.entries(fields)) {
            if (!data) continue;
            // Se já tiver elemento mapeado explicitamente no HTML, pula
            if (document.querySelector('[data-acf-field="' + name + '"]')) continue;

            const val = typeof data === 'string' ? data : (data.val || '');
            const url = typeof data === 'object' ? (data.url || '') : '';
            const type = typeof data === 'object' ? (data.type || '') : '';
            const groupKey = typeof data === 'object' ? (data.group || '') : '';
            const isHeader = groupKey.indexOf('header') !== -1 || groupKey.indexOf('cabecalho') !== -1;
            const isFooter = groupKey.indexOf('footer') !== -1 || groupKey.indexOf('rodape') !== -1;
            const isHeaderFooter = isHeader || isFooter;

            // Escopo preferencial: a seção correspondente ao grupo ACF
            const targetScope = getSectionForGroup(groupKey);

            // ISOLAMENTO ESTRITO POR GRUPO DE CAMPOS:
            // Se o campo pertence a uma seção de conteúdo (não header/footer),
            // a busca DEVE ser estritamente confinada à sua seção correspondente.
            // Se targetScope não existir na página atual, pula para evitar vazamento global!
            if (!isHeaderFooter && !targetScope) {
                continue;
            }

            // Campos de ID ou Âncora de seção devem apontar para a seção em si, nunca para links de menu
            if (name.indexOf('section_id') !== -1 || name.indexOf('anchor') !== -1) {
                if (targetScope && !targetScope.hasAttribute('data-acf-field')) {
                    targetScope.setAttribute('data-acf-field', name);
                }
                continue;
            }

            let matchedEl = null;
            const searchScope = targetScope || (isHeader ? document.querySelector('header, .site-header, #masthead, #header') : (isFooter ? document.querySelector('footer, .site-footer, #colophon, #footer') : null));
            if (!searchScope) continue;

            // 1. Contador / Estatística animada com data-target / data-value / data-count
            if (val && (type === 'number' || !isNaN(val))) {
                const numStr = val.toString().trim();
                const sel = '[data-target="' + numStr + '"], [data-value="' + numStr + '"], [data-count="' + numStr + '"]';
                matchedEl = searchScope ? searchScope.querySelector(sel) : document.querySelector(sel);
            }

            // 2. Imagens / Arquivos
            if (!matchedEl && (type === 'image' || type === 'file' || (url && (url.endsWith('.webp') || url.endsWith('.png') || url.endsWith('.jpg') || url.endsWith('.svg') || url.endsWith('.gif'))))) {
                matchedEl = findLeafByImage(url || val, searchScope, isHeaderFooter);
            }

            // 3. Links / URLs
            if (!matchedEl && (type === 'link' || type === 'url' || (url && !val))) {
                matchedEl = findLeafByUrl(url, searchScope, isHeaderFooter);
            }

            // 4. Conteúdo de Texto ou Subcampos de Repetidores
            if (!matchedEl && val && val.trim().length >= 2) {
                matchedEl = findLeafByText(val, searchScope, isHeaderFooter);
            }

            // 5. Fallback por nome semântico / classe / ID na seção
            if (!matchedEl && targetScope) {
                matchedEl = findLeafByName(name, targetScope, isHeaderFooter);
            }

            if (matchedEl && !matchedEl.hasAttribute('data-acf-field')) {
                matchedEl.setAttribute('data-acf-field', name);
                if ((matchedEl.tagName === 'UL' || matchedEl.tagName === 'OL' || matchedEl.classList.contains('chips') || matchedEl.classList.contains('tags') || matchedEl.classList.contains('grid')) && matchedEl.children.length > 0) {
                    matchedEl._itemTemplate = matchedEl.children[0].cloneNode(true);
                    matchedEl._itemTemplate.classList.remove('is-active-field-focus');
                }
            }
        }
    }

    // =========================================================================
    // NORMALIZADOR E INJETOR UNIVERSAL DE ÍCONES DE EDIÇÃO (Padronização Total)
    // Controlado 100% pelo plugin - Compatível com temas legados, atuais e futuros
    // =========================================================================
    function normalizeAndInjectEditIcons() {
        const svgIconHtml = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
            '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>' +
            '<path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>' +
            '</svg>';

        function getFriendlyTitle(groupKey, fallbackLabel) {
            if (groupKey && window.acfLiveDrawerData && Array.isArray(window.acfLiveDrawerData.groups)) {
                for (let i = 0; i < window.acfLiveDrawerData.groups.length; i++) {
                    const g = window.acfLiveDrawerData.groups[i];
                    if (g && (g.key === groupKey || g.name === groupKey)) {
                        const cleanT = (g.title || '').replace(/^(?:Seção|Grupo|Configurações\s+do|Configurações\s+da)\s+/i, '').trim();
                        if (cleanT) return 'Editar ' + cleanT;
                    }
                }
            }
            if (fallbackLabel && fallbackLabel !== 'Editar Seção' && fallbackLabel !== 'Editar') {
                return fallbackLabel;
            }
            if (groupKey) {
                const clean = groupKey.replace(/^group_/, '').replace(/_section$/, '').replace(/_settings$/, '').replace(/_page$/, '').replace(/_/g, ' ');
                return 'Editar ' + clean.replace(/\b\w/g, function (l) { return l.toUpperCase(); });
            }
            return i18n.editSection || 'Editar Seção';
        }

        // 1. Padroniza todos os botões/ícones existentes criados pelos temas (ex: Rittal ou temas customizados)
        document.querySelectorAll('.acf-edit-icon, .abc_tech-acf-edit-icon, [data-acf-drawer-open]').forEach(function (icon) {
            icon.classList.add('abc_tech-acf-edit-icon', 'acf-edit-icon');

            const section = icon.closest('.editable-section, section, article, header, footer, div[class*="section"]');
            if (section) {
                section.classList.add('editable-section');
            }

            const rawHref = icon.getAttribute('href') || icon.href || '';
            const match = rawHref.match(/[?&;](?:acf_focus|group)=([^&#;]+)/);
            const groupKey = match ? decodeURIComponent(match[1]) : (icon.getAttribute('data-acf-drawer-open') || '');

            let currentLabel = icon.getAttribute('title') || icon.getAttribute('aria-label') || '';
            const existingLabelEl = icon.querySelector('.edit-icon-label') || icon.querySelector('.acf-edit-icon-label');
            if (existingLabelEl && existingLabelEl.textContent.trim()) {
                currentLabel = existingLabelEl.textContent.trim();
            }

            const finalTitle = getFriendlyTitle(groupKey, currentLabel);
            icon.setAttribute('title', finalTitle);
            icon.setAttribute('aria-label', finalTitle);

            let svgWrapper = icon.querySelector('.edit-icon-svg');
            if (!svgWrapper) {
                const existingSvg = icon.querySelector('svg');
                svgWrapper = document.createElement('span');
                svgWrapper.className = 'edit-icon-svg';
                svgWrapper.setAttribute('aria-hidden', 'true');
                if (existingSvg) {
                    svgWrapper.appendChild(existingSvg);
                } else {
                    svgWrapper.innerHTML = svgIconHtml;
                }
                icon.prepend(svgWrapper);
            }

            let labelEl = icon.querySelector('.edit-icon-label');
            if (!labelEl) {
                labelEl = document.createElement('span');
                labelEl.className = 'edit-icon-label';
                labelEl.textContent = finalTitle;
                icon.appendChild(labelEl);
            } else {
                labelEl.textContent = finalTitle;
            }
        });

        // 2. Injeta automaticamente botões para seções de grupos ACF que ainda não possuam botão no tema
        if (window.acfLiveDrawerData && Array.isArray(window.acfLiveDrawerData.groups) && window.acfLiveDrawerData.postId) {
            const adminPostUrl = window.acfLiveDrawerData.adminPostUrl || (window.location.origin + '/wp-admin/admin-post.php');
            const postId = window.acfLiveDrawerData.postId;

            window.acfLiveDrawerData.groups.forEach(function (g) {
                const groupKey = g.key;
                if (!groupKey) return;

                // REGRA 1: Se já existe QUALQUER botão no DOM para este grupo, NUNCA crie duplicata!
                const existingGroupBtn = document.querySelector(
                    'a[href*="' + groupKey + '"], ' +
                    '[data-acf-drawer-open="' + groupKey + '"], ' +
                    '[data-acf-group="' + groupKey + '"], ' +
                    '[data-acf-target="' + groupKey + '"]'
                );
                if (existingGroupBtn) {
                    return;
                }

                const isHeader = groupKey.indexOf('header') !== -1 || groupKey.indexOf('cabecalho') !== -1;
                const isFooter = groupKey.indexOf('footer') !== -1 || groupKey.indexOf('rodape') !== -1;

                const section = getSectionForGroup(groupKey);
                if (!section) return;

                // REGRA 2: Isolamento estrito contra vazamento: se não for grupo de header, NUNCA injeta em header/nav
                if (!isHeader && section.closest('header, nav, .site-header, #masthead')) {
                    return;
                }
                // REGRA 3: Se não for grupo de footer, NUNCA injeta em footer
                if (!isFooter && section.closest('footer, .site-footer, #colophon')) {
                    return;
                }

                // REGRA 4: Garante que o container não seja um elemento inline ou botão wrapper
                if (section.tagName === 'A' || section.tagName === 'BUTTON' || section.classList.contains('btn') || section.classList.contains('header-cta')) {
                    return;
                }

                if (section.querySelector('.abc_tech-acf-edit-icon, .acf-edit-icon, [data-acf-drawer-open]')) {
                    return;
                }

                section.classList.add('editable-section');

                const finalTitle = getFriendlyTitle(groupKey, g.title ? ('Editar ' + g.title) : '');
                const btn = document.createElement('a');
                btn.href = adminPostUrl + '?action=acf_live_drawer_endpoint&post_id=' + encodeURIComponent(postId) + '&group=' + encodeURIComponent(groupKey);
                btn.className = 'abc_tech-acf-edit-icon acf-edit-icon';
                btn.title = finalTitle;
                btn.setAttribute('aria-label', finalTitle);
                btn.setAttribute('data-acf-drawer-open', groupKey);

                btn.innerHTML = '<span class="edit-icon-svg" aria-hidden="true">' + svgIconHtml + '</span>' +
                                '<span class="edit-icon-label">' + finalTitle + '</span>';

                section.appendChild(btn);
            });
        }
    }

    autoMapDomFields();
    normalizeAndInjectEditIcons();

    const i18n = (window.acfLiveDrawerData && window.acfLiveDrawerData.i18n) || {};

    // 1. Alternador do Modo Edição
    const adminBarItem = document.getElementById('wp-admin-bar-acf_live_drawer_toggle') || document.getElementById('wp-admin-bar-abc_editor_mode_toggle');
    const adminBarDot  = document.getElementById('abc-admin-bar-dot');
    const adminBarText = document.getElementById('abc-admin-bar-text');
    const toast        = document.getElementById('abc-editor-toast');
    const toastDot     = document.getElementById('abc-editor-toast-dot');
    const toastText    = document.getElementById('abc-editor-toast-text');
    let toastTimeout   = null;

    let isEditorMode = true;
    try {
        const saved = localStorage.getItem(STORAGE_MODE_KEY);
        if (saved !== null) {
            isEditorMode = saved === 'true';
        }
    } catch (e) { }

    function updateEditorModeUI(showToast) {
        if (isEditorMode) {
            body.classList.remove('abc-editor-mode-disabled');
            document.querySelectorAll('.acf-drawer-bar-dot, .abc-admin-bar-mode-dot').forEach(function(dot) {
                dot.classList.remove('is-disabled');
            });
            document.querySelectorAll('.acf-drawer-bar-text, .abc-admin-bar-mode-text').forEach(function(txt) {
                txt.textContent = i18n.modeOnBar || 'Modo Edição: ON';
            });
        } else {
            body.classList.add('abc-editor-mode-disabled');
            document.querySelectorAll('.acf-drawer-bar-dot, .abc-admin-bar-mode-dot').forEach(function(dot) {
                dot.classList.add('is-disabled');
            });
            document.querySelectorAll('.acf-drawer-bar-text, .abc-admin-bar-mode-text').forEach(function(txt) {
                txt.textContent = i18n.modeOffBar || 'Modo Edição: OFF';
            });
            if (drawer && drawer.classList.contains('is-active')) {
                closeDrawer();
            }
        }

        if (showToast && toast) {
            if (toastDot) {
                if (isEditorMode) toastDot.classList.remove('is-disabled');
                else toastDot.classList.add('is-disabled');
            }
            if (toastText) {
                toastText.textContent = isEditorMode ? (i18n.modeOn || 'Modo Edição ativado') : (i18n.modeOff || 'Modo Edição desativado');
            }
            toast.classList.add('is-visible');
            clearTimeout(toastTimeout);
            toastTimeout = setTimeout(function () {
                toast.classList.remove('is-visible');
            }, 2400);
        }
    }

    function toggleEditorMode() {
        isEditorMode = !isEditorMode;
        try {
            localStorage.setItem(STORAGE_MODE_KEY, isEditorMode ? 'true' : 'false');
        } catch (e) { }
        updateEditorModeUI(true);
    }

    updateEditorModeUI(false);

    // Delegação para o clique no botão do Admin Bar
    document.addEventListener('click', function (e) {
        const toggleLink = e.target.closest('a[href="#toggle-editor-mode"]');
        if (toggleLink) {
            e.preventDefault();
            toggleEditorMode();
        }
    });

    // Atalho Alt + E
    window.addEventListener('keydown', function (e) {
        if (e.altKey && (e.key === 'e' || e.key === 'E')) {
            e.preventDefault();
            toggleEditorMode();
        }
    });



    // 3. Barra Redimensionável
    if (resizer) {
        let isDragging = false;
        let startX = 0;
        let startWidthPercent = 40;
        let currentWidthPercent = 40;

        try {
            const savedW = localStorage.getItem(STORAGE_WIDTH_KEY);
            if (savedW) {
                const parsed = parseFloat(savedW);
                if (!isNaN(parsed) && parsed >= 25 && parsed <= 85) {
                    currentWidthPercent = parsed;
                    document.documentElement.style.setProperty('--abc-drawer-width', parsed + '%');
                }
            }
        } catch (err) { }

        function onPointerDown(e) {
            if (window.innerWidth <= 900) return;
            isDragging = true;
            startX = e.clientX;
            const drawerPx = drawerPanel ? drawerPanel.getBoundingClientRect().width : (window.innerWidth * 0.4);
            startWidthPercent = (drawerPx / window.innerWidth) * 100;

            body.classList.add('is-resizing-drawer');
            if (resizer.setPointerCapture && e.pointerId) {
                try { resizer.setPointerCapture(e.pointerId); } catch (err) { }
            }
            e.preventDefault();
        }

        function onPointerMove(e) {
            if (!isDragging) return;
            const deltaX = startX - e.clientX;
            const deltaPercent = (deltaX / window.innerWidth) * 100;
            let newPercent = startWidthPercent + deltaPercent;

            if (newPercent < 25) newPercent = 25;
            if (newPercent > 85) newPercent = 85;

            currentWidthPercent = newPercent;
            document.documentElement.style.setProperty('--abc-drawer-width', newPercent.toFixed(1) + '%');
        }

        function onPointerUp(e) {
            if (!isDragging) return;
            isDragging = false;
            body.classList.remove('is-resizing-drawer');
            if (resizer.releasePointerCapture && e.pointerId) {
                try { resizer.releasePointerCapture(e.pointerId); } catch (err) { }
            }
            try {
                localStorage.setItem(STORAGE_WIDTH_KEY, currentWidthPercent.toFixed(1));
            } catch (err) { }
        }

        resizer.addEventListener('pointerdown', onPointerDown);
        window.addEventListener('pointermove', onPointerMove);
        window.addEventListener('pointerup', onPointerUp);
        window.addEventListener('pointercancel', onPointerUp);

        resizer.addEventListener('dblclick', function () {
            currentWidthPercent = 40;
            document.documentElement.style.setProperty('--abc-drawer-width', '40%');
            try { localStorage.setItem(STORAGE_WIDTH_KEY, '40'); } catch (err) { }
        });
    }

    // 4. Abertura e Fechamento do Drawer
    function openDrawer(url, label, targetSection) {
        if (!drawer) drawer = document.getElementById('abc-acf-drawer');
        if (!drawerIframe) drawerIframe = document.getElementById('abc-drawer-iframe');
        if (!drawerPanel && drawer) drawerPanel = drawer.querySelector('.abc-drawer-panel');
        if (!drawerLoader) drawerLoader = document.getElementById('abc-drawer-loader');
        if (!drawerTitle) drawerTitle = document.getElementById('abc-drawer-title');
        if (!drawerExternal) drawerExternal = document.getElementById('abc-drawer-external');

        if (!drawer || !drawerIframe) return;

        currentTargetSection = targetSection || null;

        let cleanUrl = (url || '').replace(/&amp;/g, '&').replace(/&#038;/g, '&');
        let drawerUrl = cleanUrl;
        let activeGroupKey = null;
        try {
            const parsedUrl = new URL(cleanUrl, window.location.origin);
            const postId = parsedUrl.searchParams.get('post') || 
                           parsedUrl.searchParams.get('post_id') || 
                           parsedUrl.searchParams.get('amp;post') || 
                           parsedUrl.searchParams.get('amp;post_id') || 
                           (window.acfLiveDrawerData && window.acfLiveDrawerData.postId);
            const groupKey = parsedUrl.searchParams.get('acf_focus') || 
                             parsedUrl.searchParams.get('amp;acf_focus') || 
                             parsedUrl.searchParams.get('group') || 
                             parsedUrl.searchParams.get('amp;group');
            if (groupKey) {
                activeGroupKey = groupKey;
            }
            if (postId) {
                let endpoint = window.location.origin + '/wp-admin/admin-post.php?action=acf_live_drawer_endpoint&post_id=' + encodeURIComponent(postId);
                if (groupKey) {
                    endpoint += '&group=' + encodeURIComponent(groupKey);
                }
                drawerUrl = endpoint;
            }
        } catch (e) { }

        // Se targetSection não foi passado diretamente, descobre pelo grupo ativo
        if (!currentTargetSection && activeGroupKey) {
            currentTargetSection = getSectionForGroup(activeGroupKey);
        }

        if (drawerTitle) drawerTitle.textContent = label || i18n.editSection || 'Editar Seção';
        if (drawerExternal) drawerExternal.setAttribute('href', cleanUrl || url);

        document.documentElement.classList.add('is-drawer-split-active');
        body.classList.add('is-drawer-split');

        if (currentTargetSection) {
            setTimeout(function () {
                currentTargetSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }, 180);
        }

        if (drawerLoader) drawerLoader.classList.remove('is-hidden');
        drawerIframe.src = drawerUrl;

        drawer.classList.add('is-active');
        drawer.setAttribute('aria-hidden', 'false');
    }

    function closeDrawer(force) {
        if (!drawer) drawer = document.getElementById('abc-acf-drawer');
        if (!drawerIframe) drawerIframe = document.getElementById('abc-drawer-iframe');

        if (!drawer || !drawerIframe) return;

        if (!force && hasUnsavedChanges) {
            const confirmLeave = window.confirm(i18n.unsavedChanges || 'Você tem alterações não salvas no formulário. Deseja realmente fechar o painel lateral?');
            if (!confirmLeave) return;
        }
        hasUnsavedChanges = false;

        currentTargetSection = null;

        document.documentElement.classList.remove('is-drawer-split-active');
        body.classList.remove('is-drawer-split');
        document.querySelectorAll('.is-active-field-focus').forEach(function (el) {
            el.classList.remove('is-active-field-focus');
        });

        drawer.classList.remove('is-active');
        drawer.setAttribute('aria-hidden', 'true');
        setTimeout(function () {
            if (!drawer.classList.contains('is-active')) {
                drawerIframe.src = 'about:blank';
            }
        }, 360);
    }

    // Proteção contra fechamento acidental da aba se houver alterações pendentes
    window.addEventListener('beforeunload', function (e) {
        if (hasUnsavedChanges && drawer && drawer.classList.contains('is-active')) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    if (drawerClose) drawerClose.addEventListener('click', function () { closeDrawer(false); });
    if (drawerBackdrop) drawerBackdrop.addEventListener('click', function () { closeDrawer(false); });

    if (drawerIframe && drawerLoader) {
        drawerIframe.addEventListener('load', function () {
            drawerLoader.classList.add('is-hidden');
            if (pendingFieldFocus) {
                const targetToFocus = pendingFieldFocus;
                pendingFieldFocus = null;
                setTimeout(function () {
                    if (drawerIframe && drawerIframe.contentWindow) {
                        drawerIframe.contentWindow.postMessage({
                            type: 'abc_focus_field_in_drawer',
                            fieldName: targetToFocus.fieldName,
                            fieldKey: targetToFocus.fieldKey,
                            repeater: targetToFocus.repeater || '',
                            row: targetToFocus.row !== undefined ? targetToFocus.row : ''
                        }, window.location.origin);
                    }
                }, 220);
            }
        });
        drawerIframe.addEventListener('error', function () {
            drawerLoader.classList.remove('is-hidden');
            const span = drawerLoader.querySelector('span');
            if (span) span.textContent = i18n.loadError || 'Erro ao carregar campos.';
        });
    }

    if (drawerRefresh) {
        drawerRefresh.addEventListener('click', function () {
            const drawerUrl = drawerIframe ? drawerIframe.getAttribute('src') : '';
            if (drawerUrl) {
                try {
                    sessionStorage.setItem('acf_live_drawer_restore', JSON.stringify({
                        url: drawerUrl,
                        title: drawerTitle ? drawerTitle.textContent : '',
                        scrollX: window.scrollX,
                        scrollY: window.scrollY
                    }));
                } catch (e) { }
            }
            window.location.reload();
        });
    }

    // Restaura o Drawer aberto automaticamente após recarregar a página
    try {
        const restoreData = sessionStorage.getItem('acf_live_drawer_restore');
        if (restoreData) {
            sessionStorage.removeItem('acf_live_drawer_restore');
            const parsed = JSON.parse(restoreData);
            if (parsed && parsed.url) {
                openDrawer(parsed.url, parsed.title || '', null);
                if (parsed.scrollY !== undefined) {
                    window.scrollTo(parsed.scrollX || 0, parsed.scrollY);
                }
                setTimeout(function () {
                    if (drawerSaveBtn) {
                        drawerSaveBtn.classList.add('is-success');
                        const span = drawerSaveBtn.querySelector('span');
                        if (span) span.textContent = i18n.saved || 'Salvo!';
                        setTimeout(function () {
                            drawerSaveBtn.classList.remove('is-success');
                            if (span) span.textContent = i18n.save || 'Salvar';
                        }, 2400);
                    }
                }, 400);
            }
        }
    } catch (e) { }

    if (drawerSaveBtn && drawerIframe) {
        drawerSaveBtn.addEventListener('click', function () {
            try {
                const iframeDoc = drawerIframe.contentDocument || drawerIframe.contentWindow.document;
                const submitBtn = iframeDoc.getElementById('acf-native-submit') || iframeDoc.getElementById('abc-native-submit') || iframeDoc.querySelector('input[type="submit"]');
                if (submitBtn) {
                    submitBtn.click();
                    drawerSaveBtn.classList.remove('is-error', 'is-success');
                    drawerSaveBtn.classList.add('is-saving');
                    const span = drawerSaveBtn.querySelector('span');
                    if (span) span.textContent = i18n.saving || 'Salvando...';

                    // Timeout defensivo de 15 segundos para evitar travamento em caso de erro de rede
                    clearTimeout(saveTimeout);
                    saveTimeout = setTimeout(function () {
                        if (drawerSaveBtn && drawerSaveBtn.classList.contains('is-saving')) {
                            drawerSaveBtn.classList.remove('is-saving');
                            drawerSaveBtn.classList.add('is-error');
                            const span = drawerSaveBtn.querySelector('span');
                            if (span) span.textContent = i18n.saveError || 'Erro ao Salvar';
                            setTimeout(function () {
                                drawerSaveBtn.classList.remove('is-error');
                                if (span) span.textContent = i18n.save || 'Salvar';
                            }, 3500);
                        }
                    }, 15000);
                }
            } catch (err) { }
        });
    }

    // 5. Mensageria Iframe <-> Janela Pai (Blindagem Estrita de Segurança)
    window.addEventListener('message', function (event) {
        // Blindagem 1: Origem idêntica (bloqueia qualquer mensagem de sites/scripts externos)
        if (event.origin !== window.location.origin) return;

        // Blindagem 2: Somente aceita mensagens que partem do iframe ativo do drawer
        if (!drawerIframe || event.source !== drawerIframe.contentWindow) return;

        if (!event.data || typeof event.data !== 'object') return;

        // A. Confirmação de salvamento
        if (event.data.type === 'abc_acf_saved') {
            hasUnsavedChanges = false;
            clearTimeout(saveTimeout);
            if (drawerSaveBtn) {
                drawerSaveBtn.classList.remove('is-saving', 'is-error');
                drawerSaveBtn.classList.add('is-success');
                const span = drawerSaveBtn.querySelector('span');
                if (span) span.textContent = i18n.saved || 'Salvo!';
            }

            // Recarregamento Nativo e Seguro com Preservação do Drawer
            // 100% universal e agnóstico: garante que qualquer tema WordPress (com ACF Free ou Pro),
            // carrosséis, sliders, marquees, formulários e scripts nativos inicializem
            // perfeitamente a partir do PHP do WordPress, sem quebrar estilos nem travar o navegador.
            const drawerUrl = drawerIframe ? drawerIframe.getAttribute('src') : '';
            if (drawerUrl) {
                try {
                    sessionStorage.setItem('acf_live_drawer_restore', JSON.stringify({
                        url: drawerUrl,
                        title: drawerTitle ? drawerTitle.textContent : '',
                        scrollX: window.scrollX,
                        scrollY: window.scrollY
                    }));
                } catch (e) { }
            }

            setTimeout(function () {
                window.location.reload();
            }, 600);
        }

        // B. Live Preview em tempo real ao digitar e Descoberta Dinâmica de Elementos
        function findTarget(fieldName, overrideValue) {
            if (!fieldName) return null;

            const fieldData = (window.acfLiveDrawerData && window.acfLiveDrawerData.fields) ? window.acfLiveDrawerData.fields[fieldName] : null;
            let val = fieldData ? (typeof fieldData === 'string' ? fieldData : (fieldData.val || '')) : '';
            if (!val && overrideValue && typeof overrideValue === 'string') {
                val = overrideValue;
            }

            let url = fieldData && typeof fieldData === 'object' ? (fieldData.url || '') : '';
            if (!url && overrideValue && typeof overrideValue === 'string' && (overrideValue.indexOf('/') !== -1 || overrideValue.indexOf('#') !== -1)) {
                url = overrideValue;
            }

            const type = fieldData && typeof fieldData === 'object' ? (fieldData.type || '') : '';
            const groupKey = fieldData && typeof fieldData === 'object' ? (fieldData.group || '') : '';
            const isHeaderFooter = groupKey.indexOf('header') !== -1 || groupKey.indexOf('footer') !== -1;

            // Se currentTargetSection não foi definida, tenta resolver pelo grupo do campo
            let scopedSection = currentTargetSection;
            if (!scopedSection && groupKey) {
                scopedSection = getSectionForGroup(groupKey);
            }

            // 1. Se estivermos editando uma seção específica, busca estritamente nela
            if (scopedSection) {
                // A. Elemento já mapeado com data-acf-field
                let el = scopedSection.querySelector('[data-acf-field="' + fieldName + '"]');
                if (el) return el;

                // B. Se o campo for o próprio ID / Âncora da seção (ex: about_section_id com valor "sobre-nos")
                if (fieldName.indexOf('section_id') !== -1 || fieldName.indexOf('anchor') !== -1 || (scopedSection.id && scopedSection.id === val)) {
                    return scopedSection;
                }

                // C. Nome / Atributo / ID / Classe na seção
                el = findLeafByName(fieldName, scopedSection, isHeaderFooter);
                if (el) return el;

                // D. Imagem na seção
                if ((type === 'image' || type === 'file') && (url || val)) {
                    el = findLeafByImage(url || val, scopedSection, isHeaderFooter);
                    if (el) return el;
                }

                // E. URL na seção (para campos de Link ou URL)
                if (url) {
                    el = findLeafByUrl(url, scopedSection, isHeaderFooter);
                    if (el) return el;
                }

                // F. Conteúdo de Texto na seção (compara leaf nodes dinamicamente)
                if (val) {
                    el = findLeafByText(val, scopedSection, isHeaderFooter);
                    if (el) return el;
                }

                // IMPORTANTE: Se o campo pertence a uma seção e nada foi encontrado nela,
                // NÃO caia na busca global para evitar selecionar menus do header ou links de outras seções!
                return null;
            }

            // Se o campo pertence a uma seção de conteúdo e não foi encontrada a seção,
            // bloqueia a busca global para evitar vazamento entre seções
            if (!isHeaderFooter) {
                return null;
            }

            // 2. Busca Global Dinâmica (usada exclusivamente quando editando cabeçalho ou rodapé)
            let globalEl = document.querySelector('[data-acf-field="' + fieldName + '"]');
            if (globalEl && (isHeaderFooter || !isIgnoredElement(globalEl, false))) return globalEl;

            globalEl = findLeafByName(fieldName, null, isHeaderFooter);
            if (globalEl) return globalEl;

            if ((type === 'image' || type === 'file') && (url || val)) {
                globalEl = findLeafByImage(url || val, null, isHeaderFooter);
                if (globalEl) return globalEl;
            }

            if (url) {
                globalEl = findLeafByUrl(url, null, isHeaderFooter);
                if (globalEl) return globalEl;
            }

            if (val) {
                globalEl = findLeafByText(val, null, isHeaderFooter);
                if (globalEl) return globalEl;
            }

            return null;
        }

        // Sanitizador de HTML em memória (Prevenção absoluta contra DOM XSS)
        function sanitizeHtml(html) {
            if (typeof html !== 'string') return '';
            try {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const dangerous = doc.querySelectorAll('script, iframe, object, embed, applet, meta, link, style');
                dangerous.forEach(function (el) { el.remove(); });
                const allElements = doc.body.querySelectorAll('*');
                allElements.forEach(function (el) {
                    Array.from(el.attributes).forEach(function (attr) {
                        const attrName = attr.name.toLowerCase();
                        const attrVal = (attr.value || '').trim().toLowerCase();
                        if (attrName.startsWith('on') || attrVal.startsWith('javascript:') || attrVal.startsWith('data:text/html')) {
                            el.removeAttribute(attr.name);
                        }
                    });
                });
                return doc.body.innerHTML;
            } catch (e) {
                return html.replace(/<script\b[^<]*(?:(?!<\/script>)<[^<]*)*<\/script>/gi, '');
            }
        }

        function updateLiveElement(targetEl, value, fieldName) {
            if (!targetEl) return;

            // 1. Inputs e Textareas
            if (targetEl.tagName === 'INPUT' || targetEl.tagName === 'TEXTAREA') {
                targetEl.value = value;
                return;
            }

            // 2. Imagens
            if (targetEl.tagName === 'IMG') {
                if (typeof value === 'string' && (value.startsWith('http') || value.startsWith('/') || value.startsWith('data:'))) {
                    targetEl.src = value;
                }
                return;
            }

            // 3. Links / URLs
            if (targetEl.tagName === 'A') {
                if (fieldName && (fieldName.endsWith('_link') || fieldName.endsWith('_url'))) {
                    if (typeof value === 'string') targetEl.href = value;
                    return;
                }
            }

            // 4. Suporte a Color Picker do ACF (Cores HEX e RGB)
            if (typeof value === 'string' && (/^#([0-9a-f]{3}|[0-9a-f]{6})$/i.test(value.trim()) || /^rgb/i.test(value.trim()))) {
                const trimmedColor = value.trim();
                const chipIcon = targetEl.classList.contains('chip-icon') ? targetEl : targetEl.querySelector('.chip-icon');
                if (chipIcon) {
                    chipIcon.style.color = trimmedColor;
                    return;
                }
                if (targetEl.style.color) {
                    targetEl.style.color = trimmedColor;
                    return;
                }
                if (targetEl.style.backgroundColor) {
                    targetEl.style.backgroundColor = trimmedColor;
                    return;
                }
            }

            // 5. Conteúdo com HTML explícito (ex: TinyMCE / Rich Text / WYSIWYG) - Sanitizado
            const isHtml = typeof value === 'string' && /<[a-z][\s\S]*>/i.test(value);
            if (isHtml || targetEl.classList.contains('entry-content')) {
                targetEl.innerHTML = sanitizeHtml(value);
                return;
            }

            // 6. Listas Não-Ordenadas ou Ordenadas (UL / OL)
            // Preserva ícones SVG (checkmarks, setas), classes e formatação dos <li>
            if (targetEl.tagName === 'UL' || targetEl.tagName === 'OL') {
                if (!targetEl._itemTemplate) {
                    const existingLi = targetEl.querySelector('li');
                    if (existingLi) {
                        targetEl._itemTemplate = existingLi.cloneNode(true);
                        targetEl._itemTemplate.classList.remove('is-active-field-focus');
                    }
                }

                let lines = [];
                if (typeof value === 'string') {
                    if (value.indexOf('\n') !== -1) {
                        lines = value.split(/\r\n|\n|\r/).map(function (s) { return s.trim(); }).filter(Boolean);
                    } else if (value.indexOf(',') !== -1) {
                        lines = value.split(',').map(function (s) { return s.trim(); }).filter(Boolean);
                    } else if (value.trim()) {
                        lines = [value.trim()];
                    }
                }

                targetEl.innerHTML = '';

                lines.forEach(function (lineText) {
                    let li;
                    if (targetEl._itemTemplate) {
                        li = targetEl._itemTemplate.cloneNode(true);
                        const icon = li.querySelector('svg, i, .icon, .check-icon');
                        if (icon) {
                            li.innerHTML = '';
                            li.appendChild(icon.cloneNode(true));
                            li.appendChild(document.createTextNode(' ' + lineText));
                        } else {
                            const span = li.querySelector('span');
                            if (span) {
                                span.textContent = lineText;
                            } else {
                                li.textContent = lineText;
                            }
                        }
                    } else {
                        li = document.createElement('li');
                        li.textContent = lineText;
                    }
                    targetEl.appendChild(li);
                });
                return;
            }

            // 7. Containers com Itens Repetidos em Grid/Tags/Listas
            const isGridOrListContainer = (
                targetEl._itemTemplate ||
                (targetEl.children.length > 0 && targetEl.querySelector('.item, .chip, .badge, .tag, [class*="item"]')) ||
                (fieldName && (fieldName.endsWith('_items') || fieldName.endsWith('_chips') || fieldName.endsWith('_tags') || fieldName.endsWith('_list')))
            );

            if (isGridOrListContainer) {
                if (!targetEl._itemTemplate && targetEl.children.length > 0) {
                    targetEl._itemTemplate = targetEl.children[0].cloneNode(true);
                    targetEl._itemTemplate.classList.remove('is-active-field-focus');
                }

                let lines = [];
                if (typeof value === 'string') {
                    if (value.indexOf('\n') !== -1) {
                        lines = value.split(/\r\n|\n|\r/).map(function (s) { return s.trim(); }).filter(Boolean);
                    } else if (value.indexOf(',') !== -1) {
                        lines = value.split(',').map(function (s) { return s.trim(); }).filter(Boolean);
                    } else if (value.trim()) {
                        lines = [value.trim()];
                    }
                }

                targetEl.innerHTML = '';

                lines.forEach(function (lineText) {
                    let item;
                    if (targetEl._itemTemplate) {
                        item = targetEl._itemTemplate.cloneNode(true);
                        const span = item.querySelector('span') || item;
                        span.textContent = lineText;
                    } else {
                        item = document.createElement('div');
                        item.className = 'item';
                        item.textContent = lineText;
                    }
                    targetEl.appendChild(item);
                });
                return;
            }

            // 8. Elementos com Ícone Fixo (ex: botões com SVG, títulos com badge/ícone)
            const icon = targetEl.querySelector('svg, i, .icon, [class*="icon"]');
            if (icon && !isMultiLine) {
                const textContainer = targetEl.querySelector('span:not([class*="icon"]):not(.badge)');
                if (textContainer) {
                    textContainer.textContent = value;
                    return;
                }
                const clonedIcon = icon.cloneNode(true);
                targetEl.innerHTML = '';
                targetEl.appendChild(clonedIcon);
                targetEl.appendChild(document.createTextNode(' ' + value));
                return;
            }

            // 9. Elemento de Texto Padrão (h1, h2, h3, p, span, etc.)
            targetEl.textContent = value;
        }

        if (event.data.type === 'abc_live_field_update') {
            hasUnsavedChanges = true;
            const fieldName = event.data.fieldName;
            const value = event.data.value;
            const targetEl = findTarget(fieldName, value);

            if (targetEl) {
                updateLiveElement(targetEl, value, fieldName);
                if (!targetEl.classList.contains('is-active-field-focus')) {
                    document.querySelectorAll('.is-active-field-focus').forEach(function (el) {
                        el.classList.remove('is-active-field-focus');
                    });
                    targetEl.classList.add('is-active-field-focus');
                }
            }
        }

        // C. Âncora e Destaque do campo em foco (moldura ::before e outline brilhante)
        if (event.data.type === 'abc_field_focus') {
            const fieldName = event.data.fieldName;
            const fieldValue = event.data.fieldValue;

            document.querySelectorAll('.is-active-field-focus').forEach(function (el) {
                el.classList.remove('is-active-field-focus');
            });

            const targetEl = findTarget(fieldName, fieldValue);

            if (targetEl) {
                targetEl.classList.add('is-active-field-focus');

                // Garante que o elemento seja visível e realiza rolagem suave centralizada
                try {
                    targetEl.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center',
                        inline: 'nearest'
                    });
                } catch (e) {
                    const rect = targetEl.getBoundingClientRect();
                    const topPos = window.pageYOffset + rect.top - (window.innerHeight / 2);
                    window.scrollTo({ top: Math.max(0, topPos), behavior: 'smooth' });
                }
            }
        }
    });

    // 6. Escape fecha o drawer
    window.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && drawer && drawer.classList.contains('is-active')) {
            closeDrawer();
        }
    });

    // 7. Interceptação de cliques em botões de edição de seção (compatível com qualquer tema)
    document.addEventListener('click', function (e) {
        const icon = e.target.closest('.abc_tech-acf-edit-icon, .acf-drawer-open-group, .acf-edit-icon, [data-acf-drawer-open]');
        if (!icon) return;

        if (e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) return;

        e.preventDefault();
        e.stopPropagation();

        const rawUrl = icon.getAttribute('href') || icon.href || '';
        const url = rawUrl.replace(/&amp;/g, '&').replace(/&#038;/g, '&');
        const labelSpan = icon.querySelector('.edit-icon-label') || icon.querySelector('.acf-edit-icon-label');
        const label = labelSpan ? labelSpan.textContent.trim() : (icon.getAttribute('title') || icon.getAttribute('aria-label') || i18n.editSection || 'Editar Seção');
        let targetSection = icon.closest('.editable-section, section, article, header, footer, div[class*="section"]');

        const match = url.match(/[?&;](?:acf_focus|group)=([^&#;]+)/);
        const groupKey = match ? decodeURIComponent(match[1]) : (icon.getAttribute('data-acf-drawer-open') || '');
        const isHeader = groupKey.indexOf('header') !== -1 || groupKey.indexOf('cabecalho') !== -1;
        const isFooter = groupKey.indexOf('footer') !== -1 || groupKey.indexOf('rodape') !== -1;

        // Se o targetSection estiver no cabeçalho mas o grupo NÃO for de cabeçalho, descarta e resolve a seção real
        if (targetSection && !isHeader && (targetSection.closest('header, nav, .site-header, #masthead') || targetSection.tagName === 'HEADER' || targetSection.tagName === 'NAV')) {
            targetSection = null;
        }
        if (targetSection && !isFooter && (targetSection.closest('footer, .site-footer, #colophon') || targetSection.tagName === 'FOOTER')) {
            targetSection = null;
        }

        if (!targetSection && groupKey) {
            targetSection = getSectionForGroup(groupKey);
        }

        if (url) {
            openDrawer(url, label, targetSection);
        }
    }, true);
}

// Inicialização segura compatível com execução síncrona, assíncrona ou diferida
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAcfLiveDrawer);
} else {
    initAcfLiveDrawer();
}
