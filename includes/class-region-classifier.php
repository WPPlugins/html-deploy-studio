<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Placeholder Detection: tach cac con TRUC TIEP cua <body> thanh NHIEU vung ngu nghia (header/
 * footer/faq/contact/blog/products/team/testimonials/gallery/newsletter/map/cta), moi vung thanh
 * 1 data-wpds-section RIENG voi type tuong ung — thay cho hanh vi cu la LUON boc TOAN BO <body>
 * vao dung 1 section "main"/"custom". Trang KHONG phat hien duoc vung nao van ra DUNG 1 section
 * "main" nhu truoc — tuong thich nguoc 100%.
 *
 * CHI xet cac con TRUC TIEP cua <body> (khong xet con chau long) — landing page thuc te thuong la
 * 1 day <header>/<section>/<div> ngang hang nhau; gioi han o muc nay giu heuristic don gian, tranh
 * nhan nham vd 1 <form> nho nam sau trong 1 khoi hero thanh ca khoi do la "contact".
 *
 * Sau khi vung duoc xac dinh, Block_Detector::detect() van chay BEN TRONG tung wrapper NHU CU —
 * class nay chi quyet dinh BIEN GIOI + type cua tung wrapper, khong thay doi gi logic cat-field.
 */
class Region_Classifier {

	const REPEATER_TYPES = array( 'faq', 'team', 'testimonials', 'gallery', 'cta' );

	/**
	 * @param \DOMDocument $dom
	 * @param array        $top_level_children Danh sach \DOMElement la con TRUC TIEP cua <body>
	 *                                          (thu tu goc trong tai lieu), CHUA bi di chuyen di dau.
	 * @return array{wrappers: array<int,array{key:string,type:string,node:\DOMElement}>, forms: array}
	 *               Moi wrapper la 1 <div> MOI da chua san cac node duoc gan cho vung do (di chuyen
	 *               khoi vi tri cu qua appendChild()) — nguoi goi (Html_Import_Engine) chi can gan
	 *               data-wpds-section, copy thuoc tinh <body>, roi append wrapper vao $first_body
	 *               THEO DUNG THU TU tra ve.
	 */
	public static function classify( \DOMDocument $dom, array $top_level_children ) {
		$rest = $top_level_children;

		// Bo qua cac phan tu "nhieu" O DAU/CUOI (script, nut chat Zalo/Messenger noi, banner cookie...)
		// KHI TIM phan tu dau/cuoi THAT SU — 08-2026, sua bug that (bao truc tiep: "Thay Footer" khong
		// chon duoc du HTML CO <footer> that): thuc te rat pho bien 1 nut lien he noi (vd
		// <a class="floating-zalo">) duoc dat NGAY SAU </footer>, la con TRUC TIEP CUOI CUNG cua <body>
		// — quy tac cu "footer PHAI la con cuoi cung" (self::is_footer($rest[count($rest)-1])) vi vay
		// luon that bai, footer bi gop nham vao vung "custom", khong bao gio duoc nhan dien la 'footer'
		// (Deploy_Options::SWAP_TYPE_TO_OPTION khong khop, checklist Deploy Wizard xam "Không phát
		// hiện"). Chi RUT RIENG dung phan tu header/footer that ra (dung array_splice, KHONG dung
		// array_shift/array_pop tren toan bo $rest) — cac phan tu nhieu (script/nut noi) VAN O LAI
		// $rest dung vi tri, se duoc detect_type() xu ly binh thuong nhu truoc gio (thuong roi vao
		// vung "custom" nhu khi con la header/footer chua bi tach).
		$header_idx = null;
		foreach ( $rest as $i => $el ) {
			if ( self::is_noise_wrapper( $el ) ) {
				continue;
			}
			if ( self::is_header( $el ) ) {
				$header_idx = $i;
			}
			break; // dung lai o phan tu THAT SU dau tien (khong phai noise), du co khop header hay khong.
		}
		$header_node = null;
		if ( $header_idx !== null ) {
			$header_node = $rest[ $header_idx ];
			array_splice( $rest, $header_idx, 1 );
		}

		$footer_idx = null;
		for ( $i = count( $rest ) - 1; $i >= 0; $i-- ) {
			if ( self::is_noise_wrapper( $rest[ $i ] ) ) {
				continue;
			}
			if ( self::is_footer( $rest[ $i ] ) ) {
				$footer_idx = $i;
			}
			break; // dung lai o phan tu THAT SU cuoi cung (khong phai noise), du co khop footer hay khong.
		}
		$footer_node = null;
		if ( $footer_idx !== null ) {
			$footer_node = $rest[ $footer_idx ];
			array_splice( $rest, $footer_idx, 1 );
		}

		// Phan loai phan con lai theo thu tu, don cac doan KHONG nhan dien duoc thanh 1 nhom
		// "custom" lien tuc (khong tron lan voi vung da nhan dien, giu dung thu tu tai lieu).
		$regions      = array();
		$residual_run = array();
		foreach ( $rest as $child ) {
			$type = self::detect_type( $child );
			if ( $type ) {
				if ( ! empty( $residual_run ) ) {
					$regions[]    = array( 'type' => 'custom', 'nodes' => $residual_run );
					$residual_run = array();
				}
				$regions[] = array( 'type' => $type, 'nodes' => array( $child ) );
			} else {
				$residual_run[] = $child;
			}
		}
		if ( ! empty( $residual_run ) ) {
			$regions[] = array( 'type' => 'custom', 'nodes' => $residual_run );
		}

		$final = array();
		if ( $header_node ) {
			$final[] = array( 'type' => 'header', 'nodes' => array( $header_node ) );
		}
		foreach ( $regions as $r ) {
			$final[] = $r;
		}
		if ( $footer_node ) {
			$final[] = array( 'type' => 'footer', 'nodes' => array( $footer_node ) );
		}

		// Luon co it nhat 1 vung "custom" (rong cung duoc) — noi Html_Import_Engine gan cac the
		// <style>/<script> "cuu" tu <head> vao, du moi con <body> deu da bi vung khac nhan het.
		$has_custom = false;
		foreach ( $final as $r ) {
			if ( $r['type'] === 'custom' ) {
				$has_custom = true;
				break;
			}
		}
		if ( ! $has_custom ) {
			$final[] = array( 'type' => 'custom', 'nodes' => array() );
		}

		$wrappers    = array();
		$custom_seq  = 0;
		$type_seq    = array();
		foreach ( $final as $region ) {
			$type = $region['type'];
			if ( $type === 'custom' ) {
				$key = ( $custom_seq === 0 ) ? 'main' : 'main_' . ( $custom_seq + 1 );
				$custom_seq++;
			} else {
				$type_seq[ $type ] = isset( $type_seq[ $type ] ) ? $type_seq[ $type ] + 1 : 1;
				$key               = ( $type_seq[ $type ] === 1 ) ? $type : $type . '_' . $type_seq[ $type ];
			}

			$wrapper = $dom->createElement( 'div' );
			foreach ( $region['nodes'] as $node ) {
				$wrapper->appendChild( $node ); // appendChild() tu dong go khoi cha cu.
			}

			if ( in_array( $type, self::REPEATER_TYPES, true ) && ! empty( $region['nodes'] ) ) {
				self::tag_repeater( $dom, $wrapper, $region['nodes'][0], $type );
			}

			$wrappers[] = array( 'key' => $key, 'type' => $type, 'node' => $wrapper );
		}

		return array(
			'wrappers' => $wrappers,
			'forms'    => self::extract_forms( $wrappers ),
		);
	}

