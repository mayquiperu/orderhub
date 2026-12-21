<?php
defined( 'ABSPATH' ) || exit;

/**
 * Notificaciones por correo por etapa de OrderHub.
 *
 * Configurable desde la sección Configuración: logo, pie, y por cada etapa
 * (Recibido, En preparación, En camino, Entregado) el asunto y el cuerpo.
 *
 * Shortcodes disponibles en asunto/cuerpo/pie:
 *  {customer_name} {customer_first_name} {customer_last_name}
 *  {customer_email} {order_number} {order_date} {order_total}
 *  {order_items} {order_items_table} {shipping_address} {billing_address}
 *  {payment_method} {shipping_method} {stage_name} {site_name} {site_url}
 *  {order_notes}
 */
class OrderHub_Mailer {
	const OPTION = 'orderhub_email_settings';

	/** Ventana (segundos) para considerar que la etapa ya fue notificada. */
	const DUPLICATE_WINDOW = 1800;

	/** Meta del pedido con las etapas ya notificadas (evita correos duplicados). */
	const META_NOTIFIED = '_orderhub_stage_notified';

	public static function defaults() {
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		return array(
			'enabled'    => 1,
			'logo_url'   => '',
			'footer'     => $site . "\n" . home_url( '/' ),
			'from_name'  => $site,
			'from_email' => get_option( 'admin_email' ),
			// 'wc_override' : 'no' = dejar WooCommerce como está,
			//                 'design' = forzar el diseño de OrderHub,
			//                 'only'    = solo los correos de OrderHub.
			'wc_override' => 'design',
			'stages'     => array(
				'recibido' => array(
					'enabled' => 1,
					'subject' => 'Recibimos tu pedido #{order_number} - {site_name}',
					'body'    => "Hola {customer_first_name},\n\nRecibimos tu pedido #{order_number}. Ya lo estamos revisando y te avisaremos cuando pase a preparación.\n\n{order_items_table}\n\nTotal: {order_total}\n\nGracias por tu compra.\n{site_name}",
				),
				'preparacion' => array(
					'enabled' => 1,
					'subject' => 'Tu pedido #{order_number} está en preparación',
					'body'    => "Hola {customer_first_name},\n\nTu pedido #{order_number} ya está en preparación. Estamos alistando tus productos.\n\n{order_items_table}\n\nTe avisaremos cuando vaya en camino.",
				),
				'camino' => array(
					'enabled' => 1,
					'subject' => 'Tu pedido #{order_number} va en camino',
					'body'    => "Hola {customer_first_name},\n\nTu pedido #{order_number} ya va en camino.\n\nDirección de entrega:\n{shipping_address}\n\n{order_items_table}\n\n¡Pronto llega!",
				),
				'entregado' => array(
					'enabled' => 1,
					'subject' => 'Tu pedido #{order_number} fue entregado',
					'body'    => "Hola {customer_first_name},\n\nTu pedido #{order_number} fue entregado.\n\n{order_items_table}\n\nGracias por comprar en {site_name}.",
				),
			),
		);
	}

	public static function get_settings() {
		$saved    = get_option( self::OPTION, array() );
		$defaults = self::defaults();
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		$settings = wp_parse_args( $saved, $defaults );
		// merge stages per-stage
		$settings['stages'] = array();
		$saved_stages = isset( $saved['stages'] ) && is_array( $saved['stages'] ) ? $saved['stages'] : array();
		foreach ( $defaults['stages'] as $slug => $def ) {
			$one = isset( $saved_stages[ $slug ] ) && is_array( $saved_stages[ $slug ] ) ? $saved_stages[ $slug ] : array();
			$settings['stages'][ $slug ] = wp_parse_args( $one, $def );
		}
		// normalize
		$settings['enabled']    = ! empty( $settings['enabled'] ) ? 1 : 0;
		if ( ! isset( $settings['wc_override'] ) || ! in_array( $settings['wc_override'], array( 'no', 'design', 'only' ), true ) ) {
			$settings['wc_override'] = 'design';
		}
		$settings['logo_url']   = is_string( $settings['logo_url'] ) ? $settings['logo_url'] : '';
		$settings['footer']     = is_string( $settings['footer'] ) ? $settings['footer'] : $defaults['footer'];
		$settings['from_name']  = is_string( $settings['from_name'] ) ? $settings['from_name'] : $defaults['from_name'];
		$settings['from_email'] = is_string( $settings['from_email'] ) ? $settings['from_email'] : $defaults['from_email'];
		return $settings;
	}

