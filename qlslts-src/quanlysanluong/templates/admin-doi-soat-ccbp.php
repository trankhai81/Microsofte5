<?php if ( ! defined('ABSPATH') ) exit; ?>

<style>
    /* CSS CƠ BẢN & FIX LAYOUT */
    .wrap { max-width: 100%; margin-right: 20px; }
    .doi-soat-section { clear: both; width: 100%; margin-bottom: 30px; display: block; }
    .import-wrapper { background: #fff; padding: 20px; border: 1px solid #ccd0d4; border-radius: 8px; margin: 20px 0; clear: both; }
    
    /* DASHBOARD THỐNG KÊ - Tối ưu Grid */
    .summary-grid { 
        display: grid; 
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); 
        gap: 15px; 
        margin-bottom: 25px; 
        width: 100%; 
    }
    .stat-card { background: #fff; border: 1px solid #ccd0d4; border-radius: 8px; display: flex; flex-direction: column; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
    .stat-card.unique { border-style: dashed; border-color: #107c41; }
    .stat-card .stat-content { padding: 15px; text-align: center; flex-grow: 1; }
    .stat-card h4 { margin: 0 0 10px 0; color: #646970; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; }
    .stat-card .count { font-size: 28px; font-weight: bold; color: #2271b1; }
    .stat-action { padding: 8px; background: #f9f9f9; border-top: 1px solid #eee; text-align: center; }

    /* BỘ LỌC RESPONSIVE */
    .filter-container {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        flex-wrap: wrap;
        gap: 15px;
        background: #fff;
        padding: 15px;
        border: 1px solid #ccd0d4;
        border-radius: 8px;
    }
    .filter-form-inline {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    /* BẢNG THỐNG KÊ - Cho phép cuộn ngang trên Mobile */
    .summary-table-container { 
        background: #fff; 
        border: 1px solid #ccd0d4; 
        border-radius: 8px; 
        margin-bottom: 30px; 
        overflow-x: auto; /* Quan trọng: Tạo thanh cuộn ngang */
        -webkit-overflow-scrolling: touch;
    }
    .summary-table { width: 100%; border-collapse: collapse; min-width: 800px; /* Đảm bảo bảng không bị nén quá nhỏ */ }
    .summary-table th, .summary-table td { padding: 12px; border-bottom: 1px solid #eee; font-size: 13px; text-align: left; }
    
    /* KẾT QUẢ NÂNG CAO */
    .issue-container { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-bottom: 30px; width: 100%; }

    /* MEDIA QUERIES - DÀNH RIÊNG CHO MOBILE */
    @media (max-width: 782px) {
        .filter-form-inline {
            flex-direction: column;
            align-items: stretch;
            width: 100%;
        }
        .filter-form-inline input, .filter-form-inline select, .filter-form-inline button {
            width: 100%; /* Các ô chọn chiếm 100% chiều ngang trên mobile */
            margin: 5px 0;
        }
        .user-context-bar {
            flex-direction: column;
            gap: 10px;
        }
        .import-wrapper div[style*="grid-template-columns"] {
            grid-template-columns: 1fr !important; /* Upload file xếp thành 1 cột */
        }
        .stat-card .count { font-size: 22px; }
        h1 { font-size: 1.5em; }
    }
    
    /* Tùy chỉnh bảng lịch Datepicker - MODERN UI VERSION */
    #ui-datepicker-div { 
        z-index: 999999 !important; 
        box-shadow: 0 10px 25px rgba(0,0,0,0.2); 
        border: none; 
        border-radius: 12px;
        padding: 10px;
        background: #fff;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    }
    .ui-datepicker-header { 
        background: #2271b1 !important; 
        color: #fff !important; 
        border: none !important; 
        border-radius: 8px;
        margin-bottom: 5px;
    }
    .ui-datepicker-title { font-weight: 600; font-size: 15px; }
    .ui-datepicker-prev span, .ui-datepicker-next span { filter: brightness(0) invert(1); cursor: pointer; }
    
    /* Làm đẹp các ô ngày */
    .ui-datepicker-calendar { border-spacing: 2px; border-collapse: separate; }
    .ui-datepicker-calendar th { padding: 8px 0; color: #646970; font-size: 11px; text-transform: uppercase; }
    /* Sửa lỗi hiển thị thiếu ngày trong lịch */
.ui-datepicker-calendar td {
    padding: 2px !important; /* Tạo khoảng trống đều giữa các ô */
}

.ui-state-default { 
    border: none !important; 
    background: #f8f9fa !important; 
    text-align: center !important; 
    border-radius: 6px !important; /* Chuyển từ hình tròn sang hình vuông bo góc để an toàn hơn */
    width: 100% !important;
    min-width: 30px;
    height: 32px !important; 
    line-height: 32px !important;
    display: block !important;
    margin: 0 auto;
    transition: all 0.2s ease;
    color: #1d2327 !important;
    box-sizing: border-box !important;
}

/* Đảm bảo bảng lịch không bị cắt cụt */
.ui-datepicker table {
    margin: 0 !important;
    border-collapse: collapse !important;
    width: 100% !important;
}
    .ui-state-default:hover { background: #f0f6fb !important; color: #2271b1 !important; transform: scale(1.1); }
    
    /* Ngày đang chọn và ngày hôm nay */
    .ui-state-highlight { background: #e5f3ff !important; color: #2271b1 !important; font-weight: bold; }
    .ui-state-active { background: #2271b1 !important; color: #fff !important; font-weight: bold; box-shadow: 0 4px 8px rgba(34,113,177,0.3); }

    /* Fix các nút chọn Tháng/Năm - Đã tinh chỉnh thu nhỏ tối ưu */
    .ui-datepicker-title select { 
        padding: 1px 2px !important; 
        border-radius: 4px; 
        border: 1px solid #ddd; 
        font-size: 11px !important; 
        margin: 0 1px;
        font-weight: 500;
        height: 22px !important; /* Khống chế chiều cao để thanh thoát hơn */
        line-height: 1 !important;
        vertical-align: middle;
        background: #f9f9f9;
        cursor: pointer;
    }
    
    /* Tùy chỉnh bảng lịch Datepicker */
    #ui-datepicker-div { 
        z-index: 999999 !important; 
        box-shadow: 0 4px 20px rgba(0,0,0,0.15); 
        border: 1px solid #ccd0d4; 
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
    }
    .ui-datepicker-header { background: #2271b1 !important; color: #fff !important; border: none !important; }
    .ui-datepicker-prev span, .ui-datepicker-next span { filter: brightness(0) invert(1); }
    .ui-state-highlight { background: #f0f6fb !important; border-color: #2271b1 !important; }
    .ui-state-active { background: #2271b1 !important; color: #fff !important; }

    
</style>

<div class="wrap">
    <h1>📊 Đối soát dữ liệu Cảng cá & Biên phòng</h1>
    <hr class="wp-header-end">

    <?php
    $logic = new QLSLTS_Doi_Soat_CCBP();
    
    // 1. Lấy ngữ cảnh người dùng chuẩn từ Class xử lý logic
    $ctx = $logic->get_current_user_context();
    $is_admin = $ctx['can_manage'];
    
    // Khôi phục các biến cần thiết cho phần hiển thị Form Upload/Xóa
    $user_id = get_current_user_id();
    $u_cang  = $ctx['cang_id']; // Lấy ID cảng từ context
    $u_role  = $ctx['role'];    // Lấy chức vụ từ context
    
    // Xác định quyền nhân sự (Staff) để hiện phần Upload
    // Staff là người được gán Cảng HOẶC là Admin hệ thống
    $is_staff = !empty($u_cang) || $is_admin;

    // 2. Chuyển đổi Ngày/Tháng/Năm sang Năm-Tháng-Ngày để xử lý database
    $raw_df = $_GET['df'] ?? date('Y-m-d');
    $raw_dt = $_GET['dt'] ?? date('Y-m-d');
    // Bổ sung hứng dữ liệu Kỳ 2 từ URL
    $raw_df2 = $_GET['df2'] ?? '';
    $raw_dt2 = $_GET['dt2'] ?? '';

    $format_to_db = function($date_str) {
        if (strpos($date_str, '/') !== false) {
            $parts = explode('/', $date_str);
            if (count($parts) == 3) return "{$parts[2]}-{$parts[1]}-{$parts[0]}";
        }
        return $date_str;
    };

    $df = $format_to_db($raw_df);
    $dt = $format_to_db($raw_dt);
    // Format Kỳ 2
    $df2 = $raw_df2 ? $format_to_db($raw_df2) : '';
    $dt2 = $raw_dt2 ? $format_to_db($raw_dt2) : '';
    
    // Định dạng để in ra HTML
    $df2_display = $df2 ? date('d/m/Y', strtotime($df2)) : '';
    $dt2_display = $dt2 ? date('d/m/Y', strtotime($dt2)) : '';
    $s_sdk = $_GET['s_sdk'] ?? ''; 
    // ÉP KIỂU MẢNG: Đảm bảo filter_type luôn là mảng để xử lý đồng nhất với Checkbox
    $filter_type = $_GET['filter_type'] ?? [];
    if (!is_array($filter_type)) {
        $filter_type = !empty($filter_type) ? [$filter_type] : [];
    }
    $paged = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
    $per_page = isset($_GET['per_page']) ? intval($_GET['per_page']) : 20;
    
    // NHẬN 2 MẢNG CHIỀU DÀI RIÊNG BIỆT TỪ URL
    $len_bp = $_GET['len_group_bp'] ?? [];
    $len_cc = $_GET['len_group_cc'] ?? [];
    $s_cang = $_GET['select_cang'] ?? '';

    // 3. LẤY DỮ LIỆU THỐNG KÊ THEO LOGIC LỌC BẤT ĐỐI XỨNG
    $summary = $logic->get_reconciliation_summary($df, $dt, $len_bp, $len_cc, $s_cang, $filter_type);
    $total_items = $logic->get_total_comparison_records($df, $dt, $s_sdk, $filter_type);
    $total_pages = ceil($total_items / $per_page);

    // 4. XÁC ĐỊNH PHẠM VI HIỂN THỊ DỰA TRÊN CONTEXT
    $port_names = $logic->get_all_ports();
    
    if ($ctx['can_view_all']) {
        $display_scope = !empty($s_cang) ? 'Xem riêng Cảng: ' . ($port_names[$s_cang] ?? $s_cang) : 'Toàn tỉnh';
    } 
    elseif (!empty($ctx['cang_id'])) {
        $display_scope = 'Cảng: ' . ($port_names[$ctx['cang_id']] ?? $ctx['cang_id']);
    } 
    else {
        $display_scope = 'Toàn tỉnh';
    }
            // Định dạng ngày Việt Nam để hiển thị
            $df_display = date('d/m/Y', strtotime($df));
            $dt_display = date('d/m/Y', strtotime($dt));
        ?>
        <div class="user-context-bar" style="background:#fff; padding:10px 15px; border:1px solid #ccd0d4; border-radius:6px; display:flex; gap:20px; font-size:13px; margin-bottom:15px;">
            <span>Phạm vi: <strong><?php echo esc_html($display_scope); ?></strong></span>
            <span>Thời gian đang xem: <strong><?php echo "$df_display ⇢ $dt_display"; ?></strong></span>
        </div>

    <?php if ( $is_admin || ($is_staff && !empty($u_cang)) ) : ?>
    <div class="import-wrapper" style="background: transparent; border: none; padding: 0; margin-top: 20px;">
        <form id="form-import-ccbp" enctype="multipart/form-data">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 20px;">
                
                <div style="background: #fff; padding: 20px; border: 1px solid #ccd0d4; border-radius: 8px; border-top: 4px solid #2271b1; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                    <h3 style="margin-top:0; color:#2271b1; border-bottom: 1px solid #eee; padding-bottom: 10px;">
                        <span class="dashicons dashicons-shield"></span> PHẦN TẢI LÊN CỦA BIÊN PHÒNG
                    </h3>
                    <div style="display: flex; gap: 20px; margin-top: 15px;">
                        <div>
                            <label for="bp_file_xuat"><strong>Tệp XUẤT LẠCH:</strong></label><br>
                            <input type="file" name="bp_file_xuat" id="bp_file_xuat" accept=".xlsx" style="margin-top:8px;">
                        </div>
                        <div>
                            <label for="bp_file_nhap"><strong>Tệp NHẬP LẠCH:</strong></label><br>
                            <input type="file" name="bp_file_nhap" id="bp_file_nhap" accept=".xlsx" style="margin-top:8px;">
                        </div>
                    </div>
                    <p class="description" style="margin-top:15px;">* Sử dụng mẫu Xuất/Nhập lạch của Biên phòng.</p>
                </div>

                <div style="background: #fff; padding: 20px; border: 1px solid #ccd0d4; border-radius: 8px; border-top: 4px solid #107c41; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                    <h3 style="margin-top:0; color:#107c41; border-bottom: 1px solid #eee; padding-bottom: 10px;">
                        <span class="dashicons dashicons-businessman"></span> PHẦN TẢI LÊN CỦA CẢNG CÁ
                    </h3>
                    <div style="display: flex; gap: 20px; margin-top: 15px;">
                        <div>
                            <label for="bql_file_cap"><strong>Tệp CẬP CẢNG:</strong></label><br>
                            <input type="file" name="bql_file_cap" id="bql_file_cap" accept=".xlsx" style="margin-top:8px;">
                        </div>
                        <div>
                            <label for="bql_file_roi"><strong>Tệp RỜI CẢNG:</strong></label><br>
                            <input type="file" name="bql_file_roi" id="bql_file_roi" accept=".xlsx" style="margin-top:8px;">
                        </div>
                    </div>
                    <p class="description" style="margin-top:15px;">* Sử dụng mẫu tệp Cập/Rời Cảng của Cảng cá.</p>
                </div>

            </div>

            <div style="margin-top: 20px; background: #fff; padding: 15px; border-radius: 8px; border: 1px solid #ccd0d4; display: flex; justify-content: space-between; align-items: center;">
                <div id="import-status-msg" style="margin:0; padding:0; border:none;"></div>
                <div>
                    <button type="button" class="button button-primary" onclick="handleImportAction('update')">
                        <span class="dashicons dashicons-update"></span> CẬP NHẬT DỮ LIỆU
                    </button>
                    <?php if ($is_admin) : ?>
                        <button type="button" class="button" onclick="clearAllData()" style="margin-left:10px;">XÓA DỮ LIỆU CŨ</button>
                    <?php endif; ?>
                </div>
                <div class="danger-zone-compact" style="margin-top: 20px; border: 1px solid #f5c6cb; background: #fff5f5; padding: 10px 15px; border-radius: 6px; display: inline-block; max-width: 100%;">
            <div style="display: flex; align-items: center; gap: 15px; flex-wrap: wrap;">
                <span style="color: #d32f2f; font-weight: bold; font-size: 12px;">
    <span class="dashicons dashicons-warning" style="font-size: 16px;"></span> XOÁ DỮ LIỆU CỦA:
</span>
<select id="del_target_unit" style="height: 28px; font-size: 12px; border-color: #f5c6cb; margin-right: 5px;">
    <option value="all">-- Tất cả (Xóa cả lượt) --</option>
    <option value="bp_nhap">Biên phòng: Nhập lạch</option>
    <option value="bp_xuat">Biên phòng: Xuất lạch</option>
    <option value="cc_cap">Cảng cá: Cập cảng</option>
    <option value="cc_roi">Cảng cá: Rời cảng</option>
    <option value="bp">Biên phòng: Cả Nhập & Xuất</option>
    <option value="cc">Cảng cá: Cả Cập & Rời</option>
</select>
<span style="color: #d32f2f; font-weight: bold; font-size: 12px;">KỲ: </span>
                
                <input type="text" id="del_df" class="datepicker-vn" placeholder="Từ ngày" style="height: 28px; font-size: 12px; border-color: #f5c6cb; width:100px; text-align:center;">
                <span style="color: #666;">⇢</span>
                <input type="text" id="del_dt" class="datepicker-vn" placeholder="Đến ngày" style="height: 28px; font-size: 12px; border-color: #f5c6cb; width:100px; text-align:center;">
                
                <button type="button" class="button button-small" style="background: #d32f2f; color: white; border: none; height: 28px; line-height: 26px;" onclick="handleDeleteRange()">
                    <span class="dashicons dashicons-trash" style="font-size: 14px; margin-top: 6px;"></span> Xoá ngay
                </button>
            </div>
        </div>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <div class="doi-soat-section" style="clear: both; margin-bottom: 30px; width: 100%;">
        <div class="filter-container">
            <h3 style="margin:0; color:#2271b1;"><span class="dashicons dashicons-external"></span> THỐNG KÊ THEO LƯỢT</h3>
            
            <div class="filter-form-wrapper">
                <form method="get" class="filter-form-inline">
                    <input type="hidden" name="page" value="qlslts-doi-soat-ccbp">
                    <span style="font-weight: bold; color: #2271b1;">Kỳ 1:</span>
                    <input type="text" name="df" class="datepicker-vn" value="<?php echo date('d/m/Y', strtotime($df)); ?>" style="width:100px; text-align:center; border-color: #2271b1;">
                    <span>⇢</span>
                    <input type="text" name="dt" class="datepicker-vn" value="<?php echo date('d/m/Y', strtotime($dt)); ?>" style="width:100px; text-align:center; border-color: #2271b1;">

                    <span style="font-weight: bold; margin-left: 15px; color: #e67e22;">Kỳ 2 (So sánh):</span>
                    <input type="text" name="df2" class="datepicker-vn" value="<?php echo esc_attr($df2_display); ?>" placeholder="Từ ngày" style="width:100px; text-align:center; border-color: #e67e22;">
                    <span>⇢</span>
                    <input type="text" name="dt2" class="datepicker-vn" value="<?php echo esc_attr($dt2_display); ?>" placeholder="Đến ngày" style="width:100px; text-align:center; border-color: #e67e22;">

                    <?php 
                // Cho phép Admin và tất cả Lãnh đạo tỉnh sử dụng bộ lọc cảng
                if ($ctx['can_view_all']) : 
                ?>
                    <span style="font-weight: bold; margin-left: 15px;">Cảng:</span>
                    <select name="select_cang" style="min-width: 140px; border-color: #2271b1;">
                        <option value="">-- Tất cả cảng --</option>
                        <?php 
                        // NHIỆM VỤ: DS TÊN CẢNG - Tự động cập nhật danh sách từ module Danh mục
                        $dynamic_ports = $logic->get_all_ports();
                        foreach ($dynamic_ports as $p_id => $p_name) {
                            echo '<option value="'.esc_attr($p_id).'" '.selected($s_cang, $p_id, false).'>'.esc_html($p_name).'</option>';
                        }
                        ?>
                    </select>
                    <?php endif; ?>

                    <span style="font-weight: bold; margin-left: 15px; color: #2271b1;">Dữ liệu hoạt động:</span>
                    <div style="display: inline-flex; align-items: center; gap: 12px; background: #fff; padding: 5px 15px; border: 1px solid #2271b1; border-radius: 4px;">
                        <?php 
                        $selected_types = is_array($_GET['filter_type'] ?? '') ? $_GET['filter_type'] : (!empty($_GET['filter_type']) ? [$_GET['filter_type']] : []);
                        $types_list = [
                            'xuat_lach' => 'Xuất lạch',
                            'nhap_lach' => 'Nhập lạch',
                            'cap_cang'  => 'Cập cảng',
                            'roi_cang'  => 'Rời cảng'
                        ];
                        foreach ($types_list as $val => $label) : 
                            $checked = in_array($val, $selected_types) ? 'checked' : '';
                        ?>
                            <label style="margin: 0; cursor: pointer; font-size: 13px; display: flex; align-items: center;">
                                <input type="checkbox" name="filter_type[]" value="<?php echo $val; ?>" <?php echo $checked; ?> style="margin-right: 5px; border-color: #2271b1;"> <?php echo $label; ?>
                            </label>
                        <?php endforeach; ?>
                        <?php if (empty($selected_types)) : ?>
                            <span style="font-size: 11px; color: #666; font-style: italic; margin-left: 5px;">(Mặc định: Tất cả)</span>
                        <?php endif; ?>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 8px; margin-left: 15px; padding: 10px; background: #f9f9f9; border: 1px solid #ccd0d4; border-radius: 8px;">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <span style="font-weight: bold; color: #d32f2f; min-width: 130px; font-size: 12px;">Lmax BIÊN PHÒNG:</span>
                            <div style="display: inline-flex; align-items: center; gap: 10px;">
                                <?php 
                                $sel_bp = is_array($_GET['len_group_bp'] ?? '') ? $_GET['len_group_bp'] : (!empty($_GET['len_group_bp']) ? [$_GET['len_group_bp']] : []);
                                foreach (['6-12'=>'6-12m', '12-15'=>'12-15m', '15-24'=>'15-24m', 'ge24'=>'>=24m'] as $v => $l) : 
                                    $chk = in_array($v, $sel_bp) ? 'checked' : '';
                                ?>
                                    <label style="margin:0; cursor:pointer; font-size:12px; display:flex; align-items:center;"><input type="checkbox" name="len_group_bp[]" value="<?php echo $v; ?>" <?php echo $chk; ?> style="margin-right:3px;"> <?php echo $l; ?></label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div style="border-top: 1px dashed #ccc; width: 100%;"></div>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <span style="font-weight: bold; color: #107c41; min-width: 130px; font-size: 12px;">Lmax CẢNG CÁ:</span>
                            <div style="display: inline-flex; align-items: center; gap: 10px;">
                                <?php 
                                $sel_cc = is_array($_GET['len_group_cc'] ?? '') ? $_GET['len_group_cc'] : (!empty($_GET['len_group_cc']) ? [$_GET['len_group_cc']] : []);
                                foreach (['6-12'=>'6-12m', '12-15'=>'12-15m', '15-24'=>'15-24m', 'ge24'=>'>=24m'] as $v => $l) : 
                                    $chk = in_array($v, $sel_cc) ? 'checked' : '';
                                ?>
                                    <label style="margin:0; cursor:pointer; font-size:12px; display:flex; align-items:center;"><input type="checkbox" name="len_group_cc[]" value="<?php echo $v; ?>" <?php echo $chk; ?> style="margin-right:3px;"> <?php echo $l; ?></label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="button button-primary">Xem báo cáo</button>
                    <button type="button" class="button button-secondary" onclick="exportFullReport()" style="background: #107c41; color: white; border: none;">
                    <span class="dashicons dashicons-media-spreadsheet"></span> BÁO CÁO TỔNG HỢP
                </button>
                <button type="button" class="button button-secondary" onclick="exportMasterReport()" style="background: #2271b1; color: white; border: none; margin-left:5px;">
                    <span class="dashicons dashicons-media-interactive"></span> 📥 BÁO CÁO TOÀN DIỆN
                </button>
                <button type="button" class="button button-secondary" onclick="openAuditLogModal()" style="background: #646970; color: white; border: none; margin-left:5px;">
                <span class="dashicons dashicons-backup"></span> XEM LỊCH SỬ XÓA
                </button>
                </form>
            </div>
        </div>

        <div class="summary-grid">
            <?php 
            // 1. XÁC ĐỊNH DANH SÁCH THẺ ĐƯỢC PHÉP HIỂN THỊ (Đồng bộ với Mảng Checkbox)
            $visible_keys = [];
            if (empty($filter_type)) { 
                // Nếu không tích ô nào -> Hiện tất cả 4 thẻ
                $visible_keys = ['xuat_lach', 'nhap_lach', 'cap_cang', 'roi_cang']; 
            } else { 
                // Nếu có tích -> Chỉ hiện những thẻ đã được tích chọn
                $visible_keys = $filter_type; 
            }

            // KHỐI 1: THỐNG KÊ THEO LƯỢT
            $stats_labels = [
                'xuat_lach' => ['title' => 'Tổng Lượt Xuất lạch', 'count' => $summary['total']['count_xuat_lach'] ?? 0],
                'nhap_lach' => ['title' => 'Tổng Lượt Nhập lạch', 'count' => $summary['total']['count_nhap_lach'] ?? 0],
                'cap_cang'  => ['title' => 'Tổng Lượt Cập cảng', 'count' => $summary['total']['count_cap_cang'] ?? 0],
                'roi_cang'  => ['title' => 'Tổng Lượt Rời cảng', 'count' => $summary['total']['count_roi_cang'] ?? 0]
            ];
            foreach ($stats_labels as $key => $val) :
                // BỔ SUNG ĐIỀU KIỆN LỌC HIỂN THỊ: Chỉ hiện các thẻ thuộc nhóm dữ liệu đã chọn
                if (!in_array($key, $visible_keys)) continue;
            ?>
            <div class="stat-card">
                <div class="stat-content">
                    <h4><?php echo $val['title']; ?></h4>
                    <div class="count"><?php echo $val['count']; ?></div>
                </div>
                <div class="stat-action"><button class="btn-export-issue" onclick="exportIssue('<?php echo $key; ?>')">📥 Danh sách</button></div>
            </div>
            <?php endforeach; ?>

            <?php 
            // KHỐI 2: THỐNG KÊ TÀU ĐỊNH DANH (KHÔNG TRÙNG)
            $unique_labels = [
                'unique_xuat' => ['title' => 'Tổng tàu Xuất lạch (không trùng)', 'count' => count($summary['total']['unique_xuat'] ?? []), 'type' => 'xuat_lach'],
                'unique_nhap' => ['title' => 'Tổng tàu Nhập lạch (không trùng)', 'count' => count($summary['total']['unique_nhap'] ?? []), 'type' => 'nhap_lach'],
                'unique_cap'  => ['title' => 'Tổng tàu Cập cảng (không trùng)', 'count' => count($summary['total']['unique_cap'] ?? []), 'type' => 'cap_cang'],
                'unique_roi'  => ['title' => 'Tổng tàu Rời cảng (không trùng)', 'count' => count($summary['total']['unique_roi'] ?? []), 'type' => 'roi_cang']
            ];
            foreach ($unique_labels as $k => $v) :
                // BỔ SUNG ĐIỀU KIỆN LỌC HIỂN THỊ: Dựa trên field 'type' của tàu định danh
                if (!in_array($v['type'], $visible_keys)) continue;
            ?>
            <div class="stat-card unique">
                <div class="stat-content">
                    <h4 style="color:#107c41;"><?php echo $v['title']; ?></h4>
                    <div class="count" style="color:#107c41;"><?php echo $v['count']; ?></div>
                </div>
                <div class="stat-action"><button class="btn-export-issue" style="border-color:#107c41; color:#107c41;" onclick="exportByGroup('<?php echo $v['type']; ?>', '', 'vessel')">📥 Định danh tàu</button></div>
            </div>
            <?php endforeach; ?>
        </div>

    <?php 
    // HIỂN THỊ KHỐI NÂNG CAO: Khi chọn "Tất cả" hoặc chọn từ 2 loại hoạt động trở lên
    $show_advanced = (empty($filter_type) || count($filter_type) > 1);
    ?>
    <div class="doi-soat-section" style="clear: both; width: 100%; margin: 30px 0; display: <?php echo $show_advanced ? 'block' : 'none'; ?>;">
        <h2 style="margin-bottom:20px; color:#d32f2f;"><span class="dashicons dashicons-warning"></span> Kết quả đối soát quy trình nâng cao</h2>
        <div class="issue-container">
            
            <div class="issue-card danger">
                <?php 
                    $data_1 = $summary['total']['nhap_no_cap'] ?? [];
                    $u_vessels_1_count = !empty($data_1) ? count(array_unique(array_column($data_1, 'sdk'))) : 0; 
                ?>
                <div class="issue-header">
                    <strong>1. Nhập lạch ⇢ Không Cập cảng:</strong> 
                    <span class="count-tag" style="background:#d32f2f; color:#fff; padding:2px 8px; border-radius:4px; margin-left:5px;"><?php echo $u_vessels_1_count; ?> tàu</span>
                </div>
                <div class="issue-body" style="padding: 15px; min-height: 80px; display: flex; align-items: center;">
                    <div style="font-weight:bold; color:#d32f2f;">
                        <?php echo ($u_vessels_1_count > 0) ? "Phát hiện: " . count($data_1) . " lượt chưa vào cảng" : "✓ Không phát hiện"; ?>
                    </div>
                </div>
                <div class="stat-action"><button class="btn-export-issue" style="background:#d32f2f; color:#fff; width:100%; border:none; padding:10px; cursor:pointer; font-weight:bold;" onclick="exportIssue('nhap_no_cap')">📥 TẢI DANH SÁCH CHI TIẾT</button></div>
            </div>

            <div class="issue-card danger">
                <?php 
                    $data_2 = $summary['total']['cap_no_nhap'] ?? [];
                    $u_vessels_2_count = !empty($data_2) ? count(array_unique(array_column($data_2, 'sdk'))) : 0; 
                ?>
                <div class="issue-header">
                    <strong>2. Cập cảng ⇢ Không nhập lạch:</strong> 
                    <span class="count-tag" style="background:#d32f2f; color:#fff; padding:2px 8px; border-radius:4px; margin-left:5px;"><?php echo $u_vessels_2_count; ?> tàu</span>
                </div>
                <div class="issue-body" style="padding: 15px; min-height: 80px; display: flex; align-items: center;">
                    <div style="font-weight:bold; color:#d32f2f;">
                        <?php echo ($u_vessels_2_count > 0) ? "Phát hiện: " . count($data_2) . " lượt chưa báo BP" : "✓ Không phát hiện"; ?>
                    </div>
                </div>
                <div class="stat-action"><button class="btn-export-issue" style="background:#d32f2f; color:#fff; width:100%; border:none; padding:10px; cursor:pointer; font-weight:bold;" onclick="exportIssue('cap_no_nhap')">📥 TẢI DANH SÁCH CHI TIẾT</button></div>
            </div>

            <div class="issue-card warning">
                <?php $u_vessels_3_count = !empty($summary['total']['roi_no_xuat_30d']) ? count($summary['total']['roi_no_xuat_30d']) : 0; ?>
                <div class="issue-header">
                    <strong>3. Rời cảng > 30 ngày ⇢ Không Xuất lạch:</strong> 
                    <span class="count-tag" style="background:#e67e22; color:#fff; padding:2px 8px; border-radius:4px; margin-left:5px;"><?php echo $u_vessels_3_count; ?> tàu</span>
                </div>
                <div class="issue-body" style="padding: 15px; min-height: 80px; display: flex; align-items: center;">
                    <div style="font-weight:bold; color:#e67e22;">
                        <?php echo ($u_vessels_3_count > 0) ? "Cảnh báo: Vi phạm quy trình rời cảng" : "✓ Không phát hiện"; ?>
                    </div>
                </div>
                <div class="stat-action"><button class="btn-export-issue" style="background:#e67e22; color:#fff; width:100%; border:none; padding:10px; cursor:pointer; font-weight:bold;" onclick="exportIssue('roi_no_xuat_30d')">📥 TẢI DANH SÁCH CHI TIẾT</button></div>
            </div>

            <div class="issue-card warning">
                <?php $u_vessels_4_count = !empty($summary['total']['missing_at_sea_30d']) ? count($summary['total']['missing_at_sea_30d']) : 0; ?>
                <div class="issue-header">
                    <strong>4. Đi biển > 30 ngày ⇢ Không Nhập lạch:</strong> 
                    <span class="count-tag" style="background:#e67e22; color:#fff; padding:2px 8px; border-radius:4px; margin-left:5px;"><?php echo $u_vessels_4_count; ?> tàu</span>
                </div>
                <div class="issue-body" style="padding: 15px; min-height: 80px; display: flex; flex-direction: column; justify-content: center;">
                    <div style="font-size:11px; color:#666; margin-bottom:5px;">* Đã loại trừ danh sách mục 2</div>
                    <div style="font-weight:bold; color:#e67e22;">
                        <?php echo ($u_vessels_4_count > 0) ? "Cảnh báo: Tàu chưa về cảng > 30 ngày" : "✓ Không phát hiện"; ?>
                    </div>
                </div>
                <div class="stat-action"><button class="btn-export-issue" style="background:#e67e22; color:#fff; width:100%; border:none; padding:10px; cursor:pointer; font-weight:bold;" onclick="exportIssue('missing_at_sea_30d')">📥 TẢI DANH SÁCH CHI TIẾT</button></div>
            </div>
        </div>
    </div>

    </div> 

<div id="audit-log-modal" style="display:none; position:fixed; z-index:100000; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.5);">
    <div style="background:#fff; width:80%; max-width:900px; margin:5% auto; border-radius:8px; box-shadow:0 5px 15px rgba(0,0,0,0.3); overflow:hidden;">
        <div style="padding:15px 20px; background:#f6f7f7; border-bottom:1px solid #dcdcde; display:flex; justify-content:space-between; align-items:center;">
            <h3 style="margin:0;"><span class="dashicons dashicons-list-view"></span> Nhật ký 10 lần xóa gần nhất</h3>
            <div>
                <button type="button" class="button button-primary" onclick="printAuditLog()"><span class="dashicons dashicons-printer"></span> In Nhật ký</button>
                <button type="button" class="button" onclick="closeAuditLogModal()" style="margin-left:5px;">Đóng</button>
            </div>
        </div>
        <div id="audit-log-content" style="padding:20px; max-height:70vh; overflow-y:auto;">
            <table class="wp-list-table widefat fixed striped" id="table-to-print">
                <thead>
                    <tr>
                        <th width="18%">Thời gian</th>
                        <th width="15%">Người thực hiện</th>
                        <th width="52%">Chi tiết nội dung</th>
                        <th width="15%">Địa chỉ IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    global $wpdb;
                    $table_logs = $wpdb->prefix . 'qlslts_audit_logs';
                    
                    // 1. Nếu là Admin hoặc Lãnh đạo (can_view_all), xem toàn bộ 10 nhật ký mới nhất
                    if ($ctx['can_view_all']) {
                        $logs = $wpdb->get_results("SELECT * FROM $table_logs ORDER BY created_at DESC LIMIT 10");
                    } 
                    // 2. Nếu là Nhân viên cảng, chỉ xem nhật ký của những người thuộc cùng cảng với mình
                    else {
                        $u_cang_id = $ctx['cang_id'];
                        $logs = $wpdb->get_results($wpdb->prepare("
                            SELECT l.* FROM $table_logs l
                            INNER JOIN {$wpdb->usermeta} m ON l.user_id = m.user_id
                            WHERE m.meta_key = 'cang_ca_id' 
                            AND m.meta_value = %s
                            ORDER BY l.created_at DESC 
                            LIMIT 10
                        ", $u_cang_id));
                    }

                    if ($logs) :
                        foreach ($logs as $log) :
                            $user_info = get_userdata($log->user_id);
                    ?>
                        <tr>
                            <td><?php echo date('H:i d/m/Y', strtotime($log->created_at)); ?></td>
                            <td><strong><?php echo $user_info ? $user_info->display_name : 'N/A'; ?></strong></td>
                            <td style="font-size:12px;"><?php echo esc_html($log->description); ?></td>
                            <td><code><?php echo esc_html($log->ip_address); ?></code></td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="4">Chưa có nhật ký tác động nào.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
jQuery(document).ready(function($) {
    // 1. KÍCH HOẠT BỘ LỊCH DATEPICKER
    if ($.fn.datepicker) {
        $('.datepicker-vn').datepicker({
            dateFormat: 'dd/mm/yy',
            changeMonth: true,
            changeYear: true,
            dayNamesMin: ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'],
            monthNamesShort: ['Tháng 1', 'Tháng 2', 'Tháng 3', 'Tháng 4', 'Tháng 5', 'Tháng 6', 'Tháng 7', 'Tháng 8', 'Tháng 9', 'Tháng 10', 'Tháng 11', 'Tháng 12'],
            monthNames: ['Tháng 1', 'Tháng 2', 'Tháng 3', 'Tháng 4', 'Tháng 5', 'Tháng 6', 'Tháng 7', 'Tháng 8', 'Tháng 9', 'Tháng 10', 'Tháng 11', 'Tháng 12'],
            firstDay: 1,
            showAnim: "fadeIn"
        });
    }
});

// 2. HÀM HỖ TRỢ CHUYỂN ĐỔI NGÀY ĐỂ XUẤT FILE VÀ SO SÁNH
function getFormattedDates() {
    const rawDf = jQuery('input[name="df"]').val();
    const rawDt = jQuery('input[name="dt"]').val();
    const rawDf2 = jQuery('input[name="df2"]').val();
    const rawDt2 = jQuery('input[name="dt2"]').val();
    
    // Chuyển dd/mm/yyyy thành yyyy-mm-dd
    const toYMD = (str) => {
        if (!str || !str.includes('/')) return str;
        const p = str.split('/');
        return `${p[2]}-${p[1]}-${p[0]}`;
    };
    
    return { 
        df: toYMD(rawDf), 
        dt: toYMD(rawDt),
        df2: toYMD(rawDf2) || '',
        dt2: toYMD(rawDt2) || ''
    };
}

function handleImportAction(mode) {
    const formData = new FormData();
    formData.append('action', 'qlslts_handle_doi_soat_import');
    formData.append('security', '<?php echo wp_create_nonce("qlslts_doi_soat_nonce"); ?>');

    const bpXuat = jQuery('#bp_file_xuat')[0].files[0];
    const bpNhap = jQuery('#bp_file_nhap')[0].files[0];
    const bqlCap = jQuery('#bql_file_cap')[0].files[0];
    const bqlRoi = jQuery('#bql_file_roi')[0].files[0];

    if (bpXuat) formData.append('bp_file_xuat', bpXuat);
    if (bpNhap) formData.append('bp_file_nhap', bpNhap);
    if (bqlCap) formData.append('bql_file_cap', bqlCap);
    if (bqlRoi) formData.append('bql_file_roi', bqlRoi);

    if (!bpXuat && !bpNhap && !bqlCap && !bqlRoi) {
        alert('Vui lòng chọn ít nhất một tệp để cập nhật.');
        return;
    }

    const statusMsg = jQuery('#import-status-msg');
    statusMsg.show().removeClass('updated error').text('⏳ Đang xử lý dữ liệu, vui lòng đợi...');

    jQuery.ajax({
        url: ajaxurl, type: 'POST', data: formData, processData: false, contentType: false,
        success: function(res) {
            if (res.success) {
                statusMsg.addClass('updated').html('✅ ' + res.data);
                setTimeout(() => { window.location.reload(); }, 2000);
            } else { statusMsg.addClass('error').text('❌ Lỗi: ' + res.data); }
        }
    });
}

function clearAllData() {
    if (!confirm('Xóa toàn bộ dữ liệu?')) return;
    jQuery.post(ajaxurl, {
        action: 'qlslts_clear_all_data',
        security: '<?php echo wp_create_nonce("qlslts_doi_soat_nonce"); ?>'
    }, function(res) {
        if (res.success) { alert(res.data); window.location.reload(); }
    });
}

// HÀM HỖ TRỢ LẤY ID CẢNG (BẪY LỖI CHO LÃNH ĐẠO)
function getTargetCangId() {
    // Nếu dropdown chọn Cảng tồn tại trên màn hình (Dành cho Lãnh đạo / Admin)
    if (jQuery('select[name="select_cang"]').length > 0) {
        return jQuery('select[name="select_cang"]').val(); // Có thể là "" (Toàn tỉnh) hoặc ID Cảng
    }
    // Nếu không có dropdown (Dành cho nhân viên trạm) -> Ép lấy cảng được gán
    return "<?php echo $u_cang; ?>";
}

// 3. CÁC HÀM XUẤT BÁO CÁO (ĐÃ FIX LẤY NGÀY ĐỘNG VÀ QUYỀN LÃNH ĐẠO)
function exportIssue(type) {
    const dates = getFormattedDates();
    const cang = getTargetCangId();
    let params = "";
    jQuery('input[name="len_group_bp[]"]:checked').each(function() { params += `&len_group_bp[]=${this.value}`; });
    jQuery('input[name="len_group_cc[]"]:checked').each(function() { params += `&len_group_cc[]=${this.value}`; });
    window.location.href = `<?php echo admin_url('admin-ajax.php'); ?>?action=qlslts_export_reconciliation&type=${type}&df=${dates.df}&dt=${dates.dt}${params}&select_cang=${cang}`;
}

function exportFullReport() {
    const dates = getFormattedDates();
    const cang = getTargetCangId();
    let params = "";
    jQuery('input[name="len_group_bp[]"]:checked').each(function() { params += `&len_group_bp[]=${this.value}`; });
    jQuery('input[name="len_group_cc[]"]:checked').each(function() { params += `&len_group_cc[]=${this.value}`; });
    jQuery('input[name="filter_type[]"]:checked').each(function() { params += `&filter_type[]=${this.value}`; });
    window.location.href = `<?php echo admin_url('admin-ajax.php'); ?>?action=qlslts_export_reconciliation_multicolumn&df=${dates.df}&dt=${dates.dt}${params}&select_cang=${cang}`;
}

function exportMasterReport() {
    const dates = getFormattedDates();
    const cang = getTargetCangId();
    let params = "";
    jQuery('input[name="len_group_bp[]"]:checked').each(function() { params += `&len_group_bp[]=${this.value}`; });
    jQuery('input[name="len_group_cc[]"]:checked').each(function() { params += `&len_group_cc[]=${this.value}`; });
    jQuery('input[name="filter_type[]"]:checked').each(function() { params += `&filter_type[]=${this.value}`; });
    if ((dates.df2 !== '' && dates.dt2 === '') || (dates.df2 === '' && dates.dt2 !== '')) { alert("Vui lòng nhập đủ Kỳ 2!"); return; }
    window.location.href = `<?php echo admin_url('admin-ajax.php'); ?>?action=qlslts_export_master_report&df=${dates.df}&dt=${dates.dt}&df2=${dates.df2}&dt2=${dates.dt2}&select_cang=${cang}${params}`;
}

function exportByGroup(type, lenGroup, mode) {
    const dates = getFormattedDates();
    const cang = getTargetCangId();
    
    let lenParams = "";
    // Nếu có truyền lenGroup cụ thể (từ nút bấm) thì dùng, nếu không thì quét checkbox
    if (lenGroup) {
        lenParams = `&len_group[]=${lenGroup}`;
    } else {
        jQuery('input[name="len_group[]"]:checked').each(function() {
            lenParams += `&len_group[]=${this.value}`;
        });
    }
    
    window.location.href = `<?php echo admin_url('admin-ajax.php'); ?>?action=qlslts_export_reconciliation&type=${type}&df=${dates.df}&dt=${dates.dt}${lenParams}&export_mode=${mode}&select_cang=${cang}`;
}

// 4. HÀM XÓA DỮ LIỆU (ĐÃ FIX LỖI PORTMAP)
function handleDeleteRange() {
    const df = jQuery('#del_df').val();
    const dt = jQuery('#del_dt').val();
    const targetUnit = jQuery('#del_target_unit').val();
    const isAdmin = <?php echo current_user_can('manage_options') ? 'true' : 'false'; ?>;
    const uCangId = "<?php echo $u_cang; ?>";
    const selectedCang = jQuery('select[name="select_cang"]').val();

    if (!df || !dt) { alert('Vui lòng chọn khoảng thời gian cần xóa.'); return; }

    const portMap = <?php echo json_encode($logic->get_all_ports()); ?>;
    let activeCangId = isAdmin ? (selectedCang || "") : uCangId;

    if (!isAdmin && !activeCangId) {
        alert('Lỗi: Bạn không có quyền thực hiện lệnh xóa trên phạm vi toàn tỉnh.');
        return;
    }

    const portName = portMap[activeCangId];
    const scopeText = portName ? `cho CẢNG ${portName.toUpperCase()}` : `cho TOÀN TỈNH`;
    
    const unitMap = {
        'all': 'TOÀN BỘ DỮ LIỆU (CẢ CC & BP)',
        'bp': 'TẤT CẢ DỮ LIỆU BIÊN PHÒNG',
        'cc': 'TẤT CẢ DỮ LIỆU CẢNG CÁ',
        'bp_nhap': 'CHỈ LƯỢT NHẬP LẠCH (BP)',
        'bp_xuat': 'CHỈ LƯỢT XUẤT LẠCH (BP)',
        'cc_cap': 'CHỈ LƯỢT CẬP CẢNG (CC)',
        'cc_roi': 'CHỈ LƯỢT RỜI CẢNG (CC)'
    };
    let unitName = unitMap[targetUnit] || "DỮ LIỆU ĐÃ CHỌN";

    const msg = `⚠️ CẢNH BÁO NGUY HIỂM!\n\n● Đối tượng: ${unitName}\n● Phạm vi: ${scopeText}\n● Thời gian: Từ ${df} đến ${dt}\n\nXác nhận thực hiện?`;

    if (!confirm(msg)) return;
    if (!confirm('LẦN CUỐI: Dữ liệu đã xóa KHÔNG THỂ KHÔI PHỤC. Bạn chắc chắn?')) return;

    jQuery.post(ajaxurl, {
        action: 'qlslts_delete_range_data',
        security: '<?php echo wp_create_nonce("qlslts_doi_soat_nonce"); ?>',
        del_df: df, del_dt: dt, target_cang: activeCangId, target_unit: targetUnit
    }, function(res) {
        if (res.success) { alert('Thành công: ' + res.data); window.location.reload(); }
        else { alert('Lỗi: ' + res.data); }
    });
}

// Hàm mở Modal
function openAuditLogModal() {
    jQuery('#audit-log-modal').fadeIn(200);
}

// Hàm đóng Modal
function closeAuditLogModal() {
    jQuery('#audit-log-modal').fadeOut(200);
}

// Hàm In Nhật ký (Hỗ trợ in giấy và xuất PDF qua trình duyệt)
function printAuditLog() {
    const printContents = document.getElementById('audit-log-content').innerHTML;
    const originalContents = document.body.innerHTML;

    // Tạo nội dung trang in chuyên nghiệp
    document.body.innerHTML = `
        <div style="padding:30px; font-family:Arial, sans-serif;">
            <h2 style="text-align:center;">NHẬT KÝ TÁC ĐỘNG DỮ LIỆU</h2>
            <p style="text-align:center;">Hệ thống: QLSLTS - Module Đối soát CCBP</p>
            <p style="text-align:right; font-size:12px;">Ngày in: ${new Date().toLocaleString('vi-VN')}</p>
            <hr>
            ${printContents}
            <style>
                table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                th, td { border: 1px solid #ccc; padding: 10px; text-align: left; font-size: 12px; }
                th { background-color: #f2f2f2; }
            </style>
        </div>
    `;

    window.print();
    // Khôi phục lại giao diện sau khi in xong
    document.body.innerHTML = originalContents;
    window.location.reload(); // Reload để gắn lại các sự kiện Javascript
}

// Đóng modal khi bấm ra ngoài vùng trắng
jQuery(window).on('click', function(event) {
    if (event.target == document.getElementById('audit-log-modal')) {
        closeAuditLogModal();
    }
});
</script>