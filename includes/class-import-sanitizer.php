<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** In-memory validation at the upload persistence boundary. */
class Import_Sanitizer {
	const MAX_MARKUP_BYTES = 5242880;

	public static function has_php( $bytes ) {
		// Reject short tags too; XML declarations are the only permitted processing instruction.
		$bytes = preg_replace( '/\A(?:\xEF\xBB\xBF)?\s*<\?xml\s+version\s*=\s*(["\x27])1\.[01]\1(?:\s+encoding\s*=\s*(["\x27])[a-z0-9._-]+\2)?(?:\s+standalone\s*=\s*(["\x27])(?:yes|no)\3)?\s*\?>/i', '', $bytes );
		return (bool) preg_match( '/<\?|<%|\x3cscript\b[^>]*\blanguage\s*=\s*["\x27]?php\b/i', $bytes );
	}

	/** @return array{content:string,report:array}|\WP_Error */
	public static function markup( $raw, $ext ) {
		if ( strlen( $raw ) > self::MAX_MARKUP_BYTES || trim( $raw ) === '' || self::has_php( $raw ) ) {
			return new \WP_Error( 'unsafe_import', 'Nội dung rỗng, vượt 5MB hoặc chứa mã PHP — từ chối trước khi ghi file.' );
		}
		if ( ! class_exists( '\DOMDocument' ) ) {
			return new \WP_Error( 'missing_dom', 'Import HTML/SVG cần PHP DOM.' );
		}
		if ( $ext === 'svg' ) {
			// No DTD/entities, network resolution or entity substitution, even for local resources.
			if ( preg_match( '/<!DOCTYPE|<!ENTITY/i', $raw ) ) {
				return new \WP_Error( 'unsafe_svg', 'SVG chứa DTD/entity không được phép.' );
			}
			$prev = libxml_use_internal_errors( true );
			$dom = new \DOMDocument();
			$ok = $dom->loadXML( $raw, LIBXML_NONET );
			libxml_clear_errors();
			libxml_use_internal_errors( $prev );
			if ( ! $ok || ! $dom->documentElement || $dom->documentElement->localName !== 'svg' || $dom->documentElement->namespaceURI !== 'http://www.w3.org/2000/svg' ) {
				return new \WP_Error( 'invalid_svg', 'SVG không hợp lệ.' );
			}
			$allowed = Html_Allowlist::svg_tags();
			$removed = 0;
			$xpath = new \DOMXPath( $dom );
			foreach ( iterator_to_array( $xpath->query( '//*' ) ) as $node ) {
				$tag = strtolower( $node->localName );
				if ( ! isset( $allowed[ $tag ] ) || $node->namespaceURI !== 'http://www.w3.org/2000/svg' ) {
					if ( $node->parentNode ) {
						$node->parentNode->removeChild( $node );
						$removed++;
					}
					continue;
				}
				foreach ( iterator_to_array( $node->attributes ) as $attr ) {
					$name = strtolower( $attr->nodeName );
					$value = strtolower( preg_replace( '/[\s\x00-\x20]+/', '', html_entity_decode( $attr->value, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
					$bad = ! isset( $allowed[ $tag ][ $name ] ) || $name === 'style' || strpos( $name, 'on' ) === 0;
					if ( in_array( $name, array( 'href', 'xlink:href', 'src' ), true ) && $value !== '' && $value[0] !== '#' ) {
						$bad = true; // Standalone SVG references must stay inside the document.
					}
					if ( preg_match( '/(?:url\s*\(|javascript:|data:|vbscript:)/i', $value ) && ! preg_match( '/^url\(#[a-z0-9_-]+\)$/i', $value ) ) {
						$bad = true;
					}
					if ( $bad ) {
						$node->removeAttributeNode( $attr );
						$removed++;
					}
				}
			}
			$out = $dom->saveXML( $dom->documentElement );
			$report = array( 'svg_removed' => $removed );
		} else {
			$dom = Html_Utils::load( $raw );
			if ( ! $dom ) {
				return new \WP_Error( 'invalid_html', 'Không parse được HTML.' );
			}
			$report = Script_Sanitizer::strip( $dom );
			// Preserve document structure/title for the subsequent manifest builder. KSES also
			// removes SVG animation/foreignObject and unsafe URL/inline CSS attributes.
			$tags = Html_Allowlist::tags();
			$tags['html'] = array( 'lang' => true, 'dir' => true );
			$tags['head'] = array();
			$tags['body'] = array_fill_keys( Html_Allowlist::GLOBAL_ATTRS, true );
			$tags['title'] = array();
			$tags['meta'] = array( 'charset' => true, 'name' => true, 'content' => true );
			$serialized = $dom->saveHTML();
			$out = wp_kses( $serialized, $tags, wp_allowed_protocols() );
			if ( $out !== $serialized ) {
				$report['markup'] = 1; // Other unsupported markup/attributes were filtered by KSES.
			}
		}
		if ( ! is_string( $out ) || self::has_php( $out ) ) {
			return new \WP_Error( 'invalid_markup', 'Không thể lưu markup an toàn.' );
		}
		return array( 'content' => $out, 'report' => $report );
	}
}
