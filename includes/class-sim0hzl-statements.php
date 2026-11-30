<?php
/**
 * Built-in label element texts.
 *
 * @package Sim0_Hazard_Labels
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pictograms, signal words and the H, EUH and P statement texts shipped in includes/data/.
 */
final class Sim0HZL_Statements {

	/**
	 * Loaded statement lists by type.
	 *
	 * @var array<string, array<string, string>>
	 */
	private static $cache = array();

	/**
	 * Load one data file.
	 *
	 * @param string $type One of h, euh, p.
	 * @return array<string, string>
	 */
	private static function load( $type ) {
		if ( ! isset( self::$cache[ $type ] ) ) {
			$list                 = include SIM0HZL_PATH . 'includes/data/' . $type . '-statements.php';
			self::$cache[ $type ] = is_array( $list ) ? $list : array();
		}
		return self::$cache[ $type ];
	}

	/**
	 * Hazard statements (H codes).
	 *
	 * @return array<string, string>
	 */
	public static function h() {
		return self::load( 'h' );
	}

	/**
	 * Supplemental hazard statements (EUH codes).
	 *
	 * @return array<string, string>
	 */
	public static function euh() {
		return self::load( 'euh' );
	}

	/**
	 * Hazard and EUH statements together, in the order of the source.
	 *
	 * @return array<string, string>
	 */
	public static function hazard() {
		return self::h() + self::euh();
	}

	/**
	 * Precautionary statements (P codes).
	 *
	 * @return array<string, string>
	 */
	public static function p() {
		return self::load( 'p' );
	}

	/**
	 * Built-in text for shoppers: the regulation's optional hints in angle brackets (those that apply only "if"
	 * something is known or proven, such as <state route of exposure ...>) are dropped. Required details such as
	 * <name of sensitising substance> stay, so the gap stays visible.
	 *
	 * @param string $text Built-in statement text.
	 * @return string
	 */
	public static function shopper_text( $text ) {
		$clean = (string) preg_replace( '/\s*<[^>]*\bif\b[^>]*>/', '', $text );
		$clean = (string) preg_replace( '/\s+([.,])/', '$1', $clean );
		return trim( (string) preg_replace( '/\s{2,}/', ' ', $clean ) );
	}

	/**
	 * Hazard pictogram codes and names.
	 *
	 * @return array<string, string>
	 */
	public static function pictograms() {
		return array(
			'GHS01' => __( 'Exploding bomb', 'sim0-hazard-labels-for-woocommerce' ),
			'GHS02' => __( 'Flame', 'sim0-hazard-labels-for-woocommerce' ),
			'GHS03' => __( 'Flame over circle', 'sim0-hazard-labels-for-woocommerce' ),
			'GHS04' => __( 'Gas cylinder', 'sim0-hazard-labels-for-woocommerce' ),
			'GHS05' => __( 'Corrosion', 'sim0-hazard-labels-for-woocommerce' ),
			'GHS06' => __( 'Skull and crossbones', 'sim0-hazard-labels-for-woocommerce' ),
			'GHS07' => __( 'Exclamation mark', 'sim0-hazard-labels-for-woocommerce' ),
			'GHS08' => __( 'Health hazard', 'sim0-hazard-labels-for-woocommerce' ),
			'GHS09' => __( 'Environment', 'sim0-hazard-labels-for-woocommerce' ),
		);
	}

	/**
	 * Signal words.
	 *
	 * @return array<string, string>
	 */
	public static function signal_words() {
		return array(
			'danger'  => __( 'Danger', 'sim0-hazard-labels-for-woocommerce' ),
			'warning' => __( 'Warning', 'sim0-hazard-labels-for-woocommerce' ),
		);
	}

	/**
	 * Pictogram image URL.
	 *
	 * @param string $code Pictogram code.
	 * @return string
	 */
	public static function pictogram_url( $code ) {
		return SIM0HZL_URL . 'assets/img/' . strtolower( $code ) . '.svg';
	}
}
