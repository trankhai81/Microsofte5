<?php
if ( ! defined('ABSPATH') ) exit;
use Shuchkin\SimpleXLSXGen;

class QLSLTS_Nhat_Ky_Cap_Roi {

    private static $instance = null;

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('init', [$this, 'register_cpt']);
        add_action('add_meta_boxes', [$this, 'add_metaboxes']);
        add_action('save_post_qlslts_cap_roi', [$this, 'save_meta'], 10, 2);
        
        // Cấp quyền AJAX cho cả người dùng đăng nhập và ẩn danh (nopriv)
        add_action('wp_ajax_qlslts_quick_save_cap_roi',           [$this, 'ajax_quick_save_entry']);
        add_action('wp_ajax_nopriv_qlslts_quick_save_cap_roi',    [$this, 'ajax_quick_save_entry']);
        
        add_action('wp_ajax_qlslts_check_vessel_in_port',         [$this, 'ajax_check_vessel_in_port']);
        add_action('wp_ajax_nopriv_qlslts_check_vessel_in_port',  [$this, 'ajax_check_vessel_in_port']);
        
        add_action('wp_ajax_qlslts_check_24h_duplicate',          [$this, 'ajax_check_24h_duplicate']);
        add_action('wp_ajax_nopriv_qlslts_check_24h_duplicate',   [$this, 'ajax_check_24h_duplicate']);
        
