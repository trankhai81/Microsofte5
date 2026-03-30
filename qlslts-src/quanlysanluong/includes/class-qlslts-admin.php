<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Class QLSLTS_Admin
 *
 * Sửa lỗi:
 *  - FIX #1: Khởi tạo $so_tau_chuan fallback trước khi dùng trong save_gsl_metabox().
 *  - FIX #2: Không tước quyền trong grant_gsl_caps_to_admin() — chỉ cấp thêm.
 *  - FIX #3: sanitize_key() cho $_GET['loai_bien_ban'] trong filter_bien_ban_list_query().
 *  - FIX #4: Dùng closure lazy thay vì new QLSLTS_Vessels() trực tiếp trong register_submenus().
 *  - FIX #5: Chuyển wp_reset_postdata() vào đúng bên trong khối if có WP_Query.
 */
class QLSLTS_Admin {

    public function __construct() {
        // GIẤY GHI CHÉP
        add_filter('manage_giay_san_luong_posts_columns',        array($this, 'add_gsl_columns'));
        add_action('manage_giay_san_luong_posts_custom_column',  array($this, 'render_gsl_columns'), 10, 2);
        add_filter('template_include',                           array($this, 'load_gsl_print_template'));
        add_action('add_meta_boxes',                             array($this, 'add_gsl_metabox'));
        add_action('save_post_giay_san_luong',                   array($this, 'save_gsl_metabox'));
        add_filter('post_row_actions',                           array($this, 'hide_row_actions_for_gsl'), 10, 2);
        add_filter('user_has_cap',                               array($this, 'grant_gsl_caps_to_admin'), 10, 3);

        // PHIẾU GIÁM SÁT
        add_action('add_meta_boxes',                                   array($this, 'add_phieu_gs_metabox'));
        add_action('save_post_phieu_giam_sat',                         array($this, 'save_phieu_gs_metabox'));
        add_filter('manage_phieu_giam_sat_posts_columns',              array($this, 'add_action_column_for_phieu'));
        add_action('manage_phieu_giam_sat_posts_custom_column',        array($this, 'render_action_column_for_phieu'), 10, 2);
        add_filter('post_row_actions',                                 array($this, 'hide_row_actions_for_phieu'), 10, 2);

        // BIÊN BẢN IUU
        add_action('add_meta_boxes',                                   array($this, 'add_bien_ban_iuu_metabox'));
        add_action('save_post_bien_ban_iuu',                           array($this, 'save_bien_ban_iuu_metabox'));
        add_filter('manage_bien_ban_iuu_posts_columns',                array($this, 'add_action_column_for_bien_ban'));
        add_action('manage_bien_ban_iuu_posts_custom_column',          array($this, 'render_action_column_for_bien_ban'), 10, 2);
        add_filter('post_row_actions',                                 array($this, 'hide_row_actions_for_bien_ban'), 10, 2);

        // GIAO DIỆN, MENU, STYLES, SCRIPTS
        add_action('admin_head',             array($this, 'admin_styles'));
        add_action('admin_menu',             array($this, 'hide_default_custom_fields'));
        add_action('admin_enqueue_scripts',  array($this, 'admin_enqueue'));
        add_action('admin_menu',             array($this, 'register_submenus'));

        add_filter('parent_file',            array($this, 'fix_menus'), 999);
        add_filter('submenu_file',           array($this, 'fix_highlight_menu_roi_cang'), 999);

        add_action('pre_get_posts',          array($this, 'filter_bien_ban_list_query'));
        add_filter('parse_query',            array($this, 'filter_cap_roi_by_port_in_admin'));
        add_filter('post_type_labels_bien_ban_iuu', array($this, 'update_iuu_dynamic_labels'));
        add_action('pre_get_posts',          array($this, 'limit_posts_to_author_in_admin'));
    }

    // =========================================================================
    // HELPER
    // =========================================================================

    private function get_template_path($file) {
        $path = plugin_dir_path( dirname(__FILE__) ) . 'templates/' . $file;
        return file_exists($path) ? $path : false;
    }

    // =========================================================================
    // GIẤY GHI CHÉP SẢN LƯỢNG
    // =========================================================================

    public function add_gsl_columns($columns) {
        $new = array();
        foreach ( $columns as $key => $label ) {
            $new[$key] = $label;
            if ( $key === 'title' ) {
                $new['qlslts_actions'] = 'Hành động';
            }
        }
        return $new;
    }

    public function render_gsl_columns($column, $post_id) {
        if ( $column !== 'qlslts_actions' ) return;

        $can_edit   = current_user_can('edit_post',   $post_id);
        $can_delete = current_user_can('delete_post', $post_id);
        $view_link  = get_permalink($post_id);
        $edit_link  = $can_edit   ? admin_url('post.php?post=' . $post_id . '&action=edit') : '';
        $trash_link = $can_delete ? wp_nonce_url(admin_url('post.php?post=' . $post_id . '&action=trash'), 'trash-post_' . $post_id) : '';

        echo '<div class="qlslts-action-wrap">';
        echo '<a class="button button-small qlslts-view" href="' . esc_url($view_link) . '" target="_blank"><span class="dashicons dashicons-visibility"></span> Xem</a>';
        if ( $edit_link )  echo '<a class="button button-small qlslts-edit"   href="' . esc_url($edit_link)  . '"><span class="dashicons dashicons-edit"></span> Sửa</a>';
        if ( $trash_link ) echo '<a class="button button-small qlslts-danger" href="' . esc_url($trash_link) . '" onclick="return confirm(\'Xóa giấy này?\');"><span class="dashicons dashicons-trash"></span> Xóa</a>';
        echo '</div>';
    }

    public function hide_row_actions_for_gsl($actions, $post) {
        if ( $post->post_type === 'giay_san_luong' ) return array();
        return $actions;
    }

    public function load_gsl_print_template($template) {
        if ( is_singular('giay_san_luong') ) {
            $custom = plugin_dir_path(__DIR__) . 'templates/print-giay-sang-luong.php';
            if ( file_exists($custom) ) return $custom;
        }
        return $template;
    }

    public function add_gsl_metabox() {
        add_meta_box(
            'qlslts_gsl_edit_box',
            '📝 CHI TIẾT GIẤY GHI CHÉP SẢN LƯỢNG',
            array($this, 'render_gsl_metabox'),
            'giay_san_luong', 'normal', 'high'
        );
        remove_post_type_support('giay_san_luong', 'editor');
    }

    public function render_gsl_metabox($post) {
        wp_nonce_field('save_gsl_data', 'gsl_nonce_field');
        $post_id       = $post->ID;
        $template_path = plugin_dir_path( dirname(__FILE__) ) . 'templates/edit-giay-san-luong.php';
        if ( file_exists($template_path) ) {
            include $template_path;
        } else {
            echo '<div class="notice notice-error"><p>Lỗi: Không tìm thấy file tại: <code>' . esc_html($template_path) . '</code></p></div>';
        }
    }

