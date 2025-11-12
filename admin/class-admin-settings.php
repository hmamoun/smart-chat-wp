<?php
/**
 * Admin Settings Class
 *
 * @package Smart_Chat_WP
 */

namespace exedotcom\smartchatwp;

/**
 * Admin Settings Class
 */
class Admin_Settings {

	/**
	 * Constructor
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_init', array( $this, 'init_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
		add_action( 'wp_ajax_scwp_test_ai_provider', array( $this, 'handle_test_ai_provider' ) );
	}

	/**
	 * Add admin menu
	 */
	public function add_admin_menu() {
		add_options_page(
			'Smart Chat WP Settings',
			'Smart Chat WP',
			'manage_options',
			'smart-chat-wp',
			array( $this, 'settings_page' )
		);
	}

	/**
	 * Initialize settings
	 */
	public function init_settings() {
		register_setting( 'scwp_settings', 'scwp_settings', array( $this, 'sanitize_settings' ) );

		// General settings section
		add_settings_section(
			'scwp_general',
			'General Settings',
			array( $this, 'general_section_callback' ),
			'smart-chat-wp'
		);

		add_settings_field(
			'enabled',
			'Enable Chat',
			array( $this, 'checkbox_field_callback' ),
			'smart-chat-wp',
			'scwp_general',
			array( 'field' => 'enabled', 'label' => 'Enable Smart Chat WP' )
		);

		add_settings_field(
			'guest_message_limit',
			'Guest Message Limit',
			array( $this, 'number_field_callback' ),
			'smart-chat-wp',
			'scwp_general',
			array( 'field' => 'guest_message_limit', 'min' => 1, 'max' => 50 )
		);

		// AI Provider settings section
		add_settings_section(
			'scwp_ai_provider',
			'AI Provider Settings',
			array( $this, 'ai_provider_section_callback' ),
			'smart-chat-wp'
		);

		add_settings_field(
			'ai_provider',
			'AI Provider',
			array( $this, 'ai_provider_field_callback' ),
			'smart-chat-wp',
			'scwp_ai_provider'
		);

		add_settings_field(
			'system_instructions',
			'System Instructions',
			array( $this, 'textarea_field_callback' ),
			'smart-chat-wp',
			'scwp_ai_provider',
			array( 
				'field' => 'system_instructions', 
				'rows' => 5,
				'description' => 'Define the AI\'s behavior, personality, and role. This instruction is sent with every message.'
			)
		);

		// Payment settings section
		add_settings_section(
			'scwp_payment',
			'Payment Settings',
			array( $this, 'payment_section_callback' ),
			'smart-chat-wp'
		);

		add_settings_field(
			'stripe_publishable_key',
			'Stripe Publishable Key',
			array( $this, 'text_field_callback' ),
			'smart-chat-wp',
			'scwp_payment',
			array( 'field' => 'stripe_publishable_key', 'type' => 'password' )
		);

		add_settings_field(
			'stripe_secret_key',
			'Stripe Secret Key',
			array( $this, 'text_field_callback' ),
			'smart-chat-wp',
			'scwp_payment',
			array( 'field' => 'stripe_secret_key', 'type' => 'password' )
		);

		add_settings_field(
			'registration_fee',
			'Registration Fee',
			array( $this, 'number_field_callback' ),
			'smart-chat-wp',
			'scwp_payment',
			array( 'field' => 'registration_fee', 'step' => '0.01', 'min' => '0' )
		);

		add_settings_field(
			'initial_credits',
			'Initial Credits',
			array( $this, 'number_field_callback' ),
			'smart-chat-wp',
			'scwp_payment',
			array( 'field' => 'initial_credits', 'min' => '0' )
		);

		// Display settings section
		add_settings_section(
			'scwp_display',
			'Display Settings',
			array( $this, 'display_section_callback' ),
			'smart-chat-wp'
		);

		add_settings_field(
			'floating_widget_enabled',
			'Enable Floating Widget',
			array( $this, 'checkbox_field_callback' ),
			'smart-chat-wp',
			'scwp_display',
			array( 'field' => 'floating_widget_enabled', 'label' => 'Show floating chat widget' )
		);

		add_settings_field(
			'widget_position',
			'Widget Position',
			array( $this, 'select_field_callback' ),
			'smart-chat-wp',
			'scwp_display',
			array( 
				'field' => 'widget_position',
				'options' => array(
					'bottom-right' => 'Bottom Right',
					'bottom-left' => 'Bottom Left',
					'top-right' => 'Top Right',
					'top-left' => 'Top Left',
				)
			)
		);

		add_settings_field(
			'chat_title',
			'Chat Widget Title',
			array( $this, 'text_field_callback' ),
			'smart-chat-wp',
			'scwp_display',
			array( 'field' => 'chat_title', 'type' => 'text' )
		);

		add_settings_field(
			'welcome_message',
			'Welcome Message',
			array( $this, 'textarea_field_callback' ),
			'smart-chat-wp',
			'scwp_display',
			array( 'field' => 'welcome_message', 'rows' => 3 )
		);

		// Limits settings section
		add_settings_section(
			'scwp_limits',
			'Limits Settings',
			array( $this, 'limits_section_callback' ),
			'smart-chat-wp'
		);

		add_settings_field(
			'daily_credit_limit',
			'Daily Credit Limit',
			array( $this, 'number_field_callback' ),
			'smart-chat-wp',
			'scwp_limits',
			array( 'field' => 'daily_credit_limit', 'min' => '1' )
		);

		add_settings_field(
			'max_tokens_per_request',
			'Max Tokens Per Request',
			array( $this, 'number_field_callback' ),
			'smart-chat-wp',
			'scwp_limits',
			array( 'field' => 'max_tokens_per_request', 'min' => '1', 'max' => '4000' )
		);

		add_settings_field(
			'context_window_size',
			'Context Window Size',
			array( $this, 'number_field_callback' ),
			'smart-chat-wp',
			'scwp_limits',
			array( 'field' => 'context_window_size', 'min' => '1', 'max' => '50' )
		);
	}

