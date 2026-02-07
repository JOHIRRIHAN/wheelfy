<?php
/**
 * Template Name: Privacy Policy
 *
 * Privacy Policy page – Hero, Main Content (legal text), Contact.
 * Uses policy_title, policy_subtitle, policy_legal_text, policy_contact_email, policy_contact_address.
 *
 * @package Wheelfy
 */

get_header();

while (have_posts()) {
    the_post();
    $page_id = get_the_ID();
    $template = get_post_meta($page_id, '_wp_page_template', true);

    $policy_title   = get_post_meta($page_id, 'policy_title', true);
    $policy_subtitle = get_post_meta($page_id, 'policy_subtitle', true);
    $policy_legal_text = get_post_meta($page_id, 'policy_legal_text', true);
    $policy_contact_email = get_post_meta($page_id, 'policy_contact_email', true);
    $policy_contact_address = get_post_meta($page_id, 'policy_contact_address', true);

    if ($policy_title === '') {
        $policy_title = function_exists('wheelfy_show_hungarian') && wheelfy_show_hungarian() ? 'Adatvédelmi irányelvek' : __( 'Privacy Policy', 'wheelfy' );
    }
    if ($policy_subtitle === '') {
        $policy_subtitle = function_exists('wheelfy_show_hungarian') && wheelfy_show_hungarian() ? 'Hogyan gyűjtjük, használjuk és védjük adatait, amikor autószolgáltatási és piactéri platformunkat használja.' : __( 'How we collect, use, and protect your information when you use our car service and marketplace platform.', 'wheelfy' );
    }
    if ($policy_legal_text === '') {
        $policy_legal_text = wheelfy_get_default_privacy_policy_content();
    }
    ?>
    <main id="main-content" class="flex-1 wheelfy-legal-page">
        <!-- Hero – theme gradient, border, shadow -->
        <section class="wheelfy-legal-hero">
            <div class="container mx-auto px-4 lg:px-8 relative z-10">
                <h1 class="wheelfy-legal-hero__title"><?php echo esc_html($policy_title); ?></h1>
                <?php if ($policy_subtitle) : ?>
                    <p class="wheelfy-legal-hero__subtitle"><?php echo esc_html($policy_subtitle); ?></p>
                <?php endif; ?>
            </div>
        </section>

        <!-- Main content (legal text) – card with background, border, shadow -->
        <section class="wheelfy-legal-section">
            <div class="container mx-auto px-4 lg:px-8 max-w-4xl">
                <div class="wheelfy-legal-card">
                    <div class="prose prose-invert max-w-none wheelfy-legal-prose">
                        <?php echo apply_filters('the_content', $policy_legal_text); ?>
                    </div>
                </div>
            </div>
        </section>

        <!-- Contact – card with background, border, shadow -->
        <?php if ($policy_contact_email || $policy_contact_address) : ?>
        <section class="wheelfy-legal-section">
            <div class="container mx-auto px-4 lg:px-8 max-w-4xl">
                <div class="wheelfy-legal-card wheelfy-legal-contact">
                    <h2 class="wheelfy-legal-contact__heading"><?php echo esc_html( ( function_exists('wheelfy_show_hungarian') && wheelfy_show_hungarian() ) ? 'Kérdései vannak az adataival kapcsolatban?' : __( 'Questions about your data?', 'wheelfy' ) ); ?></h2>
                    <p class="wheelfy-legal-contact__desc"><?php echo esc_html( ( function_exists('wheelfy_show_hungarian') && wheelfy_show_hungarian() ) ? 'Adatvédelmi kérelmekhez, adataihoz való hozzáféréshez vagy jogai gyakorlásához kérjük, lépjen kapcsolatba velünk az alábbi adatokon.' : __( 'For privacy-related requests, access to your data, or to exercise your rights, please contact us using the details below.', 'wheelfy' ) ); ?></p>
                    <div class="wheelfy-legal-contact__details">
                        <?php if ($policy_contact_email) : ?>
                            <p><?php echo esc_html( ( function_exists('wheelfy_show_hungarian') && wheelfy_show_hungarian() ) ? 'E-mail:' : __( 'Email:', 'wheelfy' ) ); ?> <a href="<?php echo esc_url('mailto:' . $policy_contact_email); ?>" class="wheelfy-legal-link"><?php echo esc_html($policy_contact_email); ?></a></p>
                        <?php endif; ?>
                        <?php if ($policy_contact_address) : ?>
                            <p><?php echo nl2br(esc_html($policy_contact_address)); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
        <?php endif; ?>
    </main>
    <?php
}

get_footer();
