<?php
/**
 * Template Name: Página de Blog
 * Description: Listagem de artigos técnicos 100% controlada por ACF (campos vazios não são renderizados).
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();

$lang = function_exists('pll_current_language') ? pll_current_language('slug') : 'pt';

$ui_labels = array(
    'pt' => array(
        'cat_default' => 'WordPress & SEO',
        'read_time'   => 'min de leitura',
        'read_btn'    => 'Ler Artigo Completo →',
        'author_by'   => 'Por Allyson Belo // Desenvolvedor WordPress',
        'empty'       => 'Nenhum artigo publicado neste idioma ainda.',
    ),
    'en' => array(
        'cat_default' => 'WordPress & SEO',
        'read_time'   => 'min read',
        'read_btn'    => 'Read Full Article →',
        'author_by'   => 'By Allyson Belo // WordPress Developer',
        'empty'       => 'No articles published in this language yet.',
    ),
    'es' => array(
        'cat_default' => 'WordPress & SEO',
        'read_time'   => 'min de lectura',
        'read_btn'    => 'Leer Artículo Completo →',
        'author_by'   => 'Por Allyson Belo // Desarrollador WordPress',
        'empty'       => 'Aún no hay artículos publicados en este idioma.',
    ),
);
$ui = isset($ui_labels[$lang]) ? $ui_labels[$lang] : $ui_labels['pt'];

// Campos ACF da Página de Blog (sem fallback hardcoded: se vazio, não exibe)
$blog_badge     = get_field('blog_badge');
$blog_title_1   = get_field('blog_title_1');
$blog_title_2   = get_field('blog_title_2');
$blog_desc      = get_field('blog_desc');
$topics_acf     = get_field('blog_topics');
$blog_topics    = $topics_acf ? array_values(array_filter(array_map('trim', preg_split("/\r\n|\n|\r/", $topics_acf)))) : array();

$blog_cta_title = get_field('blog_cta_title');
$blog_cta_desc  = get_field('blog_cta_desc');
$blog_cta_btn1  = get_field('blog_cta_btn1');
$blog_cta_url1  = get_field('blog_cta_url1');
$blog_cta_btn2  = get_field('blog_cta_btn2');
$blog_cta_url2  = get_field('blog_cta_url2');
?>

<div class="page-blog">

    <?php if ($blog_badge || $blog_title_1 || $blog_title_2 || $blog_desc || !empty($blog_topics)) : ?>
        <section class="blog-hero editable-section">
            <?php
            if (function_exists('abc_tech_edit_section_icon')) {
                abc_tech_edit_section_icon('group_blog_page');
            }
            ?>
            <div class="container">
                <?php if ($blog_badge) : ?>
                    <div class="blog-hero-badge reveal-element" data-acf-field="blog_badge">
                        <span class="dot" aria-hidden="true"></span>
                        <span><?php echo esc_html($blog_badge); ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($blog_title_1 || $blog_title_2) : ?>
                    <h1 class="reveal-element">
                        <?php if ($blog_title_1) : ?>
                            <span data-acf-field="blog_title_1"><?php echo esc_html($blog_title_1); ?></span>
                        <?php endif; ?>
                        <?php if ($blog_title_2) : ?>
                            <span class="text-blue" data-acf-field="blog_title_2"><?php echo esc_html($blog_title_2); ?></span>
                        <?php endif; ?>
                    </h1>
                <?php endif; ?>

                <?php if ($blog_desc) : ?>
                    <p class="blog-hero-desc reveal-element" data-acf-field="blog_desc">
                        <?php echo esc_html($blog_desc); ?>
                    </p>
                <?php endif; ?>

                <?php if (!empty($blog_topics)) : ?>
                    <div class="blog-topics-bar reveal-element" data-acf-field="blog_topics">
                        <?php foreach ($blog_topics as $topic) : ?>
                            <span class="blog-topic-pill"><?php echo esc_html($topic); ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <section class="blog-listing-section">
        <div class="container">

            <div class="blog-grid">
                <?php
                $paged = max(1, get_query_var('paged'), get_query_var('page'));
                $post_args = array(
                    'post_type'      => 'post',
                    'post_status'    => 'publish',
                    'posts_per_page' => 12,
                    'paged'          => $paged,
                    'orderby'        => 'date',
                    'order'          => 'DESC',
                );

                $blog_query = new WP_Query($post_args);

                if ($blog_query->have_posts()) :
                    $idx = 0;
                    while ($blog_query->have_posts()) : $blog_query->the_post();
                        $word_count = str_word_count(wp_strip_all_tags(get_the_content()));
                        $read_mins  = max(3, (int) ceil($word_count / 200));
                        $cats       = get_the_category();
                        $cat_name   = (!empty($cats) && !is_wp_error($cats)) ? $cats[0]->name : $ui['cat_default'];
                        $featured_class = ($idx === 0) ? 'is-featured' : '';
                ?>
                        <article class="blog-card <?php echo esc_attr($featured_class); ?> reveal-element">
                            <div class="blog-card-topbar">
                                <div class="mac-dots">
                                    <span class="dot dot-red"></span>
                                    <span class="dot dot-yellow"></span>
                                    <span class="dot dot-green"></span>
                                </div>
                                <div class="blog-card-meta-right">
                                    <span>&gt;_ ARTICLE_0<?php echo esc_html((string) ($idx + 1)); ?></span>
                                    <span>•</span>
                                    <span><?php echo esc_html($read_mins . ' ' . $ui['read_time']); ?></span>
                                </div>
                            </div>

                            <a href="<?php echo esc_url(get_permalink()); ?>" class="blog-card-link">
                                <div class="blog-card-visual">
                                    <?php if (has_post_thumbnail()) : ?>
                                        <?php the_post_thumbnail('large', array('class' => 'blog-card-img')); ?>
                                    <?php else : ?>
                                        <div class="blog-terminal-illustration" aria-hidden="true">
                                            <code>
                                                <span style="color: var(--color-primary);">// wordpress-architecture.php</span><br>
                                                <span style="color: var(--color-secondary);">const</span> cms = <span style="color: var(--color-seo-green);">'WordPress Core'</span>;<br>
                                                <span style="color: var(--color-secondary);">const</span> pageSpeed = <span style="color: var(--color-primary);">'90 - 100'</span>;<br>
                                                <span style="color: var(--color-secondary);">const</span> seo = <span style="color: var(--color-seo-green);">'Technical_JSON_LD'</span>;
                                            </code>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="blog-card-body">
                                    <div>
                                        <div class="blog-card-tags">
                                            <span class="blog-cat-badge"><?php echo esc_html($cat_name); ?></span>
                                            <time class="blog-date" datetime="<?php echo esc_attr(get_the_date('c')); ?>">
                                                <?php echo esc_html(get_the_date()); ?>
                                            </time>
                                        </div>

                                        <h2 class="blog-card-title"><?php the_title(); ?></h2>

                                        <p class="blog-card-excerpt">
                                            <?php
                                            $excerpt = has_excerpt() ? get_the_excerpt() : wp_trim_words(wp_strip_all_tags(get_the_content()), 32, '...');
                                            echo esc_html($excerpt);
                                            ?>
                                        </p>
                                    </div>

                                    <div class="blog-card-footer">
                                        <span class="blog-author-mini"><?php echo esc_html($ui['author_by']); ?></span>
                                        <span class="blog-read-more"><?php echo esc_html($ui['read_btn']); ?></span>
                                    </div>
                                </div>
                            </a>
                        </article>
                <?php
                        $idx++;
                    endwhile;
                    wp_reset_postdata();
                else :
                ?>
                    <p><?php echo esc_html($ui['empty']); ?></p>
                <?php endif; ?>
            </div>

            <?php if ($blog_cta_title || $blog_cta_desc || ($blog_cta_btn1 && $blog_cta_url1) || ($blog_cta_btn2 && $blog_cta_url2)) : ?>
                <!-- CTA de Conversão do Blog (100% ACF) -->
                <div class="portfolio-bottom-cta reveal-element editable-section" style="margin-top: clamp(3rem, 6vw, 4.5rem);">
                    <?php
                    if (function_exists('abc_tech_edit_section_icon')) {
                        abc_tech_edit_section_icon('group_blog_page');
                    }
                    ?>
                    <div class="portfolio-bottom-cta-text">
                        <?php if ($blog_cta_title) : ?>
                            <h2 data-acf-field="blog_cta_title"><?php echo esc_html($blog_cta_title); ?></h2>
                        <?php endif; ?>
                        <?php if ($blog_cta_desc) : ?>
                            <p data-acf-field="blog_cta_desc"><?php echo esc_html($blog_cta_desc); ?></p>
                        <?php endif; ?>
                    </div>
                    <?php if (($blog_cta_btn1 && $blog_cta_url1) || ($blog_cta_btn2 && $blog_cta_url2)) : ?>
                        <div class="portfolio-bottom-cta-actions">
                            <?php if ($blog_cta_btn1 && $blog_cta_url1) : ?>
                                <a href="<?php echo esc_url($blog_cta_url1); ?>" class="btn btn-secondary" data-acf-field="blog_cta_btn1">
                                    <?php echo esc_html($blog_cta_btn1); ?>
                                </a>
                            <?php endif; ?>
                            <?php if ($blog_cta_btn2 && $blog_cta_url2) : ?>
                                <a href="<?php echo esc_url($blog_cta_url2); ?>" class="btn btn-primary" data-acf-field="blog_cta_btn2">
                                    <?php echo esc_html($blog_cta_btn2); ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        </div>
    </section>

</div>

<?php get_footer(); ?>
