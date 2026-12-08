/**
 * HTML Deploy Studio — "Ẩn khối + chèn shortcode" (chạy trên TRANG CÔNG KHAI, KHÔNG phải wp-admin).
 *
 * File TĨNH, KHÔNG chứa dữ liệu động nào — luôn giống hệt nhau ở mọi trang, mọi lần tải. Toàn bộ dữ
 * liệu thay đổi theo từng trang (vị trí cần chèn + HTML đã render) nằm trong các thẻ
 * <template class="wpds-block-replace" data-target="<selector>"> do
 * Front_Renderer::print_block_replace_templates() in ra — xem docblock hàm đó để hiểu vì sao chọn
 * cách này thay vì nhét chuỗi HTML thẳng vào 1 <script> (tránh hẳn lớp lỗi "thoát chuỗi trong script").
 *
 * KHÔNG tự gọi REST, KHÔNG tự chạy shortcode — nội dung đã được server render sẵn thành HTML tĩnh
 * trong <template>, việc ở đây chỉ là CHUYỂN nó tới đúng vị trí trên DOM thật.
 */
( function () {
	'use strict';

	function run() {
		var templates = document.querySelectorAll( 'template.wpds-block-replace' );
		for ( var i = 0; i < templates.length; i++ ) {
			var tpl = templates[ i ];
			var selector = tpl.getAttribute( 'data-target' );
			if ( ! selector ) { continue; }
			try {
				var target = document.querySelector( selector );
				// Khong tim thay: co the trang da deploy lai sau khi khoi nay duoc an (cau truc HTML
				// doi), hoac khoi da bi "Hiện lại" o 1 tab khac vua roi — im lang bo qua, KHONG lam vo
				// phan con lai cua trang.
				if ( target ) {
					target.insertAdjacentHTML( 'afterend', tpl.innerHTML );
				}
			} catch ( err ) {
				// Selector hong (khong hop le voi trinh duyet nay, cuc hiem) — bo qua 1 muc, van xu ly
				// tiep cac muc khac.
			}
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', run );
	} else {
		run();
	}
}() );
