<?php
require_once __DIR__.'/bootstrap.php';
$error=''; $name=''; $email='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!verify_csrf()) { http_response_code(403); exit('Yêu cầu không hợp lệ (CSRF).'); }
    $name=norm_line((string)($_POST['full_name']??''));
    $email=strtolower(trim((string)($_POST['email']??'')));
    $password=(string)($_POST['password']??'');
    $confirm=(string)($_POST['confirm_password']??'');
    if ($name==='' || $email==='' || $password==='' || $confirm==='') $error='Vui lòng nhập đầy đủ thông tin.';
    elseif (u_len($name)>100 || strlen($email)>150) $error='Họ tên hoặc email quá dài.';
    elseif (!filter_var($email,FILTER_VALIDATE_EMAIL)) $error='Email không hợp lệ.';
    elseif (strlen($password)<8 || strlen($password)>72) $error='Mật khẩu phải có từ 8 đến 72 byte.';
    elseif ($password!==$confirm) $error='Mật khẩu xác nhận không khớp.';
    else {
        try {
            if (user_by_email($email)) $error='Email đã được sử dụng.';
            else {
                $stmt=db()->prepare("INSERT INTO users(full_name,email,password,role,status) VALUES(:name,:email,:password,'learner','active')");
                $stmt->execute(['name'=>$name,'email'=>$email,'password'=>password_hash($password,PASSWORD_DEFAULT)]);
                header('Location: dang_nhap.php?registered=1'); exit;
            }
        } catch (PDOException $ex) { error_log($ex->getMessage()); $error='Không thể tạo tài khoản. Vui lòng thử lại.'; }
    }
}
page_start('Đăng ký');
?>
<link rel="stylesheet" href="assets/auth.css">
<section class="auth-card"><div class="auth-icon">📚</div><h1>Tạo tài khoản</h1><p class="auth-subtitle">Đăng ký tài khoản người học ThinkFast</p>
<?php if ($error!==''): ?><div class="auth-error" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" action="dang_ky.php">
<?= csrf_field() ?>
<div class="auth-group"><label for="full_name">Họ và tên</label><input id="full_name" name="full_name" type="text" maxlength="100" autocomplete="name" value="<?= e($name) ?>" required></div>
<div class="auth-group"><label for="email">Email</label><input id="email" name="email" type="email" maxlength="150" autocomplete="email" value="<?= e($email) ?>" required></div>
<div class="auth-group"><label for="password">Mật khẩu</label><div class="password-box"><input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required><button class="eye" type="button" data-target="password" aria-label="Hiện mật khẩu" aria-pressed="false">👁️</button></div></div>
<div class="auth-group"><label for="confirm_password">Xác nhận mật khẩu</label><div class="password-box"><input id="confirm_password" name="confirm_password" type="password" minlength="8" autocomplete="new-password" required><button class="eye" type="button" data-target="confirm_password" aria-label="Hiện mật khẩu" aria-pressed="false">👁️</button></div></div>
<button class="auth-submit" type="submit">Đăng ký</button></form>
<p class="auth-switch">Đã có tài khoản? <a href="dang_nhap.php">Đăng nhập</a></p></section>
<script src="assets/auth.js"></script>
<?php page_end(); ?>
