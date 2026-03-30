<?php
/**
 * Template: templates/form-bien-ban-cap-cang.php
 * Giao diện: Form nhập Biên bản Kiểm tra Tàu cá Cập cảng (Mẫu 03)
 */

// ==========================================================================
// 1. LOGIC LƯU DỮ LIỆU & SERVER-SIDE VALIDATION
// ==========================================================================
$validation_error   = array();
$post_was_submitted = false;

// HÀM HỖ TRỢ: Chuyển đổi số chuẩn Việt Nam sang chuẩn hệ thống (PHP) - Bọc thép
if ( ! function_exists('qlslts_parse_vn_number_php') ) {
    function qlslts_parse_vn_number_php($val) {
        if ($val === '' || $val === null) return '';
        $s = trim((string)$val);
        
        // Loại bỏ mọi ký tự không phải số, phẩy, chấm, trừ
        $s = preg_replace('/[^0-9,.\-]/', '', $s);
        if ($s === '') return '';

        $hasDot   = strpos($s, '.') !== false;
        $hasComma = strpos($s, ',') !== false;

        if ($hasDot && $hasComma) {
            // Có cả hai: xem cái nào đứng sau cùng thì cái đó là thập phân
            $lastDot = strrpos($s, '.');
            $lastComma = strrpos($s, ',');
            if ($lastComma > $lastDot) {
                // Phẩy là thập phân: 1.234,56 -> 1234.56
                $s = str_replace('.', '', $s);
                $s = str_replace(',', '.', $s);
            } else {
                // Chấm là thập phân: 1,234.56 -> 1234.56
                $s = str_replace(',', '', $s);
            }
        } elseif ($hasComma && !$hasDot) {
            // Chỉ có phẩy. Nếu sau phẩy có đúng 3 chữ số -> là dấu nghìn (VD: 2,000)
            $parts = explode(',', $s);
            $lastPart = end($parts);
            if (count($parts) > 1 && strlen($lastPart) === 3) {
                $s = str_replace(',', '', $s);
            } else {
                $s = str_replace(',', '.', $s); // Là thập phân (VD: 1,5)
            }
        } elseif ($hasDot && !$hasComma) {
            // Chỉ có chấm. Nếu sau chấm có đúng 3 chữ số -> là dấu nghìn (VD: 2.000)
            $parts = explode('.', $s);
            $lastPart = end($parts);
            if (count($parts) > 1 && strlen($lastPart) === 3) {
                $s = str_replace('.', '', $s);
            }
            // Nếu không phải 3 chữ số, cứ để nguyên chấm làm thập phân (VD: 1.5)
        }
        
        return is_numeric($s) ? floatval($s) : '';
    }
}

if ( isset($_POST['submit_bien_ban_iuu']) && wp_verify_nonce($_POST['_wpnonce'], 'submit_bien_ban_iuu') ) {

    $post_was_submitted = true;

    // A. KIỂM TRA DỮ LIỆU BẮT BUỘC
    $so_dang_ky      = sanitize_text_field($_POST['so_dang_ky']);
    $nghe_khai_thac  = sanitize_text_field($_POST['nghe_khai_thac']);
    $chu_tau         = sanitize_text_field($_POST['chu_tau']);
    $dia_chi_chu_tau = sanitize_text_field($_POST['dia_chi_chu_tau']);

    if ( empty($so_dang_ky) )      { $validation_error['so_dang_ky']      = 'Số đăng ký tàu không được để trống.'; }
    if ( empty($nghe_khai_thac) )  { $validation_error['nghe_khai_thac']  = 'Loại nghề khai thác không được để trống.'; }
    if ( empty($chu_tau) )         { $validation_error['chu_tau']         = 'Tên Chủ tàu không được để trống.'; }
    if ( empty($dia_chi_chu_tau) ) { $validation_error['dia_chi_chu_tau'] = 'Địa chỉ Chủ tàu không được để trống.'; }

    // B. KIỂM TRA BẢNG SẢN LƯỢNG
    $has_valid_iuu_data = false;
    if ( isset($_POST['iuu_loai']) && is_array($_POST['iuu_loai']) ) {
        $iuu_loai = $_POST['iuu_loai'];
        for ( $i = 1; $i <= 8; $i++ ) {
            $ten = isset($iuu_loai['ten'][$i]) ? $iuu_loai['ten'][$i] : '';
            $bc  = isset($iuu_loai['sl_bc'][$i]) ? $iuu_loai['sl_bc'][$i] : '';
            $tt  = isset($iuu_loai['sl_tt'][$i]) ? $iuu_loai['sl_tt'][$i] : '';
            
            if ( ! empty($ten) || ! empty($bc) || ! empty($tt) ) {
                $has_valid_iuu_data = true;
                
                $bc_parsed = qlslts_parse_vn_number_php($bc);
                $tt_parsed = qlslts_parse_vn_number_php($tt);

                if ( empty($ten) || is_numeric(trim($ten)) ) {
                    $validation_error['iuu_loai_ten_'.$i] = 'Tên loài thủy sản bắt buộc phải là chữ.';
                }
                if ( $bc_parsed === '' ) {
                    $validation_error['iuu_loai_bc_'.$i] = 'Sản lượng báo cáo phải là số và không được để trống.';
                }
                if ( $tt_parsed === '' ) {
                    $validation_error['iuu_loai_tt_'.$i] = 'Sản lượng thực tế phải là số và không được để trống.';
                }
            }
        }
    }

    // C. KIỂM TRA CHIỀU DÀI TÀU → NHẬT KÝ BẮT BUỘC
    $chieu_dai_tau = 0;
    if ( class_exists('QLSLTS_Vessels') ) {
        $vessel_data = QLSLTS_Vessels::get_vessel_by_reg_number($so_dang_ky);
        if ( $vessel_data && isset($vessel_data->chieu_dai) ) {
            $chieu_dai_tau = floatval($vessel_data->chieu_dai);
        }
    }
    $hs_nhat_ky_khai_thac = isset($_POST['hs_nhat_ky_khai_thac']) && $_POST['hs_nhat_ky_khai_thac'] == '1';
    if ( $chieu_dai_tau >= 12 && ! $hs_nhat_ky_khai_thac ) {
        $validation_error['hs_nhat_ky_khai_thac'] = 'Tàu dài ' . $chieu_dai_tau . 'm (>= 12m) bắt buộc phải có Nhật ký khai thác thủy sản.';
    }
    if ( ! isset($_POST['hs_bao_cao_khai_thac']) && ! isset($_POST['hs_nhat_ky_khai_thac']) ) {
        $validation_error['hs_general_check'] = 'Bắt buộc phải tích chọn "Báo cáo khai thác" hoặc "Nhật ký khai thác".';
    }

    // D. LƯU DỮ LIỆU NẾU KHÔNG CÓ LỖI
    if ( empty($validation_error) ) {
        $post_data = array(
            'post_title'  => 'Biên bản Cập cảng - ' . $so_dang_ky . ' - ' . date('d/m/Y H:i'),
            'post_type'   => 'bien_ban_iuu',
            'post_status' => 'publish',
        );
        if ( isset($_GET['bien_ban_id']) && $_GET['bien_ban_id'] ) {
            $post_id             = intval($_GET['bien_ban_id']);
            $post_data['ID']     = $post_id;
            wp_update_post($post_data);
        } else {
            $post_id = wp_insert_post($post_data);
        }

        if ( $post_id ) {
            update_post_meta($post_id, 'so_bien_ban',           sanitize_text_field($_POST['so_bien_ban']));
            update_post_meta($post_id, 'ten_cang_ca',           sanitize_text_field($_POST['ten_cang_ca']));
            if ( isset($_POST['dia_chi_cang_ca']) ) {
                update_post_meta($post_id, 'dia_chi_cang_ca',   sanitize_text_field($_POST['dia_chi_cang_ca']));
            }
            update_post_meta($post_id, 'thoi_gian_gio',         sanitize_text_field($_POST['thoi_gian_gio']));
            update_post_meta($post_id, 'thoi_gian_phut',        sanitize_text_field($_POST['thoi_gian_phut']));
            update_post_meta($post_id, 'thoi_gian_ngay',        sanitize_text_field($_POST['thoi_gian_ngay']));
            update_post_meta($post_id, 'don_vi_kiem_tra',       sanitize_text_field($_POST['don_vi_kiem_tra']));
            update_post_meta($post_id, 'nguoi_kiem_tra_1',      sanitize_text_field($_POST['nguoi_kiem_tra_1']));
            update_post_meta($post_id, 'chuc_vu_don_vi_1',      sanitize_text_field($_POST['chuc_vu_don_vi_1']));
            update_post_meta($post_id, 'nguoi_kiem_tra_2',      sanitize_text_field($_POST['nguoi_kiem_tra_2']));
            update_post_meta($post_id, 'chuc_vu_don_vi_2',      sanitize_text_field($_POST['chuc_vu_don_vi_2']));
            update_post_meta($post_id, 'ten_tau',               sanitize_text_field($_POST['ten_tau']));
            update_post_meta($post_id, 'so_dang_ky',            $so_dang_ky);
            update_post_meta($post_id, 'nghe_khai_thac',        $nghe_khai_thac);
            update_post_meta($post_id, 'chu_tau',               $chu_tau);
            update_post_meta($post_id, 'dia_chi_chu_tau',       $dia_chi_chu_tau);
            update_post_meta($post_id, 'thuyen_truong',         sanitize_text_field($_POST['thuyen_truong']));
            update_post_meta($post_id, 'dia_chi_thuyen_truong', sanitize_text_field($_POST['dia_chi_thuyen_truong']));
            update_post_meta($post_id, 'hs_bao_cao_khai_thac',  isset($_POST['hs_bao_cao_khai_thac']) ? '1' : '');
            update_post_meta($post_id, 'hs_nhat_ky_khai_thac',  $hs_nhat_ky_khai_thac ? '1' : '');

            if ( isset($_POST['iuu_loai']) && is_array($_POST['iuu_loai']) ) {
                $raw_data            = $_POST['iuu_loai'];
                $iuu_san_luong_chuan = array();
                $tong_kb = 0;
                $tong_gs = 0;
                if ( isset($raw_data['ten']) && is_array($raw_data['ten']) ) {
                    foreach ( $raw_data['ten'] as $i => $ten ) {
                        $ten_loai = sanitize_text_field($ten);
                        
                        $sl_bc_raw = isset($raw_data['sl_bc'][$i]) ? $raw_data['sl_bc'][$i] : '';
                        $sl_tt_raw = isset($raw_data['sl_tt'][$i]) ? $raw_data['sl_tt'][$i] : '';
                        
                        $sl_bc = floatval(qlslts_parse_vn_number_php($sl_bc_raw));
                        $sl_tt = floatval(qlslts_parse_vn_number_php($sl_tt_raw));
                        
                        if ( ! empty($ten_loai) || $sl_bc > 0 || $sl_tt > 0 ) {
                            $iuu_san_luong_chuan[] = array('ten' => $ten_loai, 'sl_bc' => $sl_bc, 'sl_tt' => $sl_tt);
                            $tong_kb += $sl_bc;
                            $tong_gs += $sl_tt;
                        }
                    }
                }
                update_post_meta($post_id, 'iuu_san_luong',      $iuu_san_luong_chuan);
                update_post_meta($post_id, 'tong_sl_khai_bao',   $tong_kb);
                update_post_meta($post_id, 'tong_sl_giam_sat',   $tong_gs);
                update_post_meta($post_id, 'tong_giam_sat',      $tong_gs);
            }

            update_post_meta($post_id, 'ket_luan_nhat_ky',      sanitize_text_field($_POST['ket_luan_nhat_ky']));
            update_post_meta($post_id, 'ket_luan_hoso_tau',     sanitize_text_field($_POST['ket_luan_hoso_tau']));
            update_post_meta($post_id, 'ket_luan_ty_le_text',   sanitize_text_field($_POST['ket_luan_ty_le_text']));
            update_post_meta($post_id, 'ket_luan_ty_le',        sanitize_text_field($_POST['ket_luan_ty_le']));
            update_post_meta($post_id, 'ten_chu_tau_ky',        sanitize_text_field($_POST['ten_chu_tau_ky']));
            update_post_meta($post_id, 'dai_dien_don_vi_ky',    sanitize_text_field($_POST['dai_dien_don_vi_ky']));

            $redirect = add_query_arg(array('iuu_saved' => '1', 'bien_ban_id' => $post_id), $_SERVER['REQUEST_URI']);
            wp_safe_redirect($redirect);
            exit;
        }
    }
}

