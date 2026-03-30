<?php
/**
 * File: class-qlslts-core.php
 *
 * Chức năng:
 *  - Đăng ký Taxonomy "cang_ca" và các Post Type: "phieu_giam_sat", "bien_ban_iuu", "giay_san_luong".
 *  - Thiết lập quyền (role/capability) và gán quyền đầy đủ cho Administrator.
 *  - Thêm các trường phân quyền hiển thị trong hồ sơ người dùng.
 *  - Cung cấp helper kiểm tra quyền sử dụng biểu mẫu trên frontend.
 *  - Cung cấp REST endpoint /qlslts/v1/gssl-by-tau-ngay.
 *
 * Sửa lỗi:
 *  - FIX #1: Xóa vòng lặp $iuu_roles trùng lặp — chỉ giữ 1 vòng duy nhất với bộ quyền đầy đủ nhất.
 *  - FIX #2: Chuyển $nk_caps vào đúng trong khối if ($admin_role) để tránh Fatal Error.
 *  - FIX #3: Kiểm tra strtotime() trả về false trong ajax_get_data_gsl_by_vessel().
 *  - FIX #4: Chuyển logic gán quyền admin_init vào check_version_and_upgrade() — chỉ chạy khi nâng cấp.
 *  - FIX #5: Thêm check_admin_referer() vào save_user_profile_fields().
 *  - FIX #6: Thêm sanitize_text_field() cho $so_dang_ky trong REST endpoint.
 */

if ( ! defined('ABSPATH') ) {
    exit;
}

class QLSLTS_Core {

    // =========================================================================
    // KHỞI TẠO
    // =========================================================================

    public function __construct() {
        // Chốt chặn: Nếu các Hook này đã được nạp một lần rồi thì không nạp lại nữa
        if ( has_action('cang_ca_add_form_fields', array($this, 'add_cang_ca_extra_fields')) ) {
            return;
        }

        add_action('init', array($this, 'register_cpt_and_tax'));
        add_action('init', array($this, 'maybe_migrate_qlslts_supervisor_cap'), 0);
        add_action('init', array($this, 'check_version_and_upgrade'));

        add_action('show_user_profile',       array($this, 'add_user_profile_fields'));
        add_action('edit_user_profile',       array($this, 'add_user_profile_fields'));
        add_action('personal_options_update', array($this, 'save_user_profile_fields'));
        add_action('edit_user_profile_update',array($this, 'save_user_profile_fields'));

        add_action('rest_api_init', array($this, 'register_rest_endpoints'));
        add_action('wp_ajax_get_data_gsl_by_vessel', array($this, 'ajax_get_data_gsl_by_vessel'));

        add_action('cang_ca_add_form_fields',  array($this, 'add_cang_ca_extra_fields'), 10);
        add_action('cang_ca_edit_form_fields', array($this, 'edit_cang_ca_extra_fields'), 10, 2);
        add_action('created_cang_ca',          array($this, 'save_cang_ca_extra_fields'), 10, 1);
        add_action('edited_cang_ca',           array($this, 'save_cang_ca_extra_fields'), 10, 1);
    }

    // =========================================================================
    // ĐĂNG KÝ TAXONOMY + POST TYPES
    // =========================================================================

    public function register_cpt_and_tax() {

        // 1) Taxonomy "cang_ca"
        register_taxonomy(
            'cang_ca',
            array('phieu_giam_sat', 'bien_ban_iuu', 'giay_san_luong', 'qlslts_cap_roi'),
            array(
                'label'             => 'Cảng Cá',
                'rewrite'           => array('slug' => 'cang-ca'),
                'hierarchical'      => true,
                'show_admin_column' => true,
            )
        );

        // 2) Post Type "phieu_giam_sat"
        $phieu_caps = array(
            'edit_post'              => 'edit_phieu_giam_sat',
            'read_post'              => 'read_phieu_giam_sat',
            'delete_post'            => 'delete_phieu_giam_sat',
            'edit_posts'             => 'edit_phieu_giam_sats',
            'edit_others_posts'      => 'edit_others_phieu_giam_sats',
            'publish_posts'          => 'publish_phieu_giam_sats',
            'read_private_posts'     => 'read_private_phieu_giam_sats',
            'create_posts'           => 'edit_phieu_giam_sats',
            'delete_posts'           => 'delete_phieu_giam_sats',
            'edit_published_posts'   => 'edit_published_phieu_giam_sats',
            'delete_published_posts' => 'delete_published_phieu_giam_sats',
        );

        register_post_type('phieu_giam_sat', array(
            'labels' => array(
                'name'               => 'Phiếu Giám Sát',
                'singular_name'      => 'Phiếu Giám Sát',
                'edit_item'          => 'Sửa phiếu giám sát',
                'new_item'           => 'Phiếu giám sát mới',
                'view_item'          => 'Xem phiếu giám sát',
                'search_items'       => 'Tìm phiếu giám sát',
                'not_found'          => 'Không tìm thấy phiếu',
                'not_found_in_trash' => 'Không có phiếu trong thùng rác',
                'menu_name'          => 'Sản lượng thủy sản',
                'all_items'          => 'Phiếu GSSL',
            ),
            'public'          => true,
            'has_archive'     => true,
            'rewrite'         => array('slug' => 'phieu-giam-sat'),
            'supports'        => array('title', 'author', 'custom-fields'),
            'taxonomies'      => array('cang_ca'),
            'capability_type' => 'phieu_giam_sat',
            'capabilities'    => $phieu_caps,
            'map_meta_cap'    => true,
            'show_in_menu'    => false,
        ));

        // 3) Post Type "bien_ban_iuu"
        $bb_caps = array(
            'edit_post'              => 'edit_bien_ban_iuu',
            'read_post'              => 'read_bien_ban_iuu',
            'delete_post'            => 'delete_bien_ban_iuu',
            'edit_posts'             => 'edit_bien_ban_iuus',
            'edit_others_posts'      => 'edit_others_bien_ban_iuus',
            'edit_private_posts'     => 'edit_private_bien_ban_iuus',
            'edit_published_posts'   => 'edit_published_bien_ban_iuus',
            'publish_posts'          => 'publish_bien_ban_iuus',
            'read_private_posts'     => 'read_private_bien_ban_iuus',
            'create_posts'           => 'edit_bien_ban_iuus',
            'delete_posts'           => 'delete_bien_ban_iuus',
            'delete_private_posts'   => 'delete_private_bien_ban_iuus',
            'delete_published_posts' => 'delete_published_bien_ban_iuus',
            'delete_others_posts'    => 'delete_others_bien_ban_iuus',
        );

        register_post_type('bien_ban_iuu', array(
            'labels' => array(
                'name'               => 'Biên bản IUU',
                'singular_name'      => 'Biên bản IUU',
                'add_new'            => 'Thêm biên bản mới',
                'add_new_item'       => 'Thêm biên bản mới',
                'edit_item'          => 'Sửa biên bản',
                'new_item'           => 'Biên bản mới',
                'view_item'          => 'Xem biên bản',
                'search_items'       => 'Tìm biên bản',
                'not_found'          => 'Không tìm thấy biên bản',
                'not_found_in_trash' => 'Không có trong thùng rác',
                'menu_name'          => 'Biên bản IUU',
            ),
            'public'          => true,
            'has_archive'     => true,
            'rewrite'         => array('slug' => 'bien-ban-iuu'),
            'supports'        => array('title', 'author', 'custom-fields'),
            'taxonomies'      => array('cang_ca'),
            'capability_type' => 'bien_ban_iuu',
            'capabilities'    => $bb_caps,
            'map_meta_cap'    => true,
            'show_in_menu'    => false,
        ));

        // 4) Post Type "giay_san_luong"
 register_post_type('giay_san_luong', array(
 'labels' => array(
 'name'    => 'Giấy ghi chép SL',
 'singular_name' => 'Giấy ghi chép SL',
 'menu_name'     => 'Giấy ghi chép SL',
 'add_new'      => 'Thêm giấy mới',
  'add_new_item'   => 'Thêm Giấy ghi chép SL',
  'edit_item'      => 'Sửa Giấy ghi chép sản lượng',
  'new_item'       => 'Giấy mới',
  'view_item'      => 'Xem Giấy',
  'search_items'   => 'Tìm kiếm giấy',
  'not_found'      => 'Không tìm thấy giấy nào',
  ),
  'public'         => true,
  'has_archive'    => true,
  'show_in_menu'   => false,
  'supports'       => array('title', 'author'),
  'capability_type' => 'qlslts_cap_roi',
  'map_meta_cap'   => true,
  ));
    }

