<?php
/**
 * Template: templates/admin-lich-truc.php
 * Lịch trực tháng — Cảng cá & Tổ IUU
 * Giao diện ma trận: Hàng = User, Cột = Ngày 1–31
 *
 * Biến: $lich_truc_module (QLSLTS_Lich_Truc instance)
 */
if ( ! defined('ABSPATH') ) exit;
if ( ! current_user_can('read') ) wp_die('Không có quyền truy cập.');

// ── Tham số URL ───────────────────────────────────────────────────────────────
$uid_cur   = get_current_user_id();
$cur_thang = max(1, min(12, (int) ($_GET['lt_thang']   ?? date('n'))));
$cur_nam   = max(2020, min(2050, (int) ($_GET['lt_nam'] ?? date('Y'))));
$cur_cang  = (int) ($_GET['lt_cang_id'] ?? 0);
$cur_tab   = in_array($_GET['lt_tab'] ?? '', ['cang_ca', 'to_iuu']) ? $_GET['lt_tab'] : 'cang_ca';
$lt_msg    = sanitize_text_field($_GET['lt_msg'] ?? '');

// ── Phân quyền theo cảng ─────────────────────────────────────────────────────
$is_all_ports     = QLSLTS_Lich_Truc::is_all_ports_access($uid_cur);
$allowed_cang_ids = QLSLTS_Lich_Truc::get_user_allowed_cang_ids($uid_cur);

// Tải toàn bộ danh sách cảng, sau đó lọc theo quyền
$all_cangs_raw = get_terms(array('taxonomy' => 'cang_ca', 'hide_empty' => false, 'orderby' => 'name'));
if ( is_wp_error($all_cangs_raw) ) $all_cangs_raw = array();

if ( $is_all_ports ) {
    $all_cangs = $all_cangs_raw; // admin / lãnh đạo → thấy tất cả
} else {
    // User thường → chỉ thấy cảng của mình
    $all_cangs = array_values( array_filter($all_cangs_raw, function($c) use ($allowed_cang_ids) {
        return in_array((int) $c->term_id, $allowed_cang_ids, true);
    }) );
}

// Tự động chọn cảng khi chưa có lt_cang_id trong URL
if ( ! $cur_cang ) {
    if ( ! $is_all_ports ) {
        // Restricted: ưu tiên cảng trong user meta
        $my_cang = (int) get_user_meta($uid_cur, 'cang_ca_id', true);
        if ( ! $my_cang ) $my_cang = (int) get_user_meta($uid_cur, 'to_iuu_cang_id', true);
        $cur_cang = $my_cang;
    } elseif ( ! empty($all_cangs) ) {
        $cur_cang = $all_cangs[0]->term_id;
    }
}

// Bảo vệ: ngăn truy cập cảng ngoài phạm vi qua URL
$cang_is_allowed = $is_all_ports || in_array($cur_cang, $allowed_cang_ids, true);
if ( $cur_cang && ! $cang_is_allowed ) {
    // Reset về cảng của chính user
    $my_cang = (int) get_user_meta($uid_cur, 'cang_ca_id', true);
    if ( ! $my_cang ) $my_cang = (int) get_user_meta($uid_cur, 'to_iuu_cang_id', true);
    $cur_cang        = $my_cang;
    $cang_is_allowed = in_array($cur_cang, $allowed_cang_ids, true);
    $lt_msg          = 'noaccess'; // hiển thị thông báo
}

// Số ngày trong tháng
$so_ngay = $cur_cang ? cal_days_in_month(CAL_GREGORIAN, $cur_thang, $cur_nam) : 31;

// Tên cảng
$ten_cang = '';
if ( $cur_cang ) {
    $term = get_term($cur_cang, 'cang_ca');
    $ten_cang = ( $term && ! is_wp_error($term) ) ? $term->name : '';
}

// Lịch + user cho mỗi tab (chỉ load tab đang hiển thị)
$lich_cang_data    = array();
$lich_iuu_data     = array();
$users_cang        = array();
$users_iuu         = array();

// Chế độ xem trước lịch tự động
$lt_preview_loai   = sanitize_key( $_GET['lt_preview'] ?? '' );
$is_preview_cang   = false;
$is_preview_iuu    = false;

