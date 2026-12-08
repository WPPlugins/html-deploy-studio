/**
 * HTML Deploy Studio — Live Canvas, tab "Lịch sử" (thay cho tab "Gợi ý" chặng D cũ).
 *
 * Chỉ ĐỌC/GỌI LẠI 2 route REST đã có sẵn từ trước (Field_REST_Controller):
 *   GET  /page/{id}/history                       — danh sách các lần sửa gần đây
 *   POST /page/{id}/history/{history_id}/restore   — lùi các ô về giá trị trước lần sửa đó
 * Backend đã ghi lịch sử cho CẢ sửa tay lẫn AI sửa từ trước (push_history() chạy trong cả 2 đường
 * ghi) — module này chỉ là UI mới cho dữ liệu vốn đã có sẵn.
 *
 * Phụ thuộc: window.WPDSCanvas (bus của wpds-live-canvas.js). Khởi tạo LƯỜI BIẾNG — chỉ khi người
 * dùng bấm vào tab "Lịch sử" lần đầu (giống cách tab "Chat" của wpds-ai-panel.js làm).
 */
( function () {
	'use strict';

	var booted = false;
	var bus    = null;
	var root   = null;   // [data-wpds-ai-history-root]
	var listEl = null;

	var SOURCE_LABELS = {
		ai:      'AI Copilot sửa',
		restore: 'Khôi phục',
		user:    'Bạn sửa'
	};

	function el( tag, cls, text ) {
		return bus.el( tag, cls, text );
	}

	function button( cls, text, onClick ) {
		var b = el( 'button', cls, text );
		b.type = 'button';
		b.addEventListener( 'click', onClick );
		return b;
	}

	function toast( message, type ) {
		if ( bus.toast ) { bus.toast( message, type ); }
	}

	/** Giống hệt pattern confirmThen() lặp lại ở wpds-canvas-editor.js / wpds-code-editor.js. */
	function confirmThen( opts, onOk ) {
		if ( typeof window.wpdsConfirm === 'function' ) {
			opts.onOk = onOk;
			window.wpdsConfirm( opts );
			return;
		}
		if ( window.confirm( opts.message ) ) { onOk(); } // phpcs:ignore WordPress.WP.Capabilities -- du phong khi wpds-confirm.js chua kip nap.
	}

	function formatTime( mysql ) {
		// current_time('mysql') dang "YYYY-MM-DD HH:MM:SS" — doi sang "HH:MM DD/MM/YYYY" cho de doc,
		// khong dung Date() parse thang vi Safari cu khong hieu dang co dau cach thay vi "T".
		var m = /^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/.exec( String( mysql || '' ) );
		if ( ! m ) { return String( mysql || '' ); }
		return m[4] + ':' + m[5] + ' ' + m[3] + '/' + m[2] + '/' + m[1];
	}

	function renderLoading() {
		listEl.textContent = '';
		for ( var i = 0; i < 3; i++ ) {
			listEl.appendChild( el( 'div', 'wpds-ui-skeleton wpds-aihist-skeleton' ) );
		}
	}

	function renderError( message ) {
		listEl.textContent = '';
		var state = el( 'div', 'wpds-ui-state wpds-ui-state-error' );
		state.appendChild( el( 'div', 'wpds-ui-state-icon', '⚠️' ) );
		state.appendChild( el( 'div', 'wpds-ui-state-title', 'Chưa tải được lịch sử' ) );
		state.appendChild( el( 'p', null, message ) );
		state.appendChild( button( 'wpds-ui-btn', 'Thử lại', load ) );
		listEl.appendChild( state );
	}

	function renderEmpty() {
		listEl.textContent = '';
		var state = el( 'div', 'wpds-ui-state' );
		state.appendChild( el( 'div', 'wpds-ui-state-icon', '🕓' ) );
		state.appendChild( el( 'div', 'wpds-ui-state-title', 'Chưa có lần sửa nào' ) );
		state.appendChild( el( 'p', null, 'Mọi thay đổi nội dung (bạn sửa tay hoặc AI sửa hộ) sẽ hiện ở đây.' ) );
		listEl.appendChild( state );
	}

	function renderEntries( entries ) {
		listEl.textContent = '';
		entries.forEach( function ( entry ) {
			listEl.appendChild( renderEntry( entry ) );
		} );
	}

	function renderEntry( entry ) {
		var card = el( 'div', 'wpds-aihist-card' );

		var head = el( 'div', 'wpds-aihist-card-head' );
		var badgeCls = 'wpds-aihist-badge wpds-aihist-badge-' + ( SOURCE_LABELS[ entry.source ] ? entry.source : 'user' );
		head.appendChild( el( 'span', badgeCls, SOURCE_LABELS[ entry.source ] || SOURCE_LABELS.user ) );
		head.appendChild( el( 'span', 'wpds-aihist-time', formatTime( entry.time ) ) );
		card.appendChild( head );

		var whoParts = [];
		if ( entry.user_name ) { whoParts.push( entry.user_name ); }
		if ( entry.count ) { whoParts.push( entry.count + ' ô' ); }
		if ( whoParts.length ) {
			card.appendChild( el( 'div', 'wpds-aihist-who', whoParts.join( ' — ' ) ) );
		}

		if ( entry.fields && entry.fields.length ) {
			var list = el( 'ul', 'wpds-aihist-fields' );
			entry.fields.forEach( function ( label ) {
				list.appendChild( el( 'li', null, label ) );
			} );
			card.appendChild( list );
		}

		var actions = el( 'div', 'wpds-aihist-card-actions' );
		actions.appendChild( button( 'wpds-ui-btn wpds-ui-btn-ghost', 'Khôi phục', function () {
			restoreEntry( entry );
		} ) );
		card.appendChild( actions );

		return card;
	}

	function restoreEntry( entry ) {
		confirmThen( {
			title:       'Khôi phục về trước lần sửa này?',
			message:     'Sẽ đưa ' + ( entry.count || entry.fields.length || 0 ) + ' ô về đúng nội dung trước lần sửa lúc ' + formatTime( entry.time ) + '. Thao tác này cũng được ghi vào lịch sử nên vẫn lùi lại được nếu bấm nhầm.',
			okLabel:     'Khôi phục',
			cancelLabel: 'Thôi',
			tone:        'warning'
		}, function () {
			bus.api( 'page/' + bus.postId + '/history/' + encodeURIComponent( entry.id ) + '/restore', {
				method: 'POST'
			} ).then( function ( res ) {
				if ( ! res || ! res.success ) {
					toast( ( res && res.error ) || 'Khôi phục không thành công.', 'error' );
					return;
				}
				// Route ghi thang postmeta, khong di qua bus.dirty/bus.save() — phai tu bao bus dong bo
				// lai cache field, neu khong canvas/tab "Sửa" se hien du lieu cu du DB da doi.
				toast( 'Đã khôi phục ' + ( res.restored ? res.restored.length : 0 ) + ' ô.', 'success' );
				bus.reload().then( load, load );
			}, function () {
				toast( 'Lỗi kết nối khi khôi phục.', 'error' );
			} );
		} );
	}

	function load() {
		if ( ! bus.postId ) {
			renderError( 'Chưa xác định được trang đang mở.' );
			return;
		}
		renderLoading();
		bus.api( 'page/' + bus.postId + '/history' ).then( function ( res ) {
			if ( ! res || ! res.success ) {
				renderError( ( res && res.error ) || 'Không đọc được lịch sử.' );
				return;
			}
			var entries = res.entries || [];
			if ( ! entries.length ) {
				renderEmpty();
				return;
			}
			renderEntries( entries );
		}, function () {
			renderError( 'Lỗi kết nối khi tải lịch sử.' );
		} );
	}

	function boot() {
		bus = window.WPDSCanvas;
		if ( ! bus ) { return; }
		root = ( bus.panels && bus.panels.history ) || document.querySelector( '[data-wpds-ai-history-root]' );
		if ( ! root ) { return; }

		var historyTab = document.querySelector( '[data-wpds-history-tab]' );
		if ( historyTab ) {
			historyTab.addEventListener( 'click', function () {
				if ( booted ) { return; }
				booted = true;
				init();
			} );
		}
	}

	function init() {
		root.textContent = '';
		listEl = el( 'div', 'wpds-aihist-list' );
		root.appendChild( listEl );
		load();
	}

	if ( window.WPDSCanvas ) {
		boot();
	} else {
		document.addEventListener( 'wpds-canvas-ready', boot );
	}
}() );
