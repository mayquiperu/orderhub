<?php
/**
 * Feria (Feria Escolar Virtual): desglose de "producto en paquete".
 *
 * Feria Escolar vende un paquete de libros como UN producto simple oculto
 * de WooCommerce. La tabla `wp_feria_paquetes` guarda el precio del pack
 * (`precio`) y `productos` = lista de IDs de productos WooCommerce que
 * componen el pack. El pedido lleva meta `_feria_*`.
 *
 * Permite en OrderHub ver, por pedido de paquete de feria:
 *   - el PRECIO ORIGINAL de cada producto del pack,
 *   - la SUMA original de todos los libros del pack,
 *   - el DESCUENTO de la feria (suma original - precio del pack),
 *   - el PRECIO DEL PAQUETE pagado,
 *   - el DELIVERY en otra columna,
 *   - el TOTAL PAGADO.
 *
 * Se integra sin depender de que Feria Escolar este activo: si la clase
 * Feria_DB no existe, se lee `wp_feria_paquetes` directamente; si no hay
 * datos del pack, se muestra lo que haya en el pedido.
 */

defined( 'ABSPATH' ) || exit;

class OrderHub_Feria {

	const META_PKG     = '_feria_paquete_id';
	const META_CODE    = '_feria_codigo';
	const META_PRODUCT = '_feria_package_id';

	/** ¿Es un pedido de feria / paquete? */
	public static function is_feria_order( $order ) {
		if ( ! $order instanceof WC_Order ) {
			return false;
		}
		if ( '' !== trim( (string) $order->get_meta( self::META_CODE ) ) ) {
			return true;
		}
		return self::package_id( $order ) > 0;
	}

	/** ID del paquete de feria del pedido. */
	public static function package_id( $order ) {
		if ( ! $order instanceof WC_Order ) {
			return 0;
		}
		$pid = (int) $order->get_meta( self::META_PKG );
		if ( $pid ) {
			return $pid;
		}
		foreach ( (array) $order->get_items( 'line_item' ) as $item ) {
			$pid = (int) $item->get_meta( self::META_PKG );
			if ( $pid ) {
				return $pid;
			}
		}
		foreach ( (array) $order->get_items( 'line_item' ) as $item ) {
			$product = $item->get_product();
			if ( $product ) {
				$pid = (int) $product->get_meta( self::META_PRODUCT );
				if ( $pid ) {
					return $pid;
				}
			}
		}
		return 0;
	}

