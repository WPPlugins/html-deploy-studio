<?php
namespace WPDS;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sinh $wpds_menu cho header/footer dung san cua plugin — KHAC voi
 * manifest['menu'] cua 1 lan deploy landing page (luon rong tren cac trang WP thuong, khong lien
 * quan gi Wizard).
 *
 * UU TIEN 1: neu site owner DA gan 1 Menu WordPress that vao vi tri "primary" (Giao diện > Menus >
 * Quản lý vị trí — vi tri nay chi xuat hien duoc khi CHINH theme dang active co dang ky, vd
 * 1 theme co dien do nguoi dung tu cai), dung DUNG
 * menu do — ten/link/thu tu nguoi dung tu dat qua wp-admin, KHONG phai danh sach Trang tu dong nua
 * (build_from_wp_nav_menu()). Day CHI la doc RAW DATA cua menu (get_nav_menu_locations()/
 * wp_get_nav_menu_items()) — KHONG goi wp_nav_menu() (ham RENDER markup, gan voi theme dang active,
 * xem docblock wpds_resolve_menu_url() trong wpds-render-functions.php giai thich vi sao Front_Renderer
 * co chu dich khong dung ham do) — doc du lieu menu nguoi dung da cau hinh khong xung dot voi muc
 * tieu "doc lap voi theme dang active" cua Front_Renderer, vi day la 1 LUA CHON cua site owner
 * (giong tinh than "danh sach Trang da publish" von cung la du lieu doc lap-theme).
 *
 * KHONG co nguon nao khac: chua gan menu vao "primary" thi header khong co menu. Ban truoc con 1
 * duong roi ve "danh sach Trang da publish", da BO theo yeu cau khach hang — menu phai la thu chu
 * site chu dong tao, khong phai thu plugin tu moc ra roi tu doi khi so Trang thay doi.
 *
 * QUAN TRONG: item sinh ra dung link_type='external' (khong phai 'page') cho item sinh ra — nhanh
 * link_type='page' cua wpds_resolve_menu_url() (xem wpds-render-functions.php) chi doi chieu qua
 * postmeta _wpds_page_key, thu ma Page thuong (tao tay trong wp-admin) KHONG BAO GIO CO — dung
 * nhanh do se am tham tro ve '#' cho MOI item. 'external' tra ve dung $target nguyen — voi menu
 * WordPress that, $target = $menu_item->url (WP da tu giai quyet permalink that su cho MOI loai
 * item: Trang/Bai viet/Danh muc/Link tuy chinh); voi danh sach Trang tu dong, $target = permalink
 * that (get_permalink()) — ca 2 deu da giai quyet san, khong can doi chieu gi them.
 */
class Site_Menu_Builder {

	/** Vi tri menu ma build_from_wp_nav_menu() doc — hang so hoa de 3 cho khong go tay lech nhau. */
	const LOCATION = 'primary';

	/**
	 * Dang ky vi tri menu 'primary' TU PLUGIN neu theme dang active chua dang ky.
	 *
	 * Vi sao can: WordPress an han man hinh Giao diện → Menu khi theme dang active khong dang ky vi
	 * tri menu nao (nav-menus.php tra loi "không hỗ trợ Menu hoặc tiện ích" — da xac minh: HTTP 500
	 * tren site that). Mot so theme (nhat la theme dang block) khong dang ky vi tri menu nao — luc do
	 * nguoi dung mat luon duong tao menu, ke ca menu cho cac muc dich
	 * khac. Day la loi that khach hang bao: "trong mục giao diện không có tạo menu".
	 *
	 * Dang ky tu plugin la hop le va co chu dich: CHINH plugin nay la thu TIEU THU vi tri do
	 * (build_from_wp_nav_menu() doc get_nav_menu_locations()['primary']), nen no phai tu bao dam vi
	 * tri ay ton tai bat ke theme nao dang chay — khong bat nguoi dung phai doi theme moi tao duoc
	 * menu. Co hieu luc NGAY, khong can deploy lai.
	 *
	 * Priority 20: chay SAU cac theme dang ky o 'after_setup_theme' priority mac dinh (10), de neu
	 * theme da co 'primary' that thi giu nguyen nhan cua ho, khong ghi de.
	 */
	public static function init() {
		add_action( 'after_setup_theme', array( __CLASS__, 'maybe_register_location' ), 20 );
	}

