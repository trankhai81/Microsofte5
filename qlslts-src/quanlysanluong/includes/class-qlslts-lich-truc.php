<?php
/**
 * File: includes/class-qlslts-lich-truc.php
 *
 * Module: Lịch trực tháng – Cảng cá & Tổ IUU
 *
 * Cấu trúc Excel mẫu (lich-truc-cang.xlsx / lich-truc-to-iuu.xlsx):
 *   Hàng = User, Cột = Ngày 1-31 trong tháng, Ô = Boolean (có trực / không trực)
 *   Tối đa 15 ngày trực / người / tháng.
 *
 * Nguyên tắc xung đột:
 *   Một user KHÔNG được có lịch trực cảng và lịch trực tổ IUU vào CÙNG NGÀY.
 *   Trong cùng tháng, user có thể ở cả hai lịch (ngày khác nhau).
 *
 * Tích hợp kiểm soát truy cập:
 *   get_user_duty_today() → 'cang_ca' | 'to_iuu' | ''
 *   Kết quả này được dùng trong qlslts_user_can_access_form() để quyết định
 *   user có quyền sử dụng form nào trong ngày hôm nay.
 *
 * Bảng CSDL: wp_qlslts_lich_truc
 *   id, cang_id, loai_lich, ngay (date), user_id, ghi_chu, created_by, created_at
 */

if ( ! defined('ABSPATH') ) exit;

class QLSLTS_Lich_Truc {

    const DB_VER_OPTION  = 'qlslts_lich_truc_db_ver';
    const TABLE_SUFFIX   = 'qlslts_lich_truc';
    const MAX_DAYS_MONTH = 15;

