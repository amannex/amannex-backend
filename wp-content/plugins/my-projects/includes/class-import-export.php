<?php
/**
 * Portfolio Import & Export Engine
 *
 * Allows agencies to backup, migrate, and transfer portfolio projects,
 * taxonomies, and case-study metadata between WordPress sites via JSON.
 *
 * @package Amannex_Projects
 */

if (!defined('ABSPATH')) {
    exit;
}

class Amannex_Projects_Import_Export {

    public static function init() {
        add_action('admin_menu', [__CLASS__, 'register_admin_menu']);
        add_action('admin_post_amannex_export_projects', [__CLASS__, 'handle_export']);
        add_action('admin_post_amannex_import_projects', [__CLASS__, 'handle_import']);
    }

    /**
     * Add "Import / Export" submenu under Projects
     */
    public static function register_admin_menu() {
        add_submenu_page(
            'edit.php?post_type=project',
            __('Portfolio Import / Export', 'my-projects'),
            __('Import / Export', 'my-projects'),
            'manage_options',
            'amannex-projects-migration',
            [__CLASS__, 'render_admin_page']
        );
    }

    /**
     * Render Import / Export Admin Screen
     */
    public static function render_admin_page() {
        $imported_count = isset($_GET['imported']) ? intval($_GET['imported']) : null;
        $error_msg      = isset($_GET['import_error']) ? sanitize_text_field($_GET['import_error']) : null;
        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline"><?php _e('Portfolio Migration & Portability', 'my-projects'); ?></h1>
            <hr class="wp-header-end">

            <?php if ($imported_count !== null) : ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php printf(__('Successfully imported and synced %d portfolio project(s)!', 'my-projects'), $imported_count); ?></p>
                </div>
            <?php endif; ?>

            <?php if ($error_msg) : ?>
                <div class="notice notice-error is-dismissible">
                    <p><?php echo esc_html($error_msg); ?></p>
                </div>
            <?php endif; ?>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(350px, 1fr)); gap: 24px; margin-top: 20px;">
                <!-- Export Card -->
                <div class="card" style="margin: 0; padding: 24px; max-width: 100%;">
                    <h2 class="title" style="margin-top: 0; font-size: 1.3em;">
                        <span class="dashicons dashicons-download" style="color: #2271b1; vertical-align: text-top;"></span>
                        <?php _e('Export Projects to JSON', 'my-projects'); ?>
                    </h2>
                    <p><?php _e('Download all portfolio projects, categories, technologies, case studies, links, and testimonials as a clean, portable JSON package.', 'my-projects'); ?></p>
                    <p class="description" style="margin-bottom: 20px;">
                        <?php _e('Use this to backup your portfolio or transfer it to another WordPress theme or site (ApnaStay, Markencia, etc.).', 'my-projects'); ?>
                    </p>

                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                        <?php wp_nonce_field('amannex_export_nonce', 'amannex_export_nonce'); ?>
                        <input type="hidden" name="action" value="amannex_export_projects" />
                        <button type="submit" class="button button-primary button-hero">
                            <?php _e('Download Export JSON', 'my-projects'); ?>
                        </button>
                    </form>
                </div>

                <!-- Import Card -->
                <div class="card" style="margin: 0; padding: 24px; max-width: 100%;">
                    <h2 class="title" style="margin-top: 0; font-size: 1.3em;">
                        <span class="dashicons dashicons-upload" style="color: #2271b1; vertical-align: text-top;"></span>
                        <?php _e('Import Projects from JSON', 'my-projects'); ?>
                    </h2>
                    <p><?php _e('Upload an Amannex Projects JSON export file to restore or migrate projects into this website.', 'my-projects'); ?></p>
                    <p class="description" style="margin-bottom: 20px;">
                        <?php _e('Existing projects with matching slugs will be safely updated, and new projects will be created automatically.', 'my-projects'); ?>
                    </p>

                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" enctype="multipart/form-data">
                        <?php wp_nonce_field('amannex_import_nonce', 'amannex_import_nonce'); ?>
                        <input type="hidden" name="action" value="amannex_import_projects" />
                        
                        <div style="margin-bottom: 16px;">
                            <input type="file" name="import_file" accept=".json" required />
                        </div>

