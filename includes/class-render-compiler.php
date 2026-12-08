<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cat HTML da duoc AI danh dau data-wpds-section / data-wpds-field / data-wpds-repeater-item thanh
 * cac "phan" (part) du lieu cho DUNG 1 TRANG, ghi vao 1 file JSON duy nhat (Page_Recipe) — KHONG
 * sinh ra bat ky file PHP nao. Khi khach xem trang, Page_Renderer (ma co dinh cua plugin) doc recipe
 * nay, dien gia tri cac o sua duoc, loc HTML bang wp_kses() roi in ra (xem class-page-renderer.php,
 * class-front-renderer.php).
 *
 * Nguyen tac quan trong nhat (khong doi tu ban truoc): MOI field co the sua (data-wpds-field) duoc
 * thay bang 1 CHO DANH DAU @@WPDS_FIELD_{meta_key}@@ trong khung HTML; Page_Renderer thay cho do bang
 * wpds_get_field($post_id, $key, $seed) (da escape theo kieu field) — $seed la chinh noi dung HTML
 * tinh trich xuat luc deploy. Nghia la ngay khi chua co ai sua qua man hinh Content Editor
 * (Meta_Boxes), trang van hien dung y het HTML goc (vi get_post_meta rong se roi ve $seed).
 */
class Render_Compiler {

	/** @var array Danh sach loi thu thap duoc trong luc bien dich. */
	private $errors = array();

	/** @var array Cac phan (Page_Recipe) da bien dich cua trang dang xu ly, theo thu tu hien thi. */
	private $parts = array();

	/** @var array [ post_meta_key => seed_value ] cua trang vua generate_page() — doc lai ngay sau moi lan goi, KHONG con gom theo nhieu trang nhu ban truoc (1 lan goi = dung 1 trang). */
	public $seed_meta = array();

	/**
	 * @var array Mang { section_key, field_key, type, label, repeater_item_fields? } mo ta CAC
	 * FIELD CO THE SUA cua trang vua generate_page() — luu vao post-meta _wpds_field_schema (JSON)
	 * de Meta_Boxes biet dung input (text/richtext/image/url/repeater) ma khong can doc lai
	 * manifest.json/HTML goc luc runtime.
	 */
	public $field_schema = array();

	/**
	 * @var array [ duong_dan_tuong_doi_trong_manifest => URL that su sau khi sideload vao Media
	 * Library ]. Deploy_Engine phai sideload anh TRUOC va truyen map nay vao generate_page() — neu
	 * khong co trong map, field/asset kieu anh se roi ve wpds_asset_url() (file tinh da copy trong
	 * copy_static_assets(), xem duoi) thay vi Media Library.
	 */
	private $image_url_map = array();

	/** @var string Khoa on dinh cua trang dang bien dich (= _wpds_page_key) — dung de build wpds_asset_url(). */
	private $page_key = '';

	/** @var string Phien ban deploy dang bien dich (vd "v20260804123045-ab12") — dung de build wpds_asset_url(). */
	private $version = '';

	/** @var array Cac Deploy Option DA CHON cho lan deploy nay (xem Deploy_Options::CATALOG) — dung de quyet dinh section nao duoc bien dich thanh shortcode dong thay vi slice_section() tinh nhu thuong. */
	protected $deploy_options = array();

	/** @var array Cau hinh con cua tung option (layout/count/category/...) — xem Deploy_Options::sanitize_config(). */
	protected $deploy_option_config = array();

	public function get_errors() {
		return $this->errors;
	}

	/**
	 * Bien dich DUNG 1 TRANG trong manifest thanh 1 file recipe JSON (page.json) trong $render_dir,
	 * copy asset tinh cua CA manifest (khong chi rieng trang nay — giong hanh vi ban truoc, don gian
	 * hon la phai doi chieu asset nao thuoc trang nao) vao $assets_dir.
	 *
	 * @param array  $manifest
	 * @param array  $page          1 phan tu cua $manifest['pages'].
	 * @param string $extract_dir   Thu muc goc da giai nen file .html/.zip upload.
	 * @param string $render_dir    Thu muc render/ cua phien ban moi (chua trang nao tro toi).
	 * @param string $assets_dir    Thu muc assets/ cua phien ban moi (css/fonts/images/videos).
	 * @param string $page_key      = _wpds_page_key cua trang (dung cho wpds_asset_url()).
	 * @param string $version       Chuoi version cua lan deploy nay (dung cho wpds_asset_url()).
	 * @param array  $image_url_map Xem property $image_url_map o tren.
	 */
	public function generate_page( array $manifest, array $page, $extract_dir, $render_dir, $assets_dir, $page_key, $version, array $image_url_map = array(), array $deploy_options = array(), array $deploy_option_config = array() ) {
		$this->errors               = array();
		$this->seed_meta            = array();
		$this->field_schema         = array();
		$this->image_url_map        = $image_url_map;
		$this->page_key             = $page_key;
		$this->version              = $version;
		$this->deploy_options       = $deploy_options;
		$this->deploy_option_config = $deploy_option_config;
		$this->parts                = array();

		wp_mkdir_p( $render_dir );
		wp_mkdir_p( $assets_dir );

		$this->copy_static_assets( $manifest, $extract_dir, $assets_dir );
		$this->generate_page_template( $manifest, $page, $extract_dir, $render_dir );

		return empty( $this->errors );
	}

	/**
	 * Bien dich lai DUNG 1 SECTION (khong phai ca trang) — dung cho Block_Editing_Enabler::enable()
	 * "bat sua tung khoi" cho 1 trang DA deploy tu truoc (khong co field nao): $dom/$node luc nay
	 * la HTML DA RENDER cua chinh trang do (Page_Renderer::render()), asset trong do da la URL
	 * TUYET DOI san (wpds_asset_url() da chay qua 1 lan roi) nen KHONG can $image_url_map/
	 * copy_static_assets() gi ca — is_relative_local_url() trong slice_section() tu nhien bo qua
	 * moi URL tuyet doi, giu nguyen dung nhu cu.
	 *
	 * Tra ve array( 'part' => phan recipe moi, 'seed_meta' => ..., 'field_schema' => ... ); nguoi goi
	 * thay phan cu trong recipe bang 'part' roi luu lai bang Page_Recipe::save().
	 *
	 * Chi la 1 wrapper mong goi lai DUNG slice_section() private da duoc hardening qua nhieu vong
	 * review trong du an nay — khong viet lai logic cat-field/marker o day.
	 */
	public function recompile_section( \DOMDocument $dom, \DOMElement $node, array $section_manifest, $sec_key, $page_key, $version ) {
		$this->image_url_map = array();
		$this->page_key       = $page_key;
		$this->version        = $version;
		return $this->slice_section( $dom, $node, $section_manifest, $sec_key );
	}

