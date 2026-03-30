<?php
if ( ! defined('ABSPATH') ) exit;

$lib_file = plugin_dir_path(__FILE__) . 'SimpleXLSX.php';
if ( file_exists($lib_file) ) {
    require_once $lib_file;
}
use Shuchkin\SimpleXLSXGen;

class QLSLTS_Doi_Soat_CCBP {

    public function __construct() {
        $this->create_audit_log_table();
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('wp_ajax_qlslts_handle_doi_soat_import',              [$this, 'ajax_handle_import']);
        add_action('wp_ajax_qlslts_clear_all_data',                      [$this, 'ajax_clear_all_data']);
        add_action('wp_ajax_qlslts_export_reconciliation',               [$this, 'ajax_export_reconciliation']);
        add_action('wp_ajax_qlslts_export_reconciliation_multicolumn',   [$this, 'ajax_export_reconciliation_multicolumn']);
        add_action('wp_ajax_qlslts_delete_range_data',                   [$this, 'ajax_delete_range_data']);
        add_action('wp_ajax_qlslts_export_master_report',                [$this, 'ajax_export_master_report']);
        add_action('wp_ajax_qlslts_count_excel_turns',                   [$this, 'ajax_count_excel_turns']);
    }

    // =========================================================================
    // HELPERS CHUNG
    // =========================================================================

    private function boost_resources() {
        @set_time_limit(0);
        @ini_set('memory_limit', '2048M');
        if (!headers_sent()) header("X-LiteSpeed-Ignore-Abort: 1");
    }

    public function enqueue_assets($hook) {
        if (strpos($hook, 'qlslts-doi-soat-ccbp') === false) return;
        wp_enqueue_script('jquery-ui-datepicker');
        wp_enqueue_style('jquery-ui-style', 'https://code.jquery.com/ui/1.12.1/themes/smoothness/jquery-ui.css');
    }

    private function get_current_user_context() {
        $user_id  = get_current_user_id();
        $main_job = get_user_meta($user_id, 'qlslts_main_job', true);
        $cang_id  = get_user_meta($user_id, 'cang_ca_id', true);
        $is_admin = current_user_can('manage_options');
        $leader_roles = ['giam_doc', 'pho_giam_doc', 'giam-doc', 'pho-giam-doc'];
        $is_province_leader = in_array($main_job, $leader_roles);
        $can_view_all = ($is_admin || $is_province_leader);
        return [
            'id'            => $user_id,
            'role'          => $main_job,
            'cang_id'       => $cang_id,
            'can_manage'    => $is_admin,
            'can_view_all'  => $can_view_all,
            'is_restricted' => ($can_view_all === true) ? false : !empty($cang_id)
        ];
    }

    private function get_len_group($l) {
        $l = floatval($l);
        if ($l <= 0)  return '---';
        if ($l < 12)  return '6m ≤ Lmax < 12m';
        if ($l < 15)  return '12m ≤ Lmax < 15m';
        if ($l < 24)  return '15m ≤ Lmax < 24m';
        return 'Lmax ≥ 24m';
    }

    private function get_len_bucket($l) {
        $l = floatval($l);
        if ($l <= 0)  return 'chua_ro';
        if ($l < 12)  return 'lt12';
        if ($l < 15)  return '12-15';
        if ($l < 24)  return '15-24';
        return 'ge24';
    }

    private function is_length_in_group($length, $group_input) {
        if (empty($group_input)) return true;
        $l = (float)$length;
        $groups = is_array($group_input) ? $group_input : [$group_input];
        foreach ($groups as $g) {
            if ($g === '6-12'  && $l >= 6  && $l < 12) return true;
            if ($g === '12-15' && $l >= 12 && $l < 15) return true;
            if ($g === '15-24' && $l >= 15 && $l < 24) return true;
            if ($g === 'ge24'  && $l >= 24)             return true;
        }
        return false;
    }

    private function parse_to_ts($str) {
        if (empty($str) || $str == '---') return false;
        return strtotime(str_replace('/', '-', $str));
    }

    public function get_all_ports() {
        $terms = get_terms(['taxonomy' => 'cang_ca', 'hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC']);
        $port_map = [];
        if (!is_wp_error($terms) && !empty($terms)) {
            foreach ($terms as $term) { $port_map[$term->term_id] = $term->name; }
        }
        return !empty($port_map) ? $port_map : ['74' => 'Lạch Quèn', '75' => 'Quỳnh Phương', '76' => 'Lạch Vạn', '77' => 'Cửa Hội'];
    }

    // =========================================================================
    // NẠP DỮ LIỆU TÀU - DÙNG CHUNG (chỉ query 1 lần, cache trong request)
    // =========================================================================

    private $_vessel_cache = null;

    /**
     * Trả về mảng [CLEAN_SDK => [...thông tin tàu...]]
     * Chỉ query DB một lần duy nhất trong toàn bộ request.
     */
    private function get_vessel_map() {
        if ($this->_vessel_cache !== null) return $this->_vessel_cache;
        global $wpdb;
        $rows = $wpdb->get_results(
            "SELECT so_dang_ky, chu_tau, chieu_dai_tau, cong_suat_tau, nghe_chinh, giay_phep_khai_thac, thoi_han_den
             FROM {$wpdb->prefix}qlslts_tau_ca",
            ARRAY_A
        );
        $map = [];
        foreach ($rows as $v) {
            $clean = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', (string)$v['so_dang_ky']));
            $l     = floatval($v['chieu_dai_tau']);
            $map[$clean] = [
                'so_dang_ky'          => $v['so_dang_ky'],
                'chu_tau'             => $v['chu_tau'],
                'chieu_dai_tau'       => $v['chieu_dai_tau'],
                'cong_suat_tau'       => $v['cong_suat_tau'],
                'nghe_chinh'          => $v['nghe_chinh'],
                'giay_phep_khai_thac' => $v['giay_phep_khai_thac'],
                'thoi_han_den'        => $v['thoi_han_den'],
                'len_group_label'     => $this->get_len_group($l),
                'len_bucket'          => $this->get_len_bucket($l),
                'length'              => $l,
            ];
        }
        $this->_vessel_cache = $map;
        return $map;
    }

    // =========================================================================
    // QUERY LÕI: NẠP TOÀN BỘ META CỦA 1 KHOẢNG THỜI GIAN VỀ RAM (1 LẦN DUY NHẤT)
    // =========================================================================

    /**
     * Trả về mảng các record đã pivot sẵn meta:
     * [['sdk'=>..., 'cang_id'=>..., 'time_xuat'=>..., 'time_nhap'=>..., 'time_cap'=>..., 'time_roi'=>..., 'excel_dai'=>...], ...]
     *
     * FIX TIMEOUT: Thay thế toàn bộ vòng lặp get_post_meta() + update_meta_cache() bằng
     * 1 query JOIN duy nhất, xử lý pivot trong PHP.
     */
    private function fetch_raw_records($df, $dt, $filter_cang = '') {
        global $wpdb;
        $this->boost_resources();

        $sql_df = $df . ' 00:00:00';
        $sql_dt = $dt . ' 23:59:59';
        $ctx    = $this->get_current_user_context();

        // Bước 1: Lấy ID (nhanh)
        $id_sql = $wpdb->prepare(
            "SELECT DISTINCT p.ID
             FROM {$wpdb->posts} p
             INNER JOIN {$wpdb->postmeta} m_c ON p.ID = m_c.post_id
                 AND m_c.meta_key = '_nk_cang_ca_id'
             WHERE p.post_type   = 'qlslts_cap_roi'
               AND p.post_status = 'publish'
               AND p.post_date BETWEEN %s AND %s",
            $sql_df, $sql_dt
        );

        if ($ctx['can_view_all']) {
            if (!empty($filter_cang)) {
                $id_sql .= $wpdb->prepare(" AND m_c.meta_value = %s", $filter_cang);
            }
        } else {
            $id_sql .= $wpdb->prepare(" AND m_c.meta_value = %s", $ctx['cang_id']);
        }

        $post_ids = $wpdb->get_col($id_sql);
        if (empty($post_ids)) return [];

        // Bước 2: Nạp meta hàng loạt bằng chunking (mỗi lô 1.000 ID để an toàn nhất)
        $needed_keys = [
            '_nk_so_dang_ky', '_nk_cang_ca_id',
            '_nk_thoi_gian_bao_roi', '_nk_thoi_gian_bao',
            '_nk_thoi_gian_cap',     '_nk_thoi_gian_roi',
            '_nk_excel_chieu_dai',   '_nk_excel_chu_tau',
        ];
        $keys_in = "'" . implode("','", array_map('esc_sql', $needed_keys)) . "'";

        $pivoted = [];
        // KHỞI TẠO MẢNG RỖNG CHO TẤT CẢ ID ĐỂ CHẮC CHẮN KHÔNG RỚT LƯỢT NÀO
        foreach ($post_ids as $pid) {
            $pivoted[$pid] = [];
        }

        foreach (array_chunk($post_ids, 1000) as $chunk) {
            $ids_str  = implode(',', array_map('intval', $chunk));
            $meta_rows = $wpdb->get_results(
                "SELECT post_id, meta_key, meta_value
                 FROM {$wpdb->postmeta}
                 WHERE post_id IN ($ids_str)
                   AND meta_key IN ($keys_in)",
                ARRAY_A
            );
            foreach ($meta_rows as $row) {
                $pivoted[$row['post_id']][$row['meta_key']] = $row['meta_value'];
            }
            unset($meta_rows);
        }

        // Bước 3: Chuẩn hóa thành mảng phẳng - Tôn trọng tuyệt đối nguyên tắc: 1 Post = 1 Lượt
        $records = [];
        foreach ($pivoted as $pid => $m) {
            $sdk = strtoupper(trim($m['_nk_so_dang_ky'] ?? ''));
            // Đã xóa lệnh "if (empty($sdk)) continue;" để ghi nhận đủ mọi lượt cập/rời
            
            $records[] = [
                'log_id'    => $pid,
                'sdk'       => $sdk,
                'cang_id'   => $m['_nk_cang_ca_id']        ?? '',
                'time_xuat' => $m['_nk_thoi_gian_bao_roi'] ?? '',
                'time_nhap' => $m['_nk_thoi_gian_bao']     ?? '',
                'time_cap'  => $m['_nk_thoi_gian_cap']     ?? '',
                'time_roi'  => $m['_nk_thoi_gian_roi']     ?? '',
                'excel_chu' => $m['_nk_excel_chu_tau']     ?? '',
                'excel_dai' => $m['_nk_excel_chieu_dai']   ?? '',
            ];
        }
        unset($pivoted);
        return $records;
    }

