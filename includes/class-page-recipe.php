<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "Công thức" (recipe) của 1 phiên bản deploy: DỮ LIỆU THUẦN (JSON), không phải mã chạy được.
 *
 * Plugin KHÔNG sinh file PHP nào lên đĩa. Mỗi lần deploy, Render_Compiler cắt HTML đã làm sạch
 * thành các "phần" (part) và ghi chúng vào 1 file `page.json` trong thư mục render/ của phiên bản.
 * Khi khách xem trang, Page_Renderer (mã cố định nằm trong plugin) đọc file này, điền giá trị các
 * ô sửa được, lọc HTML bằng wp_kses() rồi in ra. Không có đường nào để nội dung người dùng trở
 * thành mã PHP.
 *
 * Có 3 loại phần:
 *  - html:      khung HTML (có chỗ đánh dấu @@WPDS_...@@ cho ô sửa được/lặp/ảnh), danh sách ô, danh
 *               sách lặp (repeater), bảng ánh xạ ảnh và CSS đã làm sạch của vùng đó.
 *  - shortcode: 1 shortcode động có sẵn của plugin (Blog, WooCommerce...) kèm thuộc tính.
 *  - swap:      header/footer dựng sẵn của plugin (includes/render/headers|footers/variant-N.php).
 */
class Page_Recipe {

	const FILE    = 'page.json';
	const VERSION = 1;

	/** Tiền tố/hậu tố của chỗ đánh dấu — chỉ gồm ký tự ASCII in được (xem Render_Compiler::marker()). */
	const MARK_OPEN  = '@@WPDS_';
	const MARK_CLOSE = '@@';

	/** @return string Đường dẫn tuyệt đối tới file recipe trong 1 thư mục render/. */
	public static function path( $render_dir ) {
		return trailingslashit( $render_dir ) . self::FILE;
	}

	/** Recipe rỗng, đúng cấu trúc. */
	public static function blank() {
		return array(
			'v'     => self::VERSION,
			'parts' => array(),
		);
	}

	/**
	 * Đọc recipe của 1 thư mục render/. Trả null khi chưa có/không đọc được/sai cấu trúc —
	 * Front_Renderer coi đó là "phiên bản này không có nội dung" (404), không bao giờ cố đoán.
	 *
	 * @return array|null
	 */
	public static function load( $render_dir ) {
		$file = self::path( $render_dir );
		if ( ! is_file( $file ) ) {
			return null;
		}
		$raw = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- đọc file dữ liệu JSON của chính plugin trong uploads/, không phải URL.
		if ( ! is_string( $raw ) || $raw === '' ) {
			return null;
		}
		$data = json_decode( $raw, true );
		return self::is_valid( $data ) ? $data : null;
	}

	/**
	 * Ghi recipe (JSON thuần) — không bao giờ ghi mã PHP. Chỉ ghi khi cấu trúc hợp lệ; ghi xong đọc
	 * lại để chắc file thật sự dùng được. Thư mục render/ của phiên bản mới chưa được trang nào trỏ
	 * tới cho tới khi Deploy_Engine cập nhật postmeta, nên không cần ghi nguyên tử.
	 *
	 * @return bool
	 */
	public static function save( $render_dir, array $recipe ) {
		if ( ! self::is_valid( $recipe ) ) {
			return false;
		}
		$json = wp_json_encode( $recipe, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		if ( ! is_string( $json ) || $json === '' ) {
			return false;
		}
		if ( ! wp_mkdir_p( $render_dir ) ) {
			return false;
		}
		// File dữ liệu JSON của chính plugin trong uploads/ — WP_Filesystem có thể đòi thông tin FTP
		// trên một số host dù thư mục ghi được, nên ghi trực tiếp (như mọi chỗ khác của plugin).
		if ( false === file_put_contents( self::path( $render_dir ), $json, LOCK_EX ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- file JSON dữ liệu thuần trong uploads/ của plugin.
			return false;
		}
		return null !== self::load( $render_dir );
	}

	/** Chỉ chấp nhận đúng cấu trúc do Render_Compiler tạo ra. */
	public static function is_valid( $data ) {
		if ( ! is_array( $data ) || ! isset( $data['v'], $data['parts'] ) || ! is_array( $data['parts'] ) ) {
			return false;
		}
		foreach ( $data['parts'] as $part ) {
			if ( ! is_array( $part ) || empty( $part['key'] ) || empty( $part['kind'] ) ) {
				return false;
			}
			if ( ! in_array( $part['kind'], array( 'html', 'shortcode', 'swap' ), true ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Tìm 1 phần theo khoá vùng. @return int|null Chỉ số trong $recipe['parts'].
	 */
	public static function find_part( array $recipe, $key ) {
		foreach ( $recipe['parts'] as $i => $part ) {
			if ( isset( $part['key'] ) && (string) $part['key'] === (string) $key ) {
				return $i;
			}
		}
		return null;
	}
}
