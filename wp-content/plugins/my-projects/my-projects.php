<?php
/**
 * Plugin Name: Amannex Projects
 * Plugin URI: https://amannex.me
 * Description: Standalone, reusable portfolio and case-study content engine for WordPress with CPT, taxonomies, custom fields, REST API, and theme-independent templates.
 * Version: 2.0.0
 * Author: Aman Saifi
 * Author URI: https://amannex.me
 * Text Domain: my-projects
 * Domain Path: /languages
 *
 * @package Amannex_Projects
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

// Plugin Constants
define('AMANNEX_PROJECTS_VERSION', '2.0.0');
define('AMANNEX_PROJECTS_FILE', __FILE__);
define('AMANNEX_PROJECTS_PATH', plugin_dir_path(__FILE__));
define('AMANNEX_PROJECTS_URL', plugin_dir_url(__FILE__));

/**
 * Load Modular Classes
 */
require_once AMANNEX_PROJECTS_PATH . 'includes/class-cpt.php';
require_once AMANNEX_PROJECTS_PATH . 'includes/class-taxonomies.php';
require_once AMANNEX_PROJECTS_PATH . 'includes/class-meta-fields.php';
require_once AMANNEX_PROJECTS_PATH . 'includes/class-template-loader.php';
require_once AMANNEX_PROJECTS_PATH . 'includes/class-rest-api.php';
require_once AMANNEX_PROJECTS_PATH . 'includes/class-shortcodes.php';
require_once AMANNEX_PROJECTS_PATH . 'includes/class-blocks.php';
require_once AMANNEX_PROJECTS_PATH . 'includes/class-ajax.php';
require_once AMANNEX_PROJECTS_PATH . 'includes/class-import-export.php';
require_once AMANNEX_PROJECTS_PATH . 'includes/class-webhooks.php';
require_once AMANNEX_PROJECTS_PATH . 'includes/class-journey-cpt.php';
require_once AMANNEX_PROJECTS_PATH . 'includes/class-journey-taxonomies.php';
require_once AMANNEX_PROJECTS_PATH . 'includes/class-journey-meta-fields.php';
require_once AMANNEX_PROJECTS_PATH . 'includes/class-journey-rest-api.php';

/**
 * Initialize Plugin Components
 */
function amannex_projects_init() {
    Amannex_Projects_CPT::init();
    Amannex_Projects_Taxonomies::init();
    Amannex_Projects_Meta_Fields::init();
    Amannex_Projects_Template_Loader::init();
    Amannex_Projects_REST_API::init();
    Amannex_Projects_Shortcodes::init();
    Amannex_Projects_Blocks::init();
    Amannex_Projects_AJAX::init();
    Amannex_Projects_Import_Export::init();
    Amannex_Projects_Webhooks::init();

    Amannex_Journey_CPT::init();
    Amannex_Journey_Taxonomies::init();
    Amannex_Journey_Meta_Fields::init();
    Amannex_Journey_REST_API::init();
}
add_action('plugins_loaded', 'amannex_projects_init');

/**
 * Public Helper Functions for Themes & Templates
 */

/**
 * Retrieve projects with custom query args
 *
 * @param array $args
 * @return WP_Query
 */
function amannex_get_projects($args = []) {
    $defaults = [
        'post_type'      => 'project',
        'post_status'    => 'publish',
        'posts_per_page' => 9,
    ];

    return new WP_Query(wp_parse_args($args, $defaults));
}

/**
 * Retrieve only featured projects
 *
 * @param int $limit
 * @return WP_Query
 */
function amannex_get_featured_projects($limit = 3) {
    return amannex_get_projects([
        'posts_per_page' => $limit,
        'meta_query'     => [
            [
                'key'     => 'featured_project',
                'value'   => '1',
                'compare' => '=',
            ],
        ],
    ]);
}

/**
 * Retrieve related projects based on shared categories and technologies
 *
 * @param int $post_id
 * @param int $limit
 * @return WP_Query
 */
function amannex_get_related_projects($post_id = null, $limit = 3) {
    $post_id = $post_id ?: get_the_ID();
    if (!$post_id) {
        return new WP_Query();
    }

    $categories   = wp_get_post_terms($post_id, 'project_category', ['fields' => 'ids']);
    $technologies = wp_get_post_terms($post_id, 'project_tech', ['fields' => 'ids']);

    $tax_query = ['relation' => 'OR'];
    if (!empty($categories) && !is_wp_error($categories)) {
        $tax_query[] = [
            'taxonomy' => 'project_category',
            'field'    => 'term_id',
            'terms'    => $categories,
        ];
    }
    if (!empty($technologies) && !is_wp_error($technologies)) {
        $tax_query[] = [
            'taxonomy' => 'project_tech',
            'field'    => 'term_id',
            'terms'    => $technologies,
        ];
    }

    $args = [
        'post_type'      => 'project',
        'post_status'    => 'publish',
        'posts_per_page' => $limit,
        'post__not_in'   => [$post_id],
        'orderby'        => 'rand',
    ];

    if (count($tax_query) > 1) {
        $args['tax_query'] = $tax_query;
    }

    $query = new WP_Query($args);

    // Fallback to recent projects if no shared taxonomies match
    if (!$query->have_posts()) {
        unset($args['tax_query']);
        $args['orderby'] = 'date';
        $args['order']   = 'DESC';
        $query = new WP_Query($args);
    }

    return $query;
}

/**
 * Backward compatibility wrapper
 */
function amannex_register_projects_cpt() {
    Amannex_Projects_CPT::register_post_type();
    Amannex_Projects_Taxonomies::register_taxonomies();
}

/**
 * Activation / Deactivation Hooks
 */
register_activation_hook(__FILE__, function () {
    Amannex_Projects_CPT::register_post_type();
    Amannex_Projects_Taxonomies::register_taxonomies();
    Amannex_Journey_CPT::register_post_type();
    Amannex_Journey_Taxonomies::register_taxonomies();
    flush_rewrite_rules();
});

register_deactivation_hook(__FILE__, function () {
    flush_rewrite_rules();
});
