<?php
/**
 * Security Manager Class
 *
 * @package Smart_Chat_WP
 */

namespace exedotcom\smartchatwp;

/**
 * Security Manager Class
 */
class Security_Manager {

	/**
	 * Rate limiting data
	 *
	 * @var array
	 */
	private static $rate_limits = array();

	/**
	 * Check if request is rate limited
	 *
	 * @param string $identifier User identifier (IP or user ID).
	 * @param int    $limit Rate limit per time window.
	 * @param int    $window Time window in seconds.
	 * @return bool True if rate limited.
	 */
	public static function is_rate_limited( $identifier, $limit = 10, $window = 60 ) {
		$key = 'scwp_rate_limit_' . md5( $identifier );
		$current_time = time();
		$window_start = $current_time - $window;

		// Get existing requests
		$requests = get_transient( $key );
		if ( $requests === false ) {
			$requests = array();
		}

		// Remove old requests outside the window
		$requests = array_filter( $requests, function( $timestamp ) use ( $window_start ) {
			return $timestamp > $window_start;
		});

		// Check if limit exceeded
		if ( count( $requests ) >= $limit ) {
			return true;
		}

		// Add current request
		$requests[] = $current_time;
		set_transient( $key, $requests, $window );

		return false;
	}

	/**
	 * Sanitize message content
	 *
	 * @param string $content Message content.
	 * @return string Sanitized content.
	 */
	public static function sanitize_message( $content ) {
		// Remove potentially dangerous HTML
		$content = wp_strip_all_tags( $content );
		
		// Limit length
		$content = substr( $content, 0, 1000 );
		
		// Remove excessive whitespace
		$content = preg_replace( '/\s+/', ' ', $content );
		
		// Trim whitespace
		$content = trim( $content );
		
		return $content;
	}

