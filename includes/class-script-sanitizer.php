<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Go JavaScript ra khoi HTML nguoi dung tai len, TRUOC khi no duoc bien dich thanh trang chay that.
 *
 * VI SAO PHAI CO (ly do chinh, khong phai "cho chac"):
 * WordPress.org Plugin Developer FAQ ghi ro:
 *   "We do not accept new plugins that allow arbitrary code insertion or execution. Examples include
 *    PHP or JavaScript editors, file managers, and AI tools that generate code intended to be
 *    executed on the site."
 * va ngay sau do la cua thoat cua chung ta:
 *   "HTML output is permitted, provided it is properly escaped and handled securely."
 * Truoc ban nay, plugin giu NGUYEN <script> inline, on*=, javascript:, va ca <script src> tro CDN
 * ngoai — ve mat chuc nang no dung la "trinh chen JavaScript tuy y vao front-end". Do la ly do
 * de bi tu choi nhat, khong phai chuyen plugin sinh file .php (cai do co tien le da duoc duyet).
 *
 * NGOAI .ORG, day con la lo bao mat that: file HTML mua tren marketplace hoac khach gui toi co the
 * mang theo script doc; trang deploy chay o CHINH origin cua site, va con duoc nhung vao wp-admin
 * (thumbnail, xem truoc, Live Canvas).
 *
 * QUAN TRONG — day KHONG phai bo loc duy nhat can co:
 * file .js RIENG nam trong .zip di duong HOAN TOAN KHAC (manifest.assets.js ->
 * Front_Renderer::enqueue_page_assets() -> wp_enqueue_script). Loc DOM ma quen duong do thi
 * JavaScript van chay binh thuong. Xem Html_Import_Engine noi goi ca 2 ham cua class nay.
 */
class Script_Sanitizer {

	/**
	 * Cac thuoc tinh URL co the mang "javascript:" — kiem theo ten thuoc tinh, khong doan theo the.
	 */
	const URL_ATTRS = array( 'href', 'src', 'action', 'formaction', 'xlink:href', 'data', 'poster' );

