<?php

/**
 * Configurações e Inicialização do Tema ABC tech.
 * Foco em segurança, escaping, suporte a internacionalização (Polylang) e performance.
 */

if (! defined('ABSPATH')) {
    exit; // Previne acesso direto por segurança
}

function abc_tech_setup()
{
    // Carrega o domínio de texto para tradução (Polylang)
    load_theme_textdomain('abc-tech', get_template_directory() . '/languages');

    register_nav_menus(array(
        'menu-1'      => esc_html__('Primary Menu', 'abc-tech'),
        'footer-menu' => esc_html__('Footer Menu', 'abc-tech'),
    ));

    // Suporte a tags de título nativas do WP (Melhor prática de SEO)
    add_theme_support('title-tag');

    // Suporte a miniaturas de post
    add_theme_support('post-thumbnails');

    // Suporte a Logo Personalizada via Customizer
    add_theme_support('custom-logo', array(
        'height'      => 80,
        'width'       => 240,
        'flex-height' => true,
        'flex-width'  => true,
    ));

    // Suporte a embeds responsivos e alinhamentos largos do Gutenberg
    add_theme_support('responsive-embeds');
    add_theme_support('align-wide');

    // Suporte a HTML5 para elementos mais semânticos
    add_theme_support('html5', array(
        'search-form',
        'comment-form',
        'comment-list',
        'gallery',
        'caption',
        'style',
        'script',
    ));
}
add_action('after_setup_theme', 'abc_tech_setup');

/**
 * Registro Nativo do Custom Post Type "project"
 */
function abc_tech_register_cpts()
{
    if (post_type_exists('project')) {
        return;
    }

    $labels = array(
        'name'               => _x('Projetos', 'Post Type General Name', 'abc-tech'),
        'singular_name'      => _x('Projeto', 'Post Type Singular Name', 'abc-tech'),
        'menu_name'          => __('Projetos', 'abc-tech'),
        'all_items'          => __('Todos os Projetos', 'abc-tech'),
        'add_new_item'       => __('Adicionar Novo Projeto', 'abc-tech'),
        'add_new'            => __('Adicionar Novo', 'abc-tech'),
        'edit_item'          => __('Editar Projeto', 'abc-tech'),
        'update_item'        => __('Atualizar Projeto', 'abc-tech'),
        'view_item'          => __('Ver Projeto', 'abc-tech'),
        'search_items'       => __('Buscar Projeto', 'abc-tech'),
        'not_found'          => __('Nenhum projeto encontrado', 'abc-tech'),
    );
    $args = array(
        'label'              => __('Projeto', 'abc-tech'),
        'labels'             => $labels,
        'supports'           => array('title', 'editor', 'thumbnail', 'excerpt', 'page-attributes'),
        'public'             => true,
        'show_ui'            => true,
        'show_in_menu'       => true,
        'menu_position'      => 5,
        'menu_icon'          => 'dashicons-portfolio',
        'has_archive'        => false,
        'rewrite'            => array('slug' => 'project', 'with_front' => false),
        'show_in_rest'       => true,
        'capability_type'    => 'post',
    );
    register_post_type('project', $args);

    // Registro da Taxonomia "tech_stack" (Categorias de Tecnologia)
    if (!taxonomy_exists('tech_stack')) {
        $tax_labels = array(
            'name'              => _x('Tecnologias', 'taxonomy general name', 'abc-tech'),
            'singular_name'     => _x('Tecnologia', 'taxonomy singular name', 'abc-tech'),
            'search_items'      => __('Buscar Tecnologias', 'abc-tech'),
            'all_items'         => __('Todas as Tecnologias', 'abc-tech'),
            'edit_item'         => __('Editar Tecnologia', 'abc-tech'),
            'update_item'       => __('Atualizar Tecnologia', 'abc-tech'),
            'add_new_item'      => __('Adicionar Nova Tecnologia', 'abc-tech'),
            'new_item_name'     => __('Nome da Nova Tecnologia', 'abc-tech'),
            'menu_name'         => __('Tecnologias', 'abc-tech'),
        );
        register_taxonomy('tech_stack', array('project'), array(
            'hierarchical'      => false,
            'labels'            => $tax_labels,
            'show_ui'           => true,
            'show_admin_column' => true,
            'query_var'         => true,
            'rewrite'           => array('slug' => 'tecnologia'),
            'show_in_rest'      => true,
        ));
    }
}
add_action('init', 'abc_tech_register_cpts', 0);

/**
 * =========================================================================
 * 1. ACF LOCAL JSON (Sincronização Automática via Git)
 * =========================================================================
 */
add_filter('acf/settings/save_json', function ($path) {
    return get_template_directory() . '/acf-json';
});

add_filter('acf/settings/load_json', function ($paths) {
    unset($paths[0]);
    $paths[] = get_template_directory() . '/acf-json';
    return $paths;
});

/**
 * =========================================================================
 * 2. PERFORMANCE & DEFER SCRIPT LOADING
 * =========================================================================
 */

// Adiciona atributo 'defer' aos scripts JS enfileirados pelo tema
function abc_tech_defer_scripts($tag, $handle, $src)
{
    if (is_admin()) return $tag;

    $defer_scripts = array(
        'abc-tech-navigation',
        'abc-tech-animations',
        'abc-tech-typing',
        'abc-tech-projetos-view',
        'abc-tech-typewriter-cards',
    );

    if (in_array($handle, $defer_scripts, true)) {
        return '<script src="' . esc_url($src) . '" id="' . esc_attr($handle) . '-js" defer></script>' . "\n";
    }

    return $tag;
}
add_filter('script_loader_tag', 'abc_tech_defer_scripts', 10, 3);

