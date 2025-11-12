<?php
/**
 * Frontend Assets Class
 *
 * @package Smart_Chat_WP
 */

namespace exedotcom\smartchatwp;

/**
 * Frontend Assets Class
 */
class Frontend_Assets {

	/**
	 * Constructor
	 */
	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		add_action( 'wp_head', array( $this, 'add_inline_styles' ) );
	}

	/**
	 * Enqueue frontend scripts and styles
	 */
	public function enqueue_scripts() {
		// Only enqueue if chat is enabled
		if ( ! Plugin::get_option( 'enabled', true ) ) {
			return;
		}

		// Enqueue chat widget script
		wp_enqueue_script( 
			'scwp-chat-widget', 
			SCWP_URL . 'assets/js/chat-widget.js', 
			array( 'jquery' ), 
			SCWP_VERSION, 
			true 
		);

		// Enqueue chat widget styles
		wp_enqueue_style( 
			'scwp-chat-widget', 
			SCWP_URL . 'assets/css/chat-widget.css', 
			array(), 
			SCWP_VERSION 
		);

		// Localize script with settings
		wp_localize_script( 'scwp-chat-widget', 'scwp_config', array(
			'ajax_url' => rest_url( 'smart-chat/v1/' ),
			'nonce' => wp_create_nonce( 'wp_rest' ),
			'user_id' => get_current_user_id(),
			'is_logged_in' => is_user_logged_in(),
			'widget_enabled' => Plugin::get_option( 'floating_widget_enabled', true ),
			'widget_position' => Plugin::get_option( 'widget_position', 'bottom-right' ),
			'welcome_message' => Plugin::get_option( 'welcome_message', 'Hello! How can I help you today?' ),
			'stripe_publishable_key' => Plugin::get_option( 'stripe_publishable_key', '' ),
			'registration_url' => wp_registration_url(),
		) );
	}

	/**
	 * Add inline styles for widget positioning
	 */
	public function add_inline_styles() {
		if ( ! Plugin::get_option( 'enabled', true ) || ! Plugin::get_option( 'floating_widget_enabled', true ) ) {
			return;
		}

		$position = Plugin::get_option( 'widget_position', 'bottom-right' );
		$color_scheme = Plugin::get_option( 'widget_color_scheme', 'blue' );

		$styles = array(
			'#scwp-chat-widget' => array(
				'position' => 'fixed',
				'z-index' => '9999',
			),
		);

		// Set position based on setting
		switch ( $position ) {
			case 'bottom-right':
				$styles['#scwp-chat-widget']['bottom'] = '20px';
				$styles['#scwp-chat-widget']['right'] = '20px';
				break;
			case 'bottom-left':
				$styles['#scwp-chat-widget']['bottom'] = '20px';
				$styles['#scwp-chat-widget']['left'] = '20px';
				break;
			case 'top-right':
				$styles['#scwp-chat-widget']['top'] = '20px';
				$styles['#scwp-chat-widget']['right'] = '20px';
				break;
			case 'top-left':
				$styles['#scwp-chat-widget']['top'] = '20px';
				$styles['#scwp-chat-widget']['left'] = '20px';
				break;
		}

		// Add color scheme styles
		$color_styles = $this->get_color_scheme_styles( $color_scheme );
		$styles = array_merge( $styles, $color_styles );

		// Output styles
		echo '<style type="text/css">';
		foreach ( $styles as $selector => $properties ) {
			echo $selector . ' {';
			foreach ( $properties as $property => $value ) {
				echo esc_attr( $property ) . ': ' . esc_attr( $value ) . ';';
			}
			echo '}';
		}
		echo '</style>';
	}

	/**
	 * Get color scheme styles
	 *
	 * @param string $scheme Color scheme name.
	 * @return array Color scheme styles.
	 */
	private function get_color_scheme_styles( $scheme ) {
		$schemes = array(
			'blue' => array(
				'#scwp-chat-widget .scwp-header' => array(
					'background-color' => '#0073aa',
					'color' => '#ffffff',
				),
				'#scwp-chat-widget .scwp-send-button' => array(
					'background-color' => '#0073aa',
					'color' => '#ffffff',
				),
			),
			'green' => array(
				'#scwp-chat-widget .scwp-header' => array(
					'background-color' => '#00a32a',
					'color' => '#ffffff',
				),
				'#scwp-chat-widget .scwp-send-button' => array(
					'background-color' => '#00a32a',
					'color' => '#ffffff',
				),
			),
			'purple' => array(
				'#scwp-chat-widget .scwp-header' => array(
					'background-color' => '#826eb4',
					'color' => '#ffffff',
				),
				'#scwp-chat-widget .scwp-send-button' => array(
					'background-color' => '#826eb4',
					'color' => '#ffffff',
				),
			),
		);

		return $schemes[ $scheme ] ?? $schemes['blue'];
	}
}