<?php
/**
 * Chay DUY NHAT khi admin bam "Delete" (xoa han) plugin tu man Plugins — WordPress tu dam bao
 * KHONG chay file nay o Deactivate. Don toan bo du lieu HTML Deploy Studio tao ra: 2 bang DB rieng
 * (wpds_deploys, wpds_newsletter_subscribers), option (wpds_*), transient (wpds_*), postmeta
 * (_wpds_*) va thu muc uploads (html-deploy-studio/). KHONG dong gi den noi dung da deploy (page/post WordPress that
 * su, do la du lieu cua site, khong phai cua rieng plugin).
 *
 * Ho tro multisite: 2 bang DB + option deu dung $wpdb->prefix (theo TUNG site trong network, khong
 * phai bang toan cuc), nen phai switch_to_blog() qua tung site roi don rieng cho site do.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Don du lieu HTML Deploy Studio cho 1 site hien tai (goi lai cho tung site trong multisite).
 */
function wpds_uninstall_cleanup_current_site() {
	global $wpdb;

	// 2 bang DB rieng cua plugin — DROP TABLE luc uninstall.php la thao tac BAT BUOC/dung muc dich
	// (WordPress.org yeu cau don sach du lieu rieng cua plugin khi nguoi dung bam Delete, xem FAQ
	// trong readme.txt), khong phai 1 "thay doi schema" ngoai y muon.
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}wpds_deploys" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- ten bang co dinh, khong co input nguoi dung; chay 1 LAN DUY NHAT luc Delete, cache khong co y nghia gi.
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}wpds_newsletter_subscribers" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- xem ghi chu tren.

	// Option that su cua plugin (wpds_*) — KHONG dung LIKE cho option vi vai option WP core khac
	// cung bat dau bang tien to giong (vd "widget_..."), liet ke ten that.
	$wpds_options = array(
		'wpds_contact_recipients',
		'wpds_db_version',
		'wpds_docs_url',
		'wpds_layouts',
		'wpds_product_preset_default_id',
		'wpds_settings',
	);
	foreach ( $wpds_options as $option_name ) {
		delete_option( $option_name );
	}

	// Transient (bao gom ca dang co hau to dong nhu wpds_import_{user_id}/
	// wpds_deploy_error_{user_id} — xem class-plugin.php) — an toan dung LIKE vi khong co option
	// WP core/plugin khac nao bat dau bang "_transient_wpds_".
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_wpds\_%' OR option_name LIKE '\_transient\_timeout\_wpds\_%'" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- chay 1 LAN DUY NHAT luc Delete, cache khong co y nghia gi.

	// Postmeta rieng cua plugin (_wpds_*, bao gom ca cac key dong nhu _wpds_seo_{field}/
	// _wpds_{block_key} — xem wpds-render-functions.php) — KHONG dung cho _wp_*/_sku... cua
	// WordPress/WooCommerce.
	$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE '\_wpds\_%'" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- chay 1 LAN DUY NHAT luc Delete, cache khong co y nghia gi.

	// Thu muc uploads cua plugin (recipe JSON, asset tinh cua cac trang da deploy, file import tam).
	$upload_dir = wp_upload_dir();
	$path       = trailingslashit( $upload_dir['basedir'] ) . 'html-deploy-studio';
	if ( is_dir( $path ) ) {
		wpds_uninstall_rrmdir( $path );
	}
}

/**
 * Xoa de quy 1 thu muc — file nay chay doc lap, KHONG dua vao autoload/class con lai cua plugin
 * (co the da bi xoa khoi dia truoc khi uninstall.php chay xong), nen tu viet lai ham nho nay thay
 * vi goi Version_Manager::rrmdir() (private, chi dung noi bo class do).
 */
function wpds_uninstall_rrmdir( $dir ) {
	$items = @scandir( $dir );
	if ( false === $items ) {
		return;
	}
	foreach ( $items as $item ) {
		if ( '.' === $item || '..' === $item ) {
			continue;
		}
		$path = $dir . '/' . $item;
		if ( is_dir( $path ) ) {
			wpds_uninstall_rrmdir( $path );
		} else {
			wp_delete_file( $path );
		}
	}
	@rmdir( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir, WordPress.PHP.NoSilencedErrors -- don thu muc uploads/ cua chinh plugin luc Delete, khong can WP_Filesystem.
}

if ( is_multisite() ) {
	$wpds_uninstall_site_ids = get_sites( array( 'fields' => 'ids' ) );
	foreach ( $wpds_uninstall_site_ids as $wpds_uninstall_site_id ) {
		switch_to_blog( $wpds_uninstall_site_id );
		wpds_uninstall_cleanup_current_site();
		restore_current_blog();
	}
} else {
	wpds_uninstall_cleanup_current_site();
}
