<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bộ hiển thị CỐ ĐỊNH của plugin: đọc recipe JSON của 1 phiên bản deploy (Page_Recipe) và dựng HTML
 * của trang. Đây là toàn bộ "mã chạy" cho nội dung do người dùng tải lên — nằm trong plugin, được
 * thẩm định cùng plugin, không bao giờ được sinh lại theo nội dung tải lên.
 *
 * Mỗi lần hiển thị:
 *  - Khung HTML của từng vùng đi qua wp_kses() với bộ thẻ Html_Allowlist (không script/iframe/on*).
 *  - Mỗi ô sửa được được thay bằng giá trị lấy từ post-meta (rơi về giá trị gốc) đã escape theo kiểu
 *    ô: text -> esc_html, url/image -> esc_url, richtext -> wp_kses_post + shortcode trong whitelist.
 *  - Phần "shortcode" chỉ gọi đúng các shortcode của chính plugin (Deploy_Options::OPTION_TO_SHORTCODE).
 *  - Phần "swap" include header/footer dựng sẵn của plugin (includes/render/headers|footers).
 */
class Page_Renderer {

	/** Chỗ đánh dấu trong khung HTML: @@WPDS_{FIELD|ASSET|REPEATER_LOOP}_{khoá}@@ (xem Render_Compiler::marker()). */
	const MARKER_REGEX = '/@@WPDS_(FIELD|ASSET|REPEATER_LOOP)_(.+?)@@/';

	/** Chỗ đánh dấu ô con trong khuôn 1 hàng lặp: @@WPDS_ITEM_{field_key}@@. */
	const ITEM_REGEX = '/@@WPDS_ITEM_(.+?)@@/';

	/** @var array<string,string> Cache trong 1 request cho kết quả lọc HTML (khoá = md5 nội dung). */
	private static $kses_cache = array();

	/* ------------------------------------------------------------------ Hiển thị */

	/**
	 * Dựng HTML đầy đủ phần thân của 1 trang (thẻ <main> bọc quanh các vùng). Trả null khi phiên bản
	 * đang hiển thị không có recipe hợp lệ.
	 *
	 * Trang thật không bao giờ in <style> trong thân: plugin không nạp CSS tùy chỉnh từ file tải lên,
	 * chỉ dùng stylesheet tĩnh của plugin (Front_Renderer) và CSS từ theme / Additional CSS mặc định.
	 *
	 * @param int $post_id
	 * @return string|null
	 */
	public static function render( $post_id ) {
		$post_id = (int) $post_id;
		$ctx     = self::context( $post_id );
		if ( ! $ctx ) {
			return null;
		}

		// Shortcode của plugin và wpds_get_field() đọc ngữ cảnh bài hiện tại (get_the_ID()) — trong
		// admin (Source_Editor, Block_Editing_Enabler) global $post chưa trỏ tới trang này.
		global $post;
		$prev_post = isset( $post ) ? $post : null;
		$switched  = false;
		if ( (int) get_the_ID() !== $post_id ) {
			$target = get_post( $post_id );
			if ( $target ) {
				$post     = $target; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- trả lại nguyên trạng ngay bên dưới.
				$switched = true;
				setup_postdata( $post );
			}
		}

		$out = '';
		foreach ( $ctx['recipe']['parts'] as $part ) {
			$out .= Page_Link_Resolver::rewrite_html( self::render_part( $part, $ctx ), $post_id ) . "\n";
		}

		if ( $switched ) {
			wp_reset_postdata();
			$post = $prev_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- xem trên.
		}

		return '<main id="main">' . "\n" . $out . "</main>\n";
	}

	/**
	 * In phần thân của trang ra trình duyệt (dùng bởi includes/render/bootstrap-renderer.php).
	 * Từng mảnh được lọc ngay tại điểm xuất (escape late): phần HTML qua Html_Allowlist::tags(),
	 * phần shortcode/header/footer của plugin qua Html_Allowlist::shortcode_output_tags().
	 */
	public static function output( $post_id ) {
		$post_id = (int) $post_id;
		$ctx     = self::context( $post_id );
		if ( ! $ctx ) {
			return false;
		}

		global $post;
		$prev_post = isset( $post ) ? $post : null;
		$switched  = false;
		if ( (int) get_the_ID() !== $post_id ) {
			$target = get_post( $post_id );
			if ( $target ) {
				$post     = $target; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- trả lại nguyên trạng ngay bên dưới.
				$switched = true;
				setup_postdata( $post );
			}
		}

		echo '<main id="main">' . "\n";
		foreach ( $ctx['recipe']['parts'] as $part ) {
			$part_html = Page_Link_Resolver::rewrite_html( self::render_part( $part, $ctx ), $post_id );
			if ( $part_html === '' ) {
				continue;
			}
			$allowed = ( isset( $part['kind'] ) && 'html' === $part['kind'] )
				? Html_Allowlist::tags()
				: Html_Allowlist::shortcode_output_tags();
			echo wp_kses( $part_html, $allowed, wp_allowed_protocols() ) . "\n";
		}
		echo "</main>\n";

		if ( $switched ) {
			wp_reset_postdata();
			$post = $prev_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- xem trên.
		}

		return true;
	}

