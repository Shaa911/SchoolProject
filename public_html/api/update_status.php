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
$status = isset($_POST['status']) ? trim($_POST['status']) : '';

$allowedStatuses = array('new', 'in_progress', 'completed', 'rejected');

if ($id === '') {
    echo json_encode([
        'success' => false,
        'error' => 'Не передан ID заявки'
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

$statusLabels = array(
    'new' => 'Заявка принята и отмечена как новая',
    'in_progress' => 'Заявка находится в работе',
    'completed' => 'Работы по заявке завершены',
    'rejected' => 'Заявка отклонена'
);

try {
    $pdo = getPDO();

    $stmt = $pdo->prepare("
        UPDATE requests
        SET status = :status,
            notify_text = :notify_text,
            updated_at = NOW()
        WHERE id = :id
    ");

    $stmt->execute(array(
        ':status' => $status,
        ':notify_text' => $statusLabels[$status],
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