	private static function is_header( \DOMElement $el ) {
		if ( strtolower( $el->tagName ) === 'header' ) {
			return true;
		}
		if ( self::class_id_matches( $el, '/header|site-header|navbar|top-bar/i' ) ) {
			return true;
		}
		return self::has_descendant_tag( $el, 'nav', 1 );
	}

	private static function is_footer( \DOMElement $el ) {
		if ( strtolower( $el->tagName ) === 'footer' ) {
			return true;
		}
		return self::class_id_matches( $el, '/footer|site-footer|bottom-bar|copyright/i' );
	}

	/**
	 * 1 con truc tiep cua <body> KHONG mang y nghia layout thuc su, thuong nam LAC LOAI o dau/cuoi
	 * <body> (08-2026, xem ghi chu day du tai classify()) — dung de BO QUA khi tim phan tu dau/cuoi
	 * THAT SU cho is_header()/is_footer(), tranh 1 the <script> hay 1 nut chat noi "che" mat header/
	 * footer that ngay ben canh no. KHONG anh huong Placeholder Detection binh thuong cho cac phan tu
	 * nay — chung VAN nam lai trong $rest, se duoc detect_type() phan loai nhu cu (thuong roi vao
	 * vung "custom" — dung hanh vi tu truoc gio khi con chua tach rieng header/footer).
	 */
	private static function is_noise_wrapper( \DOMElement $el ) {
		$tag = strtolower( $el->tagName );
		if ( $tag === 'script' || $tag === 'noscript' ) {
			return true;
		}
		// Widget noi pho bien o landing page VN (nut chat Zalo/Messenger/WhatsApp/goi dien, nut "lên
		// đầu trang", banner cookie) — gan HAU NHU LUON la position:fixed, dat ngay sau </footer>
		// trong markup vi khong lien quan luong tai lieu (document flow) thuc su.
		return self::class_id_matches( $el, '/floating|fixed-(btn|button|widget)|back-?to-?top|scroll-?top|\bzalo\b|messenger|whatsapp|cookie-?(consent|banner|notice)|chat-?(widget|box|bubble)/i' );
	}

