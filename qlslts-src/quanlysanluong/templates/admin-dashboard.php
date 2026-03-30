<?php
if ( ! defined('ABSPATH') ) exit;

global $wpdb;

// 1. Khởi tạo tham số thời gian (Mặc định từ 01/01/2026 đến nay)
$today = date('Y-m-d');
$from_date = isset($_GET['from']) ? sanitize_text_field($_GET['from']) : '2026-01-01';
$to_date = isset($_GET['to']) ? sanitize_text_field($_GET['to']) : $today;

$user = wp_get_current_user();
$unit_type = get_user_meta($user->ID, 'qlslts_unit_type', true);
$user_role = get_user_meta($user->ID, 'qlslts_role', true);
$user_port_id = get_user_meta($user->ID, 'cang_ca_id', true);
$is_admin = current_user_can('manage_options');

// 1.1 Phân quyền: Ai được xem toàn bộ dữ liệu (Toàn tỉnh)?
// CHỈ Admin và Chi cục Thủy sản được mặc định xem toàn tỉnh.
// Lãnh đạo (Role: quan_ly_cang) nếu KHÔNG BỊ GÁN vào 1 cảng cụ thể nào thì mới được xem toàn tỉnh.
$can_view_all = ($is_admin || $unit_type === 'chi_cuc' || ($user_role === 'quan_ly_cang' && empty($user_port_id)));

// Phân quyền dữ liệu theo cảng (Gộp chung logic xử lý cho gọn và an toàn tuyệt đối)
$port_filter_nk = ''; 
$port_filter_sl = ''; 
$port_for_query = 0;  

if ($can_view_all) {
    // Nếu có quyền Toàn tỉnh + Đang chọn Lọc 1 cảng ở Dropdown
    if (isset($_GET['port_id']) && !empty($_GET['port_id'])) {
        $port_for_query = intval($_GET['port_id']);
        $port_filter_nk = " AND m_port.meta_value = '" . esc_sql($port_for_query) . "'";
        $port_filter_sl = " AND tr.term_taxonomy_id = " . $port_for_query;
    }
} else {
    // NẾU LÀ USER CẢNG (Cán bộ/Quản lý đã được gán 1 Cảng cụ thể):
    // BẮT BUỘC khóa cứng theo ID Cảng của user đó. Bỏ qua mọi tham số trên URL.
    $port_for_query = intval($user_port_id);
    
    // Đề phòng lỗi tài khoản nhân viên chưa gán ID cảng -> Ép ID = -1 để không rò rỉ dữ liệu toàn tỉnh
    if ($port_for_query === 0) { 
        $port_for_query = -1; 
    }
    
    $port_filter_nk = " AND m_port.meta_value = '" . esc_sql($port_for_query) . "'";
    $port_filter_sl = " AND tr.term_taxonomy_id = " . $port_for_query;
}

// 2. Thống kê Lượt Cập / Rời (QLSLTS_Reports_Query được autoload khi gọi)
// Gọi hàm thống kê đã được khử trùng và gộp dữ liệu
$nk_data = QLSLTS_Reports_Query::get_luot_cap_roi_tu_nhat_ky($from_date, $to_date, $port_for_query);

// Lấy số liệu: Ưu tiên lấy tàu "Cập thực tế" và "Rời cảng"
$luot_cap = isset($nk_data['tong_hop']['tong_cap_tt']) ? $nk_data['tong_hop']['tong_cap_tt'] : 0; 
$luot_roi = isset($nk_data['tong_hop']['tong_roi']) ? $nk_data['tong_hop']['tong_roi'] : 0;

// 3. Thống kê Sản lượng (Từ Phiếu giám sát)
$sql_sl = "
    SELECT SUM(CAST(m_kb.meta_value AS DECIMAL(15,2))) as tong_kb, SUM(CAST(m_gs.meta_value AS DECIMAL(15,2))) as tong_gs
    FROM {$wpdb->posts} p
    INNER JOIN {$wpdb->postmeta} m_kb ON p.ID = m_kb.post_id AND m_kb.meta_key = 'tong_khai_bao'
    INNER JOIN {$wpdb->postmeta} m_gs ON p.ID = m_gs.post_id AND m_gs.meta_key = 'tong_giam_sat'
    INNER JOIN {$wpdb->postmeta} m_date ON p.ID = m_date.post_id AND m_date.meta_key = 'thoi_gian_ngay'
    LEFT JOIN {$wpdb->term_relationships} tr ON p.ID = tr.object_id
    WHERE p.post_type = 'phieu_giam_sat' AND p.post_status = 'publish'
    AND m_date.meta_value BETWEEN %s AND %s
    $port_filter_sl
