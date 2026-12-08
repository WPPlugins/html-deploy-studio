/**
 * HTML Deploy Studio — Live Canvas / module "Sửa" (chặng C).
 *
 * Dung O NHAP THAT trong tab "Sửa" cua panel AI Copilot, cho tung loai field, va noi chung vao
 * duong luu duy nhat cua he thong.
 *
 * Rang buoc kien truc (co y, dung "don gian hoa"):
 *   - Module nay KHONG goi REST, KHONG nghe postMessage. Moi thu di qua bus window.WPDSCanvas.
 *     Ly do: chang C (nguoi go), chang D (AI sua ho), chang E (hoan tac) deu ghi cung mot cho —
 *     de xu ly nonce hong / mang loi / skipped / ghi lich su chi o DUNG MOT noi. Neu module nay tu
 *     fetch thi 3 duong ghi se lech nhau am tham va khong the truy nguon.
 *   - KHONG tu ghep meta_key bang JS. meta_key do PHP ghep bang sanitize_key + "__"; viet lai quy
 *     tac o phia JS la tao ban sao thu 2, doi 1 ben la lech.
 *   - Hien thi lai SAU khi luu phai lay tu du lieu bus da cap nhat (chinh la "values" server tra ve
 *     sau sanitize), KHONG lay lai chuoi nguoi dung vua go — wp_kses_post()/esc_url_raw() co the da
 *     cat bot the/URL, hien lai cai vua go se noi doi voi nguoi dung.
 *
 * Vi sao richtext dung contenteditable chu khong phai wp_editor()/TinyMCE: field richtext o day la
 * MANH HTML INLINE nam trong 1 the co san (<h2 data-wpds-field>...</h2>), khong phai noi dung bai
 * viet. TinyMCE chuan hoa moi thu ve block <p> (forced_root_block) — luu xuong roi bridge gan
 * innerHTML vao giua <h2> la vo bo cuc. Cong them: panel chi rong 340px (toolbar WP xuong 3-4 dong),
 * va moi instance TinyMCE la 1 iframe phai boot lai — Live Canvas doi field moi lan bam chuot nen
 * churn create/destroy lien tuc.
 */
