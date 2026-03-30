<?php
/**
 * Plugin Name:        Quản lý sản lượng thủy sản
 * Plugin URI:         https://nafvis.online/
 * Description:        Quản lý phiếu giám sát sản lượng thủy sản + Quản lý nhân sự BQL.
 * Version:            2.1.1
 * Author:             Mr Kh - 0977988818
 * Author URI:         https://nafvis.online/
 * License:            GPL v2 or later
 * Text Domain:        NAFVIS
 */

if ( ! defined('ABSPATH') ) exit;

// QUAN TRỌNG: Tăng phiên bản để kích hoạt nâng cấp CSDL
define('QLSLTS_VERSION', '4.2.0');
define('QLSLTS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('QLSLTS_PLUGIN_URL', plugin_dir_url(__FILE__));

if ( ! defined( 'QLSLTS_PLUGIN_PATH' ) ) {
    define( 'QLSLTS_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
}

// 1. Autoload + khởi tạo module theo ngữ cảnh (giảm tải khi không cần toàn bộ plugin)
require_once QLSLTS_PLUGIN_DIR . 'includes/class-qlslts-autoload.php';
qlslts_register_autoloader();

// 2. KHỞI TẠO CÁC CLASS
// [MỚI] Khởi tạo Nhân sự (trong admin — taxonomy/hồ sơ người dùng)
if ( is_admin() ) {
	QLSLTS_Human_Resources::instance();
	// Cấu hình loài: cần hook admin_init (export) sớm trong request
	new QLSLTS_Species_Config();
	new QLSLTS_Admin();
	QLSLTS_Reports::instance();
	QLSLTS_Nhat_Ky_Cap_Roi::instance();
	QLSLTS_eCDT::instance();
	new QLSLTS_Doi_Soat_CCBP();
	QLSLTS_Lich_Truc::instance();
	QLSLTS_Auto_Queue::instance();
} else {
	new QLSLTS_Frontend();
	QLSLTS_Nhat_Ky_Cap_Roi::instance();
	QLSLTS_Auto_Queue::instance();
}

/**
 * Singleton gốc bạn dùng – vẫn giữ để không phá cấu trúc cũ
 */
final class QuanLySanLuongThuySan {
    private static $instance;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->init_classes();
        register_activation_hook(__FILE__, array($this, 'activate'));
    }

    public function init_classes() {
        // Khởi tạo lại các class lõi (nếu cần thiết cho logic Singleton cũ)
        new QLSLTS_Core();
        new QLSLTS_Vessels();
    //    new QLSLTS_Stats();
    }

    public function activate() {
        QLSLTS_Core::add_user_roles();
        QLSLTS_Vessels::setup_database();
        QLSLTS_Auto_Queue::setup_database();
        flush_rewrite_rules();
        update_option('qlslts_version', QLSLTS_VERSION);
    }
}

// =========================================================================
// TỰ ĐỘNG CHUYỂN HƯỚNG SAU KHI ĐĂNG NHẬP VÀO TRANG QLSLTS
// =========================================================================
add_filter('login_redirect', 'qlslts_redirect_after_login', 10, 3);
function qlslts_redirect_after_login($redirect_to, $request, $user) {
    // Nếu đăng nhập thất bại hoặc chưa có user thì bỏ qua
    if (is_wp_error($user) || empty($user->roles)) {
        return $redirect_to;
    }

    $roles     = (array) $user->roles;
    $main_job  = get_user_meta($user->ID, 'qlslts_main_job',  true);
    $unit_type = get_user_meta($user->ID, 'qlslts_unit_type', true);

    // Kiểm tra có phải user thuộc hệ thống QLSLTS không
    $is_qlslts_user = in_array('administrator', $roles)
        || in_array($main_job,  ['giam_doc', 'pho_giam_doc'])
        || in_array($unit_type, ['cang_ca', 'bien_phong', 'chi_cuc'])
        || !empty(get_user_meta($user->ID, 'cang_quan_ly', true))
        || !empty(get_user_meta($user->ID, 'cang_ca_id',   true));

    if ($is_qlslts_user) {
        // Vào thẳng trang dashboard QLSLTS
        return admin_url('admin.php?page=qlslts-main');
    }

    // User khác (không thuộc QLSLTS) giữ nguyên hành vi mặc định
    return $redirect_to;
}

// =========================================================================
// CHUYỂN HƯỚNG KHI VÀO wp-admin/index.php → DASHBOARD QLSLTS (server-side)
// Đây là cách đáng tin cậy nhất: chặn ngay tại điểm đến thay vì đổi link
// =========================================================================
add_action('admin_init', 'qlslts_intercept_wp_admin_index');
function qlslts_intercept_wp_admin_index() {
    global $pagenow;
    if ($pagenow !== 'index.php') return;           // Chỉ can thiệp trang wp-admin/index.php
    if (!is_user_logged_in()) return;

    $user_id   = get_current_user_id();
    $main_job  = get_user_meta($user_id, 'qlslts_main_job',  true);
    $unit_type = get_user_meta($user_id, 'qlslts_unit_type', true);
    $roles     = (array) wp_get_current_user()->roles;

    $is_qlslts_user = in_array('administrator', $roles)
        || in_array($main_job,  ['giam_doc', 'pho_giam_doc'])
        || in_array($unit_type, ['cang_ca', 'bien_phong', 'chi_cuc'])
        || !empty(get_user_meta($user_id, 'cang_quan_ly', true))
        || !empty(get_user_meta($user_id, 'cang_ca_id',   true));

    if (!$is_qlslts_user) return;

    wp_redirect(admin_url('admin.php?page=qlslts-main'));
    exit;
}

// =========================================================================
// CHUYỂN HƯỚNG "TRANG QUẢN TRỊ" TRONG USER MENU → DASHBOARD QLSLTS
// (đổi link trực quan trong admin bar — chạy song song với server redirect trên)
// =========================================================================
add_action('admin_bar_menu', 'qlslts_redirect_dashboard_node', 9999);
function qlslts_redirect_dashboard_node($wp_admin_bar) {
    if (!is_user_logged_in() || !is_admin_bar_showing()) return;

    $user_id   = get_current_user_id();
    $main_job  = get_user_meta($user_id, 'qlslts_main_job',  true);
    $unit_type = get_user_meta($user_id, 'qlslts_unit_type', true);
    $roles     = (array) wp_get_current_user()->roles;

    $is_qlslts_user = in_array('administrator', $roles)
        || in_array($main_job,  ['giam_doc', 'pho_giam_doc'])
        || in_array($unit_type, ['cang_ca', 'bien_phong', 'chi_cuc'])
        || !empty(get_user_meta($user_id, 'cang_quan_ly', true))
        || !empty(get_user_meta($user_id, 'cang_ca_id',   true));

    if (!$is_qlslts_user) return;

    $qlslts_url = admin_url('admin.php?page=qlslts-main');

    // Xóa node mặc định rồi thêm lại với href mới
    $wp_admin_bar->remove_node('dashboard');
    $wp_admin_bar->add_node([
        'id'     => 'dashboard',
        'parent' => 'user-actions',
        'title'  => 'Trang quản trị',
        'href'   => $qlslts_url,
        'meta'   => ['title' => 'QLSLTS – Quản lý Nghề cá'],
    ]);
}

// =========================================================================
// THÊM LINK FRONTEND VÀO ADMIN BAR (TOOLBAR TRÊN CÙNG)
// =========================================================================
add_action('admin_bar_menu', 'qlslts_add_frontend_link_to_admin_bar', 999);
function qlslts_add_frontend_link_to_admin_bar($wp_admin_bar) {
    // Chỉ hiển thị khi đã đăng nhập
    if (!is_user_logged_in()) return;

    $user_id   = get_current_user_id();
    $main_job  = get_user_meta($user_id, 'qlslts_main_job',  true);
    $unit_type = get_user_meta($user_id, 'qlslts_unit_type', true);
    $roles     = (array) wp_get_current_user()->roles;

    // Chỉ hiển thị với user thuộc hệ thống QLSLTS
    $is_qlslts_user = in_array('administrator', $roles)
        || in_array($main_job,  ['giam_doc', 'pho_giam_doc'])
        || in_array($unit_type, ['cang_ca', 'bien_phong', 'chi_cuc'])
        || !empty(get_user_meta($user_id, 'cang_quan_ly', true))
        || !empty(get_user_meta($user_id, 'cang_ca_id',   true));

    if (!$is_qlslts_user) return;

    // Thêm nút vào admin bar
    $wp_admin_bar->add_node([
        'id'    => 'qlslts-frontend-link',
        'title' => '<span style="display:flex;align-items:center;gap:5px;"><span style="font-size:14px;">🎣</span> TRANG NGHIỆP VỤ</span>',
        'href'  => home_url('/'),      // ← Thay bằng URL trang frontend của bạn nếu khác
        'meta'  => [
            'target' => '_blank',      // Mở tab mới
            'class'  => 'qlslts-frontend-btn',
            'title'  => 'Truy cập trang frontend hệ thống nghề cá',
        ],
    ]);
}

// Style cho nút vừa thêm
add_action('admin_head', 'qlslts_admin_bar_custom_style');
add_action('wp_head',    'qlslts_admin_bar_custom_style');
function qlslts_admin_bar_custom_style() {
    if (!is_user_logged_in() || !is_admin_bar_showing()) return;
    ?>
    <style>
        /* Nút chính */
        #wp-admin-bar-qlslts-frontend-link {
            margin: 0 6px;
        }
        #wp-admin-bar-qlslts-frontend-link > .ab-item {
            background: linear-gradient(135deg, #1a73e8 0%, #0d47a1 100%) !important;
            color: #fff !important;
            font-weight: 700 !important;
            font-size: 12px !important;
            letter-spacing: 0.5px !important;
            border-radius: 20px !important;
            margin-top: 6px !important;
            height: 22px !important;
            line-height: 22px !important;
            padding: 0 14px 0 10px !important;
            box-shadow: 0 2px 6px rgba(26,115,232,0.45) !important;
            transition: all 0.25s ease !important;
            border: 1px solid rgba(255,255,255,0.2) !important;
            text-shadow: 0 1px 2px rgba(0,0,0,0.2) !important;
            display: flex !important;
            align-items: center !important;
            gap: 5px !important;
        }
        #wp-admin-bar-qlslts-frontend-link > .ab-item:hover {
            background: linear-gradient(135deg, #1557b0 0%, #0a3880 100%) !important;
            color: #fff !important;
            box-shadow: 0 4px 12px rgba(26,115,232,0.6) !important;
            transform: translateY(-1px) !important;
        }
        /* Hiệu ứng nhấp nháy nhẹ để thu hút chú ý */
        @keyframes qlslts-pulse {
            0%   { box-shadow: 0 2px 6px rgba(26,115,232,0.45); }
            50%  { box-shadow: 0 2px 14px rgba(26,115,232,0.85); }
            100% { box-shadow: 0 2px 6px rgba(26,115,232,0.45); }
        }
        #wp-admin-bar-qlslts-frontend-link > .ab-item {
            animation: qlslts-pulse 2.5s ease-in-out infinite !important;
        }
        #wp-admin-bar-qlslts-frontend-link > .ab-item:hover {
            animation: none !important;
        }
    </style>
    <?php
}

