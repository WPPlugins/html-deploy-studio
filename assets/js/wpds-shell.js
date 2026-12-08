/**
 * HTML Deploy Studio — Workspace Shell behavior (Phase 1).
 *
 * Theme toggle (Light/Dark/System) luu vao localStorage — KHONG goi server (chua co REST API,
 * xem PLAN Phase 5) — Workspace_Shell::render_open() da dat data-theme SOM qua 1 inline <script>
 * rieng (truoc CSS paint) de tranh nhap nhay; file nay chi xu ly click sau do.
 */
( function () {
	'use strict';

	var STORAGE_KEY = 'wpds-theme'; // '' (system) | 'light' | 'dark'

	function applyTheme( value ) {
		if ( value ) {
			document.documentElement.setAttribute( 'data-theme', value );
		} else {
			document.documentElement.removeAttribute( 'data-theme' );
		}
	}

	function currentTheme() {
		try {
			return window.localStorage.getItem( STORAGE_KEY ) || '';
		} catch ( e ) {
			return '';
		}
	}

	function cycleTheme() {
		var order = [ '', 'light', 'dark' ];
		var next = order[ ( order.indexOf( currentTheme() ) + 1 ) % order.length ];
		try {
			window.localStorage.setItem( STORAGE_KEY, next );
		} catch ( e ) { /* localStorage khong kha dung (che do rieng tu...) — bo qua, van doi trong phien nay */ }
		applyTheme( next );
		updateToggleLabel( next );
	}

	function updateToggleLabel( value ) {
		var btn = document.getElementById( 'wpds-theme-toggle' );
		if ( ! btn ) { return; }
		var labels = { '': 'Hệ thống', light: 'Sáng', dark: 'Tối' };
		btn.setAttribute( 'aria-label', 'Giao diện: ' + labels[ value ] + ' — bấm để đổi' );
		btn.setAttribute( 'data-theme-current', value || 'system' );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		updateToggleLabel( currentTheme() );
		var btn = document.getElementById( 'wpds-theme-toggle' );
		if ( btn ) { btn.addEventListener( 'click', cycleTheme ); }

		var searchBtn = document.getElementById( 'wpds-shell-search-btn' );
		if ( searchBtn ) {
			searchBtn.addEventListener( 'click', function () {
				document.dispatchEvent( new CustomEvent( 'wpds:open-command-palette' ) );
			} );
		}

		initSidebarCollapse();
	} );

	/** Thu gon/mo rong sidebar — cung mo hinh voi theme toggle o tren (luu localStorage, khong goi server). */
	var SIDEBAR_KEY = 'wpds-sidebar-collapsed';

	function initSidebarCollapse() {
		var sidebar = document.getElementById( 'wpds-shell-sidebar' );
		var btn     = document.getElementById( 'wpds-shell-sidebar-collapse' );
		if ( ! sidebar || ! btn ) { return; }

		var stored = null;
		try { stored = window.localStorage.getItem( SIDEBAR_KEY ); } catch ( e ) { /* localStorage khong kha dung — bo qua, van doi trong phien nay */ }
		if ( stored === '1' ) {
			sidebar.classList.add( 'is-collapsed' );
		}
		updateLabel();

		btn.addEventListener( 'click', function () {
			var collapsed = sidebar.classList.toggle( 'is-collapsed' );
			try { window.localStorage.setItem( SIDEBAR_KEY, collapsed ? '1' : '0' ); } catch ( e ) { /* xem tren */ }
			updateLabel();
		} );

		function updateLabel() {
			var label = btn.querySelector( '.wpds-shell-sidebar-collapse-label' );
			var collapsed = sidebar.classList.contains( 'is-collapsed' );
			if ( label ) { label.textContent = collapsed ? 'Mở rộng' : 'Thu gọn'; }
			btn.setAttribute( 'aria-label', collapsed ? 'Mở rộng sidebar' : 'Thu gọn sidebar' );
		}
	}
} )();
