<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Man hinh "Chi tiet Project" — 5 tab (Overview/Pages/Assets/Deploy/History), dang ky qua
 * hidden submenu (khong hien trong sidebar, giong cach "Layouts" cu tung dung truoc Phase 3 — van
 * vao duoc qua link "Chi tiet" tren Projects grid). Phase 4, xem
 * ~/.claude/plans/twinkling-churning-milner.md. CHI DOC — khong ghi/sua gi cua
 * Deploy_Engine/Html_Import_Engine/Render_Compiler/Region_Classifier/Version_Manager, tai su dung
 * lai cac ham/form da co san (Logs_Table::rollback_button_html(), Meta_Boxes SEO fields...).
 *
 * 3 tab tung co va DA BO (theo yeu cau khach hang, khong phai vi hong): "Performance" (chi hien
 * duration_ms cua lan deploy — 1 con so build-time, khong phai diem hieu nang tai trang), "SEO"
 * (bang chi doc 6 field SEO — van sua duoc nguyen ven trong tab "Sửa" cua AI Copilot, xem
 * Meta_Boxes::seo_field_defs()), va "AI" (chi la 1 o placeholder "Sap co"). Khong xoa du lieu/REST
 * nao theo, chi bo cho hien thi.
 */
class Project_Detail {

	// 09-2026, theo yeu cau truc tiep "đổi các chữ thành tiếng việt hết" — dich 6 nhan tab sang tieng
	// Viet (Overview→Tổng quan, Pages→Trang, Assets→Tài nguyên, Deploy→Triển khai,
	// History→Lịch sử). KHONG doi 6 khoa mang ('overview','pages',...) — do la key noi bo dung trong
	// URL (?tab=...) + logic chon tab active, chi doi PHAN HIEN THI.
	const TABS = array(
		'overview' => 'Tổng quan',
		'pages'    => 'Trang',
		'assets'   => 'Tài nguyên',
		'deploy'   => 'Triển khai',
		'history'  => 'Lịch sử',
	);

