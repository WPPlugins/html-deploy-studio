/**
 * JS cho man hinh "Import HTML" (xem Admin_Pages::render_import_html()) — chi enqueue tren dung
 * trang nay (xem Plugin::enqueue_admin_assets()). Input <input type="file" name="landing_html">
 * that su van la field duoc handle_import_html_submit() doc — JS o day CHI lam UI: cho phep
 * bam nut/keo-tha vao khoi .wpds-import-dropzone thay vi phai nhin input file tho cua trinh duyet
 * (dang bi an bang CSS, xem .wpds-import-file-input trong admin.css), roi hien lai ten file da
 * chon de nguoi dung xac nhan dung file truoc khi bam "Tai len & Kiem tra".
 */
(function ($) {
	'use strict';

	$(function () {
		var $dropzone = $('#wpds-import-dropzone');
		var $input     = $('#wpds-import-file-input');
		var $browseBtn = $('#wpds-import-browse-btn');
		var $selected   = $('#wpds-import-selected-file');
		var $selectedName = $('#wpds-import-selected-file-name');
		// 09-2026, theo yeu cau truc tiep (redesign UI buoc 2 "Tải lên HTML") "Dung lượng" — THEM thuan
		// hien thi (khong dung/sua gi den logic chon/gui file that su o duoi), doc thang tu doi tuong
		// File co san (file.size), khong goi API/them request nao.
		var $selectedSize = $('#wpds-import-selected-file-size');
		// 09-2026, di kem fix "Đã tải lên trước đó" (xem render_deploy_wizard()) — khi nguoi dung CHU
		// DONG chon 1 file MOI (khac voi trang thai server render san luc tai trang), phai doi lai chu
		// trang thai ve "Sẵn sàng tải lên" cho dung that, tranh con hien nham "Đã tải lên trước đó" cho
		// 1 file CHUA HE duoc gui len/phan tich lan nao.
		var $selectedStatusText = $('#wpds-import-selected-file-status .wpds-import-selected-file-status-text');
		// 09-2026, theo yeu cau truc tiep "khi ... upload file mới thì nút Tiếp tục mới thay đổi thành
		// nút kiểm tra & phân tích" — nut submit render san class .is-unchanged khi dang o trang thai
		// "Đã tải lên trước đó" (hien nhãn "Tiếp tục"); ngay khi nguoi dùng CHỦ ĐỘNG chọn 1 file MỚI
		// (showSelectedFile() goi voi file that su), bỏ class do để nut tu doi lai nhãn "Tải lên &
		// Phân tích" (CSS thuan, xem admin.css) — dung DUNG y voi $input[0].files.length ma submit-guard
		// ben duoi (nghe su kien 'submit') dang doc, khong tao them state rieng.
		var $submitBtnLabel = $('#wpds-import-submit-btn');
		// 09-2026, theo yeu cau truc tiep "thêm bước là hiển thị popup xác nhận xóa phân tích cũ -> thực
		// hiện phân tích file mới" — chup lai NGAY LUC TAI TRANG (truoc khi showSelectedFile() co the
		// doi thuoc tinh data-wpds-has-persisted-file) xem TRANG NAY co dang mang 1 ket qua phan tich cu
		// hay khong — dung bien RIENG, BAT BIEN, khac voi $dropzone.attr(...) (gia tri SONG, doi ngay khi
		// chon file moi) de con phan biet duoc "co du lieu cu de mat" hay khong o thoi diem submit.
		var wasOriginallyPersisted = $dropzone.attr('data-wpds-has-persisted-file') === '1';
		// 09-2026, theo yeu cau truc tiep "nhấn hủy thì trả về file cũ đã upload" — chup lai NGUYEN
		// VAN 3 gia tri hien thi cua file CU (ten/dung luong/trang thai, PHP da render san tu
		// $wpds_persisted_filename/$import['original_size']) NGAY LUC TAI TRANG, truoc khi
		// showSelectedFile() co the ghi de khi nguoi dung chon file moi — dung de KHOI PHUC lai
		// dung y het khi ho bam "Huỷ" o hop thoai xac nhan thay file ben duoi.
		var originalFileName = $selectedName.length ? $selectedName.text() : '';
		var originalFileSize = $selectedSize.length ? $selectedSize.text() : '';
		var originalStatusText = $selectedStatusText.length ? $selectedStatusText.text() : 'Đã tải lên trước đó';

		if (!$dropzone.length || !$input.length) {
			return;
		}

		function revertToOriginalFile() {
			if (!wasOriginallyPersisted) {
				return;
			}
			$input.val('');
			$dropzone.addClass('has-file').attr('data-wpds-has-persisted-file', '1');
			$selectedName.text(originalFileName);
			if ($selectedSize.length) {
				$selectedSize.text(originalFileSize);
			}
			if ($selectedStatusText.length) {
				$selectedStatusText.text(originalStatusText);
			}
			if ($submitBtnLabel.length) {
				$submitBtnLabel.addClass('is-unchanged');
			}
			$selected.show();
		}

		function formatFileSize(bytes) {
			if (!bytes && bytes !== 0) {
				return '';
			}
			if (bytes < 1024) {
				return bytes + ' B';
			}
			var kb = bytes / 1024;
			if (kb < 1024) {
				return Math.round(kb * 10) / 10 + ' KB';
			}
			return Math.round((kb / 1024) * 10) / 10 + ' MB';
		}

		function showSelectedFile(file) {
			if (!file) {
				$dropzone.removeClass('has-file');
				$selected.hide();
				return;
			}
			$dropzone.addClass('has-file').attr('data-wpds-has-persisted-file', '0');
			$selectedName.text(file.name);
			if ($selectedSize.length) {
				$selectedSize.text(formatFileSize(file.size));
			}
			if ($selectedStatusText.length) {
				$selectedStatusText.text('Sẵn sàng tải lên');
			}
			if ($submitBtnLabel.length) {
				$submitBtnLabel.removeClass('is-unchanged');
			}
			$selected.show();
		}

		// Bam nut "Chon file tu may tinh" -> tu mo hop thoai chon file that su cua input goc.
		$browseBtn.on('click', function () {
			$input.trigger('click');
		});

		// Bam ca vung dropzone (ngoai nut) cung mo hop thoai chon file cho tien.
		$dropzone.on('click', function (e) {
			if ($(e.target).closest('.wpds-import-browse-btn, .wpds-import-file-input').length) {
				return;
			}
			$input.trigger('click');
		});

		// Chon file qua hop thoai (click nut/dropzone) -> cap nhat ten file hien thi.
		$input.on('change', function () {
			var file = this.files && this.files.length ? this.files[0] : null;
			showSelectedFile(file);
		});

		// Keo-tha: highlight vien dropzone khi dang keo file qua, gan file tha vao DUNG input goc
		// qua DataTransfer (khong the gan truc tiep .files = [file], phai dung DataTransfer moi
		// duoc trinh duyet chap nhan cho <input type="file">).
		var dragCounter = 0;
		$dropzone.on('dragenter', function (e) {
			e.preventDefault();
			e.stopPropagation();
			dragCounter++;
			$dropzone.addClass('is-dragover');
		});
		$dropzone.on('dragover', function (e) {
			e.preventDefault();
			e.stopPropagation();
		});
		$dropzone.on('dragleave', function (e) {
			e.preventDefault();
			e.stopPropagation();
			dragCounter = Math.max(0, dragCounter - 1);
			if (dragCounter === 0) {
				$dropzone.removeClass('is-dragover');
			}
		});
		$dropzone.on('drop', function (e) {
			e.preventDefault();
			e.stopPropagation();
			dragCounter = 0;
			$dropzone.removeClass('is-dragover');

			var dt = e.originalEvent && e.originalEvent.dataTransfer;
			if (!dt || !dt.files || !dt.files.length) {
				return;
			}
			var file = dt.files[0];

			// Chi chap nhan dung .html/.htm/.zip — khac thi bo qua, khong gan vao input (tranh
			// nguoi dung keo nham anh/file khac roi bam nop, chi de server tu choi luc do moi biet).
			var name = (file.name || '').toLowerCase();
			if (!/\.(html?|zip)$/.test(name)) {
				window.alert('Chỉ hỗ trợ file .html, .htm hoặc .zip.');
				return;
			}

			try {
				var transfer = new DataTransfer();
				transfer.items.add(file);
				$input[0].files = transfer.files;
				showSelectedFile(file);
			} catch (err) {
				// Trinh duyet rat cu khong ho tro DataTransfer constructor — hiem gap trong wp-admin
				// hien dai, nhung neu co thi bao nguoi dung tu bam nut chon file thay vi keo-tha.
				window.alert('Trình duyệt này chưa hỗ trợ kéo–thả file, vui lòng bấm "Chọn file từ máy tính".');
			}
		});

		// Nop form -> khoa nut + doi chu "Dang tai len..." tranh bam 2 lan, luu lai HTML goc de
		// khoi phuc neu nguoi dung back lai trang (bfcache) ma khong submit that.
		// LUU Y: phai .find() TRONG $form — .wpds-import-submit-btn con duoc dung lai cho nut
		// "Deploy Now" va link "Xem trang vua deploy" (popup thanh cong), chon rong
		// $('.wpds-import-submit-btn') se vo tinh khoa/doi chu ca nhung phan tu khong lien quan do.
		// $recheckBtn ("Chon file khac & kiem tra lai") DA XOA HAN 09-2026 (theo yeu cau truc tiep "bỏ
		// luôn chức năng Chọn file khác & kiểm tra lại nhé") — nut submit that trong buoc 2 gio LUON
		// hien san (xem 0.48.2), lam nut rieng nay du thua, khong con bien/logic nao lien quan o day.
		var $form = $('#wpds-import-form');
		var $submitBtn = $form.find('.wpds-import-submit-btn');
		var submitBtnOriginalHtml = $submitBtn.length ? $submitBtn.html() : null;

		// 09-2026, theo yeu cau truc tiep "nhấn kiểm tra đang load để qua bước phân tích thì hiển thanh
		// load chạy % cho nhìn trực quan hiện đại" — thanh tien trinh MO PHONG (form nop kieu POST tai
		// lai trang thuong, KHONG dung AJAX nen KHONG co su kien tien trinh byte that su — doi sang AJAX
		// se la 1 thay doi kien truc upload lon, ngoai pham vi "chi sua UI"). Tang dan % cham lai khi
		// gan 90%, KHONG BAO GIO tu bao 100% — trang se tu chuyen that khi server tra ve xong (luc do
		// thanh nay bien mat cung trang cu), tranh bao sai "đã xong" truoc khi thuc su xong.
		var $progress = $('#wpds-import-upload-progress');
		var $progressBar = $('#wpds-import-upload-progress-bar');
		var $progressPct = $('#wpds-import-upload-progress-pct');
		var $statusText = $('#wpds-import-selected-file-status .wpds-import-selected-file-status-text');
		var statusTextOriginal = $statusText.length ? $statusText.text() : null;
		var progressTimer = null;
		function startFakeProgress() {
			if (!$progress.length) {
				return;
			}
			var pct = 0;
			$progress.prop('hidden', false);
			$progressBar.css('width', '0%');
			$progressPct.text('0%');
			if ($statusText.length) {
				$statusText.text('Đang tải lên...');
			}
			progressTimer = setInterval(function () {
				var remaining = 90 - pct;
				pct = Math.min(90, pct + Math.max(0.5, remaining * 0.08));
				var rounded = Math.round(pct);
				$progressBar.css('width', rounded + '%');
				$progressPct.text(rounded + '%');
			}, 200);
		}
		function stopFakeProgress() {
			if (progressTimer) {
				clearInterval(progressTimer);
				progressTimer = null;
			}
			if ($progress.length) {
				$progress.prop('hidden', true);
			}
			if ($statusText.length && statusTextOriginal !== null) {
				$statusText.text(statusTextOriginal);
			}
		}

		// 09-2026, theo bao loi truc tiep "khi tôi nhấn quay lại ... rồi nhấn nút phân tích không hoạt
		// động": khi Buoc 2 dang o trang thai "Đã tải lên trước đó" (server render san, xem $wpds_has_
		// persisted_file trong render_deploy_wizard()) VA nguoi dung CHUA chon file MOI nao trong phien
		// trang nay ($input[0].files rong — trinh duyet khong the tu dien lai file cu sau redirect),
		// bam "Tải lên & Phân tích" KHONG can nop lai form that su (server van con nguyen transient hop
		// le, khong gi thay doi) — chi can chuyen sang Bước 3 bang JS (goi wpds-deploy-wizard.js qua 1
		// custom event, tranh 1 vong POST/redirect thua + rui ro loi neu JS/server co lech nao khac).
		// Neu nguoi dung DA chon file moi (qua "Chọn file từ máy tính"/kéo-thả) thi $input[0].files co
		// gia tri, nhanh nay bo qua, form nop that binh thuong nhu tu truoc gio (khong doi hanh vi).
		// 09-2026, theo yeu cau truc tiep "thêm bước là hiển thị popup xác nhận xóa phân tích cũ -> thực
		// hiện phân tích file mới" — khi trang NAY dang mang 1 ket qua phan tich cu (wasOriginallyPersisted)
		// VA nguoi dung vua chon 1 file MOI that su (hasNewFile) tuc la SAP GHI DE ket qua cu, hoi xac
		// nhan 1 lan truoc khi nop that — dung lai HOP THOAI CHUNG cua plugin (wpds-confirm.js, da enqueue
		// san o MOI trang wp-admin) qua window.wpdsConfirm(), KHONG tu ve modal rieng. Cờ wpdsConfirmed
		// tren form dam bao SAU KHI nguoi dung bam dong y, lan submit thu 2 (tu goi lai qua requestSubmit())
		// se KHONG hoi lai vong lap vo han.
		var form = $form[0];
		$form.on('submit', function (e) {
			var hasPersistedFile = $dropzone.attr('data-wpds-has-persisted-file') === '1';
			var hasNewFile = $input.length && $input[0].files && $input[0].files.length > 0;
			if (hasPersistedFile && !hasNewFile) {
				e.preventDefault();
				document.dispatchEvent(new CustomEvent('wpds:goto-step', { detail: 3 }));
				return;
			}
			if (wasOriginallyPersisted && hasNewFile && !form.wpdsReplaceConfirmed && window.wpdsConfirm) {
				e.preventDefault();
				window.wpdsConfirm({
					title: 'Phân tích lại với file mới?',
					message: 'File mới sẽ thay thế kết quả phân tích trước đó — mọi lựa chọn ở bước Tùy chọn (nếu đã chọn) sẽ cần chọn lại theo nội dung file mới. Bạn có chắc muốn tiếp tục?',
					// 09-2026, theo yeu cau truc tiep "đổi tên nút phân tích thành nút tiếp tục" — doi
					// nhan tu "Phân tích file mới" sang "Tiếp tục" (hanh dong THAT khong doi, chi doi chu).
					okLabel: 'Tiếp tục',
					cancelLabel: 'Huỷ',
					tone: 'warning',
					onOk: function () {
						form.wpdsReplaceConfirmed = true;
						if (window.wpdsUnsavedGuard) { window.wpdsUnsavedGuard.disarm(); }
						if (typeof form.requestSubmit === 'function') {
							form.requestSubmit($submitBtn.length ? $submitBtn[0] : undefined);
						} else {
							form.submit();
						}
					},
					// 09-2026, theo yeu cau truc tiep "nhấn hủy thì trả về file cũ đã upload" — bam "Huỷ"
					// gio KHOI PHUC lai dung hien thi file CU (ten/dung luong/trang thai + nut submit ve
					// lai nhãn "Tiếp tục"), thay vi chi dong hop thoai va de nguyen file MOI dang chon
					// (chua duoc xac nhan) nam lo lung tren dropzone.
					onCancel: revertToOriginalFile
				});
				return;
			}
			if (window.wpdsUnsavedGuard) { window.wpdsUnsavedGuard.disarm(); }
			if ($submitBtn.length) {
				$submitBtn.prop('disabled', true).html('Đang tải lên...');
			}
			startFakeProgress();
		});
		$(window).on('pageshow', function () {
			if ($submitBtn.length) {
				$submitBtn.prop('disabled', false).html(submitBtnOriginalHtml);
			}
			stopFakeProgress();
		});
	});

	// Tinh nang mo rong (Placeholder Detection, xem Admin_Pages::render_deploy_wizard()) — moi
	// checkbox deploy_options[] co the co 1 fieldset cau hinh con (.wpds-import-suboptions) ngay
	// sau no, an mac dinh, hien khi checkbox duoc tick.
	$(function () {
		var $boxes = $('input[name="deploy_options[]"]');
		if (!$boxes.length) {
			return;
		}
		function syncSuboptions($box) {
			var opt = $box.data('wpds-option');
			$('.wpds-import-suboptions[data-suboptions-for="' + opt + '"]').toggle($box.is(':checked'));
		}
		$boxes.on('change', function () {
			syncSuboptions($(this));
		});
		$boxes.each(function () {
			syncSuboptions($(this));
		});
	});

	// Xoa 'wpds_checked' khoi URL ngay sau khi trang da doc va hien ket qua kiem tra (xem
	// Admin_Pages::render_import_html() + Plugin::handle_import_html_submit()) — dam bao F5 lai trang
	// hoac bam lai menu "Import HTML" sau do se KHONG con hien lai ket qua kiem tra cu nua (chi hien
	// dung 1 lan ngay sau khi vua submit form kiem tra), cung co che da dung cho wpds_deploy_success
	// ben duoi.
	$(function () {
		if (!window.history || !window.history.replaceState) {
			return;
		}
		var url = new URL(window.location.href);
		if (!url.searchParams.has('wpds_checked')) {
			return;
		}
		url.searchParams.delete('wpds_checked');
		window.history.replaceState({}, document.title, url.toString());
	});

	// Popup xac nhan sau khi Deploy Now thanh cong (xem Plugin::handle_deploy_submit() — redirect
	// kem query string thay vi chuyen sang Dashboard nhu truoc) — window.wpdsDeploySuccess chi ton
	// tai khi PHP thay $_GET['wpds_deploy_success'], xem Admin_Pages::render_import_html().
	$(function () {
		if (!window.wpdsDeploySuccess) {
			return;
		}
		var data = window.wpdsDeploySuccess;
		var $overlay = $('#wpds-deploy-success-overlay');
		if (!$overlay.length) {
			return;
		}

		var seconds = data.durationMs ? Math.round(data.durationMs / 100) / 10 : 0;
		var message = data.deployId
			? 'Trang đã được triển khai thành công (#' + data.deployId + ') trong ' + seconds + ' giây.'
			: 'Trang đã được triển khai thành công.';
		$('#wpds-deploy-success-message').text(message);

		// 09-2026, redesign popup (Task 5, ĐÚNG anh mau nguoi dung gui lai — checklist doc 3 dong,
		// KHONG PHAI luoi 3 cot): moi dong CHI hien khi co du lieu THAT > 0 (vd deploy_mode nao đo
		// khong sinh anh thi an han dong "Ảnh"), du lieu doc THAT tu data.pages/images/headerFooter
		// (query string do chinh Plugin::handle_deploy_submit() gan luc redirect, xem PHP), khong bia.
		var pages = data.pages || 0, images = data.images || 0;
		var anyRow = false;
		if (pages > 0) {
			$('#wpds-deploy-success-pages-text').text(pages + ' trang đã được triển khai');
			$('#wpds-deploy-success-pages-badge').text(pages);
			$('#wpds-deploy-success-row-pages').prop('hidden', false);
			anyRow = true;
		} else {
			$('#wpds-deploy-success-row-pages').prop('hidden', true);
		}
		if (images > 0) {
			$('#wpds-deploy-success-images-text').text(images + ' hình ảnh đã được xử lý');
			$('#wpds-deploy-success-images-badge').text(images);
			$('#wpds-deploy-success-row-images').prop('hidden', false);
			anyRow = true;
		} else {
			$('#wpds-deploy-success-row-images').prop('hidden', true);
		}
		if (data.headerFooter) {
			$('#wpds-deploy-success-row-header-footer').prop('hidden', false);
			anyRow = true;
		} else {
			$('#wpds-deploy-success-row-header-footer').prop('hidden', true);
		}
		$('#wpds-deploy-success-summary').prop('hidden', !anyRow);

		var $viewBtn = $('#wpds-deploy-success-view-btn');
		if (data.url) {
			$viewBtn.attr('href', data.url).show();
		} else {
			$viewBtn.hide();
		}

		$overlay.addClass('is-open');

		function closeModal() {
			$overlay.removeClass('is-open');
		}
		$('#wpds-deploy-success-close, #wpds-deploy-success-ok-btn').on('click', closeModal);
		$overlay.on('click', function (e) {
			if (e.target === this) {
				closeModal();
			}
		});

		// Xoa cac tham so wpds_deploy_* khoi URL sau khi da doc — tranh popup hien lai neu nguoi
		// dung F5 lam moi trang (khong dung wp_safe_redirect lan 2, chi sua URL thanh trinh duyet
		// bang history API, khong tai lai trang).
		if (window.history && window.history.replaceState) {
			var url = new URL(window.location.href);
			['wpds_deploy_success', 'wpds_deploy_id', 'wpds_deploy_ms', 'wpds_deploy_url', 'wpds_deploy_pages', 'wpds_deploy_images', 'wpds_deploy_features', 'wpds_deploy_hf'].forEach(function (key) {
				url.searchParams.delete(key);
			});
			window.history.replaceState({}, document.title, url.toString());
		}
	});
})(jQuery);
