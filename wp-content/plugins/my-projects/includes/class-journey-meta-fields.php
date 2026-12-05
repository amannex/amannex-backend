<?php
/**
 * Journey Meta Fields & Admin Meta Box
 *
 * @package Amannex_Projects
 */

if (!defined('ABSPATH')) {
    exit;
}

class Amannex_Journey_Meta_Fields {

    private static $syncing_order = false;

    public static function init() {
        add_action('init', [__CLASS__, 'register_meta']);
        add_action('add_meta_boxes', [__CLASS__, 'add_meta_boxes']);
        add_action('save_post_journey', [__CLASS__, 'save_meta_box'], 10, 2);
        add_action('updated_post_meta', [__CLASS__, 'sync_order_on_meta_update'], 10, 4);
        add_action('added_post_meta', [__CLASS__, 'sync_order_on_meta_update'], 10, 4);
    }

    /**
     * Register Post Meta with Schema for REST API & Block Editor
     */
    public static function register_meta() {
        $fields = [
            'journey_year' => [
                'type'              => 'string',
                'description'       => 'Year or duration of the journey milestone (e.g. 2021 - 2023)',
                'sanitize_callback' => 'sanitize_text_field',
            ],
            'journey_short_description' => [
                'type'              => 'string',
                'description'       => 'Concise summary displayed on the horizontal journey card',
                'sanitize_callback' => 'sanitize_textarea_field',
            ],
            'journey_detailed_story' => [
                'type'              => 'string',
                'description'       => 'Full detailed narrative for the journey milestone',
                'sanitize_callback' => 'wp_kses_post',
            ],
            'journey_display_order' => [
                'type'              => 'integer',
                'description'       => 'Numeric display order (ascending) for frontend sorting',
                'sanitize_callback' => 'intval',
            ],
            'journey_external_url' => [
                'type'              => 'string',
                'description'       => 'Optional external project or milestone URL',
                'sanitize_callback' => 'esc_url_raw',
            ],
            'journey_featured' => [
                'type'              => 'boolean',
                'description'       => 'Optional featured milestone toggle',
                'sanitize_callback' => 'rest_sanitize_boolean',
            ],
        ];

        foreach ($fields as $field_key => $config) {
            register_post_meta('journey', $field_key, [
                'show_in_rest'      => true,
                'single'            => true,
                'type'              => $config['type'],
                'description'       => $config['description'],
                'sanitize_callback' => $config['sanitize_callback'],
                'auth_callback'     => function () {
                    return current_user_can('edit_posts');
                },
            ]);
        }
    }

    /**
     * Add Meta Boxes in WordPress Admin
     */
    public static function add_meta_boxes() {
        add_meta_box(
            'amannex_journey_details',
            __('Journey Milestone Details', 'my-projects'),
            [__CLASS__, 'render_details_meta_box'],
            'journey',
            'normal',
            'high'
        );
    }

