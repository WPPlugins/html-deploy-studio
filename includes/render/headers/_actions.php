<?php
/**
 * Cum icon hanh dong (Tim kiem/Gio hang/Yeu thich/Tai khoan) — 1 trong 4 partial dung CHUNG
 * boi ca 3 bien the (xem docblock Layouts_Options::header_settings()). KHONG dung lai shortcode
 * [wpds_cart]/[wpds_search] co san (Shortcode_Engine::render_cart()/render_search()) vi 2 ham do
 * KHONG ho tro cart_show_total/cart_text/search_placeholder rieng theo yeu cau moi — nhung COPY LAI
 * dung nguyen ky thuat "WooCommerce chưa cài — admin thấy ghi chú, khách thấy trống, KHONG BAO GIO
 * loi/fatal" da chung minh o render_cart() (khong goi thang WC()->cart neu class WooCommerce khong
 * ton tai).
 *
 * Wishlist: KHONG co trang dich rieng nao trong plugin nay (xem assets/js/wpds-wc-product-extras.js —
 * chi luu localStorage, chua co man hinh "Danh sách yêu thích" rieng) nen href="#", chi hien SO LUONG
 * that qua data-wpds-h-wishlist-count (script dong bo dat trong _logo.php... KHONG, dat trong file
 * scroll-script dung chung — xem variant-N.php) doc key 'wpdsWishlist' CUNG 1 gia tri voi trang chi
 * tiet san pham, dam bao so luong luon dong bo giua header va nut wishlist tren the/trang san pham.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$wpds_h_wc_active = class_exists( 'WooCommerce' ) && function_exists( 'WC' );
// Slot: 'all' (mac dinh — Header 1/3 luon dung, KHONG doi hanh vi/markup cu) | 'search' (chi icon
// tim kiem) | 'rest' (wishlist+account+cart). Chi Header 2 (variant-2.php) truyen 2 slot sau, de
// tach icon tim kiem sang khoi trai va giu wishlist/account/cart o khoi phai quanh logo giua.
$wpds_h_actions_slot = isset( $wpds_h_actions_slot ) ? $wpds_h_actions_slot : 'all';
$wpds_h_show_search  = in_array( $wpds_h_actions_slot, array( 'all', 'search' ), true );
$wpds_h_show_rest    = in_array( $wpds_h_actions_slot, array( 'all', 'rest' ), true );
?>
<div class="wpds-header-actions<?php echo 'all' === $wpds_h_actions_slot ? '' : ' wpds-header-actions--' . esc_attr( $wpds_h_actions_slot ); ?>">
	<?php if ( $wpds_h_show_search && ! empty( $wpds_h_settings['search_enabled'] ) ) : ?>
		<div class="wpds-header-search wpds-header-search--<?php echo esc_attr( $wpds_h_settings['search_style'] ); ?>">
			<?php if ( 'inline' === $wpds_h_settings['search_style'] ) : ?>
				<?php include __DIR__ . '/_search-form.php'; ?>
			<?php else : ?>
				<button type="button" class="wpds-header-icon-btn" data-wpds-h-search-toggle aria-label="<?php esc_attr_e( 'Tìm kiếm', 'html-deploy-studio' ); ?>" aria-expanded="false">
					<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
				</button>
				<div class="wpds-header-search-panel" data-wpds-h-search-panel hidden>
					<?php include __DIR__ . '/_search-form.php'; ?>
				</div>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php if ( $wpds_h_show_rest && ! empty( $wpds_h_settings['wishlist_enabled'] ) ) : ?>
		<a href="#" class="wpds-header-icon-btn wpds-header-wishlist" aria-label="<?php esc_attr_e( 'Yêu thích', 'html-deploy-studio' ); ?>">
			<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.6l-1-1a5.5 5.5 0 0 0-7.8 7.8l1 1L12 21l7.8-7.6 1-1a5.5 5.5 0 0 0 0-7.8z"/></svg>
			<span class="wpds-header-wishlist-count" data-wpds-h-wishlist-count>0</span>
		</a>
	<?php endif; ?>

	<?php if ( $wpds_h_show_rest && ! empty( $wpds_h_settings['account_enabled'] ) ) :
		// Khong con "Link đăng nhập tuỳ chỉnh" (bo theo yeu cau truc tiep) — LUON tu dong: trang "Tài
		// khoản của tôi" that cua WooCommerce neu co cai/kich hoat, khong thi roi ve trang dang nhap
		// WordPress (1 dich that, khong phai "#" gia).
		$wpds_h_account_url = ( function_exists( 'wc_get_page_id' ) && (int) wc_get_page_id( 'myaccount' ) > 0 )
			? get_permalink( wc_get_page_id( 'myaccount' ) )
			: wp_login_url();
		?>
		<a href="<?php echo esc_url( $wpds_h_account_url ); ?>" class="wpds-header-icon-btn wpds-header-account" aria-label="<?php echo esc_attr( $wpds_h_settings['account_text'] ); ?>">
			<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21a8 8 0 0 0-16 0"/><circle cx="12" cy="7" r="4"/></svg>
			<span class="wpds-header-account-text"><?php echo esc_html( $wpds_h_settings['account_text'] ); ?></span>
		</a>
	<?php endif; ?>

	<?php if ( $wpds_h_show_rest && ! empty( $wpds_h_settings['cart_enabled'] ) ) : ?>
		<?php if ( ! $wpds_h_wc_active ) : ?>
			<?php if ( current_user_can( 'manage_options' ) ) : ?>
				<span class="wpds-wc-missing"><?php esc_html_e( 'Giỏ hàng: cần cài đặt và kích hoạt WooCommerce.', 'html-deploy-studio' ); ?></span>
			<?php endif; ?>
		<?php else :
			$wpds_h_cart_count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
			$wpds_h_cart_total = WC()->cart ? WC()->cart->get_cart_total() : '';
			?>
			<a href="<?php echo esc_url( wc_get_cart_url() ); ?>" class="wpds-header-cart">
				<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/></svg>
				<?php if ( ! empty( $wpds_h_settings['cart_show_count'] ) ) : ?>
					<span class="wpds-header-cart-count"><?php echo (int) $wpds_h_cart_count; ?></span>
				<?php endif; ?>
				<span class="wpds-header-cart-text"><?php echo esc_html( $wpds_h_settings['cart_text'] ); ?></span>
				<?php if ( ! empty( $wpds_h_settings['cart_show_total'] ) && $wpds_h_cart_total !== '' ) : ?>
					<span class="wpds-header-cart-total"><?php echo wp_kses_post( $wpds_h_cart_total ); ?></span>
				<?php endif; ?>
			</a>
		<?php endif; ?>
	<?php endif; ?>
</div>
