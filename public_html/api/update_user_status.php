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
        'error' => 'Доступ только для главного администратора'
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
$status = isset($_POST['status']) ? trim($_POST['status']) : '';
$adminComment = isset($_POST['admin_comment']) ? trim($_POST['admin_comment']) : '';

$allowedStatuses = array('approved', 'rejected', 'pending');

if ($id === '') {
    echo json_encode([
        'success' => false,
        'error' => 'Не передан ID пользователя'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!in_array($status, $allowedStatuses, true)) {
    echo json_encode([
        'success' => false,
        'error' => 'Недопустимый статус'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo = getPDO();

    if ($status === 'approved') {
        $stmt = $pdo->prepare("
            UPDATE users
            SET status = :status,
                admin_comment = :admin_comment,
                approved_at = NOW()
            WHERE id = :id
        ");
    } else {
        $stmt = $pdo->prepare("
            UPDATE users
            SET status = :status,
                admin_comment = :admin_comment
            WHERE id = :id
        ");
    }

    $stmt->execute(array(
        ':status' => $status,
        ':admin_comment' => $adminComment !== '' ? $adminComment : null,
        ':id' => $id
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