// Desativa Emojis Nativos do WordPress (Economiza requisições HTTP e bytes no head)
function abc_tech_disable_emojis()
{
    remove_action('wp_head', 'print_emoji_detection_script', 7);
    remove_action('admin_print_scripts', 'print_emoji_detection_script');
    remove_action('wp_print_styles', 'print_emoji_styles');
    remove_action('admin_print_styles', 'print_emoji_styles');
    remove_filter('the_content_feed', 'wp_staticize_emoji');
    remove_filter('comment_text_rss', 'wp_staticize_emoji');
    remove_filter('wp_mail', 'wp_staticize_emoji_for_email');
}
add_action('init', 'abc_tech_disable_emojis');

/**
 * =========================================================================
 * 3. HARDENING DE SEGURANÇA NO WORDPRESS
 * =========================================================================
 */
function abc_tech_security_cleanup()
{
    // Oculta a versão do WordPress
    remove_action('wp_head', 'wp_generator');

    // Desativa XML-RPC (Previne força bruta e ataques amplificados)
    add_filter('xmlrpc_enabled', '__return_false');

    // Limpa links desnecessários no <head>
    remove_action('wp_head', 'rsd_link');
    remove_action('wp_head', 'wlwmanifest_link');
    // Desativa a barra de administração do WordPress no front-end
    add_filter('show_admin_bar', '__return_false');
}
add_action('init', 'abc_tech_security_cleanup');

/**
 * Injeta o Favicon SVG Animado no <head> (Fallback se não houver Ícone de Site definido)
 */
function abc_tech_render_favicon()
{
    if (!has_site_icon()) {
        $favicon_url = get_template_directory_uri() . '/images/favicon.svg';
        echo '<link rel="icon" type="image/svg+xml" href="' . esc_url($favicon_url) . '">' . "\n";
        echo '<link rel="alternate icon" href="' . esc_url($favicon_url) . '">' . "\n";
    }
}
add_action('wp_head', 'abc_tech_render_favicon', 5);

/**
 * =========================================================================
 * 4. SEO TÉCNICO: MARCAÇÃO SCHEMA.ORG (JSON-LD)
 * =========================================================================
 */
