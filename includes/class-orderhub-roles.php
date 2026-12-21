<?php
defined( 'ABSPATH' ) || exit;

/**
 * Roles y capacidades de OrderHub.
 *
 * Roles:
 *  - orderhub_vendedor : ve todo, cambia estado, agrega notas, exporta CSV.
 *  - orderhub_despacho : ve todo y cambia estado (no ve notas ni exporta).
 *  - orderhub_soporte  : ve todo y agrega notas (no cambia estado).
 */
class OrderHub_Roles {
	const ACCESS           = 'orderhub_access';
	const CHANGE_STATUS    = 'orderhub_change_status';
	const ADD_NOTES        = 'orderhub_add_notes';
	const EXPORT           = 'orderhub_export';
	const MANAGE_INVENTORY = 'orderhub_manage_inventory';
	const MANAGE_COUPONS   = 'orderhub_manage_coupons';

	const ROLE_VENDEDOR = 'orderhub_vendedor';
	const ROLE_DESPACHO = 'orderhub_despacho';
	const ROLE_SOPORTE  = 'orderhub_soporte';

	/** @var array Mapa de roles: rol => capacidades. */
	public static function all() {
		return array(
			self::ROLE_VENDEDOR => array(
				'order'         => 10,
				'display'       => __( 'Vendedor', 'orderhub' ),
				'capabilities'  => array(
					self::ACCESS          => true,
					self::CHANGE_STATUS   => true,
					self::ADD_NOTES       => true,
					self::EXPORT          => true,
					self::MANAGE_COUPONS  => true,
				),
			),
			self::ROLE_DESPACHO => array(
				'order'         => 20,
				'display'       => __( 'Despacho', 'orderhub' ),
				'capabilities'  => array(
					self::ACCESS           => true,
					self::CHANGE_STATUS    => true,
					self::MANAGE_INVENTORY => true,
				),
			),
			self::ROLE_SOPORTE => array(
				'order'         => 30,
				'display'       => __( 'Soporte', 'orderhub' ),
				'capabilities'  => array(
					self::ACCESS        => true,
					self::ADD_NOTES     => true,
				),
			),
		);
	}

	public static function add() {
		// El administrador siempre tiene todo.
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			foreach ( array( self::ACCESS, self::CHANGE_STATUS, self::ADD_NOTES, self::EXPORT, self::MANAGE_INVENTORY, self::MANAGE_COUPONS ) as $cap ) {
				if ( ! $admin->has_cap( $cap ) ) {
					$admin->add_cap( $cap );
				}
			}
		}

		foreach ( self::all() as $slug => $role ) {
			if ( ! get_role( $slug ) ) {
				add_role( $slug, $role['display'], array_merge( array( 'read' => true ), $role['capabilities'] ) );
			}
		}
	}

	public static function remove() {
		foreach ( array_keys( self::all() ) as $slug ) {
			remove_role( $slug );
		}
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			foreach ( array( self::ACCESS, self::CHANGE_STATUS, self::ADD_NOTES, self::EXPORT, self::MANAGE_INVENTORY, self::MANAGE_COUPONS ) as $cap ) {
				$admin->remove_cap( $cap );
			}
		}
	}

	public static function labels() {
		$labels = array();
		foreach ( self::all() as $slug => $role ) {
			$labels[ $slug ] = $role['display'];
		}
		return $labels;
	}

	public static function get_slug() {
		return self::ROLE_VENDEDOR;
	}

	/**
	 * Migracion desde la version 1.0 (rol eureka_panel).
	 */
	public static function migrate_legacy() {
		$legacy = get_role( 'eureka_panel' );
		if ( ! $legacy ) {
			return;
		}
		$users = get_users( array( 'role' => 'eureka_panel', 'fields' => 'ID' ) );
		foreach ( $users as $user_id ) {
			$user = new WP_User( $user_id );
			$user->set_role( self::ROLE_VENDEDOR );
		}
		remove_role( 'eureka_panel' );
	}
}
