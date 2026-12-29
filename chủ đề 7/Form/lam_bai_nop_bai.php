<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/dung_chung.php';

$userId   = (int)($_SESSION['user_id'] ?? 1);
$userRole = (string)($_SESSION['role'] ?? 'learner');
$setId    = isset($_GET['set_id']) ? max(1, (int)$_GET['set_id']) : 1;
$limit    = isset($_GET['limit']) ? max(0, (int)$_GET['limit']) : 0;
$mode     = (($_GET['mode'] ?? 'practice') === 'exam') ? 'exam' : 'practice';

$isLearner       = ($userRole === 'learner');
$isExamCountdown = ($isLearner && $mode === 'exam');

$examDurationSec = isset($_GET['duration']) ? max(60, min(14400, (int)$_GET['duration'])) : 2700;

$draftDbReady = false;
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS quiz_drafts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            quiz_set_id INT NOT NULL,
            mode VARCHAR(16) NOT NULL DEFAULT 'practice',
            q_limit INT NOT NULL DEFAULT 0,
            question_ids_json LONGTEXT NOT NULL,
            answers_json LONGTEXT NOT NULL,
            flagged_json LONGTEXT NULL,
            started_at DATETIME NOT NULL,
            expires_at DATETIME NULL,
            updated_at DATETIME NOT NULL,
            UNIQUE KEY uq_user_set_mode_limit (user_id, quiz_set_id, mode, q_limit)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    try {
        $pdo->exec('ALTER TABLE quiz_drafts ADD COLUMN flagged_json LONGTEXT NULL AFTER answers_json');
    } catch (Throwable $e) {
        // Cột đã tồn tại
    }
    $draftDbReady = true;
} catch (Throwable $e) {
    error_log($e->getMessage());
}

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

$draftKey = "tf_draft_{$userId}_{$setId}_{$mode}_{$limit}";

