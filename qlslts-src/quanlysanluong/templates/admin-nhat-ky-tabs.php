<?php
/**
 * Template: Dashboard Điều độ Cảng cá - Bản Full Tính Năng (Tách bảng + Bộ lọc + Tìm kiếm)
 * Cập nhật: 02/01/2026
 */
if ( ! defined('ABSPATH') ) exit;

// 1. XỬ LÝ KHOẢNG THỜI GIAN
$today_vn = current_time('Y-m-d');
$from_date = isset($_GET['from']) ? sanitize_text_field($_GET['from']) : $today_vn;
$to_date   = isset($_GET['to'])   ? sanitize_text_field($_GET['to'])   : $today_vn;

$current_user_id = get_current_user_id();
$is_admin = current_user_can('manage_options');
$user_port_id = get_user_meta($current_user_id, 'cang_ca_id', true);

if (!$is_admin) {
    $filter_port_id = intval($user_port_id);
} else {
    $filter_port_id = isset($_GET['port_id']) ? intval($_GET['port_id']) : 0;
}

// 1.2. THIẾT LẬP PHÂN QUYỀN XUẤT BÁO CÁO (Administrator, Lãnh đạo, Tổ IUU, capability qlslts_supervisor)
$user_can_export = false;
if ( is_user_logged_in() ) {
    $current_user = wp_get_current_user();
    $allowed_roles = ['administrator', 'giam_doc', 'pho_giam_doc', 'quan_ly_cang', 'to_truong_iuu', 'to_pho_iuu'];
    $is_allowed_role = false;
    foreach ( $allowed_roles as $role ) {
        if ( in_array( $role, (array) $current_user->roles ) ) { $is_allowed_role = true; break; }
    }
    if ( current_user_can('manage_options') || $is_allowed_role || current_user_can('qlslts_supervisor') ) {
        $user_can_export = true;
    }
}

$data_query = QLSLTS_Reports_Query::get_luot_cap_roi_tu_nhat_ky($from_date . ' 00:00:00', $to_date . ' 23:59:59', $filter_port_id);
$logs        = $data_query['chi_tiet'] ?? [];
$summary     = $data_query['tong_hop'] ?? [];

// [MỚI] Khai báo biến cơ sở dữ liệu trước khi sử dụng
global $wpdb;

// [THÔNG TƯ 81] Lấy tỉ lệ kiểm tra trong ngày
$stats_81 = QLSLTS_Reports_Query::get_daily_inspection_ratios($filter_port_id);

// [MỚI] Lấy mã tỉnh mặc định của người dùng và danh sách tỉnh từ database
$user_ma_tau = get_user_meta($current_user_id, 'ma_tinh_quan_ly', true);
$all_provinces_list = $wpdb->get_results("SELECT ma_tau, ten_tinh FROM {$wpdb->prefix}qlslts_dm_tinh");

