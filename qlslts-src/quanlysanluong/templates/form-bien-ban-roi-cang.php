<?php
/**
 * Template: templates/form-bien-ban-roi-cang.php
 * Giao diện Frontend: Form nhập Biên bản Rời cảng (Mẫu 04)
 */
if ( ! defined('ABSPATH') ) exit;

// =========================================================================
// 1. KIỂM TRA QUYỀN (GIỮ NGUYÊN)
// =========================================================================
if ( ! is_user_logged_in() ) {
    $login_url = esc_url( wp_login_url( get_permalink() ) );
    echo '<div style="padding:20px;text-align:center;color:#b32d2e;border:1px solid #d63638;margin:20px;">
            <p><strong>🔒 VUI LÒNG ĐĂNG NHẬP.</strong></p>
            <a href="' . $login_url . '">Đăng nhập ngay</a>
          </div>';
    return;
}

if ( function_exists('qlslts_user_can_access_form') && ! qlslts_user_can_access_form('bien_ban') ) {
    echo '<div style="padding:20px;text-align:center;color:#b32d2e;margin:20px;">❌ Bạn không có quyền truy cập (Dành cho Tổ IUU).</div>';
    return;
}

// =========================================================================
// 2. DỮ LIỆU USER & CẢNG (GIỮ NGUYÊN)
// =========================================================================
$current_user    = wp_get_current_user();
$current_id      = $current_user->ID;
$user_name       = $current_user->display_name;

// Hàm lấy chức vụ (GIỮ NGUYÊN)
function qlslts_get_role_label_fe_form( $uid ) {
    $role   = get_user_meta( $uid, 'qlslts_role', true );
    $custom = get_user_meta( $uid, 'chuc_vu_iuu', true );
    if ( ! empty($custom) ) return $custom;
    $map = array(
        'to_truong_iuu'  => 'Tổ trưởng Tổ IUU',
        'to_pho_iuu'     => 'Tổ phó Tổ IUU',
        'thanh_vien_iuu' => 'Thành viên Tổ IUU',
        'quan_ly_cang'   => 'Quản lý cảng',
        'nhan_vien_cang' => 'Nhân viên cảng',
    );
    return isset($map[$role]) ? $map[$role] : 'Cán bộ Tổ IUU';
}
$user_role_label = qlslts_get_role_label_fe_form( $current_id );

// Thông tin Cảng (GIỮ NGUYÊN)
$user_port_id = get_user_meta( $current_id, 'cang_ca_id', true );
$port_name    = '';
$port_address = '';
$unit_name    = '';

if ( $user_port_id ) {
    $term = get_term( $user_port_id, 'cang_ca' );
    if ( $term && ! is_wp_error($term) ) {
        $port_name    = $term->name;
        $port_address = get_term_meta( $user_port_id, 'qlslts_dia_chi_cang', true );
        if ( empty($port_address) && $port_name == 'Lạch Quèn' ) {
            $port_address = 'xã Quỳnh Phú, huyện Quỳnh Lưu, tỉnh Nghệ An';
        }
        $unit_name = 'Tổ Liên ngành thanh tra, kiểm soát nghề cá tại Cảng cá ' . $port_name;
    }
}

// FIX: khai báo $args_iuu trước khi dùng để tránh PHP notice
$args_iuu = array();
if ( $user_port_id ) {
    $args_iuu['meta_query'][] = array(
        'key'     => 'cang_ca_id',
        'value'   => $user_port_id,
        'compare' => '=',
    );
}
$iuu_members = get_users( $args_iuu );

$member_opts = '<option value="">-- Chọn thành viên --</option>';
if ( ! empty($nguoi_kiem_tra_options) ) {
    foreach ( $nguoi_kiem_tra_options as $opt ) {
        $member_opts .= '<option value="' . esc_attr($opt['name']) . '" data-chucvu="' . esc_attr($opt['role_label']) . '">'
                      . esc_html($opt['name']) . '</option>';
    }
}
$has_members = ! empty($nguoi_kiem_tra_options);

$today = current_time('Y-m-d');
$now_H = current_time('H');
$now_i = current_time('i');
?>
<style>
/* =====================================================================
   CSS VARIABLES
   ===================================================================== */
.qlslts-form {
    --navy:        #1a3a5c;
    --navy-light:  #2a5280;
    --navy-pale:   #eef3f8;
    --navy-border: #c5d4e3;
    --accent:      #c0392b;
    --text:        #1a1a1a;
    --text-light:  #666;
    --border-dot:  #aaa;
    --radius:      3px;
    --font-main:   "Times New Roman", Times, serif;
    --font-ui:     -apple-system, "Segoe UI", sans-serif;
}

/* =====================================================================
   WRAPPER
   ===================================================================== */
.qlslts-form {
    max-width: 860px;
    margin: 0 auto;
    background: #fff;
    font-family: var(--font-main);
    font-size: 13.5pt;
    line-height: 1.65;
    border: 1px solid var(--navy-border);
    border-top: 5px solid var(--navy);
    box-shadow: 0 4px 24px rgba(26,58,92,0.13);
    padding: 32px 44px 44px;
    position: relative;
}
.qlslts-form::before {
    content: '';
    position: absolute;
    top: 0; right: 0;
    width: 0; height: 0;
    border-style: solid;
    border-width: 0 48px 48px 0;
    border-color: transparent var(--navy-pale) transparent transparent;
}

/* Số mẫu góc trên phải */
.qf-mau-so {
    text-align: right;
    font-style: italic;
    font-size: 11pt;
    color: var(--text-light);
    margin-bottom: 6px;
}

/* =====================================================================
   HEADER 2 CỘT
   ===================================================================== */
.qf-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 16px;
    margin-bottom: 10px;
}
.qf-header-left,
.qf-header-right { text-align: center; flex: 1; }
.qf-org-name {
    font-size: 11.5pt;
    line-height: 1.4;
    text-transform: uppercase;
    letter-spacing: 0.2px;
}
.qf-unit-name {
    font-size: 12.5pt;
    font-weight: bold;
    text-transform: uppercase;
    color: var(--navy);
    display: inline-block;
    border-bottom: 2px solid var(--navy);
    padding-bottom: 1px;
    margin-top: 3px;
}
.qf-quoc-hieu { font-size: 11.5pt; font-weight: bold; line-height: 1.4; }
.qf-tieu-ngu {
    font-size: 12.5pt;
    font-weight: bold;
    display: inline-block;
    border-bottom: 2px solid var(--text);
    padding-bottom: 1px;
    margin-top: 3px;
}

/* =====================================================================
   TIÊU ĐỀ FORM
   ===================================================================== */
