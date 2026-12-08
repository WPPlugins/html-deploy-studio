<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * REST doc/ghi FIELD NOI DUNG cua 1 trang da deploy — nen mong cua Live Canvas (chang A).
 *
 * Vi sao can REST rieng thay vi dung lai duong ghi cu: truoc day chieu ghi DUY NHAT la
 * Meta_Boxes::save() moc vao save_post_page, tuc phai POST ca form trang roi tai lai. Trinh sua
 * truc quan can luu TUNG field mot, khong reload, nen phai co endpoint rieng. Chieu SANITIZE thi
 * dung lai NGUYEN VEN Meta_Boxes::sanitize_value() — 2 duong ghi phai lam sach y het nhau, tach ra
 * 2 ban sao la sau nay sua 1 ben quen ben kia.
 *
 * Nguyen tac an toan (giong tinh than AI_Live_Edit): CHI ghi duoc vao meta_key CO TRONG
 * _wpds_field_schema (do Render_Compiler sinh luc deploy) hoac trong danh sach field SEO co dinh.
 * meta_key la tu client gui len nen KHONG BAO GIO duoc tin — key la khong khai bao thi bo qua,
 * tra ve trong 'skipped' de client biet, chu khong ghi bua vao postmeta.
 *
 * Endpoint (namespace dung chung 'wpds/v1' voi AI_REST_Controller, nonce X-WP-Nonce do WP core tu
 * kiem — xem docblock AI_REST_Controller):
 *   GET  /wpds/v1/page/{id}/fields                       — schema + gia tri hien tai + gia tri goc + nhan doc duoc
 *   POST /wpds/v1/page/{id}/fields                       — body { fields: { meta_key: value, ... } }, ghi nhieu field 1 lan
 *   GET  /wpds/v1/page/{id}/history                      — danh sach cac lan sua gan day (chang E)
 *   POST /wpds/v1/page/{id}/history/{history_id}/restore — lui cac field ve gia tri truoc lan sua do
 *   POST /wpds/v1/page/{id}/history/restore              — y het, nhung ma muc nam trong body { history_id }
 */
class Field_REST_Controller {

	const NAMESPACE_ = 'wpds/v1';

	/**
	 * Anh chup gia tri GOC (luc vua deploy, chua ai sua) dang JSON map meta_key => value.
	 *
	 * Can 1 cho luu RIENG vi Deploy_Engine seed gia tri goc bang add_post_meta(..., $unique = true)
	 * vao CHINH _wpds_{meta_key} — tuc gia tri goc va gia tri da sua dung chung 1 o. Nguoi dung sua
	 * 1 lan la ban goc bien mat khoi postmeta (chi con nam trong tham so $default cua
	 * wpds_get_field() ben trong file PHP da compile, doc lai tu do thi rat mong manh). Tach ra day
	 * de nut "Hoan tac ve ban goc" luon co cho ma lui ve.
	 */
	const SEED_META = '_wpds_field_seed';

	/**
	 * Nhat ky sua noi dung o tang FIELD, dang JSON: mang cac muc, MOI NHAT dung DAU.
	 *
	 * Vi sao khong dung lai revision cua WordPress: revision chup post_content/post_title, ma noi dung
	 * trang deploy KHONG nam o post_content — no nam rai rac trong hang chuc postmeta _wpds_*. Cung
	 * khong dung lai duoc Version_Manager::rollback(): ham do chi doi con tro toi thu muc file da
	 * compile, khong dung toi bat ky _wpds_{meta_key} nao.
	 *
	 * Vi sao khong mo rong _wpds_ai_last_edit_snapshot: o do chi giu DUNG 1 cap undo va meta_key ghi
	 * kem tien to (_wpds_seo_title), khac quy uoc meta_key cua REST field — tron 2 quy uoc vao 1 o la
	 * mam mong ghi nham key.
	 */
	const HISTORY_META = '_wpds_field_history';

	/**
	 * So muc lich su giu lai toi da.
	 *
	 * Vi sao chan o 20: ca nhat ky nam trong DUY NHAT 1 hang postmeta, ma postmeta duoc WordPress nap
	 * TOAN BO vao bo nho moi lan cham toi post (update_meta_cache). Moi muc lai om gia tri CU cua field
	 * — mot o richtext vai KB la chuyen thuong — nen de tu do la postmeta phinh ra vai tram KB va lam
	 * cham MOI request cham toi trang do, ke ca request front-end khong lien quan gi den lich su.
	 * 20 muc du cho nhu cau that ("lo tay sua hong, lui lai vai buoc"), con lui xa hon nua thi da la
	 * viec cua deploy lai / Version_Manager.
	 */
	const HISTORY_LIMIT = 20;

	/**
	 * Tran DUNG LUONG cua ca nhat ky (byte cua chuoi JSON), chan song song voi HISTORY_LIMIT.
	 *
	 * Vi sao dem muc thoi la chua du: mot muc chi to bang phan noi dung CU cua nhung o vua doi, ma "vua
	 * doi" co the la ca chuc o richtext trong 1 lan bam Luu. 20 muc kieu do la vai tram KB nam trong 1
	 * hang postmeta duoc nap vao bo nho o MOI request cham toi trang. 256KB la muc con thoai mai cho
	 * nhu cau that (lui vai buoc) ma khong bien nhat ky thanh ganh nang cua trang front-end.
	 */
	const HISTORY_MAX_BYTES = 262144;

