<?php
if ( ! defined('ABSPATH') ) exit;

class QLSLTS_Logbook_Query {

    // =========================================================================
    // LẤY DANH MỤC LOÀI LÀM CỘT
    // =========================================================================

    /**
     * Lấy danh sách loài đang hoạt động để làm cột trong báo cáo.
     *
     * FIX #4: Ghi log cảnh báo khi option chưa được cấu hình thay vì
     * trả về [] âm thầm khiến file Excel xuất ra thiếu cột mà không có thông báo.
     *
     * @return array Mảng cấu hình loài, mỗi phần tử có ít nhất key 'name'.
     */
    public static function get_species_columns() {
        $config = get_option('qlslts_species_config', []);

        if ( empty($config) ) {
            // Ghi log để Admin biết cần vào cấu hình danh mục loài
            error_log('[QLSLTS] Cảnh báo: Chưa cấu hình danh mục loài (qlslts_species_config). Vui lòng vào Cài đặt để thêm danh mục.');
        }

        return $config;
    }

    // =========================================================================
    // TRUY VẤN DỮ LIỆU BỐC DỠ TỔNG HỢP
    // =========================================================================

    /**
     * Lấy toàn bộ dữ liệu bốc dỡ trong khoảng thời gian, bao gồm sản lượng
     * chi tiết từng loài của mỗi phiếu giám sát.
     *
     * FIX #1: Loại bỏ N+1 Query — nạp toàn bộ sản lượng 1 lần, pivot trong PHP.
     * FIX #2: Chuẩn hóa $from/$to về Y-m-d trước khi truyền vào SQL.
     * FIX #3: Thêm unset($row) sau foreach dùng tham chiếu &$row.
     *
     * @param  string $from  Ngày bắt đầu (bất kỳ format strtotime() hiểu được).
     * @param  string $to    Ngày kết thúc (bất kỳ format strtotime() hiểu được).
     * @return array  Mảng kết quả, mỗi phần tử có key 'san_luong' là mảng loài.
     */
    public static function get_all_landing_data($from, $to) {
        global $wpdb;

        $species_table = $wpdb->prefix . 'qlslts_san_luong';
        $vessels_table = $wpdb->prefix . 'qlslts_tau_ca'; // Khai báo giữ lại để tương thích mở rộng sau

        // FIX #2: Chuẩn hóa format ngày về Y-m-d để tránh DATE() nhận sai format
        // trả về 0 dòng âm thầm mà không báo lỗi
        $from_clean = date('Y-m-d', strtotime($from));
        $to_clean   = date('Y-m-d', strtotime($to));

        // Bước 1: Lấy thông tin tổng hợp từng phiếu (1 query duy nhất)
        $sql = $wpdb->prepare("
            SELECT
                p.ID                AS post_id,
                m_sdk.meta_value    AS so_dang_ky,
                m_date.meta_value   AS ngay_cap,
                m_chu.meta_value    AS chu_tau,
                m_cd.meta_value     AS chieu_dai,
                m_gp.meta_value     AS so_giay_phep,
                m_hh.meta_value     AS ngay_het_han,
                m_nk.meta_value     AS so_nkkt,
                m_bn.meta_value     AS so_bien_nhan,
                m_rare.meta_value   AS loai_nguy_cap
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} m_sdk  ON p.ID = m_sdk.post_id  AND m_sdk.meta_key  = 'so_dang_ky'
            INNER JOIN {$wpdb->postmeta} m_date ON p.ID = m_date.post_id AND m_date.meta_key = 'thoi_gian_ngay'
            LEFT  JOIN {$wpdb->postmeta} m_chu  ON p.ID = m_chu.post_id  AND m_chu.meta_key  = 'chu_tau'
            LEFT  JOIN {$wpdb->postmeta} m_cd   ON p.ID = m_cd.post_id   AND m_cd.meta_key   = 'chieu_dai_tau'
            LEFT  JOIN {$wpdb->postmeta} m_gp   ON p.ID = m_gp.post_id   AND m_gp.meta_key   = 'giay_phep_khai_thac'
            LEFT  JOIN {$wpdb->postmeta} m_hh   ON p.ID = m_hh.post_id   AND m_hh.meta_key   = 'thoi_han_den'
            LEFT  JOIN {$wpdb->postmeta} m_nk   ON p.ID = m_nk.post_id   AND m_nk.meta_key   = 'so_nkkt'
            LEFT  JOIN {$wpdb->postmeta} m_bn   ON p.ID = m_bn.post_id   AND m_bn.meta_key   = 'so_bien_nhan_boc_do'
            LEFT  JOIN {$wpdb->postmeta} m_rare ON p.ID = m_rare.post_id AND m_rare.meta_key  = 'loai_nguy_cap'
            WHERE p.post_type   = 'phieu_giam_sat'
              AND p.post_status = 'publish'
              AND DATE(m_date.meta_value) BETWEEN %s AND %s
            ORDER BY m_date.meta_value ASC, p.ID ASC
        ", $from_clean, $to_clean);

        $results = $wpdb->get_results($sql, ARRAY_A);

        // Trả về sớm nếu không có dữ liệu
        if ( empty($results) ) {
            return [];
        }

        // FIX #1: Nạp toàn bộ sản lượng chi tiết 1 lần thay vì query trong vòng lặp
        // Bước 2: Lấy tất cả post_id để truy vấn hàng loạt
        $all_post_ids = array_column($results, 'post_id');
        $ids_str      = implode(',', array_map('intval', $all_post_ids));

        $all_san_luong = $wpdb->get_results(
            "SELECT phieu_id, ten_loai, sl_khai_bao, sl_giam_sat
             FROM $species_table
             WHERE phieu_id IN ($ids_str)",
            ARRAY_A
        );

        // Bước 3: Gom sản lượng vào mảng tra cứu theo phieu_id — O(1) mỗi tra cứu
        $sl_map = [];
        foreach ( $all_san_luong as $sl ) {
            $sl_map[ (int) $sl['phieu_id'] ][] = $sl;
        }
        unset($all_san_luong); // Giải phóng bộ nhớ sau khi đã pivot xong

        // Bước 4: Gắn sản lượng vào từng phiếu
        // FIX #3: Dùng key thay vì tham chiếu &$row để tránh lỗi con trỏ sau vòng lặp
        foreach ( $results as $idx => $row ) {
            $pid = (int) $row['post_id'];
            $results[$idx]['san_luong'] = $sl_map[$pid] ?? [];
        }

        return $results;
    }
}