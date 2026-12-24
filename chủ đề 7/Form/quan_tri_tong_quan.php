<?php
require_once __DIR__ . '/quan_tri_chung.php';
admin_header('Tổng quan quản trị','quan_tri_tong_quan.php');
?>
<div class="grid">
<section class="card"><h2>Quản lý tài khoản</h2><p class="muted">Thêm tài khoản mẫu, chỉnh sửa vai trò, khóa hoặc mở khóa.</p><p class="number"><?= count($_SESSION['demo_admin_users']) ?></p><a class="btn" href="quan_ly_tai_khoan.php">Mở quản lý tài khoản</a></section>
<section class="card"><h2>Quản lý chủ đề</h2><p class="muted">Quản lý tên, mô tả và trạng thái hiển thị của chủ đề.</p><p class="number"><?= count($_SESSION['demo_admin_topics']) ?></p><a class="btn" href="quan_ly_chu_de.php">Mở quản lý chủ đề</a></section>
<section class="card"><h2>Thống kê bộ câu hỏi</h2><p class="muted">Bộ lọc và số liệu mẫu để trình bày F7.</p><a class="btn" href="thong_ke_bo_cau_hoi.php">Xem thống kê</a></section>
<section class="card"><h2>Phạm vi Buổi 3</h2><p>Form được kiểm tra trên server, có thông báo lỗi và CSRF token. Dữ liệu Session chỉ phục vụ demo, không phải tài khoản đăng nhập thật.</p></section>
</div>
<?php admin_footer(); ?>