    // =========================================================================
    // get_comparison_data — REWRITE: không còn vòng lặp get_post_meta()
    // =========================================================================

    public function get_comparison_data(
        $df = '', $dt = '', $s_sdk = '', $filter_type = '',
        $paged = 1, $per_page = -1,
        $len_group_bp = '', $len_group_cc = '', $filter_cang = ''
    ) {
        $df = !empty($df) ? $df : current_time('Y-m-d');
        $dt = !empty($dt) ? $dt : $df;

        $vessels = $this->get_vessel_map();
        $records = $this->fetch_raw_records($df, $dt, $filter_cang);

        // Lọc SDK
        if (!empty($s_sdk)) {
            $s_upper = strtoupper($s_sdk);
            $records = array_filter($records, fn($r) => strpos($r['sdk'], $s_upper) !== false);
        }

        $data = [];
        foreach ($records as $row) {
            $clean_sdk = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $row['sdk']));
            $v         = $vessels[$clean_sdk] ?? null;

            // Chiều dài: ưu tiên Excel → hồ sơ → '---'
            $current_length = !empty($row['excel_dai'])
                ? $row['excel_dai']
                : ($v ? $v['chieu_dai_tau'] : '');

            $pass_bp = empty($len_group_bp) || $this->is_length_in_group($current_length, $len_group_bp);
            $pass_cc = empty($len_group_cc) || $this->is_length_in_group($current_length, $len_group_cc);

            // Lọc loại hình
            if (!empty($filter_type)) {
                $act       = is_array($filter_type) ? $filter_type : [$filter_type];
                $is_bp_req = (in_array('xuat_lach', $act) || in_array('nhap_lach', $act));
                $is_cc_req = (in_array('cap_cang',  $act) || in_array('roi_cang',  $act));
                if ($is_bp_req && $is_cc_req && !$pass_bp && !$pass_cc) continue;
                if ($is_bp_req && !$is_cc_req && !$pass_bp) continue;
                if ($is_cc_req && !$is_bp_req && !$pass_cc) continue;
            } else {
                if (!$pass_bp && !$pass_cc) continue;
            }

            $t_xuat = !empty($row['time_xuat']) ? $row['time_xuat'] : '---';
            $t_nhap = !empty($row['time_nhap']) ? $row['time_nhap'] : '---';
            $t_cap  = !empty($row['time_cap'])  ? $row['time_cap']  : '---';
            $t_roi  = !empty($row['time_roi'])  ? $row['time_roi']  : '---';

            // Lọc: bỏ record không có bất kỳ mốc thời gian nào khớp filter
            if (!empty($filter_type)) {
                $act = is_array($filter_type) ? $filter_type : [$filter_type];
                $has = false;
                if (in_array('xuat_lach', $act) && $t_xuat !== '---') $has = true;
                if (in_array('nhap_lach', $act) && $t_nhap !== '---') $has = true;
                if (in_array('cap_cang',  $act) && $t_cap  !== '---') $has = true;
                if (in_array('roi_cang',  $act) && $t_roi  !== '---') $has = true;
                if (!$has) continue;
            }

