<?php
/**
 * Sección "Usuarios" - OrderHub (solo administradores).
 * Variables: $panel_users, $role_labels, $panel_url.
 */

$permissions = array(
	OrderHub_Roles::ROLE_VENDEDOR => __( 'Ve todo, cambia etapas y estados, agrega notas y exporta CSV.', 'orderhub' ),
	OrderHub_Roles::ROLE_DESPACHO => __( 'Ve todo y cambia etapas y estados.', 'orderhub' ),
	OrderHub_Roles::ROLE_SOPORTE  => __( 'Ve todo y agrega notas internas.', 'orderhub' ),
);
$feria_labels = OrderHub_Plugin::feria_role_labels();
$has_feria    = ! empty( $feria_labels );
?>
<div class="oh-section-head">
	<h2><?php esc_html_e( 'Usuarios y roles', 'orderhub' ); ?></h2>
</div>

<?php if ( $has_feria ) : ?>
	<div class="oh-notice oh-success">
		<?php esc_html_e( 'OrderHub y Feria Escolar comparten la misma cuenta de WordPress: un solo usuario y una sola contraseña para entrar a los dos paneles.', 'orderhub' ); ?>
	</div>
<?php endif; ?>

<div class="oh-admin-grid">
	<section class="oh-card">
		<h3><?php esc_html_e( 'Crear usuario del panel', 'orderhub' ); ?></h3>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="oh-form">
			<input type="hidden" name="action" value="orderhub_panel" />
			<input type="hidden" name="orderhub_action" value="create_user" />
			<?php wp_nonce_field( 'orderhub_panel', '_wpnonce' ); ?>
			<p>
				<label for="oh-username"><?php esc_html_e( 'Usuario', 'orderhub' ); ?></label>
				<input type="text" name="oh_username" id="oh-username" required autocomplete="off" />
			</p>
			<p>
				<label for="oh-email"><?php esc_html_e( 'Email', 'orderhub' ); ?></label>
				<input type="email" name="oh_email" id="oh-email" required />
			</p>
			<p>
				<label for="oh-password"><?php esc_html_e( 'Contraseña', 'orderhub' ); ?></label>
				<input type="password" name="oh_password" id="oh-password" required autocomplete="new-password" />
			</p>
			<p>
				<label for="oh-role"><?php esc_html_e( 'Rol en OrderHub', 'orderhub' ); ?></label>
				<select name="oh_role" id="oh-role">
					<?php foreach ( $role_labels as $role_slug => $role_label ) : ?>
						<option value="<?php echo esc_attr( $role_slug ); ?>"><?php echo esc_html( $role_label ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<?php if ( $has_feria ) : ?>
				<p>
					<label>
						<input type="checkbox" name="oh_feria_access" value="1" checked />
						<?php esc_html_e( 'Dar acceso también a Feria Escolar', 'orderhub' ); ?>
					</label>
				</p>
				<p>
					<label for="oh-feria-role"><?php esc_html_e( 'Rol en Feria Escolar', 'orderhub' ); ?></label>
					<select name="oh_feria_role" id="oh-feria-role">
						<?php foreach ( $feria_labels as $role_slug => $role_label ) : ?>
							<option value="<?php echo esc_attr( $role_slug ); ?>" <?php selected( $role_slug, Feria_Roles::ROLE_OPERADOR ); ?>><?php echo esc_html( $role_label ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
			<?php endif; ?>
			<ul class="oh-role-help">
				<?php foreach ( $role_labels as $role_slug => $role_label ) : ?>
					<li><strong><?php echo esc_html( $role_label ); ?>:</strong> <?php echo esc_html( isset( $permissions[ $role_slug ] ) ? $permissions[ $role_slug ] : '' ); ?></li>
				<?php endforeach; ?>
			</ul>
			<?php if ( $has_feria ) : ?>
				<p class="oh-muted"><?php esc_html_e( 'Si el usuario o el email ya existen (por ejemplo, una cuenta creada desde Feria Escolar), se vincula esa misma cuenta y se mantiene su contraseña actual.', 'orderhub' ); ?></p>
			<?php endif; ?>
			<button type="submit" class="oh-btn oh-btn-primary"><?php esc_html_e( 'Crear usuario', 'orderhub' ); ?></button>
		</form>
	</section>

	<section class="oh-card">
		<h3><?php esc_html_e( 'Usuarios actuales', 'orderhub' ); ?></h3>
		<div class="oh-table-wrap">
			<table class="oh-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Usuario', 'orderhub' ); ?></th>
						<th><?php esc_html_e( 'Email', 'orderhub' ); ?></th>
						<th><?php esc_html_e( 'OrderHub', 'orderhub' ); ?></th>
						<?php if ( $has_feria ) : ?>
							<th><?php esc_html_e( 'Feria Escolar', 'orderhub' ); ?></th>
						<?php endif; ?>
						<th></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $panel_users ) ) : ?>
						<tr><td colspan="<?php echo $has_feria ? 5 : 4; ?>"><?php esc_html_e( 'No hay usuarios del panel todavía.', 'orderhub' ); ?></td></tr>
					<?php else : ?>
						<?php foreach ( $panel_users as $pu ) : ?>
							<?php
							$orderhub_names = array();
							foreach ( (array) $pu->roles as $r ) {
								if ( isset( $role_labels[ $r ] ) ) {
									$orderhub_names[] = $role_labels[ $r ];
								}
							}
							$feria_names = OrderHub_Plugin::user_feria_roles( $pu );
							?>
							<tr>
								<td data-label="<?php esc_attr_e( 'Usuario', 'orderhub' ); ?>"><?php echo esc_html( $pu->user_login ); ?></td>
								<td data-label="<?php esc_attr_e( 'Email', 'orderhub' ); ?>"><?php echo esc_html( $pu->user_email ); ?></td>
								<td data-label="<?php esc_attr_e( 'OrderHub', 'orderhub' ); ?>"><?php echo esc_html( implode( ', ', $orderhub_names ) ); ?></td>
								<?php if ( $has_feria ) : ?>
									<td data-label="<?php esc_attr_e( 'Feria Escolar', 'orderhub' ); ?>">
										<?php if ( ! empty( $feria_names ) ) : ?>
											<?php echo esc_html( implode( ', ', $feria_names ) ); ?>
											<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:6px;">
												<input type="hidden" name="action" value="orderhub_panel" />
												<input type="hidden" name="orderhub_action" value="revoke_feria" />
												<input type="hidden" name="oh_user_id" value="<?php echo esc_attr( $pu->ID ); ?>" />
												<?php wp_nonce_field( 'orderhub_panel', '_wpnonce' ); ?>
												<button type="submit" class="oh-btn oh-btn-mini oh-btn-danger" data-confirm="<?php esc_attr_e( '¿Quitar el acceso a Feria Escolar? La cuenta y su contraseña se mantienen.', 'orderhub' ); ?>">
													<?php esc_html_e( 'Quitar acceso', 'orderhub' ); ?>
												</button>
											</form>
										<?php else : ?>
											<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;gap:6px;flex-wrap:wrap;">
												<input type="hidden" name="action" value="orderhub_panel" />
												<input type="hidden" name="orderhub_action" value="grant_feria" />
												<input type="hidden" name="oh_user_id" value="<?php echo esc_attr( $pu->ID ); ?>" />
												<?php wp_nonce_field( 'orderhub_panel', '_wpnonce' ); ?>
												<select name="oh_feria_role" style="width:auto;">
													<?php foreach ( $feria_labels as $role_slug => $role_label ) : ?>
														<option value="<?php echo esc_attr( $role_slug ); ?>" <?php selected( $role_slug, Feria_Roles::ROLE_OPERADOR ); ?>><?php echo esc_html( $role_label ); ?></option>
													<?php endforeach; ?>
												</select>
												<button type="submit" class="oh-btn oh-btn-mini"><?php esc_html_e( 'Dar acceso', 'orderhub' ); ?></button>
											</form>
										<?php endif; ?>
									</td>
								<?php endif; ?>
								<td>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
										<input type="hidden" name="action" value="orderhub_panel" />
										<input type="hidden" name="orderhub_action" value="delete_user" />
										<input type="hidden" name="oh_user_id" value="<?php echo esc_attr( $pu->ID ); ?>" />
										<?php wp_nonce_field( 'orderhub_panel', '_wpnonce' ); ?>
										<button type="submit" class="oh-btn oh-btn-mini oh-btn-danger" data-confirm="<?php echo esc_attr( $has_feria && ! empty( $feria_names ) ? __( 'Esta cuenta también usa Feria Escolar. Solo se le quitará el acceso a OrderHub. ¿Continuar?', 'orderhub' ) : __( '¿Eliminar este usuario del panel?', 'orderhub' ) ); ?>">
											<?php echo esc_html( $has_feria && ! empty( $feria_names ) ? __( 'Quitar de OrderHub', 'orderhub' ) : __( 'Eliminar', 'orderhub' ) ); ?>
										</button>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<p class="oh-muted"><?php esc_html_e( 'Estos usuarios solo pueden entrar al panel: wp-admin les queda bloqueado.', 'orderhub' ); ?></p>
	</section>
</div>
