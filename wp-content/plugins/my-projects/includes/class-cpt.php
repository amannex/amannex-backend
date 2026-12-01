<?php
/**
 * Custom Post Type Registration: Project
 *
 * @package Amannex_Projects
 */

if (!defined('ABSPATH')) {
    exit;
}

class Amannex_Projects_CPT {

    const POST_TYPE = 'project';

    public static function init() {
        add_action('init', [__CLASS__, 'register_post_type'], 0);
        add_filter('manage_' . self::POST_TYPE . '_posts_columns', [__CLASS__, 'register_admin_columns']);
        add_action('manage_' . self::POST_TYPE . '_posts_custom_column', [__CLASS__, 'render_admin_columns'], 10, 2);
        add_filter('manage_edit-' . self::POST_TYPE . '_sortable_columns', [__CLASS__, 'register_sortable_columns']);
        add_action('pre_get_posts', [__CLASS__, 'handle_column_sorting']);
    }

    /**
     * Register Project Post Type
     */
    public static function register_post_type() {
        $labels = [
            'name'                  => _x('Projects', 'Post Type General Name', 'my-projects'),
            'singular_name'         => _x('Project', 'Post Type Singular Name', 'my-projects'),
            'menu_name'             => __('Projects', 'my-projects'),
            'name_admin_bar'        => __('Project', 'my-projects'),
            'archives'              => __('Project Archives', 'my-projects'),
            'attributes'            => __('Project Attributes', 'my-projects'),
            'parent_item_colon'     => __('Parent Project:', 'my-projects'),
            'all_items'             => __('All Projects', 'my-projects'),
            'add_new_item'          => __('Add New Project', 'my-projects'),
            'add_new'               => __('Add New', 'my-projects'),
            'new_item'              => __('New Project', 'my-projects'),
            'edit_item'             => __('Edit Project', 'my-projects'),
            'update_item'           => __('Update Project', 'my-projects'),
            'view_item'             => __('View Project', 'my-projects'),
            'view_items'            => __('View Projects', 'my-projects'),
            'search_items'          => __('Search Projects', 'my-projects'),
            'not_found'             => __('No projects found', 'my-projects'),
            'not_found_in_trash'    => __('No projects found in Trash', 'my-projects'),
            'featured_image'        => __('Project Cover Image', 'my-projects'),
            'set_featured_image'    => __('Set project cover image', 'my-projects'),
            'remove_featured_image' => __('Remove cover image', 'my-projects'),
            'use_featured_image'    => __('Use as cover image', 'my-projects'),
            'insert_into_item'      => __('Insert into project', 'my-projects'),
            'uploaded_to_this_item' => __('Uploaded to this project', 'my-projects'),
            'items_list'            => __('Projects list', 'my-projects'),
            'items_list_navigation' => __('Projects list navigation', 'my-projects'),
            'filter_items_list'     => __('Filter projects list', 'my-projects'),
        ];

        $args = [
            'label'                 => __('Project', 'my-projects'),
            'description'           => __('Portfolio project showcase', 'my-projects'),
            'labels'                => $labels,
            'supports'              => ['title', 'editor', 'thumbnail', 'excerpt', 'custom-fields', 'revisions', 'page-attributes'],
            'taxonomies'            => ['project_category', 'project_tech'],
            'hierarchical'          => false,
            'public'                => true,
            'show_ui'               => true,
            'show_in_menu'          => true,
            'menu_position'         => 5,
            'menu_icon'             => 'dashicons-portfolio',
            'show_in_admin_bar'     => true,
            'show_in_nav_menus'     => true,
            'can_export'            => true,
            'has_archive'           => true,
            'exclude_from_search'   => false,
            'publicly_queryable'    => true,
            'capability_type'       => 'post',
            'show_in_rest'          => true,
            'rest_base'             => 'projects',
            'rest_controller_class' => 'WP_REST_Posts_Controller',
            'rewrite'               => [
                'slug'       => 'projects',
                'with_front' => false,
            ],
        ];

        register_post_type(self::POST_TYPE, apply_filters('amannex_projects_cpt_args', $args));
    }

    /**
     * Add customized columns in the WP Admin Projects list
     */
    public static function register_admin_columns($columns) {
        $new_columns = [];
        $new_columns['cb'] = $columns['cb'];
        $new_columns['thumbnail'] = __('Cover', 'my-projects');
        $new_columns['title'] = $columns['title'];
        $new_columns['client'] = __('Client', 'my-projects');
        $new_columns['status'] = __('Status', 'my-projects');
        $new_columns['category'] = __('Categories', 'my-projects');
        $new_columns['tech'] = __('Technologies', 'my-projects');
        $new_columns['featured'] = __('Featured', 'my-projects');
        $new_columns['date'] = $columns['date'];
        return $new_columns;
    }

    /**
     * Render column content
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

            case 'client':
                $client = get_post_meta($post_id, 'client_name', true);
                echo $client ? esc_html($client) : '<span style="color:#a7aaad;">—</span>';
                break;

            case 'status':
                $status = get_post_meta($post_id, 'project_status', true) ?: 'completed';
                $badge_colors = [
                    'completed'   => '#10b981',
                    'in_progress' => '#3b82f6',
                    'concept'     => '#f59e0b',
                    'archived'    => '#6b7280',
                ];
                $color = isset($badge_colors[$status]) ? $badge_colors[$status] : '#6b7280';
                $label = ucwords(str_replace('_', ' ', $status));
                echo '<span style="display:inline-block;padding:2px 8px;border-radius:12px;font-size:11px;font-weight:600;color:#fff;background:' . esc_attr($color) . ';">' . esc_html($label) . '</span>';
                break;

            case 'category':
                $terms = get_the_term_list($post_id, 'project_category', '', ', ', '');
                echo $terms ? $terms : '<span style="color:#a7aaad;">—</span>';
                break;

            case 'tech':
                $terms = get_the_term_list($post_id, 'project_tech', '', ', ', '');
                echo $terms ? $terms : '<span style="color:#a7aaad;">—</span>';
                break;

            case 'featured':
                $featured = get_post_meta($post_id, 'featured_project', true);
                if ($featured === '1' || $featured === true || $featured === 'true') {
                    echo '<span style="color:#f59e0b;font-size:16px;">★</span>';
                } else {
                    echo '<span style="color:#dcdcde;">☆</span>';
                }
                break;
        }
    }

    /**
     * Define which columns are sortable in Admin
     */
    public static function register_sortable_columns($columns) {
        $columns['client']   = 'client';
        $columns['status']   = 'status';
        $columns['featured'] = 'featured';
        return $columns;
    }

    /**
     * Handle query sorting for custom meta columns
     */
    public static function handle_column_sorting($query) {
        if (!is_admin() || !$query->is_main_query() || $query->get('post_type') !== self::POST_TYPE) {
            return;
        }

        $orderby = $query->get('orderby');

        if ('client' === $orderby) {
            $query->set('meta_key', 'client_name');
            $query->set('orderby', 'meta_value');
        } elseif ('status' === $orderby) {
            $query->set('meta_key', 'project_status');
            $query->set('orderby', 'meta_value');
        } elseif ('featured' === $orderby) {
            $query->set('meta_key', 'featured_project');
            $query->set('orderby', 'meta_value');
        }
    }
}