	/**
	 * Copy css/js/fonts/images/videos GIU NGUYEN cau truc thu muc tuong doi nhu trong zip —
	 * nho vay cac tham chieu url(...) TUONG DOI o BEN TRONG file CSS (vd '../fonts/x.woff2')
	 * tu dong dung ma KHONG can regex rewrite noi dung CSS (CSS khong co DOMDocument de parse
	 * an toan, regex rewrite noi dung CSS moi thuc su rui ro/de sai). Chi HTML (qua template-part)
	 * moi can rewrite duong dan sang wpds_asset_url(), vi do la noi PHP xen vao duoc.
	 */
	public function copy_static_assets( $manifest, $extract_dir, $assets_dir ) {
		// Chi chep asset tinh an toan (fonts/images/videos) — KHONG chep 'js' hay 'css'.
		foreach ( array( 'fonts', 'images', 'videos' ) as $group ) {
			if ( empty( $manifest['assets'][ $group ] ) ) {
				continue;
			}
			foreach ( $manifest['assets'][ $group ] as $entry ) {
				$rel  = ltrim( $entry['path'], '/' );
				$from = $extract_dir . '/' . $rel;
				$to   = $assets_dir . '/' . $rel;
				if ( ! file_exists( $from ) ) {
					$this->errors[] = "Không copy được asset \"{$rel}\" — file không tồn tại.";
					continue;
				}
				wp_mkdir_p( dirname( $to ) );
				if ( 'svg' === strtolower( pathinfo( $to, PATHINFO_EXTENSION ) ) ) {
					$raw = file_get_contents( $from, false, null, 0, Import_Sanitizer::MAX_MARKUP_BYTES + 1 );
					$clean = false === $raw ? new \WP_Error( 'svg_read_failed', 'Không đọc được SVG.' ) : Import_Sanitizer::markup( $raw, 'svg' );
					if ( is_wp_error( $clean ) || file_put_contents( $to, $clean['content'] ) !== strlen( $clean['content'] ) ) {
						$this->errors[] = "Không lưu được SVG an toàn \"{$rel}\".";
					}
				} elseif ( ! copy( $from, $to ) ) {
					$this->errors[] = "Copy asset \"{$rel}\" thất bại (kiểm tra quyền ghi).";
				}
			}
		}
	}

	/**
	 * Dung recipe (page.json) cua 1 trang: moi vung [data-wpds-section] thanh 1 "phan" du lieu theo
	 * thu tu xuat hien, roi luu bang Page_Recipe::save(). Khong sinh bat ky ma PHP nao.
	 */
	private function generate_page_template( $manifest, $page, $extract_dir, $render_dir ) {
		$html_path = $extract_dir . '/' . ltrim( $page['html_file'], '/' );
		if ( ! file_exists( $html_path ) ) {
			$this->errors[] = "Không đọc được HTML nguồn \"{$page['html_file']}\" cho trang \"{$page['source_key']}\".";
			return;
		}
		$dom = Html_Utils::load( file_get_contents( $html_path ) );
		if ( ! $dom ) {
			$this->errors[] = "Không parse được HTML \"{$page['html_file']}\".";
			return;
		}
		$xpath = new \DOMXPath( $dom );

		$parts      = array();
		$seen_types = array(); // type => true, dung o cuoi ham de biet co can TU CHEN header/footer khong.

		foreach ( $page['sections'] as $sec_key ) {
			// $page['_sections']: MOI (08-2026, theo yeu cau truc tiep "import 1 lan nhieu trang .html")
			// — khi 1 manifest co NHIEU trang, 2 trang khac nhau rat co the cung dat ten 1 vung la
			// "main"/"header"/"footer"/... (Region_Classifier tu dat ten THEO LOAI, reset moi lan goi
			// cho 1 file — khong biet gi ve cac file khac trong CUNG 1 lan import). Neu chi doc chung
			// $manifest['sections'] (1 mang PHANG dung chung MOI trang, quy uoc TU TRUOC gio) thi
			// editable_fields cua trang B se DE LEN dung cua trang A (ghi cuoi cung thang trong builder
			// se "thang") — bien dich trang A xong se dung NHAM field cua trang B, sai hoan toan.
			// Html_Import_Engine::build_manifest_and_validate() vi vay dinh kem THEM 1 ban rieng
			// page['_sections'] (CHI chua dung cac key CUA TRANG DO) khi (va CHI khi) manifest co >1
			// trang — uu tien doc ban rieng nay truoc, CHUA co (moi manifest 1-trang tu truoc gio,
			// hoac manifest.json viet tay cu) thi roi ve dung $manifest['sections'] nhu nguyen ven,
			// KHONG doi hanh vi gi ca cho duong cu.
			$section_manifest = isset( $page['_sections'][ $sec_key ] )
				? $page['_sections'][ $sec_key ]
				: ( isset( $manifest['sections'][ $sec_key ] ) ? $manifest['sections'][ $sec_key ] : null );
			if ( ! $section_manifest ) {
				continue; // da bao loi o Manifest_Validator, khong lap lai.
			}
			$node = $xpath->query( '//*[@data-wpds-section="' . $sec_key . '"]' )->item( 0 );
			if ( ! $node ) {
				continue;
			}

			// Dispatch dong/tinh (Deploy Options — xem Deploy_Options::SECTION_TYPE_TO_OPTION/
			// SWAP_TYPE_TO_OPTION): CHI khi type cua section nay khop 1 option VA option do THAT SU
			// duoc chon o Deploy Wizard (deploy_options_json) thi moi bo qua slice_section() — moi
			// truong hop khac (type khong khop option nao, hoac khop nhung KHONG duoc chon) di qua
			// dung con duong slice_section() nhu hom nay, dam bao "HTML First, Dynamic Optional"
			// (khong chon gi = output y het hom nay).
			$type                = isset( $section_manifest['type'] ) ? $section_manifest['type'] : 'custom';
			$seen_types[ $type ] = true;

			if ( isset( Deploy_Options::SECTION_TYPE_TO_OPTION[ $type ] )
				&& in_array( Deploy_Options::SECTION_TYPE_TO_OPTION[ $type ], $this->deploy_options, true ) ) {
				$slice_result = $this->render_dynamic_section( $xpath, $node, $section_manifest, $sec_key, $type );
			} elseif ( isset( Deploy_Options::SWAP_TYPE_TO_OPTION[ $type ] )
				&& in_array( Deploy_Options::SWAP_TYPE_TO_OPTION[ $type ], $this->deploy_options, true ) ) {
				$slice_result = $this->render_swap_section( $type, $sec_key, $manifest );
			} else {
				$slice_result = $this->slice_section( $dom, $node, $section_manifest, $sec_key );
			}

			$parts[]            = $slice_result['part'];
			$this->seed_meta    = array_merge( $this->seed_meta, $slice_result['seed_meta'] );
			$this->field_schema = array_merge( $this->field_schema, $slice_result['field_schema'] );
		}

		// swap_header/swap_footer LUON chon duoc trong Deploy Wizard (xem Admin_Pages::render_deploy_wizard()),
		// KHAC moi option "Chèn ..." con lai (bat buoc phai co 1 vung THAT trong HTML nguon moi chon duoc).
		// Neu da chon nhung trang NAY khong co san vung type 'header'/'footer' ($seen_types rong o key do),
		// TU CHEN 1 phan header/footer (bien the da chon o Deploy Wizard) vao dau/cuoi trang thay vi "thay
		// the" 1 cai khong ton tai — dung lai render_swap_section() nhu duong "thay" binh thuong o tren.
		foreach ( array( 'header' => 'swap_header', 'footer' => 'swap_footer' ) as $type => $opt_key ) {
			if ( isset( $seen_types[ $type ] ) || ! in_array( $opt_key, $this->deploy_options, true ) ) {
				continue;
			}
			$sec_key      = $type;
			$slice_result = $this->render_swap_section( $type, $sec_key, $manifest );
			if ( 'header' === $type ) {
				array_unshift( $parts, $slice_result['part'] ); // header luon dung DAU trang.
			} else {
				$parts[] = $slice_result['part']; // footer luon dung CUOI trang.
			}
			$this->seed_meta    = array_merge( $this->seed_meta, $slice_result['seed_meta'] );
			$this->field_schema = array_merge( $this->field_schema, $slice_result['field_schema'] );
		}

		if ( ! empty( $this->errors ) ) {
			return;
		}

		$recipe          = Page_Recipe::blank();
		$recipe['parts'] = $parts;
		if ( ! Page_Recipe::save( $render_dir, $recipe ) ) {
			$this->errors[] = 'Không ghi được dữ liệu hiển thị của trang lên server (kiểm tra quyền ghi thư mục uploads/).';
		}
	}

