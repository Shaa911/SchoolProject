<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/config.php';

function formatRequestNumber($id) {
    $padded = str_pad((string)$id, 6, '0', STR_PAD_LEFT);
    return 'REQ-' . substr($padded, 0, 3) . '-' . substr($padded, 3, 3);
}

try {
    $pdo = getPDO();

    $stmt = $pdo->query("
        SELECT
            r.id,
            r.fullname,
            r.address,
            r.problem,
            r.phone,
            r.photo,
            r.status,
            r.duplicate_count,
            r.latitude,
            r.longitude,
            r.category,
            r.admin_comment,
            r.notify_text,
            r.created_at,
            r.updated_at,
            (
                SELECT COUNT(*)
                FROM request_supports rs
                WHERE rs.request_id = r.id
            ) AS support_count
        FROM requests r
        ORDER BY r.created_at DESC
    ");

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as &$row) {
        $row['request_number'] = formatRequestNumber($row['id']);
    }

    echo json_encode($rows, JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}