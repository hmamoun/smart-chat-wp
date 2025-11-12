/**
 * Smart Chat WP Widget JavaScript
 */

(function($) {
    'use strict';

    class SmartChatWidget {
        constructor() {
            this.config = window.scwp_config || {};
            this.isMinimized = true; // Widget starts collapsed
            this.isTyping = false;
            this.conversationId = null;
            this.messageCount = 0;
            this.conversationHistory = []; // Store all messages for context
            
            this.init();
        }

        init() {
            if (!this.config.widget_enabled) {
                return;
            }

            this.bindEvents();
            this.loadUserStatus();
            this.autoResizeTextarea();
        }

        bindEvents() {
            // Toggle widget
            $(document).on('click', '#scwp-toggle', () => {
                this.toggleWidget();
            });

            // Send message
            $(document).on('click', '#scwp-send-button', () => {
                this.sendMessage();
            });
            
            // Shortcode send buttons
            $(document).on('click', '.scwp-send-button', (e) => {
                const $button = $(e.currentTarget);
                const $container = $button.closest('.scwp-shortcode-container');
                if ($container.length) {
                    this.sendShortcodeMessage($container);
                }
            });

            // Enter key to send message
            $(document).on('keydown', '#scwp-message-input', (e) => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    this.sendMessage();
                }
            });
            
            // Enter key for shortcode containers
            $(document).on('keydown', '.scwp-shortcode-container .scwp-message-input', (e) => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    const $container = $(e.currentTarget).closest('.scwp-shortcode-container');
                    this.sendShortcodeMessage($container);
                }
            });

            // Auto-resize textarea
            $(document).on('input', '#scwp-message-input', () => {
                this.autoResizeTextarea();
                this.updateSendButton();
            });
            
            // Auto-resize for shortcode textareas
            $(document).on('input', '.scwp-shortcode-container .scwp-message-input', (e) => {
                this.autoResizeShortcodeTextarea($(e.currentTarget));
                this.updateShortcodeSendButton($(e.currentTarget).closest('.scwp-shortcode-container'));
            });

            // Register link
            $(document).on('click', '#scwp-register-link', (e) => {
                e.preventDefault();
                this.handleRegistration();
            });
            
            // Expand/collapse shortcode container
            $(document).on('click', '.scwp-expand-button', (e) => {
                e.preventDefault();
                this.toggleFullscreen($(e.currentTarget));
            });
            
            // ESC key to exit fullscreen
            $(document).on('keydown', (e) => {
                if (e.key === 'Escape') {
                    $('.scwp-shortcode-container.scwp-fullscreen').each((i, el) => {
                        this.exitFullscreen($(el));
                    });
                }
            });
        }

        toggleWidget() {
            const $body = $('#scwp-body');
            const $widget = $('#scwp-chat-widget');
            const $toggleIcon = $('.scwp-toggle-icon');

            this.isMinimized = !this.isMinimized;

            if (this.isMinimized) {
                $body.slideUp(300);
                $widget.addClass('minimized');
                $toggleIcon.text('+');
            } else {
                $body.slideDown(300);
                $widget.removeClass('minimized');
                $toggleIcon.text('−');
            }
        }

        async loadUserStatus() {
            try {
                const response = await this.makeRequest('GET', 'user-status');
                
                if (response && response.success) {
                    this.updateUserStatus(response.data);
                } else {
                    console.warn('Failed to load user status:', response);
                }
            } catch (error) {
                console.error('Failed to load user status:', error);
                // Set default status for guests
                this.updateUserStatus({
                    is_guest: true,
                    messages_remaining: 5,
                    messages_limit: 5,
                    credits_remaining: 0,
                    daily_remaining: 0
                });
            }
        }

        updateUserStatus(status) {
            const $status = $('#scwp-status');
            const $limitNotice = $('#scwp-limit-notice');

            if (status.is_guest) {
                if (status.messages_remaining > 0) {
                    $status.text(`${status.messages_remaining}/${status.messages_limit} messages`);
                } else {
                    $status.text('Limit reached');
                    $limitNotice.show();
                }
            } else if (status.is_registered) {
                if (status.credits_remaining > 0 && status.daily_remaining > 0) {
                    $status.text(`${status.credits_remaining} credits`);
                } else {
                    $status.text('No credits');
                    $limitNotice.show();
                }
            }
        }

        updateShortcodeUserStatus($container, status) {
            const $status = $container.find('.scwp-status');
            const $limitNotice = $container.find('.scwp-limit-notice');

            if (status.is_guest) {
                if (status.messages_remaining > 0) {
                    $status.text(`${status.messages_remaining}/${status.messages_limit} messages`);
                } else {
                    $status.text('Limit reached');
                    $limitNotice.show();
                }
            } else if (status.is_registered) {
                if (status.credits_remaining > 0 && status.daily_remaining > 0) {
                    $status.text(`${status.credits_remaining} credits`);
                } else {
                    $status.text('No credits');
                    $limitNotice.show();
                }
            }
        }

        async sendMessage() {
            const $input = $('#scwp-message-input');
            const message = $input.val().trim();

            if (!message || this.isTyping) {
                return;
            }

            // Add user message to chat and history
            this.addMessage('user', message);
            this.conversationHistory.push({
                role: 'user',
                content: message
            });
            
            $input.val('');
            this.autoResizeTextarea();
            this.updateSendButton();

            // Show typing indicator
            this.showTyping();

            try {
                const response = await this.makeRequest('POST', 'send-message', {
                    message: message,
                    conversation_id: this.conversationId,
                    conversation_history: this.conversationHistory
                });

                if (response && response.success) {
                    this.conversationId = response.data.conversation_id;
                    const assistantResponse = response.data.response;
                    
                    // Add assistant response to chat and history
                    this.addMessage('assistant', assistantResponse);
                    this.conversationHistory.push({
                        role: 'assistant',
                        content: assistantResponse
                    });
                    
                    this.updateUserStatus(response.data.credit_status);
                } else {
                    const errorMessage = (response && response.message) ? response.message : 'Sorry, I encountered an error. Please try again.';
                    this.addMessage('assistant', errorMessage);
                    this.conversationHistory.push({
                        role: 'assistant',
                        content: errorMessage
                    });
                }
            } catch (error) {
                console.error('Failed to send message:', error);
                const errorMessage = error.message || 'Sorry, I encountered an error. Please try again.';
                this.addMessage('assistant', errorMessage);
                this.conversationHistory.push({
                    role: 'assistant',
                    content: errorMessage
                });
            } finally {
                this.hideTyping();
            }
        }

        addMessage(role, content) {
            const $messages = $('#scwp-messages');
            const $message = $(`
                <div class="scwp-message scwp-message-${role}">
                    <div class="scwp-message-content">${this.escapeHtml(content)}</div>
                </div>
            `);

            $messages.append($message);
            this.scrollToBottom();

            if (role === 'user') {
                this.messageCount++;
            }
        }

        showTyping() {
            this.isTyping = true;
            $('#scwp-typing').show();
            this.scrollToBottom();
        }

        hideTyping() {
            this.isTyping = false;
            $('#scwp-typing').hide();
        }

        scrollToBottom() {
            const $messages = $('#scwp-messages');
            $messages.scrollTop($messages[0].scrollHeight);
        }

        updateSendButton() {
            const $input = $('#scwp-message-input');
            const $button = $('#scwp-send-button');
            const hasText = $input.val().trim().length > 0;

            $button.prop('disabled', !hasText || this.isTyping);
        }

        autoResizeTextarea() {
            const $input = $('#scwp-message-input');
            if ($input.length === 0) return;
            
            $input.css('height', 'auto');
            const scrollHeight = $input[0].scrollHeight;
            const minHeight = 40; // Match CSS min-height
            const maxHeight = 100; // Match CSS max-height
            const newHeight = Math.max(minHeight, Math.min(scrollHeight, maxHeight));
            $input.css('height', newHeight + 'px');
        }

        async handleRegistration() {
            // Redirect to WordPress registration page
            // After registration, users will be automatically logged in and can purchase credits
            const registrationUrl = this.config.registration_url || '/wp-login.php?action=register';
            window.location.href = registrationUrl;
        }

        async makeRequest(method, endpoint, data = null) {
            const url = this.config.ajax_url + endpoint;
            const options = {
                method: method,
                headers: {
                    'Content-Type': 'application/json'
                }
            };

            if (data) {
                options.body = JSON.stringify(data);
            }

            try {
                const response = await fetch(url, options);
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }

                const result = await response.json();
                
                // Handle WordPress REST API error responses
                if (result.code && result.code !== 'success') {
                    throw new Error(result.message || 'API request failed');
                }
                
                return result;
            } catch (error) {
                console.error('Request failed:', error);
                throw error;
            }
        }

        escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        toggleFullscreen($button) {
            const containerId = $button.data('container');
            const $container = $('#' + containerId);
            
            if ($container.hasClass('scwp-fullscreen')) {
                this.exitFullscreen($container);
            } else {
                this.enterFullscreen($container);
            }
        }
        
        enterFullscreen($container) {
            $container.addClass('scwp-fullscreen');
            $container.find('.scwp-expand-button').attr('title', 'Exit fullscreen');
            
            // Update icon to show exit fullscreen
            $container.find('.scwp-expand-icon').text('⛶');
            
            // Disable body scroll
            $('body').css('overflow', 'hidden');
            
            // Scroll messages to bottom
            const $messages = $container.find('.scwp-messages');
            $messages.scrollTop($messages[0].scrollHeight);
        }
        
        exitFullscreen($container) {
            $container.removeClass('scwp-fullscreen');
            $container.find('.scwp-expand-button').attr('title', 'Expand to fullscreen');
            
            // Restore icon
            $container.find('.scwp-expand-icon').text('⛶');
            
            // Enable body scroll
            $('body').css('overflow', '');
        }
        
        async sendShortcodeMessage($container) {
            const $input = $container.find('.scwp-message-input');
            const message = $input.val().trim();
            
            if (!message || this.isTyping) {
                return;
            }
            
            // Add user message to chat and history
            this.addShortcodeMessage($container, 'user', message);
            this.conversationHistory.push({
                role: 'user',
                content: message
            });
            
            $input.val('');
            this.autoResizeShortcodeTextarea($input);
            this.updateShortcodeSendButton($container);
            
            // Show typing indicator
            this.showShortcodeTyping($container);
            
            try {
                const response = await this.makeRequest('POST', 'send-message', {
                    message: message,
                    conversation_id: this.conversationId,
                    conversation_history: this.conversationHistory
                });

                if (response && response.success) {
                    this.conversationId = response.data.conversation_id;
                    const assistantResponse = response.data.response;
                    
                    // Add assistant response to chat and history
                    this.addShortcodeMessage($container, 'assistant', assistantResponse);
                    this.conversationHistory.push({
                        role: 'assistant',
                        content: assistantResponse
                    });
                    
                    this.updateShortcodeUserStatus($container, response.data.credit_status);
                } else {
                    const errorMessage = (response && response.message) ? response.message : 'Sorry, I encountered an error. Please try again.';
                    this.addShortcodeMessage($container, 'assistant', errorMessage);
                    this.conversationHistory.push({
                        role: 'assistant',
                        content: errorMessage
                    });
                }
            } catch (error) {
                console.error('Failed to send message:', error);
                const errorMessage = error.message || 'Sorry, I encountered an error. Please try again.';
                this.addShortcodeMessage($container, 'assistant', errorMessage);
                this.conversationHistory.push({
                    role: 'assistant',
                    content: errorMessage
                });
            } finally {
                this.hideShortcodeTyping($container);
            }
        }
        
        addShortcodeMessage($container, role, content) {
            const $messages = $container.find('.scwp-messages');
            const $message = $(`
                <div class="scwp-message scwp-message-${role}">
                    <div class="scwp-message-content">${this.escapeHtml(content)}</div>
                </div>
            `);
            
            $messages.append($message);
            $messages.scrollTop($messages[0].scrollHeight);
        }
        
        showShortcodeTyping($container) {
            this.isTyping = true;
            $container.find('.scwp-typing').show();
            const $messages = $container.find('.scwp-messages');
            $messages.scrollTop($messages[0].scrollHeight);
        }
        
        hideShortcodeTyping($container) {
            this.isTyping = false;
            $container.find('.scwp-typing').hide();
        }
        
        updateShortcodeSendButton($container) {
            const $input = $container.find('.scwp-message-input');
            const $button = $container.find('.scwp-send-button');
            const hasText = $input.val().trim().length > 0;
            
            $button.prop('disabled', !hasText || this.isTyping);
        }
        
        autoResizeShortcodeTextarea($input) {
            if (!$input || $input.length === 0) return;
            
            $input.css('height', 'auto');
            const scrollHeight = $input[0].scrollHeight;
            const minHeight = 40; // Match CSS min-height
            const maxHeight = 100; // Match CSS max-height
            const newHeight = Math.max(minHeight, Math.min(scrollHeight, maxHeight));
            $input.css('height', newHeight + 'px');
        }
    }

    // Initialize widget when DOM is ready
    $(document).ready(function() {
        new SmartChatWidget();
    });

})(jQuery);
