<?php
/**
 * Plugin Name: HTML Deploy Studio
 * Description: One-Click HTML to WordPress Deployment — import an .html/.zip file and publish it as a live Landing Page inside WordPress, no page builder needed.
 * Version: 1.0.1
 * Requires PHP: 7.4
 * Requires at least: 6.0
 * Author: Mắt Bão
 * Author URI: https://matbao.net
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: html-deploy-studio
 * Domain Path: /languages
 */

namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WPDS_VERSION', '1.0.1' );
// Tăng số này khi đổi cấu trúc bảng/dữ liệu để admin_init chạy lại migrate() (xem bên dưới).
define( 'WPDS_DB_VERSION', '3.1.1' );
define( 'WPDS_PLUGIN_FILE', __FILE__ );
define( 'WPDS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPDS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'WPDS_MIN_PHP', '7.4' );
define( 'WPDS_MIN_WP', '6.0' );

/**
 * Autoload thủ công theo quy ước tên file — không dùng Composer vì server chỉ có FTP,
 * không chạy được `composer install` trên đó. Quy ước: class-{ten-lop-thuong-gach-ngang}.php
 * trong includes/, khớp namespace WPDS\{ClassName}.
 */
spl_autoload_register( function ( $class ) {
	if ( strpos( $class, __NAMESPACE__ . '\\' ) !== 0 ) {
		return;
	}
	$short = substr( $class, strlen( __NAMESPACE__ . '\\' ) );
	// Không autoload theo sub-namespace ở bản này — mọi class nằm phẳng trong includes/.
	if ( strpos( $short, '\\' ) !== false ) {
		return;
	}
	// Mọi class trong plugin đặt tên kiểu Word_Word (vd Admin_Pages, Manifest_Validator) —
	// chỉ cần đổi "_" thành "-" rồi hạ thường.
	$file = WPDS_PLUGIN_DIR . 'includes/class-' . strtolower( str_replace( '_', '-', $short ) ) . '.php';
	if ( file_exists( $file ) ) {
		require_once $file;
	}
} );

// Hàm global (wpds_get_field/wpds_asset_url/wpds_render_rich...) dùng bởi Page_Renderer, header/footer
// dựng sẵn và shortcode — phải require sớm vì là hàm thuần, không autoload theo quy ước class ở trên.
require_once WPDS_PLUGIN_DIR . 'includes/render/wpds-render-functions.php';

/**
 * PHP/WordPress tối thiểu là điều kiện kích hoạt. Các extension tùy chọn được kiểm tra
 * ngay tại chức năng sử dụng chúng, không làm hỏng việc kích hoạt plugin.
 */
function wpds_check_requirements() {
	$errors = array();

	if ( version_compare( PHP_VERSION, WPDS_MIN_PHP, '<' ) ) {
		$errors[] = sprintf( 'Cần PHP %s trở lên (server đang chạy %s).', WPDS_MIN_PHP, PHP_VERSION );
	}
	if ( version_compare( get_bloginfo( 'version' ), WPDS_MIN_WP, '<' ) ) {
		$errors[] = sprintf( 'Cần WordPress %s trở lên.', WPDS_MIN_WP );
	}

	return $errors;
}

register_activation_hook( __FILE__, function () {
	$errors = wpds_check_requirements();
	if ( ! empty( $errors ) ) {
		deactivate_plugins( plugin_basename( __FILE__ ) );
		wp_die(
			'<p>Không thể kích hoạt <strong>HTML Deploy Studio</strong>:</p><ul><li>' . implode( '</li><li>', array_map( 'esc_html', $errors ) ) . '</li></ul>',
			'Kích hoạt thất bại',
			array( 'back_link' => true )
		);
	}

	DB::migrate();
	Newsletter_Store::migrate();
	update_option( 'wpds_db_version', WPDS_DB_VERSION );
} );

/** Extension bị thiếu chỉ ảnh hưởng tính năng tương ứng; không xuất gì lúc activation. */
add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$messages = array();
	if ( ! class_exists( 'ZipArchive' ) ) {
		$messages[] = __( 'Máy chủ chưa bật extension PHP ZipArchive. Bạn vẫn dùng được file .html/.htm; nhập và xuất ZIP cần bật extension này.', 'html-deploy-studio' );
	}
	if ( ! class_exists( 'DOMDocument' ) ) {
		$messages[] = __( 'Máy chủ chưa bật extension PHP DOM/XML. Chức năng nhập và phân tích HTML cần bật extension này.', 'html-deploy-studio' );
	}
	foreach ( $messages as $message ) {
		echo '<div class="notice notice-warning"><p><strong>HTML Deploy Studio:</strong> ' . esc_html( $message ) . '</p></div>';
	}
} );

/**
 * Migration DB chạy theo version-check trên admin_init, KHÔNG chỉ dựa vào activation hook —
 * trên hosting chỉ có FTP, cập nhật plugin thường là ghi đè file trong khi plugin vẫn đang active
 * liên tục, activation hook sẽ không bao giờ fire lại nên dbDelta() cũng không chạy lại theo nó.
 */
add_action( 'admin_init', function () {
	if ( get_option( 'wpds_db_version' ) !== WPDS_DB_VERSION ) {
		DB::migrate();
		Newsletter_Store::migrate();
		update_option( 'wpds_db_version', WPDS_DB_VERSION );
	}

	// Migration NỘI DUNG (khác migration sơ đồ bảng ở trên, nên có cơ chế version riêng): vá các
	// URL ảnh tương đối còn kẹt trong post-meta field text/richtext. Xem Asset_Url_Migrator.
	Asset_Url_Migrator::maybe_run();

	// Cấp ID dự án thật cho mỗi trang (postmeta _wpds_project_id) — bước nền để 1 dự án chứa
	// nhiều trang. Xem Project_Registry.
	Project_Registry::maybe_migrate();
} );

add_action( 'plugins_loaded', function () {
	Plugin::instance();
} );
