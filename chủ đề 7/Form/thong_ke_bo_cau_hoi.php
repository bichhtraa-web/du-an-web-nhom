<?php
require_once __DIR__ . '/quan_tri_chung.php';
// Dữ liệu giả lập được gắn nhãn rõ ràng; không phải thống kê thật từ người học.
$sample=[['id'=>1,'topic'=>1,'name'=>'PHP cơ bản','attempts'=>12,'avg'=>7.25],['id'=>2,'topic'=>1,'name'=>'HTML và CSS','attempts'=>8,'avg'=>8.10],['id'=>3,'topic'=>2,'name'=>'Cấu trúc dữ liệu','attempts'=>5,'avg'=>6.80],['id'=>4,'topic'=>3,'name'=>'SQL nhập môn','attempts'=>9,'avg'=>7.60]];
$topicInput=$_GET['topic']??'';$bankInput=$_GET['bank']??'';
$topicInput=is_string($topicInput)?trim($topicInput):'';$bankInput=is_string($bankInput)?trim($bankInput):'';
$errors=[];$topicId=null;$bankId=null;
if($topicInput!==''){$topicId=valid_id($topicInput);if($topicId===null || !isset($_SESSION['demo_admin_topics'][$topicId]))$errors['topic']='Chủ đề không hợp lệ.';}
if($bankInput!==''){$bankId=valid_id($bankInput);if($bankId===null || !in_array($bankId,array_column($sample,'id'),true))$errors['bank']='Bộ câu hỏi không hợp lệ.';}
$rows=[];if(!$errors)foreach($sample as $r)if(($topicId===null || $r['topic']===$topicId) && ($bankId===null || $r['id']===$bankId))$rows[]=$r;
admin_header('Thống kê bộ câu hỏi','thong_ke_bo_cau_hoi.php');
?>
<div class="alert">Dữ liệu thống kê dưới đây chỉ là <strong>ví dụ minh họa</strong>, chưa lấy từ lượt làm bài thật.</div>
<section class="card"><h2>Bộ lọc thống kê</h2><form method="get"><div class="form-grid"><div class="field"><label for="topic">Chủ đề</label><select id="topic" name="topic"><option value="">Tất cả chủ đề</option><?php foreach($_SESSION['demo_admin_topics'] as $t): ?><option value="<?= $t['id'] ?>" <?= $topicInput===(string)$t['id']?'selected':'' ?>><?= e($t['name']) ?></option><?php endforeach ?></select><?php error_at($errors,'topic') ?></div><div class="field"><label for="bank">Bộ câu hỏi</label><select id="bank" name="bank"><option value="">Tất cả bộ câu hỏi</option><?php foreach($sample as $b): ?><option value="<?= $b['id'] ?>" <?= $bankInput===(string)$b['id']?'selected':'' ?>><?= e($b['name']) ?></option><?php endforeach ?></select><?php error_at($errors,'bank') ?></div></div><button class="btn" type="submit">Lọc thống kê</button> <a class="btn secondary" href="thong_ke_bo_cau_hoi.php">Xóa lọc</a></form></section>
<section class="card"><h2>Kết quả minh họa</h2><div class="table-wrap"><table><thead><tr><th>Bộ câu hỏi</th><th>Chủ đề</th><th>Số lượt làm (mẫu)</th><th>Điểm trung bình (mẫu)</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><?= e($r['name']) ?></td><td><?= e($_SESSION['demo_admin_topics'][$r['topic']]['name']??'Chủ đề mẫu') ?></td><td><?= $r['attempts'] ?></td><td><?= number_format($r['avg'],2) ?></td></tr><?php endforeach ?><?php if(!$rows): ?><tr><td colspan="4">Không có dữ liệu phù hợp.</td></tr><?php endif ?></tbody></table></div></section>
<?php admin_footer(); ?>