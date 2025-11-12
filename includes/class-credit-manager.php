<?php
/**
 * Credit Manager Class
 *
 * @package Smart_Chat_WP
 */

namespace exedotcom\smartchatwp;

/**
 * Credit Manager Class
 */
class Credit_Manager {

	/**
	 * Get user credit status
	 *
	 * @param int $user_id User ID (0 for guests).
	 * @return array Credit status array.
	 */
	public function get_user_credit_status( $user_id = 0 ) {
		if ( $user_id === 0 ) {
			// Guest user - check session message count
			return $this->get_guest_status();
		}

		// Registered user - check credits
		return $this->get_registered_user_status( $user_id );
	}

	/**
	 * Get guest user status
	 *
	 * @return array Guest status.
	 */
	private function get_guest_status() {
		$session_id = $this->get_session_id();
		$guest_limit = Plugin::get_option( 'guest_message_limit', 5 );
		
		$messages_used = $this->get_guest_message_count( $session_id );
		$messages_remaining = max( 0, $guest_limit - $messages_used );

		return array(
			'is_registered' => false,
			'is_guest' => true,
			'messages_used' => $messages_used,
			'messages_remaining' => $messages_remaining,
			'messages_limit' => $guest_limit,
			'credits_remaining' => 0,
			'daily_remaining' => 0,
			'registration_fee_paid' => false,
		);
	}

