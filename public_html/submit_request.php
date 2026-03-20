<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/config.php';

function formatRequestNumber($id) {
    $padded = str_pad((string)$id, 6, '0', STR_PAD_LEFT);
    return 'REQ-' . substr($padded, 0, 3) . '-' . substr($padded, 3, 3);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'error' => 'Разрешен только POST'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$fullname = isset($_POST['fullname']) ? trim($_POST['fullname']) : '';
$address  = isset($_POST['address']) ? trim($_POST['address']) : '';
$problem  = isset($_POST['problem']) ? trim($_POST['problem']) : '';
$phone    = isset($_POST['phone']) ? trim($_POST['phone']) : '';
$category = isset($_POST['category']) ? trim($_POST['category']) : '';
$latitude = isset($_POST['latitude']) ? trim($_POST['latitude']) : '';
$longitude = isset($_POST['longitude']) ? trim($_POST['longitude']) : '';

if ($fullname === '' || $address === '' || $problem === '' || $phone === '') {
    echo json_encode([
        'success' => false,
        'error' => 'Заполните все обязательные поля'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$photoPath = null;

if (isset($_FILES['photo']) && $_FILES['photo']['error'] != UPLOAD_ERR_NO_FILE) {
    if ($_FILES['photo']['error'] != UPLOAD_ERR_OK) {
        echo json_encode([
            'success' => false,
            'error' => 'Ошибка загрузки файла'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $allowedMime = array(
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif'
    );

    $tmpName = $_FILES['photo']['tmp_name'];
    $fileSize = (int)$_FILES['photo']['size'];

    if ($fileSize > 5 * 1024 * 1024) {
        echo json_encode([
            'success' => false,
            'error' => 'Фото слишком большое. Максимум 5 МБ'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $tmpName);
    finfo_close($finfo);

    if (!isset($allowedMime[$mime])) {
        echo json_encode([
            'success' => false,
            'error' => 'Недопустимый формат изображения'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $uploadDir = __DIR__ . '/uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $extension = $allowedMime[$mime];
    $fileName = uniqid('road_', true) . '.' . $extension;
    $fullPath = $uploadDir . $fileName;

    if (!move_uploaded_file($tmpName, $fullPath)) {
        echo json_encode([
            'success' => false,
            'error' => 'Не удалось сохранить изображение'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $photoPath = 'uploads/' . $fileName;
}

try {
    $pdo = getPDO();

    $checkStmt = $pdo->prepare("
        SELECT id, duplicate_count, photo, latitude, longitude, category
        FROM requests
        WHERE address = :address AND problem = :problem
        LIMIT 1
    ");
    $checkStmt->execute(array(
        ':address' => $address,
        ':problem' => $problem
    ));

    $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        $newPhotoPath = $existing['photo'];
        if ($photoPath !== null) {
            $newPhotoPath = $photoPath;
        }

        $newLatitude = $existing['latitude'];
        $newLongitude = $existing['longitude'];

        if ($latitude !== '') $newLatitude = $latitude;
        if ($longitude !== '') $newLongitude = $longitude;

        $newCategory = $existing['category'];
        if ($category !== '') $newCategory = $category;

        $updateStmt = $pdo->prepare("
            UPDATE requests
            SET duplicate_count = duplicate_count + 1,
                fullname = :fullname,
                phone = :phone,
                photo = :photo,
                latitude = :latitude,
                longitude = :longitude,
                category = :category,
                notify_text = 'Поступило повторное обращение по этой проблеме',
                updated_at = NOW()
            WHERE id = :id
        ");

        $updateStmt->execute(array(
            ':fullname' => $fullname,
            ':phone' => $phone,
            ':photo' => $newPhotoPath,
            ':latitude' => $newLatitude !== '' ? $newLatitude : null,
            ':longitude' => $newLongitude !== '' ? $newLongitude : null,
            ':category' => $newCategory !== '' ? $newCategory : null,
            ':id' => $existing['id']
        ));

        echo json_encode([
            'success' => true,
            'message' => 'Похожая заявка уже была. Счётчик повторов увеличен.',
            'request_id' => $existing['id'],
            'request_number' => formatRequestNumber($existing['id'])
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmt = $pdo->prepare("
        INSERT INTO requests (
            fullname, address, problem, phone, photo, status,
            duplicate_count, latitude, longitude, category,
            notify_text, created_at, updated_at
        )
        VALUES (
            :fullname, :address, :problem, :phone, :photo, 'new',
            1, :latitude, :longitude, :category,
            'Заявка принята и ожидает обработки', NOW(), NOW()
        )
    ");

    $stmt->execute(array(
        ':fullname' => $fullname,
        ':address' => $address,
        ':problem' => $problem,
        ':phone' => $phone,
        ':photo' => $photoPath,
        ':latitude' => $latitude !== '' ? $latitude : null,
        ':longitude' => $longitude !== '' ? $longitude : null,
        ':category' => $category !== '' ? $category : null
    ));

    $newId = $pdo->lastInsertId();

    echo json_encode([
        'success' => true,
        'message' => 'Заявка отправлена',
        'request_id' => $newId,
        'request_number' => formatRequestNumber($newId)
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}