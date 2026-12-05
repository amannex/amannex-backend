<?php
/**
 * REST API Extensions for Journey
 *
 * Exposes published journey entries, metadata, featured images,
 * and category labels for headless frontends.
 *
 * @package Amannex_Projects
 */

if (!defined('ABSPATH')) {
    exit;
}

class Amannex_Journey_REST_API {

    const NAMESPACE = 'amannex/v1';

    public static function init() {
        add_action('rest_api_init', [__CLASS__, 'register_custom_routes']);
        add_action('rest_api_init', [__CLASS__, 'register_rest_fields']);
        add_filter('rest_journey_query', [__CLASS__, 'filter_rest_query'], 10, 2);
        add_filter('rest_journey_collection_params', [__CLASS__, 'extend_collection_params']);
    }

    /**
     * Register Dedicated Headless Endpoints
     */
    public static function register_custom_routes() {
        // GET /wp-json/amannex/v1/journeys
        register_rest_route(self::NAMESPACE, '/journeys', [
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => [__CLASS__, 'get_headless_journeys'],
            'permission_callback' => '__return_true',
            'args'                => [
                'per_page' => [
                    'default'           => 50,
                    'sanitize_callback' => 'absint',
                ],
                'page' => [
                    'default'           => 1,
                    'sanitize_callback' => 'absint',
                ],
                'category' => [
                    'sanitize_callback' => 'sanitize_text_field',
                ],
                'featured' => [
                    'sanitize_callback' => 'rest_sanitize_boolean',
                ],
            ],
        ]);

        // GET /wp-json/amannex/v1/journeys/{slug}
        register_rest_route(self::NAMESPACE, '/journeys/(?P<slug>[a-zA-Z0-9-_]+)', [
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => [__CLASS__, 'get_headless_journey_by_slug'],
            'permission_callback' => '__return_true',
        ]);
    }

