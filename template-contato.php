<?php

/**
 * Template Name: Página de Contato
 * Padrões aplicados: Late Escaping (Security), i18n (Tradução) e Integração ACF.
 */
get_header();

// 1. Textos da Coluna Esquerda
$contact_badge = get_field('contact_badge') ?: __('INICIAR PROTOCOLO SEGURO', 'abc-tech');
$contact_title = get_field('contact_title') ?: __('Vamos construir algo extraordinário?', 'abc-tech');
$contact_desc  = get_field('contact_description') ?: __('Pronto para arquitetar soluções digitais de alta performance? Envie suas especificações abaixo e aguarde uma resposta precisa em até 24 horas.', 'abc-tech');
$contact_cf7   = get_field('contact_cf7_shortcode') ?: '[contact-form-7 id="0f6f24c" title="Formulário de contato PT"]';

// 2. Título do Card da Direita
$card_title    = get_field('contact_card_title') ?: __('Data Links', 'abc-tech');

// 3. Email
$email_label   = get_field('contact_email_label') ?: __('CORREIO ELETRÔNICO', 'abc-tech');
$email_address = get_field('contact_email_address') ?: 'contato@allysonbelo.com';

// 4. WhatsApp / Telefone
$phone_label   = get_field('contact_phone_label') ?: __('COMUNICAÇÃO CRIPTOGRAFADA', 'abc-tech');
$phone_text    = get_field('contact_phone_text') ?: '+55 (XX) XXXXX-XXXX';
$phone_url     = get_field('contact_phone_url') ?: 'tel:+5500000000000';

// 5. LinkedIn
$linkedin_label = get_field('contact_linkedin_label') ?: __('REDE PROFISSIONAL', 'abc-tech');
$linkedin_text  = get_field('contact_linkedin_text') ?: 'linkedin.com/in/allysonbelo';
$linkedin_url   = get_field('contact_linkedin_url') ?: 'https://www.linkedin.com/in/allysoncavalcante/';

// 6. GitHub
$github_label   = get_field('contact_github_label') ?: __('REPOSITÓRIOS DE CÓDIGO', 'abc-tech');
$github_text    = get_field('contact_github_text') ?: 'github.com/allysonbelo';
$github_url     = get_field('contact_github_url') ?: 'https://github.com/allysonbelo';

// 7. Textos do Modal de Sucesso Técnico (Multilíngue)
$cur_lang = function_exists('pll_current_language') ? pll_current_language() : 'pt';

if ($cur_lang === 'en') {
    $default_modal_badge       = 'TRANSMISSION SUCCESSFULLY DELIVERED';
    $default_modal_title       = 'Inquiry Received Successfully!';
    $default_modal_desc        = 'Your specifications have been encrypted and received at my workstation terminal. I will review your requirements and follow up with a technical proposal within 24 business hours.';
    $default_modal_stat1_label = 'CONNECTION STATUS';
    $default_modal_stat1_val   = 'RECEIVED AT TERMINAL';
    $default_modal_stat2_label = 'RESPONSE SLA';
    $default_modal_stat2_val   = '≤ 24 BUSINESS HOURS';
    $default_modal_stat3_label = 'SECURITY PROTOCOL';
    $default_modal_btn         = 'Dismiss Protocol →';
} elseif ($cur_lang === 'es') {
    $default_modal_badge       = 'TRANSMISIÓN COMPLETADA CON ÉXITO';
    $default_modal_title       = '¡Solicitud Enviada con Éxito!';
    $default_modal_desc        = 'Tus datos han sido cifrados y entregados directamente a mi terminal de trabajo. Analizaré tus especificaciones y te responderé con una propuesta técnica en un plazo máximo de 24 horas hábiles.';
    $default_modal_stat1_label = 'ESTADO DE CONEXIÓN';
    $default_modal_stat1_val   = 'RECIBIDO EN TERMINAL';
    $default_modal_stat2_label = 'SLA DE RESPUESTA';
    $default_modal_stat2_val   = '≤ 24 HORAS HÁBILES';
    $default_modal_stat3_label = 'PROTOCOLO DE SEGURIDAD';
    $default_modal_btn         = 'Finalizar Protocolo →';
} else {
    $default_modal_badge       = 'TRANSMISSÃO CONCLUÍDA COM SUCESSO';
    $default_modal_title       = 'Solicitação Enviada com Sucesso!';
    $default_modal_desc        = 'Seus dados foram criptografados e entregues diretamente ao meu terminal de trabalho. Analisarei suas especificações e retornarei com uma proposta técnica em até 24 horas úteis.';
    $default_modal_stat1_label = 'STATUS DA CONEXÃO';
    $default_modal_stat1_val   = 'RECEBIDO NO TERMINAL';
    $default_modal_stat2_label = 'SLA DE RESPOSTA';
    $default_modal_stat2_val   = '≤ 24 HORAS ÚTEIS';
    $default_modal_stat3_label = 'PROTOCOLO DE SEGURANÇA';
    $default_modal_btn         = 'Concluir Protocolo →';
}