	/**
	 * Enqueue admin scripts
	 *
	 * @param string $hook Current page hook.
	 */
	public function enqueue_admin_scripts( $hook ) {
		if ( $hook !== 'settings_page_smart-chat-wp' ) {
			return;
		}

		wp_enqueue_script( 'scwp-admin', SCWP_URL . 'assets/js/admin.js', array( 'jquery' ), SCWP_VERSION, true );
		wp_enqueue_style( 'scwp-admin', SCWP_URL . 'assets/css/admin.css', array(), SCWP_VERSION );
		
		wp_localize_script( 'scwp-admin', 'scwp_admin', array(
			'ajax_url' => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( 'scwp_admin_nonce' ),
		) );
	}

	/**
	 * Settings page callback
	 */
	public function settings_page() {
		?>
		<div class="wrap">
			<h1>Smart Chat WP Settings</h1>
			
			<?php settings_errors(); ?>
			
			<form method="post" action="options.php">
				<?php
				settings_fields( 'scwp_settings' );
				do_settings_sections( 'smart-chat-wp' );
				submit_button();
				?>
			</form>
			
			<hr>
			
			<div class="scwp-shortcode-builder">
				<h2>Shortcode Builder</h2>
				<p class="description">Customize and generate a shortcode to embed the chat widget on any page or post.</p>
				
				<table class="form-table">
					<tr>
						<th scope="row">Width</th>
						<td>
							<input type="text" id="sc-width" value="100%" class="regular-text" />
							<p class="description">Width of the chat widget (e.g., 100%, 600px, 50%)</p>
						</td>
					</tr>
					<tr>
						<th scope="row">Height</th>
						<td>
							<input type="text" id="sc-height" value="400px" class="regular-text" />
							<p class="description">Height of the chat widget (e.g., 400px, 500px, 80vh)</p>
						</td>
					</tr>
					<tr>
						<th scope="row">Theme</th>
						<td>
							<select id="sc-theme">
								<option value="default">Default</option>
								<option value="light">Light</option>
								<option value="dark">Dark</option>
							</select>
							<p class="description">Visual theme for the chat widget</p>
						</td>
					</tr>
					<tr>
						<th scope="row">Show Header</th>
						<td>
							<label>
								<input type="checkbox" id="sc-show-header" checked />
								Display chat header with title
							</label>
						</td>
					</tr>
				</table>
				
				<div class="scwp-shortcode-preview">
					<h3>Generated Shortcode:</h3>
					<div class="scwp-shortcode-output">
						<code id="shortcode-output">[smart_chat]</code>
						<button type="button" id="copy-shortcode" class="button button-primary">
							<span class="dashicons dashicons-clipboard"></span> Copy to Clipboard
						</button>
					</div>
					<div id="copy-success" style="display: none; color: green; margin-top: 10px;">
						<span class="dashicons dashicons-yes-alt"></span> Shortcode copied to clipboard!
					</div>
				</div>
				
				<div class="scwp-usage-instructions">
					<h3>How to Use:</h3>
					<ol>
						<li>Customize the settings above to match your needs</li>
						<li>Copy the generated shortcode</li>
						<li>Paste it into any page or post editor</li>
						<li>Publish or update the page</li>
					</ol>
					<p><strong>Note:</strong> The floating widget will automatically hide on pages where you use the shortcode.</p>
				</div>
			</div>
			
			<hr>
			
			<div class="scwp-test-section">
				<h2>Test AI Provider</h2>
				<button type="button" id="test-ai-provider" class="button">Test AI Connection</button>
				<div id="test-result"></div>
			</div>
		</div>
		<?php
	}

