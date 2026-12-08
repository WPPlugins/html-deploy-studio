<?php
/**
 * Form tim kiem dung CHUNG cho 2 kieu hien thi trong _actions.php ("Luôn hiện ô tìm kiếm" va panel
 * bung ra tu icon kinh lup) — TU VIET (khong con dung get_search_form() cua WP core) vi template
 * mac dinh cua WP in san 1 <span class="screen-reader-text">Tìm kiếm cho:</span> + 1 nut submit
 * "Tìm kiếm" ma CHI vo hinh khi theme dang active co dinh nghia san class ".screen-reader-text" (WP
 * core KHONG tu dinh nghia rule do, chi quy uoc ten class) — theme dang dung o day KHONG co rule nay
 * nen nhan "Tìm kiếm cho:" hien ra THAT (bug nguoi dung bao qua screenshot). Fix theo yeu cau truc
 * tiep: bo nhan + bo nut submit, CHI con o input — Enter trong input da TU DONG submit form (hanh vi
 * chuan HTML form co 1 input duy nhat, khong can JS). Giu dung class "search-form"/"search-field"
 * (ten class cua get_search_form() mac dinh) de KHONG phai doi CSS o shortcodes.css (.wpds-header-
 * search--inline .search-field, .wpds-header-search-panel .search-field, v.v. van ap dung nguyen).
 * Tu dinh nghia lai .screen-reader-text CHUAN cua WordPress, scope trong .wpds-header-search (xem
 * shortcodes.css) — de ten "Tìm kiếm cho:" van co that trong DOM cho trinh doc man hinh, chi khong
 * hien thi, khong phu thuoc theme co dinh nghia class nay hay khong (dung ky thuat da lam cho
 * .wpds-sc-wc .screen-reader-text — xem ghi chu o do).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="wpds-header-search-label">
		<span class="screen-reader-text"><?php esc_html_e( 'Tìm kiếm cho:', 'html-deploy-studio' ); ?></span>
		<input type="search" class="search-field" name="s"
			placeholder="<?php echo esc_attr( $wpds_h_settings['search_placeholder'] ); ?>"
			value="<?php echo esc_attr( get_search_query() ); ?>" />
	</label>
</form>