	// 09-2026, theo yeu cau truc tiep kem anh mau "thiết kế lại tab giống như ảnh mẫu" — hang tab chinh
	// cua man Deploy Center doi sang dang "pill switcher" co icon truoc moi nhan (giong anh mau: khung
	// bo tron, tab active noi bang nen trang + bong nhe, icon+chu doi mau theo trang thai). Icon dung
	// LAI tu catalog Admin_Pages::render_icon() da co san, khong tao svg moi.
	const TAB_ICONS = array(
		'overview' => 'grid',
		'pages'    => 'file-text',
		'assets'   => 'hard-drive',
		'deploy'   => 'rocket',
		'history'  => 'history',
	);

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$project_key = isset( $_GET['project_key'] ) ? sanitize_text_field( wp_unslash( $_GET['project_key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- chi doc de chon du an nao hien thi, khong ghi gi.
		$project     = $project_key !== '' ? Project_Grouper::get_project( $project_key ) : null;
		// &tab=xxx (vd tu "Sua noi dung" tren Projects grid, mo thang tab Pages) — CHI DOC de chon
		// tab nao active LUC TAI TRANG (khong doi gi hanh vi click sau do, initTabs() trong
		// wpds-ui.js van thuan client-side nhu cu). Key la khong ton tai/thieu -> ve tab dau tien
		// (Overview), giong hanh vi mac dinh truoc day.
		$requested_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- xem ghi chu tren.
		$active_tab    = array_key_exists( $requested_tab, self::TABS ) ? $requested_tab : array_key_first( self::TABS );

		// 09-2026, theo yeu cau truc tiep "ẩn tất cả chỉ giữ lại tab page" (kem mockup redesign tab
		// Overview) — QUAY LAI hanh vi CHI hien panel AI Copilot o tab "Pages" (truoc do co 1 giai
		// doan hien o CA 6 tab theo yeu cau khach hang, xem lich su o docblock $ai_panel_hidden cua
		// Workspace_Shell::render_open()). $ai_panel VAN true (panel van render san trong DOM, tab
		// nao cung giu nguyen canvas/o dang chon khi doi tab — KHONG lam mat gi), chi THEM
		// $ai_panel_hidden = true khi $active_tab khoi tao KHONG PHAI 'pages', de JS
		// (wpds-ui.js::syncAiPanel()) bat lai dung panel ngay khi bam sang tab Pages ma khong tai
		// lai trang.
		Workspace_Shell::render_open( 'wpds-projects', array(
			'title'           => '',
			'extra_class'     => 'wpds-prj-wrap',
			'ai_project_key'  => $project ? $project['project_key'] : '',
			'ai_post_id'      => $project ? self::selected_page_id( $project ) : 0,
			'ai_panel'        => (bool) $project,
			'ai_panel_hidden' => (bool) $project && $active_tab !== 'pages',
		) );

		Admin_Pages::notice();

		if ( ! $project ) {
			?>
			<div class="wpds-ui-card">
				<div class="wpds-ui-state wpds-ui-state-error">
					<div class="wpds-ui-state-icon">⚠️</div>
					<div class="wpds-ui-state-title">Không tìm thấy project</div>
					<p>Project có thể đã bị xoá hoặc đường dẫn không đúng. <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpds-projects' ) ); ?>">← Quay lại Projects</a></p>
				</div>
			</div>
			<?php
			Workspace_Shell::render_close();
			return;
		}

		list( $status_variant, $status_label ) = self::status_parts( $project, $project['display_page']['deploy_row'] );
		?>
		<?php
		// 09-2026, theo yeu cau truc tiep kem anh reference "REDESIGN DEPLOY CENTER HEADER" (spec 31
		// muc) — PHAM VI CHI header (breadcrumb/tieu de/icon/trang thai/mo ta/nut hanh dong/nen/
		// spacing), KHONG dong Pages/Assets/Deployment Status/tab nav/logic/URL. TAI DUNG nguyen 1 bo
		// class hero da co san + da tuong (Admin_Pages::render_page_hero(), dung cho Dashboard/
		// Projects/Deploy Center wizard/Template Library/History/Settings): .wpds-dashboard-header-hero
		// (nen gradient trang→tim rat nhat + border nhe + shadow nhe, da dung y het yeu cau "very light,
		// clean, premium"), .wpds-dashboard-hero-left (icon vuong + tieu de, z-index an toan tren lop
		// minh hoa), .wpds-dashboard-hero-right (khu vuc nut, z-index an toan), va
		// Admin_Pages::render_hero_bg_illustration('projects') (minh hoa nen trang tri co san, vua
		// doi tu private sang public de goi duoc tu day — module 'projects' co san dung y "danh sach
		// the du an + cham trang thai" hop ngu canh 1 project cu the hon la ve rieng 1 minh hoa moi).
		// KHONG goi truc tiep render_page_hero() (ham do khong ho tro status-badge canh tieu de +
		// breadcrumb + subtitle rieng nhu spec can) — tu ghep cung 1 bo class de kiem soat dung cau
		// truc, tranh sua chu ky ham dung chung cho 6 trang khac.
		?>
		<nav class="wpds-prj-breadcrumb" aria-label="Breadcrumb">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=wpds-projects' ) ); ?>"><?php Admin_Pages::render_icon( 'home', 16 ); ?> Projects</a>
			<?php Admin_Pages::render_icon( 'chevron-right', 14 ); ?>
			<span class="wpds-prj-breadcrumb-current"><?php echo esc_html( $project['title'] ); ?></span>
		</nav>
		<div class="wpds-dashboard-header-hero wpds-prj-hero">
			<div class="wpds-dashboard-hero-left wpds-prj-hero-left">
				<div class="wpds-dashboard-hero-icon"><?php Admin_Pages::render_icon( 'rocket', 22 ); ?></div>
				<div>
					<div class="wpds-prj-hero-title-line">
						<h1 class="wpds-dashboard-title wpds-prj-title"><?php echo esc_html( $project['title'] ); ?></h1>
						<span class="wpds-ui-badge wpds-prj-title-status is-<?php echo esc_attr( $status_variant ); ?>"><span class="wpds-ui-project-card-status-dot is-<?php echo esc_attr( $status_variant ); ?>" aria-hidden="true"></span> <?php echo esc_html( $status_label ); ?></span>
					</div>
					<p class="wpds-dashboard-subtitle wpds-prj-subtitle"><?php esc_html_e( 'Quản lý và triển khai project website của bạn.', 'html-deploy-studio' ); ?></p>
				</div>
			</div>
			<?php Admin_Pages::render_hero_bg_illustration( 'projects' ); ?>
		</div>

		<div class="wpds-ui-tabs-list wpds-prj-tabs" data-wpds-ai-panel-sync="wpds-project-tab-pages" data-wpds-url-tab-prefix="wpds-project-tab-">
			<?php foreach ( self::TABS as $key => $label ) : ?>
				<button type="button" class="wpds-ui-tab" aria-selected="<?php echo $key === $active_tab ? 'true' : 'false'; ?>" aria-controls="wpds-project-tab-<?php echo esc_attr( $key ); ?>"><?php Admin_Pages::render_icon( self::TAB_ICONS[ $key ], 17 ); ?> <?php echo esc_html( $label ); ?></button>
				<?php endforeach; ?>
		</div>
		<?php
		foreach ( self::TABS as $key => $label ) :
			?>
			<div class="wpds-ui-tab-panel" id="wpds-project-tab-<?php echo esc_attr( $key ); ?>" <?php echo $key === $active_tab ? '' : 'hidden'; ?>>
				<?php call_user_func( array( __CLASS__, 'render_tab_' . $key ), $project ); ?>
			</div>
			<?php
		endforeach;

		Workspace_Shell::render_close();
	}

	/**
	 * Cham mau + nhan trang thai cua CA PROJECT — dung y het $status_map cua
	 * Admin_Pages::render_project_card() (luoi Projects), tach ra day de tai su dung cho ca pill canh
	 * tieu de (render()) lan the "Trạng thái triển khai" (render_tab_overview()), khong lap lai 2 lan
	 * trong cung 1 file.
	 *
	 * @return array{0:string,1:string} [variant, nhan]
	 */
	private static function status_parts( array $project, $deploy_row ) {
		$status_map = array(
			'success'  => array( 'ok', __( 'Thành công', 'html-deploy-studio' ) ),
			'failed'   => array( 'danger', __( 'Thất bại', 'html-deploy-studio' ) ),
			'pending'  => array( 'warning', __( 'Đang chạy', 'html-deploy-studio' ) ),
			'archived' => array( 'neutral', __( 'Đã lưu trữ', 'html-deploy-studio' ) ),
		);
		if ( $project['status'] === 'trash' ) {
			return array( 'danger', __( 'Thùng rác', 'html-deploy-studio' ) );
		}
		if ( $project['status'] === 'draft' ) {
			return array( 'neutral', 'Draft' );
		}
		if ( $deploy_row && isset( $status_map[ $deploy_row->status ] ) ) {
			return $status_map[ $deploy_row->status ];
		}
		return array( 'neutral', '—' );
	}

	/**
	 * 09-2026, redesign tab Overview theo spec chi tiet truc tiep tu nguoi dung (mockup kem prompt
	 * 21 muc) — MUC TIEU CHI doi UI/UX + tan dung khong gian, KHONG doi tab/logic/API. 4 stat-card DAU
	 * (Loai/So trang/Tao luc/Dung luong) GIU NGUYEN y het nhan+gia tri cu, chi doi icon emoji ->
	 * Admin_Pages::render_icon() cho dong bo voi he thong icon SVG dung khap noi con lai (spec muc 19
	 * "không trộn nhiều style icon"). THEM 4 khoi moi, tat ca deu doc du lieu THAT da co san (khong bia
	 * so lieu): "Thông tin dự án" (URL that + meta that), "Thao tác nhanh" 2x2 (4 link that: Xem
	 * trang/Sửa nội dung — 2 href CU nguyen, Assets — link MOI nhung chi la ?tab=... toi DUNG
	 * 2 tab co san ngay tren cung trang nay), 2 cot "Trang trong dự án"/"Assets" (du lieu tu chinh
	 * $project['pages'] va Project_Grouper::storage_breakdown() moi — quet THAT thu muc assets/, xem
	 * class-project-grouper.php), "Trạng thái triển khai" (deploy_row that cua trang hien thi) +
	 * "Hoạt động gần đây" (gop DB::get_versions_for_page() moi cua TAT CA trang trong project, sap xep
	 * theo thoi gian that).
	 */
	private static function render_tab_overview( array $project ) {
		// display_page (08-2026, sua bug that: du an nhieu trang, nut "Xem trang"/"Sửa nội dung" o day
		// luon tro nham sang trang KHONG PHAI trang chu — xem Project_Grouper::get_all_projects()) —
		// uu tien trang chu THAT SU qua option page_on_front, roi ve $pages[0] neu chua co trang chu
		// nao duoc chon (y het hanh vi cu).
		$page       = $project['display_page'];
		$deploy_row = $page['deploy_row'];
		$detail_url = add_query_arg( array( 'page' => 'wpds-project-detail', 'project_key' => $project['project_key'] ), admin_url( 'admin.php' ) );
		$permalink  = get_permalink( $page['post_id'] );
		list( $status_variant, $status_label ) = self::status_parts( $project, $deploy_row );
		// 09-2026, theo yeu cau truc tiep kem anh chup "Project: Deploy Center chiếm chữ (WP Deploy
		// Studio) ghi nhỏ ở dưới như bên Pages Trang trong dự án" — ten project dai (vd co hau to
		// "(HTML Deploy Studio)") lam tieu de the "Project Information" bi day/xuong dong xau. Tach RIENG
		// phan "(...)" cuoi ten (neu co) ra thanh 1 dong phu nho, GIONG HET kieu tieu de+mo ta cua the
		// Pages/Assets ben canh (section-title + section-sub) — khong doi $project['title'] THAT (van
		// dung nguyen o moi noi khac trong file), chi tach rieng cho HIEN THI o day.
		$project_title_main = $project['title'];
		$project_title_sub  = '';
		if ( preg_match( '/^(.*?)\s*(\([^)]+\))\s*$/u', $project['title'], $wpds_title_parts ) ) {
			$project_title_main = $wpds_title_parts[1];
			$project_title_sub  = $wpds_title_parts[2];
		}
		?>
		<?php
		// 09-2026, theo yeu cau truc tiep "làm giống như trang Dashboard... gọn đơn giản đẹp" — doi 4
		// stat-card sang DUNG 1 kieu voi Dashboard that (.wpds-ui-stat-card-vivid, xem
		// Admin_Pages::render_dashboard_stat_card()) thay vi kieu icon-tile rieng truoc do
		// (.wpds-prj-stat-grid, tu 0.51.41) — dong bo thi giac 2 trang, dung LAI nguyen class CSS co
		// san (khong tao bien the moi) nen tu dong giong het Dashboard khong can CSS rieng.
		?>
		<div class="wpds-ui-stat-grid wpds-prj-stat-grid">
			<div class="wpds-ui-card wpds-ui-stat-card wpds-ui-stat-card-vivid wpds-ui-stat-card-vivid-primary">
				<div class="wpds-dashboard-stat-icon-box wpds-dashboard-stat-icon-box-vivid"><?php Admin_Pages::render_icon( $project['type'] === 'website' ? 'globe' : 'file', 20 ); ?></div>
				<div class="wpds-ui-stat-card-body">
					<div class="wpds-ui-stat-card-label">Loại dự án</div>
					<div class="wpds-ui-stat-card-value"><?php echo esc_html( $project['type'] === 'website' ? 'Website' : 'Landing' ); ?></div>
				</div>
			</div>
			<div class="wpds-ui-card wpds-ui-stat-card wpds-ui-stat-card-vivid wpds-ui-stat-card-vivid-info">
				<div class="wpds-dashboard-stat-icon-box wpds-dashboard-stat-icon-box-vivid"><?php Admin_Pages::render_icon( 'folder', 20 ); ?></div>
				<div class="wpds-ui-stat-card-body">
					<div class="wpds-ui-stat-card-label">Số trang</div>
					<div class="wpds-ui-stat-card-value"><?php echo intval( $project['page_count'] ); ?></div>
				</div>
			</div>
			<div class="wpds-ui-card wpds-ui-stat-card wpds-ui-stat-card-vivid wpds-ui-stat-card-vivid-warning">
				<div class="wpds-dashboard-stat-icon-box wpds-dashboard-stat-icon-box-vivid"><?php Admin_Pages::render_icon( 'calendar', 20 ); ?></div>
				<div class="wpds-ui-stat-card-body">
					<div class="wpds-ui-stat-card-label">Tạo lúc</div>
					<div class="wpds-ui-stat-card-value" style="font-size:20px;"><?php echo esc_html( mysql2date( 'd/m/Y H:i', $project['created_at'] ) ); ?></div>
				</div>
			</div>
			<div class="wpds-ui-card wpds-ui-stat-card wpds-ui-stat-card-vivid wpds-ui-stat-card-vivid-success">
				<div class="wpds-dashboard-stat-icon-box wpds-dashboard-stat-icon-box-vivid"><?php Admin_Pages::render_icon( 'hard-drive', 20 ); ?></div>
				<div class="wpds-ui-stat-card-body">
					<div class="wpds-ui-stat-card-label">Dung lượng assets</div>
					<div class="wpds-ui-stat-card-value"><?php echo esc_html( size_format( Project_Grouper::storage_bytes( $project ) ) ); ?></div>
				</div>
			</div>
		</div>

		<?php
		// 09-2026, TASK 2 — "RESTRUCTURE THE DEPLOY CENTER OVERVIEW INTO ONE UNIFIED 4-COLUMN WORKSPACE"
		// (theo yeu cau truc tiep kem so do ASCII + anh DevTools chi ro cau truc "3+1" cu: 3 the Project/
		// Pages/Assets nam trong .wpds-prj-overview-main > .wpds-prj-workspace, con "Thao tác nhanh" nam
		// RIENG trong .wpds-prj-overview-side — 2 PARENT khac nhau du CSS nhin "giong 4 cot"). Gio GOP
		// THAT: xoa han .wpds-prj-overview-grid/-main/-side, "Thao tác nhanh" tro thanh CON TRUC TIEP THU
		// 4 cua DUNG 1 .wpds-prj-workspace (dem <div class="wpds-prj-workspace"> ... </div> = DUNG 4
		// .wpds-prj-workspace-col, khong hon). Bo class .wpds-ui-card RIENG tren tung cot (khong con 4 the
		// long nhau nua) — .wpds-prj-workspace TU NO thanh 1 khoi "card" DUY NHAT (nen/border/shadow/bo
		// goc, xem components.css), 4 cot ben trong chi cach nhau bang gap (dong bo voi flex-wrap:wrap +
		// gap da dung cho stat-grid o tren — "small gaps" thay vi border-left, vi border-left can biet
		// CHINH XAC vi tri "dau hang" khi wrap theo be rong container that, khong the doan truoc bang
		// media query viewport — dung y het bai hoc rut ra tu cac lan sua responsive truoc do). "Thao tác
		// nhanh" them head icon+tieu de+mo ta GIONG HET Pages/Assets (.wpds-prj-workspace-col-head, icon
		// 'zap' co san trong catalog) thay vi chi 1 dong tieu de tran nhu truoc — dong bo padding/bo cuc
		// ca 4 cot. Du lieu/href/logic 5 thao tac giu NGUYEN 100%, chi doi vi tri DOM + phan head moi.
		?>
		<div class="wpds-prj-workspace">
			<div class="wpds-ui-card wpds-prj-workspace-col wpds-prj-info-card">
				<div class="wpds-prj-info-head">
					<span class="wpds-prj-workspace-col-icon"><?php Admin_Pages::render_icon( 'folder', 16 ); ?></span>
					<div>
						<div class="wpds-prj-section-title">Project: <?php echo esc_html( $project_title_main ); ?></div>
						<?php if ( $project_title_sub !== '' ) : ?><p class="wpds-prj-section-sub"><?php echo esc_html( $project_title_sub ); ?></p><?php endif; ?>
					</div>
				</div>
				<div class="wpds-prj-info-body">
					<div class="wpds-prj-info-thumb"><?php Admin_Pages::render_project_thumb( $project, $page ); ?></div>
					<?php
					// 09-2026, theo yeu cau truc tiep "gọn đơn giản đẹp" (giong tinh than Dashboard) — bo 4
					// field Loại dự án/Số trang/Dung lượng assets/Tạo lúc KHOI day: da hien DUNG 4 stat-card
					// ngay phia tren (trung lap 100%, khong can lap lai lan 2). Chi giu URL that + Trạng
					// thái — 2 thu KHONG co o stat-grid.
					?>
					<div class="wpds-prj-info-fields">
						<?php if ( $permalink ) : ?>
							<div class="wpds-prj-info-field wpds-prj-info-field-url">
								<span class="wpds-prj-info-field-label">Website URL</span>
								<a class="wpds-prj-info-url" href="<?php echo esc_url( $permalink ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $permalink ); ?> <?php Admin_Pages::render_icon( 'external-link', 12 ); ?></a>
							</div>
						<?php endif; ?>
						<div class="wpds-prj-info-field"><span class="wpds-prj-info-field-label"><?php Admin_Pages::render_icon( 'check-circle', 13 ); ?> Trạng thái</span><span class="wpds-prj-info-field-value"><span class="wpds-ui-project-card-status-dot is-<?php echo esc_attr( $status_variant ); ?>" aria-hidden="true"></span> <?php echo esc_html( $status_label ); ?></span></div>
					</div>
				</div>
			</div>

			<div class="wpds-ui-card wpds-prj-workspace-col">
				<div class="wpds-prj-workspace-col-head">
					<div class="wpds-prj-workspace-col-head-title">
						<span class="wpds-prj-workspace-col-icon"><?php Admin_Pages::render_icon( 'file-text', 16 ); ?></span>
						<div>
							<div class="wpds-prj-section-title">Trang</div>
							<p class="wpds-prj-section-sub">Danh sách trang trong dự án</p>
						</div>
					</div>
					<a class="wpds-ui-btn wpds-ui-btn-sm" href="<?php echo esc_url( add_query_arg( array( 'page' => 'wpds-wizard', 'project_id' => $project['project_key'] ), admin_url( 'admin.php' ) ) ); ?>"><?php Admin_Pages::render_icon( 'plus', 14 ); ?> Thêm trang</a>
				</div>
				<?php
				// 09-2026, theo yeu cau truc tiep "bỏ ổ tìm kiếm chỉ hiển thị danh sách page" — bo han o
				// tim kiem + JS loc client-side tuong ung (0.51.45), chi con danh sach trang thuan tuy.
				?>
				<div id="wpds-prj-pages-list">
					<?php foreach ( array_slice( $project['pages'], 0, 5 ) as $wp_page ) :
						list( $pv, $pl ) = self::page_status_parts( $wp_page );
						$page_edit_url = add_query_arg( array( 'tab' => 'pages', 'page_id' => (int) $wp_page['post_id'] ), $detail_url );
						?>
						<div class="wpds-prj-page-row">
							<div class="wpds-prj-page-row-body">
								<span class="wpds-prj-page-row-icon"><?php Admin_Pages::render_icon( 'file-text', 14 ); ?></span>
								<span>
									<strong><?php echo esc_html( $wp_page['post_title'] ); ?></strong>
									<span class="wpds-prj-page-row-meta"><span class="wpds-ui-project-card-status-dot is-<?php echo esc_attr( $pv ); ?>" aria-hidden="true"></span> <?php echo esc_html( $pl ); ?> · Cập nhật: <?php echo esc_html( mysql2date( 'd/m/Y', $wp_page['post_date'] ) ); ?></span>
								</span>
							</div>
							<a class="wpds-ui-btn wpds-ui-btn-sm" href="<?php echo esc_url( $page_edit_url ); ?>">Sửa →</a>
						</div>
					<?php endforeach; ?>
				</div>
				<?php if ( count( $project['pages'] ) > 5 ) : ?>
					<a class="wpds-prj-section-more" href="<?php echo esc_url( add_query_arg( 'tab', 'pages', $detail_url ) ); ?>">Xem tất cả <?php echo count( $project['pages'] ); ?> trang →</a>
				<?php endif; ?>
			</div>

			<div class="wpds-ui-card wpds-prj-workspace-col">
				<div class="wpds-prj-workspace-col-head">
					<div class="wpds-prj-workspace-col-head-title">
						<span class="wpds-prj-workspace-col-icon wpds-prj-workspace-col-icon-success"><?php Admin_Pages::render_icon( 'hard-drive', 16 ); ?></span>
						<div>
							<div class="wpds-prj-section-title">Tài nguyên</div>
							<p class="wpds-prj-section-sub">Dung lượng tài nguyên đã dùng</p>
						</div>
					</div>
					<div class="wpds-prj-assets-total"><?php echo esc_html( size_format( Project_Grouper::storage_bytes( $project ) ) ); ?></div>
				</div>
				<?php
				$breakdown = Project_Grouper::storage_breakdown( $project );
				$total     = max( array_sum( $breakdown ), 1 );
				$rows      = array(
					'images' => __( 'Images', 'html-deploy-studio' ),
					'css'    => 'CSS',
					'js'     => 'JavaScript',
					'other'  => __( 'Khác', 'html-deploy-studio' ),
				);
				foreach ( $rows as $key => $label ) :
					$bytes = $breakdown[ $key ];
					$pct   = round( ( $bytes / $total ) * 100 );
					?>
					<div class="wpds-prj-asset-row">
						<div class="wpds-prj-asset-row-labels"><span><?php echo esc_html( $label ); ?></span><span><?php echo esc_html( size_format( $bytes ) ); ?></span></div>
						<div class="wpds-prj-asset-bar"><div class="wpds-prj-asset-bar-fill wpds-prj-asset-bar-<?php echo esc_attr( $key ); ?>" style="width:<?php echo esc_attr( $pct ); ?>%;"></div></div>
					</div>
				<?php endforeach; ?>
				<a class="wpds-prj-section-more" href="<?php echo esc_url( add_query_arg( 'tab', 'assets', $detail_url ) ); ?>">Quản lý Assets →</a>
			</div>

			<div class="wpds-ui-card wpds-prj-workspace-col">
				<div class="wpds-prj-workspace-col-head">
					<div class="wpds-prj-workspace-col-head-title">
						<span class="wpds-prj-workspace-col-icon"><?php Admin_Pages::render_icon( 'zap', 16 ); ?></span>
						<div>
							<div class="wpds-prj-section-title">Thao tác nhanh</div>
							<p class="wpds-prj-section-sub">Truy cập nhanh các chức năng</p>
						</div>
					</div>
				</div>
				<?php
				// 09-2026, theo yeu cau truc tiep "1 thao tác 1 hàng ngang, 4 thao tác 4 hàng... hoặc chủ
				// động thêm thao tác có ích vào" — doi tu luoi 2x2 sang danh sach DOC (moi hang 1 thao
				// tac, .wpds-prj-quick-grid doi display sang cot). Them 1 thao tac THAT thu 5 "Lịch sử" —
				// tab History co san ngay tren cung trang nay, chua co link tat nao toi no o cot phu nay.
				?>
				<div class="wpds-prj-quick-grid">
					<a class="wpds-prj-quick-action" href="<?php echo esc_url( $permalink ); ?>" target="_blank" rel="noopener noreferrer">
						<span class="wpds-prj-quick-action-icon"><?php Admin_Pages::render_icon( 'eye', 16 ); ?></span>
						<span class="wpds-prj-quick-action-text"><strong>Xem trang</strong><span>Mở website ở tab mới</span></span>
					</a>
					<a class="wpds-prj-quick-action" href="<?php echo esc_url( get_edit_post_link( $page['post_id'] ) ); ?>">
						<span class="wpds-prj-quick-action-icon"><?php Admin_Pages::render_icon( 'edit', 16 ); ?></span>
						<span class="wpds-prj-quick-action-text"><strong>Sửa nội dung</strong><span>Chỉnh sửa nội dung trang</span></span>
					</a>
					<a class="wpds-prj-quick-action" href="<?php echo esc_url( add_query_arg( 'tab', 'assets', $detail_url ) ); ?>">
						<span class="wpds-prj-quick-action-icon"><?php Admin_Pages::render_icon( 'hard-drive', 16 ); ?></span>
						<span class="wpds-prj-quick-action-text"><strong>Tài nguyên</strong><span>Xem dung lượng ảnh, CSS, JS</span></span>
					</a>
					<a class="wpds-prj-quick-action" href="<?php echo esc_url( add_query_arg( 'tab', 'history', $detail_url ) ); ?>">
						<span class="wpds-prj-quick-action-icon"><?php Admin_Pages::render_icon( 'history', 16 ); ?></span>
						<span class="wpds-prj-quick-action-text"><strong>Lịch sử</strong><span>Xem các phiên bản đã triển khai</span></span>
					</a>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Tab "Pages" = LIVE CANVAS, khong con gi khac. Khung "Website Blueprint" (danh sach section +
	 * link "Sửa →" nhay toi block editor) tung nam tren dau tab nay DA BO theo yeu cau khach hang:
	 * no lap lai dung viec ma canvas ben duoi lam truc quan hon, va chiem het man hinh dau tien.
	 *
	 * Canvas la 1 <iframe> tro thang toi trang that kem ?wpds_editor=1 (xem Live_Canvas) — bam vao
	 * chu/anh trong do thi tab "Sửa" cua panel AI ben phai mo ra dung o day. Dat canvas TRONG tab
	 * nay thay vi 1 man rieng la co chu dich: panel AI Copilot chi ton tai trong Workspace_Shell,
	 * tach ra man rieng la mat luon "sua gi thay ngay do" — thu duy nhat khien cai nay dang lam
	 * thay vi cai 1 page builder co san.
	 *
	 * CHI dung trang CONG KHAI DUOC moi co canvas — trang draft/trash khong khop main query cua
	 * WordPress nen Front_Renderer tra 404 THAT, nhung ca hai van con permalink hop le (dang
	 * ?page_id=N) nen truoc day tab nay van nhung 1 iframe roi de no hien trang 404 im lang (loi
	 * that da gap: 2 project Landing Page trong Thung rac). Dung DUNG dieu kien ma
	 * Admin_Pages::render_project_card() dang dung cho thumbnail, khong bia them quy tac rieng.
	 */
	/**
	 * Trang DANG MO trong Live Canvas cua tab Pages.
	 *
	 * Truoc day tab Pages do 1 canvas cho MOI trang cua du an, xep chong nhau. Voi du an 1 trang thi
	 * khong sao, nhung tu khi deploy them duoc trang vao du an (nut "＋ Thêm trang" o tab Deploy) thi
	 * mo tab Pages se nap dong thoi N iframe trang that — nang, va AI Copilot ben phai thi chi bam
	 * duoc vao 1 post_id nen 2 canvas con lai bam vao dau cung luu nham trang. Gio moi luc chi mo 1
	 * trang, chon bang ?page_id= tren chinh danh sach trang.
	 *
	 * Chi nhan post_id THUOC du an dang mo — ?page_id= la tham so tu URL, khong duoc de no tro sang
	 * trang cua du an khac (hoac bai bat ky) roi sua nham.
	 */
	private static function selected_page_id( array $project ) {
		$requested = isset( $_GET['page_id'] ) ? absint( $_GET['page_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- chi chon trang de hien thi, khong ghi gi.
		$first     = 0;
		foreach ( $project['pages'] as $page ) {
			$pid = (int) $page['post_id'];
			if ( $requested && $pid === $requested ) {
				return $pid;
			}
			// Uu tien trang xem duoc that (canvas can trang cong khai) — trang nhap/thung rac de sau.
			if ( ! $first && ! in_array( $page['post_status'], array( 'draft', 'trash' ), true ) ) {
				$first = $pid;
			}
		}
		// $requested rong (chua mo trang nao) HOAC KHONG khop trang nao cua du an nay (vong lap tren) —
		// ca 2 truong hop deu roi ve mac dinh giong het nhau, dung y het logic cu (khong bao gio tra ve
		// 1 post_id NGOAI du an nay, chi la lang le dung mac dinh thay vi bao loi — giu dung tinh than
		// "khong duoc de ?page_id tro sang trang cua du an khac" o docblock tren).
		//
		// display_page (08-2026, sua bug that: du an nhieu trang, tab "Sửa" mac dinh mo nham trang
		// KHONG PHAI trang chu) — uu tien trang chu THAT SU, NHUNG chi khi no thuc su xem duoc (con
		// draft/trash thi van roi ve $first nhu logic cu, khong ep mo 1 trang khong xem duoc).
		$display_page = $project['display_page'];
		if ( ! in_array( $display_page['post_status'], array( 'draft', 'trash' ), true ) ) {
			return (int) $display_page['post_id'];
		}
		return $first ? $first : (int) $project['pages'][0]['post_id'];
	}

	private static function render_tab_pages( array $project ) {
		$selected = self::selected_page_id( $project );

		foreach ( $project['pages'] as $page ) :
			if ( (int) $page['post_id'] !== $selected ) {
				continue;
			}
			$permalink  = get_permalink( $page['post_id'] );
			$viewable   = $permalink && ! in_array( $page['post_status'], array( 'draft', 'trash' ), true );
			$canvas_url = $viewable ? add_query_arg( Live_Canvas::QUERY_FLAG, '1', $permalink ) : '';

			// Trang deploy TU TRUOC khi co Block_Detector (hoac HTML luc do khong co khoi nao dat
			// chuan tu nhan dien) co so do field RONG: bam vao canvas khong o nao sang len, va khong
			// 1 dong nao giai thich tai sao — day dung la trieu chung "0 ô có thể sửa". Hoi
			// Field_REST_Controller::schema() chu khong doc thang postmeta _wpds_field_schema: chi ham
			// do moi co duong cuu ho dung lai so do tu file PHP da compile, tuc con so dem o day KHONG
			// the lech voi thu canvas/AI Copilot thuc su doc duoc.
			$has_fields = ! empty( Field_REST_Controller::schema( (int) $page['post_id'] ) );
			?>
			<?php if ( $canvas_url ) : ?>
				<div class="wpds-ui-card wpds-canvas" id="wpds-project-canvas" data-wpds-canvas data-post-id="<?php echo intval( $page['post_id'] ); ?>" data-canvas-url="<?php echo esc_attr( $canvas_url ); ?>">
					<div class="wpds-canvas-bar">
						<span class="wpds-canvas-bar-title">Trình sửa trực quan<?php echo count( $project['pages'] ) > 1 ? ' — ' . esc_html( $page['post_title'] ) : ''; ?></span>
						<span class="wpds-canvas-status" data-wpds-canvas-status>Đang tải trang…</span>
						<div class="wpds-canvas-bar-tools">
							<div class="wpds-canvas-devices" role="group" aria-label="Khổ màn hình">
								<button type="button" class="wpds-canvas-device is-active" data-wpds-canvas-device="desktop" data-width="1280">Desktop</button>
								<button type="button" class="wpds-canvas-device" data-wpds-canvas-device="tablet" data-width="820">Tablet</button>
								<button type="button" class="wpds-canvas-device" data-wpds-canvas-device="mobile" data-width="390">Mobile</button>
							</div>
							<?php
							// LUON hien, o ca 2 che do (yeu cau khach hang): tai ve .zip gom index.html da render
							// kem noi dung hien tai + thu muc assets cua trang, duong dan asset doi thanh tuong
							// doi nen giai nen ra mo bang trinh duyet la chay. Day la 1 file tai ve nen phai la
							// link bam thang (trinh duyet tu xu ly Content-Disposition), khong di duong REST —
							// xem Plugin::handle_download_source_submit().
							$download_url = wp_nonce_url(
								add_query_arg(
									array( 'action' => 'wpds_download_source', 'post_id' => (int) $page['post_id'] ),
									admin_url( 'admin-post.php' )
								),
								'wpds_download_source_' . (int) $page['post_id']
							);
							?>
							<a class="wpds-ui-btn wpds-ui-btn-sm" href="<?php echo esc_url( $download_url ); ?>">⤓ Tải source</a>
							<a class="wpds-ui-btn wpds-ui-btn-sm" href="<?php echo esc_url( $permalink ); ?>" target="_blank" rel="noopener noreferrer">Xem trang ↗</a>
							<button type="button" class="wpds-ui-btn wpds-ui-btn-sm" data-wpds-canvas-reload>Tải lại</button>
							<?php if ( ! $has_fields ) : ?>
								<?php
								// Nut nay CHI hien khi trang thuc su 0 o sua duoc. Trang DA co field ma quet
								// lai la hong: field_key duoc danh so auto_N theo thu tu DOM (xem
								// Block_Detector), quet lai lam ca day so lech di va postmeta dang luu tro
								// nham o khac — mat noi dung khach da sua ma khong bao gi. Handler dung lai
								// admin_post_wpds_enable_block_editing + nonce da co san tu truoc trong
								// Plugin::handle_enable_block_editing_submit(), khong them duong ghi moi nao.
								?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0;">
									<input type="hidden" name="action" value="wpds_enable_block_editing">
									<input type="hidden" name="post_id" value="<?php echo intval( $page['post_id'] ); ?>">
									<input type="hidden" name="project_key" value="<?php echo esc_attr( $project['project_key'] ); ?>">
									<?php wp_nonce_field( 'wpds_enable_block_editing' ); ?>
									<button type="submit" class="wpds-ui-btn wpds-ui-btn-sm wpds-ui-btn-primary">Bật sửa từng khối</button>
								</form>
							<?php endif; ?>
						</div>
					</div>
					<?php
					// 3 lop, moi lop 1 viec — tach ra vi truoc day gop lam 1 nen o kho Tablet/Mobile khung
					// xem truoc dinh sat le trai, chua 2/3 man hinh trong khong:
					//   .wpds-canvas-stage    : san khau, can giua + nen xam de thay ro ranh gioi thiet bi.
					//   [data-wpds-canvas-viewport] : KHUNG THIET BI, mang kich thuoc DA THU NHO (width*scale)
					//                          nen can giua bang flex moi dung — iframe ben trong tuy bi
					//                          transform:scale() nhung o lop bo cuc no van chiem dung be
					//                          ngang goc (vd 1280px), can giua theo no la lech.
					//   iframe                : khung nhin that, giu nguyen be ngang goc.
					?>
					<div class="wpds-canvas-stage" data-wpds-canvas-stage>
						<div class="wpds-canvas-viewport" data-wpds-canvas-viewport data-device="desktop">
							<iframe title="Xem trước và sửa nội dung trang" data-wpds-canvas-frame src="<?php echo esc_url( $canvas_url ); ?>"></iframe>
						</div>
					</div>
					<?php if ( $has_fields ) : ?>
						<p class="wpds-canvas-hint">Bấm vào chữ hoặc ảnh trên trang để chọn ô cần sửa — nội dung ô đó hiện ở tab <strong>Sửa</strong> bên phải.</p>
					<?php else : ?>
						<p class="wpds-canvas-hint">Trang này <strong>chưa có ô nào sửa được</strong> — bấm vào chữ trên bản xem trước sẽ không mở được gì. Bấm <strong>Bật sửa từng khối</strong> ở thanh phía trên để quét lại đúng nội dung đang hiển thị và tự nhận diện các khối sửa được (trang deploy từ bản cũ thường rơi vào trường hợp này).</p>
					<?php endif; ?>
				</div>
			<?php else : ?>
				<div class="wpds-ui-card" id="wpds-project-canvas">
					<div class="wpds-ui-state">
						<div class="wpds-ui-state-icon">🚫</div>
						<div class="wpds-ui-state-title">Chưa sửa được trang này</div>
						<p><strong><?php echo esc_html( $page['post_title'] ); ?></strong> đang ở trạng thái <?php echo esc_html( $page['post_status'] === 'trash' ? 'Thùng rác' : 'Bản nháp' ); ?> nên không hiển thị công khai — trình sửa trực quan cần trang xem được thật thì mới nhúng vào được.</p>
						<?php
						// Trang trong Thung rac KHONG con link Sua (WordPress chan sua bai da xoa,
						// get_edit_post_link() tra rong) — chi tro ve dung danh sach Thung rac de con
						// duong khoi phuc; trang nhap thi mo thang man Edit Page nhu binh thuong.
						$manage_url = $page['post_status'] === 'trash'
							? admin_url( 'edit.php?post_status=trash&post_type=page' )
							: get_edit_post_link( $page['post_id'] );
						?>
						<?php if ( $manage_url ) : ?>
							<p><a class="wpds-ui-btn wpds-ui-btn-primary" href="<?php echo esc_url( $manage_url ); ?>"><?php echo $page['post_status'] === 'trash' ? 'Mở Thùng rác để khôi phục →' : 'Mở trang trong WordPress →'; ?></a></p>
						<?php endif; ?>
					</div>
				</div>
			<?php endif; ?>
			<?php
		endforeach;

		// Danh sach trang nam DUOI canvas (yeu cau khach hang): canvas moi la cho lam viec cua tab nay,
		// de danh sach o tren bien man hinh dau tien thanh 1 bang dieu huong. Van chi hien khi du an co
		// tu 2 trang tro len — du an 1 trang thi danh sach chi lap lai chinh trang dang mo.
		if ( count( $project['pages'] ) > 1 ) {
			self::render_project_pages_card( $project, $selected );
		}
	}

	/**
	 * Ngu canh cho Admin_Pages::render_project_thumb() o muc TUNG TRANG.
	 *
	 * render_project_thumb() va project_thumb_capture_url() von nhan 1 mang PROJECT, va 2 khoa chung
	 * doc — 'status' (co chup duoc anh khong) va 'title' (alt) — la du lieu CUA CA DU AN. Dua thang
	 * $project vao thi 1 trang trong Thung rac van bi coi la chup duoc (vi du an dang publish), va moi
	 * the deu mang alt trung ten du an. De len dung 2 khoa do, GIU NGUYEN 'type' (Website/Landing la
	 * thuoc tinh cua du an, khong phai cua trang) — va tuyet doi khong sao chep lai markup o anh ra day.
	 */
	private static function page_thumb_context( array $project, array $page ) {
		return array_merge( $project, array(
			'status' => $page['post_status'],
			'title'  => $page['post_title'],
		) );
	}

	/**
	 * Cham mau + nhan trang thai cua 1 TRANG.
	 *
	 * Co y KHAC chu voi hang trang thai cua the du an ngoai luoi Projects (o do "success" doc la "Thành
	 * công" — dung, vi dang noi ve LAN DEPLOY). O day nguoi dung dang xem cac trang cua chinh du an ho
	 * vua mo, cai ho can biet la trang co dang chay hay khong. Dung lai dung bo bien the mau
	 * .is-{ok|warning|danger|neutral} da co, khong them mau moi.
	 *
	 * @return array{0:string,1:string} [variant, nhan]
	 */
	private static function page_status_parts( array $page ) {
		if ( $page['post_status'] === 'trash' ) {
			return array( 'danger', __( 'Thùng rác', 'html-deploy-studio' ) );
		}
		if ( $page['post_status'] === 'draft' ) {
			return array( 'neutral', __( 'Bản nháp', 'html-deploy-studio' ) );
		}
		$row = $page['deploy_row'];
		if ( ! $row ) {
			return array( 'neutral', '—' );
		}
		switch ( $row->status ) {
			case 'success':
				return array( 'ok', __( 'Đang hiển thị', 'html-deploy-studio' ) );
			case 'pending':
				return array( 'warning', __( 'Đang deploy', 'html-deploy-studio' ) );
			case 'failed':
				return array( 'danger', __( 'Deploy lỗi', 'html-deploy-studio' ) );
			case 'archived':
				return array( 'neutral', __( 'Đã lưu trữ', 'html-deploy-studio' ) );
		}
		return array( 'neutral', '—' );
	}

	/**
	 * Danh sách trang của dự án — mỗi trang 1 thẻ, dùng bộ thẻ của lưới Projects
	 * (Admin_Pages::render_project_card()).
	 */
	private static function render_project_pages_card( array $project, $selected ) {
		$add_url   = add_query_arg( array( 'page' => 'wpds-wizard', 'project_id' => $project['project_key'] ), admin_url( 'admin.php' ) );
		$base_url  = add_query_arg( array( 'page' => 'wpds-project-detail', 'project_key' => $project['project_key'], 'tab' => 'pages' ), admin_url( 'admin.php' ) );
		$post_url  = admin_url( 'admin-post.php' );
		// Trang GOC cua du an = trang cu nhat = phan tu CUOI ($project['pages'] xep moi nhat truoc, xem
		// Project_Grouper). Xoa trang nay la doi ten ca du an, nen phai bao truoc trong hop xac nhan.
		$anchor_id = (int) $project['pages'][ count( $project['pages'] ) - 1 ]['post_id'];
		?>
		<?php // id: moc cho nut "Chọn trang để sửa nội dung" ben panel AI cuon toi (xem wpds-canvas-editor.js). ?>
		<div class="wpds-project-pages" id="wpds-project-pages">
			<div class="wpds-project-pages-header">
				<h2>Trang trong dự án (<?php echo count( $project['pages'] ); ?>)</h2>
				<a class="wpds-ui-btn wpds-ui-btn-sm" href="<?php echo esc_url( $add_url ); ?>">＋ Thêm trang</a>
			</div>

			<div class="wpds-ui-project-grid">
				<?php
				foreach ( $project['pages'] as $page ) :
					$pid       = (int) $page['post_id'];
					$is_open   = $pid === (int) $selected;
					$is_trash  = $page['post_status'] === 'trash';
					$permalink = get_permalink( $pid );
					// DUNG dieu kien ma canvas (render_tab_pages) va o anh (project_thumb_capture_url)
					// dang dung — khong bia them quy tac rieng cho man nay.
					$viewable  = $permalink && ! in_array( $page['post_status'], array( 'draft', 'trash' ), true );
					$ctx       = self::page_thumb_context( $project, $page );
					$path      = $viewable ? wp_parse_url( $permalink, PHP_URL_PATH ) : '';
					list( $variant, $label ) = self::page_status_parts( $page );
					$confirm_delete = sprintf(
						'Toàn bộ bản deploy, thư mục phiên bản trên máy chủ và ảnh chụp của trang “%s” sẽ bị xoá. Không thể hoàn tác.',
						$page['post_title']
					);
					if ( $pid === $anchor_id ) {
						$confirm_delete .= ' Đây là trang gốc của dự án — sau khi xoá, tên của dự án sẽ lấy theo trang cũ nhất còn lại.';
					}
					?>
					<div class="wpds-ui-card wpds-ui-project-card">
						<?php Admin_Pages::render_project_thumb( $ctx, $page, $is_open, __( 'Đang mở để sửa', 'html-deploy-studio' ) ); ?>
						<div class="wpds-ui-project-card-body">
							<div class="wpds-ui-project-card-title"><?php echo esc_html( $page['post_title'] ); ?></div>
							<?php if ( $path ) : ?>
								<a class="wpds-ui-project-card-path" href="<?php echo esc_url( $permalink ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $path ); ?></a>
							<?php endif; ?>
							<div class="wpds-ui-project-card-status">
								<span class="wpds-ui-project-card-status-dot is-<?php echo esc_attr( $variant ); ?>" aria-hidden="true"></span>
								<span><?php echo esc_html( $label ); ?></span>
								<span class="wpds-ui-project-card-status-date"><?php echo esc_html( mysql2date( 'd/m/Y', $page['post_date'] ) ); ?></span>
							</div>

							<div class="wpds-ui-project-card-actions">
								<?php if ( $is_trash ) : ?>
									<?php // Trang trong Thung rac: viec duy nhat co nghia la dua no tro lai. ?>
									<form class="wpds-ui-project-card-actions-main" method="post" action="<?php echo esc_url( $post_url ); ?>">
										<input type="hidden" name="action" value="wpds_untrash_page">
										<input type="hidden" name="post_id" value="<?php echo (int) $pid; ?>">
										<input type="hidden" name="page_key" value="<?php echo esc_attr( $page['page_key'] ); ?>">
										<input type="hidden" name="project_key" value="<?php echo esc_attr( $project['project_key'] ); ?>">
										<input type="hidden" name="current_page_id" value="<?php echo (int) $selected; ?>">
										<?php wp_nonce_field( 'wpds_untrash_page_' . $pid ); ?>
										<button type="submit" class="wpds-ui-btn wpds-ui-btn-primary" style="width:100%;justify-content:center;">↺ Khôi phục</button>
									</form>
								<?php elseif ( $is_open ) : ?>
									<?php // Trang dang mo: canvas nam NGAY TREN, cuon len chu khong tai lai dung man hinh do. ?>
									<a class="wpds-ui-btn wpds-ui-project-card-actions-main" href="#wpds-project-canvas"><?php Admin_Pages::render_icon( 'edit', 14 ); ?> Sửa nội dung</a>
								<?php else : ?>
									<a class="wpds-ui-btn wpds-ui-project-card-actions-main" href="<?php echo esc_url( add_query_arg( 'page_id', $pid, $base_url ) ); ?>"><?php Admin_Pages::render_icon( 'edit', 14 ); ?> Sửa nội dung</a>
								<?php endif; ?>

								<div class="wpds-ui-dropdown wpds-ui-project-card-actions-main">
									<button type="button" class="wpds-ui-btn" data-wpds-dropdown-trigger>Chi tiết <?php Admin_Pages::render_icon( 'chevron-down', 14 ); ?></button>
									<div class="wpds-ui-dropdown-menu" hidden>
										<?php if ( $viewable ) : ?>
											<a class="wpds-ui-dropdown-item" href="<?php echo esc_url( $permalink ); ?>" target="_blank" rel="noopener noreferrer"><?php Admin_Pages::render_icon( 'eye', 14 ); ?> Xem trực tiếp</a>
										<?php endif; ?>
										<?php
										$has_read_items = $viewable || $is_trash;
										?>
										<?php if ( $is_trash ) : ?>
											<a class="wpds-ui-dropdown-item" href="<?php echo esc_url( admin_url( 'edit.php?post_status=trash&post_type=page' ) ); ?>"><?php Admin_Pages::render_icon( 'file-text', 14 ); ?> Mở Thùng rác trong WordPress</a>
										<?php endif; ?>

										<?php if ( $has_read_items ) : ?>
											<div class="wpds-ui-dropdown-divider"></div>
										<?php endif; ?>

										<?php if ( $is_trash ) : ?>
											<form method="post" action="<?php echo esc_url( $post_url ); ?>"
												data-wpds-confirm="<?php echo esc_attr( $confirm_delete ); ?>"
												data-wpds-confirm-title="Xoá vĩnh viễn trang này?"
												data-wpds-confirm-ok="Xoá vĩnh viễn"
												data-wpds-confirm-cancel="Hủy"
												data-wpds-confirm-tone="danger">
												<input type="hidden" name="action" value="wpds_delete_page">
												<input type="hidden" name="post_id" value="<?php echo (int) $pid; ?>">
												<input type="hidden" name="page_key" value="<?php echo esc_attr( $page['page_key'] ); ?>">
												<input type="hidden" name="project_key" value="<?php echo esc_attr( $project['project_key'] ); ?>">
												<input type="hidden" name="current_page_id" value="<?php echo (int) $selected; ?>">
												<?php wp_nonce_field( 'wpds_delete_page_' . $page['page_key'] ); ?>
												<button type="submit" class="wpds-ui-dropdown-item button-link-delete"><?php Admin_Pages::render_icon( 'trash', 14 ); ?> Xoá vĩnh viễn</button>
											</form>
										<?php else : ?>
											<form method="post" action="<?php echo esc_url( $post_url ); ?>"
												data-wpds-confirm="<?php echo esc_attr( sprintf( 'Trang “%s” sẽ không còn hiển thị công khai và biến mất khỏi menu website. Bạn khôi phục lại được bất kỳ lúc nào từ chính danh sách này.', $page['post_title'] ) ); ?>"
												data-wpds-confirm-title="Chuyển trang vào Thùng rác?"
												data-wpds-confirm-ok="Chuyển vào Thùng rác"
												data-wpds-confirm-cancel="Giữ nguyên"
												data-wpds-confirm-tone="warning">
												<input type="hidden" name="action" value="wpds_trash_page">
												<input type="hidden" name="post_id" value="<?php echo (int) $pid; ?>">
												<input type="hidden" name="page_key" value="<?php echo esc_attr( $page['page_key'] ); ?>">
												<input type="hidden" name="project_key" value="<?php echo esc_attr( $project['project_key'] ); ?>">
												<input type="hidden" name="current_page_id" value="<?php echo (int) $selected; ?>">
												<?php wp_nonce_field( 'wpds_trash_page_' . $pid ); ?>
												<button type="submit" class="wpds-ui-dropdown-item button-link-delete"><?php Admin_Pages::render_icon( 'trash', 14 ); ?> Chuyển vào Thùng rác</button>
											</form>
										<?php endif; ?>
									</div>
								</div>
							</div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<p class="description">
				Menu ở header lấy <strong>đúng menu bạn gán vào vị trí “Menu chính”</strong> trong WordPress — plugin không tự sinh menu riêng nữa.
				<a href="<?php echo esc_url( admin_url( 'nav-menus.php' ) ); ?>">Chỉnh menu trong Giao diện → Menu →</a>
			</p>
		</div>
		<?php
	}

	/**
	 * Tab "Tài nguyên" — TASK "REDESIGN THE TÀI NGUYÊN / ASSETS TAB" (theo yeu cau truc tiep kem anh
	 * mau). Truoc day chi liet ke DUONG DAN file (khong size/ngay, khong loc/tim, khong thao tac) —
	 * gio la 1 "Asset Manager" that su: bang file THAT (ten/loai/dung luong/cap nhat/thao tac, doc
	 * THAT tu dia qua Project_Grouper::asset_file_rows(), khong bia so lieu), filter/search phia
	 * client, + sidebar "Hướng dẫn quản lý tài nguyên" (tinh, hoi dap tai cho — KHONG mo URL/modal gia).
	 *
	 * PHAM VI: chi tab nay. Header/breadcrumb/tabs/logic scan-doc/tai-len/xoa/quyen HAN deu KHONG doi —
	 * Xem/Tải dung THANG wpds_asset_url() cong khai da co san (URL nay CHINH LA URL trang that dang
	 * dung de tai css/js/anh, khong phai API moi); KHONG them nut Xóa (chua co backend xoa 1 file rieng
	 * le — xac nhan qua khao sat code, xem ghi chu trong asset_file_rows()).
	 */
	private static function render_tab_assets( array $project ) {
		?>
		<div class="wpds-assets-layout">
			<div class="wpds-assets-main">
				<?php foreach ( $project['pages'] as $page ) : ?>
					<?php self::render_assets_manager_card( $project, $page ); ?>
				<?php endforeach; ?>
			</div>
			<?php self::render_assets_guide(); ?>
		</div>
		<?php
	}

	/** 1 the "Asset Manager" cho 1 TRANG (project nhieu trang thi lap lai, moi trang 1 the — trang nao
	 *  cung co thu muc assets/ RIENG theo version dang chay cua no, khong gop chung). */
	private static function render_assets_manager_card( array $project, array $page ) {
		$rows = Project_Grouper::asset_file_rows( $page );

		$counts = array( 'css' => 0, 'js' => 0, 'image' => 0, 'other' => 0 );
		$total_bytes  = 0;
		$latest_mtime = 0;
		foreach ( $rows as $row ) {
			$counts[ $row['type'] ]++;
			$total_bytes += $row['bytes'];
			if ( $row['mtime'] > $latest_mtime ) {
				$latest_mtime = $row['mtime'];
			}
		}
		$total_files = count( $rows );

		$reload_url = add_query_arg(
			array( 'page' => 'wpds-project-detail', 'project_key' => $project['project_key'], 'tab' => 'assets' ),
			admin_url( 'admin.php' )
		);

		$type_label = array( 'css' => 'CSS', 'js' => 'JavaScript', 'image' => 'Image', 'other' => __( 'Khác', 'html-deploy-studio' ) );
		$type_icon  = array( 'css' => 'file-text', 'js' => 'braces', 'image' => 'image', 'other' => 'file' );
		?>
		<div class="wpds-ui-card wpds-assets-card" data-wpds-assets-card>
			<div class="wpds-assets-header">
				<div class="wpds-assets-header-title">
					<span class="wpds-prj-workspace-col-icon"><?php Admin_Pages::render_icon( 'folder', 18 ); ?></span>
					<div>
						<div class="wpds-prj-section-title"><?php echo esc_html( $page['post_title'] ); ?></div>
						<p class="wpds-prj-section-sub">
							<?php
							/* translators: %d: số file CSS */
							printf( esc_html__( 'CSS: %d', 'html-deploy-studio' ), intval( $counts['css'] ) );
							if ( $counts['image'] ) {
								/* translators: %d: số lượng hình ảnh */
								printf( esc_html__( ' · Images: %d', 'html-deploy-studio' ), intval( $counts['image'] ) );
							}
							if ( $counts['other'] ) {
								/* translators: %d: số lượng file khác */
								printf( esc_html__( ' · Khác: %d', 'html-deploy-studio' ), intval( $counts['other'] ) );
							}
							/* translators: %s: dung lượng đã định dạng (vd "1.2 MB") */
							printf( esc_html__( ' · Tổng dung lượng: %s', 'html-deploy-studio' ), esc_html( size_format( $total_bytes ) ) );
							?>
						</p>
					</div>
				</div>
				<div class="wpds-assets-header-actions">
					<a class="wpds-ui-btn wpds-ui-btn-sm" href="<?php echo esc_url( $reload_url ); ?>"><?php Admin_Pages::render_icon( 'rotate-ccw', 14 ); ?> <?php esc_html_e( 'Quét lại tài nguyên', 'html-deploy-studio' ); ?></a>
					<?php if ( $latest_mtime ) : ?>
						<span class="wpds-assets-updated">
							<?php
							/* translators: %s: thời điểm cập nhật lần cuối */
							printf( esc_html__( 'Cập nhật lần cuối: %s', 'html-deploy-studio' ), esc_html( wp_date( 'd/m/Y H:i', $latest_mtime ) ) );
							?>
						</span>
					<?php endif; ?>
				</div>
			</div>

			<?php if ( ! $total_files ) : ?>
				<div class="wpds-ui-state wpds-assets-empty">
					<div class="wpds-ui-state-icon"><?php Admin_Pages::render_icon( 'folder', 32 ); ?></div>
					<div class="wpds-ui-state-title"><?php esc_html_e( 'Chưa có tài nguyên', 'html-deploy-studio' ); ?></div>
					<p><?php esc_html_e( 'Các file CSS, JavaScript hoặc hình ảnh sẽ xuất hiện ở đây sau khi trang được triển khai.', 'html-deploy-studio' ); ?></p>
				</div>
			<?php else : ?>
				<div class="wpds-assets-filters" role="group" aria-label="<?php esc_attr_e( 'Lọc theo loại tài nguyên', 'html-deploy-studio' ); ?>">
					<button type="button" class="wpds-assets-filter is-active" data-wpds-assets-filter="all"><?php
						/* translators: %d: tổng số file */
						printf( esc_html__( 'Tất cả (%d)', 'html-deploy-studio' ), intval( $total_files ) );
					?></button>
					<button type="button" class="wpds-assets-filter" data-wpds-assets-filter="css"><?php
						/* translators: %d: số file CSS */
						printf( esc_html__( 'CSS (%d)', 'html-deploy-studio' ), intval( $counts['css'] ) );
					?></button>
					<button type="button" class="wpds-assets-filter" data-wpds-assets-filter="image"><?php
						/* translators: %d: số lượng hình ảnh */
						printf( esc_html__( 'Hình ảnh (%d)', 'html-deploy-studio' ), intval( $counts['image'] ) );
					?></button>
					<button type="button" class="wpds-assets-filter" data-wpds-assets-filter="other"><?php
						/* translators: %d: số file khác */
						printf( esc_html__( 'Khác (%d)', 'html-deploy-studio' ), intval( $counts['other'] ) );
					?></button>
				</div>

				<div class="wpds-assets-table-wrap">
					<table class="wpds-assets-table" data-wpds-assets-page-size="10">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Tên file', 'html-deploy-studio' ); ?></th>
								<th><?php esc_html_e( 'Loại', 'html-deploy-studio' ); ?></th>
								<th><?php esc_html_e( 'Dung lượng', 'html-deploy-studio' ); ?></th>
								<th><?php esc_html_e( 'Cập nhật', 'html-deploy-studio' ); ?></th>
								<th><?php esc_html_e( 'Thao tác', 'html-deploy-studio' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $rows as $row ) :
								?>
								<tr class="wpds-assets-row" data-wpds-assets-row data-type="<?php echo esc_attr( $row['type'] ); ?>" data-name="<?php echo esc_attr( strtolower( $row['rel'] ) ); ?>">
									<td class="wpds-assets-cell-name">
										<span class="wpds-assets-file-icon"><?php Admin_Pages::render_icon( $type_icon[ $row['type'] ], 15 ); ?></span>
										<span><?php echo esc_html( $row['rel'] ); ?></span>
									</td>
									<td><span class="wpds-assets-type wpds-assets-type-<?php echo esc_attr( $row['type'] ); ?>"><?php echo esc_html( $type_label[ $row['type'] ] ); ?></span></td>
									<td><?php echo esc_html( size_format( $row['bytes'] ) ); ?></td>
									<td><?php echo esc_html( wp_date( 'd/m/Y H:i', $row['mtime'] ) ); ?></td>
									<td>
										<div class="wpds-assets-actions">
											<?php
											/* translators: %s: tên file */
											$aria_view = sprintf( __( 'Xem file %s', 'html-deploy-studio' ), $row['name'] );
											/* translators: %s: tên file */
											$aria_download = sprintf( __( 'Tải file %s', 'html-deploy-studio' ), $row['name'] );
											/* translators: %s: tên file */
											$aria_more = sprintf( __( 'Thao tác khác cho %s', 'html-deploy-studio' ), $row['name'] );
											?>
											<a class="wpds-ui-btn wpds-ui-btn-icon wpds-ui-btn-sm" href="<?php echo esc_url( $row['url'] ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr( $aria_view ); ?>"><?php Admin_Pages::render_icon( 'eye', 14 ); ?></a>
											<a class="wpds-ui-btn wpds-ui-btn-icon wpds-ui-btn-sm" href="<?php echo esc_url( $row['url'] ); ?>" download aria-label="<?php echo esc_attr( $aria_download ); ?>"><?php Admin_Pages::render_icon( 'download', 14 ); ?></a>
											<div class="wpds-ui-dropdown">
												<button type="button" class="wpds-ui-btn wpds-ui-btn-icon wpds-ui-btn-sm" data-wpds-dropdown-trigger aria-label="<?php echo esc_attr( $aria_more ); ?>"><?php Admin_Pages::render_icon( 'more-vertical', 14 ); ?></button>
												<div class="wpds-ui-dropdown-menu" hidden>
													<a class="wpds-ui-dropdown-item" href="<?php echo esc_url( $row['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php Admin_Pages::render_icon( 'eye', 14 ); ?> <?php esc_html_e( 'Xem', 'html-deploy-studio' ); ?></a>
													<a class="wpds-ui-dropdown-item" href="<?php echo esc_url( $row['url'] ); ?>" download><?php Admin_Pages::render_icon( 'download', 14 ); ?> <?php esc_html_e( 'Tải xuống', 'html-deploy-studio' ); ?></a>
												</div>
											</div>
										</div>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<p class="wpds-assets-no-results" data-wpds-assets-no-results hidden><?php esc_html_e( 'Không tìm thấy tài nguyên phù hợp.', 'html-deploy-studio' ); ?></p>
				<div class="wpds-assets-pagination" data-wpds-assets-pagination hidden>
					<button type="button" class="wpds-ui-btn wpds-ui-btn-sm" data-wpds-assets-page-prev><?php Admin_Pages::render_icon( 'chevron-left', 14 ); ?> <?php esc_html_e( 'Trước', 'html-deploy-studio' ); ?></button>
					<span class="wpds-assets-page-indicator" data-wpds-assets-page-indicator></span>
					<button type="button" class="wpds-ui-btn wpds-ui-btn-sm" data-wpds-assets-page-next><?php esc_html_e( 'Sau', 'html-deploy-studio' ); ?> <?php Admin_Pages::render_icon( 'chevron-right', 14 ); ?></button>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/** Sidebar tinh "Hướng dẫn quản lý tài nguyên" — hoi dap ngan gon, mo rong tai cho (accordion don
	 *  gian, xem assets/js/wpds-assets.js), KHONG mo modal/URL gia. Noi dung trung thuc voi kha nang
	 *  THAT cua he thong (vd muc "Thêm hoặc thay thế file" noi ro CHUA co upload 1 file rieng le). */
	private static function render_assets_guide() {
		$items = array(
			array(
				'icon'  => 'book-open',
				'title' => __( 'Tài nguyên là gì?', 'html-deploy-studio' ),
				'desc'  => __( 'Tìm hiểu về CSS, JavaScript, Images và các loại tài nguyên khác.', 'html-deploy-studio' ),
				'body'  => __( 'Tài nguyên (assets) là các file tĩnh — CSS (giao diện), JavaScript (tương tác), hình ảnh... được lưu riêng cho phiên bản triển khai hiện tại của trang, tách biệt với nội dung văn bản. Chúng được tải kèm mỗi khi khách truy cập trang.', 'html-deploy-studio' ),
			),
			array(
				'icon'  => 'bulb',
				'title' => __( 'Cách tối ưu dung lượng', 'html-deploy-studio' ),
				'desc'  => __( 'Các phương pháp giúp giảm dung lượng để website tải nhanh hơn.', 'html-deploy-studio' ),
				'body'  => __( 'Nén ảnh trước khi tải HTML lên (JPEG/WebP chất lượng vừa phải), gộp/minify CSS-JS nếu file gốc chưa nén, và bỏ bớt thư viện chỉ dùng vài icon (ví dụ Font Awesome đầy đủ) để giảm dung lượng đáng kể.', 'html-deploy-studio' ),
			),
			array(
				'icon'  => 'upload-cloud',
				'title' => __( 'Thêm hoặc thay thế file', 'html-deploy-studio' ),
				'desc'  => __( 'Hướng dẫn upload, thay thế và quản lý file tài nguyên.', 'html-deploy-studio' ),
				'body'  => __( 'Hiện chưa hỗ trợ thay 1 file tài nguyên riêng lẻ trực tiếp ở đây. Muốn đổi ảnh/CSS/JS, cập nhật lại trong mã HTML ở tab Trang → Code, hoặc triển khai lại một phiên bản mới cho trang.', 'html-deploy-studio' ),
			),
			array(
				'icon'  => 'globe',
				'title' => __( 'Sử dụng CDN', 'html-deploy-studio' ),
				'desc'  => __( 'Tăng tốc tải tài nguyên với CDN.', 'html-deploy-studio' ),
				'body'  => __( 'CDN (Content Delivery Network) phân phối file tĩnh từ máy chủ gần người dùng hơn. HTML Deploy Studio hiện phục vụ tài nguyên trực tiếp từ server — nếu site có lượng truy cập lớn, cân nhắc đặt CDN phía trước toàn site qua cấu hình hosting/DNS.', 'html-deploy-studio' ),
			),
			array(
				'icon'  => 'alert-triangle',
				'title' => __( 'Xử lý lỗi tài nguyên', 'html-deploy-studio' ),
				'desc'  => __( 'Cách khắc phục khi CSS, JS hoặc hình ảnh không tải được.', 'html-deploy-studio' ),
				'body'  => __( 'Mở tab Console của trình duyệt (F12) trên trang thật để xem file nào lỗi 404, rồi đối chiếu với danh sách ở đây. Nếu file bị thiếu, thử "Quét lại tài nguyên" hoặc triển khai lại phiên bản mới cho trang.', 'html-deploy-studio' ),
			),
		);
		?>
		<aside class="wpds-assets-guide">
			<div class="wpds-ui-card wpds-assets-guide-card">
				<div class="wpds-assets-guide-header">
					<span class="wpds-prj-workspace-col-icon"><?php Admin_Pages::render_icon( 'book-open', 18 ); ?></span>
					<div>
						<div class="wpds-prj-section-title"><?php esc_html_e( 'Hướng dẫn quản lý tài nguyên', 'html-deploy-studio' ); ?></div>
						<p class="wpds-prj-section-sub"><?php esc_html_e( 'Tìm hiểu cách sử dụng và tối ưu tài nguyên website để đạt hiệu suất tốt nhất.', 'html-deploy-studio' ); ?></p>
					</div>
				</div>
				<div class="wpds-assets-guide-list">
					<?php foreach ( $items as $item ) : ?>
						<button type="button" class="wpds-assets-guide-item" data-wpds-assets-guide-toggle>
							<span class="wpds-assets-guide-item-icon"><?php Admin_Pages::render_icon( $item['icon'], 16 ); ?></span>
							<span class="wpds-assets-guide-item-body">
								<span class="wpds-assets-guide-item-title"><?php echo esc_html( $item['title'] ); ?></span>
								<span class="wpds-assets-guide-item-desc"><?php echo esc_html( $item['desc'] ); ?></span>
								<span class="wpds-assets-guide-item-more" hidden><?php echo esc_html( $item['body'] ); ?></span>
							</span>
							<span class="wpds-assets-guide-item-chevron"><?php Admin_Pages::render_icon( 'chevron-right', 16 ); ?></span>
						</button>
					<?php endforeach; ?>
				</div>
			</div>
			<div class="wpds-ui-card wpds-assets-tip">
				<span class="wpds-assets-tip-icon"><?php Admin_Pages::render_icon( 'bulb', 18 ); ?></span>
				<div>
					<div class="wpds-assets-tip-title"><?php esc_html_e( 'Mẹo nhỏ', 'html-deploy-studio' ); ?></div>
					<p><?php esc_html_e( 'Giữ dung lượng CSS và JavaScript ở mức thấp sẽ giúp website tải nhanh hơn và cải thiện trải nghiệm người dùng.', 'html-deploy-studio' ); ?></p>
				</div>
			</div>
		</aside>
		<?php
	}

	/**
	 * Tab "Deploy" = "Deployment Center": trang thai lan deploy gan nhat + tom tat (trang/tai
	 * nguyen/tinh nang mo rong) + danh sach trang se trien khai + checklist That + quy trinh (tinh)
	 * + lan trien khai gan nhat — CONG THEM vao chuc nang cu "+ Thêm trang" (van la duong duy nhat
	 * de trien khai THAT — xem ghi chu duoi $add_url), khong bot chuc nang nao.
	 *
	 * 09-2026, redesign toan bo UI theo anh mau + spec truc tiep tu nguoi dung ("Deployment Center
	 * chuyen nghiep") — TRUOC do tab nay chi co 2 khoi tho: "+ Thêm trang" (dang <h3> tran, style
	 * inline) va "Tính năng mở rộng đã chọn" (luon hien, ke ca rong). Sua CHI phan trinh bay, KHONG
	 * doi 1 dieu kien/du lieu nao: $add_url/$is_project_id/$selected giu y het logic cu.
	 *
	 * QUAN TRONG — khong bia "deploy tuc thi": he thong nay KHONG co co che "redeploy 1 chạm" (tung
	 * co "Deploy lại" o dropdown the Project, DA BI GO — xem ghi chu tai
	 * Admin_Pages::render_project_card()). Deploy_Engine::deploy() luon can 1 manifest tu file
	 * .html/.zip MOI tai len — duong THAT DUY NHAT de trien khai la Deploy Wizard ($add_url, wizard
	 * tu nhan dung project_id nay qua Plugin::handle_deploy_submit()). Moi nut "Triển khai ngay"
	 * trong tab nay vi vay đều tro THAT sang $add_url — khong fake 1 nut AJAX "deploy ngay tai cho".
	 */
	private static function render_tab_deploy( array $project ) {
		$add_url = add_query_arg(
			array( 'page' => 'wpds-wizard', 'project_id' => $project['project_key'] ),
			admin_url( 'admin.php' )
		);
		$is_project_id = Project_Registry::sanitize_id( $project['project_key'] ) !== '';
		$page           = $project['display_page'];
		$deploy_row     = $page['deploy_row'];
		// (string) ep null -> '' truoc json_decode() — cot deploy_options_json la LONGTEXT NULL, PHP
		// 8.1+ deprecated khi truyen thang null (cung bug da sua o Admin_Pages::
		// render_deploy_history_row(), xem ghi chu day du o do).
		$selected = $deploy_row ? (array) json_decode( (string) $deploy_row->deploy_options_json, true ) : array();

		?>
		<div class="wpds-deploy__grid">
			<div class="wpds-deploy__main">
				<?php
				self::render_deploy_summary( $project, $selected );

				if ( ! $is_project_id ) :
					?>
					<div class="wpds-ui-card" style="margin-bottom:var(--wpds-space-4);">
						<div class="wpds-ui-state">
							<div class="wpds-ui-state-icon"><?php Admin_Pages::render_icon( 'clock', 28 ); ?></div>
							<div class="wpds-ui-state-title"><?php esc_html_e( 'Dự án chưa có mã định danh', 'html-deploy-studio' ); ?></div>
							<p><?php esc_html_e( 'Mở lại một màn hình bất kỳ trong wp-admin để plugin cấp mã cho các dự án cũ, rồi quay lại đây để triển khai.', 'html-deploy-studio' ); ?></p>
						</div>
					</div>
					<?php
				endif;

				self::render_deploy_status( $project, $page, $deploy_row, $add_url, $is_project_id );

				if ( $deploy_row ) :
					self::render_deploy_pages_card( $project, $add_url, $is_project_id );
					self::render_deploy_extensions_card( $selected );
					self::render_deploy_recent( $project, $page, $deploy_row );
				else :
					?>
					<div class="wpds-ui-card"><p style="color:var(--wpds-color-text-muted);margin:0;"><?php esc_html_e( 'Chưa có dữ liệu triển khai nào cho dự án này.', 'html-deploy-studio' ); ?></p></div>
					<?php
				endif;
				?>
			</div>
			<aside class="wpds-deploy__sidebar">
				<?php
				self::render_deploy_checklist( $project );
				self::render_deploy_steps();
				?>
			</aside>
		</div>
		<?php
	}

	/** The trang thai chinh — gio la khoi DAU TIEN cua tab (theo yeu cau truc tiep bo han header rieng
	 *  "Triển khai website"/mo ta, dung ho luon vai tro "Làm mới"). Tai su dung DUNG self::status_parts()
	 *  da co (khong bia 1 bo trang thai moi), mo ta THEO TUNG variant thuc te. "Xem trước website" tro
	 *  toi permalink That cua display_page, "Làm mới" la reload That (dung y het cac tab khac). */
	private static function render_deploy_status( array $project, array $page, $deploy_row, $add_url, $is_project_id ) {
		list( $variant, $label ) = self::status_parts( $project, $deploy_row );
		$icon_map = array( 'ok' => 'check-circle', 'danger' => 'x-circle', 'warning' => 'clock', 'neutral' => 'circle-help' );
		$desc_map = array(
			'ok'      => __( 'Lần triển khai gần nhất đã thành công. Bạn có thể triển khai thêm nội dung bất cứ khi nào.', 'html-deploy-studio' ),
			'danger'  => __( 'Lần triển khai gần nhất thất bại — xem tab Lịch sử để biết chi tiết lỗi trước khi thử lại.', 'html-deploy-studio' ),
			'warning' => __( 'Lần triển khai gần nhất đang được xử lý.', 'html-deploy-studio' ),
			'neutral' => __( 'Dự án này chưa có lần triển khai thành công nào.', 'html-deploy-studio' ),
		);
		$permalink  = get_permalink( $page['post_id'] );
		$reload_url = add_query_arg(
			array( 'page' => 'wpds-project-detail', 'project_key' => $project['project_key'], 'tab' => 'deploy' ),
			admin_url( 'admin.php' )
		);
		?>
		<div class="wpds-ui-card wpds-deploy__status">
			<div class="wpds-deploy__status-main">
				<div class="wpds-prj-section-title"><?php esc_html_e( 'Trạng thái triển khai', 'html-deploy-studio' ); ?></div>
				<span class="wpds-deploy__status-badge is-<?php echo esc_attr( $variant ); ?>"><?php Admin_Pages::render_icon( $icon_map[ $variant ], 14 ); ?> <?php echo esc_html( $label ); ?></span>
				<p class="wpds-deploy__status-desc"><?php echo esc_html( isset( $desc_map[ $variant ] ) ? $desc_map[ $variant ] : $desc_map['neutral'] ); ?></p>
				<?php if ( $deploy_row ) : ?>
					<p class="wpds-deploy__status-meta">
						<?php
						echo wp_kses_post(
							sprintf(
								/* translators: %s: thời gian triển khai gần nhất */
								__( 'Lần triển khai gần nhất: %s', 'html-deploy-studio' ),
								'<strong>' . esc_html( mysql2date( 'd/m/Y H:i', $deploy_row->created_at ) ) . '</strong>'
							)
						);
						?>
					</p>
				<?php endif; ?>
			</div>
			<div class="wpds-deploy__status-actions">
				<a class="wpds-ui-btn" href="<?php echo esc_url( $reload_url ); ?>"><?php Admin_Pages::render_icon( 'rotate-ccw', 14 ); ?> <?php esc_html_e( 'Làm mới', 'html-deploy-studio' ); ?></a>
				<?php if ( $is_project_id ) : ?>
					<a class="wpds-ui-btn wpds-ui-btn-primary" href="<?php echo esc_url( $add_url ); ?>"><?php Admin_Pages::render_icon( 'rocket', 14 ); ?> <?php esc_html_e( 'Triển khai ngay', 'html-deploy-studio' ); ?></a>
				<?php endif; ?>
				<?php if ( $permalink ) : ?>
					<a class="wpds-ui-btn" href="<?php echo esc_url( $permalink ); ?>" target="_blank" rel="noopener noreferrer"><?php Admin_Pages::render_icon( 'eye', 14 ); ?> <?php esc_html_e( 'Xem trước website', 'html-deploy-studio' ); ?></a>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/** 3 the tom tat — tai su dung DUNG he thi giac .wpds-ui-stat-card-vivid da co san (Tổng quan/
	 *  Dashboard), khong tao kieu the moi. Ca 3 so lieu doc tu $project/$selected That (page_count,
	 *  Project_Grouper::storage_bytes(), count($selected)) — khong hard-code. */
	private static function render_deploy_summary( array $project, array $selected ) {
		?>
		<div class="wpds-ui-stat-grid wpds-deploy__summary">
			<div class="wpds-ui-card wpds-ui-stat-card wpds-ui-stat-card-vivid wpds-ui-stat-card-vivid-info">
				<div class="wpds-dashboard-stat-icon-box wpds-dashboard-stat-icon-box-vivid"><?php Admin_Pages::render_icon( 'file-text', 20 ); ?></div>
				<div class="wpds-ui-stat-card-body">
					<div class="wpds-ui-stat-card-label"><?php esc_html_e( 'Trang', 'html-deploy-studio' ); ?></div>
					<div class="wpds-ui-stat-card-value"><?php echo intval( $project['page_count'] ); ?></div>
				</div>
			</div>
			<div class="wpds-ui-card wpds-ui-stat-card wpds-ui-stat-card-vivid wpds-ui-stat-card-vivid-success">
				<div class="wpds-dashboard-stat-icon-box wpds-dashboard-stat-icon-box-vivid"><?php Admin_Pages::render_icon( 'hard-drive', 20 ); ?></div>
				<div class="wpds-ui-stat-card-body">
					<div class="wpds-ui-stat-card-label"><?php esc_html_e( 'Tài nguyên', 'html-deploy-studio' ); ?></div>
					<div class="wpds-ui-stat-card-value"><?php echo esc_html( size_format( Project_Grouper::storage_bytes( $project ) ) ); ?></div>
				</div>
			</div>
			<div class="wpds-ui-card wpds-ui-stat-card wpds-ui-stat-card-vivid wpds-ui-stat-card-vivid-primary">
				<div class="wpds-dashboard-stat-icon-box wpds-dashboard-stat-icon-box-vivid"><?php Admin_Pages::render_icon( 'sparkles', 20 ); ?></div>
				<div class="wpds-ui-stat-card-body">
					<div class="wpds-ui-stat-card-label"><?php esc_html_e( 'Tính năng mở rộng', 'html-deploy-studio' ); ?></div>
					<div class="wpds-ui-stat-card-value"><?php echo count( $selected ); ?></div>
				</div>
			</div>
		</div>
		<?php
	}

	/** "Trang sẽ triển khai" — LIET KE TAT CA $project['pages'] (khong con chi ngam hieu 1 trang dau
	 *  tien nhu ban cu), moi dong dung DUNG self::page_status_parts() (that, khong bia trang thai) +
	 *  permalink That + link "Sửa" toi DUNG tab Trang voi page_id (dung y het nut "Sửa nội dung" o
	 *  render_project_pages_card()). "+ Thêm trang" = $add_url That, chi hien khi $is_project_id. */
	private static function render_deploy_pages_card( array $project, $add_url, $is_project_id ) {
		$pages_base_url = add_query_arg(
			array( 'page' => 'wpds-project-detail', 'project_key' => $project['project_key'], 'tab' => 'pages' ),
			admin_url( 'admin.php' )
		);
		?>
		<div class="wpds-ui-card wpds-deploy__pages">
			<div class="wpds-deploy__pages-header">
				<div>
					<div class="wpds-prj-section-title"><?php esc_html_e( 'Trang sẽ triển khai', 'html-deploy-studio' ); ?></div>
					<p class="wpds-prj-section-sub"><?php esc_html_e( 'Danh sách các trang được đưa vào lần triển khai này.', 'html-deploy-studio' ); ?></p>
				</div>
				<?php if ( $is_project_id ) : ?>
					<a class="wpds-ui-btn wpds-ui-btn-sm" href="<?php echo esc_url( $add_url ); ?>"><?php Admin_Pages::render_icon( 'plus', 14 ); ?> <?php esc_html_e( 'Thêm trang', 'html-deploy-studio' ); ?></a>
				<?php endif; ?>
			</div>
			<div class="wpds-deploy__pages-list">
				<?php foreach ( $project['pages'] as $wpds_dp ) :
					$pid        = (int) $wpds_dp['post_id'];
					$permalink  = get_permalink( $pid );
					$path       = $permalink ? wp_parse_url( $permalink, PHP_URL_PATH ) : '';
					list( $variant, $label ) = self::page_status_parts( $wpds_dp );
					$updated    = $wpds_dp['deploy_row'] ? $wpds_dp['deploy_row']->created_at : $wpds_dp['post_date'];
					$edit_url   = add_query_arg( 'page_id', $pid, $pages_base_url );
					?>
					<div class="wpds-deploy__page-row">
						<span class="wpds-deploy__page-row-icon"><?php Admin_Pages::render_icon( 'file-text', 16 ); ?></span>
						<div class="wpds-deploy__page-row-body">
							<div class="wpds-deploy__page-row-title"><?php echo esc_html( $wpds_dp['post_title'] ); ?></div>
							<div class="wpds-deploy__page-row-meta">
								<span class="wpds-deploy__page-badge is-<?php echo esc_attr( $variant ); ?>"><span class="wpds-deploy__page-badge-dot"></span> <?php echo esc_html( $label ); ?></span>
								<span>
									<?php
									/* translators: %s: ngày cập nhật */
									printf( esc_html__( 'Cập nhật: %s', 'html-deploy-studio' ), esc_html( mysql2date( 'd/m/Y', $updated ) ) );
									?>
								</span>
								<?php if ( $path ) : ?><code><?php echo esc_html( $path ); ?></code><?php endif; ?>
							</div>
						</div>
						<a class="wpds-ui-btn wpds-ui-btn-sm" href="<?php echo esc_url( $edit_url ); ?>"><?php Admin_Pages::render_icon( 'edit', 13 ); ?> <?php esc_html_e( 'Sửa', 'html-deploy-studio' ); ?></a>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/** "Tính năng mở rộng đã chọn" — CHI RENDER khi $selected khong rong (dung y het spec: khong the
	 *  trong/placeholder khi khong co tinh nang nao duoc chon). Noi dung/nhan lay DUNG tu
	 *  Deploy_Options::CATALOG nhu ban cu, chi doi khung hien thi. */
	private static function render_deploy_extensions_card( array $selected ) {
		if ( empty( $selected ) ) {
			return;
		}
		?>
		<div class="wpds-ui-card wpds-deploy__extensions">
			<div class="wpds-deploy__pages-header">
				<div>
					<div class="wpds-prj-section-title"><?php esc_html_e( 'Tính năng mở rộng đã chọn', 'html-deploy-studio' ); ?></div>
					<p class="wpds-prj-section-sub"><?php esc_html_e( 'Áp dụng ở lần triển khai gần nhất.', 'html-deploy-studio' ); ?></p>
				</div>
			</div>
			<ul class="wpds-deploy__extensions-list">
				<?php foreach ( $selected as $opt_key ) : ?>
					<li><?php Admin_Pages::render_icon( 'sparkles', 13 ); ?> <?php echo esc_html( isset( Deploy_Options::CATALOG[ $opt_key ] ) ? Deploy_Options::CATALOG[ $opt_key ] : $opt_key ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php
	}

	/** Checklist "Kiểm tra trước khi triển khai" — CA 4 dong deu tinh tu du lieu That (khong ep het
	 *  thanh ✓), xem self::deploy_checklist_items(). */
	private static function render_deploy_checklist( array $project ) {
		$items = self::deploy_checklist_items( $project );
		?>
		<div class="wpds-ui-card wpds-deploy__checklist">
			<div class="wpds-deploy__sidebar-head">
				<span class="wpds-prj-workspace-col-icon"><?php Admin_Pages::render_icon( 'check-circle', 16 ); ?></span>
				<div class="wpds-prj-section-title"><?php esc_html_e( 'Kiểm tra trước khi triển khai', 'html-deploy-studio' ); ?></div>
			</div>
			<ul class="wpds-deploy__checklist-list">
				<?php foreach ( $items as $item ) : ?>
					<li class="wpds-deploy__checklist-item is-<?php echo esc_attr( $item['ok'] ? 'ok' : 'warning' ); ?>">
						<?php Admin_Pages::render_icon( $item['ok'] ? 'check-circle' : 'circle-alert', 15 ); ?>
						<span class="wpds-deploy__checklist-body">
							<strong><?php echo esc_html( $item['label'] ); ?></strong>
							<span><?php echo esc_html( $item['detail'] ); ?></span>
						</span>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php
	}

	/** Tinh 4 dong checklist tu du lieu That — khong co dong nao ep cung thanh true:
	 *   - "Có trang được chọn": page_count > 0.
	 *   - "Nội dung đã lưu": MOI trang deu co deploy_row voi status 'success' That (DB那 gi
	 *     deploy_row->status = 'failed'/khong co deploy_row thi bao warning, khong nuot loi).
	 *   - "Tài nguyên đã sẵn sàng": It nhat 1 trang co thu muc assets/ TON TAI THAT tren dia (dung
	 *     cung dieu kien voi Project_Grouper::storage_breakdown()).
	 *   - "Cấu hình hợp lệ": du an co it nhat 1 trang (khong can theme rieng — moi trang hien thi qua
	 *     Front_Renderer).
	 */
	private static function deploy_checklist_items( array $project ) {
		$has_pages = $project['page_count'] > 0;

		$all_saved = $has_pages;
		foreach ( $project['pages'] as $p ) {
			if ( ! $p['deploy_row'] || $p['deploy_row']->status !== 'success' ) {
				$all_saved = false;
				break;
			}
		}

		$assets_ready = false;
		foreach ( $project['pages'] as $p ) {
			if ( ! $p['deploy_row'] ) {
				continue;
			}
			$paths = Version_Manager::version_dir_paths( $p['page_key'], $p['deploy_row']->version );
			if ( is_dir( $paths['assets'] ) ) {
				$assets_ready = true;
				break;
			}
		}

		// Moi trang deu hien thi qua Front_Renderer (khong can theme rieng) nen cau hinh luon hop le khi
		// da co trang; "ok" chi phan anh viec du an co it nhat 1 trang.
		$config_valid  = $has_pages;
		$config_detail = $has_pages
			? __( 'Cấu hình dự án hợp lệ.', 'html-deploy-studio' )
			: __( 'Dự án chưa có trang nào để triển khai.', 'html-deploy-studio' );

		return array(
			array(
				'label'  => __( 'Có trang được chọn', 'html-deploy-studio' ),
				/* translators: %d: số trang sẽ được triển khai */
				'detail' => $has_pages ? sprintf( __( '%d trang sẽ được triển khai.', 'html-deploy-studio' ), $project['page_count'] ) : __( 'Chưa có trang nào trong dự án.', 'html-deploy-studio' ),
				'ok'     => $has_pages,
			),
			array(
				'label'  => __( 'Nội dung đã lưu', 'html-deploy-studio' ),
				'detail' => $all_saved ? __( 'Tất cả các trang đã triển khai thành công.', 'html-deploy-studio' ) : __( 'Có trang chưa triển khai thành công — kiểm tra tab Lịch sử.', 'html-deploy-studio' ),
				'ok'     => $all_saved,
			),
			array(
				'label'  => __( 'Tài nguyên đã sẵn sàng', 'html-deploy-studio' ),
				/* translators: %s: dung lượng tài nguyên đã định dạng (vd "1.2 MB") */
				'detail' => $assets_ready ? sprintf( __( '%s tài nguyên đã sẵn sàng.', 'html-deploy-studio' ), size_format( Project_Grouper::storage_bytes( $project ) ) ) : __( 'Chưa tìm thấy thư mục tài nguyên trên máy chủ.', 'html-deploy-studio' ),
				'ok'     => $assets_ready,
			),
			array(
				'label'  => __( 'Cấu hình hợp lệ', 'html-deploy-studio' ),
				'detail' => $config_detail,
				'ok'     => $config_valid,
			),
		);
	}

	/** "Quy trình triển khai" — 4 buoc TINH, mo ta quy trinh That cua he thong (khong phai trang thai
	 *  dong/tien do gia): Kiem tra noi dung -> Xac nhan cau hinh -> Trien khai qua Wizard -> Kiem tra
	 *  lai website that. */
	private static function render_deploy_steps() {
		$steps = array(
			array(
				'icon'  => 'file-text',
				'title' => __( 'Kiểm tra', 'html-deploy-studio' ),
				'desc'  => __( 'Xem lại trang và tài nguyên sẽ được đưa vào lần triển khai.', 'html-deploy-studio' ),
			),
			array(
				'icon'  => 'settings',
				'title' => __( 'Xác nhận', 'html-deploy-studio' ),
				'desc'  => __( 'Xác nhận cấu hình giao diện và tính năng mở rộng đã chọn.', 'html-deploy-studio' ),
			),
			array(
				'icon'  => 'rocket',
				'title' => __( 'Triển khai', 'html-deploy-studio' ),
				'desc'  => __( 'Đưa nội dung lên website qua trình hướng dẫn triển khai.', 'html-deploy-studio' ),
			),
			array(
				'icon'  => 'check-circle',
				'title' => __( 'Hoàn thành', 'html-deploy-studio' ),
				'desc'  => __( 'Kiểm tra lại website và theo dõi kết quả trong tab Lịch sử.', 'html-deploy-studio' ),
			),
		);
		?>
		<div class="wpds-ui-card wpds-deploy__steps">
			<div class="wpds-deploy__sidebar-head">
				<span class="wpds-prj-workspace-col-icon"><?php Admin_Pages::render_icon( 'settings', 16 ); ?></span>
				<div class="wpds-prj-section-title"><?php esc_html_e( 'Quy trình triển khai', 'html-deploy-studio' ); ?></div>
			</div>
			<ol class="wpds-deploy__steps-list">
				<?php foreach ( $steps as $i => $step ) : ?>
					<li class="wpds-deploy__steps-item">
						<span class="wpds-deploy__steps-num"><?php echo esc_html( sprintf( '%02d', $i + 1 ) ); ?></span>
						<span class="wpds-deploy__steps-icon"><?php Admin_Pages::render_icon( $step['icon'], 15 ); ?></span>
						<span class="wpds-deploy__steps-body">
							<strong><?php echo esc_html( $step['title'] ); ?></strong>
							<span><?php echo esc_html( $step['desc'] ); ?></span>
						</span>
					</li>
				<?php endforeach; ?>
			</ol>
		</div>
		<?php
	}

	/** "Lần triển khai gần nhất" — deploy_row That cua display_page (cung nguon voi the trang thai
	 *  chinh), "Xem lịch sử" tro That sang tab Lịch sử cua chinh du an nay. */
	private static function render_deploy_recent( array $project, array $page, $deploy_row ) {
		$history_url = add_query_arg(
			array( 'page' => 'wpds-project-detail', 'project_key' => $project['project_key'], 'tab' => 'history' ),
			admin_url( 'admin.php' )
		);
		?>
		<div class="wpds-ui-card wpds-deploy__recent">
			<div class="wpds-deploy__sidebar-head">
				<span class="wpds-prj-workspace-col-icon"><?php Admin_Pages::render_icon( 'history', 16 ); ?></span>
				<div class="wpds-prj-section-title"><?php esc_html_e( 'Lần triển khai gần nhất', 'html-deploy-studio' ); ?></div>
			</div>
			<?php if ( ! $deploy_row ) : ?>
				<p class="wpds-prj-section-sub"><?php esc_html_e( 'Chưa có lần triển khai nào.', 'html-deploy-studio' ); ?></p>
			<?php else :
				list( $variant, $label ) = self::status_parts( $project, $deploy_row );
				$icon_map = array( 'ok' => 'check-circle', 'danger' => 'x-circle', 'warning' => 'clock', 'neutral' => 'circle-help' );
				?>
				<div class="wpds-deploy__recent-row">
					<div class="wpds-deploy__recent-body">
						<span class="wpds-deploy__status-badge is-<?php echo esc_attr( $variant ); ?>"><?php Admin_Pages::render_icon( $icon_map[ $variant ], 13 ); ?> <?php echo esc_html( $label ); ?></span>
						<div class="wpds-deploy__recent-meta">
							<?php
							printf(
								/* translators: 1: thời gian triển khai, 2: tên trang, 3: số trang, 4: dung lượng */
								esc_html__( '%1$s · %2$s · %3$d trang · %4$s', 'html-deploy-studio' ),
								esc_html( mysql2date( 'd/m/Y H:i', $deploy_row->created_at ) ),
								esc_html( $page['post_title'] ),
								intval( $project['page_count'] ),
								esc_html( size_format( Project_Grouper::storage_bytes( $project ) ) )
							);
							?>
						</div>
					</div>
					<a class="wpds-ui-btn wpds-ui-btn-sm" href="<?php echo esc_url( $history_url ); ?>"><?php esc_html_e( 'Xem lịch sử', 'html-deploy-studio' ); ?> <?php Admin_Pages::render_icon( 'chevron-right', 14 ); ?></a>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Tab "Lịch sử" (Deploy History) — redesign toan bo UI theo anh mau + spec truc tiep tu nguoi
	 * dung (09-2026, 31 muc). CHI doi trinh bay — 100% du lieu/logic giu nguyen: van dung DUNG
	 * DB::get_success_versions_for_page() cho tung trang lam nguon TIMELINE (chi 'success'/'archived',
	 * y HET truoc gio — cac ban 'failed' khong co thu muc render de rollback/compare that), van dung
	 * DUNG Logs_Table::rollback_button_html()/status_badge_html() (KHONG viet lai form rollback hay
	 * badge trang thai), van dung DUNG self::diff_url() cho "So sánh với bản trước". THEM MOI 1 nguon
	 * du lieu rieng cho 4 the thong ke (DB::get_versions_for_page(), lay CA 'failed'/'pending' — ham
	 * nay DA CO SAN, dung lai cho Overview tab, khong tao query moi) vi thong ke can dem CA lan that
	 * bai, khac voi timeline chi hien ban thanh cong/luu tru.
	 */
	private static function render_tab_history( array $project ) {
		$reload_url = add_query_arg(
			array( 'page' => 'wpds-project-detail', 'project_key' => $project['project_key'], 'tab' => 'history' ),
			admin_url( 'admin.php' )
		);

		$stats_rows     = array(); // Gop TAT CA trang, TAT CA trang thai — chi de dem thong ke那.
		$page_timelines = array(); // Gop TAT CA trang, chi 'success'/'archived' — dung ve timeline That.
		foreach ( $project['pages'] as $page ) {
			foreach ( DB::get_versions_for_page( $page['page_key'], 500 ) as $row ) {
				$stats_rows[] = $row;
			}
			$page_timelines[] = array(
				'page'     => $page,
				'versions' => DB::get_success_versions_for_page( $page['page_key'] ),
			);
		}

		self::render_history_header( $project, $reload_url );
		self::render_history_stats( $stats_rows );

		$total_timeline_items = 0;
		foreach ( $page_timelines as $pt ) {
			$total_timeline_items += count( $pt['versions'] );
		}

		if ( $total_timeline_items === 0 ) {
			self::render_history_empty( $project );
			return;
		}
		?>
		<div class="wpds-history__grid">
			<div class="wpds-history__main">
				<?php
				self::render_history_toolbar();
				foreach ( $page_timelines as $pt ) :
					if ( empty( $pt['versions'] ) ) {
						continue;
					}
					self::render_history_timeline( $project, $pt['page'], $pt['versions'] );
				endforeach;
				?>
				<p class="wpds-history__no-results" data-wpds-history-no-results hidden><?php esc_html_e( 'Không tìm thấy lần triển khai phù hợp.', 'html-deploy-studio' ); ?></p>
			</div>
			<aside class="wpds-history__sidebar">
				<?php self::render_history_help(); ?>
			</aside>
		</div>
		<?php
	}

	/** Header: icon+tieu de+mo ta + "Làm mới" (reload That, dung y het cac tab khac). */
	private static function render_history_header( array $project, $reload_url ) {
		?>
		<div class="wpds-history__header">
			<div class="wpds-history__header-title">
				<span class="wpds-prj-workspace-col-icon"><?php Admin_Pages::render_icon( 'history', 18 ); ?></span>
				<div>
					<div class="wpds-prj-section-title"><?php esc_html_e( 'Lịch sử triển khai', 'html-deploy-studio' ); ?></div>
					<p class="wpds-prj-section-sub"><?php esc_html_e( 'Theo dõi lịch sử triển khai và quản lý các phiên bản website.', 'html-deploy-studio' ); ?></p>
				</div>
			</div>
			<a class="wpds-ui-btn wpds-ui-btn-sm" href="<?php echo esc_url( $reload_url ); ?>"><?php Admin_Pages::render_icon( 'rotate-ccw', 14 ); ?> <?php esc_html_e( 'Làm mới', 'html-deploy-studio' ); ?></a>
		</div>
		<?php
	}

	/** 4 the thong ke — TINH THAT tu $stats_rows (gop tu DB::get_versions_for_page() moi trang, CA
	 *  'failed'/'pending', khong chi 'success' nhu timeline) — khong hard-code. "Lần gần nhất" lay
	 *  dong co created_at lon nhat (DB tra ve DESC theo id moi trang, gop nhieu trang can so sanh lai
	 *  created_at that su, khong the gia dinh thu tu gop dung). */
	private static function render_history_stats( array $stats_rows ) {
		$total   = count( $stats_rows );
		$success = 0;
		$failed  = 0;
		$latest  = null;
		foreach ( $stats_rows as $row ) {
			if ( $row->status === 'success' || $row->status === 'archived' ) {
				++$success;
			} elseif ( $row->status === 'failed' ) {
				++$failed;
			}
			if ( ! $latest || strtotime( $row->created_at ) > strtotime( $latest->created_at ) ) {
				$latest = $row;
			}
		}
		$rate = $total > 0 ? round( ( $success / $total ) * 100 ) : 0;
		?>
		<div class="wpds-ui-stat-grid wpds-history__stats">
			<div class="wpds-ui-card wpds-ui-stat-card wpds-ui-stat-card-vivid wpds-ui-stat-card-vivid-info">
				<div class="wpds-dashboard-stat-icon-box wpds-dashboard-stat-icon-box-vivid"><?php Admin_Pages::render_icon( 'history', 20 ); ?></div>
				<div class="wpds-ui-stat-card-body">
					<div class="wpds-ui-stat-card-label"><?php esc_html_e( 'Tổng số lần triển khai', 'html-deploy-studio' ); ?></div>
					<div class="wpds-ui-stat-card-value"><?php echo intval( $total ); ?></div>
					<div class="wpds-ui-stat-card-sub" style="color:rgba(255,255,255,.85);"><?php esc_html_e( 'Tất cả các phiên bản', 'html-deploy-studio' ); ?></div>
				</div>
			</div>
			<div class="wpds-ui-card wpds-ui-stat-card wpds-ui-stat-card-vivid wpds-ui-stat-card-vivid-success">
				<div class="wpds-dashboard-stat-icon-box wpds-dashboard-stat-icon-box-vivid"><?php Admin_Pages::render_icon( 'check-circle', 20 ); ?></div>
				<div class="wpds-ui-stat-card-body">
					<div class="wpds-ui-stat-card-label"><?php esc_html_e( 'Triển khai thành công', 'html-deploy-studio' ); ?></div>
					<div class="wpds-ui-stat-card-value"><?php echo intval( $success ); ?></div>
					<div class="wpds-ui-stat-card-sub" style="color:rgba(255,255,255,.85);">
						<?php
						/* translators: %d: tỷ lệ phần trăm thành công */
						printf( esc_html__( 'Tỷ lệ thành công %d%%', 'html-deploy-studio' ), intval( $rate ) );
						?>
					</div>
				</div>
			</div>
			<div class="wpds-ui-card wpds-ui-stat-card wpds-ui-stat-card-vivid wpds-ui-stat-card-vivid-danger">
				<div class="wpds-dashboard-stat-icon-box wpds-dashboard-stat-icon-box-vivid"><?php Admin_Pages::render_icon( 'x-circle', 20 ); ?></div>
				<div class="wpds-ui-stat-card-body">
					<div class="wpds-ui-stat-card-label"><?php esc_html_e( 'Triển khai thất bại', 'html-deploy-studio' ); ?></div>
					<div class="wpds-ui-stat-card-value"><?php echo intval( $failed ); ?></div>
					<div class="wpds-ui-stat-card-sub" style="color:rgba(255,255,255,.85);"><?php echo $failed > 0 ? esc_html__( 'Cần khắc phục', 'html-deploy-studio' ) : esc_html__( 'Không có lỗi', 'html-deploy-studio' ); ?></div>
				</div>
			</div>
			<div class="wpds-ui-card wpds-ui-stat-card wpds-ui-stat-card-vivid wpds-ui-stat-card-vivid-primary">
				<div class="wpds-dashboard-stat-icon-box wpds-dashboard-stat-icon-box-vivid"><?php Admin_Pages::render_icon( 'clock', 20 ); ?></div>
				<div class="wpds-ui-stat-card-body">
					<div class="wpds-ui-stat-card-label"><?php esc_html_e( 'Lần triển khai gần nhất', 'html-deploy-studio' ); ?></div>
					<?php if ( $latest ) : ?>
						<div class="wpds-ui-stat-card-value" style="font-size:20px;"><?php echo esc_html( mysql2date( 'd/m/Y', $latest->created_at ) ); ?></div>
						<div class="wpds-ui-stat-card-sub" style="color:rgba(255,255,255,.85);">
							<?php
							printf(
								/* translators: 1: giờ:phút, 2: thời gian chạy (ms) */
								esc_html__( '%1$s · %2$s ms', 'html-deploy-studio' ),
								esc_html( mysql2date( 'H:i', $latest->created_at ) ),
								esc_html( number_format_i18n( $latest->duration_ms ) )
							);
							?>
						</div>
					<?php else : ?>
						<div class="wpds-ui-stat-card-value" style="font-size:20px;">—</div>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php
	}

	/** Toolbar tim kiem/loc/sap xep — CLIENT-SIDE tren dung dataset da render (khong goi API moi, xem
	 *  assets/js/wpds-history.js) — dung y het co che filter/pagination cua tab Tài nguyên
	 *  (wpds-assets.js). Trang thai loc chi gom 'success'/'archived' vi timeline von chi hien 2 loai
	 *  nay (khong bia them tuy chon 'failed'/'pending' khong bao gio xuat hien trong danh sach). */
	private static function render_history_toolbar() {
		?>
		<div class="wpds-history__toolbar" data-wpds-history-toolbar>
			<div class="wpds-history__toolbar-search">
				<?php Admin_Pages::render_icon( 'search', 15 ); ?>
				<input type="search" placeholder="<?php esc_attr_e( 'Tìm kiếm theo mã triển khai, ngày tháng…', 'html-deploy-studio' ); ?>" data-wpds-history-search aria-label="<?php esc_attr_e( 'Tìm kiếm lịch sử triển khai', 'html-deploy-studio' ); ?>">
			</div>
			<select class="wpds-history__toolbar-select" data-wpds-history-filter-status aria-label="<?php esc_attr_e( 'Lọc theo trạng thái', 'html-deploy-studio' ); ?>">
				<option value=""><?php esc_html_e( 'Tất cả trạng thái', 'html-deploy-studio' ); ?></option>
				<option value="success"><?php esc_html_e( 'Thành công', 'html-deploy-studio' ); ?></option>
				<option value="archived"><?php esc_html_e( 'Đã lưu trữ', 'html-deploy-studio' ); ?></option>
			</select>
			<select class="wpds-history__toolbar-select" data-wpds-history-sort aria-label="<?php esc_attr_e( 'Sắp xếp', 'html-deploy-studio' ); ?>">
				<option value="newest"><?php esc_html_e( 'Mới nhất trước', 'html-deploy-studio' ); ?></option>
				<option value="oldest"><?php esc_html_e( 'Cũ nhất trước', 'html-deploy-studio' ); ?></option>
			</select>
		</div>
		<?php
	}

	/** 1 timeline THAT cho 1 trang — GIU NGUYEN 100% dieu kien/logic cu (is_current qua
	 *  _wpds_deploy_id, dir_exists qua Version_Manager::version_dir_paths(), Logs_Table::
	 *  rollback_button_html()/status_badge_html(), self::diff_url()), chi doi khung hien thi thanh
	 *  timeline doc + card cho tung phien ban. data-search/data-status tren moi <li> phuc vu JS loc
	 *  client-side o toolbar (khong dung server). */
	private static function render_history_timeline( array $project, array $page, array $versions ) {
		?>
		<?php if ( count( $project['pages'] ) > 1 ) : ?>
			<div class="wpds-history__page-title"><?php Admin_Pages::render_icon( 'file-text', 14 ); ?> <?php echo esc_html( $page['post_title'] ); ?></div>
		<?php endif; ?>
		<ul class="wpds-history__timeline" data-wpds-history-list>
			<?php foreach ( $versions as $i => $row ) :
				$paths      = Version_Manager::version_dir_paths( $row->page_key, $row->version );
				$dir_exists = is_dir( $paths['render'] );
				$is_current = (int) get_post_meta( $page['post_id'], '_wpds_deploy_id', true ) === (int) $row->id;
				$prev       = isset( $versions[ $i + 1 ] ) ? $versions[ $i + 1 ] : null; // ke tiep trong mang = cu hon (DESC).
				$can_diff   = $prev && $dir_exists && is_dir( Version_Manager::version_dir_paths( $prev->page_key, $prev->version )['render'] );
				$search_txt = strtolower( $row->version . ' ' . mysql2date( 'd/m/Y H:i', $row->created_at ) );
				?>
				<li class="wpds-history__item<?php echo $is_current ? ' is-current' : ''; ?>" data-search="<?php echo esc_attr( $search_txt ); ?>" data-status="<?php echo esc_attr( $row->status ); ?>">
					<div class="wpds-history__item-rail">
						<span class="wpds-history__item-num"><?php echo esc_html( sprintf( '%02d', $i + 1 ) ); ?></span>
					</div>
					<div class="wpds-ui-card wpds-history__item-card">
						<div class="wpds-history__item-main">
							<div class="wpds-history__item-top">
								<code class="wpds-history__item-version"><?php echo esc_html( $row->version ); ?></code>
								<?php echo wp_kses_post( Logs_Table::status_badge_html( $row->status ) ); ?>
							</div>
							<div class="wpds-history__item-meta"><?php echo esc_html( mysql2date( 'd/m/Y H:i', $row->created_at ) ); ?> · <?php echo esc_html( number_format_i18n( $row->duration_ms ) ); ?> ms<?php if ( ! $dir_exists ) : ?> · <?php esc_html_e( 'Đã dọn dẹp', 'html-deploy-studio' ); ?><?php endif; ?></div>
							<?php if ( $is_current ) : ?>
								<div class="wpds-history__item-current">
									<?php Admin_Pages::render_icon( 'rocket', 13 ); ?> <?php esc_html_e( 'Đang sử dụng trên website', 'html-deploy-studio' ); ?>
									<span class="wpds-history__item-current-badge"><?php esc_html_e( 'Phiên bản hiện tại', 'html-deploy-studio' ); ?></span>
								</div>
							<?php endif; ?>
						</div>
						<div class="wpds-history__item-actions">
							<?php if ( ! $is_current ) : ?>
								<?php echo wp_kses( Logs_Table::rollback_button_html( $row, $page['post_id'] ), Html_Allowlist::tags() ); ?>
							<?php endif; ?>
							<?php if ( $can_diff ) : ?>
								<a class="wpds-ui-btn" href="<?php echo esc_url( self::diff_url( $row->page_key, $prev->version, $row->version ) ); ?>" target="_blank" rel="noopener noreferrer"><?php Admin_Pages::render_icon( 'git-compare', 14 ); ?> <?php esc_html_e( 'So sánh với bản trước', 'html-deploy-studio' ); ?></a>
							<?php endif; ?>
						</div>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php
	}

	/** Trang thai rong — CHI hien CTA "Triển khai ngay" khi that su co duong di THAT (dung y het
	 *  $add_url cua render_tab_deploy(), khong bia 1 nut khong lam gi). */
	private static function render_history_empty( array $project ) {
		$add_url       = add_query_arg(
			array( 'page' => 'wpds-wizard', 'project_id' => $project['project_key'] ),
			admin_url( 'admin.php' )
		);
		$is_project_id = Project_Registry::sanitize_id( $project['project_key'] ) !== '';
		?>
		<div class="wpds-ui-card">
			<div class="wpds-ui-state">
				<div class="wpds-ui-state-icon"><?php Admin_Pages::render_icon( 'history', 28 ); ?></div>
				<div class="wpds-ui-state-title"><?php esc_html_e( 'Chưa có lịch sử triển khai', 'html-deploy-studio' ); ?></div>
				<p><?php esc_html_e( 'Các phiên bản triển khai sẽ xuất hiện ở đây sau khi bạn triển khai project.', 'html-deploy-studio' ); ?></p>
				<?php if ( $is_project_id ) : ?>
					<p><a class="wpds-ui-btn wpds-ui-btn-primary" href="<?php echo esc_url( $add_url ); ?>"><?php Admin_Pages::render_icon( 'rocket', 14 ); ?> <?php esc_html_e( 'Triển khai ngay', 'html-deploy-studio' ); ?></a></p>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/** Sidebar tinh "Hướng dẫn về lịch sử triển khai" — dung y het cac guide sidebar khac trong Project
	 *  Detail (Assets, accordion don gian, KHONG mo modal/URL gia). BO HAN "Mẹo nhỏ" theo yeu
	 *  cau truc tiep (khong thay the bang gi). The "Thông tin" cuoi cung la noi dung THAT (mo ta dung
	 *  hanh vi rollback/phien ban hien tai da co that trong he thong), khong phai lien ket/hanh dong
	 *  gia. */
	private static function render_history_help() {
		$items = array(
			array(
				'icon'  => 'history',
				'title' => __( 'Lịch sử triển khai là gì?', 'html-deploy-studio' ),
				'desc'  => __( 'Tìm hiểu về các phiên bản triển khai.', 'html-deploy-studio' ),
				'body'  => __( 'Mỗi lần triển khai thành công tạo ra 1 phiên bản (version) riêng, lưu lại toàn bộ nội dung/tài nguyên tại thời điểm đó — cho phép xem lại hoặc khôi phục sau này.', 'html-deploy-studio' ),
			),
			array(
				'icon'  => 'rotate-ccw',
				'title' => __( 'Khôi phục phiên bản', 'html-deploy-studio' ),
				'desc'  => __( 'Hướng dẫn khôi phục phiên bản cũ.', 'html-deploy-studio' ),
				'body'  => __( 'Bấm "Khôi phục" trên phiên bản muốn dùng lại — trang sẽ chuyển về đúng nội dung của phiên bản đó. Chỉ khôi phục được phiên bản còn lưu trên máy chủ (chưa bị dọn dẹp).', 'html-deploy-studio' ),
			),
			array(
				'icon'  => 'git-compare',
				'title' => __( 'So sánh thay đổi', 'html-deploy-studio' ),
				'desc'  => __( 'Xem sự khác biệt giữa các phiên bản.', 'html-deploy-studio' ),
				'body'  => __( 'Bấm "So sánh với bản trước" để mở trang so sánh nội dung giữa phiên bản đó và phiên bản ngay trước nó.', 'html-deploy-studio' ),
			),
			array(
				'icon'  => 'circle-alert',
				'title' => __( 'Xử lý lỗi triển khai', 'html-deploy-studio' ),
				'desc'  => __( 'Các bước khắc phục khi triển khai thất bại.', 'html-deploy-studio' ),
				'body'  => __( 'Nếu thẻ "Triển khai thất bại" ở trên khác 0, mở tab Triển khai để xem trạng thái và thử triển khai lại.', 'html-deploy-studio' ),
			),
		);
		?>
		<div class="wpds-ui-card wpds-history__help">
			<div class="wpds-history__help-header">
				<span class="wpds-prj-workspace-col-icon"><?php Admin_Pages::render_icon( 'book-open', 18 ); ?></span>
				<div>
					<div class="wpds-prj-section-title"><?php esc_html_e( 'Hướng dẫn về lịch sử triển khai', 'html-deploy-studio' ); ?></div>
					<p class="wpds-prj-section-sub"><?php esc_html_e( 'Tìm hiểu cách sử dụng và quản lý lịch sử triển khai.', 'html-deploy-studio' ); ?></p>
				</div>
			</div>
			<div class="wpds-history__help-list">
				<?php foreach ( $items as $item ) : ?>
					<button type="button" class="wpds-history__help-item" data-wpds-history-help-toggle>
						<span class="wpds-history__help-item-icon"><?php Admin_Pages::render_icon( $item['icon'], 16 ); ?></span>
						<span class="wpds-history__help-item-body">
							<span class="wpds-history__help-item-title"><?php echo esc_html( $item['title'] ); ?></span>
							<span class="wpds-history__help-item-desc"><?php echo esc_html( $item['desc'] ); ?></span>
							<span class="wpds-history__help-item-more" hidden><?php echo esc_html( $item['body'] ); ?></span>
						</span>
						<span class="wpds-history__help-item-chevron"><?php Admin_Pages::render_icon( 'chevron-right', 16 ); ?></span>
					</button>
				<?php endforeach; ?>
			</div>
		</div>
		<div class="wpds-ui-card wpds-history__info">
			<span class="wpds-history__info-icon"><?php Admin_Pages::render_icon( 'info', 16 ); ?></span>
			<p><?php esc_html_e( 'Bạn có thể khôi phục bất kỳ phiên bản nào đã triển khai thành công. Phiên bản hiện tại đang được sử dụng trên website.', 'html-deploy-studio' ); ?></p>
		</div>
		<?php
	}

	/** URL toi trang so sanh 2 phien ban (xem Plugin::handle_diff_versions()) — nonce rieng theo tung page_key. */
	private static function diff_url( $page_key, $version_a, $version_b ) {
		return add_query_arg(
			array(
				'action'          => 'wpds_diff_versions',
				'page_key'        => rawurlencode( $page_key ),
				'version_a'       => rawurlencode( $version_a ),
				'version_b'       => rawurlencode( $version_b ),
				'wpds_diff_nonce' => wp_create_nonce( 'wpds_diff_versions_' . $page_key ),
			),
			admin_url( 'admin-post.php' )
		);
	}

}