function abc_tech_render_schema_org()
{
    $schema = array();
    $lang   = function_exists('pll_current_language') ? pll_current_language('slug') : 'pt';

    if (is_front_page() || is_home() || is_page_template('template-servicos-wordpress.php') || is_page_template('template-sobre.php')) {
        $person_node = array(
            '@type'         => 'Person',
            '@id'           => home_url('/#allyson-belo'),
            'name'          => 'Allyson Belo Cavalcante',
            'alternateName' => 'Allyson Belo',
            'jobTitle'      => ($lang === 'en') ? 'Remote WordPress Developer & Technical SEO Specialist' : (($lang === 'es') ? 'Desarrollador WordPress Remoto y Especialista en SEO Técnico' : 'Desenvolvedor WordPress & Especialista em SEO Técnico'),
            'description'   => ($lang === 'en')
                ? 'WordPress Developer with 5+ years of experience engineering 100% custom themes and plugins (PHP 8+, JavaScript ES6+, ACF Pro, WooCommerce), raising Google PageSpeed from 40 to 90–100 and Semrush Site Health to 90%.'
                : (($lang === 'es')
                    ? 'Desarrollador WordPress con más de 5 años de experiencia creando temas y plugins 100% a medida (PHP 8+, JavaScript ES6+, ACF Pro, WooCommerce), elevando Google PageSpeed de 40 a 90–100 y Semrush Health al 90%.'
                    : 'Desenvolvedor WordPress com mais de 5 anos de experiência na criação de temas e plugins 100% sob medida (PHP 8+, JavaScript ES6+, ACF Pro, WooCommerce), elevando notas do Google PageSpeed de 40 para 90–100 e Semrush Health Score para 90%.'),
            'url'           => home_url('/'),
            'email'         => 'mailto:contato@allysonbelo.com',
            'telephone'     => '+55-83-99822-9897',
            'address'       => array(
                '@type'          => 'PostalAddress',
                'addressLocality'=> 'João Pessoa',
                'addressRegion'  => 'PB',
                'addressCountry' => 'BR',
            ),
            'knowsLanguage' => array('pt-BR', 'en', 'es'),
            'alumniOf'      => array(
                array(
                    '@type' => 'CollegeOrUniversity',
                    'name'  => 'Universidade Anhanguera',
                ),
                array(
                    '@type' => 'CollegeOrUniversity',
                    'name'  => 'Universidade Estácio de Sá',
                ),
            ),
            'sameAs'        => array(
                'https://github.com/allysonbelo',
                'https://www.linkedin.com/in/allysoncavalcante/',
            ),
            'knowsAbout'    => array(
                'WordPress Development',
                'Custom WordPress Themes',
                'Custom WordPress Plugins',
                'PHP 8+',
                'JavaScript (ES6+)',
                'HTML5 & CSS3 / SASS',
                'Advanced Custom Fields (ACF Pro)',
                'Gutenberg Full Site Editing (FSE)',
                'Elementor Pro',
                'WooCommerce',
                'Shopify 2.0',
                'REST API & MySQL',
                'Core Web Vitals Optimization',
                'Technical SEO & Schema Markup',
                'Semrush & Google PageSpeed Insights',
                'Polylang & WPML',
                'Cloudflare & Zero-Downtime Server Migration',
                'Figma to WordPress',
                'Git & GitHub'
            )
        );

        if (is_front_page() || is_home() || is_page_template('template-servicos-wordpress.php')) {
            $service_name = ($lang === 'en') ? 'Custom WordPress Development & Technical SEO' : (($lang === 'es') ? 'Desarrollo WordPress a Medida y SEO Técnico' : 'Desenvolvimento WordPress Sob Medida e SEO Técnico');
            $service_desc = ($lang === 'en')
                ? 'Custom WordPress theme development from scratch, Figma to WordPress conversion, Core Web Vitals optimization, and Technical SEO without bloated page builders.'
                : (($lang === 'es')
                    ? 'Desarrollo de temas WordPress a medida desde cero, conversión de Figma a WordPress, optimización de Core Web Vitals y SEO Técnico sin maquetadores pesados.'
                    : 'Desenvolvimento de temas WordPress sob medida do zero, conversão Figma para WordPress, otimização de Core Web Vitals e SEO Técnico sem page builders pesados.');

            $faq_items = array(
                'pt' => array(
                    array(
                        'q' => 'Por que contratar um desenvolvedor WordPress para criar um tema do zero em vez de usar Elementor ou temas prontos?',
                        'a' => 'Temas prontos e construtores visuais carregam dezenas de arquivos CSS e JavaScript que o seu site não usa, prejudicando o Core Web Vitals e o posicionamento no Google. Um tema WordPress desenvolvido sob medida com PHP, HTML, CSS e JS nativos carrega instantaneamente, é muito mais seguro, não quebra em atualizações e entrega um painel personalizado (via ACF) onde sua equipe edita todo o conteúdo com facilidade.',
                    ),
                    array(
                        'q' => 'Como funciona a conversão de um layout do Figma para WordPress?',
                        'a' => 'Recebo o protótipo no Figma e codifico o tema WordPress linha por linha, aplicando desenvolvimento Mobile-First, responsividade fluida com CSS clamp() e semântica acessível. Todos os textos, imagens, botões e seções ficam integrados a campos editáveis no painel do WordPress, garantindo autonomia total sem risco de desconfigurar o design.',
                    ),
                    array(
                        'q' => 'Você também otimiza e refatora sites WordPress que já estão no ar?',
                        'a' => 'Sim. Realizo auditorias completas de performance e SEO Técnico para identificar gargalos de banco de dados, excesso de plugins, scripts bloqueantes e falhas de semântica, refatorando o tema atual ou migrando para uma arquitetura limpa sem perder o ranqueamento existente.',
                    ),
                    array(
                        'q' => 'O site WordPress entregue já vem otimizado para o Google (SEO Técnico)?',
                        'a' => 'Sim. O SEO Técnico faz parte da fundação do código: hierarquia correta de títulos (H1–H3), HTML5 semântico, dados estruturados Schema.org (JSON-LD), carregamento de fontes locais, imagens otimizadas, compatibilidade total com Rank Math SEO e métricas verdes no Core Web Vitals.',
                    ),
                ),
                'en' => array(
                    array(
                        'q' => 'Why hire a custom WordPress developer instead of using Elementor or pre-made themes?',
                        'a' => 'Pre-made themes and visual page builders load dozens of unused CSS and JavaScript files on every request, hurting Core Web Vitals and organic rankings. A custom WordPress theme built with native PHP, HTML, CSS, and Vanilla JS loads instantaneously, is far more secure, never breaks during updates, and provides a clean ACF-powered admin where your team can easily edit content.',
                    ),
                    array(
                        'q' => 'How does the Figma to WordPress development process work?',
                        'a' => 'I take your Figma design and hand-code a custom WordPress theme line by line using Mobile-First principles, fluid CSS clamp() responsiveness, and accessible semantic markup. Every section, heading, image, and CTA is wired to structured custom fields so your team has full autonomy without breaking the layout.',
                    ),
                    array(
                        'q' => 'Do you optimize or refactor existing WordPress websites?',
                        'a' => 'Yes. I perform comprehensive performance and Technical SEO audits to eliminate database bottlenecks, plugin bloat, render-blocking scripts, and semantic issues — either refactoring your current theme or migrating to a clean custom architecture while preserving your organic rankings.',
                    ),
                    array(
                        'q' => 'Is Technical SEO included in custom WordPress development?',
                        'a' => 'Yes. Technical SEO is built into the code foundation: strict heading hierarchy (H1–H3), semantic HTML5 landmarks, dynamic Schema.org JSON-LD markup, local fonts, optimized images, full Rank Math compatibility, and green Core Web Vitals scores.',
                    ),
                ),
                'es' => array(
                    array(
                        'q' => '¿Por qué contratar a un desarrollador WordPress a medida en lugar de usar Elementor o plantillas prefabricadas?',
                        'a' => 'Las plantillas comerciales y maquetadores visuales cargan decenas de archivos CSS y JavaScript innecesarios, perjudicando los Core Web Vitals y el posicionamiento en Google. Un tema WordPress desarrollado desde cero con PHP, HTML, CSS y JS nativos carga al instante, es mucho más seguro, no se rompe al actualizar y ofrece un panel limpio (con ACF) para editar todo el contenido fácilmente.',
                    ),
                    array(
                        'q' => '¿Cómo funciona la conversión de un diseño de Figma a WordPress?',
                        'a' => 'Recibo el prototipo en Figma y codifico el tema WordPress línea por línea, aplicando desarrollo Mobile-First, responsividad fluida con CSS clamp() y semántica accesible. Todos los textos, imágenes y secciones quedan integrados en campos editables dentro del panel de WordPress.',
                    ),
                    array(
                        'q' => '¿También optimizas y refactorizas sitios WordPress que ya están publicados?',
                        'a' => 'Sí. Realizo auditorías completas de rendimiento y SEO Técnico para eliminar cuellos de botella en base de datos, exceso de plugins y scripts bloqueantes, refactorizando el tema actual o migrando a una arquitectura limpia sin perder el posicionamiento orgánico.',
                    ),
                    array(
                        'q' => '¿El sitio WordPress entregado ya viene optimizado para Google (SEO Técnico)?',
                        'a' => 'Sí. El SEO Técnico es parte de la base del código: jerarquía correcta de encabezados (H1–H3), HTML5 semántico, datos estructurados Schema.org (JSON-LD), fuentes locales, imágenes optimizadas, compatibilidad con Rank Math y métricas verdes en Core Web Vitals.',
                    ),
                ),
            );

            $active_faqs = isset($faq_items[$lang]) ? $faq_items[$lang] : $faq_items['pt'];
            $faq_entities = array();
            foreach ($active_faqs as $f) {
                $faq_entities[] = array(
                    '@type'          => 'Question',
                    'name'           => $f['q'],
                    'acceptedAnswer' => array(
                        '@type' => 'Answer',
                        'text'  => $f['a'],
                    ),
                );
            }

            $schema = array(
                '@context' => 'https://schema.org',
                '@graph'   => array(
                    $person_node,
                    array(
                        '@type'       => 'ProfessionalService',
                        '@id'         => home_url('/#wordpress-development-service'),
                        'name'        => 'Allyson Belo — ' . $service_name,
                        'description' => $service_desc,
                        'url'         => get_permalink() ?: home_url('/'),
                        'provider'    => array('@id' => home_url('/#allyson-belo')),
                        'areaServed'  => array('BR', 'US', 'PT', 'ES'),
                        'serviceType' => array(
                            'Custom WordPress Theme Development',
                            'Figma to WordPress Conversion',
                            'WordPress Core Web Vitals Optimization',
                            'Technical SEO for WordPress'
                        ),
                    ),
                    array(
                        '@type'      => 'FAQPage',
                        '@id'        => (get_permalink() ?: home_url('/')) . '#faq',
                        'mainEntity' => $faq_entities,
                    ),
                ),
            );
        } else {
            $schema = array_merge(array('@context' => 'https://schema.org'), $person_node);
        }
    } elseif (is_page_template('template-projetos.php')) {
        $projs = get_posts(array(
            'post_type'      => 'project',
            'post_status'    => 'publish',
            'posts_per_page' => 15,
            'orderby'        => 'menu_order date',
            'order'          => 'DESC',
        ));
        $item_list = array();
        $pos = 1;
        foreach ($projs as $p) {
            $item_list[] = array(
                '@type'    => 'ListItem',
                'position' => $pos++,
                'name'     => get_the_title($p),
                'url'      => get_permalink($p),
            );
        }
        $schema = array(
            '@context'    => 'https://schema.org',
            '@type'       => 'CollectionPage',
            'name'        => get_the_title() ?: 'Portfólio de Projetos WordPress & E-commerce',
            'description' => get_field('portfolio_description') ?: 'Portfólio de projetos de alta performance em WordPress, temas sob medida, plugins, lojas Shopify 2.0 e WooCommerce e SEO Técnico.',
            'url'         => get_permalink(),
            'mainEntity'  => array(
                '@type'           => 'ItemList',
                'numberOfItems'   => count($item_list),
                'itemListElement' => $item_list,
            ),
        );
    } elseif (is_page_template('template-contato.php')) {
        $schema = array(
            '@context'    => 'https://schema.org',
            '@type'       => 'ContactPage',
            'name'        => get_the_title() ?: 'Contato',
            'description' => get_field('contact_description') ?: 'Entre em contato para orçamentos de projetos WordPress, auditorias de SEO técnico e desenvolvimento sob medida.',
            'url'         => get_permalink(),
        );
    } elseif (is_singular('project')) {
        global $post;
        $live_url = get_field('project_live_url', $post->ID);
        $code_url = get_field('project_code_url', $post->ID);
        $tech_stack = get_field('project_tech_stack', $post->ID);

        $schema = array(
            '@context'          => 'https://schema.org',
            '@type'             => 'SoftwareSourceCode',
            'name'              => get_the_title($post),
            'description'       => get_the_excerpt($post) ?: wp_trim_words(wp_strip_all_tags(get_the_content(null, false, $post)), 25),
            'programmingLanguage' => $tech_stack ?: 'PHP, JavaScript, WordPress',
            'codeRepository'    => $code_url ?: home_url('/'),
            'url'               => get_permalink($post),
        );
    }

    if (!empty($schema)) {
        echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . '</script>' . "\n";
    }
}
add_action('wp_head', 'abc_tech_render_schema_org', 20);

