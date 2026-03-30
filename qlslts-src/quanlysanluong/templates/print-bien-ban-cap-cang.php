<?php
/**
 * Template in ấn: Biên bản kiểm tra tàu cá cập cảng (Mẫu 03)
 * File: templates/print-bien-ban-cap-cang.php
 * Phiên bản tối ưu: Rút gọn để nằm trọn trong 1 trang A4.
 */
if ( ! defined('ABSPATH') ) exit;

/* 1. LẤY DỮ LIỆU TỪ DATABASE VÀ USER */
$post_id = isset($_GET['bien_ban_id']) ? intval($_GET['bien_ban_id']) : get_the_ID();
if ( ! $post_id ) {
    echo '<div style="text-align:center; padding:50px; color:red;">Lỗi: Không tìm thấy ID biên bản.</div>';
    return;
}

if ( ! function_exists('qlslts_meta_final') ) {
    function qlslts_meta_final($pid, $key, $default = '') {
        $val = get_post_meta($pid, $key, true);
        return ($val === '' || $val === false || $val === null) ? $default : trim($val);
    }
}

$current_user_id = get_current_user_id();
$user_port_id    = get_user_meta($current_user_id, 'cang_ca_id', true);
$ten_cang_user   = '...';
if ($user_port_id) {
    $term = get_term($user_port_id, 'cang_ca');
    if ($term && !is_wp_error($term)) { $ten_cang_user = $term->name; }
}
$don_vi_kt_auto = "Tổ liên ngành thanh tra, kiểm soát nghề cá tại " . $ten_cang_user;

$so_bb    = qlslts_meta_final($post_id, 'so_bien_ban');
$t_gio    = qlslts_meta_final($post_id, 'thoi_gian_gio');
$t_phut   = qlslts_meta_final($post_id, 'thoi_gian_phut');
$t_ngay   = qlslts_meta_final($post_id, 'thoi_gian_ngay');
$ngay_txt = $t_ngay ? date("d/m/Y", strtotime($t_ngay)) : '...';

$nguoi_1 = qlslts_meta_final($post_id, 'nguoi_kiem_tra_1');
$cv_1    = qlslts_meta_final($post_id, 'chuc_vu_don_vi_1');
$nguoi_2 = qlslts_meta_final($post_id, 'nguoi_kiem_tra_2');
$cv_2    = qlslts_meta_final($post_id, 'chuc_vu_don_vi_2');

$t_tau    = qlslts_meta_final($post_id, 'ten_tau');
$s_dk     = qlslts_meta_final($post_id, 'so_dang_ky');
$n_khai   = qlslts_meta_final($post_id, 'nghe_khai_thac');
$c_tau    = qlslts_meta_final($post_id, 'chu_tau');
$dc_c     = qlslts_meta_final($post_id, 'dia_chi_chu_tau');
$t_truong = qlslts_meta_final($post_id, 'thuyen_truong');

$chk_bc = (qlslts_meta_final($post_id, 'hs_bao_cao_khai_thac') == '1') ? 'X' : '';
$chk_nk = (qlslts_meta_final($post_id, 'hs_nhat_ky_khai_thac') == '1') ? 'X' : '';

$iuu_sl_raw = get_post_meta($post_id, 'iuu_san_luong', true);
$iuu_data   = is_array($iuu_sl_raw) ? $iuu_sl_raw : array();

$kl_nk  = qlslts_meta_final($post_id, 'ket_luan_nhat_ky');
$kl_hs  = qlslts_meta_final($post_id, 'ket_luan_hoso_tau');
$kl_txt = qlslts_meta_final($post_id, 'ket_luan_ty_le_text');
$kl_num = qlslts_meta_final($post_id, 'ket_luan_ty_le');

