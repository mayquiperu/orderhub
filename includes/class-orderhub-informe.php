<?php
/**
 * Informe de ventas exportable ("INFORME DE VENTAS").
 *
 * Genera un informe identico a la plantilla adjunta por el cliente:
 * una hoja con 21 columnas (A:U), 4 filas de cabecera y una fila por
 * producto de cada pedido, con los datos de la venta.
 *
 * Estructura de la hoja:
 *   Fila 1: A1:U1 combinada -> "INFORME DE VENTAS"
 *   Fila 2: vacia
 *   Fila 3: secciones combinadas -> "Usuario Comprador" (A3:D3),
 *           "Enviado a" (E3:J3), "Detalle Compra" (L3:U3)
 *   Fila 4: nombres de columna (A4:U4)
 *   Fila 5+: datos, una fila por linea de producto (pedidos sin lineas
 *           aparecen igual, con SKU/Producto/Cantidad vacios)
 *
 * Formatos de salida:
 *   format=xlsx (por defecto; requiere extension ZipArchive; si no
 *   esta disponible se devuelve CSV con la misma estructura)
 *   format=csv
 *
 * Filtros (GET, igual que la exportacion CSV de OrderHub):
 *   status, stage, date_from, date_to, s
 *
 * No hay limite de pedidos ni de filas: se consideran todas las filas.
 *
 * Accion: admin-post.php?action=orderhub_informe&_wpnonce=...
 * Permiso: capacidad OrderHub_Roles::EXPORT (los administradores siempre).
 *
 * Extensible con filtros:
 *   orderhub_informe_orders        -> lista final de WC_Order
 *   orderhub_informe_rows          -> filas completas (cabecera + datos)
 *   orderhub_informe_row           -> cada fila de datos
 *   orderhub_informe_dni           -> valor "DNI Comprador"
 *   orderhub_informe_dni_meta_keys -> claves de meta a revisar para el DNI
 *   orderhub_informe_izipay_status -> valor "Estado IZIPAY"
 *   orderhub_informe_distrito      -> valor "Distrito"
 *   orderhub_informe_colegio       -> valor "Colegio"
 *   orderhub_informe_fecha_compra  -> valor "Fecha Compra" (string)
 */

defined( 'ABSPATH' ) || exit;

class OrderHub_Informe {

	const ACTION       = 'orderhub_informe';
	const NONCE_ACTION = 'orderhub_informe';
	const SHEET_NAME   = 'Hoja1';
	const TITLE        = 'INFORME DE VENTAS';

	/** Columnas A:U (21) exactamente como en la plantilla. */
	const COLUMNS = array(
		'Comprador',
		'DNI Comprador',
		'Email Comprador',
		'Telefono Comprador',
		'Estado IZIPAY',
		'Pedido',
		'Direccion',
		'Indicaciones',
		'Distrito',
		'Fecha Compra',
		'SKU',
		'Producto',
		'Cantidad',
		'ESTADO',
		'Colegio',
		'Valor',
		'DESCUENTO',
		'Subtotal',
		'Delivery',
		'TOTAL PAGADO',
		'Tipo Pago',
	);

	/** Columnas extra AL FINAL (no rompen las 21 originales), solo para pedidos de paquete de feria. */
	const FERIA_COLUMNS = array(
		'Feria',
		'Feria paquete',
		'Feria codigo',
		'Feria colegio',
		'Feria original suma',
		'Feria descuento',
		'Feria precio pack',
		'Feria productos original',
	);

	/** Secciones de la fila 3: [etiqueta, columna_inicio(0-based), columna_fin(0-based)]. K (SKU) queda sin seccion, igual que la plantilla. */
	const SECTIONS = array(
		array( 'Usuario Comprador', 0, 3 ),
		array( 'Enviado a', 4, 9 ),
		array( 'Detalle Compra', 11, 20 ),
	);

