<?php
/**
 * Plugin Name:       OrderHub
 * Plugin URI:        https://github.com/mayquiperu/orderhub
 * Description:       Panel independiente para gestionar los pedidos de WooCommerce con su propio login, roles, notas internas, cambio de estado masivo y packing slip imprimible, sin entrar al entorno de WordPress.
 * Version:           1.8.1
 * Author:            mayquiperu
 * Author URI:        https://mayquiperu.com
 * Text Domain:       orderhub
 * Domain Path:       /languages
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * WC requires at least: 8.0
 * WC tested up to:   11.3
 * OrderHub Repo:     mayquiperu/orderhub
 */

defined( 'ABSPATH' ) || exit;

define( 'ORDERHUB_VERSION', '1.8.1' );
define( 'ORDERHUB_FILE', __FILE__ );
define( 'ORDERHUB_PATH', plugin_dir_path( __FILE__ ) );
define( 'ORDERHUB_URL', plugin_dir_url( __FILE__ ) );

require_once ORDERHUB_PATH . 'includes/class-orderhub-roles.php';
require_once ORDERHUB_PATH . 'includes/class-orderhub-stages.php';
require_once ORDERHUB_PATH . 'includes/class-orderhub-mailer.php';
require_once ORDERHUB_PATH . 'includes/class-orderhub-activator.php';
require_once ORDERHUB_PATH . 'includes/class-orderhub-deactivator.php';
require_once ORDERHUB_PATH . 'includes/class-orderhub-updater.php';
require_once ORDERHUB_PATH . 'includes/class-orderhub-plugin.php';
require_once ORDERHUB_PATH . 'includes/class-orderhub-informe.php';
require_once ORDERHUB_PATH . 'includes/class-orderhub-inventory.php';
require_once ORDERHUB_PATH . 'includes/class-orderhub-feria.php';
require_once ORDERHUB_PATH . 'includes/class-orderhub-coupons.php';
require_once ORDERHUB_PATH . 'includes/class-orderhub-checkout-texts.php';
require_once ORDERHUB_PATH . 'includes/class-orderhub-checkout-coupon.php';

register_activation_hook( __FILE__, array( 'OrderHub_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'OrderHub_Deactivator', 'deactivate' ) );

OrderHub_Plugin::instance();
OrderHub_Informe::register();
OrderHub_Inventory::register();
OrderHub_Coupons::register();
OrderHub_Checkout_Texts::register();
OrderHub_Checkout_Coupon::register();
OrderHub_Updater::instance();
