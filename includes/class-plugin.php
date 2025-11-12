<?php
/**
 * Main Plugin Class
 *
 * @package Smart_Chat_WP
 */

namespace exedotcom\smartchatwp;

/**
 * Main Plugin Class
 */
class Plugin {

	/**
	 * Plugin instance
	 *
	 * @var Plugin
	 */
	private static $instance = null;

	/**
	 * Admin settings instance
	 *
	 * @var Admin_Settings
	 */
	public $admin_settings;

	/**
	 * Chat manager instance
	 *
	 * @var Chat_Manager
	 */
	public $chat_manager;

	/**
	 * REST API instance
	 *
	 * @var Rest_Api
	 */
	public $rest_api;

	/**
	 * Frontend assets instance
	 *
	 * @var Frontend_Assets
	 */
	public $frontend_assets;

	/**
	 * Widget renderer instance
	 *
	 * @var Widget_Renderer
	 */
	public $widget_renderer;

	/**
	 * Shortcode handler instance
	 *
	 * @var Shortcode_Handler
	 */
	public $shortcode_handler;

	/**
	 * Get plugin instance
	 *
	 * @return Plugin
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Initialize the plugin
	 */
	public function init() {
		// Load text domain
		add_action( 'init', array( $this, 'load_textdomain' ) );

		// Initialize components
		$this->init_admin();
		$this->init_frontend();
		$this->init_rest_api();
		$this->init_hooks();
	}

	/**
	 * Load plugin text domain
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'smart-chat-wp', false, dirname( SCWP_BASENAME ) . '/languages' );
	}

	/**
	 * Initialize admin components
	 */
	private function init_admin() {
		if ( is_admin() ) {
			// Ensure Admin_Settings class is loaded
			if ( ! class_exists( 'exedotcom\\smartchatwp\\Admin_Settings' ) ) {
				require_once SCWP_PATH . 'admin/class-admin-settings.php';
			}
			$this->admin_settings = new Admin_Settings();
		}
	}

	/**
	 * Initialize frontend components
	 */
	private function init_frontend() {
		// Ensure frontend classes are loaded
		if ( ! class_exists( 'exedotcom\\smartchatwp\\Frontend_Assets' ) ) {
			$file_path = SCWP_PATH . 'frontend/class-frontend-assets.php';
			if ( file_exists( $file_path ) ) {
				require_once $file_path;
			} else {
				error_log( "SCWP: Frontend_Assets file not found at: {$file_path}" );
			}
		}
		if ( ! class_exists( 'exedotcom\\smartchatwp\\Widget_Renderer' ) ) {
			require_once SCWP_PATH . 'frontend/class-widget-renderer.php';
		}
		if ( ! class_exists( 'exedotcom\\smartchatwp\\Shortcode_Handler' ) ) {
			require_once SCWP_PATH . 'frontend/class-shortcode-handler.php';
		}
		
		$this->frontend_assets = new Frontend_Assets();
		$this->widget_renderer = new Widget_Renderer();
		$this->shortcode_handler = new Shortcode_Handler();
	}

	/**
	 * Initialize REST API
	 */
	private function init_rest_api() {
		// Ensure Rest_Api class is loaded
		if ( ! class_exists( 'exedotcom\\smartchatwp\\Rest_Api' ) ) {
			require_once SCWP_PATH . 'includes/class-rest-api.php';
		}
		$this->rest_api = new Rest_Api();
	}

	/**
	 * Initialize hooks
	 */
	private function init_hooks() {
		// Initialize chat manager
		$this->chat_manager = new Chat_Manager();

		// Add cron job for daily credit reset
		add_action( 'scwp_daily_credit_reset', array( $this, 'reset_daily_credits' ) );
		
		// Schedule daily credit reset if not already scheduled
		if ( ! wp_next_scheduled( 'scwp_daily_credit_reset' ) ) {
			wp_schedule_event( strtotime( 'midnight' ), 'daily', 'scwp_daily_credit_reset' );
		}
	}

	/**
	 * Reset daily credits for all users
	 */
	public function reset_daily_credits() {
		global $wpdb;
		
		$table_name = $wpdb->prefix . 'scwp_user_credits';
		$wpdb->query( 
			$wpdb->prepare( 
				"UPDATE {$table_name} SET daily_used = 0, last_reset = %s WHERE last_reset < %s",
				current_time( 'mysql' ),
				current_time( 'mysql' )
			)
		);
	}

	/**
	 * Get plugin option
	 *
	 * @param string $key Option key.
	 * @param mixed  $default Default value.
	 * @return mixed
	 */
	public static function get_option( $key, $default = false ) {
		$options = get_option( 'scwp_settings', array() );
		return isset( $options[ $key ] ) ? $options[ $key ] : $default;
	}

	/**
	 * Update plugin option
	 *
	 * @param string $key Option key.
	 * @param mixed  $value Option value.
	 * @return bool
	 */
	public static function update_option( $key, $value ) {
		$options = get_option( 'scwp_settings', array() );
		$options[ $key ] = $value;
		return update_option( 'scwp_settings', $options );
	}
}