	/** Claves de meta donde se suele guardar el DNI/documento del comprador (site Peru + IZIPAY + checkouts). */
	const DNI_META_KEYS = array(
		'_billing_dni',
		'billing_dni',
		'_billing_DNI',
		'billing_DNI',
		'_puc_numero_documento',
		'numero_documento',
		'_billing_numero_documento',
		'billing_numero_documento',
		'_puc_dni',
		'_dni',
		'dni',
		'_billing_documento',
		'_billing_numero_documento_identidad',
		'_billing_document_number',
		'_documento',
	);

	/** Claves de meta donde se suele guardar el nombre del colegio. */
	const COLEGIO_META_KEYS = array(
		'_puc_nombre_colegio',
		'_billing_nombre_colegio',
		'_nombre_colegio',
		'nombre_colegio',
		'_billing_colegio',
		'_colegio',
		'colegio',
	);

	/* ------------------------------------------------------------------ */
	/* Hook admin-post                                                    */
	/* ------------------------------------------------------------------ */

	public static function register() {
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle_export' ) );
	}

	public static function handle_export() {
		if ( ! OrderHub_Plugin::can( OrderHub_Roles::EXPORT ) ) {
			wp_die( esc_html__( 'No tienes permiso para exportar reportes.', 'orderhub' ) );
		}
		check_admin_referer( self::NONCE_ACTION );

		$status   = isset( $_GET['status'] ) ? sanitize_text_field( wp_unslash( $_GET['status'] ) ) : 'all';
		$stage    = isset( $_GET['stage'] ) ? sanitize_key( wp_unslash( $_GET['stage'] ) ) : 'all';
		$from     = isset( $_GET['date_from'] ) ? sanitize_text_field( wp_unslash( $_GET['date_from'] ) ) : '';
		$to       = isset( $_GET['date_to'] ) ? sanitize_text_field( wp_unslash( $_GET['date_to'] ) ) : '';
		$search   = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$format   = isset( $_GET['format'] ) ? sanitize_key( wp_unslash( $_GET['format'] ) ) : 'xlsx';
		$order_id = isset( $_GET['order_id'] ) ? absint( wp_unslash( $_GET['order_id'] ) ) : 0;

		if ( 'all' !== $status && ! array_key_exists( $status, wc_get_order_statuses() ) ) {
			$status = 'all';
		}
		if ( ! in_array( $stage, array_merge( array( 'all' ), OrderHub_Stages::slugs() ), true ) ) {
			$stage = 'all';
		}

		if ( $order_id ) {
			// Informe de un solo pedido (p. ej. ?order_id=3122). Un reembolso no es un pedido.
			$order  = wc_get_order( $order_id );
			$orders = ( $order && ! OrderHub_Plugin::is_refund( $order ) ) ? array( $order ) : array();
		} else {
			$orders = self::query_orders( $from, $to, $status, $stage, $search );
		}
		$orders = apply_filters( 'orderhub_informe_orders', $orders );

		$rows = self::build_rows( $orders );
		$rows = apply_filters( 'orderhub_informe_rows', $rows, $orders );

		if ( 'csv' === $format || ! class_exists( 'ZipArchive' ) ) {
			self::output_csv( $rows );
		}
		self::output_xlsx( $rows );
	}

	/**
	 * URL del informe con los filtros actuales.
	 */
	public static function export_url( $filters = array(), $format = 'xlsx' ) {
		$args = array_merge(
			array(
				'action' => self::ACTION,
				'format' => $format,
			),
			$filters
		);
		return wp_nonce_url( add_query_arg( $args, admin_url( 'admin-post.php' ) ), self::NONCE_ACTION );
	}

	/* ------------------------------------------------------------------ */
	/* Consulta: sin limite, se consideran todas las filas                */
	/* ------------------------------------------------------------------ */

