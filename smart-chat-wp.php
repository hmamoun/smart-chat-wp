<?php
/**
 * Plugin Name: Smart Chat WP
 * Plugin URI: https://exedotcom.ca/smart-chat-wp
 * Description: AI-powered chatbot with OpenAI or custom GPT integration, credit system, and Stripe payments.
 * Version: 1.0.0
 * Author: Hayan Mamoun
 * Author URI: https://exedotcom.ca
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: smart-chat-wp
 * Domain Path: /languages
 * Requires PHP: 7.4
 * Requires at least: 5.8
 * Tested up to: 6.8.2
 *
 * @package Smart_Chat_WP
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define plugin constants
define( 'SCWP_VERSION', '1.0.0' );
define( 'SCWP_PATH', plugin_dir_path( __FILE__ ) );
define( 'SCWP_URL', plugin_dir_url( __FILE__ ) );
define( 'SCWP_BASENAME', plugin_basename( __FILE__ ) );

// Autoloader
spl_autoload_register( function ( $class ) {
	$prefix = 'exedotcom\\smartchatwp\\';
	$len = strlen( $prefix );
	
	if ( strncmp( $prefix, $class, $len ) !== 0 ) {
		return;
	}
	
	$relative_class = substr( $class, $len );
	$class_file = 'class-' . strtolower( str_replace( array( '\\', '_' ), '-', $relative_class ) ) . '.php';
	
	// Define possible directories
	$directories = array(
		SCWP_PATH . 'includes/',
		SCWP_PATH . 'admin/',
		SCWP_PATH . 'frontend/',
	);
	
	// Look for the class file in each directory
	foreach ( $directories as $base_dir ) {
		$file = $base_dir . $class_file;
		if ( file_exists( $file ) ) {
			require_once $file;
			return;
		}
	}
	
	// Debug: Log missing class if WP_DEBUG is enabled
	if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
		error_log( "SCWP Autoloader: Could not find class file for {$class}. Looked for: {$class_file} in directories: " . implode( ', ', $directories ) );
		// Additional debug info
		foreach ( $directories as $base_dir ) {
			$file = $base_dir . $class_file;
			error_log( "SCWP Autoloader: Checking file: {$file} - exists: " . ( file_exists( $file ) ? 'YES' : 'NO' ) );
		}
	}
} );

// Initialize the plugin
function scwp_init() {
	$plugin = new \exedotcom\smartchatwp\Plugin();
	$plugin->init();
}
add_action( 'plugins_loaded', 'scwp_init' );

// Activation and deactivation hooks
register_activation_hook( __FILE__, array( 'exedotcom\\smartchatwp\\Installer', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'exedotcom\\smartchatwp\\Installer', 'deactivate' ) );