    // =========================================================================
    // KIỂM TRA PHIÊN BẢN & NÂNG CẤP
    // =========================================================================

    /**
     * FIX #4: Toàn bộ logic gán quyền chỉ chạy khi nâng cấp phiên bản,
     * không còn hook admin_init ở cuối file chạy mỗi request nữa.
     */
    public function check_version_and_upgrade() {
        if ( get_option('qlslts_version') != QLSLTS_VERSION ) {
            self::add_user_roles();

            if ( class_exists('QLSLTS_Vessels') ) {
                QLSLTS_Vessels::setup_database();
            }

            if ( class_exists('QLSLTS_Auto_Queue') ) {
                QLSLTS_Auto_Queue::setup_database();
            }

            if ( class_exists('QLSLTS_Lich_Truc') ) {
                QLSLTS_Lich_Truc::setup_table();
            }

            self::migrate_species_data();
            flush_rewrite_rules();
            update_option('qlslts_version', QLSLTS_VERSION);
        }
    }

    /**
     * Một lần: đăng ký capability qlslts_supervisor (thay thế kiểm tra cứng username cũ).
     */
    public function maybe_migrate_qlslts_supervisor_cap() {
        if ( get_option( 'qlslts_supervisor_cap_migrated' ) ) {
            return;
        }
        $admin_role = get_role( 'administrator' );
        if ( $admin_role ) {
            $admin_role->add_cap( 'qlslts_supervisor' );
        }
        $legacy = get_user_by( 'login', 'mrkhai' );
        if ( $legacy && $legacy->ID ) {
            $legacy->add_cap( 'qlslts_supervisor' );
        }
        update_option( 'qlslts_supervisor_cap_migrated', 1 );
    }

    /**
     * Quyền giám sát toàn hệ thống (xuất báo cáo, bỏ qua giới hạn cảng khi được cấp).
     *
     * @param WP_User|null $user Null = user hiện tại.
     */
    public static function user_has_qlslts_supervisor_cap( $user = null ) {
        if ( null === $user ) {
            return is_user_logged_in() && current_user_can( 'qlslts_supervisor' );
        }
        if ( ! $user instanceof WP_User ) {
            return false;
        }
        return user_can( $user, 'qlslts_supervisor' );
    }

    // =========================================================================
    // THIẾT LẬP ROLE & CAPABILITY
    // =========================================================================

