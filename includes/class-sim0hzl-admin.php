<?php
/**
 * Product editor fields.
 *
 * @package Sim0_Hazard_Labels
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds the Hazard labels tab to Product data for simple and variable products. A variable product's label applies to all its variations.
 */
final class Sim0HZL_Admin {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'woocommerce_product_data_tabs', array( __CLASS__, 'add_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( __CLASS__, 'render_panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save_product' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_filter( 'manage_edit-product_columns', array( __CLASS__, 'add_list_column' ), 20 );
		add_action( 'manage_product_posts_custom_column', array( __CLASS__, 'render_list_column' ), 10, 2 );
	}

	/**
	 * Add a Hazard label column to the Products list, so it is easy to see which products still need one.
	 *
	 * @param array<string, string> $columns Columns.
	 * @return array<string, string>
	 */
	public static function add_list_column( $columns ) {
		$out = array();
		foreach ( $columns as $key => $label ) {
			if ( 'date' === $key ) {
				$out['sim0hzl'] = __( 'Hazard label', 'sim0-hazard-labels-for-woocommerce' );
			}
			$out[ $key ] = $label;
		}
		if ( ! isset( $out['sim0hzl'] ) ) {
			$out['sim0hzl'] = __( 'Hazard label', 'sim0-hazard-labels-for-woocommerce' );
		}
		return $out;
	}

	/**
	 * Render the Hazard label column: Shown when the product page shows one, Not set otherwise.
	 *
	 * @param string $column  Column id.
	 * @param int    $post_id Product id.
	 * @return void
	 */
	public static function render_list_column( $column, $post_id ) {
		if ( 'sim0hzl' !== $column ) {
			return;
		}
		$product = wc_get_product( $post_id );
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		if ( null !== Sim0HZL_Data::get_label( $product ) ) {
			echo '<span class="sim0hzl-col-shown">' . esc_html__( 'Shown', 'sim0-hazard-labels-for-woocommerce' ) . '</span>';
		} else {
			echo '<span class="sim0hzl-col-unset">' . esc_html__( 'Not set', 'sim0-hazard-labels-for-woocommerce' ) . '</span>';
		}
	}

	/**
	 * Add the tab.
	 *
	 * @param array<string, mixed> $tabs Tabs.
	 * @return array<string, mixed>
	 */
	public static function add_tab( $tabs ) {
		$tabs['sim0hzl'] = array(
			'label'    => __( 'Hazard labels', 'sim0-hazard-labels-for-woocommerce' ),
			'target'   => 'sim0hzl_product_data',
			'class'    => array( 'show_if_simple', 'show_if_variable' ),
			'priority' => 75,
		);
		return $tabs;
	}

