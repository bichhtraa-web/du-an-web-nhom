<?php
require __DIR__ . '/db.php';
echo 'Số câu hỏi: ' . $pdo->query('SELECT COUNT(*) FROM questions')->fetchColumn();