	/**
	 * Doi chieu 1 con truc tiep cua <body> (chua duoc nhan header/footer) qua tung "detector" theo
	 * DUNG thu tu uu tien nay — tin hieu cu the (form/iframe/gia/class ro nghia) duoc kiem TRUOC
	 * tin hieu hinh dang chung (nhieu phan tu lap lai) de tranh nhan sai giua cac loai gan giong nhau.
	 *
	 * @return string|null Type khop enum section cua manifest, hoac null neu khong khop gi (con lai
	 *                      thanh "custom"/"main" nhu hom nay).
	 */
	private static function detect_type( \DOMElement $el ) {
		if ( self::looks_like_contact( $el ) ) {
			return 'contact';
		}
		if ( self::looks_like_newsletter( $el ) ) {
			return 'newsletter';
		}
		if ( self::looks_like_map( $el ) ) {
			return 'map';
		}
		if ( self::find_repeated_items( $el, 3, array( __CLASS__, 'shape_faq' ) )
			|| self::class_id_heading_matches( $el, '/faq|c\x{00e2}u\s*h\x{1ecf}i|question/iu' ) ) {
			return 'faq';
		}
		if ( self::find_repeated_items( $el, 3, array( __CLASS__, 'shape_product' ) ) ) {
			return 'products';
		}
		if ( self::find_repeated_items( $el, 2, array( __CLASS__, 'shape_blog' ) )
			|| self::class_id_heading_matches( $el, '/blog|news|tin-tuc|\bpost\b/i' ) ) {
			return 'blog';
		}
		if ( self::find_repeated_items( $el, 3, array( __CLASS__, 'shape_team' ) )
			|| self::class_id_heading_matches( $el, '/team|doi-ngu|nhan-su|staff/i' ) ) {
			return 'team';
		}
		if ( self::find_repeated_items( $el, 2, array( __CLASS__, 'shape_testimonial' ) )
			|| self::class_id_heading_matches( $el, '/testimonial|review|khach-hang|nhan-xet/i' ) ) {
			return 'testimonials';
		}
		if ( self::find_repeated_items( $el, 4, array( __CLASS__, 'shape_gallery' ) ) ) {
			if ( self::class_id_matches( $el, '/portfolio/i' ) ) {
				return 'portfolio'; // type hop le trong manifest, khong gan Deploy Option nao.
			}
			return 'gallery';
		}
		// CTA: CO CHU DINH giu nghiem ngat — chi nhan khi co tin hieu class/id ro rang, hinh dang
		// (1 tieu de + <=1 doan van + 1 nut ngan) CHI la cung co, KHONG phai dieu kien du, tranh
		// nham voi khoi hero (rat giong CTA ve hinh dang nhung KHONG phai CTA).
		if ( self::class_id_matches( $el, '/\bcta\b|call-to-action|banner/i' ) ) {
			return 'cta';
		}
		return null;
	}

	// ---- Cac "shape" dung cho find_repeated_items() — nhan 1 \DOMElement item, tra ve bool. ----

	private static function shape_faq( \DOMElement $item ) {
		if ( strtolower( $item->tagName ) === 'details' ) {
			return true;
		}
		$text = trim( $item->textContent );
		return $text !== '' && ( self::has_heading( $item ) || mb_strlen( $text ) > 10 );
	}

	private static function shape_product( \DOMElement $item ) {
		if ( ! self::has_descendant_tag( $item, 'img' ) ) {
			return false;
		}
		return (bool) preg_match( '/[$₫]|VN\x{0110}|VND|\d[.,]\d{3}/u', $item->textContent );
	}

	private static function shape_blog( \DOMElement $item ) {
		return self::has_heading( $item ) && mb_strlen( trim( $item->textContent ) ) > 20;
	}

	private static function shape_team( \DOMElement $item ) {
		return self::has_descendant_tag( $item, 'img' ) && self::has_heading( $item );
	}

