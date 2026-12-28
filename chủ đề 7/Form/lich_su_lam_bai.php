<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/dung_chung.php';

$userId   = (int)($_SESSION['user_id'] ?? 1); // Tạm dùng user id = 1 khi chưa có đăng nhập
$q        = norm_line((string)($_GET['q'] ?? ''));
$topic    = trim((string)($_GET['topic'] ?? ''));
$fromDate = trim((string)($_GET['from_date'] ?? ''));
$toDate   = trim((string)($_GET['to_date'] ?? ''));
$errors   = [];

// 1. Validate từ khóa
if (u_len($q) > 100) {
    $errors['q'] = 'Từ khóa tối đa 100 ký tự.';
    $q = function_exists('mb_substr') ? mb_substr($q, 0, 100, 'UTF-8') : substr($q, 0, 100);
}

// 2. Validate chủ đề theo whitelist
if ($topic !== '' && !in_array($topic, TOPICS, true)) {
    $errors['topic'] = 'Chủ đề không hợp lệ.';
    $topic = '';
}

// 3. Validate định dạng ngày (YYYY-MM-DD)
if ($fromDate !== '' && !is_valid_date($fromDate)) {
    $errors['from_date'] = 'Ngày bắt đầu không hợp lệ (YYYY-MM-DD).';
    $fromDate = '';
}
if ($toDate !== '' && !is_valid_date($toDate)) {
    $errors['to_date'] = 'Ngày kết thúc không hợp lệ (YYYY-MM-DD).';
    $toDate = '';
}

// 4. Quy tắc nghiệp vụ: từ ngày <= đến ngày
if ($fromDate !== '' && $toDate !== '' && $fromDate > $toDate) {
    $errors['to_date'] = 'Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu.';
}

// 5. Truy vấn dữ liệu thật từ MySQL
$sql = '
    SELECT a.id, qs.title AS set_title, qs.topic,
           a.correct_count, a.total_questions, a.score, a.submitted_at
    FROM attempts a
    JOIN quiz_sets qs ON qs.id = a.quiz_set_id
    WHERE a.user_id = :user_id
';
$params = [':user_id' => $userId];

if ($q !== '') {
    $sql .= ' AND qs.title LIKE :q';
    $params[':q'] = '%' . $q . '%';
}
if ($topic !== '') {
    $sql .= ' AND qs.topic = :topic';
    $params[':topic'] = $topic;
}
if (!isset($errors['to_date'])) {
    if ($fromDate !== '') {
        $sql .= ' AND DATE(a.submitted_at) >= :from_date';
        $params[':from_date'] = $fromDate;
    }
    if ($toDate !== '') {
        $sql .= ' AND DATE(a.submitted_at) <= :to_date';
        $params[':to_date'] = $toDate;
    }
}

$sql .= ' ORDER BY a.submitted_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$history = $stmt->fetchAll();

page_start('Lịch sử luyện tập cá nhân');
?>
<div class="card">
    <h1>Lịch sử luyện tập cá nhân</h1>

    <form method="GET" novalidate style="margin-bottom: 18px;">
        <div class="row">
            <div class="group">
                <label class="lbl" for="q">Tên bộ câu hỏi</label>
                <input type="text" id="q" name="q" value="<?= e($q) ?>" placeholder="Ví dụ: PHP, SQL..." class="<?= isset($errors['q']) ? 'is-invalid' : '' ?>">
                <?php if (isset($errors['q'])): ?><div class="err"><?= e($errors['q']) ?></div><?php endif; ?>
            </div>
            <div class="group">
                <label class="lbl" for="topic">Chủ đề</label>
                <select id="topic" name="topic" class="<?= isset($errors['topic']) ? 'is-invalid' : '' ?>">
                    <option value="">-- Tất cả --</option>
                    <?php foreach (TOPICS as $t): ?>
                        <option value="<?= e($t) ?>" <?= $topic === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['topic'])): ?><div class="err"><?= e($errors['topic']) ?></div><?php endif; ?>
            </div>
        </div>

        <div class="row">
            <div class="group">
                <label class="lbl" for="from_date">Từ ngày</label>
                <input type="date" id="from_date" name="from_date" value="<?= e($fromDate) ?>" class="<?= isset($errors['from_date']) ? 'is-invalid' : '' ?>">
                <?php if (isset($errors['from_date'])): ?><div class="err"><?= e($errors['from_date']) ?></div><?php endif; ?>
            </div>
            <div class="group">
                <label class="lbl" for="to_date">Đến ngày</label>
                <input type="date" id="to_date" name="to_date" value="<?= e($toDate) ?>" class="<?= isset($errors['to_date']) ? 'is-invalid' : '' ?>">
                <?php if (isset($errors['to_date'])): ?><div class="err"><?= e($errors['to_date']) ?></div><?php endif; ?>
            </div>
        </div>

        <button class="btn" type="submit">Lọc lịch sử</button>
    </form>

    <?php if (empty($history)): ?>
        <div class="warn">Chưa có lượt làm bài nào phù hợp.</div>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Bộ câu hỏi</th>
                    <th>Chủ đề</th>
                    <th>Kết quả</th>
                    <th>Điểm</th>
                    <th>Thời gian nộp</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($history as $row): ?>
                    <tr>
                        <td><?= e($row['set_title']) ?></td>
                        <td><?= e($row['topic']) ?></td>
                        <td><?= e($row['correct_count'] . '/' . $row['total_questions']) ?></td>
                        <td><strong><?= e((string)$row['score']) ?></strong></td>
                        <td><?= e(date('d/m/Y H:i', strtotime($row['submitted_at']))) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?php page_end(); ?>