.qf-title-wrap {
    text-align: center;
    margin: 22px 0 0;
    padding-bottom: 16px;
    border-bottom: 1.5px solid var(--navy-border);
}
.qf-title {
    font-size: 16pt;
    font-weight: bold;
    text-transform: uppercase;
    color: var(--navy);
    letter-spacing: 0.8px;
    line-height: 1.3;
    margin-bottom: 10px;
}
/* Số biên bản inline dưới tiêu đề */
.qf-so-bb {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 13pt;
    justify-content: center;
}
.qf-so-bb input { width: 90px; text-align: center; font-weight: bold; }

/* =====================================================================
   SECTION
   ===================================================================== */
.qf-section { margin-top: 20px; }
.qf-section-title {
    font-size: 12.5pt;
    font-weight: bold;
    color: var(--navy);
    padding: 6px 14px;
    background: var(--navy-pale);
    border-left: 4px solid var(--navy);
    margin: 0 0 14px;
    line-height: 1.4;
}

/* =====================================================================
   ROWS
   ===================================================================== */
.qf-row {
    display: flex;
    align-items: baseline;
    flex-wrap: wrap;
    gap: 4px 10px;
    margin-bottom: 11px;
}
.qf-row--time { flex-wrap: nowrap; align-items: center; }
.qf-label { white-space: nowrap; font-size: 13pt; flex-shrink: 0; }
.qf-label--bold { font-weight: bold; }
.qf-label--req::after { content: ' *'; color: var(--accent); font-weight: bold; }

/* =====================================================================
   INPUT / SELECT
   ===================================================================== */
.qf-inp {
    border: none;
    border-bottom: 1.5px dotted var(--border-dot);
    background: transparent;
    font-family: var(--font-main);
    font-size: 13pt;
    font-weight: bold;
    color: var(--navy);
    padding: 2px 4px;
    outline: none;
    width: 100%;
    transition: border-color 0.2s, background 0.2s;
    border-radius: 0;
}
.qf-inp:focus { border-bottom: 2px solid var(--navy); background: #f0f5fb; }
.qf-inp::placeholder { color: #bbb; font-style: italic; font-weight: normal; font-size: 11pt; }
.qf-inp--sm     { width: 50px; }
.qf-inp--center { text-align: center; }
.qf-inp--full   { flex: 1; }
.qf-inp[readonly] {
    border-bottom-style: dashed;
    color: var(--text-light);
    font-weight: normal;
    cursor: default;
}

.qf-sel {
    border: none;
    border-bottom: 1.5px dotted var(--border-dot);
    background: transparent;
    font-family: var(--font-main);
    font-size: 13pt;
    font-weight: bold;
    color: var(--navy);
    padding: 2px 20px 2px 4px;
    outline: none;
    cursor: pointer;
    appearance: none;
    -webkit-appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%231a3a5c' stroke-width='1.5' fill='none'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 2px center;
    border-radius: 0;
    width: 100%;
}
.qf-sel:focus {
    border-bottom: 2px solid var(--navy);
    background-color: #f0f5fb;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%231a3a5c' stroke-width='1.5' fill='none'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 2px center;
}
/* Kết luận bị khóa: không có arrow, không có border */
.qf-sel--locked {
    pointer-events: none;
    background-image: none;
    border-bottom: none;
    font-weight: bold;
    color: var(--navy);
}

/* Nhóm input + nút tra cứu */
.qf-input-group {
    display: flex;
    align-items: center;
    gap: 8px;
    flex: 1;
}
.qf-input-group .qf-inp { flex: 1; }
.qf-btn-lookup {
    flex-shrink: 0;
    background: var(--navy);
    color: #fff;
    border: none;
    border-radius: var(--radius);
    padding: 4px 12px;
    font-size: 11pt;
    font-family: var(--font-ui);
    cursor: pointer;
    height: 28px;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    transition: background 0.2s;
    white-space: nowrap;
}
.qf-btn-lookup:hover { background: var(--navy-light); }

/* Thông tin tàu sau tra cứu */
.qf-vessel-info {
    display: none;
    background: #f0faf5;
    border: 1px solid #b7eb8f;
    border-radius: var(--radius);
    padding: 8px 14px;
    font-size: 11pt;
    font-family: var(--font-ui);
    color: #135200;
    margin-top: 6px;
    gap: 14px;
    flex-wrap: wrap;
}
.qf-vessel-info.show { display: flex; }
.qf-vessel-info span { font-weight: 600; }

/* =====================================================================
   BẢNG THÔNG TIN TÀU (không border)
   ===================================================================== */
.qf-info-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 4px;
    font-size: 13pt;
}
.qf-info-table td {
    border: none;
    padding: 4px 8px 7px 0;
    vertical-align: baseline;
}
.qf-info-table .qf-label { white-space: nowrap; }

/* =====================================================================
   BẢNG HỒ SƠ & THIẾT BỊ (có border)
   ===================================================================== */
.qf-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 14px;
    font-size: 12.5pt;
}
.qf-table th {
    background: var(--navy);
    color: #fff;
    font-weight: bold;
    text-align: center;
    padding: 8px 10px;
    border: 1px solid #2a5280;
    font-size: 11.5pt;
}
.qf-table td {
    border: 1px solid #ccc;
    padding: 7px 10px;
    vertical-align: middle;
    background: #fff;
    font-size: 12.5pt;
}
/* Select trong ô bảng: nhỏ gọn, căn giữa */
.qf-table .qf-sel {
    font-size: 12pt;
    text-align: center;
    text-align-last: center;
    padding: 2px 18px 2px 4px;
}

/* =====================================================================
   CUSTOM CHECKBOX (giữ nguyên kiểu dấu ✕)
   ===================================================================== */
.qlslts-form input[type="checkbox"].qf-chk {
    -webkit-appearance: none;
    appearance: none;
    width: 18px;
    height: 18px;
    border: 1.5px solid #888;
    display: inline-block;
    vertical-align: middle;
    position: relative;
    cursor: pointer;
    background: #fff;
    flex-shrink: 0;
}
.qlslts-form input[type="checkbox"].qf-chk:checked::after {
    content: '✕';
    font-size: 13px;
    font-weight: bold;
    color: var(--navy);
    position: absolute;
    top: 50%; left: 50%;
    transform: translate(-50%, -50%);
}
.qlslts-form input[type="checkbox"].qf-chk:hover { border-color: var(--navy); }

/* Label checkbox: text trái, checkbox phải */
.chk-label {
    display: flex;
    align-items: center;
    justify-content: space-between;
    cursor: pointer;
    width: 100%;
    gap: 6px;
}

/* =====================================================================
   KHU VỰC CHỮ KÝ
   ===================================================================== */