                        <button type="submit" class="button button-primary button-hero">
                            <?php _e('Upload & Import Projects', 'my-projects'); ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Handle JSON Export Generation
     */
    public static function handle_export() {
        if (!current_user_can('manage_options')) {
            wp_die(__('Unauthorized user', 'my-projects'));
        }

        check_admin_referer('amannex_export_nonce', 'amannex_export_nonce');

        $query = new WP_Query([
            'post_type'      => 'project',
            'posts_per_page' => -1,
            'post_status'    => 'any',
        ]);

        $export_data = [
            'generator'  => 'Amannex Projects Engine v' . AMANNEX_PROJECTS_VERSION,
            'exported_at'=> current_time('c'),
            'site_url'   => get_site_url(),
            'projects'   => [],
        ];

        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $id = get_the_ID();

                $get_terms = function ($taxonomy) use ($id) {
                    $terms = get_the_terms($id, $taxonomy);
                    if (empty($terms) || is_wp_error($terms)) {
                        return [];
                    }
                    return wp_list_pluck($terms, 'name');
                };

                $meta_keys = [
                    'project_subtitle', 'client_name', 'project_role', 'project_industry',
                    'project_services', 'project_year', 'project_status', 'project_url',
                    'github_url', 'featured_project', 'project_context', 'project_challenge',
                    'project_discovery', 'project_strategy', 'project_making_of', 'project_solution',
                    'project_reveal', 'project_results', 'project_reflection',
                    'project_before_after_label', 'project_before_after_caption',
                    'project_testimonial_quote', 'project_testimonial_author', 'project_testimonial_role',
                ];

                $meta_values = [];
                foreach ($meta_keys as $key) {
                    $meta_values[$key] = get_post_meta($id, $key, true);
                }

                $export_data['projects'][] = [
                    'title'        => get_the_title($id),
                    'slug'         => get_post_field('post_name', $id),
                    'content'      => get_post_field('post_content', $id),
                    'excerpt'      => get_post_field('post_excerpt', $id),
                    'status'       => get_post_status($id),
                    'menu_order'   => get_post_field('menu_order', $id),
                    'categories'   => $get_terms('project_category'),
                    'technologies' => $get_terms('project_tech'),
                    'meta'         => $meta_values,
                ];
            }
            wp_reset_postdata();
        }

        $filename = 'amannex-projects-export-' . gmdate('Y-m-d') . '.json';
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename=' . $filename);
        header('Pragma: no-cache');
        header('Expires: 0');
        echo wp_json_encode($export_data, JSON_PRETTY_PRINT);
        exit;
    }

    /**
     * Handle JSON Import Processing
     */
    public static function handle_import() {
        if (!current_user_can('manage_options')) {
            wp_die(__('Unauthorized user', 'my-projects'));
        }

        check_admin_referer('amannex_import_nonce', 'amannex_import_nonce');

        if (empty($_FILES['import_file']['tmp_name'])) {
            wp_redirect(admin_url('edit.php?post_type=project&page=amannex-projects-migration&import_error=' . urlencode(__('Please select a valid JSON file to import.', 'my-projects'))));
            exit;
        }

        $raw_json = file_get_contents($_FILES['import_file']['tmp_name']);
        $data     = json_decode($raw_json, true);

        if (empty($data) || empty($data['projects']) || !is_array($data['projects'])) {
            wp_redirect(admin_url('edit.php?post_type=project&page=amannex-projects-migration&import_error=' . urlencode(__('Invalid export file structure.', 'my-projects'))));
            exit;
        }

        $imported_count = 0;

        foreach ($data['projects'] as $p) {
            $slug  = sanitize_title($p['slug'] ?? $p['title']);
            $title = sanitize_text_field($p['title']);

            // Check if project exists by slug
            $existing = get_page_by_path($slug, OBJECT, 'project');

            $post_data = [
                'post_type'    => 'project',
                'post_title'   => $title,
                'post_name'    => $slug,
                'post_content' => wp_kses_post($p['content'] ?? ''),
                'post_excerpt' => sanitize_textarea_field($p['excerpt'] ?? ''),
                'post_status'  => sanitize_key($p['status'] ?? 'publish'),
                'menu_order'   => intval($p['menu_order'] ?? 0),
            ];

            if ($existing) {
                $post_data['ID'] = $existing->ID;
                $project_id = wp_update_post($post_data);
            } else {
                $project_id = wp_insert_post($post_data);
            }

            if (!is_wp_error($project_id)) {
                // Set Categories
                if (!empty($p['categories']) && is_array($p['categories'])) {
                    wp_set_object_terms($project_id, array_map('sanitize_text_field', $p['categories']), 'project_category');
                }

                // Set Technologies
                if (!empty($p['technologies']) && is_array($p['technologies'])) {
                    wp_set_object_terms($project_id, array_map('sanitize_text_field', $p['technologies']), 'project_tech');
                }

                // Set Meta Fields
                if (!empty($p['meta']) && is_array($p['meta'])) {
                    foreach ($p['meta'] as $meta_key => $meta_val) {
                        if (is_string($meta_val)) {
                            update_post_meta($project_id, sanitize_key($meta_key), wp_kses_post($meta_val));
                        } else {
                            update_post_meta($project_id, sanitize_key($meta_key), $meta_val);
                        }
                    }
                }

                $imported_count++;
            }
        }

        wp_redirect(admin_url('edit.php?post_type=project&page=amannex-projects-migration&imported=' . $imported_count));
        exit;
    }
}
