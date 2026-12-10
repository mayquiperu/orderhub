<?php
/**
 * Inventario: nueva seccion "Inventario" en OrderHub.
 *
 * Lista productos de WooCommerce (simples, variables y variaciones) con su
 * estado de stock y permite fijar si un producto tiene inventario y cuantos.
 *
 * Reglas:
 *  - Ver: capacidad OrderHub_Roles::ACCESS (todos los roles del panel).
 *  - Editar: capacidad 'orderhub_manage_inventory'
 *    (administradores + rol Despacho por defecto; nunca a todos).
 *  - Por defecto TODOS los productos quedan "con existencia" (stock_status
 *    = instock, sin control de stock, sin numero).
 *  - Si se pone un NUMERO (>= 0): se activa el control de stock
 *    (manage_stock = true), se fija stock_quantity = N y WooCommerce
 *    recalcula el estado de existencia (instock / outofstock / onbackorder
 *    segun 'woocommerce_notify_no_stock_amount' y backorders).
 *  - Si se deja el numero VACIO: se desactiva el control de stock, se limpia
 *    la cantidad y se vuelve a "con existencia" (instock).
 *
 * No crea tablas propias: usa los campos nativos de WooCommerce
 * (_manage_stock, _stock, _stock_status).
 */

defined( 'ABSPATH' ) || exit;

class OrderHub_Inventory {

	const ACTION        = 'orderhub_inventory';
	const ACTION_IMPORT = 'orderhub_inventory_import';
	const ACTION_TPL    = 'orderhub_inventory_template';
	const NONCE_PREFIX  = 'orderhub_inventory_';
	const NONCE_IMPORT  = 'orderhub_inventory_import';
	const CAP_EDIT      = 'orderhub_manage_inventory';
	const SECTION_SLUG  = 'inventario';
	const META_NOTE     = 'orderhub_inventory_note';

	public static function register() {
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_' . self::ACTION_IMPORT, array( __CLASS__, 'handle_import' ) );
		add_action( 'admin_post_' . self::ACTION_TPL, array( __CLASS__, 'handle_template' ) );
		add_action( 'init', array( __CLASS__, 'ensure_capabilities' ), 20 );
	}

	/**
	 * Migracion idempotente: concede la capacidad a administradores y Despacho
	 * (para instalaciones ya activadas que no la tengan).
	 */
	public static function ensure_capabilities() {
		$roles = array( 'administrator', OrderHub_Roles::ROLE_DESPACHO );
		foreach ( $roles as $slug ) {
			$role = get_role( $slug );
			if ( $role && ! $role->has_cap( self::CAP_EDIT ) ) {
				$role->add_cap( self::CAP_EDIT );
			}
		}
	}

	/** Puede editar inventario. */
	public static function can_edit() {
		return is_user_logged_in() && ( current_user_can( 'manage_options' ) || current_user_can( self::CAP_EDIT ) );
	}

	/** Puede ver inventario. */
	public static function can_view() {
		return OrderHub_Plugin::can( OrderHub_Roles::ACCESS );
	}

	/**
	 * Etiqueta del producto: "Nombre (SKU)". Si no hay SKU, solo el nombre.
	 */
	public static function product_label( $product ) {
		if ( ! $product instanceof WC_Product ) {
			return '';
		}
		$name = $product->get_name();
		// Variación: anteponer el nombre del padre si lo hay.
		if ( $product->is_type( 'variation' ) && method_exists( $product, 'get_parent_id' ) ) {
			$parent = wc_get_product( $product->get_parent_id() );
			if ( $parent ) {
				$name = trim( $parent->get_name() . ' — ' . wp_strip_all_tags( $name ) );
			}
		}
		$sku = trim( (string) $product->get_sku() );
		return '' !== $sku ? $name . ' (' . $sku . ')' : $name;
	}

	/* ------------------------------------------------------------------ */
	/* Consulta de productos                                              */
	/* ------------------------------------------------------------------ */

