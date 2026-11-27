<?php
/**
 * Template para exibição de artigos individuais do Blog (single post)
 * Estética Terminal / Cyberpunk Glassmorphism com foco em legibilidade, E-E-A-T e conversão.
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();

$lang = function_exists('pll_current_language') ? pll_current_language('slug') : 'pt';

$single_ui = array(
    'pt' => array(
        'home'         => 'Home',
        'blog'         => 'Blog',
        'blog_url'     => home_url('/blog/'),
        'read_time'    => 'min de leitura',
        'author_badge' => '// AUTOR & CONSULTORIA TÉCNICA WORDPRESS',
        'author_role'  => 'Allyson Belo — Desenvolvedor WordPress & Especialista em SEO Técnico',
        'author_bio'   => 'Precisa desenvolver um tema WordPress sob medida, criar plugins customizados, otimizar o Core Web Vitals (PageSpeed 90 - 100) ou realizar manutenção técnica no seu site?',
        'btn_service'  => 'Conhecer Serviços WordPress →',
        'url_service'  => home_url('/desenvolvedor-wordpress/'),
        'btn_contact'  => 'Solicitar Orçamento',
        'url_contact'  => home_url('/contato/'),
    ),
    'en' => array(
        'home'         => 'Home',
        'blog'         => 'Blog',
        'blog_url'     => home_url('/en/blog-en/'),
        'read_time'    => 'min read',
        'author_badge' => '// AUTHOR & WORDPRESS TECHNICAL CONSULTING',
        'author_role'  => 'Allyson Belo — Custom WordPress Developer & Technical SEO Specialist',
        'author_bio'   => 'Need a bespoke WordPress theme from scratch, custom plugins, Core Web Vitals optimization (90 - 100 PageSpeed), or ongoing technical maintenance?',
        'btn_service'  => 'View WordPress Services →',
        'url_service'  => home_url('/en/wordpress-developer/'),
        'btn_contact'  => 'Request a Quote',
        'url_contact'  => home_url('/en/contact/'),
    ),
    'es' => array(
        'home'         => 'Inicio',
        'blog'         => 'Blog',
        'blog_url'     => home_url('/es/blog-es/'),
        'read_time'    => 'min de lectura',
        'author_badge' => '// AUTOR Y CONSULTORÍA TÉCNICA WORDPRESS',
        'author_role'  => 'Allyson Belo — Desarrollador WordPress & Especialista en SEO Técnico',
        'author_bio'   => '¿Necesitas desarrollar un tema WordPress a medida, crear plugins personalizados, optimizar Core Web Vitals (PageSpeed 90 - 100) o mantenimiento técnico?',
        'btn_service'  => 'Ver Servicios WordPress →',
        'url_service'  => home_url('/es/desarrollador-wordpress/'),
        'btn_contact'  => 'Solicitar Presupuesto',
        'url_contact'  => home_url('/es/contacto/'),
    ),
);

$s = isset($single_ui[$lang]) ? $single_ui[$lang] : $single_ui['pt'];
?>

<div class="blog-single-wrapper">
    <div class="container">
        <?php while (have_posts()) : the_post();
            $word_count = str_word_count(wp_strip_all_tags(get_the_content()));
            $read_mins  = max(3, (int) ceil($word_count / 200));
            $cats       = get_the_category();
            $cat_name   = (!empty($cats) && !is_wp_error($cats)) ? $cats[0]->name : 'WordPress & SEO';
        ?>

            <nav class="blog-breadcrumbs" aria-label="Breadcrumb">
                <a href="<?php echo esc_url(home_url('/')); ?>"><?php echo esc_html($s['home']); ?></a>
                <span>/</span>
                <a href="<?php echo esc_url($s['blog_url']); ?>"><?php echo esc_html($s['blog']); ?></a>
                <span>/</span>
                <span><?php the_title(); ?></span>
            </nav>

            <article id="post-<?php the_ID(); ?>" <?php post_class('blog-single-shell'); ?>>
                <div class="blog-single-topbar">
                    <div class="mac-dots">
                        <span class="dot dot-red"></span>
                        <span class="dot dot-yellow"></span>
                        <span class="dot dot-green"></span>
                    </div>
                    <div class="blog-card-meta-right">
                        <span>&gt;_ TECHNICAL_ARTICLE // <?php echo esc_html($read_mins . ' ' . $s['read_time']); ?></span>
                    </div>
                </div>

                <header class="blog-single-header">
                    <div class="blog-single-meta">
                        <span class="blog-cat-badge"><?php echo esc_html($cat_name); ?></span>
                        <time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date()); ?></time>
                        <span>•</span>
                        <span><?php echo esc_html($s['author_role']); ?></span>
                    </div>

                    <h1 class="blog-single-title"><?php the_title(); ?></h1>
                </header>

                <?php if (has_post_thumbnail()) : ?>
                    <figure class="blog-single-featured">
                        <?php the_post_thumbnail('full', array('class' => 'blog-single-featured-img')); ?>
                    </figure>
                <?php endif; ?>

                <div class="blog-single-content">
                    <?php the_content(); ?>
                </div>

                <footer class="blog-single-author-box">
                    <span class="blog-author-eyebrow">
                        <span class="dot" aria-hidden="true"></span>
                        <?php echo esc_html($s['author_badge']); ?>
                    </span>
                    <h3 class="blog-author-title"><?php echo esc_html($s['author_role']); ?></h3>
                    <p class="blog-author-desc"><?php echo esc_html($s['author_bio']); ?></p>
                    <div class="blog-author-actions">
                        <a href="<?php echo esc_url($s['url_contact']); ?>" class="btn btn-primary">
                            <?php echo esc_html($s['btn_contact']); ?>
                        </a>
                        <a href="<?php echo esc_url($s['url_service']); ?>" class="btn btn-secondary">
                            <?php echo esc_html($s['btn_service']); ?>
                        </a>
                    </div>
                </footer>
            </article>

        <?php endwhile; ?>
    </div>
</div>

<?php get_footer(); ?>
