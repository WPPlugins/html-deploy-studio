<?php
/**
 * Icon mang xa hoi — 1 trong 7 partial dung CHUNG boi ca 3 bien the (xem docblock
 * Layouts_Options::footer_settings()). $wpds_f_settings['social_links'] la mang {id,platform,label,url,
 * enabled} — CHI in muc BAT (enabled) VA co URL that (URL rong = chua cau hinh, khong dang de link "#"
 * gia). Icon chon theo "platform" (danh sach CO DINH, xem $wpds_f_social_icons duoi day — khop voi
 * Layouts_Options::sanitize_footer_social_links()).
 *
 * Icon THAT (08-2026, theo yeu cau truc tiep kem anh chup "sửa lại icon mạng xã hội cho đẹp hiển thị
 * đúng các mạng xã hội" — ban truoc CHI la 1 chu cai/viet tat trong hinh tron ("f"/"IG"/"▶"/"TT"), qua
 * nho va khong giong logo that nao ca) — 7/8 platform dung nguyen path icon THUONG HIEU that (chuan
 * "Bootstrap Icons" — 16x16 viewBox goc, KHONG dung thu vien/CDN nao, chi copy path tinh vao day), scale
 * xuong 14x14 roi dat giua khung tron 24x24 currentColor (giu nguyen quy uoc mau/hover cu — vien tron
 * doi mau theo currentColor luc hover, xem .wpds-footer-social a:hover trong shortcodes.css). Rieng
 * "zalo" (app noi bo VN, khong co trong bat ky bo icon thuong hieu chuan nao) dung 1 khung chat-bubble
 * don gian thay the — khong phai logo that nhung it nhat GIONG Y NGHIA "nhan tin" hon 1 chu "Z" tho.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// Moi path duoi day nguyen ban viewBox "0 0 16 16" (Bootstrap Icons brand set, rieng zalo tu ve) —
// $wpds_f_social_icons luu DUNG 1 the <path> hoan chinh, KHONG can bien doi gi them ngoai
// transform scale+dat giua o $wpds_f_icon_transform ben duoi.
$wpds_f_social_icons = array(
	'facebook'  => '<path d="M16 8.049c0-4.446-3.582-8.05-8-8.05C3.58 0-.002 3.603-.002 8.05c0 4.017 2.926 7.347 6.75 7.951v-5.625h-2.03V8.05H6.75V6.275c0-2.017 1.195-3.131 3.022-3.131.876 0 1.791.157 1.791.157v1.98h-1.009c-.993 0-1.303.621-1.303 1.258v1.51h2.218l-.354 2.326H9.25V16c3.824-.604 6.75-3.934 6.75-7.951z"/>',
	'instagram' => '<path d="M8 0C5.829 0 5.556.01 4.703.048 3.85.088 3.269.222 2.76.42a3.917 3.917 0 0 0-1.417.923A3.927 3.927 0 0 0 .42 2.76C.222 3.268.087 3.85.048 4.703.01 5.556 0 5.829 0 8.001c0 2.172.01 2.444.048 3.297.04.852.174 1.433.372 1.942.205.526.478.972.923 1.417.444.445.89.719 1.416.923.51.198 1.09.333 1.942.372C5.555 15.99 5.827 16 8 16s2.444-.01 3.298-.048c.851-.04 1.434-.174 1.943-.372a3.916 3.916 0 0 0 1.416-.923c.445-.445.718-.891.923-1.417.197-.509.332-1.09.372-1.942C15.99 10.445 16 10.173 16 8s-.01-2.445-.048-3.299c-.04-.851-.175-1.433-.372-1.941a3.926 3.926 0 0 0-.923-1.417A3.911 3.911 0 0 0 13.24.42c-.51-.198-1.092-.333-1.943-.372C10.443.01 10.172 0 8 0Zm0 1.442c2.136 0 2.389.007 3.233.046.78.035 1.204.166 1.486.275.373.145.64.319.92.599.28.28.453.546.598.92.11.281.24.705.275 1.485.039.845.047 1.098.047 3.234s-.008 2.389-.047 3.233c-.035.78-.166 1.204-.275 1.486a2.47 2.47 0 0 1-.599.92c-.28.28-.546.453-.92.598-.28.11-.704.24-1.485.275-.845.039-1.097.047-3.233.047s-2.389-.008-3.233-.047c-.78-.035-1.204-.166-1.486-.275a2.478 2.478 0 0 1-.92-.599 2.48 2.48 0 0 1-.6-.92c-.109-.281-.24-.705-.275-1.485-.038-.845-.046-1.098-.046-3.234s.008-2.389.046-3.233c.035-.78.166-1.204.276-1.486.145-.373.319-.64.599-.92.28-.28.546-.453.92-.598.282-.11.705-.24 1.485-.276.845-.038 1.098-.046 3.234-.046Zm0 2.455a4.103 4.103 0 1 0 0 8.206 4.103 4.103 0 0 0 0-8.206Zm0 6.762a2.66 2.66 0 1 1 0-5.318 2.66 2.66 0 0 1 0 5.318Zm5.23-6.925a.96.96 0 1 1-1.921 0 .96.96 0 0 1 1.92 0Z"/>',
	'youtube'   => '<path d="M8.051 1.999h.089c.822.003 4.987.033 6.11.335a2.01 2.01 0 0 1 1.415 1.42c.101.38.172.883.22 1.402l.01.104.022.26.008.104c.065.914.073 1.77.074 1.957v.075c-.001.194-.01 1.108-.082 2.06l-.008.105-.009.104c-.05.572-.124 1.14-.235 1.558a2.007 2.007 0 0 1-1.415 1.42c-1.16.312-5.569.334-6.18.335h-.142c-.309 0-1.587-.006-2.927-.052l-.17-.006-.087-.004-.171-.007-.171-.007c-1.11-.049-2.167-.128-2.654-.26a2.007 2.007 0 0 1-1.415-1.419c-.111-.417-.185-.986-.235-1.558L.09 9.82l-.008-.104A31.4 31.4 0 0 1 0 7.68v-.123c.002-.215.01-.958.064-1.778l.007-.103.003-.052.008-.104.022-.26.01-.104c.048-.519.119-1.023.22-1.402a2.007 2.007 0 0 1 1.415-1.42c.487-.13 1.544-.21 2.654-.26l.17-.007.172-.006.086-.003.171-.007A99.788 99.788 0 0 1 7.858 2h.193zM6.4 5.209v4.818l4.157-2.408L6.4 5.209z"/>',
	'tiktok'    => '<path d="M9 0h1.98c.144.715.54 1.617 1.235 2.512C12.895 3.389 13.797 4 15 4v2c-1.753 0-3.07-.814-4-1.829V11a5 5 0 1 1-5-5v2a3 3 0 1 0 3 3V0Z"/>',
	'zalo'      => '<path d="M2 3h12a1 1 0 0 1 1 1v7a1 1 0 0 1-1 1H6.5L3 15v-3H2a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1z"/>',
	'linkedin'  => '<path d="M0 1.146C0 .513.526 0 1.175 0h13.65C15.474 0 16 .513 16 1.146v13.708c0 .633-.526 1.146-1.175 1.146H1.175C.526 16 0 15.487 0 14.854V1.146zm4.943 12.248V6.169H2.542v7.225h2.401zm-1.2-8.212c.837 0 1.358-.554 1.358-1.248-.015-.709-.52-1.248-1.342-1.248-.822 0-1.359.54-1.359 1.248 0 .694.521 1.248 1.327 1.248h.016zm4.908 8.212V9.359c0-.216.016-.432.08-.586.173-.431.568-.878 1.232-.878.869 0 1.216.662 1.216 1.634v3.865h2.401V9.25c0-2.22-1.184-3.252-2.764-3.252-1.274 0-1.845.7-2.165 1.193v.025h-.016l.016-.025V6.169h-2.4c.03.678 0 7.225 0 7.225h2.4z"/>',
	'twitter'   => '<path d="M12.6.75h2.454l-5.36 6.142L16 15.25h-4.937l-3.867-5.07-4.425 5.07H.316l5.733-6.57L0 .75h5.063l3.495 4.633L12.601.75Zm-.86 13.028h1.36L4.323 2.145H2.865z"/>',
	'pinterest' => '<path d="M8 0a8 8 0 0 0-2.915 15.452c-.07-.633-.134-1.606.027-2.297.146-.625.938-3.977.938-3.977s-.239-.479-.239-1.187c0-1.113.645-1.943 1.448-1.943.682 0 1.012.512 1.012 1.127 0 .686-.437 1.712-.663 2.663-.188.796.4 1.446 1.185 1.446 1.422 0 2.515-1.5 2.515-3.664 0-1.915-1.377-3.254-3.342-3.254-2.276 0-3.612 1.707-3.612 3.471 0 .688.265 1.425.595 1.826a.24.24 0 0 1 .056.23c-.061.252-.196.796-.222.907-.035.146-.116.177-.268.107-1-.465-1.624-1.926-1.624-3.1 0-2.523 1.834-4.84 5.286-4.84 2.775 0 4.932 1.977 4.932 4.62 0 2.757-1.739 4.976-4.151 4.976-.811 0-1.573-.421-1.834-.919l-.498 1.902c-.181.695-.669 1.566-.995 2.097A8 8 0 1 0 8 0z"/>',
);
$wpds_f_items = array_values( array_filter(
	is_array( $wpds_f_settings['social_links'] ) ? $wpds_f_settings['social_links'] : array(),
	function ( $item ) { return ! empty( $item['enabled'] ) && ! empty( $item['url'] ); }
) );
if ( empty( $wpds_f_items ) ) {
	return;
}
// Kich thuoc icon (px, ap dung ca chieu rong/cao <svg>) — theo yeu cau truc tiep "muốn có nút chỉnh
// size icon to nhỏ" (08-2026). viewBox GIU NGUYEN "0 0 24 24" du doi size — SVG tu scale toan bo
// noi dung (khung tron + logo) theo dung ty le, khong can sua gi khac trong markup ben duoi.
$wpds_f_icon_size = isset( $wpds_f_settings['social_icon_size'] ) ? (int) $wpds_f_settings['social_icon_size'] : 18;
?>
<ul class="wpds-footer-social">
	<?php foreach ( $wpds_f_items as $wpds_f_item ) :
		$wpds_f_icon = isset( $wpds_f_social_icons[ $wpds_f_item['platform'] ] ) ? $wpds_f_social_icons[ $wpds_f_item['platform'] ] : $wpds_f_social_icons['facebook'];
		?>
		<li>
			<a href="<?php echo esc_url( $wpds_f_item['url'] ); ?>" aria-label="<?php echo esc_attr( $wpds_f_item['label'] ); ?>" target="_blank" rel="noopener noreferrer">
				<svg viewBox="0 0 24 24" width="<?php echo esc_attr( $wpds_f_icon_size ); ?>" height="<?php echo esc_attr( $wpds_f_icon_size ); ?>" aria-hidden="true">
					<circle cx="12" cy="12" r="11" fill="currentColor"/>
					<g fill="#fff" transform="translate(5,5) scale(0.875)"><?php echo wp_kses( $wpds_f_icon, \WPDS\Html_Allowlist::svg_tags() ); ?></g>
				</svg>
			</a>
		</li>
	<?php endforeach; ?>
</ul>
