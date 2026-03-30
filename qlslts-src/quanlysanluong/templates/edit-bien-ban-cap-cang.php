<?php
/**
 * Template: templates/edit-bien-ban-cap-cang.php
 * Form sửa Biên bản CẬP CẢNG (Mẫu 03) trong Admin
 * Đã sửa lỗi xung đột hàm và đồng bộ các trường dữ liệu.
 */
if ( ! defined('ABSPATH') ) exit;

global $post;
$post_id = $post->ID;

/**
 * 1. KHỞI TẠO CÁC HELPER AN TOÀN
 * Bao bọc trong function_exists để tránh lỗi "Fatal Error: Cannot redeclare"
 */
if ( ! function_exists( '_val_iuu' ) ) {
    function _val_iuu($key, $def='') {
        global $post_id;
        $v = get_post_meta($post_id, $key, true);
        echo esc_attr(($v === '' || $v === null) ? $def : $v);
    }
}

if ( ! function_exists( '_sel_iuu' ) ) {
    function _sel_iuu($key, $val) {
        global $post_id;
        $v = get_post_meta($post_id, $key, true);
        echo ($v == $val) ? 'selected' : '';
    }
}

if ( ! function_exists( '_chk_iuu' ) ) {
    function _chk_iuu($key) {
        global $post_id;
        $v = get_post_meta($post_id, $key, true);
        echo ($v == '1' || $v == 1) ? 'checked' : '';
    }
}

// Lấy dữ liệu bảng sản lượng đã được class QLSLTS_Admin chuẩn hóa
$iuu_san_luong = get_post_meta($post_id, 'iuu_san_luong', true);
if ( ! is_array($iuu_san_luong) ) {
    $iuu_san_luong = array();
} 
?>

