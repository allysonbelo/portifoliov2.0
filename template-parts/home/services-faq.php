<?php
/**
 * Template Part: Serviços de Desenvolvimento WordPress, E-commerce, IA & FAQ (Home + Página de Serviços)
 * 100% controlado via ACF: se um campo ou card ficar vazio no painel, não é exibido.
 */

if (!defined('ABSPATH')) {
    exit;
}

$srv_eyebrow         = get_field('srv_eyebrow');
$srv_title           = get_field('srv_title');
$srv_subtitle        = get_field('srv_subtitle');
$srv_footer_cta      = get_field('srv_footer_cta');
$srv_footer_btn_text = get_field('srv_footer_btn_text');
$srv_footer_btn_url  = get_field('srv_footer_btn_url');

$cards = array();
for ($i = 1; $i <= 6; $i++) {
    $c_title = get_field("srv_c{$i}_title");
    if (empty($c_title)) {
        continue;
    }
    $bullets_raw = get_field("srv_c{$i}_bullets");
    $bullets = $bullets_raw ? array_values(array_filter(array_map('trim', preg_split("/\r\n|\n|\r/", $bullets_raw)))) : array();
    $cards[] = array(
        'num'        => $i,
        'tag'        => get_field("srv_c{$i}_tag"),
        'title'      => $c_title,
        'desc'       => get_field("srv_c{$i}_desc"),
        'bullets'    => $bullets,
        'case_label' => get_field("srv_c{$i}_case_label"),
        'case_url'   => get_field("srv_c{$i}_case_url"),
    );
}

$faq_eyebrow  = get_field('faq_eyebrow');
$faq_title    = get_field('faq_title');
$faq_subtitle = get_field('faq_subtitle');

$faqs = array();
for ($f = 1; $f <= 5; $f++) {
    $q = get_field("faq_{$f}_q");
    if (empty($q)) {
        continue;
    }
    $faqs[] = array(
        'num' => $f,
        'q'   => $q,
        'a'   => get_field("faq_{$f}_a"),
    );
}
?>

<?php if ($srv_eyebrow || $srv_title || $srv_subtitle || !empty($cards)) : ?>
<!-- =========================================================================
     SEÇÃO: SERVIÇOS DE DESENVOLVIMENTO WORDPRESS (100% ACF)
     ========================================================================= -->
