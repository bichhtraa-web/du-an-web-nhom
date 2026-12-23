<?php
declare(strict_types=1);
require_once __DIR__ . '/dung_chung.php';

$q = norm_line((string)($_GET['q'] ?? ''));
$topic = trim((string)($_GET['topic'] ?? ''));
$errors = [];

if (u_len($q) > 100) {
    $errors['q'] = 'Từ khóa tối đa 100 ký tự.';
    $q = substr($q, 0, 100);
}
if ($topic !== '' && !in_array($topic, TOPICS, true)) {
    $errors['topic'] = 'Chủ đề không hợp lệ.';
    $topic = '';
}

page_start('Tìm kiếm bộ câu hỏi');
?>
<div class="card">
    <h1>Tìm kiếm / Lọc bộ câu hỏi</h1>
    <form method="GET" novalidate>
        <div class="row">
            <div class="group">
                <label class="lbl">Từ khóa</label>
                <input type="text" name="q" value="<?= e($q) ?>" class="<?= isset($errors['q']) ? 'is-invalid' : '' ?>">
                <?php if (isset($errors['q'])): ?><div class="err"><?= e($errors['q']) ?></div><?php endif; ?>
            </div>
            <div class="group">
                <label class="lbl">Chủ đề</label>
                <select name="topic">
                    <option value="">-- Tất cả --</option>
                    <?php foreach (TOPICS as $t): ?>
                        <option value="<?= e($t) ?>" <?= $topic === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['topic'])): ?><div class="err"><?= e($errors['topic']) ?></div><?php endif; ?>
            </div>
        </div>
        <button class="btn" type="submit">Lọc</button>
    </form>
</div>
<?php page_end(); ?>