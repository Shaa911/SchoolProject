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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'error' => 'Только POST'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$id = isset($_POST['id']) ? trim($_POST['id']) : '';
$adminComment = isset($_POST['admin_comment']) ? trim($_POST['admin_comment']) : '';

if ($id === '') {
    echo json_encode([
        'success' => false,
        'error' => 'Не передан ID'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo = getPDO();

    $notifyText = 'Статус заявки обновлён администратором';
    if ($adminComment !== '') {
        $notifyText = 'Администратор оставил комментарий по заявке';
    }

    $stmt = $pdo->prepare("
        UPDATE requests
        SET admin_comment = :admin_comment,
            notify_text = :notify_text,
            updated_at = NOW()
        WHERE id = :id
    ");

    $stmt->execute(array(
        ':admin_comment' => $adminComment !== '' ? $adminComment : null,
        ':notify_text' => $notifyText,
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