/**
 * JS hanh vi dung CHUNG cho ca 3 bien the Header (hamburger mobile/toggle panel tim kiem/class
 * "wpds-header--scrolled" khi cuon qua 40px/dong bo so luong wishlist) — truoc la 1 khoi <script>
 * inline trong includes/render/headers/_scroll-script.php, tach ra file rieng de nap qua
 * wp_enqueue_script() (yeu cau WordPress.org). Nap o footer (sau khi toan bo <header> da co trong
 * DOM) nen van tim du moi [data-wpds-header] nhu khi con chay inline ngay sau header. Giai thich chi
 * tiet hanh vi: xem docblock _scroll-script.php.
 */
( function () {
	document.querySelectorAll( '[data-wpds-header]' ).forEach( function ( header ) {
		header.querySelectorAll( '[data-wpds-h-menu-toggle]' ).forEach( function ( menuToggle ) {
			menuToggle.addEventListener( 'click', function () {
				var isOpen = header.classList.toggle( 'is-nav-open' );
				header.querySelectorAll( '[data-wpds-h-menu-toggle]' ).forEach( function ( btn ) {
					btn.classList.toggle( 'is-open', isOpen );
					btn.setAttribute( 'aria-expanded', isOpen ? 'true' : 'false' );
				} );
			} );
		} );
		header.querySelectorAll( '[data-wpds-h-search-toggle]' ).forEach( function ( searchToggle ) {
			var searchPanel = searchToggle.parentElement ? searchToggle.parentElement.querySelector( '[data-wpds-h-search-panel]' ) : null;
			if ( ! searchToggle || ! searchPanel ) { return; }
			searchToggle.addEventListener( 'click', function () {
				var willShow = searchPanel.hasAttribute( 'hidden' );
				if ( willShow ) {
					searchPanel.removeAttribute( 'hidden' );
				} else {
					searchPanel.setAttribute( 'hidden', '' );
				}
				searchToggle.setAttribute( 'aria-expanded', willShow ? 'true' : 'false' );
			} );
		} );
		var wasScrolled = null;
		function syncScrolled() {
			var scrolled = window.scrollY > 40;
			if ( scrolled !== wasScrolled ) {
				header.classList.toggle( 'wpds-header--scrolled', scrolled );
				wasScrolled = scrolled;
			}
		}
		window.addEventListener( 'scroll', syncScrolled, { passive: true } );
		syncScrolled();
	} );
	try {
		var wpdsHWishlist = JSON.parse( localStorage.getItem( 'wpdsWishlist' ) || '[]' );
		var wpdsHWishlistCount = Array.isArray( wpdsHWishlist ) ? wpdsHWishlist.length : 0;
		document.querySelectorAll( '[data-wpds-h-wishlist-count]' ).forEach( function ( el ) {
			el.textContent = wpdsHWishlistCount;
		} );
	} catch ( e ) {
		// localStorage khong kha dung (che do rieng tu/quyen chan) — giu nguyen "0" da in san, khong loi.
	}
} )();
