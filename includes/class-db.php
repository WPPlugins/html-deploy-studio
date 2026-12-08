<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bảng lưu lịch sử deploy — nền tảng chung cho Dashboard (thống kê), Logs, Version Control
 * và Rollback (mỗi dòng giữ đường dẫn snapshot theme .zip đã chụp trước khi ghi đè).
 */
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- CA CLASS nay chi thao tac tren 2 bang RIENG cua plugin (wpds_deploys/wpds_newsletter_subscribers, khong phai bang WordPress core), khong co API cua $wpdb hay WP_Query nao thay the duoc — day CHINH LA muc dich cua class (lop truy cap DB DUY NHAT, moi noi khac trong plugin goi qua DB::*() chu khong tu viet SQL rieng). Moi ten bang deu qua self::table() (co san $wpdb->prefix, khong phai input nguoi dung), moi gia tri dong DEU qua $wpdb->prepare() voi placeholder %s/%d (xem tung ham). KHONG dung wp_cache_*() vi day la du lieu Dashboard/Deploy History chi doc trong man hinh admin, tan suat truy van thap, cache them lam phuc tap ma khong co loi ich do luong duoc (KHONG co benchmark nao cho thay day la diem nghen).
class DB {

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'wpds_deploys';
	}

	public static function migrate() {
		global $wpdb;
		$table_name      = self::table();
		$charset_collate = $wpdb->get_charset_collate();

		// page_key (them o ban V3, xem class-render-compiler.php): khong con khai niem "1 deploy =
		// 1 theme rieng" nua — moi deploy giờ gan voi DUNG 1 trang (_wpds_page_key cua post), can
		// cot nay de Version_Manager doi chieu/don dep phien ban theo TUNG TRANG thay vi theo theme
		// dang active cua ca site. theme_slug/theme_snapshot_path/previous_theme_snapshot_path GIU
		// NGUYEN trong schema (khong xoa/rename, tranh rui ro migration) nhung code moi KHONG con
		// ghi vao theme_slug nua — cac cot nay chi con y nghia lich su cho cac deploy tu truoc ban V3.
		//
		// deploy_mode/deploy_options_json (them o Phase 1 "HTML Deploy Studio", WPDS_DB_VERSION 2.1.0):
		// CHI la du lieu Plugin::handle_deploy_submit() ghi lai sau khi Deploy_Engine::deploy() da
		// chay xong (xem class-plugin.php) — Deploy_Engine KHONG biet gi ve 2 cot nay, deploy_mode
		// hien tai luon la 'landing_page' (che do 'website' — sinh Theme WordPress tu dong — chua
		// duoc cai dat, se lam o phase rieng sau) va deploy_options_json chi luu LUA CHON cua nguoi
		// dung de phase Dynamic Engine/Shortcode Engine sau nay doc lai, CHUA co xu ly gi thuc te.
		$sql = "CREATE TABLE {$table_name} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			version VARCHAR(50) NOT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'pending',
			author_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			page_key VARCHAR(191) NOT NULL DEFAULT '',
			theme_slug VARCHAR(191) NOT NULL DEFAULT '',
			theme_snapshot_path VARCHAR(500) NOT NULL DEFAULT '',
			previous_theme_snapshot_path VARCHAR(500) NOT NULL DEFAULT '',
			deploy_mode VARCHAR(20) NOT NULL DEFAULT 'landing_page',
			deploy_options_json LONGTEXT NULL,
			deploy_option_config_json LONGTEXT NULL,
			counts_json LONGTEXT NULL,
			warnings_json LONGTEXT NULL,
			errors_json LONGTEXT NULL,
			manifest_json LONGTEXT NULL,
			duration_ms BIGINT UNSIGNED NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY status (status),
			KEY page_key (page_key),
			KEY deploy_mode (deploy_mode)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	public static function insert( array $data ) {
		global $wpdb;
		$wpdb->insert( self::table(), $data );
		return (int) $wpdb->insert_id;
	}

	public static function update( $id, array $data ) {
		global $wpdb;
		return $wpdb->update( self::table(), $data, array( 'id' => (int) $id ) );
	}

	public static function get( $id ) {
		global $wpdb;
		$table = self::table();
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", (int) $id ) );
	}

	public static function get_latest( $limit = 20 ) {
		global $wpdb;
		$table = self::table();
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} ORDER BY id DESC LIMIT %d", (int) $limit ) );
	}

	/** Lay nhieu dong deploy theo id trong 1 truy van (thay the vong lap goi get() tung id rieng le — dung cho Project_Grouper gom nhom nhieu trang trong 1 project). */
	public static function get_many( array $ids ) {
		global $wpdb;
		$ids = array_values( array_unique( array_map( 'intval', $ids ) ) );
		if ( empty( $ids ) ) {
			return array();
		}
		$table        = self::table();
		// $placeholders la chuoi "%d,%d,%d..." SINH DONG theo so luong $ids (ky thuat chuan cua
		// WordPress cho WHERE id IN (...) voi so luong tham so thay doi) — PHPCS khong lan duoc %d
		// nam trong bien $placeholders (chi thay {$placeholders} duoi dang bien, khong phai chuoi
		// %d/%s TINH trong code nguon) nen bao "khong thay placeholder hop le", du $ids VAN duoc
		// truyen dung qua $wpdb->prepare() nhu moi %d rieng le.
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$rows         = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE id IN ({$placeholders})", $ids ) ); // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- xem ghi chu tren.
		$by_id        = array();
		foreach ( $rows as $row ) {
			$by_id[ (int) $row->id ] = $row;
		}
		return $by_id;
	}

	public static function count_by_status( $status ) {
		global $wpdb;
		$table = self::table();
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE status = %s", $status ) );
	}

	public static function count_all() {
		global $wpdb;
		$table = self::table();
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
	}

	/** Dem so deploy theo deploy_mode ('landing_page'|'website') — dung cho Dashboard. */
	public static function count_by_mode( $mode ) {
		global $wpdb;
		$table = self::table();
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE deploy_mode = %s", $mode ) );
	}

	/**
	 * Dem so deploy co created_at nam trong [$start, $end) — dung cho trend "hom nay vs hom qua"
	 * (Dashboard). $start/$end la chuoi 'Y-m-d H:i:s' theo GIO SITE (current_time('mysql')/
	 * current_time('Y-m-d')) do noi goi tu tinh va truyen vao — created_at cung duoc ghi bang
	 * current_time('mysql') luc insert (xem Deploy_Engine::deploy()), nen so sanh truc tiep,
	 * KHONG can CONVERT_TZ. $status = null nghia la dem tat ca status.
	 */
	public static function count_between( $start, $end, $status = null ) {
		global $wpdb;
		$table = self::table();
		if ( $status !== null ) {
			return (int) $wpdb->get_var( $wpdb->prepare(
				"SELECT COUNT(*) FROM {$table} WHERE created_at >= %s AND created_at < %s AND status = %s",
				$start, $end, $status
			) );
		}
		return (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM {$table} WHERE created_at >= %s AND created_at < %s",
			$start, $end
		) );
	}

	/**
	 * Dem so deploy thanh cong/that bai THEO TUNG NGAY trong N ngay gan nhat (tinh ca hom nay) —
	 * dung cho bieu do cot (Dashboard). CHI tra ve cac ngay THUC SU co it nhat 1 deploy — ngay nao
	 * khong co deploy se KHONG xuat hien trong ket qua, noi goi PHAI tu dien 0 cho du N ngay lien
	 * tuc (xem Admin_Pages::render_dashboard()).
	 */
	public static function count_daily_by_status( $days = 7 ) {
		global $wpdb;
		$table = self::table();
		$since = gmdate( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) ) - ( ( (int) $days - 1 ) * DAY_IN_SECONDS ) ) . ' 00:00:00';
		return $wpdb->get_results( $wpdb->prepare(
			"SELECT DATE(created_at) AS day,
			        SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) AS success,
			        SUM(CASE WHEN status = 'failed'  THEN 1 ELSE 0 END) AS failed,
			        COUNT(*) AS total
			 FROM {$table}
			 WHERE created_at >= %s
			 GROUP BY DATE(created_at)
			 ORDER BY day ASC",
			$since
		) );
	}

	/** Thoi gian build trung binh (ms) cua N lan deploy THANH CONG gan nhat — proxy "Performance" DUY NHAT co that trong plugin nay, khong phai diem hieu nang trang thuc te. */
	public static function avg_duration_ms( $limit = 50 ) {
		global $wpdb;
		$table = self::table();
		$avg   = $wpdb->get_var( $wpdb->prepare(
			"SELECT AVG(duration_ms) FROM ( SELECT duration_ms FROM {$table} WHERE status = 'success' ORDER BY id DESC LIMIT %d ) t",
			(int) $limit
		) );
		return $avg !== null ? (float) $avg : null;
	}

	/**
	 * Ban "theo khoang thoi gian" cua avg_duration_ms() — thoi gian build TB (ms) cua cac deploy
	 * THANH CONG co created_at trong [$start, $end). Tra ve null neu khong co deploy thanh cong
	 * nao trong khoang (KHONG bia so 0) — dung de so sanh trend "hom nay vs hom qua", nhung xem
	 * ghi chu o Admin_Pages::render_dashboard() ve viec CHI hien trend nay khi ca 2 khoang deu co
	 * du lieu (1 mau don le khong phai 1 "xu huong" dang tin).
	 */
	public static function avg_duration_ms_between( $start, $end ) {
		global $wpdb;
		$table = self::table();
		$avg   = $wpdb->get_var( $wpdb->prepare(
			"SELECT AVG(duration_ms) FROM {$table} WHERE status = 'success' AND created_at >= %s AND created_at < %s",
			$start, $end
		) );
		return $avg !== null ? (float) $avg : null;
	}

	/**
	 * Danh sach cac ban deploy 'success' hoac 'archived' (da tung thanh cong, ke ca ban da bi
	 * Version_Manager don dep thu muc tren dia) — dung cho ca 2 viec: Version_Manager quyet dinh
	 * ban nao vuot quota can don, va Logs_Table hien nut "Khoi phuc" dung cho tung dong.
	 */
	public static function get_success_versions() {
		global $wpdb;
		$table = self::table();
		return $wpdb->get_results( "SELECT * FROM {$table} WHERE status IN ('success','archived') ORDER BY id DESC" );
	}

	/** Giong get_success_versions() nhung loc rieng theo 1 trang ($page_key = _wpds_page_key cua post) — dung cho Version_Manager::cleanup_old_versions() ban V3 (moi trang tu quan ly quota phien ban rieng). */
	public static function get_success_versions_for_page( $page_key ) {
		global $wpdb;
		$table = self::table();
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE page_key = %s AND status IN ('success','archived') ORDER BY id DESC", $page_key ) );
	}

	/**
	 * 09-2026, theo yeu cau redesign tab Overview cua Project Detail (khoi "Hoạt động gần đây") — khac
	 * get_success_versions_for_page() o cho lay CA status 'failed'/'pending' (khong chi 'success'/
	 * 'archived'), vi 1 lan deploy loi van la 1 "hoat dong" that su nguoi dung can thay trong timeline,
	 * khong chi cac ban thanh cong. $limit gioi han so dong (feed chi can vai dong gan nhat).
	 */
	public static function get_versions_for_page( $page_key, $limit = 20 ) {
		global $wpdb;
		$table = self::table();
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE page_key = %s ORDER BY id DESC LIMIT %d", $page_key, (int) $limit ) );
	}

	/** Xoa TOAN BO dong deploy cua 1 trang — dung khi Xoa 1 Project (xem Admin_Pages::render_projects()), CHAY SAU khi Version_Manager::delete_all_versions_for_page() da don xong thu muc tren dia cua CUNG trang do. */
	public static function delete_by_page_key( $page_key ) {
		global $wpdb;
		if ( $page_key === '' ) {
			return 0;
		}
		$table = self::table();
		return (int) $wpdb->delete( $table, array( 'page_key' => $page_key ) );
	}

	/** Xoa vinh vien DUY NHAT 1 dong deploy theo id — dung khi admin bam "Xoá" 1 phiên bản cụ thể trong Deploy History (khác delete_by_page_key() xoá CẢ TRANG). */
	public static function delete( $id ) {
		global $wpdb;
		return (int) $wpdb->delete( self::table(), array( 'id' => (int) $id ) );
	}

	/**
	 * Truy van 1 TRANG ket qua CO LOC/TIM KIEM/PHAN TRANG THAT — dung cho man Deploy History (08-2026,
	 * redesign theo mockup khach hang gui: o tim kiem "theo trang, ID, người deploy" + loc trang thai +
	 * khoang thoi gian + phan trang server-side, thay cho get_latest(50) cu (luon dung 50 dong dau,
	 * KHONG loc/tim/phan trang gi ca).
	 *
	 * page_key (luu tren dong deploy) KHONG phai la tieu de trang con nguoi doc duoc — can doi chieu
	 * ve DUNG post qua postmeta._wpds_page_key de tim theo "trang" co nghia. Dung 1 bang dan xuat
	 * (derived table) LEFT JOIN thay vi JOIN thang vao wp_postmeta — postmeta von KHONG co UNIQUE
	 * constraint tren (meta_key,meta_value), JOIN thang co the nhan ban dong neu du lieu bi trung
	 * (khong nen xay ra theo thiet ke, nhung an toan hon la gia dinh).
	 *
	 * @param array $args {
	 *     @type string $search      Tim theo tieu de trang / ten nguoi deploy / ID (LIKE, khop 1 phan).
	 *     @type string $status      ''|'all' = tat ca; nguoc lai loc DUNG 1 status.
	 *     @type string $date_from   'Y-m-d' hoac '' — bo qua neu rong.
	 *     @type string $date_to     'Y-m-d' hoac '' — bo qua neu rong (INCLUSIVE ca ngay do).
	 *     @type int    $per_page    So dong/trang.
	 *     @type int    $paged       Trang hien tai (1-indexed).
	 * }
	 * @return array { items: array<object> (co them ->resolved_post_id/->resolved_title), total: int }
	 */
	public static function query_history( array $args ) {
		global $wpdb;
		$table = self::table();

		$search    = isset( $args['search'] ) ? trim( (string) $args['search'] ) : '';
		$status    = isset( $args['status'] ) ? (string) $args['status'] : '';
		$date_from = isset( $args['date_from'] ) ? (string) $args['date_from'] : '';
		$date_to   = isset( $args['date_to'] ) ? (string) $args['date_to'] : '';
		$per_page  = isset( $args['per_page'] ) ? max( 1, min( 100, (int) $args['per_page'] ) ) : 10;
		$paged     = isset( $args['paged'] ) ? max( 1, (int) $args['paged'] ) : 1;

		$joins  = "LEFT JOIN ( SELECT meta_value AS page_key, post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wpds_page_key' ) pk ON pk.page_key = d.page_key
		           LEFT JOIN {$wpdb->posts} p ON p.ID = pk.post_id
		           LEFT JOIN {$wpdb->users} u ON u.ID = d.author_id";
		$where  = array( '1=1' );
		$params = array();

		if ( $search !== '' ) {
			$like     = '%' . $wpdb->esc_like( $search ) . '%';
			$where[]  = '( p.post_title LIKE %s OR u.display_name LIKE %s OR d.id LIKE %s )';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}
		if ( $status !== '' && $status !== 'all' ) {
			$where[]  = 'd.status = %s';
			$params[] = $status;
		}
		if ( $date_from !== '' ) {
			$where[]  = 'd.created_at >= %s';
			$params[] = $date_from . ' 00:00:00';
		}
		if ( $date_to !== '' ) {
			// INCLUSIVE: cong 1 ngay roi dung "<" thay vi "<=" — tranh bo sot cac dong tao trong dung
			// ngay $date_to nhung sau 00:00:00 (vd deploy luc 23:50 ngay $date_to).
			$where[]  = 'd.created_at < DATE_ADD(%s, INTERVAL 1 DAY)';
			$params[] = $date_to . ' 00:00:00';
		}
		$where_sql = implode( ' AND ', $where );

		// $count_sql/$select_sql duoi day CHI chua ten bang/cot co dinh + placeholder %s/%d (khong
		// bao gio noi truc tiep gia tri nguoi dung) — moi gia tri dong ($search/$status/$date_from/
		// $date_to/$per_page/$offset) DEU di qua $wpdb->prepare() voi mang $params/$select_params o
		// duoi, khong bao gio interpolate thang vao chuoi SQL. PHPCS khong lan duoc bien $count_sql/
		// $select_sql duoc GHEP TU CAC PLACEHOLDER (khong phai tu du lieu tho) nen bao false-positive
		// — theo dung huong dan cua WordPress.org (khong "vong tranh" false-positive, reviewer se tu
		// xac nhan), giu nguyen cau truc parameterized-query chuan nay va chi ghi chu ro thay vi sua
		// lai theo huong kem an toan/kem ro rang hon chi de qua duoc sniff.
		$count_sql = "SELECT COUNT(DISTINCT d.id) FROM {$table} d {$joins} WHERE {$where_sql}";
		$total     = (int) ( empty( $params ) ? $wpdb->get_var( $count_sql ) : $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- xem ghi chu tren; nhanh $params rong khong co placeholder nao trong $where_sql (luon dung "1=1") nen khong can prepare().

		$offset     = ( $paged - 1 ) * $per_page;
		$select_sql = "SELECT d.*, p.ID AS resolved_post_id, p.post_title AS resolved_title
		               FROM {$table} d {$joins}
		               WHERE {$where_sql}
		               ORDER BY d.id DESC
		               LIMIT %d OFFSET %d";
		$select_params = array_merge( $params, array( $per_page, $offset ) );
		$items         = $wpdb->get_results( $wpdb->prepare( $select_sql, $select_params ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- xem ghi chu tren $count_sql; $select_sql cung CHI chua placeholder, da qua $wpdb->prepare() dung o day.

		return array( 'items' => $items, 'total' => $total );
	}
}
// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
