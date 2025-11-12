# Smart Chat WP

A powerful WordPress chatbot plugin that integrates with OpenAI or custom GPT endpoints, featuring a credit system, Stripe payments, and conversation context management.

## Features

- **AI Integration**: Support for OpenAI API or custom GPT endpoints
- **Credit System**: Guest message limits and registered user credit management
- **Payment Integration**: Stripe-powered registration fees and credit purchases
- **Conversation Context**: Persistent chat history for registered users
- **Flexible Display**: Floating widget and shortcode embedding options
- **Security**: Comprehensive security measures and rate limiting
- **Scalable**: Built with WordPress best practices and performance in mind

## Installation

1. Upload the plugin files to `/wp-content/plugins/smart-chat-wp/`
2. Activate the plugin through the 'Plugins' screen in WordPress
3. Configure the plugin settings in Settings > Smart Chat WP

## Configuration

### General Settings
- Enable/disable the chat system
- Set guest message limits (default: 5 messages)

### AI Provider Settings
Choose between OpenAI or custom GPT endpoint:

**OpenAI Configuration:**
- API Key
- Model selection (GPT-4, GPT-3.5-turbo, etc.)

**Custom GPT Configuration:**
- Endpoint URL
- API Secret
- Request/response format mapping

### Payment Settings
- Stripe publishable and secret keys
- Registration fee amount
- Initial credits after registration
- Credit purchase packages

### Display Settings
- Enable/disable floating widget
- Widget position (bottom-right, bottom-left, etc.)
- Welcome message customization

### Limits Settings
- Daily credit limit for registered users
- Maximum tokens per request
- Context window size (number of previous messages)

## Usage

### Floating Widget
The chat widget automatically appears on all pages when enabled. Users can:
- Minimize/maximize the widget
- Send messages (limited for guests)
- View their credit status
- Register to continue chatting

### Shortcode
Use the `[smart_chat]` shortcode to embed the chat anywhere:

```
[smart_chat height="400px" width="100%" theme="default" show_header="true"]
```

**Shortcode Attributes:**
- `height`: Widget height (default: 400px)
- `width`: Widget width (default: 100%)
- `theme`: Color theme (default: default)
- `show_header`: Show/hide header (default: true)

## User Experience

### Guest Users
- Limited number of messages (configurable)
- No conversation persistence
- Registration prompt after limit reached

### Registered Users
- Pay one-time registration fee
- Receive initial credits
- Daily credit limits
- Persistent conversation history
- Additional credit purchases

## API Endpoints

The plugin provides REST API endpoints for chat functionality:

- `POST /wp-json/smart-chat/v1/send-message` - Send a message
- `GET /wp-json/smart-chat/v1/conversation/{id}` - Get conversation history
- `GET /wp-json/smart-chat/v1/user-status` - Get user credit status
- `POST /wp-json/smart-chat/v1/create-checkout` - Create Stripe checkout session

## Database Schema

The plugin creates four custom tables:

- `wp_scwp_conversations` - Chat conversations
- `wp_scwp_messages` - Individual messages
- `wp_scwp_user_credits` - User credit management
- `wp_scwp_transactions` - Payment transactions

## Security Features

- Input sanitization and validation
- Nonce verification for all requests
- Rate limiting per user/IP
- SQL injection prevention
- XSS protection
- API key encryption
- Webhook signature verification

## Development

### File Structure
```
smart-chat-wp/
├── smart-chat-wp.php (main plugin file)
├── includes/ (core classes)
├── admin/ (admin interface)
├── frontend/ (widget and shortcode)
├── assets/ (CSS and JavaScript)
└── templates/ (HTML templates)
```

### Hooks and Filters

**Actions:**
- `scwp_daily_credit_reset` - Daily credit reset cron job
- `scwp_after_message_sent` - After message is sent
- `scwp_after_credits_added` - After credits are added

**Filters:**
- `scwp_message_content` - Filter message content
- `scwp_credit_calculation` - Filter credit calculations
- `scwp_widget_settings` - Filter widget settings

## Requirements

- WordPress 5.8 or higher
- PHP 7.4 or higher
- MySQL 5.6 or higher
- SSL certificate (recommended for production)

## Changelog

### Version 1.0.0
- Initial release
- OpenAI and custom GPT integration
- Stripe payment system
- Credit management
- Floating widget and shortcode
- Conversation context
- Security features

## Support

For support and feature requests, please visit the plugin's support forum or contact the developer.

## License

This plugin is licensed under the GPL v2 or later.

## Credits

Developed by Hayan Mamoun for Exedotcom.
