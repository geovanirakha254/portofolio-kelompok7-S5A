<?php
// Salin file ini menjadi database.php lalu isi kredensial MySQL Anda
// (Untuk keamanan GitHub, database.php diabaikan di .gitignore)
$DB_HOST = 'localhost';
$DB_NAME = 'bolang';
$DB_USER = 'root';
$DB_PASS = '';

$pdo = new PDO(
    "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
    $DB_USER,
    $DB_PASS,
    [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]
);
