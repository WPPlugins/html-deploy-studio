<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Danh sách thẻ/thuộc tính HTML được phép in ra khi hiển thị 1 trang do plugin quản lý.
 *
 * Nền là bộ thẻ của bài viết WordPress (wp_kses_allowed_html( 'post' )), mở rộng thêm đúng những thứ
 * một trang landing thật sự cần để giữ nguyên thiết kế gốc: SVG đơn giản, form/ô nhập (chỉ để hiển
 * thị — không có JavaScript), <picture>/<source>. Tuyệt đối KHÔNG có <script>, <style>, <iframe>,
 * <object>, <embed>, <link>, <meta>, <base>, thuộc tính on*, hay URL javascript:/data: — wp_kses()
 * loại chúng bất kể HTML đầu vào ra sao.
 *
 * Dùng qua Html_Allowlist::filter( $html ). Plugin không nhập file CSS hay khối style tùy chỉnh từ
 * file tải lên; giao diện dùng theme đang kích hoạt hoặc Additional CSS mặc định của WordPress.
 */
class Html_Allowlist {

	/** Thuộc tính dùng được trên mọi thẻ. */
	const GLOBAL_ATTRS = array( 'class', 'id', 'style', 'title', 'role', 'lang', 'dir', 'hidden', 'tabindex', 'aria-*', 'data-*' );

	/** @var array|null Bộ thẻ đã dựng (dựng 1 lần/request). */
	private static $tags = null;

	/**
	 * Lọc 1 đoạn HTML bằng bộ thẻ chuẩn (inline style dùng nguyên bộ safecss_filter_attr() gốc của WordPress).
	 *
	 * @param string $html
	 * @return string
	 */
	public static function filter( $html ) {
		$html = (string) $html;
		if ( $html === '' ) {
			return '';
		}
		return wp_kses( $html, self::tags(), wp_allowed_protocols() );
	}

	/**
	 * Bộ thẻ cho wp_kses() khi in SVG icon/illustration dựng sẵn của plugin.
	 *
	 * @return array
	 */
	public static function svg_tags() {
		$tags = self::tags();
		$keep = array();
		foreach ( array( 'svg', 'g', 'path', 'circle', 'ellipse', 'rect', 'line', 'polyline', 'polygon', 'defs', 'lineargradient', 'radialgradient', 'stop', 'use', 'symbol', 'clippath', 'mask', 'text', 'tspan', 'desc', 'pattern', 'image', 'filter', 'fegaussianblur', 'feoffset', 'feblend', 'fecolormatrix', 'femerge', 'femergenode', 'fecomposite', 'feflood' ) as $k ) {
			if ( isset( $tags[ $k ] ) ) {
				$keep[ $k ] = $tags[ $k ];
			}
		}
		return $keep;
	}

	/**
	 * Bộ thẻ cho đầu ra của shortcode / header / footer dựng sẵn của plugin (cho phép thêm <iframe> bản đồ Google Maps).
	 *
	 * @return array
	 */
	public static function shortcode_output_tags() {
		$tags           = self::tags();
		$tags['iframe'] = array(
			'class'           => true,
			'src'             => true,
			'loading'         => true,
			'referrerpolicy'  => true,
			'title'           => true,
			'width'           => true,
			'height'          => true,
			'allowfullscreen' => true,
		);
		return $tags;
	}