$modal_badge       = abc_tech_tr($default_modal_badge);
$modal_title       = abc_tech_tr($default_modal_title);
$modal_desc        = abc_tech_tr($default_modal_desc);
$modal_stat1_label = abc_tech_tr($default_modal_stat1_label);
$modal_stat1_val   = abc_tech_tr($default_modal_stat1_val);
$modal_stat2_label = abc_tech_tr($default_modal_stat2_label);
$modal_stat2_val   = abc_tech_tr($default_modal_stat2_val);
$modal_stat3_label = abc_tech_tr($default_modal_stat3_label);
$modal_btn         = abc_tech_tr($default_modal_btn);
?>


<div class="page-contact">

    <section class="contact-section editable-section">

        <?php
        // Ícone de Edição do Frontend focado neste grupo
        if (function_exists('abc_tech_edit_section_icon')) {
            abc_tech_edit_section_icon('group_contact_page');
        }
        ?>

        <div class="container contact-grid">

            <div class="contact-form-col reveal-element">
                <div class="contact-header">
                    <span class="label-technical secure-protocol" data-acf-field="contact_badge">
                        <?php echo esc_html($contact_badge); ?>
                    </span>
                    <h1 class="contact-title" data-acf-field="contact_title"><?php echo esc_html($contact_title); ?></h1>
                    <p class="contact-description" data-acf-field="contact_description">
                        <?php echo esc_html($contact_desc); ?>
                    </p>
                </div>

                <div class="cf7-terminal-wrapper" data-acf-field="contact_cf7_shortcode">
                    <?php
                    // Renderiza o Shortcode. Como processa HTML interno, não usamos esc_html aqui.
                    echo do_shortcode($contact_cf7);
                    ?>
                </div>
            </div>

            <div class="contact-info-col reveal-element" style="transition-delay: 0.2s;">
                <div class="data-links-card">
                    <div class="card-dots">
                        <span class="dot dot-red"></span>
                        <span class="dot dot-yellow"></span>
                        <span class="dot dot-green"></span>
                    </div>

                    <h2 class="card-title" data-acf-field="contact_card_title"><?php echo esc_html($card_title); ?></h2>

                    <div class="data-list">
                        <div class="data-item">
                            <div class="data-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                                    <polyline points="22,6 12,13 2,6"></polyline>
                                </svg>
                            </div>
                            <div class="data-text">
                                <span class="data-label" data-acf-field="contact_email_label"><?php echo esc_html($email_label); ?></span>
                                <a href="mailto:<?php echo esc_attr(antispambot($email_address)); ?>" class="data-value" data-acf-field="contact_email_address">
                                    <?php echo esc_html(antispambot($email_address)); ?>
                                </a>
                            </div>
                        </div>

                        <div class="data-item">
                            <div class="data-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path>
                                </svg>
                            </div>
                            <div class="data-text">
                                <span class="data-label" data-acf-field="contact_phone_label"><?php echo esc_html($phone_label); ?></span>
                                <a href="<?php echo esc_url($phone_url); ?>" target="_blank" rel="noopener noreferrer" class="data-value" data-acf-field="contact_phone_text">
                                    <?php echo esc_html($phone_text); ?>
                                </a>
                            </div>
                        </div>

                        <div class="data-item">
                            <div class="data-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect>
                                    <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path>
                                </svg>
                            </div>
                            <div class="data-text">
                                <span class="data-label" data-acf-field="contact_linkedin_label"><?php echo esc_html($linkedin_label); ?></span>
                                <a href="<?php echo esc_url($linkedin_url); ?>" target="_blank" rel="noopener noreferrer" class="data-value" data-acf-field="contact_linkedin_text"><?php echo esc_html($linkedin_text); ?></a>
                            </div>
                        </div>

                        <div class="data-item">
                            <div class="data-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <polyline points="16 18 22 12 16 6"></polyline>
                                    <polyline points="8 6 2 12 8 18"></polyline>
                                </svg>
                            </div>
                            <div class="data-text">
                                <span class="data-label" data-acf-field="contact_github_label"><?php echo esc_html($github_label); ?></span>
                                <a href="<?php echo esc_url($github_url); ?>" target="_blank" rel="noopener noreferrer" class="data-value" data-acf-field="contact_github_text"><?php echo esc_html($github_text); ?></a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </section>
