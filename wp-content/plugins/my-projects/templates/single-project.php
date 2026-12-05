<?php
/**
 * Single Project & Case Study Template
 *
 * Can be overridden by copying this file to:
 * your-theme/amannex-projects/single-project.php or your-theme/single-project.php
 *
 * @package Amannex_Projects
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();

while (have_posts()) :
    the_post();
    $project_id   = get_the_ID();
    $subtitle     = get_post_meta($project_id, 'project_subtitle', true);
    $client_name  = get_post_meta($project_id, 'client_name', true);
    $role         = get_post_meta($project_id, 'project_role', true);
    $industry     = get_post_meta($project_id, 'project_industry', true);
    $services     = get_post_meta($project_id, 'project_services', true);
    $year         = get_post_meta($project_id, 'project_year', true);
    $status       = get_post_meta($project_id, 'project_status', true) ?: 'completed';
    $project_url  = get_post_meta($project_id, 'project_url', true);
    $github_url   = get_post_meta($project_id, 'github_url', true);
    $categories   = get_the_terms($project_id, 'project_category');
    $technologies = get_the_terms($project_id, 'project_tech');

    $chapters = [
        'context'    => ['title' => __('The Context', 'my-projects'), 'content' => get_post_meta($project_id, 'project_context', true)],
        'challenge'  => ['title' => __('The Challenge', 'my-projects'), 'content' => get_post_meta($project_id, 'project_challenge', true)],
        'discovery'  => ['title' => __('The Discovery', 'my-projects'), 'content' => get_post_meta($project_id, 'project_discovery', true)],
        'strategy'   => ['title' => __('The Strategy', 'my-projects'), 'content' => get_post_meta($project_id, 'project_strategy', true)],
        'making_of'  => ['title' => __('The Making Of', 'my-projects'), 'content' => get_post_meta($project_id, 'project_making_of', true)],
        'solution'   => ['title' => __('The Solution & Architecture', 'my-projects'), 'content' => get_post_meta($project_id, 'project_solution', true)],
        'reveal'     => ['title' => __('The Reveal', 'my-projects'), 'content' => get_post_meta($project_id, 'project_reveal', true)],
        'results'    => ['title' => __('Impact & Results', 'my-projects'), 'content' => get_post_meta($project_id, 'project_results', true)],
        'reflection' => ['title' => __('The Reflection', 'my-projects'), 'content' => get_post_meta($project_id, 'project_reflection', true)],
    ];

    $gallery_ids_str = get_post_meta($project_id, 'project_gallery', true);
    $gallery_ids     = !empty($gallery_ids_str) ? array_filter(explode(',', $gallery_ids_str)) : [];
    $quote           = get_post_meta($project_id, 'project_testimonial_quote', true);
    $author          = get_post_meta($project_id, 'project_testimonial_author', true);
    $author_role     = get_post_meta($project_id, 'project_testimonial_role', true);
?>

<article id="project-<?php the_ID(); ?>" <?php post_class('amx-single-project'); ?>>
    <!-- Back to archive link -->
    <div class="amx-top-bar">
        <a href="<?php echo esc_url(get_post_type_archive_link('project')); ?>" class="amx-back-link">
            &larr; <?php _e('Back to Projects', 'my-projects'); ?>
        </a>
    </div>

    <!-- Hero Header -->
    <header class="amx-hero">
        <div class="amx-hero__header">
            <?php if (!empty($categories) && !is_wp_error($categories)) : ?>
                <div class="amx-hero__categories">
                    <?php foreach ($categories as $cat) : ?>
                        <a href="<?php echo esc_url(get_term_link($cat)); ?>" class="amx-category-pill">
                            <?php echo esc_html($cat->name); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <h1 class="amx-hero__title"><?php the_title(); ?></h1>

            <?php if (!empty($subtitle)) : ?>
                <p class="amx-hero__subtitle"><?php echo esc_html($subtitle); ?></p>
            <?php endif; ?>

            <div class="amx-hero__actions">
                <?php if (!empty($project_url)) : ?>
                    <a href="<?php echo esc_url($project_url); ?>" target="_blank" rel="noopener noreferrer" class="amx-btn amx-btn--primary">
                        <?php _e('Live Demo', 'my-projects'); ?> &nearr;
                    </a>
                <?php endif; ?>

                <?php if (!empty($github_url)) : ?>
                    <a href="<?php echo esc_url($github_url); ?>" target="_blank" rel="noopener noreferrer" class="amx-btn amx-btn--outline">
                        <?php _e('GitHub Repository', 'my-projects'); ?> &nearr;
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <?php if (has_post_thumbnail()) : ?>
            <div class="amx-hero__banner">
                <?php the_post_thumbnail('full', ['class' => 'amx-hero__image']); ?>
            </div>
        <?php endif; ?>
    </header>

    <!-- Layout: Content + Meta Sidebar -->
    <div class="amx-layout">
        <!-- Main Body -->
        <div class="amx-main-content">
            <?php if (get_the_content()) : ?>
                <section class="amx-section amx-content-section">
                    <?php the_content(); ?>
                </section>
            <?php endif; ?>

            <?php
            $chapter_num = 1;
            foreach ($chapters as $key => $chapter) :
                if (empty(trim((string) $chapter['content']))) {
                    continue;
                }
                $badge = str_pad((string) $chapter_num++, 2, '0', STR_PAD_LEFT);
            ?>
                <section class="amx-section amx-case-study-block amx-<?php echo esc_attr($key); ?>-block">
                    <h2 class="amx-section-title">
                        <span class="amx-section-title__badge"><?php echo esc_html($badge); ?></span>
                        <?php echo esc_html($chapter['title']); ?>
                    </h2>
                    <div class="amx-section-text">
                        <?php echo wp_kses_post(wpautop($chapter['content'])); ?>
                    </div>
                </section>
            <?php endforeach; ?>

            <?php if (!empty($gallery_ids)) : ?>
                <section class="amx-section amx-case-study-block amx-gallery-section">
                    <h2 class="amx-section-title">
                        <span class="amx-section-title__badge"><?php echo esc_html(str_pad((string) $chapter_num++, 2, '0', STR_PAD_LEFT)); ?></span>
                        <?php _e('Project Gallery & Visuals', 'my-projects'); ?>
                    </h2>
                    <div class="amx-single-gallery-grid">
                        <?php
                        foreach ($gallery_ids as $img_id) :
                            $full_url  = wp_get_attachment_image_url($img_id, 'full');
                            $large_url = wp_get_attachment_image_url($img_id, 'large');
                            $alt       = get_post_meta($img_id, '_wp_attachment_image_alt', true) ?: get_the_title();
                            if ($large_url) :
                        ?>
                                <a href="<?php echo esc_url($full_url); ?>" target="_blank" rel="noopener noreferrer" class="amx-gallery-thumb" title="<?php echo esc_attr($alt); ?>">
                                    <img src="<?php echo esc_url($large_url); ?>" alt="<?php echo esc_attr($alt); ?>" loading="lazy" />
                                </a>
                        <?php
                            endif;
                        endforeach;
                        ?>
                    </div>
                </section>
            <?php endif; ?>

            <?php if (!empty($quote)) : ?>
                <section class="amx-section amx-testimonial-card">
                    <div class="amx-testimonial-quote-mark">&ldquo;</div>
                    <blockquote class="amx-testimonial-quote">
                        <?php echo wp_kses_post(wpautop($quote)); ?>
                    </blockquote>
                    <?php if (!empty($author)) : ?>
                        <div class="amx-testimonial-meta">
                            <strong class="amx-testimonial-author"><?php echo esc_html($author); ?></strong>
                            <?php if (!empty($author_role)) : ?>
                                <span class="amx-testimonial-role"><?php echo esc_html($author_role); ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        </div>

        <!-- Sidebar Details Card -->
        <aside class="amx-sidebar">
            <div class="amx-card amx-meta-card">
                <h3 class="amx-meta-card__heading"><?php _e('Project Overview', 'my-projects'); ?></h3>

                <dl class="amx-meta-list">
                    <?php if (!empty($client_name)) : ?>
                        <div class="amx-meta-item">
                            <dt><?php _e('Client', 'my-projects'); ?></dt>
                            <dd><?php echo esc_html($client_name); ?></dd>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($role)) : ?>
                        <div class="amx-meta-item">
                            <dt><?php _e('Role', 'my-projects'); ?></dt>
                            <dd><?php echo esc_html($role); ?></dd>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($industry)) : ?>
                        <div class="amx-meta-item">
                            <dt><?php _e('Industry', 'my-projects'); ?></dt>
                            <dd><?php echo esc_html($industry); ?></dd>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($services)) : ?>
                        <div class="amx-meta-item full-width">
                            <dt><?php _e('Services Delivered', 'my-projects'); ?></dt>
                            <dd><?php echo esc_html($services); ?></dd>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($year)) : ?>
                        <div class="amx-meta-item">
                            <dt><?php _e('Timeline', 'my-projects'); ?></dt>
                            <dd><?php echo esc_html($year); ?></dd>
                        </div>
                    <?php endif; ?>

                    <div class="amx-meta-item">
                        <dt><?php _e('Status', 'my-projects'); ?></dt>
                        <dd>
                            <span class="amx-badge amx-badge--status amx-status-<?php echo esc_attr($status); ?>">
                                <?php echo esc_html(ucwords(str_replace('_', ' ', $status))); ?>
                            </span>
                        </dd>
                    </div>

                    <?php if (!empty($technologies) && !is_wp_error($technologies)) : ?>
                        <div class="amx-meta-item full-width">
                            <dt><?php _e('Tech Stack', 'my-projects'); ?></dt>
                            <dd>
                                <div class="amx-tag-cloud">
                                    <?php foreach ($technologies as $tech) : ?>
                                        <a href="<?php echo esc_url(get_term_link($tech)); ?>" class="amx-tech-tag">
                                            <?php echo esc_html($tech->name); ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </dd>
                        </div>
                    <?php endif; ?>
                </dl>

                <?php if (!empty($project_url) || !empty($github_url)) : ?>
                    <div class="amx-meta-card__links">
                        <?php if (!empty($project_url)) : ?>
                            <a href="<?php echo esc_url($project_url); ?>" target="_blank" rel="noopener noreferrer" class="amx-btn amx-btn--primary amx-btn--block">
                                <?php _e('Visit Live Website', 'my-projects'); ?> &nearr;
                            </a>
                        <?php endif; ?>

                        <?php if (!empty($github_url)) : ?>
                            <a href="<?php echo esc_url($github_url); ?>" target="_blank" rel="noopener noreferrer" class="amx-btn amx-btn--outline amx-btn--block">
                                <?php _e('View Source Code', 'my-projects'); ?> &nearr;
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </aside>
    </div>

    <!-- Related Projects Section -->
    <?php
    if (function_exists('amannex_get_related_projects')) :
        $related_query = amannex_get_related_projects(get_the_ID(), 3);
        if ($related_query->have_posts()) :
    ?>
        <section class="amx-related-projects">
            <div class="amx-related-header">
                <h2 class="amx-related-title"><?php _e('Related Projects', 'my-projects'); ?></h2>
                <p class="amx-related-subtitle"><?php _e('More case studies and builds you might find interesting.', 'my-projects'); ?></p>
            </div>
            <div class="amx-projects-grid amx-grid--cols-3">
                <?php
                while ($related_query->have_posts()) :
                    $related_query->the_post();
                    amannex_get_template_part('parts/project-card');
                endwhile;
                wp_reset_postdata();
                ?>
            </div>
        </section>
    <?php
        endif;
    endif;
    ?>

    <!-- Navigation between projects -->
    <nav class="amx-post-navigation" aria-label="<?php esc_attr_e('Project navigation', 'my-projects'); ?>">
        <div class="amx-post-navigation__prev">
            <?php previous_post_link('%link', '&larr; %title'); ?>
        </div>
        <div class="amx-post-navigation__next">
            <?php next_post_link('%link', '%title &rarr;'); ?>
        </div>
    </nav>
</article>

<?php
endwhile;

get_footer();
