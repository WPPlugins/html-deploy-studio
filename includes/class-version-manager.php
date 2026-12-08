<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * V3: KHONG con khai niem "1 theme rieng cho 1 lan deploy" — moi lan deploy gan voi DUNG 1 TRANG
 * (page_key = _wpds_page_key), sinh ra 1 thu muc version rieng trong uploads/html-deploy-studio/
 * (versions/{page_key}/{version}/render/ + deployed/{page_key}/{version}/assets/, xem
 * Render_Compiler + Deploy_Engine). Rollback tro thanh doi con tro postmeta (_wpds_deploy_id +
 * _wpds_render_version) tren DUNG trang do — KHONG con switch_theme() gi ca, nen rollback 1 trang
 * khong con anh huong bat ky trang/theme nao khac cua site (khac han ban truoc, luc rollback =
 * doi theme dang chay cua CA SITE).
 *
 * Danh doi: moi phien ban deploy thanh cong chiem 1 thu muc rieng, tich luy dan theo thoi gian —
 * can co co che don dep (giu lai N ban gan nhat CHO TUNG TRANG, version dang duoc trang do hien
 * thi LUON duoc giu bat ke cu den dau).
 */
class Version_Manager {

	const DEFAULT_RETENTION = 5;

	/** Sua duoc qua the "Sao lưu phiên bản" cua trang Settings (08-2026, ban moi don gian — xem
	 *  Admin_Pages::render_settings()/Plugin::handle_save_settings_submit()); trang Settings 8-tab
	 *  CU tung co field nay o tab Backup da bi xoa hoan toan 09-2026, roi Settings duoc them lai gon
	 *  hon voi DUNG 1 the cho gia tri nay, khong doi ten option/key. Doc option truc tiep (khong cache
	 *  tinh) vi day chi goi luc cleanup sau deploy, khong phai hot path. */
	public static function retention_count() {
		$settings = get_option( 'wpds_settings' );
		$value    = is_array( $settings ) && isset( $settings['version_retention'] ) ? (int) $settings['version_retention'] : 0;
		return $value > 0 ? min( 50, max( 1, $value ) ) : self::DEFAULT_RETENTION;
	}

	/** Thu muc goc chua recipe JSON (page.json) cua tung phien ban (chi doc noi bo, khong bao gio truy cap qua URL — xem .htaccess "Deny from all" duoc tao cung luc voi thu muc nay trong Deploy_Engine::ensure_storage_dirs()). */
	public static function render_base_dir() {
		$upload_dir = wp_upload_dir();
		$folder     = 'html-deploy-studio';
		return trailingslashit( $upload_dir['basedir'] ) . $folder . '/versions';
	}

	/** Thu muc goc chua asset tinh (css/js/fonts/images/videos) — CO the truy cap qua URL binh thuong, xem wpds_asset_url(). */
	public static function assets_base_dir() {
		$upload_dir = wp_upload_dir();
		$folder     = 'html-deploy-studio';
		return trailingslashit( $upload_dir['basedir'] ) . $folder . '/deployed';
	}

	/** URL goc (khong phai duong dan dia) toi thu muc asset tinh — dung boi wpds_asset_url() trong
	 *  wpds-render-functions.php. */
	public static function assets_base_url() {
		$upload_dir = wp_upload_dir();
		$folder     = 'html-deploy-studio';
		return trailingslashit( $upload_dir['baseurl'] ) . $folder . '/deployed';
	}

	/** @return array{render:string,assets:string} Duong dan tuyet doi tren dia cua 1 version cu the thuoc 1 trang cu the. */
	public static function version_dir_paths( $page_key, $version ) {
		return array(
			'render' => trailingslashit( self::render_base_dir() ) . $page_key . '/' . $version . '/render',
			'assets' => trailingslashit( self::assets_base_dir() ) . $page_key . '/' . $version . '/assets',
		);
	}

	private static function version_exists( $page_key, $version ) {
		$paths = self::version_dir_paths( $page_key, $version );
		return is_dir( $paths['render'] ) || is_dir( $paths['assets'] );
	}

