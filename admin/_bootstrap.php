<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/dung_chung.php';

// CHI DEMO NOI BO: khong co dang nhap, khong phan quyen, khong CSDL.
// Khong deploy trang admin nay len Internet khi chua bo sung xac thuc va authorization.
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

function adm_initial_data(): array
{
    $topics = [];
    foreach (TOPICS as $i => $name) {
        $topics[] = [
            'id' => $i + 1,
            'code' => 'topic-' . ($i + 1),
            'name' => $name,
            'description' => 'Chủ đề minh họa từ file dùng chung.',
            'visible' => true,
            // Gia lap: 1 chu de dang duoc bo cau hoi su dung.
            'used_count' => $i === 0 ? 1 : 0,
        ];
    }
    return [
        'next_user_id' => 2,
        'next_topic_id' => count($topics) + 1,
        'users' => [
            ['id' => 1, 'name' => 'Tài khoản mẫu', 'email' => 'sample@example.test',
             'role' => 'learner', 'active' => true],
        ],
        'topics' => $topics,
    ];
}
if (!isset($_SESSION['quiz_admin_demo']) || !is_array($_SESSION['quiz_admin_demo'])) {
    $_SESSION['quiz_admin_demo'] = adm_initial_data();
}
if (!isset($_SESSION['quiz_admin_csrf'])) {
    $_SESSION['quiz_admin_csrf'] = bin2hex(random_bytes(32));
}

function adm_post(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? $value : '';
}
function adm_id($raw): int
{
    if (!is_string($raw) && !is_int($raw)) return 0;
    $v = (string)$raw;
    return preg_match('/^[1-9][0-9]{0,8}$/D', $v) === 1 ? (int)$v : 0;
}
function adm_csrf_input(): void
{
    echo '<input type="hidden" name="csrf" value="' . e($_SESSION['quiz_admin_csrf']) . '">';
}
function adm_check_csrf(): void
{
    if (!hash_equals($_SESSION['quiz_admin_csrf'], adm_post('csrf'))) {
        http_response_code(400);
        exit('Phiên gửi biểu mẫu không hợp lệ. Hãy tải lại trang và thử lại.');
    }
}
function adm_flash(string $text): void
{
    $_SESSION['quiz_admin_flash'] = $text;
}
function adm_take_flash(): string
{
    $text = $_SESSION['quiz_admin_flash'] ?? '';
    unset($_SESSION['quiz_admin_flash']);
    return is_string($text) ? $text : '';
}
function adm_redirect(string $file): void
{
    header('Location: ' . $file, true, 303);
    exit;
}
function adm_find_index(array $rows, int $id): ?int
{
    foreach ($rows as $index => $row) {
        if ($row['id'] === $id) return $index;
    }
    return null;
}
function adm_has_email(array $users, string $email, int $otherThan = 0): bool
{
    foreach ($users as $user) {
        if ($user['id'] !== $otherThan && strcasecmp($user['email'], $email) === 0) return true;
    }
    return false;
}
function adm_demo_notice(): void
{
    echo '<div class="card"><strong>Chế độ demo Buổi 3.</strong> '
        . 'Dữ liệu mẫu chỉ lưu bằng PHP Session, không tạo tài khoản đăng nhập thật, '
        . 'không dùng cơ sở dữ liệu và chưa có kiểm tra quyền quản trị. '
        . 'Chỉ chạy trên máy cục bộ để học tập.</div>';
}
function adm_nav(): void
{
    echo '<p><a href="index.php">Tổng quan</a> &nbsp;|&nbsp; '
       . '<a href="users.php">Tài khoản</a> &nbsp;|&nbsp; '
       . '<a href="topics.php">Chủ đề</a></p>';
}
function adm_err(array $errors, string $field): void
{
    if (isset($errors[$field])) {
        echo '<p class="err" role="alert">' . e($errors[$field]) . '</p>';
    }
}