	/**
	 * Go moi thu chay duoc JavaScript khoi cay DOM.
	 *
	 * @param \DOMDocument $dom
	 * @return array{scripts:int, handlers:int, js_urls:int, iframes:int} So luong tung loai da go —
	 *         de man Import bao cho nguoi dung biet CHINH XAC da bo di bao nhieu, thay vi im lang.
	 */
	public static function strip( \DOMDocument $dom ) {
		$report = array( 'scripts' => 0, 'handlers' => 0, 'js_urls' => 0, 'iframes' => 0, 'styles' => 0, 'stylesheets' => 0 );
		$xpath  = new \DOMXPath( $dom );

		// 1) Moi the <script> — ca inline lan src (ke ca src tro CDN ngoai).
		//    iterator_to_array: NodeList cua DOMXPath la "live", xoa trong luc duyet se nhay index.
		foreach ( iterator_to_array( $xpath->query( '//script' ) ) as $node ) {
			if ( $node->parentNode ) {
				$node->parentNode->removeChild( $node );
				$report['scripts']++;
			}
		}

		// 2) Moi thuoc tinh bat su kien: onclick, onerror, onload, onmouseover... Bat theo TIEN TO
		//    "on" thay vi liet ke danh sach — danh sach den khong bao gio du (HTML co hang tram
		//    handler, va trinh duyet con them cai moi).
		foreach ( iterator_to_array( $xpath->query( '//@*[starts-with(translate(name(), "ON", "on"), "on")]' ) ) as $attr ) {
			if ( $attr->ownerElement ) {
				$attr->ownerElement->removeAttribute( $attr->nodeName );
				$report['handlers']++;
			}
		}

		// 3) URL dang "javascript:" trong href/src/action/... — vd <a href="javascript:alert(1)">.
		//    So sanh sau khi bo khoang trang VA cac ky tu dieu khien: "java\tscript:" va
		//    "java&#9;script:" deu chay duoc tren trinh duyet, nen chi trim() thi bi qua mat.
		foreach ( self::URL_ATTRS as $attr_name ) {
			$q = '//@*[translate(name(), "ABCDEFGHIJKLMNOPQRSTUVWXYZ", "abcdefghijklmnopqrstuvwxyz") = ' . self::xpath_literal( $attr_name ) . ']';
			foreach ( iterator_to_array( $xpath->query( $q ) ) as $attr ) {
				if ( ! $attr->ownerElement ) {
					continue;
				}
				$value = preg_replace( '/[\s\x00-\x20]+/', '', (string) $attr->nodeValue );
				$value = strtolower( html_entity_decode( $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
				if ( strpos( $value, 'javascript:' ) === 0 || strpos( $value, 'vbscript:' ) === 0 ) {
					// Dat lai thanh "#" chu khong xoa han thuoc tinh: <a> mat href se doi hanh vi
					// hien thi/CSS (:link) va lam vo bo cuc, trong khi "#" giu nguyen dien mao.
					$attr->ownerElement->setAttribute( $attr->nodeName, '#' );
					$report['js_urls']++;
				}
			}
		}

		// 4) <iframe>/<object>/<embed>: nhung 1 tai lieu KHAC vao trang — tai lieu do tu chay
		//    JavaScript cua no, ngoai tam moi bo loc o tren. Go luon de khong de mot cua sau.
		foreach ( iterator_to_array( $xpath->query( '//iframe | //object | //embed' ) ) as $node ) {
			if ( $node->parentNode ) {
				$node->parentNode->removeChild( $node );
				$report['iframes']++;
			}
		}

		// 5) Go toan bo the <style>, <base> va <link> nap stylesheet/preload (WordPress.org cam xu ly/luu
		//    custom CSS tu file tai len — custom CSS dung trinh Customize/Editor co san cua WordPress).
		foreach ( iterator_to_array( $xpath->query( '//style' ) ) as $node ) {
			if ( $node->parentNode ) {
				$node->parentNode->removeChild( $node );
				$report['styles']++;
			}
		}
		foreach ( iterator_to_array( $xpath->query( '//base' ) ) as $node ) {
			if ( $node->parentNode ) {
				$node->parentNode->removeChild( $node );
			}
		}
		foreach ( iterator_to_array( $xpath->query( '//link[@href]' ) ) as $link ) {
			$rel = strtolower( (string) $link->getAttribute( 'rel' ) );
			if ( preg_match( '/\b(stylesheet|preload|prefetch|modulepreload|prerender|import)\b/', $rel ) ) {
				if ( $link->parentNode ) {
					$link->parentNode->removeChild( $link );
					$report['stylesheets']++;
				}
			}
		}

		return $report;
	}

	/**
	 * Bo cac file .js va .css RIENG khoi danh sach asset cua manifest.
	 *
	 * @return array{assets:array, removed:int, removed_css:int}
	 */
	public static function strip_js_assets( array $assets ) {
		$removed       = isset( $assets['js'] ) ? count( (array) $assets['js'] ) : 0;
		$removed_css   = isset( $assets['css'] ) ? count( (array) $assets['css'] ) : 0;
		$assets['js']  = array();
		$assets['css'] = array();
		return array( 'assets' => $assets, 'removed' => $removed, 'removed_css' => $removed_css );
	}

	/**
	 * Go script khoi 1 doan HTML dang CHUOI THO (khong phai DOMDocument co san) — dung cho noi dung
	 * luu thang vao post_content (vd noi dung nhap tay), khac Html_Import_Engine/
	 * Source_Editor la da co san $dom dang bien dich.
	 *
	 * Html_Utils::load() nap $html VOI LIBXML_HTML_NOIMPLIED|LIBXML_HTML_NODEFDTD nen KHONG tu boc
	 * them <html><body> quanh doan — $dom->childNodes chinh la cac node goc cua doan da nhap, serialize
	 * lai dung cach nay se ra dung lai doan tuong duong (tru phan script vua bi go).
	 *
	 * @param string $html
	 * @return string
	 */
	public static function strip_fragment_string( $html ) {
		$dom = Html_Utils::load( (string) $html );
		if ( ! $dom ) {
			return '';
		}
		self::strip( $dom );
		$out = '';
		foreach ( $dom->childNodes as $child ) {
			$out .= $dom->saveHTML( $child );
		}
		return trim( $out );
	}

	/** Chuoi literal an toan cho bieu thuc XPath (XPath 1.0 khong co ky tu thoat). */
	private static function xpath_literal( $value ) {
		if ( strpos( $value, "'" ) === false ) {
			return "'" . $value . "'";
		}
		return 'concat(' . implode( ", \"'\", ", array_map( static function ( $p ) {
			return "'" . $p . "'";
		}, explode( "'", $value ) ) ) . ')';
	}
}
