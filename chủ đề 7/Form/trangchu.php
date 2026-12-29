<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/dung_chung.php';

$userId   = (int)($_SESSION['user_id'] ?? 0);
$userName = (string)($_SESSION['full_name'] ?? 'Khách học tập');
$userRole = (string)($_SESSION['role'] ?? 'learner');
if (!isset(ROLES[$userRole])) {
    $userRole = 'learner';
}
$roleLabel = ROLES[$userRole];

$isAuthor = $userId > 0 && in_array($userRole, ['author', 'admin'], true);
$isAdmin  = $userId > 0 && ($userRole === 'admin');

$previewRole = (string)($_GET['role_view'] ?? '');
$activeRole  = ($userId === 0 && isset(ROLES[$previewRole])) ? $previewRole : $userRole;

$qExplore  = norm_line((string)($_GET['q'] ?? ''));
$catFilter = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;

$navItems = [
    ['label' => 'Khám phá bộ đề', 'href' => 'loc_bo_cau_hoi.php'],
];
if ($userId > 0) {
    $navItems[] = ['label' => 'Lịch sử', 'href' => 'lich_su_lam_bai.php'];
    if ($isAuthor) {
        $navItems[] = ['label' => 'Biên soạn', 'href' => 'tao_cau_hoi.php', 'variant' => 'ghost'];
    }
    if ($isAdmin) {
        $navItems[] = ['label' => 'Quản trị', 'href' => 'loc_bo_cau_hoi.php?admin=1', 'variant' => 'ghost'];
    }
    $navItems[] = ['label' => 'Đăng xuất', 'href' => 'dang_xuat.php', 'variant' => 'ghost'];
} else {
    $navItems[] = ['label' => 'Đăng nhập', 'href' => 'dang_nhap.php', 'variant' => 'ghost'];
    $navItems[] = ['label' => 'Đăng ký miễn phí', 'href' => 'dang_ky.php', 'variant' => 'primary'];
}

$stats = ['categories' => 0, 'quiz_sets' => 0, 'questions' => 0, 'attempts' => 0, 'users' => 0];
try {
    $stats['categories'] = (int)$pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
    $stats['quiz_sets']  = (int)$pdo->query("SELECT COUNT(*) FROM quiz_sets WHERE status = 'published'")->fetchColumn();
    $stats['questions']  = (int)$pdo->query('SELECT COUNT(*) FROM questions')->fetchColumn();
    $stats['attempts']   = (int)$pdo->query('SELECT COUNT(*) FROM attempts')->fetchColumn();
    $stats['users']      = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
} catch (Throwable $e) {
    error_log($e->getMessage());
}

$mySummary = [
    'attempts_count' => 0,
    'sets_count'     => 0,
    'avg_score'      => 0.0,
    'max_score'      => 0.0,
];
$myHistory   = [];
$myCompleted = [];