function abc_tech_scripts()
{
    // Versão do tema para cache busting controlado
    $version = '1.0.0';

    // Enfileiramento das folhas de estilo
    wp_enqueue_style('abc-tech-reset', get_template_directory_uri() . '/css/reset.css', array(), $version);
    wp_enqueue_style('abc-tech-fonts', get_template_directory_uri() . '/css/fonts.css', array(), $version);
    $base_css_path   = get_template_directory() . '/css/base.css';
    $base_css_ver    = file_exists($base_css_path) ? filemtime($base_css_path) : $version;
    wp_enqueue_style('abc-tech-base', get_template_directory_uri() . '/css/base.css', array('abc-tech-reset', 'abc-tech-fonts'), $base_css_ver);

    // Arquivos modulares criados anteriormente (com cache busting dinâmico para header)
    $header_css_path = get_template_directory() . '/css/header.css';
    $header_css_ver  = file_exists($header_css_path) ? filemtime($header_css_path) : $version;
    wp_enqueue_style('abc-tech-header', get_template_directory_uri() . '/css/header.css', array('abc-tech-base'), $header_css_ver);
    wp_enqueue_style('abc-tech-footer', get_template_directory_uri() . '/css/footer.css', array('abc-tech-base'), $version);

    // Enfileiramento das seções
    wp_enqueue_style('abc-tech-hero', get_template_directory_uri() . '/css/hero.css', array('abc-tech-base'), $version);
    wp_enqueue_style('abc-tech-stack', get_template_directory_uri() . '/css/stack.css', array('abc-tech-base'), $version);
    $exp_css_path = get_template_directory() . '/css/experience.css';
    $exp_css_ver  = file_exists($exp_css_path) ? filemtime($exp_css_path) : $version;
    wp_enqueue_style('abc-tech-experience', get_template_directory_uri() . '/css/experience.css', array('abc-tech-base'), $exp_css_ver);
    wp_enqueue_style('abc-tech-cta', get_template_directory_uri() . '/css/cta.css', array('abc-tech-base'), $version);
    $proj_css_path = get_template_directory() . '/css/projetos.css';
    $proj_css_ver  = file_exists($proj_css_path) ? filemtime($proj_css_path) : $version;
    wp_enqueue_style('abc-tech-projetos', get_template_directory_uri() . '/css/projetos.css', array('abc-tech-base'), $proj_css_ver);

    if (is_front_page() || is_home() || is_page_template('template-servicos-wordpress.php')) {
        $srv_css_path = get_template_directory() . '/css/servicos-wordpress.css';
        $srv_css_ver  = file_exists($srv_css_path) ? filemtime($srv_css_path) : $version;
        wp_enqueue_style('abc-tech-servicos-wp', get_template_directory_uri() . '/css/servicos-wordpress.css', array('abc-tech-base'), $srv_css_ver);
    }

    if (is_page_template('template-blog.php') || is_singular('post') || is_home() || is_category() || is_tag()) {
        $blog_css_path = get_template_directory() . '/css/blog.css';
        $blog_css_ver  = file_exists($blog_css_path) ? filemtime($blog_css_path) : $version;
        wp_enqueue_style('abc-tech-blog', get_template_directory_uri() . '/css/blog.css', array('abc-tech-base'), $blog_css_ver);
    }

    if (is_singular('post')) {
        $copy_js_path = get_template_directory() . '/js/code-copy.js';
        $copy_js_ver  = file_exists($copy_js_path) ? filemtime($copy_js_path) : $version;
        wp_enqueue_script('abc-tech-code-copy', get_template_directory_uri() . '/js/code-copy.js', array(), $copy_js_ver, true);

        $cur_lang = function_exists('pll_current_language') ? pll_current_language('slug') : 'pt';
        $copy_i18n = array(
            'pt' => array('copy' => 'Copiar', 'copied' => 'Copiado!',  'aria' => 'Copiar código para a área de transferência'),
            'en' => array('copy' => 'Copy',   'copied' => 'Copied!',   'aria' => 'Copy code to clipboard'),
            'es' => array('copy' => 'Copiar', 'copied' => '¡Copiado!', 'aria' => 'Copiar código al portapapeles'),
        );
        wp_localize_script('abc-tech-code-copy', 'abcCodeCopy', isset($copy_i18n[$cur_lang]) ? $copy_i18n[$cur_lang] : $copy_i18n['pt']);
    }

    if (is_singular('project')) {
        // CORRIGIDO: Nome do arquivo agora bate com o que está na pasta css/ (single-projeto.css)
        $css_path = get_template_directory() . '/css/single-projeto.css';

        // Blindagem: Só lê a data se o arquivo realmente existir no disco
        if (file_exists($css_path)) {
            $versao_css = filemtime($css_path);
        } else {
            $versao_css = '1.0.fallback-' . time();
        }

        // CORRIGIDO: URL do arquivo corrigida e adicionada a dependência do 'abc-tech-base'
        wp_enqueue_style('abc-tech-single-project', get_template_directory_uri() . '/css/single-projeto.css', array('abc-tech-base'), $versao_css, 'all');
    }

    // Carrega o CSS apenas se a página estiver usando o template de contato
    if (is_page_template('template-contato.php')) {
        $css_path = get_template_directory() . '/css/contato.css';

        if (file_exists($css_path)) {
            $versao_css = filemtime($css_path);
        } else {
            $versao_css = '1.0.fallback-' . time();
        }

        wp_enqueue_style('abc-tech-contato', get_template_directory_uri() . '/css/contato.css', array('abc-tech-base'), $versao_css, 'all');

        $modal_js_path = get_template_directory() . '/js/contact-modal.js';
        $modal_js_ver  = file_exists($modal_js_path) ? filemtime($modal_js_path) : $version;
        wp_enqueue_script('abc-tech-contact-modal', get_template_directory_uri() . '/js/contact-modal.js', array(), $modal_js_ver, true);
    }

    // Carrega o CSS específico para a página 404
    if (is_404()) {
        $css_path = get_template_directory() . '/css/404.css';

        if (file_exists($css_path)) {
            $versao_css = filemtime($css_path);
        } else {
            $versao_css = '1.0.fallback-' . time();
        }

        wp_enqueue_style('abc-tech-404', get_template_directory_uri() . '/css/404.css', array('abc-tech-base'), $versao_css, 'all');
    }

    // Carrega o CSS apenas se a página estiver usando o template "Sobre"
    if (is_page_template('template-sobre.php')) {
        $css_path = get_template_directory() . '/css/sobre.css';

        if (file_exists($css_path)) {
            $versao_css = filemtime($css_path);
        } else {
            $versao_css = '1.0.fallback-' . time();
        }

        wp_enqueue_style('abc-tech-sobre', get_template_directory_uri() . '/css/sobre.css', array('abc-tech-base'), $versao_css, 'all');
    }

    // Arquivo style.css principal (com cache busting dinâmico)
    $style_css_path = get_stylesheet_directory() . '/style.css';
    $style_css_ver  = file_exists($style_css_path) ? filemtime($style_css_path) : $version;
    wp_enqueue_style('abc-tech-style', get_stylesheet_uri(), array('abc-tech-base'), $style_css_ver);

    // Enfileiramento do JavaScript Modular (carregado no footer, com cache busting para navigation)
    $nav_js_path = get_template_directory() . '/js/navigation.js';
    $nav_js_ver  = file_exists($nav_js_path) ? filemtime($nav_js_path) : $version;
    wp_enqueue_script('abc-tech-navigation', get_template_directory_uri() . '/js/navigation.js', array(), $nav_js_ver, true);
    $anim_js_path = get_template_directory() . '/js/animations.js';
    $anim_js_ver  = file_exists($anim_js_path) ? filemtime($anim_js_path) : $version;
    wp_enqueue_script('abc-tech-animations', get_template_directory_uri() . '/js/animations.js', array(), $anim_js_ver, true);
    wp_enqueue_script('abc-tech-typing', get_template_directory_uri() . '/js/typing-hero.js', array(), $version, true);
    $proj_js_path = get_template_directory() . '/js/projetos-view.js';
    $proj_js_ver  = file_exists($proj_js_path) ? filemtime($proj_js_path) : $version;
    wp_enqueue_script('abc-tech-projetos-view', get_template_directory_uri() . '/js/projetos-view.js', array(), $proj_js_ver, true);
    wp_enqueue_script('abc-tech-typewriter-cards', get_template_directory_uri() . '/js/typewriter-cards.js', array(), $version, true);
}
add_action('wp_enqueue_scripts', 'abc_tech_scripts');

