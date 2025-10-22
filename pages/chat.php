<?php
// secure_messenger/pages/chat.php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once '../includes/config.php';
require_once '../includes/header.php';

$current_user_id = $_SESSION['user_id'];
$current_username = $_SESSION['username'];

// Получаем список контактов для чата
try {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT 
            u.id,
            u.username,
            u.last_seen,
            (SELECT message_encrypted 
             FROM messages m 
             WHERE (m.sender_id = ? AND m.receiver_id = u.id) OR (m.sender_id = u.id AND m.receiver_id = ?)
             ORDER BY m.created_at DESC 
             LIMIT 1) as last_message,
            (SELECT COUNT(*) 
             FROM messages m 
             WHERE m.receiver_id = ? AND m.sender_id = u.id AND m.is_read = FALSE) as unread_count
        FROM contacts c 
        JOIN users u ON c.contact_id = u.id 
        WHERE c.user_id = ? 
        ORDER BY u.username ASC
    ");
    $stmt->execute([$current_user_id, $current_user_id, $current_user_id, $current_user_id]);
    $contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error_message = "Ошибка при загрузке контактов: " . $e->getMessage();
    $contacts = [];
}

// Получаем активный чат
$active_chat = null;
$messages = [];
if (isset($_GET['contact_id'])) {
    $contact_id = intval($_GET['contact_id']);
    foreach ($contacts as $contact) {
        if ($contact['id'] == $contact_id) {
            $active_chat = $contact;
            break;
        }
    }
    
    if ($active_chat) {
        try {
            $stmt = $db->prepare("
                SELECT m.*, u.username as sender_name 
                FROM messages m 
                JOIN users u ON m.sender_id = u.id 
                WHERE ((m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?))
                ORDER BY m.created_at ASC
            ");
            $stmt->execute([$current_user_id, $contact_id, $contact_id, $current_user_id]);
            $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (Exception $e) {
            $error_message = "Ошибка при загрузке сообщений: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Чаты - SecureChat</title>
    <link rel="stylesheet" href="../assets/css/unified.css">
    <style>
        .typing-indicator {
            padding: 10px 20px;
            color: var(--text-muted);
            font-size: 12px;
            font-style: italic;
        }
        
        .message-status {
            font-size: 10px;
            opacity: 0.6;
            margin-top: 2px;
        }
        
        .message-sending {
            opacity: 0.7;
        }
        
        .online-dot {
            width: 8px;
            height: 8px;
            background: var(--success);
            border-radius: 50%;
            display: inline-block;
            margin-left: 8px;
        }
        
        .encryption-indicator {
            font-size: 12px;
            margin-left: 10px;
        }
    </style>
</head>
<body>
    <div class="app-container">
        <?php renderHeader('chat'); ?>
        
        <div class="main-content">
            <div class="content-header">
                <h2>Мои чаты</h2>
                <div class="header-actions">
                    <a href="contacts.php" class="btn btn-primary">
                        <span>👥</span> Управление контактами
                    </a>
                </div>
            </div>
            
            <?php if (isset($error_message)): ?>
                <div class="message error"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>
            
            <div class="chat-container">
                <!-- Сайдбар контактов -->
                <div class="contacts-sidebar">
                    <div class="contacts-header">
                        <h3>Контакты для чата</h3>
                    </div>
                    
                    <div class="contacts-list" id="contactsList">
                        <?php if (empty($contacts)): ?>
                            <div class="empty-state">
                                <div class="empty-state-icon">💬</div>
                                <h3>Нет контактов</h3>
                                <p>Добавьте контакты, чтобы начать общение</p>
                                <a href="contacts.php" class="btn btn-primary">Добавить контакты</a>
                            </div>
                        <?php else: ?>
                            <?php foreach ($contacts as $contact): ?>
                                <a href="chat.php?contact_id=<?php echo $contact['id']; ?>" 
                                   class="contact-chat-item <?php echo $active_chat && $active_chat['id'] == $contact['id'] ? 'active' : ''; ?>">
                                    <div class="avatar">
                                        <?php echo strtoupper(substr($contact['username'], 0, 1)); ?>
                                    </div>
                                    <div class="contact-chat-info">
                                        <div class="contact-chat-name">
                                            <?php echo htmlspecialchars($contact['username']); ?>
                                            <?php if (strtotime($contact['last_seen']) > time() - 300): ?>
                                                <span class="online-dot" title="Online"></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="contact-chat-last-message">
                                            <?php 
                                            if ($contact['last_message']) {
                                                try {
                                                    $decrypted = base64_decode($contact['last_message']);
                                                    echo htmlspecialchars(mb_substr($decrypted, 0, 30) . (mb_strlen($decrypted) > 30 ? '...' : ''));
                                                } catch (Exception $e) {
                                                    echo '[Зашифрованное сообщение]';
                                                }
                                            } else {
                                                echo 'Нет сообщений';
                                            }
                                            ?>
                                        </div>
                                    </div>
                                    <div class="contact-chat-meta">
                                        <?php if ($contact['unread_count'] > 0): ?>
                                            <div class="badge"><?php echo $contact['unread_count']; ?></div>
                                        <?php else: ?>
                                            <div class="contact-chat-time">
                                                <?php echo date('H:i', strtotime($contact['last_seen'])); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Область чата -->
                <div class="chat-area">
                    <?php if ($active_chat): ?>
                        <div class="chat-header">
                            <div class="d-flex align-center gap-2">
                                <div class="avatar">
                                    <?php echo strtoupper(substr($active_chat['username'], 0, 1)); ?>
                                </div>
                                <div>
                                    <h3>
                                        <?php echo htmlspecialchars($active_chat['username']); ?>
                                        <?php if (strtotime($active_chat['last_seen']) > time() - 300): ?>
                                            <span class="online-dot" title="Online"></span>
                                        <?php endif; ?>
                                    </h3>
                                    <div class="text-muted">
                                        <?php 
                                        $last_seen = strtotime($active_chat['last_seen']);
                                        $now = time();
                                        $diff = $now - $last_seen;
                                        
                                        if ($diff < 300) {
                                            echo 'Online';
                                        } elseif ($diff < 3600) {
                                            echo 'Был(а) ' . floor($diff / 60) . ' мин. назад';
                                        } else {
                                            echo 'Был(а) в сети: ' . date('d.m.Y H:i', $last_seen);
                                        }
                                        ?>
                                        • <span id="encryptionIndicator">🔒 Загрузка...</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="chat-messages" id="chatMessages">
                            <?php if (empty($messages)): ?>
                                <div class="empty-state">
                                    <div class="empty-state-icon">💭</div>
                                    <h3>Нет сообщений</h3>
                                    <p>Начните общение с <?php echo htmlspecialchars($active_chat['username']); ?></p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($messages as $message): ?>
                                    <div class="message-item <?php echo $message['sender_id'] == $current_user_id ? 'sent' : 'received'; ?>" data-message-id="<?php echo $message['id']; ?>">
                                        <?php if ($message['sender_id'] != $current_user_id): ?>
                                            <div class="message-sender"><?php echo htmlspecialchars($message['sender_name']); ?></div>
                                        <?php endif; ?>
                                        <div class="message-bubble">
                                            <?php 
                                            // Определяем текст для отображения
                                            $display_text = $message['message_encrypted'];
                                            
                                            // Если есть флаг шифрования и сообщение зашифровано
                                            if (isset($message['is_encrypted']) && $message['is_encrypted']) {
                                                try {
                                                    $display_text = base64_decode($message['message_encrypted']);
                                                } catch (Exception $e) {
                                                    $display_text = '[Ошибка расшифровки]';
                                                }
                                            }
                                            
                                            echo htmlspecialchars($display_text);
                                            ?>
                                        </div>
                                        <div class="message-time">
                                            <?php echo date('H:i', strtotime($message['created_at'])); ?>
                                            <?php if ($message['sender_id'] == $current_user_id): ?>
                                                <div class="message-status">
                                                    <?php echo $message['is_read'] ? '✓✓ Прочитано' : '✓ Доставлено'; ?>
                                                    <?php if (isset($message['is_encrypted']) && $message['is_encrypted']): ?>
                                                        <span style="color: #10b981; font-size: 10px;"> 🔒</span>
                                                    <?php else: ?>
                                                        <span style="color: #6b7280; font-size: 10px;"> 🔓</span>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        
                        <div class="chat-input-area">
                            <form id="messageForm" class="message-input-group">
                                <input type="hidden" name="receiver_id" value="<?php echo $active_chat['id']; ?>">
                                <textarea name="message" class="message-input" id="messageInput" 
                                          placeholder="Введите сообщение..." required rows="1"></textarea>
                                <button type="submit" class="btn btn-primary btn-lg" id="sendButton">
                                    <span>📤</span> Отправить
                                </button>
                            </form>
                        </div>
                    <?php else: ?>
                        <div class="no-chat-selected">
                            <div>
                                <div style="font-size: 48px; margin-bottom: 20px;">💬</div>
                                <h3>Выберите чат</h3>
                                <p class="text-muted">Выберите контакт из списка слева чтобы начать общение</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        let currentContactId = <?php echo $active_chat ? $active_chat['id'] : 'null'; ?>;
        let lastMessageId = <?php echo !empty($messages) ? end($messages)['id'] : 0; ?>;
        let userSettings = {};
        let refreshInterval;

        // Загрузка настроек пользователя
        async function loadUserSettings() {
            try {
                const formData = new FormData();
                formData.append('action', 'get_settings');
                
                const response = await fetch('../api/settings.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    userSettings = data.settings;
                    console.log('Настройки загружены:', userSettings);
                    
                    // Обновляем индикатор шифрования в интерфейсе
                    updateEncryptionIndicator();
                }
            } catch (error) {
                console.error('Ошибка загрузки настроек:', error);
                // Используем настройки по умолчанию
                userSettings = {
                    encryption_enabled: true,
                    notifications: true,
                    sound_notifications: true
                };
            }
        }

        // Обновление индикатора шифрования
        function updateEncryptionIndicator() {
            const encryptionIndicator = document.getElementById('encryptionIndicator');
            if (encryptionIndicator) {
                if (userSettings.encryption_enabled) {
                    encryptionIndicator.innerHTML = '<span style="color: #10b981;">🔒 Шифрование включено</span>';
                } else {
                    encryptionIndicator.innerHTML = '<span style="color: #ef4444;">🔓 Шифрование выключено</span>';
                }
            }
        }

        // Функция для показа системных сообщений
        function showMessage(text, type) {
            const oldMessages = document.querySelectorAll('.message');
            oldMessages.forEach(msg => msg.remove());
            
            const messageDiv = document.createElement('div');
            messageDiv.className = `message ${type}`;
            messageDiv.textContent = text;
            
            const contentHeader = document.querySelector('.content-header');
            if (contentHeader && contentHeader.parentNode) {
                contentHeader.parentNode.insertBefore(messageDiv, contentHeader.nextSibling);
            }
            
            setTimeout(() => {
                if (messageDiv.parentNode) {
                    messageDiv.parentNode.removeChild(messageDiv);
                }
            }, 5000);
        }

        // Отправка сообщения
        document.getElementById('messageForm')?.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const messageInput = document.getElementById('messageInput');
            const sendButton = document.getElementById('sendButton');
            const messageText = messageInput.value.trim();
            
            if (!messageText) {
                showMessage('Сообщение не может быть пустым', 'error');
                return;
            }
            
            if (!currentContactId) {
                showMessage('Выберите контакт для отправки', 'error');
                return;
            }
            
            // Блокируем форму
            messageInput.disabled = true;
            sendButton.disabled = true;
            const originalButtonText = sendButton.innerHTML;
            sendButton.innerHTML = '<span>⏳</span> Отправка...';
            
            try {
                const formData = new FormData();
                formData.append('action', 'send_message');
                formData.append('receiver_id', currentContactId);
                formData.append('message', messageText);
                
                const response = await fetch('../api/messages.php', {
                    method: 'POST',
                    body: formData
                });
                
                const responseText = await response.text();
                let data;
                
                try {
                    data = JSON.parse(responseText);
                } catch (parseError) {
                    throw new Error('Сервер вернул невалидный JSON');
                }
                
                if (data.success) {
                    showMessage('Сообщение отправлено!', 'success');
                    messageInput.value = '';
                    messageInput.style.height = 'auto';
                    
                    // Добавляем сообщение в чат
                    addMessageToChat(data.message);
                    lastMessageId = data.message.id;
                    
                } else {
                    throw new Error(data.error || 'Неизвестная ошибка сервера');
                }
                
            } catch (error) {
                console.error('Ошибка отправки:', error);
                showMessage('Ошибка отправки: ' + error.message, 'error');
            } finally {
                messageInput.disabled = false;
                sendButton.disabled = false;
                sendButton.innerHTML = originalButtonText;
                messageInput.focus();
            }
        });

        // Добавление сообщения в чат
        function addMessageToChat(messageData) {
            const chatMessages = document.getElementById('chatMessages');
            if (!chatMessages) return;
            
            const emptyState = chatMessages.querySelector('.empty-state');
            if (emptyState) {
                emptyState.remove();
            }
            
            const messageElement = createMessageElement(messageData);
            chatMessages.appendChild(messageElement);
            scrollToBottom();
        }

        // Создание элемента сообщения
        function createMessageElement(messageData) {
            const isSent = messageData.sender_id == <?php echo $current_user_id; ?>;
            
            const messageDiv = document.createElement('div');
            messageDiv.className = `message-item ${isSent ? 'sent' : 'received'}`;
            messageDiv.dataset.messageId = messageData.id;
            
            let content = '';
            if (!isSent) {
                content += `<div class="message-sender">${escapeHtml(messageData.sender_name)}</div>`;
            }
            
            // Определяем текст для отображения
            const displayText = messageData.decrypted_text || messageData.message_encrypted;
            const isEncrypted = messageData.is_encrypted || false;
            
            content += `
                <div class="message-bubble">
                    ${escapeHtml(displayText)}
                </div>
                <div class="message-time">
                    ${formatTime(messageData.created_at)}
                    ${isSent ? `
                        <div class="message-status">
                            ${messageData.is_read ? '✓✓ Прочитано' : '✓ Доставлено'}
                            ${isEncrypted ? 
                                '<span style="color: #10b981; font-size: 10px;"> 🔒</span>' : 
                                '<span style="color: #6b7280; font-size: 10px;"> 🔓</span>'
                            }
                        </div>
                    ` : ''}
                </div>
            `;
            
            messageDiv.innerHTML = content;
            return messageDiv;
        }

        // Загрузка новых сообщений
        async function loadNewMessages() {
            if (!currentContactId) return;
            
            try {
                const formData = new FormData();
                formData.append('action', 'get_messages');
                formData.append('contact_id', currentContactId);
                formData.append('last_message_id', lastMessageId);
                
                const response = await fetch('../api/messages.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success && data.messages.length > 0) {
                    data.messages.forEach(message => {
                        const existingMessage = document.querySelector(`[data-message-id="${message.id}"]`);
                        if (!existingMessage) {
                            addMessageToChat(message);
                            lastMessageId = Math.max(lastMessageId, message.id);
                        }
                    });
                }
            } catch (error) {
                console.error('Ошибка загрузки сообщений:', error);
            }
        }

        // Вспомогательные функции
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function formatTime(dateString) {
            const date = new Date(dateString);
            return date.toLocaleTimeString('ru-RU', { hour: '2-digit', minute: '2-digit' });
        }

        function scrollToBottom() {
            const chatMessages = document.getElementById('chatMessages');
            if (chatMessages) {
                chatMessages.scrollTop = chatMessages.scrollHeight;
            }
        }

        // Автоматическое изменение высоты текстового поля
        document.getElementById('messageInput')?.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 120) + 'px';
        });

        // Автоматическое обновление чата
        function startAutoRefresh() {
            refreshInterval = setInterval(loadNewMessages, 3000);
        }

        function stopAutoRefresh() {
            if (refreshInterval) {
                clearInterval(refreshInterval);
            }
        }

        // Инициализация
        document.addEventListener('DOMContentLoaded', async function() {
            scrollToBottom();
            
            // Загружаем настройки пользователя
            await loadUserSettings();
            
            if (currentContactId) {
                startAutoRefresh();
            }
            
            console.log('Чат инициализирован. Contact ID:', currentContactId);
        });

        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                stopAutoRefresh();
            } else {
                startAutoRefresh();
                loadNewMessages();
            }
        });
    </script>
</body>
</html>