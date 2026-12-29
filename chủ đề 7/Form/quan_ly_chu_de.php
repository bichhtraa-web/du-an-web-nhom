<?php
declare(strict_types=1);

require_once __DIR__ . '/quan_tri_chung.php';
$admin = require_admin();
$pdo = admin_pdo();

$tblTopics    = admin_find_table($pdo, ['topics', 'chu_de']);
$tblSets      = admin_find_table($pdo, ['question_sets', 'bo_cau_hoi', 'bo_de', 'quizzes']);
$tblQuestions = admin_find_table($pdo, ['questions', 'cau_hoi']);

// Xử lý POST: cập nhật trạng thái bộ đề hoặc thêm chủ đề mới
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        admin_flash_set('warn', 'Phiên làm việc hết hạn (CSRF token không hợp lệ). Vui lòng thử lại.');
        header('Location: quan_ly_chu_de.php');
        exit;
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'set_status' && $tblSets !== null) {
        $setId = (int)($_POST['set_id'] ?? 0);
        $newStatus = (string)($_POST['status'] ?? '');
        $allowed = ['draft', 'published', 'closed'];
        $setCols = admin_table_columns($pdo, $tblSets);
        $idCol = admin_pick_col($setCols, ['id', 'ma_bo_de', 'set_id']) ?? 'id';
        $statusCol = admin_pick_col($setCols, ['status', 'trang_thai']);

        if ($setId > 0 && $statusCol !== null && in_array($newStatus, $allowed, true)) {
            $stmt = $pdo->prepare("UPDATE `{$tblSets}` SET `{$statusCol}` = :st WHERE `{$idCol}` = :id");
            $stmt->execute([':st' => $newStatus, ':id' => $setId]);
            admin_flash_set('ok', "Đã cập nhật trạng thái bộ đề #{$setId} sang [{$newStatus}].");
        } else {
            admin_flash_set('warn', 'Không thể cập nhật trạng thái (thiếu cột trạng thái hoặc dữ liệu không hợp lệ).');
        }
        header('Location: quan_ly_chu_de.php');
        exit;
    }

    if ($action === 'add_topic' && $tblTopics !== null) {
        $topicName = norm_line((string)($_POST['topic_name'] ?? ''));
        $tCols = admin_table_columns($pdo, $tblTopics);
        $nameCol = admin_pick_col($tCols, ['name', 'ten_chu_de', 'title', 'chu_de']);
        if ($topicName !== '' && $nameCol !== null) {
            $stmt = $pdo->prepare("INSERT INTO `{$tblTopics}` (`{$nameCol}`) VALUES (:name)");
            $stmt->execute([':name' => $topicName]);
            admin_flash_set('ok', 'Đã thêm chủ đề mới: ' . $topicName);
        } else {
            admin_flash_set('warn', 'Tên chủ đề không được để trống.');
        }
        header('Location: quan_ly_chu_de.php');
        exit;
    }
}

// Lọc danh sách bộ đề
$filterTopic  = trim((string)($_GET['topic'] ?? ''));
$filterStatus = trim((string)($_GET['status'] ?? ''));

$topicList = TOPICS;
if ($tblTopics !== null) {
    $tCols = admin_table_columns($pdo, $tblTopics);
    $nameCol = admin_pick_col($tCols, ['name', 'ten_chu_de', 'title', 'chu_de']);
    if ($nameCol !== null) {
        $dbTopics = $pdo->query("SELECT DISTINCT `{$nameCol}` FROM `{$tblTopics}` ORDER BY `{$nameCol}` ASC")->fetchAll(PDO::FETCH_COLUMN);
        if (!empty($dbTopics)) {
            $topicList = $dbTopics;
        }
    }
}

$sets = [];
if ($tblSets !== null) {
    $setCols   = admin_table_columns($pdo, $tblSets);
    $idCol     = admin_pick_col($setCols, ['id', 'ma_bo_de', 'set_id']) ?? 'id';
    $titleCol  = admin_pick_col($setCols, ['title', 'ten_bo_de', 'ten_bo_cau_hoi', 'name']);
    $topicCol  = admin_pick_col($setCols, ['topic', 'chu_de', 'ten_chu_de', 'topic_id']);
    $levelCol  = admin_pick_col($setCols, ['level', 'cap_hoc', 'grade']);
    $lessonCol = admin_pick_col($setCols, ['lesson', 'bai_hoc', 'bai_nho']);
    $statusCol = admin_pick_col($setCols, ['status', 'trang_thai']);

    $qCountExpr = '0 AS q_count';
    if ($tblQuestions !== null) {
        $qCols = admin_table_columns($pdo, $tblQuestions);
        $qFk = admin_pick_col($qCols, ['set_id', 'question_set_id', 'bo_cau_hoi_id', 'bo_de_id', 'ma_bo_de']);
        if ($qFk !== null) {
            $qCountExpr = "(SELECT COUNT(*) FROM `{$tblQuestions}` q WHERE q.`{$qFk}` = s.`{$idCol}`) AS q_count";
        }
    }

    $select = [
        "s.`{$idCol}` AS id",
        $titleCol ? "s.`{$titleCol}` AS title" : "CONCAT('Bộ đề #', s.`{$idCol}`) AS title",
        $topicCol ? "s.`{$topicCol}` AS topic" : "'' AS topic",
        $levelCol ? "s.`{$levelCol}` AS level" : "'' AS level",
        $lessonCol ? "s.`{$lessonCol}` AS lesson" : "'' AS lesson",
        $statusCol ? "s.`{$statusCol}` AS status" : "'draft' AS status",
        $qCountExpr,
    ];

    $where = [];
    $params = [];
    if ($filterTopic !== '' && $topicCol !== null) {
        $where[] = "s.`{$topicCol}` = :topic";
        $params[':topic'] = $filterTopic;
    }
    if ($filterStatus !== '' && $statusCol !== null) {
        $where[] = "s.`{$statusCol}` = :status";
        $params[':status'] = $filterStatus;
    }

    $sql = 'SELECT ' . implode(', ', $select) . " FROM `{$tblSets}` s";
    if (!empty($where)) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= " ORDER BY s.`{$idCol}` DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $sets = $stmt->fetchAll();
}