	/**
	 * Cat 1 section thanh 1 "phan" (part) kieu html cua recipe: khung HTML co cho danh dau @@WPDS_...@@
	 * cho tung o sua duoc / vong lap / anh tinh, kem danh sach o (kieu + gia tri goc), danh sach lap, bang
	 * anh va CSS da lam sach. Tra ve them seed post-meta (dung 1 lan khi tao trang). KHONG sinh ma PHP.
	 */
	private function slice_section( \DOMDocument $dom, \DOMElement $node, array $section_manifest, $sec_key ) {
		// Lam viec tren 1 DOMDocument RIENG (import node sang) de khong lam hong $dom goc dang
		// con duoc dung cho cac section khac cua cung trang.
		$work = new \DOMDocument( '1.0', 'UTF-8' );
		$copy = $work->importNode( $node, true );
		$work->appendChild( $copy );
		$work_xpath = new \DOMXPath( $work );

		$seed_meta               = array();
		$field_schema            = array();
		$type_by_meta_key        = array();
		$this->pending_repeaters = array();
		$this->pending_asset_urls = array();
		$this->asset_marker_seq  = 0;

		// Xoa moi the style con sot trong DOM (plugin khong luu/nap CSS tuy chinh tu file tai len).
		foreach ( iterator_to_array( $work_xpath->query( '//style' ) ) as $style_el ) {
			if ( $style_el->parentNode ) {
				$style_el->parentNode->removeChild( $style_el );
			}
		}

		// Cac the <img>/<script>/<link>/<source> KHONG phai field co the sua (data-wpds-field) —
		// vd anh trang tri, icon tinh — van con duong dan TUONG DOI trong HTML goc (vd
		// "images/logo.png"). Duong dan do chi dung khi file HTML nam CUNG cap voi thu muc
		// images/ luc tac gia lam trang, nhung trang WordPress render o permalink KHAC HOAN TOAN
		// cau truc thu muc do (vd /ten-trang/), nen se 404 neu giu nguyen. Viet lai truoc khi cat
		// field, tranh dung markup dang doi tam cua field.
		$this->rewrite_relative_asset_urls( $work_xpath, $copy, $section_manifest );

		foreach ( $section_manifest['editable_fields'] as $field ) {
			$field_node = $work_xpath->query( '//*[@data-wpds-field="' . $field['field_key'] . '"]' )->item( 0 );
			if ( ! $field_node ) {
				continue; // da warn o Manifest_Validator.
			}

			// meta_key = section_key + field_key (khong phai field_key don le) — 2 section KHAC
			// NHAU hoan toan co the khai bao trung field_key (vd ca 2 cung dung "title", "heading"
			// cho AI de dat ten field), va manifest.schema.json/Manifest_Validator KHONG bat buoc
			// field_key phai duy nhat toan trang. Neu dung field_key tho lam key post-meta, 2 field
			// doc lap se doc/ghi CHUNG 1 dong _wpds_{field_key} — sua 1 section se am tham doi noi
			// dung o section kia. Ghep them section_key loai het rui ro nay tu goc.
			$meta_key = sanitize_key( $sec_key ) . '__' . sanitize_key( $field['field_key'] );

			$schema_entry = array(
				'section_key' => $sec_key,
				'field_key'   => $field['field_key'],
				'meta_key'    => $meta_key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- day la TEN FIELD mo ta schema, khong phai tham so get_posts()/WP_Query.
				'type'        => $field['type'],
				'label'       => isset( $field['label'] ) ? $field['label'] : $field['field_key'],
			);
			if ( $field['type'] === 'repeater' ) {
				$schema_entry['repeater_item_fields'] = isset( $field['repeater_item_fields'] ) ? $field['repeater_item_fields'] : array();
			}
			$field_schema[] = $schema_entry;
			$type_by_meta_key[ $meta_key ] = $field['type'];

			if ( $field['type'] === 'repeater' ) {
				$row = $this->extract_and_replace_repeater( $work, $work_xpath, $field_node, $field, $meta_key );
				if ( $row !== null ) {
					$seed_meta[ $meta_key ] = $row;
				}
				continue;
			}

			$seed_value = $this->extract_field_value( $field_node, $field['type'] );
			$seed_meta[ $meta_key ] = $seed_value;

			$this->replace_field_value( $field_node, $field['type'], $this->marker( 'FIELD', $meta_key ) );
		}

		$html_out = $work->saveHTML( $copy );

		// O sua duoc (khong phai repeater): kieu + gia tri goc (seed) luu trong recipe de Page_Renderer
		// roi ve gia tri nay khi chua ai sua qua Content Editor.
		$fields = array();
		foreach ( $seed_meta as $key => $value ) {
			if ( is_array( $value ) ) {
				continue; // repeater — luu rieng trong 'repeaters' (xem extract_and_replace_repeater()).
			}
			$fields[ $key ] = array(
				'type' => isset( $type_by_meta_key[ $key ] ) ? $type_by_meta_key[ $key ] : 'text',
				'seed' => (string) $value,
			);
		}

		// Bang anh tinh (img/link/source ngoai field — script da bi XOA HAN thay vi danh dau, xem
		// rewrite_relative_asset_urls()): uu tien $image_url_map (anh nay co the trung voi 1 anh da sideload
		// vao Media Library qua manifest.assets.images, xem extract_field_value() type=image dung chung map
		// nay) -> luu URL that; khong co thi luu duong dan tuong doi, Page_Renderer dung wpds_asset_url()
		// luc hien thi (file tinh da duoc copy_static_assets() copy nguyen cau truc vao
		// uploads/html-deploy-studio/deployed/{page_key}/{version}/assets/ — xem Deploy_Engine).
		$assets = array();
		foreach ( $this->pending_asset_urls as $idx => $rel ) {
			$assets[ $idx ] = isset( $this->image_url_map[ $rel ] )
				? array( 'url' => $this->image_url_map[ $rel ] )
				: array( 'rel' => $rel );
		}

		$part = array(
			'key'       => (string) $sec_key,
			'kind'      => 'html',
			'html'      => $html_out,
			'fields'    => $fields,
			'repeaters' => $this->pending_repeaters,
			'assets'    => $assets,
		);

		return array( 'part' => $part, 'seed_meta' => $seed_meta, 'field_schema' => $field_schema );
	}