	public static function query_orders( $from = '', $to = '', $status = 'all', $stage = 'all', $search = '' ) {
		$range = self::date_range( $from, $to );

		if ( '' !== $search ) {
			$found = array();
			foreach ( wc_order_search( $search ) as $oid ) {
				$order = wc_get_order( $oid );
				if ( ! $order ) {
					continue;
				}
				if ( OrderHub_Plugin::is_refund( $order ) ) {
					continue;
				}
				if ( ! self::status_matches( $order, $status ) ) {
					continue;
				}
				if ( ! self::matches_stage( $order, $stage ) ) {
					continue;
				}
				$created = $order->get_date_created();
				if ( $from && $created && $created->date( 'Y-m-d' ) < $from ) {
					continue;
				}
				if ( $to && $created && $created->date( 'Y-m-d' ) > $to ) {
					continue;
				}
				$found[] = $order;
			}
			usort(
				$found,
				static function ( $a, $b ) {
					$da = $a->get_date_created() ? $a->get_date_created()->getTimestamp() : 0;
					$db = $b->get_date_created() ? $b->get_date_created()->getTimestamp() : 0;
					return $db <=> $da;
				}
			);
			return $found;
		}

		$args = array(
			'limit'   => -1, // Sin limite: todas las filas.
			'orderby' => 'date',
			'order'   => 'DESC',
			// Solo pedidos: sin esto WooCommerce tambien devuelve reembolsos.
			'type'    => 'shop_order',
			'status'  => 'all' === $status ? array_keys( wc_get_order_statuses() ) : $status,
		);
		if ( 'all' !== $stage ) {
			$args['meta_query'] = array( OrderHub_Stages::meta_query_for( $stage ) );
		}
		if ( $range ) {
			$args['date_created'] = $range;
		}
		$orders = wc_get_orders( $args );
		return is_array( $orders ) ? $orders : (array) $orders;
	}

	private static function date_range( $from, $to ) {
		if ( $from && $to ) {
			return $from . '...' . $to;
		}
		if ( $from ) {
			return '>=' . $from;
		}
		if ( $to ) {
			return '<=' . $to;
		}
		return '';
	}

	private static function status_matches( $order, $filter ) {
		if ( 'all' === $filter ) {
			return true;
		}
		$wanted = 0 === strpos( $filter, 'wc-' ) ? substr( $filter, 3 ) : $filter;
		return $order->get_status() === $wanted;
	}

	private static function matches_stage( $order, $stage ) {
		if ( 'all' === $stage ) {
			return true;
		}
		return OrderHub_Stages::get( $order ) === $stage;
	}

	/* ------------------------------------------------------------------ */
	/* Filas: cabecera exacta de la plantilla + una fila por linea        */
	/* ------------------------------------------------------------------ */

	/**
	 * Construye todas las filas: 4 filas de cabecera + datos.
	 *
	 * @param WC_Order[] $orders
	 * @return array[] cada fila es un array de 21 celdas; celdas numericas
	 *                 llevan prefijo para el escritor XLSX (ver self::num()).
	 */
	public static function build_rows( $orders ) {
		$rows = array();

		// Fila 1: titulo (celda combinada A1:U1).
		$rows[] = self::pad( array( self::TITLE ), self::total_columns() );

		// Fila 2: vacia.
		$rows[] = self::pad( array(), self::total_columns() );

		// Fila 3: secciones (combinadas A3:D3, E3:J3, L3:U3; K3 vacia).
		$row3 = self::pad( array(), self::total_columns() );
		foreach ( self::SECTIONS as $section ) {
			$row3[ $section[1] ] = $section[0];
		}
		$rows[] = $row3;

		// Fila 4: nombres de columna.
		$rows[] = array_values( array_merge( self::COLUMNS, self::feria_columns() ) );

		// Filas 5+: datos.
		foreach ( (array) $orders as $order ) {
			if ( ! $order instanceof WC_Order ) {
				continue;
			}
			foreach ( self::order_rows( $order, true ) as $row ) {
				$rows[] = $row;
			}
		}

		return $rows;
	}

