<?php
/**
 * Plugin Name: ItemNotes Pro for WooCommerce
 * Description: Advanced per-product instruction and upload engine for WooCommerce.
 * Version: 1.0.0
 * Author: Shashank Dubey
 * Text Domain: itemnotes-pro
 * Requires Plugins: woocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ITEMNOTES_PRO_VERSION', '1.0.0' );
define( 'ITEMNOTES_PRO_FILE', __FILE__ );
define( 'ITEMNOTES_PRO_PATH', plugin_dir_path( __FILE__ ) );
define( 'ITEMNOTES_PRO_URL', plugin_dir_url( __FILE__ ) );

require_once ITEMNOTES_PRO_PATH . 'includes/class-core.php';
require_once ITEMNOTES_PRO_PATH . 'includes/class-field-types.php';
require_once ITEMNOTES_PRO_PATH . 'includes/class-conditional-logic.php';
require_once ITEMNOTES_PRO_PATH . 'includes/class-upload-handler.php';
require_once ITEMNOTES_PRO_PATH . 'includes/class-order-handler.php';

register_activation_hook( __FILE__, array( 'ItemNotes_Pro\\Core', 'activate' ) );

add_action(
	'plugins_loaded',
	static function() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		ItemNotes_Pro\Core::instance()->boot();
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	static function( array $links ): array {
		$settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=itemnotes-pro' ) ) . '">' . esc_html__( 'Settings', 'itemnotes-pro' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}
);
