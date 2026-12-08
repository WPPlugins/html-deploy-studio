<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Diff 2 phiên bản của CÙNG 1 trang — hand-written LCS line-diff, KHÔNG phụ thuộc thư viện ngoài
 * (nhất quán với toàn bộ plugin, không có build step). Diff ở đây THỰC SỰ là diff khung HTML + CSS
 * của từng vùng trong recipe (page.json, xem Page_Recipe) của từng version
 * (Version_Manager::version_dir_paths()) — KHÔNG PHẢI HTML đã hiển thị cuối cùng: giá trị field
 * (Meta_Boxes/postmeta) là dữ liệu SỐNG dùng chung cho MỌI version, không được chụp lại riêng cho
 * từng version, nên không có cách diff "HTML cuối" chính xác cho 1 version cũ mà không snapshot lại
 * postmeta lúc đó — xem PLAN §Website Diff. Người dùng thấy rõ disclaimer này ở UI gọi diff, không
 * âm thầm nhận vơ là "HTML thật".
 */
class Diff_Engine {

	/** Chặn diff vùng quá lớn (phong DoS neu 1 thu muc version bi can thiep bat thuong) — vuot nguong nay chi bao "changed", khong tinh line-level diff (tranh no O(n*m) cua bang LCS). */
	const MAX_DIFF_LINES = 4000;

	/**
	 * Van ban co the diff cua tung vung trong recipe cua 1 thu muc render/: [ ten vung => van ban ]. Khung
	 * HTML duoc ngat dong o ranh gioi the de diff theo dong co y nghia (HTML da nen thanh 1 dong), kem CSS
	 * cua vung; vung dong (shortcode) / header-footer dung san thi hien cau hinh cua no. Sap xep on dinh de
	 * hop nhat (union) 2 phia dung khop tung vung.
	 *
	 * @return array<string,string>
	 */
	public static function texts( $render_dir ) {
		$recipe = Page_Recipe::load( $render_dir );
		if ( ! $recipe ) {
			return array();
		}
		$texts = array();
		foreach ( $recipe['parts'] as $part ) {
			$name = 'vung-' . sanitize_key( $part['key'] );
			if ( 'html' === $part['kind'] ) {
				$text = (string) preg_replace( '/>\s*</', ">\n<", isset( $part['html'] ) ? (string) $part['html'] : '' );
				if ( ! empty( $part['css'] ) ) {
					$text .= "\n/* CSS */\n" . implode( "\n", array_map( 'strval', (array) $part['css'] ) );
				}
			} else {
				$config = $part;
				unset( $config['key'] );
				$text = (string) wp_json_encode( $config, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
			}
			$texts[ $name ] = $text;
		}
		ksort( $texts );
		return $texts;
	}

	/**
	 * So sánh TOÀN BỘ vùng giữa 2 thư mục render/ — hợp nhất (union) danh sách vùng 2 phía trước,
	 * để phát hiện được cả trường hợp 1 bên có thêm/bớt hẳn 1 vùng (không chỉ sửa nội dung).
	 * @return array<string,array{status:string,lines:array}> key = ten vung, status
	 *         'added'|'removed'|'changed'|'same'|'too_large', lines = ket qua diff_lines() (rong neu
	 *         khac 'changed').
	 */
	public static function diff_versions( $render_dir_a, $render_dir_b ) {
		$texts_a = self::texts( $render_dir_a );
		$texts_b = self::texts( $render_dir_b );
		$all     = array_values( array_unique( array_merge( array_keys( $texts_a ), array_keys( $texts_b ) ) ) );
		sort( $all );

		$result = array();
		foreach ( $all as $rel ) {
			$in_a = isset( $texts_a[ $rel ] );
			$in_b = isset( $texts_b[ $rel ] );
			if ( $in_a && ! $in_b ) {
				$result[ $rel ] = array( 'status' => 'removed', 'lines' => array() );
				continue;
			}
			if ( ! $in_a && $in_b ) {
				$result[ $rel ] = array( 'status' => 'added', 'lines' => array() );
				continue;
			}

			$text_a = $texts_a[ $rel ];
			$text_b = $texts_b[ $rel ];
			if ( $text_a === $text_b ) {
				$result[ $rel ] = array( 'status' => 'same', 'lines' => array() );
				continue;
			}

			$lines_a = explode( "\n", $text_a );
			$lines_b = explode( "\n", $text_b );
			if ( count( $lines_a ) > self::MAX_DIFF_LINES || count( $lines_b ) > self::MAX_DIFF_LINES ) {
				$result[ $rel ] = array( 'status' => 'too_large', 'lines' => array() );
				continue;
			}

			$result[ $rel ] = array( 'status' => 'changed', 'lines' => self::diff_lines( $lines_a, $lines_b ) );
		}
		return $result;
	}

	/**
	 * LCS (Longest Common Subsequence) line-diff chuẩn — 1 bảng quy hoạch động O(n·m), đủ nhanh cho
	 * file template biên dịch (thường vài chục–vài trăm dòng, chặn bởi MAX_DIFF_LINES ở trên).
	 * @return array Danh sach tuan tu cac dong THEO DUNG THU TU hien thi, moi phan tu
	 *         ['type' => 'equal'|'add'|'del', 'text' => string].
	 */
	public static function diff_lines( array $a, array $b ) {
		$n = count( $a );
		$m = count( $b );

		$lcs = array_fill( 0, $n + 1, array_fill( 0, $m + 1, 0 ) );
		for ( $i = $n - 1; $i >= 0; $i-- ) {
			for ( $j = $m - 1; $j >= 0; $j-- ) {
				$lcs[ $i ][ $j ] = $a[ $i ] === $b[ $j ]
					? $lcs[ $i + 1 ][ $j + 1 ] + 1
					: max( $lcs[ $i + 1 ][ $j ], $lcs[ $i ][ $j + 1 ] );
			}
		}

		$out = array();
		$i   = 0;
		$j   = 0;
		while ( $i < $n && $j < $m ) {
			if ( $a[ $i ] === $b[ $j ] ) {
				$out[] = array( 'type' => 'equal', 'text' => $a[ $i ] );
				$i++;
				$j++;
			} elseif ( $lcs[ $i + 1 ][ $j ] >= $lcs[ $i ][ $j + 1 ] ) {
				$out[] = array( 'type' => 'del', 'text' => $a[ $i ] );
				$i++;
			} else {
				$out[] = array( 'type' => 'add', 'text' => $b[ $j ] );
				$j++;
			}
		}
		while ( $i < $n ) {
			$out[] = array( 'type' => 'del', 'text' => $a[ $i ] );
			$i++;
		}
		while ( $j < $m ) {
			$out[] = array( 'type' => 'add', 'text' => $b[ $j ] );
			$j++;
		}
		return $out;
	}
}
