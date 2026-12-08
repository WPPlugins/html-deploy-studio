/**
 * HTML Deploy Studio — hộp thoại Xác nhận (thay confirm() gốc của trình duyệt).
 *
 * Vanilla JS thuan, KHONG phu thuoc wpds-ui.js lan jQuery — xem ly do o dau wpds-confirm.css:
 * cac form can xac nhan nam ca trong man hinh WPDS lan trong banner admin_notices in ra o MOI
 * trang wp-admin, nen cap file nay duoc enqueue toan bo admin va phai chay doc lap.
 *
 * Cach dung (khai bao trong PHP, KHONG viet onsubmit/JS rieng):
 *   <form ... data-wpds-confirm="Câu hỏi hiển thị trong hộp thoại"
 *              data-wpds-confirm-title="Tiêu đề"        (tuy chon, mac dinh "Xác nhận")
 *              data-wpds-confirm-ok="Nhãn nút đồng ý"   (tuy chon, mac dinh "Xác nhận")
 *              data-wpds-confirm-tone="danger|warning|primary">  (tuy chon, mac dinh "primary")
 * Ho tro ca <a data-wpds-confirm="..."> (xac nhan xong moi chuyen trang).
 *
 * Chan o pha CAPTURE de chay TRUOC moi listener submit khac; khi nguoi dung bam dong y thi danh
 * dau form da xac nhan roi goi requestSubmit() lai — lan nay handler thay co danh dau nen cho qua.
 * requestSubmit() (khong phai submit()) de giu nguyen nut submit da bam + cac rang buoc HTML5.
 */
