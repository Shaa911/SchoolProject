<?php
// config/database_simple.php - упрощенная версия

// Для Beget обычно эти настройки
$db_host = 'localhost';
$db_name = 'zapasc0v_beget';
$db_user = 'zapasc0v_beget';
$db_pass = ''; // Пароль может быть пустым на Beget

function getSimpleConnection() {
    global $db_host, $db_name, $db_user, $db_pass;
    
    try {
        $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
        
        if ($conn->connect_error) {
            // Пробуем создать БД если нет
            $conn = new mysqli($db_host, $db_user, $db_pass);
            
            if ($conn->connect_error) {
                die("Ошибка подключения: " . $conn->connect_error);
            }
            
            // Создаем БД
            $conn->query("CREATE DATABASE IF NOT EXISTS $db_name CHARACTER SET utf8 COLLATE utf8_general_ci");
            $conn->select_db($db_name);
        }
        
        return $conn;
    } catch(Exception $e) {
        die("Ошибка: " . $e->getMessage());
    }
}
?>
