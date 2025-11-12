<?php
/**
 * Conversation Manager Class
 *
 * @package Smart_Chat_WP
 */

namespace exedotcom\smartchatwp;

/**
 * Conversation Manager Class
 */
class Conversation_Manager {

	/**
	 * Get or create conversation for user
	 *
	 * @param int    $user_id User ID (0 for guests).
	 * @param string $session_id Session ID for guests.
	 * @return int Conversation ID.
	 */
	public function get_or_create_conversation( $user_id = 0, $session_id = '' ) {
		global $wpdb;

		$table_name = $wpdb->prefix . 'scwp_conversations';
		
		// Try to find existing conversation
		if ( $user_id > 0 ) {
			$conversation = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT id FROM {$table_name} WHERE user_id = %d ORDER BY created_at DESC LIMIT 1",
					$user_id
				)
			);
		} else {
			$conversation = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT id FROM {$table_name} WHERE session_id = %s ORDER BY created_at DESC LIMIT 1",
					$session_id
				)
			);
		}

		if ( $conversation ) {
			return $conversation->id;
		}

		// Create new conversation
		$result = $wpdb->insert(
			$table_name,
			array(
				'user_id' => $user_id,
				'session_id' => $session_id,
				'created_at' => current_time( 'mysql' ),
				'updated_at' => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%s', '%s' )
		);

		if ( $result === false ) {
			return 0;
		}

		return $wpdb->insert_id;
	}

	/**
	 * Add message to conversation
	 *
	 * @param int    $conversation_id Conversation ID.
	 * @param string $role Message role (user, assistant, system).
	 * @param string $content Message content.
	 * @param int    $tokens_used Tokens used.
	 * @return int Message ID.
	 */
	public function add_message( $conversation_id, $role, $content, $tokens_used = 0 ) {
		global $wpdb;

		$table_name = $wpdb->prefix . 'scwp_messages';
		
		$result = $wpdb->insert(
			$table_name,
			array(
				'conversation_id' => $conversation_id,
				'role' => $role,
				'content' => $content,
				'tokens_used' => $tokens_used,
				'created_at' => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%s', '%d', '%s' )
		);

		if ( $result === false ) {
			return 0;
		}

		// Update conversation updated_at
		$this->update_conversation_timestamp( $conversation_id );

		return $wpdb->insert_id;
	}

	/**
	 * Get conversation history
	 *
	 * @param int $conversation_id Conversation ID.
	 * @param int $limit Number of messages to retrieve.
	 * @return array Array of messages.
	 */
	public function get_conversation_history( $conversation_id, $limit = 10 ) {
		global $wpdb;

		$table_name = $wpdb->prefix . 'scwp_messages';
		
		$messages = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT role, content, tokens_used, created_at 
				FROM {$table_name} 
				WHERE conversation_id = %d 
				ORDER BY created_at DESC 
				LIMIT %d",
				$conversation_id,
				$limit
			)
		);

		// Reverse to get chronological order
		return array_reverse( $messages );
	}

	/**
	 * Get conversation context for AI
	 *
	 * @param int $conversation_id Conversation ID.
	 * @param int $context_window_size Number of previous messages to include.
	 * @return array Array of messages formatted for AI.
	 */
	public function get_conversation_context( $conversation_id, $context_window_size = 10 ) {
		$history = $this->get_conversation_history( $conversation_id, $context_window_size );
		
		$context = array();
		foreach ( $history as $message ) {
			$context[] = array(
				'role' => $message->role,
				'content' => $message->content,
			);
		}
		
		return $context;
	}

	/**
	 * Update conversation timestamp
	 *
	 * @param int $conversation_id Conversation ID.
	 * @return bool True if updated successfully.
	 */
	private function update_conversation_timestamp( $conversation_id ) {
		global $wpdb;

		$table_name = $wpdb->prefix . 'scwp_conversations';
		
		$result = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table_name} SET updated_at = %s WHERE id = %d",
				current_time( 'mysql' ),
				$conversation_id
			)
		);

		return $result !== false;
	}

	/**
	 * Get conversation statistics
	 *
	 * @param int $conversation_id Conversation ID.
	 * @return array Statistics array.
	 */
	public function get_conversation_stats( $conversation_id ) {
		global $wpdb;

		$table_name = $wpdb->prefix . 'scwp_messages';
		
		$stats = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT 
					COUNT(*) as message_count,
					SUM(tokens_used) as total_tokens,
					AVG(tokens_used) as avg_tokens_per_message
				FROM {$table_name} 
				WHERE conversation_id = %d",
				$conversation_id
			)
		);

		return array(
			'message_count' => (int) $stats->message_count,
			'total_tokens' => (int) $stats->total_tokens,
			'avg_tokens_per_message' => (float) $stats->avg_tokens_per_message,
		);
	}

	/**
	 * Clean up old conversations
	 *
	 * @param int $days_old Days old to clean up.
	 * @return int Number of conversations deleted.
	 */
	public function cleanup_old_conversations( $days_old = 30 ) {
		global $wpdb;

		$conversations_table = $wpdb->prefix . 'scwp_conversations';
		$messages_table = $wpdb->prefix . 'scwp_messages';
		
		$cutoff_date = date( 'Y-m-d H:i:s', strtotime( "-{$days_old} days" ) );
		
		// Get old conversation IDs
		$old_conversations = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT id FROM {$conversations_table} WHERE updated_at < %s",
				$cutoff_date
			)
		);

		if ( empty( $old_conversations ) ) {
			return 0;
		}

		$conversation_ids = implode( ',', array_map( 'intval', $old_conversations ) );
		
		// Delete messages first
		$wpdb->query( "DELETE FROM {$messages_table} WHERE conversation_id IN ({$conversation_ids})" );
		
		// Delete conversations
		$deleted = $wpdb->query( "DELETE FROM {$conversations_table} WHERE id IN ({$conversation_ids})" );
		
		return $deleted;
	}

	/**
	 * Get user's conversation count
	 *
	 * @param int $user_id User ID.
	 * @return int Conversation count.
	 */
	public function get_user_conversation_count( $user_id ) {
		global $wpdb;

		$table_name = $wpdb->prefix . 'scwp_conversations';
		
		$count = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table_name} WHERE user_id = %d",
				$user_id
			)
		);

		return (int) $count;
	}
}
