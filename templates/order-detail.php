<?php
/**
 * Detalle de pedido - OrderHub.
 * Variables: $order, $panel_url. (La cabecera/pestañas la pone shell-top.php)
 */

$can_stage = OrderHub_Plugin::can( OrderHub_Roles::CHANGE_STATUS );
$can_notes = OrderHub_Plugin::can( OrderHub_Roles::ADD_NOTES );

$current_url = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
$back_url    = $current_url ? remove_query_arg( 'order_id', $current_url ) : OrderHub_Plugin::instance()->get_section_url( 'pedidos' );
$stages      = OrderHub_Stages::all();
$stage       = OrderHub_Stages::get( $order );

$print_url = wp_nonce_url(
	add_query_arg(
		array(
			'action'   => 'orderhub_print',
			'order_id' => $order->get_id(),
		),
		admin_url( 'admin-post.php' )
	),
	'orderhub_print_' . $order->get_id()
);

$notes = wc_get_order_notes( array( 'order_id' => $order->get_id() ) );
?>
<div class="oh-detail-actions">
	<a href="<?php echo esc_url( $back_url ); ?>" class="oh-btn oh-btn-ghost">&larr; <?php esc_html_e( 'Volver al listado', 'orderhub' ); ?></a>
	<a href="<?php echo esc_url( $print_url ); ?>" class="oh-btn oh-btn-secondary" target="_blank"><?php esc_html_e( 'Imprimir packing slip', 'orderhub' ); ?></a>
</div>