	/**
	 * Sinh 1 chuoi version DUY NHAT cho 1 lan deploy CUA DUNG 1 TRANG ($page_key) — cung 1 chuoi
	 * nay duoc dung lam gia tri cot `version` trong wp_wpds_deploys VA lam ten thu muc tren dia,
	 * giup doi chieu bang mat giua DB row va thu muc khi debug, khong can tra bang.
	 */
	public static function generate_version( $page_key ) {
		$version = 'v' . gmdate( 'YmdHis' ) . '-' . wp_generate_password( 4, false, false );

		// Cuc ky hiem khi trung (2 deploy CUA CUNG 1 TRANG trong cung 1 giay VA trung ca 4 ky tu
		// ngau nhien) — phong ho bang cach lap them hau to cho toi khi chac chan chua ton tai thu
		// muc render/assets nao trung CUA DUNG TRANG NAY (khong con la kiem tra toan cuc nhu ban
		// truoc, vi gio moi trang co khong gian ten rieng, pham vi va bar an toan con thap hon).
		while ( self::version_exists( $page_key, $version ) ) {
			$version .= '-' . wp_generate_password( 2, false, false );
		}

		return $version;
	}

	/**
	 * Xoa thu muc version cua cac ban deploy THANH CONG cu hon N ban gan nhat CUA DUNG 1 TRANG
	 * (tinh theo thu tu id DESC), TRU version dang duoc trang do hien thi ($current_deploy_id) —
	 * goi SAU khi 1 deploy moi cua trang do thanh cong. Chi doi status DB tu 'success' sang
	 * 'archived' (van giu lich su/log), KHONG dong gi den post — post duoc tai su dung qua
	 * _wpds_page_key giua cac lan deploy, chi CON TRO version hien thi (_wpds_deploy_id) doi.
	 */
	public static function cleanup_old_versions( $page_key, $current_deploy_id ) {
		$keep = self::retention_count();
		$rows = DB::get_success_versions_for_page( $page_key );

		$kept = 0;
		foreach ( $rows as $row ) {
			if ( (int) $row->id === (int) $current_deploy_id ) {
				continue; // version dang hien thi cua CHINH trang nay luon duoc giu, khong tinh vao quota N ban.
			}
			$kept++;
			if ( $kept <= $keep ) {
				continue;
			}
			if ( $row->status === 'success' ) {
				self::delete_version_dir( $page_key, $row->version );
				DB::update( $row->id, array( 'status' => 'archived' ) );
			}
		}
	}

