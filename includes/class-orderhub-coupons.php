<?php
/**
 * Códigos de descuento (cupones) de WooCommerce dentro del panel de OrderHub.
 *
 * La tienda usa el checkout de Elementor Pro, donde el cliente escribe el
 * código en "Finalizar compra". Ese campo pide un cupón de WooCommerce, y
 * WooCommerce solo aplica los cupones que están PUBLICADOS. Por eso este
 * módulo trabaja sobre los cupones nativos (post_type = shop_coupon) y por eso
 * "activar/desactivar" se traduce en publicar/despublicar el cupón.
 *
 * Reglas:
 *  - Ver la sección: capacidad OrderHub_Roles::ACCESS (todos los roles).
 *  - Crear/editar/borrar: capacidad 'orderhub_manage_coupons'
 *    (administradores + rol Vendedor por defecto).
 *
 * Antes de mostrar la sección se comprueba que WooCommerce tenga los cupones
 * activados (woocommerce_enable_coupons). Si están desactivados, el cliente
 * no ve el campo de código en el checkout, así que se avisa y se ofrece un
 * botón para activarlos: sin eso, el código "no funciona al momento de pagar".
 *
 * No crea tablas propias: usa los cupones nativos de WooCommerce, de modo que
 * el código funciona igual en el checkout, en el carrito y en el pedido.
 */

defined( 'ABSPATH' ) || exit;

class OrderHub_Coupons {

	const SECTION_SLUG   = 'descuentos';
	const CAP_EDIT      = 'orderhub_manage_coupons';
	const ACTION_SAVE   = 'orderhub_coupon_save';
	const ACTION_DELETE = 'orderhub_coupon_delete';
	const ACTION_TOGGLE = 'orderhub_coupon_toggle';
	const ACTION_ENABLE = 'orderhub_coupons_enable';
	const NONCE         = 'orderhub_coupons';
	const META_VENDORS  = '_orderhub_excluded_vendors';

	/** Tipos de descuento de WooCommerce (traducidos). */
	public static function discount_types() {
		return array(
			'percent'       => __( 'Porcentaje', 'orderhub' ),
			'fixed_cart'    => __( 'Monto fijo en el carrito', 'orderhub' ),
			'fixed_product' => __( 'Monto fijo por producto', 'orderhub' ),
		);
	}