	/**
	 * Bien dich 1 section THANH SHORTCODE DONG thay vi cat field tinh (slice_section()) — dung cho
	 * cac type co Deploy Option tuong ung DA duoc chon (xem Deploy_Options::SECTION_TYPE_TO_OPTION,
	 * goi tu generate_page_template()). Cac type "repeater-backed" (REPEATER_BACKED_OPTIONS) van
	 * seed post-meta "items" TU HTML tinh phat hien duoc (Region_Classifier da gan data-wpds-field=
	 * "items" + data-wpds-repeater-item tu luc import) — GIONG HET co che repeater tinh, chi khac
	 * la KHONG sinh PHP marker cho tung field/section nua, ma thay CA section bang 1 loi goi
	 * do_shortcode() duy nhat. Cac type con lai (blog/products/contact/newsletter/map) khong co gi
	 * de "trich xuat" tu HTML tinh (blog/products truy van du lieu SONG, contact/newsletter chi la
	 * form nhap, map chi la 1 dia chi cau hinh) nen khong co seed_meta['items'] tuong ung.
	 */
	private function render_dynamic_section( \DOMXPath $xpath, \DOMElement $node, array $section_manifest, $sec_key, $type ) {
		$opt_key = Deploy_Options::SECTION_TYPE_TO_OPTION[ $type ];
		$tag     = isset( Deploy_Options::OPTION_TO_SHORTCODE[ $opt_key ] ) ? Deploy_Options::OPTION_TO_SHORTCODE[ $opt_key ] : '';

		$seed_meta    = array();
		$field_schema = array();

		if ( in_array( $opt_key, Deploy_Options::REPEATER_BACKED_OPTIONS, true ) ) {
			$items_field = null;
			foreach ( $section_manifest['editable_fields'] as $f ) {
				if ( isset( $f['field_key'] ) && $f['field_key'] === 'items' && isset( $f['type'] ) && $f['type'] === 'repeater' ) {
					$items_field = $f;
					break;
				}
			}
			if ( $items_field ) {
				$field_node = $xpath->query( './/*[@data-wpds-field="items"]', $node )->item( 0 );
				$items      = array();
				if ( $field_node ) {
					foreach ( $xpath->query( './/*[@data-wpds-repeater-item]', $field_node ) as $item_node ) {
						$items[] = $item_node;
					}
				}
				$meta_key            = sanitize_key( $sec_key ) . '__items';
				$seed_meta[ $meta_key ] = $this->extract_repeater_rows( $xpath, $items, $items_field['repeater_item_fields'] );
				$field_schema[]       = array(
					'section_key'          => $sec_key,
					'field_key'            => 'items',
					'meta_key'             => $meta_key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- day la TEN FIELD mo ta schema, khong phai tham so get_posts()/WP_Query.
					'type'                 => 'repeater',
					'label'                => 'Danh sách',
					'repeater_item_fields' => $items_field['repeater_item_fields'],
				);
			}
		}

		// Config con cua CHINH option nay (layout/count/category/...) — seed THEM 1 field don gian
		// (type=text) cho MOI sub-key, dung dung quy uoc meta_key "{section}__{config_key}" de
		// Meta_Boxes tu dong hien 1 input sua duoc SAU deploy MA KHONG can code UI moi (xem PLAN §3).
		// Giu lai tieu de tinh (h1-h6) DAU TIEN tim thay trong section, neu co — shortcode se hien
		// lai dung tieu de nay PHIA TREN noi dung dong, giu tinh lien tuc thi giac "HTML First"
		// (noi dung dong thay THE cho phan lap lai, khong "xoa mat" luon ca tieu de tinh tren dau).
		$heading = '';
		foreach ( array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ) as $h ) {
			$h_node = $xpath->query( './/' . $h, $node )->item( 0 );
			if ( $h_node && trim( $h_node->textContent ) !== '' ) {
				$heading = trim( $h_node->textContent );
				break;
			}
		}

