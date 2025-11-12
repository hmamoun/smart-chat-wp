<?php
/**
 * Uninstall file for Smart Chat WP
 *
 * @package Smart_Chat_WP
 */

// If uninstall not called from WordPress, then exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Remove database tables
global $wpdb;

$tables = array(
	$wpdb->prefix . 'scwp_conversations',
	$wpdb->prefix . 'scwp_messages',
	$wpdb->prefix . 'scwp_user_credits',
	$wpdb->prefix . 'scwp_transactions',
);

foreach ( $tables as $table ) {
	$wpdb->query( "DROP TABLE IF EXISTS {$table}" );
}

// Remove options
delete_option( 'scwp_settings' );
delete_option( 'scwp_db_version' );

// Clear scheduled events
wp_clear_scheduled_hook( 'scwp_daily_credit_reset' );

// Remove transients
global $wpdb;
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_scwp_%'" );
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_scwp_%'" );