	/**
	 * General section callback
	 */
	public function general_section_callback() {
		echo '<p>Configure general chat settings.</p>';
	}

	/**
	 * AI Provider section callback
	 */
	public function ai_provider_section_callback() {
		echo '<p>Configure AI provider settings. Choose between OpenAI or a custom GPT endpoint.</p>';
	}

	/**
	 * Payment section callback
	 */
	public function payment_section_callback() {
		echo '<p>Configure Stripe payment settings for registration and credit purchases.</p>';
	}

	/**
	 * Display section callback
	 */
	public function display_section_callback() {
		echo '<p>Configure how the chat widget appears on your site.</p>';
	}

	/**
	 * Limits section callback
	 */
	public function limits_section_callback() {
		echo '<p>Configure usage limits and restrictions.</p>';
	}

	/**
	 * Checkbox field callback
	 *
	 * @param array $args Field arguments.
	 */
	public function checkbox_field_callback( $args ) {
		$value = Plugin::get_option( $args['field'], false );
		$checked = checked( $value, true, false );
		?>
		<input type="checkbox" name="scwp_settings[<?php echo esc_attr( $args['field'] ); ?>]" value="1" <?php echo $checked; ?> />
		<label for="scwp_settings[<?php echo esc_attr( $args['field'] ); ?>]"><?php echo esc_html( $args['label'] ); ?></label>
		<?php
	}

	/**
	 * Text field callback
	 *
	 * @param array $args Field arguments.
	 */
	public function text_field_callback( $args ) {
		$value = Plugin::get_option( $args['field'], '' );
		$type = $args['type'] ?? 'text';
		?>
		<input type="<?php echo esc_attr( $type ); ?>" name="scwp_settings[<?php echo esc_attr( $args['field'] ); ?>]" value="<?php echo esc_attr( $value ); ?>" class="regular-text" />
		<?php
	}

	/**
	 * Number field callback
	 *
	 * @param array $args Field arguments.
	 */
	public function number_field_callback( $args ) {
		$value = Plugin::get_option( $args['field'], '' );
		$min = $args['min'] ?? '';
		$max = $args['max'] ?? '';
		$step = $args['step'] ?? '1';
		?>
		<input type="number" name="scwp_settings[<?php echo esc_attr( $args['field'] ); ?>]" value="<?php echo esc_attr( $value ); ?>" min="<?php echo esc_attr( $min ); ?>" max="<?php echo esc_attr( $max ); ?>" step="<?php echo esc_attr( $step ); ?>" class="small-text" />
		<?php
	}

