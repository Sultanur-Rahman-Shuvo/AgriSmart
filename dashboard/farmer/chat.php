<?php
require "../../includes/config.php";
require "../../includes/auth.php";
require_once "../../includes/functions.php";
require_role('farmer');

render_header('Chat with Experts', [
    ['label'=>'Dashboard','href'=>$basePath.'/dashboard/farmer/'],
    ['label'=>'Issues','href'=>$basePath.'/dashboard/farmer/issues.php'],
    ['label'=>'Profile','href'=>$basePath.'/dashboard/farmer/profile.php']
]);
?>

<style>
    * { box-sizing: border-box; }
    
    .chat-container { 
        display: grid; 
        grid-template-columns: 280px 1fr; 
        gap: 16px; 
        height: 650px;
        background: white;
    }
    
    .chat-list { 
        border: 1px solid #d7e3dc; 
        border-radius: 8px; 
        overflow-y: auto;
        background: #fafbfa;
    }
    
    .chat-list-header {
        padding: 14px;
        border-bottom: 1px solid #d7e3dc;
        font-weight: 600;
        color: #1a3a2e;
        background: #f5f9f7;
    }
    
    .chat-item { 
        padding: 12px 14px;
        border-bottom: 1px solid #e8f4ef; 
        cursor: pointer; 
        transition: all 0.2s;
        position: relative;
    }
    
    .chat-item:hover { 
        background: #e8f4ef; 
    }
    
    .chat-item.active { 
        background: #d4edda;
        border-left: 4px solid #3f7c4a;
        padding-left: 10px;
    }
    
    .chat-item-content {
        display: flex;
        gap: 8px;
        align-items: flex-start;
    }
    
    .chat-item-info {
        flex: 1;
        min-width: 0;
    }
    
    .chat-item-name { 
        font-weight: 600; 
        color: #1a3a2e;
        font-size: 13px;
        margin-bottom: 2px;
    }
    
    .chat-item-preview { 
        font-size: 11px; 
        color: #5f6b63; 
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    
    .chat-item-unread { 
        background: #ff6b6b; 
        color: white; 
        border-radius: 50%; 
        min-width: 20px;
        height: 20px;
        display: flex; 
        align-items: center; 
        justify-content: center; 
        font-size: 10px;
        font-weight: 600;
    }
    
    .chat-window { 
        border: 1px solid #d7e3dc; 
        border-radius: 8px; 
        display: flex; 
        flex-direction: column;
        background: white;
        overflow: hidden;
    }
    
    .chat-header { 
        padding: 14px 16px; 
        border-bottom: 1px solid #d7e3dc; 
        background: #f5f9f7;
        display: flex;
        gap: 10px;
        align-items: center;
    }
    
    .chat-header-avatar {
        width: 36px;
        height: 36px;
        border-radius: 6px;
        object-fit: cover;
        background: #e8f4ef;
    }
    
    .chat-header-name {
        font-weight: 600;
        color: #1a3a2e;
        font-size: 15px;
    }
    
    .chat-messages { 
        flex: 1; 
        overflow-y: auto; 
        padding: 16px;
        background: #fafbfa;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    
    .chat-message { 
        display: flex;
        align-items: flex-end;
        gap: 8px;
        margin-bottom: 4px;
    }
    
    .chat-message.own { 
        justify-content: flex-end;
    }
    
    .chat-message-group {
        display: flex;
        flex-direction: column;
        gap: 2px;
        max-width: 65%;
    }
    
    .chat-message.own .chat-message-group {
        align-items: flex-end;
    }
    
    .chat-bubble { 
        padding: 10px 14px; 
        border-radius: 12px;
        word-wrap: break-word;
        font-size: 14px;
        line-height: 1.4;
        position: relative;
    }
    
    .chat-bubble.own { 
        background: #3f7c4a; 
        color: white;
        border-radius: 12px 4px 12px 12px;
    }
    
    .chat-bubble.other { 
        background: white;
        color: #1a3a2e;
        border: 1px solid #d7e3dc;
        border-radius: 4px 12px 12px 12px;
    }
    
    .chat-bubble:hover {
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    
    .chat-bubble.own:hover {
        box-shadow: 0 2px 8px rgba(63,124,74,0.3);
    }
    
    .chat-meta {
        display: flex;
        gap: 6px;
        align-items: center;
        font-size: 11px;
        color: #5f6b63;
        margin-top: 3px;
    }
    
    .chat-meta.own {
        justify-content: flex-end;
        color: #888;
    }
    
    .chat-edited-tag {
        font-style: italic;
        font-size: 10px;
    }
    
    .chat-actions {
        display: flex;
        gap: 4px;
        opacity: 0;
        transition: opacity 0.2s;
    }
    
    .chat-message:hover .chat-actions {
        opacity: 1;
    }
    
    .chat-action-btn {
        background: #ff9f1c;
        color: white;
        border: none;
        border-radius: 4px;
        padding: 4px 8px;
        font-size: 11px;
        cursor: pointer;
        transition: background 0.2s;
    }
    
    .chat-action-btn:hover {
        background: #ff7f1c;
    }
    
    .chat-action-btn.delete {
        background: #d9534f;
    }
    
    .chat-action-btn.delete:hover {
        background: #c9453f;
    }
    
    .chat-input { 
        padding: 14px; 
        border-top: 1px solid #d7e3dc; 
        display: flex; 
        gap: 10px;
        background: white;
    }
    
    .chat-input input { 
        flex: 1; 
        padding: 10px 14px; 
        border: 1px solid #d7e3dc; 
        border-radius: 6px;
        font-size: 14px;
        transition: border-color 0.2s;
    }
    
    .chat-input input:focus {
        outline: none;
        border-color: #3f7c4a;
    }
    
    .chat-input button { 
        padding: 10px 20px; 
        background: #3f7c4a; 
        color: white; 
        border: none; 
        border-radius: 6px; 
        cursor: pointer;
        font-weight: 600;
        transition: background 0.2s;
    }
    
    .chat-input button:hover { 
        background: #2d5a35; 
    }
    
    .chat-input button:disabled {
        background: #ccc;
        cursor: not-allowed;
    }
    
    .placeholder { 
        text-align: center; 
        color: #5f6b63; 
        padding: 60px 40px;
        font-size: 15px;
    }
    
    .edit-mode {
        display: flex;
        gap: 8px;
        margin-top: 6px;
    }
    
    .edit-mode input {
        flex: 1;
        padding: 8px 10px;
        border: 1px solid #3f7c4a;
        border-radius: 4px;
        font-size: 13px;
    }
    
    .edit-mode button {
        padding: 6px 12px;
        background: #3f7c4a;
        color: white;
        border: none;
        border-radius: 4px;
        font-size: 12px;
        cursor: pointer;
    }
    
    .edit-mode button:hover {
        background: #2d5a35;
    }
</style>

<div class="chat-container">
    <div class="chat-list">
        <div class="chat-list-header">Experts</div>
        <div id="conversationsList"></div>
    </div>
    
    <div class="chat-window" id="chatWindow">
        <div class="placeholder">Select an expert to start chatting</div>
    </div>
</div>

<script>
const basePath = '<?php echo $basePath; ?>';
let currentReceiverId = null;
let lastMessageId = 0;
let pollInterval;

// Load conversations on page load
loadConversations();

function loadConversations() {
    fetch(`${basePath}/api/chat.php?action=get_conversations`)
        .then(r => r.json())
        .then(data => {
            const list = document.getElementById('conversationsList');
            list.innerHTML = '';
            
            if(data.conversations.length === 0) {
                list.innerHTML = '<div style="padding:12px;color:#5f6b63;text-align:center;">No experts available</div>';
                return;
            }
            
            data.conversations.forEach(conv => {
                const div = document.createElement('div');
                div.className = 'chat-item' + (currentReceiverId === conv.id ? ' active' : '');
                div.innerHTML = `
                    <div class="chat-item-content">
                        <div class="chat-item-info">
                            <div class="chat-item-name">${conv.name}</div>
                            <div class="chat-item-preview">${conv.last_message}</div>
                        </div>
                        ${conv.unread_count > 0 ? `<div class="chat-item-unread">${conv.unread_count}</div>` : ''}
                    </div>
                `;
                div.onclick = () => openChat(conv.id, conv.name, conv.photo);
                list.appendChild(div);
            });
        });
}

function openChat(receiverId, name, photo) {
    currentReceiverId = receiverId;
    lastMessageId = 0;
    
    const chatWindow = document.getElementById('chatWindow');
    chatWindow.innerHTML = `
        <div class="chat-header">
            ${photo ? `<img src="${basePath}/uploads/${photo}" class="chat-header-avatar">` : '<div class="chat-header-avatar"></div>'}
            <div class="chat-header-name">${name}</div>
        </div>
        <div class="chat-messages" id="messagesContainer"></div>
        <div class="chat-input">
            <input type="text" id="messageInput" placeholder="Type a message..." onkeypress="handleKeyPress(event)">
            <button onclick="sendMessage()">Send</button>
        </div>
    `;
    
    clearInterval(pollInterval);
    loadMessages();
    pollInterval = setInterval(loadMessages, 1500); // Poll every 1.5 seconds
    
    document.getElementById('messageInput').focus();
}

function loadMessages() {
    if(!currentReceiverId) return;
    
    fetch(`${basePath}/api/chat.php?action=get_messages&receiver_id=${currentReceiverId}&last_id=${lastMessageId}`)
        .then(r => r.json())
        .then(data => {
            const container = document.getElementById('messagesContainer');
            
            data.messages.forEach(msg => {
                const div = document.createElement('div');
                div.className = 'chat-message ' + (msg.is_own ? 'own' : '');
                
                const timeStr = new Date(msg.created_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
                const editedStr = msg.edited_at ? ' (edited)' : '';
                
                let actions = '';
                if(msg.is_own) {
                    actions = `
                        <div class="chat-actions">
                            <button class="chat-action-btn" onclick="editMessage(${msg.id}, '${msg.message.replace(/'/g, "\\'")}')"}>Edit</button>
                            <button class="chat-action-btn delete" onclick="deleteMessage(${msg.id})">Delete</button>
                        </div>
                    `;
                }
                
                div.innerHTML = `
                    <div class="chat-message-group">
                        <div class="chat-bubble ${msg.is_own ? 'own' : 'other'}" id="msg-${msg.id}">${msg.message}</div>
                        <div class="chat-meta ${msg.is_own ? 'own' : ''}">${timeStr}<span class="chat-edited-tag">${editedStr}</span></div>
                        ${actions}
                    </div>
                `;
                container.appendChild(div);
                lastMessageId = msg.id;
            });
            
            // Auto-scroll to bottom
            container.scrollTop = container.scrollHeight;
        });
}

function sendMessage() {
    const input = document.getElementById('messageInput');
    const message = input.value.trim();
    
    if(!message || !currentReceiverId) return;
    
    const formData = new FormData();
    formData.append('receiver_id', currentReceiverId);
    formData.append('message', message);
    
    fetch(`${basePath}/api/chat.php?action=send_message`, {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if(data.success) {
            input.value = '';
            loadMessages();
            loadConversations();
        } else {
            alert(data.error || 'Failed to send message');
        }
    });
}

function editMessage(messageId, currentText) {
    const bubble = document.getElementById(`msg-${messageId}`);
    const newText = prompt('Edit message:', currentText);
    
    if(newText === null || newText.trim() === '') return;
    
    const formData = new FormData();
    formData.append('message_id', messageId);
    formData.append('message', newText);
    
    fetch(`${basePath}/api/chat.php?action=edit_message`, {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if(data.success) {
            lastMessageId = 0;
            const container = document.getElementById('messagesContainer');
            container.innerHTML = '';
            loadMessages();
        } else {
            alert(data.error || 'Failed to edit message');
        }
    });
}

function deleteMessage(messageId) {
    if(!confirm('Delete this message?')) return;
    
    const formData = new FormData();
    formData.append('message_id', messageId);
    
    fetch(`${basePath}/api/chat.php?action=delete_message`, {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if(data.success) {
            lastMessageId = 0;
            const container = document.getElementById('messagesContainer');
            container.innerHTML = '';
            loadMessages();
        } else {
            alert(data.error || 'Failed to delete message');
        }
    });
}

function handleKeyPress(e) {
    if(e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        sendMessage();
    }
}

// Refresh conversation list every 5 seconds
setInterval(loadConversations, 5000);
</script>

<?php render_footer(); ?>
