<?php
/**
 * Uninstall cleanup, run via the Freemius `after_uninstall` action.
 *
 * @package ProductSafetyInfoGPSR
 */

defined( 'ABSPATH' ) || exit;

/**
 * Removes plugin data when the user opted in via the settings.
 */
class PSIG_Uninstall {

	/**
	 * Delete entities, product meta and settings if `delete_on_uninstall` is set.
	 */
	public static function cleanup() {
		$settings = get_option( 'psig_settings', array() );

		if ( ! is_array( $settings ) || empty( $settings['delete_on_uninstall'] ) ) {
			return;
		}

		$entities = get_posts(
			array(
				'post_type'      => array( 'psig_manufacturer', 'psig_responsible' ),
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);
		foreach ( $entities as $entity_id ) {
			wp_delete_post( $entity_id, true );
		}

		global $wpdb;
		// All plugin data uses the _psig_ (post meta) and psig_ (term meta, options) prefixes, including Pro modules.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time cleanup on uninstall.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s", $wpdb->esc_like( '_psig_' ) . '%' ) );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->termmeta} WHERE meta_key LIKE %s", $wpdb->esc_like( 'psig_' ) . '%' ) );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( 'psig_' ) . '%', $wpdb->esc_like( '_transient_psig_' ) . '%', $wpdb->esc_like( '_transient_timeout_psig_' ) . '%' ) );
		// phpcs:enable

		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			as_unschedule_all_actions( '', array(), 'psig-report' );
		}
		wp_clear_scheduled_hook( 'psig_feeds_build' );
		$uploads = wp_upload_dir( null, false );
		$feeds   = trailingslashit( $uploads['basedir'] ) . 'psig-feeds';
		if ( is_dir( $feeds ) ) {
			foreach ( array_diff( (array) scandir( $feeds ), array( '.', '..' ) ) as $file ) {
				if ( is_file( $feeds . '/' . $file ) ) {
					wp_delete_file( $feeds . '/' . $file );
				}
			}
			rmdir( $feeds ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Removing our own empty uploads folder.
		}
		wp_cache_flush();
	}
}
