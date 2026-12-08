<?php
/**
 * JS hanh vi dung CHUNG cho ca 3 bien the Header (hamburger mobile/toggle panel tim kiem/class
 * "wpds-header--scrolled" khi cuon qua 40px cho hieu ung sticky-shrink-recolor/dong bo so luong
 * wishlist) — tach thanh 1 partial rieng (thay vi copy 3 lan trong tung variant-N.php nhu ban cu CHI
 * co o variant-1.php) vi CA 3 bien the gio deu can CHINH XAC cung hanh vi nay (truoc day chi variant-1
 * co sticky/hamburger, variant-2/3 khong co gi — nay dong bo lai). KHONG dieu kien hoa theo
 * header_style/scroll_effect trong PHP (echo it/nhieu JS khac nhau) — luon in 1 khoi JS DUY NHAT, cac
 * class CSS ".wpds-header--scrolled" nay dat ra du VO HAI voi bien the/cau hinh khong dung den (khong
 * co selector CSS nao khop se khong co hieu ung gi, xem shortcodes.css).
 *
 * Toggle "menu" (data-wpds-h-menu-toggle): bam "is-nav-open" NGAY TREN <header data-wpds-header>
 * (khong phai 1 phan tu con cu the nhu ".wpds-header-menu") — 3 bien the can lo 3 THU khac nhau khi
 * mo (v1/v2: dropdown menu ngang xuong duoi trong mobile; v3 "Icon menu dọc", 08-2026: card dropdown
 * menu doc neo duoi nut, MOI kich thuoc man hinh, xem variant-3.php) nen de CSS rieng cua tung bien
 * the (".wpds-header-01.is-nav-open .wpds-header-menu{...}", ".wpds-header-03.is-nav-open .wpds-
 * header-03-menu-panel{...}") tu quyet dinh hien gi, JS chi can 1 dong toggle class DUY NHAT dung
 * chung ca 3.
 *
 * querySelectorAll (KHONG PHAI querySelector don) cho CA menu-toggle LAN toggle tim kiem: van giu
 * querySelectorAll du hien tai khong bien the nao con in trung 1 nut/toggle 2 lan trong CUNG 1
 * <header> nua (khac ban Header 3 cu) — an toan hon querySelector don neu sau nay co bien the nao
 * quay lai can in trung ten, khong doi hanh vi hien tai.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// JS nam o assets/js/wpds-header.js (truoc la khoi <script> inline ngay tai day) — enqueue o footer:
// site that tu in qua wp_footer(), rieng Layouts_Preview (document doc lap) tu goi wp_print_scripts()
// cho handle nay truoc </body>. Include nhieu lan (nhieu header) van chi nap 1 lan.
wp_enqueue_script( 'wpds-header', WPDS_PLUGIN_URL . 'assets/js/wpds-header.js', array(), WPDS_VERSION, true );
