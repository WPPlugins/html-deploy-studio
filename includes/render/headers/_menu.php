<?php
/**
 * Menu chinh cua Header — 1 trong 4 partial dung CHUNG boi ca 3 bien the (xem docblock
 * Layouts_Options::header_settings()). Doc $wpds_h_settings['menu_id'] — CHON THANG 1 menu WordPress
 * THAT (tao/sua qua Giao diện → Menu, wp_get_nav_menu_items()) — theo yeu cau truc tiep "mục 2. Menu
 * thì cho chọn trong phần menu sétup của wordpress á", thay cho 1 trinh soan thao rieng trong man hinh
 * nay. Cung ky thuat doc voi Site_Menu_Builder::build_from_wp_nav_menu() (top-level item CHI, cap 8,
 * $menu_item->url da duoc WP tu giai quyet permalink that su cho MOI loai item: Trang/Bai viet/Danh
 * muc/Link tuy chinh) — KHAC Site_Menu_Builder o cho DUNG THANG 1 ID CHON SAN (header_menu_id), khong
 * phu thuoc vi tri "primary" co dinh.
 *
 * 2 trang thai rong, PHAN BIET ROO (xem Layouts_Options::sanitize_header_menu_id()): (1) menu_id === 0
 * → CHUA CHON menu nao — admin thay nhac "Chưa chọn menu..."; (2) menu_id > 0 nhung menu do khong co
 * muc nao (hoac da bi xoa) → admin thay nhac rieng, khong lam khach vang lai thay gi ca trong ca 2
 * truong hop (chi 1 <nav> rong, vo hai).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$wpds_h_menu_id = (int) $wpds_h_settings['menu_id'];
if ( $wpds_h_menu_id <= 0 ) {
	if ( current_user_can( 'manage_options' ) ) {
		echo '<p class="wpds-header-menu-empty">' . esc_html__( 'Chưa chọn menu. Vào "Cài đặt chung" → Menu để chọn 1 menu WordPress.', 'html-deploy-studio' ) . '</p>';
	}
	return;
}
$wpds_h_nav_items = wp_get_nav_menu_items( $wpds_h_menu_id );
if ( empty( $wpds_h_nav_items ) ) {
	if ( current_user_can( 'manage_options' ) ) {
		echo '<p class="wpds-header-menu-empty">' . esc_html__( 'Menu đã chọn chưa có mục nào — thêm mục trong Giao diện → Menu.', 'html-deploy-studio' ) . '</p>';
	}
	return;
}
// wp_unslash() + esc_url_raw() (KHONG dung sanitize_text_field(): no xoa cac octet %XX nen duong dan
// slug tieng Viet da percent-encode se khong con khop voi URL muc menu). Chi dung de so sanh path
// highlight muc menu, khong xuat ra HTML.
$wpds_h_request_uri  = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
$wpds_h_current_path = untrailingslashit( (string) wp_parse_url( $wpds_h_request_uri !== '' ? $wpds_h_request_uri : '/', PHP_URL_PATH ) );
$wpds_h_menu_items   = array();
foreach ( $wpds_h_nav_items as $wpds_h_nav_item ) {
	if ( (int) $wpds_h_nav_item->menu_item_parent !== 0 ) {
		continue; // Chi lay item CAP 1 — cac file bien the render 1 vong foreach PHANG, khong co Walker/de quy cho submenu (cung quy uoc voi Site_Menu_Builder).
	}
	$wpds_h_menu_items[] = array(
		'label' => $wpds_h_nav_item->title,
		'url'   => $wpds_h_nav_item->url,
	);
	if ( count( $wpds_h_menu_items ) >= 8 ) {
		break;
	}
}
?>
<nav class="wpds-header-menu" aria-label="Menu chính">
	<ul>
		<?php foreach ( $wpds_h_menu_items as $wpds_h_mi ) :
			$wpds_h_mi_path      = untrailingslashit( (string) wp_parse_url( $wpds_h_mi['url'], PHP_URL_PATH ) );
			$wpds_h_mi_is_current = $wpds_h_mi_path !== '' && $wpds_h_mi_path === $wpds_h_current_path;
			?>
			<li class="wpds-header-menu-item">
				<a class="wpds-header-menu-link<?php echo $wpds_h_mi_is_current ? ' is-current' : ''; ?>" href="<?php echo esc_url( $wpds_h_mi['url'] ); ?>"<?php echo $wpds_h_mi_is_current ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $wpds_h_mi['label'] ); ?></a>
			</li>
		<?php endforeach; ?>
	</ul>
</nav>
