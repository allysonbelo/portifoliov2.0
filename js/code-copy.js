/**
 * Botão flutuante "Copiar Código" para blocos <pre> em artigos e projetos.
 * Vanilla JS leve, acessível e com suporte multilíngue.
 */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        var codeBlocks = document.querySelectorAll('.blog-single-content pre, .editorial-content pre');
        if (!codeBlocks.length) {
            return;
        }

        var lang = (document.documentElement.lang || 'pt').toLowerCase().slice(0, 2);
        var defaultLabels = {
            pt: { copy: 'Copiar', copied: 'Copiado!', aria: 'Copiar código para a área de transferência' },
            en: { copy: 'Copy',   copied: 'Copied!',  aria: 'Copy code to clipboard' },
            es: { copy: 'Copiar', copied: '¡Copiado!', aria: 'Copiar código al portapapeles' }
        };

        var labels = (window.abcCodeCopy && window.abcCodeCopy.copy)
            ? window.abcCodeCopy
            : (defaultLabels[lang] || defaultLabels.pt);

        var copyIcon = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>';
        var checkIcon = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>';

        function copyText(text) {
            if (navigator.clipboard && window.isSecureContext) {
                return navigator.clipboard.writeText(text);
            }
            return new Promise(function (resolve, reject) {
                var textarea = document.createElement('textarea');
                textarea.value = text;
                textarea.setAttribute('readonly', '');
                textarea.style.position = 'fixed';
                textarea.style.left = '-9999px';
                document.body.appendChild(textarea);
                textarea.select();
                try {
                    document.execCommand('copy');
                    document.body.removeChild(textarea);
                    resolve();
                } catch (err) {
                    document.body.removeChild(textarea);
                    reject(err);
                }
            });
        }

        codeBlocks.forEach(function (pre) {
            if (pre.parentElement && pre.parentElement.classList.contains('code-block-wrapper')) {
                return;
            }

            var wrapper = document.createElement('div');
            wrapper.className = 'code-block-wrapper';
            pre.parentNode.insertBefore(wrapper, pre);
            wrapper.appendChild(pre);

            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'code-copy-btn';
            btn.setAttribute('aria-label', labels.aria);
            btn.innerHTML = copyIcon + '<span>' + labels.copy + '</span>';
            wrapper.appendChild(btn);

            var resetTimer = null;

            btn.addEventListener('click', function () {
                var codeEl = pre.querySelector('code');
                var rawText = (codeEl ? codeEl.innerText : pre.innerText).replace(/\n$/, '');

                copyText(rawText).then(function () {
                    btn.classList.add('is-copied');
                    btn.innerHTML = checkIcon + '<span>' + labels.copied + '</span>';

                    if (resetTimer) {
                        clearTimeout(resetTimer);
                    }
                    resetTimer = setTimeout(function () {
                        btn.classList.remove('is-copied');
                        btn.innerHTML = copyIcon + '<span>' + labels.copy + '</span>';
                    }, 2200);
                });
            });
        });
    });
})();
