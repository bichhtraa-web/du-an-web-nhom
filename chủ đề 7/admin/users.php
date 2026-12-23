<?php
declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/admin-ui.php';
$store =& $_SESSION['quiz_admin_demo'];
$errors = [];
$editingId = adm_id($_GET['edit'] ?? 0);
$form = ['name' => '', 'email' => '', 'role' => 'learner'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    adm_check_csrf();
    $action = adm_post('action');
    if ($action === 'toggle') {
        $id = adm_id(adm_post('id'));
        $idx = adm_find_index($store['users'], $id);
        if ($idx === null) $errors['general'] = 'Không tìm thấy tài khoản.';
        else {
            $store['users'][$idx]['active'] = !$store['users'][$idx]['active'];
            adm_flash('Đã thay đổi trạng thái tài khoản mẫu.');
            adm_redirect('users.php');
        }
    } elseif ($action === 'save') {
        $editingId = adm_id(adm_post('id'));
        $form = [
            'name' => norm_line(adm_post('name')),
            'email' => strtolower(trim(adm_post('email'))),
            'role' => adm_post('role'),
        ];
        if ($form['name'] === '') $errors['name'] = 'Họ tên không được bỏ trống.';
        elseif (u_len($form['name']) > 100) $errors['name'] = 'Họ tên tối đa 100 ký tự.';
        if ($form['email'] === '') $errors['email'] = 'Email không được bỏ trống.';
        elseif (strlen($form['email']) > 254 || filter_var($form['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Email không đúng định dạng hoặc quá dài.';
        } elseif (adm_has_email($store['users'], $form['email'], $editingId)) {
            $errors['email'] = 'Email này đã tồn tại trong phiên demo.';
        }
        if (!array_key_exists($form['role'], ROLES)) $errors['role'] = 'Vai trò không hợp lệ.';
        $idx = $editingId ? adm_find_index($store['users'], $editingId) : null;
        if ($editingId && $idx === null) $errors['general'] = 'Không tìm thấy tài khoản cần sửa.';
        if (!$errors) {
            if ($editingId) {
                $store['users'][$idx]['name'] = $form['name'];
                $store['users'][$idx]['email'] = $form['email'];
                $store['users'][$idx]['role'] = $form['role'];
                adm_flash('Đã cập nhật tài khoản mẫu.');
            } else {
                $store['users'][] = [
                    'id' => $store['next_user_id']++, 'name' => $form['name'],
                    'email' => $form['email'], 'role' => $form['role'], 'active' => true,
                ];
                adm_flash('Đã thêm tài khoản mẫu.');
            }
            adm_redirect('users.php');
        }
    } else $errors['general'] = 'Thao tác không hợp lệ.';
} elseif ($editingId) {
    $idx = adm_find_index($store['users'], $editingId);
    if ($idx === null) {
        $errors['general'] = 'Không tìm thấy tài khoản cần sửa.';
        $editingId = 0;
    } else {
        $row = $store['users'][$idx];
        $form = ['name' => $row['name'], 'email' => $row['email'], 'role' => $row['role']];
    }
}
admin_ui_start("Quản lý tài khoản");
$flash = adm_take_flash();
if ($flash !== '') echo '<div class="ok" role="status">' . e($flash) . '</div>';
adm_err($errors, 'general');
?>
<div class="page-header">

    <h1>Quản lý tài khoản</h1>

    <p class="subhead">
        Quản lý tài khoản người học,
        người biên soạn và quản trị viên.
    </p>

</div>
<div class="card">
    <h2><?= $editingId ? 'Sửa tài khoản và vai trò' : 'Tạo tài khoản mẫu' ?></h2>
    <form method="post" novalidate>
        <?php adm_csrf_input(); ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= $editingId ?>">
        <div class="group">
            <label class="lbl" for="name">Họ tên *</label>
            <input id="name" type="text" name="name" maxlength="120" value="<?= e($form['name']) ?>" class="<?= isset($errors['name']) ? 'is-invalid' : '' ?>">
            <?php adm_err($errors, 'name'); ?>
        </div>
        <div class="group">
            <label class="lbl" for="email">Email *</label>
            <input id="email" type="text" name="email" value="<?= e($form['email']) ?>" class="<?= isset($errors['email']) ? 'is-invalid' : '' ?>">
            <?php adm_err($errors, 'email'); ?>
        </div>
        <div class="group">
            <label class="lbl" for="role">Vai trò *</label>
            <select id="role" name="role" class="<?= isset($errors['role']) ? 'is-invalid' : '' ?>">
                <?php foreach (ROLES as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $form['role'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <?php adm_err($errors, 'role'); ?>
        </div>
        <button class="btn" type="submit"><?= $editingId ? 'Lưu thay đổi' : 'Thêm tài khoản mẫu' ?></button>
        <?php if ($editingId): ?><a href="users.php">Hủy sửa</a><?php endif; ?>
    </form>
</div>
<div class="card">
    <h1>Danh sách tài khoản mẫu</h1>
    <?php foreach ($store['users'] as $user): ?>
    <div class="q-box">
        <strong><?= e($user['name']) ?></strong><br>
        Email: <?= e($user['email']) ?><br>
        Vai trò: <?= e(ROLES[$user['role']] ?? 'Không xác định') ?><br>
        Trạng thái: <strong><?= $user['active'] ? 'Đang hoạt động' : 'Đã khóa' ?></strong>
        <p><a href="users.php?edit=<?= $user['id'] ?>">Sửa / đổi vai trò</a></p>
        <form method="post">
            <?php adm_csrf_input(); ?>
            <input type="hidden" name="action" value="toggle">
            <input type="hidden" name="id" value="<?= $user['id'] ?>">
            <button class="btn" type="submit"><?= $user['active'] ? 'Khóa tài khoản' : 'Mở khóa tài khoản' ?></button>
        </form>
    </div>
    <?php endforeach; ?>
</div>
<?php admin_ui_end(); ?>
