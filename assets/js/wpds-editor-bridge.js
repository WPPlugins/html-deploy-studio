/**
 * HTML Deploy Studio — cầu nối Live Canvas, chạy BÊN TRONG trang thật (front-end).
 *
 * Chi duoc nap khi URL co ?wpds_editor=1 va nguoi xem co quyen sua bai do — xem
 * WPDS\Live_Canvas::maybe_enqueue_bridge(). Trang cong khai binh thuong khong tai file nay.
 *
 * Viec cua no: bien moi phan tu mang [data-wpds-field] thanh 1 o bam duoc, bao len man admin
 * "nguoi dung vua chon o nao", cho sua TRUC TIEP tren trang (contenteditable) va ve lai o do khi
 * admin gui gia tri moi xuong. KHONG tu goi REST, KHONG tu ghi gi — moi thao tac luu deu do phia
 * admin lam. Day la rang buoc co y: neu iframe cung ghi duoc thi se co 2 nguon su that ve gia tri
 * field, va lich su/hoan tac o chang E khong con dung.
 *
 * BAT CLICK O PHA CAPTURE la bat buoc: trang deploy mang theo JS goc cua no (menu, slider, popup,
 * link dieu huong). Neu doi toi pha bubble moi chan thi cu bam vao 1 nut la trang tu chay hanh dong
 * cua no (hoac dieu huong di mat) truoc khi minh kip mo o sua. Cung ly do voi loi dropdown chong
 * nhau da gap o the Projects.
 *
 * 3 nang luc them o chang C/D:
 *  - edit:enable/edit:disable  -> go thang tren trang, moi lan doi ban len field:input.
 *  - field:draft/field:draft-clear -> ve thu de xuat cua AI, hoan lai duoc vi iframe TU NHO gia tri cu
 *    (khong bat admin gui kem gia tri cu: admin co the mat state khi doi tab/tai lai panel).
 *  - canvas:height -> bao chieu cao that moi khi noi dung phinh ra, de admin chinh lai iframe.
 *
 * "Chọn khối" (block:mode/block:step -> block:selected/block:none): moi [data-wpds-field] la 1 o RIENG
 * LE, khong co khai niem "card lap lai" nao trong du lieu (xem Block_Detector) — nen de chon nguyen 1
 * khoi (vd luoi san pham) chi co the lam bang HEURISTIC DOM: bam vao 1 diem bat ky trong khoi, tu tim
 * to tien GAN NHAT chua >= 2 field khac nhau, dung lai o bien [data-wpds-section] (khong vuot section).
 * Vi heuristic co the doan sai (grid long nhau, layout la), LUON kem 2 nut Mo rong/Thu hep phia admin
 * de nguoi dung tu chinh — KHONG tu quyet dinh 1 minh. Van tuan thu dung nguyen tac "khong tu ghi gi"
 * cua ca file: chi bao danh sach {sectionKey,fieldKey} ve admin, moi thao tac xoa/chen deu do admin lam.
 */
