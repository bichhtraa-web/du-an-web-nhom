<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Đăng ký - Quiz Website</title>

    <link rel="stylesheet" href="assets/auth.css">
</head>

<body>

<div class="auth-container">

    <div class="logo">📚</div>

    <h2>Tạo tài khoản</h2>

    <p class="subtitle">
        Tham gia Quiz Website và bắt đầu hành trình học tập!
    </p>

    <?php if (!empty($error)): ?>

        <div class="error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>

    <?php endif; ?>

    <form action="index.php?action=register" method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
        >

        <!-- Họ tên -->

        <div class="form-group">

            <label for="full_name">Họ và tên</label>

            <input
                class="form-input"
                type="text"
                id="full_name"
                name="full_name"
                placeholder="Nhập họ và tên"
                maxlength="100"
                autocomplete="name"
                required
            >

        </div>

        <!-- Email -->

        <div class="form-group">

            <label for="email">Email</label>

            <input
                class="form-input"
                type="email"
                id="email"
                name="email"
                placeholder="Nhập địa chỉ email"
                maxlength="150"
                autocomplete="email"
                required
            >

        </div>

        <!-- Mật khẩu -->

        <div class="form-group">

            <label for="password">Mật khẩu</label>

            <div class="password-wrapper">

                <input
                    class="form-input"
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Tối thiểu 8 ký tự"
                    minlength="8"
                    autocomplete="new-password"
                    required
                >

                <button
                    type="button"
                    class="toggle-password"
                    data-target="password"
                    aria-label="Hiện mật khẩu"
                    aria-pressed="false"
                >
                    👁️
                </button>

            </div>

        </div>

        <!-- Xác nhận mật khẩu -->

        <div class="form-group">

            <label for="confirm_password">
                Xác nhận mật khẩu
            </label>

            <div class="password-wrapper">

                <input
                    class="form-input"
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    placeholder="Nhập lại mật khẩu"
                    minlength="8"
                    autocomplete="new-password"
                    required
                >

                <button
                    type="button"
                    class="toggle-password"
                    data-target="confirm_password"
                    aria-label="Hiện mật khẩu xác nhận"
                    aria-pressed="false"
                >
                    👁️
                </button>

            </div>

        </div>

        <button type="submit" class="btn-primary">
            Đăng ký tài khoản
        </button>

    </form>

    <div class="auth-footer">

        Đã có tài khoản?

        <a href="index.php?action=login">
            Đăng nhập ngay
        </a>

    </div>

</div>

<script src="assets/auth.js"></script>

</body>
</html>