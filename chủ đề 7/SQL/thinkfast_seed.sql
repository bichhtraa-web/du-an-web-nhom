USE thinkfast;

-- 1. Tài khoản mẫu
INSERT IGNORE INTO users (full_name, email, password_hash, role)
VALUES ('Nguyen Van A', 'learner@example.com', 'placeholder_hash', 'learner');

SET @demo_user_id = (SELECT id FROM users WHERE email = 'learner@example.com' LIMIT 1);

-- 2. Chủ đề lớn
INSERT IGNORE INTO categories (name, slug, description) VALUES
('Tiếng Anh', 'tieng-anh', 'Ngữ pháp, Từ vựng, Giao tiếp'),
('Bằng lái xe', 'bang-lai-xe', 'Luật giao thông, Biển báo, Sa hình (A1, B1, B2)'),
('Triết học Mác - Lênin', 'triet-hoc', 'Nguyên lý, Quy luật, Phạm trù cơ bản'),
('Ngữ văn', 'ngu-van', 'Đọc hiểu, Tác phẩm, Tiếng Việt từ Cấp 1 đến Cấp 3'),
('Toán học', 'toan-hoc', 'Số học, Đại số, Hình học, Giải tích'),
('Vật lý', 'vat-ly', 'Cơ học, Điện học, Quang học, Vật lý đại cương'),
('Hóa học', 'hoa-hoc', 'Hóa vô cơ, Hóa hữu cơ, Phương trình phản ứng'),
('Công nghệ thông tin', 'cntt', 'PHP, SQL, Cấu trúc dữ liệu & Giải thuật');

SET @cat_en    = (SELECT id FROM categories WHERE slug = 'tieng-anh' LIMIT 1);
SET @cat_drive = (SELECT id FROM categories WHERE slug = 'bang-lai-xe' LIMIT 1);
SET @cat_phil  = (SELECT id FROM categories WHERE slug = 'triet-hoc' LIMIT 1);
SET @cat_math  = (SELECT id FROM categories WHERE slug = 'toan-hoc' LIMIT 1);
SET @cat_phys  = (SELECT id FROM categories WHERE slug = 'vat-ly' LIMIT 1);
SET @cat_chem  = (SELECT id FROM categories WHERE slug = 'hoa-hoc' LIMIT 1);
SET @cat_it    = (SELECT id FROM categories WHERE slug = 'cntt' LIMIT 1);

-- 3. Bài nhỏ / chủ đề con
INSERT INTO lessons (category_id, level_name, title)
SELECT * FROM (
    SELECT @cat_en AS category_id, 'Cấp 3' AS level_name, 'Ngữ pháp tiếng Anh' AS title
    UNION ALL SELECT @cat_en,    'Cấp 3',     'Từ vựng tiếng Anh'
    UNION ALL SELECT @cat_en,    'Cấp 3',     'Tiếng Anh giao tiếp'
    UNION ALL SELECT @cat_drive, 'Sát hạch',  'Biển báo giao thông đường bộ'
    UNION ALL SELECT @cat_drive, 'Sát hạch',  'Luật & Quy tắc nhường đường'
    UNION ALL SELECT @cat_phil,  'Đại học',   'Chủ nghĩa duy vật biện chứng'
    UNION ALL SELECT @cat_math,  'Cấp 3',     'Đạo hàm & Tích phân'
    UNION ALL SELECT @cat_phys,  'Cấp 3',     'Dao động điều hòa & Sóng cơ'
    UNION ALL SELECT @cat_chem,  'Cấp 2',     'Oxit - Axit - Bazơ - Muối'
) AS tmp
WHERE NOT EXISTS (
    SELECT 1 FROM lessons l WHERE l.category_id = tmp.category_id AND l.title = tmp.title
);

-- 4. 4 bộ đề cơ bản (CNTT)
INSERT INTO quiz_sets (title, topic, category_id, level_name, status, author_id)
SELECT 'Ôn tập PHP cơ bản', 'Lập trình Web (PHP & MySQL)', @cat_it, 'Đại học', 'published', @demo_user_id
WHERE NOT EXISTS (SELECT 1 FROM quiz_sets WHERE title = 'Ôn tập PHP cơ bản');

INSERT INTO quiz_sets (title, topic, category_id, level_name, status, author_id)
SELECT 'SQL Join & Subquery', 'Cơ sở dữ liệu (SQL)', @cat_it, 'Đại học', 'published', @demo_user_id
WHERE NOT EXISTS (SELECT 1 FROM quiz_sets WHERE title = 'SQL Join & Subquery');

INSERT INTO quiz_sets (title, topic, category_id, level_name, status, author_id)
SELECT 'Cây nhị phân & Graph', 'Cấu trúc dữ liệu & Giải thuật', @cat_it, 'Đại học', 'published', @demo_user_id
WHERE NOT EXISTS (SELECT 1 FROM quiz_sets WHERE title = 'Cây nhị phân & Graph');

