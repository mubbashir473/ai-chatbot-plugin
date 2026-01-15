/**
 * AI Chatbot Widget - JavaScript Logic
 * Location: wp-content/plugins/ai-chatbot-widget/assets/js/chatbot.js
 */

document.addEventListener("DOMContentLoaded", function () {
    // DOM Elements
    const chatbotBubble = document.getElementById("chatbot_bubble");
    const chatbotIcon = document.getElementById("chatbot_icon");
    const chatSplash = document.getElementById("chatbot_splash_intro");
    const splashCloseBtn = document.getElementById("chatbot_intro_close_btn");
    const splashCTA = document.getElementById("chatbot_splash_cta");
    const chatRoom = document.getElementById("ai_chatroom");
    const chatRoomCloseBtn = document.getElementById("chatbot_close_btn");
    const chatForm = document.getElementById("chatbot_chat_form");
    const chatInput = chatForm.querySelector("input[name='chatbot_msg_input']");
    const chatHistoryPanel = document.getElementById("chatbot_chat_history_panel");
    const typingIndicator = document.getElementById("chatbot_typing");
    const chatScroll = document.getElementById("chatbot_chatbox");

    /**
     * Show splash screen
     */
    function showSplash() {
        chatSplash.classList.add("active");
    }

    /**
     * Hide splash screen
     */
    function hideSplash() {
        chatSplash.classList.remove("active");
    }

    /**
     * Show chat room
     */
    function showChatRoom() {
        chatRoom.classList.add("active");
        hideSplash();
        chatInput.focus();
    }

    /**
     * Hide chat room
     */
    function hideChatRoom() {
        chatRoom.classList.remove("active");
    }

    /**
     * Scroll chat to bottom
     */
    function scrollToBottom() {
        chatScroll.scrollTop = chatScroll.scrollHeight;
    }

    /**
     * Display message in chat
     */
    function displayMessage(message, sender) {
        if (sender === 'user') {
            // User message
            const messageDiv = document.createElement('div');
            messageDiv.className = 'text-msg-wrapper';
            messageDiv.innerHTML = `
                <div class="send-content">
                    <p>${escapeHtml(message)}</p>
                </div>
                <span>${new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}</span>
            `;
            chatHistoryPanel.appendChild(messageDiv);
        } else if (sender === 'bot') {
            // Bot message
            const messageDiv = document.createElement('div');
            messageDiv.className = 'send-msg-wrapper received';
            messageDiv.innerHTML = `
                <i>
                    <img src="${getPluginUrl()}assets/images/chat-vector.svg" alt="">
                </i>
                <div class="send-content">
                    <p>${escapeHtml(message)}</p>
                </div>
                <span>${new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}</span>
            `;
            chatHistoryPanel.appendChild(messageDiv);
        }

        scrollToBottom();
    }

    /**
     * Show typing indicator
     */
    function showTyping() {
        typingIndicator.style.display = 'flex';
        scrollToBottom();
    }

    /**
     * Hide typing indicator
     */
    function hideTyping() {
        typingIndicator.style.display = 'none';
    }

    /**
     * Escape HTML to prevent XSS
     */
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    /**
     * Get plugin URL from localized data
     */
    function getPluginUrl() {
        return aiChatbotConfig.pluginUrl || '';
    }

    /**
     * Handle form submission
     */
    function handleSubmit(event) {
        event.preventDefault();
        const message = chatInput.value.trim();

        if (message === "") {
            return;
        }

        // Display user message
        displayMessage(message, 'user');
        chatInput.value = "";

        // Show typing indicator
        showTyping();

        // Send message via AJAX
        jQuery.ajax({
            url: aiChatbotConfig.ajaxUrl,
            type: 'POST',
            data: {
                action: 'send_message',
                message: message,
                nonce: aiChatbotConfig.nonce
            },
            success: function (response) {
                hideTyping();

                if (response.success) {
                    // Display bot response
                    displayMessage(response.data.response, 'bot');
                } else {
                    // Error message
                    displayMessage('Sorry, I encountered an error. Please try again.', 'bot');
                    console.error('AJAX Error:', response.data);
                }
            },
            error: function (xhr, status, error) {
                hideTyping();
                displayMessage('Connection error. Please check if the backend server is running.', 'bot');
                console.error('AJAX Error:', error);
            }
        });
    }

    /**
     * Event Listeners
     */

    // Open chat on bubble or icon click
    chatbotBubble.addEventListener("click", showSplash);
    chatbotIcon.addEventListener("click", showSplash);

    // Close splash screen
    splashCloseBtn.addEventListener("click", hideSplash);

    // Open chat room from splash
    splashCTA.addEventListener("click", function (e) {
        e.preventDefault();
        showChatRoom();
    });

    // Close chat room
    chatRoomCloseBtn.addEventListener("click", hideChatRoom);

    // Handle message submission
    chatForm.addEventListener("submit", handleSubmit);

    // Optional: Allow closing chat by clicking outside
    document.addEventListener("click", function (event) {
        // This is optional - you can remove if not needed
    });
});