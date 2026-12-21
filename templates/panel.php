<?php
/**
 * Sección "Pedidos": filtros, listado con selector de etapa y acción masiva.
 * Variables: $f, $orders, $total, $max_pages, $panel_url.
 */

$can_stage   = OrderHub_Plugin::can( OrderHub_Roles::CHANGE_STATUS );
$can_export  = OrderHub_Plugin::can( OrderHub_Roles::EXPORT );
$stages      = OrderHub_Stages::all();
$current_url = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : $panel_url;
$is_bulk     = $can_stage && ! empty( $orders );
?>
<!-- Filtros -->
<form method="get" action="<?php echo esc_url( $panel_url ); ?>" class="oh-filters">
	<div class="oh-filter-row">
		<div class="oh-field oh-field-search">
			<label for="oh-s"><?php esc_html_e( 'Buscar', 'orderhub' ); ?></label>
			<input type="search" id="oh-s" name="s" value="<?php echo esc_attr( $f['search'] ); ?>" placeholder="<?php esc_attr_e( 'Nº de pedido, cliente, email, teléfono, producto…', 'orderhub' ); ?>" />
		</div>
		<div class="oh-field">
			<label for="oh-stage"><?php esc_html_e( 'Etapa', 'orderhub' ); ?></label>
			<select id="oh-stage" name="stage">
				<option value="all" <?php selected( $f['stage'], 'all' ); ?>><?php esc_html_e( 'Todas', 'orderhub' ); ?></option>
				<?php foreach ( $stages as $slug => $stage ) : ?>
					<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $f['stage'], $slug ); ?>><?php echo esc_html( $stage['label'] ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="oh-field">
			<label for="oh-status"><?php esc_html_e( 'Estado WC', 'orderhub' ); ?></label>
			<select id="oh-status" name="status">
				<option value="all" <?php selected( $f['status'], 'all' ); ?>><?php esc_html_e( 'Todos', 'orderhub' ); ?></option>
				<?php foreach ( wc_get_order_statuses() as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $f['status'], $key ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="oh-field">
			<label for="oh-from"><?php esc_html_e( 'Desde', 'orderhub' ); ?></label>
			<input type="date" id="oh-from" name="date_from" value="<?php echo esc_attr( $f['date_from'] ); ?>" />
		</div>
		<div class="oh-field">
			<label for="oh-to"><?php esc_html_e( 'Hasta', 'orderhub' ); ?></label>
			<input type="date" id="oh-to" name="date_to" value="<?php echo esc_attr( $f['date_to'] ); ?>" />
		</div>
		<div class="oh-field oh-field-actions">
			<button type="submit" class="oh-btn oh-btn-primary"><?php esc_html_e( 'Filtrar', 'orderhub' ); ?></button>
			<a href="<?php echo esc_url( $panel_url ); ?>" class="oh-btn oh-btn-ghost"><?php esc_html_e( 'Limpiar', 'orderhub' ); ?></a>
		</div>
	</div>
</form>

<div class="oh-toolbar">
	<span class="oh-count">
		<?php
		/* translators: %d: cantidad de pedidos */
		printf( esc_html__( '%d pedido(s)', 'orderhub' ), (int) $total );
		?>
	</span>

	<div class="oh-toolbar-actions">
		<?php if ( $can_export ) : ?>
			<?php
			$export_url = wp_nonce_url(
				add_query_arg(
					array(
						'action'    => 'orderhub_export',
						'status'    => $f['status'],
						'stage'     => $f['stage'],
						'date_from' => $f['date_from'],
						'date_to'   => $f['date_to'],
						's'         => $f['search'],
					),
					admin_url( 'admin-post.php' )
				),
				'orderhub_export'
			);
			?>
			<a href="<?php echo esc_url( $export_url ); ?>" class="oh-btn oh-btn-secondary"><?php esc_html_e( 'Exportar CSV', 'orderhub' ); ?></a>
			<?php
			$informe_url = OrderHub_Informe::export_url(
				array(
					'status'    => $f['status'],
					'stage'     => $f['stage'],
					'date_from' => $f['date_from'],
					'date_to'   => $f['date_to'],
					's'         => $f['search'],
				),
				'xlsx'
			);
			?>
			<a href="<?php echo esc_url( $informe_url ); ?>" class="oh-btn oh-btn-secondary"><?php esc_html_e( 'Exportar informe de ventas (Excel)', 'orderhub' ); ?></a>
		<?php endif; ?>
	</div>
</div>

<?php
if ( $is_bulk ) {
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="oh-bulk" id="oh-bulk-form">
		<input type="hidden" name="action" value="orderhub_bulk_stage" />
		<input type="hidden" name="back" value="<?php echo esc_attr( $current_url ); ?>" />
		<?php wp_nonce_field( 'orderhub_bulk_stage', 'orderhub_nonce' ); ?>
		<div class="oh-bulk-bar">
			<label for="oh-bulk-stage" class="oh-bulk-label"><?php esc_html_e( 'Etapa masiva:', 'orderhub' ); ?></label>
			<select name="stage" id="oh-bulk-stage" required>
				<option value=""><?php esc_html_e( 'Elegir etapa…', 'orderhub' ); ?></option>
				<?php foreach ( $stages as $slug => $stage ) : ?>
					<option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $stage['label'] ); ?></option>
				<?php endforeach; ?>
			</select>
			<button type="submit" class="oh-btn oh-btn-secondary" data-confirm="<?php esc_attr_e( '¿Aplicar la etapa a los pedidos seleccionados?', 'orderhub' ); ?>">
				<?php esc_html_e( 'Aplicar a la selección', 'orderhub' ); ?>
			</button>
		</div>
	<?php } ?>

<?php if ( empty( $orders ) ) : ?>
	<div class="oh-notice"><?php esc_html_e( 'No hay pedidos para los filtros seleccionados.', 'orderhub' ); ?></div>
<?php else : ?>
	<div class="oh-table-wrap">
		<table class="oh-table">
			<thead>
				<tr>
					<?php if ( $can_stage ) : ?>
						<th class="oh-col-check"><input type="checkbox" id="oh-check-all" aria-label="<?php esc_attr_e( 'Seleccionar todos', 'orderhub' ); ?>" /></th>
					<?php endif; ?>
					<th><?php esc_html_e( 'Pedido', 'orderhub' ); ?></th>
					<th><?php esc_html_e( 'Fecha', 'orderhub' ); ?></th>
					<th><?php esc_html_e( 'Cliente', 'orderhub' ); ?></th>
					<th><?php esc_html_e( 'Contacto', 'orderhub' ); ?></th>
					<th><?php esc_html_e( 'Productos', 'orderhub' ); ?></th>
					<th class="oh-num"><?php esc_html_e( 'Total', 'orderhub' ); ?></th>
					<th><?php esc_html_e( 'Etapa', 'orderhub' ); ?></th>
					<th></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $orders as $order ) : ?>
					<?php
					$items = array();
					foreach ( $order->get_items() as $item ) {
						$oi_product = $item->get_product();
						$oi_sku     = $oi_product ? trim( (string) $oi_product->get_sku() ) : '';
						$items[]    = $item->get_name() . ( '' !== $oi_sku ? ' (' . $oi_sku . ')' : '' ) . ' ×' . $item->get_quantity();
					}
					$stage       = OrderHub_Stages::get( $order );
					$detail_url  = add_query_arg( 'order_id', $order->get_id(), $panel_url );
					$stage_nonce = wp_create_nonce( 'orderhub_stage_' . $order->get_id() );
					// Paquete de feria: desglose compacto (original, suma, descuento, delivery, total).
					$feria       = OrderHub_Feria::breakdown( $order );
					$feria_line  = '';
					if ( $feria ) {
						$money_f   = static function ( $a ) use ( $order ) { return html_entity_decode( wp_strip_all_tags( wc_price( $a, array( 'currency' => $order->get_currency() ) ) ), ENT_QUOTES, 'UTF-8' ); };
						$feria_line = '<br /><small class="oh-feria-mini"><strong>' . esc_html__( 'Feria', 'orderhub' ) . ':</strong> '
							. esc_html( $money_f( $feria['pack_paid'] ) . ' · ' . __( 'original', 'orderhub' ) . ' ' . ( null !== $feria['original_total'] ? $money_f( $feria['original_total'] ) : '—' ) )
							. ' · ' . esc_html( __( 'descuento', 'orderhub' ) . ' ' . ( null !== $feria['discount'] ? $money_f( $feria['discount'] ) : '—' ) )
							. ' · ' . esc_html( __( 'delivery', 'orderhub' ) . ' ' . $money_f( $feria['delivery'] ) )
							. ' · ' . esc_html( __( 'total', 'orderhub' ) . ' ' . $money_f( $feria['total_paid'] ) ) . '</small>';
					}
					?>
					<tr>
						<?php if ( $can_stage ) : ?>
							<td class="oh-col-check"><input type="checkbox" name="ids[]" value="<?php echo esc_attr( $order->get_id() ); ?>" class="oh-row-check" /></td>
						<?php endif; ?>
						<td data-label="<?php esc_attr_e( 'Pedido', 'orderhub' ); ?>">
							<a class="oh-order-id" href="<?php echo esc_url( $detail_url ); ?>">#<?php echo esc_html( OrderHub_Plugin::order_number( $order ) ); ?></a>
						</td>
						<td data-label="<?php esc_attr_e( 'Fecha', 'orderhub' ); ?>">
							<?php echo $order->get_date_created() ? esc_html( $order->get_date_created()->date( 'd/m/Y H:i' ) ) : '—'; ?>
						</td>
						<td data-label="<?php esc_attr_e( 'Cliente', 'orderhub' ); ?>">
							<?php echo esc_html( trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ) ); ?>
						</td>
						<td data-label="<?php esc_attr_e( 'Contacto', 'orderhub' ); ?>">
							<span class="oh-mail"><?php echo esc_html( $order->get_billing_email() ); ?></span><br />
							<small><?php echo esc_html( $order->get_billing_phone() ); ?></small>
						</td>
						<td data-label="<?php esc_attr_e( 'Productos', 'orderhub' ); ?>" class="oh-products"><?php echo esc_html( implode( ', ', $items ) ); ?><?php echo $feria_line; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- construido con esc_html. ?></td>
						<td data-label="<?php esc_attr_e( 'Total', 'orderhub' ); ?>" class="oh-num"><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></td>
						<td data-label="<?php esc_attr_e( 'Etapa', 'orderhub' ); ?>">
							<?php if ( $can_stage ) : ?>
								<select class="oh-stage-inline"
									data-order-id="<?php echo esc_attr( $order->get_id() ); ?>"
									data-nonce="<?php echo esc_attr( $stage_nonce ); ?>"
									data-url="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
									data-back="<?php echo esc_attr( $current_url ); ?>"
									aria-label="<?php esc_attr_e( 'Cambiar etapa', 'orderhub' ); ?>">
									<?php foreach ( $stages as $slug => $stage_data ) : ?>
										<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $stage, $slug ); ?>><?php echo esc_html( $stage_data['label'] ); ?></option>
									<?php endforeach; ?>
								</select>
							<?php else : ?>
								<span class="oh-badge oh-stage-<?php echo esc_attr( $stage ); ?>"><?php echo esc_html( OrderHub_Stages::label( $stage ) ); ?></span>
							<?php endif; ?>
						</td>
						<td>
							<a href="<?php echo esc_url( $detail_url ); ?>" class="oh-btn oh-btn-mini"><?php esc_html_e( 'Ver', 'orderhub' ); ?></a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
