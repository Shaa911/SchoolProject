<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'error' => 'Разрешен только POST'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$fullname = isset($_POST['fullname']) ? trim($_POST['fullname']) : '';
$phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$login = isset($_POST['login']) ? trim($_POST['login']) : '';
$password = isset($_POST['password']) ? trim($_POST['password']) : '';

if ($fullname === '' || $phone === '' || $email === '' || $login === '' || $password === '') {
    echo json_encode([
        'success' => false,
        'error' => 'Заполните все поля'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (strlen($password) < 4) {
    echo json_encode([
        'success' => false,
        'error' => 'Пароль должен быть не короче 4 символов'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo = getPDO();

    $checkStmt = $pdo->prepare("
        SELECT id
        FROM users
        WHERE email = :email OR login = :login
        LIMIT 1
    ");
    $checkStmt->execute(array(
        ':email' => $email,
        ':login' => $login
    ));

    if ($checkStmt->fetch(PDO::FETCH_ASSOC)) {
        echo json_encode([
            'success' => false,
            'error' => 'Пользователь с таким email или логином уже существует'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("
        INSERT INTO users (fullname, phone, email, login, password_hash, status, created_at)
        VALUES (:fullname, :phone, :email, :login, :password_hash, 'pending', NOW())
    ");

    $stmt->execute(array(
        ':fullname' => $fullname,
        ':phone' => $phone,
        ':email' => $email,
        ':login' => $login,
        ':password_hash' => $passwordHash
    ));

    echo json_encode([
        'success' => true
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}