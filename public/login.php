<?php
require dirname(__DIR__) . '/src/bootstrap.php';
if (user()) redirect();
$error = '';
if (is_post()) {
    check_csrf();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    $q = db()->prepare('SELECT id,name,email,password_hash,role,active FROM users WHERE email=? LIMIT 1');
    $q->execute([$email]);
    $u = $q->fetch();
    if (!$u || !(int)$u['active'] || !password_verify($password,$u['password_hash'])) {
        $error = 'Неверный email или пароль.';
    } else {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id'=>(int)$u['id'],'name'=>$u['name'],'email'=>$u['email'],'role'=>$u['role']];
        redirect();
    }
}
layout_start('Вход');
echo '<div class="card narrow">';
if ($error) echo '<div class="error">' . e($error) . '</div>';
echo '<form method="post" class="stack">'; csrf_input();
echo '<label>Email<input type="email" name="email" autocomplete="username" required></label><label>Пароль<input type="password" name="password" autocomplete="current-password" required></label><button>Войти</button></form></div>';
layout_end();