	private static function shape_testimonial( \DOMElement $item ) {
		if ( self::has_descendant_tag( $item, 'blockquote' ) ) {
			return true;
		}
		return mb_strlen( trim( $item->textContent ) ) > 40;
	}

	private static function shape_gallery( \DOMElement $item ) {
		if ( ! self::has_descendant_tag( $item, 'img' ) ) {
			return false;
		}
		// "Chu yeu la anh" — bo hinh anh ra, phan van ban con lai phai ngan (chu thich, khong phai
		// 1 khoi noi dung day chu vo tinh cung co <img>).
		return mb_strlen( trim( $item->textContent ) ) < 60;
	}

	// ---------------------------------------------------------------------------------------

	private static function looks_like_contact( \DOMElement $el ) {
		$form = self::first_form( $el );
		if ( ! $form ) {
			return false;
		}
		$count = self::count_visible_fields( $form );
		if ( self::has_descendant_tag( $form, 'textarea' ) || $count >= 3 ) {
			return true;
		}
		return self::class_id_heading_matches( $el, '/li\x{00ea}n\s*h\x{1ec7}|contact|get in touch/iu' );
	}

	private static function looks_like_newsletter( \DOMElement $el ) {
		$form = self::first_form( $el );
		if ( ! $form ) {
			return false;
		}
		$count = self::count_visible_fields( $form );
		if ( $count < 1 || $count > 2 ) {
			return false;
		}
		if ( self::has_email_input( $form ) ) {
			return true;
		}
		return self::class_id_matches( $el, '/newsletter|subscribe|dang-ky/i' );
	}

	private static function looks_like_map( \DOMElement $el ) {
		foreach ( self::descendants_by_tag( $el, 'iframe' ) as $iframe ) {
			$src = $iframe->getAttribute( 'src' );
			if ( preg_match( '#google\.com/maps|maps\.google|goo\.gl/maps#i', $src ) ) {
				return true;
			}
		}
		return self::class_id_matches( $el, '/\bmap\b/i' );
	}

	/**
	 * Nhom cac CON TRUC TIEP cua $node theo (tagName + class dau tien) — neu khong ra nhom nao du
	 * $min_count, thu lai 1 cap sau (chau, xuyen qua 1 lop div .row/.grid boc ngoai). Tra ve true
	 * neu tim duoc 1 nhom >= $min_count MA MOI item deu khop $shape_cb($item).
	 */
	private static function find_repeated_items( \DOMElement $node, $min_count, callable $shape_cb ) {
		$items = self::largest_similar_group( $node, $min_count );
		if ( ! $items ) {
			foreach ( self::direct_element_children( $node ) as $child ) {
				$items = self::largest_similar_group( $child, $min_count );
				if ( $items ) {
					break;
				}
			}
		}
		if ( ! $items ) {
			return false;
		}
		foreach ( $items as $item ) {
			if ( ! $shape_cb( $item ) ) {
				return false;
			}
		}
		return true;
	}

	/** @return \DOMElement[]|null Nhom con truc tiep lon nhat cung (tagName + class dau tien), null neu khong nhom nao du $min_count. */
	private static function largest_similar_group( \DOMElement $node, $min_count ) {
		$groups = array();
		foreach ( self::direct_element_children( $node ) as $child ) {
			$tag       = strtolower( $child->tagName );
			$classes   = preg_split( '/\s+/', trim( $child->getAttribute( 'class' ) ) );
			$first_cls = ! empty( $classes[0] ) ? $classes[0] : '';
			$sig       = $tag . '|' . $first_cls;
			$groups[ $sig ][] = $child;
		}
		$best = null;
		foreach ( $groups as $group ) {
			if ( count( $group ) >= $min_count && ( ! $best || count( $group ) > count( $best ) ) ) {
				$best = $group;
			}
		}
		return $best;
	}

