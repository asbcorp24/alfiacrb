<?php
require dirname(__DIR__) . '/src/bootstrap.php';
require_auth();
$error = '';
if (is_post()) {
    check_csrf();
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'create') {
        $contactId = filter_var($_POST['contact_id'] ?? null, FILTER_VALIDATE_INT);
        $title = trim((string)($_POST['title'] ?? ''));
        $stage = 1;
        if (!$contactId || $title === '') $error = 'Выберите клиента и название сделки.';
        else {
            $q = db()->prepare('INSERT INTO deals (contact_id,title,stage_id,assigned_user_id) VALUES (?,?,?,?)');
            try { $q->execute([$contactId,$title,$stage,user()['id']]); flash('Сделка создана.'); redirect(); }
            catch (PDOException $ex) { $error = 'Не удалось создать сделку. Проверьте клиента.'; }
        }
    } elseif ($action === 'stage') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $stage = filter_var($_POST['stage_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || !$stage) $error = 'Неверные данные сделки.';
        else {
            $q = db()->prepare('SELECT id FROM pipeline_stages WHERE id=?');
            $q->execute([$stage]);
            if (!$q->fetch()) $error = 'Неизвестный этап.';
            else {
                $q = db()->prepare('UPDATE deals SET stage_id=? WHERE id=?');
                $q->execute([$stage,$id]);
                flash('Этап обновлён.'); redirect();
            }
        }
    }
}
$contacts = db()->query('SELECT id,name FROM contacts ORDER BY name LIMIT 1000')->fetchAll();
$stages = db()->query('SELECT id,title FROM pipeline_stages ORDER BY sort_order')->fetchAll();
$deals = db()->query('SELECT d.id,d.title,d.stage_id,d.amount,c.name AS contact_name,u.name AS manager FROM deals d JOIN contacts c ON c.id=d.contact_id LEFT JOIN users u ON u.id=d.assigned_user_id ORDER BY d.updated_at DESC LIMIT 1000')->fetchAll();
layout_start('Воронка продаж');
if ($error) echo '<div class="error">' . e($error) . '</div>';
echo '<div class="card"><h2>Новая сделка</h2><form method="post" class="fields">';csrf_input();
echo '<input type="hidden" name="action" value="create"><label>Название сделки<input name="title" required maxlength="255"></label><label>Клиент<select name="contact_id" required><option value="">Выберите</option>';
foreach ($contacts as $c) echo '<option value="'.(int)$c['id'].'">'.e($c['name']).'</option>';
echo '</select></label><button>Создать</button></form></div>';
echo '<div class="board">';
foreach ($stages as $s) {
    $count=0;foreach($deals as $d) if($d['stage_id']==$s['id']) $count++;
    echo '<section class="column"><h2>'.e($s['title']).' · '.$count.'</h2>';
    foreach ($deals as $d) {
        if ($d['stage_id']!=$s['id']) continue;
        echo '<article class="deal"><strong>'.e($d['title']).'</strong><div class="muted">'.e($d['contact_name']).'</div><div class="muted">'.e($d['manager'] ?: 'Без ответственного').'</div>';
        echo '<form method="post" class="inline">';csrf_input();
        echo '<input type="hidden" name="action" value="stage"><input type="hidden" name="id" value="'.(int)$d['id'].'"><select aria-label="Этап" name="stage_id">';
        foreach ($stages as $dest) echo '<option value="'.(int)$dest['id'].'"'.($dest['id']==$d['stage_id']?' selected':'').'>'.e($dest['title']).'</option>';
        echo '</select><button>ОК</button></form></article>';
    }
    echo '</section>';
}
echo '</div><p class="hint">Первый этап: сделки создаются вручную. Автоматическое поступление сообщений из внешних каналов будет добавлено отдельно.</p>';
layout_end();