	public static function save_settings( $raw ) {
		$current  = self::get_settings();
		$defaults = self::defaults();
		$clean    = array();

		$clean['enabled']    = empty( $raw['enabled'] ) ? 0 : 1;
		$clean['wc_override'] = isset( $raw['wc_override'] ) && in_array( $raw['wc_override'], array( 'no', 'design', 'only' ), true ) ? $raw['wc_override'] : 'design';
		$clean['logo_url']   = isset( $raw['logo_url'] ) ? esc_url_raw( trim( (string) $raw['logo_url'] ) ) : $current['logo_url'];
		$clean['footer']     = isset( $raw['footer'] ) ? sanitize_textarea_field( (string) $raw['footer'] ) : $current['footer'];
		$clean['from_name']  = isset( $raw['from_name'] ) ? sanitize_text_field( (string) $raw['from_name'] ) : $current['from_name'];
		$clean['from_email'] = isset( $raw['from_email'] ) ? sanitize_email( (string) $raw['from_email'] ) : $current['from_email'];
		if ( '' === $clean['from_name'] ) {
			$clean['from_name'] = $defaults['from_name'];
		}
		if ( '' === $clean['from_email'] ) {
			$clean['from_email'] = $defaults['from_email'];
		}

		$clean['stages'] = array();
		$raw_stages = isset( $raw['stages'] ) && is_array( $raw['stages'] ) ? $raw['stages'] : array();
		foreach ( $defaults['stages'] as $slug => $def ) {
			$one = isset( $raw_stages[ $slug ] ) && is_array( $raw_stages[ $slug ] ) ? $raw_stages[ $slug ] : array();
			$clean['stages'][ $slug ] = array(
				'enabled' => empty( $one['enabled'] ) ? 0 : 1,
				'subject' => isset( $one['subject'] ) ? sanitize_text_field( (string) $one['subject'] ) : $def['subject'],
				'body'    => isset( $one['body'] ) ? wp_kses_post( (string) $one['body'] ) : $def['body'],
			);
			if ( '' === trim( $clean['stages'][ $slug ]['subject'] ) ) {
				$clean['stages'][ $slug ]['subject'] = $def['subject'];
			}
			if ( '' === trim( $clean['stages'][ $slug ]['body'] ) ) {
				$clean['stages'][ $slug ]['body'] = $def['body'];
			}
		}

		update_option( self::OPTION, $clean );
		return $clean;
	}

	/* ---------------------------------------------------------------------
	 * Integración con los correos de WooCommerce
	 * ------------------------------------------------------------------ */

	/**
	 * Correos de WooCommerce que pertenecen al cliente y tienen etapa propia.
	 */
	const WC_EMAIL_STAGES = array(
		'customer_on_hold_order'    => 'recibido',
		'customer_processing_order' => 'preparacion',
		'customer_shipped_order'    => 'camino',
		'customer_completed_order'  => 'entregado',
	);

	/** Estados de WooCommerce que equivalen a una etapa de OrderHub. */
	const WC_STATUS_STAGES = array(
		'on-hold'   => 'recibido',
		'pending'   => 'recibido',
		'processing' => 'preparacion',
		'shipped'   => 'camino',
		'completed' => 'entregado',
	);

	/**
	 * Registra los hooks que conectan la configuración con los correos de WooCommerce.
	 */
	public static function register() {
		add_action( 'init', array( __CLASS__, 'register_wc_hooks' ), 20 );
	}

