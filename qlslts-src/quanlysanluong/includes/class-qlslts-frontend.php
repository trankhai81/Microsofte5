<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * QLSLTS_Frontend
 *
 * Sửa lỗi:
 *  - FIX #1: Thay die() bằng error_log() + return $template trong load_*_print_template().
 *  - FIX #2: Thêm is_user_logged_in() sớm trong handle_form_submission().
 *  - FIX #3: Tách get_iuu_members_for_port() dùng static cache, tái dùng ở cả 2 shortcode.
 *  - FIX #4: Gộp qlsltsVars thành 1 đối tượng đầy đủ, chỉ localize 1 lần.
 *  - FIX #5: Kiểm tra $user_port_id trước khi gọi get_users() trong render_giay_san_luong_shortcode().
 */
class QLSLTS_Frontend {

    public function __construct() {
        add_shortcode('nhat_ky_cap_roi',                      array($this, 'render_nhat_ky_cap_roi_shortcode'));
        add_shortcode('giay_san_luong',                       array($this, 'render_giay_san_luong_shortcode'));
        add_shortcode('phieu_giam_sat_form',                  array($this, 'render_form_shortcode'));
        add_shortcode('bien_ban_kiem_tra_tau_ca_cap_cang',    array($this, 'render_bien_ban_iuu_shortcode'));
        add_shortcode('bien_ban_kiem_tra_tau_ca_roi_cang',    array($this, 'render_bien_ban_roi_cang_shortcode'));

        add_action('template_redirect', array($this, 'handle_form_submission'));
        add_action('pre_get_posts',     array($this, 'filter_posts_by_user_port'));
        add_filter('the_content',       array($this, 'display_single_templates'));
        add_action('wp_enqueue_scripts',array($this, 'enqueue_assets'));
        add_filter('template_include',  array($this, 'load_gsl_print_template'));
        add_filter('template_include',  array($this, 'load_iuu_print_template'));
    }

    // =========================================================================
    // HELPERS
    // =========================================================================

    private function get_template_path($file) {
        $path = plugin_dir_path(dirname(__FILE__)) . 'templates/' . $file;
        return file_exists($path) ? $path : false;
    }

    private function get_form_guard_notice_html($registration) {
        $sdk = esc_html(qlslts_normalize_registration($registration));
        return '<div class="qlslts-login-box" style="border-color:#f0ad4e;background:#fff8e5;color:#8a6d3b;">'
            . '<p><strong>⚠️ Tàu này chưa bốc dỡ sản lượng.</strong></p>'
            . '<p>Không thể lập hồ sơ cho tàu <strong>' . $sdk . '</strong> vì chưa có Giấy ghi chép sản lượng trong 48 giờ gần nhất.</p>'
            . '</div>';
    }

    private function redirect_missing_gsl_notice($so_dang_ky, $form_type = '') {
        $ref = wp_get_referer();
        if ( ! $ref ) $ref = home_url('/');
        if ( function_exists('qlslts_add_form_guard_log') ) {
            qlslts_add_form_guard_log(
                $form_type,
                $so_dang_ky,
                'Tàu này chưa bốc dỡ sản lượng',
                array(
                    'rule'        => 'gsl_missing_within_48h',
                    'request_uri' => isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '',
                    'referrer'    => $ref,
                )
            );
        }
        $url = add_query_arg(array(
            'qlslts_gsl48h' => 'missing',
            'so_dk'         => qlslts_normalize_registration($so_dang_ky),
            'form'          => sanitize_key($form_type),
        ), $ref);
        wp_safe_redirect($url);
        exit;
    }

    /**
     * FIX #3: Tách logic lọc thành viên IUU ra hàm riêng với static cache.
     * Bản gốc gọi get_users(number=-1) trùng lặp trong cả 2 shortcode biên bản.
     * Hàm này chỉ query DB 1 lần duy nhất trong toàn bộ request.
     */
    private function get_iuu_members_for_port($user_port_id) {
        static $cache = [];

        $cache_key = (int) $user_port_id;
        if ( isset($cache[$cache_key]) ) return $cache[$cache_key];

        $all_users = get_users(array('number' => -1, 'orderby' => 'display_name', 'order' => 'ASC'));
        $result    = [];

        foreach ( $all_users as $u ) {
            $terms     = wp_get_object_terms($u->ID, 'co_quan');
            $unit_name = ( ! is_wp_error($terms) && ! empty($terms) ) ? $terms[0]->name : 'Cán bộ';
            $unit_slug = ( ! is_wp_error($terms) && ! empty($terms) ) ? $terms[0]->slug : '';

            $u_iuu_flag = get_user_meta($u->ID, 'qlslts_is_iuu_staff', true);
            $u_old_role = get_user_meta($u->ID, 'qlslts_role', true);
            $u_port_id  = get_user_meta($u->ID, 'cang_ca_id', true);

            $is_iuu_member   = ($u_iuu_flag === '1' || in_array($u_old_role, array('to_truong_iuu', 'thanh_vien_iuu')));
            $is_inter_agency = in_array($unit_slug, array('bien_phong', 'chi_cuc'));

            $keep = false;
            if ( current_user_can('manage_options') ) {
                if ( $is_iuu_member || $is_inter_agency ) $keep = true;
            } else {
                if ( ($is_iuu_member && $u_port_id == $user_port_id) || $is_inter_agency ) $keep = true;
            }

            if ( $keep ) {
                $result[] = array(
                    'id'           => $u->ID,
                    'display_name' => $u->display_name,
                    'name'         => $u->display_name,
                    'chucvu'       => $unit_name,
                    'role_label'   => $unit_name,
                );
            }
        }

        $cache[$cache_key] = $result;
        return $result;
    }

    // =========================================================================
    // ENQUEUE ASSETS
    // =========================================================================

