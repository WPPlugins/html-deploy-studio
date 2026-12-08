/**
 * HTML Deploy Studio — Slider/Carousel THẬT cho [wpds_woocommerce] (chạy trên TRANG CÔNG KHAI, cả
 * preview realtime trong wp-admin — Layouts_Preview tự nhúng file này riêng, xem docblock ở đó).
 *
 * File TĨNH, tự bảo vệ bằng querySelectorAll (giống hệt kỹ thuật wpds-block-replace.js) — không có
 * khối `.wpds-sc-wc-slider`/`.wpds-sc-wc-carousel` nào trên trang thì không làm gì cả. Đọc toàn bộ
 * cấu hình qua thuộc tính `data-*` do Shortcode_Engine::render_woocommerce_from_atts() in sẵn trên
 * wrapper — không tự gọi REST/shortcode, chỉ điều khiển phần ĐÃ được server render sẵn.
 *
 * Grid KHÔNG cần JS — thuần CSS (`--wpds-wc-columns`, xem shortcodes.css). File này chỉ xử lý 2
 * layout còn lại: Slider (số ô hiển thị cố định qua `data-slider-visible`) và Carousel (số cột đổi
 * theo breakpoint qua `data-columns-desktop/tablet/mobile`) — cùng 1 engine phân trang bằng
 * `transform: translateX()`, khác nhau ở cách tính "số ô hiển thị 1 lúc".
 */
