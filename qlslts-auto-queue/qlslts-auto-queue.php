<?php
/**
 * Plugin Name: QLSLTS Auto Queue
 * Description: Module lay so tu dong cho plugin qlslts. Chu tau lay so bang so dang ky tau, user cang goi so va autofill vao giay ghi chep san luong.
 * Version: 1.0.0
 * Author: QLSLTS Team
 * Text Domain: qlslts-auto-queue
 */

if (!defined('ABSPATH')) {
    exit;
}

final class QLSLTS_Auto_Queue_Plugin
{
    private const OPTION_CURRENT_TOKEN = 'qlslts_current_token';
    private const OPTION_CURRENT_REGISTRATION = 'qlslts_current_registration';
    private const TABLE_QUEUE = 'qlslts_queue_numbers';
    private const CAP_MANAGE_QUEUE = 'qlslts_manage_queue';

    public static function init(): void
    {
        register_activation_hook(__FILE__, [self::class, 'activate']);
        add_action('admin_menu', [self::class, 'register_admin_menu']);
        add_action('admin_enqueue_scripts', [self::class, 'enqueue_admin_assets']);
        add_action('wp_enqueue_scripts', [self::class, 'enqueue_front_assets']);
        add_shortcode('qlslts_get_number', [self::class, 'render_frontend_get_number']);
        add_shortcode('qlslts_queue_status', [self::class, 'render_frontend_queue_status']);
        add_shortcode('qlslts_production_log_form', [self::class, 'render_production_log_form']);
        add_shortcode('qlslts_production_log_autofill', [self::class, 'render_production_log_autofill']);
        add_action('rest_api_init', [self::class, 'register_rest_routes']);
    }

    public static function activate(): void
    {
        global $wpdb;

        $table_name = $wpdb->prefix . self::TABLE_QUEUE;
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$table_name} (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            boat_id VARCHAR(100) NOT NULL,
            registration_number VARCHAR(100) NOT NULL,
            token_number BIGINT(20) UNSIGNED NOT NULL,
            queue_date DATE NOT NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'waiting',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            called_at DATETIME NULL,
            PRIMARY KEY  (id),
            KEY idx_queue_waiting (queue_date, status, token_number),
            KEY idx_boat_waiting (boat_id, status),
            UNIQUE KEY uniq_queue_date_token (queue_date, token_number)
        ) {$charset_collate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);