// ==========================================================================
// 2. PHẦN HIỂN THỊ — CHUẨN BỊ DỮ LIỆU (GIỮ NGUYÊN)
// ==========================================================================
if ( ! defined('ABSPATH') ) exit;

$is_logged_in = is_user_logged_in();
$current_user = wp_get_current_user();
$current_id   = $current_user ? (int) $current_user->ID : 0;
$user_name    = $current_user->display_name;

$post_id = isset($_GET['bien_ban_id']) ? intval($_GET['bien_ban_id']) : 0;

if ( ! function_exists('qlslts_val') ) {
    function qlslts_val( $pid, $key, $default = '' ) {
        if ( ! $pid ) return $default;
        $v = get_post_meta($pid, $key, true);
        return $v ? $v : $default;
    }
}

// GIỮ LẠI DỮ LIỆU KHI CÓ LỖI VALIDATION / LẤY TỪ DB KHI SỬA
if ( $post_was_submitted && ! empty($validation_error) ) {
    $v_so_bb   = sanitize_text_field($_POST['so_bien_ban']);
    $v_cang    = sanitize_text_field($_POST['ten_cang_ca']);
    $v_gio     = sanitize_text_field($_POST['thoi_gian_gio']);
    $v_phut    = sanitize_text_field($_POST['thoi_gian_phut']);
    $v_ngay    = sanitize_text_field($_POST['thoi_gian_ngay']);
    $v_dv      = sanitize_text_field($_POST['don_vi_kiem_tra']);
    $v_nguoi_1 = sanitize_text_field($_POST['nguoi_kiem_tra_1']);
    $v_cv_1    = sanitize_text_field($_POST['chuc_vu_don_vi_1']);
    $v_nguoi_2 = sanitize_text_field($_POST['nguoi_kiem_tra_2']);
    $v_cv_2    = sanitize_text_field($_POST['chuc_vu_don_vi_2']);
    $v_ten_tau = sanitize_text_field($_POST['ten_tau']);
    $v_sdk     = sanitize_text_field($_POST['so_dang_ky']);
    $v_nghe    = sanitize_text_field($_POST['nghe_khai_thac']);
    $v_chu     = sanitize_text_field($_POST['chu_tau']);
    $v_dc_chu  = sanitize_text_field($_POST['dia_chi_chu_tau']);
    $v_tt      = sanitize_text_field($_POST['thuyen_truong']);
    $v_dc_tt   = sanitize_text_field($_POST['dia_chi_thuyen_truong']);
    $v_iuu_loai = $_POST['iuu_loai'];
} else {
    $v_so_bb   = qlslts_val($post_id, 'so_bien_ban');
    $v_cang    = qlslts_val($post_id, 'ten_cang_ca');
    $v_gio     = qlslts_val($post_id, 'thoi_gian_gio');
    $v_phut    = qlslts_val($post_id, 'thoi_gian_phut');
    $v_ngay    = qlslts_val($post_id, 'thoi_gian_ngay');
    $v_dv      = qlslts_val($post_id, 'don_vi_kiem_tra', 'Văn phòng đại diện Thanh tra, kiểm soát nghề cá');
    $v_nguoi_1 = qlslts_val($post_id, 'nguoi_kiem_tra_1', $user_name);
    $v_cv_1    = qlslts_val($post_id, 'chuc_vu_don_vi_1');
    $v_nguoi_2 = qlslts_val($post_id, 'nguoi_kiem_tra_2');
    $v_cv_2    = qlslts_val($post_id, 'chuc_vu_don_vi_2');
    $v_ten_tau = qlslts_val($post_id, 'ten_tau');
    $v_sdk     = qlslts_val($post_id, 'so_dang_ky');
    $v_nghe    = qlslts_val($post_id, 'nghe_khai_thac');
    $v_chu     = qlslts_val($post_id, 'chu_tau');
    $v_dc_chu  = qlslts_val($post_id, 'dia_chi_chu_tau');
    $v_tt      = qlslts_val($post_id, 'thuyen_truong');
    $v_dc_tt   = qlslts_val($post_id, 'dia_chi_thuyen_truong');
    $v_iuu_loai = get_post_meta($post_id, 'iuu_loai', true);
}

// ROLE LABEL (GIỮ NGUYÊN)
if ( ! function_exists('qlslts_get_role_label_iuu') ) {
    function qlslts_get_role_label_iuu( $uid ) {
        return 'Thành viên';
    }
}
$user_role_label = qlslts_get_role_label_iuu($current_id);
if ( $v_cv_1 ) $user_role_label = $v_cv_1;

// DANH SÁCH THÀNH VIÊN (GIỮ NGUYÊN)
$member_opts = '<option value="">-- Chọn thành viên tổ IUU --</option>';
if ( ! empty($nguoi_kiem_tra_2_options) ) {
    foreach ( $nguoi_kiem_tra_2_options as $opt ) {
        $selected     = ($v_nguoi_2 == $opt['display_name']) ? 'selected' : '';
        $member_opts .= '<option value="' . esc_attr($opt['display_name']) . '" data-chucvu="' . esc_attr($opt['chucvu']) . '" ' . $selected . '>'
                      . esc_html($opt['display_name']) . '</option>';
    }
}

// THÔNG TIN CẢNG TỰ ĐỘNG (GIỮ NGUYÊN)
$user_assigned_id  = get_user_meta($current_id, 'cang_ca_id', true);
$auto_port_name    = '';
$auto_port_address = '';
$fixed_prefix      = 'Văn phòng đại diện Thanh tra, kiểm soát nghề cá';
$auto_agency_name  = $fixed_prefix;

if ( $user_assigned_id ) {
    $port_term = get_term($user_assigned_id, 'cang_ca');
    if ( $port_term && ! is_wp_error($port_term) ) {
        $auto_port_name   = 'Cảng cá ' . $port_term->name;
        $addr             = get_term_meta($user_assigned_id, 'qlslts_dia_chi_1', true);
        if ( $addr ) $auto_port_address = $addr;
        $auto_agency_name = $fixed_prefix . ' ' . $auto_port_name;
    }
}

if ( empty($v_cang) ) { $v_cang = $auto_port_name; }
if ( empty($v_dv) || $v_dv == $fixed_prefix ) { $v_dv = $auto_agency_name; }
$v_dia_chi_cang = qlslts_val($post_id, 'dia_chi_cang_ca', $auto_port_address);

$just_saved = ( isset($_GET['iuu_saved']) && $_GET['iuu_saved'] == '1' );
$saved_link = ( isset($_GET['bien_ban_id']) ) ? get_permalink($_GET['bien_ban_id']) : '';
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

/* Số mẫu */
.qf-mau-so { text-align:right; font-style:italic; font-size:11pt; color:var(--text-light); margin-bottom:6px; }

/* =====================================================================
   HEADER 2 CỘT
   ===================================================================== */
.qf-header { display:flex; justify-content:space-between; align-items:flex-start; gap:16px; margin-bottom:10px; }
.qf-header-left, .qf-header-right { text-align:center; flex:1; }
.qf-org-name { font-size:11.5pt; line-height:1.4; text-transform:uppercase; letter-spacing:0.2px; }
.qf-unit-name { font-size:12.5pt; font-weight:bold; text-transform:uppercase; color:var(--navy); display:inline-block; border-bottom:2px solid var(--navy); padding-bottom:1px; margin-top:3px; }
.qf-quoc-hieu { font-size:11.5pt; font-weight:bold; line-height:1.4; }
.qf-tieu-ngu  { font-size:12.5pt; font-weight:bold; display:inline-block; border-bottom:2px solid var(--text); padding-bottom:1px; margin-top:3px; }

/* =====================================================================
   TIÊU ĐỀ
   ===================================================================== */