    /**
     * Tạo/cập nhật role và capability.
     *
     * FIX #1: Xóa vòng lặp $iuu_roles thứ 2 (trùng lặp với bộ quyền thiếu hơn).
     *         Chỉ giữ 1 vòng duy nhất với bộ quyền đầy đủ nhất.
     * FIX #2: Chuyển $nk_caps vào đúng trong khối if ($admin_role) để tránh
     *         PHP Fatal Error khi get_role('administrator') trả về null.
     */
    public static function add_user_roles() {

        // --- ADMINISTRATOR ---
        $admin_role = get_role('administrator');
        if ( $admin_role ) {

            // Quyền Phiếu giám sát
            $phieu_caps = array(
                'edit_phieu_giam_sat',
                'read_phieu_giam_sat',
                'delete_phieu_giam_sat',
                'edit_phieu_giam_sats',
                'edit_others_phieu_giam_sats',
                'publish_phieu_giam_sats',
                'read_private_phieu_giam_sats',
                'edit_published_phieu_giam_sats',
                'delete_published_phieu_giam_sats',
            );
            foreach ( $phieu_caps as $cap ) {
                $admin_role->add_cap($cap);
            }

            // Quyền Giấy ghi chép sản lượng
            $gsl_caps = array(
                'edit_giay_san_luong',
                'read_giay_san_luong',
                'delete_giay_san_luong',
                'edit_giay_san_luongs',
                'edit_others_giay_san_luongs',
                'publish_giay_san_luongs',
                'read_private_giay_san_luongs',
            );
            foreach ( $gsl_caps as $cap ) {
                $admin_role->add_cap($cap);
            }

            // Quyền Biên bản IUU
            $bb_caps = array(
                'edit_bien_ban_iuu',
                'read_bien_ban_iuu',
                'delete_bien_ban_iuu',
                'edit_bien_ban_iuus',
                'edit_others_bien_ban_iuus',
                'edit_private_bien_ban_iuus',
                'edit_published_bien_ban_iuus',
                'publish_bien_ban_iuus',
                'read_private_bien_ban_iuus',
                'delete_bien_ban_iuus',
                'delete_private_bien_ban_iuus',
                'delete_published_bien_ban_iuus',
                'delete_others_bien_ban_iuus',
            );
            foreach ( $bb_caps as $cap ) {
                $admin_role->add_cap($cap);
            }

            // FIX #2: $nk_caps PHẢI nằm trong khối if ($admin_role)
            // Bản gốc để ngoài → Fatal Error nếu get_role() trả về null
            $nk_caps = array(
                'edit_qlslts_cap_roi',
                'read_qlslts_cap_roi',
                'delete_qlslts_cap_roi',
                'edit_qlslts_cap_rois',
                'edit_others_qlslts_cap_rois',
                'publish_qlslts_cap_rois',
                'read_private_qlslts_cap_rois',
                'delete_qlslts_cap_rois',
                'delete_private_qlslts_cap_rois',
                'delete_published_qlslts_cap_rois',
                'delete_others_qlslts_cap_rois',
                'edit_private_qlslts_cap_rois',
                'edit_published_qlslts_cap_rois',
            );
            foreach ( $nk_caps as $cap ) {
                $admin_role->add_cap($cap);
            }

            $admin_role->add_cap( 'qlslts_supervisor' );
        }

        // --- ROLE: NHÂN VIÊN CẢNG & QUẢN LÝ CẢNG ---
        remove_role('quan_ly_cang');
        remove_role('nhan_vien_cang');

        $nhan_vien_caps = array(
            'read'                            => true,
            'read_phieu_giam_sat'             => true,
            'edit_phieu_giam_sat'             => true,
            'edit_phieu_giam_sats'            => true,
            'delete_phieu_giam_sat'           => true,
            'delete_phieu_giam_sats'          => true,
            'publish_phieu_giam_sats'         => true,
            'read_giay_san_luong'             => true,
            'edit_giay_san_luong'             => true,
            'edit_giay_san_luongs'            => true,
            'delete_giay_san_luong'           => true,
            'delete_giay_san_luongs'          => true,
            'publish_giay_san_luongs'         => true,
            'read_qlslts_cap_roi'             => true,
            'edit_qlslts_cap_roi'             => true,
            'edit_qlslts_cap_rois'            => true,
            'publish_qlslts_cap_rois'         => true,
            'edit_published_qlslts_cap_rois'  => true,
            'delete_qlslts_cap_roi'           => true,
            'read_bien_ban_iuu'               => true,
        );

        $quan_ly_caps = array_merge(
            $nhan_vien_caps,
            array(
                'edit_others_phieu_giam_sats'    => true,
                'delete_others_phieu_giam_sats'  => true,
                'edit_bien_ban_iuu'              => true,
                'edit_bien_ban_iuus'             => true,
                'edit_others_bien_ban_iuus'      => true,
                'edit_published_bien_ban_iuus'   => true,
                'delete_bien_ban_iuu'            => true,
                'delete_bien_ban_iuus'           => true,
                'delete_published_bien_ban_iuus' => true,
                'publish_bien_ban_iuus'          => true,
                'read_private_bien_ban_iuus'     => true,
                'edit_others_giay_san_luongs'    => true,
                'delete_others_giay_san_luongs'  => true,
                'edit_others_qlslts_cap_rois'    => true,
                'delete_others_qlslts_cap_rois'  => true,
                'delete_published_qlslts_cap_rois' => true,
            )
        );

        add_role('quan_ly_cang',   'Quản lý Cảng',   $quan_ly_caps);
        add_role('nhan_vien_cang', 'Nhân viên Cảng',  $nhan_vien_caps);

        // --- ROLE: TỔ IUU ---
        // FIX #1: Chỉ 1 vòng lặp duy nhất với bộ quyền đầy đủ nhất
        // Bản gốc có 2 vòng lặp với 2 bộ $all_module_caps khác nhau
        // → Vòng 2 ghi đè vòng 1, có thể mất quyền 'edit_published_phieu_giam_sats'
        $iuu_roles = array(
            'to_truong_iuu'  => 'Tổ trưởng tổ IUU',
            'to_pho_iuu'     => 'Tổ phó tổ IUU',
            'thanh_vien_iuu' => 'Thành viên tổ IUU',
        );

        // Bộ quyền đầy đủ nhất (gộp từ cả 2 bộ của bản gốc)
        $all_module_caps = array(
            // Nhật ký Cập - Rời
            'read_qlslts_cap_roi',
            'edit_qlslts_cap_roi',
            'delete_qlslts_cap_roi',
            'edit_qlslts_cap_rois',
            'publish_qlslts_cap_rois',
            'edit_published_qlslts_cap_rois',
            'edit_others_qlslts_cap_rois',
            'delete_qlslts_cap_rois',
            'delete_others_qlslts_cap_rois',
            'delete_published_qlslts_cap_rois',
            // Phiếu giám sát (bộ quyền đầy đủ)
            'edit_phieu_giam_sat',
            'read_phieu_giam_sat',
            'delete_phieu_giam_sat',
            'edit_phieu_giam_sats',
            'publish_phieu_giam_sats',
            'edit_others_phieu_giam_sats',
            'edit_published_phieu_giam_sats',   // Có trong vòng 1, thiếu trong vòng 2
            'delete_published_phieu_giam_sats', // Có trong vòng 1, thiếu trong vòng 2
            // Biên bản IUU
            'edit_bien_ban_iuu',
            'read_bien_ban_iuu',
            'delete_bien_ban_iuu',
            'edit_bien_ban_iuus',
            'publish_bien_ban_iuus',
            'edit_others_bien_ban_iuus',
            'edit_published_bien_ban_iuus',
            'delete_bien_ban_iuus',
            'delete_published_bien_ban_iuus',
        );

        foreach ( $iuu_roles as $role_slug => $display_name ) {
            $role_obj = get_role($role_slug);

            // Tạo role nếu chưa tồn tại
            if ( ! $role_obj ) {
                add_role($role_slug, $display_name, array('read' => true, 'level_0' => true));
                $role_obj = get_role($role_slug);
            }

            // Cấp toàn bộ quyền module cho role
            if ( $role_obj ) {
                foreach ( $all_module_caps as $cap ) {
                    $role_obj->add_cap($cap);
                }
            }
        }

        // Xử lý thêm các role IUU cũ không có display_name cố định (quan_ly_cang, nhan_vien_cang)
        // đã được xử lý ở trên nên không cần lặp lại ở đây
    }

