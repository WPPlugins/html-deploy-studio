<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Luu cac field noi dung (_wpds_{meta_key}) cua trang do AI Landing Deploy tao ra, doc
 * _wpds_field_schema (JSON do Render_Compiler sinh luc deploy, xem Deploy_Engine::deploy() buoc 5)
 * de biet field nao hop le/kieu gi truoc khi ghi post-meta — dung KHOP voi key ma theme dang doc
 * qua wpds_get_field( $post_id, $key, $seed ). meta_key = section_key + field_key (xem
 * Render_Compiler::slice_section()), KHONG phai field_key tho — 2 section khac nhau hoan toan co
 * the trung field_key (vd ca 2 cung dat ten field la "title"), ghep them section_key moi tranh
 * duoc 2 field doc lap am tham doc/ghi chung 1 post-meta.
 *
 * Man hinh Edit Page KHONG con hien meta box rieng cho phan nay nua (metabox "Nội dung trang (WP
 * Deploy Studio)" da bo — sua/quan ly project gio di qua "Chi tiết dự án", xem
 * Admin_Pages::render_project_card()/Project_Detail::render(), khong qua post.php?action=edit).
 * save() van giu hook san — tiep tuc ghi dung _wpds_{meta_key} NEU sau nay co UI khac gui len dung
 * ten field wpds_fields[...]/wpds_repeater[...], khong phai xay lai tu dau.
 */
class Meta_Boxes {

	public static function init() {
		add_action( 'save_post_page', array( __CLASS__, 'save' ), 10, 1 );
	}

	private static function get_schema( $post_id ) {
		$raw    = get_post_meta( $post_id, '_wpds_field_schema', true );
		$schema = $raw ? json_decode( $raw, true ) : array();
		return is_array( $schema ) ? $schema : array();
	}

	/**
	 * Lay meta_key (section_key+field_key, xem Render_Compiler::slice_section()) tu 1 entry
	 * schema — fallback ve field_key tho neu vi ly do gi do schema cu thieu meta_key (khong nen
	 * xay ra voi deploy moi, chi phong ho du lieu cu truoc ban vua them field nay).
	 */
	private static function meta_key_of( array $field ) {
		return isset( $field['meta_key'] ) && $field['meta_key'] !== '' ? $field['meta_key'] : $field['field_key'];
	}

	/**
	 * @return array [ key(khong tien to _wpds_seo_) => [ label, type ] ] — khop voi field Deploy_Engine ghi qua $page['seo'].
	 * public: Field_REST_Controller dung CHUNG danh sach nay, khong khai bao lai 1 ban sao (2 ban
	 * sao la sau nay them 1 field SEO o 1 ben roi quen ben kia).
	 */
	public static function seo_field_defs() {
		return array(
			'seo_title'          => array( 'label' => 'SEO Title', 'type' => 'text' ),
			'seo_description'    => array( 'label' => 'Meta Description', 'type' => 'text' ),
			'seo_og_title'       => array( 'label' => 'OG Title', 'type' => 'text' ),
			'seo_og_description' => array( 'label' => 'OG Description', 'type' => 'text' ),
			'seo_canonical'      => array( 'label' => 'Canonical URL', 'type' => 'url' ),
			'seo_robots'         => array( 'label' => 'Robots', 'type' => 'text' ),
		);
	}