	/** @return array Bộ thẻ cho wp_kses(). */
	public static function tags() {
		if ( null !== self::$tags ) {
			return self::$tags;
		}

		$tags = wp_kses_allowed_html( 'post' );

		// Thuộc tính bổ sung cho thẻ đã có trong bộ 'post'.
		$more = array(
			'img'      => array( 'srcset', 'sizes', 'loading', 'decoding', 'fetchpriority', 'crossorigin', 'referrerpolicy' ),
			'textarea' => array( 'placeholder', 'required', 'maxlength', 'minlength', 'autocomplete', 'wrap', 'autofocus' ),
			'button'   => array( 'form', 'autofocus' ),
			'label'    => array( 'for' ),
			'video'    => array( 'crossorigin', 'controlslist', 'disablepictureinpicture' ),
			'audio'    => array( 'crossorigin' ),
			'a'        => array( 'hreflang', 'type', 'referrerpolicy', 'ping' ),
		);
		foreach ( $more as $tag => $attrs ) {
			if ( ! isset( $tags[ $tag ] ) || ! is_array( $tags[ $tag ] ) ) {
				$tags[ $tag ] = array();
			}
			foreach ( $attrs as $attr ) {
				$tags[ $tag ][ $attr ] = true;
			}
		}

		// Thẻ mới (so với 'post'): [ tên thẻ => danh sách thuộc tính riêng ].
		$new = array(
			// Form/ô nhập — chỉ để hiển thị đúng thiết kế, plugin không chạy JavaScript nào của file tải lên.
			'form'     => array( 'action', 'method', 'enctype', 'name', 'target', 'novalidate', 'autocomplete', 'accept-charset' ),
			'input'    => array( 'type', 'name', 'value', 'placeholder', 'checked', 'disabled', 'readonly', 'required', 'min', 'max', 'step', 'pattern', 'maxlength', 'minlength', 'size', 'autocomplete', 'autofocus', 'list', 'multiple', 'accept', 'inputmode', 'width', 'height', 'src', 'alt', 'for' ),
			'select'   => array( 'name', 'multiple', 'disabled', 'required', 'size', 'autocomplete' ),
			'option'   => array( 'value', 'selected', 'disabled', 'label' ),
			'optgroup' => array( 'label', 'disabled' ),
			'datalist' => array(),
			'output'   => array( 'for', 'name' ),
			'picture'  => array(),
			'source'   => array( 'src', 'srcset', 'sizes', 'type', 'media', 'width', 'height' ),
			'center'   => array(),
			'noscript' => array(),
			// SVG đơn giản (icon, hình trang trí).
			'svg'      => array( 'xmlns', 'xmlns:xlink', 'viewbox', 'preserveaspectratio', 'width', 'height', 'fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'focusable', 'version', 'x', 'y', 'opacity', 'transform' ),
		);
		$svg_shape = array( 'd', 'fill', 'fill-rule', 'fill-opacity', 'clip-rule', 'clip-path', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'stroke-miterlimit', 'stroke-dasharray', 'stroke-dashoffset', 'stroke-opacity', 'opacity', 'transform', 'mask', 'filter', 'cx', 'cy', 'r', 'rx', 'ry', 'x', 'y', 'x1', 'x2', 'y1', 'y2', 'width', 'height', 'points', 'href', 'xlink:href', 'offset', 'stop-color', 'stop-opacity', 'gradientunits', 'gradienttransform', 'fx', 'fy', 'patternunits', 'patterncontentunits', 'clippathunits', 'maskunits', 'maskcontentunits', 'stddeviation', 'in', 'in2', 'result', 'mode', 'values', 'type', 'dx', 'dy', 'flood-color', 'flood-opacity', 'text-anchor', 'dominant-baseline', 'font-size', 'font-family', 'font-weight', 'letter-spacing', 'viewbox', 'preserveaspectratio', 'xmlns' );
		foreach ( array( 'g', 'path', 'circle', 'ellipse', 'rect', 'line', 'polyline', 'polygon', 'defs', 'lineargradient', 'radialgradient', 'stop', 'use', 'symbol', 'clippath', 'mask', 'text', 'tspan', 'desc', 'pattern', 'image', 'filter', 'fegaussianblur', 'feoffset', 'feblend', 'fecolormatrix', 'femerge', 'femergenode', 'fecomposite', 'feflood' ) as $svg_tag ) {
			$new[ $svg_tag ] = $svg_shape;
		}

		foreach ( $new as $tag => $attrs ) {
			if ( ! isset( $tags[ $tag ] ) || ! is_array( $tags[ $tag ] ) ) {
				$tags[ $tag ] = array();
			}
			foreach ( $attrs as $attr ) {
				$tags[ $tag ][ $attr ] = true;
			}
		}

		// Thuộc tính toàn cục cho MỌI thẻ (kể cả thẻ mới thêm).
		foreach ( $tags as $tag => $attrs ) {
			if ( ! is_array( $attrs ) ) {
				$attrs = array();
			}
			foreach ( self::GLOBAL_ATTRS as $attr ) {
				$attrs[ $attr ] = true;
			}
			$tags[ $tag ] = $attrs;
		}

		self::$tags = $tags;
		return self::$tags;
	}
}
