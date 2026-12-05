<?php
/**
 * Project Meta Fields & Admin Meta Box
 *
 * @package Amannex_Projects
 */

if (!defined('ABSPATH')) {
    exit;
}

class Amannex_Projects_Meta_Fields {

    public static function init() {
        add_action('init', [__CLASS__, 'register_meta']);
        add_action('add_meta_boxes', [__CLASS__, 'add_meta_boxes']);
        add_action('save_post_project', [__CLASS__, 'save_meta_box']);
        add_action('admin_enqueue_scripts', [__CLASS__, 'enqueue_admin_scripts']);
    }

    /**
     * Enqueue WP Media Library on Project edit screens
     */
    public static function enqueue_admin_scripts($hook) {
        if (!in_array($hook, ['post.php', 'post-new.php'], true)) {
            return;
        }

        $screen = get_current_screen();
        if ($screen && $screen->post_type === 'project') {
            wp_enqueue_media();
        }
    }

    /**
     * Register Post Meta with Schema for REST API & Block Editor
     */
    public static function register_meta() {
        $fields = [
            'project_subtitle' => [
                'type'              => 'string',
                'description'       => 'Brief one-line summary or tagline for the project',
                'sanitize_callback' => 'sanitize_text_field',
            ],
            'client_name' => [
                'type'              => 'string',
                'description'       => 'Client, organization, or brand name',
                'sanitize_callback' => 'sanitize_text_field',
            ],
            'project_role' => [
                'type'              => 'string',
                'description'       => 'Role or title on the project',
                'sanitize_callback' => 'sanitize_text_field',
            ],
            'project_industry' => [
                'type'              => 'string',
                'description'       => 'Client industry or domain (e.g. Hospitality, FinTech, SaaS)',
                'sanitize_callback' => 'sanitize_text_field',
            ],
            'project_services' => [
                'type'              => 'string',
                'description'       => 'Comma-separated services delivered (e.g. UI/UX Design, Full-Stack Development)',
                'sanitize_callback' => 'sanitize_text_field',
            ],
            'project_year' => [
                'type'              => 'string',
                'description'       => 'Timeline, year, or duration (e.g. 2024 - 2025)',
                'sanitize_callback' => 'sanitize_text_field',
            ],
            'project_status' => [
                'type'              => 'string',
                'description'       => 'Project development status (completed, in_progress, concept, archived)',
                'sanitize_callback' => 'sanitize_key',
            ],
            'project_url' => [
                'type'              => 'string',
                'description'       => 'Live project demo or production URL',
                'sanitize_callback' => 'esc_url_raw',
            ],
            'github_url' => [
                'type'              => 'string',
                'description'       => 'Source code repository URL',
                'sanitize_callback' => 'esc_url_raw',
            ],
            'featured_project' => [
                'type'              => 'boolean',
                'description'       => 'Whether to highlight this project on portfolio homepages',
                'sanitize_callback' => 'rest_sanitize_boolean',
            ],
            'project_context' => [
                'type'              => 'string',
                'description'       => 'Background context and project framing for the case study',
                'sanitize_callback' => 'wp_kses_post',
            ],
            'project_challenge' => [
                'type'              => 'string',
                'description'       => 'The challenge or problem statement for the case study',
                'sanitize_callback' => 'wp_kses_post',
            ],
            'project_discovery' => [
                'type'              => 'string',
                'description'       => 'Research, user discovery, and technical audit findings',
                'sanitize_callback' => 'wp_kses_post',
            ],
            'project_strategy' => [
                'type'              => 'string',
                'description'       => 'Product strategy and architectural approach',
                'sanitize_callback' => 'wp_kses_post',
            ],
            'project_making_of' => [
                'type'              => 'string',
                'description'       => 'Design and engineering process narrative',
                'sanitize_callback' => 'wp_kses_post',
            ],
            'project_solution' => [
                'type'              => 'string',
                'description'       => 'The solution implemented for the case study',
                'sanitize_callback' => 'wp_kses_post',
            ],
            'project_reveal' => [
                'type'              => 'string',
                'description'       => 'Editorial intro for the visual reveal and screenshot gallery',
                'sanitize_callback' => 'wp_kses_post',
            ],
            'project_results' => [
                'type'              => 'string',
                'description'       => 'Measurable outcomes, impact, or key achievements',
                'sanitize_callback' => 'wp_kses_post',
            ],
            'project_reflection' => [
                'type'              => 'string',
                'description'       => 'Closing reflections and key learnings from the project',
                'sanitize_callback' => 'wp_kses_post',
            ],
            'project_before_image_id' => [
                'type'              => 'integer',
                'description'       => 'Attachment ID for the Before comparison image',
                'sanitize_callback' => 'absint',
            ],
            'project_after_image_id' => [
                'type'              => 'integer',
                'description'       => 'Attachment ID for the After comparison image',
                'sanitize_callback' => 'absint',
            ],
            'project_before_after_label' => [
                'type'              => 'string',
                'description'       => 'Optional eyebrow label above the Before/After comparison slider',
                'sanitize_callback' => 'sanitize_text_field',
            ],
            'project_before_after_caption' => [
                'type'              => 'string',
                'description'       => 'Optional caption below the Before/After comparison slider',
                'sanitize_callback' => 'sanitize_text_field',
            ],
            'project_gallery' => [
                'type'              => 'string',
                'description'       => 'Comma-separated media attachment IDs for the project screenshot gallery',
                'sanitize_callback' => 'sanitize_text_field',
            ],
            'project_testimonial_quote' => [
                'type'              => 'string',
                'description'       => 'Client testimonial or feedback quote',
                'sanitize_callback' => 'wp_kses_post',
            ],
            'project_testimonial_author' => [
                'type'              => 'string',
                'description'       => 'Author of the testimonial',
                'sanitize_callback' => 'sanitize_text_field',
            ],
            'project_testimonial_role' => [
                'type'              => 'string',
                'description'       => 'Author role or company title',
                'sanitize_callback' => 'sanitize_text_field',
            ],
        ];

        foreach ($fields as $field_key => $config) {
            register_post_meta('project', $field_key, [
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
            'amannex_project_details',
            __('Project Details & Links', 'my-projects'),
            [__CLASS__, 'render_details_meta_box'],
            'project',
            'normal',
            'high'
        );

        add_meta_box(
            'amannex_project_case_study',
            __('Case Study Documentary Chapters', 'my-projects'),
            [__CLASS__, 'render_case_study_meta_box'],
            'project',
            'normal',
            'default'
        );

        add_meta_box(
            'amannex_project_before_after',
            __('Before & After Visual Comparison', 'my-projects'),
            [__CLASS__, 'render_before_after_meta_box'],
            'project',
            'normal',
            'default'
        );

        add_meta_box(
            'amannex_project_gallery',
            __('Project Media & Screenshot Gallery', 'my-projects'),
            [__CLASS__, 'render_gallery_meta_box'],
            'project',
            'normal',
            'default'
        );

        add_meta_box(
            'amannex_project_testimonial',
            __('Client Feedback & Testimonial', 'my-projects'),
            [__CLASS__, 'render_testimonial_meta_box'],
            'project',
            'normal',
            'default'
        );
    }

    /**
     * Render Primary Details Meta Box
     */
    public static function render_details_meta_box($post) {
        wp_nonce_field('amannex_save_project_meta', 'amannex_project_meta_nonce');

        $subtitle         = get_post_meta($post->ID, 'project_subtitle', true);
        $client_name      = get_post_meta($post->ID, 'client_name', true);
        $project_role     = get_post_meta($post->ID, 'project_role', true);
        $project_industry = get_post_meta($post->ID, 'project_industry', true);
        $project_services = get_post_meta($post->ID, 'project_services', true);
        $project_year     = get_post_meta($post->ID, 'project_year', true);
        $project_status   = get_post_meta($post->ID, 'project_status', true) ?: 'completed';
        $project_url      = get_post_meta($post->ID, 'project_url', true);
        $github_url       = get_post_meta($post->ID, 'github_url', true);
        $featured_project = get_post_meta($post->ID, 'featured_project', true);
        ?>
        <style>
            .amx-meta-grid {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                gap: 16px 24px;
                margin-top: 10px;
            }
            .amx-field {
                display: flex;
                flex-direction: column;
            }
            .amx-field.full-width {
                grid-column: span 2;
            }
            .amx-field label {
                font-weight: 600;
                margin-bottom: 6px;
                color: #1e1e1e;
            }
            .amx-field input[type="text"],
            .amx-field input[type="url"],
            .amx-field select,
            .amx-field textarea {
                padding: 8px 12px;
                border: 1px solid #8c8f94;
                border-radius: 4px;
                font-size: 14px;
                width: 100%;
                box-sizing: border-box;
            }
            .amx-field textarea {
                resize: vertical;
                min-height: 90px;
            }
            .amx-field .description {
                font-size: 12px;
                color: #646970;
                margin-top: 4px;
            }
            .amx-checkbox-field {
                grid-column: span 2;
                display: flex;
                align-items: center;
                gap: 10px;
                padding: 12px 0 6px 0;
                border-top: 1px solid #f0f0f1;
                margin-top: 8px;
            }
            .amx-checkbox-field label {
                font-weight: 600;
                cursor: pointer;
            }
        </style>

        <div class="amx-meta-grid">
            <div class="amx-field full-width">
                <label for="project_subtitle"><?php _e('Project Subtitle / One-Liner', 'my-projects'); ?></label>
                <input type="text" id="project_subtitle" name="project_subtitle" value="<?php echo esc_attr($subtitle); ?>" placeholder="e.g. Modern Full-Stack Real Estate Booking Engine" />
                <span class="description"><?php _e('Short description displayed under the title in project cards and case study hero.', 'my-projects'); ?></span>
            </div>

            <div class="amx-field">
                <label for="client_name"><?php _e('Client / Organization', 'my-projects'); ?></label>
                <input type="text" id="client_name" name="client_name" value="<?php echo esc_attr($client_name); ?>" placeholder="e.g. AmanneX or Acme Corp" />
                <span class="description"><?php _e('Company or client the project was delivered to.', 'my-projects'); ?></span>
            </div>

            <div class="amx-field">
                <label for="project_role"><?php _e('Your Role', 'my-projects'); ?></label>
                <input type="text" id="project_role" name="project_role" value="<?php echo esc_attr($project_role); ?>" placeholder="e.g. Full-Stack Developer, UI/UX Architect" />
                <span class="description"><?php _e('Your primary responsibilities on this project.', 'my-projects'); ?></span>
            </div>

            <div class="amx-field">
                <label for="project_industry"><?php _e('Industry / Sector', 'my-projects'); ?></label>
                <input type="text" id="project_industry" name="project_industry" value="<?php echo esc_attr($project_industry); ?>" placeholder="e.g. Hospitality & Travel, FinTech, Real Estate" />
                <span class="description"><?php _e('Shown as Industry in the case study metadata strip (falls back to Categories if empty).', 'my-projects'); ?></span>
            </div>

            <div class="amx-field">
                <label for="project_services"><?php _e('Services Delivered', 'my-projects'); ?></label>
                <input type="text" id="project_services" name="project_services" value="<?php echo esc_attr($project_services); ?>" placeholder="e.g. UI/UX Design, Full-Stack Development, SEO" />
                <span class="description"><?php _e('Comma-separated services list (falls back to Role if empty).', 'my-projects'); ?></span>
            </div>

            <div class="amx-field">
                <label for="project_year"><?php _e('Timeline / Duration', 'my-projects'); ?></label>
                <input type="text" id="project_year" name="project_year" value="<?php echo esc_attr($project_year); ?>" placeholder="e.g. 2024 - 2025 or 3 Months" />
                <span class="description"><?php _e('Project completion date or delivery duration.', 'my-projects'); ?></span>
            </div>

            <div class="amx-field">
                <label for="project_status"><?php _e('Project Status', 'my-projects'); ?></label>
                <select id="project_status" name="project_status">
                    <option value="completed" <?php selected($project_status, 'completed'); ?>><?php _e('Completed', 'my-projects'); ?></option>
                    <option value="in_progress" <?php selected($project_status, 'in_progress'); ?>><?php _e('In Progress', 'my-projects'); ?></option>
                    <option value="concept" <?php selected($project_status, 'concept'); ?>><?php _e('Concept / Prototype', 'my-projects'); ?></option>
                    <option value="archived" <?php selected($project_status, 'archived'); ?>><?php _e('Archived', 'my-projects'); ?></option>
                </select>
                <span class="description"><?php _e('Development status (independent of WordPress post publication).', 'my-projects'); ?></span>
            </div>

            <div class="amx-field">
                <label for="project_url"><?php _e('Live Demo URL', 'my-projects'); ?></label>
                <input type="url" id="project_url" name="project_url" value="<?php echo esc_url($project_url); ?>" placeholder="https://example.com" />
                <span class="description"><?php _e('Public link to view the deployed website or app.', 'my-projects'); ?></span>
            </div>

            <div class="amx-field">
                <label for="github_url"><?php _e('GitHub / Source Repository URL', 'my-projects'); ?></label>
                <input type="url" id="github_url" name="github_url" value="<?php echo esc_url($github_url); ?>" placeholder="https://github.com/amansaifi/project" />
                <span class="description"><?php _e('Source code link (leave empty if proprietary/closed-source).', 'my-projects'); ?></span>
            </div>

            <div class="amx-checkbox-field">
                <input type="checkbox" id="featured_project" name="featured_project" value="1" <?php checked($featured_project, '1'); ?> />
                <label for="featured_project"><?php _e('Mark as Featured Project (prioritize in showcases and homepage grids)', 'my-projects'); ?></label>
            </div>
        </div>
        <?php
    }

    /**
     * Render Case Study Meta Box (Documentary Chapters)
     */
    public static function render_case_study_meta_box($post) {
        $chapters = [
            'project_context' => [
                'label'       => __('01. The Context (Background & Framing)', 'my-projects'),
                'placeholder' => __('Introduce the client, market backdrop, and initial project goals...', 'my-projects'),
                'description' => __('Optional editorial opening chapter. Falls back to the main editor content if left empty.', 'my-projects'),
                'rows'        => 3,
            ],
            'project_challenge' => [
                'label'       => __('02. The Challenge (Problem Statement)', 'my-projects'),
                'placeholder' => __('Describe the core bottleneck, requirements, or problem the client/project faced...', 'my-projects'),
                'description' => __('What problem did this project set out to solve? (Hidden if left empty).', 'my-projects'),
                'rows'        => 4,
            ],
            'project_discovery' => [
                'label'       => __('03. The Discovery (Research & Audit)', 'my-projects'),
                'placeholder' => __('Summarize user research, technical audits, or key insights uncovered...', 'my-projects'),
                'description' => __('Optional discovery findings chapter. (Hidden if left empty).', 'my-projects'),
                'rows'        => 3,
            ],
            'project_strategy' => [
                'label'       => __('04. The Strategy (Product & Technical Direction)', 'my-projects'),
                'placeholder' => __('Outline the strategic roadmap, UX direction, and architecture decisions...', 'my-projects'),
                'description' => __('Optional strategy chapter. (Hidden if left empty).', 'my-projects'),
                'rows'        => 3,
            ],
            'project_making_of' => [
                'label'       => __('05. The Making Of (Design & Engineering Process)', 'my-projects'),
                'placeholder' => __('Walk through iterations, system design, and engineering craft...', 'my-projects'),
                'description' => __('Optional process chapter shown with Solution and Before/After slider. (Hidden if left empty).', 'my-projects'),
                'rows'        => 4,
            ],
            'project_solution' => [
                'label'       => __('06. The Solution (Architecture & Execution)', 'my-projects'),
                'placeholder' => __('Explain what was engineered, designed, or deployed to overcome the challenge...', 'my-projects'),
                'description' => __('Core implementation details. Used as Making Of fallback if Making Of is empty.', 'my-projects'),
                'rows'        => 4,
            ],
            'project_reveal' => [
                'label'       => __('07. The Reveal (Visual Showcase Intro)', 'my-projects'),
                'placeholder' => __('Short narrative introducing the final UI screenshots and visual gallery...', 'my-projects'),
                'description' => __('Optional editorial intro displayed above the screenshot gallery. (Hidden if left empty).', 'my-projects'),
                'rows'        => 3,
            ],
            'project_results' => [
                'label'       => __('08. The Impact (Measurable Results)', 'my-projects'),
                'placeholder' => __('e.g. 99.9% uptime, 40% reduction in latency, 2.5x increase in user engagement...', 'my-projects'),
                'description' => __('Quantifiable outcomes or metrics resulting from this build. (Hidden if left empty).', 'my-projects'),
                'rows'        => 3,
            ],
            'project_reflection' => [
                'label'       => __('09. The Reflection (Key Learnings & Next Steps)', 'my-projects'),
                'placeholder' => __('Share lessons learned, trade-offs made, and future evolution...', 'my-projects'),
                'description' => __('Optional closing reflection chapter. (Hidden if left empty).', 'my-projects'),
                'rows'        => 3,
            ],
        ];
        ?>
        <div class="amx-meta-grid">
            <?php foreach ($chapters as $field_key => $meta) :
                $val = get_post_meta($post->ID, $field_key, true);
            ?>
                <div class="amx-field full-width">
                    <label for="<?php echo esc_attr($field_key); ?>"><?php echo esc_html($meta['label']); ?></label>
                    <textarea id="<?php echo esc_attr($field_key); ?>" name="<?php echo esc_attr($field_key); ?>" rows="<?php echo esc_attr($meta['rows']); ?>" placeholder="<?php echo esc_attr($meta['placeholder']); ?>"><?php echo esc_textarea($val); ?></textarea>
                    <span class="description"><?php echo esc_html($meta['description']); ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
    }

    /**
     * Render Before & After Comparison Meta Box
     */
    public static function render_before_after_meta_box($post) {
        $before_id = intval(get_post_meta($post->ID, 'project_before_image_id', true));
        $after_id  = intval(get_post_meta($post->ID, 'project_after_image_id', true));
        $label     = get_post_meta($post->ID, 'project_before_after_label', true);
        $caption   = get_post_meta($post->ID, 'project_before_after_caption', true);

        $slots = [
            'before' => [
                'input_id' => 'project_before_image_id',
                'img_id'   => $before_id,
                'title'    => __('Before Image (Old / Legacy)', 'my-projects'),
            ],
            'after' => [
                'input_id' => 'project_after_image_id',
                'img_id'   => $after_id,
                'title'    => __('After Image (Redesign / Final)', 'my-projects'),
            ],
        ];
        ?>
        <div class="amx-meta-grid">
            <div class="amx-field">
                <label for="project_before_after_label"><?php _e('Comparison Eyebrow Label', 'my-projects'); ?></label>
                <input type="text" id="project_before_after_label" name="project_before_after_label" value="<?php echo esc_attr($label); ?>" placeholder="e.g. Booking Flow Redesign" />
                <span class="description"><?php _e('Optional label displayed above the interactive comparison slider.', 'my-projects'); ?></span>
            </div>

            <div class="amx-field">
                <label for="project_before_after_caption"><?php _e('Comparison Caption', 'my-projects'); ?></label>
                <input type="text" id="project_before_after_caption" name="project_before_after_caption" value="<?php echo esc_attr($caption); ?>" placeholder="e.g. Drag the handle to compare legacy checkout vs. redesigned flow." />
                <span class="description"><?php _e('Optional caption shown below the slider.', 'my-projects'); ?></span>
            </div>

            <?php foreach ($slots as $slot_key => $slot) :
                $thumb_url = $slot['img_id'] ? wp_get_attachment_image_url($slot['img_id'], 'medium') : '';
            ?>
                <div class="amx-field amx-single-media-field" data-slot="<?php echo esc_attr($slot_key); ?>">
                    <label><?php echo esc_html($slot['title']); ?></label>
                    <input type="hidden" id="<?php echo esc_attr($slot['input_id']); ?>" name="<?php echo esc_attr($slot['input_id']); ?>" value="<?php echo esc_attr($slot['img_id'] ?: ''); ?>" class="amx-single-media-input" />
                    <div class="amx-single-media-preview" style="margin-bottom: 10px; min-height: 110px; border: 2px dashed #c3c4c7; border-radius: 6px; background: #f6f7f7; display: flex; align-items: center; justify-content: center; overflow: hidden;">
                        <?php if ($thumb_url) : ?>
                            <img src="<?php echo esc_url($thumb_url); ?>" alt="" style="max-width: 100%; max-height: 150px; object-fit: cover; display: block;" />
                        <?php else : ?>
                            <span class="amx-single-media-empty" style="color: #646970; font-size: 12px;"><?php _e('No image selected', 'my-projects'); ?></span>
                        <?php endif; ?>
                    </div>
                    <div style="display: flex; gap: 8px;">
                        <button type="button" class="button button-secondary amx-select-single-media"><?php _e('Select Image', 'my-projects'); ?></button>
                        <button type="button" class="button amx-clear-single-media" style="<?php echo $thumb_url ? '' : 'display:none;'; ?>"><?php _e('Remove', 'my-projects'); ?></button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <script>
        jQuery(document).ready(function($) {
            $('.amx-single-media-field').each(function() {
                var $wrapper = $(this);
                var $input   = $wrapper.find('.amx-single-media-input');
                var $preview = $wrapper.find('.amx-single-media-preview');
                var $clear   = $wrapper.find('.amx-clear-single-media');
                var singleFrame;

                $wrapper.find('.amx-select-single-media').on('click', function(e) {
                    e.preventDefault();
                    if (singleFrame) {
                        singleFrame.open();
                        return;
                    }
                    singleFrame = wp.media({
                        title: '<?php echo esc_js(__('Select Comparison Image', 'my-projects')); ?>',
                        button: { text: '<?php echo esc_js(__('Use This Image', 'my-projects')); ?>' },
                        multiple: false,
                        library: { type: 'image' }
                    });
                    singleFrame.on('select', function() {
                        var att = singleFrame.state().get('selection').first().toJSON();
                        var url = (att.sizes && att.sizes.medium) ? att.sizes.medium.url : att.url;
                        $input.val(att.id);
                        $preview.html('<img src="' + url + '" alt="" style="max-width:100%;max-height:150px;object-fit:cover;display:block;" />');
                        $clear.show();
                    });
                    singleFrame.open();
                });

                $clear.on('click', function(e) {
                    e.preventDefault();
                    $input.val('');
                    $preview.html('<span class="amx-single-media-empty" style="color:#646970;font-size:12px;"><?php echo esc_js(__('No image selected', 'my-projects')); ?></span>');
                    $clear.hide();
                });
            });
        });
        </script>
        <?php
    }

    /**
     * Render Project Gallery Meta Box
     */
    public static function render_gallery_meta_box($post) {
        $gallery_ids_str = get_post_meta($post->ID, 'project_gallery', true);
        $gallery_ids     = !empty($gallery_ids_str) ? array_filter(explode(',', $gallery_ids_str)) : [];
        ?>
        <style>
            .amx-gallery-wrapper {
                padding: 10px 0;
            }
            .amx-gallery-grid {
                display: flex;
                flex-wrap: wrap;
                gap: 12px;
                margin-top: 15px;
                min-height: 80px;
                padding: 12px;
                border: 2px dashed #c3c4c7;
                border-radius: 6px;
                background: #f6f7f7;
            }
            .amx-gallery-item {
                position: relative;
                width: 90px;
                height: 90px;
                border-radius: 4px;
                overflow: hidden;
                box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            }
            .amx-gallery-item img {
                width: 100%;
                height: 100%;
                object-fit: cover;
                display: block;
            }
            .amx-gallery-remove {
                position: absolute;
                top: 4px;
                right: 4px;
                background: rgba(220, 38, 38, 0.9);
                color: #fff;
                border: none;
                border-radius: 50%;
                width: 20px;
                height: 20px;
                line-height: 18px;
                text-align: center;
                cursor: pointer;
                font-weight: bold;
                font-size: 13px;
                padding: 0;
            }
            .amx-gallery-remove:hover {
                background: #b91c1c;
            }
        </style>

        <div class="amx-gallery-wrapper">
            <input type="hidden" id="amx_project_gallery" name="project_gallery" value="<?php echo esc_attr($gallery_ids_str); ?>" />

            <button type="button" id="amx_upload_gallery_btn" class="button button-secondary">
                <span class="dashicons dashicons-format-gallery" style="vertical-align: text-top; margin-right: 4px;"></span>
                <?php _e('Add / Select Gallery Images', 'my-projects'); ?>
            </button>
            <span class="description" style="margin-left: 10px;">
                <?php _e('Upload mockups, app screenshots, architecture diagrams, or UI designs.', 'my-projects'); ?>
            </span>

            <div id="amx_gallery_preview" class="amx-gallery-grid">
                <?php
                if (!empty($gallery_ids)) :
                    foreach ($gallery_ids as $img_id) :
                        $img_url = wp_get_attachment_image_url($img_id, 'thumbnail');
                        if ($img_url) :
                ?>
                            <div class="amx-gallery-item" data-id="<?php echo esc_attr($img_id); ?>">
                                <img src="<?php echo esc_url($img_url); ?>" alt="" />
                                <button type="button" class="amx-gallery-remove" title="<?php esc_attr_e('Remove image', 'my-projects'); ?>">&times;</button>
                            </div>
                <?php
                        endif;
                    endforeach;
                else :
                ?>
                    <p class="amx-gallery-empty" style="color:#646970;margin:auto;font-size:13px;">
                        <?php _e('No gallery images added yet. Click above to select from Media Library.', 'my-projects'); ?>
                    </p>
                <?php endif; ?>
            </div>
        </div>

        <script>
        jQuery(document).ready(function($) {
            var frame;
            var $galleryInput = $('#amx_project_gallery');
            var $previewGrid  = $('#amx_gallery_preview');

            $('#amx_upload_gallery_btn').on('click', function(e) {
                e.preventDefault();

                if (frame) {
                    frame.open();
                    return;
                }

                frame = wp.media({
                    title: '<?php echo esc_js(__('Select or Upload Project Gallery Images', 'my-projects')); ?>',
                    button: { text: '<?php echo esc_js(__('Add to Gallery', 'my-projects')); ?>' },
                    multiple: true,
                    library: { type: 'image' }
                });

                frame.on('select', function() {
                    var attachments = frame.state().get('selection').toJSON();
                    var currentIds = $galleryInput.val() ? $galleryInput.val().split(',').filter(Boolean) : [];

                    $('.amx-gallery-empty').remove();

                    attachments.forEach(function(att) {
                        var idStr = att.id.toString();
                        if (currentIds.indexOf(idStr) === -1) {
                            currentIds.push(idStr);
                            var thumbUrl = att.sizes && att.sizes.thumbnail ? att.sizes.thumbnail.url : att.url;
                            $previewGrid.append(
                                '<div class="amx-gallery-item" data-id="' + idStr + '">' +
                                '<img src="' + thumbUrl + '" alt="" />' +
                                '<button type="button" class="amx-gallery-remove">&times;</button>' +
                                '</div>'
                            );
                        }
                    });

                    $galleryInput.val(currentIds.join(','));
                });

                frame.open();
            });

            // Remove gallery item
            $previewGrid.on('click', '.amx-gallery-remove', function(e) {
                e.preventDefault();
                var $item = $(this).closest('.amx-gallery-item');
                var idToRemove = $item.data('id').toString();
                var currentIds = $galleryInput.val() ? $galleryInput.val().split(',').filter(Boolean) : [];

                currentIds = currentIds.filter(function(id) {
                    return id !== idToRemove;
                });

                $galleryInput.val(currentIds.join(','));
                $item.remove();

                if (currentIds.length === 0) {
                    $previewGrid.html('<p class="amx-gallery-empty" style="color:#646970;margin:auto;font-size:13px;"><?php echo esc_js(__('No gallery images added yet. Click above to select from Media Library.', 'my-projects')); ?></p>');
                }
            });
        });
        </script>
        <?php
    }

    /**
     * Render Client Testimonial Meta Box
     */
    public static function render_testimonial_meta_box($post) {
        $quote  = get_post_meta($post->ID, 'project_testimonial_quote', true);
        $author = get_post_meta($post->ID, 'project_testimonial_author', true);
        $role   = get_post_meta($post->ID, 'project_testimonial_role', true);
        ?>
        <div class="amx-meta-grid">
            <div class="amx-field full-width">
                <label for="project_testimonial_quote"><?php _e('Client Quote / Feedback', 'my-projects'); ?></label>
                <textarea id="project_testimonial_quote" name="project_testimonial_quote" rows="3" placeholder="<?php esc_attr_e('“Working with the team was an exceptional experience. Delivery was on-time and performance skyrocketed...”', 'my-projects'); ?>"><?php echo esc_textarea($quote); ?></textarea>
                <span class="description"><?php _e('Direct testimonial from the client or stakeholder. (Hidden on frontend if empty).', 'my-projects'); ?></span>
            </div>

            <div class="amx-field">
                <label for="project_testimonial_author"><?php _e('Author / Client Name', 'my-projects'); ?></label>
                <input type="text" id="project_testimonial_author" name="project_testimonial_author" value="<?php echo esc_attr($author); ?>" placeholder="e.g. Alex Johnson" />
                <span class="description"><?php _e('Full name of the person giving the testimonial.', 'my-projects'); ?></span>
            </div>

            <div class="amx-field">
                <label for="project_testimonial_role"><?php _e('Title / Company', 'my-projects'); ?></label>
                <input type="text" id="project_testimonial_role" name="project_testimonial_role" value="<?php echo esc_attr($role); ?>" placeholder="e.g. Head of Product, FinTech Labs" />
                <span class="description"><?php _e('Professional title and organization.', 'my-projects'); ?></span>
            </div>
        </div>
        <?php
    }

    /**
     * Save Meta Box Form Data
     */
    public static function save_meta_box($post_id) {
        if (!isset($_POST['amannex_project_meta_nonce']) || !wp_verify_nonce($_POST['amannex_project_meta_nonce'], 'amannex_save_project_meta')) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        // Single-line text fields
        $text_fields = [
            'project_subtitle',
            'client_name',
            'project_role',
            'project_industry',
            'project_services',
            'project_year',
            'project_before_after_label',
            'project_before_after_caption',
            'project_gallery',
            'project_testimonial_author',
            'project_testimonial_role',
        ];
        foreach ($text_fields as $field) {
            if (isset($_POST[$field])) {
                update_post_meta($post_id, $field, sanitize_text_field($_POST[$field]));
            } else {
                delete_post_meta($post_id, $field);
            }
        }

        // Integer attachment ID fields (Before/After comparison)
        $int_fields = ['project_before_image_id', 'project_after_image_id'];
        foreach ($int_fields as $field) {
            $val = isset($_POST[$field]) ? absint($_POST[$field]) : 0;
            if ($val > 0) {
                update_post_meta($post_id, $field, $val);
            } else {
                delete_post_meta($post_id, $field);
            }
        }

        // Status field
        if (isset($_POST['project_status'])) {
            $allowed = ['completed', 'in_progress', 'concept', 'archived'];
            $status  = sanitize_key($_POST['project_status']);
            update_post_meta($post_id, 'project_status', in_array($status, $allowed, true) ? $status : 'completed');
        }

        // URLs
        $url_fields = ['project_url', 'github_url'];
        foreach ($url_fields as $field) {
            if (isset($_POST[$field])) {
                update_post_meta($post_id, $field, esc_url_raw($_POST[$field]));
            } else {
                delete_post_meta($post_id, $field);
            }
        }

        // Featured checkbox
        $featured = !empty($_POST['featured_project']) ? '1' : '0';
        update_post_meta($post_id, 'featured_project', $featured);

        // Rich HTML text areas (Case Study chapters + Testimonial quote)
        $rich_fields = [
            'project_context',
            'project_challenge',
            'project_discovery',
            'project_strategy',
            'project_making_of',
            'project_solution',
            'project_reveal',
            'project_results',
            'project_reflection',
            'project_testimonial_quote',
        ];
        foreach ($rich_fields as $field) {
            if (isset($_POST[$field])) {
                update_post_meta($post_id, $field, wp_kses_post($_POST[$field]));
            } else {
                delete_post_meta($post_id, $field);
            }
        }
    }
}
