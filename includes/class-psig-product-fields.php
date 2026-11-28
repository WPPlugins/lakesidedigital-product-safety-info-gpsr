<?php
/**
 * Product and variation edit fields.
 *
 * @package ProductSafetyInfoGPSR
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds the "Product safety" data tab and variation fields.
 */
class PSIG_Product_Fields {

	/**
	 * Hook into WooCommerce.
	 */
	public static function init() {
		add_filter( 'woocommerce_product_data_tabs', array( __CLASS__, 'add_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( __CLASS__, 'render_panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save_product' ) );
		add_action( 'woocommerce_product_after_variable_attributes', array( __CLASS__, 'render_variation' ), 10, 3 );
		add_action( 'woocommerce_save_product_variation', array( __CLASS__, 'save_variation' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * Enqueue the media picker script on product edit screens.
	 *
	 * @param string $hook Current admin page.
	 */
	public static function enqueue( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || 'product' !== $screen->post_type || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script( 'psig-admin', PSIG_URL . 'assets/js/admin.js', array( 'jquery' ), PSIG_VERSION, true );
		wp_localize_script(
			'psig-admin',
			'psigAdmin',
			array(
				'title'  => __( 'Select safety documents', 'lakesidedigital-product-safety-info-gpsr' ),
				'button' => __( 'Use these documents', 'lakesidedigital-product-safety-info-gpsr' ),
				'remove' => __( 'Remove', 'lakesidedigital-product-safety-info-gpsr' ),
			)
		);
		wp_enqueue_style( 'psig-admin', PSIG_URL . 'assets/css/admin.css', array(), PSIG_VERSION );
	}

	/**
	 * Add the product data tab.
	 *
	 * @param array<string, array<string, mixed>> $tabs Tabs.
	 * @return array<string, array<string, mixed>>
	 */
	public static function add_tab( $tabs ) {
		$tabs['psig_safety'] = array(
			'label'    => __( 'Product safety', 'lakesidedigital-product-safety-info-gpsr' ),
			'target'   => 'psig_safety_data',
			'class'    => array(),
			'priority' => 75,
		);
		return $tabs;
	}

	/**
	 * Build select options with an empty first entry.
	 *
	 * @param string $type  Entity post type.
	 * @param string $empty_label Label of the empty option.
	 * @return array<int|string, string>
	 */
	private static function select_options( $type, $empty_label ) {
		return array( '' => $empty_label ) + PSIG_Entities::options( $type );
	}

	/**
	 * Render the product data panel.
	 */
	public static function render_panel() {
		global $post;
		$product = wc_get_product( $post->ID );
		if ( ! $product ) {
			return;
		}

		echo '<div id="psig_safety_data" class="panel woocommerce_options_panel hidden">';
		wp_nonce_field( 'psig_save_product', 'psig_product_nonce' );

		echo '<div class="options_group">';
		woocommerce_wp_select(
			array(
				'id'          => '_psig_manufacturer_id',
				'label'       => __( 'Manufacturer', 'lakesidedigital-product-safety-info-gpsr' ),
				'options'     => self::select_options( PSIG_Entities::MANUFACTURER, __( '— None —', 'lakesidedigital-product-safety-info-gpsr' ) ),
				'value'       => $product->get_meta( '_psig_manufacturer_id', true ),
				'desc_tip'    => true,
				'description' => __( 'Manage manufacturers under Products > Manufacturers.', 'lakesidedigital-product-safety-info-gpsr' ),
			)
		);
		woocommerce_wp_select(
			array(
				'id'          => '_psig_responsible_id',
				'label'       => __( 'EU responsible person', 'lakesidedigital-product-safety-info-gpsr' ),
				'options'     => self::select_options( PSIG_Entities::RESPONSIBLE, __( '— None —', 'lakesidedigital-product-safety-info-gpsr' ) ),
				'value'       => $product->get_meta( '_psig_responsible_id', true ),
				'desc_tip'    => true,
				'description' => __( 'Usually needed when the manufacturer is established outside the EU. Manage entries under Products > Responsible persons.', 'lakesidedigital-product-safety-info-gpsr' ),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'          => '_psig_identifier',
				'label'       => __( 'Product identifier', 'lakesidedigital-product-safety-info-gpsr' ),
				'value'       => $product->get_meta( '_psig_identifier', true ),
				'placeholder' => __( 'e.g. Type ABC-123, batch 2026-07', 'lakesidedigital-product-safety-info-gpsr' ),
				'desc_tip'    => true,
				'description' => __( 'Type, model, batch or serial number. SKU and GTIN can be shown in addition (see settings).', 'lakesidedigital-product-safety-info-gpsr' ),
			)
		);
		echo '</div><div class="options_group">';
		woocommerce_wp_textarea_input(
			array(
				'id'          => '_psig_warnings',
				'label'       => __( 'Warnings and safety information', 'lakesidedigital-product-safety-info-gpsr' ),
				'value'       => $product->get_meta( '_psig_warnings', true ),
				'rows'        => 6,
				'style'       => 'height:auto',
				'desc_tip'    => true,
				'description' => __( 'Warnings or safety information that are on the product or its packaging. Basic HTML is allowed.', 'lakesidedigital-product-safety-info-gpsr' ),
			)
		);

		$doc_ids = array_filter( array_map( 'absint', explode( ',', (string) $product->get_meta( '_psig_documents', true ) ) ) );
		echo '<p class="form-field psig-documents-field"><label>' . esc_html__( 'Safety documents', 'lakesidedigital-product-safety-info-gpsr' ) . '</label>';
		echo '<input type="hidden" id="_psig_documents" name="_psig_documents" value="' . esc_attr( implode( ',', $doc_ids ) ) . '" />';
		echo '<span class="psig-documents-list">';
		foreach ( $doc_ids as $doc_id ) {
			echo '<span class="psig-doc" data-id="' . esc_attr( (string) $doc_id ) . '">' . esc_html( get_the_title( $doc_id ) ) . ' <a href="#" class="psig-doc-remove">' . esc_html__( 'Remove', 'lakesidedigital-product-safety-info-gpsr' ) . '</a></span>';
		}
		echo '</span><button type="button" class="button psig-documents-add">' . esc_html__( 'Add documents', 'lakesidedigital-product-safety-info-gpsr' ) . '</button></p>';
		echo '</div>';
		/**
		 * Fires at the end of the product safety panel, for extensions to add fields.
		 *
		 * @param WC_Product $product Product being edited.
		 */
		do_action( 'psig_product_panel_end', $product );
		echo '</div>';
	}

	/**
	 * Sanitize a comma separated list of attachment IDs.
	 *
	 * @param string $raw Raw value.
	 * @return string
	 */
	private static function sanitize_ids( $raw ) {
		$ids = array_filter( array_map( 'absint', explode( ',', $raw ) ) );
		$ids = array_filter(
			$ids,
			static function ( $id ) {
				return 'attachment' === get_post_type( $id );
			}
		);
		return implode( ',', array_unique( $ids ) );
	}

	/**
	 * Sanitize an entity reference.
	 *
	 * @param mixed  $raw  Raw value.
	 * @param string $type Expected post type.
	 * @return string
	 */
	private static function sanitize_entity( $raw, $type ) {
		$id = absint( $raw );
		return ( $id && get_post_type( $id ) === $type ) ? (string) $id : '';
	}

	/**
	 * Save the product level fields.
	 *
	 * @param WC_Product $product Product being saved.
	 */
	public static function save_product( $product ) {
		if ( ! isset( $_POST['psig_product_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['psig_product_nonce'] ) ), 'psig_save_product' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_product', $product->get_id() ) ) {
			return;
		}

		$product->update_meta_data( '_psig_manufacturer_id', self::sanitize_entity( isset( $_POST['_psig_manufacturer_id'] ) ? sanitize_text_field( wp_unslash( $_POST['_psig_manufacturer_id'] ) ) : '', PSIG_Entities::MANUFACTURER ) );
		$product->update_meta_data( '_psig_responsible_id', self::sanitize_entity( isset( $_POST['_psig_responsible_id'] ) ? sanitize_text_field( wp_unslash( $_POST['_psig_responsible_id'] ) ) : '', PSIG_Entities::RESPONSIBLE ) );
		$product->update_meta_data( '_psig_identifier', isset( $_POST['_psig_identifier'] ) ? sanitize_text_field( wp_unslash( $_POST['_psig_identifier'] ) ) : '' );
		$product->update_meta_data( '_psig_warnings', isset( $_POST['_psig_warnings'] ) ? wp_kses_post( wp_unslash( $_POST['_psig_warnings'] ) ) : '' );
		$product->update_meta_data( '_psig_documents', isset( $_POST['_psig_documents'] ) ? self::sanitize_ids( sanitize_text_field( wp_unslash( $_POST['_psig_documents'] ) ) ) : '' );
	}

	/**
	 * Render variation level overrides.
	 *
	 * @param int     $loop           Variation index.
	 * @param array   $variation_data Variation data (unused).
	 * @param WP_Post $variation      Variation post.
	 */
	public static function render_variation( $loop, $variation_data, $variation ) {
		$product = wc_get_product( $variation->ID );
		if ( ! $product ) {
			return;
		}
		$inherit = __( '— Same as parent —', 'lakesidedigital-product-safety-info-gpsr' );

		echo '<div class="psig-variation-fields">';
		wp_nonce_field( 'psig_save_variation_' . $variation->ID, 'psig_variation_nonce[' . (int) $loop . ']' );
		echo '<p class="form-row form-row-full"><strong>' . esc_html__( 'Product safety (leave empty to use the parent product values)', 'lakesidedigital-product-safety-info-gpsr' ) . '</strong></p>';
		woocommerce_wp_select(
			array(
				'id'            => '_psig_manufacturer_id_' . $loop,
				'name'          => '_psig_manufacturer_id[' . $loop . ']',
				'label'         => __( 'Manufacturer', 'lakesidedigital-product-safety-info-gpsr' ),
				'options'       => self::select_options( PSIG_Entities::MANUFACTURER, $inherit ),
				'value'         => $product->get_meta( '_psig_manufacturer_id', true ),
				'wrapper_class' => 'form-row form-row-first',
			)
		);
		woocommerce_wp_select(
			array(
				'id'            => '_psig_responsible_id_' . $loop,
				'name'          => '_psig_responsible_id[' . $loop . ']',
				'label'         => __( 'EU responsible person', 'lakesidedigital-product-safety-info-gpsr' ),
				'options'       => self::select_options( PSIG_Entities::RESPONSIBLE, $inherit ),
				'value'         => $product->get_meta( '_psig_responsible_id', true ),
				'wrapper_class' => 'form-row form-row-last',
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'            => '_psig_identifier_' . $loop,
				'name'          => '_psig_identifier[' . $loop . ']',
				'label'         => __( 'Product identifier', 'lakesidedigital-product-safety-info-gpsr' ),
				'value'         => $product->get_meta( '_psig_identifier', true ),
				'wrapper_class' => 'form-row form-row-full',
			)
		);
		woocommerce_wp_textarea_input(
			array(
				'id'            => '_psig_warnings_' . $loop,
				'name'          => '_psig_warnings[' . $loop . ']',
				'label'         => __( 'Warnings and safety information', 'lakesidedigital-product-safety-info-gpsr' ),
				'value'         => $product->get_meta( '_psig_warnings', true ),
				'wrapper_class' => 'form-row form-row-full',
			)
		);
		echo '</div>';
	}

	/**
	 * Save variation level overrides.
	 *
	 * @param int $variation_id Variation ID.
	 * @param int $i            Variation index in the request.
	 */
	public static function save_variation( $variation_id, $i ) {
		$nonce = isset( $_POST['psig_variation_nonce'][ $i ] ) ? sanitize_text_field( wp_unslash( $_POST['psig_variation_nonce'][ $i ] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'psig_save_variation_' . $variation_id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_product', $variation_id ) ) {
			return;
		}
		$variation = wc_get_product( $variation_id );
		if ( ! $variation ) {
			return;
		}

		$manufacturer = isset( $_POST['_psig_manufacturer_id'][ $i ] ) ? sanitize_text_field( wp_unslash( $_POST['_psig_manufacturer_id'][ $i ] ) ) : '';
		$responsible  = isset( $_POST['_psig_responsible_id'][ $i ] ) ? sanitize_text_field( wp_unslash( $_POST['_psig_responsible_id'][ $i ] ) ) : '';
		$identifier   = isset( $_POST['_psig_identifier'][ $i ] ) ? sanitize_text_field( wp_unslash( $_POST['_psig_identifier'][ $i ] ) ) : '';
		$warnings     = isset( $_POST['_psig_warnings'][ $i ] ) ? wp_kses_post( wp_unslash( $_POST['_psig_warnings'][ $i ] ) ) : '';

		$variation->update_meta_data( '_psig_manufacturer_id', self::sanitize_entity( $manufacturer, PSIG_Entities::MANUFACTURER ) );
		$variation->update_meta_data( '_psig_responsible_id', self::sanitize_entity( $responsible, PSIG_Entities::RESPONSIBLE ) );
		$variation->update_meta_data( '_psig_identifier', $identifier );
		$variation->update_meta_data( '_psig_warnings', $warnings );
		$variation->save_meta_data();
	}
}
