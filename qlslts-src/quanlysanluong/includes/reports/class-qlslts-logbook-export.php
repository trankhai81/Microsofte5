<?php
if ( ! defined('ABSPATH') ) exit;
use Shuchkin\SimpleXLSXGen;

class QLSLTS_Logbook_Export {

    public function handle_export($from, $to) {

        // =====================================================================
        // 1. VALIDATE THAM SỐ ĐẦU VÀO
        // FIX #5: Kiểm tra $from/$to hợp lệ trước khi xử lý
        // =====================================================================
        if ( empty($from) || empty($to) || ! strtotime($from) || ! strtotime($to) ) {
            wp_die('Tham số ngày tháng không hợp lệ. Vui lòng kiểm tra lại.');
        }

        // Dọn sạch bộ nhớ đệm để đảm bảo file xuất ra sạch hoàn toàn
        while ( ob_get_level() ) {
            ob_end_clean();
        }

        // =====================================================================
        // 2. LẤY DỮ LIỆU
        // FIX #1: Kiểm tra class tồn tại và đảm bảo kết quả luôn là mảng
        // =====================================================================
        if ( ! class_exists('QLSLTS_Logbook_Query') ) {
            wp_die('Lỗi hệ thống: Không tìm thấy lớp QLSLTS_Logbook_Query.');
        }

        $species  = QLSLTS_Logbook_Query::get_species_columns()      ?: [];
        $data     = QLSLTS_Logbook_Query::get_all_landing_data($from, $to) ?: [];
        $filename = "So_san_luong_"
            . str_replace('/', '-', $from)
            . "_den_"
            . str_replace('/', '-', $to)
            . ".xlsx";

        // =====================================================================
        // 3. TẠO HEADER
        // FIX #6: Dùng đúng cú pháp <style> của SimpleXLSXGen thay vì <b><center>
        // =====================================================================
        $rows = [];

        // Dòng 1: Tiêu đề nhóm cột
        $h1 = [
            'TT', 'Ngày cập', 'Chủ tàu/Thuyền trưởng',
            'Số đăng ký', 'Lmax', 'Giấy phép', '',
        ];
        // Dòng 2: Tiêu đề chi tiết
        $h2 = ['', '', '', '', '', 'Số GP', 'Hết hạn'];

        foreach ( $species as $sp ) {
            $h1[] = $sp['name'];
            $h1[] = '';           // Ô trống giả lập merge ngang
            $h2[] = 'Dự kiến';
            $h2[] = 'Thực tế';
        }

        // Thêm các cột tổng cộng và thông tin cuối
        $h1 = array_merge($h1, ['Tổng cộng', '', 'Loài nguy cấp', 'Số biên nhận', 'Số NKKT']);
        $h2 = array_merge($h2, ['Dự kiến', 'Thực tế', '', '', '']);

        // FIX #6: Áp dụng đúng cú pháp style của SimpleXLSXGen cho header
        $style_h = '<style border="1" bgcolor="#d6dce5" text-align="center" vertical-align="middle"><b>';
        $rows[]  = array_map(
            fn($v) => $v !== '' ? $style_h . $v . '</b></style>' : '<style border="1" bgcolor="#d6dce5"></style>',
            $h1
        );
        $rows[]  = array_map(
            fn($v) => $v !== '' ? $style_h . $v . '</b></style>' : '<style border="1" bgcolor="#d6dce5"></style>',
            $h2
        );

        // =====================================================================
        // 4. DUYỆT DỮ LIỆU
        // =====================================================================
        $current_date = '';
        $stt          = 1;   // Đánh số thứ tự theo từng ngày (reset mỗi ngày)
        $cum_ships    = 0;   // Luỹ kế số tàu toàn kỳ
        $cum_weight   = 0;   // Luỹ kế sản lượng toàn kỳ
        $day_ships    = 0;   // Số tàu trong ngày
        $day_weight   = 0;   // Sản lượng trong ngày

        // Style ô dữ liệu thường
        $s_cell   = '<style border="1" vertical-align="middle">';
        $s_center = '<style border="1" text-align="center" vertical-align="middle">';
        $s_bold   = '<style border="1" text-align="center" vertical-align="middle"><b>';

        foreach ( $data as $row ) {
            $item_date = date('d/m/Y', strtotime($row['ngay_cap']));

            // In tổng kết ngày cũ trước khi chuyển sang ngày mới
            if ( $current_date !== '' && $current_date !== $item_date ) {
                $this->print_summary_rows(
                    $rows, $current_date,
                    $day_ships, $day_weight,
                    $cum_ships, $cum_weight
                );
                $day_ships  = 0;
                $day_weight = 0;
                $stt        = 1; // Reset STT theo từng ngày
            }

            // In dòng tiêu đề ngày mới
            if ( $current_date !== $item_date ) {
                $rows[] = [
                    '<style border="1" bgcolor="#fff8e1"><b>📅 Ngày: ' . $item_date . '</b></style>',
                ];
            }
            $current_date = $item_date;

            // FIX #2: Đảm bảo $row['san_luong'] luôn là mảng trước khi foreach
            $san_luong_list = isset($row['san_luong']) && is_array($row['san_luong'])
                ? $row['san_luong']
                : [];

            // Xây dựng dòng dữ liệu
            $r   = [];
            $r[] = $s_center . $stt++;
            $r[] = $s_center . $item_date;
            $r[] = $s_cell   . ($row['chu_tau']      ?? '');
            $r[] = $s_bold   . ($row['so_dang_ky']   ?? '');
            $r[] = $s_center . ($row['chieu_dai']     ?? '');
            $r[] = $s_cell   . ($row['so_giay_phep']  ?? '');
            $r[] = $s_center . ($row['ngay_het_han']  ?? '');

            $row_total_dk = 0;
            $row_total_tt = 0;

            foreach ( $species as $sp ) {
                $dk = 0;
                $tt = 0;
                foreach ( $san_luong_list as $sl ) {
                    if ( ($sl['ten_loai'] ?? '') === $sp['name'] ) {
                        $dk = floatval($sl['sl_khai_bao'] ?? 0);
                        $tt = floatval($sl['sl_giam_sat'] ?? 0);
                        break;
                    }
                }
                // Nếu giá trị bằng 0 thì để trống cho dễ đọc
                $r[] = $s_center . ( $dk > 0 ? $dk : '' );
                $r[] = $s_center . ( $tt > 0 ? $tt : '' );
                $row_total_dk += $dk;
                $row_total_tt += $tt;
            }

            // Cột tổng cộng: in đậm + màu nổi bật nếu có giá trị
            $r[] = $row_total_dk > 0
                ? '<style border="1" text-align="center" vertical-align="middle"><b>' . $row_total_dk . '</b></style>'
                : $s_center;
            $r[] = $row_total_tt > 0
                ? '<style border="1" text-align="center" vertical-align="middle"><b>' . $row_total_tt . '</b></style>'
                : $s_center;

            $r[] = $s_cell . ( $row['loai_nguy_cap'] ?? '' );
            $r[] = $s_cell . ( $row['so_bien_nhan']  ?? '' );
            $r[] = $s_cell . ( $row['so_nkkt']        ?? '' );

            $rows[] = $r;

            // Cộng dồn luỹ kế
            $day_ships++;
            $cum_ships++;
            $day_weight += $row_total_tt;
            $cum_weight += $row_total_tt;
        }

        // FIX #4: Chỉ in tổng kết ngày cuối khi $data không rỗng VÀ $current_date hợp lệ
        if ( ! empty($data) && ! empty($current_date) ) {
            $this->print_summary_rows(
                $rows, $current_date,
                $day_ships, $day_weight,
                $cum_ships, $cum_weight
            );
        }

        // Thông báo nếu không có dữ liệu
        if ( empty($data) ) {
            $rows[] = [
                '<style text-align="center" border="1">Không có dữ liệu trong khoảng thời gian từ '
                . date('d/m/Y', strtotime($from))
                . ' đến '
                . date('d/m/Y', strtotime($to))
                . '</style>',
            ];
        }

        // =====================================================================
        // 5. XUẤT FILE
        // =====================================================================
        SimpleXLSXGen::fromArray($rows)
            ->setDefaultFont('Times New Roman')
            ->setDefaultFontSize(12)
            ->downloadAs($filename);
        exit;
    }

    // =========================================================================
    // HELPER: IN DÒNG TỔNG KẾT NGÀY VÀO MẢNG EXCEL
    // =========================================================================

    private function print_summary_rows(&$rows, $date, $d_ships, $d_w, $c_ships, $c_w) {
        // Style: Nền vàng nhạt + in đậm nghiêng + viền
        $s = '<style border="1" bgcolor="#fdf6ec" color="#856404" vertical-align="middle"><b><i>';

        $rows[] = [ $s . '📊 Số tàu cập cảng trong ngày: ' . $d_ships . '</i></b></style>' ];
        $rows[] = [ $s . '- Sản lượng bốc dỡ trong ngày (Tổng thực tế): ' . number_format($d_w, 2) . ' kg</i></b></style>' ];
        $rows[] = [ $s . '- Luỹ kế số tàu cập cảng đến ngày ' . $date . ': ' . $c_ships . '</i></b></style>' ];
        $rows[] = [ $s . '- Luỹ kế sản lượng bốc dỡ đến ngày ' . $date . ': ' . number_format($c_w, 2) . ' kg</i></b></style>' ];

        // Dòng trống ngăn cách giữa các ngày
        $rows[] = [];
    }
}