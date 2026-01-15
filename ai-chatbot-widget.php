<?php
/**
 * Plugin Name: AI Chatbot Widget
 * Description: A practice AI chatbot plugin powered by OpenRouter AI
 * Version: 1.0.0
 * Author: Mubbashir Hassan
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('AI_CHATBOT_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('AI_CHATBOT_PLUGIN_URL', plugin_dir_url(__FILE__));
define('AI_CHATBOT_VERSION', '1.0.0');

// Node.js backend URL (change this to your actual server)
define('AI_CHATBOT_BACKEND_URL', 'http://localhost:3000');

class AI_Chatbot_Plugin
{

    public function __construct()
    {
        // Enqueue scripts and styles
        add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);

        // Display chatbot HTML
        add_action('wp_footer', [$this, 'render_chatbot']);

        // Handle AJAX messages
        add_action('wp_ajax_send_message', [$this, 'handle_ajax_message']);
        add_action('wp_ajax_nopriv_send_message', [$this, 'handle_ajax_message']);

        // Plugin activation
        register_activation_hook(__FILE__, [$this, 'on_plugin_activation']);
    }

    /**
     * Enqueue CSS and JavaScript files
     */
    public function enqueue_assets()
    {
        // Enqueue CSS
        wp_enqueue_style(
            'ai-chatbot-style',
            AI_CHATBOT_PLUGIN_URL . 'assets/css/main.css',
            [],
            AI_CHATBOT_VERSION
        );

        // Enqueue JavaScript
        wp_enqueue_script(
            'ai-chatbot-script',
            AI_CHATBOT_PLUGIN_URL . 'assets/js/chatbot.js',
            ['jquery'],
            AI_CHATBOT_VERSION,
            true
        );

        // Pass data to JavaScript
        wp_localize_script('ai-chatbot-script', 'aiChatbotConfig', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ai_chatbot_nonce'),
            'backendUrl' => AI_CHATBOT_BACKEND_URL,
            'pluginUrl' => AI_CHATBOT_PLUGIN_URL
        ]);
    }

    /**
     * Render chatbot HTML from template
     */
    public function render_chatbot()
    {
        // Include the chatbot HTML template
        include AI_CHATBOT_PLUGIN_DIR . 'templates/chatbot.html';
    }

    /**
     * Handle AJAX message submission
     */
    public function handle_ajax_message()
    {
        // Verify nonce for security
        check_ajax_referer('ai_chatbot_nonce', 'nonce');

        // Get and sanitize message
        $user_message = isset($_POST['message']) ? sanitize_text_field($_POST['message']) : '';

        if (empty($user_message)) {
            wp_send_json_error(['message' => 'Message cannot be empty']);
        }

        // Send message to Node.js backend
        $response = $this->send_to_backend($user_message);

        if ($response === false) {
            wp_send_json_error(['message' => 'Failed to get response from backend']);
        }

        wp_send_json_success(['response' => $response]);
    }

    /**
     * Send message to Node.js backend
     */
    private function send_to_backend($message)
    {
        $url = AI_CHATBOT_BACKEND_URL . '/api/chat';

        $args = [
            'method' => 'POST',
            'headers' => [
                'Content-Type' => 'application/json',
            ],
            'body' => json_encode([
                'message' => $message,
            ]),
            'timeout' => 30,
        ];

        $response = wp_remote_post($url, $args);

        // Check for errors
        if (is_wp_error($response)) {
            error_log('AI Chatbot Backend Error: ' . $response->get_error_message());
            return false;
        }

        // Get response body
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        return isset($data['response']) ? $data['response'] : false;
    }

    /**
     * Plugin activation hook
     */
    public function on_plugin_activation()
    {
        // Activation logic can go here
        error_log('AI Chatbot Plugin Activated');
    }
}

// Initialize the plugin
new AI_Chatbot_Plugin();