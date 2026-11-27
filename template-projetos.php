<?php
/**
 * Template Name: Portfólio de Projetos
 * Description: Layout em Lista Horizontal com opção de alternância para Grid 3 colunas, barra de URL nos cards e SEO enriquecido.
 * Padrões: Late Escaping, i18n e Integração ACF.
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();

$lang = function_exists('pll_current_language') ? pll_current_language('slug') : 'pt';

// Resgate dos Campos da Página (Hero) com fallbacks traduzíveis
$hero_title_1 = get_field('portfolio_title_1') ?: abc_tech_tr('Portfólio de');
$hero_title_2 = get_field('portfolio_title_2') ?: abc_tech_tr('Projetos');
$hero_desc    = get_field('portfolio_description') ?: abc_tech_tr('Uma seleção de projetos de alta performance, focados em arquitetura WordPress, otimização técnica de SEO e interfaces conversivas.');

$ui_strings = array(
    'pt' => array(
        'ecom_filter' => 'E-commerce (Shopify / Woo)',
        'ai_filter'   => 'JS / React / IA',
        'stat_1_val'  => '11+',
        'stat_1_lbl'  => 'Cases Documentados',
        'stat_2_val'  => '90 - 100',
        'stat_2_lbl'  => 'Google PageSpeed',
        'stat_3_val'  => '100%',
        'stat_3_lbl'  => 'Código Limpo & Nativo',
        'stat_4_val'  => 'WP · Shopify · IA',
        'stat_4_lbl'  => 'Stack Multidisciplinar',
        'bottom_title'=> 'Precisa de um Desenvolvedor WordPress ou E-commerce para o seu próximo projeto?',
        'bottom_desc' => 'Desenvolvo temas WordPress sob medida do zero, plugins customizados, lojas em Shopify 2.0 e WooCommerce, além de redesign acelerado por IA, manutenção e otimização de Core Web Vitals.',
        'bottom_btn1' => 'Conhecer Todos os Serviços →',
        'bottom_url1' => home_url('/desenvolvedor-wordpress/'),
        'bottom_btn2' => 'Solicitar Orçamento',
        'bottom_url2' => home_url('/contato/'),
    ),
    'en' => array(
        'ecom_filter' => 'E-commerce (Shopify / Woo)',
        'ai_filter'   => 'JS / React / AI',
        'stat_1_val'  => '11+',
        'stat_1_lbl'  => 'Documented Case Studies',
        'stat_2_val'  => '90 - 100',
        'stat_2_lbl'  => 'Google PageSpeed',
        'stat_3_val'  => '100%',
        'stat_3_lbl'  => 'Clean Native Code',
        'stat_4_val'  => 'WP · Shopify · AI',
        'stat_4_lbl'  => 'Full-Cycle Stack',
        'bottom_title'=> 'Looking for a Custom WordPress or E-commerce Developer for your next project?',
        'bottom_desc' => 'I build bespoke WordPress themes from scratch, custom plugins, Shopify 2.0 and WooCommerce stores, AI-accelerated redesigns, ongoing maintenance, and Core Web Vitals optimization.',
        'bottom_btn1' => 'Explore All WordPress Services →',
        'bottom_url1' => home_url('/en/wordpress-developer/'),
        'bottom_btn2' => 'Request a Quote',
        'bottom_url2' => home_url('/en/contact/'),
    ),
    'es' => array(
        'ecom_filter' => 'E-commerce (Shopify / Woo)',
        'ai_filter'   => 'JS / React / IA',
        'stat_1_val'  => '11+',
        'stat_1_lbl'  => 'Casos Documentados',
        'stat_2_val'  => '90 - 100',
        'stat_2_lbl'  => 'Google PageSpeed',
        'stat_3_val'  => '100%',
        'stat_3_lbl'  => 'Código Limpio y Nativo',
        'stat_4_val'  => 'WP · Shopify · IA',
        'stat_4_lbl'  => 'Stack Multidisciplinar',
        'bottom_title'=> '¿Buscas un Desarrollador WordPress o E-commerce para tu próximo proyecto?',
        'bottom_desc' => 'Desarrollo temas WordPress a medida desde cero, plugins personalizados, tiendas en Shopify 2.0 y WooCommerce, rediseño acelerado por IA, mantenimiento y optimización de Core Web Vitals.',
        'bottom_btn1' => 'Ver Todos los Servicios →',
        'bottom_url1' => home_url('/es/desarrollador-wordpress/'),
        'bottom_btn2' => 'Solicitar Presupuesto',
        'bottom_url2' => home_url('/es/contacto/'),
    ),
);
$u = isset($ui_strings[$lang]) ? $ui_strings[$lang] : $ui_strings['pt'];
?>

<div class="page-portfolio">
    
    <section class="projects-hero editable-section reveal-element">
        <?php 
        if (function_exists('abc_tech_edit_section_icon')) {
            abc_tech_edit_section_icon('group_portfolio_page'); 
        }
        ?>
        <div class="container">
            <div class="portfolio-badge reveal-element">
                <span class="portfolio-badge-dot"></span>
                <span>// PORTFOLIO.SHOWCASE</span>
            </div>
            <h1 class="page-title">
                <?php echo esc_html($hero_title_1); ?>
                <span class="text-blue"><?php echo esc_html($hero_title_2); ?></span>
            </h1>
            <p class="page-description">
                <?php echo esc_html($hero_desc); ?>
            </p>

            <!-- Faixa de Métricas de Autoridade do Portfólio -->
            <div class="portfolio-stats-strip reveal-element">
                <div class="portfolio-stat-pill">
                    <span class="stat-val"><?php echo esc_html($u['stat_1_val']); ?></span>
                    <span class="stat-lbl"><?php echo esc_html($u['stat_1_lbl']); ?></span>
                </div>
                <div class="portfolio-stat-pill">
                    <span class="stat-val text-green"><?php echo esc_html($u['stat_2_val']); ?></span>
                    <span class="stat-lbl"><?php echo esc_html($u['stat_2_lbl']); ?></span>
                </div>
                <div class="portfolio-stat-pill">
                    <span class="stat-val"><?php echo esc_html($u['stat_3_val']); ?></span>
                    <span class="stat-lbl"><?php echo esc_html($u['stat_3_lbl']); ?></span>
                </div>
                <div class="portfolio-stat-pill">
                    <span class="stat-val text-orange"><?php echo esc_html($u['stat_4_val']); ?></span>
                    <span class="stat-lbl"><?php echo esc_html($u['stat_4_lbl']); ?></span>
                </div>
            </div>
        </div>
    </section>

    <section class="projects-showcase">
        <div class="container">

            <div class="projects-controls reveal-element">
                <div class="tech-filter-group" role="tablist" aria-label="Filtrar projetos por tecnologia">
                    <button type="button" class="tech-filter-btn is-active" data-filter="all">
                        <?php echo esc_html(abc_tech_tr('Todos')); ?>
                    </button>
                    <button type="button" class="tech-filter-btn" data-filter="wordpress">
                        <?php echo esc_html(abc_tech_tr('WordPress')); ?>
                    </button>
                    <button type="button" class="tech-filter-btn" data-filter="shopify woocommerce ecommerce liquid">
                        <?php echo esc_html($u['ecom_filter']); ?>
                    </button>
                    <button type="button" class="tech-filter-btn" data-filter="php acf">
                        <?php echo esc_html(abc_tech_tr('PHP')); ?> / ACF
                    </button>
                    <button type="button" class="tech-filter-btn" data-filter="javascript react vibe ia ai">
                        <?php echo esc_html($u['ai_filter']); ?>
                    </button>
                    <button type="button" class="tech-filter-btn" data-filter="seo pagespeed">
                        <?php echo esc_html(abc_tech_tr('SEO Técnico')); ?>
                    </button>
                </div>

                <div class="view-toggle-group">
                    <span class="view-label"><?php echo esc_html(abc_tech_tr('Visualização:')); ?></span>
                    <button type="button" id="view-list" class="view-btn is-active" aria-label="<?php echo esc_attr(abc_tech_tr('Ver em Lista')); ?>">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="8" y1="6" x2="21" y2="6"></line>
                            <line x1="8" y1="12" x2="21" y2="12"></line>
                            <line x1="8" y1="18" x2="21" y2="18"></line>
                            <line x1="3" y1="6" x2="3.01" y2="6"></line>
                            <line x1="3" y1="12" x2="3.01" y2="12"></line>
                            <line x1="3" y1="18" x2="3.01" y2="18"></line>
                        </svg>
                    </button>
                    <button type="button" id="view-grid" class="view-btn" aria-label="<?php echo esc_attr(abc_tech_tr('Ver em Grid')); ?>">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="3" width="7" height="7"></rect>
                            <rect x="14" y="3" width="7" height="7"></rect>
                            <rect x="14" y="14" width="7" height="7"></rect>
                            <rect x="3" y="14" width="7" height="7"></rect>
                        </svg>
                    </button>
                </div>
            </div>

            <div id="projects-container" class="modern-project-layout list-view">

                <?php
                $args = array(
                    'post_type'      => 'project',
                    'posts_per_page' => -1,
                    'post_status'    => 'publish',
                    'orderby'        => 'menu_order date',
                    'order'          => 'DESC',
                );

                $project_query = new WP_Query($args);

                if ($project_query->have_posts()) :
                    $count = 0;

                    while ($project_query->have_posts()) : $project_query->the_post();
                        
                        $is_live        = get_field('project_is_live');
                        $live_url       = get_field('project_live_url');
                        $tech_stack     = get_field('project_tech_stack') ?: 'WordPress, PHP 8, CSS3, JavaScript';
                        $project_role   = get_field('project_role') ?: __('WordPress Developer', 'abc-tech'); 
                        $highlights_raw = get_field('project_highlights') ?: __('PageSpeed 90 - 100, LCP < 1.2s, SEO Técnico', 'abc-tech');

                        $live_host = '';
                        if ($live_url) {
                            $parsed_host = wp_parse_url($live_url, PHP_URL_HOST);
                            if ($parsed_host) {
                                $live_host = preg_replace('/^www\./i', '', $parsed_host);
                            }
                        }

                        $terms = get_the_terms(get_the_ID(), 'tech_stack');
                        $tax_names = array();
                        if ($terms && !is_wp_error($terms)) {
                            foreach ($terms as $t) {
                                $tax_names[] = strtolower($t->slug);
                            }
                        }
                        $all_tech_search = strtolower($tech_stack . ' ' . implode(' ', $tax_names) . ' ' . $project_role . ' ' . $highlights_raw . ' ' . get_the_title());

                        $delay = ($count > 0) ? 'style="transition-delay: 0.' . ($count % 4) . 's;"' : '';
                ?>

                        <article class="project-card reveal-element" data-tech="<?php echo esc_attr($all_tech_search); ?>" <?php echo $delay; ?>>
                            <a href="<?php echo esc_url(get_permalink()); ?>" class="project-link">

                                <div class="project-image-wrapper">
                                    <div class="window-header-mini">
                                        <div class="mac-dots">
                                            <span class="dot dot-red"></span>
                                            <span class="dot dot-yellow"></span>
                                            <span class="dot dot-green"></span>
                                        </div>
                                        <div class="window-address-bar">
                                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                            </svg>
                                            <span><?php echo esc_html($live_host ?: sanitize_title(get_the_title()) . '.case'); ?></span>
                                        </div>
                                        <span class="window-case-index">#<?php echo esc_html(str_pad((string) ($count + 1), 2, '0', STR_PAD_LEFT)); ?></span>
                                    </div>

                                    <div class="img-container">
                                        <?php if (has_post_thumbnail()) : ?>
                                            <?php the_post_thumbnail('large', array('class' => 'project-img')); ?>
                                        <?php else: ?>
                                            <img src="<?php echo esc_url(get_template_directory_uri()); ?>/images/placeholder.jpg" alt="<?php the_title_attribute(); ?>" class="project-img">
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="project-content">
                                    <div class="project-content-inner">

                                        <div class="project-meta-top">
                                            <?php if ($is_live) : ?>
                                                <span class="live-indicator"><span class="dot"></span><?php echo esc_html(abc_tech_tr('Live')); ?></span>
                                            <?php endif; ?>
                                            <?php if ($live_host) : ?>
                                                <span class="project-domain-pill"><?php echo esc_html($live_host); ?></span>
                                            <?php endif; ?>
                                            <span class="project-year"><?php echo esc_html(get_the_date('Y')); ?></span>
                                        </div>

                                        <h2 class="project-title"><?php the_title(); ?></h2>

                                        <div class="project-excerpt">
                                            <?php
                                            $raw_text = wp_strip_all_tags(get_the_content());
                                            $raw_text = preg_replace('/^(Table of Contents|Project Overview|The Challenge|Technical Execution|Visão Geral do Projeto|📌 Ficha Técnica)[^\.\!\?]*[\.\!\?]*/iu', '', $raw_text);
                                            $clean_excerpt = has_excerpt() ? wp_trim_words(get_the_excerpt(), 30, '...') : wp_trim_words($raw_text, 28, '...');
                                            echo esc_html(trim($clean_excerpt));
                                            ?>
                                        </div>

                                        <div class="project-specs">

                                            <div class="spec-item">
                                                <span class="spec-label"><?php echo esc_html(abc_tech_tr('Role')); ?></span>
                                                <span class="spec-value token-keyword"><?php echo esc_html($project_role); ?></span>
                                            </div>

                                            <div class="spec-item">
                                                <span class="spec-label"><?php echo esc_html(abc_tech_tr('Highlights')); ?></span>
                                                <?php
                                                $highlights_array = array_filter(array_map('trim', explode(',', $highlights_raw)));
                                                $highlights_json  = htmlspecialchars(wp_json_encode(array_values($highlights_array)), ENT_QUOTES, 'UTF-8');
                                                ?>
                                                <span class="spec-value type-wrap token-string">
                                                    <span class="typing-text" data-words="<?php echo esc_attr($highlights_json); ?>"></span><span class="cursor">|</span>
                                                </span>
                                            </div>

                                        </div>

                                        <div class="project-footer">
                                            <?php if ($tech_stack) : ?>
                                                <div class="tech-stack">
                                                    <?php
                                                    $techs = array_filter(array_map('trim', explode(',', $tech_stack)));
                                                    $techs = array_slice($techs, 0, 5);
                                                    foreach ($techs as $tech) {
                                                        echo '<span class="tech-pill">' . esc_html($tech) . '</span>';
                                                    }
                                                    ?>
                                                </div>
                                            <?php endif; ?>

                                            <span class="btn-view-case">
                                                <?php echo esc_html(abc_tech_tr('Ver Case')); ?>
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <line x1="5" y1="12" x2="19" y2="12"></line>
                                                    <polyline points="12 5 19 12 12 19"></polyline>
                                                </svg>
                                            </span>
                                        </div>

                                    </div>
                                </div>
                            </a>
                        </article>

                    <?php
                        $count++;
                    endwhile;
                    wp_reset_postdata();
                else : ?>
                    <p class="text-white"><?php echo esc_html(abc_tech_tr('Nenhum projeto encontrado.')); ?></p>
                <?php endif; ?>

            </div>

            <!-- Bloco de Conversão & Linkagem Interna SEO no Rodapé do Portfólio -->
            <div class="portfolio-bottom-cta reveal-element">
                <div class="portfolio-bottom-cta-text">
                    <h2><?php echo esc_html($u['bottom_title']); ?></h2>
                    <p><?php echo esc_html($u['bottom_desc']); ?></p>
                </div>
                <div class="portfolio-bottom-cta-actions">
                    <a href="<?php echo esc_url($u['bottom_url1']); ?>" class="btn btn-secondary">
                        <?php echo esc_html($u['bottom_btn1']); ?>
                    </a>
                    <a href="<?php echo esc_url($u['bottom_url2']); ?>" class="btn btn-primary">
                        <?php echo esc_html($u['bottom_btn2']); ?>
                    </a>
                </div>
            </div>

        </div>
    </section>
</div>

<?php get_footer(); ?>
