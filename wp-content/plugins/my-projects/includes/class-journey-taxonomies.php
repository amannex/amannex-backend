<?php
/**
 * Taxonomies Registration: Journey Categories
 *
 * @package Amannex_Projects
 */

if (!defined('ABSPATH')) {
    exit;
}

class Amannex_Journey_Taxonomies {

    const TAXONOMY = 'journey_category';

    public static function init() {
        add_action('init', [__CLASS__, 'register_taxonomies'], 0);
    }

    /**
     * Register Journey Category Taxonomy
     */
    public static function register_taxonomies() {
        if (taxonomy_exists(self::TAXONOMY)) {
            return;
        }

        $labels = [
            'name'              => _x('Journey Categories', 'taxonomy general name', 'my-projects'),
            'singular_name'     => _x('Journey Category', 'taxonomy singular name', 'my-projects'),
            'search_items'      => __('Search Journey Categories', 'my-projects'),
            'all_items'         => __('All Journey Categories', 'my-projects'),
            'parent_item'       => __('Parent Category', 'my-projects'),
            'parent_item_colon' => __('Parent Category:', 'my-projects'),
            'edit_item'         => __('Edit Category', 'my-projects'),
            'update_item'       => __('Update Category', 'my-projects'),
            'add_new_item'      => __('Add New Category', 'my-projects'),
            'new_item_name'     => __('New Category Name', 'my-projects'),
            'menu_name'         => __('Categories', 'my-projects'),
        ];

        register_taxonomy(self::TAXONOMY, ['journey'], apply_filters('amannex_journey_category_args', [
            'hierarchical'      => true,
            'labels'            => $labels,
            'show_ui'           => true,
            'show_admin_column' => true,
            'query_var'         => true,
            'show_in_rest'      => true,
            'rest_base'         => 'journey_categories',
            'rewrite'           => ['slug' => 'journey-category', 'with_front' => false],
        ]));
    }
}
