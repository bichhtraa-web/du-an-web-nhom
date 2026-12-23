<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/dung_chung.php';

$quizStatus = $_SESSION['demo_quiz']['status'] ?? 'draft';
$questions = $_SESSION['demo_questions'] ?? [];

$errors = [];
$message = '';
$content = '';
$options = ['', '', '', ''];
$correctIndex = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors['csrf'] = 'CSRF token không hợp lệ.';
    } elseif ($quizStatus === 'published') {
        $errors['locked'] = 'Không thể thêm/sửa câu hỏi trong bộ đã công bố.';
    } else {
        $content = norm_text((string)($_POST['content'] ?? ''));
        $rawOpts = $_POST['options'] ?? [];
        $correctRaw = $_POST['correct_index'] ?? null;

        if (u_len($content) < 5) {
            $errors['content'] = 'Nội dung câu hỏi cần ít nhất 5 ký tự.';
        }

        if (!is_array($rawOpts) || count($rawOpts) !== 4) {
            $errors['options'] = 'Mỗi câu hỏi bắt buộc có đủ 4 phương án.';
        } else {
            for ($i = 0; $i < 4; $i++) {
                $options[$i] = norm_line((string)($rawOpts[$i] ?? ''));
                if ($options[$i] === '') {
                    $errors["opt_$i"] = 'Phương án ' . ($i + 1) . ' không được để trống.';
                }
            }
        }

        if ($correctRaw === null || !is_scalar($correctRaw) || !in_array((string)$correctRaw, ['0', '1', '2', '3'], true)) {
            $errors['correct_index'] = 'Phải chọn đúng 1 đáp án hợp lệ (từ phương án 1 đến 4).';
        } else {
            $correctIndex = (int)$correctRaw;
        }

        if ($errors === []) {
            $questions[] = [
                'content'       => $content,
                'options'       => $options,
                'correct_index' => $correctIndex,
            ];
            $_SESSION['demo_questions'] = $questions;
            $message = 'Đã lưu câu hỏi. Hiện bộ có ' . count($questions) . '/5 câu tối thiểu để công bố.';
            $content = '';
            $options = ['', '', '', ''];
            $correctIndex = 0;
        }
    }
}

$qCount = count($questions);
$enoughQuestions = $qCount >= 5;

page_start('Thêm / sửa câu hỏi & 4 phương án');
?>
<div class="card">
    <h1>Thêm / sửa câu hỏi & 4 phương án</h1>
    <div class="<?= $enoughQuestions ? 'ok' : 'warn' ?>">
        Tiến độ bộ câu hỏi: <strong><?= $qCount ?> / 5 câu</strong>
        <?= $enoughQuestions ? '— Đủ số câu tối thiểu để công bố.' : '— Cần thêm ít nhất ' . (5 - $qCount) . ' câu trước khi công bố.' ?>
    </div>

    <?php if ($message !== ''): ?>
        <div class="ok"><?= e($message) ?></div>
    <?php endif; ?>
    <?php if (isset($errors['locked'])): ?>
        <div class="err" style="margin-bottom:10px;"><?= e($errors['locked']) ?></div>
    <?php endif; ?>

    <form method="POST" name="them_sua_cau_hoi" action="">
        <?= csrf_field() ?>

        <div class="group">
            <label class="lbl" for="q_content">Nội dung câu hỏi</label>
            <textarea
                id="q_content"
                name="content"
                class="<?= isset($errors['content']) ? 'is-invalid' : '' ?>"
                <?= $quizStatus === 'published' ? 'readonly' : 'required' ?>
            ><?= e($content) ?></textarea>
            <?php if (isset($errors['content'])): ?><div class="err"><?= e($errors['content']) ?></div><?php endif; ?>
        </div>

        <div class="group">
            <label class="lbl">4 phương án (tích chọn đúng 1 đáp án)</label>
            <?php if (isset($errors['options'])): ?><div class="err"><?= e($errors['options']) ?></div><?php endif; ?>
            <?php if (isset($errors['correct_index'])): ?><div class="err"><?= e($errors['correct_index']) ?></div><?php endif; ?>

            <?php for ($i = 0; $i < 4; $i++): ?>
                <div class="q-box">
                    <label class="opt">
                        <input
                            type="radio"
                            name="correct_index"
                            value="<?= $i ?>"
                            <?= ($correctIndex === $i) ? 'checked' : '' ?>
                            <?= $quizStatus === 'published' ? 'disabled' : 'required' ?>
                        >
                        <span>Đáp án đúng — Phương án <?= $i + 1 ?></span>
                    </label>
                    <input
                        type="text"
                        name="options[<?= $i ?>]"
                        value="<?= e($options[$i]) ?>"
                        placeholder="Nhập nội dung phương án <?= $i + 1 ?>"
                        class="<?= isset($errors["opt_$i"]) ? 'is-invalid' : '' ?>"
                        <?= $quizStatus === 'published' ? 'readonly' : 'required' ?>
                    >
                    <?php if (isset($errors["opt_$i"])): ?><div class="err"><?= e($errors["opt_$i"]) ?></div><?php endif; ?>
                </div>
            <?php endfor; ?>
        </div>

        <?php if ($quizStatus !== 'published'): ?>
            <button type="submit" class="btn">Lưu câu hỏi</button>
        <?php endif; ?>
    </form>
</div>

<?php if ($qCount > 0): ?>
<div class="card">
    <h2>Danh sách câu hỏi hiện có (<?= $qCount ?>)</h2>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Nội dung câu hỏi</th>
                <th>Đáp án đúng</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($questions as $idx => $q): ?>
                <tr>
                    <td><?= $idx + 1 ?></td>
                    <td><?= e((string)$q['content']) ?></td>
                    <td>Phương án <?= (int)$q['correct_index'] + 1 ?>: <?= e((string)$q['options'][$q['correct_index']]) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
<?php page_end(); ?>