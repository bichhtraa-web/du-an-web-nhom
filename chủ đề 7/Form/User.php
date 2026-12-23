<?php

require_once __DIR__ . '/../../config/database.php';

class User
{
    private $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    // Tìm tài khoản bằng email
    public function findByEmail($email)
    {
        $sql = "SELECT * FROM users WHERE email = :email";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'email' => $email
        ]);

        return $stmt->fetch();
    }

    // Tạo tài khoản người học mới
    public function create($fullName, $email, $password)
    {
        $sql = "INSERT INTO users
                (full_name, email, password, role, status)
                VALUES
                (:full_name, :email, :password, 'learner', 'active')";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'full_name' => $fullName,
            'email' => $email,
            'password' => $password
        ]);
    }
    // Tìm người dùng theo ID
    public function findById($id)
    {
        $sql = "SELECT id, full_name, role, status
                FROM users
                WHERE id = :id";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'id' => $id
        ]);

        return $stmt->fetch();
    }
}
