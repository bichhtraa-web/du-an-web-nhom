USE thinkfast;

-- Thêm các Chủ đề lớn
INSERT IGNORE INTO categories (name, slug, description) VALUES
('Tiếng Anh', 'tieng-anh', 'Ngữ pháp, Từ vựng, Giao tiếp'),
('Bằng lái xe', 'bang-lai-xe', 'Luật giao thông, Biển báo, Sa hình (A1, B1, B2)'),
('Triết học Mác - Lênin', 'triet-hoc', 'Nguyên lý, Quy luật, Phạm trù cơ bản'),
('Ngữ văn', 'ngu-van', 'Đọc hiểu, Tác phẩm, Tiếng Việt từ Cấp 1 đến Cấp 3'),
('Toán học', 'toan-hoc', 'Số học, Đại số, Hình học, Giải tích'),
('Vật lý', 'vat-ly', 'Cơ học, Điện học, Quang học, Vật lý đại cương'),
('Hóa học', 'hoa-hoc', 'Hóa vô cơ, Hóa hữu cơ, Phương trình phản ứng'),
('Công nghệ thông tin', 'cntt', 'PHP, SQL, Cấu trúc dữ liệu & Giải thuật');

-- Lấy ID chủ đề lớn
SET @cat_en    = (SELECT id FROM categories WHERE slug = 'tieng-anh');
SET @cat_drive = (SELECT id FROM categories WHERE slug = 'bang-lai-xe');
SET @cat_phil  = (SELECT id FROM categories WHERE slug = 'triet-hoc');
SET @cat_lit   = (SELECT id FROM categories WHERE slug = 'ngu-van');
SET @cat_math  = (SELECT id FROM categories WHERE slug = 'toan-hoc');
SET @cat_phys  = (SELECT id FROM categories WHERE slug = 'vat-ly');
SET @cat_chem  = (SELECT id FROM categories WHERE slug = 'hoa-hoc');
SET @cat_it    = (SELECT id FROM categories WHERE slug = 'cntt');

-- Gắn các bộ đề cũ (CNTT & Tiếng Anh) vào đúng Chủ đề lớn
UPDATE quiz_sets SET category_id = @cat_it, level_name = 'Đại học'
WHERE topic IN ('Lập trình Web (PHP & MySQL)', 'Cấu trúc dữ liệu & Giải thuật', 'Cơ sở dữ liệu (SQL)');

UPDATE quiz_sets SET category_id = @cat_en, level_name = 'Cấp 3'
WHERE topic LIKE 'Tiếng Anh%';

-- Tạo các Bài nhỏ (lessons)
INSERT INTO lessons (category_id, level_name, title) VALUES
(@cat_en,    'Cấp 3',     'Ngữ pháp tiếng Anh'),
(@cat_en,    'Cấp 3',     'Từ vựng tiếng Anh'),
(@cat_en,    'Cấp 3',     'Tiếng Anh giao tiếp'),
(@cat_drive, 'Sát hạch',  'Biển báo giao thông đường bộ'),
(@cat_drive, 'Sát hạch',  'Luật & Quy tắc nhường đường'),
(@cat_phil,  'Đại học',   'Chủ nghĩa duy vật biện chứng'),
(@cat_lit,   'Cấp 1',     'Từ loại & Chính tả'),
(@cat_lit,   'Cấp 2',     'Truyện dân gian & Trung đại'),
(@cat_lit,   'Cấp 3',     'Văn học hiện đại Việt Nam'),
(@cat_math,  'Cấp 1',     'Phép tính & Phân số'),
(@cat_math,  'Cấp 2',     'Phương trình & Hằng đẳng thức'),
(@cat_math,  'Cấp 3',     'Đạo hàm & Tích phân'),
(@cat_math,  'Đại học',   'Ma trận & Đại số tuyến tính'),
(@cat_phys,  'Cấp 2',     'Định luật Ôm & Cơ học cơ bản'),
(@cat_phys,  'Cấp 3',     'Dao động điều hòa & Sóng cơ'),
(@cat_chem,  'Cấp 2',     'Oxit - Axit - Bazơ - Muối'),
(@cat_chem,  'Cấp 3',     'Este - Lipit & Hóa hữu cơ');

-- Bộ đề mẫu: BẰNG LÁI XE (có trường image_url để gắn ảnh biển báo)
INSERT INTO quiz_sets (category_id, lesson_id, level_name, title, topic, status, author_id)
VALUES (@cat_drive, (SELECT id FROM lessons WHERE title='Biển báo giao thông đường bộ' LIMIT 1),
        'Sát hạch', 'Đề test Biển báo giao thông (A1/B2)', 'Bằng lái xe - Biển báo', 'published', 1);
SET @qs_drive = LAST_INSERT_ID();

INSERT INTO questions (quiz_set_id, question_text, image_url, option_a, option_b, option_c, option_d, correct_option, explanation) VALUES
(@qs_drive, 'Biển báo trong hình dưới đây có ý nghĩa gì?', 'uploads/questions/bien_cam_re_trai.png',
 'Cấm rẽ trái', 'Cấm quay đầu xe', 'Chỉ được rẽ trái', 'Cấm đi ngược chiều', 'A', 'Biển tròn viền đỏ gạch chéo hình mũi tên rẽ trái là biển cấm rẽ trái.'),
