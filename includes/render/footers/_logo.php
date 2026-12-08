<?php
/**
 * Logo (+ ten thuong hieu/mo ta fallback) — 1 trong 7 partial dung CHUNG boi ca 3 bien the Footer (xem
 * docblock Layouts_Options::footer_settings()). KHAC Header (da don gian con 1 logo DUY NHAT theo yeu
 * cau rieng cua Header) — Footer GIU 2 logo rieng (logo_id/logo_mobile_id) theo dung spec moi. Ca 2
 * <img> deu XUAT RA CUNG LUC trong 1 <a> duy nhat, an/hien qua CSS thuan theo breakpoint
 * (.wpds-footer-brand-img--desktop/--mobile, xem shortcodes.css) — KHONG can variant-N.php goi include
 * file nay 2 lan voi 1 bien ngu canh rieng nhu ban truoc (don gian hoa, giam 1 diem de quen wiring khi
 * viet them bien the moi). Logo mobile CHUA dat rieng → tu dung LAI logo chinh cho ca 2 kich thuoc
 * (KHONG an mat logo tren mobile chi vi thieu 1 anh rieng).
 *
 * 3 trang thai: (1) co logo that → <img>; (2) chua co logo nao (ca chinh lan mobile), nguoi xem la admin
 * → placeholder "Chưa có logo"; (3) chua co logo, khach vang lai → chu ten thuong hieu
 * (footer_brand_name, hoac ten site neu con de trong).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$wpds_f_logo_id        = (int) $wpds_f_settings['logo_id'];
$wpds_f_logo_mobile_id = (int) $wpds_f_settings['logo_mobile_id'] > 0 ? (int) $wpds_f_settings['logo_mobile_id'] : $wpds_f_logo_id;
$wpds_f_brand_text     = $wpds_f_settings['brand_name'] !== '' ? $wpds_f_settings['brand_name'] : get_bloginfo( 'name' );
?>
<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="wpds-footer-brand" aria-label="<?php echo esc_attr( $wpds_f_brand_text ); ?>">
	<?php if ( $wpds_f_logo_id > 0 || $wpds_f_logo_mobile_id > 0 ) : ?>
		<?php if ( $wpds_f_logo_id > 0 ) : ?>
			<?php echo wp_get_attachment_image( $wpds_f_logo_id, 'medium', false, array( 'class' => 'wpds-footer-brand-img wpds-footer-brand-img--desktop' ) ); ?>
		<?php endif; ?>
		<?php if ( $wpds_f_logo_mobile_id > 0 ) : ?>
			<?php echo wp_get_attachment_image( $wpds_f_logo_mobile_id, 'medium', false, array( 'class' => 'wpds-footer-brand-img wpds-footer-brand-img--mobile' ) ); ?>
		<?php endif; ?>
	<?php elseif ( current_user_can( 'manage_options' ) ) : ?>
		<span class="wpds-footer-brand-placeholder"><?php esc_html_e( 'Chưa có logo', 'html-deploy-studio' ); ?></span>
	<?php else : ?>
		<span class="wpds-footer-brand-text"><?php echo esc_html( $wpds_f_brand_text ); ?></span>
	<?php endif; ?>
</a>
