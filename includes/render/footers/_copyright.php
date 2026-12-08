<?php
/**
 * Dong ban quyen — 1 trong 7 partial dung CHUNG boi ca 3 bien the (xem docblock
 * Layouts_Options::footer_settings()). footer_copyright_text rong (mac dinh) → tu sinh
 * "© {nam hien tai} {ten thuong hieu/site}. All rights reserved." — KHONG can admin tu go nam moi moi
 * dau nam. footer_copyright_position (left/center/right) dieu khien CANH LE qua class dung chung
 * (xem shortcodes.css).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( empty( $wpds_f_settings['copyright_enabled'] ) ) {
	return;
}
if ( $wpds_f_settings['copyright_text'] !== '' ) {
	$wpds_f_text = $wpds_f_settings['copyright_text'];
} else {
	$wpds_f_brand = $wpds_f_settings['brand_name'] !== '' ? $wpds_f_settings['brand_name'] : get_bloginfo( 'name' );
	/* translators: 1: nam hien tai, 2: ten thuong hieu/site */
	$wpds_f_text = sprintf( esc_html__( '© %1$s %2$s. All rights reserved.', 'html-deploy-studio' ), gmdate( 'Y' ), $wpds_f_brand );
}
?>
<p class="wpds-footer-copyright wpds-footer-copyright--<?php echo esc_attr( $wpds_f_settings['copyright_position'] ); ?>"><?php echo esc_html( $wpds_f_text ); ?></p>
