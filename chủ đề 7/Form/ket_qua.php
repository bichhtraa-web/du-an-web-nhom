<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/dung_chung.php';

$userId    = (int)($_SESSION['user_id'] ?? 1);
$attemptId = isset($_GET['attempt_id']) ? (int)$_GET['attempt_id'] : 0;

$stmt = $pdo->prepare('
    SELECT a.id, a.quiz_set_id, a.correct_count, a.total_questions, a.score, a.submitted_at,
           qs.title AS set_title, qs.topic, qs.level_name, c.name AS category_name
    FROM attempts a
    JOIN quiz_sets qs ON qs.id = a.quiz_set_id
    LEFT JOIN categories c ON c.id = qs.category_id
    WHERE a.id = ? AND a.user_id = ?
');
$stmt->execute([$attemptId, $userId]);
$attempt = $stmt->fetch();

if (!$attempt) {
    page_start('Không tìm thấy kết quả');
    echo '<div class="card"><div class="warn">Không tìm thấy kết quả làm bài này.</div><a class="btn" href="loc_bo_cau_hoi.php">Quay lại danh sách</a></div>';
    page_end();
    exit;
}

$stmtAns = $pdo->prepare('
    SELECT q.question_text, q.image_url, q.option_a, q.option_b, q.option_c, q.option_d,
           q.correct_option, q.explanation,
           aa.selected_option, aa.is_correct
    FROM attempt_answers aa
    JOIN questions q ON q.id = aa.question_id
    WHERE aa.attempt_id = ?
    ORDER BY aa.id ASC
');
$stmtAns->execute([$attemptId]);
$details = $stmtAns->fetchAll();

page_start('Kết quả: ' . $attempt['set_title']);
?>
<div class="card">
    <h1>Kết quả làm bài</h1>
    <p style="margin-top:-6px;color:#475569;font-size:14px;">
        Bộ câu hỏi: <strong><?= e($attempt['set_title']) ?></strong> &bull;
        Chủ đề: <strong><?= e((string)($attempt['category_name'] ?? $attempt['topic'])) ?></strong> &bull;
        Nộp lúc: <strong><?= e(date('d/m/Y H:i', strtotime($attempt['submitted_at']))) ?></strong>
    </p>

    <div style="display:flex;gap:16px;flex-wrap:wrap;margin:18px 0;">
        <div style="flex:1 1 160px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:10px;padding:16px;text-align:center;">
            <div style="font-size:13px;color:#1e40af;font-weight:600;">ĐIỂM SỐ</div>
            <div style="font-size:32px;font-weight:800;color:#1d4ed8;margin-top:4px;"><?= e((string)$attempt['score']) ?> / 10</div>
        </div>
        <div style="flex:1 1 160px;background:#ecfdf5;border:1px solid #a7f3d0;border-radius:10px;padding:16px;text-align:center;">
            <div style="font-size:13px;color:#065f46;font-weight:600;">SỐ CÂU ĐÚNG</div>
            <div style="font-size:32px;font-weight:800;color:#059669;margin-top:4px;"><?= e($attempt['correct_count'] . '/' . $attempt['total_questions']) ?></div>
        </div>
    </div>

    <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:22px;">
        <a class="btn" href="lam_bai_nop_bai.php?set_id=<?= e((string)$attempt['quiz_set_id']) ?>">Làm lại bộ này</a>
        <a class="btn btn-secondary" href="lich_su_lam_bai.php">Xem lịch sử</a>
        <a class="btn btn-secondary" href="loc_bo_cau_hoi.php">Chọn bộ khác</a>
    </div>

    <h2>Chi tiết đáp án</h2>
    <?php foreach ($details as $idx => $row): ?>
        <?php
        $isCorrect = (int)$row['is_correct'] === 1;
        $selected  = $row['selected_option'];
        $opts = [
            'A' => $row['option_a'],
            'B' => $row['option_b'],
            'C' => $row['option_c'],
            'D' => $row['option_d'],
        ];
        $boxBorder = $isCorrect ? '#86efac' : '#fca5a5';
        $boxBg     = $isCorrect ? '#f0fdf4' : '#fef2f2';
        $cleanText = preg_replace('/^Câu\s+\d+\s*:\s*/u', '', $row['question_text']);
        ?>
        <div class="q-box" style="border-color:<?= $boxBorder ?>;background:<?= $boxBg ?>;">
            <div class="lbl">
                Câu <?= $idx + 1 ?>: <?= e((string)$cleanText) ?>
                <span style="float:right;font-size:12.5px;color:<?= $isCorrect ? '#166534' : '#991b1b' ?>;">
                    <?= $isCorrect ? '✔ Đúng' : '✘ Sai' ?>
                </span>
            </div>

            <?php if (!empty($row['image_url'])): ?>
                <div style="margin:10px 0;">
                    <img src="<?= e($row['image_url']) ?>" alt="Hình minh họa"
                         style="max-width:100%;max-height:280px;border-radius:8px;border:1px solid #cbd5e1;">
                </div>
            <?php endif; ?>

            <?php foreach ($opts as $k => $text): ?>
                <?php
                $tag = '';
                $style = 'padding:4px 8px;border-radius:5px;margin:4px 0;font-size:14px;';
                if ($k === $row['correct_option']) {
                    $style .= 'background:#dcfce7;color:#166534;font-weight:600;';
                    $tag = ' (Đáp án đúng)';
                } elseif ($k === $selected && !$isCorrect) {
                    $style .= 'background:#fee2e2;color:#991b1b;font-weight:600;';
                    $tag = ' (Bạn chọn)';
                }
                ?>
                <div style="<?= $style ?>"><?= e($k . '. ' . $text . $tag) ?></div>
            <?php endforeach; ?>

            <?php if ($selected === null): ?>
                <div class="err" style="margin-top:6px;">Bạn chưa chọn đáp án cho câu này.</div>
            <?php endif; ?>

            <?php if (!empty($row['explanation'])): ?>
                <div style="margin-top:8px;padding:8px 10px;background:#fff;border-left:3px solid #2563eb;border-radius:4px;font-size:13.5px;color:#334155;">
                    <strong>Giải thích:</strong> <?= e($row['explanation']) ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
<?php page_end(); ?>