<?php
/**
 * Template: templates/edit-bien-ban-roi-cang.php
 * Form sửa Biên bản Rời cảng (Mẫu 04) trong Admin
 */
if ( ! defined('ABSPATH') ) exit;

global $post;
$post_id = $post->ID;

// Helper lấy dữ liệu
// Helper lấy dữ liệu (Đã thêm kiểm tra tồn tại để tránh lỗi nghiêm trọng)
if ( ! function_exists( '_val' ) ) {
    function _val($key, $def='') { 
        global $post_id; 
        $v = get_post_meta($post_id, $key, true); 
        echo esc_attr(($v==='')?$def:$v); 
    }
}
if ( ! function_exists( '_sel' ) ) {
    function _sel($key, $val) { 
        global $post_id; 
        $v = get_post_meta($post_id, $key, true); 
        echo ($v==$val) ? 'selected' : ''; 
    }
}
if ( ! function_exists( '_chk' ) ) {
    function _chk($key) { 
        global $post_id; 
        $v = get_post_meta($post_id, $key, true); 
        echo ($v=='1') ? 'checked' : ''; 
    }
}

// Mặc định ngày hiện tại nếu chưa có
$ngay_def = get_post_meta($post_id, 'thoi_gian_ngay', true) ?: date('Y-m-d');
?>