	/**
	 * Recipe của phiên bản đang hiển thị (hoặc null) kèm page_key/version/post_id.
	 *
	 * @return array|null { recipe, page_key, version, post_id }
	 */
	public static function context( $post_id ) {
		$page_key = (string) get_post_meta( $post_id, '_wpds_page_key', true );
		$version  = (string) get_post_meta( $post_id, '_wpds_render_version', true );
		if ( $page_key === '' || $version === '' ) {
			return null;
		}
		$paths  = Version_Manager::version_dir_paths( $page_key, $version );
		$recipe = Page_Recipe::load( $paths['render'] );
		if ( ! $recipe ) {
			return null;
		}
		return array(
			'recipe'   => $recipe,
			'page_key' => $page_key,
			'version'  => $version,
			'post_id'  => (int) $post_id,
		);
	}

	/* ------------------------------------------------------------------ Từng phần */

	private static function render_part( array $part, array $ctx ) {
		switch ( $part['kind'] ) {
			case 'html':
				return self::render_html_part( $part, $ctx );
			case 'shortcode':
				return self::render_shortcode_part( $part, $ctx );
			case 'swap':
				return self::render_swap_part( $part );
		}
		return '';
	}

	private static function render_html_part( array $part, array $ctx ) {
		$html = self::filter_html( isset( $part['html'] ) ? (string) $part['html'] : '' );
		if ( $html === '' ) {
			return '';
		}
		$fields    = isset( $part['fields'] ) && is_array( $part['fields'] ) ? $part['fields'] : array();
		$assets    = isset( $part['assets'] ) && is_array( $part['assets'] ) ? $part['assets'] : array();
		$repeaters = isset( $part['repeaters'] ) && is_array( $part['repeaters'] ) ? $part['repeaters'] : array();

		// 1 lượt duy nhất: nội dung vừa được chèn vào (kể cả chữ người dùng gõ giống chỗ đánh dấu)
		// không bao giờ bị quét lại để thay thêm lần nữa.
		$result = preg_replace_callback(
			self::MARKER_REGEX,
			static function ( $m ) use ( $fields, $assets, $repeaters, $ctx ) {
				$key = $m[2];
				if ( 'FIELD' === $m[1] ) {
					if ( ! isset( $fields[ $key ] ) || ! is_array( $fields[ $key ] ) ) {
						return '';
					}
					$spec = $fields[ $key ];
					$type = isset( $spec['type'] ) ? (string) $spec['type'] : 'text';
					$seed = isset( $spec['seed'] ) ? $spec['seed'] : '';
					$value = wpds_get_field( $ctx['post_id'], $key, $seed );
					if ( 'url' === $type && is_scalar( $value ) ) {
						$value = Page_Link_Resolver::field_url( (string) $value, $ctx['post_id'], $seed );
					}
					return self::escape( $type, $value );
				}
				if ( 'ASSET' === $m[1] ) {
					$idx = (int) $key;
					if ( ! isset( $assets[ $idx ] ) || ! is_array( $assets[ $idx ] ) ) {
						return '';
					}
					$spec = $assets[ $idx ];
					if ( ! empty( $spec['url'] ) ) {
						return esc_url( (string) $spec['url'] );
					}
					if ( ! empty( $spec['rel'] ) ) {
						return esc_url( wpds_asset_url( $ctx['page_key'], $ctx['version'], (string) $spec['rel'] ) );
					}
					return '';
				}
				// REPEATER_LOOP
				if ( ! isset( $repeaters[ $key ] ) || ! is_array( $repeaters[ $key ] ) ) {
					return '';
				}
				return self::render_repeater( $key, $repeaters[ $key ], $ctx );
			},
			$html
		);

		return is_string( $result ) ? $result : '';
	}