		$config = isset( $this->deploy_option_config[ $opt_key ] ) ? $this->deploy_option_config[ $opt_key ] : array();

		// Thuoc tinh TINH (biet ngay luc compile) va thuoc tinh DONG (phai doc post-meta luc render)
		// duoc tach lam 2 mang trong recipe, Page_Renderer GHEP O RUNTIME roi goi dung shortcode do.
		$static_atts  = array( 'section' => $sec_key, 'heading' => $heading );
		$dynamic_atts = array();
		foreach ( $config as $conf_key => $conf_val ) {
			$conf_meta_key               = sanitize_key( $sec_key ) . '__' . sanitize_key( $conf_key );
			$seed_meta[ $conf_meta_key ] = $conf_val;
			$field_schema[]              = array(
				'section_key' => $sec_key,
				'field_key'   => $conf_key,
				'meta_key'    => $conf_meta_key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- day la TEN FIELD mo ta schema, khong phai tham so get_posts()/WP_Query.
				'type'        => 'text',
				'label'       => $conf_key,
			);
			$dynamic_atts[ sanitize_key( $conf_key ) ] = array( $conf_meta_key, (string) $conf_val );
		}

		// Khong co shortcode tuong ung: phan rong (khong in gi).
		if ( $tag === '' ) {
			$part = array( 'key' => (string) $sec_key, 'kind' => 'html', 'html' => '', 'fields' => array(), 'repeaters' => array(), 'assets' => array(), 'css' => array() );
		} else {
			$part = array(
				'key'     => (string) $sec_key,
				'kind'    => 'shortcode',
				'tag'     => $tag,
				'atts'    => $static_atts,
				'dynamic' => $dynamic_atts,
			);
		}

