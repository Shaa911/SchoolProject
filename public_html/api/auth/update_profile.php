<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

session_start();

$users_file = __DIR__ . '/../../users/users.json';
$log_file = __DIR__ . '/../../data/auth.log';

// Проверяем авторизацию
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Требуется авторизация']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Метод не разрешен']);
    exit;
}

// Получаем данные
$user_id = $_SESSION['user_id'];
$fullname = trim($_POST['fullname'] ?? '');
$email = trim($_POST['email'] ?? '');
$current_password = $_POST['currentPassword'] ?? '';
$new_password = $_POST['newPassword'] ?? '';
$confirm_password = $_POST['confirmPassword'] ?? '';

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

// Находим текущего пользователя
$current_user_index = -1;
$current_user = null;

foreach ($users as $index => $user) {
    if ($user['id'] === $user_id) {
        $current_user_index = $index;
        $current_user = $user;
        break;
    }
}

if ($current_user_index === -1) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'Пользователь не найден']);
    exit;
}

// Валидация email
if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'error' => 'Некорректный email']);
    exit;
}

// Проверяем, не используется ли email другим пользователем
if (!empty($email)) {
    foreach ($users as $index => $user) {
        if ($user['id'] !== $user_id && $user['email'] === $email) {
            echo json_encode(['success' => false, 'error' => 'Этот email уже используется другим пользователем']);
            exit;
        }
    }
}

// Обновляем данные
$updated = false;

if (!empty($fullname) && $fullname !== $current_user['fullname']) {
    $users[$current_user_index]['fullname'] = $fullname;
    $updated = true;
}

if (!empty($email) && $email !== $current_user['email']) {
    $users[$current_user_index]['email'] = $email;
    $updated = true;
}

// Смена пароля
if (!empty($new_password)) {
    if (empty($current_password)) {
        echo json_encode(['success' => false, 'error' => 'Для смены пароля введите текущий пароль']);
        exit;
    }
    
    if (!password_verify($current_password, $current_user['password'])) {
        echo json_encode(['success' => false, 'error' => 'Неверный текущий пароль']);
        exit;
    }
    
    if ($new_password !== $confirm_password) {
        echo json_encode(['success' => false, 'error' => 'Новый пароль и подтверждение не совпадают']);
        exit;
    }
    
    if (strlen($new_password) < 6) {
        echo json_encode(['success' => false, 'error' => 'Пароль должен быть не менее 6 символов']);
        exit;
    }
    
    $users[$current_user_index]['password'] = password_hash($new_password, PASSWORD_DEFAULT);
    $updated = true;
}

// Сохраняем изменения если были
if ($updated) {
    if (file_put_contents($users_file, json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))) {
        // Логируем
        file_put_contents($log_file, date('Y-m-d H:i:s') . " [PROFILE] Обновлен профиль пользователя: {$current_user['username']}\n", FILE_APPEND);
        
        // Обновляем данные в сессии
        $_SESSION['username'] = $users[$current_user_index]['username'];
        
        echo json_encode([
            'success' => true,
            'message' => 'Профиль обновлен',
            'user' => [
                'id' => $users[$current_user_index]['id'],
                'username' => $users[$current_user_index]['username'],
                'fullname' => $users[$current_user_index]['fullname'],
                'email' => $users[$current_user_index]['email'],
                'role' => $users[$current_user_index]['role']
            ]
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Ошибка сохранения данных']);
    }
} else {
    echo json_encode(['success' => true, 'message' => 'Изменений нет']);
}
