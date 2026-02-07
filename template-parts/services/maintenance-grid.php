<?php
/**
 * Template part for maintenance services grid
 *
 * @package Wheelfy
 */

// Get page ID
$page_id = get_the_ID();

// Get section title and description from meta fields
$services_section_title = get_post_meta($page_id, 'maintenance_services_section_title', true);
if (empty($services_section_title)) {
    $services_section_title = __('Maintenance Services', 'wheelfy');
}

$services_section_description = get_post_meta($page_id, 'maintenance_services_section_description', true);
if (empty($services_section_description)) {
    $services_section_description = __('Browse our wide range of car maintenance services and get quotes from trusted professionals.', 'wheelfy');
}

// Get services from meta fields
$services = get_post_meta($page_id, 'maintenance_services', true);

// Fallback to default services if empty
if (empty($services) || !is_array($services) || count($services) === 0) {
    $services = array(
        array('icon' => 'disc', 'name' => __('Brake Service', 'wheelfy'), 'description' => __('Pads, rotors, fluid flush', 'wheelfy')),
        array('icon' => 'circle-dot', 'name' => __('Tire Service', 'wheelfy'), 'description' => __('Replacement, alignment, balancing', 'wheelfy')),
        array('icon' => 'droplets', 'name' => __('Oil Change', 'wheelfy'), 'description' => __('Full synthetic, conventional', 'wheelfy')),
        array('icon' => 'cog', 'name' => __('Transmission', 'wheelfy'), 'description' => __('Repair, fluid change', 'wheelfy')),
        array('icon' => 'zap', 'name' => __('Electrical', 'wheelfy'), 'description' => __('Battery, alternator, starter', 'wheelfy')),
        array('icon' => 'wind', 'name' => __('AC Service', 'wheelfy'), 'description' => __('Recharge, repair, maintenance', 'wheelfy')),
        array('icon' => 'gauge', 'name' => __('Engine Diagnostics', 'wheelfy'), 'description' => __('Check engine, tune-ups', 'wheelfy')),
        array('icon' => 'shield', 'name' => __('Inspection', 'wheelfy'), 'description' => __('Safety, emissions, pre-purchase', 'wheelfy')),
    );
}
?>

<div class="text-center mb-16">
    <?php if (!empty($services_section_title)) : ?>
    <h2 class="text-foreground mb-4 section-title">
        <?php echo esc_html($services_section_title); ?>
    </h2>
    <?php endif; ?>
    <?php if (!empty($services_section_description)) : ?>
    <p class="text-lg text-muted-foreground max-w-2xl mx-auto">
        <?php echo esc_html($services_section_description); ?>
    </p>
    <?php endif; ?>
</div>

<div class="grid grid-cols-2 md:grid-cols-4 gap-6">
    <?php foreach ($services as $service) : ?>
        <div class="p-6 rounded-2xl bg-card border border-border card-hover-smooth group cursor-pointer">
            <div class="w-12 h-12 rounded-xl bg-primary/10 flex items-center justify-center mb-4 group-hover:bg-primary/20 transition-colors">
                <?php
                $icon_map = array(
                    'disc' => '<svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke-width="2"/><circle cx="12" cy="12" r="3" stroke-width="2"/></svg>',
                    'circle-dot' => '<svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke-width="2"/><circle cx="12" cy="12" r="2" fill="currentColor"/></svg>',
                    'droplets' => '<svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/></svg>',
                    'cog' => '<svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>',
                    'zap' => '<svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>',
                    'wind' => '<svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/></svg>',
                    'gauge' => '<svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>',
                    'shield' => '<svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>',
                );
                $service_icon = isset($service['icon']) ? $service['icon'] : '';
                echo isset($icon_map[$service_icon]) ? $icon_map[$service_icon] : '';
                ?>
            </div>
            <h3 class="font-semibold text-foreground mb-1"><?php echo esc_html(isset($service['name']) ? $service['name'] : ''); ?></h3>
            <p class="text-sm text-muted-foreground"><?php echo esc_html(isset($service['description']) ? $service['description'] : ''); ?></p>
        </div>
    <?php endforeach; ?>
</div>

