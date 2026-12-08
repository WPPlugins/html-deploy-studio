<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Va MOT LAN cho du lieu da hong: cac the <img>/<source> nam BEN TRONG gia tri field text/richtext
 * con giu nguyen duong dan TUONG DOI cua file HTML goc (vd src="assets/img/products/sneaker.svg",
 * src="images/logo.png") — 404 tren site that.
 *
 * Vi sao phai co migration rieng, deploy lai KHONG cuu duoc:
 * Deploy_Engine::deploy() seed gia tri field bang add_post_meta( ..., $unique = true ) — CHI ghi khi
 * key CHUA ton tai. Cac trang dinh loi da co san postmeta (hong) tu lan deploy dau, nen moi lan
 * deploy sau deu bo qua, va wpds_get_field() luon uu tien postmeta hon tham so $default trong file
 * da compile. Sua Render_Compiler::resolve_descendant_asset_urls() chi chan lo MOI.
 *
 * Phai va DU BA cho, thieu 1 cho la loi quay lai:
 *   1) _wpds_{meta_key}            — gia tri dang hien thi.
 *   2) _wpds_field_seed            — "ban goc" de lui ve; bo qua thi nut "Hoan tac ve ban goc"
 *                                    KHOI PHUC LAI DUNG CHUOI HONG.
 *   3) _wpds_field_history         — nhat ky sua; khoi phuc 1 muc cu cung tai tao URL hong.
 *
 * Cach tim URL dung — doi chieu NOI DUNG FILE, khong doan theo ten:
 * file goc van con tren dia trong thu muc version (Render_Compiler::copy_static_assets() da chep
 * vao {version}/assets/{rel}); ban da sideload vao Media Library thi bi WordPress them hau to
 * chong trung ("sneaker.svg" -> "sneaker-6.svg") nen KHONG the tra theo ten. Vi vay: bam md5 file
 * goc, quet cac attachment co ten khop mau "{ten}*.{duoi}" roi so md5 — khop moi thay.
 * Khong tim thay thi DE NGUYEN (ghi vao bao cao) chu khong bia URL: mot URL sai am tham con te hon
 * mot anh vo ma nhin thay ngay.
 *
 * Chay theo version-check tren admin_init giong DB::migrate() (xem html-deploy-studio.php) — tren
 * hosting chi co FTP thi activation hook khong bao gio fire lai khi ghi de file plugin.
 */
class Asset_Url_Migrator {

	/**
	 * Tang so nay len khi can chay lai migration tren cac site da chay ban truoc.
	 * 1 -> 2: ban 1 rang buoc phan duoi file khi do Media Library nen truot cac anh bi WordPress
	 *         doi duoi theo mime that (vd "logo.png" that ra la JPEG -> luu thanh "logo-7.jpg").
	 */
	const VERSION = 2;

	const OPTION_DONE   = 'wpds_asset_url_migration';
	const OPTION_REPORT = 'wpds_asset_url_migration_report';

	/** @var array<string,string> Cache rel-path -> URL trong 1 lan chay (nhieu trang dung chung 1 anh). */
	private static $resolved = array();

	public static function maybe_run() {
		if ( (int) get_option( self::OPTION_DONE, 0 ) >= self::VERSION ) {
			return;
		}
		$report = self::run();
		update_option( self::OPTION_DONE, self::VERSION, false );
		update_option( self::OPTION_REPORT, $report, false );
	}

	/**
	 * @return array{pages:int, fixed:int, unresolved:string[]} Bao cao de doi chieu sau khi chay.
	 */
	public static function run() {
		$post_ids = get_posts( array(
			'post_type'        => 'page',
			'post_status'      => 'any',
			'meta_key'         => '_wpds_managed', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- meta rieng cua plugin, danh dau trang do CHINH plugin nay tao, so luong trang nay ti le voi so du an quan ly qua UI (khong phai bang du lieu quy mo lon).
			'meta_value'       => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- xem ghi chu tren.
			'posts_per_page'   => -1,
			'fields'           => 'ids',
			'no_found_rows'    => true,
		) );

		$report = array( 'pages' => 0, 'fixed' => 0, 'unresolved' => array() );
		foreach ( $post_ids as $post_id ) {
			$one = self::fix_page( (int) $post_id );
			if ( $one['fixed'] > 0 ) {
				$report['pages']++;
				$report['fixed'] += $one['fixed'];
			}
			foreach ( $one['unresolved'] as $rel ) {
				if ( ! in_array( $rel, $report['unresolved'], true ) ) {
					$report['unresolved'][] = $rel;
				}
			}
		}
		return $report;
	}

