<?php
/**
 * Template Name: In Giấy Ghi Chép Sản LƯỢNG (Final Fix - K/kg)
 */

if ( ! defined('ABSPATH') ) exit;

$post_id = isset($_GET['gsl_id']) ? intval($_GET['gsl_id']) : get_the_ID();
if (!function_exists('gsl_print_val')) { function gsl_print_val($pid, $key) { $val = ($pid) ? get_post_meta($pid, $key, true) : ''; return esc_html($val); } }

$port_id      = get_user_meta(get_post_field('post_author', $post_id), 'cang_ca_id', true);
$cang_ca_name = $port_id ? get_term($port_id)->name : 'LẠCH QUÈN';
$so_tau       = gsl_print_val($post_id, 'so_hieu_1'); 
$queue_token  = gsl_print_val($post_id, 'queue_token_number');
$chu_tau      = mb_strtoupper(gsl_print_val($post_id, 'chu_tau'), 'UTF-8'); 
$thoi_gian    = gsl_print_val($post_id, 'thoi_gian');
// ĐỒNG BỘ NGÀY KÝ THEO THỜI GIAN BỐC DỠ
$ngay_ky = ''; $thang_ky = ''; $nam_ky = '';
$date_parts = explode('/', $thoi_gian); // Giả định định dạng lưu là DD/MM/YYYY

if (count($date_parts) === 3) {
    $ngay_ky  = trim($date_parts[0]);
    $thang_ky = trim($date_parts[1]);
    $nam_ky   = trim($date_parts[2]);
} else {
    // Nếu không tách được từ thoi_gian thì mới lấy từ meta riêng lẻ hoặc ngày hiện tại
    $ngay_ky  = gsl_print_val($post_id, 'ngay') ?: date('d');
    $thang_ky = gsl_print_val($post_id, 'thang') ?: date('m');
    $nam_ky   = gsl_print_val($post_id, 'nam') ?: date('Y');
}
$giam_sat_1   = mb_strtoupper(gsl_print_val($post_id, 'giam_sat_1'), 'UTF-8');
$giam_sat_2   = gsl_print_val($post_id, 'giam_sat_2');
$ngay_ky      = gsl_print_val($post_id, 'ngay');
$thang_ky     = gsl_print_val($post_id, 'thang');
$nam_ky       = gsl_print_val($post_id, 'nam');
if (!$ngay_ky) { $ngay_ky = date('d'); $thang_ky = date('m'); $nam_ky = date('Y'); }

$css_url = plugins_url('assets/css/giaysanluong.css', dirname(dirname(__FILE__)) . '/qlslts.php');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=1024"> 
    <title>In Giấy Ghi Chép Sản Lượng</title>
    <link rel="stylesheet" href="<?php echo esc_url($css_url); ?>?v=<?php echo time(); ?>">
    
    <style>
        /* 1. Cấu hình lề giấy in A4 nằm ngang */
@page {
    size: A4 landscape;
    margin: 8mm;
}

@media print {
    .no-print { display: none !important; }
    body { background-color: white !important; margin: 0; padding: 0; }
    .gsl-page-container {
        width: 100% !important;
        height: 190mm !important;
        padding: 5mm !important;
        margin: 0 !important;
        box-shadow: none !important;
        display: flex;
        flex-direction: column;
    }
    .gsl-title { font-size: 16pt !important; margin-top: 5px !important; margin-bottom: 10px !important; }
    .gsl-header { margin-bottom: 5px !important; font-size: 11pt !important; }
}

