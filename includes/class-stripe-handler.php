<?php
/**
 * Stripe Handler Class
 *
 * @package Smart_Chat_WP
 */

namespace exedotcom\smartchatwp;

/**
 * Stripe Handler Class
 */
class Stripe_Handler {

	/**
	 * Stripe secret key
	 *
	 * @var string
	 */
	private $secret_key;

	/**
	 * Stripe publishable key
	 *
	 * @var string
	 */
	private $publishable_key;

	/**
	 * Constructor
	 */
	public function __construct() {
		$this->secret_key = Plugin::get_option( 'stripe_secret_key', '' );
		$this->publishable_key = Plugin::get_option( 'stripe_publishable_key', '' );
	}

	/**
	 * Create Stripe checkout session
	 *
	 * @param int    $user_id User ID.
	 * @param string $type Payment type (registration or credits).
	 * @param int    $package_id Package ID for credits.
	 * @return string Checkout URL.
	 * @throws \Exception If checkout session creation fails.
	 */
	public function create_checkout_session( $user_id, $type, $package_id = null ) {
		if ( empty( $this->secret_key ) ) {
			throw new \Exception( 'Stripe secret key is not configured' );
		}

		$user = get_user_by( 'id', $user_id );
		if ( ! $user ) {
			throw new \Exception( 'User not found' );
		}

		$line_items = array();
		$success_url = home_url( '/?scwp_payment=success' );
		$cancel_url = home_url( '/?scwp_payment=cancelled' );

		if ( $type === 'registration' ) {
			$registration_fee = Plugin::get_option( 'registration_fee', 9.99 );
			$initial_credits = Plugin::get_option( 'initial_credits', 1000 );

			$line_items[] = array(
				'price_data' => array(
					'currency' => 'usd',
					'product_data' => array(
						'name' => 'Smart Chat WP Registration',
						'description' => sprintf( 'Registration fee + %d credits', $initial_credits ),
					),
					'unit_amount' => $registration_fee * 100, // Convert to cents
				),
				'quantity' => 1,
			);
		} elseif ( $type === 'credits' && $package_id !== null ) {
			$credit_packages = Plugin::get_option( 'credit_packages', array() );
			
			if ( ! isset( $credit_packages[ $package_id ] ) ) {
				throw new \Exception( 'Invalid credit package' );
			}

			$package = $credit_packages[ $package_id ];
			$line_items[] = array(
				'price_data' => array(
					'currency' => 'usd',
					'product_data' => array(
						'name' => sprintf( '%d Credits', $package['credits'] ),
						'description' => 'Smart Chat WP Credits',
					),
					'unit_amount' => $package['price'] * 100, // Convert to cents
				),
				'quantity' => 1,
			);
		} else {
			throw new \Exception( 'Invalid payment type or package' );
		}

		$session_data = array(
			'payment_method_types' => array( 'card' ),
			'line_items' => $line_items,
			'mode' => 'payment',
			'success_url' => $success_url,
			'cancel_url' => $cancel_url,
			'customer_email' => $user->user_email,
			'metadata' => array(
				'user_id' => $user_id,
				'payment_type' => $type,
				'package_id' => $package_id,
			),
		);

		$response = $this->make_stripe_request( 'checkout/sessions', $session_data );

		if ( ! isset( $response['url'] ) ) {
			throw new \Exception( 'Failed to create checkout session' );
		}

		return $response['url'];
	}

	/**
	 * Handle Stripe webhook
	 *
	 * @param string $payload Webhook payload.
	 * @param string $signature Webhook signature.
	 * @return bool True if webhook processed successfully.
	 */
	public function handle_webhook( $payload, $signature ) {
		$webhook_secret = Plugin::get_option( 'stripe_webhook_secret', '' );
		
		if ( empty( $webhook_secret ) ) {
			throw new \Exception( 'Stripe webhook secret is not configured' );
		}

		// Verify webhook signature
		$event = $this->verify_webhook_signature( $payload, $signature, $webhook_secret );
		
		if ( $event['type'] === 'checkout.session.completed' ) {
			$this->handle_checkout_completed( $event['data']['object'] );
		}

		return true;
	}

	/**
	 * Verify webhook signature
	 *
	 * @param string $payload Webhook payload.
	 * @param string $signature Webhook signature.
	 * @param string $secret Webhook secret.
	 * @return array Event data.
	 * @throws \Exception If signature verification fails.
	 */
	private function verify_webhook_signature( $payload, $signature, $secret ) {
		$expected_signature = hash_hmac( 'sha256', $payload, $secret );
		
		if ( ! hash_equals( $expected_signature, $signature ) ) {
			throw new \Exception( 'Invalid webhook signature' );
		}

		$event = json_decode( $payload, true );
		if ( json_last_error() !== JSON_ERROR_NONE ) {
			throw new \Exception( 'Invalid JSON payload' );
		}

		return $event;
	}

