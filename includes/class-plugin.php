<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Orchestrator chinh: dang ky menu admin, xu ly submit cua man Import (upload+validate) va
 * nut Deploy (goi Deploy_Engine). Khong chua logic nghiep vu — chi noi ket cac class khac.
 */
class Plugin {

	private static $instance;

	/** Ket qua import gan nhat trong request nay (de Admin_Pages hien thi ngay sau khi nop form). */
	public $last_import_result;

	/** Ket qua deploy gan nhat trong request nay. */
	public $last_deploy_result;

	public static function instance() {
		if ( ! self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_post_wpds_import_html', array( $this, 'handle_import_html_submit' ) );
		add_action( 'admin_post_wpds_deploy', array( $this, 'handle_deploy_submit' ) );
		// Deploy Center buoc 6 "Xem truoc" (Phase 2) — CHI doc lai file da co san trong extract_dir
		// cua CHINH import dang cho deploy trong transient cua dung nguoi dang nhap, khong dung/sua
		// gi cua Html_Import_Engine/Deploy_Engine. Khong dang ky ban "_nopriv_" — tinh nang noi bo,
		// bat buoc dang nhap (current_user_can() kiem tra ngay dau ham).
		add_action( 'admin_post_wpds_preview_import', array( $this, 'handle_preview_import' ) );
		add_action( 'admin_post_wpds_rollback', array( $this, 'handle_rollback_submit' ) );
		add_action( 'admin_post_wpds_delete_version', array( $this, 'handle_delete_version_submit' ) );
		add_action( 'admin_post_wpds_bulk_delete_history', array( $this, 'handle_bulk_delete_history_submit' ) );
		// Website Diff (Phase 4, Project Detail > History) — CHI DOC, xem handle_diff_versions().
		add_action( 'admin_post_wpds_diff_versions', array( $this, 'handle_diff_versions' ) );
		add_action( 'admin_post_wpds_enable_block_editing', array( $this, 'handle_enable_block_editing_submit' ) );
		add_action( 'admin_notices', array( $this, 'maybe_show_block_editing_notice' ) );
		// admin_post_wpds_save_settings/handle_save_settings_submit() DA BO 09-2026 cung luc go bo
		// hoan toan trang Settings (theo yeu cau truc tiep) — form duy nhat tung POST toi action nay
		// khong con ton tai.
		// Live Canvas (chang A) — REST doc/ghi field noi dung cua 1 trang da deploy, cung namespace
		// 'wpds/v1' nhung phan quyen theo TUNG BAI (edit_page) chu khong phai manage_options chung,
		// xem Field_REST_Controller::permission().
		add_action( 'rest_api_init', array( 'WPDS\\Field_REST_Controller', 'register_routes' ) );
		// Nut "Tải source" di duong admin-post (tra file .zip).
		add_action( 'admin_post_wpds_download_source', array( $this, 'handle_download_source_submit' ) );
		add_action( 'admin_post_wpds_export_history', array( $this, 'handle_export_history_submit' ) );
		// Dam bao LUON co vi tri menu 'primary' de nguoi dung vao duoc Giao diện → Menu ma tao menu
		// (WordPress an man hinh do khi theme dang active khong dang ky vi tri nao) — xem
		// Site_Menu_Builder::maybe_register_location().
		Site_Menu_Builder::init();
		add_action( 'admin_post_wpds_save_settings', array( $this, 'handle_save_settings_submit' ) );
		add_action( 'admin_post_wpds_cleanup_imports', array( $this, 'handle_cleanup_imports_submit' ) );
		// The "Tài liệu hướng dẫn" (Settings) — 08-2026, ban dau la upload 1 file .html tinh (theo yeu
		// cau truc tiep "thêm 1 ô là tài liệu hướng dẫn để sau tôi viết tài liệu bằng file .html chèn
		// vào"), SAU DO don gian hoa lai (van 08-2026, theo yeu cau truc tiep "ở đây chỉ là cái nút xem
		// tài liệu hướng dẫn thôi, tôi chèn link tài liệu sau á") — bo han co che upload file, thay
		// bang 1 O NHAP LINK (option 'wpds_docs_url') + nut "Xem tài liệu hướng dẫn" mo link do trong
		// tab moi. handle_upload_docs_submit()/handle_delete_docs_submit() (file-based, cu) DA XOA —
		// xem handle_save_docs_url_submit() (link-based, moi).
		add_action( 'admin_post_wpds_save_docs_url', array( $this, 'handle_save_docs_url_submit' ) );
		// 09-2026, theo phan hoi truc tiep kem anh chup "thấy xóa vĩnh viễn -> này xóa phải đưa vào
		// thùng rác chứ" — nut "Xoá" cua the Projects (luoi Projects, KHAC voi vong doi 1-TRANG o tab
		// Pages ngay ben duoi) truoc day goi thang handle_delete_project_submit() = xoa han ngay lap
		// tuc, bo qua hoan toan Thung rac (dù pill "Thùng rác" da hien san tren cung 1 man hinh). Doi
		// thanh 2 buoc giong het vong doi 1 trang: wpds_trash_project (Chuyen vao Thung rac, khong don
		// gi) -> wpds_untrash_project (Khoi phuc) -> wpds_delete_project (Xoa vinh vien, gio BAT BUOC
		// project dang o Thung rac — xem guard moi them trong handle_delete_project_submit()). Redirect
		// VE LAI wpds-projects (khac vong doi 1-trang redirect ve Project Detail) de giu dung man dang
		// xem, vi day la thao tac tren THE trong luoi Projects.
		add_action( 'admin_post_wpds_trash_project', array( $this, 'handle_trash_project_submit' ) );
		add_action( 'admin_post_wpds_untrash_project', array( $this, 'handle_untrash_project_submit' ) );
		add_action( 'admin_post_wpds_delete_project', array( $this, 'handle_delete_project_submit' ) );
		// Vong doi 1 TRANG trong du an (man Chi tiet dự án > tab Pages): Thung rac -> Khoi phuc ->
		// Xoa vinh vien. 2 buoc giong WordPress, va buoc xoa han BAT BUOC trang phai dang o Thung rac —
		// chan o phia SERVER chu khong chi giau nut.
		add_action( 'admin_post_wpds_trash_page', array( $this, 'handle_trash_page_submit' ) );
		add_action( 'admin_post_wpds_untrash_page', array( $this, 'handle_untrash_page_submit' ) );
		add_action( 'admin_post_wpds_delete_page', array( $this, 'handle_delete_page_submit' ) );

		// Form CONG KHAI (khach vang lai, xem class-form-handler.php) — CAN ban "_nopriv_" vi day
		// la 2 action DUY NHAT trong plugin nay khong yeu cau dang nhap.
		add_action( 'admin_post_wpds_contact_submit', array( 'WPDS\\Form_Handler', 'handle_contact_submit' ) );
		add_action( 'admin_post_nopriv_wpds_contact_submit', array( 'WPDS\\Form_Handler', 'handle_contact_submit' ) );
		add_action( 'admin_post_wpds_newsletter_submit', array( 'WPDS\\Form_Handler', 'handle_newsletter_submit' ) );
		add_action( 'admin_post_nopriv_wpds_newsletter_submit', array( 'WPDS\\Form_Handler', 'handle_newsletter_submit' ) );

		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		// Workspace Shell (V3.0) — chi gan class body tren dung man hinh wpds-*, xem
		// Workspace_Shell::filter_body_class(). KHONG dung tren man Edit Page (post.php).
		add_filter( 'admin_body_class', array( 'WPDS\\Workspace_Shell', 'filter_body_class' ) );
		// Anh thu nho project (Admin_Pages::render_project_card()) nhung 1 <iframe> LIVE toi permalink
		// that — admin dang xem Projects grid van dang dang nhap NEN trang do se tu hien admin bar cua
		// WordPress (thanh den quen thuoc), lot ca vao trong khung thu nho rat xau. Iframe gan
		// ?wpds_thumb=1 vao src, filter nay AN admin bar CHI khi co co do — xem trang that (khong qua
		// iframe thu nho) khong bi anh huong gi.
		add_filter( 'show_admin_bar', array( $this, 'maybe_hide_admin_bar_for_thumbnail' ) );

		Meta_Boxes::init();
		// Live Canvas — phia front-end: nap cau noi vao trang that khi co ?wpds_editor=1 va nguoi
		// xem co quyen sua bai do. Khach vang lai khong bao gio tai them file nao, xem Live_Canvas.
		Live_Canvas::init();
		Shortcode_Engine::init();

		// Render trang do plugin quan ly DOC LAP theme dang active — xem class-front-renderer.php.
		// Luon dang ky (khong dieu kien gi) vi trai voi cac class tren, Front_Renderer phai hoat
		// dong tren MOI request front-end, khong chi khi dang o man hinh admin cua plugin.
		Front_Renderer::init();

		// 08-2026, theo yeu cau truc tiep "refactor toàn bộ project sang hệ thống i18n" — plugin nay
		// KHONG host tren wp.org (WordPress chi TU DONG load .mo cho plugin tren wp.org tu ban 4.6),
		// nen PHAI tu goi load_plugin_textdomain() de co co che nap file dich sau nay — xem
		// load_textdomain() va docs/i18n.md.
		add_action( 'init', array( $this, 'load_textdomain' ) );
	}

	/**
	 * Nap file dich (.mo) cho text domain 'html-deploy-studio' tu thu muc languages/ (Domain Path da
	 * khai bao san trong docblock html-deploy-studio.php). CHUOI NGUON trong code la TIENG VIET (vd
	 * __( 'Hoạt động gần đây', 'html-deploy-studio' )) — nen khi CHUA co file .mo nao (dung dau tien,
	 * hoac locale hien tai la vi_VN), WordPress i18n TU DONG tra ve dung chuoi nguon = TIENG VIET,
	 * khong can lam gi them (day chinh la co che FALLBACK ve VI theo dung yeu cau — khong bao gio hien
	 * ra key rong/undefined). De them tieng Anh sau nay: dich toan bo chuoi nguon (.pot → .po → .mo,
	 * cong cu vd Poedit/WP-CLI `wp i18n make-mo`), dat file tai languages/html-deploy-studio-en_US.mo —
	 * KHONG can sua bat ky dong code nao khac. Xem docs/i18n.md.
	 */
	public function load_textdomain() {
		// Plugin Check canh bao load_plugin_textdomain() "discouraged" vi WordPress.org TU DONG nap
		// ban dich cho plugin da duoc host — NHUNG co che tu dong do chi ap dung cho file .mo TAI VE
		// tu translate.wordpress.org (GlotPress) vao wp-content/languages/plugins/, KHONG doc thu muc
		// /languages RIENG cua chinh plugin. Plugin nay dung CHUOI NGUON la TIENG VIET (khong phai
		// tieng Anh nhu quy uoc thong thuong cua WordPress.org) va da tu bien dich san ban tieng Anh
		// (languages/html-deploy-studio-en_US.mo, xem docs/i18n.md) — bat buoc phai goi ham nay de
		// nap DUNG file .mo tu chinh plugin, neu khong ban dich tieng Anh se khong bao gio duoc nap.
		load_plugin_textdomain( 'html-deploy-studio', false, dirname( plugin_basename( WPDS_PLUGIN_FILE ) ) . '/languages' ); // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- xem ghi chu tren.
	}

	/**
	 * Menu cua plugin (Dashboard/Deploy Center/Projects/Deploy History/Settings, xem
	 * Workspace_Shell::nav_items() — day la nguon HIEN THI cua sidebar tu ve; danh sach
	 * add_submenu_page duoi day dang ky route/quyen han/screen id voi WordPress core, native
	 * #adminmenumain bi an qua CSS tren man wpds-* — xem workspace-shell.css). Ten hien thi o day
	 * (page_title) khop Workspace_Shell::nav_items() de <title> tab trinh duyet va cong cu doc man hinh
	 * khong lech ten voi giao dien that.
	 */
	public function register_menu() {
		add_menu_page(
			'HTML Deploy Studio',
			'HTML Deploy Studio',
			'manage_options',
			'wpds-dashboard',
			array( 'WPDS\\Admin_Pages', 'render_dashboard' ),
			'dashicons-cloud-upload',
			80
		);
		add_submenu_page( 'wpds-dashboard', __( 'Tổng quan', 'html-deploy-studio' ), __( 'Tổng quan', 'html-deploy-studio' ), 'manage_options', 'wpds-dashboard', array( 'WPDS\\Admin_Pages', 'render_dashboard' ) );
		add_submenu_page( 'wpds-dashboard', __( 'Trung tâm triển khai', 'html-deploy-studio' ), __( 'Trung tâm triển khai', 'html-deploy-studio' ), 'manage_options', 'wpds-wizard', array( 'WPDS\\Admin_Pages', 'render_deploy_wizard' ) );
		add_submenu_page( 'wpds-dashboard', __( 'Dự án', 'html-deploy-studio' ), __( 'Dự án', 'html-deploy-studio' ), 'manage_options', 'wpds-projects', array( 'WPDS\\Admin_Pages', 'render_projects' ) );
		// Chi tiet 1 Project (Phase 4) — KHONG hien trong sidebar (null parent), chi vao duoc qua
		// link "Chi tiết →" tren Projects grid, cung tinh than voi "Layouts" cu truoc Phase 3.
		$detail_hook = add_submenu_page( null, 'Chi tiết Project', 'Chi tiết Project', 'manage_options', 'wpds-project-detail', array( 'WPDS\\Project_Detail', 'render' ) );
		// Submenu "an" (parent = null) KHONG co dong nao trong $submenu, nen get_admin_page_title()
		// duyet het ma khong tim ra tieu de -> bien toan cuc $title giu nguyen null -> wp-admin/
		// admin-header.php dong 41 goi strip_tags( null ) va PHP 8.1+ in "Deprecated: ..." ngay tren
		// dau man hinh. Dat thang $title o hook load-{$hook} — hook nay chay TRUOC khi admin.php
		// include admin-header.php, nen vua het canh bao vua co tieu de tab trinh duyet tu te.
		if ( $detail_hook ) {
			add_action( 'load-' . $detail_hook, static function () {
				$GLOBALS['title'] = 'Chi tiết Project';
			} );
		}
		add_submenu_page( 'wpds-dashboard', __( 'Lịch sử triển khai', 'html-deploy-studio' ), __( 'Lịch sử triển khai', 'html-deploy-studio' ), 'manage_options', 'wpds-history', array( 'WPDS\\Admin_Pages', 'render_deploy_history' ) );
		// 'wpds-settings' (Admin_Pages::render_settings()) DA GO BO HOAN TOAN 09-2026, roi THEM LAI
		// 08-2026 (theo yeu cau truc tiep "Thêm lại mục setting nhé") — ban moi CHI 4 the don gian
		// (backup/newsletter/canh bao WP_DEBUG/don file tam), khong phai 8 tab nhu ban cu.
		add_submenu_page( 'wpds-dashboard', __( 'Cài đặt', 'html-deploy-studio' ), __( 'Cài đặt', 'html-deploy-studio' ), 'manage_options', 'wpds-settings', array( 'WPDS\\Admin_Pages', 'render_settings' ) );
	}

	public function enqueue_admin_assets( $hook ) {
		// Hop thoai Xac nhan — cap file DUY NHAT cua plugin duoc nap o MOI trang wp-admin (khong
		// gioi han theo $hook nhu khoi duoi). Ly do: 4 banner admin_notices (maybe_show_*_notice())
		// in ra o bat ky trang admin nao va deu co nut can xac nhan; neu chi nap trong man hinh WPDS
		// thi nhung nut do se mat hop xac nhan. Cap file nay tu du, khong phu thuoc design-tokens/
		// components.css hay wpds-ui.js (xem ghi chu dau 2 file).
		wp_enqueue_style( 'wpds-confirm', WPDS_PLUGIN_URL . 'assets/css/wpds-confirm.css', array(), WPDS_VERSION );
		wp_enqueue_script( 'wpds-confirm', WPDS_PLUGIN_URL . 'assets/js/wpds-confirm.js', array(), WPDS_VERSION, true );

		if ( strpos( $hook, 'wpds-' ) !== false ) {
			// 08-2026, theo yeu cau truc tiep chuan hoa font "Inter" cho TOAN BO giao dien admin WPDS —
			// CHI 4 weight thuc su dung toi (400/500/600/700, khop dung font-weight duoc dung trong
			// CSS — regular/medium/semibold/bold), khong nap thua weight gay cham. display=swap de
			// tranh FOIT (chu an truoc khi font tai xong). Enqueue truoc tien, dung lam dependency cua
			// wpds-design-tokens de dam bao thu tu tai (du font-family chi thuc su duoc AP DUNG boi
			// design-tokens.css/workspace-shell.css, khong phai boi chinh link nay).
			//
			// 09-2026, theo yeu cau truc tiep sau khi ra soat lai truoc khi nop WordPress.org
			// (Guideline 7 — khong goi tai nguyen tu server ngoai, ke ca chi chay trong wp-admin): DOI
			// tu goi thang fonts.googleapis.com sang tu host — assets/css/inter-font.css khai bao lai
			// DUNG cac @font-face (3 subset vietnamese/latin-ext/latin, du cho giao dien Viet + Anh) tro
			// toi file .woff2 tai san trong assets/fonts/inter/, khong con request nao ra ngoai server
			// cua site nua.
			wp_enqueue_style( 'wpds-font-inter', WPDS_PLUGIN_URL . 'assets/css/inter-font.css', array(), WPDS_VERSION );

			// Workspace Shell (V3.0) — tokens truoc, components/shell sau (thu tu phu thuoc CSS var).
			// Van giu admin.css CU nguyen ven, enqueue SAU 3 file token/component/shell de admin.css
			// tiep tuc thang the ("wpds-wrap …" scoped) — khong sua lai gi ben trong admin.css.
			wp_enqueue_style( 'wpds-design-tokens', WPDS_PLUGIN_URL . 'assets/css/design-tokens.css', array( 'wpds-font-inter' ), WPDS_VERSION );
			wp_enqueue_style( 'wpds-components', WPDS_PLUGIN_URL . 'assets/css/components.css', array( 'wpds-design-tokens' ), WPDS_VERSION );
			wp_enqueue_style( 'wpds-workspace-shell', WPDS_PLUGIN_URL . 'assets/css/workspace-shell.css', array( 'wpds-components' ), WPDS_VERSION );
			wp_enqueue_style( 'wpds-admin', WPDS_PLUGIN_URL . 'assets/css/admin.css', array( 'wpds-workspace-shell' ), WPDS_VERSION );

			// Dat data-theme (sang/toi, luu localStorage) len <html> TRUOC khi ve giao dien, tranh nhay
			// mau — truoc la <script> tay dau Workspace_Shell::render_open(), gio la handle rong in
			// trong <head> (in_footer=false) nen con chay som hon.
			wp_register_script( 'wpds-theme-init', '', array(), WPDS_VERSION, false );
			wp_enqueue_script( 'wpds-theme-init' );
			wp_add_inline_script( 'wpds-theme-init', "try{document.documentElement.setAttribute('data-theme', window.localStorage.getItem('wpds-theme') || '');}catch(e){}" );

			// wpds-ui.js dinh nghia window.wpdsToast()/WPDS_UI truoc — cac script sau (shell/command
			// palette) va cac <script> Admin_Pages tu in giua trang (vd Admin_Pages::notice()) deu
			// goi toi cac ham nay; ban than wpds-ui.js tu hang doi (__wpdsToastQueue) neu bi goi truoc
			// khi DOM san sang, nen thu tu load trong <head>/footer khong lam sai lech ket qua.
			wp_enqueue_script( 'wpds-ui', WPDS_PLUGIN_URL . 'assets/js/wpds-ui.js', array(), WPDS_VERSION, true );
			wp_enqueue_script( 'wpds-shell', WPDS_PLUGIN_URL . 'assets/js/wpds-shell.js', array( 'wpds-ui' ), WPDS_VERSION, true );
			wp_enqueue_script( 'wpds-command-palette', WPDS_PLUGIN_URL . 'assets/js/wpds-command-palette.js', array( 'wpds-ui' ), WPDS_VERSION, true );
			wp_localize_script( 'wpds-command-palette', 'wpdsCommandData', array( 'commands' => Workspace_Shell::get_command_list() ) );

			// Live Canvas (chang B) — CHI can tren man Chi tiet Project (noi co tab "Pages" chua
			// iframe canvas).
			if ( strpos( $hook, 'wpds-project-detail' ) !== false ) {
				// wp_enqueue_media(): nap khung Thu vien Media cua WP de field kieu anh mo duoc bang
				// wp.media (xem wpds-canvas-editor.js). Ham nay chi ton tai/co tac dung trong admin va
				// KHONG duoc goi som hon admin_enqueue_scripts.
				wp_enqueue_media();

				// Lo i (bus) truoc, 2 module sau — ca 2 deu khai bao phu thuoc 'wpds-live-canvas' nen
				// WordPress tu xep dung thu tu; chung cung tu cho su kien 'wpds-canvas-ready' nen kem
				// thu tu cung khong vo, khai bao dependency chi de khong phai dua vao may rui do.
				// (AI Copilot da bi go bo hoan toan 09-2026 — wpds-ai-panel.js/wpds-ai-models.js/
				// AI_REST_Controller/AI_Settings/... KHONG con nua. wpdsAiData{root,nonce} — nonce REST
				// wp_rest CHUAN cua WP core, tung localize tren handle 'wpds-ai-panel' — nay chuyen sang
				// gan THANG tren 'wpds-live-canvas', vi day moi la noi DUY NHAT con doc no (goi
				// Field_REST_Controller, khong lien quan AI). Giu nguyen ten global wpdsAiData de khong
				// phai sua wpds-live-canvas.js/wpds-ai-history.js dang doc dung ten nay.)
				wp_enqueue_script( 'wpds-live-canvas', WPDS_PLUGIN_URL . 'assets/js/wpds-live-canvas.js', array( 'wpds-ui' ), WPDS_VERSION, true );
				wp_localize_script( 'wpds-live-canvas', 'wpdsAiData', array(
					'root'  => esc_url_raw( rest_url( Field_REST_Controller::NAMESPACE_ . '/' ) ),
					'nonce' => wp_create_nonce( 'wp_rest' ),
				) );
				wp_enqueue_script( 'wpds-canvas-editor', WPDS_PLUGIN_URL . 'assets/js/wpds-canvas-editor.js', array( 'wpds-live-canvas' ), WPDS_VERSION, true );
				// URL anh 1x1 trong suot — "Xoá khối" dung lam gia tri "rong" cho field kieu image (xem
				// ghi chu tai applyBlockAction() trong wpds-canvas-editor.js: khong dung duoc chuoi rong
				// that su, vi wpds_get_field() coi '' la "chua sua" va tu roi ve gia tri GOC luc deploy).
				wp_localize_script( 'wpds-canvas-editor', 'wpdsCanvasEditorData', array(
					'blankImageUrl' => WPDS_PLUGIN_URL . 'assets/img/wpds-blank.png',
				) );
				wp_enqueue_script( 'wpds-ai-history', WPDS_PLUGIN_URL . 'assets/js/wpds-ai-history.js', array( 'wpds-live-canvas' ), WPDS_VERSION, true );
				// Tab "Tài nguyên": loc theo loai + phan trang + accordion sidebar (chi doc, khong sua file).
				wp_enqueue_script( 'wpds-assets', WPDS_PLUGIN_URL . 'assets/js/wpds-assets.js', array(), WPDS_VERSION, true );
				// 09-2026, redesign tab "Lịch sử" cua Project Detail (khac voi man Deploy History
				// list-table toan site — handle/file 'wpds-history' DA CO SAN cho man do, xem duoi —
				// nen dat handle/file RIENG 'wpds-project-history' de khong trung, tranh de doi mot
				// ghi de len file kia). Tim kiem/loc/sap xep CLIENT-SIDE tren dataset da server-render
				// + accordion sidebar "Hướng dẫn về lịch sử triển khai". Khong goi API/nonce gi
				// (Restore/Compare van la form/link That co san, file nay khong dung toi), chi can DOM
				// san sang.
				wp_enqueue_script( 'wpds-project-history', WPDS_PLUGIN_URL . 'assets/js/wpds-project-history.js', array(), WPDS_VERSION, true );
			}

			// Dropzone keo-tha + hien ten file da chon — CHI can tren dung man "Import HTML"
			// (xem assets/js/admin-import-html.js), khong tai thua tren Dashboard/Deploy Logs.
			if ( strpos( $hook, 'wpds-wizard' ) !== false ) {
				wp_enqueue_script( 'wpds-wizard', WPDS_PLUGIN_URL . 'assets/js/admin-import-html.js', array( 'jquery' ), WPDS_VERSION, true );
				// Stepper 6 buoc (Phase 2, xem Admin_Pages::render_deploy_wizard()) — vanilla, khong
				// phu thuoc jquery/wpds-wizard.js o tren, chi can DOM da co san tren dung man nay.
				wp_enqueue_script( 'wpds-deploy-wizard', WPDS_PLUGIN_URL . 'assets/js/wpds-deploy-wizard.js', array( 'wpds-ui' ), WPDS_VERSION, true );
			}
			// Filter pill + tim kiem tren Projects (thuan client-side, xem wpds-projects.js) — CHI can
			// tren dung man Projects.
			if ( strpos( $hook, 'wpds-projects' ) !== false ) {
				wp_enqueue_script( 'wpds-projects', WPDS_PLUGIN_URL . 'assets/js/wpds-projects.js', array( 'wpds-ui' ), WPDS_VERSION, true );
			}
			// Checkbox "chọn tất cả" + thanh hành động hàng loạt cua Deploy History (08-2026, theo yeu
			// cau truc tiep "cần thêm tính năng xóa, có thể chọn hàng loạt") — CHI can tren dung man nay.
			if ( strpos( $hook, 'wpds-history' ) !== false ) {
				wp_enqueue_script( 'wpds-history', WPDS_PLUGIN_URL . 'assets/js/wpds-history.js', array( 'wpds-ui' ), WPDS_VERSION, true );
			}
			return;
		}
	}

	/** Xem docblock o loi dang ky filter 'show_admin_bar' trong __construct(). Chi doc $_GET, khong ghi/doi trang thai gi — an toan khong can nonce. */
	public function maybe_hide_admin_bar_for_thumbnail( $show ) {
		// wpds_thumb=1: khung chup thumbnail. wpds_editor=1: khung Live Canvas trong tab Pages —
		// ca 2 deu la trang that duoc nhung trong 1 khung nho, admin bar chen vao chi lam lech bo
		// cuc va an mat phan dau trang.
		if ( isset( $_GET['wpds_thumb'] ) || Live_Canvas::is_editor_request() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- xem docblock ham: chi doc, khong ghi/doi trang thai gi.
			return false;
		}
		return $show;
	}

	/**
	 * Xu ly upload 1 file .html/.zip tu man Import HTML — luu ket qua (extract_dir + manifest tu
	 * sinh) vao 1 transient de man hinh sau nut "Deploy Now" doc lai, tranh upload lai file 2 lan
	 * cho 2 buoc validate/deploy.
	 */
	public function handle_import_html_submit() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Không có quyền.' );
		}
		check_admin_referer( 'wpds_import_html', 'wpds_import_html_nonce' );