<div class="oh-detail-grid">
	<section class="oh-card">
		<h3>
			<?php printf( esc_html__( 'Pedido #%s', 'orderhub' ), esc_html( OrderHub_Plugin::order_number( $order ) ) ); ?>
			<span class="oh-badge oh-stage-<?php echo esc_attr( $stage ); ?>"><?php echo esc_html( OrderHub_Stages::label( $stage ) ); ?></span>
		</h3>
		<p><strong><?php esc_html_e( 'Fecha:', 'orderhub' ); ?></strong> <?php echo $order->get_date_created() ? esc_html( $order->get_date_created()->date( 'd/m/Y H:i' ) ) : '—'; ?></p>
		<p><strong><?php esc_html_e( 'Pago:', 'orderhub' ); ?></strong> <?php echo esc_html( $order->get_payment_method_title() ? $order->get_payment_method_title() : __( 'Sin informar', 'orderhub' ) ); ?></p>
		<p><strong><?php esc_html_e( 'Moneda:', 'orderhub' ); ?></strong> <?php echo esc_html( $order->get_currency() ); ?></p>

		<?php if ( $can_stage ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="oh-inline-form">
				<input type="hidden" name="action" value="orderhub_stage" />
				<input type="hidden" name="order_id" value="<?php echo esc_attr( $order->get_id() ); ?>" />
				<input type="hidden" name="back" value="<?php echo esc_attr( $current_url ); ?>" />
				<?php wp_nonce_field( 'orderhub_stage_' . $order->get_id(), 'orderhub_nonce' ); ?>
				<label for="oh-stage"><?php esc_html_e( 'Etapa de entrega:', 'orderhub' ); ?></label>
				<select name="stage" id="oh-stage">
					<?php foreach ( $stages as $slug => $stage_data ) : ?>
						<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $stage, $slug ); ?>><?php echo esc_html( $stage_data['label'] ); ?></option>
					<?php endforeach; ?>
				</select>
				<button type="submit" class="oh-btn oh-btn-primary"><?php esc_html_e( 'Guardar etapa', 'orderhub' ); ?></button>
			</form>
		<?php endif; ?>

		<details class="oh-details">
			<summary><?php esc_html_e( 'Estado de WooCommerce (técnico)', 'orderhub' ); ?></summary>
			<p><strong><?php esc_html_e( 'Estado actual:', 'orderhub' ); ?></strong> <?php echo esc_html( wc_get_order_status_name( $order->get_status() ) ); ?></p>

			<?php if ( $can_stage ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="oh-inline-form">
					<input type="hidden" name="action" value="orderhub_status" />
					<input type="hidden" name="order_id" value="<?php echo esc_attr( $order->get_id() ); ?>" />
					<input type="hidden" name="back" value="<?php echo esc_attr( $current_url ); ?>" />
					<?php wp_nonce_field( 'orderhub_status_' . $order->get_id(), 'orderhub_nonce' ); ?>
					<label for="oh-new-status"><?php esc_html_e( 'Cambiar estado WC:', 'orderhub' ); ?></label>
					<select name="new_status" id="oh-new-status">
						<?php foreach ( wc_get_order_statuses() as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $order->get_status(), $key ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
					<button type="submit" class="oh-btn oh-btn-secondary"><?php esc_html_e( 'Actualizar', 'orderhub' ); ?></button>
				</form>
			<?php endif; ?>
		</details>
	</section>

	<section class="oh-card">
		<h3><?php esc_html_e( 'Facturación', 'orderhub' ); ?></h3>
		<p><?php echo esc_html( trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ) ); ?></p>
		<?php if ( $order->get_billing_company() ) : ?>
			<p><?php echo esc_html( $order->get_billing_company() ); ?></p>
		<?php endif; ?>
		<p><?php echo esc_html( trim( $order->get_billing_address_1() . ' ' . $order->get_billing_address_2() ) ); ?></p>
		<p><?php echo esc_html( trim( $order->get_billing_city() . ' ' . $order->get_billing_state() . ' ' . $order->get_billing_postcode() ) ); ?></p>
		<p><?php echo esc_html( $order->get_billing_country() ); ?></p>
		<p><strong><?php esc_html_e( 'Email:', 'orderhub' ); ?></strong> <a href="mailto:<?php echo esc_attr( $order->get_billing_email() ); ?>"><?php echo esc_html( $order->get_billing_email() ); ?></a></p>
		<p><strong><?php esc_html_e( 'Teléfono:', 'orderhub' ); ?></strong> <?php echo esc_html( $order->get_billing_phone() ); ?></p>
	</section>

	<section class="oh-card">
		<h3><?php esc_html_e( 'Envío', 'orderhub' ); ?></h3>
		<?php if ( $order->has_shipping_address() ) : ?>
			<p><?php echo esc_html( trim( $order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name() ) ); ?></p>
			<?php if ( $order->get_shipping_company() ) : ?>
				<p><?php echo esc_html( $order->get_shipping_company() ); ?></p>
			<?php endif; ?>
			<p><?php echo esc_html( trim( $order->get_shipping_address_1() . ' ' . $order->get_shipping_address_2() ) ); ?></p>
			<p><?php echo esc_html( trim( $order->get_shipping_city() . ' ' . $order->get_shipping_state() . ' ' . $order->get_shipping_postcode() ) ); ?></p>
			<p><?php echo esc_html( $order->get_shipping_country() ); ?></p>
			<?php if ( $order->get_shipping_phone() ) : ?>
				<p><strong><?php esc_html_e( 'Teléfono:', 'orderhub' ); ?></strong> <?php echo esc_html( $order->get_shipping_phone() ); ?></p>
			<?php endif; ?>
		<?php else : ?>
			<p><?php esc_html_e( 'Retiro en tienda / sin dirección de envío.', 'orderhub' ); ?></p>
		<?php endif; ?>
	</section>
</div>

<section class="oh-card">
	<h3><?php esc_html_e( 'Productos', 'orderhub' ); ?></h3>
	<div class="oh-table-wrap">
		<table class="oh-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Producto', 'orderhub' ); ?></th>
					<th><?php esc_html_e( 'SKU', 'orderhub' ); ?></th>
					<th class="oh-num"><?php esc_html_e( 'Cantidad', 'orderhub' ); ?></th>
					<th class="oh-num"><?php esc_html_e( 'Precio', 'orderhub' ); ?></th>
					<th class="oh-num"><?php esc_html_e( 'Total', 'orderhub' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $order->get_items() as $item ) : ?>
					<?php
					$product = $item->get_product();
					$qty     = max( 1, $item->get_quantity() );
					$unit    = $item->get_subtotal() / $qty;
					?>
					<tr>
						<td data-label="<?php esc_attr_e( 'Producto', 'orderhub' ); ?>"><?php
							$sku_oi = $product ? trim( (string) $product->get_sku() ) : '';
							echo esc_html( $item->get_name() . ( '' !== $sku_oi ? ' (' . $sku_oi . ')' : '' ) );
						?></td>
						<td data-label="<?php esc_attr_e( 'SKU', 'orderhub' ); ?>"><?php echo $product ? esc_html( $product->get_sku() ) : '—'; ?></td>
						<td data-label="<?php esc_attr_e( 'Cantidad', 'orderhub' ); ?>" class="oh-num"><?php echo esc_html( $item->get_quantity() ); ?></td>
						<td data-label="<?php esc_attr_e( 'Precio', 'orderhub' ); ?>" class="oh-num"><?php echo wp_kses_post( wc_price( $unit, array( 'currency' => $order->get_currency() ) ) ); ?></td>
						<td data-label="<?php esc_attr_e( 'Total', 'orderhub' ); ?>" class="oh-num"><?php echo wp_kses_post( wc_price( $item->get_total(), array( 'currency' => $order->get_currency() ) ) ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<div class="oh-totals">
		<p><strong><?php esc_html_e( 'Subtotal:', 'orderhub' ); ?></strong> <?php echo wp_kses_post( wc_price( $order->get_subtotal(), array( 'currency' => $order->get_currency() ) ) ); ?></p>
		<p><strong><?php esc_html_e( 'Envío:', 'orderhub' ); ?></strong> <?php echo wp_kses_post( wc_price( $order->get_shipping_total(), array( 'currency' => $order->get_currency() ) ) ); ?></p>
		<p><strong><?php esc_html_e( 'Impuestos:', 'orderhub' ); ?></strong> <?php echo wp_kses_post( wc_price( $order->get_total_tax(), array( 'currency' => $order->get_currency() ) ) ); ?></p>
		<?php if ( $order->get_discount_total() > 0 ) : ?>
			<p><strong><?php esc_html_e( 'Descuentos:', 'orderhub' ); ?></strong> <?php echo wp_kses_post( wc_price( $order->get_discount_total(), array( 'currency' => $order->get_currency() ) ) ); ?></p>
			<?php $oh_coupons = $order->get_coupon_codes(); ?>
			<?php if ( ! empty( $oh_coupons ) ) : ?>
				<p><strong><?php esc_html_e( 'Código de descuento:', 'orderhub' ); ?></strong> <?php echo esc_html( implode( ', ', $oh_coupons ) ); ?></p>
			<?php endif; ?>
		<?php endif; ?>
		<p class="oh-total"><strong><?php esc_html_e( 'Total:', 'orderhub' ); ?></strong> <?php echo wp_kses_post( wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ) ); ?></p>
	</div>
</section>

<?php if ( OrderHub_Feria::is_feria_order( $order ) ) : ?>
<section class="oh-card oh-feria-card">
	<h3><?php esc_html_e( 'Paquete de feria virtual: precios y descuento', 'orderhub' ); ?></h3>
	<p class="oh-muted"><?php esc_html_e( 'Precio original de cada producto del paquete, suma del pack, descuento de la feria, delivery en otra columna y total pagado.', 'orderhub' ); ?></p>
	<?php echo OrderHub_Feria::render_order_html( $order ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ya escapado. ?>
</section>
<?php endif; ?>

<section class="oh-card">
	<h3><?php esc_html_e( 'Informe de ventas (información del Excel)', 'orderhub' ); ?></h3>
	<p class="oh-muted"><?php esc_html_e( 'Misma información que el informe exportable, para este pedido.', 'orderhub' ); ?></p>
	<?php if ( OrderHub_Plugin::can( OrderHub_Roles::EXPORT ) ) : ?>
		<p>
			<a href="<?php echo esc_url( OrderHub_Informe::export_url( array( 'order_id' => $order->get_id() ), 'xlsx' ) ); ?>" class="oh-btn oh-btn-secondary">
				<?php esc_html_e( 'Descargar informe de este pedido (Excel)', 'orderhub' ); ?>
			</a>
			<a href="<?php echo esc_url( OrderHub_Informe::export_url( array( 'order_id' => $order->get_id() ), 'csv' ) ); ?>" class="oh-btn oh-btn-ghost">
				<?php esc_html_e( 'CSV', 'orderhub' ); ?>
			</a>
		</p>
	<?php endif; ?>
	<?php echo OrderHub_Informe::render_order_html( $order ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ya escapado. ?>
</section>

<section class="oh-card">
	<h3><?php esc_html_e( 'Notas y actividad', 'orderhub' ); ?></h3>

	<?php if ( $can_notes ) : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="oh-note-form">
			<input type="hidden" name="action" value="orderhub_note" />
			<input type="hidden" name="order_id" value="<?php echo esc_attr( $order->get_id() ); ?>" />
			<?php wp_nonce_field( 'orderhub_note_' . $order->get_id(), 'orderhub_nonce' ); ?>
			<label for="oh-note"><?php esc_html_e( 'Agregar nota interna (no se envía al cliente):', 'orderhub' ); ?></label>
			<textarea name="note" id="oh-note" rows="3" required placeholder="<?php esc_attr_e( 'Ej.: Cliente pidió cambiar la dirección de entrega…', 'orderhub' ); ?>"></textarea>
			<button type="submit" class="oh-btn oh-btn-primary"><?php esc_html_e( 'Guardar nota', 'orderhub' ); ?></button>
		</form>
	<?php endif; ?>

	<?php if ( empty( $notes ) ) : ?>
		<p class="oh-muted"><?php esc_html_e( 'Todavía no hay notas en este pedido.', 'orderhub' ); ?></p>
	<?php else : ?>
		<ul class="oh-notes">
			<?php foreach ( $notes as $note ) : ?>
				<li class="<?php echo ! empty( $note->customer_note ) ? 'oh-note-customer' : 'oh-note-internal'; ?>">
					<div class="oh-note-meta">
						<span class="oh-badge <?php echo ! empty( $note->customer_note ) ? 'oh-badge-customer' : 'oh-badge-internal'; ?>">
							<?php echo ! empty( $note->customer_note ) ? esc_html__( 'Cliente', 'orderhub' ) : esc_html__( 'Interna', 'orderhub' ); ?>
						</span>
						<small>
							<?php echo esc_html( isset( $note->added_by ) && $note->added_by ? $note->added_by : __( 'Sistema', 'orderhub' ) ); ?>
							·
							<?php echo $note->date_created ? esc_html( $note->date_created->date( 'd/m/Y H:i' ) ) : ''; ?>
						</small>
					</div>
					<p><?php echo wp_kses_post( wpautop( $note->content ) ); ?></p>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</section>
