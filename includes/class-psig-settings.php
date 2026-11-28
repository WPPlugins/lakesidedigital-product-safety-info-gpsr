<?php
/**
 * Settings access.
 *
 * @package ProductSafetyInfoGPSR
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads and sanitizes plugin settings stored in the `psig_settings` option.
 */
class PSIG_Settings {

	const OPTION = 'psig_settings';

	/**
	 * Default settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults() {
		return array(
			'position'            => 'tab',
			'tab_title'           => '',
			'show_sku'            => 1,
			'show_gtin'           => 1,
			'delete_on_uninstall' => 0,
		);
	}

	/**
	 * Allowed display positions.
	 *
	 * @return array<string, string>
	 */
	public static function positions() {
		return array(
			'tab'           => __( 'Product tab', 'lakesidedigital-product-safety-info-gpsr' ),
			'after_summary' => __( 'Block below the product summary', 'lakesidedigital-product-safety-info-gpsr' ),
			'none'          => __( 'Only via shortcode or block', 'lakesidedigital-product-safety-info-gpsr' ),
		);
	}

	/**
	 * Get all settings merged with defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function all() {
		$saved = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
	}

	/**
	 * Get a single setting.
	 *
	 * @param string $key Setting key.
	 * @return mixed
	 */
	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * Title used for the tab and the block heading.
	 *
	 * @return string
	 */
	public static function title() {
		$title = (string) self::get( 'tab_title' );
		return '' !== $title ? $title : __( 'Product safety', 'lakesidedigital-product-safety-info-gpsr' );
	}

	/**
	 * Sanitize callback for register_setting().
	 *
	 * @param mixed $input Raw input.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$out   = self::defaults();

		if ( isset( $input['position'] ) && array_key_exists( $input['position'], self::positions() ) ) {
			$out['position'] = $input['position'];
		}
		$out['tab_title']           = isset( $input['tab_title'] ) ? sanitize_text_field( $input['tab_title'] ) : '';
		$out['show_sku']            = empty( $input['show_sku'] ) ? 0 : 1;
		$out['show_gtin']           = empty( $input['show_gtin'] ) ? 0 : 1;
		$out['delete_on_uninstall'] = empty( $input['delete_on_uninstall'] ) ? 0 : 1;

		return $out;
	}
}
