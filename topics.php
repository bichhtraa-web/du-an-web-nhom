<?php
declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/admin-ui.php';
$store =& $_SESSION['quiz_admin_demo'];
$errors = [];
$editingId = adm_id($_GET['edit'] ?? 0);
$form = ['code' => '', 'name' => '', 'description' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    adm_check_csrf();
    $action = adm_post('action');
    if ($action === 'toggle' || $action === 'delete') {
        $id = adm_id(adm_post('id'));
        $idx = adm_find_index($store['topics'], $id);
        if ($idx === null) $errors['general'] = 'Không tìm thấy chủ đề.';
        elseif ($action === 'toggle') {
            $store['topics'][$idx]['visible'] = !$store['topics'][$idx]['visible'];
            adm_flash('Đã thay đổi trạng thái hiển thị chủ đề mẫu.');
            adm_redirect('topics.php');
        } elseif ($store['topics'][$idx]['used_count'] > 0) {
            $errors['general'] = 'Không được xóa chủ đề đang được bộ câu hỏi sử dụng.';
        } else {
            array_splice($store['topics'], $idx, 1);
            adm_flash('Đã xóa chủ đề mẫu chưa được sử dụng.');
            adm_redirect('topics.php');
        }
    } elseif ($action === 'save') {
        $editingId = adm_id(adm_post('id'));
        $form = [
            'code' => strtolower(trim(adm_post('code'))),
            'name' => norm_line(adm_post('name')),
            'description' => norm_text(adm_post('description')),
        ];
        if ($form['code'] === '') $errors['code'] = 'Vui lòng nhập mã chủ đề.';
        elseif (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $form['code']) || strlen($form['code']) > 50) {
            $errors['code'] = 'Mã chỉ gồm a-z, 0-9, dấu gạch ngang; tối đa 50 ký tự.';
        }
        if ($form['name'] === '') $errors['name'] = 'Vui lòng nhập tên chủ đề.';
        elseif (u_len($form['name']) > 100) $errors['name'] = 'Tên chủ đề tối đa 100 ký tự.';
        if (u_len($form['description']) > 500) $errors['description'] = 'Mô tả tối đa 500 ký tự.';
        foreach ($store['topics'] as $topic) {
            if ($topic['id'] !== $editingId && $form['code'] === $topic['code']) $errors['code'] = 'Mã chủ đề đã tồn tại.';
        }
        $idx = $editingId ? adm_find_index($store['topics'], $editingId) : null;
        if ($editingId && $idx === null) $errors['general'] = 'Không tìm thấy chủ đề cần sửa.';
        if (!$errors) {
            if ($editingId) {
                $store['topics'][$idx]['code'] = $form['code'];
                $store['topics'][$idx]['name'] = $form['name'];
                $store['topics'][$idx]['description'] = $form['description'];
                adm_flash('Đã sửa chủ đề mẫu.');
            } else {
                $store['topics'][] = [
                    'id' => $store['next_topic_id']++, 'code' => $form['code'],
                    'name' => $form['name'], 'description' => $form['description'],
                    'visible' => true, 'used_count' => 0,
                ];
                adm_flash('Đã thêm chủ đề mẫu.');
            }
            adm_redirect('topics.php');
        }
    } else $errors['general'] = 'Thao tác không hợp lệ.';
} elseif ($editingId) {
    $idx = adm_find_index($store['topics'], $editingId);
    if ($idx === null) {
        $errors['general'] = 'Không tìm thấy chủ đề cần sửa.';
        $editingId = 0;
    } else {
        $topic = $store['topics'][$idx];
        $form = ['code' => $topic['code'], 'name' => $topic['name'], 'description' => $topic['description']];
    }
}
admin_ui_start("Quản lý chủ đề");
$flash = adm_take_flash();
if ($flash !== '') echo '<div class="ok" role="status">' . e($flash) . '</div>';
adm_err($errors, 'general');
?>
<div class="page-header">

    <h1>Quản lý chủ đề</h1>

    <p class="subhead">
        Thêm, chỉnh sửa, ẩn hoặc hiển thị
        các chủ đề luyện tập.
    </p>

</div>
<div class="card">
    <h2><?= $editingId ? 'Sửa chủ đề' : 'Thêm chủ đề' ?></h2>
    <form method="post" novalidate>
        <?php adm_csrf_input(); ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= $editingId ?>">
        <div class="group">
            <label class="lbl" for="code">Mã chủ đề *</label>
            <input id="code" type="text" name="code" value="<?= e($form['code']) ?>" class="<?= isset($errors['code']) ? 'is-invalid' : '' ?>">
            <?php adm_err($errors, 'code'); ?>
        </div>
        <div class="group">
            <label class="lbl" for="name">Tên chủ đề *</label>
            <input id="name" type="text" name="name" value="<?= e($form['name']) ?>" class="<?= isset($errors['name']) ? 'is-invalid' : '' ?>">
            <?php adm_err($errors, 'name'); ?>
        </div>
        <div class="group">
            <label class="lbl" for="description">Mô tả</label>
            <textarea id="description" name="description" class="<?= isset($errors['description']) ? 'is-invalid' : '' ?>"><?= e($form['description']) ?></textarea>
            <?php adm_err($errors, 'description'); ?>
        </div>
        <button class="btn" type="submit"><?= $editingId ? 'Lưu thay đổi' : 'Thêm chủ đề' ?></button>
        <?php if ($editingId): ?><a href="topics.php">Hủy sửa</a><?php endif; ?>
    </form>
</div>
<div class="card">
    <h1>Danh mục/chủ đề mẫu</h1>
    <?php foreach ($store['topics'] as $topic): ?>
    <div class="q-box">
        <strong><?= e($topic['name']) ?></strong> (<?= e($topic['code']) ?>)<br>
        <?= nl2br(e($topic['description'])) ?><br>
        Trạng thái: <?= $topic['visible'] ? 'Đang hiển thị' : 'Đang ẩn' ?><br>
        Số bộ liên kết (mô phỏng): <?= (int)$topic['used_count'] ?><br>
        <p><a href="topics.php?edit=<?= $topic['id'] ?>">Sửa chủ đề</a></p>
        <form method="post" style="display:inline-block">
            <?php adm_csrf_input(); ?>
            <input type="hidden" name="action" value="toggle">
            <input type="hidden" name="id" value="<?= $topic['id'] ?>">
            <button class="btn" type="submit"><?= $topic['visible'] ? 'Ẩn chủ đề' : 'Hiện chủ đề' ?></button>
        </form>
        <form method="post" style="display:inline-block">
            <?php adm_csrf_input(); ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= $topic['id'] ?>">
            <button class="btn" type="submit" <?= $topic['used_count'] > 0 ? 'disabled' : '' ?>>Xóa chủ đề chưa dùng</button>
        </form>
    </div>
    <?php endforeach; ?>
</div>
<?php admin_ui_end(); ?>
