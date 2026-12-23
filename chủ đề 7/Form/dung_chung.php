<?php
declare(strict_types=1);

const TOPICS = [
    'Lập trình Web (PHP & MySQL)',
    'Cấu trúc dữ liệu & Giải thuật',
    'Cơ sở dữ liệu (SQL)',
    'Mạng máy tính',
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
    $token = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    return is_string($token) && is_string($sessionToken) && $sessionToken !== '' && hash_equals($sessionToken, $token);
}

function page_start(string $title): void
{
    $t = e($title);
    echo <<<HTML
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$t}</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background: #f4f6f9; margin: 0; padding: 28px 16px; color: #1f2937; }
        .wrap { max-width: 860px; margin: 0 auto; }
        .card { background: #fff; padding: 24px; border-radius: 12px; box-shadow: 0 4px 18px rgba(0,0,0,.07); margin-bottom: 20px; }
        h1 { margin: 0 0 14px; font-size: 22px; color: #1f4e79; }
        h2 { margin: 0 0 12px; font-size: 18px; color: #1f4e79; }
        .group { margin-bottom: 14px; }
        .row { display: flex; gap: 14px; flex-wrap: wrap; }
        .row .group { flex: 1 1 220px; }
        label.lbl { display: block; font-weight: 600; font-size: 14px; margin-bottom: 6px; color: #1f2937; }
        input[type="text"], input[type="email"], input[type="password"], select, textarea {
            width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; background: #fff;
        }
        input[readonly], textarea[readonly], select:disabled { background: #f1f5f9; color: #64748b; }
        textarea { min-height: 84px; resize: vertical; }
        .is-invalid { border-color: #dc2626 !important; background: #fef2f2 !important; }
        .err { color: #dc2626; font-size: 12.5px; margin-top: 4px; }
        .ok { background: #ecfdf5; border: 1px solid #86efac; color: #166534; padding: 12px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 14px; }
        .warn { background: #fffbeb; border: 1px solid #fcd34d; color: #92400e; padding: 12px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 14px; }
        .btn { background: #1971b8; color: #fff; border: 0; padding: 10px 18px; border-radius: 6px; font-weight: 600; cursor: pointer; text-decoration: none; display: inline-block; }
        .btn:hover { background: #155d96; }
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
</head>
<body><div class="wrap">
HTML;
}

function page_end(): void
{
    echo "</div></body></html>";
}