(@qs_drive, 'Khi gặp đèn vàng nhấp nháy, người điều khiển phương tiện phải xử lý thế nào?', NULL,
 'Dừng lại ngay lập tức', 'Tăng tốc đi qua nhanh', 'Đi chậm, chú ý quan sát và nhường đường cho người đi bộ', 'Quay đầu xe', 'C', 'Đèn vàng nhấp nháy báo hiệu được đi nhưng phải giảm tốc độ và chú ý quan sát.');

-- Bộ đề mẫu: TOÁN CẤP 3 (có công thức LaTeX)
INSERT INTO quiz_sets (category_id, lesson_id, level_name, title, topic, status, author_id)
VALUES (@cat_math, (SELECT id FROM lessons WHERE title='Đạo hàm & Tích phân' LIMIT 1),
        'Cấp 3', 'Đề kiểm tra Đạo hàm & Tích phân', 'Toán học - Cấp 3', 'published', 1);
SET @qs_math = LAST_INSERT_ID();

INSERT INTO questions (quiz_set_id, question_text, image_url, option_a, option_b, option_c, option_d, correct_option, explanation) VALUES
(@qs_math, 'Đạo hàm của hàm số $y = x^3 - 3x^2 + 2$ là:', NULL,
 '$y'' = 3x^2 - 6x$', '$y'' = 3x^2 - 3x$', '$y'' = x^2 - 6x$', '$y'' = 3x^2 + 6x$', 'A', 'Áp dụng công thức $(x^n)'' = n x^{n-1}$.'),
(@qs_math, 'Tính tích phân $I = \\int_0^1 2x\\,dx$:', NULL,
 '$I = 0$', '$I = 1$', '$I = 2$', '$I = 4$', 'B', 'Nguyên hàm của $2x$ là $x^2$. Thế cận: $1^2 - 0^2 = 1$.');

-- Bộ đề mẫu: VẬT LÝ CẤP 3 (có công thức LaTeX)
INSERT INTO quiz_sets (category_id, lesson_id, level_name, title, topic, status, author_id)
VALUES (@cat_phys, (SELECT id FROM lessons WHERE title='Dao động điều hòa & Sóng cơ' LIMIT 1),
        'Cấp 3', 'Đề kiểm tra Dao động điều hòa', 'Vật lý - Cấp 3', 'published', 1);
SET @qs_phys = LAST_INSERT_ID();

INSERT INTO questions (quiz_set_id, question_text, image_url, option_a, option_b, option_c, option_d, correct_option, explanation) VALUES
(@qs_phys, 'Chu kỳ dao động điều hòa của con lắc đơn chiều dài $l$ tại nơi có gia tốc trọng trường $g$ là:', NULL,
 '$T = 2\\pi\\sqrt{\\frac{g}{l}}$', '$T = 2\\pi\\sqrt{\\frac{l}{g}}$', '$T = \\frac{1}{2\\pi}\\sqrt{\\frac{l}{g}}$', '$T = \\pi\\sqrt{\\frac{l}{g}}$', 'B', 'Công thức chuẩn của con lắc đơn: $T = 2\\pi\\sqrt{l/g}$.');

-- Bộ đề mẫu: HÓA HỌC CẤP 2 (có công thức LaTeX / chỉ số dưới)
INSERT INTO quiz_sets (category_id, lesson_id, level_name, title, topic, status, author_id)
VALUES (@cat_chem, (SELECT id FROM lessons WHERE title='Oxit - Axit - Bazơ - Muối' LIMIT 1),
        'Cấp 2', 'Đề kiểm tra Phản ứng axit - bazơ', 'Hóa học - Cấp 2', 'published', 1);
SET @qs_chem = LAST_INSERT_ID();

INSERT INTO questions (quiz_set_id, question_text, image_url, option_a, option_b, option_c, option_d, correct_option, explanation) VALUES
(@qs_chem, 'Sản phẩm của phản ứng $2\\text{NaOH} + \\text{H}_2\\text{SO}_4 \\rightarrow ?$ là:', NULL,
 '$\\text{NaSO}_4 + \\text{H}_2\\text{O}$', '$\\text{Na}_2\\text{SO}_4 + 2\\text{H}_2\\text{O}$', '$\\text{Na}_2\\text{SO}_3 + \\text{H}_2$', '$\\text{NaHSO}_4 + \\text{H}_2$', 'B', 'Phản ứng trung hòa tạo muối natri sunfat và nước.');

-- Bộ đề mẫu: TRIẾT HỌC ĐẠI HỌC
INSERT INTO quiz_sets (category_id, lesson_id, level_name, title, topic, status, author_id)
VALUES (@cat_phil, (SELECT id FROM lessons WHERE title='Chủ nghĩa duy vật biện chứng' LIMIT 1),
        'Đại học', 'Ôn tập Triết học Mác - Lênin (Chương 2)', 'Triết học - Đại học', 'published', 1);
SET @qs_phil = LAST_INSERT_ID();

INSERT INTO questions (quiz_set_id, question_text, image_url, option_a, option_b, option_c, option_d, correct_option, explanation) VALUES
(@qs_phil, 'Theo phép biện chứng duy vật, quy luật nào chỉ ra NGUỒN GỐC và ĐỘNG LỰC của sự vận động, phát triển?', NULL,
 'Quy luật lượng - chất', 'Quy luật thống nhất và đấu tranh của các mặt đối lập', 'Quy luật phủ định của phủ định', 'Quy luật cung - cầu', 'B', 'Quy luật mâu thuẫn là hạt nhân của phép biện chứng, chỉ ra nguồn gốc và động lực phát triển.');