	/**
	 * Gan data-wpds-field="items" + data-wpds-repeater-item + cac sub-field theo dung schema cua
	 * $type — dung field_node = $anchor_node LUON (chinh phan tu con truc tiep cua <body> vua duoc
	 * xep vao vung nay), KHONG PHAI $wrapper moi tao — vi Render_Compiler::slice_section() tim field
	 * qua XPath ".//*[@data-wpds-field=...]" (CHI xet CON CHAU, khong xet chinh node), nen field
	 * KHONG duoc gan cung 1 node voi data-wpds-section (la $wrapper). $anchor_node luon la CON CHAU
	 * cua $wrapper (vua duoc appendChild() vao) nen thoa dieu kien nay.
	 */
	private static function tag_repeater( \DOMDocument $dom, \DOMElement $wrapper, \DOMElement $anchor_node, $type ) {
		$items = self::largest_similar_group( $anchor_node, 2 );
		if ( ! $items ) {
			foreach ( self::direct_element_children( $anchor_node ) as $child ) {
				$items = self::largest_similar_group( $child, 2 );
				if ( $items ) {
					break;
				}
			}
		}

		if ( $items ) {
			$anchor_node->setAttribute( 'data-wpds-field', 'items' );
			foreach ( $items as $item ) {
				$item->setAttribute( 'data-wpds-repeater-item', '1' );
				self::tag_item_sub_fields( $item, $type );
			}
			return;
		}

		// Khong tim duoc >=2 item lap lai (vd 1 khoi CTA don, khong lap) — van boc thanh repeater 1
		// item DUY NHAT de dung 1 co che voi truong hop nhieu item (UI "+ Them dong" cua Meta_Boxes
		// hoat dong giong nhau moi noi) — CAN 1 lop boc rieng lam field_node vi $anchor_node chinh
		// no se la item, khong the vua la field_node (data-wpds-field="items") vua la item
		// (data-wpds-repeater-item) TREN CUNG 1 the (cung ly do XPath ".//" ben tren).
		$items_container = $dom->createElement( 'div' );
		$wrapper->replaceChild( $items_container, $anchor_node );
		$items_container->appendChild( $anchor_node );
		$items_container->setAttribute( 'data-wpds-field', 'items' );
		$anchor_node->setAttribute( 'data-wpds-repeater-item', '1' );
		self::tag_item_sub_fields( $anchor_node, $type );
	}

	/** Gan data-wpds-field len cac phan tu con BEN TRONG 1 item repeater, theo schema RIENG cua tung $type. Bo qua nhe nhang (khong gan) phan nao khong tim thay — item van hien thi dung, chi khong sua rieng duoc phan do qua Meta_Boxes. */
	private static function tag_item_sub_fields( \DOMElement $item, $type ) {
		if ( $type === 'faq' && strtolower( $item->tagName ) === 'details' ) {
			$summary = self::first_descendant_tag( $item, 'summary' );
			if ( $summary ) {
				$summary->setAttribute( 'data-wpds-field', 'question' );
			}
			foreach ( self::direct_element_children( $item ) as $child ) {
				if ( $child !== $summary ) {
					$child->setAttribute( 'data-wpds-field', 'answer' );
					break;
				}
			}
			return;
		}

		if ( $type === 'faq' ) {
			$heading = self::first_heading_or_strong( $item );
			if ( $heading ) {
				$heading->setAttribute( 'data-wpds-field', 'question' );
			}
			$answer = self::first_descendant_tag( $item, 'p', $heading );
			if ( $answer ) {
				$answer->setAttribute( 'data-wpds-field', 'answer' );
			}
			return;
		}

		if ( $type === 'team' ) {
			$img = self::first_descendant_tag( $item, 'img' );
			if ( $img ) {
				$img->setAttribute( 'data-wpds-field', 'photo' );
			}
			$name = self::first_heading_or_strong( $item );
			if ( $name ) {
				$name->setAttribute( 'data-wpds-field', 'name' );
			}
			$role = self::first_descendant_tag( $item, 'p', $name );
			if ( $role ) {
				$role->setAttribute( 'data-wpds-field', 'role' );
			}
			return;
		}

		if ( $type === 'testimonials' ) {
			$quote = self::first_descendant_tag( $item, 'blockquote' );
			if ( ! $quote ) {
				$quote = self::first_descendant_tag( $item, 'p' );
			}
			if ( $quote ) {
				$quote->setAttribute( 'data-wpds-field', 'quote' );
			}
			$avatar = self::first_descendant_tag( $item, 'img' );
			if ( $avatar ) {
				$avatar->setAttribute( 'data-wpds-field', 'avatar' );
			}
			$name = self::first_heading_or_strong( $item, $quote );
			if ( $name ) {
				$name->setAttribute( 'data-wpds-field', 'name' );
			}
			return;
		}

		if ( $type === 'gallery' ) {
			$img = self::first_descendant_tag( $item, 'img' );
			if ( $img ) {
				$img->setAttribute( 'data-wpds-field', 'image' );
			}
			$caption = self::first_descendant_tag( $item, 'figcaption' );
			if ( $caption ) {
				$caption->setAttribute( 'data-wpds-field', 'caption' );
			}
			return;
		}

		if ( $type === 'cta' ) {
			$heading = self::first_heading_or_strong( $item );
			if ( $heading ) {
				$heading->setAttribute( 'data-wpds-field', 'heading' );
			}
			$text = self::first_descendant_tag( $item, 'p', $heading );
			if ( $text ) {
				$text->setAttribute( 'data-wpds-field', 'text' );
			}
			// Nut CTA: CHI gan type=url (dieu khien duoc DICH DEN cua nut) — KHONG the gan them
			// button_label (type=text) tren CUNG 1 the <a>, vi 1 the chi mang duoc 1 gia tri
			// data-wpds-field duy nhat (marker chi chen vao 1 vi tri: hoac thuoc tinh href, hoac
			// noi dung van ban, khong ca hai cung luc) — chu Nut giu nguyen, chi duong dan sua duoc.
			$button = self::first_descendant_tag( $item, 'a' );
			if ( $button && $button->getAttribute( 'href' ) !== '' ) {
				$button->setAttribute( 'data-wpds-field', 'button_url' );
			}
			$img = self::first_descendant_tag( $item, 'img' );
			if ( $img ) {
				$img->setAttribute( 'data-wpds-field', 'image' );
			}
			return;
		}
	}