    /**
     * FIX #4: Gộp qlsltsVars thành 1 đối tượng đầy đủ, chỉ localize 1 lần.
     * Bản gốc localize 2 lần cho 2 handle khác nhau → qlsltsVars bị ghi đè,
     * mất user_pref và provinces nếu cả 2 script cùng nạp trên 1 trang.
     */
    public function enqueue_assets() {
        global $post, $wpdb;

        $base_url  = plugin_dir_url(dirname(__FILE__));
        $base_path = plugin_dir_path(dirname(__FILE__));

        $need_phieu   = is_a($post, 'WP_Post') && has_shortcode($post->post_content, 'phieu_giam_sat_form');
        $need_phieu   = $need_phieu || is_singular('phieu_giam_sat');
        $need_bienban = is_a($post, 'WP_Post') && (
            has_shortcode($post->post_content, 'bien_ban_kiem_tra_tau_ca_cap_cang') ||
            has_shortcode($post->post_content, 'bien_ban_kiem_tra_tau_ca_roi_cang')
        );
        $need_bienban = $need_bienban || is_singular('bien_ban_iuu');
        $need_gsl     = is_a($post, 'WP_Post') && has_shortcode($post->post_content, 'giay_san_luong');
        $need_queue   = is_a($post, 'WP_Post') && (
            has_shortcode($post->post_content, 'qlslts_lay_so_tu_dong') ||
            has_shortcode($post->post_content, 'qlslts_trang_thai_so_thu_tu')
        );

        // --- GIẤY GHI CHÉP ---
        if ( $need_gsl ) {
            $css = $base_path . 'assets/css/giaysanluong.css';
            if ( file_exists($css) ) {
                wp_enqueue_style('qlslts-giaysanluong', $base_url . 'assets/css/giaysanluong.css', array(), filemtime($css));
            }
        }

        // --- PHIẾU GIÁM SÁT ---
        if ( $need_phieu ) {
            $auto_css = $base_path . 'assets/css/qlslts-autocomplete.css';
            if ( file_exists($auto_css) ) {
                wp_enqueue_style('qlslts-autocomplete', $base_url . 'assets/css/qlslts-autocomplete.css', array(), filemtime($auto_css));
            }
            $gssl_css = $base_path . 'assets/css/form-gssl.css';
            if ( file_exists($gssl_css) ) {
                wp_enqueue_style('qlslts-form-gssl', $base_url . 'assets/css/form-gssl.css', array('qlslts-autocomplete'), filemtime($gssl_css));
            }
        }

        // --- BIÊN BẢN IUU ---
        if ( $need_bienban ) {
            $bb_css = $base_path . 'assets/css/qlslts-bienban.css';
            if ( file_exists($bb_css) ) {
                wp_enqueue_style('qlslts-bienban', $base_url . 'assets/css/qlslts-bienban.css', array(), filemtime($bb_css));
            }
        }

        // --- JS AUTOCOMPLETE (Nạp khi cần phiếu, biên bản hoặc giấy ghi chép) ---
        if ( $need_phieu || $need_bienban || $need_gsl || $need_queue ) {
            $auto_js = $base_path . 'assets/js/qlslts-autocomplete.js';
            if ( file_exists($auto_js) ) {
                wp_enqueue_script('qlslts-autocomplete', $base_url . 'assets/js/qlslts-autocomplete.js', array('jquery'), filemtime($auto_js), true);

                // FIX #4: Build qlsltsVars đầy đủ 1 lần duy nhất
                $user_id   = get_current_user_id();
                $user_pref = get_user_meta($user_id, 'ma_tinh_quan_ly', true);
                $prov_list = $wpdb->get_results("SELECT ma_tau, ten_tinh FROM {$wpdb->prefix}qlslts_dm_tinh");

                wp_localize_script('qlslts-autocomplete', 'qlsltsVars', array(
                    'rest'      => esc_url_raw(rest_url('qlslts/v1')),
                    'nonce'     => wp_create_nonce('wp_rest'),
                    'ajax_url'  => admin_url('admin-ajax.php'),
                    'nk_nonce'  => wp_create_nonce('qlslts_nhat_ky_nonce'),
                    'user_pref' => $user_pref ? $user_pref . '-' : '',
                    'provinces' => $prov_list,
                ));

                // Inline JS điền tiền tố và hiển thị nhãn tỉnh
                $inline_js = "
                jQuery(document).ready(function($) {
                    var sdkInputs = $('input[name=\"so_dang_ky\"], #quick-sdk, #so_hieu_1');

                    sdkInputs.each(function() {
                        if ($(this).val() === '' && qlsltsVars.user_pref !== '') {
                            $(this).val(qlsltsVars.user_pref);
                        }
                    });

                    function updateProvinceLabel(input) {
                        var val    = $(input).val().toUpperCase();
                        var prefix = val.split('-')[0];
                        var match  = (qlsltsVars.provinces || []).find(function(p){ return p.ma_tau === prefix; });
                        var hintId = 'hint-' + $(input).attr('id');

                        if ($('#' + hintId).length === 0) {
                            $(input).after('<span id=\"' + hintId + '\" class=\"sdk-hint\" style=\"display:block;font-size:11px;margin-top:4px;font-weight:bold;\"></span>');
                        }

                        var hint = $('#' + hintId);
                        if (match) {
                            hint.text('📍 Tàu ' + match.ten_tinh).css('color', '#27ae60');
                        } else if (prefix.length >= 2) {
                            hint.text('📍 Tàu ngoại tỉnh').css('color', '#7f8c8d');
                        } else {
                            hint.text('');
                        }
                    }

                    sdkInputs.on('input focus', function() { updateProvinceLabel(this); });
                    sdkInputs.each(function() { updateProvinceLabel(this); });
                });";
                wp_add_inline_script('qlslts-autocomplete', $inline_js);
            }
        }

        // Nạp JS lấy số tự động cho trang có giấy sản lượng hoặc shortcode queue.
        if ( ( $need_gsl || $need_queue ) && class_exists('QLSLTS_Auto_Queue') ) {
            $queue_js = $base_path . 'assets/js/qlslts-queue.js';
            if ( file_exists($queue_js) ) {
                wp_enqueue_script('qlslts-queue', $base_url . 'assets/js/qlslts-queue.js', array(), filemtime($queue_js), true);
                wp_localize_script('qlslts-queue', 'qlsltsQueueVars', array(
                    'rest'  => esc_url_raw(rest_url('qlslts/v1')),
                    'nonce' => wp_create_nonce('wp_rest'),
                ));
            }
        }
    }

    // =========================================================================
    // SHORTCODE: NHẬT KÝ CẬP - RỜI
    // =========================================================================

    public function render_nhat_ky_cap_roi_shortcode() {
        // Đã gỡ bỏ đoạn mã chặn is_user_logged_in()
        
        $user_id      = get_current_user_id();
        $user_port_id = $user_id ? get_user_meta($user_id, 'cang_ca_id', true) : '';

        // Lấy danh sách tất cả các cảng cá truyền ra ngoài cho người dùng ẩn danh tự chọn
        $all_ports = get_terms(array(
            'taxonomy'   => 'cang_ca',
            'hide_empty' => false,
        ));

        ob_start();
        $tpl = $this->get_template_path('form-nhat-ky-cap-roi.php');
        if ( $tpl ) {
            include $tpl;
        } else {
            echo '<p>Lỗi: Không tìm thấy file templates/form-nhat-ky-cap-roi.php</p>';
        }
        return ob_get_clean();
    }

