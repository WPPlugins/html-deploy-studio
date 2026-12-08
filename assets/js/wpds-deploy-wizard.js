/**
 * HTML Deploy Studio — Deploy Center stepper (Phase 2).
 *
 * Chi enqueue tren dung man Deploy Center (xem Plugin::enqueue_admin_assets()). Vanilla JS, khong
 * phu thuoc jQuery (khac admin-import-html.js) — chi thao tac an/hien cac .wpds-wizard-step da co
 * san trong DOM, KHONG goi server them lan nao (moi du lieu can thiet da render san tu PHP luc tai
 * trang, xem Admin_Pages::render_deploy_wizard()). Khong dung toi/thay the hanh vi da co trong
 * admin-import-html.js (dropzone, suboptions, popup thanh cong...).
 */
( function () {
	'use strict';

	// Canh bao mat du lieu khi F5/dong tab/roi URL (09-2026, theo bao loi truc tiep "tới bước 5 mà
	// tôi lỡ F5 load lại trang -> tự động load lại trang mất hết nội dung đã cấu hình deploy").
	// NGUYEN NHAN THAT: F5 lam PHP render lai tu dau — $initial_step luon quay ve 3 ("Phân tích")
	// vi server KHONG luu buoc dang xem, va quan trong hon, TOAN BO lua chon o Buoc 4 "Tùy chọn"
	// (checkbox tinh nang, radio trang chu, cac select variant) la STATE THUAN CLIENT trong DOM —
	// CHUA TUNG duoc submit len server o buoc nay (chi submit that su khi bam "Deploy Now" o Buoc
	// 6) — nen mat trang la dung, khong phai bug hien co server. Cach xu ly DUY NHAT hop le cua
	// trinh duyet cho dung tinh huong "F5/dong tab" la 'beforeunload'.
	//
	// GIOI HAN QUAN TRONG (khong phai thieu sot code): tu Chrome 51/Firefox 44 (~2016), MOI trinh
	// duyet lon che het chuoi thong bao TUY CHINH cua beforeunload — LUON hien 1 hop thoai co san
	// CUA CHINH TRINH DUYET ("Rời khỏi trang này? Các thay đổi bạn thực hiện có thể không được lưu."
	// hoac tuong tu), KHONG the tu ve giao dien/mau sac/chu rieng nhu window.wpdsConfirm() dung o
	// noi khac trong plugin nay — day la gioi han BAO MAT trinh duyet ap dung CHO MOI website (chan
	// site lam phien nguoi dung bang thong bao gia mao "may tinh ban bi nhiem virus" kieu cu), tuyet
	// doi khong co cach nao (JS/CSS) vuot qua duoc. Day van la co che DUNG DAN va duy nhat de "hoi
	// truoc khi F5/dong tab that su" ma trinh duyet cho phep.
	//
	// Chi ARM (bat canh bao) khi nguoi dung THAT SU da toi Buoc 4 tro len (luc bat dau co du lieu
	// client-side co the mat — Buoc 1-3 khong co gi de mat: Buoc 1-2 chua phan tich xong, Buoc 3
	// chi hien thi doc, khong co input nguoi dung dieu chinh). DISARM ngay truoc MOI lan form THAT
	// SU submit (goi tu admin-import-html.js luc nop lai form phan tich, va ben duoi luc nop form
	// Deploy That) — tranh trinh duyet hoi 2 lop (wpdsConfirm rieng cua plugin + hop thoai
	// beforeunload cua trinh duyet) cho 1 hanh dong nguoi dung DA CHU DICH.
	var wpdsUnsavedArmed = false;
	window.wpdsUnsavedGuard = {
		arm: function () { wpdsUnsavedArmed = true; },
		disarm: function () { wpdsUnsavedArmed = false; }
	};
	window.addEventListener( 'beforeunload', function ( e ) {
		if ( ! wpdsUnsavedArmed ) {
			return;
		}
		e.preventDefault();
		e.returnValue = '';
		return '';
	} );

	document.addEventListener( 'DOMContentLoaded', function () {
		var stepper = document.getElementById( 'wpds-wizard-stepper' );
		var steps = Array.prototype.slice.call( document.querySelectorAll( '.wpds-wizard-step' ) );
		if ( ! stepper || ! steps.length ) {
			return;
		}

		var stepNumbers = steps.map( function ( el ) { return parseInt( el.getAttribute( 'data-step' ), 10 ); } );
		var maxStep = Math.max.apply( null, stepNumbers );
		var initialStep = Math.min( parseInt( stepper.getAttribute( 'data-initial-step' ), 10 ) || 1, maxStep );
		var unlockedStep = initialStep;
		var currentStep = initialStep;

		var stepperItems = Array.prototype.slice.call( stepper.querySelectorAll( '.wpds-ui-stepper-item' ) );
		var promoDots = Array.prototype.slice.call( document.querySelectorAll( '#wpds-wizard-promo-dots .wpds-import-promo-dot' ) );

		function panelFor( n ) {
			return steps.filter( function ( el ) { return parseInt( el.getAttribute( 'data-step' ), 10 ) === n; } )[ 0 ];
		}

		function goTo( n ) {
			if ( n < 1 || n > maxStep || ! panelFor( n ) ) {
				return;
			}
			currentStep = n;
			if ( n > unlockedStep ) {
				unlockedStep = n;
			}
			if ( n >= 4 ) {
				window.wpdsUnsavedGuard.arm();
			}
			steps.forEach( function ( el ) {
				el.hidden = parseInt( el.getAttribute( 'data-step' ), 10 ) !== n;
			} );
			stepperItems.forEach( function ( li ) {
				var liStep = parseInt( li.getAttribute( 'data-step' ), 10 );
				li.classList.toggle( 'is-current', liStep === n );
				li.classList.toggle( 'is-complete', liStep < n );
				li.classList.toggle( 'is-reachable', liStep <= unlockedStep && !! panelFor( liStep ) );
			} );
			promoDots.forEach( function ( dot ) {
				dot.classList.toggle( 'is-active', parseInt( dot.getAttribute( 'data-step' ), 10 ) === n );
			} );
			maybeLoadPreview( n );
			if ( n === 6 ) { updateDeploySummary(); }
			// Cuon len dau khu vuc noi dung chinh — buoc moi co the ngan/dai khac buoc cu, tranh
			// nguoi dung "mat vi tri" giua trang dai.
			var main = document.getElementById( 'wpds-shell-main' );
			if ( main && typeof main.scrollIntoView === 'function' ) {
				main.scrollIntoView( { behavior: 'smooth', block: 'start' } );
			}
		}

		// Overlay "Đang triển khai..." giua man hinh (09-2026, theo yeu cau truc tiep "khi nhấn
		// deploy -> đang deploy thì hiển thị thanh % đang chạy giữa màn hình"). Form Buoc 6 nop THAT
		// (POST dong bo, khong AJAX — khong doi kien truc nop form da co), server KHONG co co che
		// bao % tien do THAT SU theo tung buoc xu ly, nen thanh o day la 1 THANH DANG (indeterminate):
		// JS tang dan toi ~90% roi DUNG LAI cho o do (khong bao gio tu bao 100%, vi khong biet chinh
		// xac khi nao server xong) — trung thuc hon la bia 1 con so % gia. Trang se dieu huong sang
		// (redirect that su) ngay khi POST xong, luc do overlay nay tu bien mat cung ca trang.
		var deployProgressOverlayEl  = document.getElementById( 'wpds-deploy-progress-overlay' );
		var deployProgressBarFillEl  = document.getElementById( 'wpds-deploy-progress-bar-fill' );
		var deployProgressPercentEl  = document.getElementById( 'wpds-deploy-progress-percent' );
		var deployProgressTimer      = null;
		function showDeployProgressOverlay() {
			if ( ! deployProgressOverlayEl ) {
				return;
			}
			var pct = 0;
			deployProgressOverlayEl.classList.add( 'is-open' );
			if ( deployProgressBarFillEl ) {
				deployProgressBarFillEl.style.width = '0%';
			}
			// 09-2026, theo yeu cau truc tiep "hiển thị số phần trăm đang chạy vào nhé" — hien THEM
			// so % dang doc (cung 1 gia tri voi be rong thanh, KHONG phai 1 nguon rieng) canh thanh
			// tien trinh, van giu dung tinh chat "danh (indeterminate)" da giai thich (chi chay toi
			// ~90%, khong tu bao 100% vi server khong co co che bao % that su tung buoc).
			if ( deployProgressPercentEl ) {
				deployProgressPercentEl.textContent = '0%';
			}
			if ( deployProgressTimer ) {
				clearInterval( deployProgressTimer );
			}
			deployProgressTimer = setInterval( function () {
				// Tang cham dan, "duoi tiem can" toi 90% — buoc tang nho lai khi cang gan 90 (giong
				// thanh tien trinh cua GitHub/Netlify cho cac tac vu khong biet truoc thoi luong).
				pct += Math.max( 0.5, ( 90 - pct ) / 12 );
				if ( pct > 90 ) {
					pct = 90;
				}
				if ( deployProgressBarFillEl ) {
					deployProgressBarFillEl.style.width = pct + '%';
				}
				if ( deployProgressPercentEl ) {
					deployProgressPercentEl.textContent = Math.round( pct ) + '%';
				}
			}, 250 );
		}
		function hideDeployProgressOverlay() {
			if ( deployProgressTimer ) {
				clearInterval( deployProgressTimer );
				deployProgressTimer = null;
			}
			if ( deployProgressOverlayEl ) {
				deployProgressOverlayEl.classList.remove( 'is-open' );
			}
		}

		// Buoc 1 bat buoc nhap "custom_title" (xem Admin_Pages::render_deploy_wizard()) — vi tat ca
		// theme sinh ra deu dung chung 1 anh nen (logo), ten du an la cach duy nhat de phan biet cac
		// theme trong danh sach Giao dien. Chan o phia client truoc, server (Plugin::handle_import_html_submit())
		// van kiem tra lai vi Next chi la nut thuong, khong phai submit that.
		var titleInput = document.getElementById( 'wpds-import-custom-title' );
		var titleError = document.getElementById( 'wpds-import-title-error' );
		function titleIsValid() {
			return ! titleInput || titleInput.value.trim() !== '';
		}
		function clearTitleError() {
			if ( titleInput ) {
				titleInput.classList.remove( 'is-invalid' );
			}
			if ( titleError ) {
				titleError.classList.remove( 'is-visible' );
			}
		}
		if ( titleInput ) {
			titleInput.addEventListener( 'input', clearTitleError );
		}

		document.querySelectorAll( '.wpds-wizard-next' ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				if ( currentStep === 1 && ! titleIsValid() ) {
					titleInput.classList.add( 'is-invalid' );
					if ( titleError ) {
						titleError.classList.add( 'is-visible' );
					}
					titleInput.focus();
					return;
				}
				goTo( currentStep + 1 );
			} );
		} );
		document.querySelectorAll( '.wpds-wizard-back' ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function () { goTo( currentStep - 1 ); } );
		} );
		stepperItems.forEach( function ( li ) {
			li.addEventListener( 'click', function () {
				var n = parseInt( li.getAttribute( 'data-step' ), 10 );
				if ( n <= unlockedStep && panelFor( n ) ) {
					goTo( n );
				}
			} );
		} );

		// Buoc 5 "Xem truoc" (6 buoc tu khi gop buoc 1+2 cu thanh 1 "Tao du an"): iframe dung
		// data-src (khong phai src) de KHONG goi Plugin::handle_preview_import() tru khi nguoi dung
		// THAT SU mo den buoc nay — tranh 1 request server thua cho nguoi khong bao gio xem den buoc
		// Preview.
		//
		// 09-2026, fix that (bao loi kem anh chup "vẫn lỗi" — preview van hien HTML khong style SAU
		// CA 2 lan va server o Plugin::rewrite_preview_asset_urls()/rewrite_css_asset_urls()): da mo
		// phong lai CHINH XAC 2 ham do bang du lieu THAT tai truc tiep tu server qua FTP (file zip
		// "Vivian Crochet" nguoi dung dang test) — server tra ve dung 100%, khong con loi. Bug that
		// nam o CLIENT: (1) bien "previewLoaded" khoa VINH VIEN sau lan dau — quay lai Buoc 5 lan 2
		// (vd tu nut "Xem lại" o Buoc 6, hoac di toi lui giua cac buoc) KHONG lam gi ca, iframe tiep
		// tuc hien nguyen noi dung CU (rat co the la ban chup TRUOC khi 2 ban va server len live);
		// (2) nut "Tải lại" chi lam `frame.src = frame.src` — gan lai DUNG chuoi URL hien co: nhieu
		// trinh duyet (Chrome trong do) coi day la "khong doi" va BO QUA dieu huong/khong fetch lai
		// that su, du server da gui nocache_headers() day du (khong phai loi cache HTTP — loi o buoc
		// dieu huong cua chinh trinh duyet). Sua ca 2: bo han khoa "previewLoaded" (luon nap lai MOI
		// khi that su vao Buoc 5) va luon gan 1 tham so cache-busting rieng ("_ts=" + Date.now()) moi
		// lan set src — dam bao chuoi URL luon KHAC voi lan truoc, buoc trinh duyet fetch lai that su.
		var previewLoadingEl = document.getElementById( 'wpds-preview5-loading' );
		function reloadPreviewFrame( frame ) {
			if ( ! frame || ! frame.dataset.src ) {
				return;
			}
			var url = frame.dataset.src.replace( /([?&])_ts=\d+(&|$)/, '$1' ).replace( /[?&]$/, '' );
			url += ( url.indexOf( '?' ) === -1 ? '?' : '&' ) + '_ts=' + Date.now();
			// 09-2026 (redesign Bước 5 "Xem trước", theo yeu cau kem anh mau) — THEM (khong doi
			// src/sandbox/data-src that su) 1 overlay "Đang tải bản xem trước..." tu an khi iframe
			// bao 'load' xong — su kien 'load' cua <iframe> LUON ban ra du noi dung ben trong la gi
			// (ke ca trang loi tu server), nen an toan/dang tin cay de lam dieu kien AN loading, hoan
			// toan khong dung/sua toi Plugin::handle_preview_import() hay logic tao preview nao.
			if ( previewLoadingEl ) {
				previewLoadingEl.hidden = false;
				frame.addEventListener( 'load', function () { previewLoadingEl.hidden = true; }, { once: true } );
			}
			frame.src = url;
		}
		function maybeLoadPreview( n ) {
			if ( n !== 5 ) {
				return;
			}
			var panel = panelFor( 5 );
			var frame = panel && panel.querySelector( '.wpds-ui-preview-frame[data-src]' );
			reloadPreviewFrame( frame );
		}

		// Nut chon thiet bi (Desktop/Tablet/Mobile) — chuyen sang WPDS_UI.initAll()/initPreviewToolbar()
		// dung chung trong wpds-ui.js (moi trang co [data-wpds-preview-group] deu dung duoc, khong chi
		// rieng trang nay nua) — xem assets/js/wpds-ui.js, khong con dinh nghia rieng o day.

		// Redesign Bước 5 "Xem trước" (09-2026) — 2 nut THEM MOI hoan toan (khong lien quan preview
		// engine/API): "Tải lại" dung chung reloadPreviewFrame() o tren (cache-busting that su, xem
		// comment fix that ngay phia tren) thay vi `frame.src = frame.src` cu (khong dang tin cay),
		// va "Toàn màn hình" dung Fullscreen API chuan cua trinh duyet tren CHINH khung
		// .wpds-preview5-browser (khong dung API/backend nao moi).
		var previewReloadBtn = document.getElementById( 'wpds-preview5-reload-btn' );
		if ( previewReloadBtn ) {
			previewReloadBtn.addEventListener( 'click', function () {
				var panel = panelFor( 5 );
				var frame = panel && panel.querySelector( '.wpds-ui-preview-frame[data-src]' );
				reloadPreviewFrame( frame );
			} );
		}
		var previewFsBtn = document.getElementById( 'wpds-preview5-fullscreen-btn' );
		if ( previewFsBtn ) {
			previewFsBtn.addEventListener( 'click', function () {
				var browserEl = previewFsBtn.closest( '.wpds-preview5-browser' );
				if ( ! browserEl ) { return; }
				if ( document.fullscreenElement || document.webkitFullscreenElement ) {
					( document.exitFullscreen || document.webkitExitFullscreen ).call( document );
				} else if ( browserEl.requestFullscreen ) {
					browserEl.requestFullscreen();
				} else if ( browserEl.webkitRequestFullscreen ) {
					browserEl.webkitRequestFullscreen();
				}
			} );
		}

		// "Chọn file khác & kiểm tra lại" (#wpds-import-recheck-btn) — DA XOA HAN 09-2026, theo yeu cau
		// truc tiep "bỏ luôn chức năng Chọn file khác & kiểm tra lại nhé" (di kem fix 0.48.2 khien nut
		// submit that "Tải lên & Phân tích" LUON hien san o buoc 2, lam nut rieng nay du thua). Bug
		// "field required bi [hidden] chan submit am tham" tung gap voi nut do van con lien quan toi
		// mainSubmitBtn ben duoi (nam CHUNG buoc 2 voi input file required nen KHONG con bi bug nay).

		// Nut submit that "Tai len & Phan tich" nam CHUNG buoc 2 ("Tai len HTML") voi input file
		// required — 2 phan tu nay o CUNG 1 buoc nen luon cung an/hien voi nhau, khong can dua ve buoc 2
		// truoc khi submit. Van goi goTo(2) o day nhu 1 lop phong ho re tien — vo hai neu da dung san o
		// buoc 2, tranh lap lai loai bug "field required bi [hidden] chan submit am tham" (WP core/
		// trinh duyet AM THAM chan submit 1 form co field required dang bi an CSS, khong loi/canh bao
		// gi nguoi dung thay) neu sau nay co ai di doi lai vi tri nut nay.
		var mainSubmitBtn = document.getElementById( 'wpds-import-submit-btn' );
		if ( mainSubmitBtn ) {
			mainSubmitBtn.addEventListener( 'click', function () { goTo( 2 ); } );
		}

		// Nut o thanh "Meo" cuoi trang — dua thang ve buoc "Tai len HTML" (buoc 2).
		var tipBarBtn = document.getElementById( 'wpds-tip-bar-upload-btn' );
		if ( tipBarBtn ) {
			tipBarBtn.addEventListener( 'click', function () { goTo( 2 ); } );
		}

		// Enter trong 1 input text cua buoc dang mo se kich hoat "implicit submission" cua trinh
		// duyet nham DUNG nut submit dau tien cua CUNG form (co the la 1 nut dang bi an o buoc khac,
		// vd nut "Chon file khac" o tren khi dang o buoc 1) thay vi y nguoi dung la "sang buoc ke" —
		// uu tien bam "Tiếp tục" cua CHINH buoc dang mo neu co.
		document.querySelectorAll( '.wpds-wizard-step input[type="text"]' ).forEach( function ( input ) {
			input.addEventListener( 'keydown', function ( e ) {
				if ( e.key !== 'Enter' ) { return; }
				var panel = input.closest( '.wpds-wizard-step' );
				var nextBtn = panel && panel.querySelector( '.wpds-wizard-next' );
				if ( nextBtn ) {
					e.preventDefault();
					nextBtn.click();
				}
			} );
		} );

		// 09-2026, phoi hop voi admin-import-html.js: khi Buoc 2 dang o trang thai "Đã tải lên trước đó"
		// va nguoi dung bam "Tải lên & Phân tích" MA KHONG chon file moi, script do se preventDefault()
		// form that + ban 1 custom event thay vi nop lai server (khong gi thay doi, khoi can round-trip
		// thua). Nghe event o day de dieu huong client-side y het cac nut khac (mainSubmitBtn/tipBarBtn).
		document.addEventListener( 'wpds:goto-step', function ( e ) {
			goTo( e.detail );
		} );

		// 09-2026, theo yeu cau truc tiep (modal "Xem prompt mẫu", Bước 1) — v1 dung 1 o nhap RIENG chi
		// thay [placeholder], nhung phan hoi truc tiep ngay sau do "muốn kiểu classic editor luôn, chủ
		// động sửa chứ không phải dạng này": nut "Chỉnh sửa thông tin" gio TRUC TIEP mo/khoa thuoc tinh
		// readonly cua CHINH textarea — sua tu do BAT KY doan nao trong noi dung nhu 1 textarea binh
		// thuong (khong con o nhap/nut Áp dụng phu). Mo khoa xong tu chon san doan [trong ngoặc vuông]
		// (neu con) de go de len ngay, nhung khong bat buoc dung dung vi tri do. "Đặt lại" luon khoi
		// phuc dung nguyen van GOC (luu 1 lan luc trang tai xong) + khoa lai readonly. KHONG dung/sua
		// co che copy/clipboard nao.
		document.querySelectorAll( '.wpds-ai-prompt-edit-btn' ).forEach( function ( btn ) {
			var targetSel = btn.getAttribute( 'data-wpds-ai-edit-target' );
			var textarea = targetSel && document.querySelector( targetSel );
			if ( ! textarea ) { return; }
			var originalValue = textarea.value;
			var resetBtn = document.querySelector( '.wpds-ai-prompt-reset-btn[data-wpds-ai-edit-target="' + targetSel + '"]' );

			function enterEditMode() {
				textarea.readOnly = false;
				btn.classList.add( 'is-editing' );
				textarea.focus();
				var m = textarea.value.match( /\[[^\]]*\]/ );
				if ( m ) {
					textarea.setSelectionRange( m.index, m.index + m[ 0 ].length );
				}
			}
			function exitEditMode() {
				textarea.readOnly = true;
				btn.classList.remove( 'is-editing' );
			}

			btn.addEventListener( 'click', function () {
				if ( textarea.readOnly ) { enterEditMode(); } else { exitEditMode(); }
			} );
			// readonly (chua bam Chỉnh sửa): click chi de chon toan bo de copy nhanh, giu hanh vi cu.
			// Dang sua (khong readonly): click hoat dong y het textarea binh thuong (dat con tro), KHONG
			// tu select-all nua — tranh ghi de moi lan bam chuot trong luc dang go.
			textarea.addEventListener( 'click', function () {
				if ( textarea.readOnly ) { textarea.select(); }
			} );
			if ( resetBtn ) {
				resetBtn.addEventListener( 'click', function () {
					textarea.value = originalValue;
					exitEditMode();
				} );
			}
		} );

		// 09-2026, theo yeu cau truc tiep (kem anh mau tham chieu, spec 37 muc) "Bước 6 phải trở thành
		// REVIEW & DEPLOY DASHBOARD" — 2 muc "Trang chủ website"/"Tính năng mở rộng" nguoi dung chon o
		// Buoc 4 CHUA duoc submit len server luc Buoc 6 dang mo (Buoc 4+5+6 dung CHUNG 1 form, chi
		// #wpds-deploy-form that su nop khi bam "Deploy Now") — PHP KHONG the biet duoc luc render trang.
		// Ham nay doc THANG tu DOM Buoc 4 (input:checked that su dang co) moi lan Buoc 6 duoc mo (goTo(6)
		// o tren) HOAC moi lan nguoi dung doi lua chon (lang nghe 'change' ben duoi) — dam bao Buoc 6 LUON
		// khop dung voi lua chon HIEN TAI, dung yeu cau "Nếu user thay đổi Step 4: Step 6 phải cập nhật".
		var WPDS_CHECK_SVG = '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>';
		function setSummary( key, text ) {
			document.querySelectorAll( '[data-wpds-summary="' + key + '"]' ).forEach( function ( el ) {
				el.textContent = text;
			} );
		}
		function updateDeploySummary() {
			var panel4 = panelFor( 4 );
			// Trang chu — doc radio input[name="front_page_key"]:checked (rong = "khong dat trang chu",
			// dung y het gia tri PHP da dung o Buoc 4).
			var homeChecked = panel4 && panel4.querySelector( 'input[name="front_page_key"]:checked' );
			var hasHome = !! ( homeChecked && homeChecked.value !== '' );
			if ( hasHome ) {
				var homeLabel = homeChecked.closest( 'label' );
				var homeTitleEl = homeLabel && homeLabel.querySelector( 'strong' );
				var homeSlugEl = homeLabel && homeLabel.querySelector( 'code' );
				var homeTitle = homeTitleEl ? homeTitleEl.textContent : '';
				setSummary( 'homepage-title', homeTitle );
				setSummary( 'homepage-slug', homeSlugEl ? homeSlugEl.textContent : '' );
				setSummary( 'homepage-badge', 'Đã đặt làm trang chủ' );
				setSummary( 'homepage-title-short', homeTitle );
			} else {
				setSummary( 'homepage-title', 'Không đặt trang chủ' );
				setSummary( 'homepage-slug', '' );
				setSummary( 'homepage-badge', '' );
				setSummary( 'homepage-title-short', 'Không đặt trang chủ' );
			}
			// Tinh nang mo rong — doc TAT CA checkbox[name="deploy_options[]"]:checked, kem bien the
			// (select "variant" trong khoi .wpds-import-suboptions ngay sau, neu co).
			var checkedFeatures = panel4 ? Array.prototype.slice.call( panel4.querySelectorAll( 'input[name="deploy_options[]"]:checked' ) ) : [];
			var countText = checkedFeatures.length ? checkedFeatures.length + ' tính năng' : '';
			setSummary( 'features-badge', countText );
			setSummary( 'features-badge-short', checkedFeatures.length ? countText : 'Không có' );
			document.querySelectorAll( '[data-wpds-summary="features-empty"]' ).forEach( function ( el ) {
				el.hidden = checkedFeatures.length > 0;
			} );
			document.querySelectorAll( '[data-wpds-summary="features-list"]' ).forEach( function ( listEl ) {
				listEl.innerHTML = '';
				checkedFeatures.forEach( function ( cb ) {
					var featLabel = cb.closest( 'label' );
					var titleEl = featLabel && featLabel.querySelector( '.wpds-ui-card-toggle-title' );
					var titleText = titleEl ? titleEl.textContent : '';
					var optKey = cb.getAttribute( 'data-wpds-option' );
					var sub = optKey && panel4.querySelector( '.wpds-import-suboptions[data-suboptions-for="' + optKey + '"]' );
					var variantSelect = sub && sub.querySelector( 'select[name*="[variant]"]' );
					var variantText = ( variantSelect && variantSelect.selectedIndex > -1 ) ? variantSelect.options[ variantSelect.selectedIndex ].textContent : '';
					var li = document.createElement( 'li' );
					li.insertAdjacentHTML( 'beforeend', WPDS_CHECK_SVG );
					var titleSpan = document.createElement( 'span' );
					titleSpan.textContent = titleText;
					li.appendChild( titleSpan );
					if ( variantText ) {
						var variantSpan = document.createElement( 'span' );
						variantSpan.textContent = variantText;
						li.appendChild( variantSpan );
					}
					listEl.appendChild( li );
				} );
			} );
		}
		// Doi lua chon o Buoc 4 (dang dung/dang xem lai qua nut "Quay lại") cap nhat Buoc 6 NGAY, khong
		// can doi den luc bam "Tiếp tục" nhieu lan qua lai.
		document.addEventListener( 'change', function ( e ) {
			if ( e.target && ( e.target.name === 'front_page_key' || e.target.name === 'deploy_options[]' || ( e.target.name && e.target.name.indexOf( '[variant]' ) !== -1 ) ) ) {
				updateDeploySummary();
			}
		} );
		// "Xem lại" (Buoc 6, the "Xem trước") — chuyen ve Buoc 5 bang DUNG custom event da co san
		// ('wpds:goto-step', xem admin-import-html.js) thay vi viet lai logic preview rieng.
		var previewAgainBtn = document.getElementById( 'wpds-deploy6-preview-again' );
		if ( previewAgainBtn ) {
			previewAgainBtn.addEventListener( 'click', function () {
				document.dispatchEvent( new CustomEvent( 'wpds:goto-step', { detail: 5 } ) );
			} );
		}
		// Nut "Deploy Now" — 2 lop:
		// 1. Hoi xac nhan 1 lan (tai dung DUNG hop thoai chung window.wpdsConfirm() — cung co che voi
		//    file "wpds-confirm.js" enqueue toan site — voi 1 tom tat DOC THAT tu DOM luc bam, khong bia
		//    so nao) truoc khi nop that, dung y yeu cau "hiển thị summary ngắn" cho popup xac nhan.
		// 2. Sau khi dong y, form nop that (POST tai lai trang thuong, khong AJAX) nen khoa nut + doi chu
		//    tranh bam 2 lan trong luc cho phan hoi, cung 1 ky thuat da dung cho nut submit Buoc 2.
		var deploySubmitBtn = document.getElementById( 'wpds-deploy6-submit-btn' );
		if ( deploySubmitBtn ) {
			var deploySubmitOriginalHtml = deploySubmitBtn.innerHTML;
			var deployForm = deploySubmitBtn.closest( 'form' );
			var deployConfirmed = false;
			if ( deployForm ) {
				deployForm.addEventListener( 'submit', function ( e ) {
					if ( ! deployConfirmed && window.wpdsConfirm ) {
						e.preventDefault();
						// 09-2026, theo yeu cau truc tiep rut gon Bước 6 (chi con "Tổng quan dự án") — 2 dong
						// dem nay TRUOC DAY doc tu markup ".wpds-deploy6-pages-list"/
						// "[data-wpds-summary=features-list]" (Card "Các trang sẽ được triển khai"/"Tính
						// năng mở rộng", CA 2 DA XOA cung dot rut gon). Doi sang: so trang doc tu
						// data-page-count tren #wpds-wizard-stepper (PHP render san, van la $wpds_pages_found
						// THAT, khong bia — xem render_deploy_wizard()).
						// 09-2026, theo yeu cau truc tiep tiep theo "không sử dụng chức năng template nữa" —
						// bo han "· N tính năng mở rộng" khoi cau xac nhan.
						var wpdsStepperEl = document.getElementById( 'wpds-wizard-stepper' );
						var pageCount = wpdsStepperEl ? ( parseInt( wpdsStepperEl.getAttribute( 'data-page-count' ), 10 ) || 0 ) : 0;
						window.wpdsConfirm( {
							title: 'Xác nhận triển khai',
							message: 'Bạn có chắc chắn muốn triển khai website này không? (' + pageCount + ' trang)',
							okLabel: 'Deploy Now',
							cancelLabel: 'Huỷ',
							tone: 'primary',
							onOk: function () {
								deployConfirmed = true;
								window.wpdsUnsavedGuard.disarm();
								// Sap deploy that su — khong con can ban nhap cau hinh luu tam nay nua
								// (transient server-side cung se bi xoa ngay sau khi deploy xong, xem
								// Plugin::handle_deploy_submit()).
								try {
									var wpdsStepperEl = document.getElementById( 'wpds-wizard-stepper' );
									var wpdsKey = wpdsStepperEl ? wpdsStepperEl.getAttribute( 'data-import-key' ) : '';
									if ( wpdsKey ) {
										sessionStorage.removeItem( 'wpds_step4_state_' + wpdsKey );
									}
								} catch ( e ) { /* noop */ }
								if ( typeof deployForm.requestSubmit === 'function' ) {
									deployForm.requestSubmit( deploySubmitBtn );
								} else {
									deployForm.submit();
								}
							}
						} );
						return;
					}
					deploySubmitBtn.disabled = true;
					deploySubmitBtn.textContent = 'Đang deploy...';
					showDeployProgressOverlay();
				} );
			}
			window.addEventListener( 'pageshow', function () {
				deploySubmitBtn.disabled = false;
				deploySubmitBtn.innerHTML = deploySubmitOriginalHtml;
				hideDeployProgressOverlay();
			} );
		}

		// Tu dong LUU + de nghi KHOI PHUC lua chon Buoc 4 "Tùy chọn" qua sessionStorage (09-2026,
		// theo bao loi truc tiep "tới bước 5 mà tôi lỡ F5... mất hết nội dung đã cấu hình deploy" —
		// va yeu cau truc tiep tiep theo "sửa lại đi code mới" sau khi da giai thich hop thoai
		// beforeunload cua trinh duyet KHONG the tu ve giao dien rieng). Day la huong xu ly THAT SU
		// giai quyet duoc van de goc (mat du lieu) thay vi chi CANH BAO truoc khi mat — F5 van xay
		// ra binh thuong (khong con chan gi ca o day), nhung ngay khi trang tai lai, 1 hop thoai
		// TU VE GIAO DIEN RIENG (dung window.wpdsConfirm() y het cac hop thoai khac trong plugin,
		// nen TRANG trong the/mau sac giong toan bo he thong — dung y "giao diện giữa màn hình nền
		// màu trắng") hoi co muon khoi phuc lai dung cac lua chon (tinh nang mo rong/trang chu/
		// variant...) da chon truoc do hay khong.
		var wpdsDeployForm = document.getElementById( 'wpds-deploy-form' );
		var wpdsImportKey = stepper.getAttribute( 'data-import-key' ) || '';
		var wpdsStep4StorageKey = wpdsImportKey ? ( 'wpds_step4_state_' + wpdsImportKey ) : '';

		function saveStep4State() {
			if ( ! wpdsStep4StorageKey || ! wpdsDeployForm || typeof FormData === 'undefined' ) {
				return;
			}
			var fd = new FormData( wpdsDeployForm );
			var obj = {};
			fd.forEach( function ( value, key ) {
				if ( Object.prototype.hasOwnProperty.call( obj, key ) ) {
					if ( ! Array.isArray( obj[ key ] ) ) {
						obj[ key ] = [ obj[ key ] ];
					}
					obj[ key ].push( value );
				} else {
					obj[ key ] = value;
				}
			} );
			try {
				sessionStorage.setItem( wpdsStep4StorageKey, JSON.stringify( obj ) );
			} catch ( e ) { /* sessionStorage co the bi chan (che do rieng tu) — bo qua, khong phai loi nghiem trong */ }
		}

		function restoreStep4State() {
			if ( ! wpdsStep4StorageKey || ! wpdsDeployForm ) {
				return;
			}
			var raw;
			try {
				raw = sessionStorage.getItem( wpdsStep4StorageKey );
			} catch ( e ) {
				return;
			}
			if ( ! raw ) {
				return;
			}
			var obj;
			try {
				obj = JSON.parse( raw );
			} catch ( e ) {
				return;
			}
			// deploy_options[] la checkbox nhieu gia tri — FormData CHI chua cac o DA TICK, nen bo
			// tick het truoc roi tick lai dung theo du lieu da luu (thieu trong du lieu luu = bo tick).
			var checkboxes = wpdsDeployForm.querySelectorAll( 'input[name="deploy_options[]"]' );
			Array.prototype.forEach.call( checkboxes, function ( cb ) { cb.checked = false; } );
			var savedOptions = obj[ 'deploy_options[]' ];
			if ( savedOptions ) {
				var arr = Array.isArray( savedOptions ) ? savedOptions : [ savedOptions ];
				Array.prototype.forEach.call( checkboxes, function ( cb ) {
					if ( arr.indexOf( cb.value ) !== -1 ) {
						cb.checked = true;
					}
				} );
			}
			Object.keys( obj ).forEach( function ( name ) {
				if ( name === 'deploy_options[]' ) {
					return;
				}
				var val = obj[ name ];
				if ( Array.isArray( val ) ) {
					val = val[ 0 ];
				}
				var els = wpdsDeployForm.querySelectorAll( '[name="' + name + '"]' );
				Array.prototype.forEach.call( els, function ( el ) {
					if ( el.type === 'radio' || el.type === 'checkbox' ) {
						el.checked = ( el.value === val );
					} else {
						el.value = val;
					}
				} );
			} );
			// Bao cac listener change da co san (vd an/hien khoi suboptions theo checkbox/variant) —
			// khong tu viet lai logic do o day, chi bao "co gi đó vua doi" cho chinh no tu chay.
			var changedInputs = wpdsDeployForm.querySelectorAll( 'input[name="deploy_options[]"], input[name="front_page_key"], select' );
			Array.prototype.forEach.call( changedInputs, function ( el ) {
				el.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			} );
		}

		if ( wpdsDeployForm && wpdsStep4StorageKey ) {
			wpdsDeployForm.addEventListener( 'change', function ( e ) {
				// Chi luu khi thay doi THAT SU thuoc pham vi Buoc 4 (deploy_options/front_page_key/
				// deploy_option_config) — form nay con bao ca nut submit Buoc 6, khong lien quan.
				if ( e.target && e.target.name && /^(deploy_options\[\]|front_page_key|deploy_option_config\[)/.test( e.target.name ) ) {
					saveStep4State();
				}
			} );

			var wpdsHasSavedStep4 = false;
			try {
				wpdsHasSavedStep4 = !! sessionStorage.getItem( wpdsStep4StorageKey );
			} catch ( e ) { /* noop */ }

			if ( wpdsHasSavedStep4 && window.wpdsConfirm ) {
				window.wpdsConfirm( {
					title: 'Khôi phục cấu hình đã chọn?',
					message: 'Phát hiện cấu hình Tùy chọn (tính năng mở rộng, trang chủ, biến thể...) bạn đã chọn trước khi trang được tải lại. Bạn có muốn khôi phục lại không?',
					okLabel: 'Khôi phục',
					cancelLabel: 'Bỏ qua, dùng mặc định',
					tone: 'primary',
					// LUU Y: window.wpdsConfirm() (wpds-confirm.js) CHI ho tro onOk, khong co onCancel —
					// neu nguoi dung bam "Bỏ qua" thi du lieu da luu van con nguyen trong
					// sessionStorage cho lan F5 SAU (khong hai gi, chi la se hoi lai lan nua — tu
					// don khi deploy that su thanh cong, xem disarm() trong khoi Deploy Now o tren).
					onOk: function () {
						restoreStep4State();
						goTo( 4 );
					}
				} );
			}
		}

		goTo( initialStep );
	} );
} )();
