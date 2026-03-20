<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/config.php';

function normalizeRequestId($value) {
    $digits = preg_replace('/\D+/', '', (string)$value);
    if ($digits === '') {
        return '';
    }
    return ltrim($digits, '0') === '' ? '0' : ltrim($digits, '0');
}

$idRaw = isset($_GET['id']) ? trim($_GET['id']) : '';

if ($idRaw === '') {
    echo json_encode([
        'success' => false,
        'error' => 'Не передан номер заявки'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$id = normalizeRequestId($idRaw);

if ($id === '') {
    echo json_encode([
        'success' => false,
        'error' => 'Некорректный номер заявки'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo = getPDO();

    $stmt = $pdo->prepare("
        SELECT id, address, problem, status, category, admin_comment, notify_text
        FROM requests
        WHERE id = :id
        LIMIT 1
    ");
    $stmt->execute(array(':id' => $id));
    $request = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$request) {
        echo json_encode([
            'success' => false,
            'error' => 'Заявка не найдена'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $padded = str_pad((string)$request['id'], 6, '0', STR_PAD_LEFT);
    $request['request_number'] = 'REQ-' . substr($padded, 0, 3) . '-' . substr($padded, 3, 3);

    echo json_encode([
        'success' => true,
        'request' => $request
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}