    /**
     * Render Journey Details Meta Box
     */
    public static function render_details_meta_box($post) {
        wp_nonce_field('amannex_save_journey_meta', 'amannex_journey_meta_nonce');

        $year              = get_post_meta($post->ID, 'journey_year', true);
        $short_description = get_post_meta($post->ID, 'journey_short_description', true);
        $detailed_story    = get_post_meta($post->ID, 'journey_detailed_story', true);
        $display_order     = get_post_meta($post->ID, 'journey_display_order', true);
        if ($display_order === '' || $display_order === false) {
            $display_order = $post->menu_order ?: 0;
        }
        $external_url      = get_post_meta($post->ID, 'journey_external_url', true);
        $featured          = get_post_meta($post->ID, 'journey_featured', true);
        ?>
        <style>
            .amx-journey-grid {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                gap: 16px 24px;
                margin-top: 10px;
            }
            .amx-journey-field {
                display: flex;
                flex-direction: column;
            }
            .amx-journey-field.full-width {
                grid-column: span 2;
            }
            .amx-journey-field label {
                font-weight: 600;
                margin-bottom: 6px;
                color: #1e1e1e;
            }
            .amx-journey-field input[type="text"],
            .amx-journey-field input[type="number"],
            .amx-journey-field input[type="url"],
            .amx-journey-field textarea {
                padding: 8px 12px;
                border: 1px solid #8c8f94;
                border-radius: 4px;
                font-size: 14px;
                width: 100%;
                box-sizing: border-box;
            }
            .amx-journey-field textarea {
                resize: vertical;
            }
            .amx-journey-field .description {
                font-size: 12px;
                color: #646970;
                margin-top: 4px;
            }
            .amx-journey-checkbox {
                grid-column: span 2;
                display: flex;
                align-items: center;
                gap: 10px;
                padding: 12px 0 4px 0;
                border-top: 1px solid #f0f0f1;
                margin-top: 4px;
            }
            .amx-journey-checkbox label {
                font-weight: 600;
                cursor: pointer;
            }
        </style>

        <div class="amx-journey-grid">
            <div class="amx-journey-field">
                <label for="journey_year"><?php _e('Year / Duration', 'my-projects'); ?></label>
                <input type="text" id="journey_year" name="journey_year" value="<?php echo esc_attr($year); ?>" placeholder="e.g. 2021 — 2023 or 2024 – Present" />
                <span class="description"><?php _e('Timeframe displayed on the journey card.', 'my-projects'); ?></span>
            </div>

            <div class="amx-journey-field">
                <label for="journey_display_order"><?php _e('Display Order', 'my-projects'); ?></label>
                <input type="number" id="journey_display_order" name="journey_display_order" step="1" value="<?php echo esc_attr(intval($display_order)); ?>" />
                <span class="description"><?php _e('Lower numbers appear first (default 0 puts newly added entries 1st; ties show newest first).', 'my-projects'); ?></span>
            </div>

            <div class="amx-journey-field full-width">
                <label for="journey_external_url"><?php _e('Optional External Project URL', 'my-projects'); ?></label>
                <input type="url" id="journey_external_url" name="journey_external_url" value="<?php echo esc_url($external_url); ?>" placeholder="https://example.com" />
                <span class="description"><?php _e('Optional link to a related project, milestone, or article.', 'my-projects'); ?></span>
            </div>

            <div class="amx-journey-field full-width">
                <label for="journey_short_description"><?php _e('Short Description', 'my-projects'); ?></label>
                <textarea id="journey_short_description" name="journey_short_description" rows="3" placeholder="<?php esc_attr_e('Concise 1–2 sentence overview displayed directly on the journey card...', 'my-projects'); ?>"><?php echo esc_textarea($short_description); ?></textarea>
                <span class="description"><?php _e('Keep concise for editorial card readability (falls back to Excerpt if empty).', 'my-projects'); ?></span>
            </div>

            <div class="amx-journey-field full-width">
                <label for="journey_detailed_story"><?php _e('Detailed Story', 'my-projects'); ?></label>
                <textarea id="journey_detailed_story" name="journey_detailed_story" rows="6" placeholder="<?php esc_attr_e('Share the deeper narrative, challenges, breakthroughs, and lessons learned during this milestone...', 'my-projects'); ?>"><?php echo esc_textarea($detailed_story); ?></textarea>
                <span class="description"><?php _e('Shown when a visitor opens the milestone story view (falls back to main editor content if empty).', 'my-projects'); ?></span>
            </div>

            <div class="amx-journey-checkbox">
                <input type="checkbox" id="journey_featured" name="journey_featured" value="1" <?php checked($featured, '1'); ?> />
                <label for="journey_featured"><?php _e('Featured Milestone (highlight this entry on the frontend)', 'my-projects'); ?></label>
            </div>
        </div>
        <?php
    }

    /**
     * Save Journey Meta Box Form Data
     */
    public static function save_meta_box($post_id, $post = null) {
        if (!isset($_POST['amannex_journey_meta_nonce']) || !wp_verify_nonce($_POST['amannex_journey_meta_nonce'], 'amannex_save_journey_meta')) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (wp_is_post_revision($post_id)) {
            return;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        if (isset($_POST['journey_year'])) {
            update_post_meta($post_id, 'journey_year', sanitize_text_field($_POST['journey_year']));
        } else {
            delete_post_meta($post_id, 'journey_year');
        }

        if (isset($_POST['journey_short_description'])) {
            update_post_meta($post_id, 'journey_short_description', sanitize_textarea_field($_POST['journey_short_description']));
        } else {
            delete_post_meta($post_id, 'journey_short_description');
        }

        if (isset($_POST['journey_detailed_story'])) {
            update_post_meta($post_id, 'journey_detailed_story', wp_kses_post($_POST['journey_detailed_story']));
        } else {
            delete_post_meta($post_id, 'journey_detailed_story');
        }

        if (isset($_POST['journey_external_url'])) {
            update_post_meta($post_id, 'journey_external_url', esc_url_raw($_POST['journey_external_url']));
        } else {
            delete_post_meta($post_id, 'journey_external_url');
        }

        $featured = !empty($_POST['journey_featured']) ? '1' : '0';
        update_post_meta($post_id, 'journey_featured', $featured);

        $display_order = isset($_POST['journey_display_order']) ? intval($_POST['journey_display_order']) : 0;
        update_post_meta($post_id, 'journey_display_order', $display_order);

        self::sync_menu_order($post_id, $display_order);
    }

    /**
     * Keep wp_posts.menu_order synced if journey_display_order is updated via REST
     */
    public static function sync_order_on_meta_update($meta_id, $post_id, $meta_key, $meta_value) {
        if ($meta_key !== 'journey_display_order' || self::$syncing_order) {
            return;
        }

        if (get_post_type($post_id) !== 'journey') {
            return;
        }

        self::sync_menu_order($post_id, intval($meta_value));
    }

    /**
     * Sync display order into post menu_order without triggering save loops
     */
    private static function sync_menu_order($post_id, $display_order) {
        if (self::$syncing_order) {
            return;
        }

        $current_order = intval(get_post_field('menu_order', $post_id));
        if ($current_order === $display_order) {
            return;
        }

        self::$syncing_order = true;
        remove_action('save_post_journey', [__CLASS__, 'save_meta_box'], 10);
        wp_update_post([
            'ID'         => $post_id,
            'menu_order' => $display_order,
        ]);
        add_action('save_post_journey', [__CLASS__, 'save_meta_box'], 10, 2);
        self::$syncing_order = false;
    }
}
