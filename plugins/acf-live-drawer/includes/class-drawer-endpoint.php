<?php
/**
 * Módulo: Drawer Endpoint (Renderizador Dedicado e Isolado dos Formulários ACF)
 *
 * Executa dentro do iframe lateral sem carregar o cabeçalho pesado do Gutenberg ou do WP Admin,
 * renderizando qualquer grupo de campos ACF Free ou ACF Pro (Posts, Pages, CPTs, Termos, Usuários e Options Pages)
 * com suporte completo a WP Media Modal (Imagens, Arquivos, Galerias), Link Modal, TinyMCE, Color Picker,
 * Date/Time Picker, Select2 AJAX, Repeater, Flexible Content e Clone.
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

    /**
     * Resolve e valida o identificador de contexto do ACF ($post_id):
     * - numérico: Post / Page / Custom Post Type (ex: 2073)
     * - 'options' / 'option' ou custom options post_id: ACF Pro Options Page
     * - 'term_123': Termo de Taxonomia
     * - 'user_123': Usuário
     */
    private function resolve_context($raw_post_id)
    {
        $raw_post_id = is_string($raw_post_id) ? trim(wp_unslash($raw_post_id)) : (string) $raw_post_id;
        $raw_post_id = preg_replace('/[^a-zA-Z0-9_\-]/', '', $raw_post_id);

        if ($raw_post_id === '' || $raw_post_id === '0') {
            return null;
        }

        // 1. Post / Page / CPT numérico
        if (ctype_digit($raw_post_id)) {
            $pid  = absint($raw_post_id);
            $post = get_post($pid);
            if (!$post || !current_user_can('edit_post', $pid)) {
                return false;
            }
            if ($post->post_status === 'trash') {
                return 'trash';
            }
            return array(
                'acf_id'      => $pid,
                'numeric_id'  => $pid,
                'screen_id'   => $post->post_type ?: 'page',
                'form_screen' => 'post',
                'location'    => array('post_id' => $pid),
            );
        }

        // 2. Termo de Taxonomia (term_123)
        if (strpos($raw_post_id, 'term_') === 0) {
            $term_id = absint(substr($raw_post_id, 5));
            $term    = $term_id ? get_term($term_id) : null;
            if (!$term || is_wp_error($term) || !current_user_can('edit_term', $term_id)) {
                return false;
            }
            return array(
                'acf_id'      => 'term_' . $term_id,
                'numeric_id'  => 0,
                'screen_id'   => 'edit-' . $term->taxonomy,
                'form_screen' => 'taxonomy',
                'location'    => array('taxonomy' => $term->taxonomy),
            );
        }

        // 3. Usuário (user_123)
        if (strpos($raw_post_id, 'user_') === 0) {
            $user_id = absint(substr($raw_post_id, 5));
            if (!$user_id || !get_userdata($user_id) || !current_user_can('edit_user', $user_id)) {
                return false;
            }
            return array(
                'acf_id'      => 'user_' . $user_id,
                'numeric_id'  => 0,
                'screen_id'   => 'user-edit',
                'form_screen' => 'user',
                'location'    => array('user_id' => $user_id, 'user_form' => 'edit'),
            );
        }

        // 4. ACF Options Page ('options', 'option' ou slug/post_id de Options Page registrada)
        $opt_cap   = 'edit_posts';
        $opt_slug  = isset($_REQUEST['opt_page']) ? sanitize_title(wp_unslash($_REQUEST['opt_page'])) : '';
        $opt_pages = function_exists('acf_get_options_pages') ? acf_get_options_pages() : array();

        if (!empty($opt_pages) && is_array($opt_pages)) {
            foreach ($opt_pages as $slug => $page_cfg) {
                $p_id = isset($page_cfg['post_id']) ? (string) $page_cfg['post_id'] : 'options';
                if ($opt_slug === $slug || $raw_post_id === $p_id || $raw_post_id === $slug) {
                    $opt_cap  = !empty($page_cfg['capability']) ? $page_cfg['capability'] : 'edit_posts';
                    if (!$opt_slug) {
                        $opt_slug = $slug;
                    }
                    $raw_post_id = $p_id;
                    break;
                }
            }
        } elseif ($raw_post_id !== 'options' && $raw_post_id !== 'option') {
            return false;
        }

        if ($raw_post_id === 'option') {
            $raw_post_id = 'options';
        }

        if (!current_user_can($opt_cap)) {
            return false;
        }

        $location = $opt_slug ? array('options_page' => $opt_slug) : array();

        return array(
            'acf_id'      => $raw_post_id,
            'numeric_id'  => 0,
            'screen_id'   => 'toplevel_page_' . ($opt_slug ?: 'acf-options'),
            'form_screen' => 'options',
            'opt_slug'    => $opt_slug,
            'location'    => $location,
        );
    }

    public function render_endpoint()
    {
        $raw_post_id = isset($_REQUEST['post_id']) ? $_REQUEST['post_id'] : '';
        $target      = isset($_REQUEST['group']) ? preg_replace('/[^a-zA-Z0-9_\-]/', '', wp_unslash($_REQUEST['group'])) : '';
        $opt_page    = isset($_REQUEST['opt_page']) ? sanitize_title(wp_unslash($_REQUEST['opt_page'])) : '';

        $ctx = $this->resolve_context($raw_post_id);
        if ($ctx === null) {
            wp_die(esc_html__('ID de contexto inválido.', 'acf-live-drawer'), 400);
        }
        if ($ctx === false) {
            wp_die(esc_html__('Acesso não autorizado ou recurso não encontrado.', 'acf-live-drawer'), 403);
        }
        if ($ctx === 'trash') {
            wp_die(esc_html__('Não é possível editar um item que está na lixeira.', 'acf-live-drawer'), 400);
        }

        $acf_post_id = $ctx['acf_id'];
        $numeric_id  = $ctx['numeric_id'];

        // Blindagem contra Clickjacking e Framing Indesejado
        if (!headers_sent()) {
            header('X-Frame-Options: SAMEORIGIN');
            header("Content-Security-Policy: frame-ancestors 'self'");
        }

        // Processamento seguro de salvamento ACF via POST com Nonce Criptográfico
        if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
            check_admin_referer('acf_live_drawer_save_' . $acf_post_id);

            if (function_exists('acf_save_post')) {
                acf_save_post($acf_post_id);
            }

            $query_args = array(
                'action'  => 'acf_live_drawer_endpoint',
                'post_id' => $acf_post_id,
                'updated' => 'true',
            );
            if ($target) {
                $query_args['group'] = $target;
            }
            if ($opt_page) {
                $query_args['opt_page'] = $opt_page;
            }

            wp_safe_redirect(add_query_arg($query_args, admin_url('admin-post.php')));
            exit;
        }

        // Desativa a barra do admin dentro do iframe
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

        // Inicializa ambiente de tela fiel ao tipo de conteúdo real (Page, Post, CPT, Options, Term)
        set_current_screen($ctx['screen_id']);
        if ($numeric_id) {
            $GLOBALS['post']    = get_post($numeric_id);
            $GLOBALS['post_ID'] = $numeric_id;
        }
        $GLOBALS['hook_suffix'] = 'post.php';

        // Força o uploader oficial da Biblioteca de Mídia do WordPress (wp.media) no ACF
        if (function_exists('acf_update_setting')) {
            acf_update_setting('uploader', 'wp');
        }

        // Estilos nativos do WP Admin necessários para campos, botões, modais de mídia, color picker e datepicker
        wp_enqueue_style('common');
        wp_enqueue_style('forms');
        wp_enqueue_style('edit');
        wp_enqueue_style('dashicons');
        wp_enqueue_style('buttons');
        wp_enqueue_style('wp-color-picker');
        wp_enqueue_style('editor-buttons');

        // Scripts nativos essenciais
        wp_enqueue_script('jquery');
        wp_enqueue_script('jquery-ui-core');
        wp_enqueue_script('jquery-ui-sortable');
        wp_enqueue_script('jquery-ui-resizable');
        wp_enqueue_script('jquery-ui-datepicker');
        wp_enqueue_script('wp-color-picker');
        wp_enqueue_script('postbox');
        wp_enqueue_script('wplink');
        wp_enqueue_style('wp-jquery-ui-dialog');
        wp_enqueue_script('jquery-ui-dialog');

        // Carrega o Media Modal completo do WordPress (com post_id vinculado quando aplicável)
        $media_args = $numeric_id ? array('post' => $numeric_id) : array();
        wp_enqueue_media($media_args);

        // Garante suporte completo ao editor Rich Text nativo (TinyMCE / Quicktags)
        add_filter('user_can_richedit', '__return_true');
        add_filter('wp_default_editor', function () {
            return 'tinymce';
        });
        wp_enqueue_editor();

        // Registra scripts, estilos, uploader e dados localizados do ACF / ACF Pro na ordem oficial do Core
        if (function_exists('acf_enqueue_scripts')) {
            acf_enqueue_scripts(array(
                'input'    => true,
                'uploader' => true,
            ));
        }
        if (function_exists('acf_enqueue_uploader')) {
            acf_enqueue_uploader();
        }

        // Garantia explícita para recursos adicionais do ACF PRO (Repeaters, Flexible Content, Gallery, Clone)
        if (wp_script_is('acf-pro-input', 'registered')) {
            wp_enqueue_script('acf-pro-input');
        }
        if (wp_style_is('acf-pro-input', 'registered')) {
            wp_enqueue_style('acf-pro-input');
        }

        // Dispara o ciclo oficial de enfileiramento do WP Admin (onde ACF_Assets::enqueue_scripts roda na prioridade 20)
        do_action('admin_enqueue_scripts', 'post.php');

        // Localiza grupos e campos alvo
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
                    $parent       = $parent_field && !empty($parent_field['parent']) ? $parent_field['parent'] : null;
                }
            }
        }

        $fields = ($field_group && function_exists('acf_get_fields')) ? acf_get_fields($field_group) : array();

        if ($target_field && $field_group) {
            $group_title = sprintf(__('Editar: %s (%s)', 'acf-live-drawer'), $target_field['label'], $field_group['title']);
        } elseif ($field_group) {
            $group_title = $field_group['title'];
        } else {
            $group_title = __('Todos os Campos ACF', 'acf-live-drawer');
        }

        $label_placement       = 'top';
        $instruction_placement = !empty($field_group['instruction_placement']) ? $field_group['instruction_placement'] : 'label';
        $is_saved              = isset($_GET['updated']) && $_GET['updated'] === 'true';

        $form_action_args = array(
            'action'  => 'acf_live_drawer_endpoint',
            'post_id' => $acf_post_id,
        );
        if ($target) {
            $form_action_args['group'] = $target;
        }
        if ($opt_page) {
            $form_action_args['opt_page'] = $opt_page;
        }
        $form_action_url = add_query_arg($form_action_args, admin_url('admin-post.php'));
        ?>
        <!DOCTYPE html>
        <html class="wp-toolbar" <?php language_attributes(); ?>>
        <head>
            <meta charset="<?php bloginfo('charset'); ?>">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title><?php echo esc_html($group_title); ?></title>
            <script type="text/javascript">
                var ajaxurl = <?php echo wp_json_encode(admin_url('admin-ajax.php', 'relative')); ?>;
                var pagenow = <?php echo wp_json_encode($ctx['screen_id']); ?>;
                var typenow = <?php echo wp_json_encode($numeric_id ? get_post_type($numeric_id) : ''); ?>;
            </script>
            <?php
            // Ordem exata do wp-admin/admin-header.php (sem duplicar scripts!)
            do_action('admin_print_styles');
            do_action('admin_print_scripts');
            do_action('admin_head');
            ?>
            <style>
                #wpadminbar { display: none !important; }
                html {
                    margin-top: 0 !important;
                    padding-top: 0 !important;
                    background: #f8fafc !important;
                }
                body.is-acf-live-drawer {
                    margin: 0 !important;
                    padding: 16px !important;
                    background: #f8fafc !important;
                    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
                    color: #0f172a;
                    min-width: 0 !important;
                }
                .acf-drawer-native-wrap {
                    max-width: 960px;
                    margin: 0 auto;
                }
                /* IMPORTANTE: overflow visible no postbox para não cortar ColorPicker, DatePicker, Select2 e popups do Flexible Content */
                .acf-drawer-native-wrap .postbox {
                    margin-bottom: 20px !important;
                    background: #ffffff !important;
                    border: 1px solid #e2e8f0 !important;
                    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05), 0 1px 2px rgba(0, 0, 0, 0.03) !important;
                    border-radius: 8px !important;
                    overflow: visible !important;
                }
                .acf-drawer-native-wrap .postbox-header {
                    border-bottom: 1px solid #e2e8f0 !important;
                    padding: 14px 18px !important;
                    background: #f8fafc !important;
                    border-radius: 8px 8px 0 0 !important;
                }
                .acf-drawer-native-wrap .postbox-header h2 {
                    font-size: 14px !important;
                    font-weight: 700 !important;
                    margin: 0 !important;
                    color: #0f172a !important;
                    letter-spacing: -0.2px;
                }
                .acf-drawer-native-wrap .postbox > .inside {
                    padding: 14px 10px !important;
                    margin: 0 !important;
                }
                #acf-native-submit {
                    display: none;
                }

                /* Sistema de Grid e Colunas (restrito ao form ACF para não afetar modais do WP Media / wpLink) */
                .acf-drawer-native-wrap .acf-field {
                    padding: 8px 8px !important;
                    border: none !important;
                    box-sizing: border-box !important;
                }
                .acf-drawer-native-wrap .acf-fields.-left > .acf-field:before {
                    display: none !important;
                }
                .acf-drawer-native-wrap .acf-fields.-left > .acf-field > .acf-label,
                .acf-drawer-native-wrap .acf-fields.-left > .acf-field > .acf-input {
                    float: none !important;
                    width: 100% !important;
                    padding: 0 !important;
                }
                .acf-drawer-native-wrap .acf-label {
                    margin-bottom: 6px !important;
                    min-height: 18px !important;
                }
                .acf-drawer-native-wrap .acf-label label {
                    font-weight: 600 !important;
                    color: #1e293b !important;
                    font-size: 13px !important;
                    display: block !important;
                    line-height: 1.35 !important;
                }
                .acf-drawer-native-wrap .acf-label p.description {
                    color: #64748b !important;
                    font-size: 12px !important;
                    margin: 2px 0 0 !important;
                    white-space: normal !important;
                }

                /* Inputs e Selects (excluindo inputs especiais como Color Picker, Select2 search e Media Modal) */
                .acf-drawer-native-wrap .acf-input input[type="text"]:not(.wp-color-picker):not(.select2-search__field),
                .acf-drawer-native-wrap .acf-input input[type="number"],
                .acf-drawer-native-wrap .acf-input input[type="email"],
                .acf-drawer-native-wrap .acf-input input[type="url"],
                .acf-drawer-native-wrap .acf-input input[type="password"],
                .acf-drawer-native-wrap .acf-input select:not([multiple]) {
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
                    background-color: #ffffff !important;
                    transition: border-color 0.15s ease, box-shadow 0.15s ease !important;
                }
                .acf-drawer-native-wrap .acf-input textarea {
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
                }
                .acf-drawer-native-wrap .acf-input input:focus,
                .acf-drawer-native-wrap .acf-input textarea:focus,
                .acf-drawer-native-wrap .acf-input select:focus {
                    border-color: #6366f1 !important;
                    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.18) !important;
                    outline: none !important;
                }

                /* Upload de Imagem, Arquivo e Galeria modernos e claros */
                .acf-drawer-native-wrap .acf-image-uploader .image-wrap {
                    border: 1px solid #e2e8f0 !important;
                    border-radius: 8px !important;
                    overflow: hidden !important;
                    background: #f1f5f9 !important;
                    padding: 4px !important;
                    box-sizing: border-box !important;
                }
                .acf-drawer-native-wrap .acf-image-uploader .image-wrap img {
                    border-radius: 6px !important;
                    display: block !important;
                    max-width: 100% !important;
                    height: auto !important;
                }
                .acf-drawer-native-wrap .acf-button.button,
                .acf-drawer-native-wrap .acf-image-uploader .button,
                .acf-drawer-native-wrap .acf-file-uploader .button,
                .acf-drawer-native-wrap .acf-gallery .acf-gallery-toolbar .acf-button {
                    border: 1px solid #cbd5e1 !important;
                    border-radius: 6px !important;
                    padding: 0 14px !important;
                    height: 36px !important;
                    min-height: 36px !important;
                    line-height: 34px !important;
                    font-size: 13px !important;
                    font-weight: 600 !important;
                    background: #ffffff !important;
                    color: #1e293b !important;
                    cursor: pointer !important;
                    display: inline-flex !important;
                    align-items: center !important;
                    justify-content: center !important;
                    text-decoration: none !important;
                    transition: all 0.15s ease !important;
                }
                .acf-drawer-native-wrap .acf-button.button:hover,
                .acf-drawer-native-wrap .acf-image-uploader .button:hover,
                .acf-drawer-native-wrap .acf-file-uploader .button:hover {
                    background: #eef2ff !important;
                    border-color: #6366f1 !important;
                    color: #4f46e5 !important;
                }

                /* Adaptação responsiva do Modal da Biblioteca de Mídia (wp.media) dentro do Drawer */
                .media-modal {
                    top: 8px !important;
                    left: 8px !important;
                    right: 8px !important;
                    bottom: 8px !important;
                    z-index: 999999 !important;
                    border-radius: 10px !important;
                    overflow: hidden !important;
                }
                .media-modal-backdrop {
                    z-index: 999998 !important;
                }
                @media (max-width: 782px) {
                    .media-frame-content .attachments-browser .media-toolbar-secondary {
                        max-width: 100% !important;
                    }
                    .media-sidebar {
                        width: 220px !important;
                    }
                }

                /* ACF Link Field */
                .acf-drawer-native-wrap .acf-link { width: 100% !important; }
                .acf-drawer-native-wrap .acf-link.-value .link-wrap {
                    display: flex !important;
                    align-items: center !important;
                    width: 100% !important;
                    box-sizing: border-box !important;
                    height: 40px !important;
                    padding: 0 10px !important;
                    border: 1px solid #cbd5e1 !important;
                    border-radius: 6px !important;
                    background: #ffffff !important;
                    gap: 8px !important;
                }
                .acf-drawer-native-wrap .acf-link .link-title {
                    font-size: 13px !important;
                    font-weight: 600 !important;
                    color: #0f172a !important;
                    white-space: nowrap !important;
                    overflow: hidden !important;
                    text-overflow: ellipsis !important;
                    max-width: 45% !important;
                }
                .acf-drawer-native-wrap .acf-link .link-url {
                    font-size: 12px !important;
                    color: #6366f1 !important;
                    white-space: nowrap !important;
                    overflow: hidden !important;
                    text-overflow: ellipsis !important;
                    flex: 1 1 auto !important;
                    min-width: 0 !important;
                }

                /* Campos True/False */
                .acf-drawer-native-wrap .acf-field-true-false {
                    display: flex !important;
                    align-items: center !important;
                    justify-content: space-between !important;
                    flex-wrap: wrap !important;
                    gap: 12px !important;
                }
                .acf-drawer-native-wrap .acf-field-true-false > .acf-label {
                    margin-bottom: 0 !important;
                    flex: 1 1 auto !important;
                }
                .acf-drawer-native-wrap .acf-field-true-false > .acf-input {
                    flex: 0 0 auto !important;
                    width: auto !important;
                }

                /* Abas do ACF */
                .acf-drawer-native-wrap .acf-tab-wrap {
                    margin: 0 0 14px 0 !important;
                    padding: 0 8px !important;
                    border-bottom: 1px solid #e2e8f0 !important;
                }
                .acf-drawer-native-wrap .acf-tab-wrap .acf-tab-group {
                    border-bottom: none !important;
                    margin: 0 !important;
                    padding: 0 !important;
                    gap: 6px !important;
                    display: flex !important;
                    flex-wrap: wrap !important;
                }
                .acf-drawer-native-wrap .acf-tab-wrap .acf-tab-group li {
                    margin: 0 !important;
                    float: none !important;
                }
                .acf-drawer-native-wrap .acf-tab-wrap .acf-tab-group li a {
                    padding: 8px 14px !important;
                    font-size: 13px !important;
                    font-weight: 600 !important;
                    color: #64748b !important;
                    background: #f1f5f9 !important;
                    border: 1px solid #e2e8f0 !important;
                    border-radius: 6px 6px 0 0 !important;
                    display: block !important;
                    text-decoration: none !important;
                }
                .acf-drawer-native-wrap .acf-tab-wrap .acf-tab-group li.active a {
                    color: #6366f1 !important;
                    background: #ffffff !important;
                    border-color: #cbd5e1 !important;
                    border-bottom-color: #ffffff !important;
                    margin-bottom: -1px !important;
                }

                /* Repeater & Flexible Content (ACF Pro) */
                .acf-drawer-native-wrap .acf-repeater .acf-actions .acf-button,
                .acf-drawer-native-wrap .acf-flexible-content .acf-actions .acf-button {
                    background: #6366f1 !important;
                    color: #ffffff !important;
                    border: none !important;
                    border-radius: 6px !important;
                    padding: 0 18px !important;
                    height: 36px !important;
                    font-size: 13px !important;
                    font-weight: 600 !important;
                }
                .acf-drawer-native-wrap .acf-repeater .acf-actions .acf-button:hover,
                .acf-drawer-native-wrap .acf-flexible-content .acf-actions .acf-button:hover {
                    background: #4f46e5 !important;
                    color: #ffffff !important;
                }
                .acf-tooltip {
                    z-index: 999999 !important;
                }

                /* Highlight momentâneo ao selecionar um campo via Alt+Clique / Ctrl+Clique */
                @keyframes acfLdFieldPulse {
                    0% {
                        background-color: rgba(99, 102, 241, 0.22);
                        box-shadow: inset 4px 0 0 #6366f1, 0 0 0 2px rgba(99, 102, 241, 0.45);
                    }
                    35% {
                        background-color: rgba(99, 102, 241, 0.14);
                        box-shadow: inset 4px 0 0 #6366f1, 0 0 0 3px rgba(99, 102, 241, 0.35);
                    }
                    100% {
                        background-color: transparent;
                        box-shadow: inset 4px 0 0 transparent, 0 0 0 0 transparent;
                    }
                }
                .acf-drawer-native-wrap .acf-field.acf-ld-field-highlight {
                    border-radius: 8px !important;
                    animation: acfLdFieldPulse 2.4s cubic-bezier(0.16, 1, 0.3, 1) forwards !important;
                }
                .acf-drawer-native-wrap .acf-field.acf-ld-field-highlight .acf-label label {
                    color: #4f46e5 !important;
                }
                .acf-drawer-native-wrap .acf-field.acf-ld-field-highlight .acf-input input,
                .acf-drawer-native-wrap .acf-field.acf-ld-field-highlight .acf-input textarea,
                .acf-drawer-native-wrap .acf-field.acf-ld-field-highlight .acf-input select,
                .acf-drawer-native-wrap .acf-field.acf-ld-field-highlight .acf-image-uploader,
                .acf-drawer-native-wrap .acf-field.acf-ld-field-highlight .acf-link.-value .link-wrap,
                .acf-drawer-native-wrap .acf-field.acf-ld-field-highlight .wp-editor-wrap {
                    border-color: #6366f1 !important;
                    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.22) !important;
                }
                .acf-drawer-native-wrap .postbox.is-group-hidden {
                    display: none !important;
                }
            </style>
        </head>
        <body class="wp-admin wp-core-ui js is-acf-live-drawer">
            <div class="acf-drawer-native-wrap">
                <div id="poststuff">
                    <div id="post-body" class="metabox-holder">
                        <div id="postbox-container-2" class="postbox-container">
                            <form id="post" method="post" action="<?php echo esc_url($form_action_url); ?>">
                                <?php
                                wp_nonce_field('acf_live_drawer_save_' . $acf_post_id);

                                // ESSENCIAL: Renderiza os metadados oficiais do formulário ACF (_acf_screen, _acf_post_id, _acf_nonce, _acf_validation)
                                if (function_exists('acf_form_data')) {
                                    acf_form_data(array(
                                        'screen'     => $ctx['form_screen'],
                                        'post_id'    => $acf_post_id,
                                        'validation' => true,
                                    ));
                                }
                                ?>
                                <input type="hidden" name="post_ID" value="<?php echo esc_attr($numeric_id); ?>" />
                                <?php
                                $active_group_key = $field_group && !empty($field_group['key']) ? $field_group['key'] : '';
                                $all_groups       = !empty($ctx['location']) ? acf_get_field_groups($ctx['location']) : acf_get_field_groups();
                                if (!is_array($all_groups)) {
                                    $all_groups = array();
                                }

                                // Garante que um grupo alvo explícito esteja presente mesmo se a regra de localização for dinâmica
                                if ($field_group && !empty($field_group['key'])) {
                                    $found_in_all = false;
                                    foreach ($all_groups as $ag) {
                                        if (!empty($ag['key']) && $ag['key'] === $field_group['key']) {
                                            $found_in_all = true;
                                            break;
                                        }
                                    }
                                    if (!$found_in_all) {
                                        array_unshift($all_groups, $field_group);
                                    }
                                }

                                $rendered_any = false;
                                if (!empty($all_groups)) {
                                    foreach ($all_groups as $g) {
                                        $g_fields = acf_get_fields($g);
                                        if (!empty($g_fields)) {
                                            $rendered_any            = true;
                                            $g_key                   = !empty($g['key']) ? $g['key'] : '';
                                            $is_hidden               = ($active_group_key !== '' && $g_key !== $active_group_key);
                                            $g_label_placement       = 'top';
                                            $g_instruction_placement = !empty($g['instruction_placement']) ? $g['instruction_placement'] : 'label';
                                            ?>
                                            <div class="postbox<?php echo $is_hidden ? ' is-group-hidden' : ''; ?>" data-acf-group-key="<?php echo esc_attr($g_key); ?>">
                                                <div class="postbox-header">
                                                    <h2><?php echo esc_html($g['title']); ?></h2>
                                                </div>
                                                <div class="inside acf-fields -<?php echo esc_attr($g_label_placement); ?> -<?php echo esc_attr($g_instruction_placement); ?>">
                                                    <?php acf_render_fields($g_fields, $acf_post_id, 'div', $g_label_placement); ?>
                                                </div>
                                            </div>
                                            <?php
                                        }
                                    }
                                }

                                if (!$rendered_any) {
                                    ?>
                                    <div class="postbox">
                                        <div class="inside">
                                            <p><?php esc_html_e('Nenhum campo ACF configurado para este contexto.', 'acf-live-drawer'); ?></p>
                                        </div>
                                    </div>
                                    <?php
                                }
                                ?>
                                <input type="submit" id="acf-native-submit" value="<?php esc_attr_e('Salvar', 'acf-live-drawer'); ?>" />
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <?php
            // Modal de Link nativo do WordPress (usado pelo campo ACF Link e TinyMCE)
            if (class_exists('_WP_Editors') && method_exists('_WP_Editors', 'wp_link_dialog')) {
                _WP_Editors::wp_link_dialog();
            }

            // Templates Backbone do Media Modal caso admin_footer ainda não os tenha registrado
            if (function_exists('wp_print_media_templates') && !has_action('admin_footer', 'wp_print_media_templates')) {
                add_action('admin_footer', 'wp_print_media_templates');
            }

            // Ciclo oficial idêntico ao wp-admin/admin-footer.php:
            // 1. admin_footer imprime wp_print_media_templates + ACF_Assets::print_uploader_scripts (wp_editor oculto único)
            // 2. admin_print_footer_scripts imprime acf.min.js / acf-input.min.js (prio 10) e DEPOIS acf.data + acf.doAction('prepare') (prio 20)!
            do_action('admin_footer', '');
            do_action('admin_print_footer_scripts');
            ?>
            <script>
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
                <?php if ($is_saved): ?>
                if (window.parent && window.parent !== window) {
                    window.parent.postMessage({
                        type: 'abc_acf_saved',
                        postId: <?php echo wp_json_encode($acf_post_id); ?>
                    }, window.location.origin);
                }
                <?php endif; ?>

                // Helper: Extrai metadados de hierarquia (Repeater / Flexible Content / Group) de um .acf-field
                function extractFieldContext($field) {
                    var fieldName = $field.data('name') || '';
                    var fieldKey  = $field.data('key') || '';
                    var fieldType = $field.data('type') || '';
                    var repeaterName = '';
                    var rowIndex     = '';
                    var layoutName   = '';

                    var $parentRow = $field.closest('.acf-row:not(.acf-clone)');
                    if ($parentRow.length) {
                        var $repField = $parentRow.closest('.acf-field-repeater');
                        if ($repField.length) {
                            repeaterName = $repField.data('name') || '';
                            rowIndex = $repField.find('.acf-row:not(.acf-clone)').index($parentRow);
                        }
                    }

                    var $parentLayout = $field.closest('.layout:not(.acf-clone)');
                    if ($parentLayout.length) {
                        layoutName = $parentLayout.data('layout') || '';
                        var $flexField = $parentLayout.closest('.acf-field-flexible-content');
                        if ($flexField.length && !repeaterName) {
                            repeaterName = $flexField.data('name') || '';
                            rowIndex = $flexField.find('.values > .layout:not(.acf-clone)').index($parentLayout);
                        }
                    }

                    var mapKey = fieldName;
                    if (repeaterName !== '' && rowIndex !== '' && rowIndex >= 0) {
                        mapKey = repeaterName + '_' + rowIndex + '_' + fieldName;
                    } else {
                        var $parentGroup = $field.parent().closest('.acf-field-group');
                        if ($parentGroup.length && $parentGroup.data('name')) {
                            mapKey = $parentGroup.data('name') + '_' + fieldName;
                        }
                    }

                    return {
                        fieldName: fieldName,
                        mapKey: mapKey,
                        fieldKey: fieldKey,
                        fieldType: fieldType,
                        repeater: repeaterName,
                        row: rowIndex,
                        layout: layoutName
                    };
                }

                var lastFieldSnapshots = {};

                function getFieldSnapshot($field) {
                    var fType = $field.data('type') || '';
                    if (fType === 'image') {
                        var hasVal = $field.find('.acf-image-uploader').hasClass('has-value');
                        var imgSrc = hasVal ? ($field.find('img[data-name="image"]').attr('src') || '') : '';
                        return 'img:' + (hasVal ? '1' : '0') + ':' + imgSrc;
                    }
                    if (fType === 'link') {
                        var t = $field.find('.input-title').val() || $field.find('.link-title').text() || '';
                        var u = $field.find('.input-url').val() || $field.find('.link-url').attr('href') || '';
                        return 'lnk:' + t + '|' + u;
                    }
                    if (fType === 'true_false') {
                        return 'tf:' + ($field.find('input[type="checkbox"]').is(':checked') ? '1' : '0');
                    }
                    var $inp = $field.find('input:not([type="hidden"]), textarea, select').first();
                    var v = $inp.length ? ($inp.val() || '') : '';
                    if (typeof tinyMCE !== 'undefined' && $inp.length && $inp[0].id && tinyMCE.get($inp[0].id)) {
                        v = tinyMCE.get($inp[0].id).getContent();
                    }
                    return 'val:' + v;
                }

                // Captura o estado inicial de todos os campos para nunca disparar "alteração não salva" ao apenas clicar/focar
                $('.acf-field').each(function() {
                    var $f = $(this);
                    if ($f.hasClass('acf-field-tab') || $f.hasClass('acf-field-accordion')) return;
                    var ctx = extractFieldContext($f);
                    if (ctx.mapKey) {
                        lastFieldSnapshots[ctx.mapKey] = getFieldSnapshot($f);
                    }
                });

                // Envia Live Update rico para a janela pai apenas quando o valor REALMENTE mudou
                function sendLivePayload($field, payload) {
                    if (!$field || !$field.length) return;
                    if (!window.parent || window.parent === window) return;

                    var ctx = extractFieldContext($field);
                    if (!ctx.fieldName) return;

                    var snap = getFieldSnapshot($field);
                    if (payload && payload.value !== undefined && ctx.fieldType === 'wysiwyg') {
                        snap = 'val:' + payload.value;
                    }
                    if (lastFieldSnapshots[ctx.mapKey] === snap) {
                        return;
                    }
                    lastFieldSnapshots[ctx.mapKey] = snap;

                    window.parent.postMessage($.extend({
                        type: 'abc_live_field_update',
                        fieldName: ctx.fieldName,
                        mapKey: ctx.mapKey,
                        fieldKey: ctx.fieldKey,
                        fieldType: ctx.fieldType,
                        repeater: ctx.repeater,
                        row: ctx.row,
                        layout: ctx.layout
                    }, payload), window.location.origin);
                }

                function notifyLiveUpdate(el) {
                    if (!el) return;
                    var $el = $(el);
                    var $field = $el.closest('.acf-field');
                    if (!$field.length) return;
                    var fType = $field.data('type') || '';

                    // 1. Campo de Imagem: envia a URL real da miniatura/imagem selecionada no Media Modal!
                    if (fType === 'image') {
                        setTimeout(function() {
                            var hasVal = $field.find('.acf-image-uploader').hasClass('has-value');
                            var $img   = $field.find('img[data-name="image"]');
                            var imgSrc = hasVal && $img.length ? ($img.attr('src') || '') : '';
                            var imgAlt = hasVal && $img.length ? ($img.attr('alt') || '') : '';
                            // Remove sufixo de miniatura -150x150 / -300x300 se possível para melhor nitidez no preview
                            var fullGuess = imgSrc.replace(/-\d+x\d+(\.[a-zA-Z0-9]+)$/, '$1');
                            sendLivePayload($field, {
                                value: imgSrc,
                                imageUrl: imgSrc,
                                fullImageUrl: fullGuess,
                                imageAlt: imgAlt,
                                isRemoved: !hasVal
                            });
                        }, 60);
                        return;
                    }

                    // 2. Campo de Link (Array: title, url, target)
                    if (fType === 'link') {
                        setTimeout(function() {
                            var title = $field.find('.input-title').val() || $field.find('.link-title').text() || '';
                            var url   = $field.find('.input-url').val() || $field.find('.link-url').attr('href') || '';
                            var tgt   = $field.find('.input-target').val() || '';
                            sendLivePayload($field, {
                                value: title,
                                linkTitle: title,
                                linkUrl: url,
                                linkTarget: tgt
                            });
                        }, 60);
                        return;
                    }

                    // 3. Campo True / False
                    if (fType === 'true_false') {
                        var isChecked = $field.find('input[type="checkbox"]').is(':checked');
                        sendLivePayload($field, {
                            value: isChecked ? '1' : '0',
                            checked: isChecked
                        });
                        return;
                    }

                    // 4. Campos padrão (Texto, Textarea, URL, Number, Select, Radio, Color, Date)
                    var val = $el.val();
                    if (typeof tinyMCE !== 'undefined' && el.id && tinyMCE.get(el.id)) {
                        val = tinyMCE.get(el.id).getContent();
                    }
                    sendLivePayload($field, { value: val });
                }

                $(document).on('input keyup change', '.acf-field input, .acf-field textarea, .acf-field select', function() {
                    notifyLiveUpdate(this);
                });

                // Observador para mudanças reais em campos de Imagem e Link do ACF
                if (typeof MutationObserver !== 'undefined') {
                    $('.acf-field-image .acf-image-uploader, .acf-field-link .acf-link').each(function() {
                        var targetNode = this;
                        var obs = new MutationObserver(function() {
                            notifyLiveUpdate(targetNode);
                        });
                        obs.observe(targetNode, { attributes: true, subtree: true, attributeFilter: ['src', 'href', 'value'] });
                    });
                }

                // Suporte ao Color Picker nativo (wpColorPicker / Iris)
                if (typeof acf !== 'undefined' && typeof acf.addAction === 'function') {
                    acf.addAction('new_field/type=color_picker', function(field) {
                        field.$input().on('change irischange', function() {
                            notifyLiveUpdate(this);
                        });
                    });
                }

                // Âncora e Destaque do Campo em Foco
                function notifyFocus(el) {
                    if (!el) return;
                    var $target = $(el);
                    var $field = $target.closest('.acf-field');
                    if (!$field.length && $target.hasClass('acf-field')) {
                        $field = $target;
                    }
                    if (!$field.length || $field.hasClass('acf-field-tab') || $field.hasClass('acf-field-accordion')) {
                        return;
                    }
                    // Se clicou num container pai (repeater/group/flexible) mas não num subcampo, só foca se não houver subcampo clicado
                    var ctx = extractFieldContext($field);
                    if (!ctx.fieldName) return;

                    var val = '';
                    if (ctx.fieldType === 'image') {
                        val = $field.find('img[data-name="image"]').attr('src') || '';
                    } else if (ctx.fieldType === 'link') {
                        val = $field.find('.input-url').val() || $field.find('.link-title').text() || '';
                    } else if ($target.is('input:not([type="hidden"]), textarea, select')) {
                        val = $target.val();
                    } else {
                        var $valEl = $field.find('input:not([type="hidden"]), textarea, select').first();
                        if ($valEl.length) val = $valEl.val();
                    }

                    if (window.parent && window.parent !== window) {
                        window.parent.postMessage({
                            type: 'abc_field_focus',
                            fieldName: ctx.fieldName,
                            mapKey: ctx.mapKey,
                            fieldKey: ctx.fieldKey,
                            fieldType: ctx.fieldType,
                            fieldValue: val || '',
                            repeater: ctx.repeater,
                            row: ctx.row
                        }, window.location.origin);
                    }
                }

                $(document).on('focusin click', '.acf-field input, .acf-field textarea, .acf-field select, .acf-field [contenteditable="true"]', function() {
                    notifyFocus(this);
                });

                $(document).on('click', '.acf-field', function(e) {
                    // Evita interceptar ou interferir em botões de ação do ACF (Adicionar imagem, Adicionar linha, Remover, Link)
                    if ($(e.target).closest('.acf-button, .button, .acf-icon, .media-modal').length) {
                        var $f = $(e.target).closest('.acf-field');
                        if ($f.length) notifyFocus($f[0]);
                        return;
                    }
                    notifyFocus(e.target);
                });

                $(document).on('click', '.acf-tab-button', function() {
                    setTimeout(function() {
                        var $activeFields = $('.acf-field:visible').filter(function() {
                            return !$(this).hasClass('acf-field-tab') && $(this).data('name');
                        });
                        if ($activeFields.length) {
                            notifyFocus($activeFields.first()[0]);
                        }
                    }, 140);
                });

                $(document).on('click', '.acf-accordion-title', function() {
                    var $acc = $(this).closest('.acf-field-accordion');
                    setTimeout(function() {
                        var $nextFields = $acc.nextAll('.acf-field:visible').filter(function() {
                            return !$(this).hasClass('acf-field-accordion') && $(this).data('name');
                        });
                        if ($nextFields.length) {
                            notifyFocus($nextFields.first()[0]);
                        }
                    }, 140);
                });

                $(document).on('select2:open select2:select', 'select', function() {
                    notifyFocus(this);
                });

                if (typeof tinyMCE !== 'undefined') {
                    tinyMCE.on('AddEditor', function(e) {
                        var $edField = $(e.editor.getElement()).closest('.acf-field');
                        if ($edField.length) {
                            var edCtx = extractFieldContext($edField);
                            if (edCtx.mapKey) {
                                lastFieldSnapshots[edCtx.mapKey] = 'val:' + e.editor.getContent();
                            }
                        }
                        e.editor.on('input keyup change', function() {
                            var content = this.getContent();
                            var $field = $(this.getElement()).closest('.acf-field');
                            if ($field.length) {
                                sendLivePayload($field, { value: content });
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

                // Foca qualquer campo solicitado pelo clique direto no frontend
                function focusFieldInDrawer(fieldName, fieldKey, repeater, row) {
                    if (!fieldName && !fieldKey) return;
                    var $targetEl = null;

                    if (repeater) {
                        var $rep = $('.acf-field[data-name="' + repeater + '"]');
                        if ($rep.length && row !== undefined && row !== null && row !== '') {
                            var $rows = $rep.hasClass('acf-field-flexible-content')
                                ? $rep.find('.values > .layout').not('.acf-clone')
                                : $rep.find('.acf-row').not('.acf-clone');
                            var $rowEl = $rows.eq(parseInt(row, 10));
                            if ($rowEl.length) {
                                if ($rowEl.hasClass('-collapsed')) {
                                    $rowEl.removeClass('-collapsed');
                                }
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

                    // Garante que o grupo (.postbox) do campo focado esteja visível
                    var $ownerBox = $targetEl.closest('.postbox[data-acf-group-key]');
                    if ($ownerBox.length && $ownerBox.hasClass('is-group-hidden')) {
                        $('.postbox[data-acf-group-key]').addClass('is-group-hidden');
                        $ownerBox.removeClass('is-group-hidden');
                    }

                    // Garante que todas as Abas (Tabs) e Accordions ancestrais/precedentes sejam abertos (ACF 5 & ACF 6+)
                    var tabsToActivate = [];
                    var tabAttrKey = $targetEl.data('after-tab') || $targetEl.attr('data-after-tab');
                    if (tabAttrKey) {
                        tabsToActivate.push(tabAttrKey);
                    }

                    var $walk = $targetEl;
                    while ($walk.length && !$walk.hasClass('postbox')) {
                        var $prevTab = $walk.prevAll('.acf-field-tab').first();
                        if ($prevTab.length) {
                            var pKey = $prevTab.attr('data-key') || $prevTab.data('key');
                            if (pKey && tabsToActivate.indexOf(pKey) === -1) {
                                tabsToActivate.unshift(pKey);
                            }
                        }
                        $walk = $walk.parent().closest('.acf-field, .acf-fields, .postbox');
                    }

                    var $tabScope = $ownerBox.length ? $ownerBox : $(document);
                    tabsToActivate.forEach(function(tKey) {
                        var $tabBtn = $tabScope.find('.acf-tab-group a[data-key="' + tKey + '"]').first();
                        if ($tabBtn.length && $tabBtn[0]) {
                            $tabBtn[0].click();
                        }
                    });

                    // Abre accordions ancestrais (ACF 6+ aninha os campos dentro de .acf-field-accordion)
                    $($targetEl.parents('.acf-field-accordion').get().reverse()).each(function() {
                        var $acc = $(this);
                        if (!$acc.hasClass('-open')) {
                            var $title = $acc.children('.acf-accordion-title').first();
                            if ($title.length && $title[0]) {
                                $title[0].click();
                            }
                        }
                    });

                    // Fallback para accordions irmãos anteriores (ACF antigo / sem wrapper)
                    var $prevAcc = $targetEl.prevAll('.acf-field-accordion').first();
                    if ($prevAcc.length && !$prevAcc.hasClass('-open')) {
                        var $prevTitle = $prevAcc.children('.acf-accordion-title').first();
                        if ($prevTitle.length && $prevTitle[0]) {
                            $prevTitle[0].click();
                        }
                    }

                    setTimeout(function() {
                        $targetEl[0].scrollIntoView({ behavior: 'smooth', block: 'center' });

                        // Highlight momentâneo para identificar facilmente o campo em seções longas
                        $('.acf-field.acf-ld-field-highlight').removeClass('acf-ld-field-highlight');
                        void $targetEl[0].offsetWidth;
                        $targetEl.addClass('acf-ld-field-highlight');
                        if (window._acfLdHighlightTimer) {
                            clearTimeout(window._acfLdHighlightTimer);
                        }
                        window._acfLdHighlightTimer = setTimeout(function() {
                            $targetEl.removeClass('acf-ld-field-highlight');
                        }, 2400);

                        var $input = $targetEl.find('input:not([type="hidden"]), textarea, select, [contenteditable="true"], .acf-switch, .button').first();
                        if ($input.length && !$input.hasClass('button')) {
                            $input.focus();
                        }
                        notifyFocus($targetEl[0]);
                    }, 180);
                }

                function switchActiveGroup(groupKey, focusData) {
                    var $boxes = $('.postbox[data-acf-group-key]');
                    if ($boxes.length) {
                        if (groupKey) {
                            var $matchBox = $boxes.filter('[data-acf-group-key="' + groupKey + '"]');
                            if ($matchBox.length) {
                                $boxes.addClass('is-group-hidden');
                                $matchBox.removeClass('is-group-hidden');
                            } else {
                                $boxes.removeClass('is-group-hidden');
                            }
                        } else {
                            $boxes.removeClass('is-group-hidden');
                        }
                    }

                    if (focusData && (focusData.fieldName || focusData.fieldKey)) {
                        focusFieldInDrawer(focusData.fieldName, focusData.fieldKey, focusData.repeater, focusData.row);
                    } else {
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                        var $visBox = groupKey ? $('.postbox[data-acf-group-key="' + groupKey + '"]') : $('.postbox:visible').first();
                        if ($visBox.length) {
                            $visBox.find('.acf-tab-group li:first-child a').each(function() {
                                if (typeof this.click === 'function') this.click();
                            });
                        }
                    }
                }

                window.addEventListener('message', function(event) {
                    if (event.origin !== window.location.origin) return;
                    if (!event.data || typeof event.data !== 'object') return;
                    if (event.data.type === 'abc_focus_field_in_drawer') {
                        focusFieldInDrawer(event.data.fieldName, event.data.fieldKey, event.data.repeater, event.data.row);
                    } else if (event.data.type === 'abc_switch_group_in_drawer') {
                        switchActiveGroup(event.data.groupKey || '', event.data.focus || null);
                    }
                });

                // Ponte de teclas modificadoras (Alt / Ctrl / Meta) do iframe para a janela pai,
                // permitindo inspecionar e clicar em outro campo mesmo após o foco entrar no formulário da gaveta.
                function sendInspectModifier(active) {
                    if (window.parent && window.parent !== window) {
                        window.parent.postMessage({
                            type: 'abc_inspect_modifier',
                            active: Boolean(active)
                        }, window.location.origin);
                    }
                }
                window.addEventListener('keydown', function(e) {
                    if (e.key === 'Alt' || e.key === 'Control' || e.key === 'Meta') {
                        sendInspectModifier(true);
                    }
                });
                window.addEventListener('keyup', function(e) {
                    if (e.key === 'Alt' || e.key === 'Control' || e.key === 'Meta') {
                        if (e.key === 'Alt') {
                            e.preventDefault();
                        }
                        sendInspectModifier(false);
                    }
                });
                window.addEventListener('blur', function() {
                    sendInspectModifier(false);
                });

                var initialTabSelected = false;
                function selectFirstTabOnOpen() {
                    if (initialTabSelected) return;
                    var selected = false;
                    $('.acf-tab-wrap').each(function() {
                        var g = $(this).data('acf');
                        if (g && g.tabs && g.tabs.length > 0 && typeof g.selectTab === 'function') {
                            g.selectTab(g.tabs[0]);
                            selected = true;
                        }
                    });
                    if (!selected) {
                        $('.acf-tab-group').each(function() {
                            var $firstLink = $(this).find('li:first-child a');
                            if ($firstLink.length && $firstLink[0]) {
                                $firstLink[0].click();
                                selected = true;
                            }
                        });
                    }
                    if (selected) initialTabSelected = true;
                }

                <?php if ($target_field): ?>
                setTimeout(function() {
                    focusFieldInDrawer('<?php echo esc_js($target_field['name']); ?>', '<?php echo esc_js($target_field['key']); ?>');
                }, 220);
                <?php else: ?>
                selectFirstTabOnOpen();
                <?php endif; ?>
            });
            </script>
        </body>
        </html>
        <?php
        exit;
    }
}