	/**
	 * Handle checkout completed event
	 *
	 * @param array $session Checkout session data.
	 * @return bool True if processed successfully.
	 */
	private function handle_checkout_completed( $session ) {
		$user_id = $session['metadata']['user_id'] ?? 0;
		$payment_type = $session['metadata']['payment_type'] ?? '';
		$package_id = $session['metadata']['package_id'] ?? null;

		if ( $user_id === 0 ) {
			throw new \Exception( 'Invalid user ID in webhook' );
		}

		// Record transaction
		$this->record_transaction( $user_id, $session['id'], $session['amount_total'], $payment_type, $package_id );

		// Process payment based on type
		if ( $payment_type === 'registration' ) {
			$this->process_registration_payment( $user_id, $session );
		} elseif ( $payment_type === 'credits' ) {
			$this->process_credits_payment( $user_id, $session, $package_id );
		}

		return true;
	}

	/**
	 * Process registration payment
	 *
	 * @param int   $user_id User ID.
	 * @param array $session Checkout session data.
	 * @return bool True if processed successfully.
	 */
	private function process_registration_payment( $user_id, $session ) {
		$initial_credits = Plugin::get_option( 'initial_credits', 1000 );
		
		// Add credits to user
		$credit_manager = new Credit_Manager();
		$credit_manager->add_credits( $user_id, $initial_credits );
		$credit_manager->mark_registration_fee_paid( $user_id );

		return true;
	}

	/**
	 * Process credits payment
	 *
	 * @param int   $user_id User ID.
	 * @param array $session Checkout session data.
	 * @param int   $package_id Package ID.
	 * @return bool True if processed successfully.
	 */
	private function process_credits_payment( $user_id, $session, $package_id ) {
		$credit_packages = Plugin::get_option( 'credit_packages', array() );
		
		if ( ! isset( $credit_packages[ $package_id ] ) ) {
			throw new \Exception( 'Invalid credit package' );
		}

		$package = $credit_packages[ $package_id ];
		$credits = $package['credits'];

		// Add credits to user
		$credit_manager = new Credit_Manager();
		$credit_manager->add_credits( $user_id, $credits );

		return true;
	}

	/**
	 * Record transaction in database
	 *
	 * @param int    $user_id User ID.
	 * @param string $stripe_payment_id Stripe payment ID.
	 * @param int    $amount Amount in cents.
	 * @param string $type Payment type.
	 * @param int    $package_id Package ID.
	 * @return bool True if recorded successfully.
	 */
	private function record_transaction( $user_id, $stripe_payment_id, $amount, $type, $package_id ) {
		global $wpdb;

		$table_name = $wpdb->prefix . 'scwp_transactions';
		
		$credits_purchased = 0;
		if ( $type === 'credits' && $package_id !== null ) {
			$credit_packages = Plugin::get_option( 'credit_packages', array() );
			if ( isset( $credit_packages[ $package_id ] ) ) {
				$credits_purchased = $credit_packages[ $package_id ]['credits'];
			}
		}

		$result = $wpdb->insert(
			$table_name,
			array(
				'user_id' => $user_id,
				'stripe_payment_id' => $stripe_payment_id,
				'amount' => $amount / 100, // Convert from cents
				'credits_purchased' => $credits_purchased,
				'status' => 'completed',
				'created_at' => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%f', '%d', '%s', '%s' )
		);

		return $result !== false;
	}

	/**
	 * Make request to Stripe API
	 *
	 * @param string $endpoint API endpoint.
	 * @param array  $data Request data.
	 * @return array Response data.
	 * @throws \Exception If request fails.
	 */
	private function make_stripe_request( $endpoint, $data ) {
		$url = 'https://api.stripe.com/v1/' . $endpoint;
		
		$args = array(
			'method' => 'POST',
			'headers' => array(
				'Authorization' => 'Bearer ' . $this->secret_key,
				'Content-Type' => 'application/x-www-form-urlencoded',
			),
			'body' => http_build_query( $data ),
		);

		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			throw new \Exception( $response->get_error_message() );
		}

		$status_code = wp_remote_retrieve_response_code( $response );
		$body = wp_remote_retrieve_body( $response );

		if ( $status_code >= 400 ) {
			$error_data = json_decode( $body, true );
			$error_message = $error_data['error']['message'] ?? 'Stripe API error';
			throw new \Exception( $error_message );
		}

		$data = json_decode( $body, true );
		if ( json_last_error() !== JSON_ERROR_NONE ) {
			throw new \Exception( 'Invalid JSON response from Stripe' );
		}

		return $data;
	}

	/**
	 * Get publishable key
	 *
	 * @return string Publishable key.
	 */
	public function get_publishable_key() {
		return $this->publishable_key;
	}
}