    /**
     * FIX #1: Khởi tạo $so_tau_chuan fallback ngay từ đầu hàm.
     * Bản gốc chỉ gán $so_tau_chuan bên trong if (isset($_POST['so_hieu_1']))
     * → PHP Notice "Undefined variable" ở Bước 4 nếu không có POST.
     */
    public function save_gsl_metabox($post_id) {
        if ( ! isset($_POST['gsl_nonce_field']) || ! wp_verify_nonce($_POST['gsl_nonce_field'], 'save_gsl_data') ) return;
        if ( defined('DOING_AUTOSAVE') && DOING_AUTOSAVE ) return;
        if ( ! current_user_can('edit_post', $post_id) ) return;

        // FIX #1: Khởi tạo fallback từ DB để Bước 4 luôn có giá trị hợp lệ
        $so_tau_chuan = get_post_meta($post_id, 'so_hieu_1', true) ?: '';

        // BƯỚC 1: Xử lý số hiệu tàu
        if ( isset($_POST['so_hieu_1']) ) {
            $raw_so_hieu  = sanitize_text_field($_POST['so_hieu_1']);
            $clean_so_hieu = trim(str_ireplace(array('GSL:', 'NA-', '-TS'), '', $raw_so_hieu));
            $so_tau_chuan  = 'NA-' . $clean_so_hieu . '-TS';
            update_post_meta($post_id, 'so_hieu_1',   $so_tau_chuan);
            update_post_meta($post_id, 'so_dang_ky',  $so_tau_chuan);
        }

        // BƯỚC 2: Các trường thông tin khác
        $other_fields = array('chu_tau', 'thoi_gian', 'ngay', 'thang', 'nam', 'giam_sat_1', 'giam_sat_2', 'cang_ca_id');
        foreach ( $other_fields as $field ) {
            if ( isset($_POST[$field]) ) {
                update_post_meta($post_id, $field, sanitize_text_field($_POST[$field]));
            }
        }

        // Đồng bộ Taxonomy để hiển thị tên Cảng ở cột Backend
        if ( ! empty($_POST['cang_ca_id']) ) {
            wp_set_object_terms($post_id, intval($_POST['cang_ca_id']), 'cang_ca');
        }

        // BƯỚC 3: Bảng sản lượng (7 cột × 4 dòng)
        for ( $i = 1; $i <= 7; $i++ ) {
            if ( isset($_POST["ten_loai_$i"]) ) {
                update_post_meta($post_id, "ten_loai_$i", sanitize_text_field($_POST["ten_loai_$i"]));
            }
        }
        for ( $r = 1; $r <= 4; $r++ ) {
            for ( $c = 1; $c <= 7; $c++ ) {
                $key = "kl_{$r}_{$c}";
                if ( isset($_POST[$key]) ) {
                    update_post_meta($post_id, $key, sanitize_text_field($_POST[$key]));
                }
            }
        }

        // BƯỚC 4: Cập nhật tiêu đề post
        $d = get_post_meta($post_id, 'ngay',  true);
        $m = get_post_meta($post_id, 'thang', true);
        $y = get_post_meta($post_id, 'nam',   true);
        $ngay_thang_label = ($d && $m && $y) ? "$d/$m/$y" : date('d/m/Y');
        $new_title = 'Giấy ghi chép Sản Lượng tàu ' . $so_tau_chuan . ' – Ngày ' . $ngay_thang_label;

        remove_action('save_post_giay_san_luong', array($this, 'save_gsl_metabox'));
        wp_update_post(array(
            'ID'         => $post_id,
            'post_title' => $new_title,
            'post_name'  => sanitize_title($new_title),
        ));
        add_action('save_post_giay_san_luong', array($this, 'save_gsl_metabox'));
    }

    /**
     * FIX #2: Không tước quyền trong filter user_has_cap.
     * Bản gốc set $allcaps['read_post'] = false → gây conflict với các hook khác.
     * Chỉ cấp thêm quyền khi đủ điều kiện — WordPress tự từ chối nếu không được cấp.
     */
    public function grant_gsl_caps_to_admin($allcaps, $caps, $args) {
        $target_types    = array('giay_san_luong', 'phieu_giam_sat', 'bien_ban_iuu');
        $current_user_id = get_current_user_id();
        if ( ! $current_user_id ) return $allcaps;

        // Cấp quyền hàng loạt (bulk actions) ở trang danh sách
        if ( empty($args[2]) ) {
            global $pagenow;
            $pt = isset($_REQUEST['post_type']) ? sanitize_text_field($_REQUEST['post_type']) : '';
            if ( is_admin() && $pagenow === 'edit.php' && $pt === 'bien_ban_iuu' ) {
                $allcaps["edit_{$pt}s"]    = true;
                $allcaps["delete_{$pt}s"]  = true;
                $allcaps["publish_{$pt}s"] = true;
            }
            return $allcaps;
        }

        // Cấp quyền trên từng bài viết cụ thể
        $post_id = intval($args[2]);
        $post    = get_post($post_id);
        if ( ! $post || ! in_array($post->post_type, $target_types, true) ) {
            return $allcaps;
        }

        $is_admin  = ! empty($allcaps['manage_options']);
        $is_author = ( $post->post_author == $current_user_id );

        if ( $is_admin || $is_author ) {
            $allcaps['read_post']              = true;
            $allcaps['edit_post']              = true;
            $allcaps['delete_post']            = true;
            $allcaps['edit_published_posts']   = true;
            $allcaps['delete_published_posts'] = true;
            if ( $is_admin ) {
                $allcaps['edit_others_posts']   = true;
                $allcaps['delete_others_posts'] = true;
            }

            // Khi dùng capability_type tuỳ chỉnh + map_meta_cap=true, WordPress kiểm tra
            // custom cap (vd: delete_published_bien_ban_iuus) chứ không dùng primitive cap.
            // Cần cấp đúng tên cap để nút Xóa hiện đúng.
            $pt = $post->post_type;
            $allcaps["delete_{$pt}"]              = true;
            $allcaps["delete_published_{$pt}s"]   = true;
            $allcaps["edit_published_{$pt}s"]     = true;
            if ( $is_admin ) {
                $allcaps["delete_others_{$pt}s"]  = true;
                $allcaps["edit_others_{$pt}s"]    = true;
            }
        }
        // FIX #2: Không set false — bỏ phần tước quyền, WordPress tự xử lý từ chối

        return $allcaps;
    }

    // =========================================================================
    // PHIẾU GIÁM SÁT
    // =========================================================================

    public function add_phieu_gs_metabox() {
        add_meta_box('qlslts_phieu_gs_edit', 'Sửa phiếu giám sát', array($this, 'render_phieu_gs_metabox'), 'phieu_giam_sat', 'normal', 'high');
    }

    public function render_phieu_gs_metabox($post) {
        global $wpdb;
        wp_nonce_field('qlslts_save_phieu_gs', 'qlslts_phieu_gs_nonce');

        $thoi_gian_ngay = get_post_meta($post->ID, 'thoi_gian_ngay',      true);
        $nguoi_gs       = get_post_meta($post->ID, 'nguoi_giam_sat',      true);
        $so_dang_ky     = get_post_meta($post->ID, 'so_dang_ky',          true);
        $cong_suat      = get_post_meta($post->ID, 'cong_suat_tau',       true);
        $chieu_dai      = get_post_meta($post->ID, 'chieu_dai_tau',       true);
        $gpkt           = get_post_meta($post->ID, 'giay_phep_khai_thac', true);
        $thoi_han_den   = get_post_meta($post->ID, 'thoi_han_den',        true);
        $chu_tau        = get_post_meta($post->ID, 'chu_tau',             true);
        $sdt            = get_post_meta($post->ID, 'so_dien_thoai',       true);
        $dia_chi        = get_post_meta($post->ID, 'dia_chi',             true);
        $tong_kb        = get_post_meta($post->ID, 'tong_khai_bao',       true);
        $tong_gs        = get_post_meta($post->ID, 'tong_giam_sat',       true);
        $ghi_chu_chung  = get_post_meta($post->ID, 'ghi_chu_chung',       true);

        $species_table = $wpdb->prefix . 'qlslts_san_luong';
        $rows = $wpdb->get_results(
            $wpdb->prepare("SELECT * FROM $species_table WHERE phieu_id = %d ORDER BY id ASC", $post->ID),
            ARRAY_A
        );

        $tpl = $this->get_template_path('edit-phieu-giam-sat-san-luong.php');
        if ( $tpl ) include $tpl;
        else echo '<p>Không tìm thấy template edit-phieu-giam-sat-san-luong.php</p>';
    }

