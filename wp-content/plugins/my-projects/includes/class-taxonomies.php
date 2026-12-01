<?php
/**
 * Taxonomies Registration: Project Categories & Technologies
 *
 * @package Amannex_Projects
 */

if (!defined('ABSPATH')) {
    exit;
}

class Amannex_Projects_Taxonomies {

    public static function init() {
        add_action('init', [__CLASS__, 'register_taxonomies'], 0);
    }

    /**
     * Register Project Taxonomies
     */
    public static function register_taxonomies() {
        // 1. Project Categories (Hierarchical, e.g. Full-Stack, Web Development, Mobile Apps, AI/ML)
        $cat_labels = [
            'name'              => _x('Project Categories', 'taxonomy general name', 'my-projects'),
            'singular_name'     => _x('Project Category', 'taxonomy singular name', 'my-projects'),
            'search_items'      => __('Search Project Categories', 'my-projects'),
            'all_items'         => __('All Project Categories', 'my-projects'),
            'parent_item'       => __('Parent Category', 'my-projects'),
            'parent_item_colon' => __('Parent Category:', 'my-projects'),
            'edit_item'         => __('Edit Category', 'my-projects'),
            'update_item'       => __('Update Category', 'my-projects'),
            'add_new_item'      => __('Add New Category', 'my-projects'),
            'new_item_name'     => __('New Category Name', 'my-projects'),
            'menu_name'         => __('Categories', 'my-projects'),
        ];

        register_taxonomy('project_category', ['project'], apply_filters('amannex_projects_category_args', [
            'hierarchical'      => true,
            'labels'            => $cat_labels,
            'show_ui'           => true,
            'show_admin_column' => true,
            'query_var'         => true,
            'show_in_rest'      => true,
            'rest_base'         => 'project_categories',
            'rewrite'           => ['slug' => 'project-category', 'with_front' => false],
        ]));

        // 2. Project Technologies (Non-hierarchical, e.g. Next.js, React, Tailwind CSS, Docker, Python)
        $tech_labels = [
            'name'                       => _x('Technologies', 'taxonomy general name', 'my-projects'),
            'singular_name'              => _x('Technology', 'taxonomy singular name', 'my-projects'),
            'search_items'               => __('Search Technologies', 'my-projects'),
            'popular_items'              => __('Popular Technologies', 'my-projects'),
            'all_items'                  => __('All Technologies', 'my-projects'),
            'edit_item'                  => __('Edit Technology', 'my-projects'),
            'update_item'                => __('Update Technology', 'my-projects'),
            'add_new_item'               => __('Add New Technology', 'my-projects'),
            'new_item_name'              => __('New Technology Name', 'my-projects'),
            'separate_items_with_commas' => __('Separate technologies with commas', 'my-projects'),
            'add_or_remove_items'        => __('Add or remove technologies', 'my-projects'),
            'choose_from_most_used'      => __('Choose from most used technologies', 'my-projects'),
            'not_found'                  => __('No technologies found.', 'my-projects'),
            'menu_name'                  => __('Technologies', 'my-projects'),
        ];

        register_taxonomy('project_tech', ['project'], apply_filters('amannex_projects_tech_args', [
            'hierarchical'          => false,
            'labels'                => $tech_labels,
            'show_ui'               => true,
            'show_admin_column'     => true,
            'update_count_callback' => '_update_post_term_count',
            'query_var'             => true,
            'show_in_rest'          => true,
            'rest_base'             => 'project_technologies',
            'rewrite'               => ['slug' => 'technology', 'with_front' => false],
        ]));
    }
}
