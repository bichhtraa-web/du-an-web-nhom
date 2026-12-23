<?php

// Cấu hình Session
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');

session_set_cookie_params([
    'httponly' => true,
    'secure' => !empty($_SERVER['HTTPS'])
        && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax'
]);

session_start();

// Tạo CSRF Token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Gọi Controller
require_once __DIR__ . '/app/controllers/AuthController.php';

$action = $_GET['action'] ?? 'login';

$controller = new AuthController();

// Kiểm tra CSRF Token khi gửi form
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    $action !== 'logout'
) {
    if (
        !hash_equals(
            $_SESSION['csrf_token'],
            $_POST['csrf_token'] ?? ''
        )
    ) {
        http_response_code(403);
        exit("Yêu cầu không hợp lệ.");
    }
}

// Điều hướng chức năng
switch ($action) {

    case 'register':
        $controller->register();
        break;

    case 'login':
        $controller->login();
        break;

    case 'dashboard':
        $controller->dashboard();
        break;

    case 'logout':
        $controller->logout();
        break;

    default:
        http_response_code(404);
        echo "Trang không tồn tại.";
}