    // =========================================================================
    // MIGRATE DỮ LIỆU LOÀI
    // =========================================================================

    public static function migrate_species_data() {
        // Đặt logic migrate hiện có tại đây nếu cần
    }

    // =========================================================================
    // TRƯỜNG HỒ SƠ NGƯỜI DÙNG
    // =========================================================================

    public function add_user_profile_fields( $user ) {
        global $wpdb;

        $table_prov    = $wpdb->prefix . 'qlslts_dm_tinh';
        $all_provinces = array();
        if ( $wpdb->get_var("SHOW TABLES LIKE '$table_prov'") == $table_prov ) {
            $all_provinces = $wpdb->get_results("SELECT * FROM $table_prov ORDER BY ten_tinh ASC");
        }
        $ma_tinh_mac_dinh = get_user_meta($user->ID, 'ma_tinh_quan_ly', true);
        ?>
        <hr />
        <h3>Thiết lập nghiệp vụ (Thông tư 81)</h3>
        <table class="form-table">
            <tr>
                <th><label for="ma_tinh_quan_ly">Mã tỉnh quản lý mặc định</label></th>
                <td>
                    <select name="ma_tinh_quan_ly" id="ma_tinh_quan_ly">
                        <option value="">-- Tự nhập tay khi làm Nhật ký --</option>
                        <?php if ( ! empty($all_provinces) ) : foreach ( $all_provinces as $p ) : ?>
                            <option value="<?php echo esc_attr($p->ma_tau); ?>" <?php selected($ma_tinh_mac_dinh, $p->ma_tau); ?>>
                                <?php echo esc_html($p->ten_tinh); ?> (<?php echo esc_html($p->ma_tau); ?>)
                            </option>
                        <?php endforeach; endif; ?>
                    </select>
                    <p class="description">Hệ thống sẽ tự động điền tiền tố này vào các biểu mẫu.</p>
                </td>
            </tr>
        </table>
        <?php

        // Chỉ Admin thấy phần phân quyền
        if ( ! current_user_can('manage_options') ) {
            return;
        }

        $ports            = get_terms(array('taxonomy' => 'cang_ca', 'hide_empty' => false));
        $user_port        = get_user_meta($user->ID, 'cang_ca_id', true);
        $qlslts_role      = get_user_meta($user->ID, 'qlslts_role', true);
        $unit_type        = get_user_meta($user->ID, 'qlslts_unit_type', true);
        $chuc_vu_iuu      = get_user_meta($user->ID, 'chuc_vu_iuu', true);
        ?>
        <h3>Phân quyền QLSLTS (Dành cho Quản trị viên)</h3>
        <table class="form-table">
            <tr>
                <th><label for="qlslts_role">Vị trí trong hệ thống</label></th>
                <td>
                    <select name="qlslts_role" id="qlslts_role">
                        <option value="">-- Chọn vị trí --</option>
                        <optgroup label="— Lãnh đạo (toàn hệ thống)">
                        <option value="giam_doc"       <?php selected($qlslts_role, 'giam_doc');       ?>>Giám đốc</option>
                        <option value="pho_giam_doc"   <?php selected($qlslts_role, 'pho_giam_doc');   ?>>Phó giám đốc</option>
                        </optgroup>
                        <optgroup label="— Cảng cá">
                        <option value="quan_ly_cang"   <?php selected($qlslts_role, 'quan_ly_cang');   ?>>Quản lý Cảng</option>
                        <option value="nhan_vien_cang" <?php selected($qlslts_role, 'nhan_vien_cang'); ?>>Nhân viên Cảng</option>
                        </optgroup>
                        <optgroup label="— Tổ IUU">
                        <option value="to_truong_iuu"  <?php selected($qlslts_role, 'to_truong_iuu');  ?>>Tổ trưởng tổ IUU</option>
                        <option value="to_pho_iuu"     <?php selected($qlslts_role, 'to_pho_iuu');     ?>>Tổ phó tổ IUU</option>
                        <option value="thanh_vien_iuu" <?php selected($qlslts_role, 'thanh_vien_iuu'); ?>>Thành viên tổ IUU</option>
                        </optgroup>
                    </select>
                </td>
            </tr>
            <tr>
                <th><label for="qlslts_unit_type">Đơn vị quản lý</label></th>
                <td>
                    <select name="qlslts_unit_type" id="qlslts_unit_type">
                        <option value="">-- Chọn đơn vị --</option>
                        <option value="cang_ca"    <?php selected($unit_type, 'cang_ca');    ?>>Cảng cá</option>
                        <option value="bien_phong" <?php selected($unit_type, 'bien_phong'); ?>>Biên phòng</option>
                        <option value="chi_cuc"    <?php selected($unit_type, 'chi_cuc');    ?>>Chi cục Thủy sản</option>
                    </select>
                </td>
            </tr>
            <tr>
                <th><label for="cang_ca_id">Cảng cá</label></th>
                <td>
                    <select name="cang_ca_id" id="cang_ca_id">
                        <option value="">-- Chọn Cảng --</option>
                        <?php if ( ! empty($ports) && ! is_wp_error($ports) ) : ?>
                            <?php foreach ( $ports as $port ) : ?>
                                <option value="<?php echo esc_attr($port->term_id); ?>" <?php selected($user_port, $port->term_id); ?>>
                                    <?php echo esc_html($port->name); ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </td>
            </tr>
            <tr>
                <th><label for="chuc_vu_iuu">Chức vụ trong tổ IUU (nếu có)</label></th>
                <td>
                    <input type="text" name="chuc_vu_iuu" id="chuc_vu_iuu"
                           value="<?php echo esc_attr($chuc_vu_iuu); ?>" class="regular-text">
                </td>
            </tr>
        </table>
        <?php
    }

