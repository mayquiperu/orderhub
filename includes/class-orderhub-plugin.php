<?php
defined( 'ABSPATH' ) || exit;

class OrderHub_Plugin {
	const PAGE_OPT = 'orderhub_page_id';
	const PER_PAGE = 'orderhub_per_page';

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'init', array( $this, 'register_shortcode' ) );
		add_action( 'init', array( $this, 'register_assets' ) );
		OrderHub_Mailer::register();
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend' ) );
		// Clase de body para que el panel se pinte a todo el ancho (ver panel.css).
		add_filter( 'body_class', array( $this, 'add_panel_body_class' ) );

		// Seguridad: los usuarios del panel no entran a wp-admin.
		add_action( 'admin_init', array( $this, 'restrict_admin' ) );
		add_filter( 'show_admin_bar', array( $this, 'maybe_hide_admin_bar' ) );

		// Sesión / pedidos.
		add_action( 'admin_post_nopriv_orderhub_login', array( $this, 'handle_login' ) );
		add_action( 'admin_post_orderhub_login', array( $this, 'handle_login' ) );
		add_action( 'admin_post_orderhub_logout', array( $this, 'handle_logout' ) );
		add_action( 'admin_post_orderhub_export', array( $this, 'handle_export' ) );
		add_action( 'admin_post_orderhub_stage', array( $this, 'handle_stage' ) );
		add_action( 'admin_post_orderhub_bulk_stage', array( $this, 'handle_bulk_stage' ) );
		add_action( 'admin_post_orderhub_status', array( $this, 'handle_update_status' ) );
		add_action( 'admin_post_orderhub_note', array( $this, 'handle_add_note' ) );
		add_action( 'admin_post_orderhub_print', array( $this, 'handle_print' ) );

		// Secciones del panel (usuarios y configuración).
		add_action( 'admin_post_orderhub_panel', array( $this, 'handle_panel_actions' ) );

		// Entrada en el menú de wp-admin (solo administradores).
		add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );

		// Toda pedido nuevo arranca en la etapa "Recibido".
		add_action( 'woocommerce_new_order', array( $this, 'set_initial_stage' ), 10, 2 );

		// Compatibilidad con HPOS (custom order tables) de WooCommerce.
		add_action( 'before_woocommerce_init', array( $this, 'declare_hpos_compat' ) );
	}

	/* ---------- Setup ---------- */

	public function load_textdomain() {
		load_plugin_textdomain( 'orderhub', false, dirname( plugin_basename( ORDERHUB_FILE ) ) . '/languages' );
	}

	public function register_shortcode() {
		add_shortcode( 'orderhub', array( $this, 'render_panel' ) );
		// Compatibilidad con la version 1.0.
		add_shortcode( 'eureka_panel_pedidos', array( $this, 'render_panel' ) );
	}

	public function register_assets() {
		wp_register_style( 'orderhub', ORDERHUB_URL . 'assets/css/panel.css', array(), ORDERHUB_VERSION );
		wp_register_script( 'orderhub', ORDERHUB_URL . 'assets/js/panel.js', array(), ORDERHUB_VERSION, true );
	}

	public function enqueue_frontend() {
		if ( ! is_page() && ! is_singular() ) {
			return;
		}
		if ( $this->is_panel_view() || ( is_user_logged_in() && current_user_can( OrderHub_Roles::ACCESS ) ) ) {
			wp_enqueue_style( 'orderhub' );
			wp_enqueue_script( 'orderhub' );
		}
	}

	/**
	 * ¿Estamos en la página pública del panel (shortcode o página configurada)?
	 */
	private function is_panel_view() {
		global $post;
		$panel_page = (int) get_option( self::PAGE_OPT );
		$queried    = get_queried_object_id();

		$has_shortcode = $post && ( has_shortcode( $post->post_content, 'orderhub' ) || has_shortcode( $post->post_content, 'eureka_panel_pedidos' ) );
		$is_panel_page = $panel_page && (int) $queried === $panel_page;

		return (bool) ( $has_shortcode || $is_panel_page );
	}

	/**
	 * Marca la página del panel para que el CSS lo deje a todo el ancho.
	 *
	 * @param array $classes Clases del body.
	 * @return array
	 */
	public function add_panel_body_class( $classes ) {
		if ( $this->is_panel_view() ) {
			$classes[] = 'oh-panel-page';
		}
		return $classes;
	}

	public function declare_hpos_compat() {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', ORDERHUB_FILE, true );
		}
	}

	/* ---------- Permisos ---------- */

	/**
	 * Comprueba una capacidad de OrderHub (los administradores siempre pasan).
	 */
	public static function can( $cap ) {
		if ( ! is_user_logged_in() ) {
			return false;
		}
		return current_user_can( 'manage_options' ) || current_user_can( $cap );
	}

	public static function can_access() {
		return self::can( OrderHub_Roles::ACCESS );
	}

	/* ---------- Acceso compartido con Feria Escolar ---------- */

	/**
	 * Feria Escolar está activo y expone sus roles.
	 */
	public static function feria_available() {
		return class_exists( 'Feria_Roles' ) && method_exists( 'Feria_Roles', 'labels' );
	}

	/**
	 * Roles de Feria Escolar: slug => nombre visible.
	 */
	public static function feria_role_labels() {
		return self::feria_available() ? Feria_Roles::labels() : array();
	}

	/**
	 * Roles de Feria Escolar que tiene un usuario.
	 */
	public static function user_feria_roles( $user ) {
		if ( ! $user instanceof WP_User ) {
			return array();
		}
		$labels = self::feria_role_labels();
		$out    = array();
		foreach ( (array) $user->roles as $role ) {
			if ( isset( $labels[ $role ] ) ) {
				$out[ $role ] = $labels[ $role ];
			}
		}
		return $out;
	}

	/* ---------- Secciones del panel ---------- */

	/**
	 * Secciones visibles en el panel.
	 *
	 * @return array slug => [ label, cap ]
	 */
	public function get_sections() {
		return array(
			'pedidos'      => array(
				'label' => __( 'Pedidos', 'orderhub' ),
				'cap'   => OrderHub_Roles::ACCESS,
			),
			'ventas'       => array(
				'label' => __( 'Ventas', 'orderhub' ),
				'cap'   => OrderHub_Roles::ACCESS,
			),
			'reportes'     => array(
				'label' => __( 'Reportes', 'orderhub' ),
				'cap'   => OrderHub_Roles::EXPORT,
			),
			'inventario'   => array(
				'label' => __( 'Inventario', 'orderhub' ),
				'cap'   => OrderHub_Roles::ACCESS,
			),
			'descuentos'   => array(
				'label' => __( 'Códigos de descuento', 'orderhub' ),
				'cap'   => OrderHub_Roles::ACCESS,
			),
			// Usuarios se gestiona desde wp-admin (menú OrderHub), no desde el panel.
			'configuracion' => array(
				'label' => __( 'Configuración', 'orderhub' ),
				'cap'   => 'manage_options',
			),
		);
	}

	public function can_section( $slug ) {
		$sections = $this->get_sections();
		if ( ! isset( $sections[ $slug ] ) ) {
			return false;
		}
		return current_user_can( 'manage_options' ) || current_user_can( $sections[ $slug ]['cap'] );
	}

	private function current_section() {
		$raw      = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : '';
		$sections = $this->get_sections();
		$slug     = isset( $sections[ $raw ] ) ? $raw : 'pedidos';

		// Secciones reservadas a administradores: si el usuario no puede, se le avisa.
		if ( ! $this->can_section( $slug ) ) {
			return 'sin-permisos';
		}
		return $slug;
	}

	/* ---------- Acceso / URLs ---------- */

	public function get_panel_url() {
		$page_id = (int) get_option( self::PAGE_OPT );
		if ( $page_id && get_post_status( $page_id ) ) {
			$url = get_permalink( $page_id );
			if ( $url ) {
				return $url;
			}
		}
		return home_url( '/orderhub/' );
	}

	/**
	 * URL de una sección concreta del panel.
	 */
	public function get_section_url( $slug, $extra = array() ) {
		return add_query_arg( array_merge( array( 'section' => $slug ), $extra ), $this->get_panel_url() );
	}

	public function restrict_admin() {
		if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
			return;
		}
		if ( wp_doing_ajax() ) {
			return;
		}
		$script = isset( $_SERVER['PHP_SELF'] ) ? basename( sanitize_text_field( wp_unslash( $_SERVER['PHP_SELF'] ) ) ) : '';
		if ( in_array( $script, array( 'admin-post.php', 'admin-ajax.php', 'wp-login.php' ), true ) ) {
			return;
		}
		if ( current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( current_user_can( OrderHub_Roles::ACCESS ) ) {
			wp_safe_redirect( $this->get_panel_url() );
			exit;
		}
	}

	public function maybe_hide_admin_bar( $show ) {
		if ( current_user_can( OrderHub_Roles::ACCESS ) && ! current_user_can( 'manage_options' ) ) {
			return false;
		}
		return $show;
	}

	/* ---------- Menú de wp-admin ---------- */

	/**
	 * Entrada "OrderHub" en el menú lateral (solo administradores).
	 */
	public function register_admin_menu() {
		add_menu_page(
			__( 'OrderHub', 'orderhub' ),
			__( 'OrderHub', 'orderhub' ),
			'manage_options',
			'orderhub',
			array( $this, 'render_admin_page' ),
			'dashicons-clipboard',
			58
		);

		// La primera entrada del submenú la genera WP con el título del padre;
		// aquí se añade el acceso directo que saca del wp-admin al panel.
		add_submenu_page(
			'orderhub',
			__( 'Abrir el panel', 'orderhub' ),
			__( 'Abrir el panel', 'orderhub' ),
			'manage_options',
			'orderhub-open',
			array( $this, 'redirect_to_panel' )
		);
	}

	/**
	 * Submenú que lleva directamente al panel (fuera de wp-admin).
	 */
	public function redirect_to_panel() {
		wp_safe_redirect( $this->get_panel_url() );
		exit;
	}

	/**
	 * URL de la pestaña Usuarios dentro de wp-admin.
	 */
	public function admin_users_url( $extra = array() ) {
		return add_query_arg( array_merge( array( 'page' => 'orderhub', 'tab' => 'usuarios' ), $extra ), admin_url( 'admin.php' ) );
	}

	/**
	 * Hoja de estilo del panel también en la página de wp-admin.
	 */
	public function enqueue_admin_assets( $hook ) {
		if ( 'toplevel_page_orderhub' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'orderhub' );
		wp_enqueue_script( 'orderhub' );
	}

	/**
	 * Página de wp-admin: configuración del plugin con pestañas
	 * (Estado, Panel de Pedidos y Usuarios).
	 */
	public function render_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sin permisos.', 'orderhub' ) );
		}

		$panel_url   = $this->get_panel_url();
		$sections    = $this->get_sections();
		$role_labels = OrderHub_Roles::labels();
		$page_id     = (int) get_option( self::PAGE_OPT );
		$repo        = get_file_data( ORDERHUB_FILE, array( 'repo' => 'OrderHub Repo' ), false );
		$repo        = ! empty( $repo['repo'] ) ? trim( $repo['repo'] ) : '';
		$woo_active  = class_exists( 'WooCommerce' );
		$tab         = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'estado';
		$tabs        = array(
			'estado'   => __( 'Estado', 'orderhub' ),
			'panel'    => __( 'Panel de Pedidos', 'orderhub' ),
			'usuarios' => __( 'Usuarios', 'orderhub' ),
		);
		if ( ! isset( $tabs[ $tab ] ) ) {
			$tab = 'estado';
		}

		$section_icons = array(
			'pedidos'       => 'dashicons-list-view',
			'ventas'        => 'dashicons-chart-bar',
			'reportes'      => 'dashicons-download',
			'inventario'    => 'dashicons-archive',
			'configuracion' => 'dashicons-admin-settings',
		);
		?>
		<div class="wrap oh-admin-wrap">

			<header class="oh-admin-hero">
				<div class="oh-admin-hero-top">
					<div class="oh-admin-hero-brand">
						<span class="oh-admin-hero-logo">
							<img src="<?php echo esc_url( ORDERHUB_URL . 'assets/img/orderhub-logo.png' ); ?>" alt="OrderHub" />
						</span>
						<h1>OrderHub</h1>
					</div>
					<span class="oh-admin-hero-version">
						v<?php echo esc_html( ORDERHUB_VERSION ); ?> · <?php esc_html_e( 'creado por', 'orderhub' ); ?> <strong>mayquiperu</strong>
					</span>
				</div>
				<p class="oh-admin-hero-lead">
					<?php esc_html_e( 'Gestión de pedidos de WooCommerce: etapas, notificaciones, inventario y reportes. Todo configurable.', 'orderhub' ); ?>
				</p>
			</header>

			<?php if ( ! $woo_active ) : ?>
				<div class="notice notice-error"><p><?php esc_html_e( 'WooCommerce no está activo: el panel no podrá mostrar pedidos.', 'orderhub' ); ?></p></div>
			<?php endif; ?>

			<nav class="oh-admin-tabs">
				<?php foreach ( $tabs as $slug => $label ) : ?>
					<a class="oh-admin-tab<?php echo $slug === $tab ? ' is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( array( 'page' => 'orderhub', 'tab' => $slug ), admin_url( 'admin.php' ) ) ); ?>">
						<?php echo esc_html( $label ); ?>
					</a>
				<?php endforeach; ?>
			</nav>

			<?php
			if ( 'usuarios' === $tab ) {
				$this->render_admin_users_notice();
				$panel_users = get_users(
					array(
						'role__in' => array_keys( OrderHub_Roles::all() ),
						'orderby'  => 'display_name',
						'order'    => 'ASC',
					)
				);
				include ORDERHUB_PATH . 'templates/users.php';
			} elseif ( 'panel' === $tab ) {
				?>
				<section class="oh-card">
					<h3><?php esc_html_e( 'Panel de Pedidos', 'orderhub' ); ?></h3>
					<p class="oh-muted"><?php esc_html_e( 'Es la página pública (con login) donde trabaja el equipo. Debe contener el shortcode [orderhub].', 'orderhub' ); ?></p>
					<div class="oh-admin-cta">
						<a href="<?php echo esc_url( $panel_url ); ?>" class="oh-btn oh-btn-primary oh-btn-big" target="_blank" rel="noopener">
							<?php esc_html_e( 'Abrir el panel de pedidos', 'orderhub' ); ?> &rarr;
						</a>
						<code class="oh-admin-url"><?php echo esc_html( $panel_url ); ?></code>
					</div>
					<?php if ( $page_id && get_post( $page_id ) ) : ?>
						<p>
							<strong><?php esc_html_e( 'Página:', 'orderhub' ); ?></strong>
							<a href="<?php echo esc_url( get_edit_post_link( $page_id ) ); ?>"><?php echo esc_html( get_the_title( $page_id ) ); ?></a>
						</p>
					<?php endif; ?>
				</section>

				<section class="oh-card">
					<h3><?php esc_html_e( 'Secciones del panel', 'orderhub' ); ?></h3>
					<div class="oh-admin-sections">
						<?php foreach ( $sections as $slug => $data ) : ?>
							<a class="oh-admin-section" href="<?php echo esc_url( $this->get_section_url( $slug ) ); ?>" target="_blank" rel="noopener">
								<span class="dashicons <?php echo esc_attr( isset( $section_icons[ $slug ] ) ? $section_icons[ $slug ] : 'dashicons-admin-page' ); ?>"></span>
								<strong><?php echo esc_html( $data['label'] ); ?></strong>
								<small><?php echo esc_html( $this->admin_section_hint( $slug ) ); ?></small>
							</a>
						<?php endforeach; ?>
					</div>
				</section>
				<?php
			} else {
				?>
				<section class="oh-card">
					<h3><?php esc_html_e( 'Estado', 'orderhub' ); ?></h3>
					<table class="oh-admin-status">
						<tr><th><?php esc_html_e( 'Versión', 'orderhub' ); ?></th><td><?php echo esc_html( ORDERHUB_VERSION ); ?></td></tr>
						<tr><th><?php esc_html_e( 'Realizado por', 'orderhub' ); ?></th><td>mayquiperu</td></tr>
						<tr>
							<th><?php esc_html_e( 'Actualizaciones', 'orderhub' ); ?></th>
							<td>
								<?php if ( $repo ) : ?>
									<?php
									/* translators: %s: repositorio de GitHub */
									printf( esc_html__( 'GitHub (%s)', 'orderhub' ), '<code>' . esc_html( $repo ) . '</code>' );
									?>
								<?php else : ?>
									<?php esc_html_e( 'Desactivadas', 'orderhub' ); ?>
								<?php endif; ?>
							</td>
						</tr>
						<tr><th><?php esc_html_e( 'Shortcode', 'orderhub' ); ?></th><td><code>[orderhub]</code></td></tr>
					</table>
				</section>

				<section class="oh-card">
					<h3><?php esc_html_e( 'Configuración', 'orderhub' ); ?></h3>
					<p class="oh-muted"><?php esc_html_e( 'Los ajustes del panel (pedidos por página, página del shortcode y correos por etapa) se editan desde el propio panel.', 'orderhub' ); ?></p>
					<a href="<?php echo esc_url( $this->get_section_url( 'configuracion' ) ); ?>" class="oh-btn oh-btn-secondary" target="_blank" rel="noopener">
						<?php esc_html_e( 'Abrir configuración', 'orderhub' ); ?>
					</a>
				</section>
				<?php
			}
			?>

			<footer class="oh-footer oh-admin-footer">
				<span class="oh-footer-by"><?php esc_html_e( 'by mayquiperu', 'orderhub' ); ?></span>
				<span class="oh-footer-version">v<?php echo esc_html( ORDERHUB_VERSION ); ?></span>
			</footer>
		</div>
		<?php
	}

	/**
	 * Avisos tras crear/vincular/eliminar usuarios en wp-admin.
	 */
	private function render_admin_users_notice() {
		if ( empty( $_GET['oh_msg'] ) ) {
			return;
		}
		$raw = sanitize_text_field( wp_unslash( $_GET['oh_msg'] ) );
		$map = array(
			'created'       => __( 'Usuario creado correctamente.', 'orderhub' ),
			'linked'        => __( 'La cuenta ya existía: se vinculó el acceso a OrderHub y se mantuvo su contraseña.', 'orderhub' ),
			'deleted'       => __( 'Usuario eliminado.', 'orderhub' ),
			'unlinked'      => __( 'Se quitó el acceso a OrderHub. La cuenta se mantiene porque también usa Feria Escolar.', 'orderhub' ),
			'feria_granted' => __( 'Acceso a Feria Escolar otorgado con la misma cuenta y contraseña.', 'orderhub' ),
			'feria_revoked' => __( 'Acceso a Feria Escolar retirado.', 'orderhub' ),
			'exists'        => __( 'El usuario o el email ya existen.', 'orderhub' ),
			'missing'       => __( 'Completa todos los campos y elige un rol.', 'orderhub' ),
			'error'         => __( 'No se pudo crear el usuario.', 'orderhub' ),
		);
		if ( ! isset( $map[ $raw ] ) ) {
			return;
		}
		$is_error = in_array( $raw, array( 'exists', 'missing', 'error' ), true );
		echo '<div class="notice ' . ( $is_error ? 'notice-error' : 'notice-success' ) . '"><p>' . esc_html( $map[ $raw ] ) . '</p></div>';
	}

	/**
	 * Texto corto de ayuda de cada sección (menú de wp-admin).
	 */
	private function admin_section_hint( $slug ) {
		$hints = array(
			'pedidos'       => __( 'Listado, etapas y detalle', 'orderhub' ),
			'ventas'        => __( 'Importes, gráfico y productos', 'orderhub' ),
			'reportes'      => __( 'Filtros y descarga CSV', 'orderhub' ),
			'inventario'    => __( 'Stock y existencias', 'orderhub' ),
			'configuracion' => __( 'Ajustes del panel', 'orderhub' ),
		);
		return isset( $hints[ $slug ] ) ? $hints[ $slug ] : '';
	}

	/* ---------- Render del shortcode ---------- */

	public function render_panel() {
		if ( ! is_user_logged_in() ) {
			return $this->render_login();
		}
		if ( ! self::can_access() ) {
			return '<div class="oh-notice oh-error">' . esc_html__( 'No tienes permisos para ver este panel.', 'orderhub' ) . '</div>';
		}
		wp_enqueue_style( 'orderhub' );
		wp_enqueue_script( 'orderhub' );

		$panel_url = $this->get_panel_url();

		// Detalle de un pedido (siempre dentro de la sección "pedidos").
		if ( isset( $_GET['order_id'] ) ) {
			$order = wc_get_order( absint( $_GET['order_id'] ) );
			if ( $order && self::is_refund( $order ) ) {
				// Un reembolso no es un pedido: no se muestra su detalle.
				$order = false;
			}
			$section = 'pedidos';
			$notice  = $this->get_notice( 'pedidos' );
			ob_start();
			include ORDERHUB_PATH . 'templates/shell-top.php';
			if ( $order ) {
				include ORDERHUB_PATH . 'templates/order-detail.php';
			} else {
				echo '<div class="oh-notice oh-error">' . esc_html__( 'Pedido no encontrado.', 'orderhub' ) . '</div>';
			}
			include ORDERHUB_PATH . 'templates/shell-bottom.php';
			return ob_get_clean();
		}

		$section = $this->current_section();
		$notice  = 'sin-permisos' === $section ? __( 'No tienes permisos para ver esa sección.', 'orderhub' ) : $this->get_notice( $section );

		ob_start();
		include ORDERHUB_PATH . 'templates/shell-top.php';

		switch ( $section ) {
			case 'ventas':
				include ORDERHUB_PATH . 'templates/sales.php';
				break;
			case 'reportes':
				$report_filters = $this->get_report_filters();
				$report_orders  = $this->query_orders_range( $report_filters['date_from'], $report_filters['date_to'], $report_filters['status'], $report_filters['stage'] );
				include ORDERHUB_PATH . 'templates/reports.php';
				break;
			case 'inventario':
				$panel_url = $this->get_panel_url();
				include ORDERHUB_PATH . 'templates/inventory.php';
				break;
			case 'descuentos':
				$panel_url = $this->get_panel_url();
				include ORDERHUB_PATH . 'templates/coupons.php';
				break;
			case 'configuracion':
				$pages           = get_pages( array( 'post_status' => 'publish' ) );
				$repo            = get_file_data( ORDERHUB_FILE, array( 'repo' => 'OrderHub Repo' ), false );
				$repo            = ! empty( $repo['repo'] ) ? trim( $repo['repo'] ) : '';
				$mail_settings   = OrderHub_Mailer::get_settings();
				$mail_shortcodes = OrderHub_Mailer::shortcode_help();
				include ORDERHUB_PATH . 'templates/settings.php';
				break;
			case 'sin-permisos':
				echo '<div class="oh-notice oh-error">' . esc_html__( 'No tienes permisos para ver esa sección.', 'orderhub' ) . '</div>';
				break;
			default:
				$this->render_orders_table();
		}

		include ORDERHUB_PATH . 'templates/shell-bottom.php';
		return ob_get_clean();
	}

	/**
	 * Mensajes de confirmación según la sección.
	 */
	private function get_notice( $section ) {
		if ( ! isset( $_GET['oh_msg'] ) ) {
			return '';
		}
		$raw = sanitize_text_field( wp_unslash( $_GET['oh_msg'] ) );

		if ( 'usuarios' === $section ) {
			$map = array(
				'created'       => __( 'Usuario creado correctamente.', 'orderhub' ),
				'linked'        => __( 'La cuenta ya existía: se vinculó el acceso a OrderHub y se mantuvo su contraseña.', 'orderhub' ),
				'deleted'       => __( 'Usuario eliminado.', 'orderhub' ),
				'unlinked'      => __( 'Se quitó el acceso a OrderHub. La cuenta se mantiene porque también usa Feria Escolar.', 'orderhub' ),
				'feria_granted' => __( 'Acceso a Feria Escolar otorgado con la misma cuenta y contraseña.', 'orderhub' ),
				'feria_revoked' => __( 'Acceso a Feria Escolar retirado.', 'orderhub' ),
				'exists'        => __( 'El usuario o el email ya existen.', 'orderhub' ),
				'missing'       => __( 'Completa todos los campos y elige un rol.', 'orderhub' ),
				'error'         => __( 'No se pudo crear el usuario.', 'orderhub' ),
			);
			return isset( $map[ $raw ] ) ? $map[ $raw ] : '';
		}
		if ( 'configuracion' === $section ) {
			return 'saved' === $raw ? __( 'Configuración guardada.', 'orderhub' ) : '';
		}
		if ( 'inventario' === $section ) {
			if ( 'stock_saved' === $raw ) {
				return __( 'Inventario actualizado.', 'orderhub' );
			}
			if ( 'not_found' === $raw ) {
				return __( 'Producto no encontrado.', 'orderhub' );
			}
			if ( 'imported' === $raw ) {
				$updated = isset( $_GET['updated'] ) ? absint( $_GET['updated'] ) : 0;
				$missing = isset( $_GET['missing'] ) ? absint( $_GET['missing'] ) : 0;
				$skipped = isset( $_GET['skipped'] ) ? absint( $_GET['skipped'] ) : 0;
				/* translators: 1: productos actualizados 2: no encontrados 3: filas omitidas */
				return sprintf(
					__( 'Importación completada: %1$d producto(s) actualizado(s), %2$d no encontrado(s), %3$d fila(s) omitida(s).', 'orderhub' ),
					$updated,
					$missing,
					$skipped
				);
			}
			if ( 'import_empty' === $raw ) {
				return __( 'Selecciona un archivo CSV para importar.', 'orderhub' );
			}
			if ( 'import_error' === $raw ) {
				return __( 'No se pudo leer el archivo CSV.', 'orderhub' );
			}
			if ( 'import_badcols' === $raw ) {
				return __( 'El CSV debe tener columnas: nombre del producto, SKU, existencia, cantidad.', 'orderhub' );
			}
			return '';
		}
		if ( 'descuentos' === $section ) {
			$map = array(
				'created'         => __( 'Código de descuento creado.', 'orderhub' ),
				'updated'         => __( 'Código de descuento actualizado.', 'orderhub' ),
				'deleted'         => __( 'Código de descuento borrado.', 'orderhub' ),
				'activated'       => __( 'Código de descuento activado. Ya se puede usar en el checkout.', 'orderhub' ),
				'deactivated'     => __( 'Código de descuento desactivado. Ya no se puede usar en el checkout.', 'orderhub' ),
				'coupons_enabled' => __( 'Los cupones de WooCommerce quedaron activados: el checkout ya muestra el campo de código.', 'orderhub' ),
				'missing_code'    => __( 'Escribe el código del descuento.', 'orderhub' ),
				'duplicate_code'  => __( 'Ya existe un código de descuento con ese nombre.', 'orderhub' ),
				'not_found'       => __( 'Código de descuento no encontrado.', 'orderhub' ),
			);
			return isset( $map[ $raw ] ) ? $map[ $raw ] : '';
		}
		if ( 'pedidos' === $section ) {
			if ( 'stage' === $raw ) {
				return __( 'Etapa del pedido actualizada.', 'orderhub' );
			}
			if ( 'status' === $raw ) {
				return __( 'Estado de WooCommerce actualizado.', 'orderhub' );
			}
			if ( 'note' === $raw ) {
				return __( 'Nota interna guardada.', 'orderhub' );
			}
			if ( 0 === strpos( $raw, 'bulk:' ) ) {
				$count = absint( substr( $raw, 5 ) );
				/* translators: %d: cantidad de pedidos actualizados */
				return sprintf( __( '%d pedido(s) actualizado(s).', 'orderhub' ), $count );
			}
		}
		return '';
	}

	private function render_login() {
		ob_start();
		include ORDERHUB_PATH . 'templates/login-form.php';
		return ob_get_clean();
	}

	/* ---------- Listado de pedidos ---------- */

	/**
	 * Lee y sanea los filtros del listado.
	 */
	private function get_filters() {
		$get = function ( $key, $default = '' ) {
			return isset( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : $default;
		};
		$stage = $get( 'stage', 'all' );
		if ( ! in_array( $stage, array_merge( array( 'all' ), OrderHub_Stages::slugs() ), true ) ) {
			$stage = 'all';
		}
		$status = $get( 'status', 'all' );
		if ( 'all' !== $status && ! array_key_exists( $status, wc_get_order_statuses() ) ) {
			$status = 'all';
		}
		return array(
			'status'    => $status,
			'stage'     => $stage,
			'date_from' => $get( 'date_from' ),
			'date_to'   => $get( 'date_to' ),
			'search'    => $get( 's' ),
			'paged'     => max( 1, absint( $get( 'paged', 1 ) ) ),
		);
	}

	private function per_page() {
		$per_page = (int) get_option( self::PER_PAGE, 25 );
		return $per_page > 0 ? $per_page : 25;
	}

	/**
	 * Construye el rango de fechas para wc_get_orders().
	 */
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

	/**
	 * Compara el estado de un pedido con el filtro del select (que llega como "wc-procesing").
	 */
	private static function status_matches( $order, $filter ) {
		if ( 'all' === $filter ) {
			return true;
		}
		$wanted = 0 === strpos( $filter, 'wc-' ) ? substr( $filter, 3 ) : $filter;
		return $order->get_status() === $wanted;
	}

	/**
	 * Aplica el filtro de etapa a un pedido concreto (en PHP, para no depender del almacenamiento).
	 */
	private static function matches_stage( $order, $stage ) {
		if ( 'all' === $stage ) {
			return true;
		}
		return OrderHub_Stages::get( $order ) === $stage;
	}

	/**
	 * ¿Es un reembolso? No es un pedido: no debe entrar en los listados.
	 *
	 * WooCommerce devuelve los reembolsos (WC_Order_Refund, o
	 * Automattic\WooCommerce\Admin\Overrides\OrderRefund) como si fueran pedidos
	 * porque "shop_order_refund" esta en wc_get_order_types( 'view-orders' ).
	 *
	 * @param mixed $order Objeto devuelto por WooCommerce.
	 * @return bool
	 */
	public static function is_refund( $order ) {
		if ( $order instanceof WC_Order_Refund ) {
			return true;
		}
		return is_object( $order ) && ! method_exists( $order, 'get_order_number' );
	}

	/**
	 * Numero de pedido seguro para cualquier objeto de WooCommerce.
	 *
	 * Los reembolsos no definen get_order_number(): llamarlo lanza un Error fatal
	 * y tumba la pagina (y el editor de Elementor, que precarga el contenido).
	 *
	 * @param mixed $order Objeto de pedido.
	 * @return string
	 */
	public static function order_number( $order ) {
		if ( is_object( $order ) && method_exists( $order, 'get_order_number' ) ) {
			return (string) $order->get_order_number();
		}
		return is_object( $order ) && method_exists( $order, 'get_id' ) ? (string) $order->get_id() : '';
	}

	private function render_orders_table() {
		if ( ! function_exists( 'wc_get_orders' ) ) {
			echo '<div class="oh-notice oh-error">' . esc_html__( 'WooCommerce no esta activo.', 'orderhub' ) . '</div>';
			return;
		}

		$f         = $this->get_filters();
		$per       = $this->per_page();
		$orders    = array();
		$total     = 0;
		$max_pages = 1;
		$panel_url = $this->get_panel_url();

		if ( '' !== $f['search'] ) {
			// Búsqueda libre: recorremos los resultados de WC y filtramos en PHP.
			$matched = array();
			foreach ( wc_order_search( $f['search'] ) as $oid ) {
				$order = wc_get_order( $oid );
				if ( ! $order ) {
					continue;
				}
				if ( self::is_refund( $order ) ) {
					continue;
				}
				if ( ! self::status_matches( $order, $f['status'] ) ) {
					continue;
				}
				if ( ! self::matches_stage( $order, $f['stage'] ) ) {
					continue;
				}
				$created = $order->get_date_created();
				if ( $f['date_from'] && $created && $created->date( 'Y-m-d' ) < $f['date_from'] ) {
					continue;
				}
				if ( $f['date_to'] && $created && $created->date( 'Y-m-d' ) > $f['date_to'] ) {
					continue;
				}
				$matched[] = $order;
			}
			usort(
				$matched,
				static function ( $a, $b ) {
					$da = $a->get_date_created() ? $a->get_date_created()->getTimestamp() : 0;
					$db = $b->get_date_created() ? $b->get_date_created()->getTimestamp() : 0;
					return $db <=> $da;
				}
			);
			$total     = count( $matched );
			$max_pages = (int) ceil( $total / $per );
			$orders    = array_slice( $matched, ( $f['paged'] - 1 ) * $per, $per );
		} else {
			$args = array(
				'limit'    => $per,
				'page'     => $f['paged'],
				'paginate' => true,
				'orderby'  => 'date',
				'order'    => 'DESC',
				// Solo pedidos: sin esto WooCommerce tambien devuelve reembolsos.
				'type'     => 'shop_order',
				'status'   => 'all' === $f['status'] ? array_keys( wc_get_order_statuses() ) : $f['status'],
			);
			if ( 'all' !== $f['stage'] ) {
				$args['meta_query'] = array( OrderHub_Stages::meta_query_for( $f['stage'] ) );
			}
			$range = self::date_range( $f['date_from'], $f['date_to'] );
			if ( $range ) {
				$args['date_created'] = $range;
			}
			$result = wc_get_orders( $args );
			if ( is_object( $result ) ) {
				$orders    = $result->orders;
				$total     = (int) $result->total;
				$max_pages = (int) $result->max_num_pages;
			} else {
				$orders = (array) $result;
				$total  = count( $orders );
			}
		}

		include ORDERHUB_PATH . 'templates/panel.php';
	}

	/* ---------- Sección Reportes: filtros y consultas ---------- */

	/**
	 * Filtros del reporte (GET de la sección "reportes").
	 */
	public function get_report_filters() {
		$get = function ( $key, $default = '' ) {
			return isset( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : $default;
		};
		$stage = $get( 'stage', 'all' );
		if ( ! in_array( $stage, array_merge( array( 'all' ), OrderHub_Stages::slugs() ), true ) ) {
			$stage = 'all';
		}
		$status = $get( 'status', 'all' );
		if ( 'all' !== $status && ! array_key_exists( $status, wc_get_order_statuses() ) ) {
			$status = 'all';
		}
		return array(
			'date_from' => $get( 'date_from' ),
			'date_to'   => $get( 'date_to' ),
			'status'    => $status,
			'stage'     => $stage,
		);
	}

	/**
	 * Devuelve pedidos segun filtros de fecha / estado WC / etapa.
	 * Limite alto pensado para dashboards y reportes (no para exportar).
	 *
	 * @return WC_Order[]
	 */
	public function query_orders_range( $from = '', $to = '', $status = 'all', $stage = 'all', $search = '', $limit = 2000 ) {
		if ( '' !== $search ) {
			$found = array();
			foreach ( wc_order_search( $search ) as $oid ) {
				$order = wc_get_order( $oid );
				if ( ! $order ) {
					continue;
				}
				if ( self::is_refund( $order ) ) {
					continue;
				}
				if ( 'all' !== $status ) {
					$allowed = is_array( $status ) ? $status : array( $status );
					if ( ! in_array( $order->get_status(), $allowed, true ) && ! in_array( 'wc-' . $order->get_status(), $allowed, true ) ) {
						continue;
					}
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
				if ( count( $found ) >= $limit ) {
					break;
				}
			}
			return $found;
		}

		$args = array(
			'limit'   => $limit,
			'orderby' => 'date',
			'order'   => 'DESC',
			// Solo pedidos: sin esto WooCommerce tambien devuelve reembolsos.
			'type'    => 'shop_order',
			'status'  => 'all' === $status ? array_keys( wc_get_order_statuses() ) : $status,
		);
		if ( 'all' !== $stage ) {
			$args['meta_query'] = array( OrderHub_Stages::meta_query_for( $stage ) );
		}
		$range = self::date_range( $from, $to );
		if ( $range ) {
			$args['date_created'] = $range;
		}
		$orders = wc_get_orders( $args );
		return is_array( $orders ) ? $orders : (array) $orders;
	}

	/**
	 * Resumen de una lista de pedidos por etapa.
	 *
	 * @return array slug => [ count, total, share ]
	 */
	public function stage_summary( $orders ) {
		$summary = array();
		foreach ( OrderHub_Stages::slugs() as $slug ) {
			$summary[ $slug ] = array(
				'count' => 0,
				'total' => 0.0,
				'share' => 0,
			);
		}
		foreach ( (array) $orders as $order ) {
			$slug                    = OrderHub_Stages::get( $order );
			$summary[ $slug ]['count']++;
			$summary[ $slug ]['total'] += (float) $order->get_total();
		}
		$grand_total = 0.0;
		$grand_count = 0;
		foreach ( $summary as $data ) {
			$grand_total += $data['total'];
			$grand_count += $data['count'];
		}
		foreach ( $summary as $slug => $data ) {
			$summary[ $slug ]['share'] = $grand_total > 0 ? ( $data['total'] / $grand_total * 100 ) : 0;
		}
		return $summary;
	}

	/* ---------- Login / logout ---------- */

	public function handle_login() {
		$panel = $this->get_panel_url();
		if ( ! isset( $_POST['orderhub_login_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['orderhub_login_nonce'] ) ), 'orderhub_login' ) ) {
			wp_safe_redirect( add_query_arg( 'oh_login', 'error', $panel ) );
			exit;
		}

		$user = wp_signon(
			array(
				'user_login'    => isset( $_POST['log'] ) ? sanitize_user( wp_unslash( $_POST['log'] ) ) : '',
				'user_password' => isset( $_POST['pwd'] ) ? wp_unslash( $_POST['pwd'] ) : '',
				'remember'      => ! empty( $_POST['rememberme'] ),
			),
			is_ssl()
		);

		if ( is_wp_error( $user ) ) {
			wp_safe_redirect( add_query_arg( 'oh_login', 'error', $panel ) );
			exit;
		}
		if ( ! user_can( $user, 'manage_options' ) && ! user_can( $user, OrderHub_Roles::ACCESS ) ) {
			wp_logout();
			wp_safe_redirect( add_query_arg( 'oh_login', 'forbidden', $panel ) );
			exit;
		}
		wp_safe_redirect( $panel );
		exit;
	}

	public function handle_logout() {
		wp_logout();
		wp_safe_redirect( $this->get_panel_url() );
		exit;
	}

	/* ---------- Pedidos: etapas y estados ---------- */

	public function set_initial_stage( $order_id, $order = null ) {
		$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );
		if ( $order && ! self::is_refund( $order ) && '' === $order->get_meta( OrderHub_Stages::META, true ) ) {
			$order->update_meta_data( OrderHub_Stages::META, 'recibido' );
			$order->save();
			// Notifica "Recibido" al cliente cuando se crea el pedido.
			OrderHub_Mailer::maybe_notify_stage( $order, 'recibido' );
		}
	}

	public function handle_stage() {
		$order_id = isset( $_POST['order_id'] ) ? absint( wp_unslash( $_POST['order_id'] ) ) : 0;
		check_admin_referer( 'orderhub_stage_' . $order_id, 'orderhub_nonce' );
		$back = isset( $_POST['back'] ) ? esc_url_raw( wp_unslash( $_POST['back'] ) ) : '';

		if ( ! self::can( OrderHub_Roles::CHANGE_STATUS ) ) {
			wp_die( esc_html__( 'No tienes permiso para cambiar etapas.', 'orderhub' ) );
		}
		$order = wc_get_order( $order_id );
		if ( ! $order || self::is_refund( $order ) ) {
			wp_safe_redirect( $this->get_panel_url() );
			exit;
		}
		$stage = isset( $_POST['stage'] ) ? sanitize_key( wp_unslash( $_POST['stage'] ) ) : '';
		if ( $stage && in_array( $stage, OrderHub_Stages::slugs(), true ) ) {
			$previous = OrderHub_Stages::get( $order );
			OrderHub_Stages::set( $order, $stage );
			if ( $previous !== $stage ) {
				OrderHub_Mailer::maybe_notify_stage( $order, $stage );
			}
			$back = add_query_arg( 'oh_msg', 'stage', $back ? $back : add_query_arg( 'order_id', $order_id, $this->get_panel_url() ) );
		}
		wp_safe_redirect( $back ? $back : add_query_arg( 'order_id', $order_id, $this->get_panel_url() ) );
		exit;
	}

	public function handle_bulk_stage() {
		check_admin_referer( 'orderhub_bulk_stage', 'orderhub_nonce' );
		$back = isset( $_POST['back'] ) ? esc_url_raw( wp_unslash( $_POST['back'] ) ) : $this->get_panel_url();

		if ( ! self::can( OrderHub_Roles::CHANGE_STATUS ) ) {
			wp_die( esc_html__( 'No tienes permiso para cambiar etapas.', 'orderhub' ) );
		}
		$ids    = isset( $_POST['ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['ids'] ) ) : array();
		$stage  = isset( $_POST['stage'] ) ? sanitize_key( wp_unslash( $_POST['stage'] ) ) : '';
		$counts = 0;

		if ( $ids && in_array( $stage, OrderHub_Stages::slugs(), true ) ) {
			foreach ( $ids as $id ) {
				$order = wc_get_order( $id );
				if ( ! $order || self::is_refund( $order ) || OrderHub_Stages::get( $order ) === $stage ) {
					continue;
				}
				OrderHub_Stages::set( $order, $stage );
				OrderHub_Mailer::maybe_notify_stage( $order, $stage );
				$counts++;
			}
		}
		wp_safe_redirect( add_query_arg( 'oh_msg', 'bulk:' . $counts, $back ) );
		exit;
	}

	public function handle_update_status() {
		$order_id = isset( $_POST['order_id'] ) ? absint( wp_unslash( $_POST['order_id'] ) ) : 0;
		check_admin_referer( 'orderhub_status_' . $order_id, 'orderhub_nonce' );
		$back = isset( $_POST['back'] ) ? esc_url_raw( wp_unslash( $_POST['back'] ) ) : '';

		if ( ! self::can( OrderHub_Roles::CHANGE_STATUS ) ) {
			wp_die( esc_html__( 'Sin permisos para cambiar estados.', 'orderhub' ) );
		}
		$order = wc_get_order( $order_id );
		if ( ! $order || self::is_refund( $order ) ) {
			wp_safe_redirect( $this->get_panel_url() );
			exit;
		}
		$new_status = isset( $_POST['new_status'] ) ? sanitize_text_field( wp_unslash( $_POST['new_status'] ) ) : '';
		if ( $new_status && wc_is_order_status( $new_status ) && $new_status !== $order->get_status() ) {
			$order->update_status( $new_status, __( 'Estado actualizado desde OrderHub.', 'orderhub' ) );
			$back = add_query_arg( 'oh_msg', 'status', $back ? $back : add_query_arg( 'order_id', $order_id, $this->get_panel_url() ) );
		}
		wp_safe_redirect( $back ? $back : add_query_arg( 'order_id', $order_id, $this->get_panel_url() ) );
		exit;
	}

	public function handle_add_note() {
		$order_id = isset( $_POST['order_id'] ) ? absint( wp_unslash( $_POST['order_id'] ) ) : 0;
		check_admin_referer( 'orderhub_note_' . $order_id, 'orderhub_nonce' );

		if ( ! self::can( OrderHub_Roles::ADD_NOTES ) ) {
			wp_die( esc_html__( 'No tienes permiso para agregar notas.', 'orderhub' ) );
		}
		$order = wc_get_order( $order_id );
		if ( ! $order || self::is_refund( $order ) ) {
			wp_safe_redirect( $this->get_panel_url() );
			exit;
		}
		$note = isset( $_POST['note'] ) ? trim( sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) ) : '';
		if ( '' !== $note ) {
			$user   = wp_get_current_user();
			$author = $user->display_name ? $user->display_name : $user->user_login;
			wc_create_order_note(
				$order->get_id(),
				sprintf( '[%s] %s', $author, $note ),
				false // Nota interna: no se envia al cliente.
			);
			wp_safe_redirect( add_query_arg( 'order_id', $order_id, add_query_arg( 'oh_msg', 'note', $this->get_panel_url() ) ) );
			exit;
		}
		wp_safe_redirect( add_query_arg( 'order_id', $order_id, $this->get_panel_url() ) );
		exit;
	}

	public function handle_print() {
		if ( ! self::can_access() ) {
			wp_die( esc_html__( 'Sin permisos.', 'orderhub' ) );
		}
		$order_id = isset( $_GET['order_id'] ) ? absint( wp_unslash( $_GET['order_id'] ) ) : 0;
		check_admin_referer( 'orderhub_print_' . $order_id );
		$order = wc_get_order( $order_id );
		if ( ! $order || self::is_refund( $order ) ) {
			wp_safe_redirect( $this->get_panel_url() );
			exit;
		}
		include ORDERHUB_PATH . 'templates/packing-slip.php';
		exit;
	}

	/* ---------- Reportes / exportación ---------- */

	public function handle_export() {
		if ( ! self::can( OrderHub_Roles::EXPORT ) ) {
			wp_die( esc_html__( 'No tienes permiso para exportar reportes.', 'orderhub' ) );
		}
		check_admin_referer( 'orderhub_export' );

		$status = isset( $_GET['status'] ) ? sanitize_text_field( wp_unslash( $_GET['status'] ) ) : 'all';
		$stage  = isset( $_GET['stage'] ) ? sanitize_key( wp_unslash( $_GET['stage'] ) ) : 'all';
		$from   = isset( $_GET['date_from'] ) ? sanitize_text_field( wp_unslash( $_GET['date_from'] ) ) : '';
		$to     = isset( $_GET['date_to'] ) ? sanitize_text_field( wp_unslash( $_GET['date_to'] ) ) : '';
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';

		if ( 'all' !== $status && ! array_key_exists( $status, wc_get_order_statuses() ) ) {
			$status = 'all';
		}
		if ( ! in_array( $stage, array_merge( array( 'all' ), OrderHub_Stages::slugs() ), true ) ) {
			$stage = 'all';
		}

		$orders = array();
		if ( '' !== $search ) {
			foreach ( wc_order_search( $search ) as $oid ) {
				$order = wc_get_order( $oid );
				if ( ! $order ) {
					continue;
				}
				if ( self::is_refund( $order ) ) {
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
				$orders[] = $order;
			}
		} else {
			$args = array(
				'limit'   => 1000,
				'orderby' => 'date',
				'order'   => 'DESC',
				// Solo pedidos: sin esto WooCommerce tambien devuelve reembolsos.
				'type'    => 'shop_order',
				'status'  => 'all' === $status ? array_keys( wc_get_order_statuses() ) : $status,
			);
			if ( 'all' !== $stage ) {
				$args['meta_query'] = array( OrderHub_Stages::meta_query_for( $stage ) );
			}
			$range = self::date_range( $from, $to );
			if ( $range ) {
				$args['date_created'] = $range;
			}
			$orders = wc_get_orders( $args );
		}

		$filename = 'orderhub-pedidos-' . gmdate( 'Y-m-d-His' ) . '.csv';
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		$out = fopen( 'php://output', 'w' );
		// BOM UTF-8 para que Excel lo lea bien.
		fwrite( $out, "\xEF\xBB\xBF" );
		fputcsv(
			$out,
			array(
				__( 'Numero', 'orderhub' ),
				__( 'Fecha', 'orderhub' ),
				__( 'Etapa', 'orderhub' ),
				__( 'Estado WooCommerce', 'orderhub' ),
				__( 'Cliente', 'orderhub' ),
				__( 'Email', 'orderhub' ),
				__( 'Telefono', 'orderhub' ),
				__( 'Productos', 'orderhub' ),
				__( 'Subtotal', 'orderhub' ),
				__( 'Envio', 'orderhub' ),
				__( 'Total', 'orderhub' ),
				__( 'Moneda', 'orderhub' ),
				__( 'Direccion de envio', 'orderhub' ),
			)
		);
		foreach ( $orders as $order ) {
			$items = array();
			foreach ( $order->get_items() as $item ) {
				$items[] = $item->get_name() . ' x' . $item->get_quantity();
			}
			fputcsv(
				$out,
				array(
					self::order_number( $order ),
					$order->get_date_created() ? $order->get_date_created()->date( 'Y-m-d H:i' ) : '',
					OrderHub_Stages::label( OrderHub_Stages::get( $order ) ),
					wc_get_order_status_name( $order->get_status() ),
					trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ),
					$order->get_billing_email(),
					$order->get_billing_phone(),
					implode( ' | ', $items ),
					$order->get_subtotal(),
					$order->get_shipping_total(),
					$order->get_total(),
					$order->get_currency(),
					trim( $order->get_shipping_address_1() . ' ' . $order->get_shipping_city() . ' ' . $order->get_shipping_state() ),
				)
			);
		}
		fclose( $out );
		exit;
	}

	/* ---------- Secciones: usuarios y configuración ---------- */

	public function handle_panel_actions() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sin permisos.', 'orderhub' ) );
		}
		check_admin_referer( 'orderhub_panel' );

		$action = isset( $_POST['orderhub_action'] ) ? sanitize_text_field( wp_unslash( $_POST['orderhub_action'] ) ) : '';

		switch ( $action ) {
			case 'create_user':
				$username = sanitize_user( wp_unslash( $_POST['oh_username'] ?? '' ) );
				$email    = sanitize_email( wp_unslash( $_POST['oh_email'] ?? '' ) );
				$password = isset( $_POST['oh_password'] ) ? (string) wp_unslash( $_POST['oh_password'] ) : '';
				$role     = isset( $_POST['oh_role'] ) ? sanitize_text_field( wp_unslash( $_POST['oh_role'] ) ) : OrderHub_Roles::ROLE_VENDEDOR;

				// Acceso opcional a Feria Escolar con la misma cuenta.
				$feria_role   = sanitize_key( wp_unslash( $_POST['oh_feria_role'] ?? '' ) );
				$feria_labels = self::feria_role_labels();
				if ( empty( $_POST['oh_feria_access'] ) || ! isset( $feria_labels[ $feria_role ] ) ) {
					$feria_role = '';
				}

				$msg = 'missing';
				if ( $username && $email && $password && isset( OrderHub_Roles::all()[ $role ] ) ) {
					$by_email = get_user_by( 'email', $email );
					$by_login = get_user_by( 'login', $username );

					if ( $by_email && $by_login && $by_email->ID !== $by_login->ID ) {
						// El email y el usuario pertenecen a cuentas distintas.
						$msg = 'exists';
					} elseif ( $by_email || $by_login ) {
						// La cuenta ya existe: se vincula en vez de duplicarla.
						$existing = $by_email ? $by_email : $by_login;
						// Reemplaza el rol de OrderHub anterior y conserva el de Feria.
						foreach ( array_keys( OrderHub_Roles::all() ) as $old_role ) {
							$existing->remove_role( $old_role );
						}
						$existing->add_role( $role );
						if ( $feria_role ) {
							$existing->add_role( $feria_role );
						}
						$msg = 'linked';
					} else {
						$user_id = wp_create_user( $username, $password, $email );
						if ( is_wp_error( $user_id ) ) {
							$msg = 'error';
						} else {
							$user = new WP_User( $user_id );
							$user->set_role( $role );
							if ( $feria_role ) {
								$user->add_role( $feria_role );
							}
							$msg = 'created';
						}
					}
				}
				wp_safe_redirect( add_query_arg( array( 'oh_msg' => $msg ), $this->admin_users_url() ) );
				exit;

			case 'delete_user':
				$user_id = absint( $_POST['oh_user_id'] ?? 0 );
				$msg     = 'deleted';
				if ( $user_id && $user_id !== get_current_user_id() ) {
					$user = get_user_by( 'id', $user_id );
					if ( $user && ! user_can( $user, 'manage_options' ) ) {
						$orderhub_roles = array_intersect( array_keys( OrderHub_Roles::all() ), (array) $user->roles );
						if ( ! empty( $orderhub_roles ) ) {
							// Si la cuenta también se usa en Feria, solo se retira el acceso a OrderHub.
							if ( ! empty( self::user_feria_roles( $user ) ) ) {
								foreach ( $orderhub_roles as $orderhub_role ) {
									$user->remove_role( $orderhub_role );
								}
								$msg = 'unlinked';
							} else {
								wp_delete_user( $user_id );
							}
						}
					}
				}
				wp_safe_redirect( add_query_arg( array( 'oh_msg' => $msg ), $this->admin_users_url() ) );
				exit;

			case 'grant_feria':
				$user_id = absint( $_POST['oh_user_id'] ?? 0 );
				$role    = sanitize_key( wp_unslash( $_POST['oh_feria_role'] ?? '' ) );
				$labels  = self::feria_role_labels();
				$user    = $user_id ? get_user_by( 'id', $user_id ) : null;
				if ( $user && isset( $labels[ $role ] ) ) {
					$user->add_role( $role );
					$msg = 'feria_granted';
				} else {
					$msg = 'error';
				}
				wp_safe_redirect( add_query_arg( array( 'oh_msg' => $msg ), $this->admin_users_url() ) );
				exit;

			case 'revoke_feria':
				$user_id = absint( $_POST['oh_user_id'] ?? 0 );
				$user    = $user_id ? get_user_by( 'id', $user_id ) : null;
				if ( $user ) {
					foreach ( array_keys( self::user_feria_roles( $user ) ) as $role ) {
						$user->remove_role( $role );
					}
				}
				wp_safe_redirect( add_query_arg( array( 'oh_msg' => 'feria_revoked' ), $this->admin_users_url() ) );
				exit;

			case 'save_settings':
				$per_page = absint( $_POST['oh_per_page'] ?? 25 );
				update_option( self::PER_PAGE, $per_page > 0 ? $per_page : 25 );

				// Página donde vive el panel.
				$page_id = absint( $_POST['oh_page_id'] ?? 0 );
				if ( $page_id && get_post( $page_id ) ) {
					update_option( self::PAGE_OPT, $page_id );
				}

				// Configuración de correos por etapa.
				$mail = isset( $_POST['oh_mail'] ) && is_array( $_POST['oh_mail'] ) ? wp_unslash( $_POST['oh_mail'] ) : array();

				// Subida de logo (opcional).
				if ( ! empty( $_FILES['oh_mail_logo']['name'] ) && ! empty( $_FILES['oh_mail_logo']['tmp_name'] ) && is_uploaded_file( $_FILES['oh_mail_logo']['tmp_name'] ) ) {
					$filetype = wp_check_filetype( sanitize_file_name( $_FILES['oh_mail_logo']['name'] ) );
					$allowed  = array( 'jpg', 'jpeg', 'png', 'gif', 'webp', 'svg' );
					if ( ! empty( $filetype['ext'] ) && in_array( strtolower( $filetype['ext'] ), $allowed, true ) ) {
						require_once ABSPATH . 'wp-admin/includes/file.php';
						$uploaded = wp_handle_upload(
							$_FILES['oh_mail_logo'],
							array(
								'test_form' => false,
								'mimes'     => array(
									'jpg|jpeg|jpe' => 'image/jpeg',
									'gif'          => 'image/gif',
									'png'          => 'image/png',
									'webp'         => 'image/webp',
									'svg'          => 'image/svg+xml',
								),
							)
						);
						if ( empty( $uploaded['error'] ) && ! empty( $uploaded['url'] ) ) {
							$mail['logo_url'] = $uploaded['url'];
						}
					}
				}
				if ( ! empty( $_POST['oh_mail_logo_remove'] ) ) {
					$mail['logo_url'] = '';
				}

				OrderHub_Mailer::save_settings( $mail );

				wp_safe_redirect( add_query_arg( array( 'oh_msg' => 'saved' ), $this->get_section_url( 'configuracion' ) ) );
				exit;
		}

		wp_safe_redirect( $this->get_panel_url() );
		exit;
	}
}