    // =========================================================================
    // SHORTCODE: GIẤY GHI CHÉP SẢN LƯỢNG
    // =========================================================================

    public function render_giay_san_luong_shortcode() {
        if ( ! is_user_logged_in() ) {
            $login_url = esc_url(wp_login_url(get_permalink()));
            return '<style>.qlslts-login-box{margin:15px 0;padding:12px 16px;border:1px solid #d63638;background:#fff5f5;color:#b32d2e;border-radius:4px;font-weight:500;}.qlslts-login-box p{margin:4px 0;}.qlslts-login-btn{display:inline-block;margin-top:6px;padding:6px 14px;border-radius:4px;text-decoration:none;background:#2271b1;color:#fff;font-weight:600;}.qlslts-login-btn:hover{background:#135e96;}</style>'
                . '<div class="qlslts-login-box"><p><strong>🔒 Chỉ dành cho Cảng vụ! Bạn phải đăng nhập mới sử dụng được Giấy ghi chép sản lượng.</strong></p><p><a class="qlslts-login-btn" href="' . $login_url . '">👉 ĐĂNG NHẬP NGAY</a></p></div>';
        }

        if ( ! function_exists('qlslts_user_can_access_form') || ! qlslts_user_can_access_form('giay_san_luong') ) {
            return '<p class="gssl-error">❌ Bạn không có quyền sử dụng Giấy ghi chép sản lượng. Chức năng này chỉ dành cho nhân viên giám sát sản lượng thuộc Cảng cá (không phải Tổ IUU).</p>';
        }

        $user_id      = get_current_user_id();
        $user_port_id = get_user_meta($user_id, 'cang_ca_id', true);

        $term           = get_term((int)$user_port_id, 'cang_ca');
        $user_port_name = ($term && ! is_wp_error($term)) ? mb_strtoupper($term->name) : 'CHƯA GÁN CẢNG';

        // FIX #5: Chỉ gọi get_users() khi $user_port_id hợp lệ
        $list_can_bo = array();
        if ( ! empty($user_port_id) ) {
            $map_jobs = array(
                'giam_doc'        => 'Giám đốc',
                'pho_giam_doc'    => 'Phó GĐ',
                'truong_phong'    => 'Trưởng phòng',
                'pho_phong'       => 'Phó phòng',
                'quan_ly_cang'    => 'Quản lý Cảng',
                'nhan_vien_cang'  => 'Nhân viên',
                'can_bo_phoi_hop' => 'Cán bộ phối hợp',
            );
            $users = get_users(array(
                'meta_key'   => 'cang_ca_id',
                'meta_value' => $user_port_id,
                'orderby'    => 'display_name',
                'order'      => 'ASC',
            ));
            foreach ( $users as $u ) {
                $main_job    = get_user_meta($u->ID, 'qlslts_main_job', true);
                $chuc_vu     = $map_jobs[$main_job] ?? 'Cán bộ';
                $list_can_bo[] = array(
                    'full_label' => $u->display_name . ' - ' . $chuc_vu,
                    'name_only'  => $u->display_name,
                );
            }
        }

        ob_start();
        $tpl = $this->get_template_path('form-giay-san-luong.php');
        if ( $tpl ) include $tpl;
        return ob_get_clean();
    }

    // =========================================================================
    // SHORTCODE: PHIẾU GIÁM SÁT
    // =========================================================================

    public function render_form_shortcode() {
        if ( ! is_user_logged_in() ) {
            $login_url = esc_url(wp_login_url(get_permalink()));
            return '<style>.qlslts-login-box{margin:15px 0;padding:12px 16px;border:1px solid #d63638;background:#fff5f5;color:#b32d2e;border-radius:4px;font-weight:500;}.qlslts-login-box p{margin:4px 0;}.qlslts-login-btn{display:inline-block;margin-top:6px;padding:6px 14px;border-radius:4px;text-decoration:none;background:#2271b1;color:#fff;font-weight:600;}.qlslts-login-btn:hover{background:#135e96;}</style>'
                . '<div class="qlslts-login-box"><p><strong>🔒 Chỉ dành cho Cảng vụ! Bạn phải đăng nhập mới sử dụng được Phiếu giám sát.</strong></p><p><a class="qlslts-login-btn" href="' . $login_url . '">👉 ĐĂNG NHẬP NGAY</a></p></div>';
        }

        if ( ! function_exists('qlslts_user_can_access_form') || ! qlslts_user_can_access_form('phieu_giam_sat') ) {
            return '<p class="gssl-error">❌ Bạn không thuộc Cảng cá nên không được sử dụng Phiếu giám sát.</p>';
        }

        if ( isset($_GET['qlslts_gsl48h']) && $_GET['qlslts_gsl48h'] === 'missing' && ( ($_GET['form'] ?? '') === 'phieu_giam_sat' ) ) {
            return $this->get_form_guard_notice_html($_GET['so_dk'] ?? '');
        }

        $user           = wp_get_current_user();
        $gs_name        = $user && $user->exists() ? $user->display_name : '';
        $user_port_id   = get_user_meta($user->ID, 'cang_ca_id', true);
        $user_port_name = '';
        if ( $user_port_id ) {
            $term = get_term((int)$user_port_id, 'cang_ca');
            if ( $term && ! is_wp_error($term) ) $user_port_name = $term->name;
        }

        ob_start();
        $tpl = $this->get_template_path('form-phieu-giam-sat-san-luong.php');
        if ( $tpl ) include $tpl;
        else echo '<p>Không tìm thấy template form-phieu-giam-sat-san-luong.php</p>';
        return ob_get_clean();
    }

    // =========================================================================
    // SHORTCODE: BIÊN BẢN IUU – CẬP CẢNG
    // =========================================================================

