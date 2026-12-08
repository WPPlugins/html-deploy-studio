<?php
/**
 * Footer — "Footer 1: Footer Classic" (rewrite hoan toan 08-2026, cung kien truc voi Header — xem
 * docblock Layouts_Options::footer_settings()). Newsletter (neu bat) nam TREN CUNG → Footer chinh (grid:
 * logo+mo ta+social | cac cot Liên kết Footer theo nhom | cot Liên hệ) → Bottom bar (ban quyen + icon
 * thanh toan). KHONG boc <html>/<head>/<body> — file nay duoc include() thang vao GIUA 1 trang dang mo
 * <body> roi, xem Template_Library::render_category_inner()/Layouts_Preview::render_footer()/
 * Render_Compiler::render_swap_section() — CA 3 duong deu gan $GLOBALS['wpds_footer_settings'] TRUOC
 * KHI include file nay (fallback duoi day chi la phong ve).
 *
 * TOAN BO noi dung (logo/brand/link/social/contact/newsletter/copyright/payment/mau) doc TU 1 NGUON
 * DUY NHAT — $wpds_f_settings (= Layouts_Options::footer_settings()) — KHONG bien the nao tu luu ban
 * sao rieng. 7 khoi con dung CHUNG boi CA 3 bien the (Footer 1/2/3): _logo/_links/_social/_contact/
 * _newsletter/_copyright/_payment.php — chi khac CACH SAP XEP (bo tri), khong khac du lieu, dung y
 * kien truc "Template = bo tri, Cài đặt chung = nội dung".
 *
 * Ban do (08-2026, theo yeu cau truc tiep "thêm cho cả 3 mẫu Footer" — ban dau chi lam rieng
 * variant-2.php, xem docblock file do de biet lich su/ky thuat day du) — CUNG ky thuat voi variant-2.php:
 * grid CHI co dung 4 track co dinh (1.4fr brand + 3x1fr), khi ban do THAT SU se hien (bat + co dia
 * chi) thi GIOI HAN link_groups xuong 2 NHOM DAU de nhuong 1 track cho ban do; ban do TAT (mac dinh)
 * → hanh vi giu nguyen 100% nhu truoc.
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

$wpds_f_map_shows = ! empty( $wpds_f_settings['map_enabled'] ) && trim( (string) $wpds_f_settings['map_address'] ) !== '';
?>
<footer class="wpds-footer-01" style="<?php echo esc_attr( $wpds_f_style_vars ); ?>">
	<?php include __DIR__ . '/_newsletter.php'; ?>
	<div class="wpds-footer-01-main">
		<div class="wpds-footer-01-main-inner">
			<div class="wpds-footer-col wpds-footer-brand-col">
				<?php include __DIR__ . '/_logo.php'; ?>
				<?php if ( $wpds_f_settings['brand_description'] !== '' ) : ?>
					<p class="wpds-footer-brand-desc"><?php echo esc_html( $wpds_f_settings['brand_description'] ); ?></p>
				<?php endif; ?>
				<?php include __DIR__ . '/_social.php'; ?>
			</div>
			<?php if ( $wpds_f_map_shows ) : ?>
				<?php
				$wpds_f_settings_full = $wpds_f_settings;
				$wpds_f_settings['link_groups'] = array_slice( is_array( $wpds_f_settings_full['link_groups'] ) ? $wpds_f_settings_full['link_groups'] : array(), 0, 2 );
				include __DIR__ . '/_links.php';
				$wpds_f_settings = $wpds_f_settings_full;
				?>
				<div class="wpds-footer-col wpds-footer-map-col">
					<h3 class="wpds-footer-col-title"><?php esc_html_e( 'Bản đồ', 'html-deploy-studio' ); ?></h3>
					<?php include __DIR__ . '/_map.php'; ?>
				</div>
			<?php else : ?>
				<?php include __DIR__ . '/_links.php'; ?>
			<?php endif; ?>
			<?php include __DIR__ . '/_contact.php'; ?>
		</div>
	</div>
	<div class="wpds-footer-01-bottom">
		<div class="wpds-footer-01-bottom-inner">
			<?php include __DIR__ . '/_copyright.php'; ?>
			<?php include __DIR__ . '/_payment.php'; ?>
		</div>
	</div>
</footer>
