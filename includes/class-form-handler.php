<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Xu ly submit cua 2 form CONG KHAI (contact/newsletter, xem class-shortcode-engine.php) — form
 * DAU TIEN trong plugin nay khach VANG LAI (chua dang nhap) co the nop duoc, nen ca 2 action deu
 * dang ky THEM ban "_nopriv_" (xem Plugin::__construct()) — moi admin_post_* khac trong plugin nay
 * tu truoc gio deu CHI danh cho admin da dang nhap, KHONG can ban nopriv.
 */
class Form_Handler {

	/**
	 * Chu ky cua 1 dia chi nhan thu — wp_hash() (HMAC voi salt rieng cua site, khong doan duoc tu
	 * ben ngoai). Dung boi Shortcode_Engine::render_contact() luc in form va boi
	 * verified_recipient() luc nhan submit.
	 */
	public static function recipient_signature( $recipient, $post_id = 0 ) {
		$recipient = trim( (string) $recipient );
		if ( $recipient === '' ) {
			return '';
		}
		// GAN post_id vao chu ky: khong co no thi 1 chu ky thu duoc o trang A dung lai duoc o trang
		// B, va van con hieu luc ca sau khi admin da go shortcode khoi trang goc.
		return wp_hash( 'wpds_contact_recipient|' . (int) $post_id . '|' . $recipient );
	}

	/**
	 * Danh sach dia chi ĐƯỢC PHÉP nhan thu lien he.
	 *
	 * Mac dinh CHI co admin_email cua site. Muon them dia chi khac thi phai la nguoi co quyen
	 * `manage_options` — qua option `wpds_contact_recipients` (mang email) hoac filter cung ten.
	 * CO Y khong lam UI cho no o ban nay: chua co nhu cau that, va moi o nhap them deu la them mot
	 * cho de sai.
	 *
	 * @return string Dia chi hop le de dung; luon roi ve admin_email neu $wanted khong duoc phep.
	 */
	public static function allowed_recipient( $wanted ) {
		$fallback = (string) get_option( 'admin_email' );
		$wanted   = sanitize_email( (string) $wanted );
		if ( $wanted === '' ) {
			return $fallback;
		}

		$allowed = (array) apply_filters( 'wpds_contact_recipients', (array) get_option( 'wpds_contact_recipients', array() ) );
		$allowed[] = $fallback;
		$allowed = array_filter( array_map( 'sanitize_email', $allowed ) );

		return in_array( $wanted, $allowed, true ) ? $wanted : $fallback;
	}

