/**
 * HTML Deploy Studio — Projects page: filter pill + search (client-side thuan, khong goi lai server).
 * Chi enqueue tren dung man Projects (xem Plugin::enqueue_admin_assets()). Loc theo data-filter-*
 * da co san tren tung the (xem Admin_Pages::render_project_card()) — deu la du lieu THAT (type/
 * status/co bat Blog-WooCommerce hay khong), khong phai gia lap.
 */
( function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		var grid = document.getElementById( 'wpds-projects-grid' );
		if ( ! grid ) {
			return;
		}
		var pillsWrap    = document.getElementById( 'wpds-projects-filters' );
		var searchInput  = document.getElementById( 'wpds-projects-search-input' );
		var resetBtn     = document.getElementById( 'wpds-projects-filter-reset' );
		var emptyMessage = document.getElementById( 'wpds-projects-empty-filtered' );
		var cards        = Array.prototype.slice.call( grid.querySelectorAll( '[data-filter-type]' ) );
		var activeFilter = 'all';

		function matchesFilter( card ) {
			var status = card.getAttribute( 'data-filter-status' );
			switch ( activeFilter ) {
				case 'all':
					// "Tat ca" AN thung rac theo mac dinh — cung tinh than danh sach "All" cua
					// WordPress core, chi hien khi bam rieng pill "Thung rac".
					return status !== 'trash';
				case 'draft':
					return status === 'draft';
				case 'trash':
					return status === 'trash';
				case 'blog':
					return card.getAttribute( 'data-filter-blog' ) === '1' && status !== 'trash';
				case 'woocommerce':
					return card.getAttribute( 'data-filter-woo' ) === '1' && status !== 'trash';
				default:
					return card.getAttribute( 'data-filter-type' ) === activeFilter && status !== 'trash';
			}
		}

		function applyFilters() {
			var searchText = searchInput ? searchInput.value.trim().toLowerCase() : '';
			var visibleCount = 0;
			cards.forEach( function ( card ) {
				var title   = card.getAttribute( 'data-filter-title' ) || '';
				var visible = matchesFilter( card ) && ( ! searchText || title.indexOf( searchText ) !== -1 );
				card.style.display = visible ? '' : 'none';
				if ( visible ) {
					visibleCount++;
				}
			} );
			if ( emptyMessage ) {
				emptyMessage.hidden = visibleCount > 0;
			}
		}

		if ( pillsWrap ) {
			pillsWrap.querySelectorAll( '.wpds-ui-pill' ).forEach( function ( pill ) {
				pill.addEventListener( 'click', function () {
					pillsWrap.querySelectorAll( '.wpds-ui-pill' ).forEach( function ( p ) { p.classList.remove( 'is-active' ); } );
					pill.classList.add( 'is-active' );
					activeFilter = pill.getAttribute( 'data-filter' );
					applyFilters();
				} );
			} );
		}
		if ( searchInput ) {
			searchInput.addEventListener( 'input', applyFilters );
		}
		// "Xoa bo loc" — dua ve dung trang thai mac dinh (pill "Tat ca" + o tim rong), khong chi an
		// icon roi khong lam gi (xem CSS .wpds-projects-filter-reset).
		if ( resetBtn ) {
			resetBtn.addEventListener( 'click', function () {
				if ( searchInput ) {
					searchInput.value = '';
				}
				if ( pillsWrap ) {
					pillsWrap.querySelectorAll( '.wpds-ui-pill' ).forEach( function ( p ) { p.classList.remove( 'is-active' ); } );
					var allPill = pillsWrap.querySelector( '[data-filter="all"]' );
					if ( allPill ) {
						allPill.classList.add( 'is-active' );
					}
				}
				activeFilter = 'all';
				applyFilters();
			} );
		}

		applyFilters();
	} );
} )();
