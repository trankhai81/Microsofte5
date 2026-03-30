<?php
/**
 * Class hiển thị trang Thống kê & Báo cáo tổng hợp
 * Sửa: Key dữ liệu sai, đường dẫn SimpleXLSXGen, tổng footer, nonce, sanitize
 */
if ( ! defined('ABSPATH') ) exit;

class QLSLTS_Reports {

    private static $instance = null;

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // VÔ HIỆU HÓA: Menu đã được đăng ký tập trung tại class-qlslts-admin.php
        // add_action('admin_menu', [$this, 'add_menu'], 99);

        if ( is_admin() && isset($_GET['page']) && $_GET['page'] === 'qlslts-reports' && isset($_GET['action']) ) {
            add_action('admin_init', function() {
                // Bảo vệ: Không can thiệp vào luồng export_excel19
                if ( isset($_REQUEST['action']) && $_REQUEST['action'] === 'export_excel19' ) {
                    return;
                }

                // FIX #5: Sanitize $from/$to trước khi dùng
                $from   = isset($_GET['from']) ? sanitize_text_field($_GET['from']) : date('Y-m-01');
                $to     = isset($_GET['to'])   ? sanitize_text_field($_GET['to'])   : date('Y-m-d');
                $action = sanitize_text_field($_GET['action']);

                // FIX #4: Kiểm tra nonce cho tất cả hành động export
                if ( in_array($action, ['export_excel', 'export_tau_excel', 'export_logbook']) ) {
                    if ( ! isset($_GET['_wpnonce']) || ! wp_verify_nonce($_GET['_wpnonce'], 'qlslts_reports_export') ) {
                        wp_die('Yêu cầu không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.');
                    }
                }

                if ( $action === 'export_excel' ) {
                    $this->export_san_luong_to_excel($from, $to);
                } elseif ( $action === 'export_tau_excel' ) {
                    $this->export_tau_to_excel($from, $to);
                } elseif ( $action === 'export_logbook' ) {
                    if ( class_exists( 'QLSLTS_Logbook_Export' ) ) {
                        $exporter = new QLSLTS_Logbook_Export();
                        $exporter->handle_export($from, $to);
                    }
                }
            });
        }
    }

    // =========================================================================
    // RENDER TRANG THỐNG KÊ
    // =========================================================================

    public function render_page() {
        // FIX #5: Sanitize tham số đầu vào
        $from = isset($_GET['from']) ? sanitize_text_field($_GET['from']) : date('Y-m-01');
        $to   = isset($_GET['to'])   ? sanitize_text_field($_GET['to'])   : date('Y-m-d');

        // Lấy dữ liệu từ Nhật ký
        $data_tau       = QLSLTS_Reports_Query::get_luot_cap_roi_tu_nhat_ky($from, $to);
        $by_tau         = $data_tau['by_vessel']      ?? [];
        $tong           = $data_tau['tong_hop']       ?? [];
        $nhom_chieu_dai = $data_tau['nhom_chieu_dai'] ?? [];

        // Lấy dữ liệu sản lượng chi tiết
        $stats_loai_tau = QLSLTS_Reports_Query::get_detailed_production_by_vessel($from, $to);

        // FIX #4: Tạo nonce cho các link export
        $export_nonce       = wp_create_nonce('qlslts_reports_export');
        $export_tau_url     = wp_nonce_url(
            add_query_arg(['action' => 'export_tau_excel',  'from' => $from, 'to' => $to]),
            'qlslts_reports_export'
        );
        $export_sl_url      = wp_nonce_url(
            add_query_arg(['action' => 'export_excel',      'from' => $from, 'to' => $to]),
            'qlslts_reports_export'
        );
        $export_logbook_url = wp_nonce_url(
            add_query_arg(['action' => 'export_logbook',    'from' => $from, 'to' => $to]),
            'qlslts_reports_export'
        );

        // Tính tổng sản lượng để hiển thị footer đúng
        $grand_sl_bc = 0;
        $grand_sl_tt = 0;
        if ( ! empty($stats_loai_tau) ) {
            foreach ( $stats_loai_tau as $r ) {
                $grand_sl_bc += floatval($r['sl_bc']);
                $grand_sl_tt += floatval($r['sl_tt']);
            }
        }
        ?>
        <div class="wrap">
            <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
            <style>
                .dataTables_wrapper { margin-top: 20px; }
                #table-tau_wrapper,
                #table-san-luong_wrapper { background: #fff; padding: 15px; border: 1px solid #ccd0d4; border-radius: 4px; }
                table tfoot tr { background-color: #dcdcde !important; border-top: 2px solid #32373c !important; }
                table tfoot td { font-size: 1.1em !important; font-weight: bold !important; padding: 12px 8px !important; color: #000 !important; }
                @media print {
                    #adminmenumain, #adminmenuback, #wpadminbar, #wpfooter,
                    .no-print, .update-nag,
                    .dataTables_length, .dataTables_filter, .dataTables_paginate, .dataTables_info {
                        display: none !important;
                    }
                    #wpcontent { margin-left: 0 !important; padding-top: 0 !important; }
                    table { width: 100% !important; border-collapse: collapse !important; border: 1px solid #000 !important; }
                    table th, table td { border: 1px solid #000 !important; padding: 8px !important; }
                    .wrap { background: #fff !important; }
                }
                .qlslts-group-summary-table { max-width: 800px; margin-bottom: 30px; background: #fff; border: 1px solid #ccd0d4; border-radius: 4px; padding: 15px; }
            </style>

            <h1>📊 Thống kê & Báo cáo Tổng hợp</h1>

            <!-- Thanh công cụ export -->
            <div class="no-print" style="margin:20px 0; padding:20px; background:#fff; border:1px solid #ccd0d4; border-radius:4px; display:flex; gap:20px; align-items:flex-start;">
                <div style="flex:1; border-right:1px solid #eee; padding-right:20px;">
                    <h3>1. Thống kê Lượt Tàu</h3>
                    <a href="<?php echo esc_url($export_tau_url); ?>" class="button button-primary">📥 Xuất Excel Lượt Tàu</a>
                </div>
                <div style="flex:1; border-right:1px solid #eee; padding-right:20px;">
                    <h3>2. Thống kê Sản lượng</h3>
                    <a href="<?php echo esc_url($export_sl_url); ?>" class="button button-primary">📥 Xuất Excel Sản Lượng</a>
                </div>
                <div style="flex:1;">
                    <h3>3. Sổ sản lượng bốc dỡ</h3>
                    <a href="<?php echo esc_url($export_logbook_url); ?>" class="button" style="background:#0073aa; color:#fff;">📥 Xuất Sổ bốc dỡ (Mẫu chuẩn)</a>
                </div>
            </div>

            <!-- Bộ lọc thời gian -->
            <form method="get" class="no-print" style="margin-bottom:30px; background:#f0f0f1; padding:15px; border-radius:4px;">
                <input type="hidden" name="page" value="qlslts-reports">
                <strong>Khoảng thời gian:</strong>
                Từ <input type="date" name="from" value="<?php echo esc_attr($from); ?>">
                đến <input type="date" name="to" value="<?php echo esc_attr($to); ?>">
                <button class="button">Cập nhật kết quả</button>
            </form>

            <!-- Bảng 1: Tổng hợp theo nhóm chiều dài -->
            <?php if ( ! empty($nhom_chieu_dai) ) : ?>
                <div class="qlslts-group-summary-table">
                    <h3 style="margin-top:0;">1. Tổng hợp theo nhóm chiều dài tàu</h3>
                    <table class="wp-list-table widefat fixed striped">
                        <thead>
                            <tr>
                                <th style="font-weight:bold; background:#f0f0f0;">Nhóm chiều dài</th>
                                <th style="font-weight:bold; background:#f0f0f0; text-align:center;">Tổng lượt cập</th>
                                <th style="font-weight:bold; background:#f0f0f0; text-align:center;">Có sản lượng</th>
                                <th style="font-weight:bold; background:#f0f0f0; text-align:center;">Tổng lượt rời</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ( $nhom_chieu_dai as $label => $vals ) : ?>
                                <tr>
                                    <td><strong><?php echo esc_html($label); ?></strong></td>
                                    <td style="text-align:center;"><?php echo number_format($vals['cap']); ?></td>
                                    <td style="text-align:center; color:#2271b1; font-weight:bold;"><?php echo number_format($vals['co_sl']); ?></td>
                                    <td style="text-align:center;"><?php echo number_format($vals['roi']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <!-- Bảng 2: Thống kê lượt theo tàu -->
            <h2>2. Thống kê lượt theo TÀU</h2>
            <table id="table-tau" class="display widefat striped">
                <thead>
                    <tr>
                        <th style="font-weight:bold;">Số đăng ký</th>
                        <th style="font-weight:bold;">Nhóm chiều dài</th>
                        <th style="text-align:center; font-weight:bold;">Tổng lượt CẬP</th>
                        <th style="text-align:center; font-weight:bold; color:#2271b1;">Cập CÓ sản lượng</th>
                        <th style="text-align:center; font-weight:bold; color:#d63638;">Cập KHÔNG sản lượng</th>
                        <th style="text-align:center; font-weight:bold;">Tổng lượt RỜI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ( ! empty($by_tau) ) : ?>
                        <?php foreach ( $by_tau as $row ) : ?>
                            <tr>
                                <td><strong><?php echo esc_html($row['so_dang_ky']); ?></strong></td>
                                <td style="font-style:italic; color:#666;"><?php echo esc_html($row['nhom'] ?? '---'); ?></td>
                                <td style="text-align:center; font-weight:bold;"><?php echo (int)($row['tong_cap']  ?? 0); ?></td>
                                <td style="text-align:center; color:#2271b1;"><?php echo (int)($row['co_sl']      ?? 0); ?></td>
                                <td style="text-align:center; color:#d63638;"><?php echo (int)($row['khong_sl']   ?? 0); ?></td>
                                <td style="text-align:center;"><?php echo (int)($row['luot_roi'] ?? 0); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2" style="text-transform:uppercase; text-align:center;">TỔNG CỘNG HỆ THỐNG</td>
                        <td style="text-align:center;"><?php echo number_format($tong['tong_cap']        ?? 0); ?></td>
                        <td style="text-align:center; color:#2271b1;"><?php echo number_format($tong['tong_co_sl']     ?? 0); ?></td>
                        <td style="text-align:center; color:#d63638;"><?php echo number_format($tong['tong_khong_sl']  ?? 0); ?></td>
                        <td style="text-align:center;"><?php echo number_format($tong['tong_roi']        ?? 0); ?></td>
                    </tr>
                </tfoot>
            </table>

            <hr style="margin:50px 0 30px;" class="no-print">

            <!-- Bảng 3: Sản lượng chi tiết theo tàu & loài -->
            <h2>📊 3. Thống kê Sản lượng chi tiết theo Tàu & Loài thủy sản</h2>
            <table id="table-san-luong" class="display widefat striped">
                <thead>
                    <tr>
                        <th style="font-weight:bold;">Số đăng ký tàu</th>
                        <th style="font-weight:bold;">Nhóm chiều dài</th>
                        <th style="font-weight:bold;">Tên loài thủy sản</th>
                        <th style="font-weight:bold; text-align:right;">Sản lượng báo cáo (kg)</th>
                        <th style="font-weight:bold; text-align:right; color:#2271b1;">Sản lượng thực tế (kg)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ( ! empty($stats_loai_tau) ) : ?>
                        <?php foreach ( $stats_loai_tau as $row ) : ?>
                            <tr>
                                <td><strong><?php echo esc_html($row['so_dang_ky']); ?></strong></td>
                                <td style="font-style:italic; color:#666;"><?php echo esc_html($row['nhom'] ?? '---'); ?></td>
                                <td><?php echo esc_html($row['ten_loai']); ?></td>
                                <td style="text-align:right;"><?php echo number_format(floatval($row['sl_bc']), 2); ?></td>
                                <td style="text-align:right; font-weight:bold; color:#2271b1;"><?php echo number_format(floatval($row['sl_tt']), 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" style="text-align:center; text-transform:uppercase;">TỔNG CỘNG SẢN LƯỢNG TOÀN CẢNG</td>
                        <!-- FIX #2: Tổng thực tế thay vì hardcode 0 -->
                        <td style="text-align:right;"><?php echo number_format($grand_sl_bc, 2); ?></td>
                        <td style="text-align:right; color:#d63638;"><?php echo number_format($grand_sl_tt, 2); ?></td>
                    </tr>
                </tfoot>
            </table>

            <!-- FIX #6: Dùng jQuery đã có sẵn của WordPress, không load lại từ CDN ngoài -->
            <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
            <script>
                jQuery(document).ready(function($) {
                    var v_lang = {
                        "sLengthMenu":  "Xem _MENU_ dòng",
                        "sZeroRecords": "Không tìm thấy dữ liệu",
                        "sInfo":        "Đang xem _START_ đến _END_ trong _TOTAL_ dòng",
                        "sSearch":      "Tìm nhanh:",
                        "oPaginate":    { "sNext": "Tiếp", "sPrevious": "Lùi" }
                    };

                    var calcTotal = function(api, colIdx) {
                        return api.column(colIdx, { filter: 'applied' }).data().reduce(function(a, b) {
                            return (parseFloat(a) || 0) + (parseFloat(b.toString().replace(/,/g, '')) || 0);
                        }, 0);
                    };

                    $('#table-tau').DataTable({
                        language:        v_lang,
                        pageLength:      10,
                        order:           [[2, 'desc']],
                        footerCallback:  function() {
                            var api = this.api();
                            $(api.column(2).footer()).html(calcTotal(api, 2));
                            $(api.column(3).footer()).html(calcTotal(api, 3));
                            $(api.column(4).footer()).html(calcTotal(api, 4));
                            $(api.column(5).footer()).html(calcTotal(api, 5));
                        }
                    });

                    $('#table-san-luong').DataTable({
                        language:       v_lang,
                        pageLength:     10,
                        order:          [[0, 'asc']],
                        footerCallback: function() {
                            var api  = this.api();
                            var t_bc = calcTotal(api, 3);
                            var t_tt = calcTotal(api, 4);
                            $(api.column(3).footer()).html(t_bc.toLocaleString('en-US', { minimumFractionDigits: 2 }));
                            $(api.column(4).footer()).html(t_tt.toLocaleString('en-US', { minimumFractionDigits: 2 }));
                        }
                    });
                });
            </script>
        </div>
        <?php
    }

    // =========================================================================
    // EXPORT: LƯỢT TÀU
    // =========================================================================

    /**
     * FIX #1: Dùng đúng key $data_tau['by_vessel'] thay vì 'chi_tiet'.
     * FIX #3: Dùng QLSLTS_PLUGIN_DIR thay vì plugin_dir_path(__FILE__) để đúng đường dẫn.
     */
    private function export_tau_to_excel($from, $to) {
        if (ob_get_length()) ob_end_clean();

        // FIX #3: Đường dẫn đúng đến SimpleXLSXGen
        if ( ! class_exists('Shuchkin\SimpleXLSXGen') ) {
            require_once QLSLTS_PLUGIN_DIR . 'includes/SimpleXLSXGen.php';
        }

        $data_tau = QLSLTS_Reports_Query::get_luot_cap_roi_tu_nhat_ky($from, $to);

        // FIX #1: Dùng 'by_vessel' — đây mới là mảng chứa tong_cap/co_sl/khong_sl/luot_roi
        $by_vessel = $data_tau['by_vessel'] ?? [];
        $tong      = $data_tau['tong_hop']  ?? [];

        $s_h = '<style border="1" bgcolor="#d6dce5" text-align="center" vertical-align="middle"><b>';
        $s_b = '<style border="1">';
        $s_c = '<style border="1" text-align="center">';

        $rows   = [];
        $rows[] = [
            $s_h . 'Số đăng ký</b></style>',
            $s_h . 'Nhóm chiều dài</b></style>',
            $s_h . 'Tổng lượt CẬP</b></style>',
            $s_h . 'Cập CÓ sản lượng</b></style>',
            $s_h . 'Cập KHÔNG sản lượng</b></style>',
            $s_h . 'Tổng lượt RỜI</b></style>',
        ];

        if ( ! empty($by_vessel) ) {
            foreach ( $by_vessel as $row ) {
                $rows[] = [
                    $s_b . esc_html($row['so_dang_ky'])   . '</style>',
                    $s_b . esc_html($row['nhom'] ?? '')   . '</style>',
                    $s_c . (int)($row['tong_cap']  ?? 0)  . '</style>',
                    $s_c . (int)($row['co_sl']     ?? 0)  . '</style>',
                    $s_c . (int)($row['khong_sl']  ?? 0)  . '</style>',
                    $s_c . (int)($row['luot_roi']  ?? 0)  . '</style>',
                ];
            }
        }

        $s_tot = '<style border="1" bgcolor="#fff8e1" text-align="center"><b>';
        $rows[] = [
            $s_tot . 'TỔNG CỘNG HỆ THỐNG</b></style>',
            $s_tot . '</b></style>',
            $s_tot . ($tong['tong_cap']       ?? 0) . '</b></style>',
            $s_tot . ($tong['tong_co_sl']     ?? 0) . '</b></style>',
            $s_tot . ($tong['tong_khong_sl']  ?? 0) . '</b></style>',
            $s_tot . ($tong['tong_roi']       ?? 0) . '</b></style>',
        ];

        \Shuchkin\SimpleXLSXGen::fromArray($rows)
            ->setDefaultFont('Times New Roman')
            ->downloadAs('bao-cao-luot-tau-' . $from . '-den-' . $to . '.xlsx');
        exit;
    }

    // =========================================================================
    // EXPORT: SẢN LƯỢNG CHI TIẾT
    // =========================================================================

    /**
     * FIX #3: Dùng QLSLTS_PLUGIN_DIR thay vì plugin_dir_path(__FILE__).
     */
    private function export_san_luong_to_excel($from, $to) {
        if (ob_get_length()) ob_end_clean();

        // FIX #3: Đường dẫn đúng đến SimpleXLSXGen
        if ( ! class_exists('Shuchkin\SimpleXLSXGen') ) {
            require_once QLSLTS_PLUGIN_DIR . 'includes/SimpleXLSXGen.php';
        }

        $stats = QLSLTS_Reports_Query::get_detailed_production_by_vessel($from, $to);

        $s_h = '<style border="1" bgcolor="#d6dce5" text-align="center" vertical-align="middle"><b>';
        $s_b = '<style border="1">';
        $s_r = '<style border="1" text-align="right">';

        $rows   = [];
        $rows[] = [
            $s_h . 'Số đăng ký tàu</b></style>',
            $s_h . 'Nhóm chiều dài</b></style>',
            $s_h . 'Tên loài thủy sản</b></style>',
            $s_h . 'Sản lượng báo cáo (kg)</b></style>',
            $s_h . 'Sản lượng thực tế (kg)</b></style>',
        ];

        $t_bc = 0;
        $t_tt = 0;

        if ( ! empty($stats) ) {
            foreach ( $stats as $row ) {
                $sl_bc  = floatval($row['sl_bc'] ?? 0);
                $sl_tt  = floatval($row['sl_tt'] ?? 0);
                $t_bc  += $sl_bc;
                $t_tt  += $sl_tt;

                $rows[] = [
                    $s_b . esc_html($row['so_dang_ky'])            . '</style>',
                    $s_b . esc_html($row['nhom'] ?? '')            . '</style>',
                    $s_b . esc_html($row['ten_loai'])              . '</style>',
                    $s_r . number_format($sl_bc, 2, '.', ',')      . '</style>',
                    $s_r . number_format($sl_tt, 2, '.', ',')      . '</style>',
                ];
            }
        }

        $s_tot = '<style border="1" bgcolor="#fff8e1" text-align="right"><b>';
        $rows[] = [
            '<style border="1" bgcolor="#fff8e1" text-align="center"><b>TỔNG CỘNG SẢN LƯỢNG</b></style>',
            '<style border="1" bgcolor="#fff8e1"></style>',
            '<style border="1" bgcolor="#fff8e1"></style>',
            $s_tot . number_format($t_bc, 2, '.', ',') . '</b></style>',
            $s_tot . number_format($t_tt, 2, '.', ',') . '</b></style>',
        ];

        \Shuchkin\SimpleXLSXGen::fromArray($rows)
            ->setDefaultFont('Times New Roman')
            ->downloadAs('bao-cao-san-luong-chi-tiet-' . $from . '-den-' . $to . '.xlsx');
        exit;
    }
}