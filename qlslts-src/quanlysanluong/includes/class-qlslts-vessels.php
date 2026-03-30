<?php
if ( ! defined('ABSPATH') ) exit;

require_once plugin_dir_path(__FILE__) . 'SimpleXLSXGen.php';
use Shuchkin\SimpleXLSXGen;

require_once plugin_dir_path(__FILE__) . 'SimpleXLSX.php';
use Shuchkin\SimpleXLSX;

/**
 * Class QLSLTS_Vessels
 *
 * Sửa lỗi:
 *  - FIX #1: setup_database() chỉ chạy khi nâng cấp version, không chạy mỗi request.
 *  - FIX #2: Thêm is_uploaded_file() trong handle_csv_upload().
 *  - FIX #3: Thêm ob_end_clean() trước header() trong handle_csv_export().
 *  - FIX #4: Đổi $search_term → $s_sdk (đã khai báo) trong render_vessel_management_page().
 *  - FIX #5: Thêm check_ajax_referer() trong ajax_get_localities().
 */
class QLSLTS_Vessels {

    public function __construct() {
        // FIX #1: Không gọi setup_database() mỗi request.
        // Chỉ chạy khi version thay đổi — xem action 'init' bên dưới.
        add_action('init', array($this, 'maybe_setup_database'), 1);

        add_action('admin_menu',     array($this, 'add_vessel_management_page'));
        add_action('admin_init',     array($this, 'handle_csv_upload'));
        add_action('admin_init',     array($this, 'handle_csv_export'));
        add_action('rest_api_init',  array($this, 'register_rest_routes'));

        add_action('wp_ajax_get_localities',        array($this, 'ajax_get_localities'));
        add_action('wp_ajax_nopriv_get_localities',  array($this, 'ajax_get_localities'));
    }

    // =========================================================================
    // FIX #1: Chỉ chạy setup_database() khi version thay đổi
    // =========================================================================

    public function maybe_setup_database() {
        $db_version = get_option('qlslts_vessels_db_version', '0');
        $current    = defined('QLSLTS_VERSION') ? QLSLTS_VERSION : '1.0';
        if ( $db_version !== $current ) {
            self::setup_database();
            update_option('qlslts_vessels_db_version', $current);
        }
    }