INSERT INTO quiz_sets (title, topic, category_id, level_name, status, author_id)
SELECT 'Form & Validation', 'Lập trình Web (PHP & MySQL)', @cat_it, 'Đại học', 'published', @demo_user_id
WHERE NOT EXISTS (SELECT 1 FROM quiz_sets WHERE title = 'Form & Validation');

SET @qs_php  = (SELECT id FROM quiz_sets WHERE title = 'Ôn tập PHP cơ bản' LIMIT 1);
SET @qs_sql  = (SELECT id FROM quiz_sets WHERE title = 'SQL Join & Subquery' LIMIT 1);
SET @qs_tree = (SELECT id FROM quiz_sets WHERE title = 'Cây nhị phân & Graph' LIMIT 1);
SET @qs_form = (SELECT id FROM quiz_sets WHERE title = 'Form & Validation' LIMIT 1);

INSERT INTO questions (quiz_set_id, question_text, option_a, option_b, option_c, option_d, correct_option)
SELECT * FROM (
    SELECT @qs_php AS quiz_set_id, 'Câu 1: Hàm escape XSS trong PHP?' AS question_text, 'trim()' AS option_a, 'htmlspecialchars()' AS option_b, 'md5()' AS option_c, 'date()' AS option_d, 'B' AS correct_option
    UNION ALL SELECT @qs_php,  'Câu 2: Mỗi câu hỏi chuẩn có mấy phương án?', '2', '3', '4', '5', 'C'
    UNION ALL SELECT @qs_sql,  'Câu 1: Lệnh SQL nào dùng để lấy dữ liệu từ hai bảng có điều kiện khớp nhau?', 'MERGE', 'JOIN', 'UNION', 'GROUP', 'B'
    UNION ALL SELECT @qs_tree, 'Câu 1: Duyệt cây theo thứ tự gốc - trái - phải gọi là gì?', 'Pre-order', 'In-order', 'Post-order', 'BFS', 'A'
    UNION ALL SELECT @qs_form, 'Câu 1: Phương thức HTTP nào thường dùng khi gửi dữ liệu form có chứa mật khẩu?', 'GET', 'POST', 'HEAD', 'OPTIONS', 'B'
) AS tmp
WHERE NOT EXISTS (
    SELECT 1 FROM questions q WHERE q.quiz_set_id = tmp.quiz_set_id AND q.question_text = tmp.question_text
);

-- 5. BỘ 1: NGỮ PHÁP TIẾNG ANH TỔNG HỢP (35 CÂU)
INSERT INTO quiz_sets (title, topic, category_id, level_name, status, author_id)
SELECT 'Ngữ pháp tiếng Anh tổng hợp (35 câu)', 'Tiếng Anh - Ngữ pháp', @cat_en, 'Cấp 3', 'published', @demo_user_id
WHERE NOT EXISTS (SELECT 1 FROM quiz_sets WHERE title = 'Ngữ pháp tiếng Anh tổng hợp (35 câu)');

SET @grammar_set = (SELECT id FROM quiz_sets WHERE title = 'Ngữ pháp tiếng Anh tổng hợp (35 câu)' LIMIT 1);

