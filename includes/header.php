<?php
// secure_messenger/includes/header.php

function getUnreadCount($user_id) {
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT COUNT(*) as unread_count FROM messages WHERE receiver_id = ? AND is_read = FALSE");
        $stmt->execute([$user_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['unread_count'] ?? 0;
    } catch (Exception $e) {
        return 0;
    }
}

function renderHeader($current_page = 'chat') {
    $current_user_id = $_SESSION['user_id'] ?? null;
    $current_username = $_SESSION['username'] ?? 'Гость';
    $unread_count = $current_user_id ? getUnreadCount($current_user_id) : 0;
    ?>
    <div class="sidebar">
        <div class="sidebar-header">
            <h1>SecureChat</h1>
            <div class="user-info">
                <div class="status-indicator"></div>
                <?php echo htmlspecialchars($current_username); ?>
            </div>
        </div>
        
        <nav class="sidebar-nav">
            <a href="chat.php" class="nav-item <?php echo $current_page === 'chat' ? 'active' : ''; ?>">
                <span class="nav-icon">💬</span>
                <span class="nav-text">Чаты</span>
                <?php if ($unread_count > 0): ?>
                    <span class="nav-badge"><?php echo $unread_count; ?></span>
                <?php endif; ?>
            </a>
            
            <a href="contacts.php" class="nav-item <?php echo $current_page === 'contacts' ? 'active' : ''; ?>">
                <span class="nav-icon">👥</span>
                <span class="nav-text">Контакты</span>
            </a>
            
            <a href="settings.php" class="nav-item <?php echo $current_page === 'settings' ? 'active' : ''; ?>">
                <span class="nav-icon">⚙️</span>
                <span class="nav-text">Настройки</span>
            </a>
            
            <div style="flex: 1;"></div>
            
            <a href="logout.php" class="nav-item">
                <span class="nav-icon">🚪</span>
                <span class="nav-text">Выйти</span>
            </a>
        </nav>
    </div>
    <?php
}
?>