	/**
	 * Xoa thu muc render/ + assets/ tren dia cua 1 version cu the thuoc 1 trang cu the — dung rieng
	 * ca khi goi tu cleanup tu dong lan khi admin bam "Xoa" thu cong cho 1 dong trong Deploy Logs.
	 */
	public static function delete_version_dir( $page_key, $version ) {
		if ( $page_key === '' || $version === '' ) {
			return false;
		}
		$paths       = self::version_dir_paths( $page_key, $version );
		$deleted_any = false;
		foreach ( $paths as $dir ) {
			if ( ! is_dir( $dir ) ) {
				continue;
			}
			self::rrmdir( $dir );
			$deleted_any = true;
			// Don luon thu muc cha {page_key}/{version}/ neu day la nhanh con cuoi cung con lai —
			// @rmdir() im lang bo qua neu thu muc chua rong (nhanh con kia — render/ hoac assets/ —
			// van chua den luot xoa trong vong lap nay), khong gay loi gi ca.
			@rmdir( dirname( $dir ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir, WordPress.PHP.NoSilencedErrors -- thu muc rong cua chinh plugin trong uploads/, khong can WP_Filesystem cho thao tac cuc bo nay.
		}
		return $deleted_any;
	}

	/**
	 * Xoa TOAN BO thu muc version (render + assets) cua TAT CA lan deploy 'success'/'archived' cua
	 * 1 trang — dung khi Xoa 1 Project (xem Admin_Pages::render_projects()), goi TRUOC
	 * DB::delete_by_page_key() cua CUNG trang do (xoa thu muc tren dia truoc, xoa dong log DB sau —
	 * neu lam nguoc lai va co loi filesystem giua chung se mat het dau vet de don tay sau).
	 */
	public static function delete_all_versions_for_page( $page_key ) {
		if ( $page_key === '' ) {
			return;
		}
		foreach ( DB::get_success_versions_for_page( $page_key ) as $row ) {
			self::delete_version_dir( $page_key, $row->version );
		}
	}

	/**
	 * Khoi phuc 1 TRANG ve 1 lan deploy cu cua CHINH trang do — CHI can doi con tro postmeta
	 * (_wpds_deploy_id + _wpds_render_version) tren dung post ($post_id), thu muc version van con
	 * nguyen tren dia (moi version la 1 thu muc rieng, khong bi ghi de). KHONG dung lai/tao lai
	 * page, KHONG dong cham gi den theme/trang khac cua site — day la khac biet co ban so voi ban
	 * truoc (rollback tung la switch_theme() anh huong toan site).
	 */
	public static function rollback( $deploy_id, $post_id ) {
		$row = DB::get( $deploy_id );
		if ( ! $row ) {
			return array(
				'success' => false,
				'error'   => sprintf( 'Không tìm thấy bản deploy #%d.', (int) $deploy_id ),
			);
		}
		if ( ! in_array( $row->status, array( 'success', 'archived' ), true ) ) {
			return array(
				'success' => false,
				'error'   => 'Chỉ có thể khôi phục về bản deploy đã từng thành công.',
			);
		}
		if ( empty( $row->page_key ) ) {
			return array( 'success' => false, 'error' => 'Bản deploy này không có dữ liệu trang hợp lệ (dữ liệu cũ, trước bản plugin hỗ trợ versioning theo từng trang).' );
		}

		// Doi chieu page_key cua deploy voi DUNG post dang duoc yeu cau khoi phuc — chan truong
		// hop admin lo bam nham nut Khoi phuc o 1 dong deploy KHONG thuoc ve trang dang xem.
		$current_page_key = get_post_meta( $post_id, '_wpds_page_key', true );
		if ( $current_page_key === '' || $current_page_key !== $row->page_key ) {
			return array( 'success' => false, 'error' => 'Bản deploy này không thuộc về trang đang chọn — từ chối khôi phục để tránh nhầm lẫn.' );
		}

		$paths = self::version_dir_paths( $row->page_key, $row->version );
		if ( ! is_dir( $paths['render'] ) ) {
			return array(
				'success' => false,
				'error'   => 'Thư mục nội dung của phiên bản này không còn trên server (có thể đã bị dọn dẹp tự động do vượt số phiên bản giữ lại) — không thể khôi phục.',
			);
		}

		update_post_meta( $post_id, '_wpds_deploy_id', $deploy_id );
		update_post_meta( $post_id, '_wpds_render_version', $row->version );

		if ( $row->status === 'archived' ) {
			// Dang dung lai ban nay -> khong con "da luu tru", dua ve success de thong ke/hien thi dung.
			DB::update( $deploy_id, array( 'status' => 'success' ) );
		}

		return array( 'success' => true, 'version' => $row->version );
	}

	/** Xoa de quy 1 thu muc — PHP khong co ham dung san cho viec nay (giong Deploy_Engine::rrmdir,
	 *  tach rieng ban sao o day vi Version_Manager can dung doc lap, khong muon phu thuoc cheo
	 *  giua 2 class chi vi 1 ham tien ich noi bo). */
	private static function rrmdir( $dir ) {
		if ( ! is_dir( $dir ) ) {
			return;
		}
		$items = new \RecursiveIteratorIterator(
			new \RecursiveDirectoryIterator( $dir, \RecursiveDirectoryIterator::SKIP_DOTS ),
			\RecursiveIteratorIterator::CHILD_FIRST
		);
		foreach ( $items as $item ) {
			if ( $item->isDir() ) {
				rmdir( $item->getPathname() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- thu muc tam cua chinh plugin trong uploads/, khong phai file core/theme/plugin can WP_Filesystem.
			} else {
				wp_delete_file( $item->getPathname() );
			}
		}
		rmdir( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- xem tren.
	}
}
