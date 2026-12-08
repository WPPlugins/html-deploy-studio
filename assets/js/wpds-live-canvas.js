/**
 * HTML Deploy Studio — Live Canvas, LÕI phía admin.
 *
 * File nay tu chang C tro di CHI con la "bus": no giu duong day, khong ve giao dien sua.
 *
 *   canvas (iframe trang that, wpds-editor-bridge.js) ──postMessage──► file nay
 *   file nay ──REST /wpds/v1/page/{id}/fields──────────────────────► so do + gia tri field
 *   file nay ──window.WPDSCanvas─────────────────────► cac module chang C / D / E
 *
 * Vi sao tach lam bus thay vi de moi module tu lam: neu 3 module cung addEventListener('message')
 * thi 1 cai click tren canvas se kich hoat 3 duong xu ly song song (tab nhay loan, goi REST 3 lan).
 * Va neu moi module tu POST thi co 3 cho phai xu ly nonce het han, 3 cho phai nho cap nhat lai
 * cache — chac chan se lech. Nen: MOT listener, MOT cua ghi (save), MOT ban sao du lieu (fields).
 *
 * Quy tac bat di bat dich: KHONG ghep meta_key bang JS. Cau noi gui len section_key + field_key
 * THO; meta_key la thu do PHP ghep (sanitize_key + "__") va tra ve trong so do REST. Viet lai quy
 * tac ghep o phia JS = 2 ban sao, doi 1 ben la lech am tham.
 */
