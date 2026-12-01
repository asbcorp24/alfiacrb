<?php
require dirname(__DIR__) . '/src/bootstrap.php';
require_admin();
$error='';
if(is_post()){
 check_csrf();
 $name=trim((string)($_POST['name']??''));
 $email=strtolower(trim((string)($_POST['email']??'')));
 $password=(string)($_POST['password']??'');
 $role=(string)($_POST['role']??'manager');
 if($name===''||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<12||!in_array($role,['admin','manager'],true))$error='Проверьте данные пользователя (пароль от 12 символов).';
 else {
  try{$q=db()->prepare('INSERT INTO users(name,email,password_hash,role) VALUES (?,?,?,?)');$q->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT),$role]);flash('Пользователь добавлен.');redirect('users.php');}
  catch(PDOException $ex){$error='Не удалось создать пользователя. Возможно, email уже занят.';}
 }
}
$users=db()->query('SELECT id,name,email,role,active FROM users ORDER BY id')->fetchAll();
layout_start('Пользователи');
if($error)echo '<div class="error">'.e($error).'</div>';
echo '<div class="card"><h2>Добавить сотрудника</h2><form method="post" class="fields">';csrf_input();
echo '<label>Имя<input name="name" required></label><label>Email<input type="email" name="email" required></label><label>Пароль<input name="password" type="password" minlength="12" required></label><label>Роль<select name="role"><option value="manager">Менеджер</option><option value="admin">Администратор</option></select></label><button>Добавить</button></form></div>';
echo '<div class="card table-wrap"><table class="table"><tr><th>Имя</th><th>Email</th><th>Роль</th><th>Активен</th></tr>';
foreach($users as $u)echo '<tr><td>'.e($u['name']).'</td><td>'.e($u['email']).'</td><td>'.e($u['role']).'</td><td>'.($u['active']?'Да':'Нет').'</td></tr>';
echo '</table></div>';layout_end();
