<?php
declare(strict_types=1);

require_once __DIR__ . '/quan_tri_chung.php';
$admin = require_admin();
$pdo = admin_pdo();

$tblUsers = admin_find_table($pdo, ['users', 'nguoi_dung', 'tai_khoan']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tblUsers !== null) {
    if (!verify_csrf()) {
        admin_flash_set('warn', 'CSRF token không hợp lệ.');
        header('Location: quan_ly_tai_khoan.php');
        exit;
    }

    $targetId = (int)($_POST['user_id'] ?? 0);
    $newRole  = trim((string)($_POST['role'] ?? ''));
    $newState = trim((string)($_POST['account_status'] ?? 'active'));

    $uCols     = admin_table_columns($pdo, $tblUsers);
    $idCol     = admin_pick_col($uCols, ['id', 'user_id', 'ma_nguoi_dung']) ?? 'id';
    $roleCol   = admin_pick_col($uCols, ['role', 'vai_tro']);
    $statusCol = admin_pick_col($uCols, ['status', 'trang_thai', 'is_active']);

    if ($targetId <= 0) {
        admin_flash_set('warn', 'Tài khoản không hợp lệ.');
    } elseif ($targetId === $admin['id'] && ($newRole !== 'admin' || $newState !== 'active')) {
        admin_flash_set('warn', 'Không thể tự hạ quyền hoặc tự khóa chính tài khoản Quản trị viên đang đăng nhập.');
    } elseif (!array_key_exists($newRole, ROLES)) {
        admin_flash_set('warn', 'Vai trò không hợp lệ.');
    } else {
        $sets = [];
        $params = [':id' => $targetId];
        if ($roleCol !== null) {
            $sets[] = "`{$roleCol}` = :role";
            $params[':role'] = $newRole;
        }
        if ($statusCol !== null) {
            $val = $statusCol === 'is_active' ? ($newState === 'active' ? 1 : 0) : $newState;
            $sets[] = "`{$statusCol}` = :st";
            $params[':st'] = $val;
        }
        if (!empty($sets)) {
            $sql = "UPDATE `{$tblUsers}` SET " . implode(', ', $sets) . " WHERE `{$idCol}` = :id";
            $pdo->prepare($sql)->execute($params);
            admin_flash_set('ok', "Đã cập nhật phân quyền/trạng thái cho tài khoản #{$targetId}.");
        }
    }
    header('Location: quan_ly_tai_khoan.php');
    exit;
}

$users = [];
$hasStatusCol = false;
if ($tblUsers !== null) {
    $uCols     = admin_table_columns($pdo, $tblUsers);
    $idCol     = admin_pick_col($uCols, ['id', 'user_id', 'ma_nguoi_dung']) ?? 'id';
    $nameCol   = admin_pick_col($uCols, ['name', 'full_name', 'ho_ten', 'username']);
    $emailCol  = admin_pick_col($uCols, ['email']);
    $roleCol   = admin_pick_col($uCols, ['role', 'vai_tro']);
    $statusCol = admin_pick_col($uCols, ['status', 'trang_thai', 'is_active']);
    $dateCol   = admin_pick_col($uCols, ['created_at', 'ngay_tao']);
    $hasStatusCol = $statusCol !== null;

    $select = [
        "`{$idCol}` AS id",
        $nameCol ? "`{$nameCol}` AS name" : "CONCAT('User #', `{$idCol}`) AS name",
        $emailCol ? "`{$emailCol}` AS email" : "'' AS email",
        $roleCol ? "`{$roleCol}` AS role" : "'learner' AS role",
        $statusCol ? "`{$statusCol}` AS raw_status" : "'active' AS raw_status",
        $dateCol ? "`{$dateCol}` AS created_at" : "'' AS created_at",
    ];
    $users = $pdo->query('SELECT ' . implode(', ', $select) . " FROM `{$tblUsers}` ORDER BY `{$idCol}` ASC")->fetchAll();
}

admin_page_start('Quản lý Tài khoản & Phân quyền', 'users', $admin);
?>

<div class="card">
    <h2>Danh sách tài khoản hệ thống</h2>
    <p class="muted">Phân quyền chuẩn theo hằng số <code>ROLES</code> trong <code>dung_chung.php</code>: <code>learner</code> (Người học), <code>author</code> (Người biên soạn), <code>admin</code> (Quản trị viên).</p>

    <?php if (empty($users)): ?>
        <p class="muted">Chưa có dữ liệu tài khoản trong CSDL.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Họ tên</th>
                    <th>Email</th>
                    <th>Vai trò hiện tại</th>
                    <th>Trạng thái</th>
                    <th>Cập nhật quyền / Khóa mở</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u):
                    $r = strtolower(trim((string)$u['role']));
                    if (!isset(ROLES[$r])) {
                        $r = 'learner';
                    }
                    $rawSt = strtolower(trim((string)$u['raw_status']));
                    $isLocked = in_array($rawSt, ['locked', 'blocked', 'khoa', '0', 'inactive'], true);
                    $roleBadge = $r === 'admin' ? 'badge-role-admin' : ($r === 'author' ? 'badge-role-author' : 'badge-role-learner');
                ?>
                    <tr>
                        <td>#<?= (int)$u['id'] ?></td>
                        <td><strong><?= e((string)$u['name']) ?></strong></td>
                        <td><?= e((string)$u['email']) ?></td>
                        <td><span class="badge <?= $roleBadge ?>"><?= e(ROLES[$r]) ?></span></td>
                        <td>
                            <?php if ($isLocked): ?>
                                <span class="badge badge-locked">Đã khóa</span>
                            <?php else: ?>
                                <span class="badge badge-active">Hoạt động</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="post" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                <select name="role">
                                    <?php foreach (ROLES as $rk => $rl): ?>
                                        <option value="<?= e($rk) ?>" <?= $r === $rk ? 'selected' : '' ?>><?= e($rl) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if ($hasStatusCol): ?>
                                    <select name="account_status">
                                        <option value="active" <?= !$isLocked ? 'selected' : '' ?>>Hoạt động</option>
                                        <option value="locked" <?= $isLocked ? 'selected' : '' ?>>Khóa tài khoản</option>
                                    </select>
                                <?php endif; ?>
                                <button type="submit" class="btn btn-sm">Cập nhật</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php page_end(); ?>