INSERT INTO questions (quiz_set_id, question_text, option_a, option_b, option_c, option_d, correct_option)
SELECT * FROM (
    SELECT @grammar_set AS quiz_set_id, 'Câu 1: My brother _____ football with his friends every Sunday.' AS question_text, 'play' AS option_a, 'plays' AS option_b, 'playing' AS option_c, 'played' AS option_d, 'B' AS correct_option
    UNION ALL SELECT @grammar_set, 'Câu 2: Look! The bus _____. Let''s hurry up.', 'comes', 'came', 'is coming', 'has come', 'C'
    UNION ALL SELECT @grammar_set, 'Câu 3: We _____ to Da Nang twice since 2023.', 'have been', 'were', 'are going', 'go', 'A'
    UNION ALL SELECT @grammar_set, 'Câu 4: While I _____ dinner, the phone rang.', 'cooked', 'am cooking', 'was cooking', 'have cooked', 'C'
    UNION ALL SELECT @grammar_set, 'Câu 5: She _____ her homework before she went to bed.', 'finishes', 'had finished', 'has finished', 'is finishing', 'B'
    UNION ALL SELECT @grammar_set, 'Câu 6: By next year, they _____ this bridge.', 'build', 'built', 'will have built', 'are building', 'C'
    UNION ALL SELECT @grammar_set, 'Câu 7: If it rains tomorrow, we _____ at home.', 'stay', 'will stay', 'stayed', 'would stay', 'B'
    UNION ALL SELECT @grammar_set, 'Câu 8: If I _____ you, I would accept that job offer.', 'am', 'was', 'were', 'had been', 'C'
    UNION ALL SELECT @grammar_set, 'Câu 9: If he had studied harder, he _____ the exam.', 'would pass', 'will pass', 'passed', 'would have passed', 'D'
    UNION ALL SELECT @grammar_set, 'Câu 10: This novel _____ by a famous Vietnamese author.', 'wrote', 'was written', 'is writing', 'has wrote', 'B'
    UNION ALL SELECT @grammar_set, 'Câu 11: English _____ all over the world.', 'speaks', 'spoke', 'is spoken', 'speaking', 'C'
    UNION ALL SELECT @grammar_set, 'Câu 12: My bike is _____ than yours.', 'fast', 'faster', 'more fast', 'fastest', 'B'
    UNION ALL SELECT @grammar_set, 'Câu 13: That is the _____ movie I have ever watched.', 'good', 'better', 'best', 'most good', 'C'
    UNION ALL SELECT @grammar_set, 'Câu 14: The new phone is not as _____ as the old one.', 'cheap', 'cheaper', 'cheapest', 'more cheap', 'A'
    UNION ALL SELECT @grammar_set, 'Câu 15: The woman _____ lives next door is a doctor.', 'which', 'who', 'whose', 'whom', 'B'
    UNION ALL SELECT @grammar_set, 'Câu 16: The book _____ you lent me yesterday was very interesting.', 'who', 'whose', 'where', 'which', 'D'
    UNION ALL SELECT @grammar_set, 'Câu 17: That''s the boy _____ bicycle was stolen.', 'who', 'which', 'whose', 'where', 'C'
    UNION ALL SELECT @grammar_set, 'Câu 18: You _____ wear a helmet when riding a motorbike in Vietnam.', 'must', 'might', 'may', 'can''t', 'A'
    UNION ALL SELECT @grammar_set, 'Câu 19: She speaks softly, _____?', 'does she', 'doesn''t she', 'isn''t she', 'did she', 'B'
    UNION ALL SELECT @grammar_set, 'Câu 20: Let''s go to the cinema tonight, _____?', 'will we', 'do we', 'shall we', 'aren''t we', 'C'
    UNION ALL SELECT @grammar_set, 'Câu 21: He enjoys _____ music in his free time.', 'listen to', 'listening to', 'to listen to', 'listened to', 'B'
    UNION ALL SELECT @grammar_set, 'Câu 22: I decided _____ a new course in web programming.', 'take', 'taking', 'to take', 'taken', 'C'
    UNION ALL SELECT @grammar_set, 'Câu 23: They promised _____ late for the meeting.', 'not to be', 'to not be', 'not being', 'don''t be', 'A'
    UNION ALL SELECT @grammar_set, 'Câu 24: She is interested _____ learning graphic design.', 'on', 'at', 'in', 'about', 'C'
    UNION ALL SELECT @grammar_set, 'Câu 25: The train arrives _____ 7:30 a.m. sharp.', 'in', 'on', 'at', 'by', 'C'
    UNION ALL SELECT @grammar_set, 'Câu 26: My birthday is _____ October 15th.', 'at', 'in', 'on', 'from', 'C'
    UNION ALL SELECT @grammar_set, 'Câu 27: There isn''t _____ milk left in the fridge.', 'many', 'much', 'a few', 'few', 'B'
    UNION ALL SELECT @grammar_set, 'Câu 28: How _____ students are there in your class?', 'much', 'little', 'many', 'a little', 'C'
    UNION ALL SELECT @grammar_set, 'Câu 29: _____ it was raining heavily, they still played the match.', 'Because', 'Although', 'Despite', 'However', 'B'
    UNION ALL SELECT @grammar_set, 'Câu 30: _____ the heavy traffic, we arrived on time.', 'Although', 'Because', 'In spite of', 'So', 'C'
    UNION ALL SELECT @grammar_set, 'Câu 31: He asked me where _____ the previous day.', 'did I go', 'I had gone', 'I go', 'have I gone', 'B'
    UNION ALL SELECT @grammar_set, 'Câu 32: She said that she _____ very tired.', 'is', 'was', 'has been', 'will be', 'B'
    UNION ALL SELECT @grammar_set, 'Câu 33: Neither my parents nor my brother _____ at home now.', 'is', 'are', 'were', 'be', 'A'
    UNION ALL SELECT @grammar_set, 'Câu 34: I used to _____ early when I was in high school.', 'waking up', 'wake up', 'woke up', 'woken up', 'B'
    UNION ALL SELECT @grammar_set, 'Câu 35: Would you rather _____ tea or coffee?', 'drink', 'to drink', 'drinking', 'drank', 'A'
) AS tmp
WHERE NOT EXISTS (
    SELECT 1 FROM questions q WHERE q.quiz_set_id = tmp.quiz_set_id AND q.question_text = tmp.question_text
);

-- 6. BỘ 2: TỪ VỰNG TIẾNG ANH TỔNG HỢP (35 CÂU)
INSERT INTO quiz_sets (title, topic, category_id, level_name, status, author_id)
SELECT 'Từ vựng tiếng Anh tổng hợp (35 câu)', 'Tiếng Anh - Từ vựng', @cat_en, 'Cấp 3', 'published', @demo_user_id
WHERE NOT EXISTS (SELECT 1 FROM quiz_sets WHERE title = 'Từ vựng tiếng Anh tổng hợp (35 câu)');

