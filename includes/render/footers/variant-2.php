<?php
/**
 * Footer — "Footer 2: Footer Modern" (rewrite hoan toan 08-2026). Bo tri GIONG HET variant-1.php ve
 * CAU TRUC/du lieu (dung chung 7 partial) — chi khac o CACH TRINH BAY qua CSS rieng (prefix
 * .wpds-footer-02-*, xem shortcodes.css): newsletter noi bat hon (khung rieng, bo goc/bong), tieu de cot
 * VIET HOA, khoang cach rong hon — dung y "Bố cục hiện đại". Xem variant-1.php ve quy uoc chung day du
 * (nguon du lieu $wpds_f_settings, 7 partial dung chung).
 *
 * Ban do (08-2026, theo yeu cau truc tiep "Footer 2 — Footer Modern muon chen ban do", REWRITE lan 2
 * theo yeu cau tiep theo "muốn vào khối luôn bỏ 1 cái" — bo qua lan 1 dat ban do thanh 1 dai rieng
 * full-width duoi cung, nhin tach roi/de nham la loi) — RIENG bien the nay, ban do gio la 1 COT NGAY
 * TRONG hang 4 cot .wpds-footer-02-main-inner (thay 1 trong cac nhom "Liên kết Footer"), KHONG con la
 * 1 khoi rieng ben duoi nua. Grid CHI co dung 4 track co dinh (1.4fr brand + 3x1fr) — khi ban do THAT
 * SU se hien (bat + co dia chi), GIOI HAN link_groups xuong 2 NHOM DAU (thay vi TAT CA) de nhuong 1
 * track cho ban do (brand + 2 nhom + ban do = du 4); khi ban do TAT (mac dinh) thi HANH VI GIU
 * NGUYEN — hien du TAT CA nhom nhu truoc, khong cat bot gi ca. Ky thuat gioi han: gan TAM $wpds_f_settings
 * (bien local dang duoc _links.php doc lai) sang 1 ban sao chi doi link_groups, include, roi tra ve
 * gia tri GOC ngay sau do — cac include con lai (_contact.php/_copyright.php...) van doc DUNG du lieu
 * that, khong mat gi. Ky thuat nay duoc COPY sang variant-1.php nguyen ven (cung grid 4 track co
 * dinh); variant-3.php (grid auto-fit, khong track co dinh) dung 1 cach ngan gon hon — xem docblock
 * rieng tung file (theo yeu cau truc tiep tiep theo "thêm cho cả 3 mẫu Footer").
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
<footer class="wpds-footer-02" style="<?php echo esc_attr( $wpds_f_style_vars ); ?>">
	<?php include __DIR__ . '/_newsletter.php'; ?>
	<div class="wpds-footer-02-main">
		<div class="wpds-footer-02-main-inner">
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
	<div class="wpds-footer-02-bottom">
		<div class="wpds-footer-02-bottom-inner">
			<?php include __DIR__ . '/_copyright.php'; ?>
			<?php include __DIR__ . '/_payment.php'; ?>
		</div>
	</div>
</footer>
