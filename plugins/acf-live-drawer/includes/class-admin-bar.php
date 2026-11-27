<?php
/**
 * Módulo: Admin Bar & Alternador de Modo Edição
 * 
 * Insere menu inteligente na barra de administração do WordPress com lista dos grupos
 * de campos disponíveis na página atual e alternador visual.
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

        $post_id = get_queried_object_id();
        if (!$post_id) {
            $post_id = get_the_ID();
        }
        if (!$post_id && is_front_page()) {
            $post_id = (int) get_option('page_on_front');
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

        // 2. Submenus para cada grupo de campos ACF da página atual
        if ($post_id && function_exists('acf_get_field_groups')) {
            $groups = acf_get_field_groups(array('post_id' => $post_id));
            if (!empty($groups)) {
                // Se houver mais de 1 grupo, disponibiliza opção para ver todos os campos unificados
                if (count($groups) > 1) {
                    $all_url = admin_url('admin-post.php?action=acf_live_drawer_endpoint&post_id=' . $post_id);
                    $wp_admin_bar->add_node(array(
                        'id'     => 'acf_group_all',
                        'parent' => 'acf_live_drawer_toggle',
                        'title'  => '📋 ' . esc_html__('Todos os Campos', 'acf-live-drawer'),
                        'href'   => esc_url($all_url),
                        'meta'   => array(
                            'class' => 'acf-drawer-open-group',
                            'title' => esc_attr__('Editar todos os campos da página no painel lateral', 'acf-live-drawer'),
                        ),
                    ));
                }

                foreach ($groups as $group) {
                    $url = admin_url('admin-post.php?action=acf_live_drawer_endpoint&post_id=' . $post_id . '&group=' . $group['key']);
                    $wp_admin_bar->add_node(array(
                        'id'     => 'acf_group_' . $group['key'],
                        'parent' => 'acf_live_drawer_toggle',
                        'title'  => '✏️ ' . esc_html($group['title']),
                        'href'   => esc_url($url),
                        'meta'   => array(
                            'class' => 'acf-drawer-open-group',
                            'title' => sprintf(esc_attr__('Editar %s no painel lateral', 'acf-live-drawer'), $group['title']),
                        ),
                    ));
                }
            }
        }
    }
}