	/** Lặp khuôn 1 hàng qua các dòng đang lưu (post-meta, rơi về dữ liệu gốc trong recipe). */
	private static function render_repeater( $meta_key, array $rep, array $ctx ) {
		$item_html = self::filter_html( isset( $rep['item_html'] ) ? (string) $rep['item_html'] : '' );
		$types     = isset( $rep['types'] ) && is_array( $rep['types'] ) ? $rep['types'] : array();
		$seed      = isset( $rep['seed'] ) && is_array( $rep['seed'] ) ? $rep['seed'] : array();
		if ( $item_html === '' ) {
			return '';
		}

		$out = '';
		foreach ( (array) wpds_get_field( $ctx['post_id'], $meta_key, $seed ) as $row_index => $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$item = preg_replace_callback(
				self::ITEM_REGEX,
				static function ( $m ) use ( $row, $types, $ctx, $seed, $row_index ) {
					$field = $m[1];
					$type  = isset( $types[ $field ] ) ? (string) $types[ $field ] : 'text';
					$value = isset( $row[ $field ] ) ? $row[ $field ] : '';
					if ( 'url' === $type && is_scalar( $value ) ) {
						$value = Page_Link_Resolver::field_url( (string) $value, $ctx['post_id'], isset( $seed[ $row_index ][ $field ] ) ? $seed[ $row_index ][ $field ] : '' );
					}
					return self::escape( $type, $value );
				},
				$item_html
			);
			$out .= is_string( $item ) ? $item : '';
		}
		return $out;
	}

	/** Gọi đúng 1 shortcode của plugin (không dùng do_shortcode() tràn để không chạy shortcode khác). */
	private static function render_shortcode_part( array $part, array $ctx ) {
		$tag = isset( $part['tag'] ) ? (string) $part['tag'] : '';
		if ( ! in_array( $tag, Deploy_Options::OPTION_TO_SHORTCODE, true ) || ! shortcode_exists( $tag ) ) {
			return '';
		}

		$atts = isset( $part['atts'] ) && is_array( $part['atts'] ) ? $part['atts'] : array();
		if ( isset( $part['dynamic'] ) && is_array( $part['dynamic'] ) ) {
			foreach ( $part['dynamic'] as $att => $pair ) {
				if ( ! is_array( $pair ) || count( $pair ) < 2 ) {
					continue;
				}
				$atts[ $att ] = wpds_get_field( $ctx['post_id'], (string) $pair[0], (string) $pair[1] );
			}
		}

		$sc = '[' . $tag;
		foreach ( $atts as $name => $value ) {
			$name = sanitize_key( $name );
			if ( $name === '' || ! is_scalar( $value ) ) {
				continue;
			}
			if ( preg_match( '/(?:url|href|link)$/i', $name ) ) {
				$seed = isset( $part['dynamic'][ $name ][1] ) ? $part['dynamic'][ $name ][1] : '';
				$value = Page_Link_Resolver::link_url( (string) $value, $ctx['post_id'], $seed );
			}
			$sc .= ' ' . $name . '="' . esc_attr( (string) $value ) . '"';
		}
		$sc .= ']';

		$out = preg_replace_callback( '/' . get_shortcode_regex( array( $tag ) ) . '/', 'do_shortcode_tag', $sc );
		return is_string( $out ) ? $out : '';
	}

	/** Header/footer dựng sẵn của plugin; chỉ nhận số biến thể hợp lệ, file luôn nằm trong plugin. */
	private static function render_swap_part( array $part ) {
		$type    = ( isset( $part['type'] ) && 'footer' === $part['type'] ) ? 'footer' : 'header';
		$variant = isset( $part['variant'] ) ? (int) $part['variant'] : 1;
		$file    = WPDS_PLUGIN_DIR . 'includes/render/' . ( 'footer' === $type ? 'footers' : 'headers' ) . '/variant-' . $variant . '.php';
		if ( $variant < 1 || $variant > 9 || ! is_file( $file ) ) {
			return '';
		}

		if ( 'footer' === $type ) {
			$GLOBALS['wpds_footer_settings'] = Layouts_Options::footer_settings();
		} else {
			$GLOBALS['wpds_header_settings'] = Layouts_Options::header_settings();
		}

		ob_start();
		// Phạm vi hàm riêng: file biến thể không thấy biến cục bộ của renderer.
		( static function ( $wpds_variant_file ) {
			include $wpds_variant_file;
		} )( $file );
		return (string) ob_get_clean();
	}

	/* ------------------------------------------------------------------ Lọc / escape */

	/** Lọc khung HTML bằng Html_Allowlist (cache trong request vì cùng khuôn có thể dùng nhiều lần). */
	private static function filter_html( $html ) {
		$html = (string) $html;
		if ( $html === '' ) {
			return '';
		}
		$key = md5( $html );
		if ( ! isset( self::$kses_cache[ $key ] ) ) {
			self::$kses_cache[ $key ] = Html_Allowlist::filter( $html );
		}
		return self::$kses_cache[ $key ];
	}

	/** Escape 1 giá trị ô theo kiểu của ô. */
	public static function escape( $type, $value ) {
		$value = is_scalar( $value ) ? (string) $value : '';
		switch ( $type ) {
			case 'richtext':
				return wpds_render_rich( $value );
			case 'url':
				return Page_Link_Resolver::escape_url( $value );
			case 'image':
				return esc_url( $value );
			default:
				return esc_html( $value );
		}
	}
}
