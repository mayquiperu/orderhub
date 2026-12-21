<?php
/**
 * Campo de código de descuento en la página de checkout.
 *
 * La tienda arma "Finalizar compra" con el widget de checkout de Elementor Pro.
 * Ese widget trae su propio campo de cupón, pero solo lo dibuja si su ajuste
 * 'coupon_section_display' está activo; cuando el ajuste está apagado (se
 * guarda como cadena vacía) el campo desaparece y el cliente no tiene cómo
 * escribir el código, aunque los cupones de WooCommerce estén habilitados.
 *
 * Aquí se dibuja un campo de cupón propio, en el mismo sitio donde Elementor
 * lo pondría (columna derecha, entre el resumen del pedido y los métodos de
 * pago), y solo si Elementor no lo está pintando, para no duplicarlo.
 *
 * El campo usa el endpoint oficial de WooCommerce (wc-ajax=apply_coupon), que
 * es el mismo que usa Elementor Pro, así que el descuento se aplica al total
 * antes de pagar y queda guardado en el pedido.
 *
 * Los textos salen en español (la tienda es en español) y se pueden cambiar con
 * los filtros 'orderhub_checkout_coupon_texts'.
 */

defined( 'ABSPATH' ) || exit;

class OrderHub_Checkout_Coupon {

	const HANDLE = 'orderhub-checkout-coupon';

	/**
	 * ¿El widget de Elementor Pro ya pintó su campo de cupón?
	 *
	 * Se detecta mirando si Elementor llegó a imprimir su propio texto
	 * ("Have a coupon?"). Es más fiable que leer el ajuste del widget,
	 * porque Elementor 4.x sirve el HTML del widget desde su caché y puede
	 * no coincidir con el ajuste guardado.
	 *
	 * @var bool
	 */
	private static $elementor_rendered = false;

	public static function register() {
		add_action( 'woocommerce_checkout_order_review', array( __CLASS__, 'maybe_render' ), 16 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_clear_elementor_cache' ) );
	}

	/**
	 * Elementor 4.x guarda en '_elementor_element_cache' el HTML ya renderizado
	 * del widget de checkout. Si esa caché es vieja, sigue sirviendo el HTML
	 * anterior (sin campo de cupón) aunque el plugin esté actualizado.
	 *
	 * Al cambiar la versión de OrderHub se limpia esa caché una sola vez, para
	 * que el arreglo se vea de inmediato al subir el plugin a producción.
	 */
	public static function maybe_clear_elementor_cache() {
		$stored = get_option( 'orderhub_elementor_cache_cleared_for' );
		if ( $stored === ORDERHUB_VERSION ) {
			return;
		}
		update_option( 'orderhub_elementor_cache_cleared_for', ORDERHUB_VERSION, false );
		self::clear_elementor_cache();
	}

	/**
	 * Limpia la caché de render de Elementor en la página de checkout.
	 */
	public static function clear_elementor_cache() {
		if ( ! function_exists( 'wc_get_page_id' ) ) {
			return;
		}
		$page_id = (int) wc_get_page_id( 'checkout' );
		if ( ! $page_id ) {
			return;
		}
		delete_post_meta( $page_id, '_elementor_element_cache' );
		wp_cache_delete( $page_id, 'post_meta' );
	}

	/**
	 * Marca que Elementor Pro ya pintó su campo de cupón.
	 */
	public static function mark_elementor_rendered() {
		self::$elementor_rendered = true;
	}

	/**
	 * ¿Elementor Pro imprimió su campo de cupón?
	 */
	public static function elementor_rendered_coupon() {
		return self::$elementor_rendered;
	}

	/**
	 * Textos del campo de cupón.
	 *
	 * @return array
	 */
	public static function texts() {
		$texts = array(
			'title'       => __( '¿Tiene un cupón?', 'orderhub' ),
			'link'        => __( 'Clic aquí para ingresar el cupón', 'orderhub' ),
			'description' => __( 'Si tienes un código de cupón, aplícalo aquí.', 'orderhub' ),
			'placeholder' => __( 'Código de cupón', 'orderhub' ),
			'button'      => __( 'Aplicar', 'orderhub' ),
			'error'       => __( 'No se pudo aplicar el código de cupón.', 'orderhub' ),
		);

		return apply_filters( 'orderhub_checkout_coupon_texts', $texts );
	}

	/**
	 * Carga el script solo en el checkout.
	 */
	public static function enqueue() {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
			return;
		}
		if ( ! function_exists( 'is_order_received_page' ) || ! is_order_received_page() ) {
			wp_enqueue_script( self::HANDLE, ORDERHUB_URL . 'assets/js/checkout-coupon.js', array( 'jquery', 'wc-checkout' ), ORDERHUB_VERSION, true );
		}
	}

	/**
	 * ¿El widget de Elementor Pro ya pinta su campo de cupón?
	 *
	 * Es la misma comprobación que hace Elementor Pro: el ajuste
	 * 'coupon_section_display' debe existir y no estar vacío.
	 */
	public static function elementor_renders_coupon() {
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return false;
		}
		$settings = OrderHub_Checkout_Texts::get_widget_settings();
		if ( empty( $settings ) ) {
			// No sabemos nada del widget: no duplicamos.
			return true;
		}
		if ( ! isset( $settings['coupon_section_display'] ) ) {
			// El ajuste no existe: Elementor usa su valor por defecto ("sí").
			return true;
		}
		return '' !== trim( (string) $settings['coupon_section_display'] );
	}

	/**
	 * Dibuja el campo de cupón si Elementor Pro no lo está pintando.
	 */
	public static function maybe_render() {
		if ( ! function_exists( 'wc_coupons_enabled' ) || ! wc_coupons_enabled() ) {
			return;
		}
		// Si Elementor ya pintó el suyo, no lo duplicamos.
		if ( self::elementor_rendered_coupon() ) {
			return;
		}

		$texts = self::texts();

		echo '<div class="e-coupon-box oh-coupon-box" id="oh-coupon-box">';
		echo '<p class="e-woocommerce-coupon-nudge e-checkout-secondary-title">';
		echo esc_html( $texts['title'] ) . ' ';
		echo '<a href="#" class="e-show-coupon-form oh-show-coupon-form" role="button" aria-expanded="false" aria-controls="oh-coupon-anchor">';
		echo esc_html( $texts['link'] );
		echo '</a></p>';

		echo '<div class="e-coupon-anchor oh-coupon-anchor" id="oh-coupon-anchor" style="display:none">';
		echo '<label class="e-coupon-anchor-description">' . esc_html( $texts['description'] ) . '</label>';
		echo '<div class="form-row">';
		echo '<input type="text" name="coupon_code" class="input-text" id="coupon_code" value="" autocomplete="off" placeholder="' . esc_attr( $texts['placeholder'] ) . '" />';
		echo '<button type="button" class="button oh-apply-coupon">' . esc_html( $texts['button'] ) . '</button>';
		echo '</div>';
		echo '<div class="clear"></div>';
		echo '</div>';
		echo '</div>';
	}
}
