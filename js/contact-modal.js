/**
 * Contact Form 7 - Modal de Sucesso Técnico / Cyberpunk
 * 
 * Captura o evento nativo 'wpcf7mailsent' do Contact Form 7 e exibe
 * um modal imersivo de confirmação de protocolo transmitido.
 * 
 * @package ABC_Tech
 */

(function () {
    'use strict';

    function initContactModal() {
        const modal = document.getElementById('cf7-success-modal');
        if (!modal) return;

        const closeButtons = modal.querySelectorAll('.cf7-modal-close, .cf7-modal-btn-confirm');
        const backdrop = modal.querySelector('.cf7-modal-backdrop');

        function openModal() {
            modal.classList.add('is-active');
            modal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('cf7-modal-open');

            // Foco acessível no botão de fechar/confirmar
            const confirmBtn = modal.querySelector('.cf7-modal-btn-confirm');
            if (confirmBtn) {
                setTimeout(function () {
                    confirmBtn.focus();
                }, 150);
            }
        }

        function closeModal() {
            modal.classList.remove('is-active');
            modal.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('cf7-modal-open');
        }

        // 1. Escuta o evento oficial de envio bem-sucedido do CF7
        document.addEventListener('wpcf7mailsent', function (event) {
            openModal();
        }, false);

        // 2. Fechamento por botões
        closeButtons.forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                closeModal();
            });
        });

        // 3. Fechamento por clique fora (backdrop)
        if (backdrop) {
            backdrop.addEventListener('click', function (e) {
                e.preventDefault();
                closeModal();
            });
        }

        // 4. Fechamento por tecla Escape (Acessibilidade WCAG)
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modal.classList.contains('is-active')) {
                closeModal();
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initContactModal);
    } else {
        initContactModal();
    }
})();
