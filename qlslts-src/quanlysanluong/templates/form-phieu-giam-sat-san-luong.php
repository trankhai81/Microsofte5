<?php
// file: templates/form-phieu-giam-sat-san-luong.php
// Các biến được truyền từ class: $today, $gs_name, $user_port_name
$home_url     = home_url('/');
$is_logged_in = is_user_logged_in();
// Nếu class-qlslts-core đã khai báo hàm thì dùng, còn không thì mặc định true để khỏi hỏng form
$can_use_form = $is_logged_in && function_exists('qlslts_user_can_access_form')
                ? qlslts_user_can_access_form('phieu_giam_sat')
                : $is_logged_in;

// Chuẩn bị tên đơn vị cho Mục 1
$unit_full_name = $user_port_name ?? '';
if ( $unit_full_name
    && stripos($unit_full_name, 'Cảng cá') === false
    && stripos($unit_full_name, 'cảng cá') === false ) {
    $unit_full_name = 'Cảng cá ' . $unit_full_name;
}

// Sau khi submit xong, handler sẽ redirect về ?submission_success=1&phieu_id=...
$just_saved = ( isset($_GET['submission_success']) && $_GET['submission_success'] == '1' );
$saved_id   = isset($_GET['phieu_id']) ? intval($_GET['phieu_id']) : 0;
$saved_link = $saved_id ? get_permalink($saved_id) : '';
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
.qf-quoc-hieu {
    font-size: 11.5pt;
    font-weight: bold;
    line-height: 1.4;
}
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
    padding-bottom: 18px;
    border-bottom: 1.5px solid var(--navy-border);
}
.qf-title {
    font-size: 16pt;
    font-weight: bold;
    text-transform: uppercase;
    color: var(--navy);
    letter-spacing: 0.8px;
    line-height: 1.3;
    margin-bottom: 4px;
}
.qf-subtitle {
    font-size: 11.5pt;
    color: var(--text-light);
    font-style: italic;
}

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
.qf-inp--md     { width: 110px; }
.qf-inp--center { text-align: center; }
.qf-inp--upper  { text-transform: uppercase; }
.qf-inp--full   { flex: 1; }
.qf-inp[readonly] {
    border-bottom-style: dashed;
    color: var(--text-light);
    font-weight: normal;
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
    flex: 1;
}
.qf-sel:focus {
    border-bottom: 2px solid var(--navy);
    background-color: #f0f5fb;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%231a3a5c' stroke-width='1.5' fill='none'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 2px center;
}

/* =====================================================================
   NHÓM INPUT + NÚT
   ===================================================================== */
.qf-input-group {
    display: flex;
    align-items: center;
    gap: 8px;
    flex: 1;
    flex-wrap: wrap;
}
.qf-input-group .qf-inp { flex: 1; min-width: 120px; }

.qf-btn-lookup {
    flex-shrink: 0;
    background: var(--navy);
    color: #fff;
    border: none;
    border-radius: var(--radius);
    padding: 5px 12px;
    font-size: 11pt;
    font-family: var(--font-ui);
    cursor: pointer;
    white-space: nowrap;
    height: 30px;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    transition: background 0.2s;
}
.qf-btn-lookup:hover { background: var(--navy-light); }

