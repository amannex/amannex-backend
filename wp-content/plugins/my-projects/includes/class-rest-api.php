<?php
/**
 * REST API Extensions for Projects
 *
 * Exposes enhanced project metadata, media, taxonomy arrays,
 * and custom filter parameters for headless frontends.
 *
 * @package Amannex_Projects
 */

if (!defined('ABSPATH')) {
    exit;
}

class Amannex_Projects_REST_API {

    const NAMESPACE = 'amannex/v1';

    public static function init() {
        add_action('rest_api_init', [__CLASS__, 'register_custom_routes']);
        add_action('rest_api_init', [__CLASS__, 'register_rest_fields']);
        add_filter('rest_project_query', [__CLASS__, 'filter_rest_query'], 10, 2);
        add_action('rest_api_init', [__CLASS__, 'handle_cors'], 15);
        add_filter('rest_url', [__CLASS__, 'fix_headless_rest_url'], 10, 1);
    }

    /**
     * Ensure REST API URLs always resolve to WordPress's site_url() in headless setups
     * where home_url() points to a separate frontend domain.
     */
    public static function fix_headless_rest_url($url) {
        $site_url = untrailingslashit(site_url());
        $home_url = untrailingslashit(home_url());

        if ($site_url !== $home_url && strpos($url, $home_url) === 0) {
            return $site_url . substr($url, strlen($home_url));
        }

        return $url;
    }

    /**
     * Enable Cross-Origin Resource Sharing (CORS) for Headless Frontends
     */
    public static function handle_cors() {
        add_filter('rest_pre_serve_request', function ($served, $result, $request, $server) {
            $origin = apply_filters('amannex_projects_cors_origin', '*');
            header('Access-Control-Allow-Origin: ' . esc_attr($origin));
            header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
            header('Access-Control-Allow-Credentials: true');
            header('Access-Control-Allow-Headers: Authorization, Content-Type, X-WP-Wpnonce');
            return $served;
        }, 10, 4);
    }

    /**
     * Register Dedicated Headless Endpoints
     */
    public static function register_custom_routes() {
        // GET /wp-json/amannex/v1/projects
        register_rest_route(self::NAMESPACE, '/projects', [
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => [__CLASS__, 'get_headless_projects'],
            'permission_callback' => '__return_true',
            'args'                => [
                'per_page' => [
                    'default'           => 10,
                    'sanitize_callback' => 'absint',
                ],
                'page' => [
                    'default'           => 1,
                    'sanitize_callback' => 'absint',
                ],
                'category' => [
                    'sanitize_callback' => 'sanitize_text_field',
                ],
                'tech' => [
                    'sanitize_callback' => 'sanitize_text_field',
                ],
                'status' => [
                    'sanitize_callback' => 'sanitize_key',
                ],
                'featured' => [
                    'sanitize_callback' => 'rest_sanitize_boolean',
                ],
            ],
        ]);

        // GET /wp-json/amannex/v1/projects/{slug}
        register_rest_route(self::NAMESPACE, '/projects/(?P<slug>[a-zA-Z0-9-_]+)', [
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => [__CLASS__, 'get_headless_project_by_slug'],
            'permission_callback' => '__return_true',
        ]);

        // GET /wp-json/amannex/v1/filters
        register_rest_route(self::NAMESPACE, '/filters', [
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => [__CLASS__, 'get_headless_filters'],
            'permission_callback' => '__return_true',
        ]);
    }

