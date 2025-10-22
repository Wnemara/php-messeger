<?php
// secure_messenger/pages/logout.php
session_start();

// Удаляем все данные сессии
$_SESSION = array();

// Удаляем куки сессии
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Уничтожаем сессию
session_destroy();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Выход - SecureChat</title>
    <link rel="stylesheet" href="../assets/css/unified.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-box">
            <div class="auth-header">
                <h1 class="auth-logo">SecureChat</h1>
                <p class="auth-subtitle">Вы вышли из системы</p>
            </div>

            <div style="text-align: center; margin: 32px 0;">
                <div style="font-size: 64px; margin-bottom: 20px;">👋</div>
                <h3 style="margin-bottom: 16px; color: var(--text-primary);">До встречи!</h3>
                <p style="color: var(--text-muted); margin-bottom: 24px;">
                    Вы успешно вышли из своей учетной записи.
                </p>
            </div>

            <div style="display: flex; gap: 12px;">
                <a href="login.php" class="btn btn-primary" style="flex: 1;">
                    <span>🔐</span> Войти снова
                </a>
                <a href="../" class="btn btn-secondary" style="flex: 1;">
                    <span>🏠</span> На главную
                </a>
            </div>

            <div class="auth-features">
                <div class="auth-feature">
                    <div class="auth-feature-icon">🔄</div>
                    <span>Безопасный выход</span>
                </div>
                <div class="auth-feature">
                    <div class="auth-feature-icon">🔒</div>
                    <span>Сессия завершена</span>
                </div>
                <div class="auth-feature">
                    <div class="auth-feature-icon">⏳</div>
                    <span>Данные очищены</span>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Автоматическое перенаправление через 5 секунд
        setTimeout(() => {
            window.location.href = 'login.php';
        }, 5000);
    </script>
</body>
</html>