<?php
// secure_messenger/api/settings.php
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
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'update_settings') {
            $settings = $_POST['settings'] ?? '{}';
            $settings_array = json_decode($settings, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('Неверный формат настроек');
            }
            
            // Обновляем настройки пользователя
            $stmt = $db->prepare("UPDATE users SET settings = ? WHERE id = ?");
            $stmt->execute([json_encode($settings_array), $current_user_id]);
            
            // Обновляем настройки в сессии
            $_SESSION['user_settings'] = $settings_array;
            
            ob_clean();
            echo json_encode([
                'success' => true, 
                'message' => 'Настройки сохранены',
                'settings' => $settings_array
            ]);
            
        } elseif ($action === 'get_settings') {
            // Получаем текущие настройки
            $stmt = $db->prepare("SELECT settings FROM users WHERE id = ?");
            $stmt->execute([$current_user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $settings = [];
            if ($user && $user['settings']) {
                $settings = json_decode($user['settings'], true);
            }
            
            // Настройки по умолчанию
            $default_settings = [
                'encryption_enabled' => true,
                'notifications' => true,
                'sound_notifications' => true,
                'dark_theme' => true,
                'compact_mode' => false,
                'large_emojis' => true,
                'online_status' => true,
                'read_receipts' => true
            ];
            
            // Объединяем с настройками по умолчанию
            $merged_settings = array_merge($default_settings, $settings);
            
            ob_clean();
            echo json_encode([
                'success' => true, 
                'settings' => $merged_settings
            ]);
            
        } else {
            throw new Exception('Неизвестное действие');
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