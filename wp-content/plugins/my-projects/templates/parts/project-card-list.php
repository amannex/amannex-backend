<?php
/**
 * Template Part: Horizontal List / Timeline Project Layout
 *
 * @package Amannex_Projects
 */

if (!defined('ABSPATH')) {
    exit;
}

$project_id       = get_the_ID();
$subtitle         = get_post_meta($project_id, 'project_subtitle', true);
$client_name      = get_post_meta($project_id, 'client_name', true);
$role             = get_post_meta($project_id, 'project_role', true);
$year             = get_post_meta($project_id, 'project_year', true);
$status           = get_post_meta($project_id, 'project_status', true) ?: 'completed';
$project_url      = get_post_meta($project_id, 'project_url', true);
$categories       = get_the_terms($project_id, 'project_category');
$technologies     = get_the_terms($project_id, 'project_tech');
$featured_project = get_post_meta($project_id, 'featured_project', true);

$cat_slugs = (!empty($categories) && !is_wp_error($categories)) ? wp_list_pluck($categories, 'slug') : [];
$cat_attr  = implode(' ', $cat_slugs);
?>

<article id="project-<?php echo esc_attr($project_id); ?>" <?php post_class('amx-card amx-card--list'); ?> data-categories="<?php echo esc_attr($cat_attr); ?>">
    <div class="amx-card__media">
        <a href="<?php the_permalink(); ?>" class="amx-card__image-link" aria-label="<?php the_title_attribute(); ?>">
            <?php if (has_post_thumbnail()) : ?>
                <?php the_post_thumbnail('medium_large', ['class' => 'amx-card__image', 'loading' => 'lazy']); ?>
            <?php else : ?>
                <div class="amx-card__placeholder">
                    <span><?php the_title(); ?></span>
                </div>
            <?php endif; ?>
        </a>

        <div class="amx-card__badges">
            <?php if ($featured_project === '1' || $featured_project === true) : ?>
                <span class="amx-badge amx-badge--featured"><?php _e('Featured', 'my-projects'); ?></span>
            <?php endif; ?>
        </div>
    </div>

    <div class="amx-card__content">
        <div class="amx-card__meta-top">
            <?php if (!empty($client_name)) : ?>
                <span class="amx-card__client"><?php echo esc_html($client_name); ?></span>
                <span class="amx-separator">&bull;</span>
            <?php endif; ?>
            <?php if (!empty($year)) : ?>
                <span class="amx-card__year"><?php echo esc_html($year); ?></span>
                <span class="amx-separator">&bull;</span>
            <?php endif; ?>
            <span class="amx-badge amx-badge--status amx-status-<?php echo esc_attr($status); ?>">
                <?php echo esc_html(ucwords(str_replace('_', ' ', $status))); ?>
            </span>
        </div>

        <h3 class="amx-card__title">
            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
        </h3>

        <?php if (!empty($subtitle)) : ?>
            <p class="amx-card__subtitle"><?php echo esc_html($subtitle); ?></p>
        <?php elseif (has_excerpt()) : ?>
            <p class="amx-card__subtitle"><?php echo esc_html(get_the_excerpt()); ?></p>
        <?php endif; ?>

        <?php if (!empty($technologies) && !is_wp_error($technologies)) : ?>
            <div class="amx-card__tags">
                <?php foreach (array_slice($technologies, 0, 5) as $tech) : ?>
                    <span class="amx-tech-tag"><?php echo esc_html($tech->name); ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="amx-card__footer">
            <a href="<?php the_permalink(); ?>" class="amx-btn amx-btn--primary">
                <?php _e('Read Case Study', 'my-projects'); ?> &rarr;
            </a>

            <?php if (!empty($project_url)) : ?>
                <a href="<?php echo esc_url($project_url); ?>" target="_blank" rel="noopener noreferrer" class="amx-btn amx-btn--outline" title="<?php esc_attr_e('Visit Live Site', 'my-projects'); ?>">
                    <span class="dashicons dashicons-external"></span>
                </a>
            <?php endif; ?>
        </div>
    </div>
</article>
