<?php
/**
 * Módulo: Field Mapper (Mapeamento Seguro e Não Invasivo de Campos ACF)
 * 
 * Coleta a estrutura de campos e valores da página atual de forma 100% segura,
 * sem modificar o retorno PHP de get_field() ou quebrar o esc_html() dos temas.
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
     * Retorna a lista de grupos de campos e seus campos configurados para o post
     */
    public static function get_page_field_data($post_id = 0)
    {
        if (!$post_id) {
            $post_id = get_the_ID();
        }

        if (!$post_id || !function_exists('acf_get_field_groups')) {
            return array(
                'groups' => array(),
                'fields' => array(),
            );
        }

        $raw_groups = acf_get_field_groups(array('post_id' => $post_id));
        $groups     = array();
        $fields_map = array();

        if (is_array($raw_groups)) {
            foreach ($raw_groups as $group) {
                $groups[] = array(
                    'key'   => $group['key'],
                    'title' => $group['title'],
                    'url'   => admin_url('admin-post.php?action=acf_live_drawer_endpoint&post_id=' . $post_id . '&group=' . $group['key']),
                );

                if (function_exists('acf_get_fields')) {
                    $fields = acf_get_fields($group);
                    if (is_array($fields)) {
                        foreach ($fields as $f) {
                            self::process_field_entry($f, $post_id, $fields_map, $group['key']);
                        }
                    }
                }
            }
        }

        return array(
            'groups' => $groups,
            'fields' => $fields_map,
        );
    }

    /**
     * Extrai metadados completos de um campo ACF de forma recursiva e segura
     */
    private static function process_field_entry($f, $post_id, &$fields_map, $group_key = '', $parent_repeater = null, $row_idx = null, $row_data = null)
    {
        if (empty($f['name'])) {
            return;
        }

        $name = $f['name'];

        if ($parent_repeater !== null && $row_data !== null) {
            $val = isset($row_data[$name]) ? $row_data[$name] : null;
        } else {
            $val = get_field($name, $post_id);
        }

        $val_string = '';
        $val_url    = '';

        if (is_string($val) || is_numeric($val)) {
            $val_string = (string)$val;
        } elseif (is_array($val)) {
            if (isset($val['title'])) {
                $val_string = (string)$val['title'];
            }
            if (isset($val['url'])) {
                $val_url = (string)$val['url'];
            }
        } elseif (is_numeric($val) && (isset($f['type']) && ($f['type'] === 'image' || $f['type'] === 'file'))) {
            $val_url = wp_get_attachment_url($val) ?: '';
        }

        // Se o valor for uma URL ou âncora, define também val_url
        if (empty($val_url) && !empty($val_string)) {
            $trimmed = trim($val_string);
            if (strpos($trimmed, 'http://') === 0 || strpos($trimmed, 'https://') === 0 || (strpos($trimmed, '#') === 0 && strlen($trimmed) > 1) || (strpos($trimmed, '/') === 0 && strlen($trimmed) > 1)) {
                $val_url = $trimmed;
            }
        }

        $map_key = $name;
        if ($parent_repeater !== null && $row_idx !== null) {
            $map_key = "{$parent_repeater}_{$row_idx}_{$name}";
        }

        $fields_map[$map_key] = array(
            'val'          => $val_string,
            'url'          => $val_url,
            'type'         => isset($f['type']) ? $f['type'] : 'text',
            'label'        => isset($f['label']) ? $f['label'] : $name,
            'key'          => isset($f['key']) ? $f['key'] : '',
            'group'        => $group_key,
            'repeater'     => $parent_repeater ?: '',
            'repeater_row' => $row_idx !== null ? $row_idx : '',
            'sub_name'     => $name,
        );

        // Suporte avançado a Repetidores (Repeater Fields)
        if (isset($f['type']) && $f['type'] === 'repeater' && is_array($val) && !empty($f['sub_fields'])) {
            foreach ($val as $idx => $row) {
                if (!is_array($row)) continue;
                foreach ($f['sub_fields'] as $sub) {
                    self::process_field_entry($sub, $post_id, $fields_map, $group_key, $name, $idx, $row);
                }
            }
            return;
        }

        // Suporte a Grupos (Group Fields)
        if (isset($f['type']) && $f['type'] === 'group' && is_array($val) && !empty($f['sub_fields'])) {
            foreach ($f['sub_fields'] as $sub) {
                self::process_field_entry($sub, $post_id, $fields_map, $group_key, null, null, $val);
            }
            return;
        }

        // Suporte genérico a subfields (clones, flexible content)
        if (!empty($f['sub_fields']) && is_array($f['sub_fields'])) {
            foreach ($f['sub_fields'] as $sub) {
                self::process_field_entry($sub, $post_id, $fields_map, $group_key);
            }
        }
    }
}
