<?php
/**
 * Textos del checkout de Elementor Pro en español.
 *
 * La tienda arma la página "Finalizar compra" con el widget de checkout de
 * Elementor Pro. Ese widget traduce sus textos con el dominio 'elementor-pro'
 * (el plugin se llama "PRO Elements" y declara el dominio 'pro-elements'), y
 * su propio filtro de traducciones solo acepta 'woocommerce' y 'pro-elements'.
 *
 * Resultado: los textos que el usuario escribe en el editor de Elementor
 * ( "¿Tiene un cupón?", "Clic aqui para ingresar el cupón", "Crear una
 * cuenta"… ) NUNCA se aplican, y como no hay archivo de traducción para el
 * dominio 'elementor-pro' todo sale en inglés:
 *
 *     "Have a coupon? Click here to enter your coupon code"
 *
 * Aqui se corrige sin tocar Elementor: se leen los ajustes que el usuario ya
 * tiene guardados en el widget y se aplican con el filtro 'gettext'.
 *
 * - Si el ajuste existe y no está vacío, manda el ajuste del usuario
 *   (así sigue siendo editable desde Elementor).
 * - Si no hay ajuste, se usa la traducción por defecto de OrderHub.
 * - Si algún día existiera una traducción oficial del dominio 'elementor-pro',
 *   se respeta y no se pisa (se solo sustituye lo que sigue sin traducir).
 *
 * No se modifica ningún archivo de Elementor: todo vive en OrderHub.
 */

defined( 'ABSPATH' ) || exit;

class OrderHub_Checkout_Texts {

	/** Dominio con el que Elementor Pro traduce sus textos. */
	const DOMAIN = 'elementor-pro';

	/** Tipo de widget de checkout de Elementor Pro. */
	const WIDGET = 'woocommerce-checkout-page';

	/**
	 * Textos que el widget de checkout de Elementor Pro traduce con el
	 * dominio 'elementor-pro'.
	 *
	 * La clave es el texto en inglés (tal cual lo recibe gettext) y el valor
	 * es el nombre del ajuste del widget del que sale la traducción.
	 */
	const TEXTS = array(
		'Billing details'                              => 'billing_details_section_title',
		'Billing &amp; Shipping'                       => 'billing_details_section_title',
		'Ship to a different address?'                 => 'shipping_details_section_title',
		'Additional information'                       => 'additional_information_section_title',
		'Your order'                                   => 'order_summary_section_title',
		'Have a coupon?'                               => 'coupon_section_title_text',
		'Click here to enter your coupon code'         => 'coupon_section_title_link_text',
		'Returning customer?'                          => 'returning_customer_section_title',
		'Click here to login'                          => 'returning_customer_link_text',
		'Create an account?'                           => 'create_account_text',
	);

	/** Traducciones por defecto para los textos que no tienen ajuste. */
	const DEFAULTS = array(
		'Billing details'                              => 'Datos de facturación',
		'Billing &amp; Shipping'                       => 'Datos de facturación y envío',
		'Ship to a different address?'                 => '¿Enviar a otra dirección?',
		'Additional information'                       => 'Información adicional',
		'Your order'                                   => 'Tu pedido',
		'Have a coupon?'                               => '¿Tiene un cupón?',
		'Click here to enter your coupon code'         => 'Clic aquí para ingresar el cupón',
		'Returning customer?'                          => '¿Ya eres cliente?',
		'Click here to login'                          => 'Clic aquí para iniciar sesión',
		'Create an account?'                           => '¿Crear una cuenta?',
		'If you have a coupon code, please apply it below.' => 'Si tienes un código de cupón, aplícalo aquí.',
		'Coupon code'                                  => 'Código de cupón',
		'Apply'                                        => 'Aplicar',
	);

	/** @var array|null Ajustes del widget (se leen una vez por petición). */
	private static $widget_settings = null;

	/** @var bool|null ¿Se pudo leer el documento de Elementor? */
	private static $settings_loaded = false;

	public static function register() {
		add_filter( 'gettext', array( __CLASS__, 'translate' ), 10, 3 );
	}

	/**
	 * Sustituye los textos en inglés del checkout de Elementor Pro.
	 *
	 * @param string $translation Traducción actual.
	 * @param string $text        Texto original en inglés.
	 * @param string $domain      Dominio de traducción.
	 * @return string
	 */
	public static function translate( $translation, $text, $domain ) {
		if ( self::DOMAIN !== $domain ) {
			return $translation;
		}
		// Solo los textos que nos interesan (y con coste cero).
		if ( ! isset( self::DEFAULTS[ $text ] ) ) {
			return $translation;
		}

		// Este texto solo se imprime cuando Elementor Pro dibuja su campo de
		// cupón (no aparece en ningún ajuste del widget), así que avisa de que
		// la caja ya está puesta y no hay que duplicarla.
		// Ojo: 'Have a coupon?' no sirve, porque también se usa como valor
		// por defecto del control y se traduce aunque la caja no se dibuje.
		if ( 'If you have a coupon code, please apply it below.' === $text && class_exists( 'OrderHub_Checkout_Coupon' ) ) {
			OrderHub_Checkout_Coupon::mark_elementor_rendered();
		}

		// Si ya está traducido (archivo de traducción oficial u otro plugin),
		// se respeta tal cual.
		if ( $translation !== $text ) {
			return $translation;
		}

		$settings = self::get_widget_settings();

		// El ajuste del usuario en Elementor manda.
		if ( isset( self::TEXTS[ $text ] ) ) {
			$key = self::TEXTS[ $text ];
			if ( isset( $settings[ $key ] ) && '' !== trim( (string) $settings[ $key ] ) ) {
				return (string) $settings[ $key ];
			}
		}

		return self::DEFAULTS[ $text ];
	}

	/**
	 * Ajustes del widget de checkout de Elementor Pro en la página de checkout.
	 *
	 * @return array
	 */
	public static function get_widget_settings() {
		if ( self::$settings_loaded ) {
			return self::$widget_settings ? self::$widget_settings : array();
		}
		self::$settings_loaded = true;
		self::$widget_settings = array();

		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return array();
		}

		$post_id = self::get_checkout_post_id();
		if ( ! $post_id ) {
			return array();
		}

		$document = \Elementor\Plugin::$instance->documents->get( $post_id );
		if ( ! $document || ! method_exists( $document, 'get_elements_data' ) ) {
			return array();
		}

		$found = array();
		self::walk_elements( (array) $document->get_elements_data(), $found );

		self::$widget_settings = $found;
		return self::$widget_settings;
	}

	/**
	 * Busca el widget de checkout dentro de los elementos de Elementor.
	 *
	 * @param array $elements Elementos.
	 * @param array $found    Ajustes encontrados (se pasan por referencia).
	 */
	private static function walk_elements( $elements, &$found ) {
		foreach ( $elements as $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}
			if ( isset( $element['widgetType'] ) && self::WIDGET === $element['widgetType'] ) {
				$found = isset( $element['settings'] ) && is_array( $element['settings'] ) ? $element['settings'] : array();
			}
			if ( ! empty( $element['elements'] ) ) {
				self::walk_elements( (array) $element['elements'], $found );
			}
		}
	}

	/**
	 * ID de la página de checkout de WooCommerce.
	 *
	 * @return int
	 */
	private static function get_checkout_post_id() {
		if ( function_exists( 'wc_get_page_id' ) ) {
			$id = (int) wc_get_page_id( 'checkout' );
			if ( $id ) {
				return $id;
			}
		}
		return (int) get_option( 'woocommerce_checkout_page_id' );
	}
}
