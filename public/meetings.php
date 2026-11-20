<?php
/** Встречи ученика (FR-MEET-4). Ссылка — https, target=_blank + noopener (FR-MEET-7). */
require_once __DIR__ . '/../src/bootstrap.php';
$user = require_role(ROLE_STUDENT);

if (!$user['class_id']) {
    http_403('Вы не привязаны к классу.');
}
$meetings = meetings_for_class((int) $user['class_id']);

page('student/meetings.php', ['user' => $user, 'meetings' => $meetings],
    ['title' => 'Встречи', 'active' => 'meetings', 'user' => $user]);
