<?php
/**
 * The plugin bootstrap file
 * php version 7.2.10
 *
 * @category Tools
 * @package  Wpspins
 * @author   WPspin LLC <wpspins@gmail.com>
 * @license  GPL-2.0+ http://www.gnu.org/licenses/gpl-2.0.txt
 * @link     https://wpspins.com/
 * @since    1.0.0
 */

/**
 * Plugin Name: Region or ZIP code restriction
 * Description: The plugin restricts Billing/Shipping for custom states and custom zip codes ranges.
 * Version:           1.1.0
 * Requires Plugins:  woocommerce
 * Author:            WPspin LLC
 * Author URI:        http://wpspins.com/
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       region-or-zip-code-restriction
 *
 * @package wpspins-rpr
 */

// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
	die;
}

define( 'WPX_CLZ_VERSION', '1.1.0' );
define( 'WPX_CLZ_NAME', 'Region or ZIP code restriction' );
define( 'WPX_CLZ_PLUGIN_NAME', 'wpspins-rpr' );
define( 'WPX_CLZ_PLUGIN_FILE', plugin_basename( __FILE__ ) );
define( 'WPX_CLZ_PLUGIN_PATH', trailingslashit( plugin_dir_path( __FILE__ ) ) );
define(
	'WPX_CLZ_PLUGIN_URL',
	trailingslashit(
		plugins_url( basename( plugin_dir_path( __FILE__ ) ), basename( __FILE__ ) )
	)
);

/**
 * Prevent activation when WooCommerce is not active.
 *
 * The Requires Plugins header provides the native WordPress dependency UI.
 * This activation check is retained for older WordPress versions and for
 * activation methods that do not enforce plugin dependencies.
 *
 * @return void
 */
function wpx_clz_activate_plugin() {
	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	$woocommerce_plugin = 'woocommerce/woocommerce.php';
	$woocommerce_active = is_plugin_active( $woocommerce_plugin );

	if ( is_multisite() ) {
		$woocommerce_active = $woocommerce_active || is_plugin_active_for_network( $woocommerce_plugin );
	}

	if ( ! $woocommerce_active ) {
		wp_die(
			esc_html__( 'Region or ZIP code restriction requires WooCommerce to be installed and active.', 'region-or-zip-code-restriction' ),
			esc_html__( 'Plugin activation failed', 'region-or-zip-code-restriction' ),
			array( 'back_link' => true )
		);
	}
}
register_activation_hook( __FILE__, 'wpx_clz_activate_plugin' );

/**
 * Load the plugin only after WooCommerce has initialized its main class.
 *
 * This also keeps the site operational if WooCommerce is disabled through
 * WP-CLI, the database, or another method that bypasses dependency checks.
 *
 * @return void
 */
function wpx_clz_load_plugin() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	require_once WPX_CLZ_PLUGIN_PATH . 'classes/load-classes.php';
}
add_action( 'plugins_loaded', 'wpx_clz_load_plugin', 20 );
