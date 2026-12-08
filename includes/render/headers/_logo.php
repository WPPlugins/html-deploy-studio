<?php
/**
 * Logo (+ ten thuong hieu fallback) — 1 trong 4 partial dung CHUNG boi ca 3 bien the (xem docblock
 * Layouts_Options::header_settings()). CHI 1 logo DUY NHAT (header_logo_id) — dung CHUNG cho moi ngu
 * canh (desktop/mobile/khi cuon), theo yeu cau truc tiep "chỉ hiển thị 1 logo thôi... thêm site logo
 * là được áp dụng chứ không phân biệt Logo chính/Logo mobile/Dùng logo riêng khi cuộn (sticky)" — truoc
 * do (08-2026) co rieng logo_mobile_id/sticky_logo_id cho tung ngu canh, da BO theo yeu cau nay.
 *
 * 3 trang thai: (1) co logo that (attachment ID hop le) → <img>; (2) chua co logo, nguoi xem la admin →
 * placeholder "Chưa có logo" (dung y trang thai rong trong yeu cau — nhac admin ma khong lam khach vang
 * lai thay 1 dong chu la); (3) chua co logo, khach vang lai → chu ten site (get_bloginfo('name') —
 * KHONG con field header_brand_name rieng cua plugin, xem docblock DEFAULTS trong Layouts_Options: da
 * BO theo yeu cau truc tiep "Tên thương hiệu Tagline bỏ nhé này có trong WordPress rồi", dung THANG
 * Cai dat chung > Trang chu cua WordPress (Site Title) thay vi luu ban sao rieng trong plugin).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$wpds_h_logo_id    = (int) $wpds_h_settings['logo_id'];
$wpds_h_brand_text = get_bloginfo( 'name' );
?>
<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="wpds-header-brand" aria-label="<?php echo esc_attr( $wpds_h_brand_text ); ?>">
	<?php if ( $wpds_h_logo_id > 0 ) : ?>
		<?php echo wp_get_attachment_image( $wpds_h_logo_id, 'medium', false, array( 'class' => 'wpds-header-brand-img' ) ); ?>
	<?php elseif ( current_user_can( 'manage_options' ) ) : ?>
		<span class="wpds-header-brand-placeholder"><?php esc_html_e( 'Chưa có logo', 'html-deploy-studio' ); ?></span>
	<?php else : ?>
		<span class="wpds-header-brand-text"><?php echo esc_html( $wpds_h_brand_text ); ?></span>
	<?php endif; ?>
</a>
