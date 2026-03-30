<?php
/**
 * Class xử lý truy vấn dữ liệu và thống kê cho Nhật ký Cập - Rời
 * Cập nhật: Sửa lỗi truy vấn lặp, scope biến, con trỏ tham chiếu, logic SQL
 */
if ( ! defined('ABSPATH') ) exit;

class QLSLTS_Reports_Query {

    // =========================================================================
    // HELPER: PHÂN LOẠI NHÓM CHIỀU DÀI
    // =========================================================================

    public static function get_length_group_label($length) {
        $l = floatval($length);
        if ($l >= 6  && $l < 12) return 'Từ 6m đến dưới 12m';
        if ($l >= 12 && $l < 15) return 'Từ 12m đến dưới 15m';
        if ($l >= 15 && $l < 24) return 'Từ 15m đến dưới 24m';
        if ($l >= 24)             return 'Từ 24m trở lên';
        return 'Khác/Chưa xác định';
    }

    // =========================================================================
    // LẤY DỮ LIỆU LƯỢT CẬP - RỜI TỪ NHẬT KÝ
    // =========================================================================

    /**
     * Lấy dữ liệu lượt cập và rời cảng từ Nhật ký.
     * Giải quyết: Nhảy 2 bảng, Đếm lặp 2 lần điện báo, Hiện 2 dòng cho cùng 1 tàu.
     *
     * FIX #1: Loại bỏ 2 lần query tàu thừa — chỉ nạp $vessel_map 1 lần duy nhất.
     * FIX #2: Khai báo $table_vessels trong scope hàm để dùng cho cả 2 khối query.
     * FIX #5: Đổi port_filter từ Subquery sang JOIN để tăng tốc với dữ liệu lớn.
     * FIX #7: Chuẩn hóa $from/$to về Y-m-d trước khi dùng.
     */
    public static function get_luot_cap_roi_tu_nhat_ky($from, $to, $port_id = 0) {
        @set_time_limit(0);
        @ini_set('memory_limit', '1024M');
        global $wpdb;

        // FIX #7: Chuẩn hóa format ngày tháng trước khi truyền vào SQL
        $from_clean = date('Y-m-d', strtotime($from));
        $to_clean   = date('Y-m-d', strtotime($to));

        // FIX #2: Khai báo $table_vessels ở đầu hàm — dùng chung cho tất cả khối query bên dưới
        $table_vessels = $wpdb->prefix . 'qlslts_tau_ca';

        $results = [
            'chi_tiet'       => [],
            'by_vessel'      => [],
            'nhom_chieu_dai' => [],
            'tong_hop'       => [
                'tong_cap'             => 0,
                'tong_co_sl'           => 0,
                'tong_khong_sl'        => 0,
                'tong_cap_tt'          => 0,
                'tong_cap_tt_co_sl'    => 0,
                'tong_cap_tt_khong_sl' => 0,
                'tong_roi'             => 0,
            ],
        ];

        $tracked_cap    = [];
        $tracked_cap_tt = [];
        $tracked_roi    = [];

        // FIX #8: Dùng trực tiếp $from_clean/$to_clean thay vì strtotime(date(...))
        $date_from = strtotime($from_clean);
        $date_to   = strtotime($to_clean);

        // =====================================================================
        // BƯỚC A: Nạp bản đồ tàu cá vào RAM — CHỈ 1 LẦN DUY NHẤT
        // FIX #1: Xóa 2 khối query $v_raw/$vessels_raw thừa ở bản gốc
        // =====================================================================
        $vessels_raw = $wpdb->get_results(
            "SELECT so_dang_ky, chieu_dai_tau FROM $table_vessels",
            ARRAY_A
        );
        $vessel_map = [];
        foreach ($vessels_raw as $v) {
            $vessel_map[ strtoupper(trim($v['so_dang_ky'])) ] = $v['chieu_dai_tau'];
        }
        unset($vessels_raw);

        // =====================================================================
        // BƯỚC B: Xây dựng điều kiện lọc Cảng
        // FIX #5: Dùng JOIN thay Subquery để tránh quét toàn bảng postmeta
        // =====================================================================
        $port_join   = "";
        $port_filter = "";
        if ($port_id > 0) {
            $port_join   = "LEFT JOIN {$wpdb->postmeta} m_port ON p.ID = m_port.post_id AND m_port.meta_key = '_nk_port_id'";
            $port_filter = $wpdb->prepare(" AND m_port.meta_value = %s", $port_id);
        }

        // =====================================================================
        // BƯỚC C: Query nhật ký (không JOIN bảng 27k tàu)
        // =====================================================================
        $sql_new = $wpdb->prepare("
            SELECT
                p.ID AS post_id,
                MAX(CASE WHEN m.meta_key = '_nk_so_dang_ky'           THEN m.meta_value END) AS sdk,
                MAX(CASE WHEN m.meta_key = '_nk_muc_dich'             THEN m.meta_value END) AS muc_dich,
                MAX(CASE WHEN m.meta_key = '_nk_thoi_gian_bao'        THEN m.meta_value END) AS tg_nhan_tin,
                MAX(CASE WHEN m.meta_key = '_nk_hinh_thuc_bao'        THEN m.meta_value END) AS hinh_thuc_bao,
                MAX(CASE WHEN m.meta_key = '_nk_thoi_gian_cap'        THEN m.meta_value END) AS tg_cap,
                MAX(CASE WHEN m.meta_key = '_nk_thoi_gian_cap_thuc_te' THEN m.meta_value END) AS tg_cap_tt,
                MAX(CASE WHEN m.meta_key = '_nk_thoi_gian_bao_roi'    THEN m.meta_value END) AS tg_bao_roi,
                MAX(CASE WHEN m.meta_key = '_nk_thoi_gian_roi'        THEN m.meta_value END) AS last_roi,
                MAX(CASE WHEN m.meta_key = '_nk_thoi_gian_roi_thuc_te' THEN m.meta_value END) AS tg_roi_tt,
                MAX(CASE WHEN m.meta_key = '_nk_chieu_dai_tau'        THEN m.meta_value END) AS cd_vua_nhap,
                MAX(CASE WHEN m.meta_key = '_nk_san_luong_du_kien'    THEN m.meta_value END) AS sl_du_kien
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} m ON p.ID = m.post_id
            $port_join
            WHERE p.post_type   = 'qlslts_cap_roi'
              AND p.post_status = 'publish'
              $port_filter
            GROUP BY p.ID
            HAVING (
                (DATE(tg_cap)    BETWEEN %s AND %s)
                OR (DATE(tg_cap_tt) BETWEEN %s AND %s)
                OR (DATE(last_roi)  BETWEEN %s AND %s)
            )
        ", $from_clean, $to_clean, $from_clean, $to_clean, $from_clean, $to_clean);

        $data_new = $wpdb->get_results($sql_new);

        // =====================================================================
        // BƯỚC D: Ánh xạ chiều dài từ $vessel_map vào từng dòng
        // =====================================================================
        if ($data_new) {
            foreach ($data_new as &$row) {
                $check_sdk        = strtoupper(trim($row->sdk));
                $row->cd_database = $vessel_map[$check_sdk] ?? '';
            }
            unset($row); // FIX #3 pattern: unset tham chiếu sau foreach
        }

        // =====================================================================
        // BƯỚC E: Xử lý từng dòng, gộp và đếm thống kê
        // =====================================================================
        if ($data_new) {
            foreach ($data_new as $row) {
                $pid       = intval($row->post_id);
                $sdk_clean = strtoupper(preg_replace('/[^A-Z0-9]/', '', $row->sdk));
                $sdk_disp  = strtoupper(trim($row->sdk));

                $time_for_key = !empty($row->tg_cap)
                    ? $row->tg_cap
                    : (!empty($row->last_roi) ? $row->last_roi : (!empty($row->tg_nhan_tin) ? $row->tg_nhan_tin : ''));
                if (empty($time_for_key)) continue;

                $date_str  = date('Y-m-d', strtotime($time_for_key));
                $merge_key = $sdk_clean . '_' . $date_str;

                $len   = !empty($row->cd_vua_nhap) ? $row->cd_vua_nhap : $row->cd_database;
                $group = self::get_length_group_label($len);

                if (!isset($results['chi_tiet'][$merge_key])) {
                    $results['chi_tiet'][$merge_key] = [
                        'ID'               => $pid,
                        'so_dang_ky'       => $sdk_disp,
                        'nhom'             => $group,
                        'muc_dich'         => $row->muc_dich,
                        'hinh_thuc_bao'    => $row->hinh_thuc_bao,
                        'tg_nhan_tin'      => $row->tg_nhan_tin,
                        'tg_bao_cap'       => $row->tg_cap,
                        'tg_cap_tt'        => $row->tg_cap_tt,
                        'tg_bao_roi'       => $row->tg_bao_roi,
                        'tg_roi_tt'        => $row->tg_roi_tt,
                        'last_roi'         => $row->last_roi,
                        'tg_cap_moat_nhat' => $time_for_key,
                    ];
                }

                if (!isset($results['by_vessel'][$sdk_clean])) {
                    $results['by_vessel'][$sdk_clean] = [
                        'so_dang_ky' => $sdk_disp, 'nhom' => $group,
                        'tong_cap'   => 0, 'co_sl' => 0, 'khong_sl' => 0, 'luot_roi' => 0,
                    ];
                }

                if (!isset($results['nhom_chieu_dai'][$group])) {
                    $results['nhom_chieu_dai'][$group] = ['cap' => 0, 'co_sl' => 0, 'roi' => 0];
                }

                // 1A. SỔ ĐIỆN BÁO
                $time_announced = !empty($row->tg_cap) ? $row->tg_cap : $row->tg_nhan_tin;
                if (!empty($time_announced)) {
                    $d_ann   = date('Y-m-d', strtotime($time_announced));
                    $key_ann = $sdk_clean . '_' . $d_ann;
                    $ts_ann  = strtotime($d_ann);
                    if ($ts_ann >= $date_from && $ts_ann <= $date_to && !isset($tracked_cap[$key_ann])) {
                        $results['tong_hop']['tong_cap']++;
                        $results['by_vessel'][$sdk_clean]['tong_cap']++;
                        $results['nhom_chieu_dai'][$group]['cap']++;
                        $tracked_cap[$key_ann] = true;
                    }
                }

                // 1B. CẬP THỰC TẾ
                if (!empty($row->tg_cap_tt)) {
                    $d_act   = date('Y-m-d', strtotime($row->tg_cap_tt));
                    $key_act = $sdk_clean . '_' . $d_act;
                    $ts_act  = strtotime($d_act);
                    if ($ts_act >= $date_from && $ts_act <= $date_to && !isset($tracked_cap_tt[$key_act])) {
                        $results['tong_hop']['tong_cap_tt']++;
                        $is_co_sl = ($row->muc_dich === 'boc_do' && floatval($row->sl_du_kien) > 0);

                        if ($is_co_sl) {
                            $results['tong_hop']['tong_cap_tt_co_sl']++;
                            $results['tong_hop']['tong_co_sl']++;
                            $results['nhom_chieu_dai'][$group]['co_sl']++;
                            $results['by_vessel'][$sdk_clean]['co_sl']++;
                            $results['chi_tiet'][$merge_key]['co_sl']   = 1;
                            $results['chi_tiet'][$merge_key]['khong_sl'] = 0;
                        } else {
                            $results['tong_hop']['tong_cap_tt_khong_sl']++;
                            $results['tong_hop']['tong_khong_sl']++;
                            $results['by_vessel'][$sdk_clean]['khong_sl']++;
                            $results['chi_tiet'][$merge_key]['co_sl']   = 0;
                            $results['chi_tiet'][$merge_key]['khong_sl'] = 1;
                        }
                        $tracked_cap_tt[$key_act] = true;
                    }
                }

                // 1C. RỜI CẢNG
                if (!empty($row->last_roi)) {
                    $d_dep   = date('Y-m-d', strtotime($row->last_roi));
                    $key_dep = $sdk_clean . '_' . $d_dep;
                    $ts_dep  = strtotime($d_dep);
                    if ($ts_dep >= $date_from && $ts_dep <= $date_to && !isset($tracked_roi[$key_dep])) {
                        $results['tong_hop']['tong_roi']++;
                        $results['by_vessel'][$sdk_clean]['luot_roi']++;
                        $results['nhom_chieu_dai'][$group]['roi']++;
                        $tracked_roi[$key_dep] = true;
                    }
                }
            }
        }

        // =====================================================================
        // PHẦN 2: TRUY VẤN BIEN_BAN_IUU (Module Biên bản lịch sử)
        // FIX #2: $table_vessels đã được khai báo ở đầu hàm — dùng trực tiếp ở đây
        // =====================================================================
        $port_filter_iuu = "";
        if ($port_id > 0) {
            $port_filter_iuu = $wpdb->prepare(
                " AND p.ID IN (
                    SELECT tr.object_id
                    FROM {$wpdb->term_relationships} tr
                    INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
                    WHERE tt.taxonomy = 'cang_ca' AND tt.term_id = %d
                ) ",
                $port_id
            );
        }

