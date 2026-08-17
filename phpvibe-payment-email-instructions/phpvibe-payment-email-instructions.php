<?php
/**
 * Plugin Name: PHPVibe Payment Email Instructions
 * Plugin URI: https://PHPVibe.com/
 * Description: Adds payment-method-specific instructions to WooCommerce order emails by pulling details directly from WooCommerce gateway settings.
 * Version: 1.0.3
 * Author: PHPVibe
 * Author URI: https://PHPVibe.com/
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 6.0
 * WC tested up to: 10.0
 * Text Domain: phpvibe-payment-email-instructions
 * Domain Path: /languages
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WUPEI_VERSION', '1.0.3' );
define( 'WUPEI_FILE', __FILE__ );
define( 'WUPEI_PATH', plugin_dir_path( __FILE__ ) );

require_once WUPEI_PATH . 'includes/class-plugin.php';

add_action(
	'plugins_loaded',
	static function () {
		\Vibe\PHPVibePaymentEmailInstructions\Plugin::instance( WUPEI_FILE );
	},
	20
);