    public static function setup_database() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        $table_name = $wpdb->prefix . 'qlslts_tau_ca';
        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            so_dang_ky varchar(55) NOT NULL,
            cong_suat_tau varchar(55) DEFAULT '' NOT NULL,
            chieu_dai_tau varchar(55) DEFAULT '' NOT NULL,
            giay_phep_khai_thac varchar(255) DEFAULT '' NOT NULL,
            thoi_han_den varchar(55) DEFAULT '' NOT NULL,
            chu_tau varchar(255) DEFAULT '' NOT NULL,
            so_dien_thoai varchar(55) DEFAULT '' NOT NULL,
            dia_chi text DEFAULT '' NOT NULL,
            nghe_chinh varchar(255) DEFAULT '' NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY so_dang_ky (so_dang_ky)
        ) $charset_collate;";

        $table_province = $wpdb->prefix . 'qlslts_dm_tinh';
        $sql_province = "CREATE TABLE $table_province (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            ten_tinh varchar(100) NOT NULL,
            ma_tau varchar(10) NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY ma_tau (ma_tau)
        ) $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
        dbDelta($sql_province);

        $wpdb->query("ALTER TABLE {$wpdb->prefix}qlslts_tau_ca ADD INDEX IF NOT EXISTS idx_vessel_sdk (so_dang_ky)");
        $wpdb->query("ALTER TABLE {$wpdb->prefix}qlslts_tau_ca ADD INDEX IF NOT EXISTS idx_vessel_stats (chieu_dai_tau, nghe_chinh)");
    }

    // =========================================================================
    // MENU
    // =========================================================================

    public function add_vessel_management_page() {
        // Menu đã được đăng ký tập trung tại class-qlslts-admin.php
    }

    // =========================================================================
    // RENDER TRANG QUẢN LÝ TÀU CÁ
    // =========================================================================

    public function render_vessel_management_page() {
        global $wpdb;
        $table_name     = $wpdb->prefix . 'qlslts_tau_ca';
        $table_province = $wpdb->prefix . 'qlslts_dm_tinh';

        $list_provinces = $wpdb->get_results("SELECT ten_tinh, ma_tau FROM $table_province ORDER BY ten_tinh ASC");

        $results = $wpdb->get_results("SELECT DISTINCT dia_chi, LEFT(so_dang_ky, 2) as ma_hieu FROM $table_name WHERE dia_chi != ''");
        $mapped_localities = array();
        foreach ( $results as $row ) {
            $parts = explode(',', $row->dia_chi);
            $town  = trim($parts[0]);
            if ( ! empty($town) ) $mapped_localities[$town] = $row->ma_hieu;
        }
        ksort($mapped_localities);

        // FIX #4: Dùng $s_sdk nhất quán xuyên suốt hàm, bỏ $search_term
        $s_sdk        = isset($_GET['s_sdk'])        ? sanitize_text_field(trim($_GET['s_sdk']))        : '';
        $s_province   = isset($_GET['province_ma'])  ? sanitize_text_field(trim($_GET['province_ma']))  : '';
        $s_profession = isset($_GET['s_profession']) ? sanitize_text_field(trim($_GET['s_profession'])) : '';

        $where_clauses = array('1=1');
        $prepare_args  = array();

        if ( ! empty($s_province) ) {
            $where_clauses[] = 'so_dang_ky LIKE %s';
            $prepare_args[]  = $wpdb->esc_like($s_province) . '%';
        }
        if ( ! empty($s_sdk) ) {
            $where_clauses[] = 'UPPER(so_dang_ky) LIKE %s';
            $prepare_args[]  = '%' . $wpdb->esc_like(mb_strtoupper($s_sdk, 'UTF-8')) . '%';
        }

        $s_localities_active = isset($_GET['s_localities']) ? explode(',', sanitize_text_field($_GET['s_localities'])) : array();
        if ( ! empty($s_localities_active) ) {
            $loc_queries = array();
            foreach ( $s_localities_active as $loc ) {
                $loc = trim($loc);
                if ( empty($loc) ) continue;
                $loc_queries[]  = 'dia_chi LIKE %s';
                $prepare_args[] = '%' . $wpdb->esc_like($loc) . '%';
            }
            if ( ! empty($loc_queries) ) {
                $where_clauses[] = '(' . implode(' OR ', $loc_queries) . ')';
            }
        }

        if ( ! empty($s_profession) ) {
            $where_clauses[] = 'nghe_chinh = %s';
            $prepare_args[]  = $s_profession;
        }

        $s_lengths_active = isset($_GET['s_lengths']) ? explode(',', sanitize_text_field($_GET['s_lengths'])) : array();
        if ( ! empty($s_lengths_active) ) {
            $length_queries = array();
            foreach ( $s_lengths_active as $len ) {
                if ( $len === '6-12' )  $length_queries[] = '(chieu_dai_tau >= 6  AND chieu_dai_tau < 12)';
                if ( $len === '12-15' ) $length_queries[] = '(chieu_dai_tau >= 12 AND chieu_dai_tau < 15)';
                if ( $len === '15-24' ) $length_queries[] = '(chieu_dai_tau >= 15 AND chieu_dai_tau < 24)';
                if ( $len === '24up' )  $length_queries[] = '(chieu_dai_tau >= 24)';
            }
            if ( ! empty($length_queries) ) {
                $where_clauses[] = '(' . implode(' OR ', $length_queries) . ')';
            }
        }

        $where_sql      = ' WHERE ' . implode(' AND ', $where_clauses);
        $items_per_page = 20;
        $current_page   = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
        $offset         = ($current_page - 1) * $items_per_page;

        $total_items = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(id) FROM $table_name $where_sql", $prepare_args));
        $total_pages = ceil($total_items / $items_per_page);

        $final_args = array_merge($prepare_args, array($items_per_page, $offset));
        $vessels    = $wpdb->get_results($wpdb->prepare("SELECT * FROM $table_name $where_sql ORDER BY so_dang_ky ASC LIMIT %d OFFSET %d", $final_args));

        $all_professions = $wpdb->get_col("SELECT DISTINCT nghe_chinh FROM $table_name WHERE nghe_chinh != '' ORDER BY nghe_chinh ASC");

        $today          = date('Y-m-d');
        $next_30_days   = date('Y-m-d', strtotime('+30 days'));
        $expired_count      = (int) $wpdb->get_var("SELECT COUNT(id) FROM $table_name WHERE STR_TO_DATE(thoi_han_den, '%d/%m/%Y') < '$today'");
        $soon_expired_count = (int) $wpdb->get_var("SELECT COUNT(id) FROM $table_name WHERE STR_TO_DATE(thoi_han_den, '%d/%m/%Y') BETWEEN '$today' AND '$next_30_days'");
        ?>
        <style type="text/css">
            .wp-list-table.qlslts-vessels-table { table-layout: fixed; }
            .wp-list-table .column-so_dang_ky   { width: 11%; }
            .wp-list-table .column-chu_tau       { width: 16%; }
            .wp-list-table .column-so_dien_thoai { width: 9%; }
            .wp-list-table .column-dia_chi       { width: 22%; word-wrap: break-word; }
            .wp-list-table .column-cong_suat     { width: 7%;  text-align: center; }
            .wp-list-table .column-chieu_dai     { width: 7%;  text-align: center; }
            .wp-list-table .column-nghe_chinh    { width: 10%; word-wrap: break-word; }
            .wp-list-table .column-giay_phep     { width: 9%;  word-wrap: break-word; }
            .wp-list-table .column-thoi_han      { width: 9%; }
            .status-expired { color:#d63638; font-weight:bold; background:#fcf0f1; padding:2px 5px; border-radius:3px; border:1px solid #d63638; }
            .status-warning { color:#c88400; font-weight:bold; background:#fff8e5; padding:2px 5px; border-radius:3px; border:1px solid #c88400; }
            .expiry-notice  { background:#fff; border-left:4px solid #d63638; padding:10px; margin-bottom:15px; box-shadow:0 1px 1px rgba(0,0,0,.04); }
            .multiselect-box { position:relative; width:100%; }
            .multiselect-display { background:#fff; border:1px solid #8c8f94; padding:5px 10px; cursor:pointer; border-radius:3px; min-height:30px; display:flex; align-items:center; justify-content:space-between; }
            .multiselect-display::after { content:'▼'; font-size:10px; color:#646970; }
            .multiselect-options { display:none; position:absolute; top:100%; left:0; right:0; background:#fff; border:1px solid #8c8f94; border-top:none; z-index:999; max-height:200px; overflow-y:auto; box-shadow:0 3px 6px rgba(0,0,0,0.1); }
            .multiselect-options label { display:block; padding:8px 10px; border-bottom:1px solid #f0f0f1; cursor:pointer; }
            .multiselect-options label:hover { background:#f0f6fc; }
            .multiselect-options label:last-child { border-bottom:none; }
        </style>
        <div class="wrap">
            <h1>Quản lý Dữ liệu Tàu cá</h1>

            <?php if ( isset($_GET['action']) && $_GET['action'] === 'edit_vessel' && isset($_GET['vessel_id']) ) :
                $edit_id = intval($_GET['vessel_id']);
                $v_edit  = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $edit_id));
                if ( $v_edit ) : ?>
                <div style="background:#fff; padding:20px; border:1px solid #2271b1; margin-bottom:20px; border-left-width:5px;">
                    <h3>📝 Chỉnh sửa thông tin tàu: <span style="color:#2271b1;"><?php echo esc_html($v_edit->so_dang_ky); ?></span></h3>
                    <form method="post">
                        <?php wp_nonce_field('qlslts_edit_vessel_nonce'); ?>
                        <input type="hidden" name="vessel_db_id" value="<?php echo esc_attr($edit_id); ?>">
                        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:15px;">
                            <p><label><b>Số đăng ký (Không được sửa):</b></label><br><input type="text" value="<?php echo esc_attr($v_edit->so_dang_ky); ?>" class="regular-text" disabled></p>
                            <p><label><b>Chủ tàu/Thuyền trưởng:</b></label><br><input type="text" name="u_chu_tau" value="<?php echo esc_attr($v_edit->chu_tau); ?>" class="regular-text"></p>
                            <p><label><b>Số điện thoại:</b></label><br><input type="text" name="u_sdt" value="<?php echo esc_attr($v_edit->so_dien_thoai); ?>" class="regular-text"></p>
                            <p><label><b>Địa chỉ:</b></label><br><input type="text" name="u_dia_chi" value="<?php echo esc_attr($v_edit->dia_chi); ?>" class="regular-text"></p>
                            <p><label><b>Chiều dài (m):</b></label><br><input type="text" name="u_chieu_dai" value="<?php echo esc_attr($v_edit->chieu_dai_tau); ?>" class="small-text"></p>
                            <p><label><b>Công suất (KW):</b></label><br><input type="text" name="u_cong_suat" value="<?php echo esc_attr($v_edit->cong_suat_tau); ?>" class="small-text"></p>
                            <p><label><b>Nghề chính:</b></label><br><input type="text" name="u_nghe" value="<?php echo esc_attr($v_edit->nghe_chinh); ?>" class="regular-text"></p>
                            <p><label><b>Giấy phép KT:</b></label><br><input type="text" name="u_gp" value="<?php echo esc_attr($v_edit->giay_phep_khai_thac); ?>" class="regular-text"></p>
                            <p><label><b>Thời hạn GP (d/m/Y):</b></label><br><input type="text" name="u_thoi_han" value="<?php echo esc_attr($v_edit->thoi_han_den); ?>" class="regular-text"></p>
                        </div>
                        <p>
                            <input type="submit" name="qlslts_save_vessel" class="button button-primary" value="Cập nhật thông tin">
                            <a href="?page=qlslts-vessels" class="button">Hủy bỏ</a>
                        </p>
                    </form>
                </div>
                <?php endif; endif; ?>

            <?php if ( $expired_count > 0 || $soon_expired_count > 0 ) : ?>
                <div class="expiry-notice">
                    <strong style="color:#d63638;">CẢNH BÁO GIẤY PHÉP:</strong>
                    Hiện có <strong><?php echo $expired_count; ?></strong> tàu đã hết hạn; Có
                    <strong><?php echo $soon_expired_count; ?></strong> tàu sắp hết hạn trong 30 ngày tới.
                    <a href="<?php echo esc_url(wp_nonce_url(admin_url('admin.php?page=qlslts-vessels&action=export_expired_vessels'), 'qlslts_export_nonce')); ?>"
                       class="button button-small" style="margin-left:15px; background:#d63638; color:#fff; border:none;">
                        <span class="dashicons dashicons-download" style="font-size:16px; vertical-align:middle; margin-top:3px;"></span> Xuất danh sách tàu hết hạn (.xlsx)
                    </a>
                </div>
            <?php endif; ?>

            <?php if ( isset($_GET['upload_success']) ) :
                $added   = isset($_GET['added'])   ? intval($_GET['added'])   : 0;
                $updated = isset($_GET['updated'])  ? intval($_GET['updated']) : 0;
                $cleaned = isset($_GET['cleaned']) && $_GET['cleaned'] == 1;
            ?>
                <div class="updated notice is-dismissible"><p>
                    <strong>Nhập dữ liệu hoàn tất!</strong><br>
                    <?php if ( $cleaned ) echo '<span style="color:#d63638;">- Đã xóa toàn bộ dữ liệu cũ theo yêu cầu.</span><br>'; ?>
                    - Đã thêm mới: <strong><?php echo $added; ?></strong> tàu.<br>
                    - Đã cập nhật: <strong><?php echo $updated; ?></strong> tàu.
                </p></div>
            <?php endif; ?>
            <?php if ( isset($_GET['upload_error']) ) :
                $ur = isset( $_GET['qlslts_upload_reason'] ) ? sanitize_key( wp_unslash( $_GET['qlslts_upload_reason'] ) ) : '';
                $upload_msgs = array(
                    'size'    => 'File vượt quá giới hạn cho phép (hosting/php.ini). Hãy chia nhỏ file hoặc tăng upload_max_filesize / post_max_size.',
                    'partial' => 'File chỉ tải lên một phần. Vui lòng thử lại.',
                    'nofile'  => 'Chưa chọn file hoặc không nhận được tệp từ trình duyệt.',
                    'tmp'     => 'Thư mục tạm trên server không khả dụng.',
                    'write'   => 'Không ghi được file tạm trên server.',
                    'ext'     => 'Phần mở rộng đã chặn upload trên server.',
                    'invalid' => 'Đường dẫn tệp tạm không hợp lệ.',
                    'process' => 'Lỗi khi xử lý dữ liệu (có thể do timeout hoặc dữ liệu lỗi). Xem log server hoặc thử file nhỏ hơn.',
                    'unknown' => 'Có lỗi khi tải file lên.',
                );
                $um = isset( $upload_msgs[ $ur ] ) ? $upload_msgs[ $ur ] : $upload_msgs['unknown'];
                ?>
                <div class="error notice is-dismissible"><p><?php echo esc_html( $um ); ?></p></div>
            <?php endif; ?>
            <?php if ( isset($_GET['edit_ok']) && $_GET['edit_ok'] == 1 && isset($_GET['sdk']) ) : ?>
                <div class="updated notice is-dismissible"><p>📝 Cập nhật hoàn tất: Tàu <strong><?php echo esc_html($_GET['sdk']); ?></strong> đã được lưu.</p></div>
            <?php endif; ?>
            <?php if ( isset($_GET['del_single_ok']) && isset($_GET['sdk']) ) : ?>
                <div class="updated notice is-dismissible"><p>🗑️ Đã xóa tàu: <strong><?php echo esc_html($_GET['sdk']); ?></strong></p></div>
            <?php endif; ?>
            <?php if ( isset($_GET['del_bulk_ok']) ) : ?>
                <div class="updated notice is-dismissible"><p>🚀 Đã xóa tổng cộng <strong><?php echo intval($_GET['del_bulk_ok']); ?></strong> tàu.</p></div>
            <?php endif; ?>
            <?php if ( isset($_GET['no_select']) ) : ?>
                <div class="error notice is-dismissible"><p>⚠️ Bạn chưa tích chọn tỉnh nào để xóa.</p></div>
            <?php endif; ?>

            <div style="background:#fff; padding:15px; border:1px solid #ccd0d4; margin-bottom:20px;">
                <h2>Nhập dữ liệu từ file CSV/XLSX</h2>
                <form method="post" enctype="multipart/form-data">
                    <?php wp_nonce_field('qlslts_csv_upload_nonce'); ?>
                    <label for="vessel_csv_file">Chọn tệp .XLSX hoặc .CSV:</label>
                    <input type="file" id="vessel_csv_file" name="vessel_csv_file" accept=".csv,.xlsx" required>
                    <?php if ( current_user_can('manage_options') ) : ?>
                    <details style="margin:15px 0; border:1px solid #ccd0d4; border-radius:4px; background:#f9f9f9;">
                        <summary style="padding:8px 12px; cursor:pointer; color:#d63638; font-weight:500;">
                            <span class="dashicons dashicons-warning" style="margin-top:2px;"></span> Tùy chọn nâng cao (Dành cho quản trị viên)
                        </summary>
                        <div style="padding:10px 15px; border-top:1px solid #ccd0d4; background:#fff8f7;">
                            <label style="display:flex; align-items:center; cursor:pointer; color:#d63638; font-weight:bold;">
                                <input type="checkbox" name="delete_before_import" value="yes" style="margin-right:10px;"
                                       onclick="if(this.checked) return confirm('CẢNH BÁO: Hành động này sẽ XÓA TRẮNG cơ sở dữ liệu tàu cá hiện tại. Bạn có chắc chắn không?');">
                                Xác nhận xóa sạch dữ liệu cũ trước khi nhập mới
                            </label>
                            <div style="margin-top:15px; padding-top:15px; border-top:1px dotted #d63638;">
                                <label style="color:#d63638; font-weight:bold;">Chọn các tỉnh để xóa toàn bộ tàu:</label>
                                <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(180px, 1fr)); gap:10px; margin:10px 0; max-height:150px; overflow-y:auto; background:#fff; padding:10px; border:1px solid #ccd0d4;">
                                    <?php foreach ( $list_provinces as $p ) : ?>
                                        <label style="cursor:pointer; color:#333;">
                                            <input type="checkbox" name="delete_provinces_list[]" value="<?php echo esc_attr($p->ma_tau); ?>">
                                            <?php echo esc_html($p->ten_tinh . ' (' . $p->ma_tau . ')'); ?>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                                <p>
                                    <input type="submit" name="qlslts_delete_province_bulk"
                                           class="button" style="background:#d63638; color:#fff; border:none;"
                                           value="🗑️ XÓA TOÀN BỘ TÀU CỦA CÁC TỈNH ĐÃ CHỌN"
                                           onclick="var p=document.querySelectorAll('input[name=\'delete_provinces_list[]\']:checked');if(p.length===0){alert('Vui lòng chọn ít nhất 1 tỉnh!');return false;}return confirm('CẢNH BÁO: Bạn đang xóa '+p.length+' tỉnh. Không thể hoàn tác!');">
                                </p>
                            </div>
                        </div>
                    </details>
                    <?php endif; ?>
                    <input type="submit" name="qlslts_upload_csv" class="button button-primary" value="Bắt đầu Nhập Dữ liệu">
                    <a href="<?php echo esc_url(wp_nonce_url(admin_url('admin.php?page=qlslts-vessels&action=export_vessels_csv'), 'qlslts_export_nonce')); ?>"
                       class="button button-secondary" style="margin-left:10px;">
                        <span class="dashicons dashicons-media-spreadsheet" style="margin-top:4px;"></span> Xuất Sao lưu Excel (.xlsx)
                    </a>
                </form>
            </div>

            <div class="qlslts-filter-box" style="background:#fff; padding:20px; border:1px solid #ccd0d4; margin-bottom:20px;">
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:15px; align-items:end;">
                    <div>
                        <label style="font-weight:bold;">Tỉnh thành:</label>
                        <select id="f_province" style="width:100%;">
                            <option value="">-- Tất cả tỉnh --</option>
                            <?php foreach ( $list_provinces as $p ) : ?>
                                <option value="<?php echo esc_attr($p->ma_tau); ?>" <?php selected($s_province, $p->ma_tau); ?>>
                                    <?php echo esc_html($p->ten_tinh . ' (' . $p->ma_tau . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label style="font-weight:bold;">Số đăng ký:</label>
                        <input type="text" id="f_sdk" value="<?php echo esc_attr($s_sdk); ?>" placeholder="Số tàu..." style="width:100%;">
                    </div>
                    <div>
                        <label style="font-weight:bold;">Xã/Phường:</label>
                        <div class="multiselect-box" id="adr_multiselect">
                            <div class="multiselect-display" onclick="toggleMultiselect('adr_options')">
                                <span id="adr_label">-- Chọn địa phương --</span>
                            </div>
                            <div class="multiselect-options" id="adr_options">
                                <?php foreach ( $mapped_localities as $loc => $ma ) : ?>
                                    <label class="adr-item" data-province="<?php echo esc_attr($ma); ?>">
                                        <input type="checkbox" class="f_adr_cb" value="<?php echo esc_attr($loc); ?>"
                                               <?php echo in_array($loc, $s_localities_active) ? 'checked' : ''; ?>
                                               onchange="updateLabels()">
                                        <?php echo esc_html($loc); ?>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div>
                        <label style="font-weight:bold;">Nghề chính:</label>
                        <select id="f_profession" style="width:100%;">
                            <option value="">-- Tất cả nghề --</option>
                            <?php foreach ( $all_professions as $pro ) : ?>
                                <option value="<?php echo esc_attr($pro); ?>" <?php selected($s_profession, $pro); ?>><?php echo esc_html($pro); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label style="font-weight:bold;">Chiều dài tàu:</label>
                        <div class="multiselect-box" id="len_multiselect">
                            <div class="multiselect-display" onclick="toggleMultiselect('len_options')">
                                <span id="len_label">-- Chọn chiều dài --</span>
                            </div>
                            <div class="multiselect-options" id="len_options">
                                <label><input type="checkbox" class="f_length_cb" value="6-12"  data-text="6-12m"  <?php echo in_array('6-12',  $s_lengths_active) ? 'checked' : ''; ?>> 6m ≤ L &lt; 12m</label>
                                <label><input type="checkbox" class="f_length_cb" value="12-15" data-text="12-15m" <?php echo in_array('12-15', $s_lengths_active) ? 'checked' : ''; ?>> 12m ≤ L &lt; 15m</label>
                                <label><input type="checkbox" class="f_length_cb" value="15-24" data-text="15-24m" <?php echo in_array('15-24', $s_lengths_active) ? 'checked' : ''; ?>> 15m ≤ L &lt; 24m</label>
                                <label><input type="checkbox" class="f_length_cb" value="24up"  data-text="≥ 24m"  <?php echo in_array('24up',  $s_lengths_active) ? 'checked' : ''; ?>> L ≥ 24m</label>
                            </div>
                        </div>
                    </div>
                    <div style="display:flex; gap:5px;">
                        <button type="button" class="button button-primary" onclick="qlslts_run_filter()" style="flex:1;">Lọc</button>
                        <a href="<?php echo esc_url(admin_url('admin.php?page=qlslts-vessels')); ?>" class="button button-secondary">Xóa</a>
                    </div>
                </div>
                <script type="text/javascript">
                function toggleMultiselect(id) {
                    var opts = document.getElementById(id);
                    if (opts) {
                        var visible = opts.style.display === 'block';
                        document.querySelectorAll('.multiselect-options').forEach(function(el){ el.style.display = 'none'; });
                        opts.style.display = visible ? 'none' : 'block';
                    }
                }
                function updateLabels() {
                    var lenSel = [];
                    document.querySelectorAll('.f_length_cb:checked').forEach(function(cb){ lenSel.push(cb.getAttribute('data-text')); });
                    document.getElementById('len_label').innerText = lenSel.length > 0 ? lenSel.join(', ') : '-- Chọn chiều dài --';
                    var adrSel = [];
                    document.querySelectorAll('.f_adr_cb:checked').forEach(function(cb){ adrSel.push(cb.value); });
                    document.getElementById('adr_label').innerText = adrSel.length > 0 ? adrSel.join(', ') : '-- Chọn địa phương --';
                }
                function qlslts_run_filter() {
                    var q = [];
                    var prov = document.getElementById('f_province').value;
                    var sdk  = document.getElementById('f_sdk').value;
                    var pro  = document.getElementById('f_profession').value;
                    var lengths = []; document.querySelectorAll('.f_length_cb:checked').forEach(function(cb){ lengths.push(cb.value); });
                    var locs    = []; document.querySelectorAll('.f_adr_cb:checked').forEach(function(cb){ locs.push(cb.value); });
                    if (prov)           q.push('province_ma='  + encodeURIComponent(prov));
                    if (sdk)            q.push('s_sdk='         + encodeURIComponent(sdk));
                    if (pro)            q.push('s_profession='  + encodeURIComponent(pro));
                    if (lengths.length) q.push('s_lengths='     + encodeURIComponent(lengths.join(',')));
                    if (locs.length)    q.push('s_localities='  + encodeURIComponent(locs.join(',')));
                    window.location.href = '<?php echo esc_js(admin_url('admin.php?page=qlslts-vessels')); ?>' + (q.length ? '&' + q.join('&') : '');
                }
                window.onclick = function(e) {
                    if (!e.target.closest('.multiselect-box')) {
                        document.querySelectorAll('.multiselect-options').forEach(function(opt){ opt.style.display = 'none'; });
                    }
                };
                document.getElementById('f_province').addEventListener('change', function() {
                    var sel = this.value;
                    document.querySelectorAll('.adr-item').forEach(function(item) {
                        if (sel === '' || item.getAttribute('data-province') === sel) {
                            item.style.display = 'block';
                        } else {
                            item.style.display = 'none';
                            item.querySelector('input').checked = false;
                        }
                    });
                    updateLabels();
                });
                window.addEventListener('load', function() {
                    updateLabels();
                    document.getElementById('f_province').dispatchEvent(new Event('change'));
                });
                </script>
            </div>

            <h2>Danh sách Tàu cá hiện tại</h2>
            <p>
                <?php echo empty($s_sdk) ? 'Tổng số tàu cá trong hệ thống:' : 'Số tàu khớp điều kiện tìm kiếm:'; ?>
                <span style="background:#2271b1; color:#fff; padding:2px 8px; border-radius:10px;"><?php echo esc_html($total_items); ?></span>
            </p>

            <table class="wp-list-table widefat fixed striped qlslts-vessels-table">
                <thead>
                    <tr>
                        <th class="column-so_dang_ky">Số đăng ký</th>
                        <th class="column-chu_tau">Chủ tàu/Thuyền trưởng</th>
                        <th class="column-so_dien_thoai">Số điện thoại</th>
                        <th class="column-dia_chi">Địa chỉ</th>
                        <th class="column-cong_suat">Công suất (KW)</th>
                        <th class="column-chieu_dai">Chiều dài (m)</th>
                        <th class="column-nghe_chinh">Nghề chính</th>
                        <th class="column-giay_phep">Giấy phép KT</th>
                        <th class="column-thoi_han">Thời hạn GP</th>
                        <th style="width:80px; text-align:center;">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ( $vessels ) : foreach ( $vessels as $v ) : ?>
                    <tr>
                        <td class="column-so_dang_ky"><strong><?php echo esc_html($v->so_dang_ky); ?></strong></td>
                        <td class="column-chu_tau"><?php echo esc_html($v->chu_tau); ?></td>
                        <td class="column-so_dien_thoai"><?php echo esc_html($v->so_dien_thoai); ?></td>
                        <td class="column-dia_chi"><?php echo esc_html($v->dia_chi); ?></td>
                        <td class="column-cong_suat" style="text-align:center;"><?php echo esc_html($v->cong_suat_tau); ?></td>
                        <td class="column-chieu_dai" style="text-align:center;"><?php echo esc_html($v->chieu_dai_tau); ?></td>
                        <td class="column-nghe_chinh"><?php echo esc_html($v->nghe_chinh ?? ''); ?></td>
                        <td class="column-giay_phep"><?php echo esc_html($v->giay_phep_khai_thac); ?></td>
                        <td class="column-thoi_han">
                            <?php
                            $dt = DateTime::createFromFormat('d/m/Y', $v->thoi_han_den);
                            if ( $dt ) {
                                $ts  = $dt->getTimestamp();
                                $now = time();
                                if ( $ts < $now )                            echo '<span class="status-expired">' . esc_html($v->thoi_han_den) . '</span>';
                                elseif ( $ts <= strtotime('+30 days') )      echo '<span class="status-warning">'  . esc_html($v->thoi_han_den) . '</span>';
                                else                                          echo esc_html($v->thoi_han_den);
                            } else {
                                echo esc_html($v->thoi_han_den);
                            }
                            ?>
                        </td>
                        <td style="text-align:center;">
                            <a href="<?php echo esc_url(admin_url('admin.php?page=qlslts-vessels&action=edit_vessel&vessel_id=' . $v->id)); ?>"
                               class="button button-small" style="margin-bottom:2px; width:100%;">Sửa</a><br>
                            <a href="<?php echo esc_url(wp_nonce_url(admin_url('admin.php?page=qlslts-vessels&action=delete_single_vessel&vessel_id=' . $v->id), 'delete_vessel_' . $v->id)); ?>"
                               class="button button-small"
                               style="color:#d63638; border-color:#d63638; width:100%;"
                               onclick="return confirm('Xóa tàu: <?php echo esc_js($v->so_dang_ky); ?>? Không thể hoàn tác.');">Xóa</a>
                        </td>
                    </tr>
                    <?php endforeach; else : ?>
                        <tr><td colspan="10">Chưa có dữ liệu. Vui lòng nhập từ file CSV/XLSX.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <?php if ( $total_pages > 1 ) :
                // FIX #4: Dùng $s_sdk thay vì $search_term (undefined)
                $base_url = admin_url('admin.php?page=qlslts-vessels');
                if ( ! empty($s_sdk) ) $base_url = add_query_arg('s_sdk', $s_sdk, $base_url);
                $pg = paginate_links(array(
                    'base'      => $base_url . '%_%',
                    'format'    => '&paged=%#%',
                    'current'   => $current_page,
                    'total'     => $total_pages,
                    'prev_text' => '‹ Trang trước',
                    'next_text' => 'Trang sau ›',
                    'mid_size'  => 2,
                    'end_size'  => 1,
                ));
                if ( $pg ) echo '<div class="tablenav"><div class="tablenav-pages" style="margin:1em 0;">' . $pg . '</div></div>';
            endif; ?>
        </div>
        <?php
    }

    // =========================================================================
    // UPLOAD & NHẬP DỮ LIỆU
    // =========================================================================

    /**
     * FIX #2: Thêm is_uploaded_file() để chống path traversal.
     */
    public function handle_csv_upload() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'qlslts_tau_ca';

        // Xóa 1 tàu
        if ( isset($_GET['action']) && $_GET['action'] === 'delete_single_vessel' && isset($_GET['vessel_id']) ) {
            $v_id = intval($_GET['vessel_id']);
            check_admin_referer('delete_vessel_' . $v_id);
            if ( ! current_user_can('manage_options') ) return;
            $v_sdk  = $wpdb->get_var($wpdb->prepare("SELECT so_dang_ky FROM $table_name WHERE id = %d", $v_id));
            $result = $wpdb->delete($table_name, array('id' => $v_id));
            if ( $result ) wp_redirect(admin_url('admin.php?page=qlslts-vessels&del_single_ok=1&sdk=' . urlencode($v_sdk)));
            else           wp_redirect(admin_url('admin.php?page=qlslts-vessels&upload_error=1'));
            exit;
        }

        // Lưu thông tin tàu đã sửa
        if ( isset($_POST['qlslts_save_vessel']) ) {
            check_admin_referer('qlslts_edit_vessel_nonce');
            if ( ! current_user_can('manage_options') ) return;
            $db_id = intval($_POST['vessel_db_id']);
            $v_sdk = $wpdb->get_var($wpdb->prepare("SELECT so_dang_ky FROM $table_name WHERE id = %d", $db_id));
            $wpdb->update($table_name, array(
                'chu_tau'             => sanitize_text_field($_POST['u_chu_tau']),
                'so_dien_thoai'       => sanitize_text_field($_POST['u_sdt']),
                'dia_chi'             => sanitize_text_field($_POST['u_dia_chi']),
                'chieu_dai_tau'       => str_replace(',', '.', sanitize_text_field($_POST['u_chieu_dai'])),
                'cong_suat_tau'       => str_replace(',', '.', sanitize_text_field($_POST['u_cong_suat'])),
                'nghe_chinh'          => sanitize_text_field($_POST['u_nghe']),
                'giay_phep_khai_thac' => sanitize_text_field($_POST['u_gp']),
                'thoi_han_den'        => sanitize_text_field($_POST['u_thoi_han']),
            ), array('id' => $db_id));
            wp_redirect(admin_url('admin.php?page=qlslts-vessels&edit_ok=1&sdk=' . urlencode($v_sdk)));
            exit;
        }

        // Xóa theo danh sách tỉnh
        if ( isset($_POST['qlslts_delete_province_bulk']) ) {
            check_admin_referer('qlslts_csv_upload_nonce');
            if ( ! current_user_can('manage_options') ) return;
            $selected = isset($_POST['delete_provinces_list']) ? (array)$_POST['delete_provinces_list'] : array();
            if ( ! empty($selected) ) {
                $total = 0;
                foreach ( $selected as $ma ) {
                    $ma = sanitize_text_field($ma);
                    if ( ! empty($ma) ) {
                        $deleted = $wpdb->query($wpdb->prepare("DELETE FROM $table_name WHERE so_dang_ky LIKE %s", $wpdb->esc_like($ma) . '%'));
                        if ( $deleted !== false ) $total += $deleted;
                    }
                }
                wp_redirect(admin_url('admin.php?page=qlslts-vessels&del_bulk_ok=' . intval($total)));
            } else {
                wp_redirect(admin_url('admin.php?page=qlslts-vessels&no_select=1'));
            }
            exit;
        }

        if ( isset($_REQUEST['action']) && $_REQUEST['action'] === 'export_excel19' ) return;
        if ( ! isset($_POST['qlslts_upload_csv']) ) return;
        if ( ! current_user_can('manage_options') ) return;
        check_admin_referer('qlslts_csv_upload_nonce');

        if ( function_exists( 'qlslts_boost_io_limits' ) ) {
            qlslts_boost_io_limits();
        } else {
            @set_time_limit( 0 );
            @ini_set( 'memory_limit', '512M' );
        }

        if ( ! isset( $_FILES['vessel_csv_file'] ) ) {
            wp_redirect( admin_url( 'admin.php?page=qlslts-vessels&upload_error=1&qlslts_upload_reason=nofile' ) );
            exit;
        }

        $file_err = isset( $_FILES['vessel_csv_file']['error'] ) ? (int) $_FILES['vessel_csv_file']['error'] : UPLOAD_ERR_NO_FILE;
        if ( $file_err !== UPLOAD_ERR_OK ) {
            $reason = function_exists( 'qlslts_upload_error_slug' ) ? qlslts_upload_error_slug( $file_err ) : 'unknown';
            wp_redirect( admin_url( 'admin.php?page=qlslts-vessels&upload_error=1&qlslts_upload_reason=' . rawurlencode( $reason ) ) );
            exit;
        }

        // FIX #2: Kiểm tra is_uploaded_file()
        if ( ! is_uploaded_file( $_FILES['vessel_csv_file']['tmp_name'] ) ) {
            wp_redirect( admin_url( 'admin.php?page=qlslts-vessels&upload_error=1&qlslts_upload_reason=invalid' ) );
            exit;
        }

        $fsize = isset( $_FILES['vessel_csv_file']['size'] ) ? (int) $_FILES['vessel_csv_file']['size'] : 0;
        $max   = wp_max_upload_size();
        if ( $max > 0 && $fsize > $max ) {
            wp_redirect( admin_url( 'admin.php?page=qlslts-vessels&upload_error=1&qlslts_upload_reason=size' ) );
            exit;
        }

        $file_path = $_FILES['vessel_csv_file']['tmp_name'];
        $file_name = sanitize_file_name($_FILES['vessel_csv_file']['name']);
        $extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if ( isset($_POST['delete_before_import']) && $_POST['delete_before_import'] === 'yes' ) {
            $wpdb->query("TRUNCATE TABLE $table_name");
        }

        $rows = array();
        if ( $extension === 'xlsx' ) {
            if ( $xlsx = SimpleXLSX::parse($file_path) ) {
                $rows = $xlsx->rows();
            } else {
                wp_die('Lỗi đọc file Excel: ' . SimpleXLSX::parseError());
            }
        } else {
            if ( ($handle = fopen($file_path, 'r')) !== false ) {
                $first = fgets($handle);
                $first = preg_replace('/^\xEF\xBB\xBF/', '', $first);
                $delim = ( substr_count($first, ';') > substr_count($first, ',') ) ? ';' : ',';
                rewind($handle);
                while ( ($data = fgetcsv($handle, 0, $delim)) !== false ) $rows[] = $data;
                fclose($handle);
            }
        }

        if ( empty($rows) ) {
            wp_redirect(admin_url('admin.php?page=qlslts-vessels&upload_error=1'));
            exit;
        }

        $header = array_shift($rows);
        $header = array_map(function($h) {
            return strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string)$h)));
        }, $header);
        $column_map = array_flip($header);
        if ( isset($column_map['lmax']) && ! isset($column_map['chieu_dai_tau']) ) {
            $column_map['chieu_dai_tau'] = $column_map['lmax'];
        }

        $added_count = 0; $updated_count = 0;

        try {
        $wpdb->query('START TRANSACTION');

        foreach ( $rows as $data ) {
            $getv = function($col) use ($data, $column_map) {
                if ( ! isset($column_map[$col]) ) return '';
                $idx = $column_map[$col];
                return isset($data[$idx]) ? trim((string)$data[$idx]) : '';
            };

            $raw_sdk = $getv('so_dang_ky');
            if ( empty($raw_sdk) ) continue;

            $clean_sdk = mb_strtoupper(preg_replace('/[^A-Z0-9\-\/Đ]/iu', '', str_replace(' ', '', $raw_sdk)), 'UTF-8');

            $result = $wpdb->replace($table_name, array(
                'so_dang_ky'          => $clean_sdk,
                'chu_tau'             => $getv('chu_tau'),
                'dia_chi'             => $getv('dia_chi'),
                'so_dien_thoai'       => $getv('so_dien_thoai'),
                'chieu_dai_tau'       => str_replace(',', '.', $getv('chieu_dai_tau')),
                'cong_suat_tau'       => str_replace(',', '.', $getv('cong_suat_tau')),
                'giay_phep_khai_thac' => $getv('giay_phep_khai_thac'),
                'thoi_han_den'        => $getv('thoi_han_den'),
                'nghe_chinh'          => $getv('nghe_chinh'),
            ));
            if ( $result === 1 )      $added_count++;
            elseif ( $result === 2 )  $updated_count++;
        }
        $wpdb->query('COMMIT');
        } catch ( Throwable $e ) {
            if ( $wpdb->last_error ) {
                $wpdb->query( 'ROLLBACK' );
            }
            if ( function_exists( 'error_log' ) ) {
                error_log( 'QLSLTS vessel import: ' . $e->getMessage() );
            }
            wp_redirect( admin_url( 'admin.php?page=qlslts-vessels&upload_error=1&qlslts_upload_reason=process' ) );
            exit;
        }

        wp_redirect(add_query_arg(array(
            'upload_success' => 1,
            'added'          => $added_count,
            'updated'        => $updated_count,
            'cleaned'        => ( isset($_POST['delete_before_import']) && $_POST['delete_before_import'] === 'yes' ) ? 1 : 0,
        ), admin_url('admin.php?page=qlslts-vessels')));
        exit;
    }

    // =========================================================================
    // XUẤT DỮ LIỆU EXCEL
    // =========================================================================

    /**
     * FIX #3: Thêm ob_end_clean() trước khi gửi header() để tránh "headers already sent".
     */
    public function handle_csv_export() {
        $action = isset($_GET['action']) ? sanitize_key($_GET['action']) : '';
        if ( ! in_array($action, array('export_vessels_csv', 'export_expired_vessels'), true) ) return;

        if ( function_exists( 'qlslts_boost_io_limits' ) ) {
            qlslts_boost_io_limits();
        }

        if ( $action === 'export_vessels_csv' && ! current_user_can('manage_options') ) {
            wp_die('Chỉ Quản trị viên mới được xuất toàn bộ danh sách tàu.');
        }
        if ( ! is_user_logged_in() ) return;
        if ( ! check_admin_referer('qlslts_export_nonce') ) return;

        global $wpdb;
        $table_name = $wpdb->prefix . 'qlslts_tau_ca';

        if ( $action === 'export_expired_vessels' ) {
            $next_30 = date('Y-m-d', strtotime('+30 days'));
            $vessels  = $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM $table_name WHERE STR_TO_DATE(thoi_han_den, '%%d/%%m/%%Y') <= %s ORDER BY STR_TO_DATE(thoi_han_den, '%%d/%%m/%%Y') ASC",
                $next_30
            ), ARRAY_A);
            $filename = 'tau_het_han_' . date('Y-m-d') . '.xlsx';
        } else {
            $vessels  = $wpdb->get_results("SELECT * FROM $table_name ORDER BY id ASC", ARRAY_A);
            $filename = 'sao_luu_tau_ca_' . date('Y-m-d_H-i') . '.xlsx';
        }

        if ( empty($vessels) ) wp_die('Không có dữ liệu để xuất file.');

        $data = array(array('Số đăng ký','Chủ tàu','Địa chỉ','Số điện thoại','Chiều dài (m)','Công suất (KW)','Nghề chính','Giấy phép KT','Thời hạn GP'));
        foreach ( $vessels as $v ) {
            $data[] = array(
                $v['so_dang_ky'], $v['chu_tau'], $v['dia_chi'], $v['so_dien_thoai'],
                $v['chieu_dai_tau'], $v['cong_suat_tau'], $v['nghe_chinh'],
                $v['giay_phep_khai_thac'], $v['thoi_han_den'],
            );
        }

        // FIX #3: Dọn buffer trước khi SimpleXLSXGen gửi header
        while ( ob_get_level() ) ob_end_clean();

        SimpleXLSXGen::fromArray($data)->downloadAs($filename);
        exit;
    }

    // =========================================================================
    // REST API
    // =========================================================================

    public function rest_permission() {
        return is_user_logged_in() && current_user_can('read');
    }

    public function register_rest_routes() {
        register_rest_route('qlslts/v1', '/vessels', array(
            'methods'             => 'GET',
            'callback'            => array($this, 'rest_list_vessels'),
            'permission_callback' => array($this, 'rest_permission'),
        ));
        register_rest_route('qlslts/v1', '/vessels/(?P<so_dang_ky>[^/]+)', array(
            'methods'             => 'GET',
            'callback'            => array($this, 'rest_get_vessel'),
            'permission_callback' => array($this, 'rest_permission'),
        ));
    }

    public function rest_list_vessels($request) {
        global $wpdb;
        $table  = $wpdb->prefix . 'qlslts_tau_ca';
        $search = strtoupper(sanitize_text_field((string)$request->get_param('search')));
        $limit  = intval($request->get_param('limit'));
        if ( $limit <= 0 ) $limit = 10;
        if ( $limit > 20 ) $limit = 20;
        if ( $search === '' ) return new WP_REST_Response(array(), 200);

        $like = '%' . $wpdb->esc_like($search) . '%';
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT so_dang_ky, chu_tau, chieu_dai_tau, cong_suat_tau, nghe_chinh
             FROM {$table} WHERE UPPER(so_dang_ky) LIKE %s OR UPPER(chu_tau) LIKE %s
             ORDER BY so_dang_ky ASC LIMIT %d",
            $like, $like, $limit
        ), ARRAY_A);
        return new WP_REST_Response($rows ?: array(), 200);
    }

    public function rest_get_vessel($request) {
        global $wpdb;
        $table = $wpdb->prefix . 'qlslts_tau_ca';
        $sdk   = strtoupper(sanitize_text_field((string)$request->get_param('so_dang_ky')));
        if ( $sdk === '' ) return new WP_REST_Response(array(), 200);
        $sdk   = preg_replace('/[^A-Z0-9\-\/]/', '', str_replace(' ', '', $sdk));
        $row   = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table} WHERE UPPER(REPLACE(so_dang_ky,' ','')) = %s LIMIT 1", $sdk
        ), ARRAY_A);
        if ( ! empty($row) && function_exists('qlslts_has_recent_gsl_by_registration') ) {
            $row['gsl_48h_ok'] = qlslts_has_recent_gsl_by_registration($sdk, 48) ? true : false;
        }
        return new WP_REST_Response($row ?: array(), 200);
    }

    // =========================================================================
    // TRANG DANH MỤC MÃ HIỆU TỈNH
    // =========================================================================

    public function render_province_management_page() {
        global $wpdb;
        $table_name      = $wpdb->prefix . 'qlslts_dm_tinh';
        $charset_collate = $wpdb->get_charset_collate();

        if ( $wpdb->get_var("SHOW TABLES LIKE '$table_name'") != $table_name ) {
            $sql = "CREATE TABLE $table_name (
                id mediumint(9) NOT NULL AUTO_INCREMENT,
                ten_tinh varchar(100) NOT NULL,
                ma_tau varchar(10) NOT NULL,
                PRIMARY KEY  (id),
                UNIQUE KEY ma_tau (ma_tau)
            ) $charset_collate;";
            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
            dbDelta($sql);
        }

        if ( isset($_POST['import_excel_data']) ) {
            check_admin_referer('qlslts_import_action');
            $province_data = array(
                array('Hưng Yên','HY và TB'), array('Gia Lai','GL'), array('Đắk Lắk','ĐL và PY'),
                array('Lâm Đồng','LĐ'), array('Đồng Tháp','ĐT'), array('An Giang','AG'),
                array('Quảng Ninh','QN'), array('Hải Phòng','HP'), array('Ninh Bình','NB và NĐ'),
                array('Thanh Hoá','TH'), array('Nghệ An','NA'), array('Hà Tĩnh','HT'),
                array('Quảng Trị','QT và QB'), array('TP Huế','TPH'), array('TP Đà Nẵng','ĐNa'),
                array('Quảng Ngãi','QNg'), array('Khánh Hoà','KH'), array('TP HCM','SG'),
                array('Tây Ninh','LA và TN'), array('Vĩnh Long','VL'), array('DK1','DK1'),
                array('TP Cần Thơ','CT'), array('Cà Mau','CM'),
            );
            $count = 0;
            foreach ( $province_data as $item ) {
                foreach ( explode(' và ', $item[1]) as $ma ) {
                    $ma = trim($ma);
                    if ( ! empty($ma) ) {
                        $wpdb->replace($table_name, array('ten_tinh' => $item[0], 'ma_tau' => $ma));
                        $count++;
                    }
                }
            }
            echo '<div class="updated"><p>✅ Đã nạp thành công ' . $count . ' mã hiệu tàu!</p></div>';
        }

        if ( isset($_POST['save_province']) ) {
            check_admin_referer('qlslts_prov_action');
            $p_id = ! empty($_POST['prov_id']) ? intval($_POST['prov_id']) : 0;
            $data = array(
                'ten_tinh' => sanitize_text_field($_POST['ten_tinh']),
                'ma_tau'   => strtoupper(sanitize_text_field($_POST['ma_tau'])),
            );
            if ( $p_id > 0 ) $wpdb->update($table_name, $data, array('id' => $p_id));
            else              $wpdb->insert($table_name, $data);
        }

        if ( isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id']) ) {
            check_admin_referer('del_prov_' . intval($_GET['id']));
            $wpdb->delete($table_name, array('id' => intval($_GET['id'])));
        }

        $provinces = $wpdb->get_results("SELECT * FROM $table_name ORDER BY ten_tinh ASC");
        $edit_item = ( isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id']) )
            ? $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", intval($_GET['id'])))
            : null;
        $current_page = isset($_GET['page']) ? sanitize_key($_GET['page']) : 'qlslts-provinces';
        ?>
        <div class="wrap">
            <h1>Quản lý Danh mục Mã tàu theo Tỉnh/Thành phố</h1>
            <div style="background:#fff; border-left:4px solid #00a0d2; padding:15px; margin:20px 0; display:flex; align-items:center; justify-content:space-between;">
                <div><strong>⚡ Khởi tạo dữ liệu:</strong> Bấm nút để nạp 23 mã tỉnh từ bảng quy định.</div>
                <form method="post">
                    <?php wp_nonce_field('qlslts_import_action'); ?>
                    <button type="submit" name="import_excel_data" class="button button-primary">NẠP DỮ LIỆU TỪ EXCEL</button>
                </form>
            </div>
            <div style="display:flex; gap:20px;">
                <div style="flex:1; background:#fff; padding:20px; border:1px solid #ccd0d4;">
                    <h3><?php echo $edit_item ? '🖊️ Chỉnh sửa' : '➕ Thêm mới'; ?></h3>
                    <form method="post">
                        <?php wp_nonce_field('qlslts_prov_action'); ?>
                        <input type="hidden" name="prov_id" value="<?php echo $edit_item ? esc_attr($edit_item->id) : ''; ?>">
                        <p><label>Tên Tỉnh/Thành phố:</label><br>
                           <input type="text" name="ten_tinh" value="<?php echo $edit_item ? esc_attr($edit_item->ten_tinh) : ''; ?>" class="regular-text" required></p>
                        <p><label>Mã hiệu (VD: NA, HT):</label><br>
                           <input type="text" name="ma_tau" value="<?php echo $edit_item ? esc_attr($edit_item->ma_tau) : ''; ?>" class="small-text" style="text-transform:uppercase" required></p>
                        <input type="submit" name="save_province" class="button" value="Lưu danh mục">
                        <?php if ( $edit_item ) echo '<a href="' . esc_url(admin_url('admin.php?page=' . $current_page)) . '" class="button">Hủy</a>'; ?>
                    </form>
                </div>
                <div style="flex:2;">
                    <table class="wp-list-table widefat fixed striped">
                        <thead><tr><th style="width:50px;">STT</th><th>Tên Tỉnh</th><th>Mã hiệu</th><th>Thao tác</th></tr></thead>
                        <tbody>
                            <?php if ( $provinces ) : $i = 1; foreach ( $provinces as $row ) : ?>
                            <tr>
                                <td><?php echo $i++; ?></td>
                                <td><strong><?php echo esc_html($row->ten_tinh); ?></strong></td>
                                <td><code><?php echo esc_html($row->ma_tau); ?></code></td>
                                <td>
                                    <a href="<?php echo esc_url(admin_url('admin.php?page=' . $current_page . '&action=edit&id=' . $row->id)); ?>">Sửa</a> |
                                    <a href="<?php echo esc_url(wp_nonce_url(admin_url('admin.php?page=' . $current_page . '&action=delete&id=' . $row->id), 'del_prov_' . $row->id)); ?>"
                                       style="color:red" onclick="return confirm('Xóa tỉnh này?')">Xóa</a>
                                </td>
                            </tr>
                            <?php endforeach; else : ?>
                                <tr><td colspan="4">Bảng trống. Bấm nút nạp dữ liệu ở trên để khởi tạo.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php
    }

    // =========================================================================
    // AJAX LẤY DANH SÁCH XÃ/PHƯỜNG
    // =========================================================================

    /**
     * FIX #5: Thêm check_ajax_referer() để xác thực nonce trước khi trả dữ liệu.
     * Bản gốc không có nonce → bất kỳ request POST nào cũng lấy được dữ liệu địa chỉ.
     */
    public function ajax_get_localities() {
        // FIX #5: Xác thực nonce
        check_ajax_referer('qlslts_vessels_nonce', 'security');
        if ( ! is_user_logged_in() ) {
            $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
            if ( ! preg_match( '/^[0-9a-fA-F:.]+$/', $ip ) ) {
                $ip = 'unknown';
            }
            $key = 'qlslts_rl_get_loc_' . md5( $ip );
            $n   = (int) get_transient( $key );
            $max = (int) apply_filters( 'qlslts_nopriv_rate_limit_max', 120, 'get_localities' );
            if ( $n >= $max ) {
                wp_send_json_error( array( 'message' => 'Quá nhiều yêu cầu. Vui lòng thử lại sau.' ), 429 );
            }
            set_transient( $key, $n + 1, HOUR_IN_SECONDS );
        }

        global $wpdb;
        $ma_tinh = isset($_POST['ma_tinh']) ? sanitize_text_field($_POST['ma_tinh']) : '';
        if ( empty($ma_tinh) ) wp_send_json_error('Mã tỉnh trống');

        $table   = $wpdb->prefix . 'qlslts_tau_ca';
        $results = $wpdb->get_col($wpdb->prepare(
            "SELECT DISTINCT dia_chi FROM $table WHERE so_dang_ky LIKE %s AND dia_chi IS NOT NULL AND dia_chi != ''",
            $wpdb->esc_like($ma_tinh) . '%'
        ));

        $localities = array();
        foreach ( $results as $dc ) {
            $parts = explode(',', $dc);
            $town  = trim($parts[0]);
            if ( ! empty($town) && ! in_array($town, $localities, true) ) {
                $localities[] = $town;
            }
        }
        sort($localities, SORT_STRING | SORT_FLAG_CASE);

        wp_send_json_success(array_values($localities));
    }

} // End class QLSLTS_Vessels