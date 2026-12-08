<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Danh muc DUY NHAT cac "Tinh nang mo rong" (Deploy Options) theo dung spec — dung boi
 * Admin_Pages::render_deploy_wizard() (hien preview checklist, tat ca disabled). Truoc day cung
 * hien lai duoi dang placeholder "Sap co" trong tab "Tính năng" cua trang Settings — tab do da bi
 * xoa cung trang Settings (go bo hoan toan 09-2026), khong con noi thu 2 nao hien lai danh sach nay.
 * Foundation phase nay CHUA co Dynamic Engine/Shortcode Engine nao xu ly cac key duoi day — day
 * chi la 1 catalog ten/nhan de UI hien preview trung thuc, KHONG co logic ap dung thuc te nao gan
 * voi tung key. Khi 1 option thuc su duoc cai dat o phase sau, bo 'soon' cua no va dung DUNG key
 * nay (deploy_options_json da luu san lua chon cua nguoi dung tu Foundation phase, xem
 * Deploy_Engine::deploy()) — KHONG doi key de tranh lech du lieu da luu voi cac deploy cu.
 */
class Deploy_Options {

	const CATALOG = array(
		'swap_header'      => 'Thay Header',
		'swap_footer'       => 'Thay Footer',
		'insert_blog'       => 'Chèn Blog',
		'insert_woocommerce' => 'Chèn WooCommerce',
		'insert_contact'    => 'Chèn Contact Form',
		'insert_cta'        => 'Chèn CTA',
		'insert_faq'        => 'Chèn FAQ',
		'insert_testimonials' => 'Chèn Testimonials',
		'insert_map'        => 'Chèn Google Maps',
		'insert_newsletter' => 'Chèn Newsletter',
		'insert_gallery'    => 'Chèn Gallery',
		'insert_team'       => 'Chèn Team',
	);

	/**
	 * Danh sach hien trong checklist Deploy Wizard. TUNG rut gon con 4 option (08-2026, theo yeu cau
	 * chu san pham) — 09-2026, theo yeu cau truc tiep khi redesign lai Buoc 4 (kem anh mau tham
	 * chieu du ca 12 the, xac nhan lai qua AskUserQuestion "Khôi phục đủ 12 mục"): KHOI PHUC du
	 * DUNG 12 option cua CATALOG, giu nguyen thu tu goc.
	 */
	const WIZARD_VISIBLE = array( 'swap_header', 'swap_footer', 'insert_blog', 'insert_woocommerce', 'insert_contact', 'insert_cta', 'insert_faq', 'insert_testimonials', 'insert_map', 'insert_newsletter', 'insert_gallery', 'insert_team' );

	/** Loc mang tuy y ($_POST['deploy_options'] chang han) chi giu lai cac key HOP LE trong CATALOG — phong ho du lieu gui len tuy tien (form da bi sua qua devtools, checkbox lo dang enable nham...). */
	public static function sanitize_selection( array $raw ) {
		$valid = array();
		foreach ( $raw as $key ) {
			$key = sanitize_key( $key );
			if ( isset( self::CATALOG[ $key ] ) ) {
				$valid[] = $key;
			}
		}
		return array_values( array_unique( $valid ) );
	}

	/** Section.type (Region_Classifier) -> Deploy Option key tuong ung — dung o Render_Compiler (dispatch dong/tinh) va Admin_Pages (loc checklist theo vung THAT SU phat hien duoc). */
	const SECTION_TYPE_TO_OPTION = array(
		'faq'          => 'insert_faq',
		'testimonials' => 'insert_testimonials',
		'team'         => 'insert_team',
		'gallery'      => 'insert_gallery',
		'cta'          => 'insert_cta',
		'blog'         => 'insert_blog',
		'products'     => 'insert_woocommerce',
		'contact'      => 'insert_contact',
		'newsletter'   => 'insert_newsletter',
		'map'          => 'insert_map',
	);

	/** Rieng header/footer: KHONG phai shortcode, la thay bang 1 trong cac file variant tinh (xem includes/render/headers|footers/). */
	const SWAP_TYPE_TO_OPTION = array(
		'header' => 'swap_header',
		'footer' => 'swap_footer',
	);

	/**
	 * Placeholder Detection: doi chieu type cua TUNG section trong 1 manifest voi
	 * SECTION_TYPE_TO_OPTION/SWAP_TYPE_TO_OPTION — CHI option co section khop THAT SU trong manifest
	 * nay moi duoc tra ve. Trich xuat tu Admin_Pages::render_deploy_wizard() (buoc 4/5) de
	 * AI_Audit_Engine (Phase 5, "Phát hiện" trong AI Copilot panel) dung LAI DUNG 1 logic thay vi
	 * copy rieng — goi duoc voi manifest MOI (dang cho deploy, xem render_deploy_wizard()) LAN
	 * manifest DA LUU (json_decode(deploy_row->manifest_json), xem AI_Audit_Engine::compute()).
	 * @return array [ option_key => section_key ] — section_key de lam link "Sua ->" toi dung
	 *         section trong trang (neo #wpds-section-{key}).
	 */
	public static function detect_from_manifest( array $manifest ) {
		$detected = array();
		foreach ( (array) ( isset( $manifest['sections'] ) ? $manifest['sections'] : array() ) as $sec_key => $sec ) {
			$sec_type = isset( $sec['type'] ) ? $sec['type'] : '';
			if ( isset( self::SECTION_TYPE_TO_OPTION[ $sec_type ] ) ) {
				$detected[ self::SECTION_TYPE_TO_OPTION[ $sec_type ] ] = $sec_key;
			} elseif ( isset( self::SWAP_TYPE_TO_OPTION[ $sec_type ] ) ) {
				$detected[ self::SWAP_TYPE_TO_OPTION[ $sec_type ] ] = $sec_key;
			}
		}
		return $detected;
	}

