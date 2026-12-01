<?php
require dirname(__DIR__) . '/src/bootstrap.php';
require_auth();
$error='';
if (is_post()) {
    check_csrf();
    $action=(string)($_POST['action']??'');
    if ($action==='create') {
        $title=trim((string)($_POST['title']??''));
        $due=trim((string)($_POST['due_at']??''));
        $dt=$due!==''?DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i',$due):null;
        if ($title==='' || ($due!=='' && (!$dt || $dt->format('Y-m-d\\TH:i')!==$due))) $error='Некорректное название или дата.';
        else {
            $q=db()->prepare('INSERT INTO tasks (title,due_at,assigned_user_id) VALUES (?,?,?)');
            $q->execute([$title,$dt? $dt->format('Y-m-d H:i:s'):null,user()['id']]);
            flash('Задача добавлена.');redirect('tasks.php');
        }
    } elseif($action==='complete') {
        $id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT);
        if ($id) {
            $q=db()->prepare('UPDATE tasks SET is_done=1 WHERE id=? AND assigned_user_id=?');
            $q->execute([$id,user()['id']]);
            flash('Задача завершена.');redirect('tasks.php');
        }
    }
}
$q=db()->prepare('SELECT id,title,due_at,is_done FROM tasks WHERE assigned_user_id=? ORDER BY is_done ASC,due_at IS NULL,due_at ASC,id DESC LIMIT 500');
$q->execute([user()['id']]);
layout_start('Мои задачи');
if($error)echo '<div class="error">'.e($error).'</div>';
echo '<div class="card"><h2>Новая задача</h2><form method="post" class="fields">';csrf_input();
echo '<input type="hidden" name="action" value="create"><label>Описание<input name="title" required maxlength="255"></label><label>Срок<input type="datetime-local" name="due_at"></label><button>Создать</button></form></div>';
echo '<div class="card table-wrap"><table class="table"><thead><tr><th>Задача</th><th>Срок</th><th>Статус</th><th></th></tr></thead><tbody>';
foreach($q as $t) {
 echo '<tr><td>'.e($t['title']).'</td><td>'.e($t['due_at']?:'—').'</td><td>'.($t['is_done']?'Выполнено':'Открыто').'</td><td>';
 if(!$t['is_done']){echo '<form method="post" class="inline">';csrf_input();echo '<input type="hidden" name="action" value="complete"><input type="hidden" name="id" value="'.(int)$t['id'].'"><button>Готово</button></form>';}
 echo '</td></tr>';
}
echo '</tbody></table></div>';layout_end();
