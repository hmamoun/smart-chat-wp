<?php
/**
 * Database Installer Class
 *
 * @package Smart_Chat_WP
 */

namespace exedotcom\smartchatwp;

/**
 * Database Installer Class
 */
class Installer {

	/**
	 * Plugin activation
	 */
	public static function activate() {
		self::create_tables();
		self::create_default_options();
		self::create_cron_jobs();
	}

	/**
	 * Plugin deactivation
	 */
	public static function deactivate() {
		// Clear scheduled events
		wp_clear_scheduled_hook( 'scwp_daily_credit_reset' );
	}

	/**
	 * Create database tables
	 */
	private static function create_tables() {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();

		// Conversations table
		$conversations_table = $wpdb->prefix . 'scwp_conversations';
		$conversations_sql = "CREATE TABLE $conversations_table (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			user_id bigint(20) NOT NULL DEFAULT 0,
			session_id varchar(64) NOT NULL DEFAULT '',
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY user_id (user_id),
			KEY session_id (session_id),
			KEY created_at (created_at)
		) $charset_collate;";

		// Messages table
		$messages_table = $wpdb->prefix . 'scwp_messages';
		$messages_sql = "CREATE TABLE $messages_table (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			conversation_id bigint(20) NOT NULL,
			role enum('user','assistant','system') NOT NULL DEFAULT 'user',
			content longtext NOT NULL,
			tokens_used int(11) NOT NULL DEFAULT 0,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY conversation_id (conversation_id),
			KEY role (role),
			KEY created_at (created_at)
		) $charset_collate;";

		// User credits table
		$user_credits_table = $wpdb->prefix . 'scwp_user_credits';
		$user_credits_sql = "CREATE TABLE $user_credits_table (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			user_id bigint(20) NOT NULL,
			total_credits int(11) NOT NULL DEFAULT 0,
			used_credits int(11) NOT NULL DEFAULT 0,
			daily_limit int(11) NOT NULL DEFAULT 0,
			daily_used int(11) NOT NULL DEFAULT 0,
			last_reset datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			registration_fee_paid tinyint(1) NOT NULL DEFAULT 0,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			UNIQUE KEY user_id (user_id)
		) $charset_collate;";

		// Transactions table
		$transactions_table = $wpdb->prefix . 'scwp_transactions';
		$transactions_sql = "CREATE TABLE $transactions_table (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			user_id bigint(20) NOT NULL,
			stripe_payment_id varchar(255) NOT NULL DEFAULT '',
			amount decimal(10,2) NOT NULL DEFAULT 0.00,
			credits_purchased int(11) NOT NULL DEFAULT 0,
			status enum('pending','completed','failed') NOT NULL DEFAULT 'pending',
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY user_id (user_id),
			KEY stripe_payment_id (stripe_payment_id),
			KEY status (status),
			KEY created_at (created_at)
		) $charset_collate;";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		
		dbDelta( $conversations_sql );
		dbDelta( $messages_sql );
		dbDelta( $user_credits_sql );
		dbDelta( $transactions_sql );

		// Update database version
		update_option( 'scwp_db_version', SCWP_VERSION );
	}

	/**
	 * Create default options
	 */
	private static function create_default_options() {
		$default_settings = array(
			'enabled' => true,
			'guest_message_limit' => 5,
			'ai_provider' => 'openai',
			'openai_api_key' => '',
			'openai_model' => 'gpt-3.5-turbo',
			'custom_endpoint_url' => '',
			'custom_api_secret' => '',
			'stripe_publishable_key' => '',
			'stripe_secret_key' => '',
			'registration_fee' => 9.99,
			'initial_credits' => 1000,
			'credit_packages' => array(
				array( 'credits' => 1000, 'price' => 5.00 ),
				array( 'credits' => 5000, 'price' => 20.00 ),
				array( 'credits' => 10000, 'price' => 35.00 ),
			),
			'floating_widget_enabled' => true,
			'widget_position' => 'bottom-right',
			'widget_color_scheme' => 'blue',
			'welcome_message' => 'Hello! How can I help you today?',
			'daily_credit_limit' => 100,
			'max_tokens_per_request' => 1000,
			'context_window_size' => 10,
		);

		if ( ! get_option( 'scwp_settings' ) ) {
			add_option( 'scwp_settings', $default_settings );
		}
	}

	/**
	 * Create cron jobs
	 */
	private static function create_cron_jobs() {
		// Schedule daily credit reset
		if ( ! wp_next_scheduled( 'scwp_daily_credit_reset' ) ) {
			wp_schedule_event( strtotime( 'midnight' ), 'daily', 'scwp_daily_credit_reset' );
		}
	}

	/**
	 * Check if database needs update
	 *
	 * @return bool
	 */
	public static function needs_update() {
		$current_version = get_option( 'scwp_db_version', '0.0.0' );
		return version_compare( $current_version, SCWP_VERSION, '<' );
	}

	/**
	 * Update database if needed
	 */
	public static function maybe_update() {
		if ( self::needs_update() ) {
			self::create_tables();
		}
	}
}
