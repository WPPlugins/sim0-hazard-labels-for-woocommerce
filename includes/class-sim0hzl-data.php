<?php
/**
 * Product label data.
 *
 * @package Sim0_Hazard_Labels
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads, validates and saves the hazard label of a product.
 */
final class Sim0HZL_Data {

	/**
	 * Text fields stored as product meta.
	 */
	const TEXT_FIELDS = array( 'substances', 'ufi', 'supplier_name', 'supplier_address', 'supplier_phone', 'quantity', 'sds_url' );

	/**
	 * Default settings.
	 */
	const DEFAULTS = array(
		'location'         => 'tab',
		'tab_title'        => '',
		'supplier_name'    => '',
		'supplier_address' => '',
		'supplier_phone'   => '',
		'remove_data'      => 'no',
	);

	/**
	 * Get a setting.
	 *
	 * @param string $key Setting key without the sim0hzl_ prefix.
	 * @return string
	 */
	public static function option( $key ) {
		$default = isset( self::DEFAULTS[ $key ] ) ? self::DEFAULTS[ $key ] : '';
		$value   = get_option( 'sim0hzl_' . $key, $default );
		return is_scalar( $value ) ? (string) $value : $default;
	}

	/**
	 * Normalise a UFI: optional UFI: prefix, spaces ignored, upper case. Returns null when the format is wrong.
	 *
	 * @param string $value Raw value.
	 * @return string|null Empty string for empty input.
	 */
	public static function normalize_ufi( $value ) {
		$value = strtoupper( preg_replace( '/\s+/', '', (string) $value ) );
		if ( 0 === strpos( $value, 'UFI:' ) ) {
			$value = substr( $value, 4 );
		}
		if ( '' === $value ) {
			return '';
		}
		return preg_match( '/^[0-9A-Z]{4}-[0-9A-Z]{4}-[0-9A-Z]{4}-[0-9A-Z]{4}$/', $value ) ? $value : null;
	}

