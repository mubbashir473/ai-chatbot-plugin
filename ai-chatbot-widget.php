<?php
/**
 * Plugin Name: AI Chatbot Widget
 * Description: A practice AI chatbot plugin powered by OpenRouter AI
 * Version: 2.0.0
 * Author: Mubbashir Hassan
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('AI_CHATBOT_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('AI_CHATBOT_PLUGIN_URL', plugin_dir_url(__FILE__));
define('AI_CHATBOT_VERSION', '2.0.0');

// Node.js backend URL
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

        // Handle loading chat history
        add_action('wp_ajax_load_chat_history', [$this, 'handle_load_chat_history']);
        add_action('wp_ajax_nopriv_load_chat_history', [$this, 'handle_load_chat_history']);

        // Handle clearing chat history
        add_action('wp_ajax_clear_chat_history', [$this, 'handle_clear_chat_history']);
        add_action('wp_ajax_nopriv_clear_chat_history', [$this, 'handle_clear_chat_history']);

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

        // Get user ID (for logged-in users or guests)
        $user_id = $this->get_user_identifier();

        // Send message to Node.js backend
        $response = $this->send_to_backend($user_message);

        if ($response === false) {
            wp_send_json_error(['message' => 'Failed to get response from backend']);
        }

        // Save chat message and response to database
        $this->save_chat_message($user_id, $user_message, $response);

        wp_send_json_success(['response' => $response]);
    }

    /**
     * Load chat history
     */
    public function handle_load_chat_history()
    {
        check_ajax_referer('ai_chatbot_nonce', 'nonce');

        $user_id = $this->get_user_identifier();

        // Get all chats for this user
        $chats = get_option('ai_chatbot_chats_' . $user_id, []);

        wp_send_json_success(['chats' => $chats]);
    }

    /**
     * Clear chat history
     */
    public function handle_clear_chat_history()
    {
        check_ajax_referer('ai_chatbot_nonce', 'nonce');

        $user_id = $this->get_user_identifier();

        // Delete chats from database
        delete_option('ai_chatbot_chats_' . $user_id);

        wp_send_json_success(['message' => 'Chat history cleared']);
    }

    /**
     * Get user identifier (for logged-in or guest users)
     */
    private function get_user_identifier()
    {
        $user_id = get_current_user_id();

        // For logged-in users
        if ($user_id) {
            error_log('AI Chatbot User id: ' . $user_id);
            return $user_id;
        }

        // For guest users, use IP address
        $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field($_SERVER['REMOTE_ADDR']) : 'unknown';
        error_log('AI Chatbot guest IP: ' . $ip);

        return 'guest_' . $ip;
    }
    /**
     * Save chat message to WordPress database
     */
    private function save_chat_message($user_id, $user_message, $bot_response)
    {
        // Get existing chats
        $chats = get_option('ai_chatbot_chats_' . $user_id, []);

        // Add user message
        $chats[] = [
            'id' => uniqid('msg_'),
            'message' => $user_message,
            'type' => 'user',
            'timestamp' => current_time('mysql')
        ];

        // Add bot response
        $chats[] = [
            'id' => uniqid('msg_'),
            'message' => $bot_response,
            'type' => 'bot',
            'timestamp' => current_time('mysql')
        ];

        // Save all chats to database
        update_option('ai_chatbot_chats_' . $user_id, $chats);

        return true;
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
        // Activation logic
        error_log('AI Chatbot Plugin Activated - Version 2.0.0');
    }
}

// Initialize the plugin
new AI_Chatbot_Plugin();