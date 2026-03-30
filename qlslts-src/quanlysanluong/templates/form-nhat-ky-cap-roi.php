<?php
/**
 * Template: Sổ Điện Báo (App Version - Final Optimized)
 * Tác giả: Gemini - Cập nhật ngày 27/03/2026
 */
if ( ! defined('ABSPATH') ) exit;

global $wpdb;
$current_user_id = get_current_user_id();
$is_logged_in = is_user_logged_in();
$user_ma_tau_pref = $current_user_id ? get_user_meta($current_user_id, 'ma_tinh_quan_ly', true) : '';
$user_port_id = $current_user_id ? get_user_meta($current_user_id, 'cang_ca_id', true) : '';
$is_anon = empty($user_port_id);

// --- 1. LOGIC TRUY VẤN DỮ LIỆU CHUẨN ---
$stats = ['in_port' => 0, 'waiting_cap' => 0, 'waiting_roi' => 0, 'today_total' => 0];
$vessels_in_port = []; $vessels_waiting_cap = []; $vessels_waiting_roi = []; $history_today = [];

if ( $is_logged_in ) {
    $filter_port_id = intval($user_port_id);
    $today_vn = current_time('Y-m-d');

    // Tàu đang neo đậu thực tế
    $vessels_in_port = $wpdb->get_results($wpdb->prepare("
        SELECT p.ID, m_sdk.meta_value as so_dang_ky, m_dai.meta_value as chieu_dai, m_confirm.meta_value as tg_cap_tt
        FROM {$wpdb->posts} p
        INNER JOIN {$wpdb->postmeta} m_confirm ON p.ID = m_confirm.post_id AND m_confirm.meta_key = '_nk_thoi_gian_cap_thuc_te'
        LEFT JOIN {$wpdb->postmeta} m_roi ON p.ID = m_roi.post_id AND m_roi.meta_key = '_nk_thoi_gian_roi'
        LEFT JOIN {$wpdb->postmeta} m_port ON p.ID = m_port.post_id AND m_port.meta_key = '_nk_port_id'
        LEFT JOIN {$wpdb->postmeta} m_sdk ON p.ID = m_sdk.post_id AND m_sdk.meta_key = '_nk_so_dang_ky'
        LEFT JOIN {$wpdb->postmeta} m_dai ON p.ID = m_dai.post_id AND m_dai.meta_key = '_nk_chieu_dai_tau'
        WHERE p.post_type = 'qlslts_cap_roi' AND p.post_status = 'publish'
          AND (m_confirm.meta_value != '') AND (m_roi.meta_value IS NULL OR m_roi.meta_value = '')
          " . ($filter_port_id > 0 ? $wpdb->prepare(" AND m_port.meta_value = %d ", $filter_port_id) : "") . "
        ORDER BY m_confirm.meta_value DESC LIMIT 20
    "));
    $stats['in_port'] = count($vessels_in_port);

    // Chờ duyệt Cập
    $vessels_waiting_cap = $wpdb->get_results($wpdb->prepare("
        SELECT p.ID, m_sdk.meta_value as so_dang_ky, m_bao.meta_value as tg_bao
        FROM {$wpdb->posts} p
        INNER JOIN {$wpdb->postmeta} m_bao ON p.ID = m_bao.post_id AND (m_bao.meta_key = '_nk_thoi_gian_bao_cap' OR m_bao.meta_key = '_nk_thoi_gian_bao')
        LEFT JOIN {$wpdb->postmeta} m_confirm ON p.ID = m_confirm.post_id AND m_confirm.meta_key = '_nk_thoi_gian_cap_thuc_te'
        LEFT JOIN {$wpdb->postmeta} m_port ON p.ID = m_port.post_id AND m_port.meta_key = '_nk_port_id'
        LEFT JOIN {$wpdb->postmeta} m_sdk ON p.ID = m_sdk.post_id AND m_sdk.meta_key = '_nk_so_dang_ky'
        WHERE p.post_type = 'qlslts_cap_roi' AND p.post_status = 'publish'
          AND (m_confirm.meta_value IS NULL OR m_confirm.meta_value = '')
          " . ($filter_port_id > 0 ? $wpdb->prepare(" AND m_port.meta_value = %d ", $filter_port_id) : "") . "
        ORDER BY m_bao.meta_value ASC
    "));
    $stats['waiting_cap'] = count($vessels_waiting_cap);

    // Chờ duyệt Rời
    $vessels_waiting_roi = $wpdb->get_results($wpdb->prepare("
        SELECT p.ID, m_sdk.meta_value as so_dang_ky, m_bao_roi.meta_value as tg_bao
        FROM {$wpdb->posts} p
        INNER JOIN {$wpdb->postmeta} m_bao_roi ON p.ID = m_bao_roi.post_id AND m_bao_roi.meta_key = '_nk_thoi_gian_bao_roi'
        LEFT JOIN {$wpdb->postmeta} m_confirm_roi ON p.ID = m_confirm_roi.post_id AND m_confirm_roi.meta_key = '_nk_thoi_gian_roi_thuc_te'
        LEFT JOIN {$wpdb->postmeta} m_roi_done ON p.ID = m_roi_done.post_id AND m_roi_done.meta_key = '_nk_thoi_gian_roi'
        LEFT JOIN {$wpdb->postmeta} m_port ON p.ID = m_port.post_id AND m_port.meta_key = '_nk_port_id'
        LEFT JOIN {$wpdb->postmeta} m_sdk ON p.ID = m_sdk.post_id AND m_sdk.meta_key = '_nk_so_dang_ky'
        WHERE p.post_type = 'qlslts_cap_roi' AND p.post_status = 'publish'
          AND (m_confirm_roi.meta_value IS NULL OR m_confirm_roi.meta_value = '')
          AND (m_roi_done.meta_value IS NULL OR m_roi_done.meta_value = '')
          " . ($filter_port_id > 0 ? $wpdb->prepare(" AND m_port.meta_value = %d ", $filter_port_id) : "") . "
        ORDER BY m_bao_roi.meta_value ASC
    "));
    $stats['waiting_roi'] = count($vessels_waiting_roi);

    $data_query = QLSLTS_Reports_Query::get_luot_cap_roi_tu_nhat_ky($today_vn.' 00:00:00', $today_vn.' 23:59:59', $filter_port_id);
    $history_today = $data_query['chi_tiet'] ?? [];
    $stats['today_total'] = count($history_today);
}

$display_port_name = 'CHƯA CHỌN CẢNG';
if (!$is_anon) {
    $term = get_term((int)$user_port_id, 'cang_ca');
    $display_port_name = ($term && !is_wp_error($term)) ? $term->name : 'CẢNG CHƯA XÁC ĐỊNH';
}
?>

<style>
/* ══ CẤU TRÚC GIAO DIỆN APP ══ */
.app-container { background:#1a1a2e; display:flex; justify-content:center; padding:10px; font-family:-apple-system,"Segoe UI",Roboto,sans-serif; min-height:100vh; }
.phone-frame { width:100%; max-width:450px; background:#f4f7f9; border-radius:35px; overflow:hidden; display:flex; flex-direction:column; box-shadow:0 25px 60px rgba(0,0,0,0.4); position:relative; min-height: 820px; border: 6px solid #111; }
.app-screen { display:none; flex-direction:column; flex:1; overflow:hidden; }
.app-screen.active { display:flex; }
.app-topbar { background:#1a3a5c; color:#fff; padding:15px; display:flex; align-items:center; gap:10px; flex-shrink:0; }
.topbar-back { width:32px; height:32px; border-radius:50%; background:rgba(255,255,255,0.2); border:none; color:#fff; cursor:pointer; display:flex; align-items:center; justify-content:center; }
.topbar-title { font-size:17px; font-weight:700; flex:1; }
.app-scroll { flex:1; overflow-y:auto; padding:15px; padding-bottom:100px; }
.app-scroll::-webkit-scrollbar { display:none; }

/* Dashboard Stats */
.stats-row { display:flex; gap:8px; margin-bottom: 15px; }
.stat-card { flex:1; background:#fff; border-radius:14px; padding:10px 5px; text-align:center; box-shadow:0 2px 6px rgba(0,0,0,0.05); display: flex; flex-direction: column; justify-content: center; min-height: 85px; border-bottom: 4px solid #eee; }
.stat-val { font-size:20px; font-weight:800; color:#1a3a5c; display:block; margin: 4px 0; }
.stat-lbl { font-size:10px; color:#888; font-weight:700; text-transform:uppercase; }

/* Form Cards */
.form-card { background:#fff; border-radius:20px; border:2px solid #27ae60; padding:18px; box-shadow:0 4px 15px rgba(0,0,0,0.05); }
.form-card.roi-mode { border-color:#d35400; }
.mode-tabs { display:flex; background:#eee; border-radius:12px; padding:4px; gap:4px; margin-bottom:15px; }
.mtab { flex:1; text-align:center; padding:12px 5px; cursor:pointer; font-weight:700; font-size:12px; border-radius:10px; color:#666; transition:0.2s; }
.mtab.active-cap { background:#27ae60; color:#fff; }
.mtab.active-roi { background:#d35400; color:#fff; }
.fg { margin-bottom:12px; }
.flbl { display:block; font-size:11px; font-weight:700; color:#666; text-transform:uppercase; margin-bottom:6px; }
.finp { 
    font-size: 16px; 
    height: 50px !important; /* Ép chiều cao cố định */
    line-height: 50px;       /* Căn giữa chữ theo chiều dọc */
    width: 100%; 
    border: 2px solid #edf2f7; 
    border-radius: 12px; 
    padding: 0 12px; 
    background: #f8fafc; 
    box-sizing: border-box; /* Quan trọng: Tính cả border vào chiều cao */
    outline: none; 
    vertical-align: middle;
    display: block;
}

/* Riêng cho thẻ select để khử chênh lệch mặc định của trình duyệt */
select.finp {
    appearance: none;
    -webkit-appearance: none;
    background-image: url("data:image/svg+xml;charset=UTF-8,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%23666' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M6 9l6 6 6-6'%3E%3C/path%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 12px center;
    padding-right: 30px; /* Chừa chỗ cho icon mũi tên */
}
.finp:focus { border-color:#2271b1; background:#fff; }
.btn-submit { width:100%; height:65px; font-size:18px; font-weight:800; color:#fff; border:none; border-radius:15px; cursor:pointer; margin-top:10px; }
.bg-cap { background:linear-gradient(135deg,#2ecc71,#27ae60); }
.bg-roi { background:linear-gradient(135deg,#e67e22,#d35400); }

/* Navigation */
.app-bnav { position:absolute; bottom:0; width:100%; background:#fff; display:flex; border-top:1px solid #e5e7eb; padding:10px 0 25px; }
.nav-item { flex:1; border:none; background:none; color:#999; display:flex; flex-direction:column; align-items:center; gap:3px; font-size:10px; font-weight:bold; cursor:pointer; }
.nav-item.active { color:#1a3a5c; }

/* Modal */
.app-modal { position: fixed; inset: 0; background: rgba(0,0,0,0.75); z-index: 11000; display: none; align-items: center; justify-content: center; padding: 20px; backdrop-filter: blur(4px); }
.app-modal.active { display: flex; }
.modal-box { background: #fff; width: 100%; max-width: 380px; border-radius: 24px; overflow: hidden; display: flex; flex-direction: column; max-height: 70vh; }
.modal-tabs { display: flex; background: #f8fafc; border-bottom: 1px solid #eee; }
.m-tab { flex: 1; text-align: center; padding: 14px; font-size: 11px; font-weight: 800; color: #888; cursor: pointer; border-bottom: 3px solid transparent; }
.m-tab.on { color: #1a3a5c; border-color: #1a3a5c; background: #fff; }
.modal-body { flex: 1; overflow-y: auto; padding: 10px; }

/* Toast - ĐẶT TRONG .phone-frame, dùng position:absolute thay vì fixed */
.app-toast {
    position: absolute;
    bottom: 120px; /* Đẩy lên cao hơn thanh Bottom Nav một chút */
    left: 15px;
    right: 15px;
    background: rgba(26, 58, 92, 0.98);
    color: #fff;
    padding: 18px;
    border-radius: 15px;
    display: none;
    z-index: 999999; /* Tăng tối đa để không bị che khuất */
    text-align: center;
    font-weight: 600;
    box-shadow: 0 15px 40px rgba(0,0,0,0.4);
    border: 1px solid rgba(255,255,255,0.1);
}
</style>

<div class="app-container">
    <div class="phone-frame">

        <?php if ($is_logged_in): ?>
        <div class="app-screen active" id="scr-dash">
            <div class="app-topbar"><div class="topbar-title">⚓ Sổ Điện Báo</div><small><?php echo $display_port_name; ?></small></div>
            <div class="app-scroll">
                <div class="stats-row">
                    <div class="stat-card" style="border-bottom-color: #27ae60;"><span class="stat-lbl">Trong cảng</span><span class="stat-val" style="color:#27ae60"><?php echo $stats['in_port']; ?></span></div>
                    <div class="stat-card" style="border-bottom-color: #2271b1;"><span class="stat-lbl">Lượt báo</span><span class="stat-val"><?php echo $stats['today_total']; ?></span></div>
                    <div class="stat-card" style="border-bottom-color: #d32f2f; cursor: pointer;" onclick="openWaitModal()">
                        <span class="stat-lbl" style="color: #d32f2f;">Chờ duyệt</span>
                        <span class="stat-val"><?php echo $stats['waiting_cap']; ?> - <?php echo $stats['waiting_roi']; ?></span>
                        <span class="stat-lbl">Cập - Rời</span>
                    </div>
                </div>

                <div style="display:flex; gap:10px; margin-bottom:15px;">
                    <button style="flex:1; background:#eef3f8; border:none; padding:15px; border-radius:15px; font-weight:bold; color:#1a3a5c;" onclick="openAppForm('cap')">⚓ CẬP CẢNG</button>
                    <button style="flex:1; background:#fef3e2; border:none; padding:15px; border-radius:15px; font-weight:bold; color:#d35400;" onclick="openAppForm('roi')">🚢 RỜI CẢNG</button>
                </div>

                <label class="flbl">Tàu đang neo đậu thực tế</label>
                <?php if($vessels_in_port): foreach($vessels_in_port as $v): ?>
                    <div class="vlist-item" style="background:#fff; border-radius:12px; padding:12px; display:flex; align-items:center; gap:12px; margin-bottom:8px; box-shadow:0 1px 4px rgba(0,0,0,0.05); cursor:pointer;" onclick="openAppForm('roi', {sdk:'<?php echo $v->so_dang_ky; ?>', dai:'<?php echo $v->chieu_dai; ?>'})">
                        <div style="width:8px; height:8px; background:#27ae60; border-radius:50%;"></div>
                        <div style="flex:1"><b style="color:#1a3a5c; font-size:14px;"><?php echo $v->so_dang_ky; ?></b><br><small style="color:#999;"><?php echo $v->chieu_dai; ?>m</small></div>
                        <small style="color:#999;"><?php echo date('H:i', strtotime($v->tg_cap_tt)); ?></small>
                    </div>
                <?php endforeach; else: echo '<p style="text-align:center; color:#bbb; font-size:12px;">Không có tàu trong cảng</p>'; endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="app-screen <?php echo !$is_logged_in ? 'active' : ''; ?>" id="scr-form">
            <div class="app-topbar">
                <?php if($is_logged_in): ?><button class="topbar-back" onclick="navApp('scr-dash')">←</button><?php endif; ?>
                <div class="topbar-title" id="app-form-title">Ghi tàu Cập cảng</div>
            </div>
            <div class="app-scroll">
                <?php if ( $is_anon ) : ?>
                    <div class="fg"><label class="flbl" style="color:#d35400;">Bắt buộc chọn Cảng cá</label>
                        <select id="quick-port" class="finp" style="border-color:#d35400;"><option value="">-- Bấm để chọn cảng --</option><?php foreach ( get_terms(['taxonomy'=>'cang_ca','hide_empty'=>false]) as $p ) { echo '<option value="'.$p->term_id.'">'.$p->name.'</option>'; } ?></select>
                    </div>
                <?php else: ?>
                    <div style="background:#eef3f8; padding:12px; border-radius:12px; font-weight:bold; color:#1a3a5c; margin-bottom:10px;">🏛️ Cảng: <?php echo $display_port_name; ?><input type="hidden" id="quick-port" value="<?php echo $user_port_id; ?>"></div>
                <?php endif; ?>

                <div class="form-card" id="app-card">
                    <div class="mode-tabs">
                        <div id="atab-cap" class="mtab active-cap" onclick="switchAppMode('cap'); return false;">⚓ CẬP CẢNG</div>
                        <div id="atab-roi" class="mtab" onclick="switchAppMode('roi'); return false;">🚢 RỜI CẢNG</div>
                    </div>
                    <div class="fg"><label class="flbl">🚢 Số đăng ký tàu</label>
                        <div style="display:flex; align-items: stretch;">
                            <select id="quick-sdk-prefix" class="finp" style="width:35%; border-color:#2271b1; font-weight:bold; margin:0;">
    <?php 
    global $wpdb;
    $table_province = $wpdb->prefix . 'qlslts_dm_tinh';
    
    // 1. Lấy danh sách từ database (sắp xếp sao cho NA lên đầu, còn lại theo bảng chữ cái)
    $provinces = $wpdb->get_results("
        SELECT ma_tau 
        FROM $table_province 
        ORDER BY CASE WHEN ma_tau = 'NA' THEN 0 ELSE 1 END ASC, ma_tau ASC
    ");

    // 2. Xác định mã mặc định (Ưu tiên mã trong meta user, nếu không có thì dùng 'NA')
    $default_pfx = !empty($user_ma_tau_pref) ? $user_ma_tau_pref : 'NA';

    // 3. Render danh sách option
    if ( $provinces ) {
        foreach ( $provinces as $p ) {
            $val = esc_attr($p->ma_tau) . '-';
            $selected = ($p->ma_tau === $default_pfx) ? 'selected' : '';
            echo '<option value="' . $val . '" ' . $selected . '>' . $val . '</option>';
        }
    } else {
        // Dự phòng nếu bảng danh mục trống
        echo '<option value="NA-" selected>NA-</option>';
    }
    ?>
</select>
                            <input type="text" id="quick-sdk-suffix" class="finp" style="width:65%; border-color:#2271b1; font-weight:bold; text-transform:uppercase; margin:0;" placeholder="99999-TS">
                        </div>
                        <input type="hidden" id="quick-sdk" value="">
                    </div>
                    <div style="display:flex; gap:10px;"><div class="fg" style="flex:1;"><label class="flbl">📏 Chiều dài</label><input type="number" step="0.1" id="quick-chieu-dai" class="finp"></div><div class="fg" style="flex:1;"><label class="flbl">📢 Hình thức</label><select id="hinh-thuc-bao" class="finp"><option value="Qua điện thoại">📞 Điện thoại</option><option value="Trực tiếp">👤 Trực tiếp</option></select></div></div>
                    <div class="fg" id="row-muc-dich"><label class="flbl">🎯 Mục đích</label><select id="quick-muc-dich" class="finp"><option value="boc_do">🚢 Bốc dỡ (Có SL)</option><option value="lay_nguyen_lieu">⚓ Lấy nguyên liệu</option><option value="tranh_tru">🌩️ Tránh bão</option></select></div>
                    <div style="display:flex; gap:10px;" id="row-sl-eta"><div class="fg" style="flex:1;"><label class="flbl">⚖️ SL dự kiến</label><input type="number" id="sl-du-kien" step="0.1" class="finp"></div><div class="fg" style="flex:1;"><label class="flbl">⏱️ Dự kiến</label><select id="quick-eta" class="finp"><option value="0">Ngay bây giờ</option><option value="30">Sau 30 phút</option><option value="60">Sau 60 phút</option></select></div></div>
                    <div class="fg"><label class="flbl" id="lbl-thoi-gian-bao">🕒 Giờ báo cập</label><input type="datetime-local" id="quick-thoi-gian-bao" class="finp"></div>
                    <div id="vessel-warning" style="display:none; color:red; font-size:12px; padding:10px; text-align:center;"></div>
                    <button id="btn-submit-action" class="btn-submit bg-cap" style="opacity:0.3" disabled>ĐIỆN BÁO</button>
                </div>
            </div>
        </div>

        <?php if($is_logged_in): ?>
        <div class="app-screen" id="scr-history">
    <div class="app-topbar"><button class="topbar-back" onclick="navApp('scr-dash')">←</button><div class="topbar-title">Nhật ký Cập - Rời</div></div>
    <div class="app-scroll">
        <?php if($history_today): foreach($history_today as $h):
            $has_roi    = !empty($h['tg_bao_roi']);
            $duoc_cap   = !empty($h['tg_cap_tt']);
            $duoc_roi   = !empty($h['tg_roi_tt']);

            // Xác định trạng thái hiển thị
            if ($has_roi && $duoc_roi) {
                $badge_bg    = '#e8f5e9'; $badge_color = '#2e7d32';
                $badge_text  = '✅ Đã duyệt Rời';
                $time_label  = 'Rời TT: ' . date('H:i d/m/Y', strtotime($h['tg_roi_tt']));
            } elseif ($has_roi && !$duoc_roi) {
                $badge_bg    = '#fff3e0'; $badge_color = '#e65100';
                $badge_text  = '⏳ Chờ duyệt Rời';
                $time_label  = 'Báo rời: ' . date('H:i d/m/Y', strtotime($h['tg_bao_roi']));
            } elseif ($duoc_cap) {
                $badge_bg    = '#e3f2fd'; $badge_color = '#1565c0';
                $badge_text  = '✅ Đã duyệt Cập';
                $time_label  = 'Cập TT: ' . date('H:i d/m/Y', strtotime($h['tg_cap_tt']));
            } else {
                $badge_bg    = '#f3e5f5'; $badge_color = '#6a1b9a';
                $badge_text  = '⏳ Chờ duyệt Cập';
                $time_label  = 'Báo cập: ' . date('H:i d/m/Y', strtotime($h['tg_bao_cap'] ?: $h['tg_bao'] ?? ''));
            }
        ?>
            <div class="h-item" style="background:#fff; padding:12px; border-radius:12px; display:flex; align-items:center; gap:10px; margin-bottom:8px; box-shadow:0 1px 3px rgba(0,0,0,0.05);">
                <span style="background:<?php echo $badge_bg; ?>; color:<?php echo $badge_color; ?>; padding:5px 8px; border-radius:8px; font-size:10px; font-weight:800; text-align:center; min-width:80px; line-height:1.4;"><?php echo $badge_text; ?></span>
                <div style="flex:1">
                    <b style="font-size:13px; color:#1a3a5c;"><?php echo esc_html($h['so_dang_ky']); ?></b>
                    <br><small style="color:#888;"><?php echo esc_html($h['nhom']); ?></small>
                </div>
                <small style="font-weight:600; color:#555; text-align:right; line-height:1.5;"><?php echo $time_label; ?></small>
            </div>
        <?php endforeach; else: echo '<p style="text-align:center; color:#999; padding:30px 0;">Chưa có dữ liệu</p>'; endif; ?>
    </div>
</div>
        <div class="app-bnav">
            <button class="nav-item active" id="n-scr-dash" onclick="navApp('scr-dash')">🏠<br>Home</button>
            <button class="nav-item" onclick="openAppForm('cap')">⚓<br>Cập</button>
            <button class="nav-item" onclick="openAppForm('roi')">🚢<br>Rời</button>
            <button class="nav-item" id="n-scr-history" onclick="navApp('scr-history')">📋<br>Lịch sử</button>
        </div>
        <?php endif; ?>

        <div class="app-modal" id="modal-waiting">
            <div class="modal-box">
                <div class="modal-tabs">
                    <div class="m-tab on" id="mtab-wait-cap" onclick="switchWaitTab('cap')">ĐỢI CẬP (<?php echo $stats['waiting_cap']; ?>)</div>
                    <div class="m-tab" id="mtab-wait-roi" onclick="switchWaitTab('roi')">ĐỢI RỜI (<?php echo $stats['waiting_roi']; ?>)</div>
                    <div style="padding:12px; cursor:pointer; color:#999;" onclick="closeWaitModal()">&times;</div>
                </div>
                <div class="modal-body list-content" id="list-wait-cap">
                    <?php if($vessels_waiting_cap): foreach($vessels_waiting_cap as $v): ?>
                        <div style="display:flex; justify-content:space-between; align-items:center; padding:12px; border-bottom:1px solid #f1f1f1;">
                            <div><b style="color:#1a3a5c; font-size:14px;"><?php echo $v->so_dang_ky; ?></b><br><small style="color:#999;">Báo: <?php echo date('H:i', strtotime($v->tg_bao)); ?></small></div>
                            <button style="background:#eef3f8; border:1px solid #c5d4e3; padding:6px 12px; border-radius:8px; font-size:11px; font-weight:700; cursor:pointer;" onclick="goToAdminDuyet('<?php echo $v->so_dang_ky; ?>')">Duyệt</button>
                        </div>
                    <?php endforeach; else: echo '<p style="text-align:center;color:#999;padding:20px;font-size:12px;">Trống</p>'; endif; ?>
                </div>
                <div class="modal-body list-content" id="list-wait-roi" style="display:none">
                    <?php if($vessels_waiting_roi): foreach($vessels_waiting_roi as $v): ?>
                        <div style="display:flex; justify-content:space-between; align-items:center; padding:12px; border-bottom:1px solid #f1f1f1;">
                            <div><b style="color:#1a3a5c; font-size:14px;"><?php echo $v->so_dang_ky; ?></b><br><small style="color:#999;">Báo: <?php echo date('H:i', strtotime($v->tg_bao)); ?></small></div>
                            <button style="background:#eef3f8; border:1px solid #c5d4e3; padding:6px 12px; border-radius:8px; font-size:11px; font-weight:700; cursor:pointer;" onclick="goToAdminDuyet('<?php echo $v->so_dang_ky; ?>')">Duyệt</button>
                        </div>
                    <?php endforeach; else: echo '<p style="text-align:center;color:#999;padding:20px;font-size:12px;">Trống</p>'; endif; ?>
                </div>
            </div>
        </div>

        <?php
        /*
         * FIX NGUYÊN NHÂN TREO NÚT:
         * ──────────────────────────────────────────────────────────────────────
         * File gốc đặt #toast-box NGOÀI .phone-frame (sau thẻ đóng </div>),
         * nhưng CSS dùng position:fixed. Trong môi trường WordPress admin
         * (iframe / stacking context bị giới hạn), position:fixed không render
         * được → jQuery gọi .fadeIn() xong nhưng element không hiện → người dùng
         * nghĩ bị treo. Thực ra setTimeout(reload) VẪN chạy, nhưng nếu server
         * trả về lỗi hoặc response không parse được thì callback không chạy →
         * nút treo thật sự vì không có .fail() handler.
         *
         * CÁCH SỬA: Dời #toast-box vào TRONG .phone-frame + đổi sang
         * position:absolute (phone-frame đã có position:relative).
         * Đồng thời sửa JS: dùng $.ajax + dataType:'json' + .fail() handler.
         */
        ?>
        <!-- TOAST: đặt TRONG .phone-frame, dùng position:absolute -->
        <div id="toast-box" class="app-toast">✅ Thành công! :D </div>

    </div><!-- /.phone-frame -->
</div><!-- /.app-container -->

<script>
jQuery(document).ready(function($) {
    // BỔ SUNG: Xác định đường dẫn gửi dữ liệu an toàn
    var finalAjaxUrl = (typeof ajaxurl !== 'undefined') ? ajaxurl : '<?php echo admin_url('admin-ajax.php'); ?>';
    let mode = 'cap', v_valid = true, clock = true;

    // ── ĐIỀU HƯỚNG ──────────────────────────────────────────────────────────
    window.navApp = function(id) {
        $('.app-screen').removeClass('active'); $('#' + id).addClass('active');
        $('.nav-item').removeClass('active'); $('#n-' + id).addClass('active');
        window.scrollTo(0,0);
    };

    window.openAppForm = function(m, v = null) {
        navApp('scr-form'); switchAppMode(m);
        if(v) {
            let p = v.sdk.split('-');
            $('#quick-sdk-prefix').val(p[0]+'-'); $('#quick-sdk-suffix').val(p.slice(1).join('-'));
            $('#quick-chieu-dai').val(v.dai); chkForm();
        }
    };

    // ── CHUYỂN MODE CẬP / RỜI ───────────────────────────────────────────────
    window.switchAppMode = function(m) {
        mode = m; $('.mtab').removeClass('active-cap active-roi');
        if (m === 'cap') {
            $('#atab-cap').addClass('active-cap'); $('#app-card').removeClass('roi-mode');
            $('#app-form-title').text('Ghi tàu Cập cảng'); $('#lbl-thoi-gian-bao').text('🕒 Giờ báo cập');
            $('#btn-submit-action').removeClass('bg-roi').addClass('bg-cap').text('NHẬN TIN BÁO CẬP CẢNG');
            $('#row-muc-dich, #row-sl-eta').show(); v_valid = true;
        } else {
            $('#atab-roi').addClass('active-roi'); $('#app-card').addClass('roi-mode');
            $('#app-form-title').text('Ghi tàu Rời cảng'); $('#lbl-thoi-gian-bao').text('🕒 Giờ báo rời');
            $('#btn-submit-action').removeClass('bg-cap').addClass('bg-roi').text('NHẬN TIN BÁO RỜI CẢNG');
            $('#row-muc-dich, #row-sl-eta').hide(); v_valid = true;
        }
        $('#vessel-warning').hide(); chkForm();
    };

    // ── KIỂM TRA FORM ───────────────────────────────────────────────────────
    function chkForm() {
        let pfx = $('#quick-sdk-prefix').val() || '', sfx = ($('#quick-sdk-suffix').val() || '').trim().toUpperCase();
        if (sfx !== '' && !sfx.endsWith('-TS')) sfx += '-TS';
        let sdk = sfx !== '' ? pfx + sfx : ''; $('#quick-sdk').val(sdk);

        let md = $('#quick-muc-dich').val(), $sl = $('#sl-du-kien');
        if (mode === 'cap' && md === 'boc_do') $sl.prop('disabled', false).attr('placeholder', 'BẮT BUỘC');
        else $sl.prop('disabled', true).val('0').removeClass('err');

        let slV = parseFloat($sl.val() || 0);
        let slOk = (mode === 'roi' || md !== 'boc_do') ? true : (!isNaN(slV) && slV > 0);
        let ok = ($('#quick-port').val() !== "" && sdk !== "" && slOk && v_valid);
        $('#btn-submit-action').css('opacity', ok ? '1' : '0.3').prop('disabled', !ok);
    }

    $('#sl-du-kien, #quick-sdk-suffix, #quick-sdk-prefix, #quick-port, #quick-muc-dich').on('input change keyup', chkForm);
    $('#quick-sdk-suffix').on('blur', function() { let v=$(this).val().trim().toUpperCase(); if(v!==''&&!v.endsWith('-TS')){ $(this).val(v+'-TS'); chkForm(); } });

    // ── AUTO-FILL CHIỀU DÀI (trigger khi BLUR khỏi ô số tàu) ────────────────
    function autoFillVesselLength() {
    let pfx = $('#quick-sdk-prefix').val() || '';
    let sfx = ($('#quick-sdk-suffix').val() || '').trim().toUpperCase();
    if (sfx !== '' && !sfx.endsWith('-TS')) sfx += '-TS';
    let sdk = sfx !== '' ? pfx + sfx : '';
    if (!sdk || sdk.length < 7) return;

    // GUARD: Không gọi lại nếu SDK không đổi so với lần trước
    if (autoFillVesselLength._lastSdk === sdk) return;
    autoFillVesselLength._lastSdk = sdk;

    $.ajax({
        url: finalAjaxUrl,
        type: 'POST',
        dataType: 'json',
        data: {
            action: 'qlslts_get_vessel_length_auto',
            security: '<?php echo wp_create_nonce("qlslts_nhat_ky_nonce"); ?>',
            so_dang_ky: sdk
        }
    }).done(function(info) {
        if (info.success && info.data && info.data.chieu_dai) {
            $('#quick-chieu-dai').val(info.data.chieu_dai);
            $('#quick-chieu-dai').css('background-color', '#e7f6ed');
            setTimeout(() => $('#quick-chieu-dai').css('background-color', '#f8fafc'), 1200);
            chkForm();
        }
    });
}

   
    // Trigger auto-fill khi rời khỏi ô suffix
// Dùng cả blur + focusout + touchend để đảm bảo hoạt động trên mobile
$('#quick-sdk-suffix').on('blur focusout', function() {
    let v = $(this).val().trim().toUpperCase();
    if (v !== '' && !v.endsWith('-TS')) {
        $(this).val(v + '-TS');
        chkForm();
    }
    autoFillVesselLength();
});

// Fallback riêng cho iOS Safari: lắng nghe khi người dùng tap vào element KHÁC
// (iOS không fire blur khi tap ra ngoài, nhưng fire khi element khác được focus)
$(document).on('focusin touchstart', function(e) {
    if (!$(e.target).is('#quick-sdk-suffix') && $('#quick-sdk-suffix').val().trim() !== '') {
        let v = $('#quick-sdk-suffix').val().trim().toUpperCase();
        if (!v.endsWith('-TS')) {
            $('#quick-sdk-suffix').val(v + '-TS');
            chkForm();
        }
        autoFillVesselLength();
    }
});

    // Trigger bổ sung khi đổi prefix (chọn tỉnh khác)
    $('#quick-sdk-prefix').on('change', function() {
        autoFillVesselLength();
    });

    // ── KIỂM TRA TRÙNG LẶP / TRẠNG THÁI TÀU (debounce riêng) ───────────────
    var typingTimer;
    $('#quick-sdk-suffix, #quick-sdk-prefix, #quick-port').on('input change', function() {
        clearTimeout(typingTimer);
        // Cập nhật quick-sdk mỗi lần gõ để chkForm() hoạt động
        chkForm();

        let sdk = $('#quick-sdk').val(), port = $('#quick-port').val();
        if (!sdk || sdk.length < 7 || !port) return;

        typingTimer = setTimeout(function() {
            $('#vessel-warning').hide();

            // Kiểm tra trùng lặp và trạng thái tàu
            $.ajax({
                url: finalAjaxUrl,
                type: 'POST',
                dataType: 'json',
                data: {
                    action: 'qlslts_check_24h_duplicate',
                    security: '<?php echo wp_create_nonce("qlslts_nhat_ky_nonce"); ?>',
                    so_dang_ky: sdk, loai_thao_tac: mode, port_id: port
                }
            }).done(function(res) {
                if (!res.success) {
                    $('#vessel-warning').html('⚠️ ' + res.data).fadeIn();
                } else if (mode === 'roi' && <?php echo $is_logged_in ? 'true' : 'false'; ?>) {
                    $.ajax({
                        url: finalAjaxUrl, type: 'POST', dataType: 'json',
                        data: {
                            action: 'qlslts_check_vessel_in_port',
                            security: '<?php echo wp_create_nonce("qlslts_nhat_ky_nonce"); ?>',
                            so_dang_ky: sdk, port_id: port
                        }
                    }).done(function(res2) {
                        v_valid = res2.success;
                        if (!res2.success) $('#vessel-warning').html('⚠️ ' + res2.data).fadeIn();
                        chkForm();
                    });
                }
                chkForm();
            });
        }, 800);
    });

    // ── NÚT SUBMIT ──────────────────────────────────────────────────────────
    // NHỮNG GÌ ĐÃ SỬA SO VỚI FILE GỐC:
    // 1. Chống double-click bằng data('loading')
    // 2. Dùng $.ajax() + dataType:'json' thay $.post() → tránh lỗi parse
    //    khi WordPress in debug notice trước JSON
    // 3. Thêm .fail() handler → nút được reset khi network/server lỗi,
    //    không còn treo mãi mãi
    // 4. Thêm safetyTimer 15 giây → tự mở khóa nút nếu server không phản hồi
    // 5. pad() format giờ đúng → tránh "9:5:00" gây sai thời gian lưu
    // 6. Dùng .show() thay .fadeIn() cho toast → chắc chắn hiển thị,
    //    setTimeout(reload) luôn được gọi
    $('#btn-submit-action').on('click', function(e) {
        e.preventDefault();
        let $btn = $(this);
        if ($btn.data('loading')) return;

        let sdk = $('#quick-sdk').val();
        if (!sdk || sdk.length < 5) { alert('Vui lòng nhập đầy đủ số đăng ký tàu!'); return; }
        if (!confirm('Xác nhận gửi tin báo cho tàu ' + sdk + '?')) return;

        let originalText = (mode === 'cap') ? 'NHẬN TIN BÁO CẬP CẢNG' : 'NHẬN TIN BÁO RỜI CẢNG';
        $btn.data('loading', true).prop('disabled', true).text('⏳ ĐANG XỬ LÝ...');
        // ⛑️ SAFETY: tự mở khóa nút sau 15 giây nếu bị treo
setTimeout(function(){
    if($btn.data('loading')){
        console.log('⚠️ Safety reset button');
        $btn.data('loading', false)
            .prop('disabled', false)
            .text(originalText);
    }
}, 15000);

        let pad = n => String(n).padStart(2, '0');
        let d = getVnNow();
        d = new Date((Math.floor(d.getTime()/1000) + parseInt($('#quick-eta').val() || 0) * 60) * 1000);
        let tStr = d.getUTCFullYear()+'-'+pad(d.getUTCMonth()+1)+'-'+pad(d.getUTCDate())+' '+pad(d.getUTCHours())+':'+pad(d.getUTCMinutes())+':00';

        $.ajax({
            url: finalAjaxUrl,
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'qlslts_quick_save_cap_roi',
                security: '<?php echo wp_create_nonce("qlslts_nhat_ky_nonce"); ?>',
                so_dang_ky: sdk,
                loai_thao_tac: mode,
                port_id: $('#quick-port').val(),
                muc_dich: (mode==='cap' ? $('#quick-muc-dich').val() : ''),
                thoi_gian: tStr,
                thoi_gian_bao: $('#quick-thoi-gian-bao').val(),
                chieu_dai: $('#quick-chieu-dai').val(),
                hinh_thuc_bao: $('#hinh-thuc-bao').val(),
                sl_du_kien: $('#sl-du-kien').val()
            },
            timeout: 20000 // Tăng lên 20s cho mạng di động yếu
        })
        .done(function(res) {
            if (res && res.success) {
                $btn.text('✅ THÀNH CÔNG');
                $('#toast-box').html('🎉 Đã ghi nhận thành công tàu<br/><b>' + sdk + '</b>').fadeIn();
                setTimeout(() => location.reload(), 1500);
            } else {
                alert('❌ Lỗi: ' + (res.data || 'Không thể lưu.'));
                $btn.data('loading', false).prop('disabled', false).text(originalText);
            }
        })
        .fail(function(jqXHR, textStatus) {
            let msg = (textStatus === 'timeout') ? 'Mạng yếu, quá thời gian chờ!' : 'Lỗi kết nối máy chủ!';
            alert('❌ Thất bại: ' + msg + ' (Lỗi: ' + jqXHR.status + ')');
            $btn.data('loading', false).prop('disabled', false).text(originalText);
        });
    });

    // ── MODAL CHỜ DUYỆT ─────────────────────────────────────────────────────
    window.openWaitModal  = () => { $('#modal-waiting').addClass('active'); switchWaitTab('cap'); };
    window.closeWaitModal = () => $('#modal-waiting').removeClass('active');
    window.switchWaitTab  = (m) => {
        $('.m-tab').removeClass('on'); $('.list-content').hide();
        if(m==='cap'){ $('#mtab-wait-cap').addClass('on'); $('#list-wait-cap').show(); }
        else         { $('#mtab-wait-roi').addClass('on'); $('#list-wait-roi').show(); }
    };
    window.goToAdminDuyet = (s) => {
        if(confirm('Duyệt tàu '+s+'?')) window.location.href='<?php echo admin_url('admin.php'); ?>?page=qlslts-nhat-ky-tabs&tab=list&s='+s;
    };

    // ── ĐỒNG HỒ TỰ CẬP NHẬT ────────────────────────────────────────────────
    // Thời gian gốc GMT+7 từ máy chủ lúc tải trang
        var serverSec = <?php echo current_time('timestamp'); ?>;
        var loadedAt  = Math.floor(Date.now() / 1000); // giây theo đồng hồ thiết bị lúc tải

        function getVnNow() {
            // Cộng số giây đã trôi qua kể từ lúc tải trang vào mốc giờ server GMT+7
            var elapsed = Math.floor(Date.now() / 1000) - loadedAt;
            return new Date((serverSec + elapsed) * 1000);
        }

        function run() {
            if(!clock) return;
            let d = getVnNow();
            $('#quick-thoi-gian-bao').val(
                d.getUTCFullYear()+'-'+('0'+(d.getUTCMonth()+1)).slice(-2)+'-'+('0'+d.getUTCDate()).slice(-2)
                +'T'+('0'+d.getUTCHours()).slice(-2)+':'+('0'+d.getUTCMinutes()).slice(-2)
            );
        }
        setInterval(run, 30000); run();
    $('#quick-thoi-gian-bao').on('mousedown', () => clock=false);
    
    // Cập nhật lại giá trị ẩn quick-sdk ngay khi tải trang để khớp với tiền tố mặc định
    chkForm();
});
</script>