		return array( 'part' => $part, 'seed_meta' => $seed_meta, 'field_schema' => $field_schema );
	}

	/**
	 * Bien dich 1 section header/footer THANH 1 phan kieu 'swap': Page_Renderer include() 1 file "bien the"
	 * tinh co san cua plugin (includes/render/headers|footers/variant-N.php) — luc render doc lai cau hinh
	 * Header/Footer da luu (Layouts_Options) nen sua cau hinh sau deploy van phan anh len trang, khong can
	 * deploy lai. Recipe chi luu loai + so bien the; duong dan file luon do Page_Renderer tu dung.
	 */
	private function render_swap_section( $type, $sec_key, array $manifest ) {
		$opt_key = Deploy_Options::SWAP_TYPE_TO_OPTION[ $type ];
		$variant = isset( $this->deploy_option_config[ $opt_key ]['variant'] ) ? (int) $this->deploy_option_config[ $opt_key ]['variant'] : 1;

		$part = array(
			'key'     => (string) $sec_key,
			'kind'    => 'swap',
			'type'    => $type,
			'variant' => $variant,
		);

		return array( 'part' => $part, 'seed_meta' => array(), 'field_schema' => array() );
	}

	/**
	 * Sinh chuoi danh dau (xem Page_Recipe::MARK_OPEN/MARK_CLOSE) de chen vao DOM; Page_Renderer thay
	 * lai bang gia tri that luc hien thi. CHI dung ky tu ASCII in duoc (@, chu, so, gach duoi) — TUYET DOI khong dung
	 * ky tu dieu khien (\x01, \x02...) vi DOMDocument::saveHTML() (libxml) coi do la ky tu XML
	 * khong hop le va AM THAM XOA MAT khi xuat HTML, khien str_replace() sau do khong bao gio
	 * khop duoc (loi that da gap va sua trong qua trinh build).
	 */
	private function marker( $prefix, $key ) {
		return Page_Recipe::MARK_OPEN . $prefix . '_' . $key . Page_Recipe::MARK_CLOSE;
	}

	/**
	 * Lay gia tri "tinh" hien tai cua 1 field lam seed post-meta — text/richtext lay innerHTML,
	 * image/url lay thuoc tinh src/href.
	 */
	private function extract_field_value( \DOMElement $node, $type ) {
		if ( $type === 'image' ) {
			$src = $node->getAttribute( 'src' );
			// normalize_relative_path() (khong phai ltrim tho) — $image_url_map luon dung key
			// khong co './' dau (quy uoc scan_asset_files()/copy_static_assets()), trong khi src
			// goc trong HTML tac gia rat hay viet "./images/x.jpg" — thieu buoc chuan hoa nay se
			// khong khop duoc map, roi ve $src goc (hong tren site that) du anh DA sideload dung.
			$rel = $this->normalize_relative_path( $src );
			if ( isset( $this->image_url_map[ $rel ] ) ) {
				// Uu tien URL that su sau khi sideload vao Media Library (Deploy_Engine truyen vao).
				return $this->image_url_map[ $rel ];
			}
			// Khong co trong Media Library map — neu la duong dan noi bo (khong phai URL ngoai/CDN
			// nguoi dung co chu dich dung thang), tro ve file tinh da copy_static_assets() copy vao
			// assets/ cua chinh trang nay thay vi tra nguyen $src tuong doi (chac chan hong).
			return $this->is_relative_local_url( $src ) ? wpds_asset_url( $this->page_key, $this->version, $rel ) : $src;
		}
		if ( $type === 'url' ) {
			return $node->getAttribute( 'href' );
		}
		// text/richtext chup NGUYEN VAN innerHTML lam seed — ke ca cac <img> trang tri long ben
		// trong. Phai viet lai URL cua chung TRUOC khi chup, xem resolve_descendant_asset_urls().
		$this->resolve_descendant_asset_urls( $node );
		$html = '';
		foreach ( iterator_to_array( $node->childNodes ) as $child ) {
			$html .= $node->ownerDocument->saveHTML( $child );
		}
		return trim( $html );
	}

	/**
	 * Viet lai src TUONG DOI cua cac <img>/<source> NAM BEN TRONG 1 field text/richtext (hoac ben
	 * trong 1 item repeater) — thay THANG bang URL that, khong qua co che marker.
	 *
	 * Vi sao khong dung marker nhu rewrite_relative_asset_urls(): 2 vung noi tren bi CHUP NGUYEN
	 * VAN thanh 1 chuoi — seed (post-meta) cua field text/richtext, va khuon item_html cua repeater
	 * trong recipe. Marker nam ket trong chuoi do se khong bao gio duoc thay the, nen
	 * should_skip_asset_rewrite() co y BO QUA chung — va do la ly do chung can ham nay.
	 *
	 * CHI lay URL tu $image_url_map (anh da sideload vao Media Library). KHONG fallback
	 * wpds_asset_url() nhu nhanh type=image o tren: URL theo version se nat sau
	 * Version_Manager::cleanup_old_versions(). Tra map khong ra thi DE NGUYEN — khong bia them 1 URL
	 * hong moi, va giu nguyen hanh vi cu voi anh ngoai/CDN.
	 *
	 * BUG THAT DA GAP (day la ly do ham nay ra doi): 6 icon danh muc + icon chat cua trang
	 * "Avocado Studio" 404 tren production vi nam trong <a class="cat-card"> kieu richtext — src
	 * giu nguyen "assets/img/products/sneaker.svg". Cung loi voi LOGO cua 2 project khac
	 * ("images/logo.png").
	 */
	private function resolve_descendant_asset_urls( \DOMElement $node ) {
		foreach ( array( 'img', 'source' ) as $tag ) {
			foreach ( iterator_to_array( $node->getElementsByTagName( $tag ) ) as $el ) {
				/** @var \DOMElement $el */
				if ( $el->hasAttribute( 'data-wpds-field' ) ) {
					continue; // ban than no la 1 field — da co duong xu ly rieng (placeholder/marker).
				}
				$val = $el->getAttribute( 'src' );
				if ( $val === '' || ! $this->is_relative_local_url( $val ) ) {
					continue;
				}
				$rel = $this->normalize_relative_path( $val );
				if ( isset( $this->image_url_map[ $rel ] ) ) {
					$el->setAttribute( 'src', $this->image_url_map[ $rel ] );
				}
			}
		}
	}

	private function replace_field_value( \DOMElement $node, $type, $placeholder ) {
		if ( $type === 'image' ) {
			$node->setAttribute( 'src', $placeholder );
			return;
		}
		if ( $type === 'url' ) {
			$node->setAttribute( 'href', $placeholder );
			return;
		}
		while ( $node->firstChild ) {
			$node->removeChild( $node->firstChild );
		}
		$node->appendChild( $node->ownerDocument->createTextNode( $placeholder ) );
	}

	/**
	 * Repeater: lay TOAN BO gia tri cac item hien co lam seed (mang cac dong), dung item DAU
	 * TIEN lam "khuon" HTML tai su dung (thay field ben trong bang placeholder), sinh PHP loop
	 * qua tung dong cua get_post_meta luc render — nen sua/them/bot dong sau nay (Content Editor)
	 * chi can doi post-meta, khong dung lai file template-part nay.
	 */
	private function extract_and_replace_repeater( \DOMDocument $work, \DOMXPath $work_xpath, \DOMElement $field_node, array $field, $meta_key ) {
		$items = array();
		foreach ( $work_xpath->query( './/*[@data-wpds-repeater-item]', $field_node ) as $item_node ) {
			$items[] = $item_node;
		}
		if ( empty( $items ) ) {
			return array(); // seed rong, van sinh PHP loop (chi la khong co dong nao).
		}

		// 1) Thu thap gia tri cua TAT CA item hien co (truoc khi dong nao bi sua doi).
		$seed_rows = $this->extract_repeater_rows( $work_xpath, $items, $field['repeater_item_fields'] );

		// 2) Dung ban sao rieng cua item DAU TIEN lam khuon HTML (khong dung node dang nam trong
		//    $work vi ta se xoa het item that khoi $work o buoc 4).
		// cloneNode() giu nguyen ownerDocument cu (van la $work) du chua gan vao cay nao — nen
		// dung lai $work_xpath binh thuong voi $template_item lam context la hop le.
		$template_item = $items[0]->cloneNode( true );
		// Khuon nay se bi saveHTML() thanh chuoi item_html trong recipe, nen moi <img> trang tri trong
		// item cung khong duoc rewrite_relative_asset_urls() dung toi (rule 2 cua
		// should_skip_asset_rewrite()) — cung 1 lop bug voi field text/richtext, xu ly cung 1 cach.
		// Chay TRUOC vong dat marker ITEM ben duoi de khong phai doan xem src nao la marker.
		$this->resolve_descendant_asset_urls( $template_item );
		foreach ( $field['repeater_item_fields'] as $sub ) {
			$sub_node = $work_xpath->query( './/*[@data-wpds-field="' . $sub['field_key'] . '"]', $template_item )->item( 0 );
			if ( $sub_node ) {
				$this->replace_field_value( $sub_node, $sub['type'], $this->marker( 'ITEM', $sub['field_key'] ) );
			}
		}
		$item_template_html = $work->saveHTML( $template_item );

		// 3) Luu khuon item + kieu tung o + du lieu goc vao recipe. Page_Renderer lap qua cac dong
		// (post-meta, roi ve seed) va dien tung o da escape theo kieu — khong con doan PHP nao.
		$this->pending_repeaters[ $meta_key ] = array(
			'item_html' => $item_template_html,
			'types'     => wp_list_pluck( $field['repeater_item_fields'], 'type', 'field_key' ),
			'seed'      => $seed_rows,
		);

		// 4) Xoa TAT CA item that khoi $work, chen 1 text node danh dau vao dung vi tri (se duoc
		//    thay bang doan PHP loop that su o buoc str_replace ben slice_section() sau saveHTML).
		// BAT BUOC goi insertBefore()/removeChild() tren DUNG CHA THAT SU cua tung item — KHONG
		// PHAI luon la $field_node: Region_Classifier::tag_repeater() co the tim thay nhom item
		// lap lai o CAP CON CHAU (mot lop bao boc trung gian nam giua field_node va cac item),
		// khong chi o cap con truc tiep — luc do $items[0]->parentNode la lop bao boc do, khac
		// $field_node. Goi insertBefore()/removeChild() tren $field_node trong truong hop nay
		// nem DOMException "Not Found Error" (bug that da gap va sua — item khong phai con TRUC
		// TIEP cua $field_node).
		$marker = $work->createTextNode( $this->marker( 'REPEATER_LOOP', $meta_key ) );
		$items[0]->parentNode->insertBefore( $marker, $items[0] );
		foreach ( $items as $item_node ) {
			$item_node->parentNode->removeChild( $item_node );
		}

		return $seed_rows;
	}

	/**
	 * Thu thap gia tri cua TAT CA item repeater hien co ($items, danh sach node data-wpds-repeater-
	 * item) theo dung $repeater_item_fields — dung boi extract_and_replace_repeater() (repeater
	 * tinh, nhu hom nay) VA boi render_dynamic_section() (repeater duoc bien dich thanh shortcode —
	 * chi can seed du lieu, KHONG can phan "cloneNode() lam khuon PHP" cua extract_and_replace_repeater()).
	 */
	private function extract_repeater_rows( \DOMXPath $xpath, array $items, array $repeater_item_fields ) {
		$seed_rows = array();
		foreach ( $items as $item_node ) {
			$row = array();
			foreach ( $repeater_item_fields as $sub ) {
				$sub_node = $xpath->query( './/*[@data-wpds-field="' . $sub['field_key'] . '"]', $item_node )->item( 0 );
				$row[ $sub['field_key'] ] = $sub_node ? $this->extract_field_value( $sub_node, $sub['type'] ) : '';
			}
			$seed_rows[] = $row;
		}
		return $seed_rows;
	}

	/** @var array Du lieu vong lap cho tung repeater meta_key (section_key+field_key): item_html/types/seed, dua vao 'repeaters' cua phan recipe. */
	private $pending_repeaters = array();

	/** @var array [ index_so => duong_dan_tuong_doi ] cac asset tinh (khong phai field) can viet lai URL, thay vao sau khi saveHTML section. Key la SO THU TU (khong phai chinh duong dan) — xem ly do o rewrite_relative_asset_urls(). */
	private $pending_asset_urls = array();

	/** @var int Bo dem rieng cho marker ASSET, tang dan trong 1 lan slice_section(), dam bao moi marker duy nhat du 2 asset trung cung 1 duong dan. */
	private $asset_marker_seq = 0;

	/**
	 * Viet lai src/href TUONG DOI cua cac the <img>/<source>/<link> (VA XOA HAN <script>/<link
	 * rel=stylesheet>, xem duoi) KHONG phai field (data-wpds-field) — thanh 1 placeholder tam
	 * @@WPDS_ASSET_n@@; bang 'assets' cua phan recipe ghi URL that tuong ung, Page_Renderer thay vao
	 * luc hien thi (xem cuoi slice_section()).
	 *
	 * Loai tru con chau cua field CHI KHI thuc su nguy hiem — khong loai tru MOI con chau cua
	 * MOI field (qua rong, gay 404 anh oan cho 2 truong hop van toan HOP LE: <img> trang tri long
	 * trong field type=url/image — 2 type nay CHI doc/ghi 1 thuoc tinh (href/src) cua CHINH field
	 * node, khong dung toi con chau, nen marker tren <img> con nam nguyen trong DOM binh thuong;
	 * va <img> trang tri nam TRUC TIEP trong wrapper cua field repeater nhung KHONG thuoc item nao —
	 * chi cac item that (data-wpds-repeater-item) moi bi chup thanh chuoi item_html).
	 * Dung 1 danh sach dong nguy hiem xac dinh boi should_skip_asset_rewrite():
	 *  1) Ban than phan tu la 1 field (data-wpds-field) — da xu ly rieng, luon bo qua.
	 *  2) Co to tien la 1 item repeater (data-wpds-repeater-item) — TOAN BO noi dung item (ke ca
	 *     con khong phai field) bi cloneNode+saveHTML() thanh item_html; giu nguyen marker trong do
	 *     se khong bao gio duoc thay the.
	 *  3) Co to tien la 1 field kieu 'text'/'richtext' — 2 type nay DUY NHAT chup lai innerHTML
	 *     cua toan bo con chau lam seed, cung nguy co y het truong hop (2).
	 *
	 * Marker dung SO THU TU rieng (khong nhung thang duong dan that vao chuoi marker) — neu duong
	 * dan chua ky tu "&" (vd query string "?v=1&t=2", rat pho bien trong template HTML mua/tai
	 * san), saveHTML() se tu dong doi "&" thanh "&amp;" trong thuoc tinh HTML, khien viec thay the
	 * sau do (tim marker CHUA encode) khong con khop duoc nua (bug da gap va sua).
	 */
	private function rewrite_relative_asset_urls( \DOMXPath $work_xpath, \DOMElement $scope, array $section_manifest ) {
		$text_like_field_keys = array();
		foreach ( $section_manifest['editable_fields'] as $f ) {
			if ( in_array( $f['type'], array( 'text', 'richtext' ), true ) ) {
				$text_like_field_keys[] = $f['field_key'];
			}
		}

		foreach ( array( 'img' => 'src', 'source' => 'src' ) as $tag => $attr ) {
			foreach ( iterator_to_array( $work_xpath->query( './/' . $tag, $scope ) ) as $el ) {
				/** @var \DOMElement $el */
				if ( $this->should_skip_asset_rewrite( $el, $text_like_field_keys ) ) {
					continue;
				}
				$val = $el->getAttribute( $attr );
				if ( $val === '' || ! $this->is_relative_local_url( $val ) ) {
					continue;
				}
				$rel = $this->normalize_relative_path( $val );
				$idx = $this->asset_marker_seq++;
				$el->setAttribute( $attr, $this->marker( 'ASSET', $idx ) );
				$this->pending_asset_urls[ $idx ] = $rel;
			}
		}

		// <link>: rel="stylesheet" TUONG DOI — XOA HAN giong <script> (xem giai thich duoi), vi
		// file CSS that (neu co trong zip) da duoc scan_asset_files() liet ke vao manifest.assets.css
		// va wp_enqueue_style() rieng (xem Front_Renderer::enqueue_page_assets()) — GIU LAI the
		// <link> nay se nap CUNG 1 file CSS 2 LAN. Cac rel khac (icon/preload/alternate...) khong
		// co co che enqueue rieng nao trung, nen van viet lai URL binh thuong nhu img/source.
		foreach ( iterator_to_array( $work_xpath->query( './/link[@href]', $scope ) ) as $el ) {
			/** @var \DOMElement $el */
			if ( $this->should_skip_asset_rewrite( $el, $text_like_field_keys ) ) {
				continue;
			}
			$val = $el->getAttribute( 'href' );
			if ( $val === '' || ! $this->is_relative_local_url( $val ) ) {
				continue;
			}
			if ( strtolower( $el->getAttribute( 'rel' ) ) === 'stylesheet' ) {
				if ( $el->parentNode ) {
					$el->parentNode->removeChild( $el );
				}
				continue;
			}
			$rel = $this->normalize_relative_path( $val );
			$idx = $this->asset_marker_seq++;
			$el->setAttribute( 'href', $this->marker( 'ASSET', $idx ) );
			$this->pending_asset_urls[ $idx ] = $rel;
		}

		// <script src="..."> TUONG DOI (khong phai field) — XOA HAN thay vi viet lai URL: file JS
		// nay (neu la asset that trong zip) da duoc rieng liet ke vao manifest.assets.js va
		// wp_enqueue_script() (xem Front_Renderer::enqueue_page_assets()) — GIU LAI the <script>
		// nay se nap file do 2 LAN (1 lan qua wp_enqueue_script, 1 lan qua chinh the nay), nhieu
		// script (slider/carousel...) tu chay khoi tao 2 lan gay loi/nhan doi giao dien. Script
		// nguon NGOAI (CDN, vd <script src="https://...">) KHONG bi dung toi — is_relative_local_url()
		// da loai tru URL tuyet doi tu truoc.
		foreach ( iterator_to_array( $work_xpath->query( './/script[@src]', $scope ) ) as $el ) {
			/** @var \DOMElement $el */
			if ( $this->should_skip_asset_rewrite( $el, $text_like_field_keys ) ) {
				continue;
			}
			$val = $el->getAttribute( 'src' );
			if ( $val !== '' && $this->is_relative_local_url( $val ) && $el->parentNode ) {
				$el->parentNode->removeChild( $el );
			}
		}
	}

	/**
	 * True neu $el la field (data-wpds-field) hoac nam trong 1 vung se bi chup nguyen van thanh
	 * 1 chuoi (seed hoac khuon item_html) — xem giai thich day du o docblock rewrite_relative_asset_urls().
	 */
	private function should_skip_asset_rewrite( \DOMElement $el, array $text_like_field_keys ) {
		if ( $el->hasAttribute( 'data-wpds-field' ) ) {
			return true;
		}
		$node = $el->parentNode;
		while ( $node instanceof \DOMElement ) {
			if ( $node->hasAttribute( 'data-wpds-repeater-item' ) ) {
				return true;
			}
			if ( $node->hasAttribute( 'data-wpds-field' )
				&& in_array( $node->getAttribute( 'data-wpds-field' ), $text_like_field_keys, true ) ) {
				return true;
			}
			$node = $node->parentNode;
		}
		return false;
	}

	/** Ep 1 duong dan tuong doi ve dung dinh dang $image_url_map/manifest.assets su dung (khong "/" dau, khong "./" dau — cac tien to nay khong ton tai trong duong dan do scan_asset_files()/copy_static_assets() tao ra, giu nguyen se khien tra map/URL sai lech). */
	private function normalize_relative_path( $url ) {
		$url = ltrim( $url, '/' );
		while ( strpos( $url, './' ) === 0 ) {
			$url = substr( $url, 2 );
		}
		return $url;
	}

	/**
	 * True neu $url la 1 duong dan CUC BO tuong doi VOI VI TRI FILE HTML GOC (khong phai http(s)/
	 * protocol-relative/tuyet-doi-tu-goc-site/data:/mailto:/tel:/anchor thuan) — nhung URL nay can
	 * viet lai thanh wpds_asset_url() tuyet doi, cac loai con lai giu nguyen vi DA dung duoc thang
	 * (URL tu goc site nhu "/favicon.ico" hoac "/wp-content/uploads/x.jpg" van luon dung dung bat
	 * ke trang dang o URL nao — day la cach 1 vai manifest.json viet tay CO CHU DICH tro toi 1 anh
	 * co san trong Media Library, viet lai se lam hong tham chieu dung nay).
	 */
	private function is_relative_local_url( $url ) {
		$url = trim( $url );
		if ( $url === '' ) {
			return false;
		}
		if ( preg_match( '#^([a-z][a-z0-9+.-]*:)?//#i', $url ) ) {
			return false; // http(s)://... hoac //cdn.example.com/...
		}
		if ( preg_match( '#^(data|mailto|tel|javascript):#i', $url ) ) {
			return false;
		}
		if ( strpos( $url, '#' ) === 0 ) {
			return false; // anchor thuan trong trang, khong phai duong dan file.
		}
		if ( strpos( $url, '/' ) === 0 ) {
			return false; // "/foo.jpg" — da tuyet doi tu goc site, khong phai tuong doi voi HTML goc.
		}
		return true;
	}
}
