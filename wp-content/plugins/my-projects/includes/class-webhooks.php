<?php
/**
 * Headless Frontend On-Demand Revalidation Webhook Engine
 *
 * Dispatches automated non-blocking webhooks to Next.js / Astro / Remix frontends
 * when portfolio projects are published, edited, or deleted.
 *
 * @package Amannex_Projects
 */

if (!defined('ABSPATH')) {
    exit;
}

class Amannex_Projects_Webhooks {

    const OPTION_WEBHOOK_URL    = 'amannex_projects_webhook_url';
    const OPTION_WEBHOOK_SECRET = 'amannex_projects_webhook_secret';

    public static function init() {
        add_action('admin_menu', [__CLASS__, 'register_settings_page']);
        add_action('admin_init', [__CLASS__, 'register_settings']);
        add_action('save_post_project', [__CLASS__, 'dispatch_on_save'], 20, 2);
        add_action('before_delete_post', [__CLASS__, 'dispatch_on_delete']);
    }

    /**
     * Add Headless Settings page under Projects menu
     */
    public static function register_settings_page() {
        add_submenu_page(
            'edit.php?post_type=project',
            __('Headless Frontend Webhooks', 'my-projects'),
            __('Headless Settings', 'my-projects'),
            'manage_options',
            'amannex-projects-headless',
            [__CLASS__, 'render_settings_page']
        );
    }

    /**
     * Register settings in WP options
     */
    public static function register_settings() {
        register_setting('amannex_projects_headless_group', self::OPTION_WEBHOOK_URL, [
            'type'              => 'string',
            'sanitize_callback' => 'esc_url_raw',
        ]);

        register_setting('amannex_projects_headless_group', self::OPTION_WEBHOOK_SECRET, [
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
        ]);
    }

    /**
     * Render Settings Page UI
     */
    public static function render_settings_page() {
        ?>
        <div class="wrap">
            <h1><?php _e('Headless Frontend & Webhook Settings', 'my-projects'); ?></h1>
            <p><?php _e('Configure on-demand cache revalidation for Next.js, Vercel, or custom headless frontends.', 'my-projects'); ?></p>

            <form method="post" action="options.php">
                <?php
                settings_fields('amannex_projects_headless_group');
                do_settings_sections('amannex_projects_headless_group');
                $webhook_url    = get_option(self::OPTION_WEBHOOK_URL, '');
                $webhook_secret = get_option(self::OPTION_WEBHOOK_SECRET, '');
                ?>

                <table class="form-table" role="presentation">
                    <tbody>
                        <tr>
                            <th scope="row"><label for="<?php echo esc_attr(self::OPTION_WEBHOOK_URL); ?>"><?php _e('Revalidation Webhook URL', 'my-projects'); ?></label></th>
                            <td>
                                <input name="<?php echo esc_attr(self::OPTION_WEBHOOK_URL); ?>" type="url" id="<?php echo esc_attr(self::OPTION_WEBHOOK_URL); ?>" value="<?php echo esc_url($webhook_url); ?>" class="regular-text" placeholder="https://amannex.me/api/revalidate" />
                                <p class="description"><?php _e('Endpoint on your frontend that triggers ISR / cache invalidation when a project changes.', 'my-projects'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="<?php echo esc_attr(self::OPTION_WEBHOOK_SECRET); ?>"><?php _e('Webhook Secret Token', 'my-projects'); ?></label></th>
                            <td>
                                <input name="<?php echo esc_attr(self::OPTION_WEBHOOK_SECRET); ?>" type="password" id="<?php echo esc_attr(self::OPTION_WEBHOOK_SECRET); ?>" value="<?php echo esc_attr($webhook_secret); ?>" class="regular-text" />
                                <p class="description"><?php _e('Secret key verified by your frontend API route to prevent unauthorized triggers.', 'my-projects'); ?></p>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <?php submit_button(__('Save Headless Settings', 'my-projects')); ?>
            </form>

            <div class="card" style="margin-top: 24px; padding: 20px; max-width: 800px;">
                <h3 style="margin-top: 0;"><?php _e('Next.js Revalidation Route Example', 'my-projects'); ?></h3>
                <pre style="background: #f0f0f1; padding: 14px; border-radius: 6px; font-size: 13px; overflow-x: auto;">
// app/api/revalidate/route.ts (Next.js App Router)
import { NextRequest, NextResponse } from 'next/server';
import { revalidatePath } from 'next/cache';

export async function POST(req: NextRequest) {
  const { secret, slug } = await req.json();
  if (secret !== process.env.WP_REVALIDATE_SECRET) {
    return NextResponse.json({ message: 'Invalid secret' }, { status: 401 });
  }

  revalidatePath('/projects');
  if (slug) revalidatePath(`/projects/${slug}`);

  return NextResponse.json({ revalidated: true, now: Date.now() });
}
                </pre>
            </div>
        </div>
        <?php
    }

    /**
     * Dispatch webhook on project save/publish
     */
    public static function dispatch_on_save($post_id, $post) {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (wp_is_post_revision($post_id)) return;
        if ($post->post_status !== 'publish') return;

        self::dispatch_webhook('project_saved', [
            'id'    => $post_id,
            'slug'  => $post->post_name,
            'title' => $post->post_title,
        ]);
    }

    /**
     * Dispatch webhook on project delete
     */
    public static function dispatch_on_delete($post_id) {
        if (get_post_type($post_id) !== 'project') return;

        $slug = get_post_field('post_name', $post_id);
        self::dispatch_webhook('project_deleted', [
            'id'   => $post_id,
            'slug' => $slug,
        ]);
    }

    /**
     * Non-blocking HTTP POST dispatcher
     */
    private static function dispatch_webhook($event, $payload) {
        $webhook_url = get_option(self::OPTION_WEBHOOK_URL);
        if (empty($webhook_url)) return;

        $secret = get_option(self::OPTION_WEBHOOK_SECRET, '');

        $body = array_merge([
            'event'     => $event,
            'secret'    => $secret,
            'timestamp' => time(),
        ], $payload);

        wp_remote_post($webhook_url, [
            'timeout'   => 5,
            'blocking'  => false, // Non-blocking: will never slow down WP admin save
            'headers'   => [
                'Content-Type' => 'application/json',
                'User-Agent'   => 'Amannex-Projects-Webhook/' . AMANNEX_PROJECTS_VERSION,
            ],
            'body'      => wp_json_encode($body),
        ]);
    }
}
