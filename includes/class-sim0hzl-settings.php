<?php
/**
 * Store-wide settings.
 *
 * @package Sim0_Hazard_Labels
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds WooCommerce > Settings > Products > Hazard labels.
 */
final class Sim0HZL_Settings {

	/**
	 * Section id.
	 */
	const SECTION = 'sim0hzl';

	/**
	 * Paid plugin on Gumroad (verified live before this commit).
	 */
	const PRO_URL = 'https://joesimo.gumroad.com/l/hazard-labels-clp';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'woocommerce_get_sections_products', array( __CLASS__, 'add_section' ) );
		add_filter( 'woocommerce_get_settings_products', array( __CLASS__, 'get_settings' ), 10, 2 );
		add_filter( 'plugin_action_links_' . plugin_basename( SIM0HZL_FILE ), array( __CLASS__, 'action_links' ) );
		add_action( 'woocommerce_admin_field_sim0hzl_pro_card', array( __CLASS__, 'render_pro_card' ) );
	}

	/**
	 * Settings page URL.
	 *
	 * @return string
	 */
	public static function url() {
		return admin_url( 'admin.php?page=wc-settings&tab=products&section=' . self::SECTION );
	}

	/**
	 * Add the section.
	 *
	 * @param array<int|string, mixed> $sections Sections.
	 * @return array<int|string, mixed>
	 */
	public static function add_section( $sections ) {
		$sections[ self::SECTION ] = __( 'Hazard labels', 'sim0-hazard-labels-for-woocommerce' );
		return $sections;
	}

	/**
	 * Settings for the section. WooCommerce checks the manage_woocommerce capability and the settings nonce on save,
	 * and select fields only accept listed options.
	 *
	 * @param array<int|string, mixed> $settings Settings.
	 * @param string                   $section  Current section.
	 * @return array<int|string, mixed>
	 */
	public static function get_settings( $settings, $section ) {
		if ( self::SECTION !== $section ) {
			return $settings;
		}

		return array(
			array(
				'title' => __( 'Hazard labels', 'sim0-hazard-labels-for-woocommerce' ),
				'desc'  => Sim0HZL_Onboarding::status_html() . "\n\n" . __( 'Enter the label elements for each product in the product editor (Product data, Hazard labels tab). This plugin displays what you enter; it does not classify products and it is not legal advice.', 'sim0-hazard-labels-for-woocommerce' ),
				'type'  => 'title',
				'id'    => 'sim0hzl_text',
			),
			array(
				'title'   => __( 'Product page', 'sim0-hazard-labels-for-woocommerce' ),
				'id'      => 'sim0hzl_location',
				'type'    => 'select',
				'default' => 'tab',
				'options' => array(
					'tab'         => __( 'In its own product tab', 'sim0-hazard-labels-for-woocommerce' ),
					'after_price' => __( 'Below the price', 'sim0-hazard-labels-for-woocommerce' ),
					'after_cart'  => __( 'Below the add to cart button', 'sim0-hazard-labels-for-woocommerce' ),
					'none'        => __( 'Do not show automatically (use the [sim0_hazard_label] shortcode)', 'sim0-hazard-labels-for-woocommerce' ),
				),
			),
			array(
				'title'       => __( 'Tab title', 'sim0-hazard-labels-for-woocommerce' ),
				'id'          => 'sim0hzl_tab_title',
				'type'        => 'text',
				'default'     => '',
				'placeholder' => __( 'Hazard information', 'sim0-hazard-labels-for-woocommerce' ),
			),
			array(
				'title'   => __( 'Remove data on uninstall', 'sim0-hazard-labels-for-woocommerce' ),
				'desc'    => __( 'Delete all hazard label product data and settings when the plugin is deleted.', 'sim0-hazard-labels-for-woocommerce' ),
				'id'      => 'sim0hzl_remove_data',
				'type'    => 'checkbox',
				'default' => 'no',
			),
			array(
				'type' => 'sectionend',
				'id'   => 'sim0hzl_text',
			),
			array(
				'title' => __( 'Default supplier', 'sim0-hazard-labels-for-woocommerce' ),
				'desc'  => __( 'Shown for products that have no supplier details of their own.', 'sim0-hazard-labels-for-woocommerce' ),
				'type'  => 'title',
				'id'    => 'sim0hzl_supplier',
			),
			array(
				'title'   => __( 'Supplier name', 'sim0-hazard-labels-for-woocommerce' ),
				'id'      => 'sim0hzl_supplier_name',
				'type'    => 'text',
				'default' => '',
			),
			array(
				'title'             => __( 'Supplier address', 'sim0-hazard-labels-for-woocommerce' ),
				'id'                => 'sim0hzl_supplier_address',
				'type'              => 'textarea',
				'default'           => '',
				'css'               => 'min-width: 50%; height: 5em;',
				'custom_attributes' => array( 'rows' => '3' ),
			),
			array(
				'title'   => __( 'Supplier phone', 'sim0-hazard-labels-for-woocommerce' ),
				'id'      => 'sim0hzl_supplier_phone',
				'type'    => 'text',
				'default' => '',
			),
			array(
				'type' => 'sectionend',
				'id'   => 'sim0hzl_supplier',
			),
			array(
				'type' => 'sim0hzl_pro_card',
			),
		);
	}

	/**
	 * Settings and Get Pro links on the Plugins screen.
	 *
	 * @param array<int|string, string> $links Links.
	 * @return array<int|string, string>
	 */
	public static function action_links( $links ) {
		$settings = '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'sim0-hazard-labels-for-woocommerce' ) . '</a>';
		$pro      = '<a href="' . esc_url( self::PRO_URL ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Get Pro', 'sim0-hazard-labels-for-woocommerce' ) . '</a>';
		array_unshift( $links, $settings, $pro );
		return $links;
	}

	/**
	 * Static Get Pro card at the bottom of this plugin's settings section only.
	 *
	 * @return void
	 */
	public static function render_pro_card() {
		echo '<div class="sim0hzl-pro-card" style="margin:16px 0 0;max-width:800px;padding:12px 16px;border:1px solid #c3c4c7;border-radius:4px;background:#fff;">';
		echo '<p style="margin:0 0 8px;">' . esc_html__( 'A separate paid plugin, Hazard Labels (CLP) for WooCommerce, is $49 a year and adds a label for each variation, category defaults, a short label summary in the cart, checkout, order emails and order pages, CSV import and export, a report of published products with a missing or incomplete label, built-in statements and signal word in all 24 official EU languages, and a wording field for statements that have a blank or a choice.', 'sim0-hazard-labels-for-woocommerce' ) . '</p>';
		echo '<p style="margin:0;"><a class="button button-secondary" href="' . esc_url( self::PRO_URL ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Get Pro', 'sim0-hazard-labels-for-woocommerce' ) . '</a></p>';
		echo '</div>';
	}
}
