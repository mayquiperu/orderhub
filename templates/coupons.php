<?php
/**
 * Sección "Códigos de descuento" - OrderHub.
 * Crear, editar, activar/desactivar y borrar cupones de WooCommerce.
 * Ver con orderhub_access; gestionar con 'orderhub_manage_coupons' (admins + Vendedor).
 *
 * Variables: $panel_url.
 */

$can_edit_coupons = OrderHub_Coupons::can_edit();
$coupons_enabled  = OrderHub_Coupons::coupons_enabled();

$edit_id  = isset( $_GET['coupon_id'] ) ? absint( wp_unslash( $_GET['coupon_id'] ) ) : 0;
$editing  = $edit_id ? OrderHub_Coupons::get_coupon( $edit_id ) : null;
$not_found = ( $edit_id && ! $editing );
if ( $not_found ) {
	// El código ya no existe: se vuelve al formulario de creación.
	$edit_id = 0;
}
$coupons  = OrderHub_Coupons::get_coupons();

$types          = OrderHub_Coupons::discount_types();
$product_choices = OrderHub_Coupons::get_product_choices();
$cat_choices     = OrderHub_Coupons::get_category_choices();
$vendor_choices  = OrderHub_Coupons::get_vendor_choices();
$vendor_taxonomy = OrderHub_Coupons::vendor_taxonomy();

// Valores del formulario.
$val_code        = $editing ? $editing->get_code() : '';
$val_description = $editing ? $editing->get_description() : '';
$val_type        = $editing ? $editing->get_discount_type() : 'percent';
$val_amount      = $editing ? $editing->get_amount() : '';
$val_expires     = $editing && $editing->get_date_expires() ? $editing->get_date_expires()->date( 'Y-m-d' ) : '';
$val_limit       = $editing ? (int) $editing->get_usage_limit() : 0;
$val_limit_user  = $editing ? (int) $editing->get_usage_limit_per_user() : 0;
// Ojo: WooCommerce devuelve estos tres como booleano, no como 'yes'/'no'.
$val_individual  = $editing ? (bool) $editing->get_individual_use() : false;
$val_free_ship   = $editing ? (bool) $editing->get_free_shipping() : false;
$val_excl_sale   = $editing ? (bool) $editing->get_exclude_sale_items() : false;
$val_min         = $editing ? (float) $editing->get_minimum_amount() : 0;
$val_max         = $editing ? (float) $editing->get_maximum_amount() : 0;
$val_emails      = $editing ? implode( ', ', (array) $editing->get_email_restrictions() ) : '';
$val_enabled     = $editing ? ( 'publish' === $editing->get_status() ) : true;

$sel_products   = $editing ? array_map( 'absint', (array) $editing->get_product_ids() ) : array();
$sel_excluded   = $editing ? array_map( 'absint', (array) $editing->get_excluded_product_ids() ) : array();
$sel_categories = $editing ? array_map( 'absint', (array) $editing->get_product_categories() ) : array();
$sel_excl_cats  = $editing ? array_map( 'absint', (array) $editing->get_excluded_product_categories() ) : array();
$sel_vendors    = $editing ? OrderHub_Coupons::get_vendor_exclusions( $editing ) : array();

// Una sola lista por tipo: el modo decide si lo marcado se incluye o se excluye.
$val_product_mode   = ! empty( $sel_products ) ? 'include' : 'exclude';
$sel_products_pick  = ! empty( $sel_products ) ? $sel_products : $sel_excluded;
$val_category_mode  = ! empty( $sel_categories ) ? 'include' : 'exclude';
$sel_categories_pick = ! empty( $sel_categories ) ? $sel_categories : $sel_excl_cats;
?>
<div class="oh-section-head">
	<h2><?php esc_html_e( 'Códigos de descuento', 'orderhub' ); ?></h2>
</div>

<?php if ( $not_found ) : ?>
	<div class="oh-notice oh-error"><?php esc_html_e( 'Ese código de descuento ya no existe.', 'orderhub' ); ?></div>
<?php endif; ?>

