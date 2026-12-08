<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gia tri mac dinh + bo loc lam sach cho cau hinh dung chung cua plugin (option 'wpds_layouts'):
 * mac dinh cua 2 shortcode [wpds_blog]/[wpds_woocommerce] va noi dung Header/Footer cua cac
 * "Bien the" (includes/render/headers|footers/variant-N.php). Khac Deploy_Options — cai do la lua
 * chon THEO TUNG LAN DEPLOY (luu trong deploy_options_json cua 1 dong wp_wpds_deploys).
 */
class Layouts_Options {

	/**
	 * Header: CHI 3 "Bien the" co dinh (header_variant). Noi dung Header (logo/menu/mau/hanh vi...)
	 * la 1 nguon DUY NHAT dung chung ca 3 bien the (key header_* phang, doc qua header_settings()).
	 * sanitize() la chokepoint cho toan bo option: key nao khong duoc copy vao $out se bi bo.
	 */
	const DEFAULTS = array(
		'header_variant'            => 1,
		// Logo — luu attachment ID (khong phai URL truc tiep, giong quy uoc chuan WP) — resolve qua
		// wp_get_attachment_image_url() luc render/hien admin, 0 = chua co logo (xem includes/render/
		// headers/_logo.php cho trang thai rong "Chưa có logo"). CHI 1 logo DUY NHAT ap dung cho MOI
		// ngu canh (desktop/mobile/khi cuon) — theo yeu cau truc tiep "chỉ hiển thị 1 logo thôi... thêm
		// site logo là được áp dụng chứ không phân biệt Logo chính/Logo mobile/Dùng logo riêng khi cuộn
		// (sticky)". Truoc do (08-2026) co 3 key rieng (header_logo_mobile_id/header_sticky_logo_enabled/
		// header_sticky_logo_id) cho phep logo khac nhau theo ngu canh — BO HAN theo yeu cau, don gian
		// hoa: 1 anh, dung moi noi.
		'header_logo_id'              => 0,
		// Menu — CHON 1 menu WordPress THAT (term_id cua taxonomy 'nav_menu', tao/sua qua man hinh goc
		// Giao diện → Menu) thay vi tu xay 1 trinh soan thao rieng trong man hinh nay — theo yeu cau
		// truc tiep "mục 2. Menu thì cho chọn trong phần menu sétup của wordpress á". KHAC voi
		// Site_Menu_Builder (Footer dung — doc theo VI TRI 'primary' co dinh, khong cho chon truc tiep
		// menu nao): Header cho chon THANG 1 trong CAC menu da co bang <select>, KHONG rang buoc vao 1
		// vi tri co dinh nao — 0 = chua chon.
		'header_menu_id' => 0,
		'header_search_enabled'     => true,
		'header_search_placeholder' => 'Tìm kiếm sản phẩm...',
		'header_search_style'       => 'icon', // icon | inline
		'header_cart_enabled'      => true,
		'header_cart_show_count'   => true,
		'header_cart_show_total'   => false,
		'header_cart_text'         => 'Giỏ hàng',
		'header_wishlist_enabled'  => false,
		'header_account_enabled'    => true,
		'header_account_text'       => 'Tài khoản',
		// He thong mau dung chung (spec "template chi duoc phep thay doi bo tri, khong tao bang mau
		// rieng") — ca 3 bien the CHI doc 8 mau nay, khong bien the nao tu dinh nghia mau rieng.
		'header_color_primary'    => '#4f46e5',
		'header_color_secondary'  => '#10b981',
		'header_color_text'       => '#111827',
		'header_color_muted'      => '#6b7280',
		'header_color_background' => '#ffffff',
		'header_color_border'     => '#e5e7eb',
		'header_color_hover'      => '#4338ca',
		'header_color_active'     => '#4f46e5',
		'header_style'         => 'normal',  // normal | sticky
		'header_scroll_effect' => 'none',    // none | shrink | shrink_recolor
		'header_shadow'        => 'light',   // none | light | medium | strong
		/**
		 * Footer: 3 "Bien the" co dinh (footer_variant); noi dung la 1 nguon DUY NHAT dung chung ca 3
		 * bien the (key footer_* phang, doc qua footer_settings()). Menu Footer la nhom lien ket tu
		 * khai bao (footer_link_groups), khong phai menu WordPress.
		 */
		'footer_variant'          => 1,
		'footer_logo_id'          => 0,
		'footer_logo_mobile_id'   => 0,
		'footer_brand_name'       => '',
		'footer_brand_description' => '',
		// Link theo nhom (Card "Liên kết Footer") — mang {id,title,items:[{id,label,url,enabled}]}. Seed
		// 3 nhom vi du dung theo dung yeu cau truc tiep, admin tu doi/xoa qua "Cài đặt chung".
		'footer_link_groups' => array(
			array(
				'id'    => 'g1',
				'title' => 'Hỗ trợ khách hàng',
				'items' => array(
					array( 'id' => 'g1i1', 'label' => 'Trang chủ', 'url' => '/', 'enabled' => true ),
					array( 'id' => 'g1i2', 'label' => 'Liên hệ', 'url' => '/lien-he', 'enabled' => true ),
					array( 'id' => 'g1i3', 'label' => 'FAQ', 'url' => '/faq', 'enabled' => true ),
					array( 'id' => 'g1i4', 'label' => 'Hướng dẫn', 'url' => '/huong-dan', 'enabled' => true ),
				),
			),
			array(
				'id'    => 'g2',
				'title' => 'Về chúng tôi',
				'items' => array(
					array( 'id' => 'g2i1', 'label' => 'Giới thiệu', 'url' => '/gioi-thieu', 'enabled' => true ),
					array( 'id' => 'g2i2', 'label' => 'Tin tức', 'url' => '/tin-tuc', 'enabled' => true ),
					array( 'id' => 'g2i3', 'label' => 'Tuyển dụng', 'url' => '/tuyen-dung', 'enabled' => true ),
				),
			),
			array(
				'id'    => 'g3',
				'title' => 'Chính sách',
				'items' => array(
					array( 'id' => 'g3i1', 'label' => 'Chính sách bảo mật', 'url' => '/chinh-sach-bao-mat', 'enabled' => true ),
					array( 'id' => 'g3i2', 'label' => 'Điều khoản sử dụng', 'url' => '/dieu-khoan-su-dung', 'enabled' => true ),
					array( 'id' => 'g3i3', 'label' => 'Chính sách vận chuyển', 'url' => '/chinh-sach-van-chuyen', 'enabled' => true ),
					array( 'id' => 'g3i4', 'label' => 'Chính sách đổi trả', 'url' => '/chinh-sach-doi-tra', 'enabled' => true ),
				),
			),
		),
		// Mang xa hoi — mang {id,platform,label,url,enabled}. "platform" quyet dinh icon dung (xem
		// includes/render/footers/_social.php) — 1 danh sach co dinh cac icon co san (facebook/instagram/
		// youtube/tiktok/zalo/linkedin/twitter), "label" tu nhap (cho phep nhieu tai khoan cung 1
		// platform, vd 2 fanpage khac nhau) — mac dinh = ten platform.
		'footer_social_links' => array(
			array( 'id' => 's1', 'platform' => 'facebook', 'label' => 'Facebook', 'url' => '', 'enabled' => true ),
			array( 'id' => 's2', 'platform' => 'instagram', 'label' => 'Instagram', 'url' => '', 'enabled' => true ),
			array( 'id' => 's3', 'platform' => 'youtube', 'label' => 'YouTube', 'url' => '', 'enabled' => true ),
			array( 'id' => 's4', 'platform' => 'tiktok', 'label' => 'TikTok', 'url' => '', 'enabled' => true ),
		),
		// Kich thuoc icon mang xa hoi (px, ap dung ca chieu rong/cao <svg> — xem includes/render/footers/
		// _social.php) — theo yeu cau truc tiep "muốn có nút chỉnh size icon to nhỏ" sau khi da doi icon
		// chu/viet tat sang logo thuong hieu that (08-2026). 18 = gia tri dang dung truoc khi co nut chinh
		// nay, giu nguyen lam mac dinh de khong doi giao dien site nao dang chay ma khong bam gi ca.
		'footer_social_icon_size' => 18,
		'footer_contact_address_enabled' => false,
		'footer_contact_address'         => '',
		'footer_contact_phone_enabled'   => false,
		'footer_contact_phone'           => '',
		'footer_contact_email_enabled'   => false,
		'footer_contact_email'           => '',
		'footer_contact_hours_enabled'   => false,
		'footer_contact_hours'           => '',
		// Bản đồ (08-2026, theo yêu cầu trực tiếp "Footer 2 — Footer Modern muốn chèn bản đồ") — CÙNG
		// kỹ thuật nhúng với shortcode [wpds_map] có sẵn (Shortcode_Engine::render_map(): iframe
		// "google.com/maps?q={địa chỉ}&output=embed", KHÔNG cần API key). Thuộc bộ nội dung Footer
		// DÙNG CHUNG (footer_settings(), như contact/newsletter ở trên) nhưng HIỆN CHỈ variant-2.php
		// (Footer 2 — Footer Modern) include _map.php — đúng phạm vi yêu cầu, 2 biến thể còn lại
		// không đổi.
		'footer_map_enabled'             => false,
		'footer_map_address'             => '',
		'footer_newsletter_enabled'     => false,
		'footer_newsletter_title'       => 'Đăng ký nhận tin',
		'footer_newsletter_description' => 'Nhận thông tin khuyến mãi và sản phẩm mới nhất từ chúng tôi.',
		'footer_newsletter_placeholder' => 'Nhập email của bạn...',
		'footer_newsletter_button_text' => 'Đăng ký',
		'footer_copyright_enabled' => true,
		'footer_copyright_text'    => '', // '' = tu dong "© {nam hien tai} {ten site}. All rights reserved."
		'footer_copyright_position' => 'left', // left | center | right
		'footer_payment_enabled'         => false,
		'footer_payment_visa_enabled'       => true,
		'footer_payment_mastercard_enabled' => true,
		'footer_payment_momo_enabled'       => true,
		'footer_payment_zalopay_enabled'    => true,
		'footer_payment_vnpay_enabled'      => false,
		'footer_payment_cod_enabled'        => false,
		'footer_color_background' => '#0f172a',
		'footer_color_text'       => '#ffffff',
		'footer_color_muted'      => '#94a3b8',
		'footer_color_link'       => '#4f46e5',
		'footer_color_hover'      => '#818cf8',
		// Hex THUAN (khong phai rgba) — <input type="color"> native CHI nhan dang #rrggbb, dung 1 mau
		// dam gan voi nen toi #0f172a (khong dung rgba/alpha nhu 1 border tinh te tren site that co the
		// muon, vi khong the bieu dien qua color-picker chuan — don gian hoa xuong 1 mau dac).
		'footer_color_border'     => '#1e293b',
		'blog_listing_layout'       => 'grid',
		'blog_listing_count'        => 6,
		'blog_listing_columns'        => 4,
		'blog_listing_columns_tablet' => 2,
		'blog_listing_columns_mobile' => 1,
		'blog_listing_category'     => '',
		'blog_listing_orderby'      => 'date',
		'blog_listing_order'        => 'DESC',
		'blog_listing_show_image'   => true,
		'blog_listing_show_date'    => true,
		'blog_listing_show_author'  => true,
		'blog_listing_show_excerpt' => true,
		'blog_listing_show_readmore' => true,
		'blog_listing_show_category' => true,
		'blog_listing_show_read_time' => false,
		// "Click-to-edit" mau chu tieu de tren preview (giong STYLE_TARGETS cua San pham nhung THU GON
		// chi 1 muc tieu x 1 thuoc tinh, theo dung pham vi yeu cau truc tiep "thay đổi màu chữ tiêu đề
		// ... giống như bên sản phẩm" — khong yeu cau ca size/weight/nhieu muc tieu). Rong = khong ghi
		// de, giu mau CSS mac dinh.
		'blog_listing_style_title_color' => '',
		'product_listing_layout'    => 'grid',
		'product_listing_filter'    => 'latest',
		'product_listing_category'  => '',
		'product_listing_count'     => 8,
		'product_listing_columns'   => 4,
		'product_listing_columns_tablet' => 2,
		'product_listing_columns_mobile' => 1,
		'product_listing_orderby'   => 'date',
		'product_listing_order'     => 'DESC',
		'product_listing_show_rating'  => true,
		'product_listing_show_price'   => true,
		'product_listing_show_addcart' => true,
		'product_listing_show_badge'   => true,
		'product_listing_show_stock'   => false,
		'product_listing_show_featured' => true,
		'product_listing_slider_visible' => 4,
		'product_listing_slider_visible_tablet' => 2,
		'product_listing_slider_visible_mobile' => 1,
		'product_listing_slider_gap'     => 20,
		'product_listing_slider_autoplay' => false,
		'product_listing_slider_speed'    => 4000,
		'product_listing_slider_arrows'   => true,
		'product_listing_slider_dots'     => true,
		'product_listing_slider_loop'     => true,
		'product_listing_carousel_columns_desktop' => 4,
		'product_listing_carousel_columns_tablet'  => 2,
		'product_listing_carousel_columns_mobile'  => 1,
		'product_listing_carousel_gap'      => 16,
		'product_listing_carousel_loop'     => true,
		'product_listing_carousel_autoplay' => false,
		'product_listing_carousel_nav'      => true,
		'product_listing_carousel_dots'     => true,
		// Style override "click-to-edit" tren preview (xem STYLE_TARGETS) — moi gia tri rong '' nghia
		// la "khong ghi de, dung CSS mac dinh cua wpds-wc-*" (xem Shortcode_Engine::style_override_css()).
		'product_listing_style_name_font_size'    => '',
		'product_listing_style_name_color'        => '',
		'product_listing_style_name_font_weight'  => '',
		'product_listing_style_price_font_size'   => '',
		'product_listing_style_price_color'       => '',
		'product_listing_style_price_font_weight' => '',
		'product_listing_style_rating_font_size'    => '',
		'product_listing_style_rating_color'        => '',
		'product_listing_style_rating_font_weight'  => '',
		'product_listing_style_badge_font_size'    => '',
		'product_listing_style_badge_color'        => '',
		'product_listing_style_badge_font_weight'  => '',
		'product_listing_style_addcart_font_size'    => '',
		'product_listing_style_addcart_color'        => '',
		'product_listing_style_addcart_font_weight'  => '',
		// Mau nut "Thêm vào giỏ hàng" — KHAC voi "product_listing_style_addcart_color" o tren (cai do
		// la ghi de RIENG cho 1 lan chen shortcode cu the, qua "click-to-edit" tren preview Danh sách,
		// mac dinh RONG = "khong ghi de"). 2 key nay la MAU MAC DINH CHUNG cho toan site — CHI mau NEN
		// + mau CHU, ap dung cho CA 3 noi dang dung mau tim #4f46e5 hardcode rieng le truoc gio: the
		// san pham tab Danh sách, nut "Thêm vào giỏ hàng" chinh tren Trang chi tiết, VA nut trong
		// "Sản phẩm tương tự" — 1 nguon DUY NHAT (xem Layouts_Options::addcart_color_vars_css()) thay
		// vi 3 noi hardcode doc lap. Luon la 1 mau THAT (KHONG rong nhu cac key style_* o tren — day
		// LA mac dinh hien thi, khong phai "tuy chon ghi de", nen dung thang gia tri hex hien tai lam
		// DEFAULT o day).
		'product_listing_addcart_bg_color'   => '#4f46e5',
		'product_listing_addcart_text_color' => '#ffffff',
	);

