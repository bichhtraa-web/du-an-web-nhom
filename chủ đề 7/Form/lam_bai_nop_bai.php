<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/dung_chung.php';

$userId = (int)($_SESSION['user_id'] ?? 1);
$setId  = isset($_GET['set_id']) ? (int)$_GET['set_id'] : 1;
$limit  = isset($_GET['limit']) ? max(0, (int)$_GET['limit']) : 0;

$stmtSet = $pdo->prepare('
    SELECT qs.id, qs.title, qs.topic, qs.level_name, c.name AS category_name, l.title AS lesson_title
    FROM quiz_sets qs
    LEFT JOIN categories c ON c.id = qs.category_id
    LEFT JOIN lessons l ON l.id = qs.lesson_id
    WHERE qs.id = ? AND qs.status = ?
');
$stmtSet->execute([$setId, 'published']);
$quizSet = $stmtSet->fetch();

if (!$quizSet) {
    page_start('Không tìm thấy bộ câu hỏi');
    echo '<div class="card"><div class="warn">Bộ câu hỏi không tồn tại hoặc chưa được xuất bản.</div><a class="btn" href="loc_bo_cau_hoi.php">Quay lại danh sách</a></div>';
    page_end();
    exit;
}

$sessionKey = 'quiz_qids_' . $setId . '_' . $limit;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $qids = $_SESSION[$sessionKey] ?? [];
    if (!empty($qids)) {
        $placeholders = implode(',', array_fill(0, count($qids), '?'));
        $stmtQ = $pdo->prepare("
            SELECT id, question_text, image_url, option_a, option_b, option_c, option_d, correct_option
            FROM questions
            WHERE quiz_set_id = ? AND id IN ($placeholders)
            ORDER BY FIELD(id, $placeholders)
        ");
        $stmtQ->execute(array_merge([$setId], $qids, $qids));
        $questions = $stmtQ->fetchAll();
    } else {
        $questions = [];
    }
} else {
    if ($limit > 0) {
        $stmtQ = $pdo->prepare('
            SELECT id, question_text, image_url, option_a, option_b, option_c, option_d, correct_option
            FROM questions
            WHERE quiz_set_id = :set_id
            ORDER BY RAND()
            LIMIT :lim
        ');
        $stmtQ->bindValue(':set_id', $setId, PDO::PARAM_INT);
        $stmtQ->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmtQ->execute();
    } else {
        $stmtQ = $pdo->prepare('
            SELECT id, question_text, image_url, option_a, option_b, option_c, option_d, correct_option
            FROM questions
            WHERE quiz_set_id = ?
            ORDER BY id ASC
        ');
        $stmtQ->execute([$setId]);
    }
    $questions = $stmtQ->fetchAll();
    $_SESSION[$sessionKey] = array_map(static fn(array $row): int => (int)$row['id'], $questions);
}

$picked = [];
$errors = [];
$savedError = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($questions)) {
    if (!verify_csrf()) {
        $savedError = 'Phiên gửi biểu mẫu không hợp lệ. Vui lòng tải lại trang và thử lại.';
    } else {
        $correct = 0;
        $answerDetails = [];

        foreach ($questions as $q) {
            $qid = (int)$q['id'];
            $val = trim((string)($_POST['q_' . $qid] ?? ''));
            $isCorrect = 0;

            if ($val === '') {
                $picked[$qid] = '';
                $errors[$qid] = 'Chưa chọn (bỏ trống sẽ tính sai khi chấm).';
                $selectedForDb = null;
            } elseif (!in_array($val, ['A', 'B', 'C', 'D'], true)) {
                $picked[$qid] = '';
                $errors[$qid] = 'Phương án không hợp lệ.';
                $selectedForDb = null;
            } else {
                $picked[$qid] = $val;
                $selectedForDb = $val;
                if ($val === $q['correct_option']) {
                    $correct++;
                    $isCorrect = 1;
                }
            }

            $answerDetails[] = [
                'question_id' => $qid,
                'selected_option' => $selectedForDb,
                'is_correct' => $isCorrect,
            ];
        }

        $total = count($questions);
        $score = round(10 * $correct / $total, 2);

        $pdo->beginTransaction();
        try {
            $stmtAttempt = $pdo->prepare('
                INSERT INTO attempts (user_id, quiz_set_id, correct_count, total_questions, score)
                VALUES (?, ?, ?, ?, ?)
            ');
            $stmtAttempt->execute([$userId, $setId, $correct, $total, $score]);
            $attemptId = (int)$pdo->lastInsertId();

            $stmtAns = $pdo->prepare('
                INSERT INTO attempt_answers (attempt_id, question_id, selected_option, is_correct)
                VALUES (?, ?, ?, ?)
            ');
            foreach ($answerDetails as $detail) {
                $stmtAns->execute([
                    $attemptId,
                    $detail['question_id'],
                    $detail['selected_option'],
                    $detail['is_correct'],
                ]);
            }

            $pdo->commit();
            unset($_SESSION[$sessionKey]);
            header('Location: ket_qua.php?attempt_id=' . $attemptId);
            exit;
        } catch (Throwable $ex) {
            $pdo->rollBack();
            $savedError = 'Không thể lưu kết quả vào cơ sở dữ liệu.';
        }
    }
}

page_start('Làm bài: ' . $quizSet['title']);
?>
<div class="card">
    <h1><?= e($quizSet['title']) ?></h1>
    <p style="margin-top:-6px;color:#475569;font-size:14px;">
        Chủ đề: <strong><?= e((string)($quizSet['category_name'] ?? $quizSet['topic'])) ?></strong>
        <?php if (!empty($quizSet['level_name'])): ?>
            &bull; Cấp học: <strong><?= e($quizSet['level_name']) ?></strong>
        <?php endif; ?>
        <?php if (!empty($quizSet['lesson_title'])): ?>
            &bull; Bài: <strong><?= e($quizSet['lesson_title']) ?></strong>
        <?php endif; ?>
        <?php if ($limit > 0): ?>
            &bull; Chế độ: <strong>Ngẫu nhiên <?= e((string)count($questions)) ?> câu</strong>
        <?php endif; ?>
    </p>

    <?php if ($savedError !== null): ?><div class="warn"><?= e($savedError) ?></div><?php endif; ?>

    <?php if (empty($questions)): ?>
        <div class="warn">Không có câu hỏi nào (hoặc phiên làm bài đã hết hạn).</div>
        <a class="btn btn-secondary" href="loc_bo_cau_hoi.php">Quay lại danh sách</a>
    <?php else: ?>
        <form method="POST" novalidate>
            <?= csrf_field() ?>
            <?php foreach ($questions as $index => $q): ?>
                <?php
                $qid = (int)$q['id'];
                $cur = $picked[$qid] ?? '';
                $opts = [
                    'A' => $q['option_a'],
                    'B' => $q['option_b'],
                    'C' => $q['option_c'],
                    'D' => $q['option_d'],
                ];
                $cleanText = preg_replace('/^Câu\s+\d+\s*:\s*/u', '', $q['question_text']);
                ?>
                <div class="q-box">
                    <div class="lbl">Câu <?= $index + 1 ?>: <?= e((string)$cleanText) ?></div>

                    <?php if (!empty($q['image_url'])): ?>
                        <div style="margin:10px 0;">
                            <img src="<?= e($q['image_url']) ?>" alt="Hình minh họa"
                                 style="max-width:100%;max-height:280px;border-radius:8px;border:1px solid #cbd5e1;">
                        </div>
                    <?php endif; ?>

                    <?php foreach ($opts as $k => $label): ?>
                        <label class="opt">
                            <input type="radio" name="q_<?= e((string)$qid) ?>" value="<?= e($k) ?>" <?= $cur === $k ? 'checked' : '' ?>>
                            <?= e($k . '. ' . $label) ?>
                        </label>
                    <?php endforeach; ?>
                    <?php if (isset($errors[$qid])): ?><div class="err"><?= e($errors[$qid]) ?></div><?php endif; ?>
                </div>
            <?php endforeach; ?>
            <button class="btn" type="submit">Nộp bài</button>
            <a class="btn btn-secondary" href="loc_bo_cau_hoi.php" style="margin-left:8px;">Chọn bộ khác</a>
        </form>
    <?php endif; ?>
</div>
<?php page_end(); ?>
