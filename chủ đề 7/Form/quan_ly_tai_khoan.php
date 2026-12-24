<?php
require_once __DIR__ . '/quan_tri_chung.php';
$users =& $_SESSION['demo_admin_users'];
$errors=[];$success='';$form=['name'=>'','email'=>'','role'=>'learner'];$editId=null;
if ($_SERVER['REQUEST_METHOD']==='GET' && isset($_GET['edit']) && is_string($_GET['edit'])) {
    $editId=valid_id($_GET['edit']);
    if($editId!==null && isset($users[$editId])) $form=['name'=>$users[$editId]['name'],'email'=>$users[$editId]['email'],'role'=>$users[$editId]['role']];
    else $editId=null;
}
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $action=posted_action();$id=valid_id(post_string('id'));
    if(csrf_or_error($errors)) {
        if(in_array($action,['create','update'],true)) {
            $form=['name'=>post_string('name'),'email'=>strtolower(post_string('email')),'role'=>post_string('role')];
            $password=$_POST['password']??''; $password=is_string($password)?$password:'';
            $editId=$action==='update'?$id:null;
            if($action==='update' && ($id===null || !isset($users[$id]))) $errors['general']='Tài khoản không tồn tại.';
            if($form['name']==='') $errors['name']='Vui lòng nhập họ tên.';
            elseif(u_len($form['name'])>100) $errors['name']='Họ tên tối đa 100 ký tự.';
            if($form['email']==='') $errors['email']='Vui lòng nhập email.';
            elseif(u_len($form['email'])>254 || !filter_var($form['email'],FILTER_VALIDATE_EMAIL)) $errors['email']='Email không đúng định dạng.';
            else foreach($users as $uid=>$u) if($uid!==$editId && strcasecmp($u['email'],$form['email'])===0){$errors['email']='Email đã tồn tại.';break;}
            if(!array_key_exists($form['role'],ROLES)) $errors['role']='Vai trò không hợp lệ.';
            if($action==='create' && strlen($password)<8) $errors['password']='Mật khẩu cần ít nhất 8 ký tự.';
            elseif($action==='update' && $password!=='' && strlen($password)<8) $errors['password']='Mật khẩu mới cần ít nhất 8 ký tự.';
            if(!$errors){
                if($action==='create'){
                    $newId=next_id($users);
                    $users[$newId]=['id'=>$newId,'name'=>$form['name'],'email'=>$form['email'],'role'=>$form['role'],'password_hash'=>password_hash($password,PASSWORD_DEFAULT),'active'=>true];
                    $success='Đã thêm tài khoản mẫu.';
                } else {
                    $users[$id]['name']=$form['name'];$users[$id]['email']=$form['email'];$users[$id]['role']=$form['role'];
                    if($password!=='')$users[$id]['password_hash']=password_hash($password,PASSWORD_DEFAULT);
                    $success='Đã cập nhật tài khoản mẫu.';
                }
                $form=['name'=>'','email'=>'','role'=>'learner'];$editId=null;
            }
        } elseif($action==='toggle'){
            if($id===null || !isset($users[$id]))$errors['general']='Tài khoản không tồn tại.';
            else {$users[$id]['active']=!$users[$id]['active'];$success='Đã thay đổi trạng thái tài khoản.';}
        } else $errors['general']='Thao tác không hợp lệ.';
    }
}
admin_header('Quản lý tài khoản','quan_ly_tai_khoan.php');
if(isset($errors['general'])) echo '<div class="alert" role="alert">'.e($errors['general']).'</div>';
if($success!=='')echo '<div class="alert success">'.e($success).'</div>';
?>
<section class="card"><h2><?= $editId!==null?'Sửa tài khoản':'Thêm tài khoản mẫu' ?></h2>
<form method="post" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="<?= $editId!==null?'update':'create' ?>"><input type="hidden" name="id" value="<?= $editId!==null?$editId:'' ?>">
<div class="form-grid"><div class="field"><label for="name">Họ tên</label><input id="name" name="name" value="<?= e($form['name']) ?>" maxlength="100"><?php error_at($errors,'name') ?></div>
<div class="field"><label for="email">Email</label><input id="email" type="text" name="email" value="<?= e($form['email']) ?>"><?php error_at($errors,'email') ?></div>
<div class="field"><label for="password"><?= $editId!==null?'Mật khẩu mới (để trống nếu giữ nguyên)':'Mật khẩu' ?></label><input id="password" type="password" name="password" autocomplete="new-password"><p class="hint">Ít nhất 8 ký tự. Không hiển thị lại mật khẩu sau khi gửi.</p><?php error_at($errors,'password') ?></div>
<div class="field"><label for="role">Vai trò</label><select id="role" name="role"><?php foreach(ROLES as $key=>$label): ?><option value="<?= e($key) ?>" <?= $form['role']===$key?'selected':'' ?>><?= e($label) ?></option><?php endforeach ?></select><?php error_at($errors,'role') ?></div></div>
<div class="actions"><button class="btn" type="submit"><?= $editId!==null?'Lưu thay đổi':'Thêm tài khoản' ?></button><?php if($editId!==null): ?><a class="btn secondary" href="quan_ly_tai_khoan.php">Hủy sửa</a><?php endif ?></div></form></section>
<section class="card"><h2>Danh sách tài khoản mẫu</h2><div class="table-wrap"><table><thead><tr><th>Họ tên</th><th>Email</th><th>Vai trò</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody><?php foreach($users as $u): ?><tr><td><?= e($u['name']) ?></td><td><?= e($u['email']) ?></td><td><?= e(ROLES[$u['role']]??'Không xác định') ?></td><td><span class="pill <?= $u['active']?'':'off' ?>"><?= $u['active']?'Hoạt động':'Đã khóa' ?></span></td><td><div class="actions"><a class="btn small secondary" href="?edit=<?= $u['id'] ?>">Sửa</a><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="btn small <?= $u['active']?'danger':'secondary' ?>" type="submit"><?= $u['active']?'Khóa':'Mở khóa' ?></button></form></div></td></tr><?php endforeach ?></tbody></table></div></section>
<?php admin_footer(); ?>