            $data[] = [
                'log_id'    => $row['log_id'],
                'sdk'       => $row['sdk'],
                'chu_tau'   => !empty($row['excel_chu']) ? $row['excel_chu'] : ($v ? $v['chu_tau'] : 'Chưa hồ sơ'),
                'chieu_dai' => $current_length ?: '---',
                'nhom_len'  => $this->get_len_group($current_length),
                'cong_suat' => $v ? $v['cong_suat_tau']       : '---',
                'nghe'      => $v ? $v['nghe_chinh']          : '---',
                'so_gpkt'   => $v ? $v['giay_phep_khai_thac'] : '---',
                'han_gpkt'  => $v ? $v['thoi_han_den']        : '---',
                'times'     => [
                    'xuat_lach' => $t_xuat,
                    'nhap_lach' => $t_nhap,
                    'cap_cang'  => $t_cap,
                    'roi_cang'  => $t_roi,
                ],
            ];
        }

        // Phân trang
        if ($per_page > 0) {
            $offset = ($paged - 1) * $per_page;
            $data   = array_slice($data, $offset, $per_page);
        }

        return $data;
    }

    public function get_total_comparison_records($df = '', $dt = '', $s_sdk = '', $filter_type = '') {
        global $wpdb; 
        $ctx = $this->get_current_user_context();
        $df = !empty($df) ? $df : current_time('Y-m-d'); 
        $dt = !empty($dt) ? $dt : $df;
        
        $sql_df = $df . ' 00:00:00';
        $sql_dt = $dt . ' 23:59:59';

        $sql = "SELECT COUNT(p.ID) FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m_sdk ON p.ID = m_sdk.post_id AND m_sdk.meta_key = '_nk_so_dang_ky'";
        
        if ($ctx['is_restricted']) {
            $sql .= $wpdb->prepare(" INNER JOIN {$wpdb->postmeta} m_cang ON p.ID = m_cang.post_id AND m_cang.meta_key = '_nk_cang_ca_id' AND m_cang.meta_value = %s", $ctx['cang_id']);
        }

        $sql .= $wpdb->prepare(" WHERE p.post_type = 'qlslts_cap_roi' AND p.post_status = 'publish' AND p.post_date BETWEEN %s AND %s", $sql_df, $sql_dt);
        
        if ($s_sdk) $sql .= $wpdb->prepare(" AND m_sdk.meta_value LIKE %s", '%' . $wpdb->esc_like($s_sdk) . '%');

        if ($filter_type === 'all_bp') {
            $sql .= " AND (EXISTS (SELECT 1 FROM {$wpdb->postmeta} WHERE post_id = p.ID AND meta_key = '_nk_thoi_gian_bao_roi' AND meta_value != '' AND meta_value != '---') OR EXISTS (SELECT 1 FROM {$wpdb->postmeta} WHERE post_id = p.ID AND meta_key = '_nk_thoi_gian_bao' AND meta_value != '' AND meta_value != '---'))";
        } elseif ($filter_type === 'all_cc') {
            $sql .= " AND (EXISTS (SELECT 1 FROM {$wpdb->postmeta} WHERE post_id = p.ID AND meta_key = '_nk_thoi_gian_cap' AND meta_value != '' AND meta_value != '---') OR EXISTS (SELECT 1 FROM {$wpdb->postmeta} WHERE post_id = p.ID AND meta_key = '_nk_thoi_gian_roi' AND meta_value != '' AND meta_value != '---'))";
        }
        
        return (int) $wpdb->get_var($sql);
    }

    // =========================================================================
    // get_reconciliation_summary — REWRITE: loại bỏ check_missing_event() N-query
    // =========================================================================

    public function get_reconciliation_summary(
        $df, $dt,
        $len_bp = [], $len_cc = [], $filter_cang = '', $filter_type = ''
    ) {
        $this->boost_resources();

        $len_bp = is_array($len_bp) ? $len_bp : (!empty($len_bp) ? [$len_bp] : []);
        $len_cc = is_array($len_cc) ? $len_cc : (!empty($len_cc) ? [$len_cc] : []);
        $selected_activities = is_array($filter_type) ? $filter_type : (!empty($filter_type) ? [$filter_type] : []);

        // Nạp tất cả dữ liệu 1 lần
        $records = $this->fetch_raw_records($df, $dt, $filter_cang);
        $vessels = $this->get_vessel_map();

        $groups = ['6-12', '12-15', '15-24', 'ge24'];
        $stats  = [
            'total' => [
                'count_xuat_lach' => 0, 'count_nhap_lach' => 0,
                'count_cap_cang'  => 0, 'count_roi_cang'  => 0,
                'unique_xuat' => [], 'unique_nhap' => [],
                'unique_cap'  => [], 'unique_roi'  => [],
                'nhap_no_cap' => [], 'cap_no_nhap' => [],
                'roi_no_xuat_30d' => [], 'missing_at_sea_30d' => [],
            ],
            'by_group' => [],
        ];
        foreach ($groups as $g) {
            $stats['by_group'][$g] = [
                'xuat' => ['turns' => 0, 'vessels' => []],
                'nhap' => ['turns' => 0, 'vessels' => []],
                'cap'  => ['turns' => 0, 'vessels' => []],
                'roi'  => ['turns' => 0, 'vessels' => []],
            ];
        }

        // ==============================================================
        // FIX TIMEOUT CHÍNH: Xây dựng bảng tra cứu SDK → timestamps
        // thay cho check_missing_event() gọi DB N lần
        // ==============================================================
        // sdk_times['SDK']['xuat'] = [ts1, ts2, ...]
        $sdk_times = [];
        foreach ($records as $row) {
            $sdk = strtoupper(trim($row['sdk']));
            if (!isset($sdk_times[$sdk])) {
                $sdk_times[$sdk] = ['xuat' => [], 'nhap' => [], 'cap' => [], 'roi' => []];
            }
            if (!empty($row['time_xuat']) && $row['time_xuat'] !== '---') {
                $ts = $this->parse_to_ts($row['time_xuat']);
                if ($ts) $sdk_times[$sdk]['xuat'][] = $ts;
            }
            if (!empty($row['time_nhap']) && $row['time_nhap'] !== '---') {
                $ts = $this->parse_to_ts($row['time_nhap']);
                if ($ts) $sdk_times[$sdk]['nhap'][] = $ts;
            }
            if (!empty($row['time_cap']) && $row['time_cap'] !== '---') {
                $ts = $this->parse_to_ts($row['time_cap']);
                if ($ts) $sdk_times[$sdk]['cap'][] = $ts;
            }
            if (!empty($row['time_roi']) && $row['time_roi'] !== '---') {
                $ts = $this->parse_to_ts($row['time_roi']);
                if ($ts) $sdk_times[$sdk]['roi'][] = $ts;
            }
        }

        // Hàm thay thế check_missing_event() - O(1) tra từ bảng
        $has_event_near = function($sdk, $base_ts, $target_type, $days, $direction = 'future') use ($sdk_times) {
            if (!isset($sdk_times[$sdk][$target_type])) return false;
            foreach ($sdk_times[$sdk][$target_type] as $ts) {
                if ($direction === 'future') {
                    if ($ts >= $base_ts && $ts <= $base_ts + $days * 86400) return true;
                } else {
                    if ($ts <= $base_ts && $ts >= $base_ts - $days * 86400) return true;
                }
            }
            return false;
        };

        $bp_turns = [];
        $cc_turns = [];

        foreach ($records as $row) {
            $sdk = strtoupper(trim($row['sdk']));
            $clean_sdk = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $sdk));
            $v   = $vessels[$clean_sdk] ?? null;

            $current_length = !empty($row['excel_dai'])
                ? $row['excel_dai']
                : ($v ? $v['chieu_dai_tau'] : 0);

            $pass_bp = empty($len_bp) || $this->is_length_in_group($current_length, $len_bp);
            $pass_cc = empty($len_cc) || $this->is_length_in_group($current_length, $len_cc);

            $mapping = [
                'xuat_lach' => ['k' => 'xuat', 'tot' => 'count_xuat_lach', 'uni' => 'unique_xuat', 'time' => $row['time_xuat'], 'pass' => $pass_bp],
                'nhap_lach' => ['k' => 'nhap', 'tot' => 'count_nhap_lach', 'uni' => 'unique_nhap', 'time' => $row['time_nhap'], 'pass' => $pass_bp],
                'cap_cang'  => ['k' => 'cap',  'tot' => 'count_cap_cang',  'uni' => 'unique_cap',  'time' => $row['time_cap'],  'pass' => $pass_cc],
                'roi_cang'  => ['k' => 'roi',  'tot' => 'count_roi_cang',  'uni' => 'unique_roi',  'time' => $row['time_roi'],  'pass' => $pass_cc],
            ];

            foreach ($mapping as $time_key => $keys) {
                if (!empty($selected_activities) && !in_array($time_key, $selected_activities)) continue;
                if (!$keys['pass']) continue;
                if (empty($keys['time']) || $keys['time'] === '---') continue;

                $stats['total'][$keys['tot']]++;
                
                // Đã đổi toàn bộ $sdk thành $clean_sdk để đếm chính xác tàu không trùng lặp
                $stats['total'][$keys['uni']][$clean_sdk] = 1;
                foreach ($groups as $g) {
                    if ($this->is_length_in_group($current_length, $g)) {
                        $stats['by_group'][$g][$keys['k']]['turns']++;
                        $stats['by_group'][$g][$keys['k']]['vessels'][$clean_sdk] = 1;
                    }
                }
                if ($time_key === 'nhap_lach') $bp_turns[] = ['sdk' => $clean_sdk, 'id' => $row['log_id']];
                if ($time_key === 'cap_cang')  $cc_turns[] = ['sdk' => $clean_sdk, 'id' => $row['log_id']];
            }

            $is_all = empty($selected_activities);

            // Kiểm tra Rời cảng không có Xuất lạch trong 30 ngày — O(1)
            if (($is_all || in_array('roi_cang', $selected_activities))
                && !empty($row['time_roi']) && $row['time_roi'] !== '---' && $pass_cc
            ) {
                $ts_roi = $this->parse_to_ts($row['time_roi']);
                if ($ts_roi && !$has_event_near($sdk, $ts_roi, 'xuat', 30, 'future')) {
                    $stats['total']['roi_no_xuat_30d'][$sdk] = 1;
                }
            }

            // Kiểm tra Xuất lạch quá 30 ngày không Nhập lạch — O(1)
            if (($is_all || in_array('xuat_lach', $selected_activities))
                && !empty($row['time_xuat']) && $row['time_xuat'] !== '---' && $pass_bp
            ) {
                $ts_xuat = $this->parse_to_ts($row['time_xuat']);
                if ($ts_xuat && $ts_xuat < (time() - 30 * 86400)
                    && !$has_event_near($sdk, $ts_xuat, 'nhap', 30, 'future')
                ) {
                    $stats['total']['missing_at_sea_30d'][$sdk] = 1;
                }
            }
        }

        $set_bp = array_keys($stats['total']['unique_nhap']);
        $set_cc = array_keys($stats['total']['unique_cap']);
        $vessels_missing_docking = array_diff($set_bp, $set_cc);
        foreach ($bp_turns as $turn) {
            if (in_array($turn['sdk'], $vessels_missing_docking)) $stats['total']['nhap_no_cap'][] = $turn;
        }
        $vessels_missing_bg = array_diff($set_cc, $set_bp);
        foreach ($cc_turns as $turn) {
            if (in_array($turn['sdk'], $vessels_missing_bg)) $stats['total']['cap_no_nhap'][] = $turn;
        }

        return $stats;
    }

    // =========================================================================
    // IMPORT
    // =========================================================================

    public function ajax_handle_import() {
        $this->boost_resources();
        check_ajax_referer('qlslts_doi_soat_nonce', 'security');
        $ctx = $this->get_current_user_context();
        if (!$ctx['can_manage'] && empty($ctx['cang_id']))
            wp_send_json_error('Bạn không có quyền hoặc chưa được gán mã Cảng.');

        $xlsx_class = class_exists('\Shuchkin\SimpleXLSX') ? '\Shuchkin\SimpleXLSX'
                    : (class_exists('SimpleXLSX') ? 'SimpleXLSX' : '');
        if (!$xlsx_class) wp_send_json_error('Hệ thống thiếu thư viện đọc Excel.');

        // CẤU HÌNH TÁCH BIỆT: BP (Cột 6 SDK, Cột 8/12 Thời gian) | BQL (Cột 1 SDK, Cột 3 Thời gian)
        $config = [
            'bp_file_xuat' => ['type'=>'BP',  'meta'=>'_nk_thoi_gian_bao_roi', 'sdk_idx'=>5, 'time_idx'=>7,  'chu_idx'=>1, 'dai_idx'=>6, 'nghe_idx'=>13],
            'bp_file_nhap' => ['type'=>'BP',  'meta'=>'_nk_thoi_gian_bao',     'sdk_idx'=>5, 'time_idx'=>11, 'chu_idx'=>1, 'dai_idx'=>6, 'nghe_idx'=>13],
            'bql_file_cap' => ['type'=>'BQL', 'meta'=>'_nk_thoi_gian_cap',     'sdk_idx'=>0, 'time_idx'=>2,  'chu_idx'=>1, 'san_luong_idx'=>4, 'dai_idx'=>5, 'bb_idx'=>6],
            'bql_file_roi' => ['type'=>'BQL', 'meta'=>'_nk_thoi_gian_roi',     'sdk_idx'=>0, 'time_idx'=>2,  'bb_idx'=>4, 'nghe_idx'=>5, 'phe_duyet_idx'=>3],
        ];
        $date_pattern = '/(\d{1,2}\/\d{1,2}\/\d{4}\s\d{1,2}:\d{1,2})|(\d{1,2}:\d{1,2}\s\d{1,2}\/\d{1,2}\/\d{4})/';
        $count_success = 0;

        foreach ($config as $file_key => $cfg) {
            if (empty($_FILES[$file_key]['tmp_name'])) continue;
            if ($xlsx = $xlsx_class::parse($_FILES[$file_key]['tmp_name'])) {
                foreach ($xlsx->rows() as $data) {
                    // Ép mảng $data thành array có đủ số phần tử để tránh lỗi index lệch do merged cells
                    $data = array_values((array)$data);
                    $datetime = isset($data[$cfg['time_idx']]) ? trim((string)$data[$cfg['time_idx']]) : '';
                    if (!preg_match($date_pattern, $datetime)) continue;
                    $sdk = isset($data[$cfg['sdk_idx']]) ? strtoupper(trim((string)$data[$cfg['sdk_idx']])) : '';
                    if (strlen($sdk) < 5) continue;

                    $extra = ['cang_id' => $ctx['cang_id']];
                    if ($file_key === 'bp_file_xuat' || $file_key === 'bp_file_nhap') {
                        $extra['chu_tau']   = trim($data[$cfg['chu_idx']]  ?? '');
                        $extra['chieu_dai'] = trim($data[$cfg['dai_idx']]  ?? '');
                        $extra['nghe']      = trim($data[$cfg['nghe_idx']] ?? '');
                    } elseif ($file_key === 'bql_file_cap') {
                        $extra['chu_tau']     = trim($data[$cfg['chu_idx']]        ?? '');
                        $extra['san_luong']   = trim($data[$cfg['san_luong_idx']]  ?? '');
                        $extra['chieu_dai']   = trim($data[$cfg['dai_idx']]        ?? '');
                        $extra['so_bien_ban'] = trim($data[$cfg['bb_idx']]         ?? '');
                    } elseif ($file_key === 'bql_file_roi') {
                        $extra['so_bien_ban']  = trim($data[$cfg['bb_idx']]         ?? '');
                        $extra['nghe']         = trim($data[$cfg['nghe_idx']]       ?? '');
                        $extra['tg_phe_duyet'] = trim($data[$cfg['phe_duyet_idx']]  ?? '');
                    }

                    $this->save_log($sdk, $datetime, $cfg['meta'], $extra);
                    $count_success++;
                }
            }
        }

        if ($count_success > 0)
            wp_send_json_success("Đã xử lý thành công $count_success lượt dữ liệu hợp lệ.");
        else
            wp_send_json_error("Không tìm thấy dữ liệu có định dạng ngày/tháng hợp lệ tại các cột mục tiêu.");
    }

    private function save_log($sdk, $datetime, $meta_key, $extra = []) {
        if (empty($sdk) || empty($datetime) || $datetime == '---') return;
        global $wpdb;
        $sdk_clean = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $sdk));
        $cang_id   = !empty($extra['cang_id']) ? $extra['cang_id'] : '';

        // 1. Tạo Hash định danh dòng để chống import trùng tệp (vẫn cho phép duplicate SDK/Thời gian nếu ở dòng khác)
        $row_hash = md5($sdk_clean . $datetime . $meta_key . $cang_id . serialize($extra));
        $check_exists = $wpdb->get_var($wpdb->prepare("SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_nk_row_hash' AND meta_value = %s LIMIT 1", $row_hash));
        if ($check_exists) return;

        // 2. Chuẩn hóa thời gian — dùng mktime() để tránh strtotime() hiểu sai DD-MM-YYYY
        $ts = false;
        if (preg_match('/(\d{1,2})\/(\d{1,2})\/(\d{4})\s+(\d{1,2}):(\d{1,2})/', $datetime, $m)) {
            // Format DD/MM/YYYY HH:MM (từ file Excel BP)
            $ts = mktime((int)$m[4], (int)$m[5], 0, (int)$m[2], (int)$m[1], (int)$m[3]);
        } elseif (preg_match('/(\d{1,2}):(\d{1,2})\s+(\d{1,2})\/(\d{1,2})\/(\d{4})/', $datetime, $m)) {
            // Format HH:MM DD/MM/YYYY (từ file Excel BQL)
            $ts = mktime((int)$m[1], (int)$m[2], 0, (int)$m[4], (int)$m[3], (int)$m[5]);
        } else {
            $ts = strtotime(str_replace('/', '-', $datetime));
        }
        if (!$ts) return;
        $formatted_time = date('H:i d/m/Y', $ts);

        // 3. Phân loại nhãn dựa trên Meta Key
        $label_map = [
            '_nk_thoi_gian_bao_roi' => 'Xuất lạch (BP)',
            '_nk_thoi_gian_bao'     => 'Nhập lạch (BP)',
            '_nk_thoi_gian_cap'     => 'Cập cảng (BQL)',
            '_nk_thoi_gian_roi'     => 'Rời cảng (BQL)'
        ];
        $type_label = $label_map[$meta_key] ?? 'Lượt tàu';

        // 4. Tạo bản ghi mới hoàn toàn cho mỗi dòng
        $post_id = wp_insert_post([
            'post_title'  => "$type_label $sdk_clean - $formatted_time",
            'post_type'   => 'qlslts_cap_roi',
            'post_status' => 'publish',
            'post_date'   => date('Y-m-d H:i:s', $ts),
        ]);

        if ($post_id) {
            update_post_meta($post_id, '_nk_row_hash',   $row_hash);
            update_post_meta($post_id, '_nk_so_dang_ky', $sdk_clean);
            update_post_meta($post_id, '_nk_cang_ca_id', $cang_id);
            update_post_meta($post_id, $meta_key,        $formatted_time);

            if (!empty($extra['chu_tau']))      update_post_meta($post_id, '_nk_excel_chu_tau',   $extra['chu_tau']);
            if (!empty($extra['chieu_dai']))    update_post_meta($post_id, '_nk_excel_chieu_dai', $extra['chieu_dai']);
            if (!empty($extra['san_luong']))    update_post_meta($post_id, '_nk_san_luong_thuc_te', $extra['san_luong']);
            if (!empty($extra['so_bien_ban']))  update_post_meta($post_id, '_nk_so_bien_ban',     $extra['so_bien_ban']);
            if (!empty($extra['nghe']))         update_post_meta($post_id, '_nk_nghe_khai_thac', $extra['nghe']);
            if (!empty($extra['tg_phe_duyet'])) update_post_meta($post_id, '_nk_thoi_gian_phe_duyet_roi', $extra['tg_phe_duyet']);
        }
    }

    // =========================================================================
    // EXPORT ĐƠN
    // =========================================================================

    public function ajax_export_reconciliation() {
        $this->boost_resources();
        $type        = sanitize_text_field($_GET['type']        ?? '');
        $df          = sanitize_text_field($_GET['df']          ?? date('Y-m-d'));
        $dt          = sanitize_text_field($_GET['dt']          ?? $df);
        $export_mode = sanitize_text_field($_GET['export_mode'] ?? 'turn');
        $filter_cang = sanitize_text_field($_GET['select_cang'] ?? '');
        $filter_type = $_GET['filter_type'] ?? '';
        if (is_array($filter_type)) $filter_type = array_map('sanitize_text_field', $filter_type);

        $len_bp = $_GET['len_group_bp'] ?? [];
        $len_cc = $_GET['len_group_cc'] ?? [];
        if (!is_array($len_bp)) $len_bp = !empty($len_bp) ? [$len_bp] : [];
        if (!is_array($len_cc)) $len_cc = !empty($len_cc) ? [$len_cc] : [];

        if (empty($type)) die('Thiếu tham số.');

        $ctx          = $this->get_current_user_context();
        $final_cang   = $ctx['can_view_all'] ? $filter_cang : $ctx['cang_id'];
        $final_list   = [];

        if (in_array($type, ['nhap_no_cap', 'cap_no_nhap', 'roi_no_xuat_30d', 'missing_at_sea_30d'])) {
            $summary    = $this->get_reconciliation_summary($df, $dt, $len_bp, $len_cc, $final_cang, $filter_type);
            $issue_data = $summary['total'][$type] ?? [];
            if ($type === 'nhap_no_cap' || $type === 'cap_no_nhap') {
                foreach ($issue_data as $item) $final_list[] = $item['sdk'];
            } else {
                $final_list = array_keys($issue_data);
            }
        } else {
            $raw_data = $this->get_comparison_data($df, $dt, '', $type, 1, -1, $len_bp, $len_cc, $final_cang);
            foreach ($raw_data as $row) $final_list[] = $row['sdk'];
        }

        if (empty($final_list)) die('Không tìm thấy dữ liệu.');
        if ($export_mode === 'vessel') $final_list = array_values(array_unique($final_list));

        $vessels = $this->get_vessel_map();
        $current_user = wp_get_current_user();

        $action_map = [
            'xuat_lach'          => 'XUẤT LẠCH',
            'nhap_lach'          => 'NHẬP LẠCH',
            'cap_cang'           => 'CẬP CẢNG',
            'roi_cang'           => 'RỜI CẢNG',
            'nhap_no_cap'        => 'NHẬP LẠCH KHÔNG CẬP CẢNG',
            'cap_no_nhap'        => 'CẬP CẢNG KHÔNG BÁO BP',
            'roi_no_xuat_30d'    => 'RỜI CẢNG QUÁ 30 NGÀY',
            'missing_at_sea_30d' => 'ĐI BIỂN QUÁ 30 NGÀY',
        ];
        $agency_map = [
            'xuat_lach' => 'BP', 'nhap_lach' => 'BP', 'missing_at_sea_30d' => 'BP',
            'cap_cang'  => 'BQL', 'roi_cang' => 'BQL', 'nhap_no_cap' => 'BQL',
            'cap_no_nhap' => 'BQL', 'roi_no_xuat_30d' => 'BQL',
        ];

        $excel_data = [
            ['<b>' . ($action_map[$type] ?? 'ĐỐI SOÁT') . '</b>'],
            ['Thời gian:', date('d/m/Y', strtotime($df)) . ' đến ' . date('d/m/Y', strtotime($dt))],
            ['Người thực hiện:', $current_user->display_name],
            [''],
            ['<b>STT</b>', '<b>Số đăng ký</b>', '<b>Chủ tàu</b>', '<b>Chiều dài (m)</b>', '<b>Nhóm chiều dài</b>', '<b>Công suất (KW)</b>', '<b>Nghề chính</b>', '<b>Số GPKT</b>', '<b>Hạn GPKT</b>'],
        ];

        $stt = 1;
        foreach ($final_list as $sdk) {
            $clean = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $sdk));
            $v     = $vessels[$clean] ?? null;
            if ($v) {
                $excel_data[] = [
                    $stt++, $v['so_dang_ky'], $v['chu_tau'],
                    $v['chieu_dai_tau'], $v['len_group_label'],
                    $v['cong_suat_tau'], $v['nghe_chinh'],
                    $v['giay_phep_khai_thac'], $v['thoi_han_den'],
                ];
            } else {
                $excel_data[] = [$stt++, $sdk, 'Chưa có hồ sơ', '---', '---', '---', '---', '---', '---'];
            }
        }

        $filename = ($agency_map[$type] ?? 'BC') . "_{$type}_" . current_time('H_i_d_m_Y') . ".xlsx";
        if (ob_get_length()) ob_end_clean();
        SimpleXLSXGen::fromArray($excel_data)->setDefaultFont('Arial')->downloadAs($filename);
        exit;
    }

    // =========================================================================
    // EXPORT MULTICOLUMN
    // =========================================================================

    public function ajax_export_reconciliation_multicolumn() {
        $this->boost_resources();
        global $wpdb;

        $df          = sanitize_text_field($_GET['df']          ?? date('Y-m-d'));
        $dt          = sanitize_text_field($_GET['dt']          ?? $df);
        $filter_cang = sanitize_text_field($_GET['select_cang'] ?? '');
        $len_bp      = $_GET['len_group_bp'] ?? [];
        $len_cc      = $_GET['len_group_cc'] ?? [];
        $filter_type = $_GET['filter_type']  ?? '';
        if (!is_array($len_bp)) $len_bp = !empty($len_bp) ? [$len_bp] : [];
        if (!is_array($len_cc)) $len_cc = !empty($len_cc) ? [$len_cc] : [];

        $ctx          = $this->get_current_user_context();
        $current_user = wp_get_current_user();
        $port_map     = $this->get_all_ports();
        $vessels      = $this->get_vessel_map();

        $export_list = [];
        if (!empty($filter_cang)) {
            $export_list[$filter_cang] = $port_map[$filter_cang] ?? 'ĐƠN VỊ';
        } elseif ($ctx['can_view_all']) {
            $export_list['all'] = 'TỔNG HỢP TOÀN TỈNH';
            foreach ($port_map as $id => $name) $export_list[$id] = $name;
        } else {
            $cang_gan = $ctx['cang_id'] ?: $filter_cang;
            if ($cang_gan) $export_list[$cang_gan] = $port_map[$cang_gan] ?? 'ĐƠN VỊ';
        }

        $get_v_info = function($sdk) use ($vessels) {
            $clean = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $sdk));
            if (isset($vessels[$clean]))
                return [$vessels[$clean]['chu_tau'], $vessels[$clean]['len_group_label']];
            return ['Chưa có hồ sơ', '---'];
        };

        // FIX TIMEOUT: Nạp 1 lần toàn bộ records của kỳ, lọc theo cảng trong RAM
        $all_records_raw = $this->fetch_raw_records($df, $dt, ''); // '' = lấy tất cả cảng

        $xlsx = null;

        foreach ($export_list as $c_id => $sheet_name) {
            $target_id = ($c_id === 'all') ? '' : $c_id;

            // Lọc records theo cảng trong RAM thay vì query lại
            $records_for_port = ($target_id === '')
                ? $all_records_raw
                : array_filter($all_records_raw, fn($r) => $r['cang_id'] == $target_id);

            $summary = $this->get_reconciliation_summary($df, $dt, $len_bp, $len_cc, $target_id, $filter_type);

            $sheet_data = [
                ['<b>' . mb_strtoupper($sheet_name, 'UTF-8') . '</b>'],
                ['Thời gian:', 'Từ ' . date('d/m/Y', strtotime($df)) . ' đến ' . date('d/m/Y', strtotime($dt))],
                ['Người thực hiện:', $current_user->display_name . ' (' . current_time('H:i d/m/Y') . ')'],
                [''],
            ];

            $sheet_data[] = [
                '<b>XUẤT LẠCH (BP)</b>', '', '', '', '',
                '<b>NHẬP LẠCH (BP)</b>', '', '', '', '',
                '<b>CẬP CẢNG (CC)</b>',  '', '', '', '',
                '<b>RỜI CẢNG (CC)</b>',
            ];
            $sheet_data[] = [
                '<b>LƯỢT: ' . ($summary['total']['count_xuat_lach'] ?? 0) . '</b>', '', '', '', '',
                '<b>TÀU: '  . count($summary['total']['unique_xuat'] ?? []) . '</b>', '', '', '', '',
                '<b>LƯỢT: ' . ($summary['total']['count_nhap_lach'] ?? 0) . '</b>', '', '', '', '',
                '<b>TÀU: '  . count($summary['total']['unique_nhap'] ?? []) . '</b>', '', '', '', '',
                '<b>LƯỢT: ' . ($summary['total']['count_cap_cang']  ?? 0) . '</b>', '', '', '', '',
                '<b>TÀU: '  . count($summary['total']['unique_cap']  ?? []) . '</b>', '', '', '', '',
                '<b>LƯỢT: ' . ($summary['total']['count_roi_cang']  ?? 0) . '</b>', '', '', '', '',
                '<b>TÀU: '  . count($summary['total']['unique_roi']  ?? []) . '</b>',
            ];
            $sheet_data[] = [
                '<b>STT</b>', '<b>Số đăng ký</b>', '<b>Chủ tàu</b>', '<b>Nhóm</b>', '',
                '<b>STT</b>', '<b>Số đăng ký</b>', '<b>Chủ tàu</b>', '<b>Nhóm</b>', '',
                '<b>STT</b>', '<b>Số đăng ký</b>', '<b>Chủ tàu</b>', '<b>Nhóm</b>', '',
                '<b>STT</b>', '<b>Số đăng ký</b>', '<b>Chủ tàu</b>', '<b>Nhóm</b>', '',
                '<b>STT</b>', '<b>Số đăng ký</b>', '<b>Chủ tàu</b>', '<b>Nhóm</b>', '',
                '<b>STT</b>', '<b>Số đăng ký</b>', '<b>Chủ tàu</b>', '<b>Nhóm</b>', '',
                '<b>STT</b>', '<b>Số đăng ký</b>', '<b>Chủ tàu</b>', '<b>Nhóm</b>', '',
                '<b>STT</b>', '<b>Số đăng ký</b>', '<b>Chủ tàu</b>', '<b>Nhóm</b>',
            ];

            $categories = ['xuat_lach', 'nhap_lach', 'cap_cang', 'roi_cang'];
            if (!empty($filter_type)) {
                $sel        = is_array($filter_type) ? $filter_type : [$filter_type];
                $categories = array_values(array_intersect($categories, $sel));
            }

            // Build data_lists từ records đã lọc trong RAM
            $data_lists = [];
            foreach ($categories as $cat) {
                $time_field_map = [
                    'xuat_lach' => 'time_xuat', 'nhap_lach' => 'time_nhap',
                    'cap_cang'  => 'time_cap',  'roi_cang'  => 'time_roi',
                ];
                $is_bp  = in_array($cat, ['xuat_lach', 'nhap_lach']);
                $tf     = $time_field_map[$cat];
                $logs   = [];
                $unique = [];
                $seen   = [];
                foreach ($records_for_port as $r) {
                    $len = !empty($r['excel_dai']) ? $r['excel_dai']
                         : ($vessels[strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $r['sdk']))] ['chieu_dai_tau'] ?? 0);
                    $pass = $is_bp
                        ? (empty($len_bp) || $this->is_length_in_group($len, $len_bp))
                        : (empty($len_cc) || $this->is_length_in_group($len, $len_cc));
                    if (!$pass) continue;
                    if (empty($r[$tf]) || $r[$tf] === '---') continue;
                    $logs[] = $r;
                    if (!in_array($r['sdk'], $seen)) { $unique[] = $r; $seen[] = $r['sdk']; }
                }
                $data_lists[$cat] = ['logs' => $logs, 'unique' => $unique];
            }

            $max_rows = 0;
            foreach ($data_lists as $dl) $max_rows = max($max_rows, count($dl['logs']), count($dl['unique']));

            for ($i = 0; $i < $max_rows; $i++) {
                $row = [];
                $last_cat = end($categories);
                foreach ($categories as $cat) {
                    foreach (['logs', 'unique'] as $list_key) {
                        if (isset($data_lists[$cat][$list_key][$i])) {
                            $item   = $data_lists[$cat][$list_key][$i];
                            $v_info = $get_v_info($item['sdk']);
                            $row[]  = $i + 1;
                            $row[]  = (string)$item['sdk'];
                            $row[]  = $v_info[0];
                            $row[]  = $v_info[1];
                        } else {
                            $row[] = ''; $row[] = ''; $row[] = ''; $row[] = '';
                        }
                        $row[] = ''; // separator
                    }
                    // Xóa separator cuối cùng của mỗi category (đã thêm 2 lần)
                }
                $sheet_data[] = $row;
            }

            $sn = mb_substr($sheet_name, 0, 30);
            if ($xlsx === null) $xlsx = SimpleXLSXGen::fromArray($sheet_data, $sn);
            else                $xlsx->addSheet($sheet_data, $sn);
        }

        $filename = 'BC_Tong_hop_SideBySide_' . current_time('H_i_d_m_Y') . '.xlsx';
        if (ob_get_length()) ob_end_clean();
        $xlsx->setDefaultFont('Arial')->downloadAs($filename);
        exit;
    }

    // =========================================================================
    // EXPORT MASTER REPORT
    // =========================================================================

    public function ajax_export_master_report() {
        $this->boost_resources();
        global $wpdb;

        $df          = sanitize_text_field($_GET['df']          ?? '');
        $dt          = sanitize_text_field($_GET['dt']          ?? '');
        $df2         = sanitize_text_field($_GET['df2']         ?? '');
        $dt2         = sanitize_text_field($_GET['dt2']         ?? '');
        $filter_cang = sanitize_text_field($_GET['select_cang'] ?? '');
        $filter_type = $_GET['filter_type'] ?? [];

        $len_bp = $_GET['len_group_bp'] ?? [];
        $len_cc = $_GET['len_group_cc'] ?? [];
        if (!is_array($len_bp)) $len_bp = !empty($len_bp) ? [$len_bp] : [];
        if (!is_array($len_cc)) $len_cc = !empty($len_cc) ? [$len_cc] : [];

        $current_user = wp_get_current_user();
        $ctx          = $this->get_current_user_context();
        $is_compare   = (!empty($df2) && $df2 !== 'undefined' && !empty($dt2) && $dt2 !== 'undefined');

        $vessels  = $this->get_vessel_map();
        $port_map = $this->get_all_ports();

        $export_ports = [];
        if (!empty($filter_cang)) {
            $export_ports[$filter_cang] = $port_map[$filter_cang] ?? 'ĐƠN VỊ';
        } elseif ($ctx['can_view_all']) {
            $export_ports['all'] = 'TỔNG HỢP TOÀN TỈNH';
            foreach ($port_map as $id => $name) $export_ports[$id] = "CẢNG " . $name;
        } else {
            $cang_gan = $ctx['cang_id'];
            if ($cang_gan) $export_ports[$cang_gan] = $port_map[$cang_gan] ?? 'ĐƠN VỊ';
        }

        $empty_m = ['xuat' => 0, 'nhap' => 0, 'cap' => 0, 'roi' => 0, 't_xuat' => [], 't_nhap' => [], 't_cap' => [], 't_roi' => []];
        $empty_g = ['total' => $empty_m, 'lt12' => $empty_m, '12-15' => $empty_m, '15-24' => $empty_m, 'ge24' => $empty_m, 'chua_ro' => $empty_m];

        $data = ['p1' => [], 'p2' => []];
        foreach ($export_ports as $p_id => $p_name) {
            $data['p1'][$p_id] = $empty_g;
            if ($is_compare) $data['p2'][$p_id] = $empty_g;
        }

        /**
         * Hàm xử lý 1 kỳ — nạp dữ liệu bằng chunking, không dùng get_post_meta()
         */
        $process_period = function($d_from, $d_to, &$target_data)
            use ($wpdb, $filter_cang, $vessels, $len_bp, $len_cc, $filter_type)
        {
            $c_filter = !empty($filter_cang)
                ? $wpdb->prepare(" AND m_c.meta_value = %s", $filter_cang)
                : "";

            $post_ids = $wpdb->get_col($wpdb->prepare(
                "SELECT DISTINCT p.ID
                 FROM {$wpdb->posts} p
                 INNER JOIN {$wpdb->postmeta} m_c ON p.ID = m_c.post_id AND m_c.meta_key = '_nk_cang_ca_id'
                 WHERE p.post_type = 'qlslts_cap_roi' AND p.post_status = 'publish'
                   AND p.post_date BETWEEN %s AND %s $c_filter",
                $d_from . ' 00:00:00', $d_to . ' 23:59:59'
            ));
            if (empty($post_ids)) return;

            $needed = "'_nk_so_dang_ky','_nk_cang_ca_id','_nk_thoi_gian_bao_roi','_nk_thoi_gian_bao','_nk_thoi_gian_cap','_nk_thoi_gian_roi','_nk_excel_chieu_dai'";

            foreach (array_chunk($post_ids, 2000) as $chunk) {
                $ids_str   = implode(',', array_map('intval', $chunk));
                $meta_rows = $wpdb->get_results(
                    "SELECT post_id, meta_key, meta_value
                     FROM {$wpdb->postmeta}
                     WHERE post_id IN ($ids_str) AND meta_key IN ($needed)",
                    ARRAY_A
                );
                $pivoted = [];
                foreach ($meta_rows as $row) {
                    $pivoted[$row['post_id']][$row['meta_key']] = $row['meta_value'];
                }
                unset($meta_rows);

                foreach ($pivoted as $m) {
                    $raw_sdk = (string)($m['_nk_so_dang_ky'] ?? '');
                    if (!$raw_sdk) continue;

                    $clean_sdk = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $raw_sdk));
                    $v_data    = $vessels[$clean_sdk] ?? null;

                    if (!empty($m['_nk_excel_chieu_dai'])) {
                        $l     = floatval($m['_nk_excel_chieu_dai']);
                        $pass_bp = $this->is_length_in_group($l, $len_bp);
                        $pass_cc = $this->is_length_in_group($l, $len_cc);
                        $group   = $this->get_len_bucket($l);
                    } else {
                        $pass_bp = $v_data ? $this->is_length_in_group($v_data['length'], $len_bp) : true;
                        $pass_cc = $v_data ? $this->is_length_in_group($v_data['length'], $len_cc) : true;
                        $group   = $v_data ? $v_data['len_bucket'] : 'chua_ro';
                    }

                    $hx = (!empty($m['_nk_thoi_gian_bao_roi']) && $m['_nk_thoi_gian_bao_roi'] !== '---' && $pass_bp);
                    $hn = (!empty($m['_nk_thoi_gian_bao'])     && $m['_nk_thoi_gian_bao']     !== '---' && $pass_bp);
                    $hc = (!empty($m['_nk_thoi_gian_cap'])     && $m['_nk_thoi_gian_cap']     !== '---' && $pass_cc);
                    $hr = (!empty($m['_nk_thoi_gian_roi'])     && $m['_nk_thoi_gian_roi']     !== '---' && $pass_cc);

                    if (!empty($filter_type)) {
                        $sel = (array)$filter_type;
                        if (!in_array('xuat_lach', $sel)) $hx = false;
                        if (!in_array('nhap_lach', $sel)) $hn = false;
                        if (!in_array('cap_cang',  $sel)) $hc = false;
                        if (!in_array('roi_cang',  $sel)) $hr = false;
                    }
                    if (!$hx && !$hn && !$hc && !$hr) continue;

                    $cang_id = $m['_nk_cang_ca_id'] ?? '';
                    $targets = array_filter([$cang_id, 'all'], fn($t) => isset($target_data[$t]));

                    foreach ($targets as $t) {
                        if ($hx) {
                            $target_data[$t][$group]['xuat']++;
                            $target_data[$t][$group]['t_xuat'][$clean_sdk] = 1;
                            $target_data[$t]['total']['xuat']++;
                            $target_data[$t]['total']['t_xuat'][$clean_sdk] = 1;
                        }
                        if ($hn) {
                            $target_data[$t][$group]['nhap']++;
                            $target_data[$t][$group]['t_nhap'][$clean_sdk] = 1;
                            $target_data[$t]['total']['nhap']++;
                            $target_data[$t]['total']['t_nhap'][$clean_sdk] = 1;
                        }
                        if ($hc) {
                            $target_data[$t][$group]['cap']++;
                            $target_data[$t][$group]['t_cap'][$clean_sdk] = 1;
                            $target_data[$t]['total']['cap']++;
                            $target_data[$t]['total']['t_cap'][$clean_sdk] = 1;
                        }
                        if ($hr) {
                            $target_data[$t][$group]['roi']++;
                            $target_data[$t][$group]['t_roi'][$clean_sdk] = 1;
                            $target_data[$t]['total']['roi']++;
                            $target_data[$t]['total']['t_roi'][$clean_sdk] = 1;
                        }
                    }
                }
                unset($pivoted);
            }
        };

        if ($df && $dt)              $process_period($df,  $dt,  $data['p1']);
        if ($is_compare)             $process_period($df2, $dt2, $data['p2']);

        $calc_ratio = function($tu, $mau) {
            if ($mau == 0) return ['-', '0'];
            return [round(($tu / $mau) * 100, 1) . '%', round($tu / $mau, 2) . ' lần'];
        };

        $gr_keys = ['total', 'lt12', '12-15', '15-24', 'ge24', 'chua_ro'];
        $xlsx    = null;

        foreach ($export_ports as $p_id => $p_name) {
            $sheet_data = [];

            if ($is_compare) {
                $sheet_data[] = ['<style font-size="14" color="#2271b1"><b>BÁO CÁO TOÀN DIỆN ĐỐI SOÁT - SO SÁNH 2 KỲ</b></style>'];
                $sheet_data[] = ['Phạm vi:', mb_strtoupper($p_name, 'UTF-8')];
                $sheet_data[] = ['Kỳ 1:', date('d/m/Y', strtotime($df))  . " đến " . date('d/m/Y', strtotime($dt))];
                $sheet_data[] = ['Kỳ 2:', date('d/m/Y', strtotime($df2)) . " đến " . date('d/m/Y', strtotime($dt2))];
                $sheet_data[] = [''];
                $hr = ['<b>STT</b>', '<b>CHỈ TIÊU THỐNG KÊ</b>', '<b>KỲ 1: TỔNG</b>'];
                foreach (['< 12m', '12-<15m', '15-<24m', '≥ 24m', 'Chưa rõ'] as $g) $hr[] = "<b>K1: $g</b>";
                $hr[] = '<b>KỲ 2: TỔNG</b>';
                foreach (['< 12m', '12-<15m', '15-<24m', '≥ 24m', 'Chưa rõ'] as $g) $hr[] = "<b>K2: $g</b>";
                $hr[] = '<style color="#d32f2f"><b>SO SÁNH K2/K1 (+/-)</b></style>';
                $sheet_data[] = $hr;
            } else {
                $sheet_data[] = ['<style font-size="14" color="#107c41"><b>BÁO CÁO TỔNG HỢP TOÀN DIỆN ĐỐI SOÁT</b></style>'];
                $sheet_data[] = ['Phạm vi:', mb_strtoupper($p_name, 'UTF-8')];
                $sheet_data[] = ['Thời gian:', date('d/m/Y', strtotime($df)) . " đến " . date('d/m/Y', strtotime($dt))];
                $sheet_data[] = [''];
                $sheet_data[] = ['<b>STT</b>', '<b>CHỈ TIÊU THỐNG KÊ</b>', '<b>TỔNG CỘNG</b>', '<b>Nhóm < 12m</b>', '<b>Nhóm 12-<15m</b>', '<b>Nhóm 15-<24m</b>', '<b>Nhóm ≥ 24m</b>', '<b>Chưa rõ Lmax</b>'];
            }

            $build_row = function($stt, $title, $mk, $is_unique = false)
                use ($data, $p_id, $gr_keys, $is_compare)
            {
                $row = [$stt, $title];
                $k1_total = 0;
                foreach ($gr_keys as $g) {
                    $val  = $is_unique ? count($data['p1'][$p_id][$g]['t_'.$mk] ?? []) : ($data['p1'][$p_id][$g][$mk] ?? 0);
                    $row[] = $g === 'total' ? "<b>$val</b>" : $val;
                    if ($g === 'total') $k1_total = $val;
                }
                if ($is_compare) {
                    $k2_total = 0;
                    foreach ($gr_keys as $g) {
                        $val   = $is_unique ? count($data['p2'][$p_id][$g]['t_'.$mk] ?? []) : ($data['p2'][$p_id][$g][$mk] ?? 0);
                        $row[] = $g === 'total' ? "<b>$val</b>" : $val;
                        if ($g === 'total') $k2_total = $val;
                    }
                    $diff  = $k2_total - $k1_total;
                    $row[] = '<b>' . ($diff > 0 ? "📈 +$diff" : ($diff < 0 ? "📉 $diff" : "0")) . '</b>';
                }
                return $row;
            };

            $build_ratio_row = function($stt, $title, $tu_key, $mau_key, $is_unique = false)
                use ($data, $p_id, $gr_keys, $is_compare, $calc_ratio)
            {
                $row = [$stt, $title];
                $k1_tu = $is_unique ? count($data['p1'][$p_id]['total']['t_'.$tu_key] ?? []) : ($data['p1'][$p_id]['total'][$tu_key] ?? 0);
                $k1_mau = $is_unique ? count($data['p1'][$p_id]['total']['t_'.$mau_key] ?? []) : ($data['p1'][$p_id]['total'][$mau_key] ?? 0);
                foreach ($gr_keys as $g) {
                    $tu  = $is_unique ? count($data['p1'][$p_id][$g]['t_'.$tu_key]  ?? []) : ($data['p1'][$p_id][$g][$tu_key]  ?? 0);
                    $mau = $is_unique ? count($data['p1'][$p_id][$g]['t_'.$mau_key] ?? []) : ($data['p1'][$p_id][$g][$mau_key] ?? 0);
                    $r   = $calc_ratio($tu, $mau);
                    $row[] = $g === 'total' ? "<b>{$r[0]}</b> ({$r[1]})" : $r[0];
                }
                if ($is_compare) {
                    $k2_tu  = $is_unique ? count($data['p2'][$p_id]['total']['t_'.$tu_key]  ?? []) : ($data['p2'][$p_id]['total'][$tu_key]  ?? 0);
                    $k2_mau = $is_unique ? count($data['p2'][$p_id]['total']['t_'.$mau_key] ?? []) : ($data['p2'][$p_id]['total'][$mau_key] ?? 0);
                    foreach ($gr_keys as $g) {
                        $tu  = $is_unique ? count($data['p2'][$p_id][$g]['t_'.$tu_key]  ?? []) : ($data['p2'][$p_id][$g][$tu_key]  ?? 0);
                        $mau = $is_unique ? count($data['p2'][$p_id][$g]['t_'.$mau_key] ?? []) : ($data['p2'][$p_id][$g][$mau_key] ?? 0);
                        $r   = $calc_ratio($tu, $mau);
                        $row[] = $g === 'total' ? "<b>{$r[0]}</b> ({$r[1]})" : $r[0];
                    }
                    $v1    = $k1_mau == 0 ? 0 : ($k1_tu / $k1_mau * 100);
                    $v2    = $k2_mau == 0 ? 0 : ($k2_tu / $k2_mau * 100);
                    $diff  = round($v2 - $v1, 1);
                    $row[] = '<b>' . ($diff > 0 ? "📈 +{$diff}%" : ($diff < 0 ? "📉 {$diff}%" : "0%")) . '</b>';
                }
                return $row;
            };

            $sheet_data[] = ['<b>A</b>', '<style color="#2271b1"><b>TỔNG HỢP DỮ LIỆU ĐỐI SOÁT</b></style>'];
            $sheet_data[] = $build_row(1,  'Tổng Xuất lạch (Theo lượt)',  'xuat', false);
            $sheet_data[] = $build_row(2,  'Tổng Xuất lạch (Theo số tàu)', 'xuat', true);
            $sheet_data[] = $build_row(3,  'Tổng Nhập lạch (Theo lượt)',  'nhap', false);
            $sheet_data[] = $build_row(4,  'Tổng Nhập lạch (Theo số tàu)', 'nhap', true);
            $sheet_data[] = $build_row(5,  'Tổng Cập cảng (Theo lượt)',   'cap',  false);
            $sheet_data[] = $build_row(6,  'Tổng Cập cảng (Theo số tàu)',  'cap',  true);
            $sheet_data[] = $build_row(7,  'Tổng Rời cảng (Theo lượt)',   'roi',  false);
            $sheet_data[] = $build_row(8,  'Tổng Rời cảng (Theo số tàu)',  'roi',  true);
            $sheet_data[] = [''];
            $sheet_data[] = ['<b>B</b>', '<style color="#107c41"><b>TỶ LỆ ĐỐI SOÁT CHÉO (% và Lần)</b></style>'];
            $sheet_data[] = $build_ratio_row(9,  'Tỷ lệ Nhập lạch / Cập cảng (Lượt)',  'nhap', 'cap',  false);
            $sheet_data[] = $build_ratio_row(10, 'Tỷ lệ Nhập lạch / Cập cảng (Số tàu)', 'nhap', 'cap',  true);
            $sheet_data[] = $build_ratio_row(11, 'Tỷ lệ Cập cảng / Nhập lạch (Lượt)',  'cap',  'nhap', false);
            $sheet_data[] = $build_ratio_row(12, 'Tỷ lệ Cập cảng / Nhập lạch (Số tàu)', 'cap',  'nhap', true);
            $sheet_data[] = $build_ratio_row(13, 'Tỷ lệ Xuất lạch / Rời cảng (Lượt)',  'xuat', 'roi',  false);
            $sheet_data[] = $build_ratio_row(14, 'Tỷ lệ Xuất lạch / Rời cảng (Số tàu)', 'xuat', 'roi',  true);
            $sheet_data[] = $build_ratio_row(15, 'Tỷ lệ Rời cảng / Xuất lạch (Lượt)',  'roi',  'xuat', false);
            $sheet_data[] = $build_ratio_row(16, 'Tỷ lệ Rời cảng / Xuất lạch (Số tàu)', 'roi',  'xuat', true);

            $sn = mb_substr(str_replace(['TỔNG HỢP ', 'CẢNG '], '', mb_strtoupper($p_name, 'UTF-8')), 0, 30);
            if ($xlsx === null) $xlsx = SimpleXLSXGen::fromArray($sheet_data, $sn);
            else                $xlsx->addSheet($sheet_data, $sn);
        }

        $mode   = $is_compare ? 'SO_SANH_2_KY_' : 'DON_KY_';
        $fn     = "BAO_CAO_TOAN_DIEN_{$mode}" . current_time('H_i_d_m_Y') . ".xlsx";
        if (ob_get_length()) ob_end_clean();
        $xlsx->setDefaultFont('Arial')->downloadAs($fn);
        exit;
    }

    // =========================================================================
    // XÓA DỮ LIỆU
    // =========================================================================

    public function ajax_clear_all_data() {
        check_ajax_referer('qlslts_doi_soat_nonce', 'security');
        $ctx = $this->get_current_user_context();
        if (!$ctx['can_manage']) wp_send_json_error('Chỉ Admin mới có quyền xóa.');
        global $wpdb;
        $ids = $wpdb->get_col("SELECT ID FROM {$wpdb->posts} WHERE post_type = 'qlslts_cap_roi'");
        if (!empty($ids)) {
            $ids_str = implode(',', array_map('intval', $ids));
            $wpdb->query("DELETE FROM {$wpdb->postmeta} WHERE post_id IN ($ids_str)");
            $wpdb->query("DELETE FROM {$wpdb->posts} WHERE ID IN ($ids_str)");
        }
        wp_send_json_success('Đã làm sạch toàn bộ dữ liệu.');
    }

    public function ajax_delete_range_data() {
        check_ajax_referer('qlslts_doi_soat_nonce', 'security');
        $ctx = $this->get_current_user_context();
        $raw_del_df = sanitize_text_field($_POST['del_df'] ?? '');
        $raw_del_dt = sanitize_text_field($_POST['del_dt'] ?? '');
        if (empty($raw_del_df) || empty($raw_del_dt)) wp_send_json_error('Vui lòng chọn thời gian.');

        $fmt = function($d) {
            if (strpos($d, '/') !== false) {
                $p = explode('/', $d);
                if (count($p) == 3) return "{$p[2]}-{$p[1]}-{$p[0]}";
            }
            return $d;
        };
        $del_df = $fmt($raw_del_df);
        $del_dt = $fmt($raw_del_dt);

        $target_cang  = sanitize_text_field($_POST['target_cang'] ?? '');
        $final_cang   = current_user_can('manage_options') ? $target_cang : $ctx['cang_id'];
        if (empty($final_cang) && !current_user_can('manage_options')) wp_send_json_error('Không có quyền.');

        global $wpdb;
        $sql    = "SELECT p.ID FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON p.ID = m.post_id WHERE p.post_type = 'qlslts_cap_roi' AND DATE(p.post_date) BETWEEN %s AND %s";
        $params = [$del_df, $del_dt];
        if (!empty($final_cang)) { $sql .= " AND m.meta_key = '_nk_cang_ca_id' AND m.meta_value = %s"; $params[] = $final_cang; }

        $post_ids   = $wpdb->get_col($wpdb->prepare($sql, ...$params));
        $target_unit = sanitize_text_field($_POST['target_unit'] ?? 'all');
        if (empty($post_ids)) wp_send_json_error('Không tìm thấy dữ liệu.');

        if ($target_unit === 'bp_nhap')      { foreach ($post_ids as $pid) { delete_post_meta($pid, '_nk_thoi_gian_bao'); } }
        elseif ($target_unit === 'bp_xuat')  { foreach ($post_ids as $pid) { delete_post_meta($pid, '_nk_thoi_gian_bao_roi'); } }
        elseif ($target_unit === 'cc_cap')   { foreach ($post_ids as $pid) { delete_post_meta($pid, '_nk_thoi_gian_cap'); delete_post_meta($pid, '_nk_san_luong_thuc_te'); delete_post_meta($pid, '_nk_so_bien_ban'); } }
        elseif ($target_unit === 'cc_roi')   { foreach ($post_ids as $pid) { delete_post_meta($pid, '_nk_thoi_gian_roi'); delete_post_meta($pid, '_nk_nghe_khai_thac'); } }
        elseif ($target_unit === 'bp')       { foreach ($post_ids as $pid) { delete_post_meta($pid, '_nk_thoi_gian_bao_roi'); delete_post_meta($pid, '_nk_thoi_gian_bao'); } }
        elseif ($target_unit === 'cc')       { foreach ($post_ids as $pid) { delete_post_meta($pid, '_nk_thoi_gian_cap'); delete_post_meta($pid, '_nk_thoi_gian_roi'); delete_post_meta($pid, '_nk_san_luong_thuc_te'); delete_post_meta($pid, '_nk_so_bien_ban'); delete_post_meta($pid, '_nk_nghe_khai_thac'); } }
        else {
            $ids_str = implode(',', array_map('intval', $post_ids));
            $wpdb->query("DELETE FROM {$wpdb->postmeta} WHERE post_id IN ($ids_str)");
            $wpdb->query("DELETE FROM {$wpdb->posts} WHERE ID IN ($ids_str)");
        }

        $this->log_action('DELETE_DATA', "Xóa $target_unit | Kỳ $del_df - $del_dt");
        wp_send_json_success('Đã xóa thành công.');
    }

    // =========================================================================
    // MENU & RENDER
    // =========================================================================

    public function register_submenu() {
        add_submenu_page('qlslts-main', 'Đối soát CC - BP', '📊 Đối soát CC - BP', 'read', 'qlslts-doi-soat-ccbp', [$this, 'render_page']);
    }

    public function render_page() {
        $template = plugin_dir_path(dirname(__FILE__)) . 'templates/admin-doi-soat-ccbp.php';
        if (file_exists($template)) include $template;
        else echo '<div class="notice notice-error"><p>Lỗi template.</p></div>';
    }

    // =========================================================================
    // AUDIT LOG
    // =========================================================================

    private function create_audit_log_table() {
        global $wpdb;
        $t  = $wpdb->prefix . 'qlslts_audit_logs';
        $cc = $wpdb->get_charset_collate();
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta("CREATE TABLE IF NOT EXISTS $t (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            action_type varchar(50) NOT NULL,
            description text NOT NULL,
            ip_address varchar(45) NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $cc;");
    }

    private function log_action($action_type, $description) {
        global $wpdb;
        $wpdb->insert(
            $wpdb->prefix . 'qlslts_audit_logs',
            ['user_id' => get_current_user_id(), 'action_type' => $action_type, 'description' => $description, 'ip_address' => $_SERVER['REMOTE_ADDR'], 'created_at' => current_time('mysql')],
            ['%d', '%s', '%s', '%s', '%s']
        );
    }
    
    public function ajax_count_excel_turns() {
    check_ajax_referer('qlslts_doi_soat_nonce', 'security');

    $xlsx_class = class_exists('\Shuchkin\SimpleXLSX') ? '\Shuchkin\SimpleXLSX'
                : (class_exists('SimpleXLSX') ? 'SimpleXLSX' : '');
    if (!$xlsx_class) wp_send_json_error('Thiếu thư viện đọc Excel.');

    $date_pattern = '/(\d{1,2}\/\d{1,2}\/\d{4}\s\d{1,2}:\d{1,2})|(\d{1,2}:\d{1,2}\s\d{1,2}\/\d{1,2}\/\d{4})/';

    // Đếm xuất lạch: SDK ở cột 6 (idx 5), thời gian ở cột 8 (idx 7)
    $count_xuat = 0;
    if (!empty($_FILES['bp_file_xuat']['tmp_name'])) {
        if ($xlsx = $xlsx_class::parse($_FILES['bp_file_xuat']['tmp_name'])) {
            foreach ($xlsx->rows() as $data) {
                $sdk      = isset($data[5]) ? strtoupper(trim($data[5])) : '';
                $datetime = isset($data[7]) ? trim($data[7]) : '';
                if (strlen($sdk) >= 5 && preg_match($date_pattern, $datetime)) {
                    $count_xuat++;
                }
            }
        }
    }

    // Đếm nhập lạch: SDK ở cột 6 (idx 5), thời gian ở cột 12 (idx 11)
    $count_nhap = 0;
    if (!empty($_FILES['bp_file_nhap']['tmp_name'])) {
        if ($xlsx = $xlsx_class::parse($_FILES['bp_file_nhap']['tmp_name'])) {
            foreach ($xlsx->rows() as $data) {
                $sdk      = isset($data[5]) ? strtoupper(trim($data[5])) : '';
                $datetime = isset($data[11]) ? trim($data[11]) : '';
                // Chỉ đếm dòng có SDK VÀ cột 12 có dữ liệu ngày/giờ hợp lệ
                if (strlen($sdk) >= 5 && preg_match($date_pattern, $datetime)) {
                    $count_nhap++;
                }
            }
        }
    }

    wp_send_json_success([
        'xuat_lach' => $count_xuat,
        'nhap_lach' => $count_nhap,
    ]);
}
}

