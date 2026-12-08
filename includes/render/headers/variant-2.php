<?php
/**
 * Header — "Header 2: Logo giữa" (rewrite hoan toan 08-2026, cap nhat 08-2026: tach icon tim kiem
 * sang trai). Hang tren: khoi trai (hamburger mobile + icon tim kiem) / logo can giua / khoi phai
 * (wishlist/account/cart) — dung CSS Grid 3 cot (1fr auto 1fr) de logo LUON can giua chinh xac du 2
 * ben khong doi xung. _actions.php duoc include 2 LAN voi $wpds_h_actions_slot = 'search' | 'rest'
 * (xem docblock file do) de tach icon tim kiem ra khoi cum wishlist/account/cart. Hang duoi: menu
 * ngang can giua. Xem variant-1.php ve quy uoc chung (nguon du lieu $wpds_h_settings, 3 partial dung
 * chung, responsive 1 markup DUY NHAT).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$wpds_h_settings = isset( $GLOBALS['wpds_header_settings'] ) && is_array( $GLOBALS['wpds_header_settings'] )
	? $GLOBALS['wpds_header_settings']
	: \WPDS\Layouts_Options::header_settings();

$wpds_h_wrap_class = 'wpds-header-02';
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
	<div class="wpds-header-02-top">
		<div class="wpds-header-02-left">
			<button type="button" class="wpds-header-hamburger" data-wpds-h-menu-toggle aria-label="<?php esc_attr_e( 'Mở menu', 'html-deploy-studio' ); ?>" aria-expanded="false">
				<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
			</button>
			<?php
			// Icon tim kiem sang khoi trai, canh hamburger — wishlist/account/cart sang khoi phai (duoi
			// day) de logo van can giua chinh xac. Xem docblock _actions.php ve tham so slot.
			$wpds_h_actions_slot = 'search';
			include __DIR__ . '/_actions.php';
			unset( $wpds_h_actions_slot );
			?>
		</div>
		<?php include __DIR__ . '/_logo.php'; ?>
		<div class="wpds-header-02-right">
			<?php
			$wpds_h_actions_slot = 'rest';
			include __DIR__ . '/_actions.php';
			unset( $wpds_h_actions_slot );
			?>
		</div>
	</div>
	<div class="wpds-header-02-bottom">
		<?php include __DIR__ . '/_menu.php'; ?>
	</div>
</header>
<?php include __DIR__ . '/_scroll-script.php'; ?>
