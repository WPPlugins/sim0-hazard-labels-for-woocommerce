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
		add_action( 'restrict_manage_posts', array( __CLASS__, 'render_list_filter' ), 20 );
		add_action( 'pre_get_posts', array( __CLASS__, 'apply_list_filter' ) );
		add_filter( 'posts_where', array( __CLASS__, 'filter_list_where' ), 10, 2 );
		add_action( 'woocommerce_product_bulk_edit_end', array( __CLASS__, 'render_bulk_edit' ) );
		add_action( 'woocommerce_product_bulk_edit_save', array( __CLASS__, 'save_bulk_edit' ) );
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
	 * Short human-readable summary of an active hazard label for the Products list tooltip.
	 *
	 * @param array{pictograms: array<int, string>, signal: string, hazard: array<string, string>, precaution: array<string, string>, substances: string, ufi: string, supplier_name: string, supplier_address: string, supplier_phone: string, quantity: string, sds_url: string} $label Active label elements.
	 * @return string
	 */
	private static function label_summary( array $label ): string {
		$parts        = array();
		$signal_words = Sim0HZL_Statements::signal_words();
		if ( '' !== $label['signal'] && isset( $signal_words[ $label['signal'] ] ) ) {
			$parts[] = $signal_words[ $label['signal'] ];
		}
		if ( ! empty( $label['pictograms'] ) ) {
			$parts[] = implode( ', ', $label['pictograms'] );
		}
		$h_count = count( $label['hazard'] );
		if ( $h_count > 0 ) {
			$parts[] = sprintf(
				/* translators: %d: number of hazard statements */
				_n( '%d hazard statement', '%d hazard statements', $h_count, 'sim0-hazard-labels-for-woocommerce' ),
				$h_count
			);
		}
		$p_count = count( $label['precaution'] );
		if ( $p_count > 0 ) {
			$parts[] = sprintf(
				/* translators: %d: number of precautionary statements */
				_n( '%d precautionary statement', '%d precautionary statements', $p_count, 'sim0-hazard-labels-for-woocommerce' ),
				$p_count
			);
		}
		return implode( '; ', $parts );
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
		$label = Sim0HZL_Data::get_label( $product );
		if ( null !== $label ) {
			$summary = self::label_summary( $label );
			if ( '' !== $summary ) {
				echo '<span class="sim0hzl-col-shown" title="' . esc_attr( $summary ) . '">' . esc_html__( 'Shown', 'sim0-hazard-labels-for-woocommerce' ) . '</span>';
			} else {
				echo '<span class="sim0hzl-col-shown">' . esc_html__( 'Shown', 'sim0-hazard-labels-for-woocommerce' ) . '</span>';
			}
		} else {
			echo '<span class="sim0hzl-col-unset">' . esc_html__( 'Not set', 'sim0-hazard-labels-for-woocommerce' ) . '</span>';
		}
	}

	/**
	 * Allowed filter values for the Products list dropdown.
	 *
	 * @return array<int, string>
	 */
	private static function allowed_list_filters(): array {
		$allowed = array( 'on', 'off', 'danger', 'warning' );
		foreach ( array_keys( Sim0HZL_Statements::pictograms() ) as $code ) {
			$allowed[] = strtolower( $code );
		}
		return $allowed;
	}

	/**
	 * Read the validated hazard label Products list filter value from the query string.
	 *
	 * @return string One of 'on', 'off', 'danger', 'warning', 'ghs01'..'ghs09', or ''.
	 */
	public static function get_list_filter(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only Products list filter.
		if ( ! isset( $_GET['sim0hzl_filter'] ) || ! is_scalar( $_GET['sim0hzl_filter'] ) ) {
			return '';
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only Products list filter.
		$value = sanitize_key( wp_unslash( (string) $_GET['sim0hzl_filter'] ) );
		return in_array( $value, self::allowed_list_filters(), true ) ? $value : '';
	}

	/**
	 * Render the hazard label filter dropdown in Products > All Products.
	 *
	 * @param string $post_type Current list table post type.
	 * @return void
	 */
	public static function render_list_filter( $post_type ): void {
		if ( 'product' !== $post_type || self::is_paused() ) {
			return;
		}
		$current = self::get_list_filter();
		$options = array(
			''        => __( 'Filter by hazard label', 'sim0-hazard-labels-for-woocommerce' ),
			'on'      => __( 'Hazard label: Shown', 'sim0-hazard-labels-for-woocommerce' ),
			'off'     => __( 'Hazard label: Not set', 'sim0-hazard-labels-for-woocommerce' ),
			'danger'  => __( 'Hazard label: Danger', 'sim0-hazard-labels-for-woocommerce' ),
			'warning' => __( 'Hazard label: Warning', 'sim0-hazard-labels-for-woocommerce' ),
		);
		foreach ( Sim0HZL_Statements::pictograms() as $code => $name ) {
			$options[ strtolower( $code ) ] = sprintf(
				/* translators: 1: GHS pictogram code, 2: pictogram name */
				__( 'Pictogram: %1$s %2$s', 'sim0-hazard-labels-for-woocommerce' ),
				$code,
				$name
			);
		}
		echo '<select name="sim0hzl_filter" id="sim0hzl_filter" aria-label="' . esc_attr__( 'Filter by hazard label', 'sim0-hazard-labels-for-woocommerce' ) . '">';
		foreach ( $options as $value => $label ) {
			echo '<option value="' . esc_attr( $value ) . '"' . selected( $current, $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
	}

	/**
	 * Apply the hazard label filter to the Products list main query.
	 *
	 * @param mixed $query Main WP_Query instance.
	 * @return void
	 */
	public static function apply_list_filter( $query ): void {
		if ( ! $query instanceof WP_Query || ! is_admin() || ! $query->is_main_query() || self::is_paused() ) {
			return;
		}
		if ( 'product' !== $query->get( 'post_type' ) ) {
			return;
		}
		$filter = self::get_list_filter();
		if ( '' === $filter ) {
			return;
		}
		$query->set( 'sim0hzl_list_filter', $filter );
	}

	/**
	 * Append SQL EXISTS / NOT EXISTS clauses for the hazard label Products list filter.
	 *
	 * @param string $where SQL WHERE clause.
	 * @param mixed  $query WP_Query instance.
	 * @return string
	 */
	public static function filter_list_where( $where, $query ): string {
		if ( ! $query instanceof WP_Query || self::is_paused() ) {
			return $where;
		}
		$filter = $query->get( 'sim0hzl_list_filter' );
		if ( ! is_string( $filter ) || ! in_array( $filter, self::allowed_list_filters(), true ) ) {
			return $where;
		}
		global $wpdb;
		$sql = null;

		if ( 'on' === $filter ) {
			$sql = $wpdb->prepare(
				" AND EXISTS ( SELECT 1 FROM {$wpdb->postmeta} AS sim0hzl_pm WHERE sim0hzl_pm.post_id = {$wpdb->posts}.ID AND ( ( sim0hzl_pm.meta_key = %s AND sim0hzl_pm.meta_value IN ( %s, %s ) ) OR ( sim0hzl_pm.meta_key IN ( %s, %s, %s ) AND sim0hzl_pm.meta_value LIKE %s AND sim0hzl_pm.meta_value != %s ) ) ) AND NOT EXISTS ( SELECT 1 FROM {$wpdb->postmeta} AS sim0hzl_hide WHERE sim0hzl_hide.post_id = {$wpdb->posts}.ID AND sim0hzl_hide.meta_key = %s AND sim0hzl_hide.meta_value = %s )",
				'_sim0hzl_signal',
				'danger',
				'warning',
				'_sim0hzl_pictograms',
				'_sim0hzl_hazard',
				'_sim0hzl_precaution',
				'a:%',
				'a:0:{}',
				'_sim0hzl_show',
				'no'
			);
		} elseif ( 'off' === $filter ) {
			$sql = $wpdb->prepare(
				" AND ( EXISTS ( SELECT 1 FROM {$wpdb->postmeta} AS sim0hzl_hide WHERE sim0hzl_hide.post_id = {$wpdb->posts}.ID AND sim0hzl_hide.meta_key = %s AND sim0hzl_hide.meta_value = %s ) OR NOT EXISTS ( SELECT 1 FROM {$wpdb->postmeta} AS sim0hzl_pm WHERE sim0hzl_pm.post_id = {$wpdb->posts}.ID AND ( ( sim0hzl_pm.meta_key = %s AND sim0hzl_pm.meta_value IN ( %s, %s ) ) OR ( sim0hzl_pm.meta_key IN ( %s, %s, %s ) AND sim0hzl_pm.meta_value LIKE %s AND sim0hzl_pm.meta_value != %s ) ) ) )",
				'_sim0hzl_show',
				'no',
				'_sim0hzl_signal',
				'danger',
				'warning',
				'_sim0hzl_pictograms',
				'_sim0hzl_hazard',
				'_sim0hzl_precaution',
				'a:%',
				'a:0:{}'
			);
		} elseif ( 'danger' === $filter || 'warning' === $filter ) {
			$sql = $wpdb->prepare(
				" AND EXISTS ( SELECT 1 FROM {$wpdb->postmeta} AS sim0hzl_pm WHERE sim0hzl_pm.post_id = {$wpdb->posts}.ID AND sim0hzl_pm.meta_key = %s AND sim0hzl_pm.meta_value = %s ) AND NOT EXISTS ( SELECT 1 FROM {$wpdb->postmeta} AS sim0hzl_hide WHERE sim0hzl_hide.post_id = {$wpdb->posts}.ID AND sim0hzl_hide.meta_key = %s AND sim0hzl_hide.meta_value = %s )",
				'_sim0hzl_signal',
				$filter,
				'_sim0hzl_show',
				'no'
			);
		} else {
			$code = strtoupper( $filter );
			$like = '%' . $wpdb->esc_like( 's:' . strlen( $code ) . ':"' . $code . '";' ) . '%';
			$sql  = $wpdb->prepare(
				" AND EXISTS ( SELECT 1 FROM {$wpdb->postmeta} AS sim0hzl_pm WHERE sim0hzl_pm.post_id = {$wpdb->posts}.ID AND sim0hzl_pm.meta_key = %s AND sim0hzl_pm.meta_value LIKE %s ) AND NOT EXISTS ( SELECT 1 FROM {$wpdb->postmeta} AS sim0hzl_hide WHERE sim0hzl_hide.post_id = {$wpdb->posts}.ID AND sim0hzl_hide.meta_key = %s AND sim0hzl_hide.meta_value = %s )",
				'_sim0hzl_pictograms',
				$like,
				'_sim0hzl_show',
				'no'
			);
		}

		if ( is_string( $sql ) ) {
			$where .= $sql;
		}
		return $where;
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
	 * Styles for the product editor and product list.
	 *
	 * @param string $hook Admin page hook.
	 * @return void
	 */
	public static function enqueue( $hook ) {
		$list_screen = get_current_screen();
		if ( 'edit.php' === $hook && $list_screen && 'edit-product' === $list_screen->id ) {
			wp_register_style( 'sim0hzl-list', false, array(), SIM0HZL_VERSION );
			wp_enqueue_style( 'sim0hzl-list' );
			wp_add_inline_style( 'sim0hzl-list', '.wp-list-table .column-sim0hzl{width:8.5em;}.sim0hzl-col-shown{color:#007017;font-weight:600;}.sim0hzl-col-unset{color:#646970;}.inline-edit-row .sim0hzl-bulk{clear:both;}.inline-edit-row .sim0hzl-bulk label{display:flow-root;clear:both;margin:.3em 0;}.inline-edit-row .sim0hzl-bulk span.title{line-height:1.4;padding-top:.25em;}.inline-edit-row .sim0hzl-bulk select{width:auto;min-width:12em;max-width:100%;}.inline-edit-row .sim0hzl-bulk-pictograms{display:grid;grid-template-columns:repeat(auto-fill,minmax(14em,1fr));gap:.1em 1em;margin:.2em 0 .5em;padding:0;list-style:none}.inline-edit-row .sim0hzl-bulk-pictograms label{display:inline;float:none;clear:none;}' );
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

	/**
	 * Check whether the product editor integration is paused.
	 *
	 * @return bool
	 */
	public static function is_paused() {
		return false === has_filter( 'woocommerce_product_data_tabs', array( __CLASS__, 'add_tab' ) );
	}

	/**
	 * Render a select field for bulk editing.
	 *
	 * @param string                    $name    Field name.
	 * @param array<int|string, string> $options Option values and labels.
	 * @return void
	 */
	private static function bulk_select( $name, $options ) {
		echo '<select name="' . esc_attr( $name ) . '">';
		foreach ( $options as $value => $label ) {
			echo '<option value="' . esc_attr( (string) $value ) . '">' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
	}

	/**
	 * Render the hazard label bulk edit fields.
	 *
	 * @return void
	 */
	public static function render_bulk_edit() {
		if ( self::is_paused() ) {
			return;
		}

		$no_change = array(
			'' => __( 'No change', 'sim0-hazard-labels-for-woocommerce' ),
		);
		$show      = $no_change + array(
			'yes' => __( 'Yes', 'sim0-hazard-labels-for-woocommerce' ),
			'no'  => __( 'No', 'sim0-hazard-labels-for-woocommerce' ),
		);
		$signal    = $no_change + array(
			'none' => __( 'None', 'sim0-hazard-labels-for-woocommerce' ),
		) + Sim0HZL_Statements::signal_words();
		$modes     = $no_change + array(
			'add'     => __( 'Add ticked', 'sim0-hazard-labels-for-woocommerce' ),
			'remove'  => __( 'Remove ticked', 'sim0-hazard-labels-for-woocommerce' ),
			'replace' => __( 'Use only ticked', 'sim0-hazard-labels-for-woocommerce' ),
		);

		echo '<div class="inline-edit-group sim0hzl-bulk">';

		echo '<label><span class="title">' . esc_html__( 'Show label', 'sim0-hazard-labels-for-woocommerce' ) . '</span><span class="input-text-wrap">';
		self::bulk_select( 'sim0hzl_bulk_show', $show );
		echo '</span></label>';

		echo '<label><span class="title">' . esc_html__( 'Signal word', 'sim0-hazard-labels-for-woocommerce' ) . '</span><span class="input-text-wrap">';
		self::bulk_select( 'sim0hzl_bulk_signal', $signal );
		echo '</span></label>';

		echo '<label><span class="title">' . esc_html__( 'Pictograms', 'sim0-hazard-labels-for-woocommerce' ) . '</span><span class="input-text-wrap">';
		self::bulk_select( 'sim0hzl_bulk_pictogram_mode', $modes );
		echo '</span></label>';

		echo '<div class="sim0hzl-bulk-picks" role="group" aria-label="' . esc_attr__( 'Pictograms to add, remove or use', 'sim0-hazard-labels-for-woocommerce' ) . '">';
		echo '<ul class="sim0hzl-bulk-pictograms">';
		foreach ( Sim0HZL_Statements::pictograms() as $code => $name ) {
			echo '<li><label><input type="checkbox" name="sim0hzl_bulk_pictograms[]" value="' . esc_attr( $code ) . '" /> ';
			echo esc_html( $code . ' ' . $name ) . '</label></li>';
		}
		echo '</ul></div>';

		echo '</div>';
	}

	/**
	 * Save the requested hazard label bulk edit changes.
	 *
	 * @param mixed $product Product being saved.
	 * @return void
	 */
	public static function save_bulk_edit( $product ) {
		if ( self::is_paused() || ! $product instanceof WC_Product ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $product->get_id() ) ) {
			return;
		}

		if (
			! isset( $_REQUEST['woocommerce_quick_edit_nonce'] ) ||
			! is_scalar( $_REQUEST['woocommerce_quick_edit_nonce'] ) ||
			! wp_verify_nonce(
				sanitize_text_field( wp_unslash( (string) $_REQUEST['woocommerce_quick_edit_nonce'] ) ),
				'woocommerce_quick_edit_nonce'
			)
		) {
			return;
		}

		$changed = false;

		if ( isset( $_REQUEST['sim0hzl_bulk_show'] ) && is_scalar( $_REQUEST['sim0hzl_bulk_show'] ) ) {
			$show = trim( wp_unslash( (string) $_REQUEST['sim0hzl_bulk_show'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validated against the allowed values below.
			if ( in_array( $show, array( 'yes', 'no' ), true ) && $show !== $product->get_meta( '_sim0hzl_show', true ) ) {
				$product->update_meta_data( '_sim0hzl_show', $show );
				$changed = true;
			}
		}

		if ( isset( $_REQUEST['sim0hzl_bulk_signal'] ) && is_scalar( $_REQUEST['sim0hzl_bulk_signal'] ) ) {
			$signal       = trim( wp_unslash( (string) $_REQUEST['sim0hzl_bulk_signal'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validated against the allowed values below.
			$signal_words = Sim0HZL_Statements::signal_words();
			if ( 'none' === $signal || ( '' !== $signal && array_key_exists( $signal, $signal_words ) ) ) {
				$signal = 'none' === $signal ? '' : $signal;
				if ( $signal !== $product->get_meta( '_sim0hzl_signal', true ) ) {
					$product->update_meta_data( '_sim0hzl_signal', $signal );
					$changed = true;
				}
			}
		}

		if ( isset( $_REQUEST['sim0hzl_bulk_pictogram_mode'] ) && is_scalar( $_REQUEST['sim0hzl_bulk_pictogram_mode'] ) ) {
			$mode = trim( wp_unslash( (string) $_REQUEST['sim0hzl_bulk_pictogram_mode'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validated against the allowed values below.
			if ( in_array( $mode, array( 'add', 'remove', 'replace' ), true ) ) {
				$choices = Sim0HZL_Statements::pictograms();
				$raw     = isset( $_REQUEST['sim0hzl_bulk_pictograms'] ) && is_array( $_REQUEST['sim0hzl_bulk_pictograms'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_REQUEST['sim0hzl_bulk_pictograms'] ) ) : array();
				$ticked  = Sim0HZL_Data::filter_codes( $raw, $choices );

				if ( 'replace' === $mode || ! empty( $ticked ) ) {
					$data    = Sim0HZL_Data::get_own( $product );
					$current = $data['pictograms'];

					if ( 'add' === $mode ) {
						$result = array_merge( $current, $ticked );
					} elseif ( 'remove' === $mode ) {
						$result = array_values( array_diff( $current, $ticked ) );
					} else {
						$result = $ticked;
					}

					$result = Sim0HZL_Data::filter_codes( $result, $choices );
					if ( $result !== $current ) {
						$product->update_meta_data( '_sim0hzl_pictograms', $result );
						$changed = true;
					}
				}
			}
		}

		if ( $changed ) {
			$product->save();
		}
	}
}