		// 09-2026, theo bao loi truc tiep "nhấn nút phân tích không hoạt động" sau khi quay lại Bước 2:
		// khi nguoi dung quay lai Buoc 2 (KHONG doi file, chi muon xem/tiep tuc — xem UI "Đã tải lên
		// trước đó" o render_deploy_wizard()) roi bam lai "Tải lên & Phân tích", <input type="file">
		// KHONG con "required" (browser khong the tu dien lai file sau redirect) nen co the nop len
		// KHONG kem file that su. $_FILES['landing_html'] LUC DO VAN la 1 mang (khong "empty" theo PHP)
		// nhung 'error' = UPLOAD_ERR_NO_FILE — neu cu chay tiep se bi Html_Import_Engine tra ve loi
		// "Không nhận được file upload hợp lệ" va GHI ĐÈ transient hop le dang co bang 1 ket qua LOI,
		// dua nguoi dung ve Buoc 2 voi thong bao sai. Phat hien dung truong hop nay: khong file that su
		// gui len NHUNG van con transient hop le tu lan phan tich truoc — dung lai transient CU, khong
		// goi lai Html_Import_Engine, chi redirect qua nhu 1 lan "xac nhan lai" binh thuong.
		$raw_tmp_name = isset( $_FILES['landing_html']['tmp_name'] ) ? sanitize_text_field( wp_unslash( $_FILES['landing_html']['tmp_name'] ) ) : '';
		$wpds_no_new_file = $raw_tmp_name === '' || ! is_uploaded_file( $raw_tmp_name );
		if ( $wpds_no_new_file ) {
			$wpds_existing = get_transient( 'wpds_import_' . get_current_user_id() );
			if ( is_array( $wpds_existing ) && empty( $wpds_existing['errors'] ) && ! empty( $wpds_existing['manifest'] ) ) {
				$this->redirect_to( 'wpds-wizard', array( 'wpds_checked' => '1' ) );
			}
			$this->redirect_with_notice( 'wpds-wizard', 'error', 'Chưa chọn file .html/.zip.' );
		}