	/** 6 muc tieu chinh sua duoc qua "click-to-edit" tren preview — dung chung boi sanitize()/Admin_Pages/wpds-product-builder.js (giu 1 danh sach DUY NHAT, khong liet ke rieng o tung noi). */
	const STYLE_TARGETS = array( 'name', 'price', 'rating', 'badge', 'addcart' );

	public static function get() {
		$saved = get_option( 'wpds_layouts' );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::DEFAULTS );
	}

	/**
	 * Ghi 1 phan $raw (vd tu REST body, chi vai key doi) DE LEN gia tri DANG LUU — KHONG BAO GIO
	 * ghi de nguyen option bang $raw tran, vi $raw thuong chi chua 1 nhom nho key (vd form "Sản
	 * phẩm — Danh sách" khong gui kem header_variant/blog_listing_layout...). Dung chung boi ca
	 * Plugin::handle_save_layouts_submit() (POST form cu, khong doi hanh vi) LAN
	 * Layouts_REST_Controller (Luu & ap dung AJAX moi) — 1 duong ghi DUY NHAT, tranh 2 noi tu merge
	 * khac nhau roi lech nhau dan.
	 */
	public static function save( array $raw ) {
		$merged = self::sanitize( array_merge( self::get(), $raw ) );
		update_option( 'wpds_layouts', $merged, false );
		return $merged;
	}

	/** Loc + lam sach $_POST['wpds_layouts'] — tai su dung DUNG cac ham lam sach Deploy_Options da co (khong viet lai logic sanitize khac di). */
	public static function sanitize( array $raw ) {
		$get = function ( $key, $default = '' ) use ( $raw ) {
			return isset( $raw[ $key ] ) ? $raw[ $key ] : $default;
		};
		// Mau (hex) header — luon fallback ve DUNG gia tri DEFAULT hien tai khi nguoi dung nhap sai dang
		// (cung ly do/pattern voi product_listing_addcart_bg_color o duoi: day LA mau hien thi that,
		// khong phai "tuy chon ghi de" rong nhu style_*_color cua San pham).
		$hex = function ( $key ) use ( $get ) {
			return (string) ( sanitize_hex_color( $get( $key, self::DEFAULTS[ $key ] ) ) ?: self::DEFAULTS[ $key ] );
		};
		$out = array(
			'header_variant'           => Deploy_Options::sanitize_variant( $get( 'header_variant', 1 ) ),
			'header_logo_id'             => max( 0, (int) $get( 'header_logo_id', 0 ) ),
			'header_menu_id'             => self::sanitize_header_menu_id( $get( 'header_menu_id', 0 ) ),
			'header_search_enabled'      => ! empty( $raw['header_search_enabled'] ),
			'header_search_placeholder'  => sanitize_text_field( $get( 'header_search_placeholder', self::DEFAULTS['header_search_placeholder'] ) ),
			'header_search_style'        => in_array( $get( 'header_search_style', 'icon' ), array( 'icon', 'inline' ), true ) ? $get( 'header_search_style', 'icon' ) : 'icon',
			'header_cart_enabled'        => ! empty( $raw['header_cart_enabled'] ),
			'header_cart_show_count'     => ! empty( $raw['header_cart_show_count'] ),
			'header_cart_show_total'     => ! empty( $raw['header_cart_show_total'] ),
			'header_cart_text'           => sanitize_text_field( $get( 'header_cart_text', self::DEFAULTS['header_cart_text'] ) ),
			'header_wishlist_enabled'    => ! empty( $raw['header_wishlist_enabled'] ),
			'header_account_enabled'     => ! empty( $raw['header_account_enabled'] ),
			'header_account_text'        => sanitize_text_field( $get( 'header_account_text', self::DEFAULTS['header_account_text'] ) ),
			'header_color_primary'    => $hex( 'header_color_primary' ),
			'header_color_secondary'  => $hex( 'header_color_secondary' ),
			'header_color_text'       => $hex( 'header_color_text' ),
			'header_color_muted'      => $hex( 'header_color_muted' ),
			'header_color_background' => $hex( 'header_color_background' ),
			'header_color_border'     => $hex( 'header_color_border' ),
			'header_color_hover'      => $hex( 'header_color_hover' ),
			'header_color_active'     => $hex( 'header_color_active' ),
			'header_style'         => in_array( $get( 'header_style', 'normal' ), array( 'normal', 'sticky' ), true ) ? $get( 'header_style', 'normal' ) : 'normal',
			'header_scroll_effect' => in_array( $get( 'header_scroll_effect', 'none' ), array( 'none', 'shrink', 'shrink_recolor' ), true ) ? $get( 'header_scroll_effect', 'none' ) : 'none',
			'header_shadow'        => in_array( $get( 'header_shadow', 'light' ), array( 'none', 'light', 'medium', 'strong' ), true ) ? $get( 'header_shadow', 'light' ) : 'light',
			'footer_variant'          => Deploy_Options::sanitize_variant( $get( 'footer_variant', 1 ) ),
			'footer_logo_id'          => max( 0, (int) $get( 'footer_logo_id', 0 ) ),
			'footer_logo_mobile_id'   => max( 0, (int) $get( 'footer_logo_mobile_id', 0 ) ),
			'footer_brand_name'       => sanitize_text_field( $get( 'footer_brand_name', '' ) ),
			'footer_brand_description' => sanitize_textarea_field( $get( 'footer_brand_description', '' ) ),
			'footer_link_groups'      => self::sanitize_footer_link_groups( $get( 'footer_link_groups', self::DEFAULTS['footer_link_groups'] ) ),
			'footer_social_links'     => self::sanitize_footer_social_links( $get( 'footer_social_links', self::DEFAULTS['footer_social_links'] ) ),
			'footer_social_icon_size' => self::clamp_int( $get( 'footer_social_icon_size', self::DEFAULTS['footer_social_icon_size'] ), 14, 40, self::DEFAULTS['footer_social_icon_size'] ),
			'footer_contact_address_enabled' => ! empty( $raw['footer_contact_address_enabled'] ),
			'footer_contact_address'         => sanitize_text_field( $get( 'footer_contact_address', '' ) ),
			'footer_contact_phone_enabled'   => ! empty( $raw['footer_contact_phone_enabled'] ),
			'footer_contact_phone'           => sanitize_text_field( $get( 'footer_contact_phone', '' ) ),
			'footer_contact_email_enabled'   => ! empty( $raw['footer_contact_email_enabled'] ),
			'footer_contact_email'           => sanitize_email( $get( 'footer_contact_email', '' ) ),
			'footer_contact_hours_enabled'   => ! empty( $raw['footer_contact_hours_enabled'] ),
			'footer_contact_hours'           => sanitize_text_field( $get( 'footer_contact_hours', '' ) ),
			'footer_map_enabled'             => ! empty( $raw['footer_map_enabled'] ),
			'footer_map_address'             => sanitize_text_field( $get( 'footer_map_address', '' ) ),
			'footer_newsletter_enabled'     => ! empty( $raw['footer_newsletter_enabled'] ),
			'footer_newsletter_title'       => sanitize_text_field( $get( 'footer_newsletter_title', self::DEFAULTS['footer_newsletter_title'] ) ),
			'footer_newsletter_description' => sanitize_text_field( $get( 'footer_newsletter_description', self::DEFAULTS['footer_newsletter_description'] ) ),
			'footer_newsletter_placeholder' => sanitize_text_field( $get( 'footer_newsletter_placeholder', self::DEFAULTS['footer_newsletter_placeholder'] ) ),
			'footer_newsletter_button_text' => sanitize_text_field( $get( 'footer_newsletter_button_text', self::DEFAULTS['footer_newsletter_button_text'] ) ),
			'footer_copyright_enabled'  => ! empty( $raw['footer_copyright_enabled'] ),
			'footer_copyright_text'     => sanitize_text_field( $get( 'footer_copyright_text', '' ) ),
			'footer_copyright_position' => in_array( $get( 'footer_copyright_position', 'left' ), array( 'left', 'center', 'right' ), true ) ? $get( 'footer_copyright_position', 'left' ) : 'left',
			'footer_payment_enabled'            => ! empty( $raw['footer_payment_enabled'] ),
			'footer_payment_visa_enabled'       => ! empty( $raw['footer_payment_visa_enabled'] ),
			'footer_payment_mastercard_enabled' => ! empty( $raw['footer_payment_mastercard_enabled'] ),
			'footer_payment_momo_enabled'       => ! empty( $raw['footer_payment_momo_enabled'] ),
			'footer_payment_zalopay_enabled'    => ! empty( $raw['footer_payment_zalopay_enabled'] ),
			'footer_payment_vnpay_enabled'      => ! empty( $raw['footer_payment_vnpay_enabled'] ),
			'footer_payment_cod_enabled'        => ! empty( $raw['footer_payment_cod_enabled'] ),
			'footer_color_background' => $hex( 'footer_color_background' ),
			'footer_color_text'       => $hex( 'footer_color_text' ),
			'footer_color_muted'      => $hex( 'footer_color_muted' ),
			'footer_color_link'       => $hex( 'footer_color_link' ),
			'footer_color_hover'      => $hex( 'footer_color_hover' ),
			'footer_color_border'     => $hex( 'footer_color_border' ),
			// sanitize_enum_grid_list_slider_masonry() van chap nhan 'slider' (gia tri CU, truoc khi UI
			// bo Slider khoi Blog — Danh sach) de KHONG lam hong 1 gia tri da luu tu truoc; UI moi
			// (render_blog_listing_config_panel()) chi con hien 3 nut Grid/List/Masonry, tu quy 'slider'
			// ve 'grid' rieng o lop hien thi (xem ham do), KHONG doi o day.
			'blog_listing_layout'       => Deploy_Options::sanitize_enum_grid_list_slider_masonry( $get( 'blog_listing_layout', 'grid' ) ),
			'blog_listing_count'        => Deploy_Options::sanitize_count( $get( 'blog_listing_count', 6 ) ),
			'blog_listing_columns'        => self::clamp_columns( $get( 'blog_listing_columns', 4 ), 2, 6, 4 ),
			'blog_listing_columns_tablet' => self::clamp_columns( $get( 'blog_listing_columns_tablet', 2 ), 1, 4, 2 ),
			'blog_listing_columns_mobile' => self::clamp_columns( $get( 'blog_listing_columns_mobile', 1 ), 1, 2, 1 ),
			'blog_listing_category'     => sanitize_title( $get( 'blog_listing_category', '' ) ),
			'blog_listing_orderby'      => self::sanitize_enum_blog_orderby( $get( 'blog_listing_orderby', 'date' ) ),
			'blog_listing_order'        => self::sanitize_enum_asc_desc( $get( 'blog_listing_order', 'DESC' ) ),
			'blog_listing_show_image'   => ! empty( $raw['blog_listing_show_image'] ),
			'blog_listing_show_date'    => ! empty( $raw['blog_listing_show_date'] ),
			'blog_listing_show_author'  => ! empty( $raw['blog_listing_show_author'] ),
			'blog_listing_show_excerpt' => ! empty( $raw['blog_listing_show_excerpt'] ),
			'blog_listing_show_readmore' => ! empty( $raw['blog_listing_show_readmore'] ),
			'blog_listing_show_category' => ! empty( $raw['blog_listing_show_category'] ),
			'blog_listing_show_read_time' => ! empty( $raw['blog_listing_show_read_time'] ),
			// sanitize_hex_color('') tra ve '' (khong phai null) nen ?: '' xu ly DUNG ca 3 truong hop:
			// rong (giu rong)/hex hop le (giu nguyen)/hex SAI dang (null -> ve rong, khong loi). Chi 1
			// key rieng le (khong dung vong lap STYLE_TARGETS cua San pham — Blog CHI co 1 muc tieu).
			'blog_listing_style_title_color' => (string) ( sanitize_hex_color( $get( 'blog_listing_style_title_color', '' ) ) ?: '' ),
			'product_listing_layout'    => Deploy_Options::sanitize_enum_grid_slider_carousel( $get( 'product_listing_layout', 'grid' ) ),
			'product_listing_filter'    => Deploy_Options::sanitize_enum_wc_filter( $get( 'product_listing_filter', 'latest' ) ),
			'product_listing_category'  => sanitize_title( $get( 'product_listing_category', '' ) ),
			'product_listing_count'     => Deploy_Options::sanitize_count( $get( 'product_listing_count', 8 ) ),
			'product_listing_columns'   => self::clamp_columns( $get( 'product_listing_columns', 4 ), 2, 6, 4 ),
			'product_listing_columns_tablet' => self::clamp_columns( $get( 'product_listing_columns_tablet', 2 ), 1, 4, 2 ),
			'product_listing_columns_mobile' => self::clamp_columns( $get( 'product_listing_columns_mobile', 1 ), 1, 2, 1 ),
			'product_listing_orderby'   => self::sanitize_enum_wc_orderby( $get( 'product_listing_orderby', 'date' ) ),
			'product_listing_order'     => self::sanitize_enum_asc_desc( $get( 'product_listing_order', 'DESC' ) ),
			'product_listing_show_rating'  => ! empty( $raw['product_listing_show_rating'] ),
			'product_listing_show_price'   => ! empty( $raw['product_listing_show_price'] ),
			'product_listing_show_addcart' => ! empty( $raw['product_listing_show_addcart'] ),
			'product_listing_show_badge'   => ! empty( $raw['product_listing_show_badge'] ),
			'product_listing_show_stock'   => ! empty( $raw['product_listing_show_stock'] ),
			'product_listing_show_featured' => ! empty( $raw['product_listing_show_featured'] ),
			'product_listing_slider_visible' => self::clamp_columns( $get( 'product_listing_slider_visible', 4 ), 1, 6, 4 ),
			'product_listing_slider_visible_tablet' => self::clamp_columns( $get( 'product_listing_slider_visible_tablet', 2 ), 1, 6, 2 ),
			'product_listing_slider_visible_mobile' => self::clamp_columns( $get( 'product_listing_slider_visible_mobile', 1 ), 1, 6, 1 ),
			'product_listing_slider_gap'     => self::clamp_int( $get( 'product_listing_slider_gap', 20 ), 0, 64, 20 ),
			'product_listing_slider_autoplay' => ! empty( $raw['product_listing_slider_autoplay'] ),
			'product_listing_slider_speed'    => self::clamp_int( $get( 'product_listing_slider_speed', 4000 ), 1000, 10000, 4000 ),
			'product_listing_slider_arrows'   => ! empty( $raw['product_listing_slider_arrows'] ),
			'product_listing_slider_dots'     => ! empty( $raw['product_listing_slider_dots'] ),
			'product_listing_slider_loop'     => ! empty( $raw['product_listing_slider_loop'] ),
			'product_listing_carousel_columns_desktop' => self::clamp_columns( $get( 'product_listing_carousel_columns_desktop', 4 ), 2, 6, 4 ),
			'product_listing_carousel_columns_tablet'  => self::clamp_columns( $get( 'product_listing_carousel_columns_tablet', 2 ), 1, 4, 2 ),
			'product_listing_carousel_columns_mobile'  => self::clamp_columns( $get( 'product_listing_carousel_columns_mobile', 1 ), 1, 2, 1 ),
			'product_listing_carousel_gap'      => self::clamp_int( $get( 'product_listing_carousel_gap', 16 ), 0, 64, 16 ),
			'product_listing_carousel_loop'     => ! empty( $raw['product_listing_carousel_loop'] ),
			'product_listing_carousel_autoplay' => ! empty( $raw['product_listing_carousel_autoplay'] ),
			'product_listing_carousel_nav'      => ! empty( $raw['product_listing_carousel_nav'] ),
			'product_listing_carousel_dots'     => ! empty( $raw['product_listing_carousel_dots'] ),
			// Mau nut "Thêm vào giỏ hàng" dung CHUNG (xem ghi chu tai DEFAULTS) — KHAC voi 2 key nay,
			// day LA mac dinh hien thi (khong phai "tuy chon ghi de" nhu style_addcart_color o duoi),
			// nen fallback ve DUNG gia tri DEFAULT hien tai (khong phai chuoi rong) khi nguoi dung nhap
			// sai dang hex — tranh 1 CSS var rong khong co fallback thu 2 o noi tieu thu.
			'product_listing_addcart_bg_color'   => (string) ( sanitize_hex_color( $get( 'product_listing_addcart_bg_color', self::DEFAULTS['product_listing_addcart_bg_color'] ) ) ?: self::DEFAULTS['product_listing_addcart_bg_color'] ),
			'product_listing_addcart_text_color' => (string) ( sanitize_hex_color( $get( 'product_listing_addcart_text_color', self::DEFAULTS['product_listing_addcart_text_color'] ) ) ?: self::DEFAULTS['product_listing_addcart_text_color'] ),
		);

		// Style override "click-to-edit" — 6 muc tieu (STYLE_TARGETS) x 3 thuoc tinh, tat ca deu la
		// "tuy chon" (rong = khong ghi de). font_size: so nguyen px 10-72 hoac rong. color: ma hex
		// #rrggbb hop le (sanitize_hex_color() cua WP, tra null neu sai dang — giu rong thay vi loi)
		// hoac rong. font_weight: 1 trong danh sach co dinh hoac rong.
		foreach ( self::STYLE_TARGETS as $target ) {
			$fs_key = 'product_listing_style_' . $target . '_font_size';
			$fs_val = $get( $fs_key, '' );
			$out[ $fs_key ] = ( $fs_val === '' || $fs_val === null ) ? '' : (string) max( 10, min( 72, (int) $fs_val ) );

			$color_key = 'product_listing_style_' . $target . '_color';
			$color_val = $get( $color_key, '' );
			$out[ $color_key ] = $color_val === '' ? '' : (string) ( sanitize_hex_color( $color_val ) ?: '' );

			$fw_key = 'product_listing_style_' . $target . '_font_weight';
			$fw_val = (string) $get( $fw_key, '' );
			$out[ $fw_key ] = in_array( $fw_val, array( 'normal', '600', '700', '800' ), true ) ? $fw_val : '';
		}

		return $out;
	}

	/**
	 * Xac nhan 1 term_id menu WordPress THAT su ton tai (taxonomy 'nav_menu') truoc khi luu — tranh
	 * luu 1 ID "mo coi" (menu da bi xoa ngoai luong qua Giao diện → Menu sau khi da chon o day) khien
	 * includes/render/headers/_menu.php goi wp_get_nav_menu_items() voi 1 ID khong con ton tai (ham do
	 * tra mang rong, khong loi — nhung roi ve 0 O DAY se cho _menu.php phan biet dung "chua chon" (0)
	 * voi "da chon nhung menu rong noi dung" (>0, 0 item), 2 trang thai rong khac y nghia). Public
	 * (khong private) vi Layouts_Preview::render_header() cung can goi lai DUNG ham nay cho gia tri tu
	 * querystring, tranh viet lai logic kiem tra o 2 noi.
	 */
	public static function sanitize_header_menu_id( $id ) {
		$id = max( 0, (int) $id );
		if ( $id > 0 && ! wp_get_nav_menu_object( $id ) ) {
			return 0;
		}
		return $id;
	}

	/**
	 * Toan bo NOI DUNG Header (khong bao gom header_variant — cai do la "active_template", tach rieng
	 * boi Template_Library/Layouts_Preview) — 1 mang PHANG, tien to "header_" da BO qua khi doc, dung
	 * lam $wpds_header_settings cho includes/render/headers/variant-{1,2,3}.php + 3 partial dung chung
	 * (_logo/_menu/_actions.php). Ca 3 bien the VA man preview realtime (Layouts_Preview::
	 * render_header()) deu doc CHINH 1 nguon nay — dung y kien truc "Global Settings = noi dung, Template
	 * = bo tri" (khong bien the nao tu luu ban sao logo/menu/mau rieng).
	 */
	public static function header_settings() {
		$l   = self::get();
		$out = array();
		foreach ( $l as $key => $value ) {
			if ( strpos( $key, 'header_' ) === 0 && 'header_variant' !== $key ) {
				$out[ substr( $key, strlen( 'header_' ) ) ] = $value;
			}
		}
		$out['menu_id'] = self::resolve_header_menu_id( $out['menu_id'] );
		return $out;
	}

	/**
	 * header_menu_id CHUA CHON tuong minh (0, mac dinh) → tu dong roi ve menu WordPress dang GAN o vi
	 * tri 'primary' (Site_Menu_Builder::LOCATION — CUNG vi tri Footer dung) — theo yeu cau truc tiep
	 * "mặc định tự chọn menu Primary nhé". CHI la 1 FALLBACK LUC DOC (khong ghi de gia tri dang luu
	 * trong DB): neu sau nay admin gan menu khac vao 'primary' qua Giao diện → Menu (hoac go han),
	 * Header tu dong theo dung thay doi do — khong bi "dong bang" vao 1 ID cu the tai thoi diem nay.
	 * Chon lai menu ro rang trong "Cài đặt chung" bat cu luc nao se GHI DE fallback nay (header_menu_id
	 * > 0 luon thang). Public vi ca Admin_Pages (hien dung menu dang ap dung trong dropdown, khong hien
	 * "— Chưa chọn —" gia khi thuc ra da co Primary tu dong ap dung) LAN Layouts_Preview deu can doc
	 * lai DUNG 1 fallback nay.
	 */
	public static function resolve_header_menu_id( $stored_id ) {
		$stored_id = (int) $stored_id;
		if ( $stored_id > 0 ) {
			return $stored_id;
		}
		$locations = get_nav_menu_locations();
		return ! empty( $locations[ Site_Menu_Builder::LOCATION ] ) ? (int) $locations[ Site_Menu_Builder::LOCATION ] : 0;
	}

	/**
	 * Loc mang "Liên kết Footer" theo NHOM (footer_link_groups) — moi nhom {id,title,items[]}, moi item
	 * trong đó {id,label,url,enabled}. Cap 10 nhom x 20 item/nhom (du cho 1 footer, tranh mang vo han tu
	 * request bat thuong). Bo qua nhom thieu title VA item thieu label (rong = khong dang ke). Public vi
	 * Layouts_Preview::render_footer() cung can goi lai DUNG ham nay cho gia tri JSON tu querystring.
	 */
	public static function sanitize_footer_link_groups( $groups ) {
		if ( ! is_array( $groups ) ) {
			return self::DEFAULTS['footer_link_groups'];
		}
		$out = array();
		foreach ( array_slice( $groups, 0, 10 ) as $group ) {
			if ( ! is_array( $group ) ) {
				continue;
			}
			$title = trim( sanitize_text_field( (string) ( $group['title'] ?? '' ) ) );
			if ( $title === '' ) {
				continue;
			}
			$items = array();
			foreach ( array_slice( is_array( $group['items'] ?? null ) ? $group['items'] : array(), 0, 20 ) as $item ) {
				if ( ! is_array( $item ) ) {
					continue;
				}
				$label = trim( sanitize_text_field( (string) ( $item['label'] ?? '' ) ) );
				if ( $label === '' ) {
					continue;
				}
				$item_id  = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) ( $item['id'] ?? '' ) );
				$items[] = array(
					'id'      => $item_id !== '' ? $item_id : uniqid( 'i', false ),
					'label'   => mb_substr( $label, 0, 40 ),
					'url'     => esc_url_raw( (string) ( $item['url'] ?? '' ) ),
					'enabled' => ! empty( $item['enabled'] ),
				);
			}
			$group_id = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) ( $group['id'] ?? '' ) );
			$out[] = array(
				'id'    => $group_id !== '' ? $group_id : uniqid( 'g', false ),
				'title' => mb_substr( $title, 0, 40 ),
				'items' => $items,
			);
		}
		return $out;
	}

	/**
	 * Loc mang "Mạng xã hội" (footer_social_links) — {id,platform,label,url,enabled}. "platform" gioi
	 * han trong 1 danh sach CO DINH (icon co san, xem includes/render/footers/_social.php) — gia tri la
	 * thanh 'facebook' (icon mac dinh) neu khong khop, KHONG bo qua ca dong (khac voi link groups —
	 * social CHI can 1 icon fallback hop ly, khong can loai bo hoan toan). Public cung ly do voi
	 * sanitize_footer_link_groups().
	 */
	public static function sanitize_footer_social_links( $items ) {
		if ( ! is_array( $items ) ) {
			return self::DEFAULTS['footer_social_links'];
		}
		$known = array( 'facebook', 'instagram', 'youtube', 'tiktok', 'zalo', 'linkedin', 'twitter', 'pinterest' );
		$out   = array();
		foreach ( array_slice( $items, 0, 12 ) as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$label = trim( sanitize_text_field( (string) ( $item['label'] ?? '' ) ) );
			if ( $label === '' ) {
				continue;
			}
			$platform = (string) ( $item['platform'] ?? '' );
			$item_id  = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) ( $item['id'] ?? '' ) );
			$out[] = array(
				'id'      => $item_id !== '' ? $item_id : uniqid( 's', false ),
				'platform' => in_array( $platform, $known, true ) ? $platform : 'facebook',
				'label'   => mb_substr( $label, 0, 40 ),
				'url'     => esc_url_raw( (string) ( $item['url'] ?? '' ) ),
				'enabled' => ! empty( $item['enabled'] ),
			);
		}
		return $out;
	}

	/**
	 * Toan bo NOI DUNG Footer (khong bao gom footer_variant — cai do la "active_template") — cung khuon
	 * VOI header_settings(): 1 mang PHANG, tien to "footer_" da BO qua khi doc, dung lam
	 * $wpds_footer_settings cho includes/render/footers/variant-{1,2,3}.php + cac partial dung chung.
	 */
	public static function footer_settings() {
		$l   = self::get();
		$out = array();
		foreach ( $l as $key => $value ) {
			if ( strpos( $key, 'footer_' ) === 0 && 'footer_variant' !== $key ) {
				$out[ substr( $key, strlen( 'footer_' ) ) ] = $value;
			}
		}
		return $out;
	}

	/**
	 * Dung boi Shortcode_Engine::render_blog() lam default cho shortcode_atts() — [wpds_blog] khong
	 * kem thuoc tinh nao se doc dung gia tri nay. Ten attribute o day la nguon DUY NHAT cho ca
	 * shortcode that LAN Layouts_Preview (preview realtime doc lai chinh cac key nay tu querystring)
	 * — doi ten o day thi phai doi dong bo ca 2 noi do (xem Shortcode_Engine::render_blog_from_atts()).
	 * GIU NGUYEN 2 ten attribute cu 'layout'/'count' (KHONG doi thanh 'type'/'per_page' nhu ban
	 * product_listing_defaults() — chua kiem chung duoc tren production la [wpds_blog] co dang dung
	 * layout=/count= o noi nao khong, an toan hon la CHI THEM attribute moi, khong doi ten cu).
	 */
	public static function blog_listing_defaults() {
		$l = self::get();
		// UI moi (Blog — Danh sách) chi con 3 lua chon Grid/List/Masonry — 1 gia tri 'slider' cu con
		// sot lai tu truoc (chua tung luu lai) tu quy ve 'grid' NGAY O DAY, KHONG doi gia tri dang luu
		// trong DB (chi doi luc doc ra de hien thi/render).
		$layout = $l['blog_listing_layout'] === 'slider' ? 'grid' : $l['blog_listing_layout'];
		return array(
			'layout'        => $layout,
			'count'         => (string) $l['blog_listing_count'],
			'columns'        => (string) $l['blog_listing_columns'],
			'columns_tablet' => (string) $l['blog_listing_columns_tablet'],
			'columns_mobile' => (string) $l['blog_listing_columns_mobile'],
			'category'      => $l['blog_listing_category'],
			'orderby'       => $l['blog_listing_orderby'],
			'order'         => $l['blog_listing_order'],
			'heading'       => '',
			'show_image'    => $l['blog_listing_show_image'],
			'show_date'     => $l['blog_listing_show_date'],
			'show_author'   => $l['blog_listing_show_author'],
			'show_excerpt'  => $l['blog_listing_show_excerpt'],
			'show_readmore' => $l['blog_listing_show_readmore'],
			'show_category' => $l['blog_listing_show_category'],
			'show_read_time' => $l['blog_listing_show_read_time'],
			'style_title_color' => $l['blog_listing_style_title_color'],
		);
	}

	/**
	 * Dung boi Shortcode_Engine::render_woocommerce() lam default cho shortcode_atts() — [wpds_woocommerce]
	 * khong kem thuoc tinh nao se doc dung gia tri nay. Ten attribute o day la nguon DUY NHAT cho ca
	 * shortcode that LAN Layouts_Preview (preview realtime doc lai chinh cac key nay tu querystring) —
	 * doi ten o day thi phai doi dong bo ca 2 noi do (xem Shortcode_Engine::render_woocommerce()).
	 */
	public static function product_listing_defaults() {
		$l = self::get();
		$out = array(
			'type'          => $l['product_listing_layout'],
			'columns'       => (string) $l['product_listing_columns'],
			'columns_tablet' => (string) $l['product_listing_columns_tablet'],
			'columns_mobile' => (string) $l['product_listing_columns_mobile'],
			'per_page'      => (string) $l['product_listing_count'],
			'filter'        => $l['product_listing_filter'],
			'orderby'       => $l['product_listing_orderby'],
			'order'         => $l['product_listing_order'],
			'category'      => $l['product_listing_category'],
			'heading'       => '',
			'show_rating'   => $l['product_listing_show_rating'],
			'show_price'    => $l['product_listing_show_price'],
			'show_addcart'  => $l['product_listing_show_addcart'],
			'show_badge'    => $l['product_listing_show_badge'],
			'show_stock'    => $l['product_listing_show_stock'],
			'show_featured' => $l['product_listing_show_featured'],
			'slider_visible'  => (string) $l['product_listing_slider_visible'],
			'slider_visible_tablet' => (string) $l['product_listing_slider_visible_tablet'],
			'slider_visible_mobile' => (string) $l['product_listing_slider_visible_mobile'],
			'slider_gap'      => (string) $l['product_listing_slider_gap'],
			'slider_autoplay' => $l['product_listing_slider_autoplay'],
			'slider_speed'    => (string) $l['product_listing_slider_speed'],
			'slider_arrows'   => $l['product_listing_slider_arrows'],
			'slider_dots'     => $l['product_listing_slider_dots'],
			'slider_loop'     => $l['product_listing_slider_loop'],
			'carousel_columns_desktop' => (string) $l['product_listing_carousel_columns_desktop'],
			'carousel_columns_tablet'  => (string) $l['product_listing_carousel_columns_tablet'],
			'carousel_columns_mobile'  => (string) $l['product_listing_carousel_columns_mobile'],
			'carousel_gap'      => (string) $l['product_listing_carousel_gap'],
			'carousel_loop'     => $l['product_listing_carousel_loop'],
			'carousel_autoplay' => $l['product_listing_carousel_autoplay'],
			'carousel_nav'      => $l['product_listing_carousel_nav'],
			'carousel_dots'     => $l['product_listing_carousel_dots'],
		);
		// style_{target}_size/color/weight — ten attr NGAN hon ten key option (font_size->size,
		// font_weight->weight) de shortcode go tay khong qua dai; xem Shortcode_Engine::style_override_css().
		foreach ( self::STYLE_TARGETS as $target ) {
			$out[ 'style_' . $target . '_size' ]   = (string) $l[ 'product_listing_style_' . $target . '_font_size' ];
			$out[ 'style_' . $target . '_color' ]  = (string) $l[ 'product_listing_style_' . $target . '_color' ];
			$out[ 'style_' . $target . '_weight' ] = (string) $l[ 'product_listing_style_' . $target . '_font_weight' ];
		}
		return $out;
	}

	/** Public: dung lai boi Layouts_Preview::render_product_listing() de sanitize gia tri tu querystring (draft config), khong tin thang $_GET. */
	public static function clamp_int( $v, $min, $max, $default ) {
		if ( $v === '' || $v === null ) {
			return $default;
		}
		return max( $min, min( $max, (int) $v ) );
	}

	public static function clamp_columns( $v, $min, $max, $default ) {
		return self::clamp_int( $v, $min, $max, $default );
	}

	public static function sanitize_enum_wc_orderby( $v ) {
		return in_array( $v, array( 'date', 'popularity', 'price', 'rating', 'title' ), true ) ? $v : 'date';
	}

	public static function sanitize_enum_asc_desc( $v ) {
		$v = strtoupper( (string) $v );
		return $v === 'ASC' ? 'ASC' : 'DESC';
	}

	/** Blog chi sap xep theo ngay/tieu de (khac 5 lua chon cua sanitize_enum_wc_orderby() — bai viet khong co gia/danh gia/luot ban). */
	public static function sanitize_enum_blog_orderby( $v ) {
		return in_array( $v, array( 'date', 'title' ), true ) ? $v : 'date';
	}

	/**
	 * Chuan hoa 1 "atom" bool tu shortcode_atts() — gia tri co the la PHP bool THAT (default lay
	 * tu Layouts_Options, chua bi ep chuoi) HOAC 1 chuoi tho tu ["show_rating="0""] trong noi dung
	 * shortcode (shortcode_atts() KHONG tu ep kieu). Dung chung boi Shortcode_Engine::render_woocommerce().
	 */
	public static function bool_atom( $v, $default = true ) {
		if ( is_bool( $v ) ) {
			return $v;
		}
		if ( $v === '' || $v === null ) {
			return $default;
		}
		return ! in_array( strtolower( (string) $v ), array( '0', 'false', 'off', 'no' ), true );
	}

	/**
	 * CSS 1 dong khai bao 2 bien CSS toan cuc (--wpds-addcart-bg/--wpds-addcart-color) tren
	 * :root — 1 NGUON DUY NHAT cho mau nut "Thêm vào giỏ hàng", dung CHUNG boi 3 noi doc lap truoc gio
	 * hardcode rieng re cung 1 mau tim #4f46e5 (xem shortcodes.css): the san pham tab "Danh sách"
	 * (Shortcode_Engine::render_woocommerce()), nut chinh tren "Trang chi tiết"
	 * (Product_Detail_Extras::render()), va nut trong "Sản phẩm tương tự" (cung trang chi tiet, WC
	 * loop native — khong co "wrapper" rieng de gan inline style nhu 2 noi kia, nen dung :root thay vi
	 * gan truc tiep 1 phan tu cu the, khai bao O DAU o BAT KY dau cung anh huong toan trang). Goi ham
	 * nay o CA 2 duong (Shortcode_Engine + Product_Detail_Extras) — in lai nhieu lan tren cung 1
	 * trang (vd nhieu shortcode [wpds_woocommerce]) VO HAI, chi la khai bao lai CUNG 1 gia tri.
	 * Chi tra ve CSS tho (khong kem the <style>) — noi goi in ra qua print_inline_css().
	 */
	public static function addcart_color_vars_css() {
		$l  = self::get();
		$bg = $l['product_listing_addcart_bg_color'];
		$fg = $l['product_listing_addcart_text_color'];
		return ':root{--wpds-addcart-bg:' . esc_attr( $bg ) . ';--wpds-addcart-color:' . esc_attr( $fg ) . ';}';
	}

	/**
	 * In 1 khoi CSS dong NGAY TAI CHO dang goi, qua API chuan (wp_add_inline_style() + wp_print_styles())
	 * thay vi echo '<style>' tay. Can in tai cho (khong doi toi wp_head()/wp_footer()) vi noi goi chay
	 * GIUA <body> — hook WooCommerce/shortcode, ca tren site that (wp_head() da in xong) LAN trong
	 * Layouts_Preview (document doc lap, khong co wp_head()/wp_footer()), va voi shortcode thi con
	 * nam trong ob_start() de thanh 1 phan chuoi tra ve. Moi lan goi 1 handle rieng (dem tang dan) —
	 * giu dung hanh vi cu "goi bao nhieu lan in bay nhieu lan", khong bi WP bo qua vi handle da 'done'.
	 */
	public static function print_inline_css( $handle, $css ) {
		static $count = 0;
		if ( $css === '' ) {
			return;
		}
		$count++;
		$handle = $handle . '-' . $count;
		wp_register_style( $handle, false, array(), WPDS_VERSION );
		wp_enqueue_style( $handle );
		wp_add_inline_style( $handle, $css );
		wp_print_styles( array( $handle ) );
	}
}