";
$sl_results = $wpdb->get_row($wpdb->prepare($sql_sl, $from_date, $to_date));
$tong_kb = $sl_results->tong_kb ? $sl_results->tong_kb : 0;
$tong_gs = $sl_results->tong_gs ? $sl_results->tong_gs : 0;

// 4. Cảnh báo lệch sản lượng > 20%
$sql_warn = "
    SELECT COUNT(p.ID) as total_warn
    FROM {$wpdb->posts} p
    INNER JOIN {$wpdb->postmeta} m_kb ON p.ID = m_kb.post_id AND m_kb.meta_key = 'tong_khai_bao'
    INNER JOIN {$wpdb->postmeta} m_gs ON p.ID = m_gs.post_id AND m_gs.meta_key = 'tong_giam_sat'
    INNER JOIN {$wpdb->postmeta} m_date ON p.ID = m_date.post_id AND m_date.meta_key = 'thoi_gian_ngay'
    LEFT JOIN {$wpdb->term_relationships} tr ON p.ID = tr.object_id
    WHERE p.post_type = 'phieu_giam_sat' AND p.post_status = 'publish'
    AND m_date.meta_value BETWEEN %s AND %s
    AND CAST(m_kb.meta_value AS DECIMAL(15,2)) > 0
    AND (ABS(CAST(m_gs.meta_value AS DECIMAL(15,2)) - CAST(m_kb.meta_value AS DECIMAL(15,2))) / CAST(m_kb.meta_value AS DECIMAL(15,2))) > 0.2
    $port_filter_sl
";
$warn_results = $wpdb->get_var($wpdb->prepare($sql_warn, $from_date, $to_date));
$canh_bao_sl = $warn_results ? $warn_results : 0;

// 5. Thống kê dữ liệu Tàu cá (Copy chính xác 100% logic SQL từ class-qlslts-vessels.php)
$table_vessels = $wpdb->prefix . 'qlslts_tau_ca';
$tong_tau = (int) $wpdb->get_var("SELECT COUNT(*) FROM $table_vessels");

$today_str = date('Y-m-d');
$next_30_days = date('Y-m-d', strtotime('+30 days'));

// 1. Đếm tàu ĐÃ hết hạn (Giống trang Danh sách tàu)
$sql_expired = "SELECT COUNT(id) FROM $table_vessels WHERE STR_TO_DATE(thoi_han_den, '%d/%m/%Y') < '$today_str'";
$expired_count = (int) $wpdb->get_var($sql_expired);

// 2. Đếm tàu SẮP hết hạn (Giống trang Danh sách tàu)
$sql_soon = "SELECT COUNT(id) FROM $table_vessels WHERE STR_TO_DATE(thoi_han_den, '%d/%m/%Y') BETWEEN '$today_str' AND '$next_30_days'";
$soon_expired_count = (int) $wpdb->get_var($sql_soon);

// 3. Đếm TỔNG SỐ TÀU XUẤT EXCEL (Giống hệt câu lệnh ở hàm handle_csv_export)
$sql_excel = $wpdb->prepare("SELECT COUNT(id) FROM $table_vessels WHERE STR_TO_DATE(thoi_han_den, '%%d/%%m/%%Y') <= %s", $next_30_days);
$tong_het_han = (int) $wpdb->get_var($sql_excel);

// 6. Thống kê Sản lượng theo Loài (Đã tích hợp phân quyền theo Cảng)
$species_table = $wpdb->prefix . 'qlslts_san_luong';
$sql_species = "
    SELECT s.ten_loai, SUM(s.sl_giam_sat) as total_tt
    FROM {$wpdb->posts} p
    INNER JOIN {$wpdb->postmeta} m_date ON p.ID = m_date.post_id AND m_date.meta_key = 'thoi_gian_ngay'
    LEFT JOIN {$wpdb->term_relationships} tr ON p.ID = tr.object_id
    INNER JOIN {$species_table} s ON p.ID = s.phieu_id
    WHERE p.post_type = 'phieu_giam_sat' AND p.post_status = 'publish'
    AND m_date.meta_value BETWEEN %s AND %s
    $port_filter_sl
    GROUP BY s.ten_loai
    ORDER BY total_tt DESC
    LIMIT 10
";
$species_results = $wpdb->get_results($wpdb->prepare($sql_species, $from_date, $to_date));

$species_summary = array();
if (!empty($species_results)) {
    foreach ($species_results as $row) {
        $ten_loai = !empty($row->ten_loai) ? $row->ten_loai : 'Khác';
        $species_summary[$ten_loai] = (float)$row->total_tt;
    }
}

