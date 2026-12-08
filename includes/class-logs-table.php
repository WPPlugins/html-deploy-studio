<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\\WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Bang lich su Deploy — TUNG dung lai WP_List_Table cua WordPress core (man Deploy History cu goi
 * new Logs_Table()->prepare_items()->display()).
 *
 * 08-2026 (redesign theo mockup khach hang gui — o tim kiem/loc trang thai/khoang thoi gian/xuat
 * Excel/the thong ke, thu WP_List_Table KHONG dap ung san): Admin_Pages::render_deploy_history() gio
 * tu ve bang rieng, doc du lieu qua DB::query_history() (co loc/tim/phan trang server-side THAT, khac
 * get_latest(50) cu). Class nay KHONG BI XOA — 3 ham static duoi day
 * (status_badge_html()/mode_badge_html()/rollback_button_html()) van la NOI DUY NHAT giu logic hien
 * badge/nut Khoi phuc, dung CHUNG boi Dashboard/Project Detail/Deploy History moi/Projects grid —
 * xoa se phai viet lai logic do o 4 noi rieng le. Rieng phan WP_List_Table THAT SU (constructor/
 * get_columns()/prepare_items()/column_default()/column_actions()/resolve_post_id() — tu day tro
 * xuong) khong con noi nao goi toi nua (khong con `new Logs_Table()` nao trong code), giu lai thuan
 * de tham khao/khong pha vo API cong khai neu co plugin/child-theme nao tung dua vao.
 */
class Logs_Table extends \WP_List_Table {

	public function __construct() {
		parent::__construct( array(
			'singular' => 'deploy',
			'plural'   => 'deploys',
			'ajax'     => false,
		) );
	}

	/** @var array [ page_key => post_id (0 neu khong tim thay) ] — cache trong 1 lan render bang, tranh query lap lai cho nhieu dong cung 1 trang. */
	private $post_id_cache = array();

	public function get_columns() {
		return array(
			'id'       => 'ID',
			'page'     => 'Trang',
			'mode'     => 'Chế độ',
			'version'  => 'Version',
			'status'   => 'Trạng thái',
			'counts'   => 'Kết quả',
			'duration' => 'Thời gian chạy',
			'author'   => 'Người deploy',
			'created'  => 'Ngày deploy',
			'log'      => 'Log',
			'actions'  => 'Hành động',
		);
	}

	public function prepare_items() {
		$this->_column_headers = array( $this->get_columns(), array(), array() );
		$this->items           = DB::get_latest( 50 );
	}

	/**
	 * Doi chieu page_key (luu tren dong deploy) ve dung post — moi trang deploy KHAC NHAU co the
	 * xen ke trong CUNG 1 danh sach nay (khong con 1 theme dai dien cho toan bo nhu ban truoc),
	 * nen can cot nay de admin biet nut Khoi phuc cua 1 dong se anh huong DUNG trang nao.
	 */
	private function resolve_post_id( $page_key ) {
		if ( $page_key === '' ) {
			return 0;
		}
		if ( isset( $this->post_id_cache[ $page_key ] ) ) {
			return $this->post_id_cache[ $page_key ];
		}
		$ids = get_posts( array(
			'post_type'      => 'page',
			'post_status'    => 'any',
			'meta_key'       => '_wpds_page_key', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- meta rieng cua plugin, tra 1 post duy nhat theo page_key cho bang Deploy History.
			'meta_value'     => $page_key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- xem ghi chu tren.
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		) );
		$post_id                          = ! empty( $ids ) ? (int) $ids[0] : 0;
		$this->post_id_cache[ $page_key ] = $post_id;
		return $post_id;
	}

