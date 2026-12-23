<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Trang chủ - Quiz Website</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #eef5f0;
            margin: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .container {
            background: white;
            padding: 35px;
            width: 420px;
            max-width: 85%;
            border-radius: 12px;
            box-shadow: 0 4px 15px #0002;
            text-align: center;
        }

        h2 {
            color: #16834a;
        }

        .role {
            background: #e5f5eb;
            color: #16834a;
            padding: 12px;
            border-radius: 6px;
            margin: 20px 0;
        }

        button {
            padding: 12px 25px;
            background: #16834a;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }

        button:hover {
            background: #106737;
        }
    </style>

</head>

<body>

<div class="container">

    <h2>
        Xin chào,
        <?= htmlspecialchars($_SESSION['full_name'], ENT_QUOTES, 'UTF-8') ?>!
    </h2>

    <p>🎉 Bạn đã đăng nhập thành công!</p>

    <div class="role">
        Vai trò:
        <strong>
            <?= htmlspecialchars($_SESSION['role'], ENT_QUOTES, 'UTF-8') ?>
        </strong>
    </div>

    <p>Chào mừng đến với Website luyện tập trắc nghiệm!</p>

    <form action="index.php?action=logout" method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
        >

        <button type="submit">
            Đăng xuất
        </button>

    </form>

</div>

</body>
</html>