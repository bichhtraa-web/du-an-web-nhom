<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/dung_chung.php';

$statusMap = ['draft' => 'Nháp', 'published' => 'Đã công bố', 'closed' => 'Đã đóng'];

// Dữ liệu mẫu (khi nối PDO sẽ lấy từ DB theo quiz_id)
$quiz = $_SESSION['demo_quiz'] ?? [
    'id'          => 101,
    'title'       => 'Bộ câu hỏi PHP & MVC cơ bản',
    'topic'       => TOPICS[0],
    'description' => 'Ôn tập form, session, CSRF và PDO.',
    'status'      => 'draft',
    'version'     => 1,
];

$errors = [];
$message = '';
$clonedQuiz = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors['csrf'] = 'CSRF token không hợp lệ.';
    } else {
        $action = (string)($_POST['action'] ?? 'save');

        if ($action === 'clone') {
            $newTitle = norm_line((string)($_POST['new_title'] ?? ''));
            if (u_len($newTitle) < 4) {
                $errors['new_title'] = 'Tên bản mới cần ít nhất 4 ký tự.';
            } else {
                $clonedQuiz = [
                    'id'          => (int)$quiz['id'] + 1,
                    'title'       => $newTitle,
                    'topic'       => (string)$quiz['topic'],
                    'description' => (string)$quiz['description'],
                    'status'      => 'draft',
                    'version'     => (int)$quiz['version'] + 1,
                ];
                $_SESSION['demo_quiz'] = $clonedQuiz;
                $quiz = $clonedQuiz;
                $message = 'Đã tạo bản nháp mới (v' . $quiz['version'] . ') từ bộ đã công bố.';
            }
        } else {
            if (($quiz['status'] ?? 'draft') === 'published') {
                $errors['locked'] = 'Bộ câu hỏi đã công bố không thể sửa trực tiếp. Vui lòng tạo bản mới.';
            } else {
                $title = norm_line((string)($_POST['title'] ?? ''));
                $topic = (string)($_POST['topic'] ?? '');
                $description = norm_text((string)($_POST['description'] ?? ''));

                if (u_len($title) < 4) {
                    $errors['title'] = 'Tên bộ câu hỏi cần ít nhất 4 ký tự.';
                }
                if (!in_array($topic, TOPICS, true)) {
                    $errors['topic'] = 'Vui lòng chọn chủ đề hợp lệ.';
                }
                if ($errors === []) {
                    $quiz['title'] = $title;
                    $quiz['topic'] = $topic;
                    $quiz['description'] = $description;
                    $_SESSION['demo_quiz'] = $quiz;
                    $message = 'Đã lưu thông tin bộ câu hỏi (trạng thái: Nháp).';
                }
            }
        }
    }
}

$isPublished = (($quiz['status'] ?? 'draft') === 'published');
$badgeClass = match ($quiz['status']) {
    'published' => 'badge-published',
    'closed'    => 'badge-closed',
    default     => 'badge-draft',
};

page_start('Tạo / sửa bộ câu hỏi');
?>
<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
        <h1>Tạo / sửa bộ câu hỏi</h1>
        <span class="badge <?= e($badgeClass) ?>">
            <?= e($statusMap[$quiz['status']] ?? 'Nháp') ?> · v<?= (int)$quiz['version'] ?>
        </span>
    </div>

    <?php if ($message !== ''): ?>
        <div class="ok"><?= e($message) ?></div>
    <?php endif; ?>
    <?php if ($isPublished): ?>
        <div class="warn">Quy tắc nghiệp vụ: Bộ câu hỏi đã công bố không được sửa trực tiếp. Bạn chỉ có thể tạo bản mới.</div>
    <?php endif; ?>
    <?php foreach ($errors as $msg): ?>
        <div class="err" style="margin-bottom:8px;"><?= e($msg) ?></div>
    <?php endforeach; ?>

    <form method="POST" name="tao_sua_cau_hoi" action="">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">

        <div class="row">
            <div class="group">
                <label class="lbl" for="quiz_title">Tên bộ câu hỏi</label>
                <input
                    id="quiz_title"
                    type="text"
                    name="title"
                    value="<?= e((string)$quiz['title']) ?>"
                    class="<?= isset($errors['title']) ? 'is-invalid' : '' ?>"
                    <?= $isPublished ? 'readonly' : 'required' ?>
                >
            </div>
            <div class="group">
                <label class="lbl" for="quiz_topic">Chủ đề</label>
                <select
                    id="quiz_topic"
                    name="topic"
                    class="<?= isset($errors['topic']) ? 'is-invalid' : '' ?>"
                    <?= $isPublished ? 'disabled' : 'required' ?>
                >
                    <?php foreach (TOPICS as $t): ?>
                        <option value="<?= e($t) ?>" <?= ($quiz['topic'] === $t) ? 'selected' : '' ?>><?= e($t) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="group">
            <label class="lbl" for="quiz_desc">Mô tả</label>
            <textarea id="quiz_desc" name="description" <?= $isPublished ? 'readonly' : '' ?>><?= e((string)$quiz['description']) ?></textarea>
        </div>

        <?php if (!$isPublished): ?>
            <button type="submit" class="btn">Lưu bộ câu hỏi</button>
        <?php endif; ?>
    </form>

    <?php if ($isPublished): ?>
        <hr style="margin:20px 0;border:0;border-top:1px solid #e5e7eb;">
        <form method="POST" name="tao_sua_cau_hoi_clone" action="">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="clone">
            <div class="row">
                <div class="group">
                    <label class="lbl" for="new_title">Tên bản nháp mới</label>
                    <input
                        id="new_title"
                        type="text"
                        name="new_title"
                        placeholder="Ví dụ: Bộ câu hỏi PHP & MVC (Bản v2)"
                        class="<?= isset($errors['new_title']) ? 'is-invalid' : '' ?>"
                        required
                    >
                </div>
            </div>
            <button type="submit" class="btn btn-secondary">Tạo bản mới từ bộ đã công bố</button>
        </form>
    <?php endif; ?>
</div>
<?php page_end(); ?>