    public function save_phieu_gs_metabox($post_id) {
        global $wpdb;
        if ( ! isset($_POST['qlslts_phieu_gs_nonce']) || ! wp_verify_nonce($_POST['qlslts_phieu_gs_nonce'], 'qlslts_save_phieu_gs') ) return;
        if ( defined('DOING_AUTOSAVE') && DOING_AUTOSAVE ) return;
        if ( ! current_user_can('edit_post', $post_id) ) return;

        $map = array(
            'thoi_gian_ngay'      => 'qlslts_thoi_gian_ngay',
            'thoi_gian_gio_phut'  => 'qlslts_thoi_gian_gio',
            'nguoi_giam_sat'      => 'qlslts_nguoi_gs',
            'so_dang_ky'          => 'qlslts_so_dk',
            'cong_suat_tau'       => 'qlslts_cong_suat',
            'chieu_dai_tau'       => 'qlslts_chieu_dai',
            'giay_phep_khai_thac' => 'qlslts_gpkt',
            'thoi_han_den'        => 'qlslts_thoi_han',
            'chu_tau'             => 'qlslts_chu_tau',
            'so_dien_thoai'       => 'qlslts_sdt',
            'dia_chi'             => 'qlslts_dia_chi',
            'ghi_chu_chung'       => 'qlslts_ghi_chu_chung',
        );

        foreach ( $map as $meta_key => $form_key ) {
            if ( isset($_POST[$form_key]) && $_POST[$form_key] !== '' ) {
                $val = $_POST[$form_key];
                if ( in_array($meta_key, array('cong_suat_tau', 'chieu_dai_tau'), true) ) {
                    $val = floatval($val);
                } elseif ( $meta_key === 'ghi_chu_chung' ) {
                    $val = wp_kses_post($val);
                } else {
                    $val = sanitize_text_field($val);
                }
                update_post_meta($post_id, $meta_key, $val);
            }
        }

        $species_table = $wpdb->prefix . 'qlslts_san_luong';
        $ids       = isset($_POST['qlslts_species_id']) ? (array) $_POST['qlslts_species_id'] : array();
        $ten_loai  = isset($_POST['qlslts_ten_loai'])   ? (array) $_POST['qlslts_ten_loai']   : array();
        $sl_kb     = isset($_POST['qlslts_sl_kb'])      ? (array) $_POST['qlslts_sl_kb']      : array();
        $sl_gs     = isset($_POST['qlslts_sl_gs'])      ? (array) $_POST['qlslts_sl_gs']      : array();
        $ghi_chu   = isset($_POST['qlslts_ghi_chu'])    ? (array) $_POST['qlslts_ghi_chu']    : array();
        $to_delete = isset($_POST['qlslts_delete_row']) ? (array) $_POST['qlslts_delete_row'] : array();
        $sum_kb = 0; $sum_gs = 0;

        for ( $i = 0; $i < count($ids); $i++ ) {
            $row_id = intval($ids[$i]);
            $ten    = isset($ten_loai[$i]) ? sanitize_text_field($ten_loai[$i]) : '';
            $kb     = isset($sl_kb[$i])    ? floatval($sl_kb[$i])               : 0;
            $gs     = isset($sl_gs[$i])    ? floatval($sl_gs[$i])               : 0;
            $note   = isset($ghi_chu[$i])  ? sanitize_text_field($ghi_chu[$i])  : '';

            if ( $row_id > 0 && in_array($row_id, $to_delete) ) {
                $wpdb->delete($species_table, array('id' => $row_id), array('%d'));
                continue;
            }
            if ( $row_id == 0 && $ten === '' && $kb == 0 && $gs == 0 && $note === '' ) continue;

            $sum_kb += $kb; $sum_gs += $gs;

            if ( $row_id > 0 ) {
                $wpdb->update($species_table,
                    array('ten_loai' => $ten, 'sl_khai_bao' => $kb, 'sl_giam_sat' => $gs, 'ghi_chu' => $note),
                    array('id' => $row_id),
                    array('%s','%f','%f','%s'), array('%d')
                );
            } else {
                $wpdb->insert($species_table,
                    array('phieu_id' => $post_id, 'ten_loai' => $ten, 'sl_khai_bao' => $kb, 'sl_giam_sat' => $gs, 'ghi_chu' => $note),
                    array('%d','%s','%f','%f','%s')
                );
            }
        }

        update_post_meta($post_id, 'tong_khai_bao', $sum_kb);
        update_post_meta($post_id, 'tong_giam_sat', $sum_gs);

        $so_tau_moi = isset($_POST['qlslts_so_dk']) && $_POST['qlslts_so_dk'] !== ''
            ? sanitize_text_field($_POST['qlslts_so_dk'])
            : get_post_meta($post_id, 'so_dang_ky', true);

        $ngay_gs = isset($_POST['qlslts_thoi_gian_ngay']) && $_POST['qlslts_thoi_gian_ngay'] !== ''
            ? sanitize_text_field($_POST['qlslts_thoi_gian_ngay'])
            : get_post_meta($post_id, 'thoi_gian_ngay', true);

        if ( $so_tau_moi ) {
            $ngay_label = $ngay_gs ? date('d-m-Y', strtotime($ngay_gs)) : date('d-m-Y');
            remove_action('save_post_phieu_giam_sat', array($this, 'save_phieu_gs_metabox'));
            wp_update_post(array('ID' => $post_id, 'post_title' => 'Phiếu GS tàu ' . $so_tau_moi . ' - ' . $ngay_label));
            add_action('save_post_phieu_giam_sat', array($this, 'save_phieu_gs_metabox'));
        }
    }

    public function add_action_column_for_phieu($columns) {
        $new = array();
        if ( isset($columns['cb']) ) $new['cb'] = $columns['cb'];
        foreach ( $columns as $key => $label ) {
            if ( $key === 'cb' || $key === 'qlslts_actions' ) continue;
            $new[$key] = $label;
            if ( $key === 'title' ) $new['qlslts_actions'] = 'Hành động';
        }
        return $new;
    }

    public function render_action_column_for_phieu($column, $post_id) {
        if ( $column !== 'qlslts_actions' ) return;
        $can_edit   = current_user_can('edit_post',   $post_id);
        $can_delete = current_user_can('delete_post', $post_id);
        $view_link  = get_permalink($post_id);
        $edit_link  = $can_edit   ? get_edit_post_link($post_id) : '';
        $trash_link = $can_delete ? wp_nonce_url(admin_url('post.php?post=' . $post_id . '&action=trash'), 'trash-post_' . $post_id) : '';

        echo '<div class="qlslts-action-wrap">';
        echo '<a class="button button-small qlslts-view" href="' . esc_url($view_link) . '" target="_blank"><span class="dashicons dashicons-visibility"></span> Xem</a>';
        if ( $edit_link )  echo '<a class="button button-small qlslts-edit"   href="' . esc_url($edit_link)  . '"><span class="dashicons dashicons-edit"></span> Sửa</a>';
        if ( $trash_link ) echo '<a class="button button-small qlslts-danger" href="' . esc_url($trash_link) . '" onclick="return confirm(\'Xóa phiếu này?\');"><span class="dashicons dashicons-trash"></span> Xóa</a>';
        echo '</div>';
    }

    public function hide_row_actions_for_phieu($actions, $post) {
        if ( $post->post_type !== 'phieu_giam_sat' ) return $actions;
        return array();
    }

    // =========================================================================
    // BIÊN BẢN IUU
    // =========================================================================

    public function add_bien_ban_iuu_metabox() {
        add_meta_box('qlslts_bien_ban_iuu_edit', 'Thông tin Biên bản', array($this, 'render_bien_ban_iuu_metabox'), 'bien_ban_iuu', 'normal', 'high');
    }

