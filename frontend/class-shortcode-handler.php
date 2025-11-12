<?php
/**
 * Shortcode Handler Class
 *
 * @package Smart_Chat_WP
 */

namespace exedotcom\smartchatwp;

/**
 * Shortcode Handler Class
 */
class Shortcode_Handler {

	/**
	 * Flag to track if shortcode has been used
	 *
	 * @var bool
	 */
	private static $shortcode_used = false;

	/**
	 * Constructor
	 */
	public function __construct() {
		add_shortcode( 'smart_chat', array( $this, 'render_shortcode' ) );
	}

	/**
	 * Check if shortcode has been used on the current page
	 *
	 * @return bool
	 */
	public static function is_shortcode_used() {
		return self::$shortcode_used;
	}

	/**
	 * Render smart_chat shortcode
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string Shortcode output.
	 */
	public function render_shortcode( $atts ) {
		// Mark that shortcode has been used
		self::$shortcode_used = true;

		// Only render if chat is enabled
		if ( ! Plugin::get_option( 'enabled', true ) ) {
			return '';
		}

		$atts = shortcode_atts( array(
			'height' => '400px',
			'width' => '100%',
			'theme' => 'default',
			'show_header' => 'true',
		), $atts );

		$height = sanitize_text_field( $atts['height'] );
		$width = sanitize_text_field( $atts['width'] );
		$theme = sanitize_text_field( $atts['theme'] );
		$show_header = filter_var( $atts['show_header'], FILTER_VALIDATE_BOOLEAN );

		$chat_title = Plugin::get_option( 'chat_title', 'Smart Chat' );
		$welcome_message = Plugin::get_option( 'welcome_message', 'Hello! How can I help you today?' );
		$container_id = 'scwp-container-' . uniqid();
		
		ob_start();
		?>
		<div id="<?php echo esc_attr( $container_id ); ?>" class="scwp-shortcode-container" 
			 style="height: <?php echo esc_attr( $height ); ?>; width: <?php echo esc_attr( $width ); ?>;"
			 data-theme="<?php echo esc_attr( $theme ); ?>"
			 data-original-height="<?php echo esc_attr( $height ); ?>"
			 data-original-width="<?php echo esc_attr( $width ); ?>">
			
			<?php if ( $show_header ) : ?>
			<div class="scwp-header">
				<div class="scwp-header-content">
					<span class="scwp-title"><?php echo esc_html( $chat_title ); ?></span>
					<div class="scwp-status" id="scwp-status-<?php echo uniqid(); ?>"></div>
				</div>
				<button class="scwp-expand-button" data-container="<?php echo esc_attr( $container_id ); ?>" title="Expand to fullscreen">
					<span class="scwp-expand-icon">⛶</span>
				</button>
			</div>
			<?php endif; ?>
			
			<div class="scwp-body">
				<div class="scwp-messages" id="scwp-messages-<?php echo uniqid(); ?>">
					<div class="scwp-message scwp-message-assistant">
						<div class="scwp-message-content">
							<?php echo esc_html( $welcome_message ); ?>
						</div>
					</div>
				</div>
				
				<div class="scwp-input-container">
					<div class="scwp-limit-notice" id="scwp-limit-notice-<?php echo uniqid(); ?>" style="display: none;">
						<p>You've reached your message limit. <a href="#" class="scwp-register-link">Register</a> to continue chatting.</p>
					</div>
					
				<div class="scwp-input-wrapper">
					<textarea 
						class="scwp-message-input" 
						placeholder="Type your message..." 
						rows="1"
						maxlength="1000"
						style="width: 100%;"
					></textarea>
					<button class="scwp-send-button" disabled>
						<span class="scwp-send-icon">→</span>
					</button>
				</div>
					
					<div class="scwp-typing" style="display: none;">
						<span>AI is typing...</span>
					</div>
				</div>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}
}