$loadDraft = static function () use ($pdo, $draftDbReady, $userId, $setId, $mode, $limit, $draftKey): ?array {
    if ($draftDbReady) {
        $st = $pdo->prepare('
            SELECT question_ids_json, answers_json, flagged_json, started_at, expires_at, updated_at
            FROM quiz_drafts
            WHERE user_id = ? AND quiz_set_id = ? AND mode = ? AND q_limit = ?
            LIMIT 1
        ');
        $st->execute([$userId, $setId, $mode, $limit]);
        $row = $st->fetch();
        if (is_array($row)) {
            $qids    = json_decode((string)$row['question_ids_json'], true);
            $ans     = json_decode((string)$row['answers_json'], true);
            $flagged = json_decode((string)($row['flagged_json'] ?? '[]'), true);
            return [
                'question_ids' => is_array($qids) ? array_map('intval', $qids) : [],
                'answers'      => is_array($ans) ? $ans : [],
                'flagged'      => is_array($flagged) ? $flagged : [],
                'started_at'   => (string)$row['started_at'],
                'expires_at'   => $row['expires_at'] !== null ? (string)$row['expires_at'] : null,
                'updated_at'   => (string)$row['updated_at'],
            ];
        }
    }
    if (isset($_SESSION[$draftKey]) && is_array($_SESSION[$draftKey])) {
        return $_SESSION[$draftKey];
    }
    return null;
};

$saveDraft = static function (array $qids, array $answers, array $flagged, string $startedAt, ?string $expiresAt) use ($pdo, $draftDbReady, $userId, $setId, $mode, $limit, $draftKey): void {
    $now = date('Y-m-d H:i:s');
    $payload = [
        'question_ids' => array_values(array_map('intval', $qids)),
        'answers'      => $answers,
        'flagged'      => $flagged,
        'started_at'   => $startedAt,
        'expires_at'   => $expiresAt,
        'updated_at'   => $now,
    ];
    $_SESSION[$draftKey] = $payload;

    if ($draftDbReady) {
        $st = $pdo->prepare('
            INSERT INTO quiz_drafts
                (user_id, quiz_set_id, mode, q_limit, question_ids_json, answers_json, flagged_json, started_at, expires_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                question_ids_json = VALUES(question_ids_json),
                answers_json = VALUES(answers_json),
                flagged_json = VALUES(flagged_json),
                expires_at = VALUES(expires_at),
                updated_at = VALUES(updated_at)
        ');
        $st->execute([
            $userId,
            $setId,
            $mode,
            $limit,
            json_encode($payload['question_ids'], JSON_UNESCAPED_UNICODE),
            json_encode($payload['answers'], JSON_UNESCAPED_UNICODE),
            json_encode($payload['flagged'], JSON_UNESCAPED_UNICODE),
            $startedAt,
            $expiresAt,
            $now,
        ]);
    }
};

$deleteDraft = static function () use ($pdo, $draftDbReady, $userId, $setId, $mode, $limit, $draftKey): void {
    unset($_SESSION[$draftKey]);
    if ($draftDbReady) {
        $st = $pdo->prepare('DELETE FROM quiz_drafts WHERE user_id = ? AND quiz_set_id = ? AND mode = ? AND q_limit = ?');
        $st->execute([$userId, $setId, $mode, $limit]);
    }
};

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['action'] ?? '') === 'save_draft')) {
    header('Content-Type: application/json; charset=utf-8');
    if (!verify_csrf()) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'CSRF invalid']);
        exit;
    }
    $draft = $loadDraft();
    if ($draft === null || empty($draft['question_ids'])) {
        echo json_encode(['ok' => false, 'error' => 'No active draft']);
        exit;
    }
    $rawAnswers = $_POST['answers'] ?? [];
    $cleanAnswers = [];
    if (is_array($rawAnswers)) {
        foreach ($rawAnswers as $qid => $val) {
            $v = strtoupper(trim((string)$val));
            if (in_array($v, ['A', 'B', 'C', 'D'], true)) {
                $cleanAnswers[(string)(int)$qid] = $v;
            }
        }
    }
    $rawFlagged = $_POST['flagged'] ?? [];
    $cleanFlagged = [];
    if (is_array($rawFlagged)) {
        foreach ($rawFlagged as $qid => $val) {
            if ((string)$val === '1' || $val === true) {
                $cleanFlagged[(string)(int)$qid] = true;
            }
        }
    }
    try {
        $saveDraft(
            $draft['question_ids'],
            $cleanAnswers,
            $cleanFlagged,
            (string)$draft['started_at'],
            $draft['expires_at'] ?? null
        );
        echo json_encode(['ok' => true, 'saved_at' => date('H:i:s')]);
    } catch (Throwable $e) {
        error_log($e->getMessage());
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'Save failed']);
    }
    exit;
}

$draft = $loadDraft();
$nowTs = time();
$nowSql = date('Y-m-d H:i:s', $nowTs);

