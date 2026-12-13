/**
 * ACF Live Drawer - Universal Runtime JavaScript (ACF Free & ACF Pro)
 *
 * Funcionalidades:
 * - Modo Edição (Toggle On/Off via Admin Bar ou Atalho Alt + E)
 * - Split-Screen Lateral com barra redimensionável e persistência no localStorage
 * - Motor Universal Zero-Config de Descoberta de Seções e Campos no DOM (funciona mesmo com group_hashes e sem helpers PHP no tema)
 * - Suporte completo a Posts, Pages, CPTs, Taxonomias, Autores e ACF Pro Options Pages
 * - Live Preview em tempo real para Texto, WYSIWYG, Imagens (com srcset/background-image), Links, Cores, Listas, Repeaters e Flexible Content
 * - Clique direto no front-end (Alt + Clique em qualquer campo mapeado abre e foca o campo exato na gaveta)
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
    let currentActiveGroupKey = null;
    let loadedIframeContextKey = null;
    let hasUnsavedChanges = false;
    let saveTimeout = null;
    let pendingFieldFocus = null;

    const groupSectionCache = {};
    const i18n = (window.acfLiveDrawerData && window.acfLiveDrawerData.i18n) || {};

    // =========================================================================
    // HELPERS DE NORMALIZAÇÃO E ESCOPO SEGURO NO DOM
    // =========================================================================

    function slugify(str) {
        if (!str || typeof str !== 'string') return '';
        return str
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .replace(/^(?:secao|secção|section|grupo|group|configuracoes|configurações|opcoes|opções|pagina|página|page)\b[:\-\s]*/i, '')
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '');
    }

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

    function getGroupMeta(groupKey) {
        if (!groupKey || !window.acfLiveDrawerData || !Array.isArray(window.acfLiveDrawerData.groups)) {
            return null;
        }
        for (let i = 0; i < window.acfLiveDrawerData.groups.length; i++) {
            const g = window.acfLiveDrawerData.groups[i];
            if (g && g.key === groupKey) return g;
        }
        return null;
    }

    function isHeaderFooterContext(groupKey, groupTitle, isOptions) {
        const combined = ((groupKey || '') + ' ' + (groupTitle || '')).toLowerCase();
        const isHeader = /header|cabecalho|cabeçalho|topbar|navbar|menu/.test(combined);
        const isFooter = /footer|rodape|rodapé|colophon/.test(combined);
        return {
            isHeader: isHeader,
            isFooter: isFooter,
            allowGlobalChrome: Boolean(isHeader || isFooter || isOptions)
        };
    }

    function isIgnoredElement(el, allowHeaderFooter) {
        if (!el || !(el instanceof Element)) return true;
        if (el.closest('#abc-acf-drawer, #wpadminbar, #abc-editor-toast, script, style, noscript, template, svg')) return true;
        if (el.classList.contains('abc_tech-acf-edit-icon') || el.classList.contains('acf-edit-icon')) return true;

        if (!allowHeaderFooter && el.closest('header, nav, .site-header, .header-nav, .nav-menu, #primary-menu, #masthead, footer, .site-footer, #colophon')) {
            return true;
        }
        return false;
    }

    function isValidContentSection(el) {
        if (!el || !(el instanceof Element)) return false;
        if (el.closest('header, nav, .site-header, #masthead, footer, .site-footer, #colophon')) return false;
        if (el.closest('#abc-acf-drawer, #wpadminbar, script, style')) return false;
        if (el.tagName === 'A' || el.tagName === 'BUTTON' || el.classList.contains('btn') || el.classList.contains('header-cta')) return false;

        const tag = el.tagName;
        if (tag === 'SECTION' || tag === 'ARTICLE') return true;
        if (el.classList.contains('editable-section') || el.hasAttribute('data-section') || el.hasAttribute('data-acf-section')) return true;

        if (tag === 'DIV') {
            const cls = typeof el.className === 'string' ? el.className : '';
            if (/-section\b|__section\b|\bsection-|\bblock-|\bwp-block-|\belementor-top-section\b|\bbrxe-section\b/i.test(cls)) {
                return true;
            }
            const parent = el.parentElement;
            if (parent && (parent.tagName === 'MAIN' || parent.id === 'primary' || parent.id === 'content' || parent.classList.contains('site-main') || parent.classList.contains('entry-content'))) {
                return true;
            }
        }
        return false;
    }

    function findClosestSectionContainer(el, allowHeaderFooter) {
        if (!el || !(el instanceof Element)) return null;
        if (allowHeaderFooter) {
            const chrome = el.closest('header, .site-header, #masthead, footer, .site-footer, #colophon');
            if (chrome) return chrome;
        }
        const sec = el.closest('.editable-section, section, [data-section], [data-acf-section], .elementor-top-section, .brxe-section, article');
        if (sec && isValidContentSection(sec)) return sec;

        let curr = el.parentElement;
        while (curr && curr !== document.body) {
            if (isValidContentSection(curr)) return curr;
            curr = curr.parentElement;
        }
        return document.querySelector('main, .site-main, #primary, .entry-content');
    }

    // =========================================================================
    // BUSCADORES DE ELEMENTOS FOLHA (TEXTO, IMAGEM, URL, NOME SEMÂNTICO)
    // =========================================================================

    function findLeafByText(text, root, allowHeaderFooter) {
        if (!text || typeof text !== 'string') return null;
        const clean = normalizeText(text);
        if (clean.length < 2) return null;

        const scope = root || document.body;
        const candidates = scope.querySelectorAll('h1, h2, h3, h4, h5, h6, p, a, button, span, strong, em, li, dt, dd, blockquote, figcaption, code, label, td, th, div');
        let bestMatch = null;
        let bestLen = Infinity;
        const snippet = clean.length > 42 ? clean.slice(0, 42).trim() : null;

        for (let i = 0; i < candidates.length; i++) {
            const el = candidates[i];
            if (isIgnoredElement(el, allowHeaderFooter)) continue;

            const content = normalizeText(el.innerText || el.textContent || '');
            if (!content) continue;

            if (content === clean) {
                const clickableParent = el.closest('a.btn, a.button, button, [class*="btn"]');
                if (clickableParent && scope.contains(clickableParent)) {
                    const btnContent = normalizeText(clickableParent.innerText || clickableParent.textContent || '');
                    if (btnContent.length <= clean.length + 10) {
                        return clickableParent;
                    }
                }
                return el;
            }

            if (content.indexOf(clean) !== -1) {
                if (content.length < bestLen) {
                    bestMatch = el;
                    bestLen = content.length;
                }
            } else if (snippet && content.indexOf(snippet) !== -1) {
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
                if (btnContent.length <= clean.length + 10) {
                    return clickableParent;
                }
            }
        }

        return bestMatch;
    }

    function findLeafByUrl(url, root, allowHeaderFooter) {
        if (!url || typeof url !== 'string') return null;
        const scope = root || document.body;

        function pickPreferredLink(selector) {
            try {
                const candidates = scope.querySelectorAll(selector);
                let fallbackMenuMatch = null;
                for (let i = 0; i < candidates.length; i++) {
                    const cand = candidates[i];
                    if (isIgnoredElement(cand, allowHeaderFooter)) continue;
                    // Evita sequestrar links gerenciados pelo menu nativo do WordPress quando houver outro link (ex: botão CTA)
                    if (cand.closest('ul.menu, #primary-menu, .nav-menu, .sub-menu')) {
                        if (!fallbackMenuMatch) fallbackMenuMatch = cand;
                        continue;
                    }
                    return cand;
                }
                return fallbackMenuMatch;
            } catch (e) {
                return null;
            }
        }

        try {
            if (url.indexOf('mailto:') === 0 || url.indexOf('tel:') === 0) {
                const direct = pickPreferredLink('a[href="' + CSS.escape(url) + '"], a[href*="' + url.replace(/^mailto:|^tel:/, '') + '"]');
                if (direct) return direct;
            }

            const parsed = new URL(url, window.location.origin);
            const path = parsed.pathname;
            const hash = parsed.hash;

            let el = pickPreferredLink('a[href="' + url + '"], a[href="' + path + '"]');
            if (el) return el;

            if (hash && hash.length > 1) {
                el = pickPreferredLink('a[href="' + hash + '"]');
                if (el) return el;
            }

            if (path && path.length > 2 && path !== '/') {
                el = pickPreferredLink('a[href*="' + path + '"]');
                if (el) return el;
            }
        } catch (e) {
            const el = pickPreferredLink('a[href*="' + url.replace(/"/g, '') + '"]');
            if (el) return el;
        }

        return null;
    }

    // Suporta URLs originais, miniaturas intermediárias (-768x768, -scaled), srcset, lazy-load e background-image
    function findLeafByImage(imgUrl, root, allowHeaderFooter) {
        if (!imgUrl || typeof imgUrl !== 'string') return null;
        const scope = root || document.body;
        const filename = imgUrl.split('/').pop().split('?')[0].split('#')[0];
        if (!filename || filename.length < 3) return null;

        const baseStem = filename
            .replace(/\.[a-zA-Z0-9]+$/, '')
            .replace(/-\d+x\d+$/, '')
            .replace(/-scaled$/, '');

        const selectors = [
            'img[src*="' + filename + '"]',
            'img[data-src*="' + filename + '"]',
            'img[data-lazy-src*="' + filename + '"]',
            'img[srcset*="' + filename + '"]'
        ];
        if (baseStem && baseStem.length >= 3) {
            selectors.push(
                'img[src*="' + baseStem + '"]',
                'img[data-src*="' + baseStem + '"]',
                'img[data-lazy-src*="' + baseStem + '"]',
                'img[srcset*="' + baseStem + '"]',
                '[style*="' + baseStem + '"]'
            );
        } else {
            selectors.push('[style*="' + filename + '"]');
        }

        for (let i = 0; i < selectors.length; i++) {
            try {
                const candidates = scope.querySelectorAll(selectors[i]);
                for (let j = 0; j < candidates.length; j++) {
                    if (!isIgnoredElement(candidates[j], allowHeaderFooter)) {
                        return candidates[j];
                    }
                }
            } catch (e) {}
        }

        return null;
    }

    function findLeafByName(name, root, allowHeaderFooter) {
        if (!name || typeof name !== 'string') return null;
        const scope = root || document.body;

        try {
            let el = scope.querySelector('[data-acf-field="' + name + '"]');
            if (el && !isIgnoredElement(el, allowHeaderFooter)) return el;

            const safeName = name.replace(/[^a-zA-Z0-9_\-]/g, '');
            if (safeName) {
                el = scope.querySelector('#' + safeName + ', .' + safeName);
                if (el && !isIgnoredElement(el, allowHeaderFooter)) return el;

                const hyphenName = safeName.replace(/_/g, '-');
                el = scope.querySelector('#' + hyphenName + ', .' + hyphenName);
                if (el && !isIgnoredElement(el, allowHeaderFooter)) return el;

                const cleanBase = safeName.replace(/(_text|_link|_url|_desc|_title|_val|_label|_img|_image|_badge)$/, '');
                if (cleanBase && cleanBase !== safeName) {
                    const hyphenBase = cleanBase.replace(/_/g, '-');
                    el = scope.querySelector('[data-acf-field*="' + cleanBase + '"], .' + cleanBase + ', .' + hyphenBase);
                    if (el && !isIgnoredElement(el, allowHeaderFooter)) return el;
                }
            }
        } catch (e) {}

        const lower = name.toLowerCase();
        if (root) {
            if (lower.indexOf('image') !== -1 || lower.indexOf('foto') !== -1 || lower.indexOf('avatar') !== -1 || lower.indexOf('thumb') !== -1 || lower.indexOf('banner') !== -1) {
                const imgs = scope.querySelectorAll('img');
                if (imgs.length === 1 && !isIgnoredElement(imgs[0], allowHeaderFooter)) {
                    return imgs[0];
                }
            }
        }

        return null;
    }

    // =========================================================================
    // DESCOBERTA UNIVERSAL DE SEÇÕES POR GRUPO (CHAVE, TÍTULO E VALORES REAIS)
    // =========================================================================

    function getSectionForGroup(groupKey) {
        if (!groupKey) return null;
        if (groupSectionCache[groupKey] && document.body.contains(groupSectionCache[groupKey])) {
            return groupSectionCache[groupKey];
        }

        const gMeta = getGroupMeta(groupKey);
        const groupTitle = gMeta ? (gMeta.title || '') : '';
        const isOptions = Boolean(gMeta && gMeta.isOptions);
        const hf = isHeaderFooterContext(groupKey, groupTitle, isOptions);

        if (hf.isHeader) {
            const h = document.querySelector('header, .site-header, #masthead, #header');
            if (h) { groupSectionCache[groupKey] = h; return h; }
        }
        if (hf.isFooter) {
            const f = document.querySelector('footer, .site-footer, #colophon, #footer');
            if (f) { groupSectionCache[groupKey] = f; return f; }
        }

        // 1. Botão explícito ou seção já anotada no DOM
        const editBtn = document.querySelector(
            'a[href*="' + groupKey + '"], ' +
            '[data-acf-drawer-open="' + groupKey + '"], ' +
            '[data-acf-group="' + groupKey + '"], ' +
            '[data-acf-target="' + groupKey + '"]'
        );
        if (editBtn) {
            if (isValidContentSection(editBtn)) {
                groupSectionCache[groupKey] = editBtn;
                return editBtn;
            }
            const sec = editBtn.closest('.editable-section, section, article, [data-section], main > div');
            if (isValidContentSection(sec)) {
                groupSectionCache[groupKey] = sec;
                return sec;
            }
        }

        // 2. Mapeamento por slug da chave e slug do Título do Grupo (funciona para grupos nomeados no painel ACF!)
        const candidatesSlugs = [];
        const cleanKey = groupKey
            .replace(/^group_/, '')
            .replace(/(_section|_page|_settings|_options)$/, '');
        if (!/^[0-9a-f]{10,}$/i.test(cleanKey)) {
            candidatesSlugs.push(cleanKey.replace(/_/g, '-'), cleanKey);
        }
        const titleSlug = slugify(groupTitle);
        if (titleSlug && titleSlug.length >= 2) {
            candidatesSlugs.push(titleSlug);
            const firstWord = titleSlug.split('-')[0];
            if (firstWord && firstWord.length >= 3) {
                candidatesSlugs.push(firstWord);
            }
        }

        for (let i = 0; i < candidatesSlugs.length; i++) {
            const s = candidatesSlugs[i];
            if (!s) continue;
            try {
                let el = document.querySelector('section#' + s + ', section.' + s + '-section, section.' + s + ', section[data-section="' + s + '"]');
                if (isValidContentSection(el)) { groupSectionCache[groupKey] = el; return el; }

                el = document.getElementById(s);
                if (isValidContentSection(el)) { groupSectionCache[groupKey] = el; return el; }

                el = document.querySelector('.' + s + '-section, [data-section="' + s + '"], [data-acf-section="' + s + '"], section[class*="' + s + '"]');
                if (isValidContentSection(el)) { groupSectionCache[groupKey] = el; return el; }
            } catch (e) {}
        }

        // 3. Sinônimos semânticos comuns
        const semanticCheck = (cleanKey + ' ' + titleSlug).toLowerCase();
        if (/\b(cta|contato|contact)\b/.test(semanticCheck)) {
            const el = document.querySelector('section#contato, section#contact, section#cta, .cta-section, .contact-section');
            if (isValidContentSection(el)) { groupSectionCache[groupKey] = el; return el; }
        }
        if (/\b(hero|banner|destaque)\b/.test(semanticCheck)) {
            const el = document.querySelector('section.hero-section, section.hero, section#hero, .hero-section, .about-hero-section, .blog-hero, .service-landing-hero');
            if (isValidContentSection(el)) { groupSectionCache[groupKey] = el; return el; }
        }
        if (/\b(about|sobre)\b/.test(semanticCheck)) {
            const el = document.querySelector('section#about, section#sobre, section.about-section, .about-section, .about-hero-section');
            if (isValidContentSection(el)) { groupSectionCache[groupKey] = el; return el; }
        }
        if (/\b(edu|formacao|education)\b/.test(semanticCheck)) {
            const el = document.querySelector('.education-section, section#education, section#formacao');
            if (isValidContentSection(el)) { groupSectionCache[groupKey] = el; return el; }
        }
        if (/\b(metric|metricas|stats)\b/.test(semanticCheck)) {
            const el = document.querySelector('.metrics-section, section#metrics, section#stats');
            if (isValidContentSection(el)) { groupSectionCache[groupKey] = el; return el; }
        }
        if (/\b(stack|skills)\b/.test(semanticCheck)) {
            const el = document.querySelector('section#stack, section#skills, .stack-section');
            if (isValidContentSection(el)) { groupSectionCache[groupKey] = el; return el; }
        }
        if (/\b(experience|experiencia)\b/.test(semanticCheck)) {
            const el = document.querySelector('section#experiencia, section#experience, .experience-section');
            if (isValidContentSection(el)) { groupSectionCache[groupKey] = el; return el; }
        }
        if (/\b(projects|projetos|portfolio)\b/.test(semanticCheck)) {
            const el = document.querySelector('section#projetos, section#projects, section#portfolio, .projects-section, .portfolio-section');
            if (isValidContentSection(el)) { groupSectionCache[groupKey] = el; return el; }
        }

        return null;
    }

    // =========================================================================
    // MOTOR DE AUTO-MAPEAMENTO UNIVERSAL (ZERO-CONFIG EM QUALQUER SITE WP + ACF)
    // =========================================================================

    function autoMapDomFields() {
        document.querySelectorAll('ul, ol, [class*="list"], [class*="grid"]').forEach(function (container) {
            if (!container._itemTemplate && container.children.length > 0) {
                container._itemTemplate = container.children[0].cloneNode(true);
                container._itemTemplate.classList.remove('is-active-field-focus');
            }
        });

        if (!window.acfLiveDrawerData || !window.acfLiveDrawerData.fields) return;
        const fields = window.acfLiveDrawerData.fields;
        const mainContentRoot = document.querySelector('main, .site-main, #primary, #content, article') || document.body;

        // Contabiliza quais seções receberam campos de cada grupo (para descobrir automaticamente seções de group_65a4f...!)
        const groupSectionVotes = {};

        for (const [name, data] of Object.entries(fields)) {
            if (!data || typeof data !== 'object') continue;

            const existingMapped = document.querySelector('[data-acf-field="' + name + '"]');
            const groupKey = data.group || '';
            const groupTitle = data.group_title || '';
            const isOptions = Boolean(data.is_options);
            const hf = isHeaderFooterContext(groupKey, groupTitle, isOptions);

            if (existingMapped) {
                const sec = findClosestSectionContainer(existingMapped, hf.allowGlobalChrome);
                if (sec && groupKey) {
                    if (!groupSectionVotes[groupKey]) groupSectionVotes[groupKey] = new Map();
                    groupSectionVotes[groupKey].set(sec, (groupSectionVotes[groupKey].get(sec) || 0) + 1);
                }
                continue;
            }

            const val = data.val || '';
            const url = data.url || '';
            const type = data.type || '';
            const subName = data.sub_name || name;

            const knownSection = getSectionForGroup(groupKey);

            // Se já conhecemos a seção do grupo, restringimos a busca a ela.
            // Se NÃO conhecemos (ex: site de terceiros com group_65a4f8c912b3e ou Flexible Content!),
            // buscamos com segurança em mainContentRoot (excluindo header/nav/footer, exceto para Options Pages!).
            let searchScope = knownSection;
            if (!searchScope) {
                if (hf.isHeader) {
                    searchScope = document.querySelector('header, .site-header, #masthead, #header');
                } else if (hf.isFooter) {
                    searchScope = document.querySelector('footer, .site-footer, #colophon, #footer');
                } else if (isOptions) {
                    searchScope = document.body;
                } else {
                    searchScope = mainContentRoot;
                }
            }
            if (!searchScope) continue;

            if (name.indexOf('section_id') !== -1 || name.indexOf('anchor') !== -1) {
                if (knownSection && !knownSection.hasAttribute('data-acf-field')) {
                    knownSection.setAttribute('data-acf-field', name);
                }
                continue;
            }

            let matchedEl = null;

            // 1. Contadores numéricos
            if (val && (type === 'number' || (!isNaN(val) && val.trim() !== ''))) {
                const numStr = val.toString().trim();
                try {
                    const sel = '[data-target="' + numStr + '"], [data-value="' + numStr + '"], [data-count="' + numStr + '"]';
                    const cand = searchScope.querySelector(sel);
                    if (cand && !isIgnoredElement(cand, hf.allowGlobalChrome)) matchedEl = cand;
                } catch (e) {}
            }

            // 2. Prioridade por nome/classe/ID explícito dentro da seção conhecida (evita falsos positivos por URL/texto em menus)
            if (!matchedEl && knownSection) {
                matchedEl = findLeafByName(name, knownSection, hf.allowGlobalChrome) || findLeafByName(subName, knownSection, hf.allowGlobalChrome);
            }

            // 3. Imagens e Arquivos
            if (!matchedEl && (type === 'image' || type === 'file' || (url && /\.(webp|png|jpe?g|svg|gif|avif)(\?|$)/i.test(url)))) {
                matchedEl = findLeafByImage(url || val, searchScope, hf.allowGlobalChrome);
            }

            // 4. Links e Botões (combina texto + URL quando ambos existem)
            if (!matchedEl && (type === 'link' || type === 'url')) {
                if (url) {
                    matchedEl = findLeafByUrl(url, searchScope, hf.allowGlobalChrome);
                }
                if (!matchedEl && val && val.trim().length >= 2) {
                    matchedEl = findLeafByText(val, searchScope, hf.allowGlobalChrome);
                }
            }

            // 5. Textos, Títulos, WYSIWYG e Subcampos
            if (!matchedEl && val && val.trim().length >= 2 && type !== 'true_false') {
                matchedEl = findLeafByText(val, searchScope, hf.allowGlobalChrome);
            }

            // 6. Fallback por URL
            if (!matchedEl && url) {
                matchedEl = findLeafByUrl(url, searchScope, hf.allowGlobalChrome);
            }

            if (matchedEl) {
                if (!matchedEl.hasAttribute('data-acf-field')) {
                    matchedEl.setAttribute('data-acf-field', name);
                } else if (matchedEl.getAttribute('data-acf-field') !== name && !matchedEl.hasAttribute('data-acf-resolved-field')) {
                    matchedEl.setAttribute('data-acf-resolved-field', name);
                }
                if (groupKey && !matchedEl.hasAttribute('data-acf-field-group')) {
                    matchedEl.setAttribute('data-acf-field-group', groupKey);
                }

                const ownerSec = findClosestSectionContainer(matchedEl, hf.allowGlobalChrome);
                if (ownerSec && groupKey) {
                    if (!groupSectionVotes[groupKey]) groupSectionVotes[groupKey] = new Map();
                    groupSectionVotes[groupKey].set(ownerSec, (groupSectionVotes[groupKey].get(ownerSec) || 0) + 1);
                    if (!ownerSec.hasAttribute('data-acf-group')) {
                        ownerSec.setAttribute('data-acf-group', groupKey);
                    }
                }
            }
        }

        // Registra no cache a seção vencedora descoberta pelos valores reais para grupos com chave hash (group_65a...)
        Object.keys(groupSectionVotes).forEach(function (gKey) {
            if (groupSectionCache[gKey]) return;
            let topSec = null;
            let topCount = 0;
            groupSectionVotes[gKey].forEach(function (count, sec) {
                if (count > topCount) {
                    topCount = count;
                    topSec = sec;
                }
            });
            if (topSec) {
                groupSectionCache[gKey] = topSec;
            }
        });
    }

    // =========================================================================
    // INJETOR UNIVERSAL DE BOTÕES DE EDIÇÃO NAS SEÇÕES DESCOBERTAS
    // =========================================================================

    function getFriendlyTitle(groupKey, fallbackLabel) {
        const g = getGroupMeta(groupKey);
        if (g && g.title) {
            const cleanT = g.title.replace(/^(?:Seção|Secção|Grupo|Configurações\s+do|Configurações\s+da)\s*:?\s*/i, '').trim();
            if (cleanT) return 'Editar ' + cleanT;
        }
        if (fallbackLabel && fallbackLabel !== 'Editar Seção' && fallbackLabel !== 'Editar') {
            return fallbackLabel;
        }
        if (groupKey && !/^group_[0-9a-f]{8,}$/i.test(groupKey)) {
            const clean = groupKey.replace(/^group_/, '').replace(/(_section|_settings|_page)$/, '').replace(/_/g, ' ');
            return 'Editar ' + clean.replace(/\b\w/g, function (l) { return l.toUpperCase(); });
        }
        return i18n.editSection || 'Editar Seção';
    }

    function normalizeAndInjectEditIcons() {
        const svgIconHtml = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
            '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>' +
            '<path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>' +
            '</svg>';

        // 1. Padroniza botões já existentes no tema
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

        // 2. Injeta automaticamente botões para grupos e seções descobertas em qualquer tema WordPress
        if (window.acfLiveDrawerData && Array.isArray(window.acfLiveDrawerData.groups)) {
            window.acfLiveDrawerData.groups.forEach(function (g) {
                const groupKey = g.key;
                if (!groupKey) return;

                const existingGroupBtn = document.querySelector(
                    'a.abc_tech-acf-edit-icon[href*="' + groupKey + '"], ' +
                    'a.acf-edit-icon[href*="' + groupKey + '"], ' +
                    '.abc_tech-acf-edit-icon[data-acf-drawer-open="' + groupKey + '"]'
                );
                if (existingGroupBtn) return;

                const hf = isHeaderFooterContext(groupKey, g.title || '', Boolean(g.isOptions));
                const sectionsToInject = [];
                const primarySec = getSectionForGroup(groupKey);
                if (primarySec) {
                    sectionsToInject.push(primarySec);
                }

                // Se um grupo único (ex: Flexible Content) controla múltiplas <section data-acf-group="...">, injeta em cada uma!
                document.querySelectorAll('[data-acf-group="' + groupKey + '"]').forEach(function (s) {
                    if (sectionsToInject.indexOf(s) === -1) {
                        sectionsToInject.push(s);
                    }
                });

                sectionsToInject.forEach(function (section) {
                    if (!section) return;
                    if (!hf.isHeader && !g.isOptions && section.closest('header, nav, .site-header, #masthead')) return;
                    if (!hf.isFooter && !g.isOptions && section.closest('footer, .site-footer, #colophon')) return;
                    if (section.tagName === 'A' || section.tagName === 'BUTTON' || section.classList.contains('btn') || section.classList.contains('header-cta')) return;
                    if (section.querySelector(':scope > .abc_tech-acf-edit-icon, :scope > .acf-edit-icon')) return;

                    section.classList.add('editable-section');

                    const finalTitle = getFriendlyTitle(groupKey, g.title ? ('Editar ' + g.title) : '');
                    const btn = document.createElement('a');
                    btn.href = g.url;
                    btn.className = 'abc_tech-acf-edit-icon acf-edit-icon';
                    btn.title = finalTitle;
                    btn.setAttribute('aria-label', finalTitle);
                    btn.setAttribute('data-acf-drawer-open', groupKey);

                    btn.innerHTML = '<span class="edit-icon-svg" aria-hidden="true">' + svgIconHtml + '</span>' +
                                    '<span class="edit-icon-label">' + finalTitle + '</span>';

                    section.appendChild(btn);
                });
            });
        }
    }

    autoMapDomFields();
    normalizeAndInjectEditIcons();

    // =========================================================================
    // MODO EDIÇÃO (ADMIN BAR + ALT+E)
    // =========================================================================

    const toast     = document.getElementById('abc-editor-toast');
    const toastDot  = document.getElementById('abc-editor-toast-dot');
    const toastText = document.getElementById('abc-editor-toast-text');
    let toastTimeout = null;

    let isEditorMode = true;
    try {
        const saved = localStorage.getItem(STORAGE_MODE_KEY);
        if (saved !== null) {
            isEditorMode = saved === 'true';
        }
    } catch (e) {}

    function updateEditorModeUI(showToast) {
        if (isEditorMode) {
            body.classList.remove('abc-editor-mode-disabled');
            document.querySelectorAll('.acf-drawer-bar-dot, .abc-admin-bar-mode-dot').forEach(function (dot) {
                dot.classList.remove('is-disabled');
            });
            document.querySelectorAll('.acf-drawer-bar-text, .abc-admin-bar-mode-text').forEach(function (txt) {
                txt.textContent = i18n.modeOnBar || 'Modo Edição: ON';
            });
        } else {
            body.classList.add('abc-editor-mode-disabled');
            document.querySelectorAll('.acf-drawer-bar-dot, .abc-admin-bar-mode-dot').forEach(function (dot) {
                dot.classList.add('is-disabled');
            });
            document.querySelectorAll('.acf-drawer-bar-text, .abc-admin-bar-mode-text').forEach(function (txt) {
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
        } catch (e) {}
        updateEditorModeUI(true);
    }

    updateEditorModeUI(false);

    document.addEventListener('click', function (e) {
        const toggleLink = e.target.closest('a[href="#toggle-editor-mode"]');
        if (toggleLink) {
            e.preventDefault();
            toggleEditorMode();
        }
    });

    window.addEventListener('keydown', function (e) {
        if (e.altKey && (e.key === 'e' || e.key === 'E')) {
            e.preventDefault();
            toggleEditorMode();
        }
    });

    // =========================================================================
    // BARRA REDIMENSIONÁVEL (SPLITTER)
    // =========================================================================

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
        } catch (err) {}

        function onPointerDown(e) {
            if (window.innerWidth <= 900) return;
            isDragging = true;
            startX = e.clientX;
            const drawerPx = drawerPanel ? drawerPanel.getBoundingClientRect().width : (window.innerWidth * 0.4);
            startWidthPercent = (drawerPx / window.innerWidth) * 100;

            body.classList.add('is-resizing-drawer');
            if (resizer.setPointerCapture && e.pointerId) {
                try { resizer.setPointerCapture(e.pointerId); } catch (err) {}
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
                try { resizer.releasePointerCapture(e.pointerId); } catch (err) {}
            }
            try {
                localStorage.setItem(STORAGE_WIDTH_KEY, currentWidthPercent.toFixed(1));
            } catch (err) {}
        }

        resizer.addEventListener('pointerdown', onPointerDown);
        window.addEventListener('pointermove', onPointerMove);
        window.addEventListener('pointerup', onPointerUp);
        window.addEventListener('pointercancel', onPointerUp);

        resizer.addEventListener('dblclick', function () {
            currentWidthPercent = 40;
            document.documentElement.style.setProperty('--abc-drawer-width', '40%');
            try { localStorage.setItem(STORAGE_WIDTH_KEY, '40'); } catch (err) {}
        });
    }

    // =========================================================================
    // ABERTURA E FECHAMENTO DO DRAWER (SUPORTA POSTS, CPTS, TERMOS E OPTIONS)
    // =========================================================================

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
        let resolvedContextKey = '';

        try {
            const parsedUrl = new URL(cleanUrl, window.location.origin);
            let postId = parsedUrl.searchParams.get('post') ||
                         parsedUrl.searchParams.get('post_id') ||
                         parsedUrl.searchParams.get('amp;post') ||
                         parsedUrl.searchParams.get('amp;post_id');
            let optPage = parsedUrl.searchParams.get('opt_page') || parsedUrl.searchParams.get('page');
            const groupKey = parsedUrl.searchParams.get('acf_focus') ||
                             parsedUrl.searchParams.get('amp;acf_focus') ||
                             parsedUrl.searchParams.get('group') ||
                             parsedUrl.searchParams.get('amp;group');

            if (groupKey) {
                activeGroupKey = groupKey;
                const gMeta = getGroupMeta(groupKey);
                if (gMeta) {
                    if (!postId && gMeta.postId) postId = String(gMeta.postId);
                    if (!optPage && gMeta.optPage) optPage = gMeta.optPage;
                }
            }

            if (!postId && parsedUrl.pathname.indexOf('admin.php') !== -1 && optPage) {
                postId = 'options';
            }
            if (!postId && window.acfLiveDrawerData && window.acfLiveDrawerData.postId) {
                postId = String(window.acfLiveDrawerData.postId);
            }

            if (postId) {
                resolvedContextKey = postId + '|' + (optPage || '');
                const adminPostBase = (window.acfLiveDrawerData && window.acfLiveDrawerData.adminPostUrl)
                    ? window.acfLiveDrawerData.adminPostUrl
                    : (window.location.origin + '/wp-admin/admin-post.php');
                const epUrl = new URL(adminPostBase, window.location.origin);
                epUrl.searchParams.set('action', 'acf_live_drawer_endpoint');
                epUrl.searchParams.set('post_id', postId);
                if (groupKey) epUrl.searchParams.set('group', groupKey);
                if (optPage && (postId === 'options' || postId === 'option' || isNaN(postId))) {
                    epUrl.searchParams.set('opt_page', optPage);
                }
                drawerUrl = epUrl.toString();
            }
        } catch (e) {}

        currentActiveGroupKey = activeGroupKey;

        if (!currentTargetSection && activeGroupKey) {
            currentTargetSection = getSectionForGroup(activeGroupKey);
        }

        if (drawerTitle) drawerTitle.textContent = label || i18n.editSection || 'Editar Seção';
        if (drawerExternal) drawerExternal.setAttribute('href', drawerUrl);

        document.documentElement.classList.add('is-drawer-split-active');
        body.classList.add('is-drawer-split');

        if (currentTargetSection) {
            setTimeout(function () {
                currentTargetSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }, 180);
        }

        // Troca instantânea de grupo/seção sem recarregar o iframe (0ms de rede) quando o mesmo contexto já está carregado!
        const currentIframeSrc = drawerIframe.getAttribute('src') || '';
        if (
            resolvedContextKey &&
            loadedIframeContextKey === resolvedContextKey &&
            currentIframeSrc &&
            currentIframeSrc !== 'about:blank' &&
            drawerIframe.contentWindow
        ) {
            if (!drawer.classList.contains('is-active')) {
                drawer.classList.add('is-active');
                drawer.setAttribute('aria-hidden', 'false');
            }
            if (drawerLoader) drawerLoader.classList.add('is-hidden');

            const targetToFocus = pendingFieldFocus;
            pendingFieldFocus = null;
            drawerIframe.contentWindow.postMessage({
                type: 'abc_switch_group_in_drawer',
                groupKey: activeGroupKey || '',
                focus: targetToFocus ? {
                    fieldName: targetToFocus.fieldName,
                    fieldKey: targetToFocus.fieldKey,
                    repeater: targetToFocus.repeater || '',
                    row: targetToFocus.row !== undefined ? targetToFocus.row : ''
                } : null
            }, window.location.origin);
            return;
        }

        loadedIframeContextKey = resolvedContextKey || null;
        if (drawerLoader) drawerLoader.classList.remove('is-hidden');
        drawerIframe.src = drawerUrl;

        drawer.classList.add('is-active');
        drawer.setAttribute('aria-hidden', 'false');
    }

    function closeDrawer(force) {
        if (!drawer) drawer = document.getElementById('abc-acf-drawer');
        if (!drawerIframe) drawerIframe = document.getElementById('abc-drawer-iframe');

        if (!drawer || !drawerIframe) return;

        let discardedUnsaved = false;
        if (!force && hasUnsavedChanges) {
            const confirmLeave = window.confirm(i18n.unsavedChanges || 'Você tem alterações não salvas no formulário. Deseja realmente fechar o painel lateral?');
            if (!confirmLeave) return;
            discardedUnsaved = true;
        }
        hasUnsavedChanges = false;
        currentTargetSection = null;
        currentActiveGroupKey = null;

        document.documentElement.classList.remove('is-drawer-split-active');
        body.classList.remove('is-drawer-split');
        document.querySelectorAll('.is-active-field-focus').forEach(function (el) {
            el.classList.remove('is-active-field-focus');
        });

        drawer.classList.remove('is-active');
        drawer.setAttribute('aria-hidden', 'true');

        // Se o usuário descartou alterações não salvas, limpa o iframe para recarregar os dados originais na próxima abertura;
        // caso contrário, mantém em memória para reabertura instantânea!
        if (discardedUnsaved) {
            loadedIframeContextKey = null;
            setTimeout(function () {
                if (!drawer.classList.contains('is-active')) {
                    drawerIframe.src = 'about:blank';
                }
            }, 360);
        }
    }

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
            hasUnsavedChanges = false;
            const drawerUrl = drawerIframe ? drawerIframe.getAttribute('src') : '';
            if (drawerUrl) {
                try {
                    sessionStorage.setItem('acf_live_drawer_restore', JSON.stringify({
                        url: drawerUrl,
                        title: drawerTitle ? drawerTitle.textContent : '',
                        scrollX: window.scrollX,
                        scrollY: window.scrollY
                    }));
                } catch (e) {}
            }
            window.location.reload();
        });
    }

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
    } catch (e) {}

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

                    clearTimeout(saveTimeout);
                    saveTimeout = setTimeout(function () {
                        if (drawerSaveBtn && drawerSaveBtn.classList.contains('is-saving')) {
                            drawerSaveBtn.classList.remove('is-saving');
                            drawerSaveBtn.classList.add('is-error');
                            const s = drawerSaveBtn.querySelector('span');
                            if (s) s.textContent = i18n.saveError || 'Erro ao Salvar';
                            setTimeout(function () {
                                drawerSaveBtn.classList.remove('is-error');
                                if (s) s.textContent = i18n.save || 'Salvar';
                            }, 3500);
                        }
                    }, 15000);
                }
            } catch (err) {}
        });
    }

    // =========================================================================
    // MENSAGERIA IFRAME <-> JANELA PAI (LIVE PREVIEW UNIVERSAL & FOCO)
    // =========================================================================

    function findTarget(fieldName, mapKey, overrideValue, fieldTypeHint) {
        const lookupKey = mapKey || fieldName;
        if (!lookupKey && !fieldName) return null;

        const fieldsDict = (window.acfLiveDrawerData && window.acfLiveDrawerData.fields) ? window.acfLiveDrawerData.fields : {};
        const fieldData = fieldsDict[lookupKey] || fieldsDict[fieldName] || null;

        let val = fieldData ? (fieldData.val || '') : '';
        if (!val && overrideValue && typeof overrideValue === 'string') {
            val = overrideValue;
        }

        let url = fieldData ? (fieldData.url || '') : '';
        if (!url && overrideValue && typeof overrideValue === 'string' && (overrideValue.indexOf('/') !== -1 || overrideValue.indexOf('#') !== -1)) {
            url = overrideValue;
        }

        const type = (fieldData && fieldData.type) ? fieldData.type : (fieldTypeHint || '');
        const groupKey = (fieldData && fieldData.group) ? fieldData.group : (currentActiveGroupKey || '');
        const groupTitle = (fieldData && fieldData.group_title) ? fieldData.group_title : '';
        const isOptions = Boolean(fieldData && fieldData.is_options);
        const hf = isHeaderFooterContext(groupKey, groupTitle, isOptions);

        // 0. Prioridade máxima: elemento já mapeado com data-acf-field ou data-acf-resolved-field exato (mapKey ou fieldName)
        let directEl = null;
        if (lookupKey) {
            directEl = (currentTargetSection && currentTargetSection.querySelector('[data-acf-field="' + lookupKey + '"], [data-acf-resolved-field="' + lookupKey + '"]')) ||
                       document.querySelector('[data-acf-field="' + lookupKey + '"], [data-acf-resolved-field="' + lookupKey + '"]');
        }
        if (!directEl && fieldName && fieldName !== lookupKey) {
            directEl = (currentTargetSection && currentTargetSection.querySelector('[data-acf-field="' + fieldName + '"], [data-acf-resolved-field="' + fieldName + '"]')) ||
                       document.querySelector('[data-acf-field="' + fieldName + '"], [data-acf-resolved-field="' + fieldName + '"]');
        }
        if (directEl && !isIgnoredElement(directEl, hf.allowGlobalChrome)) {
            return directEl;
        }

        let scopedSection = currentTargetSection;
        if (!scopedSection && groupKey) {
            scopedSection = getSectionForGroup(groupKey);
        }

        const searchRoot = scopedSection || (hf.allowGlobalChrome ? document.body : (document.querySelector('main, .site-main, #primary, article') || document.body));

        let el = findLeafByName(lookupKey, searchRoot, hf.allowGlobalChrome) || findLeafByName(fieldName, searchRoot, hf.allowGlobalChrome);
        if (el) return el;

        if ((type === 'image' || type === 'file') && (url || val)) {
            el = findLeafByImage(url || val, searchRoot, hf.allowGlobalChrome);
            if (el) return el;
        }

        if (url && (type === 'link' || type === 'url')) {
            el = findLeafByUrl(url, searchRoot, hf.allowGlobalChrome);
            if (el) return el;
        }

        if (val && type !== 'true_false') {
            el = findLeafByText(val, searchRoot, hf.allowGlobalChrome);
            if (el) return el;
        }

        if (url) {
            el = findLeafByUrl(url, searchRoot, hf.allowGlobalChrome);
            if (el) return el;
        }

        return null;
    }

    function sanitizeHtml(html) {
        if (typeof html !== 'string') return '';
        try {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            doc.querySelectorAll('script, iframe, object, embed, applet, meta, link, style').forEach(function (el) { el.remove(); });
            doc.body.querySelectorAll('*').forEach(function (el) {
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

    function updateTextPreservingIcon(targetEl, textVal) {
        const icon = targetEl.querySelector('svg, i, .icon, [class*="icon"]');
        if (icon) {
            const textContainer = targetEl.querySelector('span:not([class*="icon"]):not(.badge)');
            if (textContainer) {
                textContainer.textContent = textVal;
                return;
            }
            const clonedIcon = icon.cloneNode(true);
            targetEl.innerHTML = '';
            targetEl.appendChild(clonedIcon);
            targetEl.appendChild(document.createTextNode(' ' + textVal));
            return;
        }
        targetEl.textContent = textVal;
    }

    function updateLiveElement(targetEl, payload) {
        if (!targetEl || !payload) return;

        const value = payload.value !== undefined ? payload.value : '';
        const fieldName = payload.fieldName || '';
        const fieldType = payload.fieldType || '';
        const isMultiLine = typeof value === 'string' && value.indexOf('\n') !== -1;

        // 1. Campos de Imagem (IMG, Picture ou Background-Image!)
        if (fieldType === 'image' || targetEl.tagName === 'IMG') {
            const newImgUrl = payload.fullImageUrl || payload.imageUrl || value;
            if (payload.isRemoved) {
                if (targetEl.tagName === 'IMG') {
                    targetEl.style.opacity = '0.25';
                }
                return;
            }
            if (typeof newImgUrl === 'string' && (newImgUrl.startsWith('http') || newImgUrl.startsWith('/') || newImgUrl.startsWith('data:'))) {
                if (targetEl.tagName === 'IMG') {
                    targetEl.style.opacity = '';
                    targetEl.removeAttribute('srcset');
                    targetEl.removeAttribute('data-srcset');
                    targetEl.removeAttribute('data-src');
                    targetEl.removeAttribute('data-lazy-src');
                    const pic = targetEl.closest('picture');
                    if (pic) {
                        pic.querySelectorAll('source').forEach(function (s) { s.removeAttribute('srcset'); });
                    }
                    targetEl.src = newImgUrl;
                    if (payload.imageAlt !== undefined) {
                        targetEl.alt = payload.imageAlt;
                    }
                } else {
                    const childImg = targetEl.querySelector('img');
                    if (childImg) {
                        childImg.removeAttribute('srcset');
                        childImg.src = newImgUrl;
                    } else {
                        targetEl.style.backgroundImage = 'url("' + newImgUrl.replace(/"/g, '') + '")';
                    }
                }
            }
            return;
        }

        // 2. Campo Link do ACF (atualiza texto + href + target simultaneamente)
        if (fieldType === 'link') {
            const anchor = targetEl.tagName === 'A' ? targetEl : targetEl.closest('a') || targetEl.querySelector('a');
            if (anchor) {
                if (payload.linkUrl) anchor.href = payload.linkUrl;
                if (payload.linkTarget) anchor.target = payload.linkTarget;
                if (payload.linkTitle) updateTextPreservingIcon(anchor, payload.linkTitle);
            } else if (payload.linkTitle) {
                updateTextPreservingIcon(targetEl, payload.linkTitle);
            }
            return;
        }

        // 3. Inputs e Textareas
        if (targetEl.tagName === 'INPUT' || targetEl.tagName === 'TEXTAREA') {
            targetEl.value = value;
            return;
        }

        // 4. Campo de URL pura em tag <a>
        if (targetEl.tagName === 'A' && (fieldType === 'url' || (fieldName && (fieldName.endsWith('_link') || fieldName.endsWith('_url'))))) {
            if (typeof value === 'string') targetEl.href = value;
            return;
        }

        // 5. Color Picker (HEX / RGB)
        if (fieldType === 'color_picker' || (typeof value === 'string' && (/^#([0-9a-f]{3}|[0-9a-f]{6})$/i.test(value.trim()) || /^rgb/i.test(value.trim())))) {
            const trimmedColor = value.trim();
            const chipIcon = targetEl.classList.contains('chip-icon') ? targetEl : targetEl.querySelector('.chip-icon');
            if (chipIcon) {
                chipIcon.style.color = trimmedColor;
                return;
            }
            if (targetEl.style.backgroundColor) {
                targetEl.style.backgroundColor = trimmedColor;
                return;
            }
            targetEl.style.color = trimmedColor;
            return;
        }

        // 6. WYSIWYG / Rich Text HTML (Sanitizado contra XSS)
        const isHtml = typeof value === 'string' && /<[a-z][\s\S]*>/i.test(value);
        if (fieldType === 'wysiwyg' || isHtml || targetEl.classList.contains('entry-content') || targetEl.classList.contains('about-bio')) {
            targetEl.innerHTML = isHtml ? sanitizeHtml(value) : sanitizeHtml('<p>' + value + '</p>');
            return;
        }

        // 7. Listas UL / OL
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
                        if (span) span.textContent = lineText;
                        else li.textContent = lineText;
                    }
                } else {
                    li = document.createElement('li');
                    li.textContent = lineText;
                }
                targetEl.appendChild(li);
            });
            return;
        }

        // 8. Containers de Chips / Tags / Grids simples
        const isGridOrListContainer = (
            targetEl._itemTemplate ||
            (targetEl.children.length > 0 && targetEl.querySelector('.item, .chip, .badge, .tag, [class*="pill"]')) ||
            (fieldName && (fieldName.endsWith('_items') || fieldName.endsWith('_chips') || fieldName.endsWith('_tags') || fieldName.endsWith('_topics') || fieldName.endsWith('_list')))
        );

        if (isGridOrListContainer && isMultiLine) {
            if (!targetEl._itemTemplate && targetEl.children.length > 0) {
                targetEl._itemTemplate = targetEl.children[0].cloneNode(true);
                targetEl._itemTemplate.classList.remove('is-active-field-focus');
            }
            const lines = value.split(/\r\n|\n|\r/).map(function (s) { return s.trim(); }).filter(Boolean);
            targetEl.innerHTML = '';
            lines.forEach(function (lineText) {
                let item;
                if (targetEl._itemTemplate) {
                    item = targetEl._itemTemplate.cloneNode(true);
                    const span = item.querySelector('span') || item;
                    span.textContent = lineText;
                } else {
                    item = document.createElement('span');
                    item.className = 'item';
                    item.textContent = lineText;
                }
                targetEl.appendChild(item);
            });
            return;
        }

        // 9. Elementos com ícone interno (botões com SVG, títulos com ícone)
        if (!isMultiLine) {
            updateTextPreservingIcon(targetEl, value);
            return;
        }

        // 10. Texto padrão
        targetEl.textContent = value;
    }

    window.addEventListener('message', function (event) {
        if (event.origin !== window.location.origin) return;
        if (!drawerIframe || event.source !== drawerIframe.contentWindow) return;
        if (!event.data || typeof event.data !== 'object') return;

        if (event.data.type === 'abc_acf_saved') {
            hasUnsavedChanges = false;
            clearTimeout(saveTimeout);
            if (drawerSaveBtn) {
                drawerSaveBtn.classList.remove('is-saving', 'is-error');
                drawerSaveBtn.classList.add('is-success');
                const span = drawerSaveBtn.querySelector('span');
                if (span) span.textContent = i18n.saved || 'Salvo!';
            }

            const drawerUrl = drawerIframe ? drawerIframe.getAttribute('src') : '';
            if (drawerUrl) {
                try {
                    sessionStorage.setItem('acf_live_drawer_restore', JSON.stringify({
                        url: drawerUrl,
                        title: drawerTitle ? drawerTitle.textContent : '',
                        scrollX: window.scrollX,
                        scrollY: window.scrollY
                    }));
                } catch (e) {}
            }

            setTimeout(function () {
                window.location.reload();
            }, 600);
        }

        if (event.data.type === 'abc_live_field_update') {
            hasUnsavedChanges = true;
            const targetEl = findTarget(event.data.fieldName, event.data.mapKey, event.data.value, event.data.fieldType);
            if (targetEl) {
                if (!targetEl.hasAttribute('data-acf-field')) {
                    targetEl.setAttribute('data-acf-field', event.data.mapKey || event.data.fieldName);
                }
                updateLiveElement(targetEl, event.data);
                if (!targetEl.classList.contains('is-active-field-focus')) {
                    document.querySelectorAll('.is-active-field-focus').forEach(function (el) {
                        el.classList.remove('is-active-field-focus');
                    });
                    targetEl.classList.add('is-active-field-focus');
                }
            }
        }

        if (event.data.type === 'abc_field_focus') {
            document.querySelectorAll('.is-active-field-focus').forEach(function (el) {
                el.classList.remove('is-active-field-focus');
            });

            const targetEl = findTarget(event.data.fieldName, event.data.mapKey, event.data.fieldValue, event.data.fieldType);
            if (targetEl) {
                targetEl.classList.add('is-active-field-focus');
                try {
                    targetEl.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center',
                        inline: 'nearest'
                    });
                } catch (e) {}
            }
        }

        if (event.data.type === 'abc_inspect_modifier') {
            if (event.data.active && isEditorMode) {
                body.classList.add('is-acf-alt-inspect');
            } else {
                body.classList.remove('is-acf-alt-inspect');
            }
        }
    });

    // Escape fecha o drawer
    window.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && drawer && drawer.classList.contains('is-active')) {
            closeDrawer();
        }
    });

    // =========================================================================
    // CLIQUE DIRETO EM QUALQUER CAMPO MAPEADO NO FRONTEND (ALT + CLIQUE)
    // E INTERCEPTAÇÃO DE BOTÕES DE EDIÇÃO DE SEÇÃO
    // =========================================================================

    function resolveFieldMeta(mappedEl, fieldsDict) {
        if (!mappedEl || !fieldsDict) return null;
        const resolvedKey = mappedEl.getAttribute('data-acf-resolved-field');
        if (resolvedKey && fieldsDict[resolvedKey]) {
            return { key: resolvedKey, meta: fieldsDict[resolvedKey] };
        }
        const mapKey = mappedEl.getAttribute('data-acf-field');
        if (mapKey && fieldsDict[mapKey]) {
            return { key: mapKey, meta: fieldsDict[mapKey] };
        }
        if (mapKey) {
            const cleanBase = mapKey.replace(/(_text|_link|_url|_desc|_title|_val|_label|_img|_image|_badge)$/, '');
            if (cleanBase && cleanBase.length >= 3) {
                const keys = Object.keys(fieldsDict);
                for (let i = 0; i < keys.length; i++) {
                    if (keys[i] === cleanBase || keys[i].indexOf(cleanBase + '_') === 0) {
                        return { key: keys[i], meta: fieldsDict[keys[i]] };
                    }
                }
            }
        }
        return null;
    }

    document.addEventListener('click', function (e) {
        // A. Alt + Clique (ou Ctrl/Cmd + Clique) diretamente em qualquer elemento [data-acf-field] na página abre e foca aquele campo!
        if (isEditorMode && (e.altKey || e.ctrlKey || e.metaKey) && e.button === 0) {
            const mappedEl = e.target.closest('[data-acf-field], [data-acf-resolved-field]');
            if (mappedEl && !mappedEl.closest('#abc-acf-drawer, #wpadminbar')) {
                // Sempre bloqueia o comportamento nativo do browser (ex: Alt+Clique no Chrome baixa o link como arquivo HTML)
                e.preventDefault();
                e.stopPropagation();

                const fieldsDict = (window.acfLiveDrawerData && window.acfLiveDrawerData.fields) ? window.acfLiveDrawerData.fields : {};
                const resolved = resolveFieldMeta(mappedEl, fieldsDict);
                const fMeta = resolved ? resolved.meta : null;
                const mapKey = resolved ? resolved.key : (mappedEl.getAttribute('data-acf-resolved-field') || mappedEl.getAttribute('data-acf-field'));

                if (fMeta && fMeta.group) {
                    const gMeta = getGroupMeta(fMeta.group);
                    const url = gMeta ? gMeta.url : (window.location.origin + '/wp-admin/admin-post.php?action=acf_live_drawer_endpoint&post_id=' + encodeURIComponent(fMeta.post_id || window.acfLiveDrawerData.postId) + '&group=' + encodeURIComponent(fMeta.group));
                    const label = getFriendlyTitle(fMeta.group, gMeta ? gMeta.title : '');
                    const sec = findClosestSectionContainer(mappedEl, Boolean(fMeta.is_options));

                    pendingFieldFocus = {
                        fieldName: fMeta.sub_name || mapKey,
                        fieldKey: fMeta.key || '',
                        repeater: fMeta.repeater || '',
                        row: fMeta.repeater_row !== undefined ? fMeta.repeater_row : ''
                    };

                    openDrawer(url, label, sec);
                    return;
                }
                return;
            }
        }

        // B. Clique nos botões de edição de seção ou links da Admin Bar
        const icon = e.target.closest('.abc_tech-acf-edit-icon, .acf-drawer-open-group, .acf-edit-icon, [data-acf-drawer-open]');
        if (!icon) return;

        if (e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) return;

        e.preventDefault();
        e.stopPropagation();

        const linkEl = icon.tagName === 'A' ? icon : (icon.querySelector('a') || icon);
        const rawUrl = linkEl.getAttribute('href') || linkEl.href || '';
        const url = rawUrl.replace(/&amp;/g, '&').replace(/&#038;/g, '&');
        const labelSpan = icon.querySelector('.edit-icon-label') || icon.querySelector('.acf-edit-icon-label');
        const label = labelSpan ? labelSpan.textContent.trim() : (linkEl.getAttribute('title') || icon.getAttribute('title') || icon.getAttribute('aria-label') || i18n.editSection || 'Editar Seção');
        let targetSection = icon.closest('.editable-section, section, article, header, footer, div[class*="section"]');

        const match = url.match(/[?&;](?:acf_focus|group)=([^&#;]+)/);
        const groupKey = match ? decodeURIComponent(match[1]) : (icon.getAttribute('data-acf-drawer-open') || '');
        const gMeta = getGroupMeta(groupKey);
        const hf = isHeaderFooterContext(groupKey, gMeta ? gMeta.title : '', Boolean(gMeta && gMeta.isOptions));

        if (targetSection && targetSection.closest('#wpadminbar')) {
            targetSection = null;
        }
        if (targetSection && !hf.isHeader && !(gMeta && gMeta.isOptions) && (targetSection.closest('header, nav, .site-header, #masthead') || targetSection.tagName === 'HEADER' || targetSection.tagName === 'NAV')) {
            targetSection = null;
        }
        if (targetSection && !hf.isFooter && !(gMeta && gMeta.isOptions) && (targetSection.closest('footer, .site-footer, #colophon') || targetSection.tagName === 'FOOTER')) {
            targetSection = null;
        }

        if (!targetSection && groupKey) {
            targetSection = getSectionForGroup(groupKey);
        }

        if (url) {
            openDrawer(url, label, targetSection);
        }
    }, true);

    // Feedback visual sutil ao segurar Alt ou Ctrl/Cmd no Modo Edição (funciona mesmo com foco no iframe e sem roubar foco do menu do Chrome)
    function isInspectModifierKey(e) {
        return e.key === 'Alt' || e.key === 'Control' || e.key === 'Meta';
    }
    window.addEventListener('keydown', function (e) {
        if (isInspectModifierKey(e) && isEditorMode) {
            body.classList.add('is-acf-alt-inspect');
        }
    });
    window.addEventListener('keyup', function (e) {
        if (isInspectModifierKey(e)) {
            if (e.key === 'Alt' && isEditorMode) {
                e.preventDefault();
            }
            body.classList.remove('is-acf-alt-inspect');
        }
    });
    window.addEventListener('blur', function () {
        body.classList.remove('is-acf-alt-inspect');
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAcfLiveDrawer);
} else {
    initAcfLiveDrawer();
}
