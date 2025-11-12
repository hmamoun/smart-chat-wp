<?php
/**
 * Abstract AI Provider Class
 *
 * @package Smart_Chat_WP
 */

namespace exedotcom\smartchatwp;

/**
 * Abstract AI Provider Class
 */
abstract class AI_Provider {

	/**
	 * Provider configuration
	 *
	 * @var array
	 */
	protected $config;

	/**
	 * Constructor
	 *
	 * @param array $config Provider configuration.
	 */
	public function __construct( $config = array() ) {
		$this->config = $config;
	}

	/**
	 * Send message to AI provider
	 *
	 * @param array $messages Array of message objects with 'role' and 'content'.
	 * @param int   $max_tokens Maximum tokens to generate.
	 * @return array Response array with 'content' and 'tokens_used'.
	 * @throws \Exception If API call fails.
	 */
	abstract public function send_message( $messages, $max_tokens = 1000 );

	/**
	 * Validate provider credentials
	 *
	 * @return bool True if credentials are valid.
	 */
	abstract public function validate_credentials();

	/**
	 * Get available models
	 *
	 * @return array Array of available models.
	 */
	abstract public function get_available_models();

	/**
	 * Get provider name
	 *
	 * @return string Provider name.
	 */
	abstract public function get_provider_name();

	/**
	 * Make HTTP request
	 *
	 * @param string $url Request URL.
	 * @param array  $args Request arguments.
	 * @return array Response data.
	 * @throws \Exception If request fails.
	 */
	protected function make_request( $url, $args = array() ) {
		$default_args = array(
			'timeout' => 30,
			'headers' => array(),
		);

		$args = wp_parse_args( $args, $default_args );

		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			throw new \Exception( $response->get_error_message() );
		}

		$status_code = wp_remote_retrieve_response_code( $response );
		$body = wp_remote_retrieve_body( $response );

		if ( $status_code >= 400 ) {
			throw new \Exception( sprintf( 'API request failed with status %d: %s', $status_code, $body ) );
		}

		$data = json_decode( $body, true );
		if ( json_last_error() !== JSON_ERROR_NONE ) {
			throw new \Exception( 'Invalid JSON response from API' );
		}

		return $data;
	}

	/**
	 * Sanitize message content
	 *
	 * @param string $content Message content.
	 * @return string Sanitized content.
	 */
	protected function sanitize_content( $content ) {
		return sanitize_textarea_field( $content );
	}

	/**
	 * Estimate tokens (rough approximation)
	 *
	 * @param string $text Text to estimate.
	 * @return int Estimated token count.
	 */
	protected function estimate_tokens( $text ) {
		// Rough estimation: 1 token ≈ 4 characters for English text
		return ceil( strlen( $text ) / 4 );
	}
}
