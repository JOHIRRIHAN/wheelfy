<?php
/**
 * Template part for displaying a message that posts cannot be found
 *
 * @package Wheelfy
 */
?>

<section class="py-24">
    <div class="container mx-auto px-4 lg:px-8">
        <div class="text-center">
            <h1 class="text-4xl font-bold text-foreground mb-4"><?php esc_html_e('Nincs találat', 'wheelfy'); ?></h1>
            <p class="text-lg text-muted-foreground mb-8">
                <?php
                if (is_search()) {
                    esc_html_e('A keresési feltételeknek megfelelő találat nincs. Próbáljon más kulcsszavakkal.', 'wheelfy');
                } else {
                    esc_html_e('Nem találjuk, amit keres. A keresés segíthet.', 'wheelfy');
                }
                ?>
            </p>
            <?php get_search_form(); ?>
        </div>
    </div>
</section>