admin_page_start('Quản lý Chủ đề & Bộ đề', 'topics', $admin);
?>

<div class="card">
    <h2>Danh mục Chủ đề hệ thống</h2>
    <p class="muted">Danh sách chủ đề chuẩn dùng chung với trang lọc của Người học và trang soạn của Người biên soạn.</p>
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;">
        <?php foreach ($topicList as $tp): ?>
            <span class="badge badge-role-learner"><?= e((string)$tp) ?></span>
        <?php endforeach; ?>
    </div>

    <?php if ($tblTopics !== null): ?>
        <form method="post" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_topic">
            <input type="text" name="topic_name" placeholder="Nhập tên chủ đề mới..." required>
            <button type="submit" class="btn btn-sm">+ Thêm chủ đề</button>
        </form>
    <?php endif; ?>
</div>

<div class="card">
    <h2>Điều phối trạng thái xuất bản & đóng bộ đề</h2>
    <form method="get" class="row" style="margin-bottom:12px;">
        <div class="group">
            <label class="lbl">Lọc theo chủ đề</label>
            <select name="topic">
                <option value="">-- Tất cả chủ đề --</option>
                <?php foreach ($topicList as $tp): ?>
                    <option value="<?= e((string)$tp) ?>" <?= $filterTopic === (string)$tp ? 'selected' : '' ?>><?= e((string)$tp) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="group">
            <label class="lbl">Lọc theo trạng thái</label>
            <select name="status">
                <option value="">-- Tất cả trạng thái --</option>
                <option value="published" <?= $filterStatus === 'published' ? 'selected' : '' ?>>Đã xuất bản (published)</option>
                <option value="draft" <?= $filterStatus === 'draft' ? 'selected' : '' ?>>Bản nháp (draft)</option>
                <option value="closed" <?= $filterStatus === 'closed' ? 'selected' : '' ?>>Đã đóng (closed)</option>
            </select>
        </div>
        <div class="group" style="display:flex;align-items:flex-end;gap:8px;">
            <button type="submit" class="btn">Lọc</button>
            <a class="btn btn-secondary" href="quan_ly_chu_de.php">Đặt lại</a>
        </div>
    </form>

    <?php if (empty($sets)): ?>
        <p class="muted">Không có bộ đề phù hợp bộ lọc.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên bộ đề</th>
                    <th>Chủ đề / Cấp / Bài</th>
                    <th>Số câu</th>
                    <th>Trạng thái</th>
                    <th>Điều phối</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($sets as $s): ?>
                    <tr>
                        <td>#<?= (int)$s['id'] ?></td>
                        <td><strong><?= e((string)$s['title']) ?></strong></td>
                        <td>
                            <?= e((string)$s['topic']) ?>
                            <?php if ($s['level'] !== ''): ?> · <span class="muted"><?= e((string)$s['level']) ?></span><?php endif; ?>
                            <?php if ($s['lesson'] !== ''): ?> · <span class="muted"><?= e((string)$s['lesson']) ?></span><?php endif; ?>
                        </td>
                        <td><?= (int)$s['q_count'] ?> câu</td>
                        <td><?= admin_status_badge((string)$s['status']) ?></td>
                        <td>
                            <form method="post" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="set_status">
                                <input type="hidden" name="set_id" value="<?= (int)$s['id'] ?>">
                                <select name="status">
                                    <option value="draft" <?= $s['status'] === 'draft' ? 'selected' : '' ?>>Bản nháp</option>
                                    <option value="published" <?= $s['status'] === 'published' ? 'selected' : '' ?>>Xuất bản</option>
                                    <option value="closed" <?= $s['status'] === 'closed' ? 'selected' : '' ?>>Đóng bộ đề</option>
                                </select>
                                <button type="submit" class="btn btn-sm">Lưu</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php page_end(); ?>
