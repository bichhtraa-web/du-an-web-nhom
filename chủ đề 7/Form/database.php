<?php

class Database
{
    public static function connect()
    {
        $host = "127.0.0.1";
        $port = "3307";
        $dbname = "quiz_website";
        $username = "root";
        $password = "";

        try {
            $pdo = new PDO(
                "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
                $username,
                $password
            );

            $pdo->setAttribute(
                PDO::ATTR_ERRMODE,
                PDO::ERRMODE_EXCEPTION
            );

            $pdo->setAttribute(
                PDO::ATTR_DEFAULT_FETCH_MODE,
                PDO::FETCH_ASSOC
            );

            $pdo->setAttribute(
                PDO::ATTR_EMULATE_PREPARES,
                false
            );

            return $pdo;

        } catch (PDOException $e) {
            error_log($e->getMessage());
            exit("Không thể kết nối cơ sở dữ liệu.");
        }
    }
}