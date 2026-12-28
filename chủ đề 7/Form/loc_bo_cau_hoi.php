<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/dung_chung.php';

$q          = norm_line((string)($_GET['q'] ?? ''));
$categoryId = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
$levelName  = trim((string)($_GET['level'] ?? ''));
$lessonId   = isset($_GET['lesson_id']) ? (int)$_GET['lesson_id'] : 0;

const LEVELS = ['Cấp 1', 'Cấp 2', 'Cấp 3', 'Đại học', 'Sát hạch'];
$errors = [];

if (u_len($q) > 100) {
    $errors['q'] = 'Từ khóa tối đa 100 ký tự.';
    $q = function_exists('mb_substr') ? mb_substr($q, 0, 100, 'UTF-8') : substr($q, 0, 100);
}
if ($levelName !== '' && !in_array($levelName, LEVELS, true)) {
    $levelName = '';
}

// Lấy danh sách Chủ đề lớn
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();

// Lấy danh sách Bài nhỏ theo Chủ đề lớn / Cấp học đang chọn
$lessonSql = 'SELECT id, category_id, level_name, title FROM lessons WHERE 1=1';
$lessonParams = [];
if ($categoryId > 0) {
    $lessonSql .= ' AND category_id = :cid';
    $lessonParams[':cid'] = $categoryId;
}
if ($levelName !== '') {
    $lessonSql .= ' AND level_name = :lvl';
    $lessonParams[':lvl'] = $levelName;
}
$lessonSql .= ' ORDER BY level_name ASC, title ASC';
$stmtLessons = $pdo->prepare($lessonSql);
$stmtLessons->execute($lessonParams);
$lessons = $stmtLessons->fetchAll();

// Truy vấn danh sách bộ câu hỏi
$sql = '
    SELECT qs.id, qs.title, qs.topic, qs.level_name, qs.status,
           c.name AS category_name,
           l.title AS lesson_title,
           COUNT(qn.id) AS total_questions
    FROM quiz_sets qs
    LEFT JOIN categories c ON c.id = qs.category_id
    LEFT JOIN lessons l ON l.id = qs.lesson_id
    LEFT JOIN questions qn ON qn.quiz_set_id = qs.id
    WHERE qs.status = :status
';
$params = [':status' => 'published'];

if ($q !== '') {
    $sql .= ' AND qs.title LIKE :q';
    $params[':q'] = '%' . $q . '%';
}
if ($categoryId > 0) {
    $sql .= ' AND qs.category_id = :category_id';
    $params[':category_id'] = $categoryId;
}
if ($levelName !== '') {
    $sql .= ' AND qs.level_name = :level_name';
    $params[':level_name'] = $levelName;
}
if ($lessonId > 0) {
    $sql .= ' AND qs.lesson_id = :lesson_id';
    $params[':lesson_id'] = $lessonId;
}

$sql .= ' GROUP BY qs.id, qs.title, qs.topic, qs.level_name, qs.status, c.name, l.title
          ORDER BY qs.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$sets = $stmt->fetchAll();

page_start('Tìm kiếm bộ câu hỏi');
?>
<div class="card">
    <h1>Tìm kiếm / Lọc bộ câu hỏi</h1>
    <form method="GET" novalidate style="margin-bottom: 18px;">
        <div class="row">
            <div class="group">
                <label class="lbl" for="q">Từ khóa</label>
                <input type="text" id="q" name="q" value="<?= e($q) ?>" placeholder="Ví dụ: Đạo hàm, Biển báo, Tiếng Anh...">
                <?php if (isset($errors['q'])): ?><div class="err"><?= e($errors['q']) ?></div><?php endif; ?>
            </div>
            <div class="group">
                <label class="lbl" for="category_id">Chủ đề lớn</label>
                <select id="category_id" name="category_id" onchange="this.form.lesson_id.value='0'; this.form.submit();">
                    <option value="0">-- Tất cả chủ đề --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= e((string)$cat['id']) ?>" <?= $categoryId === (int)$cat['id'] ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="row">
            <div class="group">
                <label class="lbl" for="level">Cấp học</label>
                <select id="level" name="level" onchange="this.form.lesson_id.value='0'; this.form.submit();">
                    <option value="">-- Tất cả cấp học --</option>
                    <?php foreach (LEVELS as $lv): ?>
                        <option value="<?= e($lv) ?>" <?= $levelName === $lv ? 'selected' : '' ?>>
                            <?= e($lv) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="group">
                <label class="lbl" for="lesson_id">Bài nhỏ / Chuyên đề</label>
                <select id="lesson_id" name="lesson_id">
                    <option value="0">-- Tất cả bài nhỏ --</option>
                    <?php foreach ($lessons as $ls): ?>
                        <option value="<?= e((string)$ls['id']) ?>" <?= $lessonId === (int)$ls['id'] ? 'selected' : '' ?>>
                            <?= e($ls['title'] . ' (' . $ls['level_name'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <button class="btn" type="submit">Lọc</button>
        <a class="btn btn-secondary" href="loc_bo_cau_hoi.php" style="margin-left:8px;">Xóa bộ lọc</a>
    </form>

    <?php if (empty($sets)): ?>
        <div class="warn">Không tìm thấy bộ câu hỏi nào phù hợp.</div>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Tên bộ câu hỏi</th>
                    <th>Chủ đề lớn</th>
                    <th>Cấp học</th>
                    <th>Bài nhỏ</th>
                    <th>Số câu</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($sets as $set): ?>
                    <tr>
                        <td><?= e($set['title']) ?></td>
                        <td><?= e((string)($set['category_name'] ?? $set['topic'])) ?></td>
                        <td><?= e((string)($set['level_name'] ?? '—')) ?></td>
                        <td><?= e((string)($set['lesson_title'] ?? '—')) ?></td>
                        <td><?= e((string)$set['total_questions']) ?></td>
                        <td>
                            <form method="GET" action="lam_bai_nop_bai.php" style="display:flex;gap:6px;align-items:center;">
                                <input type="hidden" name="set_id" value="<?= e((string)$set['id']) ?>">
                                <select name="limit" style="width:auto;padding:5px 8px;font-size:13px;">
                                    <option value="0">Tất cả (<?= e((string)$set['total_questions']) ?>)</option>
                                    <?php foreach ([10, 20, 30, 50] as $opt): ?>
                                        <?php if ((int)$set['total_questions'] >= $opt): ?>
                                            <option value="<?= $opt ?>"><?= $opt ?> câu (trộn)</option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-sm" type="submit">Làm bài</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?php page_end(); ?>