if ( $cur_cang ) {
    $users_cang     = QLSLTS_Lich_Truc::get_eligible_users($cur_cang, 'cang_ca');
    $users_iuu      = QLSLTS_Lich_Truc::get_eligible_users($cur_cang, 'to_iuu');
    $lich_cang_data = QLSLTS_Lich_Truc::get_monthly_schedule($cur_cang, 'cang_ca', $cur_thang, $cur_nam);
    $lich_iuu_data  = QLSLTS_Lich_Truc::get_monthly_schedule($cur_cang, 'to_iuu',  $cur_thang, $cur_nam);

    // Nếu có lịch tự động đang xem trước, thay thế dữ liệu lịch bằng dữ liệu gợi ý
    if ( in_array($lt_preview_loai, array('cang_ca', 'to_iuu'), true) ) {
        $trans_key    = 'qlslts_lt_preview_' . $uid_cur . '_' . $cur_cang . '_' . $lt_preview_loai;
        $preview_raw  = get_transient($trans_key);

        if ( is_array($preview_raw) ) {
            // Chuyển [uid => [1,3,5,...]] thành [uid => [1=>true, 3=>true, ...]]
            $preview_grid = array();
            foreach ( $preview_raw as $p_uid => $p_days ) {
                foreach ( (array) $p_days as $p_day ) {
                    $preview_grid[ (int)$p_uid ][ (int)$p_day ] = true;
                }
            }
            if ( $lt_preview_loai === 'cang_ca' ) {
                $lich_cang_data  = $preview_grid;
                $is_preview_cang = true;
            } else {
                $lich_iuu_data   = $preview_grid;
                $is_preview_iuu  = true;
            }
        }
    }
}

$can_edit_cang = QLSLTS_Lich_Truc::can_manage_loai('cang_ca', $cur_cang);
$can_edit_iuu  = QLSLTS_Lich_Truc::can_manage_loai('to_iuu',  $cur_cang);

$page_url = admin_url('admin.php?page=qlslts-lich-truc');

// Xử lý lỗi từ save
$error_msg = '';
if ( $lt_msg === 'err' ) {
    $error_msg = get_transient('qlslts_lt_error_' . $uid_cur);
    delete_transient('qlslts_lt_error_' . $uid_cur);
}

// Helpers
function _lt_month_label($m) {
    return 'Tháng ' . $m;
}
function _lt_days_in_schedule($lich_data, $uid) {
    return isset($lich_data[$uid]) ? count($lich_data[$uid]) : 0;
}
?>
<!– Wrapper –>
<div class="wrap qlslts-lt-wrap">

<h1 style="display:flex;align-items:center;gap:10px;">
    <span class="dashicons dashicons-calendar-alt" style="font-size:26px;color:#1a3a5c;"></span>
    Lịch trực tháng
    <?php if ( $ten_cang ) : ?>
        <span style="color:#1a3a5c;font-size:18px;">— <?php echo esc_html($ten_cang); ?></span>
    <?php endif; ?>
</h1>

<?php // ── Thông báo ─────────────────────────────────────────────────────────── ?>
<?php if ( $lt_msg === 'saved' ) : ?>
    <div class="notice notice-success is-dismissible"><p>✅ Đã lưu lịch trực thành công!</p></div>
<?php elseif ( $lt_msg === 'err' && $error_msg ) : ?>
    <div class="notice notice-error is-dismissible"><p><strong>❌ Lỗi:</strong> <?php echo wp_kses_post($error_msg); ?></p></div>
<?php elseif ( $lt_msg === 'noperm' ) : ?>
    <div class="notice notice-error is-dismissible"><p>❌ Bạn không có quyền thực hiện thao tác này.</p></div>
<?php elseif ( $lt_msg === 'invalid' ) : ?>
    <div class="notice notice-error is-dismissible"><p>❌ Dữ liệu không hợp lệ, vui lòng kiểm tra lại.</p></div>
<?php elseif ( $lt_msg === 'noaccess' ) : ?>
    <div class="notice notice-warning is-dismissible"><p>⚠️ Bạn không có quyền xem lịch trực của cảng đó. Đã chuyển về cảng của bạn.</p></div>
