<?php
require_once __DIR__.'/bootstrap.php';
$error=''; $email='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!verify_csrf()) { http_response_code(403); exit('Yêu cầu không hợp lệ (CSRF).'); }
    $email=strtolower(trim((string)($_POST['email']??'')));
    $password=(string)($_POST['password']??'');
    if ($email==='' || $password==='') $error='Vui lòng nhập email và mật khẩu.';
    else {
        $user=user_by_email($email);
        if (!$user || !password_verify($password,$user['password'])) $error='Email hoặc mật khẩu không đúng.';
        elseif ($user['status']!=='active') $error='Tài khoản đã bị khóa.';
        elseif (!isset(ROLES[$user['role']])) $error='Vai trò tài khoản không hợp lệ.';
        else {
            session_regenerate_id(true);
            $_SESSION['user_id']=(int)$user['id']; $_SESSION['full_name']=$user['full_name']; $_SESSION['role']=$user['role'];
            header('Location: trang_chu.php'); exit;
        }
    }
}
page_start('Đăng nhập');
?>
<link rel="stylesheet" href="assets/auth.css">
<section class="auth-card"><div class="auth-icon">🎓</div><h1>Chào mừng trở lại!</h1><p class="auth-subtitle">Đăng nhập vào ThinkFast</p>
<?php if ($error!==''): ?><div class="auth-error" role="alert"><?= e($error) ?></div><?php endif; ?>
<?php if (isset($_GET['registered'])): ?><div class="auth-success">Đăng ký thành công! Hãy đăng nhập.</div><?php endif; ?>
<form method="post" action="dang_nhap.php">
<?= csrf_field() ?>
<div class="auth-group"><label for="email">Email</label><input id="email" name="email" type="email" maxlength="150" autocomplete="email" value="<?= e($email) ?>" required></div>
<div class="auth-group"><label for="password">Mật khẩu</label><div class="password-box"><input id="password" name="password" type="password" autocomplete="current-password" required><button class="eye" type="button" data-target="password" aria-label="Hiện mật khẩu" aria-pressed="false">👁️</button></div></div>
<button class="auth-submit" type="submit">Đăng nhập</button></form>
<p class="auth-switch">Chưa có tài khoản? <a href="dang_ky.php">Đăng ký</a></p></section>
<script src="assets/auth.js"></script>
<?php page_end(); ?>
