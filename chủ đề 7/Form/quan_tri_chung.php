<?php
declare(strict_types=1);

require_once __DIR__ . '/dung_chung.php';
if (file_exists(__DIR__ . '/bootstrap.php')) {
    require_once __DIR__ . '/bootstrap.php';
} elseif (file_exists(__DIR__ . '/db.php')) {
    require_once __DIR__ . '/db.php';
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/**
 * Lấy thông tin user đang đăng nhập từ các kiểu session phổ biến của nhóm.
 * @return array{id: int, name: string, email: string, role: string}|null
 */
function admin_current_user(): ?array
{
    $u = $_SESSION['user'] ?? $_SESSION['auth_user'] ?? null;
    if (is_array($u)) {
        $id = (int)($u['id'] ?? $u['user_id'] ?? 0);
        $name = (string)($u['name'] ?? $u['full_name'] ?? $u['username'] ?? $u['ho_ten'] ?? '');
        $email = (string)($u['email'] ?? '');
        $role = strtolower(trim((string)($u['role'] ?? $u['vai_tro'] ?? '')));
        if ($id > 0 || $name !== '') {
            return ['id' => $id, 'name' => $name, 'email' => $email, 'role' => $role];
        }
    }
    $id = (int)($_SESSION['user_id'] ?? 0);
    $name = (string)($_SESSION['user_name'] ?? $_SESSION['username'] ?? $_SESSION['ho_ten'] ?? '');
    $role = strtolower(trim((string)($_SESSION['role'] ?? $_SESSION['vai_tro'] ?? '')));
    if ($id > 0 || $name !== '') {
        return ['id' => $id, 'name' => $name, 'email' => (string)($_SESSION['email'] ?? ''), 'role' => $role];
    }
    return null;
}

/**
 * Bắt buộc đăng nhập với vai trò Quản trị viên ('admin').
 * @return array{id: int, name: string, email: string, role: string}
 */
function require_admin(): array
{
    $user = admin_current_user();
    if ($user === null) {
        header('Location: dang_nhap.php?redirect=' . urlencode(basename($_SERVER['PHP_SELF'] ?? 'quan_tri_tong_quan.php')));
        exit;
    }
    if (!in_array($user['role'], ['admin', 'quan_tri_vien', 'quantrivien'], true)) {
        http_response_code(403);
        page_start('Không có quyền truy cập', [
            'brand_href' => 'trangchu.php',
            'nav' => [
                ['label' => 'Trang chủ', 'href' => 'trangchu.php'],
                ['label' => 'Bộ câu hỏi', 'href' => 'loc_bo_cau_hoi.php'],
            ],
            'auth_user' => [
                'name' => $user['name'] !== '' ? $user['name'] : 'Tài khoản',
                'role' => ROLES[$user['role']] ?? $user['role'],
            ],
        ]);
        echo '<div class="card"><h1>403 - Khu vực dành riêng cho Quản trị viên</h1>';
        echo '<p>Tài khoản hiện tại không có quyền <strong>' . e(ROLES['admin']) . '</strong>.</p>';
        echo '<a class="btn" href="trangchu.php">Quay về Trang chủ</a></div>';
        page_end();
        exit;
    }
    return $user;
}

/**
 * Trả về kết nối PDO dùng chung (tương thích $pdo toàn cục hoặc config/database.php).
 */
function admin_pdo(): PDO
{
    if (isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof PDO) {
        return $GLOBALS['pdo'];
    }
    $cfgFile = __DIR__ . '/config/database.php';
    $cfg = file_exists($cfgFile) ? require $cfgFile : [];
    $host = (string)($cfg['host'] ?? '127.0.0.1');
    $port = (string)($cfg['port'] ?? '3306');
    $db   = (string)($cfg['dbname'] ?? $cfg['database'] ?? 'thinkfast');
    $user = (string)($cfg['username'] ?? $cfg['user'] ?? 'root');
    $pass = (string)($cfg['password'] ?? $cfg['pass'] ?? '');
    $charset = (string)($cfg['charset'] ?? 'utf8mb4');

    $dsn = "mysql:host={$host};port={$port};dbname={$db};charset={$charset}";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $GLOBALS['pdo'] = $pdo;
    return $pdo;
}

/**
 * Tìm tên bảng thực tế tồn tại trong CSDL từ danh sách ứng viên (tránh lệch tên bảng giữa các file SQL).
 * @param array<int, string> $candidates
 */
function admin_find_table(PDO $pdo, array $candidates): ?string
{
    static $cache = null;
    if ($cache === null) {
        $stmt = $pdo->query('SHOW TABLES');
        $cache = $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];
    }
    foreach ($candidates as $name) {
        if (in_array($name, $cache, true)) {
            return $name;
        }
    }
    return null;
}

