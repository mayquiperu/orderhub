<?php
/**
 * Seccion "Inventario" - OrderHub.
 * Lista productos WooCommerce (simples, variables y variaciones) con su stock.
 * Ver con orderhub_access; editar con 'orderhub_manage_inventory' (admins + Despacho).
 * Por defecto todo "con existencia"; poner un numero activa el control de stock.
 */

$can_edit_inv = OrderHub_Inventory::can_edit();
$can_view     = OrderHub_Inventory::can_view();
$search       = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
$per_page     = (int) get_option( OrderHub_Plugin::PER_PAGE, 25 );
if ( $per_page < 1 ) { $per_page = 25; }
$paged        = max( 1, absint( isset( $_GET['paged'] ) ? wp_unslash( $_GET['paged'] ) : 1 ) );
$page_result  = OrderHub_Inventory::get_products_paged( $search, $paged, $per_page );
$products     = $page_result['items'];
$total_prods  = (int) $page_result['total'];
$max_pages    = (int) $page_result['max_pages'];
$paged        = (int) $page_result['paged'];

$stock_status_labels = function_exists( 'wc_get_product_stock_status_options' ) ? wc_get_product_stock_status_options() : array(
	'instock'    => __( 'En existencia', 'orderhub' ),
	'outofstock' => __( 'Sin existencia', 'orderhub' ),
	'onbackorder' => __( 'Bajo pedido', 'orderhub' ),
);
?>
<div class="oh-section-head">
	<h2><?php esc_html_e( 'Inventario', 'orderhub' ); ?></h2>
	<form method="get" action="<?php echo esc_url( $panel_url ); ?>" class="oh-filters" style="margin:0;">
		<input type="hidden" name="section" value="inventario" />
		<input type="hidden" name="paged" value="1" />
		<div class="oh-field oh-field-search">
			<label for="oh-inv-s"><?php esc_html_e( 'Buscar producto', 'orderhub' ); ?></label>
			<input type="search" id="oh-inv-s" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Nombre, SKU…', 'orderhub' ); ?>" />
		</div>
		<div class="oh-field oh-field-actions">
			<button type="submit" class="oh-btn oh-btn-primary"><?php esc_html_e( 'Filtrar', 'orderhub' ); ?></button>
			<a href="<?php echo esc_url( OrderHub_Inventory::section_url() ); ?>" class="oh-btn oh-btn-ghost"><?php esc_html_e( 'Limpiar', 'orderhub' ); ?></a>
		</div>
	</form>
</div>

<?php if ( $can_edit_inv ) : ?>
	<div class="oh-card" style="margin-bottom:16px;">
		<h3 style="margin-top:0;"><?php esc_html_e( 'Carga masiva (CSV)', 'orderhub' ); ?></h3>
		<p class="oh-muted" style="margin-top:0;">
			<?php esc_html_e( 'Descarga la plantilla, completa "cantidad" (número) o "existencia" (si/no) y súbela. El producto se identifica por SKU; si no hay SKU, por nombre exacto.', 'orderhub' ); ?>
		</p>
		<div class="oh-inv-bulk" style="display:flex;gap:16px;flex-wrap:wrap;align-items:flex-end;">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="orderhub_inventory_template" />
				<?php wp_nonce_field( OrderHub_Inventory::NONCE_IMPORT ); ?>
				<button type="submit" class="oh-btn oh-btn-secondary"><?php esc_html_e( 'Descargar plantilla CSV', 'orderhub' ); ?></button>
			</form>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end;">
				<input type="hidden" name="action" value="orderhub_inventory_import" />
				<?php wp_nonce_field( OrderHub_Inventory::NONCE_IMPORT ); ?>
				<div class="oh-field">
					<label for="oh-inv-csv"><?php esc_html_e( 'Archivo CSV', 'orderhub' ); ?></label>
					<input type="file" id="oh-inv-csv" name="oh_inventory_csv" accept=".csv,text/csv" required />
				</div>
				<button type="submit" class="oh-btn oh-btn-primary"><?php esc_html_e( 'Subir y actualizar', 'orderhub' ); ?></button>
			</form>
		</div>
		<p class="oh-muted" style="margin:10px 0 0;">
			<?php esc_html_e( 'Columnas: nombre del producto, SKU, existencia, cantidad. "cantidad" vacío = se usa "existencia" (si/no). "existencia" vacío con cantidad numérica = se controla por cantidad.', 'orderhub' ); ?>
		</p>
	</div>
<?php endif; ?>

<p class="oh-muted">
	<?php esc_html_e( 'Por defecto todos los productos quedan CON EXISTENCIA (sin control de stock). Si pones un número, se activa el control de stock de WooCommerce y se fija esa cantidad; se recalcula automáticamente si hay existencia. Deja el campo vacío y guarda para volver a "con existencia".', 'orderhub' ); ?>
	<?php if ( ! $can_edit_inv ) : ?>
		<strong><?php esc_html_e( 'Solo lectura: no tienes permiso para editar inventario.', 'orderhub' ); ?></strong>
	<?php endif; ?>
</p>

<?php if ( empty( $products ) ) : ?>
	<div class="oh-notice"><?php esc_html_e( 'No hay productos.', 'orderhub' ); ?></div>
