<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config.php';

if (empty($_SESSION['admin_logged_in'])) {
    echo json_encode([
        'success' => false,
        'error' => 'Нет доступа'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (empty($_SESSION['admin_role']) || $_SESSION['admin_role'] !== 'superadmin') {
    echo json_encode([
        'success' => false,
        'error' => 'Удалять пользователей может только главный администратор'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'error' => 'Только POST'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$id = isset($_POST['id']) ? trim($_POST['id']) : '';

if ($id === '') {
    echo json_encode([
        'success' => false,
        'error' => 'Не передан ID пользователя'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo = getPDO();

    $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
    $stmt->execute(array(':id' => $id));

    echo json_encode([
        'success' => true
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}