	/** @return array{fixed:int, unresolved:string[]} */
	private static function fix_page( $post_id ) {
		$page_key = (string) get_post_meta( $post_id, '_wpds_page_key', true );
		$version  = (string) get_post_meta( $post_id, '_wpds_render_version', true );
		if ( $page_key === '' || $version === '' ) {
			return array( 'fixed' => 0, 'unresolved' => array() );
		}
		$paths      = Version_Manager::version_dir_paths( $page_key, $version );
		$assets_dir = $paths['assets'];

		$ctx = array( 'dir' => $assets_dir, 'unresolved' => array() );

		$fixed = 0;

		// 1) Gia tri dang hien thi cua tung field. Duyet theo _wpds_field_schema thay vi quet mu
		//    toan bo postmeta — tranh dung nham meta cua plugin khac tren cung bai.
		$raw_schema = get_post_meta( $post_id, '_wpds_field_schema', true );
		$schema     = is_string( $raw_schema ) && $raw_schema !== '' ? json_decode( $raw_schema, true ) : array();
		if ( is_array( $schema ) ) {
			foreach ( $schema as $field ) {
				if ( empty( $field['meta_key'] ) ) {
					continue;
				}
				$meta_key = '_wpds_' . $field['meta_key'];
				$value    = get_post_meta( $post_id, $meta_key, true );
				$new      = self::fix_value( $value, $ctx );
				if ( $new !== null ) {
					update_post_meta( $post_id, $meta_key, wp_slash( $new ) );
					$fixed++;
				}
			}
		}

		// 2) + 3) Hai kho JSON. Cung 1 cach xu ly: decode -> di sau -> encode lai neu co doi.
		foreach ( array( Field_REST_Controller::SEED_META, Field_REST_Controller::HISTORY_META ) as $json_meta ) {
			$raw = get_post_meta( $post_id, $json_meta, true );
			if ( ! is_string( $raw ) || $raw === '' ) {
				continue;
			}
			$data = json_decode( $raw, true );
			if ( ! is_array( $data ) ) {
				continue;
			}
			$new = self::fix_value( $data, $ctx );
			if ( $new !== null ) {
				$json = wp_json_encode( $new );
				if ( is_string( $json ) ) {
					update_post_meta( $post_id, $json_meta, wp_slash( $json ) );
					$fixed++;
				}
			}
		}

		return array( 'fixed' => $fixed, 'unresolved' => $ctx['unresolved'] );
	}

	/**
	 * Di sau qua chuoi / mang long nhau (repeater rows, muc lich su...) — tra ve gia tri MOI neu co
	 * thay doi, null neu khong doi gi (de nguoi goi biet khi nao khoi phai ghi lai postmeta).
	 */
	private static function fix_value( $value, array &$ctx ) {
		if ( is_string( $value ) ) {
			$new = self::fix_html( $value, $ctx );
			return $new === $value ? null : $new;
		}
		if ( ! is_array( $value ) ) {
			return null;
		}
		$changed = false;
		foreach ( $value as $k => $v ) {
			$new = self::fix_value( $v, $ctx );
			if ( $new !== null ) {
				$value[ $k ] = $new;
				$changed     = true;
			}
		}
		return $changed ? $value : null;
	}