    /**
     * FIX #5: wp_reset_postdata() được chuyển vào ngay sau khi dùng xong WP_Query.
     * Bản gốc để ngoài khối if ($so_dk !== '' && $ngay !== '') → chạy khi không có WP_Query.
     */
    public function render_bien_ban_iuu_metabox($post) {
        wp_nonce_field('qlslts_save_bien_ban_iuu', 'qlslts_bien_ban_iuu_nonce');
        $loai_bien_ban = get_post_meta($post->ID, 'loai_bien_ban', true);

        if ( $loai_bien_ban === 'roi_cang' ) {
            $tpl = $this->get_template_path('edit-bien-ban-roi-cang.php');
            if ( $tpl ) include $tpl;
            else echo '<p>Lỗi: Không tìm thấy file edit-bien-ban-roi-cang.php</p>';
        } else {
            $meta_keys = array(
                'so_bien_ban','ten_cang_ca','thoi_gian_ngay','thoi_gian_gio','thoi_gian_phut',
                'nguoi_kiem_tra_1','chuc_vu_don_vi_1','nguoi_kiem_tra_2','chuc_vu_don_vi_2',
                'ten_tau','so_dang_ky','nghe_khai_thac','chu_tau','dia_chi_chu_tau',
                'thuyen_truong','dia_chi_thuyen_truong','hs_bao_cao_khai_thac',
                'hs_nhat_ky_khai_thac','ket_luan_kiem_tra','ten_chu_tau','ten_dai_dien_kiem_tra',
            );
            $meta = array();
            foreach ( $meta_keys as $k ) { $meta[$k] = get_post_meta($post->ID, $k, true); }

            $iuu_san_luong = get_post_meta($post->ID, 'iuu_san_luong', true);
            if ( ! is_array($iuu_san_luong) || empty($iuu_san_luong) ) {
                $ten  = get_post_meta($post->ID, 'iuu_ten_loai', true);
                $slbc = get_post_meta($post->ID, 'iuu_sl_bc',    true);
                $sltt = get_post_meta($post->ID, 'iuu_sl_tt',    true);
                if ( is_array($ten) || is_array($slbc) || is_array($sltt) ) {
                    $ten  = (array)$ten; $slbc = (array)$slbc; $sltt = (array)$sltt;
                    $iuu_san_luong = array();
                    $n = max(count($ten), count($slbc), count($sltt));
                    for ( $i = 0; $i < $n; $i++ ) {
                        $iuu_san_luong[] = array(
                            'ten'   => isset($ten[$i])  ? (string)$ten[$i]  : '',
                            'sl_bc' => isset($slbc[$i]) ? (float)$slbc[$i] : 0,
                            'sl_tt' => isset($sltt[$i]) ? (float)$sltt[$i] : 0,
                        );
                    }
                }
            }

            if ( ! is_array($iuu_san_luong) || empty($iuu_san_luong) ) {
                global $wpdb;
                $so_dk = trim((string)($meta['so_dang_ky']    ?? ''));
                $ngay  = trim((string)($meta['thoi_gian_ngay'] ?? ''));

                if ( $so_dk !== '' && $ngay !== '' ) {
                    $q = new WP_Query(array(
                        'post_type'      => 'phieu_giam_sat',
                        'post_status'    => 'publish',
                        'posts_per_page' => 1,
                        'orderby'        => 'ID',
                        'order'          => 'DESC',
                        'meta_query'     => array(
                            'relation' => 'AND',
                            array('key' => 'so_dang_ky',     'value' => $so_dk),
                            array('key' => 'thoi_gian_ngay', 'value' => date('Y-m-d', strtotime($ngay))),
                        ),
                    ));
                    if ( $q->have_posts() ) {
                        $phieu_id = $q->posts[0]->ID;
                        $table    = $wpdb->prefix . 'qlslts_san_luong';
                        $rows     = $wpdb->get_results(
                            $wpdb->prepare("SELECT ten_loai, sl_khai_bao, sl_giam_sat FROM {$table} WHERE phieu_id = %d ORDER BY id ASC", $phieu_id),
                            ARRAY_A
                        );
                        $iuu_san_luong = array();
                        if ( is_array($rows) ) {
                            foreach ( $rows as $r ) {
                                $iuu_san_luong[] = array(
                                    'ten'   => (string)($r['ten_loai']    ?? ''),
                                    'sl_bc' => (float) ($r['sl_khai_bao'] ?? 0),
                                    'sl_tt' => (float) ($r['sl_giam_sat'] ?? 0),
                                );
                            }
                        }
                    }
                    // FIX #5: wp_reset_postdata() ngay sau khi dùng xong WP_Query
                    wp_reset_postdata();
                }
            }

            if ( ! is_array($iuu_san_luong) ) $iuu_san_luong = array();

            $tpl = $this->get_template_path('edit-bien-ban-cap-cang.php');
            if ( $tpl ) include $tpl;
            else echo '<p>Không tìm thấy template edit-bien-ban-cap-cang.php</p>';
        }
    }

