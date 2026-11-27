<?php
/**
 * Classe Principal: ACF_Live_Drawer
 * 
 * Orquestra o funcionamento do plugin, enfileira recursos no frontend e renderiza
 * o drawer lateral, resizer e botão flutuante para qualquer tema WordPress.
 */

if (!defined('ABSPATH')) {
    exit;
}

class ACF_Live_Drawer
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
        ACF_Live_Drawer_Field_Mapper::instance();
        ACF_Live_Drawer_Endpoint::instance();
        ACF_Live_Drawer_Admin_Bar::instance();

        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_assets'), 50);
        add_action('wp_footer', array($this, 'render_drawer_markup'), 99);
    }

    public function enqueue_frontend_assets()
    {
        if (!current_user_can('edit_posts') || is_admin()) {
            return;
        }

        $css_ver = file_exists(ACF_LIVE_DRAWER_PATH . 'assets/css/drawer.css') ? filemtime(ACF_LIVE_DRAWER_PATH . 'assets/css/drawer.css') : ACF_LIVE_DRAWER_VERSION;
        $js_ver  = file_exists(ACF_LIVE_DRAWER_PATH . 'assets/js/drawer.js') ? filemtime(ACF_LIVE_DRAWER_PATH . 'assets/js/drawer.js') : ACF_LIVE_DRAWER_VERSION;

        wp_enqueue_style(
            'acf-live-drawer-css',
            ACF_LIVE_DRAWER_URL . 'assets/css/drawer.css',
            array(),
            $css_ver
        );

        wp_enqueue_script(
            'acf-live-drawer-js',
            ACF_LIVE_DRAWER_URL . 'assets/js/drawer.js',
            array(),
            $js_ver,
            true
        );

        $post_id = get_queried_object_id();
        if (!$post_id) {
            $post_id = get_the_ID();
        }
        if (!$post_id && is_front_page()) {
            $post_id = (int) get_option('page_on_front');
        }
        $page_data = ACF_Live_Drawer_Field_Mapper::get_page_field_data($post_id);

        wp_localize_script('acf-live-drawer-js', 'acfLiveDrawerData', array(
            'adminPostUrl' => admin_url('admin-post.php'),
            'postId'       => $post_id ? $post_id : 0,
            'groups'       => $page_data['groups'],
            'fields'       => $page_data['fields'],
            'i18n'         => array(
                'saving'      => __('Salvando...', 'acf-live-drawer'),
                'saved'       => __('Salvo!', 'acf-live-drawer'),
                'save'        => __('Salvar', 'acf-live-drawer'),
                'loading'     => __('Carregando campos ACF...', 'acf-live-drawer'),
                'editSection' => __('Editar Seção', 'acf-live-drawer'),
                'editFields'  => __('Editar Campos', 'acf-live-drawer'),
                'modeOn'      => __('Modo Edição ativado', 'acf-live-drawer'),
                'modeOff'     => __('Modo Edição desativado', 'acf-live-drawer'),
                'modeOnBar'   => __('Modo Edição: ON', 'acf-live-drawer'),
                'modeOffBar'  => __('Modo Edição: OFF', 'acf-live-drawer'),
                'unsavedChanges' => __('Você tem alterações não salvas no formulário. Deseja realmente fechar?', 'acf-live-drawer'),
                'saveError'   => __('Erro ao salvar. Tente novamente.', 'acf-live-drawer'),
                'loadError'   => __('Erro ao carregar campos.', 'acf-live-drawer'),
            ),
        ));
    }

    public function render_drawer_markup()
    {
        if (!current_user_can('edit_posts') || is_admin()) {
            return;
        }

        $post_id = get_queried_object_id();
        if (!$post_id) {
            $post_id = get_the_ID();
        }
        if (!$post_id && is_front_page()) {
            $post_id = (int) get_option('page_on_front');
        }
        $page_data = ACF_Live_Drawer_Field_Mapper::get_page_field_data($post_id);
        $groups    = $page_data['groups'];
        ?>
        <!-- Toast do Modo Edição (Alt + E) -->
        <div id="abc-editor-toast" class="abc-editor-toast" role="status" aria-live="polite">
            <span class="abc-editor-toast-dot" id="abc-editor-toast-dot"></span>
            <span id="abc-editor-toast-text"><?php esc_html_e('Modo Edição ativado', 'acf-live-drawer'); ?></span>
        </div>

        <!-- Drawer Lateral (Slide-Over) ACF com Split-Screen -->
        <aside id="abc-acf-drawer" class="abc-acf-drawer" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="abc-drawer-title">
            <div class="abc-drawer-backdrop" id="abc-drawer-backdrop" tabindex="-1"></div>
            <div class="abc-drawer-panel">
                <!-- Barra de Redimensionamento Manual (Splitter Gutter) -->
                <div class="abc-drawer-resizer" id="abc-drawer-resizer" role="separator" aria-orientation="vertical" title="<?php esc_attr_e('Arraste para ajustar a largura (Duplo clique para redefinir para 40%)', 'acf-live-drawer'); ?>"></div>
                <header class="abc-drawer-header">
                    <div class="abc-drawer-title-group">
                        <span class="abc-drawer-icon" aria-hidden="true">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                            </svg>
                        </span>
                        <h3 id="abc-drawer-title" class="abc-drawer-title"><?php esc_html_e('Editar Seção', 'acf-live-drawer'); ?></h3>
                    </div>
                    <div class="abc-drawer-actions">
                        <button type="button" class="abc-drawer-btn abc-drawer-save-btn" id="abc-drawer-save" title="<?php esc_attr_e('Salvar alterações', 'acf-live-drawer'); ?>">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                                <polyline points="17 21 17 13 7 13 7 21"></polyline>
                                <polyline points="7 3 7 8 15 8"></polyline>
                            </svg>
                            <span><?php esc_html_e('Salvar', 'acf-live-drawer'); ?></span>
                        </button>
                        <button type="button" class="abc-drawer-btn" id="abc-drawer-refresh" title="<?php esc_attr_e('Recarregar página após salvar', 'acf-live-drawer'); ?>">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="23 4 23 10 17 10"></polyline>
                                <polyline points="1 20 1 14 7 14"></polyline>
                                <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path>
                            </svg>
                            <span><?php esc_html_e('Recarregar', 'acf-live-drawer'); ?></span>
                        </button>
                        <a href="#" target="_blank" class="abc-drawer-btn" id="abc-drawer-external" title="<?php esc_attr_e('Abrir painel completo em nova aba', 'acf-live-drawer'); ?>" aria-label="<?php esc_attr_e('Abrir em nova aba', 'acf-live-drawer'); ?>">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
                                <polyline points="15 3 21 3 21 9"></polyline>
                                <line x1="10" y1="14" x2="21" y2="3"></line>
                            </svg>
                        </a>
                        <button type="button" class="abc-drawer-close" id="abc-drawer-close" aria-label="<?php esc_attr_e('Fechar gaveta', 'acf-live-drawer'); ?>" title="<?php esc_attr_e('Fechar (Esc)', 'acf-live-drawer'); ?>">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="18" y1="6" x2="6" y2="18"></line>
                                <line x1="6" y1="6" x2="18" y2="18"></line>
                            </svg>
                        </button>
                    </div>
                </header>
                <div class="abc-drawer-body">
                    <div class="abc-drawer-loader" id="abc-drawer-loader">
                        <div class="abc-drawer-spinner"></div>
                        <span><?php esc_html_e('Carregando campos ACF...', 'acf-live-drawer'); ?></span>
                    </div>
                    <iframe id="abc-drawer-iframe" src="about:blank" frameborder="0"></iframe>
                </div>
            </div>
        </aside>
        <?php
    }

    public static function render_edit_button($acf_target = '', $page_id = null, $custom_label = null)
    {
        if (!current_user_can('edit_posts')) {
            return;
        }

        if (!$page_id) {
            $page_id = get_the_ID();
        }

        if (!$page_id) {
            return;
        }

        $edit_url = admin_url('admin-post.php?action=acf_live_drawer_endpoint&post_id=' . $page_id . ($acf_target ? '&group=' . $acf_target : ''));

        $label_text = !empty($custom_label) ? $custom_label : '';
        if (!$label_text && $acf_target) {
            if (function_exists('acf_get_field_group')) {
                $fg = acf_get_field_group($acf_target);
                if ($fg && !empty($fg['title'])) {
                    $label_text = sprintf(__('Editar %s', 'acf-live-drawer'), $fg['title']);
                }
            }
            if (!$label_text && function_exists('acf_get_field')) {
                $f = acf_get_field($acf_target);
                if ($f && !empty($f['label'])) {
                    $label_text = sprintf(__('Editar %s', 'acf-live-drawer'), $f['label']);
                }
            }
        }
        if (!$label_text) {
            if ($acf_target) {
                $clean_slug = str_replace(array('group_', '_section', '_page', '_'), array('', '', '', ' '), $acf_target);
                $label_text = sprintf(__('Editar %s', 'acf-live-drawer'), ucwords($clean_slug));
            } else {
                $label_text = __('Editar Campos', 'acf-live-drawer');
            }
        }

        echo '<a href="' . esc_url($edit_url) . '" class="abc_tech-acf-edit-icon" target="_blank" title="' . esc_attr($label_text) . '" aria-label="' . esc_attr($label_text) . '">
                <span class="edit-icon-svg" aria-hidden="true">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                    </svg>
                </span>
                <span class="edit-icon-label">' . esc_html($label_text) . '</span>
              </a>';
    }
}
