CREATE DATABASE IF NOT EXISTS quiz_website CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE quiz_website;
CREATE TABLE IF NOT EXISTS users (
 id INT AUTO_INCREMENT PRIMARY KEY,
 full_name VARCHAR(100) NOT NULL,
 email VARCHAR(150) NOT NULL UNIQUE,
 password VARCHAR(255) NOT NULL,
 role ENUM('learner','author','admin') NOT NULL DEFAULT 'learner',
 status ENUM('active','locked') NOT NULL DEFAULT 'active',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
