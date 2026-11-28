<?php

/**
 * Plugin Name:       LakesideDigital GPSR Product Safety Info for Online Shops
 * Plugin URI:        https://wordpress.org/plugins/lakesidedigital-product-safety-info-gpsr/
 * Description:       Helps you display manufacturer, EU responsible person, product identifiers and safety information on WooCommerce product pages.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Lakeside Digital
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       lakesidedigital-product-safety-info-gpsr
 * WC requires at least: 8.0
 * WC tested up to:   11.2
 *
 * @package ProductSafetyInfoGPSR
 */
defined( 'ABSPATH' ) || exit;
define( 'PSIG_VERSION', '1.0.0' );
define( 'PSIG_FILE', __FILE__ );
define( 'PSIG_DIR', plugin_dir_path( __FILE__ ) );
define( 'PSIG_URL', plugin_dir_url( __FILE__ ) );
if ( !function_exists( 'psig_fs' ) ) {
    /**
     * Freemius SDK instance.
     *
     * @return Freemius
     */
    function psig_fs() {
        global $psig_fs;
        if ( !isset( $psig_fs ) ) {
            require_once PSIG_DIR . 'vendor/freemius/start.php';
            $psig_fs = fs_dynamic_init( array(
                'id'               => '44097',
                'slug'             => 'lakesidedigital-product-safety-info-gpsr',
                'premium_slug'     => 'lakesidedigital-product-safety-info-gpsr-premium',
                'type'             => 'plugin',
                'public_key'       => 'pk_494e89dbd838590f8e2535fd6fb78',
                'is_premium'       => false,
                'premium_suffix'   => 'Pro',
                'has_addons'       => false,
                'has_paid_plans'   => true,
                'is_org_compliant' => true,
                'menu'             => array(
                    'slug'    => 'psig-settings',
                    'support' => false,
                    'parent'  => array(
                        'slug' => 'woocommerce',
                    ),
                ),
                'is_live'          => true,
            ) );
        }
        return $psig_fs;
    }

    psig_fs();
    do_action( 'psig_fs_loaded' );
}
require_once PSIG_DIR . 'includes/class-psig-settings.php';
require_once PSIG_DIR . 'includes/class-psig-entities.php';
require_once PSIG_DIR . 'includes/class-psig-data.php';
require_once PSIG_DIR . 'includes/class-psig-product-fields.php';
require_once PSIG_DIR . 'includes/class-psig-renderer.php';
require_once PSIG_DIR . 'includes/class-psig-frontend.php';
require_once PSIG_DIR . 'includes/class-psig-admin.php';
require_once PSIG_DIR . 'includes/class-psig-uninstall.php';
psig_fs()->add_action( 'after_uninstall', array('PSIG_Uninstall', 'cleanup') );
/**
 * Declare compatibility with WooCommerce features (HPOS, cart/checkout blocks).
 */
function psig_declare_wc_compatibility() {
    if ( class_exists( '\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil' ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
    }
}

add_action( 'before_woocommerce_init', 'psig_declare_wc_compatibility' );
/**
 * Boot the plugin once all plugins are loaded and WooCommerce is available.
 */
function psig_init() {
    if ( !class_exists( 'WooCommerce' ) ) {
        return;
    }
    PSIG_Entities::init();
    PSIG_Product_Fields::init();
    PSIG_Frontend::init();
    PSIG_Admin::init();
    // psig-premium-end.
}

add_action( 'plugins_loaded', 'psig_init' );