        $old_iuu = $wpdb->get_results($wpdb->prepare("
            SELECT
                p.ID                AS post_id,
                sdk.meta_value      AS sdk,
                lb.meta_value       AS loai,
                tg1.meta_value      AS sl1,
                tg2.meta_value      AS sl2,
                v.chieu_dai_tau,
                ngay.meta_value     AS ngay_ghi
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} sdk  ON p.ID = sdk.post_id  AND sdk.meta_key  = 'so_dang_ky'
            INNER JOIN {$wpdb->postmeta} lb   ON p.ID = lb.post_id   AND lb.meta_key   = 'loai_bien_ban'
            INNER JOIN {$wpdb->postmeta} ngay ON p.ID = ngay.post_id AND ngay.meta_key = 'thoi_gian_ngay'
            LEFT  JOIN {$wpdb->postmeta} tg1  ON p.ID = tg1.post_id  AND tg1.meta_key  = 'tong_giam_sat'
            LEFT  JOIN {$wpdb->postmeta} tg2  ON p.ID = tg2.post_id  AND tg2.meta_key  = 'tong_sl_giam_sat'
            LEFT  JOIN $table_vessels v ON v.so_dang_ky = sdk.meta_value
            WHERE p.post_type   = 'bien_ban_iuu'
              AND p.post_status = 'publish'
              AND ngay.meta_value BETWEEN %s AND %s
              $port_filter_iuu
        ", $from_clean, $to_clean));

        if ($old_iuu) {
            foreach ($old_iuu as $row) {
                $sdk_clean = strtoupper(preg_replace('/[^A-Z0-9]/', '', $row->sdk));
                $date_iuu  = date('Y-m-d', strtotime($row->ngay_ghi));
                $merge_key = $sdk_clean . '_' . $date_iuu;

                // Gộp dữ liệu — bảo toàn giờ thực tế từ nhật ký nếu đã có
                if (isset($results['chi_tiet'][$merge_key])) {
                    if ($row->loai === 'cap_cang') {
                        if (empty($results['chi_tiet'][$merge_key]['tg_cap_tt'])) {
                            $results['chi_tiet'][$merge_key]['tg_cap_tt'] = $row->ngay_ghi;
                        }
                    } else {
                        if (empty($results['chi_tiet'][$merge_key]['tg_roi_tt'])) {
                            $results['chi_tiet'][$merge_key]['tg_roi_tt'] = $row->ngay_ghi;
                            $results['chi_tiet'][$merge_key]['last_roi']  = $row->ngay_ghi;
                        }
                    }
                } else {
                    // Tạo dòng mới từ biên bản cũ
                    $results['chi_tiet'][$merge_key] = [
                        'ID'               => intval($row->post_id),
                        'so_dang_ky'       => strtoupper(trim($row->sdk)),
                        'nhom'             => self::get_length_group_label($row->chieu_dai_tau),
                        'muc_dich'         => 'iuu_old',
                        'tg_cap_moat_nhat' => $row->ngay_ghi,
                        'tg_nhan_tin'      => '',
                        'tg_bao_cap'       => '',
                        'tg_bao_roi'       => '',
                        'tg_cap_tt'        => ($row->loai === 'cap_cang' ? $row->ngay_ghi : ''),
                        'tg_roi_tt'        => ($row->loai === 'roi_cang' ? $row->ngay_ghi : ''),
                        'last_roi'         => ($row->loai === 'roi_cang' ? $row->ngay_ghi : ''),
                    ];
                }

                // Cập nhật bộ đếm thống kê từ biên bản cũ
                if ($row->loai === 'cap_cang') {
                    if (!isset($tracked_cap_tt[$merge_key])) {
                        $results['tong_hop']['tong_cap_tt']++;
                        $is_old_co_sl = ((float)$row->sl1 > 0 || (float)$row->sl2 > 0);
                        if ($is_old_co_sl) {
                            $results['tong_hop']['tong_cap_tt_co_sl']++;
                            if (isset($results['by_vessel'][$sdk_clean])) {
                                $results['by_vessel'][$sdk_clean]['co_sl']++;
                            }
                            $results['chi_tiet'][$merge_key]['is_co_sl'] = true;
                        } else {
                            $results['tong_hop']['tong_cap_tt_khong_sl']++;
                            if (isset($results['by_vessel'][$sdk_clean])) {
                                $results['by_vessel'][$sdk_clean]['khong_sl']++;
                            }
                            $results['chi_tiet'][$merge_key]['is_co_sl'] = false;
                        }
                        $tracked_cap_tt[$merge_key] = true;
                    }
                } elseif ($row->loai === 'roi_cang') {
                    if (!isset($tracked_roi[$merge_key])) {
                        $results['tong_hop']['tong_roi']++;
                        $tracked_roi[$merge_key] = true;
                    }
                }
            }
        }

        // =====================================================================
        // PHẦN 3: SẮP XẾP KẾT QUẢ
        // =====================================================================
        uasort($results['chi_tiet'], function($a, $b) {
            return strtotime($b['tg_cap_moat_nhat']) - strtotime($a['tg_cap_moat_nhat']);
        });

        return $results;
    }

