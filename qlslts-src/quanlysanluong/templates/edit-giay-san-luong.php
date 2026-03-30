<?php
/**
 * Template: templates/edit-giay-san-luong.php
 * Bản sửa lỗi: Ép hiển thị Card trên Mobile (782px)
 */
if ( ! defined('ABSPATH') ) exit;

global $post;
$post_id = $post->ID;

// Lấy thông tin chung
$chu_tau    = get_post_meta($post_id, 'chu_tau', true);
$so_hieu_1  = get_post_meta($post_id, 'so_hieu_1', true);
$thoi_gian  = get_post_meta($post_id, 'thoi_gian', true);
$ngay       = get_post_meta($post_id, 'ngay', true);
$thang      = get_post_meta($post_id, 'thang', true);
$nam        = get_post_meta($post_id, 'nam', true);
$giam_sat_1 = get_post_meta($post_id, 'giam_sat_1', true);
$giam_sat_2 = get_post_meta($post_id, 'giam_sat_2', true);
$species_config = get_option('qlslts_species_config', []); // Lấy danh sách loài từ cấu hình
?>

<style>
    /* CSS CƠ BẢN */
    .gsl-wrapper { background: #f0f0f1; padding: 10px; border-radius: 4px; }
    .gsl-input { width: 100%; border: 1px solid #8c8f94; border-radius: 4px; padding: 10px; font-size: 16px !important; box-sizing: border-box; }
    
    /* GIAO DIỆN THÔNG TIN CHUNG */
    .gsl-info-section { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 15px; margin-bottom: 20px; }
    .gsl-box { background: #fff; padding: 15px; border: 1px solid #ccd0d4; border-radius: 4px; }
    .gsl-box label { display: block; font-weight: 600; margin-bottom: 8px; }

    /* MẶC ĐỊNH: HIỆN BẢNG (DESKTOP), ẨN CARD */
    .gsl-desktop-view { display: block !important; }
    .gsl-mobile-view { display: none !important; }

    .gsl-table { width: 100%; border-collapse: collapse; background: #fff; }
    .gsl-table th, .gsl-table td { border: 1px solid #ccd0d4; padding: 8px; text-align: center; }
    .gsl-table thead th { background: #f0f0f1; }

    /* --- GIAO DIỆN KHI Ở TRÊN MOBILE (DƯỚI 782PX) --- */
    @media screen and (max-width: 782px) {
        /* ẨN BẢNG, HIỆN CARD */
        .gsl-desktop-view { display: none !important; }
        .gsl-mobile-view { display: block !important; }
        
        .gsl-card { 
            background: #fff; 
            border: 1px solid #2271b1; 
            border-radius: 8px; 
            margin-bottom: 20px; 
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .gsl-card-header { 
            background: #2271b1; 
            color: #fff; 
            padding: 12px; 
            font-weight: bold; 
            border-radius: 7px 7px 0 0; 
            font-size: 14px;
        }
        .gsl-card-body { padding: 15px; }
        .gsl-grid-inputs { 
            display: grid; 
            grid-template-columns: 1fr 1fr; /* Chia đôi để nhập Kg */
            gap: 12px; 
            margin-top: 10px;
        }
        .input-label { font-size: 12px; color: #50575e; margin-bottom: 4px; display: block; }
    }
</style>

<div class="gsl-wrapper">
    <div class="gsl-info-section">
        <div class="gsl-box">
            <label>👤 Chủ tàu / Thuyền trưởng</label>
            <input type="text" name="chu_tau" value="<?php echo esc_attr($chu_tau); ?>" class="gsl-input">
            
            <label style="margin-top:15px;">🚢 Số hiệu tàu</label>
            <div style="display: flex; align-items: center; gap: 8px;">
                <strong>NA -</strong>
                <input type="text" name="so_hieu_1" value="<?php echo esc_attr($so_hieu_1); ?>" class="gsl-input" style="text-align: center; font-weight: bold; width: 100px;">
                <strong>- TS</strong>
            </div>
        </div>

        <div class="gsl-box">
            <label>📅 Ngày bốc dỡ</label>
            <div style="display: flex; gap: 8px; margin-bottom: 10px;">
                <input type="number" name="ngay" value="<?php echo esc_attr($ngay); ?>" placeholder="N" class="gsl-input">
                <input type="number" name="thang" value="<?php echo esc_attr($thang); ?>" placeholder="T" class="gsl-input">
                <input type="number" name="nam" value="<?php echo esc_attr($nam); ?>" placeholder="Năm" class="gsl-input">
            </div>
            <label>⏰ Giờ bốc dỡ</label>
            <input type="text" name="thoi_gian" value="<?php echo esc_attr($thoi_gian); ?>" class="gsl-input" placeholder="Ví dụ: 08 giờ 30 phút">
        </div>

        <div class="gsl-box">
            <label>👮 Cán bộ thực hiện</label>
            <input type="text" name="giam_sat_1" value="<?php echo esc_attr($giam_sat_1); ?>" class="gsl-input" placeholder="Cán bộ 1" style="margin-bottom:8px;">
            <input type="text" name="giam_sat_2" value="<?php echo esc_attr($giam_sat_2); ?>" class="gsl-input" placeholder="Cán bộ 2">
        </div>
    </div>

    <hr style="border: 0; border-top: 1px solid #ccd0d4; margin: 25px 0;">
    <h3 style="text-align: center; color: #1d2327;">📊 CHI TIẾT SẢN LƯỢNG (KG)</h3>

    <div class="gsl-desktop-view">
        <table class="gsl-table">
            <thead>
                <tr>
                    <th style="width: 70px;">Lần cân</th>
                    <?php for ($i = 1; $i <= 7; $i++): $ten = get_post_meta($post_id, "ten_loai_$i", true); ?>
                        <th style="padding: 0;">
    <select name="ten_loai_<?php echo $i; ?>" style="width:100%; font-weight:bold; border:none; text-align:center; height: 100%; background: transparent;">
        <option value="">-- Chọn loài --</option>
        <?php 
        $is_legacy = true; // Giả định là dữ liệu cũ
        if (!empty($species_config)) {
            foreach ($species_config as $spec) {
                $selected = ($ten === $spec['name']) ? 'selected' : '';
                if ($selected) $is_legacy = false; // Tìm thấy trong cấu hình thì không phải dữ liệu cũ
                
                $label = esc_html($spec['name']);
                if (!empty($spec['scientific_name'])) $label .= ' (' . esc_html($spec['scientific_name']) . ')';
                
                echo '<option value="'.esc_attr($spec['name']).'" '.$selected.'>'.$label.'</option>';
            }
        }
        // Nếu tên loài đã lưu không có trong danh sách cấu hình, hiện nó dưới dạng "Dữ liệu cũ"
        if (!empty($ten) && $is_legacy) {
            echo '<option value="'.esc_attr($ten).'" selected>'.esc_html($ten).' (Dữ liệu cũ)</option>';
        }
        ?>
    </select>
</th>
                    <?php endfor; ?>
                </tr>
            </thead>
            <tbody>
                <?php for ($r = 1; $r <= 4; $r++): ?>
                    <tr>
                        <td style="background:#f0f0f1;"><strong># <?php echo $r; ?></strong></td>
                        <?php for ($c = 1; $c <= 7; $c++): $key = "kl_{$r}_{$c}"; $val = get_post_meta($post_id, $key, true); ?>
                            <td><input type="text" name="<?php echo $key; ?>" value="<?php echo esc_attr($val); ?>" style="width:100%; text-align:center;"></td>
                        <?php endfor; ?>
                    </tr>
                <?php endfor; ?>
            </tbody>
        </table>
    </div>

    <div class="gsl-mobile-view">
        <?php for ($i = 1; $i <= 7; $i++): $ten = get_post_meta($post_id, "ten_loai_$i", true); ?>
            <div class="gsl-card">
                <div class="gsl-card-header">
                    📦 LOÀI THỦY SẢN SỐ <?php echo $i; ?>
                </div>
                <div class="gsl-card-body">
                    <label class="input-label">Tên loài thủy sản:</label>
                    <select name="ten_loai_<?php echo $i; ?>" class="gsl-input" style="background: #fff8e5; border-color: #ffb900;">
    <option value="">-- Chọn loài --</option>
    <?php 
    $is_legacy_mb = true;
    if (!empty($species_config)) {
        foreach ($species_config as $spec) {
            $selected = ($ten === $spec['name']) ? 'selected' : '';
            if ($selected) $is_legacy_mb = false;
            $label = esc_html($spec['name']) . (!empty($spec['scientific_name']) ? ' (' . esc_html($spec['scientific_name']) . ')' : '');
            echo '<option value="'.esc_attr($spec['name']).'" '.$selected.'>'.$label.'</option>';
        }
    }
    if (!empty($ten) && $is_legacy_mb) {
        echo '<option value="'.esc_attr($ten).'" selected>'.esc_html($ten).' (Dữ liệu cũ)</option>';
    }
    ?>
</select>
                    
                    <div class="gsl-grid-inputs">
                        <?php for ($r = 1; $r <= 4; $r++): $key_kl = "kl_{$r}_{$i}"; $val_kl = get_post_meta($post_id, $key_kl, true); ?>
                            <div>
                                <label class="input-label">Lần cân <?php echo $r; ?> (kg):</label>
                                <input type="text" name="<?php echo $key_kl; ?>" value="<?php echo esc_attr($val_kl); ?>" class="gsl-input" placeholder="Số kg">
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>
        <?php endfor; ?>
    </div>
</div>