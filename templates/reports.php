<?php
/**
 * Sección "Reportes" - OrderHub.
 * Variables: $panel_url, $report_filters, $report_orders.
 */

$orders = $report_orders;
$filters = $report_filters;

$total     = 0.0;
$currency  = '';
$multicurr = false;
foreach ( $orders as $order ) {
	$total += (float) $order->get_total();
	if ( '' === $currency ) {
		$currency = $order->get_currency();
	} elseif ( $currency !== $order->get_currency() ) {
		$multicurr = true;
	}
}
$currency = $currency ? $currency : get_woocommerce_currency();
$money    = static function ( $amount ) use ( $currency ) {
	return wp_kses_post( wc_price( $amount, array( 'currency' => $currency ) ) );
};

$summary = OrderHub_Plugin::instance()->stage_summary( $orders );
$count   = count( $orders );

$export_url = wp_nonce_url(
	add_query_arg(
		array_merge(
			array(
				'action' => 'orderhub_export',
			),
			$filters
		),
		admin_url( 'admin-post.php' )
	),
	'orderhub_export'
);
?>
<div class="oh-section-head">
	<h2><?php esc_html_e( 'Reportes', 'orderhub' ); ?></h2>
</div>

<form method="get" action="<?php echo esc_url( $panel_url ); ?>" class="oh-filters">
	<input type="hidden" name="section" value="reportes" />
	<div class="oh-filter-row">
		<div class="oh-field">
			<label for="rp-from"><?php esc_html_e( 'Desde', 'orderhub' ); ?></label>
			<input type="date" id="rp-from" name="date_from" value="<?php echo esc_attr( $filters['date_from'] ); ?>" />
		</div>
		<div class="oh-field">
			<label for="rp-to"><?php esc_html_e( 'Hasta', 'orderhub' ); ?></label>
			<input type="date" id="rp-to" name="date_to" value="<?php echo esc_attr( $filters['date_to'] ); ?>" />
		</div>
		<div class="oh-field">
			<label for="rp-stage"><?php esc_html_e( 'Etapa', 'orderhub' ); ?></label>
			<select id="rp-stage" name="stage">
				<option value="all" <?php selected( $filters['stage'], 'all' ); ?>><?php esc_html_e( 'Todas', 'orderhub' ); ?></option>
				<?php foreach ( OrderHub_Stages::all() as $slug => $stage ) : ?>
					<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $filters['stage'], $slug ); ?>><?php echo esc_html( $stage['label'] ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="oh-field">
			<label for="rp-status"><?php esc_html_e( 'Estado WC', 'orderhub' ); ?></label>
			<select id="rp-status" name="status">
				<option value="all" <?php selected( $filters['status'], 'all' ); ?>><?php esc_html_e( 'Todos', 'orderhub' ); ?></option>
				<?php foreach ( wc_get_order_statuses() as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $filters['status'], $key ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="oh-field oh-field-actions">
			<button type="submit" class="oh-btn oh-btn-primary"><?php esc_html_e( 'Aplicar', 'orderhub' ); ?></button>
			<a href="<?php echo esc_url( OrderHub_Plugin::instance()->get_section_url( 'reportes' ) ); ?>" class="oh-btn oh-btn-ghost"><?php esc_html_e( 'Limpiar', 'orderhub' ); ?></a>
		</div>
	</div>
</form>

<div class="oh-kpis">
	<div class="oh-kpi">
		<span class="oh-kpi-label"><?php esc_html_e( 'Pedidos en el reporte', 'orderhub' ); ?></span>
		<span class="oh-kpi-value"><?php echo esc_html( $count ); ?></span>
	</div>
	<div class="oh-kpi">
		<span class="oh-kpi-label"><?php esc_html_e( 'Importe total', 'orderhub' ); ?></span>
		<span class="oh-kpi-value"><?php echo $money( $total ); ?></span>
	</div>
	<div class="oh-kpi">
		<span class="oh-kpi-label"><?php esc_html_e( 'Entregados', 'orderhub' ); ?></span>
		<span class="oh-kpi-value"><?php echo esc_html( $summary['entregado']['count'] ); ?></span>
		<small><?php echo wp_kses_post( $money( $summary['entregado']['total'] ) ); ?></small>
	</div>
	<div class="oh-kpi oh-kpi-action">
		<a href="<?php echo esc_url( $export_url ); ?>" class="oh-btn oh-btn-primary oh-btn-block">
			<?php esc_html_e( 'Descargar CSV', 'orderhub' ); ?>
		</a>
		<small><?php esc_html_e( 'Máximo 1.000 pedidos por archivo', 'orderhub' ); ?></small>
		<a href="<?php echo esc_url( OrderHub_Informe::export_url( $filters, 'xlsx' ) ); ?>" class="oh-btn oh-btn-secondary oh-btn-block" style="margin-top:8px;">
			<?php esc_html_e( 'Exportar informe de ventas (Excel)', 'orderhub' ); ?>
		</a>
		<small><?php esc_html_e( 'INFORME DE VENTAS · sin límite de pedidos', 'orderhub' ); ?></small>
	</div>
</div>

<?php if ( $multicurr ) : ?>
	<div class="oh-notice"><?php esc_html_e( 'Hay pedidos en más de una moneda: los totales se muestran sumados sin convertir.', 'orderhub' ); ?></div>
<?php endif; ?>

<section class="oh-card">
	<h3><?php esc_html_e( 'Desglose por etapa', 'orderhub' ); ?></h3>
	<div class="oh-table-wrap">
		<table class="oh-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Etapa', 'orderhub' ); ?></th>
					<th class="oh-num"><?php esc_html_e( 'Pedidos', 'orderhub' ); ?></th>
					<th class="oh-num"><?php esc_html_e( 'Importe', 'orderhub' ); ?></th>
					<th class="oh-num"><?php esc_html_e( '% del total', 'orderhub' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $summary as $slug => $data ) : ?>
					<tr>
						<td data-label="<?php esc_attr_e( 'Etapa', 'orderhub' ); ?>">
							<span class="oh-badge oh-stage-<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( OrderHub_Stages::label( $slug ) ); ?></span>
						</td>
						<td data-label="<?php esc_attr_e( 'Pedidos', 'orderhub' ); ?>" class="oh-num"><?php echo esc_html( $data['count'] ); ?></td>
						<td data-label="<?php esc_attr_e( 'Importe', 'orderhub' ); ?>" class="oh-num"><?php echo $money( $data['total'] ); ?></td>
						<td data-label="<?php esc_attr_e( '% del total', 'orderhub' ); ?>" class="oh-num"><?php echo esc_html( number_format_i18n( $data['share'], 1 ) ); ?>%</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<p class="oh-muted">
		<?php esc_html_e( 'El CSV incluye: número, fecha, etapa, estado WC, cliente, contacto, productos, importes y dirección de envío.', 'orderhub' ); ?>
	</p>
</section>
