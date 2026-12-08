<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render 1 trang do plugin quan ly (_wpds_managed = '1') DOC LAP HOAN TOAN VOI THEME DANG ACTIVE
 * cua site. Class nay luon hoat dong (dang ky tu Plugin::__construct(), khong phu thuoc theme nao
 * dang chay). Noi dung trang doc tu recipe JSON cua phien ban dang hien thi va do Page_Renderer in
 * ra — plugin khong sinh va khong chay bat ky file PHP nao tu noi dung tai len.
 */
class Front_Renderer {

	public static function init() {
		// Uu tien cao (999) de thang hau het plugin/theme khac cung filter template_include o
		// priority mac dinh (10), nhung van co the bi 1 filter khac uu tien cao hon ghi de neu that
		// su can — giong ky thuat cac plugin page-builder (Elementor Canvas...) da dung.
		add_filter( 'template_include', array( __CLASS__, 'maybe_override_template' ), 999 );

		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_page_assets' ) );
		// Uu tien rat thap (9999) — chay SAU khi WP core/theme dang active da tu enqueue CSS nen
		// cua no (wp-block-library, global-styles...) o cac hook priority mac dinh, moi luc do
		// dequeue moi co tac dung (dequeue truoc khi enqueue thi khong an thua gi).
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'dequeue_conflicting_styles' ), 9999 );
	}

	/**
	 * Neu request nay la 1 trang co _wpds_managed = '1', tra ve file bootstrap-renderer.php (tinh,
	 * do plugin viet san) thay cho template mac dinh cua theme dang active — bootstrap-renderer.php
	 * tu ve toan bo document (head/body rieng), khong qua header.php/footer.php/page.php cua theme.
	 *
	 * Neu recipe cua version dang hien thi khong con tren dia (hiem — vd du lieu postmeta
	 * cu/hong, version bi don dep nham, hoac trang deploy bang ban plugin cu chua co recipe) — tra
	 * ve 404 THAT (qua co che $wp_query->set_404() + template 404 CUA CHINH THEME DANG ACTIVE) thay
	 * vi de bootstrap-renderer.php tu ve 1 trang 200 rong voi vai chu "khong kha dung" — cong cu tim
	 * kiem/giam sat can biet day la loi that, khong phai 1 trang that su rong (bug that da gap va sua).
	 */
	public static function maybe_override_template( $template ) {
		if ( is_admin() || ! is_page() ) {
			return $template;
		}
		$post = get_queried_object();
		if ( ! ( $post instanceof \WP_Post ) ) {
			return $template;
		}
		if ( '1' !== get_post_meta( $post->ID, '_wpds_managed', true ) ) {
			return $template;
		}
		if ( ! self::resolve_render_file( $post->ID ) ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			return get_404_template();
		}
		return WPDS_PLUGIN_DIR . 'includes/render/bootstrap-renderer.php';
	}

	/**
	 * Duong dan tuyet doi toi file recipe (page.json) dang duoc trang $post_id hien thi — null neu
	 * thieu du lieu (_wpds_page_key/_wpds_render_version rong), thu muc khong con tren dia (vd bi
	 * Version_Manager::cleanup_old_versions() don dep) hoac file khong hop le. Trang deploy bang ban
	 * plugin cu (chi co file .php, khong co page.json) cung tra null: plugin khong bao gio chay lai
	 * file .php do — can deploy lai trang.
	 */
	public static function resolve_render_file( $post_id ) {
		$page_key = get_post_meta( $post_id, '_wpds_page_key', true );
		$version  = get_post_meta( $post_id, '_wpds_render_version', true );
		if ( $page_key === '' || $version === '' ) {
			return null;
		}
		$paths = Version_Manager::version_dir_paths( $page_key, $version );
		return null !== Page_Recipe::load( $paths['render'] ) ? Page_Recipe::path( $paths['render'] ) : null;
	}

	/**
	 * Enqueue THAT (wp_enqueue_style()/wp_enqueue_script() chuan cua WP, khong tu in the <link>/
	 * <script> tay) — de cac plugin khac loc style_loader_tag/script_loader_tag (defer/async/SRI...)
	 * van hoat dong dung nhu voi bat ky asset nao khac cua site.
	 */
	public static function enqueue_page_assets() {
		$post_id = self::managed_post_id();
		if ( ! $post_id ) {
			return;
		}

		// CSS chung cho cac shortcode dong (Shortcode_Engine) — 1 file tinh CUA CHINH PLUGIN.
		wp_enqueue_style( 'wpds-shortcodes', WPDS_PLUGIN_URL . 'assets/css/shortcodes.css', array(), WPDS_VERSION );

		// Script tinh, CO DINH (khong doi noi dung theo trang) xu ly "Ẩn khối + chèn shortcode".
		wp_enqueue_script( 'wpds-block-replace', WPDS_PLUGIN_URL . 'assets/js/wpds-block-replace.js', array(), WPDS_VERSION, true );

		// Slider/Carousel THAT cho [wpds_woocommerce].
		wp_enqueue_script( 'wpds-wc-carousel', WPDS_PLUGIN_URL . 'assets/js/wpds-wc-carousel.js', array(), WPDS_VERSION, true );

		self::print_hidden_blocks_css( $post_id );
	}

	/**
	 * "Ẩn cả khối" (chan re: chinh sua qua tab "Sửa" -> "Chọn khối") — thay vi sua file .php da compile
	 * (rui ro cao, tung bi loai vi ly do do), chi CHEN THEM 1 rule display:none qua wp_add_inline_style()
	 * gan vao handle 'wpds-shortcodes' da enqueue o tren. WordPress tu in no trong wp_head() qua
	 * wp_print_styles() — dung HET cho MOI trang da deploy tu truoc lan sau nay, khong can deploy lai,
	 * khong dung toi Render_Compiler.
	 *
	 * selector luu trong Field_REST_Controller::HIDDEN_BLOCKS_META da duoc loc qua
	 * is_valid_hidden_block_selector() ngay trong hidden_blocks() — o day KHONG tin lai lan nua, van
	 * chi noi CHINH XAC những gi ham do da xac nhan hop dinh dang, khong tu ghep chuoi nao khac.
	 *
	 * Nhung ban ghi CO kem 'replace_shortcode' thi dang ky them 1 callback wp_footer de in
	 * <template>/chay shortcode — xem print_block_replace_templates(). Dang ky o day (wp_enqueue_scripts,
	 * chay TRUOC wp_footer trong 1 request) de kip mac vao truoc khi WordPress in wp_footer().
	 */
	private static function print_hidden_blocks_css( $post_id ) {
		if ( ! class_exists( __NAMESPACE__ . '\\Field_REST_Controller' ) ) {
			return;
		}
		$blocks = Field_REST_Controller::hidden_blocks( $post_id );
		if ( empty( $blocks ) ) {
			return;
		}
		$css = '';
		$with_replacement = array();
		foreach ( $blocks as $entry ) {
			if ( ! Field_REST_Controller::is_valid_hidden_block_selector( $entry['selector'] ) ) {
				continue; // phong thu 2 lop — xem docblock ham nay.
			}
			$css .= $entry['selector'] . '{display:none !important;}';
			if ( ! empty( $entry['replace_shortcode'] ) ) {
				$with_replacement[] = $entry;
			}
		}
		if ( $css !== '' ) {
			wp_add_inline_style( 'wpds-shortcodes', $css );
		}
		if ( ! empty( $with_replacement ) ) {
			add_action( 'wp_footer', function () use ( $with_replacement ) {
				self::print_block_replace_templates( $with_replacement );
			} );
		}
	}

	/**
	 * In HTML that su (KHONG phai chi CSS an) cho cac khoi "Ẩn khối + chèn shortcode" — day la duong
	 * DUY NHAT trong ca plugin cho phep NOI DUNG MOI (khong chi doi gia tri field co san) xuat hien
	 * tren 1 trang da deploy ma khong can deploy lai.
	 *
	 * CO Y KHONG in HTML da render THANG vao vi tri can thay (can DOM that de lam vay, ma PHP o day
	 * khong co) — thay vao do in vao 1 the <template> RIENG (browser parse binh thuong nhu HTML,
	 * KHONG can thoat chuoi JS) kem thuoc tinh data-target=selector (esc_attr() chuan), roi
	 * assets/js/wpds-block-replace.js (script TINH, KHONG chua du lieu dong nao) tu doc va chen dung
	 * cho bang insertAdjacentHTML() sau khi trang tai xong. Cach nay tranh HOAN TOAN loai loi "nhet
	 * chuoi dong vao trong the <script>" (can thoat </script>, de sai la XSS ngay) — o day khong co
	 * chuoi JS dong nao het, chi co markup HTML thong thuong + 1 thuoc tinh HTML da esc_attr().
	 *
	 * $entries da duoc loc qua is_valid_hidden_block_selector() (trong hidden_blocks()) truoc khi toi
	 * day, nhung 'replace_shortcode' van duoc kiem LAI lan nua o day (phong thu 2 lop, cung nguyen tac
	 * voi selector) truoc khi chay do_shortcode_tag().
	 */
	private static function print_block_replace_templates( array $entries ) {
		if ( ! class_exists( __NAMESPACE__ . '\\Shortcode_Engine' ) || ! class_exists( __NAMESPACE__ . '\\Field_REST_Controller' ) ) {
			return;
		}
		$tags = Shortcode_Engine::WHITELIST_IN_FIELD;
		if ( empty( $tags ) ) {
			return;
		}
		foreach ( $entries as $entry ) {
			if ( empty( $entry['selector'] ) || ! Field_REST_Controller::is_valid_hidden_block_selector( $entry['selector'] ) ) {
				continue;
			}
			if ( empty( $entry['replace_shortcode'] ) || ! Field_REST_Controller::is_valid_replace_shortcode( $entry['replace_shortcode'] ) ) {
				continue;
			}
			// Dung CHINH ky thuat wpds_render_rich() da dung (khong goi do_shortcode() tran): chi khop
			// dung cac tag trong whitelist, khong dung bien global $shortcode_tags cua WP.
			$html = preg_replace_callback( '/' . get_shortcode_regex( $tags ) . '/', 'do_shortcode_tag', $entry['replace_shortcode'] );
			if ( ! is_string( $html ) || trim( $html ) === '' ) {
				continue; // shortcode tra rong (vd WooCommerce chua cai) — khong in the rong vo nghia.
			}
			// Phong thu THEM (WooCommerce/WP core da tu esc_html() moi noi dung nguoi dung qua template
			// chuan cua no — day la lop thu 2): trung hoa "</template" thanh thuc the HTML vo hai, de
			// phong truong hop hiem 1 chuoi chua duoc thoat dung cach lam dong som the <template>.
			$html = str_ireplace( '</template', '&lt;/template', $html );
			echo '<template class="wpds-block-replace" data-target="' . esc_attr( $entry['selector'] ) . '">'
				. wp_kses( $html, Html_Allowlist::shortcode_output_tags(), wp_allowed_protocols() )
				. "</template>\n";
		}
	}

	/**
	 * Twenty Twenty-Five (va WP core noi chung voi block theme) tu in CSS nen (wp-block-library,
	 * global-styles...) qua wp_head() BAT KE theme co chu dong lam gi hay khong — khong dequeue se
	 * lam trang landing khong con "y het file .html goc" nhu da chot voi nguoi dung (CSS nen cua
	 * theme/WP core de len tren thiet ke goc). Danh sach loc qua filter de tinh chinh sau ma khong
	 * can sua code.
	 */
	public static function dequeue_conflicting_styles() {
		if ( ! self::managed_post_id() ) {
			return;
		}
		$handles = apply_filters( 'wpds_render_dequeue_handles', array(
			'wp-block-library',
			'wp-block-library-theme',
			'classic-theme-styles',
			'global-styles',
			get_stylesheet(),
		) );
		foreach ( (array) $handles as $handle ) {
			wp_dequeue_style( $handle );
		}
	}

	/** ID cua trang dang xem NEU la trang do plugin quan ly, khong thi 0. */
	private static function managed_post_id() {
		if ( ! is_page() ) {
			return 0;
		}
		$post_id = get_queried_object_id();
		if ( ! $post_id || '1' !== get_post_meta( $post_id, '_wpds_managed', true ) ) {
			return 0;
		}
		return $post_id;
	}
}