        // Các hook dành riêng cho admin/đăng nhập giữ nguyên
        add_action('wp_ajax_qlslts_delete_cap_roi',               [$this, 'ajax_delete_entry']);
        add_action('admin_enqueue_scripts',                       [$this, 'enqueue_admin_assets']);
        add_action('wp_enqueue_scripts',                          [$this, 'enqueue_admin_assets']);
        add_filter('manage_qlslts_cap_roi_posts_columns',         [$this, 'set_columns']);
        add_action('manage_qlslts_cap_roi_posts_custom_column',   [$this, 'fill_columns'], 10, 2);
        add_action('wp_ajax_qlslts_check_vessel_status_for_gsl',  [$this, 'ajax_check_vessel_status_for_gsl']);
        add_action('wp_ajax_qlslts_confirm_actual_time',          [$this, 'ajax_confirm_actual_time']);
        add_action('wp_ajax_qlslts_bulk_action_cap_roi',          [$this, 'ajax_bulk_action_handler']);
        add_action('admin_post_export_excel19',                   [$this, 'handle_excel_export_request']);
        add_action('wp_ajax_qlslts_get_vessel_length_auto',        [$this, 'qlslts_ajax_get_vessel_length_auto']);
        add_action('wp_ajax_nopriv_qlslts_get_vessel_length_auto', [$this, 'qlslts_ajax_get_vessel_length_auto']);
        add_shortcode('qlslts_dashboard',                         [$this, 'render_frontend_dashboard']);
        add_action('wp_ajax_db_fetch_logs', [$this, 'ajax_fetch_dashboard_logs']);
    }

    // =========================================================================
    // ĐĂNG KÝ CPT
    // =========================================================================

    public function register_cpt() {
        register_post_type('qlslts_cap_roi', [
            'labels' => [
                'name'          => 'Nhật ký Cập - Rời',
                'singular_name' => 'Lượt tàu',
                'menu_name'     => 'Nhật ký Cập - Rời',
                'add_new'       => 'Thêm lượt tàu mới',
                'all_items'     => '⚓ Nhật ký Cập - Rời',
            ],
            'public'          => true,
            'show_ui'         => true,
            'show_in_menu'    => false,
            'menu_icon'       => 'dashicons-randomize',
            'supports'        => ['title', 'author'],
            'taxonomies'      => ['cang_ca'],
            'capability_type' => 'qlslts_cap_roi',
            'map_meta_cap'    => true,
            'rewrite'         => ['slug' => 'nhat-ky-cap-roi'],
        ]);
    }

    public function add_to_main_menu() {
        // Để trống — menu đã được đăng ký tập trung tại class-qlslts-admin.php
    }

    // =========================================================================
    // META BOX
    // =========================================================================

    public function add_metaboxes() {
        add_meta_box('nk_details', 'Thông tin chi tiết lượt tàu', [$this, 'render_fields'], 'qlslts_cap_roi', 'normal', 'high');
    }

    public function render_fields($post) {
        $sdk        = get_post_meta($post->ID, '_nk_so_dang_ky', true);
        $tg_bao     = get_post_meta($post->ID, '_nk_thoi_gian_bao', true);
        $tg_cap     = get_post_meta($post->ID, '_nk_thoi_gian_cap', true) ?: current_time('mysql');
        $tg_roi     = get_post_meta($post->ID, '_nk_thoi_gian_roi', true);
        $tg_bao_roi = get_post_meta($post->ID, '_nk_thoi_gian_bao_roi', true);
        $muc_dich   = get_post_meta($post->ID, '_nk_muc_dich', true);
        wp_nonce_field('save_nk_cr_action', 'nk_cr_nonce_field');
        ?>
        <table class="form-table">
            <tr>
                <th><label>Số đăng ký tàu:</label></th>
                <td><input type="text" name="nk_so_dang_ky" value="<?php echo esc_attr($sdk); ?>" class="regular-text" required placeholder="Ví dụ: NA-99999-TS"></td>
            </tr>
            <tr>
                <th><label>Mục đích cập cảng:</label></th>
                <td>
                    <select name="nk_muc_dich" style="width:25em;">
                        <option value="boc_do"       <?php selected($muc_dich, 'boc_do'); ?>>🚢 Bốc dỡ sản lượng (Có sản lượng)</option>
                        <option value="nhien_lieu"   <?php selected($muc_dich, 'nhien_lieu'); ?>>⛽ Lấy nhiên liệu/Đá/Nước</option>
                        <option value="sua_chua"     <?php selected($muc_dich, 'sua_chua'); ?>>🛠️ Sửa chữa / Tránh trú bão</option>
                        <option value="khac"         <?php selected($muc_dich, 'khac'); ?>>📝 Lý do khác</option>
                    </select>
                </td>
            </tr>
            <tr>
                <th><label>Sản lượng dự kiến (tấn):</label></th>
                <td>
                    <input type="number" step="0.1" min="0" name="nk_san_luong_du_kien"
                           value="<?php echo esc_attr(get_post_meta($post->ID, '_nk_san_luong_du_kien', true)); ?>"
                           class="small-text">
                    <span class="description">(Bắt buộc > 0 nếu chọn bốc dỡ sản lượng)</span>
                </td>
            </tr>
            <tr>
                <th><label>Thời gian BÁO (Điện báo):</label></th>
                <td><input type="datetime-local" name="nk_thoi_gian_bao" value="<?php echo $tg_bao ? date('Y-m-d\TH:i', strtotime($tg_bao)) : ''; ?>"></td>
            </tr>
            <tr>
                <th><label>Thời gian BÁO RỜI:</label></th>
                <td><input type="datetime-local" name="nk_thoi_gian_bao_roi" value="<?php echo $tg_bao_roi ? date('Y-m-d\TH:i', strtotime($tg_bao_roi)) : ''; ?>"></td>
            </tr>
            <tr>
                <th><label>Thời gian CẬP:</label></th>
                <td><input type="datetime-local" name="nk_thoi_gian_cap" value="<?php echo date('Y-m-d\TH:i', strtotime($tg_cap)); ?>"></td>
            </tr>
            <tr>
                <th><label>Thời gian RỜI:</label></th>
                <td><input type="datetime-local" name="nk_thoi_gian_roi" value="<?php echo $tg_roi ? date('Y-m-d\TH:i', strtotime($tg_roi)) : ''; ?>"></td>
            </tr>
        </table>
        <?php
    }

    // =========================================================================
    // LƯU META
    // =========================================================================

    public function save_meta($post_id, $post) {
        if (!isset($_POST['nk_cr_nonce_field']) || !wp_verify_nonce($_POST['nk_cr_nonce_field'], 'save_nk_cr_action')) return;
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;

        $sdk    = sanitize_text_field($_POST['nk_so_dang_ky']);
        $tg_cap = $_POST['nk_thoi_gian_cap'];

        update_post_meta($post_id, '_nk_so_dang_ky',       $sdk);
        update_post_meta($post_id, '_nk_muc_dich',         $_POST['nk_muc_dich']);
        update_post_meta($post_id, '_nk_thoi_gian_bao',    $_POST['nk_thoi_gian_bao']);
        update_post_meta($post_id, '_nk_thoi_gian_bao_roi',$_POST['nk_thoi_gian_bao_roi']);
        update_post_meta($post_id, '_nk_thoi_gian_cap',    $tg_cap);
        update_post_meta($post_id, '_nk_thoi_gian_roi',    $_POST['nk_thoi_gian_roi']);

        if (isset($_POST['nk_san_luong_du_kien'])) {
            update_post_meta($post_id, '_nk_san_luong_du_kien', sanitize_text_field($_POST['nk_san_luong_du_kien']));
        }

        // Đảm bảo bản ghi luôn có ID Cảng kể cả khi sửa thủ công
        $current_port = get_post_meta($post_id, '_nk_port_id', true);
        if (empty($current_port)) {
            $user_port_id = get_user_meta(get_current_user_id(), 'cang_ca_id', true);
            if (!empty($user_port_id)) {
                update_post_meta($post_id, '_nk_port_id', $user_port_id);
            }
        }

        $new_title = date('d/m/Y', strtotime($tg_cap)) . ' | ' . $sdk;
        remove_action('save_post_qlslts_cap_roi', [$this, 'save_meta']);
        wp_update_post(['ID' => $post_id, 'post_title' => $new_title]);
        add_action('save_post_qlslts_cap_roi', [$this, 'save_meta'], 10, 2);
    }

    // =========================================================================
    // CỘT DANH SÁCH
    // =========================================================================

    public function set_columns($columns) {
        return [
            'cb'             => $columns['cb'],
            'title'          => 'Ngày cập | Số tàu',
            'sdk_show'       => 'Số đăng ký',
            'muc_dich_show'  => 'Mục đích',
            'tg_bao_show'    => 'Giờ báo',
            'tg_cap_show'    => 'TG Cập',
            'tg_roi_show'    => 'TG Rời',
        ];
    }

    public function fill_columns($column, $post_id) {
        switch ($column) {
            case 'tg_bao_show':
                $d = get_post_meta($post_id, '_nk_thoi_gian_bao', true);
                echo $d ? date('H:i d/m', strtotime($d)) : '---';
                break;
            case 'sdk_show':
                $val = get_post_meta($post_id, '_nk_so_dang_ky', true);
                echo '<strong>' . ($val ? esc_html($val) : '---') . '</strong>';
                break;
            case 'muc_dich_show':
                $m = get_post_meta($post_id, '_nk_muc_dich', true);
                if ($m == 'boc_do') echo '<span style="color:green; font-weight:bold;">Có sản lượng</span>';
                elseif ($m) echo 'Lý do khác';
                else echo '---';
                break;
            case 'tg_cap_show':
                $d = get_post_meta($post_id, '_nk_thoi_gian_cap', true);
                echo $d ? date('d/m/Y H:i', strtotime($d)) : '---';
                break;
            case 'tg_roi_show':
                $d = get_post_meta($post_id, '_nk_thoi_gian_roi', true);
                echo $d ? date('d/m/Y H:i', strtotime($d)) : '<span style="color:red;">Đang ở cảng</span>';
                break;
        }
    }

    // =========================================================================
    // RENDER TRANG TAB
    // =========================================================================

    public function render_tabs_page() {
        $template_path = QLSLTS_PLUGIN_DIR . 'templates/admin-nhat-ky-tabs.php';
        if (file_exists($template_path)) {
            include $template_path;
        } else {
            echo '<div class="error"><p>Lỗi: Không tìm thấy file template admin-nhat-ky-tabs.php</p></div>';
        }
    }
    
    public function render_dashboard_v2() {
    // ✅ Chặn khách vãng lai — chỉ hiển thị lời chào, không lộ số liệu
    if ( ! is_user_logged_in() ) {
        echo '<div style="text-align:center; padding:40px 30px; background:#f8fafc; border-radius:15px; border:1px dashed #cbd5e1; color:#475569; font-size:18px; font-weight:500; margin:20px 0;">
                  👋 Chào bạn! Chúc bạn một ngày làm việc vui vẻ và hiệu quả!
              </div>';
        return;
    }

    $stats = self::get_dashboard_stats();
    ?>
    <style>
            /* Copy toàn bộ phần <style> của trang HTML tôi đã gửi ở trên vào đây */
            /* Thêm một chút CSS để khớp với giao diện Admin WordPress */
            .wp-dashboard-v2 { margin-top: 20px; padding-right: 20px; }
            .card { transition: transform 0.2s; cursor: default; }
            .card:hover { transform: translateY(-5px); border-color: var(--primary); }
        </style>

        <div class="wp-dashboard-v2">
            <h1 style="color: #1a1a2e; margin-bottom: 30px;">⚓ Hệ thống Giám sát Cảng cá <small style="font-size: 14px; font-weight: normal; color: #666;">(Dữ liệu thời gian thực)</small></h1>
            
            <div class="dashboard-grid">
                <div class="card">
                    <div class="card-header"><span class="card-title">Sản lượng trong ngày</span></div>
                    <div class="main-stat"><?php echo $stats['yield']; ?> <small style="font-size: 18px;">Tấn</small></div>
                    <div style="color: var(--success); font-size: 13px;">● Đang cập nhật từ tệp báo cáo</div>
                </div>

                <div class="card">
                    <div class="card-header"><span class="card-title">Tàu tại cảng</span></div>
                    <div class="main-stat" style="color: var(--success);"><?php echo $stats['in_port']; ?> <small style="font-size: 18px;">Tàu</small></div>
                    <div class="btn-group">
                        <a href="?page=qlslts-nhat-ky-tabs" class="btn btn-primary" style="text-decoration:none; text-align:center;">XEM CHI TIẾT NHẬT KÝ</a>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><span class="card-title">Hoạt động mới nhất</span><span style="color:var(--primary)">Live ●</span></div>
                    <ul class="activity-feed">
                        <?php foreach($stats['logs'] as $log): 
                            $is_cap = ($log->loai === 'cap');
                        ?>
                        <li class="activity-item">
                            <div class="status-dot" style="background: <?php echo $is_cap ? 'var(--success)' : 'var(--danger)'; ?>;"></div>
                            <div class="vessel-info">
                                <span class="vessel-id"><?php echo esc_html( $log->sdk ); ?></span>
                                <span class="vessel-time"><?php echo esc_html( date( 'H:i', strtotime( $log->time ) ) ); ?></span>
                            </div>
                            <span class="badge" style="border: 1px solid <?php echo $is_cap ? 'var(--success)' : 'var(--danger)'; ?>;">
                                <?php echo $is_cap ? 'CẬP' : 'RỜI'; ?>
                            </span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
        <?php
    }
    
    // =========================================================================
    // NẠP ASSETS
    // =========================================================================

    public function enqueue_admin_assets($hook) {
        // Nạp jQuery (bắt buộc cho AJAX)
        wp_enqueue_script('jquery');
        
        // Nạp các script bổ trợ nếu cần
        wp_enqueue_script('jquery-ui-autocomplete');
        wp_enqueue_style('qlslts-autocomplete', QLSLTS_PLUGIN_URL . 'assets/css/qlslts-autocomplete.css', [], QLSLTS_VERSION);
        
        // Nonce chỉ gắn vào script handle riêng (không localize lên jquery toàn site).
        wp_register_script( 'qlslts-nhat-ky-ajax', '', array( 'jquery' ), QLSLTS_VERSION, true );
        wp_enqueue_script( 'qlslts-nhat-ky-ajax' );
        wp_localize_script( 'qlslts-nhat-ky-ajax', 'qlslts_nhat_ky_vars', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'qlslts_nhat_ky_nonce' ),
        ) );
    }

    // =========================================================================
    // HELPERS QUYỀN
    // =========================================================================

    /**
     * Kiểm tra quyền thao tác dựa trên Cảng và Role đặc cách.
     * Trả về true nếu được phép, false nếu bị chặn.
     */
    private function can_user_action_on_port($target_port_id) {
        $user           = wp_get_current_user();
        $user_port_id   = (int) get_user_meta($user->ID, 'cang_ca_id', true);
        $target_port_id = (int) $target_port_id;

        $privileged_roles = ['administrator', 'giam_doc', 'pho_giam_doc', 'quan_ly_cang'];
        foreach ($privileged_roles as $role) {
            if (in_array($role, (array) $user->roles)) return true;
        }
        if ( class_exists( 'QLSLTS_Core' ) && QLSLTS_Core::user_has_qlslts_supervisor_cap( $user ) ) {
            return true;
        }

        if ($user_port_id > 0 && $user_port_id === $target_port_id) return true;

        return false;
    }

    /**
     * Giới hạn tần suất AJAX cho khách (nopriv) — chống lạm dụng nonce công khai.
     */
    private function qlslts_rate_limit_guest_ajax( $action_slug, $max_requests = 80, $window_seconds = 3600 ) {
        if ( is_user_logged_in() ) {
            return;
        }
        $max_requests = (int) apply_filters( 'qlslts_nopriv_rate_limit_max', $max_requests, $action_slug );
        $window_seconds = (int) apply_filters( 'qlslts_nopriv_rate_limit_window', $window_seconds, $action_slug );
        if ( $max_requests <= 0 || $window_seconds <= 0 ) {
            return;
        }
        $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
        if ( ! preg_match( '/^[0-9a-fA-F:.]+$/', $ip ) ) {
            $ip = 'unknown';
        }
        $key = 'qlslts_rl_' . md5( $action_slug . '|' . $ip );
        $n   = (int) get_transient( $key );
        if ( $n >= $max_requests ) {
            wp_send_json_error( array( 'message' => 'Quá nhiều yêu cầu. Vui lòng thử lại sau.' ), 429 );
        }
        set_transient( $key, $n + 1, $window_seconds );
    }

    /**
     * Cảng (term_id) phải tồn tại trong taxonomy cang_ca — dùng cho gửi từ form công khai.
     */
    private function qlslts_is_valid_port_term( $port_id ) {
        $port_id = (int) $port_id;
        if ( $port_id <= 0 ) {
            return false;
        }
        $term = get_term( $port_id, 'cang_ca' );
        return ( ! is_wp_error( $term ) && $term && $term->term_id );
    }

    // =========================================================================
    // AJAX: LƯU NHANH (QUICK SAVE)
    // =========================================================================

    public function ajax_quick_save_entry() {
        check_ajax_referer('qlslts_nhat_ky_nonce', 'security');
        $this->qlslts_rate_limit_guest_ajax( 'qlslts_quick_save_cap_roi' );

        global $wpdb;
        
        // Ưu tiên lấy ID cảng từ form gửi lên (hỗ trợ người dùng ẩn danh)
        $port_id = isset($_POST['port_id']) ? intval($_POST['port_id']) : 0;
        
        if (empty($port_id)) {
            wp_send_json_error('Lỗi: Vui lòng chọn Cảng cá.');
        }
        if ( ! $this->qlslts_is_valid_port_term( $port_id ) ) {
            wp_send_json_error( 'Lỗi: Cảng không hợp lệ.' );
        }

        // Tiếp nhận dữ liệu
        $sdk           = strtoupper(sanitize_text_field($_POST['so_dang_ky']));
        $loai          = sanitize_text_field($_POST['loai_thao_tac']);
        $muc_dich      = sanitize_text_field($_POST['muc_dich']);
        $thoi_gian     = sanitize_text_field($_POST['thoi_gian']);
        $tg_bao        = sanitize_text_field($_POST['thoi_gian_bao']);
        $chieu_dai     = sanitize_text_field($_POST['chieu_dai']);
        $hinh_thuc_bao = isset($_POST['hinh_thuc_bao'])  ? sanitize_text_field($_POST['hinh_thuc_bao'])  : 'Qua điện thoại';
        $sl_du_kien    = isset($_POST['sl_du_kien'])      ? sanitize_text_field($_POST['sl_du_kien'])      : 0;
        $iuu_list      = isset($_POST['iuu_list'])         ? sanitize_text_field($_POST['iuu_list'])         : '';
        $vms_check     = isset($_POST['vms_check'])        ? sanitize_text_field($_POST['vms_check'])        : '';
        $logbook_check = isset($_POST['logbook_check'])    ? sanitize_text_field($_POST['logbook_check'])    : '';

        if (empty($sdk)) {
            wp_send_json_error('Vui lòng nhập số đăng ký tàu.');
        }

        if ($loai === 'cap' && $muc_dich === 'boc_do' && floatval($sl_du_kien) <= 0) {
            wp_send_json_error('Lỗi: Tàu bốc dỡ sản lượng thì Sản lượng dự kiến phải lớn hơn 0.');
        }

        // Kiểm tra trùng lặp trong vòng 24 giờ (cùng cảng)
        $time_24h_ago   = date('Y-m-d H:i:s', current_time('timestamp') - (24 * 3600));
        $check_meta_key = ($loai === 'cap') ? '_nk_thoi_gian_cap' : '_nk_thoi_gian_roi';
        $action_label   = ($loai === 'cap') ? 'CẬP CẢNG' : 'RỜI CẢNG';

        $existing_entry = $wpdb->get_var($wpdb->prepare("
            SELECT p.ID
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} m_sdk  ON p.ID = m_sdk.post_id  AND m_sdk.meta_key  = '_nk_so_dang_ky'
            INNER JOIN {$wpdb->postmeta} m_time ON p.ID = m_time.post_id AND m_time.meta_key = %s
            INNER JOIN {$wpdb->postmeta} m_port ON p.ID = m_port.post_id AND m_port.meta_key = '_nk_port_id'
            WHERE p.post_type   = 'qlslts_cap_roi'
              AND p.post_status = 'publish'
              AND m_sdk.meta_value  = %s
              AND m_time.meta_value >= %s
              AND m_port.meta_value = %d
            LIMIT 1
        ", $check_meta_key, $sdk, $time_24h_ago, $port_id));

        if ($existing_entry) {
            wp_send_json_error("Lỗi: Tàu $sdk đã có dữ liệu báo $action_label trong vòng 24 giờ qua tại cảng này.");
        }

        // Xử lý báo rời: Tìm tàu đang ở cảng và chuyển sang bảng Rời
        if ($loai === 'roi') {
            $vessel_in_port = $wpdb->get_row($wpdb->prepare("
                SELECT p.ID, m_port.meta_value as port_id
                FROM {$wpdb->posts} p
                INNER JOIN {$wpdb->postmeta} m_sdk  ON p.ID = m_sdk.post_id  AND m_sdk.meta_key  = '_nk_so_dang_ky'
                LEFT  JOIN {$wpdb->postmeta} m_roi  ON p.ID = m_roi.post_id  AND m_roi.meta_key  = '_nk_thoi_gian_roi'
                LEFT  JOIN {$wpdb->postmeta} m_port ON p.ID = m_port.post_id AND m_port.meta_key = '_nk_port_id'
                WHERE p.post_type   = 'qlslts_cap_roi'
                  AND p.post_status = 'publish'
                  AND m_sdk.meta_value = %s
                  AND (m_roi.meta_value IS NULL OR m_roi.meta_value = '')
                ORDER BY p.post_date DESC LIMIT 1
            ", $sdk));

            if ($vessel_in_port) {
                $pid = $vessel_in_port->ID;
                
                // Cho phép ẩn danh báo rời nếu chọn đúng cảng mà tàu đang neo
                if (!is_user_logged_in()) {
                    if ($vessel_in_port->port_id != $port_id) {
                        wp_send_json_error("Lỗi: Bạn phải chọn đúng cảng mà tàu đang neo đậu để báo rời.");
                    }
                } else {
                    if (!$this->can_user_action_on_port($vessel_in_port->port_id)) {
                        wp_send_json_error("Lỗi: Bạn không thể báo rời cho tàu thuộc cảng khác.");
                    }
                }

                update_post_meta($pid, '_nk_thoi_gian_bao_roi', $thoi_gian);
                update_post_meta($pid, '_nk_loai_thao_tac', 'roi');
                delete_post_meta($pid, '_nk_thoi_gian_roi_thuc_te');
                delete_post_meta($pid, '_nk_thoi_gian_roi');
                wp_send_json_success(['message' => '✅ Tàu ' . $sdk . ' đã được chuyển sang bảng Rời cảng. Vui lòng Duyệt rời TT tại đó.']);
            }
        }

        // Tạo bản ghi mới (Cập cảng hoặc Rời vãng lai)
        $post_title     = date_i18n('d/m/Y', strtotime($thoi_gian)) . ' - ' . $sdk;
        $target_post_id = wp_insert_post([
            'post_title'  => $post_title,
            'post_type'   => 'qlslts_cap_roi',
            'post_status' => 'publish',
        ]);

        if (!is_wp_error($target_post_id)) {
            update_post_meta($target_post_id, '_nk_so_dang_ky',      $sdk);
            update_post_meta($target_post_id, '_nk_chieu_dai_tau',   $chieu_dai);
            update_post_meta($target_post_id, '_nk_loai_thao_tac',   $loai);
            update_post_meta($target_post_id, '_nk_hinh_thuc_bao',   $hinh_thuc_bao);
            update_post_meta($target_post_id, '_nk_iuu_list',        $iuu_list);
            update_post_meta($target_post_id, '_nk_vms_check',       $vms_check);
            update_post_meta($target_post_id, '_nk_logbook_check',   $logbook_check);
            update_post_meta($target_post_id, '_nk_port_id',         $port_id);

            if ($loai === 'cap') {
                update_post_meta($target_post_id, '_nk_thoi_gian_bao',     $tg_bao);
                update_post_meta($target_post_id, '_nk_thoi_gian_cap',     $thoi_gian);
                update_post_meta($target_post_id, '_nk_san_luong_du_kien', $sl_du_kien);
                update_post_meta($target_post_id, '_nk_muc_dich',          $muc_dich);
                $msg = "⚓ Đã ghi nhận CẬP CẢNG cho tàu $sdk";
            } else {
                update_post_meta($target_post_id, '_nk_thoi_gian_bao_roi', $tg_bao);
                update_post_meta($target_post_id, '_nk_thoi_gian_roi',     $thoi_gian);
                $msg = "🚀 Ghi nhận RỜI CẢNG (vãng lai) cho tàu $sdk";
            }
            wp_send_json_success(['message' => $msg]);
        }

        wp_send_json_error('Lỗi: Không thể lưu dữ liệu.');
    }

    // =========================================================================
    // AJAX: KIỂM TRA TÀU CHO GIẤY SẢN LƯỢNG
    // =========================================================================

    public function ajax_check_vessel_status_for_gsl() {
        check_ajax_referer('qlslts_nhat_ky_nonce', 'security');
        $sdk = isset($_POST['so_dang_ky']) ? sanitize_text_field($_POST['so_dang_ky']) : '';
        if ($this->qlslts_verify_vessel_24h($sdk)) {
            wp_send_json_success();
        } else {
            wp_send_json_error("Tàu cá $sdk CHƯA ĐƯỢC DUYỆT CẬP CẢNG hoặc KHÔNG ĐĂNG KÝ BỐC DỠ TRONG 24H.");
        }
    }

    /**
     * Kiểm tra điều kiện: Có Cập + Có Sản lượng (boc_do) + TRONG 24H + PHẢI ĐƯỢC DUYỆT CẬP
     */
    private function qlslts_verify_vessel_24h($sdk) {
        if (empty($sdk)) return false;
        $time_threshold = current_time('timestamp') - (24 * 3600);

        $args = [
            'post_type'      => 'qlslts_cap_roi',
            'post_status'    => 'publish',
            'posts_per_page' => 5,
            'meta_query'     => [
                'relation' => 'AND',
                ['key' => '_nk_so_dang_ky',          'value' => trim($sdk), 'compare' => '='],
                ['key' => '_nk_muc_dich',             'value' => 'boc_do',  'compare' => '='],
                ['key' => '_nk_thoi_gian_cap_thuc_te','value' => '',        'compare' => '!='],
            ],
        ];

        $query = new WP_Query($args);
        if ($query->have_posts()) {
            foreach ($query->posts as $p) {
                $thoi_gian_duyet = get_post_meta($p->ID, '_nk_thoi_gian_cap_thuc_te', true);
                if ($thoi_gian_duyet && strtotime($thoi_gian_duyet) >= $time_threshold) {
                    return true;
                }
            }
        }
        return false;
    }

    // =========================================================================
    // AJAX: XÓA BẢN GHI
    // =========================================================================

    public function ajax_delete_entry() {
        check_ajax_referer('qlslts_nhat_ky_nonce', 'security');
        $user          = wp_get_current_user();
        $allowed_roles = ['administrator', 'giam_doc', 'pho_giam_doc', 'quan_ly_cang'];
        $is_allowed    = false;

        foreach ($allowed_roles as $role) {
            if (in_array($role, (array) $user->roles)) { $is_allowed = true; break; }
        }
        if ( class_exists( 'QLSLTS_Core' ) && QLSLTS_Core::user_has_qlslts_supervisor_cap( $user ) ) {
            $is_allowed = true;
        }

        if (!$is_allowed) {
            wp_send_json_error('Bạn không có quyền thực hiện thao tác xóa bản ghi này.');
        }

        $post_id       = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
        $post_type     = get_post_type($post_id);
        $allowed_types = ['qlslts_cap_roi', 'bien_ban_iuu'];

        if ($post_id > 0 && in_array($post_type, $allowed_types)) {
            if (wp_delete_post($post_id, true)) {
                wp_send_json_success('✅ Đã xóa bản ghi thành công.');
            }
        }
        wp_send_json_error('Không tìm thấy bản ghi để xóa.');
    }

    // =========================================================================
    // AJAX: XÁC NHẬN THỜI GIAN THỰC TẾ (CẬP / RỜI)
    // =========================================================================

    public function ajax_confirm_actual_time() {
        check_ajax_referer('qlslts_nhat_ky_nonce', 'security');

        $post_id        = intval($_POST['post_id']);
        $vessel_port_id = get_post_meta($post_id, '_nk_port_id', true);

        if (!$this->can_user_action_on_port($vessel_port_id)) {
            wp_send_json_error('Bạn không có quyền thao tác rời cho lượt tàu thuộc cảng khác.');
        }

        $type        = sanitize_text_field($_POST['type']);
        $manual_time = isset($_POST['manual_time']) ? sanitize_text_field($_POST['manual_time']) : '';
        $final_time  = !empty($manual_time) ? str_replace('T', ' ', $manual_time) : current_time('mysql');

        // FIX: Luôn khởi tạo $msg trước nhánh điều kiện
        $msg = '';

        if ($type === 'cap') {
            update_post_meta($post_id, '_nk_thoi_gian_cap_thuc_te', $final_time);
            // KHÔNG cập nhật '_nk_thoi_gian_cap' để giữ mốc thời gian báo lúc nhập liệu nhanh
            if (isset($_POST['iuu_list'])) {
                update_post_meta($post_id, '_nk_iuu_list',        sanitize_text_field($_POST['iuu_list']));
                update_post_meta($post_id, '_nk_vms_check',       sanitize_text_field($_POST['vms_check']));
                update_post_meta($post_id, '_nk_logbook_check',   sanitize_text_field($_POST['logbook_check']));
            }
            // FIX: Gán $msg cho nhánh 'cap'
            $msg = '✅ Đã xác nhận Cập cảng thực tế thành công.';
        } else {
            // Duyệt rời cảng
            update_post_meta($post_id, '_nk_thoi_gian_roi_thuc_te', $final_time);
            update_post_meta($post_id, '_nk_thoi_gian_roi',         $final_time);
            update_post_meta($post_id, '_nk_loai_thao_tac',         'roi');
            $msg = '✅ Đã xác nhận Duyệt rời cảng thành công. Lượt tàu đã được đóng.';
        }

        wp_send_json_success($msg);
    }

    // =========================================================================
    // AJAX: KIỂM TRA TÀU CÓ ĐANG Ở CẢNG KHÔNG
    // =========================================================================

    public function ajax_check_vessel_in_port() {
        check_ajax_referer('qlslts_nhat_ky_nonce', 'security');
        $this->qlslts_rate_limit_guest_ajax( 'qlslts_check_vessel_in_port' );
        
        $sdk     = strtoupper(sanitize_text_field($_POST['so_dang_ky']));
        $port_id = isset($_POST['port_id']) ? intval($_POST['port_id']) : 0;
        
        if (empty($sdk)) wp_send_json_error('Trống');

        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare("
            SELECT p.ID, m_port.meta_value as port_id
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} m_sdk  ON p.ID = m_sdk.post_id  AND m_sdk.meta_key  = '_nk_so_dang_ky'
            LEFT  JOIN {$wpdb->postmeta} m_roi  ON p.ID = m_roi.post_id  AND m_roi.meta_key  = '_nk_thoi_gian_roi'
            LEFT  JOIN {$wpdb->postmeta} m_port ON p.ID = m_port.post_id AND m_port.meta_key = '_nk_port_id'
            WHERE p.post_type   = 'qlslts_cap_roi'
              AND p.post_status = 'publish'
              AND m_sdk.meta_value = %s
              AND (m_roi.meta_value IS NULL OR m_roi.meta_value = '')
            ORDER BY p.post_date DESC LIMIT 1
        ", $sdk));

        if ($row) {
            if (!is_user_logged_in()) {
                if ($row->port_id != $port_id) {
                    $term      = get_term($row->port_id, 'cang_ca');
                    $port_name = (!is_wp_error($term) && $term) ? $term->name : 'Cảng khác';
                    wp_send_json_error("Lỗi: Tàu $sdk hiện đang neo đậu tại [$port_name]. Bạn không thể báo rời tại cảng này.");
                }
            } else {
                if (!$this->can_user_action_on_port($row->port_id)) {
                    $term      = get_term($row->port_id, 'cang_ca');
                    $port_name = (!is_wp_error($term) && $term) ? $term->name : 'Cảng khác';
                    wp_send_json_error("Lỗi: Tàu $sdk hiện đang neo đậu tại [$port_name]. Bạn không thể báo rời tại cảng này.");
                }
            }
            wp_send_json_success(['message' => 'Hợp lệ']);
        } else {
            wp_send_json_error('Tàu này chưa có thông tin Cập cảng hoặc đã rời đi trước đó.');
        }
    }

    // =========================================================================
    // AJAX: KIỂM TRA TRÙNG 24H
    // =========================================================================

    public function ajax_check_24h_duplicate() {
        check_ajax_referer('qlslts_nhat_ky_nonce', 'security');
        $this->qlslts_rate_limit_guest_ajax( 'qlslts_check_24h_duplicate' );
        
        $sdk     = strtoupper(sanitize_text_field($_POST['so_dang_ky']));
        $loai    = sanitize_text_field($_POST['loai_thao_tac']);
        $port_id = isset($_POST['port_id']) ? intval($_POST['port_id']) : 0;
        
        if (empty($sdk)) wp_send_json_error('Trống');

        global $wpdb;
        $time_24h_ago   = date('Y-m-d H:i:s', current_time('timestamp') - (24 * 3600));
        $check_meta_key = ($loai === 'cap') ? '_nk_thoi_gian_cap' : '_nk_thoi_gian_roi';
        $action_label   = ($loai === 'cap') ? 'CẬP CẢNG' : 'RỜI CẢNG';

        $found = $wpdb->get_var($wpdb->prepare("
            SELECT p.ID FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} m_sdk  ON p.ID = m_sdk.post_id  AND m_sdk.meta_key  = '_nk_so_dang_ky'
            INNER JOIN {$wpdb->postmeta} m_time ON p.ID = m_time.post_id AND m_time.meta_key = %s
            INNER JOIN {$wpdb->postmeta} m_port ON p.ID = m_port.post_id AND m_port.meta_key = '_nk_port_id'
            WHERE p.post_type   = 'qlslts_cap_roi'
              AND p.post_status = 'publish'
              AND m_sdk.meta_value  = %s
              AND m_time.meta_value >= %s
              AND m_port.meta_value = %d
            LIMIT 1
        ", $check_meta_key, $sdk, $time_24h_ago, $port_id));

        if ($found) {
            wp_send_json_error("Tàu $sdk đã báo $action_label trong vòng 24 giờ qua tại cảng này.");
        } else {
            wp_send_json_success();
        }
    }

    // =========================================================================
    // AJAX: XỬ LÝ HÀNH ĐỘNG HÀNG LOẠT
    // =========================================================================

    public function ajax_bulk_action_handler() {
        check_ajax_referer('qlslts_nhat_ky_nonce', 'security');

        $task     = isset($_POST['task'])     ? sanitize_text_field($_POST['task'])         : '';
        $post_ids = isset($_POST['post_ids']) ? array_map('intval', $_POST['post_ids'])     : [];

        if (empty($post_ids)) {
            wp_send_json_error('Không có bản ghi nào được chọn.');
        }

        $user          = wp_get_current_user();
        $success_count = 0;

        if ($task === 'confirm_actual') {
            if (!current_user_can('edit_qlslts_cap_rois')) {
                wp_send_json_error('Bạn không có quyền xác nhận dữ liệu.');
            }

            // FIX: Thêm logic xác nhận thực tế hàng loạt
            foreach ($post_ids as $pid) {
                if (get_post_type($pid) === 'qlslts_cap_roi') {
                    $final_time = current_time('mysql');
                    update_post_meta($pid, '_nk_thoi_gian_cap_thuc_te', $final_time);
                    $success_count++;
                }
            }
            wp_send_json_success("Đã xác nhận Cập TT cho $success_count bản ghi thành công.");

        } elseif ($task === 'delete_bulk') {
            $allowed_roles = ['administrator', 'giam_doc', 'pho_giam_doc', 'quan_ly_cang'];
            $is_allowed    = false;

            foreach ($allowed_roles as $role) {
                if (in_array($role, (array) $user->roles)) { $is_allowed = true; break; }
            }
            if ( class_exists( 'QLSLTS_Core' ) && QLSLTS_Core::user_has_qlslts_supervisor_cap( $user ) ) {
                $is_allowed = true;
            }

            if (!$is_allowed) {
                wp_send_json_error('Chỉ cấp quản lý hoặc tài khoản có quyền Giám sát QLSLTS mới được phép xóa hàng loạt.');
            }

            foreach ($post_ids as $pid) {
                if (in_array(get_post_type($pid), ['qlslts_cap_roi', 'bien_ban_iuu'])) {
                    wp_delete_post($pid, true);
                    $success_count++;
                }
            }
            wp_send_json_success("Đã xóa vĩnh viễn $success_count bản ghi thành công.");
        }

        wp_send_json_error('Hành động không hợp lệ.');
    }

    // =========================================================================
    // XUẤT EXCEL 19 CỘT
    // =========================================================================

    public function handle_excel_export_request() {
        // 1. Kiểm tra & dọn dẹp
        if (!isset($_REQUEST['_wpnonce']) || !wp_verify_nonce($_REQUEST['_wpnonce'], 'qlslts_export_excel')) {
            wp_die('Yêu cầu không hợp lệ.');
        }
        if ( function_exists( 'qlslts_boost_io_limits' ) ) {
            qlslts_boost_io_limits();
        }
        while (ob_get_level()) { ob_end_clean(); }

        // 2. Tiếp nhận tham số
        $from    = isset($_REQUEST['from'])    ? sanitize_text_field($_REQUEST['from'])    : current_time('Y-m-d');
        $to      = isset($_REQUEST['to'])      ? sanitize_text_field($_REQUEST['to'])      : current_time('Y-m-d');
        $port_id = isset($_REQUEST['port_id']) ? intval($_REQUEST['port_id'])               : 0;

        $selected_ids_raw = isset($_REQUEST['selected_ids']) ? sanitize_text_field($_REQUEST['selected_ids']) : '';
        $selected_ids     = !empty($selected_ids_raw) ? explode(',', $selected_ids_raw) : [];

        // 3. Lấy dữ liệu (autoload QLSLTS_Reports_Query)
        $data_query = QLSLTS_Reports_Query::get_luot_cap_roi_tu_nhat_ky($from . ' 00:00:00', $to . ' 23:59:59', $port_id);
        $logs       = $data_query['chi_tiet'] ?? [];

        if (!empty($selected_ids)) {
            $logs = array_filter($logs, function($item) use ($selected_ids) {
    return in_array((string)$item['ID'], $selected_ids);
});
            $filename = "Bao-cao-nhat-ky-chon-loc.xlsx";
        } else {
            $filename = "Bao-cao-nhat-ky-" . str_replace('/', '-', $from) . ".xlsx";
        }

        // 4. Khởi tạo mảng dữ liệu
        $rows  = [];
        $f_base   = 'font-family="Times New Roman" font-size="12"';
        $s_cell   = '<style border="1" vertical-align="middle" '.$f_base.'>';
        $s_center = '<style border="1" text-align="center" vertical-align="middle" '.$f_base.'>';
        $s_bold   = '<style border="1" text-align="center" vertical-align="middle" '.$f_base.'><b>';

        $rows[] = ['<style font-family="Times New Roman" font-size="12"><b><center>BÁO CÁO NHẬT KÝ TÀU CÁ CẬP - RỜI CẢNG</center></b>'];
        $rows[] = ['<style font-family="Times New Roman" font-size="12"><i><center>Từ ngày: ' . date('d/m/Y', strtotime($from)) . ' đến ngày: ' . date('d/m/Y', strtotime($to)) . '</center></i>'];
        $rows[] = [];

        // Header dòng 1 & 2
        $h1 = ['STT', 'Thời gian nhận tin', 'Người báo tin', 'Hình thức báo tin', 'Thông tin của tàu cá', '', '', 'Dịch vụ yêu cầu', 'Sản lượng dự kiến (tấn)', 'Thời gian dự kiến', '', 'Thời gian thực tế', '', 'Danh sách tàu cá IUU', 'Kiểm tra dữ liệu GSHT', 'Kiểm tra NKKT', 'Trực ban cảng cá', 'Báo cáo thông tin', ''];
        $h2 = ['', '', '', '', 'Số đăng ký', 'Lmax (m)', 'Nghề khai thác', '', '', 'Cập cảng', 'Rời cảng', 'Cập cảng', 'Rời cảng', '', '', '', '', 'Cảng cá', 'Tổ LN'];

        $rows[] = array_map(function($v) {
    return '<style border="1" bgcolor="#d6dce5" text-align="center" vertical-align="middle"><b>' . $v;
}, $h1);

$rows[] = array_map(function($v) {
    return '<style border="1" bgcolor="#d6dce5" text-align="center" vertical-align="middle"><b>' . $v;
}, $h2);

        // 5. FIX N+1 QUERY: Nạp thông tin tàu & post meta trước vòng lặp
        global $wpdb;
        $table_vessels = $wpdb->prefix . 'qlslts_tau_ca';

        if (!empty($logs)) {
            // Nạp toàn bộ thông tin tàu 1 lần
            $all_sdks    = array_unique(array_column($logs, 'so_dang_ky'));
            $placeholders = implode(',', array_fill(0, count($all_sdks), '%s'));
            $vessels_raw  = $wpdb->get_results(
                $wpdb->prepare("SELECT so_dang_ky, chu_tau, nghe_chinh, chieu_dai_tau FROM $table_vessels WHERE so_dang_ky IN ($placeholders)", $all_sdks),
                ARRAY_A
            );
            $v_map = [];
            foreach ($vessels_raw as $v) { $v_map[$v['so_dang_ky']] = $v; }
            unset($vessels_raw);

            // Nạp toàn bộ post meta 1 lần bằng update_meta_cache
            $all_pids = array_column($logs, 'ID');
            update_meta_cache('post', $all_pids);
        }

        // 6. Duyệt dữ liệu
        $stt          = 1;
        $current_date = '';
        $day_cap = 0; $cum_cap = 0;
        $day_sl  = 0; $cum_sl  = 0;
        $day_roi = 0; $cum_roi = 0;

        $muc_dich_labels = [
            'boc_do'         => 'Bốc dỡ thủy sản',
            'lay_nguyen_lieu'=> 'Lấy nguyên liệu',
            'mua_nhien_lieu' => 'Nhu yếu phẩm',
            'tranh_tru'      => 'Tránh trú bão',
            'sua_chua'       => 'Sửa chữa',
        ];

        if (!empty($logs)) {
            usort($logs, function($a, $b) {
                $tA = !empty($a['tg_bao_cap']) ? $a['tg_bao_cap'] : (!empty($a['tg_bao']) ? $a['tg_bao'] : '0000-00-00');
                $tB = !empty($b['tg_bao_cap']) ? $b['tg_bao_cap'] : (!empty($b['tg_bao']) ? $b['tg_bao'] : '0000-00-00');
                return strtotime($tA) - strtotime($tB);
            });

            foreach ($logs as $log) {
                $pid = $log['ID'];
                $sdk = $log['so_dang_ky'];

                $t_tin     = !empty($log['tg_bao_cap']) ? $log['tg_bao_cap'] : (!empty($log['tg_bao']) ? $log['tg_bao'] : '');
                $item_date = $t_tin ? date('d/m/Y', strtotime($t_tin)) : '---';

                // In tổng kết ngày cũ trước khi sang ngày mới
                if ($current_date !== '' && $current_date !== $item_date) {
                    $this->render_excel_summary_row($rows, $current_date, $day_cap, $cum_cap, $day_sl, $cum_sl, $day_roi, $cum_roi);
                    $day_cap = 0; $day_sl = 0; $day_roi = 0;
                }
                $current_date = $item_date;

                // Tính toán luỹ kế
                $sl_du_kien = floatval(get_post_meta($pid, '_nk_san_luong_du_kien', true) ?: 0);
                if (!empty($log['tg_bao_cap']) || !empty($log['tg_bao'])) {
                    $day_cap++; $cum_cap++;
                    $day_sl  += $sl_du_kien; $cum_sl += $sl_du_kien;
                }
                if (!empty($log['tg_bao_roi'])) { $day_roi++; $cum_roi++; }

                // Lấy thông tin tàu từ bộ nhớ cache (không query DB)
                $v        = $v_map[$sdk] ?? null;
                $lmax     = ($v && !empty($v['chieu_dai_tau'])) ? $v['chieu_dai_tau'] : (get_post_meta($pid, '_nk_chieu_dai_tau', true) ?: '');
                $nghe     = $v ? ($v['nghe_chinh'] ?? '') : '';
                $chu_tau  = $v ? ($v['chu_tau']    ?? '') : '';
                $hinh_thuc = get_post_meta($pid, '_nk_hinh_thuc_bao', true) ?: '';

                // Xây dựng dòng dữ liệu
                $r   = [];
                $r[] = $s_center . $stt++;
                $r[] = $s_center . ($t_tin ? date('Y-m-d H:i', strtotime($t_tin)) : '');
                $r[] = $s_cell   . $chu_tau;
                $r[] = $s_cell   . $hinh_thuc;
                $r[] = $s_bold   . $sdk;
                $r[] = $s_center . $lmax;
                $r[] = $s_cell   . $nghe;
                $r[] = $s_cell   . ($muc_dich_labels[$log['muc_dich']] ?? 'Khác');
                $r[] = ($sl_du_kien > 0)
                    ? '<style border="1" color="#FF0000" text-align="center" vertical-align="middle"><b>' . $sl_du_kien
                    : $s_center . '0';
                $r[] = $s_center . (!empty($log['tg_bao_cap']) ? date('Y-m-d H:i', strtotime($log['tg_bao_cap'])) : '');
                $r[] = $s_center . (!empty($log['tg_bao_roi']) ? date('Y-m-d H:i', strtotime($log['tg_bao_roi'])) : '');
                $r[] = $s_center . (!empty($log['tg_cap_tt'])  ? date('Y-m-d H:i', strtotime($log['tg_cap_tt']))  : '');
                $r[] = $s_center . (!empty($log['tg_roi_tt'])  ? date('Y-m-d H:i', strtotime($log['tg_roi_tt']))  : '');
                $r[] = $s_center . (get_post_meta($pid, '_nk_iuu_list',      true) ?: 'Không');
                $r[] = $s_center . (get_post_meta($pid, '_nk_vms_check',     true) ?: 'Chưa KT');
                $r[] = $s_center . (get_post_meta($pid, '_nk_logbook_check', true) ?: 'Không');
                $r[] = $s_cell . '';
                $r[] = $s_cell . '';
                $r[] = $s_cell . '';

                $rows[] = $r;
            }

            // Tổng kết ngày cuối
            $this->render_excel_summary_row($rows, $current_date, $day_cap, $cum_cap, $day_sl, $cum_sl, $day_roi, $cum_roi);
        } else {
            $rows[] = ['Không có dữ liệu phù hợp với yêu cầu.'];
        }

        // 7. Xuất file
        $xlsx = SimpleXLSXGen::fromArray($rows);
        $xlsx->setDefaultFont('Times New Roman');
        $xlsx->setDefaultFontSize(12);
        $xlsx->downloadAs($filename);
        exit;
    }

    // =========================================================================
    // HELPER: IN DÒNG TỔNG KẾT NGÀY VÀO EXCEL
    // =========================================================================

    private function render_excel_summary_row(&$rows, $date, $d_cap, $c_cap, $d_sl, $c_sl, $d_roi, $c_roi) {
        $s       = '<style border="1" bgcolor="#fdf6ec" color="#856404" font-family="Times New Roman" font-size="12"><b>';
        $s_empty = '<style border="1" bgcolor="#fdf6ec" font-family="Times New Roman" font-size="12">';

        $fill_cells = function() use ($s_empty) {
            $arr = [];
            for ($i = 1; $i < 19; $i++) $arr[] = $s_empty . '';
            return $arr;
        };

        $rows[] = array_merge([$s . "📊 TỔNG KẾT DỮ LIỆU NGÀY $date:"],                                                                       $fill_cells());
        $rows[] = array_merge([$s . "- Số tàu báo CẬP CẢNG trong ngày: $d_cap | Luỹ kế: $c_cap"],                                             $fill_cells());
        $rows[] = array_merge([$s . "- Sản lượng dự kiến: " . number_format($d_sl, 1) . " tấn | Luỹ kế: " . number_format($c_sl, 1) . " tấn"], $fill_cells());
        $rows[] = array_merge([$s . "- Số tàu báo RỜI CẢNG trong ngày: $d_roi | Luỹ kế: $c_roi"],                                              $fill_cells());
        $rows[] = [];
    }
    
    // =========================================================================
    // AJAX: TỰ ĐỘNG LẤY CHIỀU DÀI TÀU (FIXED)
    // =========================================================================
    public function qlslts_ajax_get_vessel_length_auto() {
        check_ajax_referer('qlslts_nhat_ky_nonce', 'security');
        $this->qlslts_rate_limit_guest_ajax( 'qlslts_get_vessel_length_auto' );
        
        $sdk = isset($_POST['so_dang_ky']) ? sanitize_text_field($_POST['so_dang_ky']) : '';
        if ( empty($sdk) ) wp_send_json_error();

        global $wpdb;
        $table = $wpdb->prefix . 'qlslts_tau_ca';
        
        // Chuẩn hóa SDK: Viết hoa, xóa khoảng trắng và dấu gạch để so sánh chính xác
        $clean_sdk = str_replace([' ', '-'], '', strtoupper($sdk));

        // Truy vấn SQL thông minh: Bỏ qua dấu gạch ngang trong Database khi so sánh
        $chieu_dai = $wpdb->get_var($wpdb->prepare(
            "SELECT chieu_dai_tau FROM $table 
             WHERE UPPER(REPLACE(REPLACE(so_dang_ky, ' ', ''), '-', '')) = %s 
             LIMIT 1", 
            $clean_sdk
        ));

        if ( $chieu_dai ) {
            wp_send_json_success(['chieu_dai' => $chieu_dai]);
        } else {
            wp_send_json_error('Không tìm thấy tàu');
        }
    }
    
   // =========================================================================
    // DASHBOARD: THỐNG KÊ THỰC TẾ (SẢN LƯỢNG GIÁM SÁT & TRẠNG THÁI DUYỆT)
    // =========================================================================
    public static function get_dashboard_stats($paged = 1, $search = '', $port_id = 0) {
    global $wpdb;
    $today   = current_time('Y-m-d');
    $user_id = get_current_user_id();
    
    // 1. Phân quyền
    if (!is_user_logged_in()) {
        return [
            'yield' => '0.0',
            'in_port' => 0,
            'logs' => [],
            'mode' => 'Yêu cầu đăng nhập',
            'total_pages' => 1,
            'current_page' => 1
        ];
    }
    
    $user_obj   = wp_get_current_user();
    $boss_roles = ['administrator', 'editor', 'giam_doc', 'pho_giam_doc', 'quan_ly_cang'];
    $is_boss    = false;
    foreach ($boss_roles as $role) {
        if (in_array($role, (array) $user_obj->roles)) {
            $is_boss = true;
            break;
        }
    }
    if ( class_exists( 'QLSLTS_Core' ) && QLSLTS_Core::user_has_qlslts_supervisor_cap( $user_obj ) ) {
        $is_boss = true;
    }

    $user_port_id = get_user_meta($user_id, 'cang_ca_id', true);
        $where_clause = "";
        
        // Nếu là Lãnh đạo và có chọn cảng từ bộ lọc
        if ($is_boss) {
            if ($port_id > 0) {
                $where_clause = $wpdb->prepare(" AND m_port.meta_value = %s", $port_id);
            }
        } 
        // Nếu là nhân viên, bắt buộc xem cảng của mình
        elseif (!empty($user_port_id)) {
            $where_clause = $wpdb->prepare(" AND m_port.meta_value = %s", $user_port_id);
        } else {
            return ['yield' => '0.0', 'in_port' => 0, 'logs' => [], 'mode' => 'Chưa cấu hình cảng', 'total_pages' => 1, 'current_page' => 1];
        }

    // =============================
    // PHÂN TRANG (Đã điều chỉnh số lượng hiển thị)
    // =============================
    $per_page = 5;
    $paged    = max(1, intval($paged));
    $offset   = ($paged - 1) * $per_page;

    // =============================
    // SỬA LỖI CUỐI CÙNG: LỌC THEO SỐ ĐĂNG KÝ VÀ CẢNG (KHỬ 2 TÀU LẠ)
    // =============================
    $total_logs = $wpdb->get_var("
        SELECT COUNT(DISTINCT p.ID)
        FROM {$wpdb->posts} p
        INNER JOIN {$wpdb->postmeta} m_sdk ON p.ID = m_sdk.post_id AND m_sdk.meta_key = '_nk_so_dang_ky'
        INNER JOIN {$wpdb->postmeta} m_port ON p.ID = m_port.post_id AND m_port.meta_key = '_nk_port_id'
        WHERE p.post_type = 'qlslts_cap_roi' 
          AND p.post_status = 'publish'
          AND p.post_modified > DATE_SUB(NOW(), INTERVAL 7 DAY)
          AND m_sdk.meta_value != ''
          " . (!empty($user_port_id) && !$is_boss ? $wpdb->prepare("AND m_port.meta_value = %s", $user_port_id) : "") . "
          AND EXISTS (
              SELECT 1 FROM {$wpdb->postmeta} m2 
              WHERE m2.post_id = p.ID 
              AND m2.meta_key IN ('_nk_thoi_gian_cap_thuc_te', '_nk_thoi_gian_roi_thuc_te', '_nk_thoi_gian_bao', '_nk_thoi_gian_bao_roi')
              AND m2.meta_value != ''
          )
    ");

    $total_pages = max(1, ceil($total_logs / $per_page));
   

    // =============================
    // A. SẢN LƯỢNG
    // =============================
    $sl_table = $wpdb->prefix . 'qlslts_san_luong';
    $yield_real = $wpdb->get_var($wpdb->prepare("
        SELECT SUM(s.sl_giam_sat)
        FROM $sl_table s
        INNER JOIN {$wpdb->posts} p ON s.phieu_id = p.ID
        INNER JOIN {$wpdb->postmeta} m_date 
            ON p.ID = m_date.post_id 
            AND m_date.meta_key = 'thoi_gian_ngay'
        LEFT JOIN {$wpdb->postmeta} m_port 
            ON p.ID = m_port.post_id 
            AND m_port.meta_key = 'cang_ca_id'
        WHERE p.post_type = 'phieu_giam_sat' 
          AND p.post_status = 'publish'
          AND DATE(m_date.meta_value) = %s
          $where_clause
    ", $today));

    // =============================
    // B. TÀU ĐANG NEO
    // =============================
    $in_port_count = $wpdb->get_var("
        SELECT COUNT(p.ID)
        FROM {$wpdb->posts} p
        INNER JOIN {$wpdb->postmeta} m_cap_tt 
            ON p.ID = m_cap_tt.post_id 
            AND m_cap_tt.meta_key = '_nk_thoi_gian_cap_thuc_te'
        LEFT JOIN {$wpdb->postmeta} m_roi_tt 
            ON p.ID = m_roi_tt.post_id 
            AND m_roi_tt.meta_key = '_nk_thoi_gian_roi_thuc_te'
        LEFT JOIN {$wpdb->postmeta} m_port 
            ON p.ID = m_port.post_id 
            AND m_port.meta_key = '_nk_port_id'
        WHERE p.post_type = 'qlslts_cap_roi' 
          AND p.post_status = 'publish'
          AND (m_cap_tt.meta_value != '') 
          AND (m_roi_tt.meta_value IS NULL OR m_roi_tt.meta_value = '')
          $where_clause
    ");

    // =============================
    // C. NHẬT KÝ (CÓ PHÂN TRANG)
    // =============================
    $raw_logs = $wpdb->get_results($wpdb->prepare("
    SELECT p.ID, 
        MAX(CASE WHEN m.meta_key = '_nk_so_dang_ky' THEN m.meta_value END) as sdk,
        MAX(CASE WHEN m.meta_key = '_nk_loai_thao_tac' THEN m.meta_value END) as loai,
        MAX(CASE WHEN m.meta_key = '_nk_muc_dich' THEN m.meta_value END) as muc_dich,
        MAX(CASE WHEN m.meta_key = '_nk_san_luong_du_kien' THEN m.meta_value END) as sl_khai_bao,
        MAX(CASE WHEN m.meta_key = '_nk_thoi_gian_cap_thuc_te' THEN m.meta_value END) as cap_tt,
        MAX(CASE WHEN m.meta_key = '_nk_thoi_gian_roi_thuc_te' THEN m.meta_value END) as roi_tt,
        MAX(CASE WHEN m.meta_key = '_nk_thoi_gian_bao' THEN m.meta_value END) as bao_cap,
        MAX(CASE WHEN m.meta_key = '_nk_thoi_gian_bao_roi' THEN m.meta_value END) as bao_roi
    FROM {$wpdb->posts} p
    INNER JOIN {$wpdb->postmeta} m ON p.ID = m.post_id

    LEFT JOIN {$wpdb->postmeta} m_port 
        ON p.ID = m_port.post_id 
        AND m_port.meta_key = '_nk_port_id'

    LEFT JOIN {$wpdb->postmeta} m_cap_tt 
        ON p.ID = m_cap_tt.post_id 
        AND m_cap_tt.meta_key = '_nk_thoi_gian_cap_thuc_te'

    LEFT JOIN {$wpdb->postmeta} m_roi_tt 
        ON p.ID = m_roi_tt.post_id 
        AND m_roi_tt.meta_key = '_nk_thoi_gian_roi_thuc_te'

    LEFT JOIN {$wpdb->postmeta} m_bao 
        ON p.ID = m_bao.post_id 
        AND m_bao.meta_key = '_nk_thoi_gian_bao'

    LEFT JOIN {$wpdb->postmeta} m_bao_roi 
        ON p.ID = m_bao_roi.post_id 
        AND m_bao_roi.meta_key = '_nk_thoi_gian_bao_roi'

    WHERE p.post_type = 'qlslts_cap_roi' 
      AND p.post_status = 'publish'
      AND p.post_modified > DATE_SUB(NOW(), INTERVAL 7 DAY) -- THÊM DÒNG NÀY ĐỂ TĂNG TỐC
      $where_clause

      AND EXISTS (
    SELECT 1 FROM {$wpdb->postmeta} sdk
    WHERE sdk.post_id = p.ID
      AND sdk.meta_key = '_nk_so_dang_ky'
      AND sdk.meta_value != ''
)

AND EXISTS (
    SELECT 1 FROM {$wpdb->postmeta} type
    WHERE type.post_id = p.ID
      AND type.meta_key = '_nk_loai_thao_tac'
      AND type.meta_value IN ('cap','roi')
)

AND (
       m_cap_tt.meta_value != ''
    OR m_roi_tt.meta_value != ''
    OR m_bao.meta_value != ''
    OR m_bao_roi.meta_value != ''
)

    GROUP BY p.ID 
    ORDER BY GREATEST(
        IFNULL(m_cap_tt.meta_value, '0000-00-00'), 
        IFNULL(m_roi_tt.meta_value, '0000-00-00'),
        IFNULL(m_bao.meta_value, '0000-00-00')
    ) DESC 
    LIMIT %d OFFSET %d
", $per_page, $offset));

    $processed_logs = [];
    $self = new self();

    foreach ($raw_logs as $log) {
        $display_text = '';
        $display_time = '';
        $dot_color = 'var(--warning-db)';

        if ($log->loai === 'cap') {
            if (empty($log->cap_tt)) {
                if ($log->muc_dich === 'boc_do') {
                    $display_text = "Báo bốc dỡ: " . ($log->sl_khai_bao ?: '0') . " tấn";
                } else {
                    $display_text = "Lý do: " . $self->get_muc_dich_label($log->muc_dich);
                }
                $display_time = $log->bao_cap;
            } else {
                $dot_color = 'var(--success-db)';
                if ($log->muc_dich === 'boc_do') {
                    $display_text = "🚢 Tàu chưa bốc dỡ";
                } else {
                    $display_text = "Lý do: " . $self->get_muc_dich_label($log->muc_dich);
                }
                $display_time = $log->cap_tt;
            }
        } else {
            if (empty($log->roi_tt)) {
                $display_text = "Chờ Duyệt rời";
                $display_time = $log->bao_roi;
            } else {
                $display_text = "🚩 Đã rời";
                $display_time = $log->roi_tt;
                $dot_color = 'var(--danger-db)';
            }
        }

        $processed_logs[] = (object)[
            'sdk'  => $log->sdk,
            'text' => $display_text,
            'time' => $display_time,
            'dot'  => $dot_color
        ];
    }

    return [
        'yield'        => number_format((float)$yield_real, 1),
        'in_port'      => (int)$in_port_count,
        'logs'         => $processed_logs,
        'mode'         => $is_boss ? 'Toàn tỉnh' : 'Tại cảng',
        'total_pages'  => $total_pages,
        'current_page' => $paged
    ];
}
    
    // =========================================================================
    // FRONTEND: HIỂN THỊ DASHBOARD (CHỈ DÀNH CHO USER ĐĂNG NHẬP)
    // =========================================================================
    public function render_frontend_dashboard() {
        // 1. Kiểm tra nếu chưa đăng nhập thì hiện lời chào và dừng lại
        if ( ! is_user_logged_in() ) {
            return '<div style="text-align: center; padding: 30px; background: #f8fafc; border-radius: 15px; border: 1px dashed #cbd5e1; color: #475569; font-size: 18px; font-weight: 500;">
                        👋 Chào bạn! Chúc bạn một ngày làm việc hiệu quả và vui vẻ!
                    </div>';
        }

        // 2. Nếu đã đăng nhập, tiến hành lấy dữ liệu và hiển thị Dashboard
        $paged = isset($_GET['pg']) ? max(1, intval($_GET['pg'])) : 1;
$stats = self::get_dashboard_stats($paged);

        // ✅ Chặn thêm trường hợp user chưa được cấp cảng
        if ( in_array( $stats['mode'], ['Yêu cầu đăng nhập', 'Chưa cấu hình cảng'] ) ) {
            return '<div style="text-align:center; padding:40px 30px; background:#f8fafc; border-radius:15px; border:1px dashed #cbd5e1; color:#475569; font-size:18px; font-weight:500;">
                        👋 Chào bạn! Chúc bạn một ngày làm việc vui vẻ và hiệu quả!
                    </div>';
        }
        
        ob_start(); 
        ?>
        <style>
            :root { --bg-db: #0f172a; --card-db: #1e293b; --primary-db: #38bdf8; --success-db: #22c55e; --danger-db: #ef4444; --warning-db: #f59e0b; --text-db: #f1f5f9; }
            .db-container { background: var(--bg-db); color: var(--text-db); font-family: sans-serif; padding: 20px; border-radius: 20px; margin: 20px 0; }
            .db-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; }
            .db-card { background: var(--card-db); border-radius: 15px; padding: 20px; border: 1px solid rgba(255,255,255,0.05); transition: 0.3s; }
            .db-card:hover { border-color: var(--primary-db); transform: translateY(-3px); }
            .db-title { font-size: 12px; font-weight: 600; text-transform: uppercase; color: #94a3b8; letter-spacing: 1px; display: block; margin-bottom: 10px; }
            .db-main-val { font-size: 36px; font-weight: 800; color: var(--primary-db); display: block; }
            .db-list { list-style: none; padding: 0; margin: 15px 0 0 0; }
            .db-item { display: flex; align-items: center; padding: 10px 0; border-bottom: 1px solid rgba(255,255,255,0.05); }
            .db-dot { width: 8px; height: 8px; border-radius: 50%; margin-right: 12px; }
            .db-info { flex: 1; font-size: 13px; }
            .db-badge { font-size: 10px; padding: 2px 6px; border-radius: 4px; font-weight: bold; border: 1px solid; }
        </style>

        <div class="db-container">
            <h2 style="color: var(--primary-db); text-align: center; margin-bottom: 5px; border:none; background:none;">📊 GIÁM SÁT CẢNG CÁ TRỰC TUYẾN</h2>
            <p style="text-align: center; font-size: 12px; color: #64748b; margin-bottom: 25px;">Chế độ xem: <span style="color: var(--success-db); font-weight:bold;"><?php echo $stats['mode']; ?></span></p>
            
            <div class="db-grid">
                <div class="db-card">
                    <span class="db-title">Sản lượng bốc dỡ thực tế</span>
                    <span class="db-main-val"><?php echo $stats['yield']; ?> <small style="font-size: 16px;">Tấn</small></span>
                    <div style="font-size: 12px; color: var(--success-db); margin-top: 10px;">↑ Hôm nay (Dữ liệu xác thực)</div>
                </div>
                
                <div class="db-card">
                    <span class="db-title">Tàu đang neo đậu</span>
                    <span class="db-main-val" style="color: var(--success-db);"><?php echo $stats['in_port']; ?> <small style="font-size: 16px;">Tàu</small></span>
                    <div style="font-size: 12px; color: #64748b; margin-top: 10px;">Đã duyệt cập & Chưa rời đi</div>
                </div>
                
                <div class="db-card">
                    <span class="db-title">Nhật ký trực tuyến</span>
                    <div id="qlslts-log-container">
                        <ul class="db-list">
                            <?php if(!empty($stats['logs'])): foreach($stats['logs'] as $log): ?>
                            <li class="db-item">
                                <div class="db-dot" style="background: <?php echo $log->dot; ?>;"></div>
                                <div class="db-info">
                                    <b><?php echo $log->sdk; ?></b><br>
                                    <span style="font-size: 12px; color: var(--primary-db); font-weight: 500;"><?php echo $log->text; ?></span><br>
                                    <small style="color: #64748b;"><?php echo !empty($log->time) ? date('H:i d/m', strtotime($log->time)) : '---'; ?></small>
                                </div>
                            </li>
                            <?php endforeach; else: ?>
                                <li class="db-item" style="font-size:12px; color:#64748b;">Chưa có hoạt động nào hôm nay</li>
                            <?php endif; ?>
                        </ul>
                        
                        <div style="margin-top:10px; text-align:center;" class="db-pagination-ajax">
                            <?php if($stats['current_page'] > 1): ?>
                                <button class="db-ajax-page-btn" data-page="<?php echo $stats['current_page'] - 1; ?>" style="background:none; border:none; color:var(--primary-db); cursor:pointer; font-weight:bold;">← Trước</button>
                            <?php endif; ?>

                            <span style="margin:0 10px; font-size:13px; color:#94a3b8;">
                                Trang <?php echo $stats['current_page']; ?> / <?php echo $stats['total_pages']; ?>
                            </span>

                            <?php if($stats['current_page'] < $stats['total_pages']): ?>
                                <button class="db-ajax-page-btn" data-page="<?php echo $stats['current_page'] + 1; ?>" style="background:none; border:none; color:var(--primary-db); cursor:pointer; font-weight:bold;">Sau →</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
        </div>
        
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            // Bắt sự kiện khi bấm nút chuyển trang
            $(document).on('click', '.db-ajax-page-btn', function(e) {
                e.preventDefault();
                var page = $(this).data('page');
                var container = $('#qlslts-log-container');

                container.css({'opacity': '0.3', 'transition': '0.2s'}); // Làm mờ nhanh hơn để báo hiệu đang chạy

                $.ajax({
                    url: qlslts_nhat_ky_vars.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'db_fetch_logs',
                        paged: page,
                        search: typeof searchTerm !== 'undefined' ? searchTerm : '',
                        port_id: jQuery('#select-port-filter').val() || 0,
                        security: qlslts_nhat_ky_vars.nonce
                    },
                    success: function(response) {
                        if (response.success) {
                            var stats = response.data;
                            var html = '<ul class="db-list">';
                            
                            if (stats.logs.length > 0) {
                                $.each(stats.logs, function(i, log) {
                                    html += '<li class="db-item">' +
                                                '<div class="db-dot" style="background: ' + log.dot + ';"></div>' +
                                                '<div class="db-info">' +
                                                    '<b>' + log.sdk + '</b><br>' +
                                                    '<span style="font-size: 12px; color: var(--primary-db); font-weight: 500;">' + log.text + '</span><br>' +
                                                    '<small style="color: #64748b;">' + (log.time ? log.time : '---') + '</small>' +
                                                '</div>' +
                                            '</li>';
                                });
                            } else {
                                html += '<li class="db-item" style="font-size:12px; color:#64748b;">Chưa có hoạt động nào hôm nay</li>';
                            }
                            html += '</ul>';

                            // Tạo lại các nút phân trang
                            html += '<div style="margin-top:10px; text-align:center;" class="db-pagination-ajax">';
                            if (parseInt(stats.current_page) > 1) {
                                html += '<button class="db-ajax-page-btn" data-page="' + (parseInt(stats.current_page) - 1) + '" style="background:none; border:none; color:var(--primary-db); cursor:pointer; font-weight:bold;">← Trước</button>';
                            }
                            html += '<span style="margin:0 10px; font-size:13px; color:#94a3b8;"> Trang ' + stats.current_page + ' / ' + stats.total_pages + ' </span>';
                            if (parseInt(stats.current_page) < parseInt(stats.total_pages)) {
                                html += '<button class="db-ajax-page-btn" data-page="' + (parseInt(stats.current_page) + 1) + '" style="background:none; border:none; color:var(--primary-db); cursor:pointer; font-weight:bold;">Sau →</button>';
                            }
                            html += '</div>';

                            container.html(html);
                        }
                        container.css('opacity', '1');
                    },
                    error: function() {
                        container.css('opacity', '1');
                        alert('Không thể tải dữ liệu. Vui lòng kiểm tra kết nối.');
                    }
                });
            });
        });
        </script>
        <?php
        return ob_get_clean();
    }
    
    /**
     * BỔ SUNG: Lấy nhãn tiếng Việt cho mục đích cập cảng
     */
    private function get_muc_dich_label($slug) {
        $map = [
            'boc_do'          => 'Bốc dỡ sản lượng',
            'nhien_lieu'      => 'Lấy nhiên liệu/đá',
            'mua_nhien_lieu'  => 'Nhu yếu phẩm',
            'tranh_tru'       => 'Tránh trú bão',
            'sua_chua'        => 'Sửa chữa',
            'khac'            => 'Lý do khác'
        ];
        return $map[$slug] ?? 'Mục đích khác';
    }
    
    /**
     * Xử lý lấy danh sách nhật ký qua AJAX (Không load lại trang)
     */
    public function ajax_fetch_dashboard_logs() {
        check_ajax_referer('qlslts_nhat_ky_nonce', 'security');
        
        $paged   = isset($_POST['paged']) ? intval($_POST['paged']) : 1;
        $search  = isset($_POST['search']) ? sanitize_text_field($_POST['search']) : '';
        $port_id = isset($_POST['port_id']) ? intval($_POST['port_id']) : 0;

        $stats = self::get_dashboard_stats($paged, $search, $port_id);
        
        // Trả về dữ liệu nhẹ hơn
        wp_send_json_success($stats);
    }
}