SET @vocab_set = (SELECT id FROM quiz_sets WHERE title = 'Từ vựng tiếng Anh tổng hợp (35 câu)' LIMIT 1);

INSERT INTO questions (quiz_set_id, question_text, option_a, option_b, option_c, option_d, correct_option)
SELECT * FROM (
    SELECT @vocab_set AS quiz_set_id, 'Câu 1: Which word is a synonym of "begin"?' AS question_text, 'Finish' AS option_a, 'Start' AS option_b, 'Close' AS option_c, 'Stop' AS option_d, 'B' AS correct_option
    UNION ALL SELECT @vocab_set, 'Câu 2: What is the opposite of "expensive"?', 'Cheap', 'Rich', 'Heavy', 'Large', 'A'
    UNION ALL SELECT @vocab_set, 'Câu 3: A person who designs buildings is an _____.', 'engineer', 'architect', 'accountant', 'electrician', 'B'
    UNION ALL SELECT @vocab_set, 'Câu 4: If you are very hungry, you are _____.', 'exhausted', 'freezing', 'starving', 'tiny', 'C'
    UNION ALL SELECT @vocab_set, 'Câu 5: We should _____ plastic bags to protect the environment.', 'increase', 'reduce', 'produce', 'throw', 'B'
    UNION ALL SELECT @vocab_set, 'Câu 6: Which word means "easy to understand"?', 'Complicated', 'Clear', 'Rare', 'Strict', 'B'
    UNION ALL SELECT @vocab_set, 'Câu 7: A "deadline" is the _____ time to finish something.', 'earliest', 'shortest', 'latest', 'happiest', 'C'
    UNION ALL SELECT @vocab_set, 'Câu 8: Which word is the opposite of "polite"?', 'Rude', 'Calm', 'Proud', 'Shy', 'A'
    UNION ALL SELECT @vocab_set, 'Câu 9: Please _____ sure that all windows are locked before leaving.', 'do', 'take', 'make', 'give', 'C'
    UNION ALL SELECT @vocab_set, 'Câu 10: He had to _____ a decision about which university to attend.', 'make', 'do', 'get', 'have', 'A'
    UNION ALL SELECT @vocab_set, 'Câu 11: It is important to _____ regular exercise to stay healthy.', 'make', 'do', 'play', 'build', 'B'
    UNION ALL SELECT @vocab_set, 'Câu 12: Which word describes someone who always tells the truth?', 'Dishonest', 'Honest', 'Lazy', 'Jealous', 'B'
    UNION ALL SELECT @vocab_set, 'Câu 13: The flight was _____ for two hours due to bad weather.', 'delayed', 'borrowed', 'repaired', 'invited', 'A'
    UNION ALL SELECT @vocab_set, 'Câu 14: A place where you can borrow books is a _____.', 'bakery', 'pharmacy', 'library', 'stadium', 'C'
    UNION ALL SELECT @vocab_set, 'Câu 15: What is a synonym of "purchase"?', 'Sell', 'Buy', 'Rent', 'Lend', 'B'
    UNION ALL SELECT @vocab_set, 'Câu 16: The opposite of "ancient" is _____.', 'old', 'historic', 'modern', 'broken', 'C'
    UNION ALL SELECT @vocab_set, 'Câu 17: If something is "fragile", it can _____ easily.', 'break', 'grow', 'float', 'melt', 'A'
    UNION ALL SELECT @vocab_set, 'Câu 18: She has a lot of _____ in teaching young children.', 'experiment', 'experience', 'explanation', 'expression', 'B'
    UNION ALL SELECT @vocab_set, 'Câu 19: The doctor gave me a _____ for some medicine.', 'receipt', 'recipe', 'prescription', 'report', 'C'
    UNION ALL SELECT @vocab_set, 'Câu 20: Which word means "to fix something that is broken"?', 'Destroy', 'Repair', 'Ignore', 'Hide', 'B'
    UNION ALL SELECT @vocab_set, 'Câu 21: "Exhausted" means extremely _____.', 'tired', 'happy', 'angry', 'noisy', 'A'
    UNION ALL SELECT @vocab_set, 'Câu 22: What do you call a list of dishes in a restaurant?', 'Bill', 'Menu', 'Ticket', 'Map', 'B'
    UNION ALL SELECT @vocab_set, 'Câu 23: The opposite of "accept" is _____.', 'agree', 'offer', 'refuse', 'receive', 'C'
    UNION ALL SELECT @vocab_set, 'Câu 24: A "colleague" is someone you _____ with.', 'live', 'travel', 'work', 'study', 'C'
    UNION ALL SELECT @vocab_set, 'Câu 25: I need to _____ an appointment with the dentist.', 'do', 'make', 'put', 'run', 'B'
    UNION ALL SELECT @vocab_set, 'Câu 26: Which word is closest in meaning to "annual"?', 'Daily', 'Weekly', 'Monthly', 'Yearly', 'D'
    UNION ALL SELECT @vocab_set, 'Câu 27: The company plans to _____ 50 new employees this year.', 'hire', 'fire', 'quit', 'retire', 'A'
    UNION ALL SELECT @vocab_set, 'Câu 28: Please keep the _____ in case you want to return the shirt.', 'recipe', 'receipt', 'review', 'reward', 'B'
    UNION ALL SELECT @vocab_set, 'Câu 29: Which word means "very big"?', 'Tiny', 'Narrow', 'Huge', 'Shallow', 'C'
    UNION ALL SELECT @vocab_set, 'Câu 30: Her hard work led to great _____.', 'succeed', 'successful', 'success', 'successfully', 'C'
    UNION ALL SELECT @vocab_set, 'Câu 31: We had a _____ view of the mountains from our hotel room.', 'spectacular', 'terrible', 'crowded', 'silent', 'A'
    UNION ALL SELECT @vocab_set, 'Câu 32: Don''t forget to _____ the lights when you leave the room.', 'turn on', 'turn off', 'put on', 'take off', 'B'
    UNION ALL SELECT @vocab_set, 'Câu 33: He _____ up a new hobby during the summer holiday.', 'took', 'gave', 'made', 'kept', 'A'
    UNION ALL SELECT @vocab_set, 'Câu 34: You should _____ advantage of this great opportunity.', 'make', 'take', 'do', 'get', 'B'
    UNION ALL SELECT @vocab_set, 'Câu 35: Which word is the opposite of "dangerous"?', 'Safe', 'Wild', 'Loud', 'Sharp', 'A'
) AS tmp
WHERE NOT EXISTS (
    SELECT 1 FROM questions q WHERE q.quiz_set_id = tmp.quiz_set_id AND q.question_text = tmp.question_text
);