.qf-title-wrap { text-align:center; margin:22px 0 0; padding-bottom:16px; border-bottom:1.5px solid var(--navy-border); }
.qf-title { font-size:16pt; font-weight:bold; text-transform:uppercase; color:var(--navy); letter-spacing:0.8px; line-height:1.3; margin-bottom:10px; }
.qf-so-bb { display:inline-flex; align-items:center; gap:6px; font-size:13pt; justify-content:center; }
.qf-so-bb input { width:140px; text-align:center; font-weight:bold; }

/* =====================================================================
   BANNER LỖI VALIDATION
   ===================================================================== */
.qf-error-banner {
    background: #fff3f3;
    border: 1px solid var(--accent);
    border-left: 5px solid var(--accent);
    padding: 10px 16px;
    margin-bottom: 20px;
    color: var(--accent);
    font-family: var(--font-ui);
    font-size: 12pt;
    font-weight: bold;
    border-radius: var(--radius);
}

/* =====================================================================
   SECTION
   ===================================================================== */
.qf-section { margin-top:20px; }
.qf-section-title {
    font-size:12.5pt; font-weight:bold; color:var(--navy);
    padding:6px 14px; background:var(--navy-pale);
    border-left:4px solid var(--navy); margin:0 0 14px; line-height:1.4;
}

/* =====================================================================
   ROWS
   ===================================================================== */
.qf-row { display:flex; align-items:baseline; flex-wrap:wrap; gap:4px 10px; margin-bottom:11px; }
.qf-row--time { flex-wrap:nowrap; align-items:center; }
.qf-label { white-space:nowrap; font-size:13pt; flex-shrink:0; }
.qf-label--req::after { content:' *'; color:var(--accent); font-weight:bold; }

/* =====================================================================
   INPUT / SELECT
   ===================================================================== */
