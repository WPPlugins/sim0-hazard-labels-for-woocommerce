<?php
/**
 * Storefront display.
 *
 * @package Sim0_Hazard_Labels
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shows the hazard label on product pages and through a shortcode, in classic and block themes.
 */
final class Sim0HZL_Frontend {

	/**
	 * Product ids whose label was already printed on this request, so none is printed twice.
	 *
	 * @var array<int, bool>
	 */
	private static $shown = array();

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		$location = Sim0HZL_Data::option( 'location' );
		if ( 'tab' === $location ) {
			add_filter( 'woocommerce_product_tabs', array( __CLASS__, 'add_tab' ), 25 );
		} elseif ( 'after_price' === $location ) {
			add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'render_summary' ), 15 );
			add_filter( 'render_block_woocommerce/product-price', array( __CLASS__, 'render_single_block' ), 10, 3 );
		} elseif ( 'after_cart' === $location ) {
			add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'render_summary' ), 35 );
			add_filter( 'render_block_woocommerce/add-to-cart-form', array( __CLASS__, 'render_single_block' ), 10, 3 );
		}
		add_shortcode( 'sim0_hazard_label', array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
	}

	/**
	 * Register the stylesheet; it is enqueued only when a label is printed.
	 *
	 * @return void
	 */
	public static function register_assets() {
		wp_register_style( 'sim0hzl-frontend', SIM0HZL_URL . 'assets/css/frontend.css', array(), SIM0HZL_VERSION );
	}

	/**
	 * Tab title, from the settings or the default.
	 *
	 * @return string
	 */
	public static function tab_title() {
		$title = sanitize_text_field( Sim0HZL_Data::option( 'tab_title' ) );
		return '' === $title ? __( 'Hazard information', 'sim0-hazard-labels-for-woocommerce' ) : $title;
	}

	/**
	 * Add the product tab when the product has a label. Works in classic themes and in the Product Details block.
	 *
	 * @param array<string, mixed> $tabs Tabs.
	 * @return array<string, mixed>
	 */
	public static function add_tab( $tabs ) {
		global $product;
		if ( ! $product instanceof WC_Product || null === Sim0HZL_Data::get_label( $product ) ) {
			return $tabs;
		}
		$tabs['sim0hzl'] = array(
			'title'    => self::tab_title(),
			'priority' => 25,
			'callback' => array( __CLASS__, 'render_tab' ),
		);
		return $tabs;
	}

	/**
	 * Tab content.
	 *
	 * @return void
	 */
	public static function render_tab() {
		global $product;
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		$label = Sim0HZL_Data::get_label( $product );
		if ( null === $label ) {
			return;
		}
		echo '<h2>' . esc_html( self::tab_title() ) . '</h2>';
		self::render_label( $label );
	}

	/**
	 * Whether a classic hook is being run by WooCommerce's block template compatibility layer, which runs whole
	 * hooks next to one block; the block filters place the label instead.
	 *
	 * @return bool
	 */
	private static function in_block_template_hook() {
		return doing_filter( 'render_block' ) && wp_is_block_theme();
	}

	/**
	 * Classic single product summary.
	 *
	 * @return void
	 */
	public static function render_summary() {
		global $product;
		if ( self::in_block_template_hook() || ! $product instanceof WC_Product ) {
			return;
		}
		self::render_once( $product );
	}

	/**
	 * Append the label to the price or add to cart block of the product being viewed.
	 *
	 * @param string               $content  Block HTML.
	 * @param array<string, mixed> $block    Parsed block.
	 * @param WP_Block|null        $instance Block instance.
	 * @return string
	 */
	public static function render_single_block( $content, $block, $instance = null ) {
		if ( ! is_product() ) {
			return $content;
		}
		$queried    = absint( get_queried_object_id() );
		$product_id = $queried;
		if ( $instance instanceof WP_Block && isset( $instance->context['postId'] ) ) {
			$product_id = absint( $instance->context['postId'] );
		}
		if ( $queried !== $product_id ) {
			return $content;
		}
		$product = wc_get_product( $product_id );
		if ( ! $product instanceof WC_Product ) {
			return $content;
		}
		ob_start();
		self::render_once( $product );
		return $content . (string) ob_get_clean();
	}

	/**
	 * Shortcode [sim0_hazard_label id="123"]. Without an id it uses the current product.
	 *
	 * @param array<string, string>|string $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts       = shortcode_atts( array( 'id' => 0 ), is_array( $atts ) ? $atts : array(), 'sim0_hazard_label' );
		$product_id = absint( $atts['id'] );
		if ( ! $product_id ) {
			global $product;
			$product_id = $product instanceof WC_Product ? $product->get_id() : absint( get_the_ID() );
		}
		$item = $product_id ? wc_get_product( $product_id ) : null;
		if ( ! $item instanceof WC_Product || ! self::is_public( $item ) ) {
			return '';
		}
		$label = Sim0HZL_Data::get_label( $item );
		if ( null === $label ) {
			return '';
		}
		ob_start();
		self::render_label( $label );
		return (string) ob_get_clean();
	}

	/**
	 * Whether the current visitor may see a product (published and not password protected, or editable).
	 *
	 * @param WC_Product $product Product.
	 * @return bool
	 */
	private static function is_public( $product ) {
		$id = $product->is_type( 'variation' ) ? $product->get_parent_id() : $product->get_id();
		if ( current_user_can( 'edit_post', $id ) ) {
			return true;
		}
		return 'publish' === get_post_status( $id ) && ! post_password_required( $id );
	}

	/**
	 * Print a product's label once per request.
	 *
	 * @param WC_Product $product Product.
	 * @return void
	 */
	private static function render_once( $product ) {
		if ( isset( self::$shown[ $product->get_id() ] ) ) {
			return;
		}
		$label = Sim0HZL_Data::get_label( $product );
		if ( null === $label ) {
			return;
		}
		self::$shown[ $product->get_id() ] = true;
		self::render_label( $label, 'sim0hzl-label--summary' );
	}

	/**
	 * Print a list of statements.
	 *
	 * @param string                $css_class List class.
	 * @param string                $heading   Heading.
	 * @param array<string, string> $items     Code to text.
	 * @return void
	 */
	private static function render_statements( $css_class, $heading, $items ) {
		if ( ! $items ) {
			return;
		}
		echo '<div class="sim0hzl-row ' . esc_attr( $css_class ) . '"><span class="sim0hzl-heading">' . esc_html( $heading ) . '</span><ul>';
		foreach ( $items as $code => $text ) {
			echo '<li><span class="sim0hzl-code">' . esc_html( (string) $code ) . '</span> ' . esc_html( $text ) . '</li>';
		}
		echo '</ul></div>';
	}

	/**
	 * Print a label.
	 *
	 * @param array{pictograms: array<int, string>, signal: string, hazard: array<string, string>, precaution: array<string, string>, substances: string, ufi: string, supplier_name: string, supplier_address: string, supplier_phone: string, quantity: string, sds_url: string} $label     Label.
	 * @param string                                                                                                                                                                                                                                                               $css_class Extra CSS class.
	 * @return void
	 */
	public static function render_label( $label, $css_class = '' ) {
		wp_enqueue_style( 'sim0hzl-frontend' );
		$names   = Sim0HZL_Statements::pictograms();
		$signals = Sim0HZL_Statements::signal_words();
		echo '<div class="' . esc_attr( trim( 'sim0hzl-label ' . $css_class ) ) . '">';
		if ( $label['pictograms'] ) {
			echo '<ul class="sim0hzl-pictograms">';
			foreach ( $label['pictograms'] as $code ) {
				$name = isset( $names[ $code ] ) ? $names[ $code ] : $code;
				echo '<li><img src="' . esc_url( Sim0HZL_Statements::pictogram_url( $code ) ) . '" alt="' . esc_attr( $code . ' ' . $name ) . '" title="' . esc_attr( $name ) . '" width="64" height="64" /></li>';
			}
			echo '</ul>';
		}
		if ( isset( $signals[ $label['signal'] ] ) ) {
			echo '<p class="sim0hzl-signal sim0hzl-signal--' . esc_attr( $label['signal'] ) . '">' . esc_html( $signals[ $label['signal'] ] ) . '</p>';
		}
		self::render_statements( 'sim0hzl-hazard', __( 'Hazard statements', 'sim0-hazard-labels-for-woocommerce' ), $label['hazard'] );
		self::render_statements( 'sim0hzl-precaution', __( 'Precautionary statements', 'sim0-hazard-labels-for-woocommerce' ), $label['precaution'] );
		if ( '' !== $label['substances'] ) {
			echo '<div class="sim0hzl-row sim0hzl-substances"><span class="sim0hzl-heading">' . esc_html__( 'Contains', 'sim0-hazard-labels-for-woocommerce' ) . '</span><p>' . nl2br( esc_html( $label['substances'] ) ) . '</p></div>';
		}
		if ( '' !== $label['ufi'] ) {
			echo '<p class="sim0hzl-row sim0hzl-ufi">UFI: ' . esc_html( $label['ufi'] ) . '</p>';
		}
		if ( '' !== $label['quantity'] ) {
			echo '<div class="sim0hzl-row sim0hzl-quantity"><span class="sim0hzl-heading">' . esc_html__( 'Nominal quantity', 'sim0-hazard-labels-for-woocommerce' ) . '</span><p>' . esc_html( $label['quantity'] ) . '</p></div>';
		}
		if ( '' !== $label['supplier_name'] || '' !== $label['supplier_address'] || '' !== $label['supplier_phone'] ) {
			echo '<div class="sim0hzl-row sim0hzl-supplier"><span class="sim0hzl-heading">' . esc_html__( 'Supplier', 'sim0-hazard-labels-for-woocommerce' ) . '</span><p>';
			$lines = array_filter(
				array( $label['supplier_name'], $label['supplier_address'], $label['supplier_phone'] ),
				static function ( $line ) {
					return '' !== $line;
				}
			);
			echo nl2br( esc_html( implode( "\n", $lines ) ) );
			echo '</p></div>';
		}

		if ( '' !== $label['sds_url'] ) {
			echo '<p class="sim0hzl-row sim0hzl-sds"><a href="' . esc_url( $label['sds_url'] ) . '">' . esc_html__( 'Safety data sheet', 'sim0-hazard-labels-for-woocommerce' ) . '</a></p>';
		}

		/**
		 * Filter the closing note under the hazard label. Return an empty string to hide it.
		 *
		 * @since 1.0.0
		 *
		 * @param string $note  Note text.
		 * @param array  $label Label elements.
		 */
		$note = apply_filters( 'sim0hzl_label_note', __( 'Always follow the information on the product label.', 'sim0-hazard-labels-for-woocommerce' ), $label );
		if ( is_string( $note ) && '' !== $note ) {
			echo '<p class="sim0hzl-note">' . esc_html( $note ) . '</p>';
		}
		echo '</div>';
	}
}
