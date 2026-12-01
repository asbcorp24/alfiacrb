<?php
require dirname(__DIR__) . '/src/bootstrap.php';
require_auth();
if (!is_post()) { layout_start('Выход'); echo '<form method="post">';csrf_input();echo '<button>Подтвердить выход</button></form>';layout_end();exit; }
check_csrf();
$_SESSION = [];
session_regenerate_id(true);
redirect('login.php');
