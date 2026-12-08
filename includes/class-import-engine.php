<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Chi con lai 1 vai tro DUY NHAT: quet AN TOAN noi dung 1 file .zip (statIndex — chua giai
 * nen gi) truoc khi Html_Import_Engine::prepare_from_zip() extractTo() no — chan zip bomb va
 * file nam ngoai allowlist duoi (dac biet .php/.htaccess...) TRUOC KHI co the thuc thi duoc.
 *
 * Truoc day class nay con la 1 luong upload doc lap (man "Import Landing (.zip)", nhan
 * landing.zip + manifest.json viet tay) — da BO man hinh do, chi giu lai ham quet an toan vi
 * Html_Import_Engine (man "Import HTML") tai su dung DUNG logic nay cho nhanh upload .zip cua no.
 *
 * Ly do khong giai nen thang vao wp-content/themes/: neu zip chua file .php doc hai hoac
 * chua qua validation, giai nen vao 1 duong dan co the thuc thi duoc la rui ro bao mat that su
 * tren shared hosting (khong co gi chan PHP execution trong uploads/ theo mac dinh cua Plesk).
 */
class Import_Engine {

	const MAX_UNCOMPRESSED_BYTES = 209715200; // 200MB — landing page + assets thong thuong khong vuot qua muc nay.
	const MAX_ENTRY_COUNT        = 5000;

	/**
	 * Danh sach duoi file DUOC PHEP co trong zip — allowlist, khong phai denylist.
	 * Bat ky file nao ngoai danh sach nay (dac biet .php/.phtml/.htaccess/.exe...) se bi
	 * tu choi ngay o buoc kiem tra, TRUOC KHI extractTo() chay.
	 */
	const ALLOWED_EXTENSIONS = array(
		'json', 'html', 'htm',
		'woff', 'woff2', 'ttf', 'otf', 'eot',
		'png', 'jpg', 'jpeg', 'gif', 'webp', 'svg', 'ico', 'avif',
		'mp4', 'webm', 'ogg',
		'txt', 'md',
	);

	/**
	 * File ma/script/stylesheet — KHONG BAO GIO duoc giai nen len dia (plugin chi nhan noi dung HTML tinh + anh/font/video).
	 * Gap file nay trong zip thi BO QUA lang le (dem lai de bao cho nguoi dung) thay vi tu choi ca zip.
	 */
	const SKIPPED_EXTENSIONS    = array( 'js', 'mjs', 'cjs', 'map', 'css' );
	const SKIPPED_JS_EXTENSIONS = array( 'js', 'mjs', 'cjs', 'map' );
	const SKIPPED_CSS_EXTENSIONS = array( 'css' );

	/**
	 * Duyet toan bo entry TRONG zip (statIndex — chua giai nen gi ca) de chan zip bomb
	 * (tong dung luong giai nen qua lon / qua nhieu file) va chan file nam ngoai allowlist
	 * duoi (.php, .htaccess...) — tat ca TRUOC KHI goi extractTo().
	 *
	 * PUBLIC (khong phai private) de Html_Import_Engine tai su dung DUNG 1 logic quet an toan
	 * nay cho nhanh upload .zip cua no (khong manifest.json) — tranh viet lai 1 phien ban khac
	 * co the lech/thieu sot so voi ban da duoc kiem duyet cho luong .zip+manifest chinh.
	 */
	public function scan_zip_safety( \ZipArchive $zip ) {
		$errors          = array();
		$total_uncompressed = 0;
		$count           = $zip->numFiles;

		if ( $count > self::MAX_ENTRY_COUNT ) {
			$errors[] = "Zip có {$count} file, vượt giới hạn " . self::MAX_ENTRY_COUNT . ' — nghi ngờ zip bomb, từ chối xử lý.';
			return array( 'errors' => $errors );
		}

		for ( $i = 0; $i < $count; $i++ ) {
			$stat = $zip->statIndex( $i );
			if ( ! $stat ) {
				$errors[] = 'Không đọc được metadata ZIP.';
				continue;
			}
			$name = $stat['name'];

			if ( $name === '' || strpos( $name, '..' ) !== false || preg_match( '~[\\\\\x00-\x1f:]|^/|//|(?:^|/)\.(?:/|$)~', $name ) ) {
				$errors[] = "Entry \"{$name}\" trong zip chứa \"..\" (path traversal) — từ chối xử lý toàn bộ zip.";
				continue;
			}

			if ( preg_match( '/\.(?:php[0-9]*|phtml|phar|pht|shtml|cgi|pl)(?:\.|\/|$)/i', $name ) ) {
				$errors[] = 'Tên entry ZIP có phần mở rộng thực thi không được phép.';
			}

			$total_uncompressed += $stat['size'];

			// Bo qua thu muc (ten ket thuc bang /) khi kiem tra duoi file.
			if ( substr( $name, -1 ) === '/' ) {
				continue;
			}
			// KHONG kiem "size < comp_size" o day.
			//
			// Ban truoc tung tu choi entry nao khai bao dung luong sau giai nen NHO HON dung luong da
			// nen, coi do la zip sua tay. Gia dinh do SAI, va no chan dung file that: cac file DA NEN
			// SAN (.woff2, .jpg, .png, .mp4) thi DEFLATE khong the nen them, zip luu kem vai byte
			// overhead nen comp_size LON HON size la chuyen binh thuong. Da tai hien: entry
			// "fonts/fa-brands-400.woff2" co size=20000 / comp_size=20010 — bi tu choi oan, khach
			// khong upload duoc bo template co font Font Awesome (loi that da bao).
			//
			// Chan zip bomb THAT SU nam o extract_with_limit() ben duoi: no dem BYTE THAT SU ghi ra
			// dia va dung ngay khi vuot tran, khong tin bat ky con so nao do file zip tu khai.

			$ext = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
			if ( in_array( $ext, self::SKIPPED_EXTENSIONS, true ) ) {
				$total_uncompressed -= $stat['size']; // se khong duoc giai nen nen khong tinh vao gioi han dung luong.
				continue;
			}
			// Duoi RONG bi TU CHOI, khong phai bo qua. "shell.php." cho ra duoi rong (PHP cat dau
			// cham cuoi) nen ban truoc lot thang qua allowlist. Chua tim duoc duong khai thac hoan
			// chinh, nhung mot file khong xac dinh duoc loai thi khong co ly do gi de nhan.
			if ( $ext === '' ) {
				$errors[] = "File \"{$name}\" không xác định được phần đuôi — từ chối toàn bộ zip (chỉ nhận các loại file có trong danh sách cho phép).";
				continue;
			}
			if ( ! in_array( $ext, self::ALLOWED_EXTENSIONS, true ) ) {
				$errors[] = "File \"{$name}\" có đuôi \".{$ext}\" không nằm trong danh sách cho phép — từ chối toàn bộ zip (an toàn: chặn theo allowlist, không phải denylist).";
			}
		}

		if ( $total_uncompressed > self::MAX_UNCOMPRESSED_BYTES ) {
			$mb = round( $total_uncompressed / 1048576 );
			$errors[] = "Tổng dung lượng sau giải nén ước tính {$mb}MB, vượt giới hạn " . ( self::MAX_UNCOMPRESSED_BYTES / 1048576 ) . 'MB — nghi ngờ zip bomb, từ chối xử lý.';
		}

		return array( 'errors' => $errors );
	}

