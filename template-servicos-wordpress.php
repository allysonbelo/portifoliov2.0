<?php
/**
 * Template Name: Página Serviços WordPress
 * Description: Landing Page de alta conversão e SEO semântico 100% controlada por ACF (campos vazios não são renderizados).
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();

// Hero
$badge       = get_field('sl_badge');
$h1_1        = get_field('sl_h1_1');
$h1_2        = get_field('sl_h1_2');
$lead        = get_field('sl_lead');
$cta_primary = get_field('sl_cta_primary');
$cta_url     = get_field('sl_cta_url');
$cta_sec     = get_field('sl_cta_sec');
$cta_sec_url = get_field('sl_cta_sec_url');

$metrics = array();
for ($m = 1; $m <= 4; $m++) {
    $m_num = get_field("sl_m_{$m}_num");
    $m_lbl = get_field("sl_m_{$m}_label");
    if ($m_num || $m_lbl) {
        $metrics[] = array('idx' => $m, 'num' => $m_num, 'label' => $m_lbl);
    }
}

// Comparativo
$comp_eyebrow       = get_field('sl_comp_eyebrow');
$comp_title         = get_field('sl_comp_title');
$comp_sub           = get_field('sl_comp_sub');
$comp_custom_title  = get_field('sl_comp_custom_title');
$custom_items_raw   = get_field('sl_comp_custom_items');
$comp_custom_items  = $custom_items_raw ? array_values(array_filter(array_map('trim', preg_split("/\r\n|\n|\r/", $custom_items_raw)))) : array();
$comp_builder_title = get_field('sl_comp_builder_title');
$builder_items_raw  = get_field('sl_comp_builder_items');
$comp_builder_items = $builder_items_raw ? array_values(array_filter(array_map('trim', preg_split("/\r\n|\n|\r/", $builder_items_raw)))) : array();

// Processo
$proc_eyebrow = get_field('sl_proc_eyebrow');
$proc_title   = get_field('sl_proc_title');
$proc_sub     = get_field('sl_proc_sub');

$steps = array();
for ($st = 1; $st <= 4; $st++) {
    $st_title = get_field("sl_step_{$st}_title");
    if (empty($st_title)) {
        continue;
    }
    $steps[] = array(
        'num'         => $st,
        'step'        => str_pad((string) $st, 2, '0', STR_PAD_LEFT),
        'tag'         => get_field("sl_step_{$st}_tag"),
        'title'       => $st_title,
        'desc'        => get_field("sl_step_{$st}_desc"),
        'deliverable' => get_field("sl_step_{$st}_deliverable"),
    );
}
?>

<div class="page-servicos-wordpress">

    <?php if ($badge || $h1_1 || $h1_2 || $lead || !empty($metrics)) : ?>
    <!-- 1. HERO LANDING PAGE DE SERVIÇO -->
    <section class="service-landing-hero editable-section">
        <?php
        if (function_exists('abc_tech_edit_section_icon')) {
            abc_tech_edit_section_icon('group_service_landing_page');
        }
        ?>
        <div class="container service-hero-grid">
            <div class="reveal-element">
                <?php if ($badge) : ?>
                    <span class="wp-services-eyebrow" data-acf-field="sl_badge">
                        <span class="dot" aria-hidden="true"></span>
                        <?php echo esc_html($badge); ?>
                    </span>
                <?php endif; ?>

                <?php if ($h1_1 || $h1_2) : ?>
                    <h1>
                        <?php if ($h1_1) : ?>
                            <span data-acf-field="sl_h1_1"><?php echo esc_html($h1_1); ?></span><br>
                        <?php endif; ?>
                        <?php if ($h1_2) : ?>
                            <span class="highlight" data-acf-field="sl_h1_2"><?php echo esc_html($h1_2); ?></span>
                        <?php endif; ?>
                    </h1>
                <?php endif; ?>

                <?php if ($lead) : ?>
                    <p class="service-hero-lead" data-acf-field="sl_lead"><?php echo esc_html($lead); ?></p>
                <?php endif; ?>

                <?php if (($cta_primary && $cta_url) || ($cta_sec && $cta_sec_url)) : ?>
                    <div class="service-hero-actions">
                        <?php if ($cta_primary && $cta_url) : ?>
                            <a href="<?php echo esc_url($cta_url); ?>" class="btn btn-primary" data-acf-field="sl_cta_primary">
                                <?php echo esc_html($cta_primary); ?>
                            </a>
                        <?php endif; ?>
                        <?php if ($cta_sec && $cta_sec_url) : ?>
                            <a href="<?php echo esc_url($cta_sec_url); ?>" class="btn btn-secondary" data-acf-field="sl_cta_sec">
                                <?php echo esc_html($cta_sec); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (!empty($metrics)) : ?>
                <div class="service-metrics-box reveal-element">
                    <?php foreach ($metrics as $m) : $mnum = $m['idx']; ?>
                        <div class="service-metric-item" data-acf-field="sl_m_<?php echo $mnum; ?>_num">
                            <?php if ($m['num']) : ?>
                                <span class="service-metric-number" data-acf-field="sl_m_<?php echo $mnum; ?>_num"><?php echo esc_html($m['num']); ?></span>
                            <?php endif; ?>
                            <?php if ($m['label']) : ?>
                                <span class="service-metric-label" data-acf-field="sl_m_<?php echo $mnum; ?>_label"><?php echo esc_html($m['label']); ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($comp_title || !empty($comp_custom_items) || !empty($comp_builder_items)) : ?>
    <!-- 2. COMPARATIVO: TEMA SOB MEDIDA VS PAGE BUILDERS -->
    <section class="service-comparison-section editable-section">
        <?php
        if (function_exists('abc_tech_edit_section_icon')) {
            abc_tech_edit_section_icon('group_service_landing_page');
        }
        ?>
        <div class="container">
            <?php if ($comp_eyebrow || $comp_title || $comp_sub) : ?>
                <div class="wp-services-header reveal-element">
                    <?php if ($comp_eyebrow) : ?>
                        <span class="wp-services-eyebrow" data-acf-field="sl_comp_eyebrow">
                            <span class="dot" aria-hidden="true"></span>
                            <?php echo esc_html($comp_eyebrow); ?>
                        </span>
                    <?php endif; ?>
                    <?php if ($comp_title) : ?>
                        <h2 data-acf-field="sl_comp_title"><?php echo esc_html($comp_title); ?></h2>
                    <?php endif; ?>
                    <?php if ($comp_sub) : ?>
                        <p data-acf-field="sl_comp_sub"><?php echo esc_html($comp_sub); ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="comparison-grid">
                <?php if ($comp_custom_title || !empty($comp_custom_items)) : ?>
                    <div class="comparison-col is-custom reveal-element">
                        <?php if ($comp_custom_title) : ?>
                            <h3 data-acf-field="sl_comp_custom_title"><?php echo esc_html($comp_custom_title); ?></h3>
                        <?php endif; ?>
                        <?php if (!empty($comp_custom_items)) : ?>
                            <ul class="comparison-list" data-acf-field="sl_comp_custom_items">
                                <?php foreach ($comp_custom_items as $item) : ?>
                                    <li>
                                        <span style="color: var(--color-seo-green); font-family: var(--font-mono);" aria-hidden="true">✓</span>
                                        <span><?php echo esc_html($item); ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ($comp_builder_title || !empty($comp_builder_items)) : ?>
                    <div class="comparison-col reveal-element">
                        <?php if ($comp_builder_title) : ?>
                            <h3 data-acf-field="sl_comp_builder_title"><?php echo esc_html($comp_builder_title); ?></h3>
                        <?php endif; ?>
                        <?php if (!empty($comp_builder_items)) : ?>
                            <ul class="comparison-list" data-acf-field="sl_comp_builder_items">
                                <?php foreach ($comp_builder_items as $item) : ?>
                                    <li>
                                        <span style="color: var(--color-primary); font-family: var(--font-mono);" aria-hidden="true">✕</span>
                                        <span><?php echo esc_html($item); ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($proc_title || !empty($steps)) : ?>
    <!-- 3. METODOLOGIA & PROCESSO EM 4 ETAPAS -->
    <section class="wp-process-section editable-section" style="border-top: 1px solid var(--border-glass);">
        <?php
        if (function_exists('abc_tech_edit_section_icon')) {
            abc_tech_edit_section_icon('group_service_landing_page');
        }
        ?>
        <div class="container">
            <?php if ($proc_eyebrow || $proc_title || $proc_sub) : ?>
                <div class="wp-services-header reveal-element">
                    <?php if ($proc_eyebrow) : ?>
                        <span class="wp-services-eyebrow" data-acf-field="sl_proc_eyebrow">
                            <span class="dot" aria-hidden="true"></span>
                            <?php echo esc_html($proc_eyebrow); ?>
                        </span>
                    <?php endif; ?>
                    <?php if ($proc_title) : ?>
                        <h2 data-acf-field="sl_proc_title"><?php echo esc_html($proc_title); ?></h2>
                    <?php endif; ?>
                    <?php if ($proc_sub) : ?>
                        <p data-acf-field="sl_proc_sub"><?php echo esc_html($proc_sub); ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($steps)) : ?>
                <div class="process-grid">
                    <?php foreach ($steps as $step) : $stnum = $step['num']; $s_idx = $stnum - 1; ?>
                        <article class="process-step-card reveal-element" data-acf-field="sl_step_<?php echo $stnum; ?>_title">
                            <div class="process-card-topbar">
                                <span class="process-step-badge">STEP <?php echo esc_html($step['step']); ?></span>
                                <?php if ($step['tag']) : ?>
                                    <span class="process-step-tag" data-acf-field="sl_step_<?php echo $stnum; ?>_tag"><?php echo esc_html($step['tag']); ?></span>
                                <?php endif; ?>
                            </div>

                            <div class="process-card-body">
                                <div class="process-title-row">
                                    <span class="process-step-icon" aria-hidden="true">
                                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <?php if ($s_idx === 0) : ?>
                                                <circle cx="12" cy="12" r="10"></circle>
                                                <polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"></polygon>
                                            <?php elseif ($s_idx === 1) : ?>
                                                <polyline points="16 18 22 12 16 6"></polyline>
                                                <polyline points="8 6 2 12 8 18"></polyline>
                                            <?php elseif ($s_idx === 2) : ?>
                                                <rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect>
                                                <line x1="8" y1="21" x2="16" y2="21"></line>
                                                <line x1="12" y1="17" x2="12" y2="21"></line>
                                            <?php else : ?>
                                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                                <polyline points="22 4 12 14.01 9 11.01"></polyline>
                                            <?php endif; ?>
                                        </svg>
                                    </span>
                                    <h3 data-acf-field="sl_step_<?php echo $stnum; ?>_title"><?php echo esc_html($step['title']); ?></h3>
                                </div>

                                <?php if ($step['desc']) : ?>
                                    <p data-acf-field="sl_step_<?php echo $stnum; ?>_desc"><?php echo esc_html($step['desc']); ?></p>
                                <?php endif; ?>
                            </div>

                            <?php if ($step['deliverable']) : ?>
                                <div class="process-card-footer" data-acf-field="sl_step_<?php echo $stnum; ?>_deliverable">
                                    <span class="process-deliverable-dot" aria-hidden="true"></span>
                                    <span><?php echo esc_html($step['deliverable']); ?></span>
                                </div>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- 4. SERVIÇOS DETALHADOS + CASES + FAQ -->
    <?php get_template_part('template-parts/home/services-faq'); ?>

    <!-- 5. CTA FINAL -->
    <?php get_template_part('template-parts/home/cta'); ?>

</div>

<?php get_footer(); ?>