.qf-sign-area {
    display: flex;
    gap: 20px;
    margin-top: 32px;
    border-top: 1px solid var(--navy-border);
    padding-top: 22px;
}
.qf-sign-box { flex: 1; text-align: center; }
.qf-sign-title {
    font-weight: bold;
    font-size: 12pt;
    text-transform: uppercase;
    color: var(--navy);
    line-height: 1.4;
}
.qf-sign-subtitle {
    display: block;
    font-style: italic;
    font-size: 10.5pt;
    color: var(--text-light);
    margin-bottom: 52px;
}
/* Select chữ ký: căn giữa, không arrow */
.qf-sign-sel {
    border: none;
    background: transparent;
    font-family: var(--font-main);
    font-size: 13pt;
    font-weight: bold;
    color: var(--navy);
    text-align: center;
    width: 80%;
    padding: 2px 4px;
    outline: none;
    cursor: pointer;
    appearance: none;
    -webkit-appearance: none;
    border-bottom: 1.5px dotted var(--border-dot);
}
.qf-sign-sep {
    border: none;
    border-top: 1px dotted var(--border-dot);
    margin-top: 6px;
    width: 80%;
    display: block;
    margin-left: auto;
    margin-right: auto;
}

/* Error states */
.qf-inp--error,
.qf-sel--error  { border-bottom: 2px solid var(--accent) !important; background: #fff5f5 !important; }
.qf-chk--error  { border: 2px solid var(--accent) !important; }

/* =====================================================================
   NÚT LƯU
   ===================================================================== */
.qf-actions {
    margin-top: 28px;
    text-align: center;
    border-top: 1px solid var(--navy-border);
    padding-top: 22px;
}
.qf-btn-save {
    background: var(--navy);
    color: #fff;
    border: none;
    border-radius: var(--radius);
    padding: 13px 48px;
    font-size: 14pt;
    font-family: var(--font-ui);
    font-weight: bold;
    cursor: pointer;
    letter-spacing: 0.5px;
    text-transform: uppercase;
    min-width: 260px;
    box-shadow: 0 3px 10px rgba(26,58,92,0.35);
    transition: background 0.2s, box-shadow 0.2s, transform 0.1s;
}
.qf-btn-save:hover {
    background: var(--navy-light);
    box-shadow: 0 5px 18px rgba(26,58,92,0.45);
    transform: translateY(-1px);
}
.qf-btn-save:active { transform: translateY(0); }

/* =====================================================================
   MODAL THÀNH CÔNG (GIỮ NGUYÊN logic PHP, cập nhật style)
   ===================================================================== */
.qf-modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(26,58,92,0.75);
    z-index: 99999;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 20px;
}
.qf-modal-box {
    background: #fff;
    padding: 30px 28px;
    border-radius: 6px;
    border-top: 5px solid var(--navy);
    text-align: center;
    max-width: 400px;
    width: 100%;
    box-shadow: 0 12px 40px rgba(0,0,0,0.3);
}
.qf-modal-box h3 { color: var(--navy); font-size: 16pt; margin: 0 0 10px; }
.qf-modal-actions { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; margin-top: 20px; }
.qf-modal-btn {
    padding: 10px 20px;
    border-radius: 4px;
    font-size: 12pt;
    font-family: var(--font-ui);
    font-weight: bold;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    border: none;
}
.qf-modal-btn--primary { background: var(--navy); color: #fff; }
.qf-modal-btn--primary:hover { background: var(--navy-light); color: #fff; }
.qf-modal-btn--close { background: #f0f0f1; color: #3c434a; border: 1px solid #ccc; }
.qf-modal-btn--close:hover { background: #dcdcde; }

/* =====================================================================
RESPONSIVE (ĐÃ TỐI ƯU GIAO DIỆN MOBILE & CARD VIEW)
===================================================================== */
@media (max-width: 760px) {
 .qlslts-form  { padding: 20px 14px 28px; }
 .qf-header    { flex-direction: column; align-items: center; text-align: center; gap: 8px; }
 
 /* Tối ưu các hàng thông tin */
 .qf-row { display: flex; flex-direction: column; align-items: flex-start; gap: 6px; margin-bottom: 16px; }
 .qf-row--time { flex-direction: row; flex-wrap: wrap; align-items: center; }
 .qf-label { margin-bottom: 2px; }
 .qf-inp, .qf-sel { width: 100%; box-sizing: border-box; }
 
 /* Tối ưu cụm tra cứu số đăng ký */
 .qf-input-group { width: 100%; flex-direction: column; align-items: stretch; gap: 10px; max-width: 100% !important; }
 .qf-input-group .qf-inp, .qf-input-group .qf-sel { width: 100% !important; margin: 0 !important; }
 .qf-input-group .qf-btn-lookup { width: 100%; justify-content: center; height: 38px; font-size: 12pt; margin: 0; }
 
 /* Tối ưu bảng thông tin chung (rã cột) */
 .qf-info-table, .qf-info-table tbody, .qf-info-table tr, .qf-info-table td { display: block; width: 100%; }
 .qf-info-table td { padding: 6px 0 10px; }
 .qf-info-table .qf-label { display: inline-block; margin-bottom: 4px; }
 
 /* BIẾN CÁC BẢNG KIỂM TRA THÀNH DẠNG THẺ (CARD VIEW) */
 .qf-table, .qf-table tbody, .qf-table tr, .qf-table td { display: block; width: 100%; }
 .qf-table tr { border: 2px solid var(--navy); border-radius: 8px; margin-bottom: 16px; overflow: hidden; }
 
 /* Ô lẻ (chứa nội dung) làm tiêu đề thẻ */
 .qf-table td:nth-child(odd) { background: var(--navy-pale); font-weight: bold; padding: 10px 14px 4px; border: none; color: var(--navy); }
 /* Ô chẵn (chứa Select/Checkbox) nằm dưới tiêu đề */
 .qf-table td:nth-child(even) { padding: 4px 14px 12px; border: none; border-bottom: 1px dotted #ccc; text-align: left !important; display: flex; align-items: center; justify-content: space-between; }
 .qf-table td:last-child { border-bottom: none; }
 .qf-table .qf-sel { width: 100%; text-align: left; text-align-last: left; }
 
 /* Reset phong cách riêng cho bảng Nghề Khai Thác (vì mỗi ô đều chứa checkbox) */
 #job-checkbox-group td:nth-child(odd), 
 #job-checkbox-group td:nth-child(even) { background: #fff; font-weight: normal; padding: 12px 14px; border-bottom: 1px dotted #ccc; color: var(--text); }
 #job-checkbox-group td:last-child { border-bottom: none; }
 #job-checkbox-group .chk-label { flex-direction: row-reverse; justify-content: flex-end; gap: 12px; }
 
 /* Kết luận và Chữ ký */
 .qf-sign-area { flex-direction: column; gap: 30px; }
 .qf-btn-save  { width: 100%; padding: 14px; }
 .qf-sign-sel  { width: 100%; }
}
</style>

<form method="post" action="" id="form-bien-ban-roi-cang" class="qlslts-form">
    <?php wp_nonce_field('save_bien_ban_roi_cang', 'bien_ban_roi_cang_nonce'); ?>
    <input type="hidden" name="loai_bien_ban" value="roi_cang">

    <!-- Số mẫu -->
    <div class="qf-mau-so">Mẫu số 04</div>

    <!-- ===================== HEADER ===================== -->
    <div class="qf-header">
        <div class="qf-header-left">
            <div class="qf-org-name">Ban Quản lý Cảng cá Nghệ An</div>
            <div class="qf-unit-name">
                Cảng cá <?php echo esc_html( $port_name ? mb_strtoupper($port_name, 'UTF-8') : '...' ); ?>
            </div>
        </div>
        <div class="qf-header-right">
            <div class="qf-quoc-hieu">CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</div>
            <div class="qf-tieu-ngu">Độc lập - Tự do - Hạnh phúc</div>
        </div>
    </div>

    <!-- ===================== TIÊU ĐỀ ===================== -->
    <div class="qf-title-wrap">
        <h2 class="qf-title">Biên bản kiểm tra tàu cá rời cảng</h2>
        <div class="qf-so-bb">
            Số:
            <input type="text" name="so_bien_ban" id="so_bien_ban"
                   class="qf-inp" placeholder=".....">/<?php echo date('Y'); ?>/KT/NA-LQ
        </div>
    </div>

    <!-- ===================== THỜI GIAN + CẢNG ===================== -->
    <div class="qf-section">
        <div class="qf-row">
            <span class="qf-label" style="min-width:110px;">Tên cảng cá:</span>
            <input type="text" name="ten_cang_ca" id="ten_cang_ca"
                   class="qf-inp qf-inp--full"
                   value="<?php echo esc_attr($port_name); ?>" required>
            <span class="qf-label" style="margin-left:10px;">; Địa chỉ:</span>
            <input type="text" name="dia_chi_cang_ca" id="dia_chi_cang_ca"
                   class="qf-inp" style="flex:2;"
                   value="<?php echo esc_attr($port_address); ?>" required>
        </div>

        <div class="qf-row qf-row--time">
            <span class="qf-label">Thời gian:</span>
            <input type="number" name="thoi_gian_gio" id="thoi_gian_gio"
                   class="qf-inp qf-inp--sm qf-inp--center"
                   value="<?php echo $now_H; ?>" required style="width:48px;">
            <span class="qf-label" style="margin:0 5px;">giờ</span>
            <input type="number" name="thoi_gian_phut" id="thoi_gian_phut"
                   class="qf-inp qf-inp--sm qf-inp--center"
                   value="<?php echo $now_i; ?>" required style="width:48px;">
            <span class="qf-label" style="margin:0 5px;">phút, ngày</span>
            <input type="date" name="thoi_gian_ngay" id="thoi_gian_ngay"
                   class="qf-inp" style="width:150px;"
                   value="<?php echo $today; ?>" required>
        </div>
    </div>

    <!-- ===================== MỤC 1: ĐƠN VỊ KIỂM TRA ===================== -->
    <div class="qf-section">
        <div class="qf-section-title">1. Đơn vị kiểm tra</div>

        <div class="qf-row">
            <span class="qf-label" style="min-width:150px;">Tên đơn vị:</span>
            <input type="text" name="don_vi_kiem_tra" id="don_vi_kiem_tra"
                   class="qf-inp qf-inp--full"
                   value="<?php echo esc_attr($unit_name); ?>" required>
        </div>

        <table class="qf-info-table">
            <tr>
                <td style="width:135px;" class="qf-label">Người kiểm tra:</td>
                <td style="width:220px;">
                    <input type="text" name="nguoi_kiem_tra_1" id="nguoi_kiem_tra_1"
                           class="qf-inp" style="text-transform:uppercase;"
                           value="<?php echo esc_attr($user_name); ?>" readonly required>
                </td>
                <td style="width:80px;" class="qf-label">; Chức vụ:</td>
                <td>
                    <input type="text" name="chuc_vu_1" id="chuc_vu_1"
                           class="qf-inp"
                           value="<?php echo esc_attr($user_role_label); ?>" required>
                </td>
            </tr>
            <tr>
                <td class="qf-label">Người kiểm tra:</td>
                <td>
                    <select name="nguoi_kiem_tra_2" id="nguoi_kiem_tra_2"
                            class="qf-sel inspector-change <?php echo $has_members ? 'required-select' : ''; ?>"
                            data-target="cv2">
                        <?php echo $member_opts; ?>
                    </select>
                </td>
                <td class="qf-label">; Chức vụ:</td>
                <td>
                    <input type="text" name="chuc_vu_2" id="cv2"
                           class="qf-inp" placeholder="...">
                </td>
            </tr>
            <tr>
                <td class="qf-label">Người kiểm tra:</td>
                <td>
                    <select name="nguoi_kiem_tra_3" id="nguoi_kiem_tra_3"
                            class="qf-sel inspector-change"
                            data-target="cv3">
                        <?php echo $member_opts; ?>
                    </select>
                </td>
                <td class="qf-label">; Chức vụ:</td>
                <td>
                    <input type="text" name="chuc_vu_3" id="cv3"
                           class="qf-inp" placeholder="...">
                </td>
            </tr>
        </table>
    </div>

    <!-- ===================== MỤC 2: TÀU CÁ ===================== -->
    <div class="qf-section">
        <div class="qf-section-title">2. Kiểm tra tàu cá</div>

        <div class="qf-row">
 <span class="qf-label" style="min-width:80px;">Tên tàu:</span>
 <input type="text" name="ten_tau" id="ten_tau"
class="qf-inp" style="max-width:140px; flex:none;">
 <span class="qf-label" style="margin-left:10px; white-space:nowrap;">Số đăng ký tàu:</span>
 <div class="qf-input-group" style="max-width:350px;">
 <select id="ma_tinh_input" class="qf-sel" style="width:75px; flex:none; padding-right:5px; font-weight:bold; cursor:pointer;">
 <option value="NA" selected>NA</option>
 <option value="TH">TH</option>
 <option value="HT">HT</option>
 <option value="QB">QB</option>
 <option value="QT">QT</option>
<option value="TTH">TTH</option>
 <option value="ĐN">ĐN</option>
 <option value="QN">QN</option>
 <option value="QNg">QNg</option>
 <option value="BĐ">BĐ</option>
<option value="PY">PY</option>
 <option value="KH">KH</option>
 <option value="NT">NT</option>
 <option value="BT">BT</option>
 <option value="BV">BV</option>
 <option value="TG">TG</option>
 <option value="ST">ST</option>
 <option value="BL">BL</option>
 <option value="CM">CM</option>
 <option value="KG">KG</option>
 <option value="SG">SG</option>
 <option value="HP">HP</option>
 <option value="TB">TB</option>
 <option value="NĐ">NĐ</option>
 <option value="NB">NB</option>
 <option value="QNh">QNh</option>
 </select>
 <span style="white-space:nowrap; margin: 0 2px; font-weight: bold; color: var(--navy);">-</span>
 <input type="text" id="so_hieu_input"
class="qf-inp qf-inp--upper qf-inp--center"
placeholder="9XXXX" style="width:85px; flex:none;" autocomplete="off" required>
 <span style="white-space:nowrap; margin-right:8px; font-weight: bold; color: var(--navy);">-TS</span>
 <input type="hidden" name="so_dang_ky" id="so_dang_ky" value="">
 <button type="button" id="btn-tra-cuu" class="qf-btn-lookup"
 title="Tra cứu thông tin tàu">🔍</button>
 </div>
 </div>

        <!-- Kết quả tra cứu -->
        <div class="qf-vessel-info" id="vessel-info"></div>

        <table class="qf-info-table" style="margin-top:10px;">
            <tr>
                <td style="width:190px;" class="qf-label qf-label--req">Họ và tên chủ tàu:</td>
                <td style="flex:1;">
                    <input type="text" name="ho_ten_chu_tau" id="chu_tau"
                           class="qf-inp" required>
                </td>
                <td style="width:70px;" class="qf-label">Địa chỉ:</td>
                <td>
                    <input type="text" name="dia_chi_chu_tau" id="dia_chi_chu_tau"
                           class="qf-inp" required>
                </td>
            </tr>
            <tr>
                <td class="qf-label qf-label--req">Họ và tên thuyền trưởng:</td>
                <td>
                    <input type="text" name="ho_ten_thuyen_truong" id="thuyen_truong"
                           class="qf-inp" required>
                </td>
                <td class="qf-label">Địa chỉ:</td>
                <td>
                    <input type="text" name="dia_chi_thuyen_truong" id="dia_chi_thuyen_truong"
                           class="qf-inp" required>
                </td>
            </tr>
        </table>
    </div>

    <!-- ===================== MỤC 3: HỒ SƠ ===================== -->
    <div class="qf-section">
        <div class="qf-section-title">
            3. Kiểm tra hồ sơ
            <span style="font-weight:normal; font-size:11.5pt;"> (Ghi có hoặc không)</span>
        </div>
        <table class="qf-table">
            <tbody>
                <tr>
                    <td width="40%">Giấy chứng nhận đăng ký tàu cá</td>
                    <td width="10%">
                        <select name="hs_dang_ky_tau_ca" id="hs_dang_ky_tau_ca"
                                class="qf-sel required-select check-cond">
                            <option value="">--</option>
                            <option value="co">Có</option>
                            <option value="khong">Không</option>
                        </select>
                    </td>
                    <td width="40%">Sổ danh bạ thuyền viên tàu cá</td>
                    <td width="10%">
                        <select name="hs_danh_ba_thuyen_vien" id="hs_danh_ba_thuyen_vien"
                                class="qf-sel required-select check-cond">
                            <option value="">--</option>
                            <option value="co">Có</option>
                            <option value="khong">Không</option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <td>Giấy chứng nhận an toàn kỹ thuật tàu cá</td>
                    <td>
                        <select name="hs_an_toan_ky_thuat" id="hs_an_toan_ky_thuat"
                                class="qf-sel required-select check-cond">
                            <option value="">--</option>
                            <option value="co">Có</option>
                            <option value="khong">Không</option>
                        </select>
                    </td>
                    <td>Văn bằng, chứng chỉ thuyền trưởng</td>
                    <td>
                        <select name="hs_van_bang_thuyen_truong" id="hs_van_bang_thuyen_truong"
                                class="qf-sel required-select check-cond">
                            <option value="">--</option>
                            <option value="co">Có</option>
                            <option value="khong">Không</option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <td>Giấy phép khai thác thủy sản</td>
                    <td>
                        <select name="hs_giay_phep_khai_thac" id="hs_giay_phep_khai_thac"
                                class="qf-sel required-select check-cond">
                            <option value="">--</option>
                            <option value="co">Có</option>
                            <option value="khong">Không</option>
                        </select>
                    </td>
                    <td>Văn bằng, chứng chỉ máy trưởng</td>
                    <td>
                        <select name="hs_van_bang_may_truong" id="hs_van_bang_may_truong"
                                class="qf-sel required-select check-cond">
                            <option value="">--</option>
                            <option value="co">Có</option>
                            <option value="khong">Không</option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <td>Nhật ký khai thác thủy sản / nhật ký thu mua...</td>
                    <td>
                        <select name="hs_nhat_ky" id="hs_nhat_ky"
                                class="qf-sel required-select check-cond">
                            <option value="">--</option>
                            <option value="co">Có</option>
                            <option value="khong">Không</option>
                        </select>
                    </td>
                    <td>Giấy chứng nhận ATTP theo quy định</td>
                    <td>
                        <select name="hs_attp" id="hs_attp"
                                class="qf-sel required-select check-cond">
                            <option value="">--</option>
                            <option value="co">Có</option>
                            <option value="khong">Không</option>
                        </select>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- ===================== MỤC 4: KIỂM TRA THỰC TẾ ===================== -->
    <div class="qf-section">
        <div class="qf-section-title">4. Kiểm tra thực tế</div>

        <div style="font-size:12.5pt; font-weight:bold; font-style:italic; margin-bottom:8px; color:var(--navy);">
            4.1. Trang thiết bị trên tàu
            <span style="font-weight:normal;">(Ghi đủ (Đ) hoặc thiếu (T))</span>
        </div>
        <table class="qf-table">
            <tbody>
                <tr>
                    <td width="35%">Trang thiết bị hàng hải</td>
                    <td width="15%">
                        <select name="tt_trang_thiet_bi_hang_hai" id="tt_trang_thiet_bi_hang_hai"
                                class="qf-sel required-select check-cond">
                            <option value="">--</option>
                            <option value="du">Đ</option>
                            <option value="thieu">T</option>
                        </select>
                    </td>
                    <td width="35%">Cứu sinh, cứu hỏa</td>
                    <td width="15%">
                        <select name="tt_cuu_sinh_cuu_hoa" id="tt_cuu_sinh_cuu_hoa"
                                class="qf-sel required-select check-cond">
                            <option value="">--</option>
                            <option value="du">Đ</option>
                            <option value="thieu">T</option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <td>Thông tin liên lạc, tín hiệu</td>
                    <td>
                        <select name="tt_thong_tin_lien_lac" id="tt_thong_tin_lien_lac"
                                class="qf-sel required-select check-cond">
                            <option value="">--</option>
                            <option value="du">Đ</option>
                            <option value="thieu">T</option>
                        </select>
                    </td>
                    <td>Giám sát hành trình</td>
                    <td>
                        <select name="tt_giam_sat_hanh_trinh" id="tt_giam_sat_hanh_trinh"
                                class="qf-sel required-select check-cond">
                            <option value="">--</option>
                            <option value="du">Đ</option>
                            <option value="thieu">T</option>
                        </select>
                    </td>
                </tr>
            </tbody>
        </table>

        <div style="font-size:12.5pt; font-weight:bold; font-style:italic; margin:14px 0 8px; color:var(--navy);">
            4.2. Loại nghề khai thác thủy sản và đánh dấu tàu cá
            <span style="font-weight:normal;">(Tích dấu "x" vào ô tương ứng)</span>
        </div>
        <table class="qf-table" id="job-checkbox-group">
            <tbody>
                <tr>
                    <td width="25%">
                        <label class="chk-label">
                            Lưới kéo
                            <input type="checkbox" name="nghe_luoi_keo" value="1"
                                   class="qf-chk job-option check-cond">
                        </label>
                    </td>
                    <td width="25%">
                        <label class="chk-label">
                            Lưới vây
                            <input type="checkbox" name="nghe_luoi_vay" value="1"
                                   class="qf-chk job-option check-cond">
                        </label>
                    </td>
                    <td width="25%">
                        <label class="chk-label">
                            Nghề chụp
                            <input type="checkbox" name="nghe_nghe_chup" value="1"
                                   class="qf-chk job-option check-cond">
                        </label>
                    </td>
                    <td width="25%">
                        <div style="display:flex; align-items:center; gap:6px;">
                            <span>Nghề khác:</span>
                            <input type="text" name="nghe_khai_thac" id="nghe_khai_thac"
                                   class="qf-inp" style="width:55px; text-align:center;"
                                   placeholder="...">
                            <input type="checkbox" name="nghe_khac" value="1"
                                   class="qf-chk job-option check-cond">
                        </div>
                    </td>
                </tr>
                <tr>
                    <td>
                        <label class="chk-label">
                            Nghề câu
                            <input type="checkbox" name="nghe_cau" value="1"
                                   class="qf-chk job-option check-cond">
                        </label>
                    </td>
                    <td>
                        <label class="chk-label">
                            Lưới rê
                            <input type="checkbox" name="nghe_luoi_re" value="1"
                                   class="qf-chk job-option check-cond">
                        </label>
                    </td>
                    <td>
                        <label class="chk-label">
                            Nghề lồng, bẫy
                            <input type="checkbox" name="nghe_long_bay" value="1"
                                   class="qf-chk job-option check-cond">
                        </label>
                    </td>
                    <td>
                        <label class="chk-label">
                            <strong>Đánh dấu tàu cá</strong>
                            <input type="checkbox" name="nghe_danh_dau_tau_ca"
                                   id="danh_dau_tau_ca" value="1"
                                   class="qf-chk check-cond">
                        </label>
                    </td>
                </tr>
            </tbody>
        </table>

        <div class="qf-row" style="margin-top:10px; align-items:center;">
            <span class="qf-label qf-label--bold" style="font-style:italic; min-width:230px;">
                4.3. Số lượng thuyền viên tàu cá:
            </span>
            <select name="so_luong_thuyen_vien" id="so_luong_thuyen_vien"
                    class="qf-sel" style="width:70px; flex:none;">
                <?php
                for ( $i = 4; $i <= 30; $i++ ) {
                    $selected = ($i == 5) ? 'selected' : '';
                    echo '<option value="' . $i . '" ' . $selected . '>' . $i . '</option>';
                }
                ?>
            </select>
            <span class="qf-label" style="margin-left:6px;">người</span>
        </div>
    </div>

    <!-- ===================== MỤC 5: ĐÃ NỘP BÁO CÁO ===================== -->
    <div class="qf-section">
        <div class="qf-section-title">5. Đã nộp báo cáo khai thác, nhật ký khai thác, thu mua chuyển tải</div>
        <table class="qf-table">
            <tbody>
                <tr>
                    <td width="40%">Báo cáo khai thác thủy sản</td>
                    <td width="10%" style="text-align:center;">
                        <input type="checkbox" name="da_nop_bao_cao_khai_thac"
                               value="1" class="qf-chk">
                    </td>
                    <td width="40%">Nhật ký khai thác / thu mua chuyển tải</td>
                    <td width="10%" style="text-align:center;">
                        <input type="checkbox" name="da_nop_nhat_ky_thu_mua"
                               value="1" class="qf-chk">
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- ===================== MỤC 6: KẾT LUẬN ===================== -->
    <div class="qf-section">
        <div class="qf-section-title">6. Kết luận kiểm tra</div>
        <div class="qf-row">
            <span>—</span>
            <select name="ket_luan_kiem_tra" id="ket_luan_kiem_tra"
                    class="qf-sel qf-sel--locked" style="font-weight:bold;">
                <option value="Tàu cá đủ điều kiện rời cảng">
                    Tàu cá đủ điều kiện rời cảng
                </option>
                <option value="Tàu cá không đủ điều kiện rời cảng">
                    Tàu cá không đủ điều kiện rời cảng
                </option>
            </select>
        </div>
        <input type="hidden" name="ket_luan_tinh_trang_tau"
               id="ket_luan_tinh_trang_tau" value="khong_du_dieu_kien">
    </div>

    <!-- ===================== CHỮ KÝ ===================== -->
    <div class="qf-sign-area">
        <div class="qf-sign-box">
            <div class="qf-sign-title">Chủ tàu / Thuyền trưởng</div>
            <span class="qf-sign-subtitle">(Ký, ghi rõ họ và tên)</span>
            <select name="chu_tau_ky" id="sign_chu_tau"
                    class="qf-sign-sel required-select">
                <option value="">-- Chọn người ký --</option>
            </select>
            <hr class="qf-sign-sep">
        </div>
        <div class="qf-sign-box">
            <div class="qf-sign-title">Đại diện đơn vị kiểm tra</div>
            <span class="qf-sign-subtitle">(Ký, đóng dấu xác nhận)</span>
            <select name="dv_kiem_tra_ky" id="sign_dv_kiem_tra"
                    class="qf-sign-sel required-select">
                <option value="<?php echo esc_attr($user_name); ?>" selected>
                    <?php echo esc_html($user_name); ?>
                </option>
            </select>
            <hr class="qf-sign-sep">
        </div>
    </div>

    <!-- ===================== NÚT LƯU ===================== -->
    <div class="qf-actions">
        <button type="submit" name="submit_bien_ban_roi_cang"
                id="btn-save" class="qf-btn-save">
            💾 Lưu biên bản rời cảng
        </button>
    </div>

</form>

<?php
// ===================== MODAL THÀNH CÔNG (GIỮ NGUYÊN LOGIC PHP) =====================
if ( isset($_GET['roi_cang_saved']) && $_GET['roi_cang_saved'] == '1' && isset($_GET['bien_ban_id']) ) :
    $view_url  = isset($_GET['roi_cang_url'])
                 ? esc_url($_GET['roi_cang_url'])
                 : esc_url(get_permalink(intval($_GET['bien_ban_id'])));
    $close_url = esc_url( remove_query_arg( array('roi_cang_saved','bien_ban_id','roi_cang_url') ) );
?>
<div class="qf-modal-overlay">
    <div class="qf-modal-box">
        <span style="font-size:48px; display:block; margin-bottom:12px;">✅</span>
        <h3>LƯU THÀNH CÔNG!</h3>
        <p style="color:#666; font-family:-apple-system,'Segoe UI',sans-serif; font-size:12pt; margin-bottom:0;">
            Biên bản rời cảng đã được ghi nhận vào hệ thống.
        </p>
        <div class="qf-modal-actions">
            <a href="<?php echo $view_url; ?>" target="_blank"
               class="qf-modal-btn qf-modal-btn--primary">
                🖨️ Xem &amp; in ngay
            </a>
            <a href="<?php echo $close_url; ?>"
               class="qf-modal-btn qf-modal-btn--close">
                Đóng
            </a>
        </div>
    </div>
</div>
<?php endif; ?>

<div id="qlslts-gsl48h-modal-roi-cang" class="qf-modal-overlay" style="display:none;">
    <div class="qf-modal-box">
        <span style="font-size:42px;display:block;margin-bottom:10px;">⚠️</span>
        <h3>Không thể lập hồ sơ</h3>
        <p style="color:#666;font-family:-apple-system,'Segoe UI',sans-serif;font-size:12pt;margin-bottom:0;">
            Tàu này chưa bốc dỡ sản lượng.
        </p>
        <div class="qf-modal-actions">
            <button type="button" id="qlslts-gsl48h-close-roi-cang" class="qf-modal-btn qf-modal-btn--primary">
                Đã hiểu
            </button>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {

 var isGsl48hLocked = false;

 function showGsl48hModal() {
 var modal = document.getElementById('qlslts-gsl48h-modal-roi-cang');
 if (modal) modal.style.display = 'flex';
 }

 var closeGuardBtn = document.getElementById('qlslts-gsl48h-close-roi-cang');
 if (closeGuardBtn) {
 closeGuardBtn.addEventListener('click', function() {
 var modal = document.getElementById('qlslts-gsl48h-modal-roi-cang');
 if (modal) modal.style.display = 'none';
 });
 }

 function lockSaveByGsl48h(locked) {
 var btn = $('#btn-save');
 isGsl48hLocked = !!locked;
 if (isGsl48hLocked) {
 btn.addClass('btn-disabled-style').css({ pointerEvents: 'none', background: '#aaa' });
 btn.attr('title', 'Tàu này chưa bốc dỡ sản lượng');
 } else {
 btn.removeClass('btn-disabled-style').css({ pointerEvents: '', background: '' });
 btn.attr('title', '');
 }
 }

 /* =================================================================
TỰ ĐỘNG XỬ LÝ SỐ ĐĂNG KÝ VÀ TRA CỨU KHI BLUR
================================================================= */
 function updateHiddenSDK() {
 var maTinh = $('#ma_tinh_input').val().trim().toUpperCase();
 var raw = $('#so_hieu_input').val().trim().toUpperCase();
 
 if (raw === '') {
 $('#so_dang_ky').val('');
return;
 }
 
 var regexPrefix = new RegExp('^' + maTinh + '-?', 'gi');
 var mid = raw.replace(regexPrefix, '').replace(/-?TS$/gi, '');
 
 $('#so_hieu_input').val(mid);
 $('#so_dang_ky').val(maTinh + '-' + mid + '-TS');
 }

 $('#ma_tinh_input, #so_hieu_input').on('change input', function() {
 updateHiddenSDK();
 });

 $('#so_hieu_input').on('blur', function() {
 updateHiddenSDK();
 var sdk = $('#so_dang_ky').val();
 if (sdk && sdk.length >= 8) {
 $('#btn-tra-cuu').trigger('click');
 }
 });

 $('#btn-tra-cuu').on('mousedown', function() {
 updateHiddenSDK();
 });

    /* =================================================================
       THAY ĐỔI NGƯỜI KIỂM TRA → TỰ ĐIỀN CHỨC VỤ (GIỮ NGUYÊN)
       ================================================================= */
    $('.inspector-change').change(function() {
        var role     = $(this).find('option:selected').data('chucvu');
        var targetId = $(this).data('target');
        if (targetId) $('#' + targetId).val(role ? role : '');
        updateInspectorSignOptions();
    });

    function updateInspectorSignOptions() {
        var n1      = $('#nguoi_kiem_tra_1').val();
        var n2      = $('select[name="nguoi_kiem_tra_2"]').val();
        var n3      = $('select[name="nguoi_kiem_tra_3"]').val();
        var $sel    = $('#sign_dv_kiem_tra');
        var current = $sel.val();
        $sel.empty();
        if (n1) $sel.append('<option value="' + n1 + '">' + n1 + '</option>');
        if (n2) $sel.append('<option value="' + n2 + '">' + n2 + '</option>');
        if (n3) $sel.append('<option value="' + n3 + '">' + n3 + '</option>');
        if (current) $sel.val(current);
    }

    /* =================================================================
       CẬP NHẬT OPTIONS CHỮ KÝ CHỦ TÀU (GIỮ NGUYÊN)
       ================================================================= */
    function updateOwnerCaptainSignOptions() {
        var ct      = $('#chu_tau').val();
        var tt      = $('#thuyen_truong').val();
        var $sel    = $('#sign_chu_tau');
        var current = $sel.val();

        $sel.empty();
        $sel.append('<option value="">-- Chọn người ký --</option>');
        if (ct) $sel.append('<option value="' + ct + '">' + ct + ' (Chủ tàu)</option>');
        if (tt && tt !== ct) $sel.append('<option value="' + tt + '">' + tt + ' (Thuyền trưởng)</option>');

        if (ct)       { $sel.val(ct); }
        else if (tt)  { $sel.val(tt); }
        if (current && (current === ct || current === tt)) $sel.val(current);
    }
    $('#chu_tau, #thuyen_truong').on('input change blur keyup', updateOwnerCaptainSignOptions);

    /* =================================================================
       KẾT LUẬN TỰ ĐỘNG (GIỮ NGUYÊN — logic nghiệp vụ quan trọng)
       ================================================================= */
    $('.check-cond').on('change', checkConditionAndSetConclusion);

    function checkConditionAndSetConclusion() {
        var isEligible = true;
        $('select[id^="hs_"]').each(function() { if ($(this).val() !== 'co') isEligible = false; });
        $('select[id^="tt_"]').each(function() { if ($(this).val() !== 'du') isEligible = false; });
        if ($('.job-option:checked').length === 0) isEligible = false;
        if (!$('#danh_dau_tau_ca').is(':checked')) isEligible = false;

        var txt = isEligible ? 'Tàu cá đủ điều kiện rời cảng'
                             : 'Tàu cá không đủ điều kiện rời cảng';
        var val = isEligible ? 'du_dieu_kien' : 'khong_du_dieu_kien';

        $('#ket_luan_kiem_tra').val(txt);
        $('#ket_luan_tinh_trang_tau').val(val);
    }

    /* =================================================================
       TRA CỨU TÀU — REST API (GIỮ NGUYÊN)
       ================================================================= */
    $('#btn-tra-cuu').click(function(e) {
        e.preventDefault();
        updateHiddenSDK();
        var sdk = $('#so_dang_ky').val();
        var btn = $(this);
        if (!sdk) return;

        var origText = btn.text();
        btn.text('⏳').prop('disabled', true);

        $.ajax({
            url:    qlsltsVars.rest + '/vessels/' + encodeURIComponent(sdk),
            method: 'GET',
            beforeSend: function(xhr) {
                xhr.setRequestHeader('X-WP-Nonce', qlsltsVars.nonce);
            },
            success: function(res) {
                btn.text(origText).prop('disabled', false);
                if (res && res.so_dang_ky) {
                    $('#ten_tau').val(res.ten_tau || '');
                    $('#chu_tau').val(res.chu_tau || '');
                    $('#dia_chi_chu_tau').val(res.dia_chi || '');
                    $('#thuyen_truong').val(res.thuyen_truong || res.chu_tau || '');
                    $('#dia_chi_thuyen_truong').val(res.dia_chi_thuyen_truong || res.dia_chi || '');;

                    // Hiển thị thông tin tàu
                    var info = '✅ Tàu đã có trong hệ thống &nbsp;|&nbsp; ' +
                               'Chủ tàu: <span>' + (res.chu_tau || '') + '</span>' +
                               (res.chieu_dai ? ' &nbsp;|&nbsp; Chiều dài: <span>' + res.chieu_dai + 'm</span>' : '') +
                               (res.nghe_chinh ? ' &nbsp;|&nbsp; Nghề: <span>' + res.nghe_chinh + '</span>' : '');
                    $('#vessel-info').html(info).addClass('show');

                    updateOwnerCaptainSignOptions();

                    // Auto-map nghề khai thác vào checkbox
                    $('.job-option').prop('checked', false);
                    if (res.nghe_chinh) {
                        var n = res.nghe_chinh.toLowerCase();
                        if      (n.includes('kéo'))  $('input[name="nghe_luoi_keo"]').prop('checked', true);
                        else if (n.includes('vây'))  $('input[name="nghe_luoi_vay"]').prop('checked', true);
                        else if (n.includes('chụp')) $('input[name="nghe_nghe_chup"]').prop('checked', true);
                        else if (n.includes('câu'))  $('input[name="nghe_cau"]').prop('checked', true);
                        else if (n.includes('rê'))   $('input[name="nghe_luoi_re"]').prop('checked', true);
                        else                         $('input[name="nghe_khac"]').prop('checked', true);
                    }
                    if (res.gsl_48h_ok === false) {
                        lockSaveByGsl48h(true);
                        showGsl48hModal();
                    } else {
                        lockSaveByGsl48h(false);
                    }
                    checkConditionAndSetConclusion();
                } else {
                    $('#vessel-info')
                        .html('⚠️ Không tìm thấy tàu <strong>' + sdk + '</strong>.')
                        .addClass('show')
                        .css({'background':'#fffbe6','border-color':'#ffe58f','color':'#614700'});
                    alert('Không tìm thấy tàu.');
                }
            },
            error: function() {
                btn.text(origText).prop('disabled', false);
                alert('Lỗi kết nối.');
            }
        });
    });

    /* =================================================================
       VALIDATION KHI BẤM LƯU (GIỮ NGUYÊN)
       ================================================================= */
    $('#btn-save').click(function(e) {
        if (isGsl48hLocked) {
            e.preventDefault();
            showGsl48hModal();
            return false;
        }
        var errors = [];
        var ids    = ['ten_cang_ca','dia_chi_cang_ca','thoi_gian_gio','thoi_gian_phut',
                      'thoi_gian_ngay','don_vi_kiem_tra','nguoi_kiem_tra_1','chuc_vu_1',
                      'so_dang_ky','chu_tau','dia_chi_chu_tau',
                      'thuyen_truong','dia_chi_thuyen_truong','so_luong_thuyen_vien'];

        ids.forEach(function(id) {
 var el = $('#' + id);
 if (!el.val()) {
 el.addClass('qf-inp--error qf-sel--error');
 if (id === 'so_dang_ky') $('#so_hieu_input').addClass('qf-inp--error');
 errors.push('Thiếu: ' + id);
 } else {
 el.removeClass('qf-inp--error qf-sel--error');
 if (id === 'so_dang_ky') $('#so_hieu_input').removeClass('qf-inp--error');
 }
 });

        $('.required-select').each(function() {
            if (!$(this).val()) {
                $(this).addClass('qf-sel--error');
                var nm = $(this).attr('name');
                if      (nm === 'nguoi_kiem_tra_2') errors.push('Chưa chọn Người kiểm tra 2');
                else if (nm === 'chu_tau_ky')       errors.push('Chưa chọn Người ký (Chủ tàu)');
                else                                errors.push('Chưa chọn mục bắt buộc');
            } else {
                $(this).removeClass('qf-sel--error');
            }
        });

        if ($('.job-option:checked').length === 0) {
            errors.push('Chưa chọn Nghề khai thác');
        }
        if (!$('#danh_dau_tau_ca').is(':checked')) {
            $('#danh_dau_tau_ca').addClass('qf-chk--error');
            errors.push('Chưa tích Đánh dấu tàu cá');
        } else {
            $('#danh_dau_tau_ca').removeClass('qf-chk--error');
        }

        if (errors.length > 0) {
            e.preventDefault();
            $('html, body').animate({
                scrollTop: $('.qf-inp--error, .qf-sel--error').first().offset().top - 100
            }, 500);
            alert('⚠️ VUI LÒNG BỔ SUNG:\n- ' + [...new Set(errors)].join('\n- '));
            return false;
        }
    });

    /* =================================================================
       KHỞI TẠO
       ================================================================= */
    updateOwnerCaptainSignOptions();
    checkConditionAndSetConclusion();
    lockSaveByGsl48h(false);
});
</script>