if ($draft !== null && !empty($draft['question_ids'])) {
    $qids = $draft['question_ids'];
    $placeholders = implode(',', array_fill(0, count($qids), '?'));
    $stmtQ = $pdo->prepare("
        SELECT id, question_text, image_url, option_a, option_b, option_c, option_d, correct_option
        FROM questions
        WHERE quiz_set_id = ? AND id IN ($placeholders)
        ORDER BY FIELD(id, $placeholders)
    ");
    $stmtQ->execute(array_merge([$setId], $qids, $qids));
    $questions = $stmtQ->fetchAll();
    $startedAt = (string)$draft['started_at'];
    $expiresAt = $draft['expires_at'] ?? ($isExamCountdown ? date('Y-m-d H:i:s', strtotime($startedAt) + $examDurationSec) : null);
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
    $qids = array_map(static fn(array $r): int => (int)$r['id'], $questions);
    $startedAt = $nowSql;
    $expiresAt = $isExamCountdown ? date('Y-m-d H:i:s', $nowTs + $examDurationSec) : null;
    if (!empty($qids)) {
        $saveDraft($qids, [], [], $startedAt, $expiresAt);
    }
}

$startedTs    = strtotime($startedAt) ?: $nowTs;
$expiresTs    = ($isExamCountdown && $expiresAt !== null) ? (strtotime($expiresAt) ?: ($startedTs + $examDurationSec)) : null;
$remainingSec = $isExamCountdown ? max(0, (int)$expiresTs - $nowTs) : 0;

$picked = [];
if ($draft !== null && is_array($draft['answers'] ?? null)) {
    foreach ($draft['answers'] as $k => $v) {
        $picked[(int)$k] = (string)$v;
    }
}

$flaggedMap = [];
if ($draft !== null && is_array($draft['flagged'] ?? null)) {
    foreach ($draft['flagged'] as $k => $v) {
        if (!empty($v)) {
            $flaggedMap[(int)$k] = true;
        }
    }
}

$errors = [];
$savedError = null;
$autoSubmitted = ($_POST['auto_submit'] ?? '') === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($questions)) {
    if (!verify_csrf()) {
        $savedError = 'Phiên gửi biểu mẫu không hợp lệ. Vui lòng tải lại trang và thử lại.';
    } else {
        $correct = 0;
        $answerDetails = [];
        $picked = [];

        foreach ($questions as $q) {
            $qid = (int)$q['id'];
            $val = strtoupper(trim((string)($_POST['q_' . $qid] ?? '')));
            $isCorrect = 0;

            if ($val === '') {
                $picked[$qid] = '';
                if (!$autoSubmitted) {
                    $errors[$qid] = 'Chưa chọn (bỏ trống sẽ tính sai khi chấm).';
                }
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
                'question_id'     => $qid,
                'selected_option' => $selectedForDb,
                'is_correct'      => $isCorrect,
            ];
        }

        $total = count($questions);
        $score = $total > 0 ? round(10 * $correct / $total, 2) : 0.0;
        $submittedAt = date('Y-m-d H:i:s');
        $elapsedSec = max(1, time() - $startedTs);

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
            $deleteDraft();
            $_SESSION['last_attempt_meta_' . $attemptId] = [
                'mode'         => $mode,
                'started_at'   => $startedAt,
                'submitted_at' => $submittedAt,
                'elapsed_sec'  => $elapsedSec,
            ];
            header('Location: ket_qua.php?attempt_id=' . $attemptId);
            exit;
        } catch (Throwable $ex) {
            $pdo->rollBack();
            error_log($ex->getMessage());
            $savedError = 'Không thể lưu kết quả vào cơ sở dữ liệu.';
        }
    }
}

$fmtDuration = static function (int $sec): string {
    $h = intdiv($sec, 3600);
    $m = intdiv($sec % 3600, 60);
    $s = $sec % 60;
    return $h > 0 ? sprintf('%02d:%02d:%02d', $h, $m, $s) : sprintf('%02d:%02d', $m, $s);
};

$totalQ = count($questions);
$doneCount = 0;
$flagCount = 0;
foreach ($questions as $q) {
    $qid = (int)$q['id'];
    if (($picked[$qid] ?? '') !== '') {
        $doneCount++;
    }
    if (!empty($flaggedMap[$qid])) {
        $flagCount++;
    }
}