( function () {
	'use strict';

	function debounce( fn, wait ) {
		var t = null;
		return function () {
			var args = arguments;
			if ( t ) { clearTimeout( t ); }
			t = setTimeout( function () { fn.apply( null, args ); }, wait );
		};
	}

	/** $prefix: 'data-columns' (Carousel) hoac 'data-slider-visible' (Slider) — CA HAI deu co 3 bien
	 *  the -desktop/-tablet/-mobile (xem Shortcode_Engine::render_woocommerce_from_atts()), dung
	 *  CHUNG 1 ham doc breakpoint thay vi viet rieng cho tung layout. */
	function columnsForViewport( wrap, prefix ) {
		var w = window.innerWidth;
		var suffix = w <= 640 ? '-mobile' : ( w <= 1024 ? '-tablet' : '-desktop' );
		return Math.max( 1, parseInt( wrap.getAttribute( prefix + suffix ), 10 ) || 1 );
	}

	function initOne( wrap ) {
		var track = wrap.querySelector( '.wpds-wc-track' );
		if ( ! track ) { return; }
		var cards = Array.prototype.slice.call( track.children );
		// 1 the tro xuong thi khong co gi de "truot" ca — de nguyen nhu grid tinh, khong gan engine.
		if ( cards.length < 2 ) { return; }

		var isSlider = wrap.classList.contains( 'wpds-sc-wc-slider' );
		var loop     = wrap.getAttribute( 'data-loop' ) === '1';
		var autoplay = wrap.getAttribute( 'data-autoplay' ) === '1';
		var speed    = Math.max( 1000, parseInt( wrap.getAttribute( 'data-speed' ), 10 ) || 4000 );
		// KHONG dung "|| 16": gap=0 la 1 gia tri HOP LE nguoi dung co the chu dong chon (2 the sat
		// nhau, khong khoang cach) — "0 || 16" trong JS luon roi ve 16 vi 0 la falsy, am tham bo qua
		// lua chon that cua nguoi dung. Dung isNaN() de chi roi ve mac dinh khi THAT SU khong doc duoc so.
		var gapRaw   = parseInt( wrap.getAttribute( 'data-gap' ), 10 );
		var gap      = Math.max( 0, isNaN( gapRaw ) ? 16 : gapRaw );

		var prevBtn  = wrap.querySelector( '.wpds-wc-slider-prev' );
		var nextBtn  = wrap.querySelector( '.wpds-wc-slider-next' );
		var dotsWrap = wrap.querySelector( '.wpds-wc-slider-dots' );

		var index = 0;
		var timer = null;

		function perView() {
			return isSlider ? columnsForViewport( wrap, 'data-slider-visible' ) : columnsForViewport( wrap, 'data-columns' );
		}

		function applySizing() {
			wrap.style.setProperty( '--wpds-wc-visible', String( perView() ) );
			wrap.style.setProperty( '--wpds-wc-gap', gap + 'px' );
		}

		function maxIndex() {
			return Math.max( 0, cards.length - perView() );
		}

		function renderDots() {
			if ( ! dotsWrap ) { return; }
			var max = maxIndex();
			dotsWrap.innerHTML = '';
			for ( var i = 0; i <= max; i++ ) {
				var dot = document.createElement( 'button' );
				dot.type = 'button';
				dot.className = 'wpds-wc-dot' + ( i === index ? ' is-active' : '' );
				dot.setAttribute( 'aria-label', 'Trang ' + ( i + 1 ) );
				dot.setAttribute( 'data-index', String( i ) );
				dotsWrap.appendChild( dot );
			}
		}

		function updateArrows() {
			if ( loop ) {
				if ( prevBtn ) { prevBtn.disabled = false; }
				if ( nextBtn ) { nextBtn.disabled = false; }
				return;
			}
			var max = maxIndex();
			if ( prevBtn ) { prevBtn.disabled = index <= 0; }
			if ( nextBtn ) { nextBtn.disabled = index >= max; }
		}

		function render() {
			var pv  = perView();
			var pct = pv > 0 ? ( 100 / pv ) * index : 0;
			track.style.transform = 'translateX(-' + pct + '%)';
			renderDots();
			updateArrows();
		}

		function goTo( i ) {
			var max = maxIndex();
			if ( loop ) {
				if ( i < 0 ) { i = max; } else if ( i > max ) { i = 0; }
			} else {
				i = Math.max( 0, Math.min( max, i ) );
			}
			index = i;
			render();
		}

		function stopAutoplay() {
			if ( timer ) { clearInterval( timer ); timer = null; }
		}
		function startAutoplay() {
			if ( ! autoplay ) { return; }
			stopAutoplay();
			timer = setInterval( function () { goTo( index + 1 ); }, speed );
		}

		if ( prevBtn ) { prevBtn.addEventListener( 'click', function () { stopAutoplay(); goTo( index - 1 ); startAutoplay(); } ); }
		if ( nextBtn ) { nextBtn.addEventListener( 'click', function () { stopAutoplay(); goTo( index + 1 ); startAutoplay(); } ); }
		if ( dotsWrap ) {
			dotsWrap.addEventListener( 'click', function ( e ) {
				var dot = e.target.closest ? e.target.closest( '.wpds-wc-dot' ) : null;
				if ( ! dot ) { return; }
				stopAutoplay();
				goTo( parseInt( dot.getAttribute( 'data-index' ), 10 ) || 0 );
				startAutoplay();
			} );
		}

		// Keo/tha bang chuot hoac cham (pointer events chuan, gop ca 2) — khong preventDefault() nen
		// click binh thuong vao link/nut Them vao gio trong the van hoat dong (chi doi vi tri khi that
		// su keo qua nguong).
		var dragging = false, startX = 0, startIndex = 0;
		track.addEventListener( 'pointerdown', function ( e ) {
			dragging   = true;
			startX     = e.clientX;
			startIndex = index;
			stopAutoplay();
			track.style.transition = 'none';
		} );
		window.addEventListener( 'pointermove', function ( e ) {
			if ( ! dragging ) { return; }
			var dx  = e.clientX - startX;
			var pv  = perView();
			var pct = ( 100 / pv ) * startIndex - ( dx / Math.max( 1, wrap.offsetWidth ) ) * 100;
			track.style.transform = 'translateX(-' + pct + '%)';
		} );
		function endDrag( e ) {
			if ( ! dragging ) { return; }
			dragging = false;
			track.style.transition = '';
			var dx        = e.clientX - startX;
			var threshold = wrap.offsetWidth / perView() / 3;
			if ( dx > threshold ) { goTo( startIndex - 1 ); }
			else if ( dx < -threshold ) { goTo( startIndex + 1 ); }
			else { goTo( startIndex ); }
			startAutoplay();
		}
		window.addEventListener( 'pointerup', endDrag );
		window.addEventListener( 'pointercancel', endDrag );

		wrap.addEventListener( 'mouseenter', stopAutoplay );
		wrap.addEventListener( 'mouseleave', startAutoplay );

		window.addEventListener( 'resize', debounce( function () {
			applySizing();
			goTo( Math.min( index, maxIndex() ) );
		}, 150 ) );

		applySizing();
		render();
		startAutoplay();
	}

	function run() {
		document.querySelectorAll( '.wpds-sc-wc-slider, .wpds-sc-wc-carousel' ).forEach( function ( wrap ) {
			try {
				initOne( wrap );
			} catch ( e ) {
				// 1 khoi loi (markup bat thuong, trinh duyet cu thieu pointer events...) khong duoc lam
				// vo cac khoi slider/carousel khac tren cung trang.
			}
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', run );
	} else {
		run();
	}
}() );