<style>
    /* Style mô phỏng lại tờ giấy trong trang Admin để dễ nhập */
    .qlslts-edit-wrap { background: #fff; padding: 15px; border: 1px solid #ccd0d4; max-width: 100%; box-sizing: border-box; }
    .qlslts-row { display: flex; align-items: center; margin-bottom: 8px; flex-wrap: wrap; gap: 10px; }
    .qlslts-row label { font-weight: 600; color: #23282d; }
    .qlslts-input-text { padding: 5px; border: 1px solid #8c8f94; border-radius: 4px; flex: 1; }
    .qlslts-input-short { width: 100px; flex: none; }
    .qlslts-section-head { font-weight: 700; text-transform: uppercase; margin-top: 20px; margin-bottom: 10px; border-bottom: 2px solid #0073aa; padding-bottom: 5px; }
    .qlslts-table-edit { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
    .qlslts-table-edit td, .qlslts-table-edit th { border: 1px solid #8c8f94; padding: 6px; vertical-align: middle; }
    .qlslts-table-edit th { background: #f0f0f1; text-align: left; }
 .center { text-align: center; }

 /* =======================================================
CẤP CỨU GIAO DIỆN MOBILE CHO BIÊN BẢN RỜI CẢNG (MẪU 04)
======================================================= */
 @media (max-width: 760px) {
 /* 1. Đưa các trường thông tin chung về hàng dọc 100% */
 .qlslts-row { flex-direction: column; align-items: flex-start; gap: 4px; margin-bottom: 16px; }
 .qlslts-row label { width: 100%; color: #0073aa; margin-bottom: 2px; font-weight: bold; }
 .qlslts-input-text, .qlslts-input-short { width: 100% !important; box-sizing: border-box; }
 
 /* 2. Phá vỡ hoàn toàn cấu trúc Bảng, ép thành dạng Thẻ (Card) */
 .qlslts-table-edit, .qlslts-table-edit tbody, .qlslts-table-edit tr, .qlslts-table-edit td, .qlslts-table-edit th { 
 display: block !important; width: 100% !important; box-sizing: border-box; 
 }
 .qlslts-table-edit thead { display: none !important; } /* Ẩn dòng tiêu đề ngang vì đã xếp dọc */
 
/* 3. Định dạng Thẻ cho từng hàng (tr) */
 .qlslts-table-edit tr { 
 border: 2px solid #0073aa !important; 
 border-radius: 8px !important; 
 margin-bottom: 16px !important; 
 padding: 8px !important; 
 overflow: hidden;
 background: #fff;
 }
 
 /* 4. Định dạng các dòng dữ liệu (td) bên trong thẻ */
 .qlslts-table-edit td { 
 border: none !important; 
 border-bottom: 1px dotted #ccc !important; 
 padding: 10px 4px !important; 
 text-align: left !important; 
 }
 .qlslts-table-edit td:last-child { border-bottom: none !important; }
 
 /* 5. Tối ưu kích thước ô nhập liệu và checkbox bên trong bảng */
.qlslts-table-edit td select, .qlslts-table-edit td input[type="text"] { 
 width: 100% !important; margin-top: 6px; padding: 8px; border: 1px solid #8c8f94; border-radius: 4px; box-sizing: border-box; font-size: 13pt; background: #f0f5fb;
 }
 .qlslts-table-edit td label { display: flex; align-items: center; gap: 10px; font-size: 12pt; color: #23282d; }
 .qlslts-table-edit td input[type="checkbox"] { transform: scale(1.4); }
 }
</style>

<div class="qlslts-edit-wrap">
    <input type="hidden" name="loai_bien_ban" value="roi_cang">

    <div class="qlslts-row">
        <label>Số biên bản:</label>
        <input type="text" name="so_bien_ban" value="<?php _val('so_bien_ban'); ?>" class="qlslts-input-text" placeholder="...../2025/KT/NA-LQ">
    </div>
    
    <div class="qlslts-row">
        <label>Tên cảng cá:</label>
        <input type="text" name="ten_cang_ca" value="<?php _val('ten_cang_ca'); ?>" class="qlslts-input-text">
        <label>Địa chỉ:</label>
        <input type="text" name="dia_chi_cang_ca" value="<?php _val('dia_chi_cang_ca'); ?>" class="qlslts-input-text">
    </div>

    <div class="qlslts-row">
        <label>Thời gian:</label>
        <input type="number" name="thoi_gian_gio" value="<?php _val('thoi_gian_gio'); ?>" class="qlslts-input-text qlslts-input-short" placeholder="Giờ"> giờ
        <input type="number" name="thoi_gian_phut" value="<?php _val('thoi_gian_phut'); ?>" class="qlslts-input-text qlslts-input-short" placeholder="Phút"> phút, ngày
        <input type="date" name="thoi_gian_ngay" value="<?php echo esc_attr($ngay_def); ?>" class="qlslts-input-text qlslts-input-short" style="width:140px;">
    </div>

    <div class="qlslts-section-head">1. Đơn vị kiểm tra</div>
    <div class="qlslts-row">
        <input type="text" name="don_vi_kiem_tra" value="<?php _val('don_vi_kiem_tra', 'Tổ Liên ngành thanh tra, kiểm soát nghề cá tại Cảng cá Lạch Quèn'); ?>" class="qlslts-input-text" placeholder="Nhập tên đơn vị...">
    </div>
    
    <table class="qlslts-table-edit">
        <tr>
            <td width="50%"><strong>Người kiểm tra 1:</strong> <input type="text" name="nguoi_kiem_tra_1" value="<?php _val('nguoi_kiem_tra_1'); ?>" style="width:100%"></td>
            <td><strong>Chức vụ:</strong> <input type="text" name="chuc_vu_1" value="<?php _val('chuc_vu_1','Thành viên tổ IUU'); ?>" style="width:100%"></td>
        </tr>
        <tr>
            <td><strong>Người kiểm tra 2:</strong> <input type="text" name="nguoi_kiem_tra_2" value="<?php _val('nguoi_kiem_tra_2'); ?>" style="width:100%"></td>
            <td><strong>Chức vụ:</strong> <input type="text" name="chuc_vu_2" value="<?php _val('chuc_vu_2','Thành viên tổ IUU'); ?>" style="width:100%"></td>
        </tr>
        <tr>
            <td><strong>Người kiểm tra 3:</strong> <input type="text" name="nguoi_kiem_tra_3" value="<?php _val('nguoi_kiem_tra_3'); ?>" style="width:100%"></td>
            <td><strong>Chức vụ:</strong> <input type="text" name="chuc_vu_3" value="<?php _val('chuc_vu_3','Thành viên tổ IUU'); ?>" style="width:100%"></td>
        </tr>
    </table>

    <div class="qlslts-section-head">2. Kiểm tra tàu cá</div>
    <div class="qlslts-row">
        <label>Tên tàu:</label> <input type="text" name="ten_tau" value="<?php _val('ten_tau'); ?>" class="qlslts-input-text">
        <label>Số đăng ký:</label> <input type="text" name="so_dang_ky" value="<?php _val('so_dang_ky'); ?>" class="qlslts-input-text" style="font-weight:bold;">
    </div>
    <div class="qlslts-row">
        <label>Chủ tàu:</label> <input type="text" name="ho_ten_chu_tau" value="<?php _val('ho_ten_chu_tau'); ?>" class="qlslts-input-text">
        <label>Địa chỉ:</label> <input type="text" name="dia_chi_chu_tau" value="<?php _val('dia_chi_chu_tau'); ?>" class="qlslts-input-text">
    </div>
    <div class="qlslts-row">
        <label>Thuyền trưởng:</label> <input type="text" name="ho_ten_thuyen_truong" value="<?php _val('ho_ten_thuyen_truong'); ?>" class="qlslts-input-text">
        <label>Địa chỉ:</label> <input type="text" name="dia_chi_thuyen_truong" value="<?php _val('dia_chi_thuyen_truong'); ?>" class="qlslts-input-text">
    </div>

    <div class="qlslts-section-head">3. Kiểm tra hồ sơ (Ghi có / không)</div>
    <table class="qlslts-table-edit">
        <tr>
            <td>Giấy chứng nhận đăng ký tàu cá</td>
            <td class="center" width="80"><select name="hs_dang_ky_tau_ca"><option value="khong">Không</option><option value="co" <?php _sel('hs_dang_ky_tau_ca','co'); ?>>Có</option></select></td>
            <td>Sổ danh bạ thuyền viên tàu cá</td>
            <td class="center" width="80"><select name="hs_danh_ba_thuyen_vien"><option value="khong">Không</option><option value="co" <?php _sel('hs_danh_ba_thuyen_vien','co'); ?>>Có</option></select></td>
        </tr>
        <tr>
            <td>Giấy chứng nhận an toàn kỹ thuật tàu cá</td>
            <td class="center"><select name="hs_an_toan_ky_thuat"><option value="khong">Không</option><option value="co" <?php _sel('hs_an_toan_ky_thuat','co'); ?>>Có</option></select></td>
            <td>Văn bằng, chứng chỉ thuyền trưởng</td>
            <td class="center"><select name="hs_van_bang_thuyen_truong"><option value="khong">Không</option><option value="co" <?php _sel('hs_van_bang_thuyen_truong','co'); ?>>Có</option></select></td>
        </tr>
        <tr>
            <td>Giấy phép khai thác thủy sản</td>
            <td class="center"><select name="hs_giay_phep_khai_thac"><option value="khong">Không</option><option value="co" <?php _sel('hs_giay_phep_khai_thac','co'); ?>>Có</option></select></td>
            <td>Văn bằng, chứng chỉ máy trưởng</td>
            <td class="center"><select name="hs_van_bang_may_truong"><option value="khong">Không</option><option value="co" <?php _sel('hs_van_bang_may_truong','co'); ?>>Có</option></select></td>
        </tr>
        <tr>
            <td>Nhật ký khai thác / thu mua chuyến tải</td>
            <td class="center"><select name="hs_nhat_ky"><option value="khong">Không</option><option value="co" <?php _sel('hs_nhat_ky','co'); ?>>Có</option></select></td>
            <td>Giấy chứng nhận ATTP theo quy định</td>
            <td class="center"><select name="hs_attp"><option value="khong">Không</option><option value="co" <?php _sel('hs_attp','co'); ?>>Có</option></select></td>
        </tr>
    </table>

    <div class="qlslts-section-head">4. Kiểm tra thực tế</div>
    
    <div style="font-style:italic; margin-bottom:5px;">4.1. Trang thiết bị trên tàu (Ghi Đủ (Đ) hoặc Thiếu (T))</div>
    <table class="qlslts-table-edit">
        <thead>
            <tr>
                <th>Loại trang thiết bị</th>
                <th class="center" width="100">Diễn giải</th>
                <th>Loại trang thiết bị</th>
                <th class="center" width="100">Diễn giải</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Trang thiết bị hàng hải</td>
                <td class="center"><select name="tt_trang_thiet_bi_hang_hai"><option value="thieu">Thiếu (T)</option><option value="du" <?php _sel('tt_trang_thiet_bi_hang_hai','du'); ?>>Đủ (Đ)</option></select></td>
                <td>Cứu sinh, cứu hỏa</td>
                <td class="center"><select name="tt_cuu_sinh_cuu_hoa"><option value="thieu">Thiếu (T)</option><option value="du" <?php _sel('tt_cuu_sinh_cuu_hoa','du'); ?>>Đủ (Đ)</option></select></td>
            </tr>
            <tr>
                <td>Thông tin liên lạc, tín hiệu</td>
                <td class="center"><select name="tt_thong_tin_lien_lac"><option value="thieu">Thiếu (T)</option><option value="du" <?php _sel('tt_thong_tin_lien_lac','du'); ?>>Đủ (Đ)</option></select></td>
                <td>Giám sát hành trình</td>
                <td class="center"><select name="tt_giam_sat_hanh_trinh"><option value="thieu">Thiếu (T)</option><option value="du" <?php _sel('tt_giam_sat_hanh_trinh','du'); ?>>Đủ (Đ)</option></select></td>
            </tr>
        </tbody>
    </table>

    <div style="font-style:italic; margin-bottom:5px;">4.2. Loại nghề khai thác và đánh dấu tàu cá (Tích "x" vào ô tương ứng)</div>
    <table class="qlslts-table-edit">
        <tr>
            <td width="25%"><label><input type="checkbox" name="nghe_luoi_keo" value="1" <?php _chk('nghe_luoi_keo'); ?>> Lưới kéo</label></td>
            <td width="25%"><label><input type="checkbox" name="nghe_luoi_vay" value="1" <?php _chk('nghe_luoi_vay'); ?>> Lưới vây</label></td>
            <td width="25%"><label><input type="checkbox" name="nghe_nghe_chup" value="1" <?php _chk('nghe_nghe_chup'); ?>> Nghề chụp</label></td>
            <td width="25%">
                <label>Nghề khác:</label> 
                <label><input type="checkbox" name="nghe_khac" value="1" <?php _chk('nghe_khac'); ?>> (Có)</label>
                <input type="text" name="nghe_khai_thac" value="<?php _val('nghe_khai_thac'); ?>" style="width:100%; margin-top:5px;" placeholder="Ghi tên nghề...">
            </td>
        </tr>
        <tr>
            <td><label><input type="checkbox" name="nghe_cau" value="1" <?php _chk('nghe_cau'); ?>> Nghề câu</label></td>
            <td><label><input type="checkbox" name="nghe_luoi_re" value="1" <?php _chk('nghe_luoi_re'); ?>> Lưới rê</label></td>
            <td><label><input type="checkbox" name="nghe_long_bay" value="1" <?php _chk('nghe_long_bay'); ?>> Nghề lồng, bẫy</label></td>
            <td><label><input type="checkbox" name="nghe_danh_dau_tau_ca" value="1" <?php _chk('nghe_danh_dau_tau_ca'); ?>> Đánh dấu tàu cá</label></td>
        </tr>
    </table>

    <div class="qlslts-row">
        <strong>4.3. Số lượng thuyền viên tàu cá:</strong>
        <input type="number" name="so_luong_thuyen_vien" value="<?php _val('so_luong_thuyen_vien'); ?>" style="width:80px; text-align:center;"> người
    </div>

    <div class="qlslts-section-head">5. Đã nộp báo cáo / nhật ký (Tích "x" vào ô tương ứng)</div>
    <table class="qlslts-table-edit">
        <tr>
            <td><label for="da_nop_bao_cao_khai_thac">Báo cáo khai thác thủy sản</label></td>
            <td width="50" class="center"><input type="checkbox" name="da_nop_bao_cao_khai_thac" id="da_nop_bao_cao_khai_thac" value="1" <?php _chk('da_nop_bao_cao_khai_thac'); ?>></td>
            <td><label for="da_nop_nhat_ky_thu_mua">Nhật ký khai thác thủy sản / nhật ký thu mua chuyển tải</label></td>
            <td width="50" class="center"><input type="checkbox" name="da_nop_nhat_ky_thu_mua" id="da_nop_nhat_ky_thu_mua" value="1" <?php _chk('da_nop_nhat_ky_thu_mua'); ?>></td>
        </tr>
    </table>

    <div class="qlslts-section-head">6. Kết luận kiểm tra</div>
    <div class="qlslts-row">
        <textarea name="ket_luan_kiem_tra" rows="3" class="qlslts-input-text" style="width:100%" placeholder="Nhập kết luận..."><?php _val('ket_luan_kiem_tra'); ?></textarea>
    </div>
    <div style="background:#f9f9f9; padding:10px; border:1px dashed #ccc; margin-bottom:10px;">
        <label>Trạng thái hệ thống (để phân loại):</label>
        <select name="ket_luan_tinh_trang_tau">
            <option value="du_dieu_kien" <?php _sel('ket_luan_tinh_trang_tau','du_dieu_kien'); ?>>Đủ điều kiện rời cảng</option>
            <option value="khong_du_dieu_kien" <?php _sel('ket_luan_tinh_trang_tau','khong_du_dieu_kien'); ?>>Không đủ điều kiện</option>
        </select>
    </div>

    <table class="qlslts-table-edit" style="border:none;">
        <tr style="border:none;">
            <td width="50%" class="center" style="border:none;">
                <strong>Chủ tàu / Thuyền trưởng</strong><br>
                <i>(Ký, ghi rõ họ và tên)</i><br><br>
                <input type="text" name="chu_tau_ky" value="<?php _val('chu_tau_ky'); ?>" class="qlslts-input-text center" placeholder="Tên người ký">
            </td>
            <td width="50%" class="center" style="border:none;">
                <strong>Đại diện đơn vị kiểm tra</strong><br>
                <i>(Ký, đóng dấu xác nhận)</i><br><br>
                <input type="text" name="dv_kiem_tra_ky" value="<?php _val('dv_kiem_tra_ky'); ?>" class="qlslts-input-text center" placeholder="Tên người ký">
            </td>
        </tr>
    </table>
</div><?php
/**
 * Template: templates/edit-bien-ban-roi-cang.php
 * Form sửa Biên bản Rời cảng (Mẫu 04) trong Admin
 */