$chart_species_labels = json_encode(array_keys($species_summary));
$chart_species_values = json_encode(array_values($species_summary));
?>

<div class="wrap">
    <h1 style="margin-bottom: 20px;">📊 DASHBOARD - TỔNG QUAN HỆ THỐNG</h1>
    
    <div class="qlslts-filter-bar" style="background:#fff; padding:15px; border:1px solid #ccd0d4; border-radius:8px; margin-bottom:25px; display:flex; gap:15px; align-items:center; flex-wrap: wrap;">
        <form method="GET" action="" style="display:flex; gap:15px; align-items:center;">
            <input type="hidden" name="page" value="qlslts-main">
            <strong>📅 Từ ngày:</strong>
            <input type="date" name="from" value="<?php echo esc_attr($from_date); ?>">
            <strong>Đến ngày:</strong>
            <input type="date" name="to" value="<?php echo esc_attr($to_date); ?>">
            
            <?php if ($can_view_all): ?>
            <strong>Cảng cá:</strong>
            <select name="port_id">
                <option value="">-- Tất cả các cảng (Toàn tỉnh) --</option>
                <?php
                $ports = get_terms(['taxonomy' => 'cang_ca', 'hide_empty' => false]);
                foreach ($ports as $p) {
                    $sel = (isset($_GET['port_id']) && $_GET['port_id'] == $p->term_id) ? 'selected' : '';
                    echo "<option value='{$p->term_id}' $sel>{$p->name}</option>";
                }
                ?>
            </select>
            <?php endif; ?>
            
            <button type="submit" class="button button-primary">Lọc dữ liệu</button>
        </form>
    </div>

    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap:20px; margin-bottom:25px;">
        <div style="background:#fff; border-left:4px solid #0073aa; padding:15px; border-radius:5px; box-shadow:0 1px 1px rgba(0,0,0,0.04);">
            <h3 style="margin-top:0; color:#666; font-size: 14px;">⚓ TỔNG LƯỢT CẬP CẢNG</h3>
            <div style="font-size:28px; font-weight:bold; color:#0073aa;"><?php echo number_format($luot_cap); ?></div>
            <div style="font-size:12px; color:#999; margin-top:5px;">Trong kỳ báo cáo</div>
        </div>
        
        <div style="background:#fff; border-left:4px solid #d63638; padding:15px; border-radius:5px; box-shadow:0 1px 1px rgba(0,0,0,0.04);">
            <h3 style="margin-top:0; color:#666; font-size: 14px;">🚢 TỔNG LƯỢT RỜI CẢNG</h3>
            <div style="font-size:28px; font-weight:bold; color:#d63638;"><?php echo number_format($luot_roi); ?></div>
            <div style="font-size:12px; color:#999; margin-top:5px;">Trong kỳ báo cáo</div>
        </div>
        
        <div style="background:#fff; border-left:4px solid #00a32a; padding:15px; border-radius:5px; box-shadow:0 1px 1px rgba(0,0,0,0.04);">
            <h3 style="margin-top:0; color:#666; font-size: 14px;">🐟 SẢN LƯỢNG GIÁM SÁT</h3>
            <div style="font-size:28px; font-weight:bold; color:#00a32a;"><?php echo number_format($tong_gs); ?> <span style="font-size:16px;">kg</span></div>
            <div style="font-size:12px; color:#999; margin-top:5px;">Khai báo: <?php echo number_format($tong_kb); ?> kg</div>
        </div>
        
       <div style="background:#fff; border-left:4px solid #dba617; padding:15px; border-radius:5px; box-shadow:0 1px 1px rgba(0,0,0,0.04); display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <h3 style="margin-top:0; color:#666; font-size: 14px;">📋 HỒ SƠ TÀU CÁ</h3>
                <div style="font-size:28px; font-weight:bold; color:#dba617;"><?php echo number_format($tong_tau); ?> <span style="font-size:16px;">tàu</span></div>
                <div style="font-size:13px; color:#d63638; margin-top:5px; font-weight:bold;">
                    ⚠️ Cảnh báo hết hạn GPKTTS: <?php echo $tong_het_han; ?> tàu cần chú ý
                </div>
                <div style="font-size:11px; color:#666; margin-top:2px;">
                    (<?php echo $expired_count; ?> đã hết hạn GKTTS | <?php echo $soon_expired_count; ?> sắp hết)
                </div>
            </div>
            
            <?php if ($tong_het_han > 0): ?>
            <div style="margin-top: 10px;">
                <a href="<?php echo wp_nonce_url(admin_url('admin.php?page=qlslts-vessels&action=export_expired_vessels'), 'qlslts_export_nonce'); ?>" class="button button-small" style="background:#d63638; color:#fff; border:none; box-shadow:none; text-decoration:none;">
                    <span class="dashicons dashicons-download" style="font-size:15px; margin-top:3px;"></span> Tải danh sách <?php echo $tong_het_han; ?> tàu này
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap:20px; margin-bottom:25px;">
        
        <div style="background:#fff; padding:20px; border:1px solid #ccd0d4; border-radius:8px; box-shadow:0 1px 3px rgba(0,0,0,0.05);">
            <h3 style="margin-top:0; color:#333; font-size: 16px; text-align:center;">Tỷ lệ Lượt Cập / Rời Cảng</h3>
            <div style="position: relative; height: 260px; width: 100%; display: flex; justify-content: center;">
                <canvas id="chartCapRoi"></canvas>
            </div>
        </div>
        
        <div style="background:#fff; padding:20px; border:1px solid #ccd0d4; border-radius:8px; box-shadow:0 1px 3px rgba(0,0,0,0.05);">
            <h3 style="margin-top:0; color:#333; font-size: 16px; text-align:center;">Sản lượng Khai báo vs Giám sát</h3>
            <div style="position: relative; height: 260px; width: 100%; display: flex; justify-content: center;">
                <canvas id="chartSanLuong"></canvas>
            </div>
        </div>

        <div style="background:#fff; padding:20px; border:1px solid #ccd0d4; border-radius:8px; box-shadow:0 1px 3px rgba(0,0,0,0.05);">
            <h3 style="margin-top:0; color:#333; font-size: 16px; text-align:center;">Top 10 Loài Thủy Sản (Thực tế)</h3>
            <div style="position: relative; height: 260px; width: 100%; display: flex; justify-content: center;">
                <canvas id="chartLoai"></canvas>
            </div>
        </div>

    </div>