-- 7. BỘ 3: TIẾNG ANH GIAO TIẾP TỔNG HỢP (30 CÂU)
INSERT INTO quiz_sets (title, topic, category_id, level_name, status, author_id)
SELECT 'Tiếng Anh giao tiếp tổng hợp (30 câu)', 'Tiếng Anh - Giao tiếp', @cat_en, 'Cấp 3', 'published', @demo_user_id
WHERE NOT EXISTS (SELECT 1 FROM quiz_sets WHERE title = 'Tiếng Anh giao tiếp tổng hợp (30 câu)');

SET @comm_set = (SELECT id FROM quiz_sets WHERE title = 'Tiếng Anh giao tiếp tổng hợp (30 câu)' LIMIT 1);

INSERT INTO questions (quiz_set_id, question_text, option_a, option_b, option_c, option_d, correct_option)
SELECT * FROM (
    SELECT @comm_set AS quiz_set_id, 'Câu 1: "Nice to meet you!" — "_____"', 'Nice to meet you, too.', 'Yes, I am.', 'Good night.', 'See you yesterday.', 'A'
    UNION ALL SELECT @comm_set, 'Câu 2: "How are you doing?" — "_____"', 'I''m a student.', 'Pretty good, thanks!', 'I''m doing homework.', 'At 8 o''clock.', 'B'
    UNION ALL SELECT @comm_set, 'Câu 3: "I''m sorry I''m late." — "_____"', 'You''re welcome.', 'That''s all right. Come in.', 'Congratulations!', 'Good idea.', 'B'
    UNION ALL SELECT @comm_set, 'Câu 4: "Could you pass me the salt, please?" — "_____"', 'Here you are.', 'Never mind.', 'Yes, I could.', 'No, thank you.', 'A'
    UNION ALL SELECT @comm_set, 'Câu 5: "I just passed my driving test!" — "_____"', 'I''m sorry to hear that.', 'Congratulations!', 'What a pity!', 'Don''t worry.', 'B'
    UNION ALL SELECT @comm_set, 'Câu 6: "What time does the library close?" — "_____"', 'At 9 p.m.', 'It''s near the park.', 'Yes, it does.', 'Twice a week.', 'A'
    UNION ALL SELECT @comm_set, 'Câu 7: "May I borrow your pen for a second?" — "_____"', 'Sure, go ahead.', 'I''m fine.', 'Not too bad.', 'My pleasure.', 'A'
    UNION ALL SELECT @comm_set, 'Câu 8: "Do you want to come to my birthday party?" — "_____"', 'I''d love to!', 'Yes, I do.', 'Good luck!', 'That''s right.', 'A'
    UNION ALL SELECT @comm_set, 'Câu 9: "What do you do for a living?" — "_____"', 'I live in Hanoi.', 'I''m a software developer.', 'I''m 22 years old.', 'I like swimming.', 'B'
    UNION ALL SELECT @comm_set, 'Câu 10: "I have a terrible headache." — "_____"', 'Good for you!', 'You should get some rest.', 'That sounds fun.', 'You''re welcome.', 'B'
    UNION ALL SELECT @comm_set, 'Câu 11: "How long does it take to get to the airport?" — "_____"', 'About 30 minutes.', 'It''s 50 dollars.', 'By taxi.', 'Every morning.', 'A'
    UNION ALL SELECT @comm_set, 'Câu 12: "Would you like something to drink?" — "_____"', 'Yes, a glass of water, please.', 'No, I don''t like water.', 'I''m thirsty yesterday.', 'Yes, I would.', 'A'
    UNION ALL SELECT @comm_set, 'Câu 13: "Excuse me, where is the nearest bank?" — "_____"', 'Go straight and turn left.', 'It''s very expensive.', 'I have some money.', 'At 5 o''clock.', 'A'
    UNION ALL SELECT @comm_set, 'Câu 14: "I''m really nervous about the job interview." — "_____"', 'Take it easy. You''ll do great!', 'What a shame!', 'I don''t know.', 'You''re welcome.', 'A'
    UNION ALL SELECT @comm_set, 'Câu 15: "Let''s take a short break." — "_____"', 'Good idea!', 'See you last week.', 'No, I''m not.', 'Excuse me.', 'A'
    UNION ALL SELECT @comm_set, 'Câu 16: "How much is this T-shirt?" — "_____"', 'It''s medium size.', 'It''s 200,000 VND.', 'It''s blue.', 'Yes, it is.', 'B'
    UNION ALL SELECT @comm_set, 'Câu 17: "Can I pay by credit card?" — "_____"', 'Of course, right over here.', 'Yes, it''s very nice.', 'No, I didn''t.', 'I''m sorry for that.', 'A'
    UNION ALL SELECT @comm_set, 'Câu 18: "I''m afraid I can''t make it to dinner tonight." — "_____"', 'No worries, maybe next time!', 'Congratulations!', 'Good morning!', 'Help yourself.', 'A'
    UNION ALL SELECT @comm_set, 'Câu 19: "Help yourself to some fruit." — "_____"', 'Thanks, it looks delicious.', 'Sorry, I''m late.', 'I agree with you.', 'Not at all.', 'A'
    UNION ALL SELECT @comm_set, 'Câu 20: "What''s the weather like today?" — "_____"', 'I like summer.', 'It''s sunny and warm.', 'It''s Monday.', 'Yes, it is.', 'B'
    UNION ALL SELECT @comm_set, 'Câu 21: "Thank you for inviting me." — "_____"', 'I''m glad you could come.', 'Sorry about that.', 'Never mind.', 'Good luck.', 'A'
    UNION ALL SELECT @comm_set, 'Câu 22: "I didn''t catch your name. Could you spell it?" — "_____"', 'Sure, it''s L-I-N-H.', 'Nice to see you.', 'I live here.', 'Yes, I did.', 'A'
    UNION ALL SELECT @comm_set, 'Câu 23: "Do you mind if I sit here?" — "_____"', 'No, not at all.', 'Yes, please sit down.', 'Thanks anyway.', 'See you later.', 'A'
    UNION ALL SELECT @comm_set, 'Câu 24: "Have a great weekend!" — "_____"', 'You too!', 'Yes, I have.', 'I''m sorry.', 'That''s fine.', 'A'
    UNION ALL SELECT @comm_set, 'Câu 25: "What did you think of the presentation?" — "_____"', 'I thought it was very clear.', 'In the meeting room.', 'At 10 a.m.', 'No, I didn''t.', 'A'
    UNION ALL SELECT @comm_set, 'Câu 26: "Shall I carry that heavy bag for you?" — "_____"', 'That would be very kind, thanks.', 'Never mind.', 'Yes, I shall.', 'Good job!', 'A'
    UNION ALL SELECT @comm_set, 'Câu 27: "I really appreciate your feedback." — "_____"', 'Happy to help!', 'What a pity!', 'I''m sorry to hear that.', 'Excuse me.', 'A'
    UNION ALL SELECT @comm_set, 'Câu 28: "Waiter, could we have the check, please?" — "_____"', 'Certainly, I''ll bring it right away.', 'Here is the menu.', 'Enjoy your meal!', 'You''re welcome.', 'A'
    UNION ALL SELECT @comm_set, 'Câu 29: "Good luck with your final exam!" — "_____"', 'Thanks a lot!', 'You''re welcome.', 'Not at all.', 'Same to you yesterday.', 'A'
    UNION ALL SELECT @comm_set, 'Câu 30: "It was nice talking to you. I have to go now." — "_____"', 'Alright, take care! Bye!', 'Hello again.', 'Nice to meet you.', 'I''m sorry.', 'A'
) AS tmp
WHERE NOT EXISTS (
    SELECT 1 FROM questions q WHERE q.quiz_set_id = tmp.quiz_set_id AND q.question_text = tmp.question_text
);