	/**
	 * Una fila por linea de producto. Los pedidos sin lineas generan una
	 * fila con los datos del pedido y SKU/Producto/Cantidad vacios.
	 *
	 * @param WC_Order $order
	 * @return array[]
	 */
	public static function order_rows( $order, $with_feria = false ) {
		// Un reembolso no es un pedido: no tiene datos de facturacion.
		if ( OrderHub_Plugin::is_refund( $order ) ) {
			return array();
		}
		// --- Usuario Comprador (A:D) ---
		$comprador = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
		if ( '' === $comprador ) {
			$comprador = trim( $order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name() );
		}
		$comprador = apply_filters( 'orderhub_informe_comprador', $comprador, $order );

		$dni   = self::dni_comprador( $order );
		$email = $order->get_billing_email();
		$tel   = $order->get_billing_phone();

		// --- Enviado a (E:K) ---
		$izipay = self::izipay_status( $order );
		$pedido = OrderHub_Plugin::order_number( $order );

		$direccion = self::first_non_empty(
			$order,
			array(
				'_shipping_address_1',
				'_puc_direccion',
				'_billing_address_1',
			)
		);
		if ( '' === $direccion ) {
			$direccion = trim( $order->get_shipping_address_1() );
		}
		if ( '' === $direccion ) {
			$direccion = trim( $order->get_billing_address_1() );
		}
		$direccion = apply_filters( 'orderhub_informe_direccion', $direccion, $order );

		$indicaciones = self::first_non_empty(
			$order,
			array(
				'_puc_referencia',
				'_shipping_referencia',
				'_shipping_indicaciones',
				'_shipping_address_2',
				'_billing_address_2',
			)
		);
		$indicaciones = apply_filters( 'orderhub_informe_indicaciones', $indicaciones, $order );

		$distrito = self::distrito( $order );
		$fecha    = self::fecha_compra( $order );

		// --- Detalle Compra (L:U; K=SKU) ---
		$estado   = wc_get_order_status_name( $order->get_status() );
		$colegio  = self::colegio( $order );
		$tipo_pago = $order->get_payment_method_title();
		if ( '' === trim( (string) $tipo_pago ) ) {
			$tipo_pago = $order->get_payment_method();
		}

		$delivery     = (float) $order->get_shipping_total();
		$total_pagado = (float) $order->get_total();
		$decimals     = function_exists( 'wc_get_price_decimals' ) ? wc_get_price_decimals() : 2;

		$items = $order->get_items( 'line_item' );
		if ( empty( $items ) ) {
			$items = array( null );
		}

		$rows = array();
		foreach ( $items as $item ) {
			$sku       = '';
			$producto  = '';
			$cantidad  = 0;
			$valor     = 0.0;
			$descuento = 0.0;
			$subtotal  = 0.0;

			if ( $item ) {
				$producto = $item->get_name();
				$cantidad = $item->get_quantity();

				$line_subtotal = (float) $item->get_subtotal(); // sin descuento
				$line_total    = (float) $item->get_total();    // con descuento
				$qty           = max( 1, absint( $cantidad ) );

				$valor     = $line_subtotal / $qty;             // precio unitario sin descuento
				$descuento = $line_subtotal - $line_total;      // descuento aplicado a la linea
				$subtotal  = $line_total;                       // total de la linea con descuento

				$product = $item->get_product();
				if ( $product ) {
					$sku = $product->get_sku();
				}
				// Nombre del producto + (SKU) en el propio campo; el SKU tambien va en su columna.
				$sku_str = is_string( $sku ) ? trim( $sku ) : '';
				if ( '' !== $sku_str ) {
					$producto = $producto . ' (' . $sku_str . ')';
				}
			}

			$row = array(
				$comprador,
				$dni,
				$email,
				$tel,
				$izipay,
				$pedido,
				$direccion,
				$indicaciones,
				$distrito,
				$fecha,
				(string) $sku,
				(string) $producto,
				$item ? self::num( (float) $cantidad, 0 ) : '',
				$estado,
				$colegio,
				self::num( $valor, $decimals ),
				self::num( $descuento, $decimals ),
				self::num( $subtotal, $decimals ),
				self::num( $delivery, $decimals ),
				self::num( $total_pagado, $decimals ),
				(string) $tipo_pago,
			);

			if ( $with_feria ) {
				$row = array_merge( $row, self::feria_cells( $order ) );
			}
			$rows[] = apply_filters( 'orderhub_informe_row', $row, $order, $item );
		}

		return $rows;
	}

