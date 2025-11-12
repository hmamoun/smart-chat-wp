<?php
/**
 * Widget Renderer Class
 *
 * @package Smart_Chat_WP
 */

namespace exedotcom\smartchatwp;

/**
 * Widget Renderer Class
 */
class Widget_Renderer {

	/**
	 * Constructor
	 */
	public function __construct() {
		add_action( 'wp_footer', array( $this, 'render_widget' ) );
	}

	/**
	 * Render floating chat widget
	 */
	public function render_widget() {
		// Only render if chat is enabled and floating widget is enabled
		if ( ! Plugin::get_option( 'enabled', true ) || ! Plugin::get_option( 'floating_widget_enabled', true ) ) {
			return;
		}

		// Don't render floating widget if shortcode is being used on the page
		if ( Shortcode_Handler::is_shortcode_used() ) {
			return;
		}

		$chat_title = Plugin::get_option( 'chat_title', 'Smart Chat' );
		$welcome_message = Plugin::get_option( 'welcome_message', 'Hello! How can I help you today?' );
		?>
		<div id="scwp-chat-widget" class="scwp-widget">
			<div class="scwp-widget-container">
				<div class="scwp-header">
					<div class="scwp-header-content">
						<span class="scwp-title"><?php echo esc_html( $chat_title ); ?></span>
						<div class="scwp-status" id="scwp-status"></div>
					</div>
					<button class="scwp-toggle" id="scwp-toggle">
						<span class="scwp-toggle-icon">+</span>
					</button>
				</div>
				
				<div class="scwp-body" id="scwp-body" style="display: none;">
					<div class="scwp-messages" id="scwp-messages">
						<div class="scwp-message scwp-message-assistant">
							<div class="scwp-message-content">
								<?php echo esc_html( $welcome_message ); ?>
							</div>
						</div>
					</div>
					
					<div class="scwp-input-container">
						<div class="scwp-limit-notice" id="scwp-limit-notice" style="display: none;">
							<p>You've reached your message limit. <a href="#" id="scwp-register-link">Register</a> to continue chatting.</p>
						</div>
						
						<div class="scwp-input-wrapper">
							<textarea 
								id="scwp-message-input" 
								placeholder="Type your message..." 
								rows="1"
								maxlength="1000"
								style="width: 100%;"
							></textarea>
							<button id="scwp-send-button" class="scwp-send-button" disabled>
								<span class="scwp-send-icon">→</span>
							</button>
						</div>
						
						<div class="scwp-typing" id="scwp-typing" style="display: none;">
							<span>AI is typing...</span>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
}