    public function render_bien_ban_iuu_shortcode() {
        if ( ! is_user_logged_in() ) {
            $login_url = esc_url(wp_login_url(get_permalink()));
            return '<div class="gssl-error qlslts-login-box"><p><strong>🔒 Bạn phải là thành viên Tổ IUU mới sử dụng được Biên bản kiểm tra tàu cá cập cảng.</strong></p><p><a class="qlslts-login-btn" href="' . $login_url . '">👉 ĐĂNG NHẬP NGAY</a></p></div>';
        }
        if ( ! function_exists('qlslts_user_can_access_form') || ! qlslts_user_can_access_form('bien_ban') ) {
            return '<p class="gssl-error">❌ Bạn không được phân vào Tổ IUU.</p>';
        }

        if ( isset($_GET['qlslts_gsl48h']) && $_GET['qlslts_gsl48h'] === 'missing' && ( ($_GET['form'] ?? '') === 'bien_ban_cap_cang' ) ) {
            return $this->get_form_guard_notice_html($_GET['so_dk'] ?? '');
        }

        $user           = wp_get_current_user();
        $gs_name        = $user && $user->exists() ? $user->display_name : '';
        $user_port_id   = get_user_meta($user->ID, 'cang_ca_id', true);
        $user_port_name = '';
        if ( $user_port_id ) {
            $term = get_term((int)$user_port_id, 'cang_ca');
            if ( $term && ! is_wp_error($term) ) $user_port_name = $term->name;
        }

        // FIX #3: Dùng hàm cache thay vì get_users() trực tiếp
        $nguoi_kiem_tra_2_options = $this->get_iuu_members_for_port($user_port_id);

        ob_start();
        $tpl = $this->get_template_path('form-bien-ban-cap-cang.php');
        if ( $tpl ) include $tpl;
        else echo '<p>Không tìm thấy template form-bien-ban-cap-cang.php</p>';
        return ob_get_clean();
    }

    // =========================================================================
    // SHORTCODE: BIÊN BẢN IUU – RỜI CẢNG
    // =========================================================================

    public function render_bien_ban_roi_cang_shortcode() {
        if ( ! is_user_logged_in() ) {
            $login_url = esc_url(wp_login_url(get_permalink()));
            return '<div class="gssl-error qlslts-login-box"><p><strong>🔒 Bạn phải là thành viên Tổ IUU mới sử dụng được Biên bản kiểm tra tàu cá rời cảng.</strong></p><p><a class="qlslts-login-btn" href="' . $login_url . '">👉 ĐĂNG NHẬP NGAY</a></p></div>';
        }
        if ( ! function_exists('qlslts_user_can_access_form') || ! qlslts_user_can_access_form('bien_ban') ) {
            return '<p class="gssl-error">❌ Bạn không được phân quyền sử dụng Biên bản rời cảng.</p>';
        }

        if ( isset($_GET['qlslts_gsl48h']) && $_GET['qlslts_gsl48h'] === 'missing' && ( ($_GET['form'] ?? '') === 'bien_ban_roi_cang' ) ) {
            return $this->get_form_guard_notice_html($_GET['so_dk'] ?? '');
        }

        $user           = wp_get_current_user();
        $gs_name        = $user && $user->exists() ? $user->display_name : '';
        $user_port_id   = get_user_meta($user->ID, 'cang_ca_id', true);
        $user_port_name = '';
        if ( $user_port_id ) {
            $term = get_term((int)$user_port_id, 'cang_ca');
            if ( $term && ! is_wp_error($term) ) $user_port_name = $term->name;
        }

        // FIX #3: Tái dùng hàm cache — không query lại DB
        $nguoi_kiem_tra_options = $this->get_iuu_members_for_port($user_port_id);

        ob_start();
        $tpl = $this->get_template_path('form-bien-ban-roi-cang.php');
        if ( $tpl ) include $tpl;
        else echo '<p>Không tìm thấy template form-bien-ban-roi-cang.php</p>';
        return ob_get_clean();
    }

    // =========================================================================
    // XỬ LÝ SUBMIT — DÙNG CHUNG
    // =========================================================================

    /**
     * FIX #2: Thêm is_user_logged_in() kiểm tra sớm nhất có thể.
     * Bản gốc kiểm tra is_admin() (luôn false ở đây vì hook là template_redirect)
     * nhưng không chặn request từ người chưa đăng nhập trước khi vào từng handler.
     */
    public function handle_form_submission() {
        if ( $_SERVER['REQUEST_METHOD'] !== 'POST' ) return;

        // FIX #2: Chặn sớm nếu chưa đăng nhập
        if ( ! is_user_logged_in() ) return;

        if ( isset($_POST['submit_gsl_form']) ) {
            $this->handle_submit_giay_san_luong();
            return;
        }
        if ( isset($_POST['submit_phieu']) ) {
            $this->handle_submit_phieu_giam_sat();
            return;
        }
        if ( isset($_POST['submit_bien_ban_iuu']) ) {
            $this->handle_submit_bien_ban_iuu();
            return;
        }
        if ( isset($_POST['submit_bien_ban_roi_cang']) || isset($_POST['bien_ban_roi_cang_nonce']) ) {
            $this->handle_submit_bien_ban_roi_cang();
            return;
        }
    }

    // =========================================================================
    // SUBMIT: GIẤY GHI CHÉP SẢN LƯỢNG
    // =========================================================================

    private function handle_submit_giay_san_luong() {
        if ( ! isset($_POST['submit_gsl_form']) ) return;
        if ( ! isset($_POST['gsl_nonce']) || ! wp_verify_nonce($_POST['gsl_nonce'], 'submit_giay_san_luong') ) {
            wp_die('Lỗi bảo mật! Vui lòng tải lại trang.');
        }
        if ( ! function_exists('qlslts_user_can_access_form') || ! qlslts_user_can_access_form('giay_san_luong') ) return;

        $raw_so_hieu   = sanitize_text_field($_POST['so_hieu_1'] ?? '');
        $clean_so_hieu = trim(str_ireplace(array('GSL:', 'NA-', '-TS'), '', $raw_so_hieu));
        $so_tau_full   = 'NA-' . $clean_so_hieu . '-TS';

        $chu_tau    = sanitize_text_field($_POST['chu_tau']  ?? '');
        $ngay       = sanitize_text_field($_POST['ngay']     ?? '');
        $thang      = sanitize_text_field($_POST['thang']    ?? '');
        $nam        = sanitize_text_field($_POST['nam']      ?? '');
        $time_label = ($ngay && $thang && $nam) ? "$ngay/$thang/$nam" : date('d/m/Y');
        $new_title  = 'Giấy ghi chép Sản Lượng tàu ' . $so_tau_full . ' – Ngày ' . $time_label;

        $post_id = wp_insert_post(array(
            'post_title'  => $new_title,
            'post_type'   => 'giay_san_luong',
            'post_status' => 'publish',
            'post_author' => get_current_user_id(),
        ));

        if ( $post_id ) {
            if ( ! empty($_POST['cang_ca_id']) ) {
                $port_id_to_save = intval($_POST['cang_ca_id']);
                wp_set_object_terms($post_id, $port_id_to_save, 'cang_ca');
                update_post_meta($post_id, 'cang_ca_id', $port_id_to_save);
            }

            update_post_meta($post_id, 'so_hieu_1',  $so_tau_full);
            update_post_meta($post_id, 'so_dang_ky', $so_tau_full);
            update_post_meta($post_id, 'queue_token_number', sanitize_text_field($_POST['queue_token_number'] ?? ''));
            update_post_meta($post_id, 'chu_tau',     $chu_tau);
            update_post_meta($post_id, 'ngay',        $ngay);
            update_post_meta($post_id, 'thang',       $thang);
            update_post_meta($post_id, 'nam',         $nam);

            foreach (array('thoi_gian', 'giam_sat_1', 'giam_sat_2') as $f) {
                if ( isset($_POST[$f]) ) update_post_meta($post_id, $f, sanitize_text_field($_POST[$f]));
            }

            for ( $i = 1; $i <= 7; $i++ ) {
                if ( isset($_POST["ten_loai_$i"]) ) update_post_meta($post_id, "ten_loai_$i", sanitize_text_field($_POST["ten_loai_$i"]));
            }
            for ( $r = 1; $r <= 4; $r++ ) {
                for ( $c = 1; $c <= 7; $c++ ) {
                    if ( isset($_POST["kl_{$r}_{$c}"]) ) update_post_meta($post_id, "kl_{$r}_{$c}", sanitize_text_field($_POST["kl_{$r}_{$c}"]));
                }
            }

            wp_safe_redirect(add_query_arg(array('gsl_saved' => '1', 'gsl_id' => $post_id), wp_get_referer()));
            exit;
        }
    }