( function () {
	'use strict';

	var ICON_PATHS = {
		danger: '<path d="M3 6h18"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/>',
		warning: '<path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
		primary: '<circle cx="12" cy="12" r="9"/><path d="M12 8v5"/><path d="M12 16h.01"/>'
	};

	var overlay = null;
	var els = {};
	// 09-2026, theo yeu cau truc tiep (form Bước 2 "Thay đổi file" — bam Huỷ phai TU KHOI PHUC lai
	// hien thi file CU da tai truoc do, khong chi dong hop thoai suong) — them onCancel, TUY CHON,
	// KHONG bat buoc: MOI noi dang goi window.wpdsConfirm()/data-wpds-confirm cu (khong truyen
	// onCancel) van hoat dong y het truoc gio, chi don gian onCancel = null → khong lam gi khi huy.
	var state = { onOk: null, onCancel: null, trigger: null };

	function build() {
		if ( overlay ) { return; }

		overlay = document.createElement( 'div' );
		overlay.className = 'wpds-confirm-overlay';
		overlay.hidden = true;
		overlay.innerHTML =
			'<div class="wpds-confirm wpds-confirm-tone-primary" role="alertdialog" aria-modal="true"' +
			' aria-labelledby="wpds-confirm-title" aria-describedby="wpds-confirm-message">' +
				'<div class="wpds-confirm-icon" aria-hidden="true"></div>' +
				'<h2 class="wpds-confirm-title" id="wpds-confirm-title"></h2>' +
				'<p class="wpds-confirm-message" id="wpds-confirm-message"></p>' +
				'<div class="wpds-confirm-actions">' +
					'<button type="button" class="wpds-confirm-btn wpds-confirm-btn-ghost" data-wpds-confirm-cancel></button>' +
					'<button type="button" class="wpds-confirm-btn" data-wpds-confirm-ok></button>' +
				'</div>' +
			'</div>';

		els.box    = overlay.querySelector( '.wpds-confirm' );
		els.icon   = overlay.querySelector( '.wpds-confirm-icon' );
		els.title  = overlay.querySelector( '.wpds-confirm-title' );
		els.msg    = overlay.querySelector( '.wpds-confirm-message' );
		els.cancel = overlay.querySelector( '[data-wpds-confirm-cancel]' );
		els.ok     = overlay.querySelector( '[data-wpds-confirm-ok]' );

		els.cancel.addEventListener( 'click', dismiss );
		els.ok.addEventListener( 'click', function () {
			var run = state.onOk;
			close();
			if ( run ) { run(); }
		} );
		// Bam ra vung toi ben ngoai = huy (giong moi hop thoai quen thuoc); bam trong hop thi khong.
		overlay.addEventListener( 'mousedown', function ( e ) {
			if ( e.target === overlay ) { dismiss(); }
		} );

		document.body.appendChild( overlay );
	}

	function open( opts ) {
		build();

		var tone = ICON_PATHS[ opts.tone ] ? opts.tone : 'primary';
		els.box.className = 'wpds-confirm wpds-confirm-tone-' + tone;
		els.icon.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"' +
			' stroke-linecap="round" stroke-linejoin="round">' + ICON_PATHS[ tone ] + '</svg>';
		els.title.textContent  = opts.title || 'Xác nhận';
		els.msg.textContent    = opts.message || '';
		els.cancel.textContent = opts.cancelLabel || 'Hủy';
		els.ok.textContent     = opts.okLabel || 'Xác nhận';
		els.ok.className = 'wpds-confirm-btn wpds-confirm-btn-' + ( tone === 'primary' ? 'primary' : tone );

		state.onOk     = opts.onOk || null;
		state.onCancel = opts.onCancel || null;
		state.trigger  = document.activeElement;

		overlay.hidden = false;
		document.documentElement.style.overflow = 'hidden';
		// Hanh dong pha huy (danh sach danger) mac dinh do sang nut HUY — de lo tay Enter thi khong
		// mat du lieu; cac hanh dong con lai do sang nut dong y cho nhanh.
		( tone === 'danger' ? els.cancel : els.ok ).focus();
	}

	function close() {
		if ( ! overlay || overlay.hidden ) { return; }
		overlay.hidden = true;
		document.documentElement.style.overflow = '';
		state.onOk = null;
		state.onCancel = null;
		if ( state.trigger && typeof state.trigger.focus === 'function' ) { state.trigger.focus(); }
		state.trigger = null;
	}
	// Dung cho MOI duong huy that su (nut Huỷ, phim Esc, bam ra ngoai) — khac voi close() thuong
	// (dung o nhanh OK, tu no chay callback rieng), goi state.onCancel TRUOC KHI state bi close()
	// xoa sach.
	function dismiss() {
		var run = state.onCancel;
		close();
		if ( run ) { run(); }
	}

	function isOpen() { return overlay && ! overlay.hidden; }

	// Esc = huy; Tab bi giam giua 2 nut (hop thoai chi co 2 diem dung nen khong can trap phuc tap).
	document.addEventListener( 'keydown', function ( e ) {
		if ( ! isOpen() ) { return; }
		if ( e.key === 'Escape' ) {
			e.preventDefault();
			dismiss();
			return;
		}
		if ( e.key !== 'Tab' ) { return; }
		e.preventDefault();
		( document.activeElement === els.ok ? els.cancel : els.ok ).focus();
	} );

	function optsFrom( el, onOk ) {
		return {
			message:     el.getAttribute( 'data-wpds-confirm' ) || '',
			title:       el.getAttribute( 'data-wpds-confirm-title' ) || '',
			okLabel:     el.getAttribute( 'data-wpds-confirm-ok' ) || '',
			// Doi nhan nut huy khi "Hủy" de bi doc nhap nhang voi chinh hanh dong (vd hop thoai
			// "Hủy kích hoạt theme" thi nut huy nen la "Giữ nguyên", khong phai "Hủy").
			cancelLabel: el.getAttribute( 'data-wpds-confirm-cancel' ) || '',
			tone:        el.getAttribute( 'data-wpds-confirm-tone' ) || 'primary',
			onOk:        onOk
		};
	}

	document.addEventListener( 'submit', function ( e ) {
		var form = e.target;
		if ( ! form || ! form.matches || ! form.matches( 'form[data-wpds-confirm]' ) ) { return; }
		if ( form.getAttribute( 'data-wpds-confirmed' ) === '1' ) {
			form.removeAttribute( 'data-wpds-confirmed' );
			return;
		}

		var submitter = e.submitter || null;
		e.preventDefault();
		e.stopPropagation();

		open( optsFrom( form, function () {
			form.setAttribute( 'data-wpds-confirmed', '1' );
			if ( typeof form.requestSubmit === 'function' ) {
				form.requestSubmit( submitter && submitter.form === form ? submitter : undefined );
			} else {
				form.submit(); // trinh duyet cu: bo qua submitter, cac form o day khong doc name nut submit.
			}
		} ) );
	}, true );

	document.addEventListener( 'click', function ( e ) {
		if ( ! e.target.closest ) { return; }
		var link = e.target.closest( 'a[data-wpds-confirm]' );
		if ( ! link ) { return; }
		e.preventDefault();
		open( optsFrom( link, function () {
			if ( link.target === '_blank' ) { window.open( link.href, '_blank', 'noopener' ); }
			else { window.location.href = link.href; }
		} ) );
	} );

	// Mo bang JS o noi khong tien gan thuoc tinh (vd script in giua trang): wpdsConfirm({...}).
	window.wpdsConfirm = open;
}() );