	/**
	 * Validate a web link (http or https only). Returns null when the link is not usable.
	 *
	 * @param string $value Raw value.
	 * @return string|null Empty string for empty input.
	 */
	public static function normalize_url( $value ) {
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return '';
		}
		if ( ! preg_match( '#^https?://#i', $value ) ) {
			return null;
		}
		$url = esc_url_raw( $value, array( 'http', 'https' ) );
		// A link that sanitizing would change (quotes, angle brackets, other unsafe characters) is refused, not rewritten.
		if ( str_replace( ' ', '%20', $value ) !== $url ) {
			return null;
		}
		$host = wp_parse_url( $url, PHP_URL_HOST );
		return is_string( $host ) && '' !== $host ? $url : null;
	}

	/**
	 * Keep only known codes, in the order of the built-in list.
	 *
	 * @param mixed                 $codes Submitted codes.
	 * @param array<string, string> $known Known codes.
	 * @return array<int, string>
	 */
	public static function filter_codes( $codes, $known ) {
		if ( ! is_array( $codes ) ) {
			return array();
		}
		$picked = array();
		foreach ( $codes as $code ) {
			if ( is_string( $code ) ) {
				$picked[ $code ] = true;
			}
		}
		return array_values(
			array_filter(
				array_keys( $known ),
				static function ( $code ) use ( $picked ) {
					return isset( $picked[ $code ] );
				}
			)
		);
	}

	/**
	 * A product's own saved values.
	 *
	 * @param WC_Product $product Product.
	 * @return array{pictograms: array<int, string>, signal: string, hazard: array<int, string>, precaution: array<int, string>, substances: string, ufi: string, supplier_name: string, supplier_address: string, supplier_phone: string, quantity: string, sds_url: string, show: string}
	 */
	public static function get_own( $product ) {
		$list = static function ( $key ) use ( $product ) {
			$value = $product->get_meta( '_sim0hzl_' . $key );
			return is_array( $value ) ? array_values( array_filter( $value, 'is_string' ) ) : array();
		};
		$text = static function ( $key ) use ( $product ) {
			$value = $product->get_meta( '_sim0hzl_' . $key );
			return is_string( $value ) ? $value : '';
		};
		$show = $text( 'show' );
		return array(
			'pictograms'       => $list( 'pictograms' ),
			'signal'           => $text( 'signal' ),
			'hazard'           => $list( 'hazard' ),
			'precaution'       => $list( 'precaution' ),
			'substances'       => $text( 'substances' ),
			'ufi'              => $text( 'ufi' ),
			'supplier_name'    => $text( 'supplier_name' ),
			'supplier_address' => $text( 'supplier_address' ),
			'supplier_phone'   => $text( 'supplier_phone' ),
			'quantity'         => $text( 'quantity' ),
			'sds_url'          => $text( 'sds_url' ),
			'show'             => 'no' === $show ? 'no' : 'yes',
		);
	}

	/**
	 * Sanitize and save submitted values. A UFI in the wrong format is not saved; the old value stays.
	 *
	 * @param WC_Product           $product Product.
	 * @param array<string, mixed> $raw     Unslashed submitted values.
	 * @return array<int, string> Error messages.
	 */
	public static function set( $product, $raw ) {
		$errors = array();
		$product->update_meta_data( '_sim0hzl_pictograms', self::filter_codes( $raw['pictograms'] ?? array(), Sim0HZL_Statements::pictograms() ) );
		$signal = isset( $raw['signal'] ) && is_string( $raw['signal'] ) ? sanitize_key( $raw['signal'] ) : '';
		$product->update_meta_data( '_sim0hzl_signal', isset( Sim0HZL_Statements::signal_words()[ $signal ] ) ? $signal : '' );
		$product->update_meta_data( '_sim0hzl_hazard', self::filter_codes( $raw['hazard'] ?? array(), Sim0HZL_Statements::hazard() ) );
		$product->update_meta_data( '_sim0hzl_precaution', self::filter_codes( $raw['precaution'] ?? array(), Sim0HZL_Statements::p() ) );
		foreach ( self::TEXT_FIELDS as $field ) {
			$value = isset( $raw[ $field ] ) && is_string( $raw[ $field ] ) ? $raw[ $field ] : '';
			if ( 'ufi' === $field ) {
				$ufi = self::normalize_ufi( sanitize_text_field( $value ) );
				if ( null === $ufi ) {
					$errors[] = __( 'The UFI was not saved: use the format XXXX-XXXX-XXXX-XXXX with digits and capital letters.', 'sim0-hazard-labels-for-woocommerce' );
					continue;
				}
				$value = $ufi;
			} elseif ( 'sds_url' === $field ) {
				$url = self::normalize_url( $value );
				if ( null === $url ) {
					$errors[] = __( 'The safety data sheet link was not saved: use a full web address starting with https:// or http://.', 'sim0-hazard-labels-for-woocommerce' );
					continue;
				}
				$value = $url;
			} elseif ( 'supplier_address' === $field || 'substances' === $field ) {
				$value = sanitize_textarea_field( $value );
			} else {
				$value = sanitize_text_field( $value );
			}
			$product->update_meta_data( '_sim0hzl_' . $field, $value );
		}
		$product->update_meta_data( '_sim0hzl_show', empty( $raw['show'] ) ? 'no' : 'yes' );
		return $errors;
	}

	/**
	 * The label to show for a product, with store defaults applied, or null when there is nothing to show.
	 *
	 * @param WC_Product $product Product.
	 * @return array{pictograms: array<int, string>, signal: string, hazard: array<string, string>, precaution: array<string, string>, substances: string, ufi: string, supplier_name: string, supplier_address: string, supplier_phone: string, quantity: string, sds_url: string}|null
	 */
	public static function get_label( $product ) {
		// A variation uses the label of its variable product.
		if ( $product->is_type( 'variation' ) ) {
			$parent = wc_get_product( $product->get_parent_id() );
			if ( $parent instanceof WC_Product ) {
				$product = $parent;
			}
		}
		$own = self::get_own( $product );
		if ( 'no' === $own['show'] ) {
			return null;
		}
		$known_h = Sim0HZL_Statements::hazard();
		$known_p = Sim0HZL_Statements::p();
		$hazard  = array();
		foreach ( $own['hazard'] as $code ) {
			if ( isset( $known_h[ $code ] ) ) {
				$hazard[ $code ] = Sim0HZL_Statements::shopper_text( $known_h[ $code ] );
			}
		}
		$precaution = array();
		foreach ( $own['precaution'] as $code ) {
			if ( isset( $known_p[ $code ] ) ) {
				$precaution[ $code ] = Sim0HZL_Statements::shopper_text( $known_p[ $code ] );
			}
		}
		$pictograms = array_values( array_intersect( array_keys( Sim0HZL_Statements::pictograms() ), $own['pictograms'] ) );
		if ( ! $pictograms && '' === $own['signal'] && ! $hazard && ! $precaution ) {
			return null;
		}
		$label = array(
			'pictograms'       => $pictograms,
			'signal'           => $own['signal'],
			'hazard'           => $hazard,
			'precaution'       => $precaution,
			'substances'       => $own['substances'],
			'ufi'              => $own['ufi'],
			'supplier_name'    => $own['supplier_name'],
			'supplier_address' => $own['supplier_address'],
			'supplier_phone'   => $own['supplier_phone'],
			'quantity'         => $own['quantity'],
			'sds_url'          => $own['sds_url'],
		);
		if ( '' === $label['supplier_name'] && '' === $label['supplier_address'] && '' === $label['supplier_phone'] ) {
			$label['supplier_name']    = self::option( 'supplier_name' );
			$label['supplier_address'] = self::option( 'supplier_address' );
			$label['supplier_phone']   = self::option( 'supplier_phone' );
		}

		/**
		 * Filter the hazard label shown for a product.
		 *
		 * @since 1.0.0
		 *
		 * @param array      $label   Label elements.
		 * @param WC_Product $product Product.
		 */
		$filtered = apply_filters( 'sim0hzl_label', $label, $product );
		return is_array( $filtered ) ? array_merge( $label, $filtered ) : $label;
	}
}