	/**
	 * Lista productos (simples + variables + variaciones) con su stock.
	 *
	 * @return WC_Product[]
	 */
	public static function get_products( $search = '' ) {
		$query = array(
			'limit'   => -1,
			'orderby' => 'title',
			'order'   => 'ASC',
			'status'  => array( 'publish', 'private' ),
		);
		if ( '' !== $search ) {
			$query['s'] = $search;
		}

		$parents = wc_get_products( $query );
		$flat    = array();

		foreach ( $parents as $product ) {
			$flat[] = $product;

			// Incluir variaciones de productos variables (tienen stock propio).
			if ( $product->is_type( 'variable' ) && method_exists( $product, 'get_children' ) ) {
				foreach ( $product->get_children() as $child_id ) {
					$child = wc_get_product( $child_id );
					if ( $child ) {
						$flat[] = $child;
					}
				}
			}
		}

		return $flat;
	}

	/**
	 * Lista paginada sobre la lista aplanada (productos + variaciones).
	 *
	 * @return array{items:WC_Product[],total:int,max_pages:int,paged:int,per_page:int}
	 */
	public static function get_products_paged( $search = '', $paged = 1, $per_page = 25 ) {
		$per_page = $per_page > 0 ? (int) $per_page : 25;
		$all      = self::get_products( $search );
		$total    = count( $all );
		$max      = max( 1, (int) ceil( $total / $per_page ) );
		$paged    = min( max( 1, (int) $paged ), $max );

		return array(
			'items'    => array_slice( $all, ( $paged - 1 ) * $per_page, $per_page ),
			'total'    => $total,
			'max_pages' => $max,
			'paged'    => $paged,
			'per_page' => $per_page,
		);
	}

	/* ------------------------------------------------------------------ */
	/* Guardado                                                           */
	/* ------------------------------------------------------------------ */

	public static function handle_save() {
		$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;

		check_admin_referer( self::NONCE_PREFIX . $product_id, 'orderhub_nonce' );

		if ( ! self::can_edit() ) {
			wp_die( esc_html__( 'No tienes permiso para editar inventario.', 'orderhub' ) );
		}

		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			wp_safe_redirect( self::section_url( array( 'oh_msg' => 'not_found' ) ) );
			exit;
		}

		$qty_raw = isset( $_POST['oh_stock_quantity'] ) ? trim( wp_unslash( $_POST['oh_stock_quantity'] ) ) : '';

		if ( '' === $qty_raw ) {
			// Sin numero: por defecto TODO tiene existencia (sin control de stock).
			$product->set_manage_stock( false );
			$product->set_stock_quantity( '' );
			$product->set_stock_status( 'instock' );
			$product->save();
		} else {
			// Con numero: activar control de stock + fijar cantidad + recalcular.
			$qty = (int) $qty_raw;
			if ( $qty < 0 ) {
				$qty = 0;
			}

			$product->set_manage_stock( true );
			$product->save();

			if ( function_exists( 'wc_update_product_stock' ) ) {
				// Camino nativo: actualiza cantidad + recalcula stock_status + guarda.
				wc_update_product_stock( $product->get_id(), $qty, 'set' );
			} else {
				$product->set_stock_quantity( $qty );
				$product->save();
			}
		}

