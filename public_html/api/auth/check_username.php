<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$users_file = __DIR__ . '/../../users/users.json';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Метод не разрешен']);
    exit;
}

$username = trim($_POST['username'] ?? '');

if (empty($username)) {
    echo json_encode(['available' => false, 'error' => 'Имя пользователя не может быть пустым']);
    exit;
}

// Проверяем существование файла
if (!file_exists($users_file)) {
    echo json_encode(['available' => true]); // Если файла нет, имя доступно
    exit;
}

// Читаем пользователей
$content = file_get_contents($users_file);
$users = json_decode($content, true);

if ($users === null) {
    echo json_encode(['available' => true]); // Если ошибка чтения, считаем доступным
    exit;
}

// Проверяем наличие пользователя с таким именем
$available = true;
foreach ($users as $user) {
    if (strtolower($user['username']) === strtolower($username)) {
        $available = false;
        break;
    }
}

echo json_encode([
    'available' => $available,
    'suggestion' => $available ? '' : 'Попробуйте другое имя пользователя'
]);
