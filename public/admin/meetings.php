<?php
/** Все встречи (раздел 3.2). */
require_once __DIR__ . '/../../src/bootstrap.php';
$user = require_role(ROLE_ADMIN);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    [$ok, $err] = meeting_cancel($user, (int) ($_POST['meeting_id'] ?? 0));
    flash_add($ok ? 'success' : 'error', $ok ? 'Встреча отменена' : $err);
    redirect('admin/meetings.php');
}

$meetings = db_all(
    'SELECT m.*, c.name AS class_name, CONCAT(u.last_name, " ", u.first_name) AS teacher_name
     FROM meetings m JOIN classes c ON c.id = m.class_id JOIN users u ON u.id = m.teacher_id
     ORDER BY m.starts_at DESC'
);

page('admin/meetings.php', ['user' => $user, 'meetings' => $meetings],
    ['title' => 'Встречи', 'active' => 'a-meetings', 'user' => $user]);
