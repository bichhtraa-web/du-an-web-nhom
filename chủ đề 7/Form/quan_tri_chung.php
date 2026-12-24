<?php
declare(strict_types=1);
require_once __DIR__ . '/dung_chung.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (!isset($_SESSION['demo_admin_users'])) {
    $_SESSION['demo_admin_users'] = [
        1 => ['id'=>1,'name'=>'Nguyễn Văn An','email'=>'an@example.com','password_hash'=>password_hash('Demo12345', PASSWORD_DEFAULT),'role'=>'learner','active'=>true],
        2 => ['id'=>2,'name'=>'Trần Minh Bình','email'=>'binh@example.com','password_hash'=>password_hash('Demo12345', PASSWORD_DEFAULT),'role'=>'author','active'=>true],
    ];
}
if (!isset($_SESSION['demo_admin_topics'])) {
    $_SESSION['demo_admin_topics'] = [];
    foreach (TOPICS as $i=>$name) $_SESSION['demo_admin_topics'][$i+1]=['id'=>$i+1,'name'=>$name,'description'=>'','visible'=>true,'used'=>false];
}
function post_string(string $key): string { $v=$_POST[$key]??''; return is_string($v)?norm_line($v):''; }
function post_text(string $key): string { $v=$_POST[$key]??''; return is_string($v)?norm_text($v):''; }
function next_id(array $rows): int { return $rows ? max(array_keys($rows))+1 : 1; }
function valid_id(string $s): ?int { return preg_match('/^[1-9][0-9]*$/D',$s) ? (int)$s : null; }
function admin_header(string $title,string $active): void {
    $title=e($title); $active=e($active);
    echo '<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.$title.'</title><link rel="stylesheet" href="quan_tri_style.css"></head><body><div class="shell"><header class="top"><a class="brand" href="quan_tri_tong_quan.php">Luyện tập trắc nghiệm <span>Quản trị</span></a><nav aria-label="Điều hướng quản trị">';
    foreach (['quan_tri_tong_quan.php'=>'Tổng quan','quan_ly_tai_khoan.php'=>'Tài khoản','quan_ly_chu_de.php'=>'Chủ đề','thong_ke_bo_cau_hoi.php'=>'Thống kê'] as $href=>$label) echo '<a '.($active===$href?'class="active" aria-current="page"':'').' href="'.e($href).'">'.e($label).'</a>';
    echo '</nav></header><main><div class="heading"><h1>'.$title.'</h1><p>Bài nhóm Buổi 3 · Dữ liệu minh họa bằng PHP Session</p></div>';
}
function admin_footer(): void { echo '</main><footer>Phiên bản thực hành: chưa có xác thực quản trị hoặc lưu cơ sở dữ liệu.</footer></div></body></html>'; }
function error_at(array $errors,string $field): void { if(isset($errors[$field])) echo '<p class="error" role="alert">'.e($errors[$field]).'</p>'; }
function csrf_or_error(array &$errors): bool { if(!verify_csrf()) { $errors['general']='Phiên gửi biểu mẫu không hợp lệ. Hãy tải lại trang.'; return false; } return true; }
function posted_action(): string { return post_string('action'); }
