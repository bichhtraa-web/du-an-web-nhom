<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Ho_Chi_Minh');

$pdo = new PDO('mysql:host=127.0.0.1;dbname=thinkfast;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$pdo->exec("SET time_zone = '+07:00'");