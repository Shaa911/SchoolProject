<?php
$dbHost = 'localhost';
$dbName = 'zapasc0v_best';
$dbUser = 'zapasc0v_best';
$dbPass = 'Workworkwork123';

function getPDO() {
    global $dbHost, $dbName, $dbUser, $dbPass;

    return new PDO(
        "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
}