page_start('Làm bài: ' . $quizSet['title']);
?>
<style>
    .wrap { max-width: 1180px !important; }
    .tf-exam-layout {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 274px;
        gap: 18px;
        align-items: start;
    }
    .tf-q-nav {
        position: sticky;
        top: 16px;
        background: #fff;
        border: 1px solid #cbd5e1;
        border-radius: 12px;
        box-shadow: 0 6px 20px rgba(15, 23, 42, 0.08);
        overflow: hidden;
    }
    .tf-q-nav-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 14px;
        background: #1f4e79;
        color: #fff;
        font-size: 13.5px;
        font-weight: 700;
    }
    .tf-q-nav-toggle {
        display: none;
        background: rgba(255,255,255,0.16);
        color: #fff;
        border: 1px solid rgba(255,255,255,0.3);
        border-radius: 6px;
        padding: 2px 8px;
        font-size: 12px;
        cursor: pointer;
    }
    .tf-q-nav-body { padding: 12px; }
    .tf-q-legend {
        display: flex;
        flex-wrap: wrap;
        gap: 6px 12px;
        font-size: 12px;
        color: #475569;
        margin-bottom: 8px;
    }
    .tf-dot {
        display: inline-block;
        width: 9px;
        height: 9px;
        border-radius: 2px;
        margin-right: 4px;
        vertical-align: middle;
    }
    .tf-nav-filter {
        display: flex;
        gap: 6px;
        margin-bottom: 10px;
    }
    .tf-nav-filter button {
        flex: 1;
        appearance: none;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #334155;
        border-radius: 6px;
        padding: 4px 6px;
        font-size: 11.5px;
        font-weight: 700;
        cursor: pointer;
    }
    .tf-nav-filter button.is-active {
        background: #1f4e79;
        border-color: #1f4e79;
        color: #fff;
    }
    .tf-q-grid {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 6px;
    }
    .tf-q-btn {
        position: relative;
        appearance: none;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #1f2937;
        border-radius: 7px;
        padding: 7px 0;
        font-size: 12.5px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.12s ease;
    }
    .tf-q-btn:hover { border-color: #1971b8; }
    .tf-q-btn.is-done {
        background: #1971b8;
        border-color: #1971b8;
        color: #fff;
    }
    .tf-q-btn.is-flagged {
        border-color: #d97706;
        box-shadow: inset 0 0 0 1.5px #f59e0b;
    }
    .tf-q-btn.is-flagged:not(.is-done) {
        background: #fffbeb;
        color: #92400e;
    }
    .tf-q-btn.is-flagged::after {
        content: "";
        position: absolute;
        top: 2px;
        right: 2px;
        width: 6px;
        height: 6px;
        border-radius: 999px;
        background: #f59e0b;
    }
    .tf-q-btn.is-filtered-out { opacity: 0.28; }
    .tf-q-btn.is-active {
        outline: 2px solid #0f172a;
        outline-offset: 1px;
    }
    .q-head-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 10px;
    }
    .tf-flag-btn {
        appearance: none;
        flex: 0 0 auto;
        border: 1px solid #cbd5e1;
        background: #fff;
        color: #475569;
        border-radius: 7px;
        padding: 4px 10px;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
        white-space: nowrap;
    }
    .tf-flag-btn.is-flagged {
        background: #fef3c7;
        border-color: #f59e0b;
        color: #92400e;
    }
    .q-box.is-flagged { border-left: 4px solid #f59e0b; }
    .q-box.is-focus {
        border-color: #1971b8;
        box-shadow: 0 0 0 3px rgba(25, 113, 184, 0.14);
    }
    @media (max-width: 960px) {
        .tf-exam-layout { grid-template-columns: 1fr; }
        .tf-q-nav { order: -1; position: static; }
        .tf-q-nav-toggle { display: inline-block; }
        .tf-q-nav-body.is-collapsed { display: none; }
        .tf-q-grid { grid-template-columns: repeat(auto-fill, minmax(42px, 1fr)); }
    }
</style>

<div class="tf-exam-layout">
    <div class="card" style="margin-bottom:0;">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:14px;flex-wrap:wrap;">
            <div style="flex:1 1 300px;">
                <h1 style="margin-bottom:6px;"><?= e($quizSet['title']) ?></h1>
                <p style="margin:0 0 14px;color:#475569;font-size:14px;">
                    Chủ đề: <strong><?= e((string)($quizSet['category_name'] ?? $quizSet['topic'])) ?></strong>
                    <?php if (!empty($quizSet['level_name'])): ?> &bull; Cấp học: <strong><?= e($quizSet['level_name']) ?></strong><?php endif; ?>
                    <?php if (!empty($quizSet['lesson_title'])): ?> &bull; Bài: <strong><?= e($quizSet['lesson_title']) ?></strong><?php endif; ?>
                </p>
            </div>

            <?php if ($isExamCountdown): ?>
                <div style="margin-left:auto;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;padding:8px 14px;border-radius:10px;font-size:13.5px;font-weight:700;white-space:nowrap;">
                    ⏳ Còn lại: <span id="tfCountdown"><?= e($fmtDuration($remainingSec)) ?></span>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($savedError !== null): ?><div class="warn"><?= e($savedError) ?></div><?php endif; ?>

        <?php if (empty($questions)): ?>
            <div class="warn">Không có câu hỏi nào trong bộ đề này.</div>
            <a class="btn btn-secondary" href="loc_bo_cau_hoi.php">Quay lại danh sách</a>
        <?php else: ?>
            <form id="quizForm" method="POST" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="auto_submit" id="autoSubmitInput" value="0">

                <?php foreach ($questions as $index => $q): ?>
                    <?php
                    $qid = (int)$q['id'];
                    $cur = $picked[$qid] ?? '';
                    $isFlagged = !empty($flaggedMap[$qid]);
                    $opts = [
                        'A' => $q['option_a'],
                        'B' => $q['option_b'],
                        'C' => $q['option_c'],
                        'D' => $q['option_d'],
                    ];
                    $cleanText = preg_replace('/^Câu\s+\d+\s*:\s*/u', '', (string)$q['question_text']);
                    ?>
                    <div class="q-box <?= $isFlagged ? 'is-flagged' : '' ?>" id="q-box-<?= $index + 1 ?>" data-qindex="<?= $index + 1 ?>" data-qid="<?= $qid ?>">
                        <div class="q-head-row">
                            <div class="lbl" style="flex:1;">Câu <?= $index + 1 ?>: <?= e((string)$cleanText) ?></div>
                            <button type="button"
                                    class="tf-flag-btn <?= $isFlagged ? 'is-flagged' : '' ?>"
                                    data-qid="<?= $qid ?>"
                                    aria-pressed="<?= $isFlagged ? 'true' : 'false' ?>">
                                <?= $isFlagged ? '⚑ Đã đánh dấu' : '⚑ Đánh dấu' ?>
                            </button>
                        </div>
                        <?php if (!empty($q['image_url'])): ?>
                            <div style="margin:10px 0;">
                                <img src="<?= e($q['image_url']) ?>" alt="Hình minh họa"
                                     style="max-width:100%;max-height:280px;border-radius:8px;border:1px solid #cbd5e1;">
                            </div>
                        <?php endif; ?>
                        <?php foreach ($opts as $k => $label): ?>
                            <label class="opt">
                                <input class="tf-ans" type="radio" name="q_<?= e((string)$qid) ?>" data-qid="<?= e((string)$qid) ?>"
                                       value="<?= e($k) ?>" <?= $cur === $k ? 'checked' : '' ?>>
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

    <?php if (!empty($questions)): ?>
        <aside class="tf-q-nav" aria-label="Tiến độ câu hỏi">
            <div class="tf-q-nav-head">
                <span>Câu hỏi (<strong id="tfDoneCount"><?= $doneCount ?></strong>/<?= $totalQ ?>)</span>
                <button type="button" class="tf-q-nav-toggle" id="tfNavToggle">Thu gọn</button>
            </div>
            <div class="tf-q-nav-body" id="tfNavBody">
                <div class="tf-q-legend">
                    <span><i class="tf-dot" style="background:#1971b8;"></i>Đã làm</span>
                    <span><i class="tf-dot" style="background:#f8fafc;border:1px solid #cbd5e1;"></i>Chưa (<strong id="tfTodoCount"><?= $totalQ - $doneCount ?></strong>)</span>
                    <span><i class="tf-dot" style="background:#f59e0b;"></i>Xem lại (<strong id="tfFlagCount"><?= $flagCount ?></strong>)</span>
                </div>
                <div class="tf-nav-filter" role="group" aria-label="Lọc bảng câu hỏi">
                    <button type="button" class="is-active" data-nav-filter="all">Tất cả</button>
                    <button type="button" data-nav-filter="flagged">Cần xem lại</button>
                </div>
                <div class="tf-q-grid">
                    <?php foreach ($questions as $index => $q): ?>
                        <?php
                        $qid = (int)$q['id'];
                        $isDone = ($picked[$qid] ?? '') !== '';
                        $isFlagged = !empty($flaggedMap[$qid]);
                        ?>
                        <button type="button"
                                class="tf-q-btn <?= $isDone ? 'is-done' : '' ?> <?= $isFlagged ? 'is-flagged' : '' ?>"
                                data-target="q-box-<?= $index + 1 ?>"
                                data-qid="<?= $qid ?>">
                            <?= $index + 1 ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </aside>
    <?php endif; ?>
</div>

<script>
(() => {
    const form = document.getElementById('quizForm');
    if (!form) return;

    const storageKey = <?= json_encode($draftKey) ?>;
    const csrfInput  = form.querySelector('input[name="csrf_token"]');
    const isExam     = <?= $isExamCountdown ? 'true' : 'false' ?>;
    let remaining    = <?= (int)$remainingSec ?>;

    const doneEl = document.getElementById('tfDoneCount');
    const todoEl = document.getElementById('tfTodoCount');
    const flagEl = document.getElementById('tfFlagCount');
    const navBtns = Array.from(document.querySelectorAll('.tf-q-btn'));
    const qBoxes  = Array.from(document.querySelectorAll('.q-box[data-qid]'));
    const flagBtns = Array.from(document.querySelectorAll('.tf-flag-btn'));
    const filterBtns = Array.from(document.querySelectorAll('[data-nav-filter]'));

    const flaggedSet = new Set(
        flagBtns.filter(b => b.classList.contains('is-flagged')).map(b => String(b.dataset.qid))
    );
    let navFilter = 'all';

    function refreshNavStatus() {
        let done = 0;
        navBtns.forEach(btn => {
            const qid = String(btn.dataset.qid);
            const checked = !!form.querySelector(`input[name="q_${qid}"]:checked`);
            const isFlag = flaggedSet.has(qid);
            btn.classList.toggle('is-done', checked);
            btn.classList.toggle('is-flagged', isFlag);
            btn.classList.toggle('is-filtered-out', navFilter === 'flagged' && !isFlag);
            if (checked) done++;
        });
        const total = navBtns.length;
        if (doneEl) doneEl.textContent = String(done);
        if (todoEl) todoEl.textContent = String(Math.max(0, total - done));
        if (flagEl) flagEl.textContent = String(flaggedSet.size);
    }

    flagBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const qid = String(btn.dataset.qid);
            const nowFlag = !flaggedSet.has(qid);
            if (nowFlag) flaggedSet.add(qid); else flaggedSet.delete(qid);
            btn.classList.toggle('is-flagged', nowFlag);
            btn.setAttribute('aria-pressed', nowFlag ? 'true' : 'false');
            btn.textContent = nowFlag ? '⚑ Đã đánh dấu' : '⚑ Đánh dấu';
            const box = btn.closest('.q-box');
            if (box) box.classList.toggle('is-flagged', nowFlag);
            persistDraft(false);
        });
    });

    filterBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            navFilter = btn.dataset.navFilter || 'all';
            filterBtns.forEach(b => b.classList.toggle('is-active', b === btn));
            refreshNavStatus();
        });
    });

    navBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const box = document.getElementById(btn.dataset.target);
            if (!box) return;
            box.scrollIntoView({ behavior: 'smooth', block: 'center' });
            qBoxes.forEach(b => b.classList.remove('is-focus'));
            box.classList.add('is-focus');
            navBtns.forEach(b => b.classList.remove('is-active'));
            btn.classList.add('is-active');
        });
    });

    const toggleBtn = document.getElementById('tfNavToggle');
    const navBody   = document.getElementById('tfNavBody');
    if (toggleBtn && navBody) {
        toggleBtn.addEventListener('click', () => {
            const collapsed = navBody.classList.toggle('is-collapsed');
            toggleBtn.textContent = collapsed ? 'Mở' : 'Thu gọn';
        });
    }

    function collectAnswers() {
        const out = {};
        form.querySelectorAll('.tf-ans:checked').forEach(el => {
            out[el.dataset.qid] = el.value;
        });
        return out;
    }

    function restoreLocalIfEmpty() {
        try {
            const raw = localStorage.getItem(storageKey);
            if (!raw) return;
            const saved = JSON.parse(raw);
            if (!saved || typeof saved !== 'object') return;
            const ans = saved.answers || saved;
            if (ans && typeof ans === 'object') {
                Object.entries(ans).forEach(([qid, val]) => {
                    const radio = form.querySelector(`input[name="q_${qid}"][value="${val}"]`);
                    if (radio && !form.querySelector(`input[name="q_${qid}"]:checked`)) {
                        radio.checked = true;
                    }
                });
            }
            if (Array.isArray(saved.flagged)) {
                saved.flagged.forEach(qid => flaggedSet.add(String(qid)));
                flagBtns.forEach(btn => {
                    const qid = String(btn.dataset.qid);
                    const isFlag = flaggedSet.has(qid);
                    btn.classList.toggle('is-flagged', isFlag);
                    btn.setAttribute('aria-pressed', isFlag ? 'true' : 'false');
                    btn.textContent = isFlag ? '⚑ Đã đánh dấu' : '⚑ Đánh dấu';
                    const box = btn.closest('.q-box');
                    if (box) box.classList.toggle('is-flagged', isFlag);
                });
            }
        } catch (_) {}
    }

    let saveTimer = null;
    function persistDraft(immediate = false) {
        refreshNavStatus();
        const answers = collectAnswers();
        const flaggedArr = Array.from(flaggedSet);
        try {
            localStorage.setItem(storageKey, JSON.stringify({ answers, flagged: flaggedArr }));
        } catch (_) {}

        const send = () => {
            if (!csrfInput) return;
            const body = new URLSearchParams();
            body.set('action', 'save_draft');
            body.set('csrf_token', csrfInput.value);
            Object.entries(answers).forEach(([qid, val]) => body.set(`answers[${qid}]`, val));
            flaggedArr.forEach(qid => body.set(`flagged[${qid}]`, '1'));

            fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: body.toString(),
                keepalive: true
            }).catch(() => {});
        };

        if (immediate) {
            clearTimeout(saveTimer);
            send();
        } else {
            clearTimeout(saveTimer);
            saveTimer = setTimeout(send, 400);
        }
    }

    restoreLocalIfEmpty();
    refreshNavStatus();
    form.querySelectorAll('.tf-ans').forEach(el => el.addEventListener('change', () => persistDraft(false)));
    form.addEventListener('submit', () => {
        try { localStorage.removeItem(storageKey); } catch (_) {}
    });

    if (isExam) {
        const cdEl = document.getElementById('tfCountdown');
        const autoInp = document.getElementById('autoSubmitInput');
        const fmt = (sec) => {
            sec = Math.max(0, sec);
            const h = Math.floor(sec / 3600);
            const m = Math.floor((sec % 3600) / 60);
            const s = sec % 60;
            return h > 0
                ? `${String(h).padStart(2,'0')}:${String(m).padStart(2,'0')}:${String(s).padStart(2,'0')}`
                : `${String(m).padStart(2,'0')}:${String(s).padStart(2,'0')}`;
        };
        const tick = () => {
            if (cdEl) cdEl.textContent = fmt(remaining);
            if (remaining <= 0) {
                if (autoInp) autoInp.value = '1';
                persistDraft(true);
                form.submit();
                return;
            }
            remaining--;
            setTimeout(tick, 1000);
        };
        tick();
    }
})();
</script>
<?php page_end(); ?>