// [MỚI] Tính tàu "Đang ở cảng": Đã XÁC NHẬN CẬP THỰC TẾ nhưng CHƯA LÀM RỜI
$vessels_in_port = $wpdb->get_var($wpdb->prepare("
    SELECT COUNT(p.ID)
    FROM {$wpdb->posts} p
    INNER JOIN {$wpdb->postmeta} m_confirm ON p.ID = m_confirm.post_id AND m_confirm.meta_key = '_nk_thoi_gian_cap_thuc_te'
    LEFT JOIN {$wpdb->postmeta} m_roi ON p.ID = m_roi.post_id AND m_roi.meta_key = '_nk_thoi_gian_roi'
    LEFT JOIN {$wpdb->postmeta} m_port ON p.ID = m_port.post_id AND m_port.meta_key = '_nk_port_id'
    WHERE p.post_type = 'qlslts_cap_roi' 
      AND p.post_status = 'publish'
      AND (m_confirm.meta_value IS NOT NULL AND m_confirm.meta_value != '')
      AND (m_roi.meta_value IS NULL OR m_roi.meta_value = '')
      " . ($filter_port_id > 0 ? $wpdb->prepare(" AND m_port.meta_value = %d ", $filter_port_id) : "") . "
"));
// [CẬP NHẬT CHUẨN] Tính tàu "Chờ duyệt cập": Có giờ báo nhưng chưa có giờ Cập thực tế
$vessels_waiting_arrival = $wpdb->get_var($wpdb->prepare("
    SELECT COUNT(DISTINCT p.ID)
    FROM {$wpdb->posts} p
    INNER JOIN {$wpdb->postmeta} m_bao ON p.ID = m_bao.post_id 
        AND (m_bao.meta_key = '_nk_thoi_gian_bao_cap' OR m_bao.meta_key = '_nk_thoi_gian_bao' OR m_bao.meta_key = '_nk_thoi_gian_cap')
    LEFT JOIN {$wpdb->postmeta} m_confirm ON p.ID = m_confirm.post_id 
        AND m_confirm.meta_key = '_nk_thoi_gian_cap_thuc_te'
    LEFT JOIN {$wpdb->postmeta} m_port ON p.ID = m_port.post_id 
        AND m_port.meta_key = '_nk_port_id'
    WHERE p.post_type = 'qlslts_cap_roi' 
      AND p.post_status = 'publish'
      AND (m_bao.meta_value IS NOT NULL AND m_bao.meta_value != '')
      AND (m_confirm.meta_value IS NULL OR m_confirm.meta_value = '')
      " . ($filter_port_id > 0 ? $wpdb->prepare(" AND m_port.meta_value = %d ", $filter_port_id) : "") . "
"));

// 2. KIỂM TRA QUYỀN XÓA
$user_can_delete = false;
if ( is_user_logged_in() ) {
    $current_user = wp_get_current_user();
    $allowed = ['administrator', 'giam_doc', 'pho_giam_doc', 'quan_ly_cang'];
    if ( current_user_can('manage_options') ) {
        $user_can_delete = true;
    } else {
        foreach ( $allowed as $role ) {
            if ( in_array( $role, (array) $current_user->roles ) ) { $user_can_delete = true; break; }
        }
    }
}
?>

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
<style>
    .tab-content-box { background: #fff; border: 1px solid #ccd0d4; border-top: none; padding: 25px; min-height: 450px; }
    .global-date-filter { background: #23282d; color: #fff; padding: 20px; border-radius: 4px; margin-bottom: 20px; display: flex; align-items: center; gap: 15px; }
    .qlslts-dash-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 25px; }
    .stat-card { background: #fff; border: 1px solid #ccd0d4; padding: 15px; border-radius: 4px; text-align: center; border-bottom: 4px solid #2271b1; }
    .stat-card h3 { margin: 0; font-size: 32px; }
    .stat-card.alert { border-bottom-color: #d32f2f; }
    
    /* Giao diện Nhập liệu */
    .postbox-quick { padding: 30px; border: 3px solid #27ae60; max-width: 800px; background: #fff; margin: 0 auto; border-radius: 12px; transition: 0.3s; }
    .mode-roi-border { border-color: #d35400 !important; }
    .mode-selector { display: flex; margin-bottom: 25px; background: #f1f1f1; border-radius: 10px; padding: 5px; gap: 5px; }
    .mode-option { flex: 1; text-align: center; padding: 15px; cursor: pointer; font-weight: bold; border-radius: 8px; transition: 0.3s; color: #666; }
    .mode-option.active-cap { background: #27ae60; color: #fff; }
    .mode-option.active-roi { background: #d35400; color: #fff; }
    .input-style { font-size: 20px; height: 50px; width: 100%; border: 1px solid #ddd; padding: 0 15px; border-radius: 8px; }
    #btn-submit-action { width: 100%; height: 70px; font-size: 20px; color: #fff; border: none; border-radius: 10px; cursor: pointer; font-weight: bold; margin-top: 20px; }
    .bg-cap { background: #27ae60; }
    .bg-roi { background: #d35400; }
    .button-disabled { opacity: 0.2; cursor: not-allowed !important; filter: grayscale(1); }

    /* Thanh lọc danh sách */
    .table-filter-bar { display: flex; gap: 10px; margin-bottom: 20px; align-items: center; padding: 15px; background: #f6f7f7; border: 1px solid #ccd0d4; border-radius: 8px; }
    .table-filter-bar select { height: 35px; border-radius: 4px; border: 1px solid #ccd0d4; }
    .table-container-custom { margin-bottom: 40px; border: 1px solid #ddd; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
    .table-header-custom { padding: 15px; font-weight: bold; font-size: 16px; display: flex; align-items: center; gap: 10px; }
    .col-check { width: 30px !important; text-align: center !important; }
    .bulk-action-bar { display: none; background: #fffbe6; border: 1px solid #ffe58f; padding: 12px 20px; margin-bottom: 15px; border-radius: 8px; align-items: center; gap: 15px; position: sticky; top: 32px; z-index: 100; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
    /* Thanh công cụ hành động hàng loạt */
    .bulk-action-bar { 
        display: none; /* Mặc định ẩn */
        background: #fffbe6; 
        border: 2px solid #ffe58f; 
        padding: 15px 25px; 
        margin-bottom: 20px; 
        border-radius: 12px; 
        align-items: center; 
        gap: 20px; 
        position: sticky; 
        top: 32px; 
        z-index: 999; 
        box-shadow: 0 4px 15px rgba(0,0,0,0.1); 
    }
    .bulk-action-bar span { font-weight: bold; color: #856404; font-size: 16px; }
    .btn-bulk { padding: 8px 18px; border-radius: 6px; border: none; cursor: pointer; font-weight: bold; font-size: 14px; transition: 0.2s; }
    .btn-bulk-confirm { background: #1d39c4; color: #fff; }
    .btn-bulk-confirm:hover { background: #002766; }
    .btn-bulk-delete { background: #ff4d4f; color: #fff; }
    .btn-bulk-delete:hover { background: #a8071a; }
    .btn-bulk { padding: 6px 12px; border-radius: 4px; border: none; cursor: pointer; font-weight: bold; font-size: 13px; display: flex; align-items: center; gap: 5px; }
    .btn-bulk-confirm { background: #1d39c4; color: #fff; }
    .btn-bulk-confirm:hover { background: #2f54eb; }
    .btn-bulk-delete { background: #ff4d4f; color: #fff; }
    .btn-bulk-delete:hover { background: #ff7875; }
    /* Kiểu hiển thị cho hàng đang chờ duyệt */
    .row-waiting {
        background-color: #fff1f0 !important; /* Màu nền đỏ hồng cực nhạt */
    }
    .row-waiting td {
        border-bottom: 1px solid #ffa39e !important;
    }
    /* Thêm biểu tượng nhấp nháy nhẹ ở cột số đăng ký để gây chú ý */
    .row-waiting td:nth-child(2)::before {
        content: "📡 ";
        animation: blink-animation 1.5s steps(5, start) infinite;
    }
    @keyframes blink-animation {
        to { visibility: hidden; }
    }
    .blink-orange { animation: blink-bg 1.2s infinite; }
@keyframes blink-bg {
    0% { background-color: #fa8c16; box-shadow: 0 0 0px #fa8c16; }
    50% { background-color: #ffd666; box-shadow: 0 0 10px #fa8c16; }
    100% { background-color: #fa8c16; box-shadow: 0 0 0px #fa8c16; }
}
</style>

<div class="wrap">
    <h1>⚓ Sổ Nhật ký Cập - Rời cảng</h1>
    
<div class="qlslts-global-notices" style="margin-top: 20px;">
    
    <?php if (isset($vessels_waiting_arrival) && $vessels_waiting_arrival > 0) : ?>
        <div class="notice-arrival" style="background: #e6f7ff; border-left: 5px solid #1890ff; padding: 15px 20px; margin-bottom: 10px; border-radius: 4px; display: flex; align-items: center; gap: 15px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
            <span style="font-size: 24px;">📡</span>
            <div style="color: #0050b3; font-size: 15px; font-weight: 500;">
                Thông báo: Hiện đang có <strong><?php echo number_format($vessels_waiting_arrival); ?></strong> tàu cá đã báo cập cảng nhưng <strong>chưa được phê duyệt</strong> cập cảng.
            </div>
        </div>
    <?php endif; ?>

    <?php if (isset($vessels_in_port) && $vessels_in_port > 0) : ?>
        <div class="notice-departure" style="background: #fffbe6; border-left: 5px solid #faad14; padding: 15px 20px; margin-bottom: 10px; border-radius: 4px; display: flex; align-items: center; gap: 15px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
            <span style="font-size: 24px;">🚢</span>
            <div style="color: #856404; font-size: 15px; font-weight: 500;">
                Lưu ý: Hiện đang có <strong><?php echo number_format($vessels_in_port); ?></strong> tàu cá đã cập cảng nhưng <strong>chưa được duyệt</strong> làm rời cảng. Vui lòng kiểm tra và xử lý!
            </div>
        </div>
    <?php endif; ?>

</div>

<script>
    // Truyền biến phân quyền từ PHP sang Javascript
    var userCanBypass48h = <?php echo ($user_can_delete) ? 'true' : 'false'; ?>;
</script>
    <form method="get" class="global-date-filter">
        <input type="hidden" name="page" value="qlslts-nhat-ky-tabs">
        <input type="hidden" name="tab" value="list">
        <strong>📅 Thời gian:</strong>
        <input type="date" name="from" value="<?php echo esc_attr($from_date); ?>">
        <strong>đến</strong>
        <input type="date" name="to" value="<?php echo esc_attr($to_date); ?>">
        <button type="submit" class="button button-primary">Lấy dữ liệu</button>
        <?php if ( isset($user_can_export) && $user_can_export ) : ?>
    <?php
$export_url = add_query_arg(
    [
        'action'   => 'export_excel19',
        'from'     => $from_date,
        'to'       => $to_date,
        'port_id'  => $filter_port_id,
        '_wpnonce' => wp_create_nonce('qlslts_export_excel'),
    ],
    admin_url('admin-post.php')
);
?>

<a
    id="btn-export-excel-19"
    href="<?php echo esc_url( $export_url ); ?>"
    class="button"
    style="background:#217346;color:#fff;border-color:#1e6a41;margin-left:5px;"
>
    <span class="dashicons dashicons-media-spreadsheet"></span>
    Xuất báo cáo
</a>

<?php endif; ?>


    </form>

    <div class="tt81-quota-bar" style="background: #fff; border: 1px solid #ccd0d4; padding: 15px; border-radius: 8px; margin-bottom: 20px; display: flex; align-items: center; gap: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
    <strong style="color: #2c3e50;"><span style="font-size: 18px;">📊</span> CHỈ TIÊU KIỂM TRA (TT 81/2025):</strong>
    <?php foreach($stats_81 as $k => $v): 
        $cat = QLSLTS_Reports_Query::get_tt81_category_info(($k=='24m'?24:0), ($k=='ca_ngu'?'cá ngừ':($k=='luoi_keo'?'lưới kéo':'')));
        $is_ok = !$v['missing'];
    ?>
    <div style="background: <?php echo $is_ok ? '#f6ffed' : '#fff1f0'; ?>; border: 1px solid <?php echo $is_ok ? '#b7eb8f' : '#ffccc7'; ?>; padding: 5px 12px; border-radius: 20px; font-size: 12px;">
        <b style="color: <?php echo $cat['color']; ?>;"><?php echo $cat['label']; ?>:</b> 
        <span style="font-weight: bold; color: <?php echo $is_ok ? '#52c41a' : '#f5222d'; ?>;">
            <?php echo $v['done']; ?>/<?php echo $v['total']; ?> (<?php echo $v['rate']; ?>%)
        </span>
        <small style="color: #8c8c8c;"> / Min: <?php echo $v['target']; ?>%</small>
    </div>
    <?php endforeach; ?>
</div>

<div class="qlslts-dash-grid">
        <div class="stat-card" style="border-bottom-color: #72777c;">
            <h3><?php echo number_format($summary['tong_cap']); ?></h3>
            <p>Tổng báo cập</p>
        </div>
        <div class="stat-card" style="border-bottom-color: #2271b1;">
            <h3 style="color:#2271b1;"><?php echo number_format($summary['tong_co_sl']); ?></h3>
            <p>Báo cập có SL</p>
        </div>
        <div class="stat-card" style="border-bottom-color: #e67e22;">
            <h3 style="color:#e67e22;"><?php echo number_format($summary['tong_khong_sl']); ?></h3>
            <p>Báo cập không SL</p>
        </div>
        <div class="stat-card alert" style="border-bottom-color: #d32f2f;">
            <h3 style="color:#d32f2f;"><?php echo number_format($vessels_in_port); ?></h3>
            <p>Đang ở cảng</p>
        </div>

        <div class="stat-card" style="border-bottom-color: #0088cc; background: #f0faff;">
            <h3 style="color:#0088cc;"><?php echo number_format($summary['tong_cap_tt']); ?></h3>
            <p><strong>Cập thực tế</strong></p>
        </div>
        <div class="stat-card" style="border-bottom-color: #27ae60; background: #f6ffed;">
            <h3 style="color:#27ae60;"><?php echo number_format($summary['tong_cap_tt_co_sl']); ?></h3>
            <p><strong>Cập thực tế có sản lượng</strong></p>
        </div>
        <div class="stat-card" style="border-bottom-color: #8c8c8c; background: #f9f9f9;">
            <h3 style="color:#595959;"><?php echo number_format($summary['tong_cap_tt_khong_sl']); ?></h3>
            <p><strong>Cập thực tế không có sản lượng</strong></p>
        </div>
        <div class="stat-card" style="border-bottom-color: #d35400;">
            <h3 style="color:#d35400;"><?php echo number_format($summary['tong_roi']); ?></h3>
            <p>Tổng Rời</p>
        </div>
    </div>

    <hr>
    <div class="table-list-section" style="margin-top: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; background: #fff; padding: 15px; border: 1px solid #ccd0d4; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
            <h2 style="margin: 0; color: #23282d;">📊 THEO DÕI & THỐNG KÊ CHI TIẾT</h2>
            
            <?php 
            $u_obj = wp_get_current_user();
            $can_select_port = count(array_intersect(['administrator', 'giam_doc', 'pho_giam_doc', 'quan_ly_cang'], (array)$u_obj->roles)) > 0 || current_user_can('qlslts_supervisor');

            if ( $can_select_port ) : 
                $all_ports = get_terms(['taxonomy' => 'cang_ca', 'hide_empty' => false]);
            ?>
                <div class="admin-port-selector">
                    <strong style="color: #1d2327;">⚓ Xem theo Cảng: </strong>
                    <select id="select-port-filter" style="min-width: 220px; height: 35px; border-radius: 4px; font-weight: bold; border: 1px solid #2271b1;">
                        <option value="0">-- Tất cả cảng cá --</option>
                        <?php foreach ($all_ports as $p): ?>
                            <option value="<?php echo $p->term_id; ?>" <?php selected($filter_port_id, $p->term_id); ?>>
                                <?php echo $p->name; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <script>
                    jQuery('#select-port-filter').on('change', function() {
                        var url = new URL(window.location.href);
                        url.searchParams.set('port_id', this.value);
                        window.location.href = url.href;
                    });
                </script>
            <?php endif; ?>
        </div>
            <div class="tab-content-box">
                <div class="table-filter-bar">
                    <strong>🔍 Bộ lọc:</strong>
                    <select id="f-nhom">
                        <option value="">-- Nhóm chiều dài --</option>
                        <option value="Từ 6m đến dưới 12m">6m - dưới 12m</option>
                        <option value="Từ 12m đến dưới 15m">12m - dưới 15m</option>
                        <option value="Từ 15m đến dưới 24m">15m - dưới 24m</option>
                        <option value="Từ 24m trở lên">Trên 24m</option>
                    </select>
                    <select id="f-mucdich">
                        <option value="">-- Mục đích --</option>
                        <option value="boc_do">Bốc dỡ thủy sản</option>
                        <option value="lay_nguyen_lieu">Lấy nguyên liệu</option>
                        <option value="mua_nhien_lieu">Nhu yếu phẩm</option>
                        <option value="tranh_tru">Tránh trú bão</option>
                        <option value="sua_chua">Sửa chữa</option>
                    </select>
                    <select id="f-trangthai">
    <option value="all">-- Tất cả trạng thái --</option>
    <option value="announced">📡 Chỉ tàu BÁO CẬP (Chờ xác nhận)</option>
    <option value="confirmed">⚓ Chỉ tàu CẬP TT </option>
    <option value="departed">🚩 Chỉ tàu đã RỜI CẢNG</option>
</select>
                </div>

                <div id="bulk-bar" class="bulk-action-bar">
    <span>🚀 Đã chọn <span id="selected-count" style="color: #d32f2f; font-size: 20px;">0</span> tàu:</span>
    
    <button type="button" class="btn-bulk btn-bulk-confirm" id="do-bulk-confirm">
        ⚓ XÁC NHẬN CẬP TT HÀNG LOẠT
    </button>
    
    <button type="button" class="btn-bulk btn-bulk-delete" id="do-bulk-delete" style="margin-left: 10px;">
        🗑️ XÓA BẢN GHI ĐÃ CHỌN
    </button>
    <button type="button" class="btn-bulk" id="do-bulk-export-selected" name="export_selected" style="background: #217346; color: #fff; margin-left: 10px;">
    📥 XUẤT EXCEL TÀU ĐÃ CHỌN
</button>
    <button type="button" onclick="jQuery('.vessel-checkbox, .select-all').prop('checked', false); jQuery('#bulk-bar').hide();" style="background:none; border:none; color:#999; cursor:pointer; text-decoration:underline; margin-left: auto;">Hủy chọn</button>
</div>

                <div id="container-in-port" class="table-container-custom" style="border-color: #27ae60;">
                    <div class="table-header-custom" style="background: #e6fffa; color: #155724;">📡 THÔNG TIN TÀU CẬP CẢNG</div>
                    <div style="padding: 15px;">
                        <table class="display widefat striped table-dieudo-v2" id="table-in-port">
                            <thead>
    <tr>
        <th class="col-check no-sort"><input type="checkbox" class="select-all" data-target="table-in-port"></th>
        <th>Số đăng ký</th>
        <?php if ($can_select_port) echo '<th>Cảng cá</th>'; ?>
<th style="text-align:center;">Tỉ lệ kiểm tra</th>
<th style="text-align:center; min-width: 100px;">SL dự kiến (tấn)</th>
                                    <th style="text-align:center; min-width: 120px;">Hình thức báo</th>
                                    <th>Nhóm</th>
                                    <th>Mục đích</th>
                                    <th style="text-align:center;">Giờ dự kiến cập</th>
                                    <th style="text-align:center;">Giờ cập thực tế</th>
                                    <th style="text-align:center;">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($logs as $log) : 
    // Logic: Chỉ hiện những lượt tàu có hoạt động Cập cảng (bao gồm cả đã rời hoặc chưa rời)
    if (!empty($log['tg_cap_tt']) || !empty($log['tg_bao_cap']) || !empty($log['tg_bao'])) : ?>
    <?php 
    // Xác định trạng thái chính xác của dòng
    $row_status = 'announced'; // Mặc định là mới Báo cập
    if (!empty($log['tg_cap_tt'])) {
        $row_status = 'confirmed'; // Đã xác nhận Cập thực tế
    }
?>
<tr class="<?php echo empty($log['tg_cap_tt']) ? 'row-waiting' : ''; ?>" 
    data-nhom="<?php echo esc_attr($log['nhom']); ?>" 
    data-mucdich="<?php echo esc_attr($log['muc_dich']); ?>" 
    data-status="<?php echo $row_status; ?>">
    <td class="col-check"><input type="checkbox" class="vessel-checkbox" value="<?php echo $log['ID']; ?>"></td>
    <td><strong style="color:#2271b1;"><?php echo esc_html($log['so_dang_ky']); ?></strong></td>
    <?php if ($can_select_port) : 
    $p_id = get_post_meta($log['ID'], '_nk_port_id', true);
    $p_term = get_term($p_id, 'cang_ca');
?>
    <td><span style="font-size:11px; color:#64748b;">⚓ <?php echo ($p_term && !is_wp_error($p_term)) ? $p_term->name : '---'; ?></span></td>
<?php endif; ?>
    <td style="text-align:center;">
    <?php
        $v_info = $wpdb->get_row($wpdb->prepare("SELECT chieu_dai_tau, nghe_chinh FROM {$wpdb->prefix}qlslts_tau_ca WHERE so_dang_ky = %s", $log['so_dang_ky']));
        $c_length = $v_info ? $v_info->chieu_dai_tau : get_post_meta($log['ID'], '_nk_chieu_dai_tau', true);
        $c_trade  = $v_info ? $v_info->nghe_chinh : '';
        $cat_res  = QLSLTS_Reports_Query::get_tt81_category_info($c_length, $c_trade);
        $current_stats = $stats_81[$cat_res['key']];
        if ($cat_res['target'] === 100) {
            echo '<span style="background:#f5222d; color:#fff; padding:3px 8px; border-radius:4px; font-size:10px; font-weight:bold;">BẮT BUỘC</span>';
        } elseif ($current_stats['missing']) {
            echo '<span class="blink-orange" style="background:#fa8c16; color:#fff; padding:3px 8px; border-radius:4px; font-size:10px; font-weight:bold;">ƯU TIÊN</span>';
        } else {
            echo '<span style="background:#52c41a; color:#fff; padding:3px 8px; border-radius:4px; font-size:10px; font-weight:bold;">ĐÃ ĐẠT</span>';
        }
    ?>
    </td>
<td style="text-align:center; font-weight:bold; color:#d32f2f;">
    <?php echo get_post_meta($log['ID'], '_nk_san_luong_du_kien', true) ?: '0'; ?>
    </td>

    <td style="text-align:center; font-size: 12px;">
<?php echo get_post_meta($log['ID'], '_nk_hinh_thuc_bao', true) ?: '---'; ?>
</td>
        <td><small><?php echo esc_html($log['nhom']); ?></small></td>
        <td><?php  
            $m = $log['muc_dich'];
            if($m === 'boc_do') echo '📦 Bốc dỡ';
            elseif($m === 'lay_nguyen_lieu') echo '⚓ Lấy NL';
            else echo 'Khác';
        ?></td>
        <td style="text-align:center; font-size: 11px;"><?php echo !empty($log['tg_bao_cap']) ? date('H:i d/m/Y', strtotime($log['tg_bao_cap'])) : ( !empty($log['tg_bao']) ? date('H:i d/m/Y', strtotime($log['tg_bao'])) : '---' ); ?></td>
        <td style="text-align:center; min-width: 160px; vertical-align: middle;">
            <?php if (!empty($log['tg_cap_tt'])) : ?>
                <div style="background: #f6ffed; border: 1px solid #b7eb8f; padding: 4px; border-radius: 6px; margin-bottom: 5px;">
                    <span style="color: #27ae60; font-weight: bold; font-size: 12px; display: block; white-space: nowrap;">✅ <?php echo date('H:i d/m/Y', strtotime($log['tg_cap_tt'])); ?></span>
                </div>
                <a href="javascript:void(0)" class="btn-edit-manual" data-id="<?php echo $log['ID']; ?>" data-sdk="<?php echo $log['so_dang_ky']; ?>" data-type="cap" data-current="<?php echo date('Y-m-d\TH:i', strtotime($log['tg_cap_tt'])); ?>" style="font-size: 10px; color: #1d39c4; text-decoration: none; opacity: 0.8;">[🖊️ Sửa giờ]</a>
            <?php else : ?>
                <button class="button button-small btn-confirm-actual" data-id="<?php echo $log['ID']; ?>" data-sdk="<?php echo $log['so_dang_ky']; ?>" 
                data-type="cap" style="background: #f0f5ff; color: #1d39c4; border-color: #adc6ff; font-weight: bold; padding: 2px 10px; margin-bottom: 5px; display: inline-block; width: auto;">⚓ Duyệt cập cảng</button>
            <?php endif; ?>
        </td>
        <td style="text-align:center;">
    <?php if (empty($log['last_roi'])) : 
        // Logic: Nếu trường tg_cap_tt trống (chưa xác nhận cập), biến này sẽ là false
        $is_confirmed = !empty($log['tg_cap_tt']); 
    ?>
        <button class="button button-primary btn-confirm-actual <?php echo !$is_confirmed ? 'button-disabled' : ''; ?>" 
        data-id="<?php echo $log['ID']; ?>" 
        data-sdk="<?php echo $log['so_dang_ky']; ?>" 
        data-type="roi" 
        data-tgcap="<?php echo !empty($log['tg_cap_tt']) ? $log['tg_cap_tt'] : ''; ?>"
        style="background: #d35400;"
        <?php echo !$is_confirmed ? 'disabled' : ''; ?>>
    🚀 Làm Rời
</button>
    <?php else : ?>
        <span style="color: #666; font-weight: bold; background: #f5f5f5; padding: 5px 10px; border-radius: 4px; border: 1px solid #ddd; font-size: 11px; display: inline-block;">✅ Đã rời</span>
    <?php endif; ?>

    <?php if ($user_can_delete) : ?>
        <button class="button btn-admin-delete" data-id="<?php echo $log['ID']; ?>" data-sdk="<?php echo $log['so_dang_ky']; ?>" style="color:red; margin-left:5px;">🗑️</button>
    <?php endif; ?>
</td>
    </tr>
<?php endif; endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div id="container-departed" class="table-container-custom" style="border-color: #d35400;">
                    <div class="table-header-custom" style="background: #fff7e6; color: #856404;">🚩 THỐNG TIN TÀU RỜI CẢNG</div>
                    <div style="padding: 15px;">
                        <table class="display widefat striped table-dieudo-v2" id="table-departed">
    <thead>
        <tr>
            <th class="col-check no-sort"><input type="checkbox" class="select-all" data-target="table-departed"></th>
            <th>Số đăng ký</th>
            <?php if ($can_select_port) echo '<th>Cảng cá</th>'; ?>
                                    <th style="text-align:center; min-width: 120px;">Hình thức báo</th>
                                    <th>Nhóm</th>
                                    <th style="text-align:center;">Giờ cập thực tế</th>
                                    <th style="text-align:center;">Giờ dự kiến rời</th>
                                    <th style="text-align:center;">Giờ rời thực tế</th>
                                    <th style="text-align:center;">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($logs as $log) : if (!empty($log['last_roi']) || !empty($log['tg_bao_roi'])) : ?>
                                    <tr data-nhom="<?php echo esc_attr($log['nhom']); ?>" data-mucdich="<?php echo esc_attr($log['muc_dich']); ?>">
    <td class="col-check"><input type="checkbox" class="vessel-checkbox" value="<?php echo $log['ID']; ?>"></td>
    <td><strong><?php echo esc_html($log['so_dang_ky']); ?></strong></td>
    <?php if ($can_select_port) : 
    $p_id = get_post_meta($log['ID'], '_nk_port_id', true);
    $p_term = get_term($p_id, 'cang_ca');
?>
    <td><span style="font-size:11px; color:#64748b;">⚓ <?php echo ($p_term && !is_wp_error($p_term)) ? $p_term->name : '---'; ?></span></td>
<?php endif; ?>
    <td style="text-align:center; font-size: 12px;">
<?php echo !empty($log['hinh_thuc_bao']) ? esc_html($log['hinh_thuc_bao']) : '---'; ?>
</td>
                                        <td><small><?php echo esc_html($log['nhom']); ?></small></td>
                                        <td style="text-align:center; font-size: 10.5px; white-space: nowrap;"><?php echo !empty($log['tg_cap_tt']) ? date('H:i d/m/Y', strtotime($log['tg_cap_tt'])) : '---'; ?></td>
                                        <td style="text-align:center; font-size: 10.5px; white-space: nowrap;"><?php echo !empty($log['tg_bao_roi']) ? date('H:i d/m/Y', strtotime($log['tg_bao_roi'])) : '---'; ?></td>
                                        <td style="text-align:center; min-width: 160px; vertical-align: middle;">
    <?php if (!empty($log['tg_roi_tt'])) : ?>
        <div style="background: #f6ffed; border: 1px solid #b7eb8f; padding: 4px; border-radius: 6px; margin-bottom: 5px;">
            <span style="color: #27ae60; font-weight: bold; font-size: 12px; display: block; white-space: nowrap;">
                🚀 ✅ <?php echo date('H:i d/m/Y', strtotime($log['tg_roi_tt'])); ?>
            </span>
        </div>
        <a href="javascript:void(0)" class="btn-edit-manual" data-id="<?php echo $log['ID']; ?>" data-sdk="<?php echo $log['so_dang_ky']; ?>" data-type="roi" data-current="<?php echo date('Y-m-d\TH:i', strtotime($log['tg_roi_tt'])); ?>" style="font-size: 10px; color: #1d39c4;">[🖊️ Sửa giờ]</a>

    <?php elseif (!empty($log['tg_bao_roi'])) : ?>
        <button class="button button-primary btn-confirm-actual" 
                data-id="<?php echo $log['ID']; ?>" 
                data-sdk="<?php echo $log['so_dang_ky']; ?>" 
                data-type="roi" 
                style="background: #217346; border-color: #1e6a41; font-weight: bold; width: 100%;">
            ⚓ DUYỆT RỜI CẢNG
        </button>
        <span style="display:block; color:#d35400; font-size:10px; margin-top:4px; font-weight:bold;">⚠️ Chờ xác nhận xuất bến</span>

    <?php else : ?>
        <span style="color:#ccc;">---</span>
    <?php endif; ?>
</td>
                                        <td style="text-align:center;">
            <?php 
            // KIỂM TRA ID CHẶT CHẼ: Dù dữ liệu khác trống, ID vẫn phải tồn tại
            $id_to_delete = 0;
// Thử tìm ID qua tất cả các khóa có thể có từ Query Engine
if (!empty($log['ID'])) {
    $id_to_delete = intval($log['ID']);
} elseif (!empty($log['post_id'])) {
    $id_to_delete = intval($log['post_id']);
} elseif (!empty($log['id'])) {
    $id_to_delete = intval($log['id']);
}

// Nếu vẫn không thấy, thử lấy từ ID của bản ghi Cập tương ứng (nếu Query có trả về)
if ($id_to_delete === 0 && !empty($log['cap_id'])) {
    $id_to_delete = intval($log['cap_id']);
}

            if ($user_can_delete && $id_to_delete > 0) : ?>
    <button class="button btn-admin-delete" 
            data-id="<?php echo $id_to_delete; ?>" 
            data-sdk="<?php echo esc_attr($log['so_dang_ky'] ?: 'Tàu không tên'); ?>" 
            style="color:red; font-weight: bold; border: 1px solid #ffa39e;">
        🗑️ Xóa
    </button>
<?php else : ?>
    <span title="Dòng này thiếu ID bản ghi (ID hiện có: <?php echo $id_to_delete; ?>). Hãy kiểm tra File 10." style="cursor:help; color: #d32f2f;">⚠️ lỗi ID</span>
<?php endif; ?>
        </td>
                                    </tr>
                                <?php endif; endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
    </div>
</div>
<div id="modal-arrival-check" style="display:none; position:fixed; z-index:999999; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.8); align-items:center; justify-content:center;">
    <div style="background:#fff; padding:25px; border-radius:12px; width:90%; max-width:400px; box-shadow:0 10px 40px rgba(0,0,0,0.5); font-family: sans-serif;">
        <h3 style="margin-top:0; color:#1d39c4; border-bottom:2px solid #eee; padding-bottom:10px;">⚓ KIỂM TRA TÀU CẬP CẢNG</h3>
        <p style="font-weight:bold; color:#d32f2f;">Tàu: <span id="popup-vessel-sdk"></span></p>
        
        <div style="margin-bottom:15px;">
            <label style="display:block; font-weight:bold; margin-bottom:5px; font-size:13px;">⚠️ Danh sách tàu cá IUU:</label>
            <select id="pop-iuu-list" style="width:100%; height:40px; border-radius:5px; border:1px solid #ccc;">
                <option value="Không">Không</option>
                <option value="Có">Có</option>
            </select>
        </div>

        <div style="margin-bottom:15px;">
            <label style="display:block; font-weight:bold; margin-bottom:5px; font-size:13px;">📡 Kiểm tra dữ liệu GSHT:</label>
            <select id="pop-vms-check" style="width:100%; height:40px; border-radius:5px; border:1px solid #ccc;">
                <option value="Đã KT">Đã KT</option>
                <option value="Chưa KT">Chưa KT</option>
            </select>
        </div>

        <div style="margin-bottom:15px;">
            <label style="display:block; font-weight:bold; margin-bottom:5px; font-size:13px;">📝 Kiểm tra NKKT:</label>
            <select id="pop-logbook-check" style="width:100%; height:40px; border-radius:5px; border:1px solid #ccc;">
                <option value="Có">Có</option>
                <option value="Không">Không</option>
            </select>
        </div>

        <div style="display:flex; gap:10px; margin-top:25px;">
            <button type="button" id="btn-popup-cancel" style="flex:1; padding:12px; border-radius:6px; border:1px solid #ccc; cursor:pointer;">HỦY</button>
            <button type="button" id="btn-popup-confirm" style="flex:2; padding:12px; border-radius:6px; background:#1d39c4; color:#fff; border:none; font-weight:bold; cursor:pointer;">XÁC NHẬN DUYỆT</button>
        </div>
    </div>
</div>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script>
jQuery(document).ready(function($) {
    var currentMode = 'cap';

    // 1. KHỞI TẠO DATA TABLES VÀ TÌM KIẾM NHANH (Bản nâng cao)
var tables = $('.table-dieudo-v2').DataTable({
        "language": { "sSearch": "🔍 Tìm tàu:", "oPaginate": { "sNext": "Sau", "sPrevious": "Trước" } },
        "pageLength": 10,
        "ordering": true,
        "columnDefs": [
            { "orderable": false, "targets": 0 }, 
            { "orderable": false, "targets": -1 } 
        ],
        // --- THAY ĐỔI QUAN TRỌNG TẠI ĐÂY ---
        "order": [], // Xóa bỏ việc ép sắp xếp theo số đăng ký, giữ nguyên thứ tự ưu tiên từ PHP
        "stateSave": false // Tạm thời tắt lưu trạng thái để tránh trình duyệt ghi nhớ kiểu sắp xếp cũ của bạn
    });

    // --- LOGIC XỬ LÝ HÀNG LOẠT (ĐÃ KÍCH HOẠT) ---
    function updateBulkBar() {
        var selectedIds = [];
        jQuery('.vessel-checkbox:checked').each(function() {
            selectedIds.push(jQuery(this).val());
        });

        if (selectedIds.length > 0) {
            jQuery('#selected-count').text(selectedIds.length);
            // Ép hiển thị bằng CSS flex
            jQuery('#bulk-bar').attr('style', 'display: flex !important;');
        } else {
            jQuery('#bulk-bar').attr('style', 'display: none !important;');
        }
    }

    // Sự kiện Chọn tất cả
    $(document).on('change', '.select-all', function() {
        var targetTableId = $(this).data('target');
        var isChecked = $(this).is(':checked');
        $('#' + targetTableId + ' .vessel-checkbox').prop('checked', isChecked);
        updateBulkBar();
    });

    // Sự kiện Tích chọn từng dòng
    $(document).on('change', '.vessel-checkbox', function() {
        updateBulkBar();
        if (!$(this).is(':checked')) {
            $(this).closest('table').find('.select-all').prop('checked', false);
        }
    });
    
    // Nút Xác nhận hàng loạt
    $('#do-bulk-confirm').on('click', function() {
        var ids = [];
        $('.vessel-checkbox:checked').each(function() { ids.push($(this).val()); });
        if (ids.length === 0) return;
        if (!confirm('Xác nhận CẬP THỰC TẾ cho ' + ids.length + ' tàu đã chọn?')) return;

        var $btn = $(this);
        $btn.prop('disabled', true).text('⏳ Đang xử lý...');
        $.post(ajaxurl, {
            action: 'qlslts_bulk_action_cap_roi',
            security: '<?php echo wp_create_nonce("qlslts_nhat_ky_nonce"); ?>',
            task: 'confirm_actual',
            post_ids: ids
        }, function(res) {
            if (res.success) {
    // 1. Xóa trắng các ô nhập liệu văn bản và số
    $('#quick-sdk, #quick-chieu-dai, #sl-du-kien').val('');
    
    // 2. Đưa các ô chọn (Mục đích, Hình thức, ETA) về giá trị mặc định đầu tiên
    $('#quick-muc-dich, #hinh-thuc-bao, #quick-eta').prop('selectedIndex', 0);
    
    // 3. Khóa lại nút bấm và đưa về trạng thái chờ
    $('#btn-submit-action').addClass('button-disabled').prop('disabled', true);
    
    // 4. Tải lại trang để cập nhật bảng thống kê bên dưới
    location.reload();
} 
            else { alert(res.data); $btn.prop('disabled', false).text('⚓ XÁC NHẬN CẬP TT HÀNG LOẠT'); }
        });
    });

    // Nút Xóa hàng loạt
    $('#do-bulk-delete').on('click', function() {
        var ids = [];
        $('.vessel-checkbox:checked').each(function() { ids.push($(this).val()); });
        if (ids.length === 0) return;
        if (!confirm('⚠️ CẢNH BÁO: Xóa vĩnh viễn ' + ids.length + ' bản ghi đã chọn?')) return;

        var $btn = $(this);
        $btn.prop('disabled', true).text('⏳ Đang xóa...');
        $.post(ajaxurl, {
            action: 'qlslts_bulk_action_cap_roi',
            security: '<?php echo wp_create_nonce("qlslts_nhat_ky_nonce"); ?>',
            task: 'delete_bulk',
            post_ids: ids
        }, function(res) {
            if (res.success) { location.reload(); } else { alert(res.data); $btn.prop('disabled', false).text('🗑️ Xóa hàng loạt'); }
        });
    });

    // 2. LOGIC BỘ LỌC TÙY CHỈNH (Tách bạch Báo cập và Cập TT)
    $('#f-nhom, #f-mucdich, #f-trangthai').on('change', function() {
        var nhom = $('#f-nhom').val();
        var muc = $('#f-mucdich').val();
        var status = $('#f-trangthai').val();

        // Quản lý hiển thị Bảng (Container)
        if(status === 'departed') {
            $('#container-in-port').hide(); $('#container-departed').show();
        } else if (status === 'announced' || status === 'confirmed') {
            $('#container-in-port').show(); $('#container-departed').hide();
        } else {
            // Trường hợp chọn "Tất cả"
            $('#container-in-port, #container-departed').show();
        }

        // Lọc chi tiết từng dòng trong bảng
        $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
            var row = $(settings.aoData[dataIndex].nTr);
            var rowNhom = row.attr('data-nhom');
            var rowMuc = row.attr('data-mucdich');
            var rowStatus = row.attr('data-status');

            // 1. Kiểm tra Nhóm & Mục đích
            var matchNhom = (nhom === "" || rowNhom === nhom);
            var matchMuc = (muc === "" || rowMuc === muc);
            
            // 2. Kiểm tra Trạng thái (Quan trọng)
            var matchStatus = false;
            if (status === "all") {
                matchStatus = true;
            } else if (status === "departed") {
                // Nếu đang ở bảng "Đã rời" thì bản thân bảng đã lọc rồi, trả về true
                matchStatus = true; 
            } else {
                // Lọc chính xác nhãn announced hoặc confirmed
                matchStatus = (rowStatus === status);
            }

            return (matchNhom && matchMuc && matchStatus);
        });

        tables.draw();
        $.fn.dataTable.ext.search.pop(); 
    });

    // ================================================================
    // 3. LOGIC CHUYỂN TAB (SỬA LỖI ĐÓNG BĂNG & ĐỒNG BỘ 7 TRƯỜNG)
    // ================================================================
    function switchTab(mode) {
        currentMode = mode;
        
        if (mode === 'cap') {
            // Cấu hình khi chọn Tab CẬP (VÀO CẢNG)
            $('#tab-cap-admin').addClass('active-cap');
            $('#tab-roi-admin').removeClass('active-roi');
            $('#main-box-admin').removeClass('mode-roi-border');
            $('#lbl-thoi-gian-bao').text('GIỜ BÁO CẬP');
            $('#btn-submit-action').removeClass('bg-roi').addClass('bg-cap').text('NHẬN TIN BÁO CẬP CẢNG');
            
            // HIỆN các trường đặc thù của Cập: SL, ETA, Mục đích
            $('#group-sl-du-kien, #group-eta-admin, #row-muc-dich').show();
            isVesselValidForRoi = true; 
        } else {
            // Cấu hình khi chọn Tab RỜI (XUẤT BẾN)
            $('#tab-roi-admin').addClass('active-roi');
            $('#tab-cap-admin').removeClass('active-cap');
            $('#main-box-admin').addClass('mode-roi-border');
            $('#lbl-thoi-gian-bao').text('GIỜ BÁO RỜI');
            $('#btn-submit-action').removeClass('bg-cap').addClass('bg-roi').text('NHẬN TIN BÁO RỜI CẢNG');
            
            // ẨN các trường không cần thiết khi Rời
            $('#group-sl-du-kien, #group-eta-admin, #row-muc-dich').hide();
            isVesselValidForRoi = false; // Mặc định khóa nút để chờ kiểm tra tàu trong cảng
        }
        
        $('#vessel-warning-admin').hide();
        checkForm();
    }

    // Gán sự kiện click cho Tab
    $('#tab-cap-admin').on('click', function() { switchTab('cap'); });
    $('#tab-roi-admin').on('click', function() { switchTab('roi'); });
    // Xử lý khi thay đổi Mục đích nhập liệu
    $('#quick-muc-dich').on('change', function() {
        if (currentMode !== 'cap') return;
        
        var mucDich = $(this).val();
        if (mucDich === 'boc_do') {
            $('#sl-du-kien').prop('disabled', false).val(''); // Mở ô SL để nhập
        } else {
            $('#sl-du-kien').prop('disabled', true).val('0'); // Khóa và điền 0 cho mục đích khác
        }
        checkForm();
    });

    // --- CÁC HÀM PHỤ TRỢ KIỂM TRA FORM ---
    var isVesselValidForRoi = true;
    function checkForm() {
        var sdk = $('#quick-sdk').val().trim();
        var mucDich = $('#quick-muc-dich').val();
        var slValue = parseFloat($('#sl-du-kien').val());
        var $btn = $('#btn-submit-action');
        
        // Mặc định cho rằng Sản lượng hợp lệ
        var isSlValid = true; 

        // Ràng buộc: Nếu đang ở Tab Cập VÀ Mục đích là Bốc dỡ thủy sản
        if (currentMode === 'cap' && mucDich === 'boc_do') {
            // Nếu sản lượng không phải là số HOẶC nhỏ hơn hoặc bằng 0
            if (isNaN(slValue) || slValue <= 0) {
                isSlValid = false;
                $('#sl-du-kien').css('border', '2px solid #d32f2f'); // Hiện khung đỏ cảnh báo
            } else {
                $('#sl-du-kien').css('border', '1px solid #27ae60'); // Hiện khung xanh khi đã đúng
            }
        } else {
            // Nếu không phải bốc dỡ, bỏ khung cảnh báo
            $('#sl-du-kien').css('border', '1px solid #ddd'); 
        }

        // Điều kiện để bật nút: (SDK không trống) VÀ (Sản lượng hợp lệ) VÀ (Logic Cập/Rời thỏa mãn)
        if (sdk !== "" && isSlValid && (currentMode === 'cap' || isVesselValidForRoi)) {
            $btn.removeClass('button-disabled').prop('disabled', false);
        } else {
            $btn.addClass('button-disabled').prop('disabled', true);
        }
    }

    // Kiểm tra trùng lặp 24h và trạng thái tàu ngay khi nhập xong SDK
    $('#quick-sdk').on('blur change', function() {
        var sdk = $(this).val().trim();
        if (sdk === "") return;

        var $warningBox = $('#vessel-warning-admin');
        $warningBox.hide().text(''); // Ẩn và xóa thông báo cũ

        // 1. Kiểm tra trùng lặp 24 giờ
        $.post(ajaxurl, {
            action: 'qlslts_check_24h_duplicate',
            security: qlslts_nhat_ky_vars.nonce,
            so_dang_ky: sdk,
            loai_thao_tac: currentMode
        }, function(res) {
            if (!res.success) {
                $warningBox.html('⚠️ ' + res.data).fadeIn();
            } else {
                // 2. Nếu không trùng 24h, tiếp tục kiểm tra tàu có trong cảng không (nếu là Tab Rời)
                if (currentMode === 'roi') {
                    $.post(ajaxurl, {
                        action: 'qlslts_check_vessel_in_port',
                        security: qlslts_nhat_ky_vars.nonce,
                        so_dang_ky: sdk
                    }, function(res2) {
                        if (!res2.success) {
                            $warningBox.html('⚠️ ' + res2.data).fadeIn();
                            isVesselValidForRoi = false;
                        } else {
                            isVesselValidForRoi = true;
                        }
                        checkForm();
                    });
                }
            }
            checkForm();
        });
    });

    // Theo dõi thay đổi ở ô Số đăng ký, Ô Sản lượng và Ô Mục đích để kiểm tra Form
    $('#quick-sdk, #sl-du-kien, #quick-muc-dich').on('input change', checkForm);

    // ================================================================
    // 4. LƯU DỮ LIỆU NHẬP NHANH (GỬI ĐỦ 7 TRƯỜNG THÔNG TIN)
    // ================================================================
    $('#btn-submit-action').click(function() {
        if ($(this).hasClass('button-disabled')) return;
        var sdk = $('#quick-sdk').val().trim();
        var actionText = (currentMode === 'cap') ? 'CẬP CẢNG' : 'RỜI CẢNG';
        if (!confirm('Xác nhận tàu ' + sdk + ' ' + actionText + '?')) return;

        var $btn = $(this); $btn.prop('disabled', true).text('⏳ ĐANG LƯU...');
        
        // Tính toán giờ dự kiến (Giờ hiện tại + số phút ETA)
        var d = new Date(); d.setMinutes(d.getMinutes() + parseInt($('#quick-eta').val()));
        var pad = function(num) { return (num < 10 ? '0' : '') + num; };
        var timeStr = d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) + ' ' + pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':00';

        $.post(ajaxurl, {
            action: 'qlslts_quick_save_cap_roi',
            security: '<?php echo wp_create_nonce("qlslts_nhat_ky_nonce"); ?>',
            so_dang_ky: sdk,
            loai_thao_tac: currentMode,
            muc_dich: (currentMode === 'cap') ? $('#quick-muc-dich').val() : '',
            thoi_gian: timeStr,
            thoi_gian_bao: $('#quick-thoi-gian-bao').val(),
            chieu_dai: $('#quick-chieu-dai').val(),
            hinh_thuc_bao: $('#hinh-thuc-bao').val(),
            sl_du_kien: $('#sl-du-kien').val()
        }, function(res) {
            if (res.success) { 
                location.reload(); 
            } else { 
                alert(res.data); 
                $btn.prop('disabled', false).text('XÁC NHẬN ' + actionText); 
            }
        });
    });

    // ================================================================
    // 5. [THAY THẾ] XỬ LÝ XÁC NHẬN THỰC TẾ VÀ RÀNG BUỘC POPUP
    // ================================================================
    $(document).on('click', '.btn-confirm-actual', function(e) {
        e.preventDefault();
        var id = $(this).data('id'), 
            sdk = $(this).data('sdk'), 
            type = $(this).data('type'),
            tgCapRaw = $(this).data('tgcap');

        // LUỒNG 1: NẾU LÀ DUYỆT CẬP CẢNG -> HIỆN POPUP RÀNG BUỘC
        if (type === 'cap') {
            $('#popup-vessel-sdk').text(sdk);
            $('#modal-arrival-check').data('id', id).data('sdk', sdk).attr('style', 'display: flex !important; position:fixed; z-index:999999; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.8); align-items:center; justify-content:center;');
            return;
        }

        // LUỒNG 2: NẾU LÀ LÀM RỜI -> GIỮ NGUYÊN LOGIC CŨ
        if (type === 'roi' && tgCapRaw) {
            var diffHours = (new Date().getTime() - new Date(tgCapRaw).getTime()) / (1000 * 60 * 60);
            if (diffHours > 48) {
                if (!userCanBypass48h) {
                    alert("Tàu đã quá thời gian làm rời cảng, yêu cầu báo với Ban quản lý cảng cá!");
                    return;
                } else if (!confirm('Tàu quá hạn 48h. Bạn có quyền quản lý, xác nhận cho tàu rời?')) {
                    return;
                }
            }
        }

        if (confirm('Xác nhận tàu ' + sdk + ' rời cảng thực tế ngay bây giờ?')) {
            $.post(ajaxurl, { 
                action: 'qlslts_confirm_actual_time', 
                security: '<?php echo wp_create_nonce("qlslts_nhat_ky_nonce"); ?>', 
                post_id: id, type: type 
            }, function(res) { if (res.success) location.reload(); else alert(res.data); });
        }
    });

    // XỬ LÝ CÁC NÚT TRÊN POPUP
    $('#btn-popup-cancel').on('click', function() { $('#modal-arrival-check').hide(); });

    $('#btn-popup-confirm').on('click', function() {
        var modal = $('#modal-arrival-check'), id = modal.data('id'), $btn = $(this);
        $btn.prop('disabled', true).text('⏳ Đang lưu...');

        $.post(ajaxurl, {
            action: 'qlslts_confirm_actual_time',
            security: '<?php echo wp_create_nonce("qlslts_nhat_ky_nonce"); ?>',
            post_id: id,
            type: 'cap',
            iuu_list: $('#pop-iuu-list').val(),
            vms_check: $('#pop-vms-check').val(),
            logbook_check: $('#pop-logbook-check').val()
        }, function(res) {
            if (res.success) location.reload();
            else { alert(res.data); $btn.prop('disabled', false).text('XÁC NHẬN DUYỆT'); }
        });
    });

    // ================================================================
    // 6. XỬ LÝ XÓA BẢN GHI
    // ================================================================
    $(document).on('click', '.btn-admin-delete', function() {
        var $btn = $(this);
        var id = $btn.data('id'), sdk = $btn.data('sdk');
        
        if (confirm('XÓA VĨNH VIỄN lượt tàu ' + sdk + '?')) {
            $btn.prop('disabled', true).text('⏳');
            
            $.post(ajaxurl, { 
                action: 'qlslts_delete_cap_roi', 
                security: '<?php echo wp_create_nonce("qlslts_nhat_ky_nonce"); ?>', 
                post_id: id 
            }, function(res) {
                if (res.success) {
                    var table = $btn.closest('table').DataTable();
                    table.row($btn.closest('tr')).remove().draw(false); 
                } else { 
                    alert(res.data); 
                    $btn.prop('disabled', false).text('🗑️');
                }
            });
        }
    });

    // ================================================================
    // 7. SỬA GIỜ THỦ CÔNG (EDIT MANUAL TIME)
    // ================================================================
    $(document).on('click', '.btn-edit-manual', function(e) {
        e.preventDefault();
        var $btn = $(this);
        var post_id = $btn.data('id'), sdk = $btn.data('sdk'), type = $btn.data('type'), current_val = $btn.data('current');
        var action_label = (type === 'cap') ? 'CẬP CẢNG' : 'RỜI CẢNG';
        var user_input = prompt("NHẬP GIỜ " + action_label + " THỰC TẾ CHO TÀU: " + sdk + "\nĐịnh dạng: Năm-Tháng-Ngày Giờ:Phút", current_val.replace('T', ' '));

        if (user_input !== null && user_input.trim() !== "") {
            $btn.css('opacity', '0.5').text('⏳...');
            $.post(ajaxurl, {
                action: 'qlslts_confirm_actual_time',
                security: '<?php echo wp_create_nonce("qlslts_nhat_ky_nonce"); ?>',
                post_id: post_id,
                type: type,
                manual_time: user_input
            }, function(res) {
                if (res.success) { location.reload(); } 
                else { alert('Lỗi: ' + res.data); $btn.css('opacity', '1').text('[🖊️ Sửa giờ]'); }
            });
        }
    });

    // ================================================================
    // 8. ĐỒNG HỒ THỜI GIAN THỰC & KHỞI CHẠY
    // ================================================================
    var autoClock = true;
    function updateClock() {
        if (!autoClock) return;
        var now = new Date();
        var s = now.getFullYear()+'-'+('0'+(now.getMonth()+1)).slice(-2)+'-'+('0'+now.getDate()).slice(-2)+'T'+('0'+now.getHours()).slice(-2)+':'+('0'+now.getMinutes()).slice(-2);
        $('#quick-thoi-gian-bao').val(s);
    }
    updateClock(); 
    setInterval(updateClock, 30000);
    $('#quick-thoi-gian-bao').on('focus input change', function() { autoClock = false; });

    // KHỞI TẠO CHẾ ĐỘ BAN ĐẦU
    switchTab('cap');
    
    // ================================================================
// PATCH EXPORT EXCEL – BẢO VỆ CLICK HANDLER (AN TOÀN TUYỆT ĐỐI)
// ================================================================
$(document).off('click', '#btn-export-excel-19').on('click', '#btn-export-excel-19', function (e) {
    e.preventDefault();

    // --- CHỐT AN TOÀN: chỉ xử lý đúng nút Export ---
    if ($(this).attr('name') !== 'export_excel') {
        return;
    }

    // 1. Thu thập dữ liệu lọc đang hiển thị
    var fromDate = $('input[name="from"]').val();
    var toDate   = $('input[name="to"]').val();
    var portId   = $('select[name="port_id"]').val() || '<?php echo $filter_port_id; ?>';

    // 2. Tạo form POST ẩn – luồng riêng, không dính state JS khác
    var $tempForm = $('<form>', {
        action: '<?php echo admin_url('admin-post.php'); ?>',
        method: 'POST',
        style: 'display:none'
    });

    $tempForm.append($('<input>', { type: 'hidden', name: 'action', value: 'export_excel19' }));
    $tempForm.append($('<input>', { type: 'hidden', name: 'from', value: fromDate }));
    $tempForm.append($('<input>', { type: 'hidden', name: 'to', value: toDate }));
    $tempForm.append($('<input>', { type: 'hidden', name: 'port_id', value: portId }));

    // 3. Kích hoạt download
    $('body').append($tempForm);
    $tempForm.trigger('submit');
    $tempForm.remove();

    // 4. Feedback UI – giữ nguyên như cũ
    var $btn = $(this);
    var oldText = $btn.html();
    $btn.prop('disabled', true).html('⏳ Đang kết xuất...');
    setTimeout(function () {
        $btn.prop('disabled', false).html(oldText);
    }, 3000);
});

// ================================================================
// XỬ LÝ XUẤT EXCEL CHO CÁC TÀU ĐƯỢC TÍCH CHỌN (19 CỘT) - FIX LỖI
// ================================================================
$(document).off('click', '#do-bulk-export-selected').on('click', '#do-bulk-export-selected', function (e) {
    e.preventDefault();

    // 1. Thu thập danh sách ID
    var selectedIds = [];
    $('.vessel-checkbox:checked').each(function () {
        if ($(this).val()) {
            selectedIds.push($(this).val());
        }
    });

    // 2. Kiểm tra nếu chưa chọn tàu
    if (selectedIds.length === 0) {
        alert('⚠️ Bạn chưa tích chọn lượt tàu nào trên danh sách!');
        return;
    }

    // 3. Lấy các thông số lọc hiện tại
    var fromDate = $('input[name="from"]').val();
    var toDate   = $('input[name="to"]').val();
    var portId   = $('select[name="port_id"]').val() || '<?php echo $filter_port_id; ?>';

    // 4. Tạo Form POST ẩn (Dùng POST để gửi danh sách ID dài an toàn)
    var $tempForm = $('<form>', {
        action: '<?php echo admin_url('admin-post.php'); ?>',
        method: 'POST',
        style: 'display:none'
    });

    $tempForm.append($('<input>', { type: 'hidden', name: 'action', value: 'export_excel19' }));
    $tempForm.append($('<input>', { type: 'hidden', name: 'selected_ids', value: selectedIds.join(',') }));
    $tempForm.append($('<input>', { type: 'hidden', name: 'from', value: fromDate }));
    $tempForm.append($('<input>', { type: 'hidden', name: 'to', value: toDate }));
    $tempForm.append($('<input>', { type: 'hidden', name: 'port_id', value: portId }));
    $tempForm.append($('<input>', { type: 'hidden', name: '_wpnonce', value: '<?php echo wp_create_nonce('qlslts_export_excel'); ?>' }));

    // 5. Kích hoạt lệnh tải file
    $('body').append($tempForm);
    $tempForm.trigger('submit');
    $tempForm.remove();

    // 6. Hiệu ứng nút bấm để người dùng biết hệ thống đang chạy
    var $btn = $(this);
    var oldTxt = $btn.html();
    $btn.prop('disabled', true).html('⏳ Đang xuất ' + selectedIds.length + ' tàu...');
    setTimeout(function() {
        $btn.prop('disabled', false).html(oldTxt);
    }, 3000);
});

// [THÔNG TƯ 81] Logic nhận diện tỉnh thành và hiện gợi ý (Đặt trong Ready để chạy đúng)
    const provincesDict = <?php echo json_encode($all_provinces_list ?: []); ?>;
    
    function handleProvinceHint() {
        let sdkVal = $('#quick-sdk').val().toUpperCase();
        let prefixMatch = sdkVal.split('-')[0]; // Lấy mã tỉnh (NA, HT...)
        let $hintBox = $('#sdk-province-hint');

        if (provincesDict.length > 0) {
            let province = provincesDict.find(p => p.ma_tau === prefixMatch);
            if (province) {
                $hintBox.text('📍 Tàu ' + province.ten_tinh).css('background', '#27ae60').show();
                return;
            }
        }
        
        if (prefixMatch.length >= 2) {
            $hintBox.text('📍 Tàu ngoại tỉnh').css('background', '#7f8c8d').show();
        } else {
            $hintBox.hide();
        }
    }

    // Gán sự kiện khi gõ phím hoặc nhấn chuột vào ô SDK
    $('#quick-sdk').on('input focus', handleProvinceHint);
    handleProvinceHint(); // Chạy ngay khi tải trang
}); // KẾT THÚC JQUERY READY
    
</script>