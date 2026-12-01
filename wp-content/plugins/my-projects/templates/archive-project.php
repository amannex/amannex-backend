<?php
/**
 * Archive Template: Projects Listing
 *
 * Can be overridden by copying this file to:
 * your-theme/amannex-projects/archive-project.php or your-theme/archive-project.php
 *
 * @package Amannex_Projects
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();
?>

<main id="primary" class="amx-projects-container amx-archive">
    <header class="amx-archive-header">
        <div class="amx-archive-header__inner">
            <h1 class="amx-archive-title">
                <?php
                if (is_tax('project_category')) {
                    single_term_title();
                } elseif (is_tax('project_tech')) {
                    printf(__('Technology: %s', 'my-projects'), single_term_title('', false));
                } else {
                    _e('Featured Projects & Portfolio', 'my-projects');
                }
                ?>
            </h1>
            <p class="amx-archive-description">
                <?php
                if (is_tax() && term_description()) {
                    echo term_description();
                } else {
                    _e('Explore engineering builds, web applications, open-source work, and client case studies.', 'my-projects');
                }
                ?>
            </p>

            <?php
            // Category Filter Pills
            $categories = get_terms([
                'taxonomy'   => 'project_category',
                'hide_empty' => true,
            ]);

            if (!empty($categories) && !is_wp_error($categories)) :
                $archive_url = get_post_type_archive_link('project');
                $current_term_id = get_queried_object_id();
            ?>
                <nav class="amx-filter-nav" aria-label="<?php esc_attr_e('Filter projects by category', 'my-projects'); ?>">
                    <a href="<?php echo esc_url($archive_url); ?>" class="amx-filter-pill <?php echo !is_tax('project_category') ? 'is-active' : ''; ?>">
                        <?php _e('All Projects', 'my-projects'); ?>
                    </a>
                    <?php foreach ($categories as $cat) : ?>
                        <a href="<?php echo esc_url(get_term_link($cat)); ?>" class="amx-filter-pill <?php echo ($current_term_id === $cat->term_id) ? 'is-active' : ''; ?>">
                            <?php echo esc_html($cat->name); ?> (<?php echo esc_html($cat->count); ?>)
                        </a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>
        </div>
    </header>

    <div class="amx-projects-content">
        <?php if (have_posts()) : ?>
            <div class="amx-projects-grid">
                <?php
                while (have_posts()) :
                    the_post();
                    amannex_get_template_part('parts/project-card');
                endwhile;
                ?>
            </div>

            <div class="amx-pagination">
                <?php
                the_posts_pagination([
                    'mid_size'  => 2,
                    'prev_text' => '&larr; ' . __('Previous', 'my-projects'),
                    'next_text' => __('Next', 'my-projects') . ' &rarr;',
                ]);
                ?>
            </div>
        <?php else : ?>
            <div class="amx-empty-state">
                <div class="amx-empty-state__icon">📁</div>
                <h2><?php _e('No Projects Found', 'my-projects'); ?></h2>
                <p><?php _e('There are no projects published under this category yet.', 'my-projects'); ?></p>
                <a href="<?php echo esc_url(get_post_type_archive_link('project')); ?>" class="amx-btn amx-btn--primary">
                    <?php _e('View All Projects', 'my-projects'); ?>
                </a>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php
get_footer();
