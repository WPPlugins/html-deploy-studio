<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Resolve imported document links at output time, without modifying edited fields or recipes. */
class Page_Link_Resolver {
	/** Request-local only: permalink/front-page changes take effect on the next request. */
	private static $contexts = array();

	public static function reset_cache() {
		self::$contexts = array();
	}

	/** Original paths are case-sensitive; decode once and collapse dot segments, never basenames. */
	public static function normalize_path( $path ) {
		$path = rawurldecode( (string) $path );
		if ( preg_match( '/[\x00-\x1f\\\\]/', $path ) ) {
			return '';
		}
		$out = array();
		foreach ( explode( '/', $path ) as $segment ) {
			if ( '' === $segment || '.' === $segment ) {
				continue;
			}
			if ( '..' === $segment ) {
				if ( ! $out ) {
					return '';
				}
				array_pop( $out );
			} else {
				$out[] = $segment;
			}
		}
		return implode( '/', $out );
	}

	/** Manifest membership is authoritative even before legacy pages have a project ID. */
	private static function context( $post_id ) {
		$post_id = (int) $post_id;
		if ( array_key_exists( $post_id, self::$contexts ) ) {
			return self::$contexts[ $post_id ];
		}
		if ( count( self::$contexts ) >= 32 ) {
			self::$contexts = array();
		}
		self::$contexts[ $post_id ] = null;
		$key = (string) get_post_meta( $post_id, '_wpds_page_key', true );
		$row = DB::get( (int) get_post_meta( $post_id, '_wpds_deploy_id', true ) );
		$manifest = $row && isset( $row->manifest_json ) ? json_decode( $row->manifest_json, true ) : null;
		if ( ! $key || ! is_array( $manifest ) || empty( $manifest['pages'] ) || count( $manifest['pages'] ) > 1000 ) {
			return null;
		}
		$paths = array();
		$source = '';
		foreach ( $manifest['pages'] as $page ) {
			if ( empty( $page['source_key'] ) || empty( $page['html_file'] ) ) {
				continue;
			}
			$path = self::normalize_path( $page['html_file'] );
			if ( ! $path ) {
				continue;
			}
			$paths[ (string) $page['source_key'] ] = $path;
			if ( $key === (string) $page['source_key'] ) {
				$source = $path;
			}
		}
		if ( ! $source ) {
			return null;
		}
		$project = (string) get_post_meta( $post_id, '_wpds_project_id', true );
		$posts = get_posts( array(
			'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => 1001,
			'meta_query' => array( array( 'key' => '_wpds_page_key', 'value' => array_keys( $paths ), 'compare' => 'IN' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Exact imported keys only; capped at 1000 keys/1001 rows and cached per rendered source for this request.
			'no_found_rows' => true, 'update_post_term_cache' => false,
		) );
		if ( count( $posts ) > 1000 ) {
			return null;
		}
		$map = array();
		foreach ( $posts as $target ) {
			if ( $project !== (string) get_post_meta( $target->ID, '_wpds_project_id', true ) ) {
				continue;
			}
			$target_key = (string) get_post_meta( $target->ID, '_wpds_page_key', true );
			if ( ! isset( $paths[ $target_key ] ) ) {
				continue;
			}
			$path = $paths[ $target_key ];
			// Ambiguous duplicate paths fail closed rather than selecting an arbitrary page.
			$map[ $path ] = array_key_exists( $path, $map ) ? false : get_permalink( $target->ID );
		}
		self::$contexts[ $post_id ] = array( 'source' => $source, 'map' => $map );
		return self::$contexts[ $post_id ];
	}

	/** Pure URL resolver. Absolute URLs (including malformed legacy http://file.html) stay external. */
	public static function resolve( $url, $source, array $map ) {
		$url = (string) $url;
		if ( '' === $url || '#' === $url[0] || '?' === $url[0] || preg_match( '~^(?:[a-z][a-z0-9+.-]*:|//)~i', $url ) ) {
			return $url;
		}
		if ( ! preg_match( '~^([^?#]*)(\?[^#]*)?(#.*)?$~s', $url, $m ) ) {
			return $url;
		}
		$path = $m[1];
		if ( '/' === substr( $path, 0, 1 ) ) {
			// Root-relative source links can include the WordPress home subdirectory.
			$home_path = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
			if ( '/' !== $home_path && '' !== $home_path && strpos( $path, $home_path ) === 0 ) {
				$path = substr( $path, strlen( $home_path ) );
			}
		} else {
			$dir = dirname( $source );
			$path = ( '.' === $dir ? '' : $dir . '/' ) . $path;
		}
		$path = self::normalize_path( $path );
		if ( ! preg_match( '/\.html?$/i', $path ) || empty( $map[ $path ] ) ) {
			return $url;
		}
		$target = $map[ $path ];
		$query = isset( $m[2] ) ? substr( $m[2], 1 ) : '';
		// Preserve page_id (plain permalinks); append source query parameters without overwriting it.
		if ( '' !== $query ) {
			if ( false !== strpos( $target, '?' ) ) {
				$kept = array();
				foreach ( explode( '&', $query ) as $parameter ) {
					$parsed_parameter = array();
					parse_str( $parameter, $parsed_parameter );
					// Match PHP's decoded key rules, including %70age_id and page_id[].
					if ( ! array_key_exists( 'page_id', $parsed_parameter ) ) {
						$kept[] = $parameter;
					}
				}
				$query = trim( implode( '&', $kept ), '&' );
			}
			if ( '' !== $query ) {
				$target .= ( false === strpos( $target, '?' ) ? '?' : '&' ) . $query;
			}
		}
		return $target . ( isset( $m[3] ) ? $m[3] : '' );
	}

	/** Run after field/repeater/shortcode substitution, before the existing final KSES pass. */
	public static function rewrite_html( $html, $post_id ) {
		$ctx = self::context( $post_id );
		if ( ! $ctx ) {
			return $html;
		}
		if ( ! class_exists( '\WP_HTML_Tag_Processor' ) ) {
			return self::rewrite_dom( $html, $ctx );
		}
		$processor = new \WP_HTML_Tag_Processor( $html );
		while ( $processor->next_tag( array( 'tag_name' => 'A' ) ) ) {
			if ( null !== $processor->get_attribute( 'download' ) ) {
				continue;
			}
			$href = $processor->get_attribute( 'href' );
			if ( ! is_string( $href ) ) {
				continue;
			}
			$resolved = self::resolve( $href, $ctx['source'], $ctx['map'] );
			if ( $resolved !== $href ) {
				$processor->set_attribute( 'href', esc_url_raw( $resolved ) );
			}
		}
		return $processor->get_updated_html();
	}

	/** WordPress 6.0/6.1 fallback (HTML Tag Processor was introduced in 6.2). */
	private static function rewrite_dom( $html, array $ctx ) {
		$dom = Html_Utils::load( '<div>' . $html . '</div>' );
		if ( ! $dom || ! $dom->documentElement ) {
			return $html;
		}
		$changed = false;
		foreach ( $dom->getElementsByTagName( 'a' ) as $anchor ) {
			if ( ! $anchor->hasAttribute( 'href' ) || $anchor->hasAttribute( 'download' ) ) {
				continue;
			}
			$href = $anchor->getAttribute( 'href' );
			$resolved = self::resolve( $href, $ctx['source'], $ctx['map'] );
			if ( $resolved !== $href ) {
				$anchor->setAttribute( 'href', esc_url_raw( $resolved ) );
				$changed = true;
			}
		}
		if ( ! $changed ) {
			return $html;
		}
		$out = '';
		foreach ( $dom->documentElement->childNodes as $node ) {
			$out .= $dom->saveHTML( $node );
		}
		return $out;
	}

	/** Escape using core URL rules without core's automatic http:// prefix for document paths. */
	public static function escape_url( $url, $context = 'display' ) {
		$url = trim( (string) $url );
		$decoded = html_entity_decode( $url, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$decoded_path = preg_split( '/[?#]/', $decoded, 2 )[0];
		if ( ! preg_match( '/[\\\\\x00-\x1f:]/', $decoded_path ) && ! preg_match( '~^(?:[a-z][a-z0-9+.-]*:|//|[/#?])~i', $url )
			&& preg_match( '/\.html?(?:[?#]|$)/i', $url ) ) {
			// A leading slash prevents esc_url() from inventing a scheme; remove only our slash.
			$escaped = esc_url( '/' . $url, null, $context );
			return '/' === substr( $escaped, 0, 1 ) ? substr( $escaped, 1 ) : '';
		}
		return esc_url( $url, null, $context );
	}

	/** Shortcode URL attributes need absolute destinations before their own esc_url() call. */
	public static function link_url( $url, $post_id, $seed = '' ) {
		$url = self::field_url( $url, $post_id, $seed );
		$ctx = self::context( $post_id );
		return $ctx ? self::resolve( $url, $ctx['source'], $ctx['map'] ) : $url;
	}

	/** Recover only legacy values demonstrably produced from this field's original relative seed. */
	public static function field_url( $url, $post_id, $seed = '' ) {
		$ctx = self::context( $post_id );
		if ( $ctx && is_scalar( $seed ) && $url === esc_url_raw( (string) $seed )
			&& self::resolve( (string) $seed, $ctx['source'], $ctx['map'] ) !== (string) $seed ) {
			$url = (string) $seed;
		}
		return $url;
	}
}