    // =========================================================================
    // LẤY DỮ LIỆU SẢN LƯỢNG CHI TIẾT THEO TÀU VÀ LOÀI
    // =========================================================================

    /**
     * FIX #3: Thêm unset($r) sau foreach dùng tham chiếu &$r.
     * FIX #7: Chuẩn hóa $from/$to trước khi dùng.
     */
    public static function get_detailed_production_by_vessel($from, $to) {
        global $wpdb;

        // FIX #7: Chuẩn hóa format ngày
        $from_clean    = date('Y-m-d', strtotime($from));
        $to_clean      = date('Y-m-d', strtotime($to));
        $species_table = $wpdb->prefix . 'qlslts_san_luong';

        $sql = $wpdb->prepare("
            SELECT
                m_sdk.meta_value        AS so_dang_ky,
                m_cd.meta_value         AS chieu_dai,
                s.ten_loai,
                SUM(s.sl_khai_bao)      AS sl_bc,
                SUM(s.sl_giam_sat)      AS sl_tt
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} m_sdk  ON p.ID = m_sdk.post_id  AND m_sdk.meta_key  = 'so_dang_ky'
            INNER JOIN {$wpdb->postmeta} m_date ON p.ID = m_date.post_id AND m_date.meta_key = 'thoi_gian_ngay'
            LEFT  JOIN {$wpdb->postmeta} m_cd   ON p.ID = m_cd.post_id   AND m_cd.meta_key   = 'chieu_dai_tau'
            INNER JOIN $species_table s ON p.ID = s.phieu_id
            WHERE p.post_type   = 'phieu_giam_sat'
              AND p.post_status = 'publish'
              AND DATE(m_date.meta_value) BETWEEN %s AND %s
            GROUP BY m_sdk.meta_value, s.ten_loai
            ORDER BY m_sdk.meta_value ASC
        ", $from_clean, $to_clean);

        $rows = $wpdb->get_results($sql, ARRAY_A);
        if (!$rows) return [];

        // FIX #3: Dùng key index thay vì tham chiếu &$r để tránh lỗi con trỏ sau vòng lặp
        foreach ($rows as $idx => $r) {
            $rows[$idx]['nhom'] = self::get_length_group_label($r['chieu_dai']);
        }

        return $rows;
    }