// Bộ đệm JS: đảm bảo link "Trang quản trị" đổi đúng href ngay trên DOM (cả frontend lẫn backend)
add_action('wp_footer',    'qlslts_fix_dashboard_link_js');
add_action('admin_footer', 'qlslts_fix_dashboard_link_js');
function qlslts_fix_dashboard_link_js() {
    if (!is_user_logged_in() || !is_admin_bar_showing()) return;

    $user_id   = get_current_user_id();
    $main_job  = get_user_meta($user_id, 'qlslts_main_job',  true);
    $unit_type = get_user_meta($user_id, 'qlslts_unit_type', true);
    $roles     = (array) wp_get_current_user()->roles;

    $is_qlslts_user = in_array('administrator', $roles)
        || in_array($main_job,  ['giam_doc', 'pho_giam_doc'])
        || in_array($unit_type, ['cang_ca', 'bien_phong', 'chi_cuc'])
        || !empty(get_user_meta($user_id, 'cang_quan_ly', true))
        || !empty(get_user_meta($user_id, 'cang_ca_id',   true));

    if (!$is_qlslts_user) return;

    $url = esc_js(admin_url('admin.php?page=qlslts-main'));
    ?>
    <script>
    (function() {
        var el = document.querySelector('#wp-admin-bar-dashboard > a');
        if (el) { el.href = '<?php echo $url; ?>'; }
    })();
    </script>
    <?php
}

QuanLySanLuongThuySan::get_instance();

// LƯU Ý: Đã xóa đoạn code Shortcode cũ ở đây vì nó xung đột với file Frontend.
// Shortcode [giay_san_luong] giờ sẽ do file class-qlslts-frontend.php xử lý.