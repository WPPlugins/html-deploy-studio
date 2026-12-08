/**
 * HTML Deploy Studio — tab "Tài nguyên" (Assets): filter theo loại + PHÂN TRANG (10 file/trang) +
 * accordion đơn giản cho sidebar "Hướng dẫn quản lý tài nguyên". Chỉ đọc — không sửa file nào.
 *
 * Filter/phan trang scope het duoi [data-wpds-assets-card] rieng TUNG the (project nhieu trang co
 * nhieu the, moi the loc/phan trang DOC LAP).
 */
( function () {
	'use strict';

	var PAGE_SIZE = 10;

	/* ------------------------------------------------------------------ Filter + phân trang */

	function setupCard( card ) {
		var filterBtns  = card.querySelectorAll( '[data-wpds-assets-filter]' );
		var rows        = Array.prototype.slice.call( card.querySelectorAll( '[data-wpds-assets-row]' ) );
		var noResults   = card.querySelector( '[data-wpds-assets-no-results]' );
		var pagination  = card.querySelector( '[data-wpds-assets-pagination]' );
		var pageIndicator = card.querySelector( '[data-wpds-assets-page-indicator]' );
		var prevBtn     = card.querySelector( '[data-wpds-assets-page-prev]' );
		var nextBtn     = card.querySelector( '[data-wpds-assets-page-next]' );
		var activeType  = 'all';
		var currentPage = 1;

		function matchingRows() {
			return rows.filter( function ( row ) {
				return activeType === 'all' || row.getAttribute( 'data-type' ) === activeType;
			} );
		}

		function render() {
			var matched   = matchingRows();
			var totalPages = Math.max( 1, Math.ceil( matched.length / PAGE_SIZE ) );
			if ( currentPage > totalPages ) { currentPage = totalPages; }
			if ( currentPage < 1 ) { currentPage = 1; }

			var start = ( currentPage - 1 ) * PAGE_SIZE;
			var end   = start + PAGE_SIZE;

			rows.forEach( function ( row ) { row.hidden = true; } );
			matched.slice( start, end ).forEach( function ( row ) { row.hidden = false; } );

			if ( noResults ) { noResults.hidden = matched.length !== 0; }
			if ( pagination ) { pagination.hidden = matched.length <= PAGE_SIZE; }
			if ( pageIndicator ) { pageIndicator.textContent = 'Trang ' + currentPage + ' / ' + totalPages; }
			if ( prevBtn ) { prevBtn.disabled = currentPage <= 1; }
			if ( nextBtn ) { nextBtn.disabled = currentPage >= totalPages; }
		}

		Array.prototype.forEach.call( filterBtns, function ( btn ) {
			btn.addEventListener( 'click', function () {
				Array.prototype.forEach.call( filterBtns, function ( b ) { b.classList.remove( 'is-active' ); } );
				btn.classList.add( 'is-active' );
				activeType  = btn.getAttribute( 'data-wpds-assets-filter' );
				currentPage = 1;
				render();
			} );
		} );

		if ( prevBtn ) { prevBtn.addEventListener( 'click', function () { currentPage--; render(); } ); }
		if ( nextBtn ) { nextBtn.addEventListener( 'click', function () { currentPage++; render(); } ); }

		render();
	}

	function setupGuide() {
		document.querySelectorAll( '[data-wpds-assets-guide-toggle]' ).forEach( function ( item ) {
			item.addEventListener( 'click', function () {
				var more = item.querySelector( '.wpds-assets-guide-item-more' );
				var open = item.classList.toggle( 'is-open' );
				if ( more ) { more.hidden = ! open; }
			} );
		} );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		document.querySelectorAll( '[data-wpds-assets-card]' ).forEach( setupCard );
		setupGuide();
	} );
}() );
