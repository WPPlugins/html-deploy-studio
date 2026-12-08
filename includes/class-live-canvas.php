<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Live Canvas — phia FRONT-END (chang B).
 *
 * Trang da deploy duoc nhung nguyen ven vao 1 <iframe> trong tab "Pages" cua man Chi tiet Project.
 * Class nay chi lam DUNG 1 viec: khi URL co ?wpds_editor=1 VA nguoi xem thuc su co quyen sua bai do,
 * thi nap them 1 cap css/js "cau noi" vao chinh trang that. Ngoai truong hop do, trang cong khai
 * KHONG he bi dong them mot byte nao — khach vao xem khong bao gio tai file cua trinh sua.
 *
 * Vi sao phai la iframe chu khong nhung thang HTML trang vao wp-admin: trang deploy mang theo CSS/JS
 * rieng cua ban HTML goc (reset, grid, bien --mau rieng). Do thang vao wp-admin la 2 bo CSS de len
 * nhau, vo ca hai. iframe giu trang that nguyen ven — thay dung cai khach se thay.
 *
 * Cau noi noi chuyen voi man admin bang postMessage (cung origin, van kiem tra origin 2 dau) —
 * KHONG dung localStorage/cookie chung, va cung KHONG cho iframe goi thang REST: moi thao tac ghi
 * deu do phia admin thuc hien (xem Field_REST_Controller), iframe chi bao "nguoi dung vua bam vao
 * o nao" va "hay ve lai o nay theo gia tri moi".
 */
class Live_Canvas {

	const QUERY_FLAG = 'wpds_editor';

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue_bridge' ) );
	}

	/** Co ?wpds_editor=1 tren URL hay khong — dung chung boi filter an admin bar trong Plugin. */
	public static function is_editor_request() {
		return isset( $_GET[ self::QUERY_FLAG ] ) && $_GET[ self::QUERY_FLAG ] === '1'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- chi la 1 co hien thi, khong thay doi du lieu gi.
	}

	/**
	 * 3 dieu kien PHAI dung du: dang o che do editor, dang xem 1 trang don, va nguoi dang xem co
	 * quyen sua DUNG bai do. Thieu bat ky dieu nao thi im lang khong nap gi — mot khach vang lai
	 * ma go tay ?wpds_editor=1 vao URL se chi thay trang binh thuong.
	 */
	public static function maybe_enqueue_bridge() {
		if ( ! self::is_editor_request() || ! is_singular() ) {
			return;
		}
		$post_id = get_queried_object_id();
		if ( ! $post_id || ! current_user_can( 'edit_page', $post_id ) ) {
			return;
		}
		if ( ! get_post_meta( $post_id, '_wpds_managed', true ) ) {
			return;
		}

		wp_enqueue_style( 'wpds-editor-bridge', WPDS_PLUGIN_URL . 'assets/css/wpds-editor-bridge.css', array(), WPDS_VERSION );
		wp_enqueue_script( 'wpds-editor-bridge', WPDS_PLUGIN_URL . 'assets/js/wpds-editor-bridge.js', array(), WPDS_VERSION, true );
		wp_localize_script( 'wpds-editor-bridge', 'wpdsEditorBridge', array(
			'postId' => $post_id,
			// Origin cua man admin — cau noi chi chap nhan/gui postMessage toi dung dia chi nay,
			// khong dung '*' (trang that co the bi nhung o cho khac ma minh khong luong truoc).
			'origin' => self::admin_origin(),
		) );
	}

	/** Phan scheme://host cua wp-admin, de doi chieu event.origin cua postMessage. */
	public static function admin_origin() {
		$parts = wp_parse_url( admin_url() );
		if ( empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return '';
		}
		return $parts['scheme'] . '://' . $parts['host'] . ( empty( $parts['port'] ) ? '' : ':' . $parts['port'] );
	}
}