<?php else : ?>
	<div class="oh-table-wrap">
		<table class="oh-table oh-inventory-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Producto', 'orderhub' ); ?></th>
					<th><?php esc_html_e( 'SKU', 'orderhub' ); ?></th>
					<th><?php esc_html_e( 'Tipo', 'orderhub' ); ?></th>
					<th><?php esc_html_e( '¿Tiene inventario?', 'orderhub' ); ?></th>
					<th class="oh-num"><?php esc_html_e( 'Cuántos', 'orderhub' ); ?></th>
					<th><?php esc_html_e( 'Estado', 'orderhub' ); ?></th>
					<?php if ( $can_edit_inv ) : ?><th><?php esc_html_e( 'Poner número / guardar', 'orderhub' ); ?></th><?php endif; ?>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $products as $product ) : ?>
					<?php
					$pid          = $product->get_id();
					$manage       = (bool) $product->get_manage_stock();
					$qty          = $product->get_stock_quantity();
					$stock_status = $product->get_stock_status();
					$in_stock     = $product->is_in_stock();
					$name         = OrderHub_Inventory::product_label( $product ); // "Nombre (SKU)"
					$product_types = function_exists( 'wc_get_product_types' ) ? wc_get_product_types() : array();
					$type_label    = isset( $product_types[ $product->get_type() ] ) ? $product_types[ $product->get_type() ] : $product->get_type();
					$status_label  = isset( $stock_status_labels[ $stock_status ] ) ? $stock_status_labels[ $stock_status ] : $stock_status;
					?>
					<tr>
						<td data-label="<?php esc_attr_e( 'Producto', 'orderhub' ); ?>"><?php echo esc_html( $name ); ?></td>
						<td data-label="<?php esc_attr_e( 'SKU', 'orderhub' ); ?>"><?php echo esc_html( $product->get_sku() ); ?></td>
						<td data-label="<?php esc_attr_e( 'Tipo', 'orderhub' ); ?>"><?php echo esc_html( $type_label ); ?></td>
						<td data-label="<?php esc_attr_e( '¿Tiene inventario?', 'orderhub' ); ?>">
							<?php if ( $manage ) : ?>
								<span class="oh-badge oh-stage-preparacion"><?php esc_html_e( 'Controla stock', 'orderhub' ); ?></span>
							<?php else : ?>
								<span class="oh-badge oh-stage-entregado"><?php esc_html_e( 'Con existencia', 'orderhub' ); ?></span>
							<?php endif; ?>
						</td>
						<td data-label="<?php esc_attr_e( 'Cuántos', 'orderhub' ); ?>" class="oh-num"><?php echo $manage ? esc_html( (string) (int) $qty ) : '—'; ?></td>
						<td data-label="<?php esc_attr_e( 'Estado', 'orderhub' ); ?>">
							<span class="oh-badge <?php echo $in_stock ? 'oh-stage-entregado' : 'oh-stage-recibido'; ?>"><?php echo esc_html( $status_label ); ?></span>
						</td>
						<?php if ( $can_edit_inv ) : ?>
							<td data-label="<?php esc_attr_e( 'Poner número / guardar', 'orderhub' ); ?>">
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="oh-inline-form" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
									<input type="hidden" name="action" value="orderhub_inventory" />
									<input type="hidden" name="product_id" value="<?php echo esc_attr( $pid ); ?>" />
									<?php wp_nonce_field( OrderHub_Inventory::NONCE_PREFIX . $pid, 'orderhub_nonce' ); ?>
									<input type="number" name="oh_stock_quantity" min="0" step="1" style="width:90px;"
										value="<?php echo $manage ? esc_attr( (string) (int) $qty ) : ''; ?>"
										placeholder="<?php esc_attr_e( 'vacío = con existencia', 'orderhub' ); ?>"
										aria-label="<?php esc_attr_e( 'Cantidad en inventario', 'orderhub' ); ?>" />
									<button type="submit" class="oh-btn oh-btn-secondary oh-btn-mini"><?php esc_html_e( 'Guardar', 'orderhub' ); ?></button>
								</form>
							</td>
						<?php endif; ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<p class="oh-muted"><?php printf( esc_html__( '%d producto(s).', 'orderhub' ), $total_prods ); ?></p>
<?php endif; ?>

<?php if ( $max_pages > 1 ) : ?>
	<nav class="oh-pagination">
		<?php if ( $paged > 1 ) : ?>
			<a class="oh-page" href="<?php echo esc_url( add_query_arg( 'paged', $paged - 1 ) ); ?>">&laquo;</a>
		<?php endif; ?>
		<?php
		$start = max( 1, $paged - 2 );
		$end   = min( $max_pages, $paged + 2 );
		for ( $i = $start; $i <= $end; $i++ ) :
			?>
			<?php if ( $i === $paged ) : ?>
				<span class="oh-page current"><?php echo esc_html( $i ); ?></span>
			<?php else : ?>
				<a class="oh-page" href="<?php echo esc_url( add_query_arg( 'paged', $i ) ); ?>"><?php echo esc_html( $i ); ?></a>
			<?php endif; ?>
		<?php endfor; ?>
		<?php if ( $paged < $max_pages ) : ?>
			<a class="oh-page" href="<?php echo esc_url( add_query_arg( 'paged', $paged + 1 ) ); ?>">&raquo;</a>
		<?php endif; ?>
		<span class="oh-page oh-page-info"><?php printf( esc_html__( 'Página %1$d de %2$d', 'orderhub' ), $paged, $max_pages ); ?></span>
	</nav>
<?php endif; ?>
