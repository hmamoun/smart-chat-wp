<?php
/**
 * OpenAI Provider Class
 *
 * @package Smart_Chat_WP
 */

namespace exedotcom\smartchatwp;

/**
 * OpenAI Provider Class
 */
class OpenAI_Provider extends AI_Provider {

	/**
	 * OpenAI API endpoint
	 *
	 * @var string
	 */
	private $api_endpoint = 'https://api.openai.com/v1/chat/completions';

	/**
	 * Send message to OpenAI
	 *
	 * @param array $messages Array of message objects.
	 * @param int   $max_tokens Maximum tokens to generate.
	 * @return array Response array.
	 * @throws \Exception If API call fails.
	 */
	public function send_message( $messages, $max_tokens = 1000 ) {
		$api_key = $this->config['api_key'] ?? '';
		
		if ( empty( $api_key ) ) {
			throw new \Exception( 'OpenAI API key is not configured' );
		}

		$model = $this->config['model'] ?? 'gpt-3.5-turbo';
		
		$request_data = array(
			'model' => $model,
			'messages' => $messages,
			'max_tokens' => $max_tokens,
			'temperature' => 0.7,
		);

		$args = array(
			'method' => 'POST',
			'headers' => array(
				'Authorization' => 'Bearer ' . $api_key,
				'Content-Type' => 'application/json',
			),
			'body' => wp_json_encode( $request_data ),
		);

		$response = $this->make_request( $this->api_endpoint, $args );

		if ( ! isset( $response['choices'][0]['message']['content'] ) ) {
			throw new \Exception( 'Invalid response format from OpenAI API' );
		}

		$content = $this->sanitize_content( $response['choices'][0]['message']['content'] );
		$tokens_used = $response['usage']['total_tokens'] ?? $this->estimate_tokens( $content );

		return array(
			'content' => $content,
			'tokens_used' => $tokens_used,
		);
	}

	/**
	 * Validate OpenAI credentials
	 *
	 * @return bool True if credentials are valid.
	 */
	public function validate_credentials() {
		$api_key = $this->config['api_key'] ?? '';
		
		if ( empty( $api_key ) ) {
			return false;
		}

		try {
			$args = array(
				'method' => 'GET',
				'headers' => array(
					'Authorization' => 'Bearer ' . $api_key,
				),
			);

			$response = $this->make_request( 'https://api.openai.com/v1/models', $args );
			return isset( $response['data'] );
		} catch ( \Exception $e ) {
			return false;
		}
	}

	/**
	 * Get available OpenAI models
	 *
	 * @return array Array of available models.
	 */
	public function get_available_models() {
		return array(
			'gpt-4' => 'GPT-4',
			'gpt-4-turbo' => 'GPT-4 Turbo',
			'gpt-3.5-turbo' => 'GPT-3.5 Turbo',
			'gpt-3.5-turbo-16k' => 'GPT-3.5 Turbo 16K',
		);
	}

	/**
	 * Get provider name
	 *
	 * @return string Provider name.
	 */
	public function get_provider_name() {
		return 'OpenAI';
	}
}
