USE thinkfast;

-- 1. Bảng Chủ đề lớn (Tiếng Anh, Toán, Lý, Hóa, Văn, Triết, Bằng lái xe...)
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255) DEFAULT NULL
);

-- 2. Bảng Bài nhỏ / Chủ đề con (thuộc 1 chủ đề lớn + cấp học)
CREATE TABLE IF NOT EXISTS lessons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    level_name VARCHAR(50) NOT NULL, -- Cấp 1, Cấp 2, Cấp 3, Đại học, Sát hạch
    title VARCHAR(150) NOT NULL,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

-- 3. Mở rộng bảng quiz_sets để gắn với Chủ đề lớn, Cấp học & Bài nhỏ
ALTER TABLE quiz_sets
    ADD COLUMN category_id INT NULL AFTER id,
    ADD COLUMN lesson_id INT NULL AFTER category_id,
    ADD COLUMN level_name VARCHAR(50) NULL DEFAULT 'Đại học' AFTER lesson_id,
    ADD CONSTRAINT fk_qs_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    ADD CONSTRAINT fk_qs_lesson FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE SET NULL;

-- 4. Mở rộng bảng questions để hỗ trợ HÌNH ẢNH và GIẢI THÍCH
ALTER TABLE questions
    ADD COLUMN image_url VARCHAR(255) NULL AFTER question_text,
    ADD COLUMN explanation TEXT NULL AFTER correct_option;