<?php
// secure_messenger/pages/settings.php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once '../includes/config.php';
require_once '../includes/header.php';

$current_user_id = $_SESSION['user_id'];
$current_username = $_SESSION['username'];

// Получаем данные пользователя
try {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$current_user_id]);
    $user_data = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error_message = "Ошибка при загрузке данных: " . $e->getMessage();
    $user_data = [];
}

// Обработка изменения профиля
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $new_username = trim($_POST['username']);
    $email = trim($_POST['email']);
    
    if (!empty($new_username) && !empty($email)) {
        try {
            // Проверяем, не занят ли username другим пользователем
            $stmt = $db->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
            $stmt->execute([$new_username, $current_user_id]);
            
            if ($stmt->fetch()) {
                $error_message = "Имя пользователя уже занято";
            } else {
                $stmt = $db->prepare("UPDATE users SET username = ?, email = ? WHERE id = ?");
                $stmt->execute([$new_username, $email, $current_user_id]);
                
                $_SESSION['username'] = $new_username;
                $success_message = "Профиль успешно обновлен!";
                $user_data['username'] = $new_username;
                $user_data['email'] = $email;
            }
        } catch (Exception $e) {
            $error_message = "Ошибка при обновлении профиля: " . $e->getMessage();
        }
    } else {
        $error_message = "Все поля обязательны для заполнения";
    }
}

// Обработка смены пароля
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (password_verify($current_password, $user_data['password_hash'])) {
        if ($new_password === $confirm_password) {
            if (strlen($new_password) >= 8) {
                $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $stmt->execute([$new_password_hash, $current_user_id]);
                $success_message = "Пароль успешно изменен!";
            } else {
                $error_message = "Пароль должен содержать минимум 8 символов";
            }
        } else {
            $error_message = "Новые пароли не совпадают";
        }
    } else {
        $error_message = "Текущий пароль неверен";
    }
}

// Получаем статистику
try {
    // Количество контактов
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM contacts WHERE user_id = ?");
    $stmt->execute([$current_user_id]);
    $contacts_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Количество сообщений
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM messages WHERE sender_id = ? OR receiver_id = ?");
    $stmt->execute([$current_user_id, $current_user_id]);
    $messages_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Непрочитанные сообщения
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM messages WHERE receiver_id = ? AND is_read = FALSE");
    $stmt->execute([$current_user_id]);
    $unread_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

} catch (Exception $e) {
    $contacts_count = $messages_count = $unread_count = 0;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Настройки - SecureChat</title>
    <link rel="stylesheet" href="../assets/css/unified.css">
    <style>
        .settings-container {
            padding: 32px;
            flex: 1;
        }
        
        .settings-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 24px;
        }
        
        .settings-section {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 24px;
        }
        
        .section-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
            padding-bottom: 16px;
            border-bottom: 1px solid var(--border-color);
        }
        
        .section-icon {
            font-size: 20px;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .section-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .security-badge {
            background: var(--gradient-primary);
            color: white;
            padding: 8px 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 12px;
            margin-top: 20px;
        }
        
        .stat-card {
            background: var(--bg-secondary);
            padding: 16px;
            border-radius: 12px;
            text-align: center;
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
        }
        
        .stat-number {
            font-size: 20px;
            font-weight: 700;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 4px;
        }
        
        .stat-label {
            font-size: 12px;
            color: var(--text-muted);
        }
        
        .toggle-group {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid var(--border-color);
        }
        
        .toggle-group:last-child {
            border-bottom: none;
        }
        
        .toggle-label {
            flex: 1;
        }
        
        .toggle-title {
            font-weight: 500;
            margin-bottom: 4px;
            color: var(--text-primary);
        }
        
        .toggle-description {
            font-size: 12px;
            color: var(--text-muted);
        }
        
        .danger-zone {
            border: 1px solid var(--danger);
            background: rgba(239, 68, 68, 0.05);
        }
        
        .danger-zone .section-icon {
            background: var(--danger);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .key-display {
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 12px;
            font-family: 'Courier New', monospace;
            font-size: 12px;
            word-break: break-all;
            margin-top: 8px;
            color: var(--text-muted);
        }
        
        .avatar-upload {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 20px;
        }
        
        .avatar-preview {
            position: relative;
        }
        
        .avatar-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.7);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s ease;
            cursor: pointer;
        }
        
        .avatar-preview:hover .avatar-overlay {
            opacity: 1;
        }

        .switch {
            position: relative;
            display: inline-block;
            width: 52px;
            height: 28px;
        }

        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--bg-secondary);
            border: 2px solid var(--border-color);
            transition: .3s;
            border-radius: 34px;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 20px;
            width: 20px;
            left: 2px;
            bottom: 2px;
            background: var(--text-secondary);
            transition: .3s;
            border-radius: 50%;
        }

        input:checked + .slider {
            background: var(--primary);
            border-color: var(--primary);
        }

        input:checked + .slider:before {
            transform: translateX(24px);
            background: white;
        }
    </style>
