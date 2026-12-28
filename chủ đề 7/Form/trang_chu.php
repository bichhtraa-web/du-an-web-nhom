<?php
require_once __DIR__.'/bootstrap.php';
$user=require_active_user();
page_start('Tài khoản');
?>
<link rel="stylesheet" href="assets/auth.css">
<section class="auth-card"><div class="auth-icon">🎉</div><h1>Xin chào, <?= e($user['full_name']) ?>!</h1><p class="auth-subtitle">Bạn đã đăng nhập thành công.</p><p class="auth-subtitle">Vai trò: <?= e(ROLES[$user['role']]) ?></p><form method="post" action="dang_xuat.php"><?= csrf_field() ?><button class="auth-submit" type="submit">Đăng xuất</button></form></section>
<?php page_end(); ?>
