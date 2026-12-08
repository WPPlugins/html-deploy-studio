<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * File TINH do plugin viet san. Duoc Front_Renderer tra ve qua filter template_include cho DUNG cac
 * trang co _wpds_managed = '1', bat ke theme nao dang active — tu ve toan bo document HTML (own
 * <head>, own asset qua Front_Renderer::enqueue_page_assets(), khong qua header.php/page.php/
 * footer.php cua theme). Than trang do Page_Renderer in ra tu recipe JSON cua phien ban dang hien
 * thi (khong co file PHP nao duoc sinh tu noi dung tai len).
 *
 * Van goi wp_head()/wp_footer() binh thuong (KHONG bypass) de cac plugin khac (SEO, analytics,
 * cookie-consent...) hoat dong dung nhu tren moi trang khac cua site — chi CSS nen cua theme/WP
 * core bi loai bo co chon loc, xem Front_Renderer::dequeue_conflicting_styles().
 */
$wpds_post = get_queried_object();

// Trang WordPress dat "Password protected" (tinh nang co san cua MOI Page, khong lien quan gi
// toi plugin nay) van khop query binh thuong (khac han draft/private — WP KHONG loai no khoi
// main query), nen phai tu kiem tra o day va hien FORM NHAP MAT KHAU CHUAN cua WordPress thay vi
// include thang noi dung da bien dich — bo qua buoc nay se lam tinh nang "Password protected" cua
// WordPress hoan toan vo hieu tren MOI trang do plugin quan ly (bug that da gap va sua).
$wpds_needs_password = ( $wpds_post instanceof WP_Post ) && post_password_required( $wpds_post );
$wpds_can_render     = ( ! $wpds_needs_password && $wpds_post instanceof WP_Post ) && null !== \WPDS\Front_Renderer::resolve_render_file( $wpds_post->ID );
$wpds_title          = $wpds_post instanceof WP_Post ? get_the_title( $wpds_post ) : get_bloginfo( 'name' );
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo esc_html( $wpds_title ); ?></title>
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php
if ( $wpds_needs_password ) {
	echo wp_kses( get_the_password_form( $wpds_post ), \WPDS\Html_Allowlist::tags() );
} elseif ( $wpds_can_render && \WPDS\Page_Renderer::output( $wpds_post->ID ) ) {
	// Da in xong trong Page_Renderer::output().
} else {
	// Chi con xay ra o 1 khoang hep giua luc Front_Renderer::maybe_override_template() da xac
	// nhan file ton tai va luc include() thuc su chay o day (vd bi don dep dung luc do) — 404 that
	// da duoc xu ly tu truoc o maybe_override_template(), day chi la fallback phong ho cuoi cung.
	echo '<p>Nội dung trang tạm thời không khả dụng.</p>';
}
?>
<?php wp_footer(); ?>
</body>
</html>
