<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/config.php';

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

try {
    $pdo = getPDO();

    $stmt = $pdo->query("
        SELECT id, fullname, phone, email, login, status, admin_comment, role, created_at, approved_at
        FROM users
        ORDER BY created_at DESC
    ");

    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC), JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}