	/**
	 * Dia chi nhan thu ĐÃ ĐƯỢC XÁC MINH cho lan submit nay.
	 *
	 * LO HONG DA VA (open mail relay): truoc day ham handle_contact_submit() lay thang
	 * $_POST['wpds_recipient'], chi qua sanitize_email() roi gui. Nghia la bat ky ai — ke ca khach
	 * vang lai chua dang nhap — cung co the nop admin-post.php voi dia chi tuy y va muon site nay
	 * gui thu di ho, ca ve mat ky thuat lan uy tin ten mien. Nonce KHONG chan duoc: nonce cho user
	 * chua dang nhap la cong khai, chi can tai trang la co.
	 *
	 * Cach va: dia chi phai di kem chu ky HMAC do CHINH site tao luc in form (recipient_signature()).
	 * Khong co chu ky / chu ky sai / dia chi rong -> lui ve admin_email. CO Y khong bao loi ra man
	 * hinh: thu van den duoc chu site (khong mat lien he cua khach), con ke tan cong thi khong bao
	 * gio dieu huong duoc thu ra ngoai. hash_equals() de so sanh theo thoi gian hang so.
	 */
	private static function verified_recipient( $post_id = 0 ) {
		$fallback  = (string) get_option( 'admin_email' );
		$recipient = isset( $_POST['wpds_recipient'] ) ? sanitize_email( wp_unslash( $_POST['wpds_recipient'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- xem docblock class (nonce KHONG bao ve duoc form nopriv/khach vang lai — dung chu ky HMAC verified_recipient()/recipient_signature() thay the); da qua sanitize_email()/wp_unslash().
		if ( $recipient === '' ) {
			return $fallback;
		}
		// HAI cua, phai qua ca hai:
		//  1) Dia chi phai nam trong danh sach cho phep — chan "signing oracle" (site tu ky cho dia
		//     chi ma ke tan cong tu viet vao shortcode).
		//  2) Chu ky phai khop, va khop VOI DUNG TRANG NAY — chan viec lay chu ky cua trang khac.
		if ( self::allowed_recipient( $recipient ) !== $recipient ) {
			return $fallback;
		}
		$sig      = isset( $_POST['wpds_recipient_sig'] ) ? sanitize_text_field( wp_unslash( $_POST['wpds_recipient_sig'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- xem ghi chu tren; da qua sanitize_text_field()/wp_unslash().
		$expected = self::recipient_signature( $recipient, $post_id );
		if ( $sig === '' || $expected === '' || ! hash_equals( $expected, $sig ) ) {
			return $fallback;
		}
		return $recipient;
	}

	public static function handle_contact_submit() {
		check_admin_referer( 'wpds_contact_submit' );

		$redirect = isset( $_POST['wpds_redirect'] ) ? esc_url_raw( wp_unslash( $_POST['wpds_redirect'] ) ) : home_url( '/' );

		// Honeypot: field an (CSS, xem .wpds-hp-field) — nguoi thuc khong bao gio dien vao duoc,
		// bot dien tu dong thi co. Im lang bao "thanh cong" cho bot (KHONG bao loi ro de bot biet
		// bi phat hien va thu cach khac), nhung THAT SU khong gui mail nao ca.
		if ( ! empty( $_POST['wpds_hp'] ) ) {
			wp_safe_redirect( add_query_arg( 'wpds_contact', 'success', $redirect ) );
			exit;
		}

		$post_id = isset( $_POST['wpds_post_id'] ) ? (int) $_POST['wpds_post_id'] : 0;
		if ( ! $post_id || get_post_meta( $post_id, '_wpds_managed', true ) !== '1' ) {
			wp_safe_redirect( add_query_arg( 'wpds_contact', 'error', $redirect ) );
			exit;
		}

		$recipient = self::verified_recipient( $post_id );

		// Gop TAT CA field nguoi dung tu nhap (tru cac field ky thuat cua chinh form) thanh 1 noi
		// dung email don gian — khong biet truoc chinh xac field nao (tuy manifest.forms cua tung
		// trang), nen khong the ma cung ten field nhu 'name'/'message'.
		$skip     = array( 'action', 'wpds_post_id', 'wpds_recipient', 'wpds_recipient_sig', 'wpds_redirect', 'wpds_hp', '_wpnonce', '_wp_http_referer' );
		$lines    = array();
		$reply_to = '';
		$posted   = map_deep( wp_unslash( $_POST ), 'sanitize_textarea_field' );
		foreach ( $posted as $raw_key => $val ) {
			$key = sanitize_key( (string) $raw_key );
			if ( $key === '' || in_array( $key, $skip, true ) || ! is_string( $val ) || $val === '' ) {
				continue;
			}
			$lines[] = ucfirst( str_replace( '_', ' ', $key ) ) . ': ' . $val;
			if ( $reply_to === '' && strpos( $key, 'email' ) !== false && is_email( $val ) ) {
				$reply_to = $val;
			}
		}

		if ( empty( $lines ) ) {
			wp_safe_redirect( add_query_arg( 'wpds_contact', 'error', $redirect ) );
			exit;
		}

		$subject = sprintf( 'Liên hệ mới từ trang "%s"', get_the_title( $post_id ) ? get_the_title( $post_id ) : get_bloginfo( 'name' ) );
		$headers = $reply_to !== '' ? array( 'Reply-To: ' . $reply_to ) : array();
		$sent    = wp_mail( $recipient, $subject, implode( "\n", $lines ), $headers );

		wp_safe_redirect( add_query_arg( 'wpds_contact', $sent ? 'success' : 'error', $redirect ) );
		exit;
	}

	public static function handle_newsletter_submit() {
		check_admin_referer( 'wpds_newsletter_submit' );

		$redirect = isset( $_POST['wpds_redirect'] ) ? esc_url_raw( wp_unslash( $_POST['wpds_redirect'] ) ) : home_url( '/' );

		if ( ! empty( $_POST['wpds_hp'] ) ) {
			wp_safe_redirect( add_query_arg( 'wpds_newsletter', 'success', $redirect ) );
			exit;
		}

		$email = isset( $_POST['wpds_email'] ) ? sanitize_email( wp_unslash( $_POST['wpds_email'] ) ) : '';
		if ( ! is_email( $email ) ) {
			wp_safe_redirect( add_query_arg( 'wpds_newsletter', 'error', $redirect ) );
			exit;
		}

		$post_id = isset( $_POST['wpds_post_id'] ) ? (int) $_POST['wpds_post_id'] : 0;
		$section = isset( $_POST['wpds_section'] ) ? sanitize_key( wp_unslash( $_POST['wpds_section'] ) ) : '';
		Newsletter_Store::insert_or_update( $email, $post_id, $section );

		wp_safe_redirect( add_query_arg( 'wpds_newsletter', 'success', $redirect ) );
		exit;
	}
}
