<?php
/**
 * Template Part: Minimal Developer Row Layout
 *
 * @package Amannex_Projects
 */

if (!defined('ABSPATH')) {
    exit;
}

$project_id   = get_the_ID();
$client_name  = get_post_meta($project_id, 'client_name', true);
$year         = get_post_meta($project_id, 'project_year', true);
$project_url  = get_post_meta($project_id, 'project_url', true);
$technologies = get_the_terms($project_id, 'project_tech');
$categories   = get_the_terms($project_id, 'project_category');

$cat_slugs = (!empty($categories) && !is_wp_error($categories)) ? wp_list_pluck($categories, 'slug') : [];
$cat_attr  = implode(' ', $cat_slugs);
?>

<div id="project-<?php echo esc_attr($project_id); ?>" <?php post_class('amx-minimal-row'); ?> data-categories="<?php echo esc_attr($cat_attr); ?>">
    <div class="amx-minimal-row__main">
        <?php if (!empty($year)) : ?>
            <span class="amx-minimal-row__year"><?php echo esc_html($year); ?></span>
        <?php endif; ?>

        <h4 class="amx-minimal-row__title">
            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
        </h4>

        <?php if (!empty($client_name)) : ?>
            <span class="amx-minimal-row__client">/ <?php echo esc_html($client_name); ?></span>
        <?php endif; ?>
    </div>

    <?php if (!empty($technologies) && !is_wp_error($technologies)) : ?>
        <div class="amx-minimal-row__tech">
            <?php foreach (array_slice($technologies, 0, 4) as $tech) : ?>
                <span class="amx-tech-tag"><?php echo esc_html($tech->name); ?></span>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="amx-minimal-row__actions">
        <?php if (!empty($project_url)) : ?>
            <a href="<?php echo esc_url($project_url); ?>" target="_blank" rel="noopener noreferrer" class="amx-minimal-row__link" title="<?php esc_attr_e('Visit Live Demo', 'my-projects'); ?>">
                <?php _e('Demo', 'my-projects'); ?> &nearr;
            </a>
        <?php endif; ?>
        <a href="<?php the_permalink(); ?>" class="amx-minimal-row__link">
            <?php _e('Case Study', 'my-projects'); ?> &rarr;
        </a>
    </div>
</div>
