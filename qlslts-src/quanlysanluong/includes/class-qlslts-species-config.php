<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Class QLSLTS_Species_Config
 * Phiên bản chuẩn hóa theo file fish_2026.csv
 *
 * Sửa lỗi:
 *  - FIX #1: Kiểm tra $_FILES['error'] và is_uploaded_file() trong handle_import().
 *  - FIX #2: Tách handle_export() sang hook admin_init để tránh gọi header() sau HTML.
 *  - FIX #3: Kiểm tra extension file CSV trước khi xử lý import.
 *  - FIX #4: Kiểm tra is_array() cho $_POST['species'] trong handle_save().
 */
class QLSLTS_Species_Config {

    public function __construct() {
        // FIX #2: Đăng ký export sớm trong admin_init để header() chạy trước HTML
        add_action('admin_init', array($this, 'maybe_handle_export'));
    }

    // =========================================================================
    // FIX #2: Export được xử lý ở admin_init — trước khi bất kỳ HTML nào được render
    // Bản gốc gọi handle_export() từ render_page() → header() bị gọi sau HTML output
    // =========================================================================

    public function maybe_handle_export() {
        // Chỉ chạy khi đang ở đúng trang cấu hình loài
        if ( ! isset($_POST['submit_export']) ) return;
        if ( ! isset($_GET['page']) || $_GET['page'] !== 'qlslts-species-config' ) return;
        if ( ! current_user_can('manage_options') ) return;
        if ( ! check_admin_referer('qlslts_export_species', 'export_nonce') ) return;

        $this->handle_export();
        // handle_export() gọi exit nên code không chạy tiếp
    }

    // =========================================================================
    // RENDER TRANG
    // =========================================================================

    public function render_page() {
        if ( ! current_user_can('manage_options') ) wp_die('Không có quyền.');
        wp_enqueue_media();

        // 1. Lưu thủ công
        if ( isset($_POST['submit_species']) && check_admin_referer('qlslts_save_species', 'species_nonce') ) {
            $this->handle_save();
        }

        // 2. Import từ CSV
        if ( isset($_POST['submit_import']) && check_admin_referer('qlslts_import_species', 'import_nonce') ) {
            $this->handle_import();
        }

        // FIX #2: Export đã được xử lý ở admin_init, không cần gọi ở đây nữa

        $current_data = get_option('qlslts_species_config', array());
        include QLSLTS_PLUGIN_DIR . 'templates/species-config-form.php';
    }

    // =========================================================================
    // LƯU THỦ CÔNG
    // =========================================================================

    /**
     * FIX #4: Kiểm tra is_array() cho $_POST['species'] trước khi foreach.
     * Bản gốc không kiểm tra → PHP Warning nếu POST gửi giá trị không phải array.
     */
    private function handle_save() {
        // FIX #4: Đảm bảo $input luôn là array
        $raw   = isset($_POST['species']) ? $_POST['species'] : array();
        $input = is_array($raw) ? $raw : array();

        $data = array();
        foreach ( $input as $item ) {
            $name = sanitize_text_field($item['name'] ?? '');
            if ( ! empty($name) ) {
                $data[] = array(
                    'name'            => $name,
                    'scientific_name' => sanitize_text_field($item['scientific_name'] ?? ''),
                    'image'           => esc_url_raw($item['image']      ?? ''),
                    'tcts_code'       => sanitize_text_field($item['tcts_code']       ?? ''),
                    'code'            => sanitize_text_field($item['code']            ?? ''),
                );
            }
        }

        update_option('qlslts_species_config', $data);
        echo '<div class="updated"><p>✅ Đã lưu danh mục thành công.</p></div>';
    }

    // =========================================================================
    // IMPORT TỪ CSV
    // =========================================================================

