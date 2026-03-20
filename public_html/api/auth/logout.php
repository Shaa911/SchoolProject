<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

session_start();

$sessions_file = __DIR__ . '/../../users/sessions.json';
$log_file = __DIR__ . '/../../data/auth.log';

// Удаляем сессию из cookie
if (isset($_COOKIE['admin_session'])) {
    $session_id = $_COOKIE['admin_session'];
    
    // Удаляем из файла сессий если он существует
    if (file_exists($sessions_file)) {
        $sessions = json_decode(file_get_contents($sessions_file), true);
        
        if ($sessions !== null) {
            $new_sessions = array_filter($sessions, function($session) use ($session_id) {
                return $session['id'] !== $session_id;
            });
            
            file_put_contents($sessions_file, json_encode(array_values($new_sessions), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
    }
    
    // Удаляем cookie
    setcookie('admin_session', '', time() - 3600, '/');
}

// Уничтожаем сессию PHP
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $username = $_SESSION['username'] ?? 'unknown';
    
    // Логируем выход
    file_put_contents($log_file, date('Y-m-d H:i:s') . " [LOGOUT] Выход пользователя: $username (ID: $user_id)\n", FILE_APPEND);
}

session_destroy();
$_SESSION = [];

echo json_encode([
    'success' => true,
    'message' => 'Вы успешно вышли из системы'
]);