	/**
	 * Textarea field callback
	 *
	 * @param array $args Field arguments.
	 */
	public function textarea_field_callback( $args ) {
		$value = Plugin::get_option( $args['field'], '' );
		$rows = $args['rows'] ?? 5;
		$description = $args['description'] ?? '';
		?>
		<textarea name="scwp_settings[<?php echo esc_attr( $args['field'] ); ?>]" rows="<?php echo esc_attr( $rows ); ?>" cols="50" class="large-text"><?php echo esc_textarea( $value ); ?></textarea>
		<?php if ( ! empty( $description ) ) : ?>
			<p class="description"><?php echo esc_html( $description ); ?></p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Select field callback
	 *
	 * @param array $args Field arguments.
	 */
	public function select_field_callback( $args ) {
		$value = Plugin::get_option( $args['field'], '' );
		?>
		<select name="scwp_settings[<?php echo esc_attr( $args['field'] ); ?>]">
			<?php foreach ( $args['options'] as $option_value => $option_label ) : ?>
				<option value="<?php echo esc_attr( $option_value ); ?>" <?php selected( $value, $option_value ); ?>>
					<?php echo esc_html( $option_label ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	/**
	 * AI Provider field callback
	 */
	public function ai_provider_field_callback() {
		$provider = Plugin::get_option( 'ai_provider', 'openai' );
		?>
		<fieldset>
			<label>
				<input type="radio" name="scwp_settings[ai_provider]" value="openai" <?php checked( $provider, 'openai' ); ?> />
				OpenAI
			</label><br>
			<label>
				<input type="radio" name="scwp_settings[ai_provider]" value="custom" <?php checked( $provider, 'custom' ); ?> />
				Custom GPT Endpoint
			</label>
		</fieldset>
		
		<div id="openai-settings" style="display: <?php echo $provider === 'openai' ? 'block' : 'none'; ?>;">
			<h4>OpenAI Settings</h4>
			<p>
				<label for="openai_api_key">API Key:</label><br>
				<input type="password" name="scwp_settings[openai_api_key]" value="<?php echo esc_attr( Plugin::get_option( 'openai_api_key', '' ) ); ?>" class="regular-text" />
			</p>
			<p>
				<label for="openai_model">Model:</label><br>
				<select name="scwp_settings[openai_model]">
					<option value="gpt-3.5-turbo" <?php selected( Plugin::get_option( 'openai_model', 'gpt-3.5-turbo' ), 'gpt-3.5-turbo' ); ?>>GPT-3.5 Turbo</option>
					<option value="gpt-4" <?php selected( Plugin::get_option( 'openai_model', 'gpt-3.5-turbo' ), 'gpt-4' ); ?>>GPT-4</option>
					<option value="gpt-4-turbo" <?php selected( Plugin::get_option( 'openai_model', 'gpt-3.5-turbo' ), 'gpt-4-turbo' ); ?>>GPT-4 Turbo</option>
				</select>
			</p>
		</div>
		
		<div id="custom-settings" style="display: <?php echo $provider === 'custom' ? 'block' : 'none'; ?>;">
			<h4>Custom GPT Settings</h4>
			<p>
				<label for="custom_endpoint_url">Endpoint URL:</label><br>
				<input type="url" name="scwp_settings[custom_endpoint_url]" value="<?php echo esc_attr( Plugin::get_option( 'custom_endpoint_url', '' ) ); ?>" class="regular-text" />
			</p>
			<p>
				<label for="custom_api_secret">API Secret:</label><br>
				<input type="password" name="scwp_settings[custom_api_secret]" value="<?php echo esc_attr( Plugin::get_option( 'custom_api_secret', '' ) ); ?>" class="regular-text" />
			</p>
		</div>
		<?php
	}

	/**
	 * Sanitize settings
	 *
	 * @param array $input Input data.
	 * @return array Sanitized data.
	 */
	public function sanitize_settings( $input ) {
		$sanitized = array();

		// General settings
		$sanitized['enabled'] = isset( $input['enabled'] ) ? (bool) $input['enabled'] : false;
		$sanitized['guest_message_limit'] = isset( $input['guest_message_limit'] ) ? absint( $input['guest_message_limit'] ) : 5;

		// AI Provider settings
		$sanitized['ai_provider'] = sanitize_text_field( $input['ai_provider'] ?? 'openai' );
		$sanitized['openai_api_key'] = sanitize_text_field( $input['openai_api_key'] ?? '' );
		$sanitized['openai_model'] = sanitize_text_field( $input['openai_model'] ?? 'gpt-3.5-turbo' );
		$sanitized['custom_endpoint_url'] = esc_url_raw( $input['custom_endpoint_url'] ?? '' );
		$sanitized['custom_api_secret'] = sanitize_text_field( $input['custom_api_secret'] ?? '' );
		$sanitized['system_instructions'] = sanitize_textarea_field( $input['system_instructions'] ?? '' );

		// Payment settings
		$sanitized['stripe_publishable_key'] = sanitize_text_field( $input['stripe_publishable_key'] ?? '' );
		$sanitized['stripe_secret_key'] = sanitize_text_field( $input['stripe_secret_key'] ?? '' );
		$sanitized['registration_fee'] = floatval( $input['registration_fee'] ?? 9.99 );
		$sanitized['initial_credits'] = absint( $input['initial_credits'] ?? 1000 );

		// Display settings
		$sanitized['floating_widget_enabled'] = isset( $input['floating_widget_enabled'] ) ? (bool) $input['floating_widget_enabled'] : true;
		$sanitized['widget_position'] = sanitize_text_field( $input['widget_position'] ?? 'bottom-right' );
		$sanitized['chat_title'] = sanitize_text_field( $input['chat_title'] ?? 'Smart Chat' );
		$sanitized['welcome_message'] = sanitize_textarea_field( $input['welcome_message'] ?? 'Hello! How can I help you today?' );

		// Limits settings
		$sanitized['daily_credit_limit'] = absint( $input['daily_credit_limit'] ?? 100 );
		$sanitized['max_tokens_per_request'] = absint( $input['max_tokens_per_request'] ?? 1000 );
		$sanitized['context_window_size'] = absint( $input['context_window_size'] ?? 10 );

		return $sanitized;
	}

	/**
	 * Handle AJAX request to test AI provider
	 *
	 * @return void
	 */
	public function handle_test_ai_provider() {
		// Verify nonce
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'scwp_admin_nonce' ) ) {
			wp_send_json_error( array( 'error' => 'Invalid nonce.' ) );
			return;
		}

		// Check user permissions
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'error' => 'Insufficient permissions.' ) );
			return;
		}

		// Get chat manager instance and test AI provider
		$chat_manager = new Chat_Manager();
		$result = $chat_manager->test_ai_provider();

		// Send response
		if ( $result['success'] ) {
			wp_send_json_success( array(
				'response' => $result['response'],
				'tokens_used' => $result['tokens_used'],
			) );
		} else {
			wp_send_json_error( array(
				'error' => $result['error'],
			) );
		}
	}
}
