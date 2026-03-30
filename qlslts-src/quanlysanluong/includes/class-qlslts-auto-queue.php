<?php
if ( ! defined('ABSPATH') ) exit;

class QLSLTS_Auto_Queue {

    const TABLE_QUEUE = 'qlslts_auto_queue';
    const OPTION_CURRENT_TOKEN = 'qlslts_queue_current_token';
    const OPTION_CURRENT_REG   = 'qlslts_queue_current_registration';
    const OPTION_CURRENT_DATE  = 'qlslts_queue_current_date';

    private static $instance = null;

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('init', array(__CLASS__, 'maybe_upgrade'), 5);
        add_action('rest_api_init', array($this, 'register_rest_routes'));
        add_shortcode('qlslts_lay_so_tu_dong', array($this, 'render_take_number_shortcode'));
        add_shortcode('qlslts_trang_thai_so_thu_tu', array($this, 'render_current_status_shortcode'));
        add_action('admin_menu', array($this, 'register_admin_submenu'), 20);
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
    }

    public static function setup_database() {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE_QUEUE;
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$table} (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            queue_date DATE NOT NULL,
            token_number BIGINT(20) UNSIGNED NOT NULL,
            boat_id VARCHAR(100) NOT NULL,
            registration_number VARCHAR(100) NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'waiting',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            called_at DATETIME NULL,
            PRIMARY KEY (id),
            KEY idx_waiting (queue_date, status, token_number),
            KEY idx_registration (registration_number),
            UNIQUE KEY uniq_date_token (queue_date, token_number)
        ) {$charset_collate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    public static function maybe_upgrade() {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE_QUEUE;
        $exists = $wpdb->get_var( $wpdb->prepare("SHOW TABLES LIKE %s", $table) );
        if ( $exists !== $table ) {
            self::setup_database();
        }
    }

    public static function user_can_manage_queue() {
        if ( ! is_user_logged_in() ) return false;
        if ( current_user_can('manage_options') ) return true;
        if ( current_user_can('edit_giay_san_luongs') ) return true;
        if ( function_exists('qlslts_user_can_access_form') && qlslts_user_can_access_form('giay_san_luong') ) {
            return true;
        }
        return false;
    }

    public function register_admin_submenu() {
        add_submenu_page(
            'qlslts-main',
            'Lấy số tự động',
            '🔢 Lấy số tự động',
            'edit_giay_san_luongs',
            'qlslts-auto-queue',
            array($this, 'render_admin_page')
        );
    }

    public function enqueue_admin_assets($hook) {
        $page = isset($_GET['page']) ? sanitize_key($_GET['page']) : '';
        if ( $page !== 'qlslts-auto-queue' ) return;

        $base_url  = plugin_dir_url(dirname(__FILE__));
        $base_path = plugin_dir_path(dirname(__FILE__));
        $admin_js  = $base_path . 'assets/js/qlslts-queue-admin.js';

        if ( file_exists($admin_js) ) {
            wp_enqueue_script(
                'qlslts-queue-admin',
                $base_url . 'assets/js/qlslts-queue-admin.js',
                array(),
                filemtime($admin_js),
                true
            );

            wp_localize_script('qlslts-queue-admin', 'qlsltsQueueAdminVars', array(
                'rest'  => esc_url_raw(rest_url('qlslts/v1')),
                'nonce' => wp_create_nonce('wp_rest'),
            ));
        }
    }

    public function render_admin_page() {
        if ( ! self::user_can_manage_queue() ) {
            echo '<div class="wrap"><h1>Lấy số tự động</h1><p>❌ Bạn không có quyền truy cập chức năng này.</p></div>';
            return;
        }
        ?>
        <div class="wrap">
            <h1>QLSLTS - Lấy số tự động hồ sơ</h1>
            <p>Dành cho user cảng: gọi số tiếp theo và theo dõi danh sách chờ theo ngày.</p>
            <p>
                <button type="button" class="button button-primary" id="qlslts-call-next-btn">📢 Gọi số tiếp theo</button>
                <span id="qlslts-call-next-result" style="margin-left:12px;font-weight:600;"></span>
            </p>

            <h2>Số đang gọi</h2>
            <p>
                Số thứ tự: <strong id="qlslts-current-token-admin">-</strong> |
                ID tàu: <strong id="qlslts-current-reg-admin">-</strong>
            </p>

            <h2>Danh sách chờ hôm nay</h2>
            <table class="widefat striped">
                <thead>
                    <tr>
                        <th style="width:100px;">Số thứ tự</th>
                        <th style="width:220px;">ID tàu (số đăng ký)</th>
                        <th style="width:120px;">Trạng thái</th>
                        <th>Thời gian lấy số</th>
                    </tr>
                </thead>
                <tbody id="qlslts-queue-admin-tbody">
                    <tr><td colspan="4">Đang tải dữ liệu...</td></tr>
                </tbody>
            </table>
        </div>
        <?php
    }

    public function render_take_number_shortcode($atts = array()) {
        $atts = shortcode_atts(array(
            'title' => 'Lấy số tự động làm thủ tục hồ sơ',
        ), $atts, 'qlslts_lay_so_tu_dong');

        wp_enqueue_script('qlslts-queue');

        ob_start();
        ?>
        <div class="qlslts-queue-box" style="border:1px solid #ccd0d4;padding:16px;border-radius:6px;max-width:560px;">
            <h3 style="margin-top:0;"><?php echo esc_html($atts['title']); ?></h3>
            <p style="margin-bottom:10px;">Nhập số đăng ký tàu để lấy số thứ tự hồ sơ trong ngày.</p>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <input type="text" id="qlslts-queue-registration-input" placeholder="Ví dụ: NA-12345-TS" style="min-width:240px;flex:1;" />
                <button type="button" id="qlslts-queue-take-btn">🎫 Lấy số</button>
            </div>
            <p id="qlslts-queue-take-result" style="margin-top:10px;"></p>
        </div>
        <?php
        return ob_get_clean();
    }

    public function render_current_status_shortcode($atts = array()) {
        wp_enqueue_script('qlslts-queue');

        ob_start();
        ?>
        <div class="qlslts-queue-current-box" style="border:1px dashed #1a3a5c;padding:12px;border-radius:6px;max-width:560px;">
            <h4 style="margin-top:0;">Số thứ tự đang được gọi</h4>
            <p style="margin:0;">
                Số thứ tự: <strong id="qlslts-current-token-front">-</strong><br/>
                ID tàu: <strong id="qlslts-current-reg-front">-</strong>
            </p>
        </div>
        <?php
        return ob_get_clean();
    }

    public function register_rest_routes() {
        register_rest_route('qlslts/v1', '/queue/take-number', array(
            'methods'             => 'POST',
            'callback'            => array($this, 'rest_take_number'),
            'permission_callback' => '__return_true',
        ));

        register_rest_route('qlslts/v1', '/queue/current', array(
            'methods'             => 'GET',
            'callback'            => array($this, 'rest_get_current'),
            'permission_callback' => '__return_true',
        ));

        register_rest_route('qlslts/v1', '/queue/call-next', array(
            'methods'             => 'POST',
            'callback'            => array($this, 'rest_call_next'),
            'permission_callback' => array(__CLASS__, 'user_can_manage_queue'),
        ));

        register_rest_route('qlslts/v1', '/queue/list', array(
            'methods'             => 'GET',
            'callback'            => array($this, 'rest_list_queue'),
            'permission_callback' => array(__CLASS__, 'user_can_manage_queue'),
        ));
    }

    public function rest_take_number( WP_REST_Request $request ) {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE_QUEUE;

        $registration = strtoupper(sanitize_text_field((string)$request->get_param('registration_number')));
        $registration = preg_replace('/\s+/', '', $registration);
        if ( $registration === '' ) {
            return new WP_REST_Response(array(
                'message' => 'Vui lòng nhập số đăng ký tàu.',
            ), 422);
        }

        $queue_date = current_time('Y-m-d');
        $existing = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT token_number, status FROM {$table} WHERE queue_date = %s AND registration_number = %s ORDER BY id DESC LIMIT 1",
                $queue_date,
                $registration
            ),
            ARRAY_A
        );

        if ( ! empty($existing) ) {
            return new WP_REST_Response(array(
                'message'             => 'Tàu đã có số thứ tự trong ngày.',
                'token_number'        => (int) $existing['token_number'],
                'registration_number' => $registration,
                'status'              => (string) $existing['status'],
            ), 200);
        }

        $max_token = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COALESCE(MAX(token_number), 0) FROM {$table} WHERE queue_date = %s",
                $queue_date
            )
        );
        $new_token = $max_token + 1;

        $inserted = $wpdb->insert(
            $table,
            array(
                'queue_date'           => $queue_date,
                'token_number'         => $new_token,
                'boat_id'              => $registration,
                'registration_number'  => $registration,
                'status'               => 'waiting',
                'created_at'           => current_time('mysql'),
            ),
            array('%s','%d','%s','%s','%s','%s')
        );

        if ( false === $inserted ) {
            return new WP_REST_Response(array(
                'message' => 'Không thể cấp số. Vui lòng thử lại.',
            ), 500);
        }

        return new WP_REST_Response(array(
            'message'             => 'Lấy số thành công.',
            'token_number'        => $new_token,
            'registration_number' => $registration,
            'status'              => 'waiting',
        ), 201);
    }

    public function rest_call_next( WP_REST_Request $request ) {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE_QUEUE;
        $queue_date = current_time('Y-m-d');

        $next = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT id, token_number, registration_number FROM {$table} WHERE queue_date = %s AND status = 'waiting' ORDER BY token_number ASC LIMIT 1",
                $queue_date
            ),
            ARRAY_A
        );

        if ( empty($next) ) {
            return new WP_REST_Response(array(
                'message' => 'Không còn số chờ trong ngày.',
            ), 404);
        }

        $updated = $wpdb->update(
            $table,
            array(
                'status'    => 'called',
                'called_at' => current_time('mysql'),
            ),
            array('id' => (int) $next['id']),
            array('%s','%s'),
            array('%d')
        );

        if ( false === $updated ) {
            return new WP_REST_Response(array(
                'message' => 'Không thể gọi số tiếp theo.',
            ), 500);
        }

        update_option(self::OPTION_CURRENT_TOKEN, (int) $next['token_number'], false);
        update_option(self::OPTION_CURRENT_REG, sanitize_text_field($next['registration_number']), false);
        update_option(self::OPTION_CURRENT_DATE, $queue_date, false);

        return new WP_REST_Response(array(
            'message'             => 'Đã gọi số tiếp theo.',
            'token_number'        => (int) $next['token_number'],
            'registration_number' => (string) $next['registration_number'],
            'status'              => 'called',
        ), 200);
    }

    public function rest_get_current( WP_REST_Request $request ) {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE_QUEUE;
        $today = current_time('Y-m-d');

        $current_date = (string) get_option(self::OPTION_CURRENT_DATE, '');
        $token = null;
        $registration = null;

        if ( $current_date === $today ) {
            $saved_token = (int) get_option(self::OPTION_CURRENT_TOKEN, 0);
            $saved_reg   = (string) get_option(self::OPTION_CURRENT_REG, '');
            if ( $saved_token > 0 && $saved_reg !== '' ) {
                $token = $saved_token;
                $registration = $saved_reg;
            }
        }

        if ( null === $token ) {
            $row = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT token_number, registration_number FROM {$table} WHERE queue_date = %s AND status = 'called' ORDER BY called_at DESC, id DESC LIMIT 1",
                    $today
                ),
                ARRAY_A
            );
            if ( ! empty($row) ) {
                $token = (int) $row['token_number'];
                $registration = (string) $row['registration_number'];
            }
        }

        return new WP_REST_Response(array(
            'token_number'        => $token,
            'registration_number' => $registration,
        ), 200);
    }

    public function rest_list_queue( WP_REST_Request $request ) {
        global $wpdb;
        $table = $wpdb->prefix . self::TABLE_QUEUE;
        $today = current_time('Y-m-d');

        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT token_number, registration_number, status, created_at FROM {$table} WHERE queue_date = %s ORDER BY token_number ASC LIMIT 300",
                $today
            ),
            ARRAY_A
        );

        return new WP_REST_Response(array(
            'items' => is_array($rows) ? $rows : array(),
        ), 200);
    }
}

