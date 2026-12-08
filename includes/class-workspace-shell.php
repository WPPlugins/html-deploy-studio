<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "Workspace Shell" (V3.0 §GIAO DIEN) — Top Nav + Left Sidebar + Main + (slot) Right AI panel +
 * Bottom Notification, boc quanh NOI DUNG HIEN CO cua tung man Admin_Pages::render_*() ma KHONG
 * doi 1 dong logic/business nao ben trong — day THUAN LA lop trinh bay moi thay cho
 * `<div class="wrap wpds-wrap"><h1>...` cu. Trang van chay THAT trong wp-admin (URL/nonce/quyen
 * han KHONG doi gi) — ky thuat an chrome WP-admin goc (#adminmenumain/#wpadminbar/#wpfooter) chi
 * la 1 lop CSS phu len tren (workspace-shell.css), giong ky thuat "full screen editor" cac plugin
 * page-builder da dung, CHI ap dung tren dung cac man hinh wpds-* qua filter_body_class() duoi day.
 *
 * assets/css/admin.css va assets/css/shortcodes.css GIU NGUYEN, khong sua trong class nay — content
 * ben trong render_open()/render_close() van mang class "wrap wpds-wrap" nhu cu de moi rule co san
 * trong admin.css tiep tuc dung, khong can sua CSS cu.
 */
class Workspace_Shell {

	/**
	 * 6 muc menu (Dashboard/Deploy Center/Projects/Deploy History/Settings, dung
	 * icon duong net). "Marketplace" DA GO BO HOAN TOAN 09-2026 (theo yeu cau truc tiep) — truoc do
	 * chi la 1 placeholder "Sap co" (enabled=false), chua tung co trang that.
	 *
	 * "Settings" DA GO BO HOAN TOAN 09-2026 (theo yeu cau truc tiep "bỏ luôn .../wpds-settings" —
	 * ban cu 8 tab: Tổng quan/Shortcode/Tính năng/Tự động hoá/Backup/Nâng cao/Nhật ký + man "Người
	 * đăng ky Newsletter" rieng), roi THEM LAI 08-2026 (theo yeu cau truc tiep "Thêm lại mục setting
	 * nhé, nhưng mà hiển thị đơn giản thôi") — LAN NAY CHI 4 the don gian, KHONG phai 8 tab nhu cu:
	 * (1) So phien ban backup giu lai/trang — sua lai duoc gia tri version_retention (Version_Manager
	 * da doc san option nay tu truoc, chi thieu UI); (2) Danh sach nguoi dang ky Newsletter — du lieu
	 * Newsletter_Store van ghi ngam tu truoc, gio moi lai co cho xem/copy; (3) Canh bao WP_DEBUG hien
	 * loi cong khai (phat hien khi sua bug "Xem trước" 0.25.2, chi doc/canh bao, khong tu sua duoc vi
	 * can sua wp-config.php); (4) Don file tam import (uploads/html-deploy-studio/imports/ khong tu don
	 * tu truoc gio). Xem Admin_Pages::render_settings().
	 *
	 * "AI Copilot" (tab "Chat" cua panel ben phai) DA GO BO HOAN TOAN 09-2026 — panel ben phai
	 * (class-ai-panel.php) VAN GIU vi con phuc vu 2 tab khong lien quan AI (Sửa/Lịch sử cua Live
	 * Canvas), chua tung la 1 muc nav rieng (khong co entry 'wpds-ai'/nhom 'AI COPILOT' o day).
	 */
	/**
	 * Icon dang duong net (line icon, 24x24, stroke=currentColor) thay cho emoji cu (khach hang yeu
	 * cau "icon chuyen nghiep") — chi la NOI DUNG BEN TRONG the <svg>, xem render_open() boc khung
	 * <svg> chung quanh. Deploy Center dung LAI dung path rocket da co san o nut "Deploy Now" (xem
	 * render_deploy_wizard()) de nhat quan 1 icon cho 1 y nghia trong toan bo plugin, khong ve 2 kieu
	 * rocket khac nhau o 2 cho.
	 */
	const NAV_ICONS = array(
		'wpds-dashboard'         => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
		'wpds-wizard'            => '<path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z"/><path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z"/><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0"/><path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"/>',
		'wpds-projects'          => '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z"/>',
		'wpds-brand'             => '<rect x="3" y="3" width="18" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
		'wpds-history'           => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l4 2"/>',
		// 'wpds-settings': lai la 1 muc nav that (08-2026, xem docblock NAV/NAV_GROUPS duoi) — dung
		// CHUNG 1 icon voi Admin_Pages::render_icon('settings') (2 nut "Cài đặt chung" khong lien
		// quan trang Settings, trong Header/Footer builder cu) nhu tu truoc gio,
		// "1 icon cho 1 y nghia" khong doi.
		'wpds-settings'          => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
	);

	/**
	 * 08-2026, theo yeu cau truc tiep chuan hoa i18n: TRUOC LA `const NAV` — doi thanh method vi PHP
	 * KHONG cho phep goi ham (vd __()) trong bieu thuc const. Nhan hien (label) day GIU NGUYEN tieng
	 * Anh (deu la ten TINH NANG/thuong hieu — "Dashboard"/"Projects"/... — khong phai van ban huong
	 * dan) nhung VAN boc qua __() de san sang cho ngon ngu KHAC tieng Viet/Anh sau nay thuc su can
	 * dich ten muc (vd tieng Nhat/Han). Slug/enabled la dinh danh KY THUAT, KHONG dich.
	 */
	public static function nav_items() {
		return array(
			array( 'slug' => 'wpds-dashboard', 'label' => __( 'Tổng quan', 'html-deploy-studio' ), 'enabled' => true ),
			array( 'slug' => 'wpds-wizard', 'label' => __( 'Trung tâm triển khai', 'html-deploy-studio' ), 'enabled' => true ),
			array( 'slug' => 'wpds-projects', 'label' => __( 'Dự án', 'html-deploy-studio' ), 'enabled' => true ),
			array( 'slug' => 'wpds-history', 'label' => __( 'Lịch sử triển khai', 'html-deploy-studio' ), 'enabled' => true ),
			array( 'slug' => 'wpds-settings', 'label' => __( 'Cài đặt', 'html-deploy-studio' ), 'enabled' => true ),
		);
	}

	/**
	 * Gom nhom sidebar THUAN TRINH BAY (Phase 5, khop mockup khach hang gui) — KHONG doi gi cua NAV
	 * o tren (van la nguon du lieu DUY NHAT cho slug/label/icon/enabled), chi quyet dinh THU TU +
	 * tieu de nhom hien trong render_open(). get_command_list()/recent_projects() KHONG doc hang so
	 * nay, khong bi anh huong. Nhom "SYSTEM" (chi co Settings) DA BO cung luc voi trang Settings, gio
	 * THEM LAI (08-2026) cung luc Settings duoc them lai.
	 * 08-2026, theo yeu cau truc tiep (kem anh mau) doi nhan nhom sang TIENG VIET ("TỔNG QUAN"/
	 * "TRIỂN KHAI"/"HỆ THỐNG", truoc la "PROJECTS"/"DEPLOY"/"SYSTEM" tieng Anh) — doi tu `const` sang
	 * method vi PHP khong cho goi __() trong bieu thuc const, cung ly do/cung pattern da lam voi
	 * nav_items() o tren.
	 */
	public static function nav_groups() {
		return array(
			array( 'label' => __( 'TỔNG QUAN', 'html-deploy-studio' ), 'slugs' => array( 'wpds-dashboard', 'wpds-projects' ) ),
			array( 'label' => __( 'TRIỂN KHAI', 'html-deploy-studio' ), 'slugs' => array( 'wpds-wizard', 'wpds-history' ) ),
			array( 'label' => __( 'HỆ THỐNG', 'html-deploy-studio' ), 'slugs' => array( 'wpds-settings' ) ),
		);
	}

	/**
	 * Gan class "wpds-workspace-mode" len <body> — CHI tren dung man hinh cua plugin nay
	 * (get_current_screen()->id chua "wpds-"), khong bao gio anh huong man Edit Page (post.php)
	 * hay bat ky man admin nao khac, du co the cung load chung 1 vai asset.
	 */
	public static function filter_body_class( $classes ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && strpos( $screen->id, 'wpds-' ) !== false ) {
			$classes .= ' wpds-workspace-mode';
		}
		return $classes;
	}

	/**
	 * In 1 the <svg> icon duong net cho 1 muc NAV theo slug — noi dung path lay tu NAV_ICONS (hang
	 * so tinh, khong phai input nguoi dung, an toan de in thang khong can esc_html()).
	 *
	 * $size mac dinh 18 = kich thuoc icon trong sidebar (2 cho goi o render_open() ben duoi KHONG
	 * truyen tham so nay, giu nguyen 18) — chi icon tieu de o .wpds-shell-main-header truyen 30 de
	 * can voi co chu <h1>, KHONG duoc sua thang so 18 hardcode cu vi se phong to ca sidebar theo.
	 */
	private static function render_nav_icon( $slug, $size = 18 ) {
		if ( ! isset( self::NAV_ICONS[ $slug ] ) ) {
			return;
		}
		$size = (int) $size;
		echo wp_kses( '<svg width="' . esc_attr( $size ) . '" height="' . esc_attr( $size ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . self::NAV_ICONS[ $slug ] . '</svg>', Html_Allowlist::svg_tags() );
	}

	/**
	 * Danh sach lenh cho Command Palette (Ctrl/Cmd+K) — truyen sang JS qua wp_localize_script() o
	 * class-plugin.php. Dieu huong (moi lenh la 1 URL) + "Doi giao dien" luon co tren moi man hinh
	 * wpds-*. Hanh dong THAT can DOM cua man dang mo (vd focus tab AI Copilot) chi them khi dang o
	 * dung man hinh do — get_current_screen() o day, KHONG phai gia dinh lenh nao cung chay duoc o
	 * moi noi (vd "Deploy lai trang X" van CHUA them: khong co REST/luong nao deploy lai ma khong
	 * can tai file moi len, xem class-deploy-engine.php — do khong phai gia dinh, la that).
	 */
	public static function get_command_list() {
		$commands = array();
		foreach ( self::nav_items() as $item ) {
			if ( empty( $item['enabled'] ) ) {
				continue;
			}
			$commands[] = array(
				/* translators: %s: tên trang đích (vd "Dashboard", "Projects") */
				'label' => sprintf( __( 'Đi tới: %s', 'html-deploy-studio' ), $item['label'] ),
				'url'   => admin_url( 'admin.php?page=' . $item['slug'] ),
			);
		}
		$commands[] = array( 'label' => __( 'Đổi giao diện Sáng / Tối / Hệ thống', 'html-deploy-studio' ), 'action' => 'toggle-theme' );

		// Chi co tren man Chi tiết dự án — noi panel bien tap (Sửa/Lịch sử) thuc su co trong DOM
		// (class-ai-panel.php chi render() o day). Khong them global vi tren cac man khac (Dashboard,
		// Projects, Settings...) khong co tab nao de focus. Lenh "Mở tab Chat" (AI Copilot) DA BO
		// 09-2026 cung luc go bo tinh nang AI — tab Chat khong con nua.
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && strpos( $screen->id, 'wpds-project-detail' ) !== false ) {
			$commands[] = array( 'label' => __( 'Mở tab Lịch sử chỉnh sửa', 'html-deploy-studio' ), 'action' => 'focus-ai-history' );
		}

		return $commands;
	}

	/**
	 * Vai project gan nhat (1 project = 1 trang _wpds_managed=1) — TUNG dung cho Project Switcher o
	 * Top Bar (render_open()), da bo hoan toan 08-2026 (theo yeu cau truc tiep). KHONG con noi nao
	 * goi toi ham nay nua — GIU LAI (khong xoa), phong khi can dua lai duoi hinh thuc khac (vd trong
	 * command palette).
	 */
	private static function recent_projects( $limit = 8 ) {
		$post_ids = get_posts( array(
			'post_type'      => 'page',
			'post_status'    => 'any',
			'meta_key'       => '_wpds_managed', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- meta rieng cua plugin, danh dau cac trang do CHINH plugin nay quan ly.
			'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- xem ghi chu tren.
			'posts_per_page' => $limit,
			'fields'         => 'ids',
			'orderby'        => 'date',
			'order'          => 'DESC',
			'no_found_rows'  => true,
		) );
		$out = array();
		foreach ( $post_ids as $post_id ) {
			$out[] = array(
				'title' => get_the_title( $post_id ),
				'edit'  => get_edit_post_link( $post_id, 'raw' ),
				'view'  => get_permalink( $post_id ),
			);
		}
		return $out;
	}

	/**
	 * Mo shell — goi O DAU moi ham Admin_Pages::render_*() thay cho
	 * `<div class="wrap wpds-wrap..."><h1>Tieu de</h1><?php self::notice(); ?>`. Cac loi goi
	 * self::notice() hien co GIU NGUYEN vi tri trong tung trang — notice() da doi sang phat toast
	 * (xem Admin_Pages::notice()), khong con phu thuoc vi tri render nua.
	 *
	 * @param string $active_slug Slug trang hien tai (vd 'wpds-dashboard') — dung to sang de
	 *                             `aria-current="page"` dung muc trong sidebar.
	 * @param array  $args {
	 *     @type string $title          Tieu de hien trong <main> (thay cho <h1> cu) — de trong = khong in.
	 *     @type string $extra_class    Class CSS them vao <main> (vd 'wpds-import-wrap' cho Deploy Center).
	 *     @type string $header_actions HTML TIN CAY (da esc_*() san boi noi goi, vd nut "+ Tao du an moi" cua
	 *                                  Admin_Pages::render_projects()) in ben canh <h1>, dat trong cung hang
	 *                                  qua .wpds-shell-main-header — '' (mac dinh) = khong co gi them.
	 *     @type string $ai_project_key project_key (Project_Grouper) de AI Copilot panel phan tich DUNG
	 *                                  project dang xem — '' (mac dinh) = panel dong san, khong co gi de phan tich.
	 *     @type int    $ai_post_id     post_id tuong ung (dung cho hanh dong Ap dung/Hoan tac cua Live Edit).
	 *     @type bool   $ai_panel       Co in cot AI Copilot ben phai hay khong. MAC DINH false — panel chi
	 *                                  co nghia o man Chi tiet dự án (noi co Live Canvas), vi 2/3 tab cua no
	 *                                  ("Sửa", "Gợi ý") deu thao tac tren o dang chon tren canvas. O cac man
	 *                                  khac no chi chiem 340px chieu ngang ma khong lam gi; bo di thi noi
	 *                                  dung tro ve kho 1200px can giua, de doc hon.
	 *     @type bool   $ai_panel_hidden 09-2026, KHOI PHUC lai (theo yeu cau truc tiep "ẩn tất cả chỉ giữ
	 *                                  lại tab page", sau 1 thoi gian $ai_panel hien o CA 6 tab theo yeu
	 *                                  cau khach hang truoc do) — panel VAN duoc RENDER (neu $ai_panel
	 *                                  true) de wpds-ui.js::syncAiPanel() bat lai khi doi sang tab Pages
	 *                                  ma khong tai lai trang, nhung class .wpds-shell-no-ai duoc GAN SAN
	 *                                  tu server (tranh flash sai layout truoc khi JS chay) khi co flag
	 *                                  nay — dung cho tab KHOI TAO KHONG PHAI Pages. Xem
	 *                                  Project_Detail::render() (dat true khi $active_tab !== 'pages')
	 *                                  va data-wpds-ai-panel-sync tren .wpds-ui-tabs-list de JS biet tab
	 *                                  nao la "Pages" cua đúng nhom tab nay.
	 * }
	 */
	public static function render_open( $active_slug, array $args = array() ) {
		$title       = isset( $args['title'] ) ? $args['title'] : '';
		$extra_class = isset( $args['extra_class'] ) ? ' ' . sanitize_html_class( $args['extra_class'] ) : '';
		$header_actions = isset( $args['header_actions'] ) ? (string) $args['header_actions'] : '';
		$ai_project_key = isset( $args['ai_project_key'] ) ? (string) $args['ai_project_key'] : '';
		$ai_post_id     = isset( $args['ai_post_id'] ) ? (int) $args['ai_post_id'] : 0;
		$ai_panel       = ! empty( $args['ai_panel'] );
		$ai_panel_hidden = ! empty( $args['ai_panel_hidden'] );
		$current_user = wp_get_current_user();
		$initial      = $current_user->display_name !== '' ? mb_substr( $current_user->display_name, 0, 1 ) : 'U';
		// Man hinh nay CHI vao duoc voi cap manage_options (current_user_can() kiem tra dau moi ham
		// render_*() cua Admin_Pages/Project_Detail) — hien "Admin" o day la mo ta DUNG THAT su, khong
		// bia, vi khong ai xem duoc trang nay ma khong co cap do.
		$is_admin = current_user_can( 'manage_options' );
		?>
		<div class="wpds-shell">
			<a class="wpds-ui-skip-link" href="#wpds-shell-main"><?php esc_html_e( 'Bỏ qua, tới nội dung chính', 'html-deploy-studio' ); ?></a>
			<div class="wpds-ui-toast-region" id="wpds-toast-region" aria-live="polite"></div>

			<header class="wpds-shell-topbar">
				<div class="wpds-shell-topbar-left">
					<span class="wpds-shell-logo">
						<span class="wpds-shell-logo-icon" aria-hidden="true">
							<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
						</span>
						HTML Deploy Studio
					</span>
					<?php
					// Nut "Quay lai trang quan tri" TRUOC DAY nam rieng canh logo o topbar (1 nut vuong
					// tach biet, de nham/de bam nham voi cac nut khac cua topbar) — theo yeu cau truc tiep
					// "đẩy vô trong bằng menu", doi cho vao lam 1 muc trong sidebar (xem <li> cuoi cung
					// trong <ul> ben duoi, sau nhom "HỆ THỐNG") thay vi 1 icon rieng o day.
					//
					// "Dự án hiện tại" (Project Switcher) — DA BO HOAN TOAN 08-2026 (theo yeu cau truc
					// tiep, sau khi da an rieng o Deploy History o lan sua truoc: "đã [gỡ] thì các trang
					// còn lại bỏ hết nha") KHOI TAT CA trang, khong con la 1 tham so bat/tat rieng tung
					// trang nua. self::recent_projects() (danh sach du an gan day, tung dung de do menu
					// nay) tu day khong con noi nao goi toi — GIU LAI ham do (khong xoa), phong khi can
					// dua lai duoi hinh thuc khac.
					?>
				</div>
				<div class="wpds-shell-topbar-center">
					<?php
					// Div ".wpds-shell-topbar-center" LUON render RONG (08-2026, sau khi bo han "Tìm
					// kiếm / lệnh nhanh" — cung 1 yeu cau voi Project Switcher o tren, xem ghi chu do) —
					// day la spacer flex:1 DUY NHAT giu topbar-right nam DUNG o mep phai (topbar cha
					// KHONG co justify-content:space-between, hoan toan dua vao flex:1 cua chinh div
					// nay). Bo han ca div nay (khong chi noi dung ben trong) se lam theme-toggle/avatar
					// dinh sat ngay canh logo ben trai. Phim tat Ctrl+K (Command Palette,
					// wpds-command-palette.js) VAN hoat dong binh thuong — nghe truc tiep tren
					// document keydown, khong phu thuoc nut nay co hien hay khong.
					?>
				</div>
				<div class="wpds-shell-topbar-right">
					<button type="button" class="wpds-ui-btn wpds-ui-btn-ghost wpds-ui-btn-icon" id="wpds-theme-toggle" aria-label="<?php esc_attr_e( 'Đổi giao diện sáng/tối', 'html-deploy-studio' ); ?>">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
					</button>
					<span class="wpds-shell-user">
						<span class="wpds-shell-user-avatar"><?php echo esc_html( strtoupper( $initial ) ); ?></span>
						<span class="wpds-shell-user-text">
							<span class="wpds-shell-user-name"><?php echo esc_html( $current_user->display_name ); ?></span>
							<?php if ( $is_admin ) : ?><span class="wpds-shell-user-role"><?php esc_html_e( 'Admin', 'html-deploy-studio' ); ?></span><?php endif; ?>
						</span>
					</span>
				</div>
			</header>

			<?php
			// wpds-shell-no-ai: khong co cot AI Copilot ben phai -> <main> tro ve kho doc rong hon
			// thay vi keo het be ngang man hinh. Gan class nay khi KHONG co panel ($ai_panel false)
			// HOAC co panel nhung dang o 1 tab khac Pages luc tai trang ($ai_panel_hidden true, xem
			// docblock $ai_panel_hidden o tren) — JS (wpds-ui.js::syncAiPanel()) bat/tat lai class
			// nay khi doi tab client-side, KHONG dong/mo lai panel trong DOM.
			$hide_ai_now = ! $ai_panel || $ai_panel_hidden;
			?>
			<div class="wpds-shell-body<?php echo $hide_ai_now ? ' wpds-shell-no-ai' : ''; ?>">
				<nav class="wpds-shell-sidebar" id="wpds-shell-sidebar" aria-label="<?php esc_attr_e( 'Điều hướng chính', 'html-deploy-studio' ); ?>">
					<ul>
						<?php
						$by_slug = array_column( self::nav_items(), null, 'slug' );
						foreach ( self::nav_groups() as $group ) :
							?>
							<li class="wpds-shell-nav-group-label"><?php echo esc_html( $group['label'] ); ?></li>
							<?php
							foreach ( $group['slugs'] as $slug ) :
								if ( ! isset( $by_slug[ $slug ] ) ) {
									continue;
								}
								$item = $by_slug[ $slug ];
								?>
								<li>
									<?php
									// Nhan menu BOC trong 1 <span> rieng (wpds-shell-nav-link-label) — theo yeu cau
									// truc tiep kem anh chup "thu gọn lỗi": bug that (khong phai do lan sua truoc)
									// — CSS an nhan luc thu gon nham vao "span:not(.wpds-shell-nav-icon)" nhung nhan
									// truoc day la TEXT THO nam truc tiep trong <a>/<span> cha, KHONG boc trong the
									// <span> nao ca, nen khong the nao khop selector do — an KHONG BAO GIO xay ra,
									// sidebar hep lai con 64px nhung van co ca icon LAN chu day du => vo dong, chu
									// bi ep xuong dong. Bug nay co san TU DAU, chi bay gio nut Thu gọn moi o vi tri
									// bam duoc de phat hien (truoc do bi day xuong day man hinh, xem 0.24.2).
									?>
									<?php if ( ! empty( $item['enabled'] ) ) : ?>
										<a class="wpds-shell-nav-link" href="<?php echo esc_url( admin_url( 'admin.php?page=' . $item['slug'] ) ); ?>" <?php echo $item['slug'] === $active_slug ? 'aria-current="page"' : ''; ?>>
											<span class="wpds-shell-nav-icon" aria-hidden="true"><?php self::render_nav_icon( $item['slug'] ); ?></span>
											<span class="wpds-shell-nav-link-label"><?php echo esc_html( $item['label'] ); ?></span>
										</a>
									<?php else : ?>
										<span class="wpds-shell-nav-link-disabled">
											<span class="wpds-shell-nav-icon" aria-hidden="true"><?php self::render_nav_icon( $item['slug'] ); ?></span>
											<span class="wpds-shell-nav-link-label"><?php echo esc_html( $item['label'] ); ?></span>
											<span class="wpds-shell-nav-soon"><?php esc_html_e( 'Sắp có', 'html-deploy-studio' ); ?></span>
										</span>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						<?php endforeach; ?>
						<li>
							<a class="wpds-shell-nav-link" href="<?php echo esc_url( admin_url() ); ?>">
								<span class="wpds-shell-nav-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg></span>
								<span class="wpds-shell-nav-link-label"><?php esc_html_e( 'Quay lại trang quản trị', 'html-deploy-studio' ); ?></span>
							</a>
						</li>
					</ul>
					<?php
					// 08-2026, theo yeu cau truc tiep (kem anh mau) — the thuong hieu nho cuoi sidebar (icon +
					// ten san pham + 1 dong mo ta + so phien ban). Anh mau ghi "v1.2.0" — 1 con so BIA cua
					// cong cu dung ve lai mockup (khong khop bat ky dau moc phat hanh THAT nao cua plugin
					// nay); o day dung DUNG WPDS_VERSION that dang chay thay vi chep nguyen chuoi bia do.
					?>
					<div class="wpds-shell-sidebar-brand">
						<span class="wpds-shell-sidebar-brand-icon" aria-hidden="true"><?php self::render_nav_icon( 'wpds-brand', 18 ); ?></span>
						<span class="wpds-shell-sidebar-brand-name">HTML Deploy Studio</span>
						<span class="wpds-shell-sidebar-brand-tagline"><?php esc_html_e( 'Quản lý & triển khai website WordPress nhanh chóng.', 'html-deploy-studio' ); ?></span>
						<span class="wpds-shell-sidebar-brand-version">v<?php echo esc_html( WPDS_VERSION ); ?></span>
					</div>
					<button type="button" class="wpds-shell-sidebar-collapse" id="wpds-shell-sidebar-collapse">
						<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
						<span class="wpds-shell-sidebar-collapse-label"><?php esc_html_e( 'Thu gọn', 'html-deploy-studio' ); ?></span>
					</button>
				</nav>

				<main id="wpds-shell-main" class="wpds-shell-main wrap wpds-wrap<?php echo esc_attr( $extra_class ); ?>">
					<?php if ( $title !== '' || $header_actions !== '' ) : ?>
						<div class="wpds-shell-main-header">
							<?php if ( $title !== '' ) : ?>
								<h1>
									<?php if ( isset( self::NAV_ICONS[ $active_slug ] ) ) : ?><span class="wpds-shell-main-header-icon" aria-hidden="true"><?php self::render_nav_icon( $active_slug, 30 ); ?></span><?php endif; ?>
									<?php echo esc_html( $title ); ?>
								</h1>
							<?php endif; ?>
							<?php if ( $header_actions !== '' ) : ?><div class="wpds-shell-main-header-actions"><?php echo wp_kses( $header_actions, Html_Allowlist::tags() ); ?></div><?php endif; ?>
						</div>
					<?php endif; ?>
		<?php
		// AI panel (Phase 5) la 1 COT ANH EM cua <main>, KHONG PHAI con ben trong no (xem
		// .wpds-shell-body { display:flex }) — noi dung <main> con lai duoc render_*() cua tung trang
		// in tiep NGAY SAU loi goi nay, nen khong the mo <aside> o day (se lot vao trong <main>). Luu
		// tam vao 1 static property, in that trong render_close() SAU khi </main> da dong.
		self::$ai_context = array( 'project_key' => $ai_project_key, 'post_id' => $ai_post_id, 'panel' => $ai_panel );
	}

	/** @var array{project_key:string,post_id:int,panel:bool} Boi render_open() dat, doc + in AI panel trong render_close() — xem ghi chu tren. */
	private static $ai_context = array( 'project_key' => '', 'post_id' => 0, 'panel' => false );

	/** Dong shell — goi O CUOI moi ham render_*(), thay cho `</div>` cu. */
	public static function render_close() {
		?>
				<?php
				// 08-2026, theo yeu cau truc tiep (kem anh mau) "làm cái footer ở dưới giống như ảnh nhé" —
				// footer thuong hieu cuoi TRANG (khong phai cuoi sidebar, xem ".wpds-shell-sidebar-brand"
				// rieng o do) — in O DAY (render_close(), dung 1 lan cho MOI trang) thay vi lap lai trong
				// tung render_*() rieng le. Anh mau la 1 san pham KHAC — chi lay
				// LAYOUT tham khao: icon+ten+mo ta trai, "nam {nam that} · Made in Vietnam by {doi that}"
				// giua, badge phien ban PHAI la WPDS_VERSION THAT (anh mau ghi "v4.7.7" — so cua san pham
				// khac, khong bia lai). Bo 2 link "Hosting"/"Hỗ trợ" cua anh mau — HTML Deploy Studio chua co
				// dia chi that nao cho 2 muc do, gan link gia se dan toi trang 404/khong lam gi.
				?>
				<footer class="wpds-shell-footer">
					<div class="wpds-shell-footer-brand">
						<span class="wpds-shell-footer-icon" aria-hidden="true"><?php self::render_nav_icon( 'wpds-brand', 16 ); ?></span>
						<span class="wpds-shell-footer-brand-text">
							<strong>HTML Deploy Studio</strong>
							<span><?php esc_html_e( 'Quản lý & triển khai website WordPress nhanh chóng.', 'html-deploy-studio' ); ?></span>
						</span>
					</div>
					<div class="wpds-shell-footer-meta">
						<?php
						echo wp_kses_post(
							sprintf(
								/* translators: 1: năm hiện tại, 2: tên đội ngũ phát triển */
								__( '%1$s · ♥ Made in Vietnam by %2$s', 'html-deploy-studio' ),
								esc_html( date_i18n( 'Y' ) ),
								'<strong>' . esc_html__( 'Mắt Bão', 'html-deploy-studio' ) . '</strong>'
							)
						);
						?>
					</div>
					<div class="wpds-shell-footer-right">
						<span class="wpds-shell-footer-version"><?php Admin_Pages::render_icon( 'zap', 12 ); ?> v<?php echo esc_html( WPDS_VERSION ); ?></span>
					</div>
				</footer>
				</main>
				<?php
				// Panel bien tap CHI in ra khi man hinh do thuc su can (Chi tiet dự án). O cac man
				// khac, khong in gi ca — an bang CSS thi DOM van bi day ra trang, va nguoi doc ma se
				// tuong panel co hoat dong o do.
				if ( ! empty( self::$ai_context['panel'] ) ) {
					AI_Panel::render( self::$ai_context['project_key'], self::$ai_context['post_id'] );
				}
				?>
			</div>
		</div>
		<?php
	}

}
