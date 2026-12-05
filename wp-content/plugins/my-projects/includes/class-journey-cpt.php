<?php
/**
 * Custom Post Type Registration: Journey
 *
 * @package Amannex_Projects
 */

if (!defined('ABSPATH')) {
    exit;
}

class Amannex_Journey_CPT {

    const POST_TYPE = 'journey';
    const REWRITE_FLUSH_OPTION = 'amannex_journey_rewrite_flushed';

    public static function init() {
        add_action('init', [__CLASS__, 'register_post_type'], 0);
        add_action('init', [__CLASS__, 'maybe_flush_rewrites'], 20);
        add_filter('manage_' . self::POST_TYPE . '_posts_columns', [__CLASS__, 'register_admin_columns']);
        add_action('manage_' . self::POST_TYPE . '_posts_custom_column', [__CLASS__, 'render_admin_columns'], 10, 2);
        add_filter('manage_edit-' . self::POST_TYPE . '_sortable_columns', [__CLASS__, 'register_sortable_columns']);
        add_action('pre_get_posts', [__CLASS__, 'handle_column_sorting']);
    }

    /**
     * Register Journey Post Type
     */
    public static function register_post_type() {
        if (post_type_exists(self::POST_TYPE)) {
            return;
        }

        $labels = [
            'name'                  => _x('Journey', 'Post Type General Name', 'my-projects'),
            'singular_name'         => _x('Journey Entry', 'Post Type Singular Name', 'my-projects'),
            'menu_name'             => __('Journey', 'my-projects'),
            'name_admin_bar'        => __('Journey Entry', 'my-projects'),
            'archives'              => __('Journey Archives', 'my-projects'),
            'attributes'            => __('Journey Attributes', 'my-projects'),
            'parent_item_colon'     => __('Parent Entry:', 'my-projects'),
            'all_items'             => __('All Journey Entries', 'my-projects'),
            'add_new_item'          => __('Add New Journey Entry', 'my-projects'),
            'add_new'               => __('Add New', 'my-projects'),
            'new_item'              => __('New Journey Entry', 'my-projects'),
            'edit_item'             => __('Edit Journey Entry', 'my-projects'),
            'update_item'           => __('Update Journey Entry', 'my-projects'),
            'view_item'             => __('View Journey Entry', 'my-projects'),
            'view_items'            => __('View Journey Entries', 'my-projects'),
            'search_items'          => __('Search Journey', 'my-projects'),
            'not_found'             => __('No journey entries found', 'my-projects'),
            'not_found_in_trash'    => __('No journey entries found in Trash', 'my-projects'),
            'featured_image'        => __('Journey Featured Image', 'my-projects'),
            'set_featured_image'    => __('Set featured image', 'my-projects'),
            'remove_featured_image' => __('Remove featured image', 'my-projects'),
            'use_featured_image'    => __('Use as featured image', 'my-projects'),
            'insert_into_item'      => __('Insert into journey entry', 'my-projects'),
            'uploaded_to_this_item' => __('Uploaded to this journey entry', 'my-projects'),
            'items_list'            => __('Journey list', 'my-projects'),
            'items_list_navigation' => __('Journey list navigation', 'my-projects'),
            'filter_items_list'     => __('Filter journey list', 'my-projects'),
        ];

        $args = [
            'label'                 => __('Journey', 'my-projects'),
            'description'           => __('Experience and career journey milestones', 'my-projects'),
            'labels'                => $labels,
            'supports'              => ['title', 'editor', 'thumbnail', 'excerpt', 'custom-fields', 'revisions', 'page-attributes'],
            'taxonomies'            => ['journey_category'],
            'hierarchical'          => false,
            'public'                => true,
            'show_ui'               => true,
            'show_in_menu'          => true,
            'menu_position'         => 6,
            'menu_icon'             => 'dashicons-flag',
            'show_in_admin_bar'     => true,
            'show_in_nav_menus'     => false,
            'can_export'            => true,
            'has_archive'           => false,
            'exclude_from_search'   => false,
            'publicly_queryable'    => true,
            'capability_type'       => 'post',
            'show_in_rest'          => true,
            'rest_base'             => 'journeys',
            'rest_controller_class' => 'WP_REST_Posts_Controller',
            'rewrite'               => [
                'slug'       => 'journey',
                'with_front' => false,
            ],
        ];

        register_post_type(self::POST_TYPE, apply_filters('amannex_journey_cpt_args', $args));
    }