// =========================================================================
// Ícone de Edição Contextual ACF no Frontend (Apenas para Admins)
// =========================================================================

// 1. Adicionar Página de Opções do ACF (Para o Header, Footer, Contactos Globais)
if (function_exists('acf_add_options_page')) {
    acf_add_options_page(array(
        'page_title'    => 'Opções do Tema',
        'menu_title'    => 'Opções do Tema',
        'menu_slug'     => 'opcoes-tema',
        'capability'    => 'edit_posts',
        'redirect'      => false,
        'icon_url'      => 'dashicons-admin-generic', // Ícone de engrenagem
    ));
}

// 2. Função para exibir o ícone no front-end
if (!function_exists('abc_tech_edit_section_icon')) {
    function abc_tech_edit_section_icon($acf_target, $page_id = null, $custom_label = null)
    {
        // Só exibe se o utilizador tiver permissão para editar
        if (!current_user_can('edit_posts')) return;

        $edit_url = '';

        // Verifica se estamos a apontar para a Página de Opções
        if ($page_id === 'option' || $page_id === 'options') {
            $edit_url = admin_url('admin.php?page=opcoes-tema') . '&acf_focus=' . $acf_target;
        } else {
            // Se não for passado um ID, tenta usar o post atual
            if (!$page_id) {
                global $post;
                $page_id = isset($post->ID) ? $post->ID : false;
            }

            if (!$page_id) return;

            // Cria o link de edição do post com o parâmetro de foco
            $edit_url = html_entity_decode(get_edit_post_link($page_id)) . '&acf_focus=' . $acf_target;
        }

        // Mapeamento amigável e i18n para os grupos de campos ACF
        $target_labels = array(
            'group_hero_section'        => __('Editar Hero', 'abc-theme'),
            'group_tech_stack_section'  => __('Editar Stack', 'abc-theme'),
            'group_experience_section'  => __('Editar Experiência', 'abc-theme'),
            'group_cta_section'         => __('Editar CTA', 'abc-theme'),
            'group_about_hero'          => __('Editar Apresentação', 'abc-theme'),
            'group_about_edu'           => __('Editar Formação', 'abc-theme'),
            'group_about_metrics'       => __('Editar Métricas', 'abc-theme'),
            'group_portfolio_page'          => __('Editar Projetos', 'abc-theme'),
            'group_contact_page'            => __('Editar Contato', 'abc-theme'),
            'group_services_faq_section'    => __('Editar Serviços & FAQ', 'abc-theme'),
            'group_service_landing_page'    => __('Editar Página Serviços WP', 'abc-theme'),
            'group_blog_page'               => __('Editar Blog', 'abc-theme'),
        );

        if (!empty($custom_label)) {
            $label_text = $custom_label;
        } elseif (isset($target_labels[$acf_target])) {
            $label_text = $target_labels[$acf_target];
        } else {
            $clean_slug = str_replace(array('group_', '_section', '_page', '_'), array('', '', '', ' '), $acf_target);
            $label_text = sprintf(__('Editar %s', 'abc-theme'), ucwords($clean_slug));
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

// Suporte para delimitação visual da seção ao passar o mouse sobre o botão (fallback JS além de CSS :has)
add_action('wp_footer', 'abc_tech_acf_edit_hover_script');
function abc_tech_acf_edit_hover_script()
{
    if (!current_user_can('edit_posts')) return;
    ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        var editIcons = document.querySelectorAll('.abc_tech-acf-edit-icon');
        editIcons.forEach(function(icon) {
            var section = icon.closest('.editable-section');
            if (!section) return;
            icon.addEventListener('mouseenter', function() {
                section.classList.add('is-editing-hover');
            });
            icon.addEventListener('mouseleave', function() {
                section.classList.remove('is-editing-hover');
            });
        });
    });
    </script>
    <?php
}

// 3. Script para fechar blocos e fazer scroll/destaque no painel do WordPress
add_action('admin_footer', 'abc_tech_acf_highlight_script');
function abc_tech_acf_highlight_script()
{
    // Impede a execução do script dentro do painel de construção do próprio ACF
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if ( $screen && $screen->post_type === 'acf-field-group' ) {
        return;
    }

    $focus = isset($_GET['acf_focus']) ? sanitize_text_field($_GET['acf_focus']) : '';
?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            
            if (document.body.classList.contains('post-type-acf-field-group')) return;

            // =========================================================================
            // 1. FUNÇÕES AUXILIARES DE ESTILO
            // =========================================================================
            
            // Limpa o destaque de TODOS os blocos e campos
            function clearAllActiveStyles() {
                const allBlocks = document.querySelectorAll('.postbox.acf-postbox, .acf-field');
                allBlocks.forEach(block => {
                    block.classList.remove('abc-tech-active-block');
                    block.style.backgroundColor = '';
                    block.style.borderLeft = '';
                });
            }

            // Aplica o estilo Laranja
            function applyActiveStyles(element) {
                element.style.backgroundColor = 'rgba(249, 160, 69, 0.05)';
                element.style.borderLeft = '4px solid rgb(249 160 69)';
            }


            // =========================================================================
            // 2. LÓGICA DE REDIRECIONAMENTO E PISCAR (Vindo do Frontend)
            // =========================================================================
            const focusName = "<?php echo esc_js($focus); ?>";
            
            function applyAcfFocus() {
                if (!focusName) return false;
                const acfMetaboxes = document.querySelectorAll('.postbox.acf-postbox');
                acfMetaboxes.forEach(box => box.classList.add('closed'));

                const targetElement = document.querySelector('[data-name="' + focusName + '"]') || document.getElementById('acf-' + focusName);
                if (targetElement) {
                    const metabox = targetElement.closest('.postbox');
                    if (metabox) {
                        metabox.classList.add('abc-focused-metabox');
                        document.body.classList.add('has-acf-drawer-focus');
                        metabox.classList.remove('closed');
                        const toggleBtn = metabox.querySelector('.handlediv');
                        if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'true');
                    }

                    setTimeout(() => {
                        targetElement.scrollIntoView({ behavior: 'smooth', block: 'center' });

                        let isHighlight = false;
                        let blinks = 0;
                        const originalBg = targetElement.style.backgroundColor;
                        targetElement.style.transition = 'background-color 0.3s ease, border-left 0.3s ease';

                        const blinkInterval = setInterval(() => {
                            targetElement.style.backgroundColor = isHighlight ? originalBg : 'rgb(249 160 69)';
                            isHighlight = !isHighlight;
                            blinks++;

                            if (blinks >= 6) {
                                clearInterval(blinkInterval);
                                clearAllActiveStyles(); 
                                targetElement.classList.add('abc-tech-active-block');
                                applyActiveStyles(targetElement);
                            }
                        }, 300);
                    }, 150);
                    return true;
                }
                return false;
            }

            if (focusName) {
                if (!applyAcfFocus()) {
                    let attempts = 0;
                    const focusInterval = setInterval(function() {
                        attempts++;
                        if (applyAcfFocus() || attempts > 25) {
                            clearInterval(focusInterval);
                        }
                    }, 120);
                }
            }

            // =========================================================================
            // 3. LÓGICA DE FOCO ATIVO GERAL (Cliques e Teclado no Painel)
            // =========================================================================
            const adminContent = document.getElementById('wpcontent');
            if (adminContent) {
                
                function handleSectionActivation(e) {
                    const targetSection = e.target.closest('.postbox.acf-postbox');
                    
                    if (targetSection) {
                        if (targetSection.classList.contains('abc-tech-active-block')) return;

                        clearAllActiveStyles();

                        targetSection.classList.add('abc-tech-active-block');
                        targetSection.style.transition = 'background-color 0.3s ease, border-left 0.3s ease';
                        applyActiveStyles(targetSection);
                    }
                }

                adminContent.addEventListener('click', handleSectionActivation);
                adminContent.addEventListener('focusin', handleSectionActivation);
            }

        });
    </script>