-- 8. Bộ đề mở rộng (Biển báo, Toán, Lý, Hóa, Triết)
SET @lesson_drive = (SELECT id FROM lessons WHERE title = 'Biển báo giao thông đường bộ' LIMIT 1);
SET @lesson_math  = (SELECT id FROM lessons WHERE title = 'Đạo hàm & Tích phân' LIMIT 1);
SET @lesson_phys  = (SELECT id FROM lessons WHERE title = 'Dao động điều hòa & Sóng cơ' LIMIT 1);
SET @lesson_chem  = (SELECT id FROM lessons WHERE title = 'Oxit - Axit - Bazơ - Muối' LIMIT 1);
SET @lesson_phil  = (SELECT id FROM lessons WHERE title = 'Chủ nghĩa duy vật biện chứng' LIMIT 1);

INSERT INTO quiz_sets (title, topic, category_id, lesson_id, level_name, status, author_id)
SELECT 'Đề test Biển báo giao thông (A1/B2)', 'Bằng lái xe - Biển báo', @cat_drive, @lesson_drive, 'Sát hạch', 'published', @demo_user_id
WHERE NOT EXISTS (SELECT 1 FROM quiz_sets WHERE title = 'Đề test Biển báo giao thông (A1/B2)');

SET @qs_drive = (SELECT id FROM quiz_sets WHERE title = 'Đề test Biển báo giao thông (A1/B2)' LIMIT 1);

