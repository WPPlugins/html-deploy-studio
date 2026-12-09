<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Ham global (KHONG namespace) dung boi Page_Renderer, cac file header/footer dung san cua plugin
 * (includes/render/headers|footers) va Shortcode_Engine. Require 1 lan duy nhat, som, tu file
 * plugin chinh (html-deploy-studio.php) — KHONG autoload theo class nhu phan con lai cua plugin,
 * vi day la ham thuan (function), khong phai class.
 */

/**
 * Doc noi dung "co the sua" cua 1 field — mac dinh roi ve $default (chinh la gia tri goc trich xuat
 * luc deploy, luu trong recipe) khi chua co ai sua qua man hinh Content Editor (Meta_Boxes).
 */
function wpds_get_field( $post_id, $key, $default = '' ) {
	return metadata_exists( 'post', $post_id, '_wpds_' . $key )
		? get_post_meta( $post_id, '_wpds_' . $key, true )
		: $default;
}

/**
 * Xuat gia tri 1 field kieu RICHTEXT — thay cho wp_kses_post() tran ma Render_Compiler dung truoc
 * day. Khac biet duy nhat: cac shortcode TRONG DANH SACH TRANG duoc phep chay, de nguoi dung chen
 * duoc khoi Blog/San pham/Form vao giua noi dung qua nut "＋ Khối".
 *
 * THU TU HAI BUOC LA BAT BUOC, KHONG DUOC DAO:
 *   1) wp_kses_post() TRUOC — loc HTML nguoi dung nhap.
 *   2) chay shortcode SAU — ket qua cua shortcode la HTML do CHINH plugin sinh ra, khong phai du
 *      lieu nguoi dung, nen khong duoc dua no qua kses.
 * Dao lai (chay shortcode truoc) se lam kses bam nat dau ra hop le cua chinh minh: [wpds_contact]
 * sinh <form>/<input>, [wpds_map] sinh <iframe> — ca 3 the nay KHONG nam trong $allowedposttags.
 *
 * Vi sao KHONG goi do_shortcode() thang: no chay MOI shortcode dang dang ky tren site — tuc mot
 * tai khoan chi co quyen edit_page se chay duoc shortcode cua moi plugin khac. Thay vao do dung
 * get_shortcode_regex( $tags ) + do_shortcode_tag(): dung co che cua WordPress core, chi khop dung
 * cac tag minh cho phep, va KHONG dung toi bien global $shortcode_tags (hoan doi global la khong
 * reentrant — mot fatal giua chung se lam hong shortcode cua ca site cho phan con lai cua request).
 */
function wpds_render_rich( $value ) {
	$html = wp_kses_post( (string) $value );

	if ( strpos( $html, '[' ) === false || ! class_exists( 'WPDS\\Shortcode_Engine' ) ) {
		return $html;
	}
	$tags = \WPDS\Shortcode_Engine::WHITELIST_IN_FIELD;
	if ( empty( $tags ) ) {
		return $html;
	}

	$out = preg_replace_callback( '/' . get_shortcode_regex( $tags ) . '/', 'do_shortcode_tag', $html );

	// preg_replace_callback() tra NULL khi mau bien dich hong hoac gap gioi han backtrack (noi dung
	// dai + nhieu dau ngoac vuong). Tra thang $out ra la CA O NOI DUNG TRANG TRON, mat chu cua khach
	// ma khong bao gi — te hon nhieu so voi viec in ra chuoi shortcode tho. Hong thi lui ve ban da
	// kses, dung nhu hanh vi truoc khi co tinh nang nay.
	return is_string( $out ) ? $out : $html;
}

/**
 * Danh sach muc menu THAT SU dung de render header/footer: NGUON DUY NHAT la menu WordPress dang gan
 * o vi tri "primary" (Giao diện → Menu), chu khong con ban sao dong bang luc deploy. Chua tao menu
 * thi tra mang rong (khong tu moc ra danh sach trang). $frozen giu lai trong chu ky ham cho cac
 * file header/footer goi kem tham so nay, khong dung toi.
 */
function wpds_menu_items( $frozen = array() ) {
	// NGUON DUY NHAT: menu WordPress dang gan o vi tri "primary" (Giao diện → Menu). Yeu cau khach
	// hang: "menu tôi không muốn sử dụng từ deploy nữa, mà chỉ sử dụng menu chính trong WordPress".
	//
	// 2 nguon CU da bo han o day:
	//   1) Menu tu sinh theo du an (Project_Registry::menu_items_for_post) — moi lan deploy them trang
	//      la menu tu moc them muc, khong ai bao no lam vay.
	//   2) $frozen = manifest['menu'] dong bang trong file da compile luc deploy — chinh no lam moi
	//      trang giu 1 ban menu RIENG, sua menu that trong WordPress khong an gi len trang do.
	if ( ! class_exists( 'WPDS\\Site_Menu_Builder' ) ) {
		return array();
	}
	$assigned = \WPDS\Site_Menu_Builder::assigned_items();
	return is_array( $assigned ) ? $assigned : array();
}

/**
 * URL tuyet doi toi 1 file asset tinh (css/js/font/anh khong qua Media Library) cua 1 phien ban
 * deploy cu the — thay cho get_template_directory_uri() cu (khong con "thu muc theme" nao de tro
 * toi nua, asset nam trong uploads/html-deploy-studio/deployed/, xem Render_Compiler::copy_static_assets()).
 */
function wpds_asset_url( $page_key, $version, $rel ) {
	return trailingslashit( \WPDS\Version_Manager::assets_base_url() ) . $page_key . '/' . $version . '/assets/' . ltrim( $rel, '/' );
}

/**
 * Doi tro 1 muc manifest.menu (source: Manifest_Validator::check_menu_items()) sang 1 URL that su
 * — chay o THOI DIEM RENDER (khong phai luc compile), vi trang page_key tro toi co the chua co
 * post_id luc trang HIEN TAI dang compile (nhieu trang trong 1 manifest). Dung boi cac file bien
 * the header/footer (includes/render/headers|footers/variant-N.php, xem Deploy_Options::SWAP_TYPE_TO_OPTION)
 * — KHONG dung wp_nav_menu()/theme_location o day, vi cai do gan voi theme DANG ACTIVE cua site,
 * trai voi muc tieu Front_Renderer la doc lap hoan toan voi theme dang active.
 */
function wpds_resolve_menu_url( array $item ) {
	$link_type = isset( $item['link_type'] ) ? $item['link_type'] : '';
	$target    = isset( $item['target'] ) ? (string) $item['target'] : '';

	if ( $link_type === 'external' ) {
		return $target !== '' ? $target : '#';
	}
	if ( $link_type === 'anchor' ) {
		return '#' . ltrim( $target, '#' );
	}
	if ( $link_type === 'page' && $target !== '' ) {
		$ids = get_posts( array(
			'post_type'      => 'page',
			'post_status'    => 'any',
			'meta_key'       => '_wpds_page_key', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- meta rieng cua plugin, tra 1 post duy nhat theo page_key khi resolve link noi bo giua cac trang da deploy.
			'meta_value'     => $target, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- xem ghi chu tren.
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		) );
		return ! empty( $ids ) ? get_permalink( $ids[0] ) : '#';
	}
	return '#';
}
