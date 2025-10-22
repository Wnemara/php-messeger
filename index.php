<?php
// secure_messenger/index.php
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: pages/chat.php');
    exit;
} else {
    header('Location: pages/login.php');
    exit;
}
?>