INSERT INTO questions (quiz_set_id, question_text, image_url, option_a, option_b, option_c, option_d, correct_option, explanation)
SELECT * FROM (
    SELECT @qs_drive AS quiz_set_id, 'Biển báo trong hình dưới đây có ý nghĩa gì?' AS question_text, 'uploads/questions/bien_cam_re_trai.jpg' AS image_url, 'Cấm rẽ trái' AS option_a, 'Cấm quay đầu xe' AS option_b, 'Chỉ được rẽ trái' AS option_c, 'Cấm đi ngược chiều' AS option_d, 'A' AS correct_option, 'Biển tròn viền đỏ gạch chéo hình mũi tên rẽ trái là biển cấm rẽ trái.' AS explanation
    UNION ALL SELECT @qs_drive, 'Khi gặp đèn vàng nhấp nháy, người điều khiển phương tiện phải xử lý thế nào?', NULL, 'Dừng lại ngay lập tức', 'Tăng tốc đi qua nhanh', 'Đi chậm, chú ý quan sát và nhường đường cho người đi bộ', 'Quay đầu xe', 'C', 'Đèn vàng nhấp nháy báo hiệu được đi nhưng phải giảm tốc độ và chú ý quan sát.'
) AS tmp
WHERE NOT EXISTS (
    SELECT 1 FROM questions q WHERE q.quiz_set_id = tmp.quiz_set_id AND q.question_text = tmp.question_text
);

INSERT INTO quiz_sets (title, topic, category_id, lesson_id, level_name, status, author_id)
SELECT 'Đề kiểm tra Đạo hàm & Tích phân', 'Toán học - Cấp 3', @cat_math, @lesson_math, 'Cấp 3', 'published', @demo_user_id
WHERE NOT EXISTS (SELECT 1 FROM quiz_sets WHERE title = 'Đề kiểm tra Đạo hàm & Tích phân');

SET @qs_math = (SELECT id FROM quiz_sets WHERE title = 'Đề kiểm tra Đạo hàm & Tích phân' LIMIT 1);

INSERT INTO questions (quiz_set_id, question_text, image_url, option_a, option_b, option_c, option_d, correct_option, explanation)
SELECT * FROM (
    SELECT @qs_math AS quiz_set_id, 'Đạo hàm của hàm số $y = x^3 - 3x^2 + 2$ là:' AS question_text, NULL AS image_url, '$y'' = 3x^2 - 6x$' AS option_a, '$y'' = 3x^2 - 3x$' AS option_b, '$y'' = x^2 - 6x$' AS option_c, '$y'' = 3x^2 + 6x$' AS option_d, 'A' AS correct_option, 'Áp dụng công thức $(x^n)'' = n x^{n-1}$.' AS explanation
    UNION ALL SELECT @qs_math, 'Tính tích phân $I = \\int_0^1 2x\\,dx$:', NULL, '$I = 0$', '$I = 1$', '$I = 2$', '$I = 4$', 'B', 'Nguyên hàm của $2x$ là $x^2$. Thế cận: $1^2 - 0^2 = 1$.'
) AS tmp
WHERE NOT EXISTS (
    SELECT 1 FROM questions q WHERE q.quiz_set_id = tmp.quiz_set_id AND q.question_text = tmp.question_text
);

INSERT INTO quiz_sets (title, topic, category_id, lesson_id, level_name, status, author_id)
SELECT 'Đề kiểm tra Dao động điều hòa', 'Vật lý - Cấp 3', @cat_phys, @lesson_phys, 'Cấp 3', 'published', @demo_user_id
WHERE NOT EXISTS (SELECT 1 FROM quiz_sets WHERE title = 'Đề kiểm tra Dao động điều hòa');

