<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tu dong danh dau data-wpds-field len HTML THUAN (khong ai gan tay data-wpds-field truoc) — vay
 * cho luong "Import HTML" (duy nhat con lai) co field de sua qua Meta_Boxes, thay vi luon
 * editable_fields=[] nhu truoc gio. Chi lam DUNG 1 viec: quyet dinh phan tu nao la "1 khoi noi
 * dung", gan data-wpds-field len no, tra ve mo ta field DUNG dinh dang Render_Compiler::slice_section()
 * da nhan tu truoc — KHONG dung toi/sua gi logic cat-field/marker da duoc hardening qua nhieu vong
 * review trong du an nay, chi cung cap THEM du lieu dau vao cho no.
 *
 * Duyet cay theo kieu DFS tien-thu-tu (parent truoc, con sau) va DUNG NGAY khi 1 phan tu duoc
 * "nhan" thanh field — KHONG duyet tiep vao con cua no. Day la quy tac AN TOAN BAT BUOC, khong
 * phai toi uu: field type=text/richtext chup nguyen innerHTML cua no lam seed (qua
 * extract_field_value()) — neu 1 phan tu con BEN TRONG cung bi danh dau field rieng, marker cua
 * field con se nam LOT VAO GIUA chuoi var_export() cua field cha, gay loi cu phap PHP that su khi
 * buoc thay marker chay sau do (dung LOP BUG CRITICAL da gap va sua nhieu lan cho rewrite_relative_asset_urls() —
 * xem class-render-compiler.php). Danh dau tu ngoai vao trong, dung lai o cha, tranh tan goc kha nang nay.
 */
class Block_Detector {

	/** Gioi han so field/section — trang qua nhieu khoi (vd list san pham dai) se dung lai o day thay vi sinh hang tram field kho dung. */
	const MAX_FIELDS = 80;

	/** Khong bao gio duyet vao ben trong cac the nay — khong phai noi dung hien thi/van ban. */
	const SKIP_TAGS = array( 'script', 'style', 'svg', 'noscript', 'template' );

	const HEADING_TAGS = array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' );

	/**
	 * @param \DOMElement $scope Goc cua section can quet (vd wrapper data-wpds-section="main").
	 * @return array Danh sach { field_key, type, label } — DUNG dinh dang editable_fields ma
	 *               Render_Compiler::slice_section() da doc tu truoc gio.
	 */
	public static function detect( \DOMElement $scope ) {
		$fields = array();
		$seq    = 0;
		self::walk( $scope, $fields, $seq );
		return $fields;
	}

	private static function walk( \DOMNode $node, array &$fields, &$seq ) {
		foreach ( iterator_to_array( $node->childNodes ) as $child ) {
			if ( count( $fields ) >= self::MAX_FIELDS ) {
				return;
			}
			if ( ! ( $child instanceof \DOMElement ) ) {
				continue;
			}
			$tag = strtolower( $child->tagName );
			if ( in_array( $tag, self::SKIP_TAGS, true ) ) {
				continue;
			}
			if ( $child->hasAttribute( 'data-wpds-field' ) ) {
				// Da duoc danh dau tu truoc (tay/AI) — khong dung toi, va KHONG duyet sau vao
				// trong (cung ly do an toan nhu khi CHINH auto-detect vua nhan 1 field).
				continue;
			}

			$claimed = self::maybe_claim( $child, $tag, $fields, $seq );
			if ( ! $claimed ) {
				self::walk( $child, $fields, $seq );
			}
		}
	}

