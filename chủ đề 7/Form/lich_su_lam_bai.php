<?php
declare(strict_types=1);
require_once __DIR__ . '/dung_chung.php';

// Dữ liệu lịch sử mẫu của riêng người học đang đăng nhập (chưa nối CSDL)
$mockHistory = [
    ['id' => 101, 'set_title' => 'Ôn tập PHP cơ bản', 'topic' => 'Lập trình Web (PHP & MySQL)', 'correct' => 8, 'total' => 10, 'date' => '2026-12-10'],
    ['id' => 102, 'set_title' => 'SQL Join & Subquery', 'topic' => 'Cơ sở dữ liệu (SQL)', 'correct' => 7, 'total' => 10, 'date' => '2026-12-15'],
    ['id' => 103, 'set_title' => 'Cây nhị phân & Graph', 'topic' => 'Cấu trúc dữ liệu & Giải thuật', 'correct' => 9, 'total' => 10, 'date' => '2026-12-20'],
    ['id' => 104, 'set_title' => 'Form & Validation', 'topic' => 'Lập trình Web (PHP & MySQL)', 'correct' => 10, 'total' => 10, 'date' => '2026-12-22'],
];

$q         = norm_line((string)($_GET['q'] ?? ''));
$topic     = trim((string)($_GET['topic'] ?? ''));
$fromDate  = trim((string)($_GET['from_date'] ?? ''));
$toDate    = trim((string)($_GET['to_date'] ?? ''));
$errors    = [];

function is_valid_date(string $date): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    return $dt !== false && $dt->format('Y-m-d') === $date;
}

// 1. Validate từ khóa
if (u_len($q) > 100) {
    $errors['q'] = 'Từ khóa tối đa 100 ký tự.';
    $q = substr($q, 0, 100);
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

// Lọc trên dữ liệu mẫu nếu không có lỗi ngày
$filtered = array_filter($mockHistory, static function (array $row) use ($q, $topic, $fromDate, $toDate, $errors): bool {
    if ($q !== '' && stripos($row['set_title'], $q) === false) {
        return false;
    }
    if ($topic !== '' && $row['topic'] !== $topic) {
        return false;
    }
    if (!isset($errors['to_date'])) {
        if ($fromDate !== '' && $row['date'] < $fromDate) {
            return false;
        }
        if ($toDate !== '' && $row['date'] > $toDate) {
            return false;
        }
    }
    return true;
});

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
                <input type="date" id="from_date" name="from_date" value="<?= e($fromDate) ?>" class="<?= isset($errors['from_date']) ? 'is-invalid' : '' ?>" style="width:100%;padding:9px 12px;border:1px solid #cbd5e1;border-radius:6px;">
                <?php if (isset($errors['from_date'])): ?><div class="err"><?= e($errors['from_date']) ?></div><?php endif; ?>
            </div>
            <div class="group">
                <label class="lbl" for="to_date">Đến ngày</label>
                <input type="date" id="to_date" name="to_date" value="<?= e($toDate) ?>" class="<?= isset($errors['to_date']) ? 'is-invalid' : '' ?>" style="width:100%;padding:9px 12px;border:1px solid #cbd5e1;border-radius:6px;">
                <?php if (isset($errors['to_date'])): ?><div class="err"><?= e($errors['to_date']) ?></div><?php endif; ?>
            </div>
        </div>

        <button class="btn" type="submit">Lọc lịch sử</button>
    </form>

    <?php if (empty($filtered)): ?>
        <div class="err" style="color:#6b7280;">Không tìm thấy lượt làm bài nào phù hợp.</div>
    <?php else: ?>
        <table style="width:100%;border-collapse:collapse;font-size:14px;">
            <thead>
                <tr style="background:#f1f5f9;text-align:left;">
                    <th style="padding:10px;border:1px solid #e2e8f0;">Bộ câu hỏi</th>
                    <th style="padding:10px;border:1px solid #e2e8f0;">Chủ đề</th>
                    <th style="padding:10px;border:1px solid #e2e8f0;">Kết quả</th>
                    <th style="padding:10px;border:1px solid #e2e8f0;">Điểm</th>
                    <th style="padding:10px;border:1px solid #e2e8f0;">Ngày làm</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($filtered as $row): ?>
                    <?php $score = round(10 * $row['correct'] / $row['total'], 2); ?>
                    <tr>
                        <td style="padding:10px;border:1px solid #e2e8f0;"><?= e($row['set_title']) ?></td>
                        <td style="padding:10px;border:1px solid #e2e8f0;"><?= e($row['topic']) ?></td>
                        <td style="padding:10px;border:1px solid #e2e8f0;"><?= e($row['correct'] . '/' . $row['total']) ?></td>
                        <td style="padding:10px;border:1px solid #e2e8f0;"><strong><?= e((string)$score) ?></strong></td>
                        <td style="padding:10px;border:1px solid #e2e8f0;"><?= e($row['date']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?php page_end(); ?>