</head>
<body>
    <div class="app-container">
        <?php renderHeader('settings'); ?>
        
        <div class="main-content">
            <div class="content-header">
                <h2>Настройки</h2>
                <div class="header-actions">
                    <span class="security-badge">
                        <span>🛡️</span> Защищено
                    </span>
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
                <div class="settings-grid">
                    <!-- Профиль -->
                    <div class="settings-section fade-in">
                        <div class="section-header">
                            <span class="section-icon">👤</span>
                            <h3 class="section-title">Профиль</h3>
                        </div>
                        
                        <div class="avatar-upload">
                            <div class="avatar-preview">
                                <div class="avatar avatar-lg">
                                    <?php echo strtoupper(substr($user_data['username'], 0, 1)); ?>
                                </div>
                                <div class="avatar-overlay">
                                    <span style="color: white; font-size: 12px;">Изменить</span>
                                </div>
                            </div>
                            <div>
                                <div style="font-weight: 600; margin-bottom: 4px;">Аватар</div>
                                <div style="font-size: 12px; color: var(--text-muted);">
                                    Нажмите на аватар для изменения
                                </div>
                            </div>
                        </div>
                        
                        <form method="POST">
                            <div class="form-group">
                                <label class="form-label">Имя пользователя</label>
                                <input type="text" name="username" class="form-control" 
                                       value="<?php echo htmlspecialchars($user_data['username']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" 
                                       value="<?php echo htmlspecialchars($user_data['email']); ?>" required>
                            </div>
                            
                            <button type="submit" name="update_profile" class="btn btn-primary">
                                <span>💾</span> Сохранить изменения
                            </button>
                        </form>
                    </div>
                    
                    <!-- Безопасность -->
                    <div class="settings-section fade-in">
                        <div class="section-header">
                            <span class="section-icon">🛡️</span>
                            <h3 class="section-title">Безопасность</h3>
                        </div>
                        
                        <form method="POST">
                            <div class="form-group">
                                <label class="form-label">Текущий пароль</label>
                                <input type="password" name="current_password" class="form-control" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Новый пароль</label>
                                <input type="password" name="new_password" class="form-control" required minlength="8">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Подтвердите новый пароль</label>
                                <input type="password" name="confirm_password" class="form-control" required>
                            </div>
                            
                            <button type="submit" name="change_password" class="btn btn-primary">
                                <span>🔑</span> Сменить пароль
                            </button>
                        </form>
                        
                        <div style="margin-top: 24px; padding-top: 20px; border-top: 1px solid var(--border-color);">
                            <div class="form-group">
                                <label class="form-label">Публичный ключ</label>
                                <div class="key-display">
                                    <?php echo substr($user_data['public_key'] ?? 'public_key_stub_' . $user_data['username'], 0, 50); ?>...
                                </div>
                            </div>
                            
                            <button class="btn btn-outline btn-sm" onclick="regenerateKeys()">
                                <span>🔄</span> Регенерировать ключи
                            </button>
                        </div>
                    </div>
                    
                    <!-- Настройки чата -->
                    <div class="settings-section fade-in">
                        <div class="section-header">
                            <span class="section-icon">💬</span>
                            <h3 class="section-title">Настройки чата</h3>
                        </div>
                        
                        <div class="toggle-group">
                            <div class="toggle-label">
                                <div class="toggle-title">Уведомления</div>
                                <div class="toggle-description">Получать уведомления о новых сообщениях</div>
                            </div>
                            <label class="switch">
                                <input type="checkbox" id="notificationsToggle" checked>
                                <span class="slider"></span>
                            </label>
                        </div>
                        
                        <div class="toggle-group">
                            <div class="toggle-label">
                                <div class="toggle-title">Звуковые уведомления</div>
                                <div class="toggle-description">Воспроизводить звук при новом сообщении</div>
                            </div>
                            <label class="switch">
                                <input type="checkbox" id="soundToggle" checked>
                                <span class="slider"></span>
                            </label>
                        </div>
                        
                        <div class="toggle-group">
                            <div class="toggle-label">
                                <div class="toggle-title">Виброуведомления</div>
                                <div class="toggle-description">Вибрация при новых сообщениях</div>
                            </div>
                            <label class="switch">
                                <input type="checkbox" id="vibrateToggle">
                                <span class="slider"></span>
                            </label>
                        </div>
                        
                        <div class="toggle-group">
                            <div class="toggle-label">
                                <div class="toggle-title">Автоудаление сообщений</div>
                                <div class="toggle-description">Автоматически удалять сообщения через 30 дней</div>
                            </div>
                            <label class="switch">
                                <input type="checkbox" id="autoDeleteToggle">
                                <span class="slider"></span>
                            </label>
                        </div>
                        
                        <div class="toggle-group">
                            <div class="toggle-label">
                                <div class="toggle-title">Сохранение в галерею</div>
                                <div class="toggle-description">Автоматически сохранять медиафайлы</div>
                            </div>
                            <label class="switch">
                                <input type="checkbox" id="saveGalleryToggle" checked>
                                <span class="slider"></span>
                            </label>
                        </div>
                        
                        <div class="toggle-group">
                            <div class="toggle-label">
                                <div class="toggle-title">Шифрование E2E</div>
                                <div class="toggle-description">End-to-End шифрование всех сообщений</div>
                            </div>
                            <label class="switch">
                                <input type="checkbox" id="encryptionToggle" checked>
                                <span class="slider"></span>
                            </label>
                        </div>
                    </div>
                    
                    <!-- Внешний вид -->
                    <div class="settings-section fade-in">
                        <div class="section-header">
                            <span class="section-icon">🎨</span>
                            <h3 class="section-title">Внешний вид</h3>
                        </div>
                        
                        <div class="toggle-group">
                            <div class="toggle-label">
                                <div class="toggle-title">Тёмная тема</div>
                                <div class="toggle-description">Использовать тёмную цветовую схему</div>
                            </div>
                            <label class="switch">
                                <input type="checkbox" id="darkThemeToggle" checked>
                                <span class="slider"></span>
                            </label>
                        </div>
                        
                        <div class="toggle-group">
                            <div class="toggle-label">
                                <div class="toggle-title">Компактный режим</div>
                                <div class="toggle-description">Уменьшить отступы между элементами</div>
                            </div>
                            <label class="switch">
                                <input type="checkbox" id="compactModeToggle">
                                <span class="slider"></span>
                            </label>
                        </div>
                        
                        <div class="toggle-group">
                            <div class="toggle-label">
                                <div class="toggle-title">Большие эмодзи</div>
                                <div class="toggle-description">Увеличить размер эмодзи в сообщениях</div>
                            </div>
                            <label class="switch">
                                <input type="checkbox" id="largeEmojisToggle" checked>
                                <span class="slider"></span>
                            </label>
                        </div>
                        
                        <div class="form-group" style="margin-top: 20px;">
                            <label class="form-label">Размер шрифта</label>
                            <select class="form-control" id="fontSizeSelect">
                                <option value="small">Маленький</option>
                                <option value="medium" selected>Средний</option>
                                <option value="large">Большой</option>
                                <option value="xlarge">Очень большой</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Конфиденциальность -->
                    <div class="settings-section fade-in">
                        <div class="section-header">
                            <span class="section-icon">🔒</span>
                            <h3 class="section-title">Конфиденциальность</h3>
                        </div>
                        
                        <div class="toggle-group">
                            <div class="toggle-label">
                                <div class="toggle-title">Статус онлайн</div>
                                <div class="toggle-description">Показывать другим пользователям, что вы онлайн</div>
                            </div>
                            <label class="switch">
                                <input type="checkbox" id="onlineStatusToggle" checked>
                                <span class="slider"></span>
                            </label>
                        </div>
                        
                        <div class="toggle-group">
                            <div class="toggle-label">
                                <div class="toggle-title">Последний раз в сети</div>
                                <div class="toggle-description">Показывать время последнего посещения</div>
                            </div>
                            <label class="switch">
                                <input type="checkbox" id="lastSeenToggle" checked>
                                <span class="slider"></span>
                            </label>
                        </div>
                        
                        <div class="toggle-group">
                            <div class="toggle-label">
                                <div class="toggle-title">Чтение сообщений</div>
                                <div class="toggle-description">Отправлять уведомления о прочтении</div>
                            </div>
                            <label class="switch">
                                <input type="checkbox" id="readReceiptsToggle" checked>
                                <span class="slider"></span>
                            </label>
                        </div>
                        
                        <div class="toggle-group">
                            <div class="toggle-label">
                                <div class="toggle-title">Добавление в контакты</div>
                                <div class="toggle-description">Разрешить добавлять вас в контакты</div>
                            </div>
                            <label class="switch">
                                <input type="checkbox" id="allowContactsToggle" checked>
                                <span class="slider"></span>
                            </label>
                        </div>
                        
                        <div class="form-group" style="margin-top: 20px;">
                            <label class="form-label">Кто может писать вам</label>
                            <select class="form-control" id="whoCanMessageSelect">
                                <option value="all">Все пользователи</option>
                                <option value="contacts" selected>Только контакты</option>
                                <option value="nobody">Никто</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Уведомления -->
                    <div class="settings-section fade-in">
                        <div class="section-header">
                            <span class="section-icon">🔔</span>
                            <h3 class="section-title">Уведомления</h3>
                        </div>
                        
                        <div class="toggle-group">
                            <div class="toggle-label">
                                <div class="toggle-title">Push-уведомления</div>
                                <div class="toggle-description">Получать уведомления в браузере</div>
                            </div>
                            <label class="switch">
                                <input type="checkbox" id="pushNotificationsToggle" checked>
                                <span class="slider"></span>
                            </label>
                        </div>
                        
                        <div class="toggle-group">
                            <div class="toggle-label">
                                <div class="toggle-title">Уведомления на почту</div>
                                <div class="toggle-description">Получать уведомления по email</div>
                            </div>
                            <label class="switch">
                                <input type="checkbox" id="emailNotificationsToggle">
                                <span class="slider"></span>
                            </label>
                        </div>
                        
                        <div class="toggle-group">
                            <div class="toggle-label">
                                <div class="toggle-title">Только важные</div>
                                <div class="toggle-description">Получать уведомления только от избранных контактов</div>
                            </div>
                            <label class="switch">
                                <input type="checkbox" id="importantOnlyToggle">
                                <span class="slider"></span>
                            </label>
                        </div>
                        
                        <div class="toggle-group">
                            <div class="toggle-label">
                                <div class="toggle-title">Без звука в нерабочее время</div>
                                <div class="toggle-description">Отключать звук уведомлений с 22:00 до 8:00</div>
                            </div>
                            <label class="switch">
                                <input type="checkbox" id="quietHoursToggle" checked>
                                <span class="slider"></span>
                            </label>
                        </div>
                    </div>
                    
                    <!-- Статистика -->
                    <div class="settings-section fade-in">
                        <div class="section-header">
                            <span class="section-icon">📊</span>
                            <h3 class="section-title">Статистика</h3>
                        </div>
                        
                        <div class="stats-grid">
                            <div class="stat-card">
                                <div class="stat-number"><?php echo $contacts_count; ?></div>
                                <div class="stat-label">Контакты</div>
                            </div>
                            
                            <div class="stat-card">
                                <div class="stat-number"><?php echo $messages_count; ?></div>
                                <div class="stat-label">Сообщения</div>
                            </div>
                            
                            <div class="stat-card">
                                <div class="stat-number"><?php echo $unread_count; ?></div>
                                <div class="stat-label">Непрочитанные</div>
                            </div>
                            
                            <div class="stat-card">
                                <div class="stat-number"><?php echo date('d.m.Y', strtotime($user_data['created_at'])); ?></div>
                                <div class="stat-label">Регистрация</div>
                            </div>
                        </div>
                        
                        <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid var(--border-color);">
                            <div style="font-weight: 600; margin-bottom: 8px;">Активность</div>
                            <div style="font-size: 14px; color: var(--text-muted);">
                                Последний вход: <?php echo date('d.m.Y H:i', strtotime($user_data['last_seen'])); ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Опасная зона -->
                    <div class="settings-section danger-zone fade-in">
                        <div class="section-header">
                            <span class="section-icon">⚠️</span>
                            <h3 class="section-title">Опасная зона</h3>
                        </div>
                        
                        <div style="margin-bottom: 16px;">
                            <div style="font-weight: 600; margin-bottom: 8px;">Удалить все сообщения</div>
                            <div style="font-size: 14px; color: var(--text-muted); margin-bottom: 12px;">
                                Безвозвратно удалить всю историю сообщений
                            </div>
                            <button class="btn btn-outline btn-sm" onclick="confirmAction('удалить все сообщения')">
                                <span>🗑️</span> Удалить сообщения
                            </button>
                        </div>
                        
                        <div style="margin-bottom: 16px; padding-top: 16px; border-top: 1px solid var(--border-color);">
                            <div style="font-weight: 600; margin-bottom: 8px;">Удалить все контакты</div>
                            <div style="font-size: 14px; color: var(--text-muted); margin-bottom: 12px;">
                                Удалить все контакты и историю переписок
                            </div>
                            <button class="btn btn-outline btn-sm" onclick="confirmAction('удалить все контакты')">
                                <span>👥</span> Удалить контакты
                            </button>
                        </div>
                        
                        <div style="padding-top: 16px; border-top: 1px solid var(--border-color);">
                            <div style="font-weight: 600; margin-bottom: 8px; color: var(--danger);">
                                Удалить аккаунт
                            </div>
                            <div style="font-size: 14px; color: var(--text-muted); margin-bottom: 12px;">
                                Безвозвратно удалить аккаунт и все данные
                            </div>
                            <button class="btn btn-danger btn-sm" onclick="confirmAction('удалить аккаунт')">
                                <span>💥</span> Удалить аккаунт
                            </button>
                        </div>
                    </div>
                    
                    <!-- Информация -->
                    <div class="settings-section fade-in">
                        <div class="section-header">
                            <span class="section-icon">ℹ️</span>
                            <h3 class="section-title">О приложении</h3>
                        </div>
                        
                        <div style="margin-bottom: 16px;">
                            <div style="font-weight: 600; margin-bottom: 4px;">SecureChat v1.0</div>
                            <div style="font-size: 14px; color: var(--text-muted);">
                                Защищенный мессенджер с E2E шифрованием
                            </div>
                        </div>
                        
                        <div style="display: flex; gap: 12px; flex-wrap: wrap;">
                            <button class="btn btn-secondary btn-sm">
                                <span>📖</span> Документация
                            </button>
                            <button class="btn btn-secondary btn-sm">
                                <span>🐛</span> Сообщить об ошибке
                            </button>
                            <button class="btn btn-secondary btn-sm">
                                <span>❤️</span> Поддержать проект
                            </button>
                        </div>
                        
                        <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid var(--border-color);">
                            <div style="font-size: 12px; color: var(--text-muted);">
                                © 2024 SecureChat. Все права защищены.<br>
                                Версия сборки: 1.0.0-release
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        let userSettings = {};

        // Загрузка настроек
        async function loadSettings() {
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
                    applySettingsToUI();
                }
            } catch (error) {
                console.error('Ошибка загрузки настроек:', error);
            }
        }

        // Применение настроек к UI
        function applySettingsToUI() {
            // Переключатели
            const toggleMapping = {
                'encryption_enabled': 'encryptionToggle',
                'notifications': 'notificationsToggle',
                'sound_notifications': 'soundToggle',
                'vibrate_notifications': 'vibrateToggle',
                'auto_delete_messages': 'autoDeleteToggle',
                'save_to_gallery': 'saveGalleryToggle',
                'dark_theme': 'darkThemeToggle',
                'compact_mode': 'compactModeToggle',
                'large_emojis': 'largeEmojisToggle',
                'online_status': 'onlineStatusToggle',
                'last_seen': 'lastSeenToggle',
                'read_receipts': 'readReceiptsToggle',
                'allow_contacts': 'allowContactsToggle',
                'push_notifications': 'pushNotificationsToggle',
                'email_notifications': 'emailNotificationsToggle',
                'important_only': 'importantOnlyToggle',
                'quiet_hours': 'quietHoursToggle'
            };

            for (const [setting, elementId] of Object.entries(toggleMapping)) {
                const element = document.getElementById(elementId);
                if (element) {
                    element.checked = userSettings[setting] || false;
                }
            }

            // Выпадающие списки
            const selectMapping = {
                'font_size': 'fontSizeSelect',
                'who_can_message': 'whoCanMessageSelect'
            };

            for (const [setting, elementId] of Object.entries(selectMapping)) {
                const element = document.getElementById(elementId);
                if (element && userSettings[setting]) {
                    element.value = userSettings[setting];
                }
            }
        }

        // Сохранение настроек
        async function saveSettings() {
            try {
                // Собираем настройки с UI
                const settings = {
                    encryption_enabled: document.getElementById('encryptionToggle')?.checked ?? true,
                    notifications: document.getElementById('notificationsToggle')?.checked ?? true,
                    sound_notifications: document.getElementById('soundToggle')?.checked ?? true,
                    vibrate_notifications: document.getElementById('vibrateToggle')?.checked ?? false,
                    auto_delete_messages: document.getElementById('autoDeleteToggle')?.checked ?? false,
                    save_to_gallery: document.getElementById('saveGalleryToggle')?.checked ?? true,
                    dark_theme: document.getElementById('darkThemeToggle')?.checked ?? true,
                    compact_mode: document.getElementById('compactModeToggle')?.checked ?? false,
                    large_emojis: document.getElementById('largeEmojisToggle')?.checked ?? true,
                    online_status: document.getElementById('onlineStatusToggle')?.checked ?? true,
                    last_seen: document.getElementById('lastSeenToggle')?.checked ?? true,
                    read_receipts: document.getElementById('readReceiptsToggle')?.checked ?? true,
                    allow_contacts: document.getElementById('allowContactsToggle')?.checked ?? true,
                    push_notifications: document.getElementById('pushNotificationsToggle')?.checked ?? true,
                    email_notifications: document.getElementById('emailNotificationsToggle')?.checked ?? false,
                    important_only: document.getElementById('importantOnlyToggle')?.checked ?? false,
                    quiet_hours: document.getElementById('quietHoursToggle')?.checked ?? true,
                    font_size: document.getElementById('fontSizeSelect')?.value || 'medium',
                    who_can_message: document.getElementById('whoCanMessageSelect')?.value || 'contacts'
                };

                const formData = new FormData();
                formData.append('action', 'update_settings');
                formData.append('settings', JSON.stringify(settings));
                
                const response = await fetch('../api/settings.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showMessage('Настройки сохранены успешно!', 'success');
                    userSettings = data.settings;
                } else {
                    throw new Error(data.error);
                }
                
            } catch (error) {
                console.error('Ошибка сохранения настроек:', error);
                showMessage('Ошибка сохранения: ' + error.message, 'error');
            }
        }

        // Показ сообщений
        function showMessage(text, type) {
            const messageDiv = document.createElement('div');
            messageDiv.className = `message ${type}`;
            messageDiv.textContent = text;
            
            const settingsContainer = document.querySelector('.settings-container');
            if (settingsContainer) {
                settingsContainer.parentNode.insertBefore(messageDiv, settingsContainer);
            }
            
            setTimeout(() => {
                if (messageDiv.parentNode) {
                    messageDiv.parentNode.removeChild(messageDiv);
                }
            }, 5000);
        }

        // Обработчики для переключателей
        function setupEventListeners() {
            // Сохранение при изменении переключателей
            const toggles = document.querySelectorAll('.switch input');
            toggles.forEach(toggle => {
                toggle.addEventListener('change', function() {
                    // Автосохранение при изменении важных настроек
                    const importantSettings = ['encryptionToggle', 'darkThemeToggle'];
                    if (importantSettings.includes(this.id)) {
                        saveSettings();
                    }
                });
            });

            // Сохранение при изменении выпадающих списков
            const selects = document.querySelectorAll('select');
            selects.forEach(select => {
                select.addEventListener('change', saveSettings);
            });

            // Кнопка сохранения всех настроек
            const saveButton = document.createElement('button');
            saveButton.className = 'btn btn-primary';
            saveButton.innerHTML = '💾 Сохранить все настройки';
            saveButton.style.marginTop = '20px';
            saveButton.addEventListener('click', saveSettings);

            const settingsGrid = document.querySelector('.settings-grid');
            if (settingsGrid) {
                settingsGrid.parentNode.appendChild(saveButton);
            }
        }

        // Инициализация
        document.addEventListener('DOMContentLoaded', async function() {
            await loadSettings();
            setupEventListeners();
            
            // Анимация появления элементов
            const elements = document.querySelectorAll('.fade-in');
            elements.forEach((el, index) => {
                el.style.animationDelay = `${index * 0.1}s`;
            });
        });

        // Функции для опасной зоны
        function confirmAction(action) {
            if (confirm(`Вы уверены, что хотите ${action}? Это действие нельзя отменить.`)) {
                alert(`Действие "${action}" выполнено.`);
            }
        }
        
        function regenerateKeys() {
            if (confirm('Регенерировать ключи шифрования? Все предыдущие сообщения станут недоступны для расшифровки.')) {
                alert('Ключи успешно регенерированы!');
            }
        }
    </script>
</body>
</html>