<?php
require_once 'admin/config/dbcon.php';

// Initialize session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get user ID if logged in
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
?>

<style>
.chatbot-container {
    position: fixed;
    left: 20px;
    bottom: 20px;
    z-index: 1000;
    cursor: pointer;
    transition: all 0.3s ease;
    background: rgba(2, 2, 2, 0.95);
    padding: 10px;
    border-radius: 50%;
    box-shadow: 0 4px 20px rgba(255, 0, 0, 0.15);
    border: 2px solid #c51e1eff;
}

.chatbot-container:hover {
    transform: scale(1.1);
    box-shadow: 0 6px 25px rgba(209, 9, 9, 0.2);
    background: white;
}

.chatbot-image {
    height: 60px;
    width: auto;
    display: block;
}

.chat-window {
    position: fixed;
    left: 20px;
    bottom: 120px;
    width: 350px;
    background: white;
    border-radius: 10px;
    box-shadow: 0 0 20px rgba(0,0,0,0.2);
    display: none;
    z-index: 999;
}

.chat-header {
    background-color: #6B0000;
    color: white;
    padding: 15px;
    border-radius: 10px 10px 0 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.chat-header h5 {
    margin: 0;
}

.chat-body {
    height: 350px;
    overflow-y: auto;
    padding: 15px;
}

.chat-footer {
    padding: 15px;
    border-top: 1px solid #eee;
}

.chat-message {
    margin-bottom: 15px;
    padding: 10px;
    border-radius: 10px;
    max-width: 80%;
}

.bot-message {
    background-color: #f0f0f0;
    margin-right: auto;
}

.user-message {
    background-color: #6B0000;
    color: white;
    margin-left: auto;
}

#chatMessages {
    display: flex;
    flex-direction: column;
}

#userMessage:focus {
    box-shadow: none;
    border-color: #6B0000;
}

.close-chat {
    background: none;
    border: none;
    color: white;
    cursor: pointer;
    padding: 0;
    font-size: 1.5rem;
    line-height: 1;
}

@media (max-width: 768px) {
    .chatbot-container {
        left: 10px;
        bottom: 10px;
    }

    .chatbot-image {
        height: 60px;
    }

    .chat-window {
        width: 300px;
        left: 10px;
        bottom: 80px;
    }
}
</style>

<div class="chatbot-container">
    <img src="<?php echo isset($basePath) ? $basePath : ''; ?>IMG2/bot.png" alt="Chatbot" class="chatbot-image">
</div>

<div class="chat-window" id="chatWindow">
    <div class="chat-header">
        <h5>Chat with WEBTEK BOT</h5>
        <button type="button" class="close-chat" id="closeChat">&times;</button>
    </div>
    <div class="chat-body" id="chatMessages">
        <div class="chat-message bot-message">
            Hello! Want to chat with us?
        </div>
    </div>
    <div class="chat-footer">
        <div class="input-group">
            <input type="text" class="form-control" id="userMessage" placeholder="Type your message...">
            <button class="btn btn-primary" type="button" id="sendMessage" style="background-color: #6B0000; border-color: #6B0000;">
                <i class="fas fa-paper-plane"></i>
            </button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const chatbotContainer = document.querySelector('.chatbot-container');
    const chatWindow = document.getElementById('chatWindow');
    const closeChat = document.getElementById('closeChat');
    const messageInput = document.getElementById('userMessage');
    const sendButton = document.getElementById('sendMessage');
    const chatMessages = document.getElementById('chatMessages');

    // Toggle chat window when clicking chatbot icon
    chatbotContainer.addEventListener('click', function() {
        chatWindow.style.display = chatWindow.style.display === 'none' ? 'block' : 'none';
        if (chatWindow.style.display === 'block') {
            messageInput.focus();
        }
    });

    // Close chat window
    closeChat.addEventListener('click', function() {
        chatWindow.style.display = 'none';
    });

    // Send message function
    function sendMessage() {
        const message = messageInput.value.trim();
        if (!message) return;

        // Add user message to chat
        const userMessageDiv = document.createElement('div');
        userMessageDiv.className = 'chat-message user-message';
        userMessageDiv.textContent = message;
        chatMessages.appendChild(userMessageDiv);

        // Clear input
        messageInput.value = '';

        // Scroll to bottom
        chatMessages.scrollTop = chatMessages.scrollHeight;

        // Send to server
        fetch('ajax/chatbot_process.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'message=' + encodeURIComponent(message) + '&user_id=' + <?php echo $user_id ? $user_id : 'null'; ?>
        })
        .then(response => response.json())
        .then(data => {
            // Add bot response
            const botMessageDiv = document.createElement('div');
            botMessageDiv.className = 'chat-message bot-message';
            botMessageDiv.textContent = data.response || data.error || "I'm sorry, I couldn't process that request.";
            chatMessages.appendChild(botMessageDiv);

            // Record chat history
            fetch('ajax/record_chat.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'question=' + encodeURIComponent(message) + 
                      '&response=' + encodeURIComponent(botMessageDiv.textContent) + 
                      '&user_id=' + <?php echo $user_id ? $user_id : 'null'; ?>
            });

            // Scroll to bottom
            chatMessages.scrollTop = chatMessages.scrollHeight;
        })
        .catch(error => {
            console.error('Error:', error);
            // Add error message
            const errorMessageDiv = document.createElement('div');
            errorMessageDiv.className = 'chat-message bot-message';
            errorMessageDiv.textContent = "Sorry, there was an error processing your message.";
            chatMessages.appendChild(errorMessageDiv);
        });
    }

    // Send message on button click
    sendButton.addEventListener('click', sendMessage);

    // Send message on Enter key
    messageInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            sendMessage();
        }
    });

    // Click outside to close
    document.addEventListener('click', function(e) {
        if (!chatWindow.contains(e.target) && !chatbotContainer.contains(e.target)) {
            chatWindow.style.display = 'none';
        }
    });
});
</script>
 