	public function column_default( $item, $column_name ) {
		switch ( $column_name ) {
			case 'id':
				return '#' . intval( $item->id );
			case 'page':
				$post_id = $this->resolve_post_id( $item->page_key );
				if ( ! $post_id ) {
					return $item->page_key !== '' ? '<em>' . esc_html( $item->page_key ) . ' (trang đã xoá)</em>' : '<span style="color:#8c8f94;">—</span>';
				}
				return '<a href="' . esc_url( get_edit_post_link( $post_id ) ) . '">' . esc_html( get_the_title( $post_id ) ) . '</a>';
			case 'version':
				return esc_html( $item->version );
			case 'status':
				return self::status_badge_html( $item->status );
			case 'counts':
				// (string) ep null -> '' truoc json_decode() — cot *_json la LONGTEXT NULL, PHP 8.1+
				// deprecated khi truyen thang null (dong bo voi Admin_Pages::render_deploy_history_row()
				// du nhanh nay hien khong con noi nao goi toi, xem docblock class o dau file).
				$counts = json_decode( (string) $item->counts_json, true );
				if ( ! is_array( $counts ) ) {
					return '—';
				}
				$parts = array();
				foreach ( $counts as $k => $v ) {
					$parts[] = esc_html( $k ) . ': ' . intval( $v );
				}
				return implode( ', ', $parts );
			case 'mode':
				return self::mode_badge_html( $item->deploy_mode );
			case 'duration':
				return number_format_i18n( $item->duration_ms ) . ' ms';
			case 'author':
				$user = get_userdata( $item->author_id );
				return $user ? esc_html( $user->display_name ) : sprintf( 'Người dùng đã bị xoá (#%d)', (int) $item->author_id );
			case 'created':
				return esc_html( mysql2date( 'd/m/Y H:i', $item->created_at ) );
			case 'log':
				$warnings = json_decode( (string) $item->warnings_json, true );
				$errors   = json_decode( (string) $item->errors_json, true );
				if ( empty( $warnings ) && empty( $errors ) ) {
					return '—';
				}
				ob_start();
				?>
				<details>
					<summary>Xem log</summary>
					<pre style="white-space:pre-wrap;max-width:320px;font-size:11px;"><?php
						if ( ! empty( $errors ) ) {
							echo esc_html( "Lỗi:\n- " . implode( "\n- ", (array) $errors ) . "\n" );
						}
						if ( ! empty( $warnings ) ) {
							echo esc_html( "Cảnh báo:\n- " . implode( "\n- ", (array) $warnings ) );
						}
					?></pre>
				</details>
				<?php
				return ob_get_clean();
		}
		return '';
	}

	/**
	 * Nut "Khoi phuc" + "Xoa" — chi hien voi ban deploy da tung thanh cong ('success'/'archived').
	 * Khoi phuc CAN doi chieu duoc ve dung 1 trang con ton tai VA thu muc noi dung cua no van con
	 * tren dia (chua bi Version_Manager don dep vi vuot quota giu lai) — xem Version_Manager::rollback() +
	 * Plugin::handle_rollback_submit(). Xoa (Plugin::handle_delete_version_submit()) khong doi hoi
	 * thu muc con ton tai (xoa duoc ca ban "Đã dọn dẹp" de gon dong log), nhung KHONG hien cho ban
	 * dang la phien ban DANG HIEN THI cua trang — xoa thu do se lam trang 404 ngay lap tuc.
	 */
	public function column_actions( $item ) {
		if ( ! in_array( $item->status, array( 'success', 'archived' ), true ) ) {
			return '—';
		}

		$post_id = $this->resolve_post_id( $item->page_key );
		$buttons = array( self::rollback_button_html( $item, $post_id ) );

		if ( $post_id ) {
			ob_start();
			?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;"
				data-wpds-confirm="Xoá vĩnh viễn phiên bản deploy này (file trên server lẫn dòng log)? Không thể hoàn tác." data-wpds-confirm-title="Xoá phiên bản deploy?" data-wpds-confirm-ok="Xoá vĩnh viễn" data-wpds-confirm-tone="danger">
				<input type="hidden" name="action" value="wpds_delete_version">
				<input type="hidden" name="deploy_id" value="<?php echo intval( $item->id ); ?>">
				<?php wp_nonce_field( 'wpds_delete_version' ); ?>
				<button type="submit" class="button button-small button-link-delete">Xoá</button>
			</form>
			<?php
			$buttons[] = ob_get_clean();
		}

		return implode( ' ', $buttons );
	}

