<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Danh sach nguoi dang ky nhan tin (option "Chèn Newsletter") — 1 BANG RIENG (khong phai
 * wp_options/postmeta): danh sach subscriber la du lieu NHIEU DONG, khong gioi han so luong, can
 * UNIQUE(email) de chong dang ky trung — dung y het hinh dang bang {prefix}wpds_deploys da co
 * san trong plugin nay, khong phai kieu du lieu hop voi 1 dong postmeta/option duy nhat.
 */
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- CA CLASS chi thao tac tren 1 bang RIENG cua plugin (wpds_newsletter_subscribers), du lieu doc trong man hinh admin (Settings), tan suat thap, khong can wp_cache_*() — cung ly do voi DB::table() (class-db.php).
class Newsletter_Store {

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'wpds_newsletter_subscribers';
	}

	public static function migrate() {
		global $wpdb;
		$table_name      = self::table();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			email VARCHAR(191) NOT NULL,
			page_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			source_section VARCHAR(191) NOT NULL DEFAULT '',
			subscribed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			status VARCHAR(20) NOT NULL DEFAULT 'subscribed',
			PRIMARY KEY  (id),
			UNIQUE KEY email (email)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	/**
	 * 08-2026, sua bug that phat hien khi them lai trang Settings: bang nay THUC RA CHUA TUNG duoc
	 * tao tren site production (kiem tra truc tiep qua DB — SHOW TABLES khong co
	 * wp_wpds_newsletter_subscribers) du option 'wpds_db_version' da khop WPDS_DB_VERSION hien tai
	 * (html-deploy-studio.php) tu truoc — nghia la lan version-bump dua tinh nang Newsletter len KHONG
	 * di kem 1 lan bump WPDS_DB_VERSION rieng, nen dbDelta() cua migrate() chua bao gio thuc su chay
	 * TREN SITE NAY. Hau qua THAT: moi luot dang ky Newsletter tu truoc gio deu $wpdb->insert() vao 1
	 * bang khong ton tai — that bai IM LANG (khong loi, khong exception), du lieu MAT VINH VIEN, khong
	 * cuu duoc. Da bao lai cho user. Tu day ve sau: MOI ham truy van trong class nay tu goi
	 * ensure_table() truoc — khong con phu thuoc DUY NHAT vao co che version-gate tren admin_init cua
	 * html-deploy-studio.php nua (van giu nguyen co che do, chi THEM lop tu phong o day).
	 */
	private static function ensure_table() {
		global $wpdb;
		$table  = self::table();
		$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- ten bang noi bo, khong nhan input tu nguoi dung.
		if ( ! $exists ) {
			self::migrate();
		}
	}

	/** Upsert theo email (UNIQUE) — dang ky lai voi email da co san CHI cap nhat trang thai ve 'subscribed' (vd tung huy dang ky roi dang ky lai), KHONG tao dong trung. */
	public static function insert_or_update( $email, $page_id, $source_section ) {
		self::ensure_table();
		global $wpdb;
		$table    = self::table();
		$existing = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE email = %s", $email ) ); // phpcs:ignore -- ten bang noi bo.
		if ( $existing ) {
			$wpdb->update( $table, array( 'status' => 'subscribed' ), array( 'id' => (int) $existing ) );
			return (int) $existing;
		}
		$wpdb->insert( $table, array(
			'email'          => $email,
			'page_id'        => (int) $page_id,
			'source_section' => (string) $source_section,
			'subscribed_at'  => current_time( 'mysql' ),
			'status'         => 'subscribed',
		) );
		return (int) $wpdb->insert_id;
	}

	public static function count() {
		self::ensure_table();
		global $wpdb;
		$table = self::table();
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE status = 'subscribed'" ); // phpcs:ignore
	}

	/** Dung boi the "Người đăng ký Newsletter" cua trang Settings (danh sach doc + "copy tat ca
	 *  email", Admin_Pages::render_settings()). */
	public static function get_all( $limit = 500 ) {
		self::ensure_table();
		global $wpdb;
		$table = self::table();
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE status = 'subscribed' ORDER BY id DESC LIMIT %d", (int) $limit ) ); // phpcs:ignore
	}
}
// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