	/* ------------------------------------------------------------------ */
	/* Campos extra (Peru / IZIPAY / checkouts)                           */
	/* ------------------------------------------------------------------ */

	/** DNI / numero de documento del comprador. */
	public static function dni_comprador( $order ) {
		$keys = apply_filters( 'orderhub_informe_dni_meta_keys', self::DNI_META_KEYS, $order );
		$dni  = self::first_meta( $order, $keys );

		if ( '' === $dni && $order->get_customer_id() ) {
			$user_id = $order->get_customer_id();
			foreach ( array_merge( array( 'billing_dni', 'dni', 'numero_documento', 'billing_numero_documento' ), $keys ) as $key ) {
				$val = get_user_meta( $user_id, ltrim( $key, '_' ), true );
				if ( is_scalar( $val ) && '' !== trim( (string) $val ) ) {
					$dni = trim( (string) $val );
					break;
				}
				$val = get_user_meta( $user_id, $key, true );
				if ( is_scalar( $val ) && '' !== trim( (string) $val ) ) {
					$dni = trim( (string) $val );
					break;
				}
			}
		}

		return apply_filters( 'orderhub_informe_dni', $dni, $order );
	}

	/**
	 * Estado IZIPAY. Si el pedido tiene meta cuyo nombre contiene "izipay"
	 * (p. ej. cualquier campo guardado por la pasarela IZIPAY) se usa ese
	 * valor; si no, se usa el estado del pedido en WooCommerce.
	 */
	public static function izipay_status( $order ) {
		$found = '';
		foreach ( (array) $order->get_meta_data() as $meta ) {
			$key = is_object( $meta ) && isset( $meta->key ) ? (string) $meta->key : '';
			$val = is_object( $meta ) && isset( $meta->value ) ? $meta->value : '';
			if ( '' === $key || false === stripos( $key, 'izipay' ) ) {
				continue;
			}
			if ( is_scalar( $val ) && '' !== trim( (string) $val ) ) {
				$found = trim( (string) $val );
				break;
			}
			if ( is_array( $val ) ) {
				foreach ( array( 'status', 'estado', 'state', 'result', 'code', 'answer' ) as $subkey ) {
					if ( isset( $val[ $subkey ] ) && is_scalar( $val[ $subkey ] ) && '' !== trim( (string) $val[ $subkey ] ) ) {
						$found = trim( (string) $val[ $subkey ] );
						break;
					}
				}
				if ( '' !== $found ) {
					break;
				}
			}
		}

		$status = '' !== $found ? $found : wc_get_order_status_name( $order->get_status() );

		return apply_filters( 'orderhub_informe_izipay_status', $status, $order, $found );
	}

	/** Distrito del envio. */
	public static function distrito( $order ) {
		$distrito = self::first_non_empty(
			$order,
			array(
				'_puc_distrito_entrega',
				'_puc_distrito',
				'_shipping_district',
				'_shipping_city',
			)
		);
		if ( '' === $distrito ) {
			$distrito = trim( $order->get_shipping_city() );
		}
		if ( '' === $distrito ) {
			$distrito = trim( $order->get_billing_city() );
		}
		return apply_filters( 'orderhub_informe_distrito', $distrito, $order );
	}

	/** Colegio (meta del checkout de Peru / Grupo Eureka). */
	public static function colegio( $order ) {
		$colegio = self::first_meta( $order, self::COLEGIO_META_KEYS );
		return apply_filters( 'orderhub_informe_colegio', $colegio, $order );
	}

