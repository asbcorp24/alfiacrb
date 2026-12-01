<?php
require dirname(__DIR__) . '/src/bootstrap.php';
require_auth();
$error='';
if (is_post()) {
    check_csrf();
    $name=trim((string)($_POST['name']??''));
    $email=trim((string)($_POST['email']??''));
    $phone=trim((string)($_POST['phone']??''));
    $company=trim((string)($_POST['company']??''));
    if ($name === '' || ($email!=='' && !filter_var($email,FILTER_VALIDATE_EMAIL))) $error='Проверьте имя и email.';
    else {
        $q=db()->prepare('INSERT INTO contacts(name,email,phone,company) VALUES (?,?,?,?)');
        $q->execute([$name,$email?:null,$phone?:null,$company?:null]);
        flash('Клиент добавлен.');redirect('contacts.php');
    }
}
$q=db()->query('SELECT id,name,email,phone,company,created_at FROM contacts ORDER BY id DESC LIMIT 500');
layout_start('Клиенты');
if($error)echo '<div class="error">'.e($error).'</div>';
echo '<div class="card"><h2>Добавить клиента</h2><form method="post" class="fields">';csrf_input();
echo '<label>Имя<input name="name" required maxlength="190"></label><label>Email<input name="email" type="email"></label><label>Телефон<input name="phone" maxlength="60"></label><label>Компания<input name="company" maxlength="190"></label><button>Добавить</button></form></div>';
echo '<div class="card table-wrap"><table class="table"><thead><tr><th>ID</th><th>Имя</th><th>Email</th><th>Телефон</th><th>Компания</th></tr></thead><tbody>';
foreach($q as $r)echo '<tr><td>'.(int)$r['id'].'</td><td>'.e($r['name']).'</td><td>'.e($r['email']).'</td><td>'.e($r['phone']).'</td><td>'.e($r['company']).'</td></tr>';
echo '</tbody></table></div>';layout_end();
