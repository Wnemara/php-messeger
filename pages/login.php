<?php
// secure_messenger/pages/login.php
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: chat.php');
    exit;
}

$message = $_GET['message'] ?? '';
$error = $_GET['error'] ?? '';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход - SecureChat</title>
    <link rel="stylesheet" href="../assets/css/unified.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-box">
            <div class="auth-header">
                <h1 class="auth-logo">SecureChat</h1>
                <p class="auth-subtitle">Войдите в свой аккаунт</p>
            </div>

            <!-- Сообщения -->
            <?php if ($message): ?>
                <div class="message success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="message error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form id="loginForm" class="auth-form">
                <div class="form-group">
                    <label class="form-label">Имя пользователя</label>
                    <input type="text" name="username" class="form-control" 
                           placeholder="Введите ваше имя пользователя" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Пароль</label>
                    <input type="password" name="password" class="form-control" 
                           placeholder="Введите ваш пароль" required>
                </div>

                <button type="submit" class="btn btn-primary auth-btn">
                    <span>🔐</span> Войти в аккаунт
                </button>
            </form>

            <div class="auth-footer">
                <p>Ещё нет аккаунта? <a href="register.php" class="auth-link">Зарегистрируйтесь</a></p>
            </div>

            <div class="auth-features">
                <div class="auth-feature">
                    <div class="auth-feature-icon">🔒</div>
                    <span>End-to-End шифрование</span>
                </div>
                <div class="auth-feature">
                    <div class="auth-feature-icon">⚡</div>
                    <span>Быстрые сообщения</span>
                </div>
                <div class="auth-feature">
                    <div class="auth-feature-icon">🌐</div>
                    <span>Доступно везде</span>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('loginForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            formData.append('action', 'login');
            
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            
            try {
                // Показываем индикатор загрузки
                submitBtn.innerHTML = '<span>⏳</span> Вход...';
                submitBtn.disabled = true;
                
                const response = await fetch('../api/auth.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    // Успешный вход - перенаправляем
                    window.location.href = 'chat.php';
                } else {
                    // Показываем ошибку
                    showMessage(data.error, 'error');
                }
            } catch (error) {
                showMessage('Ошибка сети. Проверьте подключение к интернету.', 'error');
            } finally {
                // Восстанавливаем кнопку
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        });

        function showMessage(message, type) {
            // Создаем элемент сообщения
            const messageDiv = document.createElement('div');
            messageDiv.className = `message ${type}`;
            messageDiv.textContent = message;
            
            // Вставляем после заголовка
            const authHeader = document.querySelector('.auth-header');
            authHeader.parentNode.insertBefore(messageDiv, authHeader.nextSibling);
            
            // Удаляем через 5 секунд
            setTimeout(() => {
                if (messageDiv.parentNode) {
                    messageDiv.parentNode.removeChild(messageDiv);
                }
            }, 5000);
        }

        // Обработка параметров URL
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('error')) {
            showMessage(urlParams.get('error'), 'error');
        }
        if (urlParams.has('message')) {
            showMessage(urlParams.get('message'), 'success');
        }
    </script>
</body>
</html>