	/** Fecha de compra del pedido. */
	public static function fecha_compra( $order ) {
		$created = $order->get_date_created();
		$fecha   = $created ? $created->date( 'd/m/Y H:i' ) : '';
		return apply_filters( 'orderhub_informe_fecha_compra', $fecha, $order );
	}

	/** Primera meta no vacia (escalar) entre una lista de claves. */
	private static function first_meta( $order, $keys ) {
		foreach ( (array) $keys as $key ) {
			$val = $order->get_meta( $key, true );
			if ( is_scalar( $val ) && '' !== trim( (string) $val ) ) {
				return trim( (string) $val );
			}
		}
		return '';
	}

	/** first_meta con alias: nativo de WC -> meta -> getter. */
	private static function first_non_empty( $order, $keys ) {
		return self::first_meta( $order, $keys );
	}


	/* ------------------------------------------------------------------ */
	/* Feria Escolar Virtual: columnas extra al final                     */
	/* ------------------------------------------------------------------ */

	/** Nombres de las columnas extra de feria (al final; no rompen las 21 originales). */
	public static function feria_columns() {
		return array_values( self::FERIA_COLUMNS );
	}

	/** Total de columnas: 21 originales + extras de feria. */
	public static function total_columns() {
		return count( self::COLUMNS ) + count( self::FERIA_COLUMNS );
	}

	/**
	 * Celdas extra para un pedido de paquete de feria. Vacias si no es feria.
	 * Reutiliza OrderHub_Feria::breakdown().
	 */
	public static function feria_cells( $order ) {
		$empty = array_fill( 0, count( self::FERIA_COLUMNS ), '' );
		if ( ! class_exists( 'OrderHub_Feria' ) ) {
			return $empty;
		}
		$b = OrderHub_Feria::breakdown( $order );
		if ( ! $b ) {
			return $empty;
		}
		$decimals = function_exists( 'wc_get_price_decimals' ) ? wc_get_price_decimals() : 2;

		$productos = array();
		foreach ( (array) $b['books'] as $book ) {
			$sku = isset( $book['sku'] ) && '' !== $book['sku'] ? ' (' . $book['sku'] . ')' : '';
			$productos[] = $book['name'] . $sku . ': ' . self::xml_num( round( (float) $book['price'], $decimals ) ) . ' x' . (int) $book['qty'];
		}

		return array(
			'Si',
			$b['package_name'],
			$b['code'],
			$b['colegio'],
			null !== $b['original_total'] ? array( 'num' => round( (float) $b['original_total'], $decimals ) ) : '',
			null !== $b['discount'] ? array( 'num' => round( (float) $b['discount'], $decimals ) ) : '',
			null !== $b['pack_paid'] ? array( 'num' => round( (float) $b['pack_paid'], $decimals ) ) : '',
			implode( '; ', $productos ),
		);
	}

	/* ------------------------------------------------------------------ */
	/* Render HTML (detalle del pedido: misma informacion que el Excel)   */
	/* ------------------------------------------------------------------ */


	/**
	 * Tabla HTML identica al informe (21 columnas + 1 fila por producto).
	 * Reutiliza order_rows(); todo escapado. Pensado para el detalle del pedido.
	 */
	public static function render_order_html( $order ) {
		if ( ! $order instanceof WC_Order ) {
			return '';
		}
		$rows    = self::order_rows( $order );
		$headers = array_values( self::COLUMNS );

		$html = '<div class="oh-table-wrap"><table class="oh-table oh-informe-table"><thead><tr>';
		foreach ( $headers as $h ) {
			$html .= '<th>' . esc_html( $h ) . '</th>';
		}
		$html .= '</tr></thead><tbody>';
		foreach ( $rows as $row ) {
			$html .= '<tr>';
			foreach ( self::pad( $row, count( self::COLUMNS ) ) as $cell ) {
				$html .= '<td>' . esc_html( self::csv_cell( $cell ) ) . '</td>';
			}
			$html .= '</tr>';
		}
		$html .= '</tbody></table></div>';
		return $html;
	}

