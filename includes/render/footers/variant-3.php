<?php
/**
 * Footer — "Footer 3: Footer Minimal" (rewrite hoan toan 08-2026). CUNG nguon du lieu/7 partial voi
 * variant-1/2.php — bo tri GON hon nhieu: logo+mo ta+social can GIUA 1 hang tren cung, cac cot Liên kết/
 * Liên hệ XEP NGANG gon (khong co khoi "brand-col" rieng chiem 1 phan tu grid nhu 2 bien the kia),
 * newsletter (neu bat) la 1 THANH MONG khong noi bat, khoang cach/padding nho hon han — dung y "Thiết
 * kế tối giản, gọn gàng". Xem variant-1.php ve quy uoc chung day du.
 *
 * Ban do (08-2026, theo yeu cau truc tiep "thêm cho cả 3 mẫu Footer" — xem docblock variant-2.php ve
 * lich su/ky thuat day du) — KHAC variant-1/2.php: .wpds-footer-03-links dung grid auto-fit
 * (repeat(auto-fit, minmax(140px,1fr))), KHONG gioi han so track co dinh, nen KHONG can bot bat ky
 * nhom lien ket nao ca — ban do (khi hien) chi la 1 "cot" THEM vao cuoi hang, tu dong co cho rieng.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$wpds_f_settings = isset( $GLOBALS['wpds_footer_settings'] ) && is_array( $GLOBALS['wpds_footer_settings'] )
	? $GLOBALS['wpds_footer_settings']
	: \WPDS\Layouts_Options::footer_settings();

$wpds_f_style_vars = '--wpds-f-bg:' . $wpds_f_settings['color_background']
	. ';--wpds-f-text:' . $wpds_f_settings['color_text']
	. ';--wpds-f-muted:' . $wpds_f_settings['color_muted']
	. ';--wpds-f-link:' . $wpds_f_settings['color_link']
	. ';--wpds-f-hover:' . $wpds_f_settings['color_hover']
	. ';--wpds-f-border:' . $wpds_f_settings['color_border'] . ';';
?>
<footer class="wpds-footer-03" style="<?php echo esc_attr( $wpds_f_style_vars ); ?>">
	<?php include __DIR__ . '/_newsletter.php'; ?>
	<div class="wpds-footer-03-inner">
		<div class="wpds-footer-03-brand">
			<?php include __DIR__ . '/_logo.php'; ?>
			<?php include __DIR__ . '/_social.php'; ?>
		</div>
		<div class="wpds-footer-03-links">
			<?php include __DIR__ . '/_links.php'; ?>
			<?php include __DIR__ . '/_contact.php'; ?>
			<?php if ( ! empty( $wpds_f_settings['map_enabled'] ) && trim( (string) $wpds_f_settings['map_address'] ) !== '' ) : ?>
				<div class="wpds-footer-col wpds-footer-map-col">
					<h3 class="wpds-footer-col-title"><?php esc_html_e( 'Bản đồ', 'html-deploy-studio' ); ?></h3>
					<?php include __DIR__ . '/_map.php'; ?>
				</div>
			<?php endif; ?>
		</div>
		<div class="wpds-footer-03-bottom">
			<?php include __DIR__ . '/_copyright.php'; ?>
			<?php include __DIR__ . '/_payment.php'; ?>
		</div>
	</div>
</footer>