    // =========================================================================
    // THÔNG TƯ 81: PHÂN LOẠI TÀU VÀ ĐỊNH MỨC KIỂM TRA
    // =========================================================================

    public static function get_tt81_category_info($length, $trade_name) {
        $l     = floatval($length);
        $trade = mb_strtolower($trade_name, 'UTF-8');

        if ($l >= 24) {
            return ['key' => '24m', 'label' => 'Tàu ≥ 24m', 'target' => 100, 'color' => '#d32f2f'];
        }
        if (strpos($trade, 'cá ngừ') !== false || strpos($trade, 'ca ngu') !== false) {
            return ['key' => 'ca_ngu', 'label' => 'Cá ngừ', 'target' => 20, 'color' => '#eb2f96'];
        }
        if (strpos($trade, 'lưới kéo') !== false || strpos($trade, 'luoi keo') !== false || strpos($trade, 'giã cào') !== false) {
            return ['key' => 'luoi_keo', 'label' => 'Lưới kéo', 'target' => 10, 'color' => '#fa8c16'];
        }
        return ['key' => 'khac', 'label' => 'Nghề khác', 'target' => 5, 'color' => '#2f54eb'];
    }

    // =========================================================================
    // THÔNG TƯ 81: TỈ LỆ THỰC HIỆN TRONG NGÀY
    // =========================================================================

