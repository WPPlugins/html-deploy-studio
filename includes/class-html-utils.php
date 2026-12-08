<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Helper dung chung cho moi noi can doc/cat HTML bang DOMDocument (Manifest_Validator VA
 * Render_Compiler) — gom o day vi day la nguon loi PHP-DOMDocument pho bien nhat va de sai
 * lai o ca 2 noi neu khong dung chung 1 ham:
 *
 *  1) DOMDocument::loadHTML() mac dinh doan encoding la Latin-1 (ISO-8859-1), lam vo tieng Viet
 *     co dau (va bat ky UTF-8 nhieu byte nao) neu khong ep encoding truoc khi load.
 *  2) HTML do AI sinh thuong khong hoan toan hop le (thieu dong tag, id trung...) — phai bat
 *     loi bang libxml_use_internal_errors(true) thay vi de PHP warning tran ra man hinh admin.
 *  3) Khi cat 1 doan HTML con ra (vd 1 section) va lai xuat bang saveHTML($node), neu KHONG dung
 *     LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD luc load, DOMDocument se tu boc them
 *     <html><body>...</body></html> quanh moi doan, sai hoan toan khi ghep vao template-part.
 */
class Html_Utils {

	/**
	 * @param string $html Noi dung HTML tho (UTF-8).
	 * @return \DOMDocument|null Null neu chuoi rong.
	 */
	public static function load( $html ) {
		$html = trim( (string) $html );
		if ( $html === '' || ! class_exists( '\DOMDocument' ) ) {
			return null;
		}

		$prev = libxml_use_internal_errors( true );

		$dom = new \DOMDocument( '1.0', 'UTF-8' );
		$dom->loadHTML(
			'<?xml encoding="UTF-8">' . $html,
			LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
		);

		libxml_clear_errors();
		libxml_use_internal_errors( $prev );

		self::strip_processing_instructions( $dom );

		return $dom;
	}

	/**
	 * Xoa DE QUY moi processing-instruction (`<?...? >`) khoi cay DOM.
	 *
	 * Ly do: noi dung nay se duoc saveHTML() roi ghi thang vao 1 file .php ma may chu CHAY. Mot PI
	 * con sot lai co the tro thanh ma thuc thi — dac biet khi `short_open_tag` bat, luc do ca
	 * `<?xml ... ? >` cung mo the PHP.
	 *
	 * DAY LA LOP PHONG THU THU HAI, KHONG PHAI LOP CHINH. Lop chinh la buoc quet byte tho o
	 * Html_Import_Engine (tu choi ca file neu thay `<?php`) — vi PI chi bat duoc ma PHP nam o vi tri
	 * ma trinh phan tich HTML coi la PI; `<?php ? >` dat trong <script>, <style> hay <!-- --> thi
	 * KHONG phai PI, no la text/comment, va se song sot qua ham nay. Da kiem chung bang sandbox.
	 * Dung bao gio coi ham nay la du.
	 */
	private static function strip_processing_instructions( \DOMDocument $dom ) {
		$xpath = new \DOMXPath( $dom );
		// iterator_to_array: NodeList cua DOMXPath la "live", xoa node trong luc duyet se nhay index.
		foreach ( iterator_to_array( $xpath->query( '//processing-instruction()' ) ) as $pi ) {
			if ( $pi->parentNode ) {
				$pi->parentNode->removeChild( $pi );
			}
		}
	}

	/**
	 * Xuat lai 1 node (va con cua no) thanh chuoi HTML — dung DOMDocument rong lam "may in"
	 * de tranh dinh ca doc <html><body> boc quanh (dung Html_Utils::load() de tao $node truoc).
	 */
	public static function save_node( \DOMNode $node ) {
		return $node->ownerDocument->saveHTML( $node );
	}

	/**
	 * Tim 1 phan tu theo thuoc tinh data-* trong 1 DOMDocument (hoac trong pham vi 1 $context node).
	 */
	public static function find_by_attr( \DOMDocument $dom, $attr, $value, \DOMNode $context = null ) {
		$xpath = new \DOMXPath( $dom );
		$query = './/*[@' . $attr . '="' . $value . '"]';
		if ( $context ) {
			return $xpath->query( $query, $context )->item( 0 );
		}
		return $xpath->query( '/' . ltrim( $query, '.' ) )->item( 0 );
	}

	/**
	 * Tim TAT CA phan tu theo thuoc tinh data-* trong pham vi 1 context node.
	 */
	public static function find_all_by_attr( \DOMNode $context, $attr ) {
		$xpath = new \DOMXPath( $context->ownerDocument );
		return $xpath->query( './/*[@' . $attr . ']', $context );
	}
}
