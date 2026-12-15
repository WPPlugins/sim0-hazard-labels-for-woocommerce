<?php
/**
 * Plugin Name:          Sim0 CLP Hazard Labels: GHS Pictograms, H and P Statements and UFI for WooCommerce
 * Description:          Show CLP hazard pictograms, signal word, H, EUH and P statements, UFI and supplier details on WooCommerce product pages.
 * Version:              1.0.4
 * Author:               Joe Simo
 * Text Domain:          sim0-hazard-labels-for-woocommerce
 * Domain Path:          /languages
 * Requires at least:    6.5
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * WC requires at least: 8.5
 * WC tested up to:      11.3
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package Sim0_Hazard_Labels
 */

defined( 'ABSPATH' ) || exit;

define( 'SIM0HZL_VERSION', '1.0.4' );
define( 'SIM0HZL_FILE', __FILE__ );
define( 'SIM0HZL_PATH', plugin_dir_path( __FILE__ ) );
define( 'SIM0HZL_URL', plugin_dir_url( __FILE__ ) );

require_once SIM0HZL_PATH . 'includes/class-sim0hzl-statements.php';
require_once SIM0HZL_PATH . 'includes/class-sim0hzl-data.php';
require_once SIM0HZL_PATH . 'includes/class-sim0hzl-admin.php';
require_once SIM0HZL_PATH . 'includes/class-sim0hzl-settings.php';
require_once SIM0HZL_PATH . 'includes/class-sim0hzl-onboarding.php';
require_once SIM0HZL_PATH . 'includes/class-sim0hzl-frontend.php';
require_once SIM0HZL_PATH . 'includes/class-sim0hzl-plugin.php';

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

// Start on init, not plugins_loaded, so translated labels are not loaded too early (WordPress 6.7+).
add_action( 'init', array( 'Sim0HZL_Plugin', 'init' ), 5 );