        self::ensure_roles_and_caps();
    }

    private static function ensure_roles_and_caps(): void
    {
        $administrator = get_role('administrator');
        if ($administrator instanceof WP_Role) {
            $administrator->add_cap(self::CAP_MANAGE_QUEUE);
        }

        add_role(
            'qlslts_port_user',
            'QLSLTS Port User',
            [
                'read' => true,
                self::CAP_MANAGE_QUEUE => true,
            ]
        );
    }

    public static function register_admin_menu(): void
    {
        add_menu_page(
            'QLSLTS Queue',
            'QLSLTS Queue',
            self::CAP_MANAGE_QUEUE,
            'qlslts-queue-admin',
            [self::class, 'render_admin_page'],
            'dashicons-list-view',
            58
        );
    }

    public static function enqueue_front_assets(): void
    {
        wp_register_script(
            'qlslts-queue-frontend',
            plugin_dir_url(__FILE__) . 'assets/js/frontend.js',
            [],
            '1.0.0',
            true
        );

        wp_localize_script('qlslts-queue-frontend', 'qlsltsQueueConfig', [
            'apiBase' => esc_url_raw(rest_url('qlslts/v1')),
            'nonce' => wp_create_nonce('wp_rest'),
            'defaultPollMs' => 5000,
        ]);
    }

    public static function enqueue_admin_assets(string $hook): void
    {
        if ($hook !== 'toplevel_page_qlslts-queue-admin') {
            return;
        }

        wp_register_script(
            'qlslts-queue-admin',
            plugin_dir_url(__FILE__) . 'assets/js/admin.js',
            [],
            '1.0.0',
            true
        );

        wp_localize_script('qlslts-queue-admin', 'qlsltsQueueAdminConfig', [
            'apiBase' => esc_url_raw(rest_url('qlslts/v1')),
            'nonce' => wp_create_nonce('wp_rest'),
        ]);

        wp_enqueue_script('qlslts-queue-admin');
    }

    public static function render_frontend_get_number(): string
    {
        wp_enqueue_script('qlslts-queue-frontend');

        ob_start();
        ?>
        <div class="qlslts-get-number">
            <h3>Lay so thu tu lam thu tuc ho so</h3>
            <label for="qlslts-registration-number">So dang ky tau</label>
            <input id="qlslts-registration-number" type="text" placeholder="VD: QNa-12345-TS" />
            <button id="qlslts-btn-get-number" type="button">Lay so</button>
            <p id="qlslts-get-number-result"></p>
        </div>
        <?php
        return (string) ob_get_clean();
    }

    public static function render_frontend_queue_status(): string
    {
        wp_enqueue_script('qlslts-queue-frontend');

        ob_start();
        ?>
        <div class="qlslts-queue-status" data-qlslts-live-current="1">
            <h3>So dang duoc goi tai cang</h3>
            <p>So thu tu: <strong id="qlslts-current-token">-</strong></p>
            <p>So dang ky tau: <strong id="qlslts-current-registration">-</strong></p>
            <button id="qlslts-refresh-status" type="button">Lam moi</button>
        </div>
        <?php
        return (string) ob_get_clean();
    }

    public static function render_production_log_form(): string
    {
        wp_enqueue_script('qlslts-queue-frontend');

        ob_start();
        ?>
        <form class="qlslts-production-log-form" method="post" data-qlslts-autofill="1" data-token-selector="#qlslts-production-token" data-registration-selector="#qlslts-production-registration">
            <h3>Giay ghi chep san luong</h3>
            <p>
                <label for="qlslts-production-token">So thu tu thu tuc</label><br/>
                <input id="qlslts-production-token" name="production_token" type="text" readonly />
            </p>
            <p>
                <label for="qlslts-production-registration">So dang ky tau</label><br/>
                <input id="qlslts-production-registration" name="registration_number" type="text" readonly />
            </p>
            <p>
                <label for="qlslts-fish-amount">San luong (kg)</label><br/>
                <input id="qlslts-fish-amount" name="fish_amount" type="number" min="0" step="0.1" />
            </p>
            <button type="submit">Luu giay ghi chep</button>
        </form>
        <?php
        return (string) ob_get_clean();
    }

    public static function render_production_log_autofill(array $atts): string
    {
        wp_enqueue_script('qlslts-queue-frontend');

        $atts = shortcode_atts([
            'token_selector' => '#qlslts-production-token',
            'registration_selector' => '#qlslts-production-registration',
            'poll_ms' => '5000',
        ], $atts, 'qlslts_production_log_autofill');

        $token_selector = sanitize_text_field((string) $atts['token_selector']);
        $registration_selector = sanitize_text_field((string) $atts['registration_selector']);
        $poll_ms = max(2000, (int) $atts['poll_ms']);

        return sprintf(
            '<div data-qlslts-autofill="1" data-token-selector="%1$s" data-registration-selector="%2$s" data-poll-ms="%3$d"></div>',
            esc_attr($token_selector),
            esc_attr($registration_selector),
            $poll_ms
        );
    }

    public static function render_admin_page(): void
    {
        ?>
        <div class="wrap">
            <h1>QLSLTS - Quan ly so thu tu</h1>
            <p>Danh cho user cang de goi den so tiep theo.</p>
            <button id="qlslts-call-next" class="button button-primary" type="button">Goi so tiep theo</button>
            <p id="qlslts-admin-called-result"></p>

            <h2>Hang doi hien tai</h2>
            <table class="widefat striped">
                <thead>
                    <tr>
                        <th>So thu tu</th>
                        <th>ID tau (so dang ky)</th>
                        <th>Trang thai</th>
                        <th>Thoi gian tao</th>
                    </tr>
                </thead>
                <tbody id="qlslts-admin-queue-rows">
                    <tr><td colspan="4">Dang tai du lieu...</td></tr>
                </tbody>
            </table>
        </div>
        <?php
    }

    public static function register_rest_routes(): void
    {
        register_rest_route('qlslts/v1', '/queue/take-number', [
            'methods' => 'POST',
            'permission_callback' => '__return_true',
            'callback' => [self::class, 'take_number'],
        ]);

        register_rest_route('qlslts/v1', '/queue/call-next', [
            'methods' => 'POST',
            'permission_callback' => [self::class, 'can_manage_queue'],
            'callback' => [self::class, 'call_next'],
        ]);

        register_rest_route('qlslts/v1', '/queue/current', [
            'methods' => 'GET',
            'permission_callback' => '__return_true',
            'callback' => [self::class, 'get_current'],
        ]);

        register_rest_route('qlslts/v1', '/queue/list', [
            'methods' => 'GET',
            'permission_callback' => [self::class, 'can_manage_queue'],
            'callback' => [self::class, 'get_queue_list'],
        ]);
    }

    public static function can_manage_queue(): bool
    {
        return current_user_can(self::CAP_MANAGE_QUEUE) || current_user_can('manage_options');
    }

    public static function take_number(WP_REST_Request $request): WP_REST_Response
    {
        global $wpdb;

        $registration_number = strtoupper(sanitize_text_field((string) $request->get_param('registration_number')));
        if ($registration_number === '') {
            return new WP_REST_Response([
                'message' => 'So dang ky tau khong duoc de trong.',
            ], 422);
        }

        $table_name = $wpdb->prefix . self::TABLE_QUEUE;
        $queue_date = current_time('Y-m-d');

        $existing = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT id, token_number FROM {$table_name} WHERE boat_id = %s AND queue_date = %s AND status = 'waiting' ORDER BY id DESC LIMIT 1",
                $registration_number,
                $queue_date
            ),
            ARRAY_A
        );

        if (!empty($existing)) {
            return new WP_REST_Response([
                'message' => 'Tau da co so thu tu dang cho xu ly.',
                'token_number' => (int) $existing['token_number'],
                'registration_number' => $registration_number,
            ], 200);
        }

        $max_token = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COALESCE(MAX(token_number), 0) FROM {$table_name} WHERE queue_date = %s",
                $queue_date
            )
        );
        $token_number = $max_token + 1;

        $inserted = $wpdb->insert($table_name, [
            'boat_id' => $registration_number,
            'registration_number' => $registration_number,
            'token_number' => $token_number,
            'queue_date' => $queue_date,
            'status' => 'waiting',
            'created_at' => current_time('mysql'),
        ]);

        if ($inserted === false) {
            return new WP_REST_Response([
                'message' => 'Khong the cap so. Vui long thu lai.',
            ], 500);
        }

        return new WP_REST_Response([
            'message' => 'Lay so thanh cong.',
            'token_number' => $token_number,
            'registration_number' => $registration_number,
        ], 201);
    }

    public static function call_next(): WP_REST_Response
    {
        global $wpdb;

        $table_name = $wpdb->prefix . self::TABLE_QUEUE;
        $queue_date = current_time('Y-m-d');

        $next = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT id, registration_number, token_number FROM {$table_name} WHERE queue_date = %s AND status = 'waiting' ORDER BY token_number ASC LIMIT 1",
                $queue_date
            ),
            ARRAY_A
        );

        if (empty($next)) {
            return new WP_REST_Response([
                'message' => 'Khong con so nao trong hang doi hom nay.',
            ], 404);
        }

        $updated = $wpdb->update(
            $table_name,
            [
                'status' => 'called',
                'called_at' => current_time('mysql'),
            ],
            ['id' => (int) $next['id']]
        );

        if ($updated === false) {
            return new WP_REST_Response([
                'message' => 'Khong the goi so tiep theo.',
            ], 500);
        }

        update_option(self::OPTION_CURRENT_TOKEN, (int) $next['token_number'], false);
        update_option(self::OPTION_CURRENT_REGISTRATION, sanitize_text_field((string) $next['registration_number']), false);

        return new WP_REST_Response([
            'message' => 'Da goi so tiep theo.',
            'token_number' => (int) $next['token_number'],
            'registration_number' => (string) $next['registration_number'],
        ], 200);
    }

    public static function get_current(): WP_REST_Response
    {
        $token = (int) get_option(self::OPTION_CURRENT_TOKEN, 0);
        $registration = (string) get_option(self::OPTION_CURRENT_REGISTRATION, '');

        return new WP_REST_Response([
            'token_number' => $token > 0 ? $token : null,
            'registration_number' => $registration !== '' ? $registration : null,
        ], 200);
    }

    public static function get_queue_list(): WP_REST_Response
    {
        global $wpdb;

        $table_name = $wpdb->prefix . self::TABLE_QUEUE;
        $queue_date = current_time('Y-m-d');
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT token_number, registration_number, status, created_at FROM {$table_name} WHERE queue_date = %s ORDER BY token_number ASC LIMIT 200",
                $queue_date
            ),
            ARRAY_A
        );

        return new WP_REST_Response([
            'items' => $rows,
        ], 200);
    }
}

QLSLTS_Auto_Queue_Plugin::init();
