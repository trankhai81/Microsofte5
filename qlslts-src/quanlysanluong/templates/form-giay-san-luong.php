<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * ==========================================================================
 * 1. LOGIC PHP: CHUẨN BỊ DỮ LIỆU (GIỮ NGUYÊN)
 * ==========================================================================
 */
$just_saved = ( isset($_GET['gsl_saved']) && $_GET['gsl_saved'] == '1' );
$saved_id   = isset($_GET['gsl_id']) ? intval($_GET['gsl_id']) : 0;
$saved_link = $saved_id ? get_permalink($saved_id) : '#';

$current_user_id = get_current_user_id();
$is_admin        = current_user_can('manage_options');

// Lấy ID cảng ưu tiên từ tham số URL, nếu không có thì lấy từ hồ sơ user
$port_id = isset($_GET['port_id_filter']) ? intval($_GET['port_id_filter']) : get_user_meta(get_current_user_id(), 'cang_ca_id', true);

// Nếu không tìm thấy port_id, thử lấy biến user_port_id từ controller truyền sang
if (!$port_id && isset($user_port_id)) {
    $port_id = $user_port_id;
}

$term = get_term((int)$port_id, 'cang_ca');

// Nếu có term hợp lệ thì lấy tên, nếu không sẽ dùng biến dự phòng hoặc hiện lỗi để dễ tìm
if ($term && !is_wp_error($term)) {
    $port_name = $term->name;
} else {
    $port_name = $port_id ? "CẢNG ID: " . $port_id : 'CHƯA GÁN CẢNG';
}

$formatted_officers = [];
if ($port_id) {
    $args_user = array('meta_query' => array(array('key' => 'cang_ca_id', 'value' => $port_id, 'compare' => '=')));
    $raw_users = get_users($args_user);
    foreach ( $raw_users as $u ) {
        $formatted_officers[] = ['id' => $u->ID, 'display' => $u->display_name, 'full_label' => $u->display_name];
    }
}

global $wpdb;
$table_tau = $wpdb->prefix . 'qlslts_tau_ca';
$tau_ca_data = [];
if( $wpdb->get_var("SHOW TABLES LIKE '$table_tau'") == $table_tau ) {
    $results = $wpdb->get_results("SELECT so_dang_ky, chu_tau FROM $table_tau");
    foreach($results as $row){ $tau_ca_data[] = ['full_so' => $row->so_dang_ky, 'ten' => $row->chu_tau]; }
}

$species_config    = get_option('qlslts_species_config', []);
$current_date_only = current_time('d/m/Y');
$d = date_i18n('d'); $m = date_i18n('m'); $y = date_i18n('Y');

// Tên cảng rút gọn cho dòng chữ ký (bỏ tiền tố "CẢNG CÁ ")
$port_name_short = str_replace('CẢNG CÁ ', '', mb_strtoupper($port_name, 'UTF-8'));
?>
<style>
/* =====================================================================
   CSS VARIABLES & RESET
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
    --font-main:   "Times New Roman", Times, serif;
    --font-ui:     -apple-system, "Segoe UI", sans-serif;
}

/* =====================================================================
WRAPPER FORM — A4 NGANG
===================================================================== */
.qlslts-form {
 max-width: 1200px; /* Đã nới rộng thêm để chuẩn kích thước A4 xoay ngang */
 margin: 0 auto;
 background: #fff;
 font-family: var(--font-main);
 font-size: 13pt;
 line-height: 1.6;
 border: 1px solid var(--navy-border);
 border-top: 5px solid var(--navy);
 box-shadow: 0 4px 24px rgba(26,58,92,.13);
 padding: 32px 44px 44px;
 position: relative;
}
.qlslts-form::before {
    content: '';
    position: absolute;
    top: 0; right: 0;
    width: 0; height: 0;
    border-style: solid;
    border-width: 0 44px 44px 0;
    border-color: transparent var(--navy-pale) transparent transparent;
}

/* =====================================================================
   HEADER
   ===================================================================== */
.qf-org-block {
    font-size: 13pt;
    font-weight: bold;
    text-transform: uppercase;
    line-height: 1.5;
    margin-bottom: 18px;
}
.qf-org-sub {
    display: inline-block;
    border-bottom: 2px solid var(--navy);
    color: var(--navy);
    padding-bottom: 1px;
}

/* =====================================================================
   TIÊU ĐỀ
   ===================================================================== */
.qf-title {
    text-align: center;
    font-size: 17pt;
    font-weight: bold;
    text-transform: uppercase;
    color: var(--navy);
    letter-spacing: .5px;
    margin-bottom: 22px;
    padding-bottom: 16px;
    border-bottom: 1.5px solid var(--navy-border);
}

/* =====================================================================
   BANNER KHÓA FORM
   ===================================================================== */
.lock-banner {
    background: #fff8e1;
    border: 1.5px solid #f9a825;
    border-left: 5px solid #f9a825;
    border-radius: 3px;
    padding: 9px 16px;
    margin-bottom: 16px;
    font-family: var(--font-ui);
    font-size: 11.5pt;
    color: #5d4037;
    display: flex;
    align-items: center;
    gap: 10px;
}
.lock-banner.hidden { display: none; }
.locked { opacity: .4; pointer-events: none; }

