<?php
defined( 'ABSPATH' ) || exit;

/**
 * Etapas logísticas propias de OrderHub.
 *
 * Son independientes de los estados de WooCommerce (pending, processing…):
 * permiten al equipo avanzar un pedido manualmente por su flujo de entrega.
 *
 *  recibido    → Recibido
 *  preparacion → En preparación
 *  camino      → En camino
 *  entregado   → Entregado
 */
class OrderHub_Stages {
	const META = '_orderhub_stage';

	/**
	 * Etapas ordenadas.
	 *
	 * @return array slug => [ label, icono ]
	 */
	public static function all() {
		return array(
			'recibido'    => array(
				'label' => __( 'Recibido', 'orderhub' ),
			),
			'preparacion' => array(
				'label' => __( 'En preparación', 'orderhub' ),
			),
			'camino'      => array(
				'label' => __( 'En camino', 'orderhub' ),
			),
			'entregado'   => array(
				'label' => __( 'Entregado', 'orderhub' ),
			),
		);
	}

	public static function slugs() {
		return array_keys( self::all() );
	}

	public static function labels() {
		$labels = array();
		foreach ( self::all() as $slug => $stage ) {
			$labels[ $slug ] = $stage['label'];
		}
		return $labels;
	}

	public static function label( $slug ) {
		$labels = self::labels();
		return isset( $labels[ $slug ] ) ? $labels[ $slug ] : __( 'Recibido', 'orderhub' );
	}

	/**
	 * Etapa de un pedido. Si nunca se asigno, se considera "Recibido".
	 */
	public static function get( $order ) {
		if ( ! $order ) {
			return 'recibido';
		}
		$stage = $order->get_meta( self::META, true );
		$stage = is_string( $stage ) ? $stage : '';
		return in_array( $stage, self::slugs(), true ) ? $stage : 'recibido';
	}

	public static function set( $order, $slug ) {
		if ( ! $order || ! in_array( $slug, self::slugs(), true ) ) {
			return false;
		}
		$order->update_meta_data( self::META, $slug );
		$order->save();
		return true;
	}

	/**
	 * Meta query para filtrar pedidos por etapa (los sin meta cuentan como "Recibido").
	 */
	public static function meta_query_for( $slug ) {
		if ( 'recibido' === $slug ) {
			return array(
				'relation' => 'OR',
				array(
					'key'     => self::META,
					'value'   => 'recibido',
					'compare' => '=',
				),
				array(
					'key'     => self::META,
					'compare' => 'NOT EXISTS',
				),
			);
		}
		return array(
			array(
				'key'   => self::META,
				'value' => $slug,
			),
		);
	}
}