    // =========================================================================
    // SUBMIT: PHIẾU GIÁM SÁT
    // =========================================================================

    private function handle_submit_phieu_giam_sat() {
        if ( ! isset($_POST['submit_phieu']) || ! isset($_POST['_wpnonce']) || ! wp_verify_nonce($_POST['_wpnonce'], 'submit_phieu_giam-sat') ) return;

        $user_id = get_current_user_id();
        if ( ! $user_id ) return;
        if ( ! function_exists('qlslts_user_can_access_form') || ! qlslts_user_can_access_form('phieu_giam_sat') ) return;

        $user_port_id = get_user_meta($user_id, 'cang_ca_id', true);
        if ( ! $user_port_id ) return;

        $so_dang_ky = sanitize_text_field($_POST['so_dang_ky'] ?? '');
        if ( ! qlslts_has_recent_gsl_by_registration($so_dang_ky, 48) ) {
            $this->redirect_missing_gsl_notice($so_dang_ky, 'phieu_giam_sat');
        }
        $post_id    = wp_insert_post(array(
            'post_title'  => 'Phiếu GS tàu ' . $so_dang_ky . ' - ' . date('d-m-Y'),
            'post_status' => 'publish',
            'post_type'   => 'phieu_giam_sat',
            'post_author' => $user_id,
        ));
        if ( ! $post_id ) return;

        global $wpdb;
        $species_table = $wpdb->prefix . 'qlslts_san_luong';
        wp_set_object_terms($post_id, (int)$user_port_id, 'cang_ca');

        $meta_fields = array(
            'thoi_gian_ngay','nguoi_giam_sat','so_dang_ky','cong_suat_tau',
            'chieu_dai_tau','giay_phep_khai_thac','thoi_han_den','chu_tau',
            'so_dien_thoai','dia_chi','ghi_chu_chung',
        );
        foreach ( $meta_fields as $field ) {
            if ( isset($_POST[$field]) ) update_post_meta($post_id, $field, sanitize_text_field($_POST[$field]));
        }

        if ( isset($_POST['thoi_gian_gio']) || isset($_POST['thoi_gian_phut']) ) {
            $h = sanitize_text_field($_POST['thoi_gian_gio']  ?? '');
            $m = sanitize_text_field($_POST['thoi_gian_phut'] ?? '');
            update_post_meta($post_id, 'thoi_gian_gio_phut', trim($h) . ':' . trim($m));
        }

        $sum_kb = 0; $sum_gs = 0;
        if ( isset($_POST['loai_thuy_san']['ten']) && is_array($_POST['loai_thuy_san']['ten']) ) {
            foreach ( array_keys($_POST['loai_thuy_san']['ten']) as $i ) {
                $ten_loai = sanitize_text_field($_POST['loai_thuy_san']['ten'][$i]);
                if ( $ten_loai === '' ) continue;
                $sl_kb    = floatval($_POST['loai_thuy_san']['sl_khai_bao'][$i]);
                $sl_gs    = floatval($_POST['loai_thuy_san']['sl_giam_sat'][$i]);
                $sum_kb  += $sl_kb;
                $sum_gs  += $sl_gs;
                $wpdb->insert($species_table, array(
                    'phieu_id'    => $post_id,
                    'ten_loai'    => $ten_loai,
                    'sl_khai_bao' => $sl_kb,
                    'sl_giam_sat' => $sl_gs,
                    'ghi_chu'     => sanitize_text_field($_POST['loai_thuy_san']['ghi_chu'][$i]),
                ), array('%d','%s','%f','%f','%s'));
            }
        }
        update_post_meta($post_id, 'tong_khai_bao', $sum_kb);
        update_post_meta($post_id, 'tong_giam_sat', $sum_gs);

        wp_safe_redirect(add_query_arg(array('submission_success' => '1', 'phieu_id' => $post_id), wp_get_referer()));
        exit;
    }

    // =========================================================================
    // SUBMIT: BIÊN BẢN IUU – CẬP CẢNG
    // =========================================================================

