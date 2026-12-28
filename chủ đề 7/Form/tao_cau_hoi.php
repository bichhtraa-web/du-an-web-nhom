<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/dung_chung.php';

$userId = (int)($_SESSION['user_id'] ?? 1);
const LEVELS = ['Cấp 1', 'Cấp 2', 'Cấp 3', 'Đại học', 'Sát hạch'];
const Q_TYPES = [
    'mcq'        => 'Trắc nghiệm 4 phương án',
    'true_false' => 'Đúng / Sai',
    'essay'      => 'Tự luận',
];

$msg = null;
$err = null;
$tab = ($_GET['tab'] ?? 'manual') === 'upload' ? 'upload' : 'manual';

function resolve_quiz_set(PDO $pdo, int $userId, array $post): int
{
    $existingId = (int)($post['quiz_set_id'] ?? 0);
    if ($existingId > 0) {
        return $existingId;
    }

    $title = norm_line((string)($post['new_title'] ?? ''));
    $catId = (int)($post['category_id'] ?? 0);
    $level = trim((string)($post['level_name'] ?? 'Đại học'));
    if ($title === '') {
        throw new RuntimeException('Vui lòng chọn bộ đề có sẵn hoặc nhập tên bộ đề mới.');
    }
    if (!in_array($level, LEVELS, true)) {
        $level = 'Đại học';
    }

    $topicName = 'Tự tạo';
    if ($catId > 0) {
        $stCat = $pdo->prepare('SELECT name FROM categories WHERE id = ?');
        $stCat->execute([$catId]);
        $catName = $stCat->fetchColumn();
        if (is_string($catName) && $catName !== '') {
            $topicName = $catName . ' - ' . $level;
        }
    } else {
        $catId = null;
    }

    $st = $pdo->prepare('
        INSERT INTO quiz_sets (category_id, lesson_id, level_name, title, topic, status, author_id)
        VALUES (?, NULL, ?, ?, ?, ?, ?)
    ');
    $st->execute([$catId, $level, $title, $topicName, 'published', $userId]);
    return (int)$pdo->lastInsertId();
}

function read_docx_xml(string $tmpPath): ?string
{
    if (class_exists('ZipArchive')) {
        $zip = new ZipArchive();
        if ($zip->open($tmpPath) === true) {
            $xml = $zip->getFromName('word/document.xml');
            $zip->close();
            if (is_string($xml) && $xml !== '') {
                return $xml;
            }
        }
    }

    // Đọc trực tiếp file ZIP (.docx) bằng zlib có sẵn, không cần bật extension=zip
    $data = file_get_contents($tmpPath);
    if ($data === false) {
        return null;
    }
    $eocdPos = strrpos($data, "\x50\x4b\x05\x06");
    if ($eocdPos === false) {
        return null;
    }
    $eocd = unpack('vtotal/VcdSize/VcdOffset', substr($data, $eocdPos + 10, 10));
    if (!is_array($eocd)) {
        return null;
    }
    $pos = $eocd['cdOffset'];
    $end = $pos + $eocd['cdSize'];
    while ($pos < $end && substr($data, $pos, 4) === "\x50\x4b\x01\x02") {
        $hdr = unpack(
            'vmethod/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen/vcommentLen/vdisk/vintAttr/VextAttr/VlocalOff',
            substr($data, $pos + 10, 32)
        );
        if (!is_array($hdr)) {
            break;
        }
        $name = substr($data, $pos + 46, $hdr['nameLen']);
        if ($name === 'word/document.xml') {
            $lOff = $hdr['localOff'];
            $lHdr = unpack('vnameLen/vextraLen', substr($data, $lOff + 26, 4));
            if (!is_array($lHdr)) {
                return null;
            }
            $raw = substr($data, $lOff + 30 + $lHdr['nameLen'] + $lHdr['extraLen'], $hdr['compSize']);
            $xml = ($hdr['method'] === 0) ? $raw : @gzinflate($raw);
            return is_string($xml) && $xml !== '' ? $xml : null;
        }
        $pos += 46 + $hdr['nameLen'] + $hdr['extraLen'] + $hdr['commentLen'];
    }
    return null;
}

function parse_question_file(string $tmpPath, string $ext): array
{
    $items = [];
    $plainLines = [];

    if ($ext === 'csv') {
        $fh = fopen($tmpPath, 'rb');
        if ($fh === false) {
            return [];
        }
        $bom = fread($fh, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($fh);
        }
        while (($row = fgetcsv($fh)) !== false) {
            $row = array_map(static fn($v) => trim((string)$v), $row);
            if (!empty($row[0])) {
                $plainLines[] = implode('|', $row);
            }
        }
        fclose($fh);
    } elseif ($ext === 'docx') {
        $xml = read_docx_xml($tmpPath);
        if ($xml === null) {
            throw new RuntimeException('Không đọc được nội dung bên trong file Word .docx.');
        }
        $xml = preg_replace('/<\/w:p>/', "\n", $xml) ?? $xml;
        $text = strip_tags($xml);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_XML1, 'UTF-8');
        $plainLines = preg_split('/\r\n|\r|\n/', $text) ?: [];
    } else {
        $content = file_get_contents($tmpPath);
        if ($content === false) {
            return [];
        }
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
        $plainLines = preg_split('/\r\n|\r|\n/', $content) ?: [];
    }

    // 1. Thử đọc theo kiểu ngăn cách dấu |
    foreach ($plainLines as $idx => $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '|')) {
            continue;
        }
        $parts = array_map('trim', explode('|', $line));
        $first = strtolower($parts[0] ?? '');

        if (in_array($first, ['mcq', 'true_false', 'essay'], true)) {
            $qType = $first;
            $qText = $parts[1] ?? '';
            if ($qText === '') {
                continue;
            }

            if ($qType === 'true_false') {
                $ans = mb_strtoupper($parts[2] ?? '', 'UTF-8');
                if (!in_array($ans, ['A', 'B', 'ĐÚNG', 'SAI', 'TRUE', 'FALSE'], true)) {
                    continue;
                }
                $items[] = [
                    'question_type'  => 'true_false',
                    'question_text'  => $qText,
                    'option_a'       => 'Đúng',
                    'option_b'       => 'Sai',
                    'option_c'       => '',
                    'option_d'       => '',
                    'correct_option' => in_array($ans, ['A', 'ĐÚNG', 'TRUE'], true) ? 'A' : 'B',
                    'explanation'    => $parts[3] ?? '',
                    'sample_answer'  => '',
                ];
            } elseif ($qType === 'essay') {
                $items[] = [
                    'question_type'  => 'essay',
                    'question_text'  => $qText,
                    'option_a'       => '',
                    'option_b'       => '',
                    'option_c'       => '',
                    'option_d'       => '',
                    'correct_option' => 'A',
                    'explanation'    => $parts[3] ?? '',
                    'sample_answer'  => $parts[2] ?? '',
                ];
            } else {
                $ans = strtoupper($parts[6] ?? '');
                if (count($parts) < 7 || !in_array($ans, ['A', 'B', 'C', 'D'], true)) {
                    continue;
                }
                $items[] = [
                    'question_type'  => 'mcq',
                    'question_text'  => $qText,
                    'option_a'       => $parts[2],
                    'option_b'       => $parts[3],
                    'option_c'       => $parts[4],
                    'option_d'       => $parts[5],
                    'correct_option' => $ans,
                    'explanation'    => $parts[7] ?? '',
                    'sample_answer'  => '',
                ];
            }
            continue;
        }

        if (count($parts) >= 6) {
            $ans = strtoupper($parts[5]);
            if ($idx === 0 && !in_array($ans, ['A', 'B', 'C', 'D'], true)) {
                continue;
            }
            if (!in_array($ans, ['A', 'B', 'C', 'D'], true)) {
                continue;
            }
            $items[] = [
                'question_type'  => 'mcq',
                'question_text'  => $parts[0],
                'option_a'       => $parts[1],
                'option_b'       => $parts[2],
                'option_c'       => $parts[3],
                'option_d'       => $parts[4],
                'correct_option' => $ans,
                'explanation'    => $parts[6] ?? '',
                'sample_answer'  => '',
            ];
        }
    }

    if (!empty($items)) {
        return $items;
    }

    // 2. Đọc theo kiểu đề thi Word thông thường
    $cur = null;
    $flush = static function () use (&$cur, &$items): void {
        if ($cur === null || $cur['question_text'] === '') {
            return;
        }
        if ($cur['option_a'] !== '' && $cur['option_b'] !== '' && $cur['option_c'] !== '' && $cur['option_d'] !== '') {
            $cur['question_type'] = 'mcq';
            if ($cur['correct_option'] === null) {
                $cur['correct_option'] = 'A';
            }
        } elseif ($cur['question_type'] === 'true_false') {
            $cur['option_a'] = 'Đúng';
            $cur['option_b'] = 'Sai';
            if ($cur['correct_option'] === null) {
                $cur['correct_option'] = 'A';
            }
        } else {
            $cur['question_type'] = 'essay';
            if ($cur['correct_option'] === null) {
                $cur['correct_option'] = 'A';
            }
        }
        $items[] = $cur;
        $cur = null;
    };

    foreach ($plainLines as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }

        if (preg_match('/^(?:Câu|Bài)\s*\d+\s*[:\.\)]\s*(.+)$/iu', $line, $m) || preg_match('/^\d+\s*[\.\)]\s+(.+)$/u', $line, $m)) {
            $flush();
            $cur = [
                'question_type'  => 'essay',
                'question_text'  => trim($m[1]),
                'option_a'       => '',
                'option_b'       => '',
                'option_c'       => '',
                'option_d'       => '',
                'correct_option' => null,
                'explanation'    => '',
                'sample_answer'  => '',
            ];
            continue;
        }

        if ($cur === null) {
            continue;
        }

        if (preg_match('/^(?:Đáp\s*án|DA|Answer)\s*[:\-]\s*(.+)$/iu', $line, $m)) {
            $ansRaw = mb_strtoupper(trim($m[1]), 'UTF-8');
            if (in_array($ansRaw, ['A', 'B', 'C', 'D'], true)) {
                $cur['correct_option'] = $ansRaw;
            } elseif (str_starts_with($ansRaw, 'ĐÚNG') || $ansRaw === 'TRUE') {
                $cur['question_type'] = 'true_false';
                $cur['correct_option'] = 'A';
            } elseif (str_starts_with($ansRaw, 'SAI') || $ansRaw === 'FALSE') {
                $cur['question_type'] = 'true_false';
                $cur['correct_option'] = 'B';
            } else {
                $cur['sample_answer'] = trim($m[1]);
            }
            continue;
        }

        if (preg_match('/^Giải\s*thích\s*[:\-]\s*(.+)$/iu', $line, $m)) {
            $cur['explanation'] = trim($m[1]);
            continue;
        }

        if (preg_match('/^([ABCD])\s*[\.\)]\s*(.+)$/u', $line, $m)) {
            $key = 'option_' . strtolower($m[1]);
            $cur[$key] = trim($m[2]);
            continue;
        }

        $cur['question_text'] .= ' ' . $line;
    }
    $flush();

    return $items;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $err = 'Phiên gửi biểu mẫu không hợp lệ. Vui lòng tải lại trang.';
    } else {
        $action = (string)($_POST['action'] ?? '');

        if ($action === 'manual_add') {
            $tab = 'manual';
            $qType = (string)($_POST['question_type'] ?? 'mcq');
            if (!isset(Q_TYPES[$qType])) {
                $qType = 'mcq';
            }
            $qText = norm_text((string)($_POST['question_text'] ?? ''));
            $exp   = norm_text((string)($_POST['explanation'] ?? ''));

            try {
                if ($qText === '') {
                    throw new RuntimeException('Vui lòng nhập nội dung câu hỏi.');
                }

                $optA = '';
                $optB = '';
                $optC = null;
                $optD = null;
                $correct = null;
                $sampleAnswer = null;

                if ($qType === 'mcq') {
                    $optA = norm_line((string)($_POST['option_a'] ?? ''));
                    $optB = norm_line((string)($_POST['option_b'] ?? ''));
                    $optC = norm_line((string)($_POST['option_c'] ?? ''));
                    $optD = norm_line((string)($_POST['option_d'] ?? ''));
                    $correct = strtoupper(trim((string)($_POST['correct_option_mcq'] ?? '')));
                    if ($optA === '' || $optB === '' || $optC === '' || $optD === '' || !in_array($correct, ['A', 'B', 'C', 'D'], true)) {
                        throw new RuntimeException('Vui lòng nhập đủ 4 phương án A, B, C, D và chọn đáp án đúng.');
                    }
                } elseif ($qType === 'true_false') {
                    $optA = 'Đúng';
                    $optB = 'Sai';
                    $correct = strtoupper(trim((string)($_POST['correct_option_tf'] ?? '')));
                    if (!in_array($correct, ['A', 'B'], true)) {
                        throw new RuntimeException('Vui lòng chọn đáp án Đúng hoặc Sai.');
                    }
                } else {
                    $sampleAnswer = norm_text((string)($_POST['sample_answer'] ?? ''));
                    if ($sampleAnswer === '') {
                        throw new RuntimeException('Vui lòng nhập đáp án mẫu / gợi ý chấm cho câu tự luận.');
                    }
                }

                $imageUrl = null;
                if (!empty($_FILES['image_file']['name'])) {
                    $f = $_FILES['image_file'];
                    if ($f['error'] !== UPLOAD_ERR_OK) {
                        throw new RuntimeException('Tải ảnh lên thất bại.');
                    }
                    $ext = strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));
                    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                        throw new RuntimeException('Chỉ hỗ trợ ảnh JPG, PNG, WEBP, GIF.');
                    }
                    if ((int)$f['size'] > 3 * 1024 * 1024) {
                        throw new RuntimeException('Ảnh tối đa 3MB.');
                    }
                    $dir = __DIR__ . '/uploads/questions';
                    if (!is_dir($dir)) {
                        mkdir($dir, 0777, true);
                    }
                    $fileName = 'q_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $fileName)) {
                        throw new RuntimeException('Không lưu được file ảnh.');
                    }
                    $imageUrl = 'uploads/questions/' . $fileName;
                }

                $targetSetId = resolve_quiz_set($pdo, $userId, $_POST);
                $st = $pdo->prepare('
                    INSERT INTO questions
                        (quiz_set_id, question_type, question_text, image_url, option_a, option_b, option_c, option_d, correct_option, explanation, sample_answer)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ');
                $st->execute([
                    $targetSetId, $qType, $qText, $imageUrl,
                    $optA, $optB, $optC, $optD,
                    $correct, $exp !== '' ? $exp : null, $sampleAnswer,
                ]);
                $msg = 'Đã thêm câu hỏi (' . Q_TYPES[$qType] . ') thành công!';
            } catch (Throwable $ex) {
                $err = $ex->getMessage();
            }
        }

        if ($action === 'upload_preview') {
            $tab = 'upload';
            if (empty($_FILES['question_file']['name'])) {
                $err = 'Vui lòng chọn file .docx, .csv hoặc .txt để tải lên.';
            } else {
                $f = $_FILES['question_file'];
                $ext = strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));
                if ($f['error'] !== UPLOAD_ERR_OK || !in_array($ext, ['csv', 'txt', 'docx'], true)) {
                    $err = 'Vui lòng tải file .docx, .csv hoặc .txt hợp lệ.';
                } else {
                    try {
                        $parsed = parse_question_file($f['tmp_name'], $ext);
                        if (empty($parsed)) {
                            $err = 'Không đọc được câu hỏi nào từ file. Vui lòng kiểm tra lại định dạng nội dung trong file.';
                        } else {
                            $_SESSION['imported_questions'] = $parsed;
                            $msg = 'Đã đọc được ' . count($parsed) . ' câu hỏi. Chọn loại câu hỏi (Trắc nghiệm / Đúng-Sai / Tự luận), tích chọn câu muốn lấy rồi bấm Lưu!';
                        }
                    } catch (Throwable $ex) {
                        $err = $ex->getMessage();
                    }
                }
            }
        }

        if ($action === 'save_selected') {
            $tab = 'upload';
            $preview = $_SESSION['imported_questions'] ?? [];
            $selectedIdx = $_POST['selected'] ?? [];
            if (empty($preview) || !is_array($selectedIdx) || empty($selectedIdx)) {
                $err = 'Vui lòng tải file và tích chọn ít nhất 1 câu hỏi.';
            } else {
                try {
                    $pdo->beginTransaction();
                    $targetSetId = resolve_quiz_set($pdo, $userId, $_POST);
                    $st = $pdo->prepare('
                        INSERT INTO questions
                            (quiz_set_id, question_type, question_text, image_url, option_a, option_b, option_c, option_d, correct_option, explanation, sample_answer)
                        VALUES (?, ?, ?, NULL, ?, ?, ?, ?, ?, ?, ?)
                    ');
                    $saved = 0;
                    foreach ($selectedIdx as $idx) {
                        $i = (int)$idx;
                        if (!isset($preview[$i])) {
                            continue;
                        }
                        $it = $preview[$i];
                        $qType = (string)($_POST['qtype'][$i] ?? $it['question_type']);
                        if (!isset(Q_TYPES[$qType])) {
                            $qType = 'essay';
                        }
                        $qText = norm_text((string)($_POST['qtext'][$i] ?? $it['question_text']));
                        if ($qText === '') {
                            continue;
                        }

                        if ($qType === 'mcq') {
                            $optA = norm_line((string)($_POST['opt_a'][$i] ?? $it['option_a'] ?? ''));
                            $optB = norm_line((string)($_POST['opt_b'][$i] ?? $it['option_b'] ?? ''));
                            $optC = norm_line((string)($_POST['opt_c'][$i] ?? $it['option_c'] ?? ''));
                            $optD = norm_line((string)($_POST['opt_d'][$i] ?? $it['option_d'] ?? ''));
                            $ans  = strtoupper(trim((string)($_POST['ans_mcq'][$i] ?? $it['correct_option'] ?? 'A')));
                            if (!in_array($ans, ['A', 'B', 'C', 'D'], true)) {
                                $ans = 'A';
                            }
                            $sample = null;
                        } elseif ($qType === 'true_false') {
                            $optA = 'Đúng';
                            $optB = 'Sai';
                            $optC = null;
                            $optD = null;
                            $ans  = strtoupper(trim((string)($_POST['ans_tf'][$i] ?? $it['correct_option'] ?? 'A')));
                            if (!in_array($ans, ['A', 'B'], true)) {
                                $ans = 'A';
                            }
                            $sample = null;
                        } else {
                            $optA = '';
                            $optB = '';
                            $optC = null;
                            $optD = null;
                            $ans  = null;
                            $sample = norm_text((string)($_POST['sample'][$i] ?? $it['sample_answer'] ?? ''));
                        }

                        $st->execute([
                            $targetSetId,
                            $qType,
                            $qText,
                            $optA,
                            $optB,
                            $optC,
                            $optD,
                            $ans,
                            ($it['explanation'] ?? '') !== '' ? $it['explanation'] : null,
                            $sample,
                        ]);
                        $saved++;
                    }
                    $pdo->commit();
                    unset($_SESSION['imported_questions']);
                    $msg = "Đã tạo thành công {$saved} câu hỏi đã chọn vào bộ đề!";
                } catch (Throwable $ex) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $err = $ex->getMessage();
                }
            }
        }

        if ($action === 'clear_preview') {
            $tab = 'upload';
            unset($_SESSION['imported_questions']);
        }
    }
}

