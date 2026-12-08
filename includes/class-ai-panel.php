<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cot bien tap docked ben phai — khung server-render cho Live Canvas; NOI DUNG THAT do JS dung SAU
 * khi trang da tai: tab "Sửa" boi wpds-canvas-editor.js, tab "Lịch sử" boi wpds-ai-history.js (goi
 * lai GET/POST .../history*, xem Field_REST_Controller).
 *
 * LUON hien co dinh, KHONG co chuc nang thu gon/day ra (theo yeu cau khach hang tu truoc) — xem
 * Workspace_Shell::NAV/NAV_GROUPS (khong co entry nav rieng cho panel nay, chi hien khi mo 1 project).
 *
 * "AI Copilot" (tab "Chat", panel chuyen tro chuyen voi LLM qua AI_REST_Controller/AI_Settings/cac
 * AI_Provider_*) DA GO BO HOAN TOAN 09-2026 (theo yeu cau truc tiep "bỏ hết chức năng AI") — class
 * nay (ten/file GIU NGUYEN de khong phai doi CSS .wpds-shell-ai-panel/.wpds-ai-tabs/.wpds-ai-state*
 * dang dung o nhieu noi + JS dang query cac id/data-* con lai) gio CHI con la khung cho 2 tab con
 * lai, khong lien quan AI: "Sửa" (Live Canvas, wpds-canvas-editor.js) va "Lịch sử" (wpds-ai-history.js
 * — ten file GIU NGUYEN vi lich su chinh sua tung co the do AI thuc hien truoc day, van hien dung
 * du lieu that da ghi; ten file khong con phan anh dung tinh nang nhung doi ten se phai sua ca
 * enqueue trong class-plugin.php khong loi ich thuc te).
 *
 * "Nháp tự động" (cuu phan chu da go khi dong nham tab/het phien) nam o dung lop bus
 * (wpds-live-canvas.js, khoi "Nhap tu dong") va hien dai hoi Khoi phuc/Bo ngay dau tab "Sửa"
 * (buildDraftBanner() trong wpds-canvas-editor.js). Khong phu thuoc tab Lịch sử.
 */
class AI_Panel {

	public static function render( $project_key, $post_id ) {
		?>
		<aside class="wpds-shell-ai-panel" id="wpds-ai-panel">
			<div class="wpds-shell-ai-panel-inner">
				<div class="wpds-shell-ai-panel-header">
					<span class="wpds-shell-ai-panel-title">Chỉnh sửa trang</span>
				</div>
				<?php
				// Tab co ICON (theo ban thiet ke): icon nam truoc nhan, tab dang mo co nen bo tron +
				// gach chan day. Dung lai bo icon duong net cua Admin_Pages::render_icon() de KHONG
				// de ra bo icon thu hai trong cung 1 san pham.
				?>
				<div class="wpds-ui-tabs-list wpds-ai-tabs">
					<button type="button" class="wpds-ui-tab" aria-selected="true" aria-controls="wpds-ai-tab-edit" data-wpds-edit-tab><?php Admin_Pages::render_icon( 'edit', 16 ); ?> <span>Sửa</span></button>
					<button type="button" class="wpds-ui-tab" aria-selected="false" aria-controls="wpds-ai-tab-history" data-wpds-history-tab><?php Admin_Pages::render_icon( 'history', 16 ); ?> <span>Lịch sử</span></button>
				</div>
				<?php
				// 2 tab duoi day la "vo" RONG co chu dich — toan bo noi dung do 2 module JS cua Live Canvas
				// tu dung (wpds-canvas-editor.js / -ai-history.js). PHP khong render san gi vi noi dung phu
				// thuoc vao O NAO dang duoc chon tren canvas, ma canvas chi ton tai o phia trinh duyet.
				// 2 thuoc tinh data-* duoi la DIEM NEO duy nhat giua PHP va JS — doi ten o day phai doi
				// ca WPDSCanvas.panels trong wpds-live-canvas.js.
				//
				// "Sửa" la tab MO SAN (aria-selected="true", khong hidden) — dung luong lam viec chinh:
				// bam 1 o tren canvas la panel da san sang ngay do, khong phai bam sang tab truoc.
				?>
				<div class="wpds-ui-tab-panel" id="wpds-ai-tab-edit">
					<div data-wpds-edit-root>
						<div class="wpds-ui-state wpds-ai-state">
							<div class="wpds-ui-state-icon wpds-ai-state-icon">🖱️</div>
							<div class="wpds-ui-state-title">Chưa chọn ô nào</div>
							<?php
							// Cau chu phai dung o CA 2 noi: trong man Chi tiet dự án (da co canvas san,
							// chi thieu 1 cu bam) lan cac man khac (Dashboard/Settings... — panel van
							// hien co dinh nhung khong co canvas nao). Tab "Sửa" la tab mo san o moi
							// man, nen khong duoc viet nhu the nguoi doc chac chan dang dung trong
							// man co canvas.
							?>
							<p>Mở một dự án → tab <strong>Pages</strong>, rồi bấm vào chữ hoặc ảnh trên bản xem trước để chọn ô cần sửa.</p>
						</div>
					</div>
				</div>
				<div class="wpds-ui-tab-panel" id="wpds-ai-tab-history" hidden>
					<div data-wpds-ai-history-root></div>
				</div>
			</div>
		</aside>
		<?php
	}
}
