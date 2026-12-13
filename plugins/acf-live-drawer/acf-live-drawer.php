<?php
/**
 * Plugin Name:       ACF Live Drawer
 * Plugin URI:        https://allysonbelo.com/acf-live-drawer
 * Description:       Edição visual e ao vivo de campos ACF Free e ACF Pro no front-end em tela dividida (Split-Screen), com mapeamento automático Zero-Config, Biblioteca de Mídia nativa e salvamento instantâneo.
 * Version:           1.3.0
 * Author:            Allyson Belo Cavalcante
 * Author URI:        https://allysonbelo.com
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       acf-live-drawer
 * Domain Path:       /languages
 * Requires at least: 5.8
 * Requires PHP:      7.4
 */

if (!defined('ABSPATH')) {
    exit;
}

define('ACF_LIVE_DRAWER_VERSION', '1.3.0');
define('ACF_LIVE_DRAWER_FILE', __FILE__);
define('ACF_LIVE_DRAWER_PATH', plugin_dir_path(__FILE__));
define('ACF_LIVE_DRAWER_URL', plugin_dir_url(__FILE__));

/**
 * Inicialização condicional após carregamento dos plugins
 */
add_action('plugins_loaded', 'acf_live_drawer_init');
function acf_live_drawer_init()
{
    // Carrega traduções do plugin (suporte nativo a gettext i18n / l10n)
    load_plugin_textdomain('acf-live-drawer', false, dirname(plugin_basename(__FILE__)) . '/languages');

    require_once ACF_LIVE_DRAWER_PATH . 'includes/class-admin-menu.php';
    ACF_Live_Drawer_Admin_Menu::instance();

    // Verifica se o ACF está ativo
    if (!function_exists('acf') && !class_exists('ACF')) {
        add_action('admin_notices', 'acf_live_drawer_missing_acf_notice');
        return;
    }

    require_once ACF_LIVE_DRAWER_PATH . 'includes/class-field-mapper.php';
    require_once ACF_LIVE_DRAWER_PATH . 'includes/class-drawer-endpoint.php';
    require_once ACF_LIVE_DRAWER_PATH . 'includes/class-admin-bar.php';
    require_once ACF_LIVE_DRAWER_PATH . 'includes/class-acf-live-drawer.php';

    ACF_Live_Drawer::instance();
}

/**
 * Filtro inteligente para carregar o arquivo de tradução em inglês para qualquer variante (en_US, en_GB, etc.)
 */
add_filter('load_textdomain_mofile', 'acf_live_drawer_fallback_en_mofile', 10, 2);
function acf_live_drawer_fallback_en_mofile($mofile, $domain)
{
    if ($domain === 'acf-live-drawer') {
        $locale = function_exists('determine_locale') ? determine_locale() : get_locale();
        if (strpos($locale, 'en') === 0) {
            $en_file = ACF_LIVE_DRAWER_PATH . 'languages/acf-live-drawer-en_US.mo';
            if (file_exists($en_file)) {
                return $en_file;
            }
        }
    }
    return $mofile;
}

/**
 * Aviso no Admin se o ACF não estiver ativo
 */
function acf_live_drawer_missing_acf_notice()
{
    if (!current_user_can('activate_plugins')) {
        return;
    }
    ?>
    <div class="notice notice-error is-dismissible">
        <p>
            <strong><?php esc_html_e('ACF Live Drawer:', 'acf-live-drawer'); ?></strong> 
            <?php esc_html_e('Este plugin requer o Advanced Custom Fields ativo para funcionar.', 'acf-live-drawer'); ?>
        </p>
    </div>
    <?php
}

/**
 * Função Auxiliar Global para Inserção de Botão de Edição de Seção
 */
if (!function_exists('acf_live_drawer_button')) {
    function acf_live_drawer_button($acf_target, $post_id = null, $custom_label = null)
    {
        if (class_exists('ACF_Live_Drawer')) {
            ACF_Live_Drawer::render_edit_button($acf_target, $post_id, $custom_label);
        }
    }
}

/**
 * Helper para temas adicionarem o data-attribute explicitamente se desejado
 * Exemplo: <h2 <?php acf_field_attr('stack_title'); ?>>
 */
if (!function_exists('acf_field_attr')) {
    function acf_field_attr($field_name)
    {
        echo 'data-acf-field="' . esc_attr($field_name) . '"';
    }
}

/**
 * Alias de retrocompatibilidade para o tema abc-theme
 */
if (!function_exists('abc_tech_edit_section_icon')) {
    function abc_tech_edit_section_icon($acf_target, $post_id = null, $custom_label = null)
    {
        acf_live_drawer_button($acf_target, $post_id, $custom_label);
    }
}

/**
 * Alias de retrocompatibilidade para o tema rittal-landing (registrado após o carregamento do tema)
 */
add_action('after_setup_theme', 'acf_live_drawer_register_theme_aliases');
function acf_live_drawer_register_theme_aliases()
{
    if (!function_exists('rittal_edit_section_icon')) {
        function rittal_edit_section_icon($acf_target, $post_id = null, $custom_label = null)
        {
            acf_live_drawer_button($acf_target, $post_id, $custom_label);
        }
    }
}


