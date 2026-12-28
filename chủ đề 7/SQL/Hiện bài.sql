USE thinkfast;

-- 1. Xem tất cả các bảng hiện có trong database
SHOW TABLES;

-- 2. Xem danh sách người dùng
SELECT * FROM users;

-- 3. Xem tất cả bộ câu hỏi và đếm số câu của từng bộ
SELECT qs.id, qs.title, qs.topic, qs.status, COUNT(q.id) AS so_cau
FROM quiz_sets qs
LEFT JOIN questions q ON q.quiz_set_id = qs.id
GROUP BY qs.id, qs.title, qs.topic, qs.status
ORDER BY qs.id DESC;

-- 4. Xem toàn bộ câu hỏi (kèm tên bộ đề)
SELECT q.id, qs.title AS bo_cau_hoi, q.question_text, q.option_a, q.option_b, q.option_c, q.option_d, q.correct_option
FROM questions q
JOIN quiz_sets qs ON qs.id = q.quiz_set_id
ORDER BY q.quiz_set_id, q.id;

-- 5. Xem lịch sử làm bài đã lưu
SELECT a.id, u.full_name, qs.title, a.correct_count, a.total_questions, a.score, a.submitted_at
FROM attempts a
JOIN users u ON u.id = a.user_id
JOIN quiz_sets qs ON qs.id = a.quiz_set_id
ORDER BY a.submitted_at DESC;

-- 6. Xem chi tiết từng đáp án người dùng đã chọn
SELECT * FROM attempt_answers ORDER BY attempt_id DESC, id ASC;