	/** @return array{ field_key: string, type: string, label: string }[] repeater_item_fields cho DUNG type — phai khop CHINH XAC nhung field_key da/co the duoc gan trong tag_item_sub_fields() o tren. */
	public static function repeater_item_field_defs( $type ) {
		switch ( $type ) {
			case 'faq':
				return array(
					array( 'field_key' => 'question', 'type' => 'text', 'label' => 'Câu hỏi' ),
					array( 'field_key' => 'answer', 'type' => 'richtext', 'label' => 'Trả lời' ),
				);
			case 'team':
				return array(
					array( 'field_key' => 'photo', 'type' => 'image', 'label' => 'Ảnh' ),
					array( 'field_key' => 'name', 'type' => 'text', 'label' => 'Tên' ),
					array( 'field_key' => 'role', 'type' => 'text', 'label' => 'Vai trò' ),
				);
			case 'testimonials':
				return array(
					array( 'field_key' => 'quote', 'type' => 'richtext', 'label' => 'Nhận xét' ),
					array( 'field_key' => 'avatar', 'type' => 'image', 'label' => 'Ảnh đại diện' ),
					array( 'field_key' => 'name', 'type' => 'text', 'label' => 'Tên khách hàng' ),
				);
			case 'gallery':
				return array(
					array( 'field_key' => 'image', 'type' => 'image', 'label' => 'Ảnh' ),
					array( 'field_key' => 'caption', 'type' => 'text', 'label' => 'Chú thích' ),
				);
			case 'cta':
				return array(
					array( 'field_key' => 'heading', 'type' => 'text', 'label' => 'Tiêu đề' ),
					array( 'field_key' => 'text', 'type' => 'richtext', 'label' => 'Nội dung' ),
					array( 'field_key' => 'button_url', 'type' => 'url', 'label' => 'Đường dẫn nút' ),
					array( 'field_key' => 'image', 'type' => 'image', 'label' => 'Ảnh' ),
				);
		}
		return array();
	}

	/** Trich xuat manifest['forms'][] tu cac wrapper type=contact/newsletter — dung dung shape Manifest_Validator::check_forms() da doc. */
	private static function extract_forms( array $wrappers ) {
		$forms = array();
		foreach ( $wrappers as $w ) {
			if ( $w['type'] !== 'contact' && $w['type'] !== 'newsletter' ) {
				continue;
			}
			$form = self::first_form( $w['node'] );
			if ( ! $form ) {
				continue;
			}
			$fields = array();
			foreach ( self::descendants_by_tag( $form, 'input' ) as $input ) {
				$input_type = strtolower( $input->getAttribute( 'type' ) ?: 'text' );
				if ( in_array( $input_type, array( 'hidden', 'submit', 'button' ), true ) ) {
					continue;
				}
				$name = $input->getAttribute( 'name' ) ?: $input->getAttribute( 'id' );
				if ( ! $name ) {
					continue;
				}
				$map_type = $input_type === 'email' ? 'email' : ( $input_type === 'tel' ? 'tel' : 'text' );
				$fields[] = array( 'name' => sanitize_key( $name ), 'type' => $map_type, 'required' => $input->hasAttribute( 'required' ) );
			}
			foreach ( self::descendants_by_tag( $form, 'textarea' ) as $ta ) {
				$name = $ta->getAttribute( 'name' ) ?: $ta->getAttribute( 'id' );
				if ( $name ) {
					$fields[] = array( 'name' => sanitize_key( $name ), 'type' => 'textarea', 'required' => $ta->hasAttribute( 'required' ) );
				}
			}
			if ( ! empty( $fields ) ) {
				$forms[] = array( 'source_key' => $w['key'], 'fields' => $fields );
			}
		}
		return $forms;
	}

