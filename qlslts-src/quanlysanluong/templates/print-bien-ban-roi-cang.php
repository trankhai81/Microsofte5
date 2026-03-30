<?php
/**
 * Template Name: In Biên bản Kiểm tra Tàu cá Rời Cảng (Mẫu 04)
 * Plugin: quanlysanluong
 *
 * MỤC TIÊU:
 * - Xác định đúng post_id trong MỌI TRƯỜNG HỢP
 * - Đọc meta đúng 100% theo dữ liệu đã lưu
 * - KHÔNG can thiệp logic lưu
 */

if ( ! defined('ABSPATH') ) {
    require_once dirname(__FILE__, 4) . '/wp-load.php';
}
/* =========================================================
 * PHẦN 1: XÁC ĐỊNH POST_ID – ROBUST & AN TOÀN
 * ========================================================= */

global $post_id;
//$post_id = 0;

/**
 * Thứ tự ưu tiên:
 * 1. ?bien_ban_id=
 * 2. ?id=
 * 3. ?post= | ?p=
 * 4. permalink/url → url_to_postid
 * 5. slug
 * 6. global $post / get_the_ID()
 */

// 1. bien_ban_id
if ( isset($_GET['bien_ban_id']) && is_numeric($_GET['bien_ban_id']) ) {
    $post_id = (int) $_GET['bien_ban_id'];
}

// 2. id
if ( ! $post_id && isset($_GET['id']) && is_numeric($_GET['id']) ) {
    $post_id = (int) $_GET['id'];
}

// 3. post | p
if ( ! $post_id && isset($_GET['post']) && is_numeric($_GET['post']) ) {
    $post_id = (int) $_GET['post'];
}
if ( ! $post_id && isset($_GET['p']) && is_numeric($_GET['p']) ) {
    $post_id = (int) $_GET['p'];
}

// 4. permalink / url
if ( ! $post_id && function_exists('url_to_postid') ) {

    if ( ! empty($_GET['roi_cang_permalink']) ) {
        $maybe = url_to_postid( esc_url_raw($_GET['roi_cang_permalink']) );
        if ( $maybe ) $post_id = (int) $maybe;
    }

    if ( ! $post_id && ! empty($_GET['roi_cang_url']) ) {
        $maybe = url_to_postid( esc_url_raw($_GET['roi_cang_url']) );
        if ( $maybe ) $post_id = (int) $maybe;
    }
}

// 5. slug
if ( ! $post_id && ! empty($_GET['slug']) ) {
    $page = get_page_by_path( sanitize_text_field($_GET['slug']) );
    if ( $page && ! is_wp_error($page) ) {
        $post_id = (int) $page->ID;
    }
}

// 6. fallback
if ( ! $post_id ) {
    if ( ! empty($post) && isset($post->ID) ) {
        $post_id = (int) $post->ID;
    } else {
        $maybe = get_the_ID();
        if ( is_numeric($maybe) ) {
            $post_id = (int) $maybe;
        }
    }
}

// Nếu vẫn không xác định được
if ( ! $post_id ) {
    echo '<div style="border:2px solid #c00;padding:12px;background:#fff8f8;color:#900;">';
    echo '<strong>Lỗi:</strong> Không xác định được Biên bản rời cảng để in.';
    echo '</div>';
    return;
}

/* =========================================================
 * PHẦN 2: CÁC HÀM HELPER ĐỌC META
 * ========================================================= */

function bb_rc_meta( $key, $default = '' ) {
    global $post_id;
    $val = get_post_meta( $post_id, $key, true );
    return ( $val !== '' && $val !== null ) ? $val : $default;
}

function bb_rc_yesno( $key ) {
    $v = bb_rc_meta($key);
    if ( $v === 'co' ) return 'Có';
    if ( $v === 'khong' ) return 'Không';
    return '';
}

function bb_rc_du_thieu( $key ) {
    $v = bb_rc_meta($key);
    if ( $v === 'du' ) return 'Đ';
    if ( $v === 'thieu' ) return 'T';
    return '';
}

function bb_rc_tick( $key ) {
    $v = bb_rc_meta($key);
    return ( $v == 1 || $v === '1' ) ? 'x' : '&nbsp;';
}
/* =========================================================
 * PHẦN 3: LẤY DỮ LIỆU BIÊN BẢN RỜI CẢNG
 * (ĐÚNG meta đã lưu trong class-qlslts-frontend.php)
 * ========================================================= */

// ===== HEADER =====
$so_bien_ban = bb_rc_meta('so_bien_ban', '.....');

