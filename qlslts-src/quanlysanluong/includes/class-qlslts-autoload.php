<?php
/**
 * Autoload + helper I/O (giảm tải module, hạn chế lỗi 500 khi upload/export).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Đăng ký autoload cho các lớp QLSLTS_*.
 */
function qlslts_register_autoloader() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	spl_autoload_register( 'qlslts_autoload_class' );
}

/**
 * @param string $class Tên class đầy đủ.
 */
function qlslts_autoload_class( $class ) {
	if ( strpos( $class, 'QLSLTS_' ) !== 0 ) {
		return;
	}

	$map = array(
		'QLSLTS_Core'              => 'class-qlslts-core.php',
		'QLSLTS_Vessels'           => 'class-qlslts-vessels.php',
		'QLSLTS_Auto_Queue'        => 'class-qlslts-auto-queue.php',
		'QLSLTS_eCDT'              => 'class-qlslts-ecdt.php',
		'QLSLTS_Reports'           => 'class-qlslts-reports.php',
		'QLSLTS_Nhat_Ky_Cap_Roi'   => 'class-qlslts-nhat-ky-cap-roi.php',
		'QLSLTS_Admin'             => 'class-qlslts-admin.php',
		'QLSLTS_Frontend'          => 'class-qlslts-frontend.php',
		'QLSLTS_Species_Config'    => 'class-qlslts-species-config.php',
		'QLSLTS_Reports_Query'     => 'reports/class-qlslts-reports-query.php',
		'QLSLTS_Logbook_Query'     => 'reports/class-qlslts-logbook-query.php',
		'QLSLTS_Logbook_Export'    => 'reports/class-qlslts-logbook-export.php',
		'QLSLTS_Doi_Soat_CCBP'     => 'class-qlslts-doi-soat-ccbp.php',
		'QLSLTS_Human_Resources'   => 'class-qlslts-human-resources.php',
		'QLSLTS_Lich_Truc'         => 'class-qlslts-lich-truc.php',
	);

	if ( empty( $map[ $class ] ) ) {
		return;
	}

	$path = QLSLTS_PLUGIN_DIR . 'includes/' . $map[ $class ];
	if ( is_readable( $path ) ) {
		require_once $path;
	}
}

/**
 * Tăng giới hạn thời gian/bộ nhớ cho nhập/xuất file lớn (giảm 500 do timeout/memory).
 */
function qlslts_boost_io_limits() {
	if ( function_exists( 'wp_raise_memory_limit' ) ) {
		wp_raise_memory_limit( 'admin' );
	} else {
		$cur = ini_get( 'memory_limit' );
		if ( $cur && (int) $cur > 0 && (int) $cur < 512 ) {
			@ini_set( 'memory_limit', '512M' );
		}
	}
	@set_time_limit( 0 );
	@ini_set( 'max_input_time', '600' );
}

/**
 * Mã lỗi upload ngắn gọn cho query string (hiển thị thông báo phù hợp).
 *
 * @param int $error_code $_FILES['x']['error'].
 */
function qlslts_upload_error_slug( $error_code ) {
	switch ( (int) $error_code ) {
		case UPLOAD_ERR_INI_SIZE:
		case UPLOAD_ERR_FORM_SIZE:
			return 'size';
		case UPLOAD_ERR_PARTIAL:
			return 'partial';
		case UPLOAD_ERR_NO_FILE:
			return 'nofile';
		case UPLOAD_ERR_NO_TMP_DIR:
			return 'tmp';
		case UPLOAD_ERR_CANT_WRITE:
			return 'write';
		case UPLOAD_ERR_EXTENSION:
			return 'ext';
		default:
			return 'unknown';
	}
}
