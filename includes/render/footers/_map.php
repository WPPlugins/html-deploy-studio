<?php
/**
 * "Bản đồ" — partial MỚI (08-2026, theo yêu cầu trực tiếp "Footer 2 — Footer Modern muốn chèn bản
 * đồ", sau đó mở rộng theo yêu cầu tiếp "thêm cho cả 3 mẫu Footer"). CÙNG bộ nội dung Footer dùng
 * chung ($wpds_f_settings, xem docblock Layouts_Options::footer_settings()) như 7 partial còn lại —
 * bất kỳ biến thể nào include file này đều tự động lấy đúng địa chỉ/trạng thái BẬT-TẮT đang lưu,
 * KHÔNG cần biến riêng. CẢ 3 variant-{1,2,3}.php đều include partial này — variant-1/2.php (grid cố
 * định 4 track) bọc trong 1 "wpds-footer-col" thay chỗ 1 nhóm liên kết; variant-3.php (grid auto-fit)
 * chỉ thêm làm 1 "cột" cuối hàng, không cần bớt nhóm nào. CHỈ xuất 1 khối <div>+<iframe> THUẦN (không
 * tự set max-width/padding canh giữa) — kích thước thật do NGỮ CẢNH nơi include quyết định qua CSS
 * ngoài (xem shortcodes.css).
 *
 * Kỹ thuật nhúng bản đồ GIỐNG HỆT shortcode [wpds_map] có sẵn (xem
 * Shortcode_Engine::render_map()) — iframe "google.com/maps?q={địa chỉ}&output=embed", KHÔNG cần
 * API key, không cần lat/lng riêng. Tắt hoặc chưa nhập địa chỉ → return sớm, không in 1 <div> rỗng
 * (cùng quy ước "chỉ in mục có nội dung thật" với _contact.php/_newsletter.php).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( empty( $wpds_f_settings['map_enabled'] ) || trim( (string) $wpds_f_settings['map_address'] ) === '' ) {
	return;
}
?>
<div class="wpds-footer-map">
	<iframe class="wpds-footer-map-embed" src="https://www.google.com/maps?q=<?php echo rawurlencode( $wpds_f_settings['map_address'] ); ?>&output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="<?php esc_attr_e( 'Bản đồ', 'html-deploy-studio' ); ?>"></iframe>
</div>
