<?php
/**
 * Fallback principal do tema: carrega o layout do Blog para listagens de posts e arquivos.
 */

if (!defined('ABSPATH')) {
    exit;
}

include get_template_directory() . '/template-blog.php';
