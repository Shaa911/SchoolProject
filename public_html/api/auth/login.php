<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

session_start();

$users_file = __DIR__ . '/../../users/users.json';
$sessions_file = __DIR__ . '/../../users/sessions.json';
$log_file = __DIR__ . '/../../data/auth.log';

// Логируем запрос
file_put_contents($log_file, date('Y-m-d H:i:s') . " [LOGIN] Запрос получен\n", FILE_APPEND);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Метод не разрешен']);
    exit;
}

// Получаем данные
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$remember = isset($_POST['remember']);

// Валидация
if (empty($username) || empty($password)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Заполните все поля']);
    exit;
}

// Читаем пользователей
if (!file_exists($users_file)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Ошибка базы данных']);
    exit;
}

$content = file_get_contents($users_file);
$users = json_decode($content, true);

if ($users === null) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Ошибка чтения данных']);
    exit;
}

// Ищем пользователя
$found_user = null;
foreach ($users as $user) {
    if ($user['username'] === $username && $user['active']) {
        $found_user = $user;
        break;
    }
}

if (!$found_user) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Неверное имя пользователя или пароль']);
    exit;
}

// Проверяем пароль
if (!password_verify($password, $found_user['password'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Неверное имя пользователя или пароль']);
    exit;
}

// Читаем сессии
$sessions = [];
if (file_exists($sessions_file)) {
    $sessions_content = file_get_contents($sessions_file);
    if ($sessions_content && trim($sessions_content) !== '') {
        $sessions = json_decode($sessions_content, true);
        if ($sessions === null) {
            $sessions = [];
        }
    }
}

// Создаем сессию
$session_id = bin2hex(random_bytes(32));
$session_expires = $remember ? time() + (30 * 24 * 3600) : time() + (8 * 3600); // 30 дней или 8 часов

$new_session = [
    'id' => $session_id,
    'user_id' => $found_user['id'],
    'created_at' => date('Y-m-d H:i:s'),
    'expires_at' => date('Y-m-d H:i:s', $session_expires),
    'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
];

// Добавляем сессию
$sessions[] = $new_session;

// Сохраняем сессии
file_put_contents($sessions_file, json_encode($sessions, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

// Обновляем время последнего входа у пользователя
foreach ($users as &$user) {
    if ($user['id'] === $found_user['id']) {
        $user['last_login'] = date('Y-m-d H:i:s');
        break;
    }
}

// Сохраняем обновленных пользователей
file_put_contents($users_file, json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

// Логируем успешный вход
file_put_contents($log_file, date('Y-m-d H:i:s') . " [LOGIN] Успешный вход: $username (ID: {$found_user['id']})\n", FILE_APPEND);

// Устанавливаем cookie если нужно
if ($remember) {
    setcookie('admin_session', $session_id, $session_expires, '/', '', false, true);
} else {
    // Сессионная cookie
    setcookie('admin_session', $session_id, 0, '/', '', false, true);
}

// Устанавливаем сессию PHP
$_SESSION['user_id'] = $found_user['id'];
$_SESSION['username'] = $found_user['username'];
$_SESSION['role'] = $found_user['role'];

echo json_encode([
    'success' => true,
    'message' => 'Авторизация успешна',
    'user' => [
        'id' => $found_user['id'],
        'username' => $found_user['username'],
        'fullname' => $found_user['fullname'],
        'email' => $found_user['email'],
        'role' => $found_user['role']
    ],
    'session_id' => $session_id
]);
