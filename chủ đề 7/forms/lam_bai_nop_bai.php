<?php
declare(strict_types=1);
require_once __DIR__ . '/dung_chung.php';

$questions = [
    'q1' => ['text' => 'Câu 1: Hàm escape XSS trong PHP?', 'opts' => ['A' => 'trim()', 'B' => 'htmlspecialchars()', 'C' => 'md5()', 'D' => 'date()']],
    'q2' => ['text' => 'Câu 2: Mỗi câu hỏi chuẩn có mấy phương án?', 'opts' => ['A' => '2', 'B' => '3', 'C' => '4', 'D' => '5']],
];
$answerKey = ['q1' => 'B', 'q2' => 'C']; // Chỉ nằm ở server

$picked = [];
$errors = [];
$result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correct = 0;
    foreach ($questions as $qid => $q) {
        $val = trim((string)($_POST[$qid] ?? ''));
        if ($val === '') {
            $picked[$qid] = '';
            $errors[$qid] = 'Chưa chọn (bỏ trống sẽ tính sai khi chấm).';
            continue;
        }
        if (!array_key_exists($val, $q['opts'])) {
            $picked[$qid] = '';
            $errors[$qid] = 'Phương án không thuộc câu hỏi này.';
            continue;
        }
        $picked[$qid] = $val;
        if ($val === ($answerKey[$qid] ?? '')) {
            $correct++;
        }
    }
    $total = count($questions);
    $score = round(10 * $correct / $total, 2);
    $result = "Kết quả tạm tính (chưa lưu CSDL): {$correct}/{$total} câu đúng — Điểm: {$score}";
}

page_start('Làm bài trắc nghiệm');
?>
<div class="card">
    <h1>Làm bài & nộp bài</h1>
    <?php if ($result !== null): ?><div class="ok"><?= e($result) ?></div><?php endif; ?>
    <form method="POST" novalidate>
        <?php foreach ($questions as $qid => $q): ?>
            <?php $cur = $picked[$qid] ?? ''; ?>
            <div class="q-box">
                <div class="lbl"><?= e($q['text']) ?></div>
                <?php foreach ($q['opts'] as $k => $label): ?>
                    <label class="opt">
                        <input type="radio" name="<?= e($qid) ?>" value="<?= e($k) ?>" <?= $cur === $k ? 'checked' : '' ?>>
                        <?= e($k . '. ' . $label) ?>
                    </label>
                <?php endforeach; ?>
                <?php if (isset($errors[$qid])): ?><div class="err"><?= e($errors[$qid]) ?></div><?php endif; ?>
            </div>
        <?php endforeach; ?>
        <button class="btn" type="submit">Nộp bài</button>
    </form>
</div>
<?php page_end(); ?>