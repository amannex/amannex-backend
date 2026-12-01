<?php
/**
 * Template Loader & Assets
 *
 * Allows themes to override plugin templates by placing them inside:
 * your-theme/amannex-projects/ or your-theme/
 *
 * @package Amannex_Projects
 */

if (!defined('ABSPATH')) {
    exit;
}

class Amannex_Projects_Template_Loader {

    public static function init() {
        add_filter('template_include', [__CLASS__, 'template_include']);
        add_action('wp_enqueue_scripts', [__CLASS__, 'enqueue_styles']);
    }

    /**
     * Intercept and route template loading
     */
    public static function template_include($template) {
        if (is_singular('project')) {
            $theme_file = locate_template([
                'amannex-projects/single-project.php',
                'single-project.php',
            ]);

            if ($theme_file) {
                return $theme_file;
            }

            $plugin_file = AMANNEX_PROJECTS_PATH . 'templates/single-project.php';
            if (file_exists($plugin_file)) {
                return $plugin_file;
            }
        }

        if (is_post_type_archive('project') || is_tax(['project_category', 'project_tech'])) {
            $theme_file = locate_template([
                'amannex-projects/archive-project.php',
                'archive-project.php',
            ]);

            if ($theme_file) {
                return $theme_file;
            }

            $plugin_file = AMANNEX_PROJECTS_PATH . 'templates/archive-project.php';
            if (file_exists($plugin_file)) {
                return $plugin_file;
            }
        }

        return $template;
    }

    /**
     * Locate and load a template part with theme-override support
     *
     * @param string $slug
     * @param string $name
     * @param array  $args
     */
    public static function get_template_part($slug, $name = null, $args = []) {
        $templates = [];
        $name = (string) $name;

        if ('' !== $name) {
            $templates[] = "amannex-projects/{$slug}-{$name}.php";
            $templates[] = "{$slug}-{$name}.php";
        }

        $templates[] = "amannex-projects/{$slug}.php";
        $templates[] = "{$slug}.php";

        $located = locate_template($templates);

        if (!$located) {
            $fallback = AMANNEX_PROJECTS_PATH . "templates/{$slug}" . ($name ? "-{$name}" : '') . '.php';
            if (file_exists($fallback)) {
                $located = $fallback;
            }
        }

        if ($located) {
            if (!empty($args) && is_array($args)) {
                extract($args, EXTR_SKIP);
            }
            include $located;
        }
    }

    /**
     * Enqueue default theme-agnostic styling & scripts
     */
    public static function enqueue_styles() {
        // Register assets so they are readily available to templates and shortcodes
        wp_register_style(
            'amannex-projects-style',
            AMANNEX_PROJECTS_URL . 'assets/css/projects.css',
            [],
            AMANNEX_PROJECTS_VERSION
        );

        wp_register_script(
            'amannex-projects-script',
            AMANNEX_PROJECTS_URL . 'assets/js/projects.js',
            [],
            AMANNEX_PROJECTS_VERSION,
            true
        );

        wp_localize_script('amannex-projects-script', 'amannexAjax', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('amannex_projects_nonce'),
        ]);

        if (is_singular('project') || is_post_type_archive('project') || is_tax(['project_category', 'project_tech'])) {
            wp_enqueue_style('amannex-projects-style');
            wp_enqueue_script('amannex-projects-script');
        }
    }
}

/**
 * Global helper function for template parts
 */
function amannex_get_template_part($slug, $name = null, $args = []) {
    Amannex_Projects_Template_Loader::get_template_part($slug, $name, $args);
}