if ($userId > 0) {
    try {
        $stSum = $pdo->prepare('
            SELECT COUNT(*) AS attempts_count,
                   COUNT(DISTINCT quiz_set_id) AS sets_count,
                   COALESCE(AVG(score), 0) AS avg_score,
                   COALESCE(MAX(score), 0) AS max_score
            FROM attempts
            WHERE user_id = ?
        ');
        $stSum->execute([$userId]);
        $rowSum = $stSum->fetch();
        if (is_array($rowSum)) {
            $mySummary['attempts_count'] = (int)$rowSum['attempts_count'];
            $mySummary['sets_count']     = (int)$rowSum['sets_count'];
            $mySummary['avg_score']      = round((float)$rowSum['avg_score'], 2);
            $mySummary['max_score']      = round((float)$rowSum['max_score'], 2);
        }

        $stHist = $pdo->prepare('
            SELECT a.id AS attempt_id, a.quiz_set_id, a.correct_count, a.total_questions, a.score, a.submitted_at,
                   qs.title AS set_title, qs.topic, c.name AS category_name
            FROM attempts a
            JOIN quiz_sets qs ON qs.id = a.quiz_set_id
            LEFT JOIN categories c ON c.id = qs.category_id
            WHERE a.user_id = ?
            ORDER BY a.submitted_at DESC, a.id DESC
            LIMIT 6
        ');
        $stHist->execute([$userId]);
        $myHistory = $stHist->fetchAll();

        $stDone = $pdo->prepare('
            SELECT qs.id AS quiz_set_id, qs.title, qs.topic, qs.level_name,
                   c.name AS category_name,
                   COUNT(a.id) AS attempt_count,
                   MAX(a.score) AS best_score,
                   MAX(a.submitted_at) AS last_submitted_at,
                   SUBSTRING_INDEX(GROUP_CONCAT(a.id ORDER BY a.submitted_at DESC, a.id DESC), \',\', 1) AS last_attempt_id,
                   SUBSTRING_INDEX(GROUP_CONCAT(a.score ORDER BY a.submitted_at DESC, a.id DESC), \',\', 1) AS last_score
            FROM attempts a
            JOIN quiz_sets qs ON qs.id = a.quiz_set_id
            LEFT JOIN categories c ON c.id = qs.category_id
            WHERE a.user_id = ?
            GROUP BY qs.id, qs.title, qs.topic, qs.level_name, c.name
            ORDER BY last_submitted_at DESC
            LIMIT 6
        ');
        $stDone->execute([$userId]);
        $myCompleted = $stDone->fetchAll();
    } catch (Throwable $e) {
        error_log($e->getMessage());
    }
}

$categories = [];
try {
    $categories = $pdo->query("
        SELECT c.id, c.name, c.slug, c.description, COUNT(qs.id) AS set_count
        FROM categories c
        LEFT JOIN quiz_sets qs ON qs.category_id = c.id AND qs.status = 'published'
        GROUP BY c.id, c.name, c.slug, c.description
        ORDER BY set_count DESC, c.name ASC
    ")->fetchAll();
} catch (Throwable $e) {
    error_log($e->getMessage());
}

$setsSql = "
    SELECT qs.id, qs.title, qs.topic, qs.level_name, qs.status,
           c.name AS category_name, COUNT(qn.id) AS total_questions
    FROM quiz_sets qs
    LEFT JOIN categories c ON c.id = qs.category_id
    LEFT JOIN questions qn ON qn.quiz_set_id = qs.id
    WHERE qs.status = 'published'
";
$setsParams = [];
if ($catFilter > 0) {
    $setsSql .= ' AND qs.category_id = :cid';
    $setsParams[':cid'] = $catFilter;
}
if ($qExplore !== '') {
    $escapedQ = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $qExplore);
    $setsSql .= ' AND (qs.title LIKE :q OR qs.topic LIKE :q)';
    $setsParams[':q'] = '%' . $escapedQ . '%';
}
$setsSql .= ' GROUP BY qs.id, qs.title, qs.topic, qs.level_name, qs.status, c.name ORDER BY total_questions DESC, qs.id DESC LIMIT 12';

$exploreSets = [];
try {
    $stSets = $pdo->prepare($setsSql);
    $stSets->execute($setsParams);
    $exploreSets = $stSets->fetchAll();
} catch (Throwable $e) {
    error_log($e->getMessage());
}

$schools = [
    ['code' => 'HNMU',   'name' => 'Đại học Thủ đô Hà Nội',                  'badge' => 'HN', 'bg' => '#e0f2fe', 'fg' => '#1f4e79'],
    ['code' => 'ĐHQGHN', 'name' => 'Đại học Quốc gia Hà Nội',                 'badge' => 'QG', 'bg' => '#dcfce7', 'fg' => '#166534'],
    ['code' => 'NEU',    'name' => 'Đại học Kinh tế Quốc dân',                'badge' => 'KT', 'bg' => '#dbeafe', 'fg' => '#1d4ed8'],
    ['code' => 'HMU',    'name' => 'Đại học Y Hà Nội',                        'badge' => 'Y',  'bg' => '#fee2e2', 'fg' => '#b91c1c'],
    ['code' => 'HANU',   'name' => 'Đại học Hà Nội',                          'badge' => 'NN', 'bg' => '#fef3c7', 'fg' => '#92400e'],
    ['code' => 'HVQY',   'name' => 'Học viện Quân y',                         'badge' => 'QY', 'bg' => '#e0e7ff', 'fg' => '#3730a3'],
    ['code' => 'HUST',   'name' => 'Đại học Bách khoa Hà Nội',                'badge' => 'BK', 'bg' => '#ccfbf1', 'fg' => '#0f766e'],
    ['code' => 'PTIT',   'name' => 'Học viện Công nghệ Bưu chính Viễn thông', 'badge' => 'PT', 'bg' => '#fae8ff', 'fg' => '#86198f'],
];

$cardThemes = [
    'linear-gradient(135deg, #2563eb, #0ea5e9)',
    'linear-gradient(135deg, #0d9488, #10b981)',
    'linear-gradient(135deg, #4f46e5, #7c3aed)',
    'linear-gradient(135deg, #ea580c, #f59e0b)',
    'linear-gradient(135deg, #0284c7, #38bdf8)',
    'linear-gradient(135deg, #db2777, #f43f5e)',
];

function tf_cut(string $s, int $len = 78): string
{
    if (function_exists('mb_strimwidth')) {
        return mb_strimwidth($s, 0, $len, '...', 'UTF-8');
    }
    return strlen($s) > $len ? substr($s, 0, $len - 3) . '...' : $s;
}

page_start('Trang chủ', [
    'full_width' => true,
    'brand_href' => 'trang_chu.php',
    'nav'        => $navItems,
    'auth_user'  => $userId > 0 ? ['name' => $userName, 'role' => $roleLabel] : null,
]);
?>
<style>
    .topbar {
        position: sticky; top: 0; z-index: 50;
        background: rgba(255,255,255,0.96); backdrop-filter: blur(10px);
        border-bottom: 1px solid #e2e8f0; margin-bottom: 0 !important;
        padding: 12px clamp(16px, 4vw, 48px);
    }
    .eq-container { width: 100%; max-width: 1520px; margin: 0 auto; padding: 0 clamp(16px, 4vw, 48px); }

    /* 1. Hero gọn, tập trung tìm kiếm & hành động */
    .eq-hero {
        width: 100%;
        background: radial-gradient(circle at 85% 20%, #38bdf8 0%, transparent 38%),
                    linear-gradient(125deg, #163a63 0%, #1971b8 52%, #0d9488 115%);
        color: #fff; padding: clamp(24px, 3.6vw, 44px) 0;
    }
    .eq-hero-grid { display: grid; grid-template-columns: 1.35fr 0.65fr; gap: 24px; align-items: center; }
    .eq-badge {
        display: inline-flex; align-items: center; gap: 8px;
        background: rgba(255,255,255,0.16); border: 1px solid rgba(255,255,255,0.28);
        padding: 5px 12px; border-radius: 999px; font-size: 12.5px; font-weight: 600; margin-bottom: 10px;
    }
    .eq-hero h1 { color: #fff; font-size: clamp(26px, 3.4vw, 38px); line-height: 1.15; margin: 0 0 10px; }
    .eq-hero p { color: rgba(255,255,255,0.9); font-size: 15px; line-height: 1.55; margin: 0 0 16px; max-width: 64ch; }
    .eq-searchbar {
        display: flex; gap: 8px; background: #fff; padding: 6px; border-radius: 14px;
        box-shadow: 0 12px 28px rgba(15,23,42,0.2); max-width: 640px;
    }
    .eq-searchbar input { border: 0 !important; background: transparent !important; padding: 10px 12px !important; font-size: 15px; outline: none; }
    .eq-searchbar .btn { border-radius: 10px; padding: 10px 20px; white-space: nowrap; }
    .eq-hero-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 12px; }
    .eq-btn-white { background: #fff; color: #163a63; }
    .eq-btn-outline { background: rgba(255,255,255,0.14); color: #fff; border: 1px solid rgba(255,255,255,0.35); }

    .eq-metrics {
        display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px;
        background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.22);
        border-radius: 18px; padding: 14px;
    }
    .eq-metric { background: #fff; color: #0f172a; border-radius: 12px; padding: 12px 14px; }
    .eq-metric strong { display: block; font-size: 24px; color: #1971b8; line-height: 1.1; }
    .eq-metric span { font-size: 12.5px; color: #64748b; }

    /* 2. Khu cá nhân (2 cột ngang: Thành tích + Lịch sử | Bộ đề đã làm) */
    .tf-me-section {
        padding: clamp(20px, 2.8vw, 32px) 0;
        background: #f0f7ff;
        border-bottom: 1px solid #dbeafe;
    }
    .tf-me-grid { display: grid; grid-template-columns: 1.15fr 0.85fr; gap: 18px; align-items: start; }
    .tf-me-panel {
        background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 16px 18px;
    }
    .tf-me-kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-bottom: 14px; }
    .tf-me-kpi { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 10px 12px; }
    .tf-me-kpi strong { display: block; font-size: 20px; color: #163a63; line-height: 1.15; }
    .tf-me-kpi span { font-size: 12px; color: #64748b; }
    .tf-me-panel h3 { margin: 0 0 10px; font-size: 15.5px; color: #163a63; }
    .tf-done-list { display: grid; gap: 8px; }
    .tf-done-item {
        border: 1px solid #e2e8f0; border-radius: 12px; padding: 10px 12px; background: #fafcff;
        display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap;
    }
    .tf-done-title { font-weight: 700; font-size: 14px; color: #0f172a; }
    .tf-done-meta { font-size: 12px; color: #64748b; margin-top: 2px; }
    .tf-hist-table { width: 100%; border-collapse: collapse; font-size: 13px; }
    .tf-hist-table th, .tf-hist-table td {
        padding: 8px 6px; border-bottom: 1px solid #e2e8f0; text-align: left; vertical-align: middle;
    }
    .tf-hist-table th { color: #475569; font-weight: 700; font-size: 12px; }

    /* 3 & 4. Sections */
    .eq-section { padding: clamp(22px, 3vw, 36px) 0; }
    .eq-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 14px; }
    .eq-head h2 { margin: 0; font-size: clamp(19px, 2.1vw, 24px); color: #163a63; }
    .eq-chips { display: flex; gap: 8px; overflow-x: auto; padding-bottom: 6px; margin-bottom: 12px; }
    .eq-chip {
        flex: 0 0 auto; text-decoration: none; padding: 8px 14px; border-radius: 999px;
        background: #fff; border: 1px solid #cbd5e1; color: #1e293b; font-weight: 600; font-size: 13.5px;
    }
    .eq-chip:hover, .eq-chip.active { background: #1971b8; color: #fff; border-color: #1971b8; }

    .eq-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; }
    .eq-quiz-card {
        background: #fff; border-radius: 16px; overflow: hidden; border: 1px solid #e2e8f0;
        display: flex; flex-direction: column; transition: transform 0.16s ease, box-shadow 0.16s ease;
    }
    .eq-quiz-card:hover { transform: translateY(-3px); box-shadow: 0 12px 26px rgba(15,23,42,0.08); }
    .eq-cover { height: 96px; padding: 14px; color: #fff; display: flex; flex-direction: column; justify-content: space-between; }
    .eq-cover-tag { align-self: flex-start; background: rgba(255,255,255,0.22); padding: 3px 9px; border-radius: 999px; font-size: 11.5px; font-weight: 700; }
    .eq-quiz-body { padding: 14px; display: flex; flex-direction: column; gap: 8px; flex: 1; }
    .eq-quiz-title { font-weight: 700; font-size: 15.5px; color: #0f172a; line-height: 1.35; }
    .eq-quiz-meta { font-size: 12.5px; color: #64748b; display: flex; justify-content: space-between; }
    .eq-quiz-actions { margin-top: auto; display: flex; gap: 8px; flex-wrap: wrap; }

    /* Băng chuyền trường lướt ngang */
    .tf-trust {
        padding: clamp(24px, 3vw, 38px) 0;
        background: linear-gradient(180deg, #f8fbff 0%, #f5f7fb 100%);
        border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0;
    }
    .tf-trust-head { text-align: center; max-width: 780px; margin: 0 auto 18px; }
    .tf-trust-pill {
        display: inline-block; padding: 4px 12px; border-radius: 999px;
        font-size: 12px; font-weight: 700; color: #1971b8;
        background: #e0f2fe; border: 1px solid #bae6fd; margin-bottom: 8px;
    }
    .tf-trust-head h2 { margin: 0 0 6px; font-size: clamp(20px, 2.5vw, 28px); line-height: 1.25; color: #0f172a; }
    .tf-trust-head h2 span { color: #1971b8; }
    .tf-trust-head p { margin: 0; font-size: 14.5px; color: #475569; }
    .tf-marquee {
        position: relative; overflow: hidden; padding: 6px 0 10px;
        -webkit-mask-image: linear-gradient(90deg, transparent, #000 6%, #000 94%, transparent);
                mask-image: linear-gradient(90deg, transparent, #000 6%, #000 94%, transparent);
    }
    .tf-marquee-track { display: flex; gap: 14px; width: max-content; animation: tfMarquee 28s linear infinite; }
    .tf-marquee:hover .tf-marquee-track { animation-play-state: paused; }
    .tf-school-card {
        flex: 0 0 auto; min-width: 250px; max-width: 300px;
        display: flex; align-items: center; gap: 12px;
        background: #fff; border: 1px solid #e2e8f0; border-radius: 14px;
        padding: 12px 16px; box-shadow: 0 6px 16px rgba(15,23,42,0.04);
    }
    .tf-school-logo { width: 42px; height: 42px; border-radius: 11px; display: grid; place-items: center; font-weight: 800; font-size: 13px; flex: 0 0 auto; }
    .tf-school-code { font-size: 11px; font-weight: 700; letter-spacing: 0.04em; color: #1971b8; }
    .tf-school-name { font-size: 13.5px; font-weight: 700; color: #1e293b; line-height: 1.3; }
    @keyframes tfMarquee { 0% { transform: translateX(0); } 100% { transform: translateX(-50%); } }

    /* 5. Khối 5 chế độ + 3 vai trò */
    .tf-showcase-shell {
        background: #fff; border: 1px solid #e2e8f0; border-radius: 20px;
        padding: clamp(16px, 2.5vw, 26px); box-shadow: 0 10px 26px rgba(15,23,42,0.04);
    }
    .tf-stage {
        display: grid; grid-template-columns: 250px 1fr; gap: 16px;
        background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 16px;
        padding: 16px; min-height: 270px; margin-bottom: 14px;
    }
    .tf-stage-side { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px; display: flex; flex-direction: column; gap: 8px; }
    .tf-stage-chip { padding: 9px 11px; border-radius: 9px; font-size: 13px; font-weight: 600; background: #f1f5f9; color: #334155; }
    .tf-stage-chip.active { background: #e0f2fe; color: #1f4e79; border: 1px solid #93c5fd; }
    .tf-stage-main { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px; display: flex; flex-direction: column; justify-content: space-between; gap: 12px; }
    .tf-stage-top { display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; }
    .tf-stage-url { font-size: 12px; color: #64748b; background: #f1f5f9; padding: 4px 10px; border-radius: 999px; }
    .tf-stage-rows { display: grid; gap: 8px; }
    .tf-stage-row { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 10px; border: 1px solid #e2e8f0; background: #fafcff; font-size: 13.5px; }
    .tf-mode-tabs { display: grid; grid-template-columns: repeat(5, 1fr); gap: 10px; }
    .tf-mode-tab {
        appearance: none; background: #fff; border: 1.5px solid #e2e8f0; border-radius: 14px;
        padding: 12px; text-align: left; cursor: pointer; display: flex; flex-direction: column; gap: 4px;
        transition: all 0.15s ease;
    }
    .tf-mode-tab:hover { border-color: #93c5fd; transform: translateY(-2px); }
    .tf-mode-tab.is-active { border-color: #1971b8; background: #eff6ff; box-shadow: 0 8px 20px rgba(25,113,184,0.12); }
    .tf-mode-ico { font-size: 18px; }
    .tf-mode-title { font-size: 13.5px; font-weight: 700; color: #0f172a; }
    .tf-mode-sub { font-size: 11.5px; color: #64748b; }

    .eq-roles { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
    .eq-role-card { background: #fff; border-radius: 16px; padding: 20px; border: 1px solid #e2e8f0; display: flex; flex-direction: column; gap: 10px; }
    .eq-role-card.active { border-color: #1971b8; box-shadow: 0 10px 24px rgba(25,113,184,0.12); }
    .eq-role-top { display: flex; justify-content: space-between; align-items: center; }
    .eq-role-card h3 { margin: 0; font-size: 17px; color: #163a63; }
    .eq-role-card ul { margin: 0; padding-left: 18px; color: #334155; font-size: 13.5px; line-height: 1.6; }
    .eq-role-cta { margin-top: auto; display: flex; flex-wrap: wrap; gap: 8px; padding-top: 6px; }

    .eq-footer { background: #0f253d; color: rgba(255,255,255,0.82); padding: 24px 0; margin-top: 20px; font-size: 13.5px; }

    @media (max-width: 1200px) {
        .eq-grid { grid-template-columns: repeat(3, 1fr); }
        .tf-mode-tabs { grid-template-columns: repeat(3, 1fr); }
    }
    @media (max-width: 960px) {
        .eq-hero-grid, .tf-me-grid, .tf-stage { grid-template-columns: 1fr; }
        .eq-roles { grid-template-columns: 1fr; }
        .eq-grid { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 600px) {
        .eq-grid, .tf-mode-tabs, .tf-me-kpis { grid-template-columns: 1fr; }
        .eq-searchbar { flex-direction: column; background: transparent; padding: 0; box-shadow: none; }
        .eq-searchbar input { background: #fff !important; border-radius: 12px; }
        .eq-searchbar .btn { width: 100%; }
        .topbar .nav { overflow-x: auto; flex-wrap: nowrap; width: 100%; padding-bottom: 4px; }
        .topbar .nav a, .topbar .nav-user { white-space: nowrap; flex: 0 0 auto; }
        .tf-marquee { overflow-x: auto; -webkit-mask-image: none; mask-image: none; }
        .tf-marquee-track { animation: none; }
    }
    @media (prefers-reduced-motion: reduce) {
        .tf-marquee-track { animation: none; flex-wrap: wrap; width: auto; justify-content: center; }
        .tf-marquee { -webkit-mask-image: none; mask-image: none; }
    }
</style>

<!-- 1. Hero gọn -->
<section class="eq-hero">
    <div class="eq-container eq-hero-grid">
        <div>
            <div class="eq-badge"><?= e($userName) ?> &bull; <?= e($roleLabel) ?></div>
            <h1>Ôn luyện trắc nghiệm trực tuyến theo từng chủ đề</h1>
            <p>Chọn bộ đề phù hợp, trộn câu hỏi hoặc theo dõi điểm số cá nhân; biên soạn và quản trị có khu vực riêng.</p>
            <form class="eq-searchbar" method="GET" action="trang_chu.php#kham-pha">
                <?php if ($catFilter > 0): ?>
                    <input type="hidden" name="category_id" value="<?= e((string)$catFilter) ?>">
                <?php endif; ?>
                <input type="text" name="q" value="<?= e($qExplore) ?>" placeholder="Tìm bộ đề: Biển báo, Tiếng Anh, SQL, Đạo hàm...">
                <button class="btn" type="submit">Bắt đầu tìm</button>
            </form>
            <div class="eq-hero-actions">
                <a class="btn eq-btn-white" href="loc_bo_cau_hoi.php">Làm bài ngay</a>
                <?php if ($userId === 0): ?>
                    <a class="btn eq-btn-outline" href="dang_ky.php">Tạo tài khoản học</a>
                    <a class="btn eq-btn-outline" href="dang_nhap.php">Đăng nhập</a>
                <?php else: ?>
                    <a class="btn eq-btn-outline" href="lich_su_lam_bai.php">Lịch sử luyện tập</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="eq-metrics">
            <div class="eq-metric"><strong><?= e((string)$stats['quiz_sets']) ?></strong><span>Bộ đề xuất bản</span></div>
            <div class="eq-metric"><strong><?= e((string)$stats['questions']) ?></strong><span>Câu hỏi</span></div>
            <div class="eq-metric"><strong><?= e((string)$stats['categories']) ?></strong><span>Chủ đề lớn</span></div>
            <div class="eq-metric">
                <strong><?= e((string)($isAdmin ? $stats['users'] : $stats['attempts'])) ?></strong>
                <span><?= $isAdmin ? 'Tài khoản' : 'Lượt làm bài' ?></span>
            </div>
        </div>
    </div>
</section>

<!-- 2. Góc cá nhân (đưa lên ngay sau Hero khi đã đăng nhập) -->
<?php if ($userId > 0): ?>
<section class="tf-me-section" id="goc-ca-nhan">
    <div class="eq-container">
        <div class="eq-head">
            <h2>Góc học tập của <?= e($userName) ?></h2>
            <a class="btn btn-sm btn-secondary" href="lich_su_lam_bai.php">Xem toàn bộ lịch sử</a>
        </div>

        <div class="tf-me-grid">
            <div class="tf-me-panel">
                <div class="tf-me-kpis">
                    <div class="tf-me-kpi"><strong><?= e((string)$mySummary['attempts_count']) ?></strong><span>Lượt làm</span></div>
                    <div class="tf-me-kpi"><strong><?= e((string)$mySummary['sets_count']) ?></strong><span>Bộ đề</span></div>
                    <div class="tf-me-kpi"><strong><?= e((string)$mySummary['avg_score']) ?></strong><span>TB / 10</span></div>
                    <div class="tf-me-kpi"><strong><?= e((string)$mySummary['max_score']) ?></strong><span>Cao nhất</span></div>
                </div>
                <h3>Lịch sử làm bài gần đây</h3>
                <?php if (empty($myHistory)): ?>
                    <p style="margin:0;color:#64748b;font-size:13.5px;">Chưa có lượt nộp bài nào được ghi nhận.</p>
                <?php else: ?>
                    <div style="overflow-x:auto;">
                        <table class="tf-hist-table">
                            <thead>
                                <tr>
                                    <th>Bộ đề</th>
                                    <th>Điểm</th>
                                    <th>Đúng</th>
                                    <th>Thời gian</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($myHistory as $h): ?>
                                    <tr>
                                        <td><?= e(tf_cut((string)$h['set_title'], 36)) ?></td>
                                        <td><strong><?= e((string)$h['score']) ?></strong></td>
                                        <td><?= e($h['correct_count'] . '/' . $h['total_questions']) ?></td>
                                        <td style="color:#64748b;white-space:nowrap;"><?= e(date('d/m H:i', strtotime((string)$h['submitted_at']))) ?></td>
                                        <td style="white-space:nowrap;">
                                            <a class="btn btn-sm btn-secondary" href="ket_qua.php?attempt_id=<?= e((string)$h['attempt_id']) ?>">Chi tiết</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <div class="tf-me-panel">
                <h3>Bộ đề đã làm</h3>
                <?php if (empty($myCompleted)): ?>
                    <p style="margin:0;color:#64748b;font-size:13.5px;">Bạn chưa hoàn thành bộ đề nào. Chọn một bộ đề bên dưới để bắt đầu.</p>
                <?php else: ?>
                    <div class="tf-done-list">
                        <?php foreach ($myCompleted as $done): ?>
                            <div class="tf-done-item">
                                <div>
                                    <div class="tf-done-title"><?= e(tf_cut((string)$done['title'], 54)) ?></div>
                                    <div class="tf-done-meta">
                                        <?= e((string)($done['category_name'] ?? $done['topic'])) ?> &bull; <?= e((string)$done['attempt_count']) ?> lượt
                                        &bull; Cao: <strong><?= e((string)$done['best_score']) ?></strong> &bull; Gần nhất: <strong><?= e((string)$done['last_score']) ?></strong>
                                    </div>
                                </div>
                                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                    <a class="btn btn-sm btn-secondary" href="ket_qua.php?attempt_id=<?= e((string)$done['last_attempt_id']) ?>">Kết quả</a>
                                    <a class="btn btn-sm" href="lam_bai_nop_bai.php?set_id=<?= e((string)$done['quiz_set_id']) ?>&amp;mode=practice">Làm lại</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- 3. Chủ đề & Bộ đề ôn luyện (ưu tiên trước phần giới thiệu) -->
<section id="kham-pha" class="eq-section">
    <div class="eq-container">
        <div class="eq-head">
            <h2>Bộ câu hỏi ôn luyện</h2>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <?php if ($qExplore !== '' || $catFilter > 0): ?>
                    <a class="btn btn-sm btn-secondary" href="trang_chu.php#kham-pha">Xóa lọc</a>
                <?php endif; ?>
                <a class="btn btn-sm" href="loc_bo_cau_hoi.php">Bộ lọc nâng cao</a>
            </div>
        </div>

        <div class="eq-chips">
            <a class="eq-chip <?= $catFilter === 0 ? 'active' : '' ?>" href="trang_chu.php#kham-pha">Tất cả chủ đề</a>
            <?php foreach ($categories as $cat): ?>
                <a class="eq-chip <?= $catFilter === (int)$cat['id'] ? 'active' : '' ?>"
                   href="trang_chu.php?category_id=<?= e((string)$cat['id']) ?>#kham-pha">
                    <?= e((string)$cat['name']) ?> (<?= e((string)$cat['set_count']) ?>)
                </a>
            <?php endforeach; ?>
        </div>

        <?php if (empty($exploreSets)): ?>
            <div class="warn">Không có bộ câu hỏi nào khớp với điều kiện tìm kiếm.</div>
        <?php else: ?>
            <div class="eq-grid">
                <?php foreach ($exploreSets as $i => $set):
                    $grad = $cardThemes[$i % count($cardThemes)];
                    $qCnt = (int)$set['total_questions'];
                ?>
                    <article class="eq-quiz-card">
                        <div class="eq-cover" style="background: <?= $grad ?>;">
                            <span class="eq-cover-tag"><?= e((string)($set['level_name'] ?? 'Tổng hợp')) ?></span>
                            <span style="font-size:12px;font-weight:600;"><?= e((string)($set['category_name'] ?? $set['topic'])) ?></span>
                        </div>
                        <div class="eq-quiz-body">
                            <div class="eq-quiz-title"><?= e(tf_cut((string)$set['title'], 78)) ?></div>
                            <div class="eq-quiz-meta">
                                <span><?= $qCnt ?> câu hỏi</span>
                                <span><?= e((string)$set['status']) ?></span>
                            </div>
                            <div class="eq-quiz-actions">
                                <a class="btn btn-sm" href="lam_bai_nop_bai.php?set_id=<?= e((string)$set['id']) ?>&amp;mode=practice">Làm bài</a>
                                <?php if ($qCnt >= 10): ?>
                                    <a class="btn btn-sm btn-secondary" href="lam_bai_nop_bai.php?set_id=<?= e((string)$set['id']) ?>&amp;limit=10&amp;mode=practice">Trộn 10 câu</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- 4. Dải trường đại học lướt ngang -->
<section class="tf-trust">
    <div class="eq-container">
        <div class="tf-trust-head">
            <span class="tf-trust-pill">Cộng đồng học thuật &amp; Tổ chức</span>
            <h2>Được cộng đồng <span>sinh viên, trường đại học</span> và doanh nghiệp trên cả nước tin cậy</h2>
            <p>Đồng hành cùng các trường đại học, học viện và đơn vị trong tự học ôn thi, giảng dạy học phần và tổ chức kỳ thi trực tuyến.</p>
        </div>
        <div class="tf-marquee" aria-label="Danh sách trường đại học và học viện">
            <div class="tf-marquee-track">
                <?php for ($loop = 0; $loop < 2; $loop++): ?>
                    <?php foreach ($schools as $sc): ?>
                        <div class="tf-school-card" <?= $loop === 1 ? 'aria-hidden="true"' : '' ?>>
                            <div class="tf-school-logo" style="background:<?= $sc['bg'] ?>;color:<?= $sc['fg'] ?>;"><?= e($sc['badge']) ?></div>
                            <div>
                                <div class="tf-school-code"><?= e($sc['code']) ?></div>
                                <div class="tf-school-name"><?= e($sc['name']) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endfor; ?>
            </div>
        </div>
    </div>
</section>

<!-- 5. Khối 5 chế độ tương tác -->
<section class="eq-section">
    <div class="eq-container">
        <div class="eq-head">
            <h2>Hệ sinh thái tính năng ThinkFast</h2>
            <a id="tfShowcaseLink" class="btn btn-sm" href="tao_cau_hoi.php?tab=upload">Mở tính năng này</a>
        </div>

        <div class="tf-showcase-shell">
            <div class="tf-stage">
                <div class="tf-stage-side" id="tfStageSide"></div>
                <div class="tf-stage-main">
                    <div>
                        <div class="tf-stage-top">
                            <strong id="tfStageTitle" style="font-size:17.5px;color:#163a63;"></strong>
                            <span class="tf-stage-url" id="tfStageUrl"></span>
                        </div>
                        <p id="tfStageDesc" style="margin:8px 0 12px;color:#475569;font-size:13.5px;"></p>
                        <div class="tf-stage-rows" id="tfStageRows"></div>
                    </div>
                    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                        <span class="badge badge-published" id="tfStageBadge"></span>
                        <a id="tfStageCta" class="btn btn-sm" href="tao_cau_hoi.php?tab=upload">Vào ngay</a>
                    </div>
                </div>
            </div>

            <div class="tf-mode-tabs" role="tablist" aria-label="Chế độ tính năng">
                <button type="button" class="tf-mode-tab is-active" data-mode="agent"><span class="tf-mode-ico">✨</span><span class="tf-mode-title">Trợ lý tạo đề</span><span class="tf-mode-sub">Nhập .docx/.csv/.txt</span></button>
                <button type="button" class="tf-mode-tab" data-mode="study"><span class="tf-mode-ico">📘</span><span class="tf-mode-title">Ôn thi cá nhân</span><span class="tf-mode-sub">Lộ trình &amp; lịch sử</span></button>
                <button type="button" class="tf-mode-tab" data-mode="studio"><span class="tf-mode-ico">🗂️</span><span class="tf-mode-title">Soạn đề thi</span><span class="tf-mode-sub">Ngân hàng câu hỏi</span></button>
                <button type="button" class="tf-mode-tab" data-mode="business"><span class="tf-mode-ico">⚡</span><span class="tf-mode-title">Thi trực tuyến</span><span class="tf-mode-sub">Trộn đề &amp; chấm điểm</span></button>
                <button type="button" class="tf-mode-tab" data-mode="lms"><span class="tf-mode-ico">🎓</span><span class="tf-mode-title">Lớp học &amp; Kiểm tra</span><span class="tf-mode-sub">Theo chủ đề &amp; cấp học</span></button>
            </div>
        </div>
    </div>
</section>

<!-- 6. 3 vai trò -->
<section class="eq-section" style="padding-top: 0;">
    <div class="eq-container">
        <div class="eq-head">
            <h2>Chức năng theo vai trò</h2>
            <?php if ($userId === 0): ?>
                <div class="eq-chips" style="padding-bottom:0;margin-bottom:0;">
                    <a class="eq-chip <?= $activeRole === 'learner' ? 'active' : '' ?>" href="?role_view=learner">Người học</a>
                    <a class="eq-chip <?= $activeRole === 'author' ? 'active' : '' ?>" href="?role_view=author">Người biên soạn</a>
                    <a class="eq-chip <?= $activeRole === 'admin' ? 'active' : '' ?>" href="?role_view=admin">Quản trị viên</a>
                </div>
            <?php endif; ?>
        </div>

        <div class="eq-roles">
            <div class="eq-role-card <?= $activeRole === 'learner' ? 'active' : '' ?>">
                <div class="eq-role-top"><h3>🎓 Người học</h3><span class="badge badge-published">Học tập</span></div>
                <ul>
                    <li>Tìm &amp; lọc bộ đề theo chủ đề, cấp học, bài nhỏ.</li>
                    <li>Làm bài toàn bộ hoặc trộn ngẫu nhiên số câu.</li>
                    <li>Xem điểm thang 10 và lịch sử làm bài cá nhân.</li>
                </ul>
                <div class="eq-role-cta">
                    <a class="btn btn-sm" href="loc_bo_cau_hoi.php">Vào làm bài</a>
                    <a class="btn btn-sm btn-secondary" href="lich_su_lam_bai.php">Lịch sử</a>
                </div>
            </div>

            <div class="eq-role-card <?= $activeRole === 'author' ? 'active' : '' ?>">
                <div class="eq-role-top"><h3>✍️ Người biên soạn</h3><span class="badge badge-draft">Biên soạn</span></div>
                <ul>
                    <li>Tạo câu hỏi thủ công (MCQ, Đúng/Sai, Tự luận) + ảnh.</li>
                    <li>Nhập file <code>.docx/.csv/.txt</code>, xem trước &amp; đổi loại câu.</li>
                    <li>Tạo bộ đề mới và kiểm tra chất lượng trước xuất bản.</li>
                </ul>
                <div class="eq-role-cta">
                    <?php if ($isAuthor): ?>
                        <a class="btn btn-sm" href="tao_cau_hoi.php?tab=manual">Soạn thủ công</a>
                        <a class="btn btn-sm btn-secondary" href="tao_cau_hoi.php?tab=upload">Nhập file</a>
                    <?php elseif ($userId === 0): ?>
                        <a class="btn btn-sm btn-secondary" href="dang_nhap.php">Đăng nhập biên soạn</a>
                    <?php else: ?>
                        <span class="err">Tài khoản hiện tại không có quyền biên soạn.</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="eq-role-card <?= $activeRole === 'admin' ? 'active' : '' ?>">
                <div class="eq-role-top"><h3>🛡️ Quản trị viên</h3><span class="badge badge-closed">Quản trị</span></div>
                <ul>
                    <li>Giám sát toàn bộ bộ đề, chủ đề, bài học &amp; câu hỏi.</li>
                    <li>Điều phối trạng thái xuất bản, đóng bộ đề &amp; tài khoản.</li>
                    <li>Theo dõi thống kê lượt làm bài &amp; toàn vẹn CSDL.</li>
                </ul>
                <div class="eq-role-cta">
                    <?php if ($isAdmin): ?>
                        <a class="btn btn-sm" href="loc_bo_cau_hoi.php">Quản lý bộ đề</a>
                        <a class="btn btn-sm btn-secondary" href="tao_cau_hoi.php">Ngân hàng câu</a>
                    <?php elseif ($userId === 0): ?>
                        <a class="btn btn-sm btn-secondary" href="dang_nhap.php">Đăng nhập Admin</a>
                    <?php else: ?>
                        <span class="err">Chỉ dành cho quản trị viên.</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<footer class="eq-footer">
    <div class="eq-container" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
        <div><strong>ThinkFast</strong> &bull; Nền tảng ôn luyện &amp; quản lý ngân hàng câu hỏi</div>
        <div style="display:flex;gap:16px;flex-wrap:wrap;">
            <a href="loc_bo_cau_hoi.php" style="color:#fff;text-decoration:none;">Khám phá</a>
            <?php if ($userId > 0): ?><a href="lich_su_lam_bai.php" style="color:#fff;text-decoration:none;">Lịch sử</a><?php endif; ?>
            <?php if ($isAuthor): ?><a href="tao_cau_hoi.php" style="color:#fff;text-decoration:none;">Biên soạn</a><?php endif; ?>
        </div>
    </div>
</footer>

<script>
(() => {
    const MODES = {
        agent: {
            title: 'Trợ lý tạo đề nhanh từ tài liệu',
            url: 'thinkfast.local/tao-de',
            desc: 'Tải file .docx, .csv, .txt, xem trước từng câu và chuyển đổi linh hoạt MCQ / Đúng-Sai / Tự luận.',
            badge: 'Biên soạn nhanh',
            href: 'tao_cau_hoi.php?tab=upload',
            cta: 'Mở trình nhập file',
            side: ['Tệp .docx / .csv', 'Ảnh minh họa', 'Xem trước & duyệt'],
            rows: [
                ['Câu 1 · Trắc nghiệm 4 đáp án', 'Sẵn sàng lưu'],
                ['Câu 2 · Đúng / Sai', 'Đã kiểm tra'],
                ['Câu 3 · Tự luận + đáp án mẫu', 'Hỗ trợ MathJax']
            ]
        },
        study: {
            title: 'Lộ trình ôn thi & lịch sử cá nhân',
            url: 'thinkfast.local/lich-su',
            desc: 'Theo dõi điểm thang 10, lọc theo chủ đề hoặc khoảng ngày và rà soát lại các lượt làm bài.',
            badge: 'Người học',
            href: 'lich_su_lam_bai.php',
            cta: 'Xem lịch sử làm bài',
            side: ['Tiến độ học phần', 'Lọc theo ngày', 'Điểm trung bình'],
            rows: [
                ['Lập trình Web & SQL', '8,8 / 10 điểm'],
                ['Cấu trúc dữ liệu & Giải thuật', 'Đang ôn tập'],
                ['Luật & Biển báo', 'Sẵn sàng kiểm tra']
            ]
        },
        studio: {
            title: 'Ngân hàng câu hỏi & bộ đề',
            url: 'thinkfast.local/bien-soan',
            desc: 'Tạo câu hỏi thủ công, gắn chủ đề lớn, cấp học và quản lý bộ đề trên database thinkfast.',
            badge: 'Người biên soạn',
            href: 'tao_cau_hoi.php?tab=manual',
            cta: 'Soạn câu hỏi thủ công',
            side: ['Bộ đề (quiz_sets)', 'Câu hỏi (questions)', 'Chủ đề (categories)'],
            rows: [
                ['212 câu hỏi đã đồng bộ', 'MariaDB / PDO'],
                ['15 bộ đề xuất bản', 'Transaction an toàn'],
                ['Hỗ trợ ảnh ≤ 3MB', 'CSRF bảo vệ']
            ]
        },
        business: {
            title: 'Làm bài & trộn câu hỏi tự động',
            url: 'thinkfast.local/lam-bai',
            desc: 'Chọn làm toàn bộ bộ đề hoặc trộn ngẫu nhiên 10/20/30/50 câu, chấm điểm tức thì sau khi nộp.',
            badge: 'Kiểm tra trực tuyến',
            href: 'loc_bo_cau_hoi.php',
            cta: 'Chọn bộ đề làm bài',
            side: ['Trộn ngẫu nhiên', 'Nộp bài 1 chạm', 'Lưu attempt_answers'],
            rows: [
                ['Chế độ toàn bộ đề', 'Giữ thứ tự gốc'],
                ['Chế độ trộn ngẫu nhiên', 'Khóa câu theo phiên'],
                ['Thang điểm 10', 'Làm tròn 2 chữ số']
            ]
        },
        lms: {
            title: 'Khám phá theo chủ đề, cấp học & bài nhỏ',
            url: 'thinkfast.local/kham-pha',
            desc: 'Lọc lồng nhau theo Chủ đề lớn → Cấp học → Bài nhỏ để ôn đúng trọng tâm từng học phần.',
            badge: 'Quản trị & học tập',
            href: 'loc_bo_cau_hoi.php',
            cta: 'Mở bộ lọc nâng cao',
            side: ['8 chủ đề lớn', '5 cấp học', '17 bài chuyên đề'],
            rows: [
                ['Lọc theo từ khóa', 'An toàn LIKE'],
                ['Cập nhật số câu tự động', 'LEFT JOIN COUNT'],
                ['Tương thích điện thoại', 'Responsive']
            ]
        }
    };

    const tabs = document.querySelectorAll('.tf-mode-tab');
    const sideEl = document.getElementById('tfStageSide');
    const titleEl = document.getElementById('tfStageTitle');
    const urlEl = document.getElementById('tfStageUrl');
    const descEl = document.getElementById('tfStageDesc');
    const rowsEl = document.getElementById('tfStageRows');
    const badgeEl = document.getElementById('tfStageBadge');
    const ctaEl = document.getElementById('tfStageCta');
    const topLinkEl = document.getElementById('tfShowcaseLink');

    function renderMode(key) {
        const m = MODES[key] || MODES.agent;
        titleEl.textContent = m.title;
        urlEl.textContent = m.url;
        descEl.textContent = m.desc;
        badgeEl.textContent = m.badge;
        ctaEl.textContent = m.cta;
        ctaEl.href = m.href;
        topLinkEl.href = m.href;

        sideEl.innerHTML = m.side.map((txt, idx) =>
            `<div class="tf-stage-chip ${idx === 0 ? 'active' : ''}">${txt}</div>`
        ).join('');

        rowsEl.innerHTML = m.rows.map(([left, right]) =>
            `<div class="tf-stage-row"><span>${left}</span><strong>${right}</strong></div>`
        ).join('');

        tabs.forEach(btn => btn.classList.toggle('is-active', btn.dataset.mode === key));
    }

    tabs.forEach(btn => btn.addEventListener('click', () => renderMode(btn.dataset.mode)));
    renderMode('agent');
})();
</script>
<?php page_end(); ?>