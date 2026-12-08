<?php
/**
 * Icon phuong thuc thanh toan — 1 trong 7 partial dung CHUNG boi ca 3 bien the (xem docblock
 * Layouts_Options::footer_settings()). 6 phuong thuc CO DINH (Visa/Mastercard/Momo/ZaloPay/VNPay/COD),
 * moi cai co cong tac BAT/TAT rieng + 1 cong tac TONG "footer_payment_enabled" (tat tong = an CA khoi,
 * bat ke tung cai con lai bat/tat the nao). KHONG dung logo/anh that cua tung dich vu (ban quyen
 * thuong hieu, plugin nay khong co san file anh do) — the CHU (badge chu vien, giong quy uoc icon-chu
 * da dung o _social.php) danh dau ten tung phuong thuc.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( empty( $wpds_f_settings['payment_enabled'] ) ) {
	return;
}
$wpds_f_methods = array(
	'visa'       => 'Visa',
	'mastercard' => 'Mastercard',
	'momo'       => 'Momo',
	'zalopay'    => 'ZaloPay',
	'vnpay'      => 'VNPay',
	'cod'        => 'COD',
);
$wpds_f_active = array();
foreach ( $wpds_f_methods as $wpds_f_key => $wpds_f_label ) {
	if ( ! empty( $wpds_f_settings[ 'payment_' . $wpds_f_key . '_enabled' ] ) ) {
		$wpds_f_active[ $wpds_f_key ] = $wpds_f_label;
	}
}
if ( empty( $wpds_f_active ) ) {
	return;
}
?>
<ul class="wpds-footer-payment">
	<?php foreach ( $wpds_f_active as $wpds_f_label ) : ?>
		<li><?php echo esc_html( $wpds_f_label ); ?></li>
	<?php endforeach; ?>
</ul>
