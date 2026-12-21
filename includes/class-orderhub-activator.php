<?php
defined( 'ABSPATH' ) || exit;

class OrderHub_Activator {
	const PAGE_OPTION   = 'orderhub_page_id';
	const PER_PAGE_OPT  = 'orderhub_per_page';
	const LEGACY_PAGE   = 'eureka_pp_page_id';
	const LEGACY_PER    = 'eureka_pp_per_page';

	public static function activate() {
		OrderHub_Roles::add();
		OrderHub_Roles::migrate_legacy();
		self::migrate_options();
		self::create_page();

		if ( false === get_option( self::PER_PAGE_OPT, false ) ) {
			update_option( self::PER_PAGE_OPT, 25 );
		}

		// El checkout de Elementor guarda el HTML ya renderizado del widget:
		// si esa caché es vieja, seguiría sin verse el campo de cupón.
		if ( class_exists( 'OrderHub_Checkout_Coupon' ) ) {
			OrderHub_Checkout_Coupon::clear_elementor_cache();
			update_option( 'orderhub_elementor_cache_cleared_for', ORDERHUB_VERSION, false );
		}

		flush_rewrite_rules();
	}

	private static function migrate_options() {
		// Opciones de la version 1.0.
		$legacy_page = get_option( self::LEGACY_PAGE );
		if ( $legacy_page && ! get_option( self::PAGE_OPTION ) ) {
			update_option( self::PAGE_OPTION, (int) $legacy_page );
		}
		$legacy_per = get_option( self::LEGACY_PER );
		if ( $legacy_per && ! get_option( self::PER_PAGE_OPT ) ) {
			update_option( self::PER_PAGE_OPT, (int) $legacy_per );
		}
		delete_option( self::LEGACY_PAGE );
		delete_option( self::LEGACY_PER );
	}

	private static function create_page() {
		$page_id = (int) get_option( self::PAGE_OPTION );

		// Reusar la pagina creada por la 1.0 si existia.
		if ( ! $page_id ) {
			$legacy = get_page_by_path( 'panel-pedidos' );
			if ( $legacy ) {
				$page_id = (int) $legacy->ID;
			}
		}

		if ( $page_id && get_post( $page_id ) ) {
			// Asegurar que el shortcode es el actual.
			$post = get_post( $page_id );
			if ( $post && false === strpos( $post->post_content, '[orderhub]' ) ) {
				$content = str_replace( '[eureka_panel_pedidos]', '[orderhub]', $post->post_content );
				wp_update_post( array( 'ID' => $page_id, 'post_content' => $content ) );
			}
			update_option( self::PAGE_OPTION, $page_id );
			return;
		}

		$existing = get_page_by_path( 'orderhub' );
		if ( $existing ) {
			update_option( self::PAGE_OPTION, (int) $existing->ID );
			return;
		}

		$page_id = wp_insert_post(
			array(
				'post_title'   => 'OrderHub',
				'post_name'    => 'orderhub',
				'post_content' => '[orderhub]',
				'post_status'  => 'publish',
				'post_type'    => 'page',
				'post_author'  => get_current_user_id() ?: 1,
			)
		);

		if ( $page_id && ! is_wp_error( $page_id ) ) {
			update_option( self::PAGE_OPTION, $page_id );
		}
	}
}