    /**
     * Fetch formatted headless projects collection
     */
    public static function get_headless_projects($request) {
        $paged    = $request->get_param('page') ?: 1;
        $per_page = $request->get_param('per_page') ?: 10;
        $category = $request->get_param('category');
        $tech     = $request->get_param('tech');
        $status   = $request->get_param('status');
        $featured = $request->get_param('featured');
        $search   = $request->get_param('search');

        $query_args = [
            'post_type'      => 'project',
            'post_status'    => 'publish',
            'posts_per_page' => $per_page,
            'paged'          => $paged,
            'orderby'        => $request->get_param('orderby') ?: 'date',
            'order'          => $request->get_param('order') ?: 'DESC',
        ];

        if (!empty($search)) {
            $query_args['s'] = sanitize_text_field($search);
        }

        $tax_query = [];
        if (!empty($category)) {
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
            $query_args['tax_query'] = $tax_query;
        }

        $meta_query = [];
        if ($featured !== null) {
            $meta_query[] = [
                'key'     => 'featured_project',
                'value'   => $featured ? '1' : '0',
                'compare' => '=',
            ];
        }

        if (!empty($status)) {
            $meta_query[] = [
                'key'     => 'project_status',
                'value'   => $status,
                'compare' => '=',
            ];
        }

        if (!empty($meta_query)) {
            $query_args['meta_query'] = $meta_query;
        }

        $query = new WP_Query($query_args);
        $data  = [];

        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $data[] = self::format_headless_project(get_the_ID(), false);
            }
            wp_reset_postdata();
        }

        $response = rest_ensure_response($data);
        $response->header('X-WP-Total', (int) $query->found_posts);
        $response->header('X-WP-TotalPages', (int) $query->max_num_pages);
        return $response;
    }

    /**
     * Fetch single headless project by slug
     */
    public static function get_headless_project_by_slug($request) {
        $slug = sanitize_title($request->get_param('slug'));

        $query = new WP_Query([
            'post_type'      => 'project',
            'name'           => $slug,
            'posts_per_page' => 1,
            'post_status'    => 'publish',
        ]);

        if (!$query->have_posts()) {
            return new WP_Error('project_not_found', __('Project not found', 'my-projects'), ['status' => 404]);
        }

        $post = $query->posts[0];
        return rest_ensure_response(self::format_headless_project($post->ID, true));
    }

    /**
     * Fetch taxonomy filters for headless frontend
     */
    public static function get_headless_filters() {
        $categories = get_terms([
            'taxonomy'   => 'project_category',
            'hide_empty' => true,
        ]);

        $tech = get_terms([
            'taxonomy'   => 'project_tech',
            'hide_empty' => true,
        ]);

        $format_terms = function ($terms) {
            if (empty($terms) || is_wp_error($terms)) {
                return [];
            }
            return array_map(function ($term) {
                return [
                    'id'    => (int) $term->term_id,
                    'name'  => $term->name,
                    'slug'  => $term->slug,
                    'count' => (int) $term->count,
                ];
            }, $terms);
        };

        return rest_ensure_response([
            'categories'   => $format_terms($categories),
            'technologies' => $format_terms($tech),
        ]);
    }

    /**
     * Format an attachment ID into responsive ProjectImage structure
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
     * Parse comma-separated services into a clean string array
     */
    private static function get_services_list($id) {
        $raw = get_post_meta($id, 'project_services', true);
        if (empty($raw)) {
            return [];
        }
        return array_values(array_filter(array_map('trim', explode(',', $raw))));
    }

    /**
     * Build full documentary case study chapters
     */
    private static function get_case_study_data($id) {
        return [
            'context'    => get_post_meta($id, 'project_context', true) ?: '',
            'challenge'  => get_post_meta($id, 'project_challenge', true) ?: '',
            'discovery'  => get_post_meta($id, 'project_discovery', true) ?: '',
            'strategy'   => get_post_meta($id, 'project_strategy', true) ?: '',
            'making_of'  => get_post_meta($id, 'project_making_of', true) ?: '',
            'solution'   => get_post_meta($id, 'project_solution', true) ?: '',
            'reveal'     => get_post_meta($id, 'project_reveal', true) ?: '',
            'results'    => get_post_meta($id, 'project_results', true) ?: '',
            'reflection' => get_post_meta($id, 'project_reflection', true) ?: '',
        ];
    }

    /**
     * Build Before/After comparison object or null if incomplete
     */
    private static function get_before_after_data($id) {
        $before_id = intval(get_post_meta($id, 'project_before_image_id', true));
        $after_id  = intval(get_post_meta($id, 'project_after_image_id', true));

        if (!$before_id || !$after_id) {
            return null;
        }

        $title  = get_the_title($id);
        $before = self::format_image_data($before_id, $title . ' before');
        $after  = self::format_image_data($after_id, $title . ' after');

        if (!$before || !$after) {
            return null;
        }

        $data = [
            'before' => $before,
            'after'  => $after,
        ];

        $label   = get_post_meta($id, 'project_before_after_label', true);
        $caption = get_post_meta($id, 'project_before_after_caption', true);

        if (!empty($label)) {
            $data['label'] = $label;
        }
        if (!empty($caption)) {
            $data['caption'] = $caption;
        }

        return $data;
    }

    /**
     * Build gallery array from attachment IDs
     */
    private static function get_gallery_data($id) {
        $raw_gallery = get_post_meta($id, 'project_gallery', true);
        if (empty($raw_gallery)) {
            return [];
        }

        $ids     = array_filter(array_map('intval', explode(',', $raw_gallery)));
        $gallery = [];
        foreach ($ids as $img_id) {
            $img = self::format_image_data($img_id);
            if ($img) {
                $gallery[] = $img;
            }
        }
        return $gallery;
    }

    /**
     * Build testimonial object or null
     */
    private static function get_testimonial_data($id) {
        $quote = get_post_meta($id, 'project_testimonial_quote', true);
        if (empty($quote)) {
            return null;
        }
        return [
            'quote'  => $quote,
            'author' => get_post_meta($id, 'project_testimonial_author', true) ?: '',
            'role'   => get_post_meta($id, 'project_testimonial_role', true) ?: '',
        ];
    }

    /**
     * Build related projects summary with category badge
     */
    private static function get_related_projects_data($id, $limit = 3) {
        if (!function_exists('amannex_get_related_projects')) {
            return [];
        }

        $query   = amannex_get_related_projects($id, $limit);
        $related = [];

        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $r_id  = get_the_ID();
                $terms = get_the_terms($r_id, 'project_category');
                $cat   = (!empty($terms) && !is_wp_error($terms)) ? $terms[0]->name : '';

                $related[] = [
                    'id'             => $r_id,
                    'title'          => get_the_title($r_id),
                    'slug'           => get_post_field('post_name', $r_id),
                    'link'           => get_permalink($r_id),
                    'subtitle'       => get_post_meta($r_id, 'project_subtitle', true) ?: '',
                    'category'       => $cat,
                    'featured_image' => get_the_post_thumbnail_url($r_id, 'medium') ?: null,
                ];
            }
            wp_reset_postdata();
        }

        return $related;
    }

    /**
     * Format a single project post for clean headless consumption
     */
    public static function format_headless_project($id, $full_details = true) {
        $thumb_id     = get_post_thumbnail_id($id);
        $featured_img = self::format_image_data($thumb_id, get_the_title($id));

        $get_term_data = function ($taxonomy) use ($id) {
            $terms = get_the_terms($id, $taxonomy);
            if (empty($terms) || is_wp_error($terms)) {
                return [];
            }
            return array_map(function ($t) {
                return [
                    'id'   => (int) $t->term_id,
                    'name' => $t->name,
                    'slug' => $t->slug,
                ];
            }, $terms);
        };

        $project = [
            'id'             => $id,
            'title'          => get_the_title($id),
            'slug'           => get_post_field('post_name', $id),
            'subtitle'       => get_post_meta($id, 'project_subtitle', true) ?: '',
            'excerpt'        => get_the_excerpt($id),
            'client'         => get_post_meta($id, 'client_name', true) ?: '',
            'role'           => get_post_meta($id, 'project_role', true) ?: '',
            'industry'       => get_post_meta($id, 'project_industry', true) ?: '',
            'services'       => self::get_services_list($id),
            'year'           => get_post_meta($id, 'project_year', true) ?: '',
            'status'         => get_post_meta($id, 'project_status', true) ?: 'completed',
            'featured'       => (bool) get_post_meta($id, 'featured_project', true),
            'featured_image' => $featured_img,
            'links'          => [
                'demo'   => get_post_meta($id, 'project_url', true) ?: '',
                'github' => get_post_meta($id, 'github_url', true) ?: '',
            ],
            'categories'     => $get_term_data('project_category'),
            'technologies'   => $get_term_data('project_tech'),
            'date'           => get_the_date('c', $id),
            'modified'       => get_the_modified_date('c', $id),
        ];

        if ($full_details) {
            $post = get_post($id);
            $project['content']          = apply_filters('the_content', $post->post_content);
            $project['case_study']       = self::get_case_study_data($id);
            $project['before_after']     = self::get_before_after_data($id);
            $project['gallery']          = self::get_gallery_data($id);
            $project['testimonial']      = self::get_testimonial_data($id);
            $project['related_projects'] = self::get_related_projects_data($id, 3);
        }

        return $project;
    }

    /**
     * Register Custom Fields in WP REST API
     */
    public static function register_rest_fields() {
        // 1. Categories Array
        register_rest_field('project', 'project_categories_data', [
            'get_callback' => function ($post_arr) {
                $terms = get_the_terms($post_arr['id'], 'project_category');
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
                'description' => 'List of assigned project categories with IDs, names, and slugs.',
                'type'        => 'array',
            ],
        ]);

        // 2. Technologies Array
        register_rest_field('project', 'project_technologies_data', [
            'get_callback' => function ($post_arr) {
                $terms = get_the_terms($post_arr['id'], 'project_tech');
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
                'description' => 'List of assigned technologies with IDs, names, and slugs.',
                'type'        => 'array',
            ],
        ]);

        // 3. Featured Image Object (all standard sizes + alt text)
        register_rest_field('project', 'featured_media_data', [
            'get_callback' => function ($post_arr) {
                $thumb_id = get_post_thumbnail_id($post_arr['id']);
                return self::format_image_data($thumb_id, get_the_title($post_arr['id']));
            },
            'schema' => [
                'description' => 'Full URLs for various responsive image sizes of the cover image.',
                'type'        => 'object',
            ],
        ]);

        // 4. Case Study Details Bundle
        register_rest_field('project', 'case_study', [
            'get_callback' => function ($post_arr) {
                $id = $post_arr['id'];
                return array_merge([
                    'subtitle' => get_post_meta($id, 'project_subtitle', true) ?: '',
                    'client'   => get_post_meta($id, 'client_name', true) ?: '',
                    'role'     => get_post_meta($id, 'project_role', true) ?: '',
                    'industry' => get_post_meta($id, 'project_industry', true) ?: '',
                    'services' => self::get_services_list($id),
                    'year'     => get_post_meta($id, 'project_year', true) ?: '',
                    'status'   => get_post_meta($id, 'project_status', true) ?: 'completed',
                    'url'      => get_post_meta($id, 'project_url', true) ?: '',
                    'github'   => get_post_meta($id, 'github_url', true) ?: '',
                    'featured' => (bool) get_post_meta($id, 'featured_project', true),
                ], self::get_case_study_data($id));
            },
            'schema' => [
                'description' => 'Clean structured case-study and project metadata.',
                'type'        => 'object',
            ],
        ]);

        // 5. Before & After Comparison
        register_rest_field('project', 'before_after', [
            'get_callback' => function ($post_arr) {
                return self::get_before_after_data($post_arr['id']);
            },
            'schema' => [
                'description' => 'Before and after visual comparison data.',
                'type'        => 'object',
            ],
        ]);

        // 6. Screenshot & Media Gallery
        register_rest_field('project', 'gallery_images', [
            'get_callback' => function ($post_arr) {
                return self::get_gallery_data($post_arr['id']);
            },
            'schema' => [
                'description' => 'List of project screenshot and media gallery items.',
                'type'        => 'array',
            ],
        ]);

        // 7. Testimonial
        register_rest_field('project', 'testimonial', [
            'get_callback' => function ($post_arr) {
                return self::get_testimonial_data($post_arr['id']);
            },
            'schema' => [
                'description' => 'Client testimonial details for the project.',
                'type'        => 'object',
            ],
        ]);

        // 8. Related Projects
        register_rest_field('project', 'related_projects', [
            'get_callback' => function ($post_arr) {
                return self::get_related_projects_data($post_arr['id'], 3);
            },
            'schema' => [
                'description' => 'Summary of related projects based on shared categories or tech stack.',
                'type'        => 'array',
            ],
        ]);
    }

    /**
     * Filter projects by featured=true or status via REST API query parameters
     * Example: /wp-json/wp/v2/projects?featured=1
     */
    public static function filter_rest_query($args, $request) {
        $meta_query = isset($args['meta_query']) ? (array) $args['meta_query'] : [];

        // Filter by featured
        if ($request->get_param('featured') !== null) {
            $is_featured = rest_sanitize_boolean($request->get_param('featured'));
            $meta_query[] = [
                'key'     => 'featured_project',
                'value'   => $is_featured ? '1' : '0',
                'compare' => '=',
            ];
        }

        // Filter by status (completed, in_progress, etc.)
        if ($request->get_param('status') !== null) {
            $status = sanitize_key($request->get_param('status'));
            $meta_query[] = [
                'key'     => 'project_status',
                'value'   => $status,
                'compare' => '=',
            ];
        }

        if (!empty($meta_query)) {
            $args['meta_query'] = $meta_query;
        }

        return $args;
    }
}