	public static function register() {
		add_action( 'admin_post_' . self::ACTION_SAVE, array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_' . self::ACTION_DELETE, array( __CLASS__, 'handle_delete' ) );
		add_action( 'admin_post_' . self::ACTION_TOGGLE, array( __CLASS__, 'handle_toggle' ) );
		add_action( 'admin_post_' . self::ACTION_ENABLE, array( __CLASS__, 'handle_enable' ) );
		add_action( 'init', array( __CLASS__, 'ensure_capabilities' ), 20 );
		// Exclusión por proveedor/marca al validar el cupón en el carrito.
		add_filter( 'woocommerce_coupon_is_valid_for_product', array( __CLASS__, 'filter_coupon_valid_for_product' ), 10, 4 );
	}

	/* ------------------------------------------------------------------ */
	/* Permisos                                                            */
	/* ------------------------------------------------------------------ */

	/**
	 * Migración idempotente: concede la capacidad a administradores y Vendedor
	 * (para instalaciones ya activadas que no la tengan).
	 */
	public static function ensure_capabilities() {
		$roles = array( 'administrator', OrderHub_Roles::ROLE_VENDEDOR );
		foreach ( $roles as $slug ) {
			$role = get_role( $slug );
			if ( $role && ! $role->has_cap( self::CAP_EDIT ) ) {
				$role->add_cap( self::CAP_EDIT );
			}
		}
	}

	/** Puede crear, editar y borrar códigos. */
	public static function can_edit() {
		return OrderHub_Plugin::can( self::CAP_EDIT );
	}

	/** Puede ver la sección. */
	public static function can_view() {
		return OrderHub_Plugin::can( OrderHub_Roles::ACCESS );
	}

	/* ------------------------------------------------------------------ */
	/* Estado de los cupones en WooCommerce                                 */
	/* ------------------------------------------------------------------ */

	/**
	 * ¿WooCommerce tiene los cupones activados?
	 * Si no, el checkout no muestra el campo de código y nada se descuenta.
	 */
	public static function coupons_enabled() {
		return 'yes' === get_option( 'woocommerce_enable_coupons' );
	}

	/** Activa los cupones de WooCommerce (necesario para que el código funcione). */
	public static function enable_coupons() {
		update_option( 'woocommerce_enable_coupons', 'yes' );
	}

	/* ------------------------------------------------------------------ */
	/* Consulta de cupones                                                  */
	/* ------------------------------------------------------------------ */

	/**
	 * Todos los cupones de la tienda (publicados y despublicados).
	 *
	 * @return WC_Coupon[]
	 */
	public static function get_coupons() {
		$ids = get_posts(
			array(
				'post_type'      => 'shop_coupon',
				'post_status'    => array( 'publish', 'draft', 'private', 'pending', 'trash' ),
				'posts_per_page' => -1,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'fields'         => 'ids',
			)
		);

		$out = array();
		foreach ( $ids as $id ) {
			$coupon = new WC_Coupon( (int) $id );
			if ( $coupon->get_id() ) {
				$out[] = $coupon;
			}
		}
		return $out;
	}

	/**
	 * Cupón por ID (o null).
	 */
	public static function get_coupon( $id ) {
		$id = absint( $id );
		if ( ! $id || 'shop_coupon' !== get_post_type( $id ) ) {
			return null;
		}
		$coupon = new WC_Coupon( $id );
		return $coupon->get_id() ? $coupon : null;
	}

	/**
	 * Cupón por código (sin distinguir mayúsculas), o null.
	 *
	 * WooCommerce solo busca códigos publicados, así que aquí se mira también
	 * en los desactivados: si no, al editar un código desactivado se crearía
	 * otro en vez de modificarlo.
	 */
	public static function get_coupon_by_code( $code ) {
		$code = trim( (string) $code );
		if ( '' === $code ) {
			return null;
		}
		if ( function_exists( 'wc_sanitize_coupon_code' ) ) {
			$code = wc_sanitize_coupon_code( $code );
		}

		$id = function_exists( 'wc_get_coupon_id_by_code' ) ? wc_get_coupon_id_by_code( $code ) : 0;
		if ( ! $id ) {
			global $wpdb;
			$id = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT ID FROM {$wpdb->posts} WHERE LOWER(post_title) = LOWER(%s) AND post_type = 'shop_coupon' LIMIT 1",
					$code
				)
			);
			$id = absint( $id );
		}