	public static function register_wc_hooks() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		$mode = self::get_settings()['wc_override'];

		// Anti-duplicado: si OrderHub ya notificó esa etapa hace poco,
		// WooCommerce no vuelve a enviar su correo.
		foreach ( array_keys( self::WC_EMAIL_STAGES ) as $email_id ) {
			add_filter( 'woocommerce_email_enabled_' . $email_id, array( __CLASS__, 'filter_email_enabled' ), 999, 3 );
		}

		if ( 'only' === $mode ) {
			// Solo los correos de OrderHub: se apagan los de cliente de WooCommerce.
			foreach ( array_keys( self::WC_EMAIL_STAGES ) as $email_id ) {
				add_filter( 'woocommerce_email_enabled_' . $email_id, '__return_false', 999 );
			}
			// Pero si cambia el estado del pedido, se avisa con el correo de la etapa.
			add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'on_status_changed' ), 20, 4 );
			return;
		}

		if ( 'design' !== $mode ) {
			return;
		}

		// Forzar el diseño de OrderHub en los correos que envía WooCommerce.
		add_filter( 'woocommerce_email_header_image_url', array( __CLASS__, 'filter_header_image_url' ), 999, 1 );
		add_filter( 'woocommerce_email_footer_text', array( __CLASS__, 'filter_footer_text' ), 999, 2 );
		add_filter( 'woocommerce_email_styles', array( __CLASS__, 'filter_email_styles' ), 999, 2 );
		add_filter( 'woocommerce_email_content_type', array( __CLASS__, 'filter_content_type' ), 999, 2 );
		add_filter( 'woocommerce_mail_callback_params', array( __CLASS__, 'filter_mail_params' ), 999, 2 );
	}

	/**
	 * Logo de la cabecera del correo = el logo configurado en OrderHub.
	 */
	public static function filter_header_image_url( $url ) {
		$settings = self::get_settings();
		if ( ! empty( $settings['logo_url'] ) ) {
			return $settings['logo_url'];
		}
		return $url;
	}

	/**
	 * Pie del correo = el texto configurado en OrderHub.
	 */
	public static function filter_footer_text( $text, $email = null ) {
		$settings = self::get_settings();
		if ( '' === trim( (string) $settings['footer'] ) ) {
			return $text;
		}
		return $settings['footer'];
	}

	/**
	 * Estilos de marca para que el correo se vea como el diseño de OrderHub.
	 */
	public static function filter_email_styles( $css, $email = null ) {
		$css .= "\n" . self::brand_css();
		return $css;
	}

	/**
	 * Fuerza el envío en HTML cuando el correo corresponde a un pedido.
	 */
	public static function filter_content_type( $content_type, $email = null ) {
		if ( 'text/html' !== $content_type && self::email_order( $email ) ) {
			return 'text/html';
		}
		return $content_type;
	}

	/**
	 * Sustituye asunto, contenido y cabeceras por los de OrderHub.
	 *
	 * @param array $params  Parámetros de wp_mail: to, subject, message, headers, attachments.
	 * @param mixed $email   Objeto WC_Email.
	 */
	public static function filter_mail_params( $params, $email = null ) {
		$settings = self::get_settings();
		$order    = self::email_order( $email );

		if ( ! $order || empty( $settings['enabled'] ) || 'design' !== $settings['wc_override'] ) {
			return $params;
		}

		$email_id = is_object( $email ) && isset( $email->id ) ? (string) $email->id : '';
		$stage    = self::stage_for_email( $email_id, $order );
		$cfg      = isset( $settings['stages'][ $stage ] ) ? $settings['stages'][ $stage ] : null;

		if ( ! $cfg || empty( $cfg['enabled'] ) ) {
			return $params;
		}

		$subject = self::replace_shortcodes( $cfg['subject'], $order, $stage, false );
		$body    = self::replace_shortcodes( $cfg['body'], $order, $stage, true );
		$html    = self::wrap_html( $subject, $body, $settings, $order, $stage );

		$params[1] = $subject;
		$params[2] = $html;
		$params[3] = self::ensure_html_header( isset( $params[3] ) ? (array) $params[3] : array() );

		// Marca la etapa como notificada: el correo propio de OrderHub no se repetirá.
		$notified = $order->get_meta( self::META_NOTIFIED, true );
		$notified = is_array( $notified ) ? $notified : array();
		$notified[ $stage ] = time();
		$order->update_meta_data( self::META_NOTIFIED, $notified );
		$order->save();

		return $params;
	}

	/**
	 * Cambio de estado de WooCommerce: avisa con el correo de la etapa
	 * equivalente (solo en el modo «solo los correos de OrderHub»).
	 */
	public static function on_status_changed( $order_id, $from_status, $to_status, $order = null ) {
		$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		$status = is_string( $to_status ) ? $to_status : ( $order->get_status() );
		$stage  = isset( self::WC_STATUS_STAGES[ $status ] ) ? self::WC_STATUS_STAGES[ $status ] : '';
		if ( ! $stage ) {
			return;
		}
		// Si OrderHub ya notificó esa etapa, no se repite.
		$notified = $order->get_meta( self::META_NOTIFIED, true );
		if ( is_array( $notified ) && isset( $notified[ $stage ] ) && ( time() - (int) $notified[ $stage ] ) < self::DUPLICATE_WINDOW ) {
			return;
		}
		self::maybe_notify_stage( $order, $stage );
	}

	/**
	 * Evita el correo duplicado de WooCommerce cuando OrderHub ya notificó la etapa.
	 */
	public static function filter_email_enabled( $enabled, $order = null, $email = null ) {
		if ( ! $order instanceof WC_Order ) {
			return $enabled;
		}
		$email_id = is_object( $email ) && isset( $email->id ) ? (string) $email->id : '';
		$stage    = self::stage_for_email( $email_id, $order );
		$notified = $order->get_meta( self::META_NOTIFIED, true );
		if ( is_array( $notified ) && isset( $notified[ $stage ] ) && ( time() - (int) $notified[ $stage ] ) < self::DUPLICATE_WINDOW ) {
			return false;
		}
		return $enabled;
	}

	/**
	 * Etapa que corresponde a un correo de WooCommerce.
	 */
	private static function stage_for_email( $email_id, $order ) {
		if ( isset( self::WC_EMAIL_STAGES[ $email_id ] ) ) {
			return self::WC_EMAIL_STAGES[ $email_id ];
		}
		return OrderHub_Stages::get( $order );
	}

	/**
	 * Pedido asociado al correo (solo si es un correo de cliente).
	 */
	private static function email_order( $email ) {
		if ( ! is_object( $email ) ) {
			return null;
		}
		if ( isset( $email->object ) && is_a( $email->object, 'WC_Order' ) ) {
			return $email->object;
		}
		return null;
	}

	/**
	 * Asegura la cabecera Content-Type: text/html.
	 */
	private static function ensure_html_header( array $headers ): array {
		$found = false;
		foreach ( $headers as $header ) {
			if ( is_string( $header ) && false !== stripos( $header, 'content-type:' ) ) {
				$found = true;
				if ( false === stripos( $header, 'text/html' ) ) {
					$headers = array_map(
						static function ( $h ) {
							return is_string( $h ) && false !== stripos( $h, 'content-type:' ) ? 'Content-Type: text/html; charset=UTF-8' : $h;
						},
						$headers
					);
				}
			}
		}
		if ( ! $found ) {
			$headers[] = 'Content-Type: text/html; charset=UTF-8';
		}
		return $headers;
	}

	/**
	 * CSS de marca para los correos de WooCommerce.
	 */
	private static function brand_css() {
		return '
		body{background:#f4f6f9 !important;}
		#header_container{background:#14315c !important;padding:22px 28px !important;border-radius:12px 12px 0 0 !important;}
		#header_container h1{color:#ffffff !important;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Arial,sans-serif !important;font-size:22px !important;margin:0 !important;}
		#header_container a{color:#ffffff !important;text-decoration:none !important;}
		#content{background:#ffffff !important;padding:26px 28px !important;border-radius:0 0 12px 12px !important;}
		#footer_container{background:#f9fafb !important;padding:16px 28px !important;border-top:1px solid #e3e8ef !important;color:#6b7280 !important;font-size:12px !important;}
		#footer_container p{margin:0 !important;}
		.email-introduction{color:#1f2937 !important;}
		h2{color:#14315c !important;}
		.order-table{border-color:#e3e8ef !important;}
		';
	}

	/**
	 * Envía la notificación de una etapa, si está activa.
	 */
	public static function maybe_notify_stage( $order, $stage, $force = false ) {
		$order = is_numeric( $order ) ? wc_get_order( $order ) : $order;
		if ( ! $order || ! is_a( $order, 'WC_Order' ) ) {
			return false;
		}
		$stage = sanitize_key( (string) $stage );
		$settings = self::get_settings();
		if ( empty( $settings['enabled'] ) ) {
			return false;
		}
		if ( ! isset( $settings['stages'][ $stage ] ) ) {
			return false;
		}
		$cfg = $settings['stages'][ $stage ];
		if ( empty( $cfg['enabled'] ) && ! $force ) {
			return false;
		}

		// No repetir si esa etapa ya se notificó hace poco (evita duplicados
		// cuando se cambia estado y etapa a la vez).
		$notified = $order->get_meta( self::META_NOTIFIED, true );
		if ( ! $force && is_array( $notified ) && isset( $notified[ $stage ] ) && ( time() - (int) $notified[ $stage ] ) < self::DUPLICATE_WINDOW ) {
			return false;
		}

		$to = $order->get_billing_email();
		if ( ! $to || ! is_email( $to ) ) {
			return false;
		}

		$subject = self::replace_shortcodes( $cfg['subject'], $order, $stage, false );
		$body    = self::replace_shortcodes( $cfg['body'], $order, $stage, true );
		$html    = self::wrap_html( $subject, $body, $settings, $order, $stage );

		$headers = array( 'Content-Type: text/html; charset=UTF-8' );
		$from_name  = self::replace_shortcodes( $settings['from_name'], $order, $stage, false );
		$from_email = sanitize_email( $settings['from_email'] );
		if ( $from_name && $from_email && is_email( $from_email ) ) {
			$headers[] = 'From: ' . $from_name . ' <' . $from_email . '>';
			$headers[] = 'Reply-To: ' . $from_name . ' <' . $from_email . '>';
		}

		$sent = wp_mail( $to, $subject, $html, $headers );

		// Marca la etapa como notificada para no duplicar con WooCommerce.
		if ( $sent ) {
			$notified = $order->get_meta( self::META_NOTIFIED, true );
			$notified = is_array( $notified ) ? $notified : array();
			$notified[ $stage ] = time();
			$order->update_meta_data( self::META_NOTIFIED, $notified );
			$order->save();
		}

		// Nota interna para trazabilidad.
		if ( $sent ) {
			$note = sprintf(
				/* translators: 1: stage name, 2: email */
				__( '[OrderHub] Correo de etapa "%1$s" enviado a %2$s.', 'orderhub' ),
				OrderHub_Stages::label( $stage ),
				$to
			);
			$order->add_order_note( $note, false, true );
		}

		return $sent;
	}

	public static function replace_shortcodes( $text, $order, $stage, $html = true ) {
		$text = (string) $text;
		$replacements = self::replacements( $order, $stage, $html );
		return strtr( $text, $replacements );
	}

	public static function replacements( $order, $stage, $html = true ) {
		$first = $order->get_billing_first_name();
		$last  = $order->get_billing_last_name();
		$name  = trim( $first . ' ' . $last );
		if ( '' === $name ) {
			$name = __( 'cliente', 'orderhub' );
		}
		$date = $order->get_date_created() ? $order->get_date_created()->date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) : '';

		$shipping = $order->get_formatted_shipping_address() ? $order->get_formatted_shipping_address() : $order->get_formatted_billing_address();
		$map = array(
			'{customer_name}'       => $name,
			'{customer_first_name}' => $first ? $first : $name,
			'{customer_last_name}'  => $last,
			'{customer_email}'      => $order->get_billing_email(),
			'{order_number}'        => OrderHub_Plugin::order_number( $order ),
			'{order_date}'          => $date,
			'{order_total}'         => wp_strip_all_tags( $order->get_formatted_order_total() ),
			'{order_items}'         => self::items_plain( $order ),
			'{order_items_table}'   => self::items_table( $order ),
			'{shipping_address}'    => self::one_line_address( $shipping ),
			'{billing_address}'     => self::one_line_address( $order->get_formatted_billing_address() ),
			'{payment_method}'      => $order->get_payment_method_title(),
			'{shipping_method}'     => $order->get_shipping_method(),
			'{stage_name}'          => OrderHub_Stages::label( $stage ),
			'{site_name}'           => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'{site_url}'            => home_url( '/' ),
			'{order_notes}'         => $order->get_customer_note(),
		);

		$out = array();
		foreach ( $map as $key => $value ) {
			$value = (string) $value;
			if ( '{order_items_table}' === $key ) {
				$out[ $key ] = $value; // HTML de tabla ya construido.
			} elseif ( $html ) {
				$out[ $key ] = esc_html( $value );
			} else {
				$out[ $key ] = $value;
			}
		}
		return $out;
	}

	private static function one_line_address( $formatted ) {
		$formatted = str_replace( array( '<br/>', '<br />', '<br>', "\n", "\r" ), ', ', (string) $formatted );
		$formatted = wp_strip_all_tags( $formatted );
		$formatted = preg_replace( '/\s+/', ' ', $formatted );
		$formatted = preg_replace( '/(,\s*)+/', ', ', $formatted );
		return trim( $formatted, " ,\t\n\r\0\x0B" );
	}

	private static function items_plain( $order ) {
		$lines = array();
		foreach ( $order->get_items() as $item ) {
			$lines[] = $item->get_name() . ' x' . $item->get_quantity();
		}
		return implode( ', ', $lines );
	}

	private static function items_table( $order ) {
		$rows = '';
		foreach ( $order->get_items() as $item ) {
			$rows .= '<tr>';
			$rows .= '<td style="padding:8px;border-bottom:1px solid #e5e7eb;">' . esc_html( $item->get_name() ) . '</td>';
			$rows .= '<td style="padding:8px;border-bottom:1px solid #e5e7eb;text-align:center;">' . esc_html( $item->get_quantity() ) . '</td>';
			$rows .= '<td style="padding:8px;border-bottom:1px solid #e5e7eb;text-align:right;">' . wp_kses_post( $order->get_formatted_line_subtotal( $item ) ) . '</td>';
			$rows .= '</tr>';
		}
		if ( '' === $rows ) {
			$rows = '<tr><td colspan="3" style="padding:8px;">' . esc_html__( 'Sin productos', 'orderhub' ) . '</td></tr>';
		}
		return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:12px 0;font-size:14px;">'
			. '<thead><tr>'
			. '<th align="left" style="padding:8px;border-bottom:2px solid #14315c;color:#14315c;">' . esc_html__( 'Producto', 'orderhub' ) . '</th>'
			. '<th align="center" style="padding:8px;border-bottom:2px solid #14315c;color:#14315c;">' . esc_html__( 'Cant.', 'orderhub' ) . '</th>'
			. '<th align="right" style="padding:8px;border-bottom:2px solid #14315c;color:#14315c;">' . esc_html__( 'Total', 'orderhub' ) . '</th>'
			. '</tr></thead><tbody>' . $rows . '</tbody></table>';
	}

	public static function wrap_html( $subject, $body, $settings, $order = null, $stage = '' ) {
		$logo   = ! empty( $settings['logo_url'] ) ? esc_url( $settings['logo_url'] ) : '';
		$footer = isset( $settings['footer'] ) ? (string) $settings['footer'] : '';
		if ( $order ) {
			$footer = self::replace_shortcodes( $footer, $order, $stage, false );
		}
		$footer = nl2br( esc_html( $footer ) );

		// Body: allow safe HTML; also convert plain newlines to paragraphs/line breaks.
		// Los saltos de línea se aplican siempre (salvo que el texto ya traiga
		// etiquetas de párrafo o <br>), para que el texto no quede pegado.
		$body_html = wp_kses_post( (string) $body );
		if ( false === strpos( $body_html, '<p' ) && false === strpos( $body_html, '<br' ) ) {
			$body_html = nl2br( $body_html );
		}

		$site = esc_html( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) );
		$logo_html = $logo
			? '<img src="' . $logo . '" alt="' . $site . '" style="max-height:64px;max-width:220px;height:auto;display:block;margin:0 auto;" />'
			: '<div style="font-size:22px;font-weight:700;color:#14315c;">' . $site . '</div>';

		$preheader = esc_html( wp_trim_words( wp_strip_all_tags( $subject ), 18, '' ) );

		return '<!doctype html><html><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
			. '<title>' . esc_html( $subject ) . '</title></head>'
			. '<body style="margin:0;padding:0;background:#f4f6f9;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">'
			. '<div style="display:none;max-height:0;overflow:hidden;">' . $preheader . '</div>'
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6f9;padding:24px 12px;">'
			. '<tr><td align="center">'
			. '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;background:#ffffff;border-radius:10px;overflow:hidden;border:1px solid #e5e7eb;">'
			. '<tr><td style="background:#ffffff;padding:24px 28px;text-align:center;border-bottom:3px solid #f4761f;">' . $logo_html . '</td></tr>'
			. '<tr><td style="padding:28px;font-size:15px;line-height:1.7;color:#1f2937;">' . $body_html . '</td></tr>'
			. '<tr><td style="padding:18px 28px;background:#f9fafb;border-top:1px solid #e5e7eb;font-size:12px;line-height:1.6;color:#6b7280;text-align:center;">' . $footer . '</td></tr>'
			. '</table>'
			. '<div style="max-width:600px;margin:10px auto 0;font-size:11px;color:#9ca3af;text-align:center;">OrderHub · by mayquiperu</div>'
			. '</td></tr></table></body></html>';
	}

	public static function shortcode_help() {
		return array(
			'{customer_name}'       => __( 'Nombre completo del cliente', 'orderhub' ),
			'{customer_first_name}' => __( 'Nombre del cliente', 'orderhub' ),
			'{customer_last_name}'  => __( 'Apellido del cliente', 'orderhub' ),
			'{customer_email}'      => __( 'Email del cliente', 'orderhub' ),
			'{order_number}'        => __( 'Número de pedido', 'orderhub' ),
			'{order_date}'          => __( 'Fecha del pedido', 'orderhub' ),
			'{order_total}'         => __( 'Total del pedido', 'orderhub' ),
			'{order_items}'         => __( 'Productos (lista en texto)', 'orderhub' ),
			'{order_items_table}'   => __( 'Productos (tabla con cantidad y precio)', 'orderhub' ),
			'{shipping_address}'    => __( 'Dirección de envío', 'orderhub' ),
			'{billing_address}'     => __( 'Dirección de facturación', 'orderhub' ),
			'{payment_method}'      => __( 'Método de pago', 'orderhub' ),
			'{shipping_method}'     => __( 'Método de envío', 'orderhub' ),
			'{stage_name}'          => __( 'Nombre de la etapa', 'orderhub' ),
			'{site_name}'           => __( 'Nombre de la tienda', 'orderhub' ),
			'{site_url}'            => __( 'URL de la tienda', 'orderhub' ),
			'{order_notes}'         => __( 'Nota del cliente en el pedido', 'orderhub' ),
		);
	}
}