	/** Fila del paquete en wp_feria_paquetes (o null). */
	public static function package( $order ) {
		$pid = self::package_id( $order );
		if ( ! $pid ) {
			return null;
		}
		if ( class_exists( 'Feria_DB' ) && method_exists( 'Feria_DB', 'get_package' ) ) {
			$pkg = Feria_DB::get_package( $pid );
			if ( $pkg ) {
				return $pkg;
			}
		}
		global $wpdb;
		$table = $wpdb->prefix . 'feria_paquetes';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $pid ) );
	}

	/** IDs de productos que componen el pack (con repeticiones = cantidad). */
	public static function package_product_ids( $package ) {
		if ( ! $package ) {
			return array();
		}
		$raw = isset( $package->productos ) ? (string) $package->productos : '';
		$ids = array();
		foreach ( preg_split( '/[,\s]+/', trim( $raw ) ) as $id ) {
			$id = absint( $id );
			if ( $id ) {
				$ids[] = $id;
			}
		}
		return $ids;
	}

	/**
	 * Desglose completo de precios del pedido de paquete.
	 *
	 * @return array|null null si no es pedido de feria/paquete.
	 */
	public static function breakdown( $order ) {
		if ( ! self::is_feria_order( $order ) ) {
			return null;
		}

		$package = self::package( $order );
		$pid     = self::package_id( $order );

		$currency  = $order->get_currency();
		$decimals  = function_exists( 'wc_get_price_decimals' ) ? wc_get_price_decimals() : 2;

		// Precio original de cada producto del pack.
		$books         = array();
		$original_total = null;
		$ids           = self::package_product_ids( $package );
		if ( ! empty( $ids ) ) {
			$counts = array_count_values( $ids );
			ksort( $counts );
			$original_total = 0.0;
			foreach ( $counts as $prod_id => $qty ) {
				$product = wc_get_product( $prod_id );
				$name    = $product ? $product->get_name() : ( '#' . $prod_id );
				$sku     = $product ? $product->get_sku() : '';
				$price   = 0.0;
				if ( $product ) {
					$regular = (string) $product->get_regular_price();
					$price   = (float) ( '' !== $regular ? $regular : $product->get_price() );
				}
				$subtotal  = $price * $qty;
				$original_total += $subtotal;
				$books[] = array(
					'id'    => $prod_id,
					'name'  => $name,
					'sku'   => $sku,
					'price' => round( $price, $decimals ),
					'qty'   => $qty,
					'sum'   => round( $subtotal, $decimals ),
				);
			}
			$original_total = round( $original_total, $decimals );
		}

		// Precio del paquete (feria) pagado: importe de la linea del pack.
		$pack_paid = null;
		foreach ( (array) $order->get_items( 'line_item' ) as $item ) {
			$is_pack = (int) $item->get_meta( self::META_PKG ) === $pid;
			if ( ! $is_pack ) {
				$prod = $item->get_product();
				$is_pack = $prod && (int) $prod->get_meta( self::META_PRODUCT ) === $pid;
			}
			if ( $pid && $is_pack ) {
				$pack_paid = (float) $item->get_total();
				break;
			}
		}
		$pack_list = $package && isset( $package->precio ) ? (float) $package->precio : null;
		if ( null === $pack_paid ) {
			$pack_paid = null !== $pack_list ? $pack_list : null;
		}

		// Descuento de la feria: suma original - precio del pack pagado.
		$discount = null;
		if ( null !== $original_total && null !== $pack_paid ) {
			$discount = round( $original_total - $pack_paid, $decimals );
		} elseif ( null !== $original_total && null !== $pack_list ) {
			$discount = round( $original_total - $pack_list, $decimals );
		}

		$delivery   = round( (float) $order->get_shipping_total(), $decimals ); // delivery en otra columna
		$total_paid = round( (float) $order->get_total(), $decimals );

		return array(
			'package_id'     => $pid,
			'package_name'   => $package && isset( $package->nombre ) ? (string) $package->nombre : '',
			'code'           => (string) $order->get_meta( self::META_CODE ),
			'familia'        => (string) $order->get_meta( '_feria_familia' ),
			'alumno'         => (string) $order->get_meta( '_feria_alumno' ),
			'colegio_id'     => (int) $order->get_meta( '_feria_colegio_id' ),
			'colegio'        => $package && isset( $package->colegio_nombre ) ? (string) $package->colegio_nombre : '',
			'currency'       => $currency,
			'decimals'       => $decimals,
			'books'          => $books,
			'original_total' => $original_total,   // suma de todos los libros del pack
			'pack_list'      => null !== $pack_list ? round( $pack_list, $decimals ) : null,
			'pack_paid'      => null !== $pack_paid ? round( $pack_paid, $decimals ) : null,
			'discount'       => $discount,         // descuento x la feria
			'delivery'       => $delivery,         // delivery en otra columna
			'total_paid'     => $total_paid,       // total que se paga
		);
	}

	/* ------------------------------------------------------------------ */
	/* Render HTML (detalle del pedido)                                   */
	/* ------------------------------------------------------------------ */

	public static function render_order_html( $order ) {
		$b = self::breakdown( $order );
		if ( ! $b ) {
			return '';
		}

		$money = static function ( $amount ) use ( $b ) {
			if ( null === $amount ) {
				return '—';
			}
			return wp_kses_post( wc_price( $amount, array( 'currency' => $b['currency'] ) ) );
		};

		$html = '';

		// Cabecera feria.
		$html .= '<p class="oh-muted">';
		$html .= '<strong>' . esc_html__( 'Feria Escolar Virtual', 'orderhub' ) . '</strong>';
		if ( '' !== $b['package_name'] ) {
			$html .= ' · ' . esc_html__( 'Paquete:', 'orderhub' ) . ' ' . esc_html( $b['package_name'] );
		}
		if ( '' !== $b['code'] ) {
			$html .= ' · ' . esc_html__( 'Código:', 'orderhub' ) . ' ' . esc_html( $b['code'] );
		}
		if ( '' !== $b['colegio'] ) {
			$html .= ' · ' . esc_html__( 'Colegio:', 'orderhub' ) . ' ' . esc_html( $b['colegio'] );
		}
		$html .= '</p>';

		// Tabla 1: precio original por producto del pack.
		if ( ! empty( $b['books'] ) ) {
			$html .= '<div class="oh-table-wrap"><table class="oh-table oh-feria-books">';
			$html .= '<thead><tr><th>' . esc_html__( 'Producto del paquete', 'orderhub' ) . '</th><th>' . esc_html__( 'SKU', 'orderhub' ) . '</th>'
				. '<th class="oh-num">' . esc_html__( 'Precio original', 'orderhub' ) . '</th><th class="oh-num">' . esc_html__( 'Cantidad', 'orderhub' ) . '</th>'
				. '<th class="oh-num">' . esc_html__( 'Subtotal original', 'orderhub' ) . '</th></tr></thead><tbody>';
			foreach ( $b['books'] as $book ) {
				$html .= '<tr><td>' . esc_html( $book['name'] ) . '</td><td>' . esc_html( $book['sku'] ) . '</td>'
					. '<td class="oh-num">' . $money( $book['price'] ) . '</td><td class="oh-num">' . esc_html( (string) $book['qty'] ) . '</td>'
					. '<td class="oh-num">' . $money( $book['sum'] ) . '</td></tr>';
			}
			$html .= '</tbody></table></div>';
		}

		// Tabla 2: resumen. suma en una fila, descuento en otra, delivery en otra COLUMNA.
		$html .= '<div class="oh-table-wrap"><table class="oh-table oh-feria-summary">';
		$html .= '<thead><tr><th>' . esc_html__( 'Concepto', 'orderhub' ) . '</th>'
			. '<th class="oh-num">' . esc_html__( 'Original', 'orderhub' ) . '</th>'
			. '<th class="oh-num">' . esc_html__( 'Descuento', 'orderhub' ) . '</th>'
			. '<th class="oh-num">' . esc_html__( 'Pagado', 'orderhub' ) . '</th>'
			. '<th class="oh-num">' . esc_html__( 'Delivery', 'orderhub' ) . '</th>'
			. '<th class="oh-num">' . esc_html__( 'Total', 'orderhub' ) . '</th></tr></thead><tbody>';

		// Fila: suma de todos los libros del pack.
		$html .= '<tr><td><strong>' . esc_html__( 'Suma del paquete (original)', 'orderhub' ) . '</strong></td>'
			. '<td class="oh-num"><strong>' . $money( $b['original_total'] ) . '</strong></td><td></td><td></td><td></td><td></td></tr>';

		// Fila: descuento de la feria.
		$html .= '<tr><td>' . esc_html__( 'Descuento de la feria', 'orderhub' ) . '</td><td></td>'
			. '<td class="oh-num">' . $money( $b['discount'] ) . '</td><td></td><td></td><td></td></tr>';

		// Fila: precio del paquete (feria).
		$html .= '<tr><td>' . esc_html__( 'Paquete feria (precio pagado)', 'orderhub' ) . '</td><td></td><td></td>'
			. '<td class="oh-num">' . $money( $b['pack_paid'] ) . '</td><td></td><td></td></tr>';

		// Fila: delivery en otra columna.
		$html .= '<tr><td>' . esc_html__( 'Delivery', 'orderhub' ) . '</td><td></td><td></td><td></td>'
			. '<td class="oh-num">' . $money( $b['delivery'] ) . '</td><td></td></tr>';

		// Fila: total pagado.
		$html .= '<tr><td><strong>' . esc_html__( 'TOTAL PAGADO', 'orderhub' ) . '</strong></td><td></td><td></td><td></td><td></td>'
			. '<td class="oh-num"><strong>' . $money( $b['total_paid'] ) . '</strong></td></tr>';

		$html .= '</tbody></table></div>';

		return apply_filters( 'orderhub_feria_breakdown_html', $html, $b, $order );
	}
}