// Ngày lập biên bản
$ngay_lap = bb_rc_meta('thoi_gian_ngay');
$nam = $ngay_lap ? date('Y', strtotime($ngay_lap)) : date('Y');

// Chuẩn hóa số biên bản nếu chưa có hậu tố
if ( $so_bien_ban && strpos($so_bien_ban, '/') === false ) {
    $so_bien_ban .= '/' . $nam . '/KT/NA-LQ';
}

// ===== CẢNG CÁ =====
$ten_cang_ca  = bb_rc_meta('ten_cang_ca', '');
$dia_chi_cang = bb_rc_meta('dia_chi_cang_ca', '............................................................');

// ===== THỜI GIAN =====
$gio_phut = bb_rc_meta('thoi_gian_gio_phut', '...');
$gio  = '...';
$phut = '...';

if ( strpos($gio_phut, ':') !== false ) {
    list($gio, $phut) = explode(':', $gio_phut);
}

$ngay = $ngay_lap ? date('d', strtotime($ngay_lap)) : '...';
$thang = $ngay_lap ? date('m', strtotime($ngay_lap)) : '...';

// ===== ĐƠN VỊ KIỂM TRA =====
$don_vi_kiem_tra = bb_rc_meta(
    'don_vi_kiem_tra',
    '................................................................'
);

// ===== NGƯỜI KIỂM TRA =====
$nguoi_kiem_tra_1 = bb_rc_meta(
    'nguoi_kiem_tra_1',
    '................................................'
);
$chuc_vu_1 = bb_rc_meta(
    'chuc_vu_1',
    '....................................'
);

$nguoi_kiem_tra_2 = bb_rc_meta(
    'nguoi_kiem_tra_2',
    '................................................'
);
$chuc_vu_2 = bb_rc_meta(
    'chuc_vu_2',
    '....................................'
);

$nguoi_kiem_tra_3 = bb_rc_meta(
    'nguoi_kiem_tra_3',
    '................................................'
);
$chuc_vu_3 = bb_rc_meta(
    'chuc_vu_3',
    '....................................'
);

// ===== THÔNG TIN TÀU CÁ =====
$ten_tau   = bb_rc_meta('ten_tau', '................');
$so_dang_ky = bb_rc_meta('so_dang_ky', '................');

// Chủ tàu
$ho_ten_chu_tau  = bb_rc_meta(
    'ho_ten_chu_tau',
    '........................................................'
);
$dia_chi_chu_tau = bb_rc_meta(
    'dia_chi_chu_tau',
    '........................................................'
);

// Thuyền trưởng
$ho_ten_thuyen_truong = bb_rc_meta(
    'ho_ten_thuyen_truong',
    '........................................................'
);
$dia_chi_thuyen_truong = bb_rc_meta(
    'dia_chi_thuyen_truong',
    '........................................................'
);

// ===== NGHỀ KHAI THÁC (TRƯỜNG HỢP NGHỀ KHÁC) =====
$nghe_khac_text = bb_rc_meta('nghe_khai_thac');
$display_nghe_khac = $nghe_khac_text ? $nghe_khac_text : '.....';

// ===== KẾT LUẬN =====
$ket_luan_kiem_tra = bb_rc_meta(
    'ket_luan_kiem_tra',
    '........................................................................................................................................'
);

// ===== CHỮ KÝ =====
$chu_tau_ky = bb_rc_meta('chu_tau_ky', '');
$don_vi_kiem_tra_ky = bb_rc_meta('dv_kiem_tra_ky', '');
// === ALIAS để tương thích template ===
function bb_rc_yn( $key ) {
    return bb_rc_yesno( $key );
}