    /**
     * Lưu trường hồ sơ người dùng.
     *
     * FIX #5: Thêm check_admin_referer() để chống CSRF.
     * Bản gốc chỉ kiểm tra capability nhưng không xác thực nonce.
     */
    public function save_user_profile_fields( $user_id ) {
        if ( ! current_user_can('edit_user', $user_id) ) {
            return;
        }

        // FIX #5: Xác thực nonce — WordPress tự tạo nonce này trên trang profile
        check_admin_referer('update-user_' . $user_id);

        $fields = array(
            'cang_ca_id',
            'qlslts_role',
            'qlslts_unit_type',
            'bien_phong_id',
            'to_iuu_cang_id',
            'don_vi_thuoc_iuu',
            'chuc_vu_cang_ca',
            'chuc_vu_iuu',
            'ma_tinh_quan_ly',
        );

        foreach ( $fields as $field ) {
            if ( isset($_POST[$field]) ) {
                update_user_meta($user_id, $field, sanitize_text_field($_POST[$field]));
            }
        }

        // Tự động đồng bộ cờ phân loại nhân sự từ các trường vừa lưu.
        // Đây là fix để user gán qua trang Profile WP cũng xuất hiện đúng
        // trong module "Nhân sự BQL Cảng" và "Thành viên Tổ IUU".
        $new_unit   = sanitize_text_field($_POST['qlslts_unit_type'] ?? '');
        $new_role   = sanitize_text_field($_POST['qlslts_role']      ?? '');
        $iuu_cang   = sanitize_text_field($_POST['to_iuu_cang_id']   ?? '');
        $don_vi_iuu = sanitize_text_field($_POST['don_vi_thuoc_iuu'] ?? '');

        if ( $new_unit === 'cang_ca' || in_array($new_role, array('quan_ly_cang', 'nhan_vien_cang'), true) ) {
            update_user_meta($user_id, 'qlslts_is_bql_staff', '1');
        }

        if ( in_array($new_role, array('to_truong_iuu', 'to_pho_iuu', 'thanh_vien_iuu'), true)
             || ! empty($iuu_cang)
             || ! empty($don_vi_iuu)
             || in_array($new_unit, array('bien_phong', 'chi_cuc'), true)
        ) {
            update_user_meta($user_id, 'qlslts_is_iuu_staff', '1');
        }
    }

    // =========================================================================
    // REST API
    // =========================================================================

    public function register_rest_endpoints() {
        register_rest_route('qlslts/v1', '/gssl-by-tau-ngay', array(
            'methods'             => 'GET',
            'callback'            => array($this, 'rest_get_gssl_by_tau_ngay'),
            'permission_callback' => array($this, 'rest_can_read_bien_ban'),
            'args'                => array(
                'so_dk' => array(
                    'required'          => true,
                    'sanitize_callback' => 'sanitize_text_field',
                    'description'       => 'Số đăng ký tàu (ví dụ: NA-12345-TS)',
                    'type'              => 'string',
                ),
                'ngay' => array(
                    'required'          => true,
                    'sanitize_callback' => 'sanitize_text_field',
                    'description'       => 'Ngày dạng Y-m-d (ví dụ: 2025-11-12)',
                    'type'              => 'string',
                ),
            ),
        ));
    }

    public function rest_can_read_bien_ban( $request ) {
        if ( ! is_user_logged_in() ) return false;
        if ( function_exists('qlslts_user_can_access_form') ) {
            return qlslts_user_can_access_form('bien_ban') ? true : false;
        }
        return current_user_can('read');
    }