	public static function maybe_register_location() {
		$registered = get_registered_nav_menus();
		if ( isset( $registered[ self::LOCATION ] ) ) {
			return;
		}
		register_nav_menus( array( self::LOCATION => 'Menu chính (HTML Deploy Studio)' ) );
	}

	/** @var array<int,array> Cache trong 1 request theo $cap — header VA footer cung goi build() nen can cache de tranh chay lai DUNG 1 truy van get_posts()/wp_get_nav_menu_items() 2 lan/trang. */
	private static $cache = array();

	public static function build( $cap = 8 ) {
		$cap = max( 1, (int) $cap );
		if ( isset( self::$cache[ $cap ] ) ) {
			return self::$cache[ $cap ];
		}

		// CHI con 1 nguon: menu WordPress gan o vi tri "primary". Duong roi ve "danh sach Trang da
		// publish" (build_from_pages) DA BO theo yeu cau khach hang — no la thu tu moc ra menu ma chu
		// site khong yeu cau, va lam header cua 2 site giong nhau lai hien 2 danh sach khac nhau tuy
		// theo co bao nhieu Trang. Chua gan menu nao thi header khong co menu: dung su that, va
		// maybe_register_location() da bao dam luon vao duoc Giao diện → Menu de tao.
		$items = self::build_from_wp_nav_menu( $cap );
		$items = is_array( $items ) ? $items : array();

		self::$cache[ $cap ] = $items;
		return $items;
	}

	/**
	 * CHI menu WordPress that su nguoi dung da tao va gan vao vi tri — null neu chua gan gi.
	 * Dung boi wpds_menu_items() (nguon menu DUY NHAT cua moi trang da deploy).
	 */
	public static function assigned_items( $cap = 8 ) {
		return self::build_from_wp_nav_menu( max( 1, (int) $cap ) );
	}

	/**
	 * Doc menu WordPress that DA duoc gan vao vi tri "primary" (get_nav_menu_locations() — luu trong
	 * theme_mods cua theme dang active, khong phu thuoc thoi diem build() nay chay). Tra ve null neu
	 * KHONG co gi duoc gan; build() coi do la "site chua tao menu" va doi thanh mang rong, con
	 * assigned_items() giu nguyen null de nguoi goi phan biet duoc "chua gan menu" voi "menu rong".
	 * Chi lay item CAP 1 (menu_item_parent=0) — $wpds_menu la 1 mang PHANG, cac file bien the header/
	 * footer render 1 vong foreach duy nhat, khong co Walker/de quy cho submenu (xem includes/render/
	 * headers|footers/variant-N.php) nen item con se bo qua thay vi hien sai thanh item ngang hang.
	 */
	private static function build_from_wp_nav_menu( $cap ) {
		$locations = get_nav_menu_locations();
		if ( empty( $locations[ self::LOCATION ] ) ) {
			return null;
		}
		$menu_items = wp_get_nav_menu_items( $locations[ self::LOCATION ] );
		if ( empty( $menu_items ) ) {
			return null;
		}
		$items = array();
		foreach ( $menu_items as $menu_item ) {
			if ( (int) $menu_item->menu_item_parent !== 0 ) {
				continue;
			}
			$items[] = array(
				'label'     => $menu_item->title,
				'link_type' => 'external',
				'target'    => $menu_item->url,
			);
			if ( count( $items ) >= $cap ) {
				break;
			}
		}
		return $items;
	}

}
