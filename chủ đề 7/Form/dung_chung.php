<?php
declare(strict_types=1);

const SITE_NAME = 'ThinkFast';

const TOPICS = [
    'Lập trình Web (PHP & MySQL)',
    'Cấu trúc dữ liệu & Giải thuật',
    'Cơ sở dữ liệu (SQL)',
    'Mạng máy tính',
    'Tiếng Anh - Ngữ pháp',
    'Tiếng Anh - Từ vựng',
    'Tiếng Anh - Giao tiếp',
    'Bằng lái xe - Biển báo',
    'Triết học - Đại học',
    'Toán học - Cấp 3',
    'Vật lý - Cấp 3',
    'Hóa học - Cấp 2',
];

const ROLES = [
    'learner' => 'Người học',
    'author'  => 'Người biên soạn',
    'admin'   => 'Quản trị viên',
];

function norm_line(string $v): string
{
    $v = trim($v);
    $out = preg_replace('/\s+/u', ' ', $v);
    return is_string($out) ? $out : $v;
}

function norm_text(string $v): string
{
    $v = str_replace(["\r\n", "\r"], "\n", $v);
    $v = trim($v);
    $out = preg_replace('/[ \t]+/u', ' ', $v);
    return is_string($out) ? $out : $v;
}

function u_len(string $v): int
{
    return function_exists('mb_strlen') ? mb_strlen($v, 'UTF-8') : strlen($v);
}

function e(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $token = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    return is_string($token) && is_string($sessionToken) && $sessionToken !== '' && hash_equals($sessionToken, $token);
}

function is_valid_date(string $date): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    return $dt !== false && $dt->format('Y-m-d') === $date;
}

/**
 * @param array{
 *   full_width?: bool,
 *   brand_href?: string,
 *   nav?: array<int, array{label: string, href: string, variant?: string}>,
 *   auth_user?: ?array{name: string, role: string}
 * } $opts
 */
function page_start(string $title, array $opts = []): void
{
    $t = e($title);
    $site = e(SITE_NAME);
    $fullWidth = !empty($opts['full_width']);
    $brandHref = e((string)($opts['brand_href'] ?? 'loc_bo_cau_hoi.php'));
    $navItems = $opts['nav'] ?? [
        ['label' => 'Bộ câu hỏi', 'href' => 'loc_bo_cau_hoi.php'],
        ['label' => 'Tạo câu hỏi', 'href' => 'tao_cau_hoi.php'],
        ['label' => 'Lịch sử', 'href' => 'lich_su_lam_bai.php'],
    ];
    $authUser = $opts['auth_user'] ?? null;

    $wrapStyle = $fullWidth
        ? 'max-width:none;width:100%;margin:0;padding:0;'
        : 'max-width:980px;margin:0 auto;';
    $bodyPadding = $fullWidth ? '0' : '28px 16px';

    ob_start();
    foreach ($navItems as $item) {
        $lbl = e((string)($item['label'] ?? ''));
        $href = e((string)($item['href'] ?? '#'));
        $variant = (string)($item['variant'] ?? '');
        $cls = $variant === 'primary' ? 'nav-cta' : ($variant === 'ghost' ? 'nav-ghost' : '');
        echo '<a class="' . $cls . '" href="' . $href . '">' . $lbl . '</a>';
    }
    if (is_array($authUser) && ($authUser['name'] ?? '') !== '') {
        $uName = e((string)$authUser['name']);
        $uRole = e((string)($authUser['role'] ?? ''));
        echo '<span class="nav-user">' . $uName . ($uRole !== '' ? ' · ' . $uRole : '') . '</span>';
    }
    $navHtml = (string)ob_get_clean();

    echo <<<HTML
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$t} | {$site}</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background: #f4f6f9; margin: 0; padding: {$bodyPadding}; color: #1f2937; overflow-x: hidden; }
        .wrap { {$wrapStyle} }
        .topbar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 18px; }
        .brand { font-size: 26px; font-weight: 800; color: #1f4e79; letter-spacing: -0.5px; text-decoration: none; }
        .brand span { color: #1971b8; }
        .nav { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
        .nav a { color: #1f4e79; text-decoration: none; font-size: 14px; font-weight: 600; padding: 8px 13px; border-radius: 9px; background: #fff; border: 1px solid #e2e8f0; }
        .nav a:hover { background: #e0f2fe; }
        .nav a.nav-cta { background: #1971b8; color: #fff; border-color: #1971b8; }
        .nav a.nav-cta:hover { background: #155d96; }
        .nav a.nav-ghost { background: #f8fafc; color: #334155; }
        .nav-user { font-size: 13px; font-weight: 600; color: #0f172a; background: #eef2ff; border: 1px solid #c7d2fe; padding: 7px 11px; border-radius: 999px; }
        .card { background: #fff; padding: 24px; border-radius: 12px; box-shadow: 0 4px 18px rgba(0,0,0,.07); margin-bottom: 20px; overflow-x: auto; }
        h1 { margin: 0 0 14px; font-size: 22px; color: #1f4e79; }
        h2 { margin: 0 0 12px; font-size: 18px; color: #1f4e79; }
        .group { margin-bottom: 14px; }
        .row { display: flex; gap: 14px; flex-wrap: wrap; }
        .row .group { flex: 1 1 220px; }
        label.lbl, .q-box .lbl { display: block; font-weight: 600; font-size: 14px; margin-bottom: 6px; color: #1f2937; }
        input[type="text"], input[type="email"], input[type="password"], input[type="date"], select, textarea {
            width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; background: #fff;
        }
        input[readonly], textarea[readonly], select:disabled { background: #f1f5f9; color: #64748b; }
        textarea { min-height: 84px; resize: vertical; }
        .is-invalid { border-color: #dc2626 !important; background: #fef2f2 !important; }
        .err { color: #dc2626; font-size: 12.5px; margin-top: 4px; }
        .ok { background: #ecfdf5; border: 1px solid #86efac; color: #166534; padding: 12px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 14px; }
        .warn { background: #fffbeb; border: 1px solid #fcd34d; color: #92400e; padding: 12px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 14px; }
        .btn { background: #1971b8; color: #fff; border: 0; padding: 10px 18px; border-radius: 8px; font-weight: 600; cursor: pointer; text-decoration: none; display: inline-block; font-size: 14px; }
        .btn:hover { background: #155d96; }
        .btn-sm { padding: 7px 13px; font-size: 13px; }
        .btn-secondary { background: #e2e8f0; color: #1f2937; }
        .btn-danger { background: #b91c1c; }
        .q-box { border: 1px solid #e5e7eb; border-radius: 8px; padding: 14px; margin-bottom: 12px; background: #fafafa; }
        .opt { display: flex; gap: 8px; align-items: center; margin: 6px 0; cursor: pointer; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; }
        .badge-draft { background: #fef3c7; color: #92400e; }
        .badge-published { background: #dcfce7; color: #166534; }
        .badge-closed { background: #e2e8f0; color: #475569; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 14px; }
        th, td { border: 1px solid #e5e7eb; padding: 10px 12px; text-align: left; }
        th { background: #f8fafc; color: #1f4e79; font-weight: 600; }
    </style>
    <script>
    window.MathJax = {
        tex: {
            inlineMath: [['$', '$']],
            displayMath: [['$$', '$$']]
        }
    };
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-mml-chtml.js"></script>
</head>
<body>
<div class="wrap">
    <div class="topbar">
        <a class="brand" href="{$brandHref}">Think<span>Fast</span></a>
        <div class="nav">{$navHtml}</div>
    </div>
HTML;
}

function page_end(): void
{
    echo "</div></body></html>";
}