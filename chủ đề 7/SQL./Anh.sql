USE thinkfast;
SET SQL_SAFE_UPDATES = 0;
UPDATE questions
SET image_url = 'uploads/questions/bien_cam_re_trai.jpg'
WHERE image_url = 'uploads/questions/bien_cam_re_trai.png';