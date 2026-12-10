<?php
/**
 * Sección "Ventas" - OrderHub.
 * Variables: $panel_url.
 */

$range = isset( $_GET['range'] ) ? sanitize_key( wp_unslash( $_GET['range'] ) ) : '30';
$valid = array( '7', '30', '90', 'mes', 'anio', 'todo' );
if ( ! in_array( $range, $valid, true ) ) {
	$range = '30';
}

$from = '';
switch ( $range ) {
	case '7':
		$from = gmdate( 'Y-m-d', strtotime( '-6 days' ) );
		break;
	case '90':
		$from = gmdate( 'Y-m-d', strtotime( '-89 days' ) );
		break;
	case 'mes':
		$from = gmdate( 'Y-m-01' );
		break;
	case 'anio':
		$from = gmdate( 'Y-01-01' );
		break;
	case '30':
		$from = gmdate( 'Y-m-d', strtotime( '-29 days' ) );
		break;
}
$to = gmdate( 'Y-m-d' );

// Las canceladas, fallidas y reembolsadas no cuentan como venta.
$sales_status = array_diff( array_keys( wc_get_order_statuses() ), array( 'wc-cancelled', 'wc-failed', 'wc-refunded' ) );
$orders       = OrderHub_Plugin::instance()->query_orders_range( $from, $to, array_values( $sales_status ), 'all' );

$total     = 0.0;
$currency  = '';
$by_day    = array();
$by_month  = array();
$products  = array();
$multicurr = false;

foreach ( $orders as $order ) {
	$total += (float) $order->get_total();
	if ( '' === $currency ) {
		$currency = $order->get_currency();
	} elseif ( $currency !== $order->get_currency() ) {
		$multicurr = true;
	}

	$created = $order->get_date_created();
	if ( $created ) {
		$by_day[ $created->date( 'Y-m-d' ) ]  = ( isset( $by_day[ $created->date( 'Y-m-d' ) ] ) ? $by_day[ $created->date( 'Y-m-d' ) ] : 0 ) + (float) $order->get_total();
		$by_month[ $created->date( 'Y-m' ) ] = ( isset( $by_month[ $created->date( 'Y-m' ) ] ) ? $by_month[ $created->date( 'Y-m' ) ] : 0 ) + (float) $order->get_total();
	}

	foreach ( $order->get_items() as $item ) {
		$name = $item->get_name();
		if ( ! isset( $products[ $name ] ) ) {
			$products[ $name ] = array( 'qty' => 0, 'total' => 0.0 );
		}
		$products[ $name ]['qty']   += (int) $item->get_quantity();
		$products[ $name ]['total'] += (float) $item->get_total();
	}
}

$count   = count( $orders );
$ticket  = $count > 0 ? $total / $count : 0;
$summary = OrderHub_Plugin::instance()->stage_summary( $orders );

// Serie para las barras: diaria si el rango es corto, mensual si es largo.
$days = $from ? ( ( strtotime( $to ) - strtotime( $from ) ) / DAY_IN_SECONDS ) + 1 : 0;
if ( 'todo' === $range || $days > 40 ) {
	$serie = array();
	ksort( $by_month );
	foreach ( $by_month as $key => $value ) {
		$serie[ date_i18n( 'm/Y', strtotime( $key . '-01' ) ) ] = $value;
	}
} else {
	$serie = array();
	if ( $from ) {
		$current = strtotime( $from );
		$end     = strtotime( $to );
		while ( $current <= $end ) {
			$key                  = gmdate( 'Y-m-d', $current );
			$serie[ gmdate( 'd/m', $current ) ] = isset( $by_day[ $key ] ) ? $by_day[ $key ] : 0;
			$current              = $current + DAY_IN_SECONDS;
		}
	}
}
$serie_max = max( array_merge( array( 0 ), array_values( $serie ) ) );

arsort( $products );
$products = array_slice( $products, 0, 6, true );

$currency = $currency ? $currency : get_woocommerce_currency();
$money    = static function ( $amount ) use ( $currency ) {
	return wp_kses_post( wc_price( $amount, array( 'currency' => $currency ) ) );
};

