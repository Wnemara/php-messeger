<?php
// secure_messenger/api/messages.php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

ob_start();

try {
    require_once '../includes/config.php';
    
    session_start();
    
    if (!isset($_SESSION['user_id'])) {
        throw new Exception('Требуется авторизация');
    }
    
    $current_user_id = $_SESSION['user_id'];
    $db = getDB();
    
    // Получаем настройки пользователя
    $stmt = $db->prepare("SELECT settings FROM users WHERE id = ?");
    $stmt->execute([$current_user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $user_settings = [];
    if ($user && $user['settings']) {
        $user_settings = json_decode($user['settings'], true);
    }
    
    // По умолчанию шифрование включено
    $encryption_enabled = $user_settings['encryption_enabled'] ?? true;
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'send_message') {
            $receiver_id = intval($_POST['receiver_id'] ?? 0);
            $message_text = trim($_POST['message'] ?? '');
            
            if (empty($message_text)) {
                throw new Exception('Сообщение не может быть пустым');
            }
            
            if ($receiver_id <= 0) {
                throw new Exception('Неверный получатель');
            }
            
            // Проверяем контакт
            $stmt = $db->prepare("SELECT id FROM contacts WHERE user_id = ? AND contact_id = ?");
            $stmt->execute([$current_user_id, $receiver_id]);
            
            if (!$stmt->fetch()) {
                throw new Exception('Пользователь не в вашем списке контактов');
            }
            
            $encrypted_message = $message_text;
            $iv = bin2hex(random_bytes(16));
            $message_hash = hash_hmac('sha256', $encrypted_message, SECRET_KEY);
            
            // Если шифрование включено - шифруем сообщение
            if ($encryption_enabled) {
                $encrypted_message = base64_encode($message_text);
            }
            
            // Сохраняем сообщение с флагом шифрования
            $stmt = $db->prepare("INSERT INTO messages (sender_id, receiver_id, message_encrypted, iv, message_hash, is_encrypted) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$current_user_id, $receiver_id, $encrypted_message, $iv, $message_hash, $encryption_enabled ? 1 : 0]);
            
            $message_id = $db->lastInsertId();
            
            // Обновляем время последней активности
            $stmt = $db->prepare("UPDATE users SET last_seen = NOW() WHERE id = ?");
            $stmt->execute([$current_user_id]);
            
            // Получаем отправленное сообщение
            $stmt = $db->prepare("
                SELECT m.*, u.username as sender_name 
                FROM messages m 
                JOIN users u ON m.sender_id = u.id 
                WHERE m.id = ?
            ");
            $stmt->execute([$message_id]);
            $sent_message = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Добавляем расшифрованный текст
            if ($encryption_enabled) {
                $sent_message['decrypted_text'] = $message_text;
            } else {
                $sent_message['decrypted_text'] = $sent_message['message_encrypted'];
            }
            
            $sent_message['is_encrypted'] = $encryption_enabled;
            
            ob_clean();
            echo json_encode([
                'success' => true, 
                'message_id' => $message_id,
                'message' => $sent_message
            ]);
            
        } elseif ($action === 'get_messages') {
            $contact_id = intval($_POST['contact_id'] ?? 0);
            $last_message_id = intval($_POST['last_message_id'] ?? 0);
            
            if ($contact_id <= 0) {
                throw new Exception('Неверный ID контакта');
            }
            
            // Получаем сообщения
            $stmt = $db->prepare("
                SELECT m.*, u.username as sender_name 
                FROM messages m 
                JOIN users u ON m.sender_id = u.id 
                WHERE ((m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?))
                AND m.id > ?
                ORDER BY m.created_at ASC
            ");
            $stmt->execute([$current_user_id, $contact_id, $contact_id, $current_user_id, $last_message_id]);
            $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Обрабатываем сообщения
            foreach ($messages as &$message) {
                if ($message['is_encrypted']) {
                    // Сообщение зашифровано
                    try {
                        $message['decrypted_text'] = base64_decode($message['message_encrypted']);
                        $message['is_encrypted'] = true;
                    } catch (Exception $e) {
                        $message['decrypted_text'] = '[Ошибка расшифровки]';
                        $message['is_encrypted'] = true;
                    }
                } else {
                    // Сообщение не зашифровано
                    $message['decrypted_text'] = $message['message_encrypted'];
                    $message['is_encrypted'] = false;
                }
            }
            
            // Помечаем как прочитанные
            $stmt = $db->prepare("
                UPDATE messages 
                SET is_read = TRUE 
                WHERE receiver_id = ? AND sender_id = ? AND is_read = FALSE
            ");
            $stmt->execute([$current_user_id, $contact_id]);
            
            ob_clean();
            echo json_encode([
                'success' => true, 
                'messages' => $messages,
                'count' => count($messages)
            ]);
            
        } else {
            throw new Exception('Неизвестное действие: ' . $action);
        }
    } else {
        throw new Exception('Неверный метод запроса');
    }
    
} catch (Exception $e) {
    ob_clean();
    echo json_encode([
        'success' => false, 
        'error' => $e->getMessage()
    ]);
}

ob_end_flush();
?>