    /**
     * FIX #6: Thêm sanitize_text_field() cho $so_dang_ky từ REST request.
     */
    public function rest_get_gssl_by_tau_ngay( WP_REST_Request $request ) {
        global $wpdb;

        // FIX #6: sanitize_text_field() đảm bảo đầu vào sạch
        $so_dang_ky = sanitize_text_field(trim($request->get_param('so_dk')));
        $ngay_input = sanitize_text_field(trim($request->get_param('ngay')));

        if ( $so_dang_ky === '' || $ngay_input === '' ) {
            return new WP_Error('invalid_params', 'Thiếu tham số so_dk hoặc ngay.', array('status' => 400));
        }

        $date_ts = strtotime($ngay_input);
        if ( ! $date_ts ) {
            return new WP_Error('invalid_date', 'Tham số "ngay" không hợp lệ. Định dạng đúng: Y-m-d.', array('status' => 400));
        }
        $ngay_norm = date('Y-m-d', $date_ts);

        $query = new WP_Query(array(
            'post_type'      => 'phieu_giam_sat',
            'post_status'    => 'publish',
            'posts_per_page' => 1,
            'orderby'        => 'ID',
            'order'          => 'DESC',
            'meta_query'     => array(
                'relation' => 'AND',
                array('key' => 'so_dang_ky',     'value' => $so_dang_ky),
                array('key' => 'thoi_gian_ngay', 'value' => $ngay_norm),
            ),
        ));

        if ( ! $query->have_posts() ) {
            return new WP_Error(
                'not_found',
                'Không tìm thấy Phiếu giám sát phù hợp (theo Số đăng ký và Ngày).',
                array('status' => 404)
            );
        }

        $post_id = $query->posts[0]->ID;

        $meta = array(
            'so_dang_ky'            => get_post_meta($post_id, 'so_dang_ky', true),
            'thoi_gian_ngay'        => get_post_meta($post_id, 'thoi_gian_ngay', true),
            'thoi_gian_gio_phut'    => get_post_meta($post_id, 'thoi_gian_gio_phut', true),
            'chu_tau'               => get_post_meta($post_id, 'chu_tau', true),
            'dia_chi_chu_tau'       => get_post_meta($post_id, 'dia_chi', true),
            'thuyen_truong'         => get_post_meta($post_id, 'thuyen_truong', true),
            'dia_chi_thuyen_truong' => get_post_meta($post_id, 'dia_chi_thuyen_truong', true),
            'nghe_khai_thac'        => get_post_meta($post_id, 'nghe_khai_thac', true),
        );

        $table = $wpdb->prefix . 'qlslts_san_luong';
        $rows  = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT ten_loai, sl_khai_bao, sl_giam_sat FROM {$table} WHERE phieu_id = %d ORDER BY id ASC",
                $post_id
            ),
            ARRAY_A
        );

        $species = array();
        if ( is_array($rows) ) {
            foreach ( $rows as $r ) {
                $species[] = array(
                    'ten_loai'    => (string) ($r['ten_loai']    ?? ''),
                    'sl_khai_bao' => (float)  ($r['sl_khai_bao'] ?? 0),
                    'sl_giam_sat' => (float)  ($r['sl_giam_sat'] ?? 0),
                );
            }
        }

        return new WP_REST_Response(array(
            'post_id' => (int) $post_id,
            'meta'    => $meta,
            'species' => $species,
        ), 200);
    }

    // =========================================================================
    // AJAX: TÌM GIẤY SẢN LƯỢNG
    // =========================================================================

    /**
     * FIX #3: Kiểm tra strtotime() trả về false trước khi gọi date().
     * Bản gốc không kiểm tra → date('d/m/Y', false) = '01/01/1970'.
     */
    public function ajax_get_data_gsl_by_vessel() {
        check_ajax_referer('get_gsl_nonce', 'security');

        $so_dk     = strtoupper(sanitize_text_field(trim($_POST['so_dk'] ?? '')));
        $ngay_nhap = sanitize_text_field($_POST['ngay'] ?? '');

        $current_user_id = get_current_user_id();
        $user_port_id    = get_user_meta($current_user_id, 'cang_ca_id', true);

        if ( empty($so_dk) || empty($ngay_nhap) ) {
            wp_send_json_error('Vui lòng nhập đủ số hiệu tàu và chọn ngày.');
        }

        // FIX #3: Kiểm tra ngày hợp lệ trước khi dùng
        $timestamp = strtotime($ngay_nhap);
        if ( ! $timestamp ) {
            wp_send_json_error('Ngày không hợp lệ. Vui lòng chọn lại.');
        }

        $ngay_chuan_gsl = date('d/m/Y', $timestamp);

        $args = array(
            'post_type'      => 'giay_san_luong',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'meta_query'     => array(
                'relation' => 'AND',
                array('key' => 'so_hieu_1', 'value' => $so_dk,          'compare' => 'LIKE'),
                array('key' => 'thoi_gian', 'value' => $ngay_chuan_gsl, 'compare' => '='),
            ),
        );

        $query     = new WP_Query($args);
        $found_match = false;

        if ( $query->have_posts() ) {
            foreach ( $query->posts as $post ) {
                $pid = $post->ID;

                // Kiểm tra điều kiện cùng cảng
                $author_port = get_user_meta($post->post_author, 'cang_ca_id', true);
                if ( $author_port != $user_port_id && ! current_user_can('manage_options') ) {
                    continue;
                }

                $result = array(
                    'chu_tau'   => get_post_meta($pid, 'chu_tau', true),
                    'ngay_lap'  => $ngay_chuan_gsl,
                    'loai_data' => array(),
                );

                for ( $i = 1; $i <= 7; $i++ ) {
                    $ten    = get_post_meta($pid, "ten_loai_$i", true);
                    $kl_raw = get_post_meta($pid, "kl_1_$i", true);

                    if ( ! empty($ten) ) {
                        if ( strpos($kl_raw, '=') !== false ) {
                            $parts    = explode('=', $kl_raw);
                            $kl_clean = preg_replace('/[^0-9.]/', '', end($parts));
                        } else {
                            $kl_clean = preg_replace('/[^0-9.]/', '', $kl_raw);
                        }
                        $result['loai_data'][] = array('ten' => $ten, 'kl' => $kl_clean);
                    }
                }

                $found_match = true;
                wp_send_json_success($result);
                break;
            }

            if ( ! $found_match ) {
                wp_send_json_error("Tìm thấy tàu $so_dk nhưng bản ghi này thuộc Cảng cá khác.");
            }
        } else {
            wp_send_json_error("Không tìm thấy Giấy sản lượng nào của tàu $so_dk vào ngày $ngay_chuan_gsl.");
        }
    }

    // =========================================================================
    // TRƯỜNG MỞ RỘNG CẢNG CÁ
    // =========================================================================

    public function add_cang_ca_extra_fields() {
        $co_quan_terms = get_terms(array('taxonomy' => 'co_quan', 'hide_empty' => false));
        ?>
        <div class="form-field">
            <label for="qlslts_co_quan_id">Thuộc Cơ quan / Đơn vị</label>
            <select name="qlslts_co_quan_id" id="qlslts_co_quan_id">
                <option value="">-- Chọn Cơ quan chủ quản (Không bắt buộc) --</option>
                <?php if ( ! is_wp_error($co_quan_terms) ) : foreach ( $co_quan_terms as $cq ) : ?>
                    <option value="<?php echo esc_attr($cq->term_id); ?>"><?php echo esc_html($cq->name); ?></option>
                <?php endforeach; endif; ?>
            </select>
            <p>Cảng/Bến này sẽ trực thuộc đơn vị quản lý này.</p>
        </div>
        <div class="form-field form-required">
            <label for="qlslts_dia_chi_1">Địa chỉ thứ nhất (Bắt buộc)</label>
            <input type="text" name="qlslts_dia_chi_1" id="qlslts_dia_chi_1" value="" required aria-required="true">
            <p>Địa chỉ cụ thể hiển thị trên bản in.</p>
        </div>
        <div class="form-field">
            <label for="qlslts_dia_chi_2">Địa chỉ thứ hai (Tùy chọn)</label>
            <input type="text" name="qlslts_dia_chi_2" id="qlslts_dia_chi_2" value="">
        </div>
        <?php
    }

    public function edit_cang_ca_extra_fields( $term, $taxonomy ) {
        $co_quan_id    = get_term_meta($term->term_id, 'qlslts_co_quan_id', true);
        $dia_chi_1     = get_term_meta($term->term_id, 'qlslts_dia_chi_1',  true);
        $dia_chi_2     = get_term_meta($term->term_id, 'qlslts_dia_chi_2',  true);
        $co_quan_terms = get_terms(array('taxonomy' => 'co_quan', 'hide_empty' => false));
        ?>
        <tr class="form-field">
            <th scope="row"><label for="qlslts_co_quan_id">Thuộc Cơ quan / Đơn vị</label></th>
            <td>
                <select name="qlslts_co_quan_id" id="qlslts_co_quan_id" style="width:95%;">
                    <option value="">-- Chọn Cơ quan chủ quản (Không bắt buộc) --</option>
                    <?php if ( ! is_wp_error($co_quan_terms) ) : foreach ( $co_quan_terms as $cq ) : ?>
                        <option value="<?php echo esc_attr($cq->term_id); ?>" <?php selected($co_quan_id, $cq->term_id); ?>>
                            <?php echo esc_html($cq->name); ?>
                        </option>
                    <?php endforeach; endif; ?>
                </select>
            </td>
        </tr>
        <tr class="form-field form-required">
            <th scope="row"><label for="qlslts_dia_chi_1">Địa chỉ thứ nhất (Bắt buộc)</label></th>
            <td>
                <input type="text" name="qlslts_dia_chi_1" id="qlslts_dia_chi_1"
                       value="<?php echo esc_attr($dia_chi_1); ?>" required style="width:95%;">
            </td>
        </tr>
        <tr class="form-field">
            <th scope="row"><label for="qlslts_dia_chi_2">Địa chỉ thứ hai (Tùy chọn)</label></th>
            <td>
                <input type="text" name="qlslts_dia_chi_2" id="qlslts_dia_chi_2"
                       value="<?php echo esc_attr($dia_chi_2); ?>" style="width:95%;">
            </td>
        </tr>
        <?php
    }

    public function save_cang_ca_extra_fields( $term_id ) {
        if ( isset($_POST['qlslts_co_quan_id']) ) {
            update_term_meta($term_id, 'qlslts_co_quan_id', sanitize_text_field($_POST['qlslts_co_quan_id']));
        }
        if ( isset($_POST['qlslts_dia_chi_1']) ) {
            $addr1 = sanitize_text_field($_POST['qlslts_dia_chi_1']);
            update_term_meta($term_id, 'qlslts_dia_chi_1',    $addr1);
            update_term_meta($term_id, 'qlslts_dia_chi_cang', $addr1);
        }
        if ( isset($_POST['qlslts_dia_chi_2']) ) {
            update_term_meta($term_id, 'qlslts_dia_chi_2', sanitize_text_field($_POST['qlslts_dia_chi_2']));
        }
    }
}

