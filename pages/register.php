<?php
// secure_messenger/pages/register.php
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: chat.php');
    exit;
}

$error = $_GET['error'] ?? '';
$success = $_GET['success'] ?? '';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация - SecureChat</title>
    <link rel="stylesheet" href="../assets/css/unified.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-box">
            <div class="auth-header">
                <h1 class="auth-logo">SecureChat</h1>
                <p class="auth-subtitle">Создайте новый аккаунт</p>
            </div>

            <!-- Сообщения -->
            <?php if ($success): ?>
                <div class="message success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="message error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form id="registerForm" class="auth-form">
                <div class="form-group">
                    <label class="form-label">Имя пользователя</label>
                    <input type="text" id="username" name="username" class="form-control" 
                           placeholder="Придумайте уникальное имя" required minlength="3" maxlength="50">
                    <div class="error-message" id="usernameError" style="color: var(--danger); font-size: 12px; margin-top: 5px;"></div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Email адрес</label>
                    <input type="email" id="email" name="email" class="form-control" 
                           placeholder="your@email.com" required>
                    <div class="error-message" id="emailError" style="color: var(--danger); font-size: 12px; margin-top: 5px;"></div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Пароль</label>
                    <input type="password" id="password" name="password" class="form-control" 
                           placeholder="Не менее 8 символов" required minlength="8">
                    <div class="password-strength">
                        <span id="passwordText">Надежность пароля</span>
                        <div class="strength-bar">
                            <div class="strength-fill" id="passwordStrength"></div>
                        </div>
                    </div>
                    <div class="error-message" id="passwordError" style="color: var(--danger); font-size: 12px; margin-top: 5px;"></div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Подтверждение пароля</label>
                    <input type="password" id="confirmPassword" name="confirmPassword" class="form-control" 
                           placeholder="Повторите пароль" required>
                    <div class="error-message" id="confirmPasswordError" style="color: var(--danger); font-size: 12px; margin-top: 5px;"></div>
                </div>

                <button type="submit" class="btn btn-primary auth-btn">
                    <span>🚀</span> Создать аккаунт
                </button>
            </form>

            <div class="auth-footer">
                <p>Уже есть аккаунт? <a href="login.php" class="auth-link">Войдите в систему</a></p>
            </div>

            <div class="auth-features">
                <div class="auth-feature">
                    <div class="auth-feature-icon">🛡️</div>
                    <span>Защищённые сообщения</span>
                </div>
                <div class="auth-feature">
                    <div class="auth-feature-icon">🔑</div>
                    <span>Приватные ключи</span>
                </div>
                <div class="auth-feature">
                    <div class="auth-feature-icon">🌙</div>
                    <span>Тёмная тема</span>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('registerForm');
            const passwordInput = document.getElementById('password');
            const confirmPasswordInput = document.getElementById('confirmPassword');
            const passwordStrength = document.getElementById('passwordStrength');
            const passwordText = document.getElementById('passwordText');

            // Проверка сложности пароля
            passwordInput.addEventListener('input', function() {
                checkPasswordStrength(this.value);
                validatePasswordMatch();
            });

            // Проверка совпадения паролей
            confirmPasswordInput.addEventListener('input', validatePasswordMatch);

            // Отправка формы
            form.addEventListener('submit', async function(e) {
                e.preventDefault();
                
                if (!validateForm()) {
                    return;
                }

                const formData = new FormData(this);
                formData.append('action', 'register');
                
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                
                try {
                    // Показываем индикатор загрузки
                    submitBtn.innerHTML = '<span>⏳</span> Регистрация...';
                    submitBtn.disabled = true;
                    
                    const response = await fetch('../api/auth.php', {
                        method: 'POST',
                        body: formData
                    });
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        showMessage('Регистрация успешна! Перенаправление...', 'success');
                        setTimeout(() => {
                            window.location.href = 'login.php?success=Регистрация успешна. Теперь войдите в систему.';
                        }, 2000);
                    } else {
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

            function checkPasswordStrength(password) {
                let strength = 0;
                let text = 'Слабый';
                let className = 'strength-weak';
                
                if (password.length >= 8) strength++;
                if (password.match(/[a-z]+/)) strength++;
                if (password.match(/[A-Z]+/)) strength++;
                if (password.match(/[0-9]+/)) strength++;
                if (password.match(/[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]+/)) strength++;
                
                switch(strength) {
                    case 0:
                    case 1:
                    case 2:
                        text = 'Слабый';
                        className = 'strength-weak';
                        break;
                    case 3:
                    case 4:
                        text = 'Средний';
                        className = 'strength-medium';
                        break;
                    case 5:
                        text = 'Сильный';
                        className = 'strength-strong';
                        break;
                }
                
                if (password.length > 0) {
                    passwordText.textContent = text;
                    passwordStrength.className = 'strength-fill ' + className;
                } else {
                    passwordText.textContent = 'Надежность пароля';
                    passwordStrength.className = 'strength-fill';
                }
            }

            function validatePasswordMatch() {
                const password = passwordInput.value;
                const confirmPassword = confirmPasswordInput.value;
                const errorElement = document.getElementById('confirmPasswordError');
                
                if (password !== confirmPassword && confirmPassword.length > 0) {
                    showError(errorElement, 'Пароли не совпадают');
                    return false;
                } else {
                    hideError(errorElement);
                    return true;
                }
            }

            function validateForm() {
                const username = document.getElementById('username').value.trim();
                const email = document.getElementById('email').value.trim();
                const password = passwordInput.value;
                
                let isValid = true;

                // Валидация имени пользователя
                if (username.length < 3) {
                    showError(document.getElementById('usernameError'), 'Имя пользователя должно содержать минимум 3 символа');
                    isValid = false;
                } else {
                    hideError(document.getElementById('usernameError'));
                }

                // Валидация email
                if (!isValidEmail(email)) {
                    showError(document.getElementById('emailError'), 'Введите корректный email адрес');
                    isValid = false;
                } else {
                    hideError(document.getElementById('emailError'));
                }

                // Валидация пароля
                if (password.length < 8) {
                    showError(document.getElementById('passwordError'), 'Пароль должен содержать минимум 8 символов');
                    isValid = false;
                } else {
                    hideError(document.getElementById('passwordError'));
                }

                // Валидация подтверждения пароля
                if (!validatePasswordMatch()) {
                    isValid = false;
                }

                return isValid;
            }

            function isValidEmail(email) {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                return emailRegex.test(email);
            }

            function showError(element, message) {
                element.textContent = message;
                element.style.display = 'block';
            }

            function hideError(element) {
                element.textContent = '';
                element.style.display = 'none';
            }

            function showMessage(message, type) {
                const messageDiv = document.createElement('div');
                messageDiv.className = `message ${type}`;
                messageDiv.textContent = message;
                
                const authHeader = document.querySelector('.auth-header');
                authHeader.parentNode.insertBefore(messageDiv, authHeader.nextSibling);
                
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
            if (urlParams.has('success')) {
                showMessage(urlParams.get('success'), 'success');
            }
        });
    </script>
</body>
</html>