<?php
declare(strict_types=1);

const TOPICS = [
    'Lập trình Web (PHP & MySQL)',
    'Cấu trúc dữ liệu & Giải thuật',
    'Cơ sở dữ liệu (SQL)',
    'Mạng máy tính',
];

const ROLES = [
    'learner'  => 'Người học',
    'author'   => 'Người biên soạn',
    'admin'    => 'Quản trị viên',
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
        * { box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background: #f4f6f9; margin: 0; padding: 28px 16px; color: #1f2937; }
        .wrap { max-width: 820px; margin: 0 auto; }
        .card { background: #fff; padding: 24px; border-radius: 12px; box-shadow: 0 4px 18px rgba(0,0,0,.07); margin-bottom: 20px; }
        h1 { margin: 0 0 14px; font-size: 22px; color: #1f4e79; }
        .group { margin-bottom: 14px; }
        .row { display: flex; gap: 14px; flex-wrap: wrap; }
        .row .group { flex: 1 1 220px; }
        label.lbl { display: block; font-weight: 600; font-size: 14px; margin-bottom: 6px; }
        input[type="text"], input[type="email"], input[type="password"], select, textarea {
            width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; background: #fff;
        }
        textarea { min-height: 80px; resize: vertical; }
        .is-invalid { border-color: #dc2626 !important; background: #fef2f2 !important; }
        .err { color: #dc2626; font-size: 12.5px; margin-top: 4px; }
        .ok { background: #ecfdf5; border: 1px solid #86efac; color: #166534; padding: 12px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 14px; }
        .btn { background: #1971b8; color: #fff; border: 0; padding: 10px 18px; border-radius: 6px; font-weight: 600; cursor: pointer; }
        .q-box { border: 1px solid #e5e7eb; border-radius: 8px; padding: 14px; margin-bottom: 12px; background: #fafafa; }
        .opt { display: flex; gap: 8px; align-items: center; margin: 6px 0; cursor: pointer; }
    </style>
</head>
<body><div class="wrap">
HTML;
}

function page_end(): void
{
    echo "</div></body></html>";
}