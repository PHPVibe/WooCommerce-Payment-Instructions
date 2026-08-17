<?php
/**
 * Uninstall cleanup.
 *
 * @package PHPVibePaymentEmailInstructions
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'wupei_options' );