    /**
     * FIX #4: Thêm unset($v) sau foreach dùng tham chiếu &$v.
     */
    public static function get_daily_inspection_ratios($port_id = 0) {
        global $wpdb;
        $today = current_time('Y-m-d');

        $sql_vessels = $wpdb->prepare("
            SELECT
                m_sdk.meta_value  AS sdk,
                m_cd.meta_value   AS chieu_dai,
                v.nghe_chinh
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} m_sdk  ON p.ID = m_sdk.post_id  AND m_sdk.meta_key  = '_nk_so_dang_ky'
            INNER JOIN {$wpdb->postmeta} m_cap  ON p.ID = m_cap.post_id  AND m_cap.meta_key  = '_nk_thoi_gian_cap'
            LEFT  JOIN {$wpdb->postmeta} m_muc  ON p.ID = m_muc.post_id  AND m_muc.meta_key  = '_nk_muc_dich'
            LEFT  JOIN {$wpdb->postmeta} m_cd   ON p.ID = m_cd.post_id   AND m_cd.meta_key   = '_nk_chieu_dai_tau'
            LEFT  JOIN {$wpdb->postmeta} m_port ON p.ID = m_port.post_id AND m_port.meta_key = '_nk_port_id'
            LEFT  JOIN {$wpdb->prefix}qlslts_tau_ca v
                ON REPLACE(REPLACE(v.so_dang_ky,' ',''),'-','') = REPLACE(REPLACE(m_sdk.meta_value,' ',''),'-','')
            WHERE p.post_type   = 'qlslts_cap_roi'
              AND p.post_status = 'publish'
              AND DATE(m_cap.meta_value) = %s
              " . ($port_id > 0 ? $wpdb->prepare(" AND m_port.meta_value = %d", $port_id) : ""),
            $today
        );
        $arrived = $wpdb->get_results($sql_vessels);