	/* ------------------------------------------------------------------ */
	/* Salida CSV (misma estructura)                                      */
	/* ------------------------------------------------------------------ */

	public static function output_csv( $rows ) {
		$filename = 'orderhub-informe-ventas-' . gmdate( 'Y-m-d-His' ) . '.csv';
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );

		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" ); // BOM UTF-8 para Excel.

		foreach ( $rows as $row ) {
			$clean = array();
			foreach ( self::pad( $row, self::total_columns() ) as $cell ) {
				$clean[] = self::csv_cell( $cell );
			}
			fputcsv( $out, $clean );
		}

		fclose( $out );
		exit;
	}

	/* ------------------------------------------------------------------ */
	/* Salida XLSX real (sin dependencias externas; requiere ZipArchive)  */
	/* ------------------------------------------------------------------ */

	public static function output_xlsx( $rows ) {
		$filename = 'orderhub-informe-ventas-' . gmdate( 'Y-m-d-His' ) . '.xlsx';
		nocache_headers();
		header( 'Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );

		$xlsx = self::xlsx_build( $rows );

		header( 'Content-Length: ' . strlen( $xlsx ) );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- binario XLSX.
		echo $xlsx;
		exit;
	}

	/**
	 * Construye un .xlsx minimo (una hoja) como string binario.
	 */
	public static function xlsx_build( $rows ) {
		$total_cols = self::total_columns();
		$nrows      = count( $rows );

		// sheetData.
		$sheet = '';
		foreach ( array_values( $rows ) as $ri => $row ) {
			$r     = $ri + 1;
			$row   = self::pad( $row, self::total_columns() );
			$cells = '';
			foreach ( $row as $ci => $cell ) {
				if ( is_array( $cell ) && isset( $cell['num'] ) ) {
					$value = $cell['num'];
				} else {
					$value = $cell;
				}

				$ref = self::col_letter( $ci ) . $r;

				if ( is_array( $cell ) && isset( $cell['num'] ) ) {
					$num = self::xml_num( $value );
					if ( null !== $num ) {
						$cells .= '<c r="' . $ref . '"><v>' . $num . '</v></c>';
					}
					continue;
				}

				$text = self::xml_text( is_scalar( $value ) ? (string) $value : '' );
				if ( '' === $text ) {
					continue; // celda vacia: se omite
				}
				$cells .= '<c r="' . $ref . '" t="inlineStr"><is><t xml:space="preserve">' . $text . '</t></is></c>';
			}
			$sheet .= '<row r="' . $r . '">' . $cells . '</row>';
		}

		// Celdas combinadas como en la plantilla.
		$merges = array( 'A1:U1', 'A3:D3', 'E3:J3', 'L3:U3' );

		$last_col = self::col_letter( $total_cols - 1 );
		$dimension = 'A1:' . $last_col . max( 1, $nrows );

		$sheet_xml =
			'<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
			'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' .
			'<dimension ref="' . $dimension . '"/>' .
			'<sheetViews><sheetView workbookViewId="0"/></sheetViews>' .
			'<sheetFormatPr defaultRowHeight="15"/>' .
			'<sheetData>' . $sheet . '</sheetData>' .
			'<mergeCells count="' . count( $merges ) . '">' .
			implode( '', array_map( static function ( $ref ) { return '<mergeCell ref="' . $ref . '"/>'; }, $merges ) ) .
			'</mergeCells>' .
			'</worksheet>';

		$workbook_xml =
			'<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
			'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">' .
			'<sheets><sheet name="' . self::xml_text( self::SHEET_NAME ) . '" sheetId="1" r:id="rId1"/></sheets>' .
			'</workbook>';

		$workbook_rels =
			'<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
			'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
			'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>' .
			'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>' .
			'</Relationships>';

		$root_rels =
			'<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
			'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
			'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>' .
			'</Relationships>';

		$content_types =
			'<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
			'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">' .
			'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>' .
			'<Default Extension="xml" ContentType="application/xml"/>' .
			'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>' .
			'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>' .
			'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>' .
			'</Types>';

		$styles_xml =
			'<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
			'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' .
			'<fonts count="1"><font><sz val="11"/><name val="Calibri"/></font></fonts>' .
			'<fills count="1"><fill><patternFill patternType="none"/></fill></fills>' .
			'<borders count="1"><border/></borders>' .
			'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>' .
			'<cellXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/></cellXfs>' .
			'</styleSheet>';

		// Empaquetar con ZipArchive.
		$tmp = function_exists( 'wp_tempnam' ) ? wp_tempnam( 'orderhub-xlsx' ) : tempnam( sys_get_temp_dir(), 'orderhub-xlsx' );
		$zip = new ZipArchive();
		if ( true !== $zip->open( $tmp, ZipArchive::OVERWRITE | ZipArchive::CREATE ) ) {
			@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			// Fallback: misma estructura en CSV no es posible aqui; se devuelve cadena vacia.
			return '';
		}
		$zip->addFromString( '[Content_Types].xml', $content_types );
		$zip->addFromString( '_rels/.rels', $root_rels );
		$zip->addFromString( 'xl/workbook.xml', $workbook_xml );
		$zip->addFromString( 'xl/_rels/workbook.xml.rels', $workbook_rels );
		$zip->addFromString( 'xl/styles.xml', $styles_xml );
		$zip->addFromString( 'xl/worksheets/sheet1.xml', $sheet_xml );
		$zip->close();

		$data = file_get_contents( $tmp );
		@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		return false === $data ? '' : $data;
	}

	/* ------------------------------------------------------------------ */
	/* Helpers                                                            */
	/* ------------------------------------------------------------------ */

	/** Celda numerica marcada para XLSX (y escalar limpio para CSV). */
	private static function num( $value, $decimals ) {
		$rounded = round( (float) $value, $decimals );
		return array( 'num' => $rounded );
	}

	private static function xml_num( $value ) {
		$f = (float) $value;
		if ( ! is_finite( $f ) ) {
			return null;
		}
		// Numero plano, punto decimal, sin separador de miles.
		$s = rtrim( rtrim( sprintf( '%.10F', $f ), '0' ), '.' );
		return '' === $s ? '0' : $s;
	}

	private static function xml_text( $text ) {
		$text = (string) $text;
		if ( function_exists( 'wp_check_invalid_utf8' ) ) {
			$text = wp_check_invalid_utf8( $text );
		}
		// Quitar caracteres de control no validos en XML 1.0.
		$text = preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $text );
		return htmlspecialchars( $text, ENT_QUOTES | ENT_XML1, 'UTF-8' );
	}

	/** Para CSV, las celdas numericas se emiten como numero plano. */
	private static function csv_cell( $cell ) {
		if ( is_array( $cell ) && array_key_exists( 'num', $cell ) ) {
			return self::xml_num( $cell['num'] );
		}
		return is_scalar( $cell ) ? (string) $cell : '';
	}

	/** Letra de columna (0->A, 20->U). */
	public static function col_letter( $index ) {
		$index = (int) $index;
		$letter = '';
		$n      = $index + 1;
		while ( $n > 0 ) {
			$mod = ( $n - 1 ) % 26;
			$letter = chr( 65 + $mod ) . $letter;
			$n = intdiv( $n - 1, 26 );
		}
		return $letter;
	}

	/** Rellena la fila a N celdas y normaliza claves. */
	private static function pad( $row, $width = null ) {
		if ( null === $width ) {
			$width = self::total_columns();
		}
		$row = array_values( (array) $row );
		$out = array_fill( 0, $width, '' );
		foreach ( $row as $i => $value ) {
			if ( $i >= $width ) {
				break;
			}
			$out[ $i ] = $value;
		}
		return $out;
	}
}