	public static function register_routes() {
		register_rest_route( self::NAMESPACE_, '/page/(?P<id>\d+)/fields', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'handle_get' ),
				'permission_callback' => array( __CLASS__, 'permission' ),
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'handle_save' ),
				'permission_callback' => array( __CLASS__, 'permission' ),
			),
		) );

		// Danh muc khoi chen duoc cho nut "＋ Khối" cua o richtext. Phai lay tu server chu KHONG
		// hardcode ben JS: danh sach nay bao gom ca template TU TAO cua Template Library (thay doi
		// theo tung site), va no phai khop 1-1 voi Shortcode_Engine::WHITELIST_IN_FIELD — hien ra 1
		// khoi khong nam trong whitelist thi nguoi dung chen xong se thay in ra chuoi shortcode tho.
		register_rest_route( self::NAMESPACE_, '/page/(?P<id>\d+)/blocks', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'handle_blocks' ),
				'permission_callback' => array( __CLASS__, 'permission' ),
			),
		) );

		register_rest_route( self::NAMESPACE_, '/page/(?P<id>\d+)/history', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'handle_history' ),
				'permission_callback' => array( __CLASS__, 'permission' ),
			),
		) );

		// HAI duong vao cho cung mot viec khoi phuc, co chu dich chu khong phai thua: module lich su
		// phia trinh duyet (truoc day la assets/js/wpds-canvas-history.js) goi TRUOC HET dang
		// ma-nam-trong-duong-dan. Thieu route do thi WP tra rest_no_route, ma WPDSCanvas.api() lai gap
		// moi phan hoi khong-phai-200 thanh mot cau duy nhat "Phiên đăng nhập đã hết hạn" (no bo mat
		// truong 'code'), nen nhanh du phong ben JS khong bao gio nhan ra de chay — nut Khoi phuc chet
		// cung kem mot loi bao sai hoan toan. Dang ky them 1 route re hon nhieu so voi rang buoc 2 file
		// phai doi quy uoc duong dan cung luc.
		//
		// Tab "Lịch sử" (assets/js/wpds-ai-history.js, thay cho tab "Gợi ý" cu) goi lai dung 2 route nay.
		register_rest_route( self::NAMESPACE_, '/page/(?P<id>\d+)/history/(?P<history_id>[^/]+)/restore', array(
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'handle_restore' ),
				'permission_callback' => array( __CLASS__, 'permission' ),
			),
		) );

		register_rest_route( self::NAMESPACE_, '/page/(?P<id>\d+)/history/restore', array(
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'handle_restore' ),
				'permission_callback' => array( __CLASS__, 'permission' ),
			),
		) );

		// "Ẩn cả khối" — chen 1 rule CSS display:none cho 1 vung DOM KHONG phai field (khung/anh nen/
		// chu tinh), xem Front_Renderer::print_hidden_blocks_css() (class-front-renderer.php, goi tu
		// enqueue_page_assets() qua wp_add_inline_style(), WP tu in trong wp_head()). $selector do
		// CHINH client tinh (wpds-editor-bridge.js::cssSelectorFor()), server CHI kiem dung dinh dang
		// mong doi (is_valid_hidden_block_selector()) truoc khi luu — khong tin bat ky chuoi CSS tu do
		// nao tu trinh duyet, du la cua chinh admin.
		register_rest_route( self::NAMESPACE_, '/page/(?P<id>\d+)/hidden-blocks', array(
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'handle_hide_block' ),
				'permission_callback' => array( __CLASS__, 'permission' ),
			),
		) );
		register_rest_route( self::NAMESPACE_, '/page/(?P<id>\d+)/hidden-blocks/(?P<hb_id>[^/]+)/restore', array(
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'handle_unhide_block' ),
				'permission_callback' => array( __CLASS__, 'permission' ),
			),
		) );
	}

	/**
	 * KHONG dung manage_options chung chung nhu AI_REST_Controller::permission(): day la thao tac
	 * ghi noi dung cua 1 BAI cu the, nen phai hoi dung quyen cua bai do (edit_page) — dung co che
	 * phan quyen san co cua WP thay vi tu dinh nghia.
	 */
	public static function permission( \WP_REST_Request $request ) {
		$post_id = (int) $request->get_param( 'id' );
		return $post_id > 0 && current_user_can( 'edit_page', $post_id );
	}

	/** GET page/{id}/blocks — danh muc khoi chen duoc vao o richtext (xem Shortcode_Engine::insertable_blocks()). */
	public static function handle_blocks( \WP_REST_Request $request ) {
		$post_id = (int) $request->get_param( 'id' );
		$guard   = self::guard( $post_id );
		if ( $guard !== true ) {
			return $guard;
		}
		return new \WP_REST_Response( array(
			'success' => true,
			'blocks'  => Shortcode_Engine::insertable_blocks(),
		), 200 );
	}

	public static function handle_get( \WP_REST_Request $request ) {
		$post_id = (int) $request->get_param( 'id' );
		$guard   = self::guard( $post_id );
		if ( $guard !== true ) {
			return $guard;
		}

		$schema = self::schema( $post_id );
		$seed   = self::seed_map( $post_id, $schema );

		$fields = array();
		foreach ( $schema as $field ) {
			if ( empty( $field['field_key'] ) ) {
				continue;
			}
			$meta_key = self::meta_key_of( $field );
			$value    = get_post_meta( $post_id, '_wpds_' . $meta_key, true );
			$original = array_key_exists( $meta_key, $seed ) ? $seed[ $meta_key ] : $value;

			$entry = array(
				'meta_key'    => $meta_key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- day la TEN FIELD mo ta schema tra ve cho REST response, khong phai tham so get_posts()/WP_Query.
				'section_key' => isset( $field['section_key'] ) ? $field['section_key'] : '',
				'field_key'   => $field['field_key'],
				'type'        => isset( $field['type'] ) ? $field['type'] : 'text',
				'label'       => self::make_label( $field, $value !== '' ? $value : $original ),
				'value'       => $value,
				'original'    => $original,
				'dirty'       => $value !== $original,
			);
			if ( $entry['type'] === 'repeater' ) {
				$entry['item_fields'] = isset( $field['repeater_item_fields'] ) ? $field['repeater_item_fields'] : array();
			}
			$fields[] = $entry;
		}

		$seo = array();
		foreach ( Meta_Boxes::seo_field_defs() as $key => $def ) {
			$seo[] = array(
				'meta_key' => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- day la TEN FIELD mo ta schema tra ve cho REST response, khong phai tham so get_posts()/WP_Query.
				'type'     => $def['type'],
				'label'    => $def['label'],
				'value'    => get_post_meta( $post_id, '_wpds_' . $key, true ),
			);
		}

		return new \WP_REST_Response( array(
			'success'       => true,
			'post_id'       => $post_id,
			'title'         => get_the_title( $post_id ),
			'preview_url'   => add_query_arg( 'wpds_editor', '1', get_permalink( $post_id ) ),
			'fields'        => $fields,
			'seo'           => $seo,
			// Danh sach "Ẩn cả khối" (xem handle_hide_block()) — tra kem o day de panel "Chọn khối"
			// khong phai goi rieng 1 REST khac chi de biet trang nay dang an nhung khoi nao.
			'hidden_blocks' => self::hidden_blocks( $post_id ),
		) );
	}

	/**
	 * Body: { fields: { "<meta_key>": <value>, ... } }. Value cua field repeater la 1 MANG cac dong,
	 * cac loai con lai la chuoi. Tra ve gia tri DA LAM SACH de client hien dung cai vua duoc luu
	 * (khong phai cai vua go) — vd wp_kses_post() co the da cat bot the khong hop le.
	 *
	 * Gia tri dac biet null = "tra o nay ve ban GOC": client khong tu gui lai chuoi goc len (no co the
	 * da doc ban goc tu 1 phien cu, hoac tu bo nho tam da lech), server tu lay tu _wpds_field_seed roi
	 * ghi nhu moi lan ghi khac. Nho vay "hoan tac ve ban goc" di chung 1 cua voi luu thuong: cung
	 * sanitize, cung ghi lich su, cung tra ve 'values'.
	 *
	 * Tra them 'history_id' — ma cua muc lich su vua tao (rong neu khong field nao doi gia tri thuc su).
	 */
	public static function handle_save( \WP_REST_Request $request ) {
		$post_id = (int) $request->get_param( 'id' );
		$guard   = self::guard( $post_id );
		if ( $guard !== true ) {
			return $guard;
		}

		$incoming = $request->get_param( 'fields' );
		if ( ! is_array( $incoming ) || empty( $incoming ) ) {
			return new \WP_REST_Response( array( 'success' => false, 'error' => 'Không có field nào được gửi lên.' ) );
		}

		$schema  = self::schema( $post_id );
		$allowed = self::allowed_map( $schema );

		// Chup seed TRUOC vong ghi. Truoc chang E, seed_map() chi duoc goi trong handle_get() — client
		// nao POST ma chua tung GET trang do se lam seed bi chup SAU khi noi dung da bi sua, tuc "ban
		// goc" hoa ra la ban da sua. Goi o day dong cua so do lai, dong thoi lay san map de xu ly null.
		$seed = self::seed_map( $post_id, $schema );

		$saved   = array();
		$skipped = array();
		$values  = array();
		$changes = array();

		foreach ( $incoming as $meta_key => $raw_value ) {
			$meta_key = (string) $meta_key;
			if ( ! isset( $allowed[ $meta_key ] ) ) {
				$skipped[] = $meta_key;
				continue;
			}
			$field = $allowed[ $meta_key ];

			if ( $raw_value === null ) {
				// Khong co moc goc thi TU CHOI thay vi ghi rong: sanitize_value() bien null thanh ''
				// nen neu cu the ma ghi, thao tac "ve ban goc" se XOA SACH noi dung o do. seed_map() da
				// bo sung du ca field trong so do lan 6 field SEO, nen den day gan nhu khong con key nao
				// roi vao nhanh nay — giu lai vi cai gia cua doan sai la mat trang noi dung cua khach.
				if ( ! array_key_exists( $meta_key, $seed ) ) {
					$skipped[] = $meta_key;
					continue;
				}
				$raw_value = $seed[ $meta_key ];
			}

			$clean = self::sanitize_for_field( $raw_value, $field );
			$old   = get_post_meta( $post_id, '_wpds_' . $meta_key, true );

			self::write_value( $post_id, $meta_key, $clean );
			$saved[]             = $meta_key;
			$values[ $meta_key ] = $clean;

			// Chi vao lich su khi gia tri THAT SU doi. Client hay gui ca cum field cua 1 khoi cho tien,
			// phan lon trong do khong doi gi — luu het thi 20 muc lich su bi 19 muc rac chiem cho va
			// nut "khoi phuc" se ghi de ca nhung o nguoi dung khong he dong toi.
			if ( $old !== $clean ) {
				$changes[ $meta_key ] = $old;
			}
		}

		// Xoa cache trang de lan xem tiep theo thay noi dung moi ngay — trang deploy duoc render qua
		// Front_Renderer/Site_Template_Router doc thang postmeta nen khong co cache rieng cua plugin,
		// nhung cac lop cache tren no (object cache/page cache cua host) van bam theo post.
		clean_post_cache( $post_id );

		return new \WP_REST_Response( array(
			'success'    => true,
			'saved'      => $saved,
			'skipped'    => $skipped,
			'values'     => $values,
			'history_id' => self::push_history( $post_id, $changes ),
		) );
	}

	/**
	 * Danh sach cac lan sua gan day. CO Y khong tra kem gia tri cu.
	 *
	 * Panel ben phai chi rong ~340px va chi hien ten muc + nhan cac o bi dong — keo theo gia tri cu cua
	 * 20 muc x N field (co ca doan richtext vai KB) la tra ve vai tram KB cho mot danh sach ma nguoi
	 * dung chi liec qua. Gia tri cu van nam nguyen trong postmeta va chi duoc dung o phia server luc
	 * bam khoi phuc, nen khong can gui xuong trinh duyet lam gi.
	 */
	public static function handle_history( \WP_REST_Request $request ) {
		$post_id = (int) $request->get_param( 'id' );
		$guard   = self::guard( $post_id );
		if ( $guard !== true ) {
			return $guard;
		}

		$allowed = self::allowed_map( self::schema( $post_id ) );
		$entries = array();

		foreach ( self::history( $post_id ) as $entry ) {
			if ( ! is_array( $entry ) || empty( $entry['id'] ) ) {
				continue;
			}
			$changes = isset( $entry['changes'] ) && is_array( $entry['changes'] ) ? $entry['changes'] : array();

			$labels = array();
			foreach ( array_keys( $changes ) as $meta_key ) {
				$labels[] = self::label_of( $post_id, (string) $meta_key, $allowed );
			}

			$entries[] = array(
				'id'        => (string) $entry['id'],
				'time'      => isset( $entry['time'] ) ? (string) $entry['time'] : '',
				'user_name' => isset( $entry['user_name'] ) ? (string) $entry['user_name'] : '',
				// Muc cu (truoc khi co cot nay) khong co 'source' — mac dinh 'user' de khong lam vo hien
				// thi badge cua du lieu da luu tu truoc.
				'source'    => isset( $entry['source'] ) ? (string) $entry['source'] : 'user',
				'count'     => isset( $entry['count'] ) ? (int) $entry['count'] : count( $changes ),
				'fields'    => $labels,
			);
		}

		return new \WP_REST_Response( array(
			'success' => true,
			'entries' => $entries,
		) );
	}

	/**
	 * Body: { history_id }. Ghi lai gia tri CU da luu trong muc do vao dung cac field cua muc do.
	 *
	 * Vi sao ban than viec khoi phuc CUNG ghi them 1 muc lich su: nguoi dung bam nham "khoi phuc" mot
	 * muc tu 10 lan truoc la mat trang toan bo cong sua o giua — neu khoi phuc khong de lai dau vet thi
	 * khong con duong nao lui lai. Ghi them 1 muc (chua gia tri NGAY TRUOC khi khoi phuc) bien khoi
	 * phuc thanh mot thao tac binh thuong nhu moi thao tac khac, tuc hoan tac duoc chinh no.
	 *
	 * Muc cu KHONG bi xoa di sau khi khoi phuc: no van la anh chup hop le cua mot thoi diem, va giu lai
	 * cho phep bam nham roi bam lai dung muc.
	 */
	public static function handle_restore( \WP_REST_Request $request ) {
		$post_id = (int) $request->get_param( 'id' );
		$guard   = self::guard( $post_id );
		if ( $guard !== true ) {
			return $guard;
		}

		// get_param() doc body JSON truoc roi moi toi tham so trong duong dan, nen 1 ham nay phuc vu
		// duoc ca 2 route ma khong phai doan minh dang duoc goi kieu nao. 'restore' la ten ma nhanh du
		// phong cua module lich su phia trinh duyet dung — nhan luon cho no khoi roi vao khoang khong.
		$history_id = $request->get_param( 'history_id' );
		if ( ! is_scalar( $history_id ) || trim( (string) $history_id ) === '' ) {
			$history_id = $request->get_param( 'restore' );
		}
		$history_id = is_scalar( $history_id ) ? trim( (string) $history_id ) : '';
		if ( $history_id === '' ) {
			return new \WP_REST_Response( array( 'success' => false, 'error' => 'Thiếu mã mục lịch sử cần khôi phục.' ) );
		}

		$target = null;
		foreach ( self::history( $post_id ) as $entry ) {
			if ( is_array( $entry ) && isset( $entry['id'] ) && (string) $entry['id'] === $history_id ) {
				$target = $entry;
				break;
			}
		}
		if ( ! $target ) {
			return new \WP_REST_Response( array( 'success' => false, 'error' => 'Không tìm thấy mục lịch sử này. Có thể nó đã bị đẩy ra khỏi ' . self::HISTORY_LIMIT . ' mục gần nhất.' ) );
		}

		$old_values = isset( $target['changes'] ) && is_array( $target['changes'] ) ? $target['changes'] : array();
		if ( empty( $old_values ) ) {
			return new \WP_REST_Response( array( 'success' => false, 'error' => 'Mục lịch sử này không có nội dung để khôi phục.' ) );
		}

		$allowed = self::allowed_map( self::schema( $post_id ) );

		$restored = array();
		$skipped  = array();
		$values   = array();
		$changes  = array();

		foreach ( $old_values as $meta_key => $old_value ) {
			$meta_key = (string) $meta_key;

			// Van kiem whitelist du day la du lieu do chinh minh ghi ra: giua 2 lan deploy, so do field
			// co the da doi (field bi go khoi HTML nguon). Ghi lai key khong con trong so do la de lai
			// postmeta mo coi khong bao gio hien ra o dau.
			if ( ! isset( $allowed[ $meta_key ] ) ) {
				$skipped[] = $meta_key;
				continue;
			}

			$clean = self::sanitize_for_field( $old_value, $allowed[ $meta_key ] );
			$prev  = get_post_meta( $post_id, '_wpds_' . $meta_key, true );

			self::write_value( $post_id, $meta_key, $clean );
			$restored[]          = $meta_key;
			$values[ $meta_key ] = $clean;

			if ( $prev !== $clean ) {
				$changes[ $meta_key ] = $prev;
			}
		}

		clean_post_cache( $post_id );

		return new \WP_REST_Response( array(
			'success'    => true,
			'restored'   => $restored,
			'skipped'    => $skipped,
			'values'     => $values,
			'history_id' => self::push_history( $post_id, $changes, 'restore' ),
		) );
	}

	/* ------------------------------------------------------------------ "Ẩn cả khối" */

	/**
	 * So muc "khoi da an" giu lai toi da — cung ly do voi HISTORY_LIMIT: ca danh sach nam trong DUY
	 * NHAT 1 hang postmeta duoc nap toan bo vao bo nho moi request cham toi trang (ke ca request cua
	 * khach, vi Front_Renderer::enqueue_page_assets() doc no de in CSS o MOI lan tai trang).
	 */
	const HIDDEN_BLOCKS_LIMIT = 20;

	/** JSON array cac ban ghi { id, selector, label, time }. */
	const HIDDEN_BLOCKS_META = '_wpds_hidden_blocks';

	/**
	 * Selector CO DUNG DANG mong doi hay khong — CHOT CHAN THUC SU, khong phai chi de tham my.
	 *
	 * $selector la chuoi CLIENT tu tinh (wpds-editor-bridge.js::cssSelectorFor()) va se duoc NOI
	 * THANG vao 1 khoi CSS in ra MOI LAN trang cong khai duoc tai (xem
	 * Front_Renderer::enqueue_page_assets()) — TUYET DOI khong tin bat ky chuoi nao tu trinh duyet,
	 * du la cua chinh admin da dang nhap (XSS/CSS-injection tu 1 phien bi chiem, hoac chinh JS bi
	 * loi tra ve chuoi la). Whitelist CHINH XAC dinh dang cssSelectorFor() sinh ra — khong nhan bat
	 * ky ky tu nao ngoai dinh dang do, dac biet la "{", "}", "&lt;", "&gt;" co the pha vo boundary cua
	 * khoi &lt;style&gt; khi in ra.
	 */
	public static function is_valid_hidden_block_selector( $selector ) {
		if ( ! is_string( $selector ) || $selector === '' || strlen( $selector ) > 600 ) {
			return false;
		}
		// CHOT AN TOAN QUAN TRONG NHAT: TUYET DOI khong nhan "body" TRAN (0 buoc nth-child). Heuristic
		// phia client (buildBlockChain()/defaultBlockIndex() trong wpds-editor-bridge.js) di len den
		// <body> khi diem bam KHONG nam trong bat ky [data-wpds-section] nao (vd trung vung header/
		// footer cua Template Library) — 1 cu bam nham + bam "Ẩn khối" tiep theo se khien selector nay
		// la "body", va neu chap nhan thi CA TRANG CONG KHAI trang trong voi MOI nguoi xem, khong chi
		// rieng admin. Van cho an nguyen 1 [data-wpds-section] (0 buoc) vi do la hanh dong CO CHU DICH,
		// pham vi con gioi han trong 1 section — chi rieng "body" tran moi bi chan.
		if ( $selector === 'body' ) {
			return false;
		}
		$root = '(?:body|\[data-wpds-section="[a-zA-Z0-9_-]*"\])';
		$step = '(?: > [a-z][a-z0-9]*:nth-child\(\d+\))*';
		return preg_match( '/^' . $root . $step . '$/', $selector ) === 1;
	}

	/**
	 * $shortcode CO DUNG DANG 1 shortcode DON, khong the long/noi chuoi khac vao truoc/sau, VA tag co
	 * nam trong Shortcode_Engine::WHITELIST_IN_FIELD hay khong — CHOT CHAN THUC SU, dung CHINH whitelist
	 * bao mat da co san (giong het cach field richtext gioi han shortcode duoc phep chay trong
	 * wpds_render_rich()), khong tu ve them 1 ranh gioi moi. $shortcode se duoc chay qua do_shortcode_tag()
	 * (Front_Renderer::print_block_replace_templates()) roi in THANG ra trang cong khai — regex bat
	 * buoc TRON CA CHUOI la 1 the "[wpds_tag attr=\"...\"]" duy nhat, khong con gi thua truoc/sau, de
	 * khong the noi them 1 tag thu 2 (vd shortcode khac khong nam trong whitelist) vao sau tag hop le.
	 */
	public static function is_valid_replace_shortcode( $shortcode ) {
		if ( ! is_string( $shortcode ) || $shortcode === '' || strlen( $shortcode ) > 200 ) {
			return false;
		}
		if ( ! preg_match( '/^\[(wpds_[a-z_]+)((?:\s+[a-z][a-z0-9_]*="[^"\[\]]*")*)\s*\]$/', $shortcode, $m ) ) {
			return false;
		}
		if ( ! class_exists( __NAMESPACE__ . '\\Shortcode_Engine' ) ) {
			return false;
		}
		return in_array( $m[1], Shortcode_Engine::WHITELIST_IN_FIELD, true );
	}

	/**
	 * Doc danh sach khoi da an, da loc qua is_valid_hidden_block_selector() — xem ghi chu ham do.
	 *
	 * Ban ghi co the kem 'replace_shortcode' (tuy chon, xem handle_hide_block()) — LOC RIENG khoi do
	 * qua is_valid_replace_shortcode() thay vi loai bo CA ban ghi: 1 selector hop le van AN duoc khoi
	 * du phan chen (neu co) khong con hop le nua (vd whitelist doi sau nay).
	 */
	public static function hidden_blocks( $post_id ) {
		$raw  = get_post_meta( $post_id, self::HIDDEN_BLOCKS_META, true );
		$list = is_string( $raw ) && $raw !== '' ? json_decode( $raw, true ) : null;
		if ( ! is_array( $list ) ) {
			return array();
		}
		$out = array();
		foreach ( $list as $entry ) {
			if ( ! is_array( $entry ) || ! isset( $entry['id'], $entry['selector'] )
				|| ! self::is_valid_hidden_block_selector( $entry['selector'] ) ) {
				continue;
			}
			if ( isset( $entry['replace_shortcode'] ) && ! self::is_valid_replace_shortcode( $entry['replace_shortcode'] ) ) {
				unset( $entry['replace_shortcode'] );
			}
			$out[] = $entry;
		}
		return $out;
	}

	/**
	 * Body: { selector, label?, replace_shortcode? }. selector do CHINH client tinh (cssSelectorFor()
	 * trong wpds-editor-bridge.js) — KHONG phai thu nguoi dung go tay, nhung van kiem dung dinh dang
	 * qua is_valid_hidden_block_selector() truoc khi luu (xem ghi chu ham do).
	 *
	 * replace_shortcode (tuy chon): 1 the shortcode DON nam trong Shortcode_Engine::WHITELIST_IN_FIELD
	 * (xem is_valid_replace_shortcode()) — se duoc CHAY THAT (do_shortcode_tag()) va in ra NGAY SAU vi
	 * tri khoi da an tren trang cong khai, qua Front_Renderer::print_block_replace_templates(). Day la
	 * duong DUY NHAT trong ca plugin cho phep noi dung MOI (khong chi gia tri field co san) xuat hien
	 * tren trang da deploy ma khong can deploy lai — CHOT CHAN la whitelist tag + dinh dang shortcode
	 * DON, khong phai "tin admin", vi selector/shortcode deu la chuoi tu trinh duyet.
	 */
	public static function handle_hide_block( \WP_REST_Request $request ) {
		$post_id = (int) $request->get_param( 'id' );
		$guard   = self::guard( $post_id );
		if ( $guard !== true ) {
			return $guard;
		}

		$selector = (string) $request->get_param( 'selector' );
		if ( ! self::is_valid_hidden_block_selector( $selector ) ) {
			return new \WP_REST_Response( array( 'success' => false, 'error' => 'Không xác định được đúng vị trí khối trên trang — hãy chọn lại khối rồi thử lại.' ) );
		}
		$label = sanitize_text_field( (string) $request->get_param( 'label' ) );

		$replace_shortcode = (string) $request->get_param( 'replace_shortcode' );
		if ( $replace_shortcode !== '' && ! self::is_valid_replace_shortcode( $replace_shortcode ) ) {
			return new \WP_REST_Response( array( 'success' => false, 'error' => 'Khối muốn chèn không hợp lệ — hãy chọn lại từ danh sách có sẵn.' ) );
		}

		// Trung selector voi 1 muc da co (vd bam an 2 lan cung 1 khoi) — cung idiom array_filter voi
		// hidden_blocks()/handle_unhide_block(), khong nhan doi ban ghi.
		$list = array_values( array_filter( self::hidden_blocks( $post_id ), function ( $entry ) use ( $selector ) {
			return $entry['selector'] !== $selector;
		} ) );
		$entry = array(
			'id'       => str_replace( '.', '', uniqid( '', true ) ),
			'selector' => $selector,
			'label'    => mb_substr( $label, 0, 80 ),
			'time'     => current_time( 'mysql' ),
		);
		if ( $replace_shortcode !== '' ) {
			$entry['replace_shortcode'] = $replace_shortcode;
		}
		array_unshift( $list, $entry );
		if ( count( $list ) > self::HIDDEN_BLOCKS_LIMIT ) {
			return new \WP_REST_Response( array( 'success' => false, 'error' => 'Trang này đã ẩn tối đa ' . self::HIDDEN_BLOCKS_LIMIT . ' khối — hãy hiện lại bớt trước khi ẩn thêm.' ) );
		}

		// Khac HISTORY_LIMIT (tu dong cat bot muc CU nhat khi day) CO CHU DICH: hien am tham "quen" 1
		// khoi da an la lam no HIEN LAI tren trang cong khai ma khong ai hay — nguy hiem hon nhieu so
		// voi chi tu choi ghi them va bat nguoi dung tu quyet dinh hien lai cai nao.
		$json = wp_json_encode( $list );
		if ( ! is_string( $json ) ) {
			// Encode hong (hiem, vd du lieu cu khong phai UTF-8 hop le) — tha khong ghi con hon ghi de
			// danh sach dang co bang chuoi rong, cung nguyen tac voi push_history().
			return new \WP_REST_Response( array( 'success' => false, 'error' => 'Không lưu được — thử lại sau.' ) );
		}
		update_post_meta( $post_id, self::HIDDEN_BLOCKS_META, wp_slash( $json ) );
		clean_post_cache( $post_id );

		return new \WP_REST_Response( array( 'success' => true, 'id' => $entry['id'], 'hidden_blocks' => $list ) );
	}

	/** Body/path: { hb_id }. Bo 1 muc khoi danh sach — trang hien lai binh thuong tu lan tai sau. */
	public static function handle_unhide_block( \WP_REST_Request $request ) {
		$post_id = (int) $request->get_param( 'id' );
		$guard   = self::guard( $post_id );
		if ( $guard !== true ) {
			return $guard;
		}

		$hb_id = (string) $request->get_param( 'hb_id' );
		$list  = self::hidden_blocks( $post_id );
		$kept  = array_values( array_filter( $list, function ( $entry ) use ( $hb_id ) {
			return $entry['id'] !== $hb_id;
		} ) );

		if ( count( $kept ) === count( $list ) ) {
			return new \WP_REST_Response( array( 'success' => false, 'error' => 'Không tìm thấy khối đã ẩn này.' ) );
		}

		update_post_meta( $post_id, self::HIDDEN_BLOCKS_META, wp_slash( wp_json_encode( $kept ) ) );
		clean_post_cache( $post_id );

		return new \WP_REST_Response( array( 'success' => true, 'hidden_blocks' => $kept ) );
	}

	/* ------------------------------------------------------------------ helpers */

	/** @return true|\WP_REST_Response */
	private static function guard( $post_id ) {
		$post = $post_id ? get_post( $post_id ) : null;
		if ( ! $post ) {
			return new \WP_REST_Response( array( 'success' => false, 'error' => 'Không tìm thấy trang.' ), 404 );
		}
		if ( ! get_post_meta( $post_id, '_wpds_managed', true ) ) {
			return new \WP_REST_Response( array( 'success' => false, 'error' => 'Trang này không do HTML Deploy Studio quản lý.' ), 400 );
		}
		return true;
	}

	/**
	 * Danh sach meta_key duoc phep ghi: so do field cua trang + 6 field SEO co dinh.
	 *
	 * Tach rieng vi ca 3 duong ghi/doc (luu field, liet ke lich su, khoi phuc) phai dung DUNG MOT
	 * whitelist — 3 ban sao la sau nay them 1 loai field ma quen 1 cho, sinh ra lo hong ghi bua.
	 */
	private static function allowed_map( array $schema ) {
		$allowed = array();
		foreach ( $schema as $field ) {
			if ( ! empty( $field['field_key'] ) ) {
				$allowed[ self::meta_key_of( $field ) ] = $field;
			}
		}
		foreach ( Meta_Boxes::seo_field_defs() as $key => $def ) {
			$allowed[ $key ] = array(
				'type'      => $def['type'],
				'field_key' => $key,
				'label'     => $def['label'],
			);
		}
		return $allowed;
	}

	/**
	 * Ghi 1 gia tri field xuong postmeta.
	 *
	 * wp_slash() BAT BUOC du day KHONG phai chuoi JSON: update_post_meta() chay wp_unslash() len moi
	 * gia tri no nhan, trong khi du lieu den tu REST (body JSON) CHUA he duoc slash — khac han duong
	 * $_POST cua Meta_Boxes::save(). Ghi thang thi moi dau "\" nguoi dung go that ("C:\Users\...",
	 * doan code trong o richtext) bi an mat, va an tiep sau moi lan luu. Slash o day de
	 * update_post_meta() unslash lai dung bang do — thu xuong DB dung y nguyen thu nguoi dung go.
	 * Duong ghi cua AI (AI_Live_Edit::write_meta) da lam dung nhu vay; 2 duong phai giong nhau.
	 */
	private static function write_value( $post_id, $meta_key, $clean ) {
		update_post_meta( $post_id, '_wpds_' . $meta_key, wp_slash( $clean ) );
	}

	/**
	 * Lam sach 1 gia tri theo dinh nghia field. Repeater KHONG duoc di qua
	 * Meta_Boxes::sanitize_value() — ham do ep moi thu khong-scalar thanh '' nen se xoa sach ca danh
	 * sach; no chi duoc goi cho TUNG o con ben trong sanitize_repeater().
	 */
	private static function sanitize_for_field( $raw_value, array $field ) {
		$type = isset( $field['type'] ) ? $field['type'] : 'text';
		return $type === 'repeater'
			? self::sanitize_repeater( $raw_value, $field )
			: Meta_Boxes::sanitize_value( $raw_value, $type );
	}

	/**
	 * Doc nhat ky. Meta hong/rong deu tra mang rong — lich su la thu "co thi tot", khong duoc lam vo request.
	 * is_string() truoc khi json_decode(): tren PHP 8 truyen mang vao json_decode() la TypeError chet
	 * ca request, ma postmeta thi bat ky doan code nao cung ghi de duoc bang 1 mang.
	 */
	private static function history( $post_id ) {
		$raw  = get_post_meta( $post_id, self::HISTORY_META, true );
		$list = is_string( $raw ) && $raw !== '' ? json_decode( $raw, true ) : null;
		return is_array( $list ) ? $list : array();
	}

	/**
	 * Them 1 muc vao dau nhat ky va cat bot phan qua han muc.
	 *
	 * Muc moi nhat dung DAU mang: danh sach hien ra cho nguoi dung cung xep moi-nhat-truoc, va cat bot
	 * chi con la array_slice tu dau — khong phai dao mang moi lan ghi.
	 *
	 * 'changes' chi chua gia tri CU cua dung nhung field da doi, KHONG chup ca trang: chup ca trang thi
	 * moi muc nang bang toan bo noi dung trang (x20 muc nam chung 1 hang postmeta), va luc khoi phuc se
	 * ghi de ca nhung o nguoi dung sua sau do o cho khac — bien "lui 1 buoc" thanh "xoa het viec da lam".
	 *
	 * public CO CHU DICH: AI_Live_Edit::push_history() do tim ham nay qua is_callable() de day lan sua
	 * cua AI vao CHUNG mot nhat ky voi sua tay (de tab Lich su la 1 dong thoi gian duy nhat, khong phai
	 * 2 danh sach roi nhau). Con private thi ben do lang le bo qua va moi thay doi do AI ghi se khong
	 * bao gio lui lai duoc. $changes la map meta_key (KHONG tien to _wpds_) => gia tri CU.
	 *
	 * $source phan biet AI ghi hay nguoi dung ghi tay hay ghi do khoi phuc — chi dung de HIEN THI badge
	 * o tab Lich su (khong anh huong logic ghi/khoi phuc). Mac dinh 'user' vi da so loi goi la tu
	 * handle_save() (sua tay); AI_Live_Edit truyen 'ai', handle_restore() truyen 'restore'.
	 *
	 * @return string Ma muc vua tao, hoac '' neu khong co gi doi (khong tao muc rong).
	 */
	public static function push_history( $post_id, array $changes, $source = 'user' ) {
		if ( empty( $changes ) ) {
			return '';
		}

		$user      = wp_get_current_user();
		$user_name = ( $user && $user->exists() ) ? $user->display_name : '';

		$entry = array(
			// uniqid() du dung o day: ma nay chi phai duy nhat TRONG PHAM VI 1 trang va 20 muc, khong
			// phai bi mat (biet ma cung khong lam duoc gi neu khong co quyen edit_page). Co $more_entropy
			// vi 2 request luu cung mot microsecond se de ra 2 muc TRUNG ma, ma khoi phuc thi lay muc dau
			// tien khop — nguoi dung bam muc nay lai duoc lui ve muc kia. Bo dau "." de ma con dat vua
			// trong 1 doan cua duong dan REST.
			'id'        => str_replace( '.', '', uniqid( '', true ) ),
			// current_time('mysql') — gio DIA PHUONG cua site, dung cai ma nguoi dung nhin thay tren
			// wp-admin; dung gmdate() se lech muoi may tieng so voi moi cho khac trong plugin.
			'time'      => current_time( 'mysql' ),
			'user_id'   => (int) get_current_user_id(),
			'user_name' => $user_name,
			'source'    => in_array( $source, array( 'user', 'ai', 'restore' ), true ) ? $source : 'user',
			'count'     => count( $changes ),
			'changes'   => $changes,
		);

		$list = self::history( $post_id );
		array_unshift( $list, $entry );
		if ( count( $list ) > self::HISTORY_LIMIT ) {
			$list = array_slice( $list, 0, self::HISTORY_LIMIT );
		}

		// Cat them lan nua theo DUNG LUONG. Dem 20 muc thoi la chua du: 1 lan bam "Luu tat ca" tren trang
		// nhieu o richtext de ra 1 muc om vai chuc KB, x20 muc trong CUNG 1 hang postmeta ma WordPress
		// nap toan bo vao bo nho moi lan cham toi post — ke ca request front-end cua khach. Bo tu muc CU
		// NHAT tro di, luon giu lai it nhat muc vua tao (lui duoc 1 buoc van hon khong lui duoc buoc nao).
		$json = wp_json_encode( $list );
		while ( is_string( $json ) && strlen( $json ) > self::HISTORY_MAX_BYTES && count( $list ) > 1 ) {
			array_pop( $list );
			$json = wp_json_encode( $list );
		}
		if ( ! is_string( $json ) ) {
			// Encode hong (du lieu cu khong phai UTF-8 hop le) thi THA khong ghi con hon ghi de nhat ky
			// dang co bang chuoi rong — lan sua nay mat dau vet, nhung cac muc cu van con lui duoc.
			return '';
		}

		// wp_slash() BAT BUOC: update_post_meta() chay wp_unslash() len gia tri, khong bao truoc thi moi
		// dau "\" cua chuoi JSON bi an mat va lan sau json_decode() tra null — dung loi da tung lam hong
		// _wpds_field_schema cua toan bo trang da deploy.
		update_post_meta( $post_id, self::HISTORY_META, wp_slash( $json ) );

		return $entry['id'];
	}

	/**
	 * Nhan doc duoc cua 1 meta_key trong danh sach lich su.
	 *
	 * Lay nhan tu gia tri HIEN TAI chu khong tu gia tri cu dang luu trong muc lich su: mot la de danh
	 * sach lich su khong vo tinh lo lai noi dung cu (danh sach phai nhe va khong keo theo du lieu), hai
	 * la de nhan o day trung khop voi nhan dang hien trong panel Sua — nguoi dung nhin ten la nhan ra
	 * ngay minh dang lui o nao.
	 */
	private static function label_of( $post_id, $meta_key, array $allowed ) {
		if ( ! isset( $allowed[ $meta_key ] ) ) {
			return $meta_key;
		}
		return self::make_label( $allowed[ $meta_key ], get_post_meta( $post_id, '_wpds_' . $meta_key, true ) );
	}

	/**
	 * So do field cua trang. Doc _wpds_field_schema truoc; HONG hoac RONG thi DUNG LAI tu chinh recipe
	 * (page.json) cua phien ban dang hien thi roi ghi de lai (lan sau khong phai dung lai duong vong nay).
	 *
	 * Vi sao phai co duong cuu ho: cho toi ban 0.4.7, moi noi ghi JSON vao postmeta deu quen
	 * wp_slash() — ma update_post_meta() lai chay wp_unslash() len gia tri, an sach dau "\" cua JSON
	 * (\" thanh ", ư thanh u01b0). Ket qua: chuoi luu xuong KHONG con json_decode() lai duoc,
	 * va vi loi chi lo ra khi noi dung co dau nhay hoac tieng Viet nen no da nam im tu lau.
	 * Dau "\" da mat khong tai tao lai duoc, nen KHONG the va chuoi cu; phai dung lai tu nguon khac.
	 *
	 * public CO CHU DICH: AI_Live_Edit::schema_entries() hoi ham nay qua is_callable() vi CHI o day moi
	 * co duong cuu ho doc lai recipe.
	 */
	public static function schema( $post_id ) {
		$raw    = get_post_meta( $post_id, '_wpds_field_schema', true );
		$schema = is_string( $raw ) && $raw !== '' ? json_decode( $raw, true ) : null;
		if ( is_array( $schema ) && ! empty( $schema ) ) {
			return $schema;
		}

		$rebuilt = self::rebuild_schema_from_recipe( $post_id );
		if ( ! empty( $rebuilt ) ) {
			update_post_meta( $post_id, '_wpds_field_schema', wp_slash( wp_json_encode( $rebuilt ) ) );
		}
		return $rebuilt;
	}

	/**
	 * Dung lai so do field tu recipe cua phien ban dang hien thi: moi phan kieu html liet ke san cac o
	 * (meta_key => kieu + gia tri goc) va cac vong lap (repeater) cua no — nguon dang tin nhat co the co,
	 * chinh la thu Page_Renderer dung de hien trang, nen so do dung lai tu day KHONG THE lech voi thuc te.
	 */
	private static function rebuild_schema_from_recipe( $post_id ) {
		$ctx = Page_Renderer::context( (int) $post_id );
		if ( ! $ctx ) {
			return array();
		}

		$fields = array();
		foreach ( $ctx['recipe']['parts'] as $part ) {
			if ( 'html' !== $part['kind'] ) {
				continue;
			}
			foreach ( isset( $part['fields'] ) && is_array( $part['fields'] ) ? $part['fields'] : array() as $meta_key => $spec ) {
				$fields[] = self::schema_entry_from_meta_key( (string) $meta_key, isset( $spec['type'] ) ? (string) $spec['type'] : 'text', array() );
			}
			foreach ( isset( $part['repeaters'] ) && is_array( $part['repeaters'] ) ? $part['repeaters'] : array() as $meta_key => $rep ) {
				$sub_fields = array();
				foreach ( isset( $rep['types'] ) && is_array( $rep['types'] ) ? $rep['types'] : array() as $sub_key => $sub_type ) {
					$sub_fields[] = array( 'field_key' => (string) $sub_key, 'type' => (string) $sub_type, 'label' => (string) $sub_key );
				}
				$fields[] = self::schema_entry_from_meta_key( (string) $meta_key, 'repeater', $sub_fields );
			}
		}
		return $fields;
	}

	/** Mot dong so do tu meta_key "{section_key}__{field_key}" (Render_Compiler ghep theo dung chieu nay). */
	private static function schema_entry_from_meta_key( $meta_key, $type, array $sub_fields ) {
		$parts       = explode( '__', $meta_key, 2 );
		$section_key = count( $parts ) === 2 ? $parts[0] : '';
		$field_key   = count( $parts ) === 2 ? $parts[1] : $meta_key;
		$entry       = array(
			'section_key' => $section_key,
			'field_key'   => $field_key,
			'meta_key'    => $meta_key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- day la TEN FIELD mo ta schema tra ve cho REST response, khong phai tham so get_posts()/WP_Query.
			'type'        => $type,
			'label'       => $field_key,
		);
		if ( 'repeater' === $type ) {
			$entry['repeater_item_fields'] = $sub_fields;
		}
		return $entry;
	}

	/** Giong Meta_Boxes::meta_key_of() — schema cu (truoc khi co meta_key) roi ve field_key tho. */
	private static function meta_key_of( array $field ) {
		return isset( $field['meta_key'] ) && $field['meta_key'] !== '' ? $field['meta_key'] : $field['field_key'];
	}

	/**
	 * Lan dau duoc hoi toi thi CHUP gia tri hien tai lam moc "ban goc" roi luu lai.
	 *
	 * Voi trang deploy TU SAU khi co ham nay, gia tri hien tai luc do dung la seed goc. Voi trang
	 * deploy TU TRUOC ma da tung bi sua qua man Edit Page cu, moc nay se la "ban truoc khi mo Live
	 * Canvas" chu khong phai ban compile dau tien — chap nhan duoc va van dung nghia "lui ve truoc
	 * khi toi bat dau sua", quan trong hon la luon co cho de lui.
	 *
	 * KHONG return som khi da co anh chup cu: cac key CON THIEU van phai duoc bo sung. Deploy lai co the
	 * them field moi vao so do, ma anh chup thi da dong bang tu lan mo Live Canvas dau tien — thieu buoc
	 * bo sung nay thi rieng may o moi them se khong co moc goc, va nut "Hoan tac ve ban goc" cua chung
	 * im lang khong lam gi (server bo qua vi khong biet lui ve dau). Gia tri chup cho key moi la gia tri
	 * ngay sau deploy, tuc dung nghia "ban goc" that.
	 */
	private static function seed_map( $post_id, array $schema ) {
		$raw   = get_post_meta( $post_id, self::SEED_META, true );
		$saved = is_string( $raw ) && $raw !== '' ? json_decode( $raw, true ) : null;
		$seed  = is_array( $saved ) ? $saved : array();

		$keys = array();
		foreach ( $schema as $field ) {
			if ( ! empty( $field['field_key'] ) ) {
				$keys[] = self::meta_key_of( $field );
			}
		}
		// 6 field SEO cung phai co moc goc: chung khong nam trong _wpds_field_schema nhung van la o sua
		// duoc qua REST, va gia tri null ("ve ban goc") phai chay duoc cho MOI o — khong the co o thi lui
		// duoc o thi khong ma nguoi dung khong hieu vi sao.
		foreach ( array_keys( Meta_Boxes::seo_field_defs() ) as $seo_key ) {
			$keys[] = $seo_key;
		}

		$added = false;
		foreach ( $keys as $meta_key ) {
			if ( array_key_exists( $meta_key, $seed ) ) {
				continue;
			}
			$seed[ $meta_key ] = get_post_meta( $post_id, '_wpds_' . $meta_key, true );
			$added             = true;
		}

		if ( $added || ! is_array( $saved ) ) {
			update_post_meta( $post_id, self::SEED_META, wp_slash( wp_json_encode( $seed ) ) );
		}
		return $seed;
	}

	/**
	 * Nhan hien thi cho nguoi dung. Render_Compiler dat ten field tu dong la auto_0/auto_1/... khi
	 * HTML nguon khong co goi y nao — in nguyen "auto_37" ra sidebar thi khong ai biet la o nao,
	 * nen suy nhan tu chinh NOI DUNG cua field (cat ngan), giong cach trinh duyet dat ten tab.
	 */
	private static function make_label( array $field, $value ) {
		$explicit = isset( $field['label'] ) ? trim( (string) $field['label'] ) : '';
		if ( $explicit !== '' && $explicit !== $field['field_key'] ) {
			return $explicit;
		}

		$type = isset( $field['type'] ) ? $field['type'] : 'text';
		if ( $type === 'repeater' ) {
			return 'Danh sách — ' . count( (array) $value ) . ' mục';
		}
		if ( $type === 'image' ) {
			$path = is_scalar( $value ) ? wp_parse_url( (string) $value, PHP_URL_PATH ) : '';
			return 'Ảnh' . ( $path ? ' — ' . basename( $path ) : '' );
		}

		$text = is_scalar( $value ) ? wp_strip_all_tags( (string) $value ) : '';
		$text = trim( preg_replace( '/\s+/', ' ', $text ) );
		if ( $text === '' ) {
			return $field['field_key'];
		}
		if ( function_exists( 'mb_strlen' ) && mb_strlen( $text ) > 46 ) {
			return mb_substr( $text, 0, 46 ) . '…';
		}
		if ( strlen( $text ) > 46 ) {
			return substr( $text, 0, 46 ) . '…';
		}
		return $text;
	}

	/** Lam sach 1 field repeater — cung quy tac voi Meta_Boxes::save(): chi giu dung cac o con da khai bao. */
	private static function sanitize_repeater( $rows, array $field ) {
		$sub_fields = isset( $field['repeater_item_fields'] ) && is_array( $field['repeater_item_fields'] ) ? $field['repeater_item_fields'] : array();
		$sub_types  = wp_list_pluck( $sub_fields, 'type', 'field_key' );

		$clean = array();
		foreach ( (array) $rows as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$clean_row = array();
			foreach ( $sub_types as $sub_key => $sub_type ) {
				$clean_row[ $sub_key ] = isset( $row[ $sub_key ] ) ? Meta_Boxes::sanitize_value( $row[ $sub_key ], $sub_type ) : '';
			}
			$clean[] = $clean_row;
		}
		return $clean;
	}
}