	/**
	 * Trich manifest['menu'] tu link that trong <nav> cua wrapper header (uu tien) hoac footer
	 * (fallback khi header khong co link nao) — thay cho gia tri rong cung tra ve truoc day (xem
	 * Html_Import_Engine::build_manifest_and_validate()). Moi link duoc phan loai dung link_type
	 * (anchor/page/external) theo dung dieu kien Manifest_Validator::check_menu_items() doi hoi,
	 * de khong bien nhap menu thanh loi chan deploy.
	 *
	 * @param array  $wrappers      Ket qua classify() — wrappers[]{key,type,node}.
	 * @param string $self_page_key source_key CUA CHINH trang dang import (Html_Import_Engine luon
	 *                               chi tao 1 page/lan) — dung lam target khi link tro ve chinh trang.
	 * @param string $html_rel_path Ten file HTML nguon (vd "index.html") — dung de nhan dien them
	 *                               link tu-tro (vd href="index.html#gioi-thieu").
	 * @return array manifest['menu'] — mang phang menu_item{source_key,label,link_type,target}.
	 */
	public static function extract_menu( array $wrappers, $self_page_key, $html_rel_path = 'index.html' ) {
		$header = null;
		$footer = null;
		foreach ( $wrappers as $w ) {
			if ( $w['type'] === 'header' && ! $header ) {
				$header = $w['node'];
			}
			if ( $w['type'] === 'footer' && ! $footer ) {
				$footer = $w['node'];
			}
		}

		$menu = $header ? self::extract_menu_links( $header, $self_page_key, $html_rel_path ) : array();
		if ( empty( $menu ) && $footer ) {
			$menu = self::extract_menu_links( $footer, $self_page_key, $html_rel_path );
		}
		return $menu;
	}

	/** Doc tat ca <a href> ben trong <nav> dau tien cua $wrapper (fallback: ca $wrapper neu khong co <nav>) — bo qua link rong nhan/rong href/JS placeholder, gop trung (cung link_type+target+nhan). */
	private static function extract_menu_links( \DOMElement $wrapper, $self_page_key, $html_rel_path ) {
		$nav   = self::first_descendant_tag( $wrapper, 'nav' );
		$scope = $nav ? $nav : $wrapper;

		$items = array();
		$seen  = array();
		$seq   = 0;
		foreach ( self::descendants_by_tag( $scope, 'a' ) as $a ) {
			$href  = trim( $a->getAttribute( 'href' ) );
			$label = trim( preg_replace( '/\s+/', ' ', $a->textContent ) );
			if ( $href === '' || $label === '' ) {
				continue; // link icon-only (social/hamburger...) hoac href rong — khong du du lieu de lam 1 menu item co nghia.
			}
			$resolved = self::classify_menu_href( $href, $self_page_key, $html_rel_path );
			if ( ! $resolved ) {
				continue;
			}
			$sig = $resolved['link_type'] . '|' . $resolved['target'] . '|' . $label;
			if ( isset( $seen[ $sig ] ) ) {
				continue; // logo cung tro ve "/" thuong nam TRONG cung 1 <nav>/wrapper voi menu — tranh nhan trung.
			}
			$seen[ $sig ] = true;
			$seq++;
			$items[] = array(
				'source_key' => 'menu-' . $seq,
				'label'      => $label,
				'link_type'  => $resolved['link_type'],
				'target'     => $resolved['target'],
			);
		}
		return $items;
	}

