<?php
/**
 * Módulo: Field Mapper Universal (ACF Free & ACF Pro)
 *
 * Descobre automaticamente o contexto atual do front-end (Post, Page, Custom Post Type,
 * Página de Blog, Termo de Taxonomia, Autor e ACF Pro Options Pages) e mapeia recursivamente
 * todos os tipos de campos: Texto, WYSIWYG, Imagem (Array/ID/URL), Arquivo, Galeria, Link,
 * Select/Radio/Checkbox, True/False, Color, Post Object, Relationship, Group, Repeater,
 * Flexible Content e Clone.
 */

if (!defined('ABSPATH')) {
    exit;
}

class ACF_Live_Drawer_Field_Mapper
{
    private static $instance = null;

    public static function instance()
    {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Detecta de forma universal o contexto ACF da URL atual no front-end
     */
    public static function detect_frontend_context($explicit_post_id = null)
    {
        if (!empty($explicit_post_id)) {
            if (is_numeric($explicit_post_id)) {
                $pid = absint($explicit_post_id);
                return array(
                    'acf_id'   => $pid,
                    'location' => array('post_id' => $pid),
                );
            }
            return array(
                'acf_id'   => (string) $explicit_post_id,
                'location' => array(),
            );
        }

        // 1. Arquivos de Categoria, Tag ou Taxonomia Customizada (ex: Categorias do WooCommerce)
        if (is_category() || is_tag() || is_tax()) {
            $term = get_queried_object();
            if ($term && isset($term->term_id, $term->taxonomy)) {
                return array(
                    'acf_id'   => 'term_' . $term->term_id,
                    'location' => array('taxonomy' => $term->taxonomy),
                );
            }
        }

        // 2. Arquivo de Autor
        if (is_author()) {
            $author = get_queried_object();
            if ($author && isset($author->ID)) {
                return array(
                    'acf_id'   => 'user_' . $author->ID,
                    'location' => array('user_id' => $author->ID, 'user_form' => 'edit'),
                );
            }
        }

        // 3. Página de Posts (Blog Index estático)
        if (is_home() && !is_front_page()) {
            $blog_page_id = (int) get_option('page_for_posts');
            if ($blog_page_id > 0) {
                return array(
                    'acf_id'   => $blog_page_id,
                    'location' => array('post_id' => $blog_page_id),
                );
            }
        }

        // 4. Front Page estática
        if (is_front_page()) {
            $front_id = (int) get_option('page_on_front');
            if ($front_id > 0) {
                return array(
                    'acf_id'   => $front_id,
                    'location' => array('post_id' => $front_id),
                );
            }
        }

        // 5. Singular (Post, Page ou qualquer Custom Post Type)
        if (is_singular()) {
            $qid = get_queried_object_id();
            if (!$qid) {
                $qid = get_the_ID();
            }
            if ($qid) {
                return array(
                    'acf_id'   => (int) $qid,
                    'location' => array('post_id' => (int) $qid),
                );
            }
        }

        $fallback_id = get_queried_object_id() ?: get_the_ID();
        if ($fallback_id && is_singular()) {
            return array(
                'acf_id'   => (int) $fallback_id,
                'location' => array('post_id' => (int) $fallback_id),
            );
        }

        return array(
            'acf_id'   => 0,
            'location' => array(),
        );
    }

    /**
     * Retorna todos os grupos e campos mapeados para a visualização atual + Options Pages (ACF Pro)
     */
    public static function get_page_field_data($post_id = null)
    {
        if (!function_exists('acf_get_field_groups')) {
            return array(
                'postId' => 0,
                'groups' => array(),
                'fields' => array(),
            );
        }

        $ctx        = self::detect_frontend_context($post_id);
        $acf_id     = $ctx['acf_id'];
        $groups     = array();
        $fields_map = array();
        $seen_gkeys = array();

        // A. Grupos de campos do objeto principal da página (Post, Page, CPT, Termo, Autor)
        if (!empty($acf_id) && !empty($ctx['location'])) {
            $raw_groups = acf_get_field_groups($ctx['location']);
            if (is_array($raw_groups)) {
                foreach ($raw_groups as $group) {
                    if (empty($group['key']) || isset($seen_gkeys[$group['key']])) {
                        continue;
                    }
                    $seen_gkeys[$group['key']] = true;

                    $groups[] = array(
                        'key'       => $group['key'],
                        'title'     => $group['title'],
                        'postId'    => $acf_id,
                        'isOptions' => false,
                        'url'       => add_query_arg(array(
                            'action'  => 'acf_live_drawer_endpoint',
                            'post_id' => $acf_id,
                            'group'   => $group['key'],
                        ), admin_url('admin-post.php')),
                    );

                    if (function_exists('acf_get_fields')) {
                        $fields = acf_get_fields($group);
                        if (is_array($fields)) {
                            foreach ($fields as $f) {
                                self::process_field_entry($f, $acf_id, $fields_map, $group['key'], $group['title']);
                            }
                        }
                    }
                }
            }
        }

        // B. Grupos de ACF Options Pages (ACF Pro / acf_add_options_page) — Header, Footer, Configurações Globais
        if (function_exists('acf_get_options_pages')) {
            $opt_pages = acf_get_options_pages();
            if (!empty($opt_pages) && is_array($opt_pages)) {
                foreach ($opt_pages as $opt_slug => $opt_cfg) {
                    $cap = !empty($opt_cfg['capability']) ? $opt_cfg['capability'] : 'edit_posts';
                    if (!current_user_can($cap)) {
                        continue;
                    }
                    $opt_post_id = !empty($opt_cfg['post_id']) ? (string) $opt_cfg['post_id'] : 'options';
                    $opt_groups  = acf_get_field_groups(array('options_page' => $opt_slug));
                    if (!is_array($opt_groups)) {
                        continue;
                    }

                    foreach ($opt_groups as $og) {
                        if (empty($og['key']) || isset($seen_gkeys[$og['key']])) {
                            continue;
                        }
                        $seen_gkeys[$og['key']] = true;

                        $groups[] = array(
                            'key'       => $og['key'],
                            'title'     => $og['title'],
                            'postId'    => $opt_post_id,
                            'optPage'   => $opt_slug,
                            'isOptions' => true,
                            'url'       => add_query_arg(array(
                                'action'   => 'acf_live_drawer_endpoint',
                                'post_id'  => $opt_post_id,
                                'opt_page' => $opt_slug,
                                'group'    => $og['key'],
                            ), admin_url('admin-post.php')),
                        );

                        if (function_exists('acf_get_fields')) {
                            $o_fields = acf_get_fields($og);
                            if (is_array($o_fields)) {
                                foreach ($o_fields as $f) {
                                    self::process_field_entry($f, $opt_post_id, $fields_map, $og['key'], $og['title'], null, null, null, true);
                                }
                            }
                        }
                    }
                }
            }
        }

        return array(
            'postId' => $acf_id,
            'groups' => $groups,
            'fields' => $fields_map,
        );
    }

    /**
     * Extrai valor textual e URL de qualquer formato de retorno do ACF (Array, ID, URL, WP_Post, WP_Term)
     */
    private static function extract_value_and_url($val, $field_type, $acf_id, $field_name, $is_sub = false)
    {
        $val_string = '';
        $val_url    = '';

        // 1. Imagens e Arquivos (suporta Return Format: Array, ID ou URL!)
        if ($field_type === 'image' || $field_type === 'file') {
            if (is_array($val)) {
                $val_url    = isset($val['url']) ? (string) $val['url'] : '';
                $val_string = isset($val['alt']) && $val['alt'] !== '' ? (string) $val['alt'] : (isset($val['title']) ? (string) $val['title'] : '');
                if (!$val_url && !empty($val['ID'])) {
                    $val_url = wp_get_attachment_url((int) $val['ID']) ?: '';
                }
            } elseif (is_numeric($val) && (int) $val > 0) {
                $att_id     = (int) $val;
                $val_url    = wp_get_attachment_url($att_id) ?: '';
                $val_string = (string) get_post_meta($att_id, '_wp_attachment_image_alt', true);
            } elseif (is_string($val) && $val !== '') {
                $val_url    = $val;
                $val_string = '';
            }

            // Fallback pelo ID bruto salvo no banco caso um filtro externo tenha alterado o retorno
            if (empty($val_url) && !$is_sub && function_exists('get_field')) {
                $raw = get_field($field_name, $acf_id, false);
                if (is_numeric($raw) && (int) $raw > 0) {
                    $val_url = wp_get_attachment_url((int) $raw) ?: '';
                }
            }

            return array($val_string, $val_url);
        }

        // 2. Campo Link (Array com title, url, target ou URL string)
        if ($field_type === 'link') {
            if (is_array($val)) {
                $val_string = isset($val['title']) ? (string) $val['title'] : '';
                $val_url    = isset($val['url']) ? (string) $val['url'] : '';
            } elseif (is_string($val)) {
                $val_url = $val;
            }
            return array($val_string, $val_url);
        }

        // 3. Objetos do WordPress (Post Object, Page Link, Taxonomy, User)
        if ($val instanceof WP_Post) {
            return array((string) $val->post_title, (string) get_permalink($val->ID));
        }
        if ($val instanceof WP_Term) {
            $t_link = get_term_link($val);
            return array((string) $val->name, is_wp_error($t_link) ? '' : (string) $t_link);
        }

        // 4. Select / Radio / Checkbox com Return Format = Both (Array: value, label)
        if (is_array($val)) {
            if (isset($val['label']) && is_scalar($val['label'])) {
                $val_string = (string) $val['label'];
            } elseif (isset($val['title']) && is_scalar($val['title'])) {
                $val_string = (string) $val['title'];
            } elseif (isset($val['value']) && is_scalar($val['value'])) {
                $val_string = (string) $val['value'];
            }
            if (isset($val['url']) && is_scalar($val['url'])) {
                $val_url = (string) $val['url'];
            }
        } elseif (is_bool($val)) {
            $val_string = $val ? '1' : '0';
        } elseif (is_scalar($val)) {
            $val_string = (string) $val;
        }

        // Detecta URLs ou âncoras em campos de texto/url
        if ($val_url === '' && $val_string !== '') {
            $trimmed = trim($val_string);
            if (
                strpos($trimmed, 'http://') === 0 ||
                strpos($trimmed, 'https://') === 0 ||
                (strpos($trimmed, '#') === 0 && strlen($trimmed) > 1) ||
                (strpos($trimmed, '/') === 0 && strlen($trimmed) > 1 && strpos($trimmed, '//') !== 0) ||
                strpos($trimmed, 'mailto:') === 0 ||
                strpos($trimmed, 'tel:') === 0
            ) {
                $val_url = $trimmed;
            }
        }

        return array($val_string, $val_url);
    }

    /**
     * Processa recursivamente qualquer campo ACF Free ou ACF Pro
     */
    private static function process_field_entry(
        $f,
        $acf_id,
        &$fields_map,
        $group_key = '',
        $group_title = '',
        $parent_prefix = null,
        $row_idx = null,
        $row_data = null,
        $is_options = false,
        $layout_name = ''
    ) {
        if (empty($f['type'])) {
            return;
        }

        $type = $f['type'];

        // Ignora campos puramente visuais de layout no admin (Tab, Accordion, Message)
        if ($type === 'tab' || $type === 'accordion' || $type === 'message') {
            return;
        }

        // Suporte a Clone (ACF Pro) sem prefix_name
        if ($type === 'clone' && !empty($f['sub_fields']) && is_array($f['sub_fields'])) {
            foreach ($f['sub_fields'] as $sub) {
                self::process_field_entry($sub, $acf_id, $fields_map, $group_key, $group_title, $parent_prefix, $row_idx, $row_data, $is_options, $layout_name);
            }
            return;
        }

        if (empty($f['name'])) {
            return;
        }

        $name   = $f['name'];
        $is_sub = ($row_data !== null);

        if ($is_sub) {
            $val = is_array($row_data) && array_key_exists($name, $row_data) ? $row_data[$name] : null;
        } else {
            $val = get_field($name, $acf_id);
        }

        // 1. Repeater (ACF Pro)
        if ($type === 'repeater') {
            if (is_array($val) && !empty($f['sub_fields'])) {
                $base_prefix = $parent_prefix !== null && $row_idx !== null ? "{$parent_prefix}_{$row_idx}_{$name}" : $name;
                foreach (array_values($val) as $idx => $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    foreach ($f['sub_fields'] as $sub) {
                        self::process_field_entry($sub, $acf_id, $fields_map, $group_key, $group_title, $base_prefix, $idx, $row, $is_options, $layout_name);
                    }
                }
            }
            return;
        }

        // 2. Flexible Content (ACF Pro)
        if ($type === 'flexible_content') {
            if (is_array($val) && !empty($f['layouts']) && is_array($f['layouts'])) {
                $layouts_by_name = array();
                foreach ($f['layouts'] as $lay) {
                    if (!empty($lay['name'])) {
                        $layouts_by_name[$lay['name']] = $lay;
                    }
                }

                $base_prefix = $parent_prefix !== null && $row_idx !== null ? "{$parent_prefix}_{$row_idx}_{$name}" : $name;
                foreach (array_values($val) as $idx => $row) {
                    if (!is_array($row) || empty($row['acf_fc_layout'])) {
                        continue;
                    }
                    $fc_layout = $row['acf_fc_layout'];
                    if (empty($layouts_by_name[$fc_layout]['sub_fields'])) {
                        continue;
                    }
                    foreach ($layouts_by_name[$fc_layout]['sub_fields'] as $sub) {
                        self::process_field_entry($sub, $acf_id, $fields_map, $group_key, $group_title, $base_prefix, $idx, $row, $is_options, $fc_layout);
                    }
                }
            }
            return;
        }

        // 3. Group Field
        if ($type === 'group') {
            if (is_array($val) && !empty($f['sub_fields'])) {
                $group_prefix = $parent_prefix !== null && $row_idx !== null ? "{$parent_prefix}_{$row_idx}_{$name}" : $name;
                foreach ($f['sub_fields'] as $sub) {
                    self::process_field_entry($sub, $acf_id, $fields_map, $group_key, $group_title, $group_prefix, null, $val, $is_options, $layout_name);
                }
            }
            return;
        }

        // 4. Gallery Field (ACF Pro) — mapeia cada imagem individual da galeria
        if ($type === 'gallery') {
            if (is_array($val)) {
                foreach (array_values($val) as $g_idx => $g_item) {
                    list($g_str, $g_url) = self::extract_value_and_url($g_item, 'image', $acf_id, $name, true);
                    if ($g_url !== '') {
                        $g_key = "{$name}_{$g_idx}";
                        $fields_map[$g_key] = array(
                            'val'          => $g_str,
                            'url'          => $g_url,
                            'type'         => 'image',
                            'label'        => (isset($f['label']) ? $f['label'] : $name) . ' #' . ($g_idx + 1),
                            'key'          => isset($f['key']) ? $f['key'] : '',
                            'group'        => $group_key,
                            'group_title'  => $group_title,
                            'post_id'      => $acf_id,
                            'is_options'   => $is_options,
                            'repeater'     => '',
                            'repeater_row' => '',
                            'layout'       => $layout_name,
                            'sub_name'     => $name,
                        );
                    }
                }
            }
            return;
        }

        // 5. Campos Folha (Texto, Textarea, WYSIWYG, Image, File, Link, URL, Select, Color, Number, True/False, etc.)
        list($val_string, $val_url) = self::extract_value_and_url($val, $type, $acf_id, $name, $is_sub);

        if ($parent_prefix !== null && $row_idx !== null) {
            $map_key = "{$parent_prefix}_{$row_idx}_{$name}";
        } elseif ($parent_prefix !== null) {
            $map_key = "{$parent_prefix}_{$name}";
        } else {
            $map_key = $name;
        }

        $fields_map[$map_key] = array(
            'val'          => $val_string,
            'url'          => $val_url,
            'type'         => $type,
            'label'        => isset($f['label']) ? $f['label'] : $name,
            'key'          => isset($f['key']) ? $f['key'] : '',
            'group'        => $group_key,
            'group_title'  => $group_title,
            'post_id'      => $acf_id,
            'is_options'   => $is_options,
            'repeater'     => ($parent_prefix !== null && $row_idx !== null) ? $parent_prefix : '',
            'repeater_row' => $row_idx !== null ? $row_idx : '',
            'layout'       => $layout_name,
            'sub_name'     => $name,
        );
    }
}
