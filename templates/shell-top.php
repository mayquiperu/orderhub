<?php
/**
 * Cabecera compartida del panel: marca, usuario, pestañas y avisos.
 * Variables: $section (slug activo), $notice (texto), $panel_url.
 */

$oh_instance = OrderHub_Plugin::instance();
$sections    = $oh_instance->get_sections();
?>
<div class="oh-wrap">
	<header class="oh-topbar">
		<div class="oh-brand">
			<img src="<?php echo esc_url( ORDERHUB_URL . 'assets/img/orderhub-logo.png' ); ?>" alt="OrderHub" class="oh-logo" />
		</div>
		<div class="oh-topbar-right">
			<span class="oh-user"><?php echo esc_html( wp_get_current_user()->display_name ); ?></span>
			<?php if ( class_exists( 'Feria_Panel' ) && current_user_can( 'feria_access' ) ) : ?>
				<a href="<?php echo esc_url( Feria_Panel::panel_url() ); ?>" class="oh-btn oh-btn-ghost"><?php esc_html_e( 'Ir a Feria Escolar', 'orderhub' ); ?></a>
			<?php endif; ?>
			<a href="<?php echo esc_url( wp_logout_url( $panel_url ) ); ?>" class="oh-btn oh-btn-ghost"><?php esc_html_e( 'Salir', 'orderhub' ); ?></a>
		</div>
	</header>

	<nav class="oh-tabs" aria-label="<?php esc_attr_e( 'Secciones del panel', 'orderhub' ); ?>">
		<?php foreach ( $sections as $slug => $data ) : ?>
			<?php if ( ! $oh_instance->can_section( $slug ) ) : ?>
				<?php continue; ?>
			<?php endif; ?>
			<a href="<?php echo esc_url( $oh_instance->get_section_url( $slug ) ); ?>"
				class="oh-tab<?php echo ( $slug === $section ) ? ' is-active' : ''; ?>"
				<?php echo ( $slug === $section ) ? 'aria-current="page"' : ''; ?>>
				<?php echo esc_html( $data['label'] ); ?>
			</a>
		<?php endforeach; ?>
	</nav>

	<?php if ( ! empty( $notice ) ) : ?>
		<div class="oh-notice <?php echo 'sin-permisos' === $section ? 'oh-error' : 'oh-success'; ?>"><?php echo esc_html( $notice ); ?></div>
	<?php endif; ?>
