<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Admin_Pages {

	/**
	 * Doc $_GET['wpds_notice']/['wpds_message'] (ghi boi Plugin::redirect_with_notice() sau PRG-
	 * redirect) — GIU NGUYEN logic doc/sanitize nay, chi doi CACH HIEN: thay vi in thang
	 * `<div class="notice">` tinh, day vao hang doi __wpdsToastQueue de wpds-ui.js render thanh
	 * Toast (Bottom Notification, xem components.css) — khop tinh than Workspace moi thay vi
	 * "man hinh cau hinh Plugin". Vi tri goi ham nay trong tung trang KHONG con quan trong (khac
	 * truoc — trc day phai render dung cho tren cung), vi toast luon xuat hien co dinh o
	 * #wpds-toast-region da co san tu Workspace_Shell::render_open().
	 *
	 * PUBLIC (truoc la private): Project_Detail la class RIENG nhung cung nam trong Workspace va
	 * cung nhan PRG-redirect cua Plugin::redirect_with_notice() (vd luu menu du an) — khong goi duoc
	 * thi moi thao tac tren man do luu xong lai im lang, nguoi dung khong biet da luu duoc hay chua.
	 */
	public static function notice() {
		// Doc-CHI de HIEN THI 1 toast (khong lam thay doi trang thai/du lieu gi) — day la PRG-
		// redirect sau khi 1 form KHAC (co nonce rieng cua no) da xu ly xong va chuyen huong sang
		// day, nen ban than viec doc $_GET nay khong can nonce them; $type CHI so sanh === voi 1
		// chuoi co dinh (khong bao gio echo truc tiep gia tri tho), $message da qua
		// sanitize_text_field() ngay duoi.
		if ( empty( $_GET['wpds_notice'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- xem ghi chu tren.
			return;
		}
		$type    = sanitize_key( wp_unslash( $_GET['wpds_notice'] ) ) === 'success' ? 'success' : 'error'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- xem ghi chu tren.
		$message = isset( $_GET['wpds_message'] ) ? sanitize_text_field( rawurldecode( sanitize_text_field( wp_unslash( $_GET['wpds_message'] ) ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- xem ghi chu tren.
		if ( $message === '' ) {
			return;
		}
		// Gan 'before' vao wpds-ui (enqueue o footer cho moi trang wpds-*, xem Plugin::enqueue_admin_assets())
		// — ham nay chay giua trang, truoc khi footer in wpds-ui.js, nen queue van co san truoc khi
		// wpds-ui.js doc/flush, y het khi con in <script> tay.
		wp_add_inline_script(
			'wpds-ui',
			sprintf( '(window.__wpdsToastQueue = window.__wpdsToastQueue || []).push(%s);', wp_json_encode( array( 'type' => $type, 'message' => $message ) ) ),
			'before'
		);
	}

	/**
	 * Icon duong net dung chung cho man Dashboard (24x24, stroke=currentColor, cung quy uoc voi
	 * Workspace_Shell::render_nav_icon()) — tai dung DUNG path da co trong Workspace_Shell::NAV_ICONS
	 * cho nhung y nghia da co san trong plugin (rocket/folder/history/settings, "1
	 * icon cho 1 y nghia" xem ghi chu class-workspace-shell.php), chi dinh nghia MOI cho nhung y
	 * nghia CHUA co icon nao (check-circle/x-circle/bar-chart/activity/calendar/trend-*).
	 *
	 * public CO CHU DICH: Project_Detail dung lai DUNG bo icon nay — 2 man phai ve cung 1 net, khong
	 * khai bao lai 1 ban sao.
	 */
	public static function render_icon( $name, $size = 18 ) {
		$paths = array(
			'rocket'        => Workspace_Shell::NAV_ICONS['wpds-wizard'],
			'folder'        => Workspace_Shell::NAV_ICONS['wpds-projects'],
			'history'       => Workspace_Shell::NAV_ICONS['wpds-history'],
			'settings'      => Workspace_Shell::NAV_ICONS['wpds-settings'],
			'check-circle'  => '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
			'x-circle'      => '<circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/>',
			'bar-chart'     => '<line x1="12" y1="20" x2="12" y2="10"/><line x1="18" y1="20" x2="18" y2="4"/><line x1="6" y1="20" x2="6" y2="16"/>',
			'activity'      => '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
			'database'      => '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14a9 3 0 0 0 18 0V5"/><path d="M3 12a9 3 0 0 0 18 0"/>',
			'globe'         => '<circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>',
			'file'          => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>',
			'calendar'      => '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
			'chevron-down'  => '<polyline points="6 9 12 15 18 9"/>',
			// 'chevron-up' (09-2026, theo yeu cau truc tiep kem anh mau — nut tang gia tri cua o "Số
			// phiên bản lưu/trang", the "Sao lưu phiên bản" o Cài đặt hệ thống) — lat nguoc toa do
			// 'chevron-down', chua co san.
			'chevron-up'    => '<polyline points="18 15 12 9 6 15"/>',
			'chevron-right' => '<polyline points="9 18 15 12 9 6"/>',
			// 09-2026, theo yeu cau truc tiep "redesign header Deploy Center" — breadcrumb moi "[Home]
			// Projects > ..." can icon nha, chua co san trong catalog.
			'home'          => '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
			// 'chevron-left' (09-2026, theo yeu cau truc tiep — nut "Quay lại" trong Deploy Center them
			// icon mui ten trai, dung "ảnh mẫu") — lat nguoc toa do 'chevron-right', chua co san.
			'chevron-left'  => '<polyline points="15 18 9 12 15 6"/>',
			'trend-up'      => '<line x1="7" y1="17" x2="17" y2="7"/><polyline points="7 7 17 7 17 17"/>',
			'trend-down'    => '<line x1="7" y1="7" x2="17" y2="17"/><polyline points="17 7 17 17 7 17"/>',
			'trend-flat'    => '<line x1="5" y1="12" x2="19" y2="12"/>',
			'more-vertical' => '<circle cx="12" cy="5" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="12" cy="19" r="1"/>',
			'plus'          => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
			'eye'           => '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
			'trash'         => '<polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
			'check'         => '<polyline points="20 6 9 17 4 12"/>',
			'copy'          => '<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
			'edit'          => '<path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/>',
			'download'      => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
			'x'             => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
			'star'          => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
			'search'        => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
			'camera'        => '<path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2Z"/><circle cx="12" cy="13" r="4"/>',
			'layers'        => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>',
			// 09-2026, theo yeu cau truc tiep "TASK: REDESIGN THE GIAO DIỆN / THEME TAB" — 2 icon moi cho
			// tab Giao diện (header + the "Giao diện hiện tại"), chua co san trong catalog.
			'palette'       => '<path d="M12 22a1 1 0 0 1 0-20 10 9 0 0 1 10 9 5 5 0 0 1-5 5h-2.25a1.75 1.75 0 0 0-1.4 2.8l.3.4a1.75 1.75 0 0 1-1.4 2.8z"/>',
			'paintbrush'    => '<path d="m9.06 11.9 8.07-8.06a2.85 2.83 0 1 1 4 4l-8.06 8.07"/><path d="M7.07 14.94c-1.66 0-3 1.35-3 3.02 0 1.33-2.5 1.52-2 2.02 1.08 1.1 2.49 2.02 4 2.02 2.2 0 4-1.8 4-4.04a3.01 3.01 0 0 0-3-3.02z"/>',
			'file-text'     => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="16" y2="17"/>',
			'shopping-bag'  => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/>',
			// 'bulb' dung cho cac o goi y/thong tin nho (vd Product_Detail/Blog_Detail config panel) —
			// 'message' (icon tab "Chat" cua panel AI Copilot cu) da BO cung luc go bo AI Copilot 09-2026.
			'bulb'          => '<path d="M9 18h6"/><path d="M10 22h4"/><path d="M15.09 14c.18-.98.65-1.74 1.41-2.5A4.65 4.65 0 0 0 18 8 6 6 0 0 0 6 8c0 1.22.5 2.54 1.5 3.5.76.76 1.23 1.52 1.41 2.5"/>',
			// 3 icon cho "1. Chọn layout danh sách" (render_product_listing_config_panel()) — phân
			// biệt trực quan Grid/Slider/Carousel, cùng 1 icon 'alert-triangle' cho trạng thái "chưa
			// cài WooCommerce" của render_wc_status_banner().
			'grid'          => '<rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="13" y="3" width="8" height="8" rx="1.5"/><rect x="3" y="13" width="8" height="8" rx="1.5"/><rect x="13" y="13" width="8" height="8" rx="1.5"/>',
			'slider'        => '<rect x="2" y="6" width="20" height="12" rx="2"/><path d="m8 10-3 2 3 2"/><path d="m16 10 3 2-3 2"/>',
			'carousel'      => '<rect x="2" y="6" width="14" height="14" rx="2"/><rect x="8" y="4" width="14" height="14" rx="2" opacity=".55"/>',
			// 2 icon them cho "1. Chọn layout danh sách" cua Blog (List/Masonry — Grid dung chung voi
			// Sản phẩm o tren, Blog KHONG co Slider/Carousel).
			'list'          => '<rect x="3" y="4" width="6" height="6" rx="1"/><line x1="11" y1="7" x2="21" y2="7"/><rect x="3" y="14" width="6" height="6" rx="1"/><line x1="11" y1="17" x2="21" y2="17"/>',
			'masonry'       => '<rect x="3" y="3" width="8" height="10" rx="1.5"/><rect x="13" y="3" width="8" height="6" rx="1.5"/><rect x="13" y="11" width="8" height="10" rx="1.5"/><rect x="3" y="15" width="8" height="6" rx="1.5"/>',
			'alert-triangle' => '<path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
			// Nut "Lưu & áp dụng" (render_product_listing_config_panel()) — thay emoji 💾 bang icon
			// dia mem that, dong bo phong cach voi cac icon khac trong bo nay.
			'save'          => '<path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2Z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/>',
			// 2 icon cho banner trang thai WC (render_wc_status_banner()) — thay emoji 🖼/nut khong co
			// icon truoc do bang SVG that, dong bo voi 'trash' da co san (nut "Xoá sản phẩm mẫu").
			'image'         => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-5-5L5 21"/>',
			'external-link' => '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/>',
			// 3 icon cho popover "click-to-edit" redesign (render_product_style_popover()) — 1 cho moi
			// truong Co chu/Mau chu/Do dam, cong 'rotate-ccw' cho nut "Đặt lại mặc định".
			'scan'          => '<path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/>',
			'droplet'       => '<path d="M12 2.69 17.66 8.35a8 8 0 1 1-11.32 0z"/>',
			'sliders'       => '<line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/>',
			'rotate-ccw'    => '<path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/>',
			// 3 icon them cho trang Settings (08-2026, xem render_settings()) — 'shield' dung LAI DUNG
			// path da co san (truoc do chi ve inline cho dong "Chúng tôi cam kết bảo mật dữ liệu của
			// bạn" o Deploy Center), gio dua vao catalog chung de tai dung o Settings, tranh 2 noi ve 2
			// kieu khien nhau cho cung 1 y nghia "bảo mật".
			'shield'        => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
			'clock'         => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
			'mail'          => '<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22 6 12 13 2 6"/>',
			// 'zap' (08-2026, theo yeu cau truc tiep kem anh mau) — icon tia set cho tieu de "Thao tác
			// nhanh" ("nhanh" = toc do, dung y nghia chuan cua icon nay o moi bo icon duong net tuong tu).
			'zap'           => '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>',
			// 'info' (08-2026, theo yeu cau truc tiep — the "Thông tin hệ thống" moi o Settings) — vong
			// tron + chu "i", y nghia chuan cho "thong tin", chua co san trong catalog truoc do.
			'info'          => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>',
			// 'sparkles' (09-2026, theo yeu cau truc tiep kem anh mau — the "Gợi ý tạo nhanh với AI" o
			// Deploy Center) — chum lap lanh, y nghia chuan cho "AI/tao tu dong" trong da so bo icon
			// duong net (khac 'zap' — tia set, dung cho "nhanh/toc do", da dung cho tieu de "Thao tác
			// nhanh" o cho khac, khong hop ngu canh AI).
			'sparkles'      => '<path d="m12 3-1.9 5.8L4 11l6.1 2.2L12 19l1.9-5.8L20 11l-6.1-2.2z"/><path d="M5 3v4"/><path d="M19 17v4"/><path d="M3 5h4"/><path d="M17 19h4"/>',
			// 7 icon them cho redesign Buoc 5 "Xem trước" (Deploy Center, 09-2026, theo yeu cau truc
			// tiep kem anh mau) — device switcher (monitor/tablet/smartphone), browser chrome gia lap
			// (rotate-cw cho nut "Tải lại", lock cho address bar, maximize-2 cho nut Toàn màn hình),
			// circle-alert/eye-off cho trang thai Loi/Trong (chua co import hop le).
			'monitor'       => '<rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/>',
			'tablet'        => '<rect x="4" y="2" width="16" height="20" rx="2" ry="2"/><line x1="12" y1="18" x2="12.01" y2="18"/>',
			'smartphone'    => '<rect x="5" y="2" width="14" height="20" rx="2" ry="2"/><line x1="12" y1="18" x2="12.01" y2="18"/>',
			'rotate-cw'     => '<path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/>',
			'maximize-2'    => '<polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" y1="3" x2="14" y2="10"/><line x1="3" y1="21" x2="10" y2="14"/>',
			'minimize-2'    => '<polyline points="4 14 10 14 10 20"/><polyline points="20 10 14 10 14 4"/><line x1="14" y1="10" x2="21" y2="3"/><line x1="3" y1="21" x2="10" y2="14"/>',
			'lock'          => '<rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
			'circle-alert'  => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>',
			'eye-off'       => '<path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/>',
			// 3 icon them cho 3 category prompt moi (09-2026, theo yeu cau truc tiep "tạo thêm 3 lĩnh vực
			// phổ biến nữa") — Nhà hàng/Ẩm thực, Sự kiện/Cưới hỏi, Khóa học/Giáo dục.
			'utensils'      => '<path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>',
			'heart'         => '<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>',
			'graduation-cap' => '<path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>',
			// 'upload-cloud' (09-2026, theo yeu cau truc tiep kem anh mau — redesign Bước 2 "Tải lên
			// HTML") — dung DUNG path da co san (truoc gio ve inline cho icon dropzone chinh), dua vao
			// catalog chung de tai dung THEM cho icon "01 Tải file" trong mini timeline the trai.
			'upload-cloud'  => '<path d="M4 14.9A7 7 0 1 1 15.71 8h1.79a4.5 4.5 0 0 1 2.5 8.24"/><path d="M12 12v9"/><path d="m16 16-4-4-4 4"/>',
			// 11 icon them cho redesign Bước 4 "Tùy chọn" (09-2026, theo yeu cau truc tiep kem anh mau) —
			// moi tinh nang mo rong 1 icon rieng dung ngu nghia (PanelTop/PanelBottom/Newspaper/CircleHelp/
			// MapPin/MailPlus/Images/Users/Quote/Grid2X2), cong 'house' cho the "Trang chủ website".
			'house'         => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9v10a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V9"/>',
			'panel-top'     => '<rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/>',
			'panel-bottom'  => '<rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="15" x2="21" y2="15"/>',
			'newspaper'     => '<path d="M4 4h12a2 2 0 0 1 2 2v14H6a2 2 0 0 1-2-2V4Z"/><path d="M18 8h2a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H8"/><line x1="8" y1="8" x2="14" y2="8"/><line x1="8" y1="12" x2="14" y2="12"/><line x1="8" y1="16" x2="12" y2="16"/>',
			'circle-help'   => '<circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
			'map-pin'       => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
			'mail-plus'     => '<path d="M22 12.5V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h9"/><path d="m2 7 10 7 10-7"/><path d="M19 16v6"/><path d="M16 19h6"/>',
			'images'        => '<path d="M18 22H4a2 2 0 0 1-2-2V6"/><path d="m22 13-1.3-1.3a2.4 2.4 0 0 0-3.4 0L11 18"/><circle cx="12" cy="8" r="2"/><rect x="6" y="2" width="16" height="16" rx="2"/>',
			'users'         => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
			'quote'         => '<path d="M3 21c3 0 7-1 7-8V5c0-1.25-.76-2-2-2H4c-1.25 0-2 .75-2 2v6c0 1.25.75 2 2 2 1 0 1 0 1 1v1c0 1-1 2-2 2v3"/><path d="M15 21c3 0 7-1 7-8V5c0-1.25-.76-2-2-2h-4c-1.25 0-2 .75-2 2v6c0 1.25.75 2 2 2h.75c0 2.25.25 4-2.75 4v3"/>',
			'grid-2x2'      => '<rect x="3" y="3" width="8" height="8" rx="1"/><rect x="13" y="3" width="8" height="8" rx="1"/><rect x="3" y="13" width="8" height="8" rx="1"/><rect x="13" y="13" width="8" height="8" rx="1"/>',
			// 4 icon them cho redesign Bước 6 "Deploy" theo spec anh mau (moi loai file trong "Tổng
			// quan dự án"/"Phân tích website" 1 icon rieng dung ngu nghia — Braces cho CSS, FileCode2
			// cho JavaScript, Type cho Fonts, HardDrive cho Kích thước — thay 'layers'/'zap'/'edit'/
			// 'database' CU van con dung o Bước 3 "Thông tin dự án" (KHONG doi, $project_stats dung
			// chung giua 2 buoc — chi Bước 6 tu anh xa icon rieng qua $wpds_deploy6_stat_style, xem
			// ben duoi, tranh anh huong Bước 3 ngoai pham vi yeu cau).
			'braces'        => '<path d="M8 3H7a2 2 0 0 0-2 2v5a2 2 0 0 1-2 2 2 2 0 0 1 2 2v5c0 1.1.9 2 2 2h1"/><path d="M16 21h1a2 2 0 0 0 2-2v-5c0-1.1.9-2 2-2a2 2 0 0 1-2-2V5a2 2 0 0 0-2-2h-1"/>',
			'file-code-2'   => '<path d="M4 22h14a2 2 0 0 0 2-2V7.5L14.5 2H6a2 2 0 0 0-2 2v4"/><polyline points="14 2 14 8 20 8"/><path d="m5 12-3 3 3 3"/><path d="m10 18 3-3-3-3"/>',
			'type'          => '<polyline points="4 7 4 4 20 4 20 7"/><line x1="9" y1="20" x2="15" y2="20"/><line x1="12" y1="4" x2="12" y2="20"/>',
			'hard-drive'    => '<line x1="22" y1="12" x2="2" y2="12"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/><line x1="6" y1="16" x2="6.01" y2="16"/><line x1="10" y1="16" x2="10.01" y2="16"/>',
			// 'cloud-download' (09-2026, theo yeu cau truc tiep kem anh mau redesign trang Cài đặt hệ
			// thống — the "Sao lưu phiên bản" TRUOC DAY dung tam icon 'clock' (dong ho), khong dung ngu
			// nghia "sao lưu/backup". Doi sang icon may (cloud) + mui ten xuong, dung y nghia chuan cho
			// backup/download ban sao luu.
			'cloud-download' => '<path d="M12 13v8l-4-4"/><path d="m12 21 4-4"/><path d="M4.393 15.269A7 7 0 1 1 15.71 8h1.79a4.5 4.5 0 0 1 2.436 8.284"/>',
			// 'book-open' (09-2026, theo yeu cau truc tiep kem anh mau redesign trang Cài đặt hệ thống —
			// the "Tài liệu hướng dẫn" TRUOC DAY dung tam icon 'file-text' cho ca tieu de the LAN nut
			// "Xem tài liệu hướng dẫn") — icon quyen sach mo, dung ngu nghia "tài liệu/hướng dẫn" hon.
			'book-open'      => '<path d="M12 7v14"/><path d="M3 18a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h5a4 4 0 0 1 4 4 4 4 0 0 1 4-4h5a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1h-6a3 3 0 0 0-3 3 3 3 0 0 0-3-3z"/>',
			// 'git-compare' (09-2026, redesign tab "Lịch sử" — nut/link "So sánh với bản trước" doi tu
			// chu "→" tran sang co icon dung ngu nghia "so sánh 2 nhánh/2 phiên bản") — 2 duong nhanh
			// doc + 2 dau mui ten ngang, dung quy uoc icon "compare" chuan (Lucide GitCompare).
			'git-compare'    => '<circle cx="6" cy="18" r="3"/><circle cx="18" cy="6" r="3"/><path d="M6 21V9a9 9 0 0 0 9 9"/><path d="M18 3v12a9 9 0 0 1-9-9"/>',
		);
		if ( ! isset( $paths[ $name ] ) ) {
			return;
		}
		echo wp_kses( '<svg width="' . esc_attr( $size ) . '" height="' . esc_attr( $size ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $paths[ $name ] . '</svg>', Html_Allowlist::svg_tags() );
	}

	/**
	 * "+12% so với hôm qua" kèm icon xu hướng — CHỈ hiện khi có dữ liệu THẬT để so sánh (không bịa %
	 * khi thiếu dữ liệu hôm qua). $polarity='up': giá trị CAO hơn là TỐT (số Deploy/Thành công/Tỷ lệ
	 * thành công) → mũi tên lên tô màu xanh khi tăng. $polarity='down': giá trị THẤP hơn là TỐT (số
	 * Thất bại) → màu ĐẢO NGƯỢC so với hướng mũi tên (tăng = xấu = đỏ dù mũi tên vẫn chỉ lên đúng
	 * hướng tăng thực tế). $mode='point': $today_val/$yday_val ĐÃ là 2 con số phần trăm (vd tỷ lệ
	 * thành công 0-100) — dùng HIỆU SỐ ĐIỂM % thay vì %-thay-đổi-tương-đối (60%→80% phải đọc là
	 * "+20 điểm %", không phải "+33%" — dễ hiểu lầm là 33 điểm %).
	 */
	private static function render_trend( $today_val, $yday_val, $polarity = 'up', $mode = 'relative' ) {
		if ( $yday_val === null || $today_val === null ) {
			printf( '<span class="wpds-dashboard-trend is-flat"><span>%s</span></span>', esc_html__( 'Chưa đủ dữ liệu', 'html-deploy-studio' ) );
			return;
		}
		if ( (float) $today_val === (float) $yday_val ) {
			echo '<span class="wpds-dashboard-trend is-flat">';
			self::render_icon( 'trend-flat', 12 );
			printf( '<span>%s</span></span>', esc_html__( 'Không thay đổi', 'html-deploy-studio' ) );
			return;
		}
		if ( $mode === 'point' ) {
			$diff = (int) round( $today_val - $yday_val );
			$up   = $diff > 0;
			$good = $up === ( $polarity === 'up' );
			printf( '<span class="wpds-dashboard-trend %s">', $good ? 'is-good' : 'is-bad' );
			self::render_icon( $up ? 'trend-up' : 'trend-down', 12 );
			printf(
				'<span>%s</span></span>',
				esc_html( sprintf(
					/* translators: %s: dấu +/- và số điểm phần trăm chênh lệch, vd "+20" */
					__( '%s điểm %% so với hôm qua', 'html-deploy-studio' ),
					( $diff > 0 ? '+' : '' ) . $diff
				) )
			);
			return;
		}
		if ( (float) $yday_val === 0.0 ) {
			$diff = $today_val - $yday_val;
			$up   = $diff > 0;
			$good = $up === ( $polarity === 'up' );
			printf( '<span class="wpds-dashboard-trend %s">', $good ? 'is-good' : 'is-bad' );
			self::render_icon( $up ? 'trend-up' : 'trend-down', 12 );
			printf(
				'<span>%s</span></span>',
				esc_html( sprintf(
					/* translators: %s: dấu +/- và số lượng chênh lệch so với hôm qua */
					__( '%s so với hôm qua', 'html-deploy-studio' ),
					( $diff > 0 ? '+' : '' ) . number_format_i18n( $diff )
				) )
			);
			return;
		}
		$pct  = (int) round( ( ( $today_val - $yday_val ) / $yday_val ) * 100 );
		$up   = $pct > 0;
		$good = $up === ( $polarity === 'up' );
		printf( '<span class="wpds-dashboard-trend %s">', $good ? 'is-good' : 'is-bad' );
		self::render_icon( $up ? 'trend-up' : 'trend-down', 12 );
		printf(
			'<span>%s</span></span>',
			esc_html( sprintf(
				/* translators: %s: dấu +/- và phần trăm chênh lệch so với hôm qua, vd "+12%%" */
				__( '%s%% so với hôm qua', 'html-deploy-studio' ),
				( $pct > 0 ? '+' : '' ) . $pct
			) )
		);
	}

	/**
	 * Ban rieng cua render_trend() cho the "Hiệu năng build" — dien dat "nhanh hơn/chậm hơn" thay vi
	 * dau +/-, vi thoi gian build GIAM la TOT (nguoc voi cach doc +% thong thuong). $today_ms/
	 * $yday_ms lay tu DB::avg_duration_ms_between() — da tra ve null san neu 1 trong 2 ngay KHONG co
	 * deploy thanh cong nao (khong bia trend tu 1 mau don le/khong co mau).
	 * KHONG CON DUOC GOI (0.29.4): the "Hiệu năng build" da bi go khoi Dashboard theo yeu cau truc
	 * tiep cua user. Giu lai ham nay (khong xoa) phong khi can dung lai; xem class-db.php
	 * avg_duration_ms_between() (cung khong con caller nao khac).
	 */
	private static function render_duration_trend( $today_ms, $yday_ms ) {
		if ( $today_ms === null || $yday_ms === null || (float) $yday_ms <= 0.0 ) {
			printf( '<span class="wpds-dashboard-trend is-flat"><span>%s</span></span>', esc_html__( 'Chưa đủ dữ liệu', 'html-deploy-studio' ) );
			return;
		}
		if ( (int) round( $today_ms ) === (int) round( $yday_ms ) ) {
			echo '<span class="wpds-dashboard-trend is-flat">';
			self::render_icon( 'trend-flat', 12 );
			printf( '<span>%s</span></span>', esc_html__( 'Không thay đổi', 'html-deploy-studio' ) );
			return;
		}
		$pct    = (int) round( ( ( $yday_ms - $today_ms ) / $yday_ms ) * 100 ); // duong = nhanh hon (thoi gian giam).
		$faster = $pct > 0;
		printf( '<span class="wpds-dashboard-trend %s">', $faster ? 'is-good' : 'is-bad' );
		self::render_icon( $faster ? 'trend-up' : 'trend-down', 12 );
		printf(
			'<span>%s</span></span>',
			esc_html( sprintf(
				/* translators: 1: phần trăm chênh lệch thời gian build, 2: "nhanh" hoặc "chậm" */
				__( '%1$d%% %2$s hơn hôm qua', 'html-deploy-studio' ),
				abs( $pct ),
				$faster ? __( 'nhanh', 'html-deploy-studio' ) : __( 'chậm', 'html-deploy-studio' )
			) )
		);
	}

	/**
	 * "Tốt/Trung bình/Chậm" cho the Hiệu năng build — nguong TU DAT (800ms/2500ms), KHONG doc tu 1
	 * benchmark/percentile lich su that nao (plugin chua co du lieu do de suy nguong "dung"), chi la
	 * 1 phan loai UX hop ly cho quy mo build 1 trang HTML tinh. So ms hien thi VAN la so THAT.
	 * KHONG CON DUOC GOI (0.29.4): xem ghi chu o render_duration_trend() ngay tren.
	 */
	private static function classify_avg_duration( $ms ) {
		if ( $ms === null ) {
			return null;
		}
		if ( $ms <= 800 ) {
			return array( 'label' => __( 'Tốt', 'html-deploy-studio' ), 'class' => 'wpds-ui-badge-success' );
		}
		if ( $ms <= 2500 ) {
			return array( 'label' => __( 'Trung bình', 'html-deploy-studio' ), 'class' => 'wpds-ui-badge-warning' );
		}
		return array( 'label' => __( 'Chậm', 'html-deploy-studio' ), 'class' => 'wpds-ui-badge-danger' );
	}

	/**
	 * Tinh toa do SVG cho bieu do "Tỷ lệ deploy theo ngày" (08-2026, theo yeu cau truc tiep kem anh mau
	 * "sửa lại thành biểu đồ như ảnh, có con số và thứ 2 3 4 5 6 7 CN" — doi tu bieu do COT sang bieu
	 * do DUONG co truc tung so + nhan thu trong tuan). $chart_days la mang 7 phan tu date/success/
	 * failed/is_today da co san trong render_dashboard(); $chart_max la gia tri lon nhat trong do,
	 * dung de tinh 1 truc tung "dep" (chia het cho 4, toi thieu 4, 5 muc 0..max deu nhau — giong kieu
	 * 0/25/50/75/100 cua anh mau, nhung TU DAT theo du lieu that thay vi hardcode 100).
	 */
	private static function build_dashboard_chart_geometry( array $chart_days, $chart_max ) {
		$w      = 760;
		$h      = 240;
		$pad_l  = 34;
		$pad_r  = 10;
		$pad_t  = 14;
		$pad_b  = 28;
		$plot_w = $w - $pad_l - $pad_r;
		$plot_h = $h - $pad_t - $pad_b;
		$axis_max = max( 4, (int) ceil( $chart_max / 4 ) * 4 );
		$n      = count( $chart_days );
		$step_x = $n > 1 ? $plot_w / ( $n - 1 ) : 0;
		$y_for  = function ( $val ) use ( $pad_t, $plot_h, $axis_max ) {
			return $pad_t + $plot_h * ( 1 - min( 1, $axis_max > 0 ? $val / $axis_max : 0 ) );
		};
		$success = array();
		$failed  = array();
		foreach ( $chart_days as $i => $day ) {
			$x = $pad_l + $i * $step_x;
			$success[] = array( 'x' => round( $x, 1 ), 'y' => round( $y_for( $day['success'] ), 1 ) );
			$failed[]  = array( 'x' => round( $x, 1 ), 'y' => round( $y_for( $day['failed'] ), 1 ) );
		}
		$to_points = function ( $pts ) {
			return implode( ' ', array_map( function ( $p ) { return $p['x'] . ',' . $p['y']; }, $pts ) );
		};
		$baseline = round( $pad_t + $plot_h, 1 );
		$area     = $n > 0 ? $to_points( $success ) . ' ' . end( $success )['x'] . ',' . $baseline . ' ' . $success[0]['x'] . ',' . $baseline : '';
		$gridlines = array();
		for ( $k = 0; $k <= 4; $k++ ) {
			$val = (int) round( $axis_max * $k / 4 );
			$gridlines[] = array( 'value' => $val, 'y' => round( $y_for( $val ), 1 ) );
		}
		return array(
			'w'              => $w,
			'h'              => $h,
			'pad_l'          => $pad_l,
			'pad_r'          => $pad_r,
			'success_points' => $success,
			'failed_points'  => $failed,
			'success_poly'   => $to_points( $success ),
			'failed_poly'    => $to_points( $failed ),
			'area_poly'      => $area,
			'gridlines'      => $gridlines,
		);
	}

	/**
	 * Header dang "hero" gradient dung CHUNG cho cac trang chinh (08-2026, theo yeu cau truc tiep "Làm
	 * header trang X giống như trang Dashboard nhé" — ap dung cho Settings/Deploy History/Deploy
	 * Center/Projects/Template Library, tach ra tu markup Dashboard tu viet rieng truoc do de dung
	 * lai). $icon la icon BEN TRAI, LUON khop icon that su cua trang do trong Workspace_Shell::
	 * NAV_ICONS (dung y "icon... tương ứng với từng trang" — moi trang 1 icon dung nghia, khong dung
	 * chung 1 icon 'grid' nhu Dashboard). $right_html la HTML TIN CAY (da esc_*() san boi noi goi) cho
	 * cum noi dung BEN PHAI — MOI trang tu quyet dinh noi dung phu hop rieng no (nut hanh dong nhu "+
	 * Tạo dự án mới"/"+ Thêm Template", hoac '' neu trang khong co gi can dat o do) — KHONG dung chung
	 * cum gauge/mini-stat/badge cua rieng Dashboard (do la du lieu CHI Dashboard moi co, ap len trang
	 * khac se thanh bia so lieu).
	 */
	private static function render_page_hero( $icon, $title, $subtitle, $right_html = '', $illustration_module = '' ) {
		?>
		<div class="wpds-dashboard-header wpds-dashboard-header-hero">
			<div class="wpds-dashboard-hero-left">
				<div class="wpds-dashboard-hero-icon"><?php self::render_icon( $icon, 22 ); ?></div>
				<div>
					<h1 class="wpds-dashboard-title"><?php echo esc_html( $title ); ?></h1>
					<p class="wpds-dashboard-subtitle"><?php echo esc_html( $subtitle ); ?></p>
				</div>
			</div>
			<?php if ( $illustration_module !== '' ) : self::render_hero_bg_illustration( $illustration_module ); endif; ?>
			<?php if ( $right_html !== '' ) : ?>
				<div class="wpds-dashboard-hero-right"><?php echo wp_kses( $right_html, Html_Allowlist::tags() ); ?></div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * 1 icon-glyph (path/shape data lay THANG tu Workspace_Shell::NAV_ICONS / bo icon 24×24 stroke
	 * cua render_icon(), y het icon that su cua trang) dat vao giua 1 the tron trong minh hoa nen
	 * header — dam bao icon trong minh hoa trang tri LUON khop 100% icon that cua module lien quan,
	 * khong bia icon rieng. $cx/$cy la tam the (toa do trong viewBox 680×168), $scale ~1.15 cho the
	 * 50×50 (icon1/icon2), ~1.0 cho the 44×52 hep hon (icon3).
	 */
	private static function render_hero_glyph( $path_d, $cx, $cy, $scale ) {
		$half = 12 * $scale;
		echo wp_kses(
			sprintf(
				'<g transform="translate(%s,%s) scale(%s)" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">%s</g>',
				esc_attr( round( $cx - $half, 2 ) ),
				esc_attr( round( $cy - $half, 2 ) ),
				esc_attr( $scale ),
				$path_d
			),
			Html_Allowlist::svg_tags()
		);
	}

	/**
	 * Minh hoa NEN header (kien truc "lop nen tuyet doi" port tu source that wp-help-lite, xem
	 * changelog 0.42.0/0.42.1) dung CHUNG cho CA 6 trang chinh (09-2026, theo yeu cau truc tiep "thiết
	 * kế lại ảnh nền header... cho đúng từng module chức năng" — moi trang PHAI co bo icon + mockup
	 * rieng dung y nghia module cua no, khong dung chung 1 bo nhu truoc). Phan CHUNG khong doi giua cac
	 * trang (hub xoay + 3 "thanh truot" + duong noi net dut + "ve tinh" trai + deco goc + may bay giay +
	 * chau cay) — CHI 3 icon-the noi + noi dung "man hinh mockup" ben phai la khac nhau theo $module,
	 * lay tu bang $modules duoi day. 3 icon LUON tai dung dung path that cua Workspace_Shell::NAV_ICONS
	 * / render_icon() (xem render_hero_glyph()) de dam bao "đúng từng module chức năng" thay vi bia
	 * hinh tuy y nhu ban 0.40.x-0.42.0 truoc do.
	 */
	/**
	 * 09-2026, theo yeu cau truc tiep "redesign header Deploy Center giống ảnh reference" — doi tu
	 * private sang public de Project_Detail::render() goi TAI DUNG chinh minh hoa nay (module
	 * 'projects', da co san — danh sach "the du an" voi cham trang thai khop dung ngu canh 1 project
	 * cu the) thay vi ve rieng 1 minh hoa moi, dung tinh than "REUSE, khong duplicate" cua yeu cau.
	 * Hanh vi ham KHONG doi gi, chi mo rong pham vi truy cap.
	 */
	public static function render_hero_bg_illustration( $module ) {
		$modules = array(
			// Dashboard: 3 module duoc truy cap nhieu nhat tu day — Deploy Center (rocket) / Template
			// Library (grid) / Deploy History (history). Man mockup GIU NGUYEN dang "luoi 6 the" tu ban
			// 0.42.0 — vi day la trang TONG QUAN, 1 man hinh dashboard chung chung dung y nghia san.
			'dashboard'         => array(
				'icon1'  => '<path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z"/><path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z"/><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0"/><path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"/>',
				'icon2'  => '<rect x="3" y="3" width="18" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
				'icon3'  => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l4 2"/>',
				'mockup' => '<rect x="558" y="56" width="40" height="20" rx="5" fill="white"/><rect x="558" y="56" width="40" height="3.5" rx="2" fill="#22c55e"/><rect x="562" y="64" width="18" height="3" rx="1.5" fill="#e2e8f0"/><rect x="562" y="69" width="12" height="2.5" rx="1.25" fill="#f1f5f9"/><rect x="604" y="56" width="40" height="20" rx="5" fill="white"/><rect x="604" y="56" width="40" height="3.5" rx="2" fill="#4f46e5"/><rect x="608" y="64" width="18" height="3" rx="1.5" fill="#e2e8f0"/><rect x="608" y="69" width="12" height="2.5" rx="1.25" fill="#f1f5f9"/><rect x="558" y="82" width="40" height="20" rx="5" fill="white"/><rect x="558" y="82" width="40" height="3.5" rx="2" fill="#22c55e"/><rect x="562" y="90" width="18" height="3" rx="1.5" fill="#e2e8f0"/><rect x="562" y="95" width="12" height="2.5" rx="1.25" fill="#f1f5f9"/><rect x="604" y="82" width="40" height="20" rx="5" fill="white"/><rect x="604" y="82" width="40" height="3.5" rx="2" fill="#f59e0b"/><rect x="608" y="90" width="18" height="3" rx="1.5" fill="#e2e8f0"/><rect x="608" y="95" width="12" height="2.5" rx="1.25" fill="#f1f5f9"/><rect x="558" y="108" width="40" height="20" rx="5" fill="white"/><rect x="558" y="108" width="40" height="3.5" rx="2" fill="#e2e8f0"/><rect x="562" y="116" width="18" height="3" rx="1.5" fill="#e2e8f0"/><rect x="562" y="121" width="12" height="2.5" rx="1.25" fill="#f1f5f9"/><rect x="604" y="108" width="40" height="20" rx="5" fill="white"/><rect x="604" y="108" width="40" height="3.5" rx="2" fill="#4f46e5"/><rect x="608" y="116" width="18" height="3" rx="1.5" fill="#e2e8f0"/><rect x="608" y="121" width="12" height="2.5" rx="1.25" fill="#f1f5f9"/><rect x="558" y="132" width="86" height="8" rx="3" fill="#f8fafc"/><circle cx="566" cy="136" r="3" fill="#22c55e"/><rect x="573" y="134" width="26" height="3" rx="1.5" fill="#e2e8f0"/><rect x="620" y="134" width="18" height="3" rx="1.5" fill="#bfdbfe"/>',
			),
			// Projects: Website (globe) / Landing Page (file) / tong hop nhieu du an (layers) — khop
			// dung 3 loai da hien thi o cac pill loc that cua trang nay. 09-2026, theo yeu cau truc tiep
			// "vẽ lại ảnh nền header cho đúng với nội dung Dự án" — man mockup doi TU luoi "the website"
			// (browser-chrome, chung chung) SANG 1 DANH SACH DU AN (moi dong: 1 o vuong mau = icon du
			// an, 2 thanh chu = ten + meta, 1 cham trang thai o cuoi dong) — mo phong DUNG cau truc cac
			// the du an that hien thi ngay ben duoi header nay (tieu de + trang thai "Thành công"), dung
			// y "nội dung Dự án" ro rang hon la 1 luoi anh chung chung.
			'projects'          => array(
				'icon1'  => '<circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>',
				'icon2'  => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>',
				'icon3'  => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>',
				'mockup' => '<rect x="558" y="58" width="86" height="14" rx="4" fill="white"/><rect x="562" y="61" width="8" height="8" rx="2" fill="#4f46e5"/><rect x="574" y="62" width="30" height="3.5" rx="1.75" fill="#e2e8f0"/><rect x="574" y="68" width="18" height="2.5" rx="1.25" fill="#f1f5f9"/><circle cx="637" cy="65" r="3" fill="#22c55e"/><rect x="558" y="76" width="86" height="14" rx="4" fill="white"/><rect x="562" y="79" width="8" height="8" rx="2" fill="#22c55e"/><rect x="574" y="80" width="30" height="3.5" rx="1.75" fill="#e2e8f0"/><rect x="574" y="86" width="18" height="2.5" rx="1.25" fill="#f1f5f9"/><circle cx="637" cy="83" r="3" fill="#22c55e"/><rect x="558" y="94" width="86" height="14" rx="4" fill="white"/><rect x="562" y="97" width="8" height="8" rx="2" fill="#f59e0b"/><rect x="574" y="98" width="30" height="3.5" rx="1.75" fill="#e2e8f0"/><rect x="574" y="104" width="18" height="2.5" rx="1.25" fill="#f1f5f9"/><circle cx="637" cy="101" r="3" fill="#cbd5e1"/><rect x="558" y="112" width="86" height="14" rx="4" fill="white"/><rect x="562" y="115" width="8" height="8" rx="2" fill="#64748b"/><rect x="574" y="116" width="30" height="3.5" rx="1.75" fill="#e2e8f0"/><rect x="574" y="122" width="18" height="2.5" rx="1.25" fill="#f1f5f9"/><circle cx="637" cy="119" r="3" fill="#22c55e"/><rect x="558" y="132" width="86" height="8" rx="3" fill="#f8fafc"/><circle cx="566" cy="136" r="3" fill="#22c55e"/><rect x="573" y="134" width="26" height="3" rx="1.5" fill="#e2e8f0"/><rect x="620" y="134" width="18" height="3" rx="1.5" fill="#bfdbfe"/>',
			),
			// Deploy Center (Wizard): Tai len (download/import) / Hoan tat (check) / Cau hinh (gear) —
			// dung 3 buoc chinh cua luong "6 bước đơn giản" hien co ngay ben duoi header nay. Man mockup
			// doi thanh danh sach CAC BUOC (checklist doc) thay vi luoi, dung y "quy trinh tuan tu".
			'wizard'            => array(
				'icon1'  => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
				'icon2'  => '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
				'icon3'  => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
				'mockup' => '<rect x="558" y="58" width="86" height="14" rx="4" fill="white"/><circle cx="566" cy="65" r="5" fill="#22c55e"/><path d="m564 65 1.5 1.5 3-3" stroke="#fff" stroke-width="1.4" fill="none" stroke-linecap="round" stroke-linejoin="round"/><rect x="576" y="63" width="30" height="4" rx="2" fill="#e2e8f0"/><rect x="558" y="76" width="86" height="14" rx="4" fill="white"/><circle cx="566" cy="83" r="5" fill="#22c55e"/><path d="m564 83 1.5 1.5 3-3" stroke="#fff" stroke-width="1.4" fill="none" stroke-linecap="round" stroke-linejoin="round"/><rect x="576" y="81" width="30" height="4" rx="2" fill="#e2e8f0"/><rect x="558" y="94" width="86" height="14" rx="4" fill="#eef2ff"/><circle cx="566" cy="101" r="5" fill="#4f46e5"/><circle cx="566" cy="101" r="1.8" fill="#fff"/><rect x="576" y="99" width="30" height="4" rx="2" fill="#c7d2fe"/><rect x="558" y="112" width="86" height="14" rx="4" fill="#f8fafc"/><circle cx="566" cy="119" r="5" fill="none" stroke="#cbd5e1" stroke-width="1.6"/><rect x="576" y="117" width="26" height="4" rx="2" fill="#e2e8f0"/><rect x="558" y="132" width="86" height="8" rx="3" fill="#f8fafc"/><rect x="562" y="134" width="60" height="4" rx="2" fill="#c7d2fe"/><rect x="628" y="134" width="10" height="4" rx="2" fill="#22c55e"/>',
			),
			// Deploy History: Thoi gian (clock) / Thanh cong (check) / That bai (x) — khop dung 3 khai
			// niem cot loi cua bang lich su deploy ngay ben duoi. Man mockup doi thanh DANH SACH NHAT KY
			// (moi dong 1 cham trang thai xanh/do + 2 thanh) dung y "nhat ky nhieu lan deploy".
			'history'           => array(
				'icon1'  => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
				'icon2'  => '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
				'icon3'  => '<circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/>',
				'mockup' => '<rect x="558" y="58" width="86" height="14" rx="4" fill="white"/><circle cx="565" cy="65" r="3" fill="#22c55e"/><rect x="572" y="63" width="34" height="3.5" rx="1.75" fill="#e2e8f0"/><rect x="614" y="63" width="22" height="3.5" rx="1.75" fill="#dbeafe"/><rect x="558" y="76" width="86" height="14" rx="4" fill="white"/><circle cx="565" cy="83" r="3" fill="#22c55e"/><rect x="572" y="81" width="34" height="3.5" rx="1.75" fill="#e2e8f0"/><rect x="614" y="81" width="22" height="3.5" rx="1.75" fill="#dbeafe"/><rect x="558" y="94" width="86" height="14" rx="4" fill="white"/><circle cx="565" cy="101" r="3" fill="#ef4444"/><rect x="572" y="99" width="34" height="3.5" rx="1.75" fill="#e2e8f0"/><rect x="614" y="99" width="22" height="3.5" rx="1.75" fill="#fecaca"/><rect x="558" y="112" width="86" height="14" rx="4" fill="white"/><circle cx="565" cy="119" r="3" fill="#22c55e"/><rect x="572" y="117" width="34" height="3.5" rx="1.75" fill="#e2e8f0"/><rect x="614" y="117" width="22" height="3.5" rx="1.75" fill="#dbeafe"/><rect x="558" y="132" width="86" height="8" rx="3" fill="#f8fafc"/><circle cx="566" cy="136" r="3" fill="#22c55e"/><rect x="573" y="134" width="26" height="3" rx="1.5" fill="#e2e8f0"/><rect x="620" y="134" width="18" height="3" rx="1.5" fill="#bfdbfe"/>',
			),
			// Settings: Cau hinh (gear) / Bao mat (shield) / Tuy chinh (sliders) — khop dung khai niem
			// "cấu hình và tuỳ chỉnh thiết lập" cua trang. Man mockup doi thanh 3 DONG CONG TAC (toggle,
			// dung y "bật/tắt thiết lập") — 2 dong dau "bat" (indigo, cham lech phai), dong cuoi "tat"
			// (xam, cham lech trai).
			'settings'          => array(
				'icon1'  => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
				'icon2'  => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
				'icon3'  => '<line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/>',
				'mockup' => '<rect x="558" y="58" width="86" height="18" rx="5" fill="white"/><rect x="564" y="64" width="34" height="4" rx="2" fill="#e2e8f0"/><rect x="608" y="63" width="26" height="12" rx="6" fill="#4f46e5"/><circle cx="628" cy="69" r="5" fill="#fff"/><rect x="558" y="80" width="86" height="18" rx="5" fill="white"/><rect x="564" y="86" width="34" height="4" rx="2" fill="#e2e8f0"/><rect x="608" y="85" width="26" height="12" rx="6" fill="#4f46e5"/><circle cx="628" cy="91" r="5" fill="#fff"/><rect x="558" y="102" width="86" height="18" rx="5" fill="white"/><rect x="564" y="108" width="34" height="4" rx="2" fill="#e2e8f0"/><rect x="608" y="107" width="26" height="12" rx="6" fill="#e2e8f0"/><circle cx="614" cy="113" r="5" fill="#fff"/><rect x="558" y="132" width="86" height="8" rx="3" fill="#f8fafc"/><circle cx="566" cy="136" r="3" fill="#4f46e5"/><rect x="573" y="134" width="26" height="3" rx="1.5" fill="#e2e8f0"/><rect x="620" y="134" width="18" height="3" rx="1.5" fill="#c7d2fe"/>',
			),
		);
		if ( ! isset( $modules[ $module ] ) ) {
			return;
		}
		$m = $modules[ $module ];
		?>
		<div class="wpds-dashboard-hero-illustration" aria-hidden="true">
			<svg viewBox="0 0 680 168" fill="none" xmlns="http://www.w3.org/2000/svg" style="width:100%;height:100%;position:absolute;inset:0;">
				<defs>
					<linearGradient id="wpdsDhBg" x1="0" y1="0" x2="1" y2="0"><stop offset="0%" stop-color="#f0f4ff" stop-opacity="0"/><stop offset="28%" stop-color="#edf2ff" stop-opacity="0.55"/><stop offset="100%" stop-color="#e0eaff" stop-opacity="1"/></linearGradient>
					<linearGradient id="wpdsDhInd" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#818cf8"/><stop offset="100%" stop-color="#4f46e5"/></linearGradient>
					<linearGradient id="wpdsDhGrn" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#34d399"/><stop offset="100%" stop-color="#059669"/></linearGradient>
					<linearGradient id="wpdsDhAmb" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#fbbf24"/><stop offset="100%" stop-color="#d97706"/></linearGradient>
					<linearGradient id="wpdsDhScr" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#eff6ff"/><stop offset="100%" stop-color="#dbeafe"/></linearGradient>
					<filter id="wpdsDhSh" x="-20%" y="-20%" width="140%" height="140%"><feDropShadow dx="0" dy="4" stdDeviation="6" flood-color="rgba(79,70,229,0.18)"/></filter>
					<filter id="wpdsDhShSm" x="-20%" y="-20%" width="140%" height="140%"><feDropShadow dx="0" dy="3" stdDeviation="4" flood-color="rgba(79,70,229,0.14)"/></filter>
					<filter id="wpdsDhShLg" x="-10%" y="-10%" width="120%" height="130%"><feDropShadow dx="2" dy="8" stdDeviation="10" flood-color="rgba(99,102,241,0.18)"/></filter>
				</defs>
				<rect width="680" height="168" fill="url(#wpdsDhBg)"/>
				<circle cx="646" cy="16" r="5" fill="rgba(99,102,241,0.25)"/>
				<circle cx="662" cy="8" r="3.5" fill="rgba(139,92,246,0.2)"/>
				<circle cx="633" cy="25" r="3" fill="rgba(99,102,241,0.15)"/>
				<circle cx="172" cy="84" r="16" fill="white" filter="url(#wpdsDhShSm)"/>
				<circle cx="172" cy="84" r="11" fill="#eef2ff"/>
				<circle cx="172" cy="84" r="6" fill="#a5b4fc"/>
				<line x1="188" y1="84" x2="266" y2="84" stroke="#a5b4fc" stroke-width="2" stroke-dasharray="5,5" opacity="0.65"/>
				<line x1="346" y1="58" x2="374" y2="40" stroke="#a5b4fc" stroke-width="2" stroke-dasharray="5,5" opacity="0.75"/>
				<line x1="350" y1="84" x2="404" y2="84" stroke="#a5b4fc" stroke-width="2" stroke-dasharray="5,5" opacity="0.75"/>
				<line x1="346" y1="110" x2="374" y2="130" stroke="#a5b4fc" stroke-width="2" stroke-dasharray="5,5" opacity="0.65"/>
				<line x1="500" y1="84" x2="540" y2="84" stroke="#a5b4fc" stroke-width="2" stroke-dasharray="5,5" opacity="0.65"/>
				<circle cx="308" cy="84" r="42" fill="white" filter="url(#wpdsDhSh)"/>
				<circle cx="308" cy="84" r="34" fill="#f0f4ff"/>
				<line x1="290" y1="73" x2="326" y2="73" stroke="#c7d2fe" stroke-width="3" stroke-linecap="round"/>
				<circle cx="304" cy="73" r="6.5" fill="#4f46e5" stroke="white" stroke-width="2.5"/>
				<line x1="290" y1="84" x2="326" y2="84" stroke="#c7d2fe" stroke-width="3" stroke-linecap="round"/>
				<circle cx="316" cy="84" r="6.5" fill="#4f46e5" stroke="white" stroke-width="2.5"/>
				<line x1="290" y1="95" x2="326" y2="95" stroke="#c7d2fe" stroke-width="3" stroke-linecap="round"/>
				<circle cx="298" cy="95" r="6.5" fill="#22c55e" stroke="white" stroke-width="2.5"/>
				<rect x="228" y="14" width="50" height="50" rx="14" fill="url(#wpdsDhInd)" filter="url(#wpdsDhSh)"/>
				<?php self::render_hero_glyph( $m['icon1'], 253, 39, 1.15 ); ?>
				<rect x="228" y="106" width="50" height="50" rx="14" fill="url(#wpdsDhGrn)" filter="url(#wpdsDhSh)"/>
				<?php self::render_hero_glyph( $m['icon2'], 253, 131, 1.15 ); ?>
				<rect x="374" y="58" width="44" height="52" rx="12" fill="url(#wpdsDhAmb)" filter="url(#wpdsDhShSm)"/>
				<?php self::render_hero_glyph( $m['icon3'], 396, 84, 1.0 ); ?>
				<path d="M548 145 L658 145 L654 160 L552 160 Z" fill="url(#wpdsDhScr)" filter="url(#wpdsDhShLg)"/>
				<rect x="588" y="156" width="28" height="6" rx="3" fill="#bfdbfe"/>
				<rect x="548" y="24" width="110" height="124" rx="10" fill="white" filter="url(#wpdsDhShLg)"/>
				<rect x="548" y="24" width="110" height="124" rx="10" stroke="#c7d8f2" stroke-width="1.5" fill="none"/>
				<rect x="554" y="30" width="98" height="112" rx="7" fill="#f0f4ff"/>
				<rect x="558" y="34" width="86" height="16" rx="5" fill="#4f46e5"/>
				<circle cx="568" cy="42" r="5" fill="rgba(255,255,255,0.22)"/>
				<rect x="578" y="38" width="36" height="4" rx="2" fill="rgba(255,255,255,0.6)"/>
				<rect x="578" y="46" width="22" height="3" rx="1.5" fill="rgba(255,255,255,0.35)"/>
				<?php echo wp_kses( $m['mockup'], Html_Allowlist::svg_tags() ); ?>
				<g transform="translate(646,136) rotate(-18)" opacity="0.75">
					<path d="M0 9 L26 0 L8 18 Z" fill="#60a5fa"/>
					<path d="M8 18 L6 11 L26 0 Z" fill="#93c5fd"/>
				</g>
				<rect x="660" y="150" width="6" height="16" rx="3" fill="#4ade80" opacity="0.9"/>
				<ellipse cx="655" cy="147" rx="12" ry="7" fill="#22c55e" opacity="0.92" transform="rotate(-30 655 147)"/>
				<ellipse cx="668" cy="144" rx="10" ry="6" fill="#4ade80" opacity="0.85" transform="rotate(22 668 144)"/>
				<ellipse cx="661" cy="136" rx="8" ry="4.5" fill="#86efac" opacity="0.9" transform="rotate(-8 661 136)"/>
			</svg>
		</div>
		<?php
	}

	/**
	 * 1 the thong ke — hop icon trang trong suot BEN TRAI + cot nhan/so lieu/(tuy chon) badge/trend/
	 * sub-text BEN PHAI, tren nen GRADIENT mau ($color) "noi bat", bo cuc NGANG (08-2026, theo yeu cau
	 * truc tiep kem anh mau "icon bên trái á" — truoc do la bo cuc DOC, icon xep TREN nhan). $trend_cb
	 * la 1 callable in truc tiep (echo) phan trend, de tai dung nguyen ham render_trend()/
	 * render_duration_trend() thay vi phai tra ve chuoi roi echo lai. Ban dau chi dung cho luoi 5 the
	 * Dashboard, sau do tai dung THEM cho luoi 5 the thong ke Deploy History (theo yeu cau truc tiep
	 * "css... màu nền giống như trang tổng quan") — xem cac lop mau .wpds-ui-stat-card-vivid-* trong
	 * components.css.
	 */
	private static function render_dashboard_stat_card( $icon, $color, $label, $value, $badge = null, ?callable $trend_cb = null, $sub = '' ) {
		?>
		<div class="wpds-ui-card wpds-ui-stat-card wpds-ui-stat-card-vivid wpds-ui-stat-card-vivid-<?php echo esc_attr( $color ); ?>">
			<div class="wpds-dashboard-stat-icon-box wpds-dashboard-stat-icon-box-vivid"><?php self::render_icon( $icon, 20 ); ?></div>
			<div class="wpds-ui-stat-card-body">
				<div class="wpds-ui-stat-card-label"><?php echo esc_html( $label ); ?></div>
				<div class="wpds-ui-stat-card-value">
					<?php echo esc_html( $value ); ?>
					<?php if ( $badge ) : ?><span class="wpds-ui-badge <?php echo esc_attr( $badge['class'] ); ?>" style="font-size:11px;vertical-align:middle;"><?php echo esc_html( $badge['label'] ); ?></span><?php endif; ?>
				</div>
				<?php if ( $trend_cb ) : $trend_cb(); endif; ?>
				<?php if ( $sub !== '' ) : ?><div class="wpds-ui-stat-card-sub"><?php echo esc_html( $sub ); ?></div><?php endif; ?>
			</div>
		</div>
		<?php
	}

	public static function render_dashboard() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$total    = DB::count_all();
		$success  = DB::count_by_status( 'success' );
		$failed   = DB::count_by_status( 'failed' );
		$projects = Project_Grouper::get_all_projects();

		$success_rate  = $total > 0 ? round( ( $success / $total ) * 100 ) : null;
		$storage_bytes = Project_Grouper::dashboard_storage_bytes();

		// Trend "hom nay vs hom qua" — khung gio SITE-LOCAL (current_time()), khop dung voi cach
		// created_at duoc ghi luc insert (xem DB::count_between()). Khoang nua-mo [start, end) tranh
		// dem trung/thieu o ranh gioi 00:00.
		$today           = current_time( 'Y-m-d' );
		$yesterday       = gmdate( 'Y-m-d', strtotime( $today ) - DAY_IN_SECONDS );
		$today_start     = $today . ' 00:00:00';
		$today_end       = gmdate( 'Y-m-d', strtotime( $today ) + DAY_IN_SECONDS ) . ' 00:00:00';
		$yesterday_start = $yesterday . ' 00:00:00';
		$yesterday_end   = $today_start;

		$today_total   = DB::count_between( $today_start, $today_end );
		$yday_total    = DB::count_between( $yesterday_start, $yesterday_end );
		$today_success = DB::count_between( $today_start, $today_end, 'success' );
		$yday_success  = DB::count_between( $yesterday_start, $yesterday_end, 'success' );
		$today_failed  = DB::count_between( $today_start, $today_end, 'failed' );
		$yday_failed   = DB::count_between( $yesterday_start, $yesterday_end, 'failed' );
		$today_rate    = $today_total > 0 ? ( $today_success / $today_total ) * 100 : null;
		$yday_rate     = $yday_total > 0 ? ( $yday_success / $yday_total ) * 100 : null;

		// Bieu do "Tỷ lệ deploy theo ngày" — 7 ngay gan nhat, TU DIEN 0 cho ngay khong co deploy (
		// DB::count_daily_by_status() chi tra ve ngay THUC SU co du lieu, xem docblock ham do).
		$daily_raw = DB::count_daily_by_status( 7 );
		$by_day    = array();
		foreach ( $daily_raw as $row ) {
			$by_day[ $row->day ] = $row;
		}
		$chart_days = array();
		$chart_max  = 1; // toi thieu 1 de tranh chia cho 0 khi ca 7 ngay deu trong.
		for ( $i = 6; $i >= 0; $i-- ) {
			$d   = gmdate( 'Y-m-d', strtotime( $today ) - ( $i * DAY_IN_SECONDS ) );
			$row = isset( $by_day[ $d ] ) ? $by_day[ $d ] : null;
			$s   = $row ? (int) $row->success : 0;
			$f   = $row ? (int) $row->failed : 0;
			$chart_days[] = array( 'date' => $d, 'success' => $s, 'failed' => $f, 'is_today' => $d === $today );
			$chart_max    = max( $chart_max, $s, $f );
		}
		$chart_has_data = array_sum( array_column( $chart_days, 'success' ) ) + array_sum( array_column( $chart_days, 'failed' ) ) > 0;

		// "Hoạt động gần đây" — 08-2026, theo yeu cau truc tiep (kem anh mau) them PHAN TRANG THAT (anh
		// mau co "Hiển thị 5 trong tổng số 24 hoạt động" + nut trang 1/2/3) thay vi 1 danh sach 5 dong
		// tinh nhu truoc. Dung lai DB::query_history() (da xay cho Deploy History, tu tra ve ca
		// ->resolved_post_id/->resolved_title qua JOIN — khong can Project_Grouper::post_id_map_by_page_key()
		// rieng nua) thay vi DB::get_latest() — GET param rieng 'activity_page' (khong trung
		// 'paged'/Deploy History) de tu-phan-trang tren chinh URL Dashboard, khong anh huong link/bo loc
		// nao khac cua trang.
		$wpds_activity_per_page = 5;
		$wpds_activity_page     = isset( $_GET['activity_page'] ) ? max( 1, (int) $_GET['activity_page'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- chi phan trang hien thi, khong ghi gi.
		$wpds_activity_result   = DB::query_history( array( 'per_page' => $wpds_activity_per_page, 'paged' => $wpds_activity_page ) );
		$recent                 = $wpds_activity_result['items'];
		$wpds_activity_total    = (int) $wpds_activity_result['total'];
		$wpds_activity_pages    = max( 1, (int) ceil( $wpds_activity_total / $wpds_activity_per_page ) );

		Workspace_Shell::render_open( 'wpds-dashboard' );
		?>
			<?php self::notice(); ?>

			<?php
			// 09-2026, theo yeu cau truc tiep "trang Dashboard cũng thiết kế ảnh nền header chèn lại cho
			// đúng từng module chức năng" — chuyen sang dung CHUNG render_hero_bg_illustration('dashboard')
			// (xem ham nay, va noi dung tung module o $modules['dashboard']) thay vi 1 khoi SVG viet tay
			// rieng nhu 0.42.0/0.42.1: 3 icon noi doi tu sparkle/shield-check/gear (bia, khong lien quan
			// WPDS) sang RAY DUNG icon that cua Deploy Center/Template Library/Deploy History — dung y
			// "đúng từng module chức năng". Man hinh mockup GIU NGUYEN dang luoi 6 the (da hop ly voi
			// chinh trang Dashboard). Cum "gauge %/mini-stat/badge" cu (du lieu THAT) da bo tu ban truoc,
			// khong con dung $wpds_hero_gauge_pct/_len.
			?>
			<div class="wpds-dashboard-header wpds-dashboard-header-hero">
				<div class="wpds-dashboard-hero-left">
					<div class="wpds-dashboard-hero-icon"><?php self::render_icon( 'grid', 22 ); ?></div>
					<div>
						<h1 class="wpds-dashboard-title"><?php esc_html_e( 'Dashboard', 'html-deploy-studio' ); ?></h1>
						<p class="wpds-dashboard-subtitle"><?php esc_html_e( 'Tổng quan hoạt động và hiệu suất hệ thống', 'html-deploy-studio' ); ?></p>
					</div>
				</div>
				<?php self::render_hero_bg_illustration( 'dashboard' ); ?>
			</div>

			<div class="wpds-ui-stat-grid">
				<?php
				self::render_dashboard_stat_card( 'rocket', 'primary', __( 'Tổng số Deploy', 'html-deploy-studio' ), number_format_i18n( $total ), null, function () use ( $today_total, $yday_total ) {
					self::render_trend( $today_total, $yday_total, 'up' );
				} );
				self::render_dashboard_stat_card( 'check-circle', 'success', __( 'Thành công', 'html-deploy-studio' ), number_format_i18n( $success ), null, function () use ( $today_success, $yday_success ) {
					self::render_trend( $today_success, $yday_success, 'up' );
				} );
				self::render_dashboard_stat_card( 'x-circle', 'danger', __( 'Thất bại', 'html-deploy-studio' ), number_format_i18n( $failed ), null, function () use ( $today_failed, $yday_failed ) {
					self::render_trend( $today_failed, $yday_failed, 'down' );
				} );
				self::render_dashboard_stat_card( 'bar-chart', 'info', __( 'Tỷ lệ thành công', 'html-deploy-studio' ), $success_rate !== null ? $success_rate . '%' : '—', null, function () use ( $today_rate, $yday_rate ) {
					self::render_trend( $today_rate !== null ? round( $today_rate ) : null, $yday_rate !== null ? round( $yday_rate ) : null, 'up', 'point' );
				} );
				// Khong tinh trend "so voi hom qua" cho Tong Project — Project_Grouper::get_all_projects()
				// la 1 scan toan bo _wpds_managed posts (khong re/index theo ngay), lam them 1 lan nua
				// CHI de ra 1 con so trend se ton kem khong tuong xung, xem PLAN.
				self::render_dashboard_stat_card( 'folder', 'warning', __( 'Tổng Project', 'html-deploy-studio' ), number_format_i18n( count( $projects ) ), null, null, '' );
				?>
			</div>

			<div class="wpds-dashboard-row-2">
				<div class="wpds-ui-card wpds-dashboard-storage-card">
					<div class="wpds-dashboard-storage-header">
						<div class="wpds-dashboard-stat-icon-box wpds-dashboard-stat-icon-box-primary wpds-dashboard-storage-header-icon"><?php self::render_icon( 'database', 18 ); ?></div>
						<div>
							<div class="wpds-ui-stat-card-label"><?php esc_html_e( 'Dung lượng assets', 'html-deploy-studio' ); ?></div>
							<div class="wpds-dashboard-storage-header-sub"><?php esc_html_e( 'Tổng dung lượng lưu trữ hiện tại', 'html-deploy-studio' ); ?></div>
						</div>
					</div>
					<?php
					// Minh hoa trang tri (08-2026, theo yeu cau truc tiep "giống 100 icon chuyên nghiệp",
					// sau do "sửa lại icon bên trái bự và css giống như ảnh" — to hon (84px, truoc 60px);
					// gan nhat "sửa cái ô này giống như ảnh... lẫn icon và màu sắc" — doi gradient tu
					// SANG→DAM (toi #4f46e5) sang TIM NHAT/pastel xuyen suot (anh mau khong co doan mau
					// dam nao, ca 3 lop deu nhat), khop dung tong voi thanh trang tri cuoi the ben duoi
					// (cung 2 mau #c7d2fe/#a5b4fc). Chi la trang tri (aria-hidden).
					?>
					<div class="wpds-dashboard-storage-illustration" aria-hidden="true">
						<svg viewBox="0 0 64 64" width="84" height="84" fill="none">
							<defs>
								<linearGradient id="wpdsStorageIllusGrad" x1="10" y1="6" x2="54" y2="58" gradientUnits="userSpaceOnUse">
									<stop offset="0" stop-color="#e0e7ff"/>
									<stop offset="1" stop-color="#a5b4fc"/>
								</linearGradient>
							</defs>
							<ellipse cx="32" cy="14" rx="22" ry="8" fill="url(#wpdsStorageIllusGrad)"/>
							<path d="M10 14v17c0 4.4 9.8 8 22 8s22-3.6 22-8V14" fill="url(#wpdsStorageIllusGrad)" opacity=".82"/>
							<path d="M10 31v17c0 4.4 9.8 8 22 8s22-3.6 22-8V31" fill="url(#wpdsStorageIllusGrad)" opacity=".6"/>
							<ellipse cx="25" cy="11" rx="8" ry="2.6" fill="#fff" opacity=".6"/>
						</svg>
					</div>
					<div class="wpds-ui-stat-card-value"><?php echo esc_html( size_format( $storage_bytes ) ); ?></div>
					<div class="wpds-ui-stat-card-sub"><?php esc_html_e( 'Phiên bản đang dùng của từng trang (không tính lịch sử đã lưu trữ)', 'html-deploy-studio' ); ?></div>
					<?php
					// 08-2026, theo yeu cau truc tiep (kem anh mau) "thiết kế cho tôi như ảnh 100% đẹp" — them
					// 1 thanh trang tri o day. KHAC voi thanh "% đã dùng" da TU CHOI o 0.29.3 (thanh do se
					// bieu dien 1 PHAN SO/pct tren 1 "tong dung luong cho phep" khong co that): thanh nay
					// KHONG tinh % gi ca, luon to day 100% — chi la 1 duong ke trang tri kem chu thich dung
					// LAI dung con so THAT ($storage_bytes) da hien thi o tren, khong bia them so lieu nao.
					// Thu tu (08-2026, anh mau moi nhat): nhan "Đã dùng ... 140 KB" o TREN, thanh trang tri o
					// DUOI — dao nguoc so voi ban truoc (thanh tren, nhan duoi).
					?>
					<div class="wpds-dashboard-storage-bar-labels">
						<span><?php esc_html_e( 'Đã dùng', 'html-deploy-studio' ); ?></span>
						<span><?php echo esc_html( size_format( $storage_bytes ) ); ?></span>
					</div>
					<div class="wpds-dashboard-storage-bar" aria-hidden="true"><span class="wpds-dashboard-storage-bar-fill"></span></div>
				</div>

				<div class="wpds-ui-card">
					<div class="wpds-dashboard-chart-card-header">
						<h3><?php esc_html_e( 'Tỷ lệ deploy theo ngày', 'html-deploy-studio' ); ?></h3>
						<div class="wpds-dashboard-chart-legend">
							<span class="wpds-dashboard-chart-legend-item"><span class="wpds-dashboard-chart-legend-dot is-success"></span><?php esc_html_e( 'Thành công', 'html-deploy-studio' ); ?></span>
							<span class="wpds-dashboard-chart-legend-item"><span class="wpds-dashboard-chart-legend-dot is-failed"></span><?php esc_html_e( 'Thất bại', 'html-deploy-studio' ); ?></span>
						</div>
					</div>
					<?php if ( ! $chart_has_data ) : ?>
						<p style="color:var(--wpds-color-text-muted);font-size:var(--wpds-font-size-sm);"><?php esc_html_e( 'Chưa có lần deploy nào trong 7 ngày gần đây.', 'html-deploy-studio' ); ?></p>
					<?php else :
						// 08-2026, theo yeu cau truc tiep (kem anh mau) "sửa lại thành biểu đồ như ảnh, có con
						// số và thứ 2 3 4 5 6 7 CN" — doi tu bieu do COT sang bieu do DUONG (2 duong Thanh
						// cong/That bai, diem tron tai moi ngay), them truc tung co so + nhan truc hoanh la
						// THU trong tuan TINH THAT tu ngay thuc (khong bia — 7 ngay gan nhat chua chac la
						// dung 1 tuan Thu2→CN lien tuc, nen nhan phai tinh theo tung ngay that, khong hardcode
						// chuoi "Thứ 2..CN" theo thu tu co dinh).
						$wpds_chart_geo      = self::build_dashboard_chart_geometry( $chart_days, $chart_max );
						$wpds_weekday_labels = array(
							1 => __( 'Thứ 2', 'html-deploy-studio' ),
							2 => __( 'Thứ 3', 'html-deploy-studio' ),
							3 => __( 'Thứ 4', 'html-deploy-studio' ),
							4 => __( 'Thứ 5', 'html-deploy-studio' ),
							5 => __( 'Thứ 6', 'html-deploy-studio' ),
							6 => __( 'Thứ 7', 'html-deploy-studio' ),
							7 => __( 'CN', 'html-deploy-studio' ),
						);
						?>
						<svg viewBox="0 0 <?php echo esc_attr( $wpds_chart_geo['w'] ); ?> <?php echo esc_attr( $wpds_chart_geo['h'] ); ?>" class="wpds-dashboard-chart-line-svg" role="img" aria-label="<?php esc_attr_e( 'Biểu đồ số lần deploy thành công/thất bại theo từng ngày, 7 ngày gần nhất', 'html-deploy-studio' ); ?>">
							<defs>
								<linearGradient id="wpdsChartAreaGrad" x1="0" y1="0" x2="0" y2="1">
									<stop offset="0" class="wpds-dashboard-chart-grad-stop-start"/>
									<stop offset="1" class="wpds-dashboard-chart-grad-stop-end"/>
								</linearGradient>
							</defs>
							<?php foreach ( $wpds_chart_geo['gridlines'] as $g ) : ?>
								<line class="wpds-dashboard-chart-gridline" x1="<?php echo esc_attr( $wpds_chart_geo['pad_l'] ); ?>" y1="<?php echo esc_attr( $g['y'] ); ?>" x2="<?php echo esc_attr( $wpds_chart_geo['w'] - $wpds_chart_geo['pad_r'] ); ?>" y2="<?php echo esc_attr( $g['y'] ); ?>"/>
								<text class="wpds-dashboard-chart-axis-label" x="<?php echo esc_attr( $wpds_chart_geo['pad_l'] - 8 ); ?>" y="<?php echo esc_attr( $g['y'] + 3 ); ?>" text-anchor="end"><?php echo esc_html( $g['value'] ); ?></text>
							<?php endforeach; ?>
							<?php if ( $wpds_chart_geo['area_poly'] !== '' ) : ?>
								<polygon class="wpds-dashboard-chart-area" points="<?php echo esc_attr( $wpds_chart_geo['area_poly'] ); ?>"/>
							<?php endif; ?>
							<polyline class="wpds-dashboard-chart-line is-failed" points="<?php echo esc_attr( $wpds_chart_geo['failed_poly'] ); ?>"/>
							<polyline class="wpds-dashboard-chart-line is-success" points="<?php echo esc_attr( $wpds_chart_geo['success_poly'] ); ?>"/>
							<?php foreach ( $wpds_chart_geo['failed_points'] as $i => $p ) :
								$day = $chart_days[ $i ];
								?>
								<circle class="wpds-dashboard-chart-dot is-failed" cx="<?php echo esc_attr( $p['x'] ); ?>" cy="<?php echo esc_attr( $p['y'] ); ?>" r="4" tabindex="0"><title><?php echo esc_html( sprintf(
									/* translators: 1: ngày (d/m), 2: số lần thất bại trong ngày đó */
									__( '%1$s — Thất bại: %2$d', 'html-deploy-studio' ),
									mysql2date( 'd/m', $day['date'] . ' 00:00:00' ),
									$day['failed']
								) ); ?></title></circle>
							<?php endforeach; ?>
							<?php foreach ( $wpds_chart_geo['success_points'] as $i => $p ) :
								$day = $chart_days[ $i ];
								?>
								<circle class="wpds-dashboard-chart-dot is-success" cx="<?php echo esc_attr( $p['x'] ); ?>" cy="<?php echo esc_attr( $p['y'] ); ?>" r="4" tabindex="0"><title><?php echo esc_html( sprintf(
									/* translators: 1: ngày (d/m), 2: số lần thành công trong ngày đó */
									__( '%1$s — Thành công: %2$d', 'html-deploy-studio' ),
									mysql2date( 'd/m', $day['date'] . ' 00:00:00' ),
									$day['success']
								) ); ?></title></circle>
							<?php endforeach; ?>
							<?php
							$wpds_last_i = count( $chart_days ) - 1;
							foreach ( $chart_days as $i => $day ) :
								$dow    = (int) gmdate( 'N', strtotime( $day['date'] . ' 00:00:00' ) );
								$x      = $wpds_chart_geo['success_points'][ $i ]['x'];
								$anchor = 0 === $i ? 'start' : ( $wpds_last_i === $i ? 'end' : 'middle' );
								?>
								<text class="wpds-dashboard-chart-x-label<?php echo $day['is_today'] ? ' is-today' : ''; ?>" x="<?php echo esc_attr( $x ); ?>" y="<?php echo esc_attr( $wpds_chart_geo['h'] - 6 ); ?>" text-anchor="<?php echo esc_attr( $anchor ); ?>"><?php echo esc_html( isset( $wpds_weekday_labels[ $dow ] ) ? $wpds_weekday_labels[ $dow ] : '' ); ?></text>
							<?php endforeach; ?>
						</svg>
					<?php endif; ?>
				</div>
			</div>

			<?php
			// 08-2026, theo yeu cau truc tiep (kem anh mau) "Hoạt động gần đây và Thao tác nhanh muốn
			// chung 1 hàng làm kiểu như [ảnh]" — 2 the nay truoc do xep DOC (moi the full-width, rieng 1
			// hang) — gio dua chung vao 1 luoi 2 cot giong y het pattern .wpds-dashboard-row-2 (chart +
			// Dung luong assets phia tren): noi dung chinh (Hoạt động gần đây) o cot RONG ben trai, panel
			// phu (Thao tác nhanh) o cot HEP ben phai — dung 1 class rieng .wpds-dashboard-row-activity
			// (KHONG dung lai .wpds-dashboard-row-2 vi thu tu cot o do la [HEP, RONG], nguoc lai voi o
			// day can [RONG, HEP] de dung DOM order tu nhien — noi dung chinh truoc, panel phu sau).
			?>
			<div class="wpds-dashboard-row-activity">
				<div class="wpds-ui-card">
					<div class="wpds-dashboard-card-header">
						<div class="wpds-dashboard-card-header-title">
							<span class="wpds-dashboard-stat-icon-box wpds-dashboard-stat-icon-box-primary wpds-dashboard-card-header-icon"><?php self::render_icon( 'scan', 18 ); ?></span>
							<h2><?php esc_html_e( 'Hoạt động gần đây', 'html-deploy-studio' ); ?></h2>
						</div>
						<?php if ( ! empty( $recent ) ) : ?>
							<a class="wpds-ui-btn wpds-ui-btn-ghost" href="<?php echo esc_url( admin_url( 'admin.php?page=wpds-history' ) ); ?>"><?php esc_html_e( 'Xem tất cả', 'html-deploy-studio' ); ?> <?php self::render_icon( 'chevron-right', 14 ); ?></a>
						<?php endif; ?>
					</div>
					<?php if ( empty( $recent ) ) : ?>
						<p>
							<?php
							echo wp_kses_post(
								sprintf(
									/* translators: %s: link "Deploy Center" trỏ tới trang Deploy Center */
									__( 'Chưa có lần deploy nào. Bắt đầu ở mục %s.', 'html-deploy-studio' ),
									'<a href="' . esc_url( admin_url( 'admin.php?page=wpds-wizard' ) ) . '">' . esc_html__( 'Deploy Center', 'html-deploy-studio' ) . '</a>'
								)
							);
							?>
						</p>
					<?php else : ?>
						<ul class="wpds-dashboard-activity-list">
							<?php foreach ( $recent as $row ) :
								$post_id  = (int) $row->resolved_post_id;
								// "Trang" bam vao chuyen huong toi tab Pages cua Chi tiết dự án (dung 1 quy uoc
								// voi Deploy History — xem deploy_history_page_edit_url()), khong con toi man
								// Edit Page goc cua WordPress nua.
								$edit_url = $post_id ? self::deploy_history_page_edit_url( $post_id ) : '';
								?>
								<li class="wpds-dashboard-activity-row">
									<div class="wpds-dashboard-activity-main">
										<?php echo wp_kses_post( Logs_Table::mode_badge_html( $row->deploy_mode ) ); ?>
										<?php echo wp_kses_post( Logs_Table::status_badge_html( $row->status ) ); ?>
										<span class="wpds-dashboard-activity-title">
											<?php if ( $post_id ) : ?>
												<a href="<?php echo esc_url( $edit_url ); ?>"><?php echo esc_html( $row->resolved_title ); ?></a>
											<?php else : ?>
												<em><?php echo esc_html( $row->page_key !== '' ? $row->page_key : '—' ); ?></em>
											<?php endif; ?>
										</span>
									</div>
									<div class="wpds-dashboard-activity-meta">
										<span><?php echo esc_html( mysql2date( 'd/m/Y H:i', $row->created_at ) ); ?></span>
										<span class="wpds-dashboard-activity-duration"><?php self::render_icon( 'clock', 12 ); ?> <?php echo esc_html( number_format_i18n( $row->duration_ms ) ); ?> ms</span>
										<?php if ( $edit_url ) : ?>
											<a class="wpds-dashboard-activity-chevron" href="<?php echo esc_url( $edit_url ); ?>" aria-label="<?php esc_attr_e( 'Xem chi tiết', 'html-deploy-studio' ); ?>">
												<?php self::render_icon( 'chevron-right', 16 ); ?>
											</a>
										<?php endif; ?>
									</div>
								</li>
							<?php endforeach; ?>
						</ul>
						<?php
						// Phan trang THAT (08-2026, theo yeu cau truc tiep kem anh mau) — dung lai NGUYEN VEN
						// class CSS cua Deploy History (.wpds-history-pagination*, xem admin.css) thay vi viet
						// lai 1 bo CSS trung lap, ca 2 noi deu la "1 danh sach deploy co phan trang".
						?>
						<div class="wpds-history-pagination">
							<p class="wpds-history-pagination-summary">
								<?php
								printf(
									/* translators: 1: số dòng đang hiển thị trên trang này, 2: tổng số hoạt động */
									esc_html__( 'Hiển thị %1$s trong tổng số %2$s hoạt động', 'html-deploy-studio' ),
									esc_html( number_format_i18n( count( $recent ) ) ),
									esc_html( number_format_i18n( $wpds_activity_total ) )
								);
								?>
							</p>
							<?php if ( $wpds_activity_pages > 1 ) : ?>
								<div class="wpds-history-pagination-pages">
									<?php
									echo wp_kses_post(
										(string) paginate_links( array(
											'base'      => add_query_arg( 'activity_page', '%#%' ),
											'format'    => '',
											'current'   => $wpds_activity_page,
											'total'     => $wpds_activity_pages,
											'prev_text' => '‹',
											'next_text' => '›',
											'mid_size'  => 1,
											'end_size'  => 1,
										) )
									);
									?>
								</div>
							<?php endif; ?>
						</div>
					<?php endif; ?>
				</div>

				<div class="wpds-ui-card wpds-dashboard-quickactions-card">
					<?php
					// 08-2026, theo yeu cau truc tiep "Thao tác nhanh có nhiều cái trùng lặp quá, sửa lại
					// chuẩn cho tôi chỉ hiển thị 4 thao tác nhanh và thêm xem tất cả thì chuyển đến trang
					// cài đặt" — truoc do 5 muc nhung 3/5 muc ("Tạo Project mới"/"Deploy Website"/"Deploy
					// Landing Page") cung tro ve DUNG 1 URL wpds-wizard (Deploy Center wizard tu hoi chon
					// Website/Landing Page ngay trong luong, nen 3 nut rieng la thua) — gop lai con 1 nut
					// duy nhat cho Deploy Center, con lai 4 muc PHAN BIET, khong trung dich: Deploy Center,
					// Projects (truoc do CHUA co mat o day), Template Library, Deploy History. Them link
					// "Xem tất cả" o header tro sang Settings theo dung yeu cau.
					?>
					<div class="wpds-dashboard-card-header">
						<div class="wpds-dashboard-card-header-title">
							<span class="wpds-dashboard-stat-icon-box wpds-dashboard-stat-icon-box-warning wpds-dashboard-card-header-icon"><?php self::render_icon( 'zap', 18 ); ?></span>
							<h2><?php esc_html_e( 'Thao tác nhanh', 'html-deploy-studio' ); ?></h2>
						</div>
						<?php
						// 08-2026, theo yeu cau truc tiep (kem anh mau) — nut "Xem tất cả" doi thanh "Tùy chỉnh"
						// (kem icon banh rang), VAN tro ve DUNG trang Settings nhu truoc (khong bia 1 tinh nang
						// "tuy chinh Thao tac nhanh" nao chua co that — chi doi nhan/icon cho khop anh mau,
						// dich den (Settings) van la 1 trang co that, khong doi logic).
						?>
						<a class="wpds-ui-btn wpds-ui-btn-ghost" href="<?php echo esc_url( admin_url( 'admin.php?page=wpds-settings' ) ); ?>"><?php self::render_icon( 'settings', 14 ); ?> <?php esc_html_e( 'Tùy chỉnh', 'html-deploy-studio' ); ?></a>
					</div>
					<div class="wpds-dashboard-quick-actions">
						<a class="wpds-dashboard-quick-action" href="<?php echo esc_url( admin_url( 'admin.php?page=wpds-wizard' ) ); ?>">
							<span class="wpds-dashboard-stat-icon-box wpds-dashboard-stat-icon-box-primary"><?php self::render_icon( 'rocket', 22 ); ?></span>
							<span class="wpds-dashboard-quick-action-title"><?php esc_html_e( 'Deploy Center', 'html-deploy-studio' ); ?></span>
							<span class="wpds-dashboard-quick-action-sub"><?php esc_html_e( 'Triển khai và quản lý dự án', 'html-deploy-studio' ); ?></span>
						</a>
						<a class="wpds-dashboard-quick-action" href="<?php echo esc_url( admin_url( 'admin.php?page=wpds-projects' ) ); ?>">
							<span class="wpds-dashboard-stat-icon-box wpds-dashboard-stat-icon-box-info"><?php self::render_icon( 'folder', 22 ); ?></span>
							<span class="wpds-dashboard-quick-action-title"><?php esc_html_e( 'Projects', 'html-deploy-studio' ); ?></span>
							<span class="wpds-dashboard-quick-action-sub"><?php esc_html_e( 'Quản lý danh sách dự án', 'html-deploy-studio' ); ?></span>
						</a>
						<a class="wpds-dashboard-quick-action" href="<?php echo esc_url( admin_url( 'admin.php?page=wpds-history' ) ); ?>">
							<span class="wpds-dashboard-stat-icon-box wpds-dashboard-stat-icon-box-teal"><?php self::render_icon( 'history', 22 ); ?></span>
							<span class="wpds-dashboard-quick-action-title"><?php esc_html_e( 'Deploy History', 'html-deploy-studio' ); ?></span>
							<span class="wpds-dashboard-quick-action-sub"><?php esc_html_e( 'Xem lịch sử deploy chi tiết', 'html-deploy-studio' ); ?></span>
						</a>
					</div>
				</div>
			</div>

			<?php
			// 08-2026, theo yeu cau truc tiep (kem anh mau) "làm cái footer ở dưới giống như ảnh nhé" —
			// dong "Phiên bản plugin: X" rieng cua Dashboard DA BO, thay bang 1 footer CHUNG cho MOI
			// trang (xem Workspace_Shell::render_close()) — footer do da hien so phien ban roi, giu ca 2
			// se trung lap 2 lan tren cung 1 trang.
			?>
		<?php
		Workspace_Shell::render_close();
	}

	/**
	 * Man hinh duy nhat de import content: upload 1 file .html TU CHUA HOAN TOAN, hoac 1 file .zip
	 * (index.html + thu muc asset rieng) — khong can tu viet manifest.json, xem Html_Import_Engine.
	 */
	/**
	 * Fieldset cau hinh con cua 1 Deploy Option (layout/count/category/dia chi/bien the...) — hien
	 * NGAY DUOI checkbox cua option do, an mac dinh (JS #wpds-import-features-card trong
	 * admin-import-html.js hien/an theo trang thai checkbox), gui len qua ten field dang
	 * deploy_option_config[{option}][{sub_key}] KHOP DUNG shape Deploy_Options::sanitize_config()
	 * doc. Option KHONG co trong danh sach nay (5 option repeater-backed con lai: cta/faq/
	 * testimonials/team/gallery) khong can cau hinh gi — bo qua, khong render gi ca.
	 */
	private static function render_option_suboptions( $opt_key ) {
		?>
		<div class="wpds-import-suboptions" data-suboptions-for="<?php echo esc_attr( $opt_key ); ?>" style="display:none;">
			<?php if ( $opt_key === 'insert_blog' ) : ?>
				<label><?php esc_html_e( 'Layout', 'html-deploy-studio' ); ?>
					<select name="deploy_option_config[insert_blog][layout]">
						<option value="grid">Grid</option>
						<option value="list">List</option>
						<option value="slider">Slider</option>
						<option value="masonry">Masonry</option>
					</select>
				</label>
				<label><?php esc_html_e( 'Số bài', 'html-deploy-studio' ); ?> <input type="number" name="deploy_option_config[insert_blog][count]" value="6" min="1" max="24"></label>
				<label><?php esc_html_e( 'Category (tuỳ chọn)', 'html-deploy-studio' ); ?> <input type="text" name="deploy_option_config[insert_blog][category]" placeholder="vd: tin-tuc"></label>
			<?php elseif ( $opt_key === 'insert_woocommerce' ) : ?>
				<label><?php esc_html_e( 'Layout', 'html-deploy-studio' ); ?>
					<select name="deploy_option_config[insert_woocommerce][type]">
						<option value="grid">Grid</option>
						<option value="slider">Slider</option>
						<option value="carousel">Carousel</option>
					</select>
				</label>
				<label><?php esc_html_e( 'Hiển thị', 'html-deploy-studio' ); ?>
					<select name="deploy_option_config[insert_woocommerce][filter]">
						<option value="latest"><?php esc_html_e( 'Mới nhất', 'html-deploy-studio' ); ?></option>
						<option value="featured"><?php esc_html_e( 'Nổi bật', 'html-deploy-studio' ); ?></option>
						<option value="best_seller"><?php esc_html_e( 'Bán chạy', 'html-deploy-studio' ); ?></option>
						<option value="sale"><?php esc_html_e( 'Đang giảm giá', 'html-deploy-studio' ); ?></option>
					</select>
				</label>
				<label><?php esc_html_e( 'Category (tuỳ chọn)', 'html-deploy-studio' ); ?> <input type="text" name="deploy_option_config[insert_woocommerce][category]" placeholder="vd: ao-thun"></label>
				<label><?php esc_html_e( 'Số sản phẩm', 'html-deploy-studio' ); ?> <input type="number" name="deploy_option_config[insert_woocommerce][per_page]" value="8" min="1" max="24"></label>
			<?php elseif ( $opt_key === 'insert_contact' ) : ?>
				<label><?php esc_html_e( 'Email nhận liên hệ (để trống = dùng email admin site)', 'html-deploy-studio' ); ?> <input type="email" name="deploy_option_config[insert_contact][recipient]"></label>
			<?php elseif ( $opt_key === 'insert_map' ) : ?>
				<label><?php esc_html_e( 'Địa chỉ hiển thị trên bản đồ', 'html-deploy-studio' ); ?> <input type="text" name="deploy_option_config[insert_map][map_address]" placeholder="<?php esc_attr_e( 'vd: 123 Nguyễn Huệ, Quận 1, TP.HCM', 'html-deploy-studio' ); ?>"></label>
			<?php elseif ( $opt_key === 'swap_header' || $opt_key === 'swap_footer' ) :
				// Tien chon dung bien the da luu trong Layouts_Options — chi la goi y mac dinh, admin
				// van doi rieng cho LAN DEPLOY nay duoc.
				$category         = ( $opt_key === 'swap_header' ) ? 'header' : 'footer';
				$layouts_defaults = Layouts_Options::get();
				$default_variant  = $layouts_defaults[ $category . '_variant' ];
				?>
				<label><?php esc_html_e( 'Biến thể có sẵn', 'html-deploy-studio' ); ?>
					<select name="deploy_option_config[<?php echo esc_attr( $opt_key ); ?>][variant]">
						<?php for ( $v = 1; $v <= 3; $v++ ) : ?>
							<option value="<?php echo esc_attr( $v ); ?>" <?php selected( $default_variant, $v ); ?>>
								<?php
								printf(
									/* translators: %d: số thứ tự biến thể */
									esc_html__( 'Biến thể %d', 'html-deploy-studio' ),
									(int) $v
								);
								?>
							</option>
						<?php endfor; ?>
					</select>
				</label>
			<?php endif; ?>
		</div>
		<?php
	}

	public static function render_deploy_wizard() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$import       = get_transient( 'wpds_import_' . get_current_user_id() );
		$deploy_error = get_transient( 'wpds_deploy_error_' . get_current_user_id() );
		if ( $deploy_error ) {
			delete_transient( 'wpds_deploy_error_' . get_current_user_id() );
		}

		// Ket qua kiem tra CHI hien khi query string mang co 'wpds_checked=1' (redirect ngay sau khi
		// vua submit form kiem tra — xem Plugin::handle_import_html_submit()), KHONG phai chi vi
		// transient con ton tai (transient song toi 30 phut de handle_deploy_submit() con doc lai
		// duoc luc bam Deploy Now). Neu chi dua vao transient, F5 lai trang hoac bam lai menu "Import
		// HTML" vai phut sau se van hien y nguyen ket qua cu vi khong co gi phan biet "vua kiem tra
		// xong" voi "chi dang mo lai trang" — JS se xoa 'wpds_checked' khoi URL ngay sau khi hien (xem
		// admin-import-html.js) nen lan F5 tiep theo se khong con co nay nua.
		$checked_now    = $import && ! empty( $_GET['wpds_checked'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- chi doc de HIEN THI (PRG sau khi Plugin::handle_import_html_submit() da tu kiem tra nonce rieng), khong ghi gi.
		$import_valid   = $checked_now && empty( $import['errors'] ) && ! empty( $import['manifest'] );
		$import_invalid = $checked_now && ! empty( $import['errors'] );

		// Gioi han dung tu chinh hang so that cua Html_Import_Engine — tranh ghi tay 1 con so
		// khac voi gioi han server thuc su dang enforce (se gay hieu lam khi bi tu choi upload).
		$max_html_mb = (int) ( Html_Import_Engine::MAX_HTML_BYTES / 1048576 );
		$max_zip_mb  = (int) ( Html_Import_Engine::MAX_ZIP_BYTES / 1048576 );

		// Vua deploy xong (xem Plugin::handle_deploy_submit()) — o LAI man nay va hien popup xac
		// nhan thay vi chuyen sang Dashboard nhu truoc. Doc tu query string 1 LAN duy nhat (khong
		// luu transient) vi day chi la du lieu HIEN THI, khong can ton tai qua lan tai trang tiep
		// theo — JS se tu xoa cac tham so nay khoi URL sau khi hien popup (xem admin-import-html.js).
		$deploy_success = null;
		if ( ! empty( $_GET['wpds_deploy_success'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- xem ghi chu tren; PRG sau Plugin::handle_deploy_submit() da tu kiem tra nonce rieng.
			$deploy_success = array(
				'deployId'     => isset( $_GET['wpds_deploy_id'] ) ? absint( wp_unslash( $_GET['wpds_deploy_id'] ) ) : 0, // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- xem ghi chu tren.
				'durationMs'   => isset( $_GET['wpds_deploy_ms'] ) ? absint( wp_unslash( $_GET['wpds_deploy_ms'] ) ) : 0, // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- xem ghi chu tren.
				'url'          => isset( $_GET['wpds_deploy_url'] ) ? esc_url_raw( rawurldecode( sanitize_text_field( wp_unslash( $_GET['wpds_deploy_url'] ) ) ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- xem ghi chu tren.
				// 09-2026, redesign popup "Deploy thành công" (khung tom tat mau xanh) — 3 so THAT
				// doc tu query string do chinh Plugin::handle_deploy_submit() gan vao luc redirect
				// (tinh THAT tu $result['counts']/count($deploy_options) cua LAN DEPLOY VUA XONG,
				// khong phai so bia/hardcode).
				'pages'        => isset( $_GET['wpds_deploy_pages'] ) ? absint( wp_unslash( $_GET['wpds_deploy_pages'] ) ) : 0, // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- xem ghi chu tren.
				'images'       => isset( $_GET['wpds_deploy_images'] ) ? absint( wp_unslash( $_GET['wpds_deploy_images'] ) ) : 0, // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- xem ghi chu tren.
				'features'     => isset( $_GET['wpds_deploy_features'] ) ? absint( wp_unslash( $_GET['wpds_deploy_features'] ) ) : 0, // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- xem ghi chu tren.
				'headerFooter' => ! empty( $_GET['wpds_deploy_hf'] ) && sanitize_key( wp_unslash( $_GET['wpds_deploy_hf'] ) ) === '1', // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- xem ghi chu tren.
			);
		}
		// Placeholder Detection: doi chieu type cua TUNG section trong manifest vua kiem tra hop le
		// voi Deploy_Options::SECTION_TYPE_TO_OPTION/SWAP_TYPE_TO_OPTION — CHI option co section
		// khop THAT SU trong CHINH file nay moi duoc bat len (enable) o Smart Enhancement (buoc 5),
		// giu dung tinh than Placeholder Detection: hoi dung nhung gi tim thay, khong hoi cai khong
		// co trong file. Tinh SOM (truoc render_open) de dung chung cho ca buoc 4 (Phan tich) lan
		// buoc 5 (Smart Enhancement).
		$detected_by_option = $import_valid ? Deploy_Options::detect_from_manifest( $import['manifest'] ) : array();
		// 09-2026, theo bao loi truc tiep kem anh chup: khoi "Nội dung động phát hiện được" (Buoc 3 —
		// Phan tich) VAN liet ke CA CAC option da bi an khoi checklist Tùy chọn (Buoc 5, vd Chèn FAQ/
		// Chèn Contact Form/Chèn Google Maps — da rut gon con 4 muc theo Deploy_Options::WIZARD_VISIBLE
		// tu 1 yeu cau truoc do), gay khong khop giua 2 buoc. Loc rieng 1 bien CHI DE HIEN THI badge nay
		// theo DUNG danh sach 4 muc con dang chon duoc — KHONG doi $detected_by_option goc (van dung
		// nguyen cho vong lap checklist Buoc 5 tu truoc, dua vao thu tu WIZARD_VISIBLE cua chinh no).
		$detected_by_option_visible = array_intersect_key( $detected_by_option, array_flip( Deploy_Options::WIZARD_VISIBLE ) );

		// Buoc 6 "Xem truoc" — URL iframe qua Plugin::handle_preview_import(), CHI tinh duoc khi
		// import hop le (con extract_dir/manifest trong transient). Nonce RIENG voi wpds_import_html/
		// wpds_deploy vi day la 1 link GET nam trong src="" cua iframe, khong phai form POST.
		$preview_url = $import_valid ? add_query_arg( array(
			'action'             => 'wpds_preview_import',
			'wpds_preview_nonce' => wp_create_nonce( 'wpds_preview_import' ),
		), admin_url( 'admin-post.php' ) ) : '';

		// 6 buoc (khop layout khach hang gui — gop "Tao Project"+"Che do trien khai" cu thanh 1 buoc
		// "Tao du an" DUY NHAT). Buoc 1 "Tao du an" (tieu de + che do trien khai) dung TRUOC buoc 2
		// "Tai len HTML" (dropzone) de nut submit that "Tai len & Phan tich" nam DUNG o cuoi buoc co
		// ten "Tai len HTML" — tranh nham lan nut nay chi la "Tiep tuc" cuc bo. Tai file len/Tao du an
		// van nam CHUNG 1 form THAT (wpds_import_html, 1 round-trip toi server, file+tieu de+che do
		// gui chung 1 luc) — 3 buoc sau (Phan tich/Tuy chon/Xem truoc/Deploy) CHI xuat hien SAU KHI
		// server tra ve ket qua kiem tra hop le; dieu huong GIUA cac buoc do THUAN JS (an/hien div,
		// khong goi server them lan nao). $initial_step suy tuc thi tu state hien co, KHONG luu
		// server-side, de F5 lai trang van dung buoc. Import invalid quay ve buoc 2 (Tai len HTML) vi
		// loi hien thi + dropzone chon file khac deu nam ngay tai do.
		$initial_step = $import_valid ? 3 : ( $import_invalid ? 2 : 1 );

		// 09-2026, theo bao loi truc tiep kem anh chup "khi tôi nhấn quay lại thì trong mục chọn file cũ
		// trước đó tự động nó xóa đi, phải giữ lại bản file cũ chứ": Buoc 2 (dropzone) truoc gio LUON
		// render trang thai TRONG mac dinh bat ke $import_valid — dung khi nguoi dung tai trang lan dau,
		// nhung SAI khi ho quay lai Buoc 2 (JS goTo(2), khong reload) SAU KHI da phan tich thanh cong:
		// nhin nhu file vua chon "tu bien mat", du server van con giu nguyen transient hop le. Nguyen
		// nhan sau: trinh duyet KHONG cho JS tu dien lai <input type="file"> sau redirect (gioi han bao
		// mat, khong sua duoc bang JS) — muon "nho" file da chon, PHAI render lai server-side tu ten/
		// dung luong da luu trong transient (xem original_filename/original_size, Plugin::handle_import_html_submit()).
		$wpds_persisted_filename = $import_valid ? ( $import['original_filename'] ?? '' ) : '';
		$wpds_has_persisted_file = $wpds_persisted_filename !== '';

		// 09-2026, theo bao loi truc tiep "nhấn quay lại thì tiêu đề dự án nó không lưu lại, mà mất
		// luôn, nhấn tiếp tục thì nó báo lỗi" — CUNG 1 nguyen nhan goc voi $wpds_persisted_filename o
		// tren: sau 1 redirect that (POST xong, quay lai Buoc 3), Buoc 1 duoc PHP ve lai TU DAU, input
		// #wpds-import-custom-title KHONG co value nao ca (rong). Khac voi filename (phai luu rieng vi
		// input file khong the doc lai duoc), custom_title DA CO SAN trong manifest — Html_Import_Engine
		// dung custom_title lam site.title cho trang dau tien (xem build_manifest_and_validate()), nen
		// $import['manifest']['site']['title'] CHINH LA tieu de nguoi dung vua nhap, khong can them
		// truong transient rieng. Day CUNG LA nguyen nhan that su cua bug "bấm Tải lên & Phân tích ở
		// Bước 2 không hoạt động" sau khi thay file: input tieu de nay required nhung dang RONG + nam
		// trong Buoc 1 [hidden] — form KHONG co novalidate nen trinh duyet chan submit TOAN BO form (ke
		// ca tu nut o Buoc 2) ngay khi 1 field required bat ky trong form con rong, du field do dang o
		// buoc khac/an di; dien lai gia tri nay giai quyet CA 2 bao cao cung luc.
		$wpds_persisted_title = $import_valid ? ( $import['manifest']['site']['title'] ?? '' ) : '';

		// 09-2026, theo bao loi truc tiep "tới bước 5 mà tôi lỡ F5... mất hết nội dung đã cấu hình
		// deploy" — khoa DUY NHAT phan biet 1 lan tai file (extract_dir la 1 thu muc random rieng
		// moi lan upload, xem Html_Import_Engine::make_extract_dir()) dung de wpds-deploy-wizard.js
		// luu/khoi phuc lua chon Buoc 4 "Tùy chọn" qua sessionStorage — KHONG dung nonce (lap lai
		// giua nhieu lan tai vi tinh theo tick 12h) hay filename (2 file trung ten van la 2 extract
		// dir khac nhau, khong nen dung chung 1 cau hinh cu).
		$wpds_import_key = $import_valid ? basename( $import['extract_dir'] ) : '';

		Workspace_Shell::render_open( 'wpds-wizard', array( 'extra_class' => 'wpds-import-wrap' ) );
		?>
			<?php
			// 08-2026, theo yeu cau truc tiep "Làm header trang... giống như trang Dashboard nhé" — doi
			// tu .wpds-import-header (icon trang tri rieng, khong theo pattern chung) sang
			// render_page_hero() dung chung (gradient sang→dam giong Dashboard), icon 'rocket' KHOP DUNG
			// icon that cua muc nav "Deploy Center" (Workspace_Shell::NAV_ICONS['wpds-wizard']).
			self::render_page_hero(
				'rocket',
				__( 'Deploy Center', 'html-deploy-studio' ),
				__( 'Nhập và triển khai website từ file HTML tĩnh một cách nhanh chóng và dễ dàng.', 'html-deploy-studio' ),
				'',
				'wizard'
			);
			?>

			<?php
			// 09-2026, theo yeu cau truc tiep (kem "ảnh mẫu" tham chieu day du) "Hãy redesign lại giao
			// diện trang 'Deploy Center'... XÓA khỏi Main Content: Banner '6 bước đơn giản...'" — banner
			// gradient tim + cham trang thai (.wpds-import-promo, #wpds-wizard-promo-dots) DA BO HAN,
			// trung lap voi <ol id="wpds-wizard-stepper"> ngay ben duoi (da the hien du 6 buoc + buoc
			// hien tai roi). promoDots trong wpds-deploy-wizard.js van con querySelectorAll(...) nhung
			// AN TOAN khi khong tim thay gi (mang rong, .forEach khong lam gi) — khong can sua JS.
			?>

			<?php self::notice(); ?>

			<?php if ( $deploy_error && ! empty( $deploy_error['errors'] ) ) : ?>
				<div class="notice notice-error"><p><strong><?php esc_html_e( 'Deploy thất bại:', 'html-deploy-studio' ); ?></strong></p>
					<ul style="list-style:disc;margin-left:20px;">
						<?php foreach ( $deploy_error['errors'] as $err ) : ?>
							<li><?php echo esc_html( $err ); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>

			<?php
			// "Them trang vao du an co san" (nut o Chi tiet dự án > tab Deploy) — cung DUNG luong
			// deploy nhu tao moi (van co asset/css/anh rieng, van phan tich, van chon tuy chon), chi
			// khac cho luu: trang ket qua thuoc du an dang mo thay vi de ra 1 du an roi.
			// Doc som o day de doi nhan buoc 1 va cac nhan lien quan cho dung ngu canh.
			$wpds_into_project = isset( $_GET['project_id'] ) ? Project_Registry::sanitize_id( sanitize_text_field( wp_unslash( $_GET['project_id'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- chi la con tro dieu huong, khong ghi gi.
			$wpds_target_project = null;
			if ( $wpds_into_project !== '' ) {
				$wpds_target_project = Project_Grouper::get_project( $wpds_into_project );
			}
			$wpds_step1_label = $wpds_target_project ? __( 'Thông tin trang', 'html-deploy-studio' ) : __( 'Tạo dự án', 'html-deploy-studio' );
			?>
			<?php if ( $wpds_target_project ) : ?>
				<div class="wpds-ui-card" style="margin-bottom:var(--wpds-space-4);border-left:4px solid var(--wpds-color-primary);">
					<strong>
						<?php
						printf(
							/* translators: %s: tên dự án đang thêm trang vào */
							esc_html__( 'Đang thêm trang vào dự án: %s', 'html-deploy-studio' ),
							esc_html( $wpds_target_project['title'] )
						);
						?>
					</strong>
					<p style="margin:var(--wpds-space-1) 0 0;color:var(--wpds-color-text-muted);font-size:var(--wpds-font-size-sm);">
						<?php esc_html_e( 'Các bước bên dưới giống hệt khi deploy lần đầu — vẫn tải file .html/.zip kèm ảnh, CSS, font riêng. Khác duy nhất: trang tạo ra nằm trong dự án này, hiện ở tab Pages và tự nối vào menu header, thay vì đứng riêng ngoài màn Projects.', 'html-deploy-studio' ); ?>
					</p>
					<p style="margin:var(--wpds-space-2) 0 0;">
						<a href="<?php echo esc_url( add_query_arg( array( 'page' => 'wpds-project-detail', 'project_key' => $wpds_into_project, 'tab' => 'pages' ), admin_url( 'admin.php' ) ) ); ?>">← <?php esc_html_e( 'Quay lại dự án', 'html-deploy-studio' ); ?></a>
					</p>
				</div>
			<?php endif; ?>

			<?php
			// 09-2026, theo yeu cau truc tiep (kem anh mau) "thiết kê slaij các bước 1 -> 6 như ảnh chèn
			// icon và css chuyên nghiệp" — moi buoc gio la 1 "chip" bo tron rieng biet, noi voi nhau
			// bang 1 gach ngang ngan (xem CSS .wpds-ui-stepper-item::after trong components.css), thay
			// vi 1 khung bo vien lien voi vach ngan doc nhu truoc. Buoc 2-5 hien ICON dung y nghia hanh
			// dong (tai len/phan tich/tuy chon/xem truoc) thay cho so thu tu — buoc 1 va 6 (dau/cuoi)
			// VAN giu so cho de dinh vi. Day la SO CO DINH theo VI TRI (khong doi theo trang thai hien
			// tai/da xong — JS (wpds-deploy-wizard.js) chi toggle class is-current/is-complete/
			// is-reachable tren <li>, KHONG doi noi dung ben trong .wpds-ui-stepper-num, nen giu dung
			// quy uoc nay de khong phai sua JS). Trang thai "đã xong" (is-complete) van hien dau ✓ de
			// tren (CSS ::before, xem components.css) — khong doi cau truc DOM/id/class ma JS phu thuoc.
			?>
			<?php
			// 09-2026, theo yeu cau truc tiep rut gon Bước 6 chi con "Tổng quan dự án" — hop thoai
			// xac nhan "Deploy Now" (wpds-deploy-wizard.js) truoc do dem so trang qua
			// document.querySelectorAll('.wpds-deploy6-pages-list li') (markup vua bi XOA cung
			// dot rut gon nay). Them 1 data-attribute ON-PAGE de JS doc lai dung so trang THAT ma
			// khong con phu thuoc markup da xoa.
			//
			// BUG THAT DA GAP VA SUA NGAY (Fatal error "count(): null given" luc vua len live): dung
			// $wpds_pages_found o day la SAI — bien do CHI duoc PHP gan gia tri o Buoc 3 phia duoi
			// (dong ~1881, "$wpds_pages_found = $import['manifest']['pages'];"), TRONG KHI diem nay
			// (ngay truoc <ol> stepper) nam SOM HON RAT NHIEU trong luong render cua ham — goi
			// count($wpds_pages_found) o day la count(null) vi bien chua ton tai. Doc THANG tu
			// $import['manifest']['pages'] (CUNG 1 nguon du lieu, $import da co san tu dau ham) thay
			// vi bien trung gian dinh nghia muon hon, tranh phu thuoc thu tu code ben duoi.
			$wpds_page_count = ( $import_valid && isset( $import['manifest']['pages'] ) ) ? count( $import['manifest']['pages'] ) : 0;
			?>
			<ol class="wpds-ui-stepper" id="wpds-wizard-stepper" data-initial-step="<?php echo esc_attr( $initial_step ); ?>" data-import-key="<?php echo esc_attr( $wpds_import_key ); ?>" data-page-count="<?php echo esc_attr( $wpds_page_count ); ?>">
				<?php
				$wpds_wizard_steps = array(
					1 => array( $wpds_step1_label, null ),
					2 => array( __( 'Tải lên HTML', 'html-deploy-studio' ), 'download' ),
					3 => array( __( 'Phân tích', 'html-deploy-studio' ), 'scan' ),
					4 => array( __( 'Tùy chọn', 'html-deploy-studio' ), 'sliders' ),
					5 => array( __( 'Xem trước', 'html-deploy-studio' ), 'eye' ),
					6 => array( __( 'Deploy', 'html-deploy-studio' ), null ),
				);
				foreach ( $wpds_wizard_steps as $step_n => $wpds_step_data ) :
					list( $step_label, $step_icon ) = $wpds_step_data;
					?>
					<li class="wpds-ui-stepper-item" data-step="<?php echo esc_attr( $step_n ); ?>">
						<span class="wpds-ui-stepper-num"><?php if ( $step_icon ) { self::render_icon( $step_icon, 13 ); } else { echo esc_html( $step_n ); } ?></span>
						<span class="wpds-ui-stepper-label"><?php echo esc_html( $step_label ); ?></span>
					</li>
				<?php endforeach; ?>
			</ol>

			<div class="wpds-import-grid">
				<div class="wpds-import-main">
					<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wpds-import-form">
						<input type="hidden" name="action" value="wpds_import_html">
						<?php wp_nonce_field( 'wpds_import_html', 'wpds_import_html_nonce' ); ?>
						<?php if ( $wpds_target_project ) : ?>
							<input type="hidden" name="project_id" value="<?php echo esc_attr( $wpds_into_project ); ?>">
						<?php endif; ?>

						<?php
						// 09-2026, theo bao loi truc tiep "khi nhấn kiểm tra phân tích chuyển đến trang bước
						// phân tích thì nó tự động có 1 khoảng thời gian load về bước 1 trang tạo dự án" — Buoc
						// 1 truoc gio LUON render KHONG co [hidden] (3 buoc con lai co san [hidden] tinh), du
						// $initial_step tinh dung tu server ($import_valid... xem tren). wpds-deploy-wizard.js
						// chi goTo($initial_step) SAU KHI DOMContentLoaded — giua luc HTML tho vua ve xong va
						// luc JS chay xong co 1 khoang (du rat ngan) Buoc 1 hien RA THAT SU truoc khi bi an di,
						// gay "nhap nhay" ve buoc 1 moi lan tai lai trang o buoc 2/3. Fix DUNG GOC: cho PHP tu
						// dat [hidden] KHOP SAN voi $initial_step ngay tu HTML dau tien — JS goTo() sau đó chi
						// la xac nhan lai trang thai stepper (khong con phai "an" 1 buoc dang HIEN THAT).
						?>
						<div class="wpds-wizard-step" data-step="1"<?php echo 1 === $initial_step ? '' : ' hidden'; ?>>
							<div class="wpds-wizard-step1-grid">
								<div class="wpds-import-card wpds-import-title-card">
									<div class="wpds-import-card-title"><span class="wpds-import-card-icon-badge wpds-import-card-icon-badge-indigo"><?php self::render_icon( 'file', 19 ); ?></span> <?php echo $wpds_target_project ? esc_html__( 'Tên trang', 'html-deploy-studio' ) : esc_html__( 'Tiêu đề dự án', 'html-deploy-studio' ); ?></div>
									<label class="wpds-import-title-label" for="wpds-import-custom-title"><?php echo $wpds_target_project ? esc_html__( 'Tên trang', 'html-deploy-studio' ) : esc_html__( 'Tiêu đề dự án', 'html-deploy-studio' ); ?> <span class="wpds-import-required-mark">*</span></label>
									<?php
									// 09-2026, theo yeu cau truc tiep (kem anh mau) "ô nhập: VD: sửa thành 1 ví dụ
									// liên quan plugins nhé", roi tiep "1/... -> đổi HTML Deploy Studio - Quản lý &
									// triển khai website WordPress nhanh chóng" — doi tiep sang dung TEN + tagline
									// THAT cua chinh plugin nay (y het dong chu duoi the thuong hieu sidebar, xem
									// Workspace_Shell::render_open()) thay vi 1 vi du plugin khac bia ra.
									?>
									<input type="text" name="custom_title" id="wpds-import-custom-title" class="wpds-import-title-input" maxlength="200" placeholder="<?php esc_attr_e( 'VD: HTML Deploy Studio — Quản lý & triển khai website WordPress nhanh chóng', 'html-deploy-studio' ); ?>" value="<?php echo esc_attr( $wpds_persisted_title ); ?>" required>
									<p class="description"><?php echo $wpds_target_project
										? esc_html__( 'Tên này hiện ở tab Pages và dùng làm nhãn trong menu header (ví dụ: Giới thiệu, Liên hệ).', 'html-deploy-studio' )
										: esc_html__( 'Đặt tên dự án giúp bạn dễ quản lý và nhận diện khi triển khai.', 'html-deploy-studio' ); ?></p>
									<p class="wpds-import-title-error" id="wpds-import-title-error"><?php esc_html_e( 'Vui lòng nhập tiêu đề dự án trước khi tiếp tục.', 'html-deploy-studio' ); ?></p>
								</div>
								<?php
								// 09-2026, theo yeu cau truc tiep (kem anh mau moi) "1/ Tiêu đề dự án 2/ Gợi ý tạo
								// nhanh với AI... thiết kế lại nội dung css giống như ảnh" — doi cau truc tieu
								// de/mo ta cua the nay cho khop anh: TIEU DE (chu dam) gio la cau mo ta day du cu
								// ("Chưa có file HTML?..."), MO TA (chu nhat) la 1 cau LOI ICH ngan gon rieng —
								// dao nguoc vai tro so voi ban truoc (tieu de ngan "Gợi ý tạo nhanh với AI" +
								// mo ta dai). Icon doi tu 'zap' (tia set) sang 'sparkles' (chum lap lanh — dung y
								// "AI" chuan hon, moi them vao catalog icon).
								?>
								<div class="wpds-import-card wpds-import-ai-card">
									<?php
									// 09-2026, theo yeu cau truc tiep "cho chữ xuống hàng tạo trước — xem prompt mẫu"
									// — tach thanh 2 chuoi dich rieng + <br> CUNG THAT giua, thay vi de trinh duyet
									// tu ngat dong theo be rong (truoc do co the ngat lech, vd rot chu "—" xuong
									// dong 2 mot minh).
									?>
									<div class="wpds-import-card-title"><span class="wpds-import-card-icon-badge wpds-import-card-icon-badge-purple"><?php self::render_icon( 'sparkles', 19 ); ?></span> <?php esc_html_e( 'Chưa có file HTML? Dùng AI (ChatGPT/Gemini/Claude...)', 'html-deploy-studio' ); ?><br><?php esc_html_e( 'tạo trước — xem prompt mẫu', 'html-deploy-studio' ); ?></div>
									<p class="description"><?php esc_html_e( 'AI sẽ giúp bạn tạo file HTML chuẩn, tối ưu để triển khai nhanh hơn.', 'html-deploy-studio' ); ?></p>
									<button type="button" class="wpds-ui-btn wpds-ui-btn-outline wpds-import-ai-card-btn" data-wpds-dialog-open="wpds-ai-prompt-dialog"><?php self::render_icon( 'eye', 14 ); ?> <?php esc_html_e( 'Xem prompt mẫu', 'html-deploy-studio' ); ?></button>
								</div>
							</div>
							<?php
							// "Đặt trang này làm trang chủ website" (08-2026, theo yeu cau truc tiep) — DA CHUYEN
							// sang buoc 4 "Tùy chọn" (xem card "Trang chủ website" duoi, sau khi da biet DAY DU
							// danh sach trang tim duoc tu Phan tich) thay vi hoi truoc khi upload nhu truoc gio:
							// luc o day CHUA biet file upload co bao nhieu trang, checkbox cu vi vay CHI co the
							// ap dung cho "trang dau tien" (thuong la index.html) — khong cho chon DUNG trang nao
							// trong so N trang (vd muon dat "Giới thiệu" lam trang chu thay vi "index"). Cung 1
							// nguyen tac voi Tinh nang mo rong (deploy_options) — quyet dinh can du lieu SAU khi
							// phan tich thi doc o buoc Deploy Now, khong doc som luc nay.
							?>
							<div class="wpds-wizard-step-nav">
								<span></span>
								<button type="button" class="wpds-ui-btn wpds-ui-btn-primary wpds-wizard-next"><?php esc_html_e( 'Tiếp tục', 'html-deploy-studio' ); ?> <?php self::render_icon( 'chevron-right', 14 ); ?></button>
							</div>
						</div>

						<?php
						// Modal "Xem prompt mẫu" (nut trigger o the "Gợi ý tạo nhanh với AI" phia tren) — dung
						// lai DUNG pattern modal chung .wpds-ui-dialog-overlay/data-wpds-dialog-open/-close (xem
						// wpds-ui.js, khong viet JS rieng cho modal nay). Noi dung prompt/textarea GIU NGUYEN Y
						// HET ban cu (chi chuyen tu <details> sang trong modal) — khong doi 1 chu nao cua phan
						// "QUY TẮC BẮT BUỘC", #wpds-import-prompt-text va nut Copy van dung dung id/
						// data-wpds-copy-target cu.
						?>
						<?php
						// 09-2026, theo yeu cau truc tiep (rieng modal nay, "Chỉ sửa xem prompt mẫu trong dự án
						// Deploy-Plugin-Html-WordPress") "Click vào icon x mới tắt popup, hiện tại tôi click chuột
						// vào chỗ khác thì nó tự động tắt" — them data-wpds-dialog-no-backdrop-close (xem wpds-
						// ui.js, thuoc tinh "opt-out" GENERIC, khong doi hanh vi cac Dialog KHAC dung chung ham
						// do — Newsletter/Tao Template/Sua Template/Xem log...) de modal nay CHI dong duoc qua
						// nut X (data-wpds-dialog-close), khong con dong khi click ra vung backdrop toi ben ngoai.
						?>
						<?php
						// 09-2026, theo yeu cau truc tiep (kem "ảnh mẫu" tham chieu rat chi tiet) "redesign lại
						// giao diện POPUP 'Prompt mẫu: Tạo file HTML bằng AI'" — lan nay anh mau mo ta RO 5
						// category prompt khac nhau (Trang web/Landing Page/Website dịch vụ/Portfolio/Blog), moi
						// cai 1 doan prompt RIENG — khac voi lan truoc (0.46.0) CHI co 1 prompt that nen chua dam
						// bia them. Lan nay VIET THAT 4 prompt moi (Landing Page/Website dịch vụ/Portfolio/Blog),
						// GIU NGUYEN VAN prompt "Trang web" cu — day la NOI DUNG/VAN BAN huong dan cho AI ben
						// ngoai (khong phai du lieu he thong/trang thai), tuong tu viet copy/tai lieu, KHONG
						// thuoc dien "khong bia du lieu" (khac han viec bia % tien trinh/trang thai "hợp lệ" gia
						// da tranh xuyen suot phien nay). Ca 5 prompt dung CHUNG 1 khoi "QUY TẮC BẮT BUỘC" (bien
						// $wpds_ai_prompt_rules duoi day) — day la CAC QUY TAC KY THUAT BAT BUOC de Region_
						// Classifier/Html_Import_Engine nhan dung header/footer/cac khoi noi dung, KHONG duoc
						// doi giua cac prompt (chi doi cau mo dau + goi y cau truc theo tung loai website). Tab
						// chuyen category dung KY THUAT "CSS-only radio tabs" (input radio an + label lam nut,
						// :checked ~ chon panel tuong ung) — KHONG viet JS moi cho viec chuyen tab. Nut "Sao
						// chép" VAN dung DUNG co che data-wpds-copy-target chung (wpds-ui.js, khong doi), moi
						// tab co 1 textarea id rieng + 1 nut Copy tro dung ve id do.
						?>
						<div class="wpds-ui-dialog-overlay" id="wpds-ai-prompt-dialog" data-wpds-dialog-no-backdrop-close hidden>
							<div class="wpds-ui-dialog wpds-ai-prompt-dialog" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Prompt mẫu: Tạo file HTML bằng AI', 'html-deploy-studio' ); ?>">
								<?php
								// 09-2026, theo yeu cau truc tiep "sửa cái tiêu đề popup nhìn nổi bật lên nhé, có
								// thể thêm icon chuyên nghiệp ở trước" — CHI them 1 wrapper moi (.wpds-ai-prompt-
								// dialog-title) boc icon+chu, tai dung DUNG icon-badge 'sparkles' mau tim da dung
								// cho the "AI" o Buoc 1 (dong bo, khong bia icon moi). KHONG dong CSS/cau truc vao
								// .wpds-ui-dialog-header GOC — class do dung CHUNG cho 6+ modal khac trong plugin
								// (Xoa Template, Sua log...), sua truc tiep se lam lech tieu de CAC modal do.
								?>
								<div class="wpds-ui-dialog-header">
									<div class="wpds-ai-prompt-dialog-title">
										<span class="wpds-import-card-icon-badge wpds-import-card-icon-badge-purple"><?php self::render_icon( 'sparkles', 17 ); ?></span>
										<strong><?php esc_html_e( 'Prompt mẫu: Tạo file HTML bằng AI', 'html-deploy-studio' ); ?></strong>
									</div>
									<button type="button" class="wpds-ui-btn wpds-ui-btn-ghost wpds-ui-btn-icon" data-wpds-dialog-close aria-label="<?php esc_attr_e( 'Đóng', 'html-deploy-studio' ); ?>"><?php self::render_icon( 'x', 16 ); ?></button>
								</div>
								<div class="wpds-ui-dialog-body">
									<p class="description wpds-ai-prompt-intro"><?php esc_html_e( 'Dưới đây là các prompt mẫu giúp bạn tạo file HTML chất lượng, phù hợp mục đích, để triển khai lên WordPress. Dán nguyên văn vào AI (ChatGPT/Gemini/Claude...), đổi mô tả ở dòng đầu tiên — giữ nguyên phần "QUY TẮC BẮT BUỘC" để hệ thống nhận diện đúng header/footer và các khối nội dung.', 'html-deploy-studio' ); ?></p>
									<?php
									// 08-2026 → 09-2026, theo yeu cau truc tiep chuan hoa i18n: NOI DUNG PROMPT thuc te
									// (dan vao AI ben ngoai) CO CHU DICH KHONG boc __() — day la VAN BAN HUONG DAN KY
									// THUAT DAI (khong phai UI chrome), dich may moc se mat chinh xac cac tu khoa ky
									// thuat (class="contact"/"newsletter"/"faq"...) ma Region_Classifier THAT SU doc.
									$wpds_ai_prompt_rules =
										"QUY TẮC BẮT BUỘC (giữ nguyên, không đổi):\n"
										. "1. Chỉ dùng HTML tĩnh thuần — không dùng JavaScript, không dùng file .js, không dùng file .css hoặc khối style tùy chỉnh, không dùng iframe, không dùng framework/thư viện ngoài hoặc CDN. Nếu cần tùy biến giao diện nâng cao, hãy thêm CSS qua WordPress Customizer (Additional CSS) hoặc theme đang dùng.\n"
										. "2. Dùng cấu trúc HTML ngữ nghĩa rõ ràng trong 1 file index.html — không nhúng script inline, không dùng thuộc tính on*.\n"
										. "3. Trong <body>, thẻ <header>...</header> PHẢI là con trực tiếp ĐẦU TIÊN của <body>, thẻ <footer>...</footer> PHẢI là con trực tiếp CUỐI CÙNG — không bọc header/footer trong bất kỳ <div> cha nào khác. Bên trong <header> phải có 1 thẻ <nav> chứa menu.\n"
										. "4. Nếu có các khối sau, đặt tên class rõ nghĩa để nhận diện đúng: liên hệ dùng class \"contact\" (có <form> thật với ít nhất 3 trường hoặc có <textarea>), đăng ký nhận tin dùng class \"newsletter\" (form chỉ 1-2 trường, có input type=\"email\"), câu hỏi thường gặp dùng class \"faq\", đội ngũ dùng class \"team\", đánh giá khách hàng dùng class \"testimonials\", banner kêu gọi hành động dùng class \"cta\".\n"
										. "5. Ảnh đặt cục bộ trong thư mục images/ đi kèm file .zip (không dùng link ảnh ngoài chưa tải về).\n"
										. "6. Nếu website chỉ có 1 trang: 1 file index.html là đủ (kèm images/ nếu có). Nếu có NHIỀU trang (ví dụ trang chủ + giới thiệu + liên hệ): đóng gói TẤT CẢ file .html của các trang vào CHUNG 1 file .zip, CÙNG 1 cấp thư mục gốc (index.html, gioi-thieu.html, lien-he.html... nằm ngang hàng nhau, không đặt trong các thư mục con khác nhau) kèm images/ dùng chung — hệ thống sẽ tự nhận và tạo đủ từng trang.\n\n";

									$wpds_ai_prompt_categories = array(
										'web'       => array(
											'icon'  => 'globe',
											'color' => 'indigo',
											'label' => __( 'Trang web', 'html-deploy-studio' ),
											'sub'   => __( 'Thông dụng', 'html-deploy-studio' ),
											'title' => __( 'Prompt trang web (1–5 trang)', 'html-deploy-studio' ),
											'desc'  => __( 'Áp dụng cho các website có cấu trúc nhiều trang như: giới thiệu, dịch vụ, liên hệ, blog...', 'html-deploy-studio' ),
											'body'  => "Tạo 1 website HTML tĩnh cho [MÔ TẢ NGẮN VỀ WEBSITE CỦA BẠN — ví dụ: \"quán cà phê phong cách vintage\", \"cửa hàng giày dép handmade\"], có trang chủ và có thể thêm các trang phụ (giới thiệu, sản phẩm, liên hệ...).\n\n"
												. $wpds_ai_prompt_rules
												. "Nội dung, màu sắc, bố cục, phong cách: tự do sáng tạo theo mô tả ở dòng đầu tiên.",
										),
										'landing'   => array(
											'icon'  => 'sparkles',
											'color' => 'purple',
											'label' => __( 'Landing Page', 'html-deploy-studio' ),
											'sub'   => __( 'Trang đích', 'html-deploy-studio' ),
											'title' => __( 'Prompt Landing Page (1 trang)', 'html-deploy-studio' ),
											'desc'  => __( 'Áp dụng cho trang đích 1 trang duy nhất, tối ưu để chuyển đổi — ra mắt sản phẩm, chạy quảng cáo, thu thập thông tin khách hàng.', 'html-deploy-studio' ),
											'body'  => "Tạo 1 trang landing page (trang đích) HTML tĩnh, MỘT TRANG DUY NHẤT, cho [MÔ TẢ NGẮN VỀ SẢN PHẨM/CHIẾN DỊCH CỦA BẠN — ví dụ: \"ra mắt khóa học tiếng Anh online\", \"ưu đãi Black Friday cho cửa hàng giày\"], tối ưu để chuyển đổi (kêu gọi khách để lại thông tin/mua hàng).\n\n"
												. "Cấu trúc gợi ý: banner mở đầu nêu bật lợi ích chính kèm 1 nút kêu gọi hành động rõ ràng, giới thiệu ngắn gọn, các lợi ích/tính năng nổi bật, đánh giá khách hàng (nếu phù hợp), 1 banner kêu gọi hành động lặp lại gần cuối trang, và 1 khối liên hệ/đăng ký ở cuối.\n\n"
												. $wpds_ai_prompt_rules
												. "Nội dung, màu sắc, bố cục, phong cách: tự do sáng tạo theo mô tả ở dòng đầu tiên, ưu tiên rõ ràng và thúc đẩy hành động.",
										),
										'service'   => array(
											'icon'  => 'shopping-bag',
											'color' => 'amber',
											'label' => __( 'Website dịch vụ', 'html-deploy-studio' ),
											'sub'   => __( 'Doanh nghiệp', 'html-deploy-studio' ),
											'title' => __( 'Prompt website dịch vụ / doanh nghiệp', 'html-deploy-studio' ),
											'desc'  => __( 'Áp dụng cho website giới thiệu doanh nghiệp, phòng khám, công ty dịch vụ — có trang chủ và các trang phụ chuyên nghiệp.', 'html-deploy-studio' ),
											'body'  => "Tạo 1 website HTML tĩnh giới thiệu doanh nghiệp/dịch vụ cho [MÔ TẢ NGẮN VỀ DOANH NGHIỆP CỦA BẠN — ví dụ: \"công ty thiết kế nội thất\", \"phòng khám nha khoa\"], có trang chủ và các trang phụ phù hợp (giới thiệu, dịch vụ, liên hệ...).\n\n"
												. "Cấu trúc gợi ý: giới thiệu năng lực/thế mạnh, danh sách dịch vụ cung cấp, đội ngũ nhân sự, đánh giá/phản hồi khách hàng, câu hỏi thường gặp, bản đồ vị trí và thông tin liên hệ.\n\n"
												. $wpds_ai_prompt_rules
												. "Nội dung, màu sắc, bố cục, phong cách: tự do sáng tạo theo mô tả ở dòng đầu tiên, ưu tiên cảm giác chuyên nghiệp, đáng tin cậy.",
										),
										'portfolio' => array(
											'icon'  => 'image',
											'color' => 'teal',
											'label' => __( 'Portfolio', 'html-deploy-studio' ),
											'sub'   => __( 'Dự án cá nhân', 'html-deploy-studio' ),
											'title' => __( 'Prompt Portfolio cá nhân', 'html-deploy-studio' ),
											'desc'  => __( 'Áp dụng cho website trưng bày dự án/tác phẩm cá nhân — nhiếp ảnh gia, thiết kế, lập trình viên freelance...', 'html-deploy-studio' ),
											'body'  => "Tạo 1 website HTML tĩnh dạng portfolio cá nhân cho [MÔ TẢ NGẮN VỀ BẢN THÂN/LĨNH VỰC — ví dụ: \"nhiếp ảnh gia cưới\", \"lập trình viên freelance\"], có trang chủ giới thiệu bản thân và trưng bày các dự án/tác phẩm tiêu biểu.\n\n"
												. "Cấu trúc gợi ý: giới thiệu ngắn gọn về bản thân, thư viện ảnh/dự án tiêu biểu dạng lưới, kỹ năng/chuyên môn, đánh giá từ khách hàng/đối tác (nếu có), và thông tin liên hệ để hợp tác.\n\n"
												. $wpds_ai_prompt_rules
												. "Nội dung, màu sắc, bố cục, phong cách: tự do sáng tạo theo mô tả ở dòng đầu tiên, ưu tiên hình ảnh làm điểm nhấn chính.",
										),
										'blog'      => array(
											'icon'  => 'file-text',
											'color' => 'green',
											'label' => __( 'Blog', 'html-deploy-studio' ),
											'sub'   => __( 'Tin tức', 'html-deploy-studio' ),
											'title' => __( 'Prompt Blog / trang tin tức', 'html-deploy-studio' ),
											'desc'  => __( 'Áp dụng cho blog cá nhân hoặc trang tin tức — trang chủ liệt kê bài viết kèm các trang phụ.', 'html-deploy-studio' ),
											'body'  => "Tạo 1 website HTML tĩnh dạng blog/tin tức cho [MÔ TẢ NGẮN VỀ CHỦ ĐỀ BLOG — ví dụ: \"blog du lịch cá nhân\", \"trang tin công nghệ\"], có trang chủ liệt kê các bài viết và các trang phụ phù hợp (giới thiệu, liên hệ...).\n\n"
												. "Cấu trúc gợi ý: trang chủ hiển thị danh sách bài viết (dạng lưới hoặc danh sách, mỗi bài kèm ảnh đại diện/tiêu đề/mô tả ngắn), phần giới thiệu tác giả/blog, đăng ký nhận bản tin, và thông tin liên hệ.\n\n"
												. $wpds_ai_prompt_rules
												. "Nội dung, màu sắc, bố cục, phong cách: tự do sáng tạo theo mô tả ở dòng đầu tiên.",
										),
										// 09-2026, theo yeu cau truc tiep kem anh chup "Tạo cho tôi thêm 3 lĩnh vực phổ
										// biến nữa nhé cho nhìn đẹp" (khoang trong 3 o vuong con thieu o hang 2, popup
										// dang co 5 category, muon lap day thanh 8 = 2 hang x 4 deu nhau). Chon 3 linh
										// vuc PHO BIEN THUC TE khac han 5 cai da co (khong trung Website dịch vụ/
										// Portfolio/Blog): Nhà hàng-Ẩm thực, Sự kiện-Cưới hỏi, Khóa học-Giáo dục — cung
										// dung CHUNG 1 khoi QUY TẮC BẮT BUỘC nhu 5 prompt truoc.
										'restaurant' => array(
											'icon'  => 'utensils',
											'color' => 'orange',
											'label' => __( 'Nhà hàng', 'html-deploy-studio' ),
											'sub'   => __( 'Ẩm thực', 'html-deploy-studio' ),
											'title' => __( 'Prompt website nhà hàng / quán ăn', 'html-deploy-studio' ),
											'desc'  => __( 'Áp dụng cho nhà hàng, quán ăn, quán cà phê — có thực đơn, hình ảnh món ăn và thông tin đặt bàn.', 'html-deploy-studio' ),
											'body'  => "Tạo 1 website HTML tĩnh cho nhà hàng/quán ăn/quán cà phê cho [MÔ TẢ NGẮN VỀ QUÁN CỦA BẠN — ví dụ: \"nhà hàng lẩu Thái\", \"quán cà phê sân vườn phong cách Bali\"], có trang chủ giới thiệu và trưng bày thực đơn.\n\n"
												. "Cấu trúc gợi ý: banner mở đầu với hình ảnh món ăn nổi bật, giới thiệu ngắn về quán/phong cách ẩm thực, thực đơn theo từng nhóm món (kèm ảnh + giá), không gian quán (thư viện ảnh), đánh giá khách hàng, thông tin giờ mở cửa/địa chỉ kèm bản đồ, và nút đặt bàn/liên hệ.\n\n"
												. $wpds_ai_prompt_rules
												. "Nội dung, màu sắc, bố cục, phong cách: tự do sáng tạo theo mô tả ở dòng đầu tiên, ưu tiên hình ảnh món ăn hấp dẫn và cảm giác ấm cúng.",
										),
										'event'      => array(
											'icon'  => 'heart',
											'color' => 'pink',
											'label' => __( 'Sự kiện', 'html-deploy-studio' ),
											'sub'   => __( 'Cưới hỏi', 'html-deploy-studio' ),
											'title' => __( 'Prompt website sự kiện / thiệp cưới online', 'html-deploy-studio' ),
											'desc'  => __( 'Áp dụng cho thiệp cưới online, sự kiện, hội nghị — có đếm ngược, thư viện ảnh và form xác nhận tham dự.', 'html-deploy-studio' ),
											'body'  => "Tạo 1 trang HTML tĩnh cho sự kiện/thiệp cưới online, MỘT TRANG DUY NHẤT, cho [MÔ TẢ NGẮN VỀ SỰ KIỆN CỦA BẠN — ví dụ: \"thiệp cưới của Minh và Anh, tổ chức 20/12/2026\", \"hội nghị công nghệ thường niên\"].\n\n"
												. "Cấu trúc gợi ý: banner mở đầu với tên/ngày tổ chức sự kiện, đồng hồ đếm ngược đến ngày diễn ra, giới thiệu ngắn về sự kiện/câu chuyện, thư viện ảnh, thông tin thời gian — địa điểm kèm bản đồ, và 1 form xác nhận tham dự (RSVP) ở cuối trang.\n\n"
												. $wpds_ai_prompt_rules
												. "Nội dung, màu sắc, bố cục, phong cách: tự do sáng tạo theo mô tả ở dòng đầu tiên, ưu tiên cảm giác ấm áp, trang trọng phù hợp dịp lễ.",
										),
										'education'  => array(
											'icon'  => 'graduation-cap',
											'color' => 'blue',
											'label' => __( 'Khóa học', 'html-deploy-studio' ),
											'sub'   => __( 'Giáo dục', 'html-deploy-studio' ),
											'title' => __( 'Prompt website khóa học / trung tâm giáo dục', 'html-deploy-studio' ),
											'desc'  => __( 'Áp dụng cho khóa học online, trung tâm đào tạo — giới thiệu nội dung học, giảng viên và học phí.', 'html-deploy-studio' ),
											'body'  => "Tạo 1 website HTML tĩnh giới thiệu khóa học/trung tâm giáo dục cho [MÔ TẢ NGẮN VỀ KHÓA HỌC/TRUNG TÂM CỦA BẠN — ví dụ: \"khóa học tiếng Anh giao tiếp online\", \"trung tâm luyện thi IELTS\"], có trang chủ và các trang phụ phù hợp.\n\n"
												. "Cấu trúc gợi ý: giới thiệu lợi ích/mục tiêu khóa học, nội dung chương trình học theo từng phần, giới thiệu giảng viên, học phí/ưu đãi, đánh giá từ học viên, câu hỏi thường gặp, và form đăng ký học ở cuối trang.\n\n"
												. $wpds_ai_prompt_rules
												. "Nội dung, màu sắc, bố cục, phong cách: tự do sáng tạo theo mô tả ở dòng đầu tiên, ưu tiên cảm giác đáng tin cậy, truyền cảm hứng học tập.",
										),
									);
									$wpds_ai_prompt_default = 'web';
									?>
									<?php
									// 09-2026 — DA THU doi sang segmented control 1 hang + slider truot, nhung theo
									// yeu cau truc tiep kem "ảnh cũ" tham chieu "chỉnh lại các tab đẹp như ảnh cũ này":
									// QUAY LAI dung the 2 dong (icon trong khoi vuong mau + ten dam/mo ta nho ben duoi),
									// wrap tu nhien xuong hang 2 khi khong du cho (dung y nhu ảnh) — bo han slider/
									// tooltip vua them. Panel/copy/edit giu nguyen, chi doi giao dien 5 tab.
									?>
									<div class="wpds-ai-prompt-tabs">
										<?php foreach ( $wpds_ai_prompt_categories as $wpds_cat_key => $wpds_cat ) : ?>
											<input type="radio" name="wpds_ai_prompt_tab" id="wpds-ai-prompt-tab-<?php echo esc_attr( $wpds_cat_key ); ?>" class="wpds-ai-prompt-tab-radio" <?php checked( $wpds_cat_key, $wpds_ai_prompt_default ); ?>>
											<label for="wpds-ai-prompt-tab-<?php echo esc_attr( $wpds_cat_key ); ?>" class="wpds-ai-prompt-tab wpds-ai-prompt-tab-<?php echo esc_attr( $wpds_cat['color'] ); ?>">
												<span class="wpds-ai-prompt-tab-icon"><?php self::render_icon( $wpds_cat['icon'], 18 ); ?></span>
												<span class="wpds-ai-prompt-tab-text"><strong><?php echo esc_html( $wpds_cat['label'] ); ?></strong><span><?php echo esc_html( $wpds_cat['sub'] ); ?></span></span>
											</label>
										<?php endforeach; ?>
										<div class="wpds-ai-prompt-panels">
											<?php foreach ( $wpds_ai_prompt_categories as $wpds_cat_key => $wpds_cat ) :
												$wpds_ta_id = 'wpds-ai-prompt-text-' . $wpds_cat_key;
												?>
												<div class="wpds-ai-prompt-panel" data-wpds-ai-panel="<?php echo esc_attr( $wpds_cat_key ); ?>">
													<div class="wpds-ai-prompt-panel-head">
														<div class="wpds-ai-prompt-panel-title"><?php echo esc_html( $wpds_cat['title'] ); ?></div>
														<div class="wpds-ai-prompt-panel-actions">
															<?php
															// 09-2026, theo yeu cau truc tiep — LAN DAU lam 1 khoi nhap lieu rieng CHI thay
															// the dung [placeholder], nhung khach phan hoi "muốn kiểu classic editor luôn,
															// chủ động sửa chứ không phải dạng này" — DOI HUONG: nut nay gio TRUC TIEP mo/
															// khoa thuoc tinh "readonly" cua CHINH textarea (bo readonly = sua duoc tu do
															// nhu 1 textarea binh thuong, giong classic editor — khong con gioi han qua 1 o
															// nhap rieng nua). Khi mo khoa, JS tu chon san doan [trong ngoặc vuông] de go
															// de dang de len ngay, nhung nguoi dung van sua duoc BAT KY cho nao khac trong
															// noi dung. "Đặt lại" khoi phuc dung nguyen van + khoa lai readonly.
															?>
															<button type="button" class="wpds-ui-btn wpds-ui-btn-ghost wpds-ui-btn-sm wpds-ai-prompt-edit-btn" data-wpds-ai-edit-target="#<?php echo esc_attr( $wpds_ta_id ); ?>">
																<span class="wpds-ai-prompt-edit-icon-off"><?php self::render_icon( 'edit', 12 ); ?></span>
																<span class="wpds-ai-prompt-edit-icon-on"><?php self::render_icon( 'check', 12 ); ?></span>
																<span class="wpds-ai-prompt-edit-label-off"><?php esc_html_e( 'Chỉnh sửa thông tin', 'html-deploy-studio' ); ?></span>
																<span class="wpds-ai-prompt-edit-label-on"><?php esc_html_e( 'Xong', 'html-deploy-studio' ); ?></span>
															</button>
															<button type="button" class="wpds-ui-btn wpds-ui-btn-ghost wpds-ui-btn-sm wpds-ai-prompt-reset-btn" data-wpds-ai-edit-target="#<?php echo esc_attr( $wpds_ta_id ); ?>"><?php self::render_icon( 'rotate-ccw', 12 ); ?> <?php esc_html_e( 'Đặt lại', 'html-deploy-studio' ); ?></button>
															<button type="button" class="wpds-ui-btn wpds-ui-btn-ghost wpds-ui-btn-sm wpds-ai-prompt-copy-btn" data-wpds-copy-target="#<?php echo esc_attr( $wpds_ta_id ); ?>">
																<span class="wpds-ai-prompt-copy-icon-default"><?php self::render_icon( 'copy', 12 ); ?></span>
																<span class="wpds-ai-prompt-copy-icon-done"><?php self::render_icon( 'check', 12 ); ?></span>
																<span class="wpds-ai-prompt-copy-label"><?php esc_html_e( 'Sao chép', 'html-deploy-studio' ); ?></span>
															</button>
														</div>
													</div>
													<p class="wpds-ai-prompt-panel-desc"><?php echo esc_html( $wpds_cat['desc'] ); ?></p>
													<textarea class="wpds-import-prompt-text" id="<?php echo esc_attr( $wpds_ta_id ); ?>" rows="10" readonly><?php echo esc_textarea( $wpds_cat['body'] ); ?></textarea>
												</div>
											<?php endforeach; ?>
										</div>
									</div>
									<div class="wpds-ai-prompt-tip">
										<?php self::render_icon( 'bulb', 16 ); ?>
										<span>
											<?php
											echo wp_kses_post(
												sprintf(
													/* translators: %s: "Mẹo:" in đậm */
													__( '%s Thay nội dung trong [dấu ngoặc vuông] bằng thông tin thật của bạn để có kết quả phù hợp nhất.', 'html-deploy-studio' ),
													'<strong>' . esc_html__( 'Mẹo:', 'html-deploy-studio' ) . '</strong>'
												)
											);
											?>
										</span>
									</div>
								</div>
							</div>
						</div>

						<div class="wpds-wizard-step" data-step="2"<?php echo 2 === $initial_step ? '' : ' hidden'; ?>>
							<?php
							// 09-2026, theo yeu cau truc tiep (kem "ảnh mẫu" tham chieu day du) "Hãy redesign lại
							// giao diện MAIN CONTENT của trang 'Deploy Center – Bước 2: Tải lên HTML'":
							// - "Tải file lên" boc trong 1 .wpds-import-card (giong cac the o buoc 1) thay vi
							//   nam tran ngoai — dropzone gio la NOI DUNG BEN TRONG 1 card co vien/bong do nhe.
							// - Them .wpds-import-dropzone-default boc quanh icon/tieu de/"hoặc"/nut/hint — CHO
							//   PHEP an ca cum nay bang CSS thuan (.has-file .wpds-import-dropzone-default{display:
							//   none}) khi da chon file, KHONG can sua JS (admin-import-html.js van CHI toggle
							//   class .has-file/.is-dragover tren #wpds-import-dropzone y het truoc gio).
							// - Them 1 dong tieu de RIENG cho trang thai keo file qua (.wpds-import-dropzone-drag-
							//   title "Thả file để tải lên") — an mac dinh, CHI hien qua CSS khi co class
							//   .is-dragover (class nay JS DA toggle san tu truoc, chi la truoc gio chua co gi
							//   phan ung voi no ngoai doi mau vien/nen).
							// - The trang thai "da chon file" (#wpds-import-selected-file) ve lai thanh 1 "file
							//   card" day du: icon + ten file + DUNG LUONG (moi, xem $selectedSize trong JS —
							//   THEM 1 dong code JS thuan hien thi, KHONG dung/sua logic upload/submit nao) +
							//   trang thai + nut "Thay đổi file" (KHONG phai nut moi ve mat hanh vi — no nam
							//   TRONG #wpds-import-dropzone va KHONG phai .wpds-import-browse-btn/.wpds-import-
							//   file-input, nen tu dong duoc bat boi handler click cua CHINH dropzone da co san,
							//   khong can JS moi). KHONG hien "% progress"/"✓ File hợp lệ" nhu anh mau — ca 2 deu
							//   la du lieu CHUA CO THAT (khong upload AJAX co progress event, tinh hop le chi
							//   biet duoc SAU KHI server tra ve o buoc 3) — bia ra se vi pham nguyen tac "khong
							//   hien thi so lieu/trang thai chua xac thuc" da giu xuyen suot phien lam viec nay.
							?>
							<?php
							// 09-2026, theo yeu cau truc tiep (kem anh chup khoanh do) "ô Tải file lên bên phải và
							// tạo 1 ô bên trái lưu các thông tin" — chuyen tu bo cuc 1 cot (hint -> card upload ->
							// canh bao, xep chong) sang LUOI 2 COT: trai la 1 the thong tin gom DUNG 2 khoi da co
							// san (.wpds-import-features-hint + .wpds-import-warning, GIU NGUYEN noi dung/class,
							// chi doi vi tri), phai la card "Tải file lên" nhu cu. Tai dung DUNG ky thuat luoi
							// .wpds-wizard-step1-grid da co (grid 1fr 1fr, stretch, sup 1 cot duoi 900px) — doi ten
							// rieng .wpds-wizard-step2-grid cho ro ngu canh, cung 1 dinh nghia CSS.
							?>
							<?php
							// 09-2026, theo yeu cau truc tiep (kem anh mau tham chieu day du) "Hãy chỉnh sửa lại
							// CHÍNH XÁC khu vực Main Content ... của bước 'Tải lên HTML'" — redesign 2 the
							// trai/phai: the trai them icon-badge truoc tieu de (tai dung DUNG component
							// .wpds-import-card-icon-badge da co, mau indigo khop chinh xac #EEF2FF/#4F46E5 yeu
							// cau), doi mo ta ngan gon hon (KHONG con liet ke ten tinh nang dong theo
							// WIZARD_VISIBLE nhu truoc — cau moi theo dung anh mau, khong con can du lieu dong),
							// them 1 mini timeline 3 buoc THUAN TRANG TRI (icon/so/mo ta tinh - khong doc du
							// lieu dong, dung mo ta lai CHINH 3 buoc da co san trong workflow 6 buoc lon o tren:
							// Tải file/Phân tích/Tùy chọn). Warning GIU NGUYEN 100% noi dung/class (chi doi vi
							// tri, da lam tu truoc) theo dung yeu cau "Nội dung PHẢI giữ nguyên".
							?>
							<div class="wpds-wizard-step2-grid">
								<div class="wpds-import-card wpds-import-step2-info-card">
									<div class="wpds-import-card-title"><span class="wpds-import-card-icon-badge wpds-import-card-icon-badge-indigo"><?php self::render_icon( 'info', 17 ); ?></span> <?php esc_html_e( 'Lưu ý trước khi tải lên', 'html-deploy-studio' ); ?></div>
									<p class="wpds-import-card-desc"><?php esc_html_e( 'Sau khi tải lên, hệ thống sẽ tự động phân tích file và đề xuất các tính năng phù hợp ở bước tiếp theo.', 'html-deploy-studio' ); ?></p>
									<ol class="wpds-import-step2-timeline">
										<li class="wpds-import-step2-timeline-item">
											<div class="wpds-import-step2-timeline-marker">
												<span class="wpds-import-step2-timeline-icon"><?php self::render_icon( 'upload-cloud', 17 ); ?></span>
												<span class="wpds-import-step2-timeline-num">01</span>
											</div>
											<div class="wpds-import-step2-timeline-body">
												<div class="wpds-import-step2-timeline-title"><?php esc_html_e( 'Tải file', 'html-deploy-studio' ); ?></div>
												<p class="wpds-import-step2-timeline-desc"><?php esc_html_e( 'Kéo thả hoặc chọn file HTML/ZIP chứa toàn bộ website của bạn.', 'html-deploy-studio' ); ?></p>
											</div>
										</li>
										<li class="wpds-import-step2-timeline-item">
											<div class="wpds-import-step2-timeline-marker">
												<span class="wpds-import-step2-timeline-icon"><?php self::render_icon( 'search', 16 ); ?></span>
												<span class="wpds-import-step2-timeline-num">02</span>
											</div>
											<div class="wpds-import-step2-timeline-body">
												<div class="wpds-import-step2-timeline-title"><?php esc_html_e( 'Phân tích', 'html-deploy-studio' ); ?></div>
												<p class="wpds-import-step2-timeline-desc"><?php esc_html_e( 'Hệ thống tự động kiểm tra và phân tích cấu trúc, nội dung website.', 'html-deploy-studio' ); ?></p>
											</div>
										</li>
										<li class="wpds-import-step2-timeline-item">
											<div class="wpds-import-step2-timeline-marker">
												<span class="wpds-import-step2-timeline-icon"><?php self::render_icon( 'sliders', 16 ); ?></span>
												<span class="wpds-import-step2-timeline-num">03</span>
											</div>
											<div class="wpds-import-step2-timeline-body">
												<div class="wpds-import-step2-timeline-title"><?php esc_html_e( 'Tùy chọn', 'html-deploy-studio' ); ?></div>
												<p class="wpds-import-step2-timeline-desc"><?php esc_html_e( 'Chọn các tính năng mở rộng phù hợp với website của bạn.', 'html-deploy-studio' ); ?></p>
											</div>
										</li>
									</ol>
									<div class="wpds-import-warning">
										<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
										<span>
											<?php
											echo wp_kses_post(
												sprintf(
													/* translators: %s: "Lưu ý:" in đậm */
													__( '%s mỗi lần upload luôn tạo 1 trang mới — không tự động cập nhật đè lên trang đã tạo từ lần upload trước, kể cả khi upload lại đúng file cũ.', 'html-deploy-studio' ),
													'<strong>' . esc_html__( 'Lưu ý:', 'html-deploy-studio' ) . '</strong>'
												)
											);
											?>
										</span>
									</div>
								</div>
								<div class="wpds-import-card wpds-import-upload-card">
									<div class="wpds-import-card-title"><span class="wpds-import-card-icon-badge wpds-import-card-icon-badge-indigo"><?php self::render_icon( 'upload-cloud', 17 ); ?></span> <?php esc_html_e( 'Tải file lên', 'html-deploy-studio' ); ?></div>
									<p class="wpds-import-card-desc"><?php esc_html_e( 'Upload file HTML hoặc ZIP chứa toàn bộ website của bạn.', 'html-deploy-studio' ); ?></p>
									<div class="wpds-import-dropzone<?php echo $wpds_has_persisted_file ? ' has-file' : ''; ?>" id="wpds-import-dropzone" data-wpds-has-persisted-file="<?php echo $wpds_has_persisted_file ? '1' : '0'; ?>">
									<div class="wpds-import-dropzone-default">
										<div class="wpds-import-dropzone-icon">
											<svg viewBox="0 0 24 24" width="34" height="34" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 14.9A7 7 0 1 1 15.71 8h1.79a4.5 4.5 0 0 1 2.5 8.24"/><path d="M12 12v9"/><path d="m16 16-4-4-4 4"/></svg>
										</div>
										<div class="wpds-import-dropzone-title"><?php esc_html_e( 'Kéo & thả file vào đây', 'html-deploy-studio' ); ?></div>
										<div class="wpds-import-dropzone-drag-title"><?php esc_html_e( 'Thả file để tải lên', 'html-deploy-studio' ); ?></div>
										<div class="wpds-import-dropzone-or"><?php esc_html_e( 'hoặc', 'html-deploy-studio' ); ?></div>
										<button type="button" class="wpds-import-browse-btn" id="wpds-import-browse-btn">
											<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
											<?php esc_html_e( 'Chọn file từ máy tính', 'html-deploy-studio' ); ?>
										</button>
										<div class="wpds-import-dropzone-hint">
											<?php
											printf(
												/* translators: 1: dung lượng tối đa file .html/.htm (MB), 2: dung lượng tối đa file .zip (MB) */
												esc_html__( 'Hỗ trợ: .html, .htm (tối đa %1$dMB) · .zip (tối đa %2$dMB)', 'html-deploy-studio' ),
												(int) $max_html_mb,
												(int) $max_zip_mb
											);
											?>
										</div>
									</div>
									<?php
									// "required" CHI bat khi CHUA co file nao dang duoc giu (transient) — khi da co
									// ($wpds_has_persisted_file), nop lai form MA KHONG chon file moi la hop le (server
									// se tu dung lai file cu, xem Plugin::handle_import_html_submit()); JS con chan
									// truoc 1 lop nua o admin-import-html.js (khong submit that neu khong doi gi ca).
									?>
									<input type="file" name="landing_html" accept=".html,.htm,.zip" id="wpds-import-file-input" class="wpds-import-file-input"<?php echo $wpds_has_persisted_file ? '' : ' required'; ?>>
									<div class="wpds-import-selected-file" id="wpds-import-selected-file"<?php echo $wpds_has_persisted_file ? '' : ' style="display:none;"'; ?>>
										<div class="wpds-import-selected-file-icon">
											<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
										</div>
										<div class="wpds-import-selected-file-body">
											<div class="wpds-import-selected-file-name" id="wpds-import-selected-file-name"><?php echo esc_html( $wpds_persisted_filename ); ?></div>
											<div class="wpds-import-selected-file-meta">
												<span class="wpds-import-selected-file-size" id="wpds-import-selected-file-size"><?php echo $wpds_has_persisted_file ? esc_html( size_format( $import['original_size'] ) ) : ''; ?></span>
												<span class="wpds-import-selected-file-status" id="wpds-import-selected-file-status"><?php self::render_icon( 'check-circle', 12 ); ?> <span class="wpds-import-selected-file-status-text"><?php echo $wpds_has_persisted_file ? esc_html__( 'Đã tải lên trước đó', 'html-deploy-studio' ) : esc_html__( 'Sẵn sàng tải lên', 'html-deploy-studio' ); ?></span></span>
											</div>
											<?php
											// 09-2026, theo yeu cau truc tiep "nhấn kiểm tra đang load để qua bước phân tích thì
											// hiển thanh load chạy % cho nhìn trực quan hiện đại" — thanh tien trinh MO PHONG
											// (khong phai % byte upload that su — form nop kieu POST-tai-lai-trang thuong,
											// KHONG dung AJAX nen khong co su kien tien trinh that; doi sang AJAX se la 1 thay
											// doi KIEN TRUC lon cho co che upload, ngoai pham vi "chi sua UI" cua yeu cau nay).
											// JS (admin-import-html.js) tang dan % tien den gan 90% roi dung lai cho — KHONG BAO
											// GIO tu bao 100% (trang se tu chuyen sang bước 3 that khi server tra ve xong, luc do
											// thanh nay bien mat cung trang cu), tranh bao sai "đã xong" truoc khi thuc su xong.
											?>
											<div class="wpds-import-upload-progress" id="wpds-import-upload-progress" hidden>
												<div class="wpds-import-upload-progress-track"><div class="wpds-import-upload-progress-bar" id="wpds-import-upload-progress-bar"></div></div>
												<span class="wpds-import-upload-progress-pct" id="wpds-import-upload-progress-pct">0%</span>
											</div>
										</div>
										<button type="button" class="wpds-import-selected-file-change"><?php esc_html_e( 'Thay đổi file', 'html-deploy-studio' ); ?></button>
									</div>
								</div>
							</div>
							</div>

							<?php if ( $import_invalid ) : ?>
								<div class="wpds-import-card wpds-import-check-result">
									<h2>
										<?php
										echo wp_kses_post(
											sprintf(
												/* translators: %s: "Không hợp lệ" tô màu đỏ */
												__( 'Kết quả kiểm tra: %s', 'html-deploy-studio' ),
												'<span style="color:#d63638;">' . esc_html__( 'Không hợp lệ', 'html-deploy-studio' ) . '</span>'
											)
										);
										?>
									</h2>
									<ul style="list-style:disc;margin-left:20px;">
										<?php foreach ( $import['errors'] as $err ) : ?>
											<li style="color:#d63638;"><?php echo esc_html( $err ); ?></li>
										<?php endforeach; ?>
									</ul>
								</div>
							<?php endif; ?>

							<?php
							// 09-2026, Fix theo bao loi truc tiep (kem anh chup) "khi tôi nhấn Chọn file khác & kiểm
							// tra lại thì nó nhảy về bước 2, tôi upload file lại thì không thấy nút tiếp tục kiểm
							// tra đâu" — BUG THAT tu truoc gio, khong phai do lan redesign nay gay ra nhung MOI lo
							// ro qua kiem thu that: nut submit nay TUNG chi hien khi "! $import_valid", ngam dinh
							// nguoi dung se dung nut "Chọn file khác & kiểm tra lại" (rieng, luon hien khi
							// $import_valid, xem #wpds-import-recheck-btn phia duoi) de nop lai — nhung
							// "$import_valid" la GIA TRI TU LUC TAI TRANG BAN DAU (server-side), con "Chọn file
							// khác & kiểm tra lại" chi CHUYEN BUOC THUAN JS (goTo(2), khong reload trang) — nen
							// khi nguoi dung quay ve buoc 2 qua duong nay, $import_valid VAN con true (chua doi),
							// nut submit trong buoc bi an mat, CHI CON nut rieng (kieu text-link nhe, moi de bot
							// noi bat o 0.48.0) — de kho nhan ra la "bấm để nộp lại". Bo dieu kien "! $import_valid"
							// — nut "Tải lên & Phân tích" gio LUON hien o buoc 2 bat ke lan dau hay dang recheck,
							// dam bao luon co 1 duong nop RO RANG/noi bat. Khong doi form/action/nonce/id — chi
							// bo dieu kien an.
							?>
							<?php
							// 09-2026, theo yeu cau truc tiep "nhấn quay lại bước tải lên HTML thì cái nút Tải
							// lên & phân tích nó sẽ thành nút Tiếp tục, khi ... upload file mới thì nút Tiếp tục
							// mới thay đổi thành nút kiểm tra & phân tích" — nut submit gio hien THI DUNG hanh
							// vi thuc te cua no: khi dang o trang thai "Đã tải lên trước đó" ($wpds_has_persisted_
							// file, CHUA chon file moi trong phien trang nay) thì bấm nút CHỈ chuyển bước (xem
							// admin-import-html.js, khong nop lai form that) nen nhãn phải là "Tiếp tục" — ngay
							// khi nguoi dùng chọn file MỚI (change event that su), JS đổi lại nhãn thành "Tải lên
							// & Phân tích" vì lúc đó bấm nút MỚI thật sự nộp form. 2 cap span an/hien qua class
							// .is-unchanged (cung ky thuat voi nut Copy "Đã sao chép"/nut Toàn màn hình da dung),
							// KHONG doi id/name/type/form/action nao.
							?>
							<div class="wpds-wizard-step-nav">
								<button type="button" class="wpds-ui-btn wpds-wizard-back"><?php self::render_icon( 'chevron-left', 14 ); ?> <?php esc_html_e( 'Quay lại', 'html-deploy-studio' ); ?></button>
								<button type="submit" class="wpds-import-submit-btn<?php echo $wpds_has_persisted_file ? ' is-unchanged' : ''; ?>" id="wpds-import-submit-btn">
									<span class="wpds-import-submit-btn-icon-upload"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg></span>
									<span class="wpds-import-submit-btn-icon-continue"><?php self::render_icon( 'chevron-right', 15 ); ?></span>
									<span class="wpds-import-submit-btn-label-upload"><?php esc_html_e( 'Tải lên & Phân tích', 'html-deploy-studio' ); ?></span>
									<span class="wpds-import-submit-btn-label-continue"><?php esc_html_e( 'Tiếp tục', 'html-deploy-studio' ); ?></span>
								</button>
							</div>
						</div>
					</form>

					<?php if ( $import_valid ) : ?>
						<div class="wpds-wizard-step" data-step="3"<?php echo 3 === $initial_step ? '' : ' hidden'; ?>>
							<?php
							// 09-2026, theo yeu cau truc tiep (kem "ảnh mẫu" tham chieu day du) "Hãy redesign lại
							// giao diện trang 'Deploy Center – Bước 3: Phân tích'" — GIU NGUYEN 100% dieu kien/
							// bien du lieu that ($import['manifest'], $detected_by_option, $project_stats...),
							// CHI doi cach trinh bay:
							//  - <h2> them icon check-circle that su (truoc chi co chu mau xanh, khong icon).
							//  - Danh sach trang: <ul>/<li> doi sang cau truc "row card" ro rang hon (icon trang +
							//    ten + duong dan + ten file, badge "Trang chủ" GIU NGUYEN chi hien dung o trang
							//    THAT SU la front-page — KHONG dat icon "nhà" len MOI trang nhu anh mau minh hoa vi
							//    se hieu lam moi trang deu la trang chu, sai du lieu that).
							//  - "Nội dung động phát hiện được": doi TU 1 cau imploded bang dau phay SANG vong lap
							//    render tung the/badge rieng — VAN doc DUNG $detected_by_option/Deploy_Options::
							//    CATALOG nhu cu (tu dong theo du lieu, khong hard-code), chi doi ky thuat hien thi.
							?>
							<div class="wpds-import-card wpds-import-check-result wpds-import-check-result-valid">
								<h2 class="wpds-import-check-result-title">
									<?php self::render_icon( 'check-circle', 20 ); ?>
									<?php
									echo wp_kses_post(
										sprintf(
											/* translators: %s: "Hợp lệ" tô màu xanh */
											__( 'Phân tích: %s', 'html-deploy-studio' ),
											'<span class="wpds-import-check-result-status">' . esc_html__( 'Hợp lệ', 'html-deploy-studio' ) . '</span>'
										)
									);
									?>
								</h2>
								<?php $wpds_pages_found = $import['manifest']['pages']; ?>
								<p class="wpds-import-check-result-meta">
									<?php
									echo wp_kses_post(
										sprintf(
											/* translators: 1: tiêu đề site, 2: ngôn ngữ site */
											__( 'Tiêu đề: %1$s — Ngôn ngữ: %2$s —', 'html-deploy-studio' ),
											'<strong>' . esc_html( $import['manifest']['site']['title'] ) . '</strong>',
											'<strong>' . esc_html( $import['manifest']['site']['language'] ) . '</strong>'
										)
									);
									?>
									<?php if ( count( $wpds_pages_found ) === 1 ) : ?>
										<?php echo wp_kses_post( $wpds_pages_found[0]['template'] === 'front-page' ? '<strong style="color:#1a7f37;">' . esc_html__( 'Sẽ đặt làm trang chủ', 'html-deploy-studio' ) . '</strong>' : esc_html__( 'Trang thường (không phải trang chủ)', 'html-deploy-studio' ) ); ?>
									<?php else : ?>
										<?php
										echo wp_kses_post(
											sprintf(
												/* translators: %s: số trang tìm thấy trong file tải lên, tô đậm */
												__( 'Tìm thấy %s trong file tải lên', 'html-deploy-studio' ),
												'<strong style="color:#1a7f37;">' . sprintf(
													/* translators: %d: số trang */
													esc_html( _n( '%d trang', '%d trang', count( $wpds_pages_found ), 'html-deploy-studio' ) ),
													count( $wpds_pages_found )
												) . '</strong>'
											)
										);
										?>
									<?php endif; ?>
								</p>
								<?php if ( count( $wpds_pages_found ) > 1 ) : ?>
									<?php
									// Liet ke DAY DU tung trang tim duoc (08-2026, theo bao loi truc tiep "trong file tôi có rất
									// nhiều file .html mà lúc phân tích nó không show ra cụ thể, chỉ quét đúng báo là có 1 trang
									// thôi") — chi la 1 LOI HIEN THI (Deploy_Engine::deploy() da tao du TAT CA trang tu 0.25.0,
									// man Phan tich truoc gio chi mo ta $manifest['pages'][0], khien nguoi dung tuong nham la
									// chi 1 trang duoc quet du backend da import du.
									?>
									<ul class="wpds-import-pages-found-list">
										<?php foreach ( $wpds_pages_found as $wpds_p ) : ?>
											<li>
												<span class="wpds-import-pages-found-icon"><?php self::render_icon( 'file-text', 15 ); ?></span>
												<span class="wpds-import-pages-found-body">
													<span class="wpds-import-pages-found-title"><strong><?php echo esc_html( $wpds_p['title'] ); ?></strong><?php if ( $wpds_p['template'] === 'front-page' ) : ?> <span class="wpds-import-pages-found-home"><?php esc_html_e( 'Trang chủ', 'html-deploy-studio' ); ?></span><?php endif; ?></span>
													<span class="wpds-import-pages-found-path"><code>/<?php echo esc_html( $wpds_p['slug'] ); ?></code><span class="wpds-import-pages-found-src"><?php self::render_icon( 'chevron-right', 11 ); ?> <?php echo esc_html( $wpds_p['html_file'] ); ?></span></span>
												</span>
											</li>
										<?php endforeach; ?>
									</ul>
								<?php endif; ?>
								<?php if ( ! empty( $import['warnings'] ) ) : ?>
									<p><strong><?php esc_html_e( 'Cảnh báo (không chặn deploy):', 'html-deploy-studio' ); ?></strong></p>
									<ul style="list-style:disc;margin-left:20px;">
										<?php foreach ( $import['warnings'] as $w ) : ?>
											<li><?php echo esc_html( $w ); ?></li>
										<?php endforeach; ?>
									</ul>
								<?php endif; ?>
							</div>
							<div class="wpds-import-card">
								<div class="wpds-import-card-title"><?php esc_html_e( 'Thông tin dự án', 'html-deploy-studio' ); ?></div>
								<?php
								$assets = isset( $import['manifest']['assets'] ) ? $import['manifest']['assets'] : array();
								$project_stats = array(
									array( __( 'Trang', 'html-deploy-studio' ), count( $wpds_pages_found ), 'file-text' ),
									array( __( 'Hình ảnh', 'html-deploy-studio' ), count( isset( $assets['images'] ) ? $assets['images'] : array() ), 'image' ),
									array( __( 'CSS', 'html-deploy-studio' ), count( isset( $assets['css'] ) ? $assets['css'] : array() ), 'layers' ),
									array( __( 'JavaScript', 'html-deploy-studio' ), count( isset( $assets['js'] ) ? $assets['js'] : array() ), 'zap' ),
									array( __( 'Fonts', 'html-deploy-studio' ), count( isset( $assets['fonts'] ) ? $assets['fonts'] : array() ), 'edit' ),
									array( __( 'Kích thước', 'html-deploy-studio' ), size_format( self::dir_size( $import['extract_dir'] ) ), 'database' ),
								);
								?>
								<div class="wpds-import-stats-grid">
									<?php foreach ( $project_stats as $stat ) : ?>
										<div class="wpds-import-stat-tile">
											<span class="wpds-import-stat-icon"><?php self::render_icon( $stat[2], 14 ); ?></span>
											<div class="wpds-import-stat-value"><?php echo esc_html( $stat[1] ); ?></div>
											<div class="wpds-import-stat-label"><?php echo esc_html( $stat[0] ); ?></div>
										</div>
									<?php endforeach; ?>
								</div>
							</div>
							<div class="wpds-wizard-step-nav">
								<button type="button" class="wpds-ui-btn wpds-wizard-back"><?php self::render_icon( 'chevron-left', 14 ); ?> <?php esc_html_e( 'Quay lại', 'html-deploy-studio' ); ?></button>
								<button type="button" class="wpds-ui-btn wpds-ui-btn-primary wpds-wizard-next"><?php esc_html_e( 'Tiếp tục', 'html-deploy-studio' ); ?> <?php self::render_icon( 'chevron-right', 14 ); ?></button>
							</div>
						</div>

						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wpds-deploy-form">
							<input type="hidden" name="action" value="wpds_deploy">
							<?php wp_nonce_field( 'wpds_deploy', 'wpds_deploy_nonce' ); ?>

							<div class="wpds-wizard-step" data-step="4" hidden>
								<?php
								// "Trang chủ website" (08-2026, theo yeu cau truc tiep "Tôi muốn mục này sẽ chọn
								// vào mục số 4 Tuỳ chọn, vì lúc quét xong show ra các page .html thì show danh sách
								// ra để tích vào chọn trang chủ") — CHUYEN tu 1 checkbox o buoc 1 "Tạo dự án" (luc
								// do CHUA biet file upload co bao nhieu trang, nen CHI co the ap dung cho "trang
								// dau tien"/index.html) sang 1 danh sach RADIO o day, SAU khi da biet DAY DU cac
								// trang tim duoc (buoc 3 "Phân tích") — cho chon DUNG 1 trang bat ky trong so N
								// trang lam trang chu, khong chon gi = giu nguyen (khong trang nao thanh trang
								// chu). Them trang vao du an CO SAN thi AN hoan toan card nay: du an do da co trang
								// chu roi, doi o day de nham thanh doi luon trang chu THAT cua site dang chay —
								// cung ly do voi checkbox cu bi an truoc gio, xem lich su git.
								if ( ! $wpds_target_project && $import_valid && count( $import['manifest']['pages'] ) > 0 ) :
									?>
									<div class="wpds-import-card">
										<div class="wpds-import-card-title"><span class="wpds-import-card-icon-badge wpds-import-card-icon-badge-indigo"><?php self::render_icon( 'house', 18 ); ?></span> <?php esc_html_e( 'Trang chủ website', 'html-deploy-studio' ); ?></div>
										<p class="description">
											<?php
											echo wp_kses_post(
												sprintf(
													/* translators: %s: "trang chủ website" in đậm */
													__( 'Chọn 1 trang bên dưới để đặt làm %s — không chọn thì tất cả các trang đều là trang thường (mặc định), đổi trang chủ sau qua Cài đặt > Đọc.', 'html-deploy-studio' ),
													'<strong>' . esc_html__( 'trang chủ website', 'html-deploy-studio' ) . '</strong>'
												)
											);
											?>
										</p>
										<div class="wpds-import-front-page-list">
											<label class="wpds-import-front-page-option wpds-import-front-page-option-none">
												<input type="radio" name="front_page_key" value="" checked>
												<span>— <?php esc_html_e( 'Không đặt trang chủ (giữ nguyên)', 'html-deploy-studio' ); ?> —</span>
											</label>
											<?php foreach ( $import['manifest']['pages'] as $wpds_fp ) : ?>
												<label class="wpds-import-front-page-option">
													<input type="radio" name="front_page_key" value="<?php echo esc_attr( $wpds_fp['source_key'] ); ?>">
													<span><strong><?php echo esc_html( $wpds_fp['title'] ); ?></strong> <code>/<?php echo esc_html( $wpds_fp['slug'] ); ?></code> <span class="wpds-import-pages-found-src">— <?php echo esc_html( $wpds_fp['html_file'] ); ?></span></span>
												</label>
											<?php endforeach; ?>
										</div>
									</div>
								<?php endif; ?>
								<div class="wpds-wizard-step-nav">
									<button type="button" class="wpds-ui-btn wpds-wizard-back"><?php self::render_icon( 'chevron-left', 14 ); ?> <?php esc_html_e( 'Quay lại', 'html-deploy-studio' ); ?></button>
									<button type="button" class="wpds-ui-btn wpds-ui-btn-primary wpds-wizard-next"><?php esc_html_e( 'Tiếp tục', 'html-deploy-studio' ); ?> <?php self::render_icon( 'chevron-right', 14 ); ?></button>
								</div>
							</div>

							<div class="wpds-wizard-step" data-step="5" hidden>
								<?php
								// Redesign 09-2026 (theo yeu cau truc tiep kem anh mau tham chieu, spec day du tu A
								// den AG) — CHI doi UI/UX cua Buoc 5, GIU NGUYEN 100%:
								// - [data-wpds-preview-group] + .wpds-ui-preview-toolbar/.wpds-ui-preview-device-btn
								//   [data-device]/.wpds-ui-preview-frame-wrap[data-device]/.wpds-ui-preview-frame —
								//   DUNG Y HET class/thuoc tinh cu, initPreviewToolbar() (wpds-ui.js) dung
								//   querySelector() PHAM VI trong group nen KHONG phu thuoc vi tri/do sau DOM, an
								//   toan de boc them lop "browser chrome" quanh no.
								// - iframe: KHONG doi data-src/title — CHI style container quanh no. (thuoc tinh
								//   "sandbox" cua iframe nay rieng da duoc sua sau do, 09-2026, de fix bug that
								//   goc "mất CSS/ảnh" — xem comment ngay canh iframe ben duoi, khong lien quan
								//   task redesign UI nay.)
								// - CSS moi CHI len lop trong .wpds-preview5 (xem admin.css/components.css) — CAC
								//   noi dung khac cung tai su dung [data-wpds-preview-group] (Template Library
								//   drawer, preview Header/Footer/Blog/Sản phẩm...) hoan toan KHONG bi anh huong vi
								//   khong co lop .wpds-preview5 bao ngoai.
								// - Ghi chu "Chỉ xem được trước trang X — cả N trang..." (du lieu THAT, khong phai
								//   text marketing) VAN GIU, chuyen thanh 1 dong nho duoi mo ta thay vi 1 doan <p>
								//   rieng — dung "XÓA" theo yeu cau (chi xoa Mẹo/banner marketing, khong xoa thong
								//   tin nghiep vu that).
								?>
								<div class="wpds-import-card wpds-preview5-card">
									<div class="wpds-preview5-head">
										<div class="wpds-preview5-head-left">
											<div class="wpds-preview5-icon"><?php self::render_icon( 'eye', 18 ); ?></div>
											<div>
												<div class="wpds-preview5-title"><?php esc_html_e( 'Xem trước trực tiếp', 'html-deploy-studio' ); ?></div>
												<p class="wpds-preview5-desc">
													<?php esc_html_e( 'Kiểm tra giao diện website trên Desktop, Tablet và Mobile trước khi triển khai.', 'html-deploy-studio' ); ?>
													<?php if ( count( $import['manifest']['pages'] ) > 1 ) : ?>
														<?php
														echo wp_kses_post(
															sprintf(
																/* translators: 1: tên trang đầu tiên (in đậm), 2: tổng số trang sẽ được deploy */
																__( 'Chỉ xem được trước trang %1$s ở bước này — cả %2$d trang vẫn sẽ được deploy đầy đủ ở bước tiếp theo.', 'html-deploy-studio' ),
																'<strong>' . esc_html( $import['manifest']['pages'][0]['title'] ) . '</strong>',
																count( $import['manifest']['pages'] )
															)
														);
														?>
													<?php endif; ?>
												</p>
											</div>
										</div>
										<?php if ( $preview_url ) : ?>
											<span class="wpds-preview5-status-badge"><span class="wpds-dashboard-hero-status-dot"></span> <?php esc_html_e( 'Đang xem trước', 'html-deploy-studio' ); ?></span>
										<?php endif; ?>
									</div>

									<?php if ( ! $preview_url ) : ?>
										<div class="wpds-preview5-empty">
											<?php self::render_icon( 'eye-off', 28 ); ?>
											<div class="wpds-preview5-empty-title"><?php esc_html_e( 'Chưa có bản xem trước', 'html-deploy-studio' ); ?></div>
											<p><?php esc_html_e( 'Hãy quay lại bước trước để kiểm tra file HTML.', 'html-deploy-studio' ); ?></p>
											<button type="button" class="wpds-ui-btn wpds-wizard-back"><?php self::render_icon( 'chevron-left', 14 ); ?> <?php esc_html_e( 'Quay lại', 'html-deploy-studio' ); ?></button>
										</div>
									<?php else : ?>
										<div data-wpds-preview-group class="wpds-preview5">
											<div class="wpds-preview5-toolrow">
												<div class="wpds-ui-preview-toolbar">
													<button type="button" class="wpds-ui-preview-device-btn is-active" data-device="desktop" data-wpds-tooltip="<?php esc_attr_e( 'Desktop', 'html-deploy-studio' ); ?>"><?php self::render_icon( 'monitor', 15 ); ?> <?php esc_html_e( 'Desktop', 'html-deploy-studio' ); ?></button>
													<button type="button" class="wpds-ui-preview-device-btn" data-device="tablet" data-wpds-tooltip="<?php esc_attr_e( 'Tablet', 'html-deploy-studio' ); ?>"><?php self::render_icon( 'tablet', 15 ); ?> <?php esc_html_e( 'Tablet', 'html-deploy-studio' ); ?></button>
													<button type="button" class="wpds-ui-preview-device-btn" data-device="mobile" data-wpds-tooltip="<?php esc_attr_e( 'Mobile', 'html-deploy-studio' ); ?>"><?php self::render_icon( 'smartphone', 15 ); ?> <?php esc_html_e( 'Mobile', 'html-deploy-studio' ); ?></button>
												</div>
												<a class="wpds-preview5-external-btn" href="<?php echo esc_url( $preview_url ); ?>" target="_blank" rel="noopener"><?php self::render_icon( 'external-link', 14 ); ?> <?php esc_html_e( 'Xem trước trong tab mới', 'html-deploy-studio' ); ?></a>
											</div>
											<div class="wpds-ui-preview-frame-wrap" data-device="desktop">
												<div class="wpds-preview5-browser">
													<div class="wpds-preview5-browser-bar">
														<div class="wpds-preview5-dots"><span></span><span></span><span></span></div>
														<div class="wpds-preview5-nav-icons">
															<button type="button" disabled data-wpds-tooltip="<?php esc_attr_e( 'Quay lại', 'html-deploy-studio' ); ?>"><?php self::render_icon( 'chevron-left', 15 ); ?></button>
															<button type="button" disabled data-wpds-tooltip="<?php esc_attr_e( 'Tiếp theo', 'html-deploy-studio' ); ?>"><?php self::render_icon( 'chevron-right', 15 ); ?></button>
															<button type="button" id="wpds-preview5-reload-btn" data-wpds-tooltip="<?php esc_attr_e( 'Tải lại', 'html-deploy-studio' ); ?>"><?php self::render_icon( 'rotate-cw', 14 ); ?></button>
														</div>
														<div class="wpds-preview5-address-bar"><?php self::render_icon( 'lock', 12 ); ?> <span><?php echo esc_html( preg_replace( '#^https?://#', '', $preview_url ) ); ?></span></div>
														<div class="wpds-preview5-browser-actions">
															<a href="<?php echo esc_url( $preview_url ); ?>" target="_blank" rel="noopener" data-wpds-tooltip="<?php esc_attr_e( 'Mở trong tab mới', 'html-deploy-studio' ); ?>"><?php self::render_icon( 'external-link', 14 ); ?></a>
															<button type="button" id="wpds-preview5-fullscreen-btn" data-wpds-tooltip="<?php esc_attr_e( 'Toàn màn hình', 'html-deploy-studio' ); ?>">
																<span class="wpds-preview5-fs-icon-enter"><?php self::render_icon( 'maximize-2', 14 ); ?></span>
																<span class="wpds-preview5-fs-icon-exit"><?php self::render_icon( 'minimize-2', 14 ); ?></span>
															</button>
														</div>
													</div>
													<div class="wpds-preview5-frame-holder">
														<div class="wpds-preview5-loading" id="wpds-preview5-loading">
															<span class="wpds-preview5-spinner"></span>
															<span><?php esc_html_e( 'Đang tải bản xem trước...', 'html-deploy-studio' ); ?></span>
														</div>
														<?php
														// 09-2026, NGUYEN NHAN GOC THAT SU cua chuoi bao loi "Xem trước vẫn không có
														// style/ảnh vỡ" (da qua nhieu lan sua sai huong o server): iframe nay dung
														// Chi cho phep allow-same-origin (KHONG co allow-scripts) de trinh duyet gui cookie
														// dang nhap cho cac tai nguyen CSS/anh cuc bo qua admin-post.php ma khong cho phep
														// chay bat ky script nao trong iframe xem truoc.
														?>
														<iframe sandbox="allow-same-origin" class="wpds-ui-preview-frame" data-src="<?php echo esc_url( $preview_url ); ?>" title="<?php esc_attr_e( 'Xem trước website vừa tải lên', 'html-deploy-studio' ); ?>"></iframe>
													</div>
												</div>
											</div>
										</div>
									<?php endif; ?>
								</div>
								<div class="wpds-wizard-step-nav">
									<button type="button" class="wpds-ui-btn wpds-wizard-back"><?php self::render_icon( 'chevron-left', 14 ); ?> <?php esc_html_e( 'Quay lại', 'html-deploy-studio' ); ?></button>
									<button type="button" class="wpds-ui-btn wpds-ui-btn-primary wpds-wizard-next"><?php esc_html_e( 'Tiếp tục', 'html-deploy-studio' ); ?> <?php self::render_icon( 'chevron-right', 14 ); ?></button>
								</div>
							</div>

							<div class="wpds-wizard-step" data-step="6" hidden>
								<?php
								// 09-2026, theo yeu cau truc tiep kem anh mau (RUT GON Bước 6) "trang chỉ giữ lại
								// duy nhất block Tổng quan dự án" — XOA HAN cac the "Sẵn sàng Deploy"/"Phân tích
								// website"/"Các trang sẽ được triển khai"/"Trang chủ website"/"Tính năng mở rộng"/
								// "Kiểm tra trước khi Deploy"/"Xem trước"/"Tóm tắt Deploy" (truoc do xay dung theo
								// spec 37 muc "Review & Deploy Dashboard" cua 1 yeu cau khac, gio bi thay the boi
								// yeu cau moi nay). CHI xoa MARKUP hien thi — KHONG dong den bat ky bien PHP nao o
								// tren ($wpds_pages_found/$project_stats/$preview_url/$wpds_persisted_title...),
								// vi cac bien do con dung o NOI KHAC (Bước 3/5) — dung tinh than "không xóa dữ
								// liệu/logic xử lý Deploy, chỉ loại bỏ phần UI không còn cần thiết". Logic Deploy
								// Now confirm-dialog (dem so trang/tinh nang) TRUOC DAY doc tu markup vua xoa
								// (.wpds-deploy6-pages-list/[data-wpds-summary="features-list"]) — da CHUYEN sang
								// doc data-page-count tren #wpds-wizard-stepper (xem duoi) va doc truc tiep tu
								// checkbox Bước 4 dang tick, khong con phu thuoc markup da xoa (xem
								// wpds-deploy-wizard.js). Ham updateDeploySummary()/setSummary() GIU NGUYEN
								// (khong xoa) — no chi ghi vao [data-wpds-summary] element, KHONG con element nao
								// nhu the trong Bước 6 nua nen tu dong thanh no-op an toan, khong loi.
								?>
								<?php if ( $import_valid ) : ?>
								<?php
								// $project_stats (dinh nghia o Bước 3 phia tren, DUNG CHUNG bien) van giu NGUYEN
								// icon key cu — anh xa icon+mau pastel RIENG cho Bước 6 qua mang cuc bo nay (giu
								// nguyen tu spec truoc, khong lien quan yeu cau rut gon nay).
								$wpds_deploy6_stat_style = array(
									array( 'file-text',   'blue' ),
									array( 'image',       'purple' ),
									array( 'braces',      'green' ),
									array( 'file-code-2', 'orange' ),
									array( 'type',        'pink' ),
									array( 'hard-drive',  'indigo' ),
								);
								?>
								<?php
								// 09-2026, theo yeu cau truc tiep kem anh mau (tach "Tổng quan dự án" thanh 2 KHOI
								// DOC LAP ty le 40/60, khong con 1 the lon duy nhat) — 2 <div class="wpds-import-
								// card"> RIENG (truoc la 1 card boc ngoai + 1 div split ben trong), dat canh nhau
								// qua .wpds-deploy6-overview-grid (grid-template-columns 2fr 3fr = dung ty le 40/60
								// theo gia tri thap phan, xem admin.css). Du lieu/logic KHONG doi gi — chi tach
								// markup thanh 2 card doc lap + them tieu de rieng "Thống kê tài nguyên" cho khoi
								// phai (truoc do khong co tieu de rieng, chi la 1 khoi con trong the trai).
								?>
								<div class="wpds-deploy6-overview-grid">
									<div class="wpds-import-card">
										<div class="wpds-import-card-title"><span class="wpds-import-card-icon-badge wpds-import-card-icon-badge-indigo"><?php self::render_icon( 'folder', 18 ); ?></span> <?php esc_html_e( 'Tổng quan dự án', 'html-deploy-studio' ); ?></div>
										<div class="wpds-deploy6-overview-rows">
											<div class="wpds-deploy6-overview-row">
												<span class="wpds-deploy6-overview-icon"><?php self::render_icon( 'edit', 13 ); ?></span>
												<span class="wpds-deploy6-overview-label"><?php esc_html_e( 'Tên dự án', 'html-deploy-studio' ); ?></span>
												<span class="wpds-deploy6-overview-value"><?php echo esc_html( $wpds_persisted_title ); ?></span>
											</div>
											<div class="wpds-deploy6-overview-row">
												<span class="wpds-deploy6-overview-icon"><?php self::render_icon( 'upload-cloud', 13 ); ?></span>
												<span class="wpds-deploy6-overview-label"><?php esc_html_e( 'File đã tải lên', 'html-deploy-studio' ); ?></span>
												<span class="wpds-deploy6-overview-value"><?php echo esc_html( $wpds_persisted_filename ); ?></span>
											</div>
											<div class="wpds-deploy6-overview-row">
												<span class="wpds-deploy6-overview-icon"><?php self::render_icon( 'database', 13 ); ?></span>
												<span class="wpds-deploy6-overview-label"><?php esc_html_e( 'Kích thước file', 'html-deploy-studio' ); ?></span>
												<span class="wpds-deploy6-overview-value"><?php echo esc_html( isset( $import['original_size'] ) ? size_format( $import['original_size'] ) : '' ); ?></span>
											</div>
										</div>
										<?php
										// 09-2026, theo phan hoi truc tiep kem anh chup (khoanh do) "thêm cái gì đó vào ô
										// trống nhìn cho trực quan đỡ trống" — the "Tổng quan dự án" (chi 4 dong) van con
										// 1 khoang trong tu nhien phia duoi sau khi bo align-items:stretch (0.51.18, tranh
										// khoang trang LON hon do bi ep cao bang the ben canh). Them 1 dong trang thai
										// THAT (khong bia du lieu) — CHI hien khi $import_valid (dang o trong nhanh nay),
										// tuc du lieu ben tren THAT SU day du, khong phai bia "sẵn sàng" gia. */
										?>
										<div class="wpds-deploy6-overview-footer">
											<span class="wpds-deploy6-badge-ok"><?php self::render_icon( 'check-circle', 13 ); ?> <?php esc_html_e( 'Thông tin dự án đầy đủ, sẵn sàng triển khai', 'html-deploy-studio' ); ?></span>
										</div>
									</div>
									<div class="wpds-import-card">
										<div class="wpds-import-card-title"><span class="wpds-import-card-icon-badge wpds-import-card-icon-badge-indigo"><?php self::render_icon( 'bar-chart', 18 ); ?></span> <?php esc_html_e( 'Thống kê tài nguyên', 'html-deploy-studio' ); ?></div>
										<div class="wpds-import-stats-grid wpds-deploy6-metrics">
											<?php foreach ( $project_stats as $wpds_stat_i => $stat ) : ?>
												<?php $wpds_stat_style = isset( $wpds_deploy6_stat_style[ $wpds_stat_i ] ) ? $wpds_deploy6_stat_style[ $wpds_stat_i ] : array( $stat[2], 'indigo' ); ?>
												<div class="wpds-import-stat-tile wpds-deploy6-stat-tile-<?php echo esc_attr( $wpds_stat_style[1] ); ?>">
													<span class="wpds-import-stat-icon wpds-deploy6-stat-icon-<?php echo esc_attr( $wpds_stat_style[1] ); ?>"><?php self::render_icon( $wpds_stat_style[0], 14 ); ?></span>
													<div class="wpds-import-stat-value"><?php echo esc_html( $stat[1] ); ?></div>
													<div class="wpds-import-stat-label"><?php echo esc_html( $stat[0] ); ?></div>
												</div>
											<?php endforeach; ?>
										</div>
									</div>
								</div>
								<?php else : ?>
									<div class="wpds-import-card">
										<p class="description"><?php esc_html_e( 'Chưa có dữ liệu phân tích hợp lệ để hiển thị — hãy quay lại các bước trước để tải lên và phân tích file HTML.', 'html-deploy-studio' ); ?></p>
									</div>
								<?php endif; ?>


								<div class="wpds-wizard-step-nav">
									<button type="button" class="wpds-ui-btn wpds-wizard-back"><?php self::render_icon( 'chevron-left', 14 ); ?> <?php esc_html_e( 'Quay lại', 'html-deploy-studio' ); ?></button>
									<button type="submit" class="wpds-import-submit-btn wpds-import-deploy-btn" id="wpds-deploy6-submit-btn">
										<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z"/><path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z"/><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0"/><path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"/></svg>
										<?php esc_html_e( 'Deploy Now', 'html-deploy-studio' ); ?>
									</button>
								</div>
							</div>
						</form>
						<?php
						// 09-2026, theo yeu cau truc tiep "bỏ luôn chức năng Chọn file khác & kiểm tra lại nhé" —
						// nut/link nay (#wpds-import-recheck-btn) DA XOA HAN. Ly do hop ly: kem theo fix 0.48.2
						// (bo dieu kien "! $import_valid" an nut submit trong buoc 2), nut "Tải lên & Phân tích"
						// gio LUON hien san moi khi o buoc 2 (ke ca dang recheck sau 1 lan check truoc) — lam nut
						// rieng nay HOAN TOAN du thua (2 nut cung submit chung 1 form). JS lien quan (bien
						// $recheckBtn trong admin-import-html.js, getElementById('wpds-import-recheck-btn') trong
						// wpds-deploy-wizard.js) DA GO BO tuong ung — xem 2 file do.
						?>
					<?php endif; ?>

					<?php
					// 09-2026, theo yeu cau truc tiep (kem anh chup, khoanh do) "1/ bỏ Chúng tôi cam kết bảo
					// mật dữ liệu của bạn" — dong "trust badge" cuoi trang (hien o MOI buoc, khong rieng buoc
					// nao) DA BO HAN theo yeu cau truc tiep.
					?>
				</div>
				<?php
				// "Xem trước nhanh" o day (cot phai .wpds-import-sidebar) da bi BO theo yeu cau truc tiep
				// (08-2026) — trung lap voi khung "Phân tích" da co san o buoc 3 (data-wpds-preview-group
				// TRONG .wpds-import-main, dung $preview_url y het, van GIU NGUYEN). $import_valid van con
				// dung o cho khac trong ham nay (dieu khien step); $preview_url van con dung cho khung
				// buoc 3 do — KHONG xoa 2 bien nay.
				?>
			</div>

			<?php
			// 09-2026, theo yeu cau truc tiep (redesign Deploy Center theo "ảnh mẫu") "XÓA khỏi Main
			// Content:... Mẹo: bạn có thể kéo thả file .zip..." — thanh Meo cuoi trang (.wpds-import-
			// tip-bar, #wpds-tip-bar-upload-btn) DA BO HAN, trung lap voi huong dan keo-tha da co san
			// ngay trong .wpds-import-dropzone o buoc 2. wpds-deploy-wizard.js van kiem tra
			// getElementById('wpds-tip-bar-upload-btn') AN TOAN khi khong tim thay (if (tipBarBtn) {...}),
			// khong can sua JS.
			?>
		<?php
		Workspace_Shell::render_close();
		?>

		<!-- Popup xac nhan sau khi Deploy Now thanh cong — thay cho redirect ve Dashboard truoc day.
		     An mac dinh, chi hien khi window.wpdsDeploySuccess co du lieu (xem script duoi + JS).
		     09-2026, redesign theo ĐÚNG anh mau Task 5 (nguoi dung gui lai anh goc lan 2, ban dau tu
		     lam theo tom tat chu — SAI bo cuc): icon thanh cong 72px + 8 cham "confetti" mau toa rong
		     quanh icon (thuan CSS), nut dong dang hinh tron co vien, khung checklist DOC 3 dong (icon
		     tick + nhan chu + badge so o cuoi dong — KHONG PHAI luoi 3 cot nhu ban truoc), doc du lieu
		     THAT tu $deploy_success (xem PHP tren — tinh THAT tu ket qua deploy vua xong, khong
		     hardcode). Dong 3 (Header & Footer) CHI hien khi lan deploy nay THAT SU co bat swap_header
		     hoac swap_footer — an han neu khong, khong bia trang thai "da cau hinh" khi that ra chua
		     chon tuy chon do. -->
		<div class="wpds-deploy-success-overlay" id="wpds-deploy-success-overlay">
			<div class="wpds-deploy-success-modal">
				<button type="button" class="wpds-deploy-success-close" id="wpds-deploy-success-close" aria-label="<?php esc_attr_e( 'Đóng', 'html-deploy-studio' ); ?>">
					<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
				</button>
				<div class="wpds-deploy-success-icon-wrap">
					<span class="wpds-deploy-success-confetti wpds-deploy-success-confetti-1"></span>
					<span class="wpds-deploy-success-confetti wpds-deploy-success-confetti-2"></span>
					<span class="wpds-deploy-success-confetti wpds-deploy-success-confetti-3"></span>
					<span class="wpds-deploy-success-confetti wpds-deploy-success-confetti-4"></span>
					<span class="wpds-deploy-success-confetti wpds-deploy-success-confetti-5"></span>
					<span class="wpds-deploy-success-confetti wpds-deploy-success-confetti-6"></span>
					<span class="wpds-deploy-success-confetti wpds-deploy-success-confetti-7"></span>
					<span class="wpds-deploy-success-confetti wpds-deploy-success-confetti-8"></span>
					<div class="wpds-deploy-success-icon">
						<svg viewBox="0 0 24 24" width="34" height="34" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
					</div>
				</div>
				<h2><?php esc_html_e( 'Deploy thành công!', 'html-deploy-studio' ); ?></h2>
				<p id="wpds-deploy-success-message"></p>
				<div class="wpds-deploy-success-checklist" id="wpds-deploy-success-summary" hidden>
					<div class="wpds-deploy-success-row" id="wpds-deploy-success-row-pages">
						<span class="wpds-deploy-success-row-icon"><svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg></span>
						<span class="wpds-deploy-success-row-text" id="wpds-deploy-success-pages-text"></span>
						<span class="wpds-deploy-success-row-badge" id="wpds-deploy-success-pages-badge"></span>
					</div>
					<div class="wpds-deploy-success-row" id="wpds-deploy-success-row-images">
						<span class="wpds-deploy-success-row-icon"><svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg></span>
						<span class="wpds-deploy-success-row-text" id="wpds-deploy-success-images-text"></span>
						<span class="wpds-deploy-success-row-badge" id="wpds-deploy-success-images-badge"></span>
					</div>
					<div class="wpds-deploy-success-row" id="wpds-deploy-success-row-header-footer" hidden>
						<span class="wpds-deploy-success-row-icon"><svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg></span>
						<span class="wpds-deploy-success-row-text"><?php esc_html_e( 'Header & Footer đã được cấu hình', 'html-deploy-studio' ); ?></span>
						<span class="wpds-deploy-success-row-badge wpds-deploy-success-row-badge-check"><svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg></span>
					</div>
				</div>
				<?php
				// 09-2026, theo yeu cau truc tiep kem anh mau "footer modal 2 nut cung 1 hang, Đóng 30% /
				// Xem trang vừa deploy 70%" — bo icon 'eye' o dau nut "Xem trang vừa deploy" (giu icon
				// 'external-link' o cuoi, dung y "mo o tab moi"), them icon 'x' vao nut "Đóng". Ty le
				// 30/70 dat qua CSS (flex:0 0 30% cho Đóng, flex:1 cho Xem trang), xem admin.css. */
				?>
				<div class="wpds-deploy-success-actions">
					<button type="button" class="wpds-import-help-btn" id="wpds-deploy-success-ok-btn"><?php self::render_icon( 'x', 14 ); ?> <?php esc_html_e( 'Đóng', 'html-deploy-studio' ); ?></button>
					<a href="#" id="wpds-deploy-success-view-btn" class="wpds-import-submit-btn" target="_blank" rel="noopener" style="display:none;">
						<?php esc_html_e( 'Xem trang vừa deploy', 'html-deploy-studio' ); ?>
						<?php self::render_icon( 'external-link', 13 ); ?>
					</a>
				</div>
			</div>
		</div>

		<!-- Overlay "Đang triển khai..." — hien ngay khi form Buoc 6 nop that (xem
		     assets/js/wpds-deploy-wizard.js), che man hinh trong luc cho server xu ly xong 1 POST
		     dong bo (khong AJAX/khong doi kien truc nop form da co) roi redirect. Thanh tien trinh
		     la THANH DANG (indeterminate, JS cho chay toi ~90% roi dung cho, khong bao gio tu bao
		     100%) vi day la 1 POST thuong, server KHONG co co che bao % that su tung buoc — the hien
		     "dang xu ly, chua biet chinh xac con bao lau" trung thuc hon la bia 1 con so gia. -->
		<div class="wpds-deploy-progress-overlay" id="wpds-deploy-progress-overlay">
			<div class="wpds-deploy-progress-modal">
				<div class="wpds-deploy-progress-spinner" aria-hidden="true"></div>
				<h2><?php esc_html_e( 'Đang triển khai website...', 'html-deploy-studio' ); ?></h2>
				<p><?php esc_html_e( 'Vui lòng đợi trong giây lát, đừng đóng hoặc tải lại trang này.', 'html-deploy-studio' ); ?></p>
				<div class="wpds-deploy-progress-bar-track">
					<div class="wpds-deploy-progress-bar-fill" id="wpds-deploy-progress-bar-fill"></div>
				</div>
				<div class="wpds-deploy-progress-percent" id="wpds-deploy-progress-percent">0%</div>
			</div>
		</div>
		<?php
		// admin-import-html.js (handle 'wpds-wizard', footer, chi enqueue tren man nay) doc bien nay.
		if ( $deploy_success ) {
			wp_add_inline_script( 'wpds-wizard', 'window.wpdsDeploySuccess = ' . wp_json_encode( $deploy_success ) . ';', 'before' );
		}
	}

	/** Tong dung luong (byte) 1 thu muc — dung cho khoi "Thông tin dự án" o buoc Phan tich (kich thuoc that cua $import['extract_dir'], khong bia). Ban sao rieng cua Project_Grouper::dir_size() — 2 class khong lien quan, khong muon phu thuoc cheo chi vi 1 ham tien ich noi bo. */
	private static function dir_size( $dir ) {
		if ( ! $dir || ! is_dir( $dir ) ) {
			return 0;
		}
		$total = 0;
		$items = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $dir, \RecursiveDirectoryIterator::SKIP_DOTS ) );
		foreach ( $items as $item ) {
			if ( $item->isFile() ) {
				$total += $item->getSize();
			}
		}
		return $total;
	}

	public static function render_deploy_history() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		self::notice();

		// Doc bo loc tu $_GET (08-2026, redesign theo mockup khach hang gui) — GET (khong phai POST)
		// de link co the bookmark/chia se kem san bo loc. Thay cho Logs_Table/WP_List_Table cu (chi
		// hien dung 50 dong dau, KHONG loc/tim/phan trang gi ca — xem DB::query_history() moi).
		$wpds_search    = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- chi loc du lieu de hien thi, khong ghi gi.
		$wpds_status    = isset( $_GET['deploy_status'] ) ? sanitize_key( wp_unslash( $_GET['deploy_status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$wpds_date_from = isset( $_GET['date_from'] ) ? sanitize_text_field( wp_unslash( $_GET['date_from'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$wpds_date_to   = isset( $_GET['date_to'] ) ? sanitize_text_field( wp_unslash( $_GET['date_to'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$wpds_per_page  = isset( $_GET['per_page'] ) ? max( 1, min( 100, (int) $_GET['per_page'] ) ) : 10; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$wpds_paged     = isset( $_GET['paged'] ) ? max( 1, (int) $_GET['paged'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$wpds_result = DB::query_history( array(
			'search'    => $wpds_search,
			'status'    => $wpds_status,
			'date_from' => $wpds_date_from,
			'date_to'   => $wpds_date_to,
			'per_page'  => $wpds_per_page,
			'paged'     => $wpds_paged,
		) );
		$wpds_total       = (int) $wpds_result['total'];
		$wpds_total_pages = max( 1, (int) ceil( $wpds_total / $wpds_per_page ) );

		$wpds_stat_total   = DB::count_all();
		$wpds_stat_success = DB::count_by_status( 'success' );
		$wpds_stat_pending = DB::count_by_status( 'pending' );
		$wpds_stat_failed  = DB::count_by_status( 'failed' );
		$wpds_avg_ms       = DB::avg_duration_ms( $wpds_stat_total > 0 ? $wpds_stat_total : 50 );

		// $wpds_filter_args: bo loc hien tai o dang mang (KHONG dung thang $_GET tho — chi lay dung
		// cac key minh biet, da qua sanitize o tren) — dung lam nen cho add_query_arg() o nut "Xuất
		// Excel"/phan trang, tranh 1 tham so la ($_GET du thua/khong mong muon) bi mang theo.
		$wpds_filter_args = array_filter( array(
			's'             => $wpds_search,
			'deploy_status' => $wpds_status,
			'date_from'     => $wpds_date_from,
			'date_to'       => $wpds_date_to,
			'per_page'      => $wpds_per_page !== 10 ? $wpds_per_page : '',
		), function ( $v ) { return $v !== '' && $v !== 0; } );
		$wpds_base_url = admin_url( 'admin.php?page=wpds-history' );

		// "Dự án hiện tại"/"Tìm kiếm / lệnh nhanh" (Top Bar) — Deploy History luc dau CHI an rieng 2
		// muc nay o dung trang nay (man liet ke lich su deploy CUA MOI project gop chung, khong gan
		// voi 1 "project dang xem" nao), roi theo yeu cau truc tiep tiep theo ("đã [gỡ] thì các trang
		// còn lại bỏ hết nha") ca 2 muc DA BO HOAN TOAN KHOI TAT CA trang trong Workspace_Shell::
		// render_open() — khong con tham so bat/tat rieng tung trang nua, goi don gian nhu moi trang
		// khac.
		Workspace_Shell::render_open( 'wpds-history' );
		?>
			<?php
			// 08-2026, theo yeu cau truc tiep "Làm header trang... giống như trang Dashboard nhé" — doi
			// tu .wpds-import-header sang render_page_hero() dung chung, icon 'history' khop dung icon
			// that cua muc nav "Deploy History".
			self::render_page_hero(
				'history',
				__( 'Deploy History', 'html-deploy-studio' ),
				__( 'Theo dõi toàn bộ lịch sử deploy, trạng thái, thời gian và nhật ký từng lần triển khai.', 'html-deploy-studio' ),
				'',
				'history'
			);
			?>

			<?php
			// 08-2026, theo yeu cau truc tiep "css cái Tổng lượt deploy Thành công Đang chạy Thất bại
			// Thời gian TB... màu nền giống như trang tổng quan" — doi 5 the tu .wpds-history-stat-card
			// (nen trang phang) sang tai dung NGUYEN VEN render_dashboard_stat_card() (gradient noi bat
			// cua Dashboard) + luoi .wpds-ui-stat-grid (thay .wpds-history-stats) cho dung chuan cot deu
			// nhau. 5 mau ($color) khop 1-1 voi 5 mau cua luoi Dashboard, y nghia tuong tu: primary=tong,
			// success=thanh cong, warning=dang chay (Dashboard khong co trang thai nay), danger=that bai,
			// info=thoi gian TB.
			?>
			<div class="wpds-ui-stat-grid">
				<?php
				self::render_dashboard_stat_card( 'history', 'primary', __( 'Tổng lượt deploy', 'html-deploy-studio' ), number_format_i18n( $wpds_stat_total ) );
				self::render_dashboard_stat_card( 'check-circle', 'success', __( 'Thành công', 'html-deploy-studio' ), number_format_i18n( $wpds_stat_success ) );
				self::render_dashboard_stat_card( 'activity', 'warning', __( 'Đang chạy', 'html-deploy-studio' ), number_format_i18n( $wpds_stat_pending ) );
				self::render_dashboard_stat_card( 'x-circle', 'danger', __( 'Thất bại', 'html-deploy-studio' ), number_format_i18n( $wpds_stat_failed ) );
				self::render_dashboard_stat_card( 'clock', 'info', __( 'Thời gian TB', 'html-deploy-studio' ), $wpds_avg_ms !== null ? number_format_i18n( round( $wpds_avg_ms ) ) . ' ms' : '—' );
				?>
			</div>

			<div class="wpds-import-card wpds-history-toolbar-card">
				<form method="get" class="wpds-history-toolbar">
					<input type="hidden" name="page" value="wpds-history">
					<label class="wpds-history-search">
						<?php self::render_icon( 'search', 14 ); ?>
						<input type="search" name="s" placeholder="<?php esc_attr_e( 'Tìm kiếm theo trang, ID, người deploy...', 'html-deploy-studio' ); ?>" value="<?php echo esc_attr( $wpds_search ); ?>">
					</label>
					<select name="deploy_status">
						<option value=""><?php esc_html_e( 'Trạng thái: Tất cả', 'html-deploy-studio' ); ?></option>
						<option value="success" <?php selected( $wpds_status, 'success' ); ?>><?php esc_html_e( 'Thành công', 'html-deploy-studio' ); ?></option>
						<option value="pending" <?php selected( $wpds_status, 'pending' ); ?>><?php esc_html_e( 'Đang chạy', 'html-deploy-studio' ); ?></option>
						<option value="failed" <?php selected( $wpds_status, 'failed' ); ?>><?php esc_html_e( 'Thất bại', 'html-deploy-studio' ); ?></option>
						<option value="archived" <?php selected( $wpds_status, 'archived' ); ?>><?php esc_html_e( 'Đã lưu trữ', 'html-deploy-studio' ); ?></option>
					</select>
					<input type="date" name="date_from" value="<?php echo esc_attr( $wpds_date_from ); ?>" aria-label="<?php esc_attr_e( 'Từ ngày', 'html-deploy-studio' ); ?>">
					<input type="date" name="date_to" value="<?php echo esc_attr( $wpds_date_to ); ?>" aria-label="<?php esc_attr_e( 'Đến ngày', 'html-deploy-studio' ); ?>">
					<button type="submit" class="wpds-ui-btn wpds-ui-btn-primary"><?php esc_html_e( 'Lọc', 'html-deploy-studio' ); ?></button>
					<a class="wpds-ui-btn" href="<?php echo esc_url( $wpds_base_url ); ?>"><?php self::render_icon( 'rotate-ccw', 13 ); ?> <?php esc_html_e( 'Làm mới', 'html-deploy-studio' ); ?></a>
					<a class="wpds-ui-btn" href="<?php echo esc_url( wp_nonce_url( add_query_arg( array_merge( $wpds_filter_args, array( 'action' => 'wpds_export_history' ) ), admin_url( 'admin-post.php' ) ), 'wpds_export_history' ) ); ?>"><?php self::render_icon( 'download', 13 ); ?> <?php esc_html_e( 'Xuất Excel', 'html-deploy-studio' ); ?></a>
				</form>
			</div>

			<?php
			// <form> RIENG, KHONG boc quanh bang (08-2026, theo yeu cau truc tiep "cần thêm tính năng
			// xóa, có thể chọn hàng loạt") — moi dong bang da co san 1-2 <form> "Khôi phục"/"Xoá" don
			// le trong dropdown "⋮" (xem render_deploy_history_row()), HTML KHONG cho phep <form> long
			// nhau. Checkbox tung dong + o "Chọn tất cả" deu tro toi <form> nay qua thuoc tinh HTML5
			// form="wpds-history-bulk-form" (khong can nam long trong DOM cua no) — xem
			// assets/js/wpds-history.js.
			?>
			<form id="wpds-history-bulk-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-wpds-confirm="<?php esc_attr_e( 'Xoá vĩnh viễn các phiên bản deploy đã chọn (file trên server lẫn dòng log)? Không thể hoàn tác.', 'html-deploy-studio' ); ?>" data-wpds-confirm-title="<?php esc_attr_e( 'Xoá các phiên bản đã chọn?', 'html-deploy-studio' ); ?>" data-wpds-confirm-ok="<?php esc_attr_e( 'Xoá vĩnh viễn', 'html-deploy-studio' ); ?>" data-wpds-confirm-tone="danger">
				<input type="hidden" name="action" value="wpds_bulk_delete_history">
				<?php wp_nonce_field( 'wpds_bulk_delete_history' ); ?>
			</form>

			<div class="wpds-import-card wpds-history-table-card">
				<div class="wpds-history-bulk-bar" id="wpds-history-bulk-bar" hidden>
					<span><strong id="wpds-history-bulk-count">0</strong> <?php esc_html_e( 'mục đã chọn', 'html-deploy-studio' ); ?></span>
					<button type="submit" form="wpds-history-bulk-form" id="wpds-history-bulk-submit" class="wpds-ui-btn wpds-ui-btn-danger wpds-ui-btn-sm" disabled><?php self::render_icon( 'trash', 13 ); ?> <?php esc_html_e( 'Xoá đã chọn', 'html-deploy-studio' ); ?></button>
				</div>
				<div class="wpds-history-table-wrap">
					<table class="wpds-history-table">
						<thead>
							<tr>
								<th class="wpds-history-th-check"><input type="checkbox" id="wpds-history-select-all" form="wpds-history-bulk-form" aria-label="<?php esc_attr_e( 'Chọn tất cả', 'html-deploy-studio' ); ?>"></th>
								<th>ID</th><th><?php esc_html_e( 'Trang', 'html-deploy-studio' ); ?></th><th><?php esc_html_e( 'Chế độ', 'html-deploy-studio' ); ?></th><th>Version</th><th><?php esc_html_e( 'Trạng thái', 'html-deploy-studio' ); ?></th>
								<th><?php esc_html_e( 'Kết quả', 'html-deploy-studio' ); ?></th><th><?php esc_html_e( 'Thời gian chạy', 'html-deploy-studio' ); ?></th><th><?php esc_html_e( 'Người deploy', 'html-deploy-studio' ); ?></th><th><?php esc_html_e( 'Ngày deploy', 'html-deploy-studio' ); ?></th><th><?php esc_html_e( 'Hành động', 'html-deploy-studio' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php if ( empty( $wpds_result['items'] ) ) : ?>
								<tr><td colspan="11">
									<div class="wpds-ui-state" style="padding:var(--wpds-space-6) 0;">
										<div class="wpds-ui-state-icon" style="font-size:26px;">🔍</div>
										<p style="font-size:12.5px;color:#6b7280;margin:0;"><?php esc_html_e( 'Không tìm thấy lần deploy nào khớp bộ lọc hiện tại.', 'html-deploy-studio' ); ?></p>
									</div>
								</td></tr>
							<?php else : foreach ( $wpds_result['items'] as $wpds_row ) : self::render_deploy_history_row( $wpds_row ); endforeach; endif; ?>
						</tbody>
					</table>
				</div>

				<div class="wpds-history-pagination">
					<p class="wpds-history-pagination-summary">
						<?php
						if ( $wpds_total > 0 ) {
							$wpds_from = ( ( $wpds_paged - 1 ) * $wpds_per_page ) + 1;
							$wpds_to   = min( $wpds_total, $wpds_paged * $wpds_per_page );
							printf(
								/* translators: 1: dòng bắt đầu, 2: dòng kết thúc, 3: tổng số dòng */
								esc_html__( 'Hiển thị %1$s đến %2$s trong tổng %3$s kết quả', 'html-deploy-studio' ),
								esc_html( number_format_i18n( $wpds_from ) ),
								esc_html( number_format_i18n( $wpds_to ) ),
								esc_html( number_format_i18n( $wpds_total ) )
							);
						} else {
							esc_html_e( 'Không có kết quả nào.', 'html-deploy-studio' );
						}
						?>
					</p>
					<?php if ( $wpds_total_pages > 1 ) : ?>
						<div class="wpds-history-pagination-pages">
							<?php
							echo wp_kses_post(
								(string) paginate_links( array(
									'base'      => add_query_arg( array_merge( $wpds_filter_args, array( 'paged' => '%#%' ) ), $wpds_base_url ),
									'format'    => '',
									'current'   => $wpds_paged,
									'total'     => $wpds_total_pages,
									'prev_text' => '‹',
									'next_text' => '›',
									'mid_size'  => 1,
									'end_size'  => 1,
								) )
							);
							?>
						</div>
					<?php endif; ?>
					<form method="get" class="wpds-history-per-page">
						<?php foreach ( $wpds_filter_args as $wpds_k => $wpds_v ) : if ( $wpds_k === 'per_page' ) { continue; } ?>
							<input type="hidden" name="<?php echo esc_attr( $wpds_k ); ?>" value="<?php echo esc_attr( $wpds_v ); ?>">
						<?php endforeach; ?>
						<input type="hidden" name="page" value="wpds-history">
						<label><?php esc_html_e( 'Hiển thị', 'html-deploy-studio' ); ?>
							<select name="per_page" onchange="this.form.submit()">
								<?php foreach ( array( 10, 20, 50 ) as $wpds_pp ) : ?>
									<option value="<?php echo esc_attr( $wpds_pp ); ?>" <?php selected( $wpds_per_page, $wpds_pp ); ?>><?php echo esc_html( $wpds_pp ); ?></option>
								<?php endforeach; ?>
							</select>
							/ <?php esc_html_e( 'trang', 'html-deploy-studio' ); ?></label>
					</form>
				</div>
			</div>
		<?php
		Workspace_Shell::render_close();
	}

	/**
	 * 1 dong <tr> cua bang Deploy History moi (08-2026) — tach rieng khoi render_deploy_history() de
	 * ham do khong qua dai. $row la 1 phan tu tra ve tu DB::query_history() (co san
	 * ->resolved_post_id/->resolved_title tu JOIN, KHONG can tu doi chieu lai qua postmeta nhu
	 * Logs_Table::resolve_post_id() cu — cach cu chi hop ly khi tung dong tu goi rieng, o day 1 truy
	 * van SQL da lam san cho CA TRANG ket qua).
	 *
	 * Dung LAI nguyen ven Logs_Table::status_badge_html()/mode_badge_html()/rollback_button_html() —
	 * 3 ham static DUNG CHUNG voi Dashboard/Project Detail, khong viet lai logic rieng o day tranh
	 * lech dan theo thoi gian.
	 */
	/**
	 * URL "sửa nội dung" cho 1 trang, DUNG TU CHINH BUOC cua Deploy History (08-2026, theo yeu cau
	 * truc tiep "Trang khi click vào thì chuyển hướng đến trang sửa page trong Projects") — KHONG con
	 * tro toi get_edit_post_link() (man Edit Page goc cua WordPress) nua, cung 1 nguyen tac voi
	 * render_project_card() ("Sửa nội dung" mo thang tab Pages cua Project Detail — xem docblock o do
	 * ve ly do: kien truc "Website thật/HTML đầu" cua plugin nay quan ly noi dung qua Live Canvas
	 * chu khong phai block editor thang). ?page_id= them vao (khac render_project_card(), chi mo
	 * DUNG trang dai dien) de tab Pages TU DONG chon DUNG trang nay trong danh sach nhieu trang cua
	 * project — xem Project_Detail::selected_page_id().
	 *
	 * $post_id CO THE chua tung duoc gan project_id that (du lieu rat cu tu truoc khi co
	 * Project_Registry, hoac Project_Registry::maybe_migrate() chua kip chay) — roi ve
	 * get_edit_post_link() nhu cu trong truong hop hiem do, tranh 1 link chet hoan toan con hon.
	 */
	private static function deploy_history_page_edit_url( $post_id ) {
		$project_id = get_post_meta( $post_id, Project_Registry::META_KEY, true );
		if ( $project_id === '' ) {
			return get_edit_post_link( $post_id, 'raw' );
		}
		return add_query_arg(
			array( 'tab' => 'pages', 'page_id' => $post_id ),
			admin_url( 'admin.php?page=wpds-project-detail&project_key=' . rawurlencode( $project_id ) )
		);
	}

	private static function render_deploy_history_row( $row ) {
		// (string) ep null -> '' TRUOC khi dua vao json_decode() (08-2026, sua bug that: cot DB
		// *_json deu la LONGTEXT NULL — deploy chua co canh bao/loi thi warnings_json/errors_json la
		// NULL that su, khong phai '{}'/'[]', counts_json cung co the NULL o cac dong deploy cu/that
		// bai chua kip tinh) — tu PHP 8.1, truyen thang null vao tham so kieu string cua ham noi bo
		// (json_decode() tham so 1) la 1 E_DEPRECATED, va WP_DEBUG_DISPLAY dang bat tren site nay
		// (xem the "Bảo mật" o Settings) khien no in THANG ra giua bang, vo layout y het bug da sua o
		// 0.27.1 (Newsletter). '' la input hop le cho json_decode() (tra ve null, cac cho goi ham nay
		// deu da tu kiem tra is_array()/empty() sau do, khong can sua gi them).
		// 09-2026, theo yeu cau truc tiep "Kết quả là cái nút xem" — $wpds_counts_str (chuoi gop san
		// "images: 9, css: 2...") DA BO, thay bang popup doc THANG tu $wpds_counts (mang) ngay tai
		// diem render nut "Xem" ben duoi — khong con can bien chuoi trung gian nay.
		$wpds_counts = json_decode( (string) $row->counts_json, true );

		$wpds_user    = get_userdata( $row->author_id );
		$wpds_name    = $wpds_user ? $wpds_user->display_name : sprintf(
			/* translators: %d: ID người dùng đã bị xoá */
			__( 'Người dùng đã bị xoá (#%d)', 'html-deploy-studio' ),
			(int) $row->author_id
		);
		$wpds_initial = $wpds_name !== '' ? mb_strtoupper( mb_substr( $wpds_name, 0, 1 ) ) : '?';

		$wpds_warnings = json_decode( (string) $row->warnings_json, true );
		$wpds_errors   = json_decode( (string) $row->errors_json, true );
		$wpds_has_log  = ! empty( $wpds_warnings ) || ! empty( $wpds_errors );

		// Khôi phục/Xoá: CHỈ với bản đã từng thành công ('success'/'archived') — y het pham vi cu cua
		// Logs_Table::column_actions(), khong mo rong them (1 ban 'pending'/'failed' khong co gi de
		// khoi phuc VE, va Version_Manager::rollback() khong duoc thiet ke cho truong hop do).
		$wpds_can_manage = in_array( $row->status, array( 'success', 'archived' ), true );
		?>
		<tr>
			<td><input type="checkbox" class="wpds-history-row-check" name="deploy_ids[]" value="<?php echo intval( $row->id ); ?>" form="wpds-history-bulk-form" aria-label="<?php
				printf(
					/* translators: %d: ID dòng deploy */
					esc_attr__( 'Chọn dòng #%d', 'html-deploy-studio' ),
					intval( $row->id )
				);
			?>"></td>
			<td>#<?php echo intval( $row->id ); ?></td>
			<td>
				<?php if ( ! empty( $row->resolved_post_id ) ) : ?>
					<a href="<?php echo esc_url( self::deploy_history_page_edit_url( (int) $row->resolved_post_id ) ); ?>"><?php echo esc_html( $row->resolved_title ); ?></a>
				<?php elseif ( $row->page_key !== '' ) : ?>
					<em>
						<?php
						printf(
							/* translators: %s: page_key (định danh trang) của trang đã bị xoá */
							esc_html__( '%s (trang đã xoá)', 'html-deploy-studio' ),
							esc_html( $row->page_key )
						);
						?>
					</em>
				<?php else : ?>
					<span style="color:#8c8f94;">—</span>
				<?php endif; ?>
			</td>
			<td><?php echo wp_kses_post( Logs_Table::mode_badge_html( $row->deploy_mode ) ); ?></td>
			<td>
				<?php
				// 09-2026, theo yeu cau truc tiep kem anh chup "CỘT Version THÌ THẤY ĐẶT TÊN DÀI KHÔNG
				// NHÌN RA GÌ, ĐẶT TÊN NGẮN GỌN THÔI" — $row->version (vd "v20260906041155-ttPL") la 1
				// GIA TRI CHUC NANG THAT (Version_Manager dung DUNG chuoi nay lam TEN THU MUC that tren
				// dia de rollback — xem version_dir_paths()), KHONG duoc doi cach sinh chuoi nay (se anh
				// huong kha nang tim lai thu muc that). CHI doi NHAN HIEN THI: "v" + ID deploy (da la 1
				// dinh danh THAT, duy nhat, ngan gon — tuong ung 1-1 voi cot "ID" ben trai), gia tri THAT
				// $row->version van hien BEN DUOI dang chu nho/monospace (khong an di, chi de nho lai —
				// ai can doi chieu file that van thay du).
				?>
				<strong><?php echo esc_html( 'v' . (int) $row->id ); ?></strong>
				<br><code class="wpds-history-version-raw"><?php echo esc_html( $row->version ); ?></code>
			</td>
			<td><?php echo wp_kses_post( Logs_Table::status_badge_html( $row->status ) ); ?></td>
			<td>
				<?php
				// 09-2026, theo yeu cau truc tiep kem anh chup "Kết quả là cái nút xem, click vào sẽ
				// hiển thị popup như nút xem log" — truoc day la chuoi tho "images: 9, css: 2..." IN
				// THANG vao o, xuong dong lung tung lam CAO HAN DONG (nghi la nguyen nhan chinh gay
				// "thanh trượt" thua o cot Hành động, xem CSS .wpds-history-counts cu). Doi sang 1 nut
				// "Xem" mo popup CUNG PATTERN voi ".wpds-ui-dialog-overlay" da dung cho "Xem log" ben
				// duoi — dong (1 dong, khong xuong hang).
				?>
				<?php if ( is_array( $wpds_counts ) && ! empty( $wpds_counts ) ) : ?>
					<?php $wpds_counts_dialog_id = 'wpds-history-counts-' . intval( $row->id ); ?>
					<button type="button" class="wpds-ui-btn wpds-ui-btn-sm" data-wpds-dialog-open="<?php echo esc_attr( $wpds_counts_dialog_id ); ?>"><?php esc_html_e( 'Xem', 'html-deploy-studio' ); ?></button>
					<div class="wpds-ui-dialog-overlay" id="<?php echo esc_attr( $wpds_counts_dialog_id ); ?>" hidden>
						<?php
						$wpds_counts_dialog_label = sprintf(
							/* translators: %d: ID dòng deploy */
							__( 'Kết quả xử lý lần deploy #%d', 'html-deploy-studio' ),
							intval( $row->id )
						);
						?>
						<div class="wpds-ui-dialog" role="dialog" aria-modal="true" aria-label="<?php echo esc_attr( $wpds_counts_dialog_label ); ?>">
							<div class="wpds-ui-dialog-header">
								<strong><?php echo esc_html( $wpds_counts_dialog_label ); ?></strong>
								<button type="button" class="wpds-ui-btn wpds-ui-btn-ghost wpds-ui-btn-icon" data-wpds-dialog-close aria-label="<?php esc_attr_e( 'Đóng', 'html-deploy-studio' ); ?>"><?php self::render_icon( 'x', 16 ); ?></button>
							</div>
							<div class="wpds-ui-dialog-body">
								<ul class="wpds-history-counts-list">
									<?php foreach ( $wpds_counts as $wpds_ck => $wpds_cv ) : ?>
										<li><span><?php echo esc_html( $wpds_ck ); ?></span><strong><?php echo esc_html( intval( $wpds_cv ) ); ?></strong></li>
									<?php endforeach; ?>
								</ul>
							</div>
						</div>
					</div>
				<?php else : ?>
					<span class="wpds-ui-btn wpds-ui-btn-sm" style="opacity:.4;pointer-events:none;"><?php esc_html_e( 'Xem', 'html-deploy-studio' ); ?></span>
				<?php endif; ?>
			</td>
			<td><?php echo esc_html( number_format_i18n( $row->duration_ms ) ); ?> ms</td>
			<td class="wpds-history-author"><span class="wpds-history-avatar"><?php echo esc_html( $wpds_initial ); ?></span> <?php echo esc_html( $wpds_name ); ?></td>
			<td><?php echo esc_html( mysql2date( 'd/m/Y H:i', $row->created_at ) ); ?></td>
			<td>
				<div class="wpds-history-row-actions">
					<?php if ( $wpds_has_log ) : ?>
						<?php $wpds_log_dialog_id = 'wpds-history-log-' . intval( $row->id ); ?>
						<button type="button" class="wpds-ui-btn wpds-ui-btn-sm" data-wpds-dialog-open="<?php echo esc_attr( $wpds_log_dialog_id ); ?>"><?php esc_html_e( 'Xem log', 'html-deploy-studio' ); ?></button>
						<div class="wpds-ui-dialog-overlay" id="<?php echo esc_attr( $wpds_log_dialog_id ); ?>" hidden>
							<?php
							$wpds_log_dialog_label = sprintf(
								/* translators: %d: ID dòng deploy */
								__( 'Log lần deploy #%d', 'html-deploy-studio' ),
								intval( $row->id )
							);
							?>
							<div class="wpds-ui-dialog wpds-history-log-dialog" role="dialog" aria-modal="true" aria-label="<?php echo esc_attr( $wpds_log_dialog_label ); ?>">
								<div class="wpds-ui-dialog-header">
									<strong><?php echo esc_html( $wpds_log_dialog_label ); ?></strong>
									<button type="button" class="wpds-ui-btn wpds-ui-btn-ghost wpds-ui-btn-icon" data-wpds-dialog-close aria-label="<?php esc_attr_e( 'Đóng', 'html-deploy-studio' ); ?>"><?php self::render_icon( 'x', 16 ); ?></button>
								</div>
								<div class="wpds-ui-dialog-body wpds-history-log-body">
									<?php if ( ! empty( $wpds_errors ) ) : ?>
										<p><strong><?php esc_html_e( 'Lỗi:', 'html-deploy-studio' ); ?></strong></p>
										<ul><?php foreach ( (array) $wpds_errors as $wpds_e ) : ?><li><?php echo esc_html( $wpds_e ); ?></li><?php endforeach; ?></ul>
									<?php endif; ?>
									<?php if ( ! empty( $wpds_warnings ) ) : ?>
										<p><strong><?php esc_html_e( 'Cảnh báo:', 'html-deploy-studio' ); ?></strong></p>
										<ul><?php foreach ( (array) $wpds_warnings as $wpds_w ) : ?><li><?php echo esc_html( $wpds_w ); ?></li><?php endforeach; ?></ul>
									<?php endif; ?>
								</div>
							</div>
						</div>
					<?php else : ?>
						<span class="wpds-ui-btn wpds-ui-btn-sm" style="opacity:.4;pointer-events:none;"><?php esc_html_e( 'Xem log', 'html-deploy-studio' ); ?></span>
					<?php endif; ?>
					<?php if ( $wpds_can_manage ) : ?>
						<div class="wpds-ui-dropdown">
							<button type="button" class="wpds-ui-btn wpds-ui-btn-icon wpds-ui-btn-sm" data-wpds-dropdown-trigger aria-label="<?php esc_attr_e( 'Thao tác khác', 'html-deploy-studio' ); ?>"><?php self::render_icon( 'more-vertical', 15 ); ?></button>
							<div class="wpds-ui-dropdown-menu" hidden>
								<?php echo wp_kses( Logs_Table::rollback_button_html( $row, (int) $row->resolved_post_id ), Html_Allowlist::tags() ); ?>
								<?php if ( ! empty( $row->resolved_post_id ) ) : ?>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-wpds-confirm="<?php esc_attr_e( 'Xoá vĩnh viễn phiên bản deploy này (file trên server lẫn dòng log)? Không thể hoàn tác.', 'html-deploy-studio' ); ?>" data-wpds-confirm-title="<?php esc_attr_e( 'Xoá phiên bản deploy?', 'html-deploy-studio' ); ?>" data-wpds-confirm-ok="<?php esc_attr_e( 'Xoá vĩnh viễn', 'html-deploy-studio' ); ?>" data-wpds-confirm-tone="danger">
										<input type="hidden" name="action" value="wpds_delete_version">
										<input type="hidden" name="deploy_id" value="<?php echo intval( $row->id ); ?>">
										<?php wp_nonce_field( 'wpds_delete_version' ); ?>
										<button type="submit" class="wpds-ui-dropdown-item button-link-delete"><?php self::render_icon( 'trash', 14 ); ?> <?php esc_html_e( 'Xoá', 'html-deploy-studio' ); ?></button>
									</form>
								<?php endif; ?>
							</div>
						</div>
					<?php endif; ?>
				</div>
			</td>
		</tr>
		<?php
	}

	/**
	 * "Settings" ban moi (08-2026, theo yeu cau truc tiep "Thêm lại mục setting nhé, nhưng mà hiển
	 * thị đơn giản thôi, chứ không hiển thị nhiều như trước kia") — CHI 4 the, khong phai 8 tab nhu
	 * ban cu (Tổng quan/Shortcode/Tính năng/Tự động hoá/Backup/Nâng cao/Nhật ký) da bi xoa hoan toan
	 * 09-2026. Danh sach 4 the — moi the mot card ".wpds-import-card" quen thuoc, xep 2 cot
	 * ".wpds-settings-grid" tren man rong, gon 1 cot tren man hep:
	 *  1) Sao lưu phiên bản: sua duoc version_retention (Version_Manager da doc option nay tu truoc,
	 *     chi thieu UI — xem Plugin::handle_save_settings_submit()).
	 *  2) Người đăng ký Newsletter: doc Newsletter_Store (du lieu VAN duoc ghi ngam tu khi trang
	 *     Settings cu bi xoa, chi khong co cho xem lai) + nut Copy tat ca email.
	 *  3) File tạm nhập: don thu muc uploads/html-deploy-studio/imports/ khong tu don tu truoc gio —
	 *     xem Plugin::handle_cleanup_imports_submit() (co doi chieu an toan voi phien dang mo).
	 *  4) Tài liệu hướng dẫn (08-2026, thay the "Khuyến nghị" tinh da bo + "Bảo mật" da bo theo yeu cau
	 *     truc tiep "bỏ cái bảo mật đi nhé"): 1 o nhap LINK tai lieu huong dan (option 'wpds_docs_url',
	 *     don gian hoa lai tu ban dau la upload file .html — theo yeu cau truc tiep "chỉ là cái nút xem
	 *     tài liệu hướng dẫn thôi, tôi chèn link tài liệu sau á") — xem
	 *     Plugin::handle_save_docs_url_submit().
	 */
	public static function render_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		self::notice();

		// 08-2026, theo yeu cau truc tiep "Làm header trang... giống như trang Dashboard nhé" — KHONG
		// con truyen 'title' cho render_open() (se ve <h1> pattern chung cua shell) nua, tu render
		// render_page_hero() rieng NGAY DUOI de co dung gradient hero nhu Dashboard.
		Workspace_Shell::render_open( 'wpds-settings' );
		?>
			<?php
			// 09-2026, theo yeu cau truc tiep kem anh mau redesign trang Cài đặt hệ thống — the trang
			// thai nho o goc phai hero ("Hệ thống ổn định / Sẵn sàng hoạt động"), dung tham so
			// $right_html co san cua render_page_hero() (truoc gio CHUA trang nao trong plugin dung
			// toi). Cung 1 CHI BAO TINH nhu badge "Hệ thống hoạt động tốt" o section "Thông tin hệ
			// thống" ben duoi (khong co health-check that, chi la 1 dong trang thai), KHONG bia so lieu.
			ob_start();
			?>
			<div class="wpds-settings-hero-status">
				<span class="wpds-settings-hero-status-icon"><?php self::render_icon( 'zap', 16 ); ?></span>
				<span class="wpds-settings-hero-status-text">
					<strong><?php esc_html_e( 'Hệ thống ổn định', 'html-deploy-studio' ); ?></strong>
					<span><span class="wpds-settings-hero-status-dot"></span> <?php esc_html_e( 'Sẵn sàng hoạt động', 'html-deploy-studio' ); ?></span>
				</span>
			</div>
			<?php
			$wpds_settings_hero_status = ob_get_clean();
			self::render_page_hero(
				'settings',
				__( 'Cài đặt hệ thống', 'html-deploy-studio' ),
				__( 'Cấu hình và tuỳ chỉnh các thiết lập cho HTML Deploy Studio.', 'html-deploy-studio' ),
				$wpds_settings_hero_status,
				'settings'
			);
			?>

			<div class="wpds-settings-grid">
				<div class="wpds-import-card wpds-settings-card">
					<div class="wpds-import-card-title"><span class="wpds-settings-icon-badge wpds-settings-icon-badge-indigo"><?php self::render_icon( 'cloud-download', 20 ); ?></span> <?php esc_html_e( 'Sao lưu phiên bản', 'html-deploy-studio' ); ?> <span class="wpds-settings-status-badge wpds-settings-status-badge-green"><?php esc_html_e( 'Khuyến dùng', 'html-deploy-studio' ); ?></span></div>
					<?php
				// 09-2026, theo phan hoi truc tiep kem anh chup (khoanh do) "sửa lại các nội dung giống
				// như ảnh" — rut ngan lai DUNG theo van ban trong anh mau tham chieu (bo cum "(phiên
				// bản đang hiển thị luôn được giữ, bất kể số này)" — chi la wording, KHONG doi logic:
				// Version_Manager van giu dung hanh vi cu, cau chu ngan gon hon giup 4 the deu chieu
				// cao hon, dung tinh than "gọn" cua spec.
				?>
				<p class="description"><?php esc_html_e( 'Tự động lưu lại phiên bản hiện tại trước khi bạn deploy. Giúp dễ dàng khôi phục nếu có sự cố xảy ra — mỗi trang giữ lại số bản gần nhất theo lựa chọn dưới đây.', 'html-deploy-studio' ); ?></p>
					<?php
					// 09-2026, theo phan hoi truc tiep kem anh chup (khoanh do) "css thiết kế lại cho
					// giống như ảnh mẫu" — anh mau tham chieu KHONG co minh hoa may+khoa lon o day, thay
					// vao do la 1 O NHAP CHUYEN NGHIEP HON (icon trong o + nut tang/giam). Bo han minh
					// hoa <svg> cu, thay bang input-group moi ben duoi.
					?>
					<?php
				// 09-2026, theo phan hoi truc tiep kem anh chup (khoanh do) "Nút lưu thay đổi xuống
				// dưới ngang hàng các nút" — form nay THIEU class "wpds-settings-card-action" (co
				// san margin-top:auto, da dung cho 3 nut/form hanh dong cuoi cung cua 3 the con lai —
				// xem admin.css) nen khong duoc day xuong DAY the khi 4 the duoc keo cao bang nhau
				// (align-items:stretch), khien nut "Lưu thay đổi" nam LECH cao hon 3 nut kia.
				?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wpds-settings-form wpds-settings-card-action">
						<input type="hidden" name="action" value="wpds_save_settings">
						<?php wp_nonce_field( 'wpds_save_settings' ); ?>
						<label class="wpds-settings-field">
							<span><?php esc_html_e( 'Số phiên bản lưu / trang', 'html-deploy-studio' ); ?></span>
							<span class="wpds-settings-stepper" data-wpds-stepper>
								<span class="wpds-settings-stepper-icon"><?php self::render_icon( 'database', 15 ); ?></span>
								<input type="number" name="version_retention" min="1" max="50" value="<?php echo esc_attr( Version_Manager::retention_count() ); ?>">
								<span class="wpds-settings-stepper-arrows">
									<button type="button" class="wpds-settings-stepper-btn" data-wpds-stepper-up aria-label="<?php esc_attr_e( 'Tăng', 'html-deploy-studio' ); ?>"><?php self::render_icon( 'chevron-up', 12 ); ?></button>
									<button type="button" class="wpds-settings-stepper-btn" data-wpds-stepper-down aria-label="<?php esc_attr_e( 'Giảm', 'html-deploy-studio' ); ?>"><?php self::render_icon( 'chevron-down', 12 ); ?></button>
								</span>
							</span>
						</label>
						<?php
						// 08-2026, theo yeu cau truc tiep (kem anh mau) — 1 dong nhac lai gia tri dang cau
						// hinh ngay duoi o nhap, dung LAI DUNG Version_Manager::retention_count() (khong bia
						// so rieng) — cap nhat dung theo gia tri THAT sau moi lan luu (trang reload qua PRG).
						?>
						<p class="description">
							<?php
							printf(
								/* translators: %d: số phiên bản lưu tối đa cho mỗi dự án */
								esc_html__( 'Lưu tối đa %d phiên bản cho mỗi dự án.', 'html-deploy-studio' ),
								(int) Version_Manager::retention_count()
							);
							?>
						</p>
						<button type="submit" class="wpds-ui-btn wpds-ui-btn-primary wpds-settings-btn-block"><?php self::render_icon( 'save', 14 ); ?> <?php esc_html_e( 'Lưu thay đổi', 'html-deploy-studio' ); ?></button>
					</form>
				</div>

				<?php
				$wpds_subs       = Newsletter_Store::get_all();
				$wpds_subs_count = Newsletter_Store::count();
				$wpds_subs_text  = implode( "\n", array_map( function ( $s ) { return $s->email; }, $wpds_subs ) );
				?>
				<?php
				// 08-2026, theo yeu cau truc tiep (kem anh mau) — the doi thanh "Newsletter" (ngan hon, truoc
				// la "Người đăng ký Newsletter"), luon o TRANG THAI GON co dinh (illustration + 1 dong tom
				// tat, khong con nhanh 1 danh sach dai in thang ra giua the — the co the cao gap nhieu lan
				// cac the khac neu co hang tram nguoi dang ky, pha vo "chiều cao tương đối đồng đều" giua 4
				// the). Danh sach day du + nut Copy chuyen het vao 1 modal (".wpds-ui-dialog-overlay", cung
				// pattern voi "Xem log" o Deploy History), mo bang nut "Xem danh sách".
				$wpds_subs_dialog_id = 'wpds-settings-subs-dialog';
				?>
				<div class="wpds-import-card wpds-settings-card">
					<div class="wpds-import-card-title">
						<span class="wpds-settings-icon-badge wpds-settings-icon-badge-blue"><?php self::render_icon( 'mail', 20 ); ?></span> <?php esc_html_e( 'Newsletter', 'html-deploy-studio' ); ?>
						<span class="wpds-settings-count-badge" style="margin-left:auto;">
						<?php
						/* translators: %d: number of newsletter subscriber emails collected. */
						echo esc_html( sprintf( _n( '%d email', '%d email', $wpds_subs_count, 'html-deploy-studio' ), $wpds_subs_count ) );
						?>
						</span>
					</div>
					<p class="description"><?php esc_html_e( 'Danh sách email thu được từ khối "Chèn Newsletter" trên các trang đã deploy (tối đa 500 dòng gần nhất).', 'html-deploy-studio' ); ?></p>
					<?php
					// 09-2026, theo phan hoi truc tiep kem anh chup (khoanh do) "chưa giống mẫu đã gửi" —
					// anh mau tham chieu co THEM cac cham "confetti" nho toa rong quanh phong bi (khong
					// chi 1 minh phong bi tren nen trang nhu ban truoc), dung ky thuat da dung cho icon
					// thanh cong o popup "Deploy thành công" (xem .wpds-deploy-success-confetti).
					?>
					<?php
					// 09-2026, theo phan hoi truc tiep kem anh chup (khoanh do) "icon Newsletter vào
					// giữa" — boc icon+confetti trong 1 khung CO KICH THUOC CO DINH 64×64 (khop dung
					// kich thuoc <svg>) rieng lam moc position:relative cho cham confetti, thay vi ca
					// container RONG BANG THE (truoc do "50%" cua cham confetti tinh theo be rong
					// CONTAINER, khien cham lech xa icon that su khi container rong hon icon nhieu) —
					// khung 64×64 nay duoc .wpds-settings-illustration (flex + justify-content:center)
					// tu can giua, dam bao icon+cham LUON nam dung giua the du chieu rong the la bao
					// nhieu.
					?>
					<div class="wpds-settings-illustration wpds-settings-illustration-violet" aria-hidden="true">
						<div class="wpds-settings-illustration-with-confetti">
							<span class="wpds-settings-confetti wpds-settings-confetti-1"></span>
							<span class="wpds-settings-confetti wpds-settings-confetti-2"></span>
							<span class="wpds-settings-confetti wpds-settings-confetti-3"></span>
							<span class="wpds-settings-confetti wpds-settings-confetti-4"></span>
							<svg viewBox="0 0 64 64" width="64" height="64" fill="none">
								<rect x="8" y="18" width="48" height="34" rx="4" fill="currentColor" opacity=".85"/>
								<path d="m8 20 24 17 24-17" stroke="#fff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
								<circle cx="49" cy="17" r="9" fill="#ef4444"/>
								<path d="M45 17h8M49 13v8" stroke="#fff" stroke-width="2.2" stroke-linecap="round"/>
							</svg>
						</div>
					</div>
					<p class="wpds-settings-empty-text">
						<?php if ( empty( $wpds_subs ) ) : ?>
							<?php esc_html_e( 'Chưa có ai đăng ký.', 'html-deploy-studio' ); ?>
						<?php else : ?>
							<?php
							printf(
								/* translators: %d: số người đã đăng ký nhận Newsletter */
								esc_html__( '%d người đã đăng ký.', 'html-deploy-studio' ),
								(int) $wpds_subs_count
							);
							?>
						<?php endif; ?>
					</p>
					<button type="button" class="wpds-ui-btn wpds-settings-btn-block wpds-settings-btn-outline-blue wpds-settings-card-action" data-wpds-dialog-open="<?php echo esc_attr( $wpds_subs_dialog_id ); ?>"><?php self::render_icon( 'eye', 12 ); ?> <?php esc_html_e( 'Xem danh sách', 'html-deploy-studio' ); ?></button>
					<div class="wpds-ui-dialog-overlay" id="<?php echo esc_attr( $wpds_subs_dialog_id ); ?>" hidden>
						<div class="wpds-ui-dialog" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Người đăng ký Newsletter', 'html-deploy-studio' ); ?>">
							<div class="wpds-ui-dialog-header">
								<strong><?php esc_html_e( 'Người đăng ký Newsletter', 'html-deploy-studio' ); ?></strong>
								<button type="button" class="wpds-ui-btn wpds-ui-btn-ghost wpds-ui-btn-icon" data-wpds-dialog-close aria-label="<?php esc_attr_e( 'Đóng', 'html-deploy-studio' ); ?>"><?php self::render_icon( 'x', 16 ); ?></button>
							</div>
							<div class="wpds-ui-dialog-body">
								<?php if ( empty( $wpds_subs ) ) : ?>
									<p class="wpds-settings-empty-text"><?php esc_html_e( 'Chưa có ai đăng ký.', 'html-deploy-studio' ); ?></p>
								<?php else : ?>
									<textarea id="wpds-settings-subs-text" class="screen-reader-text"><?php echo esc_textarea( $wpds_subs_text ); ?></textarea>
									<button type="button" class="wpds-ui-btn wpds-ui-btn-ghost wpds-settings-btn-block" data-wpds-copy-target="#wpds-settings-subs-text"><?php self::render_icon( 'copy', 14 ); ?> <?php esc_html_e( 'Copy tất cả email', 'html-deploy-studio' ); ?></button>
									<ul class="wpds-settings-subs-list">
										<?php foreach ( array_slice( $wpds_subs, 0, 50 ) as $wpds_sub ) : ?>
											<li>
												<span class="wpds-settings-subs-email"><?php echo esc_html( $wpds_sub->email ); ?></span>
												<span class="wpds-settings-subs-date"><?php echo esc_html( mysql2date( 'd/m/Y H:i', $wpds_sub->subscribed_at ) ); ?></span>
											</li>
										<?php endforeach; ?>
									</ul>
									<?php if ( count( $wpds_subs ) > 50 ) : ?>
										<p class="description">
											<?php
											printf(
												/* translators: %d: số người đăng ký còn lại chưa hiện trong danh sách */
												esc_html__( '…và %d người khác — dùng nút Copy ở trên để lấy đủ danh sách.', 'html-deploy-studio' ),
												count( $wpds_subs ) - 50
											);
											?>
										</p>
									<?php endif; ?>
								<?php endif; ?>
							</div>
						</div>
					</div>
				</div>

				<?php
				// The "Bảo mật" (canh bao WP_DEBUG_DISPLAY) DA BO 08-2026 — theo yeu cau truc tiep "bỏ cái
				// bảo mật đi nhé". CSS ".wpds-settings-warning"/".wpds-settings-ok" (khung canh bao mau
				// vang/xanh) khong con noi nao dung nua — ".wpds-settings-ok" TUNG duoc tai dung tiep cho
				// the "Tài liệu hướng dẫn" (ban upload file), nhung ban don gian hoa lai (link-based) sau
				// do khong con dung nua, da xoa cung luc (xem admin.css).
				?>
				<?php
				$wpds_imports_dir = trailingslashit( wp_upload_dir()['basedir'] ) . 'html-deploy-studio/imports';
				$wpds_imports_size = self::dir_size( $wpds_imports_dir );
				?>
				<div class="wpds-import-card wpds-settings-card">
					<div class="wpds-import-card-title"><span class="wpds-settings-icon-badge wpds-settings-icon-badge-emerald"><?php self::render_icon( 'trash', 20 ); ?></span> <?php esc_html_e( 'File tạm nhập', 'html-deploy-studio' ); ?> <span class="wpds-settings-status-badge wpds-settings-status-badge-green"><?php esc_html_e( 'An toàn', 'html-deploy-studio' ); ?></span></div>
					<?php
				// 09-2026, theo phan hoi truc tiep kem anh chup (khoanh do) "sửa lại các nội dung giống
				// như ảnh" — rut ngan lai DUNG theo van ban trong anh mau tham chieu (bo cum "đang mở
				// dở (chưa deploy/huỷ)"/"an toàn khi dọn" — chi la wording, KHONG doi logic:
				// handle_cleanup_imports_submit() van giu dung hanh vi cu, cau chu ngan gon hon.
				?>
				<p class="description"><?php esc_html_e( 'Mỗi lần tải file .html/.zip lên để phân tích, hệ thống tạo 1 thư mục tạm — không tự dọn sau đó, tích luỹ dần theo thời gian. Thư mục của các phiên Deploy Wizard luôn được giữ lại.', 'html-deploy-studio' ); ?></p>
					<?php
				// 09-2026, theo yeu cau truc tiep kem anh mau — "mini information panel" (icon + nen
				// pastel) thay vi 2 dong chu tho nhu truoc. KHONG them thanh progress-bar % nhu anh mau
				// co the goi y: dung luong nay khong co 1 "quota/gioi han toi da" that su nao trong
				// plugin de so sanh lam mau so, bia % se vi pham "không hard-code dữ liệu động" — chi
				// giu dung 1 con so THAT (dung luong hien tai) trong 1 khung dep hon.
				?>
				<div class="wpds-settings-imports-size">
					<span class="wpds-settings-imports-size-icon"><?php self::render_icon( 'hard-drive', 18 ); ?></span>
					<span class="wpds-settings-imports-size-body">
						<span class="wpds-settings-imports-size-label"><?php esc_html_e( 'Dung lượng chiếm', 'html-deploy-studio' ); ?></span>
						<strong><?php echo esc_html( size_format( $wpds_imports_size ) ); ?></strong>
					</span>
				</div>
					<?php
					// 08-2026, theo yeu cau truc tiep (kem anh mau) — them 1 dong mo ta ngan + nut LUON hien
					// (truoc do CHI hien khi $wpds_imports_size > 0). Nut van an toan khi bam luc dung luong
					// =0: handle_cleanup_imports_submit() da tu xu ly gracefully (bao "Không có file tạm nào
					// để dọn" qua notice, khong loi gi) — bo dieu kien an/hien cho chieu cao 4 the deu nhau.
					?>
					<p class="description"><?php esc_html_e( 'Dọn dẹp để giải phóng dung lượng.', 'html-deploy-studio' ); ?></p>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wpds-settings-card-action" data-wpds-confirm="<?php esc_attr_e( 'Chỉ xoá các thư mục KHÔNG thuộc phiên Deploy Wizard nào đang mở — an toàn, không ảnh hưởng trang đã deploy.', 'html-deploy-studio' ); ?>" data-wpds-confirm-title="<?php esc_attr_e( 'Dọn file tạm nhập?', 'html-deploy-studio' ); ?>" data-wpds-confirm-ok="<?php esc_attr_e( 'Dọn dẹp ngay', 'html-deploy-studio' ); ?>" data-wpds-confirm-tone="warning">
						<input type="hidden" name="action" value="wpds_cleanup_imports">
						<?php wp_nonce_field( 'wpds_cleanup_imports' ); ?>
						<button type="submit" class="wpds-ui-btn wpds-settings-btn-block wpds-settings-btn-outline-green"><?php self::render_icon( 'trash', 12 ); ?> <?php esc_html_e( 'Dọn dẹp ngay', 'html-deploy-studio' ); ?></button>
					</form>
				</div>

				<?php
				// "Khuyến nghị" (thẻ tĩnh, chỉ nhắc lại đúng nội dung 4 thẻ chức năng thật ở trên, không
				// tự làm gì) ĐÃ BỎ 08-2026 — theo yêu cầu trực tiếp "xem chức năng nào thật sự không cần
				// thiết thì bỏ nha". Thay bằng thẻ "Tài liệu hướng dẫn" (chức năng THẬT — xem ghi chú
				// trong PHP ngay dưới).
				?>
				<?php
				// "Tài liệu hướng dẫn" — 09-2026, theo yeu cau truc tiep (kem anh mau) "redesign TOÀN BỘ
				// TRANG Cài đặt hệ thống": BO HAN o nhap link + nut "Lưu link" ("KHÔNG cho người dùng nhập
				// URL thủ công nữa"), thay bang danh sach 3 muc TINH (mo ta noi dung tai lieu, khong phai
				// 3 link rieng biet — chi co DUY NHAT 1 URL that $wpds_docs_url) + 1 nut chinh mo dung URL
				// do. LUU Y quan trong: day CUNG LA giao dien DUY NHAT tung co de cau hinh 'wpds_docs_url'
				// — sau thay doi nay, option chi con doc duoc (khong con noi nao trong UI ghi duoc gia tri
				// moi). URL van lay THANG tu get_option() hien co, khong hard-code link nao.
				$wpds_docs_url = get_option( 'wpds_docs_url', '' );
				?>
				<div class="wpds-import-card wpds-settings-card">
					<div class="wpds-import-card-title"><span class="wpds-settings-icon-badge wpds-settings-icon-badge-orange"><?php self::render_icon( 'book-open', 20 ); ?></span> <?php esc_html_e( 'Tài liệu hướng dẫn', 'html-deploy-studio' ); ?> <span class="wpds-settings-status-badge wpds-settings-status-badge-orange"><?php esc_html_e( 'Mới cập nhật', 'html-deploy-studio' ); ?></span></div>
					<p class="description"><?php esc_html_e( 'Tham khảo tài liệu hướng dẫn sử dụng HTML Deploy Studio để cấu hình và khai thác hiệu quả.', 'html-deploy-studio' ); ?></p>
					<ul class="wpds-settings-docs-list">
						<li>
							<span class="wpds-settings-docs-list-icon"><?php self::render_icon( 'file-text', 15 ); ?></span>
							<span>
								<span class="wpds-settings-docs-list-title"><?php esc_html_e( 'Hướng dẫn sử dụng', 'html-deploy-studio' ); ?></span>
								<span class="wpds-settings-docs-list-desc"><?php esc_html_e( 'Hướng dẫn chi tiết các tính năng', 'html-deploy-studio' ); ?></span>
							</span>
						</li>
						<li>
							<span class="wpds-settings-docs-list-icon"><?php self::render_icon( 'settings', 15 ); ?></span>
							<span>
								<span class="wpds-settings-docs-list-title"><?php esc_html_e( 'Cấu hình & thiết lập', 'html-deploy-studio' ); ?></span>
								<span class="wpds-settings-docs-list-desc"><?php esc_html_e( 'Thiết lập hệ thống và tuỳ chỉnh', 'html-deploy-studio' ); ?></span>
							</span>
						</li>
						<li>
							<span class="wpds-settings-docs-list-icon"><?php self::render_icon( 'bulb', 15 ); ?></span>
							<span>
								<span class="wpds-settings-docs-list-title"><?php esc_html_e( 'Mẹo & Best Practices', 'html-deploy-studio' ); ?></span>
								<span class="wpds-settings-docs-list-desc"><?php esc_html_e( 'Mẹo hay giúp tối ưu hiệu quả', 'html-deploy-studio' ); ?></span>
							</span>
						</li>
					</ul>
					<?php if ( $wpds_docs_url !== '' ) : ?>
						<a class="wpds-ui-btn wpds-settings-btn-block wpds-settings-btn-primary-orange wpds-settings-card-action" href="<?php echo esc_url( $wpds_docs_url ); ?>" target="_blank" rel="noopener noreferrer"><?php self::render_icon( 'book-open', 14 ); ?> <?php esc_html_e( 'Xem tài liệu hướng dẫn', 'html-deploy-studio' ); ?> <?php self::render_icon( 'external-link', 12 ); ?></a>
					<?php else : ?>
						<p class="wpds-settings-empty-text wpds-settings-card-action"><?php esc_html_e( 'Chưa có tài liệu hướng dẫn.', 'html-deploy-studio' ); ?></p>
					<?php endif; ?>
				</div>
			</div>

			<?php
			// "Mẹo bảo mật" — DA BO 09-2026, theo yeu cau truc tiep "redesign TOÀN BỘ TRANG Cài đặt hệ
			// thống" (muc XII: "BỎ HOÀN TOÀN section 'Mẹo bảo mật'"). CSS .wpds-settings-tip-banner* van
			// con trong admin.css nhung khong con noi nao dung — giu lai co ghi chu, khong xoa CSS vi
			// khong lam hai gi va giu su that lich su thay doi ro rang (dung quy uoc da ap dung xuyen suot
			// phien lam viec nay cho cac lan bo tinh nang tuong tu).
			?>

			<?php
			// "Thông tin hệ thống" (08-2026, theo yeu cau truc tiep "dưới trống quá đề xuất thêm gì vào
			// cho đỡ trống" — 3 lua chon da de xuat, user chon "Thông tin hệ thống") — TOAN BO gia tri deu
			// la DU LIEU THAT doc truc tiep tu he thong dang chay (khong bia so nao), huu ich khi can bao
			// loi/yeu cau ho tro ky thuat — mau hinh pho bien tren cac trang Settings cua plugin WordPress.
			global $wpdb;
			$wpds_sysinfo_storage_bytes = Project_Grouper::dashboard_storage_bytes();
			// 09-2026, theo yeu cau truc tiep "BỎ HOÀN TOÀN: 'Phiên bản plugin ...'. Không hiển thị field
			// này dưới bất kỳ hình thức nào" — bo dong dau tien (WPDS_VERSION), CHI GIU 5 dong con lai,
			// khong de lai khoang trong nao (mang PHP bot phan tu, grid tu dong xep lai vua khit).
			// 09-2026, theo yeu cau truc tiep kem anh mau redesign trang Cài đặt hệ thống — moi the
			// System Info gio co 1 icon + mau rieng (truoc day KHONG co icon nao ca, chi chu). Khong co
			// asset logo chinh thuc WordPress/PHP trong plugin (spec cung ghi ro "nếu project đã có
			// asset chính thức" — dieu kien nay KHONG dung o day), nen dung icon NGU NGHIA CHUNG thay
			// logo thuong hieu: 'globe' cho WordPress (nen tang web), 'braces' cho PHP (ngon ngu server,
			// da dung cho "CSS" o Bước 6 nhung ngu canh khac, van hop ly cho "code"), 'database' cho
			// MySQL, 'layers' cho Project, 'hard-drive' cho dung luong — dung 5 mau rieng theo spec
			// (blue/purple/teal/indigo/green).
			$wpds_sysinfo = array(
				array( 'label' => __( 'Phiên bản WordPress', 'html-deploy-studio' ), 'value' => get_bloginfo( 'version' ), 'icon' => 'globe', 'color' => 'blue' ),
				array( 'label' => __( 'Phiên bản PHP', 'html-deploy-studio' ), 'value' => phpversion(), 'icon' => 'braces', 'color' => 'purple' ),
				array( 'label' => __( 'Phiên bản MySQL', 'html-deploy-studio' ), 'value' => $wpdb->db_version(), 'icon' => 'database', 'color' => 'teal' ),
				array( 'label' => __( 'Tổng số Project', 'html-deploy-studio' ), 'value' => number_format_i18n( count( Project_Grouper::get_all_projects() ) ), 'icon' => 'layers', 'color' => 'indigo' ),
				array( 'label' => __( 'Dung lượng assets đang dùng', 'html-deploy-studio' ), 'value' => size_format( $wpds_sysinfo_storage_bytes ), 'icon' => 'hard-drive', 'color' => 'green' ),
			);
			?>
			<div class="wpds-import-card wpds-settings-sysinfo">
				<div class="wpds-import-card-title">
					<span class="wpds-settings-icon-badge wpds-settings-icon-badge-indigo"><?php self::render_icon( 'info', 20 ); ?></span> <?php esc_html_e( 'Thông tin hệ thống', 'html-deploy-studio' ); ?>
					<?php
					// 09-2026, theo yeu cau truc tiep kem anh mau — badge trang thai o goc phai section
					// nay. KHONG co co che kiem tra "suc khoe he thong" that su (health-check) trong
					// plugin nay de dua vao — day la 1 CHI BAO TINH (mac dinh luon hien khi trang con
					// tai duoc, tuong tu nhieu dashboard admin WordPress khac van hien "Tất cả ổn" mac
					// dinh khong can 1 he thong giam sat rieng), khong bia SO LIEU nao, chi la 1 dong
					// chu trang thai.
					?>
					<span class="wpds-settings-status-badge wpds-settings-status-badge-green"><?php self::render_icon( 'check-circle', 12 ); ?> <?php esc_html_e( 'Hệ thống hoạt động tốt', 'html-deploy-studio' ); ?></span>
				</div>
				<p class="description"><?php esc_html_e( 'Thông tin kỹ thuật của môi trường đang chạy — hữu ích khi cần báo lỗi hoặc yêu cầu hỗ trợ.', 'html-deploy-studio' ); ?></p>
				<div class="wpds-settings-sysinfo-grid">
					<?php foreach ( $wpds_sysinfo as $wpds_info ) : ?>
						<div class="wpds-settings-sysinfo-item">
							<span class="wpds-settings-sysinfo-icon wpds-settings-sysinfo-icon-<?php echo esc_attr( $wpds_info['color'] ); ?>"><?php self::render_icon( $wpds_info['icon'], 16 ); ?></span>
							<span class="wpds-settings-sysinfo-label"><?php echo esc_html( $wpds_info['label'] ); ?></span>
							<span class="wpds-settings-sysinfo-value"><?php echo esc_html( $wpds_info['value'] ); ?></span>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		<?php
		Workspace_Shell::render_close();
	}

	/**
	 * "Project" = 1 website (nhiều trang trong cùng 1 dự án) hoặc 1 landing page độc lập — gom
	 * nhóm qua Project_Grouper::get_all_projects() (Phase 4, xem
	 * ~/.claude/plans/twinkling-churning-milner.md). CẬP NHẬT (08-2026): 1 lần deploy giờ có thể tạo
	 * NHIỀU trang cùng lúc (Html_Import_Engine::locate_html_files() — zip nhiều file .html cùng cấp)
	 * nên page_count>1 là bình thường, không phải lỗi hiển thị — thuật toán gom nhóm vốn đã viết đúng
	 * cho trường hợp này từ trước (chỉ chưa từng được exercise thật cho tới nay).
	 */
	public static function render_projects() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		self::notice();

		$projects = Project_Grouper::get_all_projects();
		$counts   = Project_Grouper::filter_counts( $projects );
		Workspace_Shell::render_open( 'wpds-projects' );
		?>
			<?php
			// 09-2026, theo yeu cau truc tiep (kem anh mau, khoanh do) "đang lỗi, bỏ các 1 Website 0
			// Landing Page Đang hoạt động và icon" — cum "gauge + mini-stat (Website/Landing Page) +
			// status badge" (them 08-2026, xem lich su ghi chu cu ben duoi) bo HAN, vi chong lan/roi ren
			// voi minh hoa nen moi (render_hero_bg_illustration('projects'), them 09-2026) nam cung vung
			// ben phai header — header Projects gio giong cac trang khac: chi hero-left + minh hoa nen,
			// KHONG con $right_html. $counts van giu (con dung cho cac pill loc "Website/Landing Page/...”
			// ben duoi header).
			self::render_page_hero(
				'folder',
				__( 'Projects', 'html-deploy-studio' ),
				__( 'Quản lý và theo dõi toàn bộ dự án của bạn tại một nơi duy nhất', 'html-deploy-studio' ),
				'',
				'projects'
			);
			?>

			<?php if ( ! empty( $projects ) ) : ?>
				<div class="wpds-projects-toolbar">
					<div class="wpds-projects-filter-pills" id="wpds-projects-filters">
						<?php
						// Icon rieng cho tung loai — 1 icon cho 1 y nghia (cung tinh than render_icon()),
						// giup hang pill de quet mat hon thay vi toan chu+so.
						$pills = array(
							'all'          => array( __( 'Tất cả', 'html-deploy-studio' ), 'layers' ),
							'website'      => array( __( 'Website', 'html-deploy-studio' ), 'globe' ),
							'landing_page' => array( __( 'Landing Page', 'html-deploy-studio' ), 'file' ),
							'trash'        => array( __( 'Thùng rác', 'html-deploy-studio' ), 'trash' ),
						);
						$first_pill = true;
						foreach ( $pills as $key => $pill ) :
							list( $label, $icon ) = $pill;
							?>
							<button type="button" class="wpds-ui-pill<?php echo $first_pill ? ' is-active' : ''; ?>" data-filter="<?php echo esc_attr( $key ); ?>">
								<?php self::render_icon( $icon, 14 ); ?>
								<?php echo esc_html( $label ); ?> <span class="wpds-ui-pill-count"><?php echo intval( $counts[ $key ] ); ?></span>
							</button>
							<?php
							$first_pill = false;
						endforeach;
						?>
					</div>
					<div class="wpds-projects-search-group">
						<div class="wpds-projects-search">
							<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
							<input type="text" id="wpds-projects-search-input" placeholder="<?php esc_attr_e( 'Tìm dự án...', 'html-deploy-studio' ); ?>">
						</div>
						<button type="button" class="wpds-projects-filter-reset" id="wpds-projects-filter-reset" title="<?php esc_attr_e( 'Xoá bộ lọc', 'html-deploy-studio' ); ?>" aria-label="<?php esc_attr_e( 'Xoá bộ lọc', 'html-deploy-studio' ); ?>">
							<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
						</button>
						<?php
						// 08-2026, theo yeu cau truc tiep "Tạo dự án mới đưa xuống nằm cùng hàng với ô nhập
						// tìm dự án" — nut nay TUNG nam o header (hero, xem render_page_hero() phia tren),
						// chuyen xuong day, cung hang voi o tim kiem.
						?>
						<a class="wpds-ui-btn wpds-ui-btn-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=wpds-wizard' ) ); ?>"><?php self::render_icon( 'plus', 14 ); ?> <?php esc_html_e( 'Tạo dự án mới', 'html-deploy-studio' ); ?></a>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( empty( $projects ) ) : ?>
				<div class="wpds-ui-card">
					<div class="wpds-ui-state">
						<div class="wpds-ui-state-icon">📁</div>
						<div class="wpds-ui-state-title"><?php esc_html_e( 'Chưa có project nào', 'html-deploy-studio' ); ?></div>
						<p>
							<?php
							echo wp_kses_post(
								sprintf(
									/* translators: %s: link "Deploy Center" */
									__( 'Bắt đầu ở %s.', 'html-deploy-studio' ),
									'<a href="' . esc_url( admin_url( 'admin.php?page=wpds-wizard' ) ) . '">' . esc_html__( 'Deploy Center', 'html-deploy-studio' ) . '</a>'
								)
							);
							?>
						</p>
					</div>
				</div>
			<?php else : ?>
				<div class="wpds-ui-project-grid" id="wpds-projects-grid">
					<?php foreach ( $projects as $project ) : self::render_project_card( $project ); endforeach; ?>
					<a class="wpds-ui-card wpds-ui-project-card-new" href="<?php echo esc_url( admin_url( 'admin.php?page=wpds-wizard' ) ); ?>">
						<span class="wpds-ui-project-card-new-icon">+</span>
						<span class="wpds-ui-project-card-new-title"><?php esc_html_e( 'Tạo dự án mới', 'html-deploy-studio' ); ?></span>
						<span class="wpds-ui-project-card-new-subtitle"><?php esc_html_e( 'Bắt đầu bằng một website mới', 'html-deploy-studio' ); ?></span>
					</a>
				</div>
				<p class="wpds-ui-state" id="wpds-projects-empty-filtered" hidden><?php esc_html_e( 'Không tìm thấy dự án phù hợp với bộ lọc.', 'html-deploy-studio' ); ?></p>
			<?php endif; ?>
		<?php
		Workspace_Shell::render_close();
	}

	/**
	 * 1 thẻ Project. Thumbnail dùng 1 <iframe> tĩnh thu nhỏ (sandbox="") trỏ permalink cho
	 * project đã publish thật (không phải draft/trash — 2 trạng thái đó chưa chắc render công khai
	 * được, tránh thumbnail hiện "Không tìm thấy").
	 *
	 * Hàng hành động 2 phần: "Sửa nội dung" (mở thẳng tab "Pages" của Project_Detail) / "Chi tiết ⌄".
	 * Xoá chỉ hiện khi page_count=1.
	 */
	/**
	 * URL nguồn cho khung xem trước thu nhỏ của 1 project — rỗng nếu trang không thể xem công khai
	 * (draft/trash: nhúng vào chỉ ra 1 trang 404).
	 *
	 * ?wpds_thumb=1 — cờ để Plugin::maybe_hide_admin_bar_for_thumbnail() ẩn admin bar CHỈ trong
	 * khung iframe thu nhỏ này, không ảnh hưởng link "Xem trang" thật.
	 *
	 * public: Project_Detail cũng hỏi hàm này để biết thẻ có xem trước được hay không.
	 */
	public static function project_thumb_capture_url( array $project, array $page ) {
		$permalink = get_permalink( $page['post_id'] );
		if ( ! $permalink || in_array( $project['status'], array( 'draft', 'trash' ), true ) ) {
			return '';
		}
		return add_query_arg( 'wpds_thumb', '1', $permalink );
	}

	/**
	 * Ô ảnh xem trước của 1 thẻ project — dùng chung bởi lưới Projects (render_project_card()) và Project_Detail:
	 *   1) <iframe> tĩnh sandbox="" trỏ permalink thu nhỏ bằng transform:scale(),
	 *   2) emoji, cho trang không xem công khai được (draft/trash).
	 *
	 * @param bool   $show_label   Có dán nhãn lên ảnh hay không.
	 * @param string $active_label Chữ trên nhãn đó. Project_Detail truyền "Đang mở để sửa" cho thẻ TRANG.
	 */
	public static function render_project_thumb( array $project, array $page, $show_label = false, $active_label = null ) {
		if ( $active_label === null ) {
			$active_label = __( 'Đang hiển thị', 'html-deploy-studio' );
		}
		$thumb_url = self::project_thumb_capture_url( $project, $page );
		?>
		<div class="wpds-ui-project-card-thumb">
			<?php if ( $thumb_url ) : ?>
				<iframe sandbox="" src="<?php echo esc_url( $thumb_url ); ?>" loading="lazy" tabindex="-1" title="<?php echo esc_attr( $project['title'] ); ?>"></iframe>
			<?php else : ?>
				<span class="wpds-ui-project-card-thumb-fallback"><?php echo $project['type'] === 'website' ? '🌐' : '📄'; ?></span>
			<?php endif; ?>
			<span class="wpds-ui-project-card-thumb-badge"><?php echo wp_kses_post( Logs_Table::mode_badge_html( $project['type'] ) ); ?></span>
			<?php if ( $show_label ) : ?>
				<span class="wpds-ui-project-card-thumb-active"><?php self::render_icon( 'check-circle', 13 ); ?> <?php echo esc_html( $active_label ); ?></span>
			<?php endif; ?>
		</div>
		<?php
	}

	private static function render_project_card( array $project ) {
		$page         = $project['display_page'];
		$post_id      = $page['post_id'];
		$deploy_row   = $page['deploy_row'];
		$can_manage   = $project['page_count'] <= 1;

		$permalink  = get_permalink( $post_id );
		$path       = $permalink ? wp_parse_url( $permalink, PHP_URL_PATH ) : '';
		$detail_url = admin_url( 'admin.php?page=wpds-project-detail&project_key=' . rawurlencode( $project['project_key'] ) );
		$edit_url   = add_query_arg( 'tab', 'pages', $detail_url );

		$status_map = array(
			'success'  => array( 'ok', __( 'Thành công', 'html-deploy-studio' ) ),
			'failed'   => array( 'danger', __( 'Thất bại', 'html-deploy-studio' ) ),
			'pending'  => array( 'warning', __( 'Đang chạy', 'html-deploy-studio' ) ),
			'archived' => array( 'neutral', __( 'Đã lưu trữ', 'html-deploy-studio' ) ),
		);
		if ( $project['status'] === 'trash' ) {
			list( $status_variant, $status_label ) = array( 'danger', __( 'Thùng rác', 'html-deploy-studio' ) );
		} elseif ( $project['status'] === 'draft' ) {
			list( $status_variant, $status_label ) = array( 'neutral', 'Draft' );
		} elseif ( $deploy_row && isset( $status_map[ $deploy_row->status ] ) ) {
			list( $status_variant, $status_label ) = $status_map[ $deploy_row->status ];
		} else {
			list( $status_variant, $status_label ) = array( 'neutral', '—' );
		}
		?>
		<div class="wpds-ui-card wpds-ui-project-card"
			data-filter-type="<?php echo esc_attr( $project['type'] ); ?>"
			data-filter-status="<?php echo esc_attr( $project['status'] ); ?>"
			data-filter-blog="<?php echo $project['has_blog'] ? '1' : '0'; ?>"
			data-filter-woo="<?php echo $project['has_woocommerce'] ? '1' : '0'; ?>"
			data-filter-title="<?php echo esc_attr( mb_strtolower( $project['title'] ) ); ?>">
			<?php self::render_project_thumb( $project, $page ); ?>
			<div class="wpds-ui-project-card-body">
				<div class="wpds-ui-project-card-title"><?php echo esc_html( $project['title'] ); ?></div>
				<?php if ( $path ) : ?><a class="wpds-ui-project-card-path" href="<?php echo esc_url( $permalink ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $path ); ?></a><?php endif; ?>
				<div class="wpds-ui-project-card-status">
					<span class="wpds-ui-project-card-status-dot is-<?php echo esc_attr( $status_variant ); ?>" aria-hidden="true"></span>
					<span><?php echo esc_html( $status_label ); ?></span>
					<span class="wpds-ui-project-card-status-date"><?php echo esc_html( mysql2date( 'd/m/Y', $project['created_at'] ) ); ?></span>
				</div>

				<div class="wpds-ui-project-card-actions">
					<a class="wpds-ui-btn wpds-ui-project-card-actions-main" href="<?php echo esc_url( $edit_url ); ?>"><?php self::render_icon( 'edit', 14 ); ?> <?php esc_html_e( 'Sửa nội dung', 'html-deploy-studio' ); ?></a>
					<div class="wpds-ui-dropdown wpds-ui-project-card-actions-main">
						<button type="button" class="wpds-ui-btn" data-wpds-dropdown-trigger><?php esc_html_e( 'Chi tiết', 'html-deploy-studio' ); ?> <?php self::render_icon( 'chevron-down', 14 ); ?></button>
						<div class="wpds-ui-dropdown-menu" hidden>
							<a class="wpds-ui-dropdown-item" href="<?php echo esc_url( $detail_url ); ?>"><?php self::render_icon( 'folder', 14 ); ?> <?php esc_html_e( 'Chi tiết dự án', 'html-deploy-studio' ); ?></a>
							<?php if ( $permalink && ! in_array( $project['status'], array( 'draft', 'trash' ), true ) ) : ?>
								<a class="wpds-ui-dropdown-item" href="<?php echo esc_url( $permalink ); ?>" target="_blank" rel="noopener noreferrer"><?php self::render_icon( 'eye', 14 ); ?> <?php esc_html_e( 'Xem trực tiếp', 'html-deploy-studio' ); ?></a>
							<?php endif; ?>
							<?php if ( $can_manage ) : ?>
								<div class="wpds-ui-dropdown-divider"></div>
								<?php if ( $project['status'] === 'trash' ) : ?>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-wpds-confirm="<?php esc_attr_e( 'Khôi phục project này? Trang sẽ hiển thị công khai trở lại.', 'html-deploy-studio' ); ?>" data-wpds-confirm-title="<?php esc_attr_e( 'Khôi phục project?', 'html-deploy-studio' ); ?>" data-wpds-confirm-ok="<?php esc_attr_e( 'Khôi phục', 'html-deploy-studio' ); ?>" data-wpds-confirm-tone="primary">
										<input type="hidden" name="action" value="wpds_untrash_project">
										<input type="hidden" name="post_id" value="<?php echo intval( $post_id ); ?>">
										<input type="hidden" name="page_key" value="<?php echo esc_attr( $page['page_key'] ); ?>">
										<?php wp_nonce_field( 'wpds_untrash_project_' . $page['page_key'] ); ?>
										<button type="submit" class="wpds-ui-dropdown-item"><?php self::render_icon( 'rotate-ccw', 14 ); ?> <?php esc_html_e( 'Khôi phục', 'html-deploy-studio' ); ?></button>
									</form>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-wpds-confirm="<?php esc_attr_e( 'Toàn bộ trang, bản deploy và ảnh chụp của project này sẽ bị xoá vĩnh viễn. Không thể hoàn tác.', 'html-deploy-studio' ); ?>" data-wpds-confirm-title="<?php esc_attr_e( 'Xoá vĩnh viễn project?', 'html-deploy-studio' ); ?>" data-wpds-confirm-ok="<?php esc_attr_e( 'Xoá vĩnh viễn', 'html-deploy-studio' ); ?>" data-wpds-confirm-tone="danger">
										<input type="hidden" name="action" value="wpds_delete_project">
										<input type="hidden" name="post_id" value="<?php echo intval( $post_id ); ?>">
										<input type="hidden" name="page_key" value="<?php echo esc_attr( $page['page_key'] ); ?>">
										<?php wp_nonce_field( 'wpds_delete_project_' . $page['page_key'] ); ?>
										<button type="submit" class="wpds-ui-dropdown-item button-link-delete"><?php self::render_icon( 'trash', 14 ); ?> <?php esc_html_e( 'Xoá vĩnh viễn', 'html-deploy-studio' ); ?></button>
									</form>
								<?php else : ?>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-wpds-confirm="<?php esc_attr_e( 'Chuyển project này vào Thùng rác? Có thể khôi phục lại bất kỳ lúc nào.', 'html-deploy-studio' ); ?>" data-wpds-confirm-title="<?php esc_attr_e( 'Chuyển vào Thùng rác?', 'html-deploy-studio' ); ?>" data-wpds-confirm-ok="<?php esc_attr_e( 'Chuyển vào Thùng rác', 'html-deploy-studio' ); ?>" data-wpds-confirm-tone="danger">
										<input type="hidden" name="action" value="wpds_trash_project">
										<input type="hidden" name="post_id" value="<?php echo intval( $post_id ); ?>">
										<input type="hidden" name="page_key" value="<?php echo esc_attr( $page['page_key'] ); ?>">
										<?php wp_nonce_field( 'wpds_trash_project_' . $page['page_key'] ); ?>
										<button type="submit" class="wpds-ui-dropdown-item button-link-delete"><?php self::render_icon( 'trash', 14 ); ?> <?php esc_html_e( 'Xoá', 'html-deploy-studio' ); ?></button>
									</form>
								<?php endif; ?>
							<?php endif; ?>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

}
