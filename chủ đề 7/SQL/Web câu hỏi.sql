CREATE DATABASE IF NOT EXISTS thinkfast
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE thinkfast;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('learner', 'author', 'admin') NOT NULL DEFAULT 'learner',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE quiz_sets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    topic VARCHAR(100) NOT NULL,
    status ENUM('draft', 'published', 'closed') NOT NULL DEFAULT 'draft',
    author_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_quiz_sets_author
        FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    quiz_set_id INT NOT NULL,
    question_text TEXT NOT NULL,
    option_a VARCHAR(255) NOT NULL,
    option_b VARCHAR(255) NOT NULL,
    option_c VARCHAR(255) NOT NULL,
    option_d VARCHAR(255) NOT NULL,
    correct_option ENUM('A', 'B', 'C', 'D') NOT NULL,
    CONSTRAINT fk_questions_set
        FOREIGN KEY (quiz_set_id) REFERENCES quiz_sets(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    quiz_set_id INT NOT NULL,
    correct_count INT NOT NULL,
    total_questions INT NOT NULL,
    score DECIMAL(4,2) NOT NULL,
    submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_attempts_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_attempts_set
        FOREIGN KEY (quiz_set_id) REFERENCES quiz_sets(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE attempt_answers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    attempt_id INT NOT NULL,
    question_id INT NOT NULL,
    selected_option ENUM('A', 'B', 'C', 'D') NULL,
    is_correct TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT fk_answers_attempt
        FOREIGN KEY (attempt_id) REFERENCES attempts(id) ON DELETE CASCADE,
    CONSTRAINT fk_answers_question
        FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dữ liệu mẫu để chạy thử ngay
INSERT INTO users (full_name, email, password_hash, role)
VALUES ('Nguyen Van A', 'learner@example.com', 'placeholder_hash', 'learner');

INSERT INTO quiz_sets (title, topic, status, author_id) VALUES
('Ôn tập PHP cơ bản', 'Lập trình Web (PHP & MySQL)', 'published', 1),
('SQL Join & Subquery', 'Cơ sở dữ liệu (SQL)', 'published', 1),
('Cây nhị phân & Graph', 'Cấu trúc dữ liệu & Giải thuật', 'published', 1),
('Form & Validation', 'Lập trình Web (PHP & MySQL)', 'published', 1);

INSERT INTO questions (quiz_set_id, question_text, option_a, option_b, option_c, option_d, correct_option) VALUES
(1, 'Câu 1: Hàm escape XSS trong PHP?', 'trim()', 'htmlspecialchars()', 'md5()', 'date()', 'B'),
(1, 'Câu 2: Mỗi câu hỏi chuẩn có mấy phương án?', '2', '3', '4', '5', 'C'),
(2, 'Câu 1: Lệnh SQL nào dùng để lấy dữ liệu từ hai bảng có điều kiện khớp nhau?', 'MERGE', 'JOIN', 'UNION', 'GROUP', 'B'),
(3, 'Câu 1: Duyệt cây theo thứ tự gốc - trái - phải gọi là gì?', 'Pre-order', 'In-order', 'Post-order', 'BFS', 'A'),
(4, 'Câu 1: Phương thức HTTP nào thường dùng khi gửi dữ liệu form có chứa mật khẩu?', 'GET', 'POST', 'HEAD', 'OPTIONS', 'B');
USE thinkfast;

-- ==========================================================
-- BỘ 1: NGỮ PHÁP TIẾNG ANH TỔNG HỢP (35 CÂU)
-- ==========================================================
INSERT INTO quiz_sets (title, topic, status, author_id)
VALUES ('Ngữ pháp tiếng Anh tổng hợp (35 câu)', 'Tiếng Anh - Ngữ pháp', 'published', 1);

SET @grammar_set = LAST_INSERT_ID();

INSERT INTO questions (quiz_set_id, question_text, option_a, option_b, option_c, option_d, correct_option) VALUES
(@grammar_set, 'Câu 1: My brother _____ football with his friends every Sunday.', 'play', 'plays', 'playing', 'played', 'B'),
(@grammar_set, 'Câu 2: Look! The bus _____. Let''s hurry up.', 'comes', 'came', 'is coming', 'has come', 'C'),
(@grammar_set, 'Câu 3: We _____ to Da Nang twice since 2023.', 'have been', 'were', 'are going', 'go', 'A'),
(@grammar_set, 'Câu 4: While I _____ dinner, the phone rang.', 'cooked', 'am cooking', 'was cooking', 'have cooked', 'C'),
(@grammar_set, 'Câu 5: She _____ her homework before she went to bed.', 'finishes', 'had finished', 'has finished', 'is finishing', 'B'),
(@grammar_set, 'Câu 6: By next year, they _____ this bridge.', 'build', 'built', 'will have built', 'are building', 'C'),
(@grammar_set, 'Câu 7: If it rains tomorrow, we _____ at home.', 'stay', 'will stay', 'stayed', 'would stay', 'B'),
(@grammar_set, 'Câu 8: If I _____ you, I would accept that job offer.', 'am', 'was', 'were', 'had been', 'C'),
(@grammar_set, 'Câu 9: If he had studied harder, he _____ the exam.', 'would pass', 'will pass', 'passed', 'would have passed', 'D'),
(@grammar_set, 'Câu 10: This novel _____ by a famous Vietnamese author.', 'wrote', 'was written', 'is writing', 'has wrote', 'B'),
(@grammar_set, 'Câu 11: English _____ all over the world.', 'speaks', 'spoke', 'is spoken', 'speaking', 'C'),
(@grammar_set, 'Câu 12: My bike is _____ than yours.', 'fast', 'faster', 'more fast', 'fastest', 'B'),
(@grammar_set, 'Câu 13: That is the _____ movie I have ever watched.', 'good', 'better', 'best', 'most good', 'C'),
(@grammar_set, 'Câu 14: The new phone is not as _____ as the old one.', 'cheap', 'cheaper', 'cheapest', 'more cheap', 'A'),
(@grammar_set, 'Câu 15: The woman _____ lives next door is a doctor.', 'which', 'who', 'whose', 'whom', 'B'),
(@grammar_set, 'Câu 16: The book _____ you lent me yesterday was very interesting.', 'who', 'whose', 'where', 'which', 'D'),
(@grammar_set, 'Câu 17: That''s the boy _____ bicycle was stolen.', 'who', 'which', 'whose', 'where', 'C'),
(@grammar_set, 'Câu 18: You _____ wear a helmet when riding a motorbike in Vietnam.', 'must', 'might', 'may', 'can''t', 'A'),
(@grammar_set, 'Câu 19: She speaks softly, _____?', 'does she', 'doesn''t she', 'isn''t she', 'did she', 'B'),
(@grammar_set, 'Câu 20: Let''s go to the cinema tonight, _____?', 'will we', 'do we', 'shall we', 'aren''t we', 'C'),
(@grammar_set, 'Câu 21: He enjoys _____ music in his free time.', 'listen to', 'listening to', 'to listen to', 'listened to', 'B'),
(@grammar_set, 'Câu 22: I decided _____ a new course in web programming.', 'take', 'taking', 'to take', 'taken', 'C'),
(@grammar_set, 'Câu 23: They promised _____ late for the meeting.', 'not to be', 'to not be', 'not being', 'don''t be', 'A'),
(@grammar_set, 'Câu 24: She is interested _____ learning graphic design.', 'on', 'at', 'in', 'about', 'C'),
(@grammar_set, 'Câu 25: The train arrives _____ 7:30 a.m. sharp.', 'in', 'on', 'at', 'by', 'C'),
(@grammar_set, 'Câu 26: My birthday is _____ October 15th.', 'at', 'in', 'on', 'from', 'C'),
(@grammar_set, 'Câu 27: There isn''t _____ milk left in the fridge.', 'many', 'much', 'a few', 'few', 'B'),
(@grammar_set, 'Câu 28: How _____ students are there in your class?', 'much', 'little', 'many', 'a little', 'C'),
(@grammar_set, 'Câu 29: _____ it was raining heavily, they still played the match.', 'Because', 'Although', 'Despite', 'However', 'B'),
(@grammar_set, 'Câu 30: _____ the heavy traffic, we arrived on time.', 'Although', 'Because', 'In spite of', 'So', 'C'),
(@grammar_set, 'Câu 31: He asked me where _____ the previous day.', 'did I go', 'I had gone', 'I go', 'have I gone', 'B'),
(@grammar_set, 'Câu 32: She said that she _____ very tired.', 'is', 'was', 'has been', 'will be', 'B'),
(@grammar_set, 'Câu 33: Neither my parents nor my brother _____ at home now.', 'is', 'are', 'were', 'be', 'A'),
(@grammar_set, 'Câu 34: I used to _____ early when I was in high school.', 'waking up', 'wake up', 'woke up', 'woken up', 'B'),
(@grammar_set, 'Câu 35: Would you rather _____ tea or coffee?', 'drink', 'to drink', 'drinking', 'drank', 'A');

-- ==========================================================
-- BỘ 2: TỪ VỰNG TIẾNG ANH TỔNG HỢP (35 CÂU)
-- ==========================================================
INSERT INTO quiz_sets (title, topic, status, author_id)
VALUES ('Từ vựng tiếng Anh tổng hợp (35 câu)', 'Tiếng Anh - Từ vựng', 'published', 1);

SET @vocab_set = LAST_INSERT_ID();

INSERT INTO questions (quiz_set_id, question_text, option_a, option_b, option_c, option_d, correct_option) VALUES
(@vocab_set, 'Câu 1: Which word is a synonym of "begin"?', 'Finish', 'Start', 'Close', 'Stop', 'B'),
(@vocab_set, 'Câu 2: What is the opposite of "expensive"?', 'Cheap', 'Rich', 'Heavy', 'Large', 'A'),
(@vocab_set, 'Câu 3: A person who designs buildings is an _____.', 'engineer', 'architect', 'accountant', 'electrician', 'B'),
(@vocab_set, 'Câu 4: If you are very hungry, you are _____.', 'exhausted', 'freezing', 'starving', 'tiny', 'C'),
(@vocab_set, 'Câu 5: We should _____ plastic bags to protect the environment.', 'increase', 'reduce', 'produce', 'throw', 'B'),
(@vocab_set, 'Câu 6: Which word means "easy to understand"?', 'Complicated', 'Clear', 'Rare', 'Strict', 'B'),
(@vocab_set, 'Câu 7: A "deadline" is the _____ time to finish something.', 'earliest', 'shortest', 'latest', 'happiest', 'C'),
(@vocab_set, 'Câu 8: Which word is the opposite of "polite"?', 'Rude', 'Calm', 'Proud', 'Shy', 'A'),
(@vocab_set, 'Câu 9: Please _____ sure that all windows are locked before leaving.', 'do', 'take', 'make', 'give', 'C'),
(@vocab_set, 'Câu 10: He had to _____ a decision about which university to attend.', 'make', 'do', 'get', 'have', 'A'),
(@vocab_set, 'Câu 11: It is important to _____ regular exercise to stay healthy.', 'make', 'do', 'play', 'build', 'B'),
(@vocab_set, 'Câu 12: Which word describes someone who always tells the truth?', 'Dishonest', 'Honest', 'Lazy', 'Jealous', 'B'),
(@vocab_set, 'Câu 13: The flight was _____ for two hours due to bad weather.', 'delayed', 'borrowed', 'repaired', 'invited', 'A'),
(@vocab_set, 'Câu 14: A place where you can borrow books is a _____.', 'bakery', 'pharmacy', 'library', 'stadium', 'C'),
(@vocab_set, 'Câu 15: What is a synonym of "purchase"?', 'Sell', 'Buy', 'Rent', 'Lend', 'B'),
(@vocab_set, 'Câu 16: The opposite of "ancient" is _____.', 'old', 'historic', 'modern', 'broken', 'C'),
(@vocab_set, 'Câu 17: If something is "fragile", it can _____ easily.', 'break', 'grow', 'float', 'melt', 'A'),
(@vocab_set, 'Câu 18: She has a lot of _____ in teaching young children.', 'experiment', 'experience', 'explanation', 'expression', 'B'),
(@vocab_set, 'Câu 19: The doctor gave me a _____ for some medicine.', 'receipt', 'recipe', 'prescription', 'report', 'C'),
(@vocab_set, 'Câu 20: Which word means "to fix something that is broken"?', 'Destroy', 'Repair', 'Ignore', 'Hide', 'B'),
(@vocab_set, 'Câu 21: "Exhausted" means extremely _____.', 'tired', 'happy', 'angry', 'noisy', 'A'),
(@vocab_set, 'Câu 22: What do you call a list of dishes in a restaurant?', 'Bill', 'Menu', 'Ticket', 'Map', 'B'),
(@vocab_set, 'Câu 23: The opposite of "accept" is _____.', 'agree', 'offer', 'refuse', 'receive', 'C'),
(@vocab_set, 'Câu 24: A "colleague" is someone you _____ with.', 'live', 'travel', 'work', 'study', 'C'),
(@vocab_set, 'Câu 25: I need to _____ an appointment with the dentist.', 'do', 'make', 'put', 'run', 'B'),
(@vocab_set, 'Câu 26: Which word is closest in meaning to "annual"?', 'Daily', 'Weekly', 'Monthly', 'Yearly', 'D'),
(@vocab_set, 'Câu 27: The company plans to _____ 50 new employees this year.', 'hire', 'fire', 'quit', 'retire', 'A'),
(@vocab_set, 'Câu 28: Please keep the _____ in case you want to return the shirt.', 'recipe', 'receipt', 'review', 'reward', 'B'),
(@vocab_set, 'Câu 29: Which word means "very big"?', 'Tiny', 'Narrow', 'Huge', 'Shallow', 'C'),
(@vocab_set, 'Câu 30: Her hard work led to great _____.', 'succeed', 'successful', 'success', 'successfully', 'C'),
(@vocab_set, 'Câu 31: We had a _____ view of the mountains from our hotel room.', 'spectacular', 'terrible', 'crowded', 'silent', 'A'),
(@vocab_set, 'Câu 32: Don''t forget to _____ the lights when you leave the room.', 'turn on', 'turn off', 'put on', 'take off', 'B'),
(@vocab_set, 'Câu 33: He _____ up a new hobby during the summer holiday.', 'took', 'gave', 'made', 'kept', 'A'),
(@vocab_set, 'Câu 34: You should _____ advantage of this great opportunity.', 'make', 'take', 'do', 'get', 'B'),
(@vocab_set, 'Câu 35: Which word is the opposite of "dangerous"?', 'Safe', 'Wild', 'Loud', 'Sharp', 'A');

-- ==========================================================
-- BỘ 3: TIẾNG ANH GIAO TIẾP TỔNG HỢP (30 CÂU)
-- ==========================================================
INSERT INTO quiz_sets (title, topic, status, author_id)
VALUES ('Tiếng Anh giao tiếp tổng hợp (30 câu)', 'Tiếng Anh - Giao tiếp', 'published', 1);

SET @comm_set = LAST_INSERT_ID();

INSERT INTO questions (quiz_set_id, question_text, option_a, option_b, option_c, option_d, correct_option) VALUES
(@comm_set, 'Câu 1: "Nice to meet you!" — "_____"', 'Nice to meet you, too.', 'Yes, I am.', 'Good night.', 'See you yesterday.', 'A'),
(@comm_set, 'Câu 2: "How are you doing?" — "_____"', 'I''m a student.', 'Pretty good, thanks!', 'I''m doing homework.', 'At 8 o''clock.', 'B'),
(@comm_set, 'Câu 3: "I''m sorry I''m late." — "_____"', 'You''re welcome.', 'That''s all right. Come in.', 'Congratulations!', 'Good idea.', 'B'),
(@comm_set, 'Câu 4: "Could you pass me the salt, please?" — "_____"', 'Here you are.', 'Never mind.', 'Yes, I could.', 'No, thank you.', 'A'),
(@comm_set, 'Câu 5: "I just passed my driving test!" — "_____"', 'I''m sorry to hear that.', 'Congratulations!', 'What a pity!', 'Don''t worry.', 'B'),
(@comm_set, 'Câu 6: "What time does the library close?" — "_____"', 'At 9 p.m.', 'It''s near the park.', 'Yes, it does.', 'Twice a week.', 'A'),
(@comm_set, 'Câu 7: "May I borrow your pen for a second?" — "_____"', 'Sure, go ahead.', 'I''m fine.', 'Not too bad.', 'My pleasure.', 'A'),
(@comm_set, 'Câu 8: "Do you want to come to my birthday party?" — "_____"', 'I''d love to!', 'Yes, I do.', 'Good luck!', 'That''s right.', 'A'),
(@comm_set, 'Câu 9: "What do you do for a living?" — "_____"', 'I live in Hanoi.', 'I''m a software developer.', 'I''m 22 years old.', 'I like swimming.', 'B'),
(@comm_set, 'Câu 10: "I have a terrible headache." — "_____"', 'Good for you!', 'You should get some rest.', 'That sounds fun.', 'You''re welcome.', 'B'),
(@comm_set, 'Câu 11: "How long does it take to get to the airport?" — "_____"', 'About 30 minutes.', 'It''s 50 dollars.', 'By taxi.', 'Every morning.', 'A'),
(@comm_set, 'Câu 12: "Would you like something to drink?" — "_____"', 'Yes, a glass of water, please.', 'No, I don''t like water.', 'I''m thirsty yesterday.', 'Yes, I would.', 'A'),
(@comm_set, 'Câu 13: "Excuse me, where is the nearest bank?" — "_____"', 'Go straight and turn left.', 'It''s very expensive.', 'I have some money.', 'At 5 o''clock.', 'A'),
(@comm_set, 'Câu 14: "I''m really nervous about the job interview." — "_____"', 'Take it easy. You''ll do great!', 'What a shame!', 'I don''t know.', 'You''re welcome.', 'A'),
(@comm_set, 'Câu 15: "Let''s take a short break." — "_____"', 'Good idea!', 'See you last week.', 'No, I''m not.', 'Excuse me.', 'A'),
(@comm_set, 'Câu 16: "How much is this T-shirt?" — "_____"', 'It''s medium size.', 'It''s 200,000 VND.', 'It''s blue.', 'Yes, it is.', 'B'),
(@comm_set, 'Câu 17: "Can I pay by credit card?" — "_____"', 'Of course, right over here.', 'Yes, it''s very nice.', 'No, I didn''t.', 'I''m sorry for that.', 'A'),
(@comm_set, 'Câu 18: "I''m afraid I can''t make it to dinner tonight." — "_____"', 'No worries, maybe next time!', 'Congratulations!', 'Good morning!', 'Help yourself.', 'A'),
(@comm_set, 'Câu 19: "Help yourself to some fruit." — "_____"', 'Thanks, it looks delicious.', 'Sorry, I''m late.', 'I agree with you.', 'Not at all.', 'A'),
(@comm_set, 'Câu 20: "What''s the weather like today?" — "_____"', 'I like summer.', 'It''s sunny and warm.', 'It''s Monday.', 'Yes, it is.', 'B'),
(@comm_set, 'Câu 21: "Thank you for inviting me." — "_____"', 'I''m glad you could come.', 'Sorry about that.', 'Never mind.', 'Good luck.', 'A'),
(@comm_set, 'Câu 22: "I didn''t catch your name. Could you spell it?" — "_____"', 'Sure, it''s L-I-N-H.', 'Nice to see you.', 'I live here.', 'Yes, I did.', 'A'),
(@comm_set, 'Câu 23: "Do you mind if I sit here?" — "_____"', 'No, not at all.', 'Yes, please sit down.', 'Thanks anyway.', 'See you later.', 'A'),
(@comm_set, 'Câu 24: "Have a great weekend!" — "_____"', 'You too!', 'Yes, I have.', 'I''m sorry.', 'That''s fine.', 'A'),
(@comm_set, 'Câu 25: "What did you think of the presentation?" — "_____"', 'I thought it was very clear.', 'In the meeting room.', 'At 10 a.m.', 'No, I didn''t.', 'A'),
(@comm_set, 'Câu 26: "Shall I carry that heavy bag for you?" — "_____"', 'That would be very kind, thanks.', 'Never mind.', 'Yes, I shall.', 'Good job!', 'A'),
(@comm_set, 'Câu 27: "I really appreciate your feedback." — "_____"', 'Happy to help!', 'What a pity!', 'I''m sorry to hear that.', 'Excuse me.', 'A'),
(@comm_set, 'Câu 28: "Waiter, could we have the check, please?" — "_____"', 'Certainly, I''ll bring it right away.', 'Here is the menu.', 'Enjoy your meal!', 'You''re welcome.', 'A'),
(@comm_set, 'Câu 29: "Good luck with your final exam!" — "_____"', 'Thanks a lot!', 'You''re welcome.', 'Not at all.', 'Same to you yesterday.', 'A'),
(@comm_set, 'Câu 30: "It was nice talking to you. I have to go now." — "_____"', 'Alright, take care! Bye!', 'Hello again.', 'Nice to meet you.', 'I''m sorry.', 'A');