        $sql_bb = $wpdb->prepare("
            SELECT sdk.meta_value AS sdk
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} sdk  ON p.ID = sdk.post_id  AND sdk.meta_key  = 'so_dang_ky'
            INNER JOIN {$wpdb->postmeta} lb   ON p.ID = lb.post_id   AND lb.meta_key   = 'loai_bien_ban'
            INNER JOIN {$wpdb->postmeta} ngay ON p.ID = ngay.post_id AND ngay.meta_key = 'thoi_gian_ngay'
            WHERE p.post_type   = 'bien_ban_iuu'
              AND p.post_status = 'publish'
              AND lb.meta_value = 'cap_cang'
              AND DATE(ngay.meta_value) = %s
        ", $today);
        $checked_sdks = $wpdb->get_col($sql_bb);

        $stats = [
            '24m'      => ['total' => 0, 'done' => 0, 'target' => 100],
            'ca_ngu'   => ['total' => 0, 'done' => 0, 'target' => 20],
            'luoi_keo' => ['total' => 0, 'done' => 0, 'target' => 10],
            'khac'     => ['total' => 0, 'done' => 0, 'target' => 5],
        ];

        foreach ($arrived as $v) {
            $cat = self::get_tt81_category_info($v->chieu_dai, $v->nghe_chinh);
            $stats[$cat['key']]['total']++;
            if (in_array($v->sdk, $checked_sdks)) {
                $stats[$cat['key']]['done']++;
            }
        }