/* =====================================================================
   THÔNG TIN ĐẦU FORM
   ===================================================================== */
.qf-info-block { margin-bottom: 18px; }
.qf-info-row {
    display: flex;
    align-items: baseline;
    margin-bottom: 11px;
    font-size: 13pt;
    gap: 6px;
    flex-wrap: wrap;
}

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
    transition: border-color .2s, background .2s;
    border-radius: 0;
}
.qf-inp:focus { border-bottom: 2px solid var(--navy); background: #f0f5fb; }
.qf-inp::placeholder { color: #bbb; font-style: italic; font-weight: normal; font-size: 11pt; }
.qf-inp--full { flex: 1; min-width: 120px; }
.qf-inp--upper { text-transform: uppercase; }
.qf-inp--center { text-align: center; }
.qf-inp:disabled { background: #f5f6f7 !important; opacity: .5; cursor: not-allowed; }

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
    flex: 1;
    max-width: 420px;
}
.qf-sel:focus {
    border-bottom: 2px solid var(--navy);
    background-color: #f0f5fb;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%231a3a5c' stroke-width='1.5' fill='none'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 2px center;
}
.qf-sel:disabled { background: #f5f6f7 !important; opacity: .5; cursor: not-allowed; }

/* NÚT TRA CỨU */
.qf-btn-lookup {
    flex-shrink: 0;
    background: var(--navy);
    color: #fff;
    border: none;
    border-radius: 3px;
    padding: 4px 12px;
    font-size: 11pt;
    font-family: var(--font-ui);
    cursor: pointer;
    height: 28px;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    transition: background .2s;
    white-space: nowrap;
}
.qf-btn-lookup:hover { background: var(--navy-light); }

/* KẾT QUẢ TRA CỨU */
.vessel-result {
    display: none;
    background: #f0faf5;
    border: 1px solid #b7eb8f;
    border-radius: 3px;
    padding: 6px 12px;
    font-size: 11pt;
    font-family: var(--font-ui);
    color: #135200;
    margin-top: 6px;
    flex-wrap: wrap;
    gap: 10px;
}
.vessel-result.show { display: flex; }
.vessel-result span { font-weight: 600; }

/* =====================================================================
   BẢNG 7 CỘT — DESKTOP
   ===================================================================== */
.gsl-table-wrap { overflow-x: auto; margin: 6px 0 20px; }
.gsl-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 700px;
    table-layout: fixed;
    font-size: 12.5pt;
}
.gsl-table .row-title th {
    background: var(--navy);
    color: #fff;
    border: 1.5px solid var(--navy-light);
    padding: 9px 10px;
    text-align: center;
    font-size: 13pt;
    font-weight: bold;
    letter-spacing: .5px;
    text-transform: uppercase;
}
.gsl-table .row-species th {
    border: 1.5px solid #999;
    padding: 6px 4px 8px;
    vertical-align: top;
    background: #fff;
}
.gsl-table .row-species th .sp-label {
    font-weight: bold;
    font-size: 12pt;
    display: block;
    margin-bottom: 4px;
    color: var(--navy);
}
.gsl-table .row-species th select {
    font-size: 11.5pt;
    max-width: 100%;
    width: 100%;
}
.weight-hint {
    font-size: 10pt;
    color: var(--navy-light);
    margin-top: 3px;
    font-style: italic;
    text-align: center;
    min-height: 14px;
}
.gsl-table tbody tr td {
    border: 1.5px dotted #bbb;
    padding: 5px 6px;
    vertical-align: top;
    background: #fff;
    height: 38px;
}
.gsl-table tbody tr:hover td { background: #f9fbfc; }
.gsl-table tbody tr td input.qf-inp { width: 100%; font-size: 12.5pt; text-align: center; }
.gsl-table tbody tr td.disabled-col { background: #f5f6f7; }
.gsl-table tbody tr td.disabled-col input { opacity: .35; pointer-events: none; }
.gsl-table tfoot tr td {
    border: 1.5px solid #999;
    padding: 8px 10px;
    background: var(--navy-pale);
    font-weight: bold;
    font-size: 13pt;
}
.grand-total-val {
    font-size: 16pt;
    font-weight: bold;
    color: var(--accent);
    text-align: center;
}

/* Lỗi validation */
#validation-error-msg {
    display: none;
    background: #fff2f2;
    color: var(--accent);
    padding: 12px 16px;
    border: 1.5px solid var(--accent);
    border-left: 5px solid var(--accent);
    border-radius: 3px;
    margin: 12px 0;
    font-family: var(--font-ui);
    font-size: 11.5pt;
    font-weight: bold;
}

/* =====================================================================
   MOBILE: CARD THEO LOÀI
   ===================================================================== */
.gsl-mobile-view { display: none; }
@media screen and (max-width: 760px) {
    .gsl-table-wrap  { display: none; }
    .gsl-mobile-view { display: block; }
    .gsl-card { border: 2px solid var(--navy); border-radius: 8px; margin-bottom: 12px; overflow: hidden; }
    .gsl-card-head { background: var(--navy); color: #fff; padding: 9px 14px; font-weight: bold; font-size: 12pt; }
    .gsl-card-body { padding: 12px 14px; }
    .gsl-card-body .qf-sel,
    .gsl-card-body .qf-inp { font-size: 15pt; width: 100%; }
    .gsl-mobile-total {
        font-size: 16pt; font-weight: bold; text-align: center;
        color: var(--accent); padding: 12px;
        background: var(--navy-pale); border-radius: 4px; margin-top: 8px;
    }
}

/* =====================================================================
   KHU VỰC CHỮ KÝ
   ===================================================================== */
.qf-sign-area {
    display: flex;
    gap: 20px;
    margin-top: 30px;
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
.qf-sign-name {
    border: none;
    border-bottom: 1.5px dotted var(--border-dot);
    background: transparent;
    font-family: var(--font-main);
    font-size: 13pt;
    font-weight: bold;
    color: var(--navy);
    text-align: center;
    width: 80%;
    padding: 2px 4px;
    outline: none;
    text-transform: uppercase;
}
.qf-sign-name:focus { border-bottom: 2px solid var(--navy); background: #f0f5fb; }
.qf-sign-date {
    font-style: italic;
    font-size: 11.5pt;
    color: var(--text-light);
    margin-bottom: 4px;
}

/* =====================================================================
   NÚT LƯU
   ===================================================================== */
.qf-actions {
    margin-top: 26px;
    text-align: center;
    border-top: 1px solid var(--navy-border);
    padding-top: 22px;
}
.qf-btn-save {
    background: var(--navy);
    color: #fff;
    border: none;
    border-radius: 3px;
    padding: 13px 48px;
    font-size: 14pt;
    font-family: var(--font-ui);
    font-weight: bold;
    cursor: pointer;
    letter-spacing: .5px;
    text-transform: uppercase;
    min-width: 240px;
    box-shadow: 0 3px 10px rgba(26,58,92,.35);
    transition: background .2s, box-shadow .2s, transform .1s;
}
.qf-btn-save:hover {
    background: var(--navy-light);
    box-shadow: 0 5px 18px rgba(26,58,92,.45);
    transform: translateY(-1px);
}
.qf-btn-save:disabled {
    background: #aaa;
    cursor: not-allowed;
    transform: none;
    box-shadow: none;
}

/* =====================================================================
   MODAL THÀNH CÔNG
   ===================================================================== */
.gsl-modal {
    display: none;
    position: fixed;
    z-index: 9999;
    inset: 0;
    background: rgba(26,58,92,.75);
    align-items: center;
    justify-content: center;
    padding: 20px;
}
.gsl-modal.is-open { display: flex; }
.gsl-modal-box {
    background: #fff;
    border-radius: 6px;
    border-top: 5px solid var(--navy);
    padding: 32px 28px;
    max-width: 420px;
    width: 100%;
    text-align: center;
    box-shadow: 0 12px 40px rgba(0,0,0,.3);
}
.gsl-modal-icon { font-size: 48px; margin-bottom: 12px; display: block; }
.gsl-modal-title {
    font-family: var(--font-main);
    font-size: 18pt;
    font-weight: bold;
    color: var(--navy);
    margin: 0 0 8px;
}
.gsl-modal-desc { font-family: var(--font-ui); font-size: 12pt; color: #555; margin: 0 0 20px; }
.gsl-modal-actions { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }
.btn-modal {
    padding: 10px 22px;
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
.btn-view-print { background: var(--navy); color: #fff; }
.btn-view-print:hover { background: var(--navy-light); color: #fff; }
.btn-close-modal { background: #f0f0f1; color: #3c434a; border: 1px solid #c3c4c7; }
.btn-close-modal:hover { background: #dcdcde; }

/* =====================================================================
   RESPONSIVE
   ===================================================================== */
@media (max-width: 680px) {
    .qlslts-form { padding: 20px 16px 28px; }
    .qf-info-row { display: block; }
    .qf-sign-area { flex-direction: column; }
    .qf-btn-save { width: 100%; padding: 14px; }
    .qf-sign-name { width: 100%; }
}

/* =====================================================================
   IN ẤN — A4 NGANG
   ===================================================================== */
@media print {
    body > *:not(.qlslts-form) { display: none !important; }
    body { background: #fff !important; padding: 0 !important; margin: 0 !important; }
    .qlslts-form {
        max-width: 100% !important;
        border: none !important;
        box-shadow: none !important;
        padding: 6mm 8mm !important;
        margin: 0 !important;
    }
    .qlslts-form::before { display: none; }
    .qf-actions, .lock-banner, .vessel-result, #btn-tra-cuu, .gsl-modal { display: none !important; }
    @page { size: A4 landscape; margin: 8mm 10mm; }
    .gsl-table-wrap { overflow: visible !important; display: block !important; }
    .gsl-table { min-width: unset !important; width: 100% !important; font-size: 10.5pt !important; }
    .gsl-table .row-title th {
        background: #1a3a5c !important;
        color: #fff !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
        font-size: 11pt !important;
    }
    .gsl-table .row-species th { font-size: 10.5pt !important; padding: 4px 3px 6px !important; }
    .gsl-table .row-species th .sp-label { font-size: 10pt !important; }
    .gsl-table tbody tr td { height: 26px !important; padding: 3px 4px !important; }
    .gsl-table tfoot td {
        background: #eef3f8 !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    .grand-total-val { color: #c0392b !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .gsl-mobile-view { display: none !important; }
    .qf-sign-subtitle { margin-bottom: 28px !important; }
    .qf-org-block { font-size: 11pt !important; margin-bottom: 8px !important; }
    .qf-title { font-size: 14pt !important; margin-bottom: 12px !important; padding-bottom: 8px !important; }
    .qf-info-row { font-size: 11pt !important; margin-bottom: 6px !important; }
    .qf-inp, .qf-sel, .qf-sign-name, .gsl-table input {
        border: none !important;
        border-bottom: 1px dotted #888 !important;
        background: transparent !important;
        color: #000 !important;
    }
    .qf-sign-area { margin-top: 14px !important; padding-top: 10px !important; }
}

/* =====================================================================
   SELECT2 — TÙY CHỈNH CHO PHONG CÁCH GIẤY
   ===================================================================== */
.select2-container--default .select2-selection--single {
    border: none !important;
    border-bottom: 1px dotted var(--border-dot, #aaa) !important;
    border-radius: 0 !important;
    height: 45px !important;
    background: transparent !important;
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 40px !important;
    font-weight: bold;
    text-transform: uppercase;
    color: #1a3a5c;
}
.select2-container--default .select2-selection--single .select2-selection__arrow { height: 40px !important; }
@media screen and (max-width: 782px) {
    .select2-container--default .select2-selection--single {
        height: 50px !important;
        display: flex;
        align-items: center;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        font-size: 16px !important;
        padding-left: 10px !important;
    }
    .select2-results__option { padding: 12px !important; border-bottom: 1px solid #eee; font-size: 15px !important; }
    .select2-search__field { font-size: 16px !important; }
}
</style>

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<form id="sanluong-form" method="post" action="" class="qlslts-form">
    <?php wp_nonce_field('submit_giay_san_luong', 'gsl_nonce'); ?>
    <input type="hidden" name="action" value="submit_giay_san_luong">
    <input type="hidden" name="cang_ca_id" value="<?php echo $port_id; ?>">
    <input type="hidden" name="queue_token_number" id="queue_token_number" value="">

    <!-- ===================== HEADER ===================== -->
    <div class="qf-org-block">
        BQL CẢNG CÁ NGHỆ AN<br>
        <span class="qf-org-sub">CẢNG CÁ <?php echo esc_html( mb_strtoupper($port_name, 'UTF-8') ); ?></span>
    </div>

    <!-- ===================== TIÊU ĐỀ ===================== -->
    <div class="qf-title">Giấy ghi chép sản lượng bốc dỡ qua cảng</div>
    <div style="margin:-8px 0 14px;padding:8px 12px;background:#eef3f8;border-left:4px solid #1a3a5c;">
        <strong>Số thứ tự hồ sơ đang gọi:</strong>
        <span id="qlslts-form-current-token" style="font-weight:700;color:#c0392b;">-</span>
        &nbsp;|&nbsp;
        <strong>ID tàu:</strong>
        <span id="qlslts-form-current-reg" style="font-weight:700;color:#1a3a5c;">-</span>
    </div>

    <!-- ===================== BANNER KHÓA ===================== -->
    <div class="lock-banner" id="lock-banner">
        🔒 Nhập số hiệu tàu cá rồi nhấn <strong>Tra cứu</strong> để mở khóa form
    </div>

    <!-- ===================== THÔNG TIN ĐẦU ===================== -->
    <div class="qf-info-block">

        <!-- Dòng 1: Chủ tàu + số tàu trên cùng 1 hàng -->
<div class="qf-info-row">
<span>-</span>
 <span style="white-space:nowrap;">Họ và tên chủ tàu/thuyền trưởng:</span>
 <input type="text" id="chu_tau_input" name="chu_tau"
class="qf-inp qf-inp--full qf-inp--upper"
placeholder="Họ và tên" required>
 
 <select id="ma_tinh_input" name="ma_tinh" class="qf-sel" style="width:75px; flex:none; padding-right:5px; font-weight:bold; margin-left:8px; cursor:pointer;">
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
 <span style="white-space:nowrap; margin: 0 4px; font-weight: bold; color: var(--navy);">-</span>
 <input type="text" id="so_hieu_input" name="so_hieu_1"
class="qf-inp qf-inp--upper qf-inp--center"
style="width:85px; flex:none;" placeholder="9XXXX" autocomplete="off" required>
 <span style="white-space:nowrap; margin-right:8px; font-weight: bold; color: var(--navy);">-TS</span>
 <input type="hidden" id="so_dang_ky_hidden" name="so_dang_ky" value="">
 <button type="button" id="btn-tra-cuu" class="qf-btn-lookup">🔍 Tra cứu</button>
 </div>

        <!-- Kết quả tra cứu -->
        <div id="vessel-result" class="vessel-result">
            ✅ Tàu đã có trong hệ thống &nbsp;|&nbsp;
            Chủ tàu: <span id="vr-ct"></span> &nbsp;|&nbsp;
            Chiều dài: <span id="vr-cd"></span>m &nbsp;|&nbsp;
            Nghề: <span id="vr-nghe"></span>
        </div>

        <!-- Dòng 2: Thời gian -->
        <div class="qf-info-row" id="f-thoi-gian">
            <span>-</span>
            <span style="white-space:nowrap;">Thời gian bốc dỡ thủy sản:</span>
            <input type="text" name="thoi_gian" class="qf-inp qf-inp--full"
                   value="<?php echo esc_attr($current_date_only); ?>" required>
        </div>

        <!-- Dòng 3: Cán bộ giám sát 1 -->
        <div class="qf-info-row" id="f-gs1">
            <span>-</span>
            <span style="white-space:nowrap;">Họ và tên cán bộ giám sát 1:</span>
            <select name="giam_sat_1" class="qf-sel" required>
                <option value="">-- Chọn cán bộ 1 --</option>
                <?php foreach($formatted_officers as $officer): ?>
                    <option value="<?php echo esc_attr($officer['display']); ?>"
                        <?php if(!$is_admin) selected($officer['id'], $current_user_id); ?>>
                        <?php echo esc_html($officer['full_label']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Dòng 4: Cán bộ giám sát 2 -->
        <div class="qf-info-row" id="f-gs2">
            <span>-</span>
            <span style="white-space:nowrap;">Họ và tên cán bộ giám sát 2:</span>
            <select name="giam_sat_2" class="qf-sel">
                <option value="">-- Chọn cán bộ 2 --</option>
                <?php foreach($formatted_officers as $officer): ?>
                    <option value="<?php echo esc_attr($officer['display']); ?>">
                        <?php echo esc_html($officer['full_label']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div><!-- /.qf-info-block -->

    <!-- ===================== BẢNG 7 CỘT — DESKTOP ===================== -->
    <div class="gsl-table-wrap" id="locked-table">
        <table class="gsl-table">
            <thead>
                <tr class="row-title">
                    <th colspan="7">TÊN CÁC LOÀI THỦY SẢN</th>
                </tr>
                <tr class="row-species">
                    <?php for($i=1; $i<=7; $i++): ?>
                    <th style="width:14.28%">
                        <div class="sp-label">Loài <?php echo $i; ?></div>
                        <select name="ten_loai_<?php echo $i; ?>"
                                class="qf-sel species-sel desktop-sel"
                                data-col="<?php echo $i; ?>"
                                style="font-size:11.5pt;width:100%;max-width:100%;">
                            <option value="">(Chọn loài)</option>
                            <?php foreach($species_config as $spec): ?>
                                <option value="<?php echo esc_attr($spec['name']); ?>"
                                        data-weight="<?php echo esc_attr($spec['weight'] ?? 0); ?>">
                                    <?php
                                    echo esc_html($spec['name']);
                                    if (!empty($spec['scientific_name'])) {
                                        echo ' (' . esc_html($spec['scientific_name']) . ')';
                                    }
                                    ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <input type="hidden" id="weight_factor_<?php echo $i; ?>" value="0">
                        <div class="weight-hint" id="hint_weight_<?php echo $i; ?>"></div>
                    </th>
                    <?php endfor; ?>
                </tr>
            </thead>
            <tbody id="gsl-body">
<?php
 // Cập nhật: Chỉ hiện 2 dòng nhập liệu để form gọn gàng
 for($r=1; $r<=2; $r++):
 ?>
 <tr>
 <?php for($c=1; $c<=7; $c++): ?>
 <td data-col="<?php echo $c; ?>"<?php echo ($c>1) ? ' class="disabled-col"' : ''; ?>>
 <input type="text"
class="qf-inp qf-inp--center smart-calc desktop-inp"
data-col="<?php echo $c; ?>"
name="kl_<?php echo $r; ?>_<?php echo $c; ?>"
autocomplete="off"
placeholder="..."
<?php echo ($c>1) ? 'disabled' : ''; ?>>
 </td>
 <?php endfor; ?>
 </tr>
 <?php endfor; ?>
 </tbody>
            <tfoot>
                <tr>
                    <td colspan="5" style="text-align:right;padding-right:16px;">TỔNG SẢN LƯỢNG (kg):</td>
                    <td colspan="2" class="grand-total-val" id="grand-total">0 kg</td>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- ===================== MOBILE: CARD THEO LOÀI ===================== -->
    <div class="gsl-mobile-view" id="locked-mobile">
        <?php for($i=1; $i<=7; $i++): ?>
        <div class="gsl-card">
            <div class="gsl-card-head">LOÀI THỦY SẢN <?php echo $i; ?></div>
            <div class="gsl-card-body">
                <select class="qf-sel mobile-sel" data-col="<?php echo $i; ?>"
                        style="margin-bottom:10px;width:100%;"
                        <?php echo ($i>1) ? 'disabled' : ''; ?>>
                    <option value="">(Chọn loài)</option>
                    <?php foreach($species_config as $spec): ?>
                        <option value="<?php echo esc_attr($spec['name']); ?>"
                                data-weight="<?php echo esc_attr($spec['weight'] ?? 0); ?>">
                            <?php
                            echo esc_html($spec['name']);
                            if (!empty($spec['scientific_name'])) {
                                echo ' (' . esc_html($spec['scientific_name']) . ')';
                            }
                            ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <input type="text" class="qf-inp mobile-input"
                       data-col="<?php echo $i; ?>"
                       style="width:100%;font-size:15pt;padding:6px 8px;"
                       placeholder="Nhập trọng lượng (kg)"
                       <?php echo ($i>1) ? 'disabled' : ''; ?>>
            </div>
        </div>
        <?php endfor; ?>
        <div class="gsl-mobile-total">
            TỔNG CỘNG: <span id="mobile-total">0 kg</span>
        </div>
    </div>

    <!-- Thông báo lỗi validation -->
    <div id="validation-error-msg"></div>

    <!-- ===================== CHỮ KÝ ===================== -->
    <div class="qf-sign-area" id="locked-sign">
        <div class="qf-sign-box">
            <div class="qf-sign-title">Đại diện tàu cá</div>
            <span class="qf-sign-subtitle">(Ký, ghi rõ họ tên)</span>
            <input type="text" class="qf-sign-name" id="sign-chu-tau" placeholder="HỌ TÊN CHỦ TÀU">
        </div>
        <div class="qf-sign-box">
            <div class="qf-sign-date" id="sign-date">
                <?php echo esc_html($port_name_short); ?>, ngày <?php echo $d; ?> tháng <?php echo $m; ?> năm <?php echo $y; ?>
            </div>
            <div class="qf-sign-title" style="margin-top:4px;">Đại diện cảng cá</div>
            <span class="qf-sign-subtitle">(Ký, ghi rõ họ tên)</span>
            <input type="text" class="qf-sign-name" id="sign-can-bo"
                   value="<?php echo $is_admin ? '' : esc_attr(wp_get_current_user()->display_name); ?>"
                   placeholder="<?php echo $is_admin ? '(Chưa chọn)' : ''; ?>">
        </div>
    </div>

    <!-- ===================== NÚT LƯU ===================== -->
    <div class="qf-actions">
        <button type="submit" id="btn-submit-gsl" name="submit_gsl_form"
                class="qf-btn-save" disabled>
            💾 Lưu giấy ghi chép sản lượng
        </button>
    </div>

    <!-- ===================== MODAL THÀNH CÔNG ===================== -->
    <?php if ( $just_saved ) : ?>
    <div id="gsl-saved-modal" class="gsl-modal is-open">
        <div class="gsl-modal-box">
            <span class="gsl-modal-icon">✅</span>
            <h2 class="gsl-modal-title">LƯU THÀNH CÔNG!</h2>
            <p class="gsl-modal-desc">Dữ liệu giấy sản lượng đã được ghi nhận vào hệ thống.</p>
            <div class="gsl-modal-actions">
                <a href="<?php echo esc_url($saved_link); ?>" target="_blank"
                   class="btn-modal btn-view-print">
                    📄 Xem và in giấy
                </a>
                <button type="button" class="btn-modal btn-close-modal" id="btn-modal-close">
                    ❌ Đóng
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>

</form>

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {

    /* =================================================================
       DỮ LIỆU TỪ PHP
       ================================================================= */
    var dbTauCa   = <?php echo json_encode($tau_ca_data, JSON_UNESCAPED_UNICODE); ?>;
    var soHieuInp = document.getElementById('so_hieu_input');
    var chuTauInp = document.getElementById('chu_tau_input');
    var submitBtn = document.getElementById('btn-submit-gsl');
    var errorBox  = document.getElementById('validation-error-msg');
    var vesselRes = document.getElementById('vessel-result');
    var lockBanner= document.getElementById('lock-banner');
    var signDate  = document.getElementById('sign-date');
    var signChuTau= document.getElementById('sign-chu-tau');
    var signCanBo = document.getElementById('sign-can-bo');

    /* =================================================================
       NHÓM ID BỊ KHÓA
       ================================================================= */
    var LOCK_IDS = ['f-thoi-gian','f-gs1','f-gs2','locked-table','locked-mobile','locked-sign'];

    function setLocked(locked) {
        LOCK_IDS.forEach(function(id) {
            var el = document.getElementById(id);
            if (!el) return;
            if (locked) { el.classList.add('locked'); }
            else        { el.classList.remove('locked'); }
            el.querySelectorAll('input, select').forEach(function(inp) {
                inp.disabled = locked;
            });
        });
        lockBanner.classList.toggle('hidden', !locked);
        submitBtn.disabled = locked;
        if (!locked) {
            syncColStates();   // re-enable đúng cột sau khi mở khóa
            validateFormState();
        }
    }
    setLocked(true); // Mặc định khóa khi vào trang

    /* =================================================================
CHUẨN HÓA SỐ ĐĂNG KÝ
================================================================= */
 function buildSDK() {
 var maTinh = document.getElementById('ma_tinh_input').value.trim().toUpperCase();
 var raw = soHieuInp.value.trim().toUpperCase();
 
 // Lọc bỏ các ký tự thừa nếu người dùng lỡ dán cả mã tỉnh hoặc -TS vào ô số
 var regexPrefix = new RegExp('^' + maTinh + '-?', 'gi');
 var mid = raw.replace(regexPrefix, '').replace(/-?TS$/gi, '');
 
 var fullSDK = maTinh + '-' + mid + '-TS';
 
 // Ghi vào hidden field để gửi lên server
 var hiddenInput = document.getElementById('so_dang_ky_hidden');
 if (hiddenInput) hiddenInput.value = fullSDK;

 return fullSDK;
}

    /* =================================================================
TRA CỨU TÀU (AJAX WordPress)
================================================================= */
 function doLookup() {
 if (!soHieuInp.value.trim()) {
 alert('Vui lòng nhập số hiệu tàu!');
 soHieuInp.focus();
 return;
 }
 var sdk = buildSDK();
 
 // Chuẩn hóa lại ô nhập (chỉ giữ phần số ở giữa)
 var maTinh = document.getElementById('ma_tinh_input').value.trim().toUpperCase();
 var regexPrefix = new RegExp('^' + maTinh + '-?', 'gi');
 soHieuInp.value = soHieuInp.value.trim().toUpperCase().replace(regexPrefix, '').replace(/-?TS$/gi, '');

        // Tìm nhanh trong dữ liệu local trước để autofill tên chủ tàu
        var found = dbTauCa.find(function(t) { return t.full_so.toUpperCase() === sdk; });
        if (found) {
            chuTauInp.value = found.ten;
            signChuTau.value = found.ten.toUpperCase();
            vesselRes.innerHTML = '✅ Tàu đã có trong hệ thống &nbsp;|&nbsp; Chủ tàu: <span>' + found.ten + '</span>';
            vesselRes.style.background = '#f0faf5';
            vesselRes.style.borderColor = '#b7eb8f';
            vesselRes.style.color = '#135200';
        } else {
            vesselRes.innerHTML = '⚠️ Tàu <strong>' + sdk + '</strong> chưa có trong danh sách. Vẫn có thể ghi chép.';
            vesselRes.style.background = '#fffbe6';
            vesselRes.style.borderColor = '#ffe58f';
            vesselRes.style.color = '#614700';
        }
        vesselRes.classList.add('show');

        // Cập nhật ngày trên chữ ký
        var now = new Date();
        var dd = ('0'+now.getDate()).slice(-2);
        var mm = ('0'+(now.getMonth()+1)).slice(-2);
        var yy = now.getFullYear();
        signDate.textContent = '<?php echo esc_js($port_name_short); ?>, ngày ' + dd + ' tháng ' + mm + ' năm ' + yy;

        // Gọi AJAX kiểm tra điều kiện tàu (GIỮ NGUYÊN LOGIC GỐC)
        jQuery.post(qlsltsVars.ajax_url, {
            action:      'qlslts_check_vessel_status_for_gsl',
            security:    qlsltsVars.nk_nonce,
            so_dang_ky:  sdk
        }, function(res) {
            if (res.success) {
                setLocked(false);
            } else {
                alert('⚠️ THÔNG BÁO:\n' + res.data);
                soHieuInp.value = '';
                soHieuInp.focus();
                setLocked(true);
            }
        });
    }

    document.getElementById('btn-tra-cuu').addEventListener('click', doLookup);
    soHieuInp.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') { e.preventDefault(); doLookup(); }
    });

    /* =================================================================
       AUTOFILL TÊN CHỦ TÀU → CHỮ KÝ
       ================================================================= */
    chuTauInp.addEventListener('input', function() {
        signChuTau.value = this.value.toUpperCase();
    });

    /* =================================================================
       SELECT2 — TÌM KIẾM LOÀI
       ================================================================= */
    function initSpeciesSearch() {
        jQuery('.species-sel, .mobile-sel').select2({
            placeholder: "(Gõ để tìm loài...)",
            allowClear:  true,
            width:       '100%',
            dropdownParent: jQuery('.qlslts-form'),
            language: { noResults: function() { return "Không thấy loài này"; } }
        });

        jQuery('.species-sel, .mobile-sel').on('select2:select', function(e) {
            var col = jQuery(this).data('col');
            var val = jQuery(this).val();
            if (jQuery(this).hasClass('mobile-sel')) {
                var dSel = jQuery('.desktop-sel[data-col="' + col + '"]');
                dSel.val(val).trigger('change.select2');
            } else {
                var mSel = jQuery('.mobile-sel[data-col="' + col + '"]');
                mSel.val(val).trigger('change.select2');
            }
            this.dispatchEvent(new Event('change'));
        });
    }
    initSpeciesSearch();

    /* =================================================================
       BẬT/TẮT CỘT THEO LOÀI ĐÃ CHỌN
       ================================================================= */
    function syncColStates() {
        document.querySelectorAll('.desktop-sel').forEach(function(sel) {
            var col     = sel.getAttribute('data-col');
            var hasLoai = sel.value !== '';
            document.querySelectorAll('#gsl-body td[data-col="' + col + '"]').forEach(function(td) {
                var inp = td.querySelector('input');
                if (hasLoai) {
                    td.classList.remove('disabled-col');
                    if (inp) inp.disabled = false;
                } else {
                    td.classList.add('disabled-col');
                    if (inp) { inp.disabled = true; inp.value = ''; }
                }
            });
            var mInp = document.querySelector('.mobile-input[data-col="' + col + '"]');
            if (mInp) mInp.disabled = !hasLoai;
        });
        calcTotal();
        validateFormState();
    }

    /* =================================================================
       XỬ LÝ CHỌN LOÀI & CHỐNG TRÙNG
       ================================================================= */
    function handleSpeciesChange(selectEl) {
        var col = selectEl.getAttribute('data-col');
        var val = selectEl.value;

        var isDuplicate = false;
        document.querySelectorAll('.desktop-sel').forEach(function(s) {
            if (s.getAttribute('data-col') !== col && s.value !== '' && s.value === val) isDuplicate = true;
        });
        if (isDuplicate) {
            alert('⚠️ Loài "' + val + '" đã được chọn. Vui lòng chọn loài khác!');
            selectEl.value = '';
            return;
        }

        // Đồng bộ Desktop ↔ Mobile
        var targetClass = selectEl.classList.contains('desktop-sel') ? '.mobile-sel' : '.desktop-sel';
        var target = document.querySelector(targetClass + '[data-col="' + col + '"]');
        if (target) {
            target.value = selectEl.value;
            if (targetClass === '.desktop-sel') target.dispatchEvent(new Event('change'));
        }

        // Hiển thị quy cách khay
        var weight = selectEl.options[selectEl.selectedIndex]
                     ? (selectEl.options[selectEl.selectedIndex].dataset.weight || 0)
                     : 0;
        var wfEl = document.getElementById('weight_factor_' + col);
        var hwEl = document.getElementById('hint_weight_' + col);
        if (wfEl) wfEl.value = weight;
        if (hwEl) hwEl.innerText = weight > 0 ? (weight + 'kg/khay') : '';

        syncColStates();
    }

    document.querySelectorAll('.desktop-sel, .mobile-sel').forEach(function(s) {
        s.addEventListener('change', function() { handleSpeciesChange(this); });
    });

    /* =================================================================
       ĐỒNG BỘ MOBILE → DESKTOP
       ================================================================= */
    document.querySelectorAll('.mobile-input').forEach(function(mInp) {
        mInp.addEventListener('input', function() {
            var col  = this.getAttribute('data-col');
            var dInp = document.querySelector('#gsl-body td[data-col="' + col + '"] input');
            if (dInp) {
                dInp.value = this.value;
                dInp.dispatchEvent(new Event('change'));
            }
        });
    });

    /* =================================================================
       TÍNH TỔNG SẢN LƯỢNG
       ================================================================= */
    function calcTotal() {
        var total = 0;
        document.querySelectorAll('.smart-calc').forEach(function(inp) {
            // Bóc số từ chuỗi như "2.500 kg" — dùng replace dấu chấm nghìn trước
            var v = inp.value.replace(/\./g, '').replace(/[^0-9]/g, '');
            if (v !== '' && !isNaN(v)) total += parseInt(v, 10);
        });
        var fmt = total.toLocaleString('vi-VN') + ' kg';
        var gt  = document.getElementById('grand-total');
        var mt  = document.getElementById('mobile-total');
        if (gt) gt.textContent = fmt;
        if (mt) mt.textContent = fmt;
    }

    /* =================================================================
CHỈ LÀM SẠCH SỐ KHI BLUR + TÍNH TỔNG (SỬA LỖI DÂY CHUYỀN)
================================================================= */
 document.querySelectorAll('.smart-calc').forEach(function(inp) {
 inp.addEventListener('input', calcTotal);
inp.addEventListener('change', function() {
 // Xóa bỏ tính năng tự động thêm dấu chấm và chữ " kg" vào ô input
 // Chỉ làm sạch ký tự lạ, giữ nguyên số thô để lưu CSDL (VD: 2000 thay vì 2.000 kg)
var raw = this.value.replace(/\./g, '').replace(/[^0-9]/g, '');
 if (raw !== '') {
 this.value = parseInt(raw, 10); // Trả lại số nguyên gốc
 } else {
 this.value = '';
 }

 // Đồng bộ lại giá trị thô sang giao diện Mobile
 var col = this.getAttribute('data-col');
 var mInp = document.querySelector('.mobile-input[data-col="' + col + '"]');
if (mInp && mInp.value !== this.value) {
 mInp.value = this.value;
 }

 syncColStates();
 });
 });

    /* =================================================================
       KIỂM TRA TRẠNG THÁI NÚT LƯU
       ================================================================= */
    function validateFormState() {
        var hasAnyError      = false;
        var isMissingQuantity= false;

        document.querySelectorAll('.desktop-sel').forEach(function(sel) {
            var col = sel.getAttribute('data-col');
            var inp = document.querySelector('.desktop-inp[name="kl_1_' + col + '"]');
            if (!inp) return;
            if (sel.value !== '' && inp.value.trim() === '') isMissingQuantity = true;
            if (inp.getAttribute('data-error') === '1') hasAnyError = true;
        });

        if (hasAnyError || isMissingQuantity) {
            submitBtn.disabled = true;
            if (isMissingQuantity) {
                errorBox.innerText  = '⚠️ Bạn đã chọn loài, vui lòng nhập sản lượng tương ứng trước khi Lưu!';
                errorBox.style.display = 'block';
            }
        } else {
            errorBox.style.display = 'none';
            submitBtn.disabled = false;
        }
    }

    /* =================================================================
       ĐÓNG MODAL / VỀ TRANG MỚI
       ================================================================= */
    var btnCloseModal = document.getElementById('btn-modal-close');
    if (btnCloseModal) {
        btnCloseModal.onclick = function() {
            var url = new URL(window.location.href);
            url.searchParams.delete('gsl_saved');
            url.searchParams.delete('gsl_id');
            window.location.href = url.toString();
        };
    }

    // Khởi tạo ban đầu
    syncColStates();

}); // end DOMContentLoaded
</script>