    private function handle_submit_bien_ban_iuu() {
        if ( ! isset($_POST['submit_bien_ban_iuu']) || ! isset($_POST['_wpnonce']) || ! wp_verify_nonce($_POST['_wpnonce'], 'submit_bien_ban_iuu') ) return;
        if ( ! function_exists('qlslts_user_can_access_form') || ! qlslts_user_can_access_form('bien_ban') ) return;

        $user_id        = get_current_user_id();
        $cang_ca_id     = get_user_meta($user_id, 'cang_ca_id', true);
        $to_iuu_cang_id = get_user_meta($user_id, 'to_iuu_cang_id', true);
        $term_to_set    = $cang_ca_id ? (int)$cang_ca_id : ($to_iuu_cang_id ? (int)$to_iuu_cang_id : 0);

        $so_bien_ban    = sanitize_text_field($_POST['so_bien_ban']      ?? '');
        $ten_cang_ca    = sanitize_text_field($_POST['ten_cang_ca']      ?? '');
        $gio            = sanitize_text_field($_POST['thoi_gian_gio']    ?? '');
        $phut           = sanitize_text_field($_POST['thoi_gian_phut']   ?? '');
        $ngay           = sanitize_text_field($_POST['thoi_gian_ngay']   ?? current_time('Y-m-d'));
        $nguoi_1        = sanitize_text_field($_POST['nguoi_kiem_tra_1'] ?? '');
        $cv_1           = sanitize_text_field($_POST['chuc_vu_don_vi_1'] ?? '');
        $nguoi_2        = sanitize_text_field($_POST['nguoi_kiem_tra_2'] ?? '');
        $cv_2           = sanitize_text_field($_POST['chuc_vu_don_vi_2'] ?? '');
        $ten_tau        = sanitize_text_field($_POST['ten_tau']          ?? '');
        $so_dang_ky     = sanitize_text_field($_POST['so_dang_ky']       ?? '');
        if ( ! qlslts_has_recent_gsl_by_registration($so_dang_ky, 48) ) {
            $this->redirect_missing_gsl_notice($so_dang_ky, 'bien_ban_cap_cang');
        }
        $nghe_khai_thac = sanitize_text_field($_POST['nghe_khai_thac']   ?? '');
        $chu_tau        = sanitize_text_field($_POST['chu_tau']          ?? '');
        $dia_chi_chu    = sanitize_text_field($_POST['dia_chi_chu_tau']  ?? '');
        $thuyen_truong  = sanitize_text_field($_POST['thuyen_truong']    ?? '');
        $dia_chi_tt     = sanitize_text_field($_POST['dia_chi_thuyen_truong'] ?? '');
        $hs_bc          = ! empty($_POST['hs_bao_cao_khai_thac']) ? '1' : '';
        $hs_nk          = ! empty($_POST['hs_nhat_ky_khai_thac']) ? '1' : '';
        $kl_nhatky      = sanitize_text_field($_POST['ket_luan_nhat_ky']      ?? '');
        $kl_hoso        = sanitize_text_field($_POST['ket_luan_hoso_tau']     ?? '');
        $kl_tyle_text   = sanitize_text_field($_POST['ket_luan_ty_le_text']   ?? '');
        $kl_tyle_num    = sanitize_text_field($_POST['ket_luan_ty_le']        ?? '');
        $sign_chu_tau   = sanitize_text_field($_POST['ten_chu_tau_ky']        ?? '');
        $sign_dai_dien  = sanitize_text_field($_POST['dai_dien_don_vi_ky']    ?? '');

        $iuu_loai           = $_POST['iuu_loai'] ?? array();
        $iuu_san_luong_rows = array();
        $tong_sl_bc = 0; $tong_sl_tt = 0;

        if ( isset($iuu_loai['ten']) && is_array($iuu_loai['ten']) ) {
            foreach ( $iuu_loai['ten'] as $i => $ten ) {
                $ten = sanitize_text_field($ten);
                $bc  = floatval($iuu_loai['sl_bc'][$i] ?? 0);
                $tt  = floatval($iuu_loai['sl_tt'][$i] ?? 0);
                if ( $ten !== '' || $bc > 0 || $tt > 0 ) {
                    $iuu_san_luong_rows[] = array('ten' => $ten, 'sl_bc' => $bc, 'sl_tt' => $tt);
                    $tong_sl_bc += $bc; $tong_sl_tt += $tt;
                }
            }
        }

        $title      = 'BB cập cảng ' . $so_dang_ky . ' - ' . date('d-m-Y', strtotime($ngay));
        $bienban_id = wp_insert_post(array('post_title' => $title, 'post_status' => 'publish', 'post_type' => 'bien_ban_iuu', 'post_author' => $user_id));
        if ( ! $bienban_id ) return;
        if ( $term_to_set ) wp_set_object_terms($bienban_id, $term_to_set, 'cang_ca');

        $meta_map = array(
            'loai_bien_ban' => 'cap_cang', 'so_bien_ban' => $so_bien_ban, 'ten_cang_ca' => $ten_cang_ca,
            'thoi_gian_ngay' => $ngay, 'thoi_gian_gio_phut' => trim($gio) . ':' . trim($phut),
            'nguoi_kiem_tra_1' => $nguoi_1, 'chuc_vu_don_vi_1' => $cv_1,
            'nguoi_kiem_tra_2' => $nguoi_2, 'chuc_vu_don_vi_2' => $cv_2,
            'ten_tau' => $ten_tau, 'so_dang_ky' => $so_dang_ky, 'nghe_khai_thac' => $nghe_khai_thac,
            'chu_tau' => $chu_tau, 'dia_chi_chu_tau' => $dia_chi_chu,
            'thuyen_truong' => $thuyen_truong, 'dia_chi_thuyen_truong' => $dia_chi_tt,
            'hs_bao_cao_khai_thac' => $hs_bc, 'hs_nhat_ky_khai_thac' => $hs_nk,
            'ket_luan_nhat_ky' => $kl_nhatky, 'ket_luan_hoso_tau' => $kl_hoso,
            'ket_luan_ty_le_text' => $kl_tyle_text, 'ket_luan_ty_le' => $kl_tyle_num,
            'ten_chu_tau_ky' => $sign_chu_tau, 'dai_dien_don_vi_ky' => $sign_dai_dien,
            'iuu_san_luong' => $iuu_san_luong_rows,
            'tong_sl_khai_bao' => $tong_sl_bc, 'tong_sl_giam_sat' => $tong_sl_tt, 'tong_giam_sat' => $tong_sl_tt,
        );
        foreach ( $meta_map as $k => $v ) update_post_meta($bienban_id, $k, $v);

        wp_safe_redirect(add_query_arg(array('iuu_saved' => '1', 'bien_ban_id' => $bienban_id), wp_get_referer()));
        exit;
    }

    // =========================================================================
    // SUBMIT: BIÊN BẢN IUU – RỜI CẢNG
    // =========================================================================

