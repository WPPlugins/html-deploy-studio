<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Đóng gói 1 trang đã deploy thành file .zip tĩnh để tải về xem offline:
 * index.html (HTML đã render kèm nội dung hiện tại) + thư mục assets/ của đúng version đang chạy,
 * đường dẫn asset đổi từ URL tuyệt đối trên server thành tương đối.
 *
 * Lấy HTML bằng 1 request thật tới permalink (loopback) để có đủ tài liệu HTML/CSS hoàn chỉnh.
 */
class Source_Exporter {

	/**
	 * @param int $post_id
	 * @return array{success:bool, file?:string, filename?:string, error?:string}
	 */
	public static function export_zip( $post_id ) {
		if ( ! class_exists( '\ZipArchive' ) ) {
			return self::fail( 'Máy chủ thiếu extension ZipArchive nên không đóng gói được.' );
		}

		$page_key = (string) get_post_meta( $post_id, '_wpds_page_key', true );
		$version  = (string) get_post_meta( $post_id, '_wpds_render_version', true );
		if ( $page_key === '' || $version === '' ) {
			return self::fail( 'Trang này chưa có phiên bản deploy hợp lệ để xuất.' );
		}

		$permalink = get_permalink( $post_id );
		if ( ! $permalink ) {
			return self::fail( 'Trang này chưa có đường dẫn công khai để xuất.' );
		}

		$response = wp_remote_get( $permalink, array( 'timeout' => 20, 'redirection' => 3 ) );
		if ( is_wp_error( $response ) ) {
			return self::fail( 'Không tải được nội dung trang từ chính site (' . $response->get_error_message() . ').' );
		}
		$html = (string) wp_remote_retrieve_body( $response );
		if ( trim( $html ) === '' ) {
			return self::fail( 'Trang trả về nội dung rỗng — không có gì để đóng gói.' );
		}

		$html = str_replace( wpds_asset_url( $page_key, $version, '' ), 'assets/', $html );
		$clean = Import_Sanitizer::markup( $html, 'html' );
		if ( is_wp_error( $clean ) ) {
			return self::fail( $clean->get_error_message() );
		}
		$html = $clean['content'];

		$paths = Version_Manager::version_dir_paths( $page_key, $version );
		$name  = sanitize_file_name( get_post_field( 'post_name', $post_id ) );
		$name  = $name !== '' ? $name : 'trang';
		$tmp   = wp_tempnam( 'wpds-source-' . $name . '.zip' );
		$zip   = new \ZipArchive();
		if ( ! $tmp || $zip->open( $tmp, \ZipArchive::CREATE | \ZipArchive::OVERWRITE ) !== true ) {
			return self::fail( 'Không tạo được file .zip tạm trên máy chủ.' );
		}

		$zip->addFromString( 'index.html', $html );

		if ( is_dir( $paths['assets'] ) ) {
			$base = realpath( $paths['assets'] );
			$it   = new \RecursiveIteratorIterator(
				new \RecursiveDirectoryIterator( $base, \FilesystemIterator::SKIP_DOTS ),
				\RecursiveIteratorIterator::SELF_FIRST
			);
			foreach ( $it as $item ) {
				$real = $item->getRealPath();
				if ( $real === false || strpos( $real, $base ) !== 0 ) {
					continue; // symlink trỏ ra ngoài thư mục assets — bỏ qua.
				}
				$rel = 'assets/' . ltrim( str_replace( '\\', '/', substr( $real, strlen( $base ) ) ), '/' );
				if ( $item->isDir() ) {
					$zip->addEmptyDir( $rel );
				} else {
					$zip->addFile( $real, $rel );
				}
			}
		}

		$zip->close();

		return array(
			'success'  => true,
			'file'     => $tmp,
			'filename' => $name . '-source.zip',
		);
	}

	private static function fail( $message ) {
		return array( 'success' => false, 'error' => (string) $message );
	}
}