    private static $instance = null;

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('admin_init', array($this, 'maybe_setup_table'));
        add_action('admin_init', array($this, 'handle_save_schedule'));
        add_action('admin_init', array($this, 'handle_auto_schedule'));
    }

    // =========================================================================
    // CSDL
    // =========================================================================

    private static function table() {
        global $wpdb;
        return $wpdb->prefix . self::TABLE_SUFFIX;
    }

    public function maybe_setup_table() {
        $saved = get_option( self::DB_VER_OPTION, '0' );
        $curr  = defined('QLSLTS_VERSION') ? QLSLTS_VERSION : '1.0';
        if ( $saved !== $curr ) {
            self::setup_table();
            update_option( self::DB_VER_OPTION, $curr );
        }
    }

    public static function setup_table() {
        global $wpdb;
        $charset = $wpdb->get_charset_collate();
        $table   = self::table();

        $sql = "CREATE TABLE $table (
            id         bigint(20)  NOT NULL AUTO_INCREMENT,
            cang_id    bigint(20)  NOT NULL COMMENT 'term_id cang_ca',
            loai_lich  varchar(20) NOT NULL COMMENT 'cang_ca | to_iuu',
            ngay       date        NOT NULL COMMENT 'Ngay truc cu the YYYY-MM-DD',
            user_id    bigint(20)  NOT NULL,
            ghi_chu    text        NOT NULL,
            created_by bigint(20)  NOT NULL DEFAULT 0,
            created_at datetime    NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY uq_user_day  (cang_id, loai_lich, ngay, user_id),
            KEY idx_user_ngay       (user_id, ngay),
            KEY idx_cang_ngay_loai  (cang_id, ngay, loai_lich)
        ) $charset;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );
    }

    // =========================================================================
    // PHÂN QUYỀN
    // =========================================================================

    // =========================================================================
    // PHÂN QUYỀN THEO CẢNG
    // =========================================================================

    /**
     * Kiểm tra user có quyền xem/xếp/lưu lịch của TẤT CẢ các cảng không.
     * Áp dụng cho: admin WordPress (manage_options) và lãnh đạo (giam_doc, pho_giam_doc).
     *
     * @param int $uid  User ID (0 = current user)
     * @return bool
     */
    public static function is_all_ports_access( $uid = 0 ) {
        if ( ! $uid ) $uid = get_current_user_id();
        if ( user_can($uid, 'manage_options') ) return true;
        $role = get_user_meta($uid, 'qlslts_role', true);
        return in_array($role, array('giam_doc', 'pho_giam_doc'), true);
    }

    /**
     * Lấy danh sách term_id các cảng mà user được phép xem lịch trực.
     * Trả về mảng rỗng khi user có quyền xem TẤT CẢ cảng.
     *
     * @param int $uid  User ID (0 = current user)
     * @return int[]  Mảng term_id, hoặc [] = tất cả cảng
     */
    public static function get_user_allowed_cang_ids( $uid = 0 ) {
        if ( ! $uid ) $uid = get_current_user_id();

        // Admin / lãnh đạo → không giới hạn cảng
        if ( self::is_all_ports_access($uid) ) return array();

        $ids = array();

        $cang = (int) get_user_meta($uid, 'cang_ca_id', true);
        if ( $cang > 0 ) $ids[] = $cang;

        $iuu_cang = (int) get_user_meta($uid, 'to_iuu_cang_id', true);
        if ( $iuu_cang > 0 && ! in_array($iuu_cang, $ids, true) ) $ids[] = $iuu_cang;

        return $ids;
    }

    /**
     * Kiểm tra quyền quản lý một loại lịch trực cho một cảng.
     *
     * Ưu tiên theo thứ tự:
     *  1. Admin / lãnh đạo (giam_doc, pho_giam_doc) → tất cả cảng, mọi loại lịch.
     *  2. User_meta chỉ định (qlslts_phu_trach_cang_id / qlslts_to_truong_cang_id)
     *     → không phụ thuộc vào class QLSLTS_Human_Resources.
     *  3. Term_meta fallback (dữ liệu cũ chưa backfill user_meta).
     *  4. Vai trò hệ thống (qlslts_role): quan_ly_cang / to_truong_iuu.
     *
     * @param string $loai_lich  'cang_ca' | 'to_iuu'
     * @param int    $cang_id    term_id cảng (0 = không giới hạn theo cảng)
     * @return bool
     */
    public static function can_manage_loai( $loai_lich, $cang_id = 0 ) {
        // Lớp 1: admin hoặc lãnh đạo → quyền tuyệt đối, mọi cảng, mọi loại lịch
        if ( self::is_all_ports_access() ) return true;

        $uid = get_current_user_id();
        if ( ! $uid ) return false;

        $cang_id = (int) $cang_id;

        // ── Lớp 2: kiểm tra user_meta chỉ định (nhanh, không cần class HR) ──────
        if ( $loai_lich === 'cang_ca' ) {
            $phu_trach_cang = (int) get_user_meta($uid, 'qlslts_phu_trach_cang_id', true);
            if ( $phu_trach_cang > 0 && ( $cang_id === 0 || $phu_trach_cang === $cang_id ) ) {
                return true;
            }
        }

        if ( $loai_lich === 'to_iuu' ) {
            $to_truong_cang = (int) get_user_meta($uid, 'qlslts_to_truong_cang_id', true);
            if ( $to_truong_cang > 0 && ( $cang_id === 0 || $to_truong_cang === $cang_id ) ) {
                return true;
            }
        }

        // ── Lớp 3: term_meta fallback (dữ liệu cũ chưa có user_meta) ────────────
        if ( $cang_id > 0 ) {
            if ( $loai_lich === 'cang_ca' ) {
                $pt_id = (int) get_term_meta($cang_id, 'qlslts_phu_trach_id', true);
                if ( $pt_id && $pt_id === $uid ) return true;
            }
            if ( $loai_lich === 'to_iuu' ) {
                $tt_id = (int) get_term_meta($cang_id, 'qlslts_to_truong_iuu_id', true);
                if ( $tt_id && $tt_id === $uid ) return true;
            }
        }

        // ── Lớp 4: fallback theo vai trò hệ thống ─────────────────────────────
        $role     = get_user_meta($uid, 'qlslts_role',         true);
        $cang_bql = (int) get_user_meta($uid, 'cang_ca_id',   true);
        $cang_iuu = (int) get_user_meta($uid, 'to_iuu_cang_id', true);

        if ( $loai_lich === 'cang_ca' ) {
            if ( $role !== 'quan_ly_cang' ) return false;
            return ( $cang_id === 0 || $cang_bql === $cang_id );
        }

        if ( $loai_lich === 'to_iuu' ) {
            if ( ! in_array($role, array('quan_ly_cang', 'to_truong_iuu'), true) ) return false;
            return ( $cang_id === 0 || $cang_bql === $cang_id || $cang_iuu === $cang_id );
        }

        return false;
    }

    // =========================================================================
    // QUERY DỮ LIỆU
    // =========================================================================

    /**
     * Lấy lịch trực theo tháng, trả về dạng [user_id => [day => true, ...], ...].
     */
    public static function get_monthly_schedule( $cang_id, $loai_lich, $thang, $nam ) {
        global $wpdb;
        $from = sprintf('%04d-%02d-01', $nam, $thang);
        $to   = sprintf('%04d-%02d-%02d', $nam, $thang, cal_days_in_month(CAL_GREGORIAN, $thang, $nam));

        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT user_id, DAY(ngay) AS ngay_so FROM " . self::table() .
                " WHERE cang_id=%d AND loai_lich=%s AND ngay BETWEEN %s AND %s ORDER BY user_id, ngay ASC",
                $cang_id, $loai_lich, $from, $to
            )
        );

        $data = array();
        foreach ( $rows as $r ) {
            $data[ (int)$r->user_id ][ (int)$r->ngay_so ] = true;
        }
        return $data;
    }

    /**
     * Lấy danh sách ngày xung đột của user giữa hai loại lịch trong tháng.
     * Trả về array ngày bị xung đột.
     */
    public static function get_conflict_days( $cang_id, $user_id, $thang, $nam, $loai_lich, $days_to_check ) {
        if ( empty($days_to_check) ) return array();
        global $wpdb;
        $other  = ( $loai_lich === 'cang_ca' ) ? 'to_iuu' : 'cang_ca';
        $in_sql = implode(',', array_map('intval', $days_to_check));
        $from   = sprintf('%04d-%02d-01', $nam, $thang);
        $to     = sprintf('%04d-%02d-%02d', $nam, $thang, cal_days_in_month(CAL_GREGORIAN, $thang, $nam));

        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT DAY(ngay) AS ngay_so FROM " . self::table() .
                " WHERE cang_id=%d AND user_id=%d AND loai_lich=%s AND ngay BETWEEN %s AND %s AND DAY(ngay) IN ($in_sql)",
                $cang_id, $user_id, $other, $from, $to
            )
        );
        return array_column( $rows, 'ngay_so' );
    }

    /**
     * Lưu toàn bộ lịch trực cho một cảng + loại lịch + tháng.
     * $user_days = [ user_id => [day1, day2, ...], ... ]
     * Trả về true khi thành công, WP_Error khi có lỗi.
     */
    public function save_monthly_schedule( $cang_id, $loai_lich, $thang, $nam, $user_days ) {
        global $wpdb;

        $max_in_month = cal_days_in_month(CAL_GREGORIAN, $thang, $nam);
        $errors       = array();

        foreach ( $user_days as $uid => $days ) {
            $uid  = (int) $uid;
            $days = array_unique( array_filter( array_map('intval', (array) $days) ) );
            $days = array_values( array_filter($days, fn($d) => $d >= 1 && $d <= $max_in_month) );

            // Ràng buộc: tối đa MAX_DAYS_MONTH
            if ( count($days) > self::MAX_DAYS_MONTH ) {
                $u = get_userdata($uid);
                $errors[] = sprintf(
                    '<strong>%s</strong> đã chọn %d ngày, vượt quá giới hạn %d ngày/tháng.',
                    $u ? esc_html($u->display_name) : '#' . $uid,
                    count($days),
                    self::MAX_DAYS_MONTH
                );
                continue;
            }

            // Ràng buộc: kiểm tra xung đột per-day
            $conflicts = self::get_conflict_days($cang_id, $uid, $thang, $nam, $loai_lich, $days);
            if ( ! empty($conflicts) ) {
                $u = get_userdata($uid);
                $other_label = ( $loai_lich === 'cang_ca' ) ? 'Lịch Tổ IUU' : 'Lịch Cảng cá';
                $errors[] = sprintf(
                    '<strong>%s</strong> bị xung đột tại ngày <strong>%s</strong> (đã có trong <em>%s</em>). Vui lòng bỏ chọn các ngày này.',
                    $u ? esc_html($u->display_name) : '#' . $uid,
                    implode(', ', $conflicts),
                    $other_label
                );
            }
        }

        if ( ! empty($errors) ) {
            return new WP_Error('validation', implode('<br>', $errors));
        }

        // Xóa toàn bộ lịch cũ của tháng này
        $from = sprintf('%04d-%02d-01', $nam, $thang);
        $to   = sprintf('%04d-%02d-%02d', $nam, $thang, $max_in_month);
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM " . self::table() . " WHERE cang_id=%d AND loai_lich=%s AND ngay BETWEEN %s AND %s",
                $cang_id, $loai_lich, $from, $to
            )
        );

        // Chèn dữ liệu mới
        $created_by = get_current_user_id();
        $now        = current_time('mysql');

        foreach ( $user_days as $uid => $days ) {
            $uid  = (int) $uid;
            $days = array_unique( array_filter( array_map('intval', (array) $days) ) );
            $days = array_values( array_filter($days, fn($d) => $d >= 1 && $d <= $max_in_month) );

            foreach ( $days as $day ) {
                $ngay = sprintf('%04d-%02d-%02d', $nam, $thang, $day);
                $wpdb->insert( self::table(), array(
                    'cang_id'    => $cang_id,
                    'loai_lich'  => $loai_lich,
                    'ngay'       => $ngay,
                    'user_id'    => $uid,
                    'ghi_chu'    => '',
                    'created_by' => $created_by,
                    'created_at' => $now,
                ) );
            }
        }

        return true;
    }

    // =========================================================================
    // KIỂM TRA LỊCH TRỰC HÔM NAY (dùng cho kiểm soát truy cập form)
    // =========================================================================

    /**
     * Trả về loại lịch user đang trực hôm nay: 'cang_ca', 'to_iuu', hoặc '' (không trực).
     * Nếu user trực cả hai (dữ liệu sai), ưu tiên 'cang_ca'.
     *
     * @param int $user_id   WP User ID
     * @param int $cang_id   term_id cảng (0 = tự động lấy từ user meta)
     */
    public static function get_user_duty_today( $user_id, $cang_id = 0 ) {
        if ( ! $user_id ) return '';

        if ( ! $cang_id ) {
            $cang_id = (int) get_user_meta($user_id, 'cang_ca_id', true);
            if ( ! $cang_id ) {
                $cang_id = (int) get_user_meta($user_id, 'to_iuu_cang_id', true);
            }
        }
        if ( ! $cang_id ) return '';

        global $wpdb;
        $today = current_time('Y-m-d');

        $rows = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT loai_lich FROM " . self::table() .
                " WHERE cang_id=%d AND user_id=%d AND ngay=%s",
                $cang_id, $user_id, $today
            )
        );

        if ( in_array('cang_ca', $rows, true) ) return 'cang_ca';
        if ( in_array('to_iuu',  $rows, true) ) return 'to_iuu';
        return '';
    }

    /**
     * Lấy danh sách ngày đã có trong lịch kia của user trong tháng này
     * (để hiển thị conflict tooltip trong grid).
     * Trả về [ day_number => loai_lich, ... ]
     */
    public static function get_user_conflict_map( $cang_id, $user_id, $thang, $nam ) {
        global $wpdb;
        $from = sprintf('%04d-%02d-01', $nam, $thang);
        $to   = sprintf('%04d-%02d-%02d', $nam, $thang, cal_days_in_month(CAL_GREGORIAN, $thang, $nam));

        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT DAY(ngay) AS d, loai_lich FROM " . self::table() .
                " WHERE cang_id=%d AND user_id=%d AND ngay BETWEEN %s AND %s",
                $cang_id, $user_id, $from, $to
            )
        );

        $map = array();
        foreach ( $rows as $r ) {
            $map[ (int)$r->d ] = $r->loai_lich;
        }
        return $map;
    }

    // =========================================================================
    // DANH SÁCH USER HỢP LỆ
    // =========================================================================

    /**
     * Lấy toàn bộ user đủ điều kiện cho một loại lịch và một cảng.
     *
     * Lịch cảng (cang_ca):
     *   Tất cả user có cang_ca_id = $cang_id
     *   VÀ (qlslts_is_bql_staff=1 HOẶC unit_type=cang_ca HOẶC role cảng)
     *   → bao gồm cả user gán qua WP Profile và qua form HR.
     *
     * Lịch IUU (to_iuu):
     *   Tất cả user có to_iuu_cang_id = $cang_id
     *   VÀ qlslts_is_iuu_staff=1 (bao gồm mọi đơn vị: cảng, biên phòng, chi cục...)
     *   CỘNG THÊM user cảng cùng cảng có is_iuu_staff=1 (nếu được phân công IUU).
     */
    public static function get_eligible_users( $cang_id, $loai_lich ) {
        $cang_id = (int) $cang_id;

        if ( $loai_lich === 'cang_ca' ) {
            $users = get_users(array(
                'number'  => -1,
                'orderby' => 'display_name',
                'order'   => 'ASC',
                'meta_query' => array(
                    'relation' => 'AND',
                    // Điều kiện 1: phải thuộc cảng này
                    array('key' => 'cang_ca_id', 'value' => $cang_id, 'compare' => '='),
                    // Điều kiện 2: là nhân sự cảng (OR để bắt cả user gán qua Profile)
                    array(
                        'relation' => 'OR',
                        array('key' => 'qlslts_is_bql_staff', 'value' => '1', 'compare' => '='),
                        array('key' => 'qlslts_unit_type',    'value' => 'cang_ca', 'compare' => '='),
                        array('key' => 'qlslts_role', 'value' => array('quan_ly_cang', 'nhan_vien_cang'), 'compare' => 'IN'),
                    ),
                ),
            ));

        } else {
            // Lấy theo to_iuu_cang_id (người ngoài được phân công IUU cho cảng này)
            $users_iuu_ext = get_users(array(
                'number'  => -1,
                'orderby' => 'display_name',
                'order'   => 'ASC',
                'meta_query' => array(
                    array('key' => 'to_iuu_cang_id',   'value' => $cang_id, 'compare' => '='),
                    array('key' => 'qlslts_is_iuu_staff', 'value' => '1',   'compare' => '='),
                ),
            ));

            // Lấy thêm nhân viên cảng thuộc cảng này có tham gia IUU
            $users_iuu_bql = get_users(array(
                'number'  => -1,
                'orderby' => 'display_name',
                'order'   => 'ASC',
                'meta_query' => array(
                    array('key' => 'cang_ca_id',         'value' => $cang_id, 'compare' => '='),
                    array('key' => 'qlslts_is_iuu_staff', 'value' => '1',     'compare' => '='),
                ),
            ));

            // Gộp, loại trùng theo ID
            $seen  = array();
            $users = array();
            foreach ( array_merge($users_iuu_ext, $users_iuu_bql) as $u ) {
                if ( ! isset($seen[$u->ID]) ) {
                    $seen[$u->ID] = true;
                    $users[]      = $u;
                }
            }
            usort($users, fn($a, $b) => strcmp($a->display_name, $b->display_name));
        }

        $result = array();
        foreach ( $users as $u ) {
            $result[] = array(
                'id'        => $u->ID,
                'name'      => $u->display_name,
                'role'      => get_user_meta($u->ID, 'qlslts_role',      true),
                'unit_type' => get_user_meta($u->ID, 'qlslts_unit_type', true),
                'don_vi'    => get_user_meta($u->ID, 'don_vi_thuoc_iuu', true),
            );
        }
        return $result;
    }

    // =========================================================================
    // THUẬT TOÁN XẾP LỊCH TỰ ĐỘNG
    // =========================================================================

    /**
     * Xếp lịch trực tự động cho một cảng + loại lịch + tháng.
     *
     * Thuật toán "Round-robin đều + xoay vòng tháng":
     *  1. Lấy danh sách user đủ điều kiện, sắp xếp theo display_name (nhất quán).
     *  2. Tính offset xoay vòng dựa trên (năm × 12 + tháng - 1) mod tổng_user
     *     → mỗi tháng một người khác được ưu tiên "đứng đầu hàng", đảm bảo
     *       công bằng dài hạn giữa các tháng liên tiếp.
     *  3. Tính target ngày/người:
     *       total_slots = so_ngay × nguoi_moi_ngay
     *       base_days   = min(max_ngay, floor(total_slots / total_users))
     *       extra_count = total_slots mod total_users  (users đầu hàng +1 ngày)
     *  4. Với mỗi user (theo thứ tự xoay), chọn ngày đều nhau (select_evenly)
     *     trong tập ngày khả dụng: không xung đột lịch kia, chưa đủ slot ngày đó.
     *
     * @param int    $cang_id       term_id cảng cá
     * @param string $loai_lich     'cang_ca' | 'to_iuu'
     * @param int    $thang         1-12
     * @param int    $nam           Năm
     * @param array  $options {
     *     nguoi_moi_ngay (int) Số người cần mỗi ngày, mặc định 1.
     *     max_ngay       (int) Tối đa ngày/người/tháng, mặc định MAX_DAYS_MONTH.
     * }
     * @return array|WP_Error  [user_id => [day1, day2, ...]] hoặc WP_Error
     */
    public static function auto_schedule( $cang_id, $loai_lich, $thang, $nam, $options = array() ) {
        $nguoi_moi_ngay = max( 1, min( 10, (int) ( $options['nguoi_moi_ngay'] ?? 1 ) ) );
        $max_ngay       = max( 1, min( self::MAX_DAYS_MONTH, (int) ( $options['max_ngay'] ?? self::MAX_DAYS_MONTH ) ) );

        // 1. Danh sách user đủ điều kiện
        $users = self::get_eligible_users( $cang_id, $loai_lich );
        if ( empty( $users ) ) {
            return new WP_Error( 'no_users', 'Không có thành viên nào đủ điều kiện tại cảng này.' );
        }

        $total_users   = count( $users );
        $days_in_month = cal_days_in_month( CAL_GREGORIAN, $thang, $nam );

        // 2. Lấy ngày xung đột của mỗi user (đã xếp lịch kia trong tháng)
        $other_loai          = ( $loai_lich === 'cang_ca' ) ? 'to_iuu' : 'cang_ca';
        $conflict_by_user    = array();
        foreach ( $users as $u ) {
            $uid    = $u['id'];
            $cmap   = self::get_user_conflict_map( $cang_id, $uid, $thang, $nam );
            $blocked = array();
            foreach ( $cmap as $day => $which_loai ) {
                if ( $which_loai === $other_loai ) {
                    $blocked[] = (int) $day;
                }
            }
            $conflict_by_user[ $uid ] = $blocked;
        }

        // 3. Tính phân phối ngày
        $total_slots = $days_in_month * $nguoi_moi_ngay;
        $base_days   = min( $max_ngay, intdiv( $total_slots, $total_users ) );
        $extra_count = $total_slots - ( $base_days * $total_users ); // số user được +1 ngày

        // 4. Xoay vòng: offset thay đổi mỗi tháng để đảm bảo công bằng lâu dài
        $rotation_offset = ( $nam * 12 + $thang - 1 ) % $total_users;
        $rotated = array_merge(
            array_slice( $users, $rotation_offset ),
            array_slice( $users, 0, $rotation_offset )
        );

        // 5. Phân phối ngày, theo dõi số lượng người đã gán cho từng ngày
        $day_fill  = array_fill( 1, $days_in_month, 0 ); // [d => count]
        $user_days = array();

        foreach ( $rotated as $i => $u ) {
            $uid    = $u['id'];
            $target = $base_days + ( $i < $extra_count ? 1 : 0 );
            $target = min( $target, $max_ngay );

            if ( $target <= 0 ) {
                $user_days[ $uid ] = array();
                continue;
            }

            // Ngày khả dụng: không bị xung đột, chưa đủ người được gán
            $available = array();
            for ( $d = 1; $d <= $days_in_month; $d++ ) {
                if ( ! in_array( $d, $conflict_by_user[ $uid ], true )
                     && $day_fill[ $d ] < $nguoi_moi_ngay ) {
                    $available[] = $d;
                }
            }

            // Chọn ngày phân bố đều trong danh sách khả dụng
            $selected         = self::select_evenly( $available, $target );
            $user_days[ $uid ] = $selected;

            foreach ( $selected as $d ) {
                $day_fill[ $d ]++;
            }
        }

        return $user_days;
    }

    /**
     * Chọn $count phần tử từ mảng $available, phân bố đều nhất có thể.
     * Áp dụng "systematic sampling": chia mảng thành $count đoạn bằng nhau,
     * lấy phần tử giữa mỗi đoạn.
     *
     * @param  array $available Mảng ngày số (đã sắp xếp tăng dần)
     * @param  int   $count     Số ngày cần chọn
     * @return array
     */
    private static function select_evenly( array $available, int $count ) {
        $n = count( $available );
        if ( $n === 0 || $count <= 0 ) return array();
        if ( $count >= $n ) return array_values( $available );

        $selected = array();
        $step     = $n / $count;
        for ( $i = 0; $i < $count; $i++ ) {
            // Lấy phần tử giữa đoạn thứ i
            $idx        = (int) round( $i * $step + $step / 2 - 0.001 );
            $idx        = max( 0, min( $idx, $n - 1 ) );
            $selected[] = $available[ $idx ];
        }

        return array_values( array_unique( $selected ) );
    }

    // =========================================================================
    // XỬ LÝ FORM XẾP LỊCH TỰ ĐỘNG
    // =========================================================================

    /**
     * Xử lý POST từ nút "Tạo lịch tự động":
     *  - Tính toán lịch bằng auto_schedule()
     *  - Lưu kết quả vào transient (xem trước 10 phút)
     *  - Redirect về trang lịch với ?lt_preview=<loai_lich>
     */
    public function handle_auto_schedule() {
        if ( empty( $_POST['qlslts_lt_auto_gen'] ) ) return;
        if ( ! check_admin_referer( 'qlslts_lt_auto_gen', 'lt_auto_nonce' ) ) return;

        $cang_id        = (int) sanitize_text_field( $_POST['lt_cang_id']        ?? '0' );
        $loai_lich      = sanitize_key( $_POST['lt_loai']                        ?? '' );
        $thang          = (int) sanitize_text_field( $_POST['lt_thang']          ?? '0' );
        $nam            = (int) sanitize_text_field( $_POST['lt_nam']            ?? '0' );
        $nguoi_moi_ngay = max( 1, min( 10, (int) sanitize_text_field( $_POST['lt_nguoi_moi_ngay'] ?? '1' ) ) );
        $max_ngay       = max( 1, min( 15, (int) sanitize_text_field( $_POST['lt_max_ngay']       ?? '15' ) ) );

        $back = add_query_arg( array(
            'page'       => 'qlslts-lich-truc',
            'lt_cang_id' => $cang_id,
            'lt_thang'   => $thang,
            'lt_nam'     => $nam,
            'lt_tab'     => $loai_lich,
        ), admin_url( 'admin.php' ) );

        if ( ! in_array( $loai_lich, array( 'cang_ca', 'to_iuu' ), true )
             || $cang_id < 1 || $thang < 1 || $thang > 12 || $nam < 2020 ) {
            wp_redirect( add_query_arg( 'lt_msg', 'invalid', $back ) );
            exit;
        }

        if ( ! self::can_manage_loai( $loai_lich, $cang_id ) ) {
            wp_redirect( add_query_arg( 'lt_msg', 'noperm', $back ) );
            exit;
        }

        $result = self::auto_schedule( $cang_id, $loai_lich, $thang, $nam, array(
            'nguoi_moi_ngay' => $nguoi_moi_ngay,
            'max_ngay'       => $max_ngay,
        ) );

        if ( is_wp_error( $result ) ) {
            set_transient( 'qlslts_lt_error_' . get_current_user_id(), $result->get_error_message(), 60 );
            wp_redirect( add_query_arg( 'lt_msg', 'err', $back ) );
            exit;
        }

        // Lưu lịch gợi ý vào transient (tối đa 10 phút)
        $trans_key = 'qlslts_lt_preview_' . get_current_user_id() . '_' . $cang_id . '_' . $loai_lich;
        set_transient( $trans_key, $result, 600 );

        wp_redirect( add_query_arg( 'lt_preview', $loai_lich, $back ) );
        exit;
    }

    // =========================================================================
    // XỬ LÝ FORM LƯU LỊCH
    // =========================================================================

    public function handle_save_schedule() {
        if ( empty($_POST['qlslts_lt_save']) ) return;
        if ( ! check_admin_referer('qlslts_lt_save_lich', 'qlslts_lt_nonce') ) return;

        $cang_id   = (int) sanitize_text_field($_POST['lt_cang_id']   ?? '0');
        $loai_lich = sanitize_key($_POST['lt_loai']     ?? '');
        $thang     = (int) sanitize_text_field($_POST['lt_thang']     ?? '0');
        $nam       = (int) sanitize_text_field($_POST['lt_nam']       ?? '0');

        $back = add_query_arg(array(
            'page'       => 'qlslts-lich-truc',
            'lt_cang_id' => $cang_id,
            'lt_thang'   => $thang,
            'lt_nam'     => $nam,
            'lt_tab'     => $loai_lich,
        ), admin_url('admin.php'));

        if ( ! $cang_id || ! in_array($loai_lich, array('cang_ca', 'to_iuu'), true)
             || $thang < 1 || $thang > 12 || $nam < 2020 || $nam > 2050 ) {
            wp_redirect( add_query_arg('lt_msg', 'invalid', $back) );
            exit;
        }

        if ( ! self::can_manage_loai($loai_lich, $cang_id) ) {
            wp_redirect( add_query_arg('lt_msg', 'noperm', $back) );
            exit;
        }

        // Thu thập dữ liệu: days[user_id][] = [1, 5, 12, ...]
        $raw       = $_POST['lt_days'] ?? array();
        $user_days = array();
        if ( is_array($raw) ) {
            foreach ( $raw as $uid => $days ) {
                $uid_clean = (int) $uid;
                if ( $uid_clean > 0 ) {
                    $user_days[$uid_clean] = is_array($days) ? $days : array();
                }
            }
        }

        $result = $this->save_monthly_schedule($cang_id, $loai_lich, $thang, $nam, $user_days);

        if ( is_wp_error($result) ) {
            set_transient( 'qlslts_lt_error_' . get_current_user_id(), $result->get_error_message(), 60 );
            wp_redirect( add_query_arg('lt_msg', 'err', $back) );
        } else {
            // Xóa transient xem trước (nếu người dùng vừa lưu từ chế độ preview tự động)
            delete_transient( 'qlslts_lt_preview_' . get_current_user_id() . '_' . $cang_id . '_' . $loai_lich );
            wp_redirect( add_query_arg('lt_msg', 'saved', $back) );
        }
        exit;
    }

    // =========================================================================
    // RENDER TRANG
    // =========================================================================

    public function render_page() {
        $tpl = QLSLTS_PLUGIN_DIR . 'templates/admin-lich-truc.php';
        if ( file_exists($tpl) ) {
            $lich_truc_module = $this;
            include $tpl;
        } else {
            echo '<div class="notice notice-error"><p>Lỗi: Không tìm thấy template <code>admin-lich-truc.php</code>.</p></div>';
        }
    }

    // =========================================================================
    // HELPER TĨNH
    // =========================================================================

    public static function label_loai( $loai ) {
        return $loai === 'cang_ca' ? 'Lịch trực Cảng cá' : 'Lịch trực Tổ IUU';
    }

    public static function label_role( $role ) {
        $map = array(
            'giam_doc'       => 'Giám đốc',
            'pho_giam_doc'   => 'Phó giám đốc',
            'quan_ly_cang'   => 'Quản lý Cảng',
            'nhan_vien_cang' => 'Nhân viên Cảng',
            'to_truong_iuu'  => 'Tổ trưởng IUU',
            'to_pho_iuu'     => 'Tổ phó IUU',
            'thanh_vien_iuu' => 'Thành viên IUU',
        );
        return $map[$role] ?? $role;
    }
}
