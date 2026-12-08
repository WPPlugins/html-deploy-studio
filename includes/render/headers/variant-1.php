<?php
/**
 * Header — "Header 1: Thanh menu ngang" (rewrite hoan toan 08-2026, thay the ban "Classic Business" cu
 * — xem PLAN/changelog). Logo trai → Menu giua → Actions (tim kiem/gio hang/yeu thich/tai khoan) phai.
 * KHONG boc <html>/<head>/<body> — file nay duoc include() thang vao GIUA 1 trang dang mo <body> roi,
 * xem Template_Library::render_category_inner()/Layouts_Preview::render_header()/Render_Compiler::
 * render_swap_section() — CA 3 duong deu gan $GLOBALS['wpds_header_settings'] TRUOC KHI include file
 * nay (fallback duoi day chi la phong ve, binh thuong luon co san).
 *
 * TOAN BO noi dung (logo/brand/menu/mau/search/cart/wishlist/account/hanh vi) doc TU 1 NGUON DUY NHAT
 * — $wpds_h_settings (= Layouts_Options::header_settings()) — KHONG bien the nao tu luu ban sao rieng,
 * xem docblock ham do. 3 khoi con dung CHUNG boi CA 3 bien the (Header 1/2/3): _logo.php, _menu.php,
 * _actions.php — chi khac CACH SAP XEP (bo tri), khong khac du lieu, dung y kien truc "Template = bo
 * tri, Cài đặt chung = nội dung". (Hotline/Announcement + partial _announcement.php da BO HAN theo yeu
 * cau truc tiep "bỏ các mục sau đây: 7. Hotline 8. Announcement".)
 *
 * Responsive: 1 markup DUY NHAT (khong render rieng 2 ban desktop/mobile) — hamburger + nut CSS bo
 * ".is-nav-open" tren header (xem _scroll-script.php) lam menu ngang tro thanh dropdown, nhan chu cua
 * cart/account tu an di duoi mobile breakpoint, chi con icon — xem quy tac ".wpds-header-01" trong
 * shortcodes.css.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$wpds_h_settings = isset( $GLOBALS['wpds_header_settings'] ) && is_array( $GLOBALS['wpds_header_settings'] )
	? $GLOBALS['wpds_header_settings']
	: \WPDS\Layouts_Options::header_settings();

$wpds_h_wrap_class = 'wpds-header-01';
if ( 'sticky' === $wpds_h_settings['style'] ) {
	$wpds_h_wrap_class .= ' wpds-header--sticky';
}
if ( 'none' !== $wpds_h_settings['scroll_effect'] ) {
	$wpds_h_wrap_class .= ' wpds-header--scroll-' . $wpds_h_settings['scroll_effect'];
}
$wpds_h_wrap_class .= ' wpds-header--shadow-' . $wpds_h_settings['shadow'];

$wpds_h_style_vars = '--wpds-h-primary:' . $wpds_h_settings['color_primary']
	. ';--wpds-h-secondary:' . $wpds_h_settings['color_secondary']
	. ';--wpds-h-text:' . $wpds_h_settings['color_text']
	. ';--wpds-h-muted:' . $wpds_h_settings['color_muted']
	. ';--wpds-h-bg:' . $wpds_h_settings['color_background']
	. ';--wpds-h-border:' . $wpds_h_settings['color_border']
	. ';--wpds-h-hover:' . $wpds_h_settings['color_hover']
	. ';--wpds-h-active:' . $wpds_h_settings['color_active'] . ';';
?>
<header class="<?php echo esc_attr( $wpds_h_wrap_class ); ?>" data-wpds-header style="<?php echo esc_attr( $wpds_h_style_vars ); ?>">
	<div class="wpds-header-01-bar">
		<button type="button" class="wpds-header-hamburger" data-wpds-h-menu-toggle aria-label="<?php esc_attr_e( 'Mở menu', 'html-deploy-studio' ); ?>" aria-expanded="false">
			<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
		</button>
		<?php include __DIR__ . '/_logo.php'; ?>
		<?php include __DIR__ . '/_menu.php'; ?>
		<?php include __DIR__ . '/_actions.php'; ?>
	</div>
</header>
<?php include __DIR__ . '/_scroll-script.php'; ?>
