<?php
/**
 * Sección "Configuración" - OrderHub (solo administradores).
 * Variables: $panel_url, $pages, $repo.
 */

$current_page_id = (int) get_option( OrderHub_Plugin::PAGE_OPT );
$panel_url       = $panel_url ? $panel_url : home_url( '/' );
?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="oh-form" enctype="multipart/form-data">
	<input type="hidden" name="action" value="orderhub_panel" />
	<input type="hidden" name="orderhub_action" value="save_settings" />
	<?php wp_nonce_field( 'orderhub_panel', '_wpnonce' ); ?>

<section class="oh-card">
	<h3><?php esc_html_e( 'Notificaciones por correo (por etapa)', 'orderhub' ); ?></h3>
	<p class="oh-muted"><?php esc_html_e( 'Cada vez que un pedido cambia de etapa, OrderHub puede avisar al cliente por correo. Aquí configuras el logo, el pie y el mensaje de cada etapa. Puedes usar shortcodes (abajo).', 'orderhub' ); ?></p>

	<div class="oh-admin-grid">
		<div>
			<p>
				<label>
					<input type="hidden" name="oh_mail[enabled]" value="0" />
					<input type="checkbox" name="oh_mail[enabled]" value="1" <?php checked( ! empty( $mail_settings['enabled'] ) ); ?> />
					<strong><?php esc_html_e( 'Activar notificaciones por correo', 'orderhub' ); ?></strong>
				</label>
			</p>
			<p>
				<label for="oh-mail-wc"><?php esc_html_e( 'Correos de WooCommerce', 'orderhub' ); ?></label>
				<select id="oh-mail-wc" name="oh_mail[wc_override]">
					<option value="design" <?php selected( $mail_settings['wc_override'], 'design' ); ?>><?php esc_html_e( 'Forzar el diseño de OrderHub (recomendado)', 'orderhub' ); ?></option>
					<option value="only" <?php selected( $mail_settings['wc_override'], 'only' ); ?>><?php esc_html_e( 'Solo los correos de OrderHub (apaga los de WooCommerce)', 'orderhub' ); ?></option>
					<option value="no" <?php selected( $mail_settings['wc_override'], 'no' ); ?>><?php esc_html_e( 'Dejar WooCommerce como está', 'orderhub' ); ?></option>
				</select>
				<small class="oh-muted"><?php esc_html_e( 'WooCommerce envía sus propios correos al cliente (pedido en proceso, completado, etc.) con su propio diseño. Con «Forzar el diseño de OrderHub» esos correos salen con tu logo, tu pie y los textos configurados abajo. Con «Solo los correos de OrderHub» se apagan los de WooCommerce y solo recibes los tuyos por etapa.', 'orderhub' ); ?></small>
			</p>
			<p>
				<label for="oh-mail-from-name"><?php esc_html_e( 'Nombre del remitente', 'orderhub' ); ?></label>
				<input type="text" id="oh-mail-from-name" name="oh_mail[from_name]" value="<?php echo esc_attr( $mail_settings['from_name'] ); ?>" />
			</p>
			<p>
				<label for="oh-mail-from-email"><?php esc_html_e( 'Correo del remitente', 'orderhub' ); ?></label>
				<input type="email" id="oh-mail-from-email" name="oh_mail[from_email]" value="<?php echo esc_attr( $mail_settings['from_email'] ); ?>" />
			</p>
		</div>
		<div>
			<p>
				<label for="oh-mail-logo"><?php esc_html_e( 'Logo de la cabecera del correo', 'orderhub' ); ?></label>
				<input type="file" id="oh-mail-logo" name="oh_mail_logo" accept="image/png,image/jpeg,image/gif,image/webp,image/svg+xml" />
				<input type="hidden" name="oh_mail[logo_url]" value="<?php echo esc_attr( $mail_settings['logo_url'] ); ?>" />
			</p>
			<?php if ( ! empty( $mail_settings['logo_url'] ) ) : ?>
				<p>
					<img src="<?php echo esc_url( $mail_settings['logo_url'] ); ?>" alt="Logo" style="max-height:60px;height:auto;width:auto;border:1px solid #e5e7eb;padding:6px;background:#fff;border-radius:6px;" />
				</p>
				<p>
					<label><input type="checkbox" name="oh_mail_logo_remove" value="1" /> <?php esc_html_e( 'Quitar logo', 'orderhub' ); ?></label>
				</p>
			<?php endif; ?>
			<p class="oh-muted"><?php esc_html_e( 'Si no subes logo, se mostrará el nombre de la tienda.', 'orderhub' ); ?></p>
		</div>
	</div>

	<p>
		<label for="oh-mail-footer"><?php esc_html_e( 'Pie del correo (footer)', 'orderhub' ); ?></label>
		<textarea id="oh-mail-footer" name="oh_mail[footer]" rows="3" style="width:100%;"><?php echo esc_textarea( $mail_settings['footer'] ); ?></textarea>
	</p>