        // FIX #4: Dùng key index thay vì tham chiếu &$v để tránh lỗi con trỏ
        foreach ($stats as $k => $stat) {
            $stats[$k]['rate']    = ($stat['total'] > 0) ? round(($stat['done'] / $stat['total']) * 100, 1) : 0;
            $stats[$k]['missing'] = ($stats[$k]['rate'] < $stat['target'] && $stat['total'] > 0);
        }

        return $stats;
    }

    // =========================================================================
    // MODULE ĐỐI SOÁT 27K TÀU
    // =========================================================================

    /**
     * Dành riêng cho Module Đối soát — So khớp toàn bộ danh sách tàu với nhật ký.
     *
     * FIX #6: Điều kiện lọc ngày AND DATE(...) BETWEEN được chuyển vào WHERE
     * thay vì nằm trong LEFT JOIN — đảm bảo điều kiện thực sự có tác dụng lọc.
     * FIX #7: Chuẩn hóa $from/$to trước khi dùng.
     */
    public static function get_reconciliation_master_data($from, $to, $port_id = 0) {
        global $wpdb;
        @set_time_limit(0);

        // FIX #7: Chuẩn hóa format ngày
        $from_clean    = date('Y-m-d', strtotime($from));
        $to_clean      = date('Y-m-d', strtotime($to));
        $table_vessels = $wpdb->prefix . 'qlslts_tau_ca';

        // FIX #6: Điều kiện lọc ngày đặt đúng trong WHERE thay vì trong LEFT JOIN
        // Bản gốc: AND DATE(m_time.meta_value) BETWEEN nằm trong LEFT JOIN → không lọc được
        $sql = $wpdb->prepare("
            SELECT
                v.so_dang_ky,
                v.chu_tau,
                v.thoi_han_den,
                v.chieu_dai_tau,
                MAX(m_time.meta_value) AS ngay_cap_gan_nhat
            FROM $table_vessels v
            LEFT JOIN {$wpdb->postmeta} m_sdk
                ON m_sdk.meta_value = v.so_dang_ky
               AND m_sdk.meta_key   = '_nk_so_dang_ky'
            LEFT JOIN {$wpdb->postmeta} m_time
                ON m_time.post_id  = m_sdk.post_id
               AND m_time.meta_key = '_nk_thoi_gian_cap'
            WHERE (
                m_time.meta_value IS NULL
                OR DATE(m_time.meta_value) BETWEEN %s AND %s
            )
            GROUP BY v.so_dang_ky, v.chu_tau, v.thoi_han_den, v.chieu_dai_tau
            ORDER BY v.so_dang_ky ASC
        ", $from_clean, $to_clean);

        return $wpdb->get_results($sql, ARRAY_A) ?: [];
    }
}