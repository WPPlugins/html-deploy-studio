<?php
/**
 * Cot "Thông tin liên hệ" — 1 trong 7 partial dung CHUNG boi ca 3 bien the (xem docblock
 * Layouts_Options::footer_settings()). 4 muc DOC LAP (dia chi/dien thoai/email/gio lam viec), moi muc
 * co cong tac BAT/TAT rieng — CHI in muc BAT VA co noi dung that (rong = chua cau hinh, khong in nhan
 * suong). Ca 4 muc deu tat/rong → khong in ca cot (return som, khong 1 <div> rong).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$wpds_f_rows = array();
if ( ! empty( $wpds_f_settings['contact_address_enabled'] ) && $wpds_f_settings['contact_address'] !== '' ) {
	$wpds_f_rows[] = array( 'icon' => 'pin', 'text' => $wpds_f_settings['contact_address'], 'href' => '' );
}
if ( ! empty( $wpds_f_settings['contact_phone_enabled'] ) && $wpds_f_settings['contact_phone'] !== '' ) {
	$wpds_f_rows[] = array( 'icon' => 'phone', 'text' => $wpds_f_settings['contact_phone'], 'href' => 'tel:' . preg_replace( '/[^0-9+]/', '', $wpds_f_settings['contact_phone'] ) );
}
if ( ! empty( $wpds_f_settings['contact_email_enabled'] ) && $wpds_f_settings['contact_email'] !== '' ) {
	$wpds_f_rows[] = array( 'icon' => 'mail', 'text' => $wpds_f_settings['contact_email'], 'href' => 'mailto:' . $wpds_f_settings['contact_email'] );
}
if ( ! empty( $wpds_f_settings['contact_hours_enabled'] ) && $wpds_f_settings['contact_hours'] !== '' ) {
	$wpds_f_rows[] = array( 'icon' => 'clock', 'text' => $wpds_f_settings['contact_hours'], 'href' => '' );
}
if ( empty( $wpds_f_rows ) ) {
	return;
}
$wpds_f_icon_paths = array(
	'pin'   => '<path d="M12 22s7-6.5 7-12a7 7 0 0 0-14 0c0 5.5 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/>',
	'phone' => '<path d="M6.6 10.8a15.3 15.3 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.24c.97.28 1.98.45 3 .48a1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A16 16 0 0 1 3 5a1 1 0 0 1 1-1h3.6a1 1 0 0 1 1 1c.03 1.02.2 2.03.48 3a1 1 0 0 1-.25 1z"/>',
	'mail'  => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 6-10 7L2 6"/>',
	'clock' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
);
?>
<div class="wpds-footer-col wpds-footer-contact">
	<h3 class="wpds-footer-col-title"><?php esc_html_e( 'Liên hệ', 'html-deploy-studio' ); ?></h3>
	<ul class="wpds-footer-contact-list">
		<?php foreach ( $wpds_f_rows as $wpds_f_row ) : ?>
			<li>
				<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?php echo wp_kses( $wpds_f_icon_paths[ $wpds_f_row['icon'] ], \WPDS\Html_Allowlist::svg_tags() ); ?></svg>
				<?php if ( $wpds_f_row['href'] !== '' ) : ?>
					<a href="<?php echo esc_attr( $wpds_f_row['href'] ); ?>"><?php echo esc_html( $wpds_f_row['text'] ); ?></a>
				<?php else : ?>
					<span><?php echo esc_html( $wpds_f_row['text'] ); ?></span>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
</div>