	/** Thay src TUONG DOI trong 1 doan HTML. Chi dung toi <img>/<source> — dung cac the ma Render_Compiler bo qua. */
	private static function fix_html( $html, array &$ctx ) {
		if ( strpos( $html, '<img' ) === false && strpos( $html, '<source' ) === false ) {
			return $html;
		}
		return preg_replace_callback(
			'#(<(?:img|source)\b[^>]*?\bsrc\s*=\s*)(["\'])([^"\']*)\2#i',
			static function ( $m ) use ( &$ctx ) {
				$src = $m[3];
				if ( ! self::is_relative_local_url( $src ) ) {
					return $m[0];
				}
				$rel = self::normalize_relative_path( $src );
				$url = self::resolve( $rel, $ctx['dir'] );
				if ( $url === '' ) {
					if ( ! in_array( $rel, $ctx['unresolved'], true ) ) {
						$ctx['unresolved'][] = $rel;
					}
					return $m[0];
				}
				return $m[1] . $m[2] . esc_url( $url ) . $m[2];
			},
			$html
		);
	}

	/** URL Media Library cua file {assets_dir}/{rel} — so khop bang md5 NOI DUNG, '' neu khong tim thay. */
	private static function resolve( $rel, $assets_dir ) {
		$cache_key = $assets_dir . '|' . $rel;
		if ( isset( self::$resolved[ $cache_key ] ) ) {
			return self::$resolved[ $cache_key ];
		}
		self::$resolved[ $cache_key ] = '';

		$src_file = trailingslashit( $assets_dir ) . ltrim( $rel, '/' );
		if ( ! is_file( $src_file ) ) {
			return '';
		}
		$hash = md5_file( $src_file );
		if ( ! $hash ) {
			return '';
		}

		$name = pathinfo( wp_basename( $rel ), PATHINFO_FILENAME );
		if ( $name === '' ) {
			return '';
		}
		$size = filesize( $src_file );

		global $wpdb;
		// LIKE '%{ten}%' — CO Y khong rang buoc phan duoi file. WordPress khong chi them hau to
		// chong trung ("sneaker.svg" -> "sneaker-6.svg"), no con DOI DUOI theo mime that su qua
		// wp_check_filetype_and_ext(): "images/logo.png" o day thuc chat la anh JPEG nen vao Media
		// Library thanh "logo-7.jpg". Rang buoc duoi file (bug ban dau cua ham nay) lam truot dung
		// truong hop do. Loc tho o SQL, chot bang kich thuoc + md5 ben duoi nen khong so nham.
		$like = '%' . $wpdb->esc_like( $name ) . '%';
		$ids  = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tim lai attachment theo ten file trong _wp_attached_file, khong co API core nao lam viec nay (chi chay 1 lan luc migrate URL asset, tan suat rat thap).
			$wpdb->prepare(
				"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value LIKE %s ORDER BY post_id DESC LIMIT 200",
				$like
			)
		);
		foreach ( (array) $ids as $attachment_id ) {
			$file = get_attached_file( (int) $attachment_id );
			// So kich thuoc truoc: re hon md5 nhieu, loai gan het ung vien trong 1 phep so sanh.
			if ( ! $file || ! is_file( $file ) || filesize( $file ) !== $size || md5_file( $file ) !== $hash ) {
				continue;
			}
			$url = wp_get_attachment_url( (int) $attachment_id );
			if ( $url ) {
				self::$resolved[ $cache_key ] = $url;
				return $url;
			}
		}
		return '';
	}

	/** Ban sao cua Render_Compiler::is_relative_local_url() — 2 class khong chia se duoc vi ben do la private instance method. */
	private static function is_relative_local_url( $url ) {
		$url = trim( $url );
		if ( $url === '' ) {
			return false;
		}
		if ( preg_match( '#^([a-z][a-z0-9+.-]*:)?//#i', $url ) ) {
			return false;
		}
		if ( preg_match( '#^(data|mailto|tel|javascript):#i', $url ) ) {
			return false;
		}
		return strpos( $url, '#' ) !== 0 && strpos( $url, '/' ) !== 0;
	}

	/** Ban sao cua Render_Compiler::normalize_relative_path(). */
	private static function normalize_relative_path( $url ) {
		$url = ltrim( $url, '/' );
		while ( strpos( $url, './' ) === 0 ) {
			$url = substr( $url, 2 );
		}
		return $url;
	}
}
