<div class="oh-wrap oh-login-wrap">
	<div class="oh-card oh-login-card">
		<div class="oh-login-brand">
			<img src="<?php echo esc_url( ORDERHUB_URL . 'assets/img/orderhub-logo.png' ); ?>" alt="OrderHub" class="oh-logo" />
			<p class="oh-tagline"><?php esc_html_e( 'Gestión de pedidos para WooCommerce', 'orderhub' ); ?></p>
		</div>

		<?php
		$status = isset( $_GET['oh_login'] ) ? sanitize_text_field( wp_unslash( $_GET['oh_login'] ) ) : '';
		if ( 'error' === $status ) {
			echo '<div class="oh-notice oh-error">' . esc_html__( 'Usuario o contraseña incorrectos.', 'orderhub' ) . '</div>';
		} elseif ( 'forbidden' === $status ) {
			echo '<div class="oh-notice oh-error">' . esc_html__( 'Este usuario no tiene acceso al panel.', 'orderhub' ) . '</div>';
		}
		?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="oh-form">
			<input type="hidden" name="action" value="orderhub_login" />
			<?php wp_nonce_field( 'orderhub_login', 'orderhub_login_nonce' ); ?>
			<p>
				<label for="oh-log"><?php esc_html_e( 'Usuario', 'orderhub' ); ?></label>
				<input type="text" name="log" id="oh-log" required autocomplete="username" />
			</p>
			<p>
				<label for="oh-pwd"><?php esc_html_e( 'Contraseña', 'orderhub' ); ?></label>
				<input type="password" name="pwd" id="oh-pwd" required autocomplete="current-password" />
			</p>
			<p class="oh-remember">
				<label><input type="checkbox" name="rememberme" value="forever" /> <?php esc_html_e( 'Recordarme', 'orderhub' ); ?></label>
			</p>
			<p>
				<button type="submit" class="oh-btn oh-btn-primary oh-btn-block"><?php esc_html_e( 'Ingresar', 'orderhub' ); ?></button>
			</p>
		</form>

		<div class="oh-footer">
			<span>OrderHub v<?php echo esc_html( ORDERHUB_VERSION ); ?></span>
			<span class="oh-footer-by">by mayquiperu</span>
		</div>
	</div>
</div>
