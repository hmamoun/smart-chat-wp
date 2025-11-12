<?php
/**
 * REST API Class
 *
 * @package Smart_Chat_WP
 */

namespace exedotcom\smartchatwp;

/**
 * REST API Class
 */
class Rest_Api {

	/**
	 * Chat manager instance
	 *
	 * @var Chat_Manager
	 */
	private $chat_manager;

	/**
	 * Constructor
	 */
	public function __construct() {
		$this->chat_manager = new Chat_Manager();
		$this->init_hooks();
	}

	/**
	 * Initialize hooks
	 */
	private function init_hooks() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register REST API routes
	 */
	public function register_routes() {
		$namespace = 'smart-chat/v1';

		// Send message endpoint
		register_rest_route( $namespace, '/send-message', array(
			'methods' => 'POST',
			'callback' => array( $this, 'send_message' ),
			'permission_callback' => array( $this, 'check_permission' ),
			'args' => array(
				'message' => array(
					'required' => true,
					'type' => 'string',
					'sanitize_callback' => 'sanitize_textarea_field',
				),
				'conversation_id' => array(
					'required' => false,
					'type' => 'integer',
					'sanitize_callback' => 'absint',
				),
				'conversation_history' => array(
					'required' => false,
					'type' => 'array',
					'default' => array(),
				),
			),
		) );

		// Get conversation history endpoint
		register_rest_route( $namespace, '/conversation/(?P<id>\d+)', array(
			'methods' => 'GET',
			'callback' => array( $this, 'get_conversation' ),
			'permission_callback' => array( $this, 'check_permission' ),
			'args' => array(
				'id' => array(
					'required' => true,
					'type' => 'integer',
					'sanitize_callback' => 'absint',
				),
			),
		) );

		// Get user status endpoint
		register_rest_route( $namespace, '/user-status', array(
			'methods' => 'GET',
			'callback' => array( $this, 'get_user_status' ),
			'permission_callback' => array( $this, 'check_permission' ),
		) );

		// Create checkout session endpoint
		register_rest_route( $namespace, '/create-checkout', array(
			'methods' => 'POST',
			'callback' => array( $this, 'create_checkout' ),
			'permission_callback' => array( $this, 'check_permission' ),
			'args' => array(
				'type' => array(
					'required' => true,
					'type' => 'string',
					'enum' => array( 'registration', 'credits' ),
				),
				'package_id' => array(
					'required' => false,
					'type' => 'integer',
					'sanitize_callback' => 'absint',
				),
			),
		) );
	}

	/**
	 * Check permission for REST API endpoints
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return bool True if permission granted.
	 */
	public function check_permission( $request ) {
		// For now, allow all requests (we'll add proper security later)
		// TODO: Implement proper nonce verification and rate limiting
		return true;
	}

	/**
	 * Send message endpoint
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response Response object.
	 */
	public function send_message( $request ) {
		try {
			$message = $request->get_param( 'message' );
			$conversation_id = $request->get_param( 'conversation_id' );
			$conversation_history = $request->get_param( 'conversation_history' );
			
			$user_id = get_current_user_id();
			$session_id = $this->get_session_id();

			$result = $this->chat_manager->process_message( $message, $user_id, $session_id, $conversation_history );

			return new \WP_REST_Response( array(
				'success' => true,
				'data' => $result,
			), 200 );

		} catch ( \Exception $e ) {
			return new \WP_REST_Response( array(
				'success' => false,
				'message' => $e->getMessage(),
			), 400 );
		}
	}

	/**
	 * Get conversation endpoint
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response Response object.
	 */
	public function get_conversation( $request ) {
		try {
			$conversation_id = $request->get_param( 'id' );
			$history = $this->chat_manager->get_conversation_history( $conversation_id );

			return new \WP_REST_Response( array(
				'success' => true,
				'data' => $history,
			), 200 );

		} catch ( \Exception $e ) {
			return new \WP_REST_Response( array(
				'success' => false,
				'message' => $e->getMessage(),
			), 400 );
		}
	}

	/**
	 * Get user status endpoint
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response Response object.
	 */
	public function get_user_status( $request ) {
		try {
			$user_id = get_current_user_id();
			$status = $this->chat_manager->get_user_status( $user_id );

			return new \WP_REST_Response( array(
				'success' => true,
				'data' => $status,
			), 200 );

		} catch ( \Exception $e ) {
			return new \WP_REST_Response( array(
				'success' => false,
				'message' => $e->getMessage(),
			), 400 );
		}
	}

	/**
	 * Create checkout session endpoint
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response Response object.
	 */
	public function create_checkout( $request ) {
		try {
			$type = $request->get_param( 'type' );
			$package_id = $request->get_param( 'package_id' );
			
			$user_id = get_current_user_id();
			
			if ( $user_id === 0 ) {
				return new \WP_REST_Response( array(
					'success' => false,
					'message' => 'User must be logged in to create checkout session',
				), 401 );
			}

			// Initialize Stripe handler
			$stripe_handler = new Stripe_Handler();
			$checkout_url = $stripe_handler->create_checkout_session( $user_id, $type, $package_id );

			return new \WP_REST_Response( array(
				'success' => true,
				'data' => array(
					'checkout_url' => $checkout_url,
				),
			), 200 );

		} catch ( \Exception $e ) {
			return new \WP_REST_Response( array(
				'success' => false,
				'message' => $e->getMessage(),
			), 400 );
		}
	}

	/**
	 * Get session ID for guest users
	 *
	 * @return string Session ID.
	 */
	private function get_session_id() {
		if ( ! session_id() ) {
			session_start();
		}
		
		if ( ! isset( $_SESSION['scwp_session_id'] ) ) {
			$_SESSION['scwp_session_id'] = wp_generate_password( 32, false );
		}
		
		return $_SESSION['scwp_session_id'];
	}
}
