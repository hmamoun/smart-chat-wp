<?php
/**
 * Custom GPT Provider Class
 *
 * @package Smart_Chat_WP
 */

namespace exedotcom\smartchatwp;

/**
 * Custom GPT Provider Class
 */
class Custom_GPT_Provider extends AI_Provider {

	/**
	 * Send message to custom GPT endpoint
	 *
	 * @param array $messages Array of message objects.
	 * @param int   $max_tokens Maximum tokens to generate.
	 * @return array Response array.
	 * @throws \Exception If API call fails.
	 */
	public function send_message( $messages, $max_tokens = 1000 ) {
		$endpoint_url = $this->config['endpoint_url'] ?? '';
		$api_secret = $this->config['api_secret'] ?? '';
		
		if ( empty( $endpoint_url ) ) {
			throw new \Exception( 'Custom GPT endpoint URL is not configured' );
		}

		// Build request payload based on configuration
		$request_payload = $this->build_request_payload( $messages, $max_tokens );

		$headers = array(
			'Content-Type' => 'application/json',
		);

		// Add API secret if configured
		if ( ! empty( $api_secret ) ) {
			$headers['Authorization'] = 'Bearer ' . $api_secret;
		}

		// Add custom headers if configured
		$custom_headers = $this->config['custom_headers'] ?? array();
		$headers = array_merge( $headers, $custom_headers );

		$args = array(
			'method' => 'POST',
			'headers' => $headers,
			'body' => wp_json_encode( $request_payload ),
		);

		$response = $this->make_request( $endpoint_url, $args );

		// Parse response based on configuration
		$content = $this->parse_response( $response );
		$tokens_used = $this->extract_tokens_used( $response );

		return array(
			'content' => $content,
			'tokens_used' => $tokens_used,
		);
	}

	/**
	 * Build request payload
	 *
	 * @param array $messages Messages array.
	 * @param int   $max_tokens Max tokens.
	 * @return array Request payload.
	 */
	private function build_request_payload( $messages, $max_tokens ) {
		$payload_format = $this->config['payload_format'] ?? 'openai';
		
		switch ( $payload_format ) {
			case 'openai':
				return array(
					'messages' => $messages,
					'max_tokens' => $max_tokens,
					'temperature' => 0.7,
				);
			
			case 'anthropic':
				// Convert OpenAI format to Anthropic format
				$conversation = '';
				foreach ( $messages as $message ) {
					if ( $message['role'] === 'user' ) {
						$conversation .= "\n\nHuman: " . $message['content'];
					} elseif ( $message['role'] === 'assistant' ) {
						$conversation .= "\n\nAssistant: " . $message['content'];
					}
				}
				$conversation .= "\n\nAssistant:";
				
				return array(
					'prompt' => $conversation,
					'max_tokens_to_sample' => $max_tokens,
					'temperature' => 0.7,
				);
			
			case 'custom':
				// Use custom format mapping
				$custom_mapping = $this->config['custom_mapping'] ?? array();
				$payload = array();
				
				foreach ( $custom_mapping as $key => $value ) {
					if ( is_callable( $value ) ) {
						$payload[ $key ] = $value( $messages, $max_tokens );
					} else {
						$payload[ $key ] = $value;
					}
				}
				
				return $payload;
			
			default:
				return array(
					'messages' => $messages,
					'max_tokens' => $max_tokens,
				);
		}
	}

	/**
	 * Parse response based on configuration
	 *
	 * @param array $response API response.
	 * @return string Parsed content.
	 * @throws \Exception If response format is invalid.
	 */
	private function parse_response( $response ) {
		$response_format = $this->config['response_format'] ?? 'openai';
		
		switch ( $response_format ) {
			case 'openai':
				if ( ! isset( $response['choices'][0]['message']['content'] ) ) {
					throw new \Exception( 'Invalid OpenAI-style response format' );
				}
				return $this->sanitize_content( $response['choices'][0]['message']['content'] );
			
			case 'anthropic':
				if ( ! isset( $response['completion'] ) ) {
					throw new \Exception( 'Invalid Anthropic-style response format' );
				}
				return $this->sanitize_content( $response['completion'] );
			
			case 'custom':
				$content_path = $this->config['content_path'] ?? 'response.content';
				$content = $this->get_nested_value( $response, $content_path );
				
				if ( $content === null ) {
					throw new \Exception( 'Content not found at specified path: ' . $content_path );
				}
				
				return $this->sanitize_content( $content );
			
			default:
				// Try to find content in common locations
				$possible_paths = array(
					'choices.0.message.content',
					'completion',
					'response',
					'content',
					'text',
				);
				
				foreach ( $possible_paths as $path ) {
					$content = $this->get_nested_value( $response, $path );
					if ( $content !== null ) {
						return $this->sanitize_content( $content );
					}
				}
				
				throw new \Exception( 'Unable to parse response content' );
		}
	}

	/**
	 * Extract tokens used from response
	 *
	 * @param array $response API response.
	 * @return int Tokens used.
	 */
	private function extract_tokens_used( $response ) {
		$tokens_path = $this->config['tokens_path'] ?? 'usage.total_tokens';
		$tokens = $this->get_nested_value( $response, $tokens_path );
		
		if ( $tokens !== null ) {
			return (int) $tokens;
		}
		
		// Fallback: estimate tokens
		$content = $this->parse_response( $response );
		return $this->estimate_tokens( $content );
	}

	/**
	 * Get nested value from array using dot notation
	 *
	 * @param array  $array Array to search.
	 * @param string $path Dot notation path.
	 * @return mixed Value or null if not found.
	 */
	private function get_nested_value( $array, $path ) {
		$keys = explode( '.', $path );
		$value = $array;
		
		foreach ( $keys as $key ) {
			if ( ! is_array( $value ) || ! isset( $value[ $key ] ) ) {
				return null;
			}
			$value = $value[ $key ];
		}
		
		return $value;
	}

	/**
	 * Validate custom GPT credentials
	 *
	 * @return bool True if credentials are valid.
	 */
	public function validate_credentials() {
		$endpoint_url = $this->config['endpoint_url'] ?? '';
		
		if ( empty( $endpoint_url ) ) {
			return false;
		}

		try {
			// Try a simple test request
			$test_payload = $this->build_request_payload( 
				array( array( 'role' => 'user', 'content' => 'test' ) ), 
				1 
			);
			
			$headers = array(
				'Content-Type' => 'application/json',
			);
			
			if ( ! empty( $this->config['api_secret'] ) ) {
				$headers['Authorization'] = 'Bearer ' . $this->config['api_secret'];
			}
			
			$args = array(
				'method' => 'POST',
				'headers' => $headers,
				'body' => wp_json_encode( $test_payload ),
			);
			
			$this->make_request( $endpoint_url, $args );
			return true;
		} catch ( \Exception $e ) {
			return false;
		}
	}

	/**
	 * Get available models (not applicable for custom endpoints)
	 *
	 * @return array Empty array.
	 */
	public function get_available_models() {
		return array();
	}

	/**
	 * Get provider name
	 *
	 * @return string Provider name.
	 */
	public function get_provider_name() {
		return 'Custom GPT';
	}
}
