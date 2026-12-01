<?php
/**
 * Server-Side AJAX Filtering Engine
 *
 * Handles live AJAX category, tech, status filtering, custom sorting,
 * and dynamic pagination without page refreshes.
 *
 * @package Amannex_Projects
 */

if (!defined('ABSPATH')) {
    exit;
}

class Amannex_Projects_AJAX {

    public static function init() {
        add_action('wp_ajax_amannex_filter_projects', [__CLASS__, 'handle_filter_request']);
        add_action('wp_ajax_nopriv_amannex_filter_projects', [__CLASS__, 'handle_filter_request']);
    }

    /**
     * Process AJAX Project Filtering Request
     */
    public static function handle_filter_request() {
        check_ajax_referer('amannex_projects_nonce', 'nonce');

        $paged          = isset($_POST['page']) ? max(1, intval($_POST['page'])) : 1;
        $posts_per_page = isset($_POST['posts_per_page']) ? intval($_POST['posts_per_page']) : 6;
        $category       = isset($_POST['category']) ? sanitize_text_field($_POST['category']) : '';
        $tech           = isset($_POST['tech']) ? sanitize_text_field($_POST['tech']) : '';
        $status         = isset($_POST['status']) ? sanitize_key($_POST['status']) : '';
        $orderby        = isset($_POST['orderby']) ? sanitize_key($_POST['orderby']) : 'date';
        $order          = isset($_POST['order']) && strtoupper($_POST['order']) === 'ASC' ? 'ASC' : 'DESC';
        $featured       = isset($_POST['featured']) ? sanitize_text_field($_POST['featured']) : '';

        // Query args
        $args = [
            'post_type'      => 'project',
            'post_status'    => 'publish',
            'posts_per_page' => $posts_per_page,
            'paged'          => $paged,
            'orderby'        => $orderby,
            'order'          => $order,
        ];

        // Tax Query
        $tax_query = [];
        if (!empty($category) && $category !== '*') {
            $tax_query[] = [
                'taxonomy' => 'project_category',
                'field'    => 'slug',
                'terms'    => array_map('trim', explode(',', $category)),
            ];
        }

        if (!empty($tech)) {
            $tax_query[] = [
                'taxonomy' => 'project_tech',
                'field'    => 'slug',
                'terms'    => array_map('trim', explode(',', $tech)),
            ];
        }

        if (!empty($tax_query)) {
            $tax_query['relation'] = 'AND';
            $args['tax_query'] = $tax_query;
        }

        // Meta Query
        $meta_query = [];
        if (!empty($status)) {
            $meta_query[] = [
                'key'     => 'project_status',
                'value'   => $status,
                'compare' => '=',
            ];
        }

        if (!empty($featured) && in_array($featured, ['1', 'true', 'yes'], true)) {
            $meta_query[] = [
                'key'     => 'featured_project',
                'value'   => '1',
                'compare' => '=',
            ];
        }

        if (!empty($meta_query)) {
            $args['meta_query'] = $meta_query;
        }

        $query = new WP_Query($args);

        ob_start();
        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                amannex_get_template_part('parts/project-card');
            }
            wp_reset_postdata();
        } else {
            ?>
            <div class="amx-empty-state amx-filter-empty" style="grid-column: 1 / -1;">
                <div class="amx-empty-state__icon">📁</div>
                <h3><?php _e('No Projects Found', 'my-projects'); ?></h3>
                <p><?php _e('No matching projects found with the selected filters.', 'my-projects'); ?></p>
            </div>
            <?php
        }
        $html = ob_get_clean();

        // Generate pagination links
        $pagination_html = '';
        if ($query->max_num_pages > 1) {
            $pagination_html = paginate_links([
                'total'     => $query->max_num_pages,
                'current'   => $paged,
                'prev_text' => '&larr; ' . __('Previous', 'my-projects'),
                'next_text' => __('Next', 'my-projects') . ' &rarr;',
                'type'      => 'plain',
            ]);
        }

        wp_send_json_success([
            'html'          => $html,
            'pagination'    => $pagination_html,
            'max_num_pages' => $query->max_num_pages,
            'total_found'   => $query->found_posts,
            'current_page'  => $paged,
        ]);
    }
}
