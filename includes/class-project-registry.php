<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * DANH TINH cua 1 "du an" — thu ma plugin nay von KHONG co.
 *
 * Truoc ban nay, khoa du an duoc SUY RA moi lan tai trang (xem
 * Project_Grouper::legacy_project_key()): landing page thi khoa = khoa TRANG, website thi khoa =
 * slug THEME. He qua: mot landing page KHONG THE nam chung du an voi trang khac — vi khoa du an
 * chinh la khoa trang. Moi file HTML tai len de ra 1 the rieng ngoai man Projects, va khach hang
 * co 5 trang cho cung 1 website thi thay 5 du an roi rac.
 *
 * Class nay cap cho moi trang mot ID DU AN luu that (postmeta `_wpds_project_id`), doc lap hoan
 * toan voi che do deploy. Nho vay:
 *   - deploy them "Gioi thieu"/"Lien he" vao DUNG du an dang mo;
 *   - man Projects hien 1 the cho ca website nhieu trang;
 *   - Landing Page va Website dung CHUNG 1 mo hinh, khong con 2 cach nhom khac nhau.
 *
 * MIGRATION GIU NGUYEN HIEN TRANG: ID duoc gan theo dung ket qua cua legacy_project_key(), nen
 * danh sach du an sau khi chay TRUNG KHIT voi truoc khi chay. Khach mo len khong thay gi nhay cho;
 * viec gop/tach tu day tro di la do ho chu dong lam.
 */
class Project_Registry {

	/** Postmeta gan tren TUNG trang, tro toi du an chua no. */
	const META_KEY = '_wpds_project_id';

	/** Option luu du lieu o TANG DU AN (khong thuoc trang nao): ten hien thi, cau hinh menu... */
	const OPTION_META = 'wpds_project_meta';

	const OPTION_MIGRATED = 'wpds_project_id_migration';
	const VERSION         = 1;

	/** Sinh 1 ID du an moi — co tien to de doc log/DB con biet ngay day la gi. */
	public static function generate_id() {
		return 'prj-' . gmdate( 'YmdHis' ) . '-' . wp_generate_password( 6, false, false );
	}

	/** Gan trang vao 1 du an. */
	public static function assign( $post_id, $project_id ) {
		$project_id = self::sanitize_id( $project_id );
		if ( $project_id === '' || ! $post_id ) {
			return false;
		}
		update_post_meta( (int) $post_id, self::META_KEY, $project_id );
		return true;
	}

	/** ID du an cua 1 trang — '' neu trang chua duoc gan (du lieu truoc migration). */
	public static function get_for_post( $post_id ) {
		return self::sanitize_id( get_post_meta( (int) $post_id, self::META_KEY, true ) );
	}

	/**
	 * Chi nhan ID co dinh dang minh tu sinh ra. Gia tri nay di thang vao URL
	 * (?project_key=...) va duoc dung lam khoa mang/option, nen khong duoc tin gia tri tu do trong
	 * postmeta (co the bi sua tay hoac con sot tu ban khac).
	 */
	public static function sanitize_id( $value ) {
		$value = (string) $value;
		return preg_match( '/^prj-\d{14}-[A-Za-z0-9]{4,32}$/', $value ) ? $value : '';
	}

	/* ------------------------------------------------------------------ Du lieu tang du an */

	/** @return array Du lieu cua 1 du an — mang rong neu chua co gi. */
	public static function meta( $project_id ) {
		$all = get_option( self::OPTION_META, array() );
		$all = is_array( $all ) ? $all : array();
		return isset( $all[ $project_id ] ) && is_array( $all[ $project_id ] ) ? $all[ $project_id ] : array();
	}

	/** Ghi de du lieu cua 1 du an (merge nong voi ban dang co). */
	public static function update_meta( $project_id, array $data ) {
		$project_id = self::sanitize_id( $project_id );
		if ( $project_id === '' ) {
			return false;
		}
		$all = get_option( self::OPTION_META, array() );
		$all = is_array( $all ) ? $all : array();
		$all[ $project_id ] = array_merge( isset( $all[ $project_id ] ) && is_array( $all[ $project_id ] ) ? $all[ $project_id ] : array(), $data );
		return update_option( self::OPTION_META, $all, false );
	}




	/* ------------------------------------------------------------------ Migration */

	/**
	 * Cap ID cho moi trang chua co, THEO DUNG cach nhom hien tai — xem docblock class.
	 * Chay 1 lan theo version-check tren admin_init, giong Asset_Url_Migrator.
	 */
	public static function maybe_migrate() {
		if ( (int) get_option( self::OPTION_MIGRATED, 0 ) >= self::VERSION ) {
			return;
		}

		$projects = Project_Grouper::get_all_projects();
		foreach ( $projects as $project ) {
			// Du an nay da co ID that (vd tao sau khi co co che nay) thi bo qua.
			$existing = '';
			foreach ( $project['pages'] as $page ) {
				$existing = self::sanitize_id( get_post_meta( (int) $page['post_id'], self::META_KEY, true ) );
				if ( $existing !== '' ) {
					break;
				}
			}
			$project_id = $existing !== '' ? $existing : self::generate_id();

			foreach ( $project['pages'] as $page ) {
				self::assign( (int) $page['post_id'], $project_id );
			}
		}

		update_option( self::OPTION_MIGRATED, self::VERSION, false );
	}
}