	/**
	 * Phan loai 1 href tho thanh link_type/target hop le voi Manifest_Validator::check_menu_items():
	 *  - "#..."  hoac "index.html#..." (tro ve chinh trang)  -> anchor, target = phan sau dau #.
	 *  - "", "#", "/", "index.html", "./" (tro ve chinh trang, khong anchor) -> page, target = self_page_key.
	 *  - http(s)://, //, mailto:, tel:                        -> external, target = href nguyen ban.
	 *  - duong dan noi bo khac (vd "about.html" — trang ma engine nay KHONG import vi chi import
	 *    dung 1 trang/lan) -> van giu lai duoi dang external voi href nguyen ban, thay vi bo hang muc
	 *    (giu duoc nhan + cau truc menu, chap nhan link co the khong dan toi dau thay vi mat han).
	 *
	 * @return array{link_type:string,target:string}|null null = link khong nen dua vao menu (rong/JS placeholder).
	 */
	private static function classify_menu_href( $href, $self_page_key, $html_rel_path ) {
		if ( $href === '#' || stripos( $href, 'javascript:' ) === 0 ) {
			return null;
		}
		if ( $href[0] === '#' ) {
			return array( 'link_type' => 'anchor', 'target' => ltrim( $href, '#' ) );
		}
		if ( preg_match( '#^(https?:)?//#i', $href ) || preg_match( '#^(mailto:|tel:)#i', $href ) ) {
			return array( 'link_type' => 'external', 'target' => $href );
		}

		$hash_pos    = strpos( $href, '#' );
		$path_part   = $hash_pos !== false ? substr( $href, 0, $hash_pos ) : $href;
		$anchor_part = $hash_pos !== false ? substr( $href, $hash_pos + 1 ) : '';

		$self_names = array( '', '/', 'index.html', 'index.htm', strtolower( $html_rel_path ) );
		$normalized = strtolower( ltrim( $path_part, './' ) );
		if ( in_array( $normalized, $self_names, true ) ) {
			if ( $anchor_part !== '' ) {
				return array( 'link_type' => 'anchor', 'target' => $anchor_part );
			}
			return array( 'link_type' => 'page', 'target' => $self_page_key );
		}

		return array( 'link_type' => 'external', 'target' => $href );
	}

	// ---- Cac helper DOM dung chung ----

	private static function direct_element_children( \DOMElement $node ) {
		$out = array();
		foreach ( $node->childNodes as $c ) {
			if ( $c instanceof \DOMElement ) {
				$out[] = $c;
			}
		}
		return $out;
	}

	private static function descendants_by_tag( \DOMElement $node, $tag ) {
		$out = array();
		foreach ( $node->getElementsByTagName( $tag ) as $el ) {
			$out[] = $el;
		}
		return $out;
	}

	private static function first_descendant_tag( \DOMElement $node, $tag, \DOMElement $exclude = null ) {
		foreach ( $node->getElementsByTagName( $tag ) as $el ) {
			if ( $exclude && $el === $exclude ) {
				continue;
			}
			return $el;
		}
		return null;
	}

	private static function has_descendant_tag( \DOMElement $node, $tag, $limit_depth = null ) {
		return (bool) self::first_descendant_tag( $node, $tag );
	}

	private static function has_heading( \DOMElement $node ) {
		foreach ( array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ) as $h ) {
			if ( self::first_descendant_tag( $node, $h ) ) {
				return true;
			}
		}
		return false;
	}

	private static function first_heading_or_strong( \DOMElement $node, \DOMElement $exclude = null ) {
		foreach ( array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'strong', 'b' ) as $tag ) {
			$el = self::first_descendant_tag( $node, $tag, $exclude );
			if ( $el && trim( $el->textContent ) !== '' ) {
				return $el;
			}
		}
		return null;
	}

	private static function first_form( \DOMElement $node ) {
		return self::first_descendant_tag( $node, 'form' );
	}

	private static function count_visible_fields( \DOMElement $form ) {
		$count = 0;
		foreach ( self::descendants_by_tag( $form, 'input' ) as $input ) {
			$type = strtolower( $input->getAttribute( 'type' ) ?: 'text' );
			if ( ! in_array( $type, array( 'hidden', 'submit', 'button' ), true ) ) {
				$count++;
			}
		}
		$count += count( self::descendants_by_tag( $form, 'textarea' ) );
		$count += count( self::descendants_by_tag( $form, 'select' ) );
		return $count;
	}

	private static function has_email_input( \DOMElement $form ) {
		foreach ( self::descendants_by_tag( $form, 'input' ) as $input ) {
			$type = strtolower( $input->getAttribute( 'type' ) ?: '' );
			$name = strtolower( $input->getAttribute( 'name' ) ?: '' );
			if ( $type === 'email' || strpos( $name, 'email' ) !== false ) {
				return true;
			}
		}
		return false;
	}

	private static function class_id_matches( \DOMElement $el, $pattern ) {
		$haystack = $el->getAttribute( 'class' ) . ' ' . $el->getAttribute( 'id' );
		return (bool) preg_match( $pattern, $haystack );
	}

	private static function class_id_heading_matches( \DOMElement $el, $pattern ) {
		if ( self::class_id_matches( $el, $pattern ) ) {
			return true;
		}
		foreach ( array( 'h1', 'h2', 'h3', 'h4' ) as $h ) {
			$heading = self::first_descendant_tag( $el, $h );
			if ( $heading && preg_match( $pattern, $heading->textContent ) ) {
				return true;
			}
		}
		return false;
	}
}