<?php endif; ?>
<?php if ( ! $is_all_ports && empty($allowed_cang_ids) ) : ?>
    <div class="notice notice-warning"><p>⚠️ Tài khoản của bạn chưa được gán vào cảng cá nào. Vui lòng liên hệ quản trị viên để được phân quyền.</p></div>
<?php endif; ?>

<?php // ── Bộ lọc ────────────────────────────────────────────────────────────── ?>
<form method="get" class="lt-filter-bar">
    <input type="hidden" name="page" value="qlslts-lich-truc">
    <input type="hidden" name="lt_tab" value="<?php echo esc_attr($cur_tab); ?>">

    <div class="lt-filter-row">
        <label class="lt-label">Cảng cá</label>
        <select name="lt_cang_id" class="lt-select" <?php echo ( ! $is_all_ports && count($all_cangs) <= 1 ) ? 'disabled' : ''; ?>>
            <?php if ( $is_all_ports && count($all_cangs) > 1 ) : ?>
                <option value="">-- Chọn Cảng --</option>
            <?php endif; ?>
            <?php foreach ($all_cangs as $c) : ?>
                <option value="<?php echo esc_attr($c->term_id); ?>" <?php selected($cur_cang, $c->term_id); ?>>
                    <?php echo esc_html($c->name); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if ( $is_all_ports ) : ?>
            <span style="font-size:11px;color:#888;margin-left:4px;" title="Bạn có quyền xem tất cả các cảng">🔓 Tất cả cảng</span>
        <?php endif; ?>

        <label class="lt-label">Tháng</label>
        <select name="lt_thang" class="lt-select lt-sm">
            <?php for ($m = 1; $m <= 12; $m++) : ?>
                <option value="<?php echo $m; ?>" <?php selected($cur_thang, $m); ?>>Tháng <?php echo $m; ?></option>
            <?php endfor; ?>
        </select>

        <label class="lt-label">Năm</label>
        <select name="lt_nam" class="lt-select lt-sm">
            <?php for ($y = date('Y') + 1; $y >= 2023; $y--) : ?>
                <option value="<?php echo $y; ?>" <?php selected($cur_nam, $y); ?>><?php echo $y; ?></option>
            <?php endfor; ?>
        </select>

        <button type="submit" class="button button-primary lt-btn-xem">
            <span class="dashicons dashicons-search"></span> Xem lịch
        </button>
    </div>
</form>

<?php if ( ! $is_all_ports && empty($allowed_cang_ids) ) : ?>
    <?php // Đã hiển thị notice ở trên, không render gì thêm ?>
<?php elseif ( ! $cur_cang ) : ?>
    <div class="notice notice-info"><p>Vui lòng chọn <strong>Cảng cá</strong> để xem lịch trực.</p></div>
<?php elseif ( ! $cang_is_allowed ) : ?>
    <div class="notice notice-error"><p>❌ Bạn không có quyền xem lịch trực của cảng này.</p></div>
<?php else : ?>

<?php // ── Tabs ──────────────────────────────────────────────────────────────── ?>
<nav class="lt-tabs">
    <a href="<?php echo esc_url(add_query_arg('lt_tab', 'cang_ca', add_query_arg(array('lt_cang_id'=>$cur_cang,'lt_thang'=>$cur_thang,'lt_nam'=>$cur_nam), $page_url))); ?>"
       class="lt-tab <?php echo $cur_tab==='cang_ca' ? 'lt-tab-active lt-tab-cang' : ''; ?>">
        <span class="dashicons dashicons-admin-home"></span>
        Lịch trực Cảng cá
        <span class="lt-tab-count"><?php echo array_sum(array_map('count', $lich_cang_data)); ?> ngày-công</span>
    </a>
    <a href="<?php echo esc_url(add_query_arg('lt_tab', 'to_iuu', add_query_arg(array('lt_cang_id'=>$cur_cang,'lt_thang'=>$cur_thang,'lt_nam'=>$cur_nam), $page_url))); ?>"
       class="lt-tab <?php echo $cur_tab==='to_iuu' ? 'lt-tab-active lt-tab-iuu' : ''; ?>">
        <span class="dashicons dashicons-shield"></span>
        Lịch trực Tổ IUU
        <span class="lt-tab-count"><?php echo array_sum(array_map('count', $lich_iuu_data)); ?> ngày-công</span>
    </a>
