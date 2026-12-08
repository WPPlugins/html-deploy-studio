/**
 * HTML Deploy Studio — Command Palette (Ctrl/Cmd+K).
 *
 * Danh sach lenh do PHP truyen qua wp_localize_script — bien global `wpdsCommandData` (xem
 * Workspace_Shell::get_command_list()/class-plugin.php). Da co dieu huong tinh + 1 vai hanh dong
 * THAT khong can REST moi (doi giao dien, focus tab AI Copilot khi dang o man Chi tiết dự án —
 * xem run()). Hanh dong can goi server (vd "Deploy lai trang X") van chua co, vi ban than luong do
 * chua ton tai o dau khac trong plugin (khong phai bi bo sot rieng o command palette).
 */
( function () {
	'use strict';

	var overlay, input, list;
	var commands = ( window.wpdsCommandData && window.wpdsCommandData.commands ) || [];
	var activeIndex = 0;

	function buildDom() {
		overlay = document.createElement( 'div' );
		overlay.className = 'wpds-ui-dialog-overlay';
		overlay.id = 'wpds-command-palette';
		overlay.hidden = true;
		overlay.innerHTML =
			'<div class="wpds-ui-dialog" role="dialog" aria-modal="true" aria-label="Command palette">' +
				'<input type="text" class="wpds-ui-command-input" id="wpds-command-input" placeholder="Gõ để tìm: Deploy, Header, Theme, SEO...">' +
				'<ul class="wpds-ui-command-list" id="wpds-command-list"></ul>' +
			'</div>';
		document.body.appendChild( overlay );
		input = overlay.querySelector( '#wpds-command-input' );
		list = overlay.querySelector( '#wpds-command-list' );

		input.addEventListener( 'input', function () { render( input.value ); } );
		input.addEventListener( 'keydown', onKeydown );
	}

	function filtered( query ) {
		query = ( query || '' ).toLowerCase();
		if ( ! query ) { return commands; }
		return commands.filter( function ( c ) { return c.label.toLowerCase().indexOf( query ) !== -1; } );
	}

	function render( query ) {
		var items = filtered( query );
		activeIndex = 0;
		if ( ! items.length ) {
			list.innerHTML = '<li class="wpds-ui-command-empty">Không tìm thấy lệnh phù hợp.</li>';
			return;
		}
		list.innerHTML = items.map( function ( c, i ) {
			return '<li class="wpds-ui-command-item" role="option" data-index="' + i + '" aria-selected="' + ( i === 0 ? 'true' : 'false' ) + '">' +
				escapeHtml( c.label ) + '</li>';
		} ).join( '' );
		list.querySelectorAll( '.wpds-ui-command-item' ).forEach( function ( el ) {
			el.addEventListener( 'click', function () { run( items[ parseInt( el.getAttribute( 'data-index' ), 10 ) ] ); } );
		} );
	}

	function escapeHtml( s ) {
		var div = document.createElement( 'div' );
		div.textContent = s;
		return div.innerHTML;
	}

	function onKeydown( e ) {
		var items = filtered( input.value );
		if ( e.key === 'ArrowDown' ) {
			e.preventDefault();
			activeIndex = Math.min( activeIndex + 1, items.length - 1 );
			highlight();
		} else if ( e.key === 'ArrowUp' ) {
			e.preventDefault();
			activeIndex = Math.max( activeIndex - 1, 0 );
			highlight();
		} else if ( e.key === 'Enter' ) {
			e.preventDefault();
			if ( items[ activeIndex ] ) { run( items[ activeIndex ] ); }
		}
	}

	function highlight() {
		list.querySelectorAll( '.wpds-ui-command-item' ).forEach( function ( el, i ) {
			el.setAttribute( 'aria-selected', i === activeIndex ? 'true' : 'false' );
		} );
	}

	function run( command ) {
		if ( ! command ) { return; }
		if ( command.action === 'toggle-theme' ) {
			document.getElementById( 'wpds-theme-toggle' ).click();
			close();
			return;
		}
		// Focus tab "Lịch sử" cua panel bien tap — chi co trong danh sach lenh khi PHP xac nhan
		// dang o man Chi tiết dự án (xem get_command_list()), nen panel + tab lien quan chac chan
		// co trong DOM luc nay. Tab la nut .wpds-ui-tab that (initTabs() o wpds-ui.js), nen
		// click() thang vao no la cach dung DUY NHAT 1 co che chuyen tab, khong tu lam rieng 1 ban.
		// (Lenh 'focus-ai-chat' — tab Chat cua AI Copilot cu — DA BO 09-2026 cung tinh nang AI.)
		if ( command.action === 'focus-ai-history' ) {
			var tabBtn = document.querySelector( '.wpds-ui-tab[aria-controls="wpds-ai-tab-history"]' );
			if ( tabBtn ) {
				tabBtn.click();
				tabBtn.scrollIntoView( { block: 'nearest' } );
			} else if ( window.wpdsToast ) {
				window.wpdsToast( 'error', 'Không tìm thấy panel chỉnh sửa trên màn này.' );
			}
			close();
			return;
		}
		if ( command.url ) {
			window.location.href = command.url;
		}
	}

	function open() {
		if ( ! overlay ) { buildDom(); }
		input.value = '';
		render( '' );
		window.WPDS_UI.openDialog( overlay );
	}

	function close() {
		if ( overlay ) { window.WPDS_UI.closeDialog( overlay ); }
	}

	document.addEventListener( 'keydown', function ( e ) {
		var isMeta = e.metaKey || e.ctrlKey;
		if ( isMeta && e.key.toLowerCase() === 'k' ) {
			e.preventDefault();
			open();
		}
	} );
	document.addEventListener( 'wpds:open-command-palette', open );
} )();
