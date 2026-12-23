<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Đăng nhập - Quiz Website</title>

    <link rel="stylesheet" href="assets/auth.css">
</head>

<body>

<div class="auth-container">

    <div class="logo">🎓</div>

    <h2>Chào mừng trở lại!</h2>

    <p class="subtitle">
        Đăng nhập để tiếp tục hành trình học tập
    </p>

    <?php if (!empty($error)): ?>

        <div class="error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>

    <?php endif; ?>

    <?php if (isset($_GET['registered'])): ?>

        <div class="success">
            Đăng ký thành công! Hãy đăng nhập.
        </div>

    <?php endif; ?>

    <form action="index.php?action=login" method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
        >

        <!-- Email -->

        <div class="form-group">

            <label for="email">Email</label>

            <input
                class="form-input"
                type="email"
                id="email"
                name="email"
                placeholder="Nhập địa chỉ email"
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
                    placeholder="Nhập mật khẩu"
                    autocomplete="current-password"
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

        <button type="submit" class="btn-primary">
            Đăng nhập
        </button>

    </form>

    <div class="auth-footer">

        Chưa có tài khoản?

        <a href="index.php?action=register">
            Đăng ký ngay
        </a>

    </div>

</div>

<script src="assets/auth.js"></script>

</body>
</html>