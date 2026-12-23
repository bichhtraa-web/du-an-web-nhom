<?php
/* Chi danh cho giao dien cua admin. Khong sua file dung_chung.php. */

function admin_ui_start(string $title): void
{
    $page = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
    ob_start();
    page_start($title);
    $header = ob_get_clean();
    $css = '<link rel="stylesheet" href="admin-style.css">';
    if (strpos($header, '</head>') !== false) {
        $header = str_replace('</head>', $css . '</head>', $header);
    } else {
        $header .= $css;
    }
    echo $header;
    ?>
    <div class="admin-ui">
      <header class="admin-topbar">
        <div class="brand"><span class="brand-mark">QT</span><span>Quản trị trắc nghiệm</span></div>
        <nav class="admin-nav" aria-label="Điều hướng quản trị">
          <a href="index.php" <?= $page === 'index.php' ? 'aria-current="page"' : '' ?>>Tổng quan</a>
          <a href="users.php" <?= $page === 'users.php' ? 'aria-current="page"' : '' ?>>Tài khoản</a>
          <a href="topics.php" <?= $page === 'topics.php' ? 'aria-current="page"' : '' ?>>Chủ đề</a>
        </nav>
      </header>
    <?php
}
function admin_ui_end(): void
{
    echo '</div>';
    page_end();
}
