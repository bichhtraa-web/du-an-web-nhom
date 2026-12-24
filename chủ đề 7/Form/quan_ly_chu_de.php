<?php
require_once __DIR__ . '/quan_tri_chung.php';
$topics =& $_SESSION['demo_admin_topics'];$errors=[];$success='';$form=['name'=>'','description'=>''];$editId=null;
if($_SERVER['REQUEST_METHOD']==='GET' && isset($_GET['edit']) && is_string($_GET['edit'])){$editId=valid_id($_GET['edit']);if($editId!==null && isset($topics[$editId]))$form=['name'=>$topics[$editId]['name'],'description'=>$topics[$editId]['description']];else $editId=null;}
if($_SERVER['REQUEST_METHOD']==='POST'){
    $action=posted_action();$id=valid_id(post_string('id'));
    if(csrf_or_error($errors)){
        if(in_array($action,['create','update'],true)){
            $form=['name'=>post_string('name'),'description'=>post_text('description')];$editId=$action==='update'?$id:null;
            if($action==='update' && ($id===null || !isset($topics[$id])))$errors['general']='Chủ đề không tồn tại.';
            if(u_len($form['name'])<2 || u_len($form['name'])>100)$errors['name']='Tên chủ đề phải từ 2 đến 100 ký tự.';
            if(u_len($form['description'])>500)$errors['description']='Mô tả tối đa 500 ký tự.';
            foreach($topics as $tid=>$topic)if($tid!==$editId && mb_safe_lower($topic['name'])===mb_safe_lower($form['name'])){$errors['name']='Tên chủ đề đã tồn tại.';break;}
            if(!$errors){
                if($action==='create'){$newId=next_id($topics);$topics[$newId]=['id'=>$newId,'name'=>$form['name'],'description'=>$form['description'],'visible'=>true,'used'=>false];$success='Đã thêm chủ đề mẫu.';}
                else {$topics[$id]['name']=$form['name'];$topics[$id]['description']=$form['description'];$success='Đã cập nhật chủ đề.';}
                $form=['name'=>'','description'=>''];$editId=null;
            }
        } elseif(in_array($action,['toggle','delete'],true)){
            if($id===null || !isset($topics[$id]))$errors['general']='Chủ đề không tồn tại.';
            elseif($action==='toggle'){$topics[$id]['visible']=!$topics[$id]['visible'];$success='Đã cập nhật trạng thái chủ đề.';}
            elseif(!empty($topics[$id]['used']))$errors['general']='Chủ đề đang được sử dụng, chỉ được ẩn.';
            else {unset($topics[$id]);$success='Đã xóa chủ đề mẫu.';}
        }else $errors['general']='Thao tác không hợp lệ.';
    }
}
function mb_safe_lower(string $v): string {return function_exists('mb_strtolower')?mb_strtolower($v,'UTF-8'):strtolower($v);}
admin_header('Quản lý chủ đề','quan_ly_chu_de.php');
if(isset($errors['general']))echo '<div class="alert" role="alert">'.e($errors['general']).'</div>';
if($success!=='')echo '<div class="alert success">'.e($success).'</div>';
?>
<section class="card"><h2><?= $editId!==null?'Sửa chủ đề':'Thêm chủ đề' ?></h2><form method="post" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="<?= $editId!==null?'update':'create' ?>"><input type="hidden" name="id" value="<?= $editId??'' ?>">
<div class="field"><label for="name">Tên chủ đề</label><input id="name" name="name" value="<?= e($form['name']) ?>"><?php error_at($errors,'name') ?></div>
<div class="field"><label for="description">Mô tả</label><textarea id="description" name="description"><?= e($form['description']) ?></textarea><?php error_at($errors,'description') ?></div>
<div class="actions"><button class="btn" type="submit"><?= $editId!==null?'Lưu thay đổi':'Thêm chủ đề' ?></button><?php if($editId!==null): ?><a class="btn secondary" href="quan_ly_chu_de.php">Hủy sửa</a><?php endif ?></div></form></section>
<section class="card"><h2>Danh sách chủ đề</h2><div class="table-wrap"><table><thead><tr><th>Tên chủ đề</th><th>Mô tả</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody><?php foreach($topics as $t): ?><tr><td><?= e($t['name']) ?></td><td><?= e($t['description']) ?></td><td><span class="pill <?= $t['visible']?'':'off' ?>"><?= $t['visible']?'Hiển thị':'Đang ẩn' ?></span></td><td><div class="actions"><a class="btn small secondary" href="?edit=<?= $t['id'] ?>">Sửa</a><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $t['id'] ?>"><button class="btn small secondary" type="submit"><?= $t['visible']?'Ẩn':'Hiện' ?></button></form><form method="post" onsubmit="return confirm('Xóa chủ đề mẫu này?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $t['id'] ?>"><button class="btn small danger" type="submit">Xóa</button></form></div></td></tr><?php endforeach ?></tbody></table></div><p class="hint">Dữ liệu Session chưa liên kết bộ câu hỏi thực tế. Khi tích hợp CSDL phải kiểm tra quan hệ trước khi xóa.</p></section>
<?php admin_footer(); ?>