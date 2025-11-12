<?php
/**
 * Chat Manager Class
 *
 * @package Smart_Chat_WP
 */

namespace exedotcom\smartchatwp;

/**
 * Chat Manager Class
 */
class Chat_Manager {

	/**
	 * Credit manager instance
	 *
	 * @var Credit_Manager
	 */
	private $credit_manager;

	/**
	 * Conversation manager instance
	 *
	 * @var Conversation_Manager
	 */
	private $conversation_manager;

	/**
	 * AI provider instance
	 *
	 * @var AI_Provider
	 */
	private $ai_provider;

	/**
	 * Constructor
	 */
	public function __construct() {
		$this->credit_manager = new Credit_Manager();
		$this->conversation_manager = new Conversation_Manager();
		$this->initialize_ai_provider();
	}

	/**
	 * Initialize AI provider based on settings
	 */
	private function initialize_ai_provider() {
		$provider_type = Plugin::get_option( 'ai_provider', 'openai' );
		
		switch ( $provider_type ) {
			case 'openai':
				$this->ai_provider = new OpenAI_Provider( array(
					'api_key' => Plugin::get_option( 'openai_api_key', '' ),
					'model' => Plugin::get_option( 'openai_model', 'gpt-3.5-turbo' ),
				) );
				break;
				
			case 'custom':
				$this->ai_provider = new Custom_GPT_Provider( array(
					'endpoint_url' => Plugin::get_option( 'custom_endpoint_url', '' ),
					'api_secret' => Plugin::get_option( 'custom_api_secret', '' ),
					'payload_format' => Plugin::get_option( 'custom_payload_format', 'openai' ),
					'response_format' => Plugin::get_option( 'custom_response_format', 'openai' ),
					'content_path' => Plugin::get_option( 'custom_content_path', 'choices.0.message.content' ),
					'tokens_path' => Plugin::get_option( 'custom_tokens_path', 'usage.total_tokens' ),
					'custom_headers' => Plugin::get_option( 'custom_headers', array() ),
				) );
				break;
				
			default:
				throw new \Exception( 'Invalid AI provider configured' );
		}
	}

	/**
	 * Process chat message
	 *
	 * @param string $message User message.
	 * @param int    $user_id User ID (0 for guests).
	 * @param string $session_id Session ID for guests.
	 * @param array  $conversation_history Conversation history from frontend (optional).
	 * @return array Response array.
	 */
	public function process_message( $message, $user_id = 0, $session_id = '', $conversation_history = array() ) {
		// Validate and sanitize input using security manager
		$message = Security_Manager::sanitize_input( $message, 'message' );
		
		if ( ! Security_Manager::validate_message( $message ) ) {
			throw new \Exception( 'Invalid message content' );
		}

		// Check if user can send message
		if ( ! $this->credit_manager->can_send_message( $user_id ) ) {
			throw new \Exception( 'Message limit reached. Please register to continue.' );
		}

		// Get or create conversation
		$conversation_id = $this->conversation_manager->get_or_create_conversation( $user_id, $session_id );
		if ( ! $conversation_id ) {
			throw new \Exception( 'Failed to create conversation' );
		}

		// Start with system instructions if configured
		$context = array();
		$system_instructions = Plugin::get_option( 'system_instructions', '' );
		if ( ! empty( $system_instructions ) ) {
			$context[] = array(
				'role' => 'system',
				'content' => $system_instructions,
			);
		}

		// Use conversation history from frontend if provided, otherwise fetch from database
		if ( ! empty( $conversation_history ) && is_array( $conversation_history ) ) {
			// Use the conversation history sent from the frontend
			// Filter out the last user message since we'll add it separately
			$filtered_history = array_slice( $conversation_history, 0, -1 );
			foreach ( $filtered_history as $history_item ) {
				if ( isset( $history_item['role'] ) && isset( $history_item['content'] ) ) {
					$context[] = array(
						'role' => sanitize_text_field( $history_item['role'] ),
						'content' => sanitize_textarea_field( $history_item['content'] ),
					);
				}
			}
		} elseif ( $user_id > 0 ) {
			// Fall back to database context for registered users
			$context_window_size = Plugin::get_option( 'context_window_size', 10 );
			$conversation_context = $this->conversation_manager->get_conversation_context( $conversation_id, $context_window_size );
			$context = array_merge( $context, $conversation_context );
		}

		// Add current user message to context
		$context[] = array(
			'role' => 'user',
			'content' => $message,
		);

		// Send to AI provider
		$max_tokens = Plugin::get_option( 'max_tokens_per_request', 1000 );
		$ai_response = $this->ai_provider->send_message( $context, $max_tokens );

		// Store user message
		$this->conversation_manager->add_message( $conversation_id, 'user', $message, 0 );

		// Store AI response
		$this->conversation_manager->add_message( 
			$conversation_id, 
			'assistant', 
			$ai_response['content'], 
			$ai_response['tokens_used'] 
		);

		// Deduct credits
		$this->credit_manager->deduct_credits( $user_id, $ai_response['tokens_used'] );

		// Get updated credit status
		$credit_status = $this->credit_manager->get_user_credit_status( $user_id );

		return array(
			'response' => $ai_response['content'],
			'tokens_used' => $ai_response['tokens_used'],
			'conversation_id' => $conversation_id,
			'credit_status' => $credit_status,
		);
	}

	/**
	 * Get conversation history
	 *
	 * @param int $conversation_id Conversation ID.
	 * @return array Conversation history.
	 */
	public function get_conversation_history( $conversation_id ) {
		return $this->conversation_manager->get_conversation_history( $conversation_id );
	}

	/**
	 * Get user status
	 *
	 * @param int $user_id User ID (0 for guests).
	 * @return array User status.
	 */
	public function get_user_status( $user_id = 0 ) {
		return $this->credit_manager->get_user_credit_status( $user_id );
	}

	/**
	 * Validate AI provider credentials
	 *
	 * @return bool True if credentials are valid.
	 */
	public function validate_ai_credentials() {
		try {
			return $this->ai_provider->validate_credentials();
		} catch ( \Exception $e ) {
			return false;
		}
	}

	/**
	 * Get available AI models
	 *
	 * @return array Available models.
	 */
	public function get_available_models() {
		try {
			return $this->ai_provider->get_available_models();
		} catch ( \Exception $e ) {
			return array();
		}
	}

	/**
	 * Test AI provider with simple message
	 *
	 * @return array Test result.
	 */
	public function test_ai_provider() {
		try {
			$test_messages = array();
			
			// Add system instructions if configured
			$system_instructions = Plugin::get_option( 'system_instructions', '' );
			if ( ! empty( $system_instructions ) ) {
				$test_messages[] = array(
					'role' => 'system',
					'content' => $system_instructions,
				);
			}
			
			// Add test user message
			$test_messages[] = array(
				'role' => 'user',
				'content' => 'Hello, this is a test message.',
			);

			$response = $this->ai_provider->send_message( $test_messages, 100 );
			
			return array(
				'success' => true,
				'response' => $response['content'],
				'tokens_used' => $response['tokens_used'],
			);
		} catch ( \Exception $e ) {
			return array(
				'success' => false,
				'error' => $e->getMessage(),
			);
		}
	}
}
