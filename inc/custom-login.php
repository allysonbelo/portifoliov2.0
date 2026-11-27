<?php
/**
 * Customização Visual e Identidade da Tela de Login (Terminal / Cyberpunk)
 * 
 * @package ABC_Tech
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 1. Enfileira estilos e fontes para a tela de login
 */
function abc_tech_custom_login_assets() {
    $version = wp_get_theme()->get('Version');

    // Fontes
    wp_enqueue_style('abc-tech-fonts', get_template_directory_uri() . '/css/fonts.css', array(), $version);

    // CSS Customizado da tela de login
    $css_path = get_template_directory() . '/css/login.css';
    $css_ver  = file_exists($css_path) ? filemtime($css_path) : $version;
    wp_enqueue_style('abc-tech-custom-login', get_template_directory_uri() . '/css/login.css', array(), $css_ver);
}
add_action('login_enqueue_scripts', 'abc_tech_custom_login_assets');

/**
 * 2. Altera a URL da Logo para a Home do Site em vez de wordpress.org
 */
function abc_tech_login_header_url() {
    return home_url('/');
}
add_filter('login_headerurl', 'abc_tech_login_header_url');

/**
 * 3. Altera o Título da Logo de "Powered by WordPress" para a identidade técnica
 */
function abc_tech_login_header_text() {
    return 'Allyson Belo // Terminal de Controle';
}
add_filter('login_headertext', 'abc_tech_login_header_text');

/**
 * 4. Injeta o Header de Terminal com dots estilizados acima do formulário
 */
function abc_tech_login_terminal_header($message) {
    $terminal_badge = '<div class="login-terminal-header">'
        . '<div class="terminal-dots">'
        . '<span class="dot dot-red"></span>'
        . '<span class="dot dot-yellow"></span>'
        . '<span class="dot dot-green"></span>'
        . '</div>'
        . '<div class="terminal-badge">'
        . '<span class="pulse-indicator"></span>'
        . '<code>&gt;_ RESTRICTED_TERMINAL // AUTH_REQ</code>'
        . '</div>'
        . '</div>';

    return $terminal_badge . $message;
}
add_filter('login_message', 'abc_tech_login_terminal_header');

/**
 * 5. Injeta o Rodapé Técnico de Sessão Criptografada
 */
function abc_tech_login_terminal_footer() {
    echo '<div class="login-terminal-footer">'
        . '<code>[ SYSTEM: ABC-TECH // ENCRYPTED SESSION TLS 1.3 ]</code>'
        . '</div>';
}
add_action('login_footer', 'abc_tech_login_terminal_footer');

/**
 * 6. Desativa o Seletor de Idioma na tela de login
 */
add_filter('login_display_language_dropdown', '__return_false');

