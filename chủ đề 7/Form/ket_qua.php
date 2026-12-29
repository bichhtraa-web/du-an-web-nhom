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

$wrongCount = 0;
$blankCount = 0;
foreach ($details as $row) {
    $isOk = (int)$row['is_correct'] === 1;
    if ($row['selected_option'] === null || $row['selected_option'] === '') {
        $blankCount++;
    }
    if (!$isOk) {
        $wrongCount++;
    }
}

$totalQ = max(1, (int)$attempt['total_questions']);
$pct    = round(((int)$attempt['correct_count'] / $totalQ) * 100, 1);
$meta   = $_SESSION['last_attempt_meta_' . $attemptId] ?? null;

$fmtSec = static function (int $sec): string {
    $h = intdiv($sec, 3600);
    $m = intdiv($sec % 3600, 60);
    $s = $sec % 60;
    return $h > 0 ? sprintf('%02d:%02d:%02d', $h, $m, $s) : sprintf('%02d:%02d', $m, $s);
};

page_start('Kết quả: ' . $attempt['set_title']);
?>
<div class="card">
    <h1>Kết quả làm bài</h1>
    <p style="margin-top:-6px;color:#475569;font-size:14px;">
        Bộ câu hỏi: <strong><?= e((string)$attempt['set_title']) ?></strong> &bull;
        Chủ đề: <strong><?= e((string)($attempt['category_name'] ?? $attempt['topic'])) ?></strong> &bull;
        Nộp lúc: <strong><?= e(date('d/m/Y H:i', strtotime((string)$attempt['submitted_at']))) ?></strong>
    </p>

    <?php if (is_array($meta) && !empty($meta['started_at']) && !empty($meta['submitted_at'])): ?>
        <?php
        $startTs = strtotime((string)$meta['started_at']);
        $endTs   = strtotime((string)$meta['submitted_at']);
        $elapsed = (int)($meta['elapsed_sec'] ?? ($startTs && $endTs ? max(0, $endTs - $startTs) : 0));
        ?>
        <div class="q-box" style="background:#f8fafc;border-color:#cbd5e1;display:flex;flex-wrap:wrap;gap:18px;font-size:13.5px;color:#334155;">
            <span><strong>Thời gian bắt đầu:</strong> <?= e($startTs ? date('d/m/Y H:i:s', $startTs) : '—') ?></span>
            <span><strong>Thời gian kết thúc:</strong> <?= e($endTs ? date('d/m/Y H:i:s', $endTs) : '—') ?></span>
            <span><strong>Tổng thời gian làm bài:</strong> <strong><?= e($fmtSec($elapsed)) ?></strong></span>
        </div>
    <?php endif; ?>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:14px;margin:18px 0;">
        <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:10px;padding:16px;text-align:center;">
            <div style="font-size:12.5px;color:#1e40af;font-weight:700;">ĐIỂM SỐ</div>
            <div style="font-size:30px;font-weight:800;color:#1d4ed8;margin-top:4px;"><?= e((string)$attempt['score']) ?> / 10</div>
        </div>
        <div style="background:#ecfdf5;border:1px solid #a7f3d0;border-radius:10px;padding:16px;text-align:center;">
            <div style="font-size:12.5px;color:#065f46;font-weight:700;">SỐ CÂU ĐÚNG</div>
            <div style="font-size:30px;font-weight:800;color:#059669;margin-top:4px;"><?= e($attempt['correct_count'] . '/' . $attempt['total_questions']) ?> (<?= e((string)$pct) ?>%)</div>
        </div>
        <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:10px;padding:16px;text-align:center;">
            <div style="font-size:12.5px;color:#991b1b;font-weight:700;">SAI / BỎ TRỐNG</div>
            <div style="font-size:30px;font-weight:800;color:#dc2626;margin-top:4px;"><?= e((string)$wrongCount) ?> <span style="font-size:14px;font-weight:600;">(trống <?= e((string)$blankCount) ?>)</span></div>
        </div>
    </div>

    <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:22px;">
        <a class="btn" href="lam_bai_nop_bai.php?set_id=<?= e((string)$attempt['quiz_set_id']) ?>&amp;mode=practice">Ôn lại bộ này</a>
        <a class="btn btn-secondary" href="lam_bai_nop_bai.php?set_id=<?= e((string)$attempt['quiz_set_id']) ?>&amp;mode=exam">Thi lại (đếm ngược)</a>
        <a class="btn btn-secondary" href="lich_su_lam_bai.php">Xem lịch sử</a>
        <a class="btn btn-secondary" href="loc_bo_cau_hoi.php">Chọn bộ khác</a>
    </div>

    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
        <h2 style="margin:0;">Chi tiết đáp án</h2>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <button type="button" class="btn btn-sm tf-filter" data-filter="all">Tất cả</button>
            <button type="button" class="btn btn-sm btn-secondary tf-filter" data-filter="wrong">Chỉ câu sai / trống</button>
            <button type="button" class="btn btn-sm btn-secondary tf-filter" data-filter="correct">Chỉ câu đúng</button>
        </div>
    </div>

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
        $cleanText = preg_replace('/^Câu\s+\d+\s*:\s*/u', '', (string)$row['question_text']);
        ?>
        <div class="q-box tf-detail-item" data-state="<?= $isCorrect ? 'correct' : 'wrong' ?>"
             style="border-color:<?= $boxBorder ?>;background:<?= $boxBg ?>;">
            <div class="lbl">
                Câu <?= $idx + 1 ?>: <?= e((string)$cleanText) ?>
                <span style="float:right;font-size:12.5px;color:<?= $isCorrect ? '#166534' : '#991b1b' ?>;">
                    <?= $isCorrect ? '✔ Đúng' : '✘ Sai' ?>
                </span>
            </div>

            <?php if (!empty($row['image_url'])): ?>
                <div style="margin:10px 0;">
                    <img src="<?= e((string)$row['image_url']) ?>" alt="Hình minh họa"
                         style="max-width:100%;max-height:280px;border-radius:8px;border:1px solid #cbd5e1;">
                </div>
            <?php endif; ?>

            <?php foreach ($opts as $k => $text): ?>
                <?php
                if ($text === null || $text === '') {
                    continue;
                }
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
                <div style="<?= $style ?>"><?= e($k . '. ' . (string)$text . $tag) ?></div>
            <?php endforeach; ?>

            <?php if ($selected === null || $selected === ''): ?>
                <div class="err" style="margin-top:6px;">Bạn chưa chọn đáp án cho câu này.</div>
            <?php endif; ?>

            <?php if (!empty($row['explanation'])): ?>
                <div style="margin-top:8px;padding:8px 10px;background:#fff;border-left:3px solid #2563eb;border-radius:4px;font-size:13.5px;color:#334155;">
                    <strong>Giải thích:</strong> <?= e((string)$row['explanation']) ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>

<script>
(() => {
    const btns = document.querySelectorAll('.tf-filter');
    const items = document.querySelectorAll('.tf-detail-item');
    btns.forEach(btn => {
        btn.addEventListener('click', () => {
            const mode = btn.dataset.filter;
            btns.forEach(b => b.classList.toggle('btn-secondary', b !== btn));
            items.forEach(el => {
                el.style.display = (mode === 'all' || el.dataset.state === mode) ? '' : 'none';
            });
        });
    });
})();
</script>
<?php page_end(); ?>