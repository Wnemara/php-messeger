<?php
// secure_messenger/api/auth.php
require_once '../includes/config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'register') {
        // Регистрация пользователя
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        
        // Валидация
        if (empty($username) || empty($email) || empty($password)) {
            echo json_encode(['success' => false, 'error' => 'Все поля обязательны для заполнения']);
            exit;
        }
        
        if (strlen($username) < 3) {
            echo json_encode(['success' => false, 'error' => 'Имя пользователя должно содержать минимум 3 символа']);
            exit;
        }
        
        if (strlen($password) < 8) {
            echo json_encode(['success' => false, 'error' => 'Пароль должен содержать минимум 8 символов']);
            exit;
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'error' => 'Введите корректный email адрес']);
            exit;
        }
        
        try {
            $db = getDB();
            
            // Проверка существующего пользователя
            $stmt = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            
            if ($stmt->fetch()) {
                echo json_encode(['success' => false, 'error' => 'Пользователь с таким именем или email уже существует']);
                exit;
            }
            
            // Хеширование пароля
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $salt = bin2hex(random_bytes(16));
            
            // Генерация ключей (заглушки для начала)
            $publicKey = "public_key_" . bin2hex(random_bytes(16));
            $privateKey = "private_key_" . bin2hex(random_bytes(16));
            
            // Сохранение пользователя
            $stmt = $db->prepare("INSERT INTO users (username, email, password_hash, public_key, private_key_encrypted, salt) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $username,
                $email,
                $passwordHash,
                $publicKey,
                $privateKey,
                $salt
            ]);
            
            echo json_encode([
                'success' => true, 
                'message' => 'Регистрация успешна',
                'user_id' => $db->lastInsertId()
            ]);
            
        } catch (Exception $e) {
            error_log("Registration error: " . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Ошибка сервера при регистрации: ' . $e->getMessage()]);
        }
        
    } elseif ($action === 'login') {
        // Код для входа...
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        try {
            $db = getDB();
            $stmt = $db->prepare("SELECT * FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user || !password_verify($password, $user['password_hash'])) {
                echo json_encode(['success' => false, 'error' => 'Неверное имя пользователя или пароль']);
                exit;
            }
            
            // Создание сессии
            $sessionToken = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            $stmt = $db->prepare("INSERT INTO sessions (user_id, session_token, expires_at) VALUES (?, ?, ?)");
            $stmt->execute([$user['id'], $sessionToken, $expires]);
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['session_token'] = $sessionToken;
            
            echo json_encode([
                'success' => true, 
                'data' => [
                    'user_id' => $user['id'],
                    'username' => $user['username']
                ]
            ]);
            
        } catch (Exception $e) {
            error_log("Login error: " . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Ошибка сервера при входе']);
        }
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Неверный метод запроса']);
}
?>