	/**
	 * Get registered user status
	 *
	 * @param int $user_id User ID.
	 * @return array User status.
	 */
	private function get_registered_user_status( $user_id ) {
		global $wpdb;

		$table_name = $wpdb->prefix . 'scwp_user_credits';
		$user_credits = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table_name} WHERE user_id = %d", $user_id )
		);

		if ( ! $user_credits ) {
			// User not found in credits table
			return array(
				'is_registered' => false,
				'is_guest' => true,
				'messages_used' => 0,
				'messages_remaining' => Plugin::get_option( 'guest_message_limit', 5 ),
				'messages_limit' => Plugin::get_option( 'guest_message_limit', 5 ),
				'credits_remaining' => 0,
				'daily_remaining' => 0,
				'registration_fee_paid' => false,
			);
		}

		$credits_remaining = max( 0, $user_credits->total_credits - $user_credits->used_credits );
		$daily_limit = $user_credits->daily_limit;
		$daily_used = $user_credits->daily_used;
		$daily_remaining = max( 0, $daily_limit - $daily_used );

		return array(
			'is_registered' => true,
			'is_guest' => false,
			'messages_used' => 0,
			'messages_remaining' => 0,
			'messages_limit' => 0,
			'credits_remaining' => $credits_remaining,
			'daily_remaining' => $daily_remaining,
			'daily_limit' => $daily_limit,
			'registration_fee_paid' => (bool) $user_credits->registration_fee_paid,
		);
	}

	/**
	 * Check if user can send message
	 *
	 * @param int $user_id User ID (0 for guests).
	 * @return bool True if user can send message.
	 */
	public function can_send_message( $user_id = 0 ) {
		$status = $this->get_user_credit_status( $user_id );

		if ( $status['is_guest'] ) {
			return $status['messages_remaining'] > 0;
		}

		if ( ! $status['registration_fee_paid'] ) {
			return false;
		}

		return $status['credits_remaining'] > 0 && $status['daily_remaining'] > 0;
	}

	/**
	 * Deduct credits for message
	 *
	 * @param int $user_id User ID.
	 * @param int $tokens_used Tokens used.
	 * @return bool True if credits were deducted successfully.
	 */
	public function deduct_credits( $user_id, $tokens_used ) {
		if ( $user_id === 0 ) {
			// Guest user - increment message count
			return $this->increment_guest_message_count();
		}

		// Registered user - deduct credits
		return $this->deduct_user_credits( $user_id, $tokens_used );
	}

	/**
	 * Increment guest message count
	 *
	 * @return bool True if incremented successfully.
	 */
	private function increment_guest_message_count() {
		$session_id = $this->get_session_id();
		
		// Store in transient for session tracking
		$transient_key = 'scwp_guest_messages_' . $session_id;
		$current_count = get_transient( $transient_key );
		
		if ( $current_count === false ) {
			$current_count = 0;
		}
		
		$new_count = $current_count + 1;
		set_transient( $transient_key, $new_count, DAY_IN_SECONDS );
		
		return true;
	}

	/**
	 * Get guest message count
	 *
	 * @param string $session_id Session ID.
	 * @return int Message count.
	 */
	private function get_guest_message_count( $session_id ) {
		$transient_key = 'scwp_guest_messages_' . $session_id;
		$count = get_transient( $transient_key );
		
		return $count !== false ? $count : 0;
	}

	/**
	 * Deduct user credits
	 *
	 * @param int $user_id User ID.
	 * @param int $tokens_used Tokens used.
	 * @return bool True if credits were deducted successfully.
	 */
	private function deduct_user_credits( $user_id, $tokens_used ) {
		global $wpdb;

		$table_name = $wpdb->prefix . 'scwp_user_credits';
		
		// Check if user has enough credits
		$user_credits = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table_name} WHERE user_id = %d", $user_id )
		);

		if ( ! $user_credits ) {
			return false;
		}

		$credits_remaining = $user_credits->total_credits - $user_credits->used_credits;
		$daily_remaining = $user_credits->daily_limit - $user_credits->daily_used;

		if ( $credits_remaining < $tokens_used || $daily_remaining < $tokens_used ) {
			return false;
		}

		// Deduct credits
		$result = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table_name} 
				SET used_credits = used_credits + %d, 
					daily_used = daily_used + %d,
					updated_at = %s
				WHERE user_id = %d",
				$tokens_used,
				$tokens_used,
				current_time( 'mysql' ),
				$user_id
			)
		);

		return $result !== false;
	}

	/**
	 * Add credits to user
	 *
	 * @param int $user_id User ID.
	 * @param int $credits Credits to add.
	 * @return bool True if credits were added successfully.
	 */
	public function add_credits( $user_id, $credits ) {
		global $wpdb;

		$table_name = $wpdb->prefix . 'scwp_user_credits';
		
		// Check if user exists in credits table
		$user_credits = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table_name} WHERE user_id = %d", $user_id )
		);

		if ( ! $user_credits ) {
			// Create new user credits record
			$result = $wpdb->insert(
				$table_name,
				array(
					'user_id' => $user_id,
					'total_credits' => $credits,
					'used_credits' => 0,
					'daily_limit' => Plugin::get_option( 'daily_credit_limit', 100 ),
					'daily_used' => 0,
					'last_reset' => current_time( 'mysql' ),
					'registration_fee_paid' => false,
					'created_at' => current_time( 'mysql' ),
					'updated_at' => current_time( 'mysql' ),
				),
				array( '%d', '%d', '%d', '%d', '%d', '%s', '%d', '%s', '%s' )
			);
		} else {
			// Update existing user credits
			$result = $wpdb->query(
				$wpdb->prepare(
					"UPDATE {$table_name} 
					SET total_credits = total_credits + %d,
						updated_at = %s
					WHERE user_id = %d",
					$credits,
					current_time( 'mysql' ),
					$user_id
				)
			);
		}

		return $result !== false;
	}

	/**
	 * Mark registration fee as paid
	 *
	 * @param int $user_id User ID.
	 * @return bool True if marked successfully.
	 */
	public function mark_registration_fee_paid( $user_id ) {
		global $wpdb;

		$table_name = $wpdb->prefix . 'scwp_user_credits';
		
		$result = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table_name} 
				SET registration_fee_paid = 1,
					updated_at = %s
				WHERE user_id = %d",
				current_time( 'mysql' ),
				$user_id
			)
		);

		return $result !== false;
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