function bb_rc_dt( $key ) {
    return bb_rc_du_thieu( $key );
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>In Biên bản rời cảng - <?php echo esc_html($so_dang_ky); ?></title>
<style>
    /* --- CẤU HÌNH HIỂN THỊ TRÊN MÀN HÌNH --- */
    body { 
        font-family: "Times New Roman", Times, serif; 
        font-size: 13pt; 
        line-height: 1.4;
        background: #555; 
        margin: 0; padding: 20px; 
    }

    .page { 
        width: 21cm; 
        min-height: 29.7cm; 
        margin: 0 auto; 
        background: #fff; 
        padding: 1.5cm 2cm; 
        box-sizing: border-box;
        position: relative;
    }

    /* Các class định dạng */
    .center { text-align: center; }
    .bold { font-weight: bold; }
    .italic { font-style: italic; }
    .uppercase { text-transform: uppercase; }
    
    .mau-so { float: right; font-style: italic; font-size: 11pt; margin-bottom: 0; }
    .quoc-hieu { font-weight: bold; margin: 0; font-size: 12pt; }
    .tieu-ngu { font-weight: bold; font-size: 13pt; border-bottom: 1px solid #000; display: inline-block; padding-bottom: 2px; margin-bottom: 10px; }
    
    .title { font-size: 15pt; font-weight: bold; margin: 5px 0 10px 0; text-transform: uppercase; }
    .sub-title { font-weight: bold; margin-bottom: 10px; font-size: 12pt; }
    
    .line { text-align: justify; margin-bottom: 6px; } 
    
    table { width: 100%; border-collapse: collapse; margin: 5px 0 10px 0; }
    th, td { border: 1px solid #000; padding: 4px; vertical-align: middle; }
    th { text-align: center; font-weight: bold; background-color: #fff; }
    
    .col-res { text-align: center; font-weight: bold; }
    .col-box { width: 30px; text-align: center; font-weight: bold; }
    
    .sign-table { width: 100%; margin-top: 15px; border: none !important; }
    .sign-table td { border: none !important; text-align: center; vertical-align: top; }
    .sign-space { height: 90px; }

    .print-btn-container { text-align: center; margin-top: 20px; }
    .print-btn { padding: 10px 20px; background: #2271b1; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; font-weight: bold; }

    /* --- CẤU HÌNH IN (FINAL FIT) --- */
    @media print {
        /* 1. Thiết lập khổ giấy tối ưu */
        @page {
            size: A4 portrait;
            /* Trên 1cm, Phải 1.5cm, Dưới 0.8cm, Trái 2cm */
            margin: 1cm 1.5cm 0.8cm 2cm; 
        }

        html, body {
            background-color: #ffffff !important;
            margin: 0 !important;
            padding: 0 !important;
            font-size: 11.5pt !important; /* Cỡ chữ chuẩn vừa vặn */
            line-height: 1.3 !important; /* Dãn dòng tiêu chuẩn */
            height: 100%;
            overflow: hidden !important; /* Cắt phần dư thừa nhỏ nếu có */
        }

        /* 2. Ẩn giao diện web */
        body * { visibility: hidden; }
        .print-btn-container, .no-print { display: none !important; }

        /* 3. Hiển thị trang in */
        .page, .page * { visibility: visible !important; }

        .page {
            position: absolute !important;
            left: 0 !important;
            top: 0 !important;
            width: 100% !important;
            height: auto !important;
            margin: 0 !important;
            padding: 0 !important;
            border: none !important;
            box-shadow: none !important;
            background: #fff !important;
            
            page-break-after: avoid !important;
            page-break-inside: avoid !important;
        }

        /* 4. Tinh chỉnh khoảng cách (Fine-tuning) */
        
        /* Header gọn gàng */
        .mau-so { font-size: 10pt; margin-bottom: 0; }
        .quoc-hieu { font-size: 11.5pt; margin-top: 0; }
        .tieu-ngu { font-size: 12.5pt; margin-bottom: 10px; } 
        .title { font-size: 14pt; margin: 5px 0; }
        .sub-title { margin-bottom: 5px; }

        /* Dòng nội dung: Cách nhau 5px */
        .line { margin-bottom: 5px !important; } 
        
        /* Bảng biểu: Padding 4px là vừa đẹp, không bị bí */
        table { margin: 5px 0 !important; }
        th, td { 
            padding: 4px 4px !important; 
            font-size: 11.5pt !important; 
        }
        
        /* Chữ ký: 90px đủ cho con dấu, không chiếm hết trang */
        .sign-table { margin-top: 10px !important; }
        .sign-space { height: 90px !important; } 

        /* Ép màu đen */
        * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; color: #000 !important; }
    }
</style>
</head>

<body>
<div class="page">

    <!-- HEADER -->
    <div class="mau-so">Mẫu số 04</div>
    <div class="center">
        <div class="quoc-hieu">CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</div>
        <div class="tieu-ngu">Độc lập - Tự do - Hạnh phúc</div>
    </div>

    <div class="center title uppercase">BIÊN BẢN KIỂM TRA TÀU CÁ RỜI CẢNG</div>
    <div class="center sub-title">Số: <?php echo esc_html($so_bien_ban); ?></div>

    <!-- THÔNG TIN CHUNG -->
    <div class="line">
        <span class="bold">Tên cảng cá:</span> <?php echo esc_html($ten_cang_ca); ?>;
        <span class="bold">Địa chỉ:</span> <?php echo esc_html($dia_chi_cang); ?>.
    </div>
    <div class="line">
        <span class="bold">Thời gian:</span>
        ........ giờ ........ phút, 
        ngày <?php echo esc_html($ngay); ?> tháng <?php echo esc_html($thang); ?> năm <?php echo esc_html($nam); ?>
    </div>

    <!-- 1. ĐƠN VỊ -->
    <div class="line">
        <span class="bold">1. Đơn vị kiểm tra:</span> <?php echo esc_html($don_vi_kiem_tra); ?>.
    </div>
    <div class="line">
        Người kiểm tra: <?php echo esc_html($nguoi_kiem_tra_1); ?>;
        Chức vụ: <?php echo esc_html($chuc_vu_1); ?>
    </div>
    <div class="line">
        Người kiểm tra: <?php echo esc_html($nguoi_kiem_tra_2); ?>;
        Chức vụ: <?php echo esc_html($chuc_vu_2); ?>
    </div>
    <div class="line">
        Người kiểm tra: <?php echo esc_html($nguoi_kiem_tra_3); ?>;
        Chức vụ: <?php echo esc_html($chuc_vu_3); ?>
    </div>

    <!-- 2. TÀU CÁ -->
    <div class="line">
        <span class="bold">2. Kiểm tra tàu cá:</span>
        Tên tàu: <?php echo esc_html($ten_tau); ?>;
        <span class="bold">Số đăng ký tàu:</span> <?php echo esc_html($so_dang_ky); ?>
    </div>
    <div class="line">
        Họ và tên chủ tàu: <?php echo esc_html($ho_ten_chu_tau); ?>;
        Địa chỉ: <?php echo esc_html($dia_chi_chu_tau); ?>
    </div>
    <div class="line">
        Họ và tên thuyền trưởng: <?php echo esc_html($ho_ten_thuyen_truong); ?>;
        Địa chỉ: <?php echo esc_html($dia_chi_thuyen_truong); ?>
    </div>
    <!-- 3. KIỂM TRA HỒ SƠ -->
    <div class="line">
        <span class="bold">3. Kiểm tra hồ sơ</span>
        <span class="italic">(Ghi có hoặc không vào ô tương ứng)</span>
    </div>

    <table>
        <tr>
            <td width="40%">Giấy chứng nhận đăng ký tàu cá</td>
            <td width="10%" class="col-res"><?php echo bb_rc_yn('hs_dang_ky_tau_ca'); ?></td>
            <td width="40%">Sổ danh bạ thuyền viên tàu cá</td>
            <td width="10%" class="col-res"><?php echo bb_rc_yn('hs_danh_ba_thuyen_vien'); ?></td>
        </tr>
        <tr>
            <td>Giấy chứng nhận an toàn kỹ thuật tàu cá</td>
            <td class="col-res"><?php echo bb_rc_yn('hs_an_toan_ky_thuat'); ?></td>
            <td>Văn bằng, chứng chỉ thuyền trưởng</td>
            <td class="col-res"><?php echo bb_rc_yn('hs_van_bang_thuyen_truong'); ?></td>
        </tr>
        <tr>
            <td>Giấy phép khai thác thủy sản</td>
            <td class="col-res"><?php echo bb_rc_yn('hs_giay_phep_khai_thac'); ?></td>
            <td>Văn bằng, chứng chỉ máy trưởng</td>
            <td class="col-res"><?php echo bb_rc_yn('hs_van_bang_may_truong'); ?></td>
        </tr>
        <tr>
            <td>Nhật ký khai thác thủy sản / nhật ký thu mua, chuyển tải</td>
            <td class="col-res"><?php echo bb_rc_yn('hs_nhat_ky'); ?></td>
            <td>Giấy chứng nhận ATTP theo quy định</td>
            <td class="col-res"><?php echo bb_rc_yn('hs_attp'); ?></td>
        </tr>
    </table>

    <!-- 4. KIỂM TRA THỰC TẾ -->
    <div class="line"><span class="bold">4. Kiểm tra thực tế</span></div>

    <!-- 4.1 TRANG THIẾT BỊ -->
    <div class="line">
        <span class="bold italic">4.1. Trang thiết bị trên tàu</span>
        <span class="italic">(Ghi đủ (Đ) hoặc thiếu (T) vào ô tương ứng)</span>
    </div>

    <table>
        <thead>
            <tr>
                <th width="35%">Loại trang thiết bị</th>
                <th width="15%">Diễn giải</th>
                <th width="35%">Loại trang thiết bị</th>
                <th width="15%">Diễn giải</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Trang thiết bị hàng hải</td>
                <td class="col-res"><?php echo bb_rc_dt('tt_trang_thiet_bi_hang_hai'); ?></td>
                <td>Cứu sinh, cứu hỏa</td>
                <td class="col-res"><?php echo bb_rc_dt('tt_cuu_sinh_cuu_hoa'); ?></td>
            </tr>
            <tr>
                <td>Thông tin liên lạc, tín hiệu</td>
                <td class="col-res"><?php echo bb_rc_dt('tt_thong_tin_lien_lac'); ?></td>
                <td>Giám sát hành trình</td>
                <td class="col-res"><?php echo bb_rc_dt('tt_giam_sat_hanh_trinh'); ?></td>
            </tr>
        </tbody>
    </table>

    <!-- 4.2 NGHỀ KHAI THÁC -->
    <div class="line">
        <span class="bold italic">4.2. Loại nghề khai thác thủy sản và đánh dấu tàu cá</span>
        <span class="italic">(Tích dấu “x” vào ô tương ứng)</span>
    </div>

    <table>
        <tr>
            <td width="20%">Lưới kéo</td>
            <td width="5%" class="col-box"><?php echo bb_rc_tick('nghe_luoi_keo'); ?></td>
            <td width="20%">Lưới vây</td>
            <td width="5%" class="col-box"><?php echo bb_rc_tick('nghe_luoi_vay'); ?></td>
            <td width="20%">Nghề chụp</td>
            <td width="5%" class="col-box"><?php echo bb_rc_tick('nghe_nghe_chup'); ?></td>
            <td width="20%">Nghề khác: <?php echo esc_html($display_nghe_khac); ?></td>
            <td width="5%" class="col-box"><?php echo bb_rc_tick('nghe_khac'); ?></td>
        </tr>
        <tr>
            <td>Nghề câu</td>
            <td class="col-box"><?php echo bb_rc_tick('nghe_cau'); ?></td>
            <td>Lưới rê</td>
            <td class="col-box"><?php echo bb_rc_tick('nghe_luoi_re'); ?></td>
            <td>Nghề lồng, bẫy</td>
            <td class="col-box"><?php echo bb_rc_tick('nghe_long_bay'); ?></td>
            <td>Đánh dấu tàu cá</td>
            <td class="col-box"><?php echo bb_rc_tick('nghe_danh_dau_tau_ca'); ?></td>
        </tr>
    </table>

    <!-- 4.3 THUYỀN VIÊN -->
    <div class="line">
        <span class="bold italic">4.3. Số lượng thuyền viên tàu cá:</span>
        ......... <?php echo esc_html(bb_rc_meta('so_luong_thuyen_vien')); ?> ......... người
    </div>

    <!-- 5. BÁO CÁO -->
    <div class="line">
        <span class="bold">5. Đã nộp báo cáo / nhật ký chuyến trước</span>
        <span class="italic">(Tích dấu “x” vào ô tương ứng)</span>
    </div>

    <table>
        <tr>
            <td width="40%">Báo cáo khai thác thủy sản</td>
            <td width="10%" class="col-box"><?php echo bb_rc_tick('da_nop_bao_cao_khai_thac'); ?></td>
            <td width="40%">Nhật ký khai thác / thu mua, chuyển tải</td>
            <td width="10%" class="col-box"><?php echo bb_rc_tick('da_nop_nhat_ky_thu_mua'); ?></td>
        </tr>
    </table>

    <!-- 6. KẾT LUẬN -->
    <div class="line">
        <span class="bold">6. Kết luận kiểm tra:</span>
        <?php echo esc_html($ket_luan_kiem_tra); ?>
    </div>

    <!-- CHỮ KÝ -->
    <table class="sign-table">
        <tr>
            <td width="50%">
                <div class="bold">Chủ tàu / Thuyền trưởng</div>
                <div class="italic">(Ký, ghi rõ họ và tên)</div>
                <div class="sign-space"></div>
                <div class="bold uppercase"><?php echo esc_html($chu_tau_ky); ?></div>
            </td>
            <td width="50%">
                <div class="bold">Đại diện đơn vị kiểm tra</div>
                <div class="italic">(Ký, đóng dấu xác nhận)</div>
                <div class="sign-space"></div>
                <div class="bold uppercase"><?php echo esc_html($don_vi_kiem_tra_ky); ?></div>
            </td>
        </tr>
    </table>

    <!-- NÚT IN -->
    <div class="center no-print" style="margin-top:30px;">
        <button onclick="window.print()" style="padding:10px 20px;font-weight:bold;cursor:pointer;">
            IN BIÊN BẢN
        </button>
    </div>

</div>
</body>
</html>
