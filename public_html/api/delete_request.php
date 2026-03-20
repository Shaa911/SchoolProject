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

if ($id === '') {
    echo json_encode([
        'success' => false,
        'error' => 'Не передан ID'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo = getPDO();

    $stmt = $pdo->prepare("SELECT photo FROM requests WHERE id = :id LIMIT 1");
    $stmt->execute(array(':id' => $id));
    $request = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$request) {
        echo json_encode([
            'success' => false,
            'error' => 'Заявка не найдена'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (!empty($request['photo'])) {
        $photoFile = __DIR__ . '/../' . $request['photo'];
        if (is_file($photoFile)) {
            @unlink($photoFile);
        }
    }

    $deleteStmt = $pdo->prepare("DELETE FROM requests WHERE id = :id");
    $deleteStmt->execute(array(':id' => $id));

    echo json_encode([
        'success' => true
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}