// =============================================================================
// HELPER KIỂM TRA QUYỀN SỬ DỤNG BIỂU MẪU (FRONTEND)
// =============================================================================

if ( ! function_exists('qlslts_user_can_access_form') ) {
    /**
     * Kiểm tra quyền sử dụng biểu mẫu theo 2 lớp:
     * 1. Lịch trực hôm nay (ưu tiên): nếu có lịch → chỉ được dùng form tương ứng.
     * 2. Phân quyền theo vai trò (fallback): khi không có lịch trực hôm nay.
     *
     * Lịch trực cảng  → chỉ: giay_san_luong, phieu_giam_sat
     * Lịch trực tổ IUU → chỉ: bien_ban
     */
    function qlslts_user_can_access_form( $form_type ) {
        $user_id = get_current_user_id();
        if ( ! $user_id ) return false;

        $cang_ca_id       = get_user_meta($user_id, 'cang_ca_id',       true);
        $qlslts_role      = get_user_meta($user_id, 'qlslts_role',      true);
        $unit_type        = get_user_meta($user_id, 'qlslts_unit_type', true);
        $to_iuu_cang_id   = get_user_meta($user_id, 'to_iuu_cang_id',   true);
        $don_vi_thuoc_iuu = get_user_meta($user_id, 'don_vi_thuoc_iuu', true);

        // ── LỚP 1: Kiểm tra lịch trực hôm nay ───────────────────────────────
        if ( class_exists('QLSLTS_Lich_Truc') ) {
            $cang_id_for_check = (int) $cang_ca_id;
            if ( ! $cang_id_for_check ) $cang_id_for_check = (int) $to_iuu_cang_id;

            if ( $cang_id_for_check ) {
                $duty_today = QLSLTS_Lich_Truc::get_user_duty_today($user_id, $cang_id_for_check);

                if ( $duty_today === 'cang_ca' ) {
                    // Hôm nay trực cảng → chỉ được Giấy GS + Phiếu GS
                    if ( $form_type === 'giay_san_luong' ) return true;
                    if ( $form_type === 'phieu_giam_sat' ) return true;
                    return false; // Chặn biên bản
                }

                if ( $duty_today === 'to_iuu' ) {
                    // Hôm nay trực IUU → chỉ được Biên bản
                    if ( $form_type === 'bien_ban' ) return true;
                    return false; // Chặn Giấy GS + Phiếu GS
                }
                // duty_today === '' → không có lịch hôm nay → chuyển sang lớp 2
            }
        }

        // ── LỚP 2: Phân quyền theo vai trò (fallback) ────────────────────────
        $is_cang_user = ( ! empty($cang_ca_id) && $unit_type === 'cang_ca' );

        $is_iuu_role = in_array($qlslts_role, array('to_truong_iuu', 'to_pho_iuu', 'thanh_vien_iuu'), true);
        $is_iuu_member = (
            $is_iuu_role
            || ! empty($to_iuu_cang_id)
            || ! empty($don_vi_thuoc_iuu)
            || in_array($unit_type, array('bien_phong', 'chi_cuc'), true)
        );

        // Nhân viên giám sát sản lượng: thuộc cảng VÀ KHÔNG thuộc tổ IUU
        $is_san_luong_staff = $is_cang_user && ! $is_iuu_member;

        if ( $form_type === 'giay_san_luong' ) return $is_san_luong_staff;
        if ( $form_type === 'phieu_giam_sat' ) return $is_san_luong_staff;
        if ( $form_type === 'bien_ban' )       return $is_iuu_member;

        return false;
    }
}