    /**
     * FIX #1: Kiểm tra $_FILES['error'] và is_uploaded_file() đầy đủ.
     * Bản gốc chỉ kiểm tra tmp_name không rỗng → bỏ sót các lỗi upload khác.
     *
     * FIX #3: Kiểm tra extension file trước khi xử lý.
     * Bản gốc không kiểm tra → user có thể upload file bất kỳ.
     */
    private function handle_import() {
        $upload = isset($_FILES['species_csv']) ? $_FILES['species_csv'] : array();

        // FIX #1: Kiểm tra đầy đủ lỗi upload
        if (
            empty($upload['tmp_name'])
            || ( $upload['error'] ?? UPLOAD_ERR_NO_FILE ) !== UPLOAD_ERR_OK
            || ! is_uploaded_file($upload['tmp_name'])
        ) {
            echo '<div class="notice notice-error"><p>❌ Lỗi upload file. Vui lòng kiểm tra lại file và thử lại.</p></div>';
            return;
        }

        // FIX #3: Chỉ cho phép file .csv hoặc .txt
        $file_name = sanitize_file_name($upload['name'] ?? '');
        $ext       = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        if ( ! in_array($ext, array('csv', 'txt'), true) ) {
            echo '<div class="notice notice-error"><p>❌ Chỉ chấp nhận file định dạng <strong>.csv</strong>. Vui lòng kiểm tra lại tệp tải lên.</p></div>';
            return;
        }

        $tmp     = $upload['tmp_name'];
        $content = file_get_contents($tmp);
        if ( $content === false ) {
            echo '<div class="notice notice-error"><p>❌ Không thể đọc nội dung file. Vui lòng thử lại.</p></div>';
            return;
        }

        $sep    = ( strpos($content, ';') !== false ) ? ';' : ',';
        $handle = fopen($tmp, 'r');
        if ( ! $handle ) {
            echo '<div class="notice notice-error"><p>❌ Không thể mở file để xử lý.</p></div>';
            return;
        }

        $data = get_option('qlslts_species_config', array());
        fgetcsv($handle, 1000, $sep); // Bỏ qua dòng tiêu đề

        while ( ($row = fgetcsv($handle, 1000, $sep)) !== false ) {
            $row = array_map('trim', $row);

            // Khớp đúng cột từ file fish_2026.csv
            $name_vn  = sanitize_text_field($row[2] ?? ''); // Cột 3: Name Việt Nam
            $img_url  = esc_url_raw($row[1]          ?? ''); // Cột 2: Hình ảnh
            $name_sci = sanitize_text_field($row[3]  ?? ''); // Cột 4: Name khoa học
            $tcts     = sanitize_text_field($row[4]  ?? ''); // Cột 5: TCTS_code
            $internal = sanitize_text_field($row[5]  ?? ''); // Cột 6: code

            if ( empty($name_vn) ) continue;

            $item_new = array(
                'name'            => $name_vn,
                'scientific_name' => $name_sci,
                'image'           => $img_url,
                'tcts_code'       => $tcts,
                'code'            => $internal,
            );

            // Logic cập nhật thông minh: không xóa loài cũ, chỉ cập nhật nếu trùng tên
            $found = false;
            foreach ( $data as $k => $v ) {
                if ( strcasecmp($v['name'], $name_vn) === 0 ) {
                    $data[$k] = $item_new;
                    $found    = true;
                    break;
                }
            }
            if ( ! $found ) $data[] = $item_new;
        }

        fclose($handle);
        update_option('qlslts_species_config', $data);
        echo '<div class="updated"><p>✅ Đã nạp/cập nhật dữ liệu từ file CSV thành công.</p></div>';
    }

    // =========================================================================
    // EXPORT RA CSV
    // =========================================================================

    /**
     * FIX #2: Hàm này được gọi từ maybe_handle_export() ở admin_init,
     * đảm bảo header() chạy trước bất kỳ HTML nào từ WordPress.
     * Bản gốc gọi từ render_page() → headers already sent.
     */
    private function handle_export() {
        // Dọn sạch buffer để tránh ký tự lạ lẫn vào file CSV
        while ( ob_get_level() ) ob_end_clean();

        $data = get_option('qlslts_species_config', array());

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=danh-muc-loai-ca.csv');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');

        // BOM UTF-8 để Excel hiển thị đúng tiếng Việt
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

        // Dòng tiêu đề
        fputcsv($out, array('STT', 'Hình ảnh', 'Name Việt Nam', 'Name khoa học', 'TCTS_code', 'code'), ';');

        // Dữ liệu từng loài
        if ( ! empty($data) ) {
            foreach ( $data as $idx => $i ) {
                fputcsv($out, array(
                    $idx + 1,
                    $i['image']           ?? '',
                    $i['name']            ?? '',
                    $i['scientific_name'] ?? '',
                    $i['tcts_code']       ?? '',
                    $i['code']            ?? '',
                ), ';');
            }
        }

        fclose($out);
        exit;
    }
}