.qf-inp {
    border:none; border-bottom:1.5px dotted var(--border-dot);
    background:transparent; font-family:var(--font-main);
    font-size:13pt; font-weight:bold; color:var(--navy);
    padding:2px 4px; outline:none; width:100%;
    transition:border-color .2s,background .2s; border-radius:0;
}
.qf-inp:focus { border-bottom:2px solid var(--navy); background:#f0f5fb; }
.qf-inp::placeholder { color:#bbb; font-style:italic; font-weight:normal; font-size:11pt; }
.qf-inp--sm     { width:50px; }
.qf-inp--center { text-align:center; }
.qf-inp--full   { flex:1; }
.qf-inp[readonly] { border-bottom-style:dashed; color:var(--text-light); font-weight:normal; cursor:default; }
.qf-inp--error  { border-bottom:2px solid var(--accent) !important; background:#fff5f5 !important; }

.qf-sel {
    border:none; border-bottom:1.5px dotted var(--border-dot);
    background:transparent; font-family:var(--font-main);
    font-size:13pt; font-weight:bold; color:var(--navy);
    padding:2px 20px 2px 4px; outline:none; cursor:pointer;
    appearance:none; -webkit-appearance:none;
    background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%231a3a5c' stroke-width='1.5' fill='none'/%3E%3C/svg%3E");
    background-repeat:no-repeat; background-position:right 2px center;
    border-radius:0; width:100%;
}
.qf-sel:focus {
    border-bottom:2px solid var(--navy); background-color:#f0f5fb;
    background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%231a3a5c' stroke-width='1.5' fill='none'/%3E%3C/svg%3E");
    background-repeat:no-repeat; background-position:right 2px center;
}
.qf-sel--conclusion { font-size:13pt; font-weight:bold; color:var(--navy); }

/* Nhóm input + nút */
.qf-input-group { display:flex; align-items:center; gap:8px; flex:1; }
.qf-input-group .qf-inp { flex:1; }
.qf-btn-lookup {
    flex-shrink:0; background:var(--navy); color:#fff; border:none; border-radius:var(--radius);
    padding:4px 12px; font-size:11pt; font-family:var(--font-ui); cursor:pointer;
    height:28px; display:inline-flex; align-items:center; gap:4px; transition:background .2s; white-space:nowrap;
}
.qf-btn-lookup:hover { background:var(--navy-light); }
.qf-btn-gssl {
    flex-shrink:0; background:#27ae60; color:#fff; border:none; border-radius:var(--radius);
    padding:4px 12px; font-size:11pt; font-family:var(--font-ui); cursor:pointer;
    height:28px; display:inline-flex; align-items:center; gap:4px; transition:background .2s; white-space:nowrap;
}
.qf-btn-gssl:hover { background:#1e8449; }

/* SVG icon trong nút tra cứu */
.qf-btn-lookup svg { width:16px; height:16px; fill:#fff; }

/* Thông tin tàu sau tra cứu */
.qf-vessel-info {
    display:none; background:#f0faf5; border:1px solid #b7eb8f; border-radius:var(--radius);
    padding:8px 14px; font-size:11pt; font-family:var(--font-ui);
    color:#135200; margin-top:6px; gap:14px; flex-wrap:wrap;
}
.qf-vessel-info.show { display:flex; }
.qf-vessel-info span { font-weight:600; }

/* =====================================================================
   BẢNG THÔNG TIN TÀU (không border)
   ===================================================================== */
.qf-info-table { width:100%; border-collapse:collapse; margin-bottom:4px; font-size:13pt; }
.qf-info-table td { border:none; padding:4px 8px 7px 0; vertical-align:baseline; }
.qf-info-table .qf-label { white-space:nowrap; }

/* =====================================================================
   BẢNG HỒ SƠ (checkbox)
   ===================================================================== */
.qf-table { width:100%; border-collapse:collapse; margin-bottom:14px; font-size:12.5pt; }
.qf-table th {
    background:var(--navy); color:#fff; font-weight:bold; text-align:center;
    padding:8px 10px; border:1px solid #2a5280; font-size:11.5pt;
}
.qf-table td { border:1px solid #ccc; padding:7px 10px; vertical-align:middle; background:#fff; }
.qf-table td.center { text-align:center; }
.qf-table .hs-err { background:#fff5f5 !important; }

/* =====================================================================
   BẢNG SẢN LƯỢNG IUU
   ===================================================================== */
.qf-iuu-wrap { overflow-x:auto; margin-bottom:12px; }
.qf-iuu-table { width:100%; border-collapse:collapse; min-width:500px; font-size:12.5pt; }
.qf-iuu-table th {
    background:var(--navy); color:#fff; font-weight:bold; text-align:center;
    padding:9px 10px; border:1px solid #2a5280; font-size:11.5pt;
}
.qf-iuu-table td { border:1px solid #ccc; padding:6px 8px; vertical-align:middle; background:#fff; }
.qf-iuu-table tbody tr:nth-child(even) td { background:#f9fbfc; }
.qf-iuu-table tbody tr:hover td { background:#eef3f8; }
.qf-iuu-table .qf-inp { width:100%; font-size:12pt; }
.qf-iuu-table tfoot td { background:var(--navy-pale); font-weight:bold; border:1px solid var(--navy-border); font-size:12.5pt; }
.qf-iuu-table .col-stt { width:40px; text-align:center; color:#999; }

/* Ô sản lượng bị lỗi */
.cell-error { position:relative; background:#fff5f5 !important; }
.cell-error::after {
    content:attr(data-error); position:absolute; bottom:100%; left:0; z-index:10;
    background:#d63638; color:#fff; font-size:10pt; font-family:var(--font-ui);
    padding:3px 8px; border-radius:3px; white-space:nowrap; pointer-events:none;
    display:none;
}
.cell-error:hover::after { display:block; }

/* Dòng có lỗi */
.qf-iuu-table tbody .row-error td { background:#fff5f5 !important; }
.qf-inp--error { border-bottom:2px solid var(--accent) !important; background:#fff5f5 !important; }

/* Message lỗi inline dưới ô */
.validation-msg {
    display:block; font-size:10pt; color:var(--accent);
    font-family:var(--font-ui); font-style:italic; margin-top:2px;
}

/* =====================================================================
   CUSTOM CHECKBOX
   ===================================================================== */
.qlslts-form input[type="checkbox"].qf-chk {
    -webkit-appearance:none; appearance:none;
    width:18px; height:18px; border:1.5px solid #888;
    display:inline-block; vertical-align:middle;
    position:relative; cursor:pointer; background:#fff; flex-shrink:0;
}
.qlslts-form input[type="checkbox"].qf-chk:checked::after {
    content:'✕'; font-size:13px; font-weight:bold; color:var(--navy);
    position:absolute; top:50%; left:50%; transform:translate(-50%,-50%);
}
.qlslts-form input[type="checkbox"].qf-chk:hover { border-color:var(--navy); }

/* =====================================================================
   KẾT LUẬN
   ===================================================================== */
.qf-conclusion-row { display:flex; align-items:baseline; gap:8px; margin-bottom:10px; font-size:13pt; }
/* Ô kết quả tỷ lệ bị khóa */
.qf-inp--locked {
    border:none !important; border-bottom:1.5px dotted var(--border-dot) !important;
    background:transparent !important; font-weight:bold;
    text-align:center; flex:1; cursor:default;
}

/* =====================================================================
   CHỮ KÝ
   ===================================================================== */
.qf-sign-area { display:flex; gap:20px; margin-top:32px; border-top:1px solid var(--navy-border); padding-top:22px; }
.qf-sign-box { flex:1; text-align:center; }
.qf-sign-title { font-weight:bold; font-size:12pt; text-transform:uppercase; color:var(--navy); line-height:1.4; }
.qf-sign-subtitle { display:block; font-style:italic; font-size:10.5pt; color:var(--text-light); margin-bottom:52px; }
.qf-sign-sel {
    border:none; border-bottom:1.5px dotted var(--border-dot); background:transparent;
    font-family:var(--font-main); font-size:13pt; font-weight:bold; color:var(--navy);
    text-align:center; width:80%; padding:2px 4px; outline:none;
    cursor:pointer; appearance:none; -webkit-appearance:none;
}
.qf-sign-sep { border:none; border-top:1px dotted var(--border-dot); margin-top:6px; width:80%; display:block; margin-left:auto; margin-right:auto; }

/* =====================================================================
   NÚT LƯU
   ===================================================================== */
.qf-actions { margin-top:28px; text-align:center; border-top:1px solid var(--navy-border); padding-top:22px; display:flex; gap:12px; justify-content:center; }
.qf-btn-save {
    background:var(--navy); color:#fff; border:none; border-radius:var(--radius);
    padding:13px 48px; font-size:14pt; font-family:var(--font-ui); font-weight:bold;
    cursor:pointer; letter-spacing:.5px; text-transform:uppercase; min-width:220px;
    box-shadow:0 3px 10px rgba(26,58,92,.35); transition:background .2s,box-shadow .2s,transform .1s;
}
.qf-btn-save:hover { background:var(--navy-light); box-shadow:0 5px 18px rgba(26,58,92,.45); transform:translateY(-1px); }
.qf-btn-save:active { transform:translateY(0); }
.qf-btn-save.btn-disabled-style { background:#aaa; pointer-events:none; transform:none; box-shadow:none; cursor:not-allowed; }

/* =====================================================================
   MODAL THÀNH CÔNG
   ===================================================================== */
.qf-modal-overlay { position:fixed; inset:0; background:rgba(26,58,92,.8); z-index:9999; display:flex; justify-content:center; align-items:center; padding:20px; }
.qf-modal-box { background:#fff; padding:30px 28px; border-radius:6px; border-top:5px solid var(--navy); text-align:center; max-width:400px; width:100%; box-shadow:0 12px 40px rgba(0,0,0,.3); }
.qf-modal-box h3 { color:var(--navy); font-size:16pt; margin:0 0 10px; }
.qf-modal-actions { display:flex; gap:10px; justify-content:center; flex-wrap:wrap; margin-top:20px; }
.qf-modal-btn { padding:10px 20px; border-radius:4px; font-size:12pt; font-family:var(--font-ui); font-weight:bold; cursor:pointer; text-decoration:none; display:inline-flex; align-items:center; gap:6px; border:none; }
.qf-modal-btn--primary { background:var(--navy); color:#fff; }
.qf-modal-btn--primary:hover { background:var(--navy-light); color:#fff; }
.qf-modal-btn--close { background:#f0f0f1; color:#3c434a; border:1px solid #ccc; }
.qf-modal-btn--close:hover { background:#dcdcde; }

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
 
 /* Tối ưu cụm tra cứu (giữ số tàu nằm ngang, đưa 2 nút xuống dòng chia đều) */
 .qf-input-group { width: 100%; flex-direction: row; flex-wrap: wrap; align-items: center; gap: 10px; max-width: 100% !important; }
 .qf-input-group .qf-sel { width: 75px !important; flex: none; margin: 0 !important; }
 .qf-input-group .qf-inp { flex: 1; min-width: 100px; margin: 0 !important; }
 .qf-input-group .qf-btn-lookup, 
 .qf-input-group .qf-btn-gssl { flex: 1; min-width: 45%; justify-content: center; height: 38px; font-size: 12pt; margin: 0; padding: 4px 8px; }

 /* Tối ưu bảng thông tin chung (rã cột) */
 .qf-info-table, .qf-info-table tbody, .qf-info-table tr, .qf-info-table td { display: block; width: 100%; }
 .qf-info-table td { padding: 6px 0 10px; }
 .qf-info-table .qf-label { display: inline-block; margin-bottom: 4px; }
 
 /* Tối ưu bảng Hồ sơ (Mục 3) */
 .qf-table, .qf-table tbody, .qf-table tr, .qf-table td { display: block; width: 100%; }
 .qf-table td { padding: 12px 10px; text-align: left !important; border-bottom: none; }
 .qf-table td.center { padding-top: 0; padding-bottom: 16px; border-top: none; border-bottom: 1px solid #ccc; text-align: right !important; }
 .qf-table tr:last-child td.center:last-child { border-bottom: none; }
 
 /* BIẾN BẢNG SẢN LƯỢNG IUU THÀNH DẠNG THẺ (CARD VIEW) - ÉP BUỘC CO GIÃN TUYỆT ĐỐI KHÔNG TRÀN LỀ (ĐÃ FIX LỖI 500PX) */
.qf-iuu-wrap { width: 100% !important; max-width: 100% !important; min-width: 0 !important; overflow: hidden !important; box-sizing: border-box !important; padding: 0 !important; margin: 0 !important; }
.qf-iuu-table { display: block !important; width: 100% !important; max-width: 100% !important; min-width: 0 !important; box-sizing: border-box !important; margin: 0 !important; padding: 0 !important; border: none !important; }
.qf-iuu-table tbody { display: block !important; width: 100% !important; max-width: 100% !important; min-width: 0 !important; box-sizing: border-box !important; margin: 0 !important; padding: 0 !important; }
.qf-iuu-table thead { display: none !important; } 

.qf-iuu-table tbody tr { display: flex !important; flex-direction: column !important; width: 100% !important; max-width: 100% !important; box-sizing: border-box !important; border: 2px solid var(--navy) !important; border-radius: 8px !important; margin-bottom: 16px !important; margin-left: 0 !important; margin-right: 0 !important; overflow: hidden !important; background: #fff !important; }

.qf-iuu-table tbody td { display: flex !important; flex-direction: column !important; width: 100% !important; max-width: 100% !important; box-sizing: border-box !important; border: none !important; padding: 10px 14px !important; margin: 0 !important; min-width: 0 !important; }

/* 1. Ẩn hẳn cột Số thứ tự để tiết kiệm không gian */
.qf-iuu-table tbody td.col-stt, .qf-iuu-table tbody td:nth-child(1) { display: none !important; }

/* 2. Tiêu đề thẻ: Tên loài thủy sản (Vị trí 1, nền xanh nổi bật) */
.qf-iuu-table tbody td:nth-child(2) { order: 1 !important; background: var(--navy) !important; padding: 12px 14px !important; border-bottom: 2px solid var(--navy-light) !important; }
.qf-iuu-table tbody td:nth-child(2)::before { content: "Tên loài thủy sản:"; color: #c5d4e3; margin-bottom: 6px; font-size: 11pt; font-weight: normal; display: block; }
.qf-iuu-table tbody td:nth-child(2) input.qf-inp { background: #fff !important; border: none !important; font-weight: bold !important; font-size: 14pt !important; color: var(--navy) !important; text-align: left !important; border-radius: 4px !important; padding: 8px 10px !important; width: 100% !important; max-width: 100% !important; box-sizing: border-box !important; min-width: 0 !important; margin: 0 !important; }

/* 3. Sản lượng báo cáo (Vị trí 2, xếp dọc 100%) */
.qf-iuu-table tbody td:nth-child(3) { order: 2 !important; padding-top: 14px !important; border-bottom: 1px dotted #ccc !important; }
.qf-iuu-table tbody td:nth-child(3)::before { content: "Sản lượng báo cáo (kg):"; font-weight: bold; color: var(--navy); margin-bottom: 6px; font-size: 11pt; display: block; }

/* 4. Sản lượng thực tế (Vị trí 3, xếp dọc 100%) */
.qf-iuu-table tbody td:nth-child(4) { order: 3 !important; padding-top: 14px !important; padding-bottom: 14px !important; border-bottom: none !important; }
.qf-iuu-table tbody td:nth-child(4)::before { content: "Sản lượng thực tế (kg):"; font-weight: bold; color: var(--navy); margin-bottom: 6px; font-size: 11pt; display: block; }

/* Style chung cho các ô nhập liệu số */
.qf-iuu-table tbody td:nth-child(3) input.qf-inp,
.qf-iuu-table tbody td:nth-child(4) input.qf-inp { font-size: 14pt !important; padding: 8px !important; background: #f0f5fb !important; border: 1px solid var(--navy-border) !important; border-bottom: 2px solid var(--navy) !important; border-radius: 4px !important; text-align: left !important; width: 100% !important; max-width: 100% !important; box-sizing: border-box !important; min-width: 0 !important; margin: 0 !important; display: block !important; }
 
 /* Tối ưu dòng Tổng kết IUU (tfoot) */
 .qf-iuu-table tfoot { display: block; margin-top: 10px; }
 .qf-iuu-table tfoot tr { display: block; background: var(--navy-pale); border: 2px solid var(--navy-border); border-radius: 8px; margin-bottom: 8px; padding: 12px; }
 .qf-iuu-table tfoot td { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; border: none; padding: 6px 0; background: transparent !important; }
 .qf-iuu-table tfoot td[colspan="2"] { font-size: 15pt; color: var(--accent); border-bottom: 1px dotted #ccc; padding-bottom: 10px; margin-bottom: 10px; justify-content: center; width: 100%; text-align: center; }
 .qf-iuu-table tfoot td:nth-child(2)::before { content: "Tổng báo cáo:"; font-weight: bold; font-size: 12pt; color: var(--navy); }
 .qf-iuu-table tfoot td:nth-child(3)::before { content: "Tổng thực tế:"; font-weight: bold; font-size: 12pt; color: var(--navy); margin-top: 10px; }
 .qf-iuu-table tfoot td input { text-align: right; width: auto; font-size: 16pt; color: var(--accent); }

 /* Kết luận và Chữ ký */
 .qf-conclusion-row { flex-direction: column; align-items: flex-start; }
 .qf-sign-area { flex-direction: column; gap: 30px; }
 .qf-btn-save  { width: 100%; padding: 14px; }
 .qf-sign-sel  { width: 100%; }
}
</style>

<?php /* FIX: chỉ 1 thẻ <form> duy nhất */ ?>
<form method="post" action="" id="gssl-iuu-form" class="qlslts-form">

    <!-- Số mẫu -->
    <div class="qf-mau-so">Mẫu số 03</div>

    <?php if ( $post_was_submitted && ! empty($validation_error) ) : ?>
    <div class="qf-error-banner">
        ⚠️ Có <?php echo count($validation_error); ?> lỗi xảy ra. Vui lòng kiểm tra các trường được tô màu đỏ và nhập đầy đủ/đúng định dạng.
    </div>
    <?php endif; ?>

    <!-- ===================== HEADER ===================== -->
    <div class="qf-header">
        <div class="qf-header-left">
            <div class="qf-org-name">Ban Quản lý Cảng cá Nghệ An</div>
            <div class="qf-unit-name"><?php echo esc_html($v_cang ? mb_strtoupper($v_cang, 'UTF-8') : '...'); ?></div>
        </div>
        <div class="qf-header-right">
            <div class="qf-quoc-hieu">CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</div>
            <div class="qf-tieu-ngu">Độc lập - Tự do - Hạnh phúc</div>
        </div>
    </div>

    <!-- ===================== TIÊU ĐỀ ===================== -->
    <div class="qf-title-wrap">
        <h2 class="qf-title">Biên bản kiểm tra tàu cá cập cảng</h2>
        <div class="qf-so-bb">
            Số: <input type="text" name="so_bien_ban"
                       class="qf-inp" placeholder=".............."
                       value="<?php echo esc_attr($v_so_bb); ?>">/KTCC
        </div>
    </div>

    <!-- ===================== THỜI GIAN & CẢNG ===================== -->
    <div class="qf-section">
        <div class="qf-row">
            <span class="qf-label" style="min-width:110px;">Tên cảng cá:</span>
            <input type="text" name="ten_cang_ca"
                   class="qf-inp qf-inp--full"
                   value="<?php echo esc_attr($v_cang); ?>">
        </div>
        <div class="qf-row">
            <span class="qf-label" style="min-width:110px;">Địa chỉ cảng:</span>
            <input type="text" name="dia_chi_cang_ca"
                   class="qf-inp qf-inp--full"
                   value="<?php echo esc_attr($v_dia_chi_cang); ?>" readonly>
        </div>
        <div class="qf-row qf-row--time">
            <span class="qf-label">Thời gian:</span>
            <input type="text" name="thoi_gian_gio"
                   class="qf-inp qf-inp--sm qf-inp--center"
                   style="width:48px;" value="<?php echo esc_attr($v_gio); ?>">
            <span class="qf-label" style="margin:0 5px;">giờ</span>
            <input type="text" name="thoi_gian_phut"
                   class="qf-inp qf-inp--sm qf-inp--center"
                   style="width:48px;" value="<?php echo esc_attr($v_phut); ?>">
            <span class="qf-label" style="margin:0 5px;">phút, ngày</span>
            <input type="date" name="thoi_gian_ngay"
                   class="qf-inp" style="width:150px;"
                   value="<?php echo esc_attr($v_ngay); ?>">
        </div>
    </div>

    <!-- ===================== MỤC 1: ĐƠN VỊ KIỂM TRA ===================== -->
    <div class="qf-section">
        <div class="qf-section-title">1. Đơn vị kiểm tra</div>
        <div class="qf-row">
            <span class="qf-label" style="min-width:150px;">Tên đơn vị:</span>
            <input type="text" name="don_vi_kiem_tra"
                   class="qf-inp qf-inp--full"
                   value="<?php echo esc_attr($v_dv); ?>">
        </div>
        <table class="qf-info-table">
            <tr>
                <td style="width:135px;" class="qf-label">Người kiểm tra:</td>
                <td style="width:220px;">
                    <input type="text" name="nguoi_kiem_tra_1" id="nguoi_kiem_tra_1"
                           class="qf-inp" style="text-transform:uppercase;"
                           value="<?php echo esc_attr($v_nguoi_1); ?>" readonly>
                </td>
                <td style="width:80px;" class="qf-label">Chức vụ:</td>
                <td>
                    <input type="text" name="chuc_vu_don_vi_1"
                           class="qf-inp"
                           value="<?php echo esc_attr($user_role_label); ?>">
                </td>
            </tr>
            <tr>
                <td class="qf-label">Người kiểm tra:</td>
                <td>
                    <select name="nguoi_kiem_tra_2" id="nguoi_kiem_tra_2"
                            class="qf-sel" style="cursor:pointer;">
                        <?php echo $member_opts; ?>
                    </select>
                </td>
                <td class="qf-label">Chức vụ:</td>
                <td>
                    <input type="text" name="chuc_vu_don_vi_2" id="chuc_vu_don_vi_2"
                           class="qf-inp" placeholder="..."
                           value="<?php echo esc_attr($v_cv_2); ?>">
                </td>
            </tr>
        </table>
    </div>

    <!-- ===================== MỤC 2: KIỂM TRA TÀU CÁ ===================== -->
    <div class="qf-section">
        <div class="qf-section-title">
            2. Kiểm tra tàu cá
            <span style="font-weight:normal;font-size:12pt;">
                — Tên tàu: <input type="text" name="ten_tau" id="ten_tau"
                                  class="qf-inp" style="width:120px;display:inline-block;"
                                  value="<?php echo esc_attr($v_ten_tau); ?>">
            </span>
        </div>

        <!-- Số đăng ký + tra cứu + lấy GSSL -->
        <div class="qf-row">
 <span class="qf-label qf-label--req" style="min-width:140px;">Số đăng ký tàu:</span>
 <div class="qf-input-group" style="max-width:400px;">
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
class="qf-inp qf-inp--upper qf-inp--center <?php echo isset($validation_error['so_dang_ky']) ? 'qf-inp--error' : ''; ?>"
placeholder="9XXXX" style="width:85px; flex:none; font-weight:bold;" autocomplete="off" required>
 <span style="white-space:nowrap; margin-right:8px; font-weight: bold; color: var(--navy);">-TS</span>
 <input type="hidden" name="so_dang_ky" id="so_dang_ky" value="<?php echo esc_attr($v_sdk); ?>">
 
 <button type="button" id="qlslts-mobile-lookup"
 class="qf-btn-lookup" title="Tra cứu thông tin tàu">
 <svg viewBox="0 0 24 24"><path d="M15.5 14h-.79l-.28-.27C15.41 12.59 16 11.11 16 9.5 16 5.91 13.09 3 9.5 3S3 5.91 3 9.5 5.91 16 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
 </button>
 <button type="button" id="btn-fill-from-gssl" class="qf-btn-gssl">
 ☁️ Lấy Phiếu giám sát SL
 </button>
 </div>
</div>

        <!-- Kết quả tra cứu -->
        <div class="qf-vessel-info" id="vessel-info"></div>

        <!-- Nghề khai thác -->
        <div class="qf-row" style="margin-top:8px;">
            <span class="qf-label" style="min-width:250px;">Loại nghề khai thác thủy sản:</span>
            <input type="text" name="nghe_khai_thac" id="nghe_khai_thac"
                   class="qf-inp qf-inp--full <?php echo isset($validation_error['nghe_khai_thac']) ? 'qf-inp--error' : ''; ?>"
                   style="text-transform:uppercase;"
                   value="<?php echo esc_attr($v_nghe); ?>">
        </div>

        <!-- Thông tin chủ tàu / thuyền trưởng -->
        <table class="qf-info-table">
            <tr>
                <td style="width:110px;" class="qf-label qf-label--req">Chủ tàu:</td>
                <td>
                    <input type="text" name="chu_tau" id="chu_tau"
                           class="qf-inp <?php echo isset($validation_error['chu_tau']) ? 'qf-inp--error' : ''; ?>"
                           style="text-transform:uppercase;"
                           value="<?php echo esc_attr($v_chu); ?>">
                </td>
                <td style="width:70px;" class="qf-label">Địa chỉ:</td>
                <td>
                    <input type="text" name="dia_chi_chu_tau" id="dia_chi_chu_tau"
                           class="qf-inp <?php echo isset($validation_error['dia_chi_chu_tau']) ? 'qf-inp--error' : ''; ?>"
                           value="<?php echo esc_attr($v_dc_chu); ?>">
                </td>
            </tr>
            <tr>
                <td class="qf-label">Thuyền trưởng:</td>
                <td>
                    <input type="text" name="thuyen_truong" id="thuyen_truong"
                           class="qf-inp" style="text-transform:uppercase;"
                           value="<?php echo esc_attr($v_tt); ?>">
                </td>
                <td class="qf-label">Địa chỉ:</td>
                <td>
                    <input type="text" name="dia_chi_thuyen_truong" id="dia_chi_thuyen_truong"
                           class="qf-inp"
                           value="<?php echo esc_attr($v_dc_tt); ?>">
                </td>
            </tr>
        </table>
    </div>

    <!-- ===================== MỤC 3: HỒ SƠ ===================== -->
    <div class="qf-section">
        <div class="qf-section-title">
            3. Kiểm tra hồ sơ
            <?php if ( isset($validation_error['hs_general_check']) ) : ?>
                <span style="font-weight:normal;font-size:11.5pt;color:var(--accent);margin-left:10px;">
                    (⚠️ <?php echo esc_html($validation_error['hs_general_check']); ?>)
                </span>
            <?php endif; ?>
        </div>
        <table class="qf-table">
            <tbody>
                <tr>
                    <td width="40%" style="padding:8px;">Báo cáo khai thác thủy sản</td>
                    <td class="center" width="10%">
                        <input type="checkbox" id="hs_bc" name="hs_bao_cao_khai_thac"
                               value="1" class="qf-chk"
                               <?php echo ( isset($_POST['hs_bao_cao_khai_thac']) || qlslts_val($post_id, 'hs_bao_cao_khai_thac') == '1' ) ? 'checked' : ''; ?>>
                    </td>
                    <td width="40%" style="padding:8px; <?php echo isset($validation_error['hs_nhat_ky_khai_thac']) ? 'background:#fff5f5;' : ''; ?>">
                        Nhật ký khai thác thủy sản
                        <?php if ( isset($validation_error['hs_nhat_ky_khai_thac']) ) : ?>
                            <span style="color:var(--accent);display:block;font-size:11pt;font-style:italic;">
                                (<?php echo esc_html($validation_error['hs_nhat_ky_khai_thac']); ?>)
                            </span>
                        <?php endif; ?>
                    </td>
                    <td class="center" width="10%">
                        <input type="checkbox" id="hs_nk" name="hs_nhat_ky_khai_thac"
                               value="1" class="qf-chk"
                               <?php echo ( isset($_POST['hs_nhat_ky_khai_thac']) || qlslts_val($post_id, 'hs_nhat_ky_khai_thac') == '1' ) ? 'checked' : ''; ?>>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- ===================== MỤC 4: SẢN LƯỢNG ===================== -->
    <div class="qf-section">
        <div class="qf-section-title">
            4. Kiểm tra sản lượng khai thác
            <?php if ( isset($validation_error['iuu_loai_general']) ) : ?>
                <span style="font-weight:normal;font-size:11.5pt;color:var(--accent);margin-left:10px;">
                    <?php echo esc_html($validation_error['iuu_loai_general']); ?>
                </span>
            <?php endif; ?>
        </div>
        <div class="qf-iuu-wrap">
            <table class="qf-iuu-table" id="gssl-grid-iuu">
                <thead>
                    <tr>
                        <th class="col-stt">TT</th>
                        <th style="width:35%;text-align:left;">Tên loài thủy sản</th>
                        <th style="width:29%;text-align:center;">Sản lượng<br>theo báo cáo (kg)</th>
                        <th style="width:29%;text-align:center;">Sản lượng<br>thực tế (kg)</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                for ( $i = 1; $i <= 8; $i++ ) :
                    $val_ten = isset($v_iuu_loai['ten'][$i])   ? $v_iuu_loai['ten'][$i]   : '';
                    $val_bc  = isset($v_iuu_loai['sl_bc'][$i]) ? $v_iuu_loai['sl_bc'][$i] : '';
                    $val_tt  = isset($v_iuu_loai['sl_tt'][$i]) ? $v_iuu_loai['sl_tt'][$i] : '';
                    $cls_ten = isset($validation_error['iuu_loai_ten_'.$i]) ? 'qf-inp--error' : '';
                    $cls_bc  = isset($validation_error['iuu_loai_bc_'.$i])  ? 'qf-inp--error' : '';
                    $cls_tt  = isset($validation_error['iuu_loai_tt_'.$i])  ? 'qf-inp--error' : '';
                    $row_cls = ($cls_ten || $cls_bc || $cls_tt) ? 'row-error' : '';
                ?>
                <tr class="<?php echo $row_cls; ?>">
                    <td class="col-stt"><?php echo $i; ?></td>
                    <td style="position:relative;">
                        <input type="text"
                               name="iuu_loai[ten][<?php echo $i; ?>]"
                               class="qf-inp iuu-name <?php echo $cls_ten; ?>"
                               style="text-align:left;"
                               value="<?php echo esc_attr($val_ten); ?>">
                        <span class="validation-msg" id="err-name-<?php echo $i; ?>"></span>
                    </td>
                    <td style="position:relative;">
                        <input type="text" inputmode="numeric"
                               name="iuu_loai[sl_bc][<?php echo $i; ?>]"
                               class="qf-inp qf-inp--center iuu-bc <?php echo $cls_bc; ?>"
                               value="<?php echo esc_attr($val_bc); ?>">
                        <span class="validation-msg" id="err-bc-<?php echo $i; ?>"></span>
                    </td>
                    <td style="position:relative;">
                        <input type="text" inputmode="numeric"
                               name="iuu_loai[sl_tt][<?php echo $i; ?>]"
                               class="qf-inp qf-inp--center iuu-tt <?php echo $cls_tt; ?>"
                               value="<?php echo esc_attr($val_tt); ?>">
                        <span class="validation-msg" id="err-tt-<?php echo $i; ?>"></span>
                    </td>
                </tr>
                <?php endfor; ?>
                </tbody>
                <?php /* FIX: chỉ 1 thẻ <tfoot> duy nhất */ ?>
                <tfoot>
                    <tr>
                        <td colspan="2" style="text-align:right;padding-right:14px;font-weight:bold;">Tổng</td>
                        <td>
                            <input type="text" readonly id="iuu-tong-bc"
                                   class="qf-inp qf-inp--center" value="0"
                                   style="font-weight:bold;">
                        </td>
                        <td>
                            <input type="text" readonly id="iuu-tong-tt"
                                   class="qf-inp qf-inp--center" value="0"
                                   style="font-weight:bold;">
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- ===================== MỤC 5: KẾT LUẬN ===================== -->
    <div class="qf-section">
        <div class="qf-section-title">
            5. Kết luận kiểm tra
            <span style="font-weight:normal;font-size:11.5pt;margin-left:10px;">
                (Tỷ lệ chênh lệch:
                <input type="text" id="hien_thi_ty_le" readonly value="0"
                       class="qf-inp--locked"
                       style="width:70px;display:inline-block;color:var(--accent);">%)
            </span>
        </div>
        <div class="qf-conclusion-row">
            <span>—</span>
            <select name="ket_luan_nhat_ky" class="qf-sel qf-sel--conclusion">
                <option value="Nhật ký khai thác đầy đủ"
                    <?php selected(qlslts_val($post_id,'ket_luan_nhat_ky'), 'Nhật ký khai thác đầy đủ'); ?>>
                    Nhật ký khai thác đầy đủ
                </option>
                <option value="Nhật ký khai thác không đầy đủ"
                    <?php selected(qlslts_val($post_id,'ket_luan_nhat_ky'), 'Nhật ký khai thác không đầy đủ'); ?>>
                    Nhật ký khai thác không đầy đủ
                </option>
            </select>
        </div>
        <div class="qf-conclusion-row">
            <span>—</span>
            <select name="ket_luan_hoso_tau" class="qf-sel qf-sel--conclusion">
                <option value="Hồ sơ đạt yêu cầu"
                    <?php selected(qlslts_val($post_id,'ket_luan_hoso_tau'), 'Hồ sơ đạt yêu cầu'); ?>>
                    Hồ sơ đạt yêu cầu
                </option>
                <option value="Hồ sơ không đạt yêu cầu"
                    <?php selected(qlslts_val($post_id,'ket_luan_hoso_tau'), 'Hồ sơ không đạt yêu cầu'); ?>>
                    Hồ sơ không đạt yêu cầu
                </option>
            </select>
        </div>
        <div class="qf-conclusion-row">
            <span>—</span>
            <input type="text" name="ket_luan_ty_le_text" id="ket_luan_ty_le_text"
                   class="qf-inp--locked" readonly
                   value="<?php echo esc_attr(qlslts_val($post_id,'ket_luan_ty_le_text','Đạt yêu cầu tỉ lệ sản lượng')); ?>">
            <input type="hidden" name="ket_luan_ty_le" id="ket_luan_ty_le"
                   value="<?php echo esc_attr(qlslts_val($post_id,'ket_luan_ty_le')); ?>">
        </div>
    </div>

    <!-- ===================== CHỮ KÝ ===================== -->
    <div class="qf-sign-area">
        <div class="qf-sign-box">
            <div class="qf-sign-title">Chủ tàu / Thuyền trưởng</div>
            <span class="qf-sign-subtitle">(Ký, ghi rõ họ và tên)</span>
            <select name="ten_chu_tau_ky" id="sign_chu_tau" class="qf-sign-sel">
                <?php
                $saved_ct = qlslts_val($post_id, 'ten_chu_tau_ky');
                if ( $saved_ct ) {
                    echo '<option value="' . esc_attr($saved_ct) . '" selected>' . esc_html($saved_ct) . '</option>';
                } else {
                    echo '<option value="">-- Chọn người ký --</option>';
                }
                ?>
            </select>
            <hr class="qf-sign-sep">
        </div>
        <div class="qf-sign-box">
            <div class="qf-sign-title">Đại diện đơn vị kiểm tra</div>
            <span class="qf-sign-subtitle">(Ký, ghi rõ họ và tên)</span>
            <select name="dai_dien_don_vi_ky" id="sign_dai_dien" class="qf-sign-sel">
                <?php
                $saved_dd = qlslts_val($post_id, 'dai_dien_don_vi_ky');
                if ( $saved_dd ) {
                    echo '<option value="' . esc_attr($saved_dd) . '" selected>' . esc_html($saved_dd) . '</option>';
                } else {
                    echo '<option value="' . esc_attr($user_name) . '" selected>' . esc_html($user_name) . '</option>';
                }
                ?>
            </select>
            <hr class="qf-sign-sep">
        </div>
    </div>

    <!-- ===================== NONCE + NÚT LƯU ===================== -->
    <?php wp_nonce_field('submit_bien_ban_iuu'); ?>
    <div class="qf-actions">
        <button type="submit" name="submit_bien_ban_iuu" id="btn-save"
                class="qf-btn-save btn-disabled-style">
            💾 Lưu biên bản
        </button>
    </div>

</form>

<?php if ( $just_saved ) : ?>
<div class="qf-modal-overlay">
    <div class="qf-modal-box">
        <span style="font-size:48px;display:block;margin-bottom:12px;">✅</span>
        <h3>LƯU THÀNH CÔNG!</h3>
        <p style="color:#666;font-family:-apple-system,'Segoe UI',sans-serif;font-size:12pt;margin-bottom:0;">
            Biên bản cập cảng đã được ghi nhận vào hệ thống.
        </p>
        <div class="qf-modal-actions">
            <a href="<?php echo esc_url($saved_link); ?>" target="_blank"
               class="qf-modal-btn qf-modal-btn--primary">
                🖨️ Xem &amp; in ngay
            </a>
            <a href="<?php echo esc_url(remove_query_arg(array('iuu_saved','bien_ban_id'))); ?>"
               class="qf-modal-btn qf-modal-btn--close">
                Đóng
            </a>
        </div>
    </div>
</div>
<?php endif; ?>

<div id="qlslts-gsl48h-modal-cap-cang" class="qf-modal-overlay" style="display:none;">
    <div class="qf-modal-box">
        <span style="font-size:42px;display:block;margin-bottom:10px;">⚠️</span>
        <h3>Không thể lập hồ sơ</h3>
        <p style="color:#666;font-family:-apple-system,'Segoe UI',sans-serif;font-size:12pt;margin-bottom:0;">
            Tàu này chưa bốc dỡ sản lượng.
        </p>
        <div class="qf-modal-actions">
            <button type="button" id="qlslts-gsl48h-close-cap-cang" class="qf-modal-btn qf-modal-btn--primary">
                Đã hiểu
            </button>
        </div>
    </div>
</div>

<script>
(function(){
    "use strict";

    /* =================================================================
       HÀM PARSE NUMBER — hỗ trợ cả dấu phẩy và dấu chấm (GIỮ NGUYÊN)
       ================================================================= */
    /**
     * parseNumber — đọc số theo định dạng Việt Nam.
     *
     * Quy tắc:
     *  - Dấu CHẤM là phân cách NGHÌN  → "1.200"   = 1200
     *  - Dấu PHẨY là phân cách THẬP PHÂN → "1,5"  = 1.5
     *  - Có cả hai                        → "1.234,56" = 1234.56
     *
     * Cách nhận biết dấu chấm là nghìn:
     *  Nếu chỉ có dấu chấm (không có phẩy):
     *    - Phần sau dấu chấm CUỐI CÙNG đúng 3 chữ số → phân cách nghìn
     *    - Ngược lại (1 hoặc 2 chữ số sau chấm)      → thập phân
     */
    function parseNumber(value) {
        if (value == null) return 0;
        var s = String(value).trim();
        if (!s) return 0;

        // Bỏ ký tự không phải số, dấu chấm, phẩy, dấu trừ
        s = s.replace(/[^0-9,.\-]/g, '');
        if (!s) return 0;

        var hasDot   = s.indexOf('.') > -1;
        var hasComma = s.indexOf(',') > -1;

        if (hasDot && hasComma) {
            // Cả hai: chấm = nghìn, phẩy = thập phân  →  "1.234,56"
            s = s.replace(/\./g, '').replace(',', '.');
        } else if (hasComma && !hasDot) {
            // Chỉ phẩy: là thập phân  →  "1,5" → "1.5"
            s = s.replace(',', '.');
        } else if (hasDot && !hasComma) {
            // Chỉ chấm: phân biệt nghìn vs thập phân
            var parts = s.split('.');
            var lastPart = parts[parts.length - 1];
            if (lastPart.length === 3) {
                // Phần sau chấm cuối đúng 3 chữ số → chấm là phân cách NGHÌN
                // Ví dụ: "1.200" → 1200 ; "1.200.000" → 1200000
                s = s.replace(/\./g, '');
            }
            // Nếu phần sau chấm là 1 hoặc 2 chữ số → chấm là THẬP PHÂN, giữ nguyên
            // Ví dụ: "1.5" → 1.5 ; "1.25" → 1.25
        }

        var n = parseFloat(s);
        return isNaN(n) ? 0 : n;
    }

    /* =================================================================
       1. KIỂM TRA TÍNH HỢP LỆ & ĐIỀU KHIỂN NÚT LƯU (GIỮ NGUYÊN)
       ================================================================= */
    function checkFormValidity() {
        var isValid = true;

        var requiredIds = ['so_dang_ky', 'nghe_khai_thac', 'chu_tau', 'dia_chi_chu_tau'];
        var hsBC = document.getElementById('hs_bc') && document.getElementById('hs_bc').checked;
        var hsNK = document.getElementById('hs_nk') && document.getElementById('hs_nk').checked;
        if (!hsBC && !hsNK) isValid = false;

        requiredIds.forEach(function(id) {
            var input = document.getElementById(id);
            if (input) {
                input.classList.remove('qf-inp--error');
                if (input.value.trim() === '') {
                    isValid = false;
                    input.classList.add('qf-inp--error');
                }
            }
        });

        var hasValidIuuData = false;
        document.querySelectorAll('#gssl-grid-iuu tbody tr').forEach(function(tr, index) {
            var ni  = tr.querySelector('.iuu-name');
            var bi  = tr.querySelector('.iuu-bc');
            var ti  = tr.querySelector('.iuu-tt');
            var mn  = document.getElementById('err-name-' + (index + 1));
            var mb  = document.getElementById('err-bc-'   + (index + 1));
            var mt  = document.getElementById('err-tt-'   + (index + 1));

            var vn = ni.value.trim(), vb = bi.value.trim(), vt = ti.value.trim();
            var entered = (vn || vb || vt);

            ni.classList.remove('qf-inp--error');
            bi.classList.remove('qf-inp--error');
            ti.classList.remove('qf-inp--error');
            tr.classList.remove('row-error');
            if (mn) mn.textContent = '';
            if (mb) mb.textContent = '';
            if (mt) mt.textContent = '';

            if (entered) {
                var rowFail = false;
                if (vn === '') {
                    ni.classList.add('qf-inp--error');
                    if (mn) mn.textContent = 'Bắt buộc nhập tên loài.';
                    rowFail = true;
                } else if (!isNaN(vn)) {
                    ni.classList.add('qf-inp--error');
                    if (mn) mn.textContent = 'Phải là chữ, không phải số.';
                    rowFail = true;
                }
                if (vb === '' || isNaN(parseNumber(vb))) {
                    bi.classList.add('qf-inp--error');
                    if (mb) mb.textContent = 'Bắt buộc nhập số (kg).';
                    rowFail = true;
                }
                if (vt === '' || isNaN(parseNumber(vt))) {
                    ti.classList.add('qf-inp--error');
                    if (mt) mt.textContent = 'Bắt buộc nhập số (kg).';
                    rowFail = true;
                }
                if (rowFail) { isValid = false; tr.classList.add('row-error'); }
                else          { hasValidIuuData = true; }
            }
        });

        var btnSave = document.getElementById('btn-save');
        if (btnSave) {
            if (isValid) {
                btnSave.classList.remove('btn-disabled-style');
                btnSave.style.pointerEvents = 'auto';
            } else {
                btnSave.classList.add('btn-disabled-style');
                btnSave.style.pointerEvents = 'none';
            }
        }
        updatePrintButtonState();
        return isValid;
    }

    /* =================================================================
       2. TÍNH TỔNG & CẢNH BÁO CHÊNH LỆCH (GIỮ NGUYÊN)
       ================================================================= */
    function recalcTotalsFromRows() {
        var totalBC = 0, totalTT = 0, isIndividualFail = false;

        document.querySelectorAll('#gssl-grid-iuu tbody tr').forEach(function(tr) {
            var inpBC  = tr.querySelector('.iuu-bc');
            var inpTT  = tr.querySelector('.iuu-tt');
            var valBC  = parseNumber(inpBC.value);
            var valTT  = parseNumber(inpTT.value);
            totalBC   += valBC;
            totalTT   += valTT;

            var rowDiff = 0;
            if (valBC > 0)       rowDiff = Math.abs((valTT - valBC) / valBC) * 100;
            else if (valTT > 0)  rowDiff = 100;

            var tdTT = inpTT.closest('td');
            if (rowDiff > 20.0) {
                isIndividualFail = true;
                tdTT.classList.add('cell-error');
                tdTT.setAttribute('data-error', '⚠️ Chênh lệch quá 20%: ' + rowDiff.toFixed(2).replace('.', ',') + '%');
            } else {
                tdTT.classList.remove('cell-error');
                tdTT.removeAttribute('data-error');
            }
        });

        var outBC = document.getElementById('iuu-tong-bc');
        var outTT = document.getElementById('iuu-tong-tt');
        if (outBC) outBC.value = totalBC > 0 ? (Math.round(totalBC * 100) / 100).toLocaleString('vi-VN') : 0;
        if (outTT) outTT.value = totalTT > 0 ? (Math.round(totalTT * 100) / 100).toLocaleString('vi-VN') : 0;

        updateConclusionLogic(totalBC, totalTT, isIndividualFail);
        checkFormValidity();
    }

    function updateConclusionLogic(bc, tt, isIndividualFail) {
        var numField  = document.getElementById('ket_luan_ty_le');
        var showField = document.getElementById('hien_thi_ty_le');
        var textField = document.getElementById('ket_luan_ty_le_text');
        var totalDiff = 0;
        if (bc > 0)       totalDiff = Math.abs((tt - bc) / bc) * 100;
        else if (tt > 0)  totalDiff = 100;

        var fmt = totalDiff.toFixed(2).replace('.', ',');
        var raw = totalDiff.toFixed(2);
        if (numField)  numField.value  = raw;
        if (showField) showField.value = fmt;

        if (totalDiff <= 20.0 && !isIndividualFail) {
            textField.value          = 'Đạt yêu cầu tỉ lệ sản lượng';
            textField.style.color    = '#2ecc71';
            textField.style.fontStyle = 'normal';
        } else {
            textField.value          = 'Không đạt yêu cầu tỉ lệ sản lượng';
            textField.style.color    = '#d63638';
            textField.style.fontStyle = 'italic';
        }
    }

    /* =================================================================
       3. NÚT IN (GIỮ NGUYÊN)
       ================================================================= */
    function updatePrintButtonState() {
        var btnPrint  = document.getElementById('btn-print');
        var justSaved = <?php echo $just_saved ? 'true' : 'false'; ?>;
        var savedLink = '<?php echo esc_js($saved_link); ?>';
        if (btnPrint) {
            if (justSaved && savedLink) {
                btnPrint.classList.remove('btn-disabled-style');
                btnPrint.style.background    = '#0073aa';
                btnPrint.style.pointerEvents = 'auto';
                btnPrint.setAttribute('title', 'Bấm để In Biên bản đã lưu');
            } else {
                btnPrint.classList.add('btn-disabled-style');
                btnPrint.style.background    = '#ccc';
                btnPrint.style.pointerEvents = 'none';
                btnPrint.setAttribute('title', 'Vui lòng Lưu thành công Biên bản trước khi In');
            }
        }
    }

    /* =================================================================
       4. CHỮ KÝ (GIỮ NGUYÊN)
       ================================================================= */
    function updateShipSignatures() {
        var ct  = document.getElementById('chu_tau').value.toUpperCase().trim();
        var tt  = document.getElementById('thuyen_truong').value.toUpperCase().trim();
        var sel = document.getElementById('sign_chu_tau');
        var cur = sel.value;
        sel.innerHTML = '<option value="">-- Chọn người ký --</option>';
        if (tt) { var o1 = document.createElement('option'); o1.value = tt; o1.text = tt; sel.add(o1); }
        if (ct && ct !== tt) { var o2 = document.createElement('option'); o2.value = ct; o2.text = ct; sel.add(o2); }
        if (!cur) { if (tt) sel.value = tt; else if (ct) sel.value = ct; } else { sel.value = cur; }
    }

    function updateInspectionSignatures() {
        var p1  = document.getElementById('nguoi_kiem_tra_1').value;
        var p2  = document.getElementById('nguoi_kiem_tra_2').value;
        var sel = document.getElementById('sign_dai_dien');
        var cur = sel.value;
        sel.innerHTML = '';
        if (p1) { var o1 = document.createElement('option'); o1.value = p1; o1.text = p1; sel.add(o1); }
        if (p2) { var o2 = document.createElement('option'); o2.value = p2; o2.text = p2; sel.add(o2); }
        if (!cur && p1) sel.value = p1; else if (cur) sel.value = cur;
    }

    /* =================================================================
       5. KHỞI TẠO SỰ KIỆN (GIỮ NGUYÊN)
       ================================================================= */
    document.addEventListener('DOMContentLoaded', function() {
        updatePrintButtonState();
        recalcTotalsFromRows();

        var form       = document.getElementById('gssl-iuu-form');
        var formInputs = form.querySelectorAll('input, select');
        formInputs.forEach(function(inp) {
            inp.addEventListener('input',  recalcTotalsFromRows);
            inp.addEventListener('change', recalcTotalsFromRows);
        });

        ['hs_bc', 'hs_nk'].forEach(function(id) {
            var el = document.getElementById(id);
            if (el) el.addEventListener('change', checkFormValidity);
        });

        var sel2 = document.getElementById('nguoi_kiem_tra_2');
        if (sel2) {
            sel2.addEventListener('change', function() {
                var cv  = this.options[this.selectedIndex].getAttribute('data-chucvu');
                var inp = document.getElementById('chuc_vu_don_vi_2');
                if (inp) inp.value = cv ? cv : '';
                updateInspectionSignatures();
            });
        }

        var chuTauInp = document.getElementById('chu_tau');
        var ttInp     = document.getElementById('thuyen_truong');
        if (chuTauInp) chuTauInp.addEventListener('input', updateShipSignatures);
        if (ttInp)     ttInp.addEventListener('input',     updateShipSignatures);
    });

    /* =================================================================
       6. AJAX: TRA CỨU TÀU (GIỮ NGUYÊN — fetch + REST)
       ================================================================= */
    var restBase  = <?php echo json_encode(esc_url_raw(rest_url('qlslts/v1'))); ?>;
    var restNonce = <?php echo json_encode(wp_create_nonce('wp_rest')); ?>;

    function setVal(id, v) {
        var el = document.getElementById(id);
        if (el) {
            el.value = v || '';
            el.dispatchEvent(new Event('input', { bubbles: true }));
        }
    }

    function showGsl48hModal() {
        var modal = document.getElementById('qlslts-gsl48h-modal-cap-cang');
        if (modal) modal.style.display = 'flex';
    }
    var closeGuardBtn = document.getElementById('qlslts-gsl48h-close-cap-cang');
    if (closeGuardBtn) {
        closeGuardBtn.addEventListener('click', function() {
            var modal = document.getElementById('qlslts-gsl48h-modal-cap-cang');
            if (modal) modal.style.display = 'none';
        });
    }

    function lockFormByGsl48h(locked) {
        var btnSave = document.getElementById('btn-save');
        if (!btnSave) return;
        if (locked) {
            btnSave.classList.add('btn-disabled-style');
            btnSave.style.pointerEvents = 'none';
            btnSave.dataset.gsl48hLocked = '1';
            btnSave.title = 'Tàu này chưa bốc dỡ sản lượng';
        } else {
            delete btnSave.dataset.gsl48hLocked;
            btnSave.title = '';
            checkFormValidity();
        }
    }

    function fetchVessel(sdk) {
        if (!sdk) return;
        fetch(restBase + '/vessels/' + encodeURIComponent(sdk), {
            headers: { 'X-WP-Nonce': restNonce }
        })
        .then(function(res) { return res.json(); })
        .then(function(data) {
            if (data.chu_tau) {
                setVal('chu_tau',               data.chu_tau.toUpperCase());
                setVal('ten_chu_tau',           data.chu_tau.toUpperCase());
                setVal('dia_chi_chu_tau',       data.dia_chi);
                setVal('thuyen_truong',         data.chu_tau.toUpperCase());
                setVal('dia_chi_thuyen_truong', data.dia_chi);
                setVal('nghe_khai_thac',        data.nghe_chinh ? data.nghe_chinh.toUpperCase() : '');
                setVal('ten_tau',               data.ten_tau);

                // Hiển thị thông tin tàu
                var info = '✅ Tàu đã có trong hệ thống &nbsp;|&nbsp; Chủ tàu: <span>' + (data.chu_tau || '') + '</span>' +
                           (data.chieu_dai ? ' &nbsp;|&nbsp; Chiều dài: <span>' + data.chieu_dai + 'm</span>' : '') +
                           (data.nghe_chinh ? ' &nbsp;|&nbsp; Nghề: <span>' + data.nghe_chinh + '</span>' : '');
                var vi = document.getElementById('vessel-info');
                if (vi) { vi.innerHTML = info; vi.classList.add('show'); }

                // Tự động tích Nhật ký nếu tàu >= 12m
                if (data.chieu_dai && parseFloat(data.chieu_dai) >= 12) {
                    var nkBox = document.getElementById('hs_nk');
                    if (nkBox) { nkBox.checked = true; }
                }

                if (data.gsl_48h_ok === false) {
                    lockFormByGsl48h(true);
                    showGsl48hModal();
                } else {
                    lockFormByGsl48h(false);
                }
                updateShipSignatures();
                checkFormValidity();
            }
        });
    }

    var btnLookup = document.getElementById('qlslts-mobile-lookup');
    var inpSDK    = document.getElementById('so_dang_ky');
    if (btnLookup && inpSDK) {
        btnLookup.addEventListener('click', function(e) { e.preventDefault(); fetchVessel(inpSDK.value); });
        inpSDK.addEventListener('blur', function() { fetchVessel(this.value); });
    }

    /* =================================================================
       7. AJAX: LẤY DỮ LIỆU TỪ GSSL (GIỮ NGUYÊN — async/await)
       ================================================================= */
    var btnFill = document.getElementById('btn-fill-from-gssl');
    if (btnFill) {
        btnFill.addEventListener('click', async function(e) {
            e.preventDefault();
            var soVal   = document.getElementById('so_dang_ky').value;
            var dValEl  = document.querySelector('input[name="thoi_gian_ngay"]');
            var dVal    = dValEl ? dValEl.value : '';
            if (!soVal) { alert('Vui lòng nhập Số đăng ký!'); return; }
            var vesselRes = await fetch(restBase + '/vessels/' + encodeURIComponent(soVal), { headers: { 'X-WP-Nonce': restNonce } });
            var vessel = await vesselRes.json();
            if (!vessel || vessel.gsl_48h_ok === false) {
                lockFormByGsl48h(true);
                showGsl48hModal();
                return;
            }

            var oldText       = btnFill.innerHTML;
            btnFill.innerHTML = '⏳ Đang lấy...';
            btnFill.disabled  = true;

            var url = restBase + '/gssl-by-tau-ngay?so_dk=' + encodeURIComponent(soVal) + '&ngay=' + encodeURIComponent(dVal);
            try {
                var res  = await fetch(url, { headers: { 'X-WP-Nonce': restNonce } });
                if (!res.ok) throw new Error('Không tìm thấy');
                var data = await res.json();
                if (data && Array.isArray(data.species)) {
                    document.querySelectorAll('.iuu-bc, .iuu-tt, .iuu-name').forEach(function(el) { el.value = ''; });
                    var rows = document.querySelectorAll('#gssl-grid-iuu tbody tr');
                    for (var i = 0; i < Math.min(data.species.length, rows.length); i++) {
                        var item = data.species[i];
                        var tr   = rows[i];
                        var idx  = i + 1;
                        var ten  = tr.querySelector('input[name="iuu_loai[ten]['  + idx + ']"]');
                        var bc   = tr.querySelector('input[name="iuu_loai[sl_bc][' + idx + ']"]');
                        var tt   = tr.querySelector('input[name="iuu_loai[sl_tt][' + idx + ']"]');
                        if (ten) ten.value = item.ten_loai    || '';
                        if (bc)  bc.value  = item.sl_khai_bao || '';
                        if (tt)  tt.value  = item.sl_giam_sat || '';
                    }
                    recalcTotalsFromRows();
                    alert('✅ Đã lấy dữ liệu GSSL thành công!');
                }
            } catch (err) {
                alert('❌ Không tìm thấy dữ liệu GSSL (hoặc chưa nhập ngày).');
            } finally {
 btnFill.innerHTML = oldText;
 btnFill.disabled  = false;
 }
 });
 }

 /* =================================================================
8. TỰ ĐỘNG XỬ LÝ SỐ ĐĂNG KÝ (MÃ TỈNH + SỐ + -TS)
================================================================= */
 var maTinhSel = document.getElementById('ma_tinh_input');
 var soHieuInp = document.getElementById('so_hieu_input');
 var hiddenSDK = document.getElementById('so_dang_ky');

 function updateHiddenSDK() {
 if (!maTinhSel || !soHieuInp || !hiddenSDK) return;
 var maTinh = maTinhSel.value.trim().toUpperCase();
 var raw = soHieuInp.value.trim().toUpperCase();
 
 if (raw === '') {
 hiddenSDK.value = '';
 soHieuInp.classList.add('qf-inp--error');
 return;
 } else {
 soHieuInp.classList.remove('qf-inp--error');
 }
 
 var regexPrefix = new RegExp('^' + maTinh + '-?', 'gi');
 var mid = raw.replace(regexPrefix, '').replace(/-?TS$/gi, '');
 
 soHieuInp.value = mid;
 hiddenSDK.value = maTinh + '-' + mid + '-TS';
 }

 if (maTinhSel && soHieuInp) {
 maTinhSel.addEventListener('change', updateHiddenSDK);
 soHieuInp.addEventListener('input', updateHiddenSDK);
 soHieuInp.addEventListener('blur', updateHiddenSDK);

 // Khởi tạo giá trị khi vào form sửa biên bản (khi thẻ hidden đã có sẵn data)
 if (hiddenSDK && hiddenSDK.value) {
 var parts = hiddenSDK.value.split('-');
 if (parts.length >= 3) {
 var possibleTinh = parts[0].toUpperCase();
 var optFound = false;
 for (var j = 0; j < maTinhSel.options.length; j++) {
 if (maTinhSel.options[j].value === possibleTinh) {
 optFound = true;
 break;
 }
 }
aTinhSel.value = possibleTinh;
 
 parts.shift(); // Xóa mã tỉnh
parts.pop(); // Xóa đuôi TS
 soHieuInp.value = parts.join('-');
 }
 }
 }

    var saveBtn = document.getElementById('btn-save');
    if (saveBtn) {
        saveBtn.addEventListener('click', function(e) {
            if (saveBtn.dataset.gsl48hLocked === '1') {
                e.preventDefault();
                showGsl48hModal();
                return false;
            }
        }, true);
    }

})();
</script>