SET @qs_phys = (SELECT id FROM quiz_sets WHERE title = 'Đề kiểm tra Dao động điều hòa' LIMIT 1);

INSERT INTO questions (quiz_set_id, question_text, image_url, option_a, option_b, option_c, option_d, correct_option, explanation)
SELECT * FROM (
    SELECT @qs_phys AS quiz_set_id, 'Chu kỳ dao động điều hòa của con lắc đơn chiều dài $l$ tại nơi có gia tốc trọng trường $g$ là:' AS question_text, NULL AS image_url, '$T = 2\\pi\\sqrt{\\frac{g}{l}}$' AS option_a, '$T = 2\\pi\\sqrt{\\frac{l}{g}}$' AS option_b, '$T = \\frac{1}{2\\pi}\\sqrt{\\frac{l}{g}}$' AS option_c, '$T = \\pi\\sqrt{\\frac{l}{g}}$' AS option_d, 'B' AS correct_option, 'Công thức chuẩn của con lắc đơn: $T = 2\\pi\\sqrt{l/g}$.' AS explanation
) AS tmp
WHERE NOT EXISTS (
    SELECT 1 FROM questions q WHERE q.quiz_set_id = tmp.quiz_set_id AND q.question_text = tmp.question_text
);

INSERT INTO quiz_sets (title, topic, category_id, lesson_id, level_name, status, author_id)
SELECT 'Đề kiểm tra Phản ứng axit - bazơ', 'Hóa học - Cấp 2', @cat_chem, @lesson_chem, 'Cấp 2', 'published', @demo_user_id
WHERE NOT EXISTS (SELECT 1 FROM quiz_sets WHERE title = 'Đề kiểm tra Phản ứng axit - bazơ');

SET @qs_chem = (SELECT id FROM quiz_sets WHERE title = 'Đề kiểm tra Phản ứng axit - bazơ' LIMIT 1);

INSERT INTO questions (quiz_set_id, question_text, image_url, option_a, option_b, option_c, option_d, correct_option, explanation)
SELECT * FROM (
    SELECT @qs_chem AS quiz_set_id, 'Sản phẩm của phản ứng $2\\text{NaOH} + \\text{H}_2\\text{SO}_4 \\rightarrow ?$ là:' AS question_text, NULL AS image_url, '$\\text{NaSO}_4 + \\text{H}_2\\text{O}$' AS option_a, '$\\text{Na}_2\\text{SO}_4 + 2\\text{H}_2\\text{O}$' AS option_b, '$\\text{Na}_2\\text{SO}_3 + \\text{H}_2$' AS option_c, '$\\text{NaHSO}_4 + \\text{H}_2$' AS option_d, 'B' AS correct_option, 'Phản ứng trung hòa tạo muối natri sunfat và nước.' AS explanation
) AS tmp
WHERE NOT EXISTS (
    SELECT 1 FROM questions q WHERE q.quiz_set_id = tmp.quiz_set_id AND q.question_text = tmp.question_text
);

INSERT INTO quiz_sets (title, topic, category_id, lesson_id, level_name, status, author_id)
SELECT 'Ôn tập Triết học Mác - Lênin (Chương 2)', 'Triết học - Đại học', @cat_phil, @lesson_phil, 'Đại học', 'published', @demo_user_id
WHERE NOT EXISTS (SELECT 1 FROM quiz_sets WHERE title = 'Ôn tập Triết học Mác - Lênin (Chương 2)');

SET @qs_phil = (SELECT id FROM quiz_sets WHERE title = 'Ôn tập Triết học Mác - Lênin (Chương 2)' LIMIT 1);

INSERT INTO questions (quiz_set_id, question_text, image_url, option_a, option_b, option_c, option_d, correct_option, explanation)
SELECT * FROM (
    SELECT @qs_phil AS quiz_set_id, 'Theo phép biện chứng duy vật, quy luật nào chỉ ra NGUỒN GỐC và ĐỘNG LỰC của sự vận động, phát triển?' AS question_text, NULL AS image_url, 'Quy luật lượng - chất' AS option_a, 'Quy luật thống nhất và đấu tranh của các mặt đối lập' AS option_b, 'Quy luật phủ định của phủ định' AS option_c, 'Quy luật cung - cầu' AS option_d, 'B' AS correct_option, 'Quy luật mâu thuẫn là hạt nhân của phép biện chứng, chỉ ra nguồn gốc và động lực phát triển.' AS explanation
) AS tmp
WHERE NOT EXISTS (
    SELECT 1 FROM questions q WHERE q.quiz_set_id = tmp.quiz_set_id AND q.question_text = tmp.question_text
);

-- 9. Đồng bộ đuôi ảnh biển báo (nếu trước đó còn bản ghi .png)
SET SQL_SAFE_UPDATES = 0;
UPDATE questions
SET image_url = 'uploads/questions/bien_cam_re_trai.jpg'
WHERE image_url = 'uploads/questions/bien_cam_re_trai.png';