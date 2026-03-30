<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Class QLSLTS_Human_Resources
 *
 * Sửa lỗi:
 *  - FIX #1: Kiểm tra WP_Error sau wp_insert_user() / wp_update_user().
 *  - FIX #2: Kiểm tra is_wp_error() trước khi truy cập ->name của get_term().
 *  - FIX #3: Thêm @set_time_limit(0) và chunking 500 user/lần trong migration.
 *  - FIX #4: sanitize_key() cho $_GET['page'] trong toàn bộ URL tạo link.
 *  - FIX #5: Xóa 2 biến $page_to_return / $page_now thừa, chỉ giữ $redirect_page.
 */
class QLSLTS_Human_Resources {

    private static $instance = null;

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('admin_init', array($this, 'run_migration_v6'));
        add_action('init',       array($this, 'register_structure'));
        add_action('admin_init', array($this, 'handle_save_hr'));
        add_action('admin_init', array($this, 'handle_set_designation'));
        add_action('admin_init', array($this, 'run_migration_v2'));
        add_action('admin_init', array($this, 'run_migration_v4'));
        add_action('admin_init', array($this, 'run_migration_v5'));
    }

    // =========================================================================
    // PHẦN 1: CẤU TRÚC DỮ LIỆU (TAXONOMY CƠ QUAN)
    // =========================================================================

    public function register_structure() {
        register_taxonomy('co_quan', 'user', array(
            'labels' => array(
                'name'          => 'Cơ quan / Đơn vị',
                'singular_name' => 'Cơ quan',
                'menu_name'     => 'Danh mục Cơ quan',
                'all_items'     => 'Tất cả Cơ quan',
                'edit_item'     => 'Sửa Cơ quan',
                'update_item'   => 'Cập nhật Cơ quan',
                'add_new_item'  => 'Thêm Cơ quan mới',
            ),
            'hierarchical'      => true,
            'public'            => false,
            'show_ui'           => true,
            'show_admin_column' => true,
            'show_in_nav_menus' => false,
        ));
    }

    // =========================================================================
    // PHẦN 2: MIGRATION DỮ LIỆU CŨ
    // =========================================================================

    /**
     * FIX #3: Thêm @set_time_limit(0) và chunking 500 user/lần.
     * Bản gốc gọi get_users(number=-1) rồi lặp trực tiếp → timeout trên host yếu với 1000+ user.
     */
    public function run_migration_v2() {
        if ( isset($_REQUEST['action']) && $_REQUEST['action'] === 'export_excel19' ) return;
        if ( get_option('qlslts_hr_migrated_v2_done') ) return;

        @set_time_limit(0); // FIX #3

        // Tạo các cơ quan mặc định
        $defaults = array(
            'bql'        => 'Ban Quản lý Cảng cá',
            'bien_phong' => 'Bộ đội Biên phòng',
            'chi_cuc'    => 'Chi cục Thủy sản & KN',
            'cong_an'    => 'Công an',
            'dia_phuong' => 'UBND Xã/Phường',
        );

        $term_ids = array();
        foreach ( $defaults as $slug => $name ) {
            $term = term_exists($name, 'co_quan');
            if ( ! $term ) {
                $term = wp_insert_term($name, 'co_quan', array('slug' => $slug));
            }
            if ( ! is_wp_error($term) ) {
                $term_ids[$slug] = isset($term['term_id']) ? $term['term_id'] : $term;
            }
        }

        // FIX #3: Lấy ID trước, xử lý theo từng chunk 500
        $all_ids = get_users(array(
            'meta_key'     => 'qlslts_role',
            'meta_compare' => 'EXISTS',
            'number'       => -1,
            'fields'       => 'ID',
        ));

        foreach ( array_chunk($all_ids, 500) as $chunk ) {
            $users = get_users(array('include' => $chunk, 'number' => count($chunk)));

            foreach ( $users as $u ) {
                $old_role = get_user_meta($u->ID, 'qlslts_role',      true);
                $old_unit = get_user_meta($u->ID, 'qlslts_unit_type', true);

                $co_quan_id = 0;
                if ( $old_unit === 'cang_ca'    && isset($term_ids['bql']) )        $co_quan_id = $term_ids['bql'];
                if ( $old_unit === 'bien_phong' && isset($term_ids['bien_phong']) ) $co_quan_id = $term_ids['bien_phong'];
                if ( $old_unit === 'chi_cuc'    && isset($term_ids['chi_cuc']) )    $co_quan_id = $term_ids['chi_cuc'];
                if ( ! $co_quan_id ) {
                    $co_quan_id = ( strpos($old_role, 'cang') !== false )
                        ? ( $term_ids['bql']        ?? 0 )
                        : ( $term_ids['bien_phong'] ?? 0 );
                }
                if ( $co_quan_id ) wp_set_object_terms($u->ID, (int)$co_quan_id, 'co_quan');

                $main_job = 'nhan_vien_cang';
                $iuu_job  = 'khong_tham_gia';
                switch ( $old_role ) {
                    case 'quan_ly_cang':   $main_job = 'quan_ly_cang'; break;
                    case 'nhan_vien_cang': $main_job = 'nhan_vien_cang'; break;
                    case 'to_truong_iuu':  $main_job = 'can_bo_phoi_hop'; $iuu_job = 'to_truong'; break;
                    case 'thanh_vien_iuu': $main_job = 'can_bo_phoi_hop'; $iuu_job = 'thanh_vien'; break;
                }

                update_user_meta($u->ID, 'qlslts_main_job', $main_job);
                update_user_meta($u->ID, 'qlslts_iuu_job',  $iuu_job);

                if ( $old_unit === 'cang_ca' ) update_user_meta($u->ID, 'qlslts_is_bql_staff', '1');
                if ( $iuu_job  !== 'khong_tham_gia' ) update_user_meta($u->ID, 'qlslts_is_iuu_staff', '1');
            }
        }

        update_option('qlslts_hr_migrated_v2_done', 1);
    }

    /**
     * FIX #3: Thêm set_time_limit và chunking cho migration v4.
     */
    public function run_migration_v4() {
        if ( isset($_REQUEST['action']) && $_REQUEST['action'] === 'export_excel19' ) return;
        if ( get_option('qlslts_hr_migrated_v4_done') ) return;

        @set_time_limit(0); // FIX #3

        $all_ids = get_users(array('fields' => 'ID', 'number' => -1));

        foreach ( array_chunk($all_ids, 500) as $chunk ) { // FIX #3: chunking
            foreach ( $chunk as $user_id ) {
                $role    = get_user_meta($user_id, 'qlslts_role',      true);
                $unit    = get_user_meta($user_id, 'qlslts_unit_type', true);
                $iuu_job = get_user_meta($user_id, 'qlslts_iuu_job',   true);

                $is_iuu = (
                    in_array($role,    array('to_truong_iuu', 'thanh_vien_iuu'))
                    || in_array($unit, array('bien_phong', 'chi_cuc'))
                    || in_array($iuu_job, array('to_truong', 'to_pho', 'thanh_vien'))
                );
                if ( $is_iuu ) update_user_meta($user_id, 'qlslts_is_iuu_staff', '1');

                $is_bql = (
                    in_array($role, array('quan_ly_cang', 'nhan_vien_cang'))
                    || $unit === 'cang_ca'
                );
                if ( $is_bql ) update_user_meta($user_id, 'qlslts_is_bql_staff', '1');
            }
        }

        update_option('qlslts_hr_migrated_v4_done', 1);
    }

    /**
     * Migration v5: Đồng bộ cờ qlslts_is_bql_staff / qlslts_is_iuu_staff
     * cho toàn bộ user đã gán qua trang WP Profile (không qua form HR).
     * Chạy một lần duy nhất, sau đó không chạy lại.
     */
    public function run_migration_v5() {
        if ( get_option('qlslts_hr_migrated_v5_done') ) return;

        @set_time_limit(0);

        // Đặt cờ BQL cho user có unit_type=cang_ca hoặc role cảng
        $bql_ids = get_users(array(
            'fields' => 'ID',
            'number' => -1,
            'meta_query' => array(
                'relation' => 'OR',
                array('key' => 'qlslts_unit_type', 'value' => 'cang_ca', 'compare' => '='),
                array('key' => 'qlslts_role', 'value' => array('quan_ly_cang', 'nhan_vien_cang'), 'compare' => 'IN'),
            ),
        ));
        foreach ( array_chunk($bql_ids, 500) as $chunk ) {
            foreach ( $chunk as $uid ) {
                if ( ! get_user_meta($uid, 'qlslts_is_bql_staff', true) ) {
                    update_user_meta($uid, 'qlslts_is_bql_staff', '1');
                }
            }
        }

        // Đặt cờ IUU cho user có role IUU, hoặc to_iuu_cang_id / don_vi_thuoc_iuu
        $iuu_ids = get_users(array(
            'fields' => 'ID',
            'number' => -1,
            'meta_query' => array(
                'relation' => 'OR',
                array('key' => 'qlslts_role', 'value' => array('to_truong_iuu', 'to_pho_iuu', 'thanh_vien_iuu'), 'compare' => 'IN'),
                array('key' => 'to_iuu_cang_id',   'value' => '', 'compare' => '!='),
                array('key' => 'don_vi_thuoc_iuu',  'value' => '', 'compare' => '!='),
                array('key' => 'qlslts_unit_type',  'value' => array('bien_phong', 'chi_cuc'), 'compare' => 'IN'),
            ),
        ));
        foreach ( array_chunk($iuu_ids, 500) as $chunk ) {
            foreach ( $chunk as $uid ) {
                if ( ! get_user_meta($uid, 'qlslts_is_iuu_staff', true) ) {
                    update_user_meta($uid, 'qlslts_is_iuu_staff', '1');
                }
            }
        }

        update_option('qlslts_hr_migrated_v5_done', 1);
    }

    /**
     * Migration v6: Backfill user_meta chỉ định từ term_meta hiện có.
     *
     * Đọc toàn bộ cảng cá, lấy qlslts_phu_trach_id và qlslts_to_truong_iuu_id,
     * sau đó ghi tương ứng vào user_meta của người được chỉ định:
     *   qlslts_phu_trach_cang_id  = $cang_id
     *   qlslts_to_truong_cang_id  = $cang_id
     *
     * Điều này cho phép can_manage_loai() kiểm tra nhanh qua user_meta
     * mà không cần truy vấn term_meta mỗi lần.
     */
    public function run_migration_v6() {
        if ( get_option('qlslts_hr_migrated_v6_done') ) return;

        $all_cangs = get_terms(array(
            'taxonomy'   => 'cang_ca',
            'hide_empty' => false,
            'fields'     => 'all',
            'number'     => 0,
        ));

        if ( is_wp_error($all_cangs) || empty($all_cangs) ) {
            update_option('qlslts_hr_migrated_v6_done', 1);
            return;
        }

        foreach ( $all_cangs as $cang ) {
            $cang_id = (int) $cang->term_id;

            // Phụ trách cảng
            $phu_trach_id = (int) get_term_meta($cang_id, 'qlslts_phu_trach_id', true);
            if ( $phu_trach_id > 0 ) {
                update_user_meta($phu_trach_id, 'qlslts_phu_trach_cang_id', $cang_id);
            }

            // Tổ trưởng IUU
            $to_truong_id = (int) get_term_meta($cang_id, 'qlslts_to_truong_iuu_id', true);
            if ( $to_truong_id > 0 ) {
                update_user_meta($to_truong_id, 'qlslts_to_truong_cang_id', $cang_id);
            }
        }

        update_option('qlslts_hr_migrated_v6_done', 1);
    }

    // =========================================================================
    // PHẦN 3: MENU & GIAO DIỆN ADMIN
    // =========================================================================

    public function add_hr_menu() {
        // Để trống — menu đã được đăng ký tập trung tại class-qlslts-admin.php
    }

    public function render_main_page($view_mode = 'all') {
        $action = isset($_GET['action']) ? sanitize_key($_GET['action']) : 'list';
        if ( $action === 'add' || ($action === 'edit' && isset($_GET['id'])) ) {
            $this->render_form();
        } else {
            $this->render_list($view_mode);
        }
    }

    /**
     * HIỂN THỊ DANH SÁCH NHÂN SỰ
     *
     * FIX #2: Kiểm tra is_wp_error() trước khi truy cập ->name của get_term().
     * FIX #4: sanitize_key() cho $_GET['page'] trong URL tạo link.
     */
    private function render_list($view_mode = 'all') {
        // FIX #4: Sanitize page slug một lần, dùng lại xuyên suốt hàm
        $current_page   = isset($_GET['page']) ? sanitize_key($_GET['page']) : 'qlslts-main';
        $filter_co_quan = isset($_GET['co_quan_id']) ? intval($_GET['co_quan_id']) : 0;
        $filter_cang    = isset($_GET['cang_ca_id'])  ? intval($_GET['cang_ca_id'])  : 0;
        $search         = isset($_GET['s'])            ? sanitize_text_field($_GET['s']) : '';

        $args = array(
            'orderby'    => 'display_name',
            'order'      => 'ASC',
            'search'     => $search ? "*{$search}*" : '',
            'meta_query' => array('relation' => 'AND'),
        );

        if ( $view_mode === 'bql_only' ) {
            // Hiển thị user nếu có cờ qlslts_is_bql_staff=1 HOẶC unit_type=cang_ca
            // (fix: user gán qua trang WP Profile không có cờ nhưng vẫn phải hiện)
            $args['meta_query'][] = array(
                'relation' => 'OR',
                array('key' => 'qlslts_is_bql_staff', 'value' => '1', 'compare' => '='),
                array('key' => 'qlslts_unit_type',    'value' => 'cang_ca', 'compare' => '='),
                array('key' => 'qlslts_role',          'value' => array('quan_ly_cang', 'nhan_vien_cang'), 'compare' => 'IN'),
            );
        } elseif ( $view_mode === 'iuu_only' ) {
            // Hiển thị user nếu có cờ qlslts_is_iuu_staff=1 HOẶC có role/unit IUU
            $args['meta_query'][] = array(
                'relation' => 'OR',
                array('key' => 'qlslts_is_iuu_staff', 'value' => '1', 'compare' => '='),
                array('key' => 'qlslts_role', 'value' => array('to_truong_iuu', 'to_pho_iuu', 'thanh_vien_iuu'), 'compare' => 'IN'),
                array('key' => 'to_iuu_cang_id', 'value' => '', 'compare' => '!='),
                array('key' => 'don_vi_thuoc_iuu', 'value' => '', 'compare' => '!='),
            );
        }

        if ( $filter_cang ) {
            $args['meta_query'][] = array('key' => 'cang_ca_id', 'value' => $filter_cang);
        }

        if ( $filter_co_quan ) {
            $user_ids = get_objects_in_term($filter_co_quan, 'co_quan');
            $args['include'] = ! empty($user_ids) ? $user_ids : array(0);
        }

        $users      = get_users($args);
        $ds_co_quan = get_terms(array('taxonomy' => 'co_quan', 'hide_empty' => false));
        $ds_cang    = get_terms(array('taxonomy' => 'cang_ca', 'hide_empty' => false));

        $map_jobs = array(
            'giam_doc'        => 'Giám đốc',      'pho_giam_doc'    => 'Phó GĐ',
            'truong_phong'    => 'Trưởng phòng',  'pho_phong'       => 'Phó phòng',
            'quan_ly_cang'    => 'Quản lý Cảng',  'nhan_vien_cang'  => 'Nhân viên',
            'can_bo_phoi_hop' => 'Cán bộ phối hợp',
        );
        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline">
                <?php
                if ( $view_mode === 'bql_only' )   echo 'Nhân sự Ban Quản lý Cảng';
                elseif ( $view_mode === 'iuu_only' ) echo 'Thành viên Tổ IUU (Liên ngành)';
                else echo 'Danh sách Nhân sự';
                ?>
            </h1>
            <a href="<?php echo esc_url(admin_url('admin.php?page=' . $current_page . '&action=add')); ?>" class="page-title-action">Thêm mới</a>
            <hr class="wp-header-end">

            <?php
            // ── Panel Phụ trách / Tổ trưởng ────────────────────────────────────
            if ( $view_mode === 'bql_only' ) {
                $this->render_designation_panel('phu_trach', $current_page, $ds_cang);
            } elseif ( $view_mode === 'iuu_only' ) {
                $this->render_designation_panel('to_truong', $current_page, $ds_cang);
            }
            // Thông báo sau khi cập nhật chỉ định
            if ( ! empty($_GET['desig_msg']) ) {
                $msg = sanitize_key($_GET['desig_msg']);
                if ( $msg === 'ok' ) {
                    echo '<div class="notice notice-success is-dismissible"><p>✅ Đã cập nhật thành công.</p></div>';
                } elseif ( $msg === 'invalid' ) {
                    echo '<div class="notice notice-error is-dismissible"><p>❌ Dữ liệu không hợp lệ.</p></div>';
                } elseif ( $msg === 'noperm' ) {
                    echo '<div class="notice notice-error is-dismissible"><p>❌ Bạn không có quyền thực hiện thao tác này.</p></div>';
                }
            }
            ?>

            <div class="tablenav top">
                <form method="get">
                    <input type="hidden" name="page" value="<?php echo esc_attr($current_page); ?>">
                    <div class="alignleft actions">
                        <select name="co_quan_id">
                            <option value="">-- Tất cả Cơ quan --</option>
                            <?php foreach ( $ds_co_quan as $t ) : ?>
                                <option value="<?php echo esc_attr($t->term_id); ?>" <?php selected($filter_co_quan, $t->term_id); ?>><?php echo esc_html($t->name); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="cang_ca_id">
                            <option value="">-- Tất cả Cảng cá --</option>
                            <?php foreach ( $ds_cang as $p ) : ?>
                                <option value="<?php echo esc_attr($p->term_id); ?>" <?php selected($filter_cang, $p->term_id); ?>><?php echo esc_html($p->name); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="text" name="s" value="<?php echo esc_attr($search); ?>" placeholder="Tìm họ tên...">
                        <input type="submit" class="button" value="Lọc">
                    </div>
                </form>
            </div>

            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th width="20%">Họ và tên / Tài khoản</th>
                        <th width="15%">Cơ quan / Đơn vị</th>
                        <th width="15%">Chức vụ Chính</th>
                        <th width="15%">Vai trò IUU</th>
                        <th width="15%">Trực thuộc Cảng</th>
                        <th width="10%">Thông tin</th>
                        <th width="10%">Tác vụ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ( empty($users) ) : ?>
                        <tr><td colspan="7">Không tìm thấy nhân sự nào.</td></tr>
                    <?php endif; ?>

                    <?php foreach ( $users as $u ) :
                        $main_job = get_user_meta($u->ID, 'qlslts_main_job',       true);
                        $iuu_job  = get_user_meta($u->ID, 'qlslts_iuu_job',        true);
                        $port_id  = (int) get_user_meta($u->ID, 'cang_ca_id',      true);
                        $iuu_port_id = (int) get_user_meta($u->ID, 'to_iuu_cang_id', true);
                        $nam_sinh = get_user_meta($u->ID, 'qlslts_nam_sinh',       true);
                        $sdt      = get_user_meta($u->ID, 'qlslts_so_dien_thoai',  true);

                        $terms        = wp_get_object_terms($u->ID, 'co_quan');
                        $co_quan_name = ( ! empty($terms) && ! is_wp_error($terms) )
                            ? esc_html($terms[0]->name)
                            : '<span style="color:red">Chưa rõ</span>';

                        $job_lbl = $map_jobs[$main_job] ?? $main_job;

                        $iuu_lbl = '-';
                        if ( $iuu_job === 'to_truong' )  $iuu_lbl = '<strong style="color:#d63638">TỔ TRƯỞNG</strong>';
                        if ( $iuu_job === 'to_pho' )     $iuu_lbl = '<strong>Tổ phó</strong>';
                        if ( $iuu_job === 'thanh_vien' ) $iuu_lbl = 'Thành viên';

                        // FIX #2: Kiểm tra WP_Error trước khi truy cập ->name
                        $port_term = $port_id ? get_term($port_id, 'cang_ca') : null;
                        $port_name = ($port_term && ! is_wp_error($port_term)) ? $port_term->name : '-';

                        // Badge Phụ trách cảng
                        $is_phu_trach = false;
                        if ( $view_mode === 'bql_only' && $port_id ) {
                            $is_phu_trach = ( (int) self::get_phu_trach_id($port_id) === $u->ID );
                        }

                        // Badge Tổ trưởng IUU
                        $is_to_truong_iuu = false;
                        $check_iuu_port = $iuu_port_id ?: $port_id;
                        if ( $view_mode === 'iuu_only' && $check_iuu_port ) {
                            $is_to_truong_iuu = ( (int) self::get_to_truong_iuu_id($check_iuu_port) === $u->ID );
                        }
                    ?>
                    <tr>
                        <td>
                            <strong><?php echo esc_html($u->display_name); ?></strong>
                            <?php if ( $is_phu_trach ) : ?>
                                <span class="hr-badge hr-badge-phu-trach" title="Phụ trách cảng">⭐ Phụ trách</span>
                            <?php endif; ?>
                            <?php if ( $is_to_truong_iuu ) : ?>
                                <span class="hr-badge hr-badge-to-truong" title="Tổ trưởng Tổ IUU">🎖️ Tổ trưởng</span>
                            <?php endif; ?>
                            <br><code><?php echo esc_html($u->user_login); ?></code>
                        </td>
                        <td><?php echo $co_quan_name; ?></td>
                        <td><?php echo esc_html($job_lbl); ?></td>
                        <td><?php echo $iuu_lbl; ?></td>
                        <td><?php echo esc_html($port_name); ?></td>
                        <td>
                            <?php if ( $nam_sinh ) echo 'NS: ' . esc_html($nam_sinh) . '<br>'; ?>
                            <?php if ( $sdt ) echo '<a href="tel:' . esc_attr($sdt) . '">' . esc_html($sdt) . '</a>'; ?>
                        </td>
                        <td>
                            <a href="<?php echo esc_url(admin_url('admin.php?page=' . $current_page . '&action=edit&id=' . $u->ID)); ?>" class="button button-small">Sửa</a>
                            <?php if ( ! user_can($u->ID, 'manage_options') ) : ?>
                                <a href="<?php echo esc_url(wp_nonce_url(admin_url('admin.php?page=' . $current_page . '&action=delete&id=' . $u->ID), 'del_hr_' . $u->ID)); ?>"
                                   class="button button-small button-link-delete"
                                   onclick="return confirm('Xóa nhân sự này?');">Xóa</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <style>
        .hr-badge { display:inline-block; font-size:11px; font-weight:700; padding:2px 8px; border-radius:10px; margin-left:6px; vertical-align:middle; }
        .hr-badge-phu-trach { background:#fff3cd; color:#856404; border:1px solid #ffc107; }
        .hr-badge-to-truong { background:#fde8e8; color:#7b1010; border:1px solid #dc3545; }
        .hr-desig-panel { background:#fff; border:1px solid #dde4ed; border-radius:8px; padding:16px 20px; margin-bottom:18px; box-shadow:0 1px 4px rgba(0,0,0,.06); }
        .hr-desig-panel h3 { margin:0 0 12px; font-size:14px; color:#1a3a5c; display:flex; align-items:center; gap:6px; }
        .hr-desig-table { width:100%; border-collapse:collapse; font-size:13px; }
        .hr-desig-table th { background:#f0f5fb; padding:7px 10px; text-align:left; border-bottom:2px solid #dde4ed; color:#1a3a5c; font-weight:700; }
        .hr-desig-table td { padding:7px 10px; border-bottom:1px solid #edf2f7; vertical-align:middle; }
        .hr-desig-table tr:last-child td { border-bottom:none; }
        .hr-desig-form { display:flex; align-items:center; gap:8px; }
        .hr-desig-select { height:30px; border:1px solid #b5c4d8; border-radius:5px; padding:0 6px; font-size:12px; min-width:180px; background:#f8fbff; }
        .hr-desig-btn { height:30px; padding:0 12px; font-size:12px; }
        .hr-current-name { font-weight:600; color:#1a3a5c; }
        .hr-current-empty { color:#aaa; font-style:italic; }
        </style>
        <?php
    }

    /**
     * FORM THÊM / SỬA NHÂN SỰ
     *
     * FIX #4: sanitize_key() cho $_GET['page'].
     */
    private function render_form() {
        // FIX #4: Sanitize một lần, dùng xuyên suốt
        $current_page = isset($_GET['page'])   ? sanitize_key($_GET['page'])   : 'qlslts-main';
        $current_action = isset($_GET['action']) ? sanitize_key($_GET['action']) : 'add';

        $user_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        $is_edit = $user_id > 0;
        $u       = $is_edit ? get_userdata($user_id) : false;

        $meta = array(
            'is_bql'    => $is_edit ? get_user_meta($user_id, 'qlslts_is_bql_staff',    true) : '1',
            'is_iuu'    => $is_edit ? get_user_meta($user_id, 'qlslts_is_iuu_staff',    true) : '0',
            'main_job'  => $is_edit ? get_user_meta($user_id, 'qlslts_main_job',        true) : '',
            'iuu_job'   => $is_edit ? get_user_meta($user_id, 'qlslts_iuu_job',         true) : 'khong_tham_gia',
            'port_id'   => $is_edit ? get_user_meta($user_id, 'cang_ca_id',             true) : 0,
            'nam_sinh'  => $is_edit ? get_user_meta($user_id, 'qlslts_nam_sinh',        true) : '',
            'gioi_tinh' => $is_edit ? get_user_meta($user_id, 'qlslts_gioi_tinh',       true) : 'Nam',
            'sdt'       => $is_edit ? get_user_meta($user_id, 'qlslts_so_dien_thoai',   true) : '',
        );

        $current_co_quan = 0;
        if ( $is_edit ) {
            $terms = wp_get_object_terms($user_id, 'co_quan', array('fields' => 'ids'));
            if ( ! empty($terms) && ! is_wp_error($terms) ) $current_co_quan = $terms[0];
        }

        $list_co_quan = get_terms(array('taxonomy' => 'co_quan', 'hide_empty' => false));
        $list_cang    = get_terms(array('taxonomy' => 'cang_ca', 'hide_empty' => false));

        $form_action_url = admin_url('admin.php?page=' . $current_page . '&action=' . $current_action . ($is_edit ? '&id=' . $user_id : ''));
        ?>
        <div class="wrap">
            <h1><?php echo $is_edit ? 'Cập nhật Hồ sơ' : 'Thêm Nhân sự mới'; ?></h1>
            <form method="post" action="<?php echo esc_url($form_action_url); ?>">
                <?php wp_nonce_field('save_hr_nonce', '_hr_nonce'); ?>
                <input type="hidden" name="user_id" value="<?php echo esc_attr($user_id); ?>">

                <div style="display:flex; gap:20px; max-width:1200px;">
                    <div style="flex:1; background:#fff; padding:20px; border:1px solid #ccd0d4; border-radius:4px;">
                        <h3>1. Thông tin Cá nhân</h3>
                        <table class="form-table">
                            <tr>
                                <th>Họ và tên <span style="color:red">*</span></th>
                                <td><input type="text" name="display_name" class="regular-text" required value="<?php echo $is_edit ? esc_attr($u->display_name) : ''; ?>"></td>
                            </tr>
                            <?php if ( ! $is_edit ) : ?>
                            <tr>
                                <th>Tên đăng nhập <span style="color:red">*</span></th>
                                <td><input type="text" name="user_login" class="regular-text" required></td>
                            </tr>
                            <tr>
                                <th>Mật khẩu <span style="color:red">*</span></th>
                                <td><input type="password" name="user_pass" class="regular-text" required></td>
                            </tr>
                            <?php endif; ?>
                            <tr>
                                <th>Năm sinh</th>
                                <td><input type="number" name="nam_sinh" value="<?php echo esc_attr($meta['nam_sinh']); ?>" placeholder="1985"></td>
                            </tr>
                            <tr>
                                <th>Giới tính</th>
                                <td>
                                    <label><input type="radio" name="gioi_tinh" value="Nam" <?php checked($meta['gioi_tinh'], 'Nam'); ?>> Nam</label>&nbsp;
                                    <label><input type="radio" name="gioi_tinh" value="Nu"  <?php checked($meta['gioi_tinh'], 'Nu');  ?>> Nữ</label>
                                </td>
                            </tr>
                            <tr>
                                <th>Số điện thoại</th>
                                <td><input type="text" name="sdt" value="<?php echo esc_attr($meta['sdt']); ?>" class="regular-text"></td>
                            </tr>
                            <tr>
                                <th>Email</th>
                                <td><input type="email" name="user_email" value="<?php echo $is_edit ? esc_attr($u->user_email) : ''; ?>" class="regular-text"></td>
                            </tr>
                        </table>
                    </div>

                    <div style="flex:1; background:#fff; padding:20px; border:1px solid #ccd0d4; border-radius:4px;">
                        <h3>2. Tổ chức & Nhiệm vụ</h3>
                        <div style="background:#fff8f0; padding:10px; border:1px dashed #f39c12; margin-bottom:15px;">
                            <p style="margin-top:0;"><strong>Phân loại nhân sự (Quan trọng):</strong></p>
                            <label><input type="checkbox" name="is_bql_staff" value="1" <?php checked($meta['is_bql'], '1'); ?>> Thuộc biên chế BQL Cảng cá</label><br>
                            <label><input type="checkbox" name="is_iuu_staff" value="1" <?php checked($meta['is_iuu'], '1'); ?>> Thành viên Tổ IUU (Liên ngành)</label>
                        </div>

                        <p><strong>Cơ quan / Đơn vị công tác (Nguồn):</strong></p>
                        <select name="co_quan_id" class="widefat" required>
                            <option value="">-- Chọn Cơ quan --</option>
                            <?php foreach ( $list_co_quan as $cq ) : ?>
                                <option value="<?php echo esc_attr($cq->term_id); ?>" <?php selected($current_co_quan, $cq->term_id); ?>><?php echo esc_html($cq->name); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description">Nếu chưa có, hãy vào menu "Cơ quan / Đơn vị" để tạo thêm.</p>

                        <br>
                        <p><strong>Chức vụ Chính quyền (Vị trí công tác):</strong></p>
                        <select name="main_job" class="widefat">
                            <option value="can_bo_phoi_hop" <?php selected($meta['main_job'], 'can_bo_phoi_hop'); ?>>-- Cán bộ phối hợp (Mặc định cho đơn vị ngoài) --</option>
                            <optgroup label="Nội bộ Ban Quản Lý">
                                <option value="giam_doc"      <?php selected($meta['main_job'], 'giam_doc');      ?>>Giám đốc</option>
                                <option value="pho_giam_doc"  <?php selected($meta['main_job'], 'pho_giam_doc');  ?>>Phó Giám đốc</option>
                                <option value="truong_phong"  <?php selected($meta['main_job'], 'truong_phong');  ?>>Trưởng phòng</option>
                                <option value="pho_phong"     <?php selected($meta['main_job'], 'pho_phong');     ?>>Phó phòng</option>
                                <option value="quan_ly_cang"  <?php selected($meta['main_job'], 'quan_ly_cang');  ?>>Quản lý Cảng (Trưởng cảng)</option>
                                <option value="nhan_vien_cang"<?php selected($meta['main_job'], 'nhan_vien_cang');?>>Nhân viên Cảng</option>
                            </optgroup>
                        </select>

                        <br><br>
                        <p><strong>Địa bàn phụ trách (Nếu làm việc tại Cảng):</strong></p>
                        <select name="cang_ca_id" class="widefat">
                            <option value="0">-- Không / Làm việc tại Văn phòng --</option>
                            <?php foreach ( $list_cang as $p ) : ?>
                                <option value="<?php echo esc_attr($p->term_id); ?>" <?php selected($meta['port_id'], $p->term_id); ?>><?php echo esc_html($p->name); ?></option>
                            <?php endforeach; ?>
                        </select>

                        <hr>
                        <h3 style="color:#d63638">3. Nhiệm vụ trong Tổ IUU</h3>
                        <p>Vai trò kiêm nhiệm trong tổ kiểm soát nghề cá.</p>
                        <label><input type="radio" name="iuu_job" value="khong_tham_gia" <?php checked($meta['iuu_job'], 'khong_tham_gia'); ?>> Không tham gia</label><br>
                        <label><input type="radio" name="iuu_job" value="to_truong"      <?php checked($meta['iuu_job'], 'to_truong');      ?>> <strong>Tổ trưởng</strong></label><br>
                        <label><input type="radio" name="iuu_job" value="to_pho"         <?php checked($meta['iuu_job'], 'to_pho');         ?>> <strong>Tổ phó</strong></label><br>
                        <label><input type="radio" name="iuu_job" value="thanh_vien"     <?php checked($meta['iuu_job'], 'thanh_vien');     ?>> Thành viên</label>
                    </div>
                </div>

                <p class="submit">
                    <input type="submit" name="submit_hr_form" class="button button-primary button-large" value="Lưu Hồ Sơ">
                    <a href="<?php echo esc_url(admin_url('admin.php?page=' . $current_page)); ?>" class="button button-large">Quay lại</a>
                </p>
            </form>
        </div>
        <?php
    }

    // =========================================================================
    // PHẦN 4: XỬ LÝ LƯU (SAVE)
    // =========================================================================

    /**
     * FIX #1: Kiểm tra WP_Error sau wp_insert_user() / wp_update_user().
     * FIX #4: sanitize_key() cho $_GET['page'].
     * FIX #5: Xóa 2 biến $page_to_return / $page_now thừa, chỉ giữ $redirect_page.
     */
    public function handle_save_hr() {
        if ( isset($_REQUEST['action']) && $_REQUEST['action'] === 'export_excel19' ) return;

        // FIX #4: Sanitize page slug một lần
        $redirect_page = isset($_GET['page']) ? sanitize_key($_GET['page']) : 'qlslts-main';
        $action        = isset($_GET['action']) ? sanitize_key($_GET['action']) : '';
        $user_id       = isset($_POST['user_id']) ? intval($_POST['user_id']) : (isset($_GET['id']) ? intval($_GET['id']) : 0);
        $is_edit       = ($user_id > 0);

        // Kiểm tra quyền
        if ( $is_edit && ! current_user_can('manage_options') ) {
            $current_login_id = get_current_user_id();
            $unit_type        = get_user_meta($current_login_id, 'qlslts_unit_type', true);
            if ( $unit_type !== 'cang_ca' && $user_id !== $current_login_id ) {
                wp_die('Bạn chỉ có quyền chỉnh sửa thông tin hồ sơ của chính mình.');
            }
        }

        // Xóa nhân sự
        if ( $action === 'delete' && $user_id > 0 ) {
            check_admin_referer('del_hr_' . $user_id);
            if ( current_user_can('manage_options') ) {
                wp_delete_user($user_id);
                wp_redirect(admin_url('admin.php?page=' . $redirect_page));
                exit;
            }
        }

        // Lưu form
        if ( ! isset($_POST['submit_hr_form']) ) return;
        check_admin_referer('save_hr_nonce', '_hr_nonce');

        $is_add  = ($user_id == 0);
        $userdata = array(
            'display_name' => sanitize_text_field($_POST['display_name'] ?? ''),
            'user_email'   => sanitize_email($_POST['user_email'] ?? ''),
        );

        if ( $is_add ) {
            $userdata['user_login'] = sanitize_user($_POST['user_login'] ?? '');
            $userdata['user_pass']  = $_POST['user_pass'] ?? '';
            $result = wp_insert_user($userdata);
        } else {
            $userdata['ID'] = $user_id;
            $result = wp_update_user($userdata);
        }

        // FIX #1: Dừng ngay nếu tạo/cập nhật user thất bại
        if ( is_wp_error($result) ) {
            wp_die('Lỗi lưu tài khoản: ' . esc_html($result->get_error_message()));
        }
        $user_id = $result; // Đảm bảo $user_id là int hợp lệ sau khi qua WP_Error check

        // Lưu Meta Data
        update_user_meta($user_id, 'qlslts_is_bql_staff',   isset($_POST['is_bql_staff']) ? '1' : '0');
        update_user_meta($user_id, 'qlslts_is_iuu_staff',   isset($_POST['is_iuu_staff']) ? '1' : '0');
        update_user_meta($user_id, 'qlslts_nam_sinh',        sanitize_text_field($_POST['nam_sinh']   ?? ''));
        update_user_meta($user_id, 'qlslts_gioi_tinh',       sanitize_text_field($_POST['gioi_tinh']  ?? 'Nam'));
        update_user_meta($user_id, 'qlslts_so_dien_thoai',   sanitize_text_field($_POST['sdt']        ?? ''));
        update_user_meta($user_id, 'qlslts_main_job',        sanitize_text_field($_POST['main_job']   ?? ''));
        update_user_meta($user_id, 'qlslts_iuu_job',         sanitize_text_field($_POST['iuu_job']    ?? 'khong_tham_gia'));
        update_user_meta($user_id, 'cang_ca_id',             intval($_POST['cang_ca_id'] ?? 0));

        // Lưu Taxonomy Cơ quan
        $co_quan_id = intval($_POST['co_quan_id'] ?? 0);
        wp_set_object_terms($user_id, $co_quan_id, 'co_quan');

        // Phân quyền WP Role
        $u = new WP_User($user_id);
        if ( ! in_array('administrator', (array) $u->roles) ) {
            $u->set_role('subscriber');
        }

        $main = sanitize_text_field($_POST['main_job'] ?? '');
        $iuu  = sanitize_text_field($_POST['iuu_job']  ?? 'khong_tham_gia');

        if ( in_array($main, array('giam_doc', 'pho_giam_doc', 'quan_ly_cang')) ) {
            $u->add_role('quan_ly_cang');
        } elseif ( $main === 'nhan_vien_cang' ) {
            $u->add_role('nhan_vien_cang');
        } elseif ( $iuu !== 'khong_tham_gia' ) {
            $u->add_cap('read_bien_ban_iuu');
            $u->add_cap('edit_bien_ban_iuu');
            $u->add_role('nhan_vien_cang');
        }

        // Tương thích ngược cho code in ấn cũ
        $legacy_role = 'nhan_vien_cang';
        if ( $main === 'quan_ly_cang' ) $legacy_role = 'quan_ly_cang';
        if ( $iuu  === 'to_truong' )    $legacy_role = 'to_truong_iuu';
        update_user_meta($user_id, 'qlslts_role', $legacy_role);

        // FIX #5: Chỉ 1 biến $redirect_page duy nhất, đã khai báo và sanitize từ đầu hàm
        wp_redirect(admin_url('admin.php?page=' . $redirect_page));
        exit;
    }

    // =========================================================================
    // TRANG TRA CỨU TỔ IUU (READ ONLY)
    // =========================================================================

    // =========================================================================
    // PHẦN 5: PHÂN CÔNG PHỤ TRÁCH CẢNG & TỔ TRƯỞNG IUU
    // =========================================================================

    /**
     * Lấy user_id của Phụ trách cảng cho một cảng cụ thể.
     */
    public static function get_phu_trach_id( $cang_id ) {
        return (int) get_term_meta((int)$cang_id, 'qlslts_phu_trach_id', true);
    }

    /**
     * Lấy user_id của Tổ trưởng IUU cho một cảng cụ thể.
     */
    public static function get_to_truong_iuu_id( $cang_id ) {
        return (int) get_term_meta((int)$cang_id, 'qlslts_to_truong_iuu_id', true);
    }

    /**
     * Xử lý form đặt Phụ trách cảng hoặc Tổ trưởng IUU.
     */
    public function handle_set_designation() {
        if ( empty($_POST['qlslts_set_desig']) ) return;
        if ( ! check_admin_referer('qlslts_set_desig', '_desig_nonce') ) return;

        if ( ! current_user_can('manage_options') ) {
            $redirect_p = sanitize_key($_POST['redirect_page'] ?? 'qlslts-hr-bql');
            wp_redirect( add_query_arg('desig_msg', 'noperm', admin_url('admin.php?page=' . $redirect_p)) );
            exit;
        }

        $type        = sanitize_key($_POST['desig_type']    ?? '');   // 'phu_trach' | 'to_truong'
        $cang_id     = (int) ($_POST['desig_cang_id']       ?? 0);
        $user_id     = (int) ($_POST['desig_user_id']       ?? 0);
        $redirect_p  = sanitize_key($_POST['redirect_page'] ?? 'qlslts-hr-bql');

        $back = add_query_arg('desig_msg', 'invalid', admin_url('admin.php?page=' . $redirect_p));

        if ( ! $cang_id || ! in_array($type, array('phu_trach', 'to_truong'), true) ) {
            wp_redirect($back);
            exit;
        }

        $meta_key      = ($type === 'phu_trach') ? 'qlslts_phu_trach_id'     : 'qlslts_to_truong_iuu_id';
        // user_meta tương ứng để can_manage_loai() truy vấn nhanh, không phụ thuộc class HR
        $user_meta_key = ($type === 'phu_trach') ? 'qlslts_phu_trach_cang_id' : 'qlslts_to_truong_cang_id';

        // Lấy người được chỉ định cũ (trước khi ghi đè) để xóa user_meta của họ
        $old_user_id = (int) get_term_meta($cang_id, $meta_key, true);

        if ( $user_id > 0 ) {
            // Xóa user_meta của người cũ (nếu khác người mới)
            if ( $old_user_id && $old_user_id !== $user_id ) {
                delete_user_meta($old_user_id, $user_meta_key);
            }
            // Lưu term_meta (nguồn gốc)
            update_term_meta($cang_id, $meta_key, $user_id);
            // Lưu thêm user_meta để kiểm tra quyền nhanh, không cần class HR
            update_user_meta($user_id, $user_meta_key, $cang_id);
        } else {
            // Hủy chỉ định: xóa cả term_meta lẫn user_meta của người cũ
            if ( $old_user_id ) {
                delete_user_meta($old_user_id, $user_meta_key);
            }
            delete_term_meta($cang_id, $meta_key);
        }

        wp_redirect( add_query_arg('desig_msg', 'ok', admin_url('admin.php?page=' . $redirect_p)) );
        exit;
    }

    /**
     * Hiển thị panel chỉ định Phụ trách cảng hoặc Tổ trưởng IUU.
     *
     * @param string $type 'phu_trach' | 'to_truong'
     * @param string $page Slug trang hiện tại
     * @param array  $ds_cang Danh sách term cảng cá
     */
    private function render_designation_panel( $type, $page, $ds_cang ) {
        if ( empty($ds_cang) || is_wp_error($ds_cang) ) return;
        if ( ! current_user_can('manage_options') ) return;

        $is_phu_trach = ($type === 'phu_trach');
        $title        = $is_phu_trach ? '📌 Phụ trách cảng theo từng Cảng cá' : '🎖️ Tổ trưởng Tổ IUU theo từng Cảng cá';
        $meta_key     = $is_phu_trach ? 'qlslts_phu_trach_id' : 'qlslts_to_truong_iuu_id';
        $color        = $is_phu_trach ? '#1a3a5c' : '#7b1010';

        // Lấy user eligible cho mỗi cảng
        $eligible_by_cang = array();
        foreach ( $ds_cang as $cang ) {
            if ( $is_phu_trach ) {
                // Phụ trách cảng: nhân viên BQL thuộc cảng này
                $eligible_by_cang[$cang->term_id] = get_users(array(
                    'number'     => -1,
                    'meta_query' => array(
                        array('key' => 'qlslts_is_bql_staff', 'value' => '1'),
                        array('key' => 'cang_ca_id', 'value' => $cang->term_id),
                    ),
                    'orderby' => 'display_name',
                    'order'   => 'ASC',
                ));
            } else {
                // Tổ trưởng IUU: thành viên IUU được gán vào cảng này
                $eligible_by_cang[$cang->term_id] = get_users(array(
                    'number'     => -1,
                    'meta_query' => array(
                        array('key' => 'qlslts_is_iuu_staff', 'value' => '1'),
                        array(
                            'relation' => 'OR',
                            array('key' => 'to_iuu_cang_id', 'value' => $cang->term_id),
                            array('key' => 'cang_ca_id',    'value' => $cang->term_id),
                        ),
                    ),
                    'orderby' => 'display_name',
                    'order'   => 'ASC',
                ));
            }
        }
        ?>
        <div class="hr-desig-panel">
            <h3 style="color:<?php echo esc_attr($color); ?>"><?php echo $title; ?></h3>
            <table class="hr-desig-table">
                <thead>
                    <tr>
                        <th style="width:25%">Cảng cá</th>
                        <th style="width:30%"><?php echo $is_phu_trach ? 'Phụ trách hiện tại' : 'Tổ trưởng hiện tại'; ?></th>
                        <th><?php echo $is_phu_trach ? 'Thay đổi Phụ trách' : 'Thay đổi Tổ trưởng'; ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ( $ds_cang as $cang ) :
                    $cur_id   = (int) get_term_meta($cang->term_id, $meta_key, true);
                    $cur_user = $cur_id ? get_userdata($cur_id) : null;
                    $eligible = $eligible_by_cang[$cang->term_id] ?? array();
                ?>
                    <tr>
                        <td><strong><?php echo esc_html($cang->name); ?></strong></td>
                        <td>
                            <?php if ( $cur_user ) : ?>
                                <span class="hr-current-name">
                                    <?php echo $is_phu_trach ? '⭐' : '🎖️'; ?>
                                    <?php echo esc_html($cur_user->display_name); ?>
                                </span>
                            <?php else : ?>
                                <span class="hr-current-empty">— Chưa đặt —</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ( empty($eligible) ) : ?>
                                <span style="color:#aaa;font-size:12px;">Chưa có nhân sự phù hợp tại cảng này.</span>
                            <?php else : ?>
                            <form method="post" class="hr-desig-form">
                                <?php wp_nonce_field('qlslts_set_desig', '_desig_nonce'); ?>
                                <input type="hidden" name="qlslts_set_desig" value="1">
                                <input type="hidden" name="desig_type"     value="<?php echo esc_attr($type); ?>">
                                <input type="hidden" name="desig_cang_id"  value="<?php echo esc_attr($cang->term_id); ?>">
                                <input type="hidden" name="redirect_page"  value="<?php echo esc_attr($page); ?>">
                                <select name="desig_user_id" class="hr-desig-select">
                                    <option value="0">— Bỏ chỉ định —</option>
                                    <?php foreach ( $eligible as $eu ) : ?>
                                        <option value="<?php echo esc_attr($eu->ID); ?>" <?php selected($cur_id, $eu->ID); ?>>
                                            <?php echo esc_html($eu->display_name); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="button hr-desig-btn">Lưu</button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    public function render_iuu_view_page() {
        $users = get_users(array(
            'meta_query' => array(array(
                'key'     => 'qlslts_iuu_job',
                'value'   => array('to_truong', 'to_pho', 'thanh_vien'),
                'compare' => 'IN',
            )),
        ));
        ?>
        <div class="wrap">
            <h1>Danh sách Thành viên Tổ IUU (Hiện hành)</h1>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr><th>Họ tên</th><th>Đơn vị Gốc</th><th>Vai trò IUU</th><th>SĐT</th></tr>
                </thead>
                <tbody>
                <?php foreach ( $users as $u ) :
                    $iuu   = get_user_meta($u->ID, 'qlslts_iuu_job',         true);
                    $terms = wp_get_object_terms($u->ID, 'co_quan');
                    $co_quan = ( ! empty($terms) && ! is_wp_error($terms) ) ? $terms[0]->name : '';
                    $sdt   = get_user_meta($u->ID, 'qlslts_so_dien_thoai',   true);
                    $role_txt = 'Thành viên';
                    if ( $iuu === 'to_truong' ) $role_txt = '<strong style="color:red">TỔ TRƯỞNG</strong>';
                    if ( $iuu === 'to_pho' )    $role_txt = '<strong>Tổ phó</strong>';
                ?>
                    <tr>
                        <td><?php echo esc_html($u->display_name); ?></td>
                        <td><?php echo esc_html($co_quan); ?></td>
                        <td><?php echo $role_txt; ?></td>
                        <td><?php echo esc_html($sdt); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
    }
}