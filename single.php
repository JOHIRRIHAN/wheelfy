<?php
/**
 * The template for displaying all single posts
 *
 * @package Wheelfy
 */

get_header();
?>

<div class="container mx-auto px-4 lg:px-8 py-16">
    <?php
    while (have_posts()) {
        the_post();
        get_template_part('template-parts/content', get_post_type());
    }
    ?>
</div>

<?php
get_footer();


