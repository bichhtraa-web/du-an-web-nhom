<?php
declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/admin-ui.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    adm_check_csrf();
    if (adm_post('action') === 'reset') {
        $_SESSION['quiz_admin_demo'] = adm_initial_data();
        adm_flash('Đã khôi phục dữ liệu mẫu của phiên này.');
        adm_redirect('index.php');
    }
}
$demo = $_SESSION['quiz_admin_demo'];
admin_ui_start("Tổng quan hệ thống");
$flash = adm_take_flash();
if ($flash !== '') echo '<div class="ok" role="status">' . e($flash) . '</div>';
?>
<div class="page-header">

    <h1>Tổng quan hệ thống</h1>

    <p class="subhead">
        Quản lý tài khoản người dùng
        và các chủ đề luyện tập.
    </p>

</div>
<!-- HAI CHỨC NĂNG QUẢN TRỊ -->

<div class="section-grid">

    <!-- QUẢN LÝ TÀI KHOẢN -->
    <section class="admin-card">

        <h2>Quản lý tài khoản</h2>

        <p>
            Quản lý thông tin người dùng,
            phân quyền và trạng thái tài khoản.
        </p>

        <a class="btn" href="users.php">
            Xem tài khoản
        </a>

    </section>


    <!-- QUẢN LÝ CHỦ ĐỀ -->
    <section class="admin-card">

        <h2>Quản lý chủ đề</h2>

        <p>
            Thêm, chỉnh sửa và quản lý
            các chủ đề luyện tập trắc nghiệm.
        </p>

        <a class="btn" href="topics.php">
            Xem chủ đề
        </a>

    </section>

</div>
<div class="card">
    <h1>Khôi phục dữ liệu mẫu</h1>
    <form method="post">
        <?php adm_csrf_input(); ?>
        <input type="hidden" name="action" value="reset">
        <button class="btn" type="submit">Đặt lại dữ liệu của phiên</button>
    </form>
</div>
<?php admin_ui_end(); ?>
