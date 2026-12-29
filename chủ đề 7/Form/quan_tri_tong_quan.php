<?php
declare(strict_types=1);

require_once __DIR__ . '/quan_tri_chung.php';
$admin = require_admin();
$pdo = admin_pdo();

$tblUsers     = admin_find_table($pdo, ['users', 'nguoi_dung', 'tai_khoan']);
$tblTopics    = admin_find_table($pdo, ['topics', 'chu_de']);
$tblSets      = admin_find_table($pdo, ['question_sets', 'bo_cau_hoi', 'bo_de', 'quizzes']);
$tblQuestions = admin_find_table($pdo, ['questions', 'cau_hoi']);
$tblAttempts  = admin_find_table($pdo, ['attempts', 'quiz_attempts', 'lich_su_lam_bai', 'ket_qua']);

$count = static function (PDO $pdo, ?string $tbl): int {
    if ($tbl === null) {
        return 0;
    }
    return (int)$pdo->query("SELECT COUNT(*) FROM `{$tbl}`")->fetchColumn();
};

$totalUsers     = $count($pdo, $tblUsers);
$totalTopics    = $tblTopics !== null ? $count($pdo, $tblTopics) : count(TOPICS);
$totalSets      = $count($pdo, $tblSets);
$totalQuestions = $count($pdo, $tblQuestions);
$totalAttempts  = $count($pdo, $tblAttempts);

$publishedSets = 0;
$draftSets = 0;
$closedSets = 0;
$recentSets = [];

if ($tblSets !== null) {
    $setCols = admin_table_columns($pdo, $tblSets);
    $idCol     = admin_pick_col($setCols, ['id', 'ma_bo_de', 'set_id']) ?? 'id';
    $titleCol  = admin_pick_col($setCols, ['title', 'ten_bo_de', 'ten_bo_cau_hoi', 'name']);
    $topicCol  = admin_pick_col($setCols, ['topic', 'chu_de', 'ten_chu_de', 'topic_id']);
    $statusCol = admin_pick_col($setCols, ['status', 'trang_thai']);
    $dateCol   = admin_pick_col($setCols, ['created_at', 'ngay_tao', 'updated_at']);

    if ($statusCol !== null) {
        $rows = $pdo->query("SELECT `{$statusCol}` AS st, COUNT(*) AS cnt FROM `{$tblSets}` GROUP BY `{$statusCol}`")->fetchAll();
        foreach ($rows as $r) {
            $st = strtolower(trim((string)($r['st'] ?? '')));
            $c = (int)$r['cnt'];
            if (in_array($st, ['published', 'active', 'da_xuat_ban', '1', 'mo'], true)) {
                $publishedSets += $c;
            } elseif (in_array($st, ['closed', 'hidden', 'dong', 'an', '0'], true)) {
                $closedSets += $c;
            } else {
                $draftSets += $c;
            }
        }
    }

    $selectParts = ["`{$idCol}` AS id"];
    $selectParts[] = $titleCol ? "`{$titleCol}` AS title" : "CONCAT('Bộ đề #', `{$idCol}`) AS title";
    $selectParts[] = $topicCol ? "`{$topicCol}` AS topic" : "'' AS topic";
    $selectParts[] = $statusCol ? "`{$statusCol}` AS status" : "'draft' AS status";
    $selectParts[] = $dateCol ? "`{$dateCol}` AS created_at" : "'' AS created_at";

    $sqlRecent = 'SELECT ' . implode(', ', $selectParts) . " FROM `{$tblSets}` ORDER BY `{$idCol}` DESC LIMIT 8";
    $recentSets = $pdo->query($sqlRecent)->fetchAll();
}

admin_page_start('Tổng quan Quản trị', 'overview', $admin);
?>

<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-label">Tổng tài khoản</div>
        <div class="kpi-val"><?= $totalUsers ?></div>
        <div class="kpi-sub">Người học · Biên soạn · Admin</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Chủ đề & Bộ đề</div>
        <div class="kpi-val"><?= $totalTopics ?> / <?= $totalSets ?></div>
        <div class="kpi-sub">Xuất bản: <?= $publishedSets ?> · Nháp: <?= $draftSets ?> · Đóng: <?= $closedSets ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Ngân hàng câu hỏi</div>
        <div class="kpi-val"><?= $totalQuestions ?></div>
        <div class="kpi-sub">MCQ · Đúng/Sai · Tự luận</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Lượt làm bài</div>
        <div class="kpi-val"><?= $totalAttempts ?></div>
        <div class="kpi-sub">Dữ liệu đồng bộ từ Người học</div>
    </div>
</div>

<div class="card">
    <div class="topbar" style="margin-bottom:10px;">
        <h2>Bộ đề mới nhất cần giám sát</h2>
        <a class="btn btn-sm" href="quan_ly_chu_de.php">Điều phối tất cả bộ đề</a>
    </div>
    <?php if ($tblSets === null): ?>
        <div class="warn">Chưa tìm thấy bảng bộ câu hỏi trong CSDL. Hãy kiểm tra lại việc import thư mục <code>SQL/</code>.</div>
    <?php elseif (empty($recentSets)): ?>
        <p class="muted">Chưa có bộ đề nào được tạo.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên bộ đề</th>
                    <th>Chủ đề</th>
                    <th>Trạng thái</th>
                    <th>Ngày tạo</th>
                    <th>Thao tác nhanh</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentSets as $s): ?>
                    <tr>
                        <td>#<?= (int)$s['id'] ?></td>
                        <td><strong><?= e((string)$s['title']) ?></strong></td>
                        <td><?= e((string)$s['topic']) ?></td>
                        <td><?= admin_status_badge((string)$s['status']) ?></td>
                        <td><?= e((string)$s['created_at']) ?></td>
                        <td><a class="btn btn-sm btn-secondary" href="quan_ly_chu_de.php?focus=<?= (int)$s['id'] ?>">Điều phối</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php page_end(); ?>