( function () {
	'use strict';

	/* Go phim toi dau day gia tri xuong canvas toi do, nhung gom 200ms mot lan: dui hon nua thi
	   moi ky tu la 1 lan postMessage + 1 lan ve lai DOM trong iframe (giat o may yeu), cham hon nua
	   thi nguoi dung thay tre. */
	var DEBOUNCE_MS = 200;

	/* Bo the cho phep con lai sau khi loc noi dung DAN vao o richtext.
	   Day la loc theo NHU CAU HIEN THI (dan tu Word vao la lot ca dong <span style="mso-...">, luu
	   duoc that nhung trang nhin nhu hong), KHONG phai loc bao mat — chan bao mat van la
	   wp_kses_post() phia server trong Meta_Boxes::sanitize_value(). */
	var ALLOWED_TAGS = { B: 1, STRONG: 1, I: 1, EM: 1, U: 1, S: 1, A: 1, BR: 1, SPAN: 1, MARK: 1 };

	/* Mau chu/mau nen la thu DUY NHAT duoc giu lai tu thuoc tinh style khi dan. Truoc day bo loc
	   xoa SACH moi thuoc tinh roi con unwrap luon <span> — nghia la nguoi dung to mau xong, copy
	   doan do dan sang cho khac la mat mau, khong hieu vi sao. Chi nhan dung 2 thuoc tinh nay va
	   chi khi gia tri la mau THUAN (hex hoac rgb/rgba so) — khop dung pham vi ma
	   Meta_Boxes::normalize_css_colors() doi sang hex o server, de cai gi hien duoc luc dan thi
	   cung song sot sau khi luu (khong hua roi nuot). */
	var COLOR_VALUE_RE = /^(?:#[0-9a-f]{3,8}|rgba?\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*(?:,\s*(?:0|1|0?\.\d+)\s*)?\))$/i;

	/* The KHOI: khi go bo phai de lai <br> thay cho no. Go thang thi <p>một</p><p>hai</p> dinh lien
	   thanh "mộthai" — dan 1 doan van nhieu doan vao la sai chinh ta ngay cho noi, ma nguoi dung
	   khong hieu vi sao. */
	var BLOCK_TAGS = {
		P: 1, DIV: 1, LI: 1, UL: 1, OL: 1, TR: 1, TD: 1, TH: 1, SECTION: 1, ARTICLE: 1,
		H1: 1, H2: 1, H3: 1, H4: 1, H5: 1, H6: 1, BLOCKQUOTE: 1, PRE: 1
	};

	/* The mang MA chu khong mang chu: phai xoa CA RUOT, khong duoc "bo the giu chu" nhu voi <p>.
	   Word/Google Docs dan sang deu keo theo ca khoi <style> dai hang chuc dong; giu ruot lai la
	   nguyen doan CSS hien ra thanh chu giua doan van, ma nguoi dung khong hieu chu do o dau ra. */
	var DROP_TAGS = {
		SCRIPT: 1, STYLE: 1, TITLE: 1, META: 1, LINK: 1, HEAD: 1,
		NOSCRIPT: 1, TEMPLATE: 1, IFRAME: 1, OBJECT: 1, EMBED: 1
	};

	var bus      = null;
	var host     = null;   // noi do toan bo giao dien cua module
	var selected = { picked: false, field: null };
	/* "Chọn khối" — che do thay the cho chon-1-field, xem bus.blockSelectMode()/docblock
	   wpds-editor-bridge.js. blockSelection = { fields, canExpand, canCollapse } | null.
	   Danh muc khoi chen duoc (GET page/{id}/blocks) dung CHUNG bien cache `blockList` khai bao
	   ben duoi (blockPicker() cua nut "＋ Khối") — cung 1 REST, khong can cache rieng. */
	var blockSelectOn  = false;
	var blockSelection = null;
	/* meta_key field host NGUOI DUNG DA CHU DONG chon (khi khoi khong co san o richtext) — giu qua
	   cac lan render() (vd sau khi bam Mở rộng/Thu hẹp) de KHONG bat chon lai tu dau moi lan ve lai
	   panel. '' = chua chon (KHONG duoc tu dong chon o dau tien — xem buildBlockPanel()). */
	var blockHostMetaKey = '';
	/* meta_key => true = o do BI LOAI KHOI thao tac xoa/chen, du van nam trong blockSelection.fields —
	   Mo rong/Thu hep la tat-ca-hoac-khong-gi theo cap DOM, khong du min de "giu rieng 1 tieu de" —
	   danh sach nay la lop loc THEM giup nguoi dung tu bo bot vai o cu the (xem buildBlockPanel()). */
	var blockExcluded = {};
	/* Tab cua man Chi tiet dự án dang mo ('pages'|'overview'|...). Bus bao qua su kien 'project-tab';
	   xem khoi "Tab du an dang mo" trong wpds-live-canvas.js. */
	var projectTab = '';
	var barRefs  = {};
	// Dang bat che do go thang tren trang hay khong (chi 1 o mot luc, theo o dang chon).
	var inlineOn = false;
	var saving   = false;
	var refocus  = false;

	/* Ban ghi dang cho debounce. Giu ca gia tri chu khong chi giu timer: bam Luu ngay trong 200ms do
	   thi phai day duoc ban cuoi cung vao bus TRUOC khi gui di, neu khong lan luu se thieu dung
	   ky tu vua go. */
	var typeTimer = null;
	var typePush  = null;

	/* metaKey -> attachment ID vua chon trong PHIEN nay. Field kieu image cua WPDS chi luu duoc URL
	   (Meta_Boxes::sanitize_value map image -> esc_url_raw), khong co cho luu ID; POST them key la
	   se roi vao "skipped". Giu ID o day chi de PRESELECT anh dang dung khi mo lai Thu vien —
	   mat sau khi F5, chap nhan duoc vi day chi la tien nghi. */
	var imageIds = {};

	/* ------------------------------------------------------------------ tiện ích chung */

	function el( tag, cls, text ) {
		if ( bus && bus.el ) {
			return bus.el( tag, cls, text );
		}
		var n = document.createElement( tag );
		if ( cls ) { n.className = cls; }
		if ( text !== undefined && text !== null ) { n.textContent = text; }
		return n;
	}

	/**
	 * Icon duong net cho panel — CUNG quy uoc voi Admin_Pages::render_icon() ben PHP (24x24,
	 * stroke=currentColor, width 2). Phai ve lai o day vi bo icon PHP khong duoc lo ra cho JS; giu
	 * dung quy uoc de 2 ben nhin nhu MOT bo, dung 2 phong cach khac nhau.
	 */
	var ICONS = {
		'cloud-upload': '<path d="M16 16l-4-4-4 4"/><path d="M12 12v9"/><path d="M20.39 18.39A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.3"/><path d="M16 16l-4-4-4 4"/>',
		'undo':         '<path d="M3 7v6h6"/><path d="M21 17a9 9 0 0 0-9-9 9 9 0 0 0-6 2.3L3 13"/>',
		'keyboard':     '<rect x="2" y="6" width="20" height="12" rx="2"/><line x1="6" y1="10" x2="6" y2="10"/><line x1="10" y1="10" x2="10" y2="10"/><line x1="14" y1="10" x2="14" y2="10"/><line x1="18" y1="10" x2="18" y2="10"/><line x1="7" y1="14" x2="17" y2="14"/>',
		'layers':       '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>',
		'circle':       '<circle cx="12" cy="12" r="8"/>'
	};

	function icon( name, size ) {
		var svg = document.createElementNS( 'http://www.w3.org/2000/svg', 'svg' );
		svg.setAttribute( 'width', size || 16 );
		svg.setAttribute( 'height', size || 16 );
		svg.setAttribute( 'viewBox', '0 0 24 24' );
		svg.setAttribute( 'fill', 'none' );
		svg.setAttribute( 'stroke', 'currentColor' );
		svg.setAttribute( 'stroke-width', '2' );
		svg.setAttribute( 'stroke-linecap', 'round' );
		svg.setAttribute( 'stroke-linejoin', 'round' );
		svg.setAttribute( 'aria-hidden', 'true' );
		svg.innerHTML = ICONS[ name ] || '';
		return svg;
	}

	/** Nut co ICON NAM TREN nhan (dang trong ban thiet ke) — khac button() thuong la icon nam ngang chu. */
	function stackButton( cls, iconName, text, onClick ) {
		var b = el( 'button', cls );
		b.type = 'button';
		b.appendChild( icon( iconName, 18 ) );
		b.appendChild( el( 'span', null, text ) );
		b.addEventListener( 'click', onClick );
		return b;
	}

	function button( cls, text, onClick ) {
		var b = el( 'button', cls, text );
		b.type = 'button';
		if ( onClick ) { b.addEventListener( 'click', onClick ); }
		return b;
	}

	function toast( message, type ) {
		if ( bus && bus.toast ) { bus.toast( message, type ); }
	}

	function list( node, selector ) {
		return Array.prototype.slice.call( node.querySelectorAll( selector ) );
	}

	/** So sanh gia tri field: repeater la MANG nen phai so sau, khong duoc dung !== tren tham chieu. */
	function sameValue( a, b ) {
		if ( a === b ) { return true; }
		var aObj = a !== null && typeof a === 'object';
		var bObj = b !== null && typeof b === 'object';
		if ( aObj || bObj ) {
			try {
				return JSON.stringify( a ) === JSON.stringify( b );
			} catch ( err ) {
				return false;
			}
		}
		return String( a === null || a === undefined ? '' : a ) === String( b === null || b === undefined ? '' : b );
	}

	function pendingKeys() {
		var out = [];
		var d   = ( bus && bus.dirty ) || {};
		for ( var k in d ) {
			if ( Object.prototype.hasOwnProperty.call( d, k ) ) { out.push( k ); }
		}
		return out;
	}

	function hasPending( metaKey ) {
		return !! ( bus && bus.dirty && Object.prototype.hasOwnProperty.call( bus.dirty, metaKey ) );
	}

	/** Gia tri dang hien thi cua 1 field: ban nhap chua luu neu co, khong thi la ban da luu. */
	function currentValue( field ) {
		if ( hasPending( field.meta_key ) ) {
			return bus.dirty[ field.meta_key ];
		}
		return field.value;
	}

	/** Da khac ban goc luc deploy chua. Tu tinh lai thay vi tin field.dirty, vi field.dirty do server
	 *  tinh luc GET — sau khi luu tai cho thi no cu, ma dung cu lai hien sai badge. */
	function changedFromOriginal( field ) {
		return ! sameValue( currentValue( field ), field.original );
	}

	/* ------------------------------------------------------------------ ghi nhận thay đổi */

	function pushValue( metaKey, value, immediate ) {
		if ( typeTimer ) {
			window.clearTimeout( typeTimer );
			typeTimer = null;
		}
		typePush = { metaKey: metaKey, value: value };

		if ( immediate ) {
			flushPending( true );
			return;
		}
		typeTimer = window.setTimeout( function () {
			typeTimer = null;
			flushPending( true );
		}, DEBOUNCE_MS );
	}

	/** @param {boolean} apply true = ghi not ban dang cho vao bus; false = vut bo no. */
	function flushPending( apply ) {
		if ( typeTimer ) {
			window.clearTimeout( typeTimer );
			typeTimer = null;
		}
		var push = typePush;
		typePush = null;
		if ( apply && push ) {
			bus.setDirty( push.metaKey, push.value );
		}
	}

	/* ------------------------------------------------------------------ lưu / bỏ / hoàn tác */

	function saveAll() {
		if ( saving ) { return; }

		flushPending( true );

		var keys = pendingKeys();
		if ( ! keys.length ) {
			toast( 'Không có thay đổi nào cần lưu.', 'info' );
			return;
		}

		var map = {};
		var i;
		for ( i = 0; i < keys.length; i++ ) {
			map[ keys[ i ] ] = bus.dirty[ keys[ i ] ];
		}

		refocus = !! ( host && document.activeElement && host.contains( document.activeElement ) );
		setSaving( true );

		bus.save( map ).then( function ( res ) {
			setSaving( false );
			// Loi nghiep vu, loi mang VA danh sach o bi bo qua deu da duoc lop bus bao bang toast rieng.
			// Bao lai o day la nguoi dung nhan 2 thong bao chong nhau cho cung 1 su viec — chi con phai
			// bao PHAN MA BUS KHONG BIET: bao nhieu o vua luu xong.
			if ( ! res || ! res.success ) {
				return;
			}
			var savedCount = res.saved ? res.saved.length : 0;
			if ( savedCount ) {
				toast( 'Đã lưu ' + savedCount + ' ô.', 'success' );
			}
			render();
		} ).catch( function () {
			setSaving( false );
		} );
	}

	function setSaving( on ) {
		saving = on;
		if ( barRefs.save ) {
			barRefs.save.disabled    = on;
			barRefs.save.textContent = on ? 'Đang lưu…' : 'Lưu thay đổi';
		}
		if ( barRefs.discard ) { barRefs.discard.disabled = on; }
	}

	function discardField( field ) {
		flushPending( false );
		bus.clearDirty( field.meta_key );
		bus.preview( field.meta_key, field.value );
		render();
		toast( 'Đã bỏ thay đổi chưa lưu của ô này.', 'info' );
	}

	function discardAll() {
		var keys = pendingKeys();
		if ( ! keys.length ) { return; }

		confirmThen( {
			title:       'Bỏ mọi thay đổi?',
			message:     'Sẽ khôi phục ' + keys.length + ' ô về nội dung đã lưu gần nhất. Phần đang gõ dở sẽ mất.',
			okLabel:     'Bỏ thay đổi',
			cancelLabel: 'Giữ nguyên',
			tone:        'warning'
		}, function () {
			flushPending( false );
			var i, f;
			for ( i = 0; i < keys.length; i++ ) {
				f = bus.fieldByMeta( keys[ i ] );
				// Ve lai canvas TRUOC khi xoa dirty: preview() chi ve, khong doc dirty, nhung neu
				// khong ve thi vien vang "da sua" con nguyen ma noi dung da ve cu.
				if ( f ) { bus.preview( f.meta_key, f.value ); }
			}
			bus.clearDirty( '' );
			render();
			toast( 'Đã bỏ mọi thay đổi chưa lưu.', 'info' );
		} );
	}

	function revertToOriginal( field ) {
		confirmThen( {
			title:       'Hoàn tác về bản gốc?',
			message:     'Ô "' + field.label + '" sẽ quay lại nội dung lúc deploy lần đầu.',
			okLabel:     'Hoàn tác',
			cancelLabel: 'Giữ nguyên',
			tone:        'warning'
		}, function () {
			if ( saving ) { return; }
			flushPending( false );

			// Bo ban nhap dang treo truoc: neu con, no se de len ket qua hoan tac ngay lan luu sau.
			bus.clearDirty( field.meta_key );

			// Quy uoc voi tang luu: gia tri null = "khoi phuc ve ban goc trong _wpds_field_seed",
			// khac han chuoi rong (chuoi rong la xoa trang noi dung). Chi module nay gui null.
			var map = {};
			map[ field.meta_key ] = null;

			setSaving( true );
			// Ve lai o MOI duong ra (ke ca khi that bai): ngay tren kia da clearDirty() roi, khong ve
			// lai thi o nhap con hien ban nhap vua bi bo — nguoi dung tuong no van con.
			bus.save( map ).then( function ( res ) {
				setSaving( false );
				render();
				if ( ! res || ! res.success ) {
					return;   // bus da bao loi
				}
				if ( ! res.saved || ! res.saved.length ) {
					// Server tra o nay ve trong 'skipped': trang deploy tu truoc khi co ban chup goc thi
					// khong co gi de lui ve. Noi that, khong bao "đã hoàn tác" cho co le.
					toast( 'Ô này chưa có bản gốc lưu lại nên chưa hoàn tác được.', 'error' );
					return;
				}
				toast( 'Đã hoàn tác về bản gốc.', 'success' );
			} ).catch( function () {
				setSaving( false );
				render();
			} );
		} );
	}

	function confirmThen( opts, onOk ) {
		if ( typeof window.wpdsConfirm === 'function' ) {
			opts.onOk = onOk;
			window.wpdsConfirm( opts );
			return;
		}
		if ( window.confirm( opts.message ) ) { onOk(); }
	}

	/* ------------------------------------------------------------------ thanh hành động */

	function buildBar() {
		var bar = el( 'div', 'wpds-edit-bar' );
		barRefs = {};

		// Hang trang thai: 1 o vuong bo tron chua cham tron + cau chu. O vuong doi mau theo tinh
		// trang (xam = khong co gi de luu, vang = dang co thay doi chua luu) — nhin 1 phat la biet,
		// khong phai doc chu.
		barRefs.info = el( 'div', 'wpds-edit-bar-info' );
		barRefs.infoDot = el( 'span', 'wpds-edit-bar-dot' );
		barRefs.infoDot.appendChild( icon( 'circle', 14 ) );
		barRefs.infoText = el( 'span', 'wpds-edit-bar-info-text' );
		barRefs.info.appendChild( barRefs.infoDot );
		barRefs.info.appendChild( barRefs.infoText );
		bar.appendChild( barRefs.info );

		var actions = el( 'div', 'wpds-edit-bar-actions' );
		barRefs.save = stackButton( 'wpds-ui-btn wpds-ui-btn-primary wpds-edit-btn-stack', 'cloud-upload', 'Lưu thay đổi', saveAll );
		barRefs.save.title = 'Lưu mọi ô đang có thay đổi (Ctrl/⌘ + S)';
		actions.appendChild( barRefs.save );

		// "Bỏ thay đổi" la nut TRANG CO VIEN (.wpds-ui-btn thuong), khong phai -ghost: trong ban thiet
		// ke no phai can bang thi giac voi nut tim ben canh, ghost thi mo nhat nhu chu thuong.
		barRefs.discard = stackButton( 'wpds-ui-btn wpds-edit-btn-stack', 'undo', 'Bỏ thay đổi', discardAll );
		actions.appendChild( barRefs.discard );

		// "Go thang tren trang": bat contenteditable cho DUNG o dang chon ben trong iframe (bus.inlineEdit
		// -> message edit:enable, xem wpds-editor-bridge.js). Duong ve la field:input -> bus.setDirty,
		// nen chu tren trang va o nhap ben nay luon khop. Anh va danh sach lap khong go thang duoc
		// (anh khong co chu; repeater khong co 1 node duy nhat tren DOM) — luc do bus.inlineEdit tra
		// false va nut tu an di thay vi bam vao khong thay gi xay ra.
		barRefs.inline = stackButton( 'wpds-ui-btn wpds-edit-btn-wide', 'keyboard', 'Gõ thẳng trên trang', function () {
			if ( ! selected.field || ! bus.inlineEdit ) { return; }
			if ( inlineOn ) {
				bus.inlineEditOff();
				inlineOn = false;
			} else {
				inlineOn = bus.inlineEdit( selected.field.meta_key ) === true;
			}
			updateInlineBtn();
		} );
		actions.appendChild( barRefs.inline );

		// "Chọn khối": moi [data-wpds-field] la 1 o RIENG LE trong du lieu (khong co khai niem "card
		// lap lai" — xem Block_Detector), nen muon xoa/thay nguyen 1 khoi (vd luoi san pham) phai tu
		// gom nhieu field lai bang cong cu nay thay vi sua tung o mot. Xem buildBlockPanel().
		barRefs.blockMode = stackButton( 'wpds-ui-btn wpds-edit-btn-wide', 'layers', 'Chọn khối', function () {
			toggleBlockMode( ! blockSelectOn );
		} );
		barRefs.blockMode.title = 'Chọn cả 1 khối nhiều ô (vd lưới sản phẩm) để xoá hoặc thay bằng danh sách động thật';
		actions.appendChild( barRefs.blockMode );

		bar.appendChild( actions );

		barRefs.pending = el( 'div', 'wpds-edit-pending' );
		bar.appendChild( barRefs.pending );

		return bar;
	}

	/**
	 * Nut "Go thang tren trang" chi co nghia voi o co CHU va co 1 node duy nhat tren DOM. Voi anh /
	 * danh sach lap / 6 field SEO (nam trong <head>) thi an han nut di — hien 1 nut bam vao khong
	 * thay gi xay ra con kho hieu hon la khong co nut.
	 */
	function updateInlineBtn() {
		if ( ! barRefs.inline ) { return; }
		var f  = selected.field;
		var ok = !! ( f && bus.inlineEdit && f.type !== 'image' && f.type !== 'repeater' && f.section_key );
		// O DANG CHUA SHORTCODE thi KHONG cho go thang tren trang — day la mot duong mat du lieu
		// that su, khong phai chuyen tham my. Tren trang, cho do khong con la "[wpds_blog]" nua ma
		// la CA KHOI da render (danh sach bai viet); bridge doc lai el.innerHTML moi lan go, nen chi
		// can go 1 ky tu la postmeta bi ghi de bang anh chup HTML tinh cua khoi do — shortcode bien
		// mat vinh vien, va nhin ben ngoai van "binh thuong" nen khong ai phat hien. O soan thao ben
		// panel thi an toan: no lay gia tri tu REST/postmeta chu khong tu DOM cua trang.
		if ( ok && hasShortcode( currentValue( f ) ) ) {
			ok = false;
		}
		barRefs.inline.hidden = ! ok;
		// Chi doi CHU trong <span>, KHONG gan textContent len ca nut: nut nay co icon la nut con,
		// gan textContent se xoa sach icon di (va chi lo ra o lan doi nhan dau tien).
		var inlineLabel = barRefs.inline.querySelector( 'span' );
		if ( inlineLabel ) {
			inlineLabel.textContent = inlineOn ? 'Ngừng gõ trên trang' : 'Gõ thẳng trên trang';
		}
		barRefs.inline.className = 'wpds-ui-btn wpds-edit-btn-wide' + ( inlineOn ? ' wpds-ui-btn-primary' : '' );
	}

	/** True neu gia tri co chua shortcode cua plugin — xem ly do o updateInlineBtn(). */
	function hasShortcode( value ) {
		return typeof value === 'string' && /\[wpds_[a-z_]+/i.test( value );
	}

	function updateBar() {
		if ( ! barRefs.info ) { return; }
		updateInlineBtn();

		var keys = pendingKeys();
		// Chi ghi vao <span> chu, giu nguyen o vuong cham tron ben trai (xem buildBar()).
		if ( barRefs.infoText ) {
			barRefs.infoText.textContent = keys.length
				? keys.length + ' ô đang có thay đổi chưa lưu'
				: 'Chưa có thay đổi nào cần lưu';
		}
		barRefs.info.className = 'wpds-edit-bar-info' + ( keys.length ? ' is-dirty' : '' );

		if ( ! saving ) {
			barRefs.save.disabled    = ! keys.length;
			barRefs.discard.disabled = ! keys.length;
		}

		// Danh sach "cho luu": panel chi hien DUNG 1 o mot luc, khong liet ke thi nguoi dung khong biet
		// minh con dang treo thay doi o cho nao tren trang. O dang mo thi da co badge "Chưa lưu" ngay
		// tren dau roi nen bo ra khoi danh sach — chi liet ke nhung o KHUAT tam mat.
		barRefs.pending.textContent = '';
		var others = keys.filter( function ( k ) {
			return ! selected.field || k !== selected.field.meta_key;
		} );
		if ( ! others.length ) {
			return;
		}
		barRefs.pending.appendChild( el( 'div', 'wpds-edit-pending-title', 'Ô khác đang chờ lưu' ) );
		others.forEach( function ( k ) {
			var f = bus.fieldByMeta( k );
			barRefs.pending.appendChild( button( 'wpds-edit-pending-item', f ? f.label : k, function () {
				// Nhay toi o do TREN TRANG; canvas se ban lai 'select' va panel tu doi theo.
				bus.focusOnCanvas( k );
			} ) );
		} );
	}

	/* ------------------------------------------------------------------ khung nội dung */

	function render() {
		if ( ! host ) { return; }
		host.textContent = '';
		host.appendChild( buildBar() );
		updateBlockModeBtn();

		// Dai "Nháp tự động" nam NGAY DUOI thanh cong cu, tren moi noi dung khac: no la thu duy nhat
		// o day co han su dung (dong tab lan nua la mat), phai thay truoc khi bat dau go tiep.
		var draft = buildDraftBanner();
		if ( draft ) { host.appendChild( draft ); }

		var body = el( 'div', 'wpds-edit-body' );
		host.appendChild( body );

		// Dat TRUOC nhanh "chua chon o nao": canvas khong bi thao di khi doi tab, nen selected.picked
		// van con true sau khi nguoi dung chon 1 o roi sang tab Assets — luc do van phai hien nut
		// chon trang chu khong phai o soan thao cua 1 trang dang khong nhin thay.
		if ( projectTab !== '' && projectTab !== 'pages' ) {
			body.appendChild( pickPageState() );
			updateBar();
			return;
		}

		if ( blockSelectOn ) {
			body.appendChild( buildBlockPanel() );
			updateBar();
			return;
		}

		if ( ! selected.picked ) {
			// Cung mot cach noi voi khung san co trong class-ai-panel.php ("bấm vào chữ hoặc ảnh trên
			// bản xem trước") — hai cau ta cung mot thao tac ma noi khac nhau se lam nguoi dung tuong
			// la hai viec.
			body.appendChild( emptyState( '🖱️', 'Chưa chọn ô nào',
				'Bấm vào chữ hoặc ảnh trên bản xem trước bên trái để chọn ô cần sửa.' ) );
			updateBar();
			return;
		}

		if ( ! selected.field ) {
			// Bam trung phan tu co data-wpds-field nhung khong co trong so do trang: gan nhu luon la
			// vung header/footer dung chung, khong thuoc trang nay.
			body.appendChild( emptyState( '🧩', 'Phần này không thuộc trang',
				'Ô vừa chọn nằm trong phần đầu/chân trang dùng chung, không sửa riêng cho trang này được.' ) );
			updateBar();
			return;
		}

		body.appendChild( buildHead( selected.field ) );
		body.appendChild( buildEditor( selected.field ) );
		body.appendChild( buildFieldActions( selected.field ) );

		updateBar();

		if ( refocus ) {
			refocus = false;
			var first = body.querySelector( 'input, textarea, [contenteditable="true"]' );
			if ( first ) { first.focus(); }
		}
	}

	/* ------------------------------------------------------------------ nháp tự động */

	/**
	 * Dai hoi "Nháp tự động": trinh duyet con giu phan go do cua lan truoc (dong nham tab, het phien,
	 * trinh duyet sap). Ban nhap do lop bus giu va loc san (xem khoi "Nhap tu dong" trong
	 * wpds-live-canvas.js) — o day CHI hien va hoi, khong tu quyet dinh gi.
	 *
	 * Vi sao hoi chu khong tu do vao: canvas se doi noi dung ngay truoc mat nguoi dung ma ho khong
	 * yeu cau, va ban nhap co the la cua may ngay truoc / cua nguoi khac cung tai khoan. Hoi 1 cau
	 * re hon nhieu so voi viec ho tuong trang that da bi doi.
	 *
	 * @return {?HTMLElement} null = khong co ban nhap nao dang cho.
	 */
	function buildDraftBanner() {
		if ( ! bus || ! bus.autoDraft || typeof bus.autoDraft.info !== 'function' ) { return null; }
		var info = bus.autoDraft.info();
		if ( ! info ) { return null; }

		var box = el( 'div', 'wpds-edit-draft' );
		box.appendChild( el( 'div', 'wpds-edit-draft-title', '📝 Còn ' + info.count + ' ô gõ dở chưa lưu' ) );
		box.appendChild( el( 'p', 'wpds-edit-draft-text',
			'Trình duyệt giữ lại từ ' + draftWhen( info.at ) + '. Khôi phục để gõ tiếp, hoặc bỏ nếu không cần nữa.' ) );

		var actions = el( 'div', 'wpds-edit-draft-actions' );
		actions.appendChild( button( 'wpds-ui-btn wpds-ui-btn-sm wpds-ui-btn-primary', 'Khôi phục', function () {
			var n = bus.autoDraft.restore();
			render();
			// Noi ro con 1 buoc nua: khoi phuc chi dua chu ve o nhap + canvas, chua ghi xuong server.
			toast(
				n ? 'Đã khôi phục ' + n + ' ô — bấm "Lưu thay đổi" để ghi lại.' : 'Không còn ô nào để khôi phục.',
				n ? 'success' : 'info'
			);
		} ) );
		actions.appendChild( button( 'wpds-ui-btn wpds-ui-btn-sm', 'Bỏ', function () {
			confirmThen( {
				title:       'Bỏ bản nháp tự động?',
				message:     'Phần gõ dở của ' + info.count + ' ô sẽ mất hẳn, không lấy lại được.',
				okLabel:     'Bỏ bản nháp',
				cancelLabel: 'Giữ lại',
				tone:        'warning'
			}, function () {
				bus.autoDraft.discard();
				render();
				toast( 'Đã bỏ bản nháp tự động.', 'info' );
			} );
		} ) );
		box.appendChild( actions );

		return box;
	}

	/** Moc thoi gian phai doc duoc ngay ("14:35 hôm nay"), khong bat nguoi dung suy tu timestamp. */
	function draftWhen( at ) {
		var d     = new Date( at );
		var two   = function ( n ) { return ( '0' + n ).slice( -2 ); };
		var clock = two( d.getHours() ) + ':' + two( d.getMinutes() );
		if ( d.toDateString() === new Date().toDateString() ) {
			return clock + ' hôm nay';
		}
		return clock + ' ngày ' + two( d.getDate() ) + '/' + two( d.getMonth() + 1 );
	}

	function emptyState( glyph, title, text, action ) {
		var box = el( 'div', 'wpds-ui-state wpds-ai-state' );
		box.appendChild( el( 'div', 'wpds-ui-state-icon wpds-ai-state-icon', glyph ) );
		box.appendChild( el( 'p', 'wpds-ui-state-title', title ) );
		box.appendChild( el( 'p', null, text ) );
		if ( action ) {
			box.appendChild( action );
		}
		return box;
	}

	/**
	 * Trang thai cua tab "Sửa" khi dang KHONG o tab Pages.
	 *
	 * Panel AI hien o ca 6 tab, nhung o Assets/Theme/Deploy/History thi khong co ban xem truoc nao
	 * tren man hinh — bao "bấm vào chữ trên bản xem trước" o do la chi vao cho khong ton tai. Thay
	 * bang 1 nut dua thang toi cho chon trang.
	 *
	 * Nut phai BAM VAO TAB PAGES truoc roi moi cuon: khoi danh sach trang nam trong panel cua tab do,
	 * ma panel dang mang thuoc tinh `hidden` — phan tu an khong co vi tri, cuon toi no la lenh rong.
	 */
	function pickPageState() {
		var go = button( 'wpds-ui-btn wpds-ui-btn-primary wpds-edit-btn-wide', 'Chọn trang để sửa nội dung', function () {
			var tab = document.querySelector( '.wpds-ui-tab[aria-controls="wpds-project-tab-pages"]' );
			if ( tab ) { tab.click(); }
			// Danh sach trang chi ton tai voi du an tu 2 trang tro len — khong co thi cuon toi chinh
			// ban xem truoc, van la cho lam viec dung nghia.
			var target = document.getElementById( 'wpds-project-pages' ) || document.getElementById( 'wpds-project-canvas' );
			if ( target && target.scrollIntoView ) {
				target.scrollIntoView( { behavior: 'smooth', block: 'start' } );
			}
		} );
		return emptyState( '📄', 'Chưa mở trang nào để sửa',
			'Tab này không có bản xem trước. Chọn một trang trong dự án để bắt đầu sửa nội dung.', go );
	}

	/* ------------------------------------------------------------------ Chọn khối */

	function toggleBlockMode( on ) {
		// Bat "Chọn khối" ma dang go thang tren trang (contenteditable) thi PHAI tat truoc — giong
		// het invariant da co o bus.on('select', ...) khi doi sang field khac. Thieu buoc nay: iframe
		// van giu editingEl + contenteditable=true, nhung click handler cua blockMode chan HET moi cu
		// bam (ke ca bam LAI vao dung o dang go) truoc khi toi duoc nhanh "click trong editingEl la
		// no-op" — nguoi dung go dang do bam vao chinh cho minh dang go se bi cuop mat con tro.
		if ( on && inlineOn && bus.inlineEditOff ) {
			bus.inlineEditOff();
			inlineOn = false;
		}
		blockSelectOn = !! on;
		blockSelection    = null;
		blockHostMetaKey  = '';
		blockExcluded     = {};
		if ( bus.blockSelectMode ) { bus.blockSelectMode( blockSelectOn ); }
		render();
	}

	function updateBlockModeBtn() {
		if ( ! barRefs.blockMode ) { return; }
		barRefs.blockMode.className = 'wpds-ui-btn wpds-edit-btn-wide' + ( blockSelectOn ? ' wpds-ui-btn-primary' : '' );
		var label = barRefs.blockMode.querySelector( 'span' );
		if ( label ) { label.textContent = blockSelectOn ? 'Đang chọn khối…' : 'Chọn khối'; }
	}

	/**
	 * Gia tri "coi nhu rong" cho 1 field — KHONG duoc dung chuoi rong that su ('').
	 *
	 * BUG THAT DA GAP: wpds_get_field( $post_id, $key, $default ) (includes/render/wpds-render-functions.php)
	 * coi '' la "chua ai sua o nay" va TU DONG ROI VE $default (chinh la HTML tinh trich xuat luc
	 * deploy) — nen ghi '' vao postmeta KHONG BAO GIO lam noi dung bien mat tren trang that, du DB da
	 * luu dung: Save van thanh cong, nhung trang cong khai (va ca "Xem trang ↗") van hien y nguyen ban
	 * goc, giong nhu chua xoa gi. Rieng ban xem truoc trong iframe canvas KHONG lo ra bug nay vi no ve
	 * lai truc tiep tren DOM (khong di qua wpds_get_field()), nen tuong nham la da xoa duoc.
	 *
	 * Cach vong: ghi 1 GIA TRI THAT (khac '') nhung hien RONG mat nguoi xem:
	 *  - text/richtext: ky tu khoang trang-do-rong U+200B — song sot qua sanitize_text_field()/
	 *    wp_kses_post() (trim() cua PHP khong biet toi ky tu Unicode nay), trinh duyet ve thanh khong
	 *    chiem cho.
	 *  - image: URL that toi 1 anh PNG 1x1 trong suot (wpdsCanvasEditorData.blankImageUrl, xem
	 *    class-plugin.php) — BAT BUOC la URL that vi esc_url_raw() se loai bo moi thu khong giong 1
	 *    URL hop le (ke ca ky tu khoang trang-do-rong), chi con lai '' va roi vao dung bug tren.
	 *  - url/cac kieu khac: KHONG co "URL rong ma van hop le" nao dang tin cay — tra null de goi noi
	 *    BO QUA field do (giu nguyen), thay vi ghi bua 1 gia tri co the pha link/nut.
	 *
	 * @return {?string} null = KHONG xoa duoc field nay (goi noi phai tu bo qua).
	 */
	function blankValueFor( field ) {
		if ( field.type === 'text' || field.type === 'richtext' ) {
			return '\u200B'; // ZERO WIDTH SPACE — viet bang escape, KHONG dan ky tu vo hinh thang vao source.
		}
		if ( field.type === 'image' ) {
			return ( window.wpdsCanvasEditorData && window.wpdsCanvasEditorData.blankImageUrl ) || null;
		}
		return null;
	}

	/**
	 * Xoa (hoac xoa + thay) noi dung 1 khoi nhieu field. VAO HANG CHO qua bus.setDirty() — GIONG HET
	 * moi thay doi khac cua tab nay, khong ghi ngay — nguoi dung van bam "Lưu thay đổi" moi that su
	 * ghi, va con "Bỏ thay đổi" de huy neu doi y truoc khi luu.
	 *
	 * @param {?object} block Muc trong danh muc /page/{id}/blocks (co .shortcode) — null = chi xoa,
	 *                         khong chen gi thay the.
	 * @param {?object} hostField Field richtext lam noi chua shortcode — bat buoc neu co `block`.
	 * @param {boolean} hostElsewhere true = hostField KHONG nam trong khoi da chon (nguoi dung tu chon
	 *                         qua dropdown "chọn 1 ô đoạn văn khác") — can canh bao ro trong dialog,
	 *                         bug thuc te da gap: nguoi dung khong de y hostField nam o vung KHAC (vd
	 *                         banner dau trang) nen tuong shortcode "khong chen dung cho".
	 */
	function applyBlockAction( block, hostField, hostElsewhere ) {
		// Loai bo NGAY cac o nguoi dung da bo chon qua checklist (xem buildBlockPanel()) — khong tinh
		// vao bat ky buoc nao ben duoi, kem ca dem so o hien trong dialog xac nhan.
		var fields = ( ( blockSelection && blockSelection.fields ) || [] ).filter( function ( f ) {
			return ! blockExcluded[ f.meta_key ];
		} );
		// 2 nhanh thoat SOM nay PHAI bao toast — trai lai nut bam se "khong lam gi" ma khong ro ly do
		// (bug thuc te da gap: bam "Bỏ chọn tất cả" trong checklist roi bam "Chỉ xoá khối" thi im lang).
		if ( ! fields.length ) {
			toast( 'Không còn ô nào được chọn — hãy chọn lại ít nhất 1 ô trong checklist bên trên.', 'info' );
			return;
		}
		if ( block && ! hostField ) {
			toast( 'Chưa chọn ô đích để chèn — hãy chọn 1 ô đoạn văn trước.', 'info' );
			return;
		}

		// Dem CHINH XAC so o SE THUC SU bi xoa — khac fields.length: cac kieu khong co "gia tri rong
		// hop le" (repeater va bat ky kieu nao khac blankValueFor() chua xu ly) phai loai ra, neu khong
		// thong bao xac nhan noi "xoa N o" ma chi vai o that su bi xoa, nguoi dung tin nham da xoa het.
		var skipCount  = 0;
		var clearCount = 0;
		fields.forEach( function ( f ) {
			if ( hostField && f.meta_key === hostField.meta_key ) { return; }
			if ( blankValueFor( f ) === null ) { skipCount++; return; }
			clearCount++;
		} );

		var verb    = block ? ( 'Xoá khối và chèn "' + block.label + '"' ) : 'Xoá nội dung khối';
		var message = block
			? 'Sẽ xoá nội dung ' + clearCount + ' ô trong khối đã chọn và chèn "' + block.label + '" thật vào ô "' + ( hostField.label || hostField.meta_key ) + '".'
			: 'Sẽ xoá nội dung ' + clearCount + ' ô trong khối đã chọn.';
		if ( block && hostElsewhere ) {
			message += ' ⚠️ Ô "' + ( hostField.label || hostField.meta_key ) + '" KHÔNG nằm trong khối bạn vừa chọn — nó ở MỘT VỊ TRÍ KHÁC trên trang, không phải ngay trong khối vừa xoá.';
		}
		if ( skipCount ) {
			message += ' Riêng ' + skipCount + ' ô (danh sách lặp hoặc đường dẫn) trong khối KHÔNG xoá được ở đây — giữ nguyên, cần sửa tay qua ô đó nếu muốn.';
		}
		message += ' Thao tác này vào HÀNG CHỜ như mọi thay đổi khác — vẫn phải bấm "Lưu thay đổi" mới ghi thật, và có thể bấm "Bỏ thay đổi" nếu đổi ý trước khi lưu.';

		confirmThen( {
			title:       verb + '?',
			message:     message,
			okLabel:     block ? 'Xoá + Chèn' : 'Xoá khối',
			cancelLabel: 'Thôi',
			tone:        'danger'
		}, function () {
			fields.forEach( function ( f ) {
				if ( hostField && f.meta_key === hostField.meta_key ) { return; }
				var blank = blankValueFor( f );
				if ( blank === null ) { return; }
				bus.setDirty( f.meta_key, blank );
			} );
			if ( block && hostField ) {
				var current = currentValue( hostField );
				bus.setDirty( hostField.meta_key, ( current ? String( current ) + '\n' : '' ) + block.shortcode );
			}
			toast( 'Đã đưa vào hàng chờ — bấm "Lưu thay đổi" để áp dụng thật lên trang.', 'success' );
			toggleBlockMode( false );
		} );
	}

	/**
	 * "Ẩn cả khối" (kèm "Ẩn khối + chèn shortcode" khi có $block) — KHAC HAN applyBlockAction(): khong
	 * dung bus.setDirty()/field-value nao ca, ma ghi THANG qua bus.hideBlock() (POST
	 * page/{id}/hidden-blocks). Vi vay:
	 *  - AN DUOC CA khung/nen/nut/chu tinh KHONG PHAI field (thu ma applyBlockAction() khong bao gio
	 *    dung toi duoc, vi no chi doi duoc GIA TRI cua field da khai bao — xem blankValueFor()).
	 *  - Co $block: server se CHAY THAT shortcode do (do_shortcode_tag(), qua whitelist rieng —
	 *    Field_REST_Controller::is_valid_replace_shortcode()) va in HTML ket qua NGAY SAU vi tri khoi
	 *    da an, tren MOI lan trang cong khai duoc tai (xem Front_Renderer::print_block_replace_templates())
	 *    — day la duong DUY NHAT chen duoc NOI DUNG MOI (khong chi doi field co san) ma khong can
	 *    deploy lai. Rieng nhanh nay o day CHI gui $block.shortcode len, KHONG tu chay/render gi ca —
	 *    moi buoc chay that + kiem whitelist deu o server.
	 *  - Ghi NGAY khi bam, KHONG qua hang cho "Lưu thay đổi"/"Bỏ thay đổi" — giong Khoi phuc/Hoan tac,
	 *    khong phai giong moi thay doi khac cua tab nay.
	 *  - Hieu ung CHI hien tren TRANG CONG KHAI o lan tai SAU (Front_Renderer doc lai postmeta moi
	 *    request) — KHONG tu ve lai gi tren canvas, phai bus.reload() de thay ngay trong iframe.
	 *  - AN CA KHOI, KHONG doc checklist bo-chon-tung-o (blockExcluded) — CSS display:none tren ca
	 *    khoi khong the "chua" rieng 1 con ben trong duoc. Checklist do chi anh huong applyBlockAction()
	 *    (xoa GIA TRI tung field), KHONG anh huong nut nay — noi ro trong dialog xac nhan de tranh
	 *    hieu nham "bo chon o nao thi o do duoc giu lai" (bug thuc te da gap trong review).
	 *
	 * @param {?object} block Muc trong danh muc /page/{id}/blocks (co .shortcode) — null = chi an,
	 *                         khong chen gi thay the.
	 */
	function applyHideBlock( block ) {
		if ( ! blockSelection || ! blockSelection.selector ) {
			toast( 'Không xác định được vị trí khối này — hãy chọn lại khối rồi thử lại.', 'error' );
			return;
		}
		// Chot an toan phia CLIENT (server la chot THUC SU, xem is_valid_hidden_block_selector() —
		// TUYET DOI khong nhan "body" tran): bao som, ro rang, thay vi de nguoi dung cho toi khi server
		// tu choi roi khong hieu vi sao. "body" nghia la khong tim thay [data-wpds-section] nao bao
		// quanh diem bam (vd trung vung header/footer dung chung) — pham vi qua rong.
		if ( blockSelection.selector === 'body' ) {
			toast( 'Không xác định được đúng phạm vi khối (có thể đã bấm trúng vùng header/footer dùng chung) — không thể ẩn cả trang. Hãy chọn lại 1 khối cụ thể hơn trong nội dung chính.', 'error' );
			return;
		}
		var label = blockSelection.fields.length && blockSelection.fields[ 0 ].label ? blockSelection.fields[ 0 ].label : '';

		var verb    = block ? ( 'Ẩn khối và chèn "' + block.label + '"' ) : 'Ẩn hẳn cả khối này';
		var message = block
			? 'Khối này (kể cả khung/nền/nút và mọi chữ tĩnh) sẽ HOÀN TOÀN BIẾN MẤT khỏi trang công khai, và "' + block.label + '" (danh sách THẬT, tự cập nhật theo dữ liệu WordPress) sẽ hiện ra NGAY ĐÚNG vị trí đó.'
			: 'Khối này (kể cả khung/nền/nút và mọi chữ tĩnh không phải ô nội dung) sẽ HOÀN TOÀN BIẾN MẤT khỏi trang công khai — khác với "Xoá khối" bên trên (chỉ xoá được nội dung ô, khung vẫn còn nguyên).';
		message += ' LƯU Ý: ẩn NGUYÊN CẢ khối, checklist bỏ chọn từng ô bên trên KHÔNG áp dụng cho nút này. Thao tác GHI THẲNG ngay khi bấm, không qua "Lưu thay đổi", nhưng có thể bấm "Hiện lại" bất kỳ lúc nào.';

		confirmThen( {
			title:       verb + '?',
			message:     message,
			okLabel:     block ? 'Ẩn + Chèn' : 'Ẩn khối',
			cancelLabel: 'Thôi',
			tone:        'danger'
		}, function () {
			bus.hideBlock( blockSelection.selector, label, block ? block.shortcode : '' ).then( function ( res ) {
				if ( ! res || ! res.success ) {
					toast( ( res && res.error ) || 'Ẩn khối không thành công.', 'error' );
					return;
				}
				toast( block ? 'Đã ẩn khối và chèn "' + block.label + '".' : 'Đã ẩn khối.', 'success' );
				toggleBlockMode( false );
				if ( bus.reload ) { bus.reload(); }
			}, function () {
				toast( 'Lỗi kết nối khi ẩn khối.', 'error' );
			} );
		} );
	}

	/** Danh sach khoi da an tren TRANG NAY (bus.hiddenBlocks, tu GET page/{id}/fields) — hien BAT KE
	 *  dang co chon khoi nao hay khong, vi day la thong tin cap TRANG chu khong phai cap lua chon. */
	function buildHiddenBlocksList() {
		var list = bus.hiddenBlocks || [];
		if ( ! list.length ) { return null; }
		var wrap = el( 'div', 'wpds-block-hidden-list' );
		wrap.appendChild( el( 'div', 'wpds-block-hidden-list-head', 'Đã ẩn ' + list.length + ' khối trên trang này:' ) );
		list.forEach( function ( entry ) {
			var row = el( 'div', 'wpds-block-hidden-item' );
			row.appendChild( el( 'span', null, entry.label || 'Khối đã ẩn' ) );
			row.appendChild( button( 'wpds-ui-btn wpds-ui-btn-ghost wpds-ui-btn-sm', 'Hiện lại', function () {
				bus.unhideBlock( entry.id ).then( function ( res ) {
					if ( ! res || ! res.success ) {
						toast( ( res && res.error ) || 'Không hiện lại được.', 'error' );
						return;
					}
					toast( 'Đã hiện lại khối.', 'success' );
					if ( bus.reload ) { bus.reload(); }
					render();
				}, function () {
					toast( 'Lỗi kết nối.', 'error' );
				} );
			} ) );
			wrap.appendChild( row );
		} );
		return wrap;
	}

	/**
	 * Panel "Chọn khối" — THAY THE hoan toan panel sua-1-field binh thuong khi blockSelectOn=true (xem
	 * nhanh re trong render()). Nut Mở rộng/Thu hẹp goi bus.blockStep(), ket qua ve qua su kien
	 * 'select-block' (xem boot()) roi render() lai panel nay voi blockSelection moi.
	 */
	function buildBlockPanel() {
		var wrap = el( 'div', 'wpds-block-panel' );
		wrap.appendChild( el( 'p', 'wpds-block-hint', 'Bấm vào 1 điểm bất kỳ trong khối lặp trên bản xem trước (vd lưới sản phẩm/bài viết) để chọn cả khối, rồi dùng 2 nút dưới đây nếu vùng chọn chưa khớp.' ) );

		var hiddenList = buildHiddenBlocksList();
		if ( hiddenList ) { wrap.appendChild( hiddenList ); }

		if ( ! blockSelection || ! blockSelection.fields.length ) {
			wrap.appendChild( el( 'p', 'wpds-block-empty', 'Chưa chọn được khối nào.' ) );
			return wrap;
		}

		var countEl = el( 'div', 'wpds-block-count' );
		wrap.appendChild( countEl );

		function updateCount() {
			var total    = blockSelection.fields.length;
			var excluded = blockSelection.fields.filter( function ( f ) { return blockExcluded[ f.meta_key ]; } ).length;
			countEl.textContent = excluded
				? 'Đã chọn ' + total + ' ô trong khối — ' + ( total - excluded ) + ' ô sẽ áp dụng (đã bỏ chọn ' + excluded + ' ô).'
				: 'Đã chọn ' + total + ' ô trong khối.';
		}
		updateCount();

		// Cho phep bo rieng vai o cu the KHONG muon xoa/chen (vd giu lai tieu de) — Mở rộng/Thu hẹp chi
		// chinh duoc theo cap DOM (tat ca-hoac-khong-gi), khong du min cho nhu cau nay.
		var listWrap = el( 'div', 'wpds-block-fieldlist' );
		var listHead = el( 'div', 'wpds-block-fieldlist-head' );
		listHead.appendChild( el( 'span', null, 'Bỏ chọn ô không muốn áp dụng:' ) );
		var toggleAllBtn = button( 'wpds-ui-btn wpds-ui-btn-ghost wpds-ui-btn-sm', 'Bỏ chọn tất cả', function () {
			var allExcluded = blockSelection.fields.every( function ( f ) { return blockExcluded[ f.meta_key ]; } );
			blockSelection.fields.forEach( function ( f ) {
				if ( allExcluded ) { delete blockExcluded[ f.meta_key ]; } else { blockExcluded[ f.meta_key ] = true; }
			} );
			list.querySelectorAll( 'input[type="checkbox"]' ).forEach( function ( cb ) { cb.checked = ! allExcluded; } );
			toggleAllBtn.textContent = allExcluded ? 'Bỏ chọn tất cả' : 'Chọn lại tất cả';
			updateCount();
		} );
		listHead.appendChild( toggleAllBtn );
		listWrap.appendChild( listHead );

		var list = el( 'div', 'wpds-block-fieldlist-items' );
		blockSelection.fields.forEach( function ( f ) {
			var row = el( 'label', 'wpds-block-fieldlist-item' );
			var cb  = document.createElement( 'input' );
			cb.type    = 'checkbox';
			cb.checked = ! blockExcluded[ f.meta_key ];
			cb.addEventListener( 'change', function () {
				if ( cb.checked ) { delete blockExcluded[ f.meta_key ]; } else { blockExcluded[ f.meta_key ] = true; }
				updateCount();
			} );
			row.appendChild( cb );
			row.appendChild( el( 'span', null, f.label || f.meta_key ) );
			list.appendChild( row );
		} );
		listWrap.appendChild( list );
		wrap.appendChild( listWrap );

		var nav = el( 'div', 'wpds-block-nav' );
		var expandBtn = button( 'wpds-ui-btn wpds-ui-btn-ghost', '⬆ Mở rộng', function () { bus.blockStep( 'up' ); } );
		expandBtn.disabled = ! blockSelection.canExpand;
		var collapseBtn = button( 'wpds-ui-btn wpds-ui-btn-ghost', '⬇ Thu hẹp', function () { bus.blockStep( 'down' ); } );
		collapseBtn.disabled = ! blockSelection.canCollapse;
		nav.appendChild( expandBtn );
		nav.appendChild( collapseBtn );
		wrap.appendChild( nav );

		// O richtext lam "noi chua" shortcode: uu tien 1 o CO SAN trong chinh khoi da chon; khong co
		// thi cho chon 1 o richtext KHAC tren trang (shortcode chi thuc su chay trong field richtext —
		// xem wpds_render_rich(), field text chi in chu tho). QUAN TRONG: o "khac tren trang" co the
		// nam o hoan toan mot vung KHAC (vd banner dau trang) — TUYET DOI khong tu chon san 1 o (bug
		// thuc te da gap: nguoi dung khong de y dropdown, shortcode chen nham vao banner) — BAT BUOC
		// nguoi dung tu bam chon that su bang 1 option rong lam mac dinh.
		var hostInBlock = null;
		blockSelection.fields.forEach( function ( f ) {
			if ( ! hostInBlock && f.type === 'richtext' ) { hostInBlock = f; }
		} );

		var hostSelect  = null;
		var previewBtn  = null;
		var actionBtns  = [];

		function resolveHost() {
			if ( hostInBlock ) { return hostInBlock; }
			if ( hostSelect && hostSelect.value ) { return bus.fieldByMeta( hostSelect.value ); }
			return null;
		}

		function syncHostUi() {
			var host = resolveHost();
			if ( previewBtn ) { previewBtn.disabled = ! host; }
			actionBtns.forEach( function ( btn ) { btn.disabled = ! host; } );
		}

		if ( ! hostInBlock ) {
			var richOnPage = ( bus.fields || [] ).filter( function ( f ) { return f.type === 'richtext'; } );
			if ( richOnPage.length ) {
				var pickWrap = el( 'div', 'wpds-block-host-pick' );
				pickWrap.appendChild( el( 'p', 'wpds-block-warning', '⚠️ Khối này không có ô đoạn văn (richtext) nào — shortcode sẽ được chèn vào MỘT Ô KHÁC trên trang (không nằm trong khối bạn vừa chọn). Hãy chọn đúng ô rồi bấm "Xem vị trí" để xác nhận trước khi chèn.' ) );

				hostSelect = document.createElement( 'select' );
				hostSelect.className = 'wpds-block-host-select';
				// Option RONG lam mac dinh — KHONG duoc tu chon san 1 o that, bat nguoi dung tu bam chon.
				var placeholder = document.createElement( 'option' );
				placeholder.value = '';
				placeholder.textContent = '— Chọn 1 ô đoạn văn —';
				hostSelect.appendChild( placeholder );
				richOnPage.forEach( function ( f ) {
					var opt = document.createElement( 'option' );
					opt.value = f.meta_key;
					opt.textContent = f.label || f.meta_key;
					hostSelect.appendChild( opt );
				} );
				// Giu lai lua chon qua cac lan render() (vd sau khi bam Mở rộng/Thu hẹp) — khong bat
				// chon lai tu dau moi lan panel ve lai.
				if ( blockHostMetaKey && richOnPage.some( function ( f ) { return f.meta_key === blockHostMetaKey; } ) ) {
					hostSelect.value = blockHostMetaKey;
				}
				hostSelect.addEventListener( 'change', function () {
					blockHostMetaKey = hostSelect.value;
					syncHostUi();
				} );
				pickWrap.appendChild( hostSelect );

				previewBtn = button( 'wpds-ui-btn wpds-ui-btn-ghost', 'Xem vị trí', function () {
					var host = resolveHost();
					if ( host && bus.focusOnCanvas ) { bus.focusOnCanvas( host.meta_key ); }
				} );
				pickWrap.appendChild( previewBtn );

				wrap.appendChild( pickWrap );
			} else {
				wrap.appendChild( el( 'p', 'wpds-block-warning', 'Trang này không có ô đoạn văn (richtext) nào để chèn shortcode — chỉ xoá được nội dung khối, không chèn thay thế được. Hãy thêm 1 đoạn mô tả (thẻ đoạn văn) vào trang rồi thử lại.' ) );
			}
		}

		var actions = el( 'div', 'wpds-block-actions' );
		if ( blockList ) {
			renderBlockButtons( actions, resolveHost, actionBtns, ! hostInBlock );
		} else {
			actions.appendChild( el( 'p', 'wpds-block-hint', 'Đang tải danh mục khối…' ) );
			fetchBlockListOnce().then( function ( ok ) {
				if ( ! blockSelectOn ) { return; } // panel da dong trong luc cho — khong ve gi ca.
				if ( ok ) {
					render();
					return;
				}
				// That bai: hien loi + nut "Thử lại" NGAY TAI CHO — KHONG tu goi render() lai, tranh
				// vong lap tu goi lai REST moi lan neu mang van con loi (blockList van null).
				actions.textContent = '';
				actions.appendChild( el( 'p', 'wpds-block-hint', 'Không tải được danh mục khối.' ) );
				actions.appendChild( button( 'wpds-ui-btn wpds-ui-btn-ghost wpds-ui-btn-sm', 'Thử lại', render ) );
			} );
		}
		wrap.appendChild( actions );
		syncHostUi();

		wrap.appendChild( button( 'wpds-ui-btn wpds-ui-btn-ghost', 'Chỉ xoá khối (không chèn gì)', function () {
			applyBlockAction( null, null, false );
		} ) );

		// "Ẩn cả khối" (+ "Ẩn khối + chèn shortcode") — an ca khung/nen/chu tinh (thu ma "Xoá khối" o
		// tren KHONG lam duoc, xem docblock applyHideBlock()). Dat cuoi cung + kieu "danger" ro rang
		// de khong bi nham voi cac nut xoa-gia-tri-field o tren (khac han co che: ghi thang, khong qua
		// hang cho Luu). LUON boc trong function(){...} khi truyen cho button() — KHONG duoc truyen
		// thang applyHideBlock/applyHideBlock.bind(...) lam handler: button() gan qua
		// addEventListener('click', onClick), trinh duyet se goi onClick(clickEvent) — clickEvent la
		// 1 object LUON truthy, truyen thang se khien applyHideBlock() nhan nham no lam tham so
		// `block`, tuong nguoi dung dang muon "ẩn + chèn" trong khi thuc ra chi bam nut "chỉ ẩn".
		var hideWrap = el( 'div', 'wpds-block-hide-group' );
		hideWrap.appendChild( button( 'wpds-ui-btn wpds-ui-btn-danger', '🚫 Ẩn hẳn cả khối (kể cả khung/chữ tĩnh)', function () {
			applyHideBlock( null );
		} ) );
		if ( blockList && blockList.length ) {
			blockList.forEach( function ( b ) {
				hideWrap.appendChild( button( 'wpds-ui-btn wpds-ui-btn-danger', '🚫 Ẩn khối + chèn "' + b.label + '"', function () {
					applyHideBlock( b );
				} ) );
			} );
		}
		wrap.appendChild( hideWrap );

		return wrap;
	}

	function renderBlockButtons( actions, resolveHost, actionBtns, hostElsewhere ) {
		if ( ! blockList.length ) {
			actions.appendChild( el( 'p', 'wpds-block-hint', 'Trang này chưa có khối động nào để chèn.' ) );
			return;
		}
		blockList.forEach( function ( b ) {
			var host = resolveHost();
			var btn = button( 'wpds-ui-btn wpds-ui-btn-primary', 'Xoá khối + chèn "' + b.label + '"', function () {
				applyBlockAction( b, resolveHost(), hostElsewhere );
			} );
			btn.disabled = ! host;
			actionBtns.push( btn );
			actions.appendChild( btn );
		} );
	}

	function buildHead( field ) {
		var head = el( 'div', 'wpds-edit-head' );
		head.appendChild( el( 'div', 'wpds-edit-label', field.label ) );

		var meta = el( 'div', 'wpds-edit-meta' );
		meta.appendChild( el( 'code', null, field.type ) );
		meta.appendChild( el( 'code', null, field.meta_key ) );
		head.appendChild( meta );

		var flags = el( 'div', 'wpds-edit-flag' );
		if ( hasPending( field.meta_key ) ) {
			flags.appendChild( el( 'span', 'wpds-ui-badge wpds-ui-badge-warning', 'Chưa lưu' ) );
		}
		if ( changedFromOriginal( field ) ) {
			flags.appendChild( el( 'span', 'wpds-ui-badge wpds-ui-badge-primary', 'Đã khác bản gốc' ) );
		}
		if ( flags.childNodes.length ) { head.appendChild( flags ); }

		return head;
	}

	function buildFieldActions( field ) {
		var row = el( 'div', 'wpds-edit-actions' );

		row.appendChild( button( 'wpds-ui-btn wpds-ui-btn-ghost', 'Xem trên trang', function () {
			bus.focusOnCanvas( field.meta_key );
		} ) );

		if ( hasPending( field.meta_key ) ) {
			row.appendChild( button( 'wpds-ui-btn wpds-ui-btn-ghost', 'Bỏ thay đổi ô này', function () {
				discardField( field );
			} ) );
		}

		if ( changedFromOriginal( field ) ) {
			row.appendChild( button( 'wpds-ui-btn wpds-ui-btn-ghost', 'Hoàn tác về bản gốc', function () {
				revertToOriginal( field );
			} ) );
		}

		return row;
	}

	/* ------------------------------------------------------------------ ô nhập theo từng type */

	function buildEditor( field ) {
		var box = el( 'div', 'wpds-edit-value' );

		if ( field.type === 'repeater' ) {
			box.appendChild( buildRepeater( field ) );
			return box;
		}
		if ( field.type === 'image' ) {
			box.appendChild( buildImage( field ) );
			return box;
		}
		if ( field.type === 'richtext' ) {
			box.appendChild( buildRich( field ) );
			return box;
		}
		if ( field.type === 'url' ) {
			box.appendChild( buildUrl( field ) );
			return box;
		}
		if ( field.type === 'textarea' ) {
			box.appendChild( buildTextarea( field ) );
			return box;
		}
		box.appendChild( buildText( field ) );
		return box;
	}

	function buildText( field ) {
		var wrap  = el( 'div', 'wpds-edit-control' );
		var input = document.createElement( 'input' );
		input.type      = 'text';
		input.className = 'wpds-edit-input';
		input.value     = String( currentValue( field ) || '' );
		input.setAttribute( 'aria-label', field.label );
		input.addEventListener( 'input', function () {
			pushValue( field.meta_key, input.value );
			markDirtyLive();
		} );
		wrap.appendChild( input );
		return wrap;
	}

	function buildTextarea( field ) {
		var wrap = el( 'div', 'wpds-edit-control' );
		var ta   = document.createElement( 'textarea' );
		ta.className = 'wpds-edit-textarea';
		ta.rows      = 4;
		ta.value     = String( currentValue( field ) || '' );
		ta.setAttribute( 'aria-label', field.label );
		ta.addEventListener( 'input', function () {
			pushValue( field.meta_key, ta.value );
			markDirtyLive();
		} );
		wrap.appendChild( ta );
		// sanitize_text_field() phia server nuot ky tu xuong dong — noi truoc con hon de nguoi dung
		// go xong 5 dong roi luu ra 1 dong.
		wrap.appendChild( el( 'p', 'wpds-edit-note', 'Ô này lưu dạng văn bản thuần; xuống dòng có thể bị gộp lại khi lưu.' ) );
		return wrap;
	}

	function buildUrl( field ) {
		var wrap  = el( 'div', 'wpds-edit-control' );
		var input = document.createElement( 'input' );
		input.type      = 'text';
		input.className = 'wpds-edit-input';
		input.value     = String( currentValue( field ) || '' );
		input.setAttribute( 'aria-label', field.label );

		var warn = el( 'p', 'wpds-edit-warn' );
		warn.hidden = true;

		function check() {
			// Chi CANH BAO, khong chan go: esc_url_raw() ben server moi la trong tai cuoi cung, va
			// chan tay o day se lam nguoi dung khong dan duoc URL dang go do.
			var v = input.value.trim();
			var ok = v === '' || /^(?:https?:\/\/|\/\/|\/|#|mailto:|tel:)/i.test( v );
			warn.hidden      = ok;
			warn.textContent = ok ? '' : 'Địa chỉ nên bắt đầu bằng https://, / hoặc #. Dạng khác có thể bị lược bỏ khi lưu.';
			input.classList.toggle( 'is-invalid', ! ok );
		}

		input.addEventListener( 'input', function () {
			check();
			pushValue( field.meta_key, input.value );
			markDirtyLive();
		} );
		check();

		wrap.appendChild( input );
		wrap.appendChild( warn );
		return wrap;
	}

	function buildRich( field ) {
		var wrap = el( 'div', 'wpds-edit-control' );
		var box  = buildRichBox( String( currentValue( field ) || '' ), field.label, false );

		wrap.appendChild( richToolbar( box ) );
		wrap.appendChild( box );
		wrap.appendChild( el( 'p', 'wpds-edit-note', 'Dùng Ctrl/⌘ + B, I, U để định dạng nhanh. Nội dung dán vào sẽ được làm sạch. Khối chèn bằng ＋ Khối hiện dưới dạng chữ ở đây — bấm Lưu rồi tải lại bản xem trước để thấy kết quả thật.' ) );

		box.addEventListener( 'input', function () {
			pushValue( field.meta_key, box.innerHTML );
			markDirtyLive();
		} );
		return wrap;
	}

	/**
	 * O soan thao contenteditable dung chung cho field richtext va o con richtext trong repeater.
	 */
	function buildRichBox( html, label, small ) {
		var box = el( 'div', 'wpds-edit-rich' + ( small ? ' wpds-edit-rich-sm' : '' ) );
		box.setAttribute( 'contenteditable', 'true' );
		box.setAttribute( 'role', 'textbox' );
		box.setAttribute( 'aria-multiline', 'true' );
		box.setAttribute( 'aria-label', label || 'Nội dung' );
		box.setAttribute( 'spellcheck', 'true' );
		box.innerHTML = html;

		box.addEventListener( 'paste', function ( e ) {
			e.preventDefault();
			var dt  = e.clipboardData || window.clipboardData;
			var raw = dt ? dt.getData( 'text/html' ) : '';
			if ( raw ) {
				insertHtmlAtCaret( cleanPastedHtml( raw ) );
			} else {
				// Copy tu Notepad/terminal khong co text/html — escape roi doi xuong dong thanh <br>.
				var text = dt ? dt.getData( 'text/plain' ) : '';
				var esc  = document.createElement( 'div' );
				esc.textContent = text;
				insertHtmlAtCaret( esc.innerHTML.replace( /\r?\n/g, '<br>' ) );
			}
			// execCommand/Range khong tu ban 'input' tren moi trinh duyet — ban tay cho chac.
			box.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		} );

		// Keo-tha HTML vao contenteditable KHONG di qua su kien paste — chan rieng, neu khong moi
		// cong loc o tren bi di vong qua chi bang 1 thao tac keo tha.
		box.addEventListener( 'drop', function ( e ) {
			e.preventDefault();
		} );

		return box;
	}

	function richToolbar( box ) {
		var bar = el( 'div', 'wpds-edit-rich-toolbar' );

		function cmd( label, title, run ) {
			var b = el( 'button', 'wpds-edit-rich-btn', label );
			b.type  = 'button';
			b.title = title;
			// mousedown + preventDefault: neu de nut nhan focus thi vung boi den trong o soan thao
			// bien mat truoc khi lenh chay, va lenh se khong biet ap len doan chu nao.
			b.addEventListener( 'mousedown', function ( e ) { e.preventDefault(); } );
			b.addEventListener( 'click', function () {
				box.focus();
				run();
				box.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			} );
			return b;
		}

		// document.execCommand da bi danh dau deprecated NHUNG chua co API thay the, va no la cach
		// duy nhat ghi duoc vao undo stack native (Ctrl+Z hoan tac duoc thao tac cua nut).
		bar.appendChild( cmd( 'B', 'Đậm', function () { document.execCommand( 'bold', false, null ); } ) );
		bar.appendChild( cmd( 'I', 'Nghiêng', function () { document.execCommand( 'italic', false, null ); } ) );
		bar.appendChild( cmd( 'U', 'Gạch chân', function () { document.execCommand( 'underline', false, null ); } ) );
		bar.appendChild( cmd( 'S', 'Gạch ngang', function () { document.execCommand( 'strikeThrough', false, null ); } ) );
		bar.appendChild( cmd( '🔗', 'Chèn liên kết', function () {
			var href = window.prompt( 'Địa chỉ liên kết:', 'https://' );
			if ( href ) { document.execCommand( 'createLink', false, href ); }
		} ) );
		bar.appendChild( cmd( '⛓', 'Bỏ liên kết', function () { document.execCommand( 'unlink', false, null ); } ) );
		bar.appendChild( colorPicker( box, 'foreColor', '🎨', 'Màu chữ' ) );
		bar.appendChild( colorPicker( box, 'hiliteColor', '🖍', 'Màu nền chữ' ) );
		bar.appendChild( cmd( '⌫', 'Gỡ định dạng', function () { document.execCommand( 'removeFormat', false, null ); } ) );
		bar.appendChild( cmd( '↶', 'Hoàn tác (Ctrl/⌘ + Z)', function () { document.execCommand( 'undo', false, null ); } ) );
		bar.appendChild( cmd( '↷', 'Làm lại (Ctrl/⌘ + Shift + Z)', function () { document.execCommand( 'redo', false, null ); } ) );
		bar.appendChild( blockPicker( box ) );

		return bar;
	}

	/* Danh muc khoi — nap 1 lan cho ca man hinh (moi o richtext deu dung chung), giu o day de bam
	   nut lan 2 khong goi lai REST. */
	var blockList = null;
	/* Promise dang bay (neu co) cua lan fetch blockList hien tai — gop cac lan goi trung nhau (vd
	   Mở rộng/Thu hẹp lien tiep truoc khi lan fetch dau tien kip xong) thanh 1 request REST duy nhat,
	   dung cho buildBlockPanel(); xem fetchBlockListOnce(). */
	var blockListFetch = null;

	/**
	 * Fetch page/{id}/blocks DUNG 1 LAN, gop moi lan goi trung nhau khi dang cho — dung cho
	 * buildBlockPanel(). That bai thi blockList GIU NGUYEN null (KHONG gan [] — xem ghi chu tai noi
	 * goi): [] se "dau doc" vinh vien ca nut "＋ Khối" (blockPicker() ben duoi, dung CHUNG bien
	 * blockList) chi vi 1 lan mang loi thoang qua, con null thi lan sau goi lai ham nay se tu thu lai.
	 *
	 * @return {Promise<boolean>} true = blockList da co du lieu that; false = that bai, van con null.
	 */
	function fetchBlockListOnce() {
		if ( blockList ) { return Promise.resolve( true ); }
		if ( blockListFetch ) { return blockListFetch; }
		blockListFetch = bus.api( 'page/' + bus.postId + '/blocks' ).then( function ( res ) {
			blockListFetch = null;
			if ( res && res.success ) {
				blockList = res.blocks || [];
				return true;
			}
			return false;
		}, function () {
			blockListFetch = null;
			return false;
		} );
		return blockListFetch;
	}

	/**
	 * Nut "＋ Khối": chen shortcode cua 1 khoi dong (Blog, Sản phẩm, Form liên hệ, template tự tạo…)
	 * vao dung vi tri con tro.
	 *
	 * Danh sach lay tu REST page/{id}/blocks chu KHONG hardcode o day — no phai khop 1-1 voi
	 * Shortcode_Engine::WHITELIST_IN_FIELD (chi nhung tag trong do moi thuc su CHAY khi render, xem
	 * wpds_render_rich()), va con gom ca template tu tao cua tung site.
	 *
	 * Chen bang insertHTML de thao tac nay cung nam trong undo stack native nhu moi nut khac.
	 * Chen CHU THO cua shortcode, khong render thu: canvas la iframe tro trang that, ket qua that
	 * chi co sau khi Luu + trang tai lai — dung nhu chu thich duoi nut noi.
	 */
	function blockPicker( box ) {
		var wrap = el( 'span', 'wpds-edit-color' );

		var btn = el( 'button', 'wpds-edit-rich-btn', '＋ Khối' );
		btn.type  = 'button';
		btn.title = 'Chèn khối động (bài viết, sản phẩm, form…)';
		btn.addEventListener( 'mousedown', function ( e ) { e.preventDefault(); } );

		var pop = el( 'span', 'wpds-edit-block-pop' );
		pop.hidden = true;

		function fill( blocks ) {
			pop.textContent = '';
			if ( ! blocks || ! blocks.length ) {
				pop.appendChild( el( 'span', 'wpds-edit-block-empty', 'Không có khối nào để chèn.' ) );
				return;
			}
			blocks.forEach( function ( b ) {
				var item = el( 'button', 'wpds-edit-block-item', b.label );
				item.type  = 'button';
				item.title = b.shortcode;
				item.addEventListener( 'mousedown', function ( e ) { e.preventDefault(); } );
				item.addEventListener( 'click', function () {
					box.focus();
					insertHtmlAtCaret( escapeHtml( b.shortcode ) );
					pop.hidden = true;
					box.dispatchEvent( new Event( 'input', { bubbles: true } ) );
				} );
				pop.appendChild( item );
			} );
		}

		btn.addEventListener( 'click', function () {
			pop.hidden = ! pop.hidden;
			if ( pop.hidden ) { return; }
			if ( blockList ) { fill( blockList ); return; }

			pop.textContent = '';
			pop.appendChild( el( 'span', 'wpds-edit-block-empty', 'Đang tải…' ) );
			bus.api( 'page/' + bus.postId + '/blocks' ).then( function ( res ) {
				blockList = ( res && res.blocks ) || [];
				fill( blockList );
			}, function () {
				pop.textContent = '';
				pop.appendChild( el( 'span', 'wpds-edit-block-empty', 'Không tải được danh sách khối.' ) );
			} );
		} );

		wrap.appendChild( btn );
		wrap.appendChild( pop );
		return wrap;
	}

	/** Escape de chuoi shortcode duoc chen vao DUOI DANG CHU, khong bi trinh duyet hieu la HTML. */
	function escapeHtml( s ) {
		var d = document.createElement( 'div' );
		d.textContent = String( s );
		return d.innerHTML;
	}

	/* 10 mau dung san. CO Y khong dung <input type="color">: no mo hop thoai cua he dieu hanh, cuop
	   focus khoi o contenteditable, va khi quay lai thi vung boi den da mat — module nay chua co co
	   che nho/khoi phuc Range nen lenh se khong biet ap len doan chu nao. Bang mau la cac <button>
	   binh thuong, dung chung duong mousedown+preventDefault voi moi nut khac nen vung chon con nguyen. */
	var SWATCHES = [
		[ '#111827', 'Đen' ],
		[ '#6b7280', 'Xám' ],
		[ '#b91c1c', 'Đỏ' ],
		[ '#c2410c', 'Cam' ],
		[ '#a16207', 'Vàng đất' ],
		[ '#15803d', 'Xanh lá' ],
		[ '#0e7490', 'Xanh ngọc' ],
		[ '#1d4ed8', 'Xanh dương' ],
		[ '#6d28d9', 'Tím' ],
		[ '#be185d', 'Hồng' ]
	];

	/**
	 * Nut mau: bam ra bang 10 o mau, chon 1 o thi ap ngay.
	 *
	 * styleWithCSS = true BAT BUOC: de mac dinh (false) thi Chrome sinh the <font color="..."> —
	 * the nay tuy wp_kses_post() van cho qua nhung da bi khai tu tu HTML5, va bo loc DAN o
	 * cleanPastedHtml() khong nhan no nen copy-paste lai la mat mau. Bat len thi sinh
	 * <span style="color: rgb(...)"> — server tu doi sang hex trong Meta_Boxes::sanitize_value() nen song
	 * sot qua wp_kses_post o phia server.
	 */
	function colorPicker( box, command, glyph, title ) {
		var wrap = el( 'span', 'wpds-edit-color' );

		var btn = el( 'button', 'wpds-edit-rich-btn', glyph );
		btn.type  = 'button';
		btn.title = title;
		btn.addEventListener( 'mousedown', function ( e ) { e.preventDefault(); } );

		var pop = el( 'span', 'wpds-edit-color-pop' );
		pop.hidden = true;

		SWATCHES.forEach( function ( pair ) {
			var sw = el( 'button', 'wpds-edit-color-sw' );
			sw.type  = 'button';
			sw.title = pair[ 1 ];
			sw.style.background = pair[ 0 ];
			sw.setAttribute( 'aria-label', title + ': ' + pair[ 1 ] );
			sw.addEventListener( 'mousedown', function ( e ) { e.preventDefault(); } );
			sw.addEventListener( 'click', function () {
				box.focus();
				try { document.execCommand( 'styleWithCSS', false, true ); } catch ( err ) {}
				document.execCommand( command, false, pair[ 0 ] );
				pop.hidden = true;
				box.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			} );
			pop.appendChild( sw );
		} );

		btn.addEventListener( 'click', function () { pop.hidden = ! pop.hidden; } );

		wrap.appendChild( btn );
		wrap.appendChild( pop );
		return wrap;
	}

	function cleanPastedHtml( html ) {
		// Phan tich trong MOT TAI LIEU RIENG, khong phai <div> tao tu document cua trang dang chay:
		// gan innerHTML len node thuoc document nay la trinh duyet lap tuc tai anh va CHAY onerror/
		// onload co san trong doan vua dan (node chua gan vao trang cung van chay) — tuc doan dan
		// duoc chay TRUOC khi minh kip loc no. Tai lieu rieng thi tro: khong tai, khong chay.
		var doc = document.implementation.createHTMLDocument( '' );
		var box = doc.body;
		box.innerHTML = html;

		// Duyet NGUOC: querySelectorAll tra ve snapshot tinh nen xoa node trong vong lap khong lam
		// nhay index, va di tu trong ra ngoai thi node con da duoc go truoc node cha.
		var nodes = box.querySelectorAll( '*' );
		for ( var i = nodes.length - 1; i >= 0; i-- ) {
			var n = nodes[ i ];
			if ( ! n.parentNode ) { continue; }

			if ( DROP_TAGS[ n.tagName ] ) {
				n.parentNode.removeChild( n );
				continue;
			}

			if ( ! ALLOWED_TAGS[ n.tagName ] ) {
				// Bo THE nhung giu CHU ben trong — nguoc lai la dan 1 doan van vao thi mat sach chu
				// ma khong hieu tai sao.
				unwrap( n, !! BLOCK_TAGS[ n.tagName ] );
				continue;
			}

			// Xoa TAT CA thuoc tinh roi cap lai dung nhung cai da duyet — an toan hon liet ke thuoc
			// tinh xau (danh sach xau khong bao gio du: onerror, onmouseenter, srcset...).
			var href  = n.tagName === 'A' ? n.getAttribute( 'href' ) : '';
			var color = keptColorStyle( n );
			while ( n.attributes.length ) {
				n.removeAttribute( n.attributes[ 0 ].name );
			}
			if ( href && /^(?:https?:|mailto:|tel:|#|\/)/i.test( href ) ) {
				n.setAttribute( 'href', href );
			}
			if ( color ) {
				n.setAttribute( 'style', color );
			}
			if ( n.tagName === 'SPAN' && ! color ) {
				// SPAN khong con thuoc tinh nao thi cung khong con y nghia gi — go cho HTML gon.
				// (Con giu duoc mau thi PHAI de nguyen, khong thi mau bay mat ngay khi dan.)
				unwrap( n );
			}
		}
		return box.innerHTML.replace( /[ \t]+/g, ' ' ).trim();
	}

	/**
	 * Phan style DUOC GIU LAI cua 1 the vua dan vao — chuoi dang "color:#c00" / "background-color:
	 * rgb(1,2,3)", hoac '' neu khong co gi dang giu. Doc qua n.style (trinh duyet da tu tach cac
	 * khai bao) thay vi tu tach chuoi bang tay, roi doi chieu tung gia tri voi COLOR_VALUE_RE.
	 */
	function keptColorStyle( n ) {
		if ( ! n.style ) { return ''; }
		var out = [];
		[ 'color', 'background-color' ].forEach( function ( prop ) {
			var v = ( n.style.getPropertyValue( prop ) || '' ).trim();
			if ( v && COLOR_VALUE_RE.test( v ) ) { out.push( prop + ':' + v ); }
		} );
		return out.join( ';' );
	}

	function unwrap( n, addBreak ) {
		var parent = n.parentNode;
		// Chen <br> NGAY SAU the truoc khi doi con ra ngoai, va chi khi con noi dung phia sau —
		// khong thi moi doan dan vao deu thua 1 dong trong o cuoi.
		// ownerDocument chu khong phai document: noi dung dan vao duoc phan tich trong 1 tai lieu rieng
		// (xem cleanPastedHtml), tao <br> tu document chinh la chen node la document sang.
		if ( addBreak && n.nextSibling && ( n.textContent || '' ).trim() !== '' ) {
			parent.insertBefore( n.ownerDocument.createElement( 'br' ), n.nextSibling );
		}
		while ( n.firstChild ) {
			parent.insertBefore( n.firstChild, n );
		}
		parent.removeChild( n );
	}

	function insertHtmlAtCaret( html ) {
		var ok = false;
		try {
			ok = document.execCommand( 'insertHTML', false, html );
		} catch ( err ) {
			ok = false;
		}
		if ( ok ) { return; }

		// Duong lui: chay duoc nhung KHONG vao undo stack native.
		var sel = window.getSelection();
		if ( ! sel || ! sel.rangeCount ) { return; }
		var range = sel.getRangeAt( 0 );
		range.deleteContents();
		var frag = range.createContextualFragment( html );
		var last = frag.lastChild;
		range.insertNode( frag );
		if ( last ) {
			range.setStartAfter( last );
			range.collapse( true );
			sel.removeAllRanges();
			sel.addRange( range );
		}
	}

	/* ------------------------------------------------------------------ ảnh */

	function buildImage( field ) {
		var wrap = el( 'div', 'wpds-edit-control wpds-edit-image' );
		var url  = String( currentValue( field ) || '' );

		var preview = el( 'div', 'wpds-edit-image-preview' );
		var input   = document.createElement( 'input' );
		input.type      = 'text';
		input.className = 'wpds-edit-input';
		input.value     = url;
		input.setAttribute( 'aria-label', 'Địa chỉ ảnh' );

		function drawPreview( value ) {
			preview.textContent = '';
			if ( ! value ) {
				preview.appendChild( el( 'p', 'wpds-edit-image-empty', 'Chưa có ảnh' ) );
				return;
			}
			var img = document.createElement( 'img' );
			img.src = value;
			img.alt = '';
			img.addEventListener( 'error', function () {
				preview.textContent = '';
				preview.appendChild( el( 'p', 'wpds-edit-image-empty', 'Không tải được ảnh từ địa chỉ này.' ) );
			} );
			preview.appendChild( img );
		}

		function apply( value, immediate ) {
			input.value = value;
			drawPreview( value );
			pushValue( field.meta_key, value, immediate );
			markDirtyLive();
		}

		input.addEventListener( 'input', function () {
			drawPreview( input.value );
			pushValue( field.meta_key, input.value );
			markDirtyLive();
		} );

		var actions = el( 'div', 'wpds-edit-image-actions' );
		actions.appendChild( button( 'wpds-ui-btn', url ? 'Đổi ảnh' : 'Chọn ảnh', function () {
			openImagePicker( imageIds[ field.meta_key ] || 0, function ( picked ) {
				imageIds[ field.meta_key ] = picked.id;
				apply( picked.url, true );
				render();
			} );
		} ) );
		if ( url ) {
			actions.appendChild( button( 'wpds-ui-btn wpds-ui-btn-ghost', 'Gỡ ảnh', function () {
				imageIds[ field.meta_key ] = 0;
				apply( '', true );
				render();
			} ) );
		}

		drawPreview( url );
		wrap.appendChild( preview );
		wrap.appendChild( input );
		wrap.appendChild( actions );
		return wrap;
	}

	/* Frame Thu vien Media dung LAI, cung 2 bien nho "dang chon ho o nao".

	   Vi sao khong tao frame moi moi lan bam: frame cua wp.media om ca cay DOM cua hop thoai VA
	   listenTo cac collection dung chung cua WordPress, nen collection do giu nguoc lai tham chieu —
	   frame da mo roi khong bao gio duoc thu gom. Live Canvas doi o lien tuc, moi lan bam "Chọn ảnh"
	   lai don them 1 hop thoai chet vao trang.

	   Vi sao dung lai duoc ma khong so anh nhay sang o cu (rui ro that su cua viec cache frame):
	   handler 'select' duoc gan DUNG 1 lan va no doc mediaOnPick tai luc bam, chu khong bat lay
	   onPick cua lan mo nao. Khong co lan gan thu 2 nen khong co gi de quen off(). */
	var mediaFrame   = null;
	var mediaOnPick  = null;
	var mediaCurrent = 0;

	function openImagePicker( currentId, onPick ) {
		if ( ! window.wp || ! window.wp.media ) {
			toast( 'Không mở được Thư viện Media trên màn hình này.', 'error' );
			return;
		}

		mediaOnPick  = onPick;
		mediaCurrent = currentId || 0;

		if ( ! mediaFrame ) {
			mediaFrame = window.wp.media( {
				title:    'Chọn ảnh',
				button:   { text: 'Dùng ảnh này' },
				library:  { type: 'image' },
				multiple: false
			} );

			mediaFrame.on( 'open', function () {
				var selection = mediaFrame.state().get( 'selection' );
				if ( ! mediaCurrent ) {
					// Frame dung lai nen anh cua o mo lan truoc con nam trong lua chon — khong xoa thi
					// nguoi dung tuong o nay dang dung tam anh do.
					selection.reset( [] );
					return;
				}
				var att = window.wp.media.attachment( mediaCurrent );
				att.fetch();
				selection.reset( [ att ] );
			} );

			mediaFrame.on( 'select', function () {
				var att = mediaFrame.state().get( 'selection' ).first();
				if ( ! att || ! mediaOnPick ) { return; }
				var data = att.toJSON();
				// 'sizes' chi co voi anh raster da sinh thumbnail — SVG hoac anh chua sinh size se KHONG
				// co, phai lui ve data.url.
				var url = ( data.sizes && data.sizes.large ) ? data.sizes.large.url : data.url;
				mediaOnPick( { id: data.id, url: url, alt: data.alt || '' } );
			} );
		}

		mediaFrame.open();
	}

	/* ------------------------------------------------------------------ repeater */

	function buildRepeater( field ) {
		var wrap  = el( 'div', 'wpds-edit-control wpds-rep' );
		var items = field.item_fields || [];
		var rows  = currentValue( field );
		if ( ! rows || Object.prototype.toString.call( rows ) !== '[object Array]' ) { rows = []; }

		if ( ! items.length ) {
			wrap.appendChild( el( 'p', 'wpds-edit-note', 'Danh sách này chưa khai báo ô con nên chưa sửa được ở đây.' ) );
			return wrap;
		}

		var listEl = el( 'div', 'wpds-rep-list' );
		listEl.setAttribute( 'data-wpds-rep-list', '' );

		var live = el( 'p', 'screen-reader-text' );
		live.setAttribute( 'aria-live', 'polite' );
		live.setAttribute( 'data-wpds-rep-live', '' );
		listEl.appendChild( live );

		var empty = el( 'p', 'wpds-rep-empty', 'Danh sách đang trống. Bấm "Thêm mục" để bắt đầu.' );

		function emit( immediate ) {
			empty.hidden = !! listEl.querySelector( '.wpds-rep-row' );
			refreshIndexes( listEl );
			pushValue( field.meta_key, readRows( listEl, items ), immediate );
			markDirtyLive();
		}

		rows.forEach( function ( row ) {
			listEl.appendChild( buildRepeaterRow( field, items, row, emit ) );
		} );

		wrap.appendChild( listEl );
		wrap.appendChild( empty );
		empty.hidden = rows.length > 0;

		wrap.appendChild( button( 'wpds-ui-btn wpds-rep-add', '+ Thêm mục', function () {
			var blank = {};
			items.forEach( function ( sub ) { blank[ sub.field_key ] = ''; } );
			var row = buildRepeaterRow( field, items, blank, emit );
			listEl.appendChild( row );
			emit( true );
			var first = row.querySelector( 'input, textarea, [contenteditable="true"]' );
			if ( first ) { first.focus(); }
		} ) );

		makeSortable( listEl, function () { emit( true ); } );
		refreshIndexes( listEl );

		return wrap;
	}

	function buildRepeaterRow( field, items, row, emit ) {
		var rowEl = el( 'div', 'wpds-rep-row' );

		var head = el( 'div', 'wpds-rep-row-head' );
		var handle = el( 'button', 'wpds-rep-handle', '⠿' );
		handle.type = 'button';
		handle.setAttribute( 'aria-label', 'Kéo để đổi thứ tự, hoặc giữ Alt kèm mũi tên lên/xuống' );
		head.appendChild( handle );
		head.appendChild( el( 'span', 'wpds-rep-index', '' ) );

		var tools = el( 'div', 'wpds-rep-row-tools' );
		tools.appendChild( button( 'wpds-rep-del', '✕', function () {
			rowEl.parentNode.removeChild( rowEl );
			emit( true );
		} ) );
		head.appendChild( tools );
		rowEl.appendChild( head );

		var body = el( 'div', 'wpds-rep-body' );
		items.forEach( function ( sub ) {
			body.appendChild( buildRepeaterSub( sub, row ? row[ sub.field_key ] : '', field, emit ) );
		} );
		rowEl.appendChild( body );

		return rowEl;
	}

	function buildRepeaterSub( sub, value, field, emit ) {
		var wrap  = el( 'div', 'wpds-rep-field' );
		var label = sub.label || sub.field_key;
		wrap.appendChild( el( 'label', 'wpds-rep-field-label', label ) );

		var val = String( value === null || value === undefined ? '' : value );

		if ( sub.type === 'richtext' ) {
			var box = buildRichBox( val, label, true );
			box.setAttribute( 'data-sub', sub.field_key );
			box.addEventListener( 'input', function () { emit(); } );
			// O con richtext TUNG khong co nut dinh dang nao: richToolbar() chi duoc goi trong
			// buildRich(). Cung 1 kieu du lieu, cung 1 duong luu, ma 1 ben co nut 1 ben khong —
			// dung kieu khac biet nguoi dung khong the giai thich noi.
			wrap.appendChild( richToolbar( box ) );
			wrap.appendChild( box );
			return wrap;
		}

		if ( sub.type === 'textarea' ) {
			var ta = document.createElement( 'textarea' );
			ta.className = 'wpds-edit-textarea';
			ta.rows      = 2;
			ta.value     = val;
			ta.setAttribute( 'data-sub', sub.field_key );
			ta.setAttribute( 'aria-label', label );
			ta.addEventListener( 'input', function () { emit(); } );
			wrap.appendChild( ta );
			return wrap;
		}

		var input = document.createElement( 'input' );
		input.type      = 'text';
		input.className = 'wpds-edit-input';
		input.value     = val;
		input.setAttribute( 'data-sub', sub.field_key );
		input.setAttribute( 'aria-label', label );
		input.addEventListener( 'input', function () { emit(); } );
		wrap.appendChild( input );

		if ( sub.type === 'image' ) {
			var thumb = el( 'div', 'wpds-rep-thumb' );
			var drawThumb = function () {
				thumb.textContent = '';
				if ( ! input.value ) { return; }
				var img = document.createElement( 'img' );
				img.src = input.value;
				img.alt = '';
				thumb.appendChild( img );
			};
			input.addEventListener( 'input', drawThumb );
			drawThumb();
			wrap.appendChild( thumb );
			wrap.appendChild( button( 'wpds-ui-btn wpds-ui-btn-ghost', 'Chọn ảnh', function () {
				openImagePicker( 0, function ( picked ) {
					input.value = picked.url;
					drawThumb();
					emit( true );
				} );
			} ) );
		}

		return wrap;
	}

	/** Doc lai TOAN BO danh sach tu DOM theo dung thu tu dang hien.
	 *  Moi thao tac (go, them, xoa, keo tha) deu di qua day — mot nguon su that duy nhat, khong phai
	 *  dong bo mang JS song song voi DOM. */
	function readRows( listEl, items ) {
		return list( listEl, '.wpds-rep-row' ).map( function ( rowEl ) {
			var out = {};
			items.forEach( function ( sub ) {
				var ctrl = rowEl.querySelector( '[data-sub="' + sub.field_key + '"]' );
				if ( ! ctrl ) {
					out[ sub.field_key ] = '';
					return;
				}
				out[ sub.field_key ] = ctrl.getAttribute( 'contenteditable' ) === 'true'
					? ctrl.innerHTML
					: ctrl.value;
			} );
			return out;
		} );
	}

	function refreshIndexes( listEl ) {
		list( listEl, '.wpds-rep-row' ).forEach( function ( rowEl, i ) {
			var badge = rowEl.querySelector( '.wpds-rep-index' );
			if ( badge ) { badge.textContent = 'Mục ' + ( i + 1 ); }
		} );
	}

	/**
	 * Keo tha doi thu tu: chen node dang keo vao dung cho ngay trong 'dragover', toi 'drop' chi doc
	 * lai thu tu DOM — khong can placeholder, khong can tinh index.
	 */
	function makeSortable( listEl, onReorder ) {
		var dragging = null;

		function rows() {
			return list( listEl, '.wpds-rep-row' );
		}

		// Chi bat draggable trong luc tay dang giu tay cam. De draggable="true" thuong truc len hang
		// se lam KHONG BOI DEN duoc chu trong cac <input>/contenteditable ben trong hang (Firefox).
		listEl.addEventListener( 'mousedown', function ( e ) {
			if ( ! e.target.closest ) { return; }
			var handle = e.target.closest( '.wpds-rep-handle' );
			if ( ! handle ) { return; }
			var row = handle.closest( '.wpds-rep-row' );
			if ( row ) { row.draggable = true; }
		} );

		// Tra draggable ve false khi tha tay: KHONG gan listener 'mouseup' o day ma gan 1 lan duy nhat
		// tren document trong bindPanel() — moi lan render lai panel la mot listEl moi, gan o day thi
		// listener cu dinh mai tren document va don lai sau moi lan bam o.

		listEl.addEventListener( 'dragstart', function ( e ) {
			if ( ! e.target.closest ) { return; }
			var row = e.target.closest( '.wpds-rep-row' );
			if ( ! row ) { return; }
			dragging = row;
			row.classList.add( 'is-dragging' );
			e.dataTransfer.effectAllowed = 'move';
			// Firefox KHONG khoi dong drag neu dataTransfer rong — gui gi cung duoc.
			e.dataTransfer.setData( 'text/plain', 'wpds-row' );
		} );

		listEl.addEventListener( 'dragover', function ( e ) {
			if ( ! dragging ) { return; }
			// Khong preventDefault thi trinh duyet coi day la vung "khong nhan drop" va 'drop' im lang.
			e.preventDefault();
			e.dataTransfer.dropEffect = 'move';

			var over = e.target.closest ? e.target.closest( '.wpds-rep-row' ) : null;
			if ( ! over || over === dragging ) { return; }

			// Moc o diem GIUA hang cho hanh vi on dinh — lay mep hang thi con tro run nhe la thu tu
			// nhay qua nhay lai.
			var rect  = over.getBoundingClientRect();
			var after = e.clientY > rect.top + rect.height / 2;
			listEl.insertBefore( dragging, after ? over.nextSibling : over );
		} );

		listEl.addEventListener( 'drop', function ( e ) {
			if ( ! dragging ) { return; }
			e.preventDefault();
			onReorder();
		} );

		listEl.addEventListener( 'dragend', function () {
			if ( dragging ) {
				dragging.classList.remove( 'is-dragging' );
				dragging.draggable = false;
			}
			dragging = null;
		} );

		// HTML5 Drag & Drop KHONG co duong ban phim nao ca — trinh doc man hinh khong thay no ton tai.
		// Nhanh keydown nay khong phai tuy chon, no la duong DUY NHAT cho nguoi dung ban phim.
		listEl.addEventListener( 'keydown', function ( e ) {
			if ( ! e.altKey || ( e.key !== 'ArrowUp' && e.key !== 'ArrowDown' ) ) { return; }
			if ( ! e.target.closest ) { return; }
			var handle = e.target.closest( '.wpds-rep-handle' );
			if ( ! handle ) { return; }
			e.preventDefault();

			var row = handle.closest( '.wpds-rep-row' );
			var all = rows();
			var at  = all.indexOf( row );
			var to  = e.key === 'ArrowUp' ? at - 1 : at + 1;
			if ( to < 0 || to >= all.length ) { return; }

			listEl.insertBefore( row, e.key === 'ArrowUp' ? all[ to ] : all[ to ].nextSibling );
			handle.focus();  // insertBefore go node ra khoi DOM -> focus mat, phai tra lai
			var live = listEl.querySelector( '[data-wpds-rep-live]' );
			if ( live ) { live.textContent = 'Đã chuyển tới vị trí ' + ( to + 1 ) + ' trên ' + all.length + '.'; }
			onReorder();
		} );
	}

	/* ------------------------------------------------------------------ cập nhật nhẹ khi đang gõ */

	/** Go phim thi CHI cap nhat thanh trang thai, KHONG render lai — render lai la o nhap bi thay
	 *  moi, con tro nhay ve dau va nguoi dung mat cho dang go. */
	function markDirtyLive() {
		updateBar();
		updateHeadFlags();
		updateFieldActions();
	}

	function updateHeadFlags() {
		if ( ! selected.field || ! host ) { return; }
		var head = host.querySelector( '.wpds-edit-head' );
		if ( ! head ) { return; }
		var flags = head.querySelector( '.wpds-edit-flag' );
		if ( ! flags ) {
			flags = el( 'div', 'wpds-edit-flag' );
			head.appendChild( flags );
		}
		flags.textContent = '';
		if ( hasPending( selected.field.meta_key ) ) {
			flags.appendChild( el( 'span', 'wpds-ui-badge wpds-ui-badge-warning', 'Chưa lưu' ) );
		}
		if ( changedFromOriginal( selected.field ) ) {
			flags.appendChild( el( 'span', 'wpds-ui-badge wpds-ui-badge-primary', 'Đã khác bản gốc' ) );
		}
	}

	function updateFieldActions() {
		if ( ! selected.field || ! host ) { return; }
		var old = host.querySelector( '.wpds-edit-actions' );
		if ( ! old ) { return; }
		var fresh = buildFieldActions( selected.field );
		old.parentNode.replaceChild( fresh, old );
	}

	/* ------------------------------------------------------------------ khởi động */

	function bindPanel() {
		// Ctrl/Cmd + S: gan tren HOST nen chi an khi con tro dang o trong panel sua — khong cuop phim
		// tat cua ca man hinh admin.
		host.addEventListener( 'keydown', function ( e ) {
			if ( ! ( e.ctrlKey || e.metaKey ) || ( e.key !== 's' && e.key !== 'S' ) ) { return; }
			e.preventDefault();
			saveAll();
		} );

		// Enter trong o 1 dong = luu luon, thoi quen chung cua moi form.
		host.addEventListener( 'keydown', function ( e ) {
			if ( e.key !== 'Enter' || e.shiftKey ) { return; }
			var t = e.target;
			if ( ! t || t.tagName !== 'INPUT' ) { return; }
			e.preventDefault();
			saveAll();
		} );

		// Gan DUY NHAT 1 lan cho ca vong doi module (xem ghi chu trong makeSortable): tra draggable ve
		// false sau khi tha tay, neu khong hang van keo duoc khi bam vao o nhap ben trong.
		document.addEventListener( 'mouseup', function () {
			list( host, '.wpds-rep-row' ).forEach( function ( r ) { r.draggable = false; } );
		} );
	}

	function openEditTab() {
		// Bam dung NUT tab that (khong tu set aria-selected) de wpds-ui.js lo not viec an/hien panel.
		// Chi bam khi tab chua duoc chon — bam lai khong hai nhung tranh giat.
		var tab = document.querySelector( '[data-wpds-edit-tab]' );
		if ( tab && tab.getAttribute( 'aria-selected' ) !== 'true' ) { tab.click(); }
	}

	function boot( canvas ) {
		bus = canvas;
		if ( ! bus || ! bus.panels || ! bus.panels.edit ) { return; }

		// panels.edit co the la ca panel tab hoac chinh o do noi dung — nhan ca 2, khong bat tang tren
		// phai biet tang duoi dat DOM the nao.
		host = bus.panels.edit.querySelector( '[data-wpds-edit-root]' ) || bus.panels.edit;

		bindPanel();

		bus.on( 'select', function ( field ) {
			// Doi sang o khac thi ban dang go do van phai duoc GIU (apply = true) — no van la thay doi
			// chua luu, chi la khong con hien tren man hinh nua.
			flushPending( true );
			// Tat go-thang o o CU truoc khi chuyen: neu khong, iframe con de contenteditable tren o cu
			// va nguoi dung go vao do se ban field:input cua o khong con mo trong panel.
			if ( inlineOn && bus.inlineEditOff ) { bus.inlineEditOff(); }
			inlineOn        = false;
			selected.picked = true;
			selected.field  = field || null;
			openEditTab();
			render();
		} );

		// Sau khi luu, gia tri trong bus da la ban SAU sanitize cua server — ve lai tu do, khong ve
		// lai tu chuoi nguoi dung vua go.
		bus.on( 'saved', function () {
			if ( selected.field ) {
				selected.field = bus.fieldByMeta( selected.field.meta_key ) || selected.field;
			}
			// Neu chinh module nay dang luu thi nhanh .then() cua no se ve lai — ve o CA HAI cho la lan
			// ve sau xoa mat o nhap vua duoc tra focus (refocus), nguoi bam Ctrl+S mat cho dang go.
			// Chi ve o day khi luot luu do module khac (chang D/E) khoi xuong.
			if ( saving ) { return; }
			render();
		} );

		bus.on( 'loaded', function () {
			if ( selected.field ) {
				selected.field = bus.fieldByMeta( selected.field.meta_key ) || null;
			}
			render();
		} );

		// Ban nhap tu dong vua duoc doc len (hoac vua duoc giai quyet) — ve lai de dai hoi hien ra
		// hoac bien mat. Bus ban 'autodraft' NGAY TRONG loadFields(), tuc truoc 'loaded' o tren, nen ve
		// o day la thua 1 lan luc tai trang; doi lai module khong phai doan thu tu 2 su kien.
		bus.on( 'autodraft', function () {
			render();
		} );

		// "Chọn khối" — bus da doi chieu {sectionKey,fieldKey} tho tu iframe sang field DAY DU (xem
		// wpds-live-canvas.js). null = het chon duoc gi (vd bam vao vung khong co field nao).
		bus.on( 'select-block', function ( selection ) {
			blockSelection = selection || null;
			if ( blockSelectOn ) { render(); }
		} );

		// Tab du an dang mo — lay moc dau tu bus (server co the mo thang ?tab=theme) roi nghe doi tab.
		projectTab = bus.projectTab || '';
		bus.on( 'project-tab', function ( key ) {
			projectTab = key || '';
			render();
		} );

		// Module khac (chang D — AI sua ho) cung ghi vao dirty; cap nhat bo dem + badge cho khop.
		// CHI cap nhat phan trang thai, KHONG render lai — render lai giua luc go la thay moi o nhap,
		// con tro nhay ve dau va mat cho dang go.
		bus.on( 'dirty', function () {
			markDirtyLive();
		} );

		render();

		// Con thay doi chua luu ma dong tab thi canh bao — mat cong go lai la loi nang nhat o day.
		window.addEventListener( 'beforeunload', function ( e ) {
			if ( ! bus.isDirty() ) { return; }
			e.preventDefault();
			e.returnValue = '';
			return '';
		} );
	}

	if ( window.WPDSCanvas ) {
		boot( window.WPDSCanvas );
	} else {
		document.addEventListener( 'wpds-canvas-ready', function () {
			boot( window.WPDSCanvas );
		} );
	}
}() );
