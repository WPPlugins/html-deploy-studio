/**
 * HTML Deploy Studio — tab "Lịch sử" CỦA PROJECT DETAIL (khác với Deploy History list-table toàn site
 * ở wpds-history.js/wpds-history.php — CỐ Ý đặt tên file/handle RIÊNG "wpds-project-history" để
 * không đụng handle 'wpds-history' đã có sẵn cho màn list-table đó, tránh trùng cả file lẫn script
 * handle): tìm kiếm/lọc/sắp xếp CLIENT-SIDE trên đúng dataset đã server-render (không gọi API mới,
 * xem class-project-detail.php render_history_toolbar()/render_history_timeline()) + accordion đơn
 * giản cho sidebar "Hướng dẫn về lịch sử triển khai" (cùng kiểu với wpds-assets.js/wpds-theme.js,
 * không dùng chung 1 file để tránh gộp nhiều tính năng không liên quan). Restore/Compare là link/
 * form THẬT có sẵn (Logs_Table::rollback_button_html(), self::diff_url()) — file này KHÔNG đụng
 * vào, chỉ ẩn/hiện + sắp xếp lại thứ tự DOM của các <li>.
 */
( function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		var toolbar = document.querySelector( '[data-wpds-history-toolbar]' );
		var lists   = Array.prototype.slice.call( document.querySelectorAll( '[data-wpds-history-list]' ) );

		if ( toolbar && lists.length ) {
			var searchInput  = toolbar.querySelector( '[data-wpds-history-search]' );
			var statusSelect = toolbar.querySelector( '[data-wpds-history-filter-status]' );
			var sortSelect   = toolbar.querySelector( '[data-wpds-history-sort]' );
			var noResults    = document.querySelector( '[data-wpds-history-no-results]' );

			// Ghi lai THU TU GOC (server tra ve DESC theo id = moi nhat truoc) cho tung <li> — lam moc
			// on dinh de sap xep lai nhieu lan (moi->cu / cu->moi) khong bi lech dan sau nhieu lan doi.
			lists.forEach( function ( list ) {
				Array.prototype.slice.call( list.children ).forEach( function ( item, idx ) {
					item.dataset.wpdsOrder = idx;
				} );
			} );

			function applyFilters() {
				var q      = ( searchInput ? searchInput.value : '' ).trim().toLowerCase();
				var status = statusSelect ? statusSelect.value : '';
				var visibleTotal = 0;

				lists.forEach( function ( list ) {
					Array.prototype.slice.call( list.querySelectorAll( '[data-search]' ) ).forEach( function ( item ) {
						var matchesSearch = ! q || item.getAttribute( 'data-search' ).indexOf( q ) !== -1;
						var matchesStatus = ! status || item.getAttribute( 'data-status' ) === status;
						var visible = matchesSearch && matchesStatus;
						item.hidden = ! visible;
						if ( visible ) { visibleTotal++; }
					} );
				} );

				if ( noResults ) { noResults.hidden = visibleTotal !== 0; }
			}

			function applySort() {
				var order = sortSelect ? sortSelect.value : 'newest';
				lists.forEach( function ( list ) {
					var items = Array.prototype.slice.call( list.children );
					items.sort( function ( a, b ) {
						var ai = parseInt( a.dataset.wpdsOrder, 10 );
						var bi = parseInt( b.dataset.wpdsOrder, 10 );
						return order === 'oldest' ? bi - ai : ai - bi;
					} );
					items.forEach( function ( item ) { list.appendChild( item ); } );
				} );
			}

			if ( searchInput ) { searchInput.addEventListener( 'input', applyFilters ); }
			if ( statusSelect ) { statusSelect.addEventListener( 'change', applyFilters ); }
			if ( sortSelect ) { sortSelect.addEventListener( 'change', applySort ); }
		}

		document.querySelectorAll( '[data-wpds-history-help-toggle]' ).forEach( function ( item ) {
			item.addEventListener( 'click', function () {
				var more = item.querySelector( '.wpds-history__help-item-more' );
				var open = item.classList.toggle( 'is-open' );
				if ( more ) { more.hidden = ! open; }
			} );
		} );
	} );
}() );
