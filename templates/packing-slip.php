<?php
/**
 * Packing slip imprimible - OrderHub.
 * Documento HTML independiente (se sirve desde admin-post y termina con exit()).
 * Variables: $order.
 */

$oh_site_name  = get_bloginfo( 'name' );
$oh_site_url   = get_bloginfo( 'url' );
$oh_store_addr = (array) get_option( 'woocommerce_store_address', array() );
$oh_store_addr = is_array( $oh_store_addr ) ? implode( ', ', array_filter( $oh_store_addr ) ) : $oh_store_addr;
$oh_store_city = trim( implode( ' ', array_filter( array( get_option( 'woocommerce_store_city' ), get_option( 'woocommerce_default_country' ) ) ) ) );
$oh_store_tel  = get_option( 'woocommerce_store_phone' );
$oh_items      = $order->get_items();
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
	<title><?php echo esc_html( sprintf( __( 'Packing slip %s - %s', 'orderhub' ), OrderHub_Plugin::order_number( $order ), $oh_site_name ) ); ?></title>
	<style>
		* { box-sizing: border-box; }
		body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif; color: #111827; margin: 0; background: #f3f4f6; }
		.sheet { max-width: 800px; margin: 24px auto; background: #fff; padding: 32px; }
		.ohp-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 24px; border-bottom: 3px solid #12305a; padding-bottom: 16px; margin-bottom: 20px; }
		.ohp-logo { height: 54px; width: auto; }
		.ohp-title { text-align: right; }
		.ohp-title h1 { font-size: 26px; margin: 0; color: #12305a; text-transform: uppercase; letter-spacing: 1px; }
		.ohp-title p { margin: 4px 0 0; color: #6b7280; font-size: 13px; }
		.ohp-meta { display: flex; gap: 32px; margin-bottom: 20px; flex-wrap: wrap; }
		.ohp-block { flex: 1; min-width: 220px; }
		.ohp-block h2 { font-size: 11px; text-transform: uppercase; letter-spacing: .8px; color: #6b7280; margin: 0 0 6px; }
		.ohp-block p { margin: 0 0 3px; font-size: 14px; line-height: 1.5; }
		table.ohp-items { width: 100%; border-collapse: collapse; margin-top: 8px; }
		table.ohp-items th { background: #12305a; color: #fff; font-size: 12px; text-transform: uppercase; padding: 8px 10px; text-align: left; }
		table.ohp-items td { border-bottom: 1px solid #e5e7eb; padding: 9px 10px; font-size: 14px; }
		table.ohp-items .num { text-align: center; width: 70px; }
		.ohp-check { width: 34px; }
		.ohp-total { text-align: right; margin-top: 16px; font-size: 15px; }
		.ohp-total strong { font-size: 17px; }
		.ohp-sign { display: flex; gap: 40px; margin-top: 48px; }
		.ohp-sign div { flex: 1; border-top: 1px solid #9ca3af; padding-top: 6px; font-size: 12px; color: #6b7280; text-align: center; }
		.ohp-footer { margin-top: 28px; text-align: center; font-size: 12px; color: #9ca3af; }
		.ohp-actions { max-width: 800px; margin: 16px auto 0; display: flex; gap: 10px; justify-content: flex-end; }
		.ohp-actions button, .ohp-actions a { font: inherit; padding: 9px 16px; border-radius: 6px; border: 1px solid #d1d5db; background: #fff; color: #111827; cursor: pointer; text-decoration: none; }
		.ohp-actions button { background: #12305a; border-color: #12305a; color: #fff; }
		@media print {
			body { background: #fff; }
			.sheet { margin: 0; padding: 0; max-width: none; }
			.ohp-actions { display: none !important; }
			@page { margin: 12mm; }
		}
	</style>
</head>
<body>
	<div class="ohp-actions">
		<button type="button" onclick="window.print()"><?php esc_html_e( 'Imprimir', 'orderhub' ); ?></button>
		<a href="<?php echo esc_url( wp_get_referer() ? wp_get_referer() : $oh_site_url ); ?>"><?php esc_html_e( 'Volver', 'orderhub' ); ?></a>
	</div>

	<div class="sheet">
		<div class="ohp-top">
			<img class="ohp-logo" src="<?php echo esc_url( ORDERHUB_URL . 'assets/img/logo_orderhub_sinfondo.png' ); ?>" alt="OrderHub" />
			<div class="ohp-title">
				<h1><?php esc_html_e( 'Packing slip', 'orderhub' ); ?></h1>
				<p><?php echo esc_html( $oh_site_name ); ?></p>
				<p><?php echo esc_html( $oh_site_url ); ?></p>
			</div>
		</div>

		<div class="ohp-meta">
			<div class="ohp-block">
				<h2><?php esc_html_e( 'Destinatario', 'orderhub' ); ?></h2>
				<?php if ( $order->has_shipping_address() ) : ?>
					<p><strong><?php echo esc_html( trim( $order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name() ) ); ?></strong></p>
					<?php if ( $order->get_shipping_company() ) : ?>
						<p><?php echo esc_html( $order->get_shipping_company() ); ?></p>
					<?php endif; ?>
					<p><?php echo esc_html( trim( $order->get_shipping_address_1() . ' ' . $order->get_shipping_address_2() ) ); ?></p>
					<p><?php echo esc_html( trim( $order->get_shipping_city() . ' ' . $order->get_shipping_state() . ' ' . $order->get_shipping_postcode() ) ); ?></p>
					<p><?php echo esc_html( $order->get_shipping_country() ); ?></p>
					<?php if ( $order->get_shipping_phone() ) : ?>
						<p><?php echo esc_html( $order->get_shipping_phone() ); ?></p>
					<?php endif; ?>
				<?php else : ?>
					<p><strong><?php echo esc_html( trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ) ); ?></strong></p>
					<p><?php echo esc_html( trim( $order->get_billing_address_1() . ' ' . $order->get_billing_address_2() ) ); ?></p>
					<p><?php echo esc_html( trim( $order->get_billing_city() . ' ' . $order->get_billing_state() . ' ' . $order->get_billing_postcode() ) ); ?></p>
					<p><?php echo esc_html( $order->get_billing_country() ); ?></p>
				<?php endif; ?>
			</div>

			<div class="ohp-block">
				<h2><?php esc_html_e( 'Pedido', 'orderhub' ); ?></h2>
				<p><strong>#<?php echo esc_html( OrderHub_Plugin::order_number( $order ) ); ?></strong></p>
				<p><?php echo $order->get_date_created() ? esc_html( $order->get_date_created()->date( 'd/m/Y H:i' ) ) : ''; ?></p>
				<p><?php echo esc_html( wc_get_order_status_name( $order->get_status() ) ); ?></p>
				<?php if ( $order->get_payment_method_title() ) : ?>
					<p><?php echo esc_html( $order->get_payment_method_title() ); ?></p>
				<?php endif; ?>
			</div>

			<div class="ohp-block">
				<h2><?php esc_html_e( 'Remitente', 'orderhub' ); ?></h2>
				<p><?php echo esc_html( $oh_site_name ); ?></p>
				<?php if ( $oh_store_addr ) : ?>
					<p><?php echo esc_html( $oh_store_addr ); ?></p>
				<?php endif; ?>
				<?php if ( $oh_store_city ) : ?>
					<p><?php echo esc_html( $oh_store_city ); ?></p>
				<?php endif; ?>
				<?php if ( $oh_store_tel ) : ?>
					<p><?php echo esc_html( $oh_store_tel ); ?></p>
				<?php endif; ?>
			</div>
		</div>

		<table class="ohp-items">
			<thead>
				<tr>
					<th class="ohp-check"><?php esc_html_e( 'OK', 'orderhub' ); ?></th>
					<th><?php esc_html_e( 'Producto', 'orderhub' ); ?></th>
					<th><?php esc_html_e( 'SKU', 'orderhub' ); ?></th>
					<th class="num"><?php esc_html_e( 'Cant.', 'orderhub' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $oh_items as $item ) :
					$product = $item->get_product();
					?>
					<tr>
						<td class="ohp-check">☐</td>
						<td><?php echo esc_html( $item->get_name() ); ?></td>
						<td><?php echo $product ? esc_html( $product->get_sku() ) : '—'; ?></td>
						<td class="num"><?php echo esc_html( $item->get_quantity() ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<p class="ohp-total">
			<?php esc_html_e( 'Total del pedido:', 'orderhub' ); ?>
			<strong><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></strong>
		</p>

		<div class="ohp-sign">
			<div><?php esc_html_e( 'Revisó / Empacó', 'orderhub' ); ?></div>
			<div><?php esc_html_e( 'Entregó', 'orderhub' ); ?></div>
			<div><?php esc_html_e( 'Recibió (firma y DNI)', 'orderhub' ); ?></div>
		</div>

		<p class="ohp-footer">OrderHub · <?php esc_html_e( 'by mayquiperu', 'orderhub' ); ?></p>
	</div>

	<script>
		window.addEventListener('load', function () {
			setTimeout(function () { window.print(); }, 400);
		});
	</script>
</body>
</html>