    /**
     * Fetch published journey entries ordered by display_order ASC
     */
    public static function get_headless_journeys($request) {
        $paged    = max(1, intval($request->get_param('page') ?: 1));
        $per_page = min(100, max(1, intval($request->get_param('per_page') ?: 50)));
        $category = $request->get_param('category');
        $featured = $request->get_param('featured');

        $query_args = [
            'post_type'      => 'journey',
            'post_status'    => 'publish',
            'posts_per_page' => $per_page,
            'paged'          => $paged,
            'orderby'        => [
                'menu_order' => 'ASC',
                'date'       => 'DESC',
                'ID'         => 'DESC',
            ],
        ];

        if (!empty($category)) {
            $query_args['tax_query'] = [
                [
                    'taxonomy' => 'journey_category',
                    'field'    => 'slug',
                    'terms'    => array_map('trim', explode(',', $category)),
                ],
            ];
        }

        if ($featured !== null) {
            $query_args['meta_query'] = [
                [
                    'key'     => 'journey_featured',
                    'value'   => $featured ? '1' : '0',
                    'compare' => '=',
                ],
            ];
        }

        $query = new WP_Query($query_args);
        $data  = [];

        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $data[] = self::format_headless_journey(get_the_ID());
            }
            wp_reset_postdata();
        }

        // Ensure strict numeric sorting by display_order ASC, then newest entries first
        usort($data, function ($a, $b) {
            if ($a['display_order'] !== $b['display_order']) {
                return $a['display_order'] <=> $b['display_order'];
            }
            $date_a = strtotime($a['date'] ?? '') ?: 0;
            $date_b = strtotime($b['date'] ?? '') ?: 0;
            if ($date_a !== $date_b) {
                return $date_b <=> $date_a;
            }
            return $b['id'] <=> $a['id'];
        });

        $response = rest_ensure_response($data);
        $response->header('X-WP-Total', (int) $query->found_posts);
        $response->header('X-WP-TotalPages', (int) $query->max_num_pages);
        return $response;
    }

    /**
     * Fetch single published journey entry by slug
     */
    public static function get_headless_journey_by_slug($request) {
        $slug = sanitize_title($request->get_param('slug'));

        $query = new WP_Query([
            'post_type'      => 'journey',
            'name'           => $slug,
            'posts_per_page' => 1,
            'post_status'    => 'publish',
        ]);

        if (!$query->have_posts()) {
            return new WP_Error('journey_not_found', __('Journey entry not found', 'my-projects'), ['status' => 404]);
        }

        return rest_ensure_response(self::format_headless_journey($query->posts[0]->ID));
    }

    /**
     * Format attachment ID into responsive image structure
     */
    private static function format_image_data($img_id, $fallback_alt = '') {
        $img_id = intval($img_id);
        if (!$img_id) {
            return null;
        }

        $src = wp_get_attachment_image_src($img_id, 'full');
        if (!$src) {
            return null;
        }

        return [
            'id'        => $img_id,
            'thumbnail' => wp_get_attachment_image_url($img_id, 'thumbnail') ?: $src[0],
            'medium'    => wp_get_attachment_image_url($img_id, 'medium') ?: $src[0],
            'large'     => wp_get_attachment_image_url($img_id, 'large') ?: $src[0],
            'full'      => $src[0],
            'width'     => $src[1],
            'height'    => $src[2],
            'alt'       => get_post_meta($img_id, '_wp_attachment_image_alt', true) ?: $fallback_alt,
        ];
    }

    /**
     * Format a single journey post for headless frontend consumption
     */
    public static function format_headless_journey($id) {
        $post         = get_post($id);
        $title        = get_the_title($id);
        $thumb_id     = get_post_thumbnail_id($id);
        $featured_img = self::format_image_data($thumb_id, $title);

        $terms = get_the_terms($id, 'journey_category');
        $categories = [];
        if (!empty($terms) && !is_wp_error($terms)) {
            $categories = array_map(function ($term) {
                return [
                    'id'   => (int) $term->term_id,
                    'name' => $term->name,
                    'slug' => $term->slug,
                ];
            }, $terms);
        }

        $short_description = get_post_meta($id, 'journey_short_description', true);
        if ($short_description === '') {
            $short_description = get_the_excerpt($id);
        }

        $detailed_story = get_post_meta($id, 'journey_detailed_story', true);
        if ($detailed_story === '' && $post && !empty($post->post_content)) {
            $detailed_story = apply_filters('the_content', $post->post_content);
        } elseif ($detailed_story !== '') {
            $detailed_story = wpautop(wp_kses_post($detailed_story));
        }

        $display_order_meta = get_post_meta($id, 'journey_display_order', true);
        $display_order      = ($display_order_meta !== '' && $display_order_meta !== false)
            ? intval($display_order_meta)
            : intval(get_post_field('menu_order', $id));

        return [
            'id'                => (int) $id,
            'title'             => $title,
            'slug'              => get_post_field('post_name', $id),
            'year'              => get_post_meta($id, 'journey_year', true) ?: '',
            'short_description' => $short_description ?: '',
            'detailed_story'    => $detailed_story ?: '',
            'display_order'     => $display_order,
            'external_url'      => get_post_meta($id, 'journey_external_url', true) ?: '',
            'featured'          => (bool) get_post_meta($id, 'journey_featured', true),
            'category'          => !empty($categories) ? $categories[0]['name'] : '',
            'categories'        => $categories,
            'featured_image'    => $featured_img,
            'date'              => get_the_date('c', $id),
            'modified'          => get_the_modified_date('c', $id),
        ];
    }

    /**
     * Register Custom Fields on Native /wp-json/wp/v2/journeys Endpoint
     */
    public static function register_rest_fields() {
        register_rest_field('journey', 'journey_categories_data', [
            'get_callback' => function ($post_arr) {
                $terms = get_the_terms($post_arr['id'], 'journey_category');
                if (empty($terms) || is_wp_error($terms)) {
                    return [];
                }
                return array_map(function ($term) {
                    return [
                        'id'   => (int) $term->term_id,
                        'name' => $term->name,
                        'slug' => $term->slug,
                    ];
                }, $terms);
            },
            'schema' => [
                'description' => 'Assigned journey categories.',
                'type'        => 'array',
            ],
        ]);

        register_rest_field('journey', 'featured_media_data', [
            'get_callback' => function ($post_arr) {
                $thumb_id = get_post_thumbnail_id($post_arr['id']);
                return self::format_image_data($thumb_id, get_the_title($post_arr['id']));
            },
            'schema' => [
                'description' => 'Responsive image URLs for the journey featured image.',
                'type'        => 'object',
            ],
        ]);

        register_rest_field('journey', 'journey_details', [
            'get_callback' => function ($post_arr) {
                $formatted = self::format_headless_journey($post_arr['id']);
                return [
                    'year'              => $formatted['year'],
                    'short_description' => $formatted['short_description'],
                    'detailed_story'    => $formatted['detailed_story'],
                    'display_order'     => $formatted['display_order'],
                    'external_url'      => $formatted['external_url'],
                    'featured'          => $formatted['featured'],
                    'category'          => $formatted['category'],
                ];
            },
            'schema' => [
                'description' => 'Structured journey milestone metadata.',
                'type'        => 'object',
            ],
        ]);
    }

    /**
     * Allow ordering by menu_order on native /wp-json/wp/v2/journeys
     */
    public static function extend_collection_params($params) {
        if (isset($params['orderby']['enum']) && is_array($params['orderby']['enum'])) {
            $params['orderby']['enum'][] = 'menu_order';
        }
        return $params;
    }

    /**
     * Support featured filter on native /wp-json/wp/v2/journeys
     */
    public static function filter_rest_query($args, $request) {
        if ($request->get_param('featured') !== null) {
            $is_featured = rest_sanitize_boolean($request->get_param('featured'));
            $meta_query  = isset($args['meta_query']) ? (array) $args['meta_query'] : [];
            $meta_query[] = [
                'key'     => 'journey_featured',
                'value'   => $is_featured ? '1' : '0',
                'compare' => '=',
            ];
            $args['meta_query'] = $meta_query;
        }
        return $args;
    }
}