    public function save_bien_ban_iuu_metabox($post_id) {
        if ( ! isset($_POST['qlslts_bien_ban_iuu_nonce']) || ! wp_verify_nonce($_POST['qlslts_bien_ban_iuu_nonce'], 'qlslts_save_bien_ban_iuu') ) return;
        if ( defined('DOING_AUTOSAVE') && DOING_AUTOSAVE ) return;
        if ( ! current_user_can('edit_post', $post_id) ) return;

        $parse_num = function($val) {
            if ($val === null) return 0.0;
            if (is_numeric($val)) return (float)$val;
            $s = trim((string)$val);
            if ($s === '') return 0.0;
            $s = preg_replace('/[^0-9\-\.,]/', '', $s);
            if ($s === '' || $s === '-' || $s === '.' || $s === ',') return 0.0;
            if (strpos($s, '.') !== false && strpos($s, ',') !== false) {
                $s = str_replace('.', '', $s);
                $s = str_replace(',', '.', $s);
                return (float)$s;
            }
            if (strpos($s, ',') !== false && strpos($s, '.') === false) {
                return (float)str_replace(',', '.', $s);
            }
            return (float)$s;
        };

        $loai_bien_ban = isset($_POST['loai_bien_ban']) && $_POST['loai_bien_ban'] !== ''
            ? sanitize_text_field($_POST['loai_bien_ban'])
            : get_post_meta($post_id, 'loai_bien_ban', true);
        if ( empty($loai_bien_ban) ) $loai_bien_ban = 'cap_cang';
        update_post_meta($post_id, 'loai_bien_ban', $loai_bien_ban);

        $common_fields = array(
            'so_bien_ban','ten_cang_ca','thoi_gian_ngay','thoi_gian_gio','thoi_gian_phut',
            'ten_tau','so_dang_ky','ho_ten_chu_tau','dia_chi_chu_tau',
            'ho_ten_thuyen_truong','dia_chi_thuyen_truong',
            'nguoi_kiem_tra_1','chuc_vu_1','nguoi_kiem_tra_2','chuc_vu_2','ket_luan_kiem_tra',
            'chuc_vu_don_vi_1','chuc_vu_don_vi_2','chu_tau','thuyen_truong',
        );
        foreach ( $common_fields as $f ) {
            if ( isset($_POST[$f]) ) update_post_meta($post_id, $f, sanitize_text_field($_POST[$f]));
        }

        if ( $loai_bien_ban === 'roi_cang' ) {
            foreach (array('nguoi_kiem_tra_3','chuc_vu_3','don_vi_kiem_tra','dia_chi_cang_ca') as $f) {
                if ( isset($_POST[$f]) ) update_post_meta($post_id, $f, sanitize_text_field($_POST[$f]));
            }
            $hoso_fields = array('hs_dang_ky_tau_ca','hs_danh_ba_thuyen_vien','hs_an_toan_ky_thuat','hs_van_bang_thuyen_truong','hs_giay_phep_khai_thac','hs_van_bang_may_truong','hs_nhat_ky','hs_attp');
            foreach ($hoso_fields as $hf) { if (isset($_POST[$hf])) update_post_meta($post_id, $hf, sanitize_text_field($_POST[$hf])); }
            $tb_fields = array('tt_trang_thiet_bi_hang_hai','tt_cuu_sinh_cuu_hoa','tt_thong_tin_lien_lac','tt_giam_sat_hanh_trinh');
            foreach ($tb_fields as $tf) { if (isset($_POST[$tf])) update_post_meta($post_id, $tf, sanitize_text_field($_POST[$tf])); }
            $nghe_fields = array('nghe_luoi_keo','nghe_luoi_vay','nghe_nghe_chup','nghe_khac','nghe_cau','nghe_luoi_re','nghe_long_bay','nghe_danh_dau_tau_ca');
            foreach ($nghe_fields as $nf) { update_post_meta($post_id, $nf, isset($_POST[$nf]) ? '1' : '0'); }
            if ( isset($_POST['nghe_khai_thac'])    ) update_post_meta($post_id, 'nghe_khai_thac',      sanitize_text_field($_POST['nghe_khai_thac']));
            if ( isset($_POST['so_luong_thuyen_vien'])) update_post_meta($post_id, 'so_luong_thuyen_vien', intval($_POST['so_luong_thuyen_vien']));
            update_post_meta($post_id, 'da_nop_bao_cao_khai_thac', isset($_POST['da_nop_bao_cao_khai_thac']) ? '1' : '0');
            update_post_meta($post_id, 'da_nop_nhat_ky_thu_mua',   isset($_POST['da_nop_nhat_ky_thu_mua'])   ? '1' : '0');
            if ( isset($_POST['ket_luan_tinh_trang_tau'])) update_post_meta($post_id, 'ket_luan_tinh_trang_tau', sanitize_text_field($_POST['ket_luan_tinh_trang_tau']));
            if ( isset($_POST['chu_tau_ky'])   ) update_post_meta($post_id, 'chu_tau_ky',    sanitize_text_field($_POST['chu_tau_ky']));
            if ( isset($_POST['dv_kiem_tra_ky'])) update_post_meta($post_id, 'dv_kiem_tra_ky', sanitize_text_field($_POST['dv_kiem_tra_ky']));
        } else {
            $capcang_fields = array('ket_luan_ty_le','ket_luan_ty_le_text','ket_luan_hoso_tau','ket_luan_nhat_ky','ket_luan_san_luong','ten_chu_tau','ten_dai_dien_kiem_tra');
            foreach ($capcang_fields as $f) { if (isset($_POST[$f])) update_post_meta($post_id, $f, sanitize_text_field($_POST[$f])); }
            update_post_meta($post_id, 'hs_bao_cao_khai_thac', isset($_POST['hs_bao_cao_khai_thac']) ? 1 : 0);
            update_post_meta($post_id, 'hs_nhat_ky_khai_thac', isset($_POST['hs_nhat_ky_khai_thac']) ? 1 : 0);

            $ten  = isset($_POST['iuu_ten_loai']) ? (array)$_POST['iuu_ten_loai'] : array();
            $slbc = isset($_POST['iuu_sl_bc'])    ? (array)$_POST['iuu_sl_bc']    : array();
            $sltt = isset($_POST['iuu_sl_tt'])    ? (array)$_POST['iuu_sl_tt']    : array();
            $rows = array(); $s_bc = 0; $s_tt = 0;
            $n = max(count($ten), count($slbc), count($sltt));
            for ( $i = 0; $i < $n; $i++ ) {
                $t  = sanitize_text_field($ten[$i]  ?? '');
                $bc = $parse_num($slbc[$i] ?? 0);
                $tt = $parse_num($sltt[$i] ?? 0);
                if ( $t === '' && $bc == 0 && $tt == 0 ) continue;
                $rows[] = array('ten' => $t, 'sl_bc' => $bc, 'sl_tt' => $tt);
                $s_bc += $bc; $s_tt += $tt;
            }
            $diff = $s_tt - $s_bc;
            update_post_meta($post_id, 'iuu_san_luong',        $rows);
            update_post_meta($post_id, 'iuu_tong_sl_bc',       $s_bc);
            update_post_meta($post_id, 'iuu_tong_sl_tt',       $s_tt);
            update_post_meta($post_id, 'iuu_chenh_lech',       $diff);
            update_post_meta($post_id, 'iuu_tong_bc',          $s_bc);
            update_post_meta($post_id, 'iuu_tong_tt',          $s_tt);
            update_post_meta($post_id, 'tong_sl_khai_bao',     $s_bc);
            update_post_meta($post_id, 'tong_sl_giam_sat',     $s_tt);
            update_post_meta($post_id, 'tong_sl_chenh_lech',   $diff);
        }

        $so_dk    = isset($_POST['so_dang_ky']) ? sanitize_text_field($_POST['so_dang_ky']) : get_post_meta($post_id, 'so_dang_ky', true);
        $ngay_bb  = get_post_meta($post_id, 'thoi_gian_ngay', true);
        $ngay_lbl = $ngay_bb ? date('d-m-Y', strtotime($ngay_bb)) : date('d-m-Y');
        $title_prefix = ($loai_bien_ban === 'roi_cang') ? 'Biên bản Rời cảng' : 'Biên bản Cập cảng';

        remove_action('save_post_bien_ban_iuu', array($this, 'save_bien_ban_iuu_metabox'));
        wp_update_post(array('ID' => $post_id, 'post_title' => trim($title_prefix . ' ' . $so_dk . ' - ' . $ngay_lbl)));
        add_action('save_post_bien_ban_iuu', array($this, 'save_bien_ban_iuu_metabox'));
    }

    public function add_action_column_for_bien_ban($columns) {
        $new = array();
        foreach ( $columns as $key => $label ) {
            $new[$key] = $label;
            if ( $key === 'title' ) $new['qlslts_actions'] = 'Hành động';
        }
        return $new;
    }

    public function render_action_column_for_bien_ban($column, $post_id) {
        if ( $column !== 'qlslts_actions' ) return;
        $can_edit   = current_user_can('edit_post',   $post_id);
        $can_delete = current_user_can('delete_post', $post_id);
        $view_link  = get_permalink($post_id);
        $edit_link  = $can_edit   ? get_edit_post_link($post_id) : '';
        $trash_link = $can_delete ? wp_nonce_url(admin_url('post.php?post=' . $post_id . '&action=trash'), 'trash-post_' . $post_id) : '';

        echo '<div class="qlslts-action-wrap">';
        echo '<a class="button button-small qlslts-view" href="' . esc_url($view_link) . '" target="_blank"><span class="dashicons dashicons-visibility"></span> Xem</a>';
        if ( $edit_link )  echo '<a class="button button-small qlslts-edit"   href="' . esc_url($edit_link)  . '"><span class="dashicons dashicons-edit"></span> Sửa</a>';
        if ( $trash_link ) echo '<a class="button button-small qlslts-danger" href="' . esc_url($trash_link) . '" onclick="return confirm(\'⚠️ Bạn có chắc chắn muốn XÓA bản ghi này không?\');"><span class="dashicons dashicons-trash"></span> Xóa</a>';
        echo '</div>';
    }

    public function hide_row_actions_for_bien_ban($actions, $post) {
        if ( $post->post_type !== 'bien_ban_iuu' ) return $actions;
        return array();
    }

    // =========================================================================
    // MENU & SUBMENUS
    // =========================================================================

    public function admin_enqueue($hook) {
        if ( ! function_exists('get_current_screen') ) return;
        $screen = get_current_screen();
        if ( ! $screen || $screen->post_type !== 'phieu_giam_sat' ) return;

        $script_url = plugin_dir_url( dirname(__FILE__) ) . 'assets/js/qlslts-autocomplete.js';
        wp_enqueue_script('qlslts-autocomplete', $script_url, array('jquery'), '1.0.0', true);
        wp_localize_script('qlslts-autocomplete', 'qlsltsVars', array(
            'rest'  => rest_url('qlslts/v1'),
            'nonce' => wp_create_nonce('wp_rest'),
        ));
    }

    public function hide_default_custom_fields() {
        remove_meta_box('postcustom', 'phieu_giam_sat', 'normal');
        remove_meta_box('postcustom', 'bien_ban_iuu',   'normal');
    }

