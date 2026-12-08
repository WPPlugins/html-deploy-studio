<?php
/**
 * Header — "Header 3: Icon menu dọc" (redesign hoan toan 08-2026 theo yeu cau truc tiep — THAY THE
 * ban "cot doc co dinh ben trai" cu, xem git log cho ban cu neu can doi chieu). Bo cuc moi: 1 thanh
 * ngang DUY NHAT o MOI kich thuoc man hinh (khong con phan biet desktop/mobile nhu ban cu) — Logo
 * trai, actions (tim kiem/wishlist/tai khoan/gio hang — dung slot 'all' mac dinh cua _actions.php,
 * xem docblock file do) + 1 nut icon menu ben phai. Bam icon menu xo XUONG 1 card dropdown (giong
 * co che ".wpds-header-search-panel", NEO ngay duoi nut, KHONG che het man hinh) chua menu chinh xep
 * DOC — dong lai khi bam lai icon.
 *
 * Toggle dung CHUNG co che voi hamburger cua Header 1/2 (data-wpds-h-menu-toggle bam "is-nav-open"
 * tren <header data-wpds-header>, CSS ".wpds-header-03.is-nav-open .wpds-header-03-menu-panel"
 * quyet dinh hien/an — JS KHONG doi, xem _scroll-script.php) — CHI khac o cho nut nay LUON hien (dung
 * class rieng "wpds-header-03-menu-toggle", KHONG dung class "wpds-header-hamburger" vi class do mac
 * dinh "display:none" va CHI hien duoi 768px, khong hop voi y dinh "moi kich thuoc man hinh" o day).
 *
 * Xem variant-1.php ve quy uoc chung con lai (nguon du lieu $wpds_h_settings, 3 partial dung chung).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$wpds_h_settings = isset( $GLOBALS['wpds_header_settings'] ) && is_array( $GLOBALS['wpds_header_settings'] )
	? $GLOBALS['wpds_header_settings']
	: \WPDS\Layouts_Options::header_settings();

$wpds_h_wrap_class = 'wpds-header-03';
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
	<div class="wpds-header-03-bar">
		<?php include __DIR__ . '/_logo.php'; ?>
		<div class="wpds-header-03-right">
			<?php include __DIR__ . '/_actions.php'; ?>
			<div class="wpds-header-03-menu-group">
				<button type="button" class="wpds-header-icon-btn wpds-header-03-menu-toggle" data-wpds-h-menu-toggle aria-label="<?php esc_attr_e( 'Mở menu', 'html-deploy-studio' ); ?>" aria-expanded="false">
					<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
				</button>
				<div class="wpds-header-03-menu-panel">
					<?php include __DIR__ . '/_menu.php'; ?>
				</div>
			</div>
		</div>
	</div>
</header>
<?php include __DIR__ . '/_scroll-script.php'; ?>