$s_chu = qlslts_meta_final($post_id, 'ten_chu_tau_ky', $t_truong);
$s_dd  = qlslts_meta_final($post_id, 'dai_dien_don_vi_ky', $nguoi_1);
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        /* --- CSS TỐI ƯU RÚT GỌN --- */
        *, *:before, *:after { box-sizing: border-box !important; }
        
        body { 
            font-family: "Times New Roman", Times, serif; 
            margin: 0; padding: 0; background: #f0f0f0; color: #000;
        }

        .print-wrap { 
            width: 210mm; 
            min-height: 297mm;
            margin: 10px auto; 
            background: #fff; 
            padding: 0.8cm 1cm 0.8cm 1.5cm; /* Giảm lề để lấy thêm không gian */
            display: flex;
            flex-direction: column;
            box-shadow: 0 0 10px rgba(0,0,0,0.3);
        }

        .text-center { text-align: center; }
        .text-upper { text-transform: uppercase; }
        .text-bold { font-weight: bold; }
        .italic { font-style: italic; }
        
        /* Giảm nhẹ cỡ chữ và giãn dòng */
        p, div, td { font-size: 12pt; line-height: 1.25; }

        .title { font-size: 15pt; font-weight: bold; margin: 5px 0; }
        
        /* Giảm khoảng cách các khối */
        .section-box { margin-bottom: 8px; }

        table { width: 100%; border-collapse: collapse; margin: 3px 0; }
        
        .data-table th, .data-table td { 
            border: 1px solid #000 !important; 
            padding: 3px 6px; /* Co hẹp padding bảng */
        }
        .data-table th { background: #f2f2f2; font-weight: bold; text-align: center; font-size: 11pt; }
        .data-table td { height: 28px; } /* Khống chế chiều cao dòng */

        .chk-square { 
            display: inline-block; width: 20px; height: 20px; border: 1.5px solid #000; 
            text-align: center; line-height: 18px; float: right; font-weight: bold; margin-right: 15px; 
        }

        .sign-table { 
            width: 100%; 
            margin-top: 15px;
        }
        .sign-table td { text-align: center; vertical-align: top; border: none !important; width: 50%; }
        .sign-name-final { font-weight: bold; text-transform: uppercase; margin-top: 55px; display: block; }

        .no-print-area { text-align: center; padding: 20px 0; background: #f0f0f0; }
        .btn-print { 
            background: #2271b1; color: #fff; border: none; padding: 12px 30px; 
            font-size: 16px; font-weight: bold; cursor: pointer; border-radius: 5px;
        }

        @media print {
            @page { 
                size: A4 portrait; 
                margin: 0 !important; /* Lề đã xử lý trong .print-wrap */
            }
            body { background: #fff !important; margin: 0 !important; padding: 0 !important; }
            .print-wrap { 
                margin: 0 !important; 
                width: 100% !important; 
                height: 297mm !important; 
                box-shadow: none !important;
                display: flex !important;
                flex-direction: column !important;
                justify-content: flex-start !important; /* Ép nội dung lên trên */
            }
            .no-print-area { display: none !important; }
        }
    </style>
</head>
<body>

<div class="print-wrap">
    
    <div class="section-box">
        <div class="text-center">
            <div class="text-bold" style="font-size: 11pt;">CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</div>
            <div class="text-bold" style="font-size: 12pt; border-bottom: 1.5px solid #000; display: inline-block; padding-bottom: 2px;">Độc lập - Tự do - Hạnh phúc</div>
        </div>
        <h1 class="title text-center" style="margin-top: 15px;">BIÊN BẢN KIỂM TRA TÀU CÁ CẬP CẢNG</h1>
        <div class="text-center italic" style="font-size: 11pt;">Số: ............ <strong><?php echo esc_html($so_bb); ?></strong> /KTCC</div>
    </div>

    <div class="section-box">
        <div style="margin-bottom: 3px;">Tên cảng cá: <strong><?php echo esc_html($ten_cang_user); ?></strong></div>
        <div style="display: flex; justify-content: space-between;">
            <span>
                Thời gian: <strong style="padding: 0 10px; border-bottom: 1px dotted #000;"><?php echo $t_gio ? esc_html($t_gio) : '..........'; ?></strong> giờ 
                <strong style="padding: 0 10px; border-bottom: 1px dotted #000;"><?php echo $t_phut ? esc_html($t_phut) : '.........'; ?></strong> phút. Ngày: <strong><?php echo esc_html($ngay_txt); ?></strong>
            </span>
        </div>
    </div>

    <div class="section-box">
        <div class="text-bold">1. Đơn vị kiểm tra: <span style="font-weight: normal;"><?php echo esc_html($don_vi_kt_auto); ?></span></div>
        <table style="margin-left: 10px;">
            <tr>
                <td style="width:120px;">Người kiểm tra:</td>
                <td class="text-upper"><strong><?php echo esc_html($nguoi_1); ?></strong></td>
                <td style="width:80px; text-align:right; padding-right:10px;">Chức vụ:</td>
                <td><strong><?php echo esc_html($cv_1); ?></strong></td>
            </tr>
            <?php if($nguoi_2 && $nguoi_2 !== '#N/A'): ?>
            <tr>
                <td>Người kiểm tra:</td><td class="text-upper"><strong><?php echo esc_html($nguoi_2); ?></strong></td>
                <td style="text-align:right; padding-right:10px;">Chức vụ:</td><td><strong><?php echo esc_html($cv_2); ?></strong></td>
            </tr>
            <?php endif; ?>
        </table>

        <div class="text-bold" style="margin-top: 5px;">2. Kiểm tra tàu cá:</div>
        <table style="margin-left: 10px;">
            <tr>
                <td style="width:80px;">Tên tàu:</td><td style="width:40%;"><?php echo esc_html($t_tau); ?></td>
                <td style="width:130px; text-align:right; padding-right:10px;">Số đăng ký tàu:</td><td class="text-bold"><strong><?php echo esc_html($s_dk); ?></strong></td>
            </tr>
        </table>
        <div style="margin-left: 10px;">Loại nghề khai thác: <span class="text-upper"><strong><?php echo esc_html($n_khai); ?></strong></span></div>
        <table style="margin-left: 10px;">
            <tr><td style="width:80px;">Chủ tàu:</td><td class="text-upper"><strong><?php echo esc_html($c_tau); ?></strong></td><td style="width:70px; text-align:right; padding-right:10px;">Địa chỉ:</td><td><?php echo esc_html($dc_c); ?></td></tr>
            <tr><td>Thuyền trưởng:</td><td class="text-upper"><strong><?php echo esc_html($t_truong); ?></strong></td><td style="text-align:right; padding-right:10px;">Địa chỉ:</td><td><?php echo esc_html($dc_c); ?></td></tr>
        </table>
    </div>

    <div class="section-box">
        <div class="text-bold">3. Kiểm tra hồ sơ:</div>
        <table style="border: 1px solid #000;">
            <tr>
                <td style="width: 50%; border-right: 1px solid #000; padding: 5px 10px;">Báo cáo khai thác thủy sản <span class="chk-square"><?php echo $chk_bc; ?></span></td>
                <td style="width: 50%; padding: 5px 10px;">Nhật ký khai thác thủy sản <span class="chk-square"><?php echo $chk_nk; ?></span></td>
            </tr>
        </table>
    </div>

    <div class="section-box">
        <div class="text-bold">4. Kiểm tra sản lượng khai thác:</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 6%;">TT</th>
                    <th style="width: 44%;">TÊN LOÀI THỦY SẢN</th>
                    <th style="width: 25%;">SL THEO BÁO CÁO (KG)</th>
                    <th style="width: 25%;">SL THỰC TẾ (KG)</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $sum_b = 0; $sum_t = 0;
                for ($k = 0; $k < 8; $k++) {
                    $item = isset($iuu_data[$k]) ? $iuu_data[$k] : null;
                    $ten = $item ? $item['ten'] : '';
                    $bc  = $item ? floatval(isset($item['sl_bc']) ? $item['sl_bc'] : 0) : 0;
                    $tt  = $item ? floatval(isset($item['sl_tt']) ? $item['sl_tt'] : 0) : 0;
                    $sum_b += $bc; $sum_t += $tt;
                    echo '<tr>';
                    echo '<td class="text-center">'.($k+1).'</td>';
                    echo '<td>'.esc_html($ten).'</td>';
                    echo '<td style="text-align:right;">'.($bc > 0 ? number_format($bc, 0, ',', '.') : '').'</td>';
                    echo '<td style="text-align:right;">'.($tt > 0 ? number_format($tt, 0, ',', '.') : '').'</td>';
                    echo '</tr>';
                }
                ?>
            </tbody>
            <tfoot>
                <tr class="text-bold" style="background: #f9f9f9;">
                    <td colspan="2" class="text-center">TỔNG CỘNG</td>
                    <td style="text-align:right;"><?php echo ($sum_b > 0) ? number_format($sum_b, 0, ',', '.') : '0'; ?></td>
                    <td style="text-align:right;"><?php echo ($sum_t > 0) ? number_format($sum_t, 0, ',', '.') : '0'; ?></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="section-box">
        <div style="display: flex; justify-content: space-between; align-items: baseline;">
            <span class="text-bold">5. Kết luận kiểm tra:</span>
            <?php if($kl_num): ?><span>(Chênh lệch: <strong><?php echo esc_html($kl_num); ?>%</strong>)</span><?php endif; ?>
        </div>
        <div style="margin-left: 15px;">
            <div>- Hồ sơ tàu cá: <?php echo $kl_hs ? esc_html($kl_hs) : '.........................................................................'; ?></div>
            <div>- Nhật ký khai thác: <?php echo $kl_nk ? esc_html($kl_nk) : '.........................................................................'; ?></div>
            <div>- Sản lượng khai thác: <?php echo $kl_txt ? esc_html($kl_txt) : '.........................................................................'; ?></div>
        </div>
    </div>

    <table class="sign-table">
        <tr>
            <td>
                <div class="text-bold">CHỦ TÀU THUYỀN TRƯỞNG</div>
                <div class="italic" style="font-size: 10pt;">(Ký, ghi rõ họ tên)</div> 
                <div class="sign-name-final"><strong><?php echo esc_html($s_chu); ?></strong></div>
            </td>
            <td>
                <div class="text-bold">ĐẠI DIỆN ĐƠN VỊ KIỂM TRA</div>
                <div class="italic" style="font-size: 10pt;">(Ký, ghi rõ họ tên)</div> 
                <div class="sign-name-final"><strong><?php echo esc_html($s_dd); ?></strong></div>
            </td>
        </tr>
    </table>

</div>

<div class="no-print-area">
    <button onclick="window.print()" class="btn-print">🖨️ XÁC NHẬN IN BIÊN BẢN</button>
</div>

</body>
</html>