	/** Badge trạng thái deploy (success/failed/pending/archived) — dùng .wpds-ui-badge (Phase 1 design system) để Dashboard/Timeline tái sử dụng thay vì lặp lại inline style. */
	public static function status_badge_html( $status ) {
		$map = array(
			'success'  => array( 'Thành công', 'wpds-ui-badge-success' ),
			'failed'   => array( 'Thất bại', 'wpds-ui-badge-danger' ),
			'pending'  => array( 'Đang chạy', 'wpds-ui-badge-warning' ),
			'archived' => array( 'Đã lưu trữ', '' ),
		);
		if ( ! isset( $map[ $status ] ) ) {
			return '<span class="wpds-ui-badge">' . esc_html( $status ) . '</span>';
		}
		list( $label, $variant ) = $map[ $status ];
		return '<span class="wpds-ui-badge ' . esc_attr( $variant ) . '">' . esc_html( $label ) . '</span>';
	}

	/** Badge chế độ deploy (landing_page/website) — dùng .wpds-ui-badge-primary cho website. */
	public static function mode_badge_html( $deploy_mode ) {
		return $deploy_mode === 'website'
			? '<span class="wpds-ui-badge wpds-ui-badge-primary">Website</span>'
			: '<span class="wpds-ui-badge">Landing</span>';
	}

	/**
	 * Nút/trạng thái "Khôi phục" cho 1 dòng deploy — tách ra từ column_actions() để Dashboard
	 * (Quick Deploy) và Project Detail (Timeline) dùng lại ĐÚNG 1 form/logic thay vì copy riêng.
	 * $post_id = 0 (không đối chiếu được về trang nào) → "Không rõ trang"; đang là bản active của
	 * trang → "Đang sử dụng trên website" (08-2026, theo yêu cầu trực tiếp — "Đang hiển thị" cũ dễ
	 * hiểu lầm là "đang HIỂN THỊ TRÊN MÀN HÌNH này" thay vì "đây LÀ bản đang chạy thật trên site");
	 * thư mục render đã bị Version_Manager dọn dẹp → "Đã dọn dẹp"; còn lại mới là form rollback thật
	 * (action=wpds_rollback, cùng nonce với column_actions() cũ).
	 */
	public static function rollback_button_html( $deploy_row, $post_id ) {
		if ( ! $post_id ) {
			return '<span class="wpds-ui-badge">Không rõ trang</span>';
		}

		$current_deploy_id = (int) get_post_meta( $post_id, '_wpds_deploy_id', true );
		if ( $current_deploy_id === (int) $deploy_row->id ) {
			return '<em>Đang sử dụng trên website</em>';
		}

		$paths = Version_Manager::version_dir_paths( $deploy_row->page_key, $deploy_row->version );
		if ( empty( $deploy_row->page_key ) || ! is_dir( $paths['render'] ) ) {
			return '<span class="wpds-ui-badge">Đã dọn dẹp</span>';
		}

		ob_start();
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;"
			data-wpds-confirm="Khôi phục trang này về phiên bản đã chọn? Nội dung hiện tại sẽ bị thay thế." data-wpds-confirm-title="Khôi phục phiên bản?" data-wpds-confirm-ok="Khôi phục" data-wpds-confirm-tone="primary">
			<input type="hidden" name="action" value="wpds_rollback">
			<input type="hidden" name="deploy_id" value="<?php echo intval( $deploy_row->id ); ?>">
			<input type="hidden" name="post_id" value="<?php echo intval( $post_id ); ?>">
			<?php wp_nonce_field( 'wpds_rollback' ); ?>
			<button type="submit" class="wpds-ui-btn wpds-ui-btn-primary">Khôi phục</button>
		</form>
		<?php
		return ob_get_clean();
	}
}