    private function handle_submit_bien_ban_roi_cang() {
        if ( $_SERVER['REQUEST_METHOD'] !== 'POST' ) return;

        $has_flag = isset($_POST['submit_bien_ban_roi_cang']) || isset($_POST['bien_ban_roi_cang_nonce']);
        if ( ! $has_flag ) return;

        $nonce_ok = false;
        if ( isset($_POST['_wpnonce']) && wp_verify_nonce($_POST['_wpnonce'], 'submit_bien_ban_roi_cang') ) $nonce_ok = true;
        if ( ! $nonce_ok && isset($_POST['bien_ban_roi_cang_nonce']) && wp_verify_nonce($_POST['bien_ban_roi_cang_nonce'], 'save_bien_ban_roi_cang') ) $nonce_ok = true;
        if ( ! $nonce_ok ) return;

        $user_id = get_current_user_id();
        if ( ! $user_id ) return;
        if ( ! function_exists('qlslts_user_can_access_form') || ! qlslts_user_can_access_form('bien_ban') ) return;

        $cang_ca_id     = get_user_meta($user_id, 'cang_ca_id', true);
        $to_iuu_cang_id = get_user_meta($user_id, 'to_iuu_cang_id', true);
        $term_to_set    = $cang_ca_id ? (int)$cang_ca_id : ($to_iuu_cang_id ? (int)$to_iuu_cang_id : 0);

        $so_bien_ban     = sanitize_text_field($_POST['so_bien_ban']       ?? '');
        $ten_cang_ca     = sanitize_text_field($_POST['ten_cang_ca']       ?? '');
        $dia_chi_cang_ca = sanitize_text_field($_POST['dia_chi_cang_ca']   ?? '');
        $gio             = sanitize_text_field($_POST['thoi_gian_gio']     ?? '');
        $phut            = sanitize_text_field($_POST['thoi_gian_phut']    ?? '');
        $ngay            = sanitize_text_field($_POST['thoi_gian_ngay']    ?? current_time('Y-m-d'));
        $don_vi_kiem_tra = sanitize_text_field($_POST['don_vi_kiem_tra']   ?? '');
        $so_dang_ky      = sanitize_text_field($_POST['so_dang_ky']        ?? '');
        if ( ! qlslts_has_recent_gsl_by_registration($so_dang_ky, 48) ) {
            $this->redirect_missing_gsl_notice($so_dang_ky, 'bien_ban_roi_cang');
        }
        $ten_tau         = sanitize_text_field($_POST['ten_tau']           ?? '');
        $ho_ten_chu_tau        = sanitize_text_field($_POST['ho_ten_chu_tau']        ?? '');
        $dia_chi_chu_tau       = sanitize_text_field($_POST['dia_chi_chu_tau']       ?? '');
        $ho_ten_thuyen_truong  = sanitize_text_field($_POST['ho_ten_thuyen_truong']  ?? '');
        $dia_chi_thuyen_truong = sanitize_text_field($_POST['dia_chi_thuyen_truong'] ?? '');
        $nguoi_kiem_tra_1 = sanitize_text_field($_POST['nguoi_kiem_tra_1'] ?? '');
        $chuc_vu_1        = sanitize_text_field($_POST['chuc_vu_1']        ?? '');
        $nguoi_kiem_tra_2 = sanitize_text_field($_POST['nguoi_kiem_tra_2'] ?? '');
        $chuc_vu_2        = sanitize_text_field($_POST['chuc_vu_2']        ?? '');
        $nguoi_kiem_tra_3 = sanitize_text_field($_POST['nguoi_kiem_tra_3'] ?? '');
        $chuc_vu_3        = sanitize_text_field($_POST['chuc_vu_3']        ?? '');

        $hs_fields = array('hs_dang_ky_tau_ca','hs_danh_ba_thuyen_vien','hs_an_toan_ky_thuat','hs_van_bang_thuyen_truong','hs_giay_phep_khai_thac','hs_van_bang_may_truong','hs_nhat_ky','hs_attp');
        $tt_fields = array('tt_trang_thiet_bi_hang_hai','tt_cuu_sinh_cuu_hoa','tt_thong_tin_lien_lac','tt_giam_sat_hanh_trinh');
        $nghe_checkboxes = array('nghe_luoi_keo','nghe_luoi_vay','nghe_nghe_chup','nghe_khac','nghe_cau','nghe_luoi_re','nghe_long_bay','nghe_danh_dau_tau_ca');

        $title      = 'BB rời cảng ' . ($so_dang_ky ?: '') . ' - ' . date('d-m-Y', strtotime($ngay));
        $bienban_id = wp_insert_post(array('post_title' => $title, 'post_status' => 'publish', 'post_type' => 'bien_ban_iuu', 'post_author' => $user_id));
        if ( ! $bienban_id ) return;
        if ( $term_to_set ) wp_set_object_terms($bienban_id, $term_to_set, 'cang_ca');

        $meta_map = array(
            'loai_bien_ban'       => 'roi_cang',
            'so_bien_ban'         => $so_bien_ban,
            'ten_cang_ca'         => $ten_cang_ca,
            'dia_chi_cang_ca'     => $dia_chi_cang_ca,
            'thoi_gian_ngay'      => $ngay,
            'thoi_gian_gio_phut'  => trim($gio) . ':' . trim($phut),
            'don_vi_kiem_tra'     => $don_vi_kiem_tra,
            'nguoi_kiem_tra_1'    => $nguoi_kiem_tra_1, 'chuc_vu_1' => $chuc_vu_1,
            'nguoi_kiem_tra_2'    => $nguoi_kiem_tra_2, 'chuc_vu_2' => $chuc_vu_2,
            'nguoi_kiem_tra_3'    => $nguoi_kiem_tra_3, 'chuc_vu_3' => $chuc_vu_3,
            'ten_tau'             => $ten_tau, 'so_dang_ky' => $so_dang_ky,
            'ho_ten_chu_tau'      => $ho_ten_chu_tau, 'dia_chi_chu_tau' => $dia_chi_chu_tau,
            'ho_ten_thuyen_truong' => $ho_ten_thuyen_truong, 'dia_chi_thuyen_truong' => $dia_chi_thuyen_truong,
            'so_luong_thuyen_vien'      => intval($_POST['so_luong_thuyen_vien'] ?? 0),
            'da_nop_bao_cao_khai_thac'  => isset($_POST['da_nop_bao_cao_khai_thac']) ? 1 : 0,
            'da_nop_nhat_ky_thu_mua'    => isset($_POST['da_nop_nhat_ky_thu_mua'])   ? 1 : 0,
            'ket_luan_kiem_tra'         => sanitize_textarea_field($_POST['ket_luan_kiem_tra']       ?? ''),
            'ket_luan_tinh_trang_tau'   => sanitize_text_field($_POST['ket_luan_tinh_trang_tau']     ?? ''),
            'chu_tau_ky'                => sanitize_text_field($_POST['chu_tau_ky']                  ?? ''),
            'dv_kiem_tra_ky'            => sanitize_text_field($_POST['dv_kiem_tra_ky']              ?? ''),
        );
        foreach ( $hs_fields as $f ) {
            $meta_map[$f] = isset($_POST[$f]) ? sanitize_text_field($_POST[$f]) : '';
        }
        foreach ( $tt_fields as $f ) {
            $meta_map[$f] = isset($_POST[$f]) ? sanitize_text_field($_POST[$f]) : '';
        }
        foreach ( $nghe_checkboxes as $f ) {
            $meta_map[$f] = isset($_POST[$f]) ? 1 : 0;
        }
        if ( isset($_POST['nghe_khai_thac']) ) $meta_map['nghe_khai_thac'] = sanitize_text_field($_POST['nghe_khai_thac']);

        foreach ( $meta_map as $k => $v ) update_post_meta($bienban_id, $k, $v);

        wp_safe_redirect(add_query_arg(array('roi_cang_saved' => '1', 'bien_ban_id' => $bienban_id), wp_get_referer()));
        exit;
    }

