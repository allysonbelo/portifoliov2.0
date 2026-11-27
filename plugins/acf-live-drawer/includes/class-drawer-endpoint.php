<?php
/**
 * Módulo: Drawer Endpoint (Renderizador Dedicado e Isolado dos Formulários ACF)
 * 
 * Executa dentro do iframe lateral sem carregar o cabeçalho pesado do Gutenberg ou do WP Admin,
 * renderizando exclusivamente o grupo de campos ACF solicitado em layout nativo limpo e rápido.
 */

if (!defined('ABSPATH')) {
    exit;
}

class ACF_Live_Drawer_Endpoint
{
    private static $instance = null;

    public static function instance()
    {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct()
    {
        add_action('admin_post_acf_live_drawer_endpoint', array($this, 'render_endpoint'));
        add_action('admin_post_abc_acf_drawer', array($this, 'render_endpoint'));
    }

    public function render_endpoint()
    {
        $post_id   = isset($_REQUEST['post_id']) ? absint($_REQUEST['post_id']) : 0;
        $group_key = isset($_REQUEST['group']) ? sanitize_key($_REQUEST['group']) : '';

        // 1. Validação estrita de parâmetros e permissões
        if (!$post_id) {
            wp_die(esc_html__('ID de página inválido.', 'acf-live-drawer'), 400);
        }

        $post = get_post($post_id);
        if (!$post || !current_user_can('edit_post', $post_id)) {
            wp_die(esc_html__('Acesso não autorizado ou página não encontrada.', 'acf-live-drawer'), 403);
        }

        if ($post->post_status === 'trash') {
            wp_die(esc_html__('Não é possível editar uma página que está na lixeira.', 'acf-live-drawer'), 400);
        }

        // 2. Blindagem contra Clickjacking e Framing Indesejado
        if (!headers_sent()) {
            header('X-Frame-Options: SAMEORIGIN');
            header("Content-Security-Policy: frame-ancestors 'self'");
        }

        // 3. Processamento seguro de salvamento ACF via POST com Nonce Criptográfico
        if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
            check_admin_referer('acf_live_drawer_save_' . $post_id);

            if (function_exists('acf_save_post')) {
                acf_save_post($post_id);
            }

            $redirect_url = admin_url('admin-post.php?action=acf_live_drawer_endpoint&post_id=' . $post_id . ($group_key ? '&group=' . $group_key : '') . '&updated=true');
            wp_safe_redirect($redirect_url);
            exit;
        }

        // Desativa a barra do admin no iframe
        show_admin_bar(false);

        // Garante carregamento das classes e funções de tela do WP Admin
        if (!class_exists('WP_Screen')) {
            require_once ABSPATH . 'wp-admin/includes/class-wp-screen.php';
        }
        if (!function_exists('set_current_screen')) {
            require_once ABSPATH . 'wp-admin/includes/screen.php';
        }
        if (!class_exists('_WP_Editors')) {
            require_once ABSPATH . 'wp-includes/class-wp-editor.php';
        }

        // Inicializa ambiente de tela do WP Admin
        set_current_screen('page');
        $GLOBALS['post']        = get_post($post_id);
        $GLOBALS['hook_suffix'] = 'post.php';

        // Enfileira estilos nativos
        wp_enqueue_style('common');
        wp_enqueue_style('forms');
        wp_enqueue_style('edit');
        wp_enqueue_style('dashicons');
        wp_enqueue_style('buttons');
        wp_enqueue_style('acf-global');
        wp_enqueue_style('acf-input');

        // Enfileira scripts nativos
        wp_enqueue_script('jquery');
        wp_enqueue_script('postbox');
        wp_enqueue_script('acf');
        wp_enqueue_script('acf-input');
        wp_enqueue_media();

        // Garante suporte completo ao editor Rich Text nativo (TinyMCE / Quicktags)
        add_filter('user_can_richedit', '__return_true');
        add_filter('wp_default_editor', function() { return 'tinymce'; });
        wp_enqueue_editor();
        wp_enqueue_style('editor-buttons');

        if (function_exists('acf_enqueue_scripts')) {
            acf_enqueue_scripts();
        }
        if (function_exists('acf_enqueue_uploader')) {
            acf_enqueue_uploader();
        }

        // Dispara ações essenciais de enfileiramento de scripts do WP Admin e do ACF Pro (Repeaters, Flexible Content, Gallery, etc.)
        do_action('admin_enqueue_scripts', 'post.php');
        do_action('acf/input/admin_enqueue_scripts');
        do_action('acf/admin_enqueue_scripts');
        do_action('acf/enqueue_scripts');

        // Garantia explícita para ACF PRO (Repeaters, Layouts, etc.)
        if (wp_script_is('acf-pro-input', 'registered')) {
            wp_enqueue_script('acf-pro-input');
            wp_enqueue_style('acf-pro-input');
        }
        if (wp_script_is('acf-pro-ui-options-page', 'registered')) {
            wp_enqueue_script('acf-pro-ui-options-page');
        }

        $target = isset($_GET['group']) ? sanitize_key($_GET['group']) : '';
        $target_field = null;
        $field_group  = null;

        if ($target && function_exists('acf_get_field_group')) {
            $field_group = acf_get_field_group($target);
        }

        // Se o target não for um grupo direto, verifica se é um campo individual (pelo nome ou key)
        if (!$field_group && $target && function_exists('acf_get_field')) {
            $target_field = acf_get_field($target);
            if ($target_field) {
                $parent = !empty($target_field['parent']) ? $target_field['parent'] : null;
                while ($parent) {
                    $group_candidate = acf_get_field_group($parent);
                    if ($group_candidate) {
                        $field_group = $group_candidate;
                        break;
                    }
                    $parent_field = acf_get_field($parent);
                    $parent = $parent_field && !empty($parent_field['parent']) ? $parent_field['parent'] : null;
                }
            }
        }

        $fields      = $field_group && function_exists('acf_get_fields') ? acf_get_fields($field_group) : array();
        
        if ($target_field && $field_group) {
            $group_title = sprintf(__('Editar: %s (%s)', 'acf-live-drawer'), $target_field['label'], $field_group['title']);
        } elseif ($field_group) {
            $group_title = $field_group['title'];
        } else {
            $group_title = __('Todos os Campos ACF', 'acf-live-drawer');
        }

        $label_placement       = 'top';
        $instruction_placement = !empty($field_group['instruction_placement']) ? $field_group['instruction_placement'] : 'label';
        $is_saved    = isset($_GET['updated']) && $_GET['updated'] === 'true';
        ?>
        <!DOCTYPE html>
        <html class="wp-toolbar" <?php language_attributes(); ?>>
        <head>
            <meta charset="<?php bloginfo('charset'); ?>">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title><?php echo esc_html($group_title); ?></title>
            <?php
            do_action('admin_print_styles');
            wp_print_styles();
            do_action('admin_print_scripts');
            wp_print_head_scripts();
            do_action('admin_head');
            ?>
            <style>
                #wpadminbar { display: none !important; }
                html {
                    margin-top: 0 !important;
                    padding-top: 0 !important;
                    background: #f8fafc !important;
                }
                body {
                    margin: 0 !important;
                    padding: 16px !important;
                    background: #f8fafc !important;
                    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
                    color: #0f172a;
                }
                .acf-drawer-native-wrap {
                    max-width: 960px;
                    margin: 0 auto;
                }
                .postbox {
                    margin-bottom: 20px !important;
                    background: #ffffff !important;
                    border: 1px solid #e2e8f0 !important;
                    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05), 0 1px 2px rgba(0, 0, 0, 0.03) !important;
                    border-radius: 8px !important;
                    overflow: hidden !important;
                }
                .postbox-header {
                    border-bottom: 1px solid #e2e8f0 !important;
                    padding: 14px 18px !important;
                    background: #f8fafc !important;
                }
                .postbox-header h2 {
                    font-size: 14px !important;
                    font-weight: 700 !important;
                    margin: 0 !important;
                    color: #0f172a !important;
                    letter-spacing: -0.2px;
                }
                .postbox .inside {
                    padding: 14px 10px !important;
                    margin: 0 !important;
                }
                #acf-native-submit {
                    display: none;
                }

                /* Sistema de Grid e Colunas: gutters consistentes de 8px e sem linhas de tabela artificiais */
                .acf-field {
                    padding: 8px 8px !important;
                    border: none !important;
                    border-top: none !important;
                    border-left: none !important;
                    border-right: none !important;
                    border-bottom: none !important;
                    box-sizing: border-box !important;
                }
                .acf-field[data-width] {
                    border: none !important;
                    border-left: none !important;
                    border-right: none !important;
                    box-sizing: border-box !important;
                }
                .acf-field[data-width] + .acf-field[data-width] {
                    border-left: none !important;
                }
                .acf-fields > .acf-field {
                    border-top: none !important;
                }

                /* Força layout vertical limpo no drawer (Labels no topo, campos com 100% de largura) */
                .acf-fields.-left > .acf-field:before {
                    display: none !important;
                }
                .acf-fields.-left > .acf-field > .acf-label {
                    float: none !important;
                    width: 100% !important;
                    margin-bottom: 6px !important;
                    padding: 0 !important;
                }
                .acf-fields.-left > .acf-field > .acf-input {
                    float: none !important;
                    width: 100% !important;
                    padding: 0 !important;
                }
                .acf-label {
                    margin-bottom: 6px !important;
                    min-height: 18px !important;
                }
                .acf-label label {
                    font-weight: 600 !important;
                    color: #1e293b !important;
                    font-size: 13px !important;
                    display: block !important;
                    line-height: 1.3 !important;
                    white-space: nowrap !important;
                    overflow: hidden !important;
                    text-overflow: ellipsis !important;
                }
                .acf-label p.description {
                    color: #64748b !important;
                    font-size: 12px !important;
                    margin: 2px 0 0 !important;
                    white-space: normal !important;
                }

                /* Inputs e Selects com altura padronizada de 40px */
                .acf-input input[type="text"],
                .acf-input input[type="number"],
                .acf-input input[type="email"],
                .acf-input input[type="url"],
                .acf-input input[type="password"],
                .acf-input input[type="color"],
                .acf-input select {
                    height: 40px !important;
                    min-height: 40px !important;
                    border: 1px solid #cbd5e1 !important;
                    border-radius: 6px !important;
                    padding: 0 12px !important;
                    width: 100% !important;
                    box-sizing: border-box !important;
                    font-size: 13px !important;
                    line-height: 38px !important;
                    color: #0f172a !important;
                    background: #ffffff !important;
                    transition: border-color 0.15s ease, box-shadow 0.15s ease !important;
                }
                .acf-input select {
                    cursor: pointer !important;
                    background-image: url('data:image/svg+xml;charset=US-ASCII,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%22292.4%22%20height%3D%22292.4%22%3E%3Cpath%20fill%3D%22%2364748b%22%20d%3D%22M287%2069.4a17.6%2017.6%200%200%200-13-5.4H18.4c-5%200-9.3%201.8-12.9%205.4A17.6%2017.6%200%200%200%200%2082.2c0%205%201.8%209.3%205.4%2012.9l128%20127.9c3.6%203.6%207.8%205.4%2012.8%205.4s9.2-1.8%2012.8-5.4L287%2095c3.5-3.5%205.4-7.8%205.4-12.8%200-5-1.9-9.2-5.4-12.8z%22%2F%3E%3C%2Fsvg%3E') !important;
                    background-repeat: no-repeat !important;
                    background-position: right 10px center !important;
                    background-size: 9px auto !important;
                    padding-right: 28px !important;
                    appearance: none !important;
                    -webkit-appearance: none !important;
                }
                .acf-input textarea {
                    min-height: 80px !important;
                    border: 1px solid #cbd5e1 !important;
                    border-radius: 6px !important;
                    padding: 10px 12px !important;
                    width: 100% !important;
                    box-sizing: border-box !important;
                    font-size: 13px !important;
                    line-height: 1.5 !important;
                    color: #0f172a !important;
                    background: #ffffff !important;
                    resize: vertical !important;
                    transition: border-color 0.15s ease, box-shadow 0.15s ease !important;
                }
                .acf-input input:focus,
                .acf-input textarea:focus,
                .acf-input select:focus {
                    border-color: #6366f1 !important;
                    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.18) !important;
                    outline: none !important;
                }

                /* ACF Link Field Modernizado: Altura 40px idêntica aos inputs, largura 100%, flexbox */
                .acf-link {
                    width: 100% !important;
                }
                .acf-link.-value .link-wrap {
                    display: flex !important;
                    align-items: center !important;
                    width: 100% !important;
                    box-sizing: border-box !important;
                    height: 40px !important;
                    min-height: 40px !important;
                    padding: 0 10px !important;
                    border: 1px solid #cbd5e1 !important;
                    border-radius: 6px !important;
                    background: #ffffff !important;
                    overflow: hidden !important;
                    gap: 8px !important;
                    word-break: normal !important;
                    word-wrap: normal !important;
                    white-space: nowrap !important;
                    line-height: 1 !important;
                    transition: border-color 0.15s ease, box-shadow 0.15s ease !important;
                }
                .acf-link.-value .link-wrap:hover {
                    border-color: #94a3b8 !important;
                }
                .acf-link .link-title {
                    font-size: 13px !important;
                    font-weight: 600 !important;
                    color: #0f172a !important;
                    padding: 0 !important;
                    margin: 0 !important;
                    white-space: nowrap !important;
                    overflow: hidden !important;
                    text-overflow: ellipsis !important;
                    line-height: 1.2 !important;
                    flex-shrink: 0 !important;
                    max-width: 45% !important;
                }
                .acf-link .link-url {
                    font-size: 12px !important;
                    color: #6366f1 !important;
                    text-decoration: none !important;
                    padding: 0 !important;
                    margin: 0 !important;
                    white-space: nowrap !important;
                    overflow: hidden !important;
                    text-overflow: ellipsis !important;
                    line-height: 1.2 !important;
                    flex: 1 1 auto !important;
                    min-width: 0 !important;
                    word-break: normal !important;
                }
                .acf-link .link-url:hover {
                    text-decoration: underline !important;
                }
                .acf-link .link-wrap .acf-icon {
                    flex-shrink: 0 !important;
                    width: 22px !important;
                    height: 22px !important;
                    line-height: 22px !important;
                    text-align: center !important;
                    font-size: 11px !important;
                    color: #64748b !important;
                    margin: 0 !important;
                    float: none !important;
                    display: inline-flex !important;
                    align-items: center !important;
                    justify-content: center !important;
                    border-radius: 4px !important;
                    transition: color 0.15s ease, background-color 0.15s ease !important;
                }
                .acf-link .link-wrap .acf-icon:hover {
                    color: #0f172a !important;
                    background-color: #f1f5f9 !important;
                }
                .acf-link .button {
                    border: 1px solid #cbd5e1 !important;
                    border-radius: 6px !important;
                    padding: 0 14px !important;
                    height: 40px !important;
                    min-height: 40px !important;
                    line-height: 38px !important;
                    font-size: 13px !important;
                    font-weight: 600 !important;
                    background: #ffffff !important;
                    color: #1e293b !important;
                    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04) !important;
                    transition: all 0.15s ease !important;
                }
                .acf-link .button:hover {
                    background: #f8fafc !important;
                    border-color: #6366f1 !important;
                    color: #6366f1 !important;
                }

                /* Campos True/False: rótulo e chave seletora alinhados de forma elegante */
                .acf-field-true-false {
                    display: flex !important;
                    align-items: center !important;
                    justify-content: space-between !important;
                    flex-wrap: wrap !important;
                    gap: 12px !important;
                    padding: 10px 8px !important;
                }
                .acf-field-true-false > .acf-label {
                    margin-bottom: 0 !important;
                    flex: 1 1 auto !important;
                }
                .acf-field-true-false > .acf-input {
                    flex: 0 0 auto !important;
                    width: auto !important;
                }
                .acf-switch {
                    margin: 0 !important;
                }

                /* Abas do ACF modernas e limpas */
                .acf-tab-wrap {
                    margin: 0 0 14px 0 !important;
                    padding: 0 8px !important;
                    border-bottom: 1px solid #e2e8f0 !important;
                }
                .acf-tab-wrap .acf-tab-group {
                    border-bottom: none !important;
                    margin: 0 !important;
                    padding: 0 !important;
                    gap: 6px !important;
                    display: flex !important;
                    flex-wrap: wrap !important;
                }
                .acf-tab-wrap .acf-tab-group li {
                    margin: 0 !important;
                    float: none !important;
                }
                .acf-tab-wrap .acf-tab-group li a {
                    padding: 8px 14px !important;
                    font-size: 13px !important;
                    font-weight: 600 !important;
                    color: #64748b !important;
                    background: #f1f5f9 !important;
                    border: 1px solid #e2e8f0 !important;
                    border-radius: 6px 6px 0 0 !important;
                    transition: all 0.15s ease !important;
                    display: block !important;
                    text-decoration: none !important;
                }
                .acf-tab-wrap .acf-tab-group li a:hover {
                    color: #0f172a !important;
                    background: #e2e8f0 !important;
                }
                .acf-tab-wrap .acf-tab-group li.active a {
                    color: #6366f1 !important;
                    background: #ffffff !important;
                    border-color: #cbd5e1 !important;
                    border-bottom-color: #ffffff !important;
                    margin-bottom: -1px !important;
                }
                .wp-editor-wrap {
                    border: 1px solid #cbd5e1 !important;
                    border-radius: 6px !important;
                    overflow: hidden !important;
                }
                .wp-editor-wrap:focus-within {
                    border-color: #6366f1 !important;
                    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2) !important;
                }
                /* Layout Moderno de Repetidores em formato de Cartões Espaçosos */
                .acf-repeater {
                    margin-top: 6px !important;
                }
                .acf-repeater .acf-table {
                    border: 1px solid #e2e8f0 !important;
                    border-radius: 8px !important;
                    background: #ffffff !important;
                    overflow: hidden !important;
                    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04) !important;
                    width: 100% !important;
                    margin: 0 !important;
                }
                .acf-repeater .acf-table > tbody > tr.acf-row {
                    border-bottom: 1px solid #e2e8f0 !important;
                }
                .acf-repeater .acf-table > tbody > tr.acf-row:last-child {
                    border-bottom: none !important;
                }
                .acf-repeater .acf-row-handle.order {
                    background: #f8fafc !important;
                    color: #64748b !important;
                    font-weight: 700 !important;
                    font-size: 13px !important;
                    width: 32px !important;
                    min-width: 32px !important;
                    text-align: center !important;
                    vertical-align: top !important;
                    padding-top: 14px !important;
                    border-right: 1px solid #e2e8f0 !important;
                }
                .acf-repeater .acf-row-handle.remove {
                    background: #f8fafc !important;
                    border-left: 1px solid #e2e8f0 !important;
                    vertical-align: top !important;
                    padding-top: 12px !important;
                    width: 32px !important;
                    min-width: 32px !important;
                }
                .acf-repeater td.acf-fields {
                    padding: 8px 10px 14px !important;
                    background: #ffffff !important;
                }
                .acf-repeater td.acf-fields > .acf-field {
                    padding: 8px 6px !important;
                }
                .acf-repeater.-table {
                    overflow-x: auto !important;
                }
                .acf-repeater.-table .acf-table {
                    min-width: 500px !important;
                }
                /* Botão 'Adicionar Linha' do repetidor com design moderno */
                .acf-repeater .acf-actions {
                    margin-top: 12px !important;
                    text-align: right !important;
                }
                .acf-repeater .acf-actions .acf-button {
                    background: #6366f1 !important;
                    color: #ffffff !important;
                    border: none !important;
                    border-radius: 6px !important;
                    padding: 8px 18px !important;
                    font-size: 13px !important;
                    font-weight: 600 !important;
                    box-shadow: 0 1px 3px rgba(99, 102, 241, 0.25) !important;
                    cursor: pointer !important;
                    transition: background-color 0.15s ease, transform 0.15s ease !important;
                }
                .acf-repeater .acf-actions .acf-button:hover {
                    background: #4f46e5 !important;
                    transform: translateY(-1px) !important;
                }

                /* Tooltip moderno e confirmação de exclusão do ACF Pro (Repeater, Flexible Content, etc.) */
                .acf-tooltip {
                    z-index: 999999 !important;
                    background: #0f172a !important;
                    color: #f8fafc !important;
                    border-radius: 8px !important;
                    padding: 8px 12px !important;
                    font-size: 12px !important;
                    font-weight: 500 !important;
                    line-height: 1.4 !important;
                    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.35), 0 8px 10px -6px rgba(0, 0, 0, 0.25) !important;
                    border: 1px solid rgba(255, 255, 255, 0.08) !important;
                }
                .acf-tooltip:before {
                    border-color: transparent !important;
                }
                .acf-tooltip.left:before {
                    border-left-color: #0f172a !important;
                }
                .acf-tooltip.right:before {
                    border-right-color: #0f172a !important;
                }
                .acf-tooltip.top:before {
                    border-top-color: #0f172a !important;
                }
                .acf-tooltip.bottom:before {
                    border-bottom-color: #0f172a !important;
                }
                .acf-tooltip.-confirm {
                    z-index: 999999 !important;
                    padding: 8px 12px !important;
                    display: inline-flex !important;
                    align-items: center !important;
                    gap: 8px !important;
                    white-space: nowrap !important;
                    color: #f1f5f9 !important;
                }
                .acf-tooltip.-confirm a {
                    text-decoration: none !important;
                    font-weight: 600 !important;
                    padding: 4px 10px !important;
                    border-radius: 6px !important;
                    font-size: 11px !important;
                    transition: all 0.15s ease !important;
                    display: inline-block !important;
                    line-height: 1.2 !important;
                }
                .acf-tooltip.-confirm a[data-event="confirm"] {
                    background: #ef4444 !important;
                    color: #ffffff !important;
                    box-shadow: 0 1px 2px rgba(239, 68, 68, 0.3) !important;
                }
                .acf-tooltip.-confirm a[data-event="confirm"]:hover {
                    background: #dc2626 !important;
                    transform: translateY(-1px) !important;
                }
                .acf-tooltip.-confirm a[data-event="cancel"] {
                    background: #334155 !important;
                    color: #e2e8f0 !important;
                }
                .acf-tooltip.-confirm a[data-event="cancel"]:hover {
                    background: #475569 !important;
                    color: #ffffff !important;
                }
            </style>
            <?php wp_print_head_scripts(); ?>
        </head>
        <body class="wp-admin wp-core-ui js is-acf-live-drawer">
            <div class="acf-drawer-native-wrap">
                <div id="poststuff">
                    <div id="post-body" class="metabox-holder">
                        <div id="postbox-container-2" class="postbox-container">
                            <form id="post" method="post" action="<?php echo esc_url(admin_url('admin-post.php?action=acf_live_drawer_endpoint&post_id=' . $post_id . ($target ? '&group=' . $target : ''))); ?>">
                                <?php wp_nonce_field('acf_live_drawer_save_' . $post_id); ?>
                                <input type="hidden" name="post_ID" value="<?php echo esc_attr($post_id); ?>" />
                                <?php
                                if (!empty($fields)) {
                                    ?>
                                    <div class="postbox">
                                        <div class="postbox-header">
                                            <h2><?php echo esc_html($group_title); ?></h2>
                                        </div>
                                        <div class="inside acf-fields -<?php echo esc_attr($label_placement); ?> -<?php echo esc_attr($instruction_placement); ?>">
                                            <?php acf_render_fields($fields, $post_id, 'div', $label_placement); ?>
                                        </div>
                                    </div>
                                    <?php
                                } else {
                                    $all_groups = acf_get_field_groups(array('post_id' => $post_id));
                                    if (!empty($all_groups)) {
                                        foreach ($all_groups as $g) {
                                            $g_fields = acf_get_fields($g);
                                            if (!empty($g_fields)) {
                                                $g_label_placement = 'top';
                                                $g_instruction_placement = !empty($g['instruction_placement']) ? $g['instruction_placement'] : 'label';
                                                ?>
                                                <div class="postbox">
                                                    <div class="postbox-header">
                                                        <h2><?php echo esc_html($g['title']); ?></h2>
                                                    </div>
                                                    <div class="inside acf-fields -<?php echo esc_attr($g_label_placement); ?> -<?php echo esc_attr($g_instruction_placement); ?>">
                                                        <?php acf_render_fields($g_fields, $post_id, 'div', $g_label_placement); ?>
                                                    </div>
                                                </div>
                                                <?php
                                            }
                                        }
                                    } else {
                                        ?>
                                        <div class="postbox">
                                            <div class="inside">
                                                <p><?php esc_html_e('Nenhum campo ACF configurado para esta página.', 'acf-live-drawer'); ?></p>
                                            </div>
                                        </div>
                                        <?php
                                    }
                                }
                                ?>
                                <div id="acf-hidden-wp-editor" style="display:none;" aria-hidden="true">
                                    <?php wp_editor('', 'acf_content', array('tinymce' => true, 'quicktags' => true)); ?>
                                </div>
                                <input type="submit" id="acf-native-submit" value="<?php esc_attr_e('Salvar', 'acf-live-drawer'); ?>" />
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <?php
            if (class_exists('_WP_Editors')) {
                _WP_Editors::enqueue_scripts();
                _WP_Editors::editor_js();
                _WP_Editors::print_default_editor_scripts();
            }
            if (function_exists('acf_get_instance')) {
                $assets = acf_get_instance('ACF_Assets');
                if ($assets) {
                    if (method_exists($assets, 'print_uploader_scripts')) {
                        $assets->print_uploader_scripts();
                    }
                    if (method_exists($assets, 'print_footer_scripts')) {
                        $assets->print_footer_scripts();
                    }
                }
            } elseif (function_exists('acf') && method_exists(acf(), 'get_instance')) {
                $assets = acf()->get_instance('ACF_Assets');
                if ($assets) {
                    if (method_exists($assets, 'print_uploader_scripts')) {
                        $assets->print_uploader_scripts();
                    }
                    if (method_exists($assets, 'print_footer_scripts')) {
                        $assets->print_footer_scripts();
                    }
                }
            }
            do_action('admin_footer');
            do_action('admin_print_footer_scripts');
            wp_print_footer_scripts();
            ?>
            <script>
            // 0. Limpa preferências residuais de abas no localStorage para que o ACF sempre abra na 1ª aba
            try {
                if (typeof acf !== 'undefined' && typeof acf.setPreference === 'function') {
                    acf.setPreference('this.tabs', [0, 0, 0, 0, 0, 0, 0, 0]);
                }
                var rawAcf = localStorage.getItem('acf');
                if (rawAcf) {
                    var parsedAcf = JSON.parse(rawAcf);
                    var changedAcf = false;
                    Object.keys(parsedAcf).forEach(function(k) {
                        if (k.indexOf('tabs') !== -1) {
                            delete parsedAcf[k];
                            changedAcf = true;
                        }
                    });
                    if (changedAcf) {
                        localStorage.setItem('acf', JSON.stringify(parsedAcf));
                    }
                }
            } catch (e) {}

            jQuery(function($) {
                if (typeof acf !== 'undefined') {
                    acf.doAction('ready', $('body'));
                }

                // Notificação de salvamento para a janela pai (com restrição estrita de origin)
                <?php if ($is_saved): ?>
                if (window.parent && window.parent !== window) {
                    window.parent.postMessage({ type: 'abc_acf_saved', postId: <?php echo intval($post_id); ?> }, window.location.origin);
                }
                <?php endif; ?>

                // Transmissão de Live Preview em tempo real ao digitar (com restrição estrita de origin)
                function notifyLiveUpdate(el) {
                    if (!el) return;
                    var $field = $(el).closest('.acf-field');
                    if (!$field.length) return;
                    var fieldName = $field.data('name');
                    if (!fieldName) return;

                    var val = $(el).val();
                    if (typeof tinyMCE !== 'undefined' && el.id && tinyMCE.get(el.id)) {
                        val = tinyMCE.get(el.id).getContent();
                    }

                    if (window.parent && window.parent !== window) {
                        window.parent.postMessage({
                            type: 'abc_live_field_update',
                            fieldName: fieldName,
                            value: val
                        }, window.location.origin);
                    }
                }

                $(document).on('input keyup change', '.acf-field input, .acf-field textarea, .acf-field select', function() {
                    notifyLiveUpdate(this);
                });

                // Âncora e Destaque do Campo em Foco: notifica o frontend para rolar e envolver com moldura ::before e outline
                // Âncora e Destaque do Campo em Foco: notifica o frontend para rolar e envolver com moldura única
                function notifyFocus(el) {
                    if (!el) return;
                    var $target = $(el);
                    var $field = $target.closest('.acf-field');
                    if (!$field.length && $target.hasClass('acf-field')) {
                        $field = $target;
                    }
                    if (!$field.length) return;

                    var fieldName = $field.data('name');
                    if (!fieldName) {
                        var $input = $field.find('input, textarea, select').first();
                        if ($input.length) {
                            var inputName = $input.attr('name');
                            if (inputName) {
                                var match = inputName.match(/\[([^\]]+)\]$/);
                                if (match && match[1]) fieldName = match[1];
                            }
                        }
                    }
                    if (!fieldName) {
                        var $subField = $field.find('[data-name]').first();
                        if ($subField.length) {
                            fieldName = $subField.data('name');
                        }
                    }

                    if (!fieldName) return;

                    // Extrai valor atual para correspondência instantânea no frontend
                    var val = '';
                    if ($target.is('input, textarea, select')) {
                        val = $target.val();
                    } else {
                        var $valEl = $field.find('input:not([type="hidden"]), textarea, select').first();
                        if ($valEl.length) val = $valEl.val();
                    }
                    if (!val && ($field.hasClass('acf-field-link') || $field.data('type') === 'link')) {
                        var $linkA = $field.find('.link-title a');
                        if ($linkA.length) {
                            val = $linkA.attr('href') || $linkA.text();
                        } else {
                            val = $field.find('.link-title').text();
                        }
                    }

                    if (window.parent && window.parent !== window) {
                        window.parent.postMessage({
                            type: 'abc_field_focus',
                            fieldName: fieldName,
                            fieldKey: $field.data('key') || '',
                            fieldType: $field.data('type') || '',
                            fieldValue: val || ''
                        }, window.location.origin);
                    }
                }

                // 1. Escuta foco e clique em qualquer campo ACF (inputs, textareas, selects, links, imagens, labels, toggles)
                $(document).on('focusin click', '.acf-field input, .acf-field textarea, .acf-field select, .acf-field [contenteditable="true"]', function() {
                    notifyFocus(this);
                });

                $(document).on('click', '.acf-field', function(e) {
                    notifyFocus(e.target);
                });

                // 2. Âncora inteligente ao alternar abas do ACF
                $(document).on('click', '.acf-tab-button', function() {
                    setTimeout(function() {
                        var $activeFields = $('.acf-field:visible').filter(function() {
                            return !$(this).hasClass('acf-field-tab') && $(this).data('name');
                        });
                        var $firstField = $activeFields.first();
                        if ($firstField.length) {
                            notifyFocus($firstField[0]);
                        }
                    }, 140);
                });

                // 3. Âncora ao abrir/fechar sanfonas (accordions)
                $(document).on('click', '.acf-accordion-title, .acf-field-accordion', function() {
                    var $acc = $(this).closest('.acf-field-accordion');
                    setTimeout(function() {
                        var $nextFields = $acc.nextAll('.acf-field:visible').filter(function() {
                            return !$(this).hasClass('acf-field-accordion') && $(this).data('name');
                        });
                        if ($nextFields.length) {
                            notifyFocus($nextFields[0]);
                        }
                    }, 140);
                });

                // 4. Suporte Select2
                $(document).on('select2:open select2:select', 'select', function() {
                    notifyFocus(this);
                });

                // 5. Suporte TinyMCE (Wysiwyg)
                if (typeof tinyMCE !== 'undefined') {
                    tinyMCE.on('AddEditor', function(e) {
                        e.editor.on('input keyup change NodeChange', function() {
                            var content = this.getContent();
                            var $field = $(this.getElement()).closest('.acf-field');
                            if ($field.length && window.parent && window.parent !== window) {
                                window.parent.postMessage({
                                    type: 'abc_live_field_update',
                                    fieldName: $field.data('name'),
                                    value: content
                                }, '*');
                            }
                        });
                        e.editor.on('focus click', function() {
                            var $field = $(this.getElement()).closest('.acf-field');
                            if ($field.length) {
                                notifyFocus($field[0]);
                            }
                        });
                    });
                }
                // 6. Função mestre para rolar, abrir aba/accordion e focar qualquer campo ACF solicitado
                function focusFieldInDrawer(fieldName, fieldKey, repeater, row) {
                    if (!fieldName && !fieldKey) return;
                    var $targetEl = null;

                    // Se for campo de repetidor, localiza na linha exata
                    if (repeater) {
                        var $rep = $('.acf-field[data-name="' + repeater + '"]');
                        if ($rep.length && row !== undefined && row !== null && row !== '') {
                            var $rowEl = $rep.find('.acf-row').not('.acf-clone').eq(parseInt(row, 10));
                            if ($rowEl.length) {
                                var sel = '';
                                if (fieldName) sel += '.acf-field[data-name="' + fieldName + '"]';
                                if (fieldKey) sel += (sel ? ', ' : '') + '.acf-field[data-key="' + fieldKey + '"]';
                                $targetEl = $rowEl.find(sel).first();
                                if (!$targetEl.length) $targetEl = $rowEl;
                            }
                        }
                    }

                    if (!$targetEl || !$targetEl.length) {
                        var selector = '';
                        if (fieldName) selector += '.acf-field[data-name="' + fieldName + '"]';
                        if (fieldKey) selector += (selector ? ', ' : '') + '.acf-field[data-key="' + fieldKey + '"]';
                        $targetEl = $(selector).first();
                    }

                    if (!$targetEl || !$targetEl.length) return;

                    // A. Se estiver dentro de uma aba inativa, ativa a aba correspondente
                    var tabKey = $targetEl.data('after-tab') || $targetEl.attr('data-after-tab');
                    if (tabKey) {
                        $('.acf-tab-group a[data-key="' + tabKey + '"]').trigger('click');
                    } else {
                        var $prevTab = $targetEl.prevAll('.acf-field-tab').first();
                        if ($prevTab.length) {
                            var prevTabKey = $prevTab.data('key');
                            if (prevTabKey) {
                                $('.acf-tab-group a[data-key="' + prevTabKey + '"]').trigger('click');
                            }
                        }
                    }

                    // B. Se estiver dentro de um accordion fechado, abre o accordion
                    var $parentAcc = $targetEl.prevAll('.acf-field-accordion').first();
                    if ($parentAcc.length && !$parentAcc.hasClass('-open')) {
                        $parentAcc.find('.acf-accordion-title').trigger('click');
                    }

                    setTimeout(function() {
                        $targetEl[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                        var $input = $targetEl.find('input:not([type="hidden"]), textarea, select, [contenteditable="true"], .acf-switch, .acf-image-uploader, .button').first();
                        if ($input.length) {
                            $input.focus();
                        }
                    }, 180);
                }

                // Escuta mensagens vindas do frontend para focar campo clicado diretamente na página
                window.addEventListener('message', function(event) {
                    if (event.origin !== window.location.origin) return;
                    if (!event.data || typeof event.data !== 'object') return;

                    if (event.data.type === 'abc_focus_field_in_drawer') {
                        focusFieldInDrawer(event.data.fieldName, event.data.fieldKey, event.data.repeater, event.data.row);
                    }
                });

                // 7. Seleciona a PRIMEIRA ABA (Tab 1) apenas UMA VEZ na abertura inicial do drawer
                var initialTabSelected = false;
                function selectFirstTabOnOpen() {
                    if (initialTabSelected) return;

                    var selected = false;
                    // Método A: via instância do Model do ACF
                    $('.acf-tab-wrap').each(function() {
                        var g = $(this).data('acf');
                        if (g && g.tabs && g.tabs.length > 0) {
                            var firstTab = g.tabs[0];
                            if (typeof g.selectTab === 'function') {
                                g.selectTab(firstTab);
                                selected = true;
                            }
                        }
                    });

                    // Método B: clique nativo caso o model ainda não esteja pronto
                    if (!selected) {
                        $('.acf-tab-group').each(function() {
                            var $firstLink = $(this).find('li:first-child a');
                            if ($firstLink.length) {
                                var el = $firstLink[0];
                                if (el && typeof el.click === 'function') {
                                    el.click();
                                    selected = true;
                                }
                            }
                        });
                    }

                    if (selected) {
                        initialTabSelected = true;
                    }
                }

                // 8. Foca e destaca automaticamente o primeiro elemento da seção
                function selectFirstElement() {
                    selectFirstTabOnOpen();

                    // Encontra todos os campos editáveis visíveis
                    var $visible = $('.acf-field:visible').filter(function() {
                        var $f = $(this);
                        if ($f.hasClass('acf-field-tab') || $f.hasClass('acf-field-accordion') || $f.hasClass('acf-field-group')) {
                            return false;
                        }
                        return $f.find('input:not([type="hidden"]), textarea, select, [contenteditable="true"], .acf-switch, .acf-image-uploader, .button').length > 0;
                    });

                    if (!$visible.length) return;

                    var $target = null;

                    // Prioriza o primeiro campo de CONTEÚDO REAL
                    // Pula toggles de exibição de seção (show_about, show_hero, etc.) se houver campos de conteúdo
                    // Pula IDs de âncora técnicos (about_section_id, hero_section_id, etc.) se houver campos de conteúdo
                    $visible.each(function() {
                        var $f = $(this);
                        var name = ($f.data('name') || '').toLowerCase();
                        var type = ($f.data('type') || '').toLowerCase();

                        if (type === 'true_false' && (name.indexOf('show_') === 0 || name.indexOf('enable_') === 0 || name.indexOf('display_') === 0)) {
                            return true; // pula toggle
                        }

                        if (name.indexOf('section_id') !== -1 || name.indexOf('anchor') !== -1) {
                            return true; // pula âncora técnica
                        }

                        $target = $f;
                        return false; // achou o primeiro campo de conteúdo!
                    });

                    // Se só houver toggles ou IDs na seção, usa o primeiro campo visível
                    if (!$target || !$target.length) {
                        $target = $visible.first();
                    }

                    if ($target && $target.length) {
                        $target[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                        var $input = $target.find('input:not([type="hidden"]), textarea, select, [contenteditable="true"], .acf-switch, .button').first();
                        if ($input.length) {
                            $input.focus();
                        }
                    }
                }

                // Na inicialização: seleciona a primeira aba e foca no primeiro elemento apenas uma vez
                <?php if ($target_field): ?>
                setTimeout(function() {
                    focusFieldInDrawer('<?php echo esc_js($target_field['name']); ?>', '<?php echo esc_js($target_field['key']); ?>');
                }, 220);
                <?php else: ?>
                selectFirstTabOnOpen();
                setTimeout(function() {
                    selectFirstElement();
                }, 180);
                <?php endif; ?>
            });
            </script>
        </body>
        </html>
        <?php
        exit;
    }
}