	/** @return bool True neu $el vua duoc nhan thanh 1 field (va vi vay KHONG duoc duyet sau vao con no nua). */
	private static function maybe_claim( \DOMElement $el, $tag, array &$fields, &$seq ) {
		if ( $tag === 'img' ) {
			$src = trim( $el->getAttribute( 'src' ) );
			if ( $src === '' ) {
				return false;
			}
			$alt = trim( $el->getAttribute( 'alt' ) );
			self::claim( $el, 'image', self::label_for( $tag, $alt !== '' ? $alt : 'Ảnh' ), $fields, $seq );
			return true;
		}

		if ( in_array( $tag, self::HEADING_TAGS, true ) || $tag === 'p' ) {
			$text = trim( $el->textContent );
			if ( $text === '' ) {
				return false; // rong (vd chi chua 1 <br> hoac khoang trang) — khong co gi de sua, bo qua nhung van duyet sau phong khi co con dang chu y (hiem voi h/p nhung van an toan).
			}
			self::claim( $el, self::has_element_child( $el ) ? 'richtext' : 'text', self::label_for( $tag, $text ), $fields, $seq );
			return true;
		}

		if ( $tag === 'a' || $tag === 'button' ) {
			$text = trim( $el->textContent );
			// Rong (vd nut/link chi boc 1 <img>, chua toi luot xu ly rieng) hoac qua dai (nhieu
			// kha nang la 1 khoi lon boc ngoai — vd ca 1 "card" san pham boc trong <a>, khong
			// phai 1 nut/link don gian) — de lai, KHONG nhan, cho phep duyet sau vao trong tim
			// cac khoi nho hon (tieu de/anh/doan van) that su dang can sua rieng.
			if ( $text === '' || mb_strlen( $text ) > 60 ) {
				return false;
			}
			// CO CHUA ANH thi cung KHONG nhan, du chu ngan. Nhan ca cum lam 1 field richtext se
			// nuot mat cai <img> ben trong: bridge lay closest('[data-wpds-field]') nen bam vao
			// anh chi ra the <a>, panel mo o soan CHU chu khong mo Thu vien Media — khong con
			// duong nao thay anh do tu giao dien. Bo qua o day de walk() di tiep xuong, <img> tu
			// thanh 1 field type=image dung nghia.
			// (Danh doi da biet: chu ben trong nut do — vd "Đặt hàng qua Zalo" kem icon — mat
			// quyen sua rieng. Doi lai anh sua duoc, va URL anh duoc viet lai dung thay vi ket
			// duong dan tuong doi 404 nhu bug da gap o trang Avocado.)
			if ( $el->getElementsByTagName( 'img' )->length > 0 ) {
				return false;
			}
			self::claim( $el, self::has_element_child( $el ) ? 'richtext' : 'text', self::label_for( $tag, $text ), $fields, $seq );
			return true;
		}

		return false;
	}

	/**
	 * True neu co BAT KY the con nao (khong tinh text node/khoang trang) — quyet dinh type=text
	 * (esc_html luc render, AN TOAN CHI khi seed la van ban thuan, khong the HTML nao) hay
	 * type=richtext (wp_kses_post luc render, GIU LAI duoc the inline nhu <b>/<a>/<br>/<img> ben
	 * trong) — dung esc_html tren 1 gia tri con nguyen the HTML se lam HIEN THI THANH CHU (vd
	 * "<b>" xuat hien tren man hinh) thay vi in dam that su, day la ly do PHAI phan biet 2 type nay
	 * chinh xac, khong duoc mac dinh ca loat ve 'text'.
	 */
	private static function has_element_child( \DOMElement $el ) {
		foreach ( $el->childNodes as $c ) {
			if ( $c instanceof \DOMElement ) {
				return true;
			}
		}
		return false;
	}

	private static function claim( \DOMElement $el, $type, $label, array &$fields, &$seq ) {
		$field_key = 'auto_' . $seq;
		$seq++;
		$el->setAttribute( 'data-wpds-field', $field_key );
		$fields[] = array(
			'field_key' => $field_key,
			'type'      => $type,
			'label'     => $label,
		);
	}

	/** Nhan dang duoc field nao la field nao trong form sua (Meta_Boxes) ma khong can mo trang that — vd 'H1: "Vivian Crochet — Thú Bông Len..."'. */
	private static function label_for( $tag, $text ) {
		$snippet = trim( preg_replace( '/\s+/u', ' ', (string) $text ) );
		if ( mb_strlen( $snippet ) > 40 ) {
			$snippet = mb_substr( $snippet, 0, 40 ) . '…';
		}
		$prefix = strtoupper( $tag );
		return $snippet !== '' ? $prefix . ': "' . $snippet . '"' : $prefix;
	}
}
