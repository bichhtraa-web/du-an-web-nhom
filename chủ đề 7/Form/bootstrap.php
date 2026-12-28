<?php
declare(strict_types=1);
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off','samesite'=>'Lax']);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__.'/dung_chung.php';
require_once __DIR__.'/config/database.php';
function user_by_email(string $email): array|false {
    $stmt=db()->prepare('SELECT id,full_name,email,password,role,status FROM users WHERE email=:email LIMIT 1');
    $stmt->execute(['email'=>$email]); return $stmt->fetch();
}
function user_by_id(int $id): array|false {
    $stmt=db()->prepare('SELECT id,full_name,role,status FROM users WHERE id=:id LIMIT 1');
    $stmt->execute(['id'=>$id]); return $stmt->fetch();
}
function require_active_user(): array {
    if (empty($_SESSION['user_id'])) { header('Location: dang_nhap.php'); exit; }
    $user=user_by_id((int)$_SESSION['user_id']);
    if (!$user || $user['status']!=='active' || !isset(ROLES[$user['role']])) {
        $_SESSION=[]; session_regenerate_id(true); header('Location: dang_nhap.php'); exit;
    }
    $_SESSION['full_name']=$user['full_name']; $_SESSION['role']=$user['role'];
    return $user;
}