<?php endif; ?>

<?php if ( $is_bulk ) : ?>
	<div class="oh-bulk-bottom">
		<button type="submit" class="oh-btn oh-btn-secondary"><?php esc_html_e( 'Aplicar etapa a la selección', 'orderhub' ); ?></button>
	</div>
	</form>
<?php endif; ?>

<?php if ( $max_pages > 1 ) : ?>
	<nav class="oh-pagination">
		<?php if ( $f['paged'] > 1 ) : ?>
			<a class="oh-page" href="<?php echo esc_url( add_query_arg( 'paged', $f['paged'] - 1 ) ); ?>">&laquo;</a>
		<?php endif; ?>
		<?php
		$start = max( 1, $f['paged'] - 2 );
		$end   = min( $max_pages, $f['paged'] + 2 );
		for ( $i = $start; $i <= $end; $i++ ) :
			?>
			<?php if ( $i === $f['paged'] ) : ?>
				<span class="oh-page current"><?php echo esc_html( $i ); ?></span>
			<?php else : ?>
				<a class="oh-page" href="<?php echo esc_url( add_query_arg( 'paged', $i ) ); ?>"><?php echo esc_html( $i ); ?></a>
			<?php endif; ?>
		<?php endfor; ?>
		<?php if ( $f['paged'] < $max_pages ) : ?>
			<a class="oh-page" href="<?php echo esc_url( add_query_arg( 'paged', $f['paged'] + 1 ) ); ?>">&raquo;</a>
		<?php endif; ?>
	</nav>
<?php endif; ?>