		return $id ? self::get_coupon( $id ) : null;
	}

	/* ------------------------------------------------------------------ */
	/* Utilidades para la vista                                             */
	/* ------------------------------------------------------------------ */

	/**
	 * Texto del descuento: "10%" o "S/ 15.00".
	 */
	public static function discount_label( $coupon ) {
		if ( ! $coupon instanceof WC_Coupon ) {
			return '';
		}
		$type   = $coupon->get_discount_type();
		$amount = (float) $coupon->get_amount();

		if ( 'percent' === $type ) {
			return rtrim( rtrim( number_format( $amount, 2, '.', '' ), '0' ), '.' ) . '%';
		}

		$currency = get_woocommerce_currency();
		return html_entity_decode( wp_strip_all_tags( wc_price( $amount, array( 'currency' => $currency ) ) ), ENT_QUOTES );
	}

	/**
	 * Estado del cupón: Activo / Desactivado / Caducado / Agotado.
	 */
	public static function status_label( $coupon ) {
		if ( ! $coupon instanceof WC_Coupon ) {
			return '';
		}
		if ( 'publish' !== $coupon->get_status() ) {
			return __( 'Desactivado', 'orderhub' );
		}
		if ( $coupon->get_date_expires() && $coupon->get_date_expires()->getTimestamp() < time() ) {
			return __( 'Caducado', 'orderhub' );
		}
		$limit = (int) $coupon->get_usage_limit();
		if ( $limit > 0 && (int) $coupon->get_usage_count() >= $limit ) {
			return __( 'Agotado', 'orderhub' );
		}
		return __( 'Activo', 'orderhub' );
	}

	/**
	 * Clase CSS del badge según el estado.
	 */
	public static function status_class( $coupon ) {
		$label = self::status_label( $coupon );
		if ( __( 'Activo', 'orderhub' ) === $label ) {
			return 'oh-stage-entregado';
		}
		if ( __( 'Desactivado', 'orderhub' ) === $label ) {
			return 'oh-stage-recibido';
		}
		return 'oh-stage-preparacion';
	}

	/**
	 * Fecha de vencimiento en formato legible (o "" si no caduca).
	 */
	public static function expires_label( $coupon ) {
		if ( ! $coupon instanceof WC_Coupon || ! $coupon->get_date_expires() ) {
			return '';
		}
		return $coupon->get_date_expires()->date_i18n( 'd/m/Y' );
	}

	/**
	 * Productos publicados (padres, sin variaciones) para los selectores.
	 *
	 * @return array id => "Nombre (SKU)"
	 */
	public static function get_product_choices() {
		$ids = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'fields'         => 'ids',
			)
		);

		$out = array();
		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			if ( ! $product ) {
				continue;
			}
			$name = $product->get_name();
			$sku  = trim( (string) $product->get_sku() );
			$out[ $id ] = '' !== $sku ? $name . ' (' . $sku . ')' : $name;
		}
		return $out;
	}

	/**
	 * Categorías de producto.
	 *
	 * @return array id => nombre
	 */
	public static function get_category_choices() {
		$out = array();
		if ( ! taxonomy_exists( 'product_cat' ) ) {
			return $out;
		}
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
			)
		);
		if ( is_wp_error( $terms ) ) {
			return $out;
		}
		foreach ( $terms as $term ) {
			$out[ $term->term_id ] = $term->name;
		}
		return $out;
	}

	/**
	 * Taxonomía de proveedores/marcas del sitio, si existe.
	 *
	 * WooCommerce no trae proveedores de serie, pero muchas tiendas usan una
	 * taxonomía propia. Se detecta y, si aparece, se puede excluir por ella.
	 *
	 * @return string|null
	 */
	public static function vendor_taxonomy() {
		$candidates = apply_filters(
			'orderhub_coupon_vendor_taxonomies',
			array( 'product_vendor', 'pwb-brand', 'product_brand', 'product_marca' )
		);
		foreach ( (array) $candidates as $taxonomy ) {
			if ( taxonomy_exists( $taxonomy ) ) {
				return $taxonomy;
			}
		}
		return null;
	}

	/**
	 * Proveedores/marcas del sitio (si hay taxonomía de proveedores).
	 *
	 * @return array id => nombre
	 */
	public static function get_vendor_choices() {
		$taxonomy = self::vendor_taxonomy();
		if ( ! $taxonomy ) {
			return array();
		}
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
			)
		);
		if ( is_wp_error( $terms ) ) {
			return array();
		}
		$out = array();
		foreach ( $terms as $term ) {
			$out[ $term->term_id ] = $term->name;
		}
		return $out;
	}

	/**
	 * Proveedores/marcas excluidos de un cupón (ids de término).
	 *
	 * @param WC_Coupon $coupon Cupón.
	 * @return int[]
	 */
	public static function get_vendor_exclusions( $coupon ) {
		if ( ! $coupon instanceof WC_Coupon ) {
			return array();
		}
		$raw = $coupon->get_meta( self::META_VENDORS );
		if ( is_string( $raw ) ) {
			$raw = array_filter( array_map( 'trim', explode( ',', $raw ) ) );
		}
		return self::absint_list( (array) $raw );
	}

	/**
	 * Guarda los proveedores/marcas excluidos de un cupón.
	 */
	public static function set_vendor_exclusions( $coupon, $ids ) {
		if ( ! $coupon instanceof WC_Coupon ) {
			return;
		}
		$ids = self::absint_list( $ids );
		if ( $ids ) {
			$coupon->update_meta_data( self::META_VENDORS, $ids );
		} else {
			$coupon->delete_meta_data( self::META_VENDORS );
		}
	}

	/**
	 * Impide que el cupón se aplique a los productos de un proveedor excluido.
	 *
	 * @param bool   $valid   Si el cupón es válido para el producto.
	 * @param object $product Producto del carrito.
	 * @param object $coupon  Cupón.
	 * @param array  $values  Datos del producto.
	 * @return bool
	 */
	public static function filter_coupon_valid_for_product( $valid, $product, $coupon, $values = array() ) {
		if ( ! $valid || ! $coupon instanceof WC_Coupon || ! $product instanceof WC_Product ) {
			return $valid;
		}
		$taxonomy = self::vendor_taxonomy();
		if ( ! $taxonomy ) {
			return $valid;
		}
		$excluded = self::get_vendor_exclusions( $coupon );
		if ( empty( $excluded ) ) {
			return $valid;
		}

		$ids = array( $product->get_id() );
		$parent = $product->get_parent_id();
		if ( $parent ) {
			$ids[] = $parent;
		}

		foreach ( $ids as $id ) {
			if ( has_term( $excluded, $taxonomy, $id ) ) {
				return false;
			}
		}
		return $valid;
	}

	/* ------------------------------------------------------------------ */
	/* Guardado                                                             */
	/* ------------------------------------------------------------------ */

	/**
	 * Crea o actualiza un cupón.
	 */
	public static function handle_save() {
		if ( ! self::can_edit() ) {
			wp_die( esc_html__( 'No tienes permiso para gestionar los códigos de descuento.', 'orderhub' ) );
		}
		check_admin_referer( self::NONCE, 'orderhub_nonce' );

		$coupon_id = isset( $_POST['coupon_id'] ) ? absint( wp_unslash( $_POST['coupon_id'] ) ) : 0;
		$code      = isset( $_POST['oh_coupon_code'] ) ? trim( (string) wp_unslash( $_POST['oh_coupon_code'] ) ) : '';
		$code      = function_exists( 'wc_sanitize_coupon_code' ) ? wc_sanitize_coupon_code( $code ) : sanitize_text_field( $code );

		if ( '' === $code ) {
			wp_safe_redirect( self::section_url( array( 'oh_msg' => 'missing_code' ) ) );
			exit;
		}

		$existing = self::get_coupon_by_code( $code );
		if ( $existing && (int) $existing->get_id() !== $coupon_id ) {
			// El código ya existe en otro cupón.
			wp_safe_redirect( self::section_url( array( 'oh_msg' => 'duplicate_code' ) ) );
			exit;
		}

		if ( $coupon_id ) {
			$coupon = self::get_coupon( $coupon_id );
			if ( ! $coupon ) {
				wp_safe_redirect( self::section_url( array( 'oh_msg' => 'not_found' ) ) );
				exit;
			}
		} else {
			$coupon = new WC_Coupon();
			$coupon->set_status( 'publish' );
		}

		$coupon->set_code( $code );

		$description = isset( $_POST['oh_coupon_description'] ) ? sanitize_text_field( wp_unslash( $_POST['oh_coupon_description'] ) ) : '';
		$coupon->set_description( $description );

		$type = isset( $_POST['oh_coupon_type'] ) ? sanitize_text_field( wp_unslash( $_POST['oh_coupon_type'] ) ) : 'percent';
		if ( ! isset( self::discount_types()[ $type ] ) ) {
			$type = 'percent';
		}
		$coupon->set_discount_type( $type );

		$amount = isset( $_POST['oh_coupon_amount'] ) ? wc_format_decimal( wp_unslash( $_POST['oh_coupon_amount'] ) ) : 0;
		$coupon->set_amount( max( 0, (float) $amount ) );

		// Fecha de vencimiento (opcional).
		$expires = isset( $_POST['oh_coupon_expires'] ) ? trim( (string) wp_unslash( $_POST['oh_coupon_expires'] ) ) : '';
		if ( '' === $expires ) {
			$coupon->set_date_expires( null );
		} else {
			$timestamp = strtotime( $expires . ' 23:59:59' );
			$coupon->set_date_expires( $timestamp ? $timestamp : null );
		}

		$coupon->set_usage_limit( max( 0, (int) ( isset( $_POST['oh_coupon_usage_limit'] ) ? wp_unslash( $_POST['oh_coupon_usage_limit'] ) : 0 ) ) );
		$coupon->set_usage_limit_per_user( max( 0, (int) ( isset( $_POST['oh_coupon_usage_per_user'] ) ? wp_unslash( $_POST['oh_coupon_usage_per_user'] ) : 0 ) ) );
		// Ojo: los setters de WooCommerce castean a bool, y 'no' es truthy en
		// PHP, así que hay que pasar booleanos de verdad.
		$coupon->set_individual_use( ! empty( $_POST['oh_coupon_individual_use'] ) );
		$coupon->set_free_shipping( ! empty( $_POST['oh_coupon_free_shipping'] ) );
		$coupon->set_exclude_sale_items( ! empty( $_POST['oh_coupon_exclude_sale'] ) );

		$min = isset( $_POST['oh_coupon_min_amount'] ) ? (float) wp_unslash( $_POST['oh_coupon_min_amount'] ) : 0;
		$max = isset( $_POST['oh_coupon_max_amount'] ) ? (float) wp_unslash( $_POST['oh_coupon_max_amount'] ) : 0;
		$coupon->set_minimum_amount( $min > 0 ? $min : '' );
		$coupon->set_maximum_amount( $max > 0 ? $max : '' );

		// Restricción por correo (opcional).
		$emails = isset( $_POST['oh_coupon_emails'] ) ? trim( (string) wp_unslash( $_POST['oh_coupon_emails'] ) ) : '';
		if ( '' !== $emails ) {
			$list = array();
			foreach ( preg_split( '/[\s,;]+/', $emails ) as $email ) {
				$email = sanitize_email( $email );
				if ( $email ) {
					$list[] = $email;
				}
			}
			$coupon->set_email_restrictions( $list ? $list : array() );
		} else {
			$coupon->set_email_restrictions( array() );
		}

		// Productos y categorías: una sola lista y un modo (incluir o excluir).
		$product_mode = isset( $_POST['oh_product_mode'] ) ? sanitize_key( wp_unslash( $_POST['oh_product_mode'] ) ) : 'exclude';
		$product_pick = self::absint_list( isset( $_POST['oh_product_pick'] ) ? $_POST['oh_product_pick'] : array() );
		if ( 'include' === $product_mode ) {
			$coupon->set_product_ids( $product_pick );
			$coupon->set_excluded_product_ids( array() );
		} else {
			$coupon->set_product_ids( array() );
			$coupon->set_excluded_product_ids( $product_pick );
		}

		$category_mode = isset( $_POST['oh_category_mode'] ) ? sanitize_key( wp_unslash( $_POST['oh_category_mode'] ) ) : 'exclude';
		$category_pick = self::absint_list( isset( $_POST['oh_category_pick'] ) ? $_POST['oh_category_pick'] : array() );
		if ( 'include' === $category_mode ) {
			$coupon->set_product_categories( $category_pick );
			$coupon->set_excluded_product_categories( array() );
		} else {
			$coupon->set_product_categories( array() );
			$coupon->set_excluded_product_categories( $category_pick );
		}

		// Proveedores/marcas excluidos: se guardan aparte y se aplican al
		// validar el cupón en el carrito (ver filter_coupon_valid_for_product).
		self::set_vendor_exclusions(
			$coupon,
			isset( $_POST['oh_coupon_excluded_vendors'] ) ? $_POST['oh_coupon_excluded_vendors'] : array()
		);

		// Estado: publicar = el cupón se puede usar en el checkout.
		$enabled = ! empty( $_POST['oh_coupon_enabled'] );
		$coupon->set_status( $enabled ? 'publish' : 'draft' );

		$coupon->save();

		wp_safe_redirect(
			self::section_url(
				array(
					'oh_msg'    => $coupon_id ? 'updated' : 'created',
					'coupon_id' => $coupon->get_id(),
				)
			)
		);
		exit;
	}

	/**
	 * Borra un cupón.
	 */
	public static function handle_delete() {
		if ( ! self::can_edit() ) {
			wp_die( esc_html__( 'No tienes permiso para gestionar los códigos de descuento.', 'orderhub' ) );
		}
		check_admin_referer( self::NONCE, 'orderhub_nonce' );

		$coupon_id = isset( $_POST['coupon_id'] ) ? absint( wp_unslash( $_POST['coupon_id'] ) ) : 0;
		$coupon    = self::get_coupon( $coupon_id );

		if ( $coupon ) {
			$coupon->delete( true );
			wp_safe_redirect( self::section_url( array( 'oh_msg' => 'deleted' ) ) );
		} else {
			wp_safe_redirect( self::section_url( array( 'oh_msg' => 'not_found' ) ) );
		}
		exit;
	}

	/**
	 * Activa o desactiva un cupón (publicar / despublicar).
	 */
	public static function handle_toggle() {
		if ( ! self::can_edit() ) {
			wp_die( esc_html__( 'No tienes permiso para gestionar los códigos de descuento.', 'orderhub' ) );
		}
		check_admin_referer( self::NONCE, 'orderhub_nonce' );

		$coupon_id = isset( $_POST['coupon_id'] ) ? absint( wp_unslash( $_POST['coupon_id'] ) ) : 0;
		$coupon    = self::get_coupon( $coupon_id );

		if ( $coupon ) {
			$enabled = ! empty( $_POST['oh_enable'] );
			$coupon->set_status( $enabled ? 'publish' : 'draft' );
			$coupon->save();
			wp_safe_redirect( self::section_url( array( 'oh_msg' => $enabled ? 'activated' : 'deactivated' ) ) );
		} else {
			wp_safe_redirect( self::section_url( array( 'oh_msg' => 'not_found' ) ) );
		}
		exit;
	}

	/**
	 * Activa los cupones de WooCommerce (si estaban desactivados, el checkout
	 * no muestra el campo de código y nada se descuenta al pagar).
	 */
	public static function handle_enable() {
		if ( ! self::can_edit() ) {
			wp_die( esc_html__( 'No tienes permiso para gestionar los códigos de descuento.', 'orderhub' ) );
		}
		check_admin_referer( self::NONCE, 'orderhub_nonce' );

		self::enable_coupons();

		wp_safe_redirect( self::section_url( array( 'oh_msg' => 'coupons_enabled' ) ) );
		exit;
	}

	/* ------------------------------------------------------------------ */
	/* Utilidades internas                                                  */
	/* ------------------------------------------------------------------ */

	/**
	 * Convierte una lista de IDs (POST) en enteros únicos.
	 */
	private static function absint_list( $values ) {
		$out = array();
		foreach ( (array) $values as $value ) {
			$id = absint( $value );
			if ( $id ) {
				$out[] = $id;
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * URL de la sección con parámetros extra.
	 */
	public static function section_url( $extra = array() ) {
		$base = OrderHub_Plugin::instance()->get_section_url( self::SECTION_SLUG );
		return $extra ? add_query_arg( $extra, $base ) : $base;
	}
}