	/**
	 * Giai nen AN TOAN: doc tung entry theo tung khuc va DEM BYTE THAT SU GHI RA, dung ngay khi
	 * vuot tran.
	 *
	 * Vi sao khong dung \ZipArchive::extractTo() nhu truoc: buoc uoc luong dung luong o
	 * scan_zip_safety() cong don \$stat['size'] — con so nay do CHINH NGUOI TAO FILE ZIP ghi vao
	 * central directory, khong phai su that. Da kiem chung: mot file zip khai 100 byte van giai nen
	 * ra 20.000.000 byte. Nghia la moi gioi han dung luong deu bi qua mat chi bang 1 zip sua tay,
	 * va extractTo() thi ghi bang du lieu THAT cho toi khi day o dia.
	 *
	 * Van giu scan_zip_safety() chay TRUOC (chan '..', duoi file la, so luong entry) — ham nay chi
	 * lo phan dung luong that.
	 *
	 * @return array{errors: string[]}
	 */
	/**
	 * Streams are required for bounded-memory ZIP reads and exclusive file creation;
	 * WP_Filesystem only exposes whole-file get_contents()/put_contents(). Markup is
	 * sanitized in memory before the output stream is opened; assets are prevalidated.
	 */
	// phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_fread, WordPress.WP.AlternativeFunctions.file_system_operations_fopen, WordPress.WP.AlternativeFunctions.file_system_operations_fclose, WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- bounded ZIP streams and exclusive writes have no WP_Filesystem equivalent.
	public function extract_with_limit( \ZipArchive $zip, $dest, $max_bytes = self::MAX_UNCOMPRESSED_BYTES ) {
		$result = array( 'errors' => array(), 'skipped_js' => 0, 'skipped_css' => 0, 'sanitize_report' => array() );
		$scan = $this->scan_zip_safety( $zip );
		if ( $scan['errors'] ) {
			$result['errors'] = $scan['errors'];
			return $result;
		}
		$root = realpath( $dest );
		if ( ! $root || ! is_dir( $root ) || is_link( $dest ) ) {
			$result['errors'][] = 'Thư mục giải nén không hợp lệ.';
			return $result;
		}
		$total = 0;
		try {
			for ( $i = 0; $i < $zip->numFiles; $i++ ) {
				$stat = $zip->statIndex( $i );
				if ( ! $stat ) {
					throw new \RuntimeException( 'Không đọc được metadata entry ZIP.' );
				}
				$name = $stat['name'];
				$directory = substr( $name, -1 ) === '/';
				$ext = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
				if ( in_array( $ext, self::SKIPPED_EXTENSIONS, true ) && ! $directory ) {
					$result[ $ext === 'css' ? 'skipped_css' : 'skipped_js' ]++;
					continue;
				}
				// Check every existing component BEFORE mkdir/open; reject symlinks even inside root.
				$target = $root;
				foreach ( explode( '/', rtrim( $name, '/' ) ) as $part ) {
					$target .= '/' . $part;
					if ( is_link( $target ) ) {
						throw new \RuntimeException( 'Entry ZIP trỏ tới symlink.' );
					}
				}
				if ( $directory ) {
					if ( ! wp_mkdir_p( $target ) ) {
						throw new \RuntimeException( 'Không tạo được thư mục ZIP.' );
					}
					continue;
				}
				$markup = in_array( $ext, array( 'html', 'htm', 'svg' ), true );
				$raw = '';
				$tail = '';
				$in = $zip->getStream( $name );
				if ( ! $in ) {
					throw new \RuntimeException( 'Không đọc được entry ZIP.' );
				}
				try {
					while ( ! feof( $in ) ) {
						$chunk = fread( $in, 65536 );
						if ( $chunk === false || ( $chunk === '' && ! feof( $in ) ) ) {
							throw new \RuntimeException( 'Lỗi đọc stream ZIP.' );
						}
						$total += strlen( $chunk );
						if ( $total > $max_bytes ) {
							throw new \RuntimeException( 'Dung lượng thật sau giải nén vượt giới hạn — nghi ngờ zip bomb.' );
						}
						if ( $markup ) {
							if ( strlen( $raw ) + strlen( $chunk ) > Import_Sanitizer::MAX_MARKUP_BYTES ) {
								throw new \RuntimeException( 'Entry HTML/SVG vượt giới hạn 5MB.' );
							}
							$raw .= $chunk;
						} else {
							// Scan executable PHP openings without rejecting innocent binary bytes
							// such as "<?" occurring naturally inside compressed media/fonts.
							if ( preg_match( '/<\?(?:php\b|=)|<%=|\x3cscript\b[^>]*\blanguage\s*=\s*["\x27]?php\b/i', $tail . $chunk ) ) {
								throw new \RuntimeException( 'Asset ZIP chứa mã PHP — từ chối.' );
							}
							$tail = substr( $tail . $chunk, -1024 );
						}
					}
				} finally {
					fclose( $in );
				}
				if ( $markup ) {
					$clean = Import_Sanitizer::markup( $raw, $ext );
					if ( is_wp_error( $clean ) ) {
						throw new \RuntimeException( $clean->get_error_message() );
					}
					foreach ( $clean['report'] as $key => $value ) {
						$result['sanitize_report'][ $key ] = ( isset( $result['sanitize_report'][ $key ] ) ? $result['sanitize_report'][ $key ] : 0 ) + $value;
					}
				}
				if ( ! wp_mkdir_p( dirname( $target ) ) ) {
					throw new \RuntimeException( 'Không tạo được thư mục chứa entry ZIP.' );
				}
				$parent = realpath( dirname( $target ) );
				if ( ! $parent || ( $parent !== $root && strpos( $parent, $root . DIRECTORY_SEPARATOR ) !== 0 ) || is_link( $target ) ) {
					throw new \RuntimeException( 'Entry ZIP nằm ngoài thư mục giải nén.' );
				}
				// Exclusive creation avoids truncating existing files or following existing links.
				$out = fopen( $target, 'xb' );
				if ( ! $out ) {
					throw new \RuntimeException( 'Không tạo được file ZIP (hoặc file đã tồn tại).' );
				}
				$in = false;
				try {
					if ( $markup ) {
						self::write_all( $out, $clean['content'] );
					} else {
						$in = $zip->getStream( $name );
						if ( ! $in ) {
							throw new \RuntimeException( 'Không mở lại được asset ZIP.' );
						}
						while ( ! feof( $in ) ) {
							$chunk = fread( $in, 65536 );
							if ( $chunk === false || ( $chunk === '' && ! feof( $in ) ) ) {
								throw new \RuntimeException( 'Lỗi đọc asset ZIP.' );
							}
							self::write_all( $out, $chunk );
						}
					}
					if ( ! fflush( $out ) ) {
						throw new \RuntimeException( 'Lỗi flush file ZIP.' );
					}
				} catch ( \RuntimeException $e ) {
					wp_delete_file( $target );
					throw $e;
				} finally {
					if ( is_resource( $in ) ) {
						fclose( $in );
					}
					fclose( $out );
				}
			}
		} catch ( \RuntimeException $e ) {
			$result['errors'][] = $e->getMessage();
		}
		return $result;
	}

	private static function write_all( $out, $bytes ) {
		$offset = 0;
		while ( $offset < strlen( $bytes ) ) {
			$n = fwrite( $out, substr( $bytes, $offset ) );
			if ( $n === false || $n === 0 ) {
				throw new \RuntimeException( 'Không ghi đủ dữ liệu entry ZIP.' );
			}
			$offset += $n;
		}
	}
	// phpcs:enable WordPress.WP.AlternativeFunctions.file_system_operations_fread, WordPress.WP.AlternativeFunctions.file_system_operations_fopen, WordPress.WP.AlternativeFunctions.file_system_operations_fclose, WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
}
