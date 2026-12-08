/**
 * HTML Deploy Studio — Deploy History. Vanilla JS thuần, không phụ thuộc jQuery — cùng phong cách với
 * wpds-projects.js. 2 tinh nang, ca 2 deu theo yeu cau truc tiep:
 *
 * 1) Chon hang loat (08-2026, "cần thêm tính năng xóa, có thể chọn hàng loạt"). Checkbox từng dòng
 *    (.wpds-history-row-check) VÀ ô "Chọn tất cả" (#wpds-history-select-all) đều dùng thuộc tính
 *    HTML5 form="wpds-history-bulk-form" TRỎ RA 1 <form> KHÔNG bọc quanh bảng — <form> đó chỉ giữ
 *    action/nonce, không chứa control nào cả (xem Admin_Pages::render_deploy_history()). Cố ý làm
 *    vậy để tránh <form> lồng trong <form>: mỗi dòng bảng đã có sẵn 1-2 <form> riêng cho "Khôi phục"/
 *    "Xoá" đơn lẻ trong dropdown "⋮" — HTML không cho phép <form> lồng nhau, browser sẽ tự "tách" cấu
 *    trúc theo cách khó lường nếu bọc thêm 1 <form> ngoài quanh cả bảng.
 *
 * 2) Tự điền "Đến ngày" (08-2026, "cái lọc ngày thì luôn luôn ô chọn ngày đầu tiên ví dụ ngày
 *    27/8/2026 thì ô còn lại tự động lấy luôn bằng ngày 27/8/2026") — chọn "Từ ngày" xong, nếu "Đến
 *    ngày" ĐANG TRỐNG thì tự điền cùng giá trị (lọc đúng 1 ngày là nhu cầu phổ biến nhất) — CHỈ khi
 *    đang trống, không ghi đè lên 1 ngày người dùng đã tự chọn riêng cho "Đến ngày".
 */
( function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {

		/* ---------------------------------------------------------- 1) Chọn hàng loạt */

		var selectAll = document.getElementById( 'wpds-history-select-all' );
		var bar       = document.getElementById( 'wpds-history-bulk-bar' );
		var countEl   = document.getElementById( 'wpds-history-bulk-count' );
		var submitBtn = document.getElementById( 'wpds-history-bulk-submit' );

		if ( selectAll && bar ) {
			var rowChecks = function () {
				return Array.prototype.slice.call( document.querySelectorAll( '.wpds-history-row-check' ) );
			};

			var refresh = function () {
				var checks  = rowChecks();
				var checked = checks.filter( function ( c ) { return c.checked; } );
				bar.hidden = checked.length === 0;
				if ( countEl ) { countEl.textContent = checked.length; }
				if ( submitBtn ) { submitBtn.disabled = checked.length === 0; }
				selectAll.checked       = checks.length > 0 && checked.length === checks.length;
				selectAll.indeterminate = checked.length > 0 && checked.length < checks.length;
			};

			selectAll.addEventListener( 'change', function () {
				rowChecks().forEach( function ( c ) { c.checked = selectAll.checked; } );
				refresh();
			} );

			// Delegated (khong gan tung checkbox rieng) — bang co the render lai (phan trang, doi so
			// dong/trang deu la GET reload toan trang nen thuc ra khong can, nhung delegated van an
			// toan hon neu sau nay doi sang AJAX phan trang).
			document.addEventListener( 'change', function ( e ) {
				if ( e.target.classList && e.target.classList.contains( 'wpds-history-row-check' ) ) {
					refresh();
				}
			} );

			refresh();
		}

		/* ---------------------------------------------------------- 2) Tự điền "Đến ngày" */

		var dateFrom = document.querySelector( '.wpds-history-toolbar input[name="date_from"]' );
		var dateTo   = document.querySelector( '.wpds-history-toolbar input[name="date_to"]' );
		if ( dateFrom && dateTo ) {
			dateFrom.addEventListener( 'change', function () {
				if ( dateFrom.value && ! dateTo.value ) {
					dateTo.value = dateFrom.value;
				}
			} );
		}
	} );
}() );
