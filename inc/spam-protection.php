<?php
/**
 * Proteção Anti-Spam de Alta Performance para Contact Form 7.
 * 
 * Camadas:
 * 1. Honeypot Invisível (Zero JS, bloqueio no backend via wpcf7_spam)
 * 2. Time-Gate (Tempo mínimo de preenchimento para barrar bots ultra-rápidos)
 * 3. Assinaturas e Padrões Conhecidos de Spambots
 * 
 * @package ABC_Tech
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 1. Adiciona campos ocultos de verificação e timestamp ao formulário
 */
function abc_tech_cf7_add_hidden_fields($hidden_fields) {
    $ts = time();
    $token = hash_hmac('sha256', (string) $ts, wp_salt('nonce'));
    
    $hidden_fields['_abc_render_ts'] = (string) $ts;
    $hidden_fields['_abc_render_token'] = substr($token, 0, 16);
    
    return $hidden_fields;
}
add_filter('wpcf7_form_hidden_fields', 'abc_tech_cf7_add_hidden_fields');

/**
 * 2. Garante a injeção do Honeypot caso o formulário não tenha o shortcode explícito
 */
function abc_tech_cf7_inject_honeypot($content) {
    if (strpos($content, 'abc_cf7_hp_website') === false) {
        $hp = '<div class="abc-hp-wrapper" aria-hidden="true">'
            . '<label for="abc_cf7_hp_website">' . esc_html__('Deixe este campo em branco', 'abc-tech') . '</label>'
            . '<input type="text" name="abc_cf7_hp_website" id="abc_cf7_hp_website" value="" autocomplete="off" tabindex="-1" />'
            . '</div>';

        // Injeta antes do botão submit ou no final do formulário
        if (preg_match('/<button[^>]*wpcf7-submit/i', $content)) {
            $content = preg_replace('/(<button[^>]*wpcf7-submit)/i', $hp . '$1', $content, 1);
        } else {
            $content .= $hp;
        }
    }
    return $content;
}
add_filter('wpcf7_form_elements', 'abc_tech_cf7_inject_honeypot');

/**
 * 3. Validação Anti-Spam no hook wpcf7_spam
 * Se retornar true, o Contact Form 7 marca como SPAM e NÃO envia o e-mail.
 */
function abc_tech_cf7_spam_filter($spam, $submission = null) {
    if ($spam) {
        return $spam; // Já foi marcado como spam (ex: pelo Akismet)
    }

    // A. Verificação do Honeypot
    if (!empty($_POST['abc_cf7_hp_website'])) {
        return true;
    }

    // B. Verificação de Time-Gate (Velocidade de submissão)
    if (!empty($_POST['_abc_render_ts']) && !empty($_POST['_abc_render_token'])) {
        $ts = intval($_POST['_abc_render_ts']);
        $token = sanitize_text_field($_POST['_abc_render_token']);
        $expected_token = substr(hash_hmac('sha256', (string) $ts, wp_salt('nonce')), 0, 16);

        if (hash_equals($expected_token, $token)) {
            $elapsed = time() - $ts;
            // Menos de 3 segundos = robô automatizado
            if ($elapsed >= 0 && $elapsed < 3) {
                return true;
            }
        }
    }

    // C. Padrões de Spambots conhecidos (ex: assinaturas clássicas de scrapers WordPress)
    $message = isset($_POST['transmission-data']) ? (string) $_POST['transmission-data'] : '';
    if (!empty($message)) {
        $bot_signatures = array(
            'contato wordpress',
            'contact wordpress',
            'contacto wordpress',
            'wordpress contact form',
        );

        foreach ($bot_signatures as $sig) {
            if (stripos($message, $sig) !== false) {
                return true;
            }
        }
    }

    return false;
}
add_filter('wpcf7_spam', 'abc_tech_cf7_spam_filter', 10, 2);
