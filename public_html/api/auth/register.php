<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$users_file = __DIR__ . '/../../users/users.json';
$log_file = __DIR__ . '/../../data/auth.log';

// Логируем запрос
file_put_contents($log_file, date('Y-m-d H:i:s') . " [REGISTER] Запрос получен\n", FILE_APPEND);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Метод не разрешен']);
    exit;
}

// Получаем данные
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$email = trim($_POST['email'] ?? '');
$fullname = trim($_POST['fullname'] ?? '');

// Валидация
$errors = [];

if (empty($username) || strlen($username) < 3) {
    $errors[] = 'Имя пользователя должно быть не менее 3 символов';
}

if (empty($password) || strlen($password) < 6) {
    $errors[] = 'Пароль должен быть не менее 6 символов';
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Некорректный email';
}

if (empty($fullname)) {
    $errors[] = 'Укажите ФИО';
}

if (!empty($errors)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit;
}

// Читаем существующих пользователей
$users = [];
if (file_exists($users_file)) {
    $content = file_get_contents($users_file);
    if ($content && trim($content) !== '') {
        $users = json_decode($content, true);
        if ($users === null) {
            $users = [];
        }
    }
}

// Проверяем, существует ли пользователь
foreach ($users as $user) {
    if ($user['username'] === $username) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Пользователь с таким именем уже существует']);
        exit;
    }
    if ($user['email'] === $email) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Пользователь с таким email уже существует']);
        exit;
    }
}

// Создаем нового пользователя
$new_user = [
    'id' => count($users) + 1,
    'username' => $username,
    'password' => password_hash($password, PASSWORD_DEFAULT),
    'email' => $email,
    'fullname' => $fullname,
    'role' => 'user', // По умолчанию обычный пользователь
    'created_at' => date('Y-m-d H:i:s'),
    'last_login' => null,
    'active' => true
];

// Добавляем пользователя
$users[] = $new_user;

// Сохраняем
if (file_put_contents($users_file, json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))) {
    // Логируем успех
    file_put_contents($log_file, date('Y-m-d H:i:s') . " [REGISTER] Создан пользователь: $username\n", FILE_APPEND);
    
    echo json_encode([
        'success' => true,
        'message' => 'Регистрация успешна',
        'user' => [
            'id' => $new_user['id'],
            'username' => $new_user['username'],
            'email' => $new_user['email'],
            'fullname' => $new_user['fullname'],
            'role' => $new_user['role']
        ]
    ]);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Ошибка сохранения данных']);
}