<?php
}

/**
 * =========================================================================
 * REGISTRO DE STRINGS DO TEMA NO POLYLANG (Painel Idiomas -> Traduções)
 * =========================================================================
 */
function abc_tech_register_polylang_strings()
{
    if (!function_exists('pll_register_string')) {
        return;
    }

    // Grupo: Portfólio & Filtros
    pll_register_string('Portfolio Filters', 'Portfólio de', 'abc-tech');
    pll_register_string('Portfolio Filters', 'Projetos', 'abc-tech');
    pll_register_string('Portfolio Filters', 'Uma seleção de projetos de alta performance, focados em arquitetura WordPress, otimização técnica de SEO e interfaces conversivas.', 'abc-tech');
    pll_register_string('Portfolio Filters', 'Todos', 'abc-tech');
    pll_register_string('Portfolio Filters', 'WordPress', 'abc-tech');
    pll_register_string('Portfolio Filters', 'PHP', 'abc-tech');
    pll_register_string('Portfolio Filters', 'JavaScript / React', 'abc-tech');
    pll_register_string('Portfolio Filters', 'SEO Técnico', 'abc-tech');
    pll_register_string('Portfolio Filters', 'Visualização:', 'abc-tech');
    pll_register_string('Portfolio Filters', 'Ver em Lista', 'abc-tech');
    pll_register_string('Portfolio Filters', 'Ver em Grid', 'abc-tech');
    pll_register_string('Portfolio Filters', 'Live', 'abc-tech');
    pll_register_string('Portfolio Filters', 'Role', 'abc-tech');
    pll_register_string('Portfolio Filters', 'Highlights', 'abc-tech');
    pll_register_string('Portfolio Filters', 'Ver Case', 'abc-tech');
    pll_register_string('Portfolio Filters', 'Nenhum projeto encontrado.', 'abc-tech');
    pll_register_string('Portfolio Filters', 'Voltar ao topo', 'abc-tech');

    // Grupo: General UI
    pll_register_string('General UI', 'Pular para o conteúdo principal', 'abc-tech');
    pll_register_string('General UI', 'Abrir menu', 'abc-tech');
    pll_register_string('General UI', 'Vamos Conversar', 'abc-tech');
    pll_register_string('General UI', 'Fale Conosco', 'abc-tech');
    pll_register_string('General UI', 'Entre em Contato', 'abc-tech');
    pll_register_string('General UI', 'Todos os direitos reservados.', 'abc-tech');

    // Grupo: Contact Success Modal
    pll_register_string('Contact Modal', 'TRANSMISSÃO CONCLUÍDA COM SUCESSO', 'abc-tech');
    pll_register_string('Contact Modal', 'Solicitação Enviada com Sucesso!', 'abc-tech');
    pll_register_string('Contact Modal', 'Seus dados foram criptografados e entregues diretamente ao meu terminal de trabalho. Analisarei suas especificações e retornarei com uma proposta técnica em até 24 horas úteis.', 'abc-tech');
    pll_register_string('Contact Modal', 'STATUS DA CONEXÃO', 'abc-tech');
    pll_register_string('Contact Modal', 'RECEBIDO NO TERMINAL', 'abc-tech');
    pll_register_string('Contact Modal', 'SLA DE RESPOSTA', 'abc-tech');
    pll_register_string('Contact Modal', '≤ 24 HORAS ÚTEIS', 'abc-tech');
    pll_register_string('Contact Modal', 'PROTOCOLO DE SEGURANÇA', 'abc-tech');
    pll_register_string('Contact Modal', 'Concluir Protocolo →', 'abc-tech');
}
add_action('init', 'abc_tech_register_polylang_strings');

