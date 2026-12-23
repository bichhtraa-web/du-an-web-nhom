<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/dung_chung.php';

$quiz = $_SESSION['demo_quiz'] ?? [
    'id'      => 101,
    'title'   => 'Bộ câu hỏi PHP & MVC cơ bản',
    'topic'   => TOPICS[0],
    'status'  => 'draft',
    'version' => 1,
];
$questions = $_SESSION['demo_questions'] ?? [];

$errors = [];
$message = '';

// Kiểm tra hợp lệ để công bố
$validationErrors = [];
if (count($questions) < 5) {
    $validationErrors[] = 'Bộ câu hỏi mới có ' . count($questions) . '/5 câu tối thiểu.';
}
foreach ($questions as $i => $q) {
    $opts = $q['options'] ?? [];
    $correct = $q['correct_index'] ?? -1;
    if (!is_array($opts) || count($opts) !== 4) {
        $validationErrors[] = 'Câu ' . ($i + 1) . ' chưa đủ 4 phương án.';
    }
    if (!is_int($correct) || $correct < 0 || $correct > 3) {
        $validationErrors[] = 'Câu ' . ($i + 1) . ' chưa có đúng 1 đáp án hợp lệ.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'CSRF token không hợp lệ.';
    } else {
        $targetAction = (string)($_POST['target_action'] ?? '');
        $confirmed = !empty($_POST['confirm_action']);

        if (!$confirmed) {
            $errors[] = 'Vui lòng tích xác nhận trước khi thay đổi trạng thái bộ câu hỏi.';
        } elseif ($targetAction === 'publish') {
            if ($quiz['status'] !== 'draft') {
                $errors[] = 'Chỉ bộ ở trạng thái Nháp mới được công bố.';
            } elseif ($validationErrors !== []) {
                $errors = array_merge($errors, $validationErrors);
            } else {
                $quiz['status'] = 'published';
                $_SESSION['demo_quiz'] = $quiz;
                $message = 'Đã công bố bộ câu hỏi thành công. Nội dung đã được khóa chỉnh sửa.';
            }
        } elseif ($targetAction === 'close') {
            if ($quiz['status'] !== 'published') {
                $errors[] = 'Chỉ bộ đang Công bố mới có thể đóng.';
            } else {
                $quiz['status'] = 'closed';
                $_SESSION['demo_quiz'] = $quiz;
                $message = 'Đã đóng bộ câu hỏi. Người học sẽ không thể làm bài mới trên bộ này.';
            }
        } else {
            $errors[] = 'Hành động không hợp lệ.';
        }
    }
}

page_start('Công bố / đóng bộ câu hỏi');
?>
<div class="card">
    <h1>Công bố / đóng bộ câu hỏi</h1>
    <p><strong>Bộ:</strong> <?= e((string)$quiz['title']) ?> · <strong>Chủ đề:</strong> <?= e((string)$quiz['topic']) ?></p>
    <p><strong>Trạng thái hiện tại:</strong> <?= e((string)$quiz['status']) ?> · <strong>Số câu:</strong> <?= count($questions) ?></p>

    <?php if ($message !== ''): ?>
        <div class="ok"><?= e($message) ?></div>
    <?php endif; ?>

    <?php if ($validationErrors !== [] && $quiz['status'] === 'draft'): ?>
        <div class="warn">
            <strong>Chưa đủ điều kiện công bố:</strong>
            <ul style="margin:6px 0 0 18px;">
                <?php foreach ($validationErrors as $ve): ?>
                    <li><?= e($ve) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php foreach ($errors as $err): ?>
        <div class="err" style="margin-bottom:8px;"><?= e($err) ?></div>
    <?php endforeach; ?>

    <form method="POST" name="cong_bo_cau_hoi" action="">
        <?= csrf_field() ?>

        <?php if ($quiz['status'] === 'draft'): ?>
            <input type="hidden" name="target_action" value="publish">
            <label class="opt" style="margin-bottom:14px;">
                <input type="checkbox" name="confirm_action" value="1" required>
                <span>Tôi xác nhận kiểm tra đáp án và công bố bộ câu hỏi (sau khi công bố sẽ không sửa trực tiếp).</span>
            </label>
            <button type="submit" class="btn" <?= $validationErrors !== [] ? 'disabled' : '' ?>>Công bố bộ câu hỏi</button>
        <?php elseif ($quiz['status'] === 'published'): ?>
            <input type="hidden" name="target_action" value="close">
            <label class="opt" style="margin-bottom:14px;">
                <input type="checkbox" name="confirm_action" value="1" required>
                <span>Tôi xác nhận đóng bộ câu hỏi này vì không còn sử dụng.</span>
            </label>
            <button type="submit" class="btn btn-danger">Đóng bộ câu hỏi</button>
        <?php else: ?>
            <div class="warn">Bộ câu hỏi đã ở trạng thái Đã đóng.</div>
        <?php endif; ?>
    </form>
</div>
<?php page_end(); ?>