</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Thiết lập Font chữ mặc định đồng bộ với giao diện WordPress
    Chart.defaults.font.family = '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif';
    Chart.defaults.color = '#555';

    // ==========================================
    // 1. Biểu đồ Tỷ lệ Cập / Rời (Doughnut Chart)
    // ==========================================
    const ctxCapRoi = document.getElementById('chartCapRoi').getContext('2d');
    new Chart(ctxCapRoi, {
        type: 'doughnut',
        data: {
            labels: ['Lượt Cập', 'Lượt Rời'],
            datasets: [{
                data: [<?php echo $luot_cap; ?>, <?php echo $luot_roi; ?>],
                backgroundColor: ['#0073aa', '#d63638'],
                borderWidth: 2,
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' }
            }
        }
    });

    // ==========================================
    // 2. Biểu đồ Sản lượng Khai báo vs Giám sát (Bar Chart)
    // ==========================================
    const ctxSanLuong = document.getElementById('chartSanLuong').getContext('2d');
    new Chart(ctxSanLuong, {
        type: 'bar',
        data: {
            labels: ['Tổng Sản lượng (kg)'],
            datasets: [
                {
                    label: 'Sản lượng Khai báo',
                    data: [<?php echo $tong_kb; ?>],
                    backgroundColor: '#f0b840',
                    borderRadius: 4
                },
                {
                    label: 'Sản lượng Giám sát',
                    data: [<?php echo $tong_gs; ?>],
                    backgroundColor: '#00a32a',
                    borderRadius: 4
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' }
            },
            scales: {
                y: { beginAtZero: true }
            }
        }
    });

    // ==========================================
    // 3. Biểu đồ Top Loài Thủy Sản (Pie Chart)
    // ==========================================
    const ctxLoai = document.getElementById('chartLoai').getContext('2d');
    const labelsLoai = <?php echo $chart_species_labels; ?>;
    const dataLoai = <?php echo $chart_species_values; ?>;
    
    // Nếu có dữ liệu thì vẽ, không thì báo trống
    if (dataLoai.length > 0) {
        new Chart(ctxLoai, {
            type: 'pie',
            data: {
                labels: labelsLoai,
                datasets: [{
                    data: dataLoai,
                    backgroundColor: [
                        '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', 
                        '#FF9F40', '#E7E9ED', '#8ac249', '#f0b840', '#0073aa'
                    ],
                    borderWidth: 1,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { 
                        position: 'right',
                        labels: { boxWidth: 12, font: { size: 11 } }
                    }
                }
            }
        });
    } else {
        // Thông báo trên Canvas khi không có dữ liệu
        ctxLoai.font = "14px Arial";
        ctxLoai.fillStyle = "#999";
        ctxLoai.textAlign = "center";
        ctxLoai.fillText("Chưa có dữ liệu sản lượng", ctxLoai.canvas.width/2, ctxLoai.canvas.height/2);
    }
});
</script>