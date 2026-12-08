<?php
/**
 * Thanh "Đăng ký nhận tin" — 1 trong 7 partial dung CHUNG boi ca 3 bien the (xem docblock
 * Layouts_Options::footer_settings()). CHI la HTML trinh bay (khong co backend luu email that — plugin
 * nay KHONG co bang DB/tich hop email-marketing nao cho newsletter, dung tinh than "HTML First" da ap
 * dung cho cac vung tuong tu chua co chuc nang that trong plugin, vd nut CTA "#" o header cu) — form
 * submit ve chinh URL hien tai (GET, khong lam gi ca) de KHONG bi loi 404/khong co action nao xu ly,
 * nhung KHONG luu/gui email di dau.
 *
 * Ghi chu nho "(Chỉ admin thấy)..." nhac dieu nay da BO (08-2026, theo yeu cau truc tiep "bỏ luôn
 * cái này") — hanh vi form (KHONG luu email that) khong doi, chi khong con hien dong ghi chu do voi
 * admin nua.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( empty( $wpds_f_settings['newsletter_enabled'] ) ) {
	return;
}
?>
<div class="wpds-footer-newsletter">
	<div class="wpds-footer-newsletter-inner">
		<div class="wpds-footer-newsletter-text">
			<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 6-10 7L2 6"/></svg>
			<div>
				<strong><?php echo esc_html( $wpds_f_settings['newsletter_title'] ); ?></strong>
				<?php if ( $wpds_f_settings['newsletter_description'] !== '' ) : ?>
					<p><?php echo esc_html( $wpds_f_settings['newsletter_description'] ); ?></p>
				<?php endif; ?>
			</div>
		</div>
		<form class="wpds-footer-newsletter-form" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
			<input type="email" name="wpds_newsletter_email" placeholder="<?php echo esc_attr( $wpds_f_settings['newsletter_placeholder'] ); ?>" required>
			<button type="submit"><?php echo esc_html( $wpds_f_settings['newsletter_button_text'] ); ?></button>
		</form>
	</div>
</div>