		// "set_as_front_page" (08-2026, theo yeu cau truc tiep "chọn vào mục số 4 Tuỳ chọn"): DA
		// CHUYEN sang doc o handle_deploy_submit() ('front_page_key', xem duoi) — cung 1 nguyen tac voi
		// deploy_options: quyet dinh can biet DAY DU danh sach trang (chi co sau khi phan tich xong)
		// thi doc o buoc Deploy Now, khong doc som o day. Html_Import_Engine::handle_upload() vi vay
		// LUON nhan $as_front_page=false — MOI trang deu vao voi template='page' mac dinh, trang nao
		// (neu co) thanh 'front-page' se do handle_deploy_submit() ghi de LEN TREN truoc khi deploy.
		$custom_title = isset( $_POST['custom_title'] ) ? sanitize_text_field( wp_unslash( $_POST['custom_title'] ) ) : '';

		// Bat buoc nhap tieu de du an (chan lai lan nua o server, phong khi JS bi bo qua) — ten la cach
		// duy nhat de phan biet cac du an trong danh sach. Xem them JS o wpds-deploy-wizard.js.
		if ( $custom_title === '' ) {
			$this->redirect_with_notice( 'wpds-wizard', 'error', 'Chưa nhập tiêu đề dự án — bắt buộc để phân biệt các dự án trong danh sách.' );
		}

		// Tinh nang mo rong (deploy_options/deploy_option_config) KHONG doc o buoc nay — checklist do
		// CHI hien duoc SAU khi kiem tra file (moi biet vung nao thuc su phat hien duoc), nen doc o
		// handle_deploy_submit() (buoc Deploy Now), xem duoi. Moi lan deploy deu la 'landing_page'; du
		// an nhieu trang duoc nhan dien theo so trang (Project_Grouper), khong can chon che do.
		$deploy_mode = 'landing_page';

		$uploaded_file = array(
			'name'     => isset( $_FILES['landing_html']['name'] ) ? sanitize_file_name( wp_unslash( $_FILES['landing_html']['name'] ) ) : '',
			'type'     => isset( $_FILES['landing_html']['type'] ) ? sanitize_mime_type( wp_unslash( $_FILES['landing_html']['type'] ) ) : '',
			'tmp_name' => $raw_tmp_name,
			'error'    => isset( $_FILES['landing_html']['error'] ) ? absint( $_FILES['landing_html']['error'] ) : 0,
			'size'     => isset( $_FILES['landing_html']['size'] ) ? absint( $_FILES['landing_html']['size'] ) : 0,
		);

		$engine = new Html_Import_Engine();
		$result = $engine->handle_upload( $uploaded_file, false, $custom_title );
		$result['deploy_mode'] = $deploy_mode;
		// Deploy vao 1 du an CO SAN (neu den tu Chi tiet dự án > tab Deploy). Luu vao transient
		// de buoc Deploy Now doc lai — KHONG tin lai $_POST o buoc do, vi form buoc 2 la form khac.
		$result['project_id'] = isset( $_POST['project_id'] ) ? Project_Registry::sanitize_id( sanitize_text_field( wp_unslash( $_POST['project_id'] ) ) ) : '';
		// 09-2026, theo bao loi truc tiep "khi tôi nhấn quay lại thì ... file cũ trước đó tự động nó xóa
		// đi": luu lai TEN + DUNG LUONG file goc nguoi dung vua chon — trinh duyet KHONG the tu dien lai
		// <input type="file"> sau 1 lan redirect (gioi han bao mat, khong phai bug JS) nen Buoc 2 (Tải
		// lên HTML) can tu doc lai 2 gia tri nay tu transient de HIEN THI LAI dung file dang duoc phan
		// tich, thay vi render trang nhu chua tung chon file nao (xem render_deploy_wizard()).
		$result['original_filename'] = $uploaded_file['name'];
		$result['original_size']     = $uploaded_file['size'];

		// 09-2026, theo bao loi truc tiep kem anh chup "đầy đủ các bước hợp lên đến bước deploy là
		// hiển thị lỗi... Không tìm thấy bản import hợp lệ để deploy": 30 phut la QUA NGAN cho luong
		// THAT (doc mo ta Bước 3, chinh Bước 4 Tùy chọn, xem lai Bước 5 Xem trước, doi quyet dinh
		// Website/Landing Page truoc khi bam Deploy Now) — nguoi dung bam Deploy Now SAU 30 phut ke
		// tu luc upload thi transient da het han, mat toan bo (ke ca $wpds_import_key moi sua o
		// wpds-deploy-wizard.js, khong con gi de khoi phuc). Tang len 2 gio — van la 1 con so huu
		// han hop ly (khong luu vinh vien du lieu tam tren server), nhung du rong cho 1 phien lam
		// viec binh thuong, giam han tan suat gap loi nay.
		set_transient( 'wpds_import_' . get_current_user_id(), $result, 2 * HOUR_IN_SECONDS );

