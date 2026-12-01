<?php
/**
 * Gutenberg Blocks Integration
 *
 * Registers native WordPress Block Editor blocks:
 * 1. amannex/project-grid
 * 2. amannex/featured-projects
 * 3. amannex/project-filter
 *
 * @package Amannex_Projects
 */

if (!defined('ABSPATH')) {
    exit;
}

class Amannex_Projects_Blocks {

    public static function init() {
        add_action('init', [__CLASS__, 'register_blocks']);
        add_filter('block_categories_all', [__CLASS__, 'register_block_category'], 10, 2);
    }

    /**
     * Add "Amannex Projects" block category in Gutenberg
     */
    public static function register_block_category($categories, $post) {
        return array_merge([
            [
                'slug'  => 'amannex',
                'title' => __('Amannex Projects', 'my-projects'),
                'icon'  => 'portfolio',
            ],
        ], $categories);
    }

    /**
     * Register Gutenberg blocks
     */
    public static function register_blocks() {
        if (!function_exists('register_block_type')) {
            return;
        }

        // Register Block Editor Script
        wp_register_script(
            'amannex-blocks-editor',
            AMANNEX_PROJECTS_URL . 'assets/js/blocks.js',
            ['wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render'],
            AMANNEX_PROJECTS_VERSION,
            true
        );

        // Fetch categories for editor dropdown
        $categories_list = [];
        $terms = get_terms([
            'taxonomy'   => 'project_category',
            'hide_empty' => false,
        ]);

        if (!empty($terms) && !is_wp_error($terms)) {
            foreach ($terms as $term) {
                $categories_list[] = [
                    'label' => $term->name,
                    'value' => $term->slug,
                ];
            }
        }

        wp_localize_script('amannex-blocks-editor', 'amannexBlockData', [
            'categories' => $categories_list,
        ]);

        // 1. Project Grid Block
        register_block_type('amannex/project-grid', [
            'api_version'     => 2,
            'title'           => __('Project Grid', 'my-projects'),
            'description'     => __('Display a responsive grid of portfolio projects with live filters.', 'my-projects'),
            'category'        => 'amannex',
            'icon'            => 'grid-view',
            'editor_script'   => 'amannex-blocks-editor',
            'editor_style'    => 'amannex-projects-style',
            'style'           => 'amannex-projects-style',
            'render_callback' => [__CLASS__, 'render_project_grid'],
            'attributes'      => [
                'count' => [
                    'type'    => 'number',
                    'default' => 6,
                ],
                'columns' => [
                    'type'    => 'number',
                    'default' => 3,
                ],
                'layout' => [
                    'type'    => 'string',
                    'default' => 'grid',
                ],
                'category' => [
                    'type'    => 'string',
                    'default' => '',
                ],
                'status' => [
                    'type'    => 'string',
                    'default' => '',
                ],
                'showFilter' => [
                    'type'    => 'boolean',
                    'default' => true,
                ],
                'pagination' => [
                    'type'    => 'boolean',
                    'default' => false,
                ],
                'orderby' => [
                    'type'    => 'string',
                    'default' => 'date',
                ],
                'order' => [
                    'type'    => 'string',
                    'default' => 'DESC',
                ],
                'ajax' => [
                    'type'    => 'boolean',
                    'default' => false,
                ],
            ],
        ]);

        // 2. Featured Projects Block
        register_block_type('amannex/featured-projects', [
            'api_version'     => 2,
            'title'           => __('Featured Projects', 'my-projects'),
            'description'     => __('Showcase your starred and high-priority portfolio projects.', 'my-projects'),
            'category'        => 'amannex',
            'icon'            => 'star-filled',
            'editor_script'   => 'amannex-blocks-editor',
            'editor_style'    => 'amannex-projects-style',
            'style'           => 'amannex-projects-style',
            'render_callback' => [__CLASS__, 'render_featured_projects'],
            'attributes'      => [
                'count' => [
                    'type'    => 'number',
                    'default' => 3,
                ],
                'columns' => [
                    'type'    => 'number',
                    'default' => 3,
                ],
                'layout' => [
                    'type'    => 'string',
                    'default' => 'grid',
                ],
            ],
        ]);

        // 3. Project Filter / Categories Block
        register_block_type('amannex/project-filter', [
            'api_version'     => 2,
            'title'           => __('Project Categories / Filter', 'my-projects'),
            'description'     => __('Display project category filter buttons or visual overview cards.', 'my-projects'),
            'category'        => 'amannex',
            'icon'            => 'filter',
            'editor_script'   => 'amannex-blocks-editor',
            'editor_style'    => 'amannex-projects-style',
            'style'           => 'amannex-projects-style',
            'render_callback' => [__CLASS__, 'render_project_filter'],
            'attributes'      => [
                'style' => [
                    'type'    => 'string',
                    'default' => 'pills',
                ],
                'hideEmpty' => [
                    'type'    => 'boolean',
                    'default' => true,
                ],
            ],
        ]);
    }

    /**
     * Render Callback for Project Grid Block
     */
    public static function render_project_grid($attributes) {
        $atts = [
            'count'       => isset($attributes['count']) ? $attributes['count'] : 6,
            'columns'     => isset($attributes['columns']) ? $attributes['columns'] : 3,
            'layout'      => isset($attributes['layout']) ? $attributes['layout'] : 'grid',
            'category'    => isset($attributes['category']) ? $attributes['category'] : '',
            'status'      => isset($attributes['status']) ? $attributes['status'] : '',
            'show_filter' => isset($attributes['showFilter']) && $attributes['showFilter'] ? 'true' : 'false',
            'pagination'  => isset($attributes['pagination']) && $attributes['pagination'] ? 'true' : 'false',
            'ajax'        => isset($attributes['ajax']) && $attributes['ajax'] ? 'true' : 'false',
            'orderby'     => isset($attributes['orderby']) ? $attributes['orderby'] : 'date',
            'order'       => isset($attributes['order']) ? $attributes['order'] : 'DESC',
        ];

        return Amannex_Projects_Shortcodes::render_projects($atts);
    }

    /**
     * Render Callback for Featured Projects Block
     */
    public static function render_featured_projects($attributes) {
        $atts = [
            'count'    => isset($attributes['count']) ? $attributes['count'] : 3,
            'columns'  => isset($attributes['columns']) ? $attributes['columns'] : 3,
            'featured' => 'true',
        ];

        return Amannex_Projects_Shortcodes::render_projects($atts);
    }

    /**
     * Render Callback for Project Filter Block
     */
    public static function render_project_filter($attributes) {
        $atts = [
            'style'      => isset($attributes['style']) ? $attributes['style'] : 'pills',
            'hide_empty' => isset($attributes['hideEmpty']) && $attributes['hideEmpty'] ? 'true' : 'false',
        ];

        return Amannex_Projects_Shortcodes::render_categories($atts);
    }
}