$categories  = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();
$quizSets    = $pdo->query('SELECT id, title, level_name FROM quiz_sets ORDER BY id DESC')->fetchAll();
$previewList = $_SESSION['imported_questions'] ?? [];

page_start('Tạo câu hỏi');
?>
<div class="card">
    <h1>Tạo câu hỏi mới</h1>

    <div style="display:flex;gap:10px;margin-bottom:18px;">
        <a class="btn <?= $tab === 'manual' ? '' : 'btn-secondary' ?>" href="tao_cau_hoi.php?tab=manual">1. Tạo thủ công</a>
        <a class="btn <?= $tab === 'upload' ? '' : 'btn-secondary' ?>" href="tao_cau_hoi.php?tab=upload">2. Tải file lên & Chọn câu</a>
    </div>

    <?php if ($msg !== null): ?><div class="ok"><?= e($msg) ?></div><?php endif; ?>
    <?php if ($err !== null): ?><div class="warn"><?= e($err) ?></div><?php endif; ?>

    <?php if ($tab === 'manual'): ?>
        <form method="POST" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="manual_add">

            <div class="q-box">
                <div class="lbl">Chọn bộ đề lưu câu hỏi</div>
                <div class="group">
                    <select name="quiz_set_id">
                        <option value="0">-- Hoặc tạo bộ đề mới ở bên dưới --</option>
                        <?php foreach ($quizSets as $qs): ?>
                            <option value="<?= e((string)$qs['id']) ?>"><?= e($qs['title'] . ' (' . ($qs['level_name'] ?? '—') . ')') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row">
                    <div class="group">
                        <label class="lbl">Tên bộ đề mới</label>
                        <input type="text" name="new_title" placeholder="Ví dụ: Đề ôn tập của tôi">
                    </div>
                    <div class="group">
                        <label class="lbl">Chủ đề lớn</label>
                        <select name="category_id">
                            <option value="0">-- Chung / Tự tạo --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= e((string)$cat['id']) ?>"><?= e($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="group">
                        <label class="lbl">Cấp học</label>
                        <select name="level_name">
                            <?php foreach (LEVELS as $lv): ?>
                                <option value="<?= e($lv) ?>"><?= e($lv) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="group">
                <label class="lbl" for="question_type">Loại câu hỏi</label>
                <select id="question_type" name="question_type" onchange="toggleTypeFields();">
                    <option value="mcq">1. Trắc nghiệm 4 phương án (A / B / C / D)</option>
                    <option value="true_false">2. Đúng / Sai</option>
                    <option value="essay">3. Tự luận</option>
                </select>
            </div>

            <div class="group">
                <label class="lbl">Nội dung câu hỏi (hỗ trợ công thức LaTeX dạng $x^2$)</label>
                <textarea name="question_text" required placeholder="Nhập nội dung câu hỏi..."></textarea>
            </div>

            <div class="group">
                <label class="lbl">Ảnh minh họa (tùy chọn — JPG, PNG, WEBP, GIF ≤ 3MB)</label>
                <input type="file" name="image_file" accept="image/*">
            </div>

            <!-- Khối 1: Trắc nghiệm 4 phương án -->
            <div id="box-mcq" class="q-box">
                <div class="lbl">4 phương án trắc nghiệm</div>
                <div class="row">
                    <div class="group"><label class="lbl">Đáp án A</label><input type="text" name="option_a"></div>
                    <div class="group"><label class="lbl">Đáp án B</label><input type="text" name="option_b"></div>
                </div>
                <div class="row">
                    <div class="group"><label class="lbl">Đáp án C</label><input type="text" name="option_c"></div>
                    <div class="group"><label class="lbl">Đáp án D</label><input type="text" name="option_d"></div>
                </div>
                <div class="group">
                    <label class="lbl">Đáp án đúng</label>
                    <select name="correct_option_mcq">
                        <option value="A">A</option>
                        <option value="B">B</option>
                        <option value="C">C</option>
                        <option value="D">D</option>
                    </select>
                </div>
            </div>

            <!-- Khối 2: Đúng / Sai -->
            <div id="box-tf" class="q-box" style="display:none;">
                <div class="lbl">Chọn đáp án đúng</div>
                <div style="display:flex;gap:18px;margin-top:6px;">
                    <label class="opt"><input type="radio" name="correct_option_tf" value="A" checked> Đúng</label>
                    <label class="opt"><input type="radio" name="correct_option_tf" value="B"> Sai</label>
                </div>
            </div>

            <!-- Khối 3: Tự luận -->
            <div id="box-essay" class="q-box" style="display:none;">
                <div class="lbl">Đáp án mẫu / Gợi ý chấm điểm</div>
                <textarea name="sample_answer" placeholder="Nhập đáp án mẫu để người học tự đối chiếu sau khi nộp bài..."></textarea>
            </div>

            <div class="group">
                <label class="lbl">Giải thích thêm (tùy chọn)</label>
                <input type="text" name="explanation" placeholder="Giải thích ngắn gọn nếu cần">
            </div>

            <button class="btn" type="submit">Lưu câu hỏi</button>
        </form>

        <script>
        function toggleTypeFields() {
            const t = document.getElementById('question_type').value;
            document.getElementById('box-mcq').style.display   = (t === 'mcq') ? 'block' : 'none';
            document.getElementById('box-tf').style.display    = (t === 'true_false') ? 'block' : 'none';
            document.getElementById('box-essay').style.display = (t === 'essay') ? 'block' : 'none';
        }
        toggleTypeFields();
        </script>
    <?php else: ?>
        <div class="q-box">
            <form method="POST" enctype="multipart/form-data" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="upload_preview">
                <input type="file" name="question_file" accept=".docx,.csv,.txt" required style="max-width:340px;">
                <button class="btn" type="submit">Đọc file & Xem trước</button>
            </form>
        </div>

        <?php if (!empty($previewList)): ?>
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save_selected">

                <div class="q-box">
                    <div class="lbl">Chọn bộ đề để lưu các câu đã tích chọn</div>
                    <div class="group">
                        <select name="quiz_set_id">
                            <option value="0">-- Hoặc tạo bộ đề mới ở bên dưới --</option>
                            <?php foreach ($quizSets as $qs): ?>
                                <option value="<?= e((string)$qs['id']) ?>"><?= e($qs['title'] . ' (' . ($qs['level_name'] ?? '—') . ')') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="group"><label class="lbl">Tên bộ đề mới</label><input type="text" name="new_title" placeholder="Bộ đề import"></div>
                        <div class="group">
                            <label class="lbl">Chủ đề lớn</label>
                            <select name="category_id">
                                <option value="0">-- Chung / Tự tạo --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= e((string)$cat['id']) ?>"><?= e($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="group">
                            <label class="lbl">Cấp học</label>
                            <select name="level_name">
                                <?php foreach (LEVELS as $lv): ?>
                                    <option value="<?= e($lv) ?>"><?= e($lv) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin:10px 0;">
                    <span style="font-size:13.5px;font-weight:600;">Đổi nhanh tất cả sang:</span>
                    <button type="button" class="btn btn-sm btn-secondary" onclick="setAllTypes('mcq')">Trắc nghiệm 4 đáp án</button>
                    <button type="button" class="btn btn-sm btn-secondary" onclick="setAllTypes('true_false')">Đúng / Sai</button>
                    <button type="button" class="btn btn-sm btn-secondary" onclick="setAllTypes('essay')">Tự luận</button>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th style="width:44px;text-align:center;">
                                <input type="checkbox" checked onchange="document.querySelectorAll('.chk-q').forEach(c => c.checked = this.checked);">
                            </th>
                            <th style="width:185px;">Loại câu hỏi</th>
                            <th>Nội dung & Đáp án</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($previewList as $i => $item):
                            $t = $item['question_type'] ?? 'essay';
                        ?>
                            <tr>
                                <td style="text-align:center;vertical-align:top;">
                                    <input class="chk-q" type="checkbox" name="selected[]" value="<?= e((string)$i) ?>" checked>
                                </td>
                                <td style="vertical-align:top;">
                                    <select class="row-qtype" name="qtype[<?= e((string)$i) ?>]" data-idx="<?= e((string)$i) ?>" onchange="switchRowType(<?= e((string)$i) ?>, this.value)">
                                        <option value="mcq" <?= $t === 'mcq' ? 'selected' : '' ?>>Trắc nghiệm 4 phương án</option>
                                        <option value="true_false" <?= $t === 'true_false' ? 'selected' : '' ?>>Đúng / Sai</option>
                                        <option value="essay" <?= $t === 'essay' ? 'selected' : '' ?>>Tự luận</option>
                                    </select>
                                </td>
                                <td>
                                    <input type="text" name="qtext[<?= e((string)$i) ?>]" value="<?= e($item['question_text']) ?>" style="margin-bottom:8px;font-weight:600;">

                                    <!-- Trắc nghiệm 4 phương án -->
                                    <div id="row-mcq-<?= e((string)$i) ?>" style="display:<?= $t === 'mcq' ? 'block' : 'none' ?>;">
                                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;margin-bottom:6px;">
                                            <input type="text" name="opt_a[<?= e((string)$i) ?>]" value="<?= e((string)($item['option_a'] ?? '')) ?>" placeholder="Đáp án A">
                                            <input type="text" name="opt_b[<?= e((string)$i) ?>]" value="<?= e((string)($item['option_b'] ?? '')) ?>" placeholder="Đáp án B">
                                            <input type="text" name="opt_c[<?= e((string)$i) ?>]" value="<?= e((string)($item['option_c'] ?? '')) ?>" placeholder="Đáp án C">
                                            <input type="text" name="opt_d[<?= e((string)$i) ?>]" value="<?= e((string)($item['option_d'] ?? '')) ?>" placeholder="Đáp án D">
                                        </div>
                                        <label style="font-size:13px;">Đáp án đúng:
                                            <select name="ans_mcq[<?= e((string)$i) ?>]" style="width:auto;padding:4px 8px;">
                                                <?php foreach (['A', 'B', 'C', 'D'] as $opt): ?>
                                                    <option value="<?= $opt ?>" <?= ($item['correct_option'] ?? 'A') === $opt ? 'selected' : '' ?>><?= $opt ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </label>
                                    </div>

                                    <!-- Đúng / Sai -->
                                    <div id="row-tf-<?= e((string)$i) ?>" style="display:<?= $t === 'true_false' ? 'block' : 'none' ?>;font-size:13.5px;">
                                        Đáp án đúng:
                                        <label style="margin-left:8px;margin-right:14px;"><input type="radio" name="ans_tf[<?= e((string)$i) ?>]" value="A" <?= ($item['correct_option'] ?? 'A') === 'A' ? 'checked' : '' ?>> Đúng</label>
                                        <label><input type="radio" name="ans_tf[<?= e((string)$i) ?>]" value="B" <?= ($item['correct_option'] ?? 'A') === 'B' ? 'checked' : '' ?>> Sai</label>
                                    </div>

                                    <!-- Tự luận -->
                                    <div id="row-essay-<?= e((string)$i) ?>" style="display:<?= $t === 'essay' ? 'block' : 'none' ?>;">
                                        <input type="text" name="sample[<?= e((string)$i) ?>]" value="<?= e((string)($item['sample_answer'] ?? '')) ?>" placeholder="Đáp án mẫu / gợi ý chấm (tùy chọn)">
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <script>
                function switchRowType(i, type) {
                    document.getElementById('row-mcq-' + i).style.display   = (type === 'mcq') ? 'block' : 'none';
                    document.getElementById('row-tf-' + i).style.display    = (type === 'true_false') ? 'block' : 'none';
                    document.getElementById('row-essay-' + i).style.display = (type === 'essay') ? 'block' : 'none';
                }
                function setAllTypes(type) {
                    document.querySelectorAll('.row-qtype').forEach(sel => {
                        sel.value = type;
                        switchRowType(sel.dataset.idx, type);
                    });
                }
                </script>

                <div style="margin-top:16px;display:flex;gap:10px;">
                    <button class="btn" type="submit">Tạo các câu đã chọn</button>
                    <button class="btn btn-secondary" type="submit" name="action" value="clear_preview">Hủy danh sách</button>
                </div>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php page_end(); ?>