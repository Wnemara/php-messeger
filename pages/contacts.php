<?php
// secure_messenger/pages/contacts.php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once '../includes/config.php';
require_once '../includes/header.php';

$current_user_id = $_SESSION['user_id'];
$current_username = $_SESSION['username'];

// Обработка добавления контакта
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_contact'])) {
    $contact_username = trim($_POST['contact_username']);
    
    if (!empty($contact_username)) {
        try {
            $db = getDB();
            
            // Проверяем существование пользователя
            $stmt = $db->prepare("SELECT id, username FROM users WHERE username = ? AND id != ?");
            $stmt->execute([$contact_username, $current_user_id]);
            $contact_user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($contact_user) {
                // Проверяем, не добавлен ли уже контакт
                $stmt = $db->prepare("SELECT id FROM contacts WHERE user_id = ? AND contact_id = ?");
                $stmt->execute([$current_user_id, $contact_user['id']]);
                
                if (!$stmt->fetch()) {
                    // Добавляем контакт
                    $stmt = $db->prepare("INSERT INTO contacts (user_id, contact_id) VALUES (?, ?)");
                    $stmt->execute([$current_user_id, $contact_user['id']]);
                    
                    $success_message = "Контакт {$contact_username} успешно добавлен!";
                } else {
                    $error_message = "Контакт {$contact_username} уже есть в вашем списке";
                }
            } else {
                $error_message = "Пользователь {$contact_username} не найден";
            }
        } catch (Exception $e) {
            $error_message = "Ошибка при добавлении контакта: " . $e->getMessage();
        }
    } else {
        $error_message = "Введите имя пользователя";
    }
}

// Обработка удаления контакта
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_contact'])) {
    $contact_id = intval($_POST['contact_id']);
    
    if ($contact_id > 0) {
        try {
            $db = getDB();
            $stmt = $db->prepare("DELETE FROM contacts WHERE user_id = ? AND contact_id = ?");
            $stmt->execute([$current_user_id, $contact_id]);
            
            $success_message = "Контакт успешно удален";
        } catch (Exception $e) {
            $error_message = "Ошибка при удалении контакта: " . $e->getMessage();
        }
    }
}

// Получаем список контактов
try {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT u.id, u.username, u.last_seen, 
               (SELECT COUNT(*) FROM messages m 
                WHERE m.receiver_id = ? AND m.sender_id = u.id AND m.is_read = FALSE) as unread_count
        FROM contacts c 
        JOIN users u ON c.contact_id = u.id 
        WHERE c.user_id = ? 
        ORDER BY u.username ASC
    ");
    $stmt->execute([$current_user_id, $current_user_id]);
    $contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error_message = "Ошибка при загрузке контактов: " . $e->getMessage();
    $contacts = [];
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Контакты - SecureChat</title>
    <link rel="stylesheet" href="../assets/css/unified.css">
</head>
<body>
    <div class="app-container">
        <?php renderHeader('contacts'); ?>
        
        <div class="main-content">
            <div class="content-header">
                <h2>Мои контакты</h2>
                <div class="header-actions">
                    <a href="chat.php" class="btn btn-primary">
                        <span>💬</span> Перейти к чатам
                    </a>
                </div>
            </div>
            
            <!-- Сообщения -->
            <?php if (isset($success_message)): ?>
                <div class="message success"><?php echo htmlspecialchars($success_message); ?></div>
            <?php endif; ?>
            
            <?php if (isset($error_message)): ?>
                <div class="message error"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>
            
            <div class="settings-container">
                <!-- Форма добавления контакта -->
                <div class="card">
                    <div class="section-header">
                        <span class="section-icon">➕</span>
                        <h3 class="section-title">Добавить новый контакт</h3>
                    </div>
                    <form method="POST" class="d-flex gap-2 align-center">
                        <div class="form-group flex-1">
                            <input type="text" name="contact_username" class="form-control" 
                                   placeholder="Введите имя пользователя" required>
                        </div>
                        <button type="submit" name="add_contact" class="btn btn-primary">
                            <span>➕</span> Добавить контакт
                        </button>
                    </form>
                </div>
                
                <!-- Список контактов -->
                <div class="settings-section">
                    <div class="section-header">
                        <span class="section-icon">👥</span>
                        <h3 class="section-title">Все контакты</h3>
                        <span class="text-muted"><?php echo count($contacts); ?> контактов</span>
                    </div>
                    
                    <?php if (empty($contacts)): ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">👥</div>
                            <h3>У вас пока нет контактов</h3>
                            <p>Добавьте контакты, чтобы начать общение</p>
                        </div>
                    <?php else: ?>
                        <div class="contacts-grid">
                            <?php foreach ($contacts as $contact): ?>
                                <div class="contact-item">
                                    <div class="contact-info">
                                        <div class="avatar">
                                            <?php echo strtoupper(substr($contact['username'], 0, 1)); ?>
                                        </div>
                                        <div class="contact-details">
                                            <h4><?php echo htmlspecialchars($contact['username']); ?></h4>
                                            <p>Был(а) в сети: <?php echo date('d.m.Y H:i', strtotime($contact['last_seen'])); ?></p>
                                        </div>
                                    </div>
                                    
                                    <div class="contact-actions">
                                        <?php if ($contact['unread_count'] > 0): ?>
                                            <div class="badge" title="<?php echo $contact['unread_count']; ?> непрочитанных сообщений">
                                                <?php echo $contact['unread_count']; ?>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <a href="chat.php?contact_id=<?php echo $contact['id']; ?>" 
                                           class="btn btn-primary btn-sm">
                                            <span>💬</span> Чат
                                        </a>
                                        
                                        <form method="POST" style="display: inline;" 
                                              onsubmit="return confirm('Удалить контакт <?php echo htmlspecialchars($contact['username']); ?>?')">
                                            <input type="hidden" name="contact_id" value="<?php echo $contact['id']; ?>">
                                            <button type="submit" name="delete_contact" class="btn btn-danger btn-sm">
                                                <span>🗑️</span> Удалить
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>