    /**
     * FIX #4: Dùng closure lazy cho QLSLTS_Vessels thay vì new QLSLTS_Vessels()
     * trực tiếp trong hook admin_menu — tránh lỗi nếu class chưa được nạp.
     */
    public function register_submenus() {
        $user_id       = get_current_user_id();
        $unit_type     = get_user_meta($user_id, 'qlslts_unit_type', true);
        $is_admin      = current_user_can('manage_options');
        $is_port_staff = ($unit_type === 'cang_ca' || $is_admin);

        add_menu_page('QUẢN LÝ NGHỀ CÁ', 'QUẢN LÝ NGHỀ CÁ', 'read', 'qlslts-main', array($this, 'render_main_dashboard'), 'dashicons-ship', 6);
        add_submenu_page('qlslts-main', 'Tổng quan', 'Tổng quan', 'read', 'qlslts-main', array($this, 'render_main_dashboard'));

        add_submenu_page('qlslts-main', 'Nghiệp vụ', '— NGHIỆP VỤ HỒ SƠ', 'read', 'qlslts-sep-1', '__return_null');
        add_submenu_page('qlslts-main', 'Giấy ghi chép sản lượng',   '📝 Giấy ghi chép sản lượng',   'read', 'edit.php?post_type=giay_san_luong');
        add_submenu_page('qlslts-main', 'Phiếu giám sát sản lượng',  '📋 Phiếu giám sát sản lượng',  'read', 'edit.php?post_type=phieu_giam_sat');
        add_submenu_page('qlslts-main', 'Biên bản Cập cảng',         '📥 Biên bản Cập cảng',         'read', 'edit.php?post_type=bien_ban_iuu');
        add_submenu_page('qlslts-main', 'Biên bản Rời cảng',         '📤 Biên bản Rời cảng',         'read', 'edit.php?post_type=bien_ban_iuu&loai_bien_ban=roi_cang');
        add_submenu_page('qlslts-main', 'Log từ chối hồ sơ',         '🧾 Log từ chối hồ sơ',         'read', 'qlslts-form-guard-logs',   array($this, 'render_form_guard_logs_page'));
        add_submenu_page('qlslts-main', 'Nhật ký Cập - Rời',         '⚓ Nhật ký Cập - Rời',         'read', 'qlslts-nhat-ky-tabs',  array($this, 'render_nhat_ky_router'));
        add_submenu_page('qlslts-main', 'Thống kê & Báo cáo',        '📊 Thống kê & Báo cáo',        'read', 'qlslts-reports',       array($this, 'render_reports_router'));
        add_submenu_page('qlslts-main', 'Thực hiện eCDT',            '📡 Thực hiện eCDT',            'read', 'qlslts-ecdt',          array($this, 'render_ecdt_router'));
        add_submenu_page('qlslts-main', 'Đối soát CC - BP', '📊 Đối soát CC - BP', 'read', 'qlslts-doi-soat-ccbp', function() {
            $tpl = QLSLTS_PLUGIN_DIR . 'templates/admin-doi-soat-ccbp.php';
            if ( file_exists($tpl) ) include $tpl;
            else echo '<div class="notice notice-error"><p>Lỗi: Không tìm thấy template admin-doi-soat-ccbp.php</p></div>';
        });

        add_submenu_page('qlslts-main', 'Hành chính', '— HÀNH CHÍNH', 'read', 'qlslts-sep-3', '__return_null');
        add_submenu_page('qlslts-main', 'Lịch trực tháng', '📅 Lịch trực tháng', 'read', 'qlslts-lich-truc', function() {
            if ( class_exists('QLSLTS_Lich_Truc') ) QLSLTS_Lich_Truc::instance()->render_page();
            else echo '<div class="notice notice-error"><p>Lỗi: Không tìm thấy module Lịch trực.</p></div>';
        });
        if ( $is_port_staff ) {
            add_submenu_page('qlslts-main', 'Danh mục Cảng cá', '⚓ Danh mục Cảng cá', 'manage_options', 'edit-tags.php?taxonomy=cang_ca');
            add_submenu_page('qlslts-main', 'Nhân sự BQL Cảng',  '👥 Nhân sự cảng cá',  'manage_options', 'qlslts-hr-bql', array($this, 'render_bql_staff_router'));
        }
        add_submenu_page('qlslts-main', 'Thành viên Tổ IUU', '🎖️ Thành viên Tổ IUU', 'read', 'qlslts-hr-iuu', array($this, 'render_iuu_staff_router'));
        if ( $is_port_staff ) {
            add_submenu_page('qlslts-main', 'Danh mục Cơ quan', '🏢 Cơ quan – Đơn vị', 'manage_options', 'edit-tags.php?taxonomy=co_quan');
        }

        add_submenu_page('qlslts-main', 'Danh mục', '— DANH MỤC & CẤU HÌNH', 'read', 'qlslts-sep-2', '__return_null');
        if ( $is_admin || $unit_type === 'cang_ca' ) {
            add_submenu_page('qlslts-main', 'Cấu hình Loài', '🐟 Cấu hình Loài', 'manage_options', 'qlslts-species-config', array($this, 'render_species_config_wrapper'));
        }

        // FIX #4: Dùng closure lazy thay vì new QLSLTS_Vessels() trực tiếp
        add_submenu_page('qlslts-main', 'Quản lý Tàu cá',   '🚢 Quản lý Tàu cá',   'read',           'qlslts-vessels',   function() {
            if ( class_exists('QLSLTS_Vessels') ) (new QLSLTS_Vessels())->render_vessel_management_page();
        });
        add_submenu_page('qlslts-main', 'Danh mục Mã hiệu', '🚩 Danh mục Mã hiệu', 'manage_options', 'qlslts-provinces', function() {
            if ( class_exists('QLSLTS_Vessels') ) (new QLSLTS_Vessels())->render_province_management_page();
        });
    }

    public function render_species_config_wrapper() {
        if ( class_exists('QLSLTS_Species_Config') ) {
            (new QLSLTS_Species_Config())->render_page();
        } else {
            echo '<div class="notice notice-error"><p>Lỗi: Không tìm thấy class <strong>QLSLTS_Species_Config</strong>.</p></div>';
        }
    }

    // =========================================================================
    // FILTER QUERY ADMIN
    // =========================================================================

    /**
     * FIX #3: Dùng sanitize_key() cho $_GET['loai_bien_ban'] thay vì dùng trực tiếp.
     */
    public function filter_bien_ban_list_query($query) {
        if ( ! is_admin() || ! $query->is_main_query() ) return;
        if ( $query->get('post_type') !== 'bien_ban_iuu' ) return;

        // FIX #3: sanitize_key() trước khi dùng trong meta_query
        $loai = isset($_GET['loai_bien_ban']) ? sanitize_key($_GET['loai_bien_ban']) : '';

        $meta_query = (array) $query->get('meta_query');
        if ( $loai === 'roi_cang' ) {
            $meta_query[] = array('key' => 'loai_bien_ban', 'value' => 'roi_cang');
        } else {
            $meta_query[] = array(
                'relation' => 'OR',
                array('key' => 'loai_bien_ban', 'value' => 'roi_cang', 'compare' => '!='),
                array('key' => 'loai_bien_ban', 'compare' => 'NOT EXISTS'),
            );
        }
        $query->set('meta_query', $meta_query);
    }

    public function filter_cap_roi_by_port_in_admin($query) {
        global $pagenow, $post_type;
        if ( ! is_admin() || $pagenow !== 'edit.php' || $post_type !== 'qlslts_cap_roi' ) return;
        if ( current_user_can('manage_options') ) return;

        $user_port_id = get_user_meta(get_current_user_id(), 'cang_ca_id', true);
        if ( ! empty($user_port_id) ) {
            $meta_query   = $query->get('meta_query');
            if ( ! is_array($meta_query) ) $meta_query = array();
            $meta_query[] = array('key' => '_nk_port_id', 'value' => $user_port_id, 'compare' => '=');
            $query->set('meta_query', $meta_query);
        }
    }

