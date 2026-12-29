<?php
declare(strict_types=1);

require_once __DIR__ . '/quan_tri_chung.php';
$admin = require_admin();
$pdo = admin_pdo();

$tblUsers     = admin_find_table($pdo, ['users', 'nguoi_dung', 'tai_khoan']);
$tblSets      = admin_find_table($pdo, ['question_sets', 'bo_cau_hoi', 'bo_de', 'quizzes']);
$tblQuestions = admin_find_table($pdo, ['questions', 'cau_hoi']);
$tblAttempts  = admin_find_table($pdo, ['attempts', 'quiz_attempts', 'lich_su_lam_bai', 'ket_qua']);

$setStats = [];
$integrityIssues = [];

if ($tblSets !== null) {
    $setCols   = admin_table_columns($pdo, $tblSets);
    $sId       = admin_pick_col($setCols, ['id', 'ma_bo_de', 'set_id']) ?? 'id';
    $sTitle    = admin_pick_col($setCols, ['title', 'ten_bo_de', 'ten_bo_cau_hoi', 'name']);
    $sTopic    = admin_pick_col($setCols, ['topic', 'chu_de', 'ten_chu_de', 'topic_id']);
    $sStatus   = admin_pick_col($setCols, ['status', 'trang_thai']);

    $qCountSql = '0';
    $qFk = null;
    if ($tblQuestions !== null) {
        $qCols = admin_table_columns($pdo, $tblQuestions);
        $qFk = admin_pick_col($qCols, ['set_id', 'question_set_id', 'bo_cau_hoi_id', 'bo_de_id', 'ma_bo_de']);
        if ($qFk !== null) {
            $qCountSql = "(SELECT COUNT(*) FROM `{$tblQuestions}` q WHERE q.`{$qFk}` = s.`{$sId}`)";
        }
    }

    $attCountSql = '0';
    $avgScoreSql = 'NULL';
    $aFk = null;
    if ($tblAttempts !== null) {
        $aCols = admin_table_columns($pdo, $tblAttempts);
        $aFk = admin_pick_col($aCols, ['set_id', 'question_set_id', 'bo_cau_hoi_id', 'bo_de_id', 'ma_bo_de']);
        $aScore = admin_pick_col($aCols, ['score', 'diem', 'diem_so', 'point']);
        if ($aFk !== null) {
            $attCountSql = "(SELECT COUNT(*) FROM `{$tblAttempts}` a WHERE a.`{$aFk}` = s.`{$sId}`)";
            if ($aScore !== null) {
                $avgScoreSql = "(SELECT ROUND(AVG(a.`{$aScore}`), 2) FROM `{$tblAttempts}` a WHERE a.`{$aFk}` = s.`{$sId}`)";
            }
        }
    }

    $sql = "SELECT
                s.`{$sId}` AS id,
                " . ($sTitle ? "s.`{$sTitle}`" : "CONCAT('Bộ đề #', s.`{$sId}`)") . " AS title,
                " . ($sTopic ? "s.`{$sTopic}`" : "''") . " AS topic,
                " . ($sStatus ? "s.`{$sStatus}`" : "'draft'") . " AS status,
                {$qCountSql} AS q_count,
                {$attCountSql} AS attempt_count,
                {$avgScoreSql} AS avg_score
            FROM `{$tblSets}` s
            ORDER BY attempt_count DESC, s.`{$sId}` DESC";
    $setStats = $pdo->query($sql)->fetchAll();

    // Kiểm tra toàn vẹn CSDL
    foreach ($setStats as $row) {
        if ((int)$row['q_count'] === 0) {
            $integrityIssues[] = "Bộ đề #{$row['id']} ({$row['title']}) đang có 0 câu hỏi nhưng trạng thái là [{$row['status']}].";
        }
    }

    if ($tblQuestions !== null && $qFk !== null) {
        $orphanQ = (int)$pdo->query(
            "SELECT COUNT(*) FROM `{$tblQuestions}` q LEFT JOIN `{$tblSets}` s ON q.`{$qFk}` = s.`{$sId}` WHERE s.`{$sId}` IS NULL"
        )->fetchColumn();
        if ($orphanQ > 0) {
            $integrityIssues[] = "Phát hiện {$orphanQ} câu hỏi mồ côi (tham chiếu tới bộ đề không còn tồn tại).";
        }
    }

    if ($tblAttempts !== null && $aFk !== null) {
        $orphanA = (int)$pdo->query(
            "SELECT COUNT(*) FROM `{$tblAttempts}` a LEFT JOIN `{$tblSets}` s ON a.`{$aFk}` = s.`{$sId}` WHERE s.`{$sId}` IS NULL"
        )->fetchColumn();
        if ($orphanA > 0) {
            $integrityIssues[] = "Phát hiện {$orphanA} lượt làm bài tham chiếu tới bộ đề không tồn tại.";
        }
    }
}

admin_page_start('Thống kê & Toàn vẹn CSDL', 'stats', $admin);
?>

<div class="card">
    <h2>Kiểm tra toàn vẹn dữ liệu</h2>
    <?php if (empty($integrityIssues)): ?>
        <div class="ok">Không phát hiện dữ liệu mồ côi hoặc bộ đề rỗng câu hỏi. CSDL đang đồng bộ tốt.</div>
    <?php else: ?>
        <div class="warn">
            <strong>Cần rà soát <?= count($integrityIssues) ?> cảnh báo toàn vẹn dữ liệu:</strong>
            <ul style="margin:8px 0 0 18px;">
                <?php foreach ($integrityIssues as $issue): ?>
                    <li><?= e($issue) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <h2>Thống kê lượt làm bài & điểm trung bình theo bộ đề</h2>
    <?php if (empty($setStats)): ?>
        <p class="muted">Chưa có dữ liệu bộ đề để thống kê.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên bộ đề</th>
                    <th>Chủ đề</th>
                    <th>Trạng thái</th>
                    <th>Số câu hỏi</th>
                    <th>Lượt làm bài</th>
                    <th>Điểm TB (thang 10)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($setStats as $st): ?>
                    <tr>
                        <td>#<?= (int)$st['id'] ?></td>
                        <td><strong><?= e((string)$st['title']) ?></strong></td>
                        <td><?= e((string)$st['topic']) ?></td>
                        <td><?= admin_status_badge((string)$st['status']) ?></td>
                        <td><?= (int)$st['q_count'] ?></td>
                        <td><strong><?= (int)$st['attempt_count'] ?></strong></td>
                        <td><?= $st['avg_score'] !== null ? e((string)$st['avg_score']) : '<span class="muted">Chưa có</span>' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php page_end(); ?>