	/**
	 * Validate message content
	 *
	 * @param string $content Message content.
	 * @return bool True if valid.
	 */
	public static function validate_message( $content ) {
		// Check if empty
		if ( empty( trim( $content ) ) ) {
			return false;
		}

		// Check length
		if ( strlen( $content ) > 1000 ) {
			return false;
		}

		// Check for spam patterns
		$spam_patterns = array(
			'/(.)\1{4,}/', // Repeated characters
			'/\b(viagra|cialis|casino|poker|lottery)\b/i', // Common spam words
			'/\b(click here|buy now|free money)\b/i', // Spam phrases
		);

		foreach ( $spam_patterns as $pattern ) {
			if ( preg_match( $pattern, $content ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Encrypt sensitive data
	 *
	 * @param string $data Data to encrypt.
	 * @return string Encrypted data.
	 */
	public static function encrypt( $data ) {
		if ( empty( $data ) ) {
			return '';
		}

		$key = self::get_encryption_key();
		$iv = wp_generate_password( 16, false );
		$encrypted = openssl_encrypt( $data, 'AES-256-CBC', $key, 0, $iv );
		
		return base64_encode( $iv . $encrypted );
	}

	/**
	 * Decrypt sensitive data
	 *
	 * @param string $encrypted_data Encrypted data.
	 * @return string Decrypted data.
	 */
	public static function decrypt( $encrypted_data ) {
		if ( empty( $encrypted_data ) ) {
			return '';
		}

		$key = self::get_encryption_key();
		$data = base64_decode( $encrypted_data );
		$iv = substr( $data, 0, 16 );
		$encrypted = substr( $data, 16 );
		
		return openssl_decrypt( $encrypted, 'AES-256-CBC', $key, 0, $iv );
	}

	/**
	 * Get encryption key
	 *
	 * @return string Encryption key.
	 */
	private static function get_encryption_key() {
		$key = get_option( 'scwp_encryption_key' );
		
		if ( empty( $key ) ) {
			$key = wp_generate_password( 32, true, true );
			update_option( 'scwp_encryption_key', $key );
		}
		
		return $key;
	}

	/**
	 * Verify nonce
	 *
	 * @param string $nonce Nonce to verify.
	 * @param string $action Nonce action.
	 * @return bool True if valid.
	 */
	public static function verify_nonce( $nonce, $action = 'scwp_nonce' ) {
		return wp_verify_nonce( $nonce, $action );
	}

	/**
	 * Create nonce
	 *
	 * @param string $action Nonce action.
	 * @return string Nonce.
	 */
	public static function create_nonce( $action = 'scwp_nonce' ) {
		return wp_create_nonce( $action );
	}

	/**
	 * Check user capabilities
	 *
	 * @param string $capability Required capability.
	 * @return bool True if user has capability.
	 */
	public static function current_user_can( $capability = 'manage_options' ) {
		return current_user_can( $capability );
	}

	/**
	 * Log security events
	 *
	 * @param string $event Event type.
	 * @param string $message Log message.
	 * @param array  $context Additional context.
	 */
	public static function log_security_event( $event, $message, $context = array() ) {
		if ( ! WP_DEBUG ) {
			return;
		}

		$log_entry = array(
			'timestamp' => current_time( 'mysql' ),
			'event' => $event,
			'message' => $message,
			'context' => $context,
			'ip' => self::get_client_ip(),
			'user_id' => get_current_user_id(),
		);

		error_log( 'SCWP Security: ' . wp_json_encode( $log_entry ) );
	}

	/**
	 * Get client IP address
	 *
	 * @return string Client IP.
	 */
	public static function get_client_ip() {
		$ip_keys = array(
			'HTTP_CF_CONNECTING_IP',
			'HTTP_CLIENT_IP',
			'HTTP_X_FORWARDED_FOR',
			'HTTP_X_FORWARDED',
			'HTTP_X_CLUSTER_CLIENT_IP',
			'HTTP_FORWARDED_FOR',
			'HTTP_FORWARDED',
			'REMOTE_ADDR'
		);

		foreach ( $ip_keys as $key ) {
			if ( array_key_exists( $key, $_SERVER ) === true ) {
				$ip = $_SERVER[ $key ];
				if ( strpos( $ip, ',' ) !== false ) {
					$ip = explode( ',', $ip )[0];
				}
				$ip = trim( $ip );
				if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
					return $ip;
				}
			}
		}

		return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
	}

	/**
	 * Validate API request
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return bool True if valid.
	 */
	public static function validate_api_request( $request ) {
		// Check nonce
		$nonce = $request->get_header( 'X-WP-Nonce' );
		if ( ! self::verify_nonce( $nonce, 'wp_rest' ) ) {
			self::log_security_event( 'invalid_nonce', 'Invalid nonce in API request' );
			return false;
		}

		// Check rate limiting
		$identifier = self::get_client_ip();
		if ( self::is_rate_limited( $identifier, 30, 60 ) ) {
			self::log_security_event( 'rate_limited', 'Rate limit exceeded', array( 'ip' => $identifier ) );
			return false;
		}

		return true;
	}

	/**
	 * Sanitize and validate input
	 *
	 * @param mixed  $input Input data.
	 * @param string $type Input type.
	 * @return mixed Sanitized input.
	 */
	public static function sanitize_input( $input, $type = 'text' ) {
		switch ( $type ) {
			case 'email':
				return sanitize_email( $input );
			case 'url':
				return esc_url_raw( $input );
			case 'int':
				return absint( $input );
			case 'float':
				return floatval( $input );
			case 'textarea':
				return sanitize_textarea_field( $input );
			case 'message':
				return self::sanitize_message( $input );
			default:
				return sanitize_text_field( $input );
		}
	}

	/**
	 * Escape output
	 *
	 * @param mixed  $output Output data.
	 * @param string $type Output type.
	 * @return mixed Escaped output.
	 */
	public static function escape_output( $output, $type = 'html' ) {
		switch ( $type ) {
			case 'attr':
				return esc_attr( $output );
			case 'url':
				return esc_url( $output );
			case 'js':
				return esc_js( $output );
			default:
				return esc_html( $output );
		}
	}
}
