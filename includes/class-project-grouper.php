<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gom các trang đã deploy (_wpds_managed=1) thành "Project" — 1 project = 1 website (nhiều trang
 * cùng chung 1 _wpds_project_id) hoặc 1 landing page độc lập. KHÔNG
 * có bảng DB riêng cho khái niệm "project" — project_key luôn được SUY RA (derive) tại thời điểm
 * đọc, không lưu ở đâu cả (xem Open risks trong PLAN). Phase 4, xem
 * ~/.claude/plans/twinkling-churning-milner.md.
 *
 * ĐÍNH CHÍNH ghi chú cũ (từng nói "1 project hôm nay luôn đúng 1 trang, nhánh nhiều-trang KHÔNG
 * THỂ xảy ra") — SAI, đã kiểm lại bằng code + xác nhận trực tiếp trên site production (14/08):
 * project NHIỀU TRANG hoạt động THẬT hôm nay, qua nút "+ Thêm trang" ở Project Detail
 * (Project_Detail: `$add_url` trỏ `wpds-wizard&project_id={project_key}`) → Admin_Pages::
 * render_deploy_wizard() đọc `$_GET['project_id']` → Plugin::handle_deploy_submit() gán TẤT CẢ
 * trang vừa deploy vào ĐÚNG `project_id` đó (Project_Registry::assign()). Deploy_Engine::deploy() cũng đã
 * lặp qua NHIỀU phần tử `manifest['pages']` đúng, aggregate lỗi/thành công riêng từng trang (2 "bug
 * đã sửa" ghi ngay trong class đó xác nhận đường này đã từng chạy thật với > 1 trang/lần gọi).
 *
 * CẬP NHẬT (08-2026): giới hạn "1 lần upload = đúng 1 trang" ghi ở trên KHÔNG còn đúng nữa — xem
 * Html_Import_Engine::locate_html_files() (số nhiều, thay cho locate_html_file() số ít cũ). Từ giờ 1
 * file .zip chứa NHIỀU file .html/.htm ở cùng 1 cấp (gốc, hoặc trong 1 thư mục con duy nhất) sẽ tự
 * động ra NHIỀU trang trong CÙNG 1 lần upload/1 project — không còn cần "+ Thêm trang" từng trang một
 * nữa (dù cách đó vẫn hoạt động bình thường, không bị thay thế). Quy tắc "mơ hồ thì từ chối, không tự
 * đoán" vẫn giữ nguyên tinh thần cũ — chỉ áp dụng ở tầng chọn THƯ MỤC (≥2 thư mục con đều có .html thì
 * từ chối), không còn áp dụng ở tầng chọn FILE (nhiều .html trong CÙNG 1 thư mục nay được chấp nhận
 * hết, không phải chọn đúng 1). Việc "tự nối link giữa các trang" (href="gioi-thieu.html" trỏ đúng
 * URL WordPress của trang kia) CHƯA làm — đó là bước riêng, kế tiếp.
 */
class Project_Grouper {

	/**
	 * Toàn bộ project, đã gom nhóm + batch query (không N+1) — dùng cho Projects grid/Dashboard.
	 * Mỗi project: project_key, type ('website' nếu > 1 trang, ngược lại 'landing_page'), title, pages (mỗi
	 * page: post_id/page_key/deploy_row/version/assets), page_count, created_at.
	 */
	public static function get_all_projects() {
		// Lay full WP_Post (khong 'fields'=>'ids') de WP_Query tu prime postmeta cache cho TOAN BO
		// bai viet trong 1 truy van phu — tranh N+1 khi doc _wpds_page_key/_wpds_deploy_id/... tung
		// post ngay duoi day. 'post_status'=>'any' cua WP KHONG bao gom 'trash' (hanh vi mac dinh cua
		// WP_Query) — liet ke TUONG MINH ca 'trash' o day de card Projects (Phase 4 v2, loc theo
		// Draft/Trash) van thay duoc trang da bi xoa vao thung rac, khong am tham bien mat khoi danh
		// sach.
		$posts = get_posts( array(
			'post_type'      => 'page',
			'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash' ),
			'meta_key'       => '_wpds_managed', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- meta rieng cua plugin, danh dau cac trang do CHINH plugin nay quan ly cho man hinh Projects.
			'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- xem ghi chu tren.
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'no_found_rows'  => true,
		) );

		if ( empty( $posts ) ) {
			return array();
		}

		// Trang chu THAT SU cua site (option chuan cua WordPress, khong phai suy doan) — dung de chon
		// dung 1 trang "dai dien" cho the Project o Projects grid (xem is_front_page duoi + doan chon
		// 'display_page' o cuoi ham). Tinh 1 LAN o day (WP tu cache get_option() qua object cache/DB
		// query 1 lan/request, nhung goi 1 lan o ngoai vong lap van sach hon la goi lai N lan ben trong).
		$front_page_id = ( get_option( 'show_on_front' ) === 'page' ) ? (int) get_option( 'page_on_front' ) : 0;

		$page_rows  = array();
		$deploy_ids = array();
		foreach ( $posts as $post ) {
			$deploy_id    = (int) get_post_meta( $post->ID, '_wpds_deploy_id', true );
			$page_rows[]  = array(
				'post_id'    => $post->ID,
				'page_key'   => get_post_meta( $post->ID, '_wpds_page_key', true ),
				'deploy_id'  => $deploy_id,
				'version'    => get_post_meta( $post->ID, '_wpds_render_version', true ),
				'assets'     => json_decode( get_post_meta( $post->ID, '_wpds_assets', true ), true ),
				'post_date'   => $post->post_date,
				'post_title'  => get_the_title( $post ),
				'post_status' => $post->post_status,
				// ID du an — xem Project_Registry. Rong = trang deploy truoc khi co co che nay.
				'project_id'   => (string) get_post_meta( $post->ID, Project_Registry::META_KEY, true ),
				// 08-2026 (sua bug that: khach hang bao project nhieu trang, sau khi deploy vao
				// Projects thi the hien luon trang "Giới thiệu" thay vi trang chu that "index.html" —
				// xem doan chon 'display_page' o cuoi ham): DUNG option chuan cua WordPress, KHONG
				// doan qua ten file/slug.
				'is_front_page' => ( $front_page_id > 0 && $post->ID === $front_page_id ),
			);
			if ( $deploy_id ) {
				$deploy_ids[] = $deploy_id;
			}
		}

		$deploy_rows = DB::get_many( $deploy_ids );

		$groups = array(); // project_key => [ ...page_rows... ]
		foreach ( $page_rows as $page ) {
			$deploy_row         = isset( $deploy_rows[ $page['deploy_id'] ] ) ? $deploy_rows[ $page['deploy_id'] ] : null;
			$page['deploy_row'] = $deploy_row;

			// ID DU AN THAT (postmeta _wpds_project_id) neu trang da co — day la thu cho phep NHIEU
			// trang thuoc CUNG 1 du an bat ke che do deploy, tuc la deploy them "Gioi thieu"/"Lien he"
			// vao dung du an dang xem. Chua co thi roi ve cach suy ra cu (legacy_project_key) — nho
			// vay site chua chay migration van nhom y het nhu truoc, khong co gi nhay cho.
			$project_key = isset( $page['project_id'] ) && $page['project_id'] !== ''
				? $page['project_id']
				: self::legacy_project_key( $page, $deploy_row );

			$groups[ $project_key ][] = $page;
		}

		$projects = array();
		foreach ( $groups as $project_key => $pages ) {
			usort( $pages, function ( $a, $b ) {
				return strcmp( $b['post_date'], $a['post_date'] );
			} );

			// DANH TINH cua du an (che do, ten) lay tu TRANG GOC — trang cu nhat, tuc trang da khai sinh
			// ra du an. $pages dang xep MOI NHAT TRUOC nen trang goc la phan tu cuoi. (Lay $pages[0] —
			// trang moi nhat — se lam ca du an doi ten moi lan them 1 trang.)
			$anchor = $pages[ count( $pages ) - 1 ];

			// Nhan "Website" khi du an co tu 2 trang tro len (hoac duoc deploy bang ban cu o che do Website),
			// con lai la "Landing Page" — day chi la cach goi, khong phai che do.
			$first_deploy_row = $anchor['deploy_row'];
			$mode             = ( count( $pages ) > 1 || ( $first_deploy_row && 'website' === $first_deploy_row->deploy_mode ) ) ? 'website' : 'landing_page';
			$title            = $anchor['post_title'];

			$created_at = $pages[0]['post_date'];
			foreach ( $pages as $p ) {
				if ( $p['post_date'] < $created_at ) {
					$created_at = $p['post_date'];
				}
			}

			// "status" cua CA project — 1 trong cac status THAT cua WordPress (publish/draft/pending/
			// private/future/trash), khong phai 1 khai niem rieng cua plugin.
			//
			// BUG DA SUA (14/08, tinh nang Thung rac o tab Pages): truoc day lay thang $pages[0]
			// (trang MOI NHAT). Voi project nhieu trang, chi can bo trang moi nhat vao Thung rac la
			// CA project hien nham thanh "Thung rac" ngoai luoi Projects du cac trang khac van
			// publish binh thuong. Nay: uu tien status cua trang MOI NHAT CHUA bi trash; chi coi ca
			// project la 'trash' khi TAT CA cac trang deu da trash. Voi project 1 trang (thuc te hom
			// nay) hanh vi khong doi — vong lap duoi day dat ngay $pages[0].
			$status = $pages[0]['post_status'];
			foreach ( $pages as $p ) {
				if ( $p['post_status'] !== 'trash' ) {
					$status = $p['post_status'];
					break;
				}
			}

			// "Blog"/"WooCommerce" KHONG PHAI 1 deploy_mode rieng (chi co 'landing_page'|'website') —
			// la 2 trong 12 Deploy_Options::CATALOG co THE duoc bat khi deploy (xem
			// deploy_options_json tren dong DB). Doc THAT tu du lieu da luu, khong suy doan — 1
			// project co has_blog/has_woocommerce = true khi BAT KY trang nao cua no (hom nay luon
			// chi 1) co bat tuong ung tinh nang do.
			$has_blog        = false;
			$has_woocommerce = false;
			foreach ( $pages as $p ) {
				if ( ! $p['deploy_row'] ) {
					continue;
				}
				$opts = json_decode( (string) $p['deploy_row']->deploy_options_json, true );
				if ( is_array( $opts ) ) {
					if ( in_array( 'insert_blog', $opts, true ) ) {
						$has_blog = true;
					}
					if ( in_array( 'insert_woocommerce', $opts, true ) ) {
						$has_woocommerce = true;
					}
				}
			}

			// 'display_page': trang DUNG DE THE HIEN card cua project o Projects grid (thumbnail/link
			// "Chi tiết", xem Admin_Pages::render_project_card()) — 08-2026, sua bug that o tren. Uu
			// tien trang chu THAT SU (is_front_page) neu co; KHONG co (project chua tung chon trang
			// chu, hoac project 1-trang cu truoc tinh nang nay) thi roi ve $pages[0] y HET truoc gio —
			// 0 thay doi hanh vi cho moi project cu. CO CHU DICH KHONG doi thu tu/sap xep cua CHINH
			// mang $pages (van giu nguyen newest-first cho "Trang trong dự án" o Chi tiết dự án, va
			// cho $anchor/"trang goc" — xem BUG DA SUA ngay phia tren — dua vao dung thu tu nay).
			$display_page = $pages[0];
			foreach ( $pages as $p ) {
				if ( ! empty( $p['is_front_page'] ) ) {
					$display_page = $p;
					break;
				}
			}

			$projects[] = array(
				'project_key'      => $project_key,
				'type'             => $mode,
				'title'            => $title,
				'pages'            => $pages,
				'display_page'     => $display_page,
				'page_count'       => count( $pages ),
				'created_at'       => $created_at,
				'status'           => $status,
				'has_blog'         => $has_blog,
				'has_woocommerce'  => $has_woocommerce,
			);
		}

		usort( $projects, function ( $a, $b ) {
			return strcmp( $b['created_at'], $a['created_at'] );
		} );

		return $projects;
	}

	/** Dem so project theo tung nhom filter (Tat ca/Website/Landing Page/Blog/WooCommerce/Draft/Trash) — dung chung cho pill filter (Projects) VA khoi "Thong ke du an" (AI Panel), tranh 2 noi tu dem lai theo 2 cach khac nhau. */
	public static function filter_counts( array $projects ) {
		$counts = array(
			'all'          => 0,
			'website'      => 0,
			'landing_page' => 0,
			'blog'         => 0,
			'woocommerce'  => 0,
			'draft'        => 0,
			'trash'        => 0,
		);
		foreach ( $projects as $p ) {
			// "Tat ca" KHONG tinh project da vao Thung rac — cung tinh than voi danh sach "All" cua
			// WordPress core (chi hien khi bam rieng pill "Thung rac"), khong phai tong toan bo.
			if ( $p['status'] !== 'trash' ) {
				$counts['all']++;
			}
			if ( isset( $counts[ $p['type'] ] ) && $p['status'] !== 'trash' ) {
				$counts[ $p['type'] ]++;
			}
			if ( ! empty( $p['has_blog'] ) && $p['status'] !== 'trash' ) {
				$counts['blog']++;
			}
			if ( ! empty( $p['has_woocommerce'] ) && $p['status'] !== 'trash' ) {
				$counts['woocommerce']++;
			}
			if ( $p['status'] === 'draft' ) {
				$counts['draft']++;
			}
			if ( $p['status'] === 'trash' ) {
				$counts['trash']++;
			}
		}
		return $counts;
	}

	/** 1 project theo project_key — hien tai luon re-derive TOAN BO get_all_projects() roi loc (re o quy mo hien tai, chua co truy van rieng cho 1 project — xem PLAN §Open risks). */
	public static function get_project( $project_key ) {
		foreach ( self::get_all_projects() as $project ) {
			if ( $project['project_key'] === $project_key ) {
				return $project;
			}
		}
		return null;
	}

	/** Tra post_id theo tung page_key trong 1 truy van batch — thay the vong lap get_posts() tung page_key rieng le (xem Logs_Table::resolve_post_id() cho ban khong-batch, van giu nguyen o do vi WP_List_Table da co cache rieng cua no). */
	public static function post_id_map_by_page_key( array $page_keys ) {
		$page_keys = array_values( array_unique( array_filter( $page_keys, function ( $k ) {
			return $k !== '';
		} ) ) );
		if ( empty( $page_keys ) ) {
			return array();
		}
		$posts = get_posts( array(
			'post_type'      => 'page',
			'post_status'    => 'any',
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- meta rieng cua plugin (_wpds_page_key), $page_keys da duoc loc truoc do nen tap gia tri IN() nho.
				array(
					'key'     => '_wpds_page_key',
					'value'   => $page_keys,
					'compare' => 'IN',
				),
			),
			'posts_per_page' => -1,
			'no_found_rows'  => true,
		) );
		$map = array();
		foreach ( $posts as $post ) {
			$key = get_post_meta( $post->ID, '_wpds_page_key', true );
			if ( $key !== '' ) {
				$map[ $key ] = $post->ID;
			}
		}
		return $map;
	}

	/**
	 * Cach SUY RA khoa du an truoc khi co _wpds_project_id — giu nguyen 100% de:
	 *  (1) site chua chay migration van nhom y het nhu cu, khong co gi nhay cho;
	 *  (2) chinh migration dung lai ham nay de gan ID, nho vay danh sach du an sau migration TRUNG
	 *      KHIT voi truoc migration. Neu viet lai logic o 2 noi thi ban do se lech, va cai lech do
	 *      hien ra duoi dang "du an tu nhien tach doi/gop lai" ma khong ai giai thich duoc.
	 */
	public static function legacy_project_key( array $page, $deploy_row ) {
		$mode = $deploy_row ? $deploy_row->deploy_mode : 'landing_page';

		if ( $mode !== 'website' ) {
			return 'page-' . $page['page_key'];
		}
		if ( $deploy_row ) {
			// Trang cu o che do Website chua co _wpds_project_id — gom TAM theo manifest_json GIONG HET
			// (cung 1 lan Deploy_Engine::deploy() ghi y het cho MOI dong trong cung 1 lan goi) + khung
			// 5 phut theo created_at.
			return 'manifest-' . md5( (string) $deploy_row->manifest_json ) . '-' . intdiv( strtotime( $deploy_row->created_at ), 300 );
		}
		return 'page-' . $page['page_key'];
	}

	/** Tong dung luong (byte) thu muc assets/ cua PHIEN BAN DANG DUNG (khong phai toan bo lich su) cua tung trang trong 1 project — CHI goi tu Project Detail, KHONG goi trong vong lap Projects grid (quet dia tren tung trang, ton kem theo so luong). */
	public static function storage_bytes( array $project ) {
		$total = 0;
		foreach ( $project['pages'] as $page ) {
			if ( ! $page['deploy_row'] ) {
				continue;
			}
			$paths  = Version_Manager::version_dir_paths( $page['page_key'], $page['deploy_row']->version );
			$total += self::dir_size( $paths['assets'] );
		}
		return $total;
	}

	/** Tong dung luong (byte) thu muc assets/ cua PHIEN BAN DANG DUNG cua TAT CA trang _wpds_managed=1 — dung cho Dashboard, cache 15 phut (transient) vi phai quet dia toan site, khong phai hot path. */
	public static function dashboard_storage_bytes() {
		$cached = get_transient( 'wpds_dashboard_storage_bytes' );
		if ( $cached !== false ) {
			return (int) $cached;
		}

		$total = 0;
		foreach ( self::get_all_projects() as $project ) {
			$total += self::storage_bytes( $project );
		}

		set_transient( 'wpds_dashboard_storage_bytes', $total, 15 * MINUTE_IN_SECONDS );
		return $total;
	}

	private static function dir_size( $dir ) {
		if ( ! is_dir( $dir ) ) {
			return 0;
		}
		$total = 0;
		$items = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $dir, \RecursiveDirectoryIterator::SKIP_DOTS ) );
		foreach ( $items as $item ) {
			if ( $item->isFile() ) {
				$total += $item->getSize();
			}
		}
		return $total;
	}

	/**
	 * 09-2026, theo yeu cau redesign tab Overview cua Project Detail (khoi "Assets" 2 cot, muon hien
	 * dung luong CHIA THEO LOAI file — Images/CSS/JavaScript/Khác) — QUET THAT cung thu muc assets/
	 * cua tung trang (dung paths['assets'] nhu storage_bytes() da lam, KHONG doan/bia so lieu), bucket
	 * theo phan mo rong file THAT tren dia. Tra ve mang 4 khoa co dinh (bytes) de UI luon co du 4 dong
	 * de ve progress bar dung ty le, ke ca khoa nao = 0.
	 */
	public static function storage_breakdown( array $project ) {
		$buckets = array( 'images' => 0, 'css' => 0, 'js' => 0, 'other' => 0 );
		$image_ext = array( 'jpg', 'jpeg', 'png', 'gif', 'svg', 'webp', 'avif', 'ico', 'bmp' );
		foreach ( $project['pages'] as $page ) {
			if ( ! $page['deploy_row'] ) {
				continue;
			}
			$paths = Version_Manager::version_dir_paths( $page['page_key'], $page['deploy_row']->version );
			$dir   = $paths['assets'];
			if ( ! is_dir( $dir ) ) {
				continue;
			}
			$items = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $dir, \RecursiveDirectoryIterator::SKIP_DOTS ) );
			foreach ( $items as $item ) {
				if ( ! $item->isFile() ) {
					continue;
				}
				$ext = strtolower( $item->getExtension() );
				if ( in_array( $ext, $image_ext, true ) ) {
					$buckets['images'] += $item->getSize();
				} elseif ( $ext === 'css' ) {
					$buckets['css'] += $item->getSize();
				} elseif ( $ext === 'js' ) {
					$buckets['js'] += $item->getSize();
				} else {
					$buckets['other'] += $item->getSize();
				}
			}
		}
		return $buckets;
	}

	/**
	 * 09-2026, theo yeu cau truc tiep kem anh mau "TASK: REDESIGN THE TÀI NGUYÊN / ASSETS TAB" — tab
	 * Tài nguyên can 1 BANG file THAT (ten/loai/dung luong/cap nhat), khong chi tong dung luong theo
	 * bucket nhu storage_breakdown(). Di qua CHINH thu muc assets/ that cua 1 TRANG (dung
	 * RecursiveDirectoryIterator y het storage_breakdown()/dir_size(), KHONG doan/bia so lieu), nhung
	 * GIU LAI tung file thay vi cong don: duong dan tuong doi (dung lam $rel cho wpds_asset_url() —
	 * URL CONG KHAI THAT, dang duoc chinh trang dung de tai css/js/anh, tai su dung cho nut Xem/Tải
	 * xuống thay vi bia 1 API rieng), ten file, loai (dung CHUNG bang phan nhom voi storage_breakdown()
	 * — image_ext/'css'/'js'/else 'other' — de 2 cho khong bao gio bao cao lech nhau ve "file nay
	 * thuoc loai gi"), dung luong that (filesize that su), thoi diem sua doi that (filemtime that su).
	 *
	 * @param array $page 1 phan tu cua $project['pages'] (co 'page_key' + 'deploy_row').
	 * @return array Danh sach hang da sap xep theo ten, moi hang: rel/name/type/bytes/mtime/url. Rong
	 *               neu trang chua deploy hoac khong doc duoc thu muc.
	 */
	public static function asset_file_rows( array $page ) {
		if ( empty( $page['deploy_row'] ) || empty( $page['page_key'] ) ) {
			return array();
		}
		$page_key = $page['page_key'];
		$version  = $page['deploy_row']->version;
		$paths    = Version_Manager::version_dir_paths( $page_key, $version );
		$dir      = $paths['assets'];
		if ( ! is_dir( $dir ) ) {
			return array();
		}
		$base = realpath( $dir );
		if ( $base === false ) {
			return array();
		}

		$image_ext = array( 'jpg', 'jpeg', 'png', 'gif', 'svg', 'webp', 'avif', 'ico', 'bmp' );
		$rows      = array();
		$items     = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $base, \RecursiveDirectoryIterator::SKIP_DOTS ) );
		foreach ( $items as $item ) {
			if ( ! $item->isFile() ) {
				continue;
			}
			$real = $item->getRealPath();
			// Symlink tro ra ngoai thu muc assets — bo qua, giong cach lam cua Source_Editor::export_zip()
			// (khong keo file la vao danh sach hien thi/tai xuong).
			if ( $real === false || strpos( $real, $base ) !== 0 ) {
				continue;
			}
			$rel = ltrim( str_replace( '\\', '/', substr( $real, strlen( $base ) ) ), '/' );
			$ext = strtolower( $item->getExtension() );
			if ( in_array( $ext, $image_ext, true ) ) {
				$type = 'image';
			} elseif ( $ext === 'css' ) {
				$type = 'css';
			} elseif ( $ext === 'js' ) {
				$type = 'js';
			} else {
				$type = 'other';
			}
			$rows[] = array(
				'rel'   => $rel,
				'name'  => basename( $rel ),
				'type'  => $type,
				'bytes' => (int) $item->getSize(),
				'mtime' => (int) $item->getMTime(),
				'url'   => wpds_asset_url( $page_key, $version, $rel ),
			);
		}

		usort( $rows, function ( $a, $b ) {
			return strcasecmp( $a['rel'], $b['rel'] );
		} );

		return $rows;
	}
}