</nav>

<?php
// ── Hàm render grid lịch ─────────────────────────────────────────────────────
function lt_render_grid($loai_lich, $users, $lich_data, $other_lich_data, $so_ngay, $cur_thang, $cur_nam, $cur_cang, $can_edit, $is_preview = false) {
    $max_days = QLSLTS_Lich_Truc::MAX_DAYS_MONTH;
    $page_url = admin_url('admin.php?page=qlslts-lich-truc');
    $is_cang  = ($loai_lich === 'cang_ca');
    $color    = $is_cang ? '#1a3a5c' : '#7b1010';

    // Lấy ngày hôm nay để highlight
    $today_day = (int) date('j');
    $today_m   = (int) date('n');
    $today_y   = (int) date('Y');
    $is_cur_month = ($today_m === $cur_thang && $today_y === $cur_nam);

    if ( empty($users) ) {
        echo '<div class="notice notice-info" style="margin:16px 0;"><p>Không có thành viên nào đủ điều kiện cho lịch này. Vui lòng kiểm tra cấu hình nhân sự.</p></div>';
        return;
    }

    // Xây dựng conflict map cho mỗi user: ngày nào đã có trong lịch kia
    $conflict_maps = array();
    foreach ( $users as $u ) {
        $conflict_maps[$u['id']] = QLSLTS_Lich_Truc::get_user_conflict_map($cur_cang, $u['id'], $cur_thang, $cur_nam);
    }
    $base_url = add_query_arg( array(
        'lt_cang_id' => $cur_cang,
        'lt_thang'   => $cur_thang,
        'lt_nam'     => $cur_nam,
        'lt_tab'     => $loai_lich,
    ), admin_url('admin.php?page=qlslts-lich-truc') );
    ?>
    <div class="lt-grid-wrap">

    <?php // ── Banner xem trước lịch tự động ─────────────────────────────────── ?>
    <?php if ( $is_preview ) : ?>
    <div class="lt-preview-banner">
        <span class="lt-preview-icon">🤖</span>
        <div>
            <strong>Đây là lịch tự động được gợi ý.</strong>
            Bạn có thể bỏ chọn / tích thêm ngày, rồi nhấn <em>Lưu lịch trực</em> để xác nhận.
        </div>
        <a href="<?php echo esc_url($base_url); ?>" class="button lt-preview-cancel">
            ✕ Hủy xem trước
        </a>
    </div>
    <?php endif; ?>

    <?php // ── Panel xếp lịch tự động (đặt NGOÀI form lưu để tránh lồng form) ── ?>
    <?php if ( $can_edit ) : ?>
    <details class="lt-auto-details">
        <summary class="lt-auto-summary">
            <span class="dashicons dashicons-randomize"></span>
            Xếp lịch tự động
        </summary>
        <div class="lt-auto-panel">
            <form method="post" class="lt-auto-form" action="">
                <?php wp_nonce_field('qlslts_lt_auto_gen', 'lt_auto_nonce'); ?>
                <input type="hidden" name="qlslts_lt_auto_gen" value="1">
                <input type="hidden" name="lt_loai"     value="<?php echo esc_attr($loai_lich); ?>">
                <input type="hidden" name="lt_cang_id"  value="<?php echo esc_attr($cur_cang); ?>">
                <input type="hidden" name="lt_thang"    value="<?php echo esc_attr($cur_thang); ?>">
                <input type="hidden" name="lt_nam"      value="<?php echo esc_attr($cur_nam); ?>">

                <div class="lt-auto-row">
                    <label class="lt-auto-label">
                        👥 Số người cần mỗi ngày
                        <select name="lt_nguoi_moi_ngay" class="lt-auto-select">
                            <?php for ($p = 1; $p <= 5; $p++) : ?>
                                <option value="<?php echo $p; ?>"><?php echo $p; ?> người</option>
                            <?php endfor; ?>
                        </select>
                    </label>
                    <label class="lt-auto-label">
                        📅 Tối đa ngày/người
                        <input type="number" name="lt_max_ngay"
                               value="<?php echo $max_days; ?>" min="1" max="<?php echo $max_days; ?>"
                               class="lt-auto-num">
                    </label>
                    <button type="submit" class="button button-primary lt-auto-btn">
                        ⚡ Tạo lịch gợi ý
                    </button>
                </div>
                <p class="lt-auto-hint">
                    Thuật toán phân phối đều, xoay vòng công bằng qua các tháng.
                    Kết quả chỉ là <em>gợi ý</em> — bạn có thể chỉnh sửa trước khi lưu.
                </p>
            </form>
        </div>
    </details>
    <?php endif; ?>

    <?php // ── Form LƯU lịch trực (chứa bảng checkbox + nút Lưu) ────────────── ?>
    <?php if ( $can_edit ) : ?>
    <form method="post" id="form-lich-<?php echo esc_attr($loai_lich); ?>" class="lt-form" action="">
        <?php wp_nonce_field('qlslts_lt_save_lich', 'qlslts_lt_nonce'); ?>
        <input type="hidden" name="qlslts_lt_save" value="1">
        <input type="hidden" name="lt_loai"         value="<?php echo esc_attr($loai_lich); ?>">
        <input type="hidden" name="lt_cang_id"      value="<?php echo esc_attr($cur_cang); ?>">
        <input type="hidden" name="lt_thang"        value="<?php echo esc_attr($cur_thang); ?>">
        <input type="hidden" name="lt_nam"          value="<?php echo esc_attr($cur_nam); ?>">
    <?php endif; ?>

    <div class="lt-grid-header">
        <div>
            <strong style="color:<?php echo $color; ?>">
                <?php echo $is_cang ? 'Lịch trực Cảng cá' : 'Lịch trực Tổ IUU'; ?>
            </strong>
            — Tháng <?php echo $cur_thang; ?>/<?php echo $cur_nam; ?>
            <span class="lt-rule-note">⏱️ Tối đa <?php echo $max_days; ?> ngày/người/tháng</span>
        </div>
        <?php if ( $can_edit ) : ?>
        <button type="submit" class="button button-primary lt-btn-save">
            <span class="dashicons dashicons-yes-alt"></span> Lưu lịch trực
        </button>
        <?php endif; ?>
    </div>

    <div class="lt-table-scroll">
    <table class="lt-table">
        <thead>
            <tr class="lt-head-row">
                <th class="lt-th-name">Họ tên</th>
                <th class="lt-th-role">Vai trò</th>
                <?php for ($d = 1; $d <= $so_ngay; $d++) : ?>
                    <th class="lt-th-day <?php echo ($is_cur_month && $d === $today_day) ? 'lt-today' : ''; ?>">
                        <?php echo $d; ?>
                    </th>
                <?php endfor; ?>
                <th class="lt-th-total">Tổng</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($users as $u) :
            $uid         = $u['id'];
            $scheduled   = $lich_data[$uid] ?? array();
            $conflict_map = $conflict_maps[$uid] ?? array();
            $day_count   = count($scheduled);
        ?>
            <tr class="lt-row" data-uid="<?php echo $uid; ?>">
                <td class="lt-td-name">
                    <strong><?php echo esc_html($u['name']); ?></strong>
                </td>
                <td class="lt-td-role">
                    <span class="lt-role-badge lt-role-<?php echo esc_attr($loai_lich); ?>">
                        <?php echo esc_html(QLSLTS_Lich_Truc::label_role($u['role'])); ?>
                    </span>
                    <?php if ( $u['don_vi'] ) echo '<br><small>' . esc_html($u['don_vi']) . '</small>'; ?>
                </td>
                <?php for ($d = 1; $d <= $so_ngay; $d++) :
                    $checked   = isset($scheduled[$d]);
                    $in_other  = isset($conflict_map[$d]) && $conflict_map[$d] !== $loai_lich;
                    $is_today  = $is_cur_month && $d === $today_day;
                    $cell_cls  = array('lt-cell');
                    if ($in_other)  $cell_cls[] = 'lt-cell-conflict';
                    if ($is_today)  $cell_cls[] = 'lt-cell-today';
                    if ($checked)   $cell_cls[] = 'lt-cell-checked';
                ?>
                    <td class="<?php echo implode(' ', $cell_cls); ?>"
                        <?php if ($in_other) echo 'title="Đã trực lịch ' . ($conflict_map[$d]==='cang_ca'?'Cảng cá':'Tổ IUU') . ' ngày này"'; ?>>
                        <?php if ( $can_edit && ! $in_other ) : ?>
                            <input type="checkbox"
                                   name="lt_days[<?php echo $uid; ?>][]"
                                   value="<?php echo $d; ?>"
                                   class="lt-chk"
                                   data-uid="<?php echo $uid; ?>"
                                   <?php checked($checked); ?>>
                        <?php elseif ( $checked ) : ?>
                            <span class="lt-dot lt-dot-on"></span>
                        <?php elseif ( $in_other ) : ?>
                            <span class="lt-dot lt-dot-conflict" title="Đã xếp lịch kia"></span>
                        <?php endif; ?>
                    </td>
                <?php endfor; ?>
                <td class="lt-td-total">
                    <span class="lt-count" id="cnt-<?php echo $uid; ?>" data-max="<?php echo $max_days; ?>">
                        <?php echo $day_count; ?>
                    </span>
                    /<?php echo $max_days; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div><!-- .lt-table-scroll -->

    <?php if ( $can_edit ) : ?>
        <div class="lt-form-footer">
            <div class="lt-legend">
                <span class="lt-dot lt-dot-on"></span> Ngày trực
                <span class="lt-dot lt-dot-conflict" style="margin-left:12px;"></span> Đã xếp lịch kia (không chọn được)
                <?php if ($is_cur_month) : ?>
                    <span class="lt-today-sample" style="margin-left:12px;"></span> Hôm nay
                <?php endif; ?>
            </div>
            <button type="submit" class="button button-primary lt-btn-save">
                <span class="dashicons dashicons-yes-alt"></span> Lưu lịch trực
            </button>
        </div>
    </form><!-- #form-lich-* -->
    <?php else : ?>
        <p class="lt-no-perm">🔒 Bạn chỉ có quyền xem lịch này.</p>
    <?php endif; ?>

    </div><!-- .lt-grid-wrap -->
    <?php
}
?>

