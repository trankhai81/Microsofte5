<?php
if (!defined('ABSPATH')) exit;

class QLSLTS_eCDT {

    private static $instance = null;

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->setup_ecdt_database();
        add_action('admin_init', array($this, 'handle_ecdt_upload'));
    }

    // =========================================================================
    // HELPERS QUYỀN
    // =========================================================================

    private function get_user_port_restriction() {
        $user = wp_get_current_user();
        if (!$user->ID) return 'none';

        $roles    = (array) $user->roles;
        $main_job = get_user_meta($user->ID, 'qlslts_main_job', true);

        if (in_array('administrator', $roles) || in_array($main_job, array('giam_doc', 'pho_giam_doc'))) {
            return 'all';
        }

        $manual_code = get_user_meta($user->ID, 'cang_quan_ly', true);
        if (!empty($manual_code)) return strtoupper(trim($manual_code));

        $port_id = get_user_meta($user->ID, 'cang_ca_id', true);
        if ($port_id) {
            $short_code = get_term_meta($port_id, 'ma_cang', true);
            if (!empty($short_code)) return strtoupper(trim($short_code));
            $term = get_term($port_id, 'cang_ca');
            if ($term && !is_wp_error($term)) return strtoupper($term->slug);
        }
        return 'none';
    }

    private function can_user_action() {
        return ($this->get_user_port_restriction() !== 'none');
    }

    // =========================================================================
    // KHỞI TẠO DATABASE
    // =========================================================================

    private function setup_ecdt_database() {
        global $wpdb;
        $table_ecdt    = $wpdb->prefix . 'qlslts_ecdt_log';
        $table_foreign = $wpdb->prefix . 'qlslts_tau_ngoai_tinh';
        $charset_collate = $wpdb->get_charset_collate();

        $sql_ecdt = "CREATE TABLE $table_ecdt (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            so_dang_ky varchar(55) NOT NULL,
            ten_doi_tuong varchar(255) DEFAULT '',
            thoi_gian_thuc_hien datetime NOT NULL,
            so_bien_ban varchar(100) DEFAULT '',
            loai_hoat_dong varchar(20) NOT NULL,
            nghe_khai_thac varchar(255) DEFAULT '',
            san_luong_kg float DEFAULT 0,
            san_luong_khai_bao_kg float DEFAULT 0,
            chieu_dai float DEFAULT 0,
            PRIMARY KEY  (id)
        ) $charset_collate;";

        $sql_foreign = "CREATE TABLE $table_foreign (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            so_dang_ky varchar(55) NOT NULL,
            chu_tau varchar(255) DEFAULT '',
            so_dien_thoai varchar(55) DEFAULT '',
            chieu_dai varchar(55) DEFAULT '',
            PRIMARY KEY  (id),
            UNIQUE KEY so_dang_ky (so_dang_ky)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql_ecdt);
        dbDelta($sql_foreign);
        $wpdb->query("ALTER TABLE $table_ecdt DROP INDEX IF EXISTS so_bien_ban");
    }

    // =========================================================================
    // RENDER TRANG CHÍNH
    // =========================================================================

    public function render_ecdt_page() {
        if (!$this->can_user_action()) {
            echo '<div class="wrap"><h1>Truy cập bị từ chối</h1><p>Bạn không có quyền truy cập trang này hoặc tài khoản chưa được gán mã cảng quản lý.</p></div>';
            return;
        }
        ?>
        <style type="text/css">
            .ecdt-report-table { border-collapse: collapse; width: 100%; background: #fff; border: 1px solid #ccd0d4; }
            .ecdt-report-table th { background: #f8f9fa; padding: 12px; border-bottom: 2px solid #ccd0d4; text-align: center; }
            .row-locality-header { background: #e7f3ff !important; }
            .locality-name { padding: 10px 15px !important; font-size: 14px; font-weight: bold; color: #1d2327; border-left: 4px solid #2271b1; }
            .badge-num { display: inline-block; min-width: 30px; padding: 2px 8px; border-radius: 10px; font-weight: bold; }
            .bg-grey  { background: #f0f0f1; }
            .bg-green { background: #e7f6ed; color: #111; }
            .bg-red   { background: #fcf0f1; color: #d63638; }
            .progress-bar-bg   { background: #eee; height: 8px; border-radius: 4px; margin-top: 5px; width: 120px; margin: 5px auto 0; }
            .progress-bar-fill { height: 100%; border-radius: 4px; }
            .foreign-vessel-table { width: 100%; border-collapse: collapse; margin-top: 15px; background: #fff; }
            .foreign-vessel-table th, .foreign-vessel-table td { border: 1px solid #ccd0d4; padding: 10px; text-align: left; }
            .foreign-vessel-table th { background: #f8f9fa; }
            .input-edit  { width: 100%; border: 1px solid #ddd; padding: 5px; border-radius: 3px; }
            .btn-save-mini { background: #2271b1; color: #fff; border: none; padding: 5px 10px; border-radius: 3px; cursor: pointer; }
            .btn-save-mini:hover { background: #135e96; }
        </style>
        <?php
        $current_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'import';
        ?>
        <div class="wrap">
            <h1>📡 Thống kê hiện trạng thực hiện hệ thống truy xuất nguồn gốc thủy sản điện tử eCDT trên địa bàn tỉnh Nghệ An</h1>

            <h2 class="nav-tab-wrapper">
                <a href="?page=qlslts-ecdt&tab=import"       class="nav-tab <?php echo $current_tab == 'import'      ? 'nav-tab-active' : ''; ?>">📥 Nhập dữ liệu</a>
                <a href="?page=qlslts-ecdt&tab=summary_all"  class="nav-tab <?php echo $current_tab == 'summary_all' ? 'nav-tab-active' : ''; ?>">🌍 Thống kê tổng</a>
                <a href="?page=qlslts-ecdt&tab=report"       class="nav-tab <?php echo $current_tab == 'report'      ? 'nav-tab-active' : ''; ?>">📊 Thống kê tàu trong tỉnh</a>
                <a href="?page=qlslts-ecdt&tab=foreign"      class="nav-tab <?php echo $current_tab == 'foreign'     ? 'nav-tab-active' : ''; ?>">🚢 Thống kê tàu ngoại tỉnh</a>
            </h2>

            <?php if (isset($_GET['upload_success'])) : ?>
                <div class="updated notice is-dismissible"><p>✅ Đã nạp dữ liệu thành công! Hệ thống đã tự động phân loại tàu nội tỉnh và tàu ngoại tỉnh.</p></div>
            <?php endif; ?>
            <?php if (isset($_GET['delete_success'])) : ?>
                <div class="updated notice is-dismissible" style="border-left-color: #d63638;"><p>🔥 Đã xóa thành công <strong><?php echo intval($_GET['delete_success']); ?></strong> bản ghi nhật ký eCDT trong khoảng thời gian đã chọn.</p></div>
            <?php endif; ?>
            <?php if (isset($_GET['update_success'])) : ?>
                <div class="updated notice is-dismissible"><p>💾 Đã cập nhật thông tin tàu ngoại tỉnh thành công.</p></div>
            <?php endif; ?>

            <div style="margin-top: 20px;">
                <?php if ($current_tab == 'import') : ?>
                    <?php $this->render_tab_import(); ?>

                <?php elseif ($current_tab == 'summary_all') : ?>
                    <?php $this->render_tab_summary_all(); ?>

                <?php elseif ($current_tab == 'report') : ?>
                    <?php $this->render_tab_report(); ?>

                <?php elseif ($current_tab == 'foreign') : ?>
                    <?php $this->render_tab_foreign(); ?>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    // =========================================================================
    // TAB: NHẬP DỮ LIỆU
    // =========================================================================

    private function render_tab_import() {
        ?>
        <div style="background:#fff; padding:20px; border:1px solid #ccd0d4; max-width: 800px;">
            <h2>1. Tải lên Danh sách eCDT (.xlsx)</h2>
            <form method="post" enctype="multipart/form-data">
                <?php wp_nonce_field('qlslts_ecdt_upload_nonce'); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="ecdt_type">Loại danh sách:</label></th>
                        <td>
                            <select name="ecdt_type" id="ecdt_type" style="min-width:200px;">
                                <option value="roi_cang">📤 Danh sách Tàu Rời cảng</option>
                                <option value="cap_cang">📥 Danh sách Tàu Cập cảng</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ecdt_file">Chọn tệp Excel:</label></th>
                        <td><input type="file" name="ecdt_file" id="ecdt_file" accept=".xlsx" required></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ecdt_default_date">Ngày gán cho tàu thiếu thông tin:</label></th>
                        <td>
                            <input type="date" name="ecdt_default_date" id="ecdt_default_date" value="<?php echo date('Y-m-d'); ?>">
                            <p class="description">Gán cho các tàu thiếu ngày tháng/số biên bản để chúng rơi đúng vào mốc báo cáo.</p>
                        </td>
                    </tr>
                </table>
                <p class="submit">
                    <input type="submit" name="qlslts_upload_ecdt" class="button button-primary" value="Tải lên tệp RỜI CẢNG & CẬP CẢNG">
                </p>
            </form>
        </div>

        <div style="background:#fff; padding:20px; border:1px solid #d63638; margin-top:30px; max-width: 800px;">
            <h2 style="color: #d63638;">⚠️ Xóa dữ liệu Nhật ký eCDT theo thời gian</h2>
            <p>Lưu ý: Hành động này sẽ xóa vĩnh viễn dữ liệu Rời cảng/Cập cảng trong khoảng thời gian đã chọn.</p>
            <form method="post" onsubmit="return confirm('CẢNH BÁO: Bạn có chắc chắn muốn xóa toàn bộ nhật ký trong khoảng thời gian này?');">
                <?php wp_nonce_field('qlslts_ecdt_delete_nonce'); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row">Khoảng thời gian xóa:</th>
                        <td>Từ <input type="date" name="del_from_date" required> Đến <input type="date" name="del_to_date" required></td>
                    </tr>
                </table>
                <p class="submit">
                    <input type="submit" name="qlslts_delete_ecdt_range" class="button button-secondary" style="color: #d63638; border-color: #d63638;" value="Xác nhận xóa dữ liệu">
                </p>
            </form>
        </div>
        <?php
    }

    // =========================================================================
    // TAB: THỐNG KÊ TỔNG
    // =========================================================================

    private function render_tab_summary_all() {
        global $wpdb;
        $table_log     = $wpdb->prefix . 'qlslts_ecdt_log';
        $table_v       = $wpdb->prefix . 'qlslts_tau_ca';
        $table_foreign = $wpdb->prefix . 'qlslts_tau_ngoai_tinh';

        $f_date = isset($_GET['f_date']) ? sanitize_text_field($_GET['f_date']) : date('Y-m-01');
        $t_date = isset($_GET['t_date']) ? sanitize_text_field($_GET['t_date']) : date('Y-m-d');

        $u_res = $this->get_user_port_restriction();
        $p_sql = ($u_res === 'all') ? "" : $wpdb->prepare(" AND l.so_bien_ban LIKE %s", '%/' . $u_res . '%');

        // FIX TIMEOUT: Nạp dữ liệu 1 lần thay vì query trong từng vòng lặp nhóm
        $gps = [
            ['l' => '6m ≤ L < 12m',  'min' => 6,  'max' => 11.99, 'key' => '6-12'],
            ['l' => '12m ≤ L < 15m', 'min' => 12, 'max' => 14.99, 'key' => '12-15'],
            ['l' => '15m ≤ L < 24m', 'min' => 15, 'max' => 23.99, 'key' => '15-24'],
            ['l' => 'L ≥ 24m',       'min' => 24, 'max' => 999,   'key' => 'ge24'],
        ];

        // Nạp 1 lần: Tổng tàu NA theo chiều dài
        $na_totals_raw = $wpdb->get_results(
            "SELECT CAST(chieu_dai_tau AS DECIMAL(10,2)) as len, COUNT(*) as cnt
             FROM $table_v WHERE so_dang_ky LIKE 'NA%'
             GROUP BY len", ARRAY_A
        );
        // Nạp 1 lần: Tàu NA đã làm trong kỳ
        $na_done_raw = $wpdb->get_results($wpdb->prepare(
            "SELECT CAST(v.chieu_dai_tau AS DECIMAL(10,2)) as len, COUNT(DISTINCT v.id) as cnt
             FROM $table_v v
             WHERE v.so_dang_ky LIKE 'NA%'
             AND EXISTS (
                 SELECT 1 FROM $table_log l
                 WHERE REPLACE(REPLACE(REPLACE(UPPER(l.so_dang_ky),'-',''),' ',''),'TS','') = REPLACE(REPLACE(REPLACE(UPPER(v.so_dang_ky),'-',''),' ',''),'TS','')
                 AND l.thoi_gian_thuc_hien BETWEEN %s AND %s $p_sql
             )
             GROUP BY len",
            $f_date . ' 00:00:00', $t_date . ' 23:59:59'
        ), ARRAY_A);
        // Nạp 1 lần: Tàu ngoại tỉnh đã làm
        $for_done_raw = $wpdb->get_results($wpdb->prepare(
            "SELECT COALESCE(NULLIF(CAST(f.chieu_dai AS DECIMAL(10,2)), 0), CAST(l.chieu_dai AS DECIMAL(10,2))) as len,
                    COUNT(DISTINCT l.so_dang_ky) as cnt
             FROM $table_log l
             LEFT JOIN $table_foreign f ON REPLACE(REPLACE(REPLACE(UPPER(l.so_dang_ky),'-',''),' ',''),'TS','') = REPLACE(REPLACE(REPLACE(UPPER(f.so_dang_ky),'-',''),' ',''),'TS','')
             WHERE l.so_dang_ky NOT LIKE 'NA%'
             AND l.thoi_gian_thuc_hien BETWEEN %s AND %s $p_sql
             GROUP BY len",
            $f_date . ' 00:00:00', $t_date . ' 23:59:59'
        ), ARRAY_A);

        // Hàm gom dữ liệu vào bucket nhóm chiều dài
        $bucket = function($len, $gps_list) {
            $len = floatval($len);
            foreach ($gps_list as $g) {
                if ($len >= $g['min'] && $len <= $g['max']) return $g['key'];
            }
            return null;
        };

        $na_total_by_grp = []; $na_done_by_grp = []; $for_done_by_grp = [];
        foreach ($gps as $g) {
            $na_total_by_grp[$g['key']] = 0;
            $na_done_by_grp[$g['key']]  = 0;
            $for_done_by_grp[$g['key']] = 0;
        }
        foreach ($na_totals_raw as $r) { $k = $bucket($r['len'], $gps); if ($k) $na_total_by_grp[$k] += $r['cnt']; }
        foreach ($na_done_raw   as $r) { $k = $bucket($r['len'], $gps); if ($k) $na_done_by_grp[$k]  += $r['cnt']; }
        foreach ($for_done_raw  as $r) { $k = $bucket($r['len'], $gps); if ($k) $for_done_by_grp[$k] += $r['cnt']; }
        ?>
        <div style="background:#fff; padding:20px; border:1px solid #ccd0d4; margin-bottom: 20px;">
            <h2>Báo cáo tổng hợp kết quả thực hiện eCDT (Toàn bộ tàu hoạt động)</h2>
            <form method="get" style="display:flex; gap:10px; align-items:flex-end; margin-bottom:20px;">
                <input type="hidden" name="page" value="qlslts-ecdt">
                <input type="hidden" name="tab"  value="summary_all">
                <div><label>Từ ngày:</label><br><input type="date" name="f_date" value="<?php echo $f_date; ?>"></div>
                <div><label>Đến ngày:</label><br><input type="date" name="t_date" value="<?php echo $t_date; ?>"></div>
                <button type="submit" class="button button-primary">Xem báo cáo</button>
                <a href="<?php echo wp_nonce_url(add_query_arg(['export_summary_all' => 1, 'f_date' => $f_date, 't_date' => $t_date]), 'ecdt_export_nonce'); ?>"
                   class="button button-secondary" style="background:#2271b1; color:#fff; border:none;">📥 Báo cáo tổng kết</a>
            </form>

            <table class="ecdt-report-table">
                <thead>
                    <tr>
                        <th>Nhóm chiều dài tàu</th>
                        <th>Tàu Nghệ An (Đã làm / Tổng)</th>
                        <th>Tàu Ngoại tỉnh (Đã làm)</th>
                        <th style="background:#e7f3ff;">Tổng số tàu đã thực hiện</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $grand_na_done = 0; $grand_na_total = 0; $grand_for_done = 0;
                foreach ($gps as $g) :
                    $na_done  = $na_done_by_grp[$g['key']];
                    $na_total = $na_total_by_grp[$g['key']];
                    $for_done = $for_done_by_grp[$g['key']];
                    $row_total = $na_done + $for_done;
                    $grand_na_done  += $na_done;
                    $grand_na_total += $na_total;
                    $grand_for_done += $for_done;
                    $pct = ($na_total > 0) ? round(($na_done / $na_total) * 100, 1) : 0;
                ?>
                    <tr>
                        <td style="padding-left:15px; font-weight:bold;"><?php echo $g['l']; ?></td>
                        <td align="center">
                            <span class="badge-num bg-green"><?php echo $na_done; ?></span> /
                            <span class="badge-num bg-grey"><?php echo $na_total; ?></span>
                            <br><small>(Chấp hành: <?php echo $pct; ?>%)</small>
                        </td>
                        <td align="center"><span class="badge-num bg-green"><?php echo $for_done; ?></span></td>
                        <td align="center" style="background:#f9f9f9;"><strong><?php echo $row_total; ?> con tàu</strong></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="background:#eee; font-weight:bold;">
                        <td align="right">TỔNG:</td>
                        <td align="center"><?php echo $grand_na_done; ?> / <?php echo $grand_na_total; ?></td>
                        <td align="center"><?php echo $grand_for_done; ?></td>
                        <td align="center" style="background:#e7f3ff; color:#2271b1; font-size:16px;"><?php echo ($grand_na_done + $grand_for_done); ?> tàu</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <?php
    }

    // =========================================================================
    // TAB: THỐNG KÊ TÀU TRONG TỈNH
    // =========================================================================

    private function render_tab_report() {
        $from_date = isset($_GET['from_date']) ? sanitize_text_field($_GET['from_date']) : date('Y-m-01');
        $to_date   = isset($_GET['to_date'])   ? sanitize_text_field($_GET['to_date'])   : date('Y-m-d');
        $user_res  = $this->get_user_port_restriction();
        ?>
        <div style="background:#fff; padding:20px; border:1px solid #ccd0d4;">
            <h2>Báo cáo thực hiện hệ thống eCDT của tàu cá tỉnh Nghệ An</h2>
            <form method="get" style="margin-bottom:20px; display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap;">
                <input type="hidden" name="page" value="qlslts-ecdt">
                <input type="hidden" name="tab"  value="report">
                <div><label>Từ ngày:</label><br><input type="date" name="from_date" value="<?php echo $from_date; ?>"></div>
                <div><label>Đến ngày:</label><br><input type="date" name="to_date" value="<?php echo $to_date; ?>"></div>
                <button type="submit" class="button button-primary">Xem báo cáo</button>

                <?php if ($user_res === 'all') :
                    $list_all_ports = get_terms(array('taxonomy' => 'cang_ca', 'hide_empty' => false));
                ?>
                    <div>
                        <label>Lọc theo Cảng:</label><br>
                        <select name="filter_port">
                            <option value="">-- Toàn tỉnh --</option>
                            <?php foreach ($list_all_ports as $p) : ?>
                                <option value="<?php echo strtoupper($p->slug); ?>" <?php selected(isset($_GET['filter_port']) ? $_GET['filter_port'] : '', strtoupper($p->slug)); ?>><?php echo $p->name; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <?php
                $fp_val = !empty($_GET['filter_port']) ? sanitize_text_field($_GET['filter_port']) : '';
                $export_report_url = wp_nonce_url(
                    admin_url('admin.php?page=qlslts-ecdt&tab=report&export_report=1&from_date=' . $from_date . '&to_date=' . $to_date . (!empty($fp_val) ? '&filter_port=' . $fp_val : '')),
                    'ecdt_export_nonce'
                );
                $export_done_url = wp_nonce_url(
                    add_query_arg(['export_vessels_status' => 'done', 'from_date' => $from_date, 'to_date' => $to_date]),
                    'ecdt_export_nonce'
                );
                $export_pending_url = wp_nonce_url(
                    add_query_arg(['export_vessels_status' => 'pending', 'from_date' => $from_date, 'to_date' => $to_date]),
                    'ecdt_export_nonce'
                );
                ?>
                <a href="<?php echo $export_report_url; ?>"   class="button button-secondary" style="background:#2271b1; color:#fff; border-color:#2271b1;">📥 Báo cáo tổng hợp</a>
                <a href="<?php echo $export_done_url; ?>"     class="button button-secondary" style="background:#46b450; color:#fff; border-color:#46b450;">📥 Danh sách tàu ĐÃ làm eCDT</a>
                <a href="<?php echo $export_pending_url; ?>"  class="button button-secondary" style="background:#d63638; color:#fff; border-color:#d63638;">📥 Danh sách tàu CHƯA làm eCDT</a>
                <?php
$export_word_url = wp_nonce_url(
    admin_url('admin.php?page=qlslts-ecdt&tab=report&export_ecdt_word=1'
        . '&from_date=' . $from_date
        . '&to_date=' . $to_date
        . (!empty($fp_val) ? '&filter_port=' . $fp_val : '')),
    'ecdt_export_nonce'
);
?>
<a href="<?php echo $export_word_url; ?>" class="button button-secondary" style="background:#2271b1; color:#fff; border-color:#2271b1;">📄 Tải Báo cáo (FILE WORD)</a>
                <a href="?page=qlslts-ecdt&tab=report" class="button">Làm mới</a>
            </form>

            <?php $this->render_ecdt_report_logic($from_date, $to_date); ?>
        </div>
        <?php
    }

    // =========================================================================
    // TAB: THỐNG KÊ TÀU NGOẠI TỈNH
    // =========================================================================

    private function render_tab_foreign() {
        global $wpdb;
        $table_log    = $wpdb->prefix . 'qlslts_ecdt_log';
        $table_dm_tinh = $wpdb->prefix . 'qlslts_dm_tinh';

        $f_date = isset($_GET['f_date']) ? sanitize_text_field($_GET['f_date']) : date('Y-m-01');
        $t_date = isset($_GET['t_date']) ? sanitize_text_field($_GET['t_date']) : date('Y-m-d');

        $provinces_db  = $wpdb->get_results("SELECT ma_tau, ten_tinh FROM $table_dm_tinh");
        $province_map  = [];
        if ($provinces_db) {
            foreach ($provinces_db as $row) {
                $province_map[strtoupper(trim($row->ma_tau))] = $row->ten_tinh;
            }
        }

        $port_res = $this->get_user_port_restriction();
        $f_port   = '';
        if ($port_res === 'all') {
            $f_port = isset($_GET['filter_port']) ? sanitize_text_field($_GET['filter_port']) : '';
        }

        $port_sql_foreign = "";
        if ($port_res !== 'all') {
            $port_sql_foreign = $wpdb->prepare(" AND l.so_bien_ban LIKE %s", '%' . $port_res . '%');
        } elseif (!empty($f_port)) {
            $port_sql_foreign = $wpdb->prepare(" AND l.so_bien_ban LIKE %s", '%' . $f_port . '%');
        }

        $summary = $wpdb->get_results($wpdb->prepare(
            "SELECT UPPER(SUBSTRING_INDEX(REPLACE(l.so_dang_ky,' ',''), '-', 1)) as ma_key,
                    COUNT(DISTINCT l.so_dang_ky) as sl
             FROM $table_log l
             WHERE l.so_dang_ky NOT LIKE 'NA%'
               AND l.thoi_gian_thuc_hien BETWEEN %s AND %s
               $port_sql_foreign
             GROUP BY ma_key
             ORDER BY sl DESC",
            $f_date . ' 00:00:00', $t_date . ' 23:59:59'
        ));
        ?>
        <div style="background:#fff; padding:20px; border:1px solid #ccd0d4; margin-bottom: 20px;">
            <form method="get" style="display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap;">
                <input type="hidden" name="page" value="qlslts-ecdt">
                <input type="hidden" name="tab"  value="foreign">
                <div><label>Hoạt động từ ngày:</label><br><input type="date" name="f_date" value="<?php echo $f_date; ?>"></div>
                <div><label>Đến ngày:</label><br><input type="date" name="t_date" value="<?php echo $t_date; ?>"></div>

                <?php if ($port_res === 'all') :
                    $list_ports_f = get_terms(array('taxonomy' => 'cang_ca', 'hide_empty' => false));
                ?>
                    <div>
                        <label>Lọc theo Cảng:</label><br>
                        <select name="filter_port">
                            <option value="">-- Toàn tỉnh --</option>
                            <?php foreach ($list_ports_f as $p) : ?>
                                <option value="<?php echo strtoupper($p->slug); ?>" <?php selected($f_port, strtoupper($p->slug)); ?>><?php echo $p->name; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <button type="submit" class="button button-primary">Lọc dữ liệu</button>
                <?php
                $export_for_url = wp_nonce_url(
                    admin_url('admin.php?page=qlslts-ecdt&tab=foreign&export_all_foreign=1&f_date=' . $f_date . '&t_date=' . $t_date . (!empty($f_port) ? '&filter_port=' . $f_port : '')),
                    'ecdt_export_nonce'
                );
                ?>
                <a href="<?php echo $export_for_url; ?>" class="button button-secondary" style="background:#46b450; color:#fff; border-color:#46b450;">📥 Tải file Excel (Theo lọc)</a>
                <a href="?page=qlslts-ecdt&tab=foreign" class="button">Xóa lọc</a>
            </form>
        </div>

        <div style="background:#fff; padding:20px; border:1px solid #ccd0d4;">
            <h2>🚢 Thống kê Tàu ngoại tỉnh hoạt động trong kỳ</h2>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th style="width:50px;">STT</th>
                        <th>Tỉnh / Thành phố (Theo danh mục Tàu cá)</th>
                        <th style="text-align:center; width:100px;">Mã hiệu</th>
                        <th style="text-align:center; width:150px;">Số lượng tàu</th>
                        <th style="text-align:center; width:200px;">Hành động</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $stt = 1; $has_data = false;
                if ($summary) :
                    foreach ($summary as $s) :
                        $ma = strtoupper($s->ma_key);
                        if (empty($ma) || is_numeric($ma)) continue;
                        $has_data = true;
                        $ten_tinh_hien_thi = isset($province_map[$ma]) ? $province_map[$ma] : 'Tỉnh khác (Mã hiệu: ' . $ma . ')';
                        $export_province_url = wp_nonce_url(
                            admin_url('admin.php?page=qlslts-ecdt&tab=foreign&export_province=' . $ma . '&f_date=' . $f_date . '&t_date=' . $t_date . (!empty($f_port) ? '&filter_port=' . $f_port : '')),
                            'ecdt_export_nonce'
                        );
                ?>
                        <tr>
                            <td><?php echo $stt++; ?></td>
                            <td><strong><?php echo esc_html($ten_tinh_hien_thi); ?></strong></td>
                            <td align="center"><code><?php echo esc_html($ma); ?></code></td>
                            <td align="center"><span class="badge-num bg-grey"><?php echo $s->sl; ?></span></td>
                            <td align="center">
                                <a href="<?php echo $export_province_url; ?>" class="button button-small">📥 Tải danh sách chi tiết</a>
                            </td>
                        </tr>
                <?php
                    endforeach;
                endif;
                if (!$has_data) :
                ?>
                    <tr><td colspan="5" align="center">Không tìm thấy dữ liệu tàu ngoại tỉnh hoạt động trong thời gian này.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    // =========================================================================
    // XỬ LÝ UPLOAD / EXPORT (admin_init)
    // =========================================================================

    public function handle_ecdt_upload() {
        global $wpdb;
        $table_log     = $wpdb->prefix . 'qlslts_ecdt_log';
        $table_foreign = $wpdb->prefix . 'qlslts_tau_ngoai_tinh';
        $table_v       = $wpdb->prefix . 'qlslts_tau_ca';

        // --- XÓA TOÀN BỘ ---
        if (isset($_POST['qlslts_clear_all_ecdt_data'])) {
            check_admin_referer('qlslts_clear_all_ecdt_nonce');
            if (!$this->can_user_action()) return;
            $wpdb->query("TRUNCATE TABLE $table_log");
            $wpdb->query("TRUNCATE TABLE $table_foreign");
            wp_redirect(admin_url('admin.php?page=qlslts-ecdt&tab=import&update_success=1'));
            exit;
        }

        // --- XÓA THEO KHOẢNG THỜI GIAN ---
        if (isset($_POST['qlslts_delete_ecdt_range'])) {
            check_admin_referer('qlslts_ecdt_delete_nonce');
            if (!$this->can_user_action()) return;
            $del_from      = sanitize_text_field($_POST['del_from_date']) . ' 00:00:00';
            $del_to        = sanitize_text_field($_POST['del_to_date'])   . ' 23:59:59';
            $u_restriction = $this->get_user_port_restriction();
            $port_del_sql  = ($u_restriction === 'all') ? "" : $wpdb->prepare(" AND so_bien_ban LIKE %s", '%/' . $u_restriction);
            $result        = $wpdb->query($wpdb->prepare("DELETE FROM $table_log WHERE thoi_gian_thuc_hien BETWEEN %s AND %s $port_del_sql", $del_from, $del_to));
            $wpdb->query("DELETE f FROM $table_foreign f WHERE NOT EXISTS (SELECT 1 FROM $table_log l WHERE l.so_dang_ky = f.so_dang_ky)");
            wp_cache_flush();
            wp_redirect(admin_url('admin.php?page=qlslts-ecdt&tab=import&delete_success=' . ($result !== false ? $result : 0)));
            exit;
        }

        // --- XUẤT FILE: Kiểm tra nonce chung cho tất cả export ---
        $is_export = isset($_GET['export_province'])
            || isset($_GET['export_all_foreign'])
            || isset($_GET['export_report'])
            || isset($_GET['export_sum_type'])
            || isset($_GET['export_vessels_status'])
            || isset($_GET['export_summary_all'])
            || isset($_GET['export_ecdt_word']);

        if ($is_export) {
            // FIX BẢO MẬT: Kiểm tra nonce trước khi xử lý bất kỳ export nào
            if (!check_admin_referer('ecdt_export_nonce')) {
                wp_die('Yêu cầu không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.');
            }
            if (!$this->can_user_action()) return;

            $this->handle_exports($table_log, $table_foreign, $table_v);
            return;
        }

        // --- IMPORT FILE EXCEL ---
        if (!isset($_POST['qlslts_upload_ecdt'])) return;
        check_admin_referer('qlslts_ecdt_upload_nonce');
        if (!$this->can_user_action()) wp_die('Bạn không có quyền nạp dữ liệu.');
        if (!isset($_FILES['ecdt_file']) || $_FILES['ecdt_file']['error'] !== UPLOAD_ERR_OK) return;
        if (!class_exists('SimpleXLSX')) { require_once QLSLTS_PLUGIN_DIR . 'includes/SimpleXLSX.php'; }

        if ($xlsx = \Shuchkin\SimpleXLSX::parse($_FILES['ecdt_file']['tmp_name'])) {
            $rows = $xlsx->rows();
            $type = sanitize_text_field($_POST['ecdt_type']);

            // Kiểm tra nhầm tệp
            $header_title = isset($rows[0][0]) ? mb_strtoupper($rows[0][0], 'UTF-8') : '';
            if ($type === 'roi_cang' && strpos($header_title, 'CẬP CẢNG') !== false) {
                wp_die('<h3>❌ Lỗi nhầm tệp:</h3> Bạn đang chọn loại <strong>"Danh sách Tàu Rời cảng"</strong> nhưng tệp tải lên là danh sách <strong>"CẬP CẢNG"</strong>.<br><br><a href="javascript:history.back()" class="button">Quay lại</a>');
            }
            if ($type === 'cap_cang' && strpos($header_title, 'RỜI CẢNG') !== false) {
                wp_die('<h3>❌ Lỗi nhầm tệp:</h3> Bạn đang chọn loại <strong>"Danh sách Tàu Cập cảng"</strong> nhưng tệp tải lên là danh sách <strong>"RỜI CẢNG"</strong>.<br><br><a href="javascript:history.back()" class="button">Quay lại</a>');
            }

            array_shift($rows);
            array_shift($rows);

            $u_port       = $this->get_user_port_restriction();
            $port_id      = ($u_port !== 'all' && $u_port !== 'none') ? $u_port : '';
            $default_date = !empty($_POST['ecdt_default_date']) ? sanitize_text_field($_POST['ecdt_default_date']) : date('Y-m-d');

            // FIX LỖI STATIC: Dùng biến thường, reset trước vòng lặp, không dùng static
            $last_bb_num    = 0;
            $last_bb_suffix = '';

            foreach ($rows as $data) {
                $sdk = strtoupper(trim($data[0] ?? ''));
                if (empty($sdk) || !preg_match('/^[A-Z]{2,}/i', $sdk)) continue;

                $owner  = trim($data[1] ?? '');
                $bb_raw = ($type === 'roi_cang') ? trim($data[4] ?? '') : trim($data[6] ?? '');

                // Xử lý số biên bản
                if (!empty($bb_raw)) {
                    $bb = $bb_raw;
                    if ($port_id && strpos(strtoupper($bb), strtoupper($port_id)) === false) {
                        $bb .= '/' . $port_id;
                    }
                    if (preg_match('/^(\d+)/', $bb_raw, $matches)) {
                        $last_bb_num    = (int)$matches[1];
                        $last_bb_suffix = str_replace($matches[1], '', $bb_raw);
                    }
                } else {
                    if ($last_bb_num > 0) {
                        $last_bb_num++;
                        $bb = $last_bb_num . $last_bb_suffix;
                        if ($port_id && strpos(strtoupper($bb), strtoupper($port_id)) === false) {
                            $bb .= '/' . $port_id;
                        }
                    } else {
                        $unique_id = str_replace('.', '', microtime(true));
                        $bb        = "BB-AUTO-" . ($port_id ?: 'ALL') . "-" . $unique_id . "-" . $sdk;
                    }
                }

                // Lấy thông tin tàu từ danh mục (fallback)
                $vessel_info = $wpdb->get_row($wpdb->prepare(
                    "SELECT chieu_dai_tau, nghe_chinh FROM $table_v
                     WHERE REPLACE(REPLACE(UPPER(so_dang_ky),'-',''),' ','') = %s",
                    str_replace(['-', ' '], '', $sdk)
                ));

                if ($type === 'roi_cang') {
                    $tg_raw   = !empty($data[3]) ? trim($data[3]) : trim($data[2]);
                    $d_obj    = DateTime::createFromFormat('d/m/Y H:i', $tg_raw);
                    $tg_db    = $d_obj ? $d_obj->format('Y-m-d H:i:s') : $default_date . ' 08:00:00';
                    $nghe_excel = trim($data[5] ?? '');
                    $final_nghe = !empty($nghe_excel) ? $nghe_excel : ($vessel_info ? $vessel_info->nghe_chinh : '');
                    $final_cd   = $vessel_info ? floatval($vessel_info->chieu_dai_tau) : 0;

                    $wpdb->insert($table_log, [
                        'so_dang_ky'           => $sdk,
                        'ten_doi_tuong'        => $owner,
                        'thoi_gian_thuc_hien'  => $tg_db,
                        'so_bien_ban'          => $bb,
                        'loai_hoat_dong'       => 'roi_cang',
                        'san_luong_khai_bao_kg'=> 0,
                        'san_luong_kg'         => 0,
                        'chieu_dai'            => $final_cd,
                        'nghe_khai_thac'       => $final_nghe,
                    ]);
                } elseif ($type === 'cap_cang') {
                    $tg_raw   = trim($data[2] ?? '');
                    $d_obj    = DateTime::createFromFormat('H:i d/m/Y', $tg_raw);
                    if (!$d_obj) $d_obj = DateTime::createFromFormat('d/m/Y H:i', $tg_raw);
                    $tg_db    = $d_obj ? $d_obj->format('Y-m-d H:i:s') : $default_date . ' 08:00:00';
                    $cd_val   = floatval(str_replace(',', '.', $data[5] ?? 0));
                    $final_cd = ($cd_val > 0) ? $cd_val : ($vessel_info ? floatval($vessel_info->chieu_dai_tau) : 0);
                    $nghe_excel = trim($data[7] ?? '');
                    $final_nghe = !empty($nghe_excel) ? $nghe_excel : ($vessel_info ? $vessel_info->nghe_chinh : '');

                    $wpdb->insert($table_log, [
                        'so_dang_ky'           => $sdk,
                        'ten_doi_tuong'        => $owner,
                        'thoi_gian_thuc_hien'  => $tg_db,
                        'so_bien_ban'          => $bb,
                        'loai_hoat_dong'       => 'cap_cang',
                        'san_luong_khai_bao_kg'=> floatval(str_replace(',', '.', $data[3] ?? 0)),
                        'san_luong_kg'         => floatval(str_replace(',', '.', $data[4] ?? 0)),
                        'chieu_dai'            => $final_cd,
                        'nghe_khai_thac'       => $final_nghe,
                    ]);
                }
            }

            wp_cache_flush();
            wp_redirect(add_query_arg('upload_success', '1', menu_page_url('qlslts-ecdt', false)));
            exit;
        }
    }

    // =========================================================================
    // XỬ LÝ TẤT CẢ CÁC LỆNH XUẤT FILE (ĐÃ CÓ NONCE)
    // =========================================================================

    private function handle_exports($table_log, $table_foreign, $table_v) {
        global $wpdb;
        if (!class_exists('SimpleXLSXGen')) { require_once QLSLTS_PLUGIN_DIR . 'includes/SimpleXLSXGen.php'; }

        $port_res = $this->get_user_port_restriction();

        // --- XUẤT TÀU NGOẠI TỈNH THEO TỈNH hoặc TOÀN BỘ ---
        if (isset($_GET['export_province']) || isset($_GET['export_all_foreign'])) {
            $f_date   = sanitize_text_field($_GET['f_date'] ?? date('Y-m-01'));
            $t_date   = sanitize_text_field($_GET['t_date'] ?? date('Y-m-d'));
            $ma_tinh  = isset($_GET['export_province']) ? strtoupper(sanitize_text_field($_GET['export_province'])) : '';
            $f_port   = ($port_res === 'all') ? sanitize_text_field($_GET['filter_port'] ?? '') : '';

            $port_filter  = ($port_res !== 'all') ? $wpdb->prepare(" AND l.so_bien_ban LIKE %s", '%/' . $port_res) : (!empty($f_port) ? $wpdb->prepare(" AND l.so_bien_ban LIKE %s", '%' . $f_port . '%') : "");
            $where_clause = $ma_tinh ? $wpdb->prepare("WHERE l.so_dang_ky LIKE %s", $ma_tinh . '-%') : "WHERE l.so_dang_ky NOT LIKE 'NA%'";

            $results = $wpdb->get_results($wpdb->prepare(
                "SELECT l.so_dang_ky,
                        MAX(COALESCE(NULLIF(f.chu_tau,''), l.ten_doi_tuong)) as chu_tau,
                        MAX(COALESCE(NULLIF(CAST(f.chieu_dai AS DECIMAL(10,2)),0), l.chieu_dai)) as chieu_dai,
                        MAX(f.so_dien_thoai) as so_dien_thoai
                 FROM $table_log l
                 LEFT JOIN $table_foreign f ON REPLACE(REPLACE(REPLACE(UPPER(l.so_dang_ky),'-',''),' ',''),'TS','') = REPLACE(REPLACE(REPLACE(UPPER(f.so_dang_ky),'-',''),' ',''),'TS','')
                 $where_clause $port_filter
                 AND l.thoi_gian_thuc_hien BETWEEN %s AND %s
                 GROUP BY l.so_dang_ky ORDER BY l.so_dang_ky ASC",
                $f_date . ' 00:00:00', $t_date . ' 23:59:59'
            ), ARRAY_A);

            $report_title = $ma_tinh ? "DANH SÁCH TÀU CÁ TỈNH $ma_tinh HOẠT ĐỘNG TẠI NGHỆ AN" : "DANH SÁCH TÀU NGOẠI TỈNH HOẠT ĐỘNG TẠI NGHỆ AN";
            $time_label   = "Kỳ báo cáo: Từ " . date('d/m/Y', strtotime($f_date)) . " đến " . date('d/m/Y', strtotime($t_date));
            $s_title = '<style font-size="14" font-style="bold" align="center">';
            $s_h     = '<style fill="#E7F3FF" border="#333333" align="center"><b>';
            $s_b     = '<style border="#333333">';

            $final_data = [
                [$s_title . $report_title . '</style>', '', '', ''],
                ['<style align="center">' . $time_label . '</style>', '', '', ''],
                [''],
                [$s_h.'Số đăng ký</b></style>', $s_h.'Chủ tàu/Thuyền trưởng</b></style>', $s_h.'Chiều dài (m)</b></style>', $s_h.'Số điện thoại</b></style>'],
            ];
            if ($results) {
                foreach ($results as $res) {
                    $final_data[] = [$s_b.$res['so_dang_ky'].'</style>', $s_b.$res['chu_tau'].'</style>', $s_b.$res['chieu_dai'].'</style>', $s_b.$res['so_dien_thoai'].'</style>'];
                }
            } else {
                $final_data[] = ['Không có dữ liệu trong khoảng thời gian này', '', '', ''];
            }
            \Shuchkin\SimpleXLSXGen::fromArray($final_data)->downloadAs($ma_tinh ? "Bao_cao_tau_ngoai_tinh_$ma_tinh.xlsx" : "Bao_cao_tong_hop_tau_ngoai_tinh.xlsx");
            exit;
        }

        // --- XUẤT BÁO CÁO TỔNG HỢP THEO XÃ ---
        if (isset($_GET['export_report'])) {
            $from = sanitize_text_field($_GET['from_date'] ?? date('Y-m-01'));
            $to   = sanitize_text_field($_GET['to_date']   ?? date('Y-m-d'));
            $f_port = ($port_res === 'all') ? sanitize_text_field($_GET['filter_port'] ?? '') : '';

            $port_label = "Toàn tỉnh Nghệ An";
            if ($port_res !== 'all' && $port_res !== 'none') {
                $port_label = "Cảng cá: " . $port_res;
            } elseif (!empty($f_port)) {
                $port_label = "Cảng cá: " . $f_port;
            }

            // FIX SCOPE: $p_sql được tính ngay tại đây, không phụ thuộc scope ngoài
            if ($port_res !== 'all') {
                $p_sql = $wpdb->prepare(" AND e.so_bien_ban LIKE %s", '%/' . $port_res);
            } elseif (!empty($f_port)) {
                $p_sql = $wpdb->prepare(" AND e.so_bien_ban LIKE %s", '%' . $f_port . '%');
            } else {
                $p_sql = "";
            }

            $s_title = '<style font-size="14" font-style="bold" align="center">';
            $s_rep   = '<style fill="#F2F2F2" border="#333333" align="center"><b>';
            $time_label = "Kỳ báo cáo: Từ ngày " . date('d/m/Y', strtotime($from)) . " đến ngày " . date('d/m/Y', strtotime($to));

            $report_data = [
                [$s_title . 'BÁO CÁO TỔNG HỢP TÌNH HÌNH THỰC HIỆN HỆ THỐNG eCDT TÀU CÁ TỈNH NGHỆ AN</style>', '', '', '', '', '', '', '', '', '', '', ''],
                ['<style align="center">' . $time_label . '</style>', '', '', '', '', '', '', '', '', '', '', ''],
                ['<style align="center">' . $port_label . '</style>', '', '', '', '', '', '', '', '', '', '', ''],
                [''],
                [
                    $s_rep.'TT</b></style>',                          $s_rep.'Xã/Phường</b></style>',          $s_rep.'Tổng tàu</b></style>',
                    $s_rep.'6m ≤ L < 12m đã làm</b></style>',        $s_rep.'6m ≤ L < 12m chưa làm</b></style>',
                    $s_rep.'12m ≤ L < 15m đã làm</b></style>',       $s_rep.'12m ≤ L < 15m chưa làm</b></style>',
                    $s_rep.'15m ≤ L < 24m đã làm</b></style>',       $s_rep.'15m ≤ L < 24m chưa làm</b></style>',
                    $s_rep.'L ≥ 24m đã làm</b></style>',             $s_rep.'L ≥ 24m chưa làm</b></style>',
                    $s_rep.'Ghi chú</b></style>',
                ],
            ];

            $localities = $wpdb->get_col("SELECT DISTINCT dia_chi FROM $table_v WHERE so_dang_ky LIKE 'NA%' AND dia_chi != ''");
            $gps_q      = [
                "chieu_dai_tau >= 6  AND chieu_dai_tau < 12",
                "chieu_dai_tau >= 12 AND chieu_dai_tau < 15",
                "chieu_dai_tau >= 15 AND chieu_dai_tau < 24",
                "chieu_dai_tau >= 24",
            ];
            $stt    = 1;
            $totals = array_fill(0, 9, 0);

            // FIX TIMEOUT: Nạp dữ liệu tàu đã làm eCDT 1 lần, pivot trong PHP
            $done_all = $wpdb->get_results($wpdb->prepare(
                "SELECT REPLACE(REPLACE(REPLACE(UPPER(v.so_dang_ky),'-',''),' ',''),'TS','') as sdk_clean,
                        v.dia_chi, CAST(v.chieu_dai_tau AS DECIMAL(10,2)) as len
                 FROM $table_v v
                 WHERE v.so_dang_ky LIKE 'NA%'
                 AND EXISTS (
                     SELECT 1 FROM $table_log e
                     WHERE REPLACE(REPLACE(REPLACE(UPPER(e.so_dang_ky),'-',''),' ',''),'TS','') = REPLACE(REPLACE(REPLACE(UPPER(v.so_dang_ky),'-',''),' ',''),'TS','')
                     AND e.thoi_gian_thuc_hien BETWEEN %s AND %s $p_sql
                 )",
                $from . ' 00:00:00', $to . ' 23:59:59'
            ), ARRAY_A);

            // Tạo lookup: [loc_keyword][len_bucket] = count
            $done_map = [];
            foreach ($done_all as $r) {
                $loc_key = trim(explode(',', $r['dia_chi'])[0]);
                $len     = floatval($r['len']);
                $b = ($len >= 6 && $len < 12) ? 0 : (($len >= 12 && $len < 15) ? 1 : (($len >= 15 && $len < 24) ? 2 : 3));
                if (!isset($done_map[$loc_key][$b])) $done_map[$loc_key][$b] = 0;
                $done_map[$loc_key][$b]++;
            }
            unset($done_all);

            foreach ($localities as $dc) {
                $loc = trim(explode(',', $dc)[0]);
                if (empty($loc)) continue;
                $total_v_loc = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table_v WHERE dia_chi LIKE %s AND so_dang_ky LIKE 'NA%'", '%' . $loc . '%'));
                $row = [$stt++, $loc, $total_v_loc];
                $totals[0] += $total_v_loc;
                $idx = 1;
                foreach ($gps_q as $bi => $q) {
                    $t_g = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table_v WHERE dia_chi LIKE %s AND so_dang_ky LIKE 'NA%' AND $q", '%' . $loc . '%'));
                    $d_g = $done_map[$loc][$bi] ?? 0;
                    $row[] = $d_g;
                    $row[] = max(0, $t_g - $d_g);
                    $totals[$idx++] += $d_g;
                    $totals[$idx++] += max(0, $t_g - $d_g);
                }
                $report_data[] = $row;
            }

            $s_tot = '<style fill="#ffff00" border="#333333"><b>';
            $report_data[] = [
                $s_tot.'</b></style>', $s_tot.'TỔNG CỘNG TOÀN TỈNH</b></style>', $s_tot.$totals[0].'</b></style>',
                $s_tot.$totals[1].'</b></style>', $s_tot.$totals[2].'</b></style>',
                $s_tot.$totals[3].'</b></style>', $s_tot.$totals[4].'</b></style>',
                $s_tot.$totals[5].'</b></style>', $s_tot.$totals[6].'</b></style>',
                $s_tot.$totals[7].'</b></style>', $s_tot.$totals[8].'</b></style>',
                $s_tot.'</b></style>',
            ];

            // Bảng tổng hợp theo nhóm chiều dài + tỷ lệ %
            $report_data[] = [''];
            $report_data[] = [''];
            $s_hsum  = '<style fill="#fff8e1" border="#333333" align="center"><b>';
            $s_sub_h = '<style fill="#eeeeee" border="#333333" align="center"><b>';
            $s_b     = '<style border="#333333">';
            $s_bc    = '<style border="#333333" align="center">';
            $report_data[] = ['', $s_hsum.'📊 TỔNG HỢP TOÀN TỈNH THEO NHÓM CHIỀU DÀI TÀU</b></style>', '', '', '', ''];
            $report_data[] = [
                '',
                $s_sub_h.'Nhóm chiều dài tàu</b></style>',
                $s_sub_h.'Tổng tàu</b></style>',
                $s_sub_h.'Đã thực hiện (%)</b></style>',
                $s_sub_h.'Chưa thực hiện (%)</b></style>',
                $s_sub_h.'Tỷ lệ chấp hành</b></style>',
            ];
            $labels = ['6m ≤ L < 12m', '12m ≤ L < 15m', '15m ≤ L < 24m', 'L ≥ 24m'];
            for ($i = 0; $i < 4; $i++) {
                $done_val  = $totals[($i * 2) + 1];
                $pend_val  = $totals[($i * 2) + 2];
                $total_grp = $done_val + $pend_val;
                $p_done    = ($total_grp > 0) ? round(($done_val / $total_grp) * 100, 1) : 0;
                $p_pend    = ($total_grp > 0) ? round(100 - $p_done, 1) : 0;
                $report_data[] = [
                    '',
                    $s_b.$labels[$i].'</style>',
                    $s_bc.$total_grp.'</style>',
                    $s_bc.$done_val." ($p_done%)".'</style>',
                    $s_bc.$pend_val." ($p_pend%)".'</style>',
                    $s_bc.$p_done."%".'</style>',
                ];
            }

            \Shuchkin\SimpleXLSXGen::fromArray($report_data)->downloadAs("Bao_cao_tong_hop_eCDT_NgheAn.xlsx");
            exit;
        }

        // --- XUẤT CHI TIẾT CẬP/RỜI THEO XÃ VÀ NHÓM ---
        if (isset($_GET['export_sum_type'])) {
            $from     = sanitize_text_field($_GET['from_date'] ?? date('Y-m-01'));
            $to       = sanitize_text_field($_GET['to_date']   ?? date('Y-m-d'));
            $sum_type = sanitize_text_field($_GET['export_sum_type']);
            $u_res    = $port_res;
            $table_e  = $table_log;

            $label_type = ($sum_type === 'cap_cang') ? 'CẬP CẢNG' : 'RỜI CẢNG';
            $s_b = '<style border="#333333">';
            $report_data = [
                ['<style font-size="14" font-style="bold" align="center">DANH SÁCH CHI TIẾT TÀU ' . $label_type . ' THEO XÃ VÀ NHÓM TÀU</style>'],
                ['<style align="center">Kỳ báo cáo: Từ ' . date('d/m/Y', strtotime($from)) . ' đến ' . date('d/m/Y', strtotime($to)) . '</style>'],
                [''],
            ];

            if ($sum_type === 'cap_cang') {
                $s_h = '<style fill="#D9EAD3" border="#333333" align="center"><b>';
                $report_data[] = [$s_h.'STT</b></style>', $s_h.'Số đăng ký tàu</b></style>', $s_h.'Tên chủ tàu</b></style>', $s_h.'Chiều dài tối đa (m)</b></style>', $s_h.'Thời gian yêu cầu cập cảng</b></style>', $s_h.'Sản lượng khai báo (kg)</b></style>', $s_h.'Sản lượng thực tế (kg)</b></style>', $s_h.'Nghề khai thác</b></style>'];
            } else {
                $s_h = '<style fill="#FFF2CC" border="#333333" align="center"><b>';
                $report_data[] = [$s_h.'STT</b></style>', $s_h.'Số đăng ký tàu</b></style>', $s_h.'Tên chủ tàu</b></style>', $s_h.'Chiều dài tối đa (m)</b></style>', $s_h.'Thời gian yêu cầu</b></style>', $s_h.'Thời gian phê duyệt</b></style>', $s_h.'Nghề khai thác</b></style>'];
            }

            $localities = $wpdb->get_col("SELECT DISTINCT dia_chi FROM $table_v WHERE so_dang_ky LIKE 'NA%' AND dia_chi != ''");
            $len_groups = [
                ['label' => 'Nhóm tàu từ 6m đến dưới 12m',  'min' => 6,  'max' => 12],
                ['label' => 'Nhóm tàu từ 12m đến dưới 15m', 'min' => 12, 'max' => 15],
                ['label' => 'Nhóm tàu từ 15m đến dưới 24m', 'min' => 15, 'max' => 24],
                ['label' => 'Nhóm tàu từ 24m trở lên',      'min' => 24, 'max' => 999],
            ];

            $port_sql_part = "";
            $port_param    = "";
            if ($u_res !== 'all') {
                $port_sql_part = " AND (e.so_bien_ban LIKE %s OR e.so_bien_ban LIKE 'BB-EMPTY-%%' OR e.so_bien_ban LIKE 'BB-AUTO-%%' OR e.so_bien_ban = '')";
                $port_param    = '%' . $u_res . '%';
            }

            foreach ($localities as $dc) {
                $loc = trim(explode(',', $dc)[0]);
                if (empty($loc)) continue;
                $has_loc_header = false;
                $total_loc      = 0;

                foreach ($len_groups as $grp) {
                    $sql_query = "SELECT e.*,
                                  COALESCE(NULLIF(e.chieu_dai,0), CAST(v.chieu_dai_tau AS DECIMAL(10,2)), 0) as L_final,
                                  COALESCE(NULLIF(e.nghe_khai_thac,''), v.nghe_chinh, 'Chưa xác định') as nghe_final
                                  FROM $table_e e
                                  LEFT JOIN $table_v v ON REPLACE(REPLACE(REPLACE(UPPER(e.so_dang_ky),'-',''),' ',''),'TS','') = REPLACE(REPLACE(REPLACE(UPPER(v.so_dang_ky),'-',''),' ',''),'TS','')
                                  WHERE e.loai_hoat_dong = %s
                                  AND (v.dia_chi LIKE %s OR (v.id IS NULL AND e.so_dang_ky LIKE 'NA%%'))
                                  AND e.thoi_gian_thuc_hien BETWEEN %s AND %s $port_sql_part
                                  HAVING L_final >= {$grp['min']} AND L_final < {$grp['max']}
                                  ORDER BY e.thoi_gian_thuc_hien ASC";

                    $params = [$sum_type, '%' . $loc . '%', $from . ' 00:00:00', $to . ' 23:59:59'];
                    if ($port_param) $params[] = $port_param;
                    $results = $wpdb->get_results($wpdb->prepare($sql_query, $params));

                    if ($results) {
                        if (!$has_loc_header) {
                            $report_data[]  = ['<style font-style="bold" background="#e7f3ff">📍 Địa phương: ' . $loc . '</style>', '', '', '', '', '', '', ''];
                            $has_loc_header = true;
                        }
                        $count_grp  = count($results);
                        $total_loc += $count_grp;
                        $report_data[] = ['<style font-style="bold" color="#2271b1">  ' . $grp['label'] . ' (Tổng: ' . $count_grp . ' lượt)</style>', '', '', '', '', '', '', ''];
                        $stt_reset = 1;
                        foreach ($results as $r) {
                            if ($sum_type === 'cap_cang') {
                                $report_data[] = [$s_b.($stt_reset++).'</style>', $s_b.$r->so_dang_ky.'</style>', $s_b.$r->ten_doi_tuong.'</style>', $s_b.$r->L_final.'</style>', $s_b.date('d/m/Y H:i', strtotime($r->thoi_gian_thuc_hien)).'</style>', $s_b.$r->san_luong_khai_bao_kg.'</style>', $s_b.$r->san_luong_kg.'</style>', $s_b.$r->nghe_final.'</style>'];
                            } else {
                                $report_data[] = [$s_b.($stt_reset++).'</style>', $s_b.$r->so_dang_ky.'</style>', $s_b.$r->ten_doi_tuong.'</style>', $s_b.$r->L_final.'</style>', $s_b.date('d/m/Y H:i', strtotime($r->thoi_gian_thuc_hien)).'</style>', $s_b.date('d/m/Y H:i', strtotime($r->thoi_gian_thuc_hien)).'</style>', $s_b.$r->nghe_final.'</style>'];
                            }
                        }
                    }
                }
                if ($total_loc > 0) {
                    $report_data[] = ['', '', '<style font-style="bold">TỔNG CỘNG LƯỢT TÀU CỦA ' . strtoupper($loc) . ':</style>', '', '', '', '<b>' . $total_loc . ' lượt</b>', ''];
                    $report_data[] = [''];
                }
            }
            \Shuchkin\SimpleXLSXGen::fromArray($report_data)->downloadAs("Tệp_danh_sach_" . $sum_type . "_" . date('dmY') . ".xlsx");
            exit;
        }

        // --- XUẤT DANH SÁCH TÀU ĐÃ/CHƯA THỰC HIỆN eCDT ---
        if (isset($_GET['export_vessels_status'])) {
            $status = sanitize_text_field($_GET['export_vessels_status']);
            $from   = sanitize_text_field($_GET['from_date'] ?? date('Y-m-01'));
            $to     = sanitize_text_field($_GET['to_date']   ?? date('Y-m-d'));
            $u_res  = $port_res;
            $table_e = $table_log;

            $localities = $wpdb->get_col("SELECT DISTINCT dia_chi FROM $table_v WHERE so_dang_ky LIKE 'NA%' AND dia_chi != ''");
            $len_groups = [
                ['label' => 'Nhóm tàu từ 6m đến dưới 12m',  'min' => 6,  'max' => 12],
                ['label' => 'Nhóm tàu từ 12m đến dưới 15m', 'min' => 12, 'max' => 15],
                ['label' => 'Nhóm tàu từ 15m đến dưới 24m', 'min' => 15, 'max' => 24],
                ['label' => 'Nhóm tàu từ 24m trở lên',      'min' => 24, 'max' => 999],
            ];

            $xlsx         = \Shuchkin\SimpleXLSXGen::create();
            $has_any_data = false;
            $s_h = '<style fill="#D9EAD3" border="#333333" align="center"><b>';
            $s_b = '<style border="#333333">';
            $grand_total_vessels = 0;

            foreach ($localities as $dc) {
                $loc = trim(explode(',', $dc)[0]);
                if (empty($loc)) continue;

                $sheet_data = [
                    ['<style font-size="14" font-style="bold" align="center">BÁO CÁO DANH SÁCH TÀU ' . ($status === 'done' ? 'ĐÃ' : 'CHƯA') . ' THỰC HIỆN eCDT - ' . mb_strtoupper($loc) . '</style>'],
                    ['<style align="center">Kỳ báo cáo: Từ ' . date('d/m/Y', strtotime($from)) . ' đến ' . date('d/m/Y', strtotime($to)) . '</style>'],
                    [''],
                    [$s_h.'STT</b></style>', $s_h.'Số đăng ký</b></style>', $s_h.'Tên chủ tàu</b></style>', $s_h.'Số điện thoại</b></style>', $s_h.'Chiều dài (m)</b></style>', $s_h.'Địa chỉ</b></style>', $s_h.'Nghề khai thác</b></style>'],
                ];

                $has_vessels_in_sheet = false;
                $count_vessels_in_loc = 0; // FIX ĐẾM: Dùng biến đếm trực tiếp thay vì đếm $sheet_data

                foreach ($len_groups as $grp) {
                    $port_filter = ($u_res !== 'all') ? $wpdb->prepare(" AND e.so_bien_ban LIKE %s", '%' . $u_res . '%') : "";
                    if ($status === 'done') {
                        $sql = "SELECT v.* FROM $table_v v WHERE v.dia_chi LIKE %s AND v.so_dang_ky LIKE 'NA%%'
                                AND CAST(v.chieu_dai_tau AS DECIMAL(10,2)) >= {$grp['min']} AND CAST(v.chieu_dai_tau AS DECIMAL(10,2)) < {$grp['max']}
                                AND EXISTS (SELECT 1 FROM $table_e e WHERE REPLACE(REPLACE(UPPER(e.so_dang_ky),'-',''),' ','') = REPLACE(REPLACE(UPPER(v.so_dang_ky),'-',''),' ','') AND e.thoi_gian_thuc_hien BETWEEN %s AND %s $port_filter)";
                    } else {
                        $sql = "SELECT v.* FROM $table_v v WHERE v.dia_chi LIKE %s AND v.so_dang_ky LIKE 'NA%%'
                                AND CAST(v.chieu_dai_tau AS DECIMAL(10,2)) >= {$grp['min']} AND CAST(v.chieu_dai_tau AS DECIMAL(10,2)) < {$grp['max']}
                                AND NOT EXISTS (SELECT 1 FROM $table_e e WHERE REPLACE(REPLACE(UPPER(e.so_dang_ky),'-',''),' ','') = REPLACE(REPLACE(UPPER(v.so_dang_ky),'-',''),' ','') AND e.thoi_gian_thuc_hien BETWEEN %s AND %s $port_filter)";
                    }
                    $results = $wpdb->get_results($wpdb->prepare($sql, '%' . $loc . '%', $from . ' 00:00:00', $to . ' 23:59:59'));

                    if ($results) {
                        $has_any_data         = true;
                        $has_vessels_in_sheet = true;
                        // FIX ĐẾM: Đếm trực tiếp từ count($results)
                        $count_vessels_in_loc += count($results);
                        $sheet_data[] = ['<style font-style="bold" color="#2271b1">' . $grp['label'] . '</style>'];
                        $stt = 1;
                        foreach ($results as $r) {
                            $sheet_data[] = [$s_b.$stt++.'</style>', $s_b.$r->so_dang_ky.'</style>', $s_b.$r->chu_tau.'</style>', $s_b.$r->dien_thoai.'</style>', $s_b.$r->chieu_dai_tau.'</style>', $s_b.$r->dia_chi.'</style>', $s_b.$r->nghe_chinh.'</style>'];
                        }
                    }
                }

                if ($has_vessels_in_sheet) {
                    $grand_total_vessels += $count_vessels_in_loc;
                    $sheet_data[] = [''];
                    $sheet_data[] = ['<style font-style="bold">TỔNG CỘNG ' . mb_strtoupper($loc) . ':</style>', '', '', '', '', '', '<style font-style="bold">' . $count_vessels_in_loc . ' tàu</style>'];
                    $xlsx->addSheet($sheet_data, mb_substr($loc, 0, 31));
                }
            }

            if (!$has_any_data) wp_die('Không có dữ liệu tàu nào thỏa mãn điều kiện trong khoảng thời gian này.');

            $summary_sheet = [
                ['<style font-size="16" font-style="bold" align="center">BÁO CÁO TỔNG HỢP CHI TIẾT TÀU ' . ($status === 'done' ? 'ĐÃ' : 'CHƯA') . ' THỰC HIỆN eCDT</style>'],
                ['<style align="center">Kỳ báo cáo: Từ ' . date('d/m/Y', strtotime($from)) . ' đến ' . date('d/m/Y', strtotime($to)) . '</style>'],
                [''],
                ['<style border="#333333" fill="#eeeeee"><b>STT</b></style>', '<style border="#333333" fill="#eeeeee"><b>Nội dung thống kê</b></style>', '<style border="#333333" fill="#eeeeee"><b>Số lượng tàu</b></style>'],
                ['<style border="#333333">1</style>', '<style border="#333333">Tổng cộng toàn tỉnh Nghệ An</style>', '<style border="#333333" font-style="bold">' . $grand_total_vessels . ' tàu</style>'],
                [''],
                ['<style font-style="italic">* Ghi chú: Chi tiết danh sách từng địa phương vui lòng xem tại các Sheet bên dưới.</style>'],
            ];
            $xlsx->addSheet($summary_sheet, 'TỔNG HỢP CHUNG');
            $xlsx->downloadAs("Bao_cao_danh_sach_chi_tiet_tau_" . ($status === 'done' ? 'DA' : 'CHUA') . "_eCDT_" . date('dmY') . ".xlsx");
            exit;
        }

        // --- XUẤT BÁO CÁO THỐNG KÊ TỔNG (NỘI TỈNH & NGOẠI TỈNH) ---
        if (isset($_GET['export_summary_all'])) {
            $f_date = sanitize_text_field($_GET['f_date'] ?? date('Y-m-01'));
            $t_date = sanitize_text_field($_GET['t_date'] ?? date('Y-m-d'));
            $u_res  = $port_res;

            // FIX SCOPE: $p_sql tính ngay tại đây
            $p_sql = ($u_res === 'all') ? "" : $wpdb->prepare(" AND l.so_bien_ban LIKE %s", '%/' . $u_res . '%');

            $s_title = '<style font-size="14" font-style="bold" align="center">';
            $s_h     = '<style fill="#E7F3FF" border="#333333" align="center"><b>';
            $s_b     = '<style border="#333333" align="center">';

            $data = [
                [$s_title.'BÁO CÁO TỔNG HỢP LƯỢT TÀU THỰC HIỆN eCDT (TOÀN TỈNH)</style>', '', '', ''],
                ['<style align="center">Kỳ báo cáo: Từ ' . date('d/m/Y', strtotime($f_date)) . ' đến ' . date('d/m/Y', strtotime($t_date)) . '</style>', '', '', ''],
                [''],
                [$s_h.'Nhóm chiều dài</b></style>', $s_h.'Tàu Nghệ An (Đã làm/Tổng)</b></style>', $s_h.'Tàu Ngoại tỉnh (Đã làm)</b></style>', $s_h.'Tổng số tàu đã làm</b></style>'],
            ];

            $gps = [
                ['l' => '6m ≤ L < 12m',  'min' => 6,  'max' => 11.99],
                ['l' => '12m ≤ L < 15m', 'min' => 12, 'max' => 14.99],
                ['l' => '15m ≤ L < 24m', 'min' => 15, 'max' => 23.99],
                ['l' => 'L ≥ 24m',       'min' => 24, 'max' => 999],
            ];

            $g_na_d = 0; $g_na_t = 0; $g_for_d = 0;

            foreach ($gps as $g) {
                $cond_v = "CAST(chieu_dai_tau AS DECIMAL(10,2)) BETWEEN {$g['min']} AND {$g['max']}";
                $cond_l = "COALESCE(NULLIF(CAST(f.chieu_dai AS DECIMAL(10,2)),0), CAST(l.chieu_dai AS DECIMAL(10,2))) BETWEEN {$g['min']} AND {$g['max']}";
                $na_t = (int)$wpdb->get_var("SELECT COUNT(*) FROM $table_v WHERE so_dang_ky LIKE 'NA%%' AND $cond_v");
                $na_d = (int)$wpdb->get_var($wpdb->prepare(
                    "SELECT COUNT(v.id) FROM $table_v v WHERE v.so_dang_ky LIKE 'NA%%' AND $cond_v
                     AND EXISTS (SELECT 1 FROM $table_log l WHERE REPLACE(REPLACE(REPLACE(UPPER(l.so_dang_ky),'-',''),' ',''),'TS','') = REPLACE(REPLACE(REPLACE(UPPER(v.so_dang_ky),'-',''),' ',''),'TS','') AND l.thoi_gian_thuc_hien BETWEEN %s AND %s $p_sql)",
                    $f_date . ' 00:00:00', $t_date . ' 23:59:59'
                ));
                $for_d = (int)$wpdb->get_var($wpdb->prepare(
                    "SELECT COUNT(DISTINCT l.so_dang_ky) FROM $table_log l LEFT JOIN $table_foreign f ON REPLACE(REPLACE(REPLACE(UPPER(l.so_dang_ky),'-',''),' ',''),'TS','') = REPLACE(REPLACE(REPLACE(UPPER(f.so_dang_ky),'-',''),' ',''),'TS','') WHERE l.so_dang_ky NOT LIKE 'NA%%' AND $cond_l AND l.thoi_gian_thuc_hien BETWEEN %s AND %s $p_sql",
                    $f_date . ' 00:00:00', $t_date . ' 23:59:59'
                ));
                $g_na_d += $na_d; $g_na_t += $na_t; $g_for_d += $for_d;
                $data[] = [$s_b.$g['l'].'</style>', $s_b.$na_d.' / '.$na_t.'</style>', $s_b.$for_d.'</style>', $s_b.($na_d + $for_d).'</style>'];
            }
            $s_f = '<style fill="#eeeeee" border="#333333" align="center"><b>';
            $data[] = [$s_f.'TỔNG CỘNG</b></style>', $s_f.$g_na_d.' / '.$g_na_t.'</b></style>', $s_h.$g_for_d.'</b></style>', $s_f.($g_na_d + $g_for_d).'</b></style>'];
            \Shuchkin\SimpleXLSXGen::fromArray($data)->downloadAs("Bao_cao_tong_hop_chung_thuc_hien_eCDT_" . date('dmY') . ".xlsx");
            exit;
        }
        
        // --- XUẤT BÁO CÁO FILE WORD (.DOC) - BẢN CẬP NHẬT SỬA LỖI TẢI FILE ---
        if (isset($_GET['export_ecdt_word'])) {
            // 1. Dọn dẹp bộ đệm để tránh rác dữ liệu làm hỏng file
            if (ob_get_length()) ob_end_clean();

            $from = sanitize_text_field($_GET['from_date'] ?? date('Y-m-01'));
            $to   = sanitize_text_field($_GET['to_date']   ?? date('Y-m-d'));
            $f_port = ($port_res === 'all') ? (isset($_GET['filter_port']) ? sanitize_text_field($_GET['filter_port']) : '') : $port_res;

            // 2. Thiết lập Header chuẩn để ép trình duyệt tải file
            $filename = "Bao_cao_eCDT_NgheAn_" . date('dmY') . ".doc";
            header("Content-Type: application/vnd.ms-word; charset=utf-8");
            header("Content-Disposition: attachment; filename=\"$filename\"");
            header("Expires: 0");
            header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
            header("Pragma: public");

            // 3. Nội dung HTML định dạng Word
            echo "<html>";
            // Meta này cực kỳ quan trọng để Word hiểu tiếng Việt UTF-8
            echo "<head><meta http-equiv=\"Content-Type\" content=\"text/html; charset=utf-8\"></head>";
            echo "<style>
                body { font-family: 'Times New Roman', serif; font-size: 12pt; line-height: 1.3; }
                table { border-collapse: collapse; width: 100%; margin: 15px 0; }
                th, td { border: 1px solid black; padding: 4px; font-size: 10pt; text-align: center; vertical-align: middle; mso-border-alt: solid black .5pt; }
                .title { text-align: center; font-weight: bold; font-size: 14pt; text-transform: uppercase; }
                .text-left { text-align: left; padding-left: 5px; }
                .bg-header { background-color: #f2f2f2; font-weight: bold; }
                .bold { font-weight: bold; }
            </style>";
            echo "<body>";

            echo "<div class='title'>BÁO CÁO TỔNG HỢP TÌNH HÌNH THỰC HIỆN HỆ THỐNG eCDT TÀU CÁ TỈNH NGHỆ AN</div>";
            echo "<div style='text-align:center;'>Từ ngày " . date('d/m/Y', strtotime($from)) . " đến ngày " . date('d/m/Y', strtotime($to)) . "</div>";
            echo "<p style='text-align:center; font-style:italic;'>(Dữ liệu được trích xuất tự động từ hệ thống quản lý eCDT)</p>";

            echo "<table border='1' cellspacing='0' cellpadding='4' style='border-collapse:collapse; width:100%;'>";
            echo "<tr class='bg-header'>
                    <td rowspan='2' width='30'  style='border:1px solid black;'><b>TT</b></td>
                    <td rowspan='2' width='120' style='border:1px solid black;'><b>Xã/Phường</b></td>
                    <td rowspan='2' width='50'  style='border:1px solid black;'><b>Tổng tàu</b></td>
                    <td colspan='2' style='border:1px solid black;'><b>6m &le; L &lt; 12m</b></td>
                    <td colspan='2' style='border:1px solid black;'><b>12m &le; L &lt; 15m</b></td>
                    <td colspan='2' style='border:1px solid black;'><b>15m &le; L &lt; 24m</b></td>
                    <td colspan='2' style='border:1px solid black;'><b>L &ge; 24m</b></td>
                </tr>";
            echo "<tr class='bg-header'>
                    <td style='border:1px solid black;'><b>Đã làm</b></td><td style='border:1px solid black;'><b>Chưa làm</b></td>
                    <td style='border:1px solid black;'><b>Đã làm</b></td><td style='border:1px solid black;'><b>Chưa làm</b></td>
                    <td style='border:1px solid black;'><b>Đã làm</b></td><td style='border:1px solid black;'><b>Chưa làm</b></td>
                    <td style='border:1px solid black;'><b>Đã làm</b></td><td style='border:1px solid black;'><b>Chưa làm</b></td>
                </tr>";

            // Truy vấn Xã/Phường
            $raw_locs = $wpdb->get_col("SELECT DISTINCT dia_chi FROM $table_v WHERE so_dang_ky LIKE 'NA%' AND dia_chi != ''");
            $localities = array_unique(array_map(function($dc){ return trim(explode(',', $dc)[0]); }, $raw_locs));
            sort($localities);

            $p_sql = !empty($f_port) ? $wpdb->prepare(" AND e.so_bien_ban LIKE %s", '%' . $wpdb->esc_like($f_port) . '%') : "";
            $stt = 1;
            $grand_totals = array_fill(0, 9, 0);

            if ($localities) {
                foreach ($localities as $loc) {
                    $vt = $wpdb->get_row($wpdb->prepare(
                        "SELECT 
                            SUM(CASE WHEN CAST(chieu_dai_tau AS DECIMAL(10,2)) BETWEEN 6 AND 11.99 THEN 1 ELSE 0 END) as t1,
                            SUM(CASE WHEN CAST(chieu_dai_tau AS DECIMAL(10,2)) BETWEEN 12 AND 14.99 THEN 1 ELSE 0 END) as t2,
                            SUM(CASE WHEN CAST(chieu_dai_tau AS DECIMAL(10,2)) BETWEEN 15 AND 23.99 THEN 1 ELSE 0 END) as t3,
                            SUM(CASE WHEN CAST(chieu_dai_tau AS DECIMAL(10,2)) >= 24 THEN 1 ELSE 0 END) as t4,
                            COUNT(*) as total
                         FROM $table_v WHERE dia_chi LIKE %s AND so_dang_ky LIKE 'NA%%'",
                        '%' . $wpdb->esc_like($loc) . '%'
                    ), ARRAY_A);

                    if (empty($vt['total'])) continue;

                    $vd = $wpdb->get_row($wpdb->prepare(
                        "SELECT 
                            SUM(CASE WHEN CAST(v.chieu_dai_tau AS DECIMAL(10,2)) BETWEEN 6 AND 11.99 THEN 1 ELSE 0 END) as d1,
                            SUM(CASE WHEN CAST(v.chieu_dai_tau AS DECIMAL(10,2)) BETWEEN 12 AND 14.99 THEN 1 ELSE 0 END) as d2,
                            SUM(CASE WHEN CAST(v.chieu_dai_tau AS DECIMAL(10,2)) BETWEEN 15 AND 23.99 THEN 1 ELSE 0 END) as d3,
                            SUM(CASE WHEN CAST(v.chieu_dai_tau AS DECIMAL(10,2)) >= 24 THEN 1 ELSE 0 END) as d4
                         FROM $table_v v 
                         WHERE v.dia_chi LIKE %s AND v.so_dang_ky LIKE 'NA%%'
                         AND EXISTS (
                            SELECT 1 FROM $table_log e 
                            WHERE REPLACE(REPLACE(REPLACE(UPPER(e.so_dang_ky),'-',''),' ',''),'TS','') = REPLACE(REPLACE(REPLACE(UPPER(v.so_dang_ky),'-',''),' ',''),'TS','')
                            AND e.thoi_gian_thuc_hien BETWEEN %s AND %s $p_sql
                         )",
                        '%' . $wpdb->esc_like($loc) . '%', $from . ' 00:00:00', $to . ' 23:59:59'
                    ), ARRAY_A);

                    $bs = "style='border:1px solid black;'";
                    echo "<tr>
                            <td $bs>" . $stt++ . "</td>
                            <td $bs class='text-left'>" . esc_html($loc) . "</td>
                            <td $bs class='bold'>" . (int)$vt['total'] . "</td>
                            <td $bs>" . (int)$vd['d1'] . "</td><td $bs>" . max(0, (int)$vt['t1'] - (int)$vd['d1']) . "</td>
                            <td $bs>" . (int)$vd['d2'] . "</td><td $bs>" . max(0, (int)$vt['t2'] - (int)$vd['d2']) . "</td>
                            <td $bs>" . (int)$vd['d3'] . "</td><td $bs>" . max(0, (int)$vt['t3'] - (int)$vd['d3']) . "</td>
                            <td $bs>" . (int)$vd['d4'] . "</td><td $bs>" . max(0, (int)$vt['t4'] - (int)$vd['d4']) . "</td>
                          </tr>";

                    $grand_totals[0] += (int)$vt['total'];
                    $grand_totals[1] += (int)$vd['d1']; $grand_totals[2] += max(0, (int)$vt['t1'] - (int)$vd['d1']);
                    $grand_totals[3] += (int)$vd['d2']; $grand_totals[4] += max(0, (int)$vt['t2'] - (int)$vd['d2']);
                    $grand_totals[5] += (int)$vd['d3']; $grand_totals[6] += max(0, (int)$vt['t3'] - (int)$vd['d3']);
                    $grand_totals[7] += (int)$vd['d4']; $grand_totals[8] += max(0, (int)$vt['t4'] - (int)$vd['d4']);
                }
            }

            echo "<tr class='bg-header'><td colspan='2' style='border:1px solid black;'><b>TỔNG CỘNG TOÀN TỈNH</b></td>";
            foreach ($grand_totals as $val) { echo "<td style='border:1px solid black;'><b>$val</b></td>"; }
            echo "</tr></table>";

            // Nội dung văn bản
            $total_done    = $grand_totals[1] + $grand_totals[3] + $grand_totals[5] + $grand_totals[7];
            $total_pending = $grand_totals[2] + $grand_totals[4] + $grand_totals[6] + $grand_totals[8];
            $labels = ['6m &le; L < 12m', '12m &le; L < 15m', '15m &le; L < 24m', 'L &ge; 24m'];

            echo "<p class='bold'>Tổng tàu toàn tỉnh Nghệ An: " . $grand_totals[0] . " tàu</p>";

            // --- Số tàu ĐÃ thực hiện ---
            echo "<p class='bold' style='color:#2271b1;'>Số tàu đã thực hiện eCDT: " . $total_done . " tàu</p>";
            echo "<ul>";
            for ($i = 0; $i < 4; $i++) {
                $d   = $grand_totals[($i * 2) + 1];
                $c   = $grand_totals[($i * 2) + 2];
                $pct = ($d + $c > 0) ? round($d / ($d + $c) * 100, 1) : 0;
                echo "<li>Nhóm tàu " . $labels[$i] . ": <b>" . $d . " tàu</b> (Tỷ lệ chấp hành: " . $pct . "%)</li>";
            }
            echo "</ul>";

            // --- Số tàu CHƯA thực hiện ---
            echo "<p class='bold' style='color:#d63638;'>Số tàu chưa thực hiện eCDT: " . $total_pending . " tàu</p>";
            echo "<ul>";
            for ($i = 0; $i < 4; $i++) {
                $d   = $grand_totals[($i * 2) + 1];
                $c   = $grand_totals[($i * 2) + 2];
                $pct_pending = ($d + $c > 0) ? round($c / ($d + $c) * 100, 1) : 0;
                echo "<li>Nhóm tàu " . $labels[$i] . ": <b>" . $c . " tàu</b> (Tỷ lệ chưa chấp hành: " . $pct_pending . "%)</li>";
            }
            echo "</ul>";

            echo "</body></html>";
            exit;
        }
    }

    // =========================================================================
    // RENDER LOGIC BÁO CÁO TÀU TRONG TỈNH
    // =========================================================================

    private function render_ecdt_report_logic($from, $to) {
        global $wpdb;
        $table_vessels = $wpdb->prefix . 'qlslts_tau_ca';
        $table_ecdt    = $wpdb->prefix . 'qlslts_ecdt_log';
        $user_res      = $this->get_user_port_restriction();

        $raw_localities = $wpdb->get_col("SELECT DISTINCT dia_chi FROM $table_vessels WHERE so_dang_ky LIKE 'NA%' AND dia_chi != ''");
        $localities = [];
        foreach ($raw_localities as $dc) {
            $town = trim(explode(',', $dc)[0]);
            if (!empty($town) && !in_array($town, $localities)) $localities[] = $town;
        }
        sort($localities);

        $len_groups = [
            '6-12'  => ['label' => '6m ≤ L < 12m',  'q' => "CAST(chieu_dai_tau AS DECIMAL(10,2)) >= 6  AND CAST(chieu_dai_tau AS DECIMAL(10,2)) < 12"],
            '12-15' => ['label' => '12m ≤ L < 15m', 'q' => "CAST(chieu_dai_tau AS DECIMAL(10,2)) >= 12 AND CAST(chieu_dai_tau AS DECIMAL(10,2)) < 15"],
            '15-24' => ['label' => '15m ≤ L < 24m', 'q' => "CAST(chieu_dai_tau AS DECIMAL(10,2)) >= 15 AND CAST(chieu_dai_tau AS DECIMAL(10,2)) < 24"],
            '24up'  => ['label' => 'L ≥ 24m',        'q' => "CAST(chieu_dai_tau AS DECIMAL(10,2)) >= 24"],
        ];

        // Bộ lọc cảng
        $f_port = ($user_res === 'all') ? (isset($_GET['filter_port']) ? sanitize_text_field($_GET['filter_port']) : '') : $user_res;

        // FIX TIMEOUT: Nạp toàn bộ dữ liệu "tàu đã làm" 1 lần duy nhất thay vì query trong vòng lặp
        $port_sql = "";
        $port_params_base = [$from . ' 00:00:00', $to . ' 23:59:59'];
        if (!empty($f_port)) {
            $port_sql       = " AND e.so_bien_ban LIKE %s";
            $port_params_base[] = '%' . $wpdb->esc_like($f_port) . '%';
        }

        $done_all = $wpdb->get_results($wpdb->prepare(
            "SELECT v.dia_chi, CAST(v.chieu_dai_tau AS DECIMAL(10,2)) as len
             FROM $table_vessels v
             WHERE v.so_dang_ky LIKE 'NA%'
             AND EXISTS (
                 SELECT 1 FROM $table_ecdt e
                 WHERE REPLACE(REPLACE(REPLACE(UPPER(e.so_dang_ky),'-',''),' ',''),'TS','') = REPLACE(REPLACE(REPLACE(UPPER(v.so_dang_ky),'-',''),' ',''),'TS','')
                 AND e.thoi_gian_thuc_hien BETWEEN %s AND %s $port_sql
             )",
            ...$port_params_base
        ), ARRAY_A);

        // Xây lookup: done_map[loc][bucket_key] = count
        $done_map = [];
        foreach ($done_all as $r) {
            $loc_key = trim(explode(',', $r['dia_chi'])[0]);
            $len     = floatval($r['len']);
            $bk      = ($len >= 6 && $len < 12) ? '6-12' : (($len >= 12 && $len < 15) ? '12-15' : (($len >= 15 && $len < 24) ? '15-24' : '24up'));
            if (!isset($done_map[$loc_key][$bk])) $done_map[$loc_key][$bk] = 0;
            $done_map[$loc_key][$bk]++;
        }
        unset($done_all);

        // Bảng tổng hợp theo địa phương
        echo '<h3>Bảng thống kê tổng hợp</h3>';
        echo '<table class="ecdt-report-table"><thead><tr>';
        echo '<th style="text-align:left; padding-left:15px;">Địa phương & Nhóm tàu</th><th style="text-align:center;">Tổng tàu (NA)</th><th style="text-align:center;">Đã thực hiện eCDT</th><th style="text-align:center;">Chưa thực hiện eCDT</th><th style="text-align:center; width:180px;">Tỷ lệ chấp hành</th>';
        echo '</tr></thead><tbody>';

        foreach ($localities as $loc) {
            $has_vessels = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table_vessels WHERE dia_chi LIKE %s AND so_dang_ky LIKE 'NA%'", '%' . $wpdb->esc_like($loc) . '%'));
            if (!$has_vessels) continue;
            echo '<tr class="row-locality-header"><td colspan="5" class="locality-name">📍 Địa phương: ' . esc_html($loc) . '</td></tr>';

            foreach ($len_groups as $bk => $grp) {
                $total = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table_vessels WHERE dia_chi LIKE %s AND so_dang_ky LIKE 'NA%' AND {$grp['q']}", '%' . $wpdb->esc_like($loc) . '%'));
                if ($total == 0) continue;

                // Tra cứu từ $done_map thay vì query DB lần nữa
                $done     = $done_map[$loc][$bk] ?? 0;
                $not_done = max(0, $total - $done);
                $percent  = ($total > 0) ? round(($done / $total) * 100, 1) : 0;
                $color    = ($percent >= 100) ? '#2271b1' : (($percent > 0) ? '#ffb900' : '#d63638');

                echo "<tr><td style='padding-left:40px;'>{$grp['label']}</td><td align='center'><span class='badge-num bg-grey'>$total</span></td><td align='center'><span class='badge-num bg-green'>$done</span></td><td align='center'><span class='badge-num bg-red'>$not_done</span></td><td align='center'><strong>$percent%</strong><div class='progress-bar-bg'><div class='progress-bar-fill' style='width:$percent%; background:$color;'></div></div></td></tr>";
            }
        }

        // Khối tổng kết toàn tỉnh theo nhóm chiều dài
        echo '<tr class="row-locality-header" style="background: #fff8e1 !important;"><td colspan="5" class="locality-name" style="border-left-color: #ffb900; color: #856404;">📊 TỔNG HỢP TOÀN TỈNH THEO NHÓM CHIỀU DÀI TÀU</td></tr>';

        // FIX TIMEOUT: Nạp toàn tỉnh 1 lần thay vì query trong foreach
        $prov_done_all = $wpdb->get_results($wpdb->prepare(
            "SELECT CAST(v.chieu_dai_tau AS DECIMAL(10,2)) as len
             FROM $table_vessels v
             WHERE v.so_dang_ky LIKE 'NA%'
             AND EXISTS (
                 SELECT 1 FROM $table_ecdt e
                 WHERE REPLACE(REPLACE(REPLACE(UPPER(e.so_dang_ky),'-',''),' ',''),'TS','') = REPLACE(REPLACE(REPLACE(UPPER(v.so_dang_ky),'-',''),' ',''),'TS','')
                 AND e.thoi_gian_thuc_hien BETWEEN %s AND %s $port_sql
             )",
            ...$port_params_base
        ), ARRAY_A);

        $prov_done_map = [];
        foreach ($prov_done_all as $r) {
            $len = floatval($r['len']);
            $bk  = ($len >= 6 && $len < 12) ? '6-12' : (($len >= 12 && $len < 15) ? '12-15' : (($len >= 15 && $len < 24) ? '15-24' : '24up'));
            if (!isset($prov_done_map[$bk])) $prov_done_map[$bk] = 0;
            $prov_done_map[$bk]++;
        }
        unset($prov_done_all);

        foreach ($len_groups as $bk => $grp) {
            $total_prov = (int)$wpdb->get_var("SELECT COUNT(*) FROM $table_vessels WHERE so_dang_ky LIKE 'NA%%' AND {$grp['q']}");
            if ($total_prov == 0) continue;

            $done_prov     = $prov_done_map[$bk] ?? 0;
            $not_done_prov = max(0, $total_prov - $done_prov);
            $percent_done  = ($total_prov > 0) ? round(($done_prov / $total_prov) * 100, 1) : 0;
            $percent_not   = round(100 - $percent_done, 1);
            $color_prov    = ($percent_done >= 100) ? '#2271b1' : (($percent_done > 0) ? '#ffb900' : '#d63638');

            echo "<tr>
                <td style='padding-left:40px; font-weight:bold;'>{$grp['label']}</td>
                <td align='center'><span class='badge-num bg-grey'>$total_prov</span></td>
                <td align='center'><span class='badge-num bg-green'>$done_prov</span> <small>($percent_done%)</small></td>
                <td align='center'><span class='badge-num bg-red'>$not_done_prov</span> <small>($percent_not%)</small></td>
                <td align='center'><strong>$percent_done%</strong><div class='progress-bar-bg'><div class='progress-bar-fill' style='width:$percent_done%; background:$color_prov;'></div></div></td>
            </tr>";
        }

        echo '</tbody></table>';

        // Bảng chi tiết lượt CẬP / RỜI
        $render_short_table = function($title, $type)
            use ($wpdb, $table_vessels, $table_ecdt, $localities, $len_groups, $from, $to, $user_res, $f_port)
        {
            $export_url = wp_nonce_url(
                admin_url("admin.php?page=qlslts-ecdt&tab=report&from_date=$from&to_date=$to&export_sum_type=$type" . (!empty($f_port) ? '&filter_port=' . $f_port : '')),
                'ecdt_export_nonce'
            );

            echo "<div style='margin-top:50px; background:#fff; border:1px solid #ccd0d4; padding:15px;'>";
            echo "<div style='display:flex; justify-content:space-between; align-items:center;'><h3>$title</h3><a href='$export_url' class='button button-secondary' style='background:#46b450; color:#fff; border:none;'>📥 Tải $title</a></div>";
            echo '<table class="ecdt-report-table"><thead><tr><th>Địa phương</th><th style="background:#f0f0f1;">Tổng tàu</th>';
            foreach ($len_groups as $g) echo "<th>{$g['label']}</th>";
            echo '</tr></thead><tbody>';

            // FIX TIMEOUT: Nạp dữ liệu lượt hoạt động 1 lần, xử lý trong PHP
            $port_sql_inner  = "";
            $params_inner    = [$type, $from . ' 00:00:00', $to . ' 23:59:59'];
            if (!empty($f_port)) {
                $port_sql_inner = " AND e.so_bien_ban LIKE %s";
                $params_inner[] = '%' . $wpdb->esc_like($f_port) . '%';
            }

            $activity_raw = $wpdb->get_results($wpdb->prepare(
                "SELECT e.id,
                        COALESCE(v.dia_chi, '') as dia_chi,
                        COALESCE(NULLIF(e.chieu_dai,0), CAST(v.chieu_dai_tau AS DECIMAL(10,2)), 0) as len
                 FROM $table_ecdt e
                 LEFT JOIN $table_vessels v ON REPLACE(REPLACE(REPLACE(UPPER(e.so_dang_ky),'-',''),' ',''),'TS','') = REPLACE(REPLACE(REPLACE(UPPER(v.so_dang_ky),'-',''),' ',''),'TS','')
                 WHERE e.loai_hoat_dong = %s
                   AND e.thoi_gian_thuc_hien BETWEEN %s AND %s
                   $port_sql_inner",
                ...$params_inner
            ), ARRAY_A);

            // Xây lookup: act_map[loc][bucket_key] = count
            $act_map = [];
            foreach ($activity_raw as $r) {
                $loc_key = trim(explode(',', $r['dia_chi'])[0]);
                $len     = floatval($r['len']);
                $bk      = ($len >= 6 && $len < 12) ? '6-12' : (($len >= 12 && $len < 15) ? '12-15' : (($len >= 15 && $len < 24) ? '15-24' : '24up'));
                if (!isset($act_map[$loc_key])) $act_map[$loc_key] = ['total' => 0, '6-12' => 0, '12-15' => 0, '15-24' => 0, '24up' => 0];
                $act_map[$loc_key][$bk]++;
                $act_map[$loc_key]['total']++;
            }
            unset($activity_raw);

            foreach ($localities as $loc) {
                if (empty($act_map[$loc]['total'])) continue;
                $total_act = $act_map[$loc]['total'];
                echo "<tr><td class='locality-name'>$loc</td><td align='center' style='background:#f0f0f1;'><strong>$total_act</strong></td>";
                foreach ($len_groups as $bk => $grp) {
                    $c = $act_map[$loc][$bk] ?? 0;
                    echo "<td align='center'>" . ($c > 0 ? "<span class='badge-num bg-green'>$c</span>" : "0") . "</td>";
                }
                echo "</tr>";
            }

            echo '</tbody></table></div>';
        };

        $render_short_table("Bảng chi tiết lượt tàu CẬP CẢNG", "cap_cang");
        $render_short_table("Bảng chi tiết lượt tàu RỜI CẢNG", "roi_cang");
    }
}