/**
 * Função Auxiliar de Tradução compatível com Polylang e gettext
 */
function abc_tech_tr($string)
{
    if (function_exists('pll__')) {
        return pll__($string);
    }
    return __($string, 'abc-tech');
}

/**
 * =========================================================================
 * GOOGLE ANALYTICS (GA4) INTEGRATION
 * =========================================================================
 */
function abc_tech_render_google_analytics()
{
?>
    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-SMCL9RD6WX"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());

      gtag('config', 'G-SMCL9RD6WX');
    </script>
<?php
}
add_action('wp_head', 'abc_tech_render_google_analytics', 1);

/**
 * =========================================================================
 * AGENT DISCOVERY & AI READINESS
 * =========================================================================
 */
require_once get_template_directory() . '/inc/agent-discovery.php';

/**
 * =========================================================================
 * GERENCIADOR DE LICENÇAS (SERVIDOR)
 * =========================================================================
 */
require_once get_template_directory() . '/inc/license-manager.php';

/**
 * =========================================================================
 * PROTEÇÃO ANTI-SPAM (CONTACT FORM 7)
 * =========================================================================
 */
require_once get_template_directory() . '/inc/spam-protection.php';

/**
 * =========================================================================
 * TELA DE LOGIN PERSONALIZADA (TERMINAL)
 * =========================================================================
 */
require_once get_template_directory() . '/inc/custom-login.php';