	public static function save( $post_id ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! isset( $_POST['wpds_content_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wpds_content_nonce'] ) ), 'wpds_save_content_' . $post_id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_page', $post_id ) ) {
			return;
		}
		if ( ! get_post_meta( $post_id, '_wpds_managed', true ) ) {
			return;
		}

		$schema      = self::get_schema( $post_id );
		$type_by_key = array();
		foreach ( $schema as $field ) {
			if ( ! empty( $field['field_key'] ) ) {
				$type_by_key[ self::meta_key_of( $field ) ] = $field;
			}
		}

		$posted_fields = isset( $_POST['wpds_fields'] ) && is_array( $_POST['wpds_fields'] )
			? map_deep( wp_unslash( $_POST['wpds_fields'] ), 'wp_kses_post' )
			: array();

		foreach ( $type_by_key as $key => $field ) {
			if ( $field['type'] === 'repeater' || ! array_key_exists( $key, $posted_fields ) ) {
				continue;
			}
			update_post_meta( $post_id, '_wpds_' . $key, self::sanitize_value( $posted_fields[ $key ], $field['type'] ) );
		}

		foreach ( self::seo_field_defs() as $key => $def ) {
			if ( ! array_key_exists( $key, $posted_fields ) ) {
				continue;
			}
			update_post_meta( $post_id, '_wpds_' . $key, self::sanitize_value( $posted_fields[ $key ], $def['type'] ) );
		}

		$posted_repeaters = isset( $_POST['wpds_repeater'] ) && is_array( $_POST['wpds_repeater'] )
			? map_deep( wp_unslash( $_POST['wpds_repeater'] ), 'wp_kses_post' )
			: array();
		foreach ( $type_by_key as $key => $field ) {
			if ( $field['type'] !== 'repeater' ) {
				continue;
			}
			$sub_fields = isset( $field['repeater_item_fields'] ) && is_array( $field['repeater_item_fields'] ) ? $field['repeater_item_fields'] : array();
			$sub_types  = wp_list_pluck( $sub_fields, 'type', 'field_key' );
			$rows_in    = isset( $posted_repeaters[ $key ] ) && is_array( $posted_repeaters[ $key ] ) ? $posted_repeaters[ $key ] : array();

			$clean_rows = array();
			foreach ( $rows_in as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}
				$clean_row = array();
				foreach ( $sub_types as $sub_key => $sub_type ) {
					$clean_row[ $sub_key ] = isset( $row[ $sub_key ] ) ? self::sanitize_value( $row[ $sub_key ], $sub_type ) : '';
				}
				$clean_rows[] = $clean_row;
			}
			update_post_meta( $post_id, '_wpds_' . $key, $clean_rows );
		}
	}

	/**
	 * $value phai la 1 chuoi truoc khi dua vao sanitize_text_field()/esc_url_raw()/wp_kses_post()
	 * — esc_url_raw() (qua esc_url() -> ltrim()) FATAL TypeError tren PHP 8+ neu duoc truyen 1
	 * mang thay vi chuoi. Ve nguyen tac form binh thuong luon gui chuoi, nhung field name co the
	 * bi sua thu cong (vd them "[]") boi bat ky ai co quyen edit_page — khong phai chi admin — nen
	 * PHAI ep kieu o day thay vi tin tuong hinh dang $_POST.
	 */
	/**
	 * Doi moi mau dang `rgb()`/`rgba()` thanh hex TRUOC khi qua wp_kses_post().
	 *
	 * Vi sao can: `safecss_filter_attr()` cua WordPress loai BAT KY khai bao CSS nao con chua dau
	 * "(" (de chan `url(...)`/`expression(...)`), ma dung thu trinh duyet sinh ra khi bam nut mau
	 * lai la `color: rgb(204, 0, 0)`. Khong xu ly thi mau bien mat AM THAM sau khi luu.
	 *
	 * TRUOC DAY ban vá là nới lỏng `safecss_filter_attr_allow_css` — nhung filter do co hieu luc
	 * TOAN SITE, cho MOI plugin khac, chi de phuc vu 2 thuoc tinh mau cua rieng plugin nay. Do la
	 * pha mot bat bien cua ca he sinh thai de doi lay tien nghi cua minh; da bo. Chuan hoa ngay tai
	 * cho luu thi khong dong toi ai, va van du vi MOI duong ghi (nguoi dung go, dan, AI Live Edit,
	 * REST) deu di qua dung ham sanitize_value() nay.
	 *
	 * Kenh alpha bi bo (rgba -> hex 6 ky tu): kses khong cho hex 8 ky tu o moi phien ban, va mau
	 * chu trong suot mot phan gan nhu khong ai dung — tha mat do trong suot con hon mat ca mau.
	 */
	private static function normalize_css_colors( $value ) {
		return (string) preg_replace_callback(
			'/rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*(?:,\s*(?:0|1|0?\.\d+)\s*)?\)/i',
			static function ( $m ) {
				return sprintf( '#%02x%02x%02x', min( 255, (int) $m[1] ), min( 255, (int) $m[2] ), min( 255, (int) $m[3] ) );
			},
			(string) $value
		);
	}

	public static function sanitize_value( $value, $type ) {
		if ( ! is_scalar( $value ) ) {
			$value = '';
		} else {
			$value = (string) $value;
		}
		switch ( $type ) {
			case 'richtext':
				return wp_kses_post( self::normalize_css_colors( $value ) );
			case 'url':
				return Page_Link_Resolver::escape_url( $value, 'db' );
			case 'image':
				return esc_url_raw( $value );
			case 'text':
			default:
				return sanitize_text_field( $value );
		}
	}
}