( function () {
	'use strict';

	var canvasNodes = document.querySelectorAll( '[data-wpds-canvas]' );
	if ( ! canvasNodes.length ) {
		// Man khac (khong co tab Pages) thi khong dung bus — module chang C/D/E tu bo qua khi
		// thay window.WPDSCanvas la undefined.
		return;
	}

	/* ------------------------------------------------------------------ Tien ich chung */

	function forEachNode( list, fn ) {
		if ( ! list ) { return; }
		for ( var i = 0; i < list.length; i++ ) {
			fn( list[ i ], i );
		}
	}

	function el( tag, cls, text ) {
		var n = document.createElement( tag );
		if ( cls ) { n.className = cls; }
		if ( text !== undefined && text !== null ) { n.textContent = text; }
		return n;
	}

	/**
	 * Toast: muon dung lai wpds-ui.js vi no da co san vung #wpds-toast-region + hang doi
	 * (__wpdsToastQueue) cho truong hop vung do chua kip render. Chu y THU TU THAM SO NGUOC nhau:
	 * hop dong bus la toast( message, type ), con wpdsToast la ( type, message ).
	 */
	/* Chan lap thong bao "o nay chua sua duoc" — xem nhanh field:none o duoi. */
	var lastMissToast = 0;

	/**
	 * Cau giai thich cho 1 cu bam trung cho khong sua duoc. Noi DUNG SU THAT, khong hua hen: co 3
	 * ly do that su khac nhau va nguoi dung khong the tu doan ra cai nao.
	 *   - Header/footer: phan dung chung cua plugin, khong sua rieng cho tung trang.
	 *   - Cac the trang tri (span/strong/small...): bo nhan dien khoi noi dung khong nhan chung.
	 *   - Con lai: nam ngoai han muc field cua trang (Block_Detector::MAX_FIELDS).
	 */
	function missMessage( p ) {
		var tag  = ( p && p.tag ) ? String( p.tag ) : '';
		var text = ( p && p.text ) ? String( p.text ) : '';
		var what = text !== '' ? '“' + text + '”' : ( tag !== '' ? '<' + tag + '>' : 'Chỗ này' );
		return what + ' chưa mở sửa được — ô này thuộc phần đầu/chân trang dùng chung hoặc chưa được nhận diện là nội dung sửa được.';
	}

	function toast( message, type ) {
		var kind = type || 'info';
		if ( typeof window.wpdsToast === 'function' ) {
			window.wpdsToast( kind, message );
			return;
		}
		// Du phong toi gian: wpds-ui.js la dependency da khai bao nen truong hop nay gan nhu khong
		// xay ra, nhung mat thong bao loi luc luu that bai thi nguoi dung tuong da luu xong.
		if ( kind === 'error' && window.console && window.console.error ) {
			window.console.error( '[WPDS] ' + message );
		}
	}

	/** So sanh gia tri field: repeater la mang nen === luon false, phai so qua JSON. */
	function sameValue( a, b ) {
		if ( a === b ) { return true; }
		if ( ( a && typeof a === 'object' ) || ( b && typeof b === 'object' ) ) {
			try {
				return JSON.stringify( a ) === JSON.stringify( b );
			} catch ( err ) {
				return false;
			}
		}
		return false;
	}

	/** Lay origin cua trang that tu URL tuyet doi — KHONG dung '*' khi postMessage xuong iframe. */
	function originOf( url ) {
		var a = document.createElement( 'a' );
		a.href = url || '';
		return a.host ? ( a.protocol + '//' + a.host ) : window.location.origin;
	}

	/* ------------------------------------------------------------------ Cau hinh REST */

	function restRoot() {
		// wpdsAiData.root = rest_url('wpds/v1/'). Dung lai, khong tu ghep tu location: site co the
		// dang chay permalink dang ?rest_route= thi chuoi tu ghep se 404.
		if ( window.wpdsAiData && window.wpdsAiData.root ) {
			return window.wpdsAiData.root;
		}
		if ( window.wpApiSettings && window.wpApiSettings.root ) {
			return window.wpApiSettings.root + 'wpds/v1/';
		}
		return '';
	}

	function restNonce() {
		if ( window.wpdsAiData && window.wpdsAiData.nonce ) {
			return window.wpdsAiData.nonce;
		}
		return ( window.wpApiSettings && window.wpApiSettings.nonce ) || '';
	}

	/**
	 * Mot cua duy nhat goi REST. Tra ve Promise cua BODY da parse, va chuan hoa 2 kieu loi khac
	 * nhau cua WordPress ve cung 1 dang { success:false, error:'...' }:
	 *   - loi nghiep vu cua plugin: HTTP 200 + { success:false, error:'...' }
	 *   - loi cua WP core (nonce het han, thieu quyen): HTTP 401/403 + { code, message, data }
	 * Neu khong chuan hoa thi moi module lai phai tu doan xem loi nam o dau.
	 */
	function api( path, options ) {
		var base = restRoot();
		if ( ! base ) {
			return Promise.reject( new Error( 'Thiếu cấu hình kết nối — hãy tải lại trang.' ) );
		}

		var opts    = options || {};
		var headers = { 'X-WP-Nonce': restNonce() };
		var key;
		if ( opts.headers ) {
			for ( key in opts.headers ) {
				if ( Object.prototype.hasOwnProperty.call( opts.headers, key ) ) {
					headers[ key ] = opts.headers[ key ];
				}
			}
		}

		var body = opts.body;
		var isForm = window.FormData && body instanceof window.FormData;
		if ( body && typeof body !== 'string' && ! isForm ) {
			body = JSON.stringify( body );
			if ( ! headers['Content-Type'] ) {
				headers['Content-Type'] = 'application/json';
			}
		}

		return fetch( base + String( path ).replace( /^\/+/, '' ), {
			method: opts.method || 'GET',
			headers: headers,
			credentials: 'same-origin',
			body: body
		} ).then( function ( response ) {
			return response.json().then( function ( json ) {
				return { ok: response.ok, json: json };
			}, function () {
				return { ok: response.ok, json: null };
			} );
		} ).then( function ( out ) {
			if ( out.json === null ) {
				throw new Error( 'Máy chủ trả về dữ liệu không đọc được.' );
			}
			if ( ! out.ok && typeof out.json.success === 'undefined' ) {
				return {
					success: false,
					error: out.json.message || 'Phiên đăng nhập đã hết hạn — hãy tải lại trang.'
				};
			}
			return out.json;
		} );
	}

	/* ------------------------------------------------------------------ Danh sach canvas */

	/**
	 * render_tab_pages() LAP qua tung page cua project, nen 1 man co the co NHIEU [data-wpds-canvas].
	 * Ban cu dung querySelector nen chi trang dau duoc noi day. O day: dang ky het, con "canvas dang
	 * lam viec" (active) duoc xac dinh bang chinh cai vua gui message len (so e.source voi
	 * frame.contentWindow) — khong bao gio lay wpdsAiContext.postId vi no luon la pages[0].
	 */
	var canvases = [];

	forEachNode( canvasNodes, function ( node ) {
		var url = node.getAttribute( 'data-canvas-url' ) || '';
		canvases.push( {
			root:     node,
			frame:    node.querySelector( '[data-wpds-canvas-frame]' ),
			stage:    node.querySelector( '[data-wpds-canvas-stage]' ),
			viewport: node.querySelector( '[data-wpds-canvas-viewport]' ),
			statusEl: node.querySelector( '[data-wpds-canvas-status]' ),
			postId:   parseInt( node.getAttribute( 'data-post-id' ), 10 ) || 0,
			url:      url,
			origin:   originOf( url )
		} );
	} );

	var active = canvases[0];

	function canvasByPostId( postId ) {
		for ( var i = 0; i < canvases.length; i++ ) {
			if ( canvases[ i ].postId === postId ) {
				return canvases[ i ];
			}
		}
		return null;
	}

	function canvasBySource( source ) {
		for ( var i = 0; i < canvases.length; i++ ) {
			if ( canvases[ i ].frame && canvases[ i ].frame.contentWindow === source ) {
				return canvases[ i ];
			}
		}
		return null;
	}

	function status( text, canvas ) {
		var c = canvas || active;
		if ( c && c.statusEl ) {
			c.statusEl.textContent = text;
		}
	}

	/* ------------------------------------------------------------------ Khổ màn hình */

	/**
	 * Desktop render o dung 1280px roi thu nho bang transform:scale() cho vua cot giua — KHONG ep
	 * iframe hep lai, vi ep hep thi trang tu doi sang bo cuc mobile va mat luon y nghia "xem dung
	 * cai khach thay tren desktop". Cung ky thuat da dung o thumbnail the Projects.
	 */
	/**
	 * Chieu cao KHUNG NHIN cho tung kho man hinh — dung ti le may that (16:10 desktop, iPad, iPhone).
	 *
	 * BUG DA SUA (khach hang bao: "vao sua giao dien Landing page thi tat ca giao dien bi loi"):
	 * truoc day iframe duoc keo cao BANG CHIEU CAO CA TRANG (setFrameHeight tu ban tin canvas:height).
	 * Ben trong iframe, don vi `vh` tinh theo chieu cao CUA CHINH IFRAME — nen mot khoi hero khai
	 * `min-height: 90vh` bi phinh tu ~700px thanh ~4000px, ra mot mang nen trong khong lo. Trang nao
	 * khong dung `vh` thi khong lo (vd du an "Avocado Studio": 0 khai bao vh — canvas van dep, nen
	 * loi bi bo qua rat lau).
	 *
	 * Chinh code chup anh cua plugin da ghi canh bao nay tu truoc
	 * (assets/js/wpds-screenshot-capture.js) nhung Live Canvas lai lam dung dieu do.
	 *
	 * Nay iframe la 1 KHUNG NHIN THAT va TU CUON ben trong — giong het thu khach nhin thay tren may
	 * cua ho, va `vh` tro lai dung nghia.
	 */

	/** Ten kho man hinh theo be ngang — de CSS ve vien may (bezel) dung kieu cho tablet/mobile. */
	function deviceName( width ) {
		if ( width <= 480 ) { return 'mobile'; }
		if ( width <= 1024 ) { return 'tablet'; }
		return 'desktop';
	}

	/**
	 * $stage la san khau (can giua), $viewport la KHUNG THIET BI, $frame la iframe.
	 *
	 * Kich thuoc DA THU NHO duoc gan cho KHUNG THIET BI chu khong phai iframe: iframe bi
	 * transform:scale() thi o lop bo cuc no VAN chiem dung be ngang goc (1280px), nen neu can giua
	 * theo iframe thi o kho Tablet/Mobile khung se lech han sang trai — dung loi khach hang vua bao.
	 */
	/**
	 * Chieu cao con dung duoc BEN TRONG san khau — doc tu chinh khung san khau (CSS quyet dinh chieu
	 * cao, xem .wpds-canvas-stage), KHONG do theo vi tri cuon nua.
	 *
	 * BUG DA SUA (khach hang bao: "chuyen desktop -> tablet -> mobile roi ve desktop no cu giat giat,
	 * giao dien lan len xuong, width nho lon hoai"): ban truoc lay
	 * stage.getBoundingClientRect().top de tinh cho trong con lai — ma gia tri do PHU THUOC VI TRI
	 * CUON. Doi kho -> chieu cao khung doi -> trang tu cuon -> top doi -> tinh ra ti le KHAC -> lai ve
	 * lai -> vong lap khong bao gio dung. Doc clientHeight cua san khau thi con so la CO DINH theo CSS,
	 * khong lien quan cuon, nen vong lap bien mat.
	 */
	function availableHeight( stage ) {
		var h = stage.clientHeight - stagePadding( stage ) * 2;
		return h > 200 ? h : 200;
	}

	function applyWidth( canvas, width ) {
		if ( ! canvas || ! canvas.frame || ! canvas.stage ) { return; }
		var viewport  = canvas.viewport || canvas.frame.parentNode;
		// Tru padding cua san khau ra khoi be ngang dung duoc, neu khong khung se cham sat 2 mep.
		var available = canvas.stage.clientWidth - stagePadding( canvas.stage ) * 2;
		var maxH      = availableHeight( canvas.stage );
		var scale     = 1;

		// CHI thu nho theo BE NGANG, va chi khi kho man hinh rong hon cho dang co.
		//
		// Truoc day con thu nho theo chieu cao de "khung thiet bi vua ti le may that" (Tablet 820x1180,
		// Mobile 390x844) — hau qua: Tablet phai thu con 0.55 nen ban xem truoc be xiu, 2 ben trong
		// hoac, dung nhu khach hang bao "tablet va mobile rong ra di". Nay Tablet/Mobile hep hon cho
		// dang co nen scale = 1: hien DUNG 820px/390px that.
		if ( available > 0 && width > available ) {
			scale = available / width;
		}
		if ( scale < 0.35 ) { scale = 0.35; }
		// Lam tron 3 chu so: chenh lech 0.0001 giua 2 lan tinh khong doi gi ve mat nhin nhung du de
		// lam dieu kien "da doi chua" duoi day luon dung, tuc ve lai lien tuc.
		scale = Math.round( scale * 1000 ) / 1000;

		// Chieu cao KHUNG NHIN duoc suy NGUOC tu cho trong cua san khau: khung luon lap day dung chieu
		// cao do, khong con dai trang thua ben duoi (khach hang: "canvas desktop dang co khoang trang o
		// duoi, bo luon"). Doi lai, ti le man hinh khong con giong may that — doi lay be ngang dung va
		// khong con cho thua, deu la thu nhin thay duoc.
		var height = Math.round( maxH / scale );
		if ( height < 320 ) { height = 320; }

		// Khong doi gi thi KHONG dung vao DOM. Ban tin canvas:height tu iframe ban ve lien tuc moi khi
		// noi dung phinh/co (go 1 chu cung ban), moi lan ve lai la 1 lan trinh duyet tinh lai bo cuc —
		// day chinh la cai "giat giat" nguoi dung thay.
		if ( canvas.lastFit && canvas.lastFit.width === width && canvas.lastFit.scale === scale && canvas.lastFit.maxH === maxH ) {
			return;
		}
		canvas.lastFit = { width: width, scale: scale, maxH: maxH };

		canvas.frame.style.width           = width + 'px';
		canvas.frame.style.height          = height + 'px';
		canvas.frame.style.transform       = scale < 1 ? 'scale(' + scale + ')' : 'none';
		canvas.frame.style.transformOrigin = '0 0';

		if ( viewport ) {
			viewport.style.width  = Math.round( width * scale ) + 'px';
			viewport.style.height = maxH + 'px';
			viewport.setAttribute( 'data-device', deviceName( width ) );
		}
		// Chieu cao san khau do CSS chot (xem .wpds-canvas-stage) — JS KHONG dung toi, de doi kho man
		// hinh khong lam trang co gian roi nhay cuon.
	}

	function stagePadding( stage ) {
		var raw = window.getComputedStyle ? window.getComputedStyle( stage ).paddingLeft : '0';
		return parseInt( raw, 10 ) || 0;
	}

	function currentWidth( canvas ) {
		var btn = canvas.root.querySelector( '[data-wpds-canvas-device].is-active' );
		return btn ? ( parseInt( btn.getAttribute( 'data-width' ), 10 ) || 1280 ) : 1280;
	}

	/**
	 * Chieu cao that cua trang do cau noi bao len. Chan tren 20000px: 1 trang loi (vd vong lap CSS)
	 * co the bao chieu cao khong lo va treo trinh duyet. Phai chinh lai be ngang ngay sau do vi
	 * chieu cao cua khung san khau (stage) duoc tinh tu chieu cao iframe nhan he so thu nho.
	 */
	function setFrameHeight( canvas, height ) {
		// KHONG con doi chieu cao iframe theo chieu cao trang — xem docblock applyWidth(). Giu ham
		// nay (va ban tin canvas:height) de chi do lai be ngang: noi dung phinh ra sau khi sua co
		// the lam xuat hien thanh cuon doc, va he so thu nho phai tinh lai theo do.
		if ( ! canvas ) { return; }
		applyWidth( canvas, currentWidth( canvas ) );
	}

	function refitAll() {
		for ( var i = 0; i < canvases.length; i++ ) {
			applyWidth( canvases[ i ], currentWidth( canvases[ i ] ) );
		}
	}

	canvases.forEach( function ( canvas ) {
		forEachNode( canvas.root.querySelectorAll( '[data-wpds-canvas-device]' ), function ( btn ) {
			btn.addEventListener( 'click', function () {
				forEachNode( canvas.root.querySelectorAll( '[data-wpds-canvas-device]' ), function ( b ) {
					b.classList.remove( 'is-active' );
				} );
				btn.classList.add( 'is-active' );
				applyWidth( canvas, parseInt( btn.getAttribute( 'data-width' ), 10 ) || 1280 );
			} );
		} );

		var reloadBtn = canvas.root.querySelector( '[data-wpds-canvas-reload]' );
		if ( reloadBtn && canvas.frame ) {
			reloadBtn.addEventListener( 'click', function () {
				status( 'Đang tải lại…', canvas );
				canvas.frame.src = canvas.url;
			} );
		}
	} );

	// Gom ve 1 lan moi khung hinh: keo cua so la trinh duyet ban 'resize' hang chuc lan/giay, do lai
	// va ve lai tung lan la giat.
	var refitPending = false;
	window.addEventListener( 'resize', function () {
		if ( refitPending ) { return; }
		refitPending = true;
		var run = function () {
			refitPending = false;
			refitAll();
		};
		if ( window.requestAnimationFrame ) {
			window.requestAnimationFrame( run );
		} else {
			window.setTimeout( run, 16 );
		}
	} );

	// Nut "Ẩn menu trái" tren thanh cong cu canvas DA BO (cho do gio la link "Xem trang ↗") — nhung
	// van phai do lai be ngang khi nguoi dung thu gon sidebar bang chinh nut "Thu gọn" cua shell,
	// vi thu gon sidebar KHONG phat su kien 'resize' cua window. 260ms = doi transition cua sidebar
	// chay xong moi do, do truoc se ra so cu.
	var shellToggle = document.getElementById( 'wpds-shell-sidebar-collapse' );
	if ( shellToggle ) {
		shellToggle.addEventListener( 'click', function () {
			window.setTimeout( refitAll, 260 );
		} );
	}

	/* ------------------------------------------------------------------ Kho du lieu field */

	var fields = [];   // mang LIVE — luon sua tai cho, khong gan lai, de module giu tham chieu cu
	var seo    = [];
	var hiddenBlocks = [];   // { id, selector, label, time }[] — xem bus.hideBlock()/bus.unhideBlock()
	var byMeta = {};   // meta_key -> field
	var byPos  = {};   // "section_key field_key" -> field
	var loadedPostId  = 0;
	var loading       = null;  // Promise dang chay, tranh 2 lan GET chong nhau
	var loadingPostId = 0;     // phai theo doi rieng: loadedPostId chi duoc dat SAU khi GET xong
	// So thu tu lan tai. Cua gop request o tren chi chan duoc 2 lan GET CUNG 1 trang; con doi canvas
	// (hoac reload()) van sinh 2 GET chay song song, va mang khong bao dam ve dung thu tu gui di —
	// trang 1 ve SAU trang 2 la fields[] giu du lieu trang 1 trong khi nguoi dung dang xem trang 2.
	// Chi lan tai moi nhat duoc quyen ghi vao kho.
	var loadSeq       = 0;

	function indexFields() {
		byMeta = {};
		byPos  = {};
		var i;
		for ( i = 0; i < fields.length; i++ ) {
			byMeta[ fields[ i ].meta_key ] = fields[ i ];
			byPos[ fields[ i ].section_key + ' ' + fields[ i ].field_key ] = fields[ i ];
		}
		// SEO nam trong whitelist cua POST nen cung phai tra cuu duoc bang meta_key. Luu y hinh
		// dang KHAC fields[]: chi co { meta_key, type, label, value } — khong co section_key /
		// field_key / original / dirty, va khong co mat trong DOM nen preview/focus se bo qua.
		for ( i = 0; i < seo.length; i++ ) {
			if ( ! byMeta[ seo[ i ].meta_key ] ) {
				byMeta[ seo[ i ].meta_key ] = seo[ i ];
			}
		}
	}

	function replaceAll( target, source ) {
		target.length = 0;
		for ( var i = 0; i < ( source || [] ).length; i++ ) {
			target.push( source[ i ] );
		}
	}

	/**
	 * GET so do field cua 1 trang. Luon phai chay TRUOC moi lan POST: server chi chup
	 * _wpds_field_seed ("ban goc" de chang E hoan tac) trong handle_get(). POST truoc khi tung GET
	 * = seed bi chup SAU khi da sua, va nut "Hoàn tác về bản gốc" se lui ve dung ban da sua.
	 */
	function loadFields( canvas ) {
		var target = canvas || active;
		if ( ! target || ! target.postId ) {
			return Promise.reject( new Error( 'Không xác định được trang đang mở.' ) );
		}
		// Gop lai neu dang co dung cai GET do chay: canvas:ready va field:selected hay den gan nhau,
		// khong gop thi 2 lan GET cung ghi de len fields[] va lan ve sau thang.
		if ( loading && loadingPostId === target.postId ) {
			return loading;
		}

		status( 'Đang tải danh sách ô…', target );

		var wasPostId = loadedPostId;
		var seq       = ++loadSeq;
		loadingPostId = target.postId;

		loading = api( 'page/' + target.postId + '/fields' ).then( function ( res ) {
			if ( seq !== loadSeq ) {
				// Da co lan tai moi hon xuat phat sau minh — ket qua nay da cu, ghi vao kho la lam
				// panel hien du lieu cua trang khac.
				return res;
			}
			loading = null;
			if ( ! res || ! res.success ) {
				status( ( res && res.error ) || 'Không đọc được danh sách ô.', target );
				return res;
			}
			loadedPostId = target.postId;
			replaceAll( fields, res.fields );
			replaceAll( seo, res.seo );
			replaceAll( hiddenBlocks, res.hidden_blocks );
			indexFields();
			bus.postId = target.postId;
			// Chi xoa cac gia tri chua luu khi DOI SANG TRANG KHAC — chung thuoc trang cu, giu lai
			// la sai. Con reload() cung 1 trang thi phai giu, khong duoc nuot noi dung dang go.
			if ( wasPostId && wasPostId !== target.postId ) {
				wipeDirty();
			}
			// Sau indexFields() (can byMeta de doi chieu) va sau wipeDirty() (doi trang thi ban nhap
			// cua trang moi moi la thu dang hoi). Tai lai CUNG 1 trang thi dirty van con nguyen, luc
			// do pickUpDraft() thuong khong tim thay gi de hoi vi ban nhap trung ngay voi dirty.
			pickUpDraft( target.postId );
			refreshStatus( target );
			emit( 'loaded', res );
			return res;
		}, function ( err ) {
			if ( seq === loadSeq ) {
				loading = null;
				status( 'Lỗi kết nối khi tải danh sách ô.', target );
			}
			throw err;
		} );

		return loading;
	}

	/** Bao dam so do cua canvas dang lam viec da nam trong bo nho truoc khi lam gi tiep. */
	function ensureFields( canvas ) {
		var target = canvas || active;
		if ( ! target ) {
			return Promise.reject( new Error( 'Không xác định được trang đang mở.' ) );
		}
		if ( loading && loadingPostId === target.postId ) {
			return loading;
		}
		if ( loadedPostId === target.postId ) {
			return Promise.resolve( null );
		}
		return loadFields( target );
	}

	function dirtyKeys() {
		var out = [], k;
		for ( k in bus.dirty ) {
			if ( Object.prototype.hasOwnProperty.call( bus.dirty, k ) ) { out.push( k ); }
		}
		return out;
	}

	function dirtyCount() {
		return dirtyKeys().length;
	}

	/** Xoa TAI CHO, khong gan lai {}: module co the da giu tham chieu toi WPDSCanvas.dirty. */
	function wipeDirty() {
		var keys = dirtyKeys();
		for ( var i = 0; i < keys.length; i++ ) {
			delete bus.dirty[ keys[ i ] ];
		}
	}

	/* ------------------------------------------------------------------ Nhap tu dong */

	/**
	 * "Nháp tự động" — giu lai phan dang go do khi dong nham tab / het phien dang nhap / trinh duyet
	 * sap, tra lai o lan mo sau. Truoc day thu nay nam trong module tab "Lịch sử" (chang E) va mat
	 * theo khi tab do bi bo; nay dat vao DUNG lop bus, vi bus moi la noi so huu bus.dirty va la noi
	 * DUY NHAT ca 3 duong ghi (nguoi go / AI sua ho / hoan tac) di qua — de o module UI thi moi duong
	 * ghi phai tu nho luu, lech nhau la mat chu.
	 *
	 * Chi luu vao localStorage, KHONG gui server: day la ban chua luu, day len server la bien no
	 * thanh "da luu" — dung thu ma nguoi dung chua dong y.
	 *
	 * Ban nhap doc len KHONG duoc tu ap dung: lam vay la tu doi noi dung tren canvas ma nguoi dung
	 * khong yeu cau (ban nhap co the la cua vai ngay truoc, tu 1 phien khac). Chi dung o dang "cho
	 * quyet dinh" (pendingDraft) va bao ra panel "Sửa" bang su kien 'autodraft' de no hien dai hoi
	 * Khoi phuc / Bo.
	 */
	var DRAFT_PREFIX  = 'wpds_draft_';
	/* Qua han thi bo: khoi phuc 1 doan van hang tuan truoc len trang DANG CHAY nguy hiem hon la mat
	   no — trong khoang do trang co the da deploy lai vai lan. */
	var DRAFT_MAX_AGE = 7 * 24 * 60 * 60 * 1000;
	/* Ban nhap doc duoc luc tai trang, CHUA ap dung. null = khong co gi de hoi. */
	var pendingDraft  = null;

	function draftKey( postId ) {
		return DRAFT_PREFIX + ( postId || 0 );
	}

	function dropDraft( postId ) {
		try {
			window.localStorage.removeItem( draftKey( postId ) );
		} catch ( e ) { /* xem writeDraft() */ }
	}

	function writeDraft() {
		var postId = bus.postId;
		if ( ! postId ) { return; }
		try {
			if ( dirtyCount() === 0 ) {
				// Con ban nhap cu CHUA hoi y kien nguoi dung thi khong duoc xoa: ngay sau khi tai trang
				// dirty von rong, xoa o day la tu tay vut mat dung thu minh dang dinh cuu.
				if ( pendingDraft && pendingDraft.postId === postId ) { return; }
				window.localStorage.removeItem( draftKey( postId ) );
				return;
			}
			window.localStorage.setItem( draftKey( postId ), JSON.stringify( {
				at:     Date.now(),
				values: bus.dirty
			} ) );
		} catch ( e ) {
			/* localStorage khong dung duoc (che do rieng tu, het quota) — nhap tu dong la tien nghi,
			   khong duoc phep lam hong luong sua chinh. Im lang bo qua. */
		}
	}

	/** Doc + don ban nhap cua 1 trang. Tra null neu khong co / hong / qua han. */
	function readDraft( postId ) {
		var raw = null;
		try {
			raw = window.localStorage.getItem( draftKey( postId ) );
		} catch ( e ) {
			return null;
		}
		if ( ! raw ) { return null; }

		var data = null;
		try {
			data = JSON.parse( raw );
		} catch ( e ) {
			data = null;
		}
		if ( ! data || ! data.values || typeof data.values !== 'object' || ! data.at ) {
			dropDraft( postId );
			return null;
		}
		if ( ( Date.now() - data.at ) > DRAFT_MAX_AGE ) {
			dropDraft( postId );
			return null;
		}
		return data;
	}

	/**
	 * Doi chieu ban nhap voi so do VUA tai xong, chi giu lai phan con y nghia:
	 *   - o da bien mat khoi so do (deploy lai, doi HTML) -> bo, vi khoi phuc vao cho khong con ton
	 *     tai chi to ra "skipped" luc luu;
	 *   - o ma noi dung DA LUU gio da trung dung ban nhap -> khong con gi de cuu.
	 * Goi SAU indexFields() (can byMeta).
	 */
	function pickUpDraft( postId ) {
		pendingDraft = null;

		var stored = readDraft( postId );
		if ( ! stored ) {
			emit( 'autodraft', null );
			return;
		}

		var keep = {}, count = 0, mk;
		for ( mk in stored.values ) {
			if ( ! Object.prototype.hasOwnProperty.call( stored.values, mk ) ) { continue; }
			if ( ! byMeta[ mk ] ) { continue; }
			if ( sameValue( stored.values[ mk ], byMeta[ mk ].value ) ) { continue; }
			keep[ mk ] = stored.values[ mk ];
			count++;
		}

		if ( count ) {
			pendingDraft = { postId: postId, at: stored.at, values: keep, count: count };
		} else {
			dropDraft( postId );
		}
		emit( 'autodraft', pendingDraft );
	}

	/**
	 * Mot cho duy nhat bao "danh sach chua luu vua doi": su kien bus 'dirty' cho module da san sang,
	 * va DOM event 'wpds:dirty' cho module gan listener truoc khi bus kip ton tai.
	 */
	function notifyDirty() {
		// Ghi nhap TRUOC khi bao ai: listener co the lam gi do lau/loi, ban nhap phai an toan truoc da.
		writeDraft();
		refreshStatus();
		emit( 'dirty', bus.dirty );
		document.dispatchEvent( new CustomEvent( 'wpds:dirty', { detail: bus.dirty } ) );
	}

	function refreshStatus( canvas ) {
		var n = dirtyCount();
		if ( n > 0 ) {
			status( n + ' ô chưa lưu', canvas );
			return;
		}
		status( fields.length + ' ô có thể sửa', canvas );
	}

	/* ------------------------------------------------------------------ Gui xuong canvas */

	function sendToCanvas( canvas, type, payload ) {
		var target = canvas || active;
		if ( ! target || ! target.frame || ! target.frame.contentWindow ) { return; }
		target.frame.contentWindow.postMessage(
			{ source: 'wpds-editor', type: type, payload: payload || {} },
			target.origin
		);
	}

	/**
	 * Ve lai 1 o tren canvas. Bo qua nhung field khong ton tai duoi DOM: repeater (compile thanh
	 * vong lap, khong co 1 node duy nhat de thay noi dung) va 6 field SEO (nam trong <head>).
	 */
	function previewField( field, value ) {
		if ( ! field || ! field.field_key || field.type === 'repeater' ) { return; }
		sendToCanvas( canvasByPostId( loadedPostId ), 'field:preview', {
			sectionKey: field.section_key,
			fieldKey:   field.field_key,
			type:       field.type,
			value:      value
		} );
	}

	/* ------------------------------------------------------------------ Su kien noi bo */

	var listeners = {};

	function on( name, fn ) {
		if ( typeof fn !== 'function' ) { return; }
		if ( ! listeners[ name ] ) { listeners[ name ] = []; }
		listeners[ name ].push( fn );
	}

	function emit( name, payload ) {
		var list = listeners[ name ];
		if ( ! list ) { return; }
		for ( var i = 0; i < list.length; i++ ) {
			// Try/catch tung listener: 1 module loi khong duoc phep chan cac module con lai — nhat
			// la 'saved', neu chan giua chung thi cache va giao dien lech nhau.
			try {
				list[ i ]( payload );
			} catch ( err ) {
				if ( window.console && window.console.error ) {
					window.console.error( '[WPDS] listener "' + name + '" lỗi:', err );
				}
			}
		}
	}

	/* ------------------------------------------------------------------ Nhan tin tu canvas */

	function originAllowed( origin ) {
		if ( origin === window.location.origin ) { return true; }
		for ( var i = 0; i < canvases.length; i++ ) {
			if ( canvases[ i ].origin === origin ) { return true; }
		}
		return false;
	}

	window.addEventListener( 'message', function ( e ) {
		if ( ! originAllowed( e.origin ) ) {
			return;
		}
		var msg = e.data;
		if ( ! msg || msg.source !== 'wpds-canvas' ) {
			return;
		}

		// PHAI khop dung 1 trong nhung iframe canvas minh dung ra. Trang deploy co the tu nhung them
		// iframe cung origin (quang cao, bang nhung); doan bua ve "canvas dang lam viec" la ghi nham
		// noi dung sang trang khac.
		var canvas = canvasBySource( e.source );
		if ( ! canvas ) {
			return;
		}
		var p = msg.payload || {};

		if ( msg.type === 'canvas:ready' ) {
			active = canvas;
			setFrameHeight( canvas, p.height );
			applyWidth( canvas, currentWidth( canvas ) );

			ensureFields( canvas ).then( function () {
				refreshStatus( canvas );
				// Iframe vua tai lai thi moi preview chua luu deu bay mat — ve lai de man hinh khop
				// voi thu dang nam trong bus.dirty.
				var k;
				for ( k in bus.dirty ) {
					if ( Object.prototype.hasOwnProperty.call( bus.dirty, k ) ) {
						previewField( byMeta[ k ], bus.dirty[ k ] );
					}
				}
			}, function () {} );
			return;
		}

		// Noi dung phinh ra sau khi sua/xem thu de xuat cua AI. Khong nghe thi iframe giu nguyen chieu
		// cao luc vua tai xong va phan duoi bi cat cut.
		if ( msg.type === 'canvas:height' ) {
			setFrameHeight( canvas, p.height );
			return;
		}

		if ( msg.type === 'field:selected' ) {
			active = canvas;
			ensureFields( canvas ).then( function () {
				// Doi chieu section_key + field_key voi so do REST. field co the la null khi nguoi
				// dung bam trung vung header/footer dung chung — dung la truong hop
				// hop le, module tab "Sửa" tu hien thong bao.
				emit( 'select', byPos[ p.sectionKey + ' ' + p.fieldKey ] || null );
			}, function () {
				emit( 'select', null );
			} );
			return;
		}

		// "Chọn khối" — xem bus.blockSelectMode()/bus.blockStep() va docblock cua wpds-editor-bridge.js.
		// p.fields la mang {sectionKey,fieldKey} THO tu iframe; doi chieu qua byPos de co field DAY DU
		// (label/type/value...) giong het cach field:selected da lam cho 1 field don.
		if ( msg.type === 'block:selected' ) {
			active = canvas;
			ensureFields( canvas ).then( function () {
				var list = ( p.fields || [] ).map( function ( pos ) {
					return byPos[ pos.sectionKey + ' ' + pos.fieldKey ] || null;
				} ).filter( function ( f ) { return !! f; } );
				bus.selectedBlock = { fields: list, canExpand: !! p.canExpand, canCollapse: !! p.canCollapse, selector: p.selector || '' };
				emit( 'select-block', bus.selectedBlock );
			}, function () {
				bus.selectedBlock = null;
				emit( 'select-block', null );
			} );
			return;
		}
		if ( msg.type === 'block:none' ) {
			bus.selectedBlock = null;
			emit( 'select-block', null );
			toast( 'Không tìm thấy ô nội dung nào quanh chỗ vừa bấm.', 'info' );
			return;
		}

		// Bam trung cho KHONG PHAI o sua duoc. Truoc day cau noi im lang hoan toan, nguoi dung
		// tuong trinh sua hong. Giai thich ngan gon, co chan lap (1 lan / 2 giay) vi nguoi dung
		// thuong bam vai phat lien tiep vao dung cho do khi thay khong an gi.
		if ( msg.type === 'field:none' ) {
			var now = ( new Date() ).getTime();
			if ( now - lastMissToast > 2000 ) {
				lastMissToast = now;
				toast( missMessage( p ), 'info' );
			}
			return;
		}

		// Nguoi dung go THANG tren trang. Cau noi chi bao "o nay vua co chu moi", con viec nho gia tri
		// chua luu van la cua bus — khong ghi lai thi bam Lưu se khong co gi de gui len.
		// Chi nhan khi so do trong bo nho DUNG la cua trang vua go: byPos la so do cua loadedPostId,
		// lay nham se ghi chu cua trang nay de len o cung ten cua trang khac.
		if ( msg.type === 'field:input' ) {
			if ( canvas.postId !== loadedPostId ) {
				return;
			}
			var typed = byPos[ p.sectionKey + ' ' + p.fieldKey ];
			if ( typed ) {
				bus.setDirty( typed.meta_key, p.value );
			}
		}
	} );

	/* ------------------------------------------------------------------ Ghi (mot cua duy nhat) */

	/**
	 * POST /page/{id}/fields. Moi duong ghi (nguoi go o chang C, AI sua ho o chang D, hoan tac o
	 * chang E) deu di qua day: 1 cho xu ly nonce het han, 1 cho cap nhat cache + ve lai canvas,
	 * 1 cho ban su kien 'saved' cho so lich su.
	 *
	 * QUAN TRONG: hien lai bang res.values (gia tri SAU sanitize cua server), khong phai chuoi vua
	 * go — wp_kses_post()/esc_url_raw() co the da cat bot.
	 */
	function save( map ) {
		var payload = map || bus.dirty;
		var keys = [], k;
		for ( k in payload ) {
			if ( Object.prototype.hasOwnProperty.call( payload, k ) ) { keys.push( k ); }
		}
		if ( ! keys.length ) {
			return Promise.resolve( { success: false, error: 'Không có thay đổi nào để lưu.', saved: [], skipped: [], values: {} } );
		}

		var canvas = canvasByPostId( loadedPostId ) || active;

		return ensureFields( canvas ).then( function () {
			status( 'Đang lưu…', canvas );
			return api( 'page/' + bus.postId + '/fields', {
				method: 'POST',
				body: { fields: payload }
			} );
		} ).then( function ( res ) {
			if ( ! res || ! res.success ) {
				status( ( res && res.error ) || 'Lưu không thành công.', canvas );
				toast( ( res && res.error ) || 'Lưu không thành công.', 'error' );
				return res || { success: false, error: 'Lưu không thành công.', saved: [], skipped: [], values: {} };
			}

			var saved  = res.saved || [];
			var values = res.values || {};
			var i, field, clean;

			for ( i = 0; i < saved.length; i++ ) {
				field = byMeta[ saved[ i ] ];
				clean = Object.prototype.hasOwnProperty.call( values, saved[ i ] ) ? values[ saved[ i ] ] : payload[ saved[ i ] ];
				if ( field ) {
					field.value = clean;
					if ( typeof field.original !== 'undefined' ) {
						field.dirty = ! sameValue( field.value, field.original );
					}
					previewField( field, clean );
					// Go vien "chưa lưu" tren canvas. Cau noi chi biet o da luu khi minh bao — khong
					// bao thi vien do dinh mai va nguoi dung tuong van con thay doi chua luu.
					if ( field.field_key ) {
						sendToCanvas( canvasByPostId( loadedPostId ), 'field:saved', {
							sectionKey: field.section_key,
							fieldKey:   field.field_key
						} );
					}
				}
				delete bus.dirty[ saved[ i ] ];
			}

			// skipped = key khong nam trong whitelist (so do ∪ 6 key SEO). Server im lang bo qua,
			// neu khong bao thi nguoi dung tuong da luu. Giu nguyen trong bus.dirty de khong nuot
			// mat noi dung ho vua go.
			if ( res.skipped && res.skipped.length ) {
				toast( 'Có ' + res.skipped.length + ' ô không lưu được vì không còn trong sơ đồ trang.', 'error' );
			}

			notifyDirty();
			refreshStatus( canvas );
			emit( 'saved', res );
			return res;
		}, function ( err ) {
			status( 'Lỗi kết nối khi lưu.', canvas );
			toast( 'Lỗi kết nối khi lưu — thay đổi vẫn được giữ trong trình duyệt.', 'error' );
			throw err;
		} );
	}

	/* ------------------------------------------------------------------ Panels cua AI Copilot */

	/**
	 * 2 vung chua cua 2 tab ben panel AI. Markup do FILE PHP KHAC them (class-ai-panel.php):
	 *   - [data-wpds-edit-root]      : tab "Sửa" (chang C).
	 *   - [data-wpds-ai-history-root]: tab "Lịch sử" (thay cho tab "Gợi ý" chang D cu).
	 * Khong co thi de null, module tuong ung tu bo qua — de bus khong chet khi 1 chang chua len.
	 * Luu y chi co DUNG 1 bo panel cho MOI canvas, nen module phai tu hien ro dang sua trang nao.
	 */
	var panels = {
		edit:    document.querySelector( '[data-wpds-edit-root]' ),
		history: document.querySelector( '[data-wpds-ai-history-root]' )
	};

	/* ------------------------------------------------------------------ Hop dong bus */

	var bus = {
		postId:   active ? active.postId : 0,
		restRoot: restRoot(),
		nonce:    restNonce(),
		fields:   fields,
		seo:      seo,
		hiddenBlocks: hiddenBlocks,
		dirty:    {},
		panels:   panels,
		/** Khoi dang duoc chon qua "Chọn khối" — { fields:[...], canExpand, canCollapse } | null. Cap
		 *  nhat boi nhanh xu ly message 'block:selected'/'block:none' o tren; doc them o su kien
		 *  'select-block' (emit cung luc) thay vi tu doc bien nay truc tiep khi co the. */
		selectedBlock: null,

		el:    el,
		toast: toast,
		api:   api,
		on:    on,
		emit:  emit,

		fieldByMeta: function ( metaKey ) {
			return byMeta[ metaKey ] || null;
		},

		isDirty: function () {
			return dirtyCount() > 0;
		},

		/** Ghi nho gia tri chua luu + ve lai ngay tren canvas. Chua dung toi server. */
		setDirty: function ( metaKey, value ) {
			var field = byMeta[ metaKey ] || null;
			// Go tro lai dung gia tri dang luu thi coi nhu het "chua luu" — neu khong, canh bao roi
			// trang se keu oan va nut Luu luon sang.
			if ( field && sameValue( value, field.value ) ) {
				delete bus.dirty[ metaKey ];
			} else {
				bus.dirty[ metaKey ] = value;
			}
			previewField( field, value );
			notifyDirty();
		},

		/** metaKey rong = xoa het. Chi quen thao tac cuc bo, KHONG khoi phuc noi dung tren canvas. */
		clearDirty: function ( metaKey ) {
			if ( metaKey ) {
				delete bus.dirty[ metaKey ];
			} else {
				wipeDirty();
			}
			notifyDirty();
		},

		/**
		 * Nhap tu dong (xem khoi "Nhap tu dong" o tren). Module UI tab "Sửa" goi 3 ham nay, khong
		 * dung thang localStorage — quy uoc khoa/han dung/loc theo so do chi nam o 1 cho.
		 *
		 * TEN PHAI LA autoDraft, KHONG duoc dat la 'draft': bus DA CO bus.draft(metaKey, value) cua
		 * chang D (day 1 de xuat cua AI xuong canvas de xem thu) va bus.clearDraft() di kem. Dat trung
		 * ten thi trong CUNG 1 object literal cai sau de chet cai truoc — im lang, khong loi gi.
		 */
		autoDraft: {
			/** @return {?{count:number, at:number}} null = khong co ban nhap nao dang cho quyet dinh. */
			info: function () {
				return pendingDraft ? { count: pendingDraft.count, at: pendingDraft.at } : null;
			},

			/** Do ban nhap vao dirty (qua setDirty nen canvas ve lai + badge dung ngay). @return {number} so o da khoi phuc. */
			restore: function () {
				if ( ! pendingDraft ) { return 0; }
				var values = pendingDraft.values;
				var count  = 0, mk;
				// Bo pendingDraft TRUOC vong lap: setDirty -> notifyDirty -> writeDraft, ma writeDraft
				// dang co chot "con ban nhap chua giai quyet thi khong ghi de" — con giu thi ban nhap
				// moi khong duoc ghi xuong.
				pendingDraft = null;
				for ( mk in values ) {
					if ( ! Object.prototype.hasOwnProperty.call( values, mk ) ) { continue; }
					// So do co the vua doi giua luc hoi va luc bam Khoi phuc (deploy lai o tab khac).
					if ( ! byMeta[ mk ] ) { continue; }
					bus.setDirty( mk, values[ mk ] );
					count++;
				}
				emit( 'autodraft', null );
				return count;
			},

			discard: function () {
				var postId = pendingDraft ? pendingDraft.postId : bus.postId;
				pendingDraft = null;
				dropDraft( postId );
				// Neu trong luc chua tra loi ma nguoi dung da go thu khac, phan do dang nam CHUNG 1 khoa
				// vua bi xoa — ghi lai ngay. Khong con gi chua luu thi writeDraft() tu bo qua.
				writeDraft();
				emit( 'autodraft', null );
			}
		},

		/** Chi ve lai tren canvas, khong dung toi bus.dirty — dung cho xem thu goi y cua AI. */
		preview: function ( metaKey, value ) {
			previewField( byMeta[ metaKey ] || null, value );
		},

		/**
		 * Ban NHAP cua AI len canvas — khac preview() o cho canvas TU NHO gia tri cu va to vien vang,
		 * nen bo de xuat la tra lai duoc nguyen trang ma admin khong phai giu ban sao gia tri cu
		 * (admin co the mat state khi doi tab hoac panel ve lai). Xem field:draft trong
		 * wpds-editor-bridge.js.
		 */
		draft: function ( metaKey, value ) {
			var field = byMeta[ metaKey ];
			if ( ! field || ! field.field_key || field.type === 'repeater' ) { return; }
			sendToCanvas( canvasByPostId( loadedPostId ), 'field:draft', {
				sectionKey: field.section_key,
				fieldKey:   field.field_key,
				type:       field.type,
				value:      value
			} );
		},

		/** Bo nhap, tra o do ve dung gia tri truoc khi xem thu. */
		clearDraft: function ( metaKey ) {
			var field = byMeta[ metaKey ];
			if ( ! field || ! field.field_key ) { return; }
			sendToCanvas( canvasByPostId( loadedPostId ), 'field:draft-clear', {
				sectionKey: field.section_key,
				fieldKey:   field.field_key
			} );
		},

		/**
		 * Bat/tat che do go THANG tren trang cho 1 o (contenteditable trong iframe). Duong ve la
		 * message field:input -> bus.setDirty(), da noi san o phan nghe message phia tren, nen o
		 * nhap ben panel va chu tren trang luon khop nhau.
		 * Anh va danh sach lap khong go thang duoc: anh khong co chu de sua, con repeater khong co
		 * 1 node duy nhat tren DOM.
		 */
		inlineEdit: function ( metaKey ) {
			var field = byMeta[ metaKey ];
			if ( ! field || ! field.field_key || field.type === 'image' || field.type === 'repeater' ) {
				return false;
			}
			sendToCanvas( canvasByPostId( loadedPostId ), 'edit:enable', {
				sectionKey: field.section_key,
				fieldKey:   field.field_key,
				type:       field.type
			} );
			return true;
		},

		inlineEditOff: function () {
			sendToCanvas( canvasByPostId( loadedPostId ), 'edit:disable', {} );
		},

		/**
		 * Bat/tat che do "Chọn khối" (xem docblock wpds-editor-bridge.js). Tat se tu xoa
		 * bus.selectedBlock NGAY o day (khong cho iframe bao ve) VA phat su kien 'select-block' —
		 * thieu buoc phat su kien nay thi module KHAC bus (vd 2 nut chen khoi cua tab Chat,
		 * wpds-ai-panel.js) van tuong khoi cu con duoc chon, bam vao chi lang le khong lam gi.
		 */
		blockSelectMode: function ( enabled ) {
			if ( ! enabled ) {
				bus.selectedBlock = null;
				emit( 'select-block', null );
			}
			sendToCanvas( canvasByPostId( loadedPostId ), 'block:mode', { enabled: !! enabled } );
		},

		/** dir: 'up' (mo rong len 1 cap to tien) | 'down' (thu hep xuong 1 cap). */
		blockStep: function ( dir ) {
			sendToCanvas( canvasByPostId( loadedPostId ), 'block:step', { dir: dir === 'down' ? 'down' : 'up' } );
		},

		/**
		 * "Ẩn cả khối" (kem "Ẩn khối + chèn shortcode" neu co $replaceShortcode) — POST
		 * page/{id}/hidden-blocks, luu $selector (da tinh san o wpds-editor-bridge.js::cssSelectorFor()).
		 * Server chi LUU postmeta o day; hieu ung THAT SU (CSS an, va HTML chen neu co) chi xuat hien
		 * tren TRANG CONG KHAI o lan tai SAU (Front_Renderer::print_hidden_blocks_css()/
		 * print_block_replace_templates()) — khong tu doi gi tren canvas admin ngay, goi bus.reload()
		 * rieng neu can thay ngay tren iframe.
		 *
		 * @param {?string} replaceShortcode Chuoi "[wpds_tag ...]" tu Shortcode_Engine::insertable_blocks()
		 *                  — tuy chon; server kiem lai dinh dang + whitelist truoc khi luu (khong tin
		 *                  chuoi client gui len, xem Field_REST_Controller::is_valid_replace_shortcode()).
		 * @return {Promise<object>} { success, id?, hidden_blocks?, error? }
		 */
		hideBlock: function ( selector, label, replaceShortcode ) {
			if ( ! bus.postId || ! selector ) {
				return Promise.resolve( { success: false, error: 'Thiếu vị trí khối.' } );
			}
			var body = { selector: selector, label: label || '' };
			if ( replaceShortcode ) { body.replace_shortcode = replaceShortcode; }
			return api( 'page/' + bus.postId + '/hidden-blocks', {
				method: 'POST',
				body: body
			} ).then( function ( res ) {
				if ( res && res.success && res.hidden_blocks ) {
					replaceAll( hiddenBlocks, res.hidden_blocks );
				}
				return res;
			} );
		},

		/** @return {Promise<object>} { success, hidden_blocks?, error? } */
		unhideBlock: function ( hbId ) {
			if ( ! bus.postId || ! hbId ) {
				return Promise.resolve( { success: false, error: 'Thiếu mã khối.' } );
			}
			return api( 'page/' + bus.postId + '/hidden-blocks/' + encodeURIComponent( hbId ) + '/restore', {
				method: 'POST'
			} ).then( function ( res ) {
				if ( res && res.success && res.hidden_blocks ) {
					replaceAll( hiddenBlocks, res.hidden_blocks );
				}
				return res;
			} );
		},

		/** Cuon toi o do trong iframe va to vien chon (canvas se ban nguoc 'field:selected' len). */
		focusOnCanvas: function ( metaKey ) {
			var field = byMeta[ metaKey ];
			if ( ! field || ! field.field_key ) { return; }
			sendToCanvas( canvasByPostId( loadedPostId ), 'field:focus', {
				sectionKey: field.section_key,
				fieldKey:   field.field_key
			} );
		},

		save: save,

		/**
		 * Lam moi CA field-cache LAN chinh iframe canvas.
		 *
		 * Vi sao phai lam ca 2, khong chi field-cache: cac duong goi ham nay (Khoi phuc lich su, Hoan
		 * tac AI, Chat tu sua) deu ghi THANG xuong postmeta, KHONG di qua bus.dirty/bus.save(). Trang
		 * PHP trong iframe chi doc lai postmeta khi co 1 REQUEST HTTP MOI toi no — ban than iframe
		 * dang mo KHONG tu biet du lieu duoi no da doi, nen chi refetch field-cache (nhu ban cu ham
		 * nay lam) thi panel "Sửa" dung nhung ban xem truoc tren canvas van dung y nguyen noi dung CU.
		 *
		 * Doi frame.src (giong het nut "Tải lại" co san, [data-wpds-canvas-reload] o buildBar phia
		 * tren) de ep iframe tai lai THAT SU — khi xong no tu ban 'canvas:ready', nhanh xu ly da co
		 * san se goi ensureFields() (refetch field-cache, vi 2 con tro da ve 0 duoi day nen KHONG bi
		 * cache chan) roi tu ve lai moi preview con dang nam trong bus.dirty. Khong goi thang
		 * loadFields() o day nua de tranh goi REST 2 lan cho cung 1 lan reload.
		 *
		 * LUU Y HOP DONG PROMISE: nhanh co iframe tra ve NGAY (Promise.resolve(null)) — KHONG doi den
		 * khi field-cache/'canvas:ready' that su xong. Goi .then() o day chi bao dam "da RA LENH tai
		 * lai", khong bao dam "du lieu da moi". Cac noi dang goi (wpds-ai-history.js, wpds-ai-panel.js)
		 * hien khong phu thuoc field-cache moi ngay sau .then() nen an toan, nhung module MOI muon doc
		 * bus.fields/byMeta ngay sau reload() thi PHAI tu nghe su kien 'loaded' thay vi tin promise nay.
		 */
		reload: function () {
			var canvas = canvasByPostId( loadedPostId ) || active;
			// Ha 2 con tro xuong 0 de qua duoc cua gop request cua ensureFields() — reload() la yeu
			// cau ro rang "lay lai tu server", khong duoc coi field-cache hien co la da du.
			loadedPostId  = 0;
			loadingPostId = 0;
			if ( canvas && canvas.frame ) {
				status( 'Đang tải lại…', canvas );
				canvas.frame.src = canvas.url;
				return Promise.resolve( null );
			}
			return loadFields( active );
		}
	};

	/* ------------------------------------------------------------------ Tab du an dang mo */

	/**
	 * Bao cho cac module biet TAB NAO cua man Chi tiet dự án dang mo ('overview'|'pages'|...).
	 *
	 * Vi sao can: panel AI Copilot gio hien o ca 6 tab, nhung tab "Sửa" chi lam viec duoc khi co ban
	 * xem truoc — tuc chi o tab Pages. O cac tab khac no phai chi duong ve thay vi bao "bấm vào chữ
	 * trên bản xem trước" trong khi khong co ban xem truoc nao tren man hinh.
	 *
	 * Doc TRANG THAI DOM sau cu bam thay vi tu quan ly: wpds-ui.js::initTabs() gan listener THANG len
	 * tung nut, ma listener gan trang chay TRUOC khi su kien noi len document — nen toi luc doan nay
	 * chay thi aria-selected da la gia tri moi. Khong phu thuoc thu tu enqueue.
	 *
	 * Loc theo tien to 'wpds-project-tab-': panel AI cung dung class .wpds-ui-tab cho 3 tab cua no
	 * (Chat/Sửa/Gợi ý), khong loc thi bam "Chat" cung bi hieu la doi tab du an.
	 */
	var PROJECT_TAB_PREFIX = 'wpds-project-tab-';

	function projectTabKey( tab ) {
		var id = tab && tab.getAttribute ? ( tab.getAttribute( 'aria-controls' ) || '' ) : '';
		return id.indexOf( PROJECT_TAB_PREFIX ) === 0 ? id.slice( PROJECT_TAB_PREFIX.length ) : '';
	}

	bus.projectTab = projectTabKey( document.querySelector( '.wpds-ui-tab[aria-controls^="' + PROJECT_TAB_PREFIX + '"][aria-selected="true"]' ) );

	document.addEventListener( 'click', function ( e ) {
		var tab = e.target && e.target.closest ? e.target.closest( '.wpds-ui-tab' ) : null;
		if ( ! tab ) { return; }
		var key = projectTabKey( tab );
		if ( key === '' || key === bus.projectTab ) { return; }
		bus.projectTab = key;
		emit( 'project-tab', key );
	} );

	window.WPDSCanvas = bus;

	/* ------------------------------------------------------------------ Canh bao roi trang */

	window.addEventListener( 'beforeunload', function ( e ) {
		if ( ! bus.isDirty() ) {
			return undefined;
		}
		// Trinh duyet doi moi hien hop thoai chuan cua no; chuoi minh dat khong con duoc hien thi
		// nhung van phai tra ve gia tri khac rong.
		e.preventDefault();
		e.returnValue = 'Còn thay đổi chưa lưu.';
		return 'Còn thay đổi chưa lưu.';
	} );

	/* ------------------------------------------------------------------ Khoi dong */

	// Nap so do ngay, khong doi canvas:ready: iframe cham hoac loi tai thi panel "Sửa" van co du
	// lieu de lam viec.
	loadFields( active ).then( null, function () {} );
	refitAll();

	document.dispatchEvent( new CustomEvent( 'wpds-canvas-ready' ) );
}() );
