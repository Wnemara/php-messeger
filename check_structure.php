<?php
// secure_messenger/check_structure.php
echo "<h1>Проверка структуры файлов</h1>";

$base_dir = __DIR__;
echo "<p>Базовая директория: $base_dir</p>";

$files_to_check = [
    'assets/css/modern.css',
    'includes/header.php', 
    'pages/settings.php',
    'pages/chat.php',
    'pages/contacts.php'
];

echo "<h2>Существующие файлы:</h2>";
echo "<ul>";
foreach ($files_to_check as $file) {
    $full_path = $base_dir . '/' . $file;
    if (file_exists($full_path)) {
        echo "<li style='color: green;'>✅ $file</li>";
    } else {
        echo "<li style='color: red;'>❌ $file - НЕ НАЙДЕН</li>";
    }
}
echo "</ul>";

// Проверим сессию
session_start();
echo "<h2>Информация о сессии:</h2>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";
?>