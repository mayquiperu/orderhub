<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// Opciones propias y de la version 1.0.
$page_id = (int) get_option( 'orderhub_page_id' );
delete_option( 'orderhub_page_id' );
delete_option( 'orderhub_per_page' );
delete_option( 'eureka_pp_page_id' );
delete_option( 'eureka_pp_per_page' );
delete_transient( 'orderhub_updater_latest' );

// Borrar la pagina del panel si existe.
if ( $page_id && get_post( $page_id ) ) {
	wp_delete_post( $page_id, true );
}

// Eliminar roles de OrderHub y el rol heredado de la 1.0.
require_once __DIR__ . '/includes/class-orderhub-roles.php';
OrderHub_Roles::remove();
remove_role( 'eureka_panel' );