</div>

<!-- MODAL DE CONFIRMAÇÃO DE PROTOCOLO (CYBERPUNK / TERMINAL) -->
<div id="cf7-success-modal" class="cf7-modal-overlay" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="cf7-modal-title">
    <div class="cf7-modal-backdrop"></div>
    <div class="cf7-modal-container">
        <div class="cf7-modal-card">
            <div class="cf7-modal-topbar">
                <div class="terminal-dots">
                    <span class="dot dot-red"></span>
                    <span class="dot dot-yellow"></span>
                    <span class="dot dot-green"></span>
                </div>
                <div class="cf7-modal-badge">
                    <span class="pulse-indicator"></span>
                    <code>STATUS: 200 OK // PROTOCOL_SUCCESS</code>
                </div>
                <button type="button" class="cf7-modal-close" aria-label="<?php esc_attr_e('Fechar modal', 'abc-tech'); ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>

            <div class="cf7-modal-content">
                <div class="cf7-modal-icon-wrap">
                    <div class="cf7-modal-icon-glow"></div>
                    <div class="cf7-modal-icon">
                        <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                            <polyline points="22 4 12 14.01 9 11.01"></polyline>
                        </svg>
                    </div>
                </div>

                <span class="label-technical secure-protocol">
                    <?php echo esc_html($modal_badge); ?>
                </span>
                <h2 id="cf7-modal-title" class="cf7-modal-title">
                    <?php echo esc_html($modal_title); ?>
                </h2>
                <p class="cf7-modal-desc">
                    <?php echo esc_html($modal_desc); ?>
                </p>

                <div class="cf7-modal-telemetry">
                    <div class="telemetry-item">
                        <span class="telemetry-label"><?php echo esc_html($modal_stat1_label); ?></span>
                        <span class="telemetry-value highlight-green"><?php echo esc_html($modal_stat1_val); ?></span>
                    </div>
                    <div class="telemetry-item">
                        <span class="telemetry-label"><?php echo esc_html($modal_stat2_label); ?></span>
                        <span class="telemetry-value highlight-amber"><?php echo esc_html($modal_stat2_val); ?></span>
                    </div>
                    <div class="telemetry-item">
                        <span class="telemetry-label"><?php echo esc_html($modal_stat3_label); ?></span>
                        <span class="telemetry-value highlight-cyan">TLS 1.3 / AES-256</span>
                    </div>
                </div>

                <div class="cf7-modal-actions">
                    <button type="button" class="btn btn-primary cf7-modal-btn-confirm">
                        <?php echo esc_html($modal_btn); ?>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<?php get_footer(); ?>