	/**
	 * Styles for the product editor.
	 *
	 * @param string $hook Admin page hook.
	 * @return void
	 */
	public static function enqueue( $hook ) {
		$list_screen = get_current_screen();
		if ( 'edit.php' === $hook && $list_screen && 'edit-product' === $list_screen->id ) {
			wp_register_style( 'sim0hzl-list', false, array(), SIM0HZL_VERSION );
			wp_enqueue_style( 'sim0hzl-list' );
			wp_add_inline_style( 'sim0hzl-list', '.wp-list-table .column-sim0hzl{width:8em;}.sim0hzl-col-unset{color:#646970;}' );
			return;
		}
		if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen || 'product' !== $screen->post_type ) {
			return;
		}
		wp_enqueue_style( 'sim0hzl-admin', SIM0HZL_URL . 'assets/css/admin.css', array(), SIM0HZL_VERSION );
	}

	/**
	 * Print a multi-select of statements.
	 *
	 * @param string                $id       Field id.
	 * @param string                $label    Label.
	 * @param array<string, string> $choices  Code to text.
	 * @param array<int, string>    $selected Selected codes.
	 * @return void
	 */
	private static function multi_select( $id, $label, $choices, $selected ) {
		echo '<p class="form-field ' . esc_attr( $id ) . '_field"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
		echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $id ) . '[]" class="wc-enhanced-select sim0hzl-statements" multiple="multiple" style="width: 50%;" data-placeholder="' . esc_attr__( 'Search by code or text', 'sim0-hazard-labels-for-woocommerce' ) . '">';
		foreach ( $choices as $code => $text ) {
			echo '<option value="' . esc_attr( $code ) . '"' . selected( in_array( (string) $code, $selected, true ), true, false ) . '>' . esc_html( $code . ' ' . $text ) . '</option>';
		}
		echo '</select></p>';
	}

	/**
	 * Render the product data panel.
	 *
	 * @return void
	 */
	public static function render_panel() {
		global $product_object;
		if ( ! $product_object instanceof WC_Product ) {
			return;
		}
		$data = Sim0HZL_Data::get_own( $product_object );

		echo '<div id="sim0hzl_product_data" class="panel woocommerce_options_panel hidden">';
		echo '<input type="hidden" name="sim0hzl_panel" value="1" />';

		echo '<div class="options_group">';
		woocommerce_wp_checkbox(
			array(
				'id'          => 'sim0hzl_show',
				'label'       => __( 'Show on product page', 'sim0-hazard-labels-for-woocommerce' ),
				'description' => __( 'Show the hazard label elements entered below on the product page.', 'sim0-hazard-labels-for-woocommerce' ),
				'value'       => $data['show'],
				'cbvalue'     => 'yes',
			)
		);
		echo '</div>';

		echo '<div class="options_group"><fieldset class="form-field sim0hzl_pictograms_field"><legend>' . esc_html__( 'Pictograms', 'sim0-hazard-labels-for-woocommerce' ) . '</legend><ul class="sim0hzl-pictogram-choices">';
		foreach ( Sim0HZL_Statements::pictograms() as $code => $name ) {
			echo '<li><label><input type="checkbox" name="sim0hzl_pictograms[]" value="' . esc_attr( $code ) . '"' . checked( in_array( $code, $data['pictograms'], true ), true, false ) . ' /> ';
			echo '<img src="' . esc_url( Sim0HZL_Statements::pictogram_url( $code ) ) . '" alt="" width="40" height="40" /> ';
			echo esc_html( $code . ' ' . $name ) . '</label></li>';
		}
		echo '</ul></fieldset>';
		woocommerce_wp_select(
			array(
				'id'      => 'sim0hzl_signal',
				'label'   => __( 'Signal word', 'sim0-hazard-labels-for-woocommerce' ),
				'options' => array( '' => __( 'None', 'sim0-hazard-labels-for-woocommerce' ) ) + Sim0HZL_Statements::signal_words(),
				'value'   => $data['signal'],
			)
		);
		echo '</div>';

		echo '<div class="options_group">';
		self::multi_select( 'sim0hzl_hazard', __( 'Hazard statements (H and EUH)', 'sim0-hazard-labels-for-woocommerce' ), Sim0HZL_Statements::hazard(), $data['hazard'] );
		self::multi_select( 'sim0hzl_precaution', __( 'Precautionary statements (P)', 'sim0-hazard-labels-for-woocommerce' ), Sim0HZL_Statements::p(), $data['precaution'] );
		echo '</div>';

		echo '<div class="options_group">';
		woocommerce_wp_textarea_input(
			array(
				'id'          => 'sim0hzl_substances',
				'label'       => __( 'Hazardous substances', 'sim0-hazard-labels-for-woocommerce' ),
				'description' => __( 'The substances named on the product label, for example Contains: linalool.', 'sim0-hazard-labels-for-woocommerce' ),
				'desc_tip'    => true,
				'value'       => $data['substances'],
				'rows'        => 2,
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'          => 'sim0hzl_ufi',
				'label'       => __( 'UFI', 'sim0-hazard-labels-for-woocommerce' ),
				'placeholder' => 'XXXX-XXXX-XXXX-XXXX',
				'description' => __( 'Unique formula identifier, 16 characters in four groups. The UFI: prefix is optional.', 'sim0-hazard-labels-for-woocommerce' ),
				'desc_tip'    => true,
				'value'       => $data['ufi'],
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'          => 'sim0hzl_quantity',
				'label'       => __( 'Nominal quantity', 'sim0-hazard-labels-for-woocommerce' ),
				'placeholder' => __( '500 ml', 'sim0-hazard-labels-for-woocommerce' ),
				'value'       => $data['quantity'],
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'          => 'sim0hzl_sds_url',
				'label'       => __( 'Safety data sheet link', 'sim0-hazard-labels-for-woocommerce' ),
				'placeholder' => 'https://',
				'type'        => 'url',
				'description' => __( 'Optional. A link to the safety data sheet, for example a PDF in your Media Library.', 'sim0-hazard-labels-for-woocommerce' ),
				'desc_tip'    => true,
				'value'       => $data['sds_url'],
			)
		);
		echo '</div>';

		echo '<div class="options_group">';
		echo '<p class="sim0hzl-note">' . esc_html__( 'Supplier details. Leave all three empty to use the store default from the settings.', 'sim0-hazard-labels-for-woocommerce' ) . '</p>';
		woocommerce_wp_text_input(
			array(
				'id'    => 'sim0hzl_supplier_name',
				'label' => __( 'Supplier name', 'sim0-hazard-labels-for-woocommerce' ),
				'value' => $data['supplier_name'],
			)
		);
		woocommerce_wp_textarea_input(
			array(
				'id'    => 'sim0hzl_supplier_address',
				'label' => __( 'Supplier address', 'sim0-hazard-labels-for-woocommerce' ),
				'value' => $data['supplier_address'],
				'rows'  => 3,
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'    => 'sim0hzl_supplier_phone',
				'label' => __( 'Supplier phone', 'sim0-hazard-labels-for-woocommerce' ),
				'value' => $data['supplier_phone'],
			)
		);
		echo '</div>';
		echo '</div>';
	}

	/**
	 * Save product fields. WooCommerce verifies the product edit nonce and the edit_post capability before
	 * this hook runs; the capability is checked again here.
	 *
	 * @param WC_Product $product Product being saved.
	 * @return void
	 */
	public static function save_product( $product ) {
		if ( ! current_user_can( 'edit_post', $product->get_id() ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified by WC_Admin_Meta_Boxes::save_meta_boxes().
		if ( empty( $_POST['sim0hzl_panel'] ) ) {
			return;
		}
		$raw = array();
		foreach ( array( 'pictograms', 'hazard', 'precaution' ) as $field ) {
			$raw[ $field ] = isset( $_POST[ 'sim0hzl_' . $field ] ) && is_array( $_POST[ 'sim0hzl_' . $field ] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST[ 'sim0hzl_' . $field ] ) ) : array();
		}
		foreach ( array_merge( array( 'signal', 'show' ), Sim0HZL_Data::TEXT_FIELDS ) as $field ) {
			$raw[ $field ] = isset( $_POST[ 'sim0hzl_' . $field ] ) && is_string( $_POST[ 'sim0hzl_' . $field ] ) ? wp_unslash( $_POST[ 'sim0hzl_' . $field ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized in Sim0HZL_Data::set().
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		foreach ( Sim0HZL_Data::set( $product, $raw ) as $error ) {
			WC_Admin_Meta_Boxes::add_error( $error );
		}
	}
}