.qf-btn-secondary {
    flex-shrink: 0;
    background: #27ae60;
    color: #fff;
    border: none;
    border-radius: var(--radius);
    padding: 5px 12px;
    font-size: 11pt;
    font-family: var(--font-ui);
    cursor: pointer;
    white-space: nowrap;
    height: 30px;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    transition: background 0.2s;
}
.qf-btn-secondary:hover { background: #1e8449; }

/* Loading inline */
.qf-loading-msg {
    display: none;
    color: #27ae60;
    font-size: 11pt;
    font-family: var(--font-ui);
    margin-top: 4px;
}

/* Thông tin tàu sau tra cứu */
.qf-vessel-info {
    background: #f0faf5;
    border: 1px solid #b7eb8f;
    border-radius: var(--radius);
    padding: 8px 14px;
    font-size: 11pt;
    font-family: var(--font-ui);
    color: #135200;
    margin-top: 6px;
    display: none;
    gap: 14px;
    flex-wrap: wrap;
}
.qf-vessel-info.show { display: flex; }
.qf-vessel-info span { font-weight: 600; }

/* =====================================================================
   BẢNG THÔNG TIN TÀU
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
   BẢNG SẢN LƯỢNG
   ===================================================================== */
.qf-table-wrap { overflow-x: auto; margin-bottom: 10px; }
.qf-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 520px;
    font-size: 12.5pt;
}
.qf-table th {
    background: var(--navy);
    color: #fff;
    font-weight: bold;
    text-align: center;
    padding: 9px 10px;
    border: 1px solid #2a5280;
    font-size: 11.5pt;
    white-space: nowrap;
}
.qf-table td {
    border: 1px solid #ccc;
    padding: 5px 8px;
    vertical-align: middle;
    background: #fff;
}
.qf-table tbody tr:nth-child(even) td { background: #f9fbfc; }
.qf-table tbody tr:hover td { background: #eef3f8; }
.qf-table tfoot td {
    background: var(--navy-pale);
    font-weight: bold;
    border: 1px solid var(--navy-border);
    font-size: 12.5pt;
}
.qf-table .qf-inp { width: 100%; font-size: 12pt; }
.col-stt { width: 40px; text-align: center; color: #999; font-size: 11.5pt; }

/* Cảnh báo chênh lệch > 20% */
.row-alert-red td { background-color: #fff5f5 !important; }
.row-alert-red input { color: #d63031 !important; font-weight: bold; }
.total-alert-yellow { background-color: #ffff00 !important; font-weight: bold !important; color: #000 !important; }
.excel-note { position: relative; }
.excel-note::after {
    content: "";
    position: absolute;
    top: 0; right: 0;
    width: 0; height: 0;
    border-style: solid;
    border-width: 0 8px 8px 0;
    border-color: transparent #ff0000 transparent transparent;
    pointer-events: none;
}

/* =====================================================================
   KẾT LUẬN / GHI CHÚ
   ===================================================================== */
.qf-conclusion {
    display: flex;
    align-items: baseline;
    gap: 8px;
    margin-bottom: 10px;
    font-size: 13pt;
}

/* =====================================================================
   CHỮ KÝ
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

/* =====================================================================
   NÚT LƯU
   ===================================================================== */
.qf-actions {
    margin-top: 28px;
    text-align: center;
    border-top: 1px solid var(--navy-border);
    padding-top: 22px;
    display: flex;
    gap: 12px;
    justify-content: center;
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
    min-width: 220px;
    transition: background 0.2s, box-shadow 0.2s, transform 0.1s;
    box-shadow: 0 3px 10px rgba(26,58,92,0.35);
}
.qf-btn-save:hover {
    background: var(--navy-light);
    box-shadow: 0 5px 18px rgba(26,58,92,0.45);
    transform: translateY(-1px);
}
.qf-btn-save:active { transform: translateY(0); }

/* =====================================================================
   POPUP / MODAL
   ===================================================================== */
.qf-popup {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(26,58,92,0.75);
    z-index: 99999;
    align-items: center;
    justify-content: center;
    padding: 20px;
}
.qf-popup.is-open { display: flex; }
.qf-popup-box {
    background: #fff;
    border-radius: 6px;
    border-top: 5px solid var(--navy);
    padding: 28px 24px;
    max-width: 420px;
    width: 100%;
    text-align: center;
    box-shadow: 0 12px 40px rgba(0,0,0,0.3);
}
.qf-popup-box h3 {
    font-family: var(--font-main);
    font-size: 14pt;
    color: var(--navy);
    margin-bottom: 10px;
}
.qf-popup-box p { font-family: var(--font-ui); font-size: 11pt; color: #555; margin-bottom: 16px; }
.qf-popup-actions {
    display: flex;
    gap: 10px;
    justify-content: center;
    flex-wrap: wrap;
}
.qf-popup-btn {
    padding: 9px 20px;
    border-radius: 4px;
    font-size: 11pt;
    font-family: var(--font-ui);
    font-weight: bold;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    border: none;
}
.qf-popup-btn--primary { background: var(--navy); color: #fff; }
.qf-popup-btn--primary:hover { background: var(--navy-light); color: #fff; }
.qf-popup-btn--secondary { background: #f0f0f1; color: #3c434a; border: 1px solid #ccc; }
.qf-popup-btn--secondary:hover { background: #dcdcde; }

/* =====================================================================
RESPONSIVE (ĐÃ TỐI ƯU GIAO DIỆN MOBILE & CARD VIEW)
===================================================================== */
@media (max-width: 760px) {
 .qlslts-form { padding: 20px 14px 28px; }
 .qf-header   { flex-direction: column; align-items: center; text-align: center; gap: 8px; }
 
 /* Tối ưu các hàng thông tin */
 .qf-row { flex-direction: column; align-items: flex-start; gap: 6px; margin-bottom: 16px; }
 .qf-row--time { flex-direction: row; flex-wrap: wrap; align-items: center; }
 .qf-label { margin-bottom: 2px; }
 .qf-inp, .qf-sel { width: 100%; box-sizing: border-box; }
 
 /* Tối ưu cụm ô nhập + nút bấm (giữ số tàu nằm ngang, đưa 2 nút xuống dòng chia đều) */
 .qf-input-group { width: 100%; flex-direction: row; flex-wrap: wrap; align-items: center; gap: 10px; }
 .qf-input-group .qf-sel { width: 75px !important; flex: none; margin: 0 !important; }
 .qf-input-group .qf-inp { flex: 1; min-width: 100px; margin: 0 !important; }
 .qf-input-group .qf-btn-lookup,
 .qf-input-group .qf-btn-secondary { flex: 1; min-width: 45%; justify-content: center; height: 38px; font-size: 12pt; margin: 0; padding: 4px 8px; }

 /* Tối ưu bảng thông tin tàu (rã cột) */
 .qf-info-table, .qf-info-table tbody, .qf-info-table tr, .qf-info-table td { display: block; width: 100%; }
 .qf-info-table td { padding: 6px 0 10px; }
 .qf-info-table .qf-label { display: inline-block; margin-bottom: 4px; }
 
 /* BIẾN BẢNG SẢN LƯỢNG THÀNH DẠNG THẺ (CARD VIEW) - ÉP BUỘC CO GIÃN TUYỆT ĐỐI KHÔNG TRÀN LỀ (ĐÃ FIX LỖI 520PX) */
.qf-table-wrap { width: 100% !important; max-width: 100% !important; min-width: 0 !important; overflow: hidden !important; box-sizing: border-box !important; padding: 0 !important; margin: 0 !important; }
.qf-table { display: block !important; width: 100% !important; max-width: 100% !important; min-width: 0 !important; box-sizing: border-box !important; margin: 0 !important; padding: 0 !important; border: none !important; }
.qf-table tbody { display: block !important; width: 100% !important; max-width: 100% !important; min-width: 0 !important; box-sizing: border-box !important; margin: 0 !important; padding: 0 !important; }
.qf-table thead { display: none !important; }
 
 .qf-table tbody tr { display: flex !important; flex-direction: column !important; width: 100% !important; max-width: 100% !important; box-sizing: border-box !important; border: 2px solid var(--navy) !important; border-radius: 8px !important; margin-bottom: 16px !important; margin-left: 0 !important; margin-right: 0 !important; overflow: hidden !important; background: #fff !important; }
 
 .qf-table tbody td { display: flex !important; flex-direction: column !important; width: 100% !important; max-width: 100% !important; box-sizing: border-box !important; border: none !important; padding: 10px 14px !important; margin: 0 !important; min-width: 0 !important; }
 
 /* 1. Ẩn hẳn cột Số thứ tự để tiết kiệm không gian */
 .qf-table tbody td.col-stt, .qf-table tbody td:nth-child(1) { display: none !important; }
 
 /* 2. Tiêu đề thẻ: Tên loài thủy sản (Vị trí 1, nền xanh nổi bật) */
 .qf-table tbody td:nth-child(2) { order: 1 !important; background: var(--navy) !important; padding: 12px 14px !important; border-bottom: 2px solid var(--navy-light) !important; }
 .qf-table tbody td:nth-child(2)::before { content: "Tên loài thủy sản:"; color: #c5d4e3; margin-bottom: 6px; font-size: 11pt; font-weight: normal; display: block; }
 .qf-table tbody td:nth-child(2) input.qf-inp { background: #fff !important; border: none !important; font-weight: bold !important; font-size: 14pt !important; color: var(--navy) !important; text-align: left !important; border-radius: 4px !important; padding: 8px 10px !important; width: 100% !important; max-width: 100% !important; box-sizing: border-box !important; min-width: 0 !important; margin: 0 !important; }
 
 /* 3. Sản lượng khai báo (Vị trí 2, xếp dọc 100%) */
 .qf-table tbody td:nth-child(3) { order: 2 !important; padding-top: 14px !important; border-bottom: 1px dotted #ccc !important; }
 .qf-table tbody td:nth-child(3)::before { content: "Sản lượng khai báo (kg):"; font-weight: bold; color: var(--navy); margin-bottom: 6px; font-size: 11pt; display: block; }

 /* 4. Sản lượng giám sát (Vị trí 3, xếp dọc 100%) */
 .qf-table tbody td:nth-child(4) { order: 3 !important; padding-top: 14px !important; border-bottom: 1px dotted #ccc !important; }
 .qf-table tbody td:nth-child(4)::before { content: "Sản lượng giám sát (kg):"; font-weight: bold; color: var(--navy); margin-bottom: 6px; font-size: 11pt; display: block; }
 
 /* 5. Ghi chú (Vị trí cuối cùng, xếp dọc 100%) */
 .qf-table tbody td:nth-child(5) { order: 4 !important; padding-top: 14px !important; padding-bottom: 14px !important; border-bottom: none !important; }
 .qf-table tbody td:nth-child(5)::before { content: "Ghi chú:"; font-weight: bold; color: var(--navy); margin-bottom: 6px; font-size: 11pt; display: block; }
 
 /* Style chung cho các ô nhập liệu số và ghi chú */
 .qf-table tbody td:nth-child(3) input.qf-inp,
 .qf-table tbody td:nth-child(4) input.qf-inp,
 .qf-table tbody td:nth-child(5) input.qf-inp { font-size: 14pt !important; padding: 8px !important; background: #f0f5fb !important; border: 1px solid var(--navy-border) !important; border-bottom: 2px solid var(--navy) !important; border-radius: 4px !important; text-align: left !important; width: 100% !important; max-width: 100% !important; box-sizing: border-box !important; min-width: 0 !important; margin: 0 !important; display: block !important; }
 
 /* Tối ưu dòng Tổng kết (tfoot) */
 .qf-table tfoot { display: block; margin-top: 10px; }
 .qf-table tfoot tr { display: block; background: var(--navy-pale); border: 2px solid var(--navy-border); border-radius: 8px; margin-bottom: 8px; padding: 12px; }
 .qf-table tfoot td { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; border: none; padding: 6px 0; background: transparent !important; }
 .qf-table tfoot td:empty { display: none; } /* Ẩn các ô trống */
 .qf-table tfoot td[colspan="2"] { font-size: 15pt; color: var(--accent); border-bottom: 1px dotted #ccc; padding-bottom: 10px; margin-bottom: 10px; justify-content: center; }
 .qf-table tfoot td[colspan="4"] { flex-direction: column; align-items: center; text-align: center; gap: 8px; }

 /* Kết luận và Chữ ký */
 .qf-conclusion { flex-direction: column; align-items: flex-start; }
 .qf-sign-area { flex-direction: column; gap: 30px; }
 .qf-btn-save  { width: 100%; padding: 14px; }
 .qf-sign-name { width: 100%; }
}
</style>

<form id="qlslts-phieu-giam-sat" class="qlslts-form" method="post">

    <!-- ===================== HEADER ===================== -->
    <div class="qf-header">
        <div class="qf-header-left">
            <div class="qf-org-name">Ban Quản lý Cảng cá Nghệ An</div>
            <div class="qf-unit-name">
                CẢNG CÁ <?php echo esc_html( $user_port_name ? mb_strtoupper($user_port_name) : '...' ); ?>
            </div>
        </div>
        <div class="qf-header-right">
            <div class="qf-quoc-hieu">CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</div>
            <div class="qf-tieu-ngu">Độc lập - Tự do - Hạnh phúc</div>
        </div>
    </div>

    <!-- ===================== TIÊU ĐỀ ===================== -->
    <div class="qf-title-wrap">
        <h2 class="qf-title">Phiếu giám sát sản lượng bốc dỡ qua cảng</h2>
        <div class="qf-subtitle">(Dùng cho cán bộ cảng cá — Mẫu nội bộ)</div>
    </div>

    <!-- ===================== MỤC 1: THÔNG TIN GIÁM SÁT ===================== -->
    <div class="qf-section">
        <div class="qf-section-title">1. Thông tin giám sát</div>

        <!-- Thời gian -->
        <div class="qf-row qf-row--time">
            <span class="qf-label">Thời gian:</span>
            <input type="number" min="0" max="23" name="thoi_gian_gio"
                   class="qf-inp qf-inp--sm qf-inp--center" placeholder="Giờ" style="width:52px;">
            <span class="qf-label" style="margin:0 5px;">giờ</span>
            <input type="number" min="0" max="59" name="thoi_gian_phut"
                   class="qf-inp qf-inp--sm qf-inp--center" placeholder="Phút" style="width:52px;">
            <span class="qf-label" style="margin:0 5px;">phút, ngày</span>
            <input type="date" name="thoi_gian_ngay"
                   class="qf-inp" style="width:150px;"
                   value="<?php echo esc_attr($today ?? ''); ?>">
        </div>

        <!-- Người giám sát -->
        <div class="qf-row">
            <span class="qf-label" style="min-width:145px;">Người giám sát:</span>
            <input type="text" id="nguoi_gs_name" name="ten_nguoi_gs"
                   class="qf-inp" style="flex:1; max-width:240px;"
                   value="<?php echo esc_attr($gs_name ?? ''); ?>">
            <span class="qf-label" style="margin:0 8px;">—</span>
            <input type="text" id="nguoi_gs_unit" name="chuc_vu_gs"
                   class="qf-inp qf-inp--full"
                   value="<?php echo esc_attr($unit_full_name); ?>"
                   placeholder="Đơn vị / chức vụ">
        </div>

        <!-- Hidden: giá trị ghép đầy đủ -->
        <input type="hidden" name="nguoi_giam_sat" id="nguoi_gs_full"
               value="<?php echo esc_attr(($gs_name ?? '') . ($user_port_name ?? '' ? ' - ' . ($user_port_name ?? '') : '')); ?>">
    </div>

    <!-- ===================== MỤC 2: THÔNG TIN TÀU ===================== -->
    <div class="qf-section">
        <div class="qf-section-title">2. Thông tin tàu cá bốc dỡ sản lượng</div>

        <!-- Số đăng ký + nút -->
        <div class="qf-row">
 <span class="qf-label qf-label--req" style="min-width:130px;">Số đăng ký:</span>
 <div class="qf-input-group">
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
placeholder="9XXXX" style="width:85px; flex:none;" autocomplete="off">
 <span style="white-space:nowrap; margin-right:8px; font-weight: bold; color: var(--navy);">-TS</span>
 <input type="hidden" name="so_dang_ky" id="so_dang_ky" value="">
 <button type="button" id="qlslts-mobile-lookup" class="qf-btn-lookup"
 data-qlslts="lookup">
 🔍 Tra cứu
 </button>
 <button type="button" id="btn-get-data-gsl" class="qf-btn-secondary">
 📋 Lấy từ Giấy ghi chép SL
 </button>
 </div>
 </div>
        <div class="qf-loading-msg" id="gsl-loading-msg">⏳ Đang tìm dữ liệu...</div>

        <!-- Kết quả tra cứu -->
        <div class="qf-vessel-info" id="vessel-info"></div>

        <!-- Thông tin chi tiết tàu -->
        <table class="qf-info-table" style="margin-top:10px;">
            <tr>
                <td style="width:160px;" class="qf-label">Công suất tàu:</td>
                <td>
                    <input type="text" name="cong_suat_tau" id="cong_suat_tau"
                           class="qf-inp" style="width:90px;">
                    <span style="font-size:11pt; color:#666;">KW</span>
                </td>
                <td style="width:130px;" class="qf-label">Chiều dài tàu:</td>
                <td>
                    <input type="text" name="chieu_dai_tau" id="chieu_dai_tau"
                           class="qf-inp" style="width:70px;">
                    <span style="font-size:11pt; color:#666;">m</span>
                </td>
            </tr>
            <tr>
                <td class="qf-label">Giấy phép khai thác:</td>
                <td>
                    <input type="text" name="giay_phep_khai_thac" id="giay_phep_khai_thac"
                           class="qf-inp">
                </td>
                <td class="qf-label">Thời hạn đến:</td>
                <td>
                    <input type="text" name="thoi_han_den" id="thoi_han_den"
                           class="qf-inp" style="width:130px;">
                </td>
            </tr>
            <tr>
                <td class="qf-label qf-label--req">Chủ tàu / TT:</td>
                <td>
                    <input type="text" name="chu_tau" id="chu_tau"
                           class="qf-inp qf-inp--upper">
                </td>
                <td class="qf-label">Số điện thoại:</td>
                <td>
                    <input type="text" name="so_dien_thoai" id="so_dien_thoai"
                           class="qf-inp">
                </td>
            </tr>
            <tr>
                <td class="qf-label">Địa chỉ:</td>
                <td colspan="3">
                    <input type="text" name="dia_chi" id="dia_chi"
                           class="qf-inp" style="width:100%;">
                </td>
            </tr>
        </table>
    </div>

    <!-- ===================== MỤC 3: KẾT QUẢ GIÁM SÁT ===================== -->
    <div class="qf-section">
        <div class="qf-section-title">3. Kết quả giám sát sản lượng</div>

        <div class="qf-table-wrap">
            <table class="qf-table" id="gssl-grid">
                <thead>
                    <tr>
                        <th class="col-stt">TT</th>
                        <th style="text-align:left; min-width:150px;">Tên loài thủy sản</th>
                        <th style="width:160px;">SL khai báo (kg)</th>
                        <th style="width:160px;">SL giám sát (kg)</th>
                        <th style="width:120px;">Ghi chú</th>
                    </tr>
                </thead>
                <tbody>
                <?php for ( $i = 1; $i <= 8; $i++ ) : ?>
                    <tr>
                        <td class="col-stt"><?php echo $i; ?></td>
                        <td>
                            <input type="text"
                                   name="loai_thuy_san[ten][<?php echo $i; ?>]"
                                   class="qf-inp">
                        </td>
                        <td>
                            <input type="number" step="0.01" min="0"
                                   name="loai_thuy_san[sl_khai_bao][<?php echo $i; ?>]"
                                   class="qf-inp qf-inp--center gssl-declared">
                        </td>
                        <td>
                            <input type="number" step="0.01" min="0"
                                   name="loai_thuy_san[sl_giam_sat][<?php echo $i; ?>]"
                                   class="qf-inp qf-inp--center gssl-supervised">
                        </td>
                        <td>
                            <input type="text"
                                   name="loai_thuy_san[ghi_chu][<?php echo $i; ?>]"
                                   class="qf-inp">
                        </td>
                    </tr>
                <?php endfor; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2" style="text-align:right; padding-right:14px; font-weight:bold;">
                            Tổng cộng
                        </td>
                        <td>
                            <input type="text" readonly id="gssl-tong-kb"
                                   class="qf-inp qf-inp--center" value="0"
                                   style="font-weight:bold; color:var(--navy);">
                        </td>
                        <td>
                            <input type="text" readonly id="gssl-tong-gs"
                                   class="qf-inp qf-inp--center" value="0"
                                   style="font-weight:bold; color:var(--navy);">
                        </td>
                        <td></td>
                    </tr>
                    <tr>
                        <td colspan="4" style="text-align:right; padding-right:14px; font-size:12pt;">
                            Tỷ lệ chênh lệch SL giám sát / khai báo:
                            <strong>
                                <input type="text" readonly id="gssl-chenh" value="0"
                                       style="width:60px; text-align:center;
                                              border:none; border-bottom:1.5px dotted #aaa;
                                              font-weight:bold; color:var(--navy);
                                              font-size:12pt; background:transparent;">%
                            </strong>
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Hidden tổng để submit -->
        <input type="hidden" name="tong_khai_bao" id="tong_khai_bao_hidden" value="0">
        <input type="hidden" name="tong_giam_sat" id="tong_giam_sat_hidden" value="0">

        <!-- Ghi chú chung -->
        <div class="qf-conclusion" style="margin-top:12px;">
            <span class="qf-label" style="min-width:90px;">Ghi chú:</span>
            <select name="ghi_chu_chung" id="ghi_chu_chung" class="qf-sel">
                <option value="Không nhận được đề nghị biên nhận">
                    Không nhận được đề nghị biên nhận
                </option>
                <option value="Có nhận được đề nghị biên nhận">
                    Có nhận được đề nghị biên nhận
                </option>
            </select>
        </div>
    </div>

    <!-- ===================== CHỮ KÝ ===================== -->
    <div class="qf-sign-area">
        <div class="qf-sign-box">
            <div class="qf-sign-title">Chủ tàu / Thuyền trưởng</div>
            <span class="qf-sign-subtitle">(Ký, ghi rõ họ tên)</span>
            <input type="text" name="ten_chu_tau" id="ten_chu_tau"
                   class="qf-sign-name"
                   placeholder="TÊN CHỦ TÀU / THUYỀN TRƯỞNG">
        </div>
        <div class="qf-sign-box">
            <div class="qf-sign-title">Người giám sát</div>
            <span class="qf-sign-subtitle">(Ký, ghi rõ họ tên)</span>
            <input type="text" name="ten_nguoi_giam-sat" id="ten_nguoi_giam-sat"
                   class="qf-sign-name"
                   value="<?php echo esc_attr( mb_strtoupper($gs_name ?? '') ); ?>"
                   placeholder="TÊN NGƯỜI GIÁM SÁT">
        </div>
    </div>

    <!-- ===================== NÚT LƯU ===================== -->
    <?php wp_nonce_field('submit_phieu_giam-sat'); ?>
    <div class="qf-actions">
        <button type="submit" name="submit_phieu" class="qf-btn-save">
            💾 Lưu phiếu giám sát
        </button>
    </div>

</form>

<!-- ===================== POPUP: CHƯA ĐĂNG NHẬP ===================== -->
<?php if ( ! $is_logged_in ) : ?>
<div id="gssl-login-required" class="qf-popup is-open">
    <div class="qf-popup-box">
        <h3>BẠN PHẢI ĐĂNG NHẬP ĐỂ NHẬP DỮ LIỆU VÀO PHIẾU GIÁM SÁT SẢN LƯỢNG!</h3>
        <div class="qf-popup-actions">
            <a href="<?php echo esc_url( wp_login_url( get_permalink() ) ); ?>"
               class="qf-popup-btn qf-popup-btn--primary">Đăng nhập</a>
            <button type="button" class="qf-popup-btn qf-popup-btn--secondary gssl-popup-close"
                    data-target="gssl-login-required">Đóng</button>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- ===================== POPUP: KHÔNG CÓ QUYỀN ===================== -->
<?php if ( $is_logged_in && ! $can_use_form ) : ?>
<div id="gssl-no-access" class="qf-popup is-open">
    <div class="qf-popup-box">
        <h3>Bạn không có quyền sử dụng Phiếu giám sát!</h3>
        <p>Tài khoản của bạn không được gán vào Cảng cá. Liên hệ quản trị để được phân quyền.</p>
        <div class="qf-popup-actions">
            <button type="button" class="qf-popup-btn qf-popup-btn--secondary"
                    id="gssl-no-access-close">Đóng</button>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- ===================== POPUP: THIẾU DỮ LIỆU ===================== -->
<div id="gssl-missing-data" class="qf-popup">
    <div class="qf-popup-box">
        <h3>Bạn chưa điền đầy đủ thông tin!</h3>
        <p>Vui lòng kiểm tra lại thông tin tàu và các dòng "Tên loài / Sản lượng khai báo / Sản lượng giám sát".</p>
        <div class="qf-popup-actions">
            <button type="button" class="qf-popup-btn qf-popup-btn--primary"
                    id="gssl-missing-keep">Bổ sung</button>
            <button type="button" class="qf-popup-btn qf-popup-btn--secondary"
                    id="gssl-missing-exit"
                    data-home="<?php echo esc_url( $home_url ); ?>">Không</button>
        </div>
    </div>
</div>

<!-- ===================== POPUP: CHẶN DO THIẾU GSL 48H ===================== -->
<div id="gssl-gsl48h-guard" class="qf-popup">
    <div class="qf-popup-box">
        <h3>Không thể lập hồ sơ</h3>
        <p>Tàu này chưa bốc dỡ sản lượng.</p>
        <div class="qf-popup-actions">
            <button type="button" class="qf-popup-btn qf-popup-btn--primary"
                    id="gssl-gsl48h-close">Đã hiểu</button>
        </div>
    </div>
</div>

<!-- ===================== MODAL: LƯU THÀNH CÔNG ===================== -->
<?php if ( $just_saved ) : ?>
<div id="gssl-saved-modal" class="qf-popup is-open">
    <div class="qf-popup-box">
        <span style="font-size:48px; display:block; margin-bottom:12px;">✅</span>
        <h3>Phiếu đã được lưu thành công!</h3>
        <p>Bạn muốn xem / in phiếu vừa lưu không?</p>
        <div class="qf-popup-actions">
            <?php if ( $saved_link ) : ?>
            <a href="<?php echo esc_url( $saved_link ); ?>"
               class="qf-popup-btn qf-popup-btn--primary"
               target="_blank" id="gssl-view-print-btn">
                📄 Xem / In phiếu
            </a>
            <?php endif; ?>
            <a href="#" class="qf-popup-btn qf-popup-btn--secondary"
               id="gssl-modal-close-btn">Đóng</a>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
/* =====================================================================
   KHỐI 1: TÍNH TỔNG & CẢNH BÁO CHÊNH LỆCH (GIỮ NGUYÊN)
   ===================================================================== */

    /**
     * parseVN — đọc số định dạng Việt Nam.
     * Dấu CHẤM = phân cách NGHÌN ("1.200" = 1200).
     * Dấu PHẨY = thập phân     ("1,5"   = 1.5).
     */
    function parseVN(value) {
        var s = String(value == null ? '' : value).trim().replace(/[^0-9,.\-]/g, '');
        if (!s) return 0;
        var hasDot = s.indexOf('.') > -1, hasComma = s.indexOf(',') > -1;
        if (hasDot && hasComma) {
            s = s.replace(/\./g, '').replace(',', '.');
        } else if (hasComma && !hasDot) {
            s = s.replace(',', '.');
        } else if (hasDot && !hasComma) {
            var parts = s.split('.');
            if (parts[parts.length - 1].length === 3) s = s.replace(/\./g, '');
        }
        var n = parseFloat(s);
        return isNaN(n) ? 0 : n;
    }

(function(){
    var kbOut = document.getElementById('gssl-tong-kb');
    var gsOut = document.getElementById('gssl-tong-gs');
    var kbHid = document.getElementById('tong_khai_bao_hidden');
    var gsHid = document.getElementById('tong_giam_sat_hidden');
    var chenh = document.getElementById('gssl-chenh');

    var ROW_ALERT  = 'TỶ LỆ CHÊNH LỆCH giữa Sản lượng giám sát với Sản lượng khai báo VƯỢT QUÁ 20%';
    var TOT_ALERT  = 'TỶ LỆ CHÊNH LỆCH giữa Tổng sản lượng giám sát với Tổng sản lượng khai báo VƯỢT QUÁ 20%';

    function recalc() {
        var kb = 0, gs = 0;

        document.querySelectorAll('#gssl-grid tbody tr').forEach(function(row) {
            var inKb = row.querySelector('.gssl-declared');
            var inGs = row.querySelector('.gssl-supervised');
            if (!inKb || !inGs) return;

            var vKb = parseVN(inKb.value);
            var vGs = parseVN(inGs.value);
            kb += vKb;
            gs += vGs;

            if (vKb > 0) {
                var diff = Math.abs((vKb - vGs) / vKb) * 100;
                if (diff > 20) {
                    row.classList.add('row-alert-red');
                    inKb.parentElement.classList.add('excel-note');
                    inGs.parentElement.classList.add('excel-note');
                    inKb.title = inGs.title = ROW_ALERT;
                } else {
                    row.classList.remove('row-alert-red');
                    inKb.parentElement.classList.remove('excel-note');
                    inGs.parentElement.classList.remove('excel-note');
                    inKb.title = inGs.title = '';
                }
            }
        });

        kb = Math.round(kb * 100) / 100;
        gs = Math.round(gs * 100) / 100;

        kbOut.value = kb;
        gsOut.value = gs;
        kbHid.value = kb;
        gsHid.value = gs;

        var totalDiff = kb > 0 ? Math.abs(Math.round(((kb - gs) / kb) * 10000) / 100) : 0;
        chenh.value  = totalDiff;

        if (totalDiff > 20) {
            chenh.classList.add('total-alert-yellow');
            chenh.parentElement.classList.add('excel-note');
            chenh.title = TOT_ALERT;
        } else {
            chenh.classList.remove('total-alert-yellow');
            chenh.parentElement.classList.remove('excel-note');
            chenh.title = '';
        }
    }

    document.addEventListener('input', function(e) {
        if (e.target.classList.contains('gssl-declared') ||
            e.target.classList.contains('gssl-supervised')) {
            recalc();
        }
    });

    /* FIX: nút thêm hàng động — sửa typo sl_giam-sat → sl_giam_sat */
    var addBtn = document.getElementById('gssl-add-row');
    if (addBtn) {
        var body = document.querySelector('#gssl-grid tbody');
        addBtn.addEventListener('click', function() {
            var idx = body.querySelectorAll('tr').length + 1;
            var tr  = document.createElement('tr');
            tr.innerHTML =
                '<td class="col-stt">' + idx + '</td>' +
                '<td><input type="text" name="loai_thuy_san[ten][' + idx + ']" class="qf-inp"></td>' +
                '<td><input type="number" step="0.01" min="0" name="loai_thuy_san[sl_khai_bao][' + idx + ']" class="qf-inp qf-inp--center gssl-declared"></td>' +
                '<td><input type="number" step="0.01" min="0" name="loai_thuy_san[sl_giam_sat][' + idx + ']" class="qf-inp qf-inp--center gssl-supervised"></td>' +
                '<td><input type="text" name="loai_thuy_san[ghi_chu][' + idx + ']" class="qf-inp"></td>';
            body.appendChild(tr);
        });
    }

    recalc();
})();

/* =====================================================================
   KHỐI 2: ĐỒNG BỘ CHỦ TÀU → CHỮ KÝ (GIỮ NGUYÊN, bỏ setInterval)
   ===================================================================== */
document.addEventListener('DOMContentLoaded', function() {
    var chuTauInput = document.getElementById('chu_tau');
    var sigChuTau   = document.getElementById('ten_chu_tau');

    if (chuTauInput && sigChuTau) {
        /* Dùng addEventListener thay vì setInterval */
        chuTauInput.addEventListener('input', function() {
            sigChuTau.value = this.value.toUpperCase();
        });
        if (chuTauInput.value) {
            sigChuTau.value = chuTauInput.value.toUpperCase();
        }
    }

    var sigGS = document.getElementById('ten_nguoi_giam-sat');
    if (sigGS) {
        sigGS.addEventListener('input', function() {
            this.value = this.value.toUpperCase();
        });
    }
});

/* =====================================================================
   KHỐI 3: LẤY DỮ LIỆU TỪ GIẤY SẢN LƯỢNG (GIỮ NGUYÊN)
   ===================================================================== */
document.addEventListener('DOMContentLoaded', function() {
    var btnGetGSL  = document.getElementById('btn-get-data-gsl');
    var loadingGSL = document.getElementById('gsl-loading-msg');

    if (btnGetGSL) {
        btnGetGSL.addEventListener('click', function() {
            var soDK    = document.getElementById('so_dang_ky').value.trim();
            var ngayEl  = document.querySelector('input[name="thoi_gian_ngay"]');
            var ngayGSSL = ngayEl ? ngayEl.value : '';

            if (!soDK) {
                alert('⚠️ Vui lòng nhập Số đăng ký tàu trước!');
                document.getElementById('so_dang_ky').focus();
                return;
            }
            if (!ngayGSSL) {
                alert('⚠️ Vui lòng chọn Ngày để hệ thống đối soát dữ liệu!');
                return;
            }

            loadingGSL.style.display = 'block';
            btnGetGSL.disabled = true;

            jQuery.ajax({
                url:  '<?php echo admin_url('admin-ajax.php'); ?>',
                type: 'POST',
                data: {
                    action:   'get_data_gsl_by_vessel',
                    so_dk:    soDK,
                    ngay:     ngayGSSL,
                    security: '<?php echo wp_create_nonce("get_gsl_nonce"); ?>'
                },
                success: function(response) {
                    loadingGSL.style.display = 'none';
                    btnGetGSL.disabled = false;

                    if (response.success) {
                        var res = response.data;
                        var msg = '✅ Đã tìm thấy Giấy ghi chép ngày ' + res.ngay_lap +
                                  '.\nBạn có muốn nạp dữ liệu LOÀI và SẢN LƯỢNG GIÁM SÁT vào phiếu này không?';

                        if (confirm(msg)) {
                            document.getElementById('chu_tau').value = res.chu_tau;
                            document.getElementById('chu_tau').dispatchEvent(new Event('input'));

                            document.querySelectorAll('#gssl-grid tbody tr').forEach(function(tr) {
                                tr.querySelectorAll('input').forEach(function(inp) { inp.value = ''; });
                            });

                            res.loai_data.forEach(function(item, index) {
 var i = index + 1;
 var inpTen = document.querySelector('input[name="loai_thuy_san[ten][' + i + ']"]');
 var inpGS = document.querySelector('input[name="loai_thuy_san[sl_giam_sat][' + i + ']"]');
 if (inpTen) inpTen.value = item.ten;
 if (inpGS)  {
 // Dọn rác: Dùng parseVN để bóc tách "2.000 kg" hoặc "2.000" về đúng số nguyên 2000
 var cleanValue = parseVN(item.kl);
 inpGS.value = cleanValue > 0 ? cleanValue : '';
 inpGS.dispatchEvent(new Event('input', { bubbles: true }));
 }
 });
                            alert('Đã nạp xong Sản lượng giám sát thực tế!');
                        }
                    } else {
                        alert('❌ ' + response.data);
                    }
                },
                error: function() {
                    loadingGSL.style.display = 'none';
                    btnGetGSL.disabled = false;
                    alert('🚫 Lỗi kết nối hệ thống. Vui lòng thử lại sau!');
                }
            });
        });
    }
});

/* =====================================================================
   KHỐI 4: SUBMIT CONFIRM + MODAL THÀNH CÔNG (GIỮ NGUYÊN)
   ===================================================================== */
document.addEventListener('DOMContentLoaded', function() {
    var form         = document.getElementById('qlslts-phieu-giam-sat');
    var isAuthorized = <?php echo ($can_use_form ? 'true' : 'false'); ?>;

    if (form && isAuthorized) {
        form.addEventListener('submit', function(e) {
            var ok = confirm('Bạn chắc chắn LƯU PHIẾU không?');
            if (!ok) { e.preventDefault(); return; }
        });
    } else if (form && !isAuthorized) {
        form.addEventListener('submit', function(e) { e.preventDefault(); });
    }

    var modal    = document.getElementById('gssl-saved-modal');
    var closeBtn = document.getElementById('gssl-modal-close-btn');

    if (closeBtn) {
        closeBtn.addEventListener('click', function(e) {
            e.preventDefault();
            if (modal) modal.classList.remove('is-open');
            var url = new URL(window.location.href);
            url.searchParams.delete('submission_success');
            url.searchParams.delete('phieu_id');
            window.history.replaceState({}, '', url.toString());
            alert('Đã lưu phiếu thành công!');
        });
    }

    var noAccessClose = document.getElementById('gssl-no-access-close');
    if (noAccessClose) {
        noAccessClose.addEventListener('click', function() {
            var popup = document.getElementById('gssl-no-access');
            if (popup) popup.classList.remove('is-open');
        });
    }
});

/* =====================================================================
   KHỐI 5: GHI THÔNG TIN NGƯỜI GIÁM SÁT VÀO HIDDEN FIELD (GIỮ NGUYÊN)
   ===================================================================== */
document.addEventListener('DOMContentLoaded', function() {
    var form       = document.getElementById('qlslts-phieu-giam-sat');
    var isAuthorized = <?php echo ($can_use_form ? 'true' : 'false'); ?>;
    var nameInput  = document.getElementById('nguoi_gs_name');
    var unitInput  = document.getElementById('nguoi_gs_unit');
    var fullHidden = document.getElementById('nguoi_gs_full');

    if (form && isAuthorized && nameInput && unitInput && fullHidden) {
        form.addEventListener('submit', function() {
            var ten   = nameInput.value.trim();
            var donvi = unitInput.value.trim();
            if (donvi && !donvi.toLowerCase().startsWith('cảng cá')) {
                donvi = 'Cảng cá ' + donvi;
            }
            fullHidden.value = ten && donvi ? (ten + ' - ' + donvi) : (ten || '');
        });
    }
});

/* =====================================================================
   KHỐI 6: LOGIN POPUP + VALIDATE TRƯỚC KHI SUBMIT (GIỮ NGUYÊN)
   ===================================================================== */
document.addEventListener('DOMContentLoaded', function() {
    var isLoggedIn   = <?php echo $is_logged_in ? 'true' : 'false'; ?>;
    var isAuthorized = <?php echo ($can_use_form ? 'true' : 'false'); ?>;
    var form         = document.getElementById('qlslts-phieu-giam-sat');
    var loginPopup   = document.getElementById('gssl-login-required');
    var missingPopup = document.getElementById('gssl-missing-data');

    /* Nút đóng popup dùng class gssl-popup-close */
    document.querySelectorAll('.gssl-popup-close').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var target = this.getAttribute('data-target');
            var box    = document.getElementById(target);
            if (box) box.classList.remove('is-open');
        });
    });

    /* Chặn submit nếu chưa login hoặc thiếu dữ liệu */
    if (form && isAuthorized) {
        form.addEventListener('submit', function(e) {
            if (!isLoggedIn) {
                e.preventDefault();
                if (loginPopup) loginPopup.classList.add('is-open');
                return;
            }
            if (typeof gsslValidateForm === 'function' && !gsslValidateForm()) {
                e.preventDefault();
                if (missingPopup) missingPopup.classList.add('is-open');
            }
        });
    }

    var keepBtn = document.getElementById('gssl-missing-keep');
    if (keepBtn) {
        keepBtn.addEventListener('click', function() {
            if (missingPopup) missingPopup.classList.remove('is-open');
        });
    }

    var exitBtn = document.getElementById('gssl-missing-exit');
    if (exitBtn) {
        exitBtn.addEventListener('click', function() {
            window.location.href = this.getAttribute('data-home') || '/';
        });
    }
});

/* =====================================================================
   KHỐI 7: HÀM VALIDATE FORM (GIỮ NGUYÊN)
   ===================================================================== */
function gsslValidateForm() {
    var requiredIds = [
        'so_dang_ky', 'chieu_dai_tau', 'cong_suat_tau',
        'giay_phep_khai_thac', 'thoi_han_den',
        'chu_tau', 'so_dien_thoai', 'dia_chi'
    ];
    for (var i = 0; i < requiredIds.length; i++) {
        var el = document.getElementById(requiredIds[i]);
        if (!el || el.value.trim() === '') return false;
    }

    var tenArr = document.querySelectorAll('input[name^="loai_thuy_san[ten]"]');
    var kbArr  = document.querySelectorAll('input[name^="loai_thuy_san[sl_khai_bao]"]');
    var gsArr  = document.querySelectorAll('input[name^="loai_thuy_san[sl_giam_sat]"]');
    var hasFullRow = false;

    for (var j = 0; j < tenArr.length; j++) {
        var ten = tenArr[j].value.trim();
        var kb  = kbArr[j] ? kbArr[j].value.trim() : '';
        var gs  = gsArr[j] ? gsArr[j].value.trim() : '';

        if (ten === '' && kb === '' && gs === '') continue;
 if (ten === '' || kb === '' || gs === '') return false;
 hasFullRow = true;
 }

 return hasFullRow;
}

/* =====================================================================
KHỐI 8: TỰ ĐỘNG XỬ LÝ SỐ ĐĂNG KÝ (MÃ TỈNH + SỐ + -TS)
===================================================================== */
document.addEventListener('DOMContentLoaded', function() {
 var maTinhSel = document.getElementById('ma_tinh_input');
 var soHieuInp = document.getElementById('so_hieu_input');
 var hiddenSDK = document.getElementById('so_dang_ky');
 var btnLookup = document.getElementById('qlslts-mobile-lookup');
 var formEl    = document.getElementById('qlslts-phieu-giam-sat');
 var submitBtn = formEl ? formEl.querySelector('button[name="submit_phieu"]') : null;
 var guardPopup = document.getElementById('gssl-gsl48h-guard');
 var guardClose = document.getElementById('gssl-gsl48h-close');

 function showGslGuardPopup() {
 if (!guardPopup) return;
 guardPopup.classList.add('is-open');
 }

 if (guardClose && guardPopup) {
 guardClose.addEventListener('click', function() {
 guardPopup.classList.remove('is-open');
 });
 }

 function lockSubmitByGsl48h(isLocked, message) {
 if (!submitBtn) return;
 if (isLocked) {
 submitBtn.disabled = true;
 submitBtn.dataset.gsl48hLocked = '1';
 submitBtn.title = message || 'Tàu này chưa bốc dỡ sản lượng';
 } else {
 submitBtn.disabled = false;
 delete submitBtn.dataset.gsl48hLocked;
 submitBtn.title = '';
 }
 }

 async function verifyGsl48h() {
 if (!hiddenSDK || !hiddenSDK.value) return;
 try {
 var url = (qlsltsVars.rest || '').replace(/\/$/, '') + '/gsl-eligibility?so_dk=' + encodeURIComponent(hiddenSDK.value) + '&hours=48';
 var res = await fetch(url, {
 headers: { 'X-WP-Nonce': qlsltsVars.nonce }
 });
 var data = await res.json();
 if (!res.ok || !data || !data.ok) {
 lockSubmitByGsl48h(true, 'Tàu này chưa bốc dỡ sản lượng');
 showGslGuardPopup();
 return;
 }
 lockSubmitByGsl48h(false, '');
 } catch (err) {
 lockSubmitByGsl48h(true, 'Tàu này chưa bốc dỡ sản lượng');
 showGslGuardPopup();
 }
 }

 function updateHiddenSDK() {
 if (!maTinhSel || !soHieuInp || !hiddenSDK) return;
 var maTinh = maTinhSel.value.trim().toUpperCase();
 var raw = soHieuInp.value.trim().toUpperCase();
 
 if (raw === '') {
 hiddenSDK.value = '';
 return;
 }
 
 // Lọc bỏ tiền tố/hậu tố nếu người dùng vô tình dán nguyên cụm vào
 var regexPrefix = new RegExp('^' + maTinh + '-?', 'gi');
 var mid = raw.replace(regexPrefix, '').replace(/-?TS$/gi, '');
 
 // Cập nhật lại input hiển thị (chỉ lấy số) và lưu chuỗi đầy đủ vào ô ẩn
 soHieuInp.value = mid;
 hiddenSDK.value = maTinh + '-' + mid + '-TS';
 }

 if (maTinhSel && soHieuInp) {
 maTinhSel.addEventListener('change', updateHiddenSDK);
 soHieuInp.addEventListener('input', updateHiddenSDK);
 soHieuInp.addEventListener('blur', function() { updateHiddenSDK(); verifyGsl48h(); });
 }

 // Đảm bảo cập nhật trị ẩn ngay trước khi bấm Tra cứu
 if (btnLookup) {
 btnLookup.addEventListener('click', function() {
 updateHiddenSDK();
 verifyGsl48h();
 });
 }

 if (formEl) {
 formEl.addEventListener('submit', function(e) {
 if (submitBtn && submitBtn.dataset.gsl48hLocked === '1') {
 e.preventDefault();
 showGslGuardPopup();
 }
 });
 }
});
</script>