	/** Cac option doc du lieu tu CHINH repeater field "items" da duoc Region_Classifier/Block_Detector chuan bi san (wpds_get_field()) — KHONG can truy van gi ben ngoai (khac insert_blog/insert_woocommerce truy van WP_Query/wc_get_products() song). */
	const REPEATER_BACKED_OPTIONS = array( 'insert_cta', 'insert_faq', 'insert_testimonials', 'insert_team', 'insert_gallery' );

	/** Option -> tag shortcode dang ky trong Shortcode_Engine (khong ap dung cho swap_header/swap_footer, xem SWAP_TYPE_TO_OPTION). */
	const OPTION_TO_SHORTCODE = array(
		'insert_cta'          => 'wpds_cta',
		'insert_faq'          => 'wpds_faq',
		'insert_testimonials' => 'wpds_testimonials',
		'insert_team'         => 'wpds_team',
		'insert_gallery'      => 'wpds_gallery',
		'insert_blog'         => 'wpds_blog',
		'insert_woocommerce'  => 'wpds_woocommerce',
		'insert_contact'      => 'wpds_contact',
		'insert_newsletter'   => 'wpds_newsletter',
		'insert_map'          => 'wpds_map',
	);

	/**
	 * Danh sach TRANG (whitelist) cac sub-key cau hinh cho tung option + ham lam sach tuong ung —
	 * bat ky key nao KHONG nam trong danh sach nay deu bi loai bo hoan toan, khong doan/giu lai.
	 */
	private static function config_whitelist() {
		return array(
			'insert_blog'        => array(
				'layout'   => array( 'WPDS\\Deploy_Options', 'sanitize_enum_grid_list_slider_masonry' ),
				'count'    => array( 'WPDS\\Deploy_Options', 'sanitize_count' ),
				'category' => 'sanitize_title',
			),
			// 'type'/'per_page' (KHONG con la 'layout'/'count') — dong bo voi attr shortcode moi cua
			// Shortcode_Engine::render_woocommerce(); xac nhan qua DB that 0 noi dang dung ten cu tren
			// site nay nen doi an toan (xem docblock render_woocommerce()).
			'insert_woocommerce' => array(
				'type'     => array( 'WPDS\\Deploy_Options', 'sanitize_enum_grid_slider_carousel' ),
				'filter'   => array( 'WPDS\\Deploy_Options', 'sanitize_enum_wc_filter' ),
				'category' => 'sanitize_title',
				'per_page' => array( 'WPDS\\Deploy_Options', 'sanitize_count' ),
			),
			'insert_contact'     => array(
				'recipient' => 'sanitize_email',
			),
			'insert_map'         => array(
				'map_address' => 'sanitize_text_field',
			),
			'swap_header'        => array(
				'variant' => array( 'WPDS\\Deploy_Options', 'sanitize_variant' ),
			),
			'swap_footer'        => array(
				'variant' => array( 'WPDS\\Deploy_Options', 'sanitize_variant' ),
			),
		);
	}

	/**
	 * Loc $_POST['deploy_option_config'] (dang [option_key => [sub_key => raw_value]]) chi giu lai
	 * DUNG cac option/sub-key co trong config_whitelist(), da qua ham lam sach tuong ung — moi thu
	 * khac bi bo hoan toan (khong co field ngoai whitelist nao "lo" duoc luu vao DB).
	 */
	public static function sanitize_config( array $raw ) {
		$whitelist = self::config_whitelist();
		$clean     = array();
		foreach ( $raw as $opt_key => $sub_values ) {
			$opt_key = sanitize_key( $opt_key );
			if ( ! isset( $whitelist[ $opt_key ] ) || ! is_array( $sub_values ) ) {
				continue;
			}
			foreach ( $sub_values as $sub_key => $value ) {
				$sub_key = sanitize_key( $sub_key );
				if ( ! isset( $whitelist[ $opt_key ][ $sub_key ] ) ) {
					continue;
				}
				$clean[ $opt_key ][ $sub_key ] = call_user_func( $whitelist[ $opt_key ][ $sub_key ], $value );
			}
		}
		return $clean;
	}

	public static function sanitize_enum_grid_list_slider_masonry( $v ) {
		return in_array( $v, array( 'grid', 'list', 'slider', 'masonry' ), true ) ? $v : 'grid';
	}

	public static function sanitize_enum_grid_slider_carousel( $v ) {
		return in_array( $v, array( 'grid', 'slider', 'carousel' ), true ) ? $v : 'grid';
	}

	public static function sanitize_enum_wc_filter( $v ) {
		return in_array( $v, array( 'latest', 'featured', 'best_seller', 'sale' ), true ) ? $v : 'latest';
	}

	public static function sanitize_count( $v ) {
		$v = (int) $v;
		return $v > 0 ? min( 24, $v ) : 6;
	}

	/**
	 * $max mac dinh 3 — header/footer chi co 3 "Bien the" (includes/render/headers|footers/variant-{1..3}.php).
	 */
	public static function sanitize_variant( $v, $max = 3 ) {
		$v = (int) $v;
		return ( $v >= 1 && $v <= $max ) ? $v : 1;
	}
}
