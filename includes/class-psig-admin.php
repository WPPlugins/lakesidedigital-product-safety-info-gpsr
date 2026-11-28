<?php
/**
 * Admin: settings page and product list column.
 *
 * @package ProductSafetyInfoGPSR
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin screens.
 */
class PSIG_Admin {

	const PAGE = 'psig-settings';

	/**
	 * Hook into WordPress.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 60 );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_filter( 'manage_edit-product_columns', array( __CLASS__, 'add_column' ), 20 );
		add_action( 'manage_product_posts_custom_column', array( __CLASS__, 'render_column' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( PSIG_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Enqueue admin styles on the product list.
	 *
	 * @param string $hook Current admin page.
	 */
	public static function enqueue( $hook ) {
		$screen = get_current_screen();
		if ( 'edit.php' === $hook && $screen && 'product' === $screen->post_type ) {
			wp_enqueue_style( 'psig-admin', PSIG_URL . 'assets/css/admin.css', array(), PSIG_VERSION );
		}
	}

	/**
	 * Settings link on the plugins screen.
	 *
	 * @param string[] $links Links.
	 * @return string[]
	 */
	public static function action_links( $links ) {
		$url = admin_url( 'admin.php?page=' . self::PAGE );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'lakesidedigital-product-safety-info-gpsr' ) . '</a>' );
		return $links;
	}

	/**
	 * Add the settings page under WooCommerce.
	 */
	public static function menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Product Safety Info', 'lakesidedigital-product-safety-info-gpsr' ),
			__( 'Product Safety Info', 'lakesidedigital-product-safety-info-gpsr' ),
			'manage_woocommerce',
			self::PAGE,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Register the setting and fields.
	 */
	public static function register_settings() {
		register_setting(
			'psig_settings_group',
			PSIG_Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'PSIG_Settings', 'sanitize' ),
				'default'           => PSIG_Settings::defaults(),
			)
		);

		add_settings_section( 'psig_display', __( 'Display', 'lakesidedigital-product-safety-info-gpsr' ), '__return_false', self::PAGE );
		add_settings_field( 'psig_position', __( 'Position on product page', 'lakesidedigital-product-safety-info-gpsr' ), array( __CLASS__, 'field_position' ), self::PAGE, 'psig_display', array( 'label_for' => 'psig_position' ) );
		add_settings_field( 'psig_tab_title', __( 'Title', 'lakesidedigital-product-safety-info-gpsr' ), array( __CLASS__, 'field_title' ), self::PAGE, 'psig_display', array( 'label_for' => 'psig_tab_title' ) );
		add_settings_field( 'psig_identifiers', __( 'Additional identifiers', 'lakesidedigital-product-safety-info-gpsr' ), array( __CLASS__, 'field_identifiers' ), self::PAGE, 'psig_display' );

		add_settings_section( 'psig_data', __( 'Data', 'lakesidedigital-product-safety-info-gpsr' ), '__return_false', self::PAGE );
		add_settings_field( 'psig_uninstall', __( 'Uninstall', 'lakesidedigital-product-safety-info-gpsr' ), array( __CLASS__, 'field_uninstall' ), self::PAGE, 'psig_data' );
	}

	/**
	 * Position field.
	 */
	public static function field_position() {
		$current = PSIG_Settings::get( 'position' );
		echo '<select id="psig_position" name="' . esc_attr( PSIG_Settings::OPTION ) . '[position]">';
		foreach ( PSIG_Settings::positions() as $value => $label ) {
			echo '<option value="' . esc_attr( $value ) . '" ' . selected( $current, $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		echo '<p class="description">' . esc_html__( 'Block themes: add the "Product Safety Info" block to the single product template, or keep "Product tab" if your template contains the Product Details block.', 'lakesidedigital-product-safety-info-gpsr' ) . '</p>';
		echo '<p class="description">' . esc_html__( 'Shortcode:', 'lakesidedigital-product-safety-info-gpsr' ) . ' <code>[psig_safety_info]</code> ' . esc_html__( 'or', 'lakesidedigital-product-safety-info-gpsr' ) . ' <code>[psig_safety_info id="123" heading="no"]</code></p>';
	}

	/**
	 * Title field.
	 */
	public static function field_title() {
		echo '<input type="text" class="regular-text" id="psig_tab_title" name="' . esc_attr( PSIG_Settings::OPTION ) . '[tab_title]" value="' . esc_attr( (string) PSIG_Settings::get( 'tab_title' ) ) . '" placeholder="' . esc_attr__( 'Product safety', 'lakesidedigital-product-safety-info-gpsr' ) . '" />';
	}

	/**
	 * SKU / GTIN checkboxes.
	 */
	public static function field_identifiers() {
		$name = PSIG_Settings::OPTION;
		echo '<label><input type="checkbox" name="' . esc_attr( $name ) . '[show_sku]" value="1" ' . checked( (bool) PSIG_Settings::get( 'show_sku' ), true, false ) . ' /> ' . esc_html__( 'Show SKU', 'lakesidedigital-product-safety-info-gpsr' ) . '</label><br />';
		echo '<label><input type="checkbox" name="' . esc_attr( $name ) . '[show_gtin]" value="1" ' . checked( (bool) PSIG_Settings::get( 'show_gtin' ), true, false ) . ' /> ' . esc_html__( 'Show GTIN, UPC, EAN or ISBN (WooCommerce 9.2+ field)', 'lakesidedigital-product-safety-info-gpsr' ) . '</label>';
	}

	/**
	 * Uninstall checkbox.
	 */
	public static function field_uninstall() {
		echo '<label><input type="checkbox" name="' . esc_attr( PSIG_Settings::OPTION ) . '[delete_on_uninstall]" value="1" ' . checked( (bool) PSIG_Settings::get( 'delete_on_uninstall' ), true, false ) . ' /> ' . esc_html__( 'Delete all manufacturers, responsible persons, product safety data and settings when the plugin is deleted', 'lakesidedigital-product-safety-info-gpsr' ) . '</label>';
	}

	/**
	 * Render the settings page.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		echo '<div class="wrap"><h1>' . esc_html__( 'Product Safety Info', 'lakesidedigital-product-safety-info-gpsr' ) . '</h1>';
		echo '<p>' . esc_html__( 'This plugin helps you display product safety information. It does not check whether your information meets legal requirements.', 'lakesidedigital-product-safety-info-gpsr' ) . '</p>';
		settings_errors();
		echo '<form method="post" action="options.php">';
		settings_fields( 'psig_settings_group' );
		do_settings_sections( self::PAGE );
		submit_button();
		echo '</form></div>';
	}

	/**
	 * Add the completeness column.
	 *
	 * @param array<string, string> $columns Columns.
	 * @return array<string, string>
	 */
	public static function add_column( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'name' === $key ) {
				$new['psig_safety'] = __( 'Safety info', 'lakesidedigital-product-safety-info-gpsr' );
			}
		}
		if ( ! isset( $new['psig_safety'] ) ) {
			$new['psig_safety'] = __( 'Safety info', 'lakesidedigital-product-safety-info-gpsr' );
		}
		return $new;
	}

	/**
	 * Render the completeness column.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Product ID.
	 */
	public static function render_column( $column, $post_id ) {
		if ( 'psig_safety' !== $column ) {
			return;
		}
		$product = wc_get_product( $post_id );
		if ( ! $product ) {
			return;
		}
		$result = PSIG_Data::completeness( $product );
		$labels = array(
			PSIG_Data::STATUS_COMPLETE   => __( 'Complete', 'lakesidedigital-product-safety-info-gpsr' ),
			PSIG_Data::STATUS_INCOMPLETE => __( 'Incomplete', 'lakesidedigital-product-safety-info-gpsr' ),
			PSIG_Data::STATUS_MISSING    => __( 'Missing', 'lakesidedigital-product-safety-info-gpsr' ),
		);
		$title  = $result['missing'] ? __( 'Missing:', 'lakesidedigital-product-safety-info-gpsr' ) . ' ' . implode( ', ', $result['missing'] ) : $labels[ $result['status'] ];
		echo '<span class="psig-status psig-status--' . esc_attr( $result['status'] ) . '" title="' . esc_attr( $title ) . '">' . esc_html( $labels[ $result['status'] ] ) . '</span>';
	}
}
