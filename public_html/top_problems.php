<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/config.php';

try {
    $pdo = getPDO();

    $stmt = $pdo->query("
        SELECT id, address, problem, category, duplicate_count
        FROM requests
        ORDER BY duplicate_count DESC, created_at DESC
        LIMIT 10
    ");

    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC), JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}