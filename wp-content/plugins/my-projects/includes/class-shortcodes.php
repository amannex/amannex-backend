<?php
/**
 * Shortcodes Engine: [amannex_projects], [amannex_featured_projects], [amannex_project_categories]
 *
 * @package Amannex_Projects
 */

if (!defined('ABSPATH')) {
    exit;
}

class Amannex_Projects_Shortcodes {

    public static function init() {
        add_shortcode('amannex_projects', [__CLASS__, 'render_projects']);
        add_shortcode('amannex_featured_projects', [__CLASS__, 'render_featured_projects']);
        add_shortcode('amannex_project_categories', [__CLASS__, 'render_categories']);
    }

    /**
     * Render Projects Shortcode [amannex_projects]
     *
     * @param array $atts
     * @return string
     */
    public static function render_projects($atts) {
        $atts = shortcode_atts([
            'count'        => 6,
            'columns'      => 3,
            'layout'       => 'grid', // 'grid', 'list', 'minimal'
            'category'     => '',
            'tech'         => '',
            'status'       => '',
            'featured'     => '',
            'orderby'      => 'date',
            'order'        => 'DESC',
            'show_filter'  => 'false',
            'pagination'   => 'false',
            'ajax'         => 'false',
        ], $atts, 'amannex_projects');

        // Ensure assets are loaded
        wp_enqueue_style('amannex-projects-style', AMANNEX_PROJECTS_URL . 'assets/css/projects.css', [], AMANNEX_PROJECTS_VERSION);
        wp_enqueue_script('amannex-projects-script', AMANNEX_PROJECTS_URL . 'assets/js/projects.js', [], AMANNEX_PROJECTS_VERSION, true);

        // Sanitize parameters
        $count       = intval($atts['count']);
        $columns     = max(1, min(4, intval($atts['columns'])));
        $layout      = in_array($atts['layout'], ['grid', 'list', 'minimal'], true) ? $atts['layout'] : 'grid';
        $orderby     = sanitize_key($atts['orderby']);
        $order       = strtoupper($atts['order']) === 'ASC' ? 'ASC' : 'DESC';
        $show_filter = filter_var($atts['show_filter'], FILTER_VALIDATE_BOOLEAN);
        $paginate    = filter_var($atts['pagination'], FILTER_VALIDATE_BOOLEAN);
        $is_ajax     = filter_var($atts['ajax'], FILTER_VALIDATE_BOOLEAN);

        $paged = 1;
        if ($paginate) {
            $paged = max(1, get_query_var('paged') ? get_query_var('paged') : get_query_var('page'));
        }

        // Build Query Args
        $query_args = [
            'post_type'      => 'project',
            'post_status'    => 'publish',
            'posts_per_page' => $count,
            'orderby'        => $orderby,
            'order'          => $order,
            'paged'          => $paged,
        ];

        // Tax Query
        $tax_query = [];
        if (!empty($atts['category'])) {
            $categories = array_map('trim', explode(',', $atts['category']));
            $tax_query[] = [
                'taxonomy' => 'project_category',
                'field'    => 'slug',
                'terms'    => $categories,
            ];
        }

        if (!empty($atts['tech'])) {
            $tech_terms = array_map('trim', explode(',', $atts['tech']));
            $tax_query[] = [
                'taxonomy' => 'project_tech',
                'field'    => 'slug',
                'terms'    => $tech_terms,
            ];
        }

        if (!empty($tax_query)) {
            $tax_query['relation'] = 'AND';
            $query_args['tax_query'] = $tax_query;
        }

        // Meta Query
        $meta_query = [];
        if (!empty($atts['featured']) && in_array($atts['featured'], ['true', '1', 'yes'], true)) {
            $meta_query[] = [
                'key'     => 'featured_project',
                'value'   => '1',
                'compare' => '=',
            ];
        }

        if (!empty($atts['status'])) {
            $meta_query[] = [
                'key'     => 'project_status',
                'value'   => sanitize_key($atts['status']),
                'compare' => '=',
            ];
        }

        if (!empty($meta_query)) {
            $query_args['meta_query'] = $meta_query;
        }

        $query = new WP_Query($query_args);

        ob_start();
        $container_class = "amx-shortcode-container amx-layout-{$layout}";
        if ($layout === 'grid') {
            $container_class .= " amx-cols-{$columns}";
        }
        ?>
        <div class="<?php echo esc_attr($container_class); ?>"
             data-ajax="<?php echo $is_ajax ? 'true' : 'false'; ?>"
             data-layout="<?php echo esc_attr($layout); ?>"
             data-count="<?php echo esc_attr($count); ?>"
             data-orderby="<?php echo esc_attr($orderby); ?>"
             data-order="<?php echo esc_attr($order); ?>"
             data-status="<?php echo esc_attr($atts['status']); ?>">
            <?php
            // Interactive Client-Side / AJAX Filter Pills
            if ($show_filter) :
                $filter_terms = get_terms([
                    'taxonomy'   => 'project_category',
                    'hide_empty' => true,
                ]);

                if (!empty($filter_terms) && !is_wp_error($filter_terms)) :
            ?>
                    <div class="amx-filter-nav amx-filter-nav--interactive" role="tablist" aria-label="<?php esc_attr_e('Filter projects', 'my-projects'); ?>">
                        <button type="button" class="amx-filter-btn is-active" data-filter="*" role="tab" aria-selected="true">
                            <?php _e('All Projects', 'my-projects'); ?>
                        </button>
                        <?php foreach ($filter_terms as $term) : ?>
                            <button type="button" class="amx-filter-btn" data-filter="<?php echo esc_attr($term->slug); ?>" role="tab" aria-selected="false">
                                <?php echo esc_html($term->name); ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
            <?php
                endif;
            endif;
            ?>

            <?php if ($query->have_posts()) : ?>
                <?php
                $grid_classes = 'amx-projects-grid';
                if ($layout === 'list') {
                    $grid_classes = 'amx-projects-list';
                } elseif ($layout === 'minimal') {
                    $grid_classes = 'amx-projects-minimal-list';
                } else {
                    $grid_classes .= ' amx-grid--cols-' . $columns;
                }
                ?>
                <div class="<?php echo esc_attr($grid_classes); ?>">
                    <?php
                    while ($query->have_posts()) :
                        $query->the_post();
                        if ($layout === 'list') {
                            amannex_get_template_part('parts/project-card', 'list');
                        } elseif ($layout === 'minimal') {
                            amannex_get_template_part('parts/project-card', 'minimal');
                        } else {
                            amannex_get_template_part('parts/project-card');
                        }
                    endwhile;
                    wp_reset_postdata();
                    ?>
                </div>

                <?php if ($paginate && $query->max_num_pages > 1) : ?>
                    <div class="amx-pagination">
                        <?php
                        echo paginate_links([
                            'total'     => $query->max_num_pages,
                            'current'   => $paged,
                            'prev_text' => '&larr; ' . __('Previous', 'my-projects'),
                            'next_text' => __('Next', 'my-projects') . ' &rarr;',
                        ]);
                        ?>
                    </div>
                <?php endif; ?>
            <?php else : ?>
                <div class="amx-empty-state">
                    <p><?php _e('No projects found matching the criteria.', 'my-projects'); ?></p>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Render Featured Projects Shortcut [amannex_featured_projects]
     *
     * @param array $atts
     * @return string
     */
    public static function render_featured_projects($atts) {
        $atts = is_array($atts) ? $atts : [];
        $atts['featured'] = 'true';
        return self::render_projects($atts);
    }

    /**
     * Render Category Pills / Cards [amannex_project_categories]
     *
     * @param array $atts
     * @return string
     */
    public static function render_categories($atts) {
        $atts = shortcode_atts([
            'hide_empty' => 'true',
            'style'      => 'pills', // 'pills' or 'cards'
        ], $atts, 'amannex_project_categories');

        wp_enqueue_style('amannex-projects-style', AMANNEX_PROJECTS_URL . 'assets/css/projects.css', [], AMANNEX_PROJECTS_VERSION);

        $hide_empty = filter_var($atts['hide_empty'], FILTER_VALIDATE_BOOLEAN);
        $categories = get_terms([
            'taxonomy'   => 'project_category',
            'hide_empty' => $hide_empty,
        ]);

        if (empty($categories) || is_wp_error($categories)) {
            return '';
        }

        ob_start();
        if ($atts['style'] === 'cards') :
        ?>
            <div class="amx-category-cards-grid">
                <?php foreach ($categories as $cat) : ?>
                    <a href="<?php echo esc_url(get_term_link($cat)); ?>" class="amx-category-card">
                        <h4 class="amx-category-card__title"><?php echo esc_html($cat->name); ?></h4>
                        <span class="amx-category-card__count"><?php printf(_n('%s project', '%s projects', $cat->count, 'my-projects'), number_format_i18n($cat->count)); ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else : ?>
            <div class="amx-filter-nav">
                <?php foreach ($categories as $cat) : ?>
                    <a href="<?php echo esc_url(get_term_link($cat)); ?>" class="amx-filter-pill">
                        <?php echo esc_html($cat->name); ?> (<?php echo esc_html($cat->count); ?>)
                    </a>
                <?php endforeach; ?>
            </div>
        <?php
        endif;

        return ob_get_clean();
    }
}