</section>

<section class="oh-card">
	<h3><?php esc_html_e( 'Mensaje por cada etapa', 'orderhub' ); ?></h3>
	<p class="oh-muted"><?php esc_html_e( 'Personaliza el asunto y el contenido para cada estado. El contenido admite texto y HTML básico.', 'orderhub' ); ?></p>

	<?php foreach ( OrderHub_Stages::all() as $slug => $stage ) :
		$mail = isset( $mail_settings['stages'][ $slug ] ) ? $mail_settings['stages'][ $slug ] : array();
		?>
		<div class="oh-mail-stage" style="border:1px solid #e5e7eb;border-radius:10px;padding:16px;margin:0 0 16px;background:#fcfcfd;">
			<h4 style="margin:0 0 10px;display:flex;align-items:center;gap:10px;">
				<span class="oh-badge oh-stage-<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $stage['label'] ); ?></span>
				<label style="font-weight:normal;font-size:13px;">
					<input type="hidden" name="oh_mail[stages][<?php echo esc_attr( $slug ); ?>][enabled]" value="0" />
					<input type="checkbox" name="oh_mail[stages][<?php echo esc_attr( $slug ); ?>][enabled]" value="1" <?php checked( ! empty( $mail['enabled'] ) ); ?> />
					<?php esc_html_e( 'Enviar correo en esta etapa', 'orderhub' ); ?>
				</label>
			</h4>
			<p>
				<label for="oh-mail-subject-<?php echo esc_attr( $slug ); ?>"><?php esc_html_e( 'Asunto', 'orderhub' ); ?></label>
				<input type="text" id="oh-mail-subject-<?php echo esc_attr( $slug ); ?>" name="oh_mail[stages][<?php echo esc_attr( $slug ); ?>][subject]" value="<?php echo esc_attr( isset( $mail['subject'] ) ? $mail['subject'] : '' ); ?>" style="width:100%;" />
			</p>
			<p>
				<label for="oh-mail-body-<?php echo esc_attr( $slug ); ?>"><?php esc_html_e( 'Contenido del correo', 'orderhub' ); ?></label>
				<textarea id="oh-mail-body-<?php echo esc_attr( $slug ); ?>" name="oh_mail[stages][<?php echo esc_attr( $slug ); ?>][body]" rows="7" style="width:100%;font-family:monospace;font-size:13px;"><?php echo esc_textarea( isset( $mail['body'] ) ? $mail['body'] : '' ); ?></textarea>
			</p>
		</div>
	<?php endforeach; ?>
</section>

<section class="oh-card">
	<h3><?php esc_html_e( 'Shortcodes disponibles', 'orderhub' ); ?></h3>
	<p class="oh-muted"><?php esc_html_e( 'Puedes usar estos códigos en el asunto, el contenido y el pie. Se reemplazan por los datos reales del pedido.', 'orderhub' ); ?></p>
	<div class="oh-table-wrap">
		<table class="oh-table">
			<thead><tr><th><?php esc_html_e( 'Shortcode', 'orderhub' ); ?></th><th><?php esc_html_e( 'Qué inserta', 'orderhub' ); ?></th></tr></thead>
			<tbody>
				<?php foreach ( $mail_shortcodes as $code => $desc ) : ?>
					<tr><td><code><?php echo esc_html( $code ); ?></code></td><td><?php echo esc_html( $desc ); ?></td></tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</section>

<p style="margin:16px 0;">
	<button type="submit" class="oh-btn oh-btn-primary"><?php esc_html_e( 'Guardar configuración y correos', 'orderhub' ); ?></button>
</p>
</form>

<section class="oh-card">
	<h3><?php esc_html_e( 'Cómo funcionan las etapas', 'orderhub' ); ?></h3>
	<ol class="oh-help-list">
		<li><strong><?php esc_html_e( 'Recibido', 'orderhub' ); ?>:</strong> <?php esc_html_e( 'es el estado inicial de todo pedido nuevo.', 'orderhub' ); ?></li>
		<li><strong><?php esc_html_e( 'En preparación', 'orderhub' ); ?>:</strong> <?php esc_html_e( 'el equipo ya está armando el pedido.', 'orderhub' ); ?></li>
		<li><strong><?php esc_html_e( 'En camino', 'orderhub' ); ?>:</strong> <?php esc_html_e( 'salió con el repartidor o la mensajería.', 'orderhub' ); ?></li>
		<li><strong><?php esc_html_e( 'Entregado', 'orderhub' ); ?>:</strong> <?php esc_html_e( 'llegó al cliente.', 'orderhub' ); ?></li>
	</ol>
	<p class="oh-muted"><?php esc_html_e( 'Se cambian manualmente desde el listado (selector por fila o acción masiva) y desde el detalle del pedido. Son independientes de los estados técnicos de WooCommerce.', 'orderhub' ); ?></p>
</section>