		// Khong dung redirect_with_notice() o day nua — man Import HTML da tu hien khoi "Ket qua
		// kiem tra: Hop le/Khong hop le" ngay trong cot chinh (xem Admin_Pages::render_deploy_wizard()),
		// banner flash chung o dau trang chi lap lai y y het thong tin do va gay cam giac "nhay" khi
		// vua tai lai trang.
		//
		// 'wpds_checked=1' la co bao "VUA submit xong", chi de doc 1 LAN roi JS tu xoa khoi URL (xem
		// admin-import-html.js) — day la ly do render_deploy_wizard() KHONG duoc hien ket qua kiem tra
		// chi vi transient con ton tai (transient song toi 30 phut de handle_deploy_submit() con doc
		// lai duoc), ma phai kem theo co nay. Neu chi dua vao transient, F5 lai trang hoac bam lai
		// menu "Import HTML" nhieu phut sau se van hien y nguyen ket qua cu vi khong co gi phan biet
		// duoc "vua kiem tra xong" voi "chi dang mo lai trang" — day chinh la loi khach hang gap phai.
		$this->redirect_to( 'wpds-wizard', array( 'wpds_checked' => '1' ) );
	}

	public function handle_deploy_submit() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Không có quyền.' );
		}
		check_admin_referer( 'wpds_deploy', 'wpds_deploy_nonce' );

		$import = get_transient( 'wpds_import_' . get_current_user_id() );

		if ( empty( $import ) || empty( $import['success'] ) || empty( $import['manifest'] ) ) {
			// 09-2026, theo bao loi truc tiep "đầy đủ các bước hợp lên đến bước deploy là hiển thị
			// lỗi" — thong bao CU chi noi "không tìm thấy", khong giai thich VI SAO, gay hoang mang
			// nhu 1 loi ngau nhien. Nguyen nhan THAT SU thuong gap nhat: ban ghi tam (transient) chi
			// giu 2 gio ke tu luc tai file len (xem set_transient() o handle_import_html_submit())
			// — qua moc do la mat, du cac buoc truoc van hien thi binh thuong tren trinh duyet (chi
			// server moi biet han da het). Noi ro ly do giup nguoi dung hieu day la GIOI HAN THOI
			// GIAN binh thuong, khong phai loi he thong, va biet chinh xac phai lam gi tiep theo.
			$this->redirect_with_notice( 'wpds-wizard', 'error', 'Phiên làm việc đã hết hạn (bản phân tích chỉ được giữ tạm trong 2 giờ kể từ lúc tải file lên) hoặc chưa có file nào được phân tích — vui lòng tải file lên lại để tiếp tục.' );
		}

		// Tinh nang mo rong: doc TAI DAY (khong o handle_import_html_submit() nua) vi checklist chi
		// hien sau khi biet ket qua Placeholder Detection cua CHINH file nay (xem
		// Admin_Pages::render_deploy_wizard()). Phong ho THEM 1 lop (defense in depth): loai bat ky
		// option nao ma section type tuong ung KHONG THAT SU co trong manifest da luu trong
		// transient — khong tin thang raw $_POST co dung phan da render (form co the bi sua qua
		// devtools truoc khi submit).
		$deploy_options       = isset( $_POST['deploy_options'] ) && is_array( $_POST['deploy_options'] )
			? Deploy_Options::sanitize_selection( map_deep( wp_unslash( $_POST['deploy_options'] ), 'sanitize_text_field' ) )
			: array();
		$deploy_option_config = isset( $_POST['deploy_option_config'] ) && is_array( $_POST['deploy_option_config'] )
			? Deploy_Options::sanitize_config( map_deep( wp_unslash( $_POST['deploy_option_config'] ), 'sanitize_text_field' ) )
			: array();

		// swap_header/swap_footer (08-2026, theo yeu cau truc tiep "Mục bắt buộc cho chèn là Header
		// và Footer"): MIEN TRU khoi phong ho "type phai THAT SU co trong manifest" o duoi — khac moi
		// option "Chèn ..." con lai (bat buoc phai cat noi dung tu 1 vung That, KHONG chon duoc qua
		// checkbox neu khong detect, xem Admin_Pages::render_deploy_wizard()), swap_header/swap_footer
		// gio LUON chon duoc du co phat hien hay khong — khong detect thi Render_Compiler tu CHEN MOI
		// (xem generate_page_template()), khong doc gi tu 1 section co san ca nen khong can doi chieu
		// type o day. Phong ho "form bi sua qua devtools" van con nguyen cho MOI option khac.
		$manifest_section_types = wp_list_pluck( (array) $import['manifest']['sections'], 'type' );
		$deploy_options = array_values( array_filter( $deploy_options, function ( $opt_key ) use ( $manifest_section_types ) {
			if ( in_array( $opt_key, array( 'swap_header', 'swap_footer' ), true ) ) {
				return true;
			}
			$type_key = array_search( $opt_key, Deploy_Options::SECTION_TYPE_TO_OPTION, true );
			return $type_key !== false && in_array( $type_key, $manifest_section_types, true );
		} ) );

		// "front_page_key" (08-2026, theo yeu cau truc tiep "chọn vào mục số 4 Tuỳ chọn... show danh
		// sách ra để tích vào chọn trang chủ") — xem Admin_Pages::render_deploy_wizard() card "Trang
		// chủ website" o buoc 4, danh sach RADIO liet ke DAY DU cac trang tim duoc (thay cho checkbox
		// "Đặt trang này làm trang chủ" cu o buoc 1, CHI ap dung duoc cho 1 trang co dinh vi luc do
		// chua biet upload co bao nhieu trang). CHI ap dung khi KHONG them vao du an co san (du an do
		// da co trang chu roi, doi o day de nham thanh doi luon trang chu THAT cua site dang chay —
		// cung ly do UI an han card nay cho truong hop do, xem render_deploy_wizard()). Doi chieu THAT
		// SU voi source_key cua tung trang trong manifest (khong tin thang gia tri POST) — LUON chuan
		// hoa lai CA mang pages (khong chi khi co chon), dam bao dung LUON 1 phan tu la 'front-page'
		// (khop dung $front_page_key) hoac KHONG phan tu nao (front_page_key rong/khong khop trang
		// nao) — khong bao gio de sot 2 trang cung la front-page du du lieu dau vao the nao.
		if ( empty( $import['project_id'] ) ) {
			$front_page_key = isset( $_POST['front_page_key'] ) ? sanitize_text_field( wp_unslash( $_POST['front_page_key'] ) ) : '';
			foreach ( $import['manifest']['pages'] as &$wpds_page ) {
				$wpds_page['template'] = ( $front_page_key !== '' && $wpds_page['source_key'] === $front_page_key ) ? 'front-page' : 'page';
			}
			unset( $wpds_page );
		}

		$deploy_engine = new Deploy_Engine();
		$result        = $deploy_engine->deploy(
			$import['manifest'],
			$import['extract_dir'],
			get_current_user_id(),
			isset( $import['deploy_mode'] ) ? $import['deploy_mode'] : 'landing_page',
			$deploy_options,
			$deploy_option_config
		);

		delete_transient( 'wpds_import_' . get_current_user_id() );

		// Gan cac trang vua deploy vao du an dich. 2 truong hop:
		//  - Co project_id (them trang vao du an dang mo): dung dung ID do.
		//  - Khong co (deploy moi tu Deploy Center): cap 1 ID MOI, va TAT CA trang cua lan deploy nay
		//    dung chung — 1 manifest nhieu trang von la 1 website, khong phai N du an roi.
		$target_project_id = ! empty( $import['project_id'] ) ? Project_Registry::sanitize_id( $import['project_id'] ) : '';
		if ( $result['success'] && ! empty( $result['page_id_by_key'] ) ) {
			if ( $target_project_id === '' ) {
				$target_project_id = Project_Registry::generate_id();
			}
			foreach ( $result['page_id_by_key'] as $new_post_id ) {
				Project_Registry::assign( (int) $new_post_id, $target_project_id );
			}
		}

		if ( $result['success'] ) {
			// Den tu 1 du an co san thi tra nguoi dung VE DUNG du an do (ho dang o giua luong quan ly
			// du an, khong phai luong tao moi) — khong bat ho tu tim duong quay lai.
			if ( ! empty( $import['project_id'] ) ) {
				wp_safe_redirect( add_query_arg( array(
					'page'        => 'wpds-project-detail',
					'project_key' => $target_project_id,
					'tab'         => 'pages',
				), admin_url( 'admin.php' ) ) );
				exit;
			}
			// Khong con redirect ve 'wpds-dashboard' nua — o LAI dung man "Import HTML" va hien 1
			// popup xac nhan (xem #wpds-deploy-success-modal + assets/js/admin-import-html.js), tranh
			// buoc nguoi dung phai tu quay lai man Import de tiep tuc upload trang khac. Trang dau
			// tien deploy thanh cong (neu co) dinh kem san URL de nguoi dung bam xem ngay.
			$first_post_id = ! empty( $result['page_id_by_key'] ) ? reset( $result['page_id_by_key'] ) : 0;
			$view_url      = $first_post_id ? get_permalink( $first_post_id ) : '';
			$redirect_args = array(
				'page'                => 'wpds-wizard',
				'wpds_deploy_success' => '1',
				'wpds_deploy_id'      => (int) $result['deploy_id'],
				'wpds_deploy_ms'      => (int) $result['duration_ms'],
				// 09-2026, theo yeu cau redesign popup "Deploy thành công" (khung tom tat mau xanh
				// can SO TRANG/SO ANH/SO TINH NANG THAT, khong duoc bia) — $result['counts'] da co
				// san tu Deploy_Engine::deploy() (dem THAT tu $page_id_by_key/$image_count), count()
				// tren $deploy_options la DUNG so tinh nang nguoi dung THAT SU chon o Buoc 4 cho lan
				// deploy nay (bien nay da qua loc hop le o dau ham, xem tren).
				'wpds_deploy_pages'    => isset( $result['counts']['pages'] ) ? (int) $result['counts']['pages'] : 0,
				'wpds_deploy_images'   => isset( $result['counts']['images'] ) ? (int) $result['counts']['images'] : 0,
				'wpds_deploy_features' => count( $deploy_options ),
				// 09-2026, redesign popup theo DUNG anh mau Task 5 (dong checklist thu 3 "Header &
				// Footer đã được cấu hình") — THAT SU dua vao $deploy_options CUA LAN DEPLOY NAY co
				// chua 'swap_header'/'swap_footer' hay khong, khong phai luon bao "da cau hinh".
				'wpds_deploy_hf'       => ( in_array( 'swap_header', $deploy_options, true ) || in_array( 'swap_footer', $deploy_options, true ) ) ? '1' : '0',
			);
			if ( $view_url ) {
				$redirect_args['wpds_deploy_url'] = rawurlencode( $view_url );
			}
			wp_safe_redirect( add_query_arg( $redirect_args, admin_url( 'admin.php' ) ) );
			exit;
		}
		set_transient( 'wpds_deploy_error_' . get_current_user_id(), $result, MINUTE_IN_SECONDS );
		$this->redirect_with_notice( 'wpds-wizard', 'error', 'Deploy thất bại — xem chi tiết bên dưới.' );
	}

	/**
	 * Deploy Center bước 6 "Xem trước" (Phase 2) — phục vụ lại CHÍNH file HTML/asset đã có sẵn
	 * trong extract_dir của bản import đang chờ deploy trong transient CỦA ĐÚNG người đang đăng
	 * nhập — $extract_dir LUÔN lấy từ state phía server (transient), KHÔNG BAO GIỜ nhận đường dẫn
	 * tuỳ ý từ client. Client chỉ được chọn 1 file CON (?path=) NẰM TRONG đúng thư mục đó, qua
	 * kiểm tra path traversal (realpath() + so khớp tiền tố có dấu "/") và đuôi file allowlist
	 * DÙNG CHUNG với Html_Import_Engine::ASSET_EXT_MAP — không tự chế danh sách riêng có thể lệch.
	 * Đây là tính năng ĐỌC-LẠI THUẦN TUÝ, không ghi/sửa gì của Html_Import_Engine/Deploy_Engine.
	 */
	public function handle_preview_import() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Không có quyền.', '', array( 'response' => 403 ) );
		}
		$nonce = isset( $_GET['wpds_preview_nonce'] ) ? sanitize_text_field( wp_unslash( $_GET['wpds_preview_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'wpds_preview_import' ) ) {
			wp_die( 'Liên kết xem trước đã hết hạn — quay lại Deploy Center và kiểm tra lại file.', '', array( 'response' => 403 ) );
		}

		$import = get_transient( 'wpds_import_' . get_current_user_id() );
		if ( empty( $import ) || empty( $import['success'] ) || empty( $import['extract_dir'] ) || empty( $import['manifest'] ) ) {
			wp_die( 'Không tìm thấy bản xem trước — hãy tải file lên và kiểm tra lại.', '', array( 'response' => 404 ) );
		}
		$extract_dir = realpath( untrailingslashit( $import['extract_dir'] ) );
		if ( ! $extract_dir ) {
			wp_die( 'Thư mục xem trước không còn tồn tại — hãy tải file lên và kiểm tra lại.', '', array( 'response' => 404 ) );
		}

		$rel_path_raw = isset( $_GET['path'] ) ? sanitize_text_field( wp_unslash( $_GET['path'] ) ) : '';
		if ( ! is_string( $rel_path_raw ) || strpos( $rel_path_raw, "\0" ) !== false ) {
			wp_die( 'Đường dẫn xem trước không hợp lệ.', '', array( 'response' => 400 ) );
		}
		$rel_path = ltrim( $rel_path_raw, '/' );
		if ( $rel_path !== '' ) {
			$this->stream_preview_asset( $extract_dir, $rel_path, $nonce );
			exit;
		}

		$html_rel  = isset( $import['manifest']['pages'][0]['html_file'] ) ? $import['manifest']['pages'][0]['html_file'] : 'index.html';
		$html_file = realpath( trailingslashit( $extract_dir ) . $html_rel );
		if ( ! $html_file || strpos( $html_file, $extract_dir . '/' ) !== 0 || ! file_exists( $html_file ) ) {
			wp_die( 'Không đọc được file xem trước.', '', array( 'response' => 404 ) );
		}

		$raw  = file_get_contents( $html_file );
		$dom  = Html_Utils::load( $raw );
		$body_html = '';
		if ( $dom ) {
			$this->rewrite_preview_asset_urls( $dom, $nonce );
			$bodies = $dom->getElementsByTagName( 'body' );
			if ( $bodies->length > 0 ) {
				foreach ( $bodies->item( 0 )->childNodes as $child ) {
					$body_html .= $dom->saveHTML( $child );
				}
			}
		} else {
			$body_html = $raw;
		}

		while ( ob_get_level() > 0 ) {
			ob_end_clean();
		}

		nocache_headers();
		header( 'Content-Type: text/html; charset=UTF-8' );
		header( 'X-Robots-Tag: noindex' );
		header( 'X-Content-Type-Options: nosniff' );
		header( "Content-Security-Policy: script-src 'none';" );
		echo '<!doctype html><html><head><meta charset="utf-8"></head><body>' . wp_kses( $body_html, Html_Allowlist::tags(), wp_allowed_protocols() ) . '</body></html>';
		exit;
	}

	/** Viết lại src/href TƯƠNG ĐỐI (bỏ qua http(s)://, //, data:, #, mailto:, tel: — giữ nguyên) trỏ qua chính endpoint xem trước này, để ảnh/css/js trong iframe tải đúng thay vì vỡ layout. */
	private function rewrite_preview_asset_urls( \DOMDocument $dom, $nonce ) {
		$base = admin_url( 'admin-post.php' ) . '?action=wpds_preview_import&wpds_preview_nonce=' . rawurlencode( $nonce ) . '&path=';
		foreach ( array(
			'img'    => 'src',
			'source' => 'src',
			'link'   => 'href',
		) as $tag => $attr ) {
			foreach ( iterator_to_array( $dom->getElementsByTagName( $tag ) ) as $el ) {
				$val = $el->getAttribute( $attr );
				// Dung dau phan cach "~" (khong phai "#") vi pattern nay CAN khop 1 dau "#" nghia
				// den (href="#neo-trang") — dung "#" lam dau phan cach se bi chinh "#" do trong
				// pattern hieu nham la dau dong pattern, cat mat "|^mailto:|^tel:" phia sau thanh
				// modifier la (bug that: preg_match() luon tra ve false/canh bao "Unknown modifier",
				// khien URL tuyet doi KHONG duoc bo qua nhu tai lieu ham nay mo ta — da gap va sua).
				if ( $val === '' || preg_match( '~^(https?:)?//|^data:|^#|^mailto:|^tel:~i', $val ) ) {
					continue;
				}
				// 09-2026, fix that theo bao loi truc tiep (kem anh chup) "Xem trước hiển thị website
				// import bị lỗi... asset không được resolve đúng đường dẫn" — ltrim($val, './') CU dung
				// 1 CHUOI KY TU (khong phai 1 tien to van ban) de cat: no strip MOI ky tu dau vao la '.'
				// HOAC '/', nen 1 gia tri hop le nhu "../fonts/font.woff2" (di LUI 1 cap thu muc) bi cat
				// nham thanh "fonts/font.woff2" (mat het y nghia "../"), tro sai file/404. Thay bang
				// preg_replace CHI cat dung 1 lop "/" dau (coi duong dan tuyet doi tu goc site = tuong
				// doi voi goc $extract_dir) roi CHI cat cac cum "./" o dau (co the lap), GIU NGUYEN moi
				// cum "../" — dung y dinh tai lieu ham nay tu dau ("bỏ qua ... giữ nguyên").
				$rel = ltrim( $val, '/' );
				$rel = preg_replace( '~^(?:\./)+~', '', $rel );
				// 09-2026, fix that THAT SU quan trong (van theo bao loi "Xem trước... CSS không được
				// load" — sau khi fix ltrim() van con lai): HTML do AI sinh RAT HAY gan them query string
				// "cache-busting" quen thuoc vao href/src (vd href="style.css?v=1.0",
				// src="script.js?ver=2"). Truoc gio $rel giu NGUYEN ca doan "?v=1.0" roi rawurlencode()
				// CA CUM do lam 1 gia tri "path" DUY NHAT — luc stream_preview_asset() tim file tren dia
				// bang DUNG chuoi "style.css?v=1.0" lam TEN FILE (khong con la 1 query string co y nghia
				// gi, vi day khong phai 1 web server that su xu ly query — chi la key tra cuu file tinh),
				// realpath() KHONG BAO GIO tim thay file co dau "?" trong ten, stream_preview_asset() tra
				// ve 404 IM LANG cho DUNG file CSS chinh — khop CHINH XAC trieu chung "cấu trúc trang vẫn
				// đúng nhưng CSS/JS hoàn toàn không load". Cat bo phan "?..."/"#..." (neu con sot lai)
				// truoc khi dua vao path — file tinh khong co khai niem query string that su.
				$rel = preg_replace( '~[?#].*$~', '', $rel );
				if ( $rel === '' ) {
					continue;
				}
				$el->setAttribute( $attr, $base . rawurlencode( $rel ) );
			}
		}
		// Cung 1 buoc don Processing Instruction ro ri tu Html_Utils::load() nhu
		// Html_Import_Engine::build_manifest_and_validate() da lam — CHI ro ri khi saveHTML() tren
		// CA VAN BAN, khong don se ghi lan "<?xml encoding=..." vao dau file xem truoc.
		foreach ( iterator_to_array( $dom->childNodes ) as $child ) {
			if ( $child->nodeType === XML_PI_NODE ) {
				$dom->removeChild( $child );
			}
		}
		return $dom->saveHTML();
	}

	/** Xuất 1 file asset CON, nằm THẬT SỰ bên trong $extract_dir (chặn path traversal qua realpath() + so khớp tiền tố có dấu "/" theo sau — tránh lỗi 1 thư mục anh em trùng tiền tố chuỗi bị coi là "bên trong"), đuôi file phải nằm trong allowlist đã có sẵn của Html_Import_Engine — không tự chế danh sách riêng. */
	private function stream_preview_asset( $extract_dir, $rel_path, $nonce = '' ) {
		$file = realpath( trailingslashit( $extract_dir ) . $rel_path );
		if ( ! $file || strpos( $file, $extract_dir . '/' ) !== 0 || ! is_file( $file ) ) {
			status_header( 404 );
			exit;
		}
		$ext = strtolower( pathinfo( $file, PATHINFO_EXTENSION ) );
		if ( ! isset( Html_Import_Engine::ASSET_EXT_MAP[ $ext ] ) ) {
			status_header( 403 );
			exit;
		}
		// Xoa het output buffer con dang mo TRUOC khi ghi header (08-2026, sua that): WP_DEBUG bat tren
		// site nay va WP_DEBUG_DISPLAY mac dinh la true khi khong khai bao rieng — 1 notice/warning bat
		// ky xay ra SOM trong vong doi request (WP core, plugin khac...) se bi echo thang ra response,
		// khien nocache_headers()/header() ben duoi bao "headers already sent" roi IM LANG bo qua —
		// trinh duyet nhan Content-Type mac dinh (thuong la text/html) thay vi dung 'text/css'/
		// 'application/javascript', khien <link rel="stylesheet">/<script src> KHONG duoc ap dung du
		// request van tra ve 200 OK. Day chinh la duong .css/.js thuc su chay qua khi preview 1 trang
		// co asset rieng (khac index.html tu chua khong asset, truoc gio it duoc test toi day) — dung
		// trieu chung da gap: trang hien ra o buoc "Xem trước" nhung khong co style nao ("Xem trước
		// đang bị lỗi"). PHAI dat TRUOC nocache_headers() (goi header() dau tien cua ham nay).
		while ( ob_get_level() > 0 ) {
			ob_end_clean();
		}

		$mime_map = array(
			'png'   => 'image/png',
			'jpg'   => 'image/jpeg',
			'jpeg'  => 'image/jpeg',
			'gif'   => 'image/gif',
			'webp'  => 'image/webp',
			'svg'   => 'image/svg+xml',
			'ico'   => 'image/x-icon',
			'avif'  => 'image/avif',
			'woff'  => 'font/woff',
			'woff2' => 'font/woff2',
			'ttf'   => 'font/ttf',
			'otf'   => 'font/otf',
			'eot'   => 'application/vnd.ms-fontobject',
			'mp4'   => 'video/mp4',
			'webm'  => 'video/webm',
			'ogg'   => 'video/ogg',
		);
		nocache_headers();

		// SVG la file XML CHAY DUOC SCRIPT khi trinh duyet mo truc tiep (<script>, onload=,
		// <use href="javascript:...">). Duong nay phuc vu file NGAY TREN ORIGIN cua wp-admin, tuc
		// script trong do chay voi phien dang nhap cua admin. Ep thanh text/plain + buoc tai xuong.
		$mime = isset( $mime_map[ $ext ] ) ? $mime_map[ $ext ] : 'application/octet-stream';

		if ( $ext === 'svg' || $ext === 'svgz' ) {
			$mime = 'text/plain; charset=utf-8';
			header( 'Content-Disposition: attachment; filename="' . basename( $file ) . '"' );
		}
		// nosniff: khong co no thi trinh duyet co the tu "doan lai" kieu file tu noi dung va render
		// mot thu khac han voi Content-Type minh khai bao — di vong qua chinh dong tren.
		header( 'X-Content-Type-Options: nosniff' );

		header( 'Content-Type: ' . $mime );
		header( 'Content-Length: ' . filesize( $file ) );
		readfile( $file ); // phpcs:ignore -- duong dan da qua realpath()+kiem tra tien to o tren, khong phai input tho.
		exit;
	}

	/** Khoi phuc 1 TRANG ve 1 lan deploy cu cua chinh trang do — xem Version_Manager::rollback(). */
	public function handle_rollback_submit() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Không có quyền.' );
		}
		check_admin_referer( 'wpds_rollback' );

		$deploy_id = isset( $_POST['deploy_id'] ) ? (int) $_POST['deploy_id'] : 0;
		$post_id   = isset( $_POST['post_id'] ) ? (int) $_POST['post_id'] : 0;
		$result    = Version_Manager::rollback( $deploy_id, $post_id );

		if ( $result['success'] ) {
			$this->redirect_with_notice( 'wpds-history', 'success', sprintf( 'Đã khôi phục trang về phiên bản %s.', $result['version'] ) );
		}
		$this->redirect_with_notice( 'wpds-history', 'error', $result['error'] );
	}

	/**
	 * Xoa vinh vien 1 dong deploy — ca thu muc render/assets tren dia (Version_Manager::delete_version_dir(),
	 * ham nay von da co san nhung chua tung duoc goi tu UI thu cong) LAN dong log trong DB. Tu choi
	 * neu day dang la phien ban DANG HIEN THI cua trang (doi chieu qua _wpds_deploy_id cua post) —
	 * xoa thu do se lam trang do 404 ngay lap tuc, phai Khoi phuc sang ban khac truoc.
	 *
	 * 08-2026: LOI XOA THAT SU da tach rieng ra delete_one_history_row() — dung CHUNG boi ham nay (xoa
	 * 1 dong, tu dropdown "⋮") VA handle_bulk_delete_history_submit() (xoa hang loat, theo yeu cau
	 * truc tiep "cần thêm tính năng xóa, có thể chọn hàng loạt"), tranh 2 noi tu kiem tra "dang la ban
	 * active" theo 2 cach khac nhau roi lech dan theo thoi gian.
	 */
	public function handle_delete_version_submit() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Không có quyền.' );
		}
		check_admin_referer( 'wpds_delete_version' );

		$deploy_id = isset( $_POST['deploy_id'] ) ? (int) $_POST['deploy_id'] : 0;
		$row       = $deploy_id ? DB::get( $deploy_id ) : null;
		if ( ! $row ) {
			$this->redirect_with_notice( 'wpds-history', 'error', 'Không tìm thấy dòng deploy cần xoá.' );
		}

		if ( ! $this->delete_one_history_row( $row ) ) {
			$this->redirect_with_notice( 'wpds-history', 'error', 'Không thể xoá phiên bản đang được hiển thị trên trang — hãy khôi phục về phiên bản khác trước rồi xoá.' );
		}

		$this->redirect_with_notice( 'wpds-history', 'success', sprintf( 'Đã xoá phiên bản %s.', $row->version ) );
	}

	/**
	 * "Xoá hàng loạt" cua Deploy History (08-2026, theo yeu cau truc tiep "cần thêm tính năng xóa, có
	 * thể chọn hàng loạt") — nhan $_POST['deploy_ids'] (mang ID, tu cac checkbox
	 * ".wpds-history-row-check" — dung thuoc tinh HTML5 form="..." de tro toi 1 <form> KHONG boc
	 * quanh bang, tranh <form> long trong <form> voi 2 form "Khôi phục"/"Xoá" rieng cua tung dong da
	 * co san trong dropdown "⋮", xem Admin_Pages::render_deploy_history_row()). KHONG gioi han
	 * status='success'/'archived' nhu nut Xoá don le trong dropdown (pham vi do von la vi "Khôi phục"
	 * VA "Xoá" dung CHUNG 1 dieu kien hien/an, khong phai gioi han ky thuat that su cua rieng Xoá) —
	 * cho phep xoa hang loat CA cac dong 'pending'/'failed' con sot lai (vd deploy bi ngat giua chung,
	 * dung "0 ms"/"—" mai mai) vi day chinh la nhu cau don dep thuc te dan toi yeu cau nay.
	 */
	public function handle_bulk_delete_history_submit() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Không có quyền.' );
		}
		check_admin_referer( 'wpds_bulk_delete_history' );

		$ids = isset( $_POST['deploy_ids'] ) && is_array( $_POST['deploy_ids'] )
			? array_values( array_unique( array_filter( array_map( 'absint', wp_unslash( $_POST['deploy_ids'] ) ) ) ) )
			: array();
		if ( empty( $ids ) ) {
			$this->redirect_with_notice( 'wpds-history', 'error', 'Chưa chọn dòng nào để xoá.' );
		}

		$deleted = 0;
		$skipped = 0;
		foreach ( $ids as $id ) {
			$row = DB::get( $id );
			if ( ! $row ) {
				continue;
			}
			if ( $this->delete_one_history_row( $row ) ) {
				$deleted++;
			} else {
				$skipped++;
			}
		}

		$message = sprintf( 'Đã xoá %d phiên bản.', $deleted );
		if ( $skipped > 0 ) {
			$message .= sprintf( ' Bỏ qua %d phiên bản đang được hiển thị trên trang (khôi phục về bản khác trước rồi xoá).', $skipped );
		}
		$this->redirect_with_notice( 'wpds-history', $deleted > 0 ? 'success' : 'error', $message );
	}

	/**
	 * Loi xoa THAT SU cua 1 dong deploy history — xem docblock handle_delete_version_submit() ve ly
	 * do tach rieng.
	 * @return bool true = da xoa; false = tu choi (dang la ban active, khong xoa).
	 */
	private function delete_one_history_row( $row ) {
		if ( $row->page_key !== '' ) {
			$ids = get_posts( array(
				'post_type'      => 'page',
				'post_status'    => array_values( get_post_stati() ),
				'meta_key'       => '_wpds_page_key', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- meta rieng cua plugin, tra 1 post duy nhat theo page_key khi xoa 1 dong lich su.
				'meta_value'     => $row->page_key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- xem ghi chu tren.
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			) );
			foreach ( $ids as $post_id ) {
				if ( (int) get_post_meta( $post_id, '_wpds_deploy_id', true ) === (int) $row->id
					|| (string) get_post_meta( $post_id, '_wpds_render_version', true ) === (string) $row->version ) {
					return false;
				}
			}
		}

		Version_Manager::delete_version_dir( $row->page_key, $row->version );
		DB::delete( $row->id );
		return true;
	}

	/**
	 * Website Diff (Phase 4, Project Detail > History) — trang HTML DOC LAP (khong wp-admin chrome,
	 * cung tinh than voi Layouts_Preview::render()), diff khung HTML + CSS cua tung vung trong
	 * recipe (page.json) cua 2 version (KHONG PHAI HTML da hien thi cuoi cung — xem disclaimer in ngay tren
	 * ket qua, va Diff_Engine docblock). $page_key/$version_a/$version_b deu la GET param tu client —
	 * PHAI doi chieu ca 2 version THAT SU thuoc ve DUNG page_key nay (qua
	 * DB::get_success_versions_for_page()) truoc khi dua vao Version_Manager::version_dir_paths(),
	 * khong tin thang gia tri gui len — cung nguyen tac phong ho da dung o handle_preview_import().
	 */
	public function handle_diff_versions() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Không có quyền.', '', array( 'response' => 403 ) );
		}

		$page_key = isset( $_GET['page_key'] ) ? sanitize_text_field( wp_unslash( $_GET['page_key'] ) ) : '';
		$nonce    = isset( $_GET['wpds_diff_nonce'] ) ? sanitize_text_field( wp_unslash( $_GET['wpds_diff_nonce'] ) ) : '';
		if ( $page_key === '' || ! wp_verify_nonce( $nonce, 'wpds_diff_versions_' . $page_key ) ) {
			wp_die( 'Liên kết so sánh đã hết hạn — quay lại Project Detail và thử lại.', '', array( 'response' => 403 ) );
		}

		$version_a = isset( $_GET['version_a'] ) ? sanitize_text_field( wp_unslash( $_GET['version_a'] ) ) : '';
		$version_b = isset( $_GET['version_b'] ) ? sanitize_text_field( wp_unslash( $_GET['version_b'] ) ) : '';

		$valid_versions = wp_list_pluck( DB::get_success_versions_for_page( $page_key ), 'version' );
		if ( ! in_array( $version_a, $valid_versions, true ) || ! in_array( $version_b, $valid_versions, true ) ) {
			wp_die( 'Phiên bản không hợp lệ hoặc không thuộc trang này.', '', array( 'response' => 400 ) );
		}

		$paths_a = Version_Manager::version_dir_paths( $page_key, $version_a );
		$paths_b = Version_Manager::version_dir_paths( $page_key, $version_b );
		$diff    = Diff_Engine::diff_versions( $paths_a['render'], $paths_b['render'] );

		echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>So sánh phiên bản — HTML Deploy Studio</title>';
		// Trang nay la 1 response wp_die()-style DOC LAP, KHONG di qua enqueue_admin_assets() nen phai
		// tu nap rieng font Inter (08-2026, chuan hoa font toan bo giao dien admin WPDS; 09-2026 doi
		// sang tu host cung file assets/css/inter-font.css, khong con goi fonts.googleapis.com nua —
		// xem ghi chu chi tiet o enqueue_admin_assets()) va 2 file CSS token/component. Trang nay khong
		// bao gio goi wp_head() — van enqueue qua API chuan (dung handle/chuoi phu thuoc nhu
		// enqueue_admin_assets()) roi tu goi wp_print_styles() cho dung handle 'wpds-diff-page' (in kem
		// deps theo thu tu font -> tokens -> components -> style inline cua trang nay).
		wp_enqueue_style( 'wpds-font-inter', WPDS_PLUGIN_URL . 'assets/css/inter-font.css', array(), WPDS_VERSION );
		wp_enqueue_style( 'wpds-design-tokens', WPDS_PLUGIN_URL . 'assets/css/design-tokens.css', array( 'wpds-font-inter' ), WPDS_VERSION );
		wp_enqueue_style( 'wpds-components', WPDS_PLUGIN_URL . 'assets/css/components.css', array( 'wpds-design-tokens' ), WPDS_VERSION );
		wp_register_style( 'wpds-diff-page', false, array( 'wpds-components' ), WPDS_VERSION );
		wp_enqueue_style( 'wpds-diff-page' );
		wp_add_inline_style( 'wpds-diff-page', 'body{margin:0;padding:var(--wpds-space-6);background:var(--wpds-color-bg);color:var(--wpds-color-text);font-family:var(--wpds-font-family);}' );
		wp_print_styles( array( 'wpds-diff-page' ) );
		echo '</head><body>';
		printf( '<h1>So sánh <code>%s</code> → <code>%s</code></h1>', esc_html( $version_a ), esc_html( $version_b ) );
		echo '<p class="wpds-ui-diff-notice">So sánh này là diff khung HTML và CSS đã biên dịch của từng vùng giữa 2 phiên bản — KHÔNG phải HTML đã hiển thị cuối cùng, vì nội dung field (sửa ở Meta Box) là dữ liệu dùng chung hiện tại, không được lưu snapshot riêng cho từng phiên bản cũ.</p>';

		if ( empty( $diff ) ) {
			echo '<p>Không có vùng nào để so sánh.</p>';
		}
		foreach ( $diff as $rel => $file_diff ) {
			echo '<div class="wpds-ui-diff-file">';
			echo '<div class="wpds-ui-diff-file-name">' . esc_html( $rel ) . '</div>';
			echo '<div class="wpds-ui-diff-body">';
			switch ( $file_diff['status'] ) {
				case 'same':
					echo '<div class="wpds-ui-diff-line wpds-ui-diff-line-equal">(không đổi)</div>';
					break;
				case 'added':
					echo '<div class="wpds-ui-diff-line wpds-ui-diff-line-add">(vùng mới ở phiên bản sau)</div>';
					break;
				case 'removed':
					echo '<div class="wpds-ui-diff-line wpds-ui-diff-line-del">(vùng bị bỏ ở phiên bản sau)</div>';
					break;
				case 'too_large':
					echo '<div class="wpds-ui-diff-line wpds-ui-diff-line-equal">(vùng quá lớn để so sánh theo dòng)</div>';
					break;
				default:
					foreach ( $file_diff['lines'] as $line ) {
						$cls = 'wpds-ui-diff-line-equal';
						$mk  = ' ';
						if ( $line['type'] === 'add' ) {
							$cls = 'wpds-ui-diff-line-add';
							$mk  = '+';
						} elseif ( $line['type'] === 'del' ) {
							$cls = 'wpds-ui-diff-line-del';
							$mk  = '-';
						}
						echo '<div class="wpds-ui-diff-line ' . esc_attr( $cls ) . '"><span class="wpds-ui-diff-line-marker">' . esc_html( $mk ) . '</span>' . esc_html( $line['text'] ) . '</div>';
					}
			}
			echo '</div></div>';
		}

		echo '</body></html>';
		exit;
	}

	/**
	 * "Bat sua tung khoi" cho 1 trang DA deploy tu truoc chua co field nao (xem
	 * Block_Editing_Enabler) — quet lai HTML dang hien thi that bang Block_Detector roi bien dich
	 * lai ngay trong version hien tai.
	 *
	 * Nut goi den day nam o THANH CONG CU CANVAS trong "Chi tiết dự án" (tab Pages, xem
	 * Project_Detail::render_tab_pages()) va chi hien khi trang do thuc su 0 o sua duoc. Truoc day
	 * loi vao la 1 nut trong metabox o man Edit Page — metabox do DA BO khi moi thao tac sua noi
	 * dung don ve "Chi tiết dự án" (xem Meta_Boxes), nen handler nay da co mot thoi gian khong con
	 * nut nao goi toi.
	 *
	 * Vi vay co 2 duong ve, chon theo co project_key gui kem hay khong:
	 *  - CO (nut canvas): ve dung tab Pages cua du an do, dung wpds_notice/wpds_message chuan cua
	 *    Admin_Pages::notice() — trang dich la admin.php?page=wpds-* nen toast hien duoc.
	 *  - KHONG (duong cu, giu lai phong khi con loi vao nao khac): ve man Edit Page (post.php?post=X)
	 *    voi cap query-string RIENG wpds_block_status/wpds_block_message, vi Admin_Pages::notice()
	 *    khong chay tren man hinh Edit Page chuan cua WordPress.
	 */
	public function handle_enable_block_editing_submit() {
		check_admin_referer( 'wpds_enable_block_editing' );

		$post_id = isset( $_POST['post_id'] ) ? (int) $_POST['post_id'] : 0;
		if ( ! $post_id || ! current_user_can( 'edit_page', $post_id ) ) {
			wp_die( 'Không có quyền.' );
		}
		$project_key = isset( $_POST['project_key'] ) ? sanitize_text_field( wp_unslash( $_POST['project_key'] ) ) : '';

		$result = Block_Editing_Enabler::enable( $post_id );

		$status  = $result['success'] ? 'success' : 'error';
		$message = $result['success']
			? sprintf( 'Đã bật sửa từng khối — tự nhận diện %d khối nội dung. Bấm vào chữ hoặc ảnh trên bản xem trước để sửa.', $result['fields_detected'] )
			: $result['error'];

		if ( $project_key !== '' ) {
			$this->redirect_with_notice( 'wpds-project-detail', $status, $message, array(
				'project_key' => $project_key,
				'tab'         => 'pages',
				'page_id'     => $post_id,
			) );
		}

		$edit_url = get_edit_post_link( $post_id, 'raw' );
		if ( ! $edit_url ) {
			$edit_url = admin_url( 'edit.php?post_type=page' );
		}

		wp_safe_redirect( add_query_arg( array(
			'wpds_block_status'  => $status,
			'wpds_block_message' => rawurlencode( $message ),
		), $edit_url ) );
		exit;
	}

	public function maybe_show_block_editing_notice() {
		// Doc-CHI de HIEN THI 1 admin_notice (PRG sau handle_enable_block_editing_submit(), da co
		// check_admin_referer() rieng) — khong lam thay doi trang thai/du lieu gi.
		if ( empty( $_GET['wpds_block_status'] ) || empty( $_GET['wpds_block_message'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- xem ghi chu tren.
			return;
		}
		$type    = sanitize_key( wp_unslash( $_GET['wpds_block_status'] ) ) === 'success' ? 'success' : 'error'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- xem ghi chu tren.
		$message = sanitize_text_field( rawurldecode( sanitize_text_field( wp_unslash( $_GET['wpds_block_message'] ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- da qua sanitize_text_field(), xem ghi chu tren.
		if ( $message === '' ) {
			return;
		}
		printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $type ), esc_html( $message ) );
	}

	/**
	 * Trang "Settings" ban moi (08-2026, don gian — 4 the, xem Admin_Pages::render_settings()) — the
	 * "Sao lưu phiên bản" DUY NHAT co gia tri de luu qua form (3 the con lai deu la doc/hanh dong,
	 * khong co field). Ghi vao DUNG option 'wpds_settings'/key 'version_retention' ma
	 * Version_Manager::retention_count() da doc san tu truoc (chi thieu UI) — khong doi ten key,
	 * tranh phai sua Version_Manager.
	 */
	public function handle_save_settings_submit() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Không có quyền.' );
		}
		check_admin_referer( 'wpds_save_settings' );

		$retention = isset( $_POST['version_retention'] ) ? (int) $_POST['version_retention'] : Version_Manager::DEFAULT_RETENTION;
		$retention = $retention > 0 ? min( 50, max( 1, $retention ) ) : Version_Manager::DEFAULT_RETENTION;

		$settings                       = get_option( 'wpds_settings' );
		$settings                       = is_array( $settings ) ? $settings : array();
		$settings['version_retention']  = $retention;
		update_option( 'wpds_settings', $settings );

		$this->redirect_with_notice( 'wpds-settings', 'success', 'Đã lưu cài đặt.' );
	}

	/**
	 * Don thu muc tam uploads/html-deploy-studio/imports/ (08-2026, the "File tạm nhập" o Settings) —
	 * moi lan tai file .html/.zip len de Phan tich (Html_Import_Engine::make_extract_dir()) deu tao 1
	 * thu muc con MOI o day, nhung KHONG co co che tu don sau do (chi xoa som trong 1 vai nhanh loi
	 * that su nhu zip bomb) — tich luy vo han theo thoi gian neu khong co gi don.
	 *
	 * AN TOAN VOI PHIEN DANG MO: truoc khi xoa, doi chieu voi extract_dir cua MOI transient
	 * "wpds_import_{user_id}" con hieu luc (BAT KY user nao, khong chi user dang bam nut nay) — thu
	 * muc nao dang duoc 1 phien Deploy Wizard tham chieu (dang giua luong, chua deploy/huy) thi GIU
	 * LAI, chi xoa cac thu muc THAT SU mo coi (phien da het han/da deploy xong/da bi bo giua chung).
	 */
	public function handle_cleanup_imports_submit() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Không có quyền.' );
		}
		check_admin_referer( 'wpds_cleanup_imports' );

		$base_dir = trailingslashit( wp_upload_dir()['basedir'] ) . 'html-deploy-studio/imports';
		if ( ! is_dir( $base_dir ) || is_link( $base_dir ) ) {
			$this->redirect_with_notice( 'wpds-settings', 'success', 'Không có file tạm nào để dọn.' );
		}

		global $wpdb;
		$protected = array();
		// Quet TOAN BO transient wpds_import_* (khong biet truoc het user_id nao dang co phien mo),
		// khong co API core nao lam viec nay gon hon.
		$raw_transients = $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_wpds\_import\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- xem ghi chu tren.
		foreach ( $raw_transients as $opt_name ) {
			$key  = substr( (string) $opt_name, strlen( '_transient_' ) );
			$data = get_transient( $key );
			if ( is_array( $data ) && ! empty( $data['extract_dir'] ) ) {
				$protected[] = wp_normalize_path( untrailingslashit( (string) $data['extract_dir'] ) );
				$real_extract = realpath( $data['extract_dir'] );
				if ( false !== $real_extract ) {
					$protected[] = wp_normalize_path( $real_extract );
				}
			}
		}

		$deleted_count = 0;
		$freed_bytes   = 0;
		foreach ( glob( trailingslashit( $base_dir ) . '*', GLOB_ONLYDIR ) as $sub_dir ) {
			if ( is_link( $sub_dir ) ) {
				continue;
			}
			$candidate = wp_normalize_path( (string) realpath( $sub_dir ) );
			if ( $candidate === '' ) {
				continue;
			}
			foreach ( $protected as $active ) {
				// Protect both a referenced child and a referenced root, with directory boundaries.
				if ( $candidate === $active || strpos( $active, $candidate . '/' ) === 0 || strpos( $candidate, $active . '/' ) === 0 ) {
					continue 2;
				}
			}
			$freed_bytes += $this->rrmdir_with_size( $sub_dir );
			$deleted_count++;
		}

		$message = $deleted_count > 0
			? sprintf( 'Đã dọn %d thư mục tạm, giải phóng %s.', $deleted_count, size_format( $freed_bytes ) )
			: 'Không có file tạm nào cần dọn (mọi thư mục hiện có đều thuộc 1 phiên Deploy Wizard đang mở).';
		$this->redirect_with_notice( 'wpds-settings', 'success', $message );
	}

	/**
	 * The "Tài liệu hướng dẫn" (Settings) — 08-2026, theo yeu cau truc tiep (sau khi don gian hoa lai
	 * "ở đây chỉ là cái nút xem tài liệu hướng dẫn thôi, tôi chèn link tài liệu sau á") — chi luu 1
	 * DUONG LINK (option 'wpds_docs_url', esc_url_raw()) thay vi 1 file .html upload len server nhu
	 * ban dau. Nut "Xem tài liệu hướng dẫn" o Settings mo THANG link nay trong tab moi.
	 */
	public function handle_save_docs_url_submit() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Không có quyền.' );
		}
		check_admin_referer( 'wpds_save_docs_url' );

		$url = isset( $_POST['docs_url'] ) ? esc_url_raw( wp_unslash( $_POST['docs_url'] ) ) : '';
		update_option( 'wpds_docs_url', $url );

		$message = $url !== '' ? 'Đã lưu link tài liệu hướng dẫn.' : 'Đã xoá link tài liệu hướng dẫn.';
		$this->redirect_with_notice( 'wpds-settings', 'success', $message );
	}

	/** Xoa de quy 1 thu muc, tra ve TONG SO BYTE da giai phong (tinh TRUOC khi xoa) — dung rieng cho handle_cleanup_imports_submit(), cac rrmdir() khac trong plugin (Html_Import_Engine/Deploy_Engine/Theme_Generator) khong can biet dung luong nen khong dung chung ham nay. */
	private function rrmdir_with_size( $dir ) {
		if ( ! is_dir( $dir ) ) {
			return 0;
		}
		$freed = 0;
		$items = new \RecursiveIteratorIterator(
			new \RecursiveDirectoryIterator( $dir, \RecursiveDirectoryIterator::SKIP_DOTS ),
			\RecursiveIteratorIterator::CHILD_FIRST
		);
		foreach ( $items as $item ) {
			if ( $item->isLink() ) {
				wp_delete_file( $item->getPathname() );
			} elseif ( $item->isDir() ) {
				rmdir( $item->getPathname() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- thu muc tam cua chinh plugin trong uploads/, khong phai file core/theme/plugin can WP_Filesystem.
			} else {
				$freed += $item->getSize();
				wp_delete_file( $item->getPathname() );
			}
		}
		rmdir( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- xem tren.
		return $freed;
	}

	/**
	 * "Tải toàn bộ source" tren thanh cong cu canvas — tra ve 1 .zip: index.html (ban DA RENDER, kem
	 * noi dung hien tai) + thu muc assets/ cua trang, duong dan doi thanh tuong doi nen giai nen ra mo
	 * bang trinh duyet la chay. Toan bo viec dong goi nam trong Source_Exporter::export_zip(); o day chi
	 * kiem quyen/nonce va gui file di.
	 *
	 * Di duong admin-post chu khong phai REST: day la 1 file tai ve, phai la 1 link bam thang duoc
	 * (trinh duyet tu xu ly Content-Disposition), khong phai JSON cho JS xu ly.
	 */
	public function handle_download_source_submit() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Không có quyền.', '', array( 'response' => 403 ) );
		}
		$post_id = isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0;
		$nonce   = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
		if ( ! $post_id || ! wp_verify_nonce( $nonce, 'wpds_download_source_' . $post_id ) ) {
			wp_die( 'Liên kết tải source đã hết hạn — tải lại trang rồi bấm lại.', '', array( 'response' => 403 ) );
		}

		$result = Source_Exporter::export_zip( $post_id );
		if ( empty( $result['success'] ) ) {
			wp_die( esc_html( $result['error'] ), '', array( 'response' => 500 ) );
		}

		nocache_headers();
		header( 'Content-Type: application/zip' );
		header( 'Content-Disposition: attachment; filename="' . $result['filename'] . '"' );
		header( 'Content-Length: ' . filesize( $result['file'] ) );
		header( 'X-Content-Type-Options: nosniff' );
		readfile( $result['file'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- file .zip tam do chinh minh vua tao, gui thang ra output.
		wp_delete_file( $result['file'] ); // don file tam; that bai thi WordPress/OS tu don thu muc temp sau.
		exit;
	}

	/**
	 * "Xuất Excel" cua man Deploy History (08-2026, redesign theo mockup) — xuat CSV (Excel/Sheets mo
	 * thang duoc, khong can thu vien PHPSpreadsheet nao) DUNG DANH SACH DANG LOC/TIM tren man hinh
	 * (doc lai cac tham so loc tu $_GET giong het Admin_Pages::render_deploy_history(), KHONG gioi han
	 * so trang — xuat TOAN BO ket qua khop bo loc, khong chi 1 trang dang xem).
	 */
	public function handle_export_history_submit() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Không có quyền.', '', array( 'response' => 403 ) );
		}
		if ( ! wp_verify_nonce( isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '', 'wpds_export_history' ) ) {
			wp_die( 'Liên kết xuất file đã hết hạn — tải lại trang rồi bấm lại.', '', array( 'response' => 403 ) );
		}

		$result = DB::query_history( array(
			'search'    => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '',
			'status'    => isset( $_GET['deploy_status'] ) ? sanitize_key( wp_unslash( $_GET['deploy_status'] ) ) : '',
			'date_from' => isset( $_GET['date_from'] ) ? sanitize_text_field( wp_unslash( $_GET['date_from'] ) ) : '',
			'date_to'   => isset( $_GET['date_to'] ) ? sanitize_text_field( wp_unslash( $_GET['date_to'] ) ) : '',
			'per_page'  => 100000, // "khong gioi han" — day la 1 con so du lon, khong phai gia tri that co y nghia UI nao.
			'paged'     => 1,
		) );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="deploy-history-' . gmdate( 'Y-m-d' ) . '.csv"' );
		header( 'X-Content-Type-Options: nosniff' );

		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- xuat CSV truc tiep ra response (php://output), khong phai ghi file tren server nen khong co API WP_Filesystem tuong duong.
		if ( ! $out ) {
			exit;
		}
		// BOM UTF-8: Excel (Windows) tu doan sai encoding thanh ANSI neu thieu.
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- ghi BOM UTF-8 truc tiep ra stream php://output.
		fputcsv( $out, array( 'ID', 'Trang', 'Chế độ', 'Version', 'Trạng thái', 'Kết quả', 'Thời gian chạy (ms)', 'Người deploy', 'Ngày deploy' ) );
		foreach ( $result['items'] as $row ) {
			// (string) ep null -> '' — cung 1 sua nhu Admin_Pages::render_deploy_history_row(), xem
			// ghi chu day du o do (cot counts_json la LONGTEXT NULL, PHP 8.1+ deprecated khi truyen
			// thang null vao json_decode()).
			$counts     = json_decode( (string) $row->counts_json, true );
			$counts_str = is_array( $counts ) ? implode( ', ', array_map( function ( $k, $v ) { return $k . ': ' . intval( $v ); }, array_keys( $counts ), $counts ) ) : '';
			$user       = get_userdata( $row->author_id );
			fputcsv( $out, array(
				$row->id,
				$row->resolved_title !== null ? $row->resolved_title : ( $row->page_key !== '' ? $row->page_key . ' (trang đã xoá)' : '—' ),
				$row->deploy_mode === 'website' ? 'Website' : 'Landing',
				$row->version,
				$row->status,
				$counts_str,
				$row->duration_ms,
				$user ? $user->display_name : 'Người dùng đã bị xoá (#' . intval( $row->author_id ) . ')',
				mysql2date( 'd/m/Y H:i', $row->created_at ),
			) );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- xem ghi chu o fopen() tren.
		exit;
	}

	// handle_save_settings_submit() (luu 'wpds_settings'/version_retention) DA BO 09-2026 cung luc
	// go bo hoan toan trang Settings (theo yeu cau truc tiep) — Version_Manager::retention_count()
	// van doc lai option 'wpds_settings' neu con, nhung khong con form nao ghi vao option do nua, tu
	// dong roi ve DEFAULT_RETENTION (5) vinh vien.

	/**
	 * Xoa VINH VIEN 1 Project (= 1 page_key, xem Admin_Pages::render_projects()) — xoa thu muc tren
	 * dia CUA TRANG DO truoc (Version_Manager::delete_all_versions_for_page()), roi moi xoa dong log
	 * DB (DB::delete_by_page_key()), cuoi cung xoa han post. KHONG dong toi attachment Media Library
	 * da sideload cho trang nay — khong co cach biet chac trang khac co dang dung chung anh do
	 * khong, de mo coi con an toan hon la xoa nham anh dang duoc dung o noi khac (xem PLAN §7).
	 *
	 * CHI khi project dang nam trong Thung rac (xem handle_trash_project_submit()) — dieu kien nay la
	 * thu bien luong 2 buoc thanh that o phia SERVER, khong phai chi la quy uoc giao dien (dung y het
	 * tinh than handle_delete_page_submit() cua vong doi 1-trang ben duoi).
	 */
	public function handle_delete_project_submit() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Không có quyền.' );
		}

		$post_id  = isset( $_POST['post_id'] ) ? (int) $_POST['post_id'] : 0;
		$page_key = isset( $_POST['page_key'] ) ? sanitize_text_field( wp_unslash( $_POST['page_key'] ) ) : '';
		check_admin_referer( 'wpds_delete_project_' . $page_key );

		if ( ! $post_id || $page_key === '' || get_post_meta( $post_id, '_wpds_page_key', true ) !== $page_key ) {
			$this->redirect_with_notice( 'wpds-projects', 'error', 'Không xác định được đúng project cần xoá — không có gì bị xoá.' );
		}
		if ( get_post_status( $post_id ) !== 'trash' ) {
			$this->redirect_with_notice( 'wpds-projects', 'error', 'Chỉ xoá vĩnh viễn được project đang nằm trong Thùng rác — hãy chuyển vào Thùng rác trước.' );
		}

		$this->purge_page_data( $post_id, $page_key );

		$this->redirect_with_notice( 'wpds-projects', 'success', 'Đã xoá vĩnh viễn project.' );
	}

	/**
	 * "Chuyển vào Thùng rác" 1 project ngay tu the trong luoi Projects — CHI ap dung khi project chi
	 * co 1 trang ($can_manage trong render_projects(), xem dieu kien hien nut). Dung wp_trash_post()
	 * y het handle_trash_page_submit() ben duoi (khong don gi, Thung rac phai dao nguoc 100%), diem
	 * khac duy nhat la redirect VE LAI luoi Projects (khong nhay sang Project Detail) vi day la thao
	 * tac tren THE, nguoi dung dang xem man luoi chu khong phai 1 trang cu the.
	 */
	public function handle_trash_project_submit() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Không có quyền.' );
		}

		$post_id  = isset( $_POST['post_id'] ) ? (int) $_POST['post_id'] : 0;
		$page_key = isset( $_POST['page_key'] ) ? sanitize_text_field( wp_unslash( $_POST['page_key'] ) ) : '';
		check_admin_referer( 'wpds_trash_project_' . $page_key );

		if ( ! $post_id || $page_key === '' || get_post_meta( $post_id, '_wpds_page_key', true ) !== $page_key ) {
			$this->redirect_with_notice( 'wpds-projects', 'error', 'Không xác định được đúng project cần chuyển vào Thùng rác — không có gì bị thay đổi.' );
		}
		if ( ! current_user_can( 'delete_post', $post_id ) ) {
			wp_die( 'Không có quyền.' );
		}

		$title = get_the_title( $post_id );
		if ( ! wp_trash_post( $post_id ) ) {
			$this->redirect_with_notice( 'wpds-projects', 'error', 'Không chuyển được project vào Thùng rác.' );
		}
		$this->redirect_with_notice( 'wpds-projects', 'success', sprintf( 'Đã chuyển "%s" vào Thùng rác. Lọc theo "Thùng rác" để khôi phục hoặc xoá vĩnh viễn.', $title ) );
	}

	/**
	 * "Khôi phục" 1 project tu Thung rac ngay tu the trong luoi Projects — cung 1 bay
	 * wp_untrash_post_status can go filter y het handle_untrash_page_submit() (wp_untrash_post() mac
	 * dinh tra ve DRAFT chu khong phai trang thai truoc do neu khong go filter nay, xem docblock ham
	 * do), chi khac o redirect ve luoi Projects thay vi Project Detail.
	 */
	public function handle_untrash_project_submit() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Không có quyền.' );
		}

		$post_id  = isset( $_POST['post_id'] ) ? (int) $_POST['post_id'] : 0;
		$page_key = isset( $_POST['page_key'] ) ? sanitize_text_field( wp_unslash( $_POST['page_key'] ) ) : '';
		check_admin_referer( 'wpds_untrash_project_' . $page_key );

		if ( ! $post_id || $page_key === '' || get_post_meta( $post_id, '_wpds_page_key', true ) !== $page_key ) {
			$this->redirect_with_notice( 'wpds-projects', 'error', 'Không xác định được đúng project cần khôi phục — không có gì bị thay đổi.' );
		}
		if ( ! current_user_can( 'delete_post', $post_id ) ) {
			wp_die( 'Không có quyền.' );
		}
		if ( get_post_status( $post_id ) !== 'trash' ) {
			$this->redirect_with_notice( 'wpds-projects', 'error', 'Project này không nằm trong Thùng rác.' );
		}

		add_filter( 'wp_untrash_post_status', 'wp_untrash_post_set_previous_status', 10, 3 );
		$restored = wp_untrash_post( $post_id );
		remove_filter( 'wp_untrash_post_status', 'wp_untrash_post_set_previous_status', 10 );

		if ( ! $restored ) {
			$this->redirect_with_notice( 'wpds-projects', 'error', 'Không khôi phục được project.' );
		}
		$this->redirect_with_notice( 'wpds-projects', 'success', sprintf( 'Đã khôi phục "%s".', get_the_title( $post_id ) ) );
	}

	/**
	 * Doi chieu 1 TRANG voi DU AN gui kem — tra ve mang project neu khop, null neu khong.
	 *
	 * 3 lop, khong lop nao thua:
	 *   1) post phai la trang do CHINH plugin quan ly (_wpds_managed) — khong dung 3 handler nay de
	 *      dong toi bai viet binh thuong cua site;
	 *   2) page_key gui len phai TRUNG postmeta cua chinh post do (cung y voi guard san co trong
	 *      handle_delete_project_submit());
	 *   3) post phai NAM TRONG du an dang mo — thieu lop nay thi 1 form sua tay co the xoa trang cua
	 *      du an khac ma nonce van hop le.
	 */
	private function locate_project_page( $project_key, $post_id, $page_key ) {
		$post_id = (int) $post_id;
		if ( ! $post_id || $page_key === '' || $project_key === '' ) {
			return null;
		}
		if ( get_post_meta( $post_id, '_wpds_managed', true ) !== '1' ) {
			return null;
		}
		if ( get_post_meta( $post_id, '_wpds_page_key', true ) !== $page_key ) {
			return null;
		}
		$project = Project_Grouper::get_project( $project_key );
		if ( ! $project ) {
			return null;
		}
		foreach ( $project['pages'] as $p ) {
			if ( (int) $p['post_id'] === $post_id ) {
				return $project;
			}
		}
		return null;
	}

	/** Ve dung tab Pages cua du an. $page_id = 0 thi bo qua, de selected_page_id() tu chon trang khac. */
	private function redirect_to_project_pages( $project_key, $type, $message, $page_id = 0 ) {
		$args = array( 'project_key' => $project_key, 'tab' => 'pages' );
		if ( $page_id ) {
			$args['page_id'] = (int) $page_id;
		}
		$this->redirect_with_notice( 'wpds-project-detail', $type, $message, $args );
	}

	/**
	 * Don SACH 1 trang khoi he thong — dung chung boi "Xoá vĩnh viễn" 1 trang va "Xoá" ca project, de
	 * 2 duong xoa khong bao gio lech nhau ve nhung gi duoc don. Thu tu co chu dich: anh -> dia -> DB ->
	 * post. KHONG dong toi anh sideload trong Thu vien (xem docblock handle_delete_project_submit()).
	 */
	private function purge_page_data( $post_id, $page_key ) {
		Version_Manager::delete_all_versions_for_page( $page_key );
		DB::delete_by_page_key( $page_key );
		return wp_delete_post( $post_id, true );
	}

	/**
	 * Doc 4 truong chung cua 3 form vong doi trang — goi TRUOC check_admin_referer() o ca 3 noi goi
	 * (handle_trash_page_submit()/handle_untrash_page_submit()/handle_delete_page_submit()) VI CHINH
	 * $in['post_id'] duoc dung de GHEP thanh ten action nonce dong (vd 'wpds_trash_page_' . $post_id)
	 * — khong the biet ten action truoc khi doc duoc post_id. AN TOAN: ham nay CHI doc/ep kieu/sanitize,
	 * khong ghi/xoa gi ca; moi thao tac thuc su chi chay SAU khi check_admin_referer() qua (that bai se
	 * wp_die() truoc do).
	 */
	private function read_page_action_input() {
		return array(
			'post_id'     => isset( $_POST['post_id'] ) ? (int) $_POST['post_id'] : 0, // phpcs:ignore WordPress.Security.NonceVerification.Missing -- xem docblock ham.
			'page_key'    => isset( $_POST['page_key'] ) ? sanitize_text_field( wp_unslash( $_POST['page_key'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing -- xem docblock ham.
			'project_key' => isset( $_POST['project_key'] ) ? Project_Registry::sanitize_id( sanitize_text_field( wp_unslash( $_POST['project_key'] ) ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing -- xem docblock ham.
			'current'     => isset( $_POST['current_page_id'] ) ? absint( $_POST['current_page_id'] ) : 0, // phpcs:ignore WordPress.Security.NonceVerification.Missing -- xem docblock ham.
		);
	}

	/**
	 * "Chuyển vào Thùng rác" 1 trang cua du an.
	 *
	 * KHONG don gi ca (khong xoa anh chup, khong xoa phien ban tren dia, khong xoa dong log): Thung rac
	 * phai dao nguoc duoc 100%, ke ca anh the — neu xoa anh o day thi bam Khoi phuc xong the se trong
	 * tron cho toi luc chup lai.
	 */
	public function handle_trash_page_submit() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Không có quyền.' );
		}
		$in = $this->read_page_action_input();
		check_admin_referer( 'wpds_trash_page_' . $in['post_id'] );
		if ( ! current_user_can( 'delete_post', $in['post_id'] ) ) {
			wp_die( 'Không có quyền.' );
		}
		if ( ! $this->locate_project_page( $in['project_key'], $in['post_id'], $in['page_key'] ) ) {
			$this->redirect_with_notice( 'wpds-projects', 'error', 'Không xác định được đúng trang cần chuyển vào Thùng rác — không có gì bị thay đổi.' );
		}

		$title = get_the_title( $in['post_id'] );
		$keep  = $in['current'] !== $in['post_id'] ? $in['current'] : 0;

		if ( ! wp_trash_post( $in['post_id'] ) ) {
			$this->redirect_to_project_pages( $in['project_key'], 'error', 'Không chuyển được trang vào Thùng rác.', $keep );
		}
		$this->redirect_to_project_pages(
			$in['project_key'],
			'success',
			sprintf( 'Đã chuyển “%s” vào Thùng rác. Bấm "Khôi phục" trên thẻ của trang để đưa lại bất kỳ lúc nào.', $title ),
			$keep
		);
	}

	/**
	 * "Khôi phục" 1 trang tu Thung rac.
	 *
	 * BAY DA XAC MINH TREN CHINH BAN WORDPRESS CUA SITE: wp_untrash_post() tra trang ve BAN NHAP chu
	 * khong ve trang thai truoc khi xoa — ham wp_untrash_post_set_previous_status() co trong core nhung
	 * KHONG duoc dang ky trong default-filters.php. Khong xu ly thi bam "Khôi phục" xong trang van an,
	 * va nguoi dung se bao "khoi phuc khong hoat dong". Gan filter DUNG quanh 1 loi goi roi go ngay —
	 * khong doi hanh vi Thung rac cua ca site.
	 */
	public function handle_untrash_page_submit() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Không có quyền.' );
		}
		$in = $this->read_page_action_input();
		check_admin_referer( 'wpds_untrash_page_' . $in['post_id'] );
		if ( ! current_user_can( 'delete_post', $in['post_id'] ) ) {
			wp_die( 'Không có quyền.' );
		}
		if ( ! $this->locate_project_page( $in['project_key'], $in['post_id'], $in['page_key'] ) ) {
			$this->redirect_with_notice( 'wpds-projects', 'error', 'Không xác định được đúng trang cần khôi phục — không có gì bị thay đổi.' );
		}
		if ( get_post_status( $in['post_id'] ) !== 'trash' ) {
			$this->redirect_to_project_pages( $in['project_key'], 'error', 'Trang này không nằm trong Thùng rác.', $in['current'] );
		}

		add_filter( 'wp_untrash_post_status', 'wp_untrash_post_set_previous_status', 10, 3 );
		$restored = wp_untrash_post( $in['post_id'] );
		remove_filter( 'wp_untrash_post_status', 'wp_untrash_post_set_previous_status', 10 );

		if ( ! $restored ) {
			$this->redirect_to_project_pages( $in['project_key'], 'error', 'Không khôi phục được trang.', $in['current'] );
		}
		$this->redirect_to_project_pages(
			$in['project_key'],
			'success',
			sprintf( 'Đã khôi phục “%s”.', get_the_title( $in['post_id'] ) ),
			$in['current'] ? $in['current'] : $in['post_id']
		);
	}

	/**
	 * "Xoá vĩnh viễn" 1 trang — CHI khi trang dang nam trong Thung rac. Dieu kien nay la thu bien luong
	 * 2 buoc thanh that o phia server, khong phai chi la quy uoc giao dien.
	 */
	public function handle_delete_page_submit() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Không có quyền.' );
		}
		$in = $this->read_page_action_input();
		check_admin_referer( 'wpds_delete_page_' . $in['page_key'] );
		if ( ! current_user_can( 'delete_post', $in['post_id'] ) ) {
			wp_die( 'Không có quyền.' );
		}
		if ( ! $this->locate_project_page( $in['project_key'], $in['post_id'], $in['page_key'] ) ) {
			$this->redirect_with_notice( 'wpds-projects', 'error', 'Không xác định được đúng trang cần xoá — không có gì bị thay đổi.' );
		}
		if ( get_post_status( $in['post_id'] ) !== 'trash' ) {
			$this->redirect_to_project_pages( $in['project_key'], 'error', 'Chỉ xoá vĩnh viễn được trang đang nằm trong Thùng rác — hãy chuyển vào Thùng rác trước.', $in['current'] );
		}

		$title = get_the_title( $in['post_id'] );
		$this->purge_page_data( $in['post_id'], $in['page_key'] );

		// Xoa xong co the du an khong con trang nao (vd 2 tab cung mo) — luc do ?project_key= tro toi 1
		// du an khong con ton tai va man Chi tiet se hien "Không tìm thấy project".
		if ( ! Project_Grouper::get_project( $in['project_key'] ) ) {
			$this->redirect_with_notice( 'wpds-projects', 'success', sprintf( 'Đã xoá vĩnh viễn “%s” — dự án không còn trang nào.', $title ) );
		}
		$this->redirect_to_project_pages(
			$in['project_key'],
			'success',
			sprintf( 'Đã xoá vĩnh viễn “%s” cùng toàn bộ bản deploy, phiên bản trên máy chủ và ảnh chụp.', $title ),
			$in['current'] !== $in['post_id'] ? $in['current'] : 0
		);
	}

	private function redirect_with_notice( $page, $type, $message, array $extra_args = array() ) {
		wp_safe_redirect( add_query_arg( array_merge( array(
			'page'          => $page,
			'wpds_notice'    => $type,
			'wpds_message'   => rawurlencode( $message ),
		), $extra_args ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/** Redirect PRG thuan, khong kem banner flash — dung khi trang dich da tu hien ket qua rieng. */
	private function redirect_to( $page, array $extra_args = array() ) {
		wp_safe_redirect( add_query_arg( array_merge( array( 'page' => $page ), $extra_args ), admin_url( 'admin.php' ) ) );
		exit;
	}
}