<style>
    .qlslts-edit-wrap { background: #fff; padding: 15px; border: 1px solid #ccd0d4; max-width: 100%; box-sizing: border-box; }
    .qlslts-row { display: flex; align-items: center; margin-bottom: 10px; flex-wrap: wrap; gap: 10px; }
    .qlslts-row label { font-weight: 600; color: #23282d; min-width: 120px; }
    .qlslts-input-text { padding: 6px; border: 1px solid #8c8f94; border-radius: 4px; flex: 1; }
    .qlslts-section-head { font-weight: 700; text-transform: uppercase; margin-top: 25px; margin-bottom: 12px; border-bottom: 2px solid #0073aa; padding-bottom: 5px; color: #0073aa; }
    .qlslts-table-edit { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
    .qlslts-table-edit td, .qlslts-table-edit th { border: 1px solid #8c8f94; padding: 8px; vertical-align: middle; }
    .qlslts-table-edit th { background: #f0f0f1; text-align: center; font-weight: 700; }
 .center { text-align: center; }

 /* =======================================================
TỐI ƯU GIAO DIỆN MOBILE (CARD VIEW) CHO TRANG CHỈNH SỬA BIÊN BẢN IUU
======================================================= */
 @media (max-width: 760px) {
 /* 1. Xếp dọc các trường thông tin chung */
 .qlslts-row { flex-direction: column; align-items: flex-start; gap: 4px; margin-bottom: 16px; }
 .qlslts-row label { width: 100%; margin-bottom: 2px; color: #0073aa; }
.qlslts-input-text { width: 100%; box-sizing: border-box; }
 
 /* 2. Biến tất cả thẻ Table thành dạng Card View xếp dọc 100% */
 .qlslts-table-edit, .qlslts-table-edit tbody { display: block; width: 100%; box-sizing: border-box; border: none; }
 .qlslts-table-edit thead { display: none; } /* Ẩn tiêu đề ngang */
 
 .qlslts-table-edit tr { display: flex; flex-direction: column; width: 100%; box-sizing: border-box; border: 2px solid #0073aa; border-radius: 8px; margin-bottom: 16px; overflow: hidden; }
 .qlslts-table-edit td { display: flex; flex-direction: column; width: 100% !important; box-sizing: border-box; border: none; border-bottom: 1px dotted #ccc; padding: 10px 14px; text-align: left !important; }
 .qlslts-table-edit td:last-child { border-bottom: none; }
 
 /* 3. Định dạng riêng cho ô STT (Mục 4) thành Tiêu đề thẻ xanh */
 .qlslts-table-edit td.center { background: #0073aa; color: #fff; font-weight: bold; flex-direction: row; justify-content: space-between; font-size: 13pt; padding: 12px 14px; }
 .qlslts-table-edit td.center::before { content: "DÒNG SỐ:"; font-weight: normal; color: #eef3f8; font-size: 11pt; }

 /* 4. Bơm nhãn giả (Pseudo-label) cho các ô nhập liệu vì đã ẩn thead */
 /* Cột 2: Tên loài (ở Mục 4) hoặc Chức vụ (ở Mục 1) */
 .qlslts-table-edit td:nth-child(2)::before { content: "Tên loài thủy sản / Chức vụ:"; font-weight: bold; color: #0073aa; margin-bottom: 6px; font-size: 11pt; }
 /* Cột 3: Khai báo (chỉ có ở Mục 4) */
 .qlslts-table-edit td:nth-child(3)::before { content: "Sản lượng khai báo (kg):"; font-weight: bold; color: #0073aa; margin-bottom: 6px; font-size: 11pt; }
 /* Cột 4: Thực tế (chỉ có ở Mục 4) */
 .qlslts-table-edit td:nth-child(4)::before { content: "Sản lượng thực tế (kg):"; font-weight: bold; color: #0073aa; margin-bottom: 6px; font-size: 11pt; }

 /* Ép các ô input trong bảng bám khít lề */
 .qlslts-table-edit td input { width: 100% !important; box-sizing: border-box; padding: 8px; border: 1px solid #ccc; border-radius: 4px; font-size: 12pt; }
 }
</style>

<div class="qlslts-edit-wrap">
    <input type="hidden" name="loai_bien_ban" value="cap_cang">

    <div class="qlslts-row">
        <label>Số biên bản:</label>
        <input type="text" name="so_bien_ban" value="<?php _val_iuu('so_bien_ban'); ?>" class="qlslts-input-text" placeholder="Ví dụ: 01/2025/KT/NA-LQ">
    </div>

    <div class="qlslts-row">
        <label>Tại cảng cá:</label>
        <input type="text" name="ten_cang_ca" value="<?php _val_iuu('ten_cang_ca'); ?>" class="qlslts-input-text">
    </div>

    <div class="qlslts-row">
        <label>Thời gian:</label>
        <input type="number" name="thoi_gian_gio" value="<?php _val_iuu('thoi_gian_gio'); ?>" style="width:60px"> giờ 
        <input type="number" name="thoi_gian_phut" value="<?php _val_iuu('thoi_gian_phut'); ?>" style="width:60px"> phút, ngày 
        <input type="date" name="thoi_gian_ngay" value="<?php _val_iuu('thoi_gian_ngay'); ?>" style="width:150px">
    </div>

    <div class="qlslts-section-head">1. Đơn vị kiểm tra</div>
    <table class="qlslts-table-edit">
        <tr>
            <td width="50%">
                <strong>Người kiểm tra 1:</strong>
                <input type="text" name="nguoi_kiem_tra_1" value="<?php _val_iuu('nguoi_kiem_tra_1'); ?>" style="width:100%; margin-top:5px;">
            </td>
            <td>
                <strong>Chức vụ/Đơn vị:</strong>
                <input type="text" name="chuc_vu_don_vi_1" value="<?php _val_iuu('chuc_vu_don_vi_1'); ?>" style="width:100%; margin-top:5px;">
            </td>
        </tr>
        <tr>
            <td>
                <strong>Người kiểm tra 2:</strong>
                <input type="text" name="nguoi_kiem_tra_2" value="<?php _val_iuu('nguoi_kiem_tra_2'); ?>" style="width:100%; margin-top:5px;">
            </td>
            <td>
                <strong>Chức vụ/Đơn vị:</strong>
                <input type="text" name="chuc_vu_don_vi_2" value="<?php _val_iuu('chuc_vu_don_vi_2'); ?>" style="width:100%; margin-top:5px;">
            </td>
        </tr>
    </table>

    <div class="qlslts-section-head">2. Thông tin tàu cá</div>
    <div class="qlslts-row">
        <label>Tên tàu:</label> <input type="text" name="ten_tau" value="<?php _val_iuu('ten_tau'); ?>" class="qlslts-input-text">
        <label>Số đăng ký:</label> <input type="text" name="so_dang_ky" value="<?php _val_iuu('so_dang_ky'); ?>" class="qlslts-input-text" style="font-weight:bold; color:red;">
    </div>
    <div class="qlslts-row">
        <label>Nghề khai thác:</label> <input type="text" name="nghe_khai_thac" value="<?php _val_iuu('nghe_khai_thac'); ?>" class="qlslts-input-text">
    </div>
    <div class="qlslts-row">
        <label>Chủ tàu:</label> <input type="text" name="chu_tau" value="<?php _val_iuu('chu_tau'); ?>" class="qlslts-input-text">
        <label>Địa chỉ:</label> <input type="text" name="dia_chi_chu_tau" value="<?php _val_iuu('dia_chi_chu_tau'); ?>" class="qlslts-input-text">
    </div>
    <div class="qlslts-row">
        <label>Thuyền trưởng:</label> <input type="text" name="thuyen_truong" value="<?php _val_iuu('thuyen_truong'); ?>" class="qlslts-input-text">
        <label>Địa chỉ:</label> <input type="text" name="dia_chi_thuyen_truong" value="<?php _val_iuu('dia_chi_thuyen_truong'); ?>" class="qlslts-input-text">
    </div>

    <div class="qlslts-section-head">3. Kiểm tra hồ sơ</div>
    <div class="qlslts-row">
        <label><input type="checkbox" name="hs_bao_cao_khai_thac" value="1" <?php _chk_iuu('hs_bao_cao_khai_thac'); ?>> Có Báo cáo khai thác</label>
        <label style="margin-left:20px;"><input type="checkbox" name="hs_nhat_ky_khai_thac" value="1" <?php _chk_iuu('hs_nhat_ky_khai_thac'); ?>> Có Nhật ký khai thác</label>
    </div>

    <div class="qlslts-section-head">4. Sản lượng thủy sản bốc dỡ qua cảng</div>
    <table class="qlslts-table-edit">
        <thead>
            <tr>
                <th width="50">STT</th>
                <th>Tên loài thủy sản</th>
                <th width="200">Sản lượng khai báo (kg)</th>
                <th width="200">Sản lượng thực tế (kg)</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            // Hiển thị 8 dòng nhập liệu (theo logic save_post hiện tại)
            for($i=0; $i<8; $i++): 
                $row_ten = isset($iuu_san_luong[$i]['ten']) ? $iuu_san_luong[$i]['ten'] : '';
                $row_bc  = isset($iuu_san_luong[$i]['sl_bc']) ? $iuu_san_luong[$i]['sl_bc'] : '';
                $row_tt  = isset($iuu_san_luong[$i]['sl_tt']) ? $iuu_san_luong[$i]['sl_tt'] : '';
            ?>
            <tr>
                <td class="center"><?php echo $i+1; ?></td>
                <td><input type="text" name="iuu_ten_loai[]" value="<?php echo esc_attr($row_ten); ?>" style="width:100%"></td>
                <td><input type="text" name="iuu_sl_bc[]" value="<?php echo esc_attr($row_bc); ?>" style="width:100%; text-align:right;"></td>
                <td><input type="text" name="iuu_sl_tt[]" value="<?php echo esc_attr($row_tt); ?>" style="width:100%; text-align:right;"></td>
            </tr>
            <?php endfor; ?>
        </tbody>
    </table>

    <div class="qlslts-section-head">5. Kết luận kiểm tra</div>
    <div class="qlslts-row">
        <label>- Nhật ký/Báo cáo:</label>
        <input type="text" name="ket_luan_nhat_ky" value="<?php _val_iuu('ket_luan_nhat_ky'); ?>" class="qlslts-input-text" placeholder="Ví dụ: Ghi chép đầy đủ">
    </div>
    <div class="qlslts-row">
        <label>- Hồ sơ tàu:</label>
        <input type="text" name="ket_luan_hoso_tau" value="<?php _val_iuu('ket_luan_hoso_tau'); ?>" class="qlslts-input-text" placeholder="Ví dụ: Đầy đủ giấy tờ">
    </div>
    <div class="qlslts-row">
        <label>- Sản lượng:</label>
        <input type="text" name="ket_luan_san_luong" value="<?php _val_iuu('ket_luan_san_luong'); ?>" class="qlslts-input-text" placeholder="Ví dụ: Khớp với giám sát">
    </div>
    <div class="qlslts-row">
        <label>- Tỷ lệ chênh lệch:</label>
        <input type="text" name="ket_luan_ty_le" value="<?php _val_iuu('ket_luan_ty_le'); ?>" class="qlslts-input-text" placeholder="Ví dụ: 2.5%">
        <input type="hidden" name="ket_luan_ty_le_text" value="<?php _val_iuu('ket_luan_ty_le_text'); ?>">
    </div>
    <div class="qlslts-row" style="margin-top:10px;">
        <label>Kết luận chung:</label>
        <textarea name="ket_luan_kiem_tra" rows="3" class="qlslts-input-text" style="width:100%"><?php _val_iuu('ket_luan_kiem_tra'); ?></textarea>
    </div>

    <div class="qlslts-section-head">6. Xác nhận</div>
    <div class="qlslts-row">
        <label>Họ tên chủ tàu:</label>
        <input type="text" name="ten_chu_tau" value="<?php _val_iuu('ten_chu_tau'); ?>" class="qlslts-input-text">
        <label style="margin-left:20px;">Đại diện kiểm tra:</label>
        <input type="text" name="ten_dai_dien_kiem_tra" value="<?php _val_iuu('ten_dai_dien_kiem_tra'); ?>" class="qlslts-input-text">
    </div>
</div>
<script type="text/javascript">
jQuery(document).ready(function($) {
    function tinhToanChenhLechIUU() {
        let tongBC = 0;
        let tongTT = 0;

        $('input[name="iuu_sl_bc[]"]').each(function() {
            tongBC += parseFloat($(this).val()) || 0;
        });

        $('input[name="iuu_sl_tt[]"]').each(function() {
            tongTT += parseFloat($(this).val()) || 0;
        });

        if (tongBC > 0) {
            let chenhLechTuyetDoi = Math.abs(tongTT - tongBC);
            let phanTram = (chenhLechTuyetDoi / tongBC) * 100;
            let phanTramFixed = phanTram.toFixed(2);
            
            // 1. Chỉ điền CON SỐ vào ô tỷ lệ (để file in tự thêm dấu %)
            $('input[name="ket_luan_ty_le"]').val(phanTramFixed);

            // 2. Tạo nội dung văn bản cho file in đọc (ket_luan_ty_le_text)
            let textKq = "";
            if (phanTram <= 10) {
                textKq = "Sản lượng: Khớp với giám sát (Chênh lệch " + phanTramFixed + "%)";
            } else {
                textKq = "Sản lượng: Chênh lệch CAO (" + phanTramFixed + "%) - Cần xác minh";
            }
            
            // Điền vào cả 2 trường để đồng bộ giữa bản in và bản hiển thị
            $('input[name="ket_luan_ty_le_text"]').val(textKq);
            $('input[name="ket_luan_san_luong"]').val(textKq);
        } else {
            $('input[name="ket_luan_ty_le"]').val('');
            $('input[name="ket_luan_ty_le_text"]').val('');
            $('input[name="ket_luan_san_luong"]').val('');
        }
    }

    $(document).on('input', 'input[name="iuu_sl_bc[]"], input[name="iuu_sl_tt[]"]', function() {
        tinhToanChenhLechIUU();
    });

    tinhToanChenhLechIUU();
});
</script>