<?php if ( $cur_tab === 'cang_ca' ) : ?>
    <?php lt_render_grid('cang_ca', $users_cang, $lich_cang_data, $lich_iuu_data, $so_ngay, $cur_thang, $cur_nam, $cur_cang, $can_edit_cang, $is_preview_cang); ?>
<?php else : ?>
    <?php lt_render_grid('to_iuu', $users_iuu, $lich_iuu_data, $lich_cang_data, $so_ngay, $cur_thang, $cur_nam, $cur_cang, $can_edit_iuu, $is_preview_iuu); ?>
<?php endif; ?>

<?php endif; // end if $cur_cang ?>
</div><!-- .wrap -->

<?php // ── CSS ───────────────────────────────────────────────────────────────── ?>
<style>
:root {
    --lt-navy:  #1a3a5c;
    --lt-red:   #7b1010;
    --lt-light: #eef4fb;
    --lt-border:#d2dcea;
}

/* Bộ lọc */
.lt-filter-bar { background:#fff; border:1px solid var(--lt-border); border-radius:8px; padding:12px 16px; margin-bottom:16px; box-shadow:0 1px 4px rgba(0,0,0,.05); }
.lt-filter-row { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
.lt-label { font-weight:600; color:var(--lt-navy); white-space:nowrap; font-size:13px; }
.lt-select { height:34px; padding:0 8px; border:1px solid #b5c4d8; border-radius:5px; background:#f8fbff; font-size:13px; }
.lt-sm { max-width:110px; }
.lt-btn-xem { display:flex !important; align-items:center; gap:4px; background:var(--lt-navy) !important; color:#fff !important; border-color:var(--lt-navy) !important; border-radius:5px !important; height:34px; }

/* Tabs */
.lt-tabs { display:flex; gap:0; margin-bottom:0; border-bottom:2px solid var(--lt-border); }
.lt-tab { display:flex; align-items:center; gap:6px; padding:10px 20px; font-weight:600; font-size:13px; color:#555; text-decoration:none; border-radius:8px 8px 0 0; border:1px solid transparent; border-bottom:none; transition:all .15s; }
.lt-tab:hover { background:var(--lt-light); color:var(--lt-navy); }
.lt-tab-active { border-color:var(--lt-border); background:#fff; margin-bottom:-2px; }
.lt-tab-active.lt-tab-cang { color:var(--lt-navy); border-top:3px solid var(--lt-navy); }
.lt-tab-active.lt-tab-iuu  { color:var(--lt-red);  border-top:3px solid var(--lt-red);  }
.lt-tab-count { background:#eee; border-radius:10px; padding:1px 7px; font-size:11px; font-weight:700; margin-left:4px; }
.lt-tab-active.lt-tab-cang .lt-tab-count { background:var(--lt-navy); color:#fff; }
.lt-tab-active.lt-tab-iuu  .lt-tab-count { background:var(--lt-red);  color:#fff; }

/* Grid wrapper */
.lt-grid-wrap { background:#fff; border:1px solid var(--lt-border); border-top:none; border-radius:0 0 10px 10px; padding:16px; }
.lt-grid-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:12px; }
.lt-rule-note { font-size:12px; color:#888; margin-left:10px; }
.lt-btn-save { display:inline-flex !important; align-items:center; gap:4px; }

/* Bảng cuộn ngang */
.lt-table-scroll { overflow-x:auto; }
.lt-table { border-collapse:collapse; font-size:12px; min-width:600px; white-space:nowrap; }

/* Header bảng */
.lt-head-row th { background:var(--lt-light); padding:6px 4px; text-align:center; border:1px solid var(--lt-border); font-weight:700; color:var(--lt-navy); }
.lt-th-name { min-width:140px; text-align:left !important; padding-left:10px !important; }
.lt-th-role { min-width:110px; }
.lt-th-day  { width:30px; min-width:26px; }
.lt-th-total { width:54px; min-width:50px; }
.lt-today { background:#fffde7 !important; color:#b8860b !important; font-weight:900 !important; }

/* Rows */
.lt-row { border-bottom:1px solid #f0f4fa; transition:background .1s; }
.lt-row:hover { background:var(--lt-light); }
.lt-td-name { padding:7px 10px; font-size:13px; border-right:1px solid var(--lt-border); }
.lt-td-role { padding:4px 8px; border-right:1px solid var(--lt-border); text-align:center; }

/* Cells */
.lt-cell { text-align:center; padding:4px 2px; border-right:1px solid #e8edf5; }
.lt-cell-checked { background:#ddeeff; }
.lt-cell-conflict { background:#fff0f0; cursor:not-allowed; }
.lt-cell-today { background:#fffde7 !important; }

/* Checkbox */
.lt-chk { width:16px; height:16px; cursor:pointer; accent-color:var(--lt-navy); }
.lt-tab-active.lt-tab-iuu ~ * .lt-chk { accent-color:var(--lt-red); }

/* Dots */
.lt-dot { display:inline-block; width:10px; height:10px; border-radius:50%; vertical-align:middle; }
.lt-dot-on       { background:var(--lt-navy); }
.lt-dot-conflict { background:#f0a0a0; border:1px solid var(--lt-red); }

/* Counter */
.lt-td-total { text-align:center; padding:4px 6px; border-left:2px solid var(--lt-border); font-weight:700; font-size:13px; }
.lt-count { display:inline-block; min-width:20px; }
.lt-count-warn { color:var(--lt-red); }

/* Role badge */
.lt-role-badge { display:inline-block; border-radius:10px; padding:2px 7px; font-size:11px; font-weight:600; }
.lt-role-cang_ca { background:#dce9f8; color:var(--lt-navy); }
.lt-role-to_iuu  { background:#fde8e8; color:var(--lt-red);  }

/* Footer */
.lt-form-footer { display:flex; align-items:center; justify-content:space-between; margin-top:14px; padding-top:12px; border-top:1px dashed var(--lt-border); }
.lt-legend { display:flex; align-items:center; gap:6px; font-size:12px; color:#666; }
.lt-today-sample { display:inline-block; width:14px; height:14px; background:#fffde7; border:1px solid #b8860b; vertical-align:middle; }
.lt-no-perm { color:#888; font-style:italic; padding:12px 0; }

/* Preview banner */
.lt-preview-banner {
    display:flex; align-items:center; gap:12px;
    background:#fffbea; border:1px solid #e6c84a; border-radius:8px;
    padding:10px 16px; margin-bottom:14px; font-size:13px;
}
.lt-preview-icon { font-size:22px; flex-shrink:0; }
.lt-preview-banner > div { flex:1; }
.lt-preview-cancel { flex-shrink:0; border-color:#c5a800 !important; color:#7a6000 !important; }

/* Xếp lịch tự động – details/summary */
.lt-auto-details { position:relative; }
.lt-auto-summary {
    display:inline-flex; align-items:center; gap:5px;
    cursor:pointer; background:#f0f6ff; border:1px solid #b5c9e8;
    border-radius:6px; padding:5px 12px; font-size:13px; font-weight:600;
    color:var(--lt-navy); list-style:none; user-select:none;
    transition:background .15s;
}
.lt-auto-summary::-webkit-details-marker { display:none; }
.lt-auto-summary:hover { background:#dce9f8; }
.lt-auto-details[open] .lt-auto-summary { background:#dce9f8; border-bottom-left-radius:0; border-bottom-right-radius:0; }

.lt-auto-panel {
    position:absolute; right:0; top:100%; z-index:50;
    background:#fff; border:1px solid #b5c9e8; border-top:none;
    border-radius:0 0 8px 8px; padding:14px 16px;
    box-shadow:0 4px 16px rgba(0,0,0,.12);
    min-width:360px;
}
.lt-auto-row { display:flex; align-items:flex-end; gap:10px; flex-wrap:wrap; margin-bottom:6px; }
.lt-auto-label { display:flex; flex-direction:column; gap:4px; font-size:12px; font-weight:600; color:#444; }
.lt-auto-select { height:30px; padding:0 6px; border:1px solid #b5c9e8; border-radius:5px; font-size:13px; background:#f8fbff; }
.lt-auto-num { width:64px; height:30px; padding:0 6px; border:1px solid #b5c9e8; border-radius:5px; font-size:13px; text-align:center; }
.lt-auto-btn { height:30px; font-size:13px; white-space:nowrap; }
.lt-auto-hint { font-size:11px; color:#888; margin:0; font-style:italic; }
</style>

<?php // ── JavaScript ─────────────────────────────────────────────────────────── ?>
<script>
(function(){
    var MAX = <?php echo QLSLTS_Lich_Truc::MAX_DAYS_MONTH; ?>;

    function updateCount(uid) {
        var chks = document.querySelectorAll('.lt-chk[data-uid="' + uid + '"]:checked');
        var cnt  = document.getElementById('cnt-' + uid);
        if (!cnt) return;
        cnt.textContent = chks.length;
        if (chks.length > MAX) {
            cnt.classList.add('lt-count-warn');
        } else {
            cnt.classList.remove('lt-count-warn');
        }
    }

    document.querySelectorAll('.lt-chk').forEach(function(chk) {
        chk.addEventListener('change', function() {
            updateCount(this.getAttribute('data-uid'));
        });
        // Init
        updateCount(chk.getAttribute('data-uid'));
    });

    // Cảnh báo khi submit nếu có người vượt quá giới hạn
    document.querySelectorAll('.lt-form').forEach(function(form) {
        form.addEventListener('submit', function(e) {
            var overUsers = [];
            document.querySelectorAll('[id^="cnt-"]').forEach(function(cnt) {
                if (parseInt(cnt.textContent) > MAX) {
                    var row = cnt.closest('.lt-row');
                    if (row) overUsers.push(row.querySelector('.lt-td-name strong').textContent);
                }
            });
            if (overUsers.length > 0) {
                e.preventDefault();
                alert('⚠️ Các thành viên sau đã vượt quá ' + MAX + ' ngày:\n' + overUsers.join('\n') + '\n\nVui lòng bỏ chọn bớt ngày trước khi lưu.');
            }
        });
    });
})();
</script>
