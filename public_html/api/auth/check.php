<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

session_start();

$users_file = __DIR__ . '/../../users/users.json';
$sessions_file = __DIR__ . '/../../users/sessions.json';

// Проверяем сессию PHP
if (isset($_SESSION['user_id'])) {
    $users = json_decode(file_get_contents($users_file), true);
    $user = null;
    
    foreach ($users as $u) {
        if ($u['id'] === $_SESSION['user_id'] && $u['active']) {
            $user = $u;
            break;
        }
    }
    
    if ($user) {
        echo json_encode([
            'success' => true,
            'authenticated' => true,
            'user' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'fullname' => $user['fullname'],
                'email' => $user['email'],
                'role' => $user['role']
            ]
        ]);
        exit;
    }
}

// Проверяем cookie сессию
if (isset($_COOKIE['admin_session'])) {
    $session_id = $_COOKIE['admin_session'];
    
    if (file_exists($sessions_file)) {
        $sessions = json_decode(file_get_contents($sessions_file), true);
        
        if ($sessions !== null) {
            foreach ($sessions as $session) {
                if ($session['id'] === $session_id && strtotime($session['expires_at']) > time()) {
                    // Нашли активную сессию
                    $users = json_decode(file_get_contents($users_file), true);
                    $user = null;
                    
                    foreach ($users as $u) {
                        if ($u['id'] === $session['user_id'] && $u['active']) {
                            $user = $u;
                            break;
                        }
                    }
                    
                    if ($user) {
                        // Обновляем сессию PHP
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['username'] = $user['username'];
                        $_SESSION['role'] = $user['role'];
                        
                        echo json_encode([
                            'success' => true,
                            'authenticated' => true,
                            'user' => [
                                'id' => $user['id'],
                                'username' => $user['username'],
                                'fullname' => $user['fullname'],
                                'email' => $user['email'],
                                'role' => $user['role']
                            ]
                        ]);
                        exit;
                    }
                }
            }
        }
    }
}

// Не авторизован
echo json_encode([
    'success' => true,
    'authenticated' => false,
    'message' => 'Требуется авторизация'
]);
