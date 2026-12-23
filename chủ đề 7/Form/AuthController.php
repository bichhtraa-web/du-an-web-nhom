<?php

require_once __DIR__ . '/../models/User.php';

class AuthController
{
    private $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    // Xử lý đăng ký
    public function register()
    {
        $error = "";

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $fullName = trim($_POST['full_name'] ?? '');
            $email = strtolower(trim($_POST['email'] ?? ''));
            $password = $_POST['password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';

            if (
                $fullName === '' ||
                $email === '' ||
                $password === '' ||
                $confirmPassword === ''
            ) {
                $error = "Vui lòng nhập đầy đủ thông tin.";

            } elseif (
                mb_strlen($fullName) > 100 ||
                strlen($email) > 150
            ) {
                $error = "Họ tên hoặc email quá dài.";

            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = "Email không hợp lệ.";

            } elseif (
                strlen($password) < 8 ||
                strlen($password) > 72
            ) {
                $error = "Mật khẩu phải có từ 8 đến 72 byte.";

            } elseif ($password !== $confirmPassword) {
                $error = "Mật khẩu xác nhận không khớp.";

            } elseif ($this->userModel->findByEmail($email)) {
                $error = "Email đã được sử dụng.";

            } else {

                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                try {
                    $this->userModel->create(
                        $fullName,
                        $email,
                        $hashedPassword
                    );

                    header("Location: index.php?action=login&registered=1");
                    exit;

                } catch (PDOException $e) {
                    error_log($e->getMessage());
                    $error = "Không thể tạo tài khoản. Vui lòng thử lại.";
                }
            }
        }

        require __DIR__ . '/../views/auth/register.php';
    }

    // Xử lý đăng nhập
    public function login()
    {
        $error = "";

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $email = strtolower(trim($_POST['email'] ?? ''));
            $password = $_POST['password'] ?? '';

            if ($email === '' || $password === '') {
                $error = "Vui lòng nhập email và mật khẩu.";

            } else {

                $user = $this->userModel->findByEmail($email);

                if (
                    !$user ||
                    !password_verify($password, $user['password'])
                ) {
                    $error = "Email hoặc mật khẩu không đúng.";

                } elseif ($user['status'] !== 'active') {
                    $error = "Tài khoản đã bị khóa.";

                } else {

                    session_regenerate_id(true);

                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['role'] = $user['role'];

                    header("Location: index.php?action=dashboard");
                    exit;
                }
            }
        }

        require __DIR__ . '/../views/auth/login.php';
    }

    // Trang sau đăng nhập
    public function dashboard()
{
    // Chưa đăng nhập
    if (!isset($_SESSION['user_id'])) {
        header("Location: index.php?action=login");
        exit;
    }

    // Kiểm tra tài khoản trong database
    $user = $this->userModel->findById(
        $_SESSION['user_id']
    );

    // Tài khoản không tồn tại hoặc đã bị khóa
    if (!$user || $user['status'] !== 'active') {

        $_SESSION = [];

        session_destroy();

        header("Location: index.php?action=login");
        exit;
    }

    // Cập nhật thông tin theo database
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['role'] = $user['role'];

    require __DIR__ . '/../views/auth/dashboard.php';
}

    // Xử lý đăng xuất
    public function logout()
    {
        if (
            $_SERVER['REQUEST_METHOD'] !== 'POST' ||
            !hash_equals(
                $_SESSION['csrf_token'] ?? '',
                $_POST['csrf_token'] ?? ''
            )
        ) {
            http_response_code(403);
            exit("Yêu cầu không hợp lệ.");
        }

        $_SESSION = [];

        session_destroy();

        header("Location: index.php?action=login");
        exit;
    }
}