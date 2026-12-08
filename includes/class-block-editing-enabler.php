<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "Bật sửa từng khối" cho 1 trang ĐÃ deploy từ trước với editable_fields đang rỗng (vd import
 * trước khi có Block_Detector, hoặc HTML không có khối nào đạt tiêu chuẩn tự nhận diện lúc đó).
 * KHÔNG cần file .html gốc lúc upload (thư mục import gốc không có postmeta nào trỏ lại được,
 * xem class-html-import-engine.php) — chụp lại HTML THẬT SỰ đang hiển thị (Page_Renderer::render(), đúng thứ
 * Front_Renderer dùng mỗi request thật), phân
 * tích lại bằng ĐÚNG Block_Detector, rồi biên dịch lại NGAY TRONG version hiện tại (không tạo
 * version/thư mục mới — xem lý do ở Render_Compiler::recompile_section()).
 */
class Block_Editing_Enabler {

	/**
	 * @param int $post_id
	 * @return array { success: bool, error?: string, fields_detected?: int }
	 */
	public static function enable( $post_id ) {
		$page_key = get_post_meta( $post_id, '_wpds_page_key', true );
		$version  = get_post_meta( $post_id, '_wpds_render_version', true );
		if ( $page_key === '' || $version === '' ) {
			return array( 'success' => false, 'error' => 'Trang này chưa có phiên bản deploy hợp lệ để phân tích.' );
		}

		$paths = Version_Manager::version_dir_paths( $page_key, $version );
		$ctx   = Page_Renderer::context( $post_id );
		if ( ! $ctx ) {
			return array( 'success' => false, 'error' => 'Không tìm thấy nội dung đang hiển thị của trang này trên server (có thể phiên bản đã bị dọn dẹp, hoặc trang được deploy bằng bản plugin cũ — hãy deploy lại).' );
		}

		$html = (string) Page_Renderer::render( $post_id );
		if ( trim( $html ) === '' ) {
			return array( 'success' => false, 'error' => 'Trang này hiện không có nội dung để phân tích.' );
		}

		$dom = Html_Utils::load( $html );
		if ( ! $dom ) {
			return array( 'success' => false, 'error' => 'Không phân tích được nội dung HTML hiện tại của trang.' );
		}
		$xpath = new \DOMXPath( $dom );
		$node  = $xpath->query( '//*[@data-wpds-section="main"]' )->item( 0 );
		if ( ! $node ) {
			return array( 'success' => false, 'error' => 'Không tìm thấy khu vực nội dung chính (data-wpds-section="main") trong trang.' );
		}

		$editable_fields = Block_Detector::detect( $node );
		if ( empty( $editable_fields ) ) {
			return array( 'success' => false, 'error' => 'Không tự nhận diện được khối nội dung nào có thể sửa trong trang này.' );
		}

		$section_manifest = array( 'editable_fields' => $editable_fields );

		$compiler = new Render_Compiler();
		$result   = $compiler->recompile_section( $dom, $node, $section_manifest, 'main', $page_key, $version );
		$errors   = $compiler->get_errors();
		if ( ! empty( $errors ) ) {
			return array( 'success' => false, 'error' => implode( ' ', $errors ) );
		}

		// Thay DUNG phan "main" trong recipe cua version HIEN TAI — khong tao version/thu muc moi
		// (xem ly do o Render_Compiler::recompile_section()): URL asset trong $html da chup von da la
		// tuyet doi, tro dung thu muc version nay roi, giu nguyen version tranh phai copy lai asset/viet
		// lai URL sang 1 thu muc khac.
		$recipe = $ctx['recipe'];
		$idx    = Page_Recipe::find_part( $recipe, 'main' );
		if ( null === $idx || 'html' !== $recipe['parts'][ $idx ]['kind'] ) {
			return array( 'success' => false, 'error' => 'Không tìm thấy phần nội dung chính (main) trong dữ liệu của phiên bản đang chạy.' );
		}
		// HTML chup duoc KHONG con the <style> (CSS cua vung nam trong recipe) nen phan moi khong tu co
		// CSS — giu nguyen CSS cua phan cu.
		$result['part']['css']   = isset( $recipe['parts'][ $idx ]['css'] ) ? $recipe['parts'][ $idx ]['css'] : array();
		$recipe['parts'][ $idx ] = $result['part'];
		if ( ! Page_Recipe::save( $paths['render'], $recipe ) ) {
			return array( 'success' => false, 'error' => 'Không ghi được nội dung đã biên dịch lại lên server.' );
		}

		update_post_meta( $post_id, '_wpds_field_schema', wp_slash( wp_json_encode( $result['field_schema'] ) ) );
		foreach ( $result['seed_meta'] as $meta_key => $meta_val ) {
			if ( is_array( $meta_val ) ) {
				continue; // repeater -- Block_Detector chua tu sinh loai nay, phong ho neu sau nay co them.
			}
			// add_post_meta(..., true): chi ghi neu key nay CHUA co -- lan dau field nay ton tai
			// nen luon ghi duoc, giu dung nguyen tac "khong de admin da sua bi ghi de" da dung
			// xuyen suot du an (xem Deploy_Engine::deploy()).
			add_post_meta( $post_id, '_wpds_' . $meta_key, $meta_val, true );
		}

		return array( 'success' => true, 'fields_detected' => count( $editable_fields ) );
	}
}
