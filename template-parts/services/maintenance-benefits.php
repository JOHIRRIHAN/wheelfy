<?php
/**
 * Template part for maintenance benefits section
 *
 * @package Wheelfy
 */

// Get page ID
$page_id = get_the_ID();

// Get section title, subtitle, and description from meta fields
$benefits_section_title = get_post_meta($page_id, 'maintenance_benefits_section_title', true);
if (empty($benefits_section_title)) {
    $benefits_section_title = __('Miért minket válasszon', 'wheelfy');
}

$benefits_section_title_highlight = get_post_meta($page_id, 'maintenance_benefits_section_title_highlight', true);
if (empty($benefits_section_title_highlight)) {
    $benefits_section_title_highlight = __('karbantartási platformunk?', 'wheelfy');
}

$benefits_section_description = get_post_meta($page_id, 'maintenance_benefits_section_description', true);
if (empty($benefits_section_description)) {
    $benefits_section_description = __('Százával partnereztünk ellenőrzött műhelyekkel és szaküzletekkel, hogy a legjobb árakat és minőséget nyújthassuk.', 'wheelfy');
}

// Get benefits list from meta fields
$benefits_list = get_post_meta($page_id, 'maintenance_benefits_list', true);

// Fallback to default benefits if empty
if (empty($benefits_list) || !is_array($benefits_list) || count($benefits_list) === 0) {
    $benefits_list = array(
        array('text' => __('Több ajánlat összehasonlítása egyszerre', 'wheelfy')),
        array('text' => __('Csak ellenőrzött és értékelt műhelyek', 'wheelfy')),
        array('text' => __('Nincs rejtett díj', 'wheelfy')),
        array('text' => __('Azonnali időpontfoglalás', 'wheelfy')),
        array('text' => __('Szerviz előzmények nyomon követése', 'wheelfy')),
        array('text' => __('Biztonságos fizetési lehetőségek', 'wheelfy')),
);
}

// Get CTA card fields
$cta_title = get_post_meta($page_id, 'maintenance_benefits_cta_title', true);
if (empty($cta_title)) {
    $cta_title = __('Ingyenes árajánlat kérése', 'wheelfy');
}

$cta_description = get_post_meta($page_id, 'maintenance_benefits_cta_description', true);
if (empty($cta_description)) {
    $cta_description = __('Meséljen autójáról és a szükséges szolgáltatásról. Összekötjük a legjobb szolgáltatókkal.', 'wheelfy');
}

$cta_button_text = get_post_meta($page_id, 'maintenance_benefits_cta_button_text', true);
if (empty($cta_button_text)) {
    $cta_button_text = __('Indítsa el a kérést', 'wheelfy');
}

$cta_button_link = get_post_meta($page_id, 'maintenance_benefits_cta_button_link', true);
if (empty($cta_button_link)) {
    $cta_button_link = home_url('/request-proposal?type=maintenance');
} else {
    // Handle relative URLs
    if (strpos($cta_button_link, 'http') !== 0) {
        $cta_button_link = home_url($cta_button_link);
    }
}
?>

<div class="grid lg:grid-cols-2 gap-16 items-center">
    <div>
        <?php if (!empty($benefits_section_title) || !empty($benefits_section_title_highlight)) : ?>
        <h2 class="text-foreground mb-6 section-title">
            <?php echo esc_html($benefits_section_title); ?>
            <?php if (!empty($benefits_section_title_highlight)) : ?>
            <span class="gradient-text block"><?php echo esc_html($benefits_section_title_highlight); ?></span>
            <?php endif; ?>
        </h2>
        <?php endif; ?>
        <?php if (!empty($benefits_section_description)) : ?>
        <p class="text-muted-foreground mb-8">
            <?php echo esc_html($benefits_section_description); ?>
        </p>
        <?php endif; ?>
        <ul class="space-y-4">
            <?php foreach ($benefits_list as $benefit) : ?>
                <li class="flex items-center gap-3">
                    <svg class="w-5 h-5 text-primary flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span class="text-foreground"><?php echo esc_html(isset($benefit['text']) ? $benefit['text'] : ''); ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>

    <div class="bg-card rounded-3xl p-8 border border-border card-hover-smooth">
        <?php if (!empty($cta_title)) : ?>
        <h3 class="text-2xl font-bold text-foreground mb-6">
            <?php echo esc_html($cta_title); ?>
        </h3>
        <?php endif; ?>
        <?php if (!empty($cta_description)) : ?>
        <p class="text-muted-foreground mb-6">
            <?php echo esc_html($cta_description); ?>
        </p>
        <?php endif; ?>
        <?php if (!empty($cta_button_text)) : ?>
        <a href="<?php echo esc_url($cta_button_link); ?>" class="button button-hero button-lg w-full group inline-flex items-center justify-center gap-2">
            <?php echo esc_html($cta_button_text); ?>
            <svg class="w-5 h-5 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
        </a>
        <?php endif; ?>
    </div>
</div>