    // =========================================================================
    // LỌC ARCHIVE THEO CẢNG
    // =========================================================================

    public function filter_posts_by_user_port($query) {
        if ( is_admin() || ! $query->is_main_query() ) return;
        if ( ! $query->is_post_type_archive('phieu_giam_sat') && ! $query->is_tax('cang_ca') ) return;

        $user_id      = get_current_user_id();
        $user_port_id = $user_id ? get_user_meta($user_id, 'cang_ca_id', true) : '';
        if ( ! $user_id || ! $user_port_id ) return;

        $query->set('tax_query', array(array(
            'taxonomy' => 'cang_ca',
            'field'    => 'term_id',
            'terms'    => (int)$user_port_id,
        )));
    }

    // =========================================================================
    // IN SINGLE
    // =========================================================================

    public function display_single_templates($content) {
        if ( is_singular('phieu_giam_sat') && in_the_loop() && is_main_query() ) {
            return $this->render_print_phieu();
        }
        return $content;
    }

    private function render_print_phieu() {
        global $wpdb;
        $post_id       = get_the_ID();
        $species_table = $wpdb->prefix . 'qlslts_san_luong';

        $cang_ca_terms = get_the_terms($post_id, 'cang_ca');
        $cang_ca_name  = ! empty($cang_ca_terms) ? $cang_ca_terms[0]->name : '';
        $ngay_gs       = get_post_meta($post_id, 'thoi_gian_ngay',     true);
        $gio_phut      = get_post_meta($post_id, 'thoi_gian_gio_phut', true);
        $ten_nguoi_gs  = get_post_meta($post_id, 'ten_nguoi_gs',       true);
        $chuc_vu_gs    = get_post_meta($post_id, 'chuc_vu_gs',         true);

        if ( empty($ten_nguoi_gs) ) {
            $meta_old = get_post_meta($post_id, 'nguoi_giam_sat', true);
            if ( ! empty($meta_old) && strpos($meta_old, ' - ') !== false ) {
                list($ten_nguoi_gs, $chuc_vu_gs) = array_map('trim', explode(' - ', $meta_old, 2));
            } else {
                $ten_nguoi_gs = $meta_old;
                $chuc_vu_gs   = 'Cán bộ';
            }
        }

        $so_dk        = get_post_meta($post_id, 'so_dang_ky',          true);
        $cong_suat    = get_post_meta($post_id, 'cong_suat_tau',       true);
        $chieu_dai    = get_post_meta($post_id, 'chieu_dai_tau',       true);
        $gpkt         = get_post_meta($post_id, 'giay_phep_khai_thac', true);
        $thoi_han_den = get_post_meta($post_id, 'thoi_han_den',        true);
        $chu_tau      = get_post_meta($post_id, 'chu_tau',             true);
        $sdt          = get_post_meta($post_id, 'so_dien_thoai',       true);
        $dia_chi      = get_post_meta($post_id, 'dia_chi',             true);
        $tong_kb      = get_post_meta($post_id, 'tong_khai_bao',       true);
        $tong_gs      = get_post_meta($post_id, 'tong_giam_sat',       true);
        $ghi_chu_chung = get_post_meta($post_id, 'ghi_chu_chung',      true);

        $ket_qua = $wpdb->get_results(
            $wpdb->prepare("SELECT * FROM {$species_table} WHERE phieu_id = %d ORDER BY id ASC", $post_id),
            ARRAY_A
        );

        $tpl = $this->get_template_path('print-phieu-giam-sat-san-luong.php');
        if ( $tpl ) {
            ob_start();
            $ten_gs    = $ten_nguoi_gs;
            $don_vi_gs = $chuc_vu_gs;
            include $tpl;
            return ob_get_clean();
        }
        return get_the_content();
    }

    private function render_print_bien_ban() {
        $tpl = $this->get_template_path('print-bien-ban-cap-cang.php');
        if ( $tpl ) { ob_start(); include $tpl; return ob_get_clean(); }
        return get_the_content();
    }

    private function render_print_bien_ban_roi_cang() {
        $tpl = $this->get_template_path('print-bien-ban-roi-cang.php');
        if ( $tpl ) { ob_start(); include $tpl; return ob_get_clean(); }
        return get_the_content();
    }

    private function find_matching_phieu_by_ship_and_date($so_dang_ky, $ngay) {
        $q = new WP_Query(array(
            'post_type'      => 'phieu_giam_sat',
            'post_status'    => 'publish',
            'posts_per_page' => 1,
            'meta_query'     => array('relation' => 'AND',
                array('key' => 'so_dang_ky',     'value' => $so_dang_ky),
                array('key' => 'thoi_gian_ngay', 'value' => $ngay),
            ),
            'orderby'       => 'ID',
            'order'         => 'DESC',
            'no_found_rows' => true,
        ));
        return $q->have_posts() ? $q->posts[0] : null;
    }

    // =========================================================================
    // TEMPLATE INCLUDE: GIẤY GHI CHÉP VÀ BIÊN BẢN IUU
    // =========================================================================

    /**
     * FIX #1: Thay die() bằng error_log() + return $template gốc.
     * Bản gốc dùng die() → làm chết toàn bộ trang nếu file bị xóa trong production.
     */
    public function load_gsl_print_template($template) {
        if ( ! is_singular('giay_san_luong') ) return $template;

        $path = dirname(dirname(__FILE__)) . '/templates/print-giay-sang-luong.php';
        if ( file_exists($path) ) return $path;

        // FIX #1: Ghi log lỗi và trả về template mặc định thay vì die()
        error_log('[QLSLTS] Không tìm thấy template giấy ghi chép: ' . $path);
        return $template;
    }

    public function load_iuu_print_template($template) {
        if ( ! is_singular('bien_ban_iuu') ) return $template;

        $post_id       = get_the_ID();
        $loai_bien_ban = get_post_meta($post_id, 'loai_bien_ban', true);
        $plugin_root   = dirname(dirname(__FILE__));
        $path          = ($loai_bien_ban === 'roi_cang')
            ? $plugin_root . '/templates/print-bien-ban-roi-cang.php'
            : $plugin_root . '/templates/print-bien-ban-cap-cang.php';

        if ( file_exists($path) ) return $path;

        // FIX #1: Ghi log lỗi và trả về template mặc định thay vì die()
        error_log('[QLSLTS] Không tìm thấy template biên bản IUU: ' . $path);
        return $template;
    }

} // END class QLSLTS_Frontend