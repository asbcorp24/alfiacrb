<?php
require dirname(__DIR__) . '/src/bootstrap.php';
try {
    $count = (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
} catch (PDOException $ex) {
    http_response_code(503);
    exit('Сначала импортируйте database/schema.sql и настройте подключение к БД.');
}
if ($count > 0) { http_response_code(403); exit('Первый администратор уже создан. Мастер установки заблокирован.'); }
$error = '';
if (is_post()) {
    check_csrf();
    $token = (string)($_POST['setup_token'] ?? '');
    $name = trim((string)($_POST['name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    if (!hash_equals((string)cfg('setup_token'), $token)) $error = 'Неверный установочный токен.';
    elseif ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 12) $error = 'Укажите имя, корректный email и пароль не менее 12 символов.';
    else {
        try {
            $stmt = db()->prepare("INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?,'admin')");
            $stmt->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
            flash('Администратор создан. Войдите в систему.');
            redirect('login.php');
        } catch (PDOException $ex) { $error = 'Не удалось создать администратора. Проверьте базу данных.'; }
    }
}
layout_start('Первичная настройка');
echo '<div class="card narrow"><p>Создание первого администратора. После регистрации эта страница будет заблокирована.</p>';
if ($error) echo '<div class="error">' . e($error) . '</div>';
echo '<form method="post" class="stack">'; csrf_input();
echo '<label>Установочный токен<input type="password" name="setup_token" required></label><label>Имя<input name="name" required></label><label>Email<input type="email" name="email" required></label><label>Пароль (от 12 символов)<input type="password" name="password" minlength="12" required></label><button>Создать администратора</button></form></div>';
layout_end();