/**
 * Lấy danh sách cột của 1 bảng để kiểm tra cột trước khi SELECT/UPDATE.
 * @return array<int, string>
 */
function admin_table_columns(PDO $pdo, string $table): array
{
    static $colCache = [];
    if (!isset($colCache[$table])) {
        $stmt = $pdo->query('SHOW COLUMNS FROM `' . str_replace('`', '', $table) . '`');
        $colCache[$table] = $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];
    }
    return $colCache[$table];
}

/**
 * Chọn cột đầu tiên tồn tại trong bảng từ danh sách ứng viên.
 * @param array<int, string> $cols
 * @param array<int, string> $candidates
 */
function admin_pick_col(array $cols, array $candidates): ?string
{
    foreach ($candidates as $c) {
        if (in_array($c, $cols, true)) {
            return $c;
        }
    }
    return null;
}

function admin_flash_set(string $type, string $msg): void
{
    $_SESSION['admin_flash'] = ['type' => $type, 'msg' => $msg];
}

function admin_flash_render(): void
{
    if (!empty($_SESSION['admin_flash']) && is_array($_SESSION['admin_flash'])) {
        $f = $_SESSION['admin_flash'];
        unset($_SESSION['admin_flash']);
        $cls = ($f['type'] ?? '') === 'ok' ? 'ok' : 'warn';
        echo '<div class="' . $cls . '">' . e((string)($f['msg'] ?? '')) . '</div>';
    }
}

function admin_status_badge(string $status): string
{
    $s = strtolower(trim($status));
    if (in_array($s, ['published', 'active', 'da_xuat_ban', '1', 'mo'], true)) {
        return '<span class="badge badge-published">Đã xuất bản</span>';
    }
    if (in_array($s, ['closed', 'hidden', 'dong', 'an', '0'], true)) {
        return '<span class="badge badge-closed">Đã đóng</span>';
    }
    return '<span class="badge badge-draft">Bản nháp</span>';
}

/**
 * Mở trang quản trị chuẩn giao diện ThinkFast + subnav quản trị.
 * @param array{id: int, name: string, email: string, role: string} $adminUser
 */
function admin_page_start(string $title, string $activeKey, array $adminUser): void
{
    page_start($title, [
        'brand_href' => 'trangchu.php',
        'nav' => [
            ['label' => 'Trang chủ', 'href' => 'trangchu.php', 'variant' => 'ghost'],
            ['label' => 'Xem như Người học', 'href' => 'loc_bo_cau_hoi.php'],
            ['label' => 'Soạn câu hỏi', 'href' => 'tao_cau_hoi.php'],
            ['label' => 'Đăng xuất', 'href' => 'dang_xuat.php', 'variant' => 'ghost'],
        ],
        'auth_user' => [
            'name' => $adminUser['name'] !== '' ? $adminUser['name'] : 'Admin',
            'role' => ROLES['admin'],
        ],
    ]);

    echo '<link rel="stylesheet" href="quan_tri_style.css">';

    $tabs = [
        'overview' => ['label' => 'Tổng quan hệ thống', 'href' => 'quan_tri_tong_quan.php'],
        'topics'   => ['label' => 'Chủ đề & Bộ đề', 'href' => 'quan_ly_chu_de.php'],
        'users'    => ['label' => 'Quản lý tài khoản', 'href' => 'quan_ly_tai_khoan.php'],
        'stats'    => ['label' => 'Thống kê & Toàn vẹn CSDL', 'href' => 'thong_ke_bo_cau_hoi.php'],
    ];

    echo '<nav class="admin-subnav" aria-label="Điều hướng quản trị">';
    foreach ($tabs as $key => $tab) {
        $cls = $key === $activeKey ? 'active' : '';
        echo '<a class="' . $cls . '" href="' . e($tab['href']) . '">' . e($tab['label']) . '</a>';
    }
    echo '</nav>';

    admin_flash_render();
}