<section id="servicos-wordpress" class="wp-services-section editable-section">
    <?php
    if (function_exists('abc_tech_edit_section_icon')) {
        abc_tech_edit_section_icon('group_services_faq_section');
    }
    ?>
    <div class="container">

        <?php if ($srv_eyebrow || $srv_title || $srv_subtitle) : ?>
            <div class="wp-services-header reveal-element">
                <?php if ($srv_eyebrow) : ?>
                    <span class="wp-services-eyebrow" data-acf-field="srv_eyebrow">
                        <span class="dot" aria-hidden="true"></span>
                        <?php echo esc_html($srv_eyebrow); ?>
                    </span>
                <?php endif; ?>
                <?php if ($srv_title) : ?>
                    <h2 data-acf-field="srv_title"><?php echo esc_html($srv_title); ?></h2>
                <?php endif; ?>
                <?php if ($srv_subtitle) : ?>
                    <p data-acf-field="srv_subtitle"><?php echo esc_html($srv_subtitle); ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($cards)) : ?>
            <div class="wp-services-grid">
                <?php foreach ($cards as $card) : $cnum = $card['num']; $idx = $cnum - 1; ?>
                    <article class="wp-service-card reveal-element" data-acf-field="srv_c<?php echo $cnum; ?>_title">
                        <div>
                            <div class="wp-service-card-top">
                                <span class="wp-service-icon" aria-hidden="true">
                                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <?php if ($idx === 0) : ?>
                                            <polyline points="16 18 22 12 16 6"></polyline>
                                            <polyline points="8 6 2 12 8 18"></polyline>
                                        <?php elseif ($idx === 1) : ?>
                                            <path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"></path>
                                        <?php elseif ($idx === 2) : ?>
                                            <path d="M12 2L15.09 8.26L22 9.27L17 14.14L18.18 21.02L12 17.77L5.82 21.02L7 14.14L2 9.27L8.91 8.26L12 2Z"></path>
                                        <?php elseif ($idx === 3) : ?>
                                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                        <?php elseif ($idx === 4) : ?>
                                            <circle cx="9" cy="21" r="1"></circle>
                                            <circle cx="20" cy="21" r="1"></circle>
                                            <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                                        <?php else : ?>
                                            <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
                                        <?php endif; ?>
                                    </svg>
                                </span>
                                <?php if ($card['tag']) : ?>
                                    <span class="wp-service-tag" data-acf-field="srv_c<?php echo $cnum; ?>_tag"><?php echo esc_html($card['tag']); ?></span>
                                <?php endif; ?>
                            </div>

                            <h3 data-acf-field="srv_c<?php echo $cnum; ?>_title"><?php echo esc_html($card['title']); ?></h3>

                            <?php if ($card['desc']) : ?>
                                <p data-acf-field="srv_c<?php echo $cnum; ?>_desc"><?php echo esc_html($card['desc']); ?></p>
                            <?php endif; ?>

                            <?php if (!empty($card['bullets'])) : ?>
                                <ul class="wp-service-bullets" data-acf-field="srv_c<?php echo $cnum; ?>_bullets">
                                    <?php foreach ($card['bullets'] as $bullet) : ?>
                                        <li><?php echo esc_html($bullet); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>

                        <?php if ($card['case_label'] && $card['case_url']) : ?>
                            <a href="<?php echo esc_url($card['case_url']); ?>" class="wp-service-case-link" data-acf-field="srv_c<?php echo $cnum; ?>_case_label">
                                <?php echo esc_html($card['case_label']); ?>
                            </a>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (!is_page_template('template-servicos-wordpress.php') && ($srv_footer_cta || ($srv_footer_btn_text && $srv_footer_btn_url))) : ?>
            <div class="wp-services-footer-bar reveal-element">
                <?php if ($srv_footer_cta) : ?>
                    <p data-acf-field="srv_footer_cta"><?php echo esc_html($srv_footer_cta); ?></p>
                <?php endif; ?>
                <?php if ($srv_footer_btn_text && $srv_footer_btn_url) : ?>
                    <a href="<?php echo esc_url($srv_footer_btn_url); ?>" class="btn btn-primary" data-acf-field="srv_footer_btn_text">
                        <?php echo esc_html($srv_footer_btn_text); ?>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    </div>
</section>
<?php endif; ?>

<?php if ($faq_eyebrow || $faq_title || $faq_subtitle || !empty($faqs)) : ?>
<!-- =========================================================================
     SEÇÃO: PERGUNTAS FREQUENTES (FAQ) (100% ACF)
     ========================================================================= -->
<section id="faq-wordpress" class="wp-faq-section editable-section">
    <?php
    if (function_exists('abc_tech_edit_section_icon')) {
        abc_tech_edit_section_icon('group_services_faq_section');
    }
    ?>
    <div class="container">

        <?php if ($faq_eyebrow || $faq_title || $faq_subtitle) : ?>
            <div class="wp-services-header reveal-element">
                <?php if ($faq_eyebrow) : ?>
                    <span class="wp-services-eyebrow" data-acf-field="faq_eyebrow">
                        <span class="dot" aria-hidden="true"></span>
                        <?php echo esc_html($faq_eyebrow); ?>
                    </span>
                <?php endif; ?>
                <?php if ($faq_title) : ?>
                    <h2 data-acf-field="faq_title"><?php echo esc_html($faq_title); ?></h2>
                <?php endif; ?>
                <?php if ($faq_subtitle) : ?>
                    <p data-acf-field="faq_subtitle"><?php echo esc_html($faq_subtitle); ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($faqs)) : ?>
            <div class="wp-faq-list">
                <?php foreach ($faqs as $idx => $faq) : $fnum = $faq['num']; ?>
                    <details class="wp-faq-item reveal-element" <?php echo ($idx === 0) ? 'open' : ''; ?>>
                        <summary class="wp-faq-question" data-acf-field="faq_<?php echo $fnum; ?>_q">
                            <span><?php echo esc_html($faq['q']); ?></span>
                            <span class="wp-faq-toggle" aria-hidden="true">+</span>
                        </summary>
                        <?php if ($faq['a']) : ?>
                            <div class="wp-faq-answer" data-acf-field="faq_<?php echo $fnum; ?>_a">
                                <p><?php echo esc_html($faq['a']); ?></p>
                            </div>
                        <?php endif; ?>
                    </details>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>
</section>
<?php endif; ?>
