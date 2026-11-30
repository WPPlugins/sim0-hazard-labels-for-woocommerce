<?php
/**
 * Bootstrap.
 *
 * @package Sim0_Hazard_Labels
 */

defined( 'ABSPATH' ) || exit;

/**
 * Wires the plugin together once WooCommerce is available.
 */
final class Sim0HZL_Plugin {

	/**
	 * Start the plugin.
	 *
	 * @return void
	 */
	public static function init() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		if ( self::full_edition_active() ) {
			// The full Hazard Labels (CLP) for WooCommerce extension shows the labels and can import this plugin's data.
			// Say so in this plugin's own row on the Plugins screen instead of an admin notice.
			add_filter( 'plugin_row_meta', array( __CLASS__, 'paused_row_meta' ), 10, 2 );
			return;
		}

		Sim0HZL_Frontend::init();

		if ( is_admin() ) {
			Sim0HZL_Admin::init();
			Sim0HZL_Settings::init();
			Sim0HZL_Onboarding::init();
		}
	}

	/**
	 * Whether the full Hazard Labels (CLP) for WooCommerce extension is active. This plugin then stays out of the
	 * way, so no product shows two labels; its saved data is kept.
	 *
	 * @return bool
	 */
	public static function full_edition_active() {
		/**
		 * Filter whether this plugin pauses itself because the full extension is active.
		 *
		 * @since 1.0.0
		 *
		 * @param bool $active Whether the full extension is active.
		 */
		return (bool) apply_filters( 'sim0hzl_full_edition_active', class_exists( 'HAZL_Plugin' ) );
	}

	/**
	 * Note in this plugin's row on the Plugins screen while the full extension is active.
	 *
	 * @param array<int|string, string> $meta Row meta links.
	 * @param string                    $file Plugin file.
	 * @return array<int|string, string>
	 */
	public static function paused_row_meta( $meta, $file ) {
		if ( plugin_basename( SIM0HZL_FILE ) === $file ) {
			$meta[] = esc_html__( 'Paused: Hazard Labels (CLP) for WooCommerce is active and shows the hazard labels. Your saved data is kept.', 'sim0-hazard-labels-for-woocommerce' );
		}
		return $meta;
	}
}