( function () {
	'use strict';

	var cfg = window.wpdsEditorBridge || {};
	// Khong nam trong iframe (vd admin mo thang URL nay tren tab moi) thi khong lam gi ca —
	// khong to vien, khong chan click, tranh lam hong trai nghiem xem trang binh thuong.
	if ( window.parent === window || ! cfg.origin ) {
		return;
	}

	var FIELD_ATTR   = 'data-wpds-field';
	var SECTION_ATTR = 'data-wpds-section';

	var selectedEl  = null;
	var editingEl   = null;
	var editingType = 'text';
	var prevEditable  = null;   // gia tri contenteditable/spellcheck cua chinh trang truoc khi minh
	var prevSpellcheck = null;  // muon the do — tra lai y nguyen luc tat, khong xoa trang cua ho.
	var inputTimer  = null;
	var heightTimer = null;
	var lastHeight  = 0;
	// Bo nho ban nhap: mang { el, html, src } — khong dung Map de khong phu thuoc ES6, so luong
	// nhap cung luc chi vai o nen quet tuyen tinh la du.
	var drafts = [];
	// Vai gia tri vua ban len admin. Admin nhan field:input -> ghi vao dirty -> ban NGUOC field:preview
	// xuong. Ban tin di ve mat vai chuc ms, trong khoang do nguoi dung da go them chu; neu cu thay
	// khac la ghi de thi tieng vong CU se nuot mat may ky tu vua go. Nho lai de nhan ra tieng vong.
	var sentValues = [];

	function send( type, payload ) {
		window.parent.postMessage( { source: 'wpds-canvas', type: type, payload: payload || {} }, cfg.origin );
	}

	/** Mo ta 1 o sua duoc: gui CA section_key lan field_key tho, de phia admin tu doi chieu voi
	 *  _wpds_field_schema — KHONG tu ghep meta_key o day, vi quy tac ghep (sanitize_key + "__") la
	 *  cua PHP, viet lai bang JS la 2 ban sao se lech nhau khi 1 ben doi. */
	function describe( el ) {
		var sectionEl = el.closest( '[' + SECTION_ATTR + ']' );
		return {
			fieldKey:   el.getAttribute( FIELD_ATTR ),
			sectionKey: sectionEl ? sectionEl.getAttribute( SECTION_ATTR ) : '',
			tag:        el.tagName.toLowerCase(),
			text:       ( el.textContent || '' ).trim().slice( 0, 120 ),
			src:        el.tagName === 'IMG' ? el.getAttribute( 'src' ) : ''
		};
	}

	/**
	 * Mo ta CHO BAM HUT — dung cho ban tin field:none, de admin hien duoc thong bao cu the.
	 * Tra null khi khong dang bao gi: bam vao khoang trong, vao 1 khung bao ngoai, vao nen trang...
	 * la thao tac binh thuong, nhay thong bao len moi lan nhu vay thi phien hon la im lang. CHI bao
	 * khi nguoi dung bam trung 1 phan tu LA that su co chu, hoac 1 tam anh — luc do ho dang co y
	 * dinh sua that va dang can loi giai thich.
	 */
	function describeMiss( target ) {
		if ( ! target || ! target.tagName ) {
			return null;
		}
		var tag = target.tagName.toLowerCase();
		if ( tag === 'img' ) {
			return { tag: tag, text: '' };
		}
		var text = ( target.textContent || '' ).trim();
		if ( text === '' || target.children.length > 0 ) {
			return null;
		}
		return { tag: tag, text: text.slice( 0, 40 ) };
	}

	function fieldFromEvent( e ) {
		var target = e.target;
		if ( ! target || ! target.closest ) {
			return null;
		}
		return target.closest( '[' + FIELD_ATTR + ']' );
	}

	function findField( sectionKey, fieldKey ) {
		var nodes = document.querySelectorAll( '[' + FIELD_ATTR + '="' + String( fieldKey ).replace( /"/g, '' ) + '"]' );
		for ( var i = 0; i < nodes.length; i++ ) {
			var sec = nodes[ i ].closest( '[' + SECTION_ATTR + ']' );
			if ( ! sectionKey || ( sec && sec.getAttribute( SECTION_ATTR ) === sectionKey ) ) {
				return nodes[ i ];
			}
		}
		return null;
	}

	/** Doc gia tri hien tai cua 1 o — richtext lay innerHTML (server da wp_kses_post), con lai lay
	 *  textContent de khong bao gio day the HTML vao 1 field kieu text. */
	function readValue( el, type ) {
		if ( ! el ) {
			return '';
		}
		if ( el.tagName === 'IMG' ) {
			return el.getAttribute( 'src' ) || '';
		}
		if ( type === 'richtext' ) {
			return el.innerHTML;
		}
		return el.textContent || '';
	}

	/** Nguoc lai cua readValue — dung chung cho preview lan ban nhap AI. */
	function writeValue( el, type, value ) {
		if ( el.tagName === 'IMG' ) {
			el.setAttribute( 'src', value || '' );
		} else if ( type === 'richtext' ) {
			el.innerHTML = value || '';
		} else {
			el.textContent = value || '';
		}
	}

	/** Chi doi vien chon — TACH khoi select() vi co luc phai to vien ma KHONG duoc ban nguoc
	 *  field:selected len admin (vd admin vua ra lenh edit:enable, ban nguoc se lam panel dung lai
	 *  tu dau va cuop mat con tro cua nguoi dung). */
	function markSelected( el ) {
		if ( selectedEl && selectedEl !== el ) {
			selectedEl.classList.remove( 'wpds-canvas-selected' );
		}
		selectedEl = el;
		if ( el ) {
			el.classList.add( 'wpds-canvas-selected' );
		}
	}

	function select( el ) {
		markSelected( el );
		if ( el ) {
			send( 'field:selected', describe( el ) );
		}
	}

	/* --------------------------------------------------- Sửa trực tiếp trên trang */

	function sendEditState( info, editing, reason ) {
		send( 'edit:state', {
			sectionKey: info.sectionKey || '',
			fieldKey:   info.fieldKey || '',
			editing:    !! editing,
			reason:     reason || ''
		} );
	}

	function rememberSent( value ) {
		sentValues.push( value );
		// 8 ban la du cho nguoi go nhanh nhat: qua so do thi ban tin cu chac chan da ve toi noi roi.
		if ( sentValues.length > 8 ) {
			sentValues.shift();
		}
	}

	function wasSent( value ) {
		for ( var i = 0; i < sentValues.length; i++ ) {
			if ( sentValues[ i ] === value ) {
				return true;
			}
		}
		return false;
	}

	function flushInput() {
		if ( inputTimer ) {
			window.clearTimeout( inputTimer );
			inputTimer = null;
		}
		if ( ! editingEl ) {
			return;
		}
		var info  = describe( editingEl );
		var value = readValue( editingEl, editingType );
		rememberSent( value );
		send( 'field:input', {
			sectionKey: info.sectionKey,
			fieldKey:   info.fieldKey,
			value:      value
		} );
	}

	/** Gom nhieu phim go lien tiep thanh 1 message. 90ms du de admin thay "chay theo tay go" ma
	 *  khong ban hang tram postMessage moi cau; luc tat che do sua bao gio cung flush not. */
	function onEditInput() {
		if ( editingEl ) {
			editingEl.classList.add( 'wpds-canvas-changed' );
		}
		if ( inputTimer ) {
			window.clearTimeout( inputTimer );
		}
		inputTimer = window.setTimeout( flushInput, 90 );
		scheduleHeight();
	}

	/** Dan chi lay van ban thuan: dan tu Word/trang khac keo theo ca dong the va style rac, ma
	 *  richtext se bi wp_kses_post cat lech voi cai nguoi dung nhin thay tren canvas. */
	function onEditPaste( e ) {
		e.preventDefault();
		e.stopPropagation();
		if ( typeof e.stopImmediatePropagation === 'function' ) {
			e.stopImmediatePropagation();
		}
		var text = '';
		if ( e.clipboardData && e.clipboardData.getData ) {
			text = e.clipboardData.getData( 'text/plain' );
		} else if ( window.clipboardData && window.clipboardData.getData ) {
			text = window.clipboardData.getData( 'Text' );
		}
		if ( ! text ) {
			return;
		}
		// O chu thuan se qua sanitize_text_field() — ham nay bop xuong dong thanh khoang trang, nen
		// bop ngay tu day de cai hien tren canvas dung bang cai se luu.
		if ( editingType !== 'richtext' ) {
			text = text.replace( /\s*[\r\n]+\s*/g, ' ' );
		}
		insertPastedText( text );
		onEditInput();
	}

	/** Rieng richtext moi phai tach dong: de nguyen "\n" cho trinh duyet tu xu ly thi Chrome chen
	 *  <div> — ma field richtext o day la manh HTML INLINE nam trong 1 the co san (<h2 ...>), nhet
	 *  the khoi vao giua la vo bo cuc that cua trang. Tu chen <br> thi bao gio cung inline. */
	function insertPastedText( text ) {
		if ( editingType !== 'richtext' ) {
			insertText( text );
			return;
		}
		var parts = text.split( /\r\n|\r|\n/ );
		for ( var i = 0; i < parts.length; i++ ) {
			if ( i > 0 ) {
				insertLineBreak();
			}
			if ( parts[ i ] ) {
				insertText( parts[ i ] );
			}
		}
	}

	function insertText( text ) {
		var ok = false;
		try {
			ok = document.execCommand( 'insertText', false, text );
		} catch ( err ) {
			ok = false;
		}
		if ( ok ) {
			return;
		}
		var sel = window.getSelection ? window.getSelection() : null;
		if ( ! sel || ! sel.rangeCount ) {
			return;
		}
		var range = sel.getRangeAt( 0 );
		range.deleteContents();
		var node = document.createTextNode( text );
		range.insertNode( node );
		range.setStartAfter( node );
		range.collapse( true );
		sel.removeAllRanges();
		sel.addRange( range );
	}

	/** Xuong dong bang <br> chu khong de trinh duyet tu chia <div>/<p> — xem giai thich o
	 *  insertPastedText(). insertLineBreak la lenh chuan cua Chrome/Firefox; may khong co thi ha
	 *  xuong insertHTML, cuoi cung moi tu dung Range. */
	function insertLineBreak() {
		var ok = false;
		try {
			ok = document.execCommand( 'insertLineBreak', false, null );
		} catch ( err ) {
			ok = false;
		}
		if ( ! ok ) {
			try {
				ok = document.execCommand( 'insertHTML', false, '<br>' );
			} catch ( err2 ) {
				ok = false;
			}
		}
		if ( ok ) {
			return;
		}
		var sel = window.getSelection ? window.getSelection() : null;
		if ( ! sel || ! sel.rangeCount ) {
			return;
		}
		var range = sel.getRangeAt( 0 );
		range.deleteContents();
		var br = document.createElement( 'br' );
		range.insertNode( br );
		range.setStartAfter( br );
		range.collapse( true );
		sel.removeAllRanges();
		sel.addRange( range );
	}

	/** Tha file/anh/chu vao o dang sua se chen HTML la — chan thang, khong co duong luu cho no. */
	function onEditDrop( e ) {
		e.preventDefault();
		e.stopPropagation();
		if ( typeof e.stopImmediatePropagation === 'function' ) {
			e.stopImmediatePropagation();
		}
	}

	function onEditKeydown( e ) {
		// Chan JS goc cua trang (phim tat, lightbox, slider dieu khien bang mui ten) nhung KHONG
		// preventDefault — nguoi dung van phai go duoc binh thuong.
		e.stopPropagation();
		if ( typeof e.stopImmediatePropagation === 'function' ) {
			e.stopImmediatePropagation();
		}
		var key = e.key || '';
		if ( key === 'Escape' || key === 'Esc' || e.keyCode === 27 ) {
			e.preventDefault();
			disableEdit();
			return;
		}
		if ( key === 'Enter' || e.keyCode === 13 ) {
			// O chu thuan: xuong dong vua sinh <div> rac trong DOM vua bi server xoa khi luu.
			e.preventDefault();
			if ( editingType === 'richtext' ) {
				// Richtext van cho xuong dong, nhung bang <br>: de trinh duyet tu chia thi no chen
				// <div>/<p> vao giua mot the inline co san (<h2 data-wpds-field>) — vo bo cuc that.
				insertLineBreak();
				onEditInput();
			}
		}
	}

	function onEditBlur() {
		// Roi o thi chot not chu vua go, nhung KHONG tat che do sua: quyet dinh tat thuoc ve admin
		// (nguoi dung co the dang bam sang o nhap ben panel roi quay lai go tiep).
		flushInput();
	}

	function enableEdit( p ) {
		var target = { sectionKey: p.sectionKey || '', fieldKey: p.fieldKey || '' };
		var el = findField( p.sectionKey, p.fieldKey );
		if ( ! el ) {
			sendEditState( target, false, 'not-found' );
			return;
		}
		// Anh khong go tay duoc — gia tri cua no la URL, phai sua o panel ben admin.
		if ( el.tagName === 'IMG' || p.type === 'image' ) {
			sendEditState( describe( el ), false, 'image' );
			return;
		}
		if ( editingEl && editingEl !== el ) {
			disableEdit();
		}
		if ( editingEl === el ) {
			editingType = p.type || editingType;
			focusEnd( el );
			// Van phai bao lai: admin co the vua ve lai panel va mat trang thai, ra lenh bat che do
			// sua lan nua ma khong nhan duoc hoi am thi nut "Sửa trên trang" cua ho ket o trang thai
			// dang cho mai mai.
			sendEditState( describe( el ), true, '' );
			return;
		}

		editingEl   = el;
		editingType = p.type || 'text';
		sentValues.length = 0;
		// Nho lai nguyen trang cua the: co trang tu dat san contenteditable/spellcheck, tat che do sua
		// ma xoa thang thuoc tinh la sua luon hanh vi cua trang khach.
		prevEditable   = el.getAttribute( 'contenteditable' );
		prevSpellcheck = el.getAttribute( 'spellcheck' );
		el.setAttribute( 'contenteditable', 'true' );
		el.setAttribute( 'spellcheck', 'false' );
		el.classList.add( 'wpds-canvas-editing' );
		el.addEventListener( 'input', onEditInput );
		el.addEventListener( 'blur', onEditBlur );
		el.addEventListener( 'paste', onEditPaste, true );
		el.addEventListener( 'drop', onEditDrop, true );
		el.addEventListener( 'keydown', onEditKeydown, true );

		markSelected( el );
		focusEnd( el );
		sendEditState( describe( el ), true, '' );
	}

	function disableEdit() {
		if ( ! editingEl ) {
			return;
		}
		flushInput();
		var el   = editingEl;
		var info = describe( el );
		el.removeEventListener( 'input', onEditInput );
		el.removeEventListener( 'blur', onEditBlur );
		el.removeEventListener( 'paste', onEditPaste, true );
		el.removeEventListener( 'drop', onEditDrop, true );
		el.removeEventListener( 'keydown', onEditKeydown, true );
		if ( prevEditable === null ) {
			el.removeAttribute( 'contenteditable' );
		} else {
			el.setAttribute( 'contenteditable', prevEditable );
		}
		if ( prevSpellcheck === null ) {
			el.removeAttribute( 'spellcheck' );
		} else {
			el.setAttribute( 'spellcheck', prevSpellcheck );
		}
		el.classList.remove( 'wpds-canvas-editing' );
		prevEditable      = null;
		prevSpellcheck    = null;
		editingEl         = null;
		editingType       = 'text';
		sentValues.length = 0;
		sendEditState( info, false, '' );
	}

	/** Dat con tro o cuoi noi dung — bat dau go la viet tiep, khong de nguoi dung go de len ca cau. */
	function focusEnd( el ) {
		try {
			el.focus();
			if ( window.getSelection && document.createRange ) {
				var range = document.createRange();
				range.selectNodeContents( el );
				range.collapse( false );
				var sel = window.getSelection();
				sel.removeAllRanges();
				sel.addRange( range );
			}
		} catch ( err ) {
			// Trinh duyet tu choi focus (o an, iframe chua duoc focus) — bo qua, khong pha luong.
		}
	}

	/* --------------------------------------------------- Bản nháp của AI */

	function draftIndex( el ) {
		for ( var i = 0; i < drafts.length; i++ ) {
			if ( drafts[ i ].el === el ) {
				return i;
			}
		}
		return -1;
	}

	/** Chup nguyen innerHTML (va src neu la anh) chu khong chup theo type: luc hoan lai minh khong
	 *  con chac type ma admin gui xuong lan truoc la gi, con innerHTML thi tra ve dung y nguyen. */
	function snapshot( el ) {
		return {
			el:   el,
			html: el.innerHTML,
			src:  el.tagName === 'IMG' ? el.getAttribute( 'src' ) : null
		};
	}

	function restoreDraft( entry ) {
		if ( entry.src !== null ) {
			entry.el.setAttribute( 'src', entry.src );
		} else {
			entry.el.innerHTML = entry.html;
		}
		entry.el.classList.remove( 'wpds-canvas-draft' );
	}

	/** Gia tri moi da duoc chap nhan (nguoi dung bam "Dung ban nay" hoac da luu) => quen ban goc,
	 *  neu khong lan draft-clear sau se keo trang ve gia tri cu tu doi. */
	function dropDraftMemory( el ) {
		var i = draftIndex( el );
		if ( i >= 0 ) {
			drafts.splice( i, 1 );
		}
		el.classList.remove( 'wpds-canvas-draft' );
	}

	function applyDraft( p ) {
		var el = findField( p.sectionKey, p.fieldKey );
		if ( ! el ) {
			return;
		}
		// Dang go tay ma AI de xuat de len thi mat chu vua go — nhuong quyen cho nguoi dung.
		if ( el === editingEl ) {
			disableEdit();
		}
		if ( draftIndex( el ) < 0 ) {
			drafts.push( snapshot( el ) );
		}
		writeValue( el, p.type, p.value );
		el.classList.add( 'wpds-canvas-draft' );
		scheduleHeight();
	}

	/** Khong co fieldKey => hoan lai TAT CA ban nhap (dung khi nguoi dung dong tab AI / bam Bo het). */
	function clearDraft( p ) {
		var i;
		if ( ! p || ! p.fieldKey ) {
			while ( drafts.length ) {
				restoreDraft( drafts.pop() );
			}
			scheduleHeight();
			return;
		}
		var el = findField( p.sectionKey, p.fieldKey );
		if ( ! el ) {
			return;
		}
		i = draftIndex( el );
		if ( i < 0 ) {
			return;
		}
		restoreDraft( drafts[ i ] );
		drafts.splice( i, 1 );
		scheduleHeight();
	}

	/* --------------------------------------------------- Chọn khối */

	/** To thieu 2 field khac nhau ben trong moi tinh la "khoi" — 1 field le khong dang chon nguyen khoi. */
	var BLOCK_MIN_FIELDS = 2;

	var blockMode  = false;
	var blockChain = [];    // to tien tu diem neo (nho nhat) den bien section/body (lon nhat)
	var blockIndex = -1;    // vi tri hien tai trong blockChain
	var blockEl    = null;  // = blockChain[blockIndex], phan tu dang highlight

	function fieldCountIn( node ) {
		return node && node.querySelectorAll ? node.querySelectorAll( '[' + FIELD_ATTR + ']' ).length : 0;
	}

	function clearBlockSelection() {
		if ( blockEl ) {
			blockEl.classList.remove( 'wpds-canvas-block-selected' );
		}
		blockChain = [];
		blockIndex = -1;
		blockEl    = null;
	}

	function setBlockMode( enabled ) {
		blockMode = !! enabled;
		document.documentElement.classList.toggle( 'wpds-block-select-mode', blockMode );
		if ( ! blockMode ) {
			clearBlockSelection();
			return;
		}
		// Phong thu LOP 2 (lop 1 la wpds-canvas-editor.js::toggleBlockMode() tu tat truoc khi goi
		// xuong day) — bat blockMode ma editingEl con set (contenteditable=true) thi nhanh click cua
		// blockMode se chan HET moi cu bam, ke ca bam LAI vao dung o dang go, truoc khi toi duoc nhanh
		// "click trong editingEl la no-op" — cuop mat con tro cua nguoi dung giua chung. Tat luon o
		// day de dung du 2 duong vao (admin quen goi, hoac 1 lenh block:mode toi thang tu noi khac).
		if ( editingEl ) {
			disableEdit();
		}
	}

	/** To tien tu diem neo (bao gom chinh no) den [data-wpds-section] chua no, hoac body/html neu
	 *  diem neo khong nam trong section nao (vd vung header/footer dung chung). */
	function buildBlockChain( anchor ) {
		var chain   = [];
		var section = anchor.closest ? anchor.closest( '[' + SECTION_ATTR + ']' ) : null;
		var node    = anchor;
		while ( node && node.nodeType === 1 ) {
			chain.push( node );
			if ( ( section && node === section ) || node === document.body || node === document.documentElement ) {
				break;
			}
			node = node.parentElement;
		}
		return chain;
	}

	/** To tien NHO NHAT co >= BLOCK_MIN_FIELDS field — mac dinh hop ly nhat cho da so layout luoi/danh
	 *  sach. Khong co to tien nao du field thi danh lay to tien LON NHAT (bien section) — van con hon
	 *  khong chon duoc gi, nguoi dung tu Thu hep lai bang nut neu qua rong. */
	function defaultBlockIndex( chain ) {
		for ( var i = 0; i < chain.length; i++ ) {
			if ( fieldCountIn( chain[ i ] ) >= BLOCK_MIN_FIELDS ) {
				return i;
			}
		}
		return chain.length ? chain.length - 1 : -1;
	}

	function describeBlockFields( container ) {
		var nodes = container.querySelectorAll( '[' + FIELD_ATTR + ']' );
		var out   = [];
		for ( var i = 0; i < nodes.length; i++ ) {
			var sec = nodes[ i ].closest( '[' + SECTION_ATTR + ']' );
			out.push( { sectionKey: sec ? sec.getAttribute( SECTION_ATTR ) : '', fieldKey: nodes[ i ].getAttribute( FIELD_ATTR ) } );
		}
		return out;
	}

	/**
	 * Duong dan CSS ON DINH toi 1 phan tu, dung nth-child tu diem neo len den bien [data-wpds-section]
	 * (hoac <body> neu khong nam trong section nao) — dung cho tinh nang "Ẩn cả khối" (chen 1 rule
	 * display:none dua vao selector nay, xem class-plugin.php/PHP phia render).
	 *
	 * VI SAO ON DINH: file .php da compile la TINH TUYET DOI ve mat CAU TRUC (tag/long nhau khong bao
	 * gio doi) — moi duong ghi cua plugin (Meta_Boxes::sanitize_value(), wpds_render_rich()...) CHI
	 * doi noi dung BEN TRONG 1 the co san (textContent/innerHTML/src), khong bao gio them/bot/doi vi
	 * tri the. Nen 1 chuoi nth-child tinh tu luc chon se dung mai mai, TRU KHI trang duoc DEPLOY LAI
	 * (sinh file .php moi, cau truc co the doi) — luc do rule an cu se khong con khop dung cho, la
	 * hau qua CHAP NHAN DUOC (tuong duong voi cach _wpds_field_schema cu cung "treo" sau deploy lai).
	 */
	function cssSelectorFor( el ) {
		var section = el.closest ? el.closest( '[' + SECTION_ATTR + ']' ) : null;
		var root    = section || document.body;
		var parts   = [];
		var node    = el;
		while ( node && node !== root && node.parentElement ) {
			var parent = node.parentElement;
			var index  = Array.prototype.indexOf.call( parent.children, node ) + 1;
			parts.unshift( node.tagName.toLowerCase() + ':nth-child(' + index + ')' );
			node = parent;
		}
		if ( node !== root ) {
			return ''; // khong toi duoc root (cay DOM la?) — khong an toan de tao selector.
		}
		var rootSelector = section
			? '[' + SECTION_ATTR + '="' + ( section.getAttribute( SECTION_ATTR ) || '' ).replace( /"/g, '' ) + '"]'
			: 'body';
		return parts.length ? rootSelector + ' > ' + parts.join( ' > ' ) : rootSelector;
	}

	function highlightBlock( index ) {
		if ( blockEl ) {
			blockEl.classList.remove( 'wpds-canvas-block-selected' );
		}
		blockIndex = index;
		blockEl    = blockChain[ index ] || null;
		if ( ! blockEl ) {
			return;
		}
		blockEl.classList.add( 'wpds-canvas-block-selected' );
		blockEl.scrollIntoView( { behavior: 'smooth', block: 'nearest' } );
		send( 'block:selected', {
			fields:      describeBlockFields( blockEl ),
			canExpand:   blockIndex < blockChain.length - 1,
			canCollapse: blockIndex > 0,
			selector:    cssSelectorFor( blockEl )
		} );
	}

	function selectBlockAt( anchor ) {
		clearBlockSelection();
		blockChain = buildBlockChain( anchor );
		var idx = defaultBlockIndex( blockChain );
		if ( idx < 0 || fieldCountIn( blockChain[ idx ] ) === 0 ) {
			send( 'block:none', {} );
			return;
		}
		highlightBlock( idx );
	}

	function stepBlock( dir ) {
		if ( ! blockChain.length || blockIndex < 0 ) {
			return;
		}
		var next = dir === 'down' ? blockIndex - 1 : blockIndex + 1;
		if ( next < 0 || next >= blockChain.length ) {
			return;
		}
		highlightBlock( next );
	}

	/* --------------------------------------------------- Chiều cao tài liệu */

	function currentHeight() {
		var d = document.documentElement;
		var b = document.body;
		return Math.max(
			d ? d.scrollHeight : 0,
			d ? d.offsetHeight : 0,
			b ? b.scrollHeight : 0,
			b ? b.offsetHeight : 0
		);
	}

	function sendHeight() {
		// Xoa han hen gio dang treo: goi thang sendHeight() (khi admin hoi lai chieu cao) ma chi gan
		// heightTimer = null la lan hen cu van no, roi scheduleHeight() lai dat them cai nua.
		if ( heightTimer ) {
			window.clearTimeout( heightTimer );
		}
		heightTimer = null;
		var h = currentHeight();
		// Lech duoi 4px thi coi nhu khong doi — tranh vong lap "admin chinh iframe -> layout nhich
		// vai pixel -> lai bao chieu cao -> admin lai chinh".
		if ( ! h || Math.abs( h - lastHeight ) < 4 ) {
			return;
		}
		lastHeight = h;
		send( 'canvas:height', { height: h } );
	}

	function scheduleHeight() {
		if ( heightTimer ) {
			return;
		}
		heightTimer = window.setTimeout( sendHeight, 120 );
	}

	function watchHeight() {
		// ResizeObserver bat duoc ca truong hop anh lazy-load ve muon lam trang dai them; khong co
		// thi chiu, chi con resize/load — KHONG dat setInterval do trang khach de nguoi dung xem lau.
		if ( typeof window.ResizeObserver === 'function' ) {
			try {
				var ro = new window.ResizeObserver( scheduleHeight );
				if ( document.body ) {
					ro.observe( document.body );
				}
				if ( document.documentElement ) {
					ro.observe( document.documentElement );
				}
			} catch ( err ) {
				// Bo qua: chieu cao chi la tien nghi, hong cai nay khong duoc lam chet cau noi.
			}
		}
		window.addEventListener( 'resize', scheduleHeight );
		window.addEventListener( 'load', scheduleHeight );
	}

	/* --------------------------------------------------- Thao tác trên trang */

	document.addEventListener( 'click', function ( e ) {
		// Che do "Chọn khối": MOI cu bam (trung field hay khong) deu di tim khoi bao quanh diem bam,
		// khong roi vao luong chon-1-field/field:none binh thuong o duoi.
		if ( blockMode ) {
			e.preventDefault();
			e.stopPropagation();
			if ( typeof e.stopImmediatePropagation === 'function' ) {
				e.stopImmediatePropagation();
			}
			if ( e.target && e.target.nodeType === 1 ) {
				selectBlockAt( e.target );
			}
			return;
		}
		var el = fieldFromEvent( e );
		if ( ! el ) {
			// Dang go do ma bam trung 1 link nam ngoai vung sua: trang se dieu huong di, vua mat chu
			// chua luu vua mat luon ?wpds_editor=1 (trang moi khong nap cau noi, canvas thanh trang
			// tinh). Chan dieu huong; muon xem trang khac thi doi trang o cot danh sach ben admin.
			if ( editingEl && e.target && e.target.closest && e.target.closest( 'a[href]' ) ) {
				e.preventDefault();
			}
			// Bao len admin de no giai thich. Truoc day nhanh nay IM LANG TUYET DOI: bam vao chu ma
			// khong co gi xay ra thi nguoi dung ket luan "trinh sua hong", trong khi that ra o do
			// khong duoc nhan dien (vd the <span>, hoac nam ngoai han muc field cua trang). Gui kem
			// tag + doan chu de admin noi duoc ro dang chi vao cai gi.
			var miss = describeMiss( e.target );
			if ( miss ) {
				send( 'field:none', miss );
			}
			return;
		}
		// Chan TRIET DE: preventDefault cho <a> khoi dieu huong, stopPropagation cho JS cua trang
		// khong nhan duoc click, stopImmediatePropagation cho ca listener khac cung gan tren the do.
		e.preventDefault();
		e.stopPropagation();
		if ( typeof e.stopImmediatePropagation === 'function' ) {
			e.stopImmediatePropagation();
		}
		// Bam ngay trong o dang go: giu nguyen con tro, khong ban lai field:selected (admin se dung
		// no de dung lai panel va lam mat cho dat con tro).
		if ( editingEl && ( el === editingEl || editingEl.contains( e.target ) ) ) {
			return;
		}
		if ( editingEl ) {
			disableEdit();
		}
		select( el );
	}, true );

	// Trong khi go, JS cua trang van rinh mousedown (keo slider, mo lightbox). Chan lan truyen NHUNG
	// khong preventDefault — preventDefault o mousedown la mat luon kha nang dat con tro/boi den.
	document.addEventListener( 'mousedown', function ( e ) {
		var inEditing = editingEl && e.target && editingEl.contains( e.target );
		// Ngoai che do go: click da bi chan roi, nhung nhieu theme chay hanh dong ngay tu mousedown
		// (mo lightbox, bat dau keo slider) — chan not, neu khong bam chon 1 o lai lam trang tu nhay.
		// blockMode: MOI cho tren trang deu bam duoc luc nay nen phai chan luon, khong chi field.
		if ( ! inEditing && ! blockMode && ! fieldFromEvent( e ) ) {
			return;
		}
		e.stopPropagation();
		if ( typeof e.stopImmediatePropagation === 'function' ) {
			e.stopImmediatePropagation();
		}
	}, true );

	// Chan luon submit form trong che do sua — dang xem ban nhap, khong de nguoi dung lo gui that.
	document.addEventListener( 'submit', function ( e ) {
		e.preventDefault();
		e.stopPropagation();
	}, true );

	document.addEventListener( 'mouseover', function ( e ) {
		var el = fieldFromEvent( e );
		if ( el ) { el.classList.add( 'wpds-canvas-hover' ); }
	}, true );

	document.addEventListener( 'mouseout', function ( e ) {
		var el = fieldFromEvent( e );
		if ( el ) { el.classList.remove( 'wpds-canvas-hover' ); }
	}, true );

	/* --------------------------------------------------- Lệnh từ phía admin gửi xuống */

	window.addEventListener( 'message', function ( e ) {
		if ( e.origin !== cfg.origin ) {
			return;
		}
		var msg = e.data;
		if ( ! msg || msg.source !== 'wpds-editor' ) {
			return;
		}
		var p = msg.payload || {};

		if ( msg.type === 'field:preview' ) {
			applyPreview( p );
			return;
		}
		if ( msg.type === 'field:focus' ) {
			var el = findField( p.sectionKey, p.fieldKey );
			if ( el ) {
				el.scrollIntoView( { behavior: 'smooth', block: 'center' } );
				select( el );
			}
			return;
		}
		if ( msg.type === 'edit:enable' ) {
			enableEdit( p );
			return;
		}
		if ( msg.type === 'edit:disable' ) {
			disableEdit();
			return;
		}
		if ( msg.type === 'field:draft' ) {
			applyDraft( p );
			return;
		}
		if ( msg.type === 'field:draft-clear' ) {
			clearDraft( p );
			return;
		}
		if ( msg.type === 'field:saved' ) {
			markSaved( p );
			return;
		}
		if ( msg.type === 'canvas:height' ) {
			// Admin hoi lai chieu cao (vd vua doi khung may) — tra loi bat ke lech bao nhieu.
			lastHeight = 0;
			sendHeight();
			return;
		}
		if ( msg.type === 'canvas:clear' ) {
			disableEdit();
			markSelected( null );
			setBlockMode( false );
			return;
		}
		if ( msg.type === 'block:mode' ) {
			setBlockMode( !! p.enabled );
			return;
		}
		if ( msg.type === 'block:step' ) {
			stepBlock( p.dir === 'down' ? 'down' : 'up' );
		}
	} );

	/**
	 * Ve lai 1 o theo gia tri moi — CHI de xem truoc, chua luu gi. Anh doi src, o chu thuan doi
	 * textContent (khong innerHTML: gia tri text khong duoc phep mang the vao trang). Rieng richtext
	 * moi dung innerHTML, va gia tri do da qua wp_kses_post() o phia server truoc khi quay lai day.
	 */
	function applyPreview( p ) {
		var el = findField( p.sectionKey, p.fieldKey );
		if ( ! el ) {
			return;
		}
		if ( el === editingEl ) {
			// Tieng vong cua chinh nhung gi nguoi dung vua go: viet de len la nhay con tro ve dau.
			// wasSent() bat them truong hop ban tin ve CHAM — luc do gia tri gui xuong da cu hon cai
			// dang co tren man, ghi de la nuot mat may ky tu nguoi dung vua go.
			if ( readValue( el, p.type || editingType ) === ( p.value || '' ) || wasSent( p.value || '' ) ) {
				return;
			}
			writeValue( el, p.type || editingType, p.value );
			el.classList.add( 'wpds-canvas-changed' );
			focusEnd( el );
			scheduleHeight();
			return;
		}
		dropDraftMemory( el );
		writeValue( el, p.type, p.value );
		el.classList.add( 'wpds-canvas-changed' );
		scheduleHeight();
	}

	/** Da luu xong => go vien vang "chua luu". Khong co fieldKey thi go sach ca trang (sau khi luu
	 *  nhieu o cung luc). Vien nay truoc day chi duoc THEM ma khong ai go. */
	function markSaved( p ) {
		var nodes, i;
		if ( ! p || ! p.fieldKey ) {
			nodes = document.querySelectorAll( '.wpds-canvas-changed' );
			for ( i = 0; i < nodes.length; i++ ) {
				nodes[ i ].classList.remove( 'wpds-canvas-changed' );
			}
			return;
		}
		var el = findField( p.sectionKey, p.fieldKey );
		if ( ! el ) {
			return;
		}
		dropDraftMemory( el );
		el.classList.remove( 'wpds-canvas-changed' );
	}

	/* --------------------------------------------------- Báo sẵn sàng */

	function ready() {
		lastHeight = currentHeight();
		send( 'canvas:ready', {
			postId: cfg.postId,
			fieldCount: document.querySelectorAll( '[' + FIELD_ATTR + ']' ).length,
			height: lastHeight
		} );
		watchHeight();
	}

	if ( document.readyState === 'complete' || document.readyState === 'interactive' ) {
		ready();
	} else {
		document.addEventListener( 'DOMContentLoaded', ready );
	}
}() );
