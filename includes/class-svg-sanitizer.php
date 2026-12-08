<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Defense-in-depth for already sanitized SVG assets within the plugin's uploads. */
class Svg_Sanitizer {

	/** @return int Number of unsafe constructs removed (invalid SVG becomes an empty image). */
	public static function sanitize_file( $path ) {
		if ( ! is_file( $path ) || ! is_readable( $path ) ) {
			return 0;
		}
		$raw = file_get_contents( $path, false, null, 0, Import_Sanitizer::MAX_MARKUP_BYTES + 1 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin-owned SVG, bounded read.
		$clean = false === $raw ? new \WP_Error( 'svg_read_failed', 'Không đọc được SVG.' ) : Import_Sanitizer::markup( $raw, 'svg' );
		if ( is_wp_error( $clean ) ) {
			$xml = '<svg xmlns="http://www.w3.org/2000/svg" width="1" height="1"></svg>';
			$removed = 1;
		} else {
			$xml = $clean['content'];
			$removed = (int) $clean['report']['svg_removed'];
		}
		if ( $xml !== $raw ) {
			file_put_contents( $path, $xml ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- sanitized SVG only, inside plugin uploads.
		}
		return $removed;
	}
}
