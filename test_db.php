<?php
// secure_messenger/test_db.php
echo "<h1>Тест подключения к базе данных</h1>";

try {
    require_once 'includes/config.php';
    $db = getDB();
    echo "<p style='color: green;'>✅ База данных подключена успешно!</p>";
    
    // Проверяем таблицы
    $stmt = $db->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<h3>Таблицы в базе данных:</h3>";
    echo "<ul>";
    foreach ($tables as $table) {
        echo "<li>{$table}</li>";
    }
    echo "</ul>";
    
    // Проверяем пользователей
    $stmt = $db->query("SELECT COUNT(*) as user_count FROM users");
    $userCount = $stmt->fetch()['user_count'];
    echo "<p>Пользователей в системе: {$userCount}</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Ошибка: " . $e->getMessage() . "</p>";
}
?>