<?php
/**
 * Módulo: Admin Bar & Alternador de Modo Edição
 *
 * Insere menu inteligente na barra de administração do WordPress listando todos os grupos
 * de campos disponíveis no contexto atual (Post, Page, CPT, Taxonomia, Autor) + Options Pages do ACF Pro.
 */

if (!defined('ABSPATH')) {
    exit;
}

class ACF_Live_Drawer_Admin_Bar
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
        add_action('admin_bar_menu', array($this, 'register_admin_bar_nodes'), 120);
    }

    public function register_admin_bar_nodes($wp_admin_bar)
    {
        if (!current_user_can('edit_posts') || is_admin()) {
            return;
        }

        // 1. Nó Principal: Alternador / Abertura Rápida
        $wp_admin_bar->add_node(array(
            'id'    => 'acf_live_drawer_toggle',
            'title' => '<span class="ab-icon dashicons dashicons-layout" aria-hidden="true"></span><span class="ab-label"><span class="acf-drawer-bar-dot" id="abc-admin-bar-dot"></span><span class="acf-drawer-bar-text" id="abc-admin-bar-text">' . esc_html__('Modo Edição: ON', 'acf-live-drawer') . '</span></span>',
            'href'  => '#toggle-editor-mode',
            'meta'  => array(
                'title' => esc_attr__('Alternar Modo Edição (Atalho: Alt + E)', 'acf-live-drawer'),
                'class' => 'acf-drawer-bar-item',
            ),
        ));

        // 2. Submenus dinâmicos para a página atual + Options Pages (ACF Pro)
        $page_data = ACF_Live_Drawer_Field_Mapper::get_page_field_data();
        $post_id   = $page_data['postId'];
        $groups    = $page_data['groups'];

        if (!empty($groups)) {
            $page_groups = array_filter($groups, function ($g) {
                return empty($g['isOptions']);
            });

            if ($post_id && count($page_groups) > 1) {
                $all_url = add_query_arg(array(
                    'action'  => 'acf_live_drawer_endpoint',
                    'post_id' => $post_id,
                ), admin_url('admin-post.php'));

                $wp_admin_bar->add_node(array(
                    'id'     => 'acf_group_all',
                    'parent' => 'acf_live_drawer_toggle',
                    'title'  => '📋 ' . esc_html__('Todos os Campos da Página', 'acf-live-drawer'),
                    'href'   => esc_url($all_url),
                    'meta'   => array(
                        'class' => 'acf-drawer-open-group',
                        'title' => esc_attr__('Editar todos os campos desta visualização no painel lateral', 'acf-live-drawer'),
                    ),
                ));
            }

            foreach ($groups as $group) {
                $icon = !empty($group['isOptions']) ? '⚙️ ' : '✏️ ';
                $wp_admin_bar->add_node(array(
                    'id'     => 'acf_group_' . sanitize_html_class($group['key']),
                    'parent' => 'acf_live_drawer_toggle',
                    'title'  => $icon . esc_html($group['title']),
                    'href'   => esc_url($group['url']),
                    'meta'   => array(
                        'class' => 'acf-drawer-open-group',
                        'title' => sprintf(esc_attr__('Editar %s no painel lateral', 'acf-live-drawer'), $group['title']),
                    ),
                ));
            }
        }
    }
}
