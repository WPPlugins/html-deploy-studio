<?php
/**
 * Cac cot "Liên kết Footer" — 1 trong 7 partial dung CHUNG boi ca 3 bien the (xem docblock
 * Layouts_Options::footer_settings()). $wpds_f_settings['link_groups'] la mang NHOM ({id,title,items})
 * — MOI nhom co it nhat 1 muc BAT (enabled) se in thanh 1 cot RIENG, KHONG gioi han so cot cung nhu
 * Header (chi 1 menu phang) — CSS grid ".wpds-footer-links" tu dan deu (auto-fit) bat ke co bao nhieu
 * nhom, xem shortcodes.css. Nhom KHONG co muc nao BAT (het thay bi tat, hoac rong) → bo qua CA nhom do,
 * khong in 1 cot tieu de suong khong noi dung.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$wpds_f_groups = is_array( $wpds_f_settings['link_groups'] ) ? $wpds_f_settings['link_groups'] : array();
$wpds_f_visible_groups = array();
foreach ( $wpds_f_groups as $wpds_f_group ) {
	$wpds_f_group_items = array_values( array_filter(
		is_array( $wpds_f_group['items'] ?? null ) ? $wpds_f_group['items'] : array(),
		function ( $item ) { return ! empty( $item['enabled'] ); }
	) );
	if ( ! empty( $wpds_f_group_items ) ) {
		$wpds_f_visible_groups[] = array( 'title' => $wpds_f_group['title'], 'items' => $wpds_f_group_items );
	}
}
if ( empty( $wpds_f_visible_groups ) ) {
	if ( current_user_can( 'manage_options' ) ) {
		echo '<p class="wpds-footer-links-empty">' . esc_html__( 'Chưa có liên kết nào — thêm trong "Cài đặt chung" → Liên kết Footer.', 'html-deploy-studio' ) . '</p>';
	}
	return;
}
?>
<?php foreach ( $wpds_f_visible_groups as $wpds_f_group ) : ?>
	<div class="wpds-footer-col">
		<h3 class="wpds-footer-col-title"><?php echo esc_html( $wpds_f_group['title'] ); ?></h3>
		<ul class="wpds-footer-col-list">
			<?php foreach ( $wpds_f_group['items'] as $wpds_f_item ) : ?>
				<li><a href="<?php echo esc_url( $wpds_f_item['url'] ); ?>"><?php echo esc_html( $wpds_f_item['label'] ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	</div>
<?php endforeach; ?>
