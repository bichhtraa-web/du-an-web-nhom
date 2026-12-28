<?php
function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $file = __DIR__ . '/database.local.php';
    if (!is_file($file)) { http_response_code(500); exit('Thiếu config/database.local.php. Sao chép từ database.example.php.'); }
    $c = require $file;
    try {
        $pdo = new PDO("mysql:host={$c['host']};port={$c['port']};dbname={$c['dbname']};charset=utf8mb4", $c['username'], $c['password'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
        return $pdo;
    } catch (PDOException $ex) { error_log($ex->getMessage()); http_response_code(500); exit('Không thể kết nối MySQL.'); }
}