    /**
     * Flush rewrite rules once after registering the Journey CPT on an active plugin
     */
    public static function maybe_flush_rewrites() {
        if (!get_option(self::REWRITE_FLUSH_OPTION)) {
            flush_rewrite_rules(false);
            update_option(self::REWRITE_FLUSH_OPTION, AMANNEX_PROJECTS_VERSION);
        }
    }

    /**
     * Add customized columns in the WP Admin Journey list
     */
    public static function register_admin_columns($columns) {
        $new_columns = [];
        $new_columns['cb']            = $columns['cb'];
        $new_columns['thumbnail']     = __('Image', 'my-projects');
        $new_columns['title']         = $columns['title'];
        $new_columns['year']          = __('Year / Duration', 'my-projects');
        $new_columns['category']      = __('Category', 'my-projects');
        $new_columns['display_order'] = __('Order', 'my-projects');
        $new_columns['featured']      = __('Milestone', 'my-projects');
        $new_columns['date']          = $columns['date'];
        return $new_columns;
    }

    /**
     * Render admin column content
     */
    public static function render_admin_columns($column, $post_id) {
        switch ($column) {
            case 'thumbnail':
                if (has_post_thumbnail($post_id)) {
                    echo get_the_post_thumbnail($post_id, [50, 50], ['style' => 'border-radius:4px;object-fit:cover;']);
                } else {
                    echo '<span style="color:#a7aaad;">—</span>';
                }
                break;

            case 'year':
                $year = get_post_meta($post_id, 'journey_year', true);
                echo $year ? esc_html($year) : '<span style="color:#a7aaad;">—</span>';
                break;

            case 'category':
                $terms = get_the_term_list($post_id, 'journey_category', '', ', ', '');
                echo $terms ? $terms : '<span style="color:#a7aaad;">—</span>';
                break;

            case 'display_order':
                $order = get_post_meta($post_id, 'journey_display_order', true);
                if ($order === '' || $order === false) {
                    $order = get_post_field('menu_order', $post_id);
                }
                echo '<span style="display:inline-block;min-width:24px;text-align:center;padding:2px 6px;border-radius:4px;background:#f0f0f1;font-weight:600;">' . intval($order) . '</span>';
                break;

            case 'featured':
                $featured = get_post_meta($post_id, 'journey_featured', true);
                if ($featured === '1' || $featured === true || $featured === 'true') {
                    echo '<span style="color:#f59e0b;font-size:16px;" title="' . esc_attr__('Featured Milestone', 'my-projects') . '">★</span>';
                } else {
                    echo '<span style="color:#dcdcde;">☆</span>';
                }
                break;
        }
    }

    /**
     * Register sortable admin columns
     */
    public static function register_sortable_columns($columns) {
        $columns['display_order'] = 'menu_order';
        $columns['year']          = 'journey_year';
        $columns['featured']      = 'journey_featured';
        return $columns;
    }

    /**
     * Default and custom sorting in WP Admin list table
     */
    public static function handle_column_sorting($query) {
        if (!is_admin() || !$query->is_main_query() || $query->get('post_type') !== self::POST_TYPE) {
            return;
        }

        $orderby = $query->get('orderby');

        if (empty($orderby)) {
            $query->set('orderby', ['menu_order' => 'ASC', 'date' => 'DESC', 'ID' => 'DESC']);
            return;
        }

        if ('journey_year' === $orderby) {
            $query->set('meta_key', 'journey_year');
            $query->set('orderby', 'meta_value');
        } elseif ('journey_featured' === $orderby) {
            $query->set('meta_key', 'journey_featured');
            $query->set('orderby', 'meta_value');
        }
    }
}
