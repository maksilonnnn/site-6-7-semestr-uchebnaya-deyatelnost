<?php
/** Главная ученика (FR-HOME-2): приветствие, текущий урок, прогресс, оценки. */
require_once __DIR__ . '/../src/bootstrap.php';
$user = require_role(ROLE_STUDENT);

$topicId = (int) db_val('SELECT id FROM topics ORDER BY id LIMIT 1');
$lessons = lessons_for_student((int) $user['id']);
$done = count(array_filter($lessons, fn($l) => $l['progress_status'] === 'completed'));
$started = count(array_filter($lessons, fn($l) => $l['progress_status'] !== null));
$current = null;
foreach ($lessons as $l) {
    if ($l['progress_status'] !== 'completed') { $current = $l; break; }
}
if (!$current && $lessons) { $current = $lessons[0]; }

$grades = grades_for_student((int) $user['id']);
$avg = topic_average($topicId, (int) $user['id']);

page('student/dashboard.php', [
    'user' => $user, 'lessons' => $lessons, 'current' => $current,
    'done' => $done, 'started' => $started, 'grades' => array_slice($grades, 0, 3),
    'avg' => $avg,
], ['title' => 'Главная', 'active' => 'home', 'user' => $user]);