$ranges = array(
	'7'    => __( 'Últimos 7 días', 'orderhub' ),
	'30'   => __( 'Últimos 30 días', 'orderhub' ),
	'90'   => __( 'Últimos 90 días', 'orderhub' ),
	'mes'  => __( 'Este mes', 'orderhub' ),
	'anio' => __( 'Este año', 'orderhub' ),
	'todo' => __( 'Histórico', 'orderhub' ),
);
?>
<div class="oh-section-head">
	<h2><?php esc_html_e( 'Ventas', 'orderhub' ); ?></h2>
	<form method="get" action="<?php echo esc_url( $panel_url ); ?>" class="oh-range-form">
		<input type="hidden" name="section" value="ventas" />
		<label for="oh-range"><?php esc_html_e( 'Período:', 'orderhub' ); ?></label>
		<select id="oh-range" name="range" onchange="this.form.submit()">
			<?php foreach ( $ranges as $key => $label ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $range, $key ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
		<noscript><button type="submit" class="oh-btn oh-btn-ghost"><?php esc_html_e( 'Aplicar', 'orderhub' ); ?></button></noscript>
	</form>
</div>

<div class="oh-kpis">
	<div class="oh-kpi">
		<span class="oh-kpi-label"><?php esc_html_e( 'Ventas', 'orderhub' ); ?></span>
		<span class="oh-kpi-value"><?php echo $money( $total ); ?></span>
		<small><?php echo esc_html( $count ? sprintf( '%s – %s', $from ? date_i18n( 'd/m/Y', strtotime( $from ) ) : '—', date_i18n( 'd/m/Y', strtotime( $to ) ) ) : '' ); ?></small>
	</div>
	<div class="oh-kpi">
		<span class="oh-kpi-label"><?php esc_html_e( 'Pedidos', 'orderhub' ); ?></span>
		<span class="oh-kpi-value"><?php echo esc_html( $count ); ?></span>
		<small><?php esc_html_e( 'sin cancelados ni reembolsados', 'orderhub' ); ?></small>
	</div>
	<div class="oh-kpi">
		<span class="oh-kpi-label"><?php esc_html_e( 'Ticket promedio', 'orderhub' ); ?></span>
		<span class="oh-kpi-value"><?php echo $money( $ticket ); ?></span>
	</div>
	<div class="oh-kpi">
		<span class="oh-kpi-label"><?php esc_html_e( 'Entregados', 'orderhub' ); ?></span>
		<span class="oh-kpi-value"><?php echo esc_html( $summary['entregado']['count'] ); ?></span>
		<small><?php echo wp_kses_post( $money( $summary['entregado']['total'] ) ); ?></small>
	</div>
</div>

<?php if ( $multicurr ) : ?>
	<div class="oh-notice"><?php esc_html_e( 'Hay pedidos en más de una moneda: los totales se muestran sumados sin convertir.', 'orderhub' ); ?></div>
<?php endif; ?>

<section class="oh-card">
	<h3><?php esc_html_e( 'Avance por etapa', 'orderhub' ); ?></h3>
	<div class="oh-table-wrap">
		<table class="oh-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Etapa', 'orderhub' ); ?></th>
					<th class="oh-num"><?php esc_html_e( 'Pedidos', 'orderhub' ); ?></th>
					<th class="oh-num"><?php esc_html_e( 'Importe', 'orderhub' ); ?></th>
					<th class="oh-num"><?php esc_html_e( '% del total', 'orderhub' ); ?></th>
					<th></th>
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
						<td>
							<a class="oh-btn oh-btn-mini" href="<?php echo esc_url( add_query_arg( array( 'section' => 'pedidos', 'stage' => $slug ), $panel_url ) ); ?>">
								<?php esc_html_e( 'Ver pedidos', 'orderhub' ); ?>
							</a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</section>

<?php if ( ! empty( $serie ) ) : ?>
	<section class="oh-card">
		<h3><?php echo 'todo' === $range || $days > 40 ? esc_html__( 'Ventas por mes', 'orderhub' ) : esc_html__( 'Ventas por día', 'orderhub' ); ?></h3>
		<div class="oh-chart" role="img" aria-label="<?php esc_attr_e( 'Gráfico de ventas del período', 'orderhub' ); ?>">
			<?php foreach ( $serie as $label => $value ) : ?>
				<?php $height = $serie_max > 0 ? max( 2, round( $value / $serie_max * 100 ) ) : 2; ?>
				<div class="oh-chart-col">
					<div class="oh-chart-bar" style="height:<?php echo esc_attr( $height ); ?>%" title="<?php echo esc_attr( $label . ' · ' . strip_tags( $money( $value ) ) ); ?>"></div>
					<span class="oh-chart-label"><?php echo esc_html( $label ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>
	</section>
<?php endif; ?>

<section class="oh-card">
	<h3><?php esc_html_e( 'Productos más vendidos', 'orderhub' ); ?></h3>
	<?php if ( empty( $products ) ) : ?>
		<p class="oh-muted"><?php esc_html_e( 'Sin ventas en el período seleccionado.', 'orderhub' ); ?></p>
	<?php else : ?>
		<div class="oh-table-wrap">
			<table class="oh-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Producto', 'orderhub' ); ?></th>
						<th class="oh-num"><?php esc_html_e( 'Unidades', 'orderhub' ); ?></th>
						<th class="oh-num"><?php esc_html_e( 'Importe', 'orderhub' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $products as $name => $data ) : ?>
						<tr>
							<td data-label="<?php esc_attr_e( 'Producto', 'orderhub' ); ?>"><?php echo esc_html( $name ); ?></td>
							<td data-label="<?php esc_attr_e( 'Unidades', 'orderhub' ); ?>" class="oh-num"><?php echo esc_html( $data['qty'] ); ?></td>
							<td data-label="<?php esc_attr_e( 'Importe', 'orderhub' ); ?>" class="oh-num"><?php echo $money( $data['total'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</section>