/* 2. CSS Hiển thị chung và xem trước */
body { margin: 0; padding: 0; background: #eee; font-family: "Times New Roman", Times, serif; }
.gsl-page-container {
    background: white;
    width: 297mm;
    min-height: 210mm;
    margin: 10px auto;
    padding: 10mm;
    box-shadow: 0 0 10px rgba(0,0,0,0.1);
    box-sizing: border-box;
}

.gsl-header { font-weight: bold; text-align: left; line-height: 1.3; }
.gsl-underline { border-bottom: 1px solid #000; display: inline-block; padding-bottom: 1px; }
.gsl-title { text-align: center; font-weight: bold; margin-bottom: 15px; }

/* 3. BỐ CỤC DÒNG THÔNG TIN MỚI (Flexbox) */
.meta-row { 
    display: flex; 
    width: 100%; 
    align-items: flex-end; /* Căn chữ nằm trên dòng kẻ */
    margin-bottom: 5px;
    font-size: 11pt;
}

.label { font-weight: normal; white-space: nowrap; }

/* Dải dấu chấm chạy dài */
.dotted-filler {
    flex-grow: 1;
    border-bottom: 1px dotted #000;
    display: flex;
    justify-content: center; /* Đưa dữ liệu vào giữa dải dấu chấm */
    margin-left: 5px;
    height: 1.1em; /* Độ cao để khớp dòng */
    position: relative;
}

/* Dữ liệu nằm đè lên dấu chấm */
.value-inline {
    font-weight: bold;
    padding: 0 10px;
    background: white; /* Che dấu chấm bên dưới chữ */
    position: relative;
    top: 5px; /* Điều chỉnh để chữ nằm sát vạch kẻ */
}

/* Khu vực "Tàu cá số" nằm bên phải dòng 1 */
.vessel-right {
    display: flex;
    align-items: flex-end;
    padding-left: 20px;
    white-space: nowrap;
}
.vessel-right .value {
    font-weight: bold;
    border-bottom: 1px dotted #000;
    padding: 0 10px;
}

/* 4. CSS Bảng sản lượng và Chữ ký */
.gsl-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
.gsl-table th, .gsl-table td { border: 1px solid #000; text-align: center; padding: 4px 2px; font-size: 10pt; }
.gsl-sign { display: flex; justify-content: space-between; margin-top: 15px; }
.gsl-sign .left, .gsl-sign .right { width: 45%; text-align: center; }
.sign-title { font-weight: bold; font-size: 11pt; }
.sign-name { 
    font-weight: bold; 
    text-decoration: underline; 
    margin-top: 65px; /* Đồng bộ lên 65px */
    font-size: 11pt; 
}
.date-line { font-style: italic; margin-bottom: 5px; }
    </style>
</head>
<body>
<div class="gsl-page-container">
<div class="no-print" style="text-align:center; padding: 15px; background: #f0f0f1; border-bottom: 1px solid #ccc;">
    <button class="btn-print" onclick="window.print();">🖨️ IN PHIẾU NGAY</button>
</div>

<div class="gsl-header">
    <div>BQL CẢNG CÁ NGHỆ AN</div>
    <div><span class="gsl-underline"><?php echo esc_html(mb_strtoupper($cang_ca_name, 'UTF-8')); ?></span></div>
</div>

<h1 class="gsl-title">GIẤY GHI CHÉP SẢN LƯỢNG BỐC DỠ QUA CẢNG</h1>

<div class="gsl-info">
    <?php if ( ! empty($queue_token) ) : ?>
    <div class="meta-row">
        <span class="label">- Số thứ tự làm thủ tục:</span>
        <div class="dotted-filler">
            <span class="value-inline"><?php echo esc_html($queue_token); ?></span>
        </div>
    </div>
    <?php endif; ?>

    <div class="meta-row">
        <span class="label">- Họ và tên chủ tàu/thuyền trưởng:</span>
        <div class="dotted-filler">
            <span class="value-inline"><?php echo $chu_tau; ?></span>
        </div>
        <div class="vessel-right">
            <span class="label">- Tàu cá số:</span>
            <span class="vessel-no" style="font-weight:bold; border-bottom: 1px dotted #000; padding: 0 5px; min-width: 80px; text-align: center;">
                <?php echo $so_tau; ?>
            </span>
        </div>
    </div>

    <div class="meta-row">
        <span class="label">- Thời gian bốc dỡ thủy sản:</span>
        <div class="dotted-filler">
            <span class="value-inline"><?php echo $thoi_gian; ?></span>
        </div>
    </div>

    <div class="meta-row">
        <span class="label">- Họ và tên cán bộ giám sát 1:</span>
        <div class="dotted-filler">
            <span class="value-inline"><?php echo $giam_sat_1; ?></span>
        </div>
    </div>

    <div class="meta-row">
        <span class="label">- Họ và tên cán bộ giám sát 2:</span>
        <div class="dotted-filler">
            <span class="value-inline"><?php echo $giam_sat_2; ?></span>
        </div>
    </div>
</div>

<?php $species_config = get_option('qlslts_species_config', []); ?>
<table class="gsl-table">
    <thead>
        <tr><th colspan="7">TÊN CÁC LOÀI THỦY SẢN</th></tr>
        <tr>
            <?php for($i=1; $i<=7; $i++): 
    $ten_loai = gsl_print_val($post_id, "ten_loai_$i");
    if($ten_loai) $ten_loai = mb_strtoupper($ten_loai, 'UTF-8');
?>
<th style="width: 14.2%; vertical-align: middle; padding: 3px !important; min-height: 45px;">
    <div style="font-size: 8pt; font-weight: normal; color: #555;">LOÀI</div>
    <div style="font-size: 10.5pt; font-weight: bold; line-height: 1.1;">
        <?php 
        $raw_name = gsl_print_val($post_id, "ten_loai_$i");
        if (!empty($raw_name)) {
            // 1. In tên tiếng Việt in hoa
            echo esc_html(mb_strtoupper($raw_name, 'UTF-8'));
            
            // 2. Tìm tên khoa học trong cấu hình để in nghiêng bên dưới
            foreach ($species_config as $s) {
                if ($s['name'] === $raw_name && !empty($s['scientific_name'])) {
                    echo '<div style="font-size: 8.5pt; font-style: italic; font-weight: normal; text-transform: none; margin-top: 2px;">(' . esc_html($s['scientific_name']) . ')</div>';
                    break;
                }
            }
        } else {
            echo '..........';
        }
        ?>
    </div>
</th>
<?php endfor; ?>
        </tr>
    </thead>
    
    <tfoot>
        <?php 
        $grand_total = 0; // Bắt đầu tính tổng từ 0
        $species_config = get_option('qlslts_species_config', []); 
        ?>
        
        <tr style="font-weight: bold; background-color: #f9f9f9;">
            <?php 
            for($c=1; $c<=7; $c++): 
                // 1. Lấy số kg của từng cột
                $col_raw = gsl_print_val($post_id, "kl_1_$c");
                $col_total = (float) filter_var($col_raw, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
                
                // CỘNG DỒN ĐỂ RA TỔNG TOÀN TÀU
                $grand_total += $col_total; 

                // 2. Lấy quy cách khay để chia
                $s_name = gsl_print_val($post_id, "ten_loai_$c");
                $q_cach = 0;
                if (!empty($species_config)) {
                    foreach ($species_config as $spec) {
                        if ($spec['name'] === $s_name) {
                            $q_cach = (float)$spec['weight'];
                            break;
                        }
                    }
                }
            ?>
            <td style="padding: 10px 2px; border: 1px solid #000; text-align: center; vertical-align: middle; font-size: 9.5pt; height: 40px;">
                <?php 
                if ($col_total > 0) {
                    if ($q_cach > 0) {
                        $s_khay = floor($col_total / $q_cach);
                        $s_le   = round($col_total - ($s_khay * $q_cach), 1);
                        
                        if ($s_le > 0) {
                            // Hiển thị: (10K x 15kg) + 5kg = 155kg
                            echo "(" . $s_khay . "K x " . $q_cach . "kg) + " . $s_le . "kg = " . number_format($col_total, 0, ',', '.') . "kg";
                        } else {
                            // Hiển thị: 10K x 15kg = 150kg
                            echo $s_khay . "K x " . $q_cach . "kg = " . number_format($col_total, 0, ',', '.') . "kg";
                        }
                    } else {
                        echo number_format($col_total, 0, ',', '.') . "kg";
                    }
                }
                ?>
            </td>
            <?php endfor; ?>
        </tr>

        <tr style="font-weight: bold; background-color: #f2f2f2;">
            <td colspan="5" style="text-align: right; padding-right: 15px; height: 40px; font-size: 11pt;">
                TỔNG SẢN LƯỢNG TOÀN BỘ (kg):
            </td>
            <td colspan="2" style="font-size: 14pt; color: #000; text-align: center; border: 1px solid #000;">
                <?php echo ($grand_total > 0) ? number_format($grand_total, 0, ',', '.') . ' kg' : '0 kg'; ?>
            </td>
        </tr>
    </tfoot>
</table>

<div class="gsl-sign">
    <div class="left"><strong class="sign-title">ĐẠI DIỆN TÀU CÁ</strong><div class="sign-name"><?php echo $chu_tau; ?></div></div>
    <div class="right">
        <div class="date-line"><?php echo str_replace('CẢNG CÁ ', '', $cang_ca_name); ?>, ngày <?php echo $ngay_ky; ?> tháng <?php echo $thang_ky; ?> năm <?php echo $nam_ky; ?></div>
        <strong class="sign-title">ĐẠI DIỆN CẢNG CÁ</strong><div class="sign-name"><?php echo $giam_sat_1; ?></div>
    </div>
</div>
</div>
</body>
</html>