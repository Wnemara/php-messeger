<?php
// secure_messenger/api/contacts.php
require_once '../includes/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Требуется авторизация']);
    exit;
}

$current_user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'search_users') {
        // Поиск пользователей
        $search_term = trim($_POST['search_term'] ?? '');
        
        if (strlen($search_term) < 2) {
            echo json_encode(['success' => false, 'error' => 'Введите минимум 2 символа для поиска']);
            exit;
        }
        
        try {
            $db = getDB();
            $stmt = $db->prepare("
                SELECT id, username, email 
                FROM users 
                WHERE (username LIKE ? OR email LIKE ?) 
                AND id != ? 
                LIMIT 10
            ");
            $search_like = "%$search_term%";
            $stmt->execute([$search_like, $search_like, $current_user_id]);
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode(['success' => true, 'users' => $users]);
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Ошибка поиска: ' . $e->getMessage()]);
        }
        
    } elseif ($action === 'add_contact') {
        // Добавление контакта через AJAX
        $contact_username = trim($_POST['contact_username'] ?? '');
        
        if (empty($contact_username)) {
            echo json_encode(['success' => false, 'error' => 'Введите имя пользователя']);
            exit;
        }
        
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
                    
                    echo json_encode([
                        'success' => true, 
                        'message' => "Контакт {$contact_username} успешно добавлен!",
                        'contact' => [
                            'id' => $contact_user['id'],
                            'username' => $contact_user['username']
                        ]
                    ]);
                } else {
                    echo json_encode(['success' => false, 'error' => "Контакт {$contact_username} уже есть в вашем списке"]);
                }
            } else {
                echo json_encode(['success' => false, 'error' => "Пользователь {$contact_username} не найден"]);
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Ошибка при добавлении контакта: ' . $e->getMessage()]);
        }
        
    } elseif ($action === 'get_contacts') {
        // Получение списка контактов через AJAX
        try {
            $db = getDB();
            $stmt = $db->prepare("
                SELECT u.id, u.username, u.last_seen 
                FROM contacts c 
                JOIN users u ON c.contact_id = u.id 
                WHERE c.user_id = ? 
                ORDER BY u.username ASC
            ");
            $stmt->execute([$current_user_id]);
            $contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode(['success' => true, 'contacts' => $contacts]);
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Ошибка при загрузке контактов: ' . $e->getMessage()]);
        }
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Неверный метод запроса']);
}
?>