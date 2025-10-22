<?php
// secure_messenger/debug_messages.php
session_start();
$_SESSION['user_id'] = 1; // Временно для теста
$_SESSION['username'] = 'testuser';

require_once 'includes/config.php';
require_once 'includes/encryption.php';

echo "<h1>Диагностика отправки сообщений</h1>";

// Проверка подключения к БД
try {
    $db = getDB();
    echo "<p style='color: green;'>✅ База данных подключена</p>";
    
    // Проверка таблиц
    $tables = ['users', 'contacts', 'messages'];
    foreach ($tables as $table) {
        $stmt = $db->query("SHOW TABLES LIKE '$table'");
        if ($stmt->fetch()) {
            echo "<p style='color: green;'>✅ Таблица $table существует</p>";
        } else {
            echo "<p style='color: red;'>❌ Таблица $table не существует</p>";
        }
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Ошибка БД: " . $e->getMessage() . "</p>";
}

// Проверка пользователей
try {
    $stmt = $db->query("SELECT id, username FROM users LIMIT 5");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<p>Пользователи в системе: " . count($users) . "</p>";
    foreach ($users as $user) {
        echo "<p>- ID: {$user['id']}, Имя: {$user['username']}</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Ошибка при получении пользователей: " . $e->getMessage() . "</p>";
}

// Тест отправки сообщения
echo "<h2>Тест отправки сообщения</h2>";
if ($_POST['test_send']) {
    $receiver_id = intval($_POST['receiver_id']);
    $message_text = $_POST['message_text'];
    
    try {
        // Проверяем контакт
        $stmt = $db->prepare("SELECT id FROM contacts WHERE user_id = ? AND contact_id = ?");
        $stmt->execute([1, $receiver_id]);
        
        if ($stmt->fetch()) {
            echo "<p style='color: green;'>✅ Контакт существует</p>";
            
            // Отправляем сообщение
            $encrypted_message = "test_encrypted_message";
            $iv = bin2hex(random_bytes(16));
            $message_hash = hash_hmac('sha256', $encrypted_message, 'test_key');
            
            $stmt = $db->prepare("INSERT INTO messages (sender_id, receiver_id, message_encrypted, iv, message_hash) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([1, $receiver_id, $encrypted_message, $iv, $message_hash]);
            
            echo "<p style='color: green;'>✅ Сообщение отправлено успешно! ID: " . $db->lastInsertId() . "</p>";
        } else {
            echo "<p style='color: red;'>❌ Контакт не найден</p>";
        }
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Ошибка отправки: " . $e->getMessage() . "</p>";
    }
}

?>
<form method="POST">
    <input type="hidden" name="test_send" value="1">
    <label>ID получателя: <input type="number" name="receiver_id" value="2" required></label><br>
    <label>Текст сообщения: <input type="text" name="message_text" value="Тестовое сообщение" required></label><br>
    <button type="submit">Тест отправки</button>
</form>