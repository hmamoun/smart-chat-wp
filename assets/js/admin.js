/**
 * Smart Chat WP Admin JavaScript
 */

(function($) {
    'use strict';

    class SmartChatAdmin {
        constructor() {
            this.config = window.scwp_admin || {};
            this.init();
        }

        init() {
            this.bindEvents();
            this.initTabs();
            this.initAIProviderToggle();
            this.initShortcodeBuilder();
        }

        bindEvents() {
            // Test AI provider
            $(document).on('click', '#test-ai-provider', () => {
                this.testAIProvider();
            });

            // Add credit package
            $(document).on('click', '.scwp-add-package', () => {
                this.addCreditPackage();
            });

            // Remove credit package
            $(document).on('click', '.scwp-remove-package', (e) => {
                e.preventDefault();
                $(e.target).closest('.scwp-credit-package').remove();
            });

            // AI provider toggle
            $(document).on('change', 'input[name="scwp_settings[ai_provider]"]', () => {
                this.toggleAIProviderSettings();
            });

            // Shortcode builder events
            $(document).on('input change', '#sc-width, #sc-height, #sc-theme, #sc-show-header', () => {
                this.updateShortcode();
            });

            $(document).on('click', '#copy-shortcode', () => {
                this.copyShortcode();
            });
        }

        initTabs() {
            // Simple tab functionality if needed
            $('.scwp-tab').on('click', function(e) {
                e.preventDefault();
                const target = $(this).data('target');
                
                $('.scwp-tab').removeClass('active');
                $('.scwp-tab-content').removeClass('active');
                
                $(this).addClass('active');
                $(target).addClass('active');
            });
        }

        initAIProviderToggle() {
            this.toggleAIProviderSettings();
        }

        toggleAIProviderSettings() {
            const provider = $('input[name="scwp_settings[ai_provider]"]:checked').val();
            
            if (provider === 'openai') {
                $('#openai-settings').show();
                $('#custom-settings').hide();
            } else if (provider === 'custom') {
                $('#openai-settings').hide();
                $('#custom-settings').show();
            }
        }

        async testAIProvider() {
            const $button = $('#test-ai-provider');
            const $result = $('#test-result');
            
            $button.prop('disabled', true).text('Testing...');
            $result.removeClass('success error').addClass('loading').show().html('Testing AI provider connection...');

            try {
                const response = await fetch(this.config.ajax_url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: new URLSearchParams({
                        action: 'scwp_test_ai_provider',
                        nonce: this.config.nonce
                    })
                });

                const data = await response.json();

                if (data.success) {
                    $result.removeClass('loading error').addClass('success').html(`
                        <strong>Connection successful!</strong><br>
                        Response: ${data.data.response}<br>
                        Tokens used: ${data.data.tokens_used}
                    `);
                } else {
                    $result.removeClass('loading success').addClass('error').html(`
                        <strong>Connection failed:</strong><br>
                        ${data.data.error}
                    `);
                }
            } catch (error) {
                $result.removeClass('loading success').addClass('error').html(`
                    <strong>Connection failed:</strong><br>
                    ${error.message}
                `);
            } finally {
                $button.prop('disabled', false).text('Test AI Connection');
            }
        }

        addCreditPackage() {
            const $container = $('.scwp-credit-packages');
            const index = $container.find('.scwp-credit-package').length;
            
            const $package = $(`
                <div class="scwp-credit-package">
                    <input type="number" name="scwp_settings[credit_packages][${index}][credits]" placeholder="Credits" min="1" required>
                    <span>$</span>
                    <input type="number" name="scwp_settings[credit_packages][${index}][price]" placeholder="Price" step="0.01" min="0" required>
                    <button type="button" class="scwp-remove-package">Remove</button>
                </div>
            `);
            
            $container.append($package);
        }

        initShortcodeBuilder() {
            // Initialize shortcode on page load
            if ($('#sc-width').length) {
                this.updateShortcode();
            }
        }

        updateShortcode() {
            const width = $('#sc-width').val() || '100%';
            const height = $('#sc-height').val() || '400px';
            const theme = $('#sc-theme').val() || 'default';
            const showHeader = $('#sc-show-header').is(':checked');

            let shortcode = '[smart_chat';
            const params = [];

            // Only add parameters if they differ from defaults
            if (width !== '100%') {
                params.push(`width="${width}"`);
            }
            if (height !== '400px') {
                params.push(`height="${height}"`);
            }
            if (theme !== 'default') {
                params.push(`theme="${theme}"`);
            }
            if (!showHeader) {
                params.push('show_header="false"');
            }

            if (params.length > 0) {
                shortcode += ' ' + params.join(' ');
            }

            shortcode += ']';

            $('#shortcode-output').text(shortcode);
        }

        async copyShortcode() {
            const shortcode = $('#shortcode-output').text();
            const $button = $('#copy-shortcode');
            const $success = $('#copy-success');

            try {
                // Modern clipboard API
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    await navigator.clipboard.writeText(shortcode);
                } else {
                    // Fallback for older browsers
                    const $temp = $('<textarea>');
                    $('body').append($temp);
                    $temp.val(shortcode).select();
                    document.execCommand('copy');
                    $temp.remove();
                }

                // Show success message
                $success.fadeIn();
                $button.text('Copied!');

                // Reset after 3 seconds
                setTimeout(() => {
                    $success.fadeOut();
                    $button.html('<span class="dashicons dashicons-clipboard"></span> Copy to Clipboard');
                }, 3000);

            } catch (error) {
                console.error('Failed to copy shortcode:', error);
                alert('Failed to copy shortcode. Please copy manually.');
            }
        }

        // Utility methods
        showNotice(message, type = 'info') {
            const $notice = $(`
                <div class="notice notice-${type} is-dismissible">
                    <p>${message}</p>
                    <button type="button" class="notice-dismiss">
                        <span class="screen-reader-text">Dismiss this notice.</span>
                    </button>
                </div>
            `);
            
            $('.wrap h1').after($notice);
            
            // Auto-dismiss after 5 seconds
            setTimeout(() => {
                $notice.fadeOut();
            }, 5000);
        }
    }

    // Initialize admin when DOM is ready
    $(document).ready(function() {
        new SmartChatAdmin();
    });

    // AJAX handler for testing AI provider
    $(document).on('wp_ajax_scwp_test_ai_provider', function() {
        // This would be handled by WordPress AJAX
        // The actual implementation would be in PHP
    });

})(jQuery);