    public function limit_posts_to_author_in_admin($query) {
        if ( ! is_admin() || ! $query->is_main_query() || current_user_can('manage_options') ) return;
        $post_types = array('giay_san_luong', 'phieu_giam_sat', 'bien_ban_iuu');
        if ( in_array($query->get('post_type'), $post_types) ) {
            $query->set('author', get_current_user_id());
        }
    }

    // =========================================================================
    // MENU HIGHLIGHT & LABELS
    // =========================================================================

    public function fix_menus($parent_file) {
        $pt = '';
        if ( isset($_REQUEST['post_type']) )     $pt = $_REQUEST['post_type'];
        elseif ( isset($_REQUEST['post']) )       $pt = get_post_type($_REQUEST['post']);

        $target_pts   = array('giay_san_luong','phieu_giam_sat','bien_ban_iuu','qlslts_cap_roi');
        $target_pages = array('qlslts-reports','qlslts-nhat-ky-tabs','qlslts-vessels','qlslts-hr-bql','qlslts-hr-iuu','qlslts-species-config','qlslts-doi-soat-ccbp');

        $is_ours = false;
        if ( in_array($pt, $target_pts) ) $is_ours = true;
        elseif ( isset($_GET['page']) && (in_array($_GET['page'], $target_pages) || strpos($_GET['page'], 'qlslts') !== false) ) $is_ours = true;
        elseif ( isset($_GET['taxonomy']) && in_array($_GET['taxonomy'], array('cang_ca','co_quan')) ) $is_ours = true;

        return $is_ours ? 'qlslts-main' : $parent_file;
    }

    public function fix_highlight_menu_roi_cang($submenu_file) {
        $pt = '';
        if ( isset($_REQUEST['post_type']) )   $pt = $_REQUEST['post_type'];
        elseif ( isset($_REQUEST['post']) )     $pt = get_post_type($_REQUEST['post']);

        if ( $pt === 'giay_san_luong'  ) return 'edit.php?post_type=giay_san_luong';
        if ( $pt === 'phieu_giam_sat'  ) return 'edit.php?post_type=phieu_giam_sat';
        if ( $pt === 'qlslts_cap_roi'  ) return 'qlslts-nhat-ky-tabs';
        if ( $pt === 'bien_ban_iuu' ) {
            $loai = isset($_GET['loai_bien_ban']) ? sanitize_key($_GET['loai_bien_ban']) : '';
            if ( empty($loai) && isset($_GET['post']) ) {
                $loai = get_post_meta(intval($_GET['post']), 'loai_bien_ban', true);
            }
            return ($loai === 'roi_cang')
                ? 'edit.php?post_type=bien_ban_iuu&loai_bien_ban=roi_cang'
                : 'edit.php?post_type=bien_ban_iuu';
        }
        return $submenu_file;
    }

    public function update_iuu_dynamic_labels($labels) {
        if ( ! is_admin() ) return $labels;
        global $pagenow;
        $loai = '';
        if ( $pagenow === 'edit.php' && isset($_GET['post_type']) && $_GET['post_type'] === 'bien_ban_iuu' ) {
            $loai = isset($_GET['loai_bien_ban']) ? sanitize_key($_GET['loai_bien_ban']) : 'cap_cang';
        } elseif ( $pagenow === 'post.php' && isset($_GET['post']) ) {
            $loai = get_post_meta(intval($_GET['post']), 'loai_bien_ban', true);
        }
        if ( $loai === 'roi_cang' ) {
            $labels->name = $labels->singular_name = 'Biên bản Rời cảng';
            $labels->edit_item = 'Sửa Biên bản Rời cảng';
            $labels->add_new_item = 'Thêm Biên bản Rời cảng mới';
            $labels->view_item = 'Xem Biên bản Rời cảng';
        } else {
            $labels->name = $labels->singular_name = 'Biên bản Cập cảng';
            $labels->edit_item = 'Sửa Biên bản Cập cảng';
            $labels->add_new_item = 'Thêm Biên bản Cập cảng mới';
            $labels->view_item = 'Xem Biên bản Cập cảng';
        }
        return $labels;
    }

    // =========================================================================
    // ADMIN STYLES
    // =========================================================================

    public function admin_styles() {
        if ( ! function_exists('get_current_screen') ) return;
        $screen = get_current_screen();
        if ( ! $screen ) return;

        $is_our_plugin = (
            ( isset($screen->post_type) && in_array($screen->post_type, array('phieu_giam_sat','bien_ban_iuu','giay_san_luong','qlslts_cap_roi')) ) ||
            ( isset($screen->taxonomy)  && in_array($screen->taxonomy,  array('cang_ca','co_quan')) ) ||
            ( isset($_GET['page'])      && strpos($_GET['page'], 'qlslts') !== false ) ||
            in_array($screen->id, array('qlslts-main','toplevel_page_qlslts-main'))
        );
        if ( ! $is_our_plugin ) return;
        ?>
        <style>
            /* =====================================================================
               QLSLTS BACKEND — Màu đồng bộ với template form (navy #1a3a5c / accent #c0392b)
               ===================================================================== */

            /* --- ADMIN BAR --- */
            #wpadminbar { background: #0f2338 !important; }
            #wpadminbar .ab-item,
            #wpadminbar a.ab-item,
            #wpadminbar > #wp-toolbar span.ab-label { color: #c5d4e3 !important; }
            #wpadminbar .ab-top-menu > li > .ab-item:hover,
            #wpadminbar .ab-top-menu > li.hover > .ab-item { background: #1a3a5c !important; color: #fff !important; }
            #wpadminbar #wp-admin-bar-site-name > .ab-item::before { color: #c0392b !important; }

            /* --- SIDEBAR CHÍNH --- */
            #adminmenumain, #adminmenuwrap,
            #adminmenu, #adminmenu .wp-submenu { background-color: #1a3a5c !important; }
            #adminmenu a { color: #9fbdd5 !important; }

            /* Hover / Focus */
            #adminmenu .wp-submenu li.current a,
            #adminmenu .wp-submenu li a:focus,
            #adminmenu .wp-submenu li a:hover {
                color: #fff !important;
                background-color: rgba(255,255,255,.07) !important;
                border-left: 3px solid #c0392b !important;
                padding-left: 9px !important;
                transition: all .2s ease-in-out;
            }

