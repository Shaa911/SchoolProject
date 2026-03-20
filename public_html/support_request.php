<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'error' => 'Только POST'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$requestId = isset($_POST['request_id']) ? trim($_POST['request_id']) : '';

if ($requestId === '') {
    echo json_encode([
        'success' => false,
        'error' => 'Не передан ID заявки'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo = getPDO();

    $insertSupport = $pdo->prepare("
        INSERT INTO request_supports (request_id, created_at)
        VALUES (:request_id, NOW())
    ");
    $insertSupport->execute(array(':request_id' => $requestId));

    $updateRequest = $pdo->prepare("
        UPDATE requests
        SET duplicate_count = duplicate_count + 1,
            notify_text = 'Поступило подтверждение от другого пользователя',
            updated_at = NOW()
        WHERE id = :id
    ");
    $updateRequest->execute(array(':id' => $requestId));

    echo json_encode([
        'success' => true,
        'message' => 'Подтверждение добавлено'
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}