<?php if ( ! $coupons_enabled ) : ?>
	<div class="oh-notice oh-error">
		<strong><?php esc_html_e( 'WooCommerce tiene los cupones desactivados.', 'orderhub' ); ?></strong>
		<?php esc_html_e( 'Si están desactivados, la tienda no muestra el campo de código en "Finalizar compra": el cliente no puede escribirlo y el descuento no se aplica al pagar. Actívalos para que los códigos funcionen de verdad.', 'orderhub' ); ?>
	</div>
	<?php if ( $can_edit_coupons ) : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0 0 16px;">
			<input type="hidden" name="action" value="<?php echo esc_attr( OrderHub_Coupons::ACTION_ENABLE ); ?>" />
			<?php wp_nonce_field( OrderHub_Coupons::NONCE, 'orderhub_nonce' ); ?>
			<button type="submit" class="oh-btn oh-btn-primary"><?php esc_html_e( 'Activar los cupones de WooCommerce', 'orderhub' ); ?></button>
		</form>
	<?php endif; ?>
<?php endif; ?>

<?php if ( $can_edit_coupons ) : ?>
	<div class="oh-card" style="margin-bottom:16px;">
		<h3 style="margin-top:0;">
			<?php echo $editing ? esc_html__( 'Editar código', 'orderhub' ) : esc_html__( 'Crear código', 'orderhub' ); ?>
		</h3>
		<p class="oh-muted" style="margin-top:0;">
			<?php esc_html_e( 'El cliente escribe este código en "Finalizar compra" y el descuento se aplica al total antes de pagar. El código no distingue mayúsculas y minúsculas.', 'orderhub' ); ?>
		</p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="oh-form" id="oh-coupon-form">
			<input type="hidden" name="action" value="<?php echo esc_attr( OrderHub_Coupons::ACTION_SAVE ); ?>" />
			<input type="hidden" name="coupon_id" value="<?php echo esc_attr( (string) $edit_id ); ?>" />
			<?php wp_nonce_field( OrderHub_Coupons::NONCE, 'orderhub_nonce' ); ?>

			<div class="oh-admin-grid">
				<div>
					<p>
						<label for="oh-coupon-code"><?php esc_html_e( 'Código', 'orderhub' ); ?></label>
						<input type="text" id="oh-coupon-code" name="oh_coupon_code" value="<?php echo esc_attr( $val_code ); ?>" required
							placeholder="<?php esc_attr_e( 'VERANO20', 'orderhub' ); ?>" style="text-transform:uppercase;" />
					</p>
					<p>
						<label for="oh-coupon-description"><?php esc_html_e( 'Descripción interna', 'orderhub' ); ?></label>
						<input type="text" id="oh-coupon-description" name="oh_coupon_description" value="<?php echo esc_attr( $val_description ); ?>"
							placeholder="<?php esc_attr_e( 'Campaña de julio', 'orderhub' ); ?>" />
					</p>
					<p>
						<label for="oh-coupon-type"><?php esc_html_e( 'Tipo de descuento', 'orderhub' ); ?></label>
						<select id="oh-coupon-type" name="oh_coupon_type">
							<?php foreach ( $types as $t_key => $t_label ) : ?>
								<option value="<?php echo esc_attr( $t_key ); ?>" <?php selected( $val_type, $t_key ); ?>><?php echo esc_html( $t_label ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
					<p>
						<label for="oh-coupon-amount"><?php esc_html_e( 'Valor', 'orderhub' ); ?></label>
						<input type="number" id="oh-coupon-amount" name="oh_coupon_amount" value="<?php echo esc_attr( (string) $val_amount ); ?>" min="0" step="0.01" required />
						<small class="oh-muted"><?php esc_html_e( 'Porcentaje (10 = 10%) o monto, según el tipo.', 'orderhub' ); ?></small>
					</p>
					<p>
						<label for="oh-coupon-expires"><?php esc_html_e( 'Vence el', 'orderhub' ); ?></label>
						<input type="date" id="oh-coupon-expires" name="oh_coupon_expires" value="<?php echo esc_attr( $val_expires ); ?>" />
						<small class="oh-muted"><?php esc_html_e( 'Vacío = no caduca.', 'orderhub' ); ?></small>
					</p>
				</div>
				<div>
					<p>
						<label for="oh-coupon-usage-limit"><?php esc_html_e( 'Límite de usos', 'orderhub' ); ?></label>
						<input type="number" id="oh-coupon-usage-limit" name="oh_coupon_usage_limit" value="<?php echo esc_attr( (string) $val_limit ); ?>" min="0" step="1" />
						<small class="oh-muted"><?php esc_html_e( '0 = ilimitado.', 'orderhub' ); ?></small>
					</p>
					<p>
						<label for="oh-coupon-usage-per-user"><?php esc_html_e( 'Límite de usos por cliente', 'orderhub' ); ?></label>
						<input type="number" id="oh-coupon-usage-per-user" name="oh_coupon_usage_per_user" value="<?php echo esc_attr( (string) $val_limit_user ); ?>" min="0" step="1" />
						<small class="oh-muted"><?php esc_html_e( '0 = ilimitado.', 'orderhub' ); ?></small>
					</p>
					<p>
						<label for="oh-coupon-min-amount"><?php esc_html_e( 'Compra mínima', 'orderhub' ); ?></label>
						<input type="number" id="oh-coupon-min-amount" name="oh_coupon_min_amount" value="<?php echo esc_attr( $val_min > 0 ? (string) $val_min : '' ); ?>" min="0" step="0.01" />
					</p>
					<p>
						<label for="oh-coupon-max-amount"><?php esc_html_e( 'Compra máxima', 'orderhub' ); ?></label>
						<input type="number" id="oh-coupon-max-amount" name="oh_coupon_max_amount" value="<?php echo esc_attr( $val_max > 0 ? (string) $val_max : '' ); ?>" min="0" step="0.01" />
					</p>
					<p>
						<label for="oh-coupon-emails"><?php esc_html_e( 'Solo para estos correos', 'orderhub' ); ?></label>
						<input type="text" id="oh-coupon-emails" name="oh_coupon_emails" value="<?php echo esc_attr( $val_emails ); ?>"
							placeholder="<?php esc_attr_e( 'cliente@correo.com, otro@correo.com', 'orderhub' ); ?>" />
						<small class="oh-muted"><?php esc_html_e( 'Vacío = cualquiera puede usarlo.', 'orderhub' ); ?></small>
					</p>
					<p>
						<label>
							<input type="hidden" name="oh_coupon_enabled" value="0" />
							<input type="checkbox" name="oh_coupon_enabled" value="1" <?php checked( $val_enabled ); ?> />
							<strong><?php esc_html_e( 'Código activo', 'orderhub' ); ?></strong>
						</label>
						<small class="oh-muted"><?php esc_html_e( 'Desmarcado, el código no se puede usar en el checkout.', 'orderhub' ); ?></small>
					</p>
					<p>
						<label>
							<input type="checkbox" name="oh_coupon_individual_use" value="1" <?php checked( $val_individual ); ?> />
							<?php esc_html_e( 'No combinable con otros cupones', 'orderhub' ); ?>
						</label>
					</p>
					<p>
						<label>
							<input type="checkbox" name="oh_coupon_free_shipping" value="1" <?php checked( $val_free_ship ); ?> />
							<?php esc_html_e( 'Envío gratis', 'orderhub' ); ?>
						</label>
					</p>
					<p>
						<label>
							<input type="checkbox" name="oh_coupon_exclude_sale" value="1" <?php checked( $val_excl_sale ); ?> />
							<?php esc_html_e( 'No aplicar a productos en oferta', 'orderhub' ); ?>
						</label>
					</p>
				</div>
			</div>

			<?php if ( ! empty( $product_choices ) ) : ?>
				<h4><?php esc_html_e( 'Productos', 'orderhub' ); ?></h4>
				<p class="oh-muted">
					<?php esc_html_e( 'Por defecto el código aplica a todo el catálogo. Al excluir un producto se excluyen también sus variaciones.', 'orderhub' ); ?>
				</p>

				<div class="oh-picker-block">
					<div class="oh-picker-mode">
						<label>
							<input type="radio" name="oh_product_mode" value="exclude" <?php checked( 'include' !== $val_product_mode ); ?> />
							<?php esc_html_e( 'Excluir estos productos', 'orderhub' ); ?>
						</label>
						<label>
							<input type="radio" name="oh_product_mode" value="include" <?php checked( 'include' === $val_product_mode ); ?> />
							<?php esc_html_e( 'Solo aplica a estos productos', 'orderhub' ); ?>
						</label>
					</div>
					<label for="oh-coupon-product-search"><?php esc_html_e( 'Buscar producto', 'orderhub' ); ?></label>
					<input type="search" id="oh-coupon-product-search" class="oh-picker-search" placeholder="<?php esc_attr_e( 'Nombre o SKU…', 'orderhub' ); ?>" />
					<div class="oh-picker" id="oh-coupon-product-picker" data-picker="products">
						<p class="oh-picker-empty"><?php esc_html_e( 'Escribe para filtrar…', 'orderhub' ); ?></p>
						<?php foreach ( $product_choices as $p_id => $p_label ) : ?>
							<label class="oh-picker-item" data-search="<?php echo esc_attr( strtolower( $p_label ) ); ?>">
								<input type="checkbox" name="oh_product_pick[]" value="<?php echo esc_attr( (string) $p_id ); ?>" <?php checked( in_array( (int) $p_id, $sel_products_pick, true ) ); ?> />
								<span><?php echo esc_html( $p_label ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $cat_choices ) ) : ?>
				<h4><?php esc_html_e( 'Categorías', 'orderhub' ); ?></h4>
				<div class="oh-picker-block">
					<div class="oh-picker-mode">
						<label>
							<input type="radio" name="oh_category_mode" value="exclude" <?php checked( 'include' !== $val_category_mode ); ?> />
							<?php esc_html_e( 'Excluir estas categorías', 'orderhub' ); ?>
						</label>
						<label>
							<input type="radio" name="oh_category_mode" value="include" <?php checked( 'include' === $val_category_mode ); ?> />
							<?php esc_html_e( 'Solo aplica a estas categorías', 'orderhub' ); ?>
						</label>
					</div>
					<div class="oh-picker" data-picker="categories">
						<?php foreach ( $cat_choices as $c_id => $c_label ) : ?>
							<label class="oh-picker-item" data-search="<?php echo esc_attr( strtolower( $c_label ) ); ?>">
								<input type="checkbox" name="oh_category_pick[]" value="<?php echo esc_attr( (string) $c_id ); ?>" <?php checked( in_array( (int) $c_id, $sel_categories_pick, true ) ); ?> />
								<span><?php echo esc_html( $c_label ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $vendor_choices ) ) : ?>
				<h4><?php esc_html_e( 'Proveedores / marcas', 'orderhub' ); ?></h4>
				<p class="oh-muted">
					<?php
					printf(
						/* translators: %s: nombre de la taxonomía */
						esc_html__( 'Códigos excluidos: %s.', 'orderhub' ),
						esc_html( $vendor_taxonomy )
					);
					?>
				</p>
				<div class="oh-picker" data-picker="vendors">
					<?php foreach ( $vendor_choices as $v_id => $v_label ) : ?>
						<label class="oh-picker-item" data-search="<?php echo esc_attr( strtolower( $v_label ) ); ?>">
							<input type="checkbox" name="oh_coupon_excluded_vendors[]" value="<?php echo esc_attr( (string) $v_id ); ?>" <?php checked( in_array( (int) $v_id, $sel_vendors, true ) ); ?> />
							<span><?php echo esc_html( $v_label ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<p style="margin:16px 0 0;">
				<button type="submit" class="oh-btn oh-btn-primary">
					<?php echo $editing ? esc_html__( 'Guardar cambios', 'orderhub' ) : esc_html__( 'Crear código', 'orderhub' ); ?>
				</button>
				<?php if ( $editing ) : ?>
					<a href="<?php echo esc_url( OrderHub_Coupons::section_url() ); ?>" class="oh-btn oh-btn-ghost"><?php esc_html_e( 'Cancelar edición', 'orderhub' ); ?></a>
				<?php endif; ?>
			</p>
		</form>
	</div>
<?php elseif ( $can_edit_coupons === false ) : ?>
	<p class="oh-muted"><?php esc_html_e( 'No tienes permiso para gestionar los códigos de descuento.', 'orderhub' ); ?></p>
<?php endif; ?>

<?php if ( empty( $coupons ) ) : ?>
	<div class="oh-notice"><?php esc_html_e( 'Todavía no hay códigos de descuento.', 'orderhub' ); ?></div>
<?php else : ?>
	<div class="oh-table-wrap">
		<table class="oh-table oh-coupons-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Código', 'orderhub' ); ?></th>
					<th><?php esc_html_e( 'Descuento', 'orderhub' ); ?></th>
					<th><?php esc_html_e( 'Usos', 'orderhub' ); ?></th>
					<th><?php esc_html_e( 'Vence', 'orderhub' ); ?></th>
					<th><?php esc_html_e( 'Estado', 'orderhub' ); ?></th>
					<?php if ( $can_edit_coupons ) : ?>
						<th><?php esc_html_e( 'Acciones', 'orderhub' ); ?></th>
					<?php endif; ?>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $coupons as $coupon ) : ?>
					<?php
					$limit   = (int) $coupon->get_usage_limit();
					$used    = (int) $coupon->get_usage_count();
					$expires = OrderHub_Coupons::expires_label( $coupon );
					?>
					<tr>
						<td data-label="<?php esc_attr_e( 'Código', 'orderhub' ); ?>">
							<strong><?php echo esc_html( strtoupper( $coupon->get_code() ) ); ?></strong>
							<?php if ( $coupon->get_description() ) : ?>
								<br /><small class="oh-muted"><?php echo esc_html( $coupon->get_description() ); ?></small>
							<?php endif; ?>
						</td>
						<td data-label="<?php esc_attr_e( 'Descuento', 'orderhub' ); ?>" class="oh-num"><?php echo esc_html( OrderHub_Coupons::discount_label( $coupon ) ); ?></td>
						<td data-label="<?php esc_attr_e( 'Usos', 'orderhub' ); ?>" class="oh-num">
							<?php echo esc_html( $used . ( $limit > 0 ? ' / ' . $limit : '' ) ); ?>
						</td>
						<td data-label="<?php esc_attr_e( 'Vence', 'orderhub' ); ?>"><?php echo '' !== $expires ? esc_html( $expires ) : '—'; ?></td>
						<td data-label="<?php esc_attr_e( 'Estado', 'orderhub' ); ?>">
							<span class="oh-badge <?php echo esc_attr( OrderHub_Coupons::status_class( $coupon ) ); ?>">
								<?php echo esc_html( OrderHub_Coupons::status_label( $coupon ) ); ?>
							</span>
						</td>
						<?php if ( $can_edit_coupons ) : ?>
							<td data-label="<?php esc_attr_e( 'Acciones', 'orderhub' ); ?>">
								<div class="oh-coupon-actions">
									<a href="<?php echo esc_url( OrderHub_Coupons::section_url( array( 'coupon_id' => $coupon->get_id() ) ) ); ?>" class="oh-btn oh-btn-mini">
										<?php esc_html_e( 'Editar', 'orderhub' ); ?>
									</a>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
										<input type="hidden" name="action" value="<?php echo esc_attr( OrderHub_Coupons::ACTION_TOGGLE ); ?>" />
										<input type="hidden" name="coupon_id" value="<?php echo esc_attr( (string) $coupon->get_id() ); ?>" />
										<input type="hidden" name="oh_enable" value="<?php echo 'publish' === $coupon->get_status() ? '0' : '1'; ?>" />
										<?php wp_nonce_field( OrderHub_Coupons::NONCE, 'orderhub_nonce' ); ?>
										<button type="submit" class="oh-btn oh-btn-secondary oh-btn-mini">
											<?php echo 'publish' === $coupon->get_status() ? esc_html__( 'Desactivar', 'orderhub' ) : esc_html__( 'Activar', 'orderhub' ); ?>
										</button>
									</form>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
										onsubmit="return confirm('<?php echo esc_js( __( '¿Borrar este código de descuento?', 'orderhub' ) ); ?>');">
										<input type="hidden" name="action" value="<?php echo esc_attr( OrderHub_Coupons::ACTION_DELETE ); ?>" />
										<input type="hidden" name="coupon_id" value="<?php echo esc_attr( (string) $coupon->get_id() ); ?>" />
										<?php wp_nonce_field( OrderHub_Coupons::NONCE, 'orderhub_nonce' ); ?>
										<button type="submit" class="oh-btn oh-btn-ghost oh-btn-mini"><?php esc_html_e( 'Borrar', 'orderhub' ); ?></button>
									</form>
								</div>
							</td>
						<?php endif; ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<p class="oh-muted"><?php printf( esc_html__( '%d código(s) de descuento.', 'orderhub' ), count( $coupons ) ); ?></p>
<?php endif; ?>

<script>
( function () {
	var input = document.getElementById( 'oh-coupon-product-search' );
	var picker = document.getElementById( 'oh-coupon-product-picker' );
	if ( ! input || ! picker ) {
		return;
	}
	// El buscador solo filtra la lista de productos: las categorías y los
	// proveedores se muestran siempre.
	var items = picker.querySelectorAll( '.oh-picker-item' );
	var empty = picker.querySelector( '.oh-picker-empty' );

	function apply() {
		var term = input.value.trim().toLowerCase();
		var shown = 0;
		items.forEach( function ( item ) {
			var match = '' === term || ( item.getAttribute( 'data-search' ) || '' ).indexOf( term ) !== -1;
			item.style.display = match ? '' : 'none';
			if ( match ) {
				shown++;
			}
		} );
		if ( empty ) {
			empty.style.display = shown ? 'none' : '';
		}
	}

	input.addEventListener( 'input', apply );
} )();
</script>
