<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'error' => 'Разрешен только POST'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$login = isset($_POST['login']) ? trim($_POST['login']) : '';
$password = isset($_POST['password']) ? trim($_POST['password']) : '';

if ($login === '' || $password === '') {
    echo json_encode([
        'success' => false,
        'error' => 'Введите логин и пароль'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/*
|--------------------------------------------------------------------------
| ВРЕМЕННЫЙ ГЛАВНЫЙ АДМИН
|--------------------------------------------------------------------------
*/
if ($login === 'admin' && $password === '12345') {
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_login'] = 'admin';
    $_SESSION['admin_user_id'] = 0;
    $_SESSION['admin_fullname'] = 'Главный администратор';
    $_SESSION['admin_role'] = 'superadmin';

    echo json_encode([
        'success' => true
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/*
|--------------------------------------------------------------------------
| ВХОД ЧЕРЕЗ БАЗУ
|--------------------------------------------------------------------------
*/
try {
    $pdo = getPDO();

    $stmt = $pdo->prepare("
        SELECT id, fullname, login, password_hash, status, admin_comment, role
        FROM users
        WHERE login = :login
        LIMIT 1
    ");
    $stmt->execute(array(':login' => $login));
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode([
            'success' => false,
            'error' => 'Неверный логин или пароль'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (!password_verify($password, $user['password_hash'])) {
        echo json_encode([
            'success' => false,
            'error' => 'Неверный логин или пароль'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($user['status'] === 'pending') {
        echo json_encode([
            'success' => false,
            'error' => 'Ваша регистрация ещё не одобрена администратором'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($user['status'] === 'rejected') {
        echo json_encode([
            'success' => false,
            'error' => 'Регистрация отклонена. ' . ($user['admin_comment'] ? 'Комментарий: ' . $user['admin_comment'] : '')
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_login'] = $user['login'];
    $_SESSION['admin_user_id'] = $user['id'];
    $_SESSION['admin_fullname'] = $user['fullname'];
    $_SESSION['admin_role'] = $user['role'] ?: 'admin';

    echo json_encode([
        'success' => true
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}