if ( ! function_exists('qlslts_build_user_unit_label') ) {
    function qlslts_build_user_unit_label( $user_id ) {
        $unit_type   = get_user_meta($user_id, 'qlslts_unit_type', true);
        $cang_ca_id  = get_user_meta($user_id, 'cang_ca_id',       true);
        $bien_phong  = get_user_meta($user_id, 'bien_phong_id',    true);
        $label_parts = array();

        switch ( $unit_type ) {
            case 'cang_ca':
                $label_parts[] = 'Cảng cá';
                if ( $cang_ca_id ) {
                    $term = get_term((int)$cang_ca_id, 'cang_ca');
                    if ( $term && ! is_wp_error($term) ) {
                        $label_parts[] = $term->name;
                    }
                }
                break;
            case 'bien_phong':
                $label_parts[] = 'Biên phòng';
                if ( $bien_phong ) $label_parts[] = $bien_phong;
                break;
            case 'chi_cuc':
                $label_parts[] = 'Chi cục Thủy sản & Kiểm ngư';
                break;
        }

        return implode(' - ', $label_parts);
    }
}

if ( ! function_exists('qlslts_normalize_registration') ) {
    function qlslts_normalize_registration( $so_dang_ky ) {
        $sdk = strtoupper( sanitize_text_field( (string) $so_dang_ky ) );
        $sdk = preg_replace('/\s+/', '', $sdk);
        return $sdk;
    }
}

if ( ! function_exists('qlslts_has_recent_gsl_by_registration') ) {
    /**
     * Kiểm tra tàu đã có Giấy ghi chép sản lượng trong N giờ gần nhất hay chưa.
     */
    function qlslts_has_recent_gsl_by_registration( $so_dang_ky, $hours = 48 ) {
        $sdk = qlslts_normalize_registration( $so_dang_ky );
        if ( $sdk === '' ) return false;

        $hours = max(1, (int) $hours);
        $from_ts = current_time('timestamp') - ( $hours * HOUR_IN_SECONDS );
        $from_date = date('Y-m-d H:i:s', $from_ts);

        $query = new WP_Query(array(
            'post_type'      => 'giay_san_luong',
            'post_status'    => 'publish',
            'posts_per_page' => 1,
            'no_found_rows'  => true,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'date_query'     => array(
                array(
                    'after'     => $from_date,
                    'inclusive' => true,
                    'column'    => 'post_date',
                ),
            ),
            'meta_query'     => array(
                'relation' => 'OR',
                array(
                    'key'     => 'so_dang_ky',
                    'value'   => $sdk,
                    'compare' => '=',
                ),
                array(
                    'key'     => 'so_hieu_1',
                    'value'   => $sdk,
                    'compare' => '=',
                ),
            ),
        ));

        $found = $query->have_posts();
        wp_reset_postdata();
        return $found;
    }
}

if ( ! function_exists('qlslts_add_form_guard_log') ) {
    /**
     * Ghi log từ chối lập hồ sơ do thiếu GSL trong 48h.
     */
    function qlslts_add_form_guard_log( $form_type, $so_dang_ky, $reason, $context = array() ) {
        $option_key = 'qlslts_form_guard_logs';
        $logs = get_option($option_key, array());
        if ( ! is_array($logs) ) $logs = array();

        $user = wp_get_current_user();
        $entry = array(
            'time'         => current_time('mysql'),
            'user_id'      => get_current_user_id(),
            'user_login'   => $user && $user->exists() ? (string) $user->user_login : '',
            'display_name' => $user && $user->exists() ? (string) $user->display_name : '',
            'form_type'    => sanitize_key((string) $form_type),
            'so_dang_ky'   => qlslts_normalize_registration($so_dang_ky),
            'reason'       => sanitize_text_field((string) $reason),
            'context'      => is_array($context) ? array_map('sanitize_text_field', $context) : array(),
            'ip'           => isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field((string) $_SERVER['REMOTE_ADDR']) : '',
        );

        array_unshift($logs, $entry);
        if ( count($logs) > 500 ) {
            $logs = array_slice($logs, 0, 500);
        }
        update_option($option_key, $logs, false);
    }
}

if ( ! function_exists('qlslts_get_form_guard_logs') ) {
    /**
     * Lấy danh sách log từ chối gần nhất.
     */
    function qlslts_get_form_guard_logs( $limit = 200 ) {
        $logs = get_option('qlslts_form_guard_logs', array());
        if ( ! is_array($logs) ) return array();
        $limit = max(1, (int) $limit);
        return array_slice($logs, 0, $limit);
    }
}

// =============================================================================
// FIX #4: KHÔNG CÒN HOOK admin_init GÁN QUYỀN Ở ĐÂY NỮA
// Logic gán quyền đã được chuyển toàn bộ vào check_version_and_upgrade()
// để chỉ chạy 1 lần khi nâng cấp phiên bản, không chạy mỗi request admin.
// =============================================================================