		wp_safe_redirect( self::section_url( array( 'oh_msg' => 'stock_saved', 'product_id' => $product_id ) ) );
		exit;
	}

	public static function section_url( $extra = array() ) {
		$base = OrderHub_Plugin::instance()->get_section_url( self::SECTION_SLUG );
		return $extra ? add_query_arg( $extra, $base ) : $base;
	}

	/* ------------------------------------------------------------------ */
	/* Plantilla CSV + importación masiva                                 */
	/* ------------------------------------------------------------------ */

	/**
	 * Descarga un CSV con el inventario actual (sirve como plantilla).
	 * Columnas: nombre del producto, SKU, existencia, cantidad
	 */
	public static function handle_template() {
		if ( ! self::can_edit() ) {
			wp_die( esc_html__( 'No tienes permiso para exportar el inventario.', 'orderhub' ) );
		}
		check_admin_referer( self::NONCE_IMPORT );

		$filename = 'orderhub-inventario-' . gmdate( 'Y-m-d-His' ) . '.csv';
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );

		$out = fopen( 'php://output', 'w' );
		// BOM UTF-8 para Excel.
		fwrite( $out, "\xEF\xBB\xBF" );
		fputcsv( $out, array( 'nombre del producto', 'SKU', 'existencia', 'cantidad' ) );

		foreach ( self::get_products( '' ) as $product ) {
			$manage = (bool) $product->get_manage_stock();
			$qty    = $manage ? (string) (int) $product->get_stock_quantity() : '';
			$stock  = $product->is_in_stock() ? 'si' : 'no';
			// Si maneja stock, la existencia se deriva de la cantidad; igual la exportamos clara.
			if ( $manage ) {
				$stock = ( (int) $product->get_stock_quantity() > 0 || 'onbackorder' === $product->get_stock_status() ) ? 'si' : 'no';
			}
			fputcsv(
				$out,
				array(
					self::product_label( $product ),
					$product->get_sku(),
					$stock,
					$qty,
				)
			);
		}

		fclose( $out );
		exit;
	}

	/**
	 * Importa un CSV de inventario.
	 * Columnas esperadas: nombre del producto, SKU, existencia, cantidad
	 */
	public static function handle_import() {
		if ( ! self::can_edit() ) {
			wp_die( esc_html__( 'No tienes permiso para importar inventario.', 'orderhub' ) );
		}
		check_admin_referer( self::NONCE_IMPORT );

		if ( empty( $_FILES['oh_inventory_csv']['tmp_name'] ) || ! is_uploaded_file( $_FILES['oh_inventory_csv']['tmp_name'] ) ) {
			wp_safe_redirect( self::section_url( array( 'oh_msg' => 'import_empty' ) ) );
			exit;
		}

		$tmp  = $_FILES['oh_inventory_csv']['tmp_name'];
		$handle = fopen( $tmp, 'r' );
		if ( ! $handle ) {
			wp_safe_redirect( self::section_url( array( 'oh_msg' => 'import_error' ) ) );
			exit;
		}

		$header = fgetcsv( $handle );
		if ( ! is_array( $header ) ) {
			fclose( $handle );
			wp_safe_redirect( self::section_url( array( 'oh_msg' => 'import_error' ) ) );
			exit;
		}

		// Quitar BOM UTF-8 del primer encabezado.
		$header[0] = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $header[0] );
		$map = self::map_columns( $header );

		if ( ! isset( $map['sku'] ) && ! isset( $map['nombre'] ) ) {
			fclose( $handle );
			wp_safe_redirect( self::section_url( array( 'oh_msg' => 'import_badcols' ) ) );
			exit;
		}

		$updated   = 0;
		$not_found = 0;
		$skipped   = 0;

		while ( ( $row = fgetcsv( $handle ) ) !== false ) {
			if ( ! is_array( $row ) || self::row_is_empty( $row ) ) {
				continue;
			}

			$name  = isset( $map['nombre'] ) ? self::cell( $row, $map['nombre'] ) : '';
			$sku   = isset( $map['sku'] ) ? self::cell( $row, $map['sku'] ) : '';
			$exist = isset( $map['existencia'] ) ? strtolower( self::cell( $row, $map['existencia'] ) ) : '';
			$qty   = isset( $map['cantidad'] ) ? self::cell( $row, $map['cantidad'] ) : '';

			$product = self::find_product( $sku, $name );
			if ( ! $product ) {
				// Fila sin producto identificable: se ignora.
				if ( '' !== $sku || '' !== $name ) {
					$not_found++;
				} else {
					$skipped++;
				}
				continue;
			}

			self::apply_stock_from_row( $product, $exist, $qty );
			$updated++;
		}

		fclose( $handle );

		wp_safe_redirect(
			self::section_url(
				array(
					'oh_msg'  => 'imported',
					'updated' => $updated,
					'missing' => $not_found,
					'skipped' => $skipped,
				)
			)
		);
		exit;
	}

	private static function cell( $row, $index ) {
		if ( ! isset( $row[ $index ] ) ) {
			return '';
		}
		return trim( (string) $row[ $index ] );
	}

	private static function row_is_empty( $row ) {
		foreach ( $row as $value ) {
			if ( '' !== trim( (string) $value ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Mapea encabezados a índices. Acepta nombres con/sin acentos y variantes.
	 */
	private static function map_columns( $header ) {
		$map = array();
		foreach ( $header as $i => $col ) {
			$key = self::normalize_header( $col );
			if ( '' === $key ) {
				continue;
			}
			if ( in_array( $key, array( 'nombre del producto', 'nombre', 'producto', 'name', 'product name' ), true ) ) {
				$map['nombre'] = $i;
			} elseif ( in_array( $key, array( 'sku', 'codigo', 'referencia' ), true ) ) {
				$map['sku'] = $i;
			} elseif ( in_array( $key, array( 'existencia', 'stock', 'estado', 'disponibilidad', 'in stock' ), true ) ) {
				$map['existencia'] = $i;
			} elseif ( in_array( $key, array( 'cantidad', 'qty', 'quantity', 'stock quantity', 'unidades' ), true ) ) {
				$map['cantidad'] = $i;
			}
		}
		return $map;
	}

	private static function normalize_header( $value ) {
		$value = trim( (string) $value );
		$value = preg_replace( '/^\xEF\xBB\xBF/', '', $value );
		$value = strtolower( $value );
		// Quitar acentos básicos.
		$from = array( 'á', 'é', 'í', 'ó', 'ú', 'ñ', 'ü' );
		$to   = array( 'a', 'e', 'i', 'o', 'u', 'n', 'u' );
		$value = str_replace( $from, $to, $value );
		$value = preg_replace( '/\s+/', ' ', $value );
		return trim( $value );
	}

	/**
	 * Busca un producto por SKU; si no hay SKU, intenta por nombre exacto.
	 */
	private static function find_product( $sku, $name ) {
		$sku = trim( (string) $sku );
		if ( '' !== $sku && function_exists( 'wc_get_product_id_by_sku' ) ) {
			$id = wc_get_product_id_by_sku( $sku );
			if ( $id ) {
				$product = wc_get_product( $id );
				if ( $product ) {
					return $product;
				}
			}
		}

		$name = trim( (string) $name );
		if ( '' === $name ) {
			return null;
		}

		// Coincidencia exacta por nombre (para plantillas sin SKU).
		$products = wc_get_products(
			array(
				'limit'  => 20,
				'status' => array( 'publish', 'private' ),
				's'      => $name,
			)
		);
		foreach ( $products as $product ) {
			$label = self::product_label( $product );
			if ( 0 === strcasecmp( $product->get_name(), $name ) || 0 === strcasecmp( $label, $name ) ) {
				return $product;
			}
			// También comparar solo nombre base de variación.
			if ( $product->is_type( 'variation' ) ) {
				$parent = wc_get_product( $product->get_parent_id() );
				if ( $parent ) {
					$base = trim( $parent->get_name() . ' — ' . wp_strip_all_tags( $product->get_name() ) );
					if ( 0 === strcasecmp( $base, $name ) ) {
						return $product;
					}
				}
			}
		}
		return null;
	}

	/**
	 * Aplica stock a un producto según una fila del CSV.
	 */
	private static function apply_stock_from_row( $product, $existencia, $cantidad ) {
		$cantidad = trim( (string) $cantidad );
		$existencia = strtolower( trim( (string) $existencia ) );

		// Si la cantidad es numérica, manda la cantidad.
		if ( '' !== $cantidad && is_numeric( $cantidad ) ) {
			$qty = (int) $cantidad;
			if ( $qty < 0 ) {
				$qty = 0;
			}
			$product->set_manage_stock( true );
			$product->save();
			if ( function_exists( 'wc_update_product_stock' ) ) {
				wc_update_product_stock( $product->get_id(), $qty, 'set' );
			} else {
				$product->set_stock_quantity( $qty );
				$product->save();
			}
			return;
		}

		// Sin cantidad: usar "existencia".
		$no_values  = array( 'no', '0', 'sin existencia', 'agotado', 'outofstock', 'out of stock', 'false' );
		$yes_values = array( 'si', 'sí', '1', 'con existencia', 'en existencia', 'instock', 'in stock', 'true', 'yes' );

		$product->set_manage_stock( false );
		$product->set_stock_quantity( '' );

		if ( in_array( $existencia, $no_values, true ) ) {
			$product->set_stock_status( 'outofstock' );
		} else {
			// Por defecto / vacío / "si" => con existencia.
			$product->set_stock_status( 'instock' );
		}
		$product->save();
	}
}