            /* Menu cha đang active */
            #adminmenu li.wp-has-current-submenu a.wp-has-current-submenu {
                background: #0f2338 !important;
                color: #fff !important;
                border-left: 3px solid #c0392b !important;
            }
            #adminmenu li.wp-has-current-submenu .wp-submenu { background: #162e4a !important; }

            /* Hover menu cha (chưa mở) */
            #adminmenu li:not(.wp-has-current-submenu) > a:hover { background: rgba(255,255,255,.05) !important; }

            /* --- SEPARATOR (— NGHIỆP VỤ / — HÀNH CHÍNH / — DANH MỤC) --- */
            #adminmenu .wp-submenu a[href*="qlslts-sep"] {
                background-color: #243d57 !important;
                color: #4d7ba3 !important;
                font-size: 10px !important;
                font-weight: bold !important;
                text-transform: uppercase !important;
                letter-spacing: 1px !important;
                padding: 8px 12px !important;
                pointer-events: none !important;
                cursor: default !important;
                border-left: none !important;
            }

            /* --- ICON MÀU KHI ACTIVE --- */
            #adminmenu li.wp-has-current-submenu .wp-menu-image:before,
            #adminmenu li.menu-top:hover .wp-menu-image:before { color: #c5d4e3 !important; }

            /* --- CỘT HÀNH ĐỘNG TRONG DANH SÁCH BÀI VIẾT --- */
            .column-qlslts_actions { width: 220px !important; }
            .qlslts-action-wrap    { display: flex !important; gap: 5px !important; justify-content: center; }

            /* Xem */
            .qlslts-view { border-color: #2a5280 !important; background: #eef3f8 !important; color: #1a3a5c !important; }
            .qlslts-view .dashicons { color: #2a5280; }

            /* Sửa */
            .qlslts-edit { border-color: #2a5280 !important; background: #eef3f8 !important; color: #1a3a5c !important; }

            /* Xóa */
            .qlslts-danger { border-color: #c0392b !important; background: #fff5f5 !important; color: #c0392b !important; }

            /* --- SUBMENU LUÔN MỞ THẲNG (không popout) --- */
            #adminmenu .wp-has-current-submenu .wp-submenu { position: relative !important; top: 0 !important; box-shadow: none !important; }

            /* --- ĐƯỜNG KẺ PHÂN CÁCH MENU --- */
            #adminmenu .wp-menu-separator { background: #243d57 !important; }
        </style>
        <?php
    }

    // =========================================================================
    // ROUTER PAGES
    // =========================================================================

    public function render_main_dashboard() {
        $tpl = $this->get_template_path('admin-dashboard.php');
        if ( $tpl ) include $tpl;
        else echo '<div class="notice notice-error"><p>⚠️ Không tìm thấy file templates/admin-dashboard.php.</p></div>';
    }

    public function render_nhat_ky_router() {
        if ( class_exists('QLSLTS_Nhat_Ky_Cap_Roi') ) QLSLTS_Nhat_Ky_Cap_Roi::instance()->render_tabs_page();
    }

    public function render_reports_router() {
        if ( class_exists('QLSLTS_Reports') ) QLSLTS_Reports::instance()->render_page();
    }

    public function render_bql_staff_router() {
        if ( class_exists('QLSLTS_Human_Resources') ) QLSLTS_Human_Resources::instance()->render_main_page('bql_only');
    }

    public function render_iuu_staff_router() {
        if ( class_exists('QLSLTS_Human_Resources') ) QLSLTS_Human_Resources::instance()->render_main_page('iuu_only');
    }

    public function render_ecdt_router() {
        if ( class_exists('QLSLTS_eCDT') ) {
            QLSLTS_eCDT::instance()->render_ecdt_page();
        } else {
            echo '<div class="notice notice-error"><p>Lỗi: Không tìm thấy lớp QLSLTS_eCDT.</p></div>';
        }
    }

    public function render_form_guard_logs_page() {
        if ( ! current_user_can('read') ) {
            wp_die('Bạn không có quyền xem trang này.');
        }

        $logs = function_exists('qlslts_get_form_guard_logs') ? qlslts_get_form_guard_logs(300) : array();
        ?>
        <div class="wrap">
            <h1>Log từ chối lập hồ sơ (thiếu GSL trong 48h)</h1>
            <p>Danh sách các lần hệ thống từ chối lập Phiếu/Biên bản vì tàu chưa có Giấy ghi chép sản lượng trong 48 giờ gần nhất.</p>
            <table class="widefat striped">
                <thead>
                    <tr>
                        <th style="width:160px;">Thời gian</th>
                        <th style="width:150px;">Người thao tác</th>
                        <th style="width:130px;">Loại hồ sơ</th>
                        <th style="width:180px;">Số đăng ký tàu</th>
                        <th style="width:220px;">Lý do</th>
                        <th>Ngữ cảnh</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ( ! empty($logs) ) : ?>
                    <?php foreach ( $logs as $row ) : ?>
                        <tr>
                            <td><?php echo esc_html($row['time'] ?? ''); ?></td>
                            <td>
                                <?php echo esc_html($row['display_name'] ?? ''); ?>
                                <?php if ( ! empty($row['user_login']) ) : ?>
                                    <div style="color:#666;font-size:12px;">@<?php echo esc_html($row['user_login']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td><?php echo esc_html($row['form_type'] ?? ''); ?></td>
                            <td><code><?php echo esc_html($row['so_dang_ky'] ?? ''); ?></code></td>
                            <td><?php echo esc_html($row['reason'] ?? ''); ?></td>
                            <td>
                                <?php
                                $context = isset($row['context']) && is_array($row['context']) ? $row['context'] : array();
                                if ( ! empty($context) ) {
                                    foreach ( $context as $k => $v ) {
                                        echo '<div><strong>' . esc_html($k) . ':</strong> ' . esc_html($v) . '</div>';
                                    }
                                }
                                if ( ! empty($row['ip']) ) {
                                    echo '<div><strong>ip:</strong> ' . esc_html($row['ip']) . '</div>';
                                }
                                ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr><td colspan="6">Chưa có log từ chối nào.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    // =========================================================================
    // TRANG THÀNH VIÊN TỔ IUU
    // =========================================================================

    public function render_iuu_members_page() {
        if ( ! current_user_can('manage_options') ) wp_die('Bạn không có quyền xem trang này.');

        $users = get_users(array(
            'number'     => -1,
            'orderby'    => 'display_name',
            'order'      => 'ASC',
            'meta_query' => array(
                'relation' => 'OR',
                array('key' => 'qlslts_role', 'value' => 'to_truong_iuu'),
                array('key' => 'qlslts_role', 'value' => 'thanh_vien_iuu'),
            ),
        ));

        $ports    = get_terms(array('taxonomy' => 'cang_ca', 'hide_empty' => false));
        $port_map = array();
        if ( ! empty($ports) && ! is_wp_error($ports) ) {
            foreach ( $ports as $p ) $port_map[$p->term_id] = $p->name;
        }
        ?>
        <div class="wrap">
            <h1>Danh sách thành viên tổ IUU</h1>
            <table class="widefat striped">
                <thead>
                    <tr><th>Họ tên</th><th>Tài khoản</th><th>Chức vụ IUU</th><th>Đơn vị</th><th>Cảng (tổ IUU thuộc)</th><th>Đồn Biên phòng</th><th>Email</th></tr>
                </thead>
                <tbody>
                <?php if ( ! empty($users) ) : foreach ( $users as $u ) :
                    $role_iuu       = get_user_meta($u->ID, 'qlslts_role',      true);
                    $unit_type      = get_user_meta($u->ID, 'qlslts_unit_type', true);
                    $to_iuu_cang_id = get_user_meta($u->ID, 'to_iuu_cang_id',   true);
                    $bien_phong_id  = get_user_meta($u->ID, 'bien_phong_id',    true);
                    $cang_ca_id     = get_user_meta($u->ID, 'cang_ca_id',       true);
                    $role_labels    = array('to_truong_iuu' => 'Tổ trưởng tổ IUU', 'thanh_vien_iuu' => 'Thành viên tổ IUU');
                    $unit_labels    = array('cang_ca' => 'Cảng cá', 'bien_phong' => 'Biên phòng', 'chi_cuc' => 'Chi cục Thủy sản & Kiểm ngư');
                    $cang_name = $port_map[$to_iuu_cang_id] ?? ($port_map[$cang_ca_id] ?? '');
                ?>
                    <tr>
                        <td><?php echo esc_html($u->display_name); ?></td>
                        <td><?php echo esc_html($u->user_login); ?></td>
                        <td><?php echo esc_html($role_labels[$role_iuu] ?? $role_iuu); ?></td>
                        <td><?php echo esc_html($unit_labels[$unit_type] ?? ''); ?></td>
                        <td><?php echo esc_html($cang_name); ?></td>
                        <td><?php echo esc_html($bien_phong_id); ?></td>
                        <td><?php echo esc_html($u->user_email); ?></td>
                    </tr>
                <?php endforeach; else : ?>
                    <tr><td colspan="7">Chưa có thành viên tổ IUU nào được khai báo.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    public function render_lich_cong_tac_iuu_page() {
        if ( ! current_user_can('manage_options') ) wp_die('Bạn không có quyền xem trang này.');
        echo '<div class="wrap"><h1>Lịch công tác tổ IUU</